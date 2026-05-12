INSERT INTO configs_rs (confname, data, description, data_type, is_editable, cgid, is_show) VALUES
('use_hamster', 't', 'Flagging Bridging Hamster', 'boolean', '1', 4, '1');

INSERT INTO configs_rs (confname, data, description, data_type, is_editable, cgid, is_show) VALUES
('url_api_hamster', 'http://192.168.0.13/', 'URL API Bridging Hamster', 'url', '1', 4, '1');

CREATE TABLE public.api_hamster_log (
  id SERIAL,
  endpoint VARCHAR NOT NULL,
  data JSONB NOT NULL,
  status CHAR(1) NOT NULL,
  last_executed TIMESTAMP WITHOUT TIME ZONE,
  created_by INTEGER NOT NULL,
  created_at TIMESTAMP WITHOUT TIME ZONE NOT NULL,
  log_response TEXT,
  CONSTRAINT api_log_pk_2 PRIMARY KEY(id)
) 
WITH (oids = false);

CREATE INDEX idx_api_log_created_at_2 ON public.api_hamster_log
  USING btree (created_at DESC);