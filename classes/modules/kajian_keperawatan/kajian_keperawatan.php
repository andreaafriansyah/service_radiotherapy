<?php
/* vim: set expandtab tabstop=4 shiftwidth=4 softtabstop=4 foldmethod=marker */
// +----------------------------------------------------------------------+
// | PHP version 4                                                        |
// +----------------------------------------------------------------------+
// | Copyright (c) 2004 Terakorp Indonesia                                |
// | All rights reserved.                                                 |
// +----------------------------------------------------------------------+
//
// $Id: keperawatan.php,v 1.1 2004/11/03 11:26:42 firman Exp $

/**
 * Load DateParse class.
 */
Base::loadClass('dateparse');

/**
 * Load TeraNavbar class.
 */
Base::loadClass('navbar.teranavbar');

/**
 * Class for creating pengkajian keperawatan report.
 *
 * @author Firman Wandayandi <firman@php.net>
 * @package Modules
 * @subpackage Keperawatan
 * @since 2004/11/03 11:31:45
 */
class kajian_keperawatan extends Modules
{
    // {{{ Properties

    /**
     * An instance of teratemplate object.
     *
     * @var object
     * @access protected
     */
    var $tpl = null;

    /**
     * Module name.
     *
     * @var string
     * @access protected
     */
    var $modname = "Pengkajian Keperawatan";

    /**
     * Error message.
     *
     * @param string
     * @access protected
     */
    var $errormsg = "";

    // }}}
    // {{{ Constructor

    /**
     * Constructor.
     *
     * @param object $base An instance of mainpage object.
     * @param string $submenu Submenu name.
     *
     * @access public
     */
    function kajian_keperawatan(&$base, $submenu = '')
    {
        if (!defined('BASE_LOADED')) {
            die('kajian_keperawatan: base class not loaded');
        }

        // Run parent constructor.
        parent::Modules();

        $function = "sub_$submenu";
        if (method_exists($this, $function)) {
            $this->$function($base);
        } else {
            htmldie("kajian_keperawatan: undefined method $func");
        }
    }

    // }}}
    // {{{ sub_controller()

    /**
     * Controller, sub command via HTTP GET/POST variables, for decrease xml
     * tags, on the layout file.
     *
     * @param object $base An instance of mainpage object.
     *
     * @access public
     */
    function sub_controller(&$base)
    {
        $submenu = $this->get_var('cmd');
        $function = "sub_$submenu";
        if (method_exists($this, $function) &&
            (!eregi('controller', $submenu)))
        {
            $this->$function($base);
        } else {
            //$this->sub_company_bill_list(&$base);
        }
    }

    // }}}
}

class kajian_keperawatan_data
{
    /**
     * A. BIODATA.
     *
     * @var array
     * @access public
     */
    var $bio_head = array(
        'tgl_janji'         => 0,   // Hari, tgl Perjanjian (PHP timestamp).
        'ruang'             => '',  // Ruangan.
        'tgl_masuk'         => 0,   // Tgl. Masuk (PHP timestamp).
        'nama'              => '',  // Nama.
        'umur'              => '',  // Umur.
        'pendidikan'        => '',  // Pendidikan.
        'agama'             => '',  // Agama.
        'alamat'            => '',  // Alamat.
        'telp'              => '',  // Telp.
        'nama_pengantar'    => '',  // Nama Pengantar.
        'penanggung_jawab'  => '',  // Penanggung jawab.
        'hub_dgn_pasien'    => '',  // Hub. Dengan pasien.
        'alamat_pengantar'  => '',  // Alamat.
        'telp_pengantar'    => ''   // Telp. Pengantar.
    );

    /**
     * I. Pengkajian Keperawatan.
     *
     * @var array
     * @access public
     */
    var $bio_kajian_keperawatan = array(
        'pengkajian_diambil_dari'   => 0,       // Pengkajian diambil dari
                                                // (0 = blank, 1 = pasien, 2 = orang lain)
        'riwayat_penyakit_skr'      => '',      // Riwayat Penyakit sekarang.
        'diagnosa'                  => '',      // Diagnosa.
        'riwayat_penyakit_lalu'     => '',      // Riwayat Penyakit lalu.
        'pernah_dirawat'            => false,   // Pernah dirawat (true = Ya, false = tidak),
                                                // default false.
        'dirawat'                   => array(
            'kapan'         => '',  // Dirawat kapan.
            'dimana'        => ''   // Dirawat dimana.
        ),
        'pernah_dioperasi'          => false,   // Pernah dirawat (true = Ya, false = tidak),
                                                // default false.
        'dioperasi'                 => array(
            'kapan'         => '',  // Kapan dioperasi.
            'dimana'        => '',  // Dimana dioperasi.
            'apa'           => '',  // Operasi apa.
            'alat_bantu'    => ''   // Alat bantu yang dipakai operasi.
        )
    );

