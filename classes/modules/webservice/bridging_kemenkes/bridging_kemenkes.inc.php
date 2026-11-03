<?php
/**
 * @author dikdik darmadhi
 * @copyright 2014
 */

loadClass('dateparse');
class bridging_kemenkes extends webservice
{
    
    var $mpi_server = "http://api.asterix.co.id/SepRest";
    
    function bridging_kemenkes(&$base, $submenu = "") /*{{{*/ 
    {
        if (!defined("BASE_LOADED"))
            die("webservice: base class not loaded");
        
        //run parent's constructor
        $this->modules();
        
        if (method_exists($this, "sub_$submenu")) {
            $func = "sub_$submenu";
            $this->$func($base);
        }
        #else htmldie("patient: no submenu '$submenu' function");
        return $this;
    }
    /*}}}*/
    
    function sub_controller($base) /*{{{*/ 
    {
        $submenu = $this->get_var('cmd');
        if (method_exists($this, "sub_$submenu") && $submenu != 'controller') {
            $func = "sub_$submenu";
            $this->$func($base);
        } else {
            
            return $this->sub_main($base);
            //return $this->sub_panggil($base);
            
        }
    }
    /*}}}*/
    
    function sub_main($base)
    {
        $tpl = $base->_get_tpl('module_flow.html');
        
        $this->info_rs($base, $tpl);
        
        $tpl->assign('IMG', 'Bridging SIRANAP');
        
        $vcompanyname     = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_name' ");
        $vcompanyaddress  = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_address' ");
        $vcompanyphone    = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_phone' ");
        $vcompanycity     = $base->dbgetone("SELECT data FROM configs WHERE confname = 'city' ");
        $vcompanyprovinsi = $base->dbgetone("SELECT data FROM configs WHERE confname = 'provinsi' ");
        
        $tpl->assign(array(
            'RS NAME' => $vcompanyname,
            'RS ADDRESS' => $vcompanyaddress,
            'RS PHONE' => $vcompanyphone,
            'RS CITY' => $vcompanycity,
            'RS PROVINSI' => $vcompanyprovinsi,
            'Modul' => $base->getLang('Modul'),
            'TITLE' => $base->getLang('Kemenkes')
        ));
        $this->tpl =& $tpl;
    }
    
