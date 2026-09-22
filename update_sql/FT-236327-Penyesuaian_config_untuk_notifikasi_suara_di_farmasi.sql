begin;
INSERT INTO configs_rs (confname,"data",description,data_type,is_editable,cgid,is_show) VALUES
('notifikasi_farmasi_ip','f','Aktif (t) atau Non Aktif (f) pada notifikasi bunyi transaksi farmasi IP','boolean (f atau t)',true,6,true);

INSERT INTO configs_rs (confname,"data",description,data_type,is_editable,cgid,is_show) VALUES
('notifikasi_farmasi_op','f','Aktif (t) atau Non Aktif (f) pada notifikasi bunyi transaksi farmasi OP','boolean (f atau t)',true,6,true);
end;