    /**
     * II. Pertumbuhan dan Perkembangan (untuk Pasien Balita)
     *
     * @var array
     * @access public
     */
    var $bio_tumbuh_kembang = array(
        'lahir'                 => 0,   // Tgl lahir (PHP timestamp).
        'bb_lahir'              => 0,   // BB lahir
        'tb'                    => 0,   // TB.
        'umur_dlm_kehamilan'    => 0,   // Umur dlm Kehamilan.
        'bb_sekarang'           => 0,   // BB Sekarang.
        'kelainan'              => '',  // Kelainan.
        'nutrisi_asi'           => 0,   // Nutrisi ASI (0 = blank, 1 = susu buatan,
                                        // 2 = Makanan tambahan, 3 = Imunisasi dasar,
                                        // 4 = Ulang jenis).
        'perkembangan'          => array(
            'membalik_badan'    => 0,   // Membalik badan.
            'duduk'             => 0,   // Duduk.
            'mengoceh'          => 0,   // Mengoceh.
            'berdiri'           => 0,   // Berdiri.
            'berbicara'         => 0,   // Berbicara.
            'berjalan'          => 0    // Berjalan.
        )
    );

    /**
     * B. PENGKAJIAN DATA
     */

    /**
     * I. KARDIO RESPIRATORI
     */
    $pdata_kardio_respiratori = array(
        // 1. Tanda vital
        'tanda_vital' => array(
            'S'                 => '',
            'N'                 => '',
            'td'                => ''
        ),
        // 2. Respiratori
        'respiratori' => array(
            'nyeri'             => false,   // Nyeri
            'cyanosis'          => false,   // Cyanosis
            'batuk_darah'       => false,   // Batuk Darah
            'ortopnes'          => false,   // Ortopnes
            'dynapnue'          => false,   // Dynapnue
            'sputum'            => false,   // Sputum
            'retraksi_dada'     => false,   // Retraksi Dada
            'nafas_dangkal'     => false,   // Nafas dangkal
            'kesimpulan'        => ''       // Kesimpulan
        ),
        // 3. Sirkulasi
        'sirkulasi' => array(
            'nyeri_dada'        => false,   // Nyeri dada
            'sakit_kepala'      => false,   // Sakit Kepala
            'palpitasi'         => false,   // Palpitasi
            'palpebra'          => false,   // Palpebra
            'ictus_cordia'      => false,   // Ictus cordia
            'capirally_refil'   => false,   // Capirally refil
            'kram_kaki'         => false,   // Kram kaki
            'edema'             => false,   // Edema
            'ascites'           => false,   // Ascites
            'oedem'             => false,   // Oedem
            'terlihat'          => false,   // Terlihat
            'gt_2_detik'        => false,   // >2 detik
            'finger_print'      => false,   // Finger print
            'clubbing_finger'   => false,   // Clubbing finger
            'tak_oedem'         => false,   // Tak Oedem
            'tak_terlihat'      => false,   // Tak terlihat
            'lt_2_detik'        => false,   // <2 detik
            'kesimpulan'        => ''       // Kesimpulan
        )
    );

    /**
     * II. MAKANAN / MINUM / NUTRISI
     */
    var $mkn_mnm_nutrisi = array(
        'tb'                    => 0,
        'bb'                    => 0,
        'perubahan_bb'          => false,
        'pola_makan'            => '',
        'nafsu_makan'           => 0, // (0 = blank, 1 = Baik, 2 = Kurang, 3 = Tidak ada)
        'pantangan'             => 0, // (0 = blank, 1 = Makanan, 2 = Minum, 3 = Obat)
        'minum'                 => 0,
        'keluhan'               => 0,   // (0 = blank, 1 = Mual, 2 = Muntah, 3 = Sakit gigi,
                                        //  4 = Haus, 5 = Sakit, 6 =  Mulut, 7 = Sukar menelan,
                                        //  8 = Gangguan, 9 = Mengecap)
        'lain_lain'             => '',
        'sel_lendir_mulut'      => 0,   // (0 = blank, 1 = Lembab, 2 = Merah, 3 = Stomatis.
        'kebersihan_rong_mulut' => 0,   // (0 = blank, 1 = Bau, 2 = Tak Bau)
        'lidah'                 => 0,   // (0 = blank, 1 = Kotor, 2 = Hipotropi, 3 = Lain-lain
        'kesimpulan'            => ''
    );

