<?
	/*
	--------------------------------------
	Author     : luki <luki@karet.org>
	Description: Konfigurasi Utama Penting
	--------------------------------------
	*/

	if (!defined("KCFG_LOADED")) die("config not loaded");

        /* ----- [database] ----- */
        $kcfg['dbhost'] = "10.3.1.26";
        $kcfg['dbtype'] = "postgres7";
        $kcfg['dbuser'] = "terakorp";
        $kcfg['dbpass'] = "c!k@rangDB#2024";

        //luki: kode_brg jadi varchar
        $kcfg['dbname'] = "db_sentra_cikarang_migrasi";
        $kcfg['dbport'] = "5432";

	/*-------[databse mirroring]---------*/
	$kcfg['is_mirroring'] = "no"; //yes untuk aktivasi, no untuk non aktif
	$kcfg['dbhost2'] = "10.3.1.26";
                                $kcfg['dbtype2'] = "postgres7";
                                $kcfg['dbuser2'] = "terakorp";
                                $kcfg['dbpass2'] = "c!k@rangDataB4$e#2024";
        $kcfg['dbname2'] = "db_sentra_cikarang_migrasi";
        $kcfg['dbport2'] = "5432";
	

	/* ----- [tables] ----- */
	$kcfg['table']['TABSESSION']  = "sessions";
	$kcfg['table']['configs']     = "configs";
	$kcfg['table']['web_users']   = "web_users";
	$kcfg['table']['person']      = "person";
	$kcfg['table']['emp']         = "emp";
	$kcfg['table']['emp_sec']     = "emp_sec";
?>
