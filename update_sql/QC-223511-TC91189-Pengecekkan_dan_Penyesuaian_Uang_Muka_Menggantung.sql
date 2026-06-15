INSERT INTO public.bill_patient_payback
(bppid, pid, payback_date, payback_by, amount, ket, create_id, create_time, is_acc_done, bpayid, coaid, transfer_form, account_no, an, pay_type, cc_status, id_setor, deposit_type, nama_penerima)
VALUES(1616, 161686, '2026-06-10 18:15:50.385', -171, 39000000.00, 'REFUND DP BATAL TINDAKAN OPERASI', -171, '2026-06-10 18:15:50.385', false, NULL, 6217, NULL, '708679333100', 'ERNEST KAWANNI', '3', NULL, NULL, 'regular', 'ERNEST KAWANNI');

INSERT INTO public.bill_patient_deposit
(bpdid, coaid, amount, deposit_date, description, modify_id, modify_time, create_id, create_time, pid, is_taken, gmtid, cc_number, cc_id, is_acc_done, batch_num, auth_num, is_notall, cc_status, pay_type, transfer_from, account_no, an, id_setor, deposit_type)
VALUES(5622, NULL, 39000000.00, '2026-06-09 20:06:06.640', 'dp rawat inap a/n alvin kawanni mr 00161686', -265, '2026-06-09 20:06:06.640', -265, '2026-06-09 20:06:06.640', 161686, false, NULL, '7237', 2284, false, '000652', '-', false, '1', 2, NULL, NULL, NULL, NULL, 1);
