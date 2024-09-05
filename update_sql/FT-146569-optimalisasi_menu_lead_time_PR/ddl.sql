CREATE INDEX spb_gudang_kecil_d_kode_spbgk_d_idx ON public.spb_gudang_kecil_d USING btree (kode_spbgk_d);

CREATE INDEX spb_gudang_kecil_is_purchase_idx ON public.spb_gudang_kecil USING btree (is_purchase);
CREATE INDEX spb_gudang_kecil_create_time_idx ON public.spb_gudang_kecil USING btree (create_time);

CREATE INDEX spb_gudang_besar_d_nomorpr_d_idx ON public.spb_gudang_besar_d USING btree (nomorpr_d);

CREATE INDEX gl_transdetail_gttid_idx ON public.gl_transdetail USING btree (gttid);

CREATE INDEX gl_trans_idx_gttid ON public.gl_trans USING btree (gttid);
CREATE INDEX gl_trans_reff_name_idx ON public.gl_trans USING btree (reff_name);

CREATE INDEX approval_proses_d_apidd_app_type_left_idx ON public.approval_proses_d USING btree (LEFT(apidd_app_type, LENGTH(apidd_app_type) - 1));
