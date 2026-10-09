-- Task    : PF-244500-TC104581-CR_2488_-_Update_Nilai_dan_Perubahan_Level_Approval
-- Dibuat  : 2026-10-09 07:26:12
-- Ket     : Rename deskripsi hak akses menu Approval PO Farmasi (Level 1/2/KA Inst -> Kanit/Asmen/Manager Purchasing)
-- ─────────────────────────────────────────────────────────

-- Backup / cek data sebelum update
SELECT asmid, amid, modname, varname, description, varvalue
FROM appsubmodule
WHERE modname = 'approval_purchasing' AND varname = 'cmd'
  AND varvalue IN ('cmd=list_approval_po&is_log=f&level=1', 'cmd=list_approval_po&is_log=f&level=2', 'cmd=list_approval_po&is_log=f&level=3');

UPDATE appsubmodule SET description = 'Approval PO > Approval Farmasi > Kanit Purchasing'
WHERE modname = 'approval_purchasing' AND varname = 'cmd' AND varvalue = 'cmd=list_approval_po&is_log=f&level=1';

UPDATE appsubmodule SET description = 'Approval PO > Approval Farmasi > Asmen Purchasing Corp'
WHERE modname = 'approval_purchasing' AND varname = 'cmd' AND varvalue = 'cmd=list_approval_po&is_log=f&level=2';

UPDATE appsubmodule SET description = 'Approval PO > Approval Farmasi > Manager Purchasing Corp'
WHERE modname = 'approval_purchasing' AND varname = 'cmd' AND varvalue = 'cmd=list_approval_po&is_log=f&level=3';
