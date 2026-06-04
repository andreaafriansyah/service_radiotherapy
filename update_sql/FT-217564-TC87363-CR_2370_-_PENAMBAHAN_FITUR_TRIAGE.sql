CREATE TABLE patient_triase (
    ptrid SERIAL PRIMARY KEY,
    pid INT4 NULL,
    regpid INT4 NULL,
    adlid INT4 NULL, -- Reference to askep_data_list
    triase_id VARCHAR(255) UNIQUE NOT NULL, -- Format: Triase-XXX
    nik VARCHAR(255),
    name_real VARCHAR(255),
    jenis_kelamin VARCHAR(255),
    tahun_lahir VARCHAR(255),
    waktu_kedatangan TIMESTAMP,
    umur VARCHAR(255),
    doctor_id INT4 NULL,
    is_triase BOOLEAN DEFAULT FALSE,
    revision INTEGER DEFAULT 0,
    parent_triase_id VARCHAR(255), -- For revision tracking
    triase_label VARCHAR(20);
    kategori_ats VARCHAR(50);
    create_id INT4 NULL,
    create_time TIMESTAMP,
    modify_id INT4 NULL,
    modify_time TIMESTAMP
);

-- Menambahkan index untuk kolom yang sering digunakan dalam pencarian
CREATE INDEX idx_patient_triase_nik ON patient_triase(nik);
CREATE INDEX idx_patient_triase_name_real ON patient_triase(name_real);
CREATE INDEX idx_patient_triase_tahun_lahir ON patient_triase(tahun_lahir); -- Fixed column name from tanggal_lahir to tahun_lahir
CREATE INDEX idx_patient_triase_label ON patient_triase(triase_label);
CREATE INDEX idx_patient_triase_kategori ON patient_triase(kategori_ats);

-- Ubah data alid triase jika berbeda alidnya, ini digunakan untuk mapping supaya terintegrasi dengan V6
INSERT INTO configs_rs (confname,"data",description,data_type,is_editable,cgid,is_show,tipe_config) VALUES ('alid_triase','561','Mapping alid triase','text',true,14,true,NULL);

-- Reff triase id dengan ttv
ALTER TABLE public.patient_vital_signs ADD reff_triase_ptrid varchar NULL;
COMMENT ON COLUMN public.patient_vital_signs.reff_triase_ptrid IS 'Untuk link antara patient_triase dengan patient_vital_signs';
