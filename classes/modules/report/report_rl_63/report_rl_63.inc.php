<?php

class Report_rl_63 extends Modules
{
  var $tpl = '';
  var $modname = "";

  public function report_rl_63(&$base, $submenu="")
  {
    if (!defined("BASE_LOADED")) {
      die("Report_rl_63: base class not loaded");
    }

    $this->modules();

    if (method_exists($this, "sub_$submenu")) {
      $func = "sub_$submenu";
      $this->$func($base);
    }

    return $this;
  }

  public function sub_controller($base)
  {
    $submenu = $this->get_var("cmd");

    if (method_exists($this, "sub_$submenu") && $submenu != "controller") {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else return $this->sub_index($base);
  }

  function sub_index($base)
  {
      $tpl = $base->_get_tpl("report_list_rl_63.html");
      $this->info_rs($base, $tpl);

      $tpl->assign([
        'SID' => MYSID,
      ]);
              
      $this->tpl =& $tpl;
  }

  function sub_rl_besar_penyakit_ranap($base){
    $xls = $this->get_var('xls','','txt');
    
    if($xls == 't'){
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename=10_BESAR_PENYAKIT_RANAP.xls');
      $tpl=$base->_get_tpl('rl_besar_penyakit_ranap_xls.html');
    }else{
      $tpl = $base->_get_tpl('rl_besar_penyakit_ranap.html');
    }

    $yearNow = date('Y');
    $months = ['Januari','Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $mnow = $this->get_var('rmonth','','int');
    $ynow = $this->get_var('ryear',date('Y'),'int');
    $ryear = '<select name="ryear" id="ryear" width="100%;">';
    $limit = $this->get_var('limitasi',10,'int');
    $room_id = $this->get_var('room_id','','txt');
    $ifirm_id = $this->get_var('ifirm_id','','int');
    $doc_id = $this->get_var('doc_id','','int');
    $nama_dokter = $this->get_var('nama_dokter','','txt');
    $nama_penjamin = $this->get_var('nama_penjamin','','txt');

    $desc = '';
    $dataDesc = [];
    if (!empty($nama_dokter)) {
        $dataDesc[] = "Dokter: $nama_dokter";
    }
    if (!empty($nama_penjamin)) {
        $dataDesc[] = "Penjamin: $nama_penjamin";
    }
    if (!empty($room_id)) {
        $dataDesc[] = "Room: $room_id";
    }
    $desc = implode(" | ", $dataDesc);


    for ($i=2015; $i <= $yearNow ; $i++) {
      $selected = '';
        if($ynow == ($i)){
          $selected = 'selected';
        }
      $ryear .= '<option value="'.$i.'" '.$selected.'> '.$i.' </option>';
    }

    $ryear .= "</select>";
    $rmonth = '<select name="rmonth" id="rmonth" style="width:100%;">';
    $rmonth .= '<option value=""></option>';
    foreach ($months as $index => $month) {
        $selected = '';
        if($mnow == ($index+1)){
          $selected = 'selected';
        }
        $rmonth .= '<option value="'.($index + 1).'" '.$selected.'>'.$month.'</option>';
    }
    $rmonth .= "</select>";
  
    if($mnow){
      $addSql .= " AND DATE_PART('month', a.create_time) = '".$mnow."'";
    }

    if($room_id){
      $addSql .= " AND f.room_prefix = '".$room_id."'";
    }

    if($ifirm_id){
      $addSql .= " AND b.ifirm_id = ".$ifirm_id;
    }

    if($doc_id){
      $addSql .= " AND b.doctor_id = ".$doc_id;
    }


    $rs = $base->dbQuery("SELECT 
                                a.icdid,
                                d.kode,
                                d.nama,
                                COUNT(a.icdid) AS jml,
                                COUNT(CASE WHEN c.sex = 'm' THEN 1 END) AS jml_laki,
                                COUNT(CASE WHEN c.sex = 'f' THEN 1 END) AS jml_perempuan,
                                COUNT(CASE WHEN b.reg_status = 'dead' THEN 1 END) AS jml_mati,
                                COUNT(CASE WHEN (c.sex = 'm' and b.reg_status = 'dead') THEN 1 END) AS jml_laki_mati,
                                COUNT(CASE WHEN (c.sex = 'f' and b.reg_status = 'dead') THEN 1 END) AS jml_perempuan_mati
                            FROM patient_icd a
                            JOIN regpatient b ON b.regpid = a.regpid AND b.is_inpatient IS TRUE
                            JOIN person c ON c.pid = b.pid 
                            JOIN icd10 d ON d.icdid = a.icdid 
                            join hotel_bed e on e.hbid = b.current_bed_nr
                            join hotel_room f on f.hrid = e.hrid
                            WHERE DATE_PART('year', a.create_time) = '".$ynow."' AND a.is_utama = 't'
                              $addSql
                              AND d.kode NOT LIKE 'O80%' 
                              AND d.kode NOT LIKE 'O82%' 
                              AND d.kode NOT LIKE 'R%' 
                              AND d.kode NOT LIKE 'V%' 
                              AND d.kode NOT LIKE 'W%' 
                              AND d.kode NOT LIKE 'X%' 
                              AND d.kode NOT LIKE 'Y%' 
                              AND d.kode NOT LIKE 'Z%'
                            GROUP BY a.icdid, d.kode, d.nama
                            ORDER BY jml desc,d.kode
                            limit $limit");

    $tpl->defineDynamicBlock('row');

    if ($rs->EOF) 
    $tpl->assign('row',"<tr><td colspan='17'>".$base->getLang('Data tidak ditemukan')."</td></tr>"); 

    $no = 1;
    while(!$rs->EOF)
    {
      $tpl->assignDynamic('row',array(
            'vno' => $no++,
            'vkode' => $rs->fields['kode'],
            'vnama' => $rs->fields['nama'],
            'vjml_l' => $rs->fields['jml_laki'],
            'vjml_p' => $rs->fields['jml_perempuan'],
            'vjml_total' => $rs->fields['jml'],
            'vjml_l_mati' => $rs->fields['jml_laki_mati'],
            'vjml_p_mati' => $rs->fields['jml_perempuan_mati'],
            'vjml_total_mati' => $rs->fields['jml_mati'],
      ));
      $tpl->parseConcatDynamic('row');
      $rs->movenext();
    }

    $sqlr = "SELECT TRIM(room_prefix) AS ruang, TRIM(room_prefix) AS room_id FROM hotel_room WHERE is_aktif = 't' GROUP BY ruang ORDER BY ruang";
    $rsr = $base->dbQuery($sqlr);

    $sqlf = "SELECT 'UMUM' AS ifirm_name, -1 AS ifirm_id UNION
             SELECT ifirm_name, ifirm_id FROM insurance_firm
             ORDER BY ifirm_name";
    $rsf = $base->dbQuery($sqlf);
    
    $sql_dokter = "SELECT a.nama,a.pid FROM list_dokter a WHERE a.is_dead='f' AND a.is_discharged='f' ORDER BY a.nama";
    $rs_dokter = $base->dbQuery($sql_dokter);
    $cb_dokter = $rs_dokter->getMenu2("doc_id",$doc_id,true,false,0,"id='doc_id'");
    

    $tpl->assign(array(
      'VMONTH' => $rmonth,
      'VTAHUN' => $ynow,
      'VCB_YEAR' => $ryear,
      'sel10' => $limit == '10' ? 'selected' : '',
      'sel20' => $limit == '20' ? 'selected' : '',
      'sel30' => $limit == '30' ? 'selected' : '',
      'bulan' => $months[$mnow-1],
      'tahun' => $ynow,
      'CBROOM'    => $rsr->getMenu2('room_id', $room_id, true, false, 0, 'class="textbox" id="room_id"'),
      'CBFIRM'    => $rsf->getMenu2('ifirm_id', $ifirm_id, true, false, 0, 'class="textbox" id="ifirm_id"'),
      'CB_DOKTER' => $cb_dokter,
      'desc' => $desc,
      'nama_dokter' => $nama_dokter,
      'nama_penjamin' => $nama_penjamin,
    ));
    $this->tpl = $tpl;
  }

  function sub_rl_rekap_kegiatan_pelayanan_farmasi_rs_pengadaan_obat($base){
      // $base->db->debug=true;
      $xls = $this->get_var('xls','','txt');
    
      if($xls){
        header('content-type: application/vnd.ms-excel');
        header('Content-Disposition: attachment; filename=REKAPITULASI_KEGIATAN_PELAYANAN_FARMASI_RS_PENGADAAN_OBAT.xls');
        $tpl = $base->_get_tpl('rl_rekap_kegiatan_pelayanan_farmasi_rs_pengadaan_obat_xls.html');
      }else{
        $tpl = $base->_get_tpl('rl_rekap_kegiatan_pelayanan_farmasi_rs_pengadaan_obat.html');
      }

      $year = $this->get_var('year', date('Y'), 'int');
      
      $dp = new dateparse;

      // KARENA CODE GENERIK MASIH HARDCODE, JADI CUSTOM AJA YA KALO BEDA
      $map_generik = [1,2];
      
      $sql = "SELECT
                string_agg(a.kode_lokasi::text, ',') FILTER (WHERE b.rdmid = 466) AS fornas,
                string_agg(a.kode_lokasi::text, ',') FILTER (WHERE b.rdmid = 467) AS non_fornas
              FROM mst_lokasi a
              JOIN rl_mapping_assign b ON (b.base_id = a.kode_lokasi AND b.rtmid = 15)";
      $map_fornas = $base->db->getRow($sql);

      $bind_generik = "'" . implode("','", $map_generik) . "'"; // KOLOM GENERIK TIPE NYA CHAR JADI BENTUK ARRAY NYA HARUS STRING
      $bind_fornas = $map_fornas['fornas'];
      $bind_nonfornas = $map_fornas['non_fornas'];

      $select_fornas_1 = [
        '0 AS gen_fornas',
        '0 AS nongen_fornas',
      ];
      $select_nonfornas_1 = [
        '0 AS gen_nonfornas',
        '0 AS nongen_nonfornas',
      ];
      $select_fornas_2 = [
        '0 AS jml_gen_fornas',
        '0 AS jml_nongen_fornas'
      ];
      $select_nonfornas_2 = [
        '0 AS jml_gen_nonfornas',
        '0 AS jml_nongen_nonfornas'
      ];
      if ($bind_fornas) {
        $select_fornas_1 = [
          "SUM(CASE WHEN a.generik IN ($bind_generik) AND a.kode_lokasi IN ($bind_fornas) THEN 1 ELSE 0 END) AS gen_fornas",
          "SUM(CASE WHEN a.generik NOT IN ($bind_generik) AND a.kode_lokasi IN ($bind_fornas) THEN 1 ELSE 0 END) AS nongen_fornas",
        ];

        $select_fornas_2 = [
          "SUM(CASE WHEN x.generik IN ($bind_generik) AND x.kode_lokasi IN ($bind_fornas) THEN 1 ELSE 0 END) AS jml_gen_fornas",
          "SUM(CASE WHEN x.generik NOT IN ($bind_generik) AND x.kode_lokasi IN ($bind_fornas) THEN 1 ELSE 0 END) AS jml_nongen_fornas",
        ];
      }
      if ($bind_nonfornas) {
        $select_nonfornas_1 = [
          "SUM(CASE WHEN a.generik IN ($bind_generik) AND a.kode_lokasi IN ($bind_nonfornas) THEN 1 ELSE 0 END) AS gen_nonfornas",
          "SUM(CASE WHEN a.generik NOT IN ($bind_generik) AND a.kode_lokasi IN ($bind_nonfornas) THEN 1 ELSE 0 END) AS nongen_nonfornas",
        ];

        $select_nonfornas_2 = [
          "SUM(CASE WHEN x.generik IN ($bind_generik) AND x.kode_lokasi IN ($bind_nonfornas) THEN 1 ELSE 0 END) AS jml_gen_nonfornas",
          "SUM(CASE WHEN x.generik NOT IN ($bind_generik) AND x.kode_lokasi IN ($bind_nonfornas) THEN 1 ELSE 0 END) AS jml_nongen_nonfornas",
        ];
      }

      $sql = "SELECT
                " . implode(",\n", array_merge($select_fornas_1, $select_nonfornas_1)) . "
              FROM mst_barang a
              WHERE a.is_logistik iS FALSE AND a.is_aktif IS TRUE";
      $datas = $base->dbQuery($sql);

      $sql = "SELECT
                " . implode(",\n", array_merge($select_fornas_2, $select_nonfornas_2)) . "
              FROM (
                SELECT aa.kode_brg, cc.kode_lokasi, cc.kode_benbrg, SUM(aa.vol * bb.isikecil) AS stok, cc.generik
                FROM gl_transdetail aa
                LEFT JOIN barang_satuan bb ON (aa.kode_brg = bb.kode_brg AND aa.kode_satuan = bb.kode_satuan)
                INNER JOIN mst_barang cc ON (aa.kode_brg = cc.kode_brg)
                WHERE cc.is_logistik IS FALSE
                  AND EXTRACT(YEAR FROM aa.trans_date) = $year
                  AND aa.kode_brg IS NOT NULL AND aa.kode_gk IS NOT NULL AND aa.vol IS NOT NULL AND aa.vol != 0
                  AND aa.reff_date IS NOT NULL AND aa.kode_satuan IS NOT NULL
                  AND aa.gttid IS NOT NULL
                GROUP BY aa.kode_brg, cc.kode_lokasi, cc.kode_benbrg, cc.generik
                HAVING SUM(aa.vol * bb.isikecil) > 0
              ) x";
      $dataw = $base->dbQuery($sql);

      $gen_fornas = $datas->fields['gen_fornas'] ?: 0;
      $gen_nonfornas = $datas->fields['gen_nonfornas'] ?: 0;
      $nongen_fornas = $datas->fields['nongen_fornas'] ?: 0;
      $nongen_nofornas = $datas->fields['nongen_nonfornas'] ?: 0;
      $jml_gen_fornas = $dataw->fields['jml_gen_fornas'] ?: 0;
      $jml_gen_nonfornas = $dataw->fields['jml_gen_nonfornas'] ?: 0;
      $jml_nongen_fornas = $dataw->fields['jml_nongen_fornas'] ?: 0;
      $jml_nongen_nofornas = $dataw->fields['jml_nongen_nonfornas'] ?: 0;
      
      $tpl->assign(array(
        'YEAR' => $year,
        'CB_YEAR' => $dp->get_combo_option_year($year, date('Y')-10, date('Y')),
        'SID' => MYSID,

        'VGEN_FORNAS' => $gen_fornas,
        'VGEN_NON_FORNAS' => $gen_nonfornas,
        'VNON_GEN_FORNAS' => $nongen_fornas,
        'VNON_GEN_NON_FORNAS' => $nongen_nofornas,
        
        'VJML_GEN_FORNAS' => $jml_gen_fornas,
        'VJML_GEN_NON_FORNAS' => $jml_gen_nonfornas,
        'VJML_NON_GEN_FORNAS' => $jml_nongen_fornas,
        'VJML_NON_GEN_NON_FORNAS' => $jml_nongen_nofornas,
        
        'TOTAL_1' => $gen_fornas + $gen_nonfornas + $nongen_fornas + $nongen_nofornas,
        'TOTAL_2' => $jml_gen_fornas + $jml_gen_nonfornas + $jml_nongen_fornas + $jml_nongen_nofornas,
      ));
      $this->tpl = $tpl;
  }

  function sub_indikator_pelayanan($base)
  {
      // $base->db->debug=true;
      $xls = $this->get_var('xls','','txt');
      if($xls == 't'){
        header('content-type: application/vnd.ms-excel');
        header('Content-Disposition: attachment; filename=INDIKATOR_PELAYANAN.xls');
        $tpl = $base->_get_tpl("rl_63_indikator_pelayanan_xls.html");
      }else{
        $tpl = $base->_get_tpl("rl_63_indikator_pelayanan.html");
      }
      $month = $this->get_var('month', '', 'int');
      $year = $this->get_var('year', date('Y'), 'int');

      if ($month) {
          $start_date = "$year-$month-01";
          $end_date = date("Y-m-t", strtotime($start_date)); 
      } else {
          $start_date = "$year-01-01";
          $end_date = "$year-12-31";
      }

      $start_ts = strtotime($start_date);
      $end_ts   = strtotime($end_date);
      $diff = ($end_ts - $start_ts) / (60 * 60 * 24);
      $jml_hari_periode = $diff + 1;
      $dp = new dateparse;

      //ini sesuai juknis
      $nonIntensif = ['Umum','Penyakit Dalam','Kesehatan Anak','Kesehatan Remaja','Obstetri','Ginekologi','Bedah','Bedah Orthopedi','Bedah Saraf','Luka Bakar','Saraf','Jiwa','Psikologi','Penatalaksana Penyalahgunaan NAPZA','THT','Mata','Kulit dan Kelamin','Kardiologi','Paru','Kanker','Uronefrologi','Geriatri','Radioterapi','Kedokteran Nuklir','Kusta','Rehabilitasi Medik','Isolasi','Gigi dan Mulut','Pelayanan Rawat Darurat','Perinatologi'];
      $icu = ['ICU'];
      $nicu = ['NICU'];
      $picu = ['PICU'];
      $intensif_lainnya = ['HCU','ICCU/ICVCU','RICU'];

      $nonIntensifList = "'" . implode("','", $nonIntensif) . "'";
      $icuList = "'" . implode("','", $icu) . "'";
      $nicuList = "'" . implode("','", $nicu) . "'";
      $picuList = "'" . implode("','", $picu) . "'";
      $intensifLainnyaList = "'" . implode("','", $intensif_lainnya) . "'";

      $dataMapping = $base->dbQuery("SELECT 
                                          COALESCE(STRING_AGG(CASE WHEN b.data_name IN ($nonIntensifList) THEN a.base_id::text END, ','), '-999') AS nonIntensif,
                                          COALESCE(STRING_AGG(CASE WHEN b.data_name IN ($icuList) THEN a.base_id::text END, ','), '-999') AS icu,
                                          COALESCE(STRING_AGG(CASE WHEN b.data_name IN ($nicuList) THEN a.base_id::text END, ','), '-999') AS nicu,
                                          COALESCE(STRING_AGG(CASE WHEN b.data_name IN ($picuList) THEN a.base_id::text END, ','), '-999') AS picu,
                                          COALESCE(STRING_AGG(CASE WHEN b.data_name IN ($intensifLainnyaList) THEN a.base_id::text END, ','), '-999') AS intensif_lainnya
                                      FROM rl_mapping_assign a
                                      JOIN rl_data_mapping b ON b.rdmid = a.rdmid
                                      WHERE a.rtmid = 11");
      
      $jenpel['Non Intensif'] = $dataMapping->fields['nonintensif'];
      $jenpel['ICU'] = $dataMapping->fields['icu'];
      $jenpel['NICU'] = $dataMapping->fields['nicu'];
      $jenpel['PICU'] = $dataMapping->fields['picu'];
      $jenpel['Intensif Lainnya'] = $dataMapping->fields['intensif_lainnya'];
      
      $tr = '';
      $no = 1;
      $totBor = $totLos = $totBto = $totToi = $totNdr = $totGdr = 0;
      $count = count($jenpel);
      foreach ($jenpel as $key => $hrid) {
          // INI QUERY AMBIL DARI QUERY JML BED DI LAPORAN BOR BIAR SAMA
          $totalBed = $base->dbGetOne("SELECT SUM(COALESCE(fn_total_bed(a.hcid, NUll, 8, 2025), 0)) AS jml_bed
                                        FROM hotel_class a
                                        WHERE a.hcid IN (SELECT DISTINCT aa.hcid
                                            FROM hotel_class aa, hotel_room bb, hotel_bed cc
                                            WHERE aa.hcid = bb.hcid AND bb.hrid = cc.hrid AND bb.is_aktif = 't' 
                                            and bb.hrid IN ($hrid)   
                                            ORDER BY aa.hcid) AND a.hcid <> 61 AND a.is_temp_closed = 'f' AND a.is_aktif is true   ");

          $data = $base->dbQuery("SELECT SUM(x.lama_rawat) as lama_rawat
                                    ,SUM(x.hari_rawat) as hari_rawat
                                    ,SUM(x.jml_pasien_keluar) as jml_pasien_keluar
                                    ,SUM(x.jml_pasien_keluar_hidupmati) as pasien_keluar_hidupmati
                                    ,SUM(x.jml_pasien_mati_lebih48) as pasien_mati_lebih48
                                    ,SUM(x.jml_pasien_mati) as pasien_mati
                                  from (
                                    select a.regpid,a.start_date,a.exit_date,
                                      date(a.exit_date) - date(a.start_date) as lama_rawat,
                                      (a.exit_date::date - a.start_date::date)+1 as hari_rawat,
                                      sum(case when b.is_discharged is true then 1 else 0 end) as jml_pasien_keluar,
                                      sum(case when b.is_discharged is true and b.reg_status <> 'dead' then 1 else 0 end) as jml_pasien_keluar_hidupmati,
                                      SUM(CASE WHEN b.reg_status = 'dead' and (DATE_PART('day', AGE(DATE(b.discharge_date), DATE(b.reg_date))) * 24 + DATE_PART('hour', AGE(b.discharge_date, b.reg_date))) > 48 THEN 1 ELSE 0 END) as jml_pasien_mati_lebih48,
                                      sum(case when b.reg_status = 'dead' then 1 else 0 end) as jml_pasien_mati
                                    from patient_bed_usage a
                                    inner join regpatient b on b.regpid = a.regpid 
                                    inner join hotel_bed c on c.hbid = b.current_bed_nr 
                                    inner join hotel_room d on d.hrid = c.hrid 
                                    INNER JOIN hotel_class e ON e.hcid = d.hcid
                                    where date(a.exit_date) between '".$start_date."' and '".$end_date."' 
                                    AND e.hcid <> 61 AND e.is_temp_closed = 'f' AND e.is_aktif is true
                                    AND d.hrid in ($hrid)
                                    group by a.regpid,a.start_date,a.exit_date
                                    ) x");

          $lama_rawat = $data->fields['lama_rawat'];
          $hari_rawat = $data->fields['hari_rawat'];
          $pasien_keluar_hidupmati = $data->fields['pasien_keluar_hidupmati'];
          $pasien_mati_lebih48 = $data->fields['pasien_mati_lebih48'];
          $pasien_mati = $data->fields['pasien_mati'];
          $pasien_keluar = $data->fields['jml_pasien_keluar'];

          $BOR = ($totalBed * $jml_hari_periode) > 0 ? ($hari_rawat / ($totalBed * $jml_hari_periode)) * 100 : 0;
          $LOS = $pasien_keluar > 0 ? ($lama_rawat / $pasien_keluar) : 0;
          $BTO = $totalBed > 0 ? ($pasien_keluar / $totalBed) : 0;
          $TOI = $pasien_keluar > 0 ? ((($totalBed * $jml_hari_periode) - $hari_rawat) / $pasien_keluar) : 0;
          $NDR = $pasien_keluar > 0 ? ($pasien_mati_lebih48 / $pasien_keluar) * 1000 : 0;
          $GDR = $pasien_keluar > 0 ? ($pasien_mati / $pasien_keluar) * 1000 : 0;

          $BOR = number_format($BOR, 2);
          $LOS = number_format($LOS, 2);
          $BTO = number_format($BTO, 2);
          $TOI = number_format($TOI, 2);
          $NDR = number_format($NDR, 2);
          $GDR = number_format($GDR, 2);

          
          $tr .= '<tr>
                      <td align="center">'.$no++.'</td>
                      <td>'.$key.'</td>
                      <td align="center">'.$BOR.' % </td>
                      <td align="center">'.$LOS.' % </td>
                      <td align="center">'.$BTO.' % </td>
                      <td align="center">'.$TOI.' % </td>
                      <td align="center">'.$NDR.' % </td>
                      <td align="center">'.$GDR.' % </td>
                  </tr>';

          $totBor += $BOR;
          $totLos += $LOS;
          $totBto += $BTO;
          $totToi += $TOI;
          $totNdr += $NDR;
          $totGdr += $GDR;

      }
      $avgBor = $totBor / $count;
      $avgLos = $totLos / $count;
      $avgBto = $totBto / $count;
      $avgToi = $totToi / $count;
      $avgNdr = $totNdr / $count;
      $avgGdr = $totGdr / $count;

      $tr .= '<tr class="bg-color-bluelight">
                  <td align="center">77</td>
                  <td>Rata-rata</td>
                  <td align="center">'.$avgBor.'</td>
                  <td align="center">'.$avgLos.'</td>
                  <td align="center">'.$avgBto.'</td>
                  <td align="center">'.$avgToi.'</td>
                  <td align="center">'.$avgNdr.'</td>
                  <td align="center">'.$avgGdr.'</td>
              </tr>';

      $arrmonths = ['Januari','Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
      $tpl->assign([
          'CB_MONTH' => $dp->get_combo_option_month_long_ina($month),
          'CB_YEAR' => $dp->get_combo_option_year($year, date('Y')-10, date('Y')),
          'bulan' => $arrmonths[$month-1],
          'tahun' => $year,
          'SID' => MYSID,
          'tr' => $tr,
      ]);

      $this->tpl = &$tpl;
  }

  function sub_kompilasi_morbiditas_pasien_rawat_jalan($base)
  {
    $xls = $this->get_var('xls','','txt');
    
    if($xls == 't'){
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename=KOMPILASI_PENYAKIT_MORBIDITAS_PASIEN_RAJAL.xls');
      $tpl = $base->_get_tpl("rl_63_kompilasi_morbiditas_pasien_rawat_jalan_xls.html");
    }else{
      $tpl = $base->_get_tpl("rl_63_kompilasi_morbiditas_pasien_rawat_jalan.html");
    }
    $month = $this->get_var('month', '', 'int');
    $year = $this->get_var('year', date('Y'), 'int');
    $limit = $this->get_var('limitasi',10,'int');

    $dp = new dateparse;

    $arrKelompokUmur = [
        '< 1 jam',
        '1-23 jam',
        '1-7 hr',
        '8-28 hr',
        '29 hr – <3 bln',
        '3 - < 6 bln',
        '6-11 bln',
        '1-4 th',
        '5-9 th',
        '10-14 th',
        '15-19 th',
        '20-24 th',
        '25-29 th',
        '30-34 th',
        '35-39 th',
        '40-44 th',
        '45-49 th',
        '50-54 th',
        '55-59 th',
        '60-64 th',
        '65-69 th',
        '70-74 th',
        '75-79 th',
        '80-84 th',
        '≥85 th'
    ];

    $headerUmur = '';
    foreach ($arrKelompokUmur as $key => $value) {
      $headerUmur .= '<th colspan="2" style="text-align: center;">'.$value.'</th>';
    }

    $dataHeader3 = array_merge(
        array_fill(0, 52, 'L'),
        ['Total', 'L', 'P', 'Total']
    );
    
    array_walk($dataHeader3, function(&$item, $key) {
        if ($key % 2 !== 0 && $key < 52) $item = 'P';
    });

    $header3 = '';
    foreach ($dataHeader3 as $key => $value) {
      $header3 .= '<th style="text-align: center;">'.$value.'</th>';
    }


    $kondisi_khusus_10_64 = " AND d.kode NOT LIKE 'O%' AND (d.kode NOT BETWEEN 'Z32' AND 'Z37') AND d.kode != 'Z39' ";
    $kondisi_khusus_kurang_1jam_28hr = " AND (d.kode NOT LIKE 'P%' AND d.kode != 'Z38') ";
    $kondisi_khusus_kurang_1jam_14th = " AND d.kode !=  'Z00.1'";
    $kondisi_khusus_lebih_10 = " AND d.kode NOT BETWEEN 'Z30' AND 'Z31'";

    $addSql = '';
    if($month){
      $addSql .= "AND DATE_PART('month', a.create_time) = '".$month."'";
    }

    $rs = $base->dbQuery("SELECT 
                                a.icdid,
                                d.kode,
                                d.nama,
                                COUNT(a.icdid) AS jml,
                                COUNT(CASE WHEN c.sex = 'm' THEN 1 END) AS jml_laki,
                                COUNT(CASE WHEN c.sex = 'f' THEN 1 END) AS jml_perempuan,
                                COUNT(CASE WHEN a.kasus = 1 THEN 1 END) AS jml_baru,
                                COUNT(CASE WHEN c.sex = 'm' AND a.kasus = 1 THEN 1 END) AS jml_laki_baru,
                                COUNT(CASE WHEN c.sex = 'f' AND a.kasus = 1 THEN 1 END) AS jml_perempuan_baru,
                                COUNT(CASE 
                                    WHEN AGE(b.reg_date, c.date_birth) < INTERVAL '1 hour' AND a.kasus = 1 AND c.sex = 'm' 
                                    $kondisi_khusus_10_64
                                    $kondisi_khusus_lebih_10
                                    THEN 1
                                END) AS jml_kategori_1_jam_laki,
                                COUNT(CASE 
                                    WHEN AGE(b.reg_date, c.date_birth) < INTERVAL '1 hour' AND a.kasus = 1 AND c.sex = 'f' 
                                    $kondisi_khusus_10_64
                                    $kondisi_khusus_lebih_10
                                    THEN 1
                                END) AS jml_kategori_1_jam_perempuan,
                                COUNT(CASE 
                                    WHEN AGE(b.reg_date, c.date_birth) >= INTERVAL '1 hour' 
                                        AND AGE(b.reg_date, c.date_birth) < INTERVAL '24 hours' AND a.kasus = 1 AND c.sex = 'm' 
                                        $kondisi_khusus_10_64
                                        $kondisi_khusus_lebih_10
                                        THEN 1
                                END) AS jml_kategori_1_23_jam_laki,
                                COUNT(CASE 
                                    WHEN AGE(b.reg_date, c.date_birth) >= INTERVAL '1 hour' 
                                        AND AGE(b.reg_date, c.date_birth) < INTERVAL '24 hours' AND a.kasus = 1 AND c.sex = 'f' 
                                        $kondisi_khusus_10_64
                                        $kondisi_khusus_lebih_10
                                        THEN 1
                                END) AS jml_kategori_1_23_jam_perempuan,
                                COUNT(CASE 
                                    WHEN AGE(b.reg_date, c.date_birth) >= INTERVAL '1 day' 
                                        AND AGE(b.reg_date, c.date_birth) < INTERVAL '7 days' AND a.kasus = 1 AND c.sex = 'm' 
                                        $kondisi_khusus_10_64
                                        $kondisi_khusus_lebih_10
                                        THEN 1
                                END) AS jml_kategori_1_7_hr_laki,
                                COUNT(CASE 
                                    WHEN AGE(b.reg_date, c.date_birth) >= INTERVAL '1 day' 
                                        AND AGE(b.reg_date, c.date_birth) < INTERVAL '7 days' AND a.kasus = 1 AND c.sex = 'f' 
                                        $kondisi_khusus_10_64
                                        $kondisi_khusus_lebih_10
                                        THEN 1
                                END) AS jml_kategori_1_7_hr_perempuan,
                                COUNT(CASE 
                                    WHEN AGE(b.reg_date, c.date_birth) >= INTERVAL '7 days' 
                                        AND AGE(b.reg_date, c.date_birth) < INTERVAL '28 days' AND a.kasus = 1 AND c.sex = 'm' 
                                        $kondisi_khusus_10_64
                                        $kondisi_khusus_lebih_10
                                        THEN 1
                                END) AS jml_kategori_8_28_hr_laki,
                                COUNT(CASE 
                                    WHEN AGE(b.reg_date, c.date_birth) >= INTERVAL '7 days' 
                                        AND AGE(b.reg_date, c.date_birth) < INTERVAL '28 days' AND a.kasus = 1 AND c.sex = 'f' 
                                        $kondisi_khusus_10_64
                                        $kondisi_khusus_lebih_10
                                        THEN 1
                                END) AS jml_kategori_8_28_hr_perempuan,
                                COUNT(CASE 
                                    WHEN AGE(b.reg_date, c.date_birth) >= INTERVAL '28 days' 
                                        AND AGE(b.reg_date, c.date_birth) < INTERVAL '3 months' AND a.kasus = 1 AND c.sex = 'm' 
                                        $kondisi_khusus_10_64
                                        $kondisi_khusus_lebih_10
                                        $kondisi_khusus_kurang_1jam_28hr
                                        THEN 1
                                END) AS jml_kategori_29_hr_3_bln_laki,
                                COUNT(CASE 
                                    WHEN AGE(b.reg_date, c.date_birth) >= INTERVAL '28 days' 
                                        AND AGE(b.reg_date, c.date_birth) < INTERVAL '3 months' AND a.kasus = 1 AND c.sex = 'f' 
                                        $kondisi_khusus_10_64
                                        $kondisi_khusus_lebih_10
                                        $kondisi_khusus_kurang_1jam_28hr
                                        THEN 1
                                END) AS jml_kategori_29_hr_3_bln_perempuan,
                                COUNT(CASE 
                                    WHEN AGE(b.reg_date, c.date_birth) >= INTERVAL '3 months' 
                                        AND AGE(b.reg_date, c.date_birth) < INTERVAL '6 months' AND a.kasus = 1 AND c.sex = 'm' 
                                        $kondisi_khusus_10_64
                                        $kondisi_khusus_lebih_10
                                        $kondisi_khusus_kurang_1jam_28hr
                                        THEN 1
                                END) AS jml_kategori_3_6_bln_laki,
                                COUNT(CASE 
                                    WHEN AGE(b.reg_date, c.date_birth) >= INTERVAL '3 months' 
                                        AND AGE(b.reg_date, c.date_birth) < INTERVAL '6 months' AND a.kasus = 1 AND c.sex = 'f' 
                                        $kondisi_khusus_10_64
                                        $kondisi_khusus_lebih_10
                                        $kondisi_khusus_kurang_1jam_28hr
                                        THEN 1
                                END) AS jml_kategori_3_6_bln_perempuan,
                                COUNT(CASE 
                                    WHEN AGE(b.reg_date, c.date_birth) >= INTERVAL '6 months' 
                                        AND AGE(b.reg_date, c.date_birth) < INTERVAL '11 months' AND a.kasus = 1 AND c.sex = 'm' 
                                        $kondisi_khusus_10_64
                                        $kondisi_khusus_lebih_10
                                        $kondisi_khusus_kurang_1jam_28hr
                                        THEN 1
                                END) AS jml_kategori_6_11_bln_laki,
                                COUNT(CASE 
                                    WHEN AGE(b.reg_date, c.date_birth) >= INTERVAL '6 months' 
                                        AND AGE(b.reg_date, c.date_birth) < INTERVAL '11 months' AND a.kasus = 1 AND c.sex = 'f' 
                                        $kondisi_khusus_10_64
                                        $kondisi_khusus_lebih_10
                                        $kondisi_khusus_kurang_1jam_28hr
                                        THEN 1
                                END) AS jml_kategori_6_11_bln_perempuan,
                                COUNT(CASE 
                                    WHEN EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) >= 1 AND EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) < 4 AND a.kasus = 1 AND c.sex = 'm' 
                                    $kondisi_khusus_10_64
                                    $kondisi_khusus_lebih_10
                                    $kondisi_khusus_kurang_1jam_28hr
                                    THEN 1
                                    END) AS jml_kategori_1_4_th_laki,
                                COUNT(CASE 
                                    WHEN EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) >= 1 AND EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) < 4 AND a.kasus = 1 AND c.sex = 'f' 
                                    $kondisi_khusus_10_64
                                    $kondisi_khusus_lebih_10
                                    $kondisi_khusus_kurang_1jam_28hr
                                    THEN 1
                                    END) AS jml_kategori_1_4_th_perempuan,
                                COUNT(CASE 
                                    WHEN EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) >= 4 AND EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) < 10 AND a.kasus = 1 AND c.sex = 'm' 
                                    $kondisi_khusus_10_64
                                    $kondisi_khusus_lebih_10
                                    $kondisi_khusus_kurang_1jam_28hr
                                    THEN 1
                                    END) AS jml_kategori_5_9_th_laki,
                                COUNT(CASE 
                                    WHEN EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) >= 4 AND EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) < 10 AND a.kasus = 1 AND c.sex = 'f' 
                                    $kondisi_khusus_10_64
                                    $kondisi_khusus_lebih_10
                                    $kondisi_khusus_kurang_1jam_28hr
                                    THEN 1
                                    END) AS jml_kategori_5_9_th_perempuan,
                                COUNT(CASE 
                                    WHEN EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) >= 10 AND EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) < 15 AND a.kasus = 1 AND c.sex = 'm' 
                                    $kondisi_khusus_kurang_1jam_28hr
                                    THEN 1
                                    END) AS jml_kategori_10_14_th_laki,
                                COUNT(CASE 
                                    WHEN EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) >= 10 AND EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) < 15 AND a.kasus = 1 AND c.sex = 'f' 
                                    $kondisi_khusus_kurang_1jam_28hr
                                    THEN 1
                                    END) AS jml_kategori_10_14_th_perempuan,
                                COUNT(CASE 
                                    WHEN EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) >= 15 AND EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) < 20 AND a.kasus = 1 AND c.sex = 'm' 
                                    $kondisi_khusus_kurang_1jam_28hr
                                    $kondisi_khusus_kurang_1jam_14th
                                    THEN 1
                                    END) AS jml_kategori_15_19_th_laki,
                                COUNT(CASE 
                                    WHEN EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) >= 15 AND EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) < 20 AND a.kasus = 1 AND c.sex = 'f' 
                                    $kondisi_khusus_kurang_1jam_28hr
                                    $kondisi_khusus_kurang_1jam_14th
                                    THEN 1
                                    END) AS jml_kategori_15_19_th_perempuan,
                                COUNT(CASE 
                                    WHEN EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) >= 20 AND EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) < 25 AND a.kasus = 1 AND c.sex = 'm' 
                                    $kondisi_khusus_kurang_1jam_28hr
                                    $kondisi_khusus_kurang_1jam_14th
                                    THEN 1
                                    END) AS jml_kategori_20_24_th_laki,
                                COUNT(CASE 
                                    WHEN EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) >= 20 AND EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) < 25 AND a.kasus = 1 AND c.sex = 'f' 
                                    $kondisi_khusus_kurang_1jam_28hr
                                    $kondisi_khusus_kurang_1jam_14th
                                    THEN 1
                                    END) AS jml_kategori_20_24_th_perempuan,
                                COUNT(CASE 
                                    WHEN EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) >= 25 AND EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) < 30 AND a.kasus = 1 AND c.sex = 'm' 
                                    $kondisi_khusus_kurang_1jam_28hr
                                    $kondisi_khusus_kurang_1jam_14th
                                    THEN 1
                                    END) AS jml_kategori_25_29_th_laki,
                                COUNT(CASE 
                                    WHEN EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) >= 25 AND EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) < 30 AND a.kasus = 1 AND c.sex = 'f' 
                                    $kondisi_khusus_kurang_1jam_28hr
                                    $kondisi_khusus_kurang_1jam_14th
                                    THEN 1
                                    END) AS jml_kategori_25_29_th_perempuan,
                                COUNT(CASE 
                                    WHEN EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) >= 30 AND EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) < 35 AND a.kasus = 1 AND c.sex = 'm' 
                                    $kondisi_khusus_kurang_1jam_28hr
                                    $kondisi_khusus_kurang_1jam_14th
                                    THEN 1
                                    END) AS jml_kategori_30_34_th_laki,
                                COUNT(CASE 
                                    WHEN EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) >= 30 AND EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) < 35 AND a.kasus = 1 AND c.sex = 'f' 
                                    $kondisi_khusus_kurang_1jam_28hr
                                    $kondisi_khusus_kurang_1jam_14th
                                    THEN 1
                                    END) AS jml_kategori_30_34_th_perempuan,
                                COUNT(CASE 
                                    WHEN EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) >= 35 AND EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) < 40 AND a.kasus = 1 AND c.sex = 'm' 
                                    $kondisi_khusus_kurang_1jam_28hr
                                    $kondisi_khusus_kurang_1jam_14th
                                    THEN 1
                                    END) AS jml_kategori_35_39_th_laki,
                                COUNT(CASE 
                                    WHEN EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) >= 35 AND EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) < 40 AND a.kasus = 1 AND c.sex = 'f' 
                                    $kondisi_khusus_kurang_1jam_28hr
                                    $kondisi_khusus_kurang_1jam_14th
                                    THEN 1
                                    END) AS jml_kategori_35_39_th_perempuan,
                                COUNT(CASE 
                                    WHEN EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) >= 40 AND EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) < 45 AND a.kasus = 1 AND c.sex = 'm' 
                                    $kondisi_khusus_kurang_1jam_28hr
                                    $kondisi_khusus_kurang_1jam_14th
                                    THEN 1
                                    END) AS jml_kategori_40_44_th_laki,
                                COUNT(CASE 
                                    WHEN EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) >= 40 AND EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) < 45 AND a.kasus = 1 AND c.sex = 'f' 
                                    $kondisi_khusus_kurang_1jam_28hr
                                    $kondisi_khusus_kurang_1jam_14th
                                    THEN 1
                                    END) AS jml_kategori_40_44_th_perempuan,
                                COUNT(CASE 
                                    WHEN EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) >= 45 AND EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) < 50 AND a.kasus = 1 AND c.sex = 'm' 
                                    $kondisi_khusus_kurang_1jam_28hr
                                    $kondisi_khusus_kurang_1jam_14th
                                    THEN 1
                                    END) AS jml_kategori_45_49_th_laki,
                                COUNT(CASE 
                                    WHEN EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) >= 45 AND EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) < 50 AND a.kasus = 1 AND c.sex = 'f' 
                                    $kondisi_khusus_kurang_1jam_28hr
                                    $kondisi_khusus_kurang_1jam_14th
                                    THEN 1
                                    END) AS jml_kategori_45_49_th_perempuan,
                                COUNT(CASE 
                                    WHEN EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) >= 50 AND EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) < 55 AND a.kasus = 1 AND c.sex = 'm' 
                                    $kondisi_khusus_kurang_1jam_28hr
                                    $kondisi_khusus_kurang_1jam_14th
                                    THEN 1
                                    END) AS jml_kategori_50_54_th_laki,
                                COUNT(CASE 
                                    WHEN EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) >= 50 AND EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) < 55 AND a.kasus = 1 AND c.sex = 'f' 
                                    $kondisi_khusus_kurang_1jam_28hr
                                    $kondisi_khusus_kurang_1jam_14th
                                    THEN 1
                                    END) AS jml_kategori_50_54_th_perempuan,
                                COUNT(CASE 
                                    WHEN EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) >= 55 AND EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) < 60 AND a.kasus = 1 AND c.sex = 'm' 
                                    $kondisi_khusus_kurang_1jam_28hr
                                    $kondisi_khusus_kurang_1jam_14th
                                    THEN 1
                                    END) AS jml_kategori_55_59_th_laki,
                                COUNT(CASE 
                                    WHEN EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) >= 55 AND EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) < 60 AND a.kasus = 1 AND c.sex = 'f' 
                                    $kondisi_khusus_kurang_1jam_28hr
                                    $kondisi_khusus_kurang_1jam_14th
                                    THEN 1
                                    END) AS jml_kategori_55_59_th_perempuan,
                                COUNT(CASE 
                                    WHEN EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) >= 60 AND EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) < 65 AND a.kasus = 1 AND c.sex = 'm' 
                                    $kondisi_khusus_kurang_1jam_28hr
                                    $kondisi_khusus_kurang_1jam_14th
                                    THEN 1
                                    END) AS jml_kategori_60_64_th_laki,
                                COUNT(CASE 
                                    WHEN EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) >= 60 AND EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) < 65 AND a.kasus = 1 AND c.sex = 'f' 
                                    $kondisi_khusus_kurang_1jam_28hr
                                    $kondisi_khusus_kurang_1jam_14th
                                    THEN 1
                                    END) AS jml_kategori_60_64_th_perempuan,
                                COUNT(CASE 
                                    WHEN EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) >= 65 AND EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) < 70 AND a.kasus = 1 AND c.sex = 'm' 
                                    $kondisi_khusus_10_64
                                    $kondisi_khusus_kurang_1jam_28hr
                                    $kondisi_khusus_kurang_1jam_14th
                                    THEN 1
                                    END) AS jml_kategori_65_69_th_laki,
                                COUNT(CASE 
                                    WHEN EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) >= 65 AND EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) < 70 AND a.kasus = 1 AND c.sex = 'f' 
                                    $kondisi_khusus_10_64
                                    $kondisi_khusus_kurang_1jam_28hr
                                    $kondisi_khusus_kurang_1jam_14th
                                    THEN 1
                                    END) AS jml_kategori_65_69_th_perempuan,
                                COUNT(CASE 
                                    WHEN EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) >= 70 AND EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) < 75 AND a.kasus = 1 AND c.sex = 'm' 
                                    $kondisi_khusus_10_64
                                    $kondisi_khusus_kurang_1jam_28hr
                                    $kondisi_khusus_kurang_1jam_14th
                                    THEN 1
                                    END) AS jml_kategori_70_74_th_laki,
                                COUNT(CASE 
                                    WHEN EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) >= 70 AND EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) < 75 AND a.kasus = 1 AND c.sex = 'f' 
                                    $kondisi_khusus_10_64
                                    $kondisi_khusus_kurang_1jam_28hr
                                    $kondisi_khusus_kurang_1jam_14th
                                    THEN 1
                                    END) AS jml_kategori_70_74_th_perempuan,
                                COUNT(CASE 
                                    WHEN EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) >= 75 AND EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) < 80 AND a.kasus = 1 AND c.sex = 'm' 
                                    $kondisi_khusus_10_64
                                    $kondisi_khusus_kurang_1jam_28hr
                                    $kondisi_khusus_kurang_1jam_14th
                                    THEN 1
                                    END) AS jml_kategori_75_79_th_laki,
                                COUNT(CASE 
                                    WHEN EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) >= 75 AND EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) < 80 AND a.kasus = 1 AND c.sex = 'f' 
                                    $kondisi_khusus_10_64
                                    $kondisi_khusus_kurang_1jam_28hr
                                    $kondisi_khusus_kurang_1jam_14th
                                    THEN 1
                                    END) AS jml_kategori_75_79_th_perempuan,
                                COUNT(CASE 
                                    WHEN EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) >= 80 AND EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) < 85 AND a.kasus = 1 AND c.sex = 'm' 
                                    $kondisi_khusus_10_64
                                    $kondisi_khusus_kurang_1jam_28hr
                                    $kondisi_khusus_kurang_1jam_14th
                                    THEN 1
                                    END) AS jml_kategori_80_84_th_laki,
                                COUNT(CASE 
                                    WHEN EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) >= 80 AND EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) < 85 AND a.kasus = 1 AND c.sex = 'f' 
                                    $kondisi_khusus_10_64
                                    $kondisi_khusus_kurang_1jam_28hr
                                    $kondisi_khusus_kurang_1jam_14th
                                    THEN 1
                                    END) AS jml_kategori_80_84_th_perempuan,
                                COUNT(CASE 
                                    WHEN EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) >= 85 AND a.kasus = 1 AND c.sex = 'm' 
                                    $kondisi_khusus_10_64
                                    $kondisi_khusus_kurang_1jam_28hr
                                    $kondisi_khusus_kurang_1jam_14th
                                    THEN 1
                                    END) AS jml_kategori_85_t_laki,
                                COUNT(CASE 
                                    WHEN EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) >= 85 AND a.kasus = 1 AND c.sex = 'f' 
                                    $kondisi_khusus_10_64
                                    $kondisi_khusus_kurang_1jam_28hr
                                    $kondisi_khusus_kurang_1jam_14th
                                    THEN 1
                                    END) AS jml_kategori_85_t_perempuan
                            FROM patient_icd a
                            JOIN regpatient b ON b.regpid = a.regpid AND b.is_inpatient IS FALSE
                            JOIN person c ON c.pid = b.pid 
                            JOIN icd10 d ON d.icdid = a.icdid 
                            WHERE a.is_utama is TRUE AND d.icd2010 IS TRUE AND DATE_PART('year', a.create_time) = $year 
                              $addSql
                              AND (d.kode NOT BETWEEN 'O60' AND 'O75')
                              AND (d.kode NOT BETWEEN 'O80' AND 'O84')
                              AND (d.kode NOT BETWEEN 'O85' AND 'O92')
                              AND (d.kode != 'P95')
                              AND (d.kode != 'Z38')
                            GROUP BY a.icdid, d.kode, d.nama
                            ORDER BY jml desc,d.kode
                            --limit $limit
                            ");

    $tpl->defineDynamicBlock('row');

    if ($rs->EOF) 
    $tpl->assign('row',"<tr><td colspan='17'>".$base->getLang('Data tidak ditemukan')."</td></tr>"); 

    $no = 1;
    while(!$rs->EOF)
    {
      $tpl->assignDynamic('row',array(
            'vno' => $no++,
            'vkode' => $rs->fields['kode'],
            'vnama' => $rs->fields['nama'],
            'vjml_l' => $rs->fields['jml_laki'],
            'vjml_p' => $rs->fields['jml_perempuan'],
            'vjml_total' => $rs->fields['jml'],
            'vjml_l_baru' => $rs->fields['jml_laki_baru'],
            'vjml_p_baru' => $rs->fields['jml_perempuan_baru'],
            'vjml_total_baru' => $rs->fields['jml_baru'],
            'jml_kategori_1_jam_laki' => $rs->fields['jml_kategori_1_jam_laki'],
            'jml_kategori_1_jam_perempuan' => $rs->fields['jml_kategori_1_jam_perempuan'],
            'jml_kategori_1_23_jam_laki' => $rs->fields['jml_kategori_1_23_jam_laki'],
            'jml_kategori_1_23_jam_perempuan' => $rs->fields['jml_kategori_1_23_jam_perempuan'],
            'jml_kategori_1_7_hr_laki' => $rs->fields['jml_kategori_1_7_hr_laki'],
            'jml_kategori_1_7_hr_perempuan' => $rs->fields['jml_kategori_1_7_hr_perempuan'],
            'jml_kategori_8_28_hr_laki' => $rs->fields['jml_kategori_8_28_hr_laki'],
            'jml_kategori_8_28_hr_perempuan' => $rs->fields['jml_kategori_8_28_hr_perempuan'],
            'jml_kategori_29_hr_3_bln_laki' => $rs->fields['jml_kategori_29_hr_3_bln_laki'],
            'jml_kategori_29_hr_3_bln_perempuan' => $rs->fields['jml_kategori_29_hr_3_bln_perempuan'],
            'jml_kategori_3_6_bln_laki' => $rs->fields['jml_kategori_3_6_bln_laki'],
            'jml_kategori_3_6_bln_perempuan' => $rs->fields['jml_kategori_3_6_bln_perempuan'],
            'jml_kategori_6_11_bln_laki' => $rs->fields['jml_kategori_6_11_bln_laki'],
            'jml_kategori_6_11_bln_perempuan' => $rs->fields['jml_kategori_6_11_bln_perempuan'],
            'jml_kategori_1_4_th_laki' => $rs->fields['jml_kategori_1_4_th_laki'],
            'jml_kategori_1_4_th_perempuan' => $rs->fields['jml_kategori_1_4_th_perempuan'],
            'jml_kategori_5_9_th_laki' => $rs->fields['jml_kategori_5_9_th_laki'],
            'jml_kategori_5_9_th_perempuan' => $rs->fields['jml_kategori_5_9_th_perempuan'],
            'jml_kategori_10_14_th_laki' => $rs->fields['jml_kategori_10_14_th_laki'],
            'jml_kategori_10_14_th_perempuan' => $rs->fields['jml_kategori_10_14_th_perempuan'],
            'jml_kategori_15_19_th_laki' => $rs->fields['jml_kategori_15_19_th_laki'],
            'jml_kategori_15_19_th_perempuan' => $rs->fields['jml_kategori_15_19_th_perempuan'],
            'jml_kategori_20_24_th_laki' => $rs->fields['jml_kategori_20_24_th_laki'],
            'jml_kategori_20_24_th_perempuan' => $rs->fields['jml_kategori_20_24_th_perempuan'],
            'jml_kategori_25_29_th_laki' => $rs->fields['jml_kategori_25_29_th_laki'],
            'jml_kategori_25_29_th_perempuan' => $rs->fields['jml_kategori_25_29_th_perempuan'],
            'jml_kategori_30_34_th_laki' => $rs->fields['jml_kategori_30_34_th_laki'],
            'jml_kategori_30_34_th_perempuan' => $rs->fields['jml_kategori_30_34_th_perempuan'],
            'jml_kategori_35_39_th_laki' => $rs->fields['jml_kategori_35_39_th_laki'],
            'jml_kategori_35_39_th_perempuan' => $rs->fields['jml_kategori_35_39_th_perempuan'],
            'jml_kategori_40_44_th_laki' => $rs->fields['jml_kategori_40_44_th_laki'],
            'jml_kategori_40_44_th_perempuan' => $rs->fields['jml_kategori_40_44_th_perempuan'],
            'jml_kategori_45_49_th_laki' => $rs->fields['jml_kategori_45_49_th_laki'],
            'jml_kategori_45_49_th_perempuan' => $rs->fields['jml_kategori_45_49_th_perempuan'],
            'jml_kategori_50_54_th_laki' => $rs->fields['jml_kategori_50_54_th_laki'],
            'jml_kategori_50_54_th_perempuan' => $rs->fields['jml_kategori_50_54_th_perempuan'],
            'jml_kategori_55_59_th_laki' => $rs->fields['jml_kategori_55_59_th_laki'],
            'jml_kategori_55_59_th_perempuan' => $rs->fields['jml_kategori_55_59_th_perempuan'],
            'jml_kategori_60_64_th_laki' => $rs->fields['jml_kategori_60_64_th_laki'],
            'jml_kategori_60_64_th_perempuan' => $rs->fields['jml_kategori_60_64_th_perempuan'],
            'jml_kategori_65_69_th_laki' => $rs->fields['jml_kategori_65_69_th_laki'],
            'jml_kategori_65_69_th_perempuan' => $rs->fields['jml_kategori_65_69_th_perempuan'],
            'jml_kategori_70_74_th_laki' => $rs->fields['jml_kategori_70_74_th_laki'],
            'jml_kategori_70_74_th_perempuan' => $rs->fields['jml_kategori_70_74_th_perempuan'],
            'jml_kategori_75_79_th_laki' => $rs->fields['jml_kategori_75_79_th_laki'],
            'jml_kategori_75_79_th_perempuan' => $rs->fields['jml_kategori_75_79_th_perempuan'],
            'jml_kategori_80_84_th_laki' => $rs->fields['jml_kategori_80_84_th_laki'],
            'jml_kategori_80_84_th_perempuan' => $rs->fields['jml_kategori_80_84_th_perempuan'],
            'jml_kategori_85_t_laki' => $rs->fields['jml_kategori_85_t_laki'],
            'jml_kategori_85_t_perempuan' => $rs->fields['jml_kategori_85_t_perempuan'],
      ));
      $tpl->parseConcatDynamic('row');
      $rs->movenext();
    }

    $arrmonths = ['Januari','Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $tpl->assign([
      'CB_MONTH' => $dp->get_combo_option_month_long_ina($month),
      'CB_YEAR' => $dp->get_combo_option_year($year, date('Y')-10, date('Y')),
      'headerUmur' => $headerUmur,
      'header3' => $header3,
      'sel10' => $limit == '10' ? 'selected' : '',
      'sel20' => $limit == '20' ? 'selected' : '',
      'sel30' => $limit == '30' ? 'selected' : '',
      'bulan' => $arrmonths[$month-1],
      'tahun' => $year,
      'SID' => MYSID,
    ]);
    $this->tpl = &$tpl;
  }
  
  function sub_10_besar_kasus_baru_penyakit_rawat_jalan($base)
  {
    $xls = $this->get_var('xls','','txt');
    
    if($xls == 't'){
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename=10_BESAR_PENYAKIT_RAJAL.xls');
      $tpl = $base->_get_tpl("rl_63_10_besar_kasus_baru_penyakit_rawat_jalan_xls.html");
    }else{
      $tpl = $base->_get_tpl("rl_63_10_besar_kasus_baru_penyakit_rawat_jalan.html");
    }
    $month = $this->get_var('month', '', 'int');
    $year = $this->get_var('year', date('Y'), 'int');
    $limit = $this->get_var('limitasi',10,'int');
    $did = $this->get_var('did','','txt');
    $ifirm_id = $this->get_var('ifirm_id','','int');
    $doc_id = $this->get_var('doc_id','','int');
    $nama_dokter = $this->get_var('nama_dokter','','txt');
    $nama_penjamin = $this->get_var('nama_penjamin','','txt');
    $nama_dept = $this->get_var('nama_dept','','txt');

    $addSql = '';
    if($month){
      $addSql .= " AND DATE_PART('month', a.create_time) = '".$month."'";
    }

    if($did){
      $addSql .= " AND b.current_dept_nr = '".$did."'";
    }

    if($ifirm_id){
      $addSql .= " AND b.ifirm_id = ".$ifirm_id;
    }

    if($doc_id){
      $addSql .= " AND b.doctor_id = ".$doc_id;
    }

    $rs = $base->dbQuery("SELECT 
                                a.icdid,
                                d.kode,
                                d.nama,
                                COUNT(a.icdid) AS jml,
                                COUNT(CASE WHEN c.sex = 'm' THEN 1 END) AS jml_laki,
                                COUNT(CASE WHEN c.sex = 'f' THEN 1 END) AS jml_perempuan,
                                COUNT(CASE WHEN a.kasus = 1 THEN 1 END) AS jml_baru,
                                COUNT(CASE WHEN (c.sex = 'm' and a.kasus = 1) THEN 1 END) AS jml_laki_baru,
                                COUNT(CASE WHEN (c.sex = 'f' and a.kasus = 1) THEN 1 END) AS jml_perempuan_baru
                            FROM patient_icd a
                            JOIN regpatient b ON b.regpid = a.regpid AND b.is_inpatient IS FALSE
                            JOIN person c ON c.pid = b.pid 
                            JOIN icd10 d ON d.icdid = a.icdid 
                            WHERE a.is_utama is TRUE AND DATE_PART('year', a.create_time) = '".$year."'
                              $addSql
                              AND d.kode NOT IN ('O80', 'O82') 
                              AND d.kode NOT LIKE 'R%' 
                              AND d.kode NOT LIKE 'V%' 
                              AND d.kode NOT LIKE 'W%' 
                              AND d.kode NOT LIKE 'X%' 
                              AND d.kode NOT LIKE 'Y%' 
                              AND d.kode NOT LIKE 'Z%'
                            GROUP BY a.icdid, d.kode, d.nama
                            ORDER BY jml desc,d.kode
                            limit $limit");

    $tpl->defineDynamicBlock('row');

    if ($rs->EOF) 
    $tpl->assign('row',"<tr><td colspan='17'>".$base->getLang('Data tidak ditemukan')."</td></tr>"); 

    $no = 1;
    while(!$rs->EOF)
    {
      $tpl->assignDynamic('row',array(
            'vno' => $no++,
            'vkode' => $rs->fields['kode'],
            'vnama' => $rs->fields['nama'],
            'vjml_l' => $rs->fields['jml_laki'],
            'vjml_p' => $rs->fields['jml_perempuan'],
            'vjml_total' => $rs->fields['jml'],
            'vjml_l_baru' => $rs->fields['jml_laki_baru'],
            'vjml_p_baru' => $rs->fields['jml_perempuan_baru'],
            'vjml_total_baru' => $rs->fields['jml_baru'],
      ));
      $tpl->parseConcatDynamic('row');
      $rs->movenext();
    }

    $dp = new dateparse;

    $sqd = "SELECT name_formal, did
        FROM department
        WHERE is_del <> 't' AND dept_type = '0' AND admit_outpatient = 't'
        ORDER BY name_formal";
    $rd = $base->dbQuery($sqd);
    $cbdept = $rd->getMenu2('did', $did, true, false, 0, 'class="textbox" id="did"');

    $sqlf = "SELECT 'UMUM' AS ifirm_name, -1 AS ifirm_id UNION
             SELECT ifirm_name, ifirm_id FROM insurance_firm
             ORDER BY ifirm_name";
    $rsf = $base->dbQuery($sqlf);
    
    $sql_dokter = "SELECT a.nama,a.pid FROM list_dokter a WHERE a.is_dead='f' AND a.is_discharged='f' ORDER BY a.nama";
    $rs_dokter = $base->dbQuery($sql_dokter);
    $cb_dokter = $rs_dokter->getMenu2("doc_id",$doc_id,true,false,0,"id='doc_id'");

    $desc = '';
    $dataDesc = [];
    if (!empty($nama_dokter)) {
        $dataDesc[] = "Dokter: $nama_dokter";
    }
    if (!empty($nama_penjamin)) {
        $dataDesc[] = "Penjamin: $nama_penjamin";
    }
    if (!empty($nama_dept)) {
        $dataDesc[] = "Departmen: $nama_dept";
    }
    $desc = implode(" | ", $dataDesc);
    $arrmonths = ['Januari','Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $tpl->assign([
      'CB_MONTH' => $dp->get_combo_option_month_long_ina($month),
      'CB_YEAR' => $dp->get_combo_option_year($year, date('Y')-10, date('Y')),
      'sel10' => $limit == '10' ? 'selected' : '',
      'sel20' => $limit == '20' ? 'selected' : '',
      'sel30' => $limit == '30' ? 'selected' : '',
      'CBFIRM'    => $rsf->getMenu2('ifirm_id', $ifirm_id, true, false, 0, 'class="textbox" id="ifirm_id"'),
      'CB_DOKTER' => $cb_dokter,
      'CBDEPT' => $cbdept,
      'desc' => $desc,
      'bulan' => $arrmonths[$month-1],
      'tahun' => $year,
      'nama_dokter' => $nama_dokter,
      'nama_penjamin' => $nama_penjamin,
      'nama_dept' => $nama_dept,
      'SID' => MYSID,
    ]);
    $this->tpl = &$tpl;
  }

  function sub_10_besar_kunjungan_penyakit_rawat_jalan($base)
  {
    $tpl = $base->_get_tpl("rl_63_10_besar_kunjungan_penyakit_rawat_jalan.html");
    $month = $this->get_var('month', date('m'), 'int');
    $year = $this->get_var('year', date('Y'), 'int');

    $dp = new dateparse;

    $tpl->assign([
      'CB_MONTH' => $dp->get_combo_option_month_long_ina($month),
      'CB_YEAR' => $dp->get_combo_option_year($year, date('Y')-10, date('Y')),
      'SID' => MYSID,
    ]);
    $this->tpl = &$tpl;
  }

  function sub_rekapitulasi_pengunjung($base){ 

    $xls = $this->get_var('xls','','txt');
    
    if($xls == 't'){
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename=RL_34_REKAPITULASI_PENGUNJUNG.xls');
      $tpl = $base->_get_tpl('rl_63_rekapitulasi_pengunjung_xls.html');   
    }else{
      $tpl = $base->_get_tpl('rl_63_rekapitulasi_pengunjung.html');   
    }
    
		$month = $this->get_var('month', '', 'int');
    $year = $this->get_var('year', date('Y'), 'int');

    $dp = new dateparse;

    $addSql = '';
    if($month){
      $addSql .= " AND DATE_PART('month', a.create_time) = '".$month."'";
    }

    $rs = $base->dbQuery("SELECT 
                              COALESCE(SUM(CASE WHEN x.jml = 1 THEN 1 ELSE 0 END),0) AS pbaru,
                              COALESCE(SUM(CASE WHEN x.jml > 1 THEN 1 ELSE 0 END),0) AS plama
                          FROM (
                              SELECT 
                                  a.pid, 
                                  COUNT(b.regpid) AS jml
                              FROM person a
                              LEFT JOIN regpatient b ON b.pid = a.pid AND b.pid > 0 
                              WHERE DATE_PART('year', a.create_time) = '".$year."'
                              $addSql
                              GROUP BY a.pid
                          ) x");

    $arrmonths = ['Januari','Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $tpl->assign([
      'CB_MONTH' => $dp->get_combo_option_month_long_ina($month),
      'CB_YEAR' => $dp->get_combo_option_year($year, date('Y')-10, date('Y')),
      'pbaru' => $rs->fields['pbaru'],
      'plama' => $rs->fields['plama'],
      'ptotal' => $rs->fields['plama'] + $rs->fields['pbaru'],
      'bulan' => $arrmonths[$month-1],
      'tahun' => $year,
      'SID' => MYSID,
    ]);

    $this->tpl = $tpl;
  }

  function sub_rekapitulasi_kunjungan($base){
    $xls = $this->get_var('xls','','txt');
    if($xls){
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename=REKAPITULASI_KUNJUNGAN.xls');
      $tpl = $base->_get_tpl("rl_63_rekapitulasi_kunjungan_xls.html");
    }else{
      $tpl = $base->_get_tpl("rl_63_rekapitulasi_kunjungan.html");
    }
    $tpl->defineDynamicBlock('row');

    $month = $this->get_var('month', '', 'int');
    $year = $this->get_var('year', date('Y'), 'int');

    $dp = new dateparse;

    $arrmonths = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $tpl->assign([
      'CB_MONTH' => $dp->get_combo_option_month_long_ina($month),
      'CB_YEAR' => $dp->get_combo_option_year($year, date('Y')-10, date('Y')),
      'bulan' => $arrmonths[$month - 1],
      'tahun' => $year,
      'SID' => MYSID,
    ]);
    
    $dataMapping = $base->dbQuery("SELECT a.*--,string_agg(b.base_id::text,',') as ptlsid 
                                    FROM rl_data_mapping a
                                    left join rl_mapping_assign b on b.rdmid = a.rdmid and b.rtmid = 8
                                    WHERE a.rtmid = 8 
                                    group by a.rdmid,a.parent_id ,a.data_name ,a.data_order ,a.is_header ,a.rtmid
                                    ORDER BY a.data_order,a.rdmid");
    $jenisKegiatan = [];
    while(!$dataMapping->EOF){
      $item = array_filter($dataMapping->fields, function($key) {
          return !is_int($key);
      }, ARRAY_FILTER_USE_KEY);
      // $item['ptlsid'] = isset($item['ptlsid']) ? explode(',', $item['ptlsid']) : [];
      $jenisKegiatan[] = $item;
      $dataMapping->movenext();
    }
    $sql_where = '';
    if ($month) $sql_where .= " AND date_part('month',b.reg_date) = '$month'";
    $rs = $base->dbQuery("WITH ranked_data AS (
                              SELECT 
                                b.regpid, 
                                b.pid, 
                                b.reg_date, 
                                e.data_name AS kegiatan, 
                                f.sex, 
                                (CASE WHEN g.data IS NULL THEN 'Luar Kota' ELSE 'Dalam Kota' END) AS kategori,
                                ROW_NUMBER() OVER (PARTITION BY date(b.reg_date), b.pid ORDER BY b.regpid ASC) AS rn
                              from regpatient b
                              join rl_mapping_assign d on d.base_id = b.current_dept_nr and d.rtmid = 8
                              join rl_data_mapping e on e.rdmid = d.rdmid
                              join person f on f.pid = b.pid
                              LEFT JOIN configs g ON g.confname = 'city' AND lower(f.kabupaten) LIKE '%' || lower(g.data) || '%'
                              where date_part('year',b.reg_date) = '$year' 
                              $sql_where
                              ORDER BY b.regpid,e.data_name
                          )
                          SELECT regpid, pid, reg_date, kegiatan, sex, kategori
                          FROM ranked_data
                          WHERE rn = 1;");
    $dataKunjungan = [];
    while(!$rs->EOF){
      $item = array_filter($rs->fields, function($key) {
          return !is_int($key);
      }, ARRAY_FILTER_USE_KEY);
      $dataKunjungan[] = $item;
      $rs->movenext();
    }

    $jmlKegiatan = [];
    $totalKegiatan = [];
    $totalSub = [];
    $totalKunjungan = count($dataKunjungan);
    foreach ($dataKunjungan as $item) {
        $sex = $item['sex'];
        $kategori = $item['kategori'];
        $kegiatan = $item['kegiatan'];

        if (!isset($jmlKegiatan[$sex])) {
            $jmlKegiatan[$sex] = [];
        }

        if (!isset($jmlKegiatan[$sex][$kategori])) {
            $jmlKegiatan[$sex][$kategori] = [];
        }

        if (!isset($jmlKegiatan[$sex][$kategori][$kegiatan])) {
            $jmlKegiatan[$sex][$kategori][$kegiatan] = 1;
        } else {
            $jmlKegiatan[$sex][$kategori][$kegiatan]++;
        }

        if (!isset($totalKegiatan[$kegiatan])) {
            $totalKegiatan[$kegiatan] = 1;
        } else {
            $totalKegiatan[$kegiatan]++;
        }
        
        if (!isset($totalSub[$sex][$kategori])) {
            $totalSub[$sex][$kategori] = 1;
        } else {
            $totalSub[$sex][$kategori]++;
        }
    }

    $no = 0;
    foreach ($jenisKegiatan as $key => $val) {
      $tpl->assignDynamic('row', [
        'VNO' => ++$no,
        'VKEGIATAN' => $val['data_name'],
        'JML_DALAM_KOTA_LAKI' => $jmlKegiatan['m']['Dalam Kota'][$val['data_name']] ? $jmlKegiatan['m']['Dalam Kota'][$val['data_name']] : 0 ,
        'JML_DALAM_KOTA_PEREMPUAN' => $jmlKegiatan['f']['Dalam Kota'][$val['data_name']] ? $jmlKegiatan['f']['Dalam Kota'][$val['data_name']] : 0 ,
        'JML_LUAR_KOTA_LAKI' => $jmlKegiatan['m']['Luar Kota'][$val['data_name']] ? $jmlKegiatan['m']['Luar Kota'][$val['data_name']] : 0 ,
        'JML_LUAR_KOTA_PEREMPUAN' => $jmlKegiatan['f']['Luar Kota'][$val['data_name']] ? $jmlKegiatan['f']['Luar Kota'][$val['data_name']] : 0 ,
        'TOTAL_KEGIATAN' => $totalKegiatan[$val['data_name']] ? $totalKegiatan[$val['data_name']] : 0,
      ]);

      $tpl->parseConcatDynamic('row'); 
    }

    $total = '<tr class="bg-color-bluelight" style="font-weight:bold;">
                  <td>99</td>
                  <td>Total</td>
                  <td align="center">'.$totalSub['m']['Dalam Kota'].'</td>
                  <td align="center">'.$totalSub['f']['Dalam Kota'].'</td>
                  <td align="center">'.$totalSub['m']['Luar Kota'].'</td>
                  <td align="center">'.$totalSub['f']['Luar Kota'].'</td>
                  <td align="center">'.$totalKunjungan.'</td>
              </tr>';

    $tpl->assign([
      'total' => $total,
    ]);
            
    $this->tpl =& $tpl;
  }

  function sub_rekapitulasi_kegiatan_pelayanan_kebidanan($base){
    $xls = $this->get_var('xls','','txt');
    if($xls){
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename=REKAPITULASI_KEGIATAN_PELAYANAN_KEBIDANAN.xls');
      $tpl = $base->_get_tpl("rl_63_rekapitulasi_kegiatan_pelayanan_kebidanan_xls.html");
    }else{
      $tpl = $base->_get_tpl("rl_63_rekapitulasi_kegiatan_pelayanan_kebidanan.html");
    }
    $tpl->defineDynamicBlock(['rowPersalinan','rowObstetri','rowAborsi','rowNonObstetri','rowIbuHamil']);

    $month = $this->get_var('month', '', 'int');
    $year = $this->get_var('year', date('Y'), 'int');

    $dp = new dateparse;
    
    $arrmonths = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $tpl->assign([
      'CB_MONTH' => $dp->get_combo_option_month_long_ina($month),
      'CB_YEAR' => $dp->get_combo_option_year($year, date('Y')-10, date('Y')),
      'bulan' => $arrmonths[$month - 1],
      'tahun' => $year,
      'SID' => MYSID,
    ]);

    $dataMapping = $base->dbQuery("SELECT a.*,string_agg(b.base_id::text,',') as ptlsid 
                                    FROM rl_data_mapping a
                                    left join rl_mapping_assign b on b.rdmid = a.rdmid and b.rtmid = 9
                                    WHERE a.rtmid = 9 
                                    group by a.rdmid,a.parent_id ,a.data_name ,a.data_order ,a.is_header ,a.rtmid
                                    ORDER BY a.rdmid");
    $jenisKegiatan = [];
    $indexed = [];
    $grouped = [];

    while(!$dataMapping->EOF){
        $item = array_filter($dataMapping->fields, function($key) {
            return !is_int($key);
        }, ARRAY_FILTER_USE_KEY);
        $item['ptlsid'] = isset($item['ptlsid']) ? explode(',', $item['ptlsid']) : [];
        $jenisKegiatan[] = $item;
        $indexed[$item['rdmid']] = $item;
        $indexed[$item['rdmid']]['children'] = [];
        $dataMapping->movenext();
    }
    
    foreach ($indexed as $rdmid => $item) {
        if (!empty($item['parent_id'])) {
            $indexed[$item['parent_id']]['children'][] = $item;
        } else {
            $grouped[] = &$indexed[$rdmid];
        }
    }
    
    $dataKegiatan = array_filter($grouped, function($item) {
        return $item['is_header'] === 't' || empty($item['parent_id']);
    });

    $sql_where = '';
    if ($month) $sql_where .= " AND date_part('month',a.tgl_tindakan) = '$month' ";
    $rs = $base->dbQuery("SELECT c.ptlsid,a.ptid,a.regpid,a.tgl_tindakan,e.data_name as kegiatan
                                    ,b.referrer_dr
                                    ,(case when b.rdid in (1,2) then 't' end) as rs
                                    ,(case when b.rdid = 6 then 't' end) as bidan
                                    ,(case when b.rdid = 3 then 't' end) as puskesmas
                                    ,(case when b.rdid in (4,5) or b.referrer_dr = 'Faskes BPJS' then 't' end) as faskes_lain
                                    ,(CASE WHEN b.reg_status = 'dead' and b.dead_time IS NOT NULL AND b.rdid in (1,2,6,3,4,5) THEN 't' END) AS rujuk_mati
                                    ,(case when b.rdid = 7 then 't' end) as non_medis
                                    ,(CASE WHEN b.reg_status = 'dead' and b.dead_time IS NOT NULL AND b.rdid = 7 THEN 't' END) AS non_medis_mati
                                    ,(case when b.referrer_dr = 'Keinginan Sendiri' or b.referrer_dr = 'Inisiatif Sendiri' then 't' end) as non_rujuk
                                    ,(case when b.reg_status = 'dead' and b.dead_time IS NOT NULL AND (b.referrer_dr = 'Keinginan Sendiri' OR b.referrer_dr = 'Inisiatif Sendiri') then 't' end) as non_rujuk_mati
                                    ,(case when b.reg_status = 'rujuk' then 't' end) as dirujuk
                                  from patient_tindakan a 
                                  join regpatient b  on b.regpid = a.regpid 
                                  join poly_tdk_list_sub c on c.ptiid = a.ptiid
                                  join rl_mapping_assign d on d.base_id = c.ptlsid and d.rtmid = 9
                                  join rl_data_mapping e on e.rdmid = d.rdmid
                                  where date_part('year',a.tgl_tindakan) = '$year' 
                                  $sql_where");
    $i = 0;
    while (!$rs->EOF) {
        $dataPasien[$i++] = array_filter($rs->fields, function($key) {
            return !is_int($key);
        }, ARRAY_FILTER_USE_KEY);
        $rs->movenext();
    }

    // $this->myprint_r($dataKegiatan);
    // $this->myprint_r($dataPasien);

    $data = '';
    $no = 1;
    foreach ($dataKegiatan as $key => $kegiatan) {
      if ($kegiatan['is_header'] == 't') {
          $jml_rs = $jml_bidan = $jml_puskesmas = $jml_faskes_lain = $jml_rujuk_mati = 0;
          $jml_non_medis = $jml_non_medis_mati = 0;
          $jml_non_rujuk = $jml_non_rujuk_mati = 0;
          $jml_dirujuk = 0;
          foreach ($kegiatan['children'] as $child) {
              $ptlsid = $child['ptlsid'];
              foreach ($dataPasien as $k => $v) {
                  if (in_array($v['ptlsid'], $ptlsid)) {
                      if ($v['rs'] == 't') $jml_rs++;
                      if ($v['bidan'] == 't') $jml_bidan++;
                      if ($v['puskesmas'] == 't') $jml_puskesmas++;
                      if ($v['faskes_lain'] == 't') $jml_faskes_lain++;
                      if ($v['rujuk_mati'] == 't') $jml_rujuk_mati++;
                      if ($v['non_medis'] == 't') $jml_non_medis++;
                      if ($v['non_medis_mati'] == 't') $jml_non_medis_mati++;
                      if ($v['non_rujuk'] == 't') $jml_non_rujuk++;
                      if ($v['non_rujuk_mati'] == 't') $jml_non_rujuk_mati++;
                      if ($v['dirujuk'] == 't') $jml_dirujuk++;
                  }
              }
          }
  
          $data .= "<tr class='bg-color-bluelight'>
                      <td align='center' style='font-weight:bold;'>{$no}</td>
                      <td style='font-weight:bold;'>{$kegiatan['data_name']}</td>
                      <td align='center' style='font-weight:bold;'>{$jml_rs}</td>
                      <td align='center' style='font-weight:bold;'>{$jml_bidan}</td>
                      <td align='center' style='font-weight:bold;'>{$jml_puskesmas}</td>
                      <td align='center' style='font-weight:bold;'>{$jml_faskes_lain}</td>
                      <td align='center' class='bg-color-bluelight' style='font-weight:bold;'>".(($jml_rs + $jml_bidan + $jml_puskesmas + $jml_faskes_lain) - $jml_rujuk_mati)."</td>
                      <td align='center' style='font-weight:bold;'>{$jml_rujuk_mati}</td>
                      <td align='center' class='bg-color-bluelight' style='font-weight:bold;'>".($jml_rs + $jml_bidan + $jml_puskesmas + $jml_faskes_lain)."</td>
                      <td align='center' style='font-weight:bold;'>".($jml_non_medis - $jml_non_medis_mati)."</td>
                      <td align='center' style='font-weight:bold;'>{$jml_non_medis_mati}</td>
                      <td align='center' class='bg-color-bluelight' style='font-weight:bold;'>{$jml_non_medis}</td>
                      <td align='center' style='font-weight:bold;'>".($jml_non_rujuk - $jml_non_rujuk_mati)."</td>
                      <td align='center' style='font-weight:bold;'>{$jml_non_rujuk_mati}</td>
                      <td align='center' class='bg-color-bluelight' style='font-weight:bold;'>{$jml_non_rujuk}</td>
                      <td align='center' style='font-weight:bold;'>{$jml_dirujuk}</td>
                    </tr>";
          $subno = 1;
          foreach ($kegiatan['children'] as $child) {
              $ptlsid = $child['ptlsid'];
              $jml_rs = $jml_bidan = $jml_puskesmas = $jml_faskes_lain = $jml_rujuk_mati = 0;
              $jml_non_medis = $jml_non_medis_mati = 0;
              $jml_non_rujuk = $jml_non_rujuk_mati = 0;
              $jml_dirujuk = 0;
              foreach ($dataPasien as $k => $v) {
                  if (in_array($v['ptlsid'], $ptlsid)) {
                      if ($v['rs'] == 't') $jml_rs++;
                      if ($v['bidan'] == 't') $jml_bidan++;
                      if ($v['puskesmas'] == 't') $jml_puskesmas++;
                      if ($v['faskes_lain'] == 't') $jml_faskes_lain++;
                      if ($v['rujuk_mati'] == 't') $jml_rujuk_mati++;
                      if ($v['non_medis'] == 't') $jml_non_medis++;
                      if ($v['non_medis_mati'] == 't') $jml_non_medis_mati++;
                      if ($v['non_rujuk'] == 't') $jml_non_rujuk++;
                      if ($v['non_rujuk_mati'] == 't') $jml_non_rujuk_mati++;
                      if ($v['dirujuk'] == 't') $jml_dirujuk++;
                  }
              }
  
              $data .= "<tr>
                          <td align='center'>{$no}.{$subno}</td>
                          <td>{$child['data_name']}</td>
                          <td align='center'>{$jml_rs}</td>
                          <td align='center'>{$jml_bidan}</td>
                          <td align='center'>{$jml_puskesmas}</td>
                          <td align='center'>{$jml_faskes_lain}</td>
                          <td align='center' class='bg-color-bluelight'>".(($jml_rs + $jml_bidan + $jml_puskesmas + $jml_faskes_lain) - $jml_rujuk_mati)."</td>
                          <td align='center'>{$jml_rujuk_mati}</td>
                          <td align='center' class='bg-color-bluelight'>".($jml_rs + $jml_bidan + $jml_puskesmas + $jml_faskes_lain)."</td>
                          <td align='center'>".($jml_non_medis - $jml_non_medis_mati)."</td>
                          <td align='center'>{$jml_non_medis_mati}</td>
                          <td align='center' class='bg-color-bluelight'>{$jml_non_medis}</td>
                          <td align='center'>".($jml_non_rujuk - $jml_non_rujuk_mati)."</td>
                          <td align='center'>{$jml_non_rujuk_mati}</td>
                          <td align='center' class='bg-color-bluelight'>{$jml_non_rujuk}</td>
                          <td align='center'>{$jml_dirujuk}</td>
                        </tr>";
              $subno++;
          }
      } else {
          $ptlsid = $kegiatan['ptlsid'];
          $jml_rs = $jml_bidan = $jml_puskesmas = $jml_faskes_lain = $jml_rujuk_mati = 0;
          $jml_non_medis = $jml_non_medis_mati = 0;
          $jml_non_rujuk = $jml_non_rujuk_mati = 0;
          $jml_dirujuk = 0;
          foreach ($dataPasien as $k => $v) {
              if (in_array($v['ptlsid'], $ptlsid)) {
                  if ($v['rs'] == 't') $jml_rs++;
                  if ($v['bidan'] == 't') $jml_bidan++;
                  if ($v['puskesmas'] == 't') $jml_puskesmas++;
                  if ($v['faskes_lain'] == 't') $jml_faskes_lain++;
                  if ($v['rujuk_mati'] == 't') $jml_rujuk_mati++;
                  if ($v['non_medis'] == 't') $jml_non_medis++;
                  if ($v['non_medis_mati'] == 't') $jml_non_medis_mati++;
                  if ($v['non_rujuk'] == 't') $jml_non_rujuk++;
                  if ($v['non_rujuk_mati'] == 't') $jml_non_rujuk_mati++;
                  if ($v['dirujuk'] == 't') $jml_dirujuk++;
              }
          }
  
          $bgHitam = '';
          $bgHitamRujuk = '';
          $boldTeks = '';
          if ($kegiatan['data_name'] == 'Pemberian Buku KIA pada Ibu Hamil' || $kegiatan['data_name'] == 'Ibu Nifas mendapat vitamin A') {
              $bgHitam = 'black-cell';
          }
  
          if ($kegiatan['data_name'] == 'Pemberian Buku KIA pada Ibu Hamil') {
              $bgHitamRujuk = 'black-cell';
              $boldTeks = 'font-weight: bold;';
          }

          if($kegiatan['data_name'] == 'Pelayanan Antenatal'){
              $boldTeks = 'font-weight: bold;';
          }
  
          $data .= "<tr>
                      <td style='{$boldTeks}' align='center'>{$no}</td>
                      <td style='{$boldTeks}'>{$kegiatan['data_name']}</td>
                      <td align='center'>{$jml_rs}</td>
                      <td align='center'>{$jml_bidan}</td>
                      <td align='center'>{$jml_puskesmas}</td>
                      <td align='center'>{$jml_faskes_lain}</td>
                      <td align='center' class='bg-color-bluelight'>".(($jml_rs + $jml_bidan + $jml_puskesmas + $jml_faskes_lain) - $jml_rujuk_mati)."</td>
                      <td align='center' class='{$bgHitam}'>{$jml_rujuk_mati}</td>
                      <td align='center' class='bg-color-bluelight'>".($jml_rs + $jml_bidan + $jml_puskesmas + $jml_faskes_lain)."</td>
                      <td align='center'>".($jml_non_medis - $jml_non_medis_mati)."</td>
                      <td align='center' class='{$bgHitam}'>{$jml_non_medis_mati}</td>
                      <td align='center' class='bg-color-bluelight'>{$jml_non_medis}</td>
                      <td align='center'>".($jml_non_rujuk - $jml_non_rujuk_mati)."</td>
                      <td align='center' class='{$bgHitam}'>{$jml_non_rujuk_mati}</td>
                      <td align='center' class='bg-color-bluelight'>{$jml_non_rujuk}</td>
                      <td align='center' class='{$bgHitamRujuk}'>{$jml_dirujuk}</td>
                    </tr>";
      }
      $no++;
  }

    $tpl->assign('data',$data); 
    
    
    $this->tpl =& $tpl;
  }

  function sub_rekapitulasi_kegiatan_pelayanan_neonatal_bayi_balita($base){
    $base->dbsetMode(ADODB_FETCH_ASSOC);
    // $base->db->debug=true;

    $xls = $this->get_var('xls','','txt');
    if($xls){
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename=REKAPITULASI_KEGIATAN_PELAYANAN_NEONATAL_BAYI_DAN_BALITA.xls');
      $tpl = $base->_get_tpl('rl_63_rekapitulasi_kegiatan_pelayanan_neonatal_bayi_balita_xls.html');
    }else{
      $tpl = $base->_get_tpl('rl_63_rekapitulasi_kegiatan_pelayanan_neonatal_bayi_balita.html');
    }
    
    $tpl->defineDynamicBlock(['rowPrematur','rowNonPrematur','row41Mg','rowLahirMati','rowKematianNeonatal','rowKomplikasiNeonatal', 'rowMetodeBayi','rowHipertiroid',
      'rowBayiBalita','rowGiziBuruk','rowBalitaKIA','rowSkrining','rowPengobatanBayi','rowHiv','rowSifilis','rowHepatitis','rowPengobatanBalita','rowBalitaGiziBuruk'
    ]);

    $month = $this->get_var('month', '', 'int');
    $year = $this->get_var('year', date('Y'), 'int');

    $dp = new dateparse;

    // local function
    function row_render(&$tpl, $dyblock, $data) {
      $tpl->assignDynamic($dyblock, [
        'VNO' => $data['no'],
        'VNAME' => $data['data_name'],
        'VDATA_1' => $data['rujuk_rs'],
        'VDATA_2' => $data['rujuk_bidan'],
        'VDATA_3' => $data['rujuk_puskesmas'],
        'VDATA_4' => $data['rujuk_faskes_lain'],
        'VDATA_5' => $dyblock == 'rowLahirMati' || $dyblock == 'rowKematianNeonatal' ? 0 : ( intval($data['rujuk_rs']) + intval($data['rujuk_bidan']) + intval($data['rujuk_puskesmas']) + intval($data['rujuk_faskes_lain']) ) - intval($data['rujuk_mati']), 
        'VDATA_6' => $dyblock == 'rowLahirMati' || $dyblock == 'rowKematianNeonatal' ? intval($data['rujuk_rs']) + intval($data['rujuk_bidan']) + intval($data['rujuk_puskesmas']) + intval($data['rujuk_faskes_lain']) : $data['rujuk_mati'],
        'VDATA_7' => intval($data['rujuk_rs']) + intval($data['rujuk_bidan']) + intval($data['rujuk_puskesmas']) + intval($data['rujuk_faskes_lain']),
        'VDATA_8' => $dyblock == 'rowLahirMati' || $dyblock == 'rowKematianNeonatal' ? 0 : intval($data['rujuk_nonmedis']) - intval($data['rujuk_nonmedis_mati']),
        'VDATA_9' => $dyblock == 'rowLahirMati' || $dyblock == 'rowKematianNeonatal' ? intval($data['rujuk_nonmedis']) : $data['rujuk_nonmedis_mati'],
        'VDATA_10' => $data['rujuk_nonmedis'],
        'VDATA_11' => $dyblock == 'rowLahirMati' || $dyblock == 'rowKematianNeonatal' ? 0 : intval($data['non_rujuk']) - intval($data['non_rujuk_mati']),
        'VDATA_12' => $dyblock == 'rowLahirMati' || $dyblock == 'rowKematianNeonatal' ? intval($data['non_rujuk']) : $data['non_rujuk_mati'],
        'VDATA_13' => $data['non_rujuk'],
        'VDATA_14' => $dyblock == 'rowLahirMati' || $dyblock == 'rowKematianNeonatal' ? 0 : $data['dirujuk'],
      ]);

      $tpl->parseConcatDynamic($dyblock);
    }

    $total_a_1 = 0;
    $total_a_2 = 0;
    $total_a_3 = 0;
    $total_a_4 = 0;
    $total_a_5 = 0;
    $total_a_6 = 0;
    $total_a_7 = 0;
    $total_a_8 = 0;
    $total_a_9 = 0;
    $total_a_10 = 0;
    $total_a_11 = 0;
    $total_a_12 = 0;
    $total_a_13 = 0;
    $total_a_14 = 0;

    $total_b_1 = 0;
    $total_b_2 = 0;
    $total_b_3 = 0;
    $total_b_4 = 0;
    $total_b_5 = 0;
    $total_b_6 = 0;
    $total_b_7 = 0;
    $total_b_8 = 0;
    $total_b_9 = 0;
    $total_b_10 = 0;
    $total_b_11 = 0;
    $total_b_12 = 0;
    $total_b_13 = 0;
    $total_b_14 = 0;

    $myrow = [
      // 1.1
      'rowPrematur' => [
        [
          'no' => '1.1.1',
          'name' => '1500 - < 2500 gram (BBLR)',
          'where' => " AND gestasi < 37 AND berat >= 1500 AND berat < 2500 ",
        ],
        [
          'no' => '1.1.2',
          'name' => '1000 - < 1500 gram (BBLSR)',
          'where' => " AND gestasi < 37 AND berat >= 1000 AND berat < 1500 ",
        ],
        [
          'no' => '1.1.3',
          'name' => '< 1000 gram (BBLER)',
          'where' => " AND gestasi < 37 AND berat < 1000 ",
        ],
      ],
      // 1.2
      'rowNonPrematur' => [
        [
          'no' => '1.2.1',
          'name' => '1500 - < 2500 gram (BBLR)',
          'where' => " AND gestasi BETWEEN 37 AND 41 AND berat >= 1500 AND berat < 2500 ",
        ],
        [
          'no' => '1.2.2',
          'name' => '2500 - < 4000 gram (BBLN)',
          'where' => " AND gestasi BETWEEN 37 AND 41 AND berat >= 2500 ",
        ],
        [
          'no' => '1.2.3',
          'name' => '≥ 4000 gram (BBLL)',
          'where' => " AND gestasi BETWEEN 37 AND 41 AND berat >= 4000 ",
        ],
      ],
      // 1.3
      'row41Mg' => [
        [
          'no' => '1.3.1',
          'name' => '1500 - < 2500 gram (BBLR)',
          'where' => " AND gestasi >= 41 AND berat >= 1500 AND berat < 2500 ",
        ],
        [
          'no' => '1.3.2',
          'name' => '2500 - < 4000 gram (BBLN)',
          'where' => " AND gestasi >= 41 AND berat >= 2500 AND berat < 4000 ",
        ],
        [
          'no' => '1.3.3',
          'name' => '≥ 4000 gram (BBLL)',
          'where' => " AND gestasi >= 41 AND berat >= 4000 ",
        ],
      ],
      // 2
      'rowLahirMati' => [
        [
          'no' => '2.1',
          'name' => 'Lahir Mati Antepartum',
          'where' => " AND ((b.reg_status = 'dead' AND b.dead_time IS NOT NULL) OR (a.is_dead IS TRUE AND a.dead_time IS NOT NULL)) AND a.lahir_mati = 1 ",
        ],
        [
          'no' => '2.2',
          'name' => 'Lahir Mati Intrapartum',
          'where' => " AND ((b.reg_status = 'dead' AND b.dead_time IS NOT NULL) OR (a.is_dead IS TRUE AND a.dead_time IS NOT NULL)) AND a.lahir_mati = 2 ",
        ],
      ],
      // 3
      'rowKematianNeonatal' => [
        [
          'no' => '3.1',
          'name' => 'Kematian Neonatal Dini (0 - 7 hari)',
          'where' => " AND ((b.reg_status = 'dead' AND b.dead_time IS NOT NULL) OR (a.is_dead IS TRUE AND a.dead_time IS NOT NULL)) AND NOW()::DATE - c.date_birth BETWEEN 0 AND 7 ",
        ],
        [
          'no' => '3.2',
          'name' => 'Kematian Neonatal Lanjut Perinatal (8 - 28 hari)',
          'where' => " AND ((b.reg_status = 'dead' AND b.dead_time IS NOT NULL) OR (a.is_dead IS TRUE AND a.dead_time IS NOT NULL)) AND NOW()::DATE - c.date_birth BETWEEN 8 AND 28 ",
        ],
      ],
      // 4
      'rowKomplikasiNeonatal' => [
        [
          'no' => '4.1',
          'name' => 'Asfiksia',
          'where' => " AND a.komplikasi_bayi = 1 ",
        ],
        [
          'no' => '4.2',
          'name' => 'Trauma Kelahiran',
          'where' => " AND a.komplikasi_bayi = 2 ",
        ],
        [
          'no' => '4.3',
          'name' => 'BBLR',
          'where' => " AND a.komplikasi_bayi = 3 ",
        ],
        [
          'no' => '4.4',
          'name' => 'Tetanus Neonatorum',
          'where' => " AND a.komplikasi_bayi = 4 ",
        ],
        [
          'no' => '4.5',
          'name' => 'Kelainan Bawaan',
          'where' => " AND a.komplikasi_bayi = 5 ",
        ],
        [
          'no' => '4.6',
          'name' => 'Covid-19',
          'where' => " AND a.komplikasi_bayi = 6 ",
        ],
        [
          'no' => '4.7',
          'name' => 'Infeksi / Sepsis',
          'where' => " AND a.komplikasi_bayi = 7 ",
        ],
        [
          'no' => '4.8',
          'name' => 'Komplikasi lainnya',
          'where' => " AND a.komplikasi_bayi = 8 ",
        ],
      ],
      // 5-6
      'rowMetodeBayi' => [
        [
          'no' => '5',
          'name' => 'Bayi BBLR yang dilakukan perawatan metode kanguru',
          'where' => " AND a.metode_kanguru IS TRUE ",
        ],
        [
          'no' => '6',
          'name' => 'Bayi baru lahir yang dilakukan IMD',
          'where' => " AND a.imd IS TRUE ",
        ],
      ],
    ];

    $totLH_1 = 0;
    $totLH_2 = 0;
    $totLH_3 = 0;
    $totLH_4 = 0;
    $totLH_5 = 0;
    $totLH_6 = 0;
    $totLH_7 = 0;
    $totLH_8 = 0;
    $totLH_9 = 0;
    $totLH_10 = 0;
    $totLH_11 = 0;
    $totLH_12 = 0;
    $totLH_13 = 0;
    $totLH_14 = 0;
    foreach ($myrow as $dyblock => $row) {
        $tot_1 = 0;
        $tot_2 = 0;
        $tot_3 = 0;
        $tot_4 = 0;
        $tot_5 = 0;
        $tot_6 = 0;
        $tot_7 = 0;
        $tot_8 = 0;
        $tot_9 = 0;
        $tot_10 = 0;
        $tot_11 = 0;
        $tot_12 = 0;
        $tot_13 = 0;
        $tot_14 = 0;
        foreach ($row as $rs) {
            $sql_where = '';
            if ($month) $sql_where .= " AND EXTRACT(MONTH FROM a.child_reg_date) = $month ";
            if ($year) $sql_where .= " AND EXTRACT(YEAR FROM a.child_reg_date) = $year ";
            $sql = "SELECT
                COUNT(CASE WHEN b.rdid IN (1,2) THEN 1 END) AS rujuk_rs
                    , COUNT(CASE WHEN b.rdid = 6 THEN 1 END) AS rujuk_bidan
                    , COUNT(CASE WHEN b.rdid = 3 THEN 1 END) AS rujuk_puskesmas
                    , COUNT(CASE WHEN b.rdid IN (4,5) OR b.referrer_dr = 'Faskes BPJS' THEN 1 END) AS rujuk_faskes_lain
                    , COUNT(CASE WHEN b.reg_status = 'dead' AND b.dead_time IS NOT NULL AND b.rdid IN (1,2,6,3,4,5) THEN 1 END) AS rujuk_mati
        
                    , COUNT(CASE WHEN b.rdid = 7 THEN 1 END) AS rujuk_nonmedis
                    , COUNT(CASE WHEN b.reg_status = 'dead' AND b.dead_time IS NOT NULL AND b.rdid = 7 THEN 1 END) AS rujuk_nonmedis_mati
        
                    , COUNT(CASE WHEN b.referrer_dr IN (NULL, 'Inisiatif Sendiri', 'Keinginan Sendiri') THEN 1 END) AS non_rujuk
                    , COUNT(CASE WHEN b.reg_status = 'dead' AND b.dead_time IS NOT NULL AND b.referrer_dr IN (NULL, 'Inisiatif Sendiri', 'Keinginan Sendiri') THEN 1 END) AS non_rujuk_mati
        
                    , COUNT(CASE WHEN b.reg_status = 'rujuk' AND b.is_discharged IS TRUE THEN 1 END) AS dirujuk
                    FROM mom_child a
                    JOIN regpatient b ON (a.regpid = b.regpid)
                    JOIN person c ON (a.childpid = c.pid)
                    WHERE 1 = 1 
                    {$rs['where']}
                    $sql_where";
        
            $datas = $base->db->getAll($sql);
            $datas[0]['no'] = $rs['no'];
            $datas[0]['data_name'] = $rs['name'];
            row_render($tpl, $dyblock, $datas[0]);
            
            $tot_1 += $datas[0]['rujuk_rs'];
            $tot_2 += $datas[0]['rujuk_bidan'];
            $tot_3 += $datas[0]['rujuk_puskesmas'];
            $tot_4 += $datas[0]['rujuk_faskes_lain'];
            $tot_5 += $dyblock == 'rowLahirMati' || $dyblock == 'rowKematianNeonatal' ? 0 : ( intval($datas[0]['rujuk_rs']) + intval($datas[0]['rujuk_bidan']) + intval($datas[0]['rujuk_puskesmas']) + intval($datas[0]['rujuk_faskes_lain']) ) - intval($datas[0]['rujuk_mati']); 
            $tot_6 += $dyblock == 'rowLahirMati' || $dyblock == 'rowKematianNeonatal' ? intval($datas[0]['rujuk_rs']) + intval($datas[0]['rujuk_bidan']) + intval($datas[0]['rujuk_puskesmas']) + intval($datas[0]['rujuk_faskes_lain']) : $datas[0]['rujuk_mati'];
            $tot_7 += intval($datas[0]['rujuk_rs']) + intval($datas[0]['rujuk_bidan']) + intval($datas[0]['rujuk_puskesmas']) + intval($datas[0]['rujuk_faskes_lain']);
            $tot_8 += $dyblock == 'rowLahirMati' || $dyblock == 'rowKematianNeonatal' ? 0 : intval($datas[0]['rujuk_nonmedis']) - intval($datas[0]['rujuk_nonmedis_mati']);
            $tot_9 += $dyblock == 'rowLahirMati' || $dyblock == 'rowKematianNeonatal' ? intval($datas[0]['rujuk_nonmedis']) : $datas[0]['rujuk_nonmedis_mati'];
            $tot_10 += $datas[0]['rujuk_nonmedis'];
            $tot_11 += $dyblock == 'rowLahirMati' || $dyblock == 'rowKematianNeonatal' ? 0 : intval($datas[0]['non_rujuk']) - intval($datas[0]['non_rujuk_mati']);
            $tot_12 += $dyblock == 'rowLahirMati' || $dyblock == 'rowKematianNeonatal' ? intval($datas[0]['non_rujuk']) : $datas[0]['non_rujuk_mati'];
            $tot_13 += $datas[0]['non_rujuk'];
            $tot_14 += $dyblock == 'rowLahirMati' || $dyblock == 'rowKematianNeonatal' ? 0 : $datas[0]['dirujuk'];
        }
        
        if ($dyblock == 'rowPrematur' || $dyblock == 'rowNonPrematur' || $dyblock == 'row41Mg') {
            $totLH_1 += $tot_1;
            $totLH_2 += $tot_2;
            $totLH_3 += $tot_3;
            $totLH_4 += $tot_4;
            $totLH_5 += $tot_5;
            $totLH_6 += $tot_6;
            $totLH_7 += $tot_7;
            $totLH_8 += $tot_8;
            $totLH_9 += $tot_9;
            $totLH_10 += $tot_10;
            $totLH_11 += $tot_11;
            $totLH_12 += $tot_12;
            $totLH_13 += $tot_13;
            $totLH_14 += $tot_14;
        }

        $tpl->assign([
            "{$dyblock}_1" => $tot_1,
            "{$dyblock}_2" => $tot_2,
            "{$dyblock}_3" => $tot_3,
            "{$dyblock}_4" => $tot_4,
            "{$dyblock}_5" => $tot_5,
            "{$dyblock}_6" => $tot_6,
            "{$dyblock}_7" => $tot_7,
            "{$dyblock}_8" => $tot_8,
            "{$dyblock}_9" => $tot_9,
            "{$dyblock}_10" => $tot_10,
            "{$dyblock}_11" => $tot_11,
            "{$dyblock}_12" => $tot_12,
            "{$dyblock}_13" => $tot_13,
            "{$dyblock}_14" => $tot_14,
        ]);

        $total_a_1 += $tot_1;
        $total_a_2 += $tot_2;
        $total_a_3 += $tot_3;
        $total_a_4 += $tot_4;
        $total_a_5 += $tot_5;
        $total_a_6 += $tot_6;
        $total_a_7 += $tot_7;
        $total_a_8 += $tot_8;
        $total_a_9 += $tot_9;
        $total_a_10 += $tot_10;
        $total_a_11 += $tot_11;
        $total_a_12 += $tot_12;
        $total_a_13 += $tot_13;
        $total_a_14 += $tot_14;
    }

    $tpl->assign([
        "totLahirHidup_1" => $totLH_1,
        "totLahirHidup_2" => $totLH_2,
        "totLahirHidup_3" => $totLH_3,
        "totLahirHidup_4" => $totLH_4,
        "totLahirHidup_5" => $totLH_5,
        "totLahirHidup_6" => $totLH_6,
        "totLahirHidup_7" => $totLH_7,
        "totLahirHidup_8" => $totLH_8,
        "totLahirHidup_9" => $totLH_9,
        "totLahirHidup_10" => $totLH_10,
        "totLahirHidup_11" => $totLH_11,
        "totLahirHidup_12" => $totLH_12,
        "totLahirHidup_13" => $totLH_13,
        "totLahirHidup_14" => $totLH_14,
    ]);

    $myrow2 = [
      // 8
      'rowBayiBalita' => [
        [
          'no' => '8.1',
          'name' => 'Bayi Baru Lahir (0 - 28 hari)',
          'where' => " AND NOW()::DATE - b.date_birth BETWEEN 0 AND 28 ",
        ],
        [
          'no' => '8.2',
          'name' => 'Bayi (29 hari - 11 bulan)',
          'where' => " AND NOW()::DATE - b.date_birth BETWEEN 29 AND 11*30 ",
        ],
        [
          'no' => '8.3',
          'name' => 'Anak Balita (12 - 59 bulan)',
          'where' => " AND NOW()::DATE - b.date_birth BETWEEN 12*30 AND 59*30 ",
        ],
      ],
    ];
    
    foreach ($myrow2 as $dyblock => $row) {
        $tot_1 = 0;
        $tot_2 = 0;
        $tot_3 = 0;
        $tot_4 = 0;
        $tot_5 = 0;
        $tot_6 = 0;
        $tot_7 = 0;
        $tot_8 = 0;
        $tot_9 = 0;
        $tot_10 = 0;
        $tot_11 = 0;
        $tot_12 = 0;
        $tot_13 = 0;
        $tot_14 = 0;
        foreach ($row as $rs) {
            $sql_where = '';
            if ($month) $sql_where .= " AND EXTRACT(MONTH FROM a.reg_date) = $month ";
            if ($year) $sql_where .= " AND EXTRACT(YEAR FROM a.reg_date) = $year ";
            $sql = "SELECT 
                    COUNT(CASE WHEN a.rdid IN (1,2) THEN 1 END) AS rujuk_rs
                    , COUNT(CASE WHEN a.rdid = 6 THEN 1 END) AS rujuk_bidan
                    , COUNT(CASE WHEN a.rdid = 3 THEN 1 END) AS rujuk_puskesmas
                    , COUNT(CASE WHEN a.rdid IN (4,5) OR a.referrer_dr = 'Faskes BPJS' THEN 1 END) AS rujuk_faskes_lain
                    , COUNT(CASE WHEN a.reg_status = 'dead' AND a.dead_time IS NOT NULL AND a.rdid IN (1,2,6,3,4,5) THEN 1 END) AS rujuk_mati

                    , COUNT(CASE WHEN a.rdid = 7 THEN 1 END) AS rujuk_nonmedis
                    , COUNT(CASE WHEN a.reg_status = 'dead' AND a.dead_time IS NOT NULL AND a.rdid = 7 THEN 1 END) AS rujuk_nonmedis_mati

                    , COUNT(CASE WHEN a.referrer_dr IN (NULL, 'Inisiatif Sendiri', 'Keinginan Sendiri') THEN 1 END) AS non_rujuk
                    , COUNT(CASE WHEN a.reg_status = 'dead' AND a.dead_time IS NOT NULL AND a.referrer_dr IN (NULL, 'Inisiatif Sendiri', 'Keinginan Sendiri') THEN 1 END) AS non_rujuk_mati

                    , COUNT(CASE WHEN a.reg_status = 'rujuk' AND a.is_discharged IS TRUE THEN 1 END) AS dirujuk
                    FROM regpatient a
                    JOIN person b ON (a.pid = b.pid)
                    WHERE 1 = 1
                    {$rs['where']}
                    $sql_where";

            $datas = $base->db->getAll($sql);
            $datas[0]['no'] = $rs['no'];
            $datas[0]['data_name'] = $rs['name'];
            row_render($tpl, $dyblock, $datas[0]);

            $tot_1 += $datas[0]['rujuk_rs'];
            $tot_2 += $datas[0]['rujuk_bidan'];
            $tot_3 += $datas[0]['rujuk_puskesmas'];
            $tot_4 += $datas[0]['rujuk_faskes_lain'];
            $tot_5 += ( intval($datas[0]['rujuk_rs']) + intval($datas[0]['rujuk_bidan']) + intval($datas[0]['rujuk_puskesmas']) + intval($datas[0]['rujuk_faskes_lain']) ) - intval($datas[0]['rujuk_mati']); 
            $tot_6 += $datas[0]['rujuk_mati'];
            $tot_7 += intval($datas[0]['rujuk_rs']) + intval($datas[0]['rujuk_bidan']) + intval($datas[0]['rujuk_puskesmas']) + intval($datas[0]['rujuk_faskes_lain']);
            $tot_8 += intval($datas[0]['rujuk_nonmedis']) - intval($datas[0]['rujuk_nonmedis_mati']);
            $tot_9 += $datas[0]['rujuk_nonmedis_mati'];
            $tot_10 += $datas[0]['rujuk_nonmedis'];
            $tot_11 += intval($datas[0]['non_rujuk']) - intval($datas[0]['non_rujuk_mati']);
            $tot_12 += $datas[0]['non_rujuk_mati'];
            $tot_13 += $datas[0]['non_rujuk'];
            $tot_14 += $datas[0]['dirujuk'];
        }

        $tpl->assign([
            "{$dyblock}_1" => $tot_1,
            "{$dyblock}_2" => $tot_2,
            "{$dyblock}_3" => $tot_3,
            "{$dyblock}_4" => $tot_4,
            "{$dyblock}_5" => $tot_5,
            "{$dyblock}_6" => $tot_6,
            "{$dyblock}_7" => $tot_7,
            "{$dyblock}_8" => $tot_8,
            "{$dyblock}_9" => $tot_9,
            "{$dyblock}_10" => $tot_10,
            "{$dyblock}_11" => $tot_11,
            "{$dyblock}_12" => $tot_12,
            "{$dyblock}_13" => $tot_13,
            "{$dyblock}_14" => $tot_14,
        ]);

        $total_b_1 += $tot_1;
        $total_b_2 += $tot_2;
        $total_b_3 += $tot_3;
        $total_b_4 += $tot_4;
        $total_b_5 += $tot_5;
        $total_b_6 += $tot_6;
        $total_b_7 += $tot_7;
        $total_b_8 += $tot_8;
        $total_b_9 += $tot_9;
        $total_b_10 += $tot_10;
        $total_b_11 += $tot_11;
        $total_b_12 += $tot_12;
        $total_b_13 += $tot_13;
        $total_b_14 += $tot_14;
    }

    $myrow3 = [
      // 9
      'rowGiziBuruk' => [
        [
          'no' => '9.1',
          'name' => 'Balita Gizi Buruk usia 0-5 bulan',
          'where' => " AND NOW()::DATE - b.date_birth BETWEEN 0 AND 5*30 ",
        ],
        [
          'no' => '9.2',
          'name' => 'Balita Gizi Buruk usia 6-59 bulan',
          'where' => " AND NOW()::DATE - b.date_birth BETWEEN 6*30 AND 59*30 ",
        ],
      ],
      // 17
      'rowBalitaGiziBuruk' => [
        [
          'no' => '17.1',
          'name' => 'Balita Gizi Buruk usia 0-5 bulan yang mendapat rawat inap',
          'where' => " AND NOW()::DATE - b.date_birth BETWEEN 0 AND 5*30 AND a.current_dept_nr = 5 ",
        ],
        [
          'no' => '17.2',
          'name' => 'Balita Gizi Buruk usia 6-59 bulan yang mendapat rawat inap',
          'where' => " AND NOW()::DATE - b.date_birth BETWEEN 6*30 AND 59*30 AND a.current_dept_nr = 5 ",
        ],
        [
          'no' => '17.3',
          'name' => 'Balita Gizi Buruk usia 6-59 bulan yang mendapat rawat jalan',
          'where' => " AND NOW()::DATE - b.date_birth BETWEEN 6*30 AND 59*30 AND a.current_dept_nr != 5 ",
        ],
      ],
    ];
    
    foreach ($myrow3 as $dyblock => $row) {
        $tot_1 = 0;
        $tot_2 = 0;
        $tot_3 = 0;
        $tot_4 = 0;
        $tot_5 = 0;
        $tot_6 = 0;
        $tot_7 = 0;
        $tot_8 = 0;
        $tot_9 = 0;
        $tot_10 = 0;
        $tot_11 = 0;
        $tot_12 = 0;
        $tot_13 = 0;
        $tot_14 = 0;
        foreach ($row as $rs) {
            $sql_where = '';
            if ($month) $sql_where .= " AND EXTRACT(MONTH FROM a.reg_date) = $month ";
            if ($year) $sql_where .= " AND EXTRACT(YEAR FROM a.reg_date) = $year ";

            $sql = "SELECT 
                    COUNT(CASE WHEN a.rdid IN (1,2) THEN 1 END) AS rujuk_rs
                    , COUNT(CASE WHEN a.rdid = 6 THEN 1 END) AS rujuk_bidan
                    , COUNT(CASE WHEN a.rdid = 3 THEN 1 END) AS rujuk_puskesmas
                    , COUNT(CASE WHEN a.rdid IN (4,5) OR a.referrer_dr = 'Faskes BPJS' THEN 1 END) AS rujuk_faskes_lain
                    , COUNT(CASE WHEN a.reg_status = 'dead' AND a.dead_time IS NOT NULL AND a.rdid IN (1,2,6,3,4,5) THEN 1 END) AS rujuk_mati

                    , COUNT(CASE WHEN a.rdid = 7 THEN 1 END) AS rujuk_nonmedis
                    , COUNT(CASE WHEN a.reg_status = 'dead' AND a.dead_time IS NOT NULL AND a.rdid = 7 THEN 1 END) AS rujuk_nonmedis_mati

                    , COUNT(CASE WHEN a.referrer_dr IN (NULL, 'Inisiatif Sendiri', 'Keinginan Sendiri') THEN 1 END) AS non_rujuk
                    , COUNT(CASE WHEN a.reg_status = 'dead' AND a.dead_time IS NOT NULL AND a.referrer_dr IN (NULL, 'Inisiatif Sendiri', 'Keinginan Sendiri') THEN 1 END) AS non_rujuk_mati

                    , COUNT(CASE WHEN a.reg_status = 'rujuk' AND a.is_discharged IS TRUE THEN 1 END) AS dirujuk
                    FROM regpatient a
                    JOIN person b ON (a.pid = b.pid)
                    JOIN patient_icd c ON (a.regpid = c.regpid)
                    JOIN icd10 d ON (d.icdid = c.icdid)
                    WHERE d.kode ~ '^[E][4][0-6].*$'
                    {$rs['where']}
                    $sql_where";

            $datas = $base->db->getAll($sql);
            $datas[0]['no'] = $rs['no'];
            $datas[0]['data_name'] = $rs['name'];
            row_render($tpl, $dyblock, $datas[0]);

            $tot_1 += $datas[0]['rujuk_rs'];
            $tot_2 += $datas[0]['rujuk_bidan'];
            $tot_3 += $datas[0]['rujuk_puskesmas'];
            $tot_4 += $datas[0]['rujuk_faskes_lain'];
            $tot_5 += ( intval($datas[0]['rujuk_rs']) + intval($datas[0]['rujuk_bidan']) + intval($datas[0]['rujuk_puskesmas']) + intval($datas[0]['rujuk_faskes_lain']) ) - intval($datas[0]['rujuk_mati']); 
            $tot_6 += $datas[0]['rujuk_mati'];
            $tot_7 += intval($datas[0]['rujuk_rs']) + intval($datas[0]['rujuk_bidan']) + intval($datas[0]['rujuk_puskesmas']) + intval($datas[0]['rujuk_faskes_lain']);
            $tot_8 += intval($datas[0]['rujuk_nonmedis']) - intval($datas[0]['rujuk_nonmedis_mati']);
            $tot_9 += $datas[0]['rujuk_nonmedis_mati'];
            $tot_10 += $datas[0]['rujuk_nonmedis'];
            $tot_11 += intval($datas[0]['non_rujuk']) - intval($datas[0]['non_rujuk_mati']);
            $tot_12 += $datas[0]['non_rujuk_mati'];
            $tot_13 += $datas[0]['non_rujuk'];
            $tot_14 += $datas[0]['dirujuk'];
        }

        $tpl->assign([
            "{$dyblock}_1" => $tot_1,
            "{$dyblock}_2" => $tot_2,
            "{$dyblock}_3" => $tot_3,
            "{$dyblock}_4" => $tot_4,
            "{$dyblock}_5" => $tot_5,
            "{$dyblock}_6" => $tot_6,
            "{$dyblock}_7" => $tot_7,
            "{$dyblock}_8" => $tot_8,
            "{$dyblock}_9" => $tot_9,
            "{$dyblock}_10" => $tot_10,
            "{$dyblock}_11" => $tot_11,
            "{$dyblock}_12" => $tot_12,
            "{$dyblock}_13" => $tot_13,
            "{$dyblock}_14" => $tot_14,
        ]);

        $total_b_1 += $tot_1;
        $total_b_2 += $tot_2;
        $total_b_3 += $tot_3;
        $total_b_4 += $tot_4;
        $total_b_5 += $tot_5;
        $total_b_6 += $tot_6;
        $total_b_7 += $tot_7;
        $total_b_8 += $tot_8;
        $total_b_9 += $tot_9;
        $total_b_10 += $tot_10;
        $total_b_11 += $tot_11;
        $total_b_12 += $tot_12;
        $total_b_13 += $tot_13;
        $total_b_14 += $tot_14;
    }

    $myrow4 = [
      // 10
      'rowBalitaKIA' => [
        'prefix' => null,
        'sub_where' => " AND NOW()::DATE - ee.date_birth BETWEEN 0 AND 59*30 ",
        'where' => " AND a.rdmid = 430 ",
      ],
      // 11.
      'rowSkrining' => [
        'prefix' => '11.',
        'sub_where' => " AND NOW()::DATE - ee.date_birth BETWEEN 0 AND 59*30 ",
        'where' => " AND a.parent_id = 431 ",
      ],
      // 12.
      'rowPengobatanBayi' => [
        'prefix' => '12.',
        'sub_where' => " AND NOW()::DATE - ee.date_birth BETWEEN 0 AND 59*30 ",
        'where' => " AND a.parent_id = 439 ",
      ],
      // 13.
      'rowHiv' => [
        'prefix' => '13.',
        'sub_where' => " AND NOW()::DATE - ee.date_birth BETWEEN 29 AND 11*30 ",
        'where' => " AND a.parent_id = 448 ",
      ],
      // 14.
      'rowSifilis' => [
        'prefix' => '14.',
        'sub_where' => " AND NOW()::DATE - ee.date_birth BETWEEN 29 AND 11*30 ",
        'where' => " AND a.parent_id = 452 ",
      ],
      // 15.
      'rowHepatitis' => [
        'prefix' => '15.',
        'sub_where' => " AND NOW()::DATE - ee.date_birth BETWEEN 29 AND 11*30 ",
        'where' => " AND a.parent_id = 455 ",
      ],
      // 16.
      'rowPengobatanBalita' => [
        'prefix' => '16.',
        'sub_where' => " AND NOW()::DATE - ee.date_birth BETWEEN 0 AND 59*30 ",
        'where' => " AND a.parent_id = 459 ",
      ],
    ];
    
    foreach ($myrow4 as $dyblock => $row) {
        $sql_where = '';
        if ($month) $sql_where .= " AND EXTRACT(MONTH FROM aa.tgl_tindakan) = $month ";
        if ($year) $sql_where .= " AND EXTRACT(YEAR FROM aa.tgl_tindakan) = $year ";

        $sql = "SELECT a.rdmid, a.data_name, a.parent_id, a.is_header, a.data_order
                , COUNT(CASE WHEN c.rdid IN (1,2) THEN 1 END) AS rujuk_rs
                , COUNT(CASE WHEN c.rdid = 6 THEN 1 END) AS rujuk_bidan
                , COUNT(CASE WHEN c.rdid = 3 THEN 1 END) AS rujuk_puskesmas
                , COUNT(CASE WHEN c.rdid IN (4,5) OR c.referrer_dr = 'Faskes BPJS' THEN 1 END) AS rujuk_faskes_lain
                , COUNT(CASE WHEN c.reg_status = 'dead' AND c.dead_time IS NOT NULL AND c.rdid IN (1,2,6,3,4,5) THEN 1 END) AS rujuk_mati

                , COUNT(CASE WHEN c.rdid = 7 THEN 1 END) AS rujuk_nonmedis
                , COUNT(CASE WHEN c.reg_status = 'dead' AND c.dead_time IS NOT NULL AND c.rdid = 7 THEN 1 END) AS rujuk_nonmedis_mati

                , COUNT(CASE WHEN c.referrer_dr IN (NULL, 'Inisiatif Sendiri', 'Keinginan Sendiri') THEN 1 END) AS non_rujuk
                , COUNT(CASE WHEN c.reg_status = 'dead' AND c.dead_time IS NOT NULL AND c.referrer_dr IN (NULL, 'Inisiatif Sendiri', 'Keinginan Sendiri') THEN 1 END) AS non_rujuk_mati

                , COUNT(CASE WHEN c.reg_status = 'rujuk' AND c.is_discharged IS TRUE THEN 1 END) AS dirujuk
                FROM rl_data_mapping a
                LEFT JOIN rl_mapping_assign b ON (a.rdmid = b.rdmid)
                LEFT JOIN (
                    SELECT cc.ptlsid, dd.tdkname, bb.*
                    FROM patient_tindakan aa
                    JOIN regpatient bb ON (bb.regpid = aa.regpid)
                    JOIN poly_tdk_list_sub cc ON (cc.ptiid = aa.ptiid)
                    JOIN poly_tdk_list dd ON (cc.ptiid = dd.ptiid)
                    JOIN person ee ON (ee.pid = bb.pid)
                    WHERE 1 = 1
                    {$row['sub_where']}
                    $sql_where
                ) AS c ON (b.base_id = c.ptlsid)
                WHERE a.rtmid = 14
                {$row['where']}
                GROUP BY a.rdmid
                ORDER BY a.data_order";
  
        $datas = $base->db->execute($sql);

        $tot_1 = 0;
        $tot_2 = 0;
        $tot_3 = 0;
        $tot_4 = 0;
        $tot_5 = 0;
        $tot_6 = 0;
        $tot_7 = 0;
        $tot_8 = 0;
        $tot_9 = 0;
        $tot_10 = 0;
        $tot_11 = 0;
        $tot_12 = 0;
        $tot_13 = 0;
        $tot_14 = 0;
        while($data = $datas->fetchRow()){
            $data['no'] = $row['prefix'] . $data['data_order'];
            row_render($tpl, $dyblock, $data);

            $tot_1 += $data['rujuk_rs'];
            $tot_2 += $data['rujuk_bidan'];
            $tot_3 += $data['rujuk_puskesmas'];
            $tot_4 += $data['rujuk_faskes_lain'];
            $tot_5 += ( intval($data['rujuk_rs']) + intval($data['rujuk_bidan']) + intval($data['rujuk_puskesmas']) + intval($data['rujuk_faskes_lain']) ) - intval($data['rujuk_mati']); 
            $tot_6 += $data['rujuk_mati'];
            $tot_7 += intval($data['rujuk_rs']) + intval($data['rujuk_bidan']) + intval($data['rujuk_puskesmas']) + intval($data['rujuk_faskes_lain']);
            $tot_8 += intval($data['rujuk_nonmedis']) - intval($data['rujuk_nonmedis_mati']);
            $tot_9 += $data['rujuk_nonmedis_mati'];
            $tot_10 += $data['rujuk_nonmedis'];
            $tot_11 += intval($data['non_rujuk']) - intval($data['non_rujuk_mati']);
            $tot_12 += $data['non_rujuk_mati'];
            $tot_13 += $data['non_rujuk'];
            $tot_14 += $data['dirujuk'];
        }

        $tpl->assign([
            "{$dyblock}_1" => $tot_1,
            "{$dyblock}_2" => $tot_2,
            "{$dyblock}_3" => $tot_3,
            "{$dyblock}_4" => $tot_4,
            "{$dyblock}_5" => $tot_5,
            "{$dyblock}_6" => $tot_6,
            "{$dyblock}_7" => $tot_7,
            "{$dyblock}_8" => $tot_8,
            "{$dyblock}_9" => $tot_9,
            "{$dyblock}_10" => $tot_10,
            "{$dyblock}_11" => $tot_11,
            "{$dyblock}_12" => $tot_12,
            "{$dyblock}_13" => $tot_13,
            "{$dyblock}_14" => $tot_14,
        ]);

        $total_b_1 += $tot_1;
        $total_b_2 += $tot_2;
        $total_b_3 += $tot_3;
        $total_b_4 += $tot_4;
        $total_b_5 += $tot_5;
        $total_b_6 += $tot_6;
        $total_b_7 += $tot_7;
        $total_b_8 += $tot_8;
        $total_b_9 += $tot_9;
        $total_b_10 += $tot_10;
        $total_b_11 += $tot_11;
        $total_b_12 += $tot_12;
        $total_b_13 += $tot_13;
        $total_b_14 += $tot_14;
    }

    // nomor 7
    $sql_where = '';
    if ($month) $sql_where .= " AND EXTRACT(MONTH FROM aa.tgl_tindakan) = $month ";
    if ($year) $sql_where .= " AND EXTRACT(YEAR FROM aa.tgl_tindakan) = $year ";
    $sql = "SELECT a.rdmid, a.data_name, a.parent_id, a.is_header, a.data_order
            , COUNT(CASE WHEN c.rdid IN (1,2) THEN 1 END) AS rujuk_rs
            , COUNT(CASE WHEN c.rdid = 6 THEN 1 END) AS rujuk_bidan
            , COUNT(CASE WHEN c.rdid = 3 THEN 1 END) AS rujuk_puskesmas
            , COUNT(CASE WHEN c.rdid IN (4,5) OR c.referrer_dr = 'Faskes BPJS' THEN 1 END) AS rujuk_faskes_lain
            , COUNT(CASE WHEN c.reg_status = 'dead' AND c.dead_time IS NOT NULL AND c.rdid IN (1,2,6,3,4,5) THEN 1 END) AS rujuk_mati

            , COUNT(CASE WHEN c.rdid = 7 THEN 1 END) AS rujuk_nonmedis
            , COUNT(CASE WHEN c.reg_status = 'dead' AND c.dead_time IS NOT NULL AND c.rdid = 7 THEN 1 END) AS rujuk_nonmedis_mati

            , COUNT(CASE WHEN c.referrer_dr IN (NULL, 'Inisiatif Sendiri', 'Keinginan Sendiri') THEN 1 END) AS non_rujuk
            , COUNT(CASE WHEN c.reg_status = 'dead' AND c.dead_time IS NOT NULL AND c.referrer_dr IN (NULL, 'Inisiatif Sendiri', 'Keinginan Sendiri') THEN 1 END) AS non_rujuk_mati

            , COUNT(CASE WHEN c.reg_status = 'rujuk' AND c.is_discharged IS TRUE THEN 1 END) AS dirujuk
            FROM rl_data_mapping a
            LEFT JOIN rl_mapping_assign b ON (a.rdmid = b.rdmid)
            LEFT JOIN (
              SELECT cc.ptlsid, dd.tdkname, bb.*
              FROM patient_tindakan aa
              JOIN regpatient bb ON (bb.regpid = aa.regpid)
              JOIN poly_tdk_list_sub cc ON (cc.ptiid = aa.ptiid)
              JOIN poly_tdk_list dd ON (cc.ptiid = dd.ptiid)
              JOIN person ee ON (ee.pid = bb.pid)
              JOIN mom_child ff ON (ff.regpid = bb.regpid)
              WHERE 1=1
              $sql_where
            ) AS c ON (b.base_id = c.ptlsid)
            WHERE a.rtmid = 14 AND a.rdmid = 429
            GROUP BY a.rdmid
            ORDER BY a.data_order";

    $rs = $base->dbQuery($sql);

    while($row = $rs->fetchRow()){
        $row['no'] = $row['data_order'];

        row_render($tpl, 'rowHipertiroid', $row);

        $total_a_1 += $row['rujuk_rs'];
        $total_a_2 += $row['rujuk_bidan'];
        $total_a_3 += $row['rujuk_puskesmas'];
        $total_a_4 += $row['rujuk_faskes_lain'];
        $total_a_5 += ( intval($row['rujuk_rs']) + intval($row['rujuk_bidan']) + intval($row['rujuk_puskesmas']) + intval($row['rujuk_faskes_lain']) ) - intval($row['rujuk_mati']); 
        $total_a_6 += $row['rujuk_mati'];
        $total_a_7 += intval($row['rujuk_rs']) + intval($row['rujuk_bidan']) + intval($row['rujuk_puskesmas']) + intval($row['rujuk_faskes_lain']);
        $total_a_8 += intval($row['rujuk_nonmedis']) - intval($row['rujuk_nonmedis_mati']);
        $total_a_9 += $row['rujuk_nonmedis_mati'];
        $total_a_10 += $row['rujuk_nonmedis'];
        $total_a_11 += intval($row['non_rujuk']) - intval($row['non_rujuk_mati']);
        $total_a_12 += $row['non_rujuk_mati'];
        $total_a_13 += $row['non_rujuk'];
        $total_a_14 += $row['dirujuk'];
    }

    $tpl->assign([
        'MONTH' => $dp->monthnamelong[$month],
        'YEAR' => $year,
        'CB_MONTH' => $dp->get_combo_option_month_long_ina($month),
        'CB_YEAR' => $dp->get_combo_option_year($year, date('Y')-10, date('Y')),
        'SID' => MYSID,

        "totNeonatal_1" => $total_a_1,
        "totNeonatal_2" => $total_a_2,
        "totNeonatal_3" => $total_a_3,
        "totNeonatal_4" => $total_a_4,
        "totNeonatal_5" => $total_a_5,
        "totNeonatal_6" => $total_a_6,
        "totNeonatal_7" => $total_a_7,
        "totNeonatal_8" => $total_a_8,
        "totNeonatal_9" => $total_a_9,
        "totNeonatal_10" => $total_a_10,
        "totNeonatal_11" => $total_a_11,
        "totNeonatal_12" => $total_a_12,
        "totNeonatal_13" => $total_a_13,
        "totNeonatal_14" => $total_a_14,

        "totBayiBalita_1" => $total_b_1,
        "totBayiBalita_2" => $total_b_2,
        "totBayiBalita_3" => $total_b_3,
        "totBayiBalita_4" => $total_b_4,
        "totBayiBalita_5" => $total_b_5,
        "totBayiBalita_6" => $total_b_6,
        "totBayiBalita_7" => $total_b_7,
        "totBayiBalita_8" => $total_b_8,
        "totBayiBalita_9" => $total_b_9,
        "totBayiBalita_10" => $total_b_10,
        "totBayiBalita_11" => $total_b_11,
        "totBayiBalita_12" => $total_b_12,
        "totBayiBalita_13" => $total_b_13,
        "totBayiBalita_14" => $total_b_14,
    ]);

    $this->tpl =& $tpl;
  }

  function sub_rekapitulasi_kegiatan_pelayanan_laboratorium($base){ 
    $base->dbsetMode(ADODB_FETCH_ASSOC);

    $xls = $this->get_var('xls','','txt');
    if($xls){
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename=REKAPITULASI_KEGIATAN_PELAYANAN_LABORATORIUM.xls');
      $tpl = $base->_get_tpl('rl_63_rekapitulasi_kegiatan_pelayanan_laboratorium_xls.html');
    }else{
      $tpl = $base->_get_tpl('rl_63_rekapitulasi_kegiatan_pelayanan_laboratorium.html');
    }
    
		$month = $this->get_var('month', '', 'int');
    $year = $this->get_var('year', date('Y'), 'int');

    $dp = new dateparse;

    $sql_where = '';
    if ($month) $sql_where .= " AND EXTRACT(MONTH FROM bb.order_date) = $month ";
    if ($year) $sql_where .= " AND EXTRACT(YEAR FROM bb.order_date) = $year ";
    $sql = "SELECT a.rdmid, a.data_name, a.parent_id, a.is_header, a.data_order
            , SUM(CASE WHEN c.sex = 'm' THEN c.count_l END) AS sum_l
            , SUM(CASE WHEN c.sex = 'f' THEN c.count_p END) AS sum_p
            , COUNT(CASE WHEN c.sex = 'm' THEN 1 END) AS pasien_l
            , COUNT(CASE WHEN c.sex = 'f' THEN 1 END) AS pasien_p
            FROM rl_data_mapping a
            LEFT JOIN rl_mapping_assign b ON (a.rdmid = b.rdmid)
            LEFT JOIN (
              SELECT aa.lpid, cc.lpname, ee.sex, dd.regpid
              , count(CASE WHEN ee.sex = 'm' THEN 1 END) AS count_l
              , count(CASE WHEN ee.sex = 'f' THEN 1 END) AS count_p
              FROM laboratory_order_chem_detail aa
              JOIN laboratory_order_chem bb ON (aa.locid = bb.locid)
              JOIN laboratory_param cc ON (cc.lpid = aa.lpid)
              JOIN regpatient dd ON (dd.regpid = bb.regpid)
              JOIN person ee ON (ee.pid = dd.pid)
              WHERE aa.lpid_parent IS NULL AND bb.is_valid IS TRUE
              {$sql_where}
              GROUP BY aa.lpid, cc.lpname, ee.sex, dd.regpid
            ) AS c ON (b.base_id = c.lpid)
            WHERE a.rtmid = 1
            GROUP BY a.rdmid
            ORDER BY a.parent_id ASC NULLS FIRST, a.data_order";

    $datas = $base->db->getAll($sql);

    $studi_id = [];
    $data_child = [];
    $data_header = [];
    $data_studi = [];
    foreach ($datas as $data) {
      if ( is_null($data['parent_id']) ) {
        $studi_id[] = $data['rdmid'];
        $data_studi[] = $data;
      } else if (in_array($data['parent_id'], $studi_id)) {
        $data_header[$data['parent_id']][] = $data;
      } else {
        $data_child[$data['parent_id']][] = $data;
      }
    }

    // local function
    function divider($numerator, $denominator) {
      $denominator = $denominator == 0 ? 1 : $denominator;
      $value = $numerator / $denominator;
      return round($value, 2);
    }
    
    $studiTpl = $tpl->defineDynamicBlock('studi');
    $headerTpl = $studiTpl->defineDynamicBlock('header');
    $childTpl = $headerTpl->defineDynamicBlock('child');

    $alphanum = range('A', 'Z');
    $id_header_without_avg = [10, 15, 19, 20, 21, 22, 23, 24, 25, 26, 27]; 
    // STUDI
    foreach ($data_studi as $studi) {
      $s_sub_total_l = 0;
      $s_sub_total_p = 0;

      if (is_array($data_header[$studi['rdmid']])) {
        // HEADER
        foreach ($data_header[$studi['rdmid']] as $header) {
          $h_sub_total_l = intval($header['sum_l']);
          $h_sub_total_p = intval($header['sum_p']);

          if (is_array($data_child[$header['rdmid']])) {
            // CHILD
            foreach ($data_child[$header['rdmid']] as $child) {
              $headerTpl->assignDynamic('child', [
                'C_NO' => $child['data_order'],
                'C_NAME' => $child['data_name'],
                'C_SUM_L' => intval($child['sum_l']),
                'C_SUM_P' => intval($child['sum_p']),
                'C_AVG_L' => in_array($header['rdmid'], $id_header_without_avg) ? '' : divider(intval($child['sum_l']), intval($child['pasien_l'])),
                'C_AVG_P' => in_array($header['rdmid'], $id_header_without_avg) ? '' : divider(intval($child['sum_p']), intval($child['pasien_p'])),
                'C_CLASS_AVG' => in_array($header['rdmid'], $id_header_without_avg) ? 'black-cell' : '',
              ]);
      
              $h_sub_total_l += intval($child['sum_l']);
              $h_sub_total_p += intval($child['sum_p']);
              $headerTpl->parseConcatDynamic('child');
            }
          } else {
              $headerTpl->assign('child', '');
          }

          $studiTpl->assignDynamic('header', [
            'H_NO' => $header['data_order'],
            'H_NAME' => $header['data_name'],
            'H_SUM_L' => $h_sub_total_l,
            'H_SUM_P' => $h_sub_total_p,
            'H_AVG_L' => $header['is_header'] == 't' || in_array($header['rdmid'], $id_header_without_avg)  ? '' : divider(intval($header['sum_l']), intval($header['pasien_l'])),
            'H_AVG_P' => $header['is_header'] == 't' || in_array($header['rdmid'], $id_header_without_avg)  ? '' : divider(intval($header['sum_p']), intval($header['pasien_p'])),
            'H_CLASS_SUM' => $header['is_header'] == 't' ? 'bg-color-bluelight' : '',
            'H_CLASS_AVG' => $header['is_header'] == 't' || in_array($header['rdmid'], $id_header_without_avg)  ? 'black-cell' : '',
          ]);

          $s_sub_total_l += $h_sub_total_l;
          $s_sub_total_p += $h_sub_total_p;
          $studiTpl->parseConcatDynamic('header');
          $headerTpl->assignKey('child', $childTpl, 'dynamic');
          $childTpl->emptyparsedpage();
        }
      } else {
          $studiTpl->assign('header', '');
      }

      $tpl->assignDynamic('studi', [
        'S_NO' => $alphanum[$studi['data_order']-1],
        'S_NAME' => $studi['data_name'],
        'S_SUM_L' => $s_sub_total_l,
        'S_SUM_P' => $s_sub_total_p,
      ]);

      $tpl->parseConcatDynamic('studi');
      $studiTpl->assignKey('header', $headerTpl, 'dynamic');
      $headerTpl->emptyparsedpage();
      $headerTpl->assignKey('child', $childTpl, 'dynamic');
      $childTpl->emptyparsedpage();
    }

    $tpl->assign([
      'MONTH' => $dp->monthnamelong[$month],
      'YEAR' => $year,
      'CB_MONTH' => $dp->get_combo_option_month_long_ina($month),
      'CB_YEAR' => $dp->get_combo_option_year($year, date('Y')-10, date('Y')),
      'SID' => MYSID,
    ]);

    $this->tpl = $tpl;
  }

  function sub_rl_rekap_kegiatan_pelayanan_khusus($base){
    $base->dbsetMode(ADODB_FETCH_ASSOC);

    $xls = $this->get_var('xls','','txt');
    if($xls){
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename=Rekapitulasi_Kegiatan_Pelayanan_Khusus.xls');
      $tpl = $base->_get_tpl('rl_rekap_kegiatan_pelayanan_khusus_xls.html');
    }else{
      $tpl = $base->_get_tpl('rl_rekap_kegiatan_pelayanan_khusus.html');
    }
    $month = $this->get_var('month', '', 'int');
    $year = $this->get_var('year', date('Y'), 'int');

    $dp = new dateparse;

    $sql_where_tdk = '';
    $sql_where_lab = '';
    $sql_where_rad = '';
    if ($month) {
      $sql_where_tdk .= " AND EXTRACT(MONTH FROM aa.tgl_tindakan) = $month ";
      $sql_where_lab .= " AND EXTRACT(MONTH FROM bb.order_date) = $month ";
      $sql_where_rad .= " AND EXTRACT(MONTH FROM bb.tgl_order) = $month ";
    }
    if ($year) {
      $sql_where_tdk .= " AND EXTRACT(YEAR FROM aa.tgl_tindakan) = $year ";
      $sql_where_lab .= " AND EXTRACT(YEAR FROM bb.order_date) = $year ";
      $sql_where_rad .= " AND EXTRACT(YEAR FROM bb.tgl_order) = $year ";
    }
    $sql = "SELECT a.rdmid, a.data_name, a.parent_id, a.is_header, a.data_order, COUNT(c.ptlsid) AS count_data
            FROM rl_data_mapping a
            LEFT JOIN rl_mapping_assign b ON (a.rdmid = b.rdmid)
            LEFT JOIN (
              SELECT bb.ptlsid, cc.tdkname
              FROM patient_tindakan aa
              JOIN poly_tdk_list_sub bb ON (bb.ptiid = aa.ptiid)
              JOIN poly_tdk_list cc ON (bb.ptiid = cc.ptiid)
              WHERE 1=1
              {$sql_where_tdk}
              UNION ALL
              SELECT bb.ptlsid, cc.tdkname
              FROM rehab_medik_tindakan_list aa
              JOIN poly_tdk_list_sub bb ON (bb.ptiid = aa.ptiid)
              JOIN poly_tdk_list cc ON (bb.ptiid = cc.ptiid)
              WHERE 1=1
              {$sql_where_tdk}
              UNION ALL
              SELECT bb.ptlsid, cc.tdkname
              FROM hemodialisa_tindakan_list aa
              JOIN poly_tdk_list_sub bb ON (bb.ptiid = aa.ptiid)
              JOIN poly_tdk_list cc ON (bb.ptiid = cc.ptiid)
              WHERE 1=1
              {$sql_where_tdk}
              UNION ALL
              SELECT aa.lpid, cc.lpname
              FROM laboratory_order_chem_detail aa
              JOIN laboratory_order_chem bb ON (aa.locid = bb.locid)
              JOIN laboratory_param cc ON (cc.lpid = aa.lpid)
              WHERE 1=1
              {$sql_where_lab}
              UNION ALL
              SELECT aa.rsid, cc.jenis_periksa
              FROM radiologi_order aa
              JOIN radiologi_order_mst bb ON (aa.romid = bb.romid)
              JOIN radiologi_setup cc ON (cc.rsid = aa.rsid)
              WHERE 1=1
              {$sql_where_rad}
            ) AS c ON (b.base_id = c.ptlsid)
            WHERE a.rtmid = 5
            GROUP BY a.rdmid
            ORDER BY a.parent_id ASC NULLS FIRST, a.data_order";

    $datas = $base->db->getAll($sql);
    $data_child = [];
    $data_header = [];
    foreach ($datas as $data) {
      if ($data['parent_id']) $data_child[$data['parent_id']][] = $data;
      else $data_header[] = $data;
    }

    $headerTpl = $tpl->defineDynamicBlock('header');
    $childTpl = $headerTpl->defineDynamicBlock('child');

    $total = 0;
    foreach ($data_header as $header) {
      $h_sub_total = intval($header['count_data']);

      if (is_array($data_child[$header['rdmid']])) {
        foreach ($data_child[$header['rdmid']] as $child) {
          $headerTpl->assignDynamic('child', [
            'C_NO' => $child['data_order'],
            'C_NAME' => $child['data_name'],
            'C_SUM' => $child['count_data'],
          ]);
  
          $h_sub_total = $h_sub_total + intval($child['count_data']);
          $headerTpl->parseConcatDynamic('child');
        }
      } else {
          $headerTpl->assign('child', '');
      }

      $tpl->assignDynamic('header', [
        'H_NO' => $header['data_order'],
        'H_NAME' => $header['data_name'],
        'H_SUM' => $h_sub_total,
        'H_CLASS' => $header['is_header'] == 't' ? 'bg-color-bluelight' : '',
      ]);

      $total = $total + $h_sub_total;

      $tpl->parseConcatDynamic('header');
      $headerTpl->assignKey('child', $childTpl, 'dynamic');
      $childTpl->emptyparsedpage();
    }

    $tpl->assign(array(
      'MONTH' => $dp->monthnamelong[$month],
      'YEAR' => $year,
      'CB_MONTH' => $dp->get_combo_option_month_long_ina($month),
      'CB_YEAR' => $dp->get_combo_option_year($year, date('Y')-10, date('Y')),
      'VTOTAL' => $total,
      'SID' => MYSID,
    ));
    $this->tpl = $tpl;
  }
  
  function sub_rl_kompilasi_penyakit_morbiditas_pasien_ranap($base){
    $xls = $this->get_var('xls','','txt');
    
    if($xls == 't'){
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename=KOMPILASI_PENYAKIT_MORBIDITAS_PASIEN_RANAP.xls');
      $tpl = $base->_get_tpl('rl_kompilasi_penyakit_morbiditas_pasien_ranap_xls.html');
    }else{
      $tpl = $base->_get_tpl('rl_kompilasi_penyakit_morbiditas_pasien_ranap.html');
    }
    $yearNow = date('Y');
    $months = ['Januari','Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $mnow = $this->get_var('rmonth','','int');
    $ynow = $this->get_var('ryear',date('Y'),'int');
    $limit = $this->get_var('limitasi',10,'int');
    $ryear = '<select name="ryear" id="ryear" width="100%;">';
    $hcid = $this->get_var('hcid','','txt');
    $hrid = $this->get_var('hrid','','txt');
    $nama_kelas = $this->get_var('nama_kelas','','txt');

    $desc = '';
    $dataDesc = [];
    if (!empty($nama_kelas)) {
        $dataDesc[] = "Kelas: $nama_kelas";
    }
    if (!empty($hrid)) {
        $dataDesc[] = "Room: $hrid";
    }
    $desc = implode(" | ", $dataDesc);
    

    for ($i=2015; $i <= $yearNow ; $i++) {
      $selected = '';
      if($ynow == ($i)){
        $selected = 'selected';
      }
      $ryear .= '<option value="'.$i.'" '.$selected.'> '.$i.' </option>';
    }
    $ryear .= "</select>";

    $rmonth = '<select name="rmonth" id="rmonth" style="width:100%;">';
    $rmonth .= '<option value=""></option>';
    foreach ($months as $index => $month) {
      $selected = '';
      if($mnow == ($index+1)){
        $selected = 'selected';
      }
      $rmonth .= '<option value="'.($index + 1).'" '.$selected.'>'.$month.'</option>';
    }
    $rmonth .= "</select>";

    $arrKelompokUmur = [
        '< 1 jam',
        '1-23 jam',
        '1-7 hr',
        '8-28 hr',
        '29 hr – <3 bln',
        '3 - < 6 bln',
        '6-11 bln',
        '1-4 th',
        '5-9 th',
        '10-14 th',
        '15-19 th',
        '20-24 th',
        '25-29 th',
        '30-34 th',
        '35-39 th',
        '40-44 th',
        '45-49 th',
        '50-54 th',
        '55-59 th',
        '60-64 th',
        '65-69 th',
        '70-74 th',
        '75-79 th',
        '80-84 th',
        '≥85 th'
    ];

    $headerUmur = '';
    foreach ($arrKelompokUmur as $key => $value) {
      $headerUmur .= '<th colspan="2" style="text-align: center;">'.$value.'</th>';
    }

    $dataHeader3 = array_merge(
        array_fill(0, 52, 'L'),
        ['Total', 'L', 'P', 'Total']
    );
    
    array_walk($dataHeader3, function(&$item, $key) {
        if ($key % 2 !== 0 && $key < 52) $item = 'P';
    });

    $header3 = '';
    foreach ($dataHeader3 as $key => $value) {
      $header3 .= '<th style="text-align: center;">'.$value.'</th>';
    }

    $kondisi_khusus_10_64 = " AND d.kode NOT LIKE 'O%' AND (d.kode NOT BETWEEN 'Z32' AND 'Z37') AND d.kode != 'Z39' ";
    $kondisi_khusus_kurang_1jam_28hr = " AND (d.kode NOT LIKE 'P%' AND d.kode != 'Z38') ";
    $kondisi_khusus_kurang_1jam_14th = " AND d.kode !=  'Z00.1'";
    $kondisi_khusus_lebih_10 = " AND d.kode NOT BETWEEN 'Z30' AND 'Z31'";

    $addSql = '';
    if($mnow){
      $addSql .= "AND DATE_PART('month', a.create_time) = '".$mnow."'";
    }

    if($hrid){
      $addSql .= " AND f.room_prefix = '".$hrid."'";
    }
    
    if($hcid){
      $addSql .= " AND f.hcid = '".$hcid."'";
    }

    $rs = $base->dbQuery("SELECT 
                                a.icdid,
                                d.kode,
                                d.nama,
                                COUNT(a.icdid) AS jml,
                                COUNT(CASE WHEN c.sex = 'm' THEN 1 END) AS jml_laki,
                                COUNT(CASE WHEN c.sex = 'f' THEN 1 END) AS jml_perempuan,
                                COUNT(CASE WHEN b.reg_status = 'dead' THEN 1 END) AS jml_mati,
                                COUNT(CASE WHEN (c.sex = 'm' and b.reg_status = 'dead') THEN 1 END) AS jml_laki_mati,
                                COUNT(CASE WHEN (c.sex = 'f' and b.reg_status = 'dead') THEN 1 END) AS jml_perempuan_mati,
                                COUNT(CASE 
                                    WHEN AGE(b.reg_date, c.date_birth) < INTERVAL '1 hour' AND c.sex = 'm' 
                                    $kondisi_khusus_10_64
                                    $kondisi_khusus_lebih_10
                                    THEN 1
                                END) AS jml_kategori_1_jam_laki,
                                COUNT(CASE 
                                    WHEN AGE(b.reg_date, c.date_birth) < INTERVAL '1 hour' AND c.sex = 'f' 
                                    $kondisi_khusus_10_64
                                    $kondisi_khusus_lebih_10
                                    THEN 1
                                END) AS jml_kategori_1_jam_perempuan,

                                COUNT(CASE 
                                    WHEN AGE(b.reg_date, c.date_birth) >= INTERVAL '1 hour' 
                                        AND AGE(b.reg_date, c.date_birth) < INTERVAL '24 hours' AND c.sex = 'm' 
                                        $kondisi_khusus_10_64
                                        $kondisi_khusus_lebih_10
                                        THEN 1
                                END) AS jml_kategori_1_23_jam_laki,
                                COUNT(CASE 
                                    WHEN AGE(b.reg_date, c.date_birth) >= INTERVAL '1 hour' 
                                        AND AGE(b.reg_date, c.date_birth) < INTERVAL '24 hours' AND c.sex = 'f' 
                                        $kondisi_khusus_10_64
                                        $kondisi_khusus_lebih_10
                                        THEN 1
                                END) AS jml_kategori_1_23_jam_perempuan,

                                COUNT(CASE 
                                    WHEN AGE(b.reg_date, c.date_birth) >= INTERVAL '1 day' 
                                        AND AGE(b.reg_date, c.date_birth) < INTERVAL '7 days' AND c.sex = 'm' 
                                        $kondisi_khusus_10_64
                                        $kondisi_khusus_lebih_10
                                        THEN 1
                                END) AS jml_kategori_1_7_hr_laki,
                                COUNT(CASE 
                                    WHEN AGE(b.reg_date, c.date_birth) >= INTERVAL '1 day' 
                                        AND AGE(b.reg_date, c.date_birth) < INTERVAL '7 days' AND c.sex = 'f' 
                                        $kondisi_khusus_10_64
                                        $kondisi_khusus_lebih_10
                                        THEN 1
                                END) AS jml_kategori_1_7_hr_perempuan,

                                COUNT(CASE 
                                    WHEN AGE(b.reg_date, c.date_birth) >= INTERVAL '7 days' 
                                        AND AGE(b.reg_date, c.date_birth) < INTERVAL '28 days' AND c.sex = 'm' 
                                        $kondisi_khusus_10_64
                                        $kondisi_khusus_lebih_10
                                        THEN 1
                                END) AS jml_kategori_8_28_hr_laki,
                                COUNT(CASE 
                                    WHEN AGE(b.reg_date, c.date_birth) >= INTERVAL '7 days' 
                                        AND AGE(b.reg_date, c.date_birth) < INTERVAL '28 days' AND c.sex = 'f' 
                                        $kondisi_khusus_10_64
                                        $kondisi_khusus_lebih_10
                                        THEN 1
                                END) AS jml_kategori_8_28_hr_perempuan,

                                COUNT(CASE 
                                    WHEN AGE(b.reg_date, c.date_birth) >= INTERVAL '28 days' 
                                        AND AGE(b.reg_date, c.date_birth) < INTERVAL '3 months' AND c.sex = 'm' 
                                        $kondisi_khusus_10_64
                                        $kondisi_khusus_lebih_10
                                        $kondisi_khusus_kurang_1jam_28hr
                                        THEN 1
                                END) AS jml_kategori_29_hr_3_bln_laki,
                                COUNT(CASE 
                                    WHEN AGE(b.reg_date, c.date_birth) >= INTERVAL '28 days' 
                                        AND AGE(b.reg_date, c.date_birth) < INTERVAL '3 months' AND c.sex = 'f' 
                                        $kondisi_khusus_10_64
                                        $kondisi_khusus_lebih_10
                                        $kondisi_khusus_kurang_1jam_28hr
                                        THEN 1
                                END) AS jml_kategori_29_hr_3_bln_perempuan,

                                COUNT(CASE 
                                    WHEN AGE(b.reg_date, c.date_birth) >= INTERVAL '3 months' 
                                        AND AGE(b.reg_date, c.date_birth) < INTERVAL '6 months' AND c.sex = 'm' 
                                        $kondisi_khusus_10_64
                                        $kondisi_khusus_lebih_10
                                        $kondisi_khusus_kurang_1jam_28hr
                                        THEN 1
                                END) AS jml_kategori_3_6_bln_laki,
                                COUNT(CASE 
                                    WHEN AGE(b.reg_date, c.date_birth) >= INTERVAL '3 months' 
                                        AND AGE(b.reg_date, c.date_birth) < INTERVAL '6 months' AND c.sex = 'f' 
                                        $kondisi_khusus_10_64
                                        $kondisi_khusus_lebih_10
                                        $kondisi_khusus_kurang_1jam_28hr
                                        THEN 1
                                END) AS jml_kategori_3_6_bln_perempuan,

                                COUNT(CASE 
                                    WHEN AGE(b.reg_date, c.date_birth) >= INTERVAL '6 months' 
                                        AND AGE(b.reg_date, c.date_birth) < INTERVAL '11 months' AND c.sex = 'm' 
                                        $kondisi_khusus_10_64
                                        $kondisi_khusus_lebih_10
                                        $kondisi_khusus_kurang_1jam_28hr
                                        THEN 1
                                END) AS jml_kategori_6_11_bln_laki,
                                COUNT(CASE 
                                    WHEN AGE(b.reg_date, c.date_birth) >= INTERVAL '6 months' 
                                        AND AGE(b.reg_date, c.date_birth) < INTERVAL '11 months' AND c.sex = 'f' 
                                        $kondisi_khusus_10_64
                                        $kondisi_khusus_lebih_10
                                        $kondisi_khusus_kurang_1jam_28hr
                                        THEN 1
                                END) AS jml_kategori_6_11_bln_perempuan,
                                COUNT(CASE 
                                    WHEN EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) >= 1 AND EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) < 4 AND c.sex = 'm' 
                                    $kondisi_khusus_10_64
                                    $kondisi_khusus_lebih_10
                                    $kondisi_khusus_kurang_1jam_28hr
                                    THEN 1
                                    END) AS jml_kategori_1_4_th_laki,
                                COUNT(CASE 
                                    WHEN EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) >= 1 AND EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) < 4 AND c.sex = 'f' 
                                    $kondisi_khusus_10_64
                                    $kondisi_khusus_lebih_10
                                    $kondisi_khusus_kurang_1jam_28hr
                                    THEN 1
                                    END) AS jml_kategori_1_4_th_perempuan,
                                COUNT(CASE 
                                    WHEN EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) >= 4 AND EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) < 10 AND c.sex = 'm' 
                                    $kondisi_khusus_10_64
                                    $kondisi_khusus_lebih_10
                                    $kondisi_khusus_kurang_1jam_28hr
                                    THEN 1
                                    END) AS jml_kategori_5_9_th_laki,
                                COUNT(CASE 
                                    WHEN EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) >= 4 AND EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) < 10 AND c.sex = 'f' 
                                    $kondisi_khusus_10_64
                                    $kondisi_khusus_lebih_10
                                    $kondisi_khusus_kurang_1jam_28hr
                                    THEN 1
                                    END) AS jml_kategori_5_9_th_perempuan,
                                COUNT(CASE 
                                    WHEN EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) >= 10 AND EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) < 15 AND c.sex = 'm' 
                                    $kondisi_khusus_kurang_1jam_28hr
                                    THEN 1
                                    END) AS jml_kategori_10_14_th_laki,
                                COUNT(CASE 
                                    WHEN EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) >= 10 AND EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) < 15 AND c.sex = 'f' 
                                    $kondisi_khusus_kurang_1jam_28hr
                                    THEN 1
                                    END) AS jml_kategori_10_14_th_perempuan,
                                COUNT(CASE 
                                    WHEN EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) >= 15 AND EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) < 20 AND c.sex = 'm' 
                                    $kondisi_khusus_kurang_1jam_28hr
                                    $kondisi_khusus_kurang_1jam_14th
                                    THEN 1
                                    END) AS jml_kategori_15_19_th_laki,
                                COUNT(CASE 
                                    WHEN EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) >= 15 AND EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) < 20 AND c.sex = 'f' 
                                    $kondisi_khusus_kurang_1jam_28hr
                                    $kondisi_khusus_kurang_1jam_14th
                                    THEN 1
                                    END) AS jml_kategori_15_19_th_perempuan,
                                COUNT(CASE 
                                    WHEN EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) >= 20 AND EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) < 25 AND c.sex = 'm' 
                                    $kondisi_khusus_kurang_1jam_28hr
                                    $kondisi_khusus_kurang_1jam_14th
                                    THEN 1
                                    END) AS jml_kategori_20_24_th_laki,
                                COUNT(CASE 
                                    WHEN EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) >= 20 AND EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) < 25 AND c.sex = 'f' 
                                    $kondisi_khusus_kurang_1jam_28hr
                                    $kondisi_khusus_kurang_1jam_14th
                                    THEN 1
                                    END) AS jml_kategori_20_24_th_perempuan,
                                COUNT(CASE 
                                    WHEN EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) >= 25 AND EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) < 30 AND c.sex = 'm' 
                                    $kondisi_khusus_kurang_1jam_28hr
                                    $kondisi_khusus_kurang_1jam_14th
                                    THEN 1
                                    END) AS jml_kategori_25_29_th_laki,
                                COUNT(CASE 
                                    WHEN EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) >= 25 AND EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) < 30 AND c.sex = 'f' 
                                    $kondisi_khusus_kurang_1jam_28hr
                                    $kondisi_khusus_kurang_1jam_14th
                                    THEN 1
                                    END) AS jml_kategori_25_29_th_perempuan,
                                COUNT(CASE 
                                    WHEN EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) >= 30 AND EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) < 35 AND c.sex = 'm' 
                                    $kondisi_khusus_kurang_1jam_28hr
                                    $kondisi_khusus_kurang_1jam_14th
                                    THEN 1
                                    END) AS jml_kategori_30_34_th_laki,
                                COUNT(CASE 
                                    WHEN EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) >= 30 AND EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) < 35 AND c.sex = 'f' 
                                    $kondisi_khusus_kurang_1jam_28hr
                                    $kondisi_khusus_kurang_1jam_14th
                                    THEN 1
                                    END) AS jml_kategori_30_34_th_perempuan,
                                COUNT(CASE 
                                    WHEN EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) >= 35 AND EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) < 40 AND c.sex = 'm' 
                                    $kondisi_khusus_kurang_1jam_28hr
                                    $kondisi_khusus_kurang_1jam_14th
                                    THEN 1
                                    END) AS jml_kategori_35_39_th_laki,
                                COUNT(CASE 
                                    WHEN EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) >= 35 AND EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) < 40 AND c.sex = 'f' 
                                    $kondisi_khusus_kurang_1jam_28hr
                                    $kondisi_khusus_kurang_1jam_14th
                                    THEN 1
                                    END) AS jml_kategori_35_39_th_perempuan,
                                COUNT(CASE 
                                    WHEN EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) >= 40 AND EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) < 45 AND c.sex = 'm' 
                                    $kondisi_khusus_kurang_1jam_28hr
                                    $kondisi_khusus_kurang_1jam_14th
                                    THEN 1
                                    END) AS jml_kategori_40_44_th_laki,
                                COUNT(CASE 
                                    WHEN EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) >= 40 AND EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) < 45 AND c.sex = 'f' 
                                    $kondisi_khusus_kurang_1jam_28hr
                                    $kondisi_khusus_kurang_1jam_14th
                                    THEN 1
                                    END) AS jml_kategori_40_44_th_perempuan,
                                COUNT(CASE 
                                    WHEN EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) >= 45 AND EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) < 50 AND c.sex = 'm' 
                                    $kondisi_khusus_kurang_1jam_28hr
                                    $kondisi_khusus_kurang_1jam_14th
                                    THEN 1
                                    END) AS jml_kategori_45_49_th_laki,
                                COUNT(CASE 
                                    WHEN EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) >= 45 AND EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) < 50 AND c.sex = 'f' 
                                    $kondisi_khusus_kurang_1jam_28hr
                                    $kondisi_khusus_kurang_1jam_14th
                                    THEN 1
                                    END) AS jml_kategori_45_49_th_perempuan,
                                COUNT(CASE 
                                    WHEN EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) >= 50 AND EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) < 55 AND c.sex = 'm' 
                                    $kondisi_khusus_kurang_1jam_28hr
                                    $kondisi_khusus_kurang_1jam_14th
                                    THEN 1
                                    END) AS jml_kategori_50_54_th_laki,
                                COUNT(CASE 
                                    WHEN EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) >= 50 AND EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) < 55 AND c.sex = 'f' 
                                    $kondisi_khusus_kurang_1jam_28hr
                                    $kondisi_khusus_kurang_1jam_14th
                                    THEN 1
                                    END) AS jml_kategori_50_54_th_perempuan,
                                COUNT(CASE 
                                    WHEN EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) >= 55 AND EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) < 60 AND c.sex = 'm' 
                                    $kondisi_khusus_kurang_1jam_28hr
                                    $kondisi_khusus_kurang_1jam_14th
                                    THEN 1
                                    END) AS jml_kategori_55_59_th_laki,
                                COUNT(CASE 
                                    WHEN EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) >= 55 AND EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) < 60 AND c.sex = 'f' 
                                    $kondisi_khusus_kurang_1jam_28hr
                                    $kondisi_khusus_kurang_1jam_14th
                                    THEN 1
                                    END) AS jml_kategori_55_59_th_perempuan,
                                COUNT(CASE 
                                    WHEN EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) >= 60 AND EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) < 65 AND c.sex = 'm' 
                                    $kondisi_khusus_kurang_1jam_28hr
                                    $kondisi_khusus_kurang_1jam_14th
                                    THEN 1
                                    END) AS jml_kategori_60_64_th_laki,
                                COUNT(CASE 
                                    WHEN EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) >= 60 AND EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) < 65 AND c.sex = 'f' 
                                    $kondisi_khusus_kurang_1jam_28hr
                                    $kondisi_khusus_kurang_1jam_14th
                                    THEN 1
                                    END) AS jml_kategori_60_64_th_perempuan,
                                COUNT(CASE 
                                    WHEN EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) >= 65 AND EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) < 70 AND c.sex = 'm' 
                                    $kondisi_khusus_10_64
                                    $kondisi_khusus_kurang_1jam_28hr
                                    $kondisi_khusus_kurang_1jam_14th
                                    THEN 1
                                    END) AS jml_kategori_65_69_th_laki,
                                COUNT(CASE 
                                    WHEN EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) >= 65 AND EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) < 70 AND c.sex = 'f' 
                                    $kondisi_khusus_10_64
                                    $kondisi_khusus_kurang_1jam_28hr
                                    $kondisi_khusus_kurang_1jam_14th
                                    THEN 1
                                    END) AS jml_kategori_65_69_th_perempuan,
                                COUNT(CASE 
                                    WHEN EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) >= 70 AND EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) < 75 AND c.sex = 'm' 
                                    $kondisi_khusus_10_64
                                    $kondisi_khusus_kurang_1jam_28hr
                                    $kondisi_khusus_kurang_1jam_14th
                                    THEN 1
                                    END) AS jml_kategori_70_74_th_laki,
                                COUNT(CASE 
                                    WHEN EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) >= 70 AND EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) < 75 AND c.sex = 'f' 
                                    $kondisi_khusus_10_64
                                    $kondisi_khusus_kurang_1jam_28hr
                                    $kondisi_khusus_kurang_1jam_14th
                                    THEN 1
                                    END) AS jml_kategori_70_74_th_perempuan,
                                COUNT(CASE 
                                    WHEN EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) >= 75 AND EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) < 80 AND c.sex = 'm' 
                                    $kondisi_khusus_10_64
                                    $kondisi_khusus_kurang_1jam_28hr
                                    $kondisi_khusus_kurang_1jam_14th
                                    THEN 1
                                    END) AS jml_kategori_75_79_th_laki,
                                COUNT(CASE 
                                    WHEN EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) >= 75 AND EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) < 80 AND c.sex = 'f' 
                                    $kondisi_khusus_10_64
                                    $kondisi_khusus_kurang_1jam_28hr
                                    $kondisi_khusus_kurang_1jam_14th
                                    THEN 1
                                    END) AS jml_kategori_75_79_th_perempuan,
                                COUNT(CASE 
                                    WHEN EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) >= 80 AND EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) < 85 AND c.sex = 'm' 
                                    $kondisi_khusus_10_64
                                    $kondisi_khusus_kurang_1jam_28hr
                                    $kondisi_khusus_kurang_1jam_14th
                                    THEN 1
                                    END) AS jml_kategori_80_84_th_laki,
                                COUNT(CASE 
                                    WHEN EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) >= 80 AND EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) < 85 AND c.sex = 'f' 
                                    $kondisi_khusus_10_64
                                    $kondisi_khusus_kurang_1jam_28hr
                                    $kondisi_khusus_kurang_1jam_14th
                                    THEN 1
                                    END) AS jml_kategori_80_84_th_perempuan,
                                COUNT(CASE 
                                    WHEN EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) >= 85 AND c.sex = 'm' 
                                    $kondisi_khusus_10_64
                                    $kondisi_khusus_kurang_1jam_28hr
                                    $kondisi_khusus_kurang_1jam_14th
                                    THEN 1
                                    END) AS jml_kategori_85_t_laki,
                                COUNT(CASE 
                                    WHEN EXTRACT(YEAR FROM AGE(b.reg_date, c.date_birth)) >= 85 AND c.sex = 'f' 
                                    $kondisi_khusus_10_64
                                    $kondisi_khusus_kurang_1jam_28hr
                                    $kondisi_khusus_kurang_1jam_14th
                                    THEN 1
                                    END) AS jml_kategori_85_t_perempuan
                            FROM patient_icd a
                            JOIN regpatient b ON b.regpid = a.regpid AND b.is_inpatient IS TRUE
                            JOIN person c ON c.pid = b.pid 
                            JOIN icd10 d ON d.icdid = a.icdid 
                            join hotel_bed e on e.hbid = b.current_bed_nr
                            join hotel_room f on f.hrid = e.hrid
                            WHERE DATE_PART('year', a.create_time) = '".$ynow."' AND a.is_utama = 't'
                            $addSql
                              AND NOT (
                                        (d.kode LIKE 'R%' AND d.kode ~ '^R[0-9]{2}(\\..*)?$')  -- R00 sampai R99
                                          OR (d.kode LIKE 'Z2%' AND d.kode ~ '^Z2[3-7](\\..*)?$')  -- Z23 sampai Z27
                                      )
                            GROUP BY a.icdid, d.kode, d.nama
                            ORDER BY jml desc,d.kode
                            --limit $limit
                            ");

    $tpl->defineDynamicBlock('row');

    if ($rs->EOF) 
    $tpl->assign('row',"<tr><td colspan='17'>".$base->getLang('Data tidak ditemukan')."</td></tr>"); 

    $no = 1;
    while(!$rs->EOF)
    {
      $tpl->assignDynamic('row',array(
            'vno' => $no++,
            'vkode' => $rs->fields['kode'],
            'vnama' => $rs->fields['nama'],
            'vjml_l' => $rs->fields['jml_laki'],
            'vjml_p' => $rs->fields['jml_perempuan'],
            'vjml_total' => $rs->fields['jml'],
            'vjml_l_mati' => $rs->fields['jml_laki_mati'],
            'vjml_p_mati' => $rs->fields['jml_perempuan_mati'],
            'vjml_total_mati' => $rs->fields['jml_mati'],
            'jml_kategori_1_jam_laki' => $rs->fields['jml_kategori_1_jam_laki'],
            'jml_kategori_1_jam_perempuan' => $rs->fields['jml_kategori_1_jam_perempuan'],
            'jml_kategori_1_23_jam_laki' => $rs->fields['jml_kategori_1_23_jam_laki'],
            'jml_kategori_1_23_jam_perempuan' => $rs->fields['jml_kategori_1_23_jam_perempuan'],
            'jml_kategori_1_7_hr_laki' => $rs->fields['jml_kategori_1_7_hr_laki'],
            'jml_kategori_1_7_hr_perempuan' => $rs->fields['jml_kategori_1_7_hr_perempuan'],
            'jml_kategori_8_28_hr_laki' => $rs->fields['jml_kategori_8_28_hr_laki'],
            'jml_kategori_8_28_hr_perempuan' => $rs->fields['jml_kategori_8_28_hr_perempuan'],
            'jml_kategori_29_hr_3_bln_laki' => $rs->fields['jml_kategori_29_hr_3_bln_laki'],
            'jml_kategori_29_hr_3_bln_perempuan' => $rs->fields['jml_kategori_29_hr_3_bln_perempuan'],
            'jml_kategori_3_6_bln_laki' => $rs->fields['jml_kategori_3_6_bln_laki'],
            'jml_kategori_3_6_bln_perempuan' => $rs->fields['jml_kategori_3_6_bln_perempuan'],
            'jml_kategori_6_11_bln_laki' => $rs->fields['jml_kategori_6_11_bln_laki'],
            'jml_kategori_6_11_bln_perempuan' => $rs->fields['jml_kategori_6_11_bln_perempuan'],
            'jml_kategori_1_4_th_laki' => $rs->fields['jml_kategori_1_4_th_laki'],
            'jml_kategori_1_4_th_perempuan' => $rs->fields['jml_kategori_1_4_th_perempuan'],
            'jml_kategori_5_9_th_laki' => $rs->fields['jml_kategori_5_9_th_laki'],
            'jml_kategori_5_9_th_perempuan' => $rs->fields['jml_kategori_5_9_th_perempuan'],
            'jml_kategori_10_14_th_laki' => $rs->fields['jml_kategori_10_14_th_laki'],
            'jml_kategori_10_14_th_perempuan' => $rs->fields['jml_kategori_10_14_th_perempuan'],
            'jml_kategori_15_19_th_laki' => $rs->fields['jml_kategori_15_19_th_laki'],
            'jml_kategori_15_19_th_perempuan' => $rs->fields['jml_kategori_15_19_th_perempuan'],
            'jml_kategori_20_24_th_laki' => $rs->fields['jml_kategori_20_24_th_laki'],
            'jml_kategori_20_24_th_perempuan' => $rs->fields['jml_kategori_20_24_th_perempuan'],
            'jml_kategori_25_29_th_laki' => $rs->fields['jml_kategori_25_29_th_laki'],
            'jml_kategori_25_29_th_perempuan' => $rs->fields['jml_kategori_25_29_th_perempuan'],
            'jml_kategori_30_34_th_laki' => $rs->fields['jml_kategori_30_34_th_laki'],
            'jml_kategori_30_34_th_perempuan' => $rs->fields['jml_kategori_30_34_th_perempuan'],
            'jml_kategori_35_39_th_laki' => $rs->fields['jml_kategori_35_39_th_laki'],
            'jml_kategori_35_39_th_perempuan' => $rs->fields['jml_kategori_35_39_th_perempuan'],
            'jml_kategori_40_44_th_laki' => $rs->fields['jml_kategori_40_44_th_laki'],
            'jml_kategori_40_44_th_perempuan' => $rs->fields['jml_kategori_40_44_th_perempuan'],
            'jml_kategori_45_49_th_laki' => $rs->fields['jml_kategori_45_49_th_laki'],
            'jml_kategori_45_49_th_perempuan' => $rs->fields['jml_kategori_45_49_th_perempuan'],
            'jml_kategori_50_54_th_laki' => $rs->fields['jml_kategori_50_54_th_laki'],
            'jml_kategori_50_54_th_perempuan' => $rs->fields['jml_kategori_50_54_th_perempuan'],
            'jml_kategori_55_59_th_laki' => $rs->fields['jml_kategori_55_59_th_laki'],
            'jml_kategori_55_59_th_perempuan' => $rs->fields['jml_kategori_55_59_th_perempuan'],
            'jml_kategori_60_64_th_laki' => $rs->fields['jml_kategori_60_64_th_laki'],
            'jml_kategori_60_64_th_perempuan' => $rs->fields['jml_kategori_60_64_th_perempuan'],
            'jml_kategori_65_69_th_laki' => $rs->fields['jml_kategori_65_69_th_laki'],
            'jml_kategori_65_69_th_perempuan' => $rs->fields['jml_kategori_65_69_th_perempuan'],
            'jml_kategori_70_74_th_laki' => $rs->fields['jml_kategori_70_74_th_laki'],
            'jml_kategori_70_74_th_perempuan' => $rs->fields['jml_kategori_70_74_th_perempuan'],
            'jml_kategori_75_79_th_laki' => $rs->fields['jml_kategori_75_79_th_laki'],
            'jml_kategori_75_79_th_perempuan' => $rs->fields['jml_kategori_75_79_th_perempuan'],
            'jml_kategori_80_84_th_laki' => $rs->fields['jml_kategori_80_84_th_laki'],
            'jml_kategori_80_84_th_perempuan' => $rs->fields['jml_kategori_80_84_th_perempuan'],
            'jml_kategori_85_t_laki' => $rs->fields['jml_kategori_85_t_laki'],
            'jml_kategori_85_t_perempuan' => $rs->fields['jml_kategori_85_t_perempuan'],
      ));
      $tpl->parseConcatDynamic('row');
      $rs->movenext();
    }

    $sql = "SELECT class_name,hcid FROM hotel_class WHERE hcid <> 0 AND is_aktif is true ORDER BY hcid ASC";
		$kelas = $base->dbquery($sql);
    
    $sqlr = "SELECT TRIM(room_prefix) AS ruang, TRIM(room_prefix) AS room_id FROM hotel_room WHERE is_aktif = 't' GROUP BY ruang ORDER BY ruang";
    $rsr = $base->dbQuery($sqlr);

    $tpl->assign(array(
      'VMONTH' => $rmonth,
      'VCB_YEAR' => $ryear,
      'headerUmur' => $headerUmur,
      'header3' => $header3,
      'sel10' => $limit == '10' ? 'selected' : '',
      'sel20' => $limit == '20' ? 'selected' : '',
      'sel30' => $limit == '30' ? 'selected' : '',
      'bulan' => $months[$mnow-1],
      'tahun' => $ynow,
      'desc' => $desc,
      'nama_kelas' => $nama_kelas,
      'CBROOM' => $rsr->getMenu2('hrid', $hrid, true, false, 0, 'class="textbox" id="hrid"'),
      'CBCLASS' => $kelas->getMenu2('hcid', $hcid, true, false, 0, 'class="textbox" id="hcid"'),
    ));
    $this->tpl = $tpl;
  }

  function sub_rl_rekap_kegiatan_pelayanan_pembedahan($base){
    $xls = $this->get_var('xls','','txt');
    if($xls){
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename=Rekapitulasi_Kegiatan_Pelayanan_Pembedahan.xls');
      $tpl = $base->_get_tpl('rl_rekap_kegiatan_pelayanan_pembedahan_xls.html');
    }else{
      $tpl = $base->_get_tpl('rl_rekap_kegiatan_pelayanan_pembedahan.html');
    }
    
    $month = $this->get_var('month', '', 'int');
    $year = $this->get_var('year', date('Y'), 'int');

    $dp = new dateparse;

    $sql_where = '';
    if ($month) $sql_where .= " AND EXTRACT(MONTH FROM cc.tgl_operasi) = $month ";
    if ($year) $sql_where .= " AND EXTRACT(YEAR FROM cc.tgl_operasi) = $year ";
    $sql = "SELECT 
              a.rdmid, a.data_name, a.data_order
              , count(CASE WHEN c.tipe_operasi = 425 THEN 1 END) AS count_khusus
              , count(CASE WHEN c.tipe_operasi = 426 THEN 1 END) AS count_besar
              , count(CASE WHEN c.tipe_operasi = 427 THEN 1 END) AS count_sedang
              , count(CASE WHEN c.tipe_operasi = 428 THEN 1 END) AS count_kecil
            FROM rl_data_mapping a
            LEFT JOIN rl_mapping_assign b ON (a.rdmid = b.rdmid)
            LEFT JOIN (
              SELECT aa.otdkid, aa.tdkname, aa.otid, dd.rdmid AS tipe_operasi
              FROM or_tindakan aa
              JOIN or_order_tdk bb ON (bb.otdkid = aa.otdkid)
              JOIN or_order cc ON (bb.ooid = cc.ooid)
              LEFT JOIN rl_mapping_assign dd ON (dd.base_id = aa.otid AND dd.rtmid = 13)
              WHERE cc.status_approve = 1 ${sql_where}
            ) AS c ON (b.base_id = c.otdkid)
            WHERE a.rtmid = 7
            GROUP BY a.rdmid
            ORDER BY a.data_order";

    $datas = $base->dbQuery($sql);

    $tpl->defineDynamicBlock('row');

    $sub_total = 0;
    $total_khusus = 0;
    $total_besar = 0;
    $total_sedang = 0;
    $total_kecil = 0;
    $total_all = 0;
    while($data = $datas->fetchRow()){
      $sub_total = intval($data['count_khusus']) + intval($data['count_besar']) + intval($data['count_sedang']) + intval($data['count_kecil']);
      $total_khusus += intval($data['count_khusus']);
      $total_besar += intval($data['count_besar']);
      $total_sedang += intval($data['count_sedang']);
      $total_kecil += intval($data['count_kecil']);
      $total_all += $sub_total;

      $tpl->assignDynamic('row', [
        'VNO' => $data['data_order'],
        'VNAME' => $data['data_name'],
        'VKHUSUS' => $data['count_khusus'],
        'VBESAR' => $data['count_besar'],
        'VSEDANG' => $data['count_sedang'],
        'VKECIL' => $data['count_kecil'],
        'VSUB_TOTAL' => $sub_total,
      ]);

      $tpl->parseConcatDynamic('row');
    }

    $tpl->assign(array(
      'MONTH' => $dp->monthnamelong[$month],
      'YEAR' => $year,
      'CB_MONTH' => $dp->get_combo_option_month_long_ina($month),
      'CB_YEAR' => $dp->get_combo_option_year($year, date('Y')-10, date('Y')),
      'VTOTAL_KHUSUS' => $total_khusus,
      'VTOTAL_BESAR' => $total_besar,
      'VTOTAL_SEDANG' => $total_sedang,
      'VTOTAL_KECIL' => $total_kecil,
      'VTOTAL_ALL' => $total_all,
      'SID' => MYSID,
    ));
    $this->tpl = $tpl;
  }

  function sub_rl_rekap_cara_bayar($base){
    $xls = $this->get_var('xls','','txt');
    
    if($xls == 't'){
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename=REKAPITULASI_CARA_BAYAR.xls');
      $tpl = $base->_get_tpl('rl_rekap_cara_bayar_xls.html');
    }else{
      $tpl = $base->_get_tpl('rl_rekap_cara_bayar.html');
    }
    $yearNow = date('Y');
    $months = ['Januari','Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $ynow = $this->get_var('ryear',date('Y'));
    $ryear = '<select name="ryear" id="ryear" width="100%;">';

    $ifirm_bpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='ifirm_bpjs' ");

    $tpl->defineDynamicBlock('row');

    for ($i=2015; $i <= $yearNow ; $i++) {
      $sel = '';
      if($i == $ynow){
        $sel = 'selected';
      }
      $ryear .= '<option value="'.$i.'" '.$sel.'> '.$i.' </option>';
    }

    $ryear .= "</select>";
    $rmonth = '<select name="rmonth" id="rmonth" style="width:100%;">';
    foreach ($months as $index => $month) {
      $rmonth .= '<option value="'.($index + 1).'">'.$month.'</option>';
    }
    $rmonth .= "</select>";

    $kategoriMaster = [
      '1' => 'Membayar Sendiri',
      '2' => 'Asuransi',
      '2.1' => 'Asuransi JKN (BPJS Kesehatan)',
      '2.2' => 'Asuransi Pemerintah Daerah (Jamkesda)',
      '2.3' => 'Asuransi Pemerintah Lainnya',
      '2.4' => 'Asuransi Swasta',
      '3' => 'Keringanan (Cost Sharing)',
      '4' => 'Gratis',
      '4.1' => 'Kartu Sehat',
      '4.2' => 'Keterangan Tidak Mampu',
      '4.3' => 'Lain-lain'
    ];

    $dataAsuransi = [];
    foreach ($kategoriMaster as $kode => $label) {
      $dataAsuransi[$kode] = [
        'kode' => $kode,
        'label' => $label,
        'hit1' => 0,
        'hit2' => 0,
        'hit3' => 0,
        'hit4' => 0,
        'hit5' => 0,
        'hit6' => 0,
      ];
    }

    $mapKategori = [
      'Umum' => '1',
      'BPJS' => '2.1',
      'Asuransi' => '2.4'
    ];

    $resultData = $base->dbQuery("
      SELECT 
          CASE 
              WHEN aa.ifirm_id IS NULL OR aa.ifirm_id = 0 THEN 'Umum'
              WHEN dd.ifirm_id IN ($ifirm_bpjs) THEN 'BPJS'
              ELSE 'Asuransi'
          END AS kategori_asuransi,
          sum(CASE WHEN aa.current_dept_nr = 5 AND aa.is_discharged is true THEN 1 ELSE 0 END) as pri_jpk,
          sum(CASE WHEN aa.current_dept_nr = 5 THEN date(aa.discharge_date) - date(aa.reg_date) ELSE 0 END) as pri_jld,
          sum(CASE WHEN aa.current_dept_nr NOT IN (5,15,16,57) OR aa.pid != 0 THEN 1 ELSE 0 END) as jprjll,
          sum(CASE WHEN aa.current_dept_nr = 15 THEN 1 ELSE 0 END) as jprjl,
          sum(CASE WHEN aa.current_dept_nr = 16 THEN 1 ELSE 0 END) as jprjr
      FROM regpatient aa
          LEFT JOIN person bb ON aa.pid = bb.pid
          LEFT JOIN bill_patient cc ON cc.regpid = aa.regpid
          LEFT JOIN insurance_firm dd ON aa.ifirm_id = dd.ifirm_id
      WHERE cc.is_closed = 't'
          AND date_part('Y', aa.reg_date) = {$ynow}
      GROUP BY 
          CASE 
              WHEN aa.ifirm_id IS NULL OR aa.ifirm_id = 0 THEN 'Umum'
              WHEN dd.ifirm_id IN ($ifirm_bpjs) THEN 'BPJS'
              ELSE 'Asuransi'
          END
    ");

    while (!$resultData->EOF) {
      $row = $resultData->fields;
      $key = isset($mapKategori[$row['kategori_asuransi']]) ? $mapKategori[$row['kategori_asuransi']] : '2.4';

      $dataAsuransi[$key]['hit1'] += (int)$row['pri_jpk'];
      $dataAsuransi[$key]['hit2'] += (int)$row['pri_jld'];
      $dataAsuransi[$key]['hit3'] += (int)$row['jprjl'] + (int)$row['jprjr'] + (int)$row['jprjll'];
      $dataAsuransi[$key]['hit4'] += (int)$row['jprjl'];
      $dataAsuransi[$key]['hit5'] += (int)$row['jprjr'];
      $dataAsuransi[$key]['hit6'] += (int)$row['jprjll'];

      $resultData->MoveNext();
    }

    $groupings = [
      '2' => ['2.1', '2.2', '2.3', '2.4'],
      '4' => ['4.1', '4.2', '4.3']
    ];

    foreach ($groupings as $parent => $children) {
      foreach ($children as $child) {
          for ($i = 1; $i <= 6; $i++) {
            $dataAsuransi[$parent]["hit{$i}"] += $dataAsuransi[$child]["hit{$i}"];
          }
      }
    }

    $htmlRows = '';
    foreach ($kategoriMaster as $kode => $label) {
        $data = $dataAsuransi[$kode];
        $rowTag = in_array($kode, ['2', '3', '4']) ? 'th' : 'td';
        $class = in_array($kode, ['2', '4']) ? ' class="bg-color-bluelight"' : '';
        $htmlRows .= "<tr>";
        $htmlRows .= "<{$rowTag}{$class}>{$kode}</{$rowTag}>";
        $htmlRows .= "<{$rowTag}{$class}>{$label}</{$rowTag}>";
        for ($i = 1; $i <= 6; $i++) {
            $val = $data["hit{$i}"];
            $cellClass = in_array($i, [3]) || in_array($kode, ['2', '4']) ? ' class="bg-color-bluelight"' : '';
            $htmlRows .= "<td{$cellClass}>{$val}</td>";
        }
        $htmlRows .= "</tr>";
    }

    $totalHits = [1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0, 6 => 0];

    foreach (['1', '2', '3', '4'] as $kode) {
    for ($i = 1; $i <= 6; $i++) {
        $totalHits[$i] += $dataAsuransi[$kode]["hit{$i}"];
      }
    }

    $tpl->assign(array(
      'VISI' => $htmlRows,
      'KODE_RS' => $base->getLang('Kode RS'),
      'NAMA_RS' => $base->getLang('Nama RS'),
      'TAHUN' => $base->getLang('Tahun'),
      'NO' => $base->getLang('No'),
      'CARA_BAYAR' => $base->getLang(' Cara Bayar'),
      'PASIEN_RAWAT_INAP' => $base->getLang('Pasien Rawat Inap'),
      'JML_PAS_RAJAL' => $base->getLang('Jumlah Pasien Rawat jalan'),
      'JML_PAS_KELUAR' => $base->getLang('Jumlah Pasien keluar'),
      'JML_LAMA_DORAWAT' => $base->getLang('Jumlah Lama Rawat'),
      'LABORATORIUM' => $base->getLang('Laboratorium'),
      'RADIOLOGI' => $base->getLang('Radiologi'),
      'LAIN_LAIN' => $base->getLang('Lain-lain'),
      'MEMBAYAR' => $base->getLang('Membayar'),
      'PENUH' => $base->getLang('Penuh'),
      'KERINGANAN' => $base->getLang('Keringanan'),
      'ASURANSI' => $base->getLang('Asuransi'),
      'ASKES' => $base->getLang('Askes'),
      'ASURANSI_LAIN' => $base->getLang('Asuransi Lain'),
      'JAMKESMAS' => $base->getLang('Jamkesmas/Jamkesda'),
      'KONTRAK' => $base->getLang('Kontrak'),
      'GRATIS' => $base->getLang('Gratis'),
      'KARTU_SEHAT' => $base->getLang('Kartu Sehat'),
      'KETERANGAN_TIDAK_MAMPU' => $base->getLang('Keterangan Tidak Mampu'),
      'LAIN_LAIN' => $base->getLang('Lain-lain'),
      'TOTAL' => $base->getLang('Total'),
      'TOTAL_1' => $totalHits[1],
      'TOTAL_2' => $totalHits[2],
      'TOTAL_3' => $totalHits[3],
      'TOTAL_4' => $totalHits[4],
      'TOTAL_5' => $totalHits[5],
      'TOTAL_6' => $totalHits[6],
      'CARI' => $base->getLang('Cari'),
      'VMONTH' => $rmonth,
      'VTAHUN' => $ynow,
      'VCB_YEAR' => $ryear,
      'SID' => MYSID,
    ));
    
    $this->tpl = $tpl;
  }

  function sub_rl_rekap_kegiatan_pelayanan_kesehatan_jiwa($base){
    $xls = $this->get_var('xls','','txt');
    
    if($xls == 't'){
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename=Rekapitulasi_Kegiatan_Kesehatan_Jiwa.xls');
      $tpl = $base->_get_tpl('rl_rekap_kegiatan_pelayanan_kesehatan_jiwa_xls.html');
    }else{
      $tpl = $base->_get_tpl('rl_rekap_kegiatan_pelayanan_kesehatan_jiwa.html');
    }
    $yearNow = date('Y');
    $months = ['Januari','Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $ynow = $this->get_var('ryear',date('Y'));
    $ryear = '<select name="ryear" id="ryear" width="100%;">';

    $tpl->defineDynamicBlock('row');

    for ($i=2015; $i <= $yearNow ; $i++) {
      $sel = '';
      if($i == $ynow){
        $sel = 'selected';
      }
      $ryear .= '<option value="'.$i.'" '.$sel.'> '.$i.' </option>';
    }

    $ryear .= "</select>";
    $rmonth = '<select name="rmonth" id="rmonth" style="width:100%;">';
    foreach ($months as $index => $month) {
        $rmonth .= '<option value="'.($index + 1).'">'.$month.'</option>';
    }
    $rmonth .= "</select>";
    $tpl->assign(array(
      'VMONTH' => $rmonth,
      'VTAHUN' => $ynow,
      'VCB_YEAR' => $ryear,
    ));

    
    $tgl1 = $ynow."-01-01";
    $tgl2 = ($ynow+1)."-01-01";

    $rs = $base->dbQuery("SELECT 
                              d.data_name as param, 
                              SUM(CASE 
                                      WHEN a.tgl_tindakan >= '".$tgl1."' AND a.tgl_tindakan < '".$tgl2."' and f.sex = 'm' 
                                      THEN a.jumlah 
                                      ELSE 0 
                                  END) as jml_laki,
                              SUM(CASE 
                                      WHEN a.tgl_tindakan >= '".$tgl1."' AND a.tgl_tindakan < '".$tgl2."' and f.sex = 'f' 
                                      THEN a.jumlah 
                                      ELSE 0 
                                  END) as jml_perempuan
                          FROM rl_data_mapping d
                          LEFT JOIN rl_mapping_assign c ON d.rdmid = c.rdmid AND c.rtmid = 6 
                          LEFT JOIN poly_tdk_list_sub b ON c.base_id = b.ptlsid 
                          LEFT JOIN patient_tindakan a ON b.ptiid = a.ptiid
                          left join poly_tdk_sub g on g.ptsid = b.ptsid
                          left join regpatient e on e.regpid = a.regpid and g.did = e.current_dept_nr
                          left join person f on f.pid = e.pid
                          WHERE d.rtmid = 6
                          GROUP BY d.data_name,d.data_order
                          ORDER BY d.data_order");

    if ($rs->EOF){
      $tpl->assign('row',"<tr><td colspan='3'>".$base->getLang('Data tidak ditemukan')."</td></tr>"); 
    }

    $no = 1;
    $total = 0;
    $total_l = 0;
    $total_p = 0;
    while(!$rs->EOF)
    {
      $tpl->assignDynamic('row',array(
            'vno' => $no++,
            'vparam' => $rs->fields['param'],
            'vjml_l' => $rs->fields['jml_laki'],
            'vjml_p' => $rs->fields['jml_perempuan'],
            'vjml' => $rs->fields['jml_laki'] + $rs->fields['jml_perempuan'],
      ));
      $tpl->parseConcatDynamic('row');
      $total += $rs->fields['jml_laki'] + $rs->fields['jml_perempuan'];
      $total_l += $rs->fields['jml_laki'];
      $total_p += $rs->fields['jml_perempuan'];
      $rs->movenext();
    }

    $tpl->assign('vtotal',$total); 
    $tpl->assign('vtotal_l',$total_l); 
    $tpl->assign('vtotal_p',$total_p); 

    $this->tpl = $tpl;
  }

  function sub_rl_rekap_kegiatan_pelayanan_farmasi_rs_resep($base){
    // $base->db->debug=true;
    $xls = $this->get_var('xls','','txt');
    
    if($xls){
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename=REKAPITULASI_KEGIATAN_PELAYANAN_FARMASI_RS_RESEP.xls');
      $tpl = $base->_get_tpl('rl_rekap_kegiatan_pelayanan_farmasi_rs_resep_xls.html');
    }else{
      $tpl = $base->_get_tpl('rl_rekap_kegiatan_pelayanan_farmasi_rs_resep.html');
    }

    $yearNow = date('Y');
    $year = $this->get_var('year', date('Y'), 'int');

    $dp = new dateparse;

    // KARENA CODE GENERIK MASIH HARDCODE, JADI CUSTOM AJA YA KALO BEDA
    $map_generik = [1,2];

    $sql = "SELECT
                string_agg(a.kode_lokasi::text, ',') FILTER (WHERE b.rdmid = 466) AS fornas,
                string_agg(a.kode_lokasi::text, ',') FILTER (WHERE b.rdmid = 467) AS non_fornas
              FROM mst_lokasi a
              JOIN rl_mapping_assign b ON (b.base_id = a.kode_lokasi AND b.rtmid = 15)";
      $map_fornas = $base->db->getRow($sql);

      $bind_generik = "'" . implode("','", $map_generik) . "'"; // KOLOM GENERIK TIPE NYA CHAR JADI BENTUK ARRAY NYA HARUS STRING
      $bind_fornas = $map_fornas['fornas'];
      $bind_nonfornas = $map_fornas['non_fornas'];

    $select_fornas = [
      '0 AS rajal_gen_fornas',
      '0 AS rajal_nongen_fornas',
      '0 AS igd_gen_fornas',
      '0 AS igd_nongen_fornas',
      '0 AS ranap_gen_fornas',
      '0 AS ranap_nongen_fornas',
    ];
    $select_nonfornas = [
      '0 AS rajal_gen_nonfornas',
      '0 AS rajal_nongen_nonfornas',
      '0 AS igd_gen_nonfornas',
      '0 AS igd_nongen_nonfornas',
      '0 AS ranap_gen_nonfornas',
      '0 AS ranap_nongen_nonfornas',
    ];
    if ($bind_fornas) {
      $select_fornas = [
        "SUM(CASE WHEN reg.is_inpatient = 'f' AND reg.current_dept_nr <> 18 AND c.generik IN ($bind_generik) AND c.kode_lokasi IN ($bind_fornas) THEN 1 ELSE 0 END) AS rajal_gen_fornas",
        "SUM(CASE WHEN reg.is_inpatient = 'f' AND reg.current_dept_nr <> 18 AND c.generik NOT IN ($bind_generik) AND c.kode_lokasi IN ($bind_fornas) THEN 1 ELSE 0 END) AS rajal_nongen_fornas",

        "SUM(CASE WHEN reg.is_inpatient = 'f' AND reg.current_dept_nr = 18 AND c.generik IN ($bind_generik) AND c.kode_lokasi IN ($bind_fornas) THEN 1 ELSE 0 END) AS igd_gen_fornas",
        "SUM(CASE WHEN reg.is_inpatient = 'f' AND reg.current_dept_nr = 18 AND c.generik NOT IN ($bind_generik) AND c.kode_lokasi IN ($bind_fornas) THEN 1 ELSE 0 END) AS igd_nongen_fornas",

        "SUM(CASE WHEN reg.is_inpatient = 't' AND c.generik IN ($bind_generik) AND c.kode_lokasi IN ($bind_fornas) THEN 1 ELSE 0 END) AS ranap_gen_fornas",
        "SUM(CASE WHEN reg.is_inpatient = 't' AND c.generik NOT IN ($bind_generik) AND c.kode_lokasi IN ($bind_fornas) THEN 1 ELSE 0 END) AS ranap_nongen_fornas",
      ];
    }
    if ($bind_nonfornas) {
      $select_nonfornas = [
        "SUM(CASE WHEN reg.is_inpatient = 'f' AND reg.current_dept_nr <> 18 AND c.generik IN ($bind_generik) AND (c.kode_lokasi IN ($bind_nonfornas) OR c.kode_lokasi = 0 OR c.kode_lokasi IS NULL) THEN 1 ELSE 0 END) AS rajal_gen_nonfornas",
        "SUM(CASE WHEN reg.is_inpatient = 'f' AND reg.current_dept_nr <> 18 AND c.generik NOT IN ($bind_generik) AND (c.kode_lokasi IN ($bind_nonfornas) OR c.kode_lokasi = 0 OR c.kode_lokasi IS NULL) THEN 1 ELSE 0 END) AS rajal_nongen_nonfornas",

        "SUM(CASE WHEN reg.is_inpatient = 'f' AND reg.current_dept_nr = 18 AND c.generik IN ($bind_generik) AND (c.kode_lokasi IN ($bind_nonfornas) OR c.kode_lokasi = 0 OR c.kode_lokasi IS NULL) THEN 1 ELSE 0 END) AS igd_gen_nonfornas",
        "SUM(CASE WHEN reg.is_inpatient = 'f' AND reg.current_dept_nr = 18 AND c.generik NOT IN ($bind_generik) AND (c.kode_lokasi IN ($bind_nonfornas) OR c.kode_lokasi = 0 OR c.kode_lokasi IS NULL) THEN 1 ELSE 0 END) AS igd_nongen_nonfornas",
        
        "SUM(CASE WHEN reg.is_inpatient = 't' AND c.generik IN ($bind_generik) AND (c.kode_lokasi IN ($bind_nonfornas) OR c.kode_lokasi = 0 OR c.kode_lokasi IS NULL) THEN 1 ELSE 0 END) AS ranap_gen_nonfornas",
        "SUM(CASE WHEN reg.is_inpatient = 't' AND c.generik NOT IN ($bind_generik) AND (c.kode_lokasi IN ($bind_nonfornas) OR c.kode_lokasi = 0 OR c.kode_lokasi IS NULL) THEN 1 ELSE 0 END) AS ranap_nongen_nonfornas",
      ];
    }

    $sql = "SELECT
              " . implode(",\n", array_merge($select_fornas, $select_nonfornas)) . "
            FROM bill_patient_row a
            JOIN transaksi_d b ON a.bill_id = b.kode_trans_d
            JOIN mst_barang c ON c.kode_brg = b.kode_brg
            JOIN regpatient reg ON reg.regpid = a.regpid
            WHERE c.is_logistik iS FALSE AND EXTRACT(YEAR FROM a.input_date) = $year";
    $datas = $base->dbQuery($sql);

    $rajal_gen_fornas = $datas->fields['rajal_gen_fornas'] ?: 0;
    $rajal_nongen_fornas = $datas->fields['rajal_nongen_fornas'] ?: 0;
    $igd_gen_fornas = $datas->fields['igd_gen_fornas'] ?: 0;
    $igd_nongen_fornas = $datas->fields['igd_nongen_fornas'] ?: 0;
    $ranap_gen_fornas = $datas->fields['ranap_gen_fornas'] ?: 0;
    $ranap_nongen_fornas = $datas->fields['ranap_nongen_fornas'] ?: 0;

    $rajal_gen_nonfornas = $datas->fields['rajal_gen_nonfornas'] ?: 0;
    $rajal_nongen_nonfornas = $datas->fields['rajal_nongen_nonfornas'] ?: 0;
    $igd_gen_nonfornas = $datas->fields['igd_gen_nonfornas'] ?: 0;
    $igd_nongen_nonfornas = $datas->fields['igd_nongen_nonfornas'] ?: 0;
    $ranap_gen_nonfornas = $datas->fields['ranap_gen_nonfornas'] ?: 0;
    $ranap_nongen_nonfornas = $datas->fields['ranap_nongen_nonfornas'] ?: 0;

    $tpl->assign(array(
      'YEAR' => $year,
      'CB_YEAR' => $dp->get_combo_option_year($year, date('Y')-10, date('Y')),
      'SID' => MYSID,

      'VRAJAL_GEN_FORNAS' => $rajal_gen_fornas,
      'VRAJAL_GEN_NON_FORNAS' => $rajal_gen_nonfornas,
      'VRAJAL_NON_GEN_FORNAS' => $rajal_nongen_fornas,
      'VRAJAL_NON_GEN_NON_FORNAS' => $rajal_nongen_nonfornas,
      'TOTAL_RAJAL' => $rajal_gen_fornas + $rajal_gen_nonfornas + $rajal_nongen_fornas + $rajal_nongen_nonfornas,

      'VIGD_GEN_FORNAS' => $igd_gen_fornas,
      'VIGD_GEN_NON_FORNAS' => $igd_gen_nonfornas,
      'VIGD_NON_GEN_FORNAS' => $igd_nongen_fornas,
      'VIGD_NON_GEN_NON_FORNAS' => $igd_nongen_nonfornas,
      'TOTAL_IGD' => $igd_gen_fornas + $igd_gen_nonfornas + $igd_nongen_fornas + $igd_nongen_nonfornas,

      'VRANAP_GEN_FORNAS' => $ranap_gen_fornas,
      'VRANAP_GEN_NON_FORNAS' => $ranap_gen_nonfornas,
      'VRANAP_NON_GEN_FORNAS' => $ranap_nongen_fornas,
      'VRANAP_NON_GEN_NON_FORNAS' => $ranap_nongen_nonfornas,
      'TOTAL_RANAP' => $ranap_gen_fornas + $ranap_gen_nonfornas + $ranap_nongen_fornas + $ranap_nongen_nonfornas,
    ));
    $this->tpl = $tpl;
  }

  function sub_rl_rekap_kegiatan_pelayanan_gigi_mulut($base){
    $xls = $this->get_var('xls','','txt');
    
    if($xls == 't'){
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename=Rekapitulasi_Kegiatan_Pelayanan_Gigi_dan_Mulut.xls');
      $tpl = $base->_get_tpl('rl_rekap_kegiatan_pelayanan_gigi_mulut_xls.html');
    }else{
      $tpl = $base->_get_tpl('rl_rekap_kegiatan_pelayanan_gigi_mulut.html');
    }
    $yearNow = date('Y');
    $months = ['Januari','Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $ynow = $this->get_var('ryear',date('Y'));
    $ryear = '<select name="ryear" id="ryear" width="100%;">';

    $tpl->defineDynamicBlock('row');

    for ($i=2015; $i <= $yearNow ; $i++) {
      $sel = '';
      if($i == $ynow){
        $sel = 'selected';
      }
      $ryear .= '<option value="'.$i.'" '.$sel.'> '.$i.' </option>';
    }

    $ryear .= "</select>";
    $rmonth = '<select name="rmonth" id="rmonth" style="width:100%;">';
    foreach ($months as $index => $month) {
        $rmonth .= '<option value="'.($index + 1).'">'.$month.'</option>';
    }
    $rmonth .= "</select>";
    $tpl->assign(array(
      'VMONTH' => $rmonth,
      'VTAHUN' => $ynow,
      'VCB_YEAR' => $ryear,
    ));

    
    $tgl1 = $ynow."-01-01";
    $tgl2 = ($ynow+1)."-01-01";

    $rs = $base->dbQuery("SELECT 
                                d.data_name as param, 
                                SUM(CASE 
                                        WHEN a.tgl_tindakan >= '".$tgl1."' AND a.tgl_tindakan < '".$tgl2."' 
                                        THEN a.jumlah 
                                        ELSE 0 
                                    END) as jml
                            FROM rl_data_mapping d
                            LEFT JOIN rl_mapping_assign c ON d.rdmid = c.rdmid AND c.rtmid = 4 
                            LEFT JOIN poly_tdk_list_sub b ON c.base_id = b.ptlsid 
                            LEFT JOIN patient_tindakan a ON b.ptiid = a.ptiid
			                      left join poly_tdk_sub g on g.ptsid = b.ptsid
                            left join regpatient e on e.regpid = a.regpid and g.did = e.current_dept_nr
                            WHERE d.rtmid = 4
                            GROUP BY d.data_name,d.data_order
                            ORDER BY d.data_order");

    if ($rs->EOF){
      $tpl->assign('row',"<tr><td colspan='3'>".$base->getLang('Data tidak ditemukan')."</td></tr>"); 
    }

    $no = 1;
    $total = 0;
    while(!$rs->EOF)
    {
      $tpl->assignDynamic('row',array(
            'vno' => $no++,
            'vparam' => $rs->fields['param'],
            'vjml' => $rs->fields['jml'],
      ));
      $tpl->parseConcatDynamic('row');
      $total += $rs->fields['jml'];
      $rs->movenext();
    }

    $tpl->assign('vtotal',$total); 

    $this->tpl = $tpl;
  }

  function sub_rl_rekap_kegiatan_kb($base){
    // $base->db->debug=true;
    $xls = $this->get_var('xls','','txt');
    if($xls){
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename=Rekapitulasi_Kegiatan_Pelayanan_Keluarga_Berencana.xls');
      $tpl = $base->_get_tpl('rl_rekap_kegiatan_kb_xls.html');
    }else{
      $tpl = $base->_get_tpl('rl_rekap_kegiatan_kb.html');
    }

    $year = $this->get_var('year', date('Y'), 'int');

    $dp = new dateparse;

    $sql_where = '';
    if ($year) {
      $sql_where .= " AND EXTRACT(YEAR FROM aa.tgl_tindakan) = $year ";
    }

    $sql = "SELECT a.rdmid, a.data_name, a.data_order
              , COUNT(CASE WHEN c.status = 'PP' THEN 1 END) AS pasca_persalinan
              , COUNT(CASE WHEN c.status = 'PK' THEN 1 END) AS pasca_keguguran
              , COUNT(CASE WHEN c.status = 'I' THEN 1 END) AS interval
            FROM rl_data_mapping a
            LEFT JOIN rl_mapping_assign b ON (a.rdmid = b.rdmid)
            LEFT JOIN (
              SELECT 
                cc.ptlsid, dd.tdkname,
                (
                  SELECT CASE
                    WHEN EXISTS (
                      SELECT 1
                      FROM patient_tindakan mm
                      JOIN regpatient nn ON (nn.regpid = aa.regpid)
                      JOIN poly_tdk_list_sub oo ON (oo.ptiid = mm.ptiid)
                      JOIN poly_tdk_list pp ON (oo.ptiid = pp.ptiid)
                      LEFT JOIN rl_mapping_assign qq ON (qq.base_id = oo.ptlsid)
                      WHERE mm.regpid = (
                        SELECT aaa.regpid
                        FROM regpatient aaa
                        WHERE aaa.pid = bb.pid AND aaa.reg_date < bb.reg_date
                        ORDER BY aaa.reg_date DESC
                        LIMIT 1
                      ) AND qq.rtmid = 17 AND qq.rdmid = 476
                      AND EXTRACT( DAY FROM nn.reg_date - (
                        SELECT aaa.reg_date
                        FROM regpatient aaa
                        WHERE aaa.pid = bb.pid AND aaa.reg_date < bb.reg_date
                        ORDER BY aaa.reg_date DESC
                        LIMIT 1
                      ) ) < 42
                    ) THEN 'PP'
                    WHEN EXISTS (
                      SELECT 1
                      FROM patient_tindakan mm
                      JOIN regpatient nn ON (nn.regpid = aa.regpid)
                      JOIN poly_tdk_list_sub oo ON (oo.ptiid = mm.ptiid)
                      JOIN poly_tdk_list pp ON (oo.ptiid = pp.ptiid)
                      LEFT JOIN rl_mapping_assign qq ON (qq.base_id = oo.ptlsid)
                      WHERE mm.regpid = (
                        SELECT aaa.regpid
                        FROM regpatient aaa
                        WHERE aaa.pid = bb.pid AND aaa.reg_date < bb.reg_date
                        ORDER BY aaa.reg_date DESC
                        LIMIT 1
                      ) AND qq.rtmid = 17 AND qq.rdmid = 477
                      AND EXTRACT( DAY FROM nn.reg_date - (
                        SELECT aaa.reg_date
                        FROM regpatient aaa
                        WHERE aaa.pid = bb.pid AND aaa.reg_date < bb.reg_date
                        ORDER BY aaa.reg_date DESC
                        LIMIT 1
                      ) ) < 14
                    ) THEN 'PK'
                    ELSE 'I'
                  END
                ) AS status
              FROM patient_tindakan aa
              JOIN regpatient bb ON (bb.regpid = aa.regpid)
              JOIN poly_tdk_list_sub cc ON (cc.ptiid = aa.ptiid)
              JOIN poly_tdk_list dd ON (cc.ptiid = dd.ptiid)
              WHERE 1=1
              $sql_where
            ) AS c ON (b.base_id = c.ptlsid)
            WHERE a.rtmid = 16
            GROUP BY a.rdmid
            ORDER BY a.data_order";

    $datas = $base->dbQuery($sql);

    $tpl->defineDynamicBlock('row');

    $sub_total = 0;
    $total_pasca_persalinan = 0;
    $total_pasca_keguguran = 0;
    $total_interval = 0;
    $total_all = 0;
    while($data = $datas->fetchRow()){
      $sub_total = intval($data['pasca_persalinan']) + intval($data['pasca_keguguran']) + intval($data['interval']);
      $total_pasca_persalinan += intval($data['pasca_persalinan']);
      $total_pasca_keguguran += intval($data['pasca_keguguran']);
      $total_interval += intval($data['interval']);
      $total_all += $sub_total;

      $tpl->assignDynamic('row', [
        'VNO' => $data['data_order'],
        'VNAME' => $data['data_name'],
        'VPASCA_PERSALINAN' => $data['pasca_persalinan'],
        'VPASCA_KEGUGURAN' => $data['pasca_keguguran'],
        'VINTERVAL' => $data['interval'],
        'VSUB_TOTAL' => $sub_total,
      ]);

      $tpl->parseConcatDynamic('row');
    }
    

    $tpl->assign(array(
      'YEAR' => $year,
      'CB_YEAR' => $dp->get_combo_option_year($year, date('Y')-10, date('Y')),
      'VTOTAL_PASCA_PERSALINAN' => $total_pasca_persalinan,
      'VTOTAL_PASCA_KEGUGURAN' => $total_pasca_keguguran,
      'VTOTAL_INTERVAL' => $total_interval,
      'VTOTAL_ALL' => $total_all,
      'SID' => MYSID,
    ));
    $this->tpl = $tpl;
  }

  function sub_rekap_rawat_inap($base)
  {
    // $base->db->debug=true;
    $xls = $this->get_var('xls','','txt');
    if($xls){
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename=REKAPITULASI_KEGIATAN_PELAYANAN_RAWAT_INAP.xls');
      $tpl = $base->_get_tpl("rl_63_rekap_rawat_inap_xls.html");
    }else{
      $tpl = $base->_get_tpl("rl_63_rekap_rawat_inap.html");
    }
		$tpl->defineDynamicBlock('row');

    $month = $this->get_var('month', date('m'), 'int');
    $year = $this->get_var('year', date('Y'), 'int');
    
    $tglAwal = $year . '-' . str_pad($month, 2, '0', STR_PAD_LEFT) . '-01';
    $tglAkhir = date('Y-m-t', strtotime($tglAwal));

    $dp = new dateparse;

    $arrmonths = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $tpl->assign([
      'CB_MONTH' => $dp->get_combo_option_month_long_ina($month),
      'CB_YEAR' => $dp->get_combo_option_year($year, date('Y')-10, date('Y')),
      'SID' => MYSID,
      'bulan' => $arrmonths[$month - 1],
      'tahun' => $year,
    ]);

    if ($month == 1) {
        $prevYear = $year - 1;
        $prevMonth = 12;
    } else {
        $prevYear = $year;
        $prevMonth = $month - 1;
    }

    $wherePeriode1 = "((DATE(a.start_date) BETWEEN '$tglAwal' AND '$tglAkhir' OR DATE(a.exit_date) BETWEEN '$tglAwal' AND '$tglAkhir') OR (DATE(a.start_date) < '$tglAwal' AND (a.exit_date IS NULL OR DATE(a.exit_date) >= '$tglAwal')))";
    $wherePeriode2 = "((DATE(a.start_booked) BETWEEN '$tglAwal' AND '$tglAkhir' OR DATE(a.last_booked) BETWEEN '$tglAwal' AND '$tglAkhir') OR (DATE(a.start_booked) < '$tglAwal' AND (a.last_booked IS NULL OR DATE(a.last_booked) >= '$tglAwal')))";

    $rs = $base->dbQuery("SELECT x.*
                            from 
                            (
                              (
                                select 1 as type,a.regpid,b.pid,a.hbid as bed_asal,a.hbid_to as bed_tujuan,c.sex,a.start_date as tgl_awal,b.reg_date as tgl_regis,b.discharge_date,a.exit_date as tgl_akhir,d.hrid,
                                        (case when date(a.start_date) <> date(b.reg_date) then 't' else 'f' end) as pasien_transfer,b.reg_status,f.data_name as pelayanan,
                                        (case when b.reg_status = 'dead' AND c.sex = 'm' and (DATE_PART('day', AGE(DATE(b.discharge_date), DATE(b.reg_date))) * 24 + DATE_PART('hour', AGE(b.discharge_date, b.reg_date))) <= 48 then 't' else 'f' end) as mati_kurang_48_laki,
                                        (case when b.reg_status = 'dead' AND c.sex = 'm' and (DATE_PART('day', AGE(DATE(b.discharge_date), DATE(b.reg_date))) * 24 + DATE_PART('hour', AGE(b.discharge_date, b.reg_date))) > 48 then 't' else 'f' end) as mati_lebih_48_laki,
                                        (case when b.reg_status = 'dead' AND c.sex = 'f' and (DATE_PART('day', AGE(DATE(b.discharge_date), DATE(b.reg_date))) * 24 + DATE_PART('hour', AGE(b.discharge_date, b.reg_date))) <= 48 then 't' else 'f' end) as mati_kurang_48_perempuan,
                                        (case when b.reg_status = 'dead' AND c.sex = 'f' and (DATE_PART('day', AGE(DATE(b.discharge_date), DATE(b.reg_date))) * 24 + DATE_PART('hour', AGE(b.discharge_date, b.reg_date))) > 48 then 't' else 'f' end) as mati_lebih_48_perempuan,
					DATE_PART('day', AGE(coalesce(exit_date,'now()'), start_date)) AS lama_rawat,
                                        (exit_date::date - reg_date::date) AS hari_rawat,
					i.data_name as kelas_layanan
                                from patient_bed_usage a 
                                join regpatient b on b.regpid = a.regpid 
                                join person c on c.pid = b.pid 
                                join hotel_bed d on d.hbid = a.hbid 
                                left join rl_mapping_assign e on e.base_id = d.hrid and e.rtmid = 11
                                left join rl_data_mapping f on f.rdmid = e.rdmid and f.rtmid = 11
                                join hotel_room g on g.hrid = d.hrid
                                left join rl_mapping_assign h on h.base_id = g.hcid and h.rtmid = 12
                                left join rl_data_mapping i on i.rdmid = h.rdmid and i.rtmid = 12
                                where $wherePeriode1
                                order by a.pbuid
                              )

                              union all 

                              (
                                select 2 as type,b.regpid,b.pid,b.current_bed_nr as bed_asal,null as bed_tujuan,c.sex,a.start_booked as tgl_awal,b.reg_date as tgl_regis,b.discharge_date,null as tgl_akhir,a.hrid,
                                      (case when date(a.start_booked) <> date(b.reg_date) then 't' else 'f' end) as pasien_transfer,b.reg_status,f.data_name as pelayanan,
                                      (case when b.reg_status = 'dead' AND c.sex = 'm' and (DATE_PART('day', AGE(DATE(b.discharge_date), DATE(b.reg_date))) * 24 + DATE_PART('hour', AGE(b.discharge_date, b.reg_date))) <= 48 then 't' else 'f' end) as mati_kurang_48_laki,
                                      (case when b.reg_status = 'dead' AND c.sex = 'm' and (DATE_PART('day', AGE(DATE(b.discharge_date), DATE(b.reg_date))) * 24 + DATE_PART('hour', AGE(b.discharge_date, b.reg_date))) > 48 then 't' else 'f' end) as mati_lebih_48_laki,
                                      (case when b.reg_status = 'dead' AND c.sex = 'f' and (DATE_PART('day', AGE(DATE(b.discharge_date), DATE(b.reg_date))) * 24 + DATE_PART('hour', AGE(b.discharge_date, b.reg_date))) <= 48 then 't' else 'f' end) as mati_kurang_48_perempuan,
                                      (case when b.reg_status = 'dead' AND c.sex = 'f' and (DATE_PART('day', AGE(DATE(b.discharge_date), DATE(b.reg_date))) * 24 + DATE_PART('hour', AGE(b.discharge_date, b.reg_date))) > 48 then 't' else 'f' end) as mati_lebih_48_perempuan,
                                      DATE_PART('day', AGE(coalesce(discharge_date,'now()'), reg_date)) AS lama_rawat,
                                      (NOW()::date - reg_date::date) AS hari_rawat,
                                      i.data_name as kelas_layanan
                                from hotel_bed a
                                join regpatient b on b.current_bed_nr = a.hbid
                                join person c on c.pid = b.pid 
                                left join rl_mapping_assign e on e.base_id = a.hrid and e.rtmid = 11
                                left join rl_data_mapping f on f.rdmid = e.rdmid and f.rtmid = 11
                                join hotel_room g on g.hrid = a.hrid
                                left join rl_mapping_assign h on h.base_id = g.hcid and h.rtmid = 12
                                left join rl_data_mapping i on i.rdmid = h.rdmid and i.rtmid = 12
                                where $wherePeriode2
                                  and b.is_discharged is not true
                              ) 
                            ) x
                            where x.pelayanan is not null and x.pelayanan <> ''
                            ORDER BY x.regpid,x.type");
    $i = 0;
    while (!$rs->EOF) {
        $dataRanap[$i++] = array_filter($rs->fields, function($key) {
            return !is_int($key);
        }, ARRAY_FILTER_USE_KEY);
        $rs->movenext();
    }
    $dataPelayanan = $base->dbQuery("SELECT a.data_name, STRING_AGG(b.base_id::text, ',') as hrid 
                                      FROM rl_data_mapping a 
                                      LEFT JOIN rl_mapping_assign b ON b.rdmid = a.rdmid 
                                      WHERE a.rtmid = 11 
                                      GROUP BY a.data_name, a.data_order 
                                      ORDER BY a.data_order");
    if ($dataPelayanan->EOF) 
    $tpl->assign('row',"<tr><td colspan='22'>".$base->getLang('Data tidak ditemukan Karena Data belum di Mapping')."</td></tr>"); 
    
    $arrPelayanan = [];
    while (!$dataPelayanan->EOF) {
        $hrid = explode(',', $dataPelayanan->fields['hrid']);
        $hrid = array_map('intval', $hrid);
        $arrPelayanan[$dataPelayanan->fields['data_name']] = $hrid;
        $dataPelayanan->movenext();
    }

    $no=1;
    $total_pasien_awal_bulan = $total_pasien_masuk = $total_pasien_pindahan = $total_pasien_dipindahkan = $total_pasien_keluar_hidup = 0;
    $total_pasien_mati_kurang_48_laki = $total_pasien_mati_lebih_48_laki = $total_pasien_mati_kurang_48_perempuan = $total_pasien_mati_lebih_48_perempuan = 0;
    $total_lama_rawat = $total_hari_rawat = $total_akhir_bulan = 0;
    $total_hari_rawat_vvip = $total_hari_rawat_vip = $total_hari_rawat_i = $total_hari_rawat_ii = $total_hari_rawat_iii = $total_hari_rawat_khusus = 0;
    foreach ($arrPelayanan as $pelayanan => $hrid) {
        $pasien_awal_bulan = $pasien_masuk = $pasien_pindahan = $pasien_dipindahkan = $pasien_keluar_hidup = 0;
        $pasien_mati_kurang_48_laki = $pasien_mati_lebih_48_laki = $pasien_mati_kurang_48_perempuan = $pasien_mati_lebih_48_perempuan = 0;
        $lama_rawat = $hari_rawat = 0;
        $hari_rawat_vvip = $hari_rawat_vip = $hari_rawat_i = $hari_rawat_ii = $hari_rawat_iii = $hari_rawat_khusus = 0;
        foreach ($dataRanap as $key => $data) {
            if (in_array($data['hrid'], $hrid)) {
                $tgl_awal_kamar = date('Y-m-d', strtotime($data['tgl_awal']));
                $tgl_regis = date('Y-m-d', strtotime($data['tgl_regis']));
                if(($tgl_awal_kamar == $tglAwal || $tgl_regis <= $tglAwal)){
                  $pasien_awal_bulan++;
                }

                //if($regpid != $data['regpid']){
                  if(date('m', strtotime($tgl_awal_kamar)) == $month || date('m', strtotime($tgl_regis)) == $month){
                    $pasien_masuk++;
                  }

                  if(strtolower($data['reg_status']) != 'dead' && $data['discharge_date'] != null && $data['discharge_date'] != ''){
                    $pasien_keluar_hidup++;
                  }

                  if($data['tipe'] == 1 && $data['tgl_akhir'] != $data['discharge_date']){
                    $pasien_dipindahkan++;
                  }

                  if($data['mati_kurang_48_laki'] == 't'){
                    $pasien_mati_kurang_48_laki++;
                  }

                  if($data['mati_lebih_48_laki'] == 't'){
                    $pasien_mati_lebih_48_laki++;
                  }

                  if($data['mati_kurang_48_perempuan'] == 't'){
                    $pasien_mati_kurang_48_perempuan++;
                  } 

                  if($data['mati_lebih_48_perempuan'] == 't'){
                    $pasien_mati_lebih_48_perempuan++;
                  }

                  // if($data['discharge_date'] != null && $data['discharge_date'] != ''){
                    $lama_rawat += $data['lama_rawat'];
                  // }

                  $hari_rawat += $data['hari_rawat'];

                  if($data['kelas_layanan'] == 'VVIP'){
                    $hari_rawat_vvip += $data['hari_rawat'];
                  }

                  if($data['kelas_layanan'] == 'VIP'){
                    $hari_rawat_vip += $data['hari_rawat'];
                  }

                  if($data['kelas_layanan'] == 'I'){
                    $hari_rawat_i += $data['hari_rawat'];
                  }

                  if($data['kelas_layanan'] == 'II'){
                    $hari_rawat_ii += $data['hari_rawat'];
                  }

                  if($data['kelas_layanan'] == 'III'){
                    $hari_rawat_iii += $data['hari_rawat'];
                  }

                  if($data['kelas_layanan'] == 'Kelas Khusus'){
                    $hari_rawat_khusus += $data['hari_rawat'];
                  }
                //}

                if($tgl_awal_kamar != $tgl_regis){
                  $pasien_pindahan++;
                }
            }
            $regpid = $data['regpid'];
        }

        $akhirBulan = ($pasien_awal_bulan + $pasien_masuk + $pasien_pindahan) - ($pasien_keluar_hidup + $pasien_mati_kurang_48_laki + $pasien_mati_lebih_48_laki + $pasien_mati_kurang_48_perempuan + $pasien_mati_lebih_48_perempuan + $pasien_dipindahkan);

        $tpl->assignDynamic('row', [
            'vno' => $no++,
            'vlayanan' => $pelayanan,
            'pasien_awal_bulan' => $pasien_awal_bulan,
            'pasien_masuk' => $pasien_masuk,
            'pasien_pindahan' => $pasien_pindahan,
            'pasien_dipindahkan' => $pasien_dipindahkan,
            'pasien_keluar_hidup' => $pasien_keluar_hidup,
            'pasien_mati_kurang_48_laki' => $pasien_mati_kurang_48_laki,
            'pasien_mati_lebih_48_laki' => $pasien_mati_lebih_48_laki,
            'pasien_mati_kurang_48_perempuan' => $pasien_mati_kurang_48_perempuan,
            'pasien_mati_lebih_48_perempuan' => $pasien_mati_lebih_48_perempuan,
            'jumlah_lama_rawat' => $lama_rawat,
            'pasien_akhir_bulan' => $akhirBulan,
            'jumlah_hari_perawatan' => $hari_rawat,
            'jumlah_hari_rawat_vvip' => $hari_rawat_vvip,
            'jumlah_hari_rawat_vip' => $hari_rawat_vip,
            'jumlah_hari_rawat_i' => $hari_rawat_i,
            'jumlah_hari_rawat_ii' => $hari_rawat_ii,
            'jumlah_hari_rawat_iii' => $hari_rawat_iii,
            'jumlah_hari_rawat_khusus' => $hari_rawat_khusus,
            'jumlah_alokasi_tt' => 0,
        ]);
        $tpl->parseConcatDynamic('row');

        $total_pasien_awal_bulan += $pasien_awal_bulan;
        $total_pasien_masuk += $pasien_masuk;
        $total_pasien_pindahan += $pasien_pindahan;
        $total_pasien_dipindahkan += $pasien_dipindahkan;
        $total_pasien_keluar_hidup += $pasien_keluar_hidup;
        $total_pasien_mati_kurang_48_laki += $pasien_mati_kurang_48_laki;
        $total_pasien_mati_lebih_48_laki += $pasien_mati_lebih_48_laki;
        $total_pasien_mati_kurang_48_perempuan += $pasien_mati_kurang_48_perempuan;
        $total_pasien_mati_lebih_48_perempuan += $pasien_mati_lebih_48_perempuan;
        $total_lama_rawat += $lama_rawat;
        $total_hari_rawat += $hari_rawat;
        $total_hari_rawat_vvip += $hari_rawat_vvip;
        $total_hari_rawat_vip += $hari_rawat_vip;
        $total_hari_rawat_i += $hari_rawat_i;
        $total_hari_rawat_ii += $hari_rawat_ii;
        $total_hari_rawat_iii += $hari_rawat_iii;
        $total_hari_rawat_khusus += $hari_rawat_khusus;
        $total_akhir_bulan += $akhirBulan;
    }

    $tpl->assign(array(
      'total_pasien_awal_bulan' => $total_pasien_awal_bulan,
      'total_pasien_masuk' => $total_pasien_masuk,
      'total_pasien_pindahan' => $total_pasien_pindahan,
      'total_pasien_dipindahkan' => $total_pasien_dipindahkan,
      'total_pasien_keluar_hidup' => $total_pasien_keluar_hidup,
      'total_pasien_mati_kurang_48_laki' => $total_pasien_mati_kurang_48_laki,
      'total_pasien_mati_lebih_48_laki' => $total_pasien_mati_lebih_48_laki,
      'total_pasien_mati_kurang_48_perempuan' => $total_pasien_mati_kurang_48_perempuan,
      'total_pasien_mati_lebih_48_perempuan' => $total_pasien_mati_lebih_48_perempuan,
      'total_lama_rawat' => $total_lama_rawat,
      'total_hari_rawat' => $total_hari_rawat,
      'total_hari_rawat_vvip' => $total_hari_rawat_vvip,
      'total_hari_rawat_vip' => $total_hari_rawat_vip,
      'total_hari_rawat_i' => $total_hari_rawat_i,
      'total_hari_rawat_ii' => $total_hari_rawat_ii,
      'total_hari_rawat_iii' => $total_hari_rawat_iii,
      'total_hari_rawat_khusus' => $total_hari_rawat_khusus,
      'total_akhir_bulan' => $total_akhir_bulan,
    ));

    $this->tpl = &$tpl;
  }
  
  function sub_rl_besar_kematian_penyakit_ranap($base){
    $tpl = $base->_get_tpl('rl_besar_kematian_penyakit_ranap.html');
    $yearNow = date('Y');
    $months = ['Januari','Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $ynow = $this->get_var('ryear',date('Y'));
    $ryear = '<select name="ryear" id="ryear" width="100%;">';

    for ($i=2015; $i <= $yearNow ; $i++) {
      $ryear .= '<option value="'.$i.'"> '.$i.' </option>';
    }

    $ryear .= "</select>";
    $rmonth = '<select name="rmonth" id="rmonth" style="width:100%;">';
    foreach ($months as $index => $month) {
        $rmonth .= '<option value="'.($index + 1).'">'.$month.'</option>';
    }
    $rmonth .= "</select>";


    $tpl->assign(array(
      'VMONTH' => $rmonth,
      'VTAHUN' => $ynow,
      'VCB_YEAR' => $ryear,
    ));
    $this->tpl = $tpl;
  }

  function sub_rl_rekap_kegiatan_pelayanan_rehabilitasi_medik($base){
    $xls = $this->get_var('xls','','txt');
    
    if($xls == 't'){
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename=Rekapitulasi_Kegiatan_Pelayanan_Rehab_Medik.xls');
      $tpl = $base->_get_tpl('rl_rekap_kegiatan_pelayanan_rehabilitasi_medik_xls.html');
    }else{
      $tpl = $base->_get_tpl('rl_rekap_kegiatan_pelayanan_rehabilitasi_medik.html');
    }
    $yearNow = date('Y');
    $months = ['Januari','Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $ynow = $this->get_var('ryear',date('Y'));
    $ryear = '<select name="ryear" id="ryear" width="100%;">';

    $tpl->defineDynamicBlock('row');

    for ($i=2015; $i <= $yearNow ; $i++) {
      $sel = '';
      if($i == $ynow){
        $sel = 'selected';
      }
      $ryear .= '<option value="'.$i.'" '.$sel.'> '.$i.' </option>';
    }

    $ryear .= "</select>";
    $rmonth = '<select name="rmonth" id="rmonth" style="width:100%;">';
    foreach ($months as $index => $month) {
        $rmonth .= '<option value="'.($index + 1).'">'.$month.'</option>';
    }
    $rmonth .= "</select>";
    $tpl->assign(array(
      'VMONTH' => $rmonth,
      'VTAHUN' => $ynow,
      'VCB_YEAR' => $ryear,
    ));

    
    $tgl1 = $ynow."-01-01";
    $tgl2 = ($ynow+1)."-01-01";

    $rs = $base->dbQuery("SELECT 
                                d.data_name as param, 
                                d.is_header,
                                SUM(CASE 
                                        WHEN a.tgl_tindakan >= '".$tgl1."' AND a.tgl_tindakan < '".$tgl2."' 
                                        THEN a.jumlah 
                                        ELSE 0 
                                    END) as jml
                            FROM rl_data_mapping d
                            LEFT JOIN rl_mapping_assign c ON d.rdmid = c.rdmid AND c.rtmid = 3
                            LEFT JOIN poly_tdk_list_sub b ON c.base_id = b.ptlsid 
                            LEFT JOIN patient_tindakan a ON b.ptiid = a.ptiid
			                      left join poly_tdk_sub g on g.ptsid = b.ptsid
                            left join regpatient e on e.regpid = a.regpid and g.did = e.current_dept_nr
                            WHERE d.rtmid = 3
                            GROUP BY d.data_name,d.is_header,d.data_order,d.parent_id,d.rdmid
                            ORDER BY 
                              COALESCE(d.parent_id, d.rdmid),
                              CASE WHEN d.is_header THEN d.data_order ELSE 999 END,
                              d.parent_id,
                              d.data_order");

    if ($rs->EOF){
      $tpl->assign('row',"<tr><td colspan='3'>".$base->getLang('Data tidak ditemukan')."</td></tr>"); 
    }

    $no = 1;          // nomor header
    $no2 = 1;         // nomor anak
    $total = 0;       // grand total
    $rows = [];       // simpan semua row sementara
    $subtotal = 0;    // subtotal per header
    $currentHeaderIndex = null; // index row header di array

    while (!$rs->EOF) {
        $isHeader = ($rs->fields['is_header'] == 't');
        $jml = (float)$rs->fields['jml'];

        if ($isHeader) {
            if ($currentHeaderIndex !== null) {
                $rows[$currentHeaderIndex]['vjml'] = $subtotal;
            }

            $currentHeaderIndex = count($rows);
            $rows[] = [
                'vno'        => $no++,
                'class_head' => 'bg-color-bluelight fw-bold',
                'vparam'     => $rs->fields['param'],
                'vjml'       => 0 // sementara 0, nanti diupdate
            ];

            $no2 = 1;
            $subtotal = 0;

        } else {
            // Anak
            $rows[] = [
                'vno'        => ($no - 1) . "." . $no2++,
                'class_head' => '',
                'vparam'     => $rs->fields['param'],
                'vjml'       => $jml
            ];

            $subtotal += $jml;
            $total += $jml;
        }

        $rs->MoveNext();
    }

      if ($currentHeaderIndex !== null) {
          $rows[$currentHeaderIndex]['vjml'] = $subtotal;
      }

      foreach ($rows as $row) {
          $tpl->assignDynamic('row', $row);
          $tpl->parseConcatDynamic('row');
      }


    $tpl->assign('vtotal',$total); 

    $this->tpl = $tpl;
  }

  function sub_rekap_rawat_darurat($base)
  {
      $xls = $this->get_var('xls','','txt');
      if($xls){
        header('content-type: application/vnd.ms-excel');
        header('Content-Disposition: attachment; filename=REKAPITULASI_KEGIATAN_PELAYANAN_RAWAT_DARURAT.xls');
        $tpl = $base->_get_tpl("rl_63_rekap_rawat_darurat_xls.html");
      }else{
        $tpl = $base->_get_tpl("rl_63_rekap_rawat_darurat.html");
      }
      $month = $this->get_var('month', '', 'int');
      $year = $this->get_var('year', date('Y'), 'int');

      $addSql = '';
      if ($month) {
          $addSql .= "AND DATE_PART('month', b.reg_date) = '".$month."'";
      }

      //alasan regis IGD ada di halaman igd notes
      $reasons = [
          7 => 'kecelakaan_darat',
          8 => 'kecelakaan_air',
          9 => 'kecelakaan_udara',
          10 => 'bedah_lain',
          11 => 'kekerasan_perempuan',
          12 => 'kekerasan_anak',
          13 => 'kekerasan_lain',
          14 => 'nonbedah_lain',
          15 => 'bidan',
          16 => 'psikiatri',
          17 => 'bayi',
          18 => 'anak',
          19 => 'geriatri'
      ];

      $counts = [];
      foreach ($reasons as $reason => $label) {
          $counts[] = "COUNT(CASE WHEN a.reg_reason = $reason AND b.referrer_dr = 'Keinginan Sendiri' THEN 1 END) AS non_rujukan_$label";
          $counts[] = "COUNT(CASE WHEN a.reg_reason = $reason AND b.referrer_dr <> 'Keinginan Sendiri' THEN 1 END) AS rujukan_$label";
          $counts[] = "COUNT(CASE WHEN a.reg_reason = $reason AND a.reg_status='dead' AND a.js_kematian is null AND c.sex = 'm' THEN 1 END) AS mati_{$label}_laki";
          $counts[] = "COUNT(CASE WHEN a.reg_reason = $reason AND a.reg_status='dead' AND a.js_kematian is null AND c.sex = 'f' THEN 1 END) AS mati_{$label}_perempuan";
          $counts[] = "COUNT(CASE WHEN a.reg_reason = $reason AND a.js_kematian='doa' AND c.sex = 'm' THEN 1 END) AS doa_{$label}_laki";
          $counts[] = "COUNT(CASE WHEN a.reg_reason = $reason AND a.js_kematian='doa' AND c.sex = 'f' THEN 1 END) AS doa_{$label}_perempuan";
          $counts[] = "COUNT(CASE WHEN a.reg_reason = $reason AND a.reg_status='rujuk' THEN 1 END) AS dirujuk_$label";
          $counts[] = "COUNT(CASE WHEN a.reg_reason = $reason AND a.reg_status='inpatient' THEN 1 END) AS ranap_$label";
          $counts[] = "COUNT(CASE WHEN a.reg_reason = $reason AND (a.reg_status='sembuh' OR a.reg_status='pulang_paksa') THEN 1 END) AS sembuh_$label";
          $counts[] = "COUNT(CASE WHEN a.reg_reason = $reason AND lower(a.emg_type) = 'false emergency' THEN 1 END) AS false_emergency_$label";
          $counts[] = "COUNT(CASE WHEN a.reg_reason = $reason AND a.patient_luka is true AND c.sex = 'm' THEN 1 END) AS luka_{$label}_laki";
          $counts[] = "COUNT(CASE WHEN a.reg_reason = $reason AND a.patient_luka is true AND c.sex = 'f' THEN 1 END) AS luka_{$label}_perempuan";
      }

      $sql = "SELECT " . implode(", ", $counts) . " FROM igd_notes a 
              JOIN regpatient b ON a.regpid = b.regpid
              JOIN person c ON c.pid = b.pid
              WHERE DATE_PART('year', b.reg_date) = '".$year."'
              $addSql";

      $rs = $base->dbQuery($sql);

      $dp = new dateparse;

      $total_rujukan = 0;
      $total_non_rujukan = 0;
      $total_dirujuk = 0;
      $total_ranap = 0;
      $total_sembuh = 0;
      $total_false_emergency = 0;
      $total_mati_laki = 0;
      $total_mati_perempuan = 0;
      $total_doa_laki = 0;
      $total_doa_perempuan = 0;
      $total_luka_laki = 0;
      $total_luka_perempuan = 0;
      $tot_bedah_rujuk = $tot_bedah_nonrujuk = $tot_bedah_rawat = $tot_bedah_dirujuk = $tot_bedah_pulang = $tot_bedah_mati_laki = $tot_bedah_mati_perempuan = $tot_bedah_doa_laki = $tot_bedah_doa_perempuan = $tot_bedah_luka_laki = $tot_bedah_luka_perempuan = $tot_bedah_false = 0;
      $tot_nonbedah_rujuk = $tot_nonbedah_nonrujuk = $tot_nonbedah_rawat = $tot_nonbedah_dirujuk = $tot_nonbedah_pulang = $tot_nonbedah_mati_laki = $tot_nonbedah_mati_perempuan = $tot_nonbedah_doa_laki = $tot_nonbedah_doa_perempuan = $tot_nonbedah_luka_laki = $tot_nonbedah_luka_perempuan = $tot_nonbedah_false = 0;

      $arrBedah = [7,8,9,10];
      $arrNonBedah = [11,12,13,14];

      foreach ($reasons as $reason => $label) {
          if(in_array($reason,$arrBedah)){
            $tot_bedah_rujuk += $rs->fields["rujukan_$label"];
            $tot_bedah_nonrujuk += $rs->fields["non_rujukan_$label"];
            $tot_bedah_rawat += $rs->fields["ranap_$label"];
            $tot_bedah_dirujuk += $rs->fields["dirujuk_$label"];
            $tot_bedah_pulang += $rs->fields["sembuh_$label"];
            $tot_bedah_mati_laki += $rs->fields["mati_{$label}_laki"];
            $tot_bedah_mati_perempuan += $rs->fields["mati_{$label}_perempuan"];
            $tot_bedah_doa_laki += $rs->fields["doa_{$label}_laki"];
            $tot_bedah_doa_perempuan += $rs->fields["doa_{$label}_perempuan"];
            $tot_bedah_luka_laki += $rs->fields["luka_{$label}_laki"];
            $tot_bedah_luka_perempuan += $rs->fields["luka_{$label}_perempuan"];
            $tot_bedah_false += $rs->fields["false_emergency_$label"];
          }

          if(in_array($reason,$arrNonBedah)){
            $tot_nonbedah_rujuk += $rs->fields["rujukan_$label"];
            $tot_nonbedah_nonrujuk += $rs->fields["non_rujukan_$label"];
            $tot_nonbedah_rawat += $rs->fields["ranap_$label"];
            $tot_nonbedah_dirujuk += $rs->fields["dirujuk_$label"];
            $tot_nonbedah_pulang += $rs->fields["sembuh_$label"];
            $tot_nonbedah_mati_laki += $rs->fields["mati_{$label}_laki"];
            $tot_nonbedah_mati_perempuan += $rs->fields["mati_{$label}_perempuan"];
            $tot_nonbedah_doa_laki += $rs->fields["doa_{$label}_laki"];
            $tot_nonbedah_doa_perempuan += $rs->fields["doa_{$label}_perempuan"];
            $tot_nonbedah_luka_laki += $rs->fields["luka_{$label}_laki"];
            $tot_nonbedah_luka_perempuan += $rs->fields["luka_{$label}_perempuan"];
            $tot_nonbedah_false += $rs->fields["false_emergency_$label"];
          }

          $total_rujukan += $rs->fields["rujukan_$label"];
          $total_non_rujukan += $rs->fields["non_rujukan_$label"];
          $total_dirujuk += $rs->fields["dirujuk_$label"];
          $total_ranap += $rs->fields["ranap_$label"];
          $total_sembuh += $rs->fields["sembuh_$label"];
          $total_false_emergency += $rs->fields["false_emergency_$label"];
          $total_mati_laki += $rs->fields["mati_{$label}_laki"];
          $total_mati_perempuan += $rs->fields["mati_{$label}_perempuan"];
          $total_doa_laki += $rs->fields["doa_{$label}_laki"];
          $total_doa_perempuan += $rs->fields["doa_{$label}_perempuan"];
          $total_luka_laki += $rs->fields["luka_{$label}_laki"];
          $total_luka_perempuan += $rs->fields["luka_{$label}_perempuan"];
      }

      $arrmonths = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
      $tpl->assign([
          'CB_MONTH' => $dp->get_combo_option_month_long_ina($month),
          'CB_YEAR' => $dp->get_combo_option_year($year, date('Y') - 10, date('Y')),
          'SID' => MYSID,
          'bulan' => $arrmonths[$month - 1],
          'tahun' => $year,
          'total_rujukan' => $total_rujukan,
          'total_non_rujukan' => $total_non_rujukan,
          'total_dirujuk' => $total_dirujuk,
          'total_ranap' => $total_ranap,
          'total_sembuh' => $total_sembuh,
          'total_false_emergency' => $total_false_emergency,
          'total_mati_laki' => $total_mati_laki,
          'total_mati_perempuan' => $total_mati_perempuan,
          'total_doa_laki' => $total_doa_laki,
          'total_doa_perempuan' => $total_doa_perempuan,
          'total_luka_laki' => $total_luka_laki,
          'total_luka_perempuan' => $total_luka_perempuan,

          'tot_bedah_rujuk' => $tot_bedah_rujuk,
          'tot_bedah_nonrujuk' => $tot_bedah_nonrujuk,
          'tot_bedah_rawat' => $tot_bedah_rawat,
          'tot_bedah_dirujuk' => $tot_bedah_dirujuk,
          'tot_bedah_pulang' => $tot_bedah_pulang,
          'tot_bedah_mati_laki' => $tot_bedah_mati_laki,
          'tot_bedah_mati_perempuan' => $tot_bedah_mati_perempuan,
          'tot_bedah_doa_laki' => $tot_bedah_doa_laki,
          'tot_bedah_doa_perempuan' => $tot_bedah_doa_perempuan,
          'tot_bedah_luka_laki' => $tot_bedah_luka_laki,
          'tot_bedah_luka_perempuan' => $tot_bedah_luka_perempuan,
          'tot_bedah_false' => $tot_bedah_false,
          
          'tot_nonbedah_rujuk' => $tot_nonbedah_rujuk,
          'tot_nonbedah_nonrujuk' => $tot_nonbedah_nonrujuk,
          'tot_nonbedah_rawat' => $tot_nonbedah_rawat,
          'tot_nonbedah_dirujuk' => $tot_nonbedah_dirujuk,
          'tot_nonbedah_pulang' => $tot_nonbedah_pulang,
          'tot_nonbedah_mati_laki' => $tot_nonbedah_mati_laki,
          'tot_nonbedah_mati_perempuan' => $tot_nonbedah_mati_perempuan,
          'tot_nonbedah_doa_laki' => $tot_nonbedah_doa_laki,
          'tot_nonbedah_doa_perempuan' => $tot_nonbedah_doa_perempuan,
          'tot_nonbedah_luka_laki' => $tot_nonbedah_luka_laki,
          'tot_nonbedah_luka_perempuan' => $tot_nonbedah_luka_perempuan,
          'tot_nonbedah_false' => $tot_nonbedah_false,
      ]);

      foreach ($reasons as $reason => $label) {
          $tpl->assign([
              "non_rujukan_$label" => $rs->fields["non_rujukan_$label"],
              "rujukan_$label" => $rs->fields["rujukan_$label"],
              "mati_{$label}_laki" => $rs->fields["mati_{$label}_laki"],
              "mati_{$label}_perempuan" => $rs->fields["mati_{$label}_perempuan"],
              "doa_{$label}_laki" => $rs->fields["doa_{$label}_laki"],
              "doa_{$label}_perempuan" => $rs->fields["doa_{$label}_perempuan"],
              "dirujuk_$label" => $rs->fields["dirujuk_$label"],
              "ranap_$label" => $rs->fields["ranap_$label"],
              "sembuh_$label" => $rs->fields["sembuh_$label"],
              "false_emergency_$label" => $rs->fields["false_emergency_$label"],
              "luka_{$label}_laki" => $rs->fields["luka_{$label}_laki"],
              "luka_{$label}_perempuan" => $rs->fields["luka_{$label}_perempuan"],
          ]);
      }

      $this->tpl = &$tpl;
  }

  function sub_rl_rekap_kegiatan_pelayanan_radiologi($base){
    $base->dbsetMode(ADODB_FETCH_ASSOC);

    $xls = $this->get_var('xls','','txt');
    if($xls){
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename=Rekapitulasi_Kegiatan_Pelayanan_Radiologi.xls');
      $tpl = $base->_get_tpl('rl_rekap_kegiatan_pelayanan_radiologi_xls.html');
    }else{
      $tpl = $base->_get_tpl('rl_rekap_kegiatan_pelayanan_radiologi.html');
    }

    $month = $this->get_var('month', '', 'int');
    $year = $this->get_var('year', date('Y'), 'int');

    $dp = new dateparse;

    $sql_where = '';
    if ($month) $sql_where .= " AND EXTRACT(MONTH FROM aa.tgl_order) = $month ";
    if ($year) $sql_where .= " AND EXTRACT(YEAR FROM aa.tgl_order) = $year ";
    $sql = "SELECT a.rdmid, a.data_name, a.parent_id, a.is_header, a.data_order, COUNT(c.rsid) AS count_data
                  FROM rl_data_mapping a
                  LEFT JOIN rl_mapping_assign b ON (a.rdmid = b.rdmid)
                  LEFT JOIN (
                    SELECT aa.rsid, cc.jenis_periksa
                    FROM radiologi_order aa
                    JOIN radiologi_order_mst bb ON (aa.romid = bb.romid)
                    JOIN radiologi_setup cc ON (cc.rsid = aa.rsid)
                    WHERE bb.is_valid IS TRUE
                    {$sql_where}
                  ) AS c ON (b.base_id = c.rsid)
                  WHERE a.rtmid = 2
                  GROUP BY a.rdmid
                  ORDER BY a.parent_id ASC NULLS FIRST, a.data_order";

    $datas = $base->db->getAll($sql);
    $data_header = [];
    $data_child = []; 
    foreach ($datas as $data) {
      if ( is_null($data['parent_id']) ) $data_header[] = $data;
      else $data_child[$data['parent_id']][] = $data;
    }

    $headerTpl = $tpl->defineDynamicBlock('header');
    $childTpl = $headerTpl->defineDynamicBlock('child');

    $total = 0;
    foreach ($data_header as $header) {
      $h_sub_total = 0;

      foreach ($data_child[$header['rdmid']] as $child) {
        $headerTpl->assignDynamic('child', [
          'C_NO' => $child['data_order'],
          'C_NAME' => $child['data_name'],
          'C_SUM' => $child['count_data'],
        ]);

        $h_sub_total = $h_sub_total + intval($child['count_data']);
        $total = $total + intval($child['count_data']);
        $headerTpl->parseConcatDynamic('child');
      }

      $tpl->assignDynamic('header', [
        'H_NO' => $header['data_order'],
        'H_NAME' => $header['data_name'],
        'H_SUM' => $h_sub_total,
      ]);

      $tpl->parseConcatDynamic('header');
      $childTpl->emptyparsedpage();
    }

    $tpl->assign(array(
      'MONTH' => $dp->monthnamelong[$month],
      'YEAR' => $year,
      'CB_MONTH' => $dp->get_combo_option_month_long_ina($month),
      'CB_YEAR' => $dp->get_combo_option_year($year, date('Y')-10, date('Y')),
      'VTOTAL' => $total,
      'SID' => MYSID,
    ));
    $this->tpl = $tpl;
  }

  function sub_rl_rekap_kegiatan_pelayanan_rujukan($base){
    $base->dbsetMode(ADODB_FETCH_ASSOC);

    $xls = $this->get_var('xls','','txt');
    if($xls){
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename=Rekapitulasi_Kegiatan_Pelayanan_Rujukan.xls');
      $tpl = $base->_get_tpl('rl_rekap_kegiatan_pelayanan_rujukan_xls.html');
    }else{
      $tpl = $base->_get_tpl('rl_rekap_kegiatan_pelayanan_rujukan.html');
    }
    
    $month = $this->get_var('month', '', 'int');
    $year = $this->get_var('year', date('Y'), 'int');

    $dp = new dateparse;

    $sql = "SELECT a.rdmid, a.data_name, a.parent_id, a.is_header, a.data_order
            , 0 AS rujukan_puskesmas
            , 0 AS rujukan_rs
            , 0 AS rujukan_lain
            , 0 AS rujukan_dikembalikan_puskesmas
            , 0 AS rujukan_dikembalikan_rs
            , 0 AS rujukan_dikembalikan_lain
            , 0 AS pasien_rujukan_keluar_rujuk
            , 0 AS pasien_mandiri_keluar_rujuk
            , 0 AS terima_kembali_keluar_rujuk
            FROM rl_data_mapping a
            LEFT JOIN rl_mapping_assign b ON (a.rdmid = b.rdmid)
            WHERE a.rtmid = 10
            GROUP BY a.rdmid
            ORDER BY a.data_order";

    $table = $base->db->getAssoc($sql);

    $sql_where = '';
    if ($month) $sql_where .= " AND EXTRACT(MONTH FROM a.reg_date) = $month ";
    if ($year) $sql_where .= " AND EXTRACT(YEAR FROM a.reg_date) = $year ";
    $sql = "SELECT b.rdmid, a.current_dept_nr, a.regpid
            , a.referrer_dr
            , a.rdid
            , a.reg_status
            , a.is_discharged
            , a.diterima_kembali
            , a.keterangan_rujuk
            FROM regpatient a
            JOIN rl_mapping_assign b ON (b.base_id = a.current_dept_nr)
            WHERE b.rtmid = 10
            $sql_where";
            
    $datas = $base->db->getAll($sql);

    foreach ($datas as $data) {
      $table_key = $data['rdmid']; 
      $data['keterangan_rujuk'] = unserialize($data['keterangan_rujuk']);

      // BEGIN rujukan masuk diterima dari
      if ($data['referrer_dr'] == 'Dari Luar' && $data['rdid'] == 3) {
        $table[$table_key]['rujukan_puskesmas']++;
      }

      if ($data['referrer_dr'] == 'Dari Luar' && $data['rdid'] == 1) {
        $table[$table_key]['rujukan_rs']++;
      }

      if ($data['referrer_dr'] == 'Faskes BPJS' || !in_array($data['rdid'], [1,3])) {
        $table[$table_key]['rujukan_lain']++;
      }
      // END rujukan masuk diterima dari

      // BEGIN rujukan masuk dikembalikan ke
      // id_luar => 1 = RUMAH SAKIT, 2 = RUMAH SAKIT BERSALIN, 3 = PUSKESMAS, 4 = KLINIK, 5 = DOKTER LUAR, 6 = BIDAN, 7 = AGENT ASURANSI / LAIN-LAIN
      if ($data['reg_status'] == 'rujuk_dikembalikan' && $data['keterangan_rujuk']['id_luar'] == 3) {
        $table[$table_key]['rujukan_dikembalikan_puskesmas']++;
      }

      if ($data['reg_status'] == 'rujuk_dikembalikan' && $data['keterangan_rujuk']['id_luar'] == 1) {
        $table[$table_key]['rujukan_dikembalikan_rs']++;
      }

      if ($data['reg_status'] == 'rujuk_dikembalikan' && !in_array($data['keterangan_rujuk']['id_luar'], [1,3])) {
        $table[$table_key]['rujukan_dikembalikan_lain']++;
      }
      // END rujukan masuk dikembalikan ke

      // BEGIN dirujuk keluar
      if (!in_array($data['referrer_dr'], ['Inisiatif Sendiri', 'Keinginan Sendiri']) && !is_null($data['referrer_dr']) && $data['reg_status'] == 'rujuk' && $data['is_discharged'] == 't') {
        $table[$table_key]['pasien_rujukan_keluar_rujuk']++;
      }

      if (in_array($data['referrer_dr'], [null, 'Inisiatif Sendiri', 'Keinginan Sendiri']) && $data['reg_status'] == 'rujuk' && $data['is_discharged'] == 't') {
        $table[$table_key]['pasien_mandiri_keluar_rujuk']++;
      }

      if ($data['diterima_kembali'] == 't') {
        $table[$table_key]['terima_kembali_keluar_rujuk']++;
      }
      // END dirujuk keluar
    }

    $tpl->defineDynamicBlock('row');

    $total_1 = 0;
    $total_2 = 0;
    $total_3 = 0;
    $total_4 = 0;
    $total_5 = 0;
    $total_6 = 0;
    $total_7 = 0;
    $total_8 = 0;
    $total_9 = 0;
    $total_10 = 0;
    $total_11 = 0;
    $total_12 = 0;
    foreach ($table as $data) {
      $total_rujuk_masuk = intval($data['rujukan_puskesmas']) + intval($data['rujukan_rs']) + intval($data['rujukan_lain']);
      $total_rujuk_masuk_dikembalikan = intval($data['rujukan_dikembalikan_puskesmas']) + intval($data['rujukan_dikembalikan_rs']) + intval($data['rujukan_dikembalikan_lain']);
      $total_dirujuk_keluar = intval($data['pasien_mandiri_keluar_rujuk']) + intval($data['pasien_rujukan_keluar_rujuk']);
      
      $tpl->assignDynamic('row', [
        'VNO' => $data['data_order'],
        'VNAME' => $data['data_name'],
        'VDATA_1' => $data['rujukan_puskesmas'],
        'VDATA_2' => $data['rujukan_rs'],
        'VDATA_3' => $data['rujukan_lain'],
        'VDATA_4' => $total_rujuk_masuk,
        'VDATA_5' => $data['rujukan_dikembalikan_puskesmas'],
        'VDATA_6' => $data['rujukan_dikembalikan_rs'],
        'VDATA_7' => $data['rujukan_dikembalikan_lain'],
        'VDATA_8' => $total_rujuk_masuk_dikembalikan,
        'VDATA_9' => $data['pasien_rujukan_keluar_rujuk'],
        'VDATA_10' => $data['pasien_mandiri_keluar_rujuk'],
        'VDATA_11' => $total_dirujuk_keluar,
        'VDATA_12' => $data['terima_kembali_keluar_rujuk'],
      ]);

      $total_1 += intval($data['rujukan_puskesmas']);
      $total_2 += intval($data['rujukan_rs']);
      $total_3 += intval($data['rujukan_lain']);
      $total_4 += $total_rujuk_masuk;
      $total_5 += intval($data['rujukan_dikembalikan_puskesmas']);
      $total_6 += intval($data['rujukan_dikembalikan_rs']);
      $total_7 += intval($data['rujukan_dikembalikan_lain']);
      $total_8 += $total_rujuk_masuk_dikembalikan;
      $total_9 += intval($data['pasien_rujukan_keluar_rujuk']);
      $total_10 += intval($data['pasien_mandiri_keluar_rujuk']);
      $total_11 += $total_dirujuk_keluar;
      $total_12 += intval($data['terima_kembali_keluar_rujuk']);

      $tpl->parseConcatDynamic('row');
    }

    $tpl->assign(array(
      'MONTH' => $dp->monthnamelong[$month],
      'YEAR' => $year,
      'CB_MONTH' => $dp->get_combo_option_month_long_ina($month),
      'CB_YEAR' => $dp->get_combo_option_year($year, date('Y')-10, date('Y')),
      'VTOTAL_1' => $total_1,
      'VTOTAL_2' => $total_2,
      'VTOTAL_3' => $total_3,
      'VTOTAL_4' => $total_4,
      'VTOTAL_5' => $total_5,
      'VTOTAL_6' => $total_6,
      'VTOTAL_7' => $total_7,
      'VTOTAL_8' => $total_8,
      'VTOTAL_9' => $total_9,
      'VTOTAL_10' => $total_10,
      'VTOTAL_11' => $total_11,
      'VTOTAL_12' => $total_12,
      'SID' => MYSID,
    ));
    $this->tpl = $tpl;
  }
  
}
