begin;
ALTER TABLE public.mst_barang
  ADD COLUMN is_rutin BOOLEAN DEFAULT false;

COMMENT ON COLUMN public.mst_barang.is_rutin
IS 'Kebutuhan API PR portal
Hanya untuk logistik';
end;
