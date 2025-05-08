INSERT INTO configs_rs ("confname", "data", "description", 
"data_type", "is_editable", "cgid", "is_show", "tipe_config")
VALUES 
  (E'base_url_pacs', 
  E'http://10.100.1.24:8080/oviyam/viewer.html', 
  E'Base URL PACS', 
  E'varchar', True, 4, True, NULL);

INSERT INTO configs_rs ("confname", "data", "description", 
"data_type", "is_editable", "cgid", "is_show", "tipe_config")
VALUES 
  (E'server_name_pacs', 
  E'CIBINONG', 
  E'Server Name Pacs, Diisi dengan nama sitenya', 
  E'varchar', True, 4, True, NULL);