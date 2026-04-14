rollback;
begin;

-- S: DROP

DROP VIEW vw_table_billing;
DROP VIEW v_doctor_unbilled_braw_2;
DROP VIEW vbill_patient_row;
DROP VIEW v_rad_unbilled;
DROP VIEW v_lab_unbilled;
DROP VIEW v_doctor_unbilled_braw_3;
DROP VIEW v_doctor_unbilled_braw;
DROP VIEW v_doctor_unbilled;
DROP VIEW v_billing;
DROP VIEW rep_detail_op;
DROP VIEW rep_detail_ip;
DROP VIEW rep_cogs_rad;
DROP VIEW rep_cogs_lab;

-- E: DROP

-- TAMBAH
ALTER TABLE public.bill_patient_row
  ALTER COLUMN description TYPE VARCHAR(200) COLLATE pg_catalog."default";

-- S: CREATE

CREATE VIEW public.rep_cogs_lab (
    no_reg,
    p_register,
    p_visitno,
    mrno,
    bprid,
    regpid,
    input_date,
    description,
    cogs_lab,
    bill_id)
AS
SELECT q.no_reg,
    s.p_register,
    s.p_visitno,
    s.mrno,
    o.bprid,
    o.regpid,
    o.input_date,
    o.description,
    o.amount_other AS cogs_lab,
    t.lodid AS bill_id
FROM bill_patient_row o,
    log_lab_rad p,
    regpatient q,
    raw_regp s,
    laboratory_order_chem_detail t
WHERE o.bphid = 39 AND o.bill_id = p.llrid AND p.locid IS NOT NULL AND o.regpid = q.regpid AND q.regpid = s.regpid AND p.ltpid = t.lpid AND p.locid = t.locid;

ALTER VIEW public.rep_cogs_lab
  OWNER TO terakorp;

CREATE VIEW public.rep_cogs_rad (
    no_reg,
    p_register,
    p_visitno,
    mrno,
    bprid,
    regpid,
    input_date,
    description,
    cogs_rad,
    bill_id)
AS
SELECT q.no_reg,
    s.p_register,
    s.p_visitno,
    s.mrno,
    o.bprid,
    o.regpid,
    o.input_date,
    o.description,
    o.amount_other AS cogs_rad,
    t.roid AS bill_id
FROM bill_patient_row o,
    log_lab_rad p,
    regpatient q,
    raw_regp s,
    radiologi_order t
WHERE o.bphid = 39 AND o.bill_id = p.llrid AND p.romid IS NOT NULL AND o.regpid = q.regpid AND q.regpid = s.regpid AND t.romid = p.romid;

ALTER VIEW public.rep_cogs_rad
  OWNER TO terakorp;

CREATE OR REPLACE VIEW public.rep_detail_ip(
    bprid,
    no_reg,
    vno,
    mrn,
    patient,
    bill_date,
    bpid,
    bill_id,
    hdrname,
    bill_type,
    bill_no,
    description,
    qty,
    discount,
    total_amount,
    coacode,
    coaname,
    cost_dr,
    amount_other,
    doctor,
    name_formal,
    company)
AS
  SELECT a.bprid,
    c.no_reg,
    c.reg_type || c.a_counter::text AS vno,
    e.pid AS mrn,
    e.name_real AS patient,
    date (b.bill_date) AS bill_date,
    b.bpid,
    a.bill_id,
    m.hdrname,
    b.bill_type,
    b.bill_no,
    a.description,
    a.numcount AS qty,
    a.discount,
    COALESCE(a.amount,
      0::numeric) + COALESCE(a.potongan,
      0::numeric) AS total_amount,
    k.coacode,
    k.coaname,
    a.cost_dr,
    a.amount_other,
    d.nama AS doctor,
    f.name_formal,
    (
      SELECT g.ifirm_name
      FROM insurance_firm g
      WHERE g.ifirm_id = c.ifirm_id
) AS company
  FROM bill_patient_row a
    JOIN bill_patient b ON a.bpid = b.bpid
    JOIN regpatient c ON b.regpid = c.regpid
    JOIN person e ON c.pid = e.pid
    JOIN department f ON c.current_dept_nr = f.did
    LEFT JOIN list_dokter d ON get_doctor_id(a.bphid,
      a.bill_id,
      a.doctor_id) = d.pid
    LEFT JOIN gl_coa k ON a.coaid = k.coaid
    LEFT JOIN bill_patient_header m ON a.bphid = m.bphid
  WHERE c.is_inpatient = true;

CREATE VIEW public.rep_detail_op (
    bprid,
    no_reg,
    vno,
    mrn,
    patient,
    bill_date,
    bpid,
    bill_id,
    bill_type,
    bill_no,
    hdrname,
    description,
    qty,
    total_amount,
    coacode,
    coaname,
    cost_dr,
    amount_other,
    amount_tax,
    doctor,
    name_formal,
    company)
AS
SELECT a.bprid,
    c.no_reg,
    c.reg_type || c.v_counter::text AS vno,
    e.pid AS mrn,
    e.name_real AS patient,
    date(b.bill_date) AS bill_date,
    b.bpid,
    a.bill_id,
    b.bill_type,
    b.bill_no,
    s.hdrname,
    a.description,
    a.numcount AS qty,
    COALESCE(a.amount, 0::numeric) + COALESCE(a.potongan, 0::numeric) AS total_amount,
    k.coacode,
    k.coaname,
    a.cost_dr,
    a.amount_other,
    a.amount_tax,
    d.nama AS doctor,
    f.name_formal,
    (
    SELECT g.ifirm_name
    FROM insurance_firm g
    WHERE g.ifirm_id = c.ifirm_id
    ) AS company
FROM bill_patient_row a
     JOIN bill_patient b ON a.bpid = b.bpid
     JOIN regpatient c ON b.regpid = c.regpid
     JOIN person e ON c.pid = e.pid
     JOIN department f ON c.current_dept_nr = f.did
     LEFT JOIN list_dokter d ON get_doctor_id(a.bphid, a.bill_id, a.doctor_id) = d.pid
     LEFT JOIN gl_coa k ON a.coaid = k.coaid
     LEFT JOIN bill_patient_header s ON a.bphid = s.bphid
WHERE c.is_inpatient = false;

ALTER VIEW public.rep_detail_op
  OWNER TO terakorp;

CREATE VIEW public.v_billing (
    kodept,
    regpid,
    noreg,
    kddokter,
    nmdokter,
    kddokterkirim,
    nmdokterkirim,
    nmsmfdok,
    nmsmfdokkirim,
    tgltransaksi,
    nobukti,
    nmgroupheader,
    nmgroup,
    kdlayanheader,
    nmlayanheader,
    kdlayan,
    nmlayan,
    kdpaket,
    qty,
    satuan,
    rphbill,
    rph,
    rphtarifcod,
    rphtarifcos,
    rphjm,
    rphnilaidiskon,
    disco,
    kddisc,
    kdpnjmedis,
    nmpnjmedis,
    kdkelas,
    nmkelas,
    kdruang,
    nmruang,
    kdkelaschg,
    nmkelaschg,
    kdruangchg,
    nmruangchg,
    kdkelasgab,
    nmkelasgab,
    kdruanggab,
    nmruanggab,
    kdkelaschggab,
    nmkelaschggab,
    kdpoli,
    nmpoli,
    nmgrppoli,
    countertransaksi,
    jmlpsperdokter,
    qtyheader,
    postinglayan,
    kdasal,
    kdasalgab,
    regpidgab,
    noreggab,
    noregrj,
    noregrd,
    tglmasukgab,
    tglmasuk,
    tglkeluargab,
    tglkeluar,
    norm,
    nmpasien,
    kdseks,
    tgllahir,
    kddokterutamagab,
    kddokterutama,
    nmdokterutamagab,
    nmdokterutama,
    nmsmfdokutamagab,
    nmsmfdokutama,
    kdwil,
    nmwilayah,
    kdjnspengirim,
    nmjnspengirim,
    nopengirim,
    nmpengirim,
    plafon,
    kddoktergab,
    nmdoktergab,
    nmsmfdokgab,
    kdcasegroup,
    nmcasegroup,
    kddiagnosa,
    nmdiagnosa,
    kdjndiagnosa,
    nmjndiagnosa,
    kdpoliutama,
    nmpoliutama,
    nmgrppoliutama,
    kdprs,
    nmprs,
    mouprs,
    kdinstansi,
    nminstansi,
    mouinstansi,
    kdtipeinstansi,
    nmtipeinstansi,
    kdkat,
    kdsegmentdt,
    kdjeniskom,
    nmjeniskom,
    tglcasemix,
    kdinacbg,
    nminacbg,
    kdlistdiagnosabpjs,
    kdlisttindakanbpjs,
    kelaskartubpjs,
    nosepbpjs,
    nokartubpjs,
    totalplafoninacbg,
    tglawalpasien,
    jmlpsutama,
    kdinstansi2,
    nminstansi2,
    kdinstansi3,
    nminstansi3,
    noregibu,
    nmsmfdokutama2,
    nmsmfdokgab2,
    nmsmfdok2,
    nmcoedokter,
    cito)
