<?
/*
------------------------------------
Author     : luki <luki@karet.org>
Description: Konfigurasi Utama
------------------------------------
*/

///tambahan script sql injection
require('/data/teramedikv5/sql_safe.php');
//
define("KCFG_LOADED",TRUE);
unset($kcfg);
$SERVER_NAME = $_SERVER['SERVER_NAME'];

///* ----- [system] ----- */ // dir ending with "/"

$kcfg['relpath'] = "/pelatihan/";
$kcfg['url']     = "http://{$SERVER_NAME}{$kcfg['relpath']}"; //base url

$kcfg['basedir'] = "/data/teramedikv5/pelatihan/";

$kcfg['tmp_dir'] = "/tmp/"; //please set this correctly
$kcfg['expire_time'] = "900"; //expire registration to 15 minutes

//query timeout in milisecond (default 10 minute)
$kcfg['statement_timeout'] = 1000 * 60 * 10;

//cmd to print
//$kcfg['print_tracer_cmd'] = "cat %s|html2text|smbclient //192.168.0.15/starnx-1 terakorp -U Administrator -W labs -c 'print -'";
//$kcfg['print_tracer_cmd'] = "cat %s|smbclient //192.168.1.90/tracer terakorp  -U Administrator -c 'print -' ";
#$kcfg['print_tracer_cmd'] = "cat %s | lp -d hplj";
$kcfg['print_tracer_cmd'] = "lp -o scaling=120 %s -d hplj";
//$kcfg['print_tracer_cmd'] = "/bin/echo %s";
#$kcfg['print_tracer_resep_cmd'] = "cat %s|lp -o scaling 120 %s -d farmasi ";
$kcfg['print_tracer_resep_cmd'] = "lp -o scaling=110 %s -d farmasi ";
//$kcfg['print_tracer_cmd'] = "cat %s|html2text|lpr -l -P TRACER";
//$kcfg['print_bill_cmd'] = "cat %s|html2text -nobs -width 50|lpr -l -P edimaxport%s";

// AUTOPRINT APM
$kcfg['10.2.15.12']['label'] = "label-apm1";
$kcfg['10.2.15.12']['sep'] = "sep-apm1";
$kcfg['10.2.15.57']['label'] = "label-apm2";
$kcfg['10.2.15.57']['sep'] = "sep-apm2";
$kcfg['10.2.15.51']['label'] = "label-apm3";
$kcfg['10.2.15.51']['sep'] = "sep-apm3";
$kcfg['192.168.10.3']['label'] = "label-apm4";
$kcfg['192.168.10.3']['sep'] = "sep-apm4";

# AUTOPRINT ETIKET
## FARMASI RAWAT INAP
$kcfg['etiket']['ip']['10.2.9.22'] = '10.2.15.91';
$kcfg['etiket']['ip']['10.2.9.21'] = '10.2.15.91';
$kcfg['etiket']['10.2.15.91']['biru'] = "TSC TE210 biru";
$kcfg['etiket']['10.2.15.91']['putih'] = "TSC TE210 putih";
## FARMASI PRIORITAS
$kcfg['etiket']['ip']['10.2.9.16'] = '10.2.10.226';
$kcfg['etiket']['ip']['10.2.9.19'] = '10.2.10.226';
$kcfg['etiket']['10.2.10.226']['biru'] = "ETIKETLABELBIRUU";
$kcfg['etiket']['10.2.10.226']['putih'] = "ETIKETLABELPUTIHH";
## FARMASI BPJS
$kcfg['etiket']['ip']['10.2.9.9'] = '10.2.8.96';
$kcfg['etiket']['ip']['10.2.9.10'] = '10.2.8.96';
$kcfg['etiket']['ip']['10.2.9.18'] = '10.2.8.96';
$kcfg['etiket']['ip']['10.2.8.25'] = '10.2.8.96';
$kcfg['etiket']['ip']['10.2.9.8'] = '10.2.8.96';
$kcfg['etiket']['ip']['10.2.8.76'] = '10.2.8.96';
$kcfg['etiket']['ip']['10.2.9.6'] = '10.2.8.96';
$kcfg['etiket']['ip']['10.2.9.17'] = '10.2.8.96';
$kcfg['etiket']['ip']['10.2.9.7'] = '10.2.8.96';
$kcfg['etiket']['ip']['10.2.9.5'] = '10.2.8.96';
$kcfg['etiket']['10.2.8.96']['biru'] = "TSC E BIRUUU";
$kcfg['etiket']['10.2.8.96']['putih'] = "TSC TE210 PUTIHHHH";