    /**
     * III. ELIMINASI
     */
    var $eliminasi = array(
        'bab-frekuensi'         => '',      // BAB Frekuensi.
        'bab-frekuensi_bau'     => '',      // bau
        'konsistensi'           => '',      // Konsistensi
        'konsistensi_warna'     => '',      // warna
        'kesulitan'             => '',      // Kesulitan
        'obstifasi_konstipasi'  => false,   // Obstifasi / konstipasi
        'bab-frekuensi_warna'   => '',      // BAB Frekuensi warna
        'kesulitan' => array(
            'tak_ada'   => false,   // Tak ada
            'oliguri'   => false,   // Oliguri
            'poliuri'   => false,   // Poliuri
            'dysuri'    => false,   // Dysuri
            'kateter'   => false,   // Kateter
            'menetes'   => false,   // Menetes
            'sering'    => false,   // Sering
            'panas'     => false,   // Panas
            'retensi'   => false,   // Nyeri
            'hematuri'  => false    // Lain-lain
        ),
        'keringat'              => 0,   // 0 = blank, 1 = banyak, 2 = sedikit.
        'bau_nafas'             => '',  //
        'kesimpulan'            => ''
    );

    var $integritas_kulit = array(
        'lembab'        => false,
        'kering'        => false,
        'basah'         => false,
        'bercahaya'     => false,
        'pucat'         => false,
        'bersisik'      => false,
        'kemerahan'     => false,
        'keabu-abuan'   => false,
        'kenyal'        => false,
        'ikterik'       => false,
        'luka'          => array(
            'lokasi'        => '',
            'tingkat'       => '',
            'ukuran'        => '',
            'kead luka'     => '',
            'eksudat_bau'   => '',
        ),
        'tugor' => array(
            'baik'      => false,
            'jelek'     => false,
            'kurang'    => false
        ),
        'kuku' => array(
            'tak_mudah_patah'   => false,
            'cianosis'          => false,
            'paronichia'        => false,
            'mudah_patah'       => false,
            'hiperemisis'       => false
        ),
        'kesimpulan' => ''
    );

    var $melakukan_mobilisasi = array(
        'keadaan_tulang' => array(
            'kontinyuitas'      => false,
            'diskontiyuitas'    => false,
        ),
        'letak_diskontiyuitas' => '',
        'tangan_yg_dominan' => array(
            'kanan' => false,
            'kiri'  => false
        ),
        'bahu' => array(
            'simetris' => false,
            'tak_simetris' = > false
        ),
        'bentuk_tulang_belakang' => array(
            'normal'    => false,
            'kiposis'   => false,
            'lordisis'  => false,
            'skoliosis' => false
        ),
        'ekstreminitas_atas' => array(
            'mandiri'       => false,
            'terbatas'      => false,
            'simetris'      => false,
            'asimetris'     => false,
            'terkoordinasi' => false,
            'koordinasi'    => false
        ),
        'ekstreminitas_bawah' => array(
            'mandiri'           => false,
            'terbatas'          => false,
            'parese'            => false,
            'simetris'          => false,
            'asimetris'         => false,
            'paralise'          => false,
            'terkoordinasi'     => false,
            'koordinasi'        => false,
            'lainnya'           => false,
            'refleks_tendon'    => false
        ),
        'kemampuan_rentang_gerak_sendi' => '',
        'peradangan_sendi' => '',
        'kesadaran' => '',
        'kesadaran_ops' => array(
            'compos_mentis'     => false,
            'soporo-comateus'   => false,
            'sopor'             => false,
            'somonolens'        => false,
            'apatis'            => false,
            'coma'              => false
        ),
        'kesimpulan' => ''
    );

    var $istirahat_dan_tidur = array(
        'normal'                         => false,
        'sukar_tidur'                    => false,
        'tidur_lelap'                    => false,
        'tidak_merasa_segar_saat_bangun' => false
        'lama_tidur'                     => '',
        'istirahat_siang'                => array(
            'ya'    => false,
            'tidak' => false
        ),
        'pengantar_tidur'                => array(
            'baca'  => false,
            'musik' => false,
            'obat'  => false
        ),
        'kesimpulan'                     => ''
    );

    var $kebersihan_diri = array(
        'kebersihan_mandi' => array(
            'banyak'    => 0,
            'sendiri'   => false,
            'dibantu'   => false
        ),
        'memelihara_mulut_gigi' => 0,
        'memelihara_rambut'     => 0,
        'memelohara_kuku'       => 0,
        'tidak_mampu'           => array(
            'mandi'         => false,
            'sikat_gigi'    => false,
            'berpakaian'    => false,
            'berdandan'     => false
        ),
        'kesimpulan'        => ''
    );

    var $menjaga_lingkungan = array(
        'kebiasaan' => array(
            'alkohol' => false,
            'merokok' => false,
            'obat'    => false
        ),
        'faktor_resiko' => array(
            'bunuh_diri'    => false,
            'menyerang'     => false,
            'lari'          => false,
            'jatuh'         => false,
            'seksual'       => false
        ),
        'status_hukum' => '',
        'perasaan_terancam_keamanan_diri' => array(
            'ya'    => false,
            'tidak' => false
        ),
        'perasaan_terancam' => '',
        'kesimpulan' => ''
    );

    var $komunikasi = array(
        'bahasa_harian' => array(
            'indonesia' => false,
            'daerah'    => false,
            'lainya'    => false,
        ),
        'berbicara' => array(
            'normal'                    => false,
            'gagap'                     => false,
            'aphasia'                   => false,
            'cepat'                     => false,
            'parau'                     => false,
            'tidak_dapat_menyampaikan'  => false
        ),
        'hubungan_dgn_keluarga' => array(
            'akrab'     => false,
            'renggang'  => false,
            'biasa'     => false,
            'terganggu' => false
        ),
        'hubungan_dgn_orang_lain' => array(
            'akrab'     => false,
            'renggang'  => false,
            'biasa'     => false,
            'terganggu' => false
        ),
        'ekspresi_dan_emosi' => array(
            'tegang_marah'      => false,
            'bahagia'           => false,
            'depresi'           => false,
            'senang'            => false,
            'mudah_tersinggung' => false
        ),
        'kemampuan_menyampaikan_pendapat' => array(
            'baik'  => false,
            'buruk' => false
        ),
        'sensorik_lihat' => array(
            'kanan' => '',
            'kiri'  => ''
        ),
        'sensorik_dengar' => array(
            'kanan' => '',
            'kiri'  => ''
        ),
        'sensorik_pembauan' => '',
        'kesimpulan' => ''
    );

    var $pengetahuan_minat_thd_kesehatan = array(
        'proses_berfikir' => array(
            'utuh'              => false,
            'bingung'           => false,
            'lusi'              => false,
            'delusi'            => false,
            'halusinasi'        => false,
            'ingatan_kurang'    => false
        ),
        'penyakit_yg_diderita'          => false,
        'tindakan_pengobatan'           => false,
        'diet_yg_harus_dijalani'        => false,
        'perubahan_sehari_hari'         => false,
        'kebutuhan_sbg_individu'        => false,
        'melakukan_keg_sehari_hari'     => false,
        'menggali_kebutuhan_dasar'      => false,
        'meningkatkan_kualitas_hidup'   => false,
        'kesimpulan'                    => false
    );

    var $seksualitas_dan_repodruksi = array(
        'payudara' => array(
            'benjolan'  => false,
            'bengkak'   => false
        ),
        'genetalia' => array(
            'pembengkakan'  => false,
            'prolaps_uteri' => false,
            'flour_albus'   => false
        ),
        'menstruasi' => array(
            'siklus'    => 0,
            'lama'      => 0,
            'msl'       => 0
        ),
        'uretra' => array(
            'discharge' => false,
            'radang'    => false,
            'lainnya'   => false
        ),
        'testis' => array(
            'bengkak'   => false,
            'radang'    => false,
            'lainnya'   => false
        ),
        'kesimpulan' => ''
    );

    var $sistem_nilai_kepercayaan = array(
        'percaya_adanya_tuhan'  => false,
        'sakit_ini_peringatan'  => false,
        'kegiatan_ibadah_di_rs' => ''
    );

    var $persepsi_diri = array(
        'hal_yang_dipikirkan_saat_ini'      => '',
        'kesulitan_yang_dialami_saat_ini'   => ''
    );

    var $koping_dan_pertahanan = array(
        'yang_dilakukan_bila_sedang_stress' => ''
    );

    var $harapan_yg_ingin_diperoleh_pasien_dr_perawat = '';