    function sub_kemenkes_menu($base) /*{{{*/ 
    {
        $tpl = $base->_get_tpl("top_menu.html");
        $tpl->defineDynamicBlock('lst');
        $menus = array(
            $base->getLang('Kamar') => array(
                'management_kamar.png',
                array(
                    $base->getLang('Mapping Kemenkes')      => '?mod=bridging_kemenkes&cmd=mapping_kemenkes&' . MYSID,
                    $base->getLang('Data Kamar Kemenkes')   => '?mod=bridging_kemenkes&cmd=data_kamar_kemenkes&' . MYSID
                )
            ),/*
            $base->getLang('Entry Data Pasien')  => array(
                'management_kamar.png',
                array(
                    $base->getLang('Pasien Covid Masuk')    => '?mod=bridging_kemenkes&cmd=rekap_pasien_masuk&' . MYSID,
                    $base->getLang('Pasien Covid Komorbid Dan Non Komorbid') => '?mod=bridging_kemenkes&cmd=rekap_pasien_komorbid&' . MYSID,
                    $base->getLang('Pasien Covid Keluar')   => '?mod=bridging_kemenkes&cmd=rekap_pasien_keluar&' . MYSID,
		$base->getLang('List Pasien Covid 19') => '?mod=rs_online&cmd=list&'.MYSID,
                )
            ),
            $base->getLang('Entry Data APD')  => array(
                'management_kamar.png',
                array(
                    $base->getLang('Master Kebutuhan APD')    => '?mod=bridging_kemenkes&cmd=master_kebutuhan_apd&' . MYSID,
                    $base->getLang('Data APD')    => '?mod=bridging_kemenkes&cmd=list_data_apd&' . MYSID,
                )
            ),*/
	   /*$base->getLang('Entry Data SDM')  => array(
                'management_kamar.png',
                array(
                    $base->getLang('Master Referensi SDM')    => '?mod=bridging_kemenkes&cmd=master_referensi_sdm&' . MYSID,*/
                    /*$base->getLang('Data APD')    => '?mod=bridging_kemenkes&cmd=list_data_sdmi&' . MYSID,*/
                /*)
            ),*/

            /*$base->getLang('Data Kemenkes')  => array(
                'management_kamar.png',
                array(
                    $base->getLang('Data Pasien Covid Masuk')    => '?mod=bridging_kemenkes&cmd=rekap_pasien_masuk_kemenkes&' . MYSID,
                    $base->getLang('Data Pasien Komorbid Dan Non Komorbid')    => '?mod=bridging_kemenkes&cmd=rekap_pasien_komorbid_kemenkes&' . MYSID,
                    $base->getLang('Data Pasien Covid Keluar')   => '?mod=bridging_kemenkes&cmd=rekap_pasien_keluar_kemenkes&' . MYSID,
                    $base->getLang('Data Alkes Dan APD')         => '?mod=bridging_kemenkes&cmd=rekap_data_alkes_dan_apd_kemenkes&' . MYSID,
	            $base->getLang('Mapping Data') => '?mod=rs_online&cmd=mapping&' . MYSID,

                )
            ),*/
            $base->getLang('Konfigurasi') => array(
                'setup.png',
                array(
                    $base->getLang('Control Panel')         => '?mod=bridging_kemenkes&cmd=control_panel&' . MYSID
                )
            )
        );
        
        $mod = $this->get_var('mod');
        $this->set_topmenu($menus, $tpl);
        $this->tpl =& $tpl;
    }
    function sub_mapping_kemenkes($base)
    {
        $is_excel = $this->get_var('is_excel','f');

        if($is_excel == 't'){
            header("Content-Type: application/vnd.ms-excel");
            header("Content-Disposition: attachment; filename=\"mapping_room_kemenkes.xls\"");
            $tpl = $base->_get_tpl('mapping_kemenkes_excel.html');
        }else{
            $tpl = $base->_get_tpl('mapping_kemenkes.html');

        }
        $tpl->defineDynamicBlock('row');
        //if($this->S['userdata']->pid==1)$base->db->debug=true;
        $hcid   = $this->get_var('hcid');
        $is_excel = $this->get_var('is_excel');
        $addsql = '';
        if ($hcid != '') {
            $addsql .= " AND  a.hcid=" . $hcid;
        }
        $rs            = $base->dbQuery("select * from hotel_class a,hotel_room b where a.hcid=b.hcid AND is_temp_closed='f' and is_delete='f' $addsql AND is_del='f' order by a.urutan asc");
        $no            = 1;
        $url           = "http://sirs.kemkes.go.id/fo/index.php/Referensi/tempat_tidur";
        $uid           = $base->dbgetone("SELECT data FROM configs_rs WHERE confname='user_kemenkes'");
        $pass          = $base->dbgetone("SELECT data FROM configs_rs WHERE confname='pas_kemenkes'");
        $type          = 'POST';
        $result        = $this->_send_request_nodata_kemenkes($url, $uid, $pass, $type);
        $kamarkemenkes = json_decode($result, true);
        $i             = 1;
        foreach ($kamarkemenkes['tempat_tidur'] as $var => $val) {
            //echo $val['kode_tt'].$val['nama_tt'].'<br>';
            $sqlcbtempat .= "SELECT '" . $val['nama_tt'] . "' as kode_tt,'" . $val['kode_tt'] . "' as nama_tt";
            if ($i < count($kamarkemenkes['tempat_tidur'])) {
                $sqlcbtempat .= " UNION ALL ";
            }
            $i++;
        }
        $jml_all_beds = $base->dbquery("SELECT count(c.hbid) as jmlbed,c.hrid FROM hotel_class a,hotel_room b, hotel_bed c
                                        LEFT JOIN (
                                    SELECT  f.pid,f.sex,f.name_real,f.name_marga,g.regpid,g.current_bed_nr,g.is_inpatient,g.reg_date,g.is_in_dept,
                                              g.is_differ,g.bill_status, g.doctor_id, g.referrer_notes,g.req_hcid
                                    FROM  person f,regpatient g
                                    WHERE   f.pid=g.pid AND g.is_discharged='f' AND g.parent_regpid IS NULL  AND g.is_inpatient='t' AND g.current_bed_nr IS NOT NULL
                                ) d ON d.current_bed_nr=c.hbid
                                        WHERE a.hcid=b.hcid AND b.hrid=c.hrid AND a.is_temp_closed='f' AND b.is_temporary_closed='f'
                                        AND b.is_del='f' AND c.is_del='f' AND b.is_aktif='t' AND c.status!='2' AND c.is_aktif='t'
          GROUP BY c.hrid");
        $arrajmlbed   = array();
        while (!$jml_all_beds->EOF) {
            $arrajmlbed[$jml_all_beds->fields['hrid']] = $jml_all_beds->fields['jmlbed'];
            $jml_all_beds->movenext();
        }
        //hitung jumlah beds filled
        $jml_beds_filled   = $base->dbquery("SELECT count(c.hbid) as jmlbedfilled,c.hrid FROM hotel_class a,hotel_room b, hotel_bed c
                                        LEFT JOIN (
                                    SELECT  f.pid,f.sex,f.name_real,f.name_marga,g.regpid,g.current_bed_nr,g.is_inpatient,g.reg_date,g.is_in_dept,
                                              g.is_differ,g.bill_status, g.doctor_id, g.referrer_notes,g.req_hcid
                                    FROM  person f,regpatient g
                                    WHERE   f.pid=g.pid AND g.is_discharged='f' AND g.parent_regpid IS NULL  AND g.is_inpatient='t' AND g.current_bed_nr IS NOT NULL
                                ) d ON d.current_bed_nr=c.hbid
                                        LEFT JOIN (SELECT x.peid,x.hcid,x.hrid,x.hbid FROM perjanjian x WHERE  x.hcid is not null AND date(x.tgl_janji) >= date(now())
                                ) e ON e.hbid = c.hbid
                                        WHERE a.hcid=b.hcid AND b.hrid=c.hrid AND a.is_temp_closed='f' AND b.is_temporary_closed='f'
                                        AND ((c.is_booked='t' AND c.patient_in = 't') OR (c.is_booked='t' AND d.is_in_dept = 't' AND d.is_differ = 't') OR (c.is_booked='t' AND d.is_in_dept = 't') OR e.hbid IS NOT NULL)
                                        AND b.is_del='f' AND c.is_del='f' AND b.is_aktif='t' AND c.status!='2' AND c.is_aktif='t'
          GROUP BY c.hrid");
        $arraybeddigunakan = array();
        while (!$jml_beds_filled->EOF) {
            $arraybeddigunakan[$jml_beds_filled->fields['hrid']] = $jml_beds_filled->fields['jmlbedfilled'];
            $jml_beds_filled->movenext();
        }
        
        //hitung jumlah beds lockin
        $jml_beds_lockin = $base->dbquery("SELECT count(c.hbid) as jmllockin,c.hrid FROM hotel_class a,hotel_room b, hotel_bed c
                                        LEFT JOIN (
                                    SELECT  f.pid,f.sex,f.name_real,f.name_marga,g.regpid,g.current_bed_nr,g.is_inpatient,g.reg_date,g.is_in_dept,
                                              g.is_differ,g.bill_status, g.doctor_id, g.referrer_notes,g.req_hcid
                                    FROM  person f,regpatient g
                                    WHERE   f.pid=g.pid AND g.is_discharged='f' AND g.parent_regpid IS NULL  AND g.is_inpatient='t' AND g.current_bed_nr IS NOT NULL
                                ) d ON d.current_bed_nr=c.hbid
                                        WHERE a.hcid=b.hcid AND b.hrid=c.hrid AND a.is_temp_closed='f' AND b.is_temporary_closed='f'
                                        AND c.is_temporary_closed = 't'
                                        AND b.is_del='f' AND c.is_del='f' AND b.is_aktif='t' AND c.status!='2' AND c.is_aktif='t'
          GROUP BY c.hrid");
        
        $arraybeddilock = array();
        while (!$jml_beds_lockin->EOF) {
            $arraybeddilock[$jml_beds_lockin->fields['hrid']] = $jml_beds_lockin->fields['jmllockin'];
            $jml_beds_lockin->movenext();
        }
        $sqlcovid = "SELECT '0' as name,'0' as kode
    UNION ALL
    SELECT '1' as name,'1' as kode";
        while (!$rs->EOF) {
            $rs_cb_kelas_kemenkes = $base->dbquery($sqlcbtempat);
            $rscovid              = $base->dbquery($sqlcovid);
            $tpl->assignDynamic('row', array(
                'VNO' => $no++,
                'VRS' => $rs->fields['room_prefix'] . "-" . $rs->fields['room_nr'] . "-" . $rs->fields['class_name'],
                'VMAPPING' => $rs_cb_kelas_kemenkes->getmenu2('room_kemenkes', $rs->fields['room_kemenkes'], true, false, 0, 'class="textbox" id="' . $rs->fields['hrid'] . '"'),
                'VCBCOVID' => $rscovid->getmenu2('covid_kemenkes', $rs->fields['covid_kemenkes'], false, false, 0, 'class="textbox" id="covid_' . $rs->fields['hrid'] . '"'),
                'HRID' => $rs->fields['hrid'],
                'VJMLBED' => $arrajmlbed[$rs->fields['hrid']],
                'VJMLBEDTERPAKAI' => ($arraybeddigunakan[$rs->fields['hrid']] + $arraybeddilock[$rs->fields['hrid']])
            ));
            
            $tpl->parseConcatDynamic('row');
            $rs->moveNext();
        }
        $res_mapping = $base->dbQuery("(SELECT '[ALL]',NULL)
                        UNION ALL (select class_name,hcid from hotel_class where is_temp_closed='f' and is_delete='f' order by urutan asc)");
        

        $cbo_mapping = $res_mapping->getMenu2('hcid', $hcid, false, false, 0);
        $cbo_mapping = '<option value=""></option>' . $cbo_mapping;
        $tpl->assign(array(
            'RS NAME' => $vcompanyname,
            'VKELAS' => $cbo_mapping,
            'TITLE' => 'Mapping room kemenkes',
            'NAMA_RUANGAN' => $base->getLang('Nama Ruangan'),
            'KELAS_KEMENKES' => $base->getLang('Kelas Kemenkes'),
            'JUMLAH_TEMPAT_TIDUR' => $base->getLang('Jumlah Tempat Tidur'),
            'JUMLAH_TEMPAT_TIDUR_TERPAKAI' => $base->getLang('Jumlah Tempat Tidur Terpakai'),
            'COVID' => 'COVID',
            'kelas' => $base->getLang('Kelas')
        ));
        $this->tpl =& $tpl;
    }
    function sub_updatekemenkes($base)
    {
	    if($this->S['userdata']->pid == 1)$base->db->debug = true;
	//$base->db->debug = true;
        $url           = "http://sirs.kemkes.go.id/fo/index.php/Fasyankes";
        $uid           = $base->dbgetone("SELECT data FROM configs_rs WHERE confname='user_kemenkes'");
        $pass          = $base->dbgetone("SELECT data FROM configs_rs WHERE confname='pas_kemenkes'");
        $result        = $this->_send_request_nodata_kemenkes($url, $uid, $pass, 'GET');
        $kamarkemenkes = json_decode($result, true);
        foreach ($kamarkemenkes['fasyankes'] as $var => $val) {
            $cek   = array(
                'id_t_tt' => $val['id_t_tt']
            );
            $cek   = json_encode($cek);
            $hasil = $this->_send_request_post_data_kemenkes($url, $uid, $pass, $cek, 'DELETE');
        }
        $rs_ruang     = $base->dbQuery("SELECT a.room_kemenkes,a.covid_kemenkes,
                                          COUNT(a.hrid) AS jml_room,upper(a.room_prefix) as namaruangan
                                        FROM hotel_room a
                                        WHERE a.room_kemenkes is not null AND a.room_kemenkes!='' AND
                                          a.is_temporary_closed='f' AND
                                          a.is_del='f'
                                        GROUP BY a.room_kemenkes,upper(a.room_prefix),a.covid_kemenkes");
        $data         = array();

	$jml_all_beds = $base->dbQuery("
SELECT 
  count(c.hbid) as jmlbed, 
  b.room_kemenkes, 
  b.covid_kemenkes 
FROM 
  hotel_class a, 
  hotel_room b, 
  hotel_bed c 
  LEFT JOIN (
    SELECT 
      f.pid, 
      f.sex, 
      f.name_real, 
      f.name_marga, 
      g.regpid, 
      g.current_bed_nr, 
      g.is_inpatient, 
      g.reg_date, 
      g.is_in_dept, 
      g.is_differ, 
      g.bill_status, 
      g.doctor_id, 
      g.referrer_notes, 
      g.req_hcid 
    FROM 
      person f, 
      regpatient g 
    WHERE 
      f.pid = g.pid 
      AND g.is_discharged = 'f' 
      AND g.parent_regpid IS NULL 
      AND g.is_inpatient = 't' 
      AND g.current_bed_nr IS NOT NULL
  ) d ON d.current_bed_nr = c.hbid 
WHERE 
  a.hcid = b.hcid 
  AND b.hrid = c.hrid 
  AND a.is_temp_closed = 'f' 
  AND b.is_temporary_closed = 'f' 
  AND b.is_del = 'f' 
  AND c.is_del = 'f' 
  AND b.is_aktif = 't' 
  AND c.status != '2' 
  AND c.is_aktif = 't' 
  AND b.room_kemenkes is not null 
  AND b.room_kemenkes != '' 
  
GROUP BY b.room_prefix, b.room_kemenkes, b.covid_kemenkes
	");	
        $arrajmlbed   = array();
        while (!$jml_all_beds->EOF) {
            $arrajmlbed[$jml_all_beds->fields['room_kemenkes']][$jml_all_beds->fields['covid_kemenkes']] = $jml_all_beds->fields['jmlbed'];
            $jml_all_beds->movenext();
        }
        //hitung jumlah beds filled yang terpakai
        $jml_beds_filled   = $base->dbquery("SELECT count(c.hbid) as jmlbedfilled,b.room_kemenkes,b.covid_kemenkes FROM hotel_class a,hotel_room b, hotel_bed c
                                        LEFT JOIN (
                                    SELECT  f.pid,f.sex,f.name_real,f.name_marga,g.regpid,g.current_bed_nr,g.is_inpatient,g.reg_date,g.is_in_dept,
                                              g.is_differ,g.bill_status, g.doctor_id, g.referrer_notes,g.req_hcid
                                    FROM  person f,regpatient g
                                    WHERE   f.pid=g.pid AND g.is_discharged='f' AND g.parent_regpid IS NULL  AND g.is_inpatient='t' AND g.current_bed_nr IS NOT NULL
                                ) d ON d.current_bed_nr=c.hbid
                                        LEFT JOIN (SELECT x.peid,x.hcid,x.hrid,x.hbid FROM perjanjian x WHERE  x.hcid is not null AND date(x.tgl_janji) >= date(now())
                                ) e ON e.hbid = c.hbid
                                        WHERE a.hcid=b.hcid AND b.hrid=c.hrid AND a.is_temp_closed='f' AND b.is_temporary_closed='f'
                                        AND ((c.is_booked='t' AND c.patient_in = 't') OR (c.is_booked='t' AND d.is_in_dept = 't' AND d.is_differ = 't') OR (c.is_booked='t' AND d.is_in_dept = 't') OR e.hbid IS NOT NULL)
                                        AND b.is_del='f' AND c.is_del='f' AND b.is_aktif='t' AND c.status!='2' AND c.is_aktif='t'
          AND b.room_kemenkes is not null AND b.room_kemenkes!=''
                                        GROUP BY b.room_kemenkes,b.covid_kemenkes");
        $arraybeddigunakan = array();
        while (!$jml_beds_filled->EOF) {
            $arraybeddigunakan[$jml_beds_filled->fields['room_kemenkes']][$jml_beds_filled->fields['covid_kemenkes']] = $jml_beds_filled->fields['jmlbedfilled'];
            $jml_beds_filled->movenext();
        }
        
        //hitung jumlah beds lockin
        $jml_beds_lockin = $base->dbquery("SELECT count(c.hbid) as jmllockin,b.room_kemenkes,b.covid_kemenkes FROM hotel_class a,hotel_room b, hotel_bed c
                                        LEFT JOIN (
                                    SELECT  f.pid,f.sex,f.name_real,f.name_marga,g.regpid,g.current_bed_nr,g.is_inpatient,g.reg_date,g.is_in_dept,
                                              g.is_differ,g.bill_status, g.doctor_id, g.referrer_notes,g.req_hcid
                                    FROM  person f,regpatient g
                                    WHERE   f.pid=g.pid AND g.is_discharged='f' AND g.parent_regpid IS NULL  AND g.is_inpatient='t' AND g.current_bed_nr IS NOT NULL
                                ) d ON d.current_bed_nr=c.hbid
                                        WHERE a.hcid=b.hcid AND b.hrid=c.hrid AND a.is_temp_closed='f' AND b.is_temporary_closed='f'
                                        AND c.is_temporary_closed = 't'
                                        AND b.is_del='f' AND c.is_del='f' AND b.is_aktif='t' AND c.status!='2' AND c.is_aktif='t'
          AND b.room_kemenkes is not null AND b.room_kemenkes!=''
                                        GROUP BY b.room_kemenkes,b.covid_kemenkes");
        
        $arraybeddilock = array();
        while (!$jml_beds_lockin->EOF) {
            $arraybeddilock[$jml_beds_lockin->fields['room_kemenkes']][$jml_beds_lockin->fields['covid_kemenkes']] = $jml_beds_lockin->fields['jmllockin'];
            $jml_beds_lockin->movenext();
        }
        myprint_r($arraybeddigunakan);
        while (!$rs_ruang->EOF) {
            $data          = array(
                'id_tt' => $rs_ruang->fields['room_kemenkes'],
                'ruang' => $rs_ruang->fields['namaruangan'],
                'jumlah_ruang' => $rs_ruang->fields['jml_room'],
                'jumlah' => ($arrajmlbed[$rs_ruang->fields['room_kemenkes']][$rs_ruang->fields['covid_kemenkes']] == NULL) ? '0' : $arrajmlbed[$rs_ruang->fields['room_kemenkes']][$rs_ruang->fields['covid_kemenkes']],
                'terpakai' => $arraybeddigunakan[$rs_ruang->fields['room_kemenkes']][$rs_ruang->fields['covid_kemenkes']] + $arraybeddilock[$rs_ruang->fields['room_kemenkes']][$rs_ruang->fields['covid_kemenkes']],
                'prepare' => '0',
                'prepare_plan' => '0',
                'covid' => $rs_ruang->fields['covid_kemenkes']
            );
            $data          = json_encode($data);
	   myprint_r($data);
	    exit;
            $url           = "http://sirs.kemkes.go.id/fo/index.php/Fasyankes";
            $uid           = $base->dbgetone("SELECT data FROM configs_rs WHERE confname='user_kemenkes'");
            $pass          = $base->dbgetone("SELECT data FROM configs_rs WHERE confname='pas_kemenkes'");
            $result        = $this->_send_request_post_data_kemenkes($url, $uid, $pass, $data, 'POST');
            $kamarkemenkes = json_decode($result, true);
	    //$this->myprint_r($kamarkemenkes);
            echo '<h1>RESPONSE INPUT DATA RUANGAN</h1>

                <div class="listing">
                      <table width="100%" style="font-size:1em">
                              Data Kelas ' . $rs_ruang->fields['namaruangan'] . '.' . $kamarkemenkes['fasyankes'][0]['message'] . '
                      </table>
                    <div style="margin:auto; text-align:center">
                    <input type="button" value="Tutup" onclick="window.close();" id="buttonsGreen">&nbsp;
                    <input type="button" value="Refresh / Kirim Ulang" onclick="window.location.reload();" id="buttonsRed">
                    </div>

                </div>';
            $rs_ruang->movenext();
        }
    }


function sub_updatekemenkes_v2($base)
{
    $url  = "http://sirs.kemkes.go.id/fo/index.php/Fasyankes";
    $uid  = $base->dbgetone("SELECT data FROM configs_rs WHERE confname='user_kemenkes'");
    $pass = $base->dbgetone("SELECT data FROM configs_rs WHERE confname='pas_kemenkes'");

    /* =========================================================
     * STEP 1 : HAPUS DATA DI KEMENKES
     * ========================================================= */
    $result = $this->_send_request_nodata_kemenkes($url, $uid, $pass, 'GET');
    $kamarkemenkes = json_decode($result, true);

    if (isset($kamarkemenkes['fasyankes']) && is_array($kamarkemenkes['fasyankes'])) {
        foreach ($kamarkemenkes['fasyankes'] as $val) {
            if (!isset($val['id_t_tt'])) continue;

            $payload_del = json_encode(array(
                'id_t_tt' => $val['id_t_tt']
            ));

            $this->_send_request_post_data_kemenkes(
                $url, $uid, $pass, $payload_del, 'DELETE'
            );
        }
    }

    /* =========================================================
     * STEP 2 : DATA RUANGAN
     * ========================================================= */
    $rs_ruang = $base->dbQuery("
        SELECT
            UPPER(a.room_prefix) AS namaruangan,
            a.room_kemenkes,
            a.covid_kemenkes,
            COUNT(a.hrid) AS jml_room
        FROM hotel_room a
        WHERE
            a.room_kemenkes IS NOT NULL
            AND a.room_kemenkes != ''
            AND a.is_temporary_closed = 'f'
            AND a.is_del = 'f'
        GROUP BY
            UPPER(a.room_prefix),
            a.room_kemenkes,
            a.covid_kemenkes
    ");

    /* =========================================================
     * STEP 3 : HITUNG BED PER RUANGAN
     * ========================================================= */
    $rs_bed = $base->dbQuery("
        SELECT
            UPPER(b.room_prefix) AS namaruangan,
            b.room_kemenkes,
            b.covid_kemenkes,
            COUNT(c.hbid) AS total_bed,
            SUM(
                CASE
                    WHEN (
                        (c.is_booked='t' AND c.patient_in='t')
                        OR (c.is_booked='t' AND d.is_in_dept='t' AND d.is_differ='t')
                        OR (c.is_booked='t' AND d.is_in_dept='t')
                        OR e.hbid IS NOT NULL
                    ) THEN 1 ELSE 0
                END
            ) AS bed_terpakai,
            SUM(
                CASE WHEN c.is_temporary_closed='t' THEN 1 ELSE 0 END
            ) AS bed_lock
        FROM hotel_class a
        JOIN hotel_room b ON a.hcid = b.hcid
        JOIN hotel_bed  c ON b.hrid = c.hrid
        LEFT JOIN (
            SELECT current_bed_nr, is_in_dept, is_differ
            FROM regpatient
            WHERE is_discharged='f'
              AND parent_regpid IS NULL
              AND is_inpatient='t'
              AND current_bed_nr IS NOT NULL
        ) d ON d.current_bed_nr = c.hbid
        LEFT JOIN (
            SELECT hbid
            FROM perjanjian
            WHERE hcid IS NOT NULL
              AND DATE(tgl_janji) >= DATE(NOW())
        ) e ON e.hbid = c.hbid
        WHERE
            a.is_temp_closed='f'
            AND b.is_temporary_closed='f'
            AND b.is_del='f'
            AND c.is_del='f'
            AND b.is_aktif='t'
            AND c.is_aktif='t'
            AND c.status!='2'
            AND b.room_kemenkes IS NOT NULL
            AND b.room_kemenkes!=''
        GROUP BY
            UPPER(b.room_prefix),
            b.room_kemenkes,
            b.covid_kemenkes
    ");

    /* =========================================================
     * STEP 4 : MAPPING BED KE ARRAY
     * ========================================================= */
    $bed = array();

    while (!$rs_bed->EOF) {
        $rk = $rs_bed->fields['room_kemenkes'];
        $cv = $rs_bed->fields['covid_kemenkes'];
        $ru = $rs_bed->fields['namaruangan'];

        $bed[$rk][$cv][$ru] = array(
            'total'    => (int)$rs_bed->fields['total_bed'],
            'terpakai' => (int)$rs_bed->fields['bed_terpakai'],
            'lock'     => (int)$rs_bed->fields['bed_lock']
        );

        $rs_bed->MoveNext();
    }

    /* =========================================================
     * STEP 5 : KIRIM KE KEMENKES + DEBUG
     * ========================================================= */
    while (!$rs_ruang->EOF) {

        $rk = $rs_ruang->fields['room_kemenkes'];
        $cv = $rs_ruang->fields['covid_kemenkes'];
        $ru = $rs_ruang->fields['namaruangan'];

        $total_bed = isset($bed[$rk][$cv][$ru]['total'])
            ? $bed[$rk][$cv][$ru]['total']
            : 0;

        $terpakai = (
            (isset($bed[$rk][$cv][$ru]['terpakai']) ? $bed[$rk][$cv][$ru]['terpakai'] : 0) +
            (isset($bed[$rk][$cv][$ru]['lock']) ? $bed[$rk][$cv][$ru]['lock'] : 0)
        );

        /* ================= DEBUG ================= */
        echo "<pre>
=== DEBUG RUANGAN ===
Room Kemenkes : {$rk}
Covid         : {$cv}
Nama Ruang    : {$ru}
Jumlah Ruang  : {$rs_ruang->fields['jml_room']}
Total Bed     : {$total_bed}
Terpakai      : {$terpakai}
</pre>";

        $payload = json_encode(array(
            'id_tt'        => $rk,
            'ruang'        => $ru,
            'jumlah_ruang' => (int)$rs_ruang->fields['jml_room'],
            'jumlah'       => $total_bed,
            'terpakai'     => $terpakai,
            'prepare'      => 0,
            'prepare_plan' => 0,
            'covid'        => $cv
        ));

        // AKTIFKAN JIKA SUDAH SIAP
        $this->_send_request_post_data_kemenkes($url, $uid, $pass, $payload, 'POST');

        $rs_ruang->MoveNext();
    }

    echo '
    <div style="text-align:center;margin-top:20px">
        <input type="button" value="Tutup" onclick="window.close();" id="buttonsGreen">
        <input type="button" value="Refresh / Kirim Ulang" onclick="window.location.reload();" id="buttonsRed">
    </div>';
}



    function _send_request_post_data_kemenkes($url, $uid, $pass, $postdata, $type)
    {
        $timestamp = time();
        $curl      = curl_init();
        curl_setopt($curl, CURLOPT_URL, $url);
        curl_setopt($curl, CURLOPT_HEADER, false);
        curl_setopt($curl, CURLOPT_CUSTOMREQUEST, $type);
        curl_setopt($curl, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($curl, CURLOPT_POSTFIELDS, $postdata);
        curl_setopt($curl, CURLOPT_SSL_VERIFYHOST, false);
        curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($curl, CURLOPT_HTTPHEADER, array(
            "X-rs-id: $uid",
            "X-Timestamp: " . $timestamp,
            "X-pass: $pass",
            "Content-type: application/json"
        ));
        $result = curl_exec($curl);
        curl_close($curl);
        return $result;
    }

    function _send_request_nodata_kemenkes($url, $uid, $pass, $type)
{
    $timestamp = time();
    $curl      = curl_init();
//echo $url;
    curl_setopt_array($curl, [
        CURLOPT_URL => $url,
        CURLOPT_HEADER => true, // ambil header juga
        CURLOPT_CUSTOMREQUEST => $type,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_SSL_VERIFYHOST => false,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_HTTPHEADER => [
            "x-rs-id: $uid",
            "x-timestamp: $timestamp",
            "x-pass: $pass",
            "Content-type: application/json"
        ],
        CURLOPT_VERBOSE => true, // DEBUG
    ]);
    $response = curl_exec($curl);
    $headerSize = curl_getinfo($curl, CURLINFO_HEADER_SIZE); // ukuran header

    curl_close($curl);

    // Pisahkan header dan body
    $header = substr($response, 0, $headerSize);
    $body   = substr($response, $headerSize);

    return $body;
}


    function sub_mapping_act_kemenkes($base)
    {
        $hrid               = $this->get_var('hrid');
    //    $base->db->debug =true;
        $kode_kelas_mapping = $this->get_var('kode_kelas_mapping');
        $covid_kemenkes     = $this->get_var('covid_kemenkes');
        
        $ok = $base->dbquery("update hotel_room set covid_kemenkes='" . $covid_kemenkes . "',room_kemenkes='" . $kode_kelas_mapping . "' where hrid=" . $hrid);

       
        if ($ok) {
            die("<script language='javascript'>alert('Mapping Berhasil'); window.opener.location.reload();window.close();</script>");
        } else {
            die("ERROR!!");
        }
    }
    
    function sub_data_kamar_kemenkes($base)
    {
        $tpl = $base->_get_tpl('view_kemenkes.html');
        $tpl->defineDynamicBlock('row');
        //if($this->S['userdata']->pid==1)$base->db->debug=true;
        $url           = $base->dbgetone("SELECT data FROM configs_rs WHERE confname='link_bridging_rs_online'");//"http://sirs.kemkes.go.id/fo/index.php/Fasyankes";
        $url           .= "Fasyankes";
        $uid           = $base->dbgetone("SELECT data FROM configs_rs WHERE confname='user_kemenkes'");
        $pass          = $base->dbgetone("SELECT data FROM configs_rs WHERE confname='pas_kemenkes'");
        $type          = 'GET';
        $kamarkemenkes = array();
        $result        = $this->_send_request_nodata_kemenkes($url, $uid, $pass, $type);
        $kamarkemenkes = json_decode($result, true);
	$no            = 1;
	//echo $result;
	//myprint_r($result);
	//echo json_decode($result);
//$kamarkemenkes = json_decode($result, true);

//echo "DEBUG JSON ERROR: " . json_last_error_msg() . "\n";
//echo $url;
	//echo 'asas';
        foreach ($kamarkemenkes['fasyankes'] as $var => $val) {
            $tpl->assignDynamic('row', array(
                'VNO' => $no++,
                'VCLASSKEMENKES' => $val['tt'],
                'VNAMARUANGAN' => $val['ruang'],
                'VID_T_TT' => $val['id_t_tt'],
                'VJUMLAHRUANGAN' => $val['jumlah_ruang'],
                'VJMLBED' => $val['jumlah'],
                'VJMLBEDTERPAKAI' => $val['terpakai'],
                'VTGLUPDATE' => $val['tglupdate']
            ));
            
            $tpl->parseConcatDynamic('row');
        }
        $this->tpl =& $tpl;
    }
    function sub_deletekemenkes($base)
    {
        $url    = "http://sirs.kemkes.go.id/fo/index.php/Fasyankes";
        $uid    = $base->dbgetone("SELECT data FROM configs_rs WHERE confname='user_kemenkes'");
        $pass   = $base->dbgetone("SELECT data FROM configs_rs WHERE confname='pas_kemenkes'");
        $cek    = array(
            'id_t_tt' => $this->get_var('id_t_tt')
        );
        $cek    = json_encode($cek);
        $hasil  = $this->_send_request_post_data_kemenkes($url, $uid, $pass, $cek, 'DELETE');
        $respon = json_decode($hasil, true);
        //myprint_r($respon);
        die('<script>alert("' . $respon['fasyankes'][0]['message'] . '");window.opener.location.reload();window.close();</script>');
    }

    function sub_hapus_all_ruangan_kemenkes($base)
    {
        $url           = "http://sirs.kemkes.go.id/fo/index.php/Fasyankes";
        $uid           = $base->dbgetone("SELECT data FROM configs_rs WHERE confname='user_kemenkes'");
        $pass          = $base->dbgetone("SELECT data FROM configs_rs WHERE confname='pas_kemenkes'");
        $result        = $this->_send_request_nodata_kemenkes($url, $uid, $pass, 'GET');
        $kamarkemenkes = json_decode($result, true);
        foreach ($kamarkemenkes['fasyankes'] as $var => $val) {
            $cek   = array(
                'id_t_tt' => $val['id_t_tt']
            );
            $cek   = json_encode($cek);
            $hasil = $this->_send_request_post_data_kemenkes($url, $uid, $pass, $cek, 'DELETE');
        }
        die('<script>alert("Berhasil Hapus All!");window.opener.location.reload();window.close();</script>');
    }

    function sub_control_panel($base)
    {
        //$base->db->debug = true;
        $tpl = $base->_get_tpl('bpjs/control_panel.html');
        
        $tpl->defineDynamicBlock('row');
        $data      = $this->get_var('data');
        $deskripsi = $this->get_var('deskripsi');
        $cgid      = $this->get_var('cgid');
        $mod       = $this->get_var('mod');
        $sql_cb    = "select cg_name,cgid from configs_group order by cg_urutan";
        $rs_cb     = $base->dbquery($sql_cb);
        $cmb       = $rs_cb->getmenu2('cgid', $cgid, true, false, 0, 'class="textbox"');
        
        $tpl->assign(array(
            'TITLE' => $img . $base->getLang('Control Panel'),
            'DESC' => $base->getLang('Deskripsi'),
            'DATA' => $base->getLang('Data'),
            'TYPE' => $base->getLang('Tipe'),
            'Group' => $base->getLang('Group'),
            'VDESKRIPSI' => $deskripsi,
            'vdata' => $data,
            'CBGROUP' => $cmb,
            'MOD' => $mod,
            'SID' => MYSID
        ));
        
        $addsql  = '';
        $addsql2 = '';
        
        if ($data != '') {
            $addsql .= " AND lower(a.data) like '%" . strtolower($data) . "%'";
            $addsql2 .= " AND lower(a.data) like '%" . strtolower($data) . "%'";
        }
        
        if ($deskripsi != '') {
            $addsql .= " AND lower(a.description) like '%" . strtolower($deskripsi) . "%'";
            $addsql2 .= " AND lower(a.keterangan) like '%" . strtolower($deskripsi) . "%'";
        }
        
        if ($cgid) {
            $addsql .= " AND a.cgid = " . $cgid . " ";
            $addsql2 .= " AND a.cgid = " . $cgid . " ";
        }
        
        $sql = "SELECT *
              FROM (
                  (SELECT  a.confname, a.description, a.data, a.data_type, a.cgid, b.cg_name, b.cg_urutan, 1 as conftype, a.is_editable
                  FROM configs_rs  a, configs_group b
                  WHERE a.cgid = b.cgid AND a.is_show is true  AND b.cgid=20
                      {$addsql})
                  UNION ALL
                  (SELECT  a.confname, a.keterangan as description, a.data, '' as data_type, a.cgid, b.cg_name, b.cg_urutan, 2 as conftype, a.is_editable
                  FROM configs a, configs_group b
                  WHERE a.cgid = b.cgid AND a.is_show is true AND b.cgid=20
                      {$addsql2} )
              ) aa
              ORDER BY aa.cg_urutan, aa.cg_name, aa.description";
        
        $rs = $base->dbQuery($sql);
        if ($rs->EOF) {
            $tpl->assign('row', "<tr><td colspan='10'>" . $base->getLang('Data tidak ditemukan') . "</td></tr>");
        }
        while (!$rs->EOF) {
            if ($old_group != $rs->fields['cgid'])
                $configsub = '<tr><td colspan="3" class="red"><strong>' . strtoupper($rs->fields['cg_name']) . '</strong></td></tr>';
            else
                $configsub = '';
            
            if ($rs->fields['is_editable'] == 't')
                $desc = '<a href="?mod=edit_masterdata_control_panel&confname=' . $rs->fields['confname'] . '&type=' . $rs->fields['conftype'] . '&' . MYSID . '" onClick="NewWindow(this.href,\'\',600,260,\'auto\');return false;">' . $rs->fields['description'] . '</a>';
            else
                $desc = $rs->fields['description'];
            
            $tpl->assignDynamic('row', array(
                'CONFIGSUB' => $configsub,
                'VCONFNAME' => $rs->fields['confname'],
                'VDESC' => $desc,
                'VDATA' => $rs->fields['data'],
                'VTYPE' => $rs->fields['data_type'],
                'TYPE' => $rs->fields['conftype']
            ));
            $tpl->parseConcatDynamic('row');
            
            $old_group = $rs->fields['cgid'];
            
            $rs->movenext();
        }
        $this->tpl = $tpl;
    }

    function sub_entry_data_pasien_covid($base,$from,$regpid)
    {
        // if($this->S['userdata']->pid==1)$base->db->debug=true;
        $tpl = $base->_get_tpl('rsonline/entry_data_pasien_covid.html');
        $sql="SELECT * 
            FROM rekap_pasien_covid
            WHERE regpid=$regpid";
        $rs =$base->dbQuery($sql);
        $discbranap="";
        $discbtdk="NONE";
        if($from=='IGD'){
            $addsqlcbtdklanjut=" AND id not in ('','Kirim IGD','Rawat Jalan (Isoman)')";
            $addjavascript="if(this.value!=0){document.getElementById('tdklanjut').required = true;}else{document.getElementById('tdklanjut').required = false;}";
            $discbranap="none";
            $discbtdk="";
        }
        if($from=='RAJAL'){
            $addsqlcbtdklanjut=" AND id in ('','Kirim IGD','Rawat Jalan (Isoman)')";
            $addjavascript="if(this.value!=0){document.getElementById('tdklanjut').required = true;}else{document.getElementById('tdklanjut').required = false;}";
            $discbranap="none";
            $discbtdk="";
        }
        $sql_cb_covid = "SELECT tpcro_tampil,tpcroid FROM tipe_pasien_covid_rs_online";
        $rscbcovid = $base->dbquery($sql_cb_covid);
        $cmbcovid = $rscbcovid->getmenu2('tpcroid', $rs->fields['tpcroid'], true, false, 0, 'class="textbox" onchange="'.$addjavascript.'"');
        $sql_cb_tdklanjut = "SELECT * FROM (SELECT '' as name,'' as id
                                UNION ALL
                                SELECT 'Rawat Inap' as name,'Rawat Inap' as id
                                UNION ALL
                                SELECT 'Rawat Jalan' as name,'Rawat Jalan' as id
                                UNION ALL
                                SELECT 'Dirujuk' as name,'Dirujuk' as id
                                UNION ALL
                                SELECT 'Meninggal' as name,'Meninggal' as id
                                UNION ALL
                                SELECT 'Kirim IGD' as name,'Kirim IGD' as id
                                UNION ALL
                                SELECT 'Rawat Jalan (Isoman)' as name,'Rawat Jalan (Isoman)' as id) x
                            WHERE 1=1 $addsqlcbtdklanjut";
        $rscbtdklanjut = $base->dbquery($sql_cb_tdklanjut);
        $cmbtdklanjut = $rscbtdklanjut->getmenu2('tdklanjut', $rs->fields['tdklanjut'], true, false, 0, 'class="textbox" id="tdklanjut"');
        $sql_cb_komorbid = "SELECT jkro_tampil,jkroid FROM jenis_komorbid_rs_online";
        $rscbkomorbid = $base->dbquery($sql_cb_komorbid);
        $cmbkomorbid = $rscbkomorbid->getmenu2('jkroid', $rs->fields['jkroid'], true, false, 0, 'class="textbox"');
        $sqljenisruangan = "SELECT jenis_ruangan_tampil,jrroid FROM jenis_ruangan_rs_online";
        $rsjenisruangan = $base->dbquery($sqljenisruangan);
        $cmbjenisruangan = $rsjenisruangan->getmenu2('jrroid', $rs->fields['jrroid'], true, false, 0, 'class="textbox"');
        $tpl->assign(array(
            'VCBCOVID'          => $cmbcovid,
            'VCBTDKLANJUT'      => $cmbtdklanjut,
            'VCBKOMORBID'       => $cmbkomorbid,
            // 'VCBJENISVENTI'     => $cmbjenisventi,
            'VCBJENISRUANGAN'   => $cmbjenisruangan,
            'VDISPRANAP'        => $discbranap,
            'VDISPTINDAKAN'     => $discbtdk,
        ));
        return $tpl;
    }
    function sub_act_entry_data_pasien_covid($base,$from,$regpid)
    {
        $ceksudahada=$base->dbQuery("SELECT * FROM rekap_pasien_covid WHERE regpid=$regpid");
        if(!$ceksudahada->EOF){
            $record['modify_id']        = $this->S['userdata']->pid;
            $record['modify_time']      = 'now()';
            if($from=="RAJAL"){
                $record['tpcroid']      = $this->get_var('tpcroid');
                $record['tdklanjut']    = $this->get_var('tdklanjut');    
            }
            if($from=="IGD"){
                $record['tpcroid']      = $this->get_var('tpcroid');
                $record['tdklanjut']    = $this->get_var('tdklanjut');    
            }
            if($from=="RANAP"){
                $record['tpcroid']      = $this->get_var('tpcroid');
                $record['jkroid']       = $this->get_var('jkroid');
                //$record['jenisventi']   = $this->get_var('jenisventi');
                $record['jrroid']       = $this->get_var('jrroid');
            }
            $sql = "SELECT * FROM rekap_pasien_covid WHERE regpid =$regpid";
            $rs_d= $base->dbQuery($sql);
            $newsql = $base->db->GetUpdateSQL($rs_d, $record);
            $ok = $base->dbQuery($newsql);
        }else{
            $record['regpid']           = $regpid;
            $record['create_id']        = $this->S['userdata']->pid;
            $record['create_time']      = 'now()';
            if($from=="RAJAL"){
                $record['tpcroid']      = $this->get_var('tpcroid');
                $record['tdklanjut']    = $this->get_var('tdklanjut');    
            }
            if($from=="IGD"){
                $record['tpcroid']      = $this->get_var('tpcroid');
                $record['tdklanjut']    = $this->get_var('tdklanjut');    
            }
            if($from=="RANAP"){
                $record['tpcroid']      = $this->get_var('tpcroid');
                $record['jkroid']       = $this->get_var('jkroid');
                //$record['jenisventi']   = $this->get_var('jenisventi');
                $record['jrroid']       = $this->get_var('jrroid');
            }
            $sql = "SELECT * FROM rekap_pasien_covid WHERE regpid =$regpid";
            $rs_d= $base->dbQuery($sql);    
            $newsql = $base->db->getInsertSQL($rs_d,$record);
            $ok = $base->dbquery($newsql);
        }
        return $ok;
    }
    function sub_data_referemsi_usia_meninggal_rs_online($base)
    {
        $url           = $base->dbgetone("SELECT data FROM configs_rs WHERE confname='link_bridging_rs_online'");
        $url           = $url."LapV2/PasienMasuk";
        $uid           = $base->dbgetone("SELECT data FROM configs_rs WHERE confname='user_kemenkes'");
        $pass          = $base->dbgetone("SELECT data FROM configs_rs WHERE confname='pas_kemenkes'");
        $result        = $this->_send_request_nodata_kemenkes($url, $uid, $pass, 'GET');
        $kamarkemenkes = json_decode($result, true);
        myprint_r($kamarkemenkes);
        die();
        foreach ($kamarkemenkes['fasyankes'] as $var => $val) {
            $cek   = array(
                'id_t_tt' => $val['id_t_tt']
            );
            $cek   = json_encode($cek);
        }
    }

    function sub_rekap_pasien_masuk($base)
    {
        $tpl = $base->_get_tpl('rsonline/monitoring_pasien_masuk.html');
        ////$base->db->debug = true;
        $tpl->defineDynamicBlock('row');
        $tgl1      = $this->get_var('tgl1',date('d-m-Y'));
        
        $tpl->assign(array(
            'TGL1' => $tgl1,
        ));
        $sql    ="SELECT e.tpcro_tampil,a.tdklanjut,b.no_reg,b.pid,e.tpcroid
                ,(CASE WHEN (b.is_inpatient='f' AND b.current_dept_nr!=18) THEN 'rj' WHEN b.is_inpatient='t' THEN 'ri' ELSE 'igd' END) as name_formal
                ,(CASE WHEN b.pid=0 THEN b.sex_bebas ELSE d.sex END) as jk
                ,(CASE WHEN b.pid=0 THEN b.nama_bebas ELSE d.name_real END) as name_real
                FROM rekap_pasien_covid a
                LEFT JOIN regpatient b on a.regpid=b.regpid
                LEFT JOIN department c ON b.current_dept_nr=c.did
                LEFT JOIN person d ON b.pid=d.pid
                LEFT JOIN tipe_pasien_covid_rs_online e ON a.tpcroid=e.tpcroid
                WHERE b.is_discharged='f' AND a.tpcroid!='0'
                ORDER BY b.pid,b.reg_date DESC";
        $rs = $base->dbQuery($sql);
        if ($rs->EOF) {
            $tpl->assign('row', "<tr><td colspan='10'>" . $base->getLang('Data tidak ditemukan') . "</td></tr>");
        }
        $no=1;
        while (!$rs->EOF) {
            if($pidhead!=$rs->fields['pid']){
                $pidhead=$rs->fields['pid'];
                $tpl->assignDynamic('row', array(
                    'VNO'           => $no++,
                    'VTPCOVID'      => $rs->fields['tpcro_tampil'],
                    'vTDKLANJUT'    => $rs->fields['tdklanjut'],
                    'VNOREG'        => $rs->fields['no_reg'],
                    'VNAMEREAL'     => $rs->fields['name_real'],
                    'VTIPEREGIS'    => $rs->fields['name_formal'],
                    'VJENISKELAMIN' => ($rs->fields['jk']=='m')?'Laki-Laki':'Perempuan',
                ));
                $tpl->parseConcatDynamic('row');
                $arrayhitung[$rs->fields['name_formal']][$rs->fields['tpcroid']][$rs->fields['jk']]+=1;
            }
            $rs->movenext();
        }
        $tpl->assign(array(
            'vjalsuslaki' => $arrayhitung['rj']['1']['m'],
            'vjalsusperm' => $arrayhitung['rj']['1']['f'],
            'vjalkonlaki' => $arrayhitung['rj']['2']['m'],
            'vjalkonperm' => $arrayhitung['rj']['2']['f'],
            'vigdsuslaki' => $arrayhitung['igd']['1']['m'],
            'vigdsusperm' => $arrayhitung['igd']['1']['f'],
            'vigdkonlaki' => $arrayhitung['igd']['2']['m'],
            'vigdkonperm' => $arrayhitung['igd']['2']['f'],
            'vnapsuslaki' => $arrayhitung['ri']['1']['m'],
            'vnapsusperm' => $arrayhitung['ri']['1']['f'],
            'vnapkonlaki' => $arrayhitung['ri']['2']['m'],
            'vnapkonperm' => $arrayhitung['ri']['2']['f'],
        ));
        $this->tpl = $tpl;
    }

    function sub_rekap_pasien_komorbid($base)
    {
        //$base->db->debug = true;
        $tpl = $base->_get_tpl('rsonline/monitoring_pasien_komorbid.html');
        
        $tpl->defineDynamicBlock('row');
        $tgl1      = $this->get_var('tgl1',date('d-m-Y'));
        $jkroid      = $this->get_var('jkroid',1);
        
        $sql_cb_komorbid = "SELECT jkro_tampil,jkroid FROM jenis_komorbid_rs_online";
        $rscbkomorbid = $base->dbquery($sql_cb_komorbid);
        $cmbkomorbid = $rscbkomorbid->getmenu2('jkroid', $jkroid, false, false, 0, 'class="textbox"');
        $tpl->assign(array(
            'TGL1'          => $tgl1,
            'VCBKOMORBID'   => $cmbkomorbid,
            'VTIPEKOMORBIDT'=> ($jkroid==1)?'Dengan Komorbid':'Tanpa Komorbid',
        ));
        $sql    ="SELECT e.tpcro_tampil,a.tdklanjut,b.no_reg,b.pid,g.jkro_tampil,a.jenisventi,f.jenis_ruangan_tampil,e.tpcroid,f.jrroid,g.jkroid
                ,(CASE WHEN (b.is_inpatient='f' AND b.current_dept_nr=18) THEN 'rj' WHEN b.is_inpatient='t' THEN 'ri' ELSE 'igd' END) as name_formal
                ,(CASE WHEN b.pid=0 THEN b.sex_bebas ELSE d.sex END) as jk
                ,(CASE WHEN b.pid=0 THEN b.nama_bebas ELSE d.name_real END) as name_real
                FROM rekap_pasien_covid a
                LEFT JOIN regpatient b on a.regpid=b.regpid
                LEFT JOIN department c ON b.current_dept_nr=c.did
                LEFT JOIN person d ON b.pid=d.pid
                LEFT JOIN tipe_pasien_covid_rs_online e ON a.tpcroid=e.tpcroid
                LEFT JOIN jenis_ruangan_rs_online f ON a.jrroid=f.jrroid
                LEFT JOIN jenis_komorbid_rs_online g ON a.jkroid=g.jkroid
                WHERE b.is_discharged='f' AND a.jkroid=$jkroid AND a.tpcroid!='0'
                ORDER BY b.pid,b.reg_date DESC";
        $rs = $base->dbQuery($sql);
        if ($rs->EOF) {
            $tpl->assign('row', "<tr><td colspan='10'>" . $base->getLang('Data tidak ditemukan') . "</td></tr>");
        }
        $no=1;
        while (!$rs->EOF) {
            if($pidhead!=$rs->fields['pid']){
                $pidhead=$rs->fields['pid'];
                $tpl->assignDynamic('row', array(
                    'VNO'           => $no++,
                    'VTPCOVID'      => $rs->fields['tpcro_tampil'],
                    'vTDKLANJUT'    => $rs->fields['tdklanjut'],
                    'VNOREG'        => $rs->fields['no_reg'],
                    'VNAMEREAL'     => $rs->fields['name_real'],
                    'VTIPEREGIS'    => $rs->fields['name_formal'],
                    'VJENISKELAMIN' => ($rs->fields['jk']=='m')?'Laki-Laki':'Perempuan',
                    'VTIPEKOMORBID' => $rs->fields['jkro_tampil'],
                    // 'VJENISVENTI'   => $rs->fields['jenisventi'],
                    'VJENISRUANGAN' => $rs->fields['jenis_ruangan_tampil'],
                ));
                $tpl->parseConcatDynamic('row');
                $arrayhitung[$rs->fields['jkroid']][$rs->fields['jrroid']][$rs->fields['tpcroid']][$rs->fields['jk']]+=1;
            }
            $rs->movenext();
        }
        $tpl->assign(array(
            'vdkidvsl'      => $arrayhitung[$jkroid]['1']['1']['m'],
            'vdkidvsp'      => $arrayhitung[$jkroid]['1']['1']['f'],
            'vdkidvkl'      => $arrayhitung[$jkroid]['1']['2']['m'],
            'vdkidvkp'      => $arrayhitung[$jkroid]['1']['2']['f'],
            'vdkitvsl'      => $arrayhitung[$jkroid]['2']['1']['m'],
            'vdkitvsp'      => $arrayhitung[$jkroid]['2']['1']['f'],
            'vdkitvkl'      => $arrayhitung[$jkroid]['2']['2']['m'],
            'vdkitvkp'      => $arrayhitung[$jkroid]['2']['2']['f'],
            'vdkitndvsl'    => $arrayhitung[$jkroid]['3']['1']['m'],
            'vdkitndvsp'    => $arrayhitung[$jkroid]['3']['1']['f'],
            'vdkitndvkl'    => $arrayhitung[$jkroid]['3']['2']['m'],
            'vdkitndvkp'    => $arrayhitung[$jkroid]['3']['2']['f'],
            'vdkittntvsl'   => $arrayhitung[$jkroid]['4']['1']['m'],
            'vdkittntvsp'   => $arrayhitung[$jkroid]['4']['1']['f'],
            'vdkittntvkl'   => $arrayhitung[$jkroid]['4']['2']['m'],
            'vdkittntvkp'   => $arrayhitung[$jkroid]['4']['2']['f'],
            'vdkitnsl'      => $arrayhitung[$jkroid]['5']['1']['m'],
            'vdkitnsp'      => $arrayhitung[$jkroid]['5']['1']['f'],
            'vdkitnkl'      => $arrayhitung[$jkroid]['5']['2']['m'],
            'vdkitnkp'      => $arrayhitung[$jkroid]['5']['2']['f'],
            'vdkittnsl'     => $arrayhitung[$jkroid]['6']['1']['m'],
            'vdkittnsp'     => $arrayhitung[$jkroid]['6']['1']['f'],
            'vdkittnkl'     => $arrayhitung[$jkroid]['6']['2']['m'],
            'vdkittnkp'     => $arrayhitung[$jkroid]['6']['2']['f'],
            'vdkpisl'       => $arrayhitung[$jkroid]['7']['1']['m'],
            'vdkpisp'       => $arrayhitung[$jkroid]['7']['1']['f'],
            'vdkpikl'       => $arrayhitung[$jkroid]['7']['2']['m'],
            'vdkpikp'       => $arrayhitung[$jkroid]['7']['2']['f'],
            'vdknisl'       => $arrayhitung[$jkroid]['8']['1']['m'],
            'vdknisp'       => $arrayhitung[$jkroid]['8']['1']['f'],
            'vdknikl'       => $arrayhitung[$jkroid]['8']['2']['m'],
            'vdknikp'       => $arrayhitung[$jkroid]['8']['2']['f'],
        ));
        $this->tpl = $tpl;
    }

    function sub_rekap_pasien_keluar($base)
    {
        $tpl = $base->_get_tpl('rsonline/monitoring_pasien_keluar.html');
       //$base->db->debug = true; 
        $tpl->defineDynamicBlock('row');
        $tpl->defineDynamicBlock('referen');
        $tgl1      = $this->get_var('tgl1',date('d-m-Y'));
        $no_reg      = $this->get_var('no_reg');
        $no_rm      = $this->get_var('no_rm');
        $nama_pasien      = $this->get_var('nama_pasien');
        $sqlcbketmeninggal="SELECT 'Meninggal (Konfirmasi)' as name,'meninggal_konfirmasi' as id
              UNION ALL
              SELECT 'Meninggal (Probable)' as name,'meninggal_probable' as id
              UNION ALL
              SELECT 'Meninggal (Discarded)' as name,'meninggal_discarded' as id";
        $tpl->assign(array(
            'TGL1' => $tgl1,
            'no_reg'=>$no_reg,
            'no_rm'=>$no_rm,
            'nama_pasien'=>$nama_pasien,
        ));
        $sql    ="SELECT e.tpcro_tampil,a.tdklanjut,b.no_reg,b.pid,e.tpcroid,b.reg_status,g.jkro_tampil,a.jenisventi,f.jenis_ruangan_tampil,f.jrroid,g.jkroid,b.tipe_meninggal_covid
                ,(CASE WHEN (b.is_inpatient='f' AND b.current_dept_nr!=18) THEN 'rj' WHEN b.is_inpatient='t' THEN 'ri' ELSE 'igd' END) as name_formal
                ,(CASE WHEN b.pid=0 THEN b.sex_bebas ELSE d.sex END) as jk
                ,(CASE WHEN b.pid=0 THEN b.nama_bebas ELSE d.name_real END) as name_real
                ,age((CASE WHEN b.pid=0 THEN b.lahir_bebas ELSE d.date_birth END)) as umur
                ,EXTRACT('year' FROM age((CASE WHEN b.pid=0 THEN b.lahir_bebas ELSE d.date_birth END))) as tahun
                ,date(b.discharge_date)-date((CASE WHEN b.pid=0 THEN b.lahir_bebas ELSE d.date_birth END)) as hari
                ,a.regpid
                FROM rekap_pasien_covid a
                LEFT JOIN regpatient b on a.regpid=b.regpid
                LEFT JOIN department c ON b.current_dept_nr=c.did
                LEFT JOIN person d ON b.pid=d.pid
                LEFT JOIN tipe_pasien_covid_rs_online e ON a.tpcroid=e.tpcroid
                LEFT JOIN jenis_ruangan_rs_online f ON a.jrroid=f.jrroid
                LEFT JOIN jenis_komorbid_rs_online g ON a.jkroid=g.jkroid
                WHERE b.is_discharged='t' AND a.tpcroid!='0' AND b.is_inpatient='t'
                ORDER BY b.pid,b.reg_date DESC";
        $rs = $base->dbQuery($sql);
        if ($rs->EOF) {
            $tpl->assign('row', "<tr><td colspan='10'>" . $base->getLang('Data tidak ditemukan') . "</td></tr>");
        }
        $no=1;
        while (!$rs->EOF) {
            if($pidhead!=$rs->fields['pid']){
                $pidhead=$rs->fields['pid'];
                if($rs->fields['tahun']==0){
                    if($rs->fields['hari']<=6){
                        $kelompok_usia='Prenatal';
                    }elseif($rs->fields['hari']<=28){
                        $kelompok_usia='Neonatal';
                    }else{
                        $kelompok_usia='Bayi';
                    }
                }else{
                    if($rs->fields['tahun']<=4){
                        $kelompok_usia='Balita';
                    }elseif($rs->fields['tahun']<=18){
                        $kelompok_usia='Anak';
                    }elseif($rs->fields['tahun']<=40){
                        $kelompok_usia='Remaja';
                    }elseif($rs->fields['tahun']<=60){
                        $kelompok_usia='Dewasa';
                    }else{
                        $kelompok_usia='Lansia';
                    }
                }
                $rsketmeninggal=$base->dbQuery($sqlcbketmeninggal);
                if($rs->fields['reg_status']=='dead'){
                    $cbmeninggal=$rsketmeninggal->getmenu2('ket_meninggal'.$rs->fields['regpid'], $rs->fields['tipe_meninggal_covid'], true, false, 0, 'class="textbox" id="ket_meninggal'.$rs->fields['regpid'].'" onchange="changemeninggal(\''.$rs->fields['regpid'].'\')"');
                }else{
                    $cbmeninggal='';
                }
                $tpl->assignDynamic('row', array(
                    'VNO'           => $no++,
                    'VTPCOVID'      => $rs->fields['tpcro_tampil'],
                    'vTDKLANJUT'    => $rs->fields['tdklanjut'],
                    'VNOREG'        => $rs->fields['no_reg'],
                    'VNAMEREAL'     => $rs->fields['name_real'],
                    'VTIPEREGIS'    => $rs->fields['name_formal'],
                    'VJENISKELAMIN' => ($rs->fields['jk']=='m')?'Laki-Laki':'Perempuan',
                    'VUMUR'         => $rs->fields['umur'],
                    'vREGSTATUS'    => $rs->fields['reg_status'].' ('.$rs->fields['tipe_meninggal_covid'].')',
                    'VTIPEKOMORBID' => $rs->fields['jkro_tampil'],
                    'VKELOMPOKUSIAR'=> $kelompok_usia,
                    'VCBKETMENINGGAL'=> $cbmeninggal,
                ));
                $tpl->parseConcatDynamic('row');
                if($rs->fields['reg_status']=='sembuh' || $rs->fields['reg_status']=='discarded' || $rs->fields['reg_status']=='rujuk' || $rs->fields['reg_status']=='isolasi_mandiri' || $rs->fields['reg_status']=='permintaan_sendiri'){
                    $arrayhitung[$rs->fields['reg_status']]+=1;
                }elseif($rs->fields['tipe_meninggal_covid']=='meninggal_konfirmasi' || $rs->fields['tipe_meninggal_covid']=='meninggal_discarded'){
                    $arrayhitung[$rs->fields['tipe_meninggal_covid']][$rs->fields['jkroid']]+=1;
                }else{
                    $arrayhitung[$rs->fields['tipe_meninggal_covid']][$kelompok_usia][$rs->fields['jkroid']]+=1;
                }
            }
            $rs->movenext();
        }
        $url           = $base->dbgetone("SELECT data FROM configs_rs WHERE confname='link_bridging_rs_online'");
        $url           = $url."Referensi/usia_meninggal_probable";
        $uid           = $base->dbgetone("SELECT data FROM configs_rs WHERE confname='user_kemenkes'");
        $pass          = $base->dbgetone("SELECT data FROM configs_rs WHERE confname='pas_kemenkes'");
        $type          = 'POST';
        $result        = $this->_send_request_nodata_kemenkes($url, $uid, $pass, $type);
        $respon        = json_decode($result, true);
        $no            = 1;
        foreach ($respon['kelompok_usia_probable'] as $var => $val) {
            $tpl->assignDynamic('referen', array(
                    'VNO'           => $no++,
                    'VKELOMPOKUSIA' => $val['kelompok_usia'],
                    'VDESKRIPSI'    => $val['deskripsi'],
            ));
            $tpl->parseConcatDynamic('referen');
        }
        // myprint_r($arrayhitung);
        $tpl->assign(array(
            'VSEMBUH'       => $arrayhitung['sembuh'],
            'VDISCARDER'    => $arrayhitung['discarded'],
            'VMENKONDE'     => $arrayhitung['meninggal_konfirmasi']['1'],
            'VMENKONNO'     => $arrayhitung['meninggal_konfirmasi']['2'],
            'VMENPROPREDE'  => $arrayhitung['meninggal_probable']['Prenatal']['1'],
            'VMENPROPRENO'  => $arrayhitung['meninggal_probable']['Prenatal']['2'],
            'VMENPRONEODE'  => $arrayhitung['meninggal_probable']['Neonatal']['1'],
            'VMENPRONEONO'  => $arrayhitung['meninggal_probable']['Neonatal']['2'],
            'VMENPROBAYDE'  => $arrayhitung['meninggal_probable']['Bayi']['1'],
            'VMENPROBAYNO'  => $arrayhitung['meninggal_probable']['Bayi']['2'],
            'VMENPROBALDE'  => $arrayhitung['meninggal_probable']['Balita']['1'],
            'VMENPROBALNO'  => $arrayhitung['meninggal_probable']['Balita']['2'],
            'VMENPROANADE'  => $arrayhitung['meninggal_probable']['Anak']['1'],
            'VMENPROANANO'  => $arrayhitung['meninggal_probable']['Anak']['2'],
            'VMENPROREMDE'  => $arrayhitung['meninggal_probable']['Remaja']['1'],
            'VMENPROREMNO'  => $arrayhitung['meninggal_probable']['Remaja']['2'],
            'VMENPRODEWDE'  => $arrayhitung['meninggal_probable']['Dewasa']['1'],
            'VMENPRODEWNO'  => $arrayhitung['meninggal_probable']['Dewasa']['2'],
            'VMENPROLANDE'  => $arrayhitung['meninggal_probable']['Lansia']['1'],
            'VMENPROLANNO'  => $arrayhitung['meninggal_probable']['Lansia']['2'],
            'VMENDISDE'     => $arrayhitung['meninggal_discarded']['1'],
            'VMENDISNO'     => $arrayhitung['meninggal_discarded']['2'],
            'VRUJUK'        => $arrayhitung['rujuk'],
            'VISOMANDIRI'   => $arrayhitung['isolasi_mandiri'],
            'VPERMINTAANSEN'=> $arrayhitung['permintaan_sendiri'],
        ));
        $this->tpl = $tpl;
    }

    function sub_master_kebutuhan_apd($base)
    {
        //if($this->S['userdata']->pid==1)$base->db->debug=true;
        $tpl = $base->_get_tpl('rsonline/master_kebutuhan_apd.html');
        
        $tpl->defineDynamicBlock('row');
        $tpl->defineDynamicBlock('referen');
        $kode_brg      = $this->get_var('kode_brg');
        $nama_brg      = $this->get_var('nama_brg');
        $kel_brg      = $this->get_var('kel_brg');
       
        $sql_cb = "select kel_brg,kel_brg from mst_kel_brg ORDER BY kel_brg";

        $rs_cb = $base->dbquery($sql_cb);     
        $cmb = $rs_cb->getmenu2('kel_brg',$kel_brg,true,false,0,'class="textbox"'); 
 
        $tpl->assign(array(
            'VKODEBARANG' => $kode_brg,
            'VNAMABARANG' => $nama_brg,
            'CMBKATBRG'   => $cmb,
        ));
        $url           = $base->dbgetone("SELECT data FROM configs_rs WHERE confname='link_bridging_rs_online'");
        $url           = $url."Referensi/kebutuhan_apd";
        $uid           = $base->dbgetone("SELECT data FROM configs_rs WHERE confname='user_kemenkes'");
        $pass          = $base->dbgetone("SELECT data FROM configs_rs WHERE confname='pas_kemenkes'");
        $type          = 'GET';
        $result        = $this->_send_request_nodata_kemenkes($url, $uid, $pass, $type);
        $respon        = json_decode($result, true);
        $no            = 1;
        foreach ($respon['kebutuhan_apd'] as $var => $val) {
            $tpl->assignDynamic('referen', array(
                    'VNO'           => $no++,
                    'VIDKEBUTUHAN'  => $val['id_kebutuhan'],
                    'VKEBUTUHAN'    => $val['kebutuhan'],
            ));
            $tpl->parseConcatDynamic('referen');
        }
        $i             = 1;
        foreach ($respon['kebutuhan_apd'] as $var => $val) {
            $sqlcbapd .= "SELECT '" . $val['kebutuhan'] . "' as kebutuhan,'" . $val['id_kebutuhan'] . "' as id_kebutuhan";
            if ($i < count($respon['kebutuhan_apd'])) {
                $sqlcbapd .= " UNION ALL ";
            }
            $i++;
        }
        if($kode_brg!=''){
            $addsql.=" AND a.kode_brg like '%".$kode_brg."%'";
        }
        if($nama_brg!=''){
            $addsql.=" AND a.nama_brg like '%".$nama_brg."%'";
        }
        if($kel_brg!=''){
            $addsql.=" AND a.kel_brg like '%".$kel_brg."%'";
        }
        $sql    ="SELECT a.kode_brg,a.nama_brg,a.mbid,b.id_kebutuhan, a.kel_brg
                  FROM mst_barang a
                       LEFT JOIN rs_online_mapping_barang b ON a.mbid=b.mbid
                  WHERE 1=1 $addsql
                  ORDER BY a.nama_brg";
        $rs = $base->dbQuery($sql);
        if($excel == '1'){
            $tpl->assign('PREVNEXT','');
        }else{
            $rss= $base->db->Execute($sql);
            $count_row= $rss->RecordCount();

            $p = new TeraNavbar($base);
            //$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
            $rs = $p->Execute($sql,50,50);
            $l= "";
            $links = $p->getlinks("all","on");
            if($count_row > $base->kcfg['maxnum'])
            {
                for ($y = 0; $y < count($links); $y++)
                {
                    $l .= $links[$y] ."&nbsp;&nbsp;";
                }
                    $tpl->assign('PREVNEXT',$l);
            }else{
                $tpl->assign('PREVNEXT','');
            }
        }

        if ($rs->EOF) {
            $tpl->assign('row', "<tr><td colspan='10'>" . $base->getLang('Data tidak ditemukan') . "</td></tr>");
        }
        if($this->get_var('row')!=0){
            $no=1+$this->get_var('row')*50;
        }else{
            $no=1;
        }  
        $vid=0;
        while (!$rs->EOF) {
                $rs_cb_apd = $base->dbquery($sqlcbapd);
                $tpl->assignDynamic('row', array(
                    'VID'           => $vid++,
                    'VNO'           => $no++,
                    'VNAMABARANG'   => $rs->fields['nama_brg'],
                    'VKODEBARANG'   => $rs->fields['kode_brg'],
                    'VKATBARANG'    => $rs->fields['kel_brg'],
                    'VCBAPD'        => $rs_cb_apd->getmenu2('rsonline_apd_id'.$rs->fields['mbid'], $rs->fields['id_kebutuhan'], true, false, 0, 'class="textbox" id="rsonline_apd_id'.$rs->fields['mbid'].'" onchange="update_mapping_apd(\''.$rs->fields['mbid'].'\')"'),
                    'VMBID'         => $rs->fields['mbid'],
                ));
                $tpl->parseConcatDynamic('row');
            $rs->movenext();
        }
        $tpl->assign(array(
            'VSEMBUH'       => $arrayhitung['sembuh'],
        ));
        $this->tpl = $tpl;
    }
    function sub_insert_or_update_mapping_apd($base){
        // if($this->S['userdata']->pid==1)$base->db->debug=true;
        $mbid=$this->get_var('mbid');
        $id_kebutuhan=$this->get_var('id_kebutuhan');
        $ceksudahada=$base->dbgetone("SELECT count(mbid) as ada FROM rs_online_mapping_barang WHERE mbid=".$mbid);
        if($ceksudahada<=0){
            $rs=$base->dbQuery("SELECT * FROM rs_online_mapping_barang WHERE 1=2");
            $record['id_kebutuhan']=$id_kebutuhan;
            $record['mbid']=$mbid;
            $sqli = $base->db->getInsertSQL($rs,$record);
            $ok=$base->dbQuery($sqli);
        }else{
            $rs=$base->dbQuery("SELECT * FROM rs_online_mapping_barang WHERE mbid=".$mbid);
            $record['id_kebutuhan']=$id_kebutuhan;
            $sqli = $base->db->getUpdateSQL($rs,$record);
            $ok= $base->dbQuery($sqli);
        }
        if($ok){
          die('Data Berhasil Di Simpan');
        }else{
          die('Data Gagal Di Simpan');
        }
    }
    function sub_list_data_apd($base)
    {
       // if($this->S['userdata']->pid==1)$base->db->debug=true;
        $tpl = $base->_get_tpl('rsonline/list_kebutuhan_apd_rs_online.html');
        
        $tpl->defineDynamicBlock('row');
        $tpl->defineDynamicBlock('referen');
        $tgl1          = $this->get_var('tgl1',date('d-m-Y'));
        $tgl2          = $this->get_var('tgl2',date('d-m-Y'));
        $kode_brg      = $this->get_var('kode_brg');
        $nama_brg      = $this->get_var('nama_brg');
        $kode_gk       = $this->get_var('kode_gk',1); // berdasar task : SIRS Online - Ketersediaan Barang, hardcode ke kode_gk 1, gudang medis rawat inap
        $sql = "SELECT b.otoritas_d AS nama_ruang,b.kode_otoritas_d AS kode_ruang 
                FROM mst_otoritas_d b 
                WHERE b.kode_otoritas_d  IN(1)
                ORDER BY nama_ruang";
        $rs  = $base->dbquery($sql);
        $url           = $base->dbgetone("SELECT data FROM configs_rs WHERE confname='link_bridging_rs_online'");
        $url           = $url."Referensi/kebutuhan_apd";
        $uid           = $base->dbgetone("SELECT data FROM configs_rs WHERE confname='user_kemenkes'");
        $pass          = $base->dbgetone("SELECT data FROM configs_rs WHERE confname='pas_kemenkes'");
        $type          = 'GET';
        $result        = $this->_send_request_nodata_kemenkes($url, $uid, $pass, $type);
        $respon        = json_decode($result, true);
        $no            = 1;
        foreach ($respon['kebutuhan_apd'] as $var => $val) {
            $arraykebutuhan[$val['id_kebutuhan']]=$val['kebutuhan'];
        }
        $tpl->assign(array(
            'TGL1'          => $tgl1,
            'TGL2'          => $tgl2,
            'VKODEBARANG'   => $kode_brg,
            'VNAMABARANG'   => $nama_brg,
            'combo_ruangan' => $rs->getMenu2('kode_gk',$kode_gk,false,false,0,"class='textbox' id='kode_gk'"),
        ));
        $ifirm_id_rs_online=$base->dbgetone("SELECT data FROM configs_rs WHERE confname='ifirm_id_kemkes'");
        if($kode_brg!=''){
            $addsql.=" AND aa.kode_brg='".$kode_brg."'";
        }
        if($nama_brg!=''){
            $addsql.=" AND cc.nama_brg='".$nama_brg."'";
        }
        if($kode_gk !=''){
            $addsql1.=" AND aa.kode_gk='".$kode_gk."'";
            $addsql.=" AND aa.kode_gk='".$kode_gk."'"; // task : SIRS Online - Ketersediaan Barang, 1. jumlah stok yang di kirim ke web kemenkes hanya hitung dari gudang medis rawat inap saja
        }

        $sql = "SELECT aa.kode_brg, cc.nama_brg, cc.kode_satuan, cc.kel_brg, 
                SUM(CASE WHEN (aa.gttid <> 20 AND aa.gttid <> 53 AND 
                DATE(aa.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2') AND aa.vol > 0 $addsql1) THEN 
                (aa.vol*bb.isikecil) ELSE 0 END) AS masuk,
                SUM(CASE WHEN (aa.gttid <> 20 AND aa.gttid <> 53 AND DATE(aa.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2') AND aa.vol < 0 AND kk.regpid IS NOT NULL $addsql1) THEN 
                            (aa.vol*bb.isikecil) ELSE 0 END) AS keluar,
                SUM(CASE WHEN (aa.gttid <> 20 AND aa.gttid <> 53 AND DATE(aa.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2') AND aa.vol < 0 AND jj.ifirm_id=$ifirm_id_rs_online) THEN 
                            (aa.vol*bb.isikecil) ELSE 0 END) AS keluar1,
                SUM(CASE WHEN ((aa.gttid = 20 OR aa.gttid = 53) AND DATE(aa.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2') $addsql1) THEN 
                            (aa.vol*bb.isikecil) ELSE 0 END) AS adj
                ,a.id_kebutuhan
            FROM  rs_online_mapping_barang a
                INNER JOIN mst_barang cc ON (a.mbid=cc.mbid)
                LEFT JOIN gl_transdetail aa ON (cc.kode_brg=aa.kode_brg)
                LEFT JOIN barang_satuan bb ON (aa.kode_brg=bb.kode_brg AND aa.kode_satuan=bb.kode_satuan)
                LEFT JOIN mst_kel_brg ff ON (ff.kel_brg=cc.kel_brg AND ff.coa_inv=aa.coaid)
                LEFT JOIN mst_setup_minimal dd ON(aa.kode_brg=dd.kode_brg AND aa.kode_gk=dd.kode_gk)
                LEFT JOIN gl_transtype ee ON (aa.gttid=ee.gttid)
                LEFT JOIN mst_supplier gg ON (gg.coid=aa.coid) 
                LEFT JOIN person hh ON (aa.create_id=hh.pid)
                LEFt JOIN regpatient jj ON (aa.regpid=jj.regpid)
                -- yg keluar lihat dari pasien yang covid saja
                LEFT JOIN (SELECT DISTINCT regpid FROM patient_icd WHERE icdid IN (37726, 38034)) kk ON aa.regpid = kk.regpid 
            WHERE 1=1
                $addsql
                AND aa.kode_brg IS NOT NULL AND aa.kode_gk IS NOT NULL AND aa.vol IS NOT NULL 
                AND aa.kode_satuan IS NOT NULL AND aa.reff_date NOTNULL
                AND (SUBSTRING(aa.log_data,1,7)<>'HD_ADM:' OR aa.log_data ISNULL) --- hide Hack data akibat retur
            GROUP BY aa.kode_brg, cc.nama_brg, cc.kel_brg,   
                     cc.kode_satuan,a.id_kebutuhan";

    //if($this->S['userdata']->pid==1) $this->myprint_r($sql);

    if ($this->get_var('xls') == 'yes')
    {
      $rs  = $base->dbQuery($sql);
    }
    else
    {
      foreach($this->P as $k => $v)
      {
        $add_link .= "&".$k."=".$v;
      } 
          
      foreach($this->Q as $k => $v)
      {
        if($k!='row' && $k!='mod' && $k!='cmd')
        $add_link .= "&".$k."=".$v;
      } 
      $row = $this->get_var('row',0);
      $link = '&mod='.$this->get_var('mod').'&cmd='.$this->get_var('cmd').''.$add_link;
      global $QUERY_STRING;
      $QUERY_STRING = $link; 
      $p = new TeraNavbar($base);
      $p->show_page_num=false;
      $rs = $p->Execute($sql,'50','50');
      $l = "";
      $links = $p->getlinks("all", "on");
      for ($y = 0; $y < count($links); $y++)
      {
         $l .= $links[$y] . "&nbsp;&nbsp;";
      }
    }
    
    $tpl->assign('PREVNEXT',$l);

        if ($rs->EOF) {
            $tpl->assign('row', "<tr><td colspan='10'>" . $base->getLang('Data tidak ditemukan') . "</td></tr>");
        }
        if($this->get_var('row')!=0){
            $no=1+$this->get_var('row')*50;
        }else{
            $no=1;
        }  
        $vid=0;
        while (!$rs->EOF) {
                $sql_stok = "SELECT
                     SUM(CASE WHEN DATE(aa.trans_date) < DATE('$tgl1') THEN (aa.vol*bb.isikecil) ELSE 0 END) AS stok_awal,
                     cc.nama_brg, cc.kode_satuan, cc.kel_brg, cc.kode_brg
                FROM gl_transdetail aa
                INNER JOIN barang_satuan bb ON (aa.kode_brg=bb.kode_brg AND aa.kode_satuan=bb.kode_satuan)
                INNER JOIN mst_barang cc ON (cc.kode_brg=aa.kode_brg)
                INNER JOIN mst_kel_brg ee ON (ee.kel_brg=cc.kel_brg AND ee.coa_inv=aa.coaid)
                LEFT JOIN mst_setup_minimal dd ON(aa.kode_brg=dd.kode_brg AND aa.kode_gk=dd.kode_gk)
                WHERE 1=1 AND
                    aa.kode_brg='".$rs->fields['kode_brg']."' $addsql1
                    AND aa.kode_brg IS NOT NULL AND aa.kode_gk IS NOT NULL AND aa.vol IS NOT NULL 
                    AND aa.kode_satuan IS NOT NULL AND aa.reff_date IS NOT NULL
                    AND (SUBSTRING(aa.log_data,1,7)<>'HD_ADM:' OR aa.log_data ISNULL)
                GROUP BY cc.kode_brg,cc.nama_brg,cc.kode_satuan,cc.kel_brg";
                 
                $rs_stok = $base->dbQuery($sql_stok);
                
                $awal  = $rs_stok->fields['stok_awal']; 
    
                $akhir = $awal + ($rs->fields['masuk'] + $rs->fields['keluar'] + $rs->fields['adj']);
                $tpl->assignDynamic('row', array(
                    'VID'           => $vid++,
                    'VNO'           => $no++,
                    'VNAMABARANG'   => $rs->fields['nama_brg'],
                    'VKODEBARANG'   => $rs->fields['kode_brg'],
                    'VMBID'         => $rs->fields['mbid'],
                    'VNAMAKEBUtUHAN'=> $arraykebutuhan[$rs->fields['id_kebutuhan']],
                    'VKELUAR'       => abs($rs->fields['keluar1']),
                    'VAKHIR'        => $akhir,
                    'VTERIMA'       => '0',//Masih Belum ada keterangan pengambilan dari mana
                ));
                $tpl->parseConcatDynamic('row');
            $rs->movenext();
        }
        $this->tpl = $tpl;
    }
    function sub_update_ket_meninggal($base){
        // if($this->S['userdata']->pid==1)$base->db->debug=true;
        $regpid=$this->get_var('regpid');
        $ketmeninggal=$this->get_var('ketmeninggal');
        $rs=$base->dbQuery("SELECT tipe_meninggal_covid FROM regpatient WHERE regpid=".$regpid);
        $record['tipe_meninggal_covid']=$ketmeninggal;
        $sqli = $base->db->getUpdateSQL($rs,$record);
        $ok= $base->dbQuery($sqli);
        if($ok){
          die('Data Berhasil Di Simpan');
        }else{
          die('Data Gagal Di Simpan');
        }
    }
    function sub_rekap_pasien_masuk_crontab($base)
    {
        $cekaktifrsonline=$base->dbGetone("SELECT data FROM configs_rs WHERE confname='bridging_rs_online_aktif'");
        if($cekaktifrsonline=='t'){
        $sql    ="SELECT e.tpcro_tampil,a.tdklanjut,b.no_reg,b.pid,e.tpcroid
                ,(CASE WHEN (b.is_inpatient='f' AND b.current_dept_nr!=18) THEN 'rj' WHEN b.is_inpatient='t' THEN 'ri' ELSE 'igd' END) as name_formal
                ,(CASE WHEN b.pid=0 THEN b.sex_bebas ELSE d.sex END) as jk
                ,(CASE WHEN b.pid=0 THEN b.nama_bebas ELSE d.name_real END) as name_real
                FROM rekap_pasien_covid a
                LEFT JOIN regpatient b on a.regpid=b.regpid
                LEFT JOIN department c ON b.current_dept_nr=c.did
                LEFT JOIN person d ON b.pid=d.pid
                LEFT JOIN tipe_pasien_covid_rs_online e ON a.tpcroid=e.tpcroid
                WHERE b.is_discharged='f'
                ORDER BY b.pid,b.reg_date DESC";
        $rs = $base->dbQuery($sql);
        if ($rs->EOF) {
            //die('Tidak Ada Data');
        }
        while (!$rs->EOF) {
            if($pidhead!=$rs->fields['pid']){
                $pidhead=$rs->fields['pid'];
                $arrayhitung[$rs->fields['name_formal']][$rs->fields['tpcroid']][$rs->fields['jk']]+=1;
            }
            $rs->movenext();
        }
        $kirimpasienmasuk=array('tanggal'       => date('Y-m-d'),
                                'igd_suspect_l' => ($arrayhitung['rj']['1']['m']==NULL)?'0':$arrayhitung['rj']['1']['m'],
                                'igd_suspect_p' => ($arrayhitung['rj']['1']['f']==NULL)?'0':$arrayhitung['rj']['1']['f'],
                                'igd_confirm_l' => ($arrayhitung['rj']['2']['m']==NULL)?'0':$arrayhitung['rj']['2']['m'],
                                'igd_confirm_p' => ($arrayhitung['rj']['2']['f']==NULL)?'0':$arrayhitung['rj']['2']['f'],
                                'rj_suspect_l'  => ($arrayhitung['igd']['1']['m']==NULL)?'0':$arrayhitung['igd']['1']['m'],
                                'rj_suspect_p'  => ($arrayhitung['igd']['1']['f']==NULL)?'0':$arrayhitung['igd']['1']['f'],
                                'rj_confirm_l'  => ($arrayhitung['igd']['2']['m']==NULL)?'0':$arrayhitung['igd']['2']['m'],
                                'rj_confirm_p'  => ($arrayhitung['igd']['2']['f']==NULL)?'0':$arrayhitung['igd']['2']['f'],
                                'ri_suspect_l'  => ($arrayhitung['ri']['1']['m']==NULL)?'0':$arrayhitung['ri']['1']['m'],
                                'ri_suspect_p'  => ($arrayhitung['ri']['1']['f']==NULL)?'0':$arrayhitung['ri']['1']['f'],
                                'ri_confirm_l'  => ($arrayhitung['ri']['2']['m']==NULL)?'0':$arrayhitung['ri']['2']['m'],
                                'ri_confirm_p'  => ($arrayhitung['ri']['2']['f']==NULL)?'0':$arrayhitung['ri']['2']['f']);
        
        //myprint_r($kirimpasienmasuk);
        $url           = $base->dbgetone("SELECT data FROM configs_rs WHERE confname='link_bridging_rs_online'");
        $url           = $url."LapV2/PasienMasuk";
        $uid           = $base->dbgetone("SELECT data FROM configs_rs WHERE confname='user_kemenkes'");
        $pass          = $base->dbgetone("SELECT data FROM configs_rs WHERE confname='pas_kemenkes'");
        $type          = 'POST';
        $result        = $this->_send_request_post_data_kemenkes($url, $uid, $pass, json_encode($kirimpasienmasuk), $type);
        $respon        = json_decode($result, true);
        //myprint_r($respon);
        die(json_encode($kirimpasienmasuk));
        }else{
        die('RS Online Sedang Di Non Aktifkan');
        }
    }

    function sub_rekap_pasien_komorbid_crontab($base)
    {
        $cekaktifrsonline=$base->dbGetone("SELECT data FROM configs_rs WHERE confname='bridging_rs_online_aktif'");
        if($cekaktifrsonline=='t'){
        $tgl1      = $this->get_var('tgl1',date('d-m-Y'));
        $jkroid      = $this->get_var('jkroid',1);
        $sql    ="SELECT e.tpcro_tampil,a.tdklanjut,b.no_reg,b.pid,g.jkro_tampil,a.jenisventi,f.jenis_ruangan_tampil,e.tpcroid,f.jrroid,g.jkroid
                ,(CASE WHEN (b.is_inpatient='f' AND b.current_dept_nr=18) THEN 'rj' WHEN b.is_inpatient='t' THEN 'ri' ELSE 'igd' END) as name_formal
                ,(CASE WHEN b.pid=0 THEN b.sex_bebas ELSE d.sex END) as jk
                ,(CASE WHEN b.pid=0 THEN b.nama_bebas ELSE d.name_real END) as name_real
                FROM rekap_pasien_covid a
                LEFT JOIN regpatient b on a.regpid=b.regpid
                LEFT JOIN department c ON b.current_dept_nr=c.did
                LEFT JOIN person d ON b.pid=d.pid
                LEFT JOIN tipe_pasien_covid_rs_online e ON a.tpcroid=e.tpcroid
                LEFT JOIN jenis_ruangan_rs_online f ON a.jrroid=f.jrroid
                LEFT JOIN jenis_komorbid_rs_online g ON a.jkroid=g.jkroid
                WHERE b.is_discharged='f' AND a.jkroid=$jkroid
                ORDER BY b.pid,b.reg_date DESC";
        $rs = $base->dbQuery($sql);
        if ($rs->EOF) {
            //die('Tidak Ada Data');
        }
        $no=1;
        while (!$rs->EOF) {
            if($pidhead!=$rs->fields['pid']){
                $pidhead=$rs->fields['pid'];
                $arrayhitung[$rs->fields['jkroid']][$rs->fields['jrroid']][$rs->fields['tpcroid']][$rs->fields['jk']]+=1;
            }
            $rs->movenext();
        }

        $kirimpasienmasuk=array('tanggal'       => date('Y-m-d'),
                                'icu_dengan_ventilator_suspect_l'=>($arrayhitung['1']['1']['1']['m']==NULL)?'0':$arrayhitung['1']['1']['1']['m'],
                                'icu_dengan_ventilator_suspect_p'=>($arrayhitung['1']['1']['1']['f']==NULL)?'0':$arrayhitung['1']['1']['1']['f'],
                                'icu_dengan_ventilator_confirm_l'=>($arrayhitung['1']['1']['2']['m']==NULL)?'0':$arrayhitung['1']['1']['2']['m'],
                                'icu_dengan_ventilator_confirm_p'=>($arrayhitung['1']['1']['2']['f']==NULL)?'0':$arrayhitung['1']['1']['2']['f'],
                                'icu_tanpa_ventilator_suspect_l'=>($arrayhitung['1']['2']['1']['m']==NULL)?'0':$arrayhitung['1']['2']['1']['m'],
                                'icu_tanpa_ventilator_suspect_p'=>($arrayhitung['1']['2']['1']['f']==NULL)?'0':$arrayhitung['1']['2']['1']['f'],
                                'icu_tanpa_ventilator_confirm_l'=>($arrayhitung['1']['2']['2']['m']==NULL)?'0':$arrayhitung['1']['2']['2']['m'],
                                'icu_tanpa_ventilator_confirm_p'=>($arrayhitung['1']['2']['2']['f']==NULL)?'0':$arrayhitung['1']['2']['2']['f'],
                                'icu_tekanan_negatif_dengan_ventilator_suspect_l'=>($arrayhitung['1']['3']['1']['m']==NULL)?'0':$arrayhitung['1']['3']['1']['m'],
                                'icu_tekanan_negatif_dengan_ventilator_suspect_p'=>($arrayhitung['1']['3']['1']['f']==NULL)?'0':$arrayhitung['1']['3']['1']['f'],
                                'icu_tekanan_negatif_dengan_ventilator_confim_l'=>($arrayhitung['1']['3']['2']['m']==NULL)?'0':$arrayhitung['1']['3']['2']['m'],
                                'icu_tekanan_negatif_dengan_ventilator_confim_p'=>($arrayhitung['1']['3']['2']['f']==NULL)?'0':$arrayhitung['1']['3']['2']['f'],
                                'icu_tekanan_negatif_tanpa_ventilator_suspect_l'=>($arrayhitung['1']['4']['1']['m']==NULL)?'0':$arrayhitung['1']['4']['1']['m'],
                                'icu_tekanan_negatif_tanpa_ventilator_suspect_p'=>($arrayhitung['1']['4']['1']['f']==NULL)?'0':$arrayhitung['1']['4']['1']['f'],
                                'icu_tekanan_negatif_tanpa_ventilator_confirm_l'=>($arrayhitung['1']['4']['2']['m']==NULL)?'0':$arrayhitung['1']['4']['2']['m'],
                                'icu_tekanan_negatif_tanpa_ventilator_confirm_p'=>($arrayhitung['1']['4']['2']['f']==NULL)?'0':$arrayhitung['1']['4']['2']['f'],
                                'isolasi_tekanan_negatif_suspect_l'=>($arrayhitung['1']['5']['1']['m']==NULL)?'0':$arrayhitung['1']['5']['1']['m'],
                                'isolasi_tekanan_negatif_suspect_p'=>($arrayhitung['1']['5']['1']['f']==NULL)?'0':$arrayhitung['1']['5']['1']['f'],
                                'isolasi_tekanan_negatif_confirm_l'=>($arrayhitung['1']['5']['2']['m']==NULL)?'0':$arrayhitung['1']['5']['2']['m'],
                                'isolasi_tekanan_negatif_confirm_p'=>($arrayhitung['1']['5']['2']['f']==NULL)?'0':$arrayhitung['1']['5']['2']['f'],
                                'isolasi_tanpa_tekanan_negatif_suspect_l'=>($arrayhitung['1']['6']['1']['m']==NULL)?'0':$arrayhitung['1']['6']['1']['m'],
                                'isolasi_tanpa_tekanan_negatif_suspect_p'=>($arrayhitung['1']['6']['1']['f']==NULL)?'0':$arrayhitung['1']['6']['1']['f'],
                                'isolasi_tanpa_tekanan_negatif_confirm_l'=>($arrayhitung['1']['6']['2']['m']==NULL)?'0':$arrayhitung['1']['6']['2']['m'],
                                'isolasi_tanpa_tekanan_negatif_confirm_p'=>($arrayhitung['1']['6']['2']['f']==NULL)?'0':$arrayhitung['1']['6']['2']['f'],
                                'picu_khusus_covid_suspect_l'=>($arrayhitung['1']['7']['1']['m']==NULL)?'0':$arrayhitung['1']['7']['1']['m'],
                                'picu_khusus_covid_suspect_p'=>($arrayhitung['1']['7']['1']['f']==NULL)?'0':$arrayhitung['1']['7']['1']['f'],
                                'picu_khusus_covid_confirm_l'=>($arrayhitung['1']['7']['2']['m']==NULL)?'0':$arrayhitung['1']['7']['2']['m'],
                                'picu_khusus_covid_confirm_p'=>($arrayhitung['1']['7']['2']['f']==NULL)?'0':$arrayhitung['1']['7']['2']['f'],
                                'nicu_khusus_covid_suspect_l'=>($arrayhitung['1']['8']['1']['m']==NULL)?'0':$arrayhitung['1']['8']['1']['m'],
                                'nicu_khusus_covid_suspect_p'=>($arrayhitung['1']['8']['1']['f']==NULL)?'0':$arrayhitung['1']['8']['1']['f'],
                                'nicu_khusus_covid_confirm_l'=>($arrayhitung['1']['8']['2']['m']==NULL)?'0':$arrayhitung['1']['8']['2']['m'],
                                'nicu_khusus_covid_confirm_p'=>($arrayhitung['1']['8']['2']['f']==NULL)?'0':$arrayhitung['1']['8']['2']['f']);
        $url           = $base->dbgetone("SELECT data FROM configs_rs WHERE confname='link_bridging_rs_online'");
        $url           = $url."LapV2/PasienDirawatKomorbid";
        $uid           = $base->dbgetone("SELECT data FROM configs_rs WHERE confname='user_kemenkes'");
        $pass          = $base->dbgetone("SELECT data FROM configs_rs WHERE confname='pas_kemenkes'");
        $type          = 'POST';
        $result        = $this->_send_request_post_data_kemenkes($url, $uid, $pass, json_encode($kirimpasienmasuk), $type);
        $respon        = json_decode($result, true);
        die(json_encode($kirimpasienmasuk));
        }else{
        die('RS Online Sedang Di Non Aktifkan');
        }
    }

    function sub_rekap_pasien_non_komorbid_crontab($base)
    {
        $cekaktifrsonline=$base->dbGetone("SELECT data FROM configs_rs WHERE confname='bridging_rs_online_aktif'");
        if($cekaktifrsonline=='t'){
        $tgl1      = $this->get_var('tgl1',date('d-m-Y'));
        $jkroid      = $this->get_var('jkroid',2);
        $sql    ="SELECT e.tpcro_tampil,a.tdklanjut,b.no_reg,b.pid,g.jkro_tampil,a.jenisventi,f.jenis_ruangan_tampil,e.tpcroid,f.jrroid,g.jkroid
                ,(CASE WHEN (b.is_inpatient='f' AND b.current_dept_nr=18) THEN 'rj' WHEN b.is_inpatient='t' THEN 'ri' ELSE 'igd' END) as name_formal
                ,(CASE WHEN b.pid=0 THEN b.sex_bebas ELSE d.sex END) as jk
                ,(CASE WHEN b.pid=0 THEN b.nama_bebas ELSE d.name_real END) as name_real
                FROM rekap_pasien_covid a
                LEFT JOIN regpatient b on a.regpid=b.regpid
                LEFT JOIN department c ON b.current_dept_nr=c.did
                LEFT JOIN person d ON b.pid=d.pid
                LEFT JOIN tipe_pasien_covid_rs_online e ON a.tpcroid=e.tpcroid
                LEFT JOIN jenis_ruangan_rs_online f ON a.jrroid=f.jrroid
                LEFT JOIN jenis_komorbid_rs_online g ON a.jkroid=g.jkroid
                WHERE b.is_discharged='f' AND a.jkroid=$jkroid
                ORDER BY b.pid,b.reg_date DESC";
        $rs = $base->dbQuery($sql);
        if ($rs->EOF) {
            //die('Tidak Ada Data');
        }
        $no=1;
        while (!$rs->EOF) {
            if($pidhead!=$rs->fields['pid']){
                $pidhead=$rs->fields['pid'];
                $arrayhitung[$rs->fields['jkroid']][$rs->fields['jrroid']][$rs->fields['tpcroid']][$rs->fields['jk']]+=1;
            }
            $rs->movenext();
        }

        $kirimpasienmasuk=array('tanggal'       => date('Y-m-d'),
                                'icu_dengan_ventilator_suspect_l'=>($arrayhitung['2']['1']['1']['m']==NULL)?'0':$arrayhitung['2']['1']['1']['m'],
                                'icu_dengan_ventilator_suspect_p'=>($arrayhitung['2']['1']['1']['f']==NULL)?'0':$arrayhitung['2']['1']['1']['f'],
                                'icu_dengan_ventilator_confirm_l'=>($arrayhitung['2']['1']['2']['m']==NULL)?'0':$arrayhitung['2']['1']['2']['m'],
                                'icu_dengan_ventilator_confirm_p'=>($arrayhitung['2']['1']['2']['f']==NULL)?'0':$arrayhitung['2']['1']['2']['f'],
                                'icu_tanpa_ventilator_suspect_l'=>($arrayhitung['2']['2']['1']['m']==NULL)?'0':$arrayhitung['2']['2']['1']['m'],
                                'icu_tanpa_ventilator_suspect_p'=>($arrayhitung['2']['2']['1']['f']==NULL)?'0':$arrayhitung['2']['2']['1']['f'],
                                'icu_tanpa_ventilator_confirm_l'=>($arrayhitung['2']['2']['2']['m']==NULL)?'0':$arrayhitung['2']['2']['2']['m'],
                                'icu_tanpa_ventilator_confirm_p'=>($arrayhitung['2']['2']['2']['f']==NULL)?'0':$arrayhitung['2']['2']['2']['f'],
                                'icu_tekanan_negatif_dengan_ventilator_suspect_l'=>($arrayhitung['2']['3']['1']['m']==NULL)?'0':$arrayhitung['2']['3']['1']['m'],
                                'icu_tekanan_negatif_dengan_ventilator_suspect_p'=>($arrayhitung['2']['3']['1']['f']==NULL)?'0':$arrayhitung['2']['3']['1']['f'],
                                'icu_tekanan_negatif_dengan_ventilator_confim_l'=>($arrayhitung['2']['3']['2']['m']==NULL)?'0':$arrayhitung['2']['3']['2']['m'],
                                'icu_tekanan_negatif_dengan_ventilator_confim_p'=>($arrayhitung['2']['3']['2']['f']==NULL)?'0':$arrayhitung['2']['3']['2']['f'],
                                'icu_tekanan_negatif_tanpa_ventilator_suspect_l'=>($arrayhitung['2']['4']['1']['m']==NULL)?'0':$arrayhitung['2']['4']['1']['m'],
                                'icu_tekanan_negatif_tanpa_ventilator_suspect_p'=>($arrayhitung['2']['4']['1']['f']==NULL)?'0':$arrayhitung['2']['4']['1']['f'],
                                'icu_tekanan_negatif_tanpa_ventilator_confirm_l'=>($arrayhitung['2']['4']['2']['m']==NULL)?'0':$arrayhitung['2']['4']['2']['m'],
                                'icu_tekanan_negatif_tanpa_ventilator_confirm_p'=>($arrayhitung['2']['4']['2']['f']==NULL)?'0':$arrayhitung['2']['4']['2']['f'],
                                'isolasi_tekanan_negatif_suspect_l'=>($arrayhitung['2']['5']['1']['m']==NULL)?'0':$arrayhitung['2']['5']['1']['m'],
                                'isolasi_tekanan_negatif_suspect_p'=>($arrayhitung['2']['5']['1']['f']==NULL)?'0':$arrayhitung['2']['5']['1']['f'],
                                'isolasi_tekanan_negatif_confirm_l'=>($arrayhitung['2']['5']['2']['m']==NULL)?'0':$arrayhitung['2']['5']['2']['m'],
                                'isolasi_tekanan_negatif_confirm_p'=>($arrayhitung['2']['5']['2']['f']==NULL)?'0':$arrayhitung['2']['5']['2']['f'],
                                'isolasi_tanpa_tekanan_negatif_suspect_l'=>($arrayhitung['2']['6']['1']['m']==NULL)?'0':$arrayhitung['2']['6']['1']['m'],
                                'isolasi_tanpa_tekanan_negatif_suspect_p'=>($arrayhitung['2']['6']['1']['f']==NULL)?'0':$arrayhitung['2']['6']['1']['f'],
                                'isolasi_tanpa_tekanan_negatif_confirm_l'=>($arrayhitung['2']['6']['2']['m']==NULL)?'0':$arrayhitung['2']['6']['2']['m'],
                                'isolasi_tanpa_tekanan_negatif_confirm_p'=>($arrayhitung['2']['6']['2']['f']==NULL)?'0':$arrayhitung['2']['6']['2']['f'],
                                'picu_khusus_covid_suspect_l'=>($arrayhitung['2']['7']['1']['m']==NULL)?'0':$arrayhitung['2']['7']['1']['m'],
                                'picu_khusus_covid_suspect_p'=>($arrayhitung['2']['7']['1']['f']==NULL)?'0':$arrayhitung['2']['7']['1']['f'],
                                'picu_khusus_covid_confirm_l'=>($arrayhitung['2']['7']['2']['m']==NULL)?'0':$arrayhitung['2']['7']['2']['m'],
                                'picu_khusus_covid_confirm_p'=>($arrayhitung['2']['7']['2']['f']==NULL)?'0':$arrayhitung['2']['7']['2']['f'],
                                'nicu_khusus_covid_suspect_l'=>($arrayhitung['2']['8']['1']['m']==NULL)?'0':$arrayhitung['2']['8']['1']['m'],
                                'nicu_khusus_covid_suspect_p'=>($arrayhitung['2']['8']['1']['f']==NULL)?'0':$arrayhitung['2']['8']['1']['f'],
                                'nicu_khusus_covid_confirm_l'=>($arrayhitung['2']['8']['2']['m']==NULL)?'0':$arrayhitung['2']['8']['2']['m'],
                                'nicu_khusus_covid_confirm_p'=>($arrayhitung['2']['8']['2']['f']==NULL)?'0':$arrayhitung['2']['8']['2']['f']);
        $url           = $base->dbgetone("SELECT data FROM configs_rs WHERE confname='link_bridging_rs_online'");
        $url           = $url."LapV2/PasienDirawatTanpaKom";
        $uid           = $base->dbgetone("SELECT data FROM configs_rs WHERE confname='user_kemenkes'");
        $pass          = $base->dbgetone("SELECT data FROM configs_rs WHERE confname='pas_kemenkes'");
        $type          = 'POST';
        $result        = $this->_send_request_post_data_kemenkes($url, $uid, $pass, json_encode($kirimpasienmasuk), $type);
        $respon        = json_decode($result, true);
        die(json_encode($kirimpasienmasuk));
        }else{
        die('RS Online Sedang Di Non Aktifkan');
        }
    }

    function sub_rekap_pasien_keluar_crontab($base)
    {
        $cekaktifrsonline=$base->dbGetone("SELECT data FROM configs_rs WHERE confname='bridging_rs_online_aktif'");
        if($cekaktifrsonline=='t'){
        $no_reg      = $this->get_var('no_reg');
        $no_rm      = $this->get_var('no_rm');
        $sql    ="SELECT e.tpcro_tampil,a.tdklanjut,b.no_reg,b.pid,e.tpcroid,b.reg_status,g.jkro_tampil,a.jenisventi,f.jenis_ruangan_tampil,f.jrroid,g.jkroid,b.tipe_meninggal_covid
                ,(CASE WHEN (b.is_inpatient='f' AND b.current_dept_nr!=18) THEN 'rj' WHEN b.is_inpatient='t' THEN 'ri' ELSE 'igd' END) as name_formal
                ,(CASE WHEN b.pid=0 THEN b.sex_bebas ELSE d.sex END) as jk
                ,(CASE WHEN b.pid=0 THEN b.nama_bebas ELSE d.name_real END) as name_real
                ,age((CASE WHEN b.pid=0 THEN b.lahir_bebas ELSE d.date_birth END)) as umur
                ,EXTRACT('year' FROM age((CASE WHEN b.pid=0 THEN b.lahir_bebas ELSE d.date_birth END))) as tahun
                ,date(b.discharge_date)-date((CASE WHEN b.pid=0 THEN b.lahir_bebas ELSE d.date_birth END)) as hari
                ,a.regpid
                FROM rekap_pasien_covid a
                LEFT JOIN regpatient b on a.regpid=b.regpid
                LEFT JOIN department c ON b.current_dept_nr=c.did
                LEFT JOIN person d ON b.pid=d.pid
                LEFT JOIN tipe_pasien_covid_rs_online e ON a.tpcroid=e.tpcroid
                LEFT JOIN jenis_ruangan_rs_online f ON a.jrroid=f.jrroid
                LEFT JOIN jenis_komorbid_rs_online g ON a.jkroid=g.jkroid
                WHERE b.is_discharged='t' AND a.tpcroid!='0' AND b.is_inpatient='t'
                ORDER BY b.pid,b.reg_date DESC";
        $rs = $base->dbQuery($sql);
        if ($rs->EOF) {
            //die('Tidak Ada Data');
        }
        $no=1;
        while (!$rs->EOF) {
            if($pidhead!=$rs->fields['pid']){
                $pidhead=$rs->fields['pid'];
                if($rs->fields['tahun']==0){
                    if($rs->fields['hari']<=6){
                        $kelompok_usia='Prenatal';
                    }elseif($rs->fields['hari']<=28){
                        $kelompok_usia='Neonatal';
                    }else{
                        $kelompok_usia='Bayi';
                    }
                }else{
                    if($rs->fields['tahun']<=4){
                        $kelompok_usia='Balita';
                    }elseif($rs->fields['tahun']<=18){
                        $kelompok_usia='Anak';
                    }elseif($rs->fields['tahun']<=40){
                        $kelompok_usia='Remaja';
                    }elseif($rs->fields['tahun']<=60){
                        $kelompok_usia='Dewasa';
                    }else{
                        $kelompok_usia='Lansia';
                    }
                }
                if($rs->fields['reg_status']=='sembuh' || $rs->fields['reg_status']=='discarded' || $rs->fields['reg_status']=='rujuk' || $rs->fields['reg_status']=='isolasi_mandiri' || $rs->fields['reg_status']=='permintaan_sendiri'){
                    $arrayhitung[$rs->fields['reg_status']]+=1;
                }elseif($rs->fields['tipe_meninggal_covid']=='meninggal_konfirmasi' || $rs->fields['tipe_meninggal_covid']=='meninggal_discarded'){
                    $arrayhitung[$rs->fields['tipe_meninggal_covid']][$rs->fields['jkroid']]+=1;
                }else{
                    $arrayhitung[$rs->fields['tipe_meninggal_covid']][$kelompok_usia][$rs->fields['jkroid']]+=1;
                }
            }
            $rs->movenext();
        }
        $kirimpasienmasuk=array('tanggal'       => date('Y-m-d'),
                                'sembuh'=>($arrayhitung['sembuh']==NULL)?'0':$arrayhitung['sembuh'],
                                'discarded'=>($arrayhitung['discarded']==NULL)?'0':$arrayhitung['discarded'],
                                'meninggal_komorbid'=>($arrayhitung['meninggal_konfirmasi']['1']==NULL)?'0':$arrayhitung['meninggal_konfirmasi']['1'],
                                'meninggal_tanpa_komorbid'=>($arrayhitung['meninggal_konfirmasi']['2']==NULL)?'0':$arrayhitung['meninggal_konfirmasi']['2'],
                                'meninggal_prob_pre_komorbid'=>($arrayhitung['meninggal_probable']['Prenatal']['1']==NULL)?'0':$arrayhitung['meninggal_probable']['Prenatal']['1'],
                                'meninggal_prob_neo_komorbid'=>($arrayhitung['meninggal_probable']['Neonatal']['1']==NULL)?'0':$arrayhitung['meninggal_probable']['Neonatal']['1'],
                                'meninggal_prob_bayi_komorbid'=>($arrayhitung['meninggal_probable']['Bayi']['1']==NULL)?'0':$arrayhitung['meninggal_probable']['Bayi']['1'],
                                'meninggal_prob_balita_komorbid'=>($arrayhitung['meninggal_probable']['Balita']['1']==NULL)?'0':$arrayhitung['meninggal_probable']['Balita']['1'],
                                'meninggal_prob_anak_komorbid'=>($arrayhitung['meninggal_probable']['Anak']['1']==NULL)?'0':$arrayhitung['meninggal_probable']['Anak']['1'],
                                'meninggal_prob_remaja_komorbid'=>($arrayhitung['meninggal_probable']['Remaja']['1']==NULL)?'0':$arrayhitung['meninggal_probable']['Remaja']['1'],
                                'meninggal_prob_dws_komorbid'=>($arrayhitung['meninggal_probable']['Dewasa']['1']==NULL)?'0':$arrayhitung['meninggal_probable']['Dewasa']['1'],
                                'meninggal_prob_lansia_komorbid'=>($arrayhitung['meninggal_probable']['Lansia']['1']==NULL)?'0':$arrayhitung['meninggal_probable']['Lansia']['1'],
                                'meninggal_prob_pre_tanpa_komorbid'=>($arrayhitung['meninggal_probable']['Prenatal']['2']==NULL)?'0':$arrayhitung['meninggal_probable']['Prenatal']['2'],
                                'meninggal_prob_neo_tanpa_komorbid'=>($arrayhitung['meninggal_probable']['Neonatal']['2']==NULL)?'0':$arrayhitung['meninggal_probable']['Neonatal']['2'],
                                'meninggal_prob_bayi_tanpa_komorbid'=>($arrayhitung['meninggal_probable']['Bayi']['2']==NULL)?'0':$arrayhitung['meninggal_probable']['Bayi']['2'],
                                'meninggal_prob_balita_tanpa_komorbid'=>($arrayhitung['meninggal_probable']['Balita']['2']==NULL)?'0':$arrayhitung['meninggal_probable']['Balita']['2'],
                                'meninggal_prob_anak_tanpa_komorbid'=>($arrayhitung['meninggal_probable']['Anak']['2']==NULL)?'0':$arrayhitung['meninggal_probable']['Anak']['2'],
                                'meninggal_prob_remaja_tanpa_komorbid'=>($arrayhitung['meninggal_probable']['Remaja']['2']==NULL)?'0':$arrayhitung['meninggal_probable']['Remaja']['2'],
                                'meninggal_prob_dws_tanpa_komorbid'=>($arrayhitung['meninggal_probable']['Dewasa']['2']==NULL)?'0':$arrayhitung['meninggal_probable']['Dewasa']['2'],
                                'meninggal_prob_lansia_tanpa_komorbid'=>($arrayhitung['meninggal_probable']['Lansia']['2']==NULL)?'0':$arrayhitung['meninggal_probable']['Lansia']['2'],
                                'meninggal_discarded_komorbid'=>($arrayhitung['meninggal_discarded']['1']==NULL)?'0':$arrayhitung['meninggal_discarded']['1'],
                                'meninggal_discarded_tanpa_komorbid'=>($arrayhitung['meninggal_discarded']['2']==NULL)?'0':$arrayhitung['meninggal_discarded']['2'],
                                'dirujuk'=>($arrayhitung['rujuk']==NULL)?'0':$arrayhitung['rujuk'],
                                'isman'=>($arrayhitung['isolasi_mandiri']==NULL)?'0':$arrayhitung['isolasi_mandiri'],
                                'aps'=>($arrayhitung['permintaan_sendiri']==NULL)?'0':$arrayhitung['permintaan_sendiri']);
        $url           = $base->dbgetone("SELECT data FROM configs_rs WHERE confname='link_bridging_rs_online'");
        $url           = $url."LapV2/PasienKeluar";
        $uid           = $base->dbgetone("SELECT data FROM configs_rs WHERE confname='user_kemenkes'");
        $pass          = $base->dbgetone("SELECT data FROM configs_rs WHERE confname='pas_kemenkes'");
        $type          = 'POST';
        $result        = $this->_send_request_post_data_kemenkes($url, $uid, $pass, json_encode($kirimpasienmasuk), $type);
        $respon        = json_decode($result, true);
        die(json_encode($kirimpasienmasuk));
        }else{
        die('RS Online Sedang Di Non Aktifkan');
        }
    }
    function sub_rekap_pasien_masuk_kemenkes($base)
    {
        $tpl = $base->_get_tpl('rsonline/monitoring_pasien_masuk_kemenkes.html');

        $tpl->defineDynamicBlock('row');
        $url           = $base->dbgetone("SELECT data FROM configs_rs WHERE confname='link_bridging_rs_online'");
        $url           = $url."LapV2/PasienMasuk";
        $uid           = $base->dbgetone("SELECT data FROM configs_rs WHERE confname='user_kemenkes'");
        $pass          = $base->dbgetone("SELECT data FROM configs_rs WHERE confname='pas_kemenkes'");
        $result        = $this->_send_request_nodata_kemenkes($url, $uid, $pass, 'GET');
        $data_pasien_masuk_kemenkes = json_decode($result, true);
        //die();
        //myprint_r($data_pasien_masuk_kemenkes);
        foreach ($data_pasien_masuk_kemenkes['RekapPasienMasuk'] as $var => $arrayhitung) {
            //myprint_r($arrayhitung);
            $tpl->assignDynamic('row', array(
               'VTANGGAL'    => date('d-m-Y',strtotime($arrayhitung['tanggal'])),
               'vjalsuslaki' => $arrayhitung['rj_suspect_l'],
               'vjalsusperm' => $arrayhitung['rj_suspect_p'],
               'vjalkonlaki' => $arrayhitung['rj_confirm_l'],
               'vjalkonperm' => $arrayhitung['rj_confirm_p'],
               'vigdsuslaki' => $arrayhitung['igd_suspect_l'],
               'vigdsusperm' => $arrayhitung['igd_suspect_p'],
               'vigdkonlaki' => $arrayhitung['igd_confirm_l'],
               'vigdkonperm' => $arrayhitung['igd_confirm_p'],
               'vnapsuslaki' => $arrayhitung['ri_suspect_l'],
               'vnapsusperm' => $arrayhitung['ri_suspect_p'],
               'vnapkonlaki' => $arrayhitung['ri_confirm_l'],
               'vnapkonperm' => $arrayhitung['ri_confirm_p'],
               'VTGLDELETE'  => $arrayhitung['tanggal'],
            ));
            $tpl->parseConcatDynamic('row');
        }

        $this->tpl = $tpl;
    }

    function sub_rekap_pasien_komorbid_kemenkes($base)
    {
        //$base->db->debug = true;
        $tpl = $base->_get_tpl('rsonline/monitoring_pasien_komorbid_kemenkes.html');
        
        $tpl->defineDynamicBlock('row');
        $jkroid        = $this->get_var('jkroid',1);
        $url           = $base->dbgetone("SELECT data FROM configs_rs WHERE confname='link_bridging_rs_online'");
        if($jkroid==1){
          $url           = $url."LapV2/PasienDirawatKomorbid";
          $typekomor     = 'RekapPasienDirawatKomorbid';
        }else{
          $url           = $url."LapV2/PasienDirawatTanpaKomorbid";
          $typekomor     = 'RekapPasienDirawatTanpaKomorbid';
        }
        $uid           = $base->dbgetone("SELECT data FROM configs_rs WHERE confname='user_kemenkes'");
        $pass          = $base->dbgetone("SELECT data FROM configs_rs WHERE confname='pas_kemenkes'");
        $result        = $this->_send_request_nodata_kemenkes($url, $uid, $pass, 'GET');
        $data_pasien_masuk_kemenkes = json_decode($result, true);
        $sql_cb_komorbid = "SELECT jkro_tampil,jkroid FROM jenis_komorbid_rs_online";
        $rscbkomorbid = $base->dbquery($sql_cb_komorbid);
        $cmbkomorbid = $rscbkomorbid->getmenu2('jkroid', $jkroid, false, false, 0, 'class="textbox"');
        $tpl->assign(array(
              'VTIPEKOMORBIDT'=>($jkroid==1)?'Dengan Komorbid':'Tanpa Komorbid',
              'VCBKOMORBID'=>$cmbkomorbid
        ));
        //myprint_r($data_pasien_masuk_kemenkes);
        foreach ($data_pasien_masuk_kemenkes[$typekomor] as $var => $arrayhitung) {
            $tpl->assignDynamic('row', array(
               'VTANGGAL'     => date('d-m-Y',strtotime($arrayhitung['tanggal'])),
               'vdkidvsl'     => $arrayhitung['icu_dengan_ventilator_suspect_l'],
               'vdkidvsp'     => $arrayhitung['icu_dengan_ventilator_suspect_p'],
               'vdkidvkl'     => $arrayhitung['icu_dengan_ventilator_confirm_l'],
               'vdkidvkp'     => $arrayhitung['icu_dengan_ventilator_confirm_p'],
               'vdkitvsl'     => $arrayhitung['icu_tanpa_ventilator_suspect_l'],
               'vdkitvsp'     => $arrayhitung['icu_tanpa_ventilator_suspect_p'],
               'vdkitvkl'     => $arrayhitung['icu_tanpa_ventilator_confirm_l'],
               'vdkitvkp'     => $arrayhitung['icu_tanpa_ventilator_confirm_p'],
               'vdkitndvsl'   => $arrayhitung['icu_tekanan_negatif_dengan_ventilator_suspect_l'],
               'vdkitndvsp'   => $arrayhitung['icu_tekanan_negatif_dengan_ventilator_suspect_p'],
               'vdkitndvkl'   => $arrayhitung['icu_tekanan_negatif_dengan_ventilator_confirm_l'],
               'vdkitndvkp'   => $arrayhitung['icu_tekanan_negatif_dengan_ventilator_confirm_p'],
               'vdkittntvsl'  => $arrayhitung['icu_tekanan_negatif_tanpa_ventilator_suspect_l'],
               'vdkittntvsp'  => $arrayhitung['icu_tekanan_negatif_tanpa_ventilator_suspect_p'],
               'vdkittntvkl'  => $arrayhitung['icu_tekanan_negatif_tanpa_ventilator_confirm_l'],
               'vdkittntvkp'  => $arrayhitung['icu_tekanan_negatif_tanpa_ventilator_confirm_p'],
               'vdkitnsl'     => $arrayhitung['isolasi_tekanan_negatif_suspect_l'],
               'vdkitnsp'     => $arrayhitung['isolasi_tekanan_negatif_suspect_p'],
               'vdkitnkl'     => $arrayhitung['isolasi_tekanan_negatif_confirm_l'],
               'vdkitnkp'     => $arrayhitung['isolasi_tekanan_negatif_confirm_p'],
               'vdkittnsl'    => $arrayhitung['isolasi_tanpa_tekanan_negatif_suspect_l'],
               'vdkittnsp'    => $arrayhitung['isolasi_tanpa_tekanan_negatif_suspect_p'],
               'vdkittnkl'    => $arrayhitung['isolasi_tanpa_tekanan_negatif_confirm_l'],
               'vdkittnkp'    => $arrayhitung['isolasi_tanpa_tekanan_negatif_confirm_p'],
               'vdknisl'      => $arrayhitung['nicu_khusus_covid_suspect_l'],
               'vdknisp'      => $arrayhitung['nicu_khusus_covid_suspect_p'],
               'vdknikl'      => $arrayhitung['nicu_khusus_covid_confirm_l'],
               'vdknikp'      => $arrayhitung['nicu_khusus_covid_confirm_p'],
               'vdkpisl'      => $arrayhitung['picu_khusus_covid_suspect_l'],
               'vdkpisp'      => $arrayhitung['picu_khusus_covid_suspect_p'],
               'vdkpikl'      => $arrayhitung['picu_khusus_covid_confirm_l'],
               'vdkpikp'      => $arrayhitung['picu_khusus_covid_confirm_p'],
            ));
            $tpl->parseConcatDynamic('row');
        }
        $this->tpl = $tpl;
    }

    function sub_rekap_pasien_keluar_kemenkes($base)
    {
        $tpl = $base->_get_tpl('rsonline/rekap_monitoring_pasien_keluar.html');
        
        $tpl->defineDynamicBlock('row');
        $tpl->defineDynamicBlock('referen');
        $url           = $base->dbgetone("SELECT data FROM configs_rs WHERE confname='link_bridging_rs_online'");
        $url           = $url."LapV2/PasienKeluar";
        $uid           = $base->dbgetone("SELECT data FROM configs_rs WHERE confname='user_kemenkes'");
        $pass          = $base->dbgetone("SELECT data FROM configs_rs WHERE confname='pas_kemenkes'");
        $result        = $this->_send_request_nodata_kemenkes($url, $uid, $pass, 'GET');
        $data_pasien_masuk_kemenkes = json_decode($result, true);
        //die();
        //myprint_r($data_pasien_masuk_kemenkes);
        foreach ($data_pasien_masuk_kemenkes['RekapPasienKeluar'] as $var => $arrayhitung) {
            //myprint_r($arrayhitung);
            $tpl->assignDynamic('row', array(
              'VTANGGAL'     => date('d-m-Y',strtotime($arrayhitung['tanggal'])),
              'VSEMBUH'       => $arrayhitung['sembuh'],
              'VSEMBUH'       => $arrayhitung['sembuh'],
              'VDISCARDER'    => $arrayhitung['discarded'],
              'VMENKONDE'     => $arrayhitung['meninggal_komorbid'],
              'VMENKONNO'     => $arrayhitung['meninggal_tanpa_komorbid'],
              'VMENPROPREDE'  => $arrayhitung['meninggal_prob_pre_komorbid'],
              'VMENPROPRENO'  => $arrayhitung['meninggal_prob_neo_komorbid'],
              'VMENPRONEODE'  => $arrayhitung['meninggal_prob_bayi_komorbid'],
              'VMENPRONEONO'  => $arrayhitung['meninggal_prob_balita_komorbid'],
              'VMENPROBAYDE'  => $arrayhitung['meninggal_prob_anak_komorbid'],
              'VMENPROBAYNO'  => $arrayhitung['meninggal_prob_remaja_komorbid'],
              'VMENPROBALDE'  => $arrayhitung['meninggal_prob_dws_komorbid'],
              'VMENPROBALNO'  => $arrayhitung['meninggal_prob_lansia_komorbid'],
              'VMENPROANADE'  => $arrayhitung['meninggal_prob_pre_tanpa_komorbid'],
              'VMENPROANANO'  => $arrayhitung['meninggal_prob_neo_tanpa_komorbid'],
              'VMENPROREMDE'  => $arrayhitung['meninggal_prob_bayi_tanpa_komorbid'],
              'VMENPROREMNO'  => $arrayhitung['meninggal_prob_balita_tanpa_komorbid'],
              'VMENPRODEWDE'  => $arrayhitung['meninggal_prob_anak_tanpa_komorbid'],
              'VMENPRODEWNO'  => $arrayhitung['meninggal_prob_remaja_tanpa_komorbid'],
              'VMENPROLANDE'  => $arrayhitung['meninggal_prob_dws_tanpa_komorbid'],
              'VMENPROLANNO'  => $arrayhitung['meninggal_prob_lansia_tanpa_komorbid'],
              'VMENDISDE'     => $arrayhitung['meninggal_discarded_komorbid'],
              'VMENDISNO'     => $arrayhitung['meninggal_discarded_tanpa_komorbid'],
              'VRUJUK'        => $arrayhitung['dirujuk'],
              'VISOMANDIRI'   => $arrayhitung['isman'],
              'VPERMINTAANSEN'=> $arrayhitung['aps'],
              'VTGLDELETE'    => $arrayhitung['tanggal'],
            ));
            $tpl->parseConcatDynamic('row');
        }
        $url           = $base->dbgetone("SELECT data FROM configs_rs WHERE confname='link_bridging_rs_online'");
        $url           = $url."Referensi/usia_meninggal_probable";
        $uid           = $base->dbgetone("SELECT data FROM configs_rs WHERE confname='user_kemenkes'");
        $pass          = $base->dbgetone("SELECT data FROM configs_rs WHERE confname='pas_kemenkes'");
        $type          = 'POST';
        $result        = $this->_send_request_nodata_kemenkes($url, $uid, $pass, $type);
        $respon        = json_decode($result, true);
        $no            = 1;
        foreach ($respon['kelompok_usia_probable'] as $var => $val) {
            $tpl->assignDynamic('referen', array(
                    'VNO'           => $no++,
                    'VKELOMPOKUSIA' => $val['kelompok_usia'],
                    'VDESKRIPSI'    => $val['deskripsi'],
            ));
            $tpl->parseConcatDynamic('referen');
        }
        // myprint_r($arrayhitung);
        $tpl->assign(array(
            'VSEMBUH'       => $arrayhitung['sembuh'],
            'VDISCARDER'    => $arrayhitung['discarded'],
            'VMENKONDE'     => $arrayhitung['meninggal_konfirmasi']['1'],
            'VMENKONNO'     => $arrayhitung['meninggal_konfirmasi']['2'],
            'VMENPROPREDE'  => $arrayhitung['meninggal_probable']['Prenatal']['1'],
            'VMENPROPRENO'  => $arrayhitung['meninggal_probable']['Prenatal']['2'],
            'VMENPRONEODE'  => $arrayhitung['meninggal_probable']['Neonatal']['1'],
            'VMENPRONEONO'  => $arrayhitung['meninggal_probable']['Neonatal']['2'],
            'VMENPROBAYDE'  => $arrayhitung['meninggal_probable']['Bayi']['1'],
            'VMENPROBAYNO'  => $arrayhitung['meninggal_probable']['Bayi']['2'],
            'VMENPROBALDE'  => $arrayhitung['meninggal_probable']['Balita']['1'],
            'VMENPROBALNO'  => $arrayhitung['meninggal_probable']['Balita']['2'],
            'VMENPROANADE'  => $arrayhitung['meninggal_probable']['Anak']['1'],
            'VMENPROANANO'  => $arrayhitung['meninggal_probable']['Anak']['2'],
            'VMENPROREMDE'  => $arrayhitung['meninggal_probable']['Remaja']['1'],
            'VMENPROREMNO'  => $arrayhitung['meninggal_probable']['Remaja']['2'],
            'VMENPRODEWDE'  => $arrayhitung['meninggal_probable']['Dewasa']['1'],
            'VMENPRODEWNO'  => $arrayhitung['meninggal_probable']['Dewasa']['2'],
            'VMENPROLANDE'  => $arrayhitung['meninggal_probable']['Lansia']['1'],
            'VMENPROLANNO'  => $arrayhitung['meninggal_probable']['Lansia']['2'],
            'VMENDISDE'     => $arrayhitung['meninggal_discarded']['1'],
            'VMENDISNO'     => $arrayhitung['meninggal_discarded']['2'],
            'VRUJUK'        => $arrayhitung['rujuk'],
            'VISOMANDIRI'   => $arrayhitung['isolasi_mandiri'],
            'VPERMINTAANSEN'=> $arrayhitung['permintaan_sendiri'],
        ));
        $this->tpl = $tpl;
    }
    function sub_hapus_data_pasien_masuk_dari_kemenkes($base){
        $tgldelete     = array('tanggal'       => $this->get_var('tgl'));
        $url           = $base->dbgetone("SELECT data FROM configs_rs WHERE confname='link_bridging_rs_online'");
        $url           = $url."LapV2/PasienMasuk";
        $uid           = $base->dbgetone("SELECT data FROM configs_rs WHERE confname='user_kemenkes'");
        $pass          = $base->dbgetone("SELECT data FROM configs_rs WHERE confname='pas_kemenkes'");
        $type          = 'DELETE';
        $result        = $this->_send_request_post_data_kemenkes($url, $uid, $pass, json_encode($tgldelete), $type);
        $respon        = json_decode($result, true);
        //myprint_r($respon);
        die("<script language='javascript'>window.opener.location.reload();window.close();</script>");
    }

    function sub_hapus_data_pasien_keluar_dari_kemenkes($base){
        $tgldelete     = array('tanggal'       => $this->get_var('tgl'));
        $url           = $base->dbgetone("SELECT data FROM configs_rs WHERE confname='link_bridging_rs_online'");
        $url           = $url."LapV2/PasienKeluar";
        $uid           = $base->dbgetone("SELECT data FROM configs_rs WHERE confname='user_kemenkes'");
        $pass          = $base->dbgetone("SELECT data FROM configs_rs WHERE confname='pas_kemenkes'");
        $type          = 'DELETE';
        $result        = $this->_send_request_post_data_kemenkes($url, $uid, $pass, json_encode($tgldelete), $type);
        $respon        = json_decode($result, true);
        //myprint_r($respon);
        die("<script language='javascript'>window.opener.location.reload();window.close();</script>");
    }
    function sub_rekap_data_alkes_dan_apd_kemenkes($base)
    {
        $tpl = $base->_get_tpl('rsonline/rekap_monitoring_apd_alkes.html');

        $tpl->defineDynamicBlock('row');
        $url           = $base->dbgetone("SELECT data FROM configs_rs WHERE confname='link_bridging_rs_online'");
        $url           = $url."Fasyankes/apd";
        $uid           = $base->dbgetone("SELECT data FROM configs_rs WHERE confname='user_kemenkes'");
        $pass          = $base->dbgetone("SELECT data FROM configs_rs WHERE confname='pas_kemenkes'");
        $result        = $this->_send_request_nodata_kemenkes($url, $uid, $pass, 'GET');
        $data_pasien_masuk_kemenkes = json_decode($result, true);
        //die();
        //myprint_r($data_pasien_masuk_kemenkes);
        foreach ($data_pasien_masuk_kemenkes['apd'] as $var => $arrayhitung) {
            //myprint_r($arrayhitung);
            $tpl->assignDynamic('row', array(
              'VTGL'            =>date('d-m-Y',strtotime($arrayhitung['tglupdate'])),
              'id_kebutuhan'    =>$arrayhitung['id_kebutuhan'],
              'kebutuhan'       =>$arrayhitung['kebutuhan'],
              'jumlah_eksisting'=>$arrayhitung['jumlah_eksisting'],
              'jumlah'          =>$arrayhitung['jumlah'],
              'jumlah_diterima' =>$arrayhitung['jumlah_diterima'],
            ));
            $tpl->parseConcatDynamic('row');
        }
        $this->tpl = $tpl;
    }
    function sub_hapus_data_alkes_dan_apd_kemenkes($base){
        $id_kebutuhan  = array('id_kebutuhan'       => $this->get_var('id_kebutuhan'));
        $url           = $base->dbgetone("SELECT data FROM configs_rs WHERE confname='link_bridging_rs_online'");
        $url           = $url."Fasyankes/apd";
        $uid           = $base->dbgetone("SELECT data FROM configs_rs WHERE confname='user_kemenkes'");
        $pass          = $base->dbgetone("SELECT data FROM configs_rs WHERE confname='pas_kemenkes'");
        $type          = 'DELETE';
        $result        = $this->_send_request_post_data_kemenkes($url, $uid, $pass, json_encode($id_kebutuhan), $type);
        $respon        = json_decode($result, true);
        //myprint_r($respon);
	//die();
        die("<script language='javascript'>window.opener.location.reload();window.close();</script>");
    }
    function sub_list_data_apd_crontab($base)
    {
        // if($this->S['userdata']->pid==1)$base->db->debug=true;
        $addsql1=" AND aa.kode_gk=77";
        $sql = "SELECT aa.kode_brg, cc.nama_brg, cc.kode_satuan, cc.kel_brg,
                SUM(CASE WHEN (aa.gttid <> 20 AND aa.gttid <> 53 AND
                DATE(aa.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2') AND aa.vol > 0 $addsql1) THEN
                (aa.vol*bb.isikecil) ELSE 0 END) AS masuk,
                SUM(CASE WHEN (aa.gttid <> 20 AND aa.gttid <> 53 AND DATE(aa.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2') AND aa.vol < 0 $addsql1) THEN
                            (aa.vol*bb.isikecil) ELSE 0 END) AS keluar,
                SUM(CASE WHEN (aa.gttid <> 20 AND aa.gttid <> 53 AND DATE(aa.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2') AND aa.vol < 0 AND jj.ifirm_id=$ifirm_id_rs_online) THEN
                            (aa.vol*bb.isikecil) ELSE 0 END) AS keluar1,
                SUM(CASE WHEN ((aa.gttid = 20 OR aa.gttid = 53) AND DATE(aa.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2') $addsql1) THEN
                            (aa.vol*bb.isikecil) ELSE 0 END) AS adj
                ,a.id_kebutuhan
            FROM  rs_online_mapping_barang a
                INNER JOIN mst_barang cc ON (a.mbid=cc.mbid)
                LEFT JOIN gl_transdetail aa ON (cc.kode_brg=aa.kode_brg)
                LEFT JOIN barang_satuan bb ON (aa.kode_brg=bb.kode_brg AND aa.kode_satuan=bb.kode_satuan)
                LEFT JOIN mst_kel_brg ff ON (ff.kel_brg=cc.kel_brg AND ff.coa_inv=aa.coaid)
                LEFT JOIN mst_setup_minimal dd ON(aa.kode_brg=dd.kode_brg AND aa.kode_gk=dd.kode_gk)
                LEFT JOIN gl_transtype ee ON (aa.gttid=ee.gttid)
                LEFT JOIN mst_supplier gg ON (gg.coid=aa.coid)
                LEFT JOIN person hh ON (aa.create_id=hh.pid)
                LEFt JOIN regpatient jj ON (aa.regpid=jj.regpid)
            WHERE 1=1
                $addsql
                AND aa.kode_brg IS NOT NULL AND aa.kode_gk IS NOT NULL AND aa.vol IS NOT NULL
                AND aa.kode_satuan IS NOT NULL AND aa.reff_date NOTNULL
                AND (SUBSTRING(aa.log_data,1,7)<>'HD_ADM:' OR aa.log_data ISNULL) --- hide Hack data akibat retur
            GROUP BY aa.kode_brg, cc.nama_brg, cc.kel_brg,
                     cc.kode_satuan,a.id_kebutuhan";
        $rs = $base->dbQuery($sql);
        if($excel == '1'){
            $tpl->assign('PREVNEXT','');
        }else{
            $rss= $base->db->Execute($sql);
            $count_row= $rss->RecordCount();

            $p = new TeraNavbar($base);
            //$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
            $rs = $p->Execute($sql,50,50);
            $l= "";
            $links = $p->getlinks("all","on");
            if($count_row > $base->kcfg['maxnum'])
            {
                for ($y = 0; $y < count($links); $y++)
                {
                    $l .= $links[$y] ."&nbsp;&nbsp;";
                }
                    $tpl->assign('PREVNEXT',$l);
            }else{
                $tpl->assign('PREVNEXT','');
            }
        }

        if ($rs->EOF) {
            $tpl->assign('row', "<tr><td colspan='10'>" . $base->getLang('Data tidak ditemukan') . "</td></tr>");
        }
        if($this->get_var('row')!=0){
            $no=1+$this->get_var('row')*50;
        }else{
            $no=1;
        }
        $vid=0;
        while (!$rs->EOF) {
                $sql_stok = "SELECT
                     SUM(CASE WHEN DATE(aa.trans_date) < DATE('$tgl1') AND aa.kode_gk=77 THEN (aa.vol*bb.isikecil) ELSE 0 END) AS stok_awal,
                     cc.nama_brg, cc.kode_satuan, cc.kel_brg, cc.kode_brg
                FROM gl_transdetail aa
                INNER JOIN barang_satuan bb ON (aa.kode_brg=bb.kode_brg AND aa.kode_satuan=bb.kode_satuan)
                INNER JOIN mst_barang cc ON (cc.kode_brg=aa.kode_brg)
                INNER JOIN mst_kel_brg ee ON (ee.kel_brg=cc.kel_brg AND ee.coa_inv=aa.coaid)
                LEFT JOIN mst_setup_minimal dd ON(aa.kode_brg=dd.kode_brg AND aa.kode_gk=dd.kode_gk)
                WHERE 1=1 AND
                    aa.kode_brg='".$rs->fields['kode_brg']."' $addsql1
                    AND aa.kode_brg IS NOT NULL AND aa.kode_gk IS NOT NULL AND aa.vol IS NOT NULL
                    AND aa.kode_satuan IS NOT NULL AND aa.reff_date IS NOT NULL
                    AND (SUBSTRING(aa.log_data,1,7)<>'HD_ADM:' OR aa.log_data ISNULL)
                GROUP BY cc.kode_brg,cc.nama_brg,cc.kode_satuan,cc.kel_brg";

                $rs_stok = $base->dbQuery($sql_stok);

                $awal  = $rs_stok->fields['stok_awal'];

                $akhir = $awal + ($rs->fields['masuk'] + $rs->fields['keluar'] + $rs->fields['adj']);
                $tpl->assignDynamic('row', array(
                    'VID'           => $vid++,
                    'VNO'           => $no++,
                    'VNAMABARANG'   => $rs->fields['nama_brg'],
                    'VKODEBARANG'   => $rs->fields['kode_brg'],
                    'VMBID'         => $rs->fields['mbid'],
                    'VNAMAKEBUtUHAN'=> $arraykebutuhan[$rs->fields['id_kebutuhan']],
                    'VKELUAR'       => abs($rs->fields['keluar1']),
                    'VAKHIR'        => $akhir,
                    'VTERIMA'       => '0',//Masih Belum ada keterangan pengambilan dari mana
                ));
                $tpl->parseConcatDynamic('row');
            $rs->movenext();
        }
        $this->tpl = $tpl;
    }

	function sub_mapping_act_sdm($base){
		
		$pid	= $this->get_var('pid');
		    //$base->db->debug =true;
        	$kode_dokter_mapping = $this->get_var('kode_dokter_mapping');
        
       		$ok = $base->dbquery("update emp set kd_kemenkes ='" . $kode_dokter_mapping . "' where pid =" . $pid);
		$jumlah_existing	= $base->dbgetone("select count(e.empid) from person p join emp e on e.pid = p.pid and is_doctor = 't' and e.is_discharged != 't'");
		$jumlah	= $base->dbgetone("select count(e.empid) from person p join emp e on e.pid = p.pid and is_doctor = 't' and e.is_discharged != 't' and e.kd_kemenkes = '".$kode_dokter_mapping."'");
       
	 $data          = array(
                'id_kebutuhan' => $kode_dokter_mapping,
		'jumlah_existing' => $jumlah_existing,
		'jumlah'	=> $jumlah,
		'jumlah_diterima' => 1		
         );

            $data          = json_encode($data);
 	 //myprint_r($data);
            $url           = "http://sirs.kemkes.go.id/fo/index.php/Fasyankes/sdm";
            $uid           = $base->dbgetone("SELECT data FROM configs_rs WHERE confname='user_kemenkes'");
            $pass          = $base->dbgetone("SELECT data FROM configs_rs WHERE confname='pas_kemenkes'");
            $result        = $this->_send_request_post_data_kemenkes($url, $uid, $pass, $data, 'POST');
            $kamarkemenkes = json_decode($result, true);
	    //$this->myprint_r($kamarkemenkes);

 
 
	        if ($ok) {
		//		die("test");
        	    die("<script language='javascript'>alert('Mapping Berhasil'); window.opener.location.reload();window.close();</script>");
        	} else {
	            die("ERROR!!");
        	}

	}

	function sub_master_referensi_sdm($base){
		$tpl= $base->_get_tpl('rsonline/master_refrensi_sdm.html');

	        $tpl->defineDynamicBlock('row');
        	$url           = $base->dbgetone("SELECT data FROM configs_rs WHERE confname='link_bridging_rs_online'");
        	$url           = $url."Referensi/kebutuhan_sdm";
        	$uid           = $base->dbgetone("SELECT data FROM configs_rs WHERE confname='user_kemenkes'");
        	$pass          = $base->dbgetone("SELECT data FROM configs_rs WHERE confname='pas_kemenkes'");
	        $result        = $this->_send_request_nodata_kemenkes($url, $uid, $pass, 'GET');
		$no		= 1;

		//echo $url;
        	$data_refrensi_sdm = json_decode($result, true);
		$i             = 1;
        	foreach ($data_refrensi_sdm['kebutuhan_sdm'] as $var => $val) {
            		//echo $val['id_kebutuhan'].$val['kebutuhan'].'<br>';
            		$sqlcbsdm .= "SELECT '" . $val['kebutuhan'] . "' as kebutuhan,'" . $val['id_kebutuhan'] . "' as id_kebutuhan";
            		if ($i < count($data_refrensi_sdm['kebutuhan_sdm'])) {
                		$sqlcbsdm .= " UNION ALL ";
            		}
            		$i++;
        	}

		$sql	= "select p.name_real , p.pid, e.kd_kemenkes from person p join emp e on e.pid = p.pid where p.is_emp = 't' and e.is_discharged != 't'";
		$rs	= $base->dbquery($sql);

		while(!$rs->EOF){
			$rs_cb_sdm = $base->dbquery($sqlcbsdm);
            		$tpl->assignDynamic('row', array(
                		'VNO' => $no++,
				'VNM'	=> $rs->fields['name_real'],
                		'VMAPPING' => $rs_cb_sdm->getmenu2('jenis_dokter', $rs->fields['kd_kemenkes'], true, false, 0, 'class="textbox" id="' . $rs->fields['pid'] . '"'),
		               'PID' => $rs->fields['pid'],
                            ));
            
            		$tpl->parseConcatDynamic('row');
            		$rs->moveNext();

		}

        	$this->tpl = $tpl;

	}

	// khusus crontab
	function sub_updatekemenkes_crontab($base)
    	{
	//$base->db->debug = true;
        $url           = "http://sirs.kemkes.go.id/fo/index.php/Fasyankes";
        $uid           = $base->dbgetone("SELECT data FROM configs_rs WHERE confname='user_kemenkes'");
        $pass          = $base->dbgetone("SELECT data FROM configs_rs WHERE confname='pas_kemenkes'");
        $result        = $this->_send_request_nodata_kemenkes($url, $uid, $pass, 'GET');
        $kamarkemenkes = json_decode($result, true);
        foreach ($kamarkemenkes['fasyankes'] as $var => $val) {
            $cek   = array(
                'id_t_tt' => $val['id_t_tt']
            );
            $cek   = json_encode($cek);
            $hasil = $this->_send_request_post_data_kemenkes($url, $uid, $pass, $cek, 'DELETE');
        }
        $rs_ruang     = $base->dbQuery("SELECT a.room_kemenkes,a.covid_kemenkes,
                                          COUNT(a.hrid) AS jml_room,upper(a.room_prefix) as namaruangan
                                        FROM hotel_room a
                                        WHERE a.room_kemenkes is not null AND a.room_kemenkes!='' AND
                                          a.is_temporary_closed='f' AND
                                          a.is_del='f'
                                        GROUP BY a.room_kemenkes,upper(a.room_prefix),a.covid_kemenkes");
        $data         = array();
        $jml_all_beds = $base->dbquery("SELECT count(c.hbid) as jmlbed,b.room_kemenkes,b.covid_kemenkes FROM hotel_class a,hotel_room b, hotel_bed c
                                        LEFT JOIN (
                                    SELECT  f.pid,f.sex,f.name_real,f.name_marga,g.regpid,g.current_bed_nr,g.is_inpatient,g.reg_date,g.is_in_dept,
                                              g.is_differ,g.bill_status, g.doctor_id, g.referrer_notes,g.req_hcid
                                    FROM  person f,regpatient g
                                    WHERE   f.pid=g.pid AND g.is_discharged='f' AND g.parent_regpid IS NULL  AND g.is_inpatient='t' AND g.current_bed_nr IS NOT NULL
                                ) d ON d.current_bed_nr=c.hbid
                                        WHERE a.hcid=b.hcid AND b.hrid=c.hrid AND a.is_temp_closed='f' AND b.is_temporary_closed='f'
                                        AND b.is_del='f' AND c.is_del='f' AND b.is_aktif='t' AND c.status!='2' AND c.is_aktif='t'
                                        AND b.room_kemenkes is not null AND b.room_kemenkes!=''
                                        GROUP BY b.room_kemenkes,b.covid_kemenkes");
        $arrajmlbed   = array();
        while (!$jml_all_beds->EOF) {
            $arrajmlbed[$jml_all_beds->fields['room_kemenkes']][$jml_all_beds->fields['covid_kemenkes']] = $jml_all_beds->fields['jmlbed'];
            $jml_all_beds->movenext();
        }
        //hitung jumlah beds filled
        $jml_beds_filled   = $base->dbquery("SELECT count(c.hbid) as jmlbedfilled,b.room_kemenkes,b.covid_kemenkes FROM hotel_class a,hotel_room b, hotel_bed c
                                        LEFT JOIN (
                                    SELECT  f.pid,f.sex,f.name_real,f.name_marga,g.regpid,g.current_bed_nr,g.is_inpatient,g.reg_date,g.is_in_dept,
                                              g.is_differ,g.bill_status, g.doctor_id, g.referrer_notes,g.req_hcid
                                    FROM  person f,regpatient g
                                    WHERE   f.pid=g.pid AND g.is_discharged='f' AND g.parent_regpid IS NULL  AND g.is_inpatient='t' AND g.current_bed_nr IS NOT NULL
                                ) d ON d.current_bed_nr=c.hbid
                                        LEFT JOIN (SELECT x.peid,x.hcid,x.hrid,x.hbid FROM perjanjian x WHERE  x.hcid is not null AND date(x.tgl_janji) >= date(now())
                                ) e ON e.hbid = c.hbid
                                        WHERE a.hcid=b.hcid AND b.hrid=c.hrid AND a.is_temp_closed='f' AND b.is_temporary_closed='f'
                                        AND ((c.is_booked='t' AND c.patient_in = 't') OR (c.is_booked='t' AND d.is_in_dept = 't' AND d.is_differ = 't') OR (c.is_booked='t' AND d.is_in_dept = 't') OR e.hbid IS NOT NULL)
                                        AND b.is_del='f' AND c.is_del='f' AND b.is_aktif='t' AND c.status!='2' AND c.is_aktif='t'
          AND b.room_kemenkes is not null AND b.room_kemenkes!=''
                                        GROUP BY b.room_kemenkes,b.covid_kemenkes");
        $arraybeddigunakan = array();
        while (!$jml_beds_filled->EOF) {
            $arraybeddigunakan[$jml_beds_filled->fields['room_kemenkes']][$jml_beds_filled->fields['covid_kemenkes']] = $jml_beds_filled->fields['jmlbedfilled'];
            $jml_beds_filled->movenext();
        }

        //hitung jumlah beds lockin
        $jml_beds_lockin = $base->dbquery("SELECT count(c.hbid) as jmllockin,b.room_kemenkes,b.covid_kemenkes FROM hotel_class a,hotel_room b, hotel_bed c
                                        LEFT JOIN (
                                    SELECT  f.pid,f.sex,f.name_real,f.name_marga,g.regpid,g.current_bed_nr,g.is_inpatient,g.reg_date,g.is_in_dept,
                                              g.is_differ,g.bill_status, g.doctor_id, g.referrer_notes,g.req_hcid
                                    FROM  person f,regpatient g
                                    WHERE   f.pid=g.pid AND g.is_discharged='f' AND g.parent_regpid IS NULL  AND g.is_inpatient='t' AND g.current_bed_nr IS NOT NULL
                                ) d ON d.current_bed_nr=c.hbid
                                        WHERE a.hcid=b.hcid AND b.hrid=c.hrid AND a.is_temp_closed='f' AND b.is_temporary_closed='f'
                                        AND c.is_temporary_closed = 't'
                                        AND b.is_del='f' AND c.is_del='f' AND b.is_aktif='t' AND c.status!='2' AND c.is_aktif='t'
          AND b.room_kemenkes is not null AND b.room_kemenkes!=''
                                        GROUP BY b.room_kemenkes,b.covid_kemenkes");

        $arraybeddilock = array();
        while (!$jml_beds_lockin->EOF) {
            $arraybeddilock[$jml_beds_lockin->fields['room_kemenkes']][$jml_beds_lockin->fields['covid_kemenkes']] = $jml_beds_lockin->fields['jmllockin'];
            $jml_beds_lockin->movenext();
        }

        while (!$rs_ruang->EOF) {
            $data          = array(
                'id_tt' => $rs_ruang->fields['room_kemenkes'],
                'ruang' => $rs_ruang->fields['namaruangan'],
                'jumlah_ruang' => $rs_ruang->fields['jml_room'],
                'jumlah' => ($arrajmlbed[$rs_ruang->fields['room_kemenkes']][$rs_ruang->fields['covid_kemenkes']] == NULL) ? '0' : $arrajmlbed[$rs_ruang->fields['room_kemenkes']][$rs_ruang->fields['covid_kemenkes']],
                'terpakai' => $arraybeddigunakan[$rs_ruang->fields['room_kemenkes']][$rs_ruang->fields['covid_kemenkes']] + $arraybeddilock[$rs_ruang->fields['room_kemenkes']][$rs_ruang->fields['covid_kemenkes']],
                'prepare' => '0',
                'prepare_plan' => '0',
                'covid' => $rs_ruang->fields['covid_kemenkes']
            );
            $data          = json_encode($data);
            $url           = "http://sirs.kemkes.go.id/fo/index.php/Fasyankes";
            $uid           = $base->dbgetone("SELECT data FROM configs_rs WHERE confname='user_kemenkes'");
            $pass          = $base->dbgetone("SELECT data FROM configs_rs WHERE confname='pas_kemenkes'");
            $result        = $this->_send_request_post_data_kemenkes($url, $uid, $pass, $data, 'POST');
            $kamarkemenkes = json_decode($result, true);
	    $this->myprint_r($data);
            $rs_ruang->movenext();
        }
    }
}
?>

