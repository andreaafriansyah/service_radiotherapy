ALTER TABLE public.laboratory_bridging_order_chem_detail ADD authorize_dt varchar(14) NULL;
ALTER TABLE public.laboratory_bridging_order_chem_detail ALTER COLUMN authorize_dt SET STORAGE EXTENDED;

ALTER TABLE public.laboratory_bridging_order_chem_detail ADD estimasi varchar(6) NULL;
ALTER TABLE public.laboratory_bridging_order_chem_detail ALTER COLUMN estimasi SET STORAGE EXTENDED;

-- DROP FUNCTION public.faiud_laboratory_bridging_order_chem_detail();

CREATE OR REPLACE FUNCTION public.faiud_laboratory_bridging_order_chem_detail()
 RETURNS trigger
 LANGUAGE plpgsql
AS $function$
DECLARE message TEXT;
BEGIN
	IF NEW.specimen_dt <> OLD.specimen_dt OR NEW.validate_on <> OLD.validate_on OR NEW.authorize_dt <> OLD.authorize_dt OR NEW.estimasi <> OLD.estimasi THEN
		SELECT into message row_to_json(x)::text AS DATA
		FROM (
			SELECT a.locid, TO_CHAR(TO_TIMESTAMP(MIN(c.specimen_dt), 'YYYYMMDDHH24MISS'), 'HH24:MI') AS sampel_diterima,
			  NULL AS estimasi_selesai,
			  TO_CHAR(TO_TIMESTAMP(MAX(c.authorize_dt), 'YYYYMMDDHH24MISS'), 'HH24:MI') AS realisasi_hasil_selesai,
			  (SUM((CASE
			    WHEN c.authorize_dt IS NOT NULL THEN 3
			    WHEN c.validate_on IS NOT NULL THEN 2
			    WHEN c.specimen_dt IS NOT NULL THEN 1
			  END) / 3.00 * 100.00) / COUNT(c.id))::numeric(14,0) AS progress, b.id
			FROM laboratory_order_chem a
			LEFT JOIN laboratory_bridging_order_chem b ON a.locid::text = b.ono
			LEFT JOIN laboratory_bridging_order_chem_detail c ON b.ono = c.ono
			WHERE locid::text = NEW.ono
			GROUP BY a.locid, b.id
		) x;

		PERFORM pg_notify('socket_pg_notification', message);
	END IF;

	RETURN NEW;
END;
$function$
;

-- Permissions

ALTER FUNCTION public.faiud_laboratory_bridging_order_chem_detail() OWNER TO terakorp;
GRANT ALL ON FUNCTION public.faiud_laboratory_bridging_order_chem_detail() TO public;
GRANT ALL ON FUNCTION public.faiud_laboratory_bridging_order_chem_detail() TO terakorp;

CREATE TRIGGER tfaiud_laboratory_bridging_order_chem_detail AFTER
INSERT
    OR
DELETE
    OR
UPDATE
    ON
    public.laboratory_bridging_order_chem_detail FOR EACH ROW EXECUTE PROCEDURE faiud_laboratory_bridging_order_chem_detail()
