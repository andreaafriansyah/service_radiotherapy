<?php

loadClass('dateparse');

class rs_online extends modules
{
	function rs_online(&$base, $submenu = "")
    {
        if (!defined("BASE_LOADED"))
            die("webservice: base class not loaded");
        
        $this->modules();
        
        if (method_exists($this, "sub_$submenu")) {
            $func = "sub_$submenu";
            $this->$func($base);
        }
        
        return $this;
    }

    function sub_controller($base)
    {
        $submenu = $this->get_var('cmd');
        
        if (method_exists($this, "sub_$submenu") && $submenu != 'controller')
        {
            $func = "sub_$submenu";
            $this->$func($base);
        }
        else
        {
            return $this->sub_list($base);
        }
    }

	function sub_menu($base)
	{
		$tpl = $base->_get_tpl("top_menu.html");
        $tpl->defineDynamicBlock('lst');
        $menus = array(
            $base->getLang('List Pasien') => array('', '?mod=rs_online&cmd=list&' . MYSID),
            $base->getLang('Mapping Data') => array('', '?mod=rs_online&cmd=mapping&' . MYSID),
            $base->getLang('Konfigurasi') => array('', '?mod=rs_online&cmd=config&' . MYSID),
        );
        
        $mod = $this->get_var('mod');
        $this->set_topmenu($menus, $tpl);
        $this->tpl =& $tpl;
	}

