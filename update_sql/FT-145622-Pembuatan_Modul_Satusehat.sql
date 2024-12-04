-- Auto-generated SQL script #202408271046
INSERT INTO public.appmenu (apmid,title,description,url,imgurl,urutan,is_show)
	VALUES (57,'Satusehat','Modul Satusehat','?mod=satusehat_index','satusehat.jpg',57,true);

-- Auto-generated SQL script #202408271043
INSERT INTO public.appmenu_paket (apmid,title,addon)
	VALUES (57,'Satusehat',false);

-- Auto-generated SQL script #202408271147
UPDATE public.appmenu
	SET urutan=29
	WHERE apmid=38;
UPDATE public.appmenu
	SET urutan=30
	WHERE apmid=51;
UPDATE public.appmenu
	SET urutan=31
	WHERE apmid=52;
UPDATE public.appmenu
	SET urutan=32
	WHERE apmid=48;
UPDATE public.appmenu
	SET urutan=28
	WHERE apmid=57;

-- Auto-generated SQL script #202408271338
INSERT INTO public.configs_rs (confname,"data",description,data_type,cgid,tipe_config)
	VALUES ('satusehat_versi','1','Versi Satusehat','string',23,'satusehat');
