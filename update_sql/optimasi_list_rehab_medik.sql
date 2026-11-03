CREATE INDEX rehab_jangmed_order_regpid_idx ON public.rehab_jangmed_order (regpid);
CREATE INDEX rehab_jangmed_order_tgl_order_idx ON public.rehab_jangmed_order (tgl_order);
CREATE INDEX rehab_jangmed_order_did_idx ON public.rehab_jangmed_order (did);
CREATE INDEX rehab_jangmed_order_is_finished_idx ON public.rehab_jangmed_order (is_finished);
CREATE INDEX rehab_jangmed_order_status_idx ON public.rehab_jangmed_order (status);
CREATE INDEX rehab_medik_tindakan_list_tgl_tindakan_idx ON public.rehab_medik_tindakan_list (tgl_tindakan);
CREATE INDEX rehab_medik_tindakan_list_jmid_idx ON public.rehab_medik_tindakan_list (jmid);