AS
SELECT '40'::character varying AS kodept,
        CASE
            WHEN a.from_regpid IS NOT NULL THEN z.regpid::character varying
            ELSE b.regpid::character varying
        END AS regpid,
        CASE
            WHEN a.from_regpid IS NOT NULL THEN z.no_reg
            ELSE b.no_reg
        END AS noreg,
    COALESCE(e.pid, c.pid) AS kddokter,
    COALESCE(e.name_real, c.name_real) AS nmdokter,
        CASE
            WHEN a.bphid = ANY (ARRAY[4, 5]) THEN
            CASE
                WHEN a.from_regpid IS NOT NULL THEN r.kode_dr_perujuk::character varying
                ELSE c.pid::character varying
            END
            ELSE c.pid::character varying
        END AS kddokterkirim,
        CASE
            WHEN a.bphid = ANY (ARRAY[4, 5]) THEN
            CASE
                WHEN a.from_regpid IS NOT NULL THEN r.dr_perujuk
                ELSE c.name_real
            END
            ELSE c.name_real
        END AS nmdokterkirim,
    COALESCE(f.description, d.description) AS nmsmfdok,
        CASE
            WHEN a.bphid = ANY (ARRAY[4, 5]) THEN
            CASE
                WHEN a.from_regpid IS NOT NULL THEN r.spesialis_perujuk
                ELSE d.description
            END
            ELSE d.description
        END AS nmsmfdokkirim,
    a.input_date AS tgltransaksi,
    r.nobukti,
        CASE
            WHEN r.mygroup IS NULL THEN g.hdrname
            ELSE r.mygroup
        END AS nmgroupheader,
        CASE
            WHEN r.mygroup IS NULL THEN g.hdrname
            ELSE r.mygroup
        END AS nmgroup,
    r.kdlayanhead AS kdlayanheader,
    r.desc_head AS nmlayanheader,
    r.kdlayan,
    replace(
        CASE
            WHEN a.bphid = 8 THEN 'Visite'::character varying
            WHEN a.bphid = ANY (ARRAY[10, 11]) THEN split_part(r.description::text, ' ('::text, 1)::character varying
            ELSE split_part(r.description::text, ' [ '::text, 1)::character varying
        END::text, '[CITO]'::text, ''::text)::character varying AS nmlayan,
        CASE
            WHEN a.ppid > 0 THEN r.kdlayanhead
            ELSE ''::character varying
        END AS kdpaket,
    a.numcount AS qty,
    COALESCE(r.satuan, ''::character varying) AS satuan,
        CASE
            WHEN a.ppid > 0 THEN 0::numeric
            ELSE a.amount + a.potongan
        END AS rphbill,
        CASE
            WHEN a.ppid > 0 THEN a.cost_dr + a.sales_rs
            ELSE
            CASE
                WHEN a.bphid = ANY (ARRAY[31, 32]) THEN 0::numeric
                ELSE a.amount + a.potongan
            END
        END AS rph,
    0 AS rphtarifcod,
    r.mywac AS rphtarifcos,
    a.cost_dr + a.cost_jp + a.cost_other AS rphjm,
    a.discount AS rphnilaidiskon,
        CASE
            WHEN (a.amount + a.potongan + a.discount) = 0::numeric THEN 0::numeric
            ELSE a.discount / (a.amount + a.potongan + a.discount) * 100::numeric
        END AS disco,
    a.bill_type AS kddisc,
        CASE
            WHEN (h.dept_type::text = '1'::text OR h.dept_type::text = '0'::text) AND h.is_dept_list::text = '3'::text THEN h.dept_code
            ELSE ''::character varying
        END AS kdpnjmedis,
        CASE
            WHEN (h.dept_type::text = '1'::text OR h.dept_type::text = '0'::text) AND h.is_dept_list::text = '3'::text THEN h.name_formal
            ELSE ''::character varying
        END AS nmpnjmedis,
        CASE
            WHEN b.is_inpatient = true THEN q.kdkelas::character varying
            WHEN b.is_inpatient = false AND h.did = 18 THEN 'RD'::character varying
            ELSE 'RJ'::character varying
        END AS kdkelas,
        CASE
            WHEN b.is_inpatient = true THEN q.nmkelas
            WHEN b.is_inpatient = false AND h.did = 18 THEN 'RAWAT DARURAT'::character varying
            ELSE 'RAWAT JALAN'::character varying
        END AS nmkelas,
        CASE
            WHEN b.is_inpatient = true THEN i.hrid::character varying
            WHEN b.is_inpatient = false AND h.did = 18 THEN 'RD'::character varying
            ELSE 'RJ'::character varying
        END AS kdruang,
        CASE
            WHEN b.is_inpatient = true THEN i.room_prefix
            WHEN b.is_inpatient = false AND h.did = 18 THEN 'RAWAT DARURAT'::character varying
            ELSE 'RAWAT JALAN'::character varying
        END AS nmruang,
        CASE
            WHEN q.kdcharge::character varying IS NULL THEN
            CASE
                WHEN b.is_inpatient = true THEN i.hcid::character varying
                WHEN b.is_inpatient = false AND h.did = 18 THEN 'RD'::character varying
                ELSE 'RJ'::character varying
            END
            ELSE q.kdcharge::character varying
        END AS kdkelaschg,
        CASE
            WHEN q.kdcharge::character varying IS NULL THEN
            CASE
                WHEN b.is_inpatient = true THEN i.class_name
                WHEN b.is_inpatient = false AND h.did = 18 THEN 'RAWAT DARURAT'::character varying
                ELSE 'RAWAT JALAN'::character varying
            END
            ELSE q.nmcharge
        END AS nmkelaschg,
        CASE
            WHEN q.kdruangcharge::character varying IS NULL THEN
            CASE
                WHEN b.is_inpatient = true THEN i.hrid::character varying
                WHEN b.is_inpatient = false AND h.did = 18 THEN 'RD'::character varying
                ELSE 'RJ'::character varying
            END
            ELSE q.kdruangcharge::character varying
        END AS kdruangchg,
        CASE
            WHEN q.nmruangcharge IS NULL THEN
            CASE
                WHEN b.is_inpatient = true THEN i.room_prefix
                WHEN b.is_inpatient = false AND h.did = 18 THEN 'RAWAT DARURAT'::character varying
                ELSE 'RAWAT JALAN'::character varying
            END
            ELSE q.nmruangcharge
        END AS nmruangchg,
        CASE
            WHEN b.is_inpatient = true THEN i.hcid::character varying
            WHEN b.is_inpatient = false AND h.did = 18 THEN 'RD'::character varying
            ELSE 'RJ'::character varying
        END AS kdkelasgab,
        CASE
            WHEN b.is_inpatient = true THEN i.class_name
            WHEN b.is_inpatient = false AND h.did = 18 THEN 'RAWAT DARURAT'::character varying
            ELSE 'RAWAT JALAN'::character varying
        END AS nmkelasgab,
        CASE
            WHEN b.is_inpatient = true THEN i.hrid::character varying
            ELSE ''::character varying
        END AS kdruanggab,
        CASE
            WHEN b.is_inpatient = true THEN i.room_prefix
            ELSE ''::character varying
        END AS nmruanggab,
        CASE
            WHEN b.is_inpatient = true THEN b.req_hcid::character varying
            ELSE ''::character varying
        END AS kdkelaschggab,
        CASE
            WHEN b.is_inpatient = true THEN
            CASE
                WHEN b.req_hcid > 0 THEN (
    SELECT req.class_name
    FROM hotel_class req
    WHERE req.hcid = b.req_hcid
    )
                ELSE ''::character varying
            END
            ELSE ''::character varying
        END AS nmkelaschggab,
        CASE
            WHEN b.is_inpatient = false THEN h.did::character varying
            ELSE ''::character varying
        END AS kdpoli,
        CASE
            WHEN b.is_inpatient = false THEN h.name_formal
            ELSE ''::character varying
        END AS nmpoli,
        CASE
            WHEN b.is_inpatient = false THEN h.name_formal
            ELSE ''::character varying
        END AS nmgrppoli,
    a.bprid::character varying AS countertransaksi,
    0 AS jmlpsperdokter,
        CASE
            WHEN a.bphid = ANY (ARRAY[31, 32]) THEN 1
            ELSE 0
        END AS qtyheader,
    '1'::character varying AS postinglayan,
        CASE
            WHEN a.from_regpid IS NOT NULL THEN
            CASE
                WHEN z.is_inpatient = true THEN 'RI'::character varying
                WHEN z.is_inpatient = false AND z.current_dept_nr = 18 THEN 'RD'::character varying
                WHEN z.is_inpatient = false AND z.current_dept_nr = 27 THEN 'MCU'::character varying
                WHEN z.is_inpatient = false AND z.current_dept_nr = 57 THEN 'RB'::character varying
                WHEN z.is_inpatient = false AND ((z.current_dept_nr = ANY (ARRAY[15, 16, 23, 81])) OR ab.dept_type::text = '1'::text AND
                    ab.is_dept_list::text = '3'::text) THEN 'LSG'::character varying
                ELSE 'RJ'::character varying
            END
            ELSE
            CASE
                WHEN b.is_inpatient = true THEN 'RI'::character varying
                WHEN b.is_inpatient = false AND b.current_dept_nr = 18 THEN 'RD'::character varying
                WHEN b.is_inpatient = false AND b.current_dept_nr = 27 THEN 'MCU'::character varying
                WHEN b.is_inpatient = false AND b.current_dept_nr = 57 THEN 'RB'::character varying
                WHEN b.is_inpatient = false AND ((b.current_dept_nr = ANY (ARRAY[15, 16, 23, 81])) OR ab.dept_type::text = '1'::text AND
                    ab.is_dept_list::text = '3'::text) THEN 'LSG'::character varying
                ELSE 'RJ'::character varying
            END
        END AS kdasal,
        CASE
            WHEN b.is_inpatient = true THEN 'RI'::character varying
            WHEN b.is_inpatient = false AND b.current_dept_nr = 18 THEN 'RD'::character varying
            WHEN b.is_inpatient = false AND b.current_dept_nr = 27 THEN 'MCU'::character varying
            WHEN b.is_inpatient = false AND b.current_dept_nr = 57 THEN 'RB'::character varying
            WHEN b.is_inpatient = false AND ((b.current_dept_nr = ANY (ARRAY[15, 16, 23, 81])) OR ab.dept_type::text = '1'::text AND
                ab.is_dept_list::text = '3'::text) THEN 'LSG'::character varying
            ELSE 'RJ'::character varying
        END AS kdasalgab,
    b.regpid::character varying AS regpidgab,
    b.no_reg AS noreggab,
        CASE
            WHEN b.referral_registration IS NOT NULL AND upper(b.reg_procedure::text) = 'UNIT RAWAT JALAN'::text THEN z2.no_reg
            ELSE ''::character varying
        END AS noregrj,
        CASE
            WHEN b.referral_registration IS NOT NULL AND upper(b.reg_procedure::text) = 'UNIT DARURAT'::text THEN z2.no_reg
            ELSE ''::character varying
        END AS noregrd,
    b.reg_date AS tglmasukgab,
        CASE
            WHEN a.from_regpid IS NOT NULL THEN z.reg_date
            ELSE b.reg_date
        END AS tglmasuk,
    b.discharge_date AS tglkeluargab,
        CASE
            WHEN a.from_regpid IS NOT NULL THEN z.discharge_date
            ELSE b.discharge_date
        END AS tglkeluar,
    format_rm(b.pid)::character varying AS norm,
        CASE
            WHEN k.pid = 0 THEN b.nama_bebas
            ELSE k.name_real
        END AS nmpasien,
        CASE
            WHEN k.pid = 0 THEN
            CASE
                WHEN b.sex_bebas::bpchar = 'f'::bpchar THEN 'P'::character varying
                ELSE 'L'::character varying
            END
            ELSE
            CASE
                WHEN k.sex = 'f'::bpchar THEN 'P'::character varying
                ELSE 'L'::character varying
            END
        END AS kdseks,
        CASE
            WHEN k.pid = 0 THEN b.lahir_bebas
            ELSE k.date_birth
        END AS tgllahir,
    c.pid::character varying AS kddokterutamagab,
        CASE
            WHEN a.from_regpid IS NOT NULL THEN z.doctor_id::character varying
            ELSE c.pid::character varying
        END AS kddokterutama,
    c.name_real AS nmdokterutamagab,
        CASE
            WHEN a.from_regpid IS NOT NULL THEN c2.name_real
            ELSE c.name_real
        END AS nmdokterutama,
    d.description AS nmsmfdokutamagab,
        CASE
            WHEN a.from_regpid IS NOT NULL THEN d2.description
            ELSE d.description
        END AS nmsmfdokutama,
        CASE
            WHEN k.pid = 0 THEN ((
    SELECT wil.kel_id
    FROM kelurahan wil
                 JOIN kecamatan kec ON kec.kec_id = wil.kec_id AND upper(kec.kecamatan::text) = upper(b.kecamatan_bebas::text)
                 JOIN kabupaten kab ON kab.kab_id = kab.kab_id AND upper(kab.kabupaten::text) = upper(b.kabupaten_bebas::text)
    WHERE upper(wil.kelurahan::text) = upper(b.kelurahan_bebas::text)
    GROUP BY wil.kel_id
    LIMIT 1
    ))::character varying
            ELSE ((
    SELECT wil.kel_id
    FROM kelurahan wil
                 JOIN kecamatan kec ON kec.kec_id = wil.kec_id AND upper(kec.kecamatan::text) = upper(k.kecamatan::text)
                 JOIN kabupaten kab ON kab.kab_id = kab.kab_id AND upper(kab.kabupaten::text) = upper(k.kabupaten::text)
    WHERE upper(wil.kelurahan::text) = upper(k.kelurahan::text)
    GROUP BY wil.kel_id
    LIMIT 1
    ))::character varying
        END AS kdwil,
        CASE
            WHEN k.pid = 0 THEN b.kelurahan_bebas
            ELSE k.kelurahan
        END AS nmwilayah,
        CASE
            WHEN b.referrer_dr::text = 'Dalam R.S.'::text THEN '1'::character varying
            WHEN b.referrer_dr::text = 'Dari Luar'::text THEN '2'::character varying
            WHEN b.referrer_dr::text = 'Keinginan Sendiri'::text OR b.referrer_dr::text = 'Inisiatif Sendiri'::text THEN '3'::character varying
            ELSE '4'::character varying
        END AS kdjnspengirim,
    b.referrer_dr AS nmjnspengirim,
        CASE
            WHEN b.referrer_dr::text = 'Dari Luar'::text THEN b.id_perujuk_luar::character varying
            ELSE ''::character varying
        END AS nopengirim,
        CASE
            WHEN b.referrer_dr::text = 'Dari Luar'::text THEN b.referrer_name
            ELSE ''::character varying
        END AS nmpengirim,
    n.plafon::numeric(18,2) AS plafon,
    c.pid::character varying AS kddoktergab,
    c.name_real AS nmdoktergab,
    d.description AS nmsmfdokgab,
    ''::character varying AS kdcasegroup,
    ''::character varying AS nmcasegroup,
    (
    SELECT y.kode
    FROM patient_icd x_1,
            icd10 y
    WHERE y.icdid = x_1.icdid AND x_1.regpid = b.regpid
    ORDER BY x_1.icdid DESC
    LIMIT 1
    ) AS kddiagnosa,
    (
    SELECT y.nama
    FROM patient_icd x_1,
            icd10 y
    WHERE y.icdid = x_1.icdid AND x_1.regpid = b.regpid
    ORDER BY x_1.icdid DESC
    LIMIT 1
    ) AS nmdiagnosa,
    ''::character varying AS kdjndiagnosa,
        CASE
            WHEN ((
    SELECT x_1.is_utama
    FROM patient_icd x_1,
                icd10 y
    WHERE y.icdid = x_1.icdid AND x_1.regpid = b.regpid
    ORDER BY x_1.icdid DESC
    LIMIT 1
    )) = true THEN 'UTAMA'::character varying
            ELSE ''::character varying
        END AS nmjndiagnosa,
        CASE
            WHEN b.is_inpatient = false THEN h.did::character varying
            ELSE ''::character varying
        END AS kdpoliutama,
        CASE
            WHEN b.is_inpatient = false THEN h.name_formal
            ELSE ''::character varying
        END AS nmpoliutama,
        CASE
            WHEN b.is_inpatient = false THEN h.name_formal
            ELSE ''::character varying
        END AS nmgrppoliutama,
    s.ifirm_id::character varying AS kdprs,
    s.ifirm_name AS nmprs,
        CASE
            WHEN s.is_mou = true THEN 'MOU'::character varying
            ELSE 'NON MOU'::character varying
        END AS mouprs,
    n.ifirm_id::character varying AS kdinstansi,
    n.ifirm_name AS nminstansi,
        CASE
            WHEN n.is_mou = true THEN 'MOU'::character varying
            ELSE 'NON MOU'::character varying
        END AS mouinstansi,
    x.ftid::character varying AS kdtipeinstansi,
    x.type_name AS nmtipeinstansi,
    ''::character varying AS kdkat,
        CASE
            WHEN b.ifirm_id IS NULL THEN 'C1'::character varying
            WHEN b.ifirm_id IS NOT NULL AND n.ifirm_name::text ~~ '%BPJS%'::text THEN 'B4'::character varying
            WHEN b.ifirm_id IS NOT NULL AND n.ifirm_name::text ~~ '%INHEALTH%'::text THEN 'B2'::character varying
            WHEN x.type_name::text = 'Rekanan Perusahaan'::text AND COALESCE(n.is_mou, false) = true THEN 'A3'::character varying
            WHEN x.type_name::text = 'Rekanan Perusahaan'::text AND COALESCE(n.is_mou, false) = false THEN 'A4'::character varying
            WHEN x.type_name::text = 'Rekanan Asuransi'::text AND COALESCE(b.firm_member, 0) <> 0 THEN 'A1'::character varying
            WHEN x.type_name::text = 'Rekanan Asuransi'::text AND COALESCE(b.firm_member, 0) = 0 THEN 'B1'::character varying
            ELSE 'A4'::character varying
        END AS kdsegmentdt,
    t.komunitas AS kdjeniskom,
    t.komunitas AS nmjeniskom,
    u.tgl_grouping AS tglcasemix,
    u.cbg_code AS kdinacbg,
    u.description AS nminacbg,
    replace(u.icd10::text, '#'::character varying::text, ';'::character varying::text) AS kdlistdiagnosabpjs,
    replace(u.icd9::text, '#'::character varying::text, ';'::character varying::text) AS kdlisttindakanbpjs,
    v.nama_kelas_jaminan AS kelaskartubpjs,
    v.sep AS nosepbpjs,
    v.no_kartu AS nokartubpjs,
    u.tarif_cbg AS totalplafoninacbg,
    k.create_time AS tglawalpasien,
    0 AS jmlpsutama,
    w.cobcode_1 AS kdinstansi2,
    w.cob_1 AS nminstansi2,
    w.cobcode_2 AS kdinstansi3,
    w.cob_2 AS nminstansi3,
    ad.no_reg AS noregibu,
        CASE
            WHEN a.from_regpid IS NOT NULL THEN d2.nmsmf2
            ELSE d.nmsmf2
        END AS nmsmfdokutama2,
    d.nmsmf2 AS nmsmfdokgab2,
    COALESCE(f.nmsmf2, d.nmsmf2) AS nmsmfdok2,
    COALESCE(d.nmcoe, 'Non COE'::character varying) AS nmcoedokter,
        CASE
            WHEN strpos(
            CASE
                WHEN a.bphid = 8 THEN 'Visite'::character varying
                WHEN a.bphid = ANY (ARRAY[10, 11]) THEN split_part(r.description::text, ' ('::text, 1)::character varying
                ELSE split_part(r.description::text, ' [ '::text, 1)::character varying
            END::text, '[CITO]'::text) > 0 THEN 1
            ELSE 0
        END AS cito