	function sub_list($base)
	{
		$tpl = $base->_get_tpl("rs_online/list.html");

        $xls = $this->get_var('xls');

        if ( $xls == 'yes' )
        {
            $tpl = $base->_get_tpl("rs_online/xls.html");
            header('content-type: application/vnd.ms-excel');
            header('Content-Disposition: attachment; filename=laporan_pasien_covid.xls');
        }

        $tpl->defineDynamicBlock(array('data'));

        $tgl_awal = $this->get_var('tgl_awal');
        $tgl_akhir = $this->get_var('tgl_akhir');
        $status_keluar = $this->get_var('status_keluar');

        $addCond = '';

        if ( $tgl_awal && $tgl_akhir )
        {
            $addCond .= " AND DATE(a.tanggalmasuk) BETWEEN DATE('$tgl_awal') AND DATE('$tgl_akhir') ";
        }

        if ( $status_keluar )
        {
            $addCond .= " AND a.statuskeluarid = $status_keluar ";
        }

        $sql = "SELECT *, b.provinsi, c.kabupaten, d.kecamatan
                FROM pasien_covid a 
                    LEFT JOIN provinsi b ON b.prov_id_alt = a.domisiliprovinsiid
                    LEFT JOIN kabupaten c ON c.kab_id_alt = a.domisilikabkotaid
                    LEFT JOIN kecamatan d ON d.kec_id_alt = a.domisilikecamatanid
                WHERE 1 = 1 $addCond ORDER BY tanggalmasuk";

        $p = new TeraNavbar($base,'row');

        $p->show_page_num = $show_page_list;

        if ( $xls == 'yes' )
        {
            $rs = $base->dbquery($sql);
        }
        else
        {
            $rs = $p->Execute($sql,($base->kcfg['maxnum']),($base->kcfg['maxnum']));
        }

        $l = "";
        $links = $p->getlinks("all","on");

        if( !empty($this->P) )
            $arr = $this->P;
        else if( !empty($this->Q) ) 
            $arr = $this->Q;
        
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

        if ( $rs->EOF )
        {
            $tpl->assign('data', '<tr><td colspan="29">Data tidak ditemukan</td></tr>');
        }

        $no = $arr['row'] ? (1 * $arr['row'] * $base->kcfg['maxnum']) : 1;

        while( !$rs->EOF )
        {

            $jenisPasien = 'Rawat Jalan';
            if( $rs->fields['jenispasienid'] == '2' ) $jenisPasien = 'IGD';
            else if( $rs->fields['jenispasienid'] == '3' ) $jenisPasien = 'Rawat Inap';

            $statusRawat = 'Isolasi Mandiri di rumah';
            if( $rs->fields['statusrawatid'] == 24 ) $statusRawat = 'ICU Tekanan Negatif dengan Ventilator';
            else if( $rs->fields['statusrawatid'] == 25 ) $statusRawat = 'ICU Tekanan Negatif tanpa Ventilator';
            else if( $rs->fields['statusrawatid'] == 26 ) $statusRawat = 'ICU Tanpa Tekanan Negatif Dengan Ventilator';
            else if( $rs->fields['statusrawatid'] == 27 ) $statusRawat = 'ICU Tanpa Tekanan Negatif Tanpa Ventilator';
            else if( $rs->fields['statusrawatid'] == 28 ) $statusRawat = 'Isolasi Tekanan Negatif';
            else if( $rs->fields['statusrawatid'] == 29 ) $statusRawat = 'Isolasi Tanpa Tekanan Negatif';
            else if( $rs->fields['statusrawatid'] == 30 ) $statusRawat = 'NICU Khusus Covid';
            else if( $rs->fields['statusrawatid'] == 31 ) $statusRawat = 'PICU Khusus Covid';
            else if( $rs->fields['statusrawatid'] == 33 ) $statusRawat = 'VK (Ibu Melahirkan) Khusus Covid';
            else if( $rs->fields['statusrawatid'] == 34 ) $statusRawat = 'Isolasi Perinatologi Khusus Covid';

            $statusPasien = 'Suspek';
            if( $rs->fields['statuspasienid'] == '3' ) $statusPasien = 'Konfirmasi';

            $statusKeluar = '';
            if( $rs->fields['statuskeluarid'] == 4) $statusKeluar = 'APD / Isolasi mandiri';
            else if( $rs->fields['statuskeluarid'] == 5 ) $statusKeluar = 'APS';
            else if( $rs->fields['statuskeluarid'] == 0 ) $statusKeluar = 'Dirawat';
            else if( $rs->fields['statuskeluarid'] == 3 ) $statusKeluar = 'Dirujuk';
            else if( $rs->fields['statuskeluarid'] == 6 ) $statusKeluar = 'Discarded';
            else if( $rs->fields['statuskeluarid'] == 2 ) $statusKeluar = 'Meninggal';
            else if( $rs->fields['statuskeluarid'] == 1 ) $statusKeluar = 'Sembuh';

            $varianCovid = '';
            if( $rs->fields['variancovidid'] == 0) $varianCovid = 'Tidak Diperiksa';
            else if( $rs->fields['variancovidid'] == 1 ) $varianCovid = 'Alpha';
            else if( $rs->fields['variancovidid'] == 2 ) $varianCovid = 'Beta';
            else if( $rs->fields['variancovidid'] == 3 ) $varianCovid = 'Delta';
            else if( $rs->fields['variancovidid'] == 4 ) $varianCovid = 'Gamma';
            else if( $rs->fields['variancovidid'] == 5 ) $varianCovid = 'Omicron';
            else if( $rs->fields['variancovidid'] == 6 ) $varianCovid = 'Lambda';
            else if( $rs->fields['variancovidid'] == 7 ) $varianCovid = 'Mu';
            else if( $rs->fields['variancovidid'] == 8 ) $varianCovid = 'Dalam Proses/Belum ada hasil';

            $asalPasien = 'Non PPLN/PMI';
            if( $rs->fields['asalpasienid'] == 1) $asalPasien = 'PPLN (Pelaku Perjalanan Luar Negeri)';
            else if( $rs->fields['asalpasienid'] == 2 ) $asalPasien = 'PMI (Pekerja Migran Indonesia)';

            $alatOksigen = '';
            if( $rs->fields['alatoksigenid'] == 1) $alatOksigen = 'Nasal Kanul';
            else if( $rs->fields['alatoksigenid'] == 2 ) $alatOksigen = 'Simple Mask';
            else if( $rs->fields['alatoksigenid'] == 3 ) $alatOksigen = 'HFNC';
            else if( $rs->fields['alatoksigenid'] == 4 ) $alatOksigen = 'Ventilator';
            else if( $rs->fields['alatoksigenid'] == 5 ) $alatOksigen = 'NRM';

            $diagnosa = '';
            $arr_diagnosa = json_decode($rs->fields['diagnosa'], true);
            if ( count($arr_diagnosa) > 0 )
            {
                foreach( $arr_diagnosa as $d ) {
                    $diagnosa .= $d['kode_icd'].' - '.$d['nama_icd'].' ('.($d['utama_icd'] == '1' ? 'Utama' : 'Tambahan').')'."\n";
                }
            }

            $terapi = '';
            $arr_terapi = json_decode($rs->fields['terapi'], true);
            if ( count($arr_terapi) > 0 )
            {
                foreach( $arr_terapi as $d ) {
                    $terapi .= $d['nama_terapi'].', '.$d['jumlah_terapi']."\n";
                }
            }

            $lab = '';
            $arr_lab = json_decode($rs->fields['lab'], true);
            if ( count($arr_lab) > 0 )
            {
                foreach( $arr_lab as $d ) {
                    $lab .= $d['jenisPemeriksaanLabIdTxt'].', '.$d['hasilPemeriksaanLabIdTxt'].' ('.$d['tanggalHasilPemeriksaanLab'].')'."\n";
                }
            }

            $komorbid = '';
            $arr_komorbid = json_decode($rs->fields['komorbid'], true);
            if ( count($arr_komorbid) > 0 )
            {
                foreach( $arr_komorbid as $d ) {
                    $komorbid .= $d['nama_komorbidId']."\n";
                }
            }

            $vaksin = '';
            $arr_vaksin = json_decode($rs->fields['vaksin'], true);
            if ( count($arr_vaksin) > 0 )
            {
                foreach( $arr_vaksin as $d ) {
                    $vaksin .= $d['jenisVaksinIdTxt'].', '.$d['dosisVaksinIdTxt']."\n";
                }
            }

            $tpl->assignDynamic('data', array(
                'no' => $no++,
                'id' => $rs->fields['pcid'],
                'norm' => $rs->fields['norm'],
                'nik' => $rs->fields['nik'],
                'namainisialpasien' => $rs->fields['namainisialpasien'],
                'namalengkappasien' => $rs->fields['namalengkappasien'],
                'email' => $rs->fields['email'],
                'notelp' => $rs->fields['notelp'],
                'jeniskelamin' => $rs->fields['jeniskelaminid'] == 'P' ? 'Perempuan' : 'Laki - laki',
                'tanggalmasuk' => date('d F Y', strtotime($rs->fields['tanggalmasuk'])),
                'provinsi' => $rs->fields['provinsi'],
                'kabkota' => $rs->fields['kabupaten'],
                'kecamatan' => $rs->fields['kecamatan'],
                'jenispasien' => $jenisPasien,
                'statusrawat' => $statusRawat,
                'statuspasien' => $statusPasien,
                'diagnosa' => $diagnosa,
                'terapi' => $terapi,
                'lab' => $lab,
                'tanggalkeluar' => date('d F Y', strtotime($rs->fields['tanggalkeluar'])),
                'statuskeluar' => $statusKeluar,
                'variancovid' => $varianCovid,
                'asalpasien' => $asalPasien,
                'komorbid' => $komorbid,
                'vaksin' => $vaksin,
                'oksigen' => $alatOksigen,
                'saturasiawal' => $rs->fields['saturasiawaltxt'],
                'create_time' => date('d F Y H:i', strtotime($rs->fields['create_time'])),
            ));

            $tpl->parseConcatDynamic('data');

            $rs->moveNext();
        }


        $tpl->assign(array(
            's_status_keluar' => $status_keluar
        ));

		$this->tpl = $tpl;
	}

	function sub_add($base)
	{
		$tpl = $base->_get_tpl("rs_online/add.html");

        $kecamatan = $base->dbQuery("SELECT kecamatan, kec_id_alt FROM kecamatan WHERE kec_id_alt IS NOT NULL ORDER BY kecamatan");
        $kabupaten = $base->dbQuery("SELECT kabupaten, kab_id_alt FROM kabupaten WHERE kab_id_alt IS NOT NULL ORDER BY kabupaten");
        $provinsi = $base->dbQuery("SELECT provinsi, prov_id_alt FROM provinsi WHERE prov_id_alt IS NOT NULL ORDER BY provinsi");
        $kwrg = $base->dbQuery("SELECT negara, negara FROM kewarganegaraan ORDER BY negara");

        $id = $this->get_var('id', '');
        $data_json = '';

        $cmd = 'create';

        if ( $id )
        {
            $base->dbsetMode(ADODB_FETCH_ASSOC);
            $data = $base->dbQuery("SELECT * FROM pasien_covid WHERE pcid = $id");

            $tpl->assign(array(
                'data_gejala_detail' => $data->fields['gejala_detail'],
                'data_diagnosa'      => $data->fields['diagnosa'],
                'data_terapi'        => $data->fields['terapi'],
                'data_lab'           => $data->fields['lab'],
                'data_komorbid'      => $data->fields['komorbid'],
                'data_vaksin'        => $data->fields['vaksin'],
                'kewarganegaraanid'  => $base->dbGetOne("SELECT negara FROM kewarganegaraan WHERE kode = '" . $data->fields['kewarganegaraanid'] . "'"),
            ));

            unset($data->fields['gejala_detail']);
            unset($data->fields['diagnosa']);
            unset($data->fields['terapi']);
            unset($data->fields['lab']);
            unset($data->fields['komorbid']);
            unset($data->fields['vaksin']);
            unset($data->fields['kewarganegaraanid']);

            $data_json = json_encode($data->fields, true);

            $cmd = 'update';
        }

        $tpl->assign(array(
            'JUDUL'             => $id ? 'Form Edit Pasien Covid-19' : 'Form Tambah Pasien Covid-19',
            'combo_kecamatan'   => $kecamatan->getMenu2('domisiliKecamatanId','',true,false,0,' class="textbox" id="domisilikecamatanid" required'),
            'combo_kabupaten'   => $kabupaten->getMenu2('domisiliKabKotaId','',true,false,0,' class="textbox" id="domisilikabkotaid" required'),
            'combo_provinsi'    => $provinsi->getMenu2('domisiliProvinsiId','',true,false,0,' class="textbox" id="domisiliprovinsiid" required'),
            'combo_kwrg'        => $kwrg->getMenu2('kewarganegaraanId','',true,false,0,' class="textbox" id="kewarganegaraanid" required'),
            'data_json'         => $data_json,
            'cmd'               => $cmd,
        ));

		$this->tpl = $tpl;
	}

    function sub_create($base)
    {
        # $base->db->debug = 1;

        $noRM                       = $this->get_var('noRM');
        $regpid                     = $this->get_var('regpid');
        $nik                        = $this->get_var('nik');

        $pcid                       = $this->get_var('id', '');
        $laporan_id                 = $this->get_var('laporan_id', '');

        /* requset type ke server kemenkes nya */
        $req_type                   = ($pcid && $laporan_id) ? 'PATCH' : 'POST';
        $add_query                  = ($pcid && $laporan_id) ? '/'.$laporan_id : '';

        $kewarganegaraanId          = $this->get_var('kewarganegaraanId');
        $kewarganegaraanId          = $base->dbGetOne("SELECT kode FROM kewarganegaraan WHERE negara = '$kewarganegaraanId'");

        $asalPasienId               = $this->get_var('asalPasienId');
        $namaLengkapPasien          = $this->get_var('namaLengkapPasien');
        $namaInisialPasien          = $this->get_var('namaInisialPasien');
        $tanggalLahir               = $this->get_var('tanggalLahir');
        $jenisKelaminId             = $this->get_var('jenisKelaminId');
        $pekerjaanId                = $this->get_var('pekerjaanId');
        $email                      = $this->get_var('email');
        $noTelp                     = $this->get_var('noTelp');
        $domisiliProvinsiId         = $this->get_var('domisiliProvinsiId');
        $domisiliKabKotaId          = $this->get_var('domisiliKabKotaId');
        $domisiliKecamatanId        = $this->get_var('domisiliKecamatanId');
        $tanggalMasuk               = $this->get_var('tanggalMasuk');
        $jenisPasienId              = $this->get_var('jenisPasienId');
        $varianCovidId              = $this->get_var('varianCovidId');
        $statusPasienId             = $this->get_var('statusPasienId');
        $tanggalOnsetGejala         = $this->get_var('tanggalOnsetGejala');
        $kelompokGejalaId           = $this->get_var('kelompokGejalaId');

        $demamId                    = $this->get_var('demamId');
        $batukId                    = $this->get_var('batukId');
        $pilekId                    = $this->get_var('pilekId');
        $sakitTenggorokanId         = $this->get_var('sakitTenggorokanId');
        $nyeriOtotId                = $this->get_var('nyeriOtotId');
        $lemasId                    = $this->get_var('lemasId');
        $sesakNapasId               = $this->get_var('sesakNapasId');
        $napasCepatId               = $this->get_var('napasCepatId');
        $mualMuntahId               = $this->get_var('mualMuntahId');
        $diareId                    = $this->get_var('diareId');
        $anosmiaId                  = $this->get_var('anosmiaId');
        $lainnyaId                  = $this->get_var('lainnyaId');
        $frekNapas30KaliPerMenitId  = $this->get_var('frekNapas30KaliPerMenitId');
        $distresPernapasanBeratId   = $this->get_var('distresPernapasanBeratId');

        $saturasiawaltxt            = $this->get_var('saturasiawaltxt');
        $statusCoInsidenId          = $this->get_var('statusCoInsidenId');
        $alatOksigenId              = $this->get_var('alatOksigenId');
        $statusRawatId              = $this->get_var('statusRawatId');
        $vaksinasi                  = $this->get_var('vaksinasi');
        $penyintasId                = $this->get_var('penyintasId');

        /* diagnosa */
        $kode_icd                   = $this->get_var('kode_icd');
        $utama_icd                  = $this->get_var('utama_icd');
        $nama_icd                   = $this->get_var('nama_icd');
        $id_kemkes_diagnosa         = $this->get_var('id_kemkes_diagnosa');

        /* terapi */
        $id_terapi                  = $this->get_var('id_terapi');
        $nama_terapi                = $this->get_var('nama_terapi');
        $jumlah_terapi              = $this->get_var('jumlah_terapi');
        $id_kemkes_terapi           = $this->get_var('id_kemkes_terapi');

        /* lab */
        $jenisPemeriksaanLabId      = $this->get_var('jenisPemeriksaanLabId');
        $tanggalHasilPemeriksaanLab = $this->get_var('tanggalHasilPemeriksaanLab');
        $hasilPemeriksaanLabId      = $this->get_var('hasilPemeriksaanLabId');
        $jenisPemeriksaanLabIdTxt   = $this->get_var('jenisPemeriksaanLabIdTxt');
        $hasilPemeriksaanLabIdTxt   = $this->get_var('hasilPemeriksaanLabIdTxt');
        $id_kemkes_lab              = $this->get_var('id_kemkes_lab');

        /* komorbid */
        $kode_icd_komorbid          = $this->get_var('kode_icd_komorbid');
        $nama_icd_komorbid          = $this->get_var('nama_icd_komorbid');
        $id_kemkes_komorbid         = $this->get_var('id_kemkes_komorbid');

        /* status keluar */
        $tanggalKeluar              = $this->get_var('tanggalKeluar');
        $statusKeluarId             = $this->get_var('statusKeluarId');
        $statusPasienSaatMeninggalId= $this->get_var('statusPasienSaatMeninggalId');
        $penyebabKematianLangsungId = $this->get_var('penyebabKematianLangsungId');

        /* jenis vaksin */
        $tanggalVaksin              = $this->get_var('tanggalVaksin');
        $jenisVaksinId              = $this->get_var('jenisVaksinId');
        $dosisVaksinId              = $this->get_var('dosisVaksinId');
        $jenisVaksinIdTxt           = $this->get_var('jenisVaksinIdTxt');
        $dosisVaksinIdTxt           = $this->get_var('dosisVaksinIdTxt');
        $id_kemkes_vaksin           = $this->get_var('id_kemkes_vaksin');


        /* STEP 1 : harus insert dulu header nya / laporan */
        $data_header = array(
            "kewarganegaraanId"     => $kewarganegaraanId ? $kewarganegaraanId : 'ID',
            "nik"                   => $nik,
            "noPassport"            => null,
            "asalPasienId"          => $asalPasienId,
            "noRM"                  => $noRM,
            "namaLengkapPasien"     => $namaLengkapPasien,
            "namaInisialPasien"     => $namaInisialPasien,
            "tanggalLahir"          => $tanggalLahir,
            "email"                 => $email,
            "noTelp"                => $noTelp,
            "jenisKelaminId"        => $jenisKelaminId,
            "domisiliKecamatanId"   => $domisiliKecamatanId,
            "domisiliKabKotaId"     => $domisiliKabKotaId,
            "domisiliProvinsiId"    => $domisiliProvinsiId,
            "pekerjaanId"           => $pekerjaanId,
            "tanggalMasuk"          => $tanggalMasuk,
            "jenisPasienId"         => $jenisPasienId,
            "varianCovidId"         => $varianCovidId,
            "statusPasienId"        => $statusPasienId,
            "statusCoInsidenId"     => $statusCoInsidenId,
            "statusRawatId"         => $statusRawatId,
            "alatOksigenId"         => $alatOksigenId ? $alatOksigenId : null,
            "penyintasId"           => $penyintasId,
            "tanggalOnsetGejala"    => $tanggalOnsetGejala,
            "kelompokGejalaId"      => $kelompokGejalaId,
            "gejala"                => array(
                "demamId"                   => $demamId == 'on' ? '1' : '0',
                "batukId"                   => $batukId == 'on' ? '1' : '0',
                "pilekId"                   => $pilekId == 'on' ? '1' : '0',
                "sakitTenggorokanId"        => $sakitTenggorokanId == 'on' ? '1' : '0',
                "sesakNapasId"              => $sesakNapasId == 'on' ? '1' : '0',
                "lemasId"                   => $lemasId == 'on' ? '1' : '0',
                "nyeriOtotId"               => $nyeriOtotId == 'on' ? '1' : '0',
                "mualMuntahId"              => $mualMuntahId == 'on' ? '1' : '0',
                "diareId"                   => $diareId == 'on' ? '1' : '0',
                "anosmiaId"                 => $anosmiaId == 'on' ? '1' : '0',
                "napasCepatId"              => $napasCepatId == 'on' ? '1' : '0',
                "frekNapas30KaliPerMenitId" => $frekNapas30KaliPerMenitId == 'on' ? '1' : '0',
                "distresPernapasanBeratId"  => $distresPernapasanBeratId == 'on' ? '1' : '0',
                "lainnyaId"                 => $lainnyaId == 'on' ? '1' : '0'
            ),
        );

        /* proses insert header laporan */
        $ret = $this->_sendHttp($base, '/api/laporancovid19versi3'.$add_query, $data_header, $req_type);

        if ( $ret['status'] && $ret['data']['id'] )
        {
            $laporan_id = $ret['data']['id'];

            /* proses diagnosa */
            $arr_diagnosa = array();

            if ( $kode_icd )
            {

                foreach( $kode_icd as $i => $kode )
                {
                    $data_diagnosa = array(
                        'laporanCovid19Versi3Id' => $laporan_id,
                        'diagnosaLevelId'        => $utama_icd[$i],
                        'diagnosaId'             => $kode,
                    );

                    $r_type = 'POST';
                    $a_query = '';

                    if ( isset($id_kemkes_diagnosa[$i]) ) {
                        $r_type = 'PATCH';
                        $a_query = '/'.$id_kemkes_diagnosa[$i];

                        unset($data_diagnosa['laporanCovid19Versi3Id']);
                    }

                    $ret = $this->_sendHttp($base, '/api/laporancovid19versi3diagnosa'.$a_query, $data_diagnosa, $r_type);

                    if ( $ret['status'] && $ret['data']['id'] )
                    {
                        $arr_diagnosa[] = array(
                            'kode_icd'  => $kode,
                            'utama_icd' => $utama_icd[$i],
                            'nama_icd'  => $nama_icd[$i],
                            'id_kemkes' => $ret['data']['id'],
                        );
                    }
                }
            }

            /* proses terapi */
            $arr_terapi = array();

            if ( $id_terapi )
            {

                foreach( $id_terapi as $i => $id_t )
                {
                    $data_terapi = array(
                        'laporanCovid19Versi3Id' => $laporan_id,
                        'terapiId'               => $id_t,
                        'jumlahTerapi'           => $jumlah_terapi[$i],
                    );

                    $r_type = 'POST';
                    $a_query = '';

                    if ( isset($id_kemkes_terapi[$i]) ) {
                        $r_type = 'PATCH';
                        $a_query = '/'.$id_kemkes_terapi[$i];

                        unset($data_terapi['laporanCovid19Versi3Id']);
                    }

                    $ret = $this->_sendHttp($base, '/api/laporancovid19versi3terapi'.$a_query, $data_terapi, $r_type);

                    if ( $ret['status'] && $ret['data']['id'] )
                    {
                        $arr_terapi[] = array(
                            'id_terapi'     => $id_t,
                            'nama_terapi'   => $nama_terapi[$i],
                            'jumlah_terapi' => $jumlah_terapi[$i],
                            'id_kemkes'     => $ret['data']['id'],
                        );
                    }
                }
            }

            /* proses pemeriksaan lab */
            $arr_lab = array();

            if ( $jenisPemeriksaanLabId )
            {

                foreach( $jenisPemeriksaanLabId as $i => $lab )
                {
                    $data_lab = array(
                        'laporanCovid19Versi3Id'      => $laporan_id,
                        'jenisPemeriksaanLabId'       => $lab,
                        'tanggalHasilPemeriksaanLab'  => $tanggalHasilPemeriksaanLab[$i],
                        'hasilPemeriksaanLabId'       => $hasilPemeriksaanLabId[$i],
                    );

                    $r_type = 'POST';
                    $a_query = '';

                    if ( isset($id_kemkes_lab[$i]) ) {
                        $r_type = 'PATCH';
                        $a_query = '/'.$id_kemkes_lab[$i];

                        unset($data_lab['laporanCovid19Versi3Id']);
                    }

                    $ret = $this->_sendHttp($base, '/api/laporancovid19versi3pemeriksaanlab'.$a_query, $data_lab,  $r_type);

                    if ( $ret['status'] && $ret['data']['id'] )
                    {
                        $arr_lab[] = array(
                            'jenisPemeriksaanLabId'       => $lab,
                            'tanggalHasilPemeriksaanLab'  => $tanggalHasilPemeriksaanLab[$i],
                            'hasilPemeriksaanLabId'       => $hasilPemeriksaanLabId[$i],
                            'jenisPemeriksaanLabIdTxt'    => $jenisPemeriksaanLabIdTxt[$i],
                            'hasilPemeriksaanLabIdTxt'    => $hasilPemeriksaanLabIdTxt[$i],
                            'id_kemkes'                   => $ret['data']['id'],
                        );
                    }
                }
            }

            /* proses komorbid */
            $arr_komorbid = array();

            if ( $kode_icd_komorbid )
            {

                foreach( $kode_icd_komorbid as $i => $komorbid )
                {
                    $data_komorbid = array(
                        'laporanCovid19Versi3Id'      => $laporan_id,
                        'komorbidId'                  => $komorbid,
                    );

                    $r_type = 'POST';
                    $a_query = '';

                    if ( isset($id_kemkes_komorbid[$i]) ) {
                        $r_type = 'PATCH';
                        $a_query = '/'.$id_kemkes_komorbid[$i];
                        
                        unset($data_komorbid['laporanCovid19Versi3Id']);
                    }

                    $ret = $this->_sendHttp($base, '/api/laporancovid19versi3komorbid'.$a_query, $data_komorbid, $r_type);


                    if ( $ret['status'] && $ret['data']['id'] )
                    {
                        $arr_komorbid[] = array(
                            'komorbidId'       => $komorbid,
                            'nama_komorbidId'  => $nama_icd_komorbid[$i],
                            'id_kemkes'        => $ret['data']['id']
                        );
                    }
                }
            }

            /* proses vaksin */
            $arr_vaksin = array();

            if ( $jenisVaksinId )
            {
                foreach( $jenisVaksinId as $i => $jenisVaksin )
                {
                    $data_vaksin = array(
                        'laporanCovid19Versi3Id'  => $laporan_id,
                        'jenisVaksinId'           => $jenisVaksin,
                        'dosisVaksinId'           => $dosisVaksinId[$i],
                    );

                    $r_type = 'POST';
                    $a_query = '';

                    if ( isset($id_kemkes_vaksin[$i]) ) {
                        $r_type = 'PATCH';
                        $a_query = '/'.$id_kemkes_vaksin[$i];

                        unset($data_vaksin['laporanCovid19Versi3Id']);
                    }

                    $ret = $this->_sendHttp($base, '/api/laporancovid19versi3vaksinasi'.$a_query, $data_vaksin, $r_type);

                    if ( $ret['status'] && $ret['data']['id'] )
                    {
                        $arr_vaksin[] = array(
                            'tanggalVaksin'     => $tanggalVaksin[$i],
                            'jenisVaksinId'     => $jenisVaksin,
                            'dosisVaksinId'     => $dosisVaksinId[$i],
                            'jenisVaksinIdTxt'  => $jenisVaksinIdTxt[$i],
                            'dosisVaksinIdTxt'  => $dosisVaksinIdTxt[$i],
                            'id_kemkes'         => $ret['data']['id']
                        );
                    }
                }
            }

            $base->db->beginTrans();

            $sql = $pcid ? "SELECT * FROM pasien_covid WHERE pcid = $pcid" : "SELECT * FROM pasien_covid WHERE 1 = 2";
            $rs = $base->dbQuery($sql);

            /* setup insert ke database local */
            $data_insert = array(
                "kewarganegaraanid"     => $kewarganegaraanId ? $kewarganegaraanId : 'ID',
                "nik"                   => $nik,
                "asalpasienid"          => $asalPasienId,
                "norm"                  => $noRM,
                "regpid"                => $regpid,
                "namalengkappasien"     => $namaLengkapPasien,
                "namainisialpasien"     => $namaInisialPasien,
                "tanggallahir"          => $tanggalLahir,
                "email"                 => $email,
                "notelp"                => $noTelp,
                "jeniskelaminid"        => $jenisKelaminId,
                "domisilikecamatanid"   => $domisiliKecamatanId,
                "domisilikabkotaid"     => $domisiliKabKotaId,
                "domisiliprovinsiid"    => $domisiliProvinsiId,
                "pekerjaanid"           => $pekerjaanId,
                "tanggalmasuk"          => $tanggalMasuk,
                "jenispasienid"         => $jenisPasienId,
                "variancovidid"         => $varianCovidId,
                "statuspasienid"        => $statusPasienId,
                "statuscoinsidenid"     => $statusCoInsidenId,
                "statusrawatid"         => $statusRawatId,
                "alatoksigenid"         => $alatOksigenId ? $alatOksigenId : null,
                "penyintasid"           => $penyintasId,
                "tanggalonsetgejala"    => $tanggalOnsetGejala,
                "kelompokgejalaid"      => $kelompokGejalaId,
                "gejala_detail"         => json_encode(array(
                    "demamId"                   => $demamId == 'on' ? '1' : '0',
                    "batukId"                   => $batukId == 'on' ? '1' : '0',
                    "pilekId"                   => $pilekId == 'on' ? '1' : '0',
                    "sakitTenggorokanId"        => $sakitTenggorokanId == 'on' ? '1' : '0',
                    "sesakNapasId"              => $sesakNapasId == 'on' ? '1' : '0',
                    "lemasId"                   => $lemasId == 'on' ? '1' : '0',
                    "nyeriOtotId"               => $nyeriOtotId == 'on' ? '1' : '0',
                    "mualMuntahId"              => $mualMuntahId == 'on' ? '1' : '0',
                    "diareId"                   => $diareId == 'on' ? '1' : '0',
                    "anosmiaId"                 => $anosmiaId == 'on' ? '1' : '0',
                    "napasCepatId"              => $napasCepatId == 'on' ? '1' : '0',
                    "frekNapas30KaliPerMenitId" => $frekNapas30KaliPerMenitId == 'on' ? '1' : '0',
                    "distresPernapasanBeratId"  => $distresPernapasanBeratId == 'on' ? '1' : '0',
                    "lainnyaId"                 => $lainnyaId == 'on' ? '1' : '0'
                )),
                "saturasiawaltxt"             => $saturasiawaltxt,
                "vaksinasi"                   => $vaksinasi,
                "diagnosa"                    => json_encode($arr_diagnosa),
                "terapi"                      => json_encode($arr_terapi),
                "lab"                         => json_encode($arr_lab),
                "komorbid"                    => json_encode($arr_komorbid),
                "vaksin"                      => json_encode($arr_vaksin),
                "tanggalkeluar"               => $tanggalKeluar,
                "statuskeluarid"              => $statusKeluarId,
                "statuspasiensaatmeninggalid" => $statusPasienSaatMeninggalId,
                "penyebabkematianlangsungid"  => $penyebabKematianLangsungId,
                "laporan_id"                  => $laporan_id,
                "create_time"                 => date('Y-m-d H:i:s'),
                "create_id"                   => $this->S['userdata']->pid,
            );

            $sql_ = !$rs->EOF ? $base->db->getUpdateSQL($rs, $data_insert) : $base->db->getInsertSQL($rs, $data_insert);

            $ok   = $base->dbQuery($sql_);

            if ( !$ok || $base->db->debug )
            {
                $base->db->rollBackTrans();
                die('debug');
            }
            else
            {
                $base->db->CommitTrans();
                $alert = 'Data berhasil disimpan';
                die('<script language="javascript">
                    alert(\''.$alert.'\');
                    window.location.replace(\'?mod=rs_online&cmd=list&'.MYSID.'\');
                </script>');
            }
        }
        else
        {
            var_dump($ret); die;
        }

    }

    function _sendHttp($base, $path, $data, $req_type = 'POST')
    {
        /* ambil token dulu */
        $url   = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'rs_online_url_api_covid'");
        $token = $this->_getToken($base, $url);

        if ( $token !== 'token_not_created' )
        {
            $ch = curl_init($url.$path);

            $header =   array(
                'Accept: */*',
                'Content-Type: application/json',
                'Authorization: Bearer '.$token
            );

            curl_setopt($ch, CURLOPT_HTTPHEADER, $header);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, TRUE);
            curl_setopt($ch, CURLOPT_POST, 1);
            curl_setopt($ch , CURLOPT_CUSTOMREQUEST, $req_type);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
            
            $response = curl_exec($ch);
            curl_close ($ch);

            return json_decode($response, true);
        }
        else
        {
            die('token_not_created : cek status request dan response pesan dari server kemenkes');
        }
    }

    function _getToken($base, $url)
    {
        $user = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'rs_online_username'");
        $pass = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'rs_online_password'");

        /* server staging */
        if ( $url == 'http://202.70.136.86:3020' )
        {
            $data = array(
                'kode_rs' => $user,
                'password' => $pass,
            );
        }
        else if ( $url == 'http://202.70.136.24:3020' ) 
        {
            $data = array(
                'email' => $user,
                'password' => $pass,
            );
        }

        $ch = curl_init($url.'/api/rslogin');

        $header =   array(
            'Accept: */*',
            'Content-Type: application/json',
        );

        curl_setopt($ch, CURLOPT_HTTPHEADER, $header);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, TRUE);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        
        $response = curl_exec($ch);
        curl_close ($ch);

        $raw_response = json_decode($response, true);

        if ( $raw_response['status'] && $raw_response['message'] == 'access token created' )
        {
            return $raw_response['data']['access_token'];
        }
        else
        {
            return 'token_not_created';
        }
    }

    function sub_search_pasien($base)
    {
        $q = $this->get_var('q');

        if ( $q )
        {
            $addCond = " AND a.pid = " . intval($q);
            
            if ( intval($q) == 0 ) {
                $addCond = " AND lower(a.name_real) LIKE '%".strtolower($q)."%'";
            }

            $sql = "SELECT a.pid, a.name_real, b.prov_id_alt, c.kab_id_alt, d.kec_id_alt, a.citizenship, a.email, a.nat_id_nr, TO_CHAR(a.date_birth, 'YYYY-MM-DD') as tgl_lahir
                        , (CASE WHEN a.sex = 'f' THEN 'P' ELSE 'L' END) as sex, a.mobile_nr1
                    FROM person a, provinsi b, kabupaten c, kecamatan d
                    WHERE trim(b.provinsi) = trim(a.addr_province) AND trim(c.kabupaten) = trim(a.kabupaten) AND trim(d.kecamatan) = trim(a.kecamatan) AND a.pid > 0 $addCond";

            $rs = $base->dbQuery($sql);

            while( !$rs->EOF )
            {
                echo $rs->fields['name_real'].'|'.$rs->fields['pid'].'|'.$rs->fields['prov_id_alt'].'|'
                    .$rs->fields['kab_id_alt'].'|'.$rs->fields['kec_id_alt'].'|'.$rs->fields['citizenship'].'|'
                    .$rs->fields['email'].'|'.$rs->fields['nat_id_nr'].'|'.$rs->fields['tgl_lahir'].'|'
                    .$rs->fields['sex'].'|'.$rs->fields['mobile_nr1']."\n";
                $rs->moveNext();
            }

            die;
        }
    }

    function sub_get_regis($base)
    {
        $pid = intval($this->get_var('pid'));

        $reg = $base->dbQuery("SELECT b.name_formal || ' [' || TO_CHAR(a.reg_date, 'YYYY-MM-DD') || ']' as reg, TO_CHAR(a.reg_date, 'YYYY-MM-DD') as tgl_reg, a.regpid,
                                (CASE WHEN a.current_dept_nr = 18 THEN '2' WHEN a.is_inpatient = 't' THEN '3' ELSE '1' END) as jenis_pasien
                                FROM regpatient a, department b
                                WHERE b.did = a.current_dept_nr AND a.is_discharged IS NOT TRUE AND a.pid = $pid");

        $ret = array();

        while( !$reg->EOF )
        {
            $ret[] = $reg->fields;
            $reg->moveNext();
        }

        die(json_encode($ret));
    }

    function sub_mapping($base)
    {
        $tpl = $base->_get_tpl("rs_online/mapping.html");



        $this->tpl = $tpl;
    }

    function sub_upload($base)
    {
        loadClass('Spreadsheet_Excel_Reader');

        if ( isset($_FILES['file_kecamatan']) && $_FILES['file_kecamatan']['name'] == 'mapping_kecamatan.xls' )
        {
            $xls = new Spreadsheet_Excel_Reader;
            $xls->read($_FILES['file_kecamatan']['tmp_name']);
            $data_kec = $xls->sheets[0]['cells'];

            $sql = array();

            if( !empty($data_kec) )
            {

                foreach($data_kec as $myidx => $myrow)
                {
                    /* mulai proses data dari row 3 dan yg sudah ada data mapping */
                    if ( $myidx >= 3 && $myrow[7] != '' ) {
                        $sql[] = "UPDATE kecamatan SET kec_id_alt = $myrow[7] WHERE kec_id = $myrow[5]";
                    }
                }
            }
        }

        if ( isset($_FILES['file_kabupaten']) && $_FILES['file_kabupaten']['name'] == 'mapping_kabkota.xls' )
        {
            $xls2 = new Spreadsheet_Excel_Reader;
            $xls2->read($_FILES['file_kabupaten']['tmp_name']);
            $data_kab = $xls->sheets[0]['cells'];

            if( !empty($data_kab) )
            {

                foreach($data_kab as $myidx => $myrow)
                {
                    /* mulai proses data dari row 3 dan yg sudah ada data mapping */
                    if ( $myidx >= 3 && $myrow[7] != '' ) {
                        $sql[] = "UPDATE kabupaten SET kab_id_alt = $myrow[7] WHERE kab_id = $myrow[5]";
                    }
                }
            }
        }

        if ( count($sql) > 0 )
        {
            $base->db->beginTrans();

            $ok = true;

            foreach($sql as $s)
            {
                $ok = $base->dbQuery($s);

                if ( !$ok )
                {
                    break;
                }
            }

            if ( !$ok )
            {
                $base->db->rollBackTrans();
            }
            else
            {
                $base->db->commitTrans();
                $alert = 'Data berhasil disimpan';
                die('<script language="javascript">
                    alert(\''.$alert.'\');
                    window.location.replace(\'?mod=rs_online&cmd=mapping&'.MYSID.'\');
                </script>');
            }
        }
        else
        {
            $alert = 'Tidak ada data yang di mapping';
            die('<script language="javascript">
                alert(\''.$alert.'\');
                window.location.replace(\'?mod=rs_online&cmd=mapping&'.MYSID.'\');
            </script>');
        }
    }

    function sub_config($base)
    {
        //$base->db->debug = true;
        $tpl = $base->_get_tpl('rs_online/config.html');
        
        $tpl->defineDynamicBlock('row');
        $data      = $this->get_var('data');
        $deskripsi = $this->get_var('deskripsi');
        $cgid      = $this->get_var('cgid');
        $mod       = $this->get_var('mod');
        $sql_cb    = "SELECT cg_name,cgid FROM configs_group ORDER BY cg_urutan";
        $rs_cb     = $base->dbquery($sql_cb);
        $cmb       = $rs_cb->getmenu2('cgid', $cgid, true, false, 0, 'class="textbox"');
        
        $tpl->assign(array(
            'TITLE' => $img . $base->getLang('Control Panel'),
            'DESC' => $base->getLang('Deskripsi'),
            'DATA' => $base->getLang('Data'),
            'TYPE' => $base->getLang('Tipe'),
            'Group' => $base->getLang('Group'),
            'VDESKRIPSI' => $deskripsi,
            'vdata' => $data,
            'CBGROUP' => $cmb,
            'MOD' => $mod,
            'SID' => MYSID
        ));
        
        $addsql  = '';
        $addsql2 = '';
        
        if ($data != '') {
            $addsql .= " AND lower(a.data) like '%" . strtolower($data) . "%'";
            $addsql2 .= " AND lower(a.data) like '%" . strtolower($data) . "%'";
        }
        
        if ($deskripsi != '') {
            $addsql .= " AND lower(a.description) like '%" . strtolower($deskripsi) . "%'";
            $addsql2 .= " AND lower(a.keterangan) like '%" . strtolower($deskripsi) . "%'";
        }
        
        if ($cgid) {
            $addsql .= " AND a.cgid = " . $cgid . " ";
            $addsql2 .= " AND a.cgid = " . $cgid . " ";
        }
        
        $sql = "SELECT *
                FROM (
                  (SELECT  a.confname, a.description, a.data, a.data_type, a.cgid, b.cg_name, b.cg_urutan, 1 as conftype, a.is_editable
                  FROM configs_rs  a, configs_group b
                  WHERE a.cgid = b.cgid AND a.is_show is true  AND b.cgid=24
                      {$addsql})
                  UNION ALL
                  (SELECT  a.confname, a.keterangan as description, a.data, '' as data_type, a.cgid, b.cg_name, b.cg_urutan, 2 as conftype, a.is_editable
                  FROM configs a, configs_group b
                  WHERE a.cgid = b.cgid AND a.is_show is true AND b.cgid=24
                      {$addsql2} )
                ) aa
                ORDER BY aa.cg_urutan, aa.cg_name, aa.description";
        
        $rs = $base->dbQuery($sql);

        if ($rs->EOF)
        {
            $tpl->assign('row', "<tr><td colspan='10'>" . $base->getLang('Data tidak ditemukan') . "</td></tr>");
        }

        $old_group = '';

        while ( !$rs->EOF )
        {
            if ($old_group != $rs->fields['cgid'])
                $configsub = '<tr><td colspan="3" class="red"><strong>' . strtoupper($rs->fields['cg_name']) . '</strong></td></tr>';
            else
                $configsub = '';
            
            if ($rs->fields['is_editable'] == 't')
                $desc = '<a href="?mod=edit_masterdata_control_panel&confname=' . $rs->fields['confname'] . '&type=' . $rs->fields['conftype'] . '&' . MYSID . '" onClick="NewWindow(this.href,\'\',600,260,\'auto\');return false;">' . $rs->fields['description'] . '</a>';
            else
                $desc = $rs->fields['description'];
            
            $tpl->assignDynamic('row', array(
                'CONFIGSUB' => $configsub,
                'VCONFNAME' => $rs->fields['confname'],
                'VDESC' => $desc,
                'VDATA' => $rs->fields['data'],
                'VTYPE' => $rs->fields['data_type'],
                'TYPE' => $rs->fields['conftype']
            ));

            $tpl->parseConcatDynamic('row');
            
            $old_group = $rs->fields['cgid'];
            
            $rs->movenext();
        }

        $this->tpl = $tpl;
    }

    function sub_search_icd($base)
    {
        $q = $this->get_var('q');
        $komorbid = $this->get_var('komorbid');

        $addCond = '';
        if ( $komorbid == '1' ) $addCond = " AND is_covid IS TRUE ";

        $rs = $base->dbQuery("SELECT kode||' - '||nama as nama, kode FROM icd10 WHERE 1 = 1 $addCond IS TRUE AND (LOWER(kode) LIKE '%".strtolower($q)."%' OR LOWER(nama) LIKE '%".strtolower($q)."%') LIMIT 10");

        while( !$rs->EOF )
        {
            echo $rs->fields['nama'].'|'.$rs->fields['kode']."\n";
            $rs->movenext();
        }

        die;
    }

    function sub_search_terapi($base)
    {
        /* data dari web API kemenkes */
        $json = '[{"id":15,"nama":"Antiviral Remdesivir 200 mg"},{"id":16,"nama":"Favipiravir 200 mg"},{"id":17,"nama":"Antiviral Lainnya (kombinasi lopinovir+ritonavir)"},{"id":18,"nama":"Chloroquine Phospate 500 mg"},{"id":19,"nama":"Vitamin C "},{"id":20,"nama":"Antibiotik Macrolide 500 mg"},{"id":21,"nama":"Antibiotik Floroquinolone 750 mg"},{"id":22,"nama":"Antibiotik Lainnya"},{"id":47,"nama":"Oseltamivir tab 75 mg"},{"id":48,"nama":"Azitromisin"},{"id":49,"nama":"Tocilizumab 20 Mg/mL"},{"id":50,"nama":"IVIG (0.3-0.5 gram/kg BB)"},{"id":52,"nama":"Vitamin E"},{"id":63,"nama":"Vitamin D"},{"id":64,"nama":"Actemra "},{"id":65,"nama":"Remdesivir Inj 100 mg"},{"id":66,"nama":"Vit C (Asam askorbat) inj 1000 mg"},{"id":67,"nama":"Vit C (Asam askorbat) tab 250 mg"},{"id":68,"nama":"Vit C (Asam askorbat) tab 500 mg"},{"id":69,"nama":"Vit B1 (Tiamin) Inj"},{"id":70,"nama":"Vitamin D3 5000 IU"},{"id":71,"nama":"Zinc tab dispersible 20 mg"},{"id":72,"nama":"Zinc sirup 20 mg / 5 ml"},{"id":73,"nama":"Zinc serbuk 10 mg"},{"id":74,"nama":"Azitromisin tab 500mg"},{"id":75,"nama":"Azitromisin 500 mg Inj"},{"id":76,"nama":"Levofloxacin tab 500 mg"},{"id":77,"nama":"Levofloxacin tab 750 mg"},{"id":78,"nama":"Levofloxacin infus 5 mg/mL"},{"id":79,"nama":"Fondaparinux inj 2,5 mg/0,5 mL"},{"id":80,"nama":"Enoksaparin sodium inj 10.000 IU/mL"},{"id":81,"nama":"Heparin Na inj 5.000 IU/mL (i.v./s.k.)"},{"id":82,"nama":"N- Asetil Sistein kap 200 mg"},{"id":83,"nama":"N- Asetil sistein granul"},{"id":84,"nama":"N- Asetil Sistein Inhalasi"},{"id":85,"nama":"Imunoglobulin Intravena Inj 50 mg/mL"},{"id":86,"nama":"Human Imunoglobulin 10%"},{"id":87,"nama":"Deksametason tab 0.5mg"},{"id":88,"nama":"Deksametason Inj 5 mg/mL"},{"id":89,"nama":"Protamine Sulfat Inj 10 mg/mL (i.v)"},{"id":98,"nama":"Isoprinosin"},{"id":99,"nama":"Anti Koagulan"},{"id":100,"nama":"Plasma Konvalesen"}]';

        $data = json_decode($json, true);

        foreach ($data as $d)
        {
            echo $d['nama'].'|'.$d['id']."\n";
        }

        die;
    }
}
