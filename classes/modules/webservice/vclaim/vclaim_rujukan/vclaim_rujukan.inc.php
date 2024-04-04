<?php
/**
 * @author teguh
 * @modul Rencana Kontrol Vclaim 2.0
 * @copyright 2021
 */
 
loadClass('dateparse');
class vclaim_rujukan extends vclaim
{
	
	//parameter 'base' is a caller class that extends base class
	function vclaim_rujukan(&$base,$submenu="")/*{{{*/
	{
    if (!defined("BASE_LOADED")) die("vclaim_rujukan: base class not loaded");
    
    $this->sub_set_config($base);

    //run parent's constructor
    $this->modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("vclaim_rujukan: no submenu '$submenu' function");
    return $this;
	}/*}}}*/

  /** controller, sub command dari module ini dari param 'cmd',
   *  dibuat spy file xml tdk terlalu banyak
  */
  function sub_controller($base)/*{{{*/
  {
    $submenu = $this->get_var('cmd');
    
    $this->sub_set_config($base);
    
    if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu)))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else return $this->sub_view_flow($base);
  }/*}}}*/

  function sub_view_flow($base)/*{{{*/
  {
    $tpl = $base->_get_tpl("module_flow.html");
    $tpl->assign('IMG','images/modul_bpjs.png');
	
		$vcompanyname     = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_name' ");
		$vcompanyaddress  = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_address' ");
		$vcompanyphone    = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_phone' ");
		$vcompanycity     = $base->dbgetone("SELECT data FROM configs WHERE confname = 'city' ");
		$vcompanyprovinsi = $base->dbgetone("SELECT data FROM configs WHERE confname = 'provinsi' ");

		$tpl->assign(array(
				'RS NAME'     => $vcompanyname,
				'RS ADDRESS'  => $vcompanyaddress,
				'RS PHONE'    => $vcompanyphone,
				'RS CITY'     => $vcompanycity,
				'RS PROVINSI' => $vcompanyprovinsi,
		));
		
    $this->tpl =& $tpl;
  }/*}}}*/

  function _insert_rujukan($url, $hashsignature, $uid, $timestmp,$data,$caraupdate,$pas){
    // echo $this->user_key;
    $session = curl_init($url);
    $arrheader =  array(
      'X-cons-id: '.$uid,
      'X-timestamp: '.$timestmp,
      'X-signature: '.$hashsignature,
      'user_key: '.$this->user_key,
    );
    
    curl_setopt($session, CURLOPT_VERBOSE, 0);
    curl_setopt($session , CURLOPT_HTTPHEADER, $arrheader);
    curl_setopt($session , CURLOPT_RETURNTRANSFER, true);
    curl_setopt($session , CURLOPT_CUSTOMREQUEST, $caraupdate);
    curl_setopt($session , CURLOPT_POSTFIELDS,$data);
    $response = curl_exec($session);
    $response = json_decode($response,true);
    // myprint_r($response);
    if($response['metaData']['code']=='200'){
      if($response['response']!='') {
        $response['response']=$this->_decripsi_respon_bpjs($uid,$pas,$response['response'],$timestmp);
        if($response['response']==''){
          die('encryp gagal');
        }
      }
    }
    
    return $response;
  }
  
  function sub_rujukan($base){
  // $base->db->debug =true;

    $tpl  = $base->_get_tpl("bpjs/rujukan.html");
    $tpl->defineDynamicBlock('row');

    $cari             = $this->get_var('cari');
    $start            = $this->get_var('tgl1',date('d-m-Y'));   
    $end              = $this->get_var('tgl2',date('d-m-Y')); 
    $tipe             = $this->get_var('tipe'); 
    $strujuk          = $this->get_var('strujuk'); 
    $filter           = '';

    if($tipe!='') $filter .= " AND a.is_inpatient='".$tipe."'";
    if($strujuk !=''){
      if($strujuk =='t'){
          $filter .= " AND  d.rujid IS NOT NULL";
      }else{
          $filter .= " AND  d.rujid IS NULL";
      }
    }
    if($this->get_var('sep') != ''){
    	$filter .= " AND b.sep = '".trim($this->get_var('sep'))."'";
    }

    $sql              ="SELECT a.regpid,c.name_real,
                        b.no_kartu,
                        b.sep,
                        date (a.reg_date) as reg_date,
                        date (a.discharge_date) as discharge_date,d.no_rujukan,d.rujid
                        FROM regpatient a
                        INNER JOIN verifikasi_bpjs b ON (a.regpid = b.regpid)
                        INNER JOIN person c ON (a.pid = c.pid)
                        LEFT JOIN rujukan d ON (b.bpjsid=d.bpjsid)
                        WHERE DATE (a.reg_date) BETWEEN DATE ('$start') AND DATE ('$end')
                        $filter";

    $rs                 = $base->dbQuery($sql);
    $no                 = 1;

    if($rs->EOF){
      $tpl->Assign(array(
        'row'              => '<tr><td colspan="8" align=center>Tidak Ada Data</td></tr>',
      ));        
    }

    while (!$rs->EOF)
    {
      $tpl->assignDynamic('row', array(
        'VNO'                => $no++,
        'VRM'                => $this->get_medical_record_id($rs->fields['pid']),
        'VNAMA'              => $rs->fields['name_real'],
        'VNOKA'              => $rs->fields['no_kartu'],
        'VSEP'               => $rs->fields['sep'],
        'TGLMASUK'           => $rs->fields['reg_date'],
        'TGLKELUAR'          => $rs->fields['discharge_date'],
        'REGPID'             => $rs->fields['regpid'],
        'NORUJUKAN'          => $rs->fields['no_rujukan'],
        'STATUS'             => $alamat,
        'RUJID'              => $rs->fields['rujid'],
        'DSP'                => ($rs->fields['no_rujukan']!='')?'':'none',
      ));

      $tpl->parseConcatDynamic('row');
      $rs->moveNext();
    }

    $tpl->assign(array(
      'SID'   => MYSID,
      'tgl1'  => $start,
      'tgl2'  => $end,
      'SEP'   => $this->get_var('sep'),
      'CHTRI' => ($tipe=='t')?'selected="selected"':'',
      'CHTRJ' => ($tipe=='f')?'selected="selected"':'',
      'CHS'   => ($strujuk=='t')?'selected="selected"':'',
      'CHB'   => ($strujuk=='f')?'selected="selected"':'',
    ));

    $this->tpl =& $tpl;
  }/*}}}*/

  function sub_form_rujukan($base){
  //$base->db->debug =true;

    $tpl        = $base->_get_tpl("bpjs/form_rujukan.html");
    $regpid     = $this->get_var('regpid');

    $rs         = $base->dbQUery("SELECT a.sep,b.tgl_rujukan,b.*,a.bpjsid,b.rujid
                                  FROM verifikasi_bpjs a 
                                  LEFT JOIN rujukan b  ON (a.bpjsid=b.bpjsid) 
                                  WHERE a.regpid=".$regpid);

    $rstipe     = $base->dbQuery("(SELECT 'Penuh' as tipe, 0 as kode)
                                union all
                                (SELECT 'Partial' as tipe, 1 as kode)
                                union all
                                (SELECT 'Rujuk Balik' as tipe, 2 as kode)
                                ");
    $tprjk      = $rstipe->getMenu2('tiperujukan', $rs->fields['tipe_rujukan'],true, false, 0, 'class="textbox" id="tipe_rujukan"');
         
    $tpl->assign(array(
      'REGPID'                 => $regpid,
      'NOSEP'                  => $rs->fields['sep'],
      'tglrujukan'             => ($rs->fields['tgl_rujukan'] !='')?date('Y-m-d',strtotime($rs->fields['tgl_rujukan'])):'',
      'tglrencanarujukan'      => ($rs->fields['tgl_rencanarujukan'] !='')?date('Y-m-d',strtotime($rs->fields['tgl_rencanarujukan'])):'',
      'PPK_DIRUJUK'            => $rs->fields['ppk_dirujuk'],
      'PPK_DIRUJUK_TEXT'       => $rs->fields['ppk_dirujuk_nama'],
      'VDIAG'                  => $rs->fields['diagnosa'],
      'VDIAGTEXT'              => $rs->fields['diagnosa_nama'],
      'TIPERUJUKAN'            => $tprjk,
      'POLIRUJUK'              => $rs->fields['poli_rujukan'],
      'POLITEXT'               => $rs->fields['poli_rujukan_nama'],
      'RUJID'                  => $rs->fields['rujid'],
      'BPJSID'                 => $rs->fields['bpjsid'],
      'NORUJUKAN'              => $rs->fields['no_rujukan'],
      'catatan'                => $rs->fields['catatan'],
      'jenis_pelayanan'        => ($rs->fields['jenis_pelayanan'])?$rs->fields['jenis_pelayanan']:0,
      'selri'                  => ($rs->fields['jenis_pelayanan']=='1')?'selected="selected"':'',
      'selrj'                  => ($rs->fields['jenis_pelayanan']=='2')?'selected="selected"':'',
      'SID'                    => MYSID,
    ));

    $this->tpl =& $tpl;
  }/*}}}*/

  function sub_print_rujukan($base){
    $tpl      = $base->_get_tpl("bpjs/print_rujukan.html");
    $rujid    = $this->get_var('rujid');
    $rs       = $base->dbQuery("SELECT a.*,b.nama_peserta,b.no_kartu ,d.sex
                                FROM rujukan a 
                                INNER JOIN verifikasi_bpjs b ON (a.bpjsid=b.bpjsid)  
                                INNER JOIN regpatient c ON (b.regpid=c.regpid)  
                                INNER JOIN person d ON (c.pid=d.pid)  
                                WHERE a.rujid=".$rujid);


    if($rs->fields['tipe_rujukan']==0){
      $tiperujukan      = 'RUJUKAN PENUH';
    }elseif($rs->fields['tipe_rujukan']==1){
      $tiperujukan      = 'RUJUKAN PARTIAL';
    }elseif($rs->fields['tipe_rujukan']==2){
      $tiperujukan      = 'RUJUKAN RUJUK BALIK';
    }

    $tpl->assign(array(
      'SID'               => MYSID,
      'norujukan'         => $rs->fields['no_rujukan'],
      'ppk_dirujuk_nama'  => $rs->fields['ppk_dirujuk_nama'],
      'NAMA'              => $rs->fields['nama_peserta'],
      'NOKA'              => $rs->fields['no_kartu'],
      'keterangan'        => $rs->fields['catatan'],
      'poli_rujukan_nama' => $rs->fields['poli_rujukan_nama'],
      'RAWAT'             => ($rs->fields['jenis_pelayanan']==1)?'RAWAT INAP':'RAWAT JALAN',
      'DIAGNOSA'          => $rs->fields['diagnosa'] .' - '.$rs->fields['diagnosa_nama'],
      'SEX'               => ($rs->fields['sex']=='f')?'Perempuan':'Laki Laki',
      'RSNAME'            => $base->dbGetOne("SELECT data FROM configs WHERE confname='company_name'"),
      'DATE'              => date('d M Y'),
      'TIPERUJUKAN'       => $tiperujukan,
    ));
    
    $this->tpl =& $tpl;
  }/*}}}*/

  function sub_rujukan_act($base){
    //if($this->S['userdata']->pid==1)$base->db->debug=true;

    $nokartu            = $this->get_var('nokartu');
    $tglsep             = $this->get_var('tglsep');
    $jp                 = $this->get_var('jp');
    $keterangan         = $this->get_var('keterangan');
    $uid                = $this->uid;
    $secret             = $this->secret;
    $uri                = $this->url;
    $timestmp           = time();
    $user               = $this->S['userdata']->real_name;
    $sep                = $this->get_var('sep');
    $tglrujukan         = $this->get_var('tglrujukan');
    $tglrencanarujukan  = $this->get_var('tglrencanarujukan');
    $jp                 = $this->get_var('jp');
    $dirujuk            = $this->get_var('dirujuk');
    $dirujuk_nama       = $this->get_var('dirujuk_nama');
    $diagnosa           = $this->get_var('diagnosa');
    $diagnosa_nama      = $this->get_var('diagnosa_nama');
    $polirujuk          = $this->get_var('polirujuk');
    $politext           = $this->get_var('politext');
    $catatan            = $this->get_var('catatan');
    $tiperujukan        = $this->get_var('tiperujukan');
    $bpjsid             = $this->get_var('bpjsid');
    $rujid              = $this->get_var('rujid');
    $norujukan          = $this->get_var('norujukan');
    $user               = $this->S['userdata']->real_name;

    if($norujukan==''){
      $data = array (
        'request'     => array(
          't_rujukan'  => array(
            'noSep'                    => $sep,
            'tglRujukan'               => $tglrujukan,
            'tglRencanaKunjungan'      => $tglrencanarujukan,
            'ppkDirujuk'               => $dirujuk,//kode faskes 8digit
            'jnsPelayanan'             => $jp,
            'catatan'                  => $catatan,
            'diagRujukan'              => $diagnosa,
            'tipeRujukan'              => $tiperujukan,
            'poliRujukan'              => $polirujuk,
            'user'                     => $user,
          )
        )
      );
      // myprint_r($data);
      // die();
      $data           = json_encode($data);
      $url            = $uri."Rujukan/2.0/insert";
      $data           = str_replace('\n','',$data);
      $data           = str_replace('\"','',$data);
      $caraupdate     = 'POST';
      $response       = $this->_insert_rujukan($url, $this->HashBPJS($base, $uid, $secret), $uid, $timestmp, $data,$caraupdate,$secret);
      // $rujukandata    = json_decode($response, true);
      $rujukandata    = $response;
      $codestatus     = $rujukandata['metaData']['code'];
      $message        = $rujukandata['metaData']['message'];
      $datarujuk      = $rujukandata['response'];
      $norujukan      = $datarujuk['rujukan']['noRujukan'];

    } else {

      $data = array (
        'request'     => array(
          't_rujukan'  => array(
            'noRujukan'                => $norujukan,
            'tglRujukan'               => $tglrujukan,
            'tglRencanaKunjungan'      => $tglrencanarujukan,
            'ppkDirujuk'               => $dirujuk,//kode faskes 8digit
            'jnsPelayanan'             => $jp,
            'catatan'                  => $catatan,
            'diagRujukan'              => $diagnosa,
            'tipeRujukan'              => $tiperujukan,
            'poliRujukan'              => $polirujuk,
            'user'                     => '"'.$user.'"',
          )
        )
      );

      $data           = json_encode($data);
      $url            = $uri."Rujukan/2.0/Update";
      $data           = str_replace('\n','',$data);
      $data           = str_replace('\"','',$data);
      $caraupdate     = 'PUT';
      $response       = $this->_insert_rujukan($url, $this->HashBPJS($base, $uid,$secret), $uid, $timestmp, $data,$caraupdate,$secret);
      // $rujukandata    = json_decode($response, true);
      $rujukandata    = $response;
      $codestatus     = $rujukandata['metaData']['code'];
      $message        = $rujukandata['metaData']['message'];
      $datarujuk      = $rujukandata['response'];
    }

    //$this->myprint_r($rujukandata);
    if($codestatus==200){
      if($rujid!=''){
        $sql  = "SELECT * FROM rujukan where rujid=".$rujid;
      }else{
        $sql  = "SELECT * FROM rujukan where 1=2";
      }

      $rs = $base->dbquery($sql);
      $record = array();
      $record['bpjsid']                            = $bpjsid;
      $record['no_rujukan']                        = $norujukan;
      $record['tgl_rujukan']                       = $tglrujukan;
      $record['tgl_rencanarujukan']                = $tglrencanarujukan;
      $record['diagnosa']                          = $diagnosa;
      $record['diagnosa_nama']                     = $diagnosa_nama;
      $record['poli_rujukan']                      = $polirujuk;
      $record['poli_rujukan_nama']                 = $politext;
      $record['ppk_dirujuk']                       = $dirujuk;
      $record['ppk_dirujuk_nama']                  = $dirujuk_nama;
      $record['catatan']                           = $catatan;
      $record['jenis_pelayanan']                   = $jp;
      $record['tipe_rujukan']                      = $tiperujukan;
      $record['user_send']                         = $user;
      $record['create_id']                         = $this->S['userdata']->pid;
      $record['modify_id']                         = $this->S['userdata']->pid;

      if($rujid !=''){
      $record['modify_id']                         = $this->S['userdata']->pid;
      $record['modify_time']                       = 'now()';
        $sql        = $base->db->getUpdateSQL($rs,$record);
      }else{
        $sql        = $base->db->getInsertSQL($rs,$record);
      }

      $ok           = $base->dbQuery($sql);
      if($ok){
        die("<script language='javascript'>alert('[".$codestatus."] ".$message." ');
          window.close();</script>");
      }
    } else {
      die("<script language='javascript'>alert(' BPJS Response Error :   \\n [".$codestatus."] ".$message." '); 
      window.close();</script>");
    }
  }/*}}}*/

  function sub_hapus_rujukan($base){
    //if($this->S['userdata']->pid==1)$base->db->debug=true;

    $rujid       = $this->get_var('rujid','','txt');
    $no_rujukan  = $this->get_var('no_rujukan','','txt');
    $timestmp    = time();
    $uid         = $this->uid;

    $str         = $uid."&".$timestmp;
    $uri         = $this->url;
    $completeurl = $uri.'Rujukan/delete';

    $data = array (
      'request' =>  array(
          't_rujukan'  => array(
            'noRujukan'    => $no_rujukan,
            'user'         => $this->S['userdata']->real_name,
          )
      )
    );

    $data = json_encode($data);

    $response       = $this->_send_request_delete($completeurl, $this->HashBPJS($base, $uid,$this->secret), $uid, $timestmp, $data);
    $rujukandata    = $response;//json_decode($response, true); // sudah di decode di fungsi utamanya
    $codestatus     = $rujukandata['metaData']['code'];
    $message        = $rujukandata['metaData']['message'];
    $datarujuk      = $rujukandata['response'];


    //return $response;
    // echo '<pre>';
    // print_r($response);
    // print_r($response2);
    // echo '</pre>';

    if($code_status ==200){
      $sql_bu = "insert into rujukan_backup select *, nextval('rujukan_backup_rujbid_seq') as rujbid,".$this->S['userdata']->pid." as delete_id,'now()' as delete_time from rujukan where rujid='".$rujid."'";
      $rs_bu = $base->dbQuery($sql_bu);
      $delete_rujukan = $base->dbQuery("delete from rujukan where rujid='".$rujid."' and no_rujukan='".$no_rujukan."'");

      if($ok){
        die("<script language='javascript'>alert('[".$codestatus."] ".$message." '); window.opener.location.reload();window.close();</script>");
      }
    }else{
      die("<script language='javascript'>alert(' BPJS Response Error :   \\n [".$codestatus."] ".$message." ');window.opener.location.reload();
      window.close();</script>");
    }

    return $response;
  }/*}}}*/

  function sub_form_rujukan_khusus($base){
    //$base->db->debug =true;

    $tpl    = $base->_get_tpl("bpjs/rujukan_khusus.html");
    $regpid = $this->get_var('regpid');

    $sql = "SELECT b.*,a.bpjsid,a.sep
            FROM verifikasi_bpjs a 
            LEFT JOIN rujukan b  ON (a.bpjsid=b.bpjsid) 
            WHERE a.regpid=".$regpid;
    $rs = $base->dbQuery($sql);
    
    $tpl->assign(array(
      'REGPID'    => $regpid,
      'NOSEP'     => $rs->fields['sep'],
      'VDIAG'     => $rs->fields['diagnosa_khusus'],
      'VPROCEDUR' => $rs->fields['procedure_khusus'],
      'NORUJUKAN' => $rs->fields['no_rujukan'],
      'ICD10'     => $icdview,
      'ICD10SEND' => $icdsend,
      'ICD9'      => $icd9view,
      'ICD9SEND'  => $icd9send,
    ));

    $this->tpl =& $tpl;
  }/*}}}*/

  function sub_rujukan_khusus_act($base){
    //if($this->S['userdata']->pid==1)$base->db->debug=true;

    $sep            = $this->get_var('sep');
    $bpjsid         = $this->get_var('bpjsid');
    $rujid          = $this->get_var('rujid');
    $regpid         = $this->get_var('regpid',0,'int');
    $norujukan      = $this->get_var('norujukan');
    $is_primer      = $this->get_var('is_primer');
    $kode_diagnosa  = $this->get_var('kode_diagnosa');
    $kode_prosedur  = $this->get_var('kode_prosedur');
    
    $pidnya     = $base->dbGetOne("SELECT pid FROM regpatient WHERE regpid = " . $regpid);
    
    if(is_array($is_primer)) {
      foreach($is_primer as $k10 => $v10) {
        $kode_icd10 = ($v10 == 'Primer') ? 'P' : 'S' ;
        $kode_icd10 .= ';'.$kode_diagnosa[$k10];
        $icd10tambah[] = array(
          'kode'  => $kode_icd10,
        );
      }
    }
    
    if(is_array($kode_prosedur)) {
      foreach($kode_prosedur as $k9 => $v9) {
        $icd9tambah[] = array(
          'kode'  => $v9,
        );
      }
    }
    
    $timestmp = time();
    $uid      = $this->uid;
    $secret   = $this->secret;
    $uri      = $this->url;
    $user     = trim($this->S['userdata']->real_name);
    
    $data = array (
      'noRujukan' => $norujukan,
      'diagnosa'  => $icd10tambah,
      'procedure' => $icd9tambah,
      'user'      => $user,
    );
    
    $data       = json_encode($data);
    // myprint_r($data);
    // die();
    
    $url        = $uri."Rujukan/Khusus/insert";
    $data       = str_replace('\n','',$data);
    $data       = str_replace('\"','',$data);
    $caraupdate = 'POST';
    $response   = $this->_insert_rujukan($url, $this->HashBPJS($base, $uid, $secret), $uid, $timestmp, $data,$caraupdate,$secret);
    // $rujukandata    = json_decode($response, true);
    $rujukandata    = $response;
    // myprint_r($rujukandata);
    // die();
    $codestatus     = $rujukandata['metaData']['code'];
    $message        = $rujukandata['metaData']['message'];
    $datarujuk      = $rujukandata['response'];
    $norujukan      = $datarujuk['rujukan']['noRujukan'];

    //$this->myprint_r($rujukandata);
    if($codestatus==200){
      if($rujid!=''){
        $sql  = "SELECT * FROM rujukan_khusus where 1=2";
      }

      $rs = $base->dbquery($sql);
      $record = array();
      $record['rujid']        = $rujid;
      $record['no_rujukan']   = $norujukan;
      $record['diagnosa']     = $icd10tambah;
      $record['procedure']    = $icd9tambah;
      $record['create_id']    = $this->S['userdata']->pid;
      $record['create_time']  = 'now()';

      $sql  = $base->db->getInsertSQL($rs,$record);

      $ok = $base->dbQuery($sql);
      if($ok){
        die("<script language='javascript'>alert('[".$codestatus."] ".$message." ');
          window.close();</script>");
      }
    }else{
      die("<script language='javascript'>alert(' BPJS Response Error :   \\n [".$codestatus."] ".$message." '); 
      window.close();</script>");
    }
  }/*}}}*/

  function sub_hapus_rujukan_khusus($base){
    //if($this->S['userdata']->pid==1)$base->db->debug=true;
    $idrujuk     = $this->get_var('idrujuk');
    $no_rujukan  = $this->get_var('no_rujukan','','txt');
    $timestmp    = time();
    $uid         = $this->uid;

    $data = array (
      'request' =>  array(
          't_rujukan'  => array(
            "idRujukan"    => $idrujuk,
            'noRujukan'    => $no_rujukan,
            'user'         => trim($this->S['userdata']->real_name),
          )
      )
    );

    $data           = json_encode($data);
    $uri            = $this->url;
    $url            = "$uri"."Rujukan/Khusus/delete";
    $data           = str_replace('\n','',$data);
    $data           = str_replace('\"','',$data);
    $caraupdate     = 'POST';
    $secret         = $this->secret;
    $response       = $this->_insert_rujukan($url, $this->HashBPJS($base, $uid,$secret), $uid, $timestmp, $data,$caraupdate,$secret);
    $rujukandata    = json_decode($response, true);
    // $rujukandata    = $response;
    $codestatus     = $rujukandata['metaData']['code'];
    $message        = $rujukandata['metaData']['message'];
    $datarujuk      = $rujukandata['response'];


    if($code_status ==200){
      $sql_bu = "insert into rujukan_khusus_backup select *,create_time,".$this->S['userdata']->pid." as delete_id,'now()' as delete_time from rujukan_khusus where no_rujukan='".$no_rujukan."'";
      $rs_bu = $base->dbQuery($sql_bu);
      $delete_rujukan = $base->dbQuery("delete from rujukan_khusus where no_rujukan='".$no_rujukan."' ");

      if($ok){
        die("<script language='javascript'>alert('[".$codestatus."] ".$message." '); 
          window.opener.location.reload();window.close();</script>");
      }
    }else{
      die("<script language='javascript'>alert(' BPJS Response Error :   \\n [".$codestatus."] ".$message." ');
        window.opener.location.reload();window.close();</script>");
    }

    return $response;
  }/*}}}*/

  function _ws_list_rujukan_khusus($base) /*{{{*/
  {
    //Parameter 1: Bulan
    $param1 = $this->get_var('mm',date('m'));

    // Parameter 2: Tahun
    $param2 = $this->get_var('yy',date('Y'));
    
    $timestmp = time();
    $url      = $this->url."Rujukan/Khusus/List/Bulan/$param1/Tahun/$param2";
    
    // $this->myprint_r($url);
    
    $response = $this->_send_request_new($url, $this->HashBPJS($base, $this->uid,$this->secret), $this->uid, $timestmp, $this->secret);
    // $this->myprint_r($response);
    
    return $response;
  } /*}}}*/

  function sub_rujukan_khusus_list($base)/*{{{*/
  {
    $mm = $this->get_var('mm',date('m'));
    $yy = $this->get_var('yy',date('Y'));
    
    $tpl = $base->_get_tpl("bpjs/rujukan_khusus_list.html");
    $tpl->defineDynamicBlock("row");
    
    $data_rk = $this->_ws_list_rujukan_khusus($base);
    
    if($data_rk['metaData']['code'] != '200') {
      $data = "<tr><td colspan='7' style='text-align:center;color:red;'>Response WS Vclaim BPJS : [".$data_rk['metaData']['code']."] ".$data_rk['metaData']['message']."</td></tr>";
    } else {
      $decode = $data_rk;
      $bpjs_ref = $decode['response']['list'];
      if (is_array($bpjs_ref))
      {
          foreach ($bpjs_ref as $i => $data_ref)
          {
              $data .= "<tr>
                              <td>" . $data_ref['idrujukan'] . "</td>
                              <td>" . $data_ref['norujukan'] . "</td>
                              <td>" . $data_ref['nokapst'] . "</td>
                              <td>" . $data_ref['nmpst'] . "</td>
                              <td>" . $data_ref['diagppk'] . "</td>
                              <td>" . $data_ref['tglrujukan_awal'] . "</td>
                              <td>" . $data_ref['tglrujukan_berakhir'] . "</td>
                              <td><img src='images/icon/cancel_admission.gif' onclick='popFullScreen2('print.php?mod=vclaim_rujukan_nh&cmd=hapus_rujukan_khusus&idrujuk=".$data_ref['idrujukan']."&no_rujukan=".$data_ref['norujukan'].");return false;' title='Hapus Rujukan' alt='Hapus Rujukan' height='17px' style='cursor:pointer;' /></td>
                        </tr>";
          }
      }
      
    }

    $cbtahun = "<select name=\"yy\" id=\"yy\" class=\"textbox\">\r\n".dateparse::get_combo_option_year($yy,date('Y')-4,date('Y'))."</select>\r\n";
    $cbbulan = "<select name=\"mm\" id=\"mm\" class=\"textbox\">\r\n".dateparse::get_combo_option_month_long($mm)."</select>\r\n";
    
    $tpl->assign(array(
      'TITLE'         => $base->getLang("List Rujukan Khusus [Data From WS Vclaim 2.0]"),
      'VCBTAHUN'      => $cbtahun,
      'VCBBULAN'      => $cbbulan,
      'DATA'          => $data,
      'SID'           => MYSID,
    ));
    
    $this->tpl =& $tpl;
  }/*}}}*/

  function _ws_list_sarana($base) /*{{{*/
  {
    $param1 = $this->get_var('dirujuk');
    
    $timestmp = time();
    $url      = $this->url."Rujukan/ListSarana/PPKRujukan/$param1";
    
    //$this->myprint_r($url);
    
    $response = $this->_send_request($url, $this->HashBPJS($base, $this->uid,$this->secret), $this->uid, $timestmp, $this->secret);
    
    return json_decode($response,true);
  } /*}}}*/

  function sub_list_sarana($base)/*{{{*/
  {
    $dirujuk = $this->get_var('dirujuk');
    $dirujuk_nama = $this->get_var('dirujuk_nama');
    $data = '';

    $tpl = $base->_get_tpl("bpjs/list_sarana.html");
    $tpl->defineDynamicBlock("row");
    
    $data_rk = $this->_ws_list_sarana($base);
    //$this->myprint_r($data_rk);
    if($data_rk['metaData']['code'] != '200') {
      $tpl->assign('row',"<tr><td colspan='6' style='text-align:center;color:red;'>Response WS Vclaim BPJS : [".$data_rk['metaData']['code']."] ".$data_rk['metaData']['message']."</td></tr>");
    } else {
      $decode = $data_rk;
      $bpjs_ref = $decode['response']['list'];
      if (is_array($bpjs_ref))
      {
          foreach ($bpjs_ref as $i => $data_ref)
          {
              $data .= "<tr>
                              <td>" . $data_ref['kodeSarana'] . "</td>
                              <td>" . $data_ref['namaSarana'] . "</td>
                             </tr>";
          }
      }
      
    }
    
    $tpl->assign(array(
      'TITLE'         => $base->getLang("List Sarana [Data From WS Vclaim 2.0]"),
      'VDIRUJUK'      => $dirujuk,
      'VDIRUJUK_NM'   => $dirujuk_nama,
      'DATA'          => $data,
      'SID'           => MYSID,
    ));
    
    $this->tpl =& $tpl;
  }/*}}}*/

  function _ws_list_spesialistik($base) /*{{{*/
  {
    $param1 = $this->get_var('dirujuk');
    $tgl1 = explode('-', $this->get_var('tgl1'));
    $param2 = $tgl1[2].'-'.$tgl1[1].'-'.$tgl1[0];
    //echo $param2;
    
    $timestmp = time();
    $url      = $this->url."Rujukan/ListSpesialistik/PPKRujukan/$param1/TglRujukan/$param2";
    
    //$this->myprint_r($url);
    
    $response = $this->_send_request($url, $this->HashBPJS($base, $this->uid,$this->secret), $this->uid, $timestmp, $this->secret);
    
    return json_decode($response,true);
  } /*}}}*/

  function sub_list_spesialistik($base)/*{{{*/
  {
    $dirujuk = $this->get_var('dirujuk');
    $dirujuk_nama = $this->get_var('dirujuk_nama');
    $tgl1 = $this->get_var('tgl1',date('d-m-Y'));
    $data = '';

    $tpl = $base->_get_tpl("bpjs/list_spesialistik.html");
    $tpl->defineDynamicBlock("row");
    
    $data_rk = $this->_ws_list_spesialistik($base);
    //$this->myprint_r($data_rk);
    if($data_rk['metaData']['code'] != '200') {
      $tpl->assign('row',"<tr><td colspan='6' style='text-align:center;color:red;'>Response WS Vclaim BPJS : [".$data_rk['metaData']['code']."] ".$data_rk['metaData']['message']."</td></tr>");
    } else {
      $decode = $data_rk;
      $bpjs_ref = $decode['response']['list'];
      if (is_array($bpjs_ref))
      {
          foreach ($bpjs_ref as $i => $data_ref)
          {
              $data .= "<tr>
                              <td>" . $data_ref['kodeSpesialis'] . "</td>
                              <td>" . $data_ref['namaSpesialis'] . "</td>
                              <td>" . $data_ref['kapasitas'] . "</td>
                              <td>" . $data_ref['jumlahRujukan'] . "</td>
                              <td>" . $data_ref['persentase'] . "</td>
                             </tr>";
          }
      }
      
    }
    
    $tpl->assign(array(
      'TITLE'         => $base->getLang("List Spesialistik Rujukan [Data From WS Vclaim 2.0]"),
      'tgl1'          => $tgl1,
      'VDIRUJUK'      => $dirujuk,
      'VDIRUJUK_NM'   => $dirujuk_nama,
      'DATA'          => $data,
      'SID'           => MYSID,
    ));
    
    $this->tpl =& $tpl;
  }/*}}}*/

  function sub_pilih_rujukan_balik($base) /*{{{*/
  {
	$tpl = $base->_get_tpl('bpjs/pilih_rujukan_balik.html');
	$tpl->defineDynamicBlock('row');
	$sep = $this->get_var('sep');

    	$timestmp = time();
    	$url      = $this->url."SEP/$sep";
	$response = $this->_send_request_new($url, $this->HashBPJS($base), $this->uid, $timestmp);
	if($response['response']['peserta']['noKartu'] != ''){
		$no_kartu = $response['response']['peserta']['noKartu'];
	}

	if($no_kartu == ''){
		$tpl->assign('row','<tr><td colspan="7" align="center">Data Tidak Ada</td></tr>');
	}else{
		$url_cari_rujukan_pcare = $this->url."Rujukan/List/Peserta/{$no_kartu}";
      		$url_cari_rujukan_rs = $this->url."Rujukan/RS/List/Peserta/{$no_kartu}";

		$hasil_rujukan_pcare = $this->cari_rujukan_by_no_kartu($base, $url_cari_rujukan_pcare, $this->uid, 1, 't');
		$hasil_rujukan_rs = $this->cari_rujukan_by_no_kartu($base, $url_cari_rujukan_rs, $this->uid, 2, 't');	

		//$this->myprint_r($hasil_rujukan_pcare['response']['rujukan']);
		//$this->myprint_r($hasil_rujukan_rs['response']['rujukan']);

		if(count($hasil_rujukan_pcare['response']['rujukan']) > 0) {
		    foreach ($hasil_rujukan_pcare['response']['rujukan'] as $data => $v) {
			$dr[1]['noKunjungan'][] = $v['noKunjungan'];
			$dr[1]['tglKunjungan'][] = $v['tglKunjungan'];
			$dr[1]['noKartu'][] = $v['peserta']['noKartu'];
			$dr[1]['kodediagnosa'][] = $v['diagnosa']['kode'];
			$dr[1]['namadiagnosa'][] = $v['diagnosa']['nama'];
			$dr[1]['kodepelayanan'][] = $v['pelayanan']['kode'];
                        $dr[1]['namapelayanan'][] = $v['pelayanan']['nama'];
                        $dr[1]['kodepoliRujukan'][] = $v['poliRujukan']['kode'];
                        $dr[1]['namapoliRujukan'][] = $v['poliRujukan']['nama'];
                        $dr[1]['kodeprovPerujuk'][] = $v['provPerujuk']['kode'];
                        $dr[1]['namaprovPerujuk'][] = $v['provPerujuk']['nama'];
			//$data_rujukan['noKunjungan'][] = 
                    }
                }
                if(count($hasil_rujukan_rs['response']['rujukan']) > 0) { 
                    foreach ($hasil_rujukan_rs as $data) {
                    }
                }
		$ada = 0;
		for($x = 1; $x <= 2; $x++){
		     if(is_array($dr[$x]['noKunjungan'])){
                     	$ada = 1;
		     	foreach($dr[$x]['noKunjungan'] as $k => $v){

                                $tpl->assignDynamic('row',array(
                                        'VNORUJUKAN'            => $v,
                                        'VTGLRUJUKAN'           => $dr[$x]['tglKunjungan'][$k],
                                        'VDIAGNOSA'             => $dr[$x]['kodediagnosa'][$k]." - ".$dr[$x]['namadiagnosa'][$k],
                                        'VJP'                   => $dr[$x]['namapelayanan'][$k],
                                        'VPOLI'                 => $dr[$x]['namapoliRujukan'][$k],
                                        'VFAKSES'               => $dr[$x]['kodeprovPerujuk'][$k]." - ".$dr[$x]['namaprovPerujuk'][$k]."<br>(Fakses ".$x.")",

                                        'noKartu'               => $dr[$x]['noKartu'][$k],
                                        'kodediagnosa'          => $dr[$x]['kodediagnosa'][$k],
                                        'namadiagnosa'          => $dr[$x]['namadiagnosa'][$k],
					'kodepelayanan'         => $dr[$x]['kodepelayanan'][$k],
					'namapelayanan'		=> $dr[$x]['namapelayanan'][$k],
                                        'kodepoliRujukan'       => $dr[$x]['kodepoliRujukan'][$k],
                                        'kodeprovPerujuk'       => $dr[$x]['kodeprovPerujuk'][$k],
                                        'namaprovPerujuk'       => $dr[$x]['namaprovPerujuk'][$k],
                                        'fakses'                => $x,
                                ));
                                $tpl->parseConcatDynamic('row');
			}
		    }
		}

		if($ada == 0){
			$tpl->assign('row','<tr><td colspan="7" align="center">Tidak Ada Data Rujukan</td></tr>');
		}

		//$this->myprint_r($dr);
	}
	//$this->myprint_r($response);

	$tpl->assign(array(
		'VNOKARTU'		=> $no_kartu,
	));

	$this->tpl = $tpl;

  }/*}}}*/

}
