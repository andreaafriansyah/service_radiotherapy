BEGIN;
/* JANGAN LUPA RE-INDEX DI BACKUP NYA */
/* ASKEP DATA LIST */
ALTER TABLE public.askep_data_list
  ADD COLUMN locid INTEGER;
COMMENT ON COLUMN public.askep_data_list.locid
IS 'relasi ke order lab. kebutuhan awal adalah untuk LAB PA ketika order insert form';

/* ASKEP DATA LIST BACKUP */
ALTER TABLE public.askep_data_list_backup
  ADD COLUMN locid INTEGER;
COMMENT ON COLUMN public.askep_data_list_backup.locid
IS 'relasi ke order lab. kebutuhan awal adalah untuk LAB PA ketika order insert form';

CREATE INDEX askep_data_list_idx ON public.askep_data_list
  USING btree (locid);
END;
