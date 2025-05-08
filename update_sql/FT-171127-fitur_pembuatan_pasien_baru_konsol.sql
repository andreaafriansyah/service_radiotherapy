ALTER TABLE public.person ADD primary_pid integer NULL;
COMMENT ON COLUMN public.person.primary_pid IS 'NOMOR RM PUSAT KONSOLIDASI';

INSERT INTO public.configs_group (cgid, cg_name, cg_urutan) VALUES(28, 'KONSOLIDASI', 28);

INSERT INTO public.configs_rs (confname, "data", description, data_type, is_editable, cgid, is_show, tipe_config) VALUES('url_api_konsol', 'http://192.168.0.11:74/v6_konsol', 'Base URL API Konsolidasi', 'text', true, 28, true, NULL);
INSERT INTO public.configs_rs (confname, "data", description, data_type, is_editable, cgid, is_show, tipe_config) VALUES('user_konsol', 'test', 'Username API Konsolidasi', 'text', true, 28, true, NULL);
INSERT INTO public.configs_rs (confname, "data", description, data_type, is_editable, cgid, is_show, tipe_config) VALUES('pass_konsol', 'test123', 'Password API Konsolidasi', 'text', true, 28, true, NULL);

