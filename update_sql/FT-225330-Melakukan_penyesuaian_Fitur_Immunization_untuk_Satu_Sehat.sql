-- FT-225330-Melakukan_penyesuaian_Fitur_Immunization_untuk_Satu_Sehat[AI] START

-- Tabel baru: menyimpan state immunisasi terkini per pasien (basis pid)
CREATE TABLE imunisasi_pasien (
    imid        SERIAL PRIMARY KEY,
    pid         INTEGER NOT NULL,
    regpid      INTEGER,
    data_json   JSONB,
    create_id   INTEGER,
    create_time TIMESTAMP WITHOUT TIME ZONE DEFAULT NOW(),
    modify_id   INTEGER,
    modify_time TIMESTAMP WITHOUT TIME ZONE DEFAULT NOW()
);

-- Unique per pasien: satu baris per pid, di-upsert setiap Save Final
CREATE UNIQUE INDEX imunisasi_pasien_pid_idx ON imunisasi_pasien (pid);

-- Index untuk query berdasarkan regpid (history document)
CREATE INDEX imunisasi_pasien_regpid_idx ON imunisasi_pasien (regpid);

-- FT-225330-Melakukan_penyesuaian_Fitur_Immunization_untuk_Satu_Sehat[AI] END