FROM bill_patient_row a
     LEFT JOIN regpatient b ON b.regpid = a.regpid
     LEFT JOIN person c ON c.pid = b.doctor_id
     LEFT JOIN tenaga_medis d ON d.tmid = c.tmid
     LEFT JOIN person e ON e.pid = a.doctor_id
     LEFT JOIN tenaga_medis f ON f.tmid = e.tmid
     JOIN bill_patient_header g ON g.bphid = a.bphid
     JOIN department h ON h.did = b.current_dept_nr
     LEFT JOIN vhotel_allbed i ON i.hbid = b.current_bed_nr
     LEFT JOIN regpatient j ON j.regpid = b.referral_registration
     JOIN person k ON k.pid = b.pid
     LEFT JOIN insurance_firm n ON n.ifirm_id = b.ifirm_id
     LEFT JOIN firm_type x ON x.ftid = n.ftid
     LEFT JOIN insurance_firm_segmen o ON o.ifirms_id = n.ifirms_id
     LEFT JOIN promo_member p ON p.pmid = b.pmid
     LEFT JOIN LATERAL fn_class_tarif_by_regpid_day(a.bprid, a.regpid, to_char(a.input_date, 'YYYY-MM-DD'::text)::character varying) q(bprid, regpid,
         input_date, kdcharge, nmcharge, kdruangcharge, nmruangcharge, bednumbercharge, kdkelas, nmkelas, kdruang, nmruang, bednumber) ON q.bprid = a.bprid
     LEFT JOIN LATERAL it_fn_module_by_bill_id(a.regpid, a.ppid, a.bprid, a.bphid, a.bill_id, a.description) r(bprid, bphid, nobukti, desc_head,
         description, satuan, mygroup, rphbill, kode_dr_perujuk, dr_perujuk, spesialis_perujuk, kdlayan, kdlayanhead, id_spesialis_perujuk, mywac) ON r.bprid = a.bprid
     LEFT JOIN insurance_firm s ON s.ifirm_id = b.firm_member
     LEFT JOIN komunitas t ON t.komid = p.pmkomid
     LEFT JOIN history_cbg u ON u.regpid = b.regpid
     LEFT JOIN verifikasi_bpjs v ON v.regpid = b.regpid
     LEFT JOIN LATERAL fn_crosstab_cob(b.regpid::bigint) w(regpid, cobcode_1, cob_1, cobcode_2, cob_2, cobcode_3, cob_3) ON w.regpid = b.regpid
     LEFT JOIN regpatient z ON z.regpid = a.from_regpid
     LEFT JOIN department ab ON ab.did = z.current_dept_nr
     LEFT JOIN mom_child ac ON ac.child_regpid = b.regpid
     LEFT JOIN regpatient ad ON ad.regpid = ac.regpid
     LEFT JOIN regpatient z2 ON z2.regpid = b.referral_registration
     LEFT JOIN person c2 ON c2.pid = z.doctor_id
     LEFT JOIN tenaga_medis d2 ON d2.tmid = c2.tmid
     LEFT JOIN it_vw_mast_detmcu dmcu ON r.kdlayanhead::text = dmcu.mpid::character varying::text AND r.kdlayan::text = dmcu.kode::character varying::text;

