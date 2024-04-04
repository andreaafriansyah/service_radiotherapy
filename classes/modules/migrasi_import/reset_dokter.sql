BEGIN;


ALTER table person DISABLE TRIGGER ALL;
DELETE FROM person WHERE pid NOT IN (0,1);
ALTER table person ENABLE TRIGGER ALL;
SELECT SETVAL('person_pid_seq',1,true);

DELETE FROM web_users WHERE pid NOT IN (0,1);
SELECT SETVAL('web_users_login_id_seq',2,true);

DELETE FROM emp WHERE pid NOT IN (0,1);
SELECT SETVAL('emp_empid_seq',(SELECT MAX(empid) FROM emp),true);

TRUNCATE TABLE doctor_schedule CASCADE;
TRUNCATE TABLE doctor_tarif_visite CASCADE;
TRUNCATE TABLE doctor_unschedule CASCADE;
TRUNCATE TABLE doctor_work_begin CASCADE;
TRUNCATE TABLE emp_schedule CASCADE;
TRUNCATE TABLE formula_soap CASCADE;
TRUNCATE TABLE formula_obat CASCADE;
TRUNCATE TABLE formula_obat_d CASCADE;


END;

