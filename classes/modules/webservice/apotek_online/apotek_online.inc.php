<?php
/**
 * @author Reynaldi.hadisaputra@teramedik.com
 * @copyright 2022
 */

loadClass('navbar.teranavbar');
loadClass('dateparse');
class apotek_online extends webservice
{
            //B: new_config_file
        var $uid;    
        var $url;
        var $secret;
        var $user_key;
	var $kode_ppk;
	/*var $uid    = '19593';
        var $url      = 'https://apijkn.bpjs-kesehatan.go.id/apotek-rest/';
        var $secret   = '2pW3956086';
        var $user_key = '59cf5da12f7edce7df4dd776a76f5969';
   	var $kode_ppk = '0137A037';*/
	     //E: new_config_file
        var $batas_waktu_apotek_online = 10; // detik

    function apotek_online(&$base,$submenu="")
    {
        if (!defined("BASE_LOADED")) die("patient: base class not loaded");

        //run parent's constructor
        $this->modules();
        if (method_exists($this,"sub_$submenu"))
        {
          $func = "sub_$submenu";
          $this->$func($base);
        }
        return $this;
    }

    function sub_controller($base)/*{{{*/
    {
        $submenu = $this->get_var('cmd');
        $this->sub_set_config($base);
	if(method_exists($this,"sub_$submenu") && $submenu!='controller')
        {
          $func = "sub_$submenu";
          $this->$func($base);
        }

	
    }

        function sub_set_config($base) {

                //B: new_config_file (tambah kondisi ke $conf di setiap pengambilan data nya)
                
                $this->uid    = ($this->uid == '') ? $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='user_apotek_online'") : $this->uid;
                $this->url    = ($this->url == '') ? $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_bpjs_apotek_online'") : $this->url;
                $this->secret = ($this->secret == '') ? $base->dbgetOne("SELECT data FROM configs_rs WHERE confname='pass_apotek_online'") : $this->secret;
                $this->user_key = ($this->user_key == '') ? $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='user_key_apotek_online'") : $this->user_key;
		$this->kode_ppk = ($this->kode_ppk == '') ? $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='ppk_pelayanan_bpjs_apol'") : $this->kode_ppk;                

		/*$this->uid    = '19889';
           	$this->url      = 'https://apijkn-dev.bpjs-kesehatan.go.id/apotek-rest-dev/';
           	$this->secret   = '1tB34A815B';
           	$this->user_key = '92d3a5d562963fe66cfb0edf6a95079f';*/


                //$get_config_file = $this->get_config_file($base); // function di modules
                $conf = $get_config_file['data'];

		/*$this->uid    = ($this->uid == '') ? ($conf['user_bpjs'] != '' ? $conf['user_bpjs'] : $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='user_bpjs'")) : $this->uid;
                $this->url    = ($this->url == '') ? ($conf['link_bpjs'] != '' ? $conf['link_bpjs'] : $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_bpjs'")) : $this->url;
                $this->secret = ($this->secret == '') ? ($conf['pass_bpjs'] != '' ? $conf['pass_bpjs'] : $base->dbgetOne("SELECT data FROM configs_rs WHERE confname='pass_bpjs'")) : $this->secret;
                $this->user_key = ($this->user_key == '') ? ($conf['user_key_bpjs'] != '' ? $conf['user_key_bpjs'] : $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='user_key_bpjs'")) : $this->user_key;
  		*/
                //E: new_config_file

        }


