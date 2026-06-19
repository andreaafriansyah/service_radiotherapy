ALTER TABLE perjanjian
ADD COLUMN is_rujuk BOOLEAN default(false);

ALTER TABLE perjanjian_for_backup
ADD COLUMN is_rujuk BOOLEAN default(false);

ALTER TABLE regpatient
ADD COLUMN is_rujuk BOOLEAN default(false);

ALTER TABLE temp_soap_data
ADD COLUMN notes_freetext TEXT;

CREATE TABLE public.history_re (
	hreid serial4 NOT NULL,
	regpid int4 NULL,
	doctor_id int4 NULL,
	tujuan_pelayanan TEXT NULL,
	diag_perujuk TEXT NULL,
	alasan_perujuk TEXT NULL,
	create_id INTEGER NOT NULL,
  	create_time TIMESTAMP WITHOUT TIME ZONE DEFAULT now() NOT NULL,
	CONSTRAINT history_re_pkey PRIMARY KEY (hreid)
);
CREATE INDEX idx_hrei_hreid ON public.history_re USING btree (hreid);

INSERT INTO public.list_report_teramedik (nama,keterangan,url,create_id,create_time,modify_id,modify_time,kelompok,is_aktif,status) VALUES
	 ('Laporan Rujuk External','Menampilkan informasi pasien yang dilakukan rujuk external atas periode yang dipilih dan tersedia filter pencarian tertentu. ','?mod=report_rujuk_exrternal',1,'2021-07-01 15:34:43.577149',1,'2021-07-21 14:29:23.825176',4,true,'ok');