/////$kcfg['print_tracer_cmd'] = '/usr/bin/wget -t2 --connect-timeout=2 -q -O /dev/null "http://192.168.16.25/print.php?%s"';
////$kcfg['print_tracer_label_cmd'] = '/usr/bin/wget -O /dev/null "http://192.168.16.25/print_label.php?%s"';
//////$kcfg['print_tracer_resep_cmd'] = '/usr/bin/wget -t2 --connect-timeout=2 -q -O /dev/null "http://192.168.19.104/print.php?resep=%s"';
/////$kcfg['print_resep_elektronik_rj'] = '/usr/bin/wget -t2 --connect-timeout=2 -q -O /dev/null "http://192.168.19.104/print_re.php?resep=%s"';
/////$kcfg['print_tracer_resep_ri_cmd'] = '/usr/bin/wget -t2 --connect-timeout=2 -q -O /dev/null "http://192.168.19.121/print.php?resep=%s"';

// PRINT server command source
  #port         $ IP_ADDRESS
$kcfg['edimaxport1'] = array("192.168.0.116","192.168.0.XXX");
$kcfg['edimaxport2'] = array("192.168.0.xxx","192.168.0.XXX");
$kcfg['edimaxport3'] = array("192.168.0.XXX","192.168.0.XXX");
$kcfg['lama_periksa'] = 7; //lama periksa oleh dokter perpasien (menit)
$kcfg['plasma'] = 3; //banyaknya antrian pasien/dokter di layar plasma
$kcfg['numround'] = 100; //batas pembulatan numeric

# SETINGAN UNTUK PENGELOMPOKAN TINDAKAN (teraMedik only !), #########################
# Diambil dari table poly_tdk_sub
# Harus dirubah jika ada perubahan pada table poly_tdk_sub
$kcfg['ptsid_anasthesi']  = 105;  //Anasthesy
$kcfg['ptsid_anak']       = 24;    //Anak / Pediatric
$kcfg['ptsid_visite']       = 106;    //Anak / Pediatric

//DID OPTIK ambil did dari departemen(RSDH ONLY!)
$kcfg['did_optik']       = "9,303,307"; //Poli Mata (Pagi),Optik,Poli Mata (Sore)

//change this if U need
$kcfg['adminpage'] = $kcfg['url'] . "webadmin/index.php";
$kcfg['url_dokter'] . "webadmin/index5.php";
$kcfg['maincfg'] = $kcfg['basedir'] . "config/main.inc.php";             //secured config file location
require_once($kcfg['maincfg']);

/* ----- [template] ----- */
$kcfg['template']     = "default";          //template yang dipakai
$_SESSION['template'] =& $kcfg['template'];

/* ----- [session] ----- */
$kcfg['sess_expiry']    = 60*60*120;           //expiry in seconds;     60*60*12 = dua belas jam
$kcfg['sess_name']      = "SMHG_CIKARANG_PELATIHAN";
/* ----- [application] ----- */
$ADODB_FETCH_MODE    = ADODB_FETCH_ASSOC;
$kcfg['soft_error']  = false; //set true untuk tidak langsung die saat error!
$kcfg['debug_level'] = 1; //set 0 untuk production use!
$kcfg['maxnum']      = 20; //max num for prev - next
$kcfg['maxnum2']      = 5; //max num for prev - next
$kcfg['language']    = "id";

