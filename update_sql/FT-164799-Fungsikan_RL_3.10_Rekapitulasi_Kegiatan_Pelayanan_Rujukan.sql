ALTER TABLE public.regpatient ADD diterima_kembali bool DEFAULT false NULL;
COMMENT ON COLUMN public.regpatient.diterima_kembali IS 'rujuk diterima kembali';
