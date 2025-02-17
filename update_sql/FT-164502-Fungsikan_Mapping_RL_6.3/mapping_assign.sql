CREATE TABLE public.rl_mapping_assign (
	rtmid int4 NOT NULL,
	base_id int4 NOT NULL,
	rdmid int4 NOT NULL,
	CONSTRAINT rl_mapping_assign_pkey PRIMARY KEY (rtmid, base_id),
	CONSTRAINT rl_mapping_assign_rl_type_mapping_fk FOREIGN KEY (rtmid) REFERENCES public.rl_type_mapping(rtmid) ON DELETE CASCADE ON UPDATE CASCADE,
	CONSTRAINT rl_mapping_assign_rl_data_mapping_fk FOREIGN KEY (rdmid) REFERENCES public.rl_data_mapping(rdmid) ON DELETE CASCADE ON UPDATE CASCADE
);
COMMENT ON TABLE public.rl_mapping_assign IS 'mapping RL 6.3';