/*-------[ data dibawah ini tidak harus dirubah ]----------*/
$kcfg['dir_photo']  = $kcfg['basedir'] . "photo/"; //Direktori untuk upload photo pasien
define("KCFG_URL" , '');
define("KCFG_BASEDIR" , $kcfg['basedir']);
define("KCFG_CLASSDIR", $kcfg['basedir'] . "classes/");
define("KCFG_TPLDIR"  , $kcfg['basedir'] . "templates/");
define("KCFG_LAYOUTDIR" , $kcfg['basedir'] . "layout/");
define("KCFG_LANGDIR" , $kcfg['basedir'] . "lang/");
define("KCFG_CACHEDIR" , $kcfg['basedir'] . "cache/");
$kcfg['enable_chat'] = FALSE; //

global $ADODB_CACHE_DIR;
$ADODB_CACHE_DIR=KCFG_CACHEDIR;
$kcfg['backh']     = "<a href='javascript:history.go(-1);'>BACK</a>";
//format tanggal
$kcfg['dayname']   = array("Minggu","Senin","Selasa","Rabu","Kamis","Jum'at","Sabtu");
$kcfg['monthname'] = array("none", "Januari", "Februari", "Maret","April","Mei","Juni","Juli", "Agustus","September","Oktober","Nopember","Desember");

$kcfg['listmenu'] = array("Rawat Inap"        =>"main.php?mod=patient_admit&tipe=0&is_perj='+is_perj+'&pid='+pid+'&poid='+poid+'", 
                          "Poliklinik"        =>"main.php?mod=patient_admit&tipe=1&is_perj='+is_perj+'&pid='+pid+'&pop_jadwal=yes", 
                          "IGD"                 =>"main.php?mod=patient_admit_ugd&cmd=admit_ugd&is_perj='+is_perj+'&pid='+pid+'", 
                          "One Day Care (ODC)"  =>"main.php?mod=patient_admit_odc&tipe=7&cmd=admit_odc&is_perj='+is_perj+'&pid='+pid+'&poid='+poid+'",
                          "Laboratorium"      =>"main.php?mod=patient_admit_laboratory&tipe=3&cmd=admit_lab&is_perj='+is_perj+'&pid='+pid+'&regpid={REGPID}",
                          "Radiologi"         =>"main.php?mod=patient_admit_radiologi&tipe=4&cmd=admit_radiologi&is_perj='+is_perj+'&pid='+pid+'",
			"Radiotherapy"         =>"main.php?mod=patient_admit_radiotherapy&tipe=9&cmd=admit_radiotherapy&is_perj='+is_perj+'&pid='+pid+'",
                          //"{Rehabilitasi_Medik}"=>"?mod=patient_admit_rehab&tipe=6&cmd=admit_rehab&is_perj={IS_PERJ}&pid='+pid+'",
                          "Fisioterapi"         =>"main.php?mod=patient_admit_rehab&cmd=admit_rehab_dev&is_perj='+is_perj+'&pid='+pid+'",
                          "Medical Checkup"     =>"main.php?mod=patient_admit_mcu&is_perj='+is_perj+'&pid='+pid+'",
                          "Hemodialisa"       =>"main.php?mod=patient_admit_hemo&is_perj='+is_perj+'&pid='+pid+'",
                          "Hospital Facility" =>"main.php?mod=patient_admit_facility&pid='+pid+'&regpid=0",
                          // "Optik"               =>"main.php?mod=patient_admit_optik&regpid='+is_perj+'&pid='+pid+'&{SID}",
              );
              
//max show result
//$kcfg['list_result_maxnum']     = 10;

/* ----- [standard includes] ----- */
require_once(KCFG_CLASSDIR ."base/base.inc.php");

if (!function_exists('session_is_registered'))
{
  function session_is_registered($x) {return isset($_SESSION[$x]);}
  function session_register($x) {return $_SESSION[$x] = $x;}
}


/* ----- [startup] -----*/
LoadClass("adodb");
LoadClass("teratemplate");
///LoadClass("terasession");
LoadClass("modules.user");



///setup_session_config($kcfg);
session_name($kcfg['sess_name']);
session_start();

//LoadClass("loudtemplate");
//LoadClass("terasession");
//setup_session_config($kcfg);
//session_start();
define('MYSID',session_name()."=".session_id());
if (!session_is_registered("userdata"))
{
  session_register("userdata");
}
if (!session_is_registered("language"))
{
  session_register("language");
}
session_set_cookie_params($kcfg['sess_expiry']);
?>
