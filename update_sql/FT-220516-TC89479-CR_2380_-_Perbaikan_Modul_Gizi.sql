CREATE TABLE makanan_extra (
    id                    SERIAL          PRIMARY KEY,
    idmak                 INTEGER         NOT NULL,
    extra_snack_4         TEXT,           -- Extra snack untuk Snack Pagi
    extra_snack_5         TEXT,           -- Extra snack untuk Snack Siang  
    extra_snack_6         TEXT,           -- Extra snack untuk Snack Malam
    extra_snack_3         TEXT,           -- Extra snack untuk Menu Pagi
    extra_snack_1         TEXT,           -- Extra snack untuk Menu Siang
    extra_snack_2         TEXT,			  -- Extra snack untuk Menu Malam
    extra_snack_7         TEXT,			  -- Extra snack untuk Minum malam
    extra_snack_8         TEXT,			  -- Extra snack untuk Makan Cair
    jenis_minuman         VARCHAR(100),   -- Hanya untuk kolom Minum Malam
    jam_pemberian_cair    VARCHAR(100),     -- Hanya untuk kolom Makan Cair (format HH)
    kelompok_diet 		  VARCHAR(50),
	rute_pemberian 		  VARCHAR(50),
	type_diet 			  VARCHAR(50),
    jenis_minuman_lainnya VARCHAR(255),
    modify_id             INTEGER,
    modify_time           TIMESTAMP       DEFAULT NOW(),

    CONSTRAINT fk_makanan_extra_idmak FOREIGN KEY (idmak) REFERENCES makanan(idmak)
);

CREATE INDEX idx_makanan_extra_idmak ON makanan_extra(idmak);

ALTER TABLE makanan ADD COLUMN keterangan_perawat varchar NULL;

ALTER TABLE makanan_extra ADD COLUMN jenis_minuman_lainnya VARCHAR(255);

ALTER TABLE makanan_extra OWNER TO terakorp;

INSERT INTO configs_rs (confname,"data",description,data_type,is_editable,cgid,is_show,tipe_config) VALUES
	 ('no_sertifikasi_gizi','324793824723982430','Nomor sertifikasi Gizi pada etiket Gizi',NULL,true,4,true,NULL);