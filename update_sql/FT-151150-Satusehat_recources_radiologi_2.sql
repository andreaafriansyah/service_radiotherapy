ALTER TABLE public.radiologi_order ADD kesimpulan text NULL;
COMMENT ON COLUMN public.radiologi_order.kesimpulan IS 'hasil kesimpulan pemeriksaan';

ALTER TABLE public.radiologi_order_for_backup ADD kesimpulan text NULL;
COMMENT ON COLUMN public.radiologi_order_for_backup.kesimpulan IS 'hasil kesimpulan pemeriksaan';