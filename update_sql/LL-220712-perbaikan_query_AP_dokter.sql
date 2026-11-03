-- Penambahan Indexing Di beberapa tabel

ALTER TABLE public.regpatient_insurance ADD CONSTRAINT regpatient_insurance_pk PRIMARY KEY (riid);

CREATE INDEX regpatient_insurance_ifirm_id_idx ON public.regpatient_insurance USING btree (ifirm_id);

CREATE INDEX regpatient_insurance_regpid_idx ON public.regpatient_insurance USING btree (regpid);

CREATE INDEX paket_pasien_regpid_idx ON public.paket_pasien USING btree (regpid);

CREATE INDEX approval_log_create_time_idx ON public.approval_log USING btree (create_time);

CREATE INDEX approval_log_ref_id_idx ON public.approval_log USING btree (ref_id);

CREATE INDEX spb_gudang_kecil_kode_gk_idx ON public.spb_gudang_kecil (kode_gk);

CREATE INDEX spb_gudang_kecil_d_kode_satuan_idx ON public.spb_gudang_kecil_d (kode_satuan);

CREATE INDEX gl_ap_ar_coid_idx ON public.gl_ap_ar USING btree (coid);

CREATE INDEX gl_ap_ar_coaid_idx ON public.gl_ap_ar (coaid);

CREATE INDEX gl_ap_ar_mydate_idx ON public.gl_ap_ar (mydate);

CREATE INDEX gl_ar_ap_jo_bpid_idx ON public.gl_ar_ap_jo (bpid);

CREATE INDEX gl_ar_ap_jo_create_time_idx ON public.gl_ar_ap_jo USING btree (create_time);

CREATE INDEX bill_patient_payment_pay_date_idx ON public.bill_patient_payment (pay_date);

CREATE INDEX approval_log_create_time_idx ON public.approval_log USING btree (create_time);

CREATE INDEX regpatient_insurance_create_time_idx ON public.regpatient_insurance (create_time);