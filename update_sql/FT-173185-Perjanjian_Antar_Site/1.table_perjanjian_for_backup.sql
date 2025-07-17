begin;
ALTER TABLE public.perjanjian_for_backup
  ADD COLUMN from_site VARCHAR;

COMMENT ON COLUMN public.perjanjian_for_backup.from_site
IS 'informasi dari site mana perjanjian ini di daftarkan';

ALTER TABLE public.perjanjian_for_backup
  ADD COLUMN name_user_site VARCHAR;

COMMENT ON COLUMN public.perjanjian_for_backup.name_user_site
IS 'untuk informasi nama user dari site yang mendaftatarkan';
end;
