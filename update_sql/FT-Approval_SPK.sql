CREATE TABLE public.approval_spk (
  asid SERIAL,
  sjsid INTEGER,
  status INTEGER,
  status_changed_by INTEGER,
  reject_desc TEXT,
  status_changed_on TIMESTAMP WITHOUT TIME ZONE,
  level INTEGER,
  CONSTRAINT approval_spk_pkey PRIMARY KEY(asid)
) 
WITH (oids = false);

COMMENT ON COLUMN public.approval_spk.level
IS '1 : Pur. Unit
2 : Ka. Div Keu
3 : Pur. Corp Asmen
4 : Pur. Corp Man';


INSERT INTO appsubmodule (amid, modname, varname,description, varvalue) VALUES
(21, 'approval_purchasing', 'cmd', 'Approval SPK > Purchasing Unit', 'cmd=list_approval_spk&level=1'),
(21, 'approval_purchasing', 'cmd', 'Approval SPK > Ka. Divisi Keuangan', 'cmd=list_approval_spk&level=2'),
(21, 'approval_purchasing', 'cmd', 'Approval SPK > Purchasing Corporate Asmen', 'cmd=list_approval_spk&level=3'),
(21, 'approval_purchasing', 'cmd', 'Approval SPK > Purchasing Corporate Manajer', 'cmd=list_approval_spk&level=4'),
(21, 'purchasing', 'cmd', 'Approval SPK > Purchasing Unit > Proses', 'cmd=approval_spk_act&level=1'),
(21, 'purchasing', 'cmd', 'Approval SPK > Ka. Divisi Keuangan > Proses', 'cmd=approval_spk_act&level=2'),
(21, 'purchasing', 'cmd', 'Approval SPK > Purchasing Corporate Asmen > Proses', 'cmd=approval_spk_act&level=3'),
(21, 'purchasing', 'cmd', 'Approval SPK > Purchasing Corporate Manajer > Proses', 'cmd=approval_spk_act&level=4');

INSERT INTO configs_rs (confname, data, description, data_type, is_editable, cgid, is_show) VALUES
('approval_spk_date', '24-07-2025', 'Tanggal Berlaku Penyesuaian Approval SPK', 'date', '1', 4, '1');
