CREATE INDEX approval_proses_d_kode_brg_idx ON public.approval_proses_d (kode_brg);
CREATE INDEX approval_proses_d_apid_idx ON public.approval_proses_d (apid);
CREATE INDEX approval_proses_d_nomorpr_d_idx ON public.approval_proses_d (nomorpr_d);

CREATE INDEX spb_gudang_kecil_d_kode_spbgk_d_idx ON public.spb_gudang_kecil_d (kode_spbgk_d);

CREATE INDEX spb_gudang_kecil_is_inpatient_idx ON public.spb_gudang_kecil (is_inpatient);

CREATE INDEX spb_gudang_besar_is_inpatient_idx ON public.spb_gudang_besar (is_inpatient);
CREATE INDEX spb_gudang_besar_is_reject_idx ON public.spb_gudang_besar (is_reject);