    function sub_list($base)
    {
        $tpl = $base->_get_tpl("bpjs/apotek_online_list.html");
        $tpl->defineDynamicBlock('row');
        $start            = $this->get_var('tgl1', date('d-m-Y'));
        $end              = $this->get_var('tgl2', date('d-m-Y'));
        $tipe             = $this->get_var('tipe');
        $sep              = $this->get_var('sep');
        $status_pasien    = $this->get_var('status_pasien');
        $rm               = @intval(trim(str_replace('-', '', $this->get_var('rm'))));
        $oldrm            = $this->get_var('oldrm');
        $tagihan          = $this->get_var('tagihan',2);
        $nosep            = $this->get_var('nosep');
        $nama_pasien      = $this->get_var('nama_pasien');
        $tipe_periode     = $this->get_var('tipe_periode');
        $did              = $this->get_var('did','');

        $sql_stat = "SELECT 'Sudah Pulang' as name,'t' as id
                      UNION ALL
                     SELECT 'Belum Pulang' as name,'f' as id";
        $rs_stat = $base->dbquery($sql_stat);
        $cb_status_pasien = $rs_stat->getMenu2('status_pasien', $status_pasien, true, false, 0, ' class="textbox" id="status_pasien"');

        $sqd = "SELECT name_formal, did FROM department WHERE did NOT IN (1, 5, 17) AND dept_type = '0' ORDER BY name_formal"; //kecuali adm(17),rawat inap(5)
        $rd = $base->dbquery($sqd);
        $vdept = $rd->getMenu2('did', $did, true, false, 0, '');

        $rs_tagihan = $base->dbQuery("SELECT 'ALL' as txt, 1 as id UNION ALL SELECT 'Ada Tagihan' as txt, 2 as id UNION ALL SELECT 'Tidak Ada Tagihan' as txt, 3 as id");
        $cb_status_tagihan = $rs_tagihan->getMenu2('tagihan',$tagihan, false, false, 0, ' class="textbox" id="tagihan"');

        $firm_bpjs        = $base->dbGetOne("select data from configs_rs where confname='ifirm_bpjs'");

        $tpl->assign(array(
            'tgl1'          => $start,
            'tgl2'          => $end,
            'VRM'           => $this->get_var('rm'),
            'VOLDRM'        => $oldrm,
            'SEP'           => $this->get_var('sep'),
            'CHTRI'         => ($tipe == 't') ? 'selected="selected"' : '',
            'CHTRJ'         => ($tipe == 'f') ? 'selected="selected"' : '',
            'STATUSF'       => $statusx,
            'STATUSPASIEN'  => $cb_status_pasien,
            'CBSTATTAG'     => $cb_status_tagihan,
            'CB_DEPT'       => $vdept,
            'VNOSEP'        => $nosep,
            'VNAMA_PASIEN'  => $nama_pasien,
        ));

        $sqladd = "";

        if($tipe_periode == 'tgl_masuk'){
            $sql_periode = " date (reg_date) BETWEEN DATE ('" . $start . "') AND DATE ('" . $end . "') ";
        }else{
            $sql_periode = " date (a.discharge_date) BETWEEN DATE ('" . $start . "') AND DATE ('" . $end . "') ";
        }

        if($tipe == 't'){
            $sqladd .= " AND a.is_inpatient is true";
        }
        if($tipe == 'f'){
            $sqladd .= " AND a.is_inpatient is false";
        }

        if($status_pasien == 't'){
            $sqladd .= " AND a.is_discharged is true";
        }
        if($status_pasien == 'f'){
            $sqladd .= " AND a.is_discharged is false";
        }

        if($nama_pasien){
            $sqladd .= " AND lower(c.name_real) like lower('%".$nama_pasien."%')";
        }

        if($rm){
            $sqladd .= " AND a.pid = ".$rm;
        }

        if($oldrm){
            $sqladd .= " AND c.old_rm = ".$oldrm;
        }

        if($did){
            $sqladd .= " AND a.current_dept_nr = ".$did;
        }

        if($nosep){
            $sqladd .= " AND a.no_sep = '".$nosep."'";
        }

        $rs = $base->dbQuery("SELECT a.*,
                                      c.name_real as nama_pasien,
                                      d.name_real as dokter,
                                      (CASE WHEN a.current_dept_nr = 5 THEN 'Rawat Inap' ELSE 'Rawat Jalan' END) as tipe_reg,
                                      (CASE WHEN a.current_dept_nr = 5 THEN h.class_name ELSE j.name_short END) as dept,
                                      i.tanggal as tgl_resep,
                                      i.no_resep,
                                      c.sex
                                FROM regpatient a
                                LEFT JOIN regpatient_insurance b ON b.regpid = a.regpid AND b.ifirm_id IN ($firm_bpjs)
                                INNER JOIN person c ON c.pid = a.pid
                                INNER JOIN person d ON d.pid = a.doctor_id
                                LEFT JOIN verifikasi_bpjs e ON e.regpid = a.regpid
                                LEFT JOIN hotel_bed f ON f.hbid = a.current_bed_nr
                                LEFT JOIN hotel_room g ON g.hrid = f.hrid
                                LEFT JOIN hotel_class h ON h.hcid = g.hcid
                                INNER JOIN transaksi i ON i.noreg = a.regpid
                                LEFT JOIN department j ON j.did = a.current_dept_nr
                                WHERE ".$sql_periode."
                                ".$sqladd);
        if ($rs->EOF) {
            $tpl->Assign('row', '<tr><td align=center colspan=9>' . $base->getLang('Tidak Ada Data') . '</td></tr>');
        }
        $no = 1;
        while (!$rs->EOF) {
            $tpl->assignDynamic('row', array(
                'VNO'       => $no++,
                'VNAMA'     => $rs->fields['nama_pasien'],
                'VNORM'     => $this->get_medical_record_id($rs->fields['pid']),
                'VSEX'      => $rs->fields['sex'] == 'm' ? 'person-male.png' : 'person-female.png',
                'VSEP'      => $rs->fields['no_sep'],
                'VKARTU'    => $rs->fields['nopeg'],
                'VTGL_REG'  => date('d-m-Y H:i',strtotime($rs->fields['reg_date'])),
                'VTIPE_REG' => $rs->fields['tipe_reg'],
                'VDEPT'     => $rs->fields['dept'],
                'VTGL_RESEP'=> date('d-m-Y H:i',strtotime($rs->fields['tgl_resep'])),
                'VNO_RESEP' => $rs->fields['no_resep'],
            ));
            $tpl->parseConcatDynamic('row');
            $rs->moveNext();
        }


        $this->tpl =& $tpl;
    }

    function sub_mapping($base)
    {
        //if($this->S['userdata']->pid == 1) $base->db->debug = true;
        $tampil = $this->get_var('tampil','','txt');
        $keysearch = trim($this->get_var('keyserach','','txt'));
        $tpl = $base->_get_tpl('bpjs/apotek_online_mapping_list.html');
        $tpl->defineDynamicBlock('row');
        $addSql = "";
        if($tampil == '') $addSql .= " AND 1=2 ";

        if($keysearch != ''){
                $addSql .= " AND ( ";
                $addSql .= " LOWER(a.kode) LIKE LOWER('%".$keysearch."%') OR ";
                $addSql .= " LOWER(a.nama) LIKE LOWER('%".$keysearch."%') OR ";
                $addSql .= " LOWER(b.kode_brg) LIKE LOWER('%".$keysearch."%') OR ";
                $addSql .= " LOWER(b.nama_brg) LIKE LOWER('%".$keysearch."%') ";
                $addSql .= " )";
        }

        $sql = "SELECT a.*, b.nama_brg
                FROM mapping_obat_bpjs a
                JOIN mst_barang b ON (a.kode_brg = b.kode_brg)
                WHERE COALESCE(a.kode,'') <> ''
                {$addSql}
                ORDER BY b.nama_brg";

        $rss = $base->db->Execute($sql);
       	$p = new TeraNavbar($base);
        $p->show_page_num = true; //ngga ada nomor halaman biar querynya cepat ... 
        $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']); 
  
        $l= "";
        $links = $p->getlinks("all","on");
        if(count($links) > 0)
        {
          for ($y = 0; $y < count($links); $y++)
	  {
		  $links[$y] = str_replace("mod=apotek_online","mod=apotek_online&cmd=mapping&tampil=yes",$links[$y]);

            $l .= $links[$y] ."&nbsp;&nbsp;";
          }
          $tpl->assign('PREVNEXT',$l);
        }
        else
        {
          $tpl->assign('PREVNEXT','');
        }
 
 

        if($rs->EOF){
                if($tampil == '')
                        $tpl->assign('row','<tr><td colspan="10" style="text-align:center;">Silahkan Klik Cari Untuk Menampilkan data</td></tr>');
                else
                        $tpl->assign('row','<tr><td colspan="10" style="text-align:center;">Tidak Ada Data</td></tr>');
        }else{
                $no = ($this->get_var('row',0)*$base->kcfg['maxnum']) + 1;

                while(!$rs->EOF){
                        $tpl->assignDynamic('row',array(
                            'VNO'           => $no++,
                            'VKODE_OBAT'    => $rs->fields['kode_brg'],
                            'VNAMA_OBAT'    => $rs->fields['nama_brg'],
                            'VKODE_OBAT_BPJS' => $rs->fields['kode'],
                            'VNAMA_OBAT_BPJS' => $rs->fields['nama'],
                            'VSEDIAAN'	=> $rs->fields['sediaan'],
                            'VHARGA'        => $this->format_money($base, $rs->fields['harga']),
                        ));
                        $tpl->parseConcatDynamic('row');
			
                        $rs->moveNext();
                }
        }

        $tpl->assign(array(
            'keysearch'             => $keysearch,
        ));

        $this->tpl =& $tpl;
    }

    function sub_add_mapping_obat($base)
    {
	//$base->db->debug = true;
        $tpl = $base->_get_tpl('bpjs/apotek_online_mapping_add.html');
        $tpl->defineDynamicBlock('row');
        $obat_bpjs = $this->get_var('obat_bpjs','','txt');
        $kode_brg = $this->get_var('kode_brg','','txt');
        $keyword = $this->get_var('keyword','');
        $jenis_obat = $this->get_var('jenis_obat','0','int');
        $edit_data = $this->get_var('edit_data','0','int');
	$pattern = '/(\d+)\sSK/';

        if($obat_bpjs != ''){
                if(trim($keyword) == '' || @intval($jenis_obat) == 0){
                        $tpl->assign('row','<tr><td colspan="5" style="text-align:center;">Harap isi keyword dan pilih jenis obat</td></tr>');
                }else{
                        $uid            = $this->uid;
                        $uri            = $this->url;
                        $pas            = $this->secret;

                        $completeurl    = "$uri"."referensi/obat/".$jenis_obat."/".date('Y-m-d')."/".$keyword;
                        $api            = 'monitoring_data_klaim';
                        $timestmp       = time();
                        $petugas_id     = $_SESSION['userdata']->pid;
                        $batas_waktu_custom = ''; // dalam detik
                 	//echo $completeurl;
		//	echo 'uri ' . $uri;
       
                        // bisa di komen jika tidak ingin masuk log
                        $ok_save = $this->_save_request_apotek($base, $api, $completeurl, $petugas_id, $method, $data, $kode_trans);
                        if($ok_save['status'] == 'ok') $laodid = $ok_save['laodid'];
                        
                        $resp = $this->_send_request_apotek($base, $api, $completeurl, $this->HashBPJS($base), $uid, $timestmp, $petugas_id, $batas_waktu_custom, $laodid);
                        $response = unserialize($resp['resp']);

			//print_r($response);

                        if(!(is_array($response))){
                                $tpl->assign('row','<tr><td colspan="20" align="center">'.$resp.'</td></tr>');
                        }
                        elseif($response['metaData']['code'] == '200'){
                                $no = 1;
                                foreach($response['response']['list'] as $k => $v){	
					$sk = '';
					if (preg_match($pattern, $v['nama'], $matches)) {
        					$sk =  $matches[1];
    					}

                                        $tpl->assignDynamic('row',array(
                                                'VNO'           => $no,
                                                'VKODE'         => $v['kode'],
                                                'VNAMA'         => $v['nama'],
                                                'VHARGA'        => $v['harga'],
						'VSEDIAAN'	=> $sk,
                                                'VHARGAFORMAT'  => $this->format_money($base,$v['harga']),
                                        ));
                                        $tpl->parseConcatDynamic('row');
                                        $no++;
                                }
                        }
                        else{
                                if($response['metaData']['code'] == '-999') $message = "[".$response['metaData']['code']."] ".$response['metaData']['message'];
                                else $message = "[".$response['metaData']['code']."] ".$response['metaData']['message'];
                                $tpl->assign('row','<tr><td colspan="5" align="center">'.$message.'</td></tr>');
                        }
                }
        }

        $list_obat = $base->dbQuery("SELECT a.nama_brg||' ['||a.kode_brg||']',a.kode_brg
                                FROM mst_barang a
                                LEFT JOIN mapping_obat_bpjs b ON (a.kode_brg = b.kode_brg)
                                WHERE a.is_logistik is false and a.is_aktif is true
                                        AND (b.kode_brg IS NULL OR COALESCE(b.kode,'') = '')
                                ORDER BY a.nama_brg");
        $CBOBAT = $list_obat->getMenu2('kode_brg', $kode_brg, true, false, 0, ' class="textbox" id="kode_brg"');

        $rs_jenis_obat = $base->dbQuery("SELECT '-- Pilih Jenis Obat --' as ket, 0 as id UNION ALL
                                         SELECT 'Obat PRB' as ket, 1 as id UNION ALL
                                         SELECT 'Obat Kronis Blm Stabil' as ket, 2 as id UNION ALL
                                         SELECT 'Obat Kemoterapi' as ket, 3 as id");
        $cb_jenis_obat = $rs_jenis_obat->getMenu2('jenis_obat',$jenis_obat,false,false,false,' id="jenis_obat" class="textbox" style="width:30%;" ');

        if($edit_data == 1){
                $rso = $base->dbQuery("SELECT a.kode_brg, a.nama_brg , b.kode, b.nama
                                        FROM mst_barang a
                                        LEFT JOIN mapping_obat_bpjs b ON (a.kode_brg = b.kode_brg)
                                        WHERE a.kode_brg = '".$kode_brg."' ");
                $data_obat = $rso->fields['kode_brg']." - ".$rso->fields['nama_brg'];
                $data_obat_bpjs = $rso->fields['kode']." - ".$rso->fields['nama'];
                $CBOBAT = '<input type="hidden" name="kode_brg" id="kode_brg" value="'.$kode_brg.'" />';
        }

        $tpl->assign(array(
                'CBOBAT'        => $CBOBAT,
                'CB_JENIS_OBAT' => $cb_jenis_obat,
                'vkeyword'      => $keyword,
                'VDISDATA'      => ($obat_bpjs != '') ? '' : 'none',
                'VEDIT_DATA'    => $edit_data,
                'VDISTXT'       => $edit_data == 1 ? '' : 'none',
                'VDISTXT2'      => ($obat_bpjs != '') ? 'none' : ($edit_data == 1 ? '' : 'none'),
                'VDISCB'        => $edit_data == 1 ? 'none' : '',
                'VDISCB2'       => ($obat_bpjs != '') ? '' : ($edit_data == 1 ? 'none' : ''),
                'DATA_OBAT'     => $data_obat,
                'DATA_OBAT_BPJS'=> $data_obat_bpjs,
        ));

        $this->tpl =& $tpl;
    }

    function sub_save_mapping_obat($base)
    {
        //if($this->S['userdata']->pid == 1) $base->db->debug = true;
        $kode_brg = $this->get_var('kode_brg','','txt');
        $kode     = $this->get_var('kode','','txt');
        $nama     = $this->get_var('nama','','txt');
        $harga    = $this->get_var('harga','','txt');
        $edit_data= $this->get_var('edit_data',0,'int');
	    $sediaan  = $this->get_var('sediaan',0,'int');


        $base->db->beginTrans();
        $sql = "SELECT * FROM mapping_obat_bpjs WHERE kode_brg = '".$kode_brg."' ";
        $rs = $base->dbQuery($sql);

        $rec['kode'] = $kode;
        $rec['nama'] = $nama;
        $rec['harga'] = $harga;
	    $rec['sediaan'] = $sediaan;
        $rec['modify_id'] = $this->S['userdata']->pid;

        if($rs->EOF){
                $rec['kode_brg'] = $kode_brg;
                $rec['create_id'] = $rec['modify_id'];
                $sqli = $base->db->getInsertSql($rs, $rec);
        }else{
                $sqli = $base->db->getUpdateSql($rs, $rec);
                $mobbid = $base->dbgetOne("select nextval('mapping_obat_bpjs_backup_mobbid_seq'::regclass) as kode ");
                $ok_backup = $base->dbQuery("INSERT INTO mapping_obat_bpjs_backup
                                                SELECT *, ".$rec['modify_id'].", 'NOW()', ".$mobbid." FROM mapping_obat_bpjs WHERE kode_brg = '".$kode_brg."'  ");
        }

        $ok = $base->dbQuery($sqli);

        if($base->db->debug){
                $base->db->rollBackTrans();
                die('DEBUG');
        }

        if($ok){
                $base->db->commitTrans();
                $ret['code'] = '200';
                $ret['msg'] = 'Berhasil Mapping Data';
        }else{
                $base->db->rollBackTrans();
                $ret['code'] = '201';
                $ret['msg'] = 'Gagal Proses Mapping Data';
        }

        die(json_encode($ret));
    }

    function sub_refresh_harga_brg($base)
    {
        //if($this->S['userdata']->pid == 1) $base->db->debug = true;
        $kode_brg = $this->get_var('kode_brg');
        $rs = $base->dbQuery("SELECT a.kode_brg, b.kode
                                FROM mst_barang a
                                JOIN mapping_obat_bpjs b ON (a.kode_brg = b.kode_brg)
                              WHERE a.kode_brg = '".$kode_brg."' ");

        if($rs->EOF){
                $ret['code'] = '-';
                $ret['msg'] = 'Gagal Proses Refresh Harga, Data Brg Tidak Ada';
                die(json_encode($ret));
        }else{
                if($rs->fields['kode'] == ''){
                        $ret['code'] = '-';
                        $ret['msg'] = 'Gagal Proses Refresh Harga, Data Brg BPJS Tidak Ada';
                        die(json_encode($ret));
                }

                $uid            = $this->uid;
                $uri            = $this->url;
                $pas            = $this->secret;

                $completeurl    = "$uri"."referensi/dpho";
                $api            = 'referensi_dpho';
                $timestmp       = time();
                $petugas_id     = $_SESSION['userdata']->pid;
                $batas_waktu_custom = ''; // dalam detik
                //$this->myprint_r($completeurl);

                /*
                // bisa di komen jika tidak ingin masuk log
                $ok_save = $this->_save_request_apotek($base, $api, $completeurl, $petugas_id, $method, $data, $kode_trans);
                if($ok_save['status'] == 'ok') $laodid = $ok_save['laodid'];
                */
                $resp = $this->_send_request_apotek($base, $api, $completeurl, $this->HashBPJS($base), $uid, $timestmp, $petugas_id, $batas_waktu_custom, $laodid);
                $response = unserialize($resp['resp']);
                //var_dump($resp);
                //$this->myprint_r($response);
                if(!(is_array($response))){
                        $ret['code'] = '-';
                        $ret['msg'] = 'Gagal Proses Refresh Harga, gagal proses penarikan data BPJS';
                }
                elseif($response['metaData']['code'] == '200'){
                        if(is_array($response['response']) || $response['response'] != '') {
                                foreach($response['response']['list'] as $k => $v){
                                        if($v['kodeobat'] == $rs->fields['kode']){
                                                $harga_new = $v['harga'];
                                        }
                                }

                                $base->db->beginTrans();
                                $sqlu = "UPDATE mapping_obat_bpjs
                                                SET harga = ".$harga_new.",
                                                        modify_id = ".$this->S['userdata']->pid.",
                                                        modify_time = 'NOW()'
                                                WHERE kode_brg = '".$kode_brg."' ";

                                $mobbid = $base->dbgetOne("select nextval('mapping_obat_bpjs_backup_mobbid_seq'::regclass) as kode ");
                                $ok = $base->dbQuery("INSERT INTO mapping_obat_bpjs_backup
                                                  		echo $kode_trans . '<br>';
	              SELECT *, ".$this->S['userdata']->pid.", 'NOW()', ".$mobbid." FROM mapping_obat_bpjs WHERE kode_brg = '".$kode_brg."'  ");

                                if($ok){
                                        $ok = $base->dbQuery($sqlu);
                                }

                                if($base->db->debug == true){
                                        $base->db->rollbackTrans();
                                        die('DEBUG');
                                }

                                if($ok){
                                        $base->db->commitTrans();
                                        $ret['code'] = '200';
                                        $ret['msg'] = 'Berhasil Proses Refresh Data';
                                }else{
                                        $base->db->rollbackTrans();
                                        $ret['code'] = '-';
                                        $ret['msg'] = 'Gagal Proses Refresh Data';
                                }
                        }else{
                                $ret['code'] = $response['metaData']['code'];
                                $ret['msg'] = $response['metaData']['message'];
                        }
                }else{
                        $ret['code'] = $response['metaData']['code'];
                        $ret['msg'] = $response['metaData']['message'];
                }

                die(json_encode($ret));
        }
    }

    function sub_konfig($base)
    {
        $tpl = $base->_get_tpl("bpjs/apotek_online_konfigurasi.html");
        $this->tpl =& $tpl;
    }

    function sub_tambah_klaim($base){
	        //if($this->S['userdata']->pid == 1) $base->db->debug = true;
                $tpl = $base->_get_tpl('bpjs/apotek_online_tambah_klaim_obat.html');
                $tpl->defineDynamicBlock('row');

                $tgl1 = $this->get_var('tgl1',date('d-m-Y'),'txt');
		$tgl2 = $this->get_var('tgl2',date('d-m-Y'),'txt');
		$tgl1_filt = date('Y-m-d 00:00:00', strtotime($tgl1)); 
		$tgl2_filt = date('Y-m-d 23:59:59', strtotime($tgl2)); 
                $no_reg = $this->get_var('no_reg','','txt');
                $tipe_reg = $this->get_var('tipe_reg','','int');
                $no_rm = $this->get_var('no_rm','','txt');
                $no_rm_lama = $this->get_var('no_rm_lama','','txt');
                $no_sep = $this->get_var('no_sep','','txt');
                $did = $this->get_var('did','','int');

                $addSql = '';
                if($no_reg != ''){
                        $addSql .= " AND a.no_reg = '".trim($no_reg)."' ";
                }

                if($tipe_reg == 1){
                        $addSql .= " AND a.is_inpatient IS NOT TRUE ";
                }
                elseif($tipe_reg == 2){
                        $addSql .= " AND a.is_inpatient IS TRUE ";
                }

                if(trim($no_rm) != ''){
                        $val_norm = preg_replace("/[^0-9]/", "", $no_rm );
                        if($val_norm != '' && @intval($val_norm) > 0){
                                $addSql .= " AND a.pid = ".@intval($val_norm);
                        }
                }

                if(trim($no_rm_lama) != ''){
                        $addSql .= " AND b.old_rm = '".trim($no_rm_lama)."' ";
                }

                if(trim($no_sep) != ''){
                        $addSql .= " AND (a.no_sep LIKE '%".trim($no_sep)."%' OR v.sep LIKE '%".trim($no_sep)."%') ";
                }

                if($did != ''){
                        $addSql .= " AND a.current_dept_nr = ".$did." ";
                }

                //$this->myprint_r($this->Q); 

                $ifirm_bpjs = trim($base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs' "));
                $ifirm_bpjs_obat = trim($base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs_obat' "));

                $list_ifirm = $ifirm_bpjs;
                if($ifirm_bpjs_obat != '') $list_ifirm .= ','.$ifirm_bpjs_obat;
                

		$sql = "SELECT a.no_reg, b.name_real as nama_pasien,c.no_resep, e.last_status_code
			, coalesce(a.no_sep, v.sep) as no_sep, COALESCE(a.nopeg,b.nopeg) as nopeg, a.reg_date, a.is_inpatient
			, d.name_formal as dept, a.pid as no_rm
			, a.regpid, c.kode_trans
			FROM regpatient a
			LEFT JOIN person b ON (a.pid = b.pid)
			JOIN transaksi c ON (a.regpid = c.noreg)
			LEFT JOIN LATERAL (
    				SELECT dx.current_dept_nr
			    	FROM regpatient dx
    				WHERE LOWER(dx.no_sep) = LOWER(a.no_sep)
				      AND dx.regpid <> a.regpid
				      AND dx.current_dept_nr <> a.current_dept_nr
				      LIMIT 1
			) dx ON TRUE	
			LEFT JOIN department d ON d.did = (CASE WHEN a.current_dept_nr = 57 AND a.no_sep != '' THEN dx.current_dept_nr ELSE a.current_dept_nr END)		
			LEFT JOIN log_apotek_online e ON (c.kode_trans = e.kode_trans)
			LEFT JOIN verifikasi_bpjs v on a.regpid = v.regpid
			WHERE a.ifirm_id IN (".$list_ifirm.")				
        			AND a.ifirm_id IS NOT NULL
        			AND c.tgl_resep BETWEEN '{$tgl1_filt}' AND '{$tgl2_filt}'
				  AND (e.last_status_code IS NULL OR e.last_status_code != '200')
                                {$addSql} 
			GROUP BY a.no_reg, b.name_real,c.no_resep, e.last_status_code
        			, coalesce(a.no_sep, v.sep), COALESCE(a.nopeg, b.nopeg), a.reg_date, a.is_inpatient
        			, d.name_formal, a.pid
      	 	 		, a.regpid, c.kode_trans	
			ORDER BY c.tgl_resep DESC";

                $rss = $base->db->Execute($sql);
                $count_row = $rss->RecordCount();


                $p = new TeraNavbar($base);
                $p->show_page_num = false;
                $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
                $l = "";
                $links = $p->getlinks("all","on");

                if($count_row > $base->kcfg['maxnum'])
                {
                        for ($y = 0; $y < count($links); $y++)
                        {
                                $l .= $links[$y] ."&nbsp;&nbsp;";
                        }
                        $tpl->assign('PREVNEXT',$l);
                }else{
                        $tpl->assign('PREVNEXT','');
                }

                if($rs->EOF){
                        $tpl->assign('row','<tr><td colspan="10" style="text-align:center;">Tidak Ada Data</td></tr>');
                }else{
                        $rs_jenis_obat = $base->dbQuery("SELECT 'Obat PRB' as ket, 1 as id UNION ALL
                                                                                 SELECT 'Obat Kronis Blm Stabil' as ket, 2 as id UNION ALL
                                                                                 SELECT 'Obat Kemoterapi' as ket, 3 as id");

                        $rs_iterasi = $base->dbQuery("SELECT 'Non Iterasi' as ket, 0 as id 
							UNION ALL SELECT 'Iterasi 1X' as ket, 1 as id
							UNION ALL SELECT 'Iterasi 2X' as ket, 2 as id");

                        $no = ($this->get_var('row',0) * $base->kcfg['maxnum']) + 1;
                        while (!$rs->EOF) {
                                $rs_jenis_obat->moveFirst();
                                $rs_iterasi->moveFirst();
                                $jenis_obat = ($rs->fields['jenis_obat'] == '') ? 2 : $rs->fields['jenis_obat'];
                                $iterasi = $rs->fields['iterasi'];
                                $cb_jenis_obat = $rs_jenis_obat->getMenu2('jenis_obat['.$rs->fields['kode_trans'].']',$jenis_obat,false,false,false,' id="jenis_obat_'.$rs->fields['kode_trans'].'" ');
                                $cb_iterasi = $rs_iterasi->getMenu2('iterasi['.$rs->fields['kode_trans'].']',$iterasi,false,false,false,' id="iterasi_'.$rs->fields['kode_trans'].'" ');
                                $kirim = $input = $hapus = $log = $li_log = $stat = $stat_obat = $sukses = $txt_jenis_obat = $txt_iterasi = '';

                                if($jenis_obat == '1') $txt_jenis_obat = 'Obat PRB';
                                elseif($jenis_obat == '2') $txt_jenis_obat = 'Obat Kronis Blm Stabil';
                                elseif($jenis_obat == '3') $txt_jenis_obat = 'Obat Kemoterapi';

                                if($iterasi == '0') $txt_iterasi = 'Non Iterasi';
                                elseif($iterasi == '0') $txt_iterasi = 'Iterasi';

                                $li_log = '<li>
                                                        <span onClick="log_pengiriman('.$rs->fields['kode_trans'].');">
                                                                <i class="fa fa-clock" style="font-size: 14px; color: #1a75ff; margin-right: 5px;"></i>
                                                                <b>Log Pengiriman</b>
                                                        </span>
                                                 </li>';

                                if($rs->fields['last_status_code'] != '200'){
                                        $kirim = '<li>
                                                        <span onClick="kirim_resep('.$rs->fields['kode_trans'].', '.$rs->fields['iaid'].');">
                                                                <i class="fa fa-paper-plane" style="font-size: 14px; color: #1a75ff; margin-right: 5px;"></i>
                                                                <b>Kirim Resep</b>
                                                        </span>
                                                 </li>';

                                        $stat = '<span class="w-badge w-badge-warning">BELUM KIRIM</span>';
                                        if($rs->fields['last_status_code'] != ''){
                                                $log = $li_log;
                                                $stat = '<span class="w-badge w-badge-danger">GAGAL KIRIM</span>';
                                                if($rs->fields['last_response'] != ''){
                                                        $arr_response = unserialize($rs->fields['last_response']);
                                                        if(is_array($arr_response['metaData'])){
                                                                //$stat = '<span class="w-badge w-badge-info">['.$arr_response['metaData']['code'].'] '.$arr_response['metaData']['message'].' </span>';
                                                                $stat = '<span class="w-badge w-badge-info">GAGAL KIRIM ['.$arr_response['metaData']['code'].']</span>';
                                                        }
                                                }
                                        }
                                }else{
                                        $stat = '<span class="w-badge w-badge-success">BERHASIL KIRIM RESEP</span>';
                                      
                                        $hapus = '
                                                        <span onClick="hapus_resep('.$rs->fields['kode_trans'].');">
                                                                <i class="fa fa-times" style="font-size: 14px; color: #1a75ff; margin-right: 5px;"></i>
                                                                <b>Hapus Pengiriman Resep</b>
                                                        </span>
                                                 ';

                                        $log = $li_log;
                                        $sukses = 't';
                                }

                                $tot_item = @intval($rs->fields['sum_racikan'] + $rs->fields['sum_nonracikan']);
                                $tot_kirim = @intval($rs->fields['sum_kirim']);
                                if($tot_kirim == 0){
                                        $stat_obat = '<span class="w-badge w-badge-warning">BELUM KIRIM</span>';
                                }elseif($tot_item <= $tot_kirim){
                                        $stat_obat = '<span class="w-badge w-badge-success">SUDAH KIRIM</span>';
                                }elseif($tot_item > $tot_kirim){
                                        $stat_obat =  '<span class="w-badge w-badge-danger">SEBAGIAN KIRIM</span>';
                                }
	
				$iter_txt = '';
				if($rs->fields['iter'] != '')
					$iter_txt = '<p style="font-style: italic; display: inline; color: red;"> (Iter Ke ' . $rs->fields['iter'] . ') </p>';

                                $detail_resep = "<b>No. Resep : </b>".$rs->fields['no_resep'];
                                $tpl->assignDynamic('row',array(
                                        'VNO'                           => $no,
                                        'VIDENTITAS_PASIEN'     => $rs->fields['nama_pasien']."<br>".$rs->fields['no_reg']." / ".$this->get_medical_record_id($rs->fields['no_rm']) . $iter_txt,
                                        'VSEP'                          => $rs->fields['no_sep'],
                                        'VNO_KARTU'                     => $rs->fields['nopeg'],
                                        'VTIPE_REGIS'           => $rs->fields['is_inpatient'] == 't' ? 'Rawat Inap' : 'Rawat Jalan',
                                        'VTGL_MASUK'            => date('d F Y',strtotime($rs->fields['reg_date'])),
                                        'VDEPT'                         => $rs->fields['dept'],
                                        'VDETAIL_RESEP'         => $detail_resep,
                                        'VJENIS_OBAT'           => ($sukses == 't') ? $txt_jenis_obat : $cb_jenis_obat,
                                        'VITERASI'                      => ($sukses == 't') ? $txt_iterasi : $cb_iterasi,
                                        'VFUNGSI'                       => $fungsi,
                                        'VINPUT_OBAT'           => $input_obat,
                                        'VNO_RESEP'             => $rs->fields['no_resep'],
                                        'VNO_RESEP_BPJS'        => ($rs->fields['no_resep_bpjs'] != '') ? str_pad($rs->fields['no_resep_bpjs'],5,"0",STR_PAD_LEFT) : '',
                                        'VNO_APOTIK'            => $rs->fields['no_apotik'],
                                        'VKD_TRANS'             => $rs->fields['kode_trans'],
                                        'VKIRIM_RESEP'          => $kirim,
                                        'VINPUT_OBAT'           => $input,
                                        'VHAPUS_RESEP'          => $hapus,
                                        'VLOG_PENGIRIMAN'       => $log,
                                        'VSTAT'                 => $stat,
                                        'VSTAT_OBAT'            => $stat_obat,
					'VITER_ID'		=> $rs->fields['iaid']
                                ));
                                $tpl->parseConcatDynamic('row');
                                $no++;
                                $rs->moveNext();
                        }
                }

                $rs_tipe_reg = $base->dbQuery("SELECT 'RAWAT JALAN' as ket, 1 as id UNION ALL
                                                                           SELECT 'RAWAT INAP' as ket, 2 as id");
                $cb_tipe_reg = $rs_tipe_reg->getMenu2('tipe_reg',$tipe_reg,true,false,false,' id="tipe_reg" class="textbox" ');

                $rs_dept = $base->dbQuery("SELECT name_formal, did FROM department ORDER BY name_formal");
                $cb_dept = $rs_dept->getMenu2('did',$did,true,false,false,' id="did" class="textbox" ');

                $tpl->assign(array(
                        'MOD'                   => $this->get_var('mod','','txt'),
                        'CMD'                   => $this->get_var('cmd','','txt'),
                        'TGL1'                  => $tgl1,
                        'TGL2'                  => $tgl2,
                        'NO_REG'                => $no_reg,
                        'CB_TIPE_REG'   => $cb_tipe_reg,
                        'NO_RM'                 => $no_rm,
                        'NO_RM_LAMA'    => $no_rm_lama,
                        'NO_SEP'                => $no_sep,
                        'CB_DEPT'               => $cb_dept,
                ));

                $this->tpl = $tpl;


    }

	function sub_klaim_obat($base)
	{
	     // if($this->S['userdata']->pid == 1) $base->db->debug = true;	
	    $tpl = $base->_get_tpl('bpjs/apotek_online_klaim_obat.html');
            $tpl->defineDynamicBlock('row');

            $tgl1      = $this->get_var('tgl1',      date('d-m-Y'), 'txt');
            $tgl2      = $this->get_var('tgl2',      date('d-m-Y'), 'txt');
            $tgl3      = $this->get_var('tgl3',      date('d-m-Y'), 'txt');
            $no_reg    = $this->get_var('no_reg',    '', 'txt');
            $tipe_reg  = $this->get_var('tipe_reg',  '', 'int');
            $no_rm     = $this->get_var('no_rm',     '', 'txt');
            $no_rm_lama= $this->get_var('no_rm_lama','', 'txt');
            $no_sep    = $this->get_var('no_sep',    '', 'txt');
            $did       = $this->get_var('did',       '', 'int');
            $jenis_obat= $this->get_var('jenis_obat','');
            $no        = 1;
 
            $addSql = '';

            if ($no_reg != '') {
                $addSql .= " AND a.no_reg = '" . trim($no_reg) . "' ";
            }

            if ($tipe_reg == 1) {
                $addSql .= " AND a.is_inpatient IS NOT TRUE ";
            } elseif ($tipe_reg == 2) {
                $addSql .= " AND a.is_inpatient IS TRUE ";
            }

            if (trim($no_rm) != '') {
                $val_norm = preg_replace("/[^0-9]/", "", $no_rm);
                if ($val_norm != '' && intval($val_norm) > 0) {
                    $addSql .= " AND a.pid = " . intval($val_norm);
                }
            }

            if (trim($no_rm_lama) != '') {
                $addSql .= " AND b.old_rm = '" . trim($no_rm_lama) . "' ";
            }

            if (trim($no_sep) != '') {
                $addSql .= " AND a.no_sep = '" . trim($no_sep) . "' ";
            }

            if ($did != '') {
                $addSql .= " AND a.current_dept_nr = " . intval($did) . " ";
            }

            if ($jenis_obat != '') {
                $addSql .= " AND CAST(e.jenis_obat AS INTEGER) = " . intval($jenis_obat);
            }

            // -------------------------------------------------------------------------
            // 3. Ambil konfigurasi ifirm
            // -------------------------------------------------------------------------
            $ifirm_bpjs      = trim($base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs' "));
            $ifirm_bpjs_obat = trim($base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs_obat' "));

            $list_ifirm = $ifirm_bpjs;
            if ($ifirm_bpjs_obat != '') {
                $list_ifirm .= ',' . $ifirm_bpjs_obat;
            }

            // -------------------------------------------------------------------------
            // 4. Proses hanya jika tombol submit ditekan
            // -------------------------------------------------------------------------
            if ($this->get_var('doSubmit', '', 'txt') == '') {
                $tpl->assign('row', '<tr><td colspan="14" style="text-align:center;">Silahkan Klik Cari Untuk Menampilkan data</td></tr>');
                $tpl->assign('PREVNEXT', ''); 
            }

            // -------------------------------------------------------------------------
            // 5. Kirim request ke API BPJS
            // -------------------------------------------------------------------------
            $data = array(
                'kdppk'     => $this->kode_ppk,
                'KdJnsObat' => $jenis_obat,
                'JnsTgl'    => 'TGLRSP',
                'TglMulai'  => date('Y-m-d H:i:s', strtotime($tgl1)),
                'TglAkhir'  => date('Y-m-d H:i:s', strtotime($tgl2)),
            );

            $uid        = $this->uid;
            $uri        = $this->url;
            $completeurl= $uri . "daftarresep";
            $api        = 'daftar_resep';
            $method     = 'POST';
            $timestmp   = time();
            $petugas_id = $_SESSION['userdata']->pid;
            $batas_waktu_custom = '';

            $ok_save = $this->_save_request_apotek($base, $api, $completeurl, $petugas_id, $method, $data, $kode_trans);
            if ($ok_save['status'] == 'ok') {
                $laodid = $ok_save['laodid'];
                $data   = $ok_save['data'];
            }

            if (empty($laodid) && $this->get_var('doSubmit', '', 'txt') != '') {
                $tpl->assign('row', '<tr><td colspan="14" style="text-align:center;">Tidak ada data</td></tr>');
                $tpl->assign('PREVNEXT', '');
                
            }

            $resp     = $this->_send_request_apotek($base, $api, $completeurl, $this->HashBPJS($base), $uid, $timestmp, $petugas_id, $batas_waktu_custom, $laodid, $method, $data, $kode_trans);
            $response = unserialize($resp['resp']);

            if (empty($response['response']) && $this->get_var('doSubmit', '', 'txt') != '') {
                $tpl->assign('row', '<tr><td colspan="14" style="text-align:center;">Tidak ada data</td></tr>');
                $tpl->assign('PREVNEXT', '');
                
            }

            // -------------------------------------------------------------------------
            // 6. *** OPTIMASI UTAMA ***
            //    Kumpulkan semua no_apotik & meta dari response API ke dalam array
            //    supaya bisa query 1x dengan IN (...) — tidak lagi N query di dalam loop
            // -------------------------------------------------------------------------

            // Map: no_apotik => data dari API (KDJNSOBAT, NOSEP_KUNJUNGAN, NOKARTU, dsb.)
            $api_map = array();
            foreach ($response['response'] as $val) {
                $no_apotik = $val['NOAPOTIK'];
                if ($no_apotik != '') {
                    $api_map[$no_apotik] = $val;
                }
            }

            if (empty($api_map) && $this->get_var('doSubmit', '', 'txt') != '') {
                $tpl->assign('row', '<tr><td colspan="14" style="text-align:center;">Tidak ada data</td></tr>');
                $tpl->assign('PREVNEXT', '');
                
            }

            // Escape setiap no_apotik untuk IN clause (hindari SQL injection)
            $escaped_apotik = array();
            foreach (array_keys($api_map) as $apotik) {
                $escaped_apotik[] = "'" . addslashes($apotik) . "'";
            }
            $in_apotik = implode(',', $escaped_apotik);

            // -------------------------------------------------------------------------
            // 7. Satu query untuk semua no_apotik sekaligus
            // -------------------------------------------------------------------------
            $sql = "SELECT a.no_reg, b.name_real AS nama_pasien, c.no_resep
                        , a.no_sep, COALESCE(a.nopeg, b.nopeg) AS nopeg, a.reg_date, a.is_inpatient
                        , d.name_formal AS dept, a.pid AS no_rm
                        , a.regpid, c.kode_trans
                        , e.no_apotik, e.last_status_code, e.last_response
                        , e.jenis_obat, e.iterasi
                        , SUM(CASE WHEN f.kode_trans_d IS NOT NULL THEN 1 ELSE 0 END) AS sum_nonracikan
                        , SUM(CASE WHEN g.kode_trans_d IS NOT NULL THEN 1 ELSE 0 END) AS sum_racikan
                        , SUM(CASE WHEN h.laoiid      IS NOT NULL THEN 1 ELSE 0 END) AS sum_kirim
                        , e.no_resep_bpjs
                    FROM regpatient a
                    JOIN person b           ON (a.pid = b.pid)
                    JOIN transaksi c        ON (a.regpid = c.noreg)
                    LEFT JOIN (
                        SELECT current_dept_nr, regpid, no_sep
                        FROM   regpatient
                        ORDER  BY current_dept_nr, regpid DESC
                    ) dx ON UPPER(a.no_sep) = UPPER(dx.no_sep)
                        AND a.regpid != dx.regpid
                        AND a.current_dept_nr != dx.current_dept_nr
                    LEFT JOIN department d  ON d.did = (CASE WHEN a.current_dept_nr = 57 THEN dx.current_dept_nr ELSE a.current_dept_nr END)
                    JOIN log_apotek_online e       ON (c.kode_trans = e.kode_trans)
                    JOIN transaksi_d f             ON (c.kode_trans = f.kode_trans)
                    LEFT JOIN transaksi_puyer_d g  ON (f.kode_trans_d = g.kode_trans_d)
                    LEFT JOIN log_apotek_online_item h
                        ON (c.kode_trans = h.kode_trans
                        AND (CASE WHEN h.jenis_obat = 'racikan' THEN g.kode_brg = g.kode_brg ELSE f.kode_brg = h.kode_brg END))
                    WHERE a.ifirm_id IN ({$list_ifirm})
                    AND a.ifirm_id IS NOT NULL
                    AND e.last_status_code IS NOT NULL
                    AND DATE(c.tgl_resep) BETWEEN DATE('{$tgl1}') AND DATE('{$tgl2}')
                    AND e.no_apotik IN ({$in_apotik})
                    {$addSql}
                    GROUP BY a.no_reg, b.name_real, c.no_resep
                        , a.no_sep, COALESCE(a.nopeg, b.nopeg), a.reg_date, a.is_inpatient
                        , d.name_formal, a.pid
                        , a.regpid, c.kode_trans
                        , e.no_apotik, e.last_status_code, e.last_response
                        , e.jenis_obat, e.iterasi
                        , e.no_apotik, e.no_resep_bpjs
                    ORDER BY c.tgl_resep DESC";

            $rss = $base->db->Execute($sql);

            // -------------------------------------------------------------------------
            // 8. Index hasil query by no_apotik => array of rows
            //    (satu no_apotik bisa punya lebih dari 1 row jika ada beberapa resep)
            // -------------------------------------------------------------------------
            $db_map = array();
            if ($rss && !$rss->EOF) {
                while (!$rss->EOF) {
                    $row_apotik = $rss->fields['no_apotik'];
                    if (!isset($db_map[$row_apotik])) {
                        $db_map[$row_apotik] = array();
                    }
                    $db_map[$row_apotik][] = $rss->fields;
                    $rss->moveNext();
                }
            }

            // -------------------------------------------------------------------------
            // 9. Loop response API — lookup ke $db_map, tanpa query lagi
            // -------------------------------------------------------------------------
            $has_filter = ($no_rm != '' || $no_sep != '' || $no_reg != '' || $did != '' || $tipe_reg != '');

            foreach ($api_map as $no_apotik => $val) {

                // Label jenis obat dari kode API
                $txt_jenis_obat1 = '';
                if ($val['KDJNSOBAT'] == '1')      $txt_jenis_obat1 = 'Obat PRB';
                elseif ($val['KDJNSOBAT'] == '2')  $txt_jenis_obat1 = 'Obat Kronis Blm Stabil';
                elseif ($val['KDJNSOBAT'] == '3')  $txt_jenis_obat1 = 'Obat Kemoterapi';

                // Tidak ada data DB untuk no_apotik ini
                if (!isset($db_map[$no_apotik]) || empty($db_map[$no_apotik])) {

                    // Jika ada filter aktif, skip (sama seperti logika continue original)
                    if ($has_filter) {
                        $no++;
                        continue;
                    }

                    // Tampilkan dari data API saja
                    $tpl->assignDynamic('row', array(
                        'VNO'               => $no,
                        'VIDENTITAS_PASIEN' => $val['NAMA'],
                        'VSEP'              => $val['NOSEP_KUNJUNGAN'],
                        'VNO_KARTU'         => $val['NOKARTU'],
                        'VTIPE_REGIS'       => '-',
                        'VTGL_MASUK'        => '-',
                        'VDEPT'             => '',
                        'VJENIS_OBAT'       => $txt_jenis_obat1,
                        'VITERASI'          => '',
                        'VFUNGSI'           => '',
                        'VINPUT_OBAT'       => '',
                        'VNO_RESEP'         => '-',
                        'VNO_RESEP_BPJS'    => $val['NORESEP'],
                        'VNO_APOTIK'        => $val['NOAPOTIK'],
                        'VKD_TRANS'         => '',
                        'VKIRIM_RESEP'      => '',
                        'VHAPUS_RESEP'      => '',
                        'VLOG_PENGIRIMAN'   => '',
                        'VSTAT'             => '<span class="w-badge w-badge-success">BERHASIL KIRIM RESEP</span>',
                        'VSTAT_OBAT'        => '<span class="w-badge w-badge-success">SUDAH KIRIM</span>',
                    ));
                    $tpl->parseConcatDynamic('row');
                    $no++;
                    continue;
                }

                // Ada data DB — render tiap row yang match
                foreach ($db_map[$no_apotik] as $fields) {

                    $iterasi      = $fields['iterasi'];
                    $txt_iterasi  = ($iterasi == '0') ? 'Non Iterasi' : 'Iterasi';

                    $sukses = '';
                    $kirim  = '';
                    $input  = '';
                    $hapus  = '';
                    $log    = '';

                    $li_log = '<li>
                                    <span onClick="log_pengiriman(' . $fields['kode_trans'] . ');">
                                        <i class="fa fa-clock" style="font-size:14px;color:#1a75ff;margin-right:5px;"></i>
                                        <b>Log Pengiriman</b>
                                    </span>
                            </li>';

                    if ($fields['last_status_code'] != '200') {
                        // Belum / gagal kirim
                        $kirim = '<li>
                                        <span onClick="kirim_resep(' . $fields['kode_trans'] . ');">
                                            <i class="fa fa-paper-plane" style="font-size:14px;color:#1a75ff;margin-right:5px;"></i>
                                            <b>Kirim Resep</b>
                                        </span>
                                </li>';

                        $stat = '<span class="w-badge w-badge-warning">BELUM KIRIM</span>';

                        if ($fields['last_status_code'] != '') {
                            $log  = $li_log;
                            $stat = '<span class="w-badge w-badge-danger">GAGAL KIRIM</span>';

                            if ($fields['last_response'] != '') {
                                // unserialize hanya dipanggil jika last_response tidak kosong
                                $arr_response = unserialize($fields['last_response']);
                                if (is_array($arr_response) && is_array($arr_response['metaData'])) {
                                    $stat = '<span class="w-badge w-badge-info">GAGAL KIRIM [' . $arr_response['metaData']['code'] . ']</span>';
                                }
                            }
                        }
                    } else {
                        // Berhasil kirim
                        $stat = '<span class="w-badge w-badge-success">BERHASIL KIRIM RESEP</span>';
                        $input = '<li>
                                        <span onClick="input_obat(' . $fields['kode_trans'] . ');">
                                            <i class="fa fa-edit" style="font-size:14px;color:#1a75ff;margin-right:5px;"></i>
                                            <b>Input Obat</b>
                                        </span>
                                </li>';
                        $hapus = '<li>
                                        <span onClick="hapus_resep(' . $fields['kode_trans'] . ');">
                                            <i class="fa fa-times" style="font-size:14px;color:#1a75ff;margin-right:5px;"></i>
                                            <b>Hapus Pengiriman Resep</b>
                                        </span>
                                </li>';
                        $log    = $li_log;
                        $sukses = 't';
                    }

                    // Hitung status obat
                    $tot_item  = intval($fields['sum_racikan']) + intval($fields['sum_nonracikan']);
                    $tot_kirim = intval($fields['sum_kirim']);
                    if ($tot_kirim == 0) {
                        $stat_obat = '<span class="w-badge w-badge-warning">BELUM KIRIM</span>';
                    } elseif ($tot_item <= $tot_kirim) {
                        $stat_obat = '<span class="w-badge w-badge-success">SUDAH KIRIM</span>';
                    } else {
                        $stat_obat = '<span class="w-badge w-badge-danger">SEBAGIAN KIRIM</span>';
                    }

                    $no_resep_bpjs_display = ($fields['no_resep_bpjs'] != '')
                        ? str_pad($fields['no_resep_bpjs'], 5, "0", STR_PAD_LEFT)
                        : '';

                    $detail_resep = "<b>No. Resep : </b>" . $fields['no_resep'];

                    $tpl->assignDynamic('row', array(
                        'VNO'               => $no,
                        'VIDENTITAS_PASIEN' => $fields['nama_pasien'] . "<br>" . $fields['no_reg'] . " / " . $this->get_medical_record_id($fields['no_rm']),
                        'VSEP'              => $fields['no_sep'],
                        'VNO_KARTU'         => $fields['nopeg'],
                        'VTIPE_REGIS'       => ($fields['is_inpatient'] == 't') ? 'Rawat Inap' : 'Rawat Jalan',
                        'VTGL_MASUK'        => date('d F Y', strtotime($fields['reg_date'])),
                        'VDEPT'             => $fields['dept'],
                        'VDETAIL_RESEP'     => $detail_resep,
                        'VJENIS_OBAT'       => $txt_jenis_obat1,
                        'VITERASI'          => ($sukses == 't') ? $txt_iterasi : $cb_iterasi,
                        'VFUNGSI'           => $fungsi,
                        'VINPUT_OBAT'       => $input,
                        'VNO_RESEP'         => $fields['no_resep'],
                        'VNO_RESEP_BPJS'    => $no_resep_bpjs_display,
                        'VNO_APOTIK'        => $fields['no_apotik'],
                        'VKD_TRANS'         => $fields['kode_trans'],
                        'VKIRIM_RESEP'      => $kirim,
                        'VHAPUS_RESEP'      => $hapus,
                        'VLOG_PENGIRIMAN'   => $log,
                        'VSTAT'             => $stat,
                        'VSTAT_OBAT'        => $stat_obat,
                    ));
                    $tpl->parseConcatDynamic('row');
                    $no++;
                }
	    }

	    $rs_tipe_reg = $base->dbQuery("SELECT 'RAWAT JALAN' as ket, 1 as id UNION ALL
                        SELECT 'RAWAT INAP' as ket, 2 as id");
                $cb_tipe_reg = $rs_tipe_reg->getMenu2('tipe_reg', $tipe_reg, true, false, false, ' id="tipe_reg" class="textbox" ');

                $rs_jenis_obat = $base->dbQuery("SELECT 'Obat PRB' as ket, 1 as id UNION ALL
                                    SELECT 'Obat Kronis Blm Stabil' as ket, 2 as id UNION ALL
                                    SELECT 'Obat Kemoterapi' as ket, 3 as id");
                $cb_jenis_obat = $rs_jenis_obat->getMenu2('jenis_obat', $jenis_obat, true, false, false, 'class="textbox" id="jenis_obat" ');

                $rs_dept = $base->dbQuery("SELECT name_formal, did FROM department ORDER BY name_formal");
                $cb_dept = $rs_dept->getMenu2('did', $did, true, false, false, ' id="did" class="textbox" ');

	       $tpl->assign(array(
                    'MOD'                   => $this->get_var('mod', '', 'txt'),
                    'CMD'                   => $this->get_var('cmd', '', 'txt'),
                    'TGL1'                  => $tgl1,
                    'TGL2'                  => $tgl2,
                    'TGL3'                  => $tgl3,
                    'NO_REG'                => $no_reg,
                    'CB_TIPE_REG'   => $cb_tipe_reg,
                    'CB_JNS_OBT'            => $cb_jenis_obat,
                    'NO_RM'                 => $no_rm,
                    'NO_RM_LAMA'    => $no_rm_lama,
                    'NO_SEP'                => $no_sep,
                    'CB_DEPT'               => $cb_dept,
                ));
	
	    $this->tpl = $tpl;
        } 


        function sub_log_pengiriman_resep($base)
        {
                $tpl = $base->_get_tpl('bpjs/log_pengiriman_detail.html');
                $tpl->defineDynamicBlock('row');
                $kode_trans = $this->get_var('kode_trans','','int');

                $list_api = array(
                        'simpan_resep'          => 'Resep -> Simpan Resep',
                        'hapus_resep'           => 'Resep -> Hapus Resep',
			'insert_obat'		=> 'Obat -> Simpan Obat',
			'delete_obat'		=> 'Obat -> Hapus Obat'
                );

                $rs = $base->dbQuery("SELECT a.* , b.name_real as petugas
                                        FROM log_apotek_online_d a
                                        LEFT JOIN person b ON (a.create_id = b.pid)
                                        WHERE a.kode_trans = ".$kode_trans."
                                        AND a.api IN ('simpan_resep', 'hapus_resep', 'insert_obat', 'delete_obat')
                                        ORDER BY a.laodid DESC");

                if($rs->EOF){
                        $tpl->assign('row','<tr><td colspan="10" style="text-align:center;">Tidak Ada Data</td></tr>');
                }else{
                        while(!$rs->EOF){
                                $txt_request = (unserialize($rs->fields['data_request']));
                                if(is_array($txt_request)){
                                        $req = str_replace("Array","","<pre>".print_r($txt_request,true)."</pre>");
                                        //$req = $this->_munculin_json($txt_request);
                                }else{
                                        if($txt_request)
                                                $req = $txt_request;
                                        else
                                                $req = htmlentities($rs->fields['data_request']);
                                }

                                $txt_response = (unserialize($rs->fields['data_response']));
                                if(is_array($txt_response)){
                                        $res = str_replace("Array","","<pre>".print_r($txt_response,true)."</pre>");
                                        //$res = $this->_munculin_json($txt_response);
                                }else{
                                        if($txt_response)
                                                $res = $txt_response;
                                        else
                                                $res = htmlentities($rs->fields['data_response']);
                                }

                                $tpl->assignDynamic('row',array(
                                        'VTANGGAL'      => date('d-m-Y H:i:s',strtotime($rs->fields['create_time'])),
                                        'VAPI'          => $list_api[$rs->fields['api']],
                                        'VURL'          => $rs->fields['completeurl'],
                                        'VSTATUS_CODE'  => $rs->fields['status_code'],
                                        'VLAODID'       => $rs->fields['laodid'],
                                        'VDATA_RESPONSE'=> $res,
                                        'VDATA_REQUEST' => $req,
                                        'VPETUGAS'      => $rs->fields['petugas'],
                                ));
                                $tpl->parseConcatDynamic('row');

                                $rs->moveNext();
                        }
                }
                $this->tpl = $tpl;
            }


        function sub_log_perubahan_item($base){
                $tpl = $base->_get_tpl('bpjs/log_perubahan_item.html');
                $tpl->defineDynamicBlock('row');
                $kode_brg = $this->get_var('kode_brg','','txt');

                $rs = $base->dbQuery("SELECT a.*, b.name_real as nama_petugas
                                        FROM mapping_obat_bpjs_backup a
                                        LEFT JOIN person b ON (a.delete_by = b.pid)
                                      WHERE a.kode_brg = '".$kode_brg."'
                                      ORDER BY a.delete_time DESC");

                if($rs->EOF){
                        $tpl->assign('row','<tr><td colspan="5" style="text-align:center;">Tidak Ada Data</td></tr>');
                }else{
                        while(!$rs->EOF){
                                $tpl->assignDynamic('row',array(
                                        'VTGL'          => date('d-m-Y H:i:s',strtotime($rs->fields['delete_time'])),
                                        'VPETUGAS'      => $rs->fields['nama_petugas'],
                                        'VKODE'         => $rs->fields['kode'],
                                        'VNAMA'         => $rs->fields['nama'],
                                        'VHARGA'        => $this->format_money($base,$rs->fields['harga']),
                                ));
                                $tpl->parseConcatDynamic('row');
                                $rs->moveNext();
                        }
                }

                $rso = $base->dbQuery("SELECT kode_brg, nama_brg FROM mst_barang WHERE kode_brg = '".$kode_brg."' ");
                $tpl->assign(array(
                        'VKODE_BRG'     => $rso->fields['kode_brg'],
                        'VNAMA_BRG'     => $rso->fields['nama_brg'],
                ));

                $this->tpl = $tpl;
        }

        function sub_kirim_resep($base)
        {
                //if($this->S['userdata']->pid == 1) $base->db->debug = true;
                $kode_trans = $this->get_var('kode_trans','','int');
                $jenis_obat = $this->get_var('jenis_obat','','txt');
                $iterasi = $this->get_var('iterasi','','txt');
		$iaid = $this->get_var('iaid', 0, 'int');

                $ret = array();

                $ifirm_bpjs = trim($base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs' "));
                $ifirm_bpjs_obat = trim($base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs_obat' "));

                $list_ifirm = $ifirm_bpjs;
                if($ifirm_bpjs_obat != '') $list_ifirm .= ','.$ifirm_bpjs_obat;

                $rs = $base->dbQuery("SELECT a.kode_trans, b.no_sep, c.bpjs_dept_code, c.did, c.name_formal, COALESCE(d.tgl_sep,b.tgl_sep) as tgl_sep, d.bpjsid, a.no_resep, a.tanggal
                                        FROM transaksi a
                                        JOIN regpatient b ON (a.noreg = b.regpid)
                                        LEFT JOIN (
                            			SELECT current_dept_nr, regpid, no_sep
                            			FROM regpatient
                            			ORDER BY current_dept_nr, regpid DESC
                       	 		) dx ON UPPER(b.no_sep) = UPPER(dx.no_sep) AND b.regpid != dx.regpid and b.current_dept_nr != dx.current_dept_nr
                        		LEFT JOIN department c ON c.did = (CASE WHEN b.current_dept_nr = 57  THEN dx.current_dept_nr ELSE b.current_dept_nr END) 
                                        LEFT JOIN verifikasi_bpjs d ON (trim(b.no_sep) = trim(d.sep))
                                        WHERE a.kode_trans = ".$kode_trans."
                                        AND b.ifirm_id IN (".$list_ifirm.") ");

                if($rs->EOF){
                        $ret['code'] = '201';
                        $ret['msg'] = 'Data Resep Tidak Ada !';
                        die(json_encode($ret));
                }else{
                        $bpjs_dept_code = trim($rs->fields['bpjs_dept_code']);
                        if($rs->fields['did'] == '5'){ // ranap
                                $bpjs_dept_code = 'IPD';
                        }

                        if(trim($bpjs_dept_code) == ''){
                                $ret['code'] = '201';
                                $ret['msg'] = 'Proses Gagal, Department '.$rs->fields['name_formal'].' Belum di setting kode BPJS';
                                die(json_encode($ret));
                        }

                        if($rs->fields['bpjsid'] == ''){
                                $ret['code'] = '201';
                                $ret['msg'] = 'Proses Gagal, Data SEP tidak ditemukan pada SIMRS, harap lakukan sinkronisasi SEP';
                                die(json_encode($ret));
                        }

                        if($rs->fields['tgl_sep'] == ''){
                                $ret['code'] = '201';
                                $ret['msg'] = 'Proses Gagal, Tgl. SEP kosong, harap lakukan sinkronisasi SEP';
                                die(json_encode($ret));
                        }

                        $uid            = $this->uid;
                        $uri            = $this->url;
                        $pas            = $this->secret;
 
			$no_sep = $rs->fields['no_sep'];	
	
                        $data           = array(
                                'TGLSJP'        => date('Y-m-d H:i:s'),//, strtotime($rs->fields['tgl_sep'])),
                                'REFASALSJP'    => $no_sep,
                                'POLIRSP'       => $bpjs_dept_code,
                                'KDJNSOBAT'     => $jenis_obat,
                                //'NORESEP'       => "12347",//$rs->fields['no_resep'], // dipindah ke _save_request_apotek
                                'IDUSERSJP'     => 'USR-01',
                                'TGLRSP'        => date('Y-m-d', strtotime($rs->fields['tanggal'])).' 00:00:00',
                                'TGLPELRSP'     => date('Y-m-d', strtotime($rs->fields['tanggal'])).' 00:00:00',
                                'KdDokter'      => '0',
                                'iterasi'       => $iterasi
                        );
	
                        $completeurl    = "$uri"."sjpresep/v3/insert";
                        $api            = 'simpan_resep';
                        $method         = 'POST';
                        $timestmp       = time();
                        $petugas_id     = $_SESSION['userdata']->pid;
                        $batas_waktu_custom = ''; // dalam detik
              

                        $ok_save = $this->_save_request_apotek($base, $api, $completeurl, $petugas_id, $method, $data, $kode_trans);
                        if($ok_save['status'] == '-1'){
                                $ret['code'] = '201';
                                $ret['msg'] = 'Gagal Proses Simpan Log, Nomer Resep untuk BPJS Sudah lebih dari 5 digit';
                                die(json_encode($ret));
                        }
                        if($ok_save['status'] == 'ok') {
                                $laodid = $ok_save['laodid'];
                                $data = $ok_save['data']; // ambil lagi dari respon ok_save
                        }

                        if($laodid){
                                $resp = $this->_send_request_apotek($base, $api, $completeurl, $this->HashBPJS($base), $uid, $timestmp, $petugas_id, $batas_waktu_custom, $laodid, $method, $data, $kode_trans);
                               	$data_resp = json_encode($resp);
				
				die($data_resp);
                        }else{
                                $ret['code'] = '201';
                                $ret['msg'] = 'Gagal Proses Simpan Log';
                                die(json_encode($ret));
                        } 
                }
        }


        function sub_hapus_resep($base)
        {
                $kode_trans = $this->get_var('kode_trans','','int');
                $rs = $base->dbQuery("SELECT a.no_resep_bpjs, a.no_apotik, c.no_sep
                                        FROM log_apotek_online a
                                        JOIN transaksi b ON (a.kode_trans = b.kode_trans)
                                        JOIN regpatient c ON (b.noreg = c.regpid)
                                      WHERE a.kode_trans = ".$kode_trans." ");

                if($rs->EOF){
                        $ret['code'] = '201';
                        $ret['msg'] = 'Gagal Proses Hapus, Data Resep Tidak Ditemukan';
                        die(json_encode($ret));
                }else{
                        if($rs->fields['no_resep_bpjs'] == '' && $rs->fields['no_apotik'] == ''){
                                $ret['code'] = '201';
                                $ret['msg'] = 'Gagal Proses Hapus, Data SJP Tidak Ditemukan';
                                die(json_encode($ret));
                        }

                        $uid            = $this->uid;
                        $uri            = $this->url;
                        $pas            = $this->secret;

                        $data           = array(
                                'nosjp'         => $rs->fields['no_apotik'],
                                'refasalsjp'    => $rs->fields['no_sep'],
                                'noresep'       => str_pad($rs->fields['no_resep_bpjs'],5,"0",STR_PAD_LEFT),
                        );

                        //$this->myprint_r($data);

                        $completeurl    = "$uri"."hapusresep";
                        $api            = 'hapus_resep';
                        $method         = 'DELETE';
                        $timestmp       = time();
                        $petugas_id     = $_SESSION['userdata']->pid;
                        $batas_waktu_custom = ''; // dalam detik
                        //$this->myprint_r($completeurl);

                        $ok_save = $this->_save_request_apotek($base, $api, $completeurl, $petugas_id, $method, $data, $kode_trans);
                        if($ok_save['status'] == 'ok') {
                                $laodid = $ok_save['laodid'];
                                $data = $ok_save['data']; // ambil lagi dari respon ok_save
                        }

                        if($laodid){
                                $resp = $this->_send_request_apotek($base, $api, $completeurl, $this->HashBPJS($base), $uid, $timestmp, $petugas_id, $batas_waktu_custom, $laodid, $method, $data, $kode_trans);
                                if($resp['code'] == '200'){
                                        // Jika berhasil API hapus resep, maka hapus data log detail item yg sudha terkirim
                                        $ok_hapus = $base->dbQuery("DELETE FROM log_apotek_online_item WHERE kode_trans = ".$kode_trans." ");

                                        // Reset data log
                                        $ok_log = $base->dbQuery("UPDATE log_apotek_online
                                                                        SET no_apotik = NULL,
                                                                                last_status_code = NULL,
                                                                                last_request = NULL,
                                                                                last_response = NULL
                                                                        WHERE kode_trans = ".$kode_trans." ");
                                }

                                die(json_encode($resp));
                        }else{
                                $ret['code'] = '201';
                                $ret['msg'] = 'Gagal Proses Simpan Log';
                                die(json_encode($ret));
                        }
                }
        }
	function sub_hapus_obat($base)
	{
		//if($this->S['userdata']->pid == 1) $base->db->debug = true;
		$no_sjp 	= $this->get_var('no_sjp');
                $no_resep 	= $this->get_var('no_resep');
                $kd_obat 	= $this->get_var('kd_obat');
		$kd_trans 	= $this->get_var('kd_trans');
		$tipe_obat	= $this->get_var('tipe_obat');
		$uid            = $this->uid;
                $uri            = $this->url;
                $pas            = $this->secret;
		$completeurl 	= "$uri"."/pelayanan/obat/hapus";
		$data           = array(
                                'nosepapotek'	=> $no_sjp,
                                'noresep'       => $no_resep,
                                'kodeobat'    	=> $kd_obat,
				'tipeobat'	=> $tipe_obat,
		);

		//myprint_r($data);

		$api            = 'delete_obat';
                $method         = 'DELETE';
                $timestmp       = time();
                $petugas_id     = $_SESSION['userdata']->pid;
                $batas_waktu_custom = ''; // dalam detik
                //$this->myprint_r($completeurl);

		$ok_save = $this->_save_request_apotek($base, $api, $completeurl, $petugas_id, $method, $data, $kd_trans);
                if($ok_save['status'] == 'ok') {
                        $laodid = $ok_save['laodid'];
                }

                $resp = $this->_send_request_apotek($base, $api, $completeurl, $this->HashBPJS($base), $uid, $timestmp, $petugas_id, $batas_waktu_custom, $laodid, $method, $data, $kode_trans);	
	
		//myprint_r($resp);	
		if($resp['code'] == '200'){
			$ok_log = $base->dbQuery("DELETE FROM log_apotek_online_item WHERE kd_obat = '$kd_obat' AND kode_trans = '$kd_trans'");	
			$resp['msg'] = 'Berhasil Hapus Data Obat';
			die(json_encode($resp));
		}else{
                        $ret['code'] = $resp['code'];
                        $ret['msg'] = $resp['msg'];
                        die(json_encode($ret));
                }

		//myprint_r($resp);
	}
        function sub_insert_obat($base)
        {
		//$base->db->debug = true;
                $no_sjp = $this->get_var('no_sjp','','txt');
                $no_resep = $this->get_var('no_resep','','txt');
                $kd_obat = $this->get_var('kd_obat','','txt');
                $nm_obat = $this->get_var('nm_obat','','txt');
                $signa1 = $this->get_var('signa1','','txt');
                $signa2 = $this->get_var('signa2','','txt');
                $jml = $this->get_var('jml','','int');
                $jho = $this->get_var('jho','','int');
                $cat = $this->get_var('cat','','txt');
                $jenis_obat = $this->get_var('jenis_obat','','txt');
                $kode_trans = $this->get_var('kode_trans','','int');
                $kode_brg = $this->get_var('kode_brg','','txt');
                $jenis_obat = $this->get_var('jenis_obat','','txt');
                $biaya_tagihan = $this->get_var('biaya_tagihan','','int');
		$jenis_kemasan = $this->get_var('jenis_kemasan','','txt');
		$permintaan_racikan = $this->get_var('permintaan_racikan','');		
		$kd_trans_d = $this->get_var('kode_trans_d','','int'); 

		if($jenis_obat=='racikan'){	
			$data           = array(
                        	'NOSJP'         => $no_sjp,
                        	'NORESEP'       => $no_resep,
				'JNSROBT'	=> $jenis_kemasan,
                        	'KDOBT'         => $kd_obat,
                        	'NMOBAT'        => $nm_obat,
                        	'SIGNA1OBT'     => $signa1,
                        	'SIGNA2OBT'     => $signa2,
				'PERMINTAAN'    => $permintaan_racikan,
                        	'JMLOBT'        => $jml,
                        	'JHO'           => $jho,
                        	'CatKhsObt'     => $cat,
                	);
		}else{
                	$data           = array(
                        	'NOSJP'         => $no_sjp,
                        	'NORESEP'       => $no_resep,
                        	'KDOBT'         => $kd_obat,
                        	'NMOBAT'        => $nm_obat,
                        	'SIGNA1OBT'     => $signa1,
                        	'SIGNA2OBT'     => $signa2,
                        	'JMLOBT'        => $jml,
                        	'JHO'           => $jho,
                        	'CatKhsObt'     => $cat,
                	);
		}

                //$this->myprint_r($data);
                //die();

                $uid            = $this->uid;
                $uri            = $this->url;
                $pas            = $this->secret;

                if($jenis_obat == 'racikan')
                        $completeurl    = "$uri"."obatracikan/v3/insert";
                else
                        $completeurl    = "$uri"."obatnonracikan/v3/insert";

                $api            = 'insert_obat';
                $method         = 'POST';
                $timestmp       = time();
                $petugas_id     = $_SESSION['userdata']->pid;
                $batas_waktu_custom = ''; // dalam detik
                //$this->myprint_r($completeurl);

                $ok_save = $this->_save_request_apotek($base, $api, $completeurl, $petugas_id, $method, $data, $kode_trans);
                if($ok_save['status'] == 'ok') {
                        $laodid = $ok_save['laodid'];
                }

                if($laodid){
                        $resp = $this->_send_request_apotek($base, $api, $completeurl, $this->HashBPJS($base), $uid, $timestmp, $petugas_id, $batas_waktu_custom, $laodid, $method, $data, $kode_trans);
                        if($resp['code'] == '200'){ // Jika berhasil kirim

                                $base->db->beginTrans();
                                //Simpan table log item
                                $ok_item = $base->dbQuery("INSERT INTO log_apotek_online_item (no_sjp, no_resep, kd_obat, nm_obat, signa1, signa2, jml, jho, cat, create_id, create_time, kode_trans, laodid, kode_brg, jenis_obat, biaya_tagihan)
                                        VALUES ('".$no_sjp."', '".$no_resep."', '".$kd_obat."', '".$nm_obat."', '".$signa1."', '".$signa2."', ".@floatval($jml).", ".@floatval($jho).", '".$cat."', ".$this->S['userdata']->pid.", 'NOW()', ".$kode_trans.", ".$laodid.", '".$kode_brg."', '".$jenis_obat."', ".@floatval($biaya_tagihan).")");

                                if($base->db->debug == true){
                                        $base->db->rollbackTrans();
                                        die('DEBUG');
                                }

                                if($ok_item){
                                        $base->db->commitTrans();
                                }else{
                                        $base->db->rollbackTrans();
                                }
//
                        }
                        die(json_encode($resp));
                }else{
                        $ret['code'] = '201';
                        $ret['msg'] = 'Gagal Proses Simpan Log';
                        die(json_encode($ret));
                }
        }


        function sub_monitoring_obat($base)
        {
                //$base->db->debug = true;
                $tpl = $base->_get_tpl("bpjs/apotek_online_monitoring_obat.html");
                $tpl->defineDynamicBlock('row');
                $bulan = $this->get_var('bulan',date('m'),'int');
                $tahun = $this->get_var('tahun',date('Y'),'int');
                $jenis_obat = $this->get_var('jenis_obat',0,'int');
                $status = $this->get_var('status',0,'int');
                $doSearch = $this->get_var('doSearch','','txt');
                $dp = new dateparse;

                if($doSearch != ''){
                        $uid            = $this->uid;
                        $uri            = $this->url;
                        $pas            = $this->secret;

                        $completeurl    = "$uri"."monitoring/klaim/{$bulan}/{$tahun}/{$jenis_obat}/{$status}";
                        $api            = 'monitoring_data_klaim';
                        $timestmp       = time();
                        $petugas_id     = $_SESSION['userdata']->pid;
                        $batas_waktu_custom = ''; // dalam detik
                        //$this->myprint_r($completeurl);

			//echo 'cek ' . $completeurl;

                        /*
                        // bisa di komen jika tidak ingin masuk log
                        $ok_save = $this->_save_request_apotek($base, $api, $completeurl, $petugas_id, $method, $data, $kode_trans);
                        if($ok_save['status'] == 'ok') $laodid = $ok_save['laodid'];
                        */
                        $resp = $this->_send_request_apotek($base, $api, $completeurl, $this->HashBPJS($base), $uid, $timestmp, $petugas_id, $batas_waktu_custom, $laodid);
                        $response = unserialize($resp['resp']);
                        if(!(is_array($response))){
                                $tpl->assign('row','<tr><td colspan="20" align="center">'.$resp.'</td></tr>');
                        }
                        elseif($response['metaData']['code'] == '200'){
                                if(is_array($response['response']) || $response['response'] != '') {
                                                if(is_array($response['response'])){
                                                        $no = 1;

                                                        foreach($response['response']['listsep'] as $k => $v){

                                                                $tpl->assignDynamic('row',array(
                                                                        'vno' => $no,
                                                                ));

                                                                foreach($v as $kk => $vv){
                                                                        $tpl->assignDynamic('row',array(
                                                                                'v'.$kk   => $vv,
                                                                        ));
                                                                }

                                                                $no++;
                                                                $tpl->parseConcatDynamic('row');
                                                        }
                                                }else{
                                                        $tpl->assign('row','<tr><td colspan="20" align="center">Data Respon Tidak Valid</td></tr>');
                                                }
                                }else{
                                        $tpl->assign('row','<tr><td colspan="20" align="center">Data Respon Kosong</td></tr>');
                                }
                                //$this->myprint_r($response);
                        }else{
                                if($response['metaData']['code'] == '-999') $message = "[".$response['metaData']['code']."] ".$response['metaData']['message'];
                                else $message = "[".$response['metaData']['code']."] ".$response['metaData']['message'];
                                $tpl->assign('row','<tr><td colspan="20" align="center">'.$message.'</td></tr>');
                        }
                }else{
                        $tpl->assign('row','<tr><td colspan="20" align="center">Tidak Ada Data</td></tr>');
                }

                $min = $max = date('Y');
                $rs_apt = $base->dbQuery("SELECT MIN(DATE_PART('YEAR',tgl_resep)) as min, MAX(DATE_PART('YEAR',tgl_resep)) as max FROM transaksi");
                if(!$rs_apt->EOF){
                        $min = $rs_apt->fields['min'];
                        $max = $rs_apt->fields['max'];
                        if($max < date('Y')) $max = date('Y');
                }

                $rs_jenis_obat = $base->dbQuery("SELECT 'Semua' as ket, 0 as id UNION ALL
                                                                                 SELECT 'Obat PRB' as ket, 1 as id UNION ALL
                                                                                 SELECT 'Obat Kronis Blm Stabil' as ket, 2 as id UNION ALL
                                                                                 SELECT 'Obat Kemoterapi' as ket, 3 as id");
                $cb_jenis_obat = $rs_jenis_obat->getMenu2('jenis_obat',$jenis_obat,false,false,false,'  style="width: 100%" id="jenis_obat" class="textbox" ');

                $rs_status = $base->dbQuery("SELECT 'Belum diverifikasi' as ket, 0 as id UNION ALL
                                                                         SELECT 'Sudah Verifikasi' as ket, 1 as id");
                $cb_status = $rs_status->getMenu2('status',$status,false,false,false,'  style="width: 100%" id="status" class="textbox" ');

                $tpl->assign(array(
                        'CB_BULAN'              => "<select name='bulan' id='bulan' style='width: 100%' >".$dp->get_combo_option_month_long($bulan)."</select>",
                        'CB_TAHUN'              => "<select name='tahun' id='tahun'  style='width: 100%' >".$dp->get_combo_option_year($tahun,$min,$max)."</select>",
                        'CB_JENIS_OBAT' => $cb_jenis_obat,
                        'CB_STATUS'             => $cb_status,
                        'MOD'                   => $this->get_var('mod','','txt'),
                ));

                $this->tpl = $tpl;
        }

	function getKodeBulan($base, $bulan)
	{
    		$map = [
		        1 => 'A',  // Januari
		        2 => 'B',  // Februari
		        3 => 'C',
		        4 => 'D',
		        5 => 'E',
		        6 => 'F',
		        7 => 'G',
		        8 => 'H',
		        9 => 'I',
		        10 => 'J',
		        11 => 'K',
		        12 => 'L'
		];

    		return $map[(int)$bulan];
	}

	function _get_no_resep($base, $jenis_obat){
		$bulan = date('n');       // bulan tanpa leading zero
		$tahun = date('Y');
	    	$kodeBulan = $this->getKodeBulan($base, $bulan);

		// Tentukan format LIKE berdasarkan jenis obat
		if ($jenis_obat == 3) {
		        // Kemoterapi
		        $prefix = $kodeBulan . 'K';
		        $digit  = 3;
	    	} else {
		        // Non kemoterapi
		        $prefix = $kodeBulan;
		        $digit  = 4;
		}

	    	// Ambil nomor terakhir bulan ini
    		$sql = "SELECT no_resep_bpjs
		        FROM log_apotek_online
		        WHERE no_resep_bpjs LIKE '".$prefix."%'
		        AND EXTRACT(MONTH FROM create_time) = ".$bulan."
		        AND EXTRACT(YEAR FROM create_time) = ".$tahun."
		        ORDER BY no_resep_bpjs DESC
		        LIMIT 1";

		$last = $base->dbGetOne($sql);

		if ($last) {
		        // Ambil angka terakhir
		        $lastNumber = (int)substr($last, strlen($prefix));
		        $newNumber  = $lastNumber + 1;
    		} else {
        		$newNumber = 1;
    		}

    		// Format dengan leading zero
    		$formattedNumber = str_pad($newNumber, $digit, '0', STR_PAD_LEFT);

    		return $prefix . $formattedNumber;	
	}

        function _save_request_apotek($base, $api, $url, $petugas_id, $method = 'GET', $data = '', $kode_trans = '', $laodid = '', $data_response = '', $status_kirim = 'f', $arrheader = '', $status_code = ''){
                //if($this->S['userdata']->pid == 1) $base->db->debug = true;

		//print_r($data);
                $base->db->beginTrans();
                if($kode_trans != '' && $api == 'simpan_resep'){
                        $rs_data = $base->dbQuery("SELECT * FROM log_apotek_online WHERE kode_trans = ".$kode_trans." ORDER BY laoid ASC ");
                        //B: Proses generate no_resep_bpjs
                        if($data['NORESEP'] == ''){ // Kondisi API insert resep (simpan resep) belum ada nomer resep bulanan
                                if($rs_data->fields['no_resep_bpjs'] != '') {
                                        $data['NORESEP'] = $rs_data->fields['no_resep_bpjs'];
                                }else { 	
					$data['NORESEP'] = $this->_get_no_resep($base, $data['KDJNSOBAT']); 
                                        if(strlen($data['NORESEP']) > 5){ // Info BPJS tidak boleh lebih dari 5 digit
                                                $ret['status'] = '-1';
                                                return $ret;
                                        }
                                }
                        } 

                        if($rs_data->EOF){
                                $ok = $base->dbQuery("INSERT INTO log_apotek_online (kode_trans,create_id, create_time, modify_id, modify_time,no_resep_bpjs)
							VALUES (".$kode_trans.",".$petugas_id.", 'NOW()', ".$petugas_id.", 'NOW()', '".$data['NORESEP']."')");
                        }elseif($rs_data->fields['last_status_code'] != '200'){ // jika sebelumnya belum berhasil
                                $ok = $base->dbQuery("UPDATE log_apotek_online SET
                                                                modify_id = ".$petugas_id." ,
                                                                modify_time = 'NOW()'
                                                        WHERE kode_trans = ".$kode_trans." ");
                        }
                        //E: Proses generate no_resep_bpjs
                }

                if($laodid == ''){
                        $laodid = $base->dbGetOne("SELECT nextval('log_apotek_online_d_laodid_seq')");
                        if($kode_trans == '') $data_kode_trans = 'null';
                        else $data_kode_trans = $kode_trans;
                        $ok = $base->dbQuery("INSERT INTO log_apotek_online_d (laodid, api, kode_trans, data_request, create_id, create_time, modify_id, modify_time, completeurl, method)
                                        VALUES (".$laodid.", '".$api."', ".$data_kode_trans.", '".serialize($data)."', ".$petugas_id.", 'NOW()', ".$petugas_id.", 'NOW()', '".$url."', '".$method."') ");
                }else{
                        $ok = $base->dbQuery("UPDATE log_apotek_online_d SET
                                                        modify_id = ".$petugas_id." ,
                                                        modify_time = 'NOW()' ,
                                                        data_request = '".serialize($data)."',
                                                        data_response = '".$data_response."' ,
                                                        arrheader = '".$arrheader."' ,
                                                        status_code = '".$status_code."' ,
                                                        status_kirim = '".$status_kirim."'
                                                WHERE laodid = ".$laodid." ");
                }

                if(($ok) && $status_kirim == 't' && $kode_trans != '' && $api == 'simpan_resep'){
                        //if($this->S['userdata']->pid == 1) $base->db->debug = true;
                        //cek log_apotek_online saat status_kirim true
                        $insert = $update = false;
                        if($rs_data->EOF){
                                $insert = true;
                        }else{
                                if($rs_data->fields['last_status_code'] != '200'){ // jika sebelumnya belum berhasil, update data last
                                        $update = true;
                                }
                        }

                        $no_apotik = '';
                        if(($insert) || ($update)){
                                $arr_data_response = unserialize($data_response);
                                if(is_array($arr_data_response['response']))
                                        $no_apotik = $arr_data_response['response']['noApotik'];
                        }

                        $jenis_obat = $data['KDJNSOBAT'];
                        $iterasi = $data['iterasi'];

                        if($insert){
                                $ok = $base->dbQuery("INSERT INTO log_apotek_online (kode_trans, no_apotik, last_status_code, last_response, last_request, create_id, create_time, modify_id, modify_time, jenis_obat, iterasi)
                                                        VALUES (".$kode_trans.", '".$no_apotik."', '".$status_code."', '".$data_response."', '".serialize($data)."', ".$petugas_id.", 'NOW()', ".$petugas_id.", 'NOW()', '".$jenis_obat."', '".$iterasi."')");
                        }elseif($update){
                                $ok = $base->dbQuery("UPDATE log_apotek_online SET
                                                                modify_id = ".$petugas_id." ,
                                                                modify_time = 'NOW()' ,
                                                                no_apotik = '".$no_apotik."' ,
                                                                last_status_code = '".$status_code."' ,
                                                                last_response = '".$data_response."' ,
                                                                last_request = '".serialize($data)."' ,
                                                                jenis_obat = '".$jenis_obat."' ,
                                                                iterasi = '".$iterasi."'
                                                        WHERE kode_trans = ".$kode_trans." ");
                        }
                }

                if($base->db->debug == true){
                        //$base->db->rollbackTrans();
                        //die('DEBUG');
                }

                if($ok){
                        $base->db->commitTrans();
                        $ret['data'] = $data;
                        $ret['laodid'] = $laodid;
                        $ret['status'] = 'ok';
                }else{
                        $base->db->rollbackTrans();
                        $ret['status'] = 'failed';
                }

                return $ret;
        }

        function _send_request_apotek($base, $api, $url, $hashsignature, $uid, $timestmp, $petugas_id, $batas_waktu_custom = '', $laodid = '', $method = 'GET', $data = '', $kode_trans = '')
        {
		//print_r($data, $url);
		//echo 'url '. $url;
                //if($this->S['userdata']->pid == 1) $base->db->debug = true;
                if($batas_waktu_custom == '')
                        $batas_waktu    = $this->batas_waktu_apotek_online;

                $user_key = $this->user_key;
                //$url = "https://apijkn-dev.bpjs-kesehatan.go.id/apotek-rest-dev/referensi/dpho";
                $session = curl_init($url);
                $arrheader =  array(
                        'X-cons-id: '.$uid,
                        'X-timestamp: '.$timestmp,
                        'X-signature: '.$hashsignature,
                        'user_key: '.$user_key,
                        'Accept: application/json'
                );
                //myprint_r($arrheader);
		if($url == 'https://apijkn-dev.bpjs-kesehatan.go.id/apotek-rest-dev/monitoring/klaim/5/2024/0/0'){
                        //if($this->S['userdata']->pid == 1) $this->myprint_r($url);
                        //if($this->S['userdata']->pid == 1) $this->myprint_r($arrheader);
                }
               // if($this->S['userdata']->pid == 1) $this->myprint_r($data);

                curl_setopt($session, CURLOPT_URL, $url);
                curl_setopt($session, CURLOPT_VERBOSE, 0);
                curl_setopt($session , CURLOPT_HTTPHEADER, $arrheader);
                curl_setopt($session , CURLOPT_RETURNTRANSFER, true);
                curl_setopt($session , CURLOPT_CUSTOMREQUEST, $method);
                if(is_array($data)){
                        $json_data = json_encode($data);
                        curl_setopt($session , CURLOPT_POSTFIELDS,$json_data);
                }
                curl_setopt($session , CURLOPT_FOLLOWLOCATION , true);
                curl_setopt($session , CURLOPT_HTTP_VERSION , CURL_HTTP_VERSION_1_1);

                if($batas_waktu_custom != '') $batas_waktu = $batas_waktu_custom; // finger_jkn

                curl_setopt($session,CURLOPT_CONNECTTIMEOUT,$batas_waktu); //Limit
                curl_setopt($session,CURLOPT_TIMEOUT,$batas_waktu); //Limit

                $result = curl_exec($session);
                //myprint_r($session); 
		if(curl_errno($session) == 28){ // cek apakah si waktu akses url na melebihi batas waktu
                        $response['metaData']['code'] = -999;
                        $response['metaData']['message'] = 'Waktu akses lebih dari waktu yang ditentukan ('.$batas_waktu.' detik) ';
                }elseif (curl_errno($session)) {
                        $error_msg = curl_error($session);
                        $response['metaData']['code'] = -995;
                        $response['metaData']['message'] = 'Error cUrl : '.$error_msg.' ('.curl_errno($session).')';
                }else{
                        $response = json_decode($result, true);
                }

		//print_r($response);

                curl_close($session);  // Seems like good practice
                if(is_array($response)){
                        if(!is_array($response['response'])){ // Jika parameter 'response' ternyata tidak bernilai array, di proses decrypt
                                $response['response'] = $this->_decripsi_respon_bpjs($uid, $this->secret, $response['response'], $timestmp);
                                //$this->myprint_r($response);
                        }
                        $resp = serialize($this->_replace_char($response, "'", "`"));
                }else{
                        $resp = str_replace("'", "`", $response);
                }

                if($resp == ''){ // Kalo hasilnya kosong, di show result curl nya
                        $resp = $result;
                }
                //$this->myprint_r($resp);
                $status_kirim = 't';
		//echo 'url ' . $url;
		//print_r($data);
                if($laodid != ''){
                        $ok_save = $this->_save_request_apotek($base, $api, $url, $petugas_id, $method, $data, $kode_trans, $laodid, $resp, $status_kirim, serialize($arrheader), $response['metaData']['code']);
                        if($ok_save['status'] == 'ok') $ok = true;
                        else $ok = false;
                }else
                        $ok = true;

                if($ok){
                        $data_return['msg'] = $response['metaData']['message'];
                        $data_return['code'] = $response['metaData']['code'];
                        if($api != 'simpan_resep'){
                                $data_return['resp'] = $resp;
                        }
                        return $data_return;
                }else{
                        $data_return['msg'] = 'Gagal simpan data';
                        $data_return['code'] = '400';
                        return $data_return;
                }
        }


        function _replace_char($arr, $from, $to) /*{{{*/
        {
                if(is_array($arr)){
                        $ret_data = array();
                        foreach($arr as $k => $v){
                                if(is_array($v)){
                                        $ret_data[$k] = $this->_replace_char($v, $from, $to);
                                }else{
                                        $ret_data[$k] = str_replace($from, $to, $v);
                                }
                        }
                        return $ret_data;
                }else{
                        return $arr;
                }

        } /*}}}*/

        function sub_input_obat($base)
        {
		//if($this->S['userdata']->pid == 1) $base->db->debug = true;
                $tpl = $base->_get_tpl('bpjs/apotek_online_input_obat.html');
                $tpl->defineDynamicBlock(array('row','row_d'));
                $kode_trans = $this->get_var('kode_trans','','int');
                
		$rs = $base->dbQuery("SELECT b.duration, d.no_reg, get_name(d.pid) as nama_pasien, format_rm(d.pid) as no_rm
                                		        , a.no_resep, d.no_sep, e.kode, e.harga, e.nama, e.modify_time as tgl_mapping, e.sediaan
                		                        , f.no_apotik, f.no_resep_bpjs
		                                        , (CASE WHEN h.laoiid IS NOT NULL THEN 't' ELSE 'f' END) as sudah_kirim
							,gl.kode_brg, b.kode_brg as kode_brg_utama,
                                                        d.regpid,b.signa, b.banyak,
                                                        gl.kode_satuan, b.jumlah  AS subtotal, br.nama_brg, b.kode_trans_d, gl.subid,
                                                        (CASE WHEN gl.kode_brg='OBT00000' THEN b.nama_barang ELSE br.nama_brg END) AS nama_barang,
                                                        CASE WHEN gl.kode_brg='OBT00000' THEN MAX(b.banyak) ELSE SUM(abs(gl.vol)) END AS qty, if.ifirm_name,a.notlp, a.tanggal
                                                        ,(CASE WHEN d.pid=0 THEN age(d.lahir_bebas) ELSE age(c.date_birth) END) as usia, b.is_dijamin,
                                                        (CASE WHEN d.pid=0 THEN d.lahir_bebas ELSE c.date_birth END) as tgl_lahir, a.kode_gk, gl.gltid, d.is_inpatient,a.no_antrian as antrian,
							(CASE WHEN b.kode_brg!='OBT00000' THEN '1' ELSE '0' END) as jenis_obat, bpr.status_obat
                                        FROM transaksi a
                                        INNER JOIN transaksi_d b ON(a.kode_trans=b.kode_trans)
                                        INNER JOIN gl_transdetail gl ON(gl.gttid_type=b.kode_trans_d)
                                        INNER JOIN regpatient d ON(a.noreg=d.regpid)
                                        INNER JOIN person c ON(c.pid=d.pid)
					INNER JOIN mst_barang br ON (br.kode_brg=gl.kode_brg)
					LEFT JOIN bill_patient_row bpr ON b.kode_trans_d = bpr.bill_id
                                        LEFT JOIN insurance_firm if ON(if.ifirm_id=d.ifirm_id)
					LEFT JOIN mapping_obat_bpjs e ON (br.kode_brg = e.kode_brg)
                                        LEFT JOIN log_apotek_online f ON (a.kode_trans = f.kode_trans)
                                        LEFT JOIN log_apotek_online_item h ON (a.kode_trans = h.kode_trans AND br.kode_brg = h.kode_brg)
                                        WHERE a.kode_trans={$kode_trans} AND gl.gttid=10 AND gl.kode_brg IS NOT NULL AND gl.kode_gk IS NOT NULL AND gl.vol IS NOT NULL
                                                        AND gl.reff_date IS NOT NULL AND gl.kode_satuan IS NOT NULL
                                        GROUP BY  b.signa,b.kode_trans_d, gl.subid, a.nama_pasien, c.addr_str1, a.tanggal, a.dr_luar, a.no_resep, a.norm, d.no_reg,
							e.kode, e.nama, e.harga, e.modify_time, e.sediaan, h.laoiid
                		                        , f.no_apotik, f.no_resep_bpjs, bpr.status_obat,
                                                        d.current_dept_nr,d.regpid,d.current_bed_nr,b.nama_barang, br.nama_brg, gl.kode_satuan, b.jumlah, b.kode_brg, br.nama_brg, gl.kode_brg,if.ifirm_name,c.pid,a.notlp, a.tanggal,a.no_antrian
                                                        ,(CASE WHEN d.pid=0 THEN age(d.lahir_bebas) ELSE age(c.date_birth) END), b.is_dijamin, a.kode_gk, gl.gltid, d.is_inpatient
                                        ORDER BY b.kode_trans_d, gl.subid DESC");

                $no_sep = $rs->fields['no_sep'];		
	

                if($rs->EOF){
                        $tpl->assign('row','<tr><td colspan="5" style="text-align:center;">Tidak Ada Data</td></tr>');
                }else{
                        $pasien = $rs->fields['nama_pasien']." / ".$rs->fields['no_reg']." / ".$rs->fields['no_rm'];
                        $no_resep = $rs->fields['no_resep'];
                        $no_apotik = $rs->fields['no_apotik'];
                        $no_resep_bpjs = $rs->fields['no_resep_bpjs'];
                        while (!$rs->EOF) {
                                $signa1 = $signa2 = $durasi = '';
                                if(trim($rs->fields['signa']) != ''){
					
                                        $pos_dd = strpos(strtolower($rs->fields['signa']), "dd");
                                        if(@intval($pos_dd) >= 1){
                                                $arr_signa = explode("dd", strtolower(trim($rs->fields['signa'])));
                                                $signa1 = (@floatval($arr_signa[0]) > 3) ? @floatval(3) : @floatval($arr_signa[0]) ;
                                                $signa2 = (@floatval($arr_signa[1]) > 1) ? @floatval(1) : @floatval($arr_signa[1]);
	
                                                $durasi = @floatval($rs->fields['qty']) / ($signa1 * $signa2);
                                        }else{
                                                $scode = $base->dbGetOne("SELECT scode FROM signa WHERE TRIM(LOWER(sdesc)) = TRIM(LOWER('".$rs->fields['signa']."'))");
                                                $pos_dd = strpos(strtolower($scode), "dd");
                                                if(@intval($pos_dd) >= 1){
                                                        $arr_signa = explode("dd", strtolower(trim($scode)));
                                                        $signa1 = (@floatval($arr_signa[0]) > 3) ? @floatval(3) : @floatval($arr_signa[0]) ;
                                                	$signa2 = (@floatval($arr_signa[1]) > 1) ? @floatval(1) : @floatval($arr_signa[1]);	
 	
                                                        $durasi = @floatval($rs->fields['qty']) / ($signa1 * $signa2);
                                                }else{
							$signa1 = @floatval(3);
							$signa2 = @floatval(1);
							$durasi = @floatval($rs->fields['qty']) / ($signa1 * $signa2);
						}
                                        }
                                }

				if($rs->fields['jenis_obat'] == '1'){
					$racikan = 'f';
				}else{
					$racikan = 't';
				}
			
				if(@floatval($rs->fields['harga']) < 50000){
					$faktor_pelayanan = @floatval(0.28);
				}else if(@floatval($rs->fields['harga']) == 50000 && @floatval($rs->fields['harga']) < 250000 ){
					$faktor_pelayanan = @floatval(0.26);
				}else if (@floatval($rs->fields['harga']) == 250000 && @floatval($rs->fields['harga']) < 500000 ){
					$faktor_pelayanan = @floatval(0.21);
				}else if(@floatval($rs->fields['harga']) == 500000 && @floatval($rs->fields['harga']) < 1000000 ){
					$faktor_pelayanan = @floatval(0.16);
				}else if(@floatval($rs->fields['harga']) == 100000 && @floatval($rs->fields['harga']) < 5000000 ){
					$faktor_pelayanan = @floatval(0.11);
				}else if (@floatval($rs->fields['harga']) == 5000000 && @floatval($rs->fields['harga']) < 10000000 ){
					$faktor_pelayanan = @floatval(0.9);
				}else{
					$faktor_pelayanan = @floatval(0.7);
				}

                                if(@floatval($rs->fields['duration']) > 0) $durasi = $rs->fields['duration'];
				$tgl_mapping = date('d-m-Y H:i:s', strtotime($rs->fields['tgl_mapping']));
				
				if($rs->fields['status_obat'] == 1){
                                         $durasi = 30;
                                }

                                if($rs->fields['sudah_kirim'] == 't'){
                                        $fungsi = '';
                                }else{
                                        $fungsi = '<input type="button" value="Input" class="btn btn-input-obat" id="btn_input_'.$rs->fields['kode_brg'].'" onClick="inputData(\''.$rs->fields['kode_brg'].'\',\''.$rs->fields['nama_brg'].'\',\''.$rs->fields['jenis_obat'].'\',\''.$signa1.'\',\''.$signa2.'\','.@floatval($rs->fields['qty']).','.@floatval($rs->fields['subtotal']).','.@floatval(ceil($durasi)).', \''.$racikan.'\', '.@floatval($rs->fields['harga']).', \''.$rs->fields['kode'].'\', \''.$rs->fields['nama'].'\', \''.$tgl_mapping.'\', \''.@floatval($rs->fields['banyak']).'\',\''.@floatval($rs->fields['kode_trans_d']).'\',\''.$faktor_pelayanan.'\',\''.$rs->fields['sediaan'].'\');" />';
                                }
				
				$disp_racikan = "display: none;";
		
				if($rs->fields['jenis_obat'] != 1){
					$disp_racikan = "";
				}	

                                $tpl->assignDynamic('row',array(
                                        'VOBAT'                 => $rs->fields['kode_brg']." - ".$rs->fields['nama_brg'],
                                        'VJENIS'                => ($rs->fields['jenis_obat'] == '1') ? 'Non Racikan' : 'Racikan',
                                        'VSIGNA'                => $rs->fields['signa'],
                                        'VQTY'                  => @floatval($rs->fields['qty'])." ".$rs->fields['kode_satuan'],
                                        'VFUNGSI'               => $fungsi,
					'VTRANSD'		=> $rs->fields['kode_trans_d'],
                                	'VRCKN'			=> $disp_racikan	
				));
                                $tpl->parseConcatDynamic('row');

                                $rs->moveNext();
                        }
                }

       	  	$uid            = $this->uid;
                $uri            = $this->url;
                $pas            = $this->secret;
 
		$completeurl  	= "$uri"."pelayanan/obat/daftar/".$no_apotik;
                $api            = 'get_daftar_obat';
                $timestmp       = time();
                $petugas_id     = $_SESSION['userdata']->pid;
                $batas_waktu_custom = ''; // dalam detik
                        //echo $completeurl;
                //      echo 'uri ' . $uri;

                        // bisa di komen jika tidak ingin masuk log
                $ok_save = $this->_save_request_apotek($base, $api, $completeurl, $petugas_id, $method, $data, $kode_trans);
                if($ok_save['status'] == 'ok') $laodid = $ok_save['laodid'];

                $resp = $this->_send_request_apotek($base, $api, $completeurl, $this->HashBPJS($base), $uid, $timestmp, $petugas_id, $batas_waktu_custom, $laodid);
                $response = unserialize($resp['resp']);	

                if(empty($response['response']['listobat'])){
			$tpl->assign('row_d','');
		}else{
			foreach($response['response']['listobat'] as $jum => $val){
				$kode_brg = $base->dbGetOne("SELECT kode_brg FROM mapping_obat_bpjs WHERE kode LIKE '%".$val['kodeobat']."%'");
			
                        	$addItem = 'addItem(\''.$kode_brg.'\', \''.$val['namaobat'].'\', \''.$val['signa1'].'\', \''.$val['signa2'].'\', '.@floatval($val['hari']).', '.@floatval($val['jumlah']).', '.@floatval($val['harga']).', \''.$rs_d->fields['jenis_obat'].'\', \''.$val['kodeobat'].'\', \''.$val['tipeobat'].'\');';
                                //echo $addItem;
				$tpl->assignDynamic('row_d',array(
                                        'ADDITEM'       => $addItem,
                                ));
                                $tpl->parseConcatDynamic('row_d');
                	}
		}

		$rs_jenis_kemasan = $base->dbQuery("SELECT 'Racikan 1' as jenis_kemasan, 'R.01' as id 
						UNION ALL SELECT 'Racikan 2' as jenis_kemasan, 'R.02' as id
						UNION ALL SELECT 'Racikan 3' as jenis_kemasan, 'R.03' as id
						UNION ALL SELECT 'Racikan 4' as jenis_kemasan, 'R.04' as id
						UNION ALL SELECT 'Racikan 5' as jenis_kemasan, 'R.05' as id");
                $cb_jenis_kemasan = $rs_jenis_kemasan->getMenu2('jenis_kemasan', '',true,false,0,'id="jenis_kemasan"');

//addItem(kode_brg, nama_brg, s1, s2, hari, jml_obat, biaya_tagihan, jenis_obat, kode_brg_bpjs);
                $tpl->assign(array(
                        'VKODE_TRANS'           => $kode_trans,
                        'VPASIEN'               => $pasien,
                        'VNORESEP'              => $no_resep,
                        'VNOAPOTIK'             => $no_apotik,
                        'VNORESEP_BPJS'         => str_pad($no_resep_bpjs,5,"0",STR_PAD_LEFT),
                        'VNOSEP'                => $no_sep,
			'CBJENISK'		=> $cb_jenis_kemasan
                ));

                $this->tpl = $tpl;
            }

     function sub_log_pengiriman($base){
        //if($this->S['userdata']->pid == 1) $base->db->debug = true;
        $tpl = $base->_get_tpl("bpjs/apotek_online_log_pengiriman.html");
        $tpl->defineDynamicBlock('row');

        $tgl1 = $this->get_var('tgl1',date('d-m-Y'),'txt');
        $tgl2 = $this->get_var('tgl2',date('d-m-Y'),'txt');
        $no_reg = $this->get_var('no_reg','','txt');
        $tipe_reg = $this->get_var('tipe_reg','','int');
        $no_rm = $this->get_var('no_rm','','txt');
        $no_sep = $this->get_var('no_sep','','txt');
        $did = $this->get_var('did','','int');
        $api = $this->get_var('api','','txt');
        $code = $this->get_var('code','','txt');

        $rs_tipe_reg = $base->dbQuery("SELECT 'RAWAT JALAN' as ket, 1 as id UNION ALL
                                                                    SELECT 'RAWAT INAP' as ket, 2 as id");
        $cb_tipe_reg = $rs_tipe_reg->getMenu2('tipe_reg',$tipe_reg,true,false,false,' id="tipe_reg" class="textbox" ');

        $rs_dept = $base->dbQuery("SELECT name_formal, did FROM department ORDER BY name_formal");
        $cb_dept = $rs_dept->getMenu2('did',$did,true,false,false,' id="did" class="textbox" ');

        $cb_list_api = '<select name="api" id="api"><option></option>';
        if(is_array($this->list_api)){
            foreach($this->list_api as $k => $v){
                $sel = '';
                if($api == $k) $sel = 'selected';
                $cb_list_api .= '<option value="'.$k.'" '.$sel.'>'.$v.'</option>';
            }
        }
        $cb_list_api .= '</select>';

        $rs_code = $base->dbQuery("SELECT '200', '200' UNION ALL
                        SELECT '201', '201' UNION ALL
                                            SELECT '404', '404' UNION ALL
                                            SELECT '405', '405' UNION ALL
                        SELECT 'Selain 200', '-200' UNION ALL
                                            SELECT '-999', '-999'");
        $cb_code = $rs_code->getMenu2('code',$code,true,false,false,' id="code" class="textbox" ');

        $tpl->assign(array(
            'MOD'                   => $this->get_var('mod','','txt'),
            'CMD'                   => $this->get_var('cmd','','txt'),
            'TGL1'                  => $tgl1,
            'TGL2'                  => $tgl2,
            'NO_REG'                => $no_reg,
            'CB_TIPE_REG'   => $cb_tipe_reg,
            'NO_RM'                 => $no_rm,
            'NO_RM_LAMA'    => $no_rm_lama,
            'NO_SEP'                => $no_sep,
            'CB_DEPT'               => $cb_dept,
            'CB_API'		=> $cb_list_api,
            'CB_RESPON_API'		=> $cb_code,
        ));

        $addSql = "";
        if($did > 0){
            $addSql .= " AND d.did = ".$did." ";
        }

        if($no_reg != ''){
            $addSql .= " AND c.no_reg = '".$no_reg."' ";
        }

        if($no_rm != ''){
            $addSql .= " AND c.pid = ".(preg_replace("/[^0-9]/", "", $no_rm ))." ";
        }

        if($no_sep != ''){
            $addSql .= " AND LOWER(c.no_sep) = LOWER('".$no_sep."') ";
        }

        if($tipe_reg != ''){
            if($tipe_reg == 1){
                $addSql .= " AND c.is_inpatient IS NOT TRUE ";
            }else{
                $addSql .= " AND c.is_inpatient IS TRUE ";
            }
        }

        if($code != ''){
            if($code == '-200'){
                $addSql .= " AND a.status_code <> '200' ";
            }else{
                $addSql .= " AND a.status_code = '".$code."' ";
            }
        }

        if($api != ''){
            $addSql .= " AND LOWER(a.api) = LOWER('".$api."') ";
        }

        //$base->db->debug=true;
        $sql = "(SELECT b.no_resep,e.name_real as namapetugas,a.create_time,f.name_real as nama_pasien,c.no_reg,d.name_formal, c.pid as rm_pasien
            , c.no_sep, a.laodid, a.arrheader, a.data_request, a.data_response, a.status_code, a.method, a.completeurl, a.api, a.status_kirim
            FROM log_apotek_online_d a
            JOIN transaksi b ON b.kode_trans=a.kode_trans
            LEFT JOIN regpatient c ON b.noreg=c.regpid
            LEFT JOIN department d ON d.did=c.current_dept_nr
            JOIN person e ON (a.create_id = e.pid)
            LEFT JOIN person f ON (c.pid = f.pid)
            WHERE DATE(a.create_time) BETWEEN DATE('".$tgl1."') AND DATE('".$tgl2."') 
            {$addSql}
            ORDER BY a.create_time DESC)
            UNION ALL
            (SELECT b.no_resep,e.name_real as namapetugas,a.create_time,f.name_real as nama_pasien,c.no_reg,d.name_formal, c.pid as rm_pasien
            , c.no_sep, a.laodid, a.arrheader, a.data_request, a.data_response, a.status_code, a.method, a.completeurl, a.api, a.status_kirim
            FROM log_apotek_online_d a
            JOIN transaksi_d td ON td.kode_trans_d = a.kode_trans
            LEFT JOIN transaksi b ON b.kode_trans=td.kode_trans
            LEFT JOIN regpatient c ON b.noreg=c.regpid
            LEFT JOIN department d ON d.did=c.current_dept_nr
            JOIN person e ON (a.create_id = e.pid)
            LEFT JOIN person f ON (c.pid = f.pid)
            WHERE DATE(a.create_time) BETWEEN DATE('".$tgl1."') AND DATE('".$tgl2."') 
            {$addSql}
            ORDER BY a.create_time DESC)
            ORDER BY create_time DESC";
        $rs  = $base->dbquery($sql);

        if ($rs->EOF) {
            $tpl->Assign('row', '<tr><td align=center colspan=9>' . $base->getLang('Tidak Ada Data') . '</td></tr>');
        }else{
            if($this->S['userdata']->is_admin == 't'){
                $ls_hide = array();
            }else{
                $ls_hide = array('X-cons-id', 'X-signature', 'user_key');
            }

            $no = 1;
            while (!$rs->EOF){
                $txt_header = (unserialize($rs->fields['arrheader']));
                if(is_array($txt_header)){
                    foreach($txt_header as $k_head => $v_head){
                        foreach($ls_hide as $k_hide => $v_hide){
                            if(@intval(strpos( "|||".strtolower($v_head) , strtolower($v_hide) )) > 0 ){
                                $txt_header[$k_head] = $v_hide.": <i>(---)</i> ";
                            }
                        }
                    }
                    $header = str_replace("Array","","<pre>".print_r($txt_header,true)."</pre>");
                }else{
                    if($txt_header)
                        $header = $txt_header;
                    else
                        $header = htmlentities($rs->fields['arrheader']);
                }

                $txt_request = (unserialize($rs->fields['data_request']));
                if(is_array($txt_request) && $rs->fields['data_request'] != ''){
                    $req = str_replace("Array","","<pre>".print_r($txt_request,true)."</pre>");
                    //$req = $this->_munculin_json($txt_request);
                }else{
                    if($txt_request)
                        $req = $txt_request;
                    else
                        $req = htmlentities($rs->fields['data_request']);
                }

                $txt_response = (unserialize($rs->fields['data_response']));
                if(is_array($txt_response)){
                    $res = str_replace("Array","","<pre>".print_r($txt_response,true)."</pre>");
                    //$res = $this->_munculin_json($txt_response);
                }else{
                    if($txt_response)
                        $res = $txt_response;
                    else
                        $res = htmlentities($rs->fields['data_response']);
                }
                //myprint_r($dataresp);

                $bg = '';
                if($rs->fields['status_kirim'] != 't') $bg = "#ffd1d1";

                $tpl->assignDynamic('row', array(
                    'VNO'       	=> $no++,
                    'VNORESEP'  	=> $rs->fields['no_resep'],
                    'VAPI'          => ($this->list_api[$rs->fields['api']]) ? $this->list_api[$rs->fields['api']] : $rs->fields['api'],
                    'VPETUGAS'  	=> $rs->fields['namapetugas'],
                    'VNAMAP'    	=> $rs->fields['nama_pasien']." [".$this->get_medical_record_id($rs->fields['rm_pasien'])."]",
                    'VNOREG'    	=> $rs->fields['no_reg'],
                    'VNAMEF'    	=> $rs->fields['name_formal'],
                    'VTGLC'	    	=> $rs->fields['create_time'],
                    'VNO_SEP'   	=> $rs->fields['no_sep'],
                    'VLAODID'   	=> $rs->fields['laodid'],
                    'VDATA_HEADER'  => $header,
                    'VDATA_RESPONSE'=> $res,
                    'VDATA_REQUEST' => $req,
                    'VSTATUS_CODE'  => $rs->fields['status_code'],
                    'VMETHOD'	=> $rs->fields['method'],
                    'VURL'          => $rs->fields['completeurl'],
                    'VBG'		=> $bg,
                ));
                $tpl->parseConcatDynamic('row');

                $rs->movenext();	
            }
        }

        $this->tpl = $tpl;
    }

	  function _munculin_json($txt_param) /*{{{*/
	  {
                $req = '{';
                foreach($txt_param as $k => $v){
                        if(is_array($v)){
                                $req .= '<br>&nbsp;&nbsp;';
                                $req .= '"'.$k.'": [';
                                $t = '';
                                foreach($v as $k2 => $v2){
                                        $t=1;
                                        if(is_array($v2)){
                                                $req .= '{';
                                                foreach($v2 as $k3 => $v3){
                                                        $req .= '<br>';
                                                        $req .= '&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;';
                                                        $req .= '"'.$k3.'": "'.$v3.'",';
                                                }
                                                $req = substr($req,0,-1);
                                                $req .= '<br>&nbsp;&nbsp;&nbsp;&nbsp;} , ';
                                        }else{
                                                $req .= '{<br>';
                                                $req .= '&nbsp;&nbsp;&nbsp;&nbsp;';
                                                $req .= '"'.$k2.'": "'.$v2.'",';
                                                $req .= '}';
                                        }
                                }
                                if($t == 1)
                                $req = substr($req,0,-2);
                                $req .= '],';
                        }else{
                                $req .= '<br>&nbsp;&nbsp;';
                                $req .= '"'.$k.'": "'.$v.'",';
                        }
                }
                $req = substr($req,0,-1);
                $req .= '<br>}<br>';
                return $req;
  } /*}}}*/

  function _decripsi_respon_bpjs($uid, $pas, $data, $times)
  {
    $session = curl_init('http://localhost:8301');
    $key = $uid . $pas . $times;
    $datakirim = array(
      'key' => $key,
      'text' => $data,
    );
    $arrheader = array(
      'Accept: application/xml'
    );
    curl_setopt($session, CURLOPT_HTTPHEADER, $arrheader);
    curl_setopt($session, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($session, CURLOPT_POST, 1);
    curl_setopt($session, CURLOPT_POSTFIELDS, json_encode($datakirim));
    curl_setopt($session, CURLOPT_SSL_VERIFYHOST, false);
    curl_setopt($session, CURLOPT_SSL_VERIFYPEER, false);
    $response = curl_exec($session);
    // myprint_r(json_decode($response,true));
    return json_decode($response, true);
  }
   
  function sub_data_dpho_obat($base)
        {
                $tpl = $base->_get_tpl("bpjs/apotek_dpho_export.html");
                header('content-type: application/vnd.ms-excel');
                header('Content-Disposition: attachment; filename=datadphoobatbpjs.xls');
                $tpl->defineDynamicBlock('row');
                $uid            = $this->uid;
                $uri            = $this->url;
                $pas            = $this->secret;

                $completeurl    = "$uri"."referensi/dpho";
                $api            = 'dpho_obat_api';
                $timestmp       = time();
                $petugas_id     = $_SESSION['userdata']->pid;
                $resp = $this->_send_request_apotek($base, $api, $completeurl, $this->HashBPJS($base), $uid, $timestmp, $petugas_id, $batas_waktu_custom, $laodid);
                $response = unserialize($resp['resp']);
		//myprint_r($response['response']['list']);
		foreach($response['response']['list'] as $jum => $val){
			$tpl->assignDynamic('row', array(
		        	'VNO' => $no++,
                                'VKODE_OBAT' => $val['kodeobat'],
                                'VNAMA_OBAT' => $val['namaobat'],
                                'VRESTRIKSI' => $val['restriksi'],
                                'VGENERIK' => $val['generik'],
                                'VHARGA' => $val['harga'],
                                'VKODE_OBAT_TERA' => '',
			));
			$tpl->parseConcatDynamic('row');
                }

                $this->tpl = $tpl;
  }

  function sub_riwayat_pelayanan_obat($base)
        {
                //$base->db->debug = true;
                $tpl = $base->_get_tpl("bpjs/apotek_online_riwayat_pelayanan_obat.html");
                $tpl->defineDynamicBlock('row');
                $tgl_awal = $this->get_var('tgl1',date('Y-m-d'),'txt');
                $tgl_akhir = $this->get_var('tgl2',date('Y-m-d'),'txt');
                $no_kartu = $this->get_var('no_kartu', '', 'txt');
                $doSearch = $this->get_var('doSearch','','txt');
                $dp = new dateparse;

                if($doSearch != ''){
                        $uid            = $this->uid;
                        $uri            = $this->url;
                        $pas            = $this->secret; 

                        $completeurl    = "$uri"."riwayatobat/{$tgl_awal}/{$tgl_akhir}/{$no_kartu}";
                        $api            = 'monitoring_data_klaim';
                        $timestmp       = time();
                        $petugas_id     = $_SESSION['userdata']->pid;
                        $batas_waktu_custom = ''; // dalam detik
                        //$this->myprint_r($completeurl);

                        //echo 'cek ' . $completeurl;

                        $resp = $this->_send_request_apotek($base, $api, $completeurl, $this->HashBPJS($base), $uid, $timestmp, $petugas_id, $batas_waktu_custom, $laodid);
                        $response = unserialize($resp['resp']);
                        //echo($this->myprint_r($response));
                        if(!(is_array($response))){
                                $tpl->assign('row','<tr><td colspan="20" align="center">'.$resp.'</td></tr>');
                        }
                        elseif($response['metaData']['code'] == '200'){
                                if(is_array($response['response']) || $response['response'] != '') {
                                                if(is_array($response['response'])){
                                                        $no = 1;
                                                        $nama_peserta = $response['response']['list']['namapeserta'];
                                                        $tgl_lahir    = $response['response']['list']['tgllhr'];

							foreach($response['response']['list']['history'] as $k => $v){

								$val_nosjp = $v['nosjp'];
                                                                $nosjp = substr($val_nosjp, 0, 8);
                                                                $completeurl    = "$uri"."referensi/ppk/3/{$nosjp}";
                                                                //echo $completeurl;
                                                                $resp2 = $this->_send_request_apotek($base, $api, $completeurl, $this->HashBPJS($base), $uid, $timestmp, $petugas_id, $batas_waktu_custom, $laodid);
								//echo($this->myprint_r($resp2['resp']));
								$response2 = $resp2['resp'];
								$arr = unserialize($response2);
								$nama_faskes = $arr['response']['list'][0]['nama'];
								//echo '<br> nama ' .$nama_faskes;

                                                                $tpl->assignDynamic('row',array(
                                                                        'vno'   => $no,
                                                                        'vnamapeserta' => $nama_peserta,
									'vtgllhr'       => $tgl_lahir,
									'vnama_faskes'	=> $nama_faskes,
                                                                ));
                                                                foreach($v as $kk => $vv){
                                                                        $tpl->assignDynamic('row',array(
                                                                                'v'.$kk   => $vv,
                                                                        ));
                                                                }

                                                                $no++;
                                                                $tpl->parseConcatDynamic('row');
                                                        }
                                                }else{
                                                        $tpl->assign('row','<tr><td colspan="20" align="center">Data Respon Tidak Valid</td></tr>');
                                                }
                                }else{
                                        $tpl->assign('row','<tr><td colspan="20" align="center">Data Respon Kosong</td></tr>');
                                }
                                //$this->myprint_r($response);
                        }else{
                                if($response['metaData']['code'] == '-999') $message = "[".$response['metaData']['code']."] ".$response['metaData']['message'];
                                else $message = "[".$response['metaData']['code']."] ".$response['metaData']['message'];
                                $tpl->assign('row','<tr><td colspan="20" align="center">'.$message.'</td></tr>');
                        }
                }else{
                        $tpl->assign('row','<tr><td colspan="20" align="center">Tidak Ada Data</td></tr>');
                }

                $tpl->assign(array(
                        'tgl1'          => $tgl_awal,
                        'tgl2'          => $tgl_akhir,
                        'no_kartu'      => $no_kartu,
                        'MOD'           => $this->get_var('mod','','txt'),
                ));

                $this->tpl = $tpl;
        }

}
?>