ALTER VIEW public.v_billing
  OWNER TO terakorp;

CREATE VIEW public.v_doctor_unbilled (
    bprid,
    regpid,
    bpid,
    bphid,
    bill_id,
    coaid,
    numcount,
    discount,
    title,
    description,
    doctor_id,
    is_billed,
    modify_id,
    modify_time,
    create_id,
    create_time,
    input_date,
    ifirm_id,
    bill_type,
    potongan,
    real_doctor_id,
    amount,
    reg_date,
    discharge_date)
AS
SELECT a.bprid,
    a.regpid,
    a.bpid,
    a.bphid,
    a.bill_id,
    a.coaid,
    a.numcount,
    a.discount,
    a.title,
    a.description,
    a.doctor_id,
    a.is_billed,
    a.modify_id,
    a.modify_time,
    a.create_id,
    a.create_time,
    a.input_date,
    a.ifirm_id,
    a.bill_type,
    a.potongan,
        CASE
            WHEN a.bphid = 5 THEN (
    SELECT d.tester_id
    FROM radiologi_order c,
                radiologi_order_mst d
    WHERE c.romid = d.romid AND c.roid = a.bill_id AND c.diagnosa IS NOT NULL
    )
            ELSE
            CASE
                WHEN a.doctor_id IS NULL THEN a.bill_id
                ELSE a.doctor_id
            END
        END AS real_doctor_id,
    get_doctor_share2(a.bphid, a.bill_id, a.amount + a.discount, a.title, a.bill_type, a.doctor_id, a.potongan, k.is_malam) AS amount,
    k.reg_date,
    k.discharge_date
FROM bill_patient_row a,
    regpatient k
WHERE a.regpid = k.regpid AND (a.bphid = 3 OR a.bphid = 6 OR a.bphid = 8 OR a.bphid = 10 OR a.bphid = 11 OR a.title::text = 'doctor'::character
    varying::text OR a.bphid = 14 AND a.doctor_id IS NOT NULL AND a.title::text = 'jasa'::character varying::text OR a.bphid = 15 AND a.doctor_id IS NOT NULL OR a.bphid >= 17 AND a.bphid <= 23 AND a.doctor_id IS NOT NULL OR a.bphid = 5 OR a.bphid >= 27 AND a.doctor_id IS NOT NULL);

ALTER VIEW public.v_doctor_unbilled
  OWNER TO terakorp;

CREATE OR REPLACE VIEW public.v_doctor_unbilled_braw(
    bprid,
    regpid,
    bpid,
    bphid,
    bill_id,
    coaid,
    numcount,
    discount,
    title,
    description,
    doctor_id,
    is_billed,
    modify_id,
    modify_time,
    create_id,
    create_time,
    input_date,
    ifirm_id,
    bill_type,
    potongan,
    real_doctor_id,
    amount,
    reg_date,
    discharge_date,
    title_bill)
AS
  SELECT a.bprid,
    a.regpid,
    a.bpid,
    a.bphid,
    a.bill_id,
    a.coaid,
    a.numcount,
    a.discount,
    a.title,
    a.description,
    a.doctor_id,
    a.is_billed,
    a.modify_id,
    a.modify_time,
    a.create_id,
    a.create_time,
    a.input_date,
    a.ifirm_id,
    a.bill_type,
    a.potongan,
    CASE
      WHEN a.bphid = 5 THEN (
                              SELECT d.tester_id
                              FROM radiologi_order c,
                                radiologi_order_mst d
                              WHERE c.romid = d.romid AND
                                c.roid = a.bill_id AND
                                c.diagnosa IS NOT NULL
)
      ELSE CASE
             WHEN a.doctor_id IS NULL THEN a.bill_id
             ELSE a.doctor_id
           END
    END AS real_doctor_id,
    a.cost_dr AS amount,
    k.reg_date,
    k.discharge_date,
    a.title AS title_bill
  FROM bill_patient_row a,
    regpatient k
  WHERE a.regpid = k.regpid AND
    (a.bphid = 2 OR
      a.bphid = 3 OR
      a.bphid = 6 OR
      a.bphid = 8 OR
      a.bphid = 10 OR
      a.bphid = 11 OR
      a.title::text = 'doctor'::character varying::text OR
      a.bphid = 14 AND
      a.doctor_id IS NOT NULL AND
      a.title::text = 'jasa'::character varying::text OR
      a.bphid = 15 AND
      a.doctor_id IS NOT NULL OR
      a.bphid >= 17 AND
      a.bphid <= 23 AND
      a.doctor_id IS NOT NULL OR
      a.bphid = 5) OR
    a.bphid >= 27 AND
    a.doctor_id IS NOT NULL AND
    a.bphid <> 40;

CREATE VIEW public.v_doctor_unbilled_braw_3 (
    bprid,
    regpid,
    bpid,
    bphid,
    bill_id,
    coaid,
    numcount,
    discount,
    title,
    description,
    doctor_id,
    is_billed,
    modify_id,
    modify_time,
    create_id,
    create_time,
    input_date,
    ifirm_id,
    bill_type,
    potongan,
    real_doctor_id,
    amount,
    reg_date,
    discharge_date,
    title_bill)
AS
SELECT a.bprid,
        CASE
            WHEN a.from_regpid IS NOT NULL THEN a.from_regpid
            ELSE a.regpid
        END AS regpid,
    a.bpid,
    a.bphid,
    a.bill_id,
    a.coaid,
    a.numcount,
    a.discount,
    a.title,
    a.description,
    a.doctor_id,
    a.is_billed,
    a.modify_id,
    a.modify_time,
    a.create_id,
    a.create_time,
    a.input_date,
    a.ifirm_id,
    a.bill_type,
    a.potongan,
        CASE
            WHEN a.bphid = 5 THEN (
    SELECT d.tester_id
    FROM radiologi_order c,
                radiologi_order_mst d
    WHERE c.romid = d.romid AND c.roid = a.bill_id
    )
            WHEN a.bphid = 4 THEN (
    SELECT f.tester_id
    FROM laboratory_order_chem f,
                laboratory_order_chem_detail g
    WHERE f.locid = g.locid AND g.lodid = a.bill_id
    )
            WHEN a.doctor_id IS NULL THEN a.bill_id
            ELSE a.doctor_id
        END AS real_doctor_id,
    a.cost_dr AS amount,
    k.reg_date,
    k.discharge_date,
    a.title AS title_bill
