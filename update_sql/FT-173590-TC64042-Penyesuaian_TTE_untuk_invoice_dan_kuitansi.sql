INSERT INTO public.configs_rs
(confname, "data", description, data_type, is_editable, cgid, is_show, tipe_config)
VALUES('privy_exclude_pasien_billing_op', 't', 'Config untuk mengecualikan pasien pada penandatanganan elektronik di printout Billing Rawat Jalan', 'boolean (f atau t)', true, 1, true, NULL);
INSERT INTO public.configs_rs
(confname, "data", description, data_type, is_editable, cgid, is_show, tipe_config)
VALUES('privy_exclude_pasien_billing_ip', 't', 'Config untuk mengecualikan pasien pada penandatanganan elektronik di printout Billing Rawat Jalan', 'boolean (f atau t)', true, 1, true, NULL);

INSERT INTO public.configs_rs
(confname, "data", description, data_type, is_editable, cgid, is_show, tipe_config)
VALUES('privy_exclude_pasien_kwitansi_ip', 't', 'Config untuk mengecualikan pasien pada penandatanganan elektronik di printout Kwitansi Billing Rawat Jalan', 'boolean (f atau t)', true, 1, true, NULL);
INSERT INTO public.configs_rs
(confname, "data", description, data_type, is_editable, cgid, is_show, tipe_config)
VALUES('privy_exclude_pasien_kwitansi_op', 't', 'Config untuk mengecualikan pasien pada penandatanganan elektronik di printout Kwitansi Billing Rawat Inap', 'boolean (f atau t)', true, 1, true, NULL);
