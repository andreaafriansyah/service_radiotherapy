BEGIN;
WITH diagnosa_rank AS (
    SELECT 
        pi.regpid,
        pi.icdid,
        pi.create_time,
        rp.pid,
        ROW_NUMBER() OVER (
            PARTITION BY rp.pid, pi.icdid 
            ORDER BY pi.regpid ASC, pi.create_time ASC
        ) as urutan
    FROM patient_icd pi
    JOIN regpatient rp ON pi.regpid = rp.regpid
    WHERE pi.create_time >= '2025-01-01'
)
UPDATE patient_icd
SET kasus = CASE 
                WHEN dr.urutan = 1 THEN 1 -- Pertama kali muncul untuk pasien ini
                ELSE 2                     -- Muncul kedua kali dst
            END
FROM diagnosa_rank dr
WHERE patient_icd.regpid = dr.regpid 
AND patient_icd.icdid = dr.icdid;
COMMIT;