FROM bill_patient_row a,
    regpatient k
WHERE (a.regpid = k.regpid OR a.from_regpid = k.regpid) AND (a.bphid = 1 OR a.bphid = 2 OR a.bphid = 3 OR a.bphid = 4 OR a.bphid = 6 OR a.bphid = 8
    OR a.bphid = 10 OR a.bphid = 11 OR a.bphid = 5 OR a.title::text = 'doctor'::character varying::text OR a.bphid = 14 AND a.doctor_id IS NOT NULL AND a.title::text = 'jasa'::character varying::text OR a.bphid = 15 AND a.doctor_id IS NOT NULL OR a.bphid >= 17 AND a.bphid <= 23 AND a.doctor_id IS NOT NULL OR a.bphid >= 27 AND a.doctor_id IS NOT NULL AND a.bphid <> 40);

ALTER VIEW public.v_doctor_unbilled_braw_3
  OWNER TO terakorp;

CREATE VIEW public.v_lab_unbilled (
    bprid,
    regpid,
    bpid,
    bphid,
    bill_id,
    coaid,
    numcount,
    discount,
    title,
    description,
    doctor_id,
    is_billed,
    modify_id,
    modify_time,
    create_id,
    create_time,
    input_date,
    amount,
    total_amount,
    reg_date,
    discharge_date)
AS
SELECT a.bprid,
    a.regpid,
    a.bpid,
    a.bphid,
    a.bill_id,
    a.coaid,
    a.numcount,
    a.discount,
    a.title,
    a.description,
    a.doctor_id,
    a.is_billed,
    a.modify_id,
    a.modify_time,
    a.create_id,
    a.create_time,
    a.input_date,
    get_doctor_share2(a.bphid, a.bill_id, a.amount + a.discount, a.title, a.bill_type, a.doctor_id, a.potongan, k.is_malam) AS amount,
    a.amount + a.potongan AS total_amount,
    k.reg_date,
    k.discharge_date
FROM bill_patient_row a,
    regpatient k
WHERE a.regpid = k.regpid AND a.bphid = 4;

ALTER VIEW public.v_lab_unbilled
  OWNER TO terakorp;

CREATE VIEW public.v_rad_unbilled (
    bprid,
    regpid,
    bpid,
    bphid,
    bill_id,
    coaid,
    numcount,
    discount,
    title,
    description,
    doctor_id,
    is_billed,
    modify_id,
    modify_time,
    create_id,
    create_time,
    input_date,
    amount,
    total_amount,
    reg_date,
    discharge_date)
AS
SELECT a.bprid,
    a.regpid,
    a.bpid,
    a.bphid,
    a.bill_id,
    a.coaid,
    a.numcount,
    a.discount,
    a.title,
    a.description,
    a.doctor_id,
    a.is_billed,
    a.modify_id,
    a.modify_time,
    a.create_id,
    a.create_time,
    a.input_date,
    get_doctor_share2(a.bphid, a.bill_id, a.amount + a.discount, a.title, a.bill_type, a.doctor_id, a.potongan, k.is_inpatient) AS amount,
    a.amount + a.potongan AS total_amount,
    k.reg_date,
    k.discharge_date
FROM bill_patient_row a,
    regpatient k
WHERE a.regpid = k.regpid AND (a.bphid = 5 OR (a.gmtid IN (
    SELECT DISTINCT radiologi_setup.gmtid
    FROM radiologi_setup
    ORDER BY radiologi_setup.gmtid
    )));

ALTER VIEW public.v_rad_unbilled
  OWNER TO terakorp;

CREATE VIEW public.vbill_patient_row (
    bprid,
    regpid,
    bpid,
    bphid,
    bill_id,
    coaid,
    amount,
    numcount,
    discount,
    title,
    description,
    doctor_id,
    is_billed,
    modify_id,
    modify_time,
    create_id,
    create_time,
    input_date,
    gmtid,
    real_amount,
    jkid,
    is_paid,
    bill_type,
    potongan,
    bphid_type,
    is_acc_done,
    pasid,
    parent_bprid,
    old_regpid,
    cost_dr,
    cost_jp,
    cost_other,
    sales_rs,
    fgid,
    paket_id,
    is_paket,
    cost_dr_orig,
    cost_jp_orig,
    cost_other_orig,
    sales_rs_orig,
    skip_trigger,
    coaid_cost,
    coaid_charges,
    amount_other,
    amount_tax,
    note,
    current_dept_nr,
    is_discharged,
    ifirm_id)
AS
SELECT a.bprid,
    a.regpid,
        CASE
            WHEN b.current_dept_nr = 27 AND a.bphid <> 32 AND COALESCE(a.is_paket, false) = false THEN (
    SELECT x.bpid
    FROM bill_patient_row x
    WHERE x.regpid = a.regpid AND x.bphid = 32
    )
            ELSE a.bpid
        END AS bpid,
    a.bphid,
    a.bill_id,
    a.coaid,
    a.amount,
    a.numcount,
    a.discount,
    a.title,
    a.description,
    a.doctor_id,
    a.is_billed,
    a.modify_id,
    a.modify_time,
    a.create_id,
    a.create_time,
    a.input_date,
    a.gmtid,
    a.real_amount,
    a.jkid,
    a.is_paid,
    a.bill_type,
    a.potongan,
    a.bphid_type,
    a.is_acc_done,
    a.pasid,
    a.parent_bprid,
    a.old_regpid,
    a.cost_dr,
    a.cost_jp,
    a.cost_other,
    a.sales_rs,
    a.fgid,
    a.paket_id,
    a.is_paket,
    a.cost_dr_orig,
    a.cost_jp_orig,
    a.cost_other_orig,
    a.sales_rs_orig,
    a.skip_trigger,
    a.coaid_cost,
    a.coaid_charges,
    a.amount_other,
    a.amount_tax,
    a.note,
    b.current_dept_nr,
    b.is_discharged,
    b.ifirm_id
FROM bill_patient_row a,
    regpatient b
WHERE a.regpid = b.regpid AND a.bphid <> 32
ORDER BY a.regpid, a.bpid, a.bphid;

ALTER VIEW public.vbill_patient_row
  OWNER TO terakorp;

CREATE VIEW public.v_doctor_unbilled_braw_2 (
    bprid,
    regpid,
    from_regpid,
    bpid,
    bphid,
    bill_id,
    coaid,
    numcount,
    discount,
    title,
    description,
    doctor_id,
    is_billed,
    modify_id,
    modify_time,
    create_id,
    create_time,
    input_date,
    ifirm_id,
    bill_type,
    potongan,
    real_doctor_id,
    amount,
    amount_orig,
    sales_rs,
    reg_date,
    discharge_date,
    title_bill,
    amount_bill,
    selisih_dr,
    selisih_dr_plus)
AS
SELECT a.bprid,
    a.regpid,
    a.from_regpid,
    a.bpid,
    a.bphid,
    a.bill_id,
    a.coaid,
    a.numcount,
    a.discount,
    a.title,
    a.description,
    a.doctor_id,
    a.is_billed,
    a.modify_id,
    a.modify_time,
    a.create_id,
    a.create_time,
    a.input_date,
    a.ifirm_id,
    a.bill_type,
    a.potongan,
        CASE
            WHEN a.bphid = 5 THEN (
    SELECT
                    CASE
                        WHEN a.title::text = 'operator'::text THEN c.doc_op
                        ELSE d.tester_id
                    END AS tester_id
    FROM radiologi_order c,
                radiologi_order_mst d
    WHERE c.romid = d.romid AND c.roid = a.bill_id
    )
            WHEN a.bphid = 4 THEN (
    SELECT f.tester_id
    FROM laboratory_order_chem f,
                laboratory_order_chem_detail g
    WHERE f.locid = g.locid AND g.lodid = a.bill_id
    )
            WHEN a.doctor_id IS NULL THEN a.bill_id
            ELSE a.doctor_id
        END AS real_doctor_id,
    a.cost_dr AS amount,
    a.cost_dr_orig AS amount_orig,
    a.sales_rs,
    k.reg_date,
    k.discharge_date,
    a.title AS title_bill,
    a.amount AS amount_bill,
    a.selisih_dr,
    a.selisih_dr_plus
FROM bill_patient_row a,
    regpatient k
WHERE a.regpid = k.regpid AND (a.bphid = 1 OR a.bphid = 2 OR a.bphid = 3 OR a.bphid = 4 OR a.bphid = 6 OR a.bphid = 8 OR a.bphid = 10 OR a.bphid = 11
    OR a.bphid = 12 OR a.bphid = 5 OR a.title::text = 'doctor'::character varying::text OR a.bphid = 14 AND a.doctor_id IS NOT NULL AND a.title::text = 'jasa'::character varying::text OR a.bphid = 15 AND a.doctor_id IS NOT NULL OR a.bphid >= 17 AND a.bphid <= 23 AND a.doctor_id IS NOT NULL OR a.bphid >= 27 AND a.doctor_id IS NOT NULL AND a.bphid <> 40);

ALTER VIEW public.v_doctor_unbilled_braw_2
  OWNER TO terakorp;

