-- RG-254080-hide_si_management[AI] START
-- Hide menu "SI Management" (apmid 48, url ?mod=dash_popup) dari menu utama.
-- File modul terkait (dash.php, layout/dash_*.xml, classes/modules/dash_/, templates/default/dash_*.html) sudah dihapus.
-- Backup kondisi awal: update_sql/RG-254080-hide_si_management_backup.sql
BEGIN;

UPDATE appmenu SET is_show = 'f' WHERE apmid = 48;

END;
-- RG-254080-hide_si_management[AI] END
