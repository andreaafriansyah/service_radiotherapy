<?php

    # load class patient
    require_once('../../patient.php');

    class medication_chart extends patient
    {

        function __construct (&$base)
        {
            parent::__construct($base);
        }

        function run (&$base)
        {
            $submenu = $this->get_var('cmd');
            if (method_exists($this, "sub_$submenu") && (!eregi('run', $submenu)))
            {
                $func = "sub_$submenu";
                $this->$func($base);
            }
            else
                $this->index($base);
        }

        function index (&$base)/*{{{*/
        {
            loadclass('dateparse');
            $jwt = create_token();
            //check_login($base);
        //     if ($this->S['userdata']->pid == 1) $base->db->debug = true;

            $tpl = $base->_get_tpl('modules/patient/patient_medication/medication_chart/medication_chart.html');
            $pid = $this->get_var('pid');
            $regnum = $this->get_var('regnum');
            $regpid = intval($this->get_var('regpid'));
            $mdl = $this->get_var('mdl', 'Bill');
            $back = $this->get_var('back', '');
            $realpath = $base->kcfg['relpath'] . 'templates/' . $_SESSION['template'];
            $mode = $this->get_var('mode');

            $tpl->assign(array(
                'RELPATH'           => $realpath,
                'PROFILE_HEADER'    => _getProfilePasientHeader ($base, $pid, $regnum, $jwt, $regpid),
                'NAV'               => _getNav($base, $pid, $regnum, $jwt, $regpid),
                'PID'               => $pid,
                'REGNUM'            => $regnum,
                'REGPID'            => $regpid,
                'RND'               => rand(100,100000),
                'MDL'               => $mdl,
                'BACK'              => $back,
                'MRNUMBER'          => $pid,

            ));

            //print_r($_GET);

            # set javascript variable
            echo "<script>
                    var _PATH = '".$realpath."';
                    var _JWT = '".$jwt."';
                    var _PID = '".$pid."';
                    var _REGNUM = '".$regnum."';
                    var _REGPID = '".$regpid."';
                    var _MDL = '".$mdl."';
                    var _ISBACK = '".$back."';
                    var _SID = '".MYSID."';
                </script>";

            //start custom
            $tpl->defineDynamicBlock(array('row','rowtop','rowhari','rowjam'));


            $sql = "SELECT * FROM catatan_pemberian_obat_sendiri WHERE regpid=$regpid";
            $rsp = $base->dbquery($sql);
            $obtsendiri = '';
            while (!$rsp->EOF)
            {
              $obtsendiri .= "<div mydelid='{$rsp->fields['cposid']}'><i><b>{$rsp->fields['nama_brg']}</b></i> &nbsp; <i class='fa fa-trash' myid='{$rsp->fields['cposid']}'></i></br></div>";
              $rsp->moveNext();
            }
            $tpl->Assign('PATOBAT', $obtsendiri);

            if ($mode == 'outstanding')
            {
              //$addsql0 = " AND (DATE(DATE(t.tgl_resep)+(interval '1 day')) > DATE(NOW())) ";
            }


            //cari transaki real yg sudah ada
            $sql = "SELECT tr.kode_brg, sum(tr.banyak) as diberi0 , DATE(t.tgl_resep) AS tgl, MAX(to_char(t.tanggal,'DD-MM-YYYY HH24:MI')) AS waktu, 
              MAX(t.no_resep) AS no_resep
              ,(SELECT MAX(dosis_udd) FROM transaksi_daily_d aa, transaksi_daily bb WHERE aa.kode_trans=bb.kode_trans AND bb.kode_trans=t.kode_trans_daily AND aa.kode_brg=tr.kode_brg) AS dosis_udd
              ,(SELECT MAX(jumlah_udd) FROM transaksi_daily_d aa, transaksi_daily bb WHERE aa.kode_trans=bb.kode_trans AND bb.kode_trans=t.kode_trans_daily AND aa.kode_brg=tr.kode_brg) AS jumlah_udd
              ,(SELECT MAX(aa.jam_mulai) FROM transaksi_daily_d aa, transaksi_daily bb WHERE aa.kode_trans=bb.kode_trans AND bb.kode_trans=t.kode_trans_daily AND aa.kode_brg=tr.kode_brg) AS jam_mulai
              ,(SELECT MAX(upper(aa.satuan_dosis)) FROM transaksi_daily_d aa, transaksi_daily bb WHERE aa.kode_trans=bb.kode_trans AND bb.kode_trans=t.kode_trans_daily AND aa.kode_brg=tr.kode_brg) AS satuan_dosis
              ,(SELECT MAX(aa.jumlah_udd*(aa.duration::integer)) FROM transaksi_daily_d aa, transaksi_daily bb WHERE aa.kode_trans=bb.kode_trans AND bb.kode_trans=t.kode_trans_daily AND aa.kode_brg=tr.kode_brg) AS banyak_udd
              ,(SELECT MAX(aa.banyak) FROM transaksi_daily_d aa, transaksi_daily bb WHERE aa.kode_trans=bb.kode_trans AND bb.kode_trans=t.kode_trans_daily AND aa.kode_brg=tr.kode_brg) AS banyak
              ,(SELECT (aa.is_tipe_udd) FROM transaksi_daily_d aa, transaksi_daily bb WHERE aa.kode_trans=bb.kode_trans AND bb.kode_trans=t.kode_trans_daily AND aa.kode_brg=tr.kode_brg LIMIT 1) AS is_tipe_udd
              ,(SELECT (aa.duration) FROM transaksi_daily_d aa, transaksi_daily bb WHERE aa.kode_trans=bb.kode_trans AND bb.kode_trans=t.kode_trans_daily AND aa.kode_brg=tr.kode_brg LIMIT 1) AS duration
              ,(COALESCE(''||t.kode_trans_daily::text, 'real_'||t.kode_trans)) AS kode_trans_daily
              ,tr.signa, tr.nama_barang,upper(tr.kode_satuan) AS kode_satuan
              ,sum(tr.banyak)-COALESCE((SELECT SUM(rt.vol) FROM gl_transdetail rt
                WHERE gttid = 55 AND reff_date IS NOT NULL AND other_reff_code IS NOT NULL
                AND kode_brg IS NOT NULL AND vol IS NOT NULL AND gttid_type = 1
                AND rt.kode_brg=tr.kode_brg AND rt.other_reff_code=t.no_resep),0) AS diberi
              FROM transaksi t INNER JOIN transaksi_d tr ON (t.kode_trans=tr.kode_trans) INNER JOIN mst_barang mb ON mb.kode_brg = tr.kode_brg AND mb.kel_brg IN ('OBAT')
              WHERE t.noreg=$regpid 
              GROUP BY tr.kode_brg, DATE(t.tgl_resep), dosis_udd , (COALESCE(''||t.kode_trans_daily::text, 'real_'||tr.kode_trans::text)), t.kode_trans_daily, tr.signa, tr.nama_barang, t.kode_trans, tr.kode_satuan
              ";

            //echo "<pre>$sql</pre>";
            $rsr = $base->dbquery($sql);
            $arr_real = array();
            $diberikan = array();
            $total_disiapkan_apotek = array();
            while (!$rsr->EOF)
            {
              //special case: kalau non udd make hack spy ga bikin coding baru
              if ($rsr->fields['is_tipe_udd']=='f')
              {
                $signaxx = explode('dd', strtolower($rsr->fields['signa']));
                $rsr->fields['banyak_udd'] = $rsr->fields['banyak'];
                $rsr->fields['jumlah_udd'] = $signaxx[0];
                $rsr->fields['dosis_udd'] = $signaxx[1];
                //$rsr->fields['banyak'] = $signaxx[1];
              }


              $total_disiapkan_apotek[$rsr->fields['kode_trans_daily']][$rsr->fields['kode_brg']] += $rsr->fields['diberi'];
              $no_udd = false;
              $kali = 1;
              if (floatval($rsr->fields['dosis_udd']) != 0)
              {
                $kali = $rsr->fields['diberi'] / $rsr->fields['dosis_udd'];
              }
              if($rsr->fields['jumlah_udd']=='')// real trans tanpa ada daily
              {
                $no_udd = true;
                $mysig = explode('DD', strtoupper($rsr->fields['signa']));
                //check number
                if (((floatval($mysig[0]) * 1) == $mysig[0]) && ((floatval($mysig[1])*1) == $mysig[1]) && (floatval($mysig[1]) > 0) && (floatval($mysig[0]) > 0))
                {
                  $kali = $rsr->fields['diberi'] / floatval($mysig[1]);
                  $rsr->fields['jumlah_udd'] =  floatval($mysig[0]);
                  $rsr->fields['dosis_udd'] =  floatval($mysig[1]);
                }
              }
              //echo "{$rsr->fields['kode_brg']}::$kali <br>";

              $arr_real[$rsr->fields['tgl']][$rsr->fields['kode_trans_daily']] = array(
                'kode_brg'  => $rsr->fields['kode_brg'],
                'waktu'  => $rsr->fields['waktu'],
                'diberi' => $rsr->fields['diberi'],
                'resep'  => $rsr->fields['no_resep'],
                'kali'   => $kali
              );

              //untuk satuan dosis, anggap sudah diberikan semua krm kita ga tahu bisa berapa kali
              if ((strtolower($rsr->fields['satuan_dosis']) != strtolower($rsr->fields['kode_satuan'])) && ($rsr->fields['diberi'] >0))
              {
                $kali = $rsr->fields['banyak_udd'];
                //echo "<pre>";print_r($rsr->fields);echo "</pre>";
                if ($rsr->fields['is_tipe_udd']=='f')
                {
                  $kali = $rsr->fields['duration'] * $rsr->fields['jumlah_udd'];
                  $kali++;
                }
              }

              if (($kali >= $rsr->fields['jumlah_udd']) && ($rsr->fields['jumlah_udd'] > 0) )
              {
                //if ($rsr->fields['jumlah_udd'] == 0) $rsr->fields['jumlah_udd'] = 1;
                $ncur = $kali;
                $ntgl = $rsr->fields['tgl'];
                $nx = ceil($kali / $rsr->fields['jumlah_udd']);
                $jeda_jam = 24 / $rsr->fields['jumlah_udd'];
                while ($ncur > 0)
                {
                  for ($jj=0; $jj < $rsr->fields['jumlah_udd']; $jj++)
                  {

                    $is_lewat = false;
                    $jamb = intval($rsr->fields['jam_mulai']) + ($jj * $jeda_jam);
                    if ($jamb >= 24)
                    {
                      $jamb = $jamb - 24;
                      $ntgl = $base->dbGetOne("SELECT DATE(DATE('$ntgl') + interval '1 day')");
                      $is_lewat = true;
                    }
                    $diberikan[$ntgl][$rsr->fields['kode_trans_daily']][$rsr->fields['kode_brg']]['jamx'][$jamb] = $jamb;
                    $diberikan[$ntgl][$rsr->fields['kode_trans_daily']][$rsr->fields['kode_brg']]['jam'] = $jamb;
                    $diberikan[$ntgl][$rsr->fields['kode_trans_daily']][$rsr->fields['kode_brg']]['jam_mulai'] = $rsr->fields['jam_mulai'];
                    $diberikan[$ntgl][$rsr->fields['kode_trans_daily']][$rsr->fields['kode_brg']]['jadwal_beri'] = $ntgl;
                    $diberikan[$ntgl][$rsr->fields['kode_trans_daily']][$rsr->fields['kode_brg']]['kode_brg'] = $rsr->fields['kode_brg'];
                    $diberikan[$ntgl][$rsr->fields['kode_trans_daily']][$rsr->fields['kode_brg']]['waktu'] = $ntgl;
                    $diberikan[$ntgl][$rsr->fields['kode_trans_daily']][$rsr->fields['kode_brg']]['resep'] = $rsr->fields['no_resep'];
                    $diberikan[$ntgl][$rsr->fields['kode_trans_daily']][$rsr->fields['kode_brg']]['diberi'] = $rsr->fields['dosis_udd'];
                    if ($ncur >= $rsr->fields['jumlah_udd'])
                      $diberikan[$ntgl][$rsr->fields['kode_trans_daily']][$rsr->fields['kode_brg']]['kali'] = $rsr->fields['jumlah_udd'];
                    else
                      $diberikan[$ntgl][$rsr->fields['kode_trans_daily']][$rsr->fields['kode_brg']]['kali'] = $ncur;

                    //untuk real trans tanpa daily dose
                    $diberikan[$ntgl][$rsr->fields['kode_trans_daily']][$rsr->fields['kode_brg']]['diberi_real'] = $rsr->fields['diberi'];
                    $diberikan[$ntgl][$rsr->fields['kode_trans_daily']][$rsr->fields['kode_brg']]['jumlah_udd'] = $rsr->fields['jumlah_udd'];
                    $diberikan[$ntgl][$rsr->fields['kode_trans_daily']][$rsr->fields['kode_brg']]['dosis_udd'] = $rsr->fields['dosis_udd'];
                    $diberikan[$ntgl][$rsr->fields['kode_trans_daily']][$rsr->fields['kode_brg']]['signa'] = $rsr->fields['signa'];
                    $diberikan[$ntgl][$rsr->fields['kode_trans_daily']][$rsr->fields['kode_brg']]['no_udd'] = $no_udd;
                    $diberikan[$ntgl][$rsr->fields['kode_trans_daily']][$rsr->fields['kode_brg']]['nama_barang'] = $rsr->fields['nama_barang'];
                    $diberikan[$ntgl][$rsr->fields['kode_trans_daily']][$rsr->fields['kode_brg']]['kode_satuan'] = $rsr->fields['kode_satuan'];
                  }

                    $ncur -= $rsr->fields['jumlah_udd'];
                    if ($is_lewat == false)
                      $ntgl = $base->dbGetOne("SELECT DATE(DATE('$ntgl') + interval '1 day')");

                }
              }
                    //if ($rsr->fields['kode_brg']=='FAR0002859')
                    //{
                      //echo "<pre> {$rsr->fields['kode_trans_daily']}::"; print_r($diberikan);echo "</pre>";
                      //echo "<pre> {$rsr->fields['kode_trans_daily']}::"; print_r($diberikan['2018-08-30'][$rsr->fields['kode_trans_daily']]);echo "</pre>";
                    //}

                    //if ($rsr->fields['kode_brg']=='FAR0000173') {echo "INI: tgl={$rsr->fields['tgl']} :: kode_trans_daily={$rsr->fields['kode_trans_daily']}:: ncur=$ncur :: ntgl=$ntgl :: jamb=$jamb :: kali=$kali jumlah_udd={$rsr->fields['jumlah_udd']}<br>";echo "<pre>";print_r($diberikan[$rsr->fields['tgl']]);echo "</pre>";}
              $rsr->moveNext();
            }


            $arr_real0 = $arr_real;
            $arr_real = $diberikan;

            if ($this->S['userdata']->pid == 1) 
            {
              //echo "<pre>";print_r($diberikan);echo "</pre>";
            }

            $addsql0 = '';
            $addsql = '';
            for ($a0=0; $a0<5; $a0++)
            {
              $tpl->Assign('SEL'.$a0,'');
            }
            $tpl->assign(array(
              'VALDOKTER' => $this->get_var('filter'), 
                'VALTGL0' => $this->get_var('tgl0', date('Y-m-d')),
                'VALTGL1' => $this->get_var('tgl1', date('Y-m-d')),              
            ));

            if ($mode == 'outstanding')
            {
              $addsql = " AND (DATE(DATE(td.tgl_resep)+(interval '1 day' * f.duration::integer)) > DATE(NOW())) ";
              $tpl->Assign('SEL0','selected="selected"');
            }
            elseif ($mode == 'dokter') 
            {
              $filter_dokter = explode(',', $this->get_var('filter'));
              $tpl->Assign(array(
                'SEL1' => 'selected="selected"',
                'VALDOKTER' => $this->get_var('filter'),
              ));
              //pecah by koma
              $addsql0 = " AND ((1=2) ";
              foreach ($filter_dokter as $k9=>$v9) {
                $addsql0 .= "OR (lower(g.name_real) LIKE  '%" . strtolower(str_replace(array("'"," "),"", $v9)) . "%')";
              }
              $addsql0 .= ")";
              
            }
            elseif ($mode == 'bydate') 
            {
              $tpl->Assign(array(
                'SEL2' => 'selected="selected"',
                'VALTGL0' => $this->get_var('tgl0', date('Y-m-d')),
                'VALTGL1' => $this->get_var('tgl1',date('Y-m-d')),
              ));
              $tgl0 = str_replace("'","", $this->get_var('tgl0', date('Y-m-d')));
              $tgl1 = str_replace("'","", $this->get_var('tgl1', date('Y-m-d')));
              $addsql = " AND (DATE(DATE(td.tgl_resep)+(interval '1 day' * f.duration::integer)) BETWEEN date('{$tgl0}') AND date('{$tgl1}')) ";              
            }     
            elseif ($mode == 'bydate0') 
            {
              $tpl->Assign(array(
                'SEL3' => 'selected="selected"',
                'VALTGL0' => $this->get_var('tgl0', date('Y-m-d')),
                //'VALTGL1' => $this->get_var('tgl1',date('Y-m-d')),
              ));
              $tgl0 = str_replace("'","", $this->get_var('tgl0', date('Y-m-d')));
              //$tgl1 = str_replace("'","", $this->get_var('tgl1', date('Y-m-d')));
              $addsql = " AND DATE(td.tgl_resep) >= date('{$tgl0}') ";              
            }            
            elseif ($mode == 'bydate1') 
            {
              $tpl->Assign(array(
                'SEL4' => 'selected="selected"',
                //'VALTGL0' => $this->get_var('tgl0', date('Y-m-d')),
                'VALTGL1' => $this->get_var('tgl1',date('Y-m-d')),
              ));
              //$tgl0 = str_replace("'","", $this->get_var('tgl0', date('Y-m-d')));
              $tgl1 = str_replace("'","", $this->get_var('tgl1', date('Y-m-d')));
              $addsql = " AND (DATE(DATE(td.tgl_resep)+(interval '1 day' * f.duration::integer)-(interval '1 day')) <= date('{$tgl1}')) ";              
            }            
            //else
            //  $tpl->Assign('SEL0','');
            //$base->db->debug = true;

            $sql = "SELECT td.type_data, td.kode_trans, COALESCE(f.tanggal_mulai,DATE(td.tgl_resep)) AS tgl, td.no_resep, td.kode_dr, td.nama_user,f.is_tipe_udd,
              -- f.*
              f.banyak_udd AS banyak, f.jumlah_udd AS jumlah, f.dosis_udd AS dosis,
              f.peringatan, f.duration, f.nama_barang, f.kode_trans_d, f.signa, COALESCE(f.satuan_dosis,f.kode_satuan) AS kode_satuan,f.kode_brg,
              DATE(f.tanggal_stop) AS tanggal_stop, f.status
              ,td.kode_gk , f.jam_mulai,
              DATE(COALESCE(f.tanggal_mulai,DATE(td.tgl_resep))+(interval '1 day' * duration::integer)) AS tgl_akhir,
              g.name_real AS dokter, true AS is_udd, f.kode_satuan AS kode_satuan_obat
           from transaksi_daily td 
           INNER JOIN transaksi_daily_d f ON (td.kode_trans=f.kode_trans)
           INNER JOIN mst_barang mb ON mb.kode_brg = f.kode_brg AND mb.kel_brg IN('OBAT')
           LEFT JOIN person g ON (td.kode_dr=g.pid)
           where td.noreg=$regpid
           AND td.kode_trans = f.kode_trans 
           AND td.is_draft=false
           AND td.type_data='1'
           $addsql
           $addsql0
           --ORDER BY td.tgl_resep ASC,  td.no_resep, td.kode_trans ASC   
           ";

            $sql3 = "SELECT td.type_data, td.kode_trans, DATE(k.tgl_resep) AS tgl, td.no_resep, td.kode_dr, td.nama_user,f.is_tipe_udd,
              j.banyak AS banyak
              --  , f.jumlah_udd AS jumlah
              , split_part(upper(j.signa) ,'DD', 1)::float::numeric AS jumlah 
              --  , f.dosis_udd AS dosis,
              , split_part(upper(j.signa) ,'DD', 2) AS dosis,
              '['||f.nama_barang||']' AS peringatan
              --  , '1' AS duration
              ,(j.banyak/(split_part(upper(j.signa) ,'DD', 1)::numeric)/(split_part(upper(j.signa) ,'DD', 2)::numeric))::integer::varchar AS duration
                , j.nama_barang, f.kode_trans_d, j.signa, j.kode_satuan,f.kode_brg_ganti,
              DATE(f.tanggal_stop) AS tanggal_stop, f.status
              ,td.kode_gk , f.jam_mulai,
              DATE(DATE(k.tgl_resep)+(interval '1 day' * (j.banyak/(split_part(upper(j.signa) ,'DD', 1)::numeric)/(split_part(upper(j.signa) ,'DD', 2)::numeric))::integer)) AS tgl_akhir,
              g.name_real AS dokter, false AS is_udd, j.kode_satuan AS kode_satuan_obat
           from transaksi_daily td 
           INNER JOIN transaksi k ON (td.kode_trans=k.kode_trans_daily)
           INNER JOIN transaksi_daily_d f ON (td.kode_trans=f.kode_trans)
           INNER JOIN mst_barang mb ON mb.kode_brg = f.kode_brg AND mb.kel_brg IN('OBAT')
           LEFT JOIN person g ON (td.kode_dr=g.pid)
           INNER JOIN transaksi_d j ON (k.kode_trans=j.kode_trans AND f.kode_brg_ganti=j.kode_brg)
           where td.noreg=$regpid
           AND td.is_draft=false
           AND td.type_data='1'
           $addsql
           $addsql0
           ";

           //VALIDASI SIGNA
           $cek_signa = $base->dbQuery("SELECT signa FROM transaksi_daily a,transaksi_daily_d b WHERE a.kode_trans = b.kode_trans AND a.noreg = ".$regpid);
           $notvalid  =  '';
           while (!$cek_signa->EOF) {
            $cekdata = $base->dbGetOne("SELECT scode FROM signa WHERE LOWER(scode) = LOWER('".$cek_signa->fields['signa']."')");
            if (!$cekdata) {
              $notvalid .= 'y';
            }
             $cek_signa->movenext();
           }
           // echo $notvalid;
           if ($notvalid!='') {
            //die('masuk sini');
             die('<script language=\'javascript\'>alert(\'Medication Chart tidak dapat ditampilkan karena signa tidak diinput menggunakan kode baku dari master data !\');window.close();</script>');
           }
           //VALIDASI SIGNA

           $sql = "SELECT * FROM (($sql) UNION ALL ($sql3)) a ORDER BY tgl ASC,  no_resep, kode_trans ASC";
           //echo "<pre>$sql</pre>";

            $rs = $base->dbquery($sql);
            if (!$rs->EOF)
            {
              $tpl->Assign(array(
                'HIDE0' => '',
                'HIDE1' => '',
                'NONE' => '',
              ));
              $dp = new dateparse;
              $tgl_awal = $rs->fields['tgl'];



              //cari range hari
              $sql = "select MIN(tgl_resep) AS awal, 
               MAX(COALESCE(f.tanggal_mulai,DATE(tgl_resep)) +  (interval '1 day' * duration::integer) ) AS akhir, 
               MAX(COALESCE(f.tanggal_mulai,DATE(tgl_resep)) +  (interval '1 day' * duration::integer) )-MIN(tgl_resep) AS totalhari
               from transaksi_daily td 
               INNER JOIN transaksi_daily_d f ON (td.kode_trans=f.kode_trans)
               INNER JOIN mst_barang mb ON mb.kode_brg = f.kode_brg AND mb.kel_brg IN('OBAT')
               where td.noreg=$regpid
               AND td.kode_trans = f.kode_trans 
               AND td.is_draft=false
               --AND td.type_data='1'
               $addsql
               ";
              $rs0 = $base->dbquery($sql);

              //header
              $sql = "SELECT d::date AS tgl
                FROM generate_series(
                      timestamp without time zone '{$rs0->fields['awal']}',
                      timestamp without time zone '{$rs0->fields['akhir']}',
                      '1 day'
                    ) AS gs(d);
              ";
              $rs1 = $base->dbquery($sql);
              $tgls = array();
              $z = 0;
              while (!$rs1->EOF)
              {
                $z++;
                if (($z % 2) == 0) $warna = '#81a0d1';
                else $warna = '#9ac477';

                $tgls[$rs1->fields['tgl']] = 'ok';

                $tpl->assignDynamic('rowtop',array(
                  'TGL' => $dp->isodate2stringina($rs1->fields['tgl']),
                  'WARNA' => $warna,
                  'tgl_js' => date('dmY', strtotime($rs1->fields['tgl'])),
                ));
                $tpl->parseConcatDynamic('rowtop');
                $tpl->parseConcatDynamic('rowhari');
                $tpl->parseConcatDynamic('rowjam');

                //$tpl->assignDynamic('rowhari',array(
                //));
                $rs1->moveNext();
              }

              //data dispense
              $di = array();
              $sql = "SELECT DATE(tanggal) AS tgl,date_part('hour',tanggal) AS jam,to_char(modify_time,'DD-MM-YYYY HH24:MI') AS waktu,to_char(modify_time,'HH24:MI') AS waktu_real, * FROM catatan_pemberian_obat WHERE regpid=$regpid";
              $rsd = $base->dbquery($sql);
              while (!$rsd->EOF)
              {
                $jam0 = intval($rsd->fields['jam']);
                $di[$rsd->fields['tgl']][$jam0][$rsd->fields['kode_trans_daily']][$rsd->fields['kode_brg']] = $rsd->fields;
                $rsd->moveNext();
              }

              //echo "<pre>\n";print_r($arr_real);echo "</pre>";
              //echo "<pre>\n";print_r($di);echo "</pre>";

              $diresepkan = array();

              $no = 0;
              while (!$rs->EOF)
              {

                //echo "<pre>";print_r($rs->fields);echo "</pre>";
              //special case: kalau non udd make hack spy ga bikin coding baru
              if ($rs->fields['is_tipe_udd'] == 'f')
              {
                $signaxx = explode('dd', strtolower($rs->fields['signa']));
                //$rs->fields['duration'] = 2;
                $rs->fields['jumlah'] = $signaxx[0];
                $rs->fields['dosis'] = $signaxx[1];
              }


                $no++;

                $jams = array();
                if (round($rs->fields['dosis'],2) == 0) $rs->fields['dosis'] = 1; //default
                if ($rs->fields['jam_mulai'] == '') $rs->fields['jam_mulai'] = 8; //default
                if (intval($rs->fields['jumlah']) == 0) $rs->fields['jumlah'] = 1; //default utk yg null
                $total = $rs->fields['duration'] * $rs->fields['jumlah'] * $rs->fields['dosis'];
                $jeda = 24 / $rs->fields['jumlah'];
                $idj = $rs->fields['jam_mulai'];
                for ($j = 0; $j < $rs->fields['jumlah']; $j++)
                {
                  $idj += $jeda;
                  if ($idj >= 24) $idj = $idj - 24;
                  $jams["$idj"] = 1;
                  //echo "($idj) <br>";
                }
                //echo "<pre>{$jeda}::{$rs->fields['jumlah']}::{$rs->fields['jam_mulai']}::";print_r($jams);echo "</pre>";
                /** khusus untuk hardcode waktu pemberian
                if ($rs->fields['banyak'] == 1)
                {
                  $jams = array('20'=>1);
                }
                elseif ($rs->fields['banyak'] == 2)
                {
                  $jams = array('8'=>1, '20'=>1);
                }
                elseif ($rs->fields['banyak'] == 3)
                {
                  $jams = array('8'=>1, '14'=>1, '20'=>1);
                }
                **/


                $s = '';
                $conti = false;
                $numday = 0;
                $distop = false;
                $jamjam = array();
                $siapsiap = array();
                $beriberi = array();
                foreach ($tgls as $k=>$v)
                {                  

                              //if ($rs->fields['kode_brg'] == 'FAR0000001' && $arr_real[$k][$rs->fields['kode_trans']]['kode_brg'] == $rs->fields['kode_brg']) {echo "<pre>{$rs->fields['kode_brg']}::i=$i::k=$k::stat=$stat\n";print_r($arr_real[$k][$rs->fields['kode_trans']]);echo "</pre>";}
                  $kali = 0;
                  $k2 = $dp->dbtstamp2europedate($k,'-');



                  if (($k == $rs->fields['tgl']) || ($numday > 0)) //ada resep
                  {
               //echo "<pre>". print_r($arr_real[$k][$rs->fields['kode_trans']]);echo "</pre>";

                    for ($i=0; $i<24; $i=$i+2)
                    {
                      //ada dispense , pemberian ke pasien??
                      $stat = '';                      
                      if (is_array($di[$k][$i][$rs->fields['kode_trans']]))
                      {
                        //if ($di[$k][$i][$rs->fields['kode_trans']]['kode_brg'] == $rs->fields['kode_brg'])
                        if ($di[$k][$i][$rs->fields['kode_trans']][$rs->fields['kode_brg']] != '')
                        {
                          if ($di[$k][$i][$rs->fields['kode_trans']][$rs->fields['kode_brg']]['is_reject'] == 't')
                          {
                            $stat = "act=\"yes\" style=\"background-color:red\"";
                          }
                          else
                          {
                            $tooltip = 'Waktu pemberian : ' . $di[$k][$i][$rs->fields['kode_trans']][$rs->fields['kode_brg']]['waktu'];
														$waks = $di[$k][$i][$rs->fields['kode_trans']][$rs->fields['kode_brg']]['waktu_real'];
														$jamnyah = $di[$k][$i][$rs->fields['kode_trans']][$rs->fields['kode_brg']]['jam'];
													  $jamnyah = str_pad($jamnyah,2,"0",STR_PAD_LEFT);
														$jamnyah = $jamnyah.':00';
//													echo $jamnyah.' - '.$waks."<br>";
														if($jamnyah != $waks){
															$colors = "#4287f5";		
														}else{
															$colors = "green";
														}	
	
                            $stat = "act=\"yes\" style=\"background-color:".$colors."\"  title=\"$tooltip\" ";
                            $beriberi[$di[$k][$i][$rs->fields['kode_trans']][$rs->fields['kode_brg']]['waktu']] += 1;
                          }
                          //update total dberikan so far
                          $diresepkan[$rs->fields['kode_trans']][$rs->fields['kode_brg']] += 1;
                          $jamjam[$i] = $i;
                        }
                      }


                      /**
                      if (($rs->fields['kode_brg'] == 'FAR0000172') && $this->S['userdata']->pid == 1)
                      {
                        echo "tgl={$rs->fields['tgl']} DEBUG: (stat == '$stat') && (status={$rs->fields['status']}==2) && ((tgl_stop={$rs->fields['tanggal_stop']}==$k (k)) || (dstop={$distop}==true))<br>";
                      }
                      **/

                      if (($stat == '') && ($rs->fields['status']==2) && ((($rs->fields['tanggal_stop']==$k)||($rs->fields['tanggal_stop']<$k)) || ($distop==true))) //stop pemberian
                      {
                        $stat = "style=\"background-color:grey\"";
                        $distop = true;
                        $attr = "class=\"table-bordered\" $stat";
                      }
                      else
                      {
                        $attr = "class=\"table-bordered\" tgl=\"$k2\" jam=\"$i:00\" jamnow=\"".date('H:i')."\"  kode_brg=\"{$rs->fields['kode_brg']}\" kode_trans=\"{$rs->fields['kode_trans']}\" $stat";
                      }


                      //untuk hari pertama
                      if ($k == $rs->fields['tgl'])
                      {

                       if ((($i == $rs->fields['jam_mulai']) && ($jams[$i] == 1) && ($kali == 0)) || (($kali > 0) && ($jams[$i] == 1)))
                        {
                          $jamjam[$i] = $i;
                          if ($total > 0)
                          {
                            $tooltip = "";
                            if ($arr_real[$rs->fields['tgl']][$rs->fields['kode_trans']][$rs->fields['kode_brg']]['kode_brg'] == $rs->fields['kode_brg'])
                            {
                              if ($stat=='')
                              {
                                if ($diresepkan[$rs->fields['kode_trans']][$rs->fields['kode_brg']] < $total_disiapkan_apotek[$rs->fields['kode_trans']][$rs->fields['kode_brg']])
                                {
                                $attr .= " act=\"yes\" style=\"background-color:yellow\"";
                                }
                          //update total dberikan so far
                          $diresepkan[$rs->fields['kode_trans']][$rs->fields['kode_brg']] += 1;
                              }

                              $tooltip .= "No Resep: {$arr_real[$rs->fields['tgl']][$rs->fields['kode_trans']][$rs->fields['kode_brg']]['resep']}\n";
                              $tooltip .= "Waktu penyiapan: {$arr_real[$rs->fields['tgl']][$rs->fields['kode_trans']][$rs->fields['kode_brg']]['waktu']}\n";
                              $siapsiap[$arr_real[$rs->fields['tgl']][$rs->fields['kode_trans']][$rs->fields['kode_brg']]['waktu']] += 1;

                            }
                            if ($stat != '')
                            {
                              $tooltip .= "Waktu pemberian: ". $di[$k][$i][$rs->fields['kode_brg']]['waktu'];
                              $beriberi[$di[$k][$i][$rs->fields['kode_brg']]['waktu']] += 1;
                            }
                            $s .= "<td $attr title=\"$tooltip\">".round($rs->fields['dosis'], 2)."</td>";
                            $kali++;
                            $total-=$rs->fields['dosis'];
                          }
                          else $s .= "<td $attr></td>";
                        }
                        else $s .= "<td $attr></td>";
                      }
                      else
                      {

                        if ($jams[$i] == 1)
                        {
                          $jamjam[$i] = $i;
                          if ($total > 0)
                          {
                            if (($arr_real[$k][$rs->fields['kode_trans']][$rs->fields['kode_brg']]['kode_brg'] == $rs->fields['kode_brg'])
                                && (($arr_real[$k][$rs->fields['kode_trans']][$rs->fields['kode_brg']]['jam'] == $i) || ($arr_real[$k][$rs->fields['kode_trans']][$rs->fields['kode_brg']]['jamx'][$i] == $i)))
                            {
                              //echo "<pre>";print_r($arr_real[$rs->fields['tgl']][$rs->fields['kode_trans']]);echo "</pre>";
                              if ($stat=='')
                              {
                                if ($diresepkan[$rs->fields['kode_trans']][$rs->fields['kode_brg']] < $total_disiapkan_apotek[$rs->fields['kode_trans']][$rs->fields['kode_brg']])
                                {
                                $attr .= " style=\"background-color:yellow\" title=\"$tooltip\"";
                                }
                          //update total dberikan so far
                          $diresepkan[$rs->fields['kode_trans']][$rs->fields['kode_brg']] += 1;
                              }
                              $tooltip = "No. Resep: {$arr_real[$k][$rs->fields['kode_trans']][$rs->fields['kode_brg']]['resep']}\n";
                              $tooltip .= "Waktu penyiapan: {$arr_real[$k][$rs->fields['kode_trans']][$rs->fields['kode_brg']]['waktu']}\n";
                              $siapsiap[$arr_real[$k][$rs->fields['kode_trans']][$rs->fields['kode_brg']]['waktu']] += 1;
                              //echo "<pre>";print_r ($arr_real[$rs->fields['tgl']][$rs->fields['kode_trans']]);echo "</pre>";

                            }
                            else
                            {
                              //echo "<pre>$i == {$arr_real[$k][$rs->fields['kode_trans']][$rs->fields['kode_brg']]['jam']}</pre>";
                            }


                            $s .= "<td $attr act=\"yes\" >". round($rs->fields['dosis'],2)."</td>";
                            $total-=$rs->fields['dosis'];
                          }
                          else $s .= "<td $attr></td>";
                        }
                        else $s .= "<td $attr></td>";
                      }
                    }

                    if ($k == $rs->fields['tgl']) $numday = $rs->fields['duration'];
                    else $numday--;
                    $sisa = $total;
                  }
                  else
                  {

                    for ($i=0; $i<24; $i=$i+2)
                    {
                      $stat = '';
                      if (is_array($di[$k][$i][$rs->fields['kode_trans']]))
                      {
                        if ($di[$k][$i][$rs->fields['kode_trans']][$rs->fields['kode_brg']]['kode_brg'] != '')
                        {
                          if ($di[$k][$i][$rs->fields['kode_trans']][$rs->fields['kode_brg']]['is_reject'] == 't')
                            $stat = "act=\"yes\" style=\"background-color:red\"";
                          else {
                            $tooltip = 'Waktu pemberian : ' . $di[$k][$i][$rs->fields['kode_trans']][$rs->fields['kode_brg']]['waktu'];
														$waks = $di[$k][$i][$rs->fields['kode_trans']][$rs->fields['kode_brg']]['waktu_real'];
                            $jamnyah = $di[$k][$i][$rs->fields['kode_trans']][$rs->fields['kode_brg']]['jam'];
                            $jamnyah = str_pad($jamnyah,2,"0",STR_PAD_LEFT);
                            $jamnyah = $jamnyah.':00';
//                          echo $jamnyah.' - '.$waks."<br>";
                            if($jamnyah != $waks){
                              $colors = "#4287f5";
                            }else{
                              $colors = "green";
                            }

                            $stat = "act=\"yes\" style=\"background-color:".$colors."\"  title=\"$tooltip\" ";
                            $beriberi[$di[$k][$i][$rs->fields['kode_trans']][$rs->fields['kode_brg']]['waktu']] += 1;
                          }
                        }
                          //update total dberikan so far
                          $diresepkan[$rs->fields['kode_trans']][$rs->fields['kode_brg']] += 1;
                          $jamjam[$i] = $i;
                      }

                      $attr = "class=\"table-bordered\" tgl=\"$k2\" jam=\"$i:00\" kode_brg=\"{$rs->fields['kode_brg']}\" kode_trans=\"{$rs->fields['kode_trans']}\" $stat";
                      $s .= "<td $attr></td>";
                    }
                    $sisa = '';
                  }
                  $s .= "<td class=\"table-bordered\" >$sisa</td>";
                }

                $jam_pemberian = '';
                foreach ($jamjam as $kj=>$vj)
                {
                  if ($jam_pemberian != '') $jam_pemberian .= ' , ';
                  $jam_pemberian .= "$vj.00";
                }
                $disiapkan = '';
                foreach ($siapsiap as $kj=>$vj)
                {
                  $disiapkan .= $kj . " ($vj x) <br>"; 
                }

                $diberikan_saja = '';
                foreach ($beriberi as $kj => $vj) {
                  $diberikan_saja .= $kj . " <br>";
                }

                $mytooltip = '<p style=\'text-align:left\' ><b><i>'.$rs->fields['nama_barang'].'</i><br><br>Rencana Pemberian: </b>'. floatval($total_disiapkan_apotek[$rs->fields['kode_trans']][$rs->fields['kode_brg']]) .' ' . $rs->fields['kode_satuan'] .
                              '<br>Start Date: ' .$rs->fields['tgl'] . '<br>End Date : ' . $rs->fields['tgl_akhir'] .  '<br><br>' .
                              'Signa: ' . $rs->fields['signa'] . '<br>' . 
                              'Waktu: <br>' . $jam_pemberian . '<br><br>' .
                              'Disiapkan: <br>' . $disiapkan . '<br>' .
                              (($diberikan_saja!= '') ? 'Diberikan: <br>' . $diberikan_saja : '') .
                              '</p>';
                $mytooltip = str_replace('\\\'','@#', $mytooltip);
                $mytooltip = str_replace(array('"','\''),' ', $mytooltip);
                $mytooltip = str_replace('@#', '\\\'', $mytooltip);

                $tpl->assignDynamic('row',array(
                  'no' => $no,
                  'UDD' => $rs->fields['is_tipe_udd'] == 'f' ? 'Non Obat Rutin' : 'Obat Rutin',
                  'obat' => $rs->fields['nama_barang'] .'<br/>'.$rs->fields['signa'] . ' ' . $rs->fields['kode_satuan_obat'] . ($rs->fields['peringatan'] == '' ? '':" &nbsp; :: <i style='color:red'> &nbsp; ".$rs->fields['peringatan']) . "</i>",
                  'qty' => $rs->fields['jumlah'] * $rs->fields['duration'] * $rs->fields['dosis'],
                  'durasi'=> $rs->fields['duration'],
                  'startdate' => $rs->fields['tgl'],
                  'enddate' => $rs->fields['tgl_akhir'],
                  'sat' => $rs->fields['kode_satuan'],
                  'dr' => $rs->fields['dokter'],
                  'detail' => $s,
                  'diberi' => floatval($total_disiapkan_apotek[$rs->fields['kode_trans']][$rs->fields['kode_brg']]) . ' ' . $rs->fields['kode_satuan_obat'],
                  'tooltip' => $mytooltip,
                ));
                $tpl->parseConcatDynamic('row');
                //echo "<pre>";print_r($arr_real[$rs->fields['tgl']][$rs->fields['kode_trans']]);echo "</pre>";
                $rs->moveNext();
              }


              /***
              //===untuk real trans tanpa ada daily dose
              //echo "<pre>";print_r($arr_real);echo "</pre>";
              $s = '';
              foreach ($arr_real as $k0=>$v0)
              {
                foreach ($v0 as $kk=>$vv)
                {
                  if ($vv['no_udd']==true)
                  {
                    $no++;

                $jams = array();
                $total = $vv['diberi_real'];
                $jeda = 24 / $rs->fields['jumlah_udd'];
                $idj = 8;
                for ($j = 0; $j < $vv['jumlah_udd']; $j++)
                {
                  $idj += $jeda;
                  if ($idj >= 24) $idj = $idj - 24;
                  $jams["$idj"] = 1;
                  //echo "($idj) <br>";
                }

                $s = '';
                $conti = false;
                $numday = 0;
                $distop = false;
                
                foreach ($tgls as $k=>$v)
                {                  
                  $kali = 0;
                  $k2 = $dp->dbtstamp2europedate($k,'-');



                  if (($k == $k0) || ($numday > 0)) //ada resep
                  {

                    for ($i=0; $i<=24; $i=$i+2)
                    {
                      $stat = '';                      

                      if (is_array($di[$k][$i][$kk]))
                      {
                        if ($di[$k][$i][$kk]['kode_brg'] == $vv['kode_brg'])
                        {
                          if ($di[$k][$i][$kk]['is_reject'] == 't')
                          {
                            $stat = "act=\"yes\" style=\"background-color:red\"";
                          }
                          else
                          {
                            $stat = "act=\"yes\" style=\"background-color:green\"";
                          }
                        }
                      }


                        $attr = "class=\"table-bordered\" tgl=\"$k2\" jam=\"$i:00\" kode_brg=\"{$vv['kode_brg']}\" kode_trans=\"{$kk}\" $stat";


                      //untuk hari pertama
                      if ($k == $k0)
                      {
                       if ((($i == $vv['jam_mulai']) && ($jams[$i] == 1) && ($kali == 0)) || (($kali > 0) && ($jams[$i] == 1)))
                        {
                          if ($total > 0)
                          {
                            $tooltip = "";
                            if ($arr_real[$k0][$kk]['waktu'] != '')
                            {
                              if ($stat=='')
                              {
                                $attr .= " act=\"yes\" style=\"background-color:yellow\"";
                              }
                              $tooltip .= "No. Resep: {$arr_real[$k][$kk]['resep']}\n";
                              $tooltip .= "Waktu penyiapan: {$arr_real[$k][$kk]['waktu']}\n";
                            }
                            if ($stat != '')
                              $tooltip .= "Waktu pemberian: ". $di[$k][$i]['waktu'];
                            $s .= "<td $attr title=\"$tooltip\">".round($vv['dosis'], 2)."</td>";
                            $kali++;
                            $total-=$vv['dosis'];
                          }
                          else $s .= "<td $attr></td>";
                        }
                        else $s .= "<td $attr></td>";
                      }
                      else
                      {
                        if ($jams[$i] == 1)
                        {
                          if ($total > 0)
                          {
                            if (($arr_real[$k][$kk]['kode_brg'] == $vv['kode_brg'])
                                && ($arr_real[$k][$kk]['jam'] == $i))
                            {
                              //echo "<pre>";print_r($arr_real[$rs->fields['tgl']][$rs->fields['kode_trans']]);echo "</pre>";
                              if ($stat=='')
                              {
                                $attr .= " style=\"background-color:yellow\" title=\"$tooltip\"";
                              }
                              $tooltip = "No. Resep: {$arr_real[$k0][$kk]['resep']}\n";
                              $tooltip .= "Waktu penyiapan: {$arr_real[$k0][$kk]['waktu']}\n";
                            }


                            $s .= "<td $attr act=\"yes\" >". round($vv['dosis'],2)."</td>";
                            $total-=$vv['dosis'];
                          }
                          else $s .= "<td $attr></td>";
                        }
                        else $s .= "<td $attr></td>";
                      }
                    }

                    if ($k == $k0) $numday = $vv['duration'];
                    else $numday--;
                    $sisa = $total;
                  }
                  else
                  {
                    for ($i=0; $i<=24; $i=$i+2)
                    {
                      $stat = '';
                      if (is_array($di[$k][$i][$kk]))
                      {
                        if ($di[$k][$i][$kk]['kode_brg'] == $vv['kode_brg'])
                        {
                          if ($di[$k][$i][$kk]['is_reject'] == 't')
                            $stat = "act=\"yes\" style=\"background-color:red\"";
                          else
                            $stat = "act=\"yes\" style=\"background-color:green\"";
                        }
                      }

                      $attr = "class=\"table-bordered\" tgl=\"$k2\" jam=\"$i:00\" kode_brg=\"{$vv['kode_brg']}\" kode_trans=\"{$kk}\" $stat";
                      $s .= "<td $attr></td>";
                    }
                    $sisa = '';
                  }
                  $s .= "<td class=\"table-bordered\" >$sisa</td>";
                }



                $tpl->assignDynamic('row',array(
                  'no' => $no,
                  'UDD' => 'TR' ,
                  'obat' => $vv['nama_barang'] .'<br/>'.$vv['signa'],
                  'qty' => $vv['diberi_real'] / $vv['dosis_udd'],
                  'durasi'=> $vv['diberi_real'] / ($vv['jumlah_udd']*$vv['dosis_udd']),
                  'startdate' => $k0,
                  'enddate' => date('Y-m-d', strtotime($k0 . ' +'.($vv['diberi_real'] / ($vv['jumlah_udd']*$vv['dosis_udd'])).' day')),
                  'sat' => $vv['kode_satuan'],
                  'dr' => $vv['dokter'],
                  'detail' => $s,
                ));
                $tpl->parseConcatDynamic('row');

                  }
                }
              }
              ***/

            if ($this->S['userdata']->pid == 1) 
            {
              //echo "<pre>";print_r($diberikan);echo "</pre>";
              //echo "<pre>";print_r($diresepkan);echo "</pre>";
              //echo "<pre>";print_r($total_disiapkan_apotek);echo "</pre>";
            }


            }
            else
            {
              $tpl->Assign(array(
                'HIDE0' => ' Note: '.$base->getLang('Belum ada resep harian').'. </br></br>',
                //'HIDE1' => '-->',
                'NONE'=>'none',
              ));

            }


            $tpl->echoParsedPage();
        }/*}}}*/

        function loop_pemberian (&$diberikan)/*{{{*/
        {
        }/*}}}*/

        function sub_apiGetDispense ($base)/*{{{*/
        {
          //$base->db->debug = true;
            # untuk function api harus validasi token dulu
            //validate_token();
            loadclass('dateparse');
            $dp = new dateparse;

            $regpid = intval($this->get_var('regpid'));
            $tgl = $this->get_var('tgl');
            $jam = intval($this->get_var('jam'));
            $kode_brg = $this->get_var('kode_brg');
            $kode_trans = $this->get_var('kode_trans');
            $jam2 = $jam + 1;
            $param = array("$tgl $jam:00:00","$tgl $jam2:59:59", $kode_brg, $kode_trans);
            $base->dbsetMode(ADODB_FETCH_ASSOC);

            $sql = "SELECT a.*,b.name_real AS createby,c.name_real AS modifyby,to_char(a.modify_time,'DD-Mon-YYYY HH24:MI') AS realisasi
                    ,(DATE(a.tanggal)=DATE(now())) AS allow_update
                    , to_char(a.create_time,'DD-Mon-YYYY HH24:MI') AS create_time
                    , to_char(a.modify_time,'DD-Mon-YYYY HH24:MI') AS modify_time
										, to_char(a.modify_time,'HH24:MI') as jam_now
                    FROM catatan_pemberian_obat a 
                    LEFT JOIN person b ON (a.create_id=b.pid)
                    LEFT JOIN person c ON (a.modify_id=c.pid)
                    WHERE a.regpid=$regpid AND a.tanggal BETWEEN ? AND ?
                    AND kode_brg=? AND kode_trans_daily=?";
            $rs = $base->db->Execute($sql, $param);
            if (!$rs->EOF)
            {
              $rs->fields['tanggalku'] = $dp->dbtstamp2europedate($rs->fields['tanggal']);
              //$rs->fields['jamku'] = $dp->dbtstamp2stringtime($rs->fields['tanggal']);
              $rs->fields['now'] = $base->dbGetOne("SELECT date_trunc('seconds', NOW())");
            }
            else
            {
              $allow = $base->dbGetOne("SELECT (DATE('$tgl')=DATE(NOW()))");
              echo json_encode(array('status'=>'kosong', 'now'=>$base->dbGetOne("SELECT date_trunc('seconds', NOW())"), 'allow_update'=>$allow));
              exit;
            }


            echo json_encode($rs->fields);
            exit;
        }/*}}}*/

      function sub_apiSaveDispense (&$base)/*{{{*/
      {
        validate_token();
        // die(myprint_r($this->P));
        parse_str($this->get_var('myparam'), $param);
        if (($param['tanggalku'] == '') || ($param['kode_brg'] == '') || ($param['kode_trans'] == ''))
        {
          echo json_encode(array('status'=>'error, not complete'));
        }

            $rec = array();
            $rec['regpid'] = intval($param['regpid']);
            $rec['kode_brg'] = $param['kode_brg'];
            $rec['kode_trans_daily'] = $param['kode_trans'];
            $jamku = explode(':', $param['jamku0']);
            $jam2 = $jamku[0] + 1;
            $rec['tanggal'] = $param['tanggalku'] . ' ' . $jamku[0] . ':00:00';
            $rec['modify_id'] = $this->S['userdata']->pid;
            $rec['is_reject'] = $param['is_reject'];
            $rec['alasan'] = $param['alasan'];
            $rec['keterangan'] = $param['keterangan'];
            $q = array("{$param['tanggalku']} {$jamku[0]}:00:00", "{$param['tanggalku']} $jam2:59:59", $rec['kode_brg'], $rec['kode_trans']);

            if ($rec['is_reject'] != 't') 
            {
              $rec['qty'] = $param['jml'];
              $rec['is_reject'] = 'f';
              $rec['alasan'] = '';
            }
            else $rec['qty'] = 0;

            // $base->db->debug = true;

            $sql = "SELECT a.* FROM catatan_pemberian_obat a 
                    WHERE a.regpid={$rec['regpid']} AND a.tanggal BETWEEN ? AND ? AND kode_brg=? AND kode_trans_daily=?";
            $rs = $base->db->Execute($sql, $q);
            if (!$rs->EOF)
            {
              $rec['modify_time'] = 'NOW()';
              $rs = $base->dbquery("SELECT * FROM catatan_pemberian_obat WHERE cpoid={$rs->fields['cpoid']}");
              $sql = $base->db->getUpdateSQL($rs, $rec);
            }
            else
            {
              $rec['create_id'] = $this->S['userdata']->pid;
              $sql = $base->db->getInsertSQL($rs, $rec);
            }

            $ok = $base->dbquery($sql);
            if ($ok)
            {
              if ($rec['is_reject'] != 't')
                echo json_encode(array('status'=>'ok'));
              else
                echo json_encode(array('status'=>'reject'));
              exit;
            }
            else
            {
              echo json_encode(array('status'=>'error'));
              exit;
            }
        


      }/*}}}*/


      function sub_apiSaveNote (&$base)/*{{{*/
      {
        $regpid = intval($this->get_var('regpid'));
        $kode_brg = $this->get_var('kode_brg');
        $nama_obat = $this->get_var('nama_obat');
        $sql = "SELECT * FROM mst_barang WHERE (nama_brg=?)";
        $rs = $base->db->execute($sql, array($nama_obat));
        $ada = false;
        $rec = array();
        $rec['nama_brg'] = $nama_obat;
        $rec['regpid'] = $regpid;
        while (!$rs->EOF)
        {
          if ($rs->fields['kode_brg'] == $kode_brg) //match
          {
            $ada = true;
            break;
          }
          $rs->movenext();
        }

        if ($ada) 
        {
          $rec['kode_brg'] = $kode_brg;
        }

        $sql = "SELECT * FROM catatan_pemberian_obat_sendiri WHERE regpid=$regpid AND nama_brg=?";
        $rs = $base->db->execute($sql, array($nama_obat));
        print_r($rs->fields);
        if ($rs->EOF === true)
        {
          $sql = "SELECT * FROM catatan_pemberian_obat_sendiri WHERE 1=2";
          $rs = $base->dbquery($sql);        
          $rec['create_id'] = $this->S['userdata']->pid;
          $rec['modify_id'] = $this->S['userdata']->pid;
          $sql = $base->db->getInsertSQL($rs, $rec);
          //$base->db->beginTrans();
          $base->dbquery($sql);

          $sql = "SELECT * FROM catatan_pemberian_obat_sendiri WHERE regpid=$regpid AND nama_brg=?";
          $rs = $base->db->execute($sql, array($nama_obat));
          //$base->db->commitTrans();
          echo json_encode(array('status'=>'ok', 'myid'=>$rs->fields['cposid']));
        }
        else
          echo json_encode(array('status'=>'ada'));
        exit;
      }/*}}}*/

      function sub_apiDelNote (&$base)/*{{{*/
      {
        $regpid = intval($this->get_var('regpid'));
        $cposid = intval($this->get_var('cposid'));

        $sql = "DELETE FROM catatan_pemberian_obat_sendiri WHERE regpid=$regpid AND cposid=$cposid";
        $base->dbquery($sql);
        echo json_encode(array('status'=>'ok'));
        exit;

      }/*}}}*/

      function sub_testah (&$base)/*{{{*/
      {
        $tpl = $base->_get_tpl('modules/patient/patient_medication/medication_chart/test.html');
            $realpath = $base->kcfg['relpath'] . 'templates/' . $_SESSION['template'];
        $tpl->Assign(array(
          'RELPATH' => $realpath,
          ));

        $tpl->echoParsedPage();
      }/*}}}*/




        function sub_one (&$base)/*{{{*/
        {
            loadclass('dateparse');
            $jwt = create_token();

            $tpl = $base->_get_tpl('modules/patient/patient_medication/medication_chart/one.html');
            $pid = $this->get_var('pid');
            $regnum = $this->get_var('regnum');
            $regpid = intval($this->get_var('regpid'));
            $mdl = $this->get_var('mdl', 'Bill');
            $back = $this->get_var('back', '');
            $realpath = $base->kcfg['relpath'] . 'templates/' . $_SESSION['template'];

            $tpl->assign(array(
                'RELPATH'           => $realpath,
                'PROFILE_HEADER'    => _getProfilePasientHeader ($base, $pid, $regnum, $jwt, $regpid),
                'NAV'               => _getNav($base, $pid, $regnum, $jwt, $regpid),
                'PID'               => $pid,
                'REGNUM'            => $regnum,
                'REGPID'            => $regpid,
                'RND'               => rand(100,100000),
                'MDL'               => $mdl,
                'BACK'              => $back,
                'MRNUMBER'          => $pid,

            ));

            # set javascript variable
            echo "<script>
                    var _PATH = '".$realpath."';
                    var _JWT = '".$jwt."';
                    var _PID = '".$pid."';
                    var _REGNUM = '".$regnum."';
                    var _REGPID = '".$regpid."';
                    var _MDL = '".$mdl."';
                    var _ISBACK = '".$back."';
                    var _SID = '".MYSID."';
                </script>";

            //start custom
            $tpl->defineDynamicBlock(array('row','rowtop','rowhari','rowjam'));


            $sql = "SELECT * FROM catatan_pemberian_obat_sendiri WHERE regpid=$regpid";
            $rsp = $base->dbquery($sql);
            $obtsendiri = '';
            while (!$rsp->EOF)
            {
              $obtsendiri .= "<div mydelid='{$rsp->fields['cposid']}'><i><b>{$rsp->fields['nama_brg']}</b></i> &nbsp; <i class='fa fa-trash' myid='{$rsp->fields['cposid']}'></i></br></div>";
              $rsp->moveNext();
            }
            $tpl->Assign('PATOBAT', $obtsendiri);



            $sql = "select td.kode_trans, DATE(td.tgl_resep) AS tgl, td.no_resep, td.kode_dr, td.nama_user, f.*
              --, COALESCE(x.diberi,0) as diberi
              ,td.kode_gk , td.jam_mulai,
              DATE(DATE(td.tgl_resep)+(interval '1 day' * duration::integer)) AS tgl_akhir,
              g.name_real AS dokter
           from transaksi_daily td 
           INNER JOIN transaksi_daily_d f ON (td.kode_trans=f.kode_trans)
           INNER JOIN mst_barang mb ON mb.kode_brg = f.kode_brg AND mb.kel_brg IN('OBAT')
           /*
           LEFT JOIN (SELECT t.kode_trans_daily, tr.kode_brg, sum(tr.banyak) as diberi 
                FROM transaksi t INNER JOIN transaksi_d tr ON (t.kode_trans=tr.kode_trans AND t.noreg=$regpid)
                GROUP BY t.kode_trans_daily, tr.kode_brg
                ) x ON (x.kode_trans_daily=td.kode_trans AND x.kode_brg=f.kode_brg)
          */
           LEFT JOIN person g ON (td.kode_dr=g.pid)
           where td.noreg=$regpid
           AND td.kode_trans = f.kode_trans 
           AND td.type_data='1'
           ORDER BY td.tgl_resep ASC,  td.no_resep, td.kode_trans ASC   ";
            $rs = $base->dbquery($sql);
            if (!$rs->EOF)
            {
              $dp = new dateparse;
              $tgl_awal = $rs->fields['tgl'];


              //cari range hari
              $sql = "select MIN(tgl_resep) AS awal, 
               MAX(tgl_resep +  (interval '1 day' * duration::integer) ) AS akhir, 
               MAX(tgl_resep +  (interval '1 day' * duration::integer) )-MIN(tgl_resep) AS totalhari
               from transaksi_daily td 
               INNER JOIN transaksi_daily_d f ON (td.kode_trans=f.kode_trans)
               where td.noreg=$regpid
               AND td.kode_trans = f.kode_trans 
               AND td.type_data='1'";
              $rs0 = $base->dbquery($sql);

              //header
              $sql = "SELECT d::date AS tgl
                FROM generate_series(
                      timestamp without time zone '{$rs0->fields['awal']}',
                      timestamp without time zone '{$rs0->fields['akhir']}',
                      '1 day'
                    ) AS gs(d);
              ";
              $rs1 = $base->dbquery($sql);
              $tgls = array();
              while (!$rs1->EOF)
              {
                $tgls[$rs1->fields['tgl']] = 'ok';

                $tpl->assignDynamic('rowtop',array(
                  'TGL' => $dp->isodate2stringina($rs1->fields['tgl']),
                ));
                $tpl->parseConcatDynamic('rowtop');
                $tpl->parseConcatDynamic('rowhari');
                $tpl->parseConcatDynamic('rowjam');

                //$tpl->assignDynamic('rowhari',array(
                //));
                $rs1->moveNext();
              }

              //data dispense
              $di = array();
              $sql = "SELECT DATE(tanggal) AS tgl,date_part('hour',tanggal) AS jam, * FROM catatan_pemberian_obat WHERE regpid=$regpid";
              $rsd = $base->dbquery($sql);
              while (!$rsd->EOF)
              {
                $jam0 = intval($rsd->fields['jam']);
                $di[$rsd->fields['tgl']][$jam0] = $rsd->fields;
                $rsd->moveNext();
              }


              $no = 0;
              while (!$rs->EOF)
              {
                $no++;

                $jams = array();
                if (round($rs->fields['dosis'],2) == 0) $rs->fields['dosis'] = 1; //default
                if (intval($rs->fields['jam_mulai']) == 0) $rs->fields['jam_mulai'] = 8; //default
                if (intval($rs->fields['jumlah']) == 0) $rs->fields['jumlah'] = 1; //default utk yg null
                $total = $rs->fields['duration'] * $rs->fields['jumlah'] * $rs->fields['dosis'];
                $jeda = 24 / $rs->fields['jumlah'];
                $idj = $rs->fields['jam_mulai'];
                for ($j = 0; $j < $rs->fields['jumlah']; $j++)
                {
                  $idj += $jeda;
                  if ($idj >= 24) $idj = $idj - 24;
                  $jams["$idj"] = 1;
                  //echo "($idj) <br>";
                }
                //echo "<pre>{$jeda}::{$rs->fields['jumlah']}::{$rs->fields['jam_mulai']}::";print_r($jams);echo "</pre>";
                /** khusus untuk hardcode waktu pemberian
                if ($rs->fields['banyak'] == 1)
                {
                  $jams = array('20'=>1);
                }
                elseif ($rs->fields['banyak'] == 2)
                {
                  $jams = array('8'=>1, '20'=>1);
                }
                elseif ($rs->fields['banyak'] == 3)
                {
                  $jams = array('8'=>1, '14'=>1, '20'=>1);
                }
                **/


                $s = '';
                $conti = false;
                $numday = 0;
                
                foreach ($tgls as $k=>$v)
                {
                  $kali = 0;
                  $k2 = $dp->dbtstamp2europedate($k,'-');
                  if (($k == $rs->fields['tgl']) || ($numday > 0)) //ada resep
                  {
                    for ($i=0; $i<=24; $i=$i+2)
                    {
                      $stat = '';
                      if (is_array($di[$k][$i]))
                      {
                        if ($di[$k][$i]['kode_brg'] == $rs->fields['kode_brg'])
                        {
                          if ($di[$k][$i]['is_reject'] == 't')
                            $stat = "style=\"background-color:red\"";
                          else
                            $stat = "style=\"background-color:green\"";
                        }
                      }
                      $attr = "tgl=\"$k2\" jam=\"$i:00\" kode_brg=\"{$rs->fields['kode_brg']}\" $stat";

                      //untuk hari pertama
                      if ($k == $rs->fields['tgl'])
                      {
                        if ((($i == $rs->fields['jam_mulai']) && ($jams[$i] == 1) && ($kali == 0)) || (($kali > 0) && ($jams[$i] == 1)))
                        {
                          if ($total > 0)
                          {
                            $s .= "<td $attr act=\"yes\">". round($rs->fields['dosis'],2)."</td>";
                            $kali++;
                            $total-=$rs->fields['dosis'];
                          }
                          else $s .= "<td $attr></td>";
                        }
                        else $s .= "<td $attr></td>";
                      }
                      else
                      {
                        if ($jams[$i] == 1)
                        {
                          if ($total > 0)
                          {
                            $s .= "<td $attr act=\"yes\">". round($rs->fields['dosis'],2)."</td>";
                            $total-=$rs->fields['dosis'];
                          }
                          else $s .= "<td $attr></td>";
                        }
                        else $s .= "<td $attr></td>";
                      }
                    }

                    if ($k == $rs->fields['tgl']) $numday = $rs->fields['duration'];
                    else $numday--;
                  }
                  else
                  {
                    for ($i=0; $i<=24; $i=$i+2)
                    {
                      $stat = '';
                      if (is_array($di[$k][$i]))
                      {
                        if ($di[$k][$i]['kode_brg'] == $rs->fields['kode_brg'])
                        {
                          if ($di[$k][$i]['is_reject'] == 't')
                            $stat = "act=\"yes\" style=\"background-color:red\"";
                          else
                            $stat = "act=\"yes\" style=\"background-color:green\"";
                        }
                      }

                      $attr = "tgl=\"$k2\" jam=\"$i:00\" kode_brg=\"{$rs->fields['kode_brg']}\" $stat";
                      $s .= "<td $attr></td>";
                    }
                  }
                  $sisa = $total;
                  $s .= "<td>$sisa</td>";
                }
                $tpl->assignDynamic('row',array(
                  'no' => $no,
                  'obat' => $rs->fields['nama_barang'],
                  'qty' => $rs->fields['jumlah'] * $rs->fields['duration'] * $rs->fields['dosis'],
                  'durasi'=> $rs->fields['duration'],
                  'startdate' => $rs->fields['tgl'],
                  'enddate' => $rs->fields['tgl_akhir'],
                  'sat' => $rs->fields['kode_satuan'],
                  'dr' => $rs->fields['dokter'],
                  'detail' => $s,
                ));
                $tpl->parseConcatDynamic('row');
                $rs->moveNext();
              }



            }


            $tpl->echoParsedPage();
        }/*}}}*/


    }

    

    auto_exec(__FILE__);
?>

