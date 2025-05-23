-- public.esign_document definition
CREATE TABLE public.esign_document (
	edid serial4 NOT NULL,
	reff_id int4 NULL,
	regpid int4 NULL,
	title varchar NULL,
	filename varchar NULL,
	pdf_location_original varchar NULL,
	pdf_location_provider varchar NULL,
	pdf_location_final varchar NULL,
	"source" varchar NULL,
	status int4 NULL,
	"data" jsonb NULL,
	create_id int4 NULL,
	create_time timestamp DEFAULT now() NULL,
	latest_upload_time timestamp DEFAULT now() NULL,
	latest_download_time timestamp DEFAULT now() NULL,
	CONSTRAINT esign_document_pk PRIMARY KEY (edid)
);
CREATE INDEX esign_document_reff_id_idx ON public.esign_document USING btree (reff_id);
CREATE INDEX esign_document_regpid_idx ON public.esign_document USING btree (regpid);

-- Permissions
ALTER TABLE public.esign_document OWNER TO terakorp;
GRANT ALL ON TABLE public.esign_document TO terakorp;


-- public.esign_document foreign keys
ALTER TABLE public.esign_document ADD CONSTRAINT esign_document_regpatient_fk FOREIGN KEY (regpid) REFERENCES public.regpatient(regpid);


-- public.esign_document_signer definition
CREATE TABLE public.esign_document_signer (
	edsid serial4 NOT NULL,
	edid int4 NULL,
	pid int4 NULL,
	esign_name varchar NULL,
	signature_text varchar NULL,
	signature_data jsonb NULL,
	coordinate jsonb NULL,
	order_id varchar NULL,
	signer_status int4 NULL,
	erid int4 NULL,
	"data" jsonb NULL,
	signed_time timestamp DEFAULT now() NULL,
	sign_url varchar NULL,
	CONSTRAINT esign_document_signer_pk PRIMARY KEY (edsid)
);
CREATE INDEX esign_document_signer_edid_idx ON public.esign_document_signer USING btree (edid);
CREATE INDEX esign_document_signer_erid_idx ON public.esign_document_signer USING btree (erid);
CREATE INDEX esign_document_signer_pid_idx ON public.esign_document_signer USING btree (pid);

-- Permissions
ALTER TABLE public.esign_document_signer OWNER TO terakorp;
GRANT ALL ON TABLE public.esign_document_signer TO terakorp;


-- public.esign_document_signer foreign keys
ALTER TABLE public.esign_document_signer ADD CONSTRAINT esign_document_signer_esign_document_fk FOREIGN KEY (edid) REFERENCES public.esign_document(edid) ON DELETE CASCADE ON UPDATE CASCADE;
ALTER TABLE public.esign_document_signer ADD CONSTRAINT esign_document_signer_esign_request_fk FOREIGN KEY (erid) REFERENCES public.esign_request(erid) ON DELETE CASCADE ON UPDATE CASCADE;
ALTER TABLE public.esign_document_signer ADD CONSTRAINT esign_document_signer_person_fk FOREIGN KEY (pid) REFERENCES public.person(pid);
