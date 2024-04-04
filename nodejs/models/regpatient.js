module.exports = (sequelize, DataTypes) => {
  const Model = sequelize.define('regpatient', {
    regpid: {
      type: DataTypes.INTEGER,
      primaryKey: true,
    },
    pid: {
      type: DataTypes.INTEGER,
    },
    current_dept_nr: {
      type: DataTypes.INTEGER,
    },
    current_ward_nr: {
      type: DataTypes.INTEGER,
    },
    current_room_nr: {
      type: DataTypes.INTEGER,
    },
    current_bed_nr: {
      type: DataTypes.INTEGER,
    },
    current_pos_nr: {
      type: DataTypes.INTEGER,
    },
    parent_regpid: {
      type: DataTypes.INTEGER,
    },
    regtype_id: {
      type: DataTypes.INTEGER,
    },
    doctor_id: {
      type: DataTypes.INTEGER,
    },
    reg_date: {
      type: DataTypes.DATE,
    },
    is_inpatient: {
      type: DataTypes.BOOLEAN,
    },
    reg_status: {
      type: DataTypes.STRING(32),
    },
    referrer_diagnosis: {
      type: DataTypes.STRING,
    },
    referrer_recom_therapy: {
      type: DataTypes.STRING,
    },
    referrer_dr: {
      type: DataTypes.STRING,
    },
    referrer_notes: {
      type: DataTypes.TEXT,
    },
    financial_class_nr: {
      type: DataTypes.INTEGER,
    },
    insurance_class_nr: {
      type: DataTypes.INTEGER,
    },
    contact_relation: {
      type: DataTypes.STRING(32),
    },
    is_icu: {
      type: DataTypes.BOOLEAN,
    },
    is_in_dept: {
      type: DataTypes.BOOLEAN,
    },
    consulting_dr: {
      type: DataTypes.STRING(32),
    },
    is_discharged: {
      type: DataTypes.BOOLEAN,
    },
    discharge_date: {
      type: DataTypes.DATE,
    },
    followup_date: {
      type: DataTypes.DATE,
    },
    reg_procedure: {
      type: DataTypes.STRING,
    },
    post_encounter_notes: {
      type: DataTypes.TEXT,
    },
    status: {
      type: DataTypes.STRING(32),
    },
    history: {
      type: DataTypes.TEXT,
    },
    modify_id: {
      type: DataTypes.INTEGER,
    },
    modify_time: {
      type: DataTypes.DATE,
    },
    create_id: {
      type: DataTypes.INTEGER,
    },
    create_time: {
      type: DataTypes.DATE,
    },
    is_del: {
      type: DataTypes.BOOLEAN,
    },
    discharge_by: {
      type: DataTypes.INTEGER,
    },
    referrer_name: {
      type: DataTypes.STRING(200),
    },
    referrer_address: {
      type: DataTypes.STRING(200),
    },
    referrer_internal_dr: {
      type: DataTypes.INTEGER,
    },
    rdid: {
      type: DataTypes.INTEGER,
    },
    is_perjanjian: {
      type: DataTypes.BOOLEAN,
    },
    dsid: {
      type: DataTypes.INTEGER,
    },
    ifirm_id: {
      type: DataTypes.INTEGER,
    },
    urutan: {
      type: DataTypes.INTEGER,
    },
    firm_member: {
      type: DataTypes.INTEGER,
    },
    bagian: {
      type: DataTypes.STRING(64),
    },
    subgroup: {
      type: DataTypes.STRING(64),
    },
    nopeg: {
      type: DataTypes.STRING(64),
    },
    nama_pegawai: {
      type: DataTypes.STRING(64),
    },
    hub_pegawai: {
      type: DataTypes.STRING(64),
    },
    nama_bebas: {
      type: DataTypes.STRING(128),
    },
    alamat_bebas: {
      type: DataTypes.STRING,
    },
    sex_bebas: {
      type: DataTypes.STRING(1),
    },
    req_hcid: {
      type: DataTypes.INTEGER,
    },
    is_differ: {
      type: DataTypes.BOOLEAN,
    },
    is_subspecialist: {
      type: DataTypes.BOOLEAN,
    },
    bill_status: {
      type: DataTypes.INTEGER,
    },
    is_malam: {
      type: DataTypes.BOOLEAN,
    },
    validator_id: {
      type: DataTypes.INTEGER,
    },
    ins_pay_type: {
      type: DataTypes.INTEGER,
    },
    waktu_periksa: {
      type: DataTypes.DATE(0),
    },
    file_masuk: {
      type: DataTypes.BOOLEAN,
    },
    surat_jamin_masuk: {
      type: DataTypes.BOOLEAN,
    },
    file_masuk_date: {
      type: DataTypes.DATE(0),
    },
    surat_jamin_nomor: {
      type: DataTypes.STRING(128),
    },
    no_urut: {
      type: DataTypes.INTEGER,
    },
    reg_reason: {
      type: DataTypes.INTEGER,
    },
    kasus_polisi: {
      type: DataTypes.BOOLEAN,
    },
    perlu_visum: {
      type: DataTypes.BOOLEAN,
    },
    old_doctor_id: {
      type: DataTypes.INTEGER,
    },
    file_status: {
      type: DataTypes.INTEGER,
    },
    is_phone_call: {
      type: DataTypes.BOOLEAN,
    },
    no_reg: {
      type: DataTypes.STRING,
    },
    is_admission: {
      type: DataTypes.BOOLEAN,
    },
    is_done: {
      type: DataTypes.BOOLEAN,
    },
    examine_period: {
      type: DataTypes.INTEGER,
    },
    fgid: {
      type: DataTypes.INTEGER,
    },
    is_consul_now: {
      type: DataTypes.INTEGER,
    },
    is_check_paket: {
      type: DataTypes.BOOLEAN,
    },
    emg_type: {
      type: DataTypes.STRING(100),
    },
    a_counter: {
      type: DataTypes.INTEGER,
    },
    v_counter: {
      type: DataTypes.INTEGER,
    },
    reg_type: {
      type: DataTypes.STRING,
    },
    treatment_notes_igd: {
      type: DataTypes.STRING,
    },
    illnes_category: {
      type: DataTypes.INTEGER,
    },
    phone_call_note: {
      type: DataTypes.INTEGER,
    },
    contact_person_bebas: {
      type: DataTypes.STRING(20),
    },
    paket_id: {
      type: DataTypes.INTEGER,
    },
    sjp: {
      type: DataTypes.INTEGER,
    },
    is_katastrofik: {
      type: DataTypes.BOOLEAN,
    },
    discharge_notes: {
      type: DataTypes.STRING,
    },
    reason_die: {
      type: DataTypes.TEXT,
    },
    dead_time: {
      type: DataTypes.DATE,
    },
    package_qty: {
      type: DataTypes.INTEGER,
    },
    is_package_fisio: {
      type: DataTypes.BOOLEAN,
    },
    keadaan_keluar: {
      type: DataTypes.STRING(1),
    },
    file_status_date: {
      type: DataTypes.DATE(0),
    },
    mobile_nr_bebas: {
      type: DataTypes.STRING(128),
    },
    ph_code_bebas: {
      type: DataTypes.STRING(8),
    },
    ph_nr_bebas: {
      type: DataTypes.STRING(128),
    },
    cara_keluar: {
      type: DataTypes.STRING(1),
    },
    reg_notes: {
      type: DataTypes.STRING,
    },
    id_perujuk_luar: {
      type: DataTypes.INTEGER,
    },
    keterangan: {
      type: DataTypes.STRING,
    },
    kartu_pasien: {
      type: DataTypes.BOOLEAN,
    },
    masker_anak: {
      type: DataTypes.BOOLEAN,
    },
    masker_dewasa: {
      type: DataTypes.BOOLEAN,
    },
    bebas_biaya_reg: {
      type: DataTypes.BOOLEAN,
    },
    kabupaten_bebas: {
      type: DataTypes.STRING(128),
    },
    js_kematian: {
      type: DataTypes.STRING(32),
    },
    status_bebas: {
      type: DataTypes.STRING(32),
    },
    birth_place_bebas: {
      type: DataTypes.STRING,
    },
    citizenship_bebas: {
      type: DataTypes.STRING(64),
    },
    kerjaan_bebas: {
      type: DataTypes.STRING(50),
    },
    tgl_janji: {
      type: DataTypes.DATE,
    },
    rpid: {
      type: DataTypes.INTEGER,
    },
    no_sep: {
      type: DataTypes.STRING(100),
    },
    tgl_sep: {
      type: DataTypes.DATE,
    },
    kode_provider: {
      type: DataTypes.STRING(100),
    },
    nama_provider: {
      type: DataTypes.STRING(100),
    },
    alamat_provider: {
      type: DataTypes.STRING,
    },
    status_resep: {
      type: DataTypes.BOOLEAN,
    },
    no_sjp: {
      type: DataTypes.STRING,
    },
    keterangan_rujuk: {
      type: DataTypes.TEXT,
    },
    terapis: {
      type: DataTypes.INTEGER,
    },
    ugd_type: {
      type: DataTypes.INTEGER,
    },
    dead_place: {
      type: DataTypes.STRING,
    },
    konfirmasi_perawat: {
      type: DataTypes.DATE,
    },
    perawat_konfirmasi_by: {
      type: DataTypes.INTEGER,
    },
    konfirmasi_apotek: {
      type: DataTypes.DATE,
    },
    apotek_konfirmasi_by: {
      type: DataTypes.INTEGER,
    },
    nurse_id: {
      type: DataTypes.INTEGER,
    },
    is_confirm_akunting: {
      type: DataTypes.BOOLEAN,
    },
    surat_rujukan: {
      type: DataTypes.BOOLEAN,
    },
    no_skk: {
      type: DataTypes.TEXT,
    },
    kecamatan_bebas: {
      type: DataTypes.STRING,
    },
    kelurahan_bebas: {
      type: DataTypes.STRING,
    },
    provinsi_bebas: {
      type: DataTypes.STRING,
    },
    addr_zip_bebas: {
      type: DataTypes.STRING,
    },
    nik_kps: {
      type: DataTypes.STRING,
    },
    keterangan_kps: {
      type: DataTypes.STRING,
    },
    reg_status_tb_dots: {
      type: DataTypes.STRING(32),
    },
    keadaan_keluar_tb_dots: {
      type: DataTypes.STRING(1),
    },
    js_kematian_tb_dots: {
      type: DataTypes.STRING(32),
    },
    treatment_notes_tb_dots: {
      type: DataTypes.TEXT,
    },
    tb_hiv: {
      type: DataTypes.BOOLEAN,
    },
    jenis_pengobatan: {
      type: DataTypes.STRING,
    },
    detail_non_oam: {
      type: DataTypes.STRING,
    },
    oam_by: {
      type: DataTypes.INTEGER,
    },
    oam_time: {
      type: DataTypes.DATE,
    },
    patient_status: {
      type: DataTypes.STRING(1),
    },
    status_log: {
      type: DataTypes.JSONB,
    },
    referrer_individu_perujuk: {
      type: DataTypes.STRING,
    },
    is_waiting_list: {
      type: DataTypes.BOOLEAN,
    },
    plid: {
      type: DataTypes.INTEGER,
    },
    pmid: {
      type: DataTypes.INTEGER,
    },
    referral_registration: {
      type: DataTypes.INTEGER,
    },
    catatan_tambahan: {
      type: DataTypes.TEXT,
    },
    entry_procedure: {
      type: DataTypes.INTEGER,
    },
    no_of_patient_died: {
      type: DataTypes.STRING(1),
    },
    is_roomingin: {
      type: DataTypes.BOOLEAN,
    },
    no_claim_covid: {
      type: DataTypes.STRING(25),
    },
    dari_perjanjian: {
      type: DataTypes.BOOLEAN,
    },
    catatan_pasien: {
      type: DataTypes.TEXT,
    },
    is_edit_doctor: {
      type: DataTypes.BOOLEAN,
    },
    keluhan_utama: {
      type: DataTypes.STRING,
    },
    bid: {
      type: DataTypes.INTEGER,
    },
  }, {
    tableName: 'regpatient',
    timestamps: false,
  })

  return Model
}