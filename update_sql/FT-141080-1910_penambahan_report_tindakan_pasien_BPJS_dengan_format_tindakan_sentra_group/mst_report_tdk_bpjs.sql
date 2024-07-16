CREATE TABLE mst_report_tdk_bpjs (
	mrtbid serial4 NOT NULL,
	param varchar NULL,
	title varchar NULL,
	create_id int4 NULL,
	create_time timestamp DEFAULT now() NULL,
	CONSTRAINT mst_report_tdk_bpjs_pk PRIMARY KEY (mrtbid)
);

INSERT INTO list_report_teramedik (nama, keterangan, url, create_id, create_time, modify_id, modify_time, kelompok, is_aktif, status) VALUES('Laporan Tindakan Pasien Rawat Jalan BPJS', '(BPJS) Menampilkan informasi detail riwayat input tindakan yang dapat di filter berdasarkan pencarian tertentu, data ditampilkan atas periode tanggal input tindakan.', '?mod=report_per_day&cmd=rekap_tindakan_pasien_bpjs&{SID}', 1, '2024-07-16 14:56:13.365', NULL, NULL, 1, true, 'new');

INSERT INTO appsubmodule (amid, modname, varname, description, varvalue, is_all, is_strict) VALUES(14, 'report_per_day', 'cmd', 'Laporan > Laporan Rawat Jalan > Laporan Tindakan Pasien BPJS', 'rekap_tindakan_pasien_bpjs', false, false);

INSERT INTO public.mst_report_tdk_bpjs (mrtbid,param,title,create_id,create_time) VALUES
	 (1,'%MRI Kepala%','MRI Kepala',1,'2024-07-16 10:43:17.526278'),
	 (2,'%MRI Lumbosacral%','MRI Lumbosacral',1,'2024-07-16 10:43:17.526278'),
	 (3,'%MRI Servical%','MRI Servical',1,'2024-07-16 10:43:17.526278'),
	 (4,'%MRI Thoracolumbal%','MRI Thoracolumbal',1,'2024-07-16 10:43:17.526278'),
	 (5,'%MRI Knee%','MRI Knee',1,'2024-07-16 10:43:17.526278'),
	 (6,'%MRI Ankle%','MRI Ankle',1,'2024-07-16 10:43:17.526278'),
	 (7,'%MRI Shoulder%','MRI Shoulder',1,'2024-07-16 10:43:17.526278'),
	 (8,'%MRI Lower%','MRI Lower',1,'2024-07-16 10:43:17.526278'),
	 (9,'%MRI Hip%','MRI Hip',1,'2024-07-16 10:43:17.526278'),
	 (10,'%MRI Whole Abdomen%','MRI Whole Abdomen',1,'2024-07-16 10:43:17.526278');
INSERT INTO public.mst_report_tdk_bpjs (mrtbid,param,title,create_id,create_time) VALUES
	 (11,'%MRCP%','MRCP',1,'2024-07-16 10:43:17.526278'),
	 (12,'%Echo%','Echo',1,'2024-07-16 10:43:17.526278'),
	 (13,'%Treadmill%','Treadmill',1,'2024-07-16 10:43:17.526278'),
	 (14,'%HD%','HD',1,'2024-07-16 10:43:17.526278'),
	 (15,'%MSCT Kepala%','MSCT Kepala',1,'2024-07-16 10:43:17.526278'),
	 (16,'%MSCT Urography%','MSCT Urography',1,'2024-07-16 10:43:17.526278'),
	 (17,'%MSCT Whole Abdomen%','MSCT Whole Abdomen',1,'2024-07-16 10:43:17.526278'),
	 (18,'%MSCT Cardiac Calsium Score%','MSCT Cardiac Calsium Score',1,'2024-07-16 10:43:17.526278'),
	 (19,'%MSCT Thorax%','MSCT Thorax',1,'2024-07-16 10:43:17.526278'),
	 (20,'%USG 2 Dimensi Abdomen atas Bawah%','USG 2 Dimensi Abdomen atas Bawah',1,'2024-07-16 10:43:17.526278');
INSERT INTO public.mst_report_tdk_bpjs (mrtbid,param,title,create_id,create_time) VALUES
	 (21,'%USG 2 Dimensi Muskulostekal%','USG 2 Dimensi Muskulostekal',1,'2024-07-16 10:43:17.526278'),
	 (22,'%USG 2 Dimensi Mammae%','USG 2 Dimensi Mammae',1,'2024-07-16 10:43:17.526278'),
	 (23,'%USG 2 Dimensi Thorax%','USG 2 Dimensi Thorax',1,'2024-07-16 10:43:17.526278'),
	 (24,'%USG 2 Dimensi Kepala & Leher%','USG 2 Dimensi Kepala & Leher',1,'2024-07-16 10:43:17.526278'),
	 (25,'%Mammographi%','Mammographi',1,'2024-07-16 10:43:17.526278'),
	 (26,'%USG 2 Dimensi Kehamilan%','USG 2 Dimensi Kehamilan',1,'2024-07-16 10:43:17.526278'),
	 (27,'%USG 2 Dimensi Tungkai%','USG 2 Dimensi Tungkai',1,'2024-07-16 10:43:17.526278'),
	 (28,'%Eswl%','Eswl',1,'2024-07-16 10:43:17.526278'),
	 (29,'%Odontectomy%','Odontectomy',1,'2024-07-16 10:43:17.526278'),
	 (30,'%Phaco%','Phaco',1,'2024-07-16 10:43:17.526278');
INSERT INTO public.mst_report_tdk_bpjs (mrtbid,param,title,create_id,create_time) VALUES
	 (31,'%Spirometri%','Spirometri',1,'2024-07-16 10:43:17.526278'),
	 (32,'%Uroflowmetri%','Uroflowmetri',1,'2024-07-16 10:43:17.526278'),
	 (33,'%Tonometri%','Tonometri',1,'2024-07-16 10:43:17.526278'),
	 (34,'%SWT (Rehab Medik)%','SWT (Rehab Medik)',1,'2024-07-16 10:43:17.526278'),
	 (35,'%Ultra Sound ,Es,Swd,Irr,Tens,Diarthermi%','Ultra Sound ,Es,Swd,Irr,Tens,Diarthermi',1,'2024-07-16 10:43:17.526278'),
	 (36,'%Terapi Wicara%','Terapi Wicara',1,'2024-07-16 10:43:17.526278'),
	 (37,'%Thalasemia (Transfusi)%','Thalasemia (Transfusi)',1,'2024-07-16 10:43:17.526278'),
	 (38,'%Thalasemia obat kelasi besi (top up)%','Thalasemia obat kelasi besi (top up)',1,'2024-07-16 10:43:17.526278'),
	 (39,'%Hemofilia (top up)%','Hemofilia (top up)',1,'2024-07-16 10:43:17.526278');
