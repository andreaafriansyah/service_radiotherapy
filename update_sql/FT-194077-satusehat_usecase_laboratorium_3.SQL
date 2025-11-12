ALTER TABLE public.laboratory_order_chem_detail ADD ssid int4 NULL;
COMMENT ON COLUMN public.laboratory_order_chem_detail.ssid IS 'SNOMED CT Speciment (kebutuhan satusehat)';
ALTER TABLE public.laboratory_order_chem_detail ADD scmid int4 NULL;
COMMENT ON COLUMN public.laboratory_order_chem_detail.scmid IS 'SNOMED CT Collect Method (kebutuhan satusehat)';
ALTER TABLE public.laboratory_order_chem_detail ADD flag varchar NULL;
COMMENT ON COLUMN public.laboratory_order_chem_detail.flag IS 'HL7 Interpretation (kebutuhan satusehat)';
ALTER TABLE public.laboratory_order_chem_detail ADD specimen_ss_id varchar NULL;
COMMENT ON COLUMN public.laboratory_order_chem_detail.specimen_ss_id IS 'flaging specimen id (kebutuhan satusehat)
reference dari lodid + ''-S''';

ALTER TABLE public.laboratory_order_chem_detail ADD CONSTRAINT lab_detail_speciment_fk FOREIGN KEY (ssid) REFERENCES public.snomedct_speciment(ssid) ON DELETE CASCADE ON UPDATE CASCADE;
ALTER TABLE public.laboratory_order_chem_detail ADD CONSTRAINT lab_detail_collect_method_fk FOREIGN KEY (scmid) REFERENCES public.snomedct_collect_method(scmid) ON DELETE CASCADE ON UPDATE CASCADE;

ALTER TABLE public.laboratory_order_chem_detail_for_backup ADD ssid int4 NULL;
COMMENT ON COLUMN public.laboratory_order_chem_detail_for_backup.ssid IS 'SNOMED CT Speciment (kebutuhan satusehat)';
ALTER TABLE public.laboratory_order_chem_detail_for_backup ADD scmid int4 NULL;
COMMENT ON COLUMN public.laboratory_order_chem_detail_for_backup.scmid IS 'SNOMED CT Collect Method (kebutuhan satusehat)';
ALTER TABLE public.laboratory_order_chem_detail_for_backup ADD flag varchar NULL;
COMMENT ON COLUMN public.laboratory_order_chem_detail_for_backup.flag IS 'HL7 Interpretation (kebutuhan satusehat)';
ALTER TABLE public.laboratory_order_chem_detail_for_backup ADD specimen_ss_id varchar NULL;
COMMENT ON COLUMN public.laboratory_order_chem_detail_for_backup.specimen_ss_id IS 'flaging specimen id (kebutuhan satusehat)
reference dari lodid + ''-S''';


ALTER TABLE public.laboratory_order_chem ADD type_conclusion varchar NULL;
COMMENT ON COLUMN public.laboratory_order_chem.type_conclusion IS 'value: snomed-ct, loinc, hl7, text';
ALTER TABLE public.laboratory_order_chem_for_backup ADD type_conclusion varchar NULL;
COMMENT ON COLUMN public.laboratory_order_chem_for_backup.type_conclusion IS 'value: snomed-ct, loinc, hl7, text';
ALTER TABLE public.laboratory_order_chem ADD hl7_category varchar NULL;
COMMENT ON COLUMN public.laboratory_order_chem.hl7_category IS 'kategori hl7 (kebutuhan satusehat)';
ALTER TABLE public.laboratory_order_chem_for_backup ADD hl7_category varchar NULL;
COMMENT ON COLUMN public.laboratory_order_chem_for_backup.hl7_category IS 'kategori hl7 (kebutuhan satusehat)';

ALTER TABLE public.temp_soap_data ADD other_data varchar NULL;
COMMENT ON COLUMN public.temp_soap_data.other_data IS 'jika tipe lab, field ini adalah conclucion';

DROP TABLE laboratory_order_chem_snomedct_speciment
DROP TABLE laboratory_order_chem_snomedct_conclusion