///////////////////////////////\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\
||																													||
||	FILE INI UNTUK MENYIMPAN SCRIPT SQL PERUBAHAN DATABASE	||
||	DAN ATAU																								||
||	CATATAN2 PENTING LAINNYA YG DIGUNAKAN DISETIAP MODUL		||
||																													||
\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\///////////////////////////////


1. SQL penambahan 3 field di tabel REGPATIENT untuk keperluan status : 
----------------------------------------------------------------------

	-- add column doctor_status berikut dengan comment field
	ALTER TABLE public.regpatient ADD COLUMN doctor_status CHAR(1);
	COMMENT ON COLUMN public.regpatient.doctor_status
	IS 'status di dokter worklist :
	NULL = waiting
	1 = engaged
	2 = completed';

	-- add column engaged_time berikut dengan comment field
	ALTER TABLE public.regpatient ADD COLUMN engaged_time TIMESTAMP(0) WITHOUT TIME ZONE;
	COMMENT ON COLUMN public.regpatient.engaged_time
	IS 'waktu saat pasien dipanggil ke ruang dokter';

	-- add column completed_time berikut dengan comment field
	ALTER TABLE public.regpatient ADD COLUMN completed_time TIMESTAMP(0) WITHOUT TIME ZONE;
	COMMENT ON COLUMN public.regpatient.completed_time
	IS 'waktu pasien selesai pemeriksaan';