CREATE VIEW public.vw_table_billing (
    kodept,
    regpid,
    noreg,
    kddokter,
    nmdokter,
    kddokterkirim,
    nmdokterkirim,
    nmsmfdok,
    nmsmfdokkirim,
    tgltransaksi,
    nobukti,
    nmgroupheader,
    nmgroup,
    kdlayanheader,
    nmlayanheader,
    kdlayan,
    nmlayan,
    kdpaket,
    qty,
    satuan,
    rphbill,
    rph,
    rphtarifcod,
    rphtarifcos,
    rphjm,
    rphnilaidiskon,
    disco,
    kddisc,
    kdpnjmedis,
    nmpnjmedis,
    kdkelas,
    nmkelas,
    kdruang,
    nmruang,
    kdkelaschg,
    nmkelaschg,
    kdruangchg,
    nmruangchg,
    kdkelasgab,
    nmkelasgab,
    kdruanggab,
    nmruanggab,
    kdkelaschggab,
    nmkelaschggab,
    kdpoli,
    nmpoli,
    nmgrppoli,
    countertransaksi,
    jmlpsperdokter,
    qtyheader,
    postinglayan,
    kdasal,
    kdasalgab,
    regpidgab,
    noreggab,
    noregrj,
    noregrd,
    tglmasuk,
    tglkeluar,
    norm,
    nmpasien,
    kdseks,
    tgllahir,
    kddokterutama,
    nmdokterutama,
    nmsmfdokutama,
    kdwil,
    nmwilayah,
    kdjnspengirim,
    nmjnspengirim,
    nopengirim,
    nmpengirim,
    plafon,
    kddoktergab,
    nmdoktergab,
    nmsmfdokgab,
    kdcasegroup,
    nmcasegroup,
    kddiagnosa,
    nmdiagnosa,
    kdjndiagnosa,
    nmjndiagnosa,
    kdpoliutama,
    nmpoliutama,
    nmgrppoliutama,
    kdprs,
    nmprs,
    mouprs,
    kdinstansi,
    nminstansi,
    mouinstansi,
    kdtipeinstansi,
    nmtipeinstansi,
    kdkat,
    kdsegmentdt,
    nmsegmentdt,
    nmsegment,
    kdjeniskom,
    nmjeniskom,
    tglcasemix,
    kdinacbg,
    nminacbg,
    kdlistdiagnosabpjs,
    kdlisttindakanbpjs,
    kelaskartubpjs,
    nosepbpjs,
    nokartubpjs,
    totalplafoninacbg,
    tglawalpasien,
    jmlpsutama,
    kdinstansi2,
    nminstansi2,
    kdinstansi3,
    nminstansi3,
    noregibu,
    kddokterrj,
    nmdokterrj,
    kddokterrd,
    nmdokterrd,
    nmsmfdokterrj,
    nmsmfdokterrd,
    kdsmfdok,
    kdsmfdokkirim,
    kdsmfdokutama,
    kdsmfdokgab,
    kdsmfdokterrj,
    kdsmfdokterrd,
    tglkeluargab,
    tglmasukgab,
    kdgroup,
    kdgroupheader,
    kdjntarif,
    nmjntarif,
    rphbill_reg,
    rph_reg,
    cito,
    penyulit,
    kdinacbggab,
    nminacbggab,
    kdtindakan,
    nmtindakan,
    nmstskeluar,
    kdkdisk,
    nmkdisk,
    kdjdisk,
    nmjdisk,
    novoucher,
    kddiagnosagab,
    nmdiagnosagab)
