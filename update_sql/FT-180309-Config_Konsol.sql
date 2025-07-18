INSERT INTO public.configs_rs (confname, "data", description, data_type, is_editable, cgid, is_show, tipe_config) VALUES('use_single_rm', 't', 'Aktifkan mode penggunaan single nomor RM aplikasi konsol (config ini dikunci, konfirmasi dulu sebelum ubah)', 'boolean (t/f)', false, 28, true, NULL);

ALTER TABLE public.person ADD local_pid integer NULL;
COMMENT ON COLUMN public.person.local_pid IS 'NO RM LOKAL SEQUENCE PID';



