BEGIN;

TRUNCATE TABLE periode_tarif RESTART IDENTITY CASCADE;

INSERT INTO periode_tarif ( "periode_name", "periode_start", "is_active", "create_id", "modify_id")
VALUES ( 'Periode 1', '2015-01-01 00:00:00', True, 1, 1);

END;