AS
SELECT 40 AS kodept,
        CASE
            WHEN a.from_regpid IS NOT NULL THEN z.regpid
            ELSE b.regpid
        END AS regpid,
        CASE
            WHEN a.from_regpid IS NOT NULL THEN z.no_reg
            ELSE b.no_reg
        END AS noreg,
    e.pid AS kddokter,
    e.name_real AS nmdokter,
        CASE
            WHEN a.bphid = ANY (ARRAY[4, 5]) THEN
            CASE
                WHEN a.from_regpid IS NOT NULL THEN r.kode_dr_perujuk
                ELSE c.pid
            END
            ELSE c.pid
        END AS kddokterkirim,
        CASE
            WHEN a.bphid = ANY (ARRAY[4, 5]) THEN
            CASE
                WHEN a.from_regpid IS NOT NULL THEN r.dr_perujuk
                ELSE c.name_real
            END
            ELSE c.name_real
        END AS nmdokterkirim,
    f.description AS nmsmfdok,
        CASE
            WHEN a.bphid = ANY (ARRAY[4, 5]) THEN
            CASE
                WHEN a.from_regpid IS NOT NULL THEN r.spesialis_perujuk
                ELSE d.description
            END
            ELSE d.description
        END AS nmsmfdokkirim,
    a.input_date AS tgltransaksi,
    r.nobukti,
        CASE
            WHEN r.mygroup IS NULL THEN g.hdrname
            ELSE r.mygroup
        END AS nmgroupheader,
        CASE
            WHEN r.mygroup IS NULL THEN g.hdrname
            ELSE r.mygroup
        END AS nmgroup,
    r.kdlayanhead AS kdlayanheader,
    r.desc_head AS nmlayanheader,
    r.kdlayan,
    replace(
        CASE
            WHEN a.bphid = 8 THEN 'Visite'::character varying
            WHEN a.bphid = ANY (ARRAY[10, 11]) THEN split_part(r.description::text, ' ('::text, 1)::character varying
            ELSE split_part(r.description::text, ' [ '::text, 1)::character varying
        END::text, '[CITO]'::text, ''::text)::character varying AS nmlayan,
    NULL::unknown AS kdpaket,
    a.numcount AS qty,
    r.satuan,
        CASE
            WHEN a.ppid > 0 THEN 0::numeric
            ELSE a.amount + a.potongan
        END AS rphbill,
        CASE
            WHEN a.ppid > 0 THEN
            CASE
                WHEN (a.cost_dr + a.sales_rs) = 0::numeric THEN a.cost_dr_orig + a.sales_rs_orig
                ELSE a.cost_dr + a.sales_rs
            END
            ELSE
            CASE
                WHEN a.bphid = ANY (ARRAY[31, 32]) THEN 0::numeric
                ELSE a.amount + a.potongan
            END
        END AS rph,
    0 AS rphtarifcod,
    r.mywac AS rphtarifcos,
    a.cost_dr + a.cost_jp + a.cost_other AS rphjm,
    a.discount AS rphnilaidiskon,
        CASE
            WHEN (a.amount + a.potongan + a.discount) = 0::numeric THEN 0::numeric
            ELSE a.discount / (a.amount + a.potongan + a.discount) * 100::numeric
        END AS disco,
    a.bill_type AS kddisc,
        CASE
            WHEN (h.dept_type::text = '1'::text OR h.dept_type::text = '0'::text) AND h.is_dept_list::text = '3'::text THEN h.dept_code
            ELSE NULL::character varying
        END AS kdpnjmedis,
        CASE
            WHEN (h.dept_type::text = '1'::text OR h.dept_type::text = '0'::text) AND h.is_dept_list::text = '3'::text THEN h.name_formal
            ELSE NULL::character varying
        END AS nmpnjmedis,
        CASE
            WHEN b.is_inpatient = true THEN q.kdkelas::character varying
            WHEN b.is_inpatient = false AND h.did = 18 THEN 'RD'::character varying
            ELSE 'RJ'::character varying
        END AS kdkelas,
        CASE
            WHEN b.is_inpatient = true THEN q.nmkelas
            WHEN b.is_inpatient = false AND h.did = 18 THEN 'RAWAT DARURAT'::character varying
            ELSE 'RAWAT JALAN'::character varying
        END AS nmkelas,
        CASE
            WHEN b.is_inpatient = true THEN i.hrid::character varying
            WHEN b.is_inpatient = false AND h.did = 18 THEN 'RD'::character varying
            ELSE 'RJ'::character varying
        END AS kdruang,
        CASE
            WHEN b.is_inpatient = true THEN i.room_prefix
            WHEN b.is_inpatient = false AND h.did = 18 THEN 'RAWAT DARURAT'::character varying
            ELSE 'RAWAT JALAN'::character varying
        END AS nmruang,
        CASE
            WHEN q.kdcharge::character varying IS NULL THEN
            CASE
                WHEN b.is_inpatient = true THEN i.hcid::character varying
                WHEN b.is_inpatient = false AND h.did = 18 THEN 'RD'::character varying
                ELSE 'RJ'::character varying
            END
            ELSE q.kdcharge::character varying
        END AS kdkelaschg,
        CASE
            WHEN q.kdcharge::character varying IS NULL THEN
            CASE
                WHEN b.is_inpatient = true THEN i.class_name
                WHEN b.is_inpatient = false AND h.did = 18 THEN 'RAWAT DARURAT'::character varying
                ELSE 'RAWAT JALAN'::character varying
            END
            ELSE q.nmcharge
        END AS nmkelaschg,
        CASE
            WHEN q.kdruangcharge::character varying IS NULL THEN
            CASE
                WHEN b.is_inpatient = true THEN i.hrid::character varying
                WHEN b.is_inpatient = false AND h.did = 18 THEN 'RD'::character varying
                ELSE 'RJ'::character varying
            END
            ELSE q.kdruangcharge::character varying
        END AS kdruangchg,
        CASE
            WHEN q.nmruangcharge IS NULL THEN
            CASE
                WHEN b.is_inpatient = true THEN i.room_prefix
                WHEN b.is_inpatient = false AND h.did = 18 THEN 'RAWAT DARURAT'::character varying
                ELSE 'RAWAT JALAN'::character varying
            END
            ELSE q.nmruangcharge
        END AS nmruangchg,
        CASE
            WHEN b.is_inpatient = true THEN i.hcid::character varying
            WHEN b.is_inpatient = false AND h.did = 18 THEN 'RD'::character varying
            ELSE 'RJ'::character varying
        END AS kdkelasgab,
        CASE
            WHEN b.is_inpatient = true THEN i.class_name
            WHEN b.is_inpatient = false AND h.did = 18 THEN 'RAWAT DARURAT'::character varying
            ELSE 'RAWAT JALAN'::character varying
        END AS nmkelasgab,
        CASE
            WHEN b.is_inpatient = true THEN i.hrid::character varying
            ELSE NULL::character varying
        END AS kdruanggab,
        CASE
            WHEN b.is_inpatient = true THEN i.room_prefix
            ELSE NULL::character varying
        END AS nmruanggab,
        CASE
            WHEN b.is_inpatient = true THEN b.req_hcid
            ELSE NULL::integer
        END AS kdkelaschggab,
        CASE
            WHEN b.is_inpatient = true THEN
            CASE
                WHEN b.req_hcid > 0 THEN (
    SELECT req.class_name
    FROM hotel_class req
    WHERE req.hcid = b.req_hcid
    )
                ELSE NULL::character varying
            END
            ELSE NULL::character varying
        END AS nmkelaschggab,
        CASE
            WHEN b.is_inpatient = false THEN h.did
            ELSE NULL::integer
        END AS kdpoli,
        CASE
            WHEN b.is_inpatient = false THEN h.name_formal
            ELSE NULL::character varying
        END AS nmpoli,
        CASE
            WHEN b.is_inpatient = false THEN h.name_formal
            ELSE NULL::character varying
        END AS nmgrppoli,
    a.bprid AS countertransaksi,
    NULL::unknown AS jmlpsperdokter,
        CASE
            WHEN a.bphid = ANY (ARRAY[31, 32]) THEN 1
            ELSE 0
        END AS qtyheader,
    true AS postinglayan,
        CASE
            WHEN a.from_regpid IS NOT NULL THEN
            CASE
                WHEN z.is_inpatient = true THEN 'RI'::text
                WHEN z.is_inpatient = false AND z.current_dept_nr = 18 THEN 'RD'::text
                WHEN z.is_inpatient = false AND z.current_dept_nr = 27 THEN 'MCU'::text
                WHEN z.is_inpatient = false AND z.current_dept_nr = 57 THEN 'RB'::text
                WHEN z.is_inpatient = false AND ((z.current_dept_nr = ANY (ARRAY[15, 16, 23, 81])) OR ab.dept_type::text = '1'::text AND
                    ab.is_dept_list::text = '3'::text) THEN 'LSG'::text
                ELSE 'RJ'::text
            END
            ELSE
            CASE
                WHEN b.is_inpatient = true THEN 'RI'::text
                WHEN b.is_inpatient = false AND b.current_dept_nr = 18 THEN 'RD'::text
                WHEN b.is_inpatient = false AND b.current_dept_nr = 27 THEN 'MCU'::text
                WHEN b.is_inpatient = false AND b.current_dept_nr = 57 THEN 'RB'::text
                WHEN b.is_inpatient = false AND ((b.current_dept_nr = ANY (ARRAY[15, 16, 23, 81])) OR h.dept_type::text = '1'::text AND
                    h.is_dept_list::text = '3'::text) THEN 'LSG'::text
                ELSE 'RJ'::text
            END
        END AS kdasal,
        CASE
            WHEN b.is_inpatient = true THEN 'RI'::text
            WHEN b.is_inpatient = false AND b.current_dept_nr = 18 THEN 'RD'::text
            WHEN b.is_inpatient = false AND b.current_dept_nr = 27 THEN 'MCU'::text
            WHEN b.is_inpatient = false AND b.current_dept_nr = 57 THEN 'RB'::text
            WHEN b.is_inpatient = false AND ((b.current_dept_nr = ANY (ARRAY[15, 16, 23, 81])) OR h.dept_type::text = '1'::text AND
                h.is_dept_list::text = '3'::text) THEN 'LSG'::text
            ELSE 'RJ'::text
        END AS kdasalgab,
    b.regpid AS regpidgab,
    b.no_reg AS noreggab,
        CASE
            WHEN a.from_regpid IS NOT NULL THEN
            CASE
                WHEN z.is_inpatient = false AND ab.did <> 18 THEN z.no_reg
                ELSE NULL::character varying
            END
            ELSE NULL::character varying
        END AS noregrj,
        CASE
            WHEN a.from_regpid IS NOT NULL THEN
            CASE
                WHEN z.is_inpatient = false AND ab.did = 18 THEN z.no_reg
                ELSE NULL::character varying
            END
            ELSE NULL::character varying
        END AS noregrd,
    b.reg_date AS tglmasuk,
    b.discharge_date AS tglkeluar,
    format_rm(b.pid) AS norm,
        CASE
            WHEN k.pid = 0 THEN b.nama_bebas
            ELSE k.name_real
        END AS nmpasien,
        CASE
            WHEN k.pid = 0 THEN
            CASE
                WHEN b.sex_bebas::bpchar = 'f'::bpchar THEN 'P'::text
                ELSE 'L'::text
            END
            ELSE
            CASE
                WHEN k.sex = 'f'::bpchar THEN 'P'::text
                ELSE 'L'::text
            END
        END AS kdseks,
        CASE
            WHEN k.pid = 0 THEN b.lahir_bebas
            ELSE k.date_birth
        END AS tgllahir,
    c.pid AS kddokterutama,
    c.name_real AS nmdokterutama,
    d.description AS nmsmfdokutama,
        CASE
            WHEN k.pid = 0 THEN (
    SELECT wil.kel_id
    FROM kelurahan wil
                 JOIN kecamatan kec ON kec.kec_id = wil.kec_id AND upper(kec.kecamatan::text) = upper(b.kecamatan_bebas::text)
                 JOIN kabupaten kab ON kab.kab_id = kab.kab_id AND upper(kab.kabupaten::text) = upper(b.kabupaten_bebas::text)
    WHERE upper(wil.kelurahan::text) = upper(b.kelurahan_bebas::text)
    GROUP BY wil.kel_id
    LIMIT 1
    )
            ELSE (
    SELECT wil.kel_id
    FROM kelurahan wil
                 JOIN kecamatan kec ON kec.kec_id = wil.kec_id AND upper(kec.kecamatan::text) = upper(k.kecamatan::text)
                 JOIN kabupaten kab ON kab.kab_id = kab.kab_id AND upper(kab.kabupaten::text) = upper(k.kabupaten::text)
    WHERE upper(wil.kelurahan::text) = upper(k.kelurahan::text)
    GROUP BY wil.kel_id
    LIMIT 1
    )
        END AS kdwil,
        CASE
            WHEN k.pid = 0 THEN b.kelurahan_bebas
            ELSE k.kelurahan
        END AS nmwilayah,
        CASE
            WHEN b.referrer_dr::text = 'Dalam R.S.'::text THEN 1
            WHEN b.referrer_dr::text = 'Dari Luar'::text THEN 2
            WHEN b.referrer_dr::text = 'Keinginan Sendiri'::text OR b.referrer_dr::text = 'Inisiatif Sendiri'::text THEN 3
            ELSE 4
        END AS kdjnspengirim,
    b.referrer_dr AS nmjnspengirim,
        CASE
            WHEN b.referrer_dr::text = 'Dari Luar'::text THEN b.id_perujuk_luar
            ELSE NULL::integer
        END AS nopengirim,
        CASE
            WHEN b.referrer_dr::text = 'Dari Luar'::text THEN b.referrer_name
            ELSE NULL::character varying
        END AS nmpengirim,
    n.plafon,
        CASE
            WHEN b.is_inpatient = true THEN c.pid
            ELSE NULL::integer
        END AS kddoktergab,
        CASE
            WHEN b.is_inpatient = true THEN c.name_real
            ELSE NULL::character varying
        END AS nmdoktergab,
        CASE
            WHEN b.is_inpatient = true THEN d.description
            ELSE NULL::character varying
        END AS nmsmfdokgab,
    NULL::unknown AS kdcasegroup,
    NULL::unknown AS nmcasegroup,
    (
    SELECT y.kode
    FROM patient_icd x_1,
            icd10 y
    WHERE y.icdid = x_1.icdid AND x_1.regpid = b.regpid
    ORDER BY x_1.icdid DESC
    LIMIT 1
    ) AS kddiagnosa,
    (
    SELECT y.nama
    FROM patient_icd x_1,
            icd10 y
    WHERE y.icdid = x_1.icdid AND x_1.regpid = b.regpid
    ORDER BY x_1.icdid DESC
    LIMIT 1
    ) AS nmdiagnosa,
    NULL::unknown AS kdjndiagnosa,
        CASE
            WHEN ((
    SELECT x_1.is_utama
    FROM patient_icd x_1,
                icd10 y
    WHERE y.icdid = x_1.icdid AND x_1.regpid = b.regpid
    ORDER BY x_1.icdid DESC
    LIMIT 1
    )) = true THEN 'UTAMA'::text
            ELSE NULL::text
        END AS nmjndiagnosa,
        CASE
            WHEN b.is_inpatient = false THEN h.did
            ELSE NULL::integer
        END AS kdpoliutama,
        CASE
            WHEN b.is_inpatient = false THEN h.name_formal
            ELSE NULL::character varying
        END AS nmpoliutama,
        CASE
            WHEN b.is_inpatient = false THEN h.name_formal
            ELSE NULL::character varying
        END AS nmgrppoliutama,
    s.ifirm_code AS kdprs,
    s.ifirm_name AS nmprs,
        CASE
            WHEN s.is_mou = true THEN 'MOU'::text
            ELSE 'NON MOU'::text
        END AS mouprs,
    n.ifirm_code AS kdinstansi,
    n.ifirm_name AS nminstansi,
        CASE
            WHEN n.is_mou = true THEN 'MOU'::text
            ELSE 'NON MOU'::text
        END AS mouinstansi,
    x.ftid AS kdtipeinstansi,
    x.type_name AS nmtipeinstansi,
    NULL::unknown AS kdkat,
    o.segmen_code AS kdsegmentdt,
    o.segmen_firm AS nmsegmentdt,
    o.segmen_desc AS nmsegment,
    t.komunitas AS kdjeniskom,
    t.komunitas AS nmjeniskom,
    u.tgl_grouping AS tglcasemix,
    u.cbg_code AS kdinacbg,
    u.description AS nminacbg,
    replace(u.icd10::text, '#'::text, ';'::text) AS kdlistdiagnosabpjs,
    replace(u.icd9::text, '#'::text, ';'::text) AS kdlisttindakanbpjs,
    v.nama_kelas_jaminan AS kelaskartubpjs,
    v.sep AS nosepbpjs,
    v.no_kartu AS nokartubpjs,
    u.tarif_cbg AS totalplafoninacbg,
    k.create_time AS tglawalpasien,
    NULL::unknown AS jmlpsutama,
    w.cobcode_1 AS kdinstansi2,
    w.cob_1 AS nminstansi2,
    w.cobcode_2 AS kdinstansi3,
    w.cob_2 AS nminstansi3,
    ad.no_reg AS noregibu,
        CASE
            WHEN a.from_regpid IS NOT NULL THEN
            CASE
                WHEN z.is_inpatient = false AND ab.did <> 18 THEN ae.pid
                ELSE NULL::integer
            END
            ELSE NULL::integer
        END AS kddokterrj,
        CASE
            WHEN a.from_regpid IS NOT NULL THEN
            CASE
                WHEN z.is_inpatient = false AND ab.did <> 18 THEN ae.name_real
                ELSE NULL::character varying
            END
            ELSE NULL::character varying
        END AS nmdokterrj,
        CASE
            WHEN a.from_regpid IS NOT NULL THEN
            CASE
                WHEN z.is_inpatient = false AND ab.did = 18 THEN ae.pid
                ELSE NULL::integer
            END
            ELSE NULL::integer
        END AS kddokterrd,
        CASE
            WHEN a.from_regpid IS NOT NULL THEN
            CASE
                WHEN z.is_inpatient = false AND ab.did = 18 THEN ae.name_real
                ELSE NULL::character varying
            END
            ELSE NULL::character varying
        END AS nmdokterrd,
        CASE
            WHEN a.from_regpid IS NOT NULL THEN
            CASE
                WHEN z.is_inpatient = false AND ab.did <> 18 THEN af.description
                ELSE NULL::character varying
            END
            ELSE NULL::character varying
        END AS nmsmfdokterrj,
        CASE
            WHEN a.from_regpid IS NOT NULL THEN
            CASE
                WHEN z.is_inpatient = false AND ab.did = 18 THEN af.description
                ELSE NULL::character varying
            END
            ELSE NULL::character varying
        END AS nmsmfdokterrd,
    f.tmid AS kdsmfdok,
        CASE
            WHEN a.bphid = ANY (ARRAY[4, 5]) THEN
            CASE
                WHEN a.from_regpid IS NOT NULL THEN r.id_spesialis_perujuk
                ELSE d.tmid
            END
            ELSE d.tmid
        END AS kdsmfdokkirim,
    d.tmid AS kdsmfdokutama,
        CASE
            WHEN b.is_inpatient = true THEN d.tmid
            ELSE NULL::integer
        END AS kdsmfdokgab,
        CASE
            WHEN a.from_regpid IS NOT NULL THEN
            CASE
                WHEN z.is_inpatient = false AND ab.did <> 18 THEN af.tmid
                ELSE NULL::integer
            END
            ELSE NULL::integer
        END AS kdsmfdokterrj,
        CASE
            WHEN a.from_regpid IS NOT NULL THEN
            CASE
                WHEN z.is_inpatient = false AND ab.did = 18 THEN af.tmid
                ELSE NULL::integer
            END
            ELSE NULL::integer
        END AS kdsmfdokterrd,
    b.discharge_date AS tglkeluargab,
    b.reg_date AS tglmasukgab,
    NULL::unknown AS kdgroup,
    NULL::unknown AS kdgroupheader,
        CASE
            WHEN b.ifirm_id > 0 THEN COALESCE(n.fgid, 1)
            ELSE 1
        END AS kdjntarif,
        CASE
            WHEN b.ifirm_id > 0 THEN ag.fgname
            ELSE 'Standard'::character varying
        END AS nmjntarif,
        CASE
            WHEN a.ppid > 0 THEN 0::numeric
            ELSE a.amount + a.potongan
        END AS rphbill_reg,
        CASE
            WHEN a.ppid > 0 THEN a.cost_dr + a.sales_rs
            ELSE
            CASE
                WHEN a.bphid = ANY (ARRAY[31, 32]) THEN 0::numeric
                ELSE a.amount + a.potongan
            END
        END AS rph_reg,
        CASE
            WHEN strpos(
            CASE
                WHEN a.bphid = 8 THEN 'Visite'::character varying
                WHEN a.bphid = ANY (ARRAY[10, 11]) THEN split_part(r.description::text, ' ('::text, 1)::character varying
                ELSE split_part(r.description::text, ' [ '::text, 1)::character varying
            END::text, '[CITO]'::text) > 0 THEN 1
            ELSE 0
        END AS cito,
    NULL::unknown AS penyulit,
    u.cbg_code AS kdinacbggab,
    u.description AS nminacbggab,
    ah.code AS kdtindakan,
    ai.str AS nmtindakan,
    b.reg_status AS nmstskeluar,
    ak.pgid AS kdkdisk,
    ak.pgname AS nmkdisk,
    aj.plid AS kdjdisk,
    aj.plname AS nmjdisk,
    al.pmcode AS novoucher,
    (
    SELECT y.kode
    FROM patient_icd x_1,
            icd10 y
    WHERE y.icdid = x_1.icdid AND x_1.regpid = b.regpid
    ORDER BY x_1.icdid DESC
    LIMIT 1
    ) AS kddiagnosagab,
    (
    SELECT y.nama
    FROM patient_icd x_1,
            icd10 y
    WHERE y.icdid = x_1.icdid AND x_1.regpid = b.regpid
    ORDER BY x_1.icdid DESC
    LIMIT 1
    ) AS nmdiagnosagab
