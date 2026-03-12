begin;
ALTER TABLE public.person
  ADD COLUMN deposit_paket NUMERIC(14,2) DEFAULT 0 NOT NULL;
rollback;
