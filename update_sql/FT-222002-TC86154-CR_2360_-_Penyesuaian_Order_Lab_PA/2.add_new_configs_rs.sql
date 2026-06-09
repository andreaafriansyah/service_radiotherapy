begin;
INSERT INTO configs_rs (
    confname,
    data,
    description,
    data_type,
    is_editable,
    cgid,
    is_show,
    tipe_config
) VALUES (
    'lpgids_mandatory_order_lab_pa',
    '203,190,200',
    'ID Paramter Group untuk inputan mandatory pada saat order penunjang LAB PA',
    'string',
    TRUE,
    4,
    TRUE,
    NULL
);
end;