FROM bill_patient_row a
     LEFT JOIN regpatient b ON b.regpid = a.regpid
     LEFT JOIN person c ON c.pid = b.doctor_id
     LEFT JOIN tenaga_medis d ON d.tmid = c.tmid
     LEFT JOIN person e ON e.pid = a.doctor_id
     LEFT JOIN tenaga_medis f ON f.tmid = e.tmid
     JOIN bill_patient_header g ON g.bphid = a.bphid
     JOIN department h ON h.did = b.current_dept_nr
     LEFT JOIN vhotel_allbed i ON i.hbid = b.current_bed_nr
     LEFT JOIN regpatient j ON j.regpid = b.referral_registration
     JOIN person k ON k.pid = b.pid
     LEFT JOIN insurance_firm n ON n.ifirm_id = b.ifirm_id
     LEFT JOIN firm_type x ON x.ftid = n.ftid
     LEFT JOIN insurance_firm_segmen o ON o.ifirms_id = n.ifirms_id
     LEFT JOIN promo_member p ON p.pmid = b.pmid
     LEFT JOIN LATERAL fn_class_tarif_by_regpid_day(a.bprid, a.regpid, to_char(a.input_date, 'YYYY-MM-DD'::text)::character varying) q(bprid, regpid,
         input_date, kdcharge, nmcharge, kdruangcharge, nmruangcharge, bednumbercharge, kdkelas, nmkelas, kdruang, nmruang, bednumber) ON q.bprid = a.bprid
     LEFT JOIN LATERAL fn_module_by_bill_id(a.regpid, a.ppid, a.bprid, a.bphid, a.bill_id, a.description) r(bprid, bphid, nobukti, desc_head,
         description, satuan, mygroup, rphbill, kode_dr_perujuk, dr_perujuk, spesialis_perujuk, kdlayan, kdlayanhead, id_spesialis_perujuk, mywac) ON r.bprid = a.bprid
     LEFT JOIN insurance_firm s ON s.ifirm_id = b.firm_member
     LEFT JOIN komunitas t ON t.komid = p.pmkomid
     LEFT JOIN history_cbg u ON u.regpid = b.regpid
     LEFT JOIN verifikasi_bpjs v ON v.regpid = b.regpid
     LEFT JOIN LATERAL fn_crosstab_cob(b.regpid::bigint) w(regpid, cobcode_1, cob_1, cobcode_2, cob_2, cobcode_3, cob_3) ON w.regpid = b.regpid
     LEFT JOIN regpatient z ON z.regpid = a.from_regpid
     LEFT JOIN person ae ON ae.pid = z.doctor_id
     LEFT JOIN tenaga_medis af ON af.tmid = ae.tmid
     LEFT JOIN department ab ON ab.did = z.current_dept_nr
     LEFT JOIN mom_child ac ON ac.child_regpid = b.regpid
     LEFT JOIN regpatient ad ON ad.regpid = ac.regpid
     LEFT JOIN firm_group ag ON ag.fgid = n.fgid
     LEFT JOIN patient_icd9 ah ON ah.pid = b.pid AND ah.regpid = b.regpid
     LEFT JOIN icd9_rel_old ai ON ai.aui = ah.aui::bpchar
     LEFT JOIN promo_list aj ON aj.plid = a.plid
     LEFT JOIN promo_group ak ON ak.pgid = aj.pgid
     LEFT JOIN promo_member al ON al.pmid = b.pmid
ORDER BY a.regpid, a.from_regpid, a.bphid, r.nobukti, a.bprid;

ALTER VIEW public.vw_table_billing
  OWNER TO terakorp;

-- E: CREATE
end;
