ALTER TABLE public.mom_child ADD metode_kanguru bool DEFAULT false NULL;
ALTER TABLE public.mom_child ADD imd bool DEFAULT false NULL;
COMMENT ON COLUMN public.mom_child.imd IS 'Inisiasi Menyusu Dini';

ALTER TABLE public.mom_child ADD komplikasi_bayi int4 NULL;
COMMENT ON COLUMN public.mom_child.komplikasi_bayi IS '1 = Asfiksia
2 = Trauma Kelahiran
3 = BBLR
4 = Tetanus Neonatorum
5 = Kelainan Bawaan
6 = Covid-19
7 = Infeksi / Sepsis
8 = Komplikasi lainnya';
ALTER TABLE public.mom_child ADD lahir_mati int4 NULL;
COMMENT ON COLUMN public.mom_child.lahir_mati IS '1 = Antepartum
2 = Intrapartum';