CREATE TABLE public.mst_type_dept (
	mtdid serial4 NOT NULL,
	type_name varchar NULL
);
COMMENT ON TABLE public.mst_type_dept IS 'LIST TIPE DEPT SATU SEHAT';


INSERT INTO public.mst_type_dept
(type_name)
VALUES('Poliklinik');
INSERT INTO public.mst_type_dept
(type_name)
VALUES('Apotek');
INSERT INTO public.mst_type_dept
(type_name)
VALUES('IGD/UGD');
INSERT INTO public.mst_type_dept
(type_name)
VALUES('Poli Gigi');
INSERT INTO public.mst_type_dept
(type_name)
VALUES('ANC');
INSERT INTO public.mst_type_dept
(type_name)
VALUES('INC');
INSERT INTO public.mst_type_dept
(type_name)
VALUES('PNC');
INSERT INTO public.mst_type_dept
(type_name)
VALUES('Imunisasi');
INSERT INTO public.mst_type_dept
(type_name)
VALUES('Kanker');
INSERT INTO public.mst_type_dept
(type_name)
VALUES('Laboratorium');
INSERT INTO public.mst_type_dept
(type_name)
VALUES('Radiologi');


ALTER TABLE public.department ADD kode_satusehat integer NULL;