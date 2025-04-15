INSERT INTO list_report_teramedik ("nama", "keterangan", "url", "create_id", 
"kelompok", "is_aktif", "status")
VALUES 
  (E'Laporan Utilitas Ventilator', E'Laporan Utilitas Ventilator', 
  E'?mod=report_pop&cmd=lap_utilitas_ventilator', 1,  
  4, True, E'new');

INSERT INTO configs_rs ("confname", "data", "description", 
"data_type", "is_editable", "cgid", "is_show", "tipe_config")
VALUES 
  (E'id_ventilator', E'275,276', 
  E'ID Tindakan yang termasuk dalam Ventilator', 
  E'varchar (ex. 275,276)', True, 4, True, NULL);