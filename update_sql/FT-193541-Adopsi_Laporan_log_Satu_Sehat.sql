INSERT INTO list_report_teramedik(nama,keterangan,url,create_id,create_time,modify_id,modify_time,kelompok,is_aktif,status) 
VALUES ('Laporan Log Satu Sehat','Laporan Log Satu Sehat','?mod=report_noheader&cmd=log_satu_sehat',1,'now()',1,'now()',4,'t','new');

CREATE INDEX logsatusehat_idx ON public.logsatusehat
  USING btree (regpid COLLATE pg_catalog."default", created_at);

CREATE INDEX logsatusehat_pid_idx ON public.logsatusehat
  USING btree (pid);