    var $masalah = array(
        'kardio_respiratori' => array(
            'g_atur_suhu_tubuh'             => false,   // Gangguan pengaturan suhu tubuh.
            'g_tukar_gas'                   => false,   // Gangguan pertukaran gas.
            'g_penuh_oksigen'               => false,   // Gangguan pemenuhan oksigen.
            'potensial_aspirasi'            => false,   // Perubahan perusi jaringan perifer.
            'g_konsep_diri'                 => false,   // Gangguan konsep diri.
            'lainnya'                       => ''
        ),
        'mkn_mnm_nutrisi' => array(
            'g_nutrisi_kurang'              => false,   // Gangguan nutrisi kurang dari kebutuhan tubuh.
            'g_nutrisi_lebih'               => false,   // Gangguan nutrisi lebih dari kebutuhan tubuh.
            'g_keseimbangan'                => false,   // Gangguan keseimbangan carian dan elektrolit.
            'lainnya'                       => ''
        ),
        'eleminasi' => array(
            'per_pola_el_retensi'           => false,   // Perubahan pola eleminasi retensi urine.
            'per_pola_el_incontinensia'     => false,   // Perubahan pola eleminasi incontinensia urine.
            'per_pola_el_bab_diare'         => false,   // Perubahan pola eleminasi BAB diare.
            'per_pola_el_bab_konstipasi'    => false,   // Perubahan pola eleminasi BAB konstipasi.
            'lainnya'                       => ''
        ),
        'integritas_kulit' => array(
            'g_integritas_kulit'            => false,   // Gangguan integritas kulit / jaringan.
            'pot_g_integritas_kulit'        => false,   // Potensial gangguan integritas kulit.
            'lainnya'                       => ''
        ),
        'mobilisasi' => array(
            'g_mobilisasi_fisik'            => false,   // Gangguan mobilisasi fisik.
            'per_penampilan_dan_peran'      => false,   // Perubahan penampilan dan peran.
            'pot_perlukaan'                 => false,   // Potensi perlukaan / cidera.
            'pot_per_sistem_tubuh'          => false,   // Potensi perubahan sistem tubuh.
            'lainnya'                       => ''
        ),
        'istirahat' => array(
            'g_pola_istirahat'              => false,   // Gangguan pola istirahat / tidur.
            'lainnya'                       => ''
        ),
        'kebersihan_diri' => array(
            'keterbatasan_merawat_diri'     => false,   // Keterbatasan merawat diri / Menata diri dan
                                                        // Berpakaian.
            'lainnya'                       => ''
        ),
        'lingkungan' => array(
            'g_rasa_aman'                   => false,   // Potensial melukai diri dan orang lain.]
            'pot_keracunan'                 => false,   // Potensial keracunan.
            'lainnya'                       => ''
        ),
        'komunikasi' => array(
            'g_komunikasi_verbal'           => false,   // Gangguan Komunikasi Verbal.
            'g_interaksi_sosial'            => false,   // Gangguan Interaksi Sosial.
            'per_peran'                     => false,   // Perubahan Peran.
            'pot_per_paran'                 => false,   // Potensial perubahan peran.
            'konflik_peran'                 => false,   // Konflik Peran.
            'g_interaksi_sosial'            => false,   // Gangguan interaksi sosial.
            'kecemasan'                     => false,   // Kecemasan(cemas, ringan, sedang).
            'harga_diri_rendah'             => false    // Harga diri rendah, Potensial cedera.
        ),
        'peng_thd_kesehatan' => array(
            'kurang_pengetahuan'            => false,   // Kurang pengetahuan.
            'per_proses_fikir'              => false,   // Perubahan proses fikir.
            'g_penyesuaian_diri'            => false,   // Gangguan penyesuain diri.
            'g_konsep_diri'                 => false,   // Gangguan konsep diri.
        ),
        'seksualitas_reproduksi' => array(
            'per_pola_seksualitas'          => false,   // Perubahan pola seksualitas.
            'g_rasa_nyaman'                 => false,   // Gangguan rasa nyaman.
            'g_fungsi_seksualitas'          => false,   // Gangguan fungsi seksual.
        ),
        'sistem_nilai_kepercayaan' => array(
            'g_kepercayaan_diri'            => false,   // Gangguan kepercayaan diri.
            'g_kekuatan_sprititual'         => false,   // Gangguan kekuatan spiritual.
            'lainnya'                       => ''
        ),
        'koping_dan_pertahanan' => array(
            'koping_ind_inadekuat'          => false,   // Koping individu inadekuat.
        )
    );
}
?>
