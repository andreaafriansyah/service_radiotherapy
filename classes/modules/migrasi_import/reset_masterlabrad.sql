BEGIN;




TRUNCATE TABLE laboratory_param CASCADE;

TRUNCATE TABLE lab_paramgroup CASCADE;

TRUNCATE TABLE laboratory_tarif CASCADE;
TRUNCATE TABLE lab_print_history CASCADE;


TRUNCATE TABLE radiologi_setup CASCADE;


TRUNCATE TABLE radiologi_group CASCADE;


TRUNCATE TABLE radiologi_tarif CASCADE;

TRUNCATE TABLE 
rad_print_history CASCADE;


END;
