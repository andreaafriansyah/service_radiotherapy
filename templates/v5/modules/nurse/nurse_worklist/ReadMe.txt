///////////////////////////////\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\
||																													||
||	FILE INI UNTUK MENYIMPAN SCRIPT SQL PERUBAHAN DATABASE	||
||	DAN ATAU																								||
||	CATATAN2 PENTING LAINNYA YG DIGUNAKAN DISETIAP MODUL		||
||																													||
\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\///////////////////////////////

** PATIENT STATUS
-------------------
	NULL 	= Waiting
	1			= Engaged
	2			= Completed
	3			= Hold


1. SQL penambahan 2 field di tabel REGPATIENT untuk keperluan status : 
----------------------------------------------------------------------

	-- add column patient_status berikut dengan comment field
	ALTER TABLE public.regpatient ADD COLUMN patient_status CHAR(1);

	ALTER TABLE public.regpatient ADD COLUMN status_log JSONB;
	COMMENT ON COLUMN public.regpatient.status_log IS 'log perubahan status';