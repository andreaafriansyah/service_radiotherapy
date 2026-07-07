begin;
ALTER TABLE public.spb_gudang_besar_d
  ADD COLUMN gltid BIGINT;

COMMENT ON COLUMN public.spb_gudang_besar_d.gltid
IS 'ini gltid jurnal selisih jika ada perubahan harga di PO untuk AP Konsinyasi.
karena di sentra untuk AP Konsinyasi itu bikin PO dulu.
PF-210729-TC84355.';

ALTER TABLE public.spb_gudang_besar_d_backup
  ADD COLUMN gltid BIGINT;

COMMENT ON COLUMN public.spb_gudang_besar_d_backup.gltid
IS 'ini gltid jurnal selisih jika ada perubahan harga di PO untuk AP Konsinyasi.
karena di sentra untuk AP Konsinyasi itu bikin PO dulu.
PF-210729-TC84355.';
end;
