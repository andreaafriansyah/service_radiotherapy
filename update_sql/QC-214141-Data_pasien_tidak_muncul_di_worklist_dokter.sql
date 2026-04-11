BEGIN;
UPDATE regpatient SET dsid = 5981 WHERE regpid = 878585;
UPDATE regpatient_sequence SET dsid = 5981 WHERE regpid = 878585;
END;
