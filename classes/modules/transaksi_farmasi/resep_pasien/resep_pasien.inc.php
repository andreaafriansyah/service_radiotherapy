<?php 
class resep_pasien extends transaksi_farmasi
{
    var $tpl = "";
    var $modname = "Resep Pasien";
    var $page_msg = "";
    var $formId = '';
    //parameter 'base' is a caller class that extends base class
    function resep_pasien(&$base,$submenu="")/*{{{*/
    {
    if (!defined("BASE_LOADED")) die("Resep Pasien: base class not loaded");
      //run parent's constructor
      $this->modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("Resep Pasien: no submenu '$submenu' function");
    return $this;
    }/*}}}*/
  
  /** controller, sub command dari module ini dari param 'cmd',
   *  dibuat spy file xml tdk trlalu qty*/
  function sub_controller($base)/*{{{*/
  { 
    $submenu = $this->get_var('cmd');
    if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu)))
    { $func = "sub_$submenu";
      $this->$func($base);
    }
    else $this->sub_transaksi_apotek($base);
  }/*}}}*/

  function sub_transaksi_apotek_update_keterangan($base) {
    $dont_skip_insert_ke_transd = true;
    // $base->db->debug = true;
    $ok = true;
    $base->kcfg['soft_error'] = false;
    try {
        $base->db->begintrans();
        $zz = 1;
        foreach ($this->get_var('lists') as $k => $v) {

            // jika bukan racikan
            if (is_numeric($v[0]) && $v[0] != '' && $v[13] != '') {
                $signa_val = $v[9];

                if (strpos($v[9], '(')) {
                    $_idx = strpos($v[9], '(');
                    $signa_val = substr($v[9], 0, $_idx - 1);
                }

                $sql = "UPDATE transaksi_d
                        SET
                            signa = '" . $signa_val . "',
                            waktu_minum = '" . $v[10] . "',
                            waktu_minum_tambahan = '" . $v[11] . "',
                            peringatan = '" . $v[12] . "'
                        WHERE
                            kode_trans = '" . $this->get_var('kode_trans') . "'
                            AND kode_brg = '" . $v[13] . "'";

                if ($ok) $ok = $base->dbQuery($sql);
            }
        }

        if ($base->db->debug == true) {
            $base->db->rollbacktrans();
            die('debug');
        }

        if ($ok) {
           $base->db->committrans();
	   $redirect = $_REQUEST['linknya'];
 

    	   header("Location: $redirect");
    	   exit;		 
        } else {
            throw new Exception("Proses tidak berhasil, rollback dilakukan.");
        }
    } catch (Exception $e) {
        $base->db->rollbacktrans();

        if ($_SESSION['userdata']->pid == 1) {
            $base->db->debug = true;
            echo "<pre>Debug Error: " . $e->getMessage() . "</pre>";
        } else {
            die("Terjadi kesalahan saat menyimpan data. Silakan hubungi administrator.");
        }
    }
  }

  function sub_getOldResep($base) {
        header("Content-Type: application/json");

        // Ambil parameter dari request jika ada
      $kode_trans = $this->get_var("kode_trans", "", "txt");

      // Validasi input
      if (empty($kode_trans)) {
          echo json_encode(["status" => false, "message" => "Kode transaksi kosong"]);
          return;
      }

      // Query untuk ambil data resep lama
      $sql = "SELECT * FROM transaksi_d a WHERE a.kode_trans = '$kode_trans'";
      $rs = $base->dbQuery($sql);

      // Cek apakah ada hasil
      if ($rs->EOF) {
          echo json_encode(["status" => false, "message" => "Data tidak ditemukan"]);
          return;
      }

      // Ambil hasil dan buat array
      $data = [];
      while (!$rs->EOF) {        
          $data[] = $rs->fields['kode_brg'];
   
          $rs->movenext();
      }

      // Return dalam format JSON
      echo json_encode([
          "status" => true,
          "message" => "Data ditemukan",
          "data" => $data
      ]);
      die();
  }

  function sub_transaksi_apotek($base)/*{{{*/
  {
  //  if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

    $tpl = $base->_get_tpl('transaksi_farmasi_add.html');
    $tpl1 =& $tpl->defineDynamicBlock('row');
    $tpl2 =& $tpl1->defineDynamicBlock('racikan');
    $kode_trans = $this->get_var('kode_trans');
    $kode_brg = $this->get_var('kode_brg');
    $rowId = $this->get_var('rid');
    $parentId = $this->get_var('parentid');
    $racik = $this->get_var('racik');   
    $formId = $this->get_var('formId',uniqid(mt_rand()));

    $tpl->Assign('hght',$this->get_var('tipe_rawat') == 'otc' ? '300px' : '230px;');

    // echo $this->get_var('firm_id');
    
    $sat_racikan = $base->dbgetone("SELECT ltrim(get_satuan_custom('OBT00000'))");
    
    $satuan = explode(' ',$sat_racikan);
    
    $sat = array();
      $sat['BKS'][] = "1";

    for($i=0; $i < count($satuan); $i++)
    {
      $data = explode(':', $satuan[$i]);
      $sat[$data[0]][] = $data[1];
    }
        
    $sat_racikan = json_encode($sat);
    $flg_obt =  $this->get_var('flag_obt');
    $tpl->assign(array(
      'SAT_RACIKAN' => $sat_racikan,
      'rdnly' => ($this->get_var('firm_id') != '' || (count($_SESSION['input_brg_'.$formId]) > 0) || ($flg_obt == 't')) ? 'onkeyup="blok_edit_penjamin();"' : '',
      'disp_edit_penj' => '',
      'formId' => $formId
    ));

    /* jika klik dari menu clear all session */
    if($this->get_var('info') == 'clear')
    {
      unset($_SESSION['sessPatient_'.$formId]);
      unset($_SESSION['sessOutPatient_'.$formId]);
      unset($_SESSION['sessEmployee_'.$formId]);
      unset($_SESSION['input_brg_'.$formId]);
      
      $_SESSION['sessPatient_'.$formId]    = array();
      $_SESSION['sessOutPatient_'.$formId] = array();
      $_SESSION['sessEmployee_'.$formId]   = array();
      $_SESSION['input_brg_'.$formId]      = array();
    }
    
    /* s: edit data */
    if($this->get_var('mode') == 'edit_resep' && $this->get_var('actInp') != 'deleteSuccess') // jika mode edit maka isi datanya ke session
    {
      /* clear up the session */
      unset($_SESSION['sessPatient_'.$formId]);
      unset($_SESSION['sessEmployee_'.$formId]);
      unset($_SESSION['sessOutPatient_'.$formId]);
      unset($_SESSION['input_brg_'.$formId]);
      
      $_SESSION['sessPatient_'.$formId]    = array();
      $_SESSION['sessOutPatient_'.$formId] = array();
      $_SESSION['sessEmployee_'.$formId]   = array();
      $_SESSION['input_brg_'.$formId]      = array();      
      
      $tanggal = $this->get_var('tgl');
      $kode_gk = $this->get_var('kode_gk');
      $kode = $this->get_var('kode');

      $sql = "SELECT a.banyak,ltrim(get_satuan_custom(a.kode_brg)) AS allsatuan,a.*,b.*,d.name_short
                ,c.doctor_id AS kode_dr,c.pid,c.is_inpatient, CASE WHEN c.pid=0 THEN lahir_bebas ELSE date_birth END AS date_birth
                ,c.ifirm_id,c.current_bed_nr as hbid,d.did,e.resep, c.current_dept_nr 
              FROM transaksi_d a
                LEFT JOIN transaksi b ON (b.kode_trans=a.kode_trans)
                JOIN regpatient c ON (b.noreg=c.regpid)
                JOIN person f ON f.pid=c.pid
                JOIN department d ON (d.did=c.current_dept_nr)
                LEFT JOIN ops_diagnosa e ON (b.odid=e.odid)
              WHERE DATE(b.tanggal) = '$tanggal' 
                AND b.kode_trans = $kode AND b.kode_gk = $kode_gk
              ORDER BY a.kode_trans_d";
      $rs = $base->dbQuery($sql);

      if($rs->EOF)
        $tpl->Assign('Error','Tidak ada Data');

      $i = 1;
      $k = 0;

      if($rs->fields['kode_trans_daily'] !='')
      {
        $get_resepmanual = $base->dbGetOne("select resep_manual from transaksi_daily where kode_trans=".$rs->fields['kode_trans_daily']);

        $this->Q['resep'] = $get_resepmanual;
      }
      $tpl->assign(array(
        'disp_edit_penj' => $rs->fields['ifirm_id'] != '' ? 'none;' : '',
      ));
      // BG-247618-perbaikan_acuan_tarif_obat/alkes_untuk_kelas_ditempati_dan_titipan[AI] START
      // harga jamin / tidak dijamin saat edit resep mengacu ke periode tarif aktif; rawat inap pakai kelas efektif (kelas titipan / bayi ikut kelas ibu)
      // regpid sama untuk semua baris resep, cukup dihitung sekali
      $periode_tarif_edit = 'now()';
      $hcid_efektif_edit = 0;
      if (!$rs->EOF && intval($rs->fields['noreg']) > 0)
      {
        $periode_tarif_edit = $this->_get_tanggal_periode_tarif($base, $rs->fields['noreg'], 'now()');
        if ($rs->fields['is_inpatient'] == 't')
          $hcid_efektif_edit = $this->get_patient_default_hcid($base, $rs->fields['noreg']);
      }
      // BG-247618-perbaikan_acuan_tarif_obat/alkes_untuk_kelas_ditempati_dan_titipan[AI] END
      while( !$rs->EOF )
      {
        if($rs->fields['kode_brg'] != 'OBT00000')
        {
          $banyak = $rs->fields['banyak'];
        }

        $noreg = $base->dbGetOne("SELECT no_reg FROM regpatient WHERE regpid='{$rs->fields['noreg']}'");
        $stok = $base->dbGetOne("SELECT get_item_qty_new('".rtrim($rs->fields['kode_brg'])."',$kode_gk,'".$rs->fields['kode_satuan']."','".$tanggal."',false) as qty");
        // BG-247618-perbaikan_acuan_tarif_obat/alkes_untuk_kelas_ditempati_dan_titipan[AI] START
        $harga_std = $base->dbGetOne("SELECT selling FROM mst_harga_perusahaan dd
                                      WHERE dd.kode_brg='".$rs->fields['kode_brg']."' AND dd.fgid=1 AND dd.hcid=0
                                        AND dd.periode_start <= '".$periode_tarif_edit."' AND dd.is_active = 't' AND dd.selling > 0
                                      ORDER BY dd.periode_start DESC
                                      LIMIT 1");
        // BG-247618-perbaikan_acuan_tarif_obat/alkes_untuk_kelas_ditempati_dan_titipan[AI] END

        if($rs->fields['is_inpatient'] == 't')
        {
          $sqd = "SELECT class_name || ' ' || bed_prefix FROM vhotel_bed WHERE hbid=".$rs->fields['hbid'];
          $hcid = $base->dbGetOne("SELECT hcid FROM vhotel_bed WHERE hbid=".$rs->fields['hbid']);         
          $vdept = $base->dbGetOne($sqd);
          $asal = $base->getLang('Rawat Inap');
        }
        else
        {
          $vdept = $rs->fields['name_short'];
	  $asal = $base->getLang('Rawat Jalan');
	  if ($rs->fields['current_dept_nr'] == 18) {
	     $hcid = 21;
	  } else {	  
	     $hcid = 0;
	  }
        }
      
        if($rs->fields['ifirm_id'] != '')
        {
          // BG-247618-perbaikan_acuan_tarif_obat/alkes_untuk_kelas_ditempati_dan_titipan[AI] START
          $hotel_classid = ($rs->fields['is_inpatient'] == 't') ? intval($hcid_efektif_edit) : 0;
          // BG-247618-perbaikan_acuan_tarif_obat/alkes_untuk_kelas_ditempati_dan_titipan[AI] END
          $firm_id = $rs->fields['ifirm_id'];
          $fgid = $base->dbGetOne("SELECT fgid FROM insurance_firm WHERE ifirm_id = $firm_id");
          // BG-247618-perbaikan_acuan_tarif_obat/alkes_untuk_kelas_ditempati_dan_titipan[AI] START
          $harga_prsh = $base->dbGetOne("SELECT selling
                                          FROM mst_harga_perusahaan dd
                                          WHERE dd.kode_brg = '".$rs->fields['kode_brg']."'
                                            AND dd.fgid = $fgid AND dd.hcid = $hotel_classid
                                            AND dd.periode_start <= '".$periode_tarif_edit."' AND dd.is_active = 't' AND dd.selling > 0
                                          ORDER BY dd.periode_start DESC
                                          LIMIT 1");
          // BG-247618-perbaikan_acuan_tarif_obat/alkes_untuk_kelas_ditempati_dan_titipan[AI] END
        }
      
        $patient = array();
        // $patient['norm']        = $this->get_medical_record_id($rs->fields['pid']);
        $patient['norm']        = $rs->fields['pid'];
        $patient['no_reg']      = $noreg;
        $patient['nama_pasien'] = $rs->fields['nama_pasien'];
        $patient['no_telp']     = $rs->fields['notlp'];
        $patient['asal_pasien'] = $rs->fields['asal_pasien'];

        if($rs->fields['ifirm_id'] == 0 || $rs->fields['ifirm_id'] == '')
        { 
          $tipe = 'PASIEN UMUM';
          $ifirm_name = '';
        }
        else 
        {
          $tipe = 'PASIEN PERUSAHAAN';
          $ifirm_name = $this->get_firm_name($base,$rs->fields['ifirm_id']);
        }

        $patient['tipe_pasien']   = $tipe;
        $patient['dept']          = $vdept;
        $patient['penjamin']      = $ifirm_name;
        $patient['dr_id']         = $rs->fields['kode_dr'];
        $patient['dr_luar']       = $rs->fields['dr_luar'];
        $patient['hcid']          = $hcid;
        $patient['ifirm_id']      = $rs->fields['ifirm_id'];            
        $patient['jml_lbr_resep'] = $rs->fields['jml_lbr_resep'];
        $patient['pid']           = $rs->fields['pid'];
        $patient['resep']         = $rs->fields['resep'];

        if($rs->fields['kode_brg'] == 'OBT00000')
        {
          $data = array();
          $data['srowId']             = "node-".($i);
          $data['kode_brg']           = '';
          $data['nama']               = stripslashes($rs->fields['nama_barang']);
          $data['nama_brg']           = stripslashes($rs->fields['nama_barang']);
          $data['qty']                = str_replace('.00','',$rs->fields['banyak']);
          $data['tuslah']             = str_replace('.00','',$rs->fields['embalase']);
          $data['kode_satuan']        = $rs->fields['kode_satuan'];
          $data['harga']              = $rs->fields['harga_satuan'];
          $data['jamin']              = $rs->fields['is_dijamin'];

          $subtotal = ($data['qty'] * $data['harga']) + $data['tuslah'];
          $data['subtotal']           = $subtotal;

          $data['stok_akhir']         = '';
          $data['signa']              = $rs->fields['signa'];
          #$data['signaplus'] = $rs->fields['signa_tambahan'];
          #$data['dosis'] = $rs->fields['dosis'];

          $data['signaplus']          = $rs->fields['waktu_minum']; # penyesuaian omni
          $data['dosis']              = $rs->fields['waktu_minum_tambahan']; # penyesuaian omni

          # penyesuaian omni
          $data['lama_penggunaan']    = $rs->fields['lama_penggunaan'] ? $rs->fields['lama_penggunaan'] : (trim($rs->fields['signa']) ? trim($rs->fields['signa'])[0] : '');
          $data['satuan_pakai']       = $rs->fields['satuan_pakai'];

          $data['warning']            = $rs->fields['peringatan'];
          $data['stok']               = '';
          $data['harga_std']          = '';
          $data['kode_trans_d_daily'] = $rs->fields['kode_trans_d_daily'];
          
          $satuan = explode(' ',$rs->fields['allsatuan']);
          
          $sat = array();
          for($l=0; $l < count($satuan); $l++)
          {
            $datas = explode(':', $satuan[$l]);
            $sat[$datas[0]][] = $datas[1];
          }
          
          $kode_satuan = json_encode($sat);
          
          $data['satuan_brg'] = $kode_satuan;
          $data['harga_prsh'] = '';

          /* list obat / barang */
          $_SESSION['input_brg_'.$formId][$k]['racikan'][] = $data;
        }
        else
        {       
          $satuan = explode(' ',$rs->fields['allsatuan']);
          
          $sat = array();
          for($l=0; $l < count($satuan); $l++)
          {
            $datas = explode(':', $satuan[$l]);
            $sat[$datas[0]][] = $datas[1];
          }
          
          $kode_satuan = json_encode($sat);
          
          $data = array();
          $data['srowId']             = "node-".$i;
          $data['kode_brg']           = $rs->fields['kode_brg'];
          $data['nama_brg']           = stripslashes($rs->fields['nama_barang']);
          $data['qty']                = str_replace('.00','',$rs->fields['banyak']);
          $data['tuslah']             = str_replace('.00','',$rs->fields['embalase']);
          $data['kode_satuan']        = $rs->fields['kode_satuan'];
          $data['harga']              = $rs->fields['harga_satuan'];
          $data['jamin']              = $rs->fields['is_dijamin'];

          $subtotal = ($data['qty'] * $data['harga']) + $data['tuslah'];
          $data['subtotal']           = $subtotal;

          $data['stok_akhir']         = '';
          $data['signa']              = $rs->fields['signa'];
          #$data['signaplus']           = $rs->fields['signa_tambahan']; # penyesuaian omni
          #$data['dosis']               = $rs->fields['dosis']; # penyesuaian omni

          $data['signaplus']          = $rs->fields['waktu_minum']; # penyesuaian omni
          $data['dosis']              = $rs->fields['waktu_minum_tambahan']; # penyesuaian omni
          # penyesuaian omni
          $data['lama_penggunaan']    = $rs->fields['lama_penggunaan'] ? $rs->fields['lama_penggunaan'] : (trim($rs->fields['signa']) ? trim($rs->fields['signa'])[0] : '');
          $data['satuan_pakai']       = $rs->fields['satuan_pakai'];

          $data['warning']            = $rs->fields['peringatan'];
          $data['stok']               = ($stok + $banyak);
          $data['harga_std']          = $harga_std;
          $data['satuan_brg']         = $kode_satuan;
          $data['harga_prsh']         = $harga_prsh;
          $data['is_order']           = ($rs->fields['is_order'] == 't') ? '1' : '0';
          $data['kode_trans_d_daily'] = $rs->fields['kode_trans_d_daily'];
          $data['ppid']               = $rs->fields['ppid'];
          $data['jml_paket']          = $data['qty'];

          /* list obat / barang */
          $_SESSION['input_brg_'.$formId][] = $data;
        }

        if($rs->fields['asal_pasien'] == 'OTC')
        { 
          /* patient */
          $patient['fgid_jp'] = $rs->fields['fgid_jp'];
          $patient['date_birth'] = $rs->fields['date_birth'];
          $patient['pid'] = $rs->fields['pid'];
          $_SESSION['sessEmployee_'.$formId][0] = $patient;
        }
        else if($rs->fields['asal_pasien'] == 'Rawat Inap')
        {
          /* patient */
          $_SESSION['sessPatient_'.$formId][0] = $patient;
        }
        else if($rs->fields['asal_pasien'] == 'Rawat Jalan')
        {
          /* patient */
          $_SESSION['sessOutPatient_'.$formId][0] = $patient;
        }
        
        $sqlpuyer = "SELECT a.*, c.kode_satuan AS kode_satuan_default, c.satuan_dosis, c.dosis
                     FROM transaksi_puyer_d a
                       JOIN transaksi_d b ON (b.kode_trans_d=a.kode_trans_d)
                       JOIN mst_barang c ON(a.kode_brg=c.kode_brg)
                     WHERE b.kode_trans_d = ".$rs->fields['kode_trans_d'];
        $res = $base->dbQuery($sqlpuyer);
        
        if($res->numRows() > 0)
        {
          $j = 1;
          $arr = array();
          $nomor = ++$i;

          while( !$res->EOF )
          {
            $stok = $base->dbGetOne("select get_item_qty_new('".rtrim($res->fields['kode_brg'])."',$kode_gk,'".$res->fields['kode_satuan']."','".$tanggal."',false) as qty");
            // BG-247618-perbaikan_acuan_tarif_obat/alkes_untuk_kelas_ditempati_dan_titipan[AI] START
            // racikan: harga jamin / tidak dijamin mengacu ke periode tarif aktif (kelas efektif sudah di $hotel_classid)
            $harga_std = $base->dbGetOne("SELECT selling FROM mst_harga_perusahaan
                                          WHERE kode_brg = '".$res->fields['kode_brg']."' AND fgid = 1 AND hcid = 0
                                            AND periode_start <= '".$periode_tarif_edit."' AND is_active = 't' AND selling > 0
                                          ORDER BY periode_start DESC
                                          LIMIT 1");

            if($rs->fields['ifirm_id']!='')
            {
              $harga_prsh = $base->dbGetOne("SELECT selling
                                              FROM mst_harga_perusahaan
                                              WHERE kode_brg = '".$res->fields['kode_brg']."' AND fgid = $fgid AND hcid = $hotel_classid
                                                AND periode_start <= '".$periode_tarif_edit."' AND is_active = 't' AND selling > 0
                                              ORDER BY periode_start DESC
                                              LIMIT 1");
            }
            // BG-247618-perbaikan_acuan_tarif_obat/alkes_untuk_kelas_ditempati_dan_titipan[AI] END
  
            $data_satuan_dosis = array();
            
            if($res->fields['kode_satuan'] == $res->fields['kode_satuan_default'])        
            {
              $data_satuan_dosis[$res->fields['kode_satuan']][] = 1;
                
              if($res->fields['satuan_dosis'] != '') {
                $data_satuan_dosis[$res->fields['satuan_dosis']][] = $res->fields['dosis'];    
              }
            }
            else
            {
              if($res->fields['satuan_dosis']!='') {
                $data_satuan_dosis[$res->fields['satuan_dosis']][] = $res->fields['dosis'];
              }
              $data_satuan_dosis[$res->fields['kode_satuan_default']][] = 1;    
            }
                       
            $satuan_dosis = json_encode($data_satuan_dosis);

            if($res->fields['kode_brg']!='OBT00000') $arr['parentId'] = "node-".($nomor-1);

            $arr['srowId']          = ($res->fields['kode_brg'] == 'OBT00000') ? "node-".($nomor) : "node-".($nomor-1)."-".$j;
            $arr['nama']            = stripslashes($res->fields['nama_barang']);
            $arr['kode_brg']        = ($res->fields['kode_brg']=='OBT00000')?'':$res->fields['kode_brg'];
            $arr['nama_brg']        = stripslashes($res->fields['nama_barang']);
            $arr['qty']             = str_replace('.00','',$res->fields['banyak']);//number_format($res->fields['banyak']);
            $arr['tuslah']          = str_replace('.00','',$res->fields['embalase']);       
            $arr['kode_satuan']     = $res->fields['kode_satuan'];
            $arr['harga']           = $res->fields['harga_satuan'];
            $arr['jamin']           = $res->fields['is_dijamin']; 

            $subtotal = $arr['qty'] * $arr['harga'];
            $arr['subtotal']        = $subtotal;

            $arr['signa']           = '';
            $arr['signaplus']       = '';
            $arr['dosis']           = '';
            $arr['lama_penggunaan'] = ''; # penyesuaian omni
            $arr['satuan_pakai']    = ''; # penyesuaian omni
            $arr['warning']         = '';
            $arr['stok']            = ($stok + $res->fields['banyak']);
            $arr['harga_std']       = $harga_std;
            $arr['satuan_brg']      = $res->fields['kode_satuan'];
            $arr['harga_prsh']      = $harga_prsh;
            $arr['is_order']        = ($rs->fields['is_order']=='t') ? '1' : '0';
            $arr['satuan_dosis']    = $satuan_dosis;
            $arr['satuan_default']  = $res->fields['kode_satuan_default'];

            $_SESSION['input_brg_'.$formId][$k]['racikan'][] = $arr;

            $j++;
            
            $res->moveNext();
          }
        }

        $rs->moveNext();
        $i++;
        $k++;
      }
    } /* END OF EDIT RESEP */

    $image = '';
    $errms = '';
    $def_row = '<tr id="node-0">                  
                  <td type="ro">1</td>
                  <td type="ro"></td>
                  <td type="ch" style="text-align:center"></td>
                  <td type="ro"></td>
                  <td type="ed"></td>
                  <td id="kdsatuan" type="coro"></td>
                  <td align="right" type="edn"></td>
                  <td type="ro" align="right"></td>
                  <td align="right" type="math">=c4*c6+c7</td>
                  <td type="co"></td>
                  <td type="ro"></td> <!-- kebutuhan omni, type diubah dari co > ro -->
                  <td type="co"></td> <!-- kebutuhan omni, type diubah dari ed > co -->
                  <td type="co"></td>

                  <td style="display:none;" type="ed"></td>
                  <td style="display:none;" type="ed"></td>
                  <td style="display:none;" type="ed"></td>
                  <td style="display:none;" type="ed"></td>
                  <td style="display:none;" type="ed"></td>
                  <td style="display:none;" type="ed"></td>
                  <td style="display:none;" type="ed"></td>

                  <td type="ch" style="text-align:center; visibility: hidden;"></td>

                  <td style="display:none;" type="ed"></td>
                  <td style="display:none;" type="ed"></td>
                  <td style="display:none;" type="ro"></td>

                  <td style="display:none;" type="ed"></td> <!-- kebutuhan omni index:24-->
                  <td style="display:none;" type="ed"></td> <!-- kebutuhan omni index:25-->

                  <td style="display:none;" type="ro"></td> <!-- ppid index:26-->
                  <td style="display:none;" type="ro"></td> <!-- jml_paket index:27-->

                  <td style="display:none;" type="ed"></td> <!-- setup723 : obat7 index:28-->
                  <td style="display:none;" type="ed"></td> <!-- setup723 : obat23 index:29-->
                </tr>';

    if ( $this->get_var('actInp') == '' && $this->get_var('mode') != 'edit_resep' )
    {
      $_SESSION['input_brg_'.$formId] = array();
      $tpl->assignDynamic('row', array('VROW' => $def_row));      
      $tpl1->assignDynamic('racikan',array('VRACIKAN' => ''));
    }
    else if ( ($this->get_var('actInp') == 'deleteSuccess' && empty($_SESSION['input_brg_'.$formId])) || ($this->get_var('actInp') == 'deleteSuccess' && $this->get_var('mode') == 'edit_resep') )
    {
      $tpl->assignDynamic('row', array('VROW' => $def_row));
      $tpl1->assignDynamic('racikan',array('VRACIKAN' => ''));
    }
    else
    {
      if($this->get_var('actInp') == 'insert') 
      {
        /* init new value to session*/
        /* check yang kosong */
        if(isset($_SESSION['input_brg_'.$formId]))
        {
          foreach ($_SESSION['input_brg_'.$formId] as $k=>$v) 
          {
            if( $v['kode_brg']==''
                && $v['nama_brg']==''
                && $v['qty']==''
                && $v['kode_satuan']==''
                && $v['harga']==''
                && !isset($v['racikan'])
              ) {
                array_splice($_SESSION['input_brg_'.$formId],$k);
            }
          }
        }
        
        if(($this->get_var('md') == 'dailydose' || $this->get_var('md') == 'dailydoseiter' || $this->get_var('md') == 'riwayatresep') && $this->get_var('kode_brg') == '')
        {
          $kode = $this->get_var('kode_trans_daily');
                    
          /*$sql = "SELECT ltrim(get_satuan_custom(b.kode_brg)) AS allsatuan,b.*
                    ,a.kode_trans,a.no_resep,a.asal_pasien,a.norm,b.kode_brg
                    ,b.banyak
                    ,b.kode_satuan,b.signa,b.kode_trans_d,b.nama_barang
                    ,b.duration,b.status,a.nama_pasien 
                    ,c.ifirm_id,c.is_inpatient,c.current_bed_nr as hbid,a.kode_gk, a.resep_manual, c.regpid
                  FROM transaksi_daily a
                    JOIN transaksi_daily_d b ON (a.kode_trans=b.kode_trans)
                    JOIN regpatient c ON (a.noreg_new=c.no_reg)                     
                  WHERE a.kode_trans = '$kode' 
                    AND (b.banyak*b.duration::numeric) > telah_diberi AND b.status <> '2' ---yang ditampilkan hanya yg outstanding saja jangan semua (b.banyak*b.duration::numeric)
                  ORDER BY a.kode_trans, b.kode_trans_d";*/

          if($this->get_var('md') == 'dailydose') // resep elektronik biasa dan daily dose biasa
          {
            $sql = "SELECT ltrim(get_satuan_custom(b.kode_brg)) AS allsatuan,b.*
                      ,a.kode_trans,a.no_resep,a.asal_pasien,a.norm,b.kode_brg
                      ,
                      (case when a.type_data = '1' and lower(b.kode_satuan) <> lower(b.satuan_dosis) then
                        b.banyak - (SELECT COALESCE(sum(x.banyak),0) 
                                    FROM transaksi_d x 
                                      JOIN transaksi y on x.kode_trans = y.kode_trans 
                                    WHERE y.kode_trans_daily = '$kode' AND x.kode_brg = b.kode_brg)
                        when a.type_data = '2' OR a.type_data = '3' then
                          b.banyak - (SELECT COALESCE(sum(x.banyak),0) 
                                      FROM transaksi_d x 
                                        JOIN transaksi y on x.kode_trans = y.kode_trans 
                                      WHERE y.kode_trans_daily = '$kode' AND x.kode_brg = b.kode_brg)
                        else 
                          b.banyak end) as banyak
                      ,b.kode_satuan,b.signa,b.kode_trans_d,b.nama_barang
                      ,b.duration,b.status,a.nama_pasien
                      ,c.ifirm_id,c.is_inpatient,c.current_bed_nr as hbid,a.kode_gk, a.resep_manual, c.regpid, b.satuan_dosis, c.current_dept_nr
                    FROM transaksi_daily a
                      JOIN transaksi_daily_d b ON (a.kode_trans=b.kode_trans)
                      JOIN regpatient c ON (a.noreg_new=c.no_reg)
                    WHERE a.kode_trans = '$kode'
                      AND (CASE
												WHEN a.type_data = '2' OR a.type_data = '3' THEN ((b.banyak*b.duration::numeric) > COALESCE(telah_diberi,0))
												WHEN a.type_data = '1' AND b.is_tipe_udd <> 't' THEN
                        b.banyak > (SELECT COALESCE(sum(x.banyak),0) 
                                    FROM transaksi_d x 
                                      JOIN transaksi y on x.kode_trans = y.kode_trans 
                                    WHERE y.kode_trans_daily = '$kode' AND x.kode_brg = b.kode_brg)
                       WHEN lower(b.kode_satuan) = lower(b.satuan_dosis) THEN 
                        ((b.banyak*b.duration::numeric) > COALESCE(telah_diberi,0))
                       ELSE
												(CASE WHEN b.is_tipe_udd = 't' THEN b.banyak_udd ELSE b.banyak END) > (SELECT COALESCE(sum(x.banyak),0)
                                    FROM transaksi_d x 
                                      JOIN transaksi y on x.kode_trans = y.kode_trans 
                                    WHERE y.kode_trans_daily = '$kode' AND x.kode_brg = b.kode_brg)
                       END)
                      AND b.status <> '2' ---yang ditampilkan hanya yg outstanding saja jangan semua (b.banyak*b.duration::numeric)
                    ORDER BY a.kode_trans, b.kode_trans_d";
          }
          elseif($this->get_var('md') == 'dailydoseiter')  // untuk yang iter ngga perlu di cek sudah berapa yang diberikan, karena ini adalah pengulangan resep elektronik
          {          
            $sql = "SELECT ltrim(get_satuan_custom(b.kode_brg)) AS allsatuan,b.*
                      ,a.kode_trans,a.no_resep,a.asal_pasien,a.norm,b.kode_brg
                      ,b.banyak
                      ,b.kode_satuan,b.signa,b.kode_trans_d,b.nama_barang
                      ,b.duration,b.status,a.nama_pasien
                      ,c.ifirm_id,c.is_inpatient,c.current_bed_nr as hbid,a.kode_gk, a.resep_manual, c.regpid, b.satuan_dosis, c.current_dept_nr
                    FROM transaksi_daily a
                      JOIN transaksi_daily_d b ON (a.kode_trans=b.kode_trans)
                      JOIN regpatient c ON (a.noreg_new=c.no_reg)
                    WHERE a.kode_trans = '$kode'
                    ORDER BY a.kode_trans, b.kode_trans_d";
          }
          elseif($this->get_var('md') == 'riwayatresep')  // untuk yang riwayat resep, cek ke resep (transaksi), karena ini adalah pengulangan resep biasa
          {          
            $sql = "SELECT ltrim(get_satuan_custom(b.kode_brg)) AS allsatuan,b.*
                      ,a.kode_trans,a.no_resep,a.asal_pasien,a.norm,b.kode_brg
                      ,b.banyak
                      ,b.kode_satuan,b.signa,b.kode_trans_d,b.nama_barang
                      ,b.duration,a.nama_pasien
                      ,c.ifirm_id,c.is_inpatient,c.current_bed_nr as hbid,a.kode_gk, c.regpid, b.satuan_dosis, c.current_dept_nr
                    FROM transaksi a
                      JOIN transaksi_d b ON (a.kode_trans=b.kode_trans)
                      JOIN regpatient c ON (a.noreg=c.regpid)
                    WHERE a.kode_trans = '$kode'
                    ORDER BY a.kode_trans, b.kode_trans_d";
          }
          
          if ($this->S['userdata']->pid==1)$base->db->debug=true;

          $rs = $base->dbquery($sql);
            
          unset($_SESSION['sessPatient_'.$formId]);
          unset($_SESSION['sessOutPatient_'.$formId]);
          unset($_SESSION['sessEmployee_'.$formId]);
          unset($_SESSION['input_brg_'.$formId]);
              
          $_SESSION['sessPatient_'.$formId] = array();
          $_SESSION['sessOutPatient_'.$formId] = array();
          $_SESSION['sessEmployee_'.$formId] = array();
          $_SESSION['input_brg_'.$formId] = array();
          $_SESSION['sessEmployee_'.$formId][0]['nama_pasien']=$rs->fields['nama_pasien'];

          $i = 1;
          $node = 0;
          $data = array();
          $tanggal = date('Y-m-d');
          $periode_date = $this->_get_tanggal_periode_tarif($base,$rs->fields['regpid'],'now()');
        
          if($rs->EOF)
          {                   
            $_SESSION['input_brg_'.$formId] = array();
            $tpl->assignDynamic('row', array('VROW' => $def_row));      
            $tpl1->assignDynamic('racikan',array('VRACIKAN' => ''));
          } 
                    
          // $tuslah_paten = $base->dbGetOne("SELECT tuslah FROM mst_tuslah_obat WHERE id_tuslah=1");
                    
          while( !$rs->EOF )
          {
            $kode_gk = $rs->fields['kode_gk'];
            $stok = $base->dbGetOne("SELECT get_item_qty_new('".rtrim($rs->fields['kode_brg'])."',$kode_gk,'".$rs->fields['kode_satuan']."','".$tanggal."',false) as qty");           
            
            // kalau untuk resep iter dan resep ulang/riwayat resep, maka ifirm_id dan hcid nya lihat ke yang di kirim, jgn ke query / resep lamanya
            if($this->get_var('md') == 'dailydoseiter' || $this->get_var('md') == 'riwayatresep')
            {
              $hcid = $this->get_var('hcid',0);
              $ifirm_id = $this->get_var('ifirm_id');

              if($this->get_var('tipe_rawat')=='ip')
              {
                // BG-247618-perbaikan_acuan_tarif_obat/alkes_untuk_kelas_ditempati_dan_titipan[AI] START
                // rawat inap: kelas yang dikirim (kelas bed) dikonversi ke kelas efektif (kelas titipan / bayi ikut kelas ibu), sama seperti e-resep biasa
                // regpid & kelas sama untuk semua baris resep, cukup dihitung sekali
                if (intval($hcid) > 0)
                {
                  if (!isset($hcid_efektif_iter))
                    $hcid_efektif_iter = $base->dbGetOne("SELECT get_effective_hcid(".intval($hcid).", ".intval($rs->fields['regpid']).")");
                  $hcid = $hcid_efektif_iter;
                }
                // BG-247618-perbaikan_acuan_tarif_obat/alkes_untuk_kelas_ditempati_dan_titipan[AI] END
                $asal = $base->getLang('Rawat Inap');
                $jp_tuslah = 2;
              }
              else
              {
                $asal = $base->getLang('Rawat Jalan');
                $jp_tuslah = 1;
              }
            }
            else // untuk eresep dan dd biasa
            {
              if($rs->fields['is_inpatient']=='t')
              {
                $hcid = $base->dbGetOne("SELECT hcid FROM vhotel_bed WHERE hbid=".$rs->fields['hbid']);                     
                $hcid = $base->dbGetOne("SELECT get_effective_hcid(".$hcid.", ".$rs->fields['regpid'].")");
                $asal = $base->getLang('Rawat Inap');
                $jp_tuslah = 2;
              }
              else
              {
		      // $hcid = 0;
		      if ($rs->fields['current_dept_nr'] == 18) {
			      $hcid = 21;
		      } else {
			      $hcid = 0;
		      }
                $asal = $base->getLang('Rawat Jalan');
                $jp_tuslah = 1;
              }
            }
            
            # cek harga berjenjang maupun harga perusahaan        
            # jika pasien rawat jalan maka hcid=0, jika tidak ada penjamin maka fgid=1, ini adalah FATWA MUI tidak dapat diganggu gugat 
            $fgid = ($rs->fields['ifirm_id']=='')?'1':$base->dbGetOne("SELECT fgid FROM insurance_firm WHERE ifirm_id=".$rs->fields['ifirm_id']);
            
            # cari harga perusahaannya
            $harga_prsh = $base->dbGetOne("SELECT selling 
                                           FROM mst_harga_perusahaan dd 
                                           WHERE (dd.kode_brg='".$rs->fields['kode_brg']."' AND dd.fgid=$fgid AND dd.hcid=$hcid) 
                                            AND periode_start <= '".$periode_date."' AND is_active = 't' AND selling > 0
                                           ORDER BY periode_start DESC
                                           LIMIT 1");
            
            # cari harga standard
            if(($harga_prsh=='') OR ($harga_prsh=='0'))           
              $harga_prsh = $base->dbGetOne("SELECT selling 
                                             FROM mst_harga_perusahaan dd 
                                             WHERE (dd.kode_brg='".$rs->fields['kode_brg']."' AND dd.fgid=1 AND dd.hcid=$hcid) 
                                                AND periode_start <= '".$periode_date."' AND is_active = 't' AND selling > 0
                                              ORDER BY periode_start DESC
                                               LIMIT 1");

            $harga_std = $base->dbGetOne("SELECT selling 
                                          FROM mst_harga_perusahaan dd 
                                          WHERE (dd.kode_brg='".$rs->fields['kode_brg']."' AND dd.fgid=1 AND dd.hcid=$hcid) 
                                            AND periode_start <= '".$periode_date."' AND is_active = 't' AND selling > 0
                                          ORDER BY periode_start DESC
                                          LIMIT 1");
            
            if($this->get_var('md') == 'dailydose')
            {
              if($rs->fields['is_inpatient']=='t') 
              {
                if(strstr($rs->fields['status'], '2' ))
                {
                  $rs->moveNext();
                }
      
                $s = "SELECT SUM(a.banyak) as jml 
                      FROM transaksi_d a, transaksi b, transaksi_daily c 
                      WHERE a.kode_trans=b.kode_trans 
                        AND b.kode_trans_daily=c.kode_trans
                        AND c.kode_trans='$kode' AND a.kode_brg='".$rs->fields['kode_brg']."'";
            
                $r = $base->dbquery($s);    
                  
                $jmlperhari = ($rs->fields['banyak']*$rs->fields['duration']);
                $total = ($rs->fields['banyak']*$rs->fields['duration']);
                  
                if($r->fields['jml']!='' && $r->fields['jml']==$total)
                {             
                  $rs->moveNext();
                  $s = "SELECT SUM(a.banyak) as jml 
                        FROM transaksi_d a, transaksi b, transaksi_daily c 
                        WHERE a.kode_trans=b.kode_trans 
                          AND b.kode_trans_daily=c.kode_trans
                          AND c.kode_trans='$kode' AND a.kode_brg='".$rs->fields['kode_brg']."'";
                  $r = $base->dbquery($s);
                }
              }
            }
                        
            $banyak = str_replace('.00','',$rs->fields['banyak']);
            $jumlah = str_replace('.00','',$rs->fields['jumlah']);
            # $qty = $banyak-$rs->fields['telah_diberi'];
            $qty = $banyak;
            
            $satuan = explode(' ',$rs->fields['allsatuan']);
          
            $sat = array();
            for($l=0;$l<count($satuan);$l++)
            {
              $datas = explode(':', $satuan[$l]);
              $sat[$datas[0]][] = $datas[1];
            }
            
            $kode_satuan = json_encode($sat);

            $node++;

            if($rs->fields['kode_brg'] == 'OBT00000')
            {
              $nama_brg_racikan = stripslashes($rs->fields['nama_barang']);
              $tipe_racikan = $base->dbgetone("SELECT tipe_racikan FROM mst_tipe_racikan WHERE lower('".$nama_brg_racikan."') LIKE lower(tipe_racikan)||'%'");
              $sql = "SELECT get_tuslah(2,'".$tipe_racikan."',".$jp_tuslah.",".$qty.")";    
              $tuslah_racikan = $base->dbgetone($sql);

              $data_head[$i]['srowId']              = "node-".$node;
              $data_head[$i]['kode_brg']            = '';
              $data_head[$i]['nama']                = $nama_brg_racikan;
              $data_head[$i]['nama_brg']            = $nama_brg_racikan;
              $data_head[$i]['qty']                 = $qty;
              $data_head[$i]['tuslah']              = $tuslah_racikan;
              $data_head[$i]['kode_satuan']         = $rs->fields['kode_satuan'];
              $data_head[$i]['harga']               = $harga_prsh;
              $data_head[$i]['jamin']               = $rs->fields['is_dijamin'];

              // $subtotal                             = $data_head[$i]['qty'] * $data_head[$i]['harga'];
              $subtotal                             = $data_head[$i]['qty'] * $data_head[$i]['harga'];
              $data_head[$i]['subtotal']            = $subtotal;

              $data_head[$i]['stok_akhir']          = $this->get_var('stok');
              $data_head[$i]['signa']               = $rs->fields['satuan_dosis'] ? $rs->fields['signa'] . ' ('.strtoupper($rs->fields['satuan_dosis']).')' : $rs->fields['signa'];

              # $data_head[$i]['signaplus']           = $rs->fields['signa_tambahan'];
              # $data_head[$i]['dosis']               = '';

              $data_head[$i]['signaplus']           = $rs->fields['waktu_minum']; # penyesuaian omni
              $data_head[$i]['dosis']               = $rs->fields['waktu_minum_tambahan']; # penyesuaian omni
              $data_head[$i]['lama_penggunaan']     = trim($rs->fields['signa']) ? trim($rs->fields['signa'])[0] : ''; # penyesuaian omni
              $data_head[$i]['satuan_pakai']        = $rs->fields['satuan_pakai']; # penyesuaian omni

              $data_head[$i]['warning']             = $rs->fields['peringatan'];
              $data_head[$i]['stok']                = $stok;

              $data_head[$i]['harga_std']           = $harga_std;
              $data_head[$i]['satuan_brg']          = $kode_satuan;
              $data_head[$i]['harga_prsh']          = $harga_prsh;
              $data_head[$i]['kode_trans_d_daily']  = $rs->fields['kode_trans_d'];

              $data[$i]['racikan'][0] = $data_head[$i];

              # B:detail racikan
              if($this->get_var('md') == 'riwayatresep')  // untuk yang riwayat resep, cek ke resep (transaksi_puyer_d)
              {      
                  $sql_puyer = "SELECT b.banyak, c.kode_satuan AS kode_satuan_default, c.satuan_dosis, c.dosis,a.* 
                                FROM transaksi_puyer_d a
                                  JOIN transaksi_d b ON (b.kode_trans_d=a.kode_trans_d)
                                  JOIN mst_barang c ON(a.kode_brg=c.kode_brg)
                                WHERE b.kode_trans_d=".$rs->fields['kode_trans_d'];
              }
              else
              {
                  $sql_puyer = "SELECT b.banyak, c.kode_satuan AS kode_satuan_default, c.satuan_dosis, c.dosis,a.* 
                                FROM transaksi_daily_puyer_d a
                                  JOIN transaksi_daily_d b ON (b.kode_trans_d=a.kode_trans_d)
                                  JOIN mst_barang c ON(a.kode_brg=c.kode_brg)
                                WHERE b.kode_trans_d=".$rs->fields['kode_trans_d'];
              }
              
              $rs_puyer = $base->dbQuery($sql_puyer);

              if( $rs_puyer->numRows() > 0 )
              {
                $j = 1;
                $hrg_header = 0;
                $data_child = array();
                $nomor = $kk;

                while( !$rs_puyer->EOF )
                {
                  $stok = $base->dbGetOne("SELECT get_item_qty_new('".rtrim($rs_puyer->fields['kode_brg'])."',$kode_gk,'".$rs_puyer->fields['kode_satuan']."','".$tanggal."',false) as qty"); 
                  
                  # cari harga perusahaannya
                  $harga_prsh = $base->dbGetOne("SELECT selling 
                                                 FROM mst_harga_perusahaan dd 
                                                 WHERE (dd.kode_brg='".$rs_puyer->fields['kode_brg']."' AND dd.fgid=$fgid AND dd.hcid=$hcid) 
                                                  AND periode_start <= '".$periode_date."' AND is_active = 't' AND selling > 0
                                                 ORDER BY periode_start DESC
                                                 LIMIT 1");
                  
                  # cari harga standard
                  if(($harga_prsh=='') OR ($harga_prsh=='0'))           
                    $harga_prsh = $base->dbGetOne("SELECT selling 
                                                   FROM mst_harga_perusahaan dd 
                                                   WHERE (dd.kode_brg='".$rs_puyer->fields['kode_brg']."' AND dd.fgid=1 AND dd.hcid=$hcid) 
                                                      AND periode_start <= '".$periode_date."' AND is_active = 't' AND selling > 0
                                                   ORDER BY periode_start DESC
                                                   LIMIT 1");
                             
                  $harga_std = $base->dbGetOne("SELECT selling 
                                                FROM mst_harga_perusahaan dd 
                                                WHERE (dd.kode_brg='".$rs_puyer->fields['kode_brg']."' AND dd.fgid=1 AND dd.hcid=$hcid) 
                                                  AND periode_start <= '".$periode_date."' AND is_active = 't' AND selling > 0
                                                ORDER BY periode_start DESC
                                                LIMIT 1");
        
                  $data_satuan_dosis = array();
                  
                  if($rs_puyer->fields['kode_satuan']==$rs_puyer->fields['kode_satuan_default'])        
                  {
                    $data_satuan_dosis[$rs_puyer->fields['kode_satuan']][] = 1;
                    
                    if($rs_puyer->fields['satuan_dosis']!='')
                    $data_satuan_dosis[$rs_puyer->fields['satuan_dosis']][] = $rs_puyer->fields['dosis'];    
                  }
                  else
                  {
                    if($rs_puyer->fields['satuan_dosis']!='')
                    $data_satuan_dosis[$rs_puyer->fields['satuan_dosis']][] = $rs_puyer->fields['dosis'];
                    
                    $data_satuan_dosis[$rs_puyer->fields['kode_satuan_default']][] = 1;    
                  }
                  
                  $satuan_dosis = json_encode($data_satuan_dosis);

                  if($rs_puyer->fields['kode_brg']!='OBT00000') $data_child['parentId'] = "node-".($node);

                  $data_child['srowId']         = ($rs_puyer->fields['kode_brg']=='OBT00000')?"node-".($node):"node-".($node)."-".$j;
                  $data_child['nama']           = stripslashes($rs_puyer->fields['nama_barang']);
                  $data_child['kode_brg']       = ($rs_puyer->fields['kode_brg']=='OBT00000')?'':$rs_puyer->fields['kode_brg'];
                  $data_child['nama_brg']       = $data_child['kode_brg'].'-'.stripslashes($rs_puyer->fields['nama_barang']);
                  $data_child['qty']            = str_replace('.00','',$rs_puyer->fields['banyak']);
                  $data_child['tuslah']         = str_replace('.00','',$rs_puyer->fields['embalase']);        
                  $data_child['kode_satuan']    = $rs_puyer->fields['kode_satuan'];

                  $data_child['harga']          = $harga_prsh;
                  $data_child['jamin']          = $rs_puyer->fields['is_dijamin'];  

                  $subtotal = $data_child['qty'] * $data_child['harga'];
                  $data_child['subtotal']   = $subtotal;

                  $data_child['signa']          = '';

                  $data_child['signaplus']      = '';
                  $data_child['dosis']          = '';
                  $data_child['lama_penggunaan']= ''; # penyesuaian omni
                  $data_child['satuan_pakai']   = ''; # penyesuaian omni

                  $data_child['warning']        = '';
                  $data_child['stok']           = ($stok+$rs_puyer->fields['banyak']);
                  $data_child['harga_std']      = $harga_std;
                  $data_child['satuan_brg']     = $rs_puyer->fields['kode_satuan'];
                  $data_child['harga_prsh']     = $harga_prsh;
                  $data_child['satuan_dosis']   = $satuan_dosis;
                  $data_child['satuan_default'] = $rs_puyer->fields['kode_satuan_default'];

                  $data[$i]['racikan'][$j] = $data_child;

                  $j++;
                  $kk++;
                  
                  # B:hitung hrg header racikan
                  if($rs_puyer->fields['kode_satuan'] == $rs_puyer->fields['satuan_dosis'])
                  {
                    $jml_item = floatval($rs_puyer->fields['banyak']*$qty);
                    $jml_item = ceil($jml_item / $rs_puyer->fields['dosis']);
                  }
                  else
                  {
                    $jml_item = ceil($rs_puyer->fields['banyak'] * $qty);
                  }
                  $hrg_header += floatval($jml_item*$harga_prsh/$qty);
                  //$hrg_header += floatval($harga_prsh/$qty);
                  # E:hitung hrg header racikan
                  
                  $rs_puyer->moveNext();
                }

                # $node = +$j;
                
                $data[$i]['racikan'][0]['harga'] = $hrg_header; # itung ulang hrga header racikan
              }
              # E:detail racikan

            }
            else
            {
              $sql = "SELECT get_tuslah(1, '', ".$jp_tuslah.", ".floatval($qty).")";
              $tuslah_paten = $base->dbgetone($sql);

              $data[$i]['srowId']             = "node-".$node;
              $data[$i]['kode_brg']           = $rs->fields['kode_brg'];
              $data[$i]['nama_brg']           = $rs->fields['kode_brg'].'-'.stripslashes($rs->fields['nama_barang']);
              $data[$i]['qty']                = $qty;
              $data[$i]['tuslah']             = $tuslah_paten;
              $data[$i]['kode_satuan']        = $rs->fields['kode_satuan'];
              $data[$i]['harga']              = $harga_prsh;
              $data[$i]['jamin']              = $rs->fields['is_dijamin'];
                
              $subtotal                       = $data[$i]['qty'] * $data[$i]['harga'];
              $data[$i]['subtotal']           = $subtotal;

              $data[$i]['stok_akhir']         = $this->get_var('stok');
              $data[$i]['signa']              = $rs->fields['satuan_dosis'] ? $rs->fields['signa'] . ' ('.strtoupper($rs->fields['satuan_dosis']).')' : $rs->fields['signa'];
              
              # $data[$i]['signaplus']          = $rs->fields['signa_tambahan'];
              # $data[$i]['dosis']              = '';

              $data[$i]['signaplus']          = $rs->fields['waktu_minum']; # penyesuaian omni
              $data[$i]['dosis']              = $rs->fields['waktu_minum_tambahan']; # penyesuaian omni
              $data[$i]['lama_penggunaan']    = trim($rs->fields['signa']) ? trim($rs->fields['signa'])[0] : ''; # penyesuaian omni
              $data[$i]['satuan_pakai']       = $rs->fields['satuan_pakai']; # penyesuaian omni

              $data[$i]['warning']            = $rs->fields['peringatan'];
              $data[$i]['stok']               = $stok;

              $data[$i]['harga_std']          = $harga_std;
              $data[$i]['satuan_brg']         = $kode_satuan;
              $data[$i]['harga_prsh']         = $harga_prsh;
              $data[$i]['kode_trans_d_daily'] = $rs->fields['kode_trans_d'];
              $data[$i]['keterangan_obat']    = $rs->fields['keterangan_obat'];

              $data[$i]['ppid']               = $rs->fields['ppid'];
              $data[$i]['jml_paket']          = $qty;
            }

            $i++;
            $rs->moveNext();            
          }
          
        }
        else if( $this->get_var('mymd') == 'template_resep' && $this->get_var('tpid') != '' )
        {
          $temp = $base->dbQuery("SELECT * 
                                  FROM template_paket a, template_paket_d b, mst_barang c 
                                  WHERE a.tpid = b.tpid AND b.kode_brg = c.kode_brg AND a.tpid=".$this->get_var('tpid'));
                    
          if($temp->fields['tipe'] == '2') # Jika Ini adalah template Racikan
          {
            if ($this->_duplicate_record($temp->fields['title'],0,$formId))
            {
                # do nothing
            }
            else
            {
              $data_temp = split(':',$temp->fields['isi']);

              $reg = $base->dbQuery("SELECT * FROM regpatient WHERE no_reg='".$this->get_var('no_reg')."' LIMIT 1");                            
              $periode_date = $this->_get_tanggal_periode_tarif($base,$reg->fields['regpid'],'now()');

            // $tuslah = $base->dbGetOne("SELECT tuslah FROM mst_tuslah_obat WHERE id_tuslah = 2");

              $qty_default = 1;
              $satuan_default = 'BKS';
              $tipe_racikan = $base->dbGetOne("SELECT tipe_racikan FROM mst_tipe_racikan WHERE LOWER('".$satuan_default."') LIKE LOWER(tipe_racikan) || '%'");
              $jp_tuslah = $reg->fields['is_inpatient'] == 't' ? 2 : 1;
              $sql = "SELECT get_tuslah(2, '".$tipe_racikan."', ".$jp_tuslah.", ".$qty_default.")";
              $tuslah = $base->dbGetOne($sql);

              $arr = array();
              $arr['srowId']            = $rowId;
              $arr['nama']              = stripslashes($temp->fields['title']);
              $arr['kode_brg']          = ''; # hardcode ke racikan
              $arr['nama_brg']          = stripslashes($temp->fields['title']);
              $arr['qty']               = $qty_default;
              $arr['tuslah']            = $tuslah;        
              $arr['kode_satuan']       = $satuan_default; # hardcode dulu deh
              $arr['harga']             = 0;
              $arr['jamin']             = ($reg->fields['ifirm_id']!='')?'t':'';  
              
              $subtotal                 = 0;
              $arr['subtotal']          = $subtotal;

              $arr['stok_akhir']        = 0;
              $arr['signa']             = $this->get_var('signa');

              $arr['signaplus']         = $this->get_var('signaplus'); # penyesuaian omni
              $arr['dosis']             = $this->get_var('dosis'); # penyesuaian omni
              # penyesuaian omni
              $arr['lama_penggunaan']   = $this->get_var('lama_penggunaan','') ? $this->get_var('lama_penggunaan','') : ($this->get_var('signa') ? $this->get_var('signa')[0] : '');
              $arr['satuan_pakai']      = $this->get_var('satuan_pakai');

              $arr['warning']           = $this->get_var('warning');
              $arr['stok']              = $this->get_var('stok');
              $arr['harga_std']         = 0;
              $arr['satuan_brg']        = $satuan_default; # hardcode dulu
              $arr['harga_prsh']        = 0;
              
              # masukan ke session              
              $_SESSION['input_brg_'.$formId][]['racikan'][] = $arr;

              $i = 1;

              foreach ($data_temp as $key => $v)
              {
                $items = split(';',$v);

                $stok = $base->dbGetOne("SELECT COALESCE(get_item_qty_new('".rtrim($items[0])."',".$this->get_var('kode_gk').",'".$items[3]."','".date('Y-m-d')."',false),0) as qty");

                if($rs->fields['is_inpatient'] == 't')
                {
                  $hcid = $base->dbGetOne("SELECT hcid FROM vhotel_bed WHERE hbid=".$reg->fields['current_bed_nr']);
                  $asal = $base->getLang('Rawat Inap');
                }
                else
                {
                  $hcid = 0;
                  $asal = $base->getLang('Rawat Jalan');
                }
                      
                # cek harga berjenjang maupun harga perusahaan
                # jika pasien rawat jalan maka hcid=0, jika tidak ada penjamin maka fgid=1, ini adalah FATWA MUI tidak dapat diganggu gugat 
                $fgid = ($reg->fields['ifirm_id'] == '') ? '1' : $base->dbGetOne("SELECT fgid FROM insurance_firm WHERE ifirm_id=".$reg->fields['ifirm_id']);
                      
                # cari harga perusahaannya
                $harga_prsh = $base->dbGetOne("SELECT selling 
                                                FROM mst_harga_perusahaan dd 
                                                WHERE (dd.kode_brg='".$items[0]."' AND dd.fgid=$fgid AND dd.hcid=$hcid) 
                                                  AND periode_start <= '".$periode_date."' AND is_active = 't' AND selling > 0
                                                ORDER BY periode_start DESC
                                                LIMIT 1");

                # cari harga standard
                if(($harga_prsh=='') OR ($harga_prsh=='0')) {
                  $harga_prsh = $base->dbGetOne("SELECT selling 
                                                  FROM mst_harga_perusahaan dd 
                                                  WHERE (dd.kode_brg='".$items[0]."' AND dd.fgid=1 AND dd.hcid=$hcid) 
                                                    AND periode_start <= '".$periode_date."' AND is_active = 't' AND selling > 0
                                                  ORDER BY periode_start DESC
                                                  LIMIT 1");
                }

                $sat[$items[3]][] = 1;

                $kode_satuan = json_encode($sat);

                $arr = array();
                $arr['srowId']              = $rowId.'-'.$i;
                $arr['parentId']            = $rowId;           
                $arr['nama']                = stripslashes($items[1]);
                $arr['kode_brg']            = $items[0];
                $arr['nama_brg']            = stripslashes($items[1]);
                $arr['qty']                 = $items[2];
                $arr['tuslah']              = '0';        
                $arr['kode_satuan']         = $items[3];
                $arr['harga']               = $harga_prsh;
                $arr['jamin']               = ($reg->fields['ifirm_id'] != '') ? 't' : '';  

                $subtotal                   = $arr['qty'] * $arr['harga'];
                $arr['subtotal']            = $subtotal;

                $arr['stok_akhir']          = $stok;
                $arr['signa']               = $items[4];

                $arr['signaplus']           = '';
                $arr['dosis']               = '';
                $arr['lama_penggunaan']     = trim($items[4]) ? trim($items[4])[0] : ''; # penyesuaian omni
                $arr['satuan_pakai']        = ''; # penyesuaian omni

                $arr['warning']             = '';
                $arr['stok']                = $stok;
                $arr['harga_std']           = $harga_std;
                $arr['satuan_brg']          = $kode_satuan;
                $arr['harga_prsh']          = $harga_prsh;

                if ($this->_duplicate_record($items[0],1, $formId))
                {
                  # do nothing deui wae
                }
                else
                {
                  foreach ($_SESSION['input_brg_'.$formId] as $k => $v)
                  {
                    if (array_key_exists('racikan', $_SESSION['input_brg_'.$formId][$k])) 
                    {
                      if($rowId==$v['racikan'][0]['srowId'])
                      {
                        $_SESSION['input_brg_'.$formId][$k]['racikan'][] = $arr;
                      }
                    }
                  } 
                }
      
                $i++;
              } # end foreach
            }
          }
          else # Jika Ini adalah template PAKET
          {
            $is_paket = true;
            $reg = $base->dbQuery("SELECT * FROM regpatient WHERE no_reg='".$this->get_var('no_reg')."' LIMIT 1");
            $periode_date = $this->_get_tanggal_periode_tarif($base,$reg->fields['regpid'],'now()');

            // $tuslah = $base->dbGetOne("SELECT tuslah FROM mst_tuslah_obat WHERE id_tuslah=1");

            if($rs->fields['is_inpatient']=='t')
            {
              $hcid = $base->dbGetOne("SELECT hcid FROM vhotel_bed WHERE hbid=".$reg->fields['current_bed_nr']);
              $asal = $base->getLang('Rawat Inap');
            }
            else
            {
              $hcid = 0;
              $asal = $base->getLang('Rawat Jalan');
            }
              
            while( !$temp->EOF )
            {
              if ($this->_duplicate_record($temp->fields['kode_brg'],0, $formId)) $temp->movenext();
              else
              {
                $data = array();
                $stok = $base->dbGetOne("SELECT COALESCE(get_item_qty_new('".rtrim($temp->fields['kode_brg'])."',".$this->get_var('kode_gk').",'".$temp->fields['kode_satuan']."','".date('Y-m-d')."',false),0) as qty");
                                
                # cek harga berjenjang maupun harga perusahaan
                # jika pasien rawat jalan maka hcid=0, jika tidak ada penjamin maka fgid=1, ini adalah FATWA MUI tidak dapat diganggu gugat 
                $fgid = ($reg->fields['ifirm_id']=='')?'1':$base->dbGetOne("SELECT fgid FROM insurance_firm WHERE ifirm_id=".$reg->fields['ifirm_id']);
                      
                # cari harga perusahaannya
                $harga_prsh = $base->dbGetOne("SELECT selling 
                                                FROM mst_harga_perusahaan dd 
                                                WHERE (dd.kode_brg='".$temp->fields['kode_brg']."' AND dd.fgid=$fgid AND dd.hcid=$hcid) 
                                                  AND periode_start <= '".$periode_date."' AND is_active = 't' AND selling > 0
                                                ORDER BY periode_start DESC
                                                LIMIT 1");

                # cari harga standard
                if(($harga_prsh == '') OR ($harga_prsh == '0'))
                {
                  $harga_prsh = $base->dbGetOne("SELECT selling 
                                                  FROM mst_harga_perusahaan dd 
                                                  WHERE (dd.kode_brg='".$temp->fields['kode_brg']."' AND dd.fgid=1 AND dd.hcid=$hcid) 
                                                    AND periode_start <= '".$periode_date."' AND is_active = 't' AND selling > 0
                                                  ORDER BY periode_start DESC
                                                  LIMIT 1"); 
                }
                                
                $sat[$temp->fields['kode_satuan']][] = 1;
                $satuan = json_encode($sat);

                    $jp_tuslah = $reg->fields['is_inpatient'] == 't' ? 2 : 1;
                    $sql = "SELECT get_tuslah(1, '', ".$jp_tuslah.", ".floatval($temp->fields['vol']).")";
                    $tuslah = $base->dbGetOne($sql);
                            
                $data['srowId']               = $rowId;
                $data['kode_brg']             = $temp->fields['kode_brg'];
                $data['nama_brg']             = stripslashes($temp->fields['nama_brg']);
                $data['qty']                  = $temp->fields['vol'];
                $data['tuslah']               = $tuslah;
                $data['kode_satuan']          = $temp->fields['kode_satuan'];
                $data['harga']                = $harga_prsh;
                $data['jamin']                = ($reg->fields['ifirm_id']!='')?'t':'';
                
                $subtotal                     = $data['qty'] * $data['harga'];
                $data['subtotal']             = $subtotal;
                $data['stok_akhir']           = $stok;
                $data['signa']                = $temp->fields['signa'];

                $data['signaplus']            = '';
                $data['dosis']                = '';
                $data['lama_penggunaan']      = trim($temp->fields['signa']) ? trim($temp->fields['signa'])[0] : ''; # penyesuaian omni
                $data['satuan_pakai']         = ''; # penyesuaian omni

                $data['warning']              = '';
                $data['stok']                 = $stok;
                $data['harga_std']            = $harga_std;
                $data['satuan_brg']           = $satuan;
                $data['harga_prsh']           = $harga_prsh;

                $rowId++;
                                
                $_SESSION['input_brg_'.$formId][] = $data;

                $temp->movenext();
              }
            }
          }
        }
        else
        {
          $data = array();          
          $data['srowId']             = $rowId;
          $data['kode_brg']           = $kode_brg;
          $data['nama_brg']           = stripslashes($this->get_var('nama_brg'));
          $data['qty']                = $this->get_var('qty', 0);
          $data['tuslah']             = $this->get_var('tuslah');
          $data['kode_satuan']        = $this->get_var('satuan');
          $data['harga']              = str_replace('.','',$this->get_var('harga', 0));
          $data['jamin']              = $this->get_var('jamin');
          
          $subtotal                   = $data['qty'] * $data['harga'];
          $data['subtotal']           = $subtotal;

          $data['stok_akhir']         = $this->get_var('stok');
          $data['signa']              = $this->get_var('satuan_pakai') ? $this->get_var('signa') .' ('.$this->get_var('satuan_pakai').')' : $this->get_var('signa');

          $data['signaplus']          = $this->get_var('signaplus'); # penyesuaian omni
          $data['dosis']              = $this->get_var('dosis'); # penyesuaian omni
          $data['lama_penggunaan']    = $this->get_var('lama_penggunaan','') ? $this->get_var('lama_penggunaan','') : (trim($this->get_var('signa','')) ? trim($this->get_var('signa',''))[0] : ''); # penyesuaian omni
          $data['satuan_pakai']       = $this->get_var('satuan_pakai'); # penyesuaian omni

          $data['warning']            = $this->get_var('warning');
          $data['stok']               = $this->get_var('stok');
          $data['harga_std']          = str_replace('.','',$this->get_var('harga_std'));
          $data['satuan_brg']         = stripslashes(html_entity_decode($this->get_var('kode_satuan')));
          $data['harga_prsh']         = str_replace('.','',$this->get_var('harga_prsh'));
          $data['is_order']           = $this->get_var('is_order');
        }
      }
      else if($this->get_var('actInp') == 'update') 
      {       
        # $this->_updateSession($base, $tpl);
        # return '';
      } 
      else if($this->get_var('actInp') == 'save') 
      {       
        $this->sub_actTransaction($base);
        return '';
      }
      else if($this->get_var('actInp') == 'save_debug') 
      {               
        $this->sub_actTransaction_debug($base);
        return '';
      }
      else if($this->get_var('actInp') == 'insert_racikan') 
      {
        if ($this->_duplicate_record($this->get_var('kode_brg'),1, $formId))
        {
          # do nothing
        }
        else
        {
          $arr = array();
          $arr['nama']            = stripslashes($this->get_var('nama'));
          $arr['kode_brg']        = $kode_brg;
          $arr['nama_brg']        = stripslashes($this->get_var('nama_brg'));
          $arr['qty']             = $this->get_var('qty', 0);
          $arr['tuslah']          = $this->get_var('tuslah');
          $arr['kode_satuan']     = $this->get_var('satuan');
          $arr['harga']           = str_replace('.','',$this->get_var('harga', 0));
          $arr['jamin']           = $this->get_var('jamin');

          $subtotal               = $arr['qty'] * $arr['harga'];
          $arr['subtotal']        = $subtotal;

          $arr['stok_akhir']      = $this->get_var('stok');
          $arr['signa']           = $this->get_var('satuan_pakai') ? $this->get_var('signa') . ' ('.$this->get_var('satuan_pakai').')' : $this->get_var('signa');

          $arr['signaplus']       = $this->get_var('signaplus'); # penyesuaian omni
          $arr['dosis']           = $this->get_var('dosis'); # penyesuaian omni
          $arr['lama_penggunaan'] = $this->get_var('lama_penggunaan','') ? $this->get_var('lama_penggunaan','') : (trim($this->get_var('signa','')) ? trim($this->get_var('signa',''))[0] : ''); # penyesuaian omni
          $arr['satuan_pakai']    = $this->get_var('satuan_pakai'); # penyesuaian omni

          $arr['warning']         = $this->get_var('warning');
          $arr['stok']            = $this->get_var('stok');
          $arr['harga_std']       = str_replace('.','',$this->get_var('harga_std'));
          $arr['satuan_brg']      = stripslashes(html_entity_decode($this->get_var('kode_satuan')));
          $arr['harga_prsh']      = str_replace('.','',$this->get_var('harga_prsh'));
          $arr['konversi_dosis']  = 1;

          # header

          if($racik != '' && $racik > 0 && $parentId != '')
          {
            $arr['srowId']   = $parentId.'-'.$racik;
            $arr['parentId'] = $parentId;
                        
            foreach ($_SESSION['input_brg_'.$formId] as $k => $v) 
            {
              if (array_key_exists('racikan', $_SESSION['input_brg_'.$formId][$k]))
              {
                $rs_dosis = $base->dbQuery("SELECT kode_satuan,satuan_dosis, dosis FROM mst_barang WHERE kode_brg='$kode_brg'");

                $data_satuan_dosis = array();

                $data_satuan_dosis[$rs_dosis->fields['kode_satuan']][] = 1;

                if($rs_dosis->fields['satuan_dosis'] != '')
                {
                  $data_satuan_dosis[$rs_dosis->fields['satuan_dosis']][] = $rs_dosis->fields['dosis'];
                }

                $satuan_dosis = json_encode($data_satuan_dosis);

                $arr['satuan_dosis'] = $satuan_dosis;
                $arr['satuan_default'] = $this->get_var('satuan');

                if($parentId==$v['racikan'][0]['srowId'])
                {
                  $_SESSION['input_brg_'.$formId][$k]['racikan'][] = $arr;
                }
              }
            }                   
          }
          else
          {
            $arr['srowId'] = $rowId;
            $_SESSION['input_brg_'.$formId][]['racikan'][] = $arr;
          }
        }
      }

      if ( $this->_duplicate_record($this->get_var('kode_brg'),0,$formId) )
      {
        $errmsg .= "\nWarning: Data yang sama telah berada dalam list.";      
      }
            
      if ( $errmsg == '' && $this->get_var('actInp') == 'insert' && ($this->get_var('md') == '' || $this->get_var('md') == 'edit_resep') ) # valid
      {       
        $_SESSION['input_brg_'.$formId][] = $data;
      }
      else if($errmsg == '' && $this->get_var('actInp') == 'insert' && ($this->get_var('md') == 'dailydose' || $this->get_var('md') == 'dailydoseiter' || $this->get_var('md') == 'riwayatresep'))
      {
        if( $this->get_var('kode_brg') == '' )
        {
          for($i=1; $i<=count($data); $i++)
          {
            $_SESSION['input_brg_'.$formId][] = $data[$i];
          }
        }
        else
        {
          $_SESSION['input_brg_'.$formId][] = $data;
        }
      }
      else if( $errmsg != '' && $this->get_var('actInp') == 'insert' )
      {
        # echo $errmsg;

        /*if(isset($_SESSION['input_brg_'.$formId]))
        {
          foreach ($_SESSION['input_brg_'.$formId] as $k=>$v) 
          {                   
            if( $v['kode_brg']=="{$this->get_var('kode_brg')}"                              
                && !isset($v['racikan'])
              ) {
                //array_splice($_SESSION['input_brg_'.$formId],$k,1);
                array_replace_recursive($_SESSION['input_brg_'.$formId],$_SESSION['input_brg_'.$formId][$k]
            }                   
          }
        }*/

        # $_SESSION['input_brg_'.$formId] = array();
        # $_SESSION['input_brg_'.$formId][] = $data;
        # do nothing aja kali yah....
      }

      $z = 1;
      $w = 0;

      if(isset($_SESSION['input_brg_'.$formId]) && $_SESSION['input_brg_'.$formId] != '')
      {
        foreach ($_SESSION['input_brg_'.$formId] as $k=>$v)
        {
          $racikan_header = '';
          
          if($v['kode_brg'] == 'OBT00000') $racikan_header = '#';
                        
          if( $this->get_var('mykode_brg') == 'OBT00000' AND $v['kode_brg'] == '' ) $kode_satuan = $sat_racikan;
          else $kode_satuan = $v['kode_satuan'];

          $cek_vit = $base->db->GetOne("SELECT kode_golongan
                                        FROM mst_barang b, mst_golongan a
                                        WHERE a.kode_golongan = b.kode_golbrg
                                          AND (
                                            LOWER(a.golongan) LIKE '%vitamin%'
                                            OR LOWER(a.golongan) LIKE '%suplemen%'
                                            OR LOWER(a.golongan) LIKE '%supplemen%'
                                            OR LOWER(a.golongan) LIKE '%vaksin%'
                                            OR LOWER(a.golongan) LIKE '%vaccine%'
                                          ) AND b.kode_brg = ?", array($v['kode_brg']));
          $red_warna = "";
          if ($cek_vit != '') $red_warna = "background-color: #FF9966";

          $vrow = '<tr id="'.$v['srowId'].'" style="'.$red_warna.'">
                    <td type="ro">'.($k+1).'</td>
                    <td type="ro">'.$racikan_header.'</td>
                    <td type="ch" style="text-align:center"></td>
                    <td type="ro">'.stripslashes($v['nama_brg']).'</td>
                    <td type="ed">'.$v['qty'].'</td>
                    <td id="kdsatuan" type="coro">'.$v['kode_satuan'].'</td>
                    <td align="right" type="edn">'.$v['harga'].'</td>
                    <td type="ro" align="right">'.$v['tuslah'].'</td>
                    <td align="right" type="math">=(c4*c6)+c7</td>
                    <td type="co">'.$v['signa'].'</td>
                    <td type="ro">'.$v['signaplus'].'</td>      <!-- kebutuhan omni, type diubah dari co > ro -->
                    <td type="co">'.$v['dosis'].'</td>          <!-- kebutuhan omni, type diubah dari ed > co -->
                    <td type="co">'.$v['warning'].'</td>

                    <td style="display:none;" type="ed">'.$v['kode_brg'].'</td>
                    <td style="display:none;" type="ed">'.$kode_satuan.'</td>
                    <td style="display:none;" type="ed">'.$v['jamin'].'</td>
                    <td style="display:none;" type="ed">'.$v['stok'].'</td>
                    <td style="display:none;" type="ed">'.$v['harga_std'].'</td>
                    <td style="display:none;" type="ed">'.stripslashes($v['satuan_brg']).'</td>
                    <td style="display:none;" type="ed">'.$v['harga_prsh'].'</td>

                    <td type="ch" style="text-align:center; visibility: hidden;">'.$v['is_order'].'</td>

                    <td style="display:none;" type="ed">'.$v['satuan_dosis'].'</td>
                    <td style="display:none;" type="ed">'.$v['satuan_default'].'</td>
                    <td style="display:none;" type="ro">'.$v['kode_trans_d_daily'].'</td>

                    <td style="display:none;" type="ed">'.$v['lama_penggunaan'].'</td> <!-- kebutuhan omni index:24 -->
                    <td style="display:none;" type="ed">'.$v['satuan_pakai'].'</td> <!-- kebutuhan omni index:25 -->

                    <td style="display:none;" type="ed">'.$v['ppid'].'</td> <!-- ppid index:26 -->
                    <td style="display:none;" type="ed">'.$v['jml_paket'].'</td> <!-- jml_paket index:27 -->

                    <td style="display:none;" type="ed">'.$v['obat7'].'</td> <!-- setup723 : obat7 index:28-->
                    <td style="display:none;" type="ed">'.$v['obat23'].'</td> <!-- setup723 : obat23 index:29-->
                  </tr>';
                
            if($v['kode_brg'] != '')
            {
              $tpl->assignDynamic('row',array('VROW' => $vrow));
            }
            else
            {
              $tpl->assignDynamic('row',array('VROW' => ''));
            }

            if($v['racikan'] && is_array($v['racikan'])) 
            {
              $head = ++$k;
              $x = 0;
              $qty_header = array();
              foreach ($v['racikan'] as $kk=>$vv) 
              {
                $data_dosis = str_replace("\\", "", $vv['satuan_dosis']);

                $data_dosis = json_decode($data_dosis);

                $konversi = $data_dosis->$vv['kode_satuan'];

                $count = ++$k;

                if($vv['parentId']!='') # isi detail racikan
                {
                  $trId   = $vv['srowId'].'" class="'.($kk+1).'" title="'.$vv['parentId'];
                  $image  = '<img src="images/tree1.gif" border="0" style="border:none;">';
                  $nomor  = ($head).'.'.($kk);
                  $nama   = stripslashes($vv['nama_brg']);

                  if ($vv['kode_satuan'] == $vv['satuan_default'])
                  {
                    $qty_anak_racikan = ceil($vv['qty'] * $qty_header[$vv['parentId']]) * $vv['harga'];
                    $subtotal = $qty_anak_racikan + $vv['tuslah'];
                  }
                  else 
                  {
                    $satuan_dosis = $konversi[0] == '' ? 1 : $konversi[0];
                    $qty_anak_racikan = ceil($vv['qty'] / $satuan_dosis * $qty_header[$vv['parentId']]);
                    $subtotal = ($qty_anak_racikan * $vv['harga']) + $vv['tuslah'];
                  }
                }
                elseif($vv['parentId'] == '')
                {
                  # header racikan
                  $trId   = $vv['srowId'].'" class="'.($kk+1).'" title="'.$vv['srowId'];
                  $image  = $head;
                  $nomor  = '';
                  $nama   = stripslashes($vv['nama']);

                  // $qty_racikan = $vv['qty'];
                  // $subtotal = (ceil($vv['qty']) * $vv['harga']) + $vv['tuslah'];
                  $subtotal = (ceil($vv['qty']) * $vv['harga']) + $vv['tuslah'];
                  $qty_header[$vv['srowId']] = $vv['qty'];
                }

                $cek_vit = $base->db->GetOne("SELECT kode_golongan
                                              FROM mst_barang b, mst_golongan a
                                              WHERE a.kode_golongan = b.kode_golbrg
                                                AND (
                                                  LOWER(a.golongan) LIKE '%vitamin%'
                                                  OR LOWER(a.golongan) LIKE '%suplemen%'
                                                  OR LOWER(a.golongan) LIKE '%supplemen%'
                                                  OR LOWER(a.golongan) LIKE '%vaksin%'
                                                  OR LOWER(a.golongan) LIKE '%vaccine%'
                                                ) AND b.kode_brg = ?", array($vv['kode_brg']));
                $red_warna = "";
                if ($cek_vit != '') $red_warna = "background-color: #FF9966";

                $vracikan_blank = '<tr id="'.$trId.'" style="'.$red_warna.'">                  
                                    <td type="ro">'.$image.'</td>
                                    <td type="ro">'.$nomor.'</td>
                                    <td type="ch" style="text-align:center"></td>
                                    <td type="ro">'.$nama.'</td>
                                    <td type="ed">'.$vv['qty'].'</td>
                                    <td id="kdsatuan" type="coro">'.$vv['kode_satuan'].'</td>
                                    <td align="right" type="edn">'.$vv['harga'].'</td>
                                    <td type="ro" align="right">'.$vv['tuslah'].'</td>
                                    <!--td align="right" type="math">=(c4*c6)+c7</td-->
                                    <td align="right" type="math">'.$subtotal.'</td>
                                    <td type="co">'.$vv['signa'].'</td>
                                    <td type="ro">'.$vv['signaplus'].'</td> <!-- kebutuhan omni, type diubah dari co > ro -->
                                    <td type="co">'.$vv['dosis'].'</td> <!-- kebutuhan omni, type diubah dari ed > co -->
                                    <td type="co">'.$vv['warning'].'</td>

                                    <td style="display:none;" type="ed">'.$vv['kode_brg'].'</td>
                                    <td style="display:none;" type="ed">'.$vv['reff_date'].'</td>
                                    <td style="display:none;" type="ed">'.$vv['jamin'].'</td>
                                    <td style="display:none;" type="ed">'.$vv['stok'].'</td>
                                    <td style="display:none;" type="ed">'.$vv['harga_std'].'</td>
                                    <td style="display:none;" type="ed">'.stripslashes($vv['satuan_brg']).'</td>
                                    <td style="display:none;" type="ed">'.$vv['harga_prsh'].'</td>

                                    <td type="ch" style="text-align:center; visibility: hidden;"></td>

                                    <td style="display:none;" type="ed">'.$vv['satuan_dosis'].'</td>
                                    <td style="display:none;" type="ed">'.$vv['satuan_default'].'</td>
                                    <td style="display:none;" type="ro">'.$vv['kode_trans_d_daily'].'</td>

                                    <td style="display:none;" type="ed">'.$vv['lama_penggunaan'].'</td> <!-- kebutuhan omni index:24 -->
                                    <td style="display:none;" type="ed">'.$vv['satuan_pakai'].'</td> <!-- kebutuhan omni index:25 -->

                                    <td style="display:none;" type="ed">'.$vv['ppid'].'</td> <!-- ppid index:26 -->
                                    <td style="display:none;" type="ed">'.$vv['jml_paket'].'</td> <!-- jml_paket index:27 -->

                                    <td style="display:none;" type="ed">'.$vv['obat7'].'</td> <!-- setup723 : obat7 index:28-->
                                    <td style="display:none;" type="ed">'.$vv['obat23'].'</td> <!-- setup723 : obat23 index:29-->
                                  </tr>';

                $tpl1->assignDynamic('racikan', array('VRACIKAN' => $vracikan."\r\n".$vracikan_blank));
                $tpl1->parseConcatDynamic('racikan');
                $x++;
              }       
            } 
            else 
            {
              $tpl1->assignDynamic('racikan', array('VRACIKAN' => ''));
              $tpl1->parseConcatDynamic('racikan');
            }

            $tpl->parseConcatDynamic('row');
            $tpl2->emptyParsedPage();
            $z++;
            $w++;
          }
      }
    }

    $noResep = '';
    if($this->get_var('mode')=='edit_resep' && $this->get_var('actInp') != 'deleteSuccess')
    {
      $noResep = $this->getNumberResep($base,$kode);
    }

    $this->_static_transaksi_apotek($base, $tpl);
    $this->_dynamic_transaksi_apotek($base, $tpl, $rs, $noResep,$formId);
    
    $tpl->Assign('vdept',$this->get_var('dept'));

    $this->tpl = $tpl;
  }/*}}}*/ 

  function sub_transaksi_apotek_3april2020($base)/*{{{*/
  {
    //if ($this->S['userdata']->pid==1)$base->db->debug=true;
    $tpl = $base->_get_tpl('transaksi_farmasi_add.html');
    $tpl1 =& $tpl->defineDynamicBlock('row');
    $tpl2 =& $tpl1->defineDynamicBlock('racikan');
    $kode_trans = $this->get_var('kode_trans');
    $kode_brg = $this->get_var('kode_brg');
    $rowId = $this->get_var('rid');
    $parentId = $this->get_var('parentid');
    $racik = $this->get_var('racik');   
    
    $sat_racikan = $base->dbgetone("SELECT ltrim(get_satuan_custom('OBT00000'))");
    
    $satuan = explode(' ',$sat_racikan);
    
    $sat = array();
      $sat['BKS'][] = "1";

    for($i=0; $i < count($satuan); $i++)
    {
      $data = explode(':', $satuan[$i]);
      $sat[$data[0]][] = $data[1];
    }
        
    $sat_racikan = json_encode($sat);
    
    $tpl->assign(array(
      'SAT_RACIKAN' => $sat_racikan,
    ));

    /* jika klik dari menu clear all session */
    if($this->get_var('info') == 'clear')
    {
      unset($_SESSION['sessPatient']);
      unset($_SESSION['sessOutPatient']);
      unset($_SESSION['sessEmployee']);
      unset($_SESSION['input_brg']);
      
      $_SESSION['sessPatient']    = array();
      $_SESSION['sessOutPatient'] = array();
      $_SESSION['sessEmployee']   = array();
      $_SESSION['input_brg']      = array();
    }
    
    /* s: edit data */
    if($this->get_var('mode') == 'edit_resep' && $this->get_var('actInp') != 'deleteSuccess') // jika mode edit maka isi datanya ke session
    {
      /* clear up the session */
      unset($_SESSION['sessPatient']);
      unset($_SESSION['sessEmployee']);
      unset($_SESSION['sessOutPatient']);
      unset($_SESSION['input_brg']);
      
      $_SESSION['sessPatient']    = array();
      $_SESSION['sessOutPatient'] = array();
      $_SESSION['sessEmployee']   = array();
      $_SESSION['input_brg']      = array();      
      
      $tanggal = $this->get_var('tgl');
      $kode_gk = $this->get_var('kode_gk');
      $kode = $this->get_var('kode');

      $sql = "SELECT a.banyak,ltrim(get_satuan_custom(a.kode_brg)) AS allsatuan,a.*,b.*,d.name_short
                ,c.doctor_id AS kode_dr,c.pid,c.is_inpatient
                ,c.ifirm_id,c.current_bed_nr as hbid,d.did,e.resep  
              FROM transaksi_d a
                LEFT JOIN transaksi b ON (b.kode_trans=a.kode_trans)
                JOIN regpatient c ON (b.noreg=c.regpid)
                JOIN department d ON (d.did=c.current_dept_nr)
                LEFT JOIN ops_diagnosa e ON (b.odid=e.odid)
              WHERE DATE(b.tanggal) = '$tanggal' 
                AND b.kode_trans = $kode AND b.kode_gk = $kode_gk
              ORDER BY a.kode_trans_d";
      $rs = $base->dbQuery($sql);
      
      if($rs->EOF)
        $tpl->Assign('Error','Tidak ada Data');

      $i = 1;
      $k = 0;

      while( !$rs->EOF )
      {
        if($rs->fields['kode_brg'] != 'OBT00000')
        {
          $banyak = $rs->fields['banyak'];
        }

        $noreg = $base->dbGetOne("SELECT no_reg FROM regpatient WHERE regpid='{$rs->fields['noreg']}'");
        $stok = $base->dbGetOne("SELECT get_item_qty_new('".rtrim($rs->fields['kode_brg'])."',$kode_gk,'".$rs->fields['kode_satuan']."','".$tanggal."',false) as qty");       
        $harga_std = $base->dbGetOne("SELECT selling FROM mst_harga_perusahaan dd WHERE (rtrim(dd.kode_brg)=rtrim('".$rs->fields['kode_brg']."') AND dd.fgid=1 AND dd.hcid=0) LIMIT 1");
        
        if($rs->fields['is_inpatient'] == 't')
        {
          $sqd = "SELECT class_name || ' ' || bed_prefix FROM vhotel_bed WHERE hbid=".$rs->fields['hbid'];
          $hcid = $base->dbGetOne("SELECT hcid FROM vhotel_bed WHERE hbid=".$rs->fields['hbid']);         
          $vdept = $base->dbGetOne($sqd);
          $asal = $base->getLang('Rawat Inap');
        }
        else
        {
          $vdept = $rs->fields['name_short'];
          $asal = $base->getLang('Rawat Jalan');
          $hcid = 0;
        }
      
        if($rs->fields['ifirm_id'] != '')
        {
          $hotel_classid = ($rs->fields['is_inpatient'] == 't') ? $hcid : 0;
          $firm_id = $rs->fields['ifirm_id'];
          $fgid = $base->dbGetOne("SELECT fgid FROM insurance_firm WHERE ifirm_id = $firm_id");
          $harga_prsh = $base->dbGetOne("SELECT selling 
                                          FROM mst_harga_perusahaan dd 
                                          WHERE (rtrim(dd.kode_brg) = rtrim('".$rs->fields['kode_brg']."') 
                                            AND dd.fgid = $fgid AND dd.hcid = $hotel_classid) LIMIT 1");
        }
      
        $patient = array();
        $patient['norm']        = $this->get_medical_record_id($rs->fields['pid']);
        $patient['no_reg']      = $noreg;
        $patient['nama_pasien'] = $rs->fields['nama_pasien'];
        $patient['no_telp']     = $rs->fields['notlp'];
        $patient['asal_pasien'] = $rs->fields['asal_pasien'];

        if($rs->fields['ifirm_id'] == 0 || $rs->fields['ifirm_id'] == '')
        { 
          $tipe = 'PASIEN UMUM';
          $ifirm_name = '';
        }
        else 
        {
          $tipe = 'PASIEN PERUSAHAAN';
          $ifirm_name = $this->get_firm_name($base,$rs->fields['ifirm_id']);
        }

        $patient['tipe_pasien']   = $tipe;
        $patient['dept']          = $vdept;
        $patient['penjamin']      = $ifirm_name;
        $patient['dr_id']         = $rs->fields['kode_dr'];
        $patient['dr_luar']       = $rs->fields['dr_luar'];
        $patient['hcid']          = $hcid;
        $patient['ifirm_id']      = $rs->fields['ifirm_id'];            
        $patient['jml_lbr_resep'] = $rs->fields['jml_lbr_resep'];
        $patient['pid']           = $rs->fields['pid'];
        $patient['resep']         = $rs->fields['resep'];

        if($rs->fields['kode_brg'] == 'OBT00000')
        {
          $data = array();
          $data['srowId']             = "node-".($i);
          $data['kode_brg']           = '';
          $data['nama']               = stripslashes($rs->fields['nama_barang']);
          $data['nama_brg']           = stripslashes($rs->fields['nama_barang']);
          $data['qty']                = str_replace('.00','',$rs->fields['banyak']);
          $data['tuslah']             = str_replace('.00','',$rs->fields['embalase']);
          $data['kode_satuan']        = $rs->fields['kode_satuan'];
          $data['harga']              = $rs->fields['harga_satuan'];
          $data['jamin']              = $rs->fields['is_dijamin'];

          $subtotal = $data['qty'] * $data['harga'];
          $data['subtotal']           = $subtotal;

          $data['stok_akhir']         = '';
          $data['signa']              = $rs->fields['signa'];
          #$data['signaplus'] = $rs->fields['signa_tambahan'];
          #$data['dosis'] = $rs->fields['dosis'];

          $data['signaplus']          = $rs->fields['waktu_minum']; # penyesuaian omni
          $data['dosis']              = $rs->fields['waktu_minum_tambahan']; # penyesuaian omni

          # penyesuaian omni
          $data['lama_penggunaan']    = $rs->fields['lama_penggunaan'] ? $rs->fields['lama_penggunaan'] : (trim($rs->fields['signa']) ? trim($rs->fields['signa'])[0] : '');
          $data['satuan_pakai']       = $rs->fields['satuan_pakai'];

          $data['warning']            = $rs->fields['peringatan'];
          $data['stok']               = '';
          $data['harga_std']          = '';
          $data['kode_trans_d_daily'] = $rs->fields['kode_trans_d_daily'];
          
          $satuan = explode(' ',$rs->fields['allsatuan']);
          
          $sat = array();
          for($l=0; $l < count($satuan); $l++)
          {
            $datas = explode(':', $satuan[$l]);
            $sat[$datas[0]][] = $datas[1];
          }
          
          $kode_satuan = json_encode($sat);
          
          $data['satuan_brg'] = $kode_satuan;
          $data['harga_prsh'] = '';

          /* list obat / barang */
          $_SESSION['input_brg'][$k]['racikan'][] = $data;
        }
        else
        {       
          $satuan = explode(' ',$rs->fields['allsatuan']);
          
          $sat = array();
          for($l=0; $l < count($satuan); $l++)
          {
            $datas = explode(':', $satuan[$l]);
            $sat[$datas[0]][] = $datas[1];
          }
          
          $kode_satuan = json_encode($sat);
          
          $data = array();
          $data['srowId']             = "node-".$i;
          $data['kode_brg']           = $rs->fields['kode_brg'];
          $data['nama_brg']           = stripslashes($rs->fields['nama_barang']);
          $data['qty']                = str_replace('.00','',$rs->fields['banyak']);
          $data['tuslah']             = str_replace('.00','',$rs->fields['embalase']);
          $data['kode_satuan']        = $rs->fields['kode_satuan'];
          $data['harga']              = $rs->fields['harga_satuan'];
          $data['jamin']              = $rs->fields['is_dijamin'];

          $subtotal = $data['qty'] * $data['harga'];
          $data['subtotal']           = $subtotal;

          $data['stok_akhir']         = '';
          $data['signa']              = $rs->fields['signa'];
          #$data['signaplus']           = $rs->fields['signa_tambahan']; # penyesuaian omni
          #$data['dosis']               = $rs->fields['dosis']; # penyesuaian omni

          $data['signaplus']          = $rs->fields['waktu_minum']; # penyesuaian omni
          $data['dosis']              = $rs->fields['waktu_minum_tambahan']; # penyesuaian omni
          # penyesuaian omni
          $data['lama_penggunaan']    = $rs->fields['lama_penggunaan'] ? $rs->fields['lama_penggunaan'] : (trim($rs->fields['signa']) ? trim($rs->fields['signa'])[0] : '');
          $data['satuan_pakai']       = $rs->fields['satuan_pakai'];

          $data['warning']            = $rs->fields['peringatan'];
          $data['stok']               = ($stok + $banyak);
          $data['harga_std']          = $harga_std;
          $data['satuan_brg']         = $kode_satuan;
          $data['harga_prsh']         = $harga_prsh;
          $data['is_order']           = ($rs->fields['is_order'] == 't') ? '1' : '0';
          $data['kode_trans_d_daily'] = $rs->fields['kode_trans_d_daily'];
          $data['ppid']               = $rs->fields['ppid'];
          $data['jml_paket']          = $data['qty'];

          /* list obat / barang */
          $_SESSION['input_brg'][] = $data;
        }

        if($rs->fields['asal_pasien'] == 'OTC')
        { 
          /* patient */
          $patient['fgid_jp'] = $rs->fields['fgid_jp'];
          $_SESSION['sessEmployee'][0] = $patient;
        }
        else if($rs->fields['asal_pasien'] == 'Rawat Inap')
        {
          /* patient */
          $_SESSION['sessPatient'][0] = $patient;
        }
        else if($rs->fields['asal_pasien'] == 'Rawat Jalan')
        {
          /* patient */
          $_SESSION['sessOutPatient'][0] = $patient;
        }
        
        $sqlpuyer = "SELECT a.*, c.kode_satuan AS kode_satuan_default, c.satuan_dosis, c.dosis
                     FROM transaksi_puyer_d a
                       JOIN transaksi_d b ON (b.kode_trans_d=a.kode_trans_d)
                       JOIN mst_barang c ON(a.kode_brg=c.kode_brg)
                     WHERE b.kode_trans_d = ".$rs->fields['kode_trans_d'];
        $res = $base->dbQuery($sqlpuyer);
        
        if($res->numRows() > 0)
        {
          $j = 1;
          $arr = array();
          $nomor = ++$i;

          while( !$res->EOF )
          {
            $stok = $base->dbGetOne("select get_item_qty_new('".rtrim($res->fields['kode_brg'])."',$kode_gk,'".$res->fields['kode_satuan']."','".$tanggal."',false) as qty");
            $harga_std = $base->dbGetOne("SELECT selling FROM mst_harga_perusahaan WHERE (rtrim(kode_brg) = rtrim('".$res->fields['kode_brg']."') AND fgid = 1 AND hcid = 0) LIMIT 1");

            if($rs->fields['ifirm_id']!='')
            {
              $harga_prsh = $base->dbGetOne("SELECT selling 
                                              FROM mst_harga_perusahaan 
                                              WHERE (rtrim(kode_brg) = rtrim('".$res->fields['kode_brg']."') AND fgid = $fgid AND hcid = $hotel_classid) LIMIT 1");
            }
  
            $data_satuan_dosis = array();
            
            if($res->fields['kode_satuan'] == $res->fields['kode_satuan_default'])        
            {
              $data_satuan_dosis[$res->fields['kode_satuan']][] = 1;
                
              if($res->fields['satuan_dosis'] != '') {
                $data_satuan_dosis[$res->fields['satuan_dosis']][] = $res->fields['dosis'];    
              }
            }
            else
            {
              if($res->fields['satuan_dosis']!='') {
                $data_satuan_dosis[$res->fields['satuan_dosis']][] = $res->fields['dosis'];
              }
              $data_satuan_dosis[$res->fields['kode_satuan_default']][] = 1;    
            }
                       
            $satuan_dosis = json_encode($data_satuan_dosis);

            if($res->fields['kode_brg']!='OBT00000') $arr['parentId'] = "node-".($nomor-1);

            $arr['srowId']          = ($res->fields['kode_brg'] == 'OBT00000') ? "node-".($nomor) : "node-".($nomor-1)."-".$j;
            $arr['nama']            = stripslashes($res->fields['nama_barang']);
            $arr['kode_brg']        = ($res->fields['kode_brg']=='OBT00000')?'':$res->fields['kode_brg'];
            $arr['nama_brg']        = stripslashes($res->fields['nama_barang']);
            $arr['qty']             = str_replace('.00','',$res->fields['banyak']);//number_format($res->fields['banyak']);
            $arr['tuslah']          = str_replace('.00','',$res->fields['embalase']);       
            $arr['kode_satuan']     = $res->fields['kode_satuan'];
            $arr['harga']           = $res->fields['harga_satuan'];
            $arr['jamin']           = $res->fields['is_dijamin']; 

            $subtotal = $arr['qty'] * $arr['harga'];
            $arr['subtotal']        = $subtotal;

            $arr['signa']           = '';
            $arr['signaplus']       = '';
            $arr['dosis']           = '';
            $arr['lama_penggunaan'] = ''; # penyesuaian omni
            $arr['satuan_pakai']    = ''; # penyesuaian omni
            $arr['warning']         = '';
            $arr['stok']            = ($stok + $res->fields['banyak']);
            $arr['harga_std']       = $harga_std;
            $arr['satuan_brg']      = $res->fields['kode_satuan'];
            $arr['harga_prsh']      = $harga_prsh;
            $arr['is_order']        = ($rs->fields['is_order']=='t') ? '1' : '0';
            $arr['satuan_dosis']    = $satuan_dosis;
            $arr['satuan_default']  = $res->fields['kode_satuan_default'];

            $_SESSION['input_brg'][$k]['racikan'][] = $arr;

            $j++;
            
            $res->moveNext();
          }
        }

        $rs->moveNext();
        $i++;
        $k++;
      }
    } /* END OF EDIT RESEP */

    $image = '';
    $errms = '';
    $def_row = '<tr id="node-0">                  
                  <td type="ro">1</td>
                  <td type="ro"></td>
                  <td type="ch" style="text-align:center"></td>
                  <td type="ro"></td>
                  <td type="ed"></td>
                  <td id="kdsatuan" type="coro"></td>
                  <td align="right" type="edn"></td>
                  <td type="ro" align="right"></td>
                  <td align="right" type="math">=c4*c6+c7</td>
                  <td type="co"></td>
                  <td type="ro"></td> <!-- kebutuhan omni, type diubah dari co > ro -->
                  <td type="co"></td> <!-- kebutuhan omni, type diubah dari ed > co -->
                  <td type="co"></td>

                  <td style="display:none;" type="ed"></td>
                  <td style="display:none;" type="ed"></td>
                  <td style="display:none;" type="ed"></td>
                  <td style="display:none;" type="ed"></td>
                  <td style="display:none;" type="ed"></td>
                  <td style="display:none;" type="ed"></td>
                  <td style="display:none;" type="ed"></td>

                  <td type="ch" style="text-align:center; visibility: hidden;"></td>

                  <td style="display:none;" type="ed"></td>
                  <td style="display:none;" type="ed"></td>
                  <td style="display:none;" type="ro"></td>

                  <td style="display:none;" type="ed"></td> <!-- kebutuhan omni index:24-->
                  <td style="display:none;" type="ed"></td> <!-- kebutuhan omni index:25-->

                  <td style="display:none;" type="ro"></td> <!-- ppid index:26-->
                  <td style="display:none;" type="ro"></td> <!-- jml_paket index:27-->

                  <td style="display:none;" type="ed"></td> <!-- setup723 : obat7 index:28-->
                  <td style="display:none;" type="ed"></td> <!-- setup723 : obat23 index:29-->
                </tr>';

    if ( $this->get_var('actInp') == '' && $this->get_var('mode') != 'edit_resep' )
    {
      $_SESSION['input_brg'] = array();
      $tpl->assignDynamic('row', array('VROW' => $def_row));      
      $tpl1->assignDynamic('racikan',array('VRACIKAN' => ''));
    }
    else if ( ($this->get_var('actInp') == 'deleteSuccess' && empty($_SESSION['input_brg'])) || ($this->get_var('actInp') == 'deleteSuccess' && $this->get_var('mode') == 'edit_resep') )
    {
      $tpl->assignDynamic('row', array('VROW' => $def_row));
      $tpl1->assignDynamic('racikan',array('VRACIKAN' => ''));
    }
    else
    {
      if($this->get_var('actInp') == 'insert') 
      {
        /* init new value to session*/
        /* check yang kosong */
        if(isset($_SESSION['input_brg']))
        {
          foreach ($_SESSION['input_brg'] as $k=>$v) 
          {
            if( $v['kode_brg']==''
                && $v['nama_brg']==''
                && $v['qty']==''
                && $v['kode_satuan']==''
                && $v['harga']==''
                && !isset($v['racikan'])
              ) {
                array_splice($_SESSION['input_brg'],$k);
            }
          }
        }
        
        if($this->get_var('md') == 'dailydose' && $this->get_var('kode_brg') == '')
        {
          $kode = $this->get_var('kode_trans_daily');
                    
          /*$sql = "SELECT ltrim(get_satuan_custom(b.kode_brg)) AS allsatuan,b.*
                    ,a.kode_trans,a.no_resep,a.asal_pasien,a.norm,b.kode_brg
                    ,b.banyak
                    ,b.kode_satuan,b.signa,b.kode_trans_d,b.nama_barang
                    ,b.duration,b.status,a.nama_pasien 
                    ,c.ifirm_id,c.is_inpatient,c.current_bed_nr as hbid,a.kode_gk, a.resep_manual, c.regpid
                  FROM transaksi_daily a
                    JOIN transaksi_daily_d b ON (a.kode_trans=b.kode_trans)
                    JOIN regpatient c ON (a.noreg_new=c.no_reg)                     
                  WHERE a.kode_trans = '$kode' 
                    AND (b.banyak*b.duration::numeric) > telah_diberi AND b.status <> '2' ---yang ditampilkan hanya yg outstanding saja jangan semua (b.banyak*b.duration::numeric)
                  ORDER BY a.kode_trans, b.kode_trans_d";*/

          $sql = "SELECT ltrim(get_satuan_custom(b.kode_brg)) AS allsatuan,b.*
                    ,a.kode_trans,a.no_resep,a.asal_pasien,a.norm,b.kode_brg
                    ,
                    (case when a.type_data = '1' and lower(b.kode_satuan) <> lower(b.satuan_dosis) then
                      b.banyak - (SELECT COALESCE(sum(x.banyak),0) 
                                  FROM transaksi_d x 
                                    JOIN transaksi y on x.kode_trans = y.kode_trans 
                                  WHERE y.kode_trans_daily = '$kode' AND x.kode_brg = b.kode_brg)
                      when a.type_data = '2' OR a.type_data = '3' then
                        b.banyak - (SELECT COALESCE(sum(x.banyak),0) 
                                    FROM transaksi_d x 
                                      JOIN transaksi y on x.kode_trans = y.kode_trans 
                                    WHERE y.kode_trans_daily = '$kode' AND x.kode_brg = b.kode_brg)
                      else 
                        b.banyak end) as banyak
                    ,b.kode_satuan,b.signa,b.kode_trans_d,b.nama_barang
                    ,b.duration,b.status,a.nama_pasien
                    ,c.ifirm_id,c.is_inpatient,c.current_bed_nr as hbid,a.kode_gk, a.resep_manual, c.regpid, b.satuan_dosis
                  FROM transaksi_daily a
                    JOIN transaksi_daily_d b ON (a.kode_trans=b.kode_trans)
                    JOIN regpatient c ON (a.noreg_new=c.no_reg)
                  WHERE a.kode_trans = '$kode'
                    AND (CASE WHEN a.type_data = '1' AND b.is_tipe_udd <> 't' THEN
                      b.banyak > (SELECT COALESCE(sum(x.banyak),0) 
                                  FROM transaksi_d x 
                                    JOIN transaksi y on x.kode_trans = y.kode_trans 
                                  WHERE y.kode_trans_daily = '$kode' AND x.kode_brg = b.kode_brg)
                     WHEN lower(b.kode_satuan) = lower(b.satuan_dosis) THEN 
                      ((b.banyak*b.duration::numeric) > COALESCE(telah_diberi,0))
                     ELSE
                      b.banyak > (SELECT COALESCE(sum(x.banyak),0) 
                                  FROM transaksi_d x 
                                    JOIN transaksi y on x.kode_trans = y.kode_trans 
                                  WHERE y.kode_trans_daily = '$kode' AND x.kode_brg = b.kode_brg)
                     END)
                    AND b.status <> '2' ---yang ditampilkan hanya yg outstanding saja jangan semua (b.banyak*b.duration::numeric)
                  ORDER BY a.kode_trans, b.kode_trans_d";
          
          $rs = $base->dbquery($sql);
            
          unset($_SESSION['sessPatient']);
          unset($_SESSION['sessOutPatient']);
          unset($_SESSION['sessEmployee']);
          unset($_SESSION['input_brg']);
              
          $_SESSION['sessPatient'] = array();
          $_SESSION['sessOutPatient'] = array();
          $_SESSION['sessEmployee'] = array();
          $_SESSION['input_brg'] = array();
          $_SESSION['sessEmployee'][0]['nama_pasien']=$rs->fields['nama_pasien'];

          $i = 1;
          $node = 0;
          $data = array();
          $tanggal = date('Y-m-d');
          $periode_date = $this->_get_tanggal_periode_tarif($base,$rs->fields['regpid'],'now()');
        
          if($rs->EOF)
          {                   
            $_SESSION['input_brg'] = array();
            $tpl->assignDynamic('row', array('VROW' => $def_row));      
            $tpl1->assignDynamic('racikan',array('VRACIKAN' => ''));
          } 
                    
          // $tuslah_paten = $base->dbGetOne("SELECT tuslah FROM mst_tuslah_obat WHERE id_tuslah=1");
                    
          while( !$rs->EOF )
          {
            $kode_gk = $rs->fields['kode_gk'];
            $stok = $base->dbGetOne("SELECT get_item_qty_new('".rtrim($rs->fields['kode_brg'])."',$kode_gk,'".$rs->fields['kode_satuan']."','".$tanggal."',false) as qty");           
            
            if($rs->fields['is_inpatient']=='t')
            {
              $hcid = $base->dbGetOne("SELECT hcid FROM vhotel_bed WHERE hbid=".$rs->fields['hbid']);                     
              $hcid = $base->dbGetOne("SELECT get_effective_hcid(".$hcid.", ".$rs->fields['regpid'].")");
              $asal = $base->getLang('Rawat Inap');
              $jp_tuslah = 2;
            }
            else
            {
              $hcid = 0;
              $asal = $base->getLang('Rawat Jalan');
              $jp_tuslah = 1;
            }
            
            # cek harga berjenjang maupun harga perusahaan        
            # jika pasien rawat jalan maka hcid=0, jika tidak ada penjamin maka fgid=1, ini adalah FATWA MUI tidak dapat diganggu gugat 
            $fgid = ($rs->fields['ifirm_id']=='')?'1':$base->dbGetOne("SELECT fgid FROM insurance_firm WHERE ifirm_id=".$rs->fields['ifirm_id']);
            
            # cari harga perusahaannya
            $harga_prsh = $base->dbGetOne("SELECT selling 
                                           FROM mst_harga_perusahaan dd 
                                           WHERE (rtrim(dd.kode_brg)=rtrim('".$rs->fields['kode_brg']."') AND dd.fgid=$fgid AND dd.hcid=$hcid) 
                                            AND periode_start <= '".$periode_date."' AND is_active = 't' AND selling > 0
                                           ORDER BY periode_start DESC
                                           LIMIT 1");
            
            # cari harga standard
            if(($harga_prsh=='') OR ($harga_prsh=='0'))           
              $harga_prsh = $base->dbGetOne("SELECT selling 
                                             FROM mst_harga_perusahaan dd 
                                             WHERE (rtrim(dd.kode_brg)=rtrim('".$rs->fields['kode_brg']."') AND dd.fgid=1 AND dd.hcid=$hcid) 
                                                AND periode_start <= '".$periode_date."' AND is_active = 't' AND selling > 0
                                              ORDER BY periode_start DESC
                                               LIMIT 1");

            $harga_std = $base->dbGetOne("SELECT selling 
                                          FROM mst_harga_perusahaan dd 
                                          WHERE (rtrim(dd.kode_brg)=rtrim('".$rs->fields['kode_brg']."') AND dd.fgid=1 AND dd.hcid=$hcid) 
                                            AND periode_start <= '".$periode_date."' AND is_active = 't' AND selling > 0
                                          ORDER BY periode_start DESC
                                          LIMIT 1");
            
            if($rs->fields['is_inpatient']=='t') 
            {
              if(strstr($rs->fields['status'], '2' ))
              {
                $rs->moveNext();
              }
    
              $s = "SELECT SUM(a.banyak) as jml 
                    FROM transaksi_d a, transaksi b, transaksi_daily c 
                    WHERE a.kode_trans=b.kode_trans 
                      AND b.kode_trans_daily=c.kode_trans
                      AND c.kode_trans='$kode' AND a.kode_brg='".$rs->fields['kode_brg']."'";
          
              $r = $base->dbquery($s);    
                
              $jmlperhari = ($rs->fields['banyak']*$rs->fields['duration']);
              $total = ($rs->fields['banyak']*$rs->fields['duration']);
                
              if($r->fields['jml']!='' && $r->fields['jml']==$total)
              {             
                $rs->moveNext();
                $s = "SELECT SUM(a.banyak) as jml 
                      FROM transaksi_d a, transaksi b, transaksi_daily c 
                      WHERE a.kode_trans=b.kode_trans 
                        AND b.kode_trans_daily=c.kode_trans
                        AND c.kode_trans='$kode' AND a.kode_brg='".$rs->fields['kode_brg']."'";
                $r = $base->dbquery($s);
              }
            }
                        
            $banyak = str_replace('.00','',$rs->fields['banyak']);
            $jumlah = str_replace('.00','',$rs->fields['jumlah']);
            # $qty = $banyak-$rs->fields['telah_diberi'];
            $qty = $banyak;
            
            $satuan = explode(' ',$rs->fields['allsatuan']);
          
            $sat = array();
            for($l=0;$l<count($satuan);$l++)
            {
              $datas = explode(':', $satuan[$l]);
              $sat[$datas[0]][] = $datas[1];
            }
            
            $kode_satuan = json_encode($sat);

            $node++;

            if($rs->fields['kode_brg'] == 'OBT00000')
            {
              $nama_brg_racikan = stripslashes($rs->fields['nama_barang']);
              $tipe_racikan = $base->dbgetone("SELECT tipe_racikan FROM mst_tipe_racikan WHERE lower('".$nama_brg_racikan."') LIKE lower(tipe_racikan)||'%'");
              $sql = "SELECT get_tuslah(2,'".$tipe_racikan."',".$jp_tuslah.",".$qty.")";    
              $tuslah_racikan = $base->dbgetone($sql);

              $data_head[$i]['srowId']              = "node-".$node;
              $data_head[$i]['kode_brg']            = '';
              $data_head[$i]['nama']                = $nama_brg_racikan;
              $data_head[$i]['nama_brg']            = $nama_brg_racikan;
              $data_head[$i]['qty']                 = $qty;
              $data_head[$i]['tuslah']              = $tuslah_racikan;
              $data_head[$i]['kode_satuan']         = $rs->fields['kode_satuan'];
              $data_head[$i]['harga']               = $harga_prsh;
              $data_head[$i]['jamin']               = $rs->fields['is_dijamin'];

              $subtotal                             = $data_head[$i]['qty'] * $data_head[$i]['harga'];
              $data_head[$i]['subtotal']            = $subtotal;

              $data_head[$i]['stok_akhir']          = $this->get_var('stok');
              $data_head[$i]['signa']               = $rs->fields['satuan_dosis'] ? $rs->fields['signa'] . ' ('.strtoupper($rs->fields['satuan_dosis']).')' : $rs->fields['signa'];

              # $data_head[$i]['signaplus']           = $rs->fields['signa_tambahan'];
              # $data_head[$i]['dosis']               = '';

              $data_head[$i]['signaplus']           = $rs->fields['waktu_minum']; # penyesuaian omni
              $data_head[$i]['dosis']               = $rs->fields['waktu_minum_tambahan']; # penyesuaian omni
              $data_head[$i]['lama_penggunaan']     = trim($rs->fields['signa']) ? trim($rs->fields['signa'])[0] : ''; # penyesuaian omni
              $data_head[$i]['satuan_pakai']        = $rs->fields['satuan_pakai']; # penyesuaian omni

              $data_head[$i]['warning']             = $rs->fields['peringatan'];
              $data_head[$i]['stok']                = $stok;

              $data_head[$i]['harga_std']           = $harga_std;
              $data_head[$i]['satuan_brg']          = $kode_satuan;
              $data_head[$i]['harga_prsh']          = $harga_prsh;
              $data_head[$i]['kode_trans_d_daily']  = $rs->fields['kode_trans_d'];

              $data[$i]['racikan'][0] = $data_head[$i];

              # B:detail racikan
              $sql_puyer = "SELECT b.banyak, c.kode_satuan AS kode_satuan_default, c.satuan_dosis, c.dosis,a.* 
                            FROM transaksi_daily_puyer_d a
                              JOIN transaksi_daily_d b ON (b.kode_trans_d=a.kode_trans_d)
                              JOIN mst_barang c ON(a.kode_brg=c.kode_brg)
                            WHERE b.kode_trans_d=".$rs->fields['kode_trans_d'];
              $rs_puyer = $base->dbQuery($sql_puyer);
              
              if( $rs_puyer->numRows() > 0 )
              {
                $j = 1;
                $hrg_header = 0;
                $data_child = array();
                $nomor = $kk;

                while( !$rs_puyer->EOF )
                {
                  $stok = $base->dbGetOne("SELECT get_item_qty_new('".rtrim($rs_puyer->fields['kode_brg'])."',$kode_gk,'".$rs_puyer->fields['kode_satuan']."','".$tanggal."',false) as qty"); 
                  
                  # cari harga perusahaannya
                  $harga_prsh = $base->dbGetOne("SELECT selling 
                                                 FROM mst_harga_perusahaan dd 
                                                 WHERE (rtrim(dd.kode_brg)=rtrim('".$rs_puyer->fields['kode_brg']."') AND dd.fgid=$fgid AND dd.hcid=$hcid) 
                                                  AND periode_start <= '".$periode_date."' AND is_active = 't' AND selling > 0
                                                 ORDER BY periode_start DESC
                                                 LIMIT 1");
                  
                  # cari harga standard
                  if(($harga_prsh=='') OR ($harga_prsh=='0'))           
                    $harga_prsh = $base->dbGetOne("SELECT selling 
                                                   FROM mst_harga_perusahaan dd 
                                                   WHERE (rtrim(dd.kode_brg)=rtrim('".$rs_puyer->fields['kode_brg']."') AND dd.fgid=1 AND dd.hcid=$hcid) 
                                                      AND periode_start <= '".$periode_date."' AND is_active = 't' AND selling > 0
                                                   ORDER BY periode_start DESC
                                                   LIMIT 1");
                             
                  $harga_std = $base->dbGetOne("SELECT selling 
                                                FROM mst_harga_perusahaan dd 
                                                WHERE (rtrim(dd.kode_brg)=rtrim('".$rs_puyer->fields['kode_brg']."') AND dd.fgid=1 AND dd.hcid=$hcid) 
                                                  AND periode_start <= '".$periode_date."' AND is_active = 't' AND selling > 0
                                                ORDER BY periode_start DESC
                                                LIMIT 1");
        
                  $data_satuan_dosis = array();
                  
                  if($rs_puyer->fields['kode_satuan']==$rs_puyer->fields['kode_satuan_default'])        
                  {
                    $data_satuan_dosis[$rs_puyer->fields['kode_satuan']][] = 1;
                    
                    if($rs_puyer->fields['satuan_dosis']!='')
                    $data_satuan_dosis[$rs_puyer->fields['satuan_dosis']][] = $rs_puyer->fields['dosis'];    
                  }
                  else
                  {
                    if($rs_puyer->fields['satuan_dosis']!='')
                    $data_satuan_dosis[$rs_puyer->fields['satuan_dosis']][] = $rs_puyer->fields['dosis'];
                    
                    $data_satuan_dosis[$rs_puyer->fields['kode_satuan_default']][] = 1;    
                  }
                  
                  $satuan_dosis = json_encode($data_satuan_dosis);

                  if($rs_puyer->fields['kode_brg']!='OBT00000') $data_child['parentId'] = "node-".($node);

                  $data_child['srowId']         = ($rs_puyer->fields['kode_brg']=='OBT00000')?"node-".($node):"node-".($node)."-".$j;
                  $data_child['nama']           = stripslashes($rs_puyer->fields['nama_barang']);
                  $data_child['kode_brg']       = ($rs_puyer->fields['kode_brg']=='OBT00000')?'':$rs_puyer->fields['kode_brg'];
                  $data_child['nama_brg']       = $data_child['kode_brg'].'-'.stripslashes($rs_puyer->fields['nama_barang']);
                  $data_child['qty']            = str_replace('.00','',$rs_puyer->fields['banyak']);
                  $data_child['tuslah']         = str_replace('.00','',$rs_puyer->fields['embalase']);        
                  $data_child['kode_satuan']    = $rs_puyer->fields['kode_satuan'];

                  $data_child['harga']          = $harga_prsh;
                  $data_child['jamin']          = $rs_puyer->fields['is_dijamin'];  

                  $subtotal = $data_child['qty'] * $data_child['harga'];
                  $data_child['subtotal']   = $subtotal;

                  $data_child['signa']          = '';

                  $data_child['signaplus']      = '';
                  $data_child['dosis']          = '';
                  $data_child['lama_penggunaan']= ''; # penyesuaian omni
                  $data_child['satuan_pakai']   = ''; # penyesuaian omni

                  $data_child['warning']        = '';
                  $data_child['stok']           = ($stok+$rs_puyer->fields['banyak']);
                  $data_child['harga_std']      = $harga_std;
                  $data_child['satuan_brg']     = $rs_puyer->fields['kode_satuan'];
                  $data_child['harga_prsh']     = $harga_prsh;
                  $data_child['satuan_dosis']   = $satuan_dosis;
                  $data_child['satuan_default'] = $rs_puyer->fields['kode_satuan_default'];

                  $data[$i]['racikan'][$j] = $data_child;

                  $j++;
                  $kk++;
                  
                  # B:hitung hrg header racikan
                  if($rs_puyer->fields['kode_satuan'] == $rs_puyer->fields['satuan_dosis'])
                  {
                    $jml_item = floatval($rs_puyer->fields['banyak']*$qty);
                    $jml_item = ceil($jml_item / $rs_puyer->fields['dosis']);
                  }
                  else
                  {
                    $jml_item = ceil($rs_puyer->fields['banyak'] * $qty);
                  }
                  $hrg_header += floatval($jml_item*$harga_prsh/$qty);
                  # E:hitung hrg header racikan
                  
                  $rs_puyer->moveNext();
                }

                # $node = +$j;
                
                $data[$i]['racikan'][0]['harga'] = $hrg_header; # itung ulang hrga header racikan
              }
              # E:detail racikan

            }
            else
            {
              $sql = "SELECT get_tuslah(1, '', ".$jp_tuslah.", ".floatval($qty).")";
              $tuslah_paten = $base->dbgetone($sql);

              $data[$i]['srowId']             = "node-".$node;
              $data[$i]['kode_brg']           = $rs->fields['kode_brg'];
              $data[$i]['nama_brg']           = $rs->fields['kode_brg'].'-'.stripslashes($rs->fields['nama_barang']);
              $data[$i]['qty']                = $qty;
              $data[$i]['tuslah']             = $tuslah_paten;
              $data[$i]['kode_satuan']        = $rs->fields['kode_satuan'];
              $data[$i]['harga']              = $harga_prsh;
              $data[$i]['jamin']              = $rs->fields['is_dijamin'];
                
              $subtotal                       = $data[$i]['qty'] * $data[$i]['harga'];
              $data[$i]['subtotal']           = $subtotal;

              $data[$i]['stok_akhir']         = $this->get_var('stok');
              $data[$i]['signa']              = $rs->fields['satuan_dosis'] ? $rs->fields['signa'] . ' ('.strtoupper($rs->fields['satuan_dosis']).')' : $rs->fields['signa'];
              
              # $data[$i]['signaplus']          = $rs->fields['signa_tambahan'];
              # $data[$i]['dosis']              = '';

              $data[$i]['signaplus']          = $rs->fields['waktu_minum']; # penyesuaian omni
              $data[$i]['dosis']              = $rs->fields['waktu_minum_tambahan']; # penyesuaian omni
              $data[$i]['lama_penggunaan']    = trim($rs->fields['signa']) ? trim($rs->fields['signa'])[0] : ''; # penyesuaian omni
              $data[$i]['satuan_pakai']       = $rs->fields['satuan_pakai']; # penyesuaian omni

              $data[$i]['warning']            = $rs->fields['peringatan'];
              $data[$i]['stok']               = $stok;

              $data[$i]['harga_std']          = $harga_std;
              $data[$i]['satuan_brg']         = $kode_satuan;
              $data[$i]['harga_prsh']         = $harga_prsh;
              $data[$i]['kode_trans_d_daily'] = $rs->fields['kode_trans_d'];
              $data[$i]['keterangan_obat']    = $rs->fields['keterangan_obat'];

              $data[$i]['ppid']               = $rs->fields['ppid'];
              $data[$i]['jml_paket']          = $qty;
            }

            $i++;
            $rs->moveNext();            
          }
          
        }
        else if( $this->get_var('mymd') == 'template_resep' && $this->get_var('tpid') != '' )
        {
          $temp = $base->dbQuery("SELECT * 
                                  FROM template_paket a, template_paket_d b, mst_barang c 
                                  WHERE a.tpid = b.tpid AND b.kode_brg = c.kode_brg AND a.tpid=".$this->get_var('tpid'));
                    
          if($temp->fields['tipe'] == '2') # Jika Ini adalah template Racikan
          {
            if ($this->_duplicate_record($temp->fields['title']))
            {
                # do nothing
            }
            else
            {
              $data_temp = split(':',$temp->fields['isi']);

              $reg = $base->dbQuery("SELECT * FROM regpatient WHERE no_reg='".$this->get_var('no_reg')."' LIMIT 1");                            
              $periode_date = $this->_get_tanggal_periode_tarif($base,$reg->fields['regpid'],'now()');

            // $tuslah = $base->dbGetOne("SELECT tuslah FROM mst_tuslah_obat WHERE id_tuslah = 2");

              $qty_default = 1;
              $satuan_default = 'BKS';
              $tipe_racikan = $base->dbGetOne("SELECT tipe_racikan FROM mst_tipe_racikan WHERE LOWER('".$satuan_default."') LIKE LOWER(tipe_racikan) || '%'");
              $jp_tuslah = $reg->fields['is_inpatient'] == 't' ? 2 : 1;
              $sql = "SELECT get_tuslah(2, '".$tipe_racikan."', ".$jp_tuslah.", ".$qty_default.")";
              $tuslah = $base->dbGetOne($sql);

              $arr = array();
              $arr['srowId']            = $rowId;
              $arr['nama']              = stripslashes($temp->fields['title']);
              $arr['kode_brg']          = ''; # hardcode ke racikan
              $arr['nama_brg']          = stripslashes($temp->fields['title']);
              $arr['qty']               = $qty_default;
              $arr['tuslah']            = $tuslah;        
              $arr['kode_satuan']       = $satuan_default; # hardcode dulu deh
              $arr['harga']             = 0;
              $arr['jamin']             = ($reg->fields['ifirm_id']!='')?'t':'';  
              
              $subtotal                 = 0;
              $arr['subtotal']          = $subtotal;

              $arr['stok_akhir']        = 0;
              $arr['signa']             = $this->get_var('signa');

              $arr['signaplus']         = $this->get_var('signaplus'); # penyesuaian omni
              $arr['dosis']             = $this->get_var('dosis'); # penyesuaian omni
              # penyesuaian omni
              $arr['lama_penggunaan']   = $this->get_var('lama_penggunaan','') ? $this->get_var('lama_penggunaan','') : ($this->get_var('signa') ? $this->get_var('signa')[0] : '');
              $arr['satuan_pakai']      = $this->get_var('satuan_pakai');

              $arr['warning']           = $this->get_var('warning');
              $arr['stok']              = $this->get_var('stok');
              $arr['harga_std']         = 0;
              $arr['satuan_brg']        = $satuan_default; # hardcode dulu
              $arr['harga_prsh']        = 0;
              
              # masukan ke session              
              $_SESSION['input_brg'][]['racikan'][] = $arr;

              $i = 1;

              foreach ($data_temp as $key => $v)
              {
                $items = split(';',$v);

                $stok = $base->dbGetOne("SELECT COALESCE(get_item_qty_new('".rtrim($items[0])."',".$this->get_var('kode_gk').",'".$items[3]."','".date('Y-m-d')."',false),0) as qty");

                if($rs->fields['is_inpatient'] == 't')
                {
                  $hcid = $base->dbGetOne("SELECT hcid FROM vhotel_bed WHERE hbid=".$reg->fields['current_bed_nr']);
                  $asal = $base->getLang('Rawat Inap');
                }
                else
                {
                  $hcid = 0;
                  $asal = $base->getLang('Rawat Jalan');
                }
                      
                # cek harga berjenjang maupun harga perusahaan
                # jika pasien rawat jalan maka hcid=0, jika tidak ada penjamin maka fgid=1, ini adalah FATWA MUI tidak dapat diganggu gugat 
                $fgid = ($reg->fields['ifirm_id'] == '') ? '1' : $base->dbGetOne("SELECT fgid FROM insurance_firm WHERE ifirm_id=".$reg->fields['ifirm_id']);
                      
                # cari harga perusahaannya
                $harga_prsh = $base->dbGetOne("SELECT selling 
                                                FROM mst_harga_perusahaan dd 
                                                WHERE (rtrim(dd.kode_brg)=rtrim('".$items[0]."') AND dd.fgid=$fgid AND dd.hcid=$hcid) 
                                                  AND periode_start <= '".$periode_date."' AND is_active = 't' AND selling > 0
                                                ORDER BY periode_start DESC
                                                LIMIT 1");

                # cari harga standard
                if(($harga_prsh=='') OR ($harga_prsh=='0')) {
                  $harga_prsh = $base->dbGetOne("SELECT selling 
                                                  FROM mst_harga_perusahaan dd 
                                                  WHERE (rtrim(dd.kode_brg)=rtrim('".$items[0]."') AND dd.fgid=1 AND dd.hcid=$hcid) 
                                                    AND periode_start <= '".$periode_date."' AND is_active = 't' AND selling > 0
                                                  ORDER BY periode_start DESC
                                                  LIMIT 1");
                }

                $sat[$items[3]][] = 1;

                $kode_satuan = json_encode($sat);

                $arr = array();
                $arr['srowId']              = $rowId.'-'.$i;
                $arr['parentId']            = $rowId;           
                $arr['nama']                = stripslashes($items[1]);
                $arr['kode_brg']            = $items[0];
                $arr['nama_brg']            = stripslashes($items[1]);
                $arr['qty']                 = $items[2];
                $arr['tuslah']              = '0';        
                $arr['kode_satuan']         = $items[3];
                $arr['harga']               = $harga_prsh;
                $arr['jamin']               = ($reg->fields['ifirm_id'] != '') ? 't' : '';  

                $subtotal                   = $arr['qty'] * $arr['harga'];
                $arr['subtotal']            = $subtotal;

                $arr['stok_akhir']          = $stok;
                $arr['signa']               = $items[4];

                $arr['signaplus']           = '';
                $arr['dosis']               = '';
                $arr['lama_penggunaan']     = trim($items[4]) ? trim($items[4])[0] : ''; # penyesuaian omni
                $arr['satuan_pakai']        = ''; # penyesuaian omni

                $arr['warning']             = '';
                $arr['stok']                = $stok;
                $arr['harga_std']           = $harga_std;
                $arr['satuan_brg']          = $kode_satuan;
                $arr['harga_prsh']          = $harga_prsh;

                if ($this->_duplicate_record($items[0],1))
                {
                  # do nothing deui wae
                }
                else
                {
                  foreach ($_SESSION['input_brg'] as $k => $v)
                  {
                    if (array_key_exists('racikan', $_SESSION['input_brg'][$k])) 
                    {
                      if($rowId==$v['racikan'][0]['srowId'])
                      {
                        $_SESSION['input_brg'][$k]['racikan'][] = $arr;
                      }
                    }
                  } 
                }
      
                $i++;
              } # end foreach
            }
          }
          else # Jika Ini adalah template PAKET
          {
            $is_paket = true;
            $reg = $base->dbQuery("SELECT * FROM regpatient WHERE no_reg='".$this->get_var('no_reg')."' LIMIT 1");
            $periode_date = $this->_get_tanggal_periode_tarif($base,$reg->fields['regpid'],'now()');

            // $tuslah = $base->dbGetOne("SELECT tuslah FROM mst_tuslah_obat WHERE id_tuslah=1");

            if($rs->fields['is_inpatient']=='t')
            {
              $hcid = $base->dbGetOne("SELECT hcid FROM vhotel_bed WHERE hbid=".$reg->fields['current_bed_nr']);
              $asal = $base->getLang('Rawat Inap');
            }
            else
            {
              $hcid = 0;
              $asal = $base->getLang('Rawat Jalan');
            }
              
            while( !$temp->EOF )
            {
              if ($this->_duplicate_record($temp->fields['kode_brg'])) $temp->movenext();
              else
              {
                $data = array();
                $stok = $base->dbGetOne("SELECT COALESCE(get_item_qty_new('".rtrim($temp->fields['kode_brg'])."',".$this->get_var('kode_gk').",'".$temp->fields['kode_satuan']."','".date('Y-m-d')."',false),0) as qty");
                                
                # cek harga berjenjang maupun harga perusahaan
                # jika pasien rawat jalan maka hcid=0, jika tidak ada penjamin maka fgid=1, ini adalah FATWA MUI tidak dapat diganggu gugat 
                $fgid = ($reg->fields['ifirm_id']=='')?'1':$base->dbGetOne("SELECT fgid FROM insurance_firm WHERE ifirm_id=".$reg->fields['ifirm_id']);
                      
                # cari harga perusahaannya
                $harga_prsh = $base->dbGetOne("SELECT selling 
                                                FROM mst_harga_perusahaan dd 
                                                WHERE (rtrim(dd.kode_brg)=rtrim('".$temp->fields['kode_brg']."') AND dd.fgid=$fgid AND dd.hcid=$hcid) 
                                                  AND periode_start <= '".$periode_date."' AND is_active = 't' AND selling > 0
                                                ORDER BY periode_start DESC
                                                LIMIT 1");

                # cari harga standard
                if(($harga_prsh == '') OR ($harga_prsh == '0'))
                {
                  $harga_prsh = $base->dbGetOne("SELECT selling 
                                                  FROM mst_harga_perusahaan dd 
                                                  WHERE (rtrim(dd.kode_brg)=rtrim('".$temp->fields['kode_brg']."') AND dd.fgid=1 AND dd.hcid=$hcid) 
                                                    AND periode_start <= '".$periode_date."' AND is_active = 't' AND selling > 0
                                                  ORDER BY periode_start DESC
                                                  LIMIT 1"); 
                }
                                
                $sat[$temp->fields['kode_satuan']][] = 1;
                $satuan = json_encode($sat);

                    $jp_tuslah = $reg->fields['is_inpatient'] == 't' ? 2 : 1;
                    $sql = "SELECT get_tuslah(1, '', ".$jp_tuslah.", ".floatval($temp->fields['vol']).")";
                    $tuslah = $base->dbGetOne($sql);
                            
                $data['srowId']               = $rowId;
                $data['kode_brg']             = $temp->fields['kode_brg'];
                $data['nama_brg']             = stripslashes($temp->fields['nama_brg']);
                $data['qty']                  = $temp->fields['vol'];
                $data['tuslah']               = $tuslah;
                $data['kode_satuan']          = $temp->fields['kode_satuan'];
                $data['harga']                = $harga_prsh;
                $data['jamin']                = ($reg->fields['ifirm_id']!='')?'t':'';
                
                $subtotal                     = $data['qty'] * $data['harga'];
                $data['subtotal']             = $subtotal;
                $data['stok_akhir']           = $stok;
                $data['signa']                = $temp->fields['signa'];

                $data['signaplus']            = '';
                $data['dosis']                = '';
                $data['lama_penggunaan']      = trim($temp->fields['signa']) ? trim($temp->fields['signa'])[0] : ''; # penyesuaian omni
                $data['satuan_pakai']         = ''; # penyesuaian omni

                $data['warning']              = '';
                $data['stok']                 = $stok;
                $data['harga_std']            = $harga_std;
                $data['satuan_brg']           = $satuan;
                $data['harga_prsh']           = $harga_prsh;

                $rowId++;
                                
                $_SESSION['input_brg'][] = $data;

                $temp->movenext();
              }
            }
          }
        }
        else
        {
          $data = array();          
          $data['srowId']             = $rowId;
          $data['kode_brg']           = $kode_brg;
          $data['nama_brg']           = stripslashes($this->get_var('nama_brg'));
          $data['qty']                = $this->get_var('qty', 0);
          $data['tuslah']             = $this->get_var('tuslah');
          $data['kode_satuan']        = $this->get_var('satuan');
          $data['harga']              = str_replace('.','',$this->get_var('harga', 0));
          $data['jamin']              = $this->get_var('jamin');
          
          $subtotal                   = $data['qty'] * $data['harga'];
          $data['subtotal']           = $subtotal;

          $data['stok_akhir']         = $this->get_var('stok');
          $data['signa']              = $this->get_var('satuan_pakai') ? $this->get_var('signa') .' ('.$this->get_var('satuan_pakai').')' : $this->get_var('signa');

          $data['signaplus']          = $this->get_var('signaplus'); # penyesuaian omni
          $data['dosis']              = $this->get_var('dosis'); # penyesuaian omni
          $data['lama_penggunaan']    = $this->get_var('lama_penggunaan','') ? $this->get_var('lama_penggunaan','') : (trim($this->get_var('signa','')) ? trim($this->get_var('signa',''))[0] : ''); # penyesuaian omni
          $data['satuan_pakai']       = $this->get_var('satuan_pakai'); # penyesuaian omni

          $data['warning']            = $this->get_var('warning');
          $data['stok']               = $this->get_var('stok');
          $data['harga_std']          = str_replace('.','',$this->get_var('harga_std'));
          $data['satuan_brg']         = stripslashes(html_entity_decode($this->get_var('kode_satuan')));
          $data['harga_prsh']         = str_replace('.','',$this->get_var('harga_prsh'));
          $data['is_order']           = $this->get_var('is_order');
        }
      }
      else if($this->get_var('actInp') == 'update') 
      {       
        # $this->_updateSession($base, $tpl);
        # return '';
      } 
      else if($this->get_var('actInp') == 'save') 
      {       
        $this->sub_actTransaction($base);
        return '';
      }
      else if($this->get_var('actInp') == 'save_debug') 
      {               
        $this->sub_actTransaction_debug($base);
        return '';
      }
      else if($this->get_var('actInp') == 'insert_racikan') 
      {
        if ($this->_duplicate_record($this->get_var('kode_brg'),1))
        {
          # do nothing
        }
        else
        {
          $arr = array();
          $arr['nama']            = stripslashes($this->get_var('nama'));
          $arr['kode_brg']        = $kode_brg;
          $arr['nama_brg']        = stripslashes($this->get_var('nama_brg'));
          $arr['qty']             = $this->get_var('qty', 0);
          $arr['tuslah']          = $this->get_var('tuslah');
          $arr['kode_satuan']     = $this->get_var('satuan');
          $arr['harga']           = str_replace('.','',$this->get_var('harga', 0));
          $arr['jamin']           = $this->get_var('jamin');

          $subtotal               = $arr['qty'] * $arr['harga'];
          $arr['subtotal']        = $subtotal;

          $arr['stok_akhir']      = $this->get_var('stok');
          $arr['signa']           = $this->get_var('satuan_pakai') ? $this->get_var('signa') . ' ('.$this->get_var('satuan_pakai').')' : $this->get_var('signa');

          $arr['signaplus']       = $this->get_var('signaplus'); # penyesuaian omni
          $arr['dosis']           = $this->get_var('dosis'); # penyesuaian omni
          $arr['lama_penggunaan'] = $this->get_var('lama_penggunaan','') ? $this->get_var('lama_penggunaan','') : (trim($this->get_var('signa','')) ? trim($this->get_var('signa',''))[0] : ''); # penyesuaian omni
          $arr['satuan_pakai']    = $this->get_var('satuan_pakai'); # penyesuaian omni

          $arr['warning']         = $this->get_var('warning');
          $arr['stok']            = $this->get_var('stok');
          $arr['harga_std']       = str_replace('.','',$this->get_var('harga_std'));
          $arr['satuan_brg']      = stripslashes(html_entity_decode($this->get_var('kode_satuan')));
          $arr['harga_prsh']      = str_replace('.','',$this->get_var('harga_prsh'));
          $arr['konversi_dosis']  = 1;

          # header

          if($racik != '' && $racik > 0 && $parentId != '')
          {
            $arr['srowId']   = $parentId.'-'.$racik;
            $arr['parentId'] = $parentId;
                        
            foreach ($_SESSION['input_brg'] as $k => $v) 
            {
              if (array_key_exists('racikan', $_SESSION['input_brg'][$k]))
              {
                $rs_dosis = $base->dbQuery("SELECT kode_satuan,satuan_dosis, dosis FROM mst_barang WHERE kode_brg='$kode_brg'");

                $data_satuan_dosis = array();

                $data_satuan_dosis[$rs_dosis->fields['kode_satuan']][] = 1;

                if($rs_dosis->fields['satuan_dosis'] != '')
                {
                  $data_satuan_dosis[$rs_dosis->fields['satuan_dosis']][] = $rs_dosis->fields['dosis'];
                }

                $satuan_dosis = json_encode($data_satuan_dosis);

                $arr['satuan_dosis'] = $satuan_dosis;
                $arr['satuan_default'] = $this->get_var('satuan');

                if($parentId==$v['racikan'][0]['srowId'])
                {
                  $_SESSION['input_brg'][$k]['racikan'][] = $arr;
                }
              }
            }                   
          }
          else
          {
            $arr['srowId'] = $rowId;
            $_SESSION['input_brg'][]['racikan'][] = $arr;
          }
        }
      }
            
      if ( $this->_duplicate_record($this->get_var('kode_brg')) )
      {
        $errmsg .= "\nWarning: Data yang sama telah berada dalam list.";      
      }
            
      if ( $errmsg == '' && $this->get_var('actInp') == 'insert' && ($this->get_var('md') == '' || $this->get_var('md') == 'edit_resep') ) # valid
      {       
        $_SESSION['input_brg'][] = $data;
      }
      else if($errmsg == '' && $this->get_var('actInp') == 'insert' && $this->get_var('md') == 'dailydose')
      {
        if( $this->get_var('kode_brg') == '' )
        {
          for($i=1; $i<=count($data); $i++)
          {
            $_SESSION['input_brg'][] = $data[$i];
          }
        }
        else
        {
          $_SESSION['input_brg'][] = $data;
        }
      }
      else if( $errmsg != '' && $this->get_var('actInp') == 'insert' )
      {
        # echo $errmsg;

        /*if(isset($_SESSION['input_brg']))
        {
          foreach ($_SESSION['input_brg'] as $k=>$v) 
          {                   
            if( $v['kode_brg']=="{$this->get_var('kode_brg')}"                              
                && !isset($v['racikan'])
              ) {
                //array_splice($_SESSION['input_brg'],$k,1);
                array_replace_recursive($_SESSION['input_brg'],$_SESSION['input_brg'][$k]
            }                   
          }
        }*/

        # $_SESSION['input_brg'] = array();
        # $_SESSION['input_brg'][] = $data;
        # do nothing aja kali yah....
      }

      $z = 1;
      $w = 0;

      if(isset($_SESSION['input_brg']) && $_SESSION['input_brg'] != '')
      {
        foreach ($_SESSION['input_brg'] as $k=>$v)
        {
          $racikan_header = '';
          
          if($v['kode_brg'] == 'OBT00000') $racikan_header = '#';
                        
          if( $this->get_var('mykode_brg') == 'OBT00000' AND $v['kode_brg'] == '' ) $kode_satuan = $sat_racikan;
          else $kode_satuan = $v['kode_satuan'];
                        
          $vrow = '<tr id="'.$v['srowId'].'">
                    <td type="ro">'.($k+1).'</td>
                    <td type="ro">'.$racikan_header.'</td>
                    <td type="ch" style="text-align:center"></td>
                    <td type="ro">'.stripslashes($v['nama_brg']).'</td>
                    <td type="ed">'.$v['qty'].'</td>
                    <td id="kdsatuan" type="coro">'.$v['kode_satuan'].'</td>
                    <td align="right" type="edn">'.$v['harga'].'</td>
                    <td type="ro" align="right">'.$v['tuslah'].'</td>
                    <td align="right" type="math">=(c4*c6)+c7</td>
                    <td type="co">'.$v['signa'].'</td>
                    <td type="ro">'.$v['signaplus'].'</td>      <!-- kebutuhan omni, type diubah dari co > ro -->
                    <td type="co">'.$v['dosis'].'</td>          <!-- kebutuhan omni, type diubah dari ed > co -->
                    <td type="co">'.$v['warning'].'</td>

                    <td style="display:none;" type="ed">'.$v['kode_brg'].'</td>
                    <td style="display:none;" type="ed">'.$kode_satuan.'</td>
                    <td style="display:none;" type="ed">'.$v['jamin'].'</td>
                    <td style="display:none;" type="ed">'.$v['stok'].'</td>
                    <td style="display:none;" type="ed">'.$v['harga_std'].'</td>
                    <td style="display:none;" type="ed">'.stripslashes($v['satuan_brg']).'</td>
                    <td style="display:none;" type="ed">'.$v['harga_prsh'].'</td>

                    <td type="ch" style="text-align:center; visibility: hidden;">'.$v['is_order'].'</td>

                    <td style="display:none;" type="ed">'.$v['satuan_dosis'].'</td>
                    <td style="display:none;" type="ed">'.$v['satuan_default'].'</td>
                    <td style="display:none;" type="ro">'.$v['kode_trans_d_daily'].'</td>

                    <td style="display:none;" type="ed">'.$v['lama_penggunaan'].'</td> <!-- kebutuhan omni index:24 -->
                    <td style="display:none;" type="ed">'.$v['satuan_pakai'].'</td> <!-- kebutuhan omni index:25 -->

                    <td style="display:none;" type="ed">'.$v['ppid'].'</td> <!-- ppid index:26 -->
                    <td style="display:none;" type="ed">'.$v['jml_paket'].'</td> <!-- jml_paket index:27 -->

                    <td style="display:none;" type="ed">'.$v['obat7'].'</td> <!-- setup723 : obat7 index:28-->
                    <td style="display:none;" type="ed">'.$v['obat23'].'</td> <!-- setup723 : obat23 index:29-->
                  </tr>';
                
            if($v['kode_brg'] != '')
            {
              $tpl->assignDynamic('row',array('VROW' => $vrow));
            }
            else
            {
              $tpl->assignDynamic('row',array('VROW' => ''));
            }

            if($v['racikan'] && is_array($v['racikan'])) 
            {
              $head = ++$k;
              $x = 0;

              foreach ($v['racikan'] as $kk=>$vv) 
              {
                $data_dosis = str_replace("\\", "", $vv['satuan_dosis']);

                $data_dosis = json_decode($data_dosis);

                $konversi = $data_dosis->$vv['kode_satuan'];

                $count = ++$k;

                if($vv['parentId']!='') # isi detail racikan
                {
                  $trId   = $vv['srowId'].'" class="'.($kk+1).'" title="'.$vv['parentId'];
                  $image  = '<img src="images/tree1.gif" border="0" style="border:none;">';
                  $nomor  = ($head).'.'.($kk);
                  $nama   = stripslashes($vv['nama_brg']);

                  if ($vv['kode_satuan'] == $vv['satuan_default'])
                  {
                    $qty_anak_racikan = ceil($vv['qty'] * $qty_racikan) * $vv['harga'];
                    $subtotal = $qty_anak_racikan + $vv['tuslah'];
                  }
                  else 
                  {
                    $satuan_dosis = $konversi[0] == '' ? 1 : $konversi[0];
                    $qty_anak_racikan = ceil($vv['qty'] / $satuan_dosis * $qty_racikan);
                    $subtotal = ($qty_anak_racikan * $vv['harga']) + $vv['tuslah'];
                  }
                }
                elseif($vv['parentId'] == '')
                {
                  # header racikan
                  $trId   = $vv['srowId'].'" class="'.($kk+1).'" title="'.$vv['srowId'];
                  $image  = $head;
                  $nomor  = '';
                  $nama   = stripslashes($vv['nama']);

                  $qty_racikan = $vv['qty'];
                  $subtotal = (ceil($vv['qty']) * $vv['harga']) + $vv['tuslah'];
                }

                $vracikan_blank = '<tr id="'.$trId.'">                  
                                    <td type="ro">'.$image.'</td>
                                    <td type="ro">'.$nomor.'</td>
                                    <td type="ch" style="text-align:center"></td>
                                    <td type="ro">'.$nama.'</td>
                                    <td type="ed">'.$vv['qty'].'</td>
                                    <td id="kdsatuan" type="coro">'.$vv['kode_satuan'].'</td>
                                    <td align="right" type="edn">'.$vv['harga'].'</td>
                                    <td type="ro" align="right">'.$vv['tuslah'].'</td>
                                    <!--td align="right" type="math">=(c4*c6)+c7</td-->
                                    <td align="right" type="math">'.$subtotal.'</td>
                                    <td type="co">'.$vv['signa'].'</td>
                                    <td type="ro">'.$vv['signaplus'].'</td> <!-- kebutuhan omni, type diubah dari co > ro -->
                                    <td type="co">'.$vv['dosis'].'</td> <!-- kebutuhan omni, type diubah dari ed > co -->
                                    <td type="co">'.$vv['warning'].'</td>

                                    <td style="display:none;" type="ed">'.$vv['kode_brg'].'</td>
                                    <td style="display:none;" type="ed">'.$vv['reff_date'].'</td>
                                    <td style="display:none;" type="ed">'.$vv['jamin'].'</td>
                                    <td style="display:none;" type="ed">'.$vv['stok'].'</td>
                                    <td style="display:none;" type="ed">'.$vv['harga_std'].'</td>
                                    <td style="display:none;" type="ed">'.stripslashes($vv['satuan_brg']).'</td>
                                    <td style="display:none;" type="ed">'.$vv['harga_prsh'].'</td>

                                    <td type="ch" style="text-align:center; visibility: hidden;"></td>

                                    <td style="display:none;" type="ed">'.$vv['satuan_dosis'].'</td>
                                    <td style="display:none;" type="ed">'.$vv['satuan_default'].'</td>
                                    <td style="display:none;" type="ro">'.$vv['kode_trans_d_daily'].'</td>

                                    <td style="display:none;" type="ed">'.$vv['lama_penggunaan'].'</td> <!-- kebutuhan omni index:24 -->
                                    <td style="display:none;" type="ed">'.$vv['satuan_pakai'].'</td> <!-- kebutuhan omni index:25 -->

                                    <td style="display:none;" type="ed">'.$vv['ppid'].'</td> <!-- ppid index:26 -->
                                    <td style="display:none;" type="ed">'.$vv['jml_paket'].'</td> <!-- jml_paket index:27 -->

                                    <td style="display:none;" type="ed">'.$vv['obat7'].'</td> <!-- setup723 : obat7 index:28-->
                                    <td style="display:none;" type="ed">'.$vv['obat23'].'</td> <!-- setup723 : obat23 index:29-->
                                  </tr>';

                $tpl1->assignDynamic('racikan', array('VRACIKAN' => $vracikan."\r\n".$vracikan_blank));
                $tpl1->parseConcatDynamic('racikan');
                $x++;
              }       
            } 
            else 
            {
              $tpl1->assignDynamic('racikan', array('VRACIKAN' => ''));
              $tpl1->parseConcatDynamic('racikan');
            }

            $tpl->parseConcatDynamic('row');
            $tpl2->emptyParsedPage();
            $z++;
            $w++;
          }
      }
    }

    $noResep = '';
    if($this->get_var('mode')=='edit_resep' && $this->get_var('actInp') != 'deleteSuccess')
    {
      $noResep = $this->getNumberResep($base,$kode);
    }
        
    $this->_static_transaksi_apotek($base, $tpl);
    $this->_dynamic_transaksi_apotek($base, $tpl, $rs, $noResep);
    
    $tpl->Assign('vdept',$this->get_var('dept'));

    $this->tpl = $tpl;
  }/*}}}*/  
  
  function sub_transaksi_apotek_GRID($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('transaksi_farmasi_add.html');
    $tpl1 =& $tpl->defineDynamicBlock('row');
    $tpl2 =& $tpl1->defineDynamicBlock('racikan');
    $kode_trans = $this->get_var('kode_trans');
    $kode_brg = $this->get_var('kode_brg');
    $rowId = $this->get_var('rid');
    $parentId = $this->get_var('parentid');
    $racik = $this->get_var('racik'); 
    $gridx = $this->get_var('lists');

    if($this->get_var('info')=='clear')
    {     
      $_SESSION['sessPatient'] = null;
      $_SESSION['sessOutPatient'] = null;
      $_SESSION['sessEmployee'] = null;     
    }
    
    if($this->get_var('mode')=='edit_resep' && $this->get_var('actInp') != 'deleteSuccess') // jika mode edit maka isi datanya ke session
    {     
      //clear up the session
      $_SESSION['sessPatient'] = null;
      $_SESSION['sessOutPatient'] = null;
      $_SESSION['sessEmployee'] = null;

      $tanggal = $this->get_var('tgl');
      $kode_gk = $this->get_var('kode_gk');
      $kode = $this->get_var('kode');
      //$sql = "SELECT a.*,b.* FROM transaksi a, transaksi_d b 
        //    WHERE DATE(a.tanggal) ='$tanggal' AND a.kode_trans=$kode AND kode_gk=$kode_gk";
      $sql = "SELECT a.banyak,ltrim(get_satuan_custom(a.kode_brg)) AS allsatuan,a.*,b.*,d.name_short
          ,c.doctor_id AS kode_dr,c.pid,c.is_inpatient
          ,c.ifirm_id,c.current_bed_nr as hbid,d.did 
          FROM transaksi_d a
            LEFT JOIN transaksi b ON (b.kode_trans=a.kode_trans)
            JOIN regpatient c ON (b.noreg=c.regpid)
            JOIN department d ON (d.did=c.current_dept_nr)
          WHERE 
            DATE(b.tanggal) ='$tanggal' AND b.kode_trans=$kode AND b.kode_gk=$kode_gk";
      #echo $sql;
      $rs = $base->dbQuery($sql);
      
      if($rs->EOF)
      {
        $tpl->Assign('Error','Tidak ada Data');
      }
      $i = 1;
      $k = 0;
      while(!$rs->EOF)
      {
        if($rs->fields['kode_brg']!='OBT00000')
        {
          $banyak = $rs->fields['banyak'];
        }
        $noreg = $base->dbGetOne("SELECT no_reg FROM regpatient WHERE regpid='{$rs->fields['noreg']}'");
        $stok = $base->dbGetOne("select get_item_qty_new('".rtrim($rs->fields['kode_brg'])."',$kode_gk,'".$rs->fields['kode_satuan']."','".$tanggal."',false) as qty");       
        $harga_std = $base->dbGetOne("SELECT selling FROM mst_harga_perusahaan dd WHERE (rtrim(dd.kode_brg)=rtrim('".$rs->fields['kode_brg']."') AND dd.fgid=1 AND dd.hcid=0) LIMIT 1");
        
        
        if($rs->fields['is_inpatient']=='t') {
          $sqd = "SELECT class_name || ' ' || bed_prefix FROM vhotel_bed WHERE hbid=".$rs->fields['hbid'];
          $hcid = $base->dbGetOne("SELECT hcid FROM vhotel_bed WHERE hbid=".$rs->fields['hbid']);         
          $vdept = $base->dbGetOne($sqd);
          $asal = $base->getLang('Rawat Inap');
        } else {
          $vdept = $rs->fields['name_short'];
          $asal = $base->getLang('Rawat Jalan');
          //$hcid = 0;//$rs->fields['did'];
          $hcid = ($rs->fields['did']!='')?$rs->fields['did']:0;
        }
      
        if($rs->fields['ifirm_id']!='')
        {
          $hotel_classid = ($rs->fields['is_inpatient']=='t')?$hcid:0;
          $firm_id = $rs->fields['ifirm_id'];
          $fgid = $base->dbGetOne("SELECT fgid FROM insurance_firm WHERE ifirm_id=$firm_id");
          $harga_prsh = $base->dbGetOne("SELECT selling FROM mst_harga_perusahaan dd WHERE (rtrim(dd.kode_brg)=rtrim('".$rs->fields['kode_brg']."') AND dd.fgid=$fgid AND dd.hcid=$hotel_classid) LIMIT 1");
        }
      
        $patient = array();
        $patient['norm'] = $this->get_medical_record_id($rs->fields['pid']);
        $patient['no_reg'] = $noreg;
        $patient['nama_pasien'] = $rs->fields['nama_pasien'];
        $patient['no_telp'] = $rs->fields['notlp'];
        $patient['asal_pasien'] = $rs->fields['asal_pasien'];
        if($rs->fields['ifirm_id']==0 || $rs->fields['ifirm_id']=='')
        { 
          $tipe = 'PASIEN UMUM';
          $ifirm_name = '';
        }
        else 
        {
          $tipe = 'PASIEN PERUSAHAAN';
          $ifirm_name = $this->get_firm_name($base,$rs->fields['ifirm_id']);
        }   
        $patient['tipe_pasien'] = $tipe;
        $patient['dept'] = $vdept;
        $patient['penjamin'] = $ifirm_name;
        $patient['dr_id'] = $rs->fields['kode_dr'];
        $patient['dr_luar'] = $rs->fields['dr_luar'];
        $patient['hcid'] = $hcid;
        $patient['ifirm_id'] = $rs->fields['ifirm_id'];           
        $patient['jml_lbr_resep'] = $rs->fields['jml_lbr_resep'];
        $patient['pid'] = $rs->fields['pid'];
        //echo ">>".$z."<br />";
        if($rs->fields['kode_brg']=='OBT00000')
        {
          $data = array();
          $data['srowId'] = "node-".($i);
          $data['kode_brg']   = '';
          $data['nama']   = stripslashes($rs->fields['nama_barang']);
          $data['nama_brg']   = stripslashes($rs->fields['nama_barang']);
          $data['qty']      = str_replace('.00','',$rs->fields['banyak']);//number_format($rs->fields['banyak']);
          $data['tuslah']     = str_replace('.00','',$rs->fields['embalase']);
          $data['kode_satuan'] = $rs->fields['kode_satuan'];
          $data['harga']      = $rs->fields['harga_satuan'];
          $data['jamin']    = $rs->fields['is_dijamin'];
          $subtotal = $data['qty'] * $data['harga'];
          $data['subtotal']   = $subtotal;
          $data['stok_akhir'] = '';
          $data['signa'] = $rs->fields['signa'];
          $data['signaplus'] = $rs->fields['signa_tambahan'];
          $data['dosis'] = $rs->fields['dosis'];
          $data['warning'] = $rs->fields['peringatan'];
          $data['stok'] = '';
          $data['harga_std'] = '';
          $data['satuan_brg'] = '';
          $data['harga_prsh'] = '';

          // list obat/barang
          $_SESSION['input_brg'][$k]['racikan'][] = $data;
        }
        else
        {       
          $satuan = explode(' ',$rs->fields['allsatuan']);
          
          $sat = array();
          for($l=0;$l<count($satuan);$l++)
          {
             $datas = explode(':', $satuan[$l]);
             $sat[$datas[0]][] = $datas[1];
          }
          
          $kode_satuan = json_encode($sat);
          
          $data = array();
          $data['srowId'] = "node-".$i;
          $data['kode_brg']   = $rs->fields['kode_brg'];
          $data['nama_brg']   = stripslashes($rs->fields['nama_barang']);
          $data['qty']      = str_replace('.00','',$rs->fields['banyak']);//number_format($rs->fields['banyak']);
          $data['tuslah']     = str_replace('.00','',$rs->fields['embalase']);
          $data['kode_satuan'] = $rs->fields['kode_satuan'];
          $data['harga']      = $rs->fields['harga_satuan'];
          $data['jamin']    = $rs->fields['is_dijamin'];
          $subtotal = $data['qty'] * $data['harga'];
          $data['subtotal']   = $subtotal;
          $data['stok_akhir'] = '';
          $data['signa'] = $rs->fields['signa'];
          $data['signaplus'] = $rs->fields['signa_tambahan'];
          $data['dosis'] = $rs->fields['dosis'];
          $data['warning'] = $rs->fields['peringatan'];
          $data['stok'] = ($stok+$banyak);
          $data['harga_std'] = $harga_std;
          $data['satuan_brg'] = $kode_satuan;
          $data['harga_prsh'] = $harga_prsh;

          // list obat/barang
          $_SESSION['input_brg'][] = $data;
        }
        if($rs->fields['asal_pasien']=='OTC')
        { 
          // patient
          $_SESSION['sessEmployee'][0] = $patient;
        }
        else if($rs->fields['asal_pasien']=='Rawat Inap')
        {
          // patient
          $_SESSION['sessPatient'][0] = $patient;       
        }
        else if($rs->fields['asal_pasien']=='Rawat Jalan')
        {
          // patient
          $_SESSION['sessOutPatient'][0] = $patient;
        }
        
        //print_r($patient);
        $sqlpuyer = "SELECT b.banyak,ltrim(get_satuan_custom(a.kode_brg)) AS allsatuan,a.* FROM transaksi_puyer_d a
                JOIN transaksi_d b ON (b.kode_trans_d=a.kode_trans_d)
                WHERE b.kode_trans_d=".$rs->fields['kode_trans_d'];
        #echo $sqlpuyer;
        $res = $base->dbQuery($sqlpuyer);
        
        if($res->numRows()>0)
        {
          $j=1;
          $arr = array();
          $nomor = ++$i;
          while(!$res->EOF)
          {           
            
            $stok = $base->dbGetOne("select get_item_qty_new('".rtrim($res->fields['kode_brg'])."',$kode_gk,'".$res->fields['kode_satuan']."','".$tanggal."',false) as qty");       
            $harga_std = $base->dbGetOne("SELECT selling FROM mst_harga_perusahaan dd WHERE (rtrim(dd.kode_brg)=rtrim('".$res->fields['kode_brg']."') AND dd.fgid=1 AND dd.hcid=0) LIMIT 1");
            if($rs->fields['ifirm_id']!='')
            {
              $harga_prsh = $base->dbGetOne("SELECT selling FROM mst_harga_perusahaan dd WHERE (rtrim(dd.kode_brg)=rtrim('".$res->fields['kode_brg']."') AND dd.fgid=$fgid AND dd.hcid=$hotel_classid) LIMIT 1");
            }

            $satuan = explode(' ',$res->fields['allsatuan']);
          
            $sat = array();
            for($l=0;$l<count($satuan);$l++)
            {
               $datas = explode(':', $satuan[$l]);
               $sat[$datas[0]][] = $datas[1];
            }
            
            $kode_satuan = json_encode($sat);
                        
            if($res->fields['kode_brg']!='OBT00000') $arr['parentId'] = "node-".($nomor-1);
            $arr['srowId'] = ($res->fields['kode_brg']=='OBT00000')?"node-".($nomor):"node-".($nomor-1)."-".$j;
            $arr['nama'] = stripslashes($res->fields['nama_barang']);
            $arr['kode_brg']   = ($res->fields['kode_brg']=='OBT00000')?'':$res->fields['kode_brg'];
            $arr['nama_brg']   = stripslashes($res->fields['nama_barang']);
            $arr['qty']     =  str_replace('.00','',$res->fields['banyak']);//number_format($res->fields['banyak']);
            $arr['tuslah']      = str_replace('.00','',$res->fields['embalase']);       
            $arr['kode_satuan'] = $res->fields['kode_satuan'];
            $arr['harga']     =  $res->fields['harga_satuan'];
            $arr['jamin']     =  $res->fields['is_dijamin'];  
            $subtotal = $arr['qty'] * $arr['harga'];
            $arr['subtotal']    = $subtotal;            
            $arr['signa'] = '';
            $arr['signaplus'] = '';
            $arr['dosis'] = '';
            $arr['warning'] = '';
            $arr['stok'] = ($stok+$res->fields['banyak']);
            $arr['harga_std'] = $harga_std;
            $arr['satuan_brg'] = $kode_satuan;
            $arr['harga_prsh'] = $harga_prsh;
            
            
            $_SESSION['input_brg'][$k]['racikan'][] = $arr;
            $j++;
            
            $res->moveNext();
          }
        }
        $rs->moveNext();
        $i++;
        $k++;
      }
    } // END OF EDIT RESEP
        
    $image = '';
    $errms = '';    
    $def_row = '<tr id="node-0">                  
            <td type="ro">1</td>
            <td type="ro"></td>
            <td type="ch" style="text-align:center"></td>
            <td></td>
            <td type="ed"></td>
            <td id="kdsatuan" type="ed"></td>
            <td align="right" type="ro"></td>
            <td type="ro" align="right"></td>
            <td align="right" type="math">=c4*c6+c7</td>
            <td type="coro"></td>
            <td type="coro"></td>
            <td type="coro"></td>                 
            <td type="coro"></td>
            <td style="display:none;" type="ed"></td>
            <td style="display:none;" type="ed"></td>
            <td style="display:none;" type="ed"></td>
            <td style="display:none;" type="ed"></td>
            <td style="display:none;" type="ed"></td>
            <td style="display:none;" type="ed"></td>
            <td style="display:none;" type="ed"></td>
            <td style="display:none;" type="ed"></td>
            <td style="display:none;" type="ed"></td>
            <td style="display:none;" type="ed"></td>
          </tr>';
    //$def_row = '';
    
    if($this->get_var('actInp') == '' && $this->get_var('mode')!='edit_resep')
    {
      $tpl->assignDynamic('row', array('VROW' => $def_row));      
      $tpl1->assignDynamic('racikan',array('VRACIKAN' => ''));
    } 
    elseif(($this->get_var('actInp') == 'deleteSuccess' && empty($_SESSION['input_brg'])) || ($this->get_var('actInp') == 'deleteSuccess' && $this->get_var('mode') == 'edit_resep'))
    {
      $tpl->assignDynamic('row', array('VROW' => $def_row));
      $tpl1->assignDynamic('racikan',array('VRACIKAN' => ''));
    }
    else
    {     
      //print_r($this->Q);
      if($this->get_var('actInp') == 'insert') 
      {         
        //echo 'kadieu';      
        //init new value to session 
        // check yagn kosong
        if(isset($gridx))
        {
          foreach ($gridx as $k=>$v) 
          {       
            if($v[13]==''
                && $v[3]==''
                && $v[4]==''
                && $v[5]==''
                && $v[6]==''
                //&& $v[1]!=''
              ) {
                array_splice($gridx,$k);
            }                   
          }
        }     
        
        if($this->get_var('md')=='dailydose' && $this->get_var('kode_brg')=='')
        {         
          $kode = $this->get_var('kode_trans_daily');
          $sql = "SELECT ltrim(get_satuan_custom(b.kode_brg)) AS allsatuan,b.*
              ,a.kode_trans,a.no_resep,a.asal_pasien,a.norm,b.kode_brg
              ,b.banyak,b.kode_satuan,b.signa,b.kode_trans_d,b.nama_barang
              ,b.duration,b.status,d.selling as harga
              ,c.ifirm_id,c.is_inpatient,c.current_bed_nr as hbid,a.kode_gk
              FROM transaksi_daily a
              JOIN transaksi_daily_d b ON (a.kode_trans=b.kode_trans)
              JOIN regpatient c ON (a.noreg_new=c.no_reg)             
              LEFT JOIN mst_harga_perusahaan d ON (b.kode_brg=d.kode_brg AND d.fgid=1 AND d.hcid=0)           
              WHERE a.kode_trans = '$kode'
              ORDER BY b.kode_brg";
          #echo $sql;
          $rs = $base->dbquery($sql);
          $i = 1;
          $data = array();
          $tanggal = date('Y-m-d');         
          while(!$rs->EOF)
          {
            $kode_gk = $rs->fields['kode_gk'];
            $stok = $base->dbGetOne("select get_item_qty_new('".rtrim($rs->fields['kode_brg'])."',$kode_gk,'".$rs->fields['kode_satuan']."','".$tanggal."',false) as qty");
            
            if($rs->fields['is_inpatient']=='t') {            
              $hcid = $base->dbGetOne("SELECT hcid FROM vhotel_bed WHERE hbid=".$rs->fields['hbid']);                     
              $asal = $base->getLang('Rawat Inap');
            } else {            
              $asal = $base->getLang('Rawat Jalan');            
            }
            
            
            if($rs->fields['ifirm_id']!='')
            {           
              $hotel_classid = ($rs->fields['is_inpatient']=='t')?$hcid:0;
              $firm_id = $rs->fields['ifirm_id'];
              $fgid = $base->dbGetOne("SELECT fgid FROM insurance_firm WHERE ifirm_id=$firm_id");
              $harga_prsh = $base->dbGetOne("SELECT selling FROM mst_harga_perusahaan dd WHERE (rtrim(dd.kode_brg)=rtrim('".$rs->fields['kode_brg']."') AND dd.fgid=$fgid AND dd.hcid=$hotel_classid) LIMIT 1");
            }
                        
            if(strstr($rs->fields['status'], 'STOP' ))
            {
              $rs->moveNext();
            }
            
            $banyak = str_replace('.00','',$rs->fields['banyak']);
            $jumlah = str_replace('.00','',$rs->fields['jumlah']);
            $qty = ($banyak*$jumlah);


            $s = "select SUM(a.banyak) as jml 
                from transaksi_d a, transaksi b, 
                transaksi_daily c 
                where a.kode_trans=b.kode_trans 
                AND b.kode_trans_daily=c.kode_trans
                AND c.kode_trans='$kode' AND a.kode_brg='".$rs->fields['kode_brg']."'";
            //echo $s;
            $r = $base->dbquery($s);    
            
            $jmlperhari = ($rs->fields['qty']*$rs->fields['duration']);
            $total = ($rs->fields['jumlah']*$rs->fields['qty']*$rs->fields['duration']);
            
            if($r->fields['jml']===$total)
            {
              $rs->moveNext();
            }
            
            $satuan = explode(' ',$rs->fields['allsatuan']);
          
            $sat = array();
            for($l=0;$l<count($satuan);$l++)
            {
               $datas = explode(':', $satuan[$l]);
               $sat[$datas[0]][] = $datas[1];
            }
            
            $kode_satuan = json_encode($sat);
            
            
            if($r->numRows()>0)
            {
              $qty = ($qty - $r->fields['jml']);
            }           

            $data[$i]['srowId'] = "node-".$i;
            $data[$i]['kode_brg']   = $rs->fields['kode_brg'];
            $data[$i]['nama_brg']   = $rs->fields['kode_brg'].'-'.stripslashes($rs->fields['nama_barang']);
            $data[$i]['qty']      =  $qty;
            $data[$i]['tuslah']     = $this->get_var('tuslah');
            $data[$i]['kode_satuan']  = $rs->fields['kode_satuan'];
            $data[$i]['harga']      = $rs->fields['harga'];
            $data[$i]['jamin']      = $rs->fields['is_dijamin'];
              
            $subtotal = $data[$i]['qty'] * $data[$i]['harga'];
            $data[$i]['subtotal']   = $subtotal;
            $data[$i]['stok_akhir'] = $this->get_var('stok');
            $data[$i]['signa'] = $rs->fields['signa'];
            $data[$i]['signaplus'] = $rs->fields['signa_tambahan'];
            $data[$i]['dosis'] = $rs->fields['dosis'];
            $data[$i]['warning'] = $rs->fields['peringatan'];
            $data[$i]['stok'] = $stok;
            $data[$i]['harga_std'] = $rs->fields['harga'];
            $data[$i]['satuan_brg'] = $kode_satuan;
            $data[$i]['harga_prsh'] = $harga_prsh;      
            $i++;
            $rs->moveNext();            
          }
          //print_r($data);
        }
        else
        {         
          $data = array();          
          $data[13]  = $kode_brg;
          $data[3]   = stripslashes($this->get_var('nama_brg'));
          $data[4]   = $this->get_var('qty', 0);
          $data[7]   = $this->get_var('tuslah');
          $data[5]  = $this->get_var('satuan');
          $data[6]    = str_replace('.','',$this->get_var('harga', 0));
          $data[15]   = $this->get_var('jamin');
          $data[9] = $this->get_var('signa');
          $data[10] = $this->get_var('signaplus');
          $data[11] = $this->get_var('dosis');
          $data[12] = $this->get_var('warning');
          $data[16] = $this->get_var('stok');
          $data[17] = str_replace('.','',$this->get_var('harga_std'));
          $data[18] = stripslashes($this->get_var('kode_satuan'));
          $data[19] = str_replace('.','',$this->get_var('harga_prsh'));
          $data[20] = $rowId;
          $data[21] = '';
          $data[22] = stripslashes($this->get_var('nama'));;
        }
      } 
      elseif($this->get_var('actInp') == 'update') 
      {       
        //$this->_updateSession($base, $tpl);
        #return '';
      } 
      elseif($this->get_var('actInp') == 'save') 
      {       
        $this->sub_actTransaction($base);
        return '';
      }
      elseif($this->get_var('actInp') == 'save_debug') 
      {               
        $this->sub_actTransaction_debug($base);
        return '';
      }
      elseif($this->get_var('actInp') == 'insert_racikan') 
      {       
        if ($this->_duplicate_record($this->get_var('kode_brg'),1))
        {
          //do nothing
          //echo 'kadieo';
        }
        else
        {
          $data = array();
          $data[3]   = stripslashes($this->get_var('nama'));
          $data[4]    = $this->get_var('qty', 0);
          $data[5]  = $this->get_var('satuan');
          $data[6]    = str_replace('.','',$this->get_var('harga', 0));
          $data[7]    = $this->get_var('tuslah');
          $data[9] = $this->get_var('signa');
          $data[10] = $this->get_var('signaplus');
          $data[11] = $this->get_var('dosis');
          $data[12] = $this->get_var('warning');
          $data[13]   = $kode_brg;
          $data[15]   = $this->get_var('jamin');
          $data[16] = $this->get_var('stok');
          $data[17] = str_replace('.','',$this->get_var('harga_std'));
          $data[18] = stripslashes($this->get_var('kode_satuan'));
          $data[19] = str_replace('.','',$this->get_var('harga_prsh'));
          $data[20] = $rowId;
          $data[21] = '';
          $data[22] = stripslashes($this->get_var('nama'));
          //$data['racikan'][] = $arr;
          // header
            
          if($racik!='' && $racik>0 && $parentId!='')
          {           
            $data[20] = $parentId.'-'.$racik;
            $data[21] = $parentId;
            $data[1] = $parentId.'-'.$racik;
            $gridx[] = $data;           
          }
          else
          {
            //$arr['parentId'] = $rowId;          
            $data[20] = $rowId;
            $data[1] = $rowId;            
            //$_SESSION['input_brg'][]['racikan'][] = $arr;
            $gridx[] = $data;
          }
        }
      }
            
      
      print_r($data);
        
      if ($this->_duplicate_record($this->get_var('kode_brg')))
        $errmsg .= "\nWarning: Data yang sama telah berada dalam list.";      
            
      if ($errmsg == '' && $this->get_var('actInp')=='insert' && ($this->get_var('md')=='' || $this->get_var('md')=='edit_resep'))//valid
      {       
        //$_SESSION['input_brg'][] = $data;
        $gridx[] = $data;
      }
      else if($errmsg == '' && $this->get_var('actInp')=='insert' && $this->get_var('md')=='dailydose')
      {
        if($this->get_var('kode_brg')=='')
        {
          for($i=1;$i<=count($data);$i++)
          {         
            //$_SESSION['input_brg'][] = $data[$i];
            $gridx[] = $data[$i];
          }
        }
        else
        {
          //$_SESSION['input_brg'][] = $data;
          $gridx[] = $data;
        }
      }
      else if($errmsg != '' && $this->get_var('actInp')=='insert')
      {

      }
      

      #echo '<br>kadieu</b>';

      $z = 1;
      $w = 0;
      
      foreach ($gridx as $k=>$v) 
      {
        $racikan_header='';
        if($v[13]=='OBT00000') $racikan_header = '#';
        $vrow = '<tr id="'.$v[20].'">
          <td type="ro">'.($k+1).'</td>
          <td type="ro">'.$racikan_header.'</td>
          <td type="ch" style="text-align:center"></td>
          <td>'.stripslashes($v[3]).'</td>
          <td type="ed">'.$v[4].'</td>
          <td id="kdsatuan" type="ed">'.$v[5].'</td>
          <td align="right" type="ro">'.$v[6].'</td>
          <td type="ro" align="right">'.$v[7].'</td>
          <td align="right" type="math">=c4*c6+c7</td>
          <td type="coro">'.$v[9].'</td>
          <td type="coro">'.$v[10].'</td>
          <td type="coro">'.$v[11].'</td>
          <td type="coro">'.$v[12].'</td>
          <td style="display:none;" type="ed">'.$v[13].'</td>
          <td style="display:none;" type="ed">'.$v[14].'</td>
          <td style="display:none;" type="ed">'.$v[15].'</td>
          <td style="display:none;" type="ed">'.$v[16].'</td>
          <td style="display:none;" type="ed">'.$v[17].'</td>
          <td style="display:none;" type="ed">'.stripslashes($v[18]).'</td>
          <td style="display:none;" type="ed">'.$v[19].'</td>
          <td style="display:none;" type="ed">'.$v[20].'</td>
          <td style="display:none;" type="ed">'.$v[21].'</td>
          <td style="display:none;" type="ed">'.$v[22].'</td>
          </tr>';
            
        if($v[13]!='')
        {
          $tpl->assignDynamic('row',array('VROW' => $vrow));
        }
        else
        {
          $tpl->assignDynamic('row',array('VROW' => ''));
        }
        
        //if($this->get_var('mode')=='edit_resep' || $this->get_var('md')=='edit_resep') $k=($k+1);
        if($v[1]!='') 
        {
          $head = ++$k;
          $x = 0;
          
          $count = ++$k;                          
          if($v[13]!='') // isi detail racikan
          {
            //$tambahan = '-'.$racik.'" class="'.($kk+1).'" title="'.$vv['parentId'];
            $trId = $v[20].'" class="'.($kk+1).'" title="'.$v[21];
            $image = '<img src="images/tree1.gif" border="0" style="border:none;">';
            $nomor = ($head).'.'.($kk);
            $nama = stripslashes($v[3]);              
          }
          elseif($v[13]=='')
          {
            // header racikan
            //$tambahan = '" class="'.($kk+1).'" title="'.$vv['srowId'];              
            //$trId = $v[20].'" class="'.($kk+1).'" title="'.$v[20];
            $trId = $v[20].'" class="'.($kk+1).'" title="'.$v[20];
            $image = $head;
            $nomor = '';
            $nama = $v[3];              
          }
                        
          //$this->_updateSessions2($v['racikan']);             
          //$vracikan_blank = '<tr id="'.$vv['srowId'].$tambahan.'">
          $vracikan_blank = '<tr id="'.$trId.'">                  
            <td type="ro">'.$image.'</td>
            <td type="ro">'.$nomor.'</td>
            <td type="ch" style="text-align:center"></td>
            <td>'.$nama.'</td>
            <td type="ed">'.$v[4].'</td>
            <td id="kdsatuan" type="ed">'.$v[5].'</td>
            <td align="right" type="ro">'.$v[6].'</td>
            <td type="ro" align="right">'.$v[7].'</td>
            <td align="right" type="math">=c4*c6+c7</td>
            <td type="coro">'.$v[9].'</td>
            <td type="coro">'.$v[10].'</td>
            <td type="coro">'.$v[11].'</td>
            <td type="coro">'.$v[12].'</td>
            <td style="display:none;" type="ed">'.$v[13].'</td>
            <td style="display:none;" type="ed">'.$v[14].'</td>
            <td style="display:none;" type="ed">'.$v[15].'</td>
            <td style="display:none;" type="ed">'.$v[16].'</td>
            <td style="display:none;" type="ed">'.$v[17].'</td>
            <td style="display:none;" type="ed">'.$v[18].'</td>
            <td style="display:none;" type="ed">'.$v[19].'</td>
            <td style="display:none;" type="ed">'.$v[20].'</td>
            </tr>';
          $tpl1->assignDynamic('racikan', array('VRACIKAN' => $vracikan."\r\n".$vracikan_blank));
          $tpl1->parseConcatDynamic('racikan');
        }
        else 
        {
          $tpl1->assignDynamic('racikan', array('VRACIKAN' => ''));
          $tpl1->parseConcatDynamic('racikan');
        }       
        $tpl->parseConcatDynamic('row');
        $tpl2->emptyParsedPage();
        $z++;
        $w++;
      }
    }
  
    $this->_static_transaksi_apotek($base, $tpl);
    $this->_dynamic_transaksi_apotek($base, $tpl, $rs); 
    $this->tpl = $tpl;
  }/*}}}*/      
  
  function sub_addRow($base)/*{{{*/
  {
    $rowId = $this->get_var('newId');
    $formId = $this->get_var('formId');
    $data = array();
    $data['srowId'] = $rowId;
    $data['kode_brg']   = '';
    $data['nama_brg']   = '';
    $data['qty']      = '';
    $data['kode_satuan']  = '';
    $data['harga']      = '';

    $_SESSION['input_brg_'.$formId][] = $data;
    die;
  }/*}}}*/
  
  // remove session dari proses addRow dan ketika insert racikan
  function sub_removeSession($base)/*{{{*/
  {
    $rowId = $this->get_var('rowid');
    $formId = $this->get_var('formId');
    
    if($rowId=='')
    {
      $_SESSION['input_brg_'.$formId] = array();
      $_SESSION['input_brg_'.$formId] = null;  
    }
    else
    {
      if(isset($_SESSION['input_brg_'.$formId]) && $_SESSION['input_brg_'.$formId]!='')
      { 
        foreach ($_SESSION['input_brg_'.$formId] as $k=>$v) 
        {
          // obat
          if($v['srowId']==$rowId) // delete row
          { 
            array_splice($_SESSION['input_brg_'.$formId],$k,1);
          }
        }
      }
    }
    //print_r($_SESSION['input_brg_'.$formId]);
    die;
  }/*}}}*/  

  // remove session dari proses addRow dan ketika insert racikan
  function sub_removeSessionObat($base)/*{{{*/
  {
    $_SESSION['input_brg'] = null;
    $_SESSION['input_brg'] = array();
    die;
  }/*}}}*/  

  
  // remove session dari proses addRow dan ketika insert racikan
  function sub_removeSessPatient($base)/*{{{*/
  {
    $_SESSION['sessPatient'] = null;
    $_SESSION['sessPatient'] = array();
    die;
  }/*}}}*/  
  
  
  function sub_deleteRow()/*{{{*/
  {
    $rowId = $this->get_var('rowId');
    $formId = $this->get_var('formId');
    
    if(isset($_SESSION['input_brg_'.$formId]) && $_SESSION['input_brg_'.$formId]!='')
    { 
    
      foreach ($_SESSION['input_brg_'.$formId] as $k=>$v) 
      {
        // obat
        if($v['srowId']==$rowId) // delete row
        { 
          array_splice($_SESSION['input_brg_'.$formId],$k,1);
        }
        //racikan
        if($v['racikan'] && is_array($v['racikan'])) 
        {
          $i = 0;
          $yay = count($_SESSION['input_brg_'.$formId][$k]['racikan']);
          foreach($v['racikan'] as $kk=>$vv)
          {
            // pastikan ini parent atau child ?
            if($vv['srowId']==$rowId && !isset($vv['parentId'])) // delete parent
            { 
              array_splice($_SESSION['input_brg_'.$formId][$k],'racikan',1);
              array_splice($_SESSION['input_brg_'.$formId],$k,1);
            }
            elseif($vv['srowId']==$rowId && isset($vv['parentId'])) // delete child
            {               
              $z = explode('-',$rowId);
              $newId = $z[0]."-".$z[1];
              array_splice($_SESSION['input_brg_'.$formId][$k]['racikan'],$kk,1);
              if($yay==($kk+1))
              {
                //do nothing
              }
              else
              {               
                //$_SESSION['input_brg_'.$formId][$k]['racikan'][$kk]['srowId'] = $newId."-".$i;
                // bugs: ketika delete row, 09-12-2010 02:25:24 
                for($j=0;$j<count($v['racikan'])-1;$j++)
                {           
                  if(isset($v['racikan'][$j]['parentId']) && $vv['parentId']==$v['racikan'][$j]['parentId'])
                  {
                    $_SESSION['input_brg_'.$formId][$k]['racikan'][$j]['srowId'] = $newId."-".$j;
                  }             
                }
              }               
            }
            $i++;
          }
        }
      }
    }
    //print_r($_SESSION['input_brg_'.$formId]);
    die;
  }/*}}}*/
  
  function sub_updateSession()/*{{{*/
  {
    $formId = $this->get_var('formId');
    $d = $this->get_var('datas');
    $data = explode("|", $d);
    
    //print_r($data);
    /*  Array
        (
          [0] => 0
          [1] => f
          [2] => 11ME-FOS-FOSAMAX PLUS TAB 4S
          [3] => 3
          [4] => TAB
          [5] => 15000
          [6] => 100
          [7] => 45100.00
          [8] => 
          [9] => ML
          [10] => 
          [11] => 
          [12] => 11ME-FOS
          [13] => 
          [14] => f
          [15] => 2
          [16] => 15000
          [17] => {"TAB":["1"],"BOX":["10"]}
          [18] => 
          [19] => node-1
        )
     ***/
    //print_r($_SESSION['input_brg']);
    if(isset($_SESSION['input_brg_'.$formId]) && $_SESSION['input_brg_'.$formId]!='')
    {             
      foreach ($_SESSION['input_brg_'.$formId] as $k=>$v) 
      {
        if($v['srowId']==$data[19] && $data[12]!="") // update session
        {
          $_SESSION['input_brg_'.$formId][$k]['kode_brg']  = $data[12];
          $_SESSION['input_brg_'.$formId][$k]['nama_brg']   = $data[2];
          $_SESSION['input_brg_'.$formId][$k]['qty']     = $data[3];
          $_SESSION['input_brg_'.$formId][$k]['tuslah']      = $data[6];       
          $_SESSION['input_brg_'.$formId][$k]['kode_satuan'] = $data[4];
          $_SESSION['input_brg_'.$formId][$k]['harga']     = $data[5];
          $_SESSION['input_brg_'.$formId][$k]['jamin']   = $data[1];           
          $_SESSION['input_brg_'.$formId][$k]['subtotal']    = $data[7];
          $_SESSION['input_brg_'.$formId][$k]['stok_akhir'] = $data[15];
          $_SESSION['input_brg_'.$formId][$k]['signa'] = $data[8];
          $_SESSION['input_brg_'.$formId][$k]['signaplus'] = $data[9];
          $_SESSION['input_brg_'.$formId][$k]['dosis'] = $data[10];
          $_SESSION['input_brg_'.$formId][$k]['warning'] = $data[11];
          $_SESSION['input_brg_'.$formId][$k]['stok'] = $data[15];
          $_SESSION['input_brg_'.$formId][$k]['harga_std'] = $data[16];
          $_SESSION['input_brg_'.$formId][$k]['satuan_brg'] = $data[17];
          $_SESSION['input_brg_'.$formId][$k]['harga_prsh'] = $data[18];
          $_SESSION['input_brg_'.$formId][$k]['lama_penggunaan'] = $data[20]; # penyesuaian omni
          $_SESSION['input_brg_'.$formId][$k]['satuan_pakai'] = $data[21]; # penyesuaian omni
          $_SESSION['input_brg_'.$formId][$k]['ppid'] = $data[22]; # ppid
          $_SESSION['input_brg_'.$formId][$k]['jml_paket'] = $data[23]; # jml_paket
          $_SESSION['input_brg_'.$formId][$k]['obat7'] = $data[24]; # setup723 : obat7
          $_SESSION['input_brg_'.$formId][$k]['obat23'] = $data[25]; # setup723 : obat23
        }
        
        if($v['racikan'] && is_array($v['racikan'])) 
        {
          foreach($v['racikan'] as $kk=>$vv)
          {
            // pastikan ini parent atau child ?
            if($vv['srowId']==$data[19] && !isset($vv['parentId'])) 
            {
              $_SESSION['input_brg_'.$formId][$k]['racikan'][$kk]['kode_brg']  = $data[12];
              $_SESSION['input_brg_'.$formId][$k]['racikan'][$kk]['nama_brg']   = $data[2];
              $_SESSION['input_brg_'.$formId][$k]['racikan'][$kk]['qty'] = $data[3];
              $_SESSION['input_brg_'.$formId][$k]['racikan'][$kk]['tuslah']  = $data[6];       
              $_SESSION['input_brg_'.$formId][$k]['racikan'][$kk]['kode_satuan'] = $data[4];
              $_SESSION['input_brg_'.$formId][$k]['racikan'][$kk]['harga'] = $data[5];
              $_SESSION['input_brg_'.$formId][$k]['racikan'][$kk]['jamin'] = $data[1];           
              $_SESSION['input_brg_'.$formId][$k]['racikan'][$kk]['subtotal']  = $data[7];
              $_SESSION['input_brg_'.$formId][$k]['racikan'][$kk]['stok_akhir'] = $data[15];
              $_SESSION['input_brg_'.$formId][$k]['racikan'][$kk]['signa'] = $data[8];
              $_SESSION['input_brg_'.$formId][$k]['racikan'][$kk]['signaplus'] = $data[9];
              $_SESSION['input_brg_'.$formId][$k]['racikan'][$kk]['dosis'] = $data[10];
              $_SESSION['input_brg_'.$formId][$k]['racikan'][$kk]['warning'] = $data[11];
              $_SESSION['input_brg_'.$formId][$k]['racikan'][$kk]['stok'] = $data[15];
              $_SESSION['input_brg_'.$formId][$k]['racikan'][$kk]['harga_std'] = $data[16];
              $_SESSION['input_brg_'.$formId][$k]['racikan'][$kk]['satuan_brg'] = $data[17];
              $_SESSION['input_brg_'.$formId][$k]['racikan'][$kk]['harga_prsh'] = $data[18];
              $_SESSION['input_brg_'.$formId][$k]['racikan'][$kk]['lama_penggunaan'] = $data[20]; # penyesuaian omni
              $_SESSION['input_brg_'.$formId][$k]['racikan'][$kk]['satuan_pakai'] = $data[21]; # penyesuaian omni
            }
            elseif($vv['srowId']==$data[19] && isset($vv['parentId'])) // 
            {
              $_SESSION['input_brg_'.$formId][$k]['racikan'][$kk]['kode_brg']  = $data[12];
              $_SESSION['input_brg_'.$formId][$k]['racikan'][$kk]['nama_brg']   = $data[2];
              $_SESSION['input_brg_'.$formId][$k]['racikan'][$kk]['qty']     = $data[3];
              $_SESSION['input_brg_'.$formId][$k]['racikan'][$kk]['tuslah']    = $data[6];       
              $_SESSION['input_brg_'.$formId][$k]['racikan'][$kk]['kode_satuan'] = $data[4];
              $_SESSION['input_brg_'.$formId][$k]['racikan'][$kk]['harga']     = $data[5];
              $_SESSION['input_brg_'.$formId][$k]['racikan'][$kk]['jamin']   = $data[1];           
              $_SESSION['input_brg_'.$formId][$k]['racikan'][$kk]['subtotal']    = $data[7];
              $_SESSION['input_brg_'.$formId][$k]['racikan'][$kk]['stok_akhir'] = $data[15];
              $_SESSION['input_brg_'.$formId][$k]['racikan'][$kk]['signa'] = $data[8];
              $_SESSION['input_brg_'.$formId][$k]['racikan'][$kk]['signaplus'] = $data[9];
              $_SESSION['input_brg_'.$formId][$k]['racikan'][$kk]['dosis'] = $data[10];
              $_SESSION['input_brg_'.$formId][$k]['racikan'][$kk]['warning'] = $data[11];
              $_SESSION['input_brg_'.$formId][$k]['racikan'][$kk]['stok'] = $data[15];
              $_SESSION['input_brg_'.$formId][$k]['racikan'][$kk]['harga_std'] = $data[16];
              $_SESSION['input_brg_'.$formId][$k]['racikan'][$kk]['satuan_brg'] = $data[17];
              $_SESSION['input_brg_'.$formId][$k]['racikan'][$kk]['harga_prsh'] = $data[18];
              $_SESSION['input_brg_'.$formId][$k]['racikan'][$kk]['lama_penggunaan'] = $data[20]; # penyesuaian omni
              $_SESSION['input_brg_'.$formId][$k]['racikan'][$kk]['satuan_pakai'] = $data[21]; # penyesuaian omni
              //$_SESSION['input_brg'][$k]['racikan'][$kk]['satuan_dosis'] = $data[21];
            }
          } 
        }
      }
    }   
    die;
  }/*}}}*/
  
  function sub_updateSession_LAMA($base)/*{{{*/
  {
    $rowId = $this->get_var('rowId');
    $oldValue = $this->get_var('oldValue');
    $newValue = $this->get_var('newValue');
    $cellId = $this->get_var('cellId');
    $subtot = $this->get_var('subtot');
    $parentId = $this->get_var('idParent');
    $total_parent = $this->get_var('totpar');
    
    $arr_cell = array(
      2 => 'jamin',
      3 => 'nama_brg',
      4 => 'qty',
      5 => 'kode_satuan',
      6 => 'harga',
      7 => 'tuslah',
      8 => 'subtotal',
      9 => 'signa',
      10 => 'signaplus',
      11 => 'dosis',
      12 => 'warning',
    );
    if(isset($_SESSION['input_brg']) && $_SESSION['input_brg']!='')
    {             
      foreach ($_SESSION['input_brg'] as $k=>$v) 
      {
        foreach($arr_cell as $key => $value)
        {
          // obat
          if($v['srowId']==$rowId) // update session
          {
            if($cellId==4)// qty di rubah
            {
              $_SESSION['input_brg'][$k]['subtotal'] = $subtot;
            }
            
            if($cellId==2)
            {
              if($newValue==1)
              {
                $newValue = 't';
              }
              else
              {             
                $newValue = 'f';
              }
            }
            
            if($cellId==$key) 
            {                 
              $_SESSION['input_brg'][$k][$value] = $newValue;
              //$posisi = "> obat";
            }
          }
          //racikan
          if($v['racikan'] && is_array($v['racikan'])) 
          {
            $keyss = array_keys($this->multidimArrayLocate($v['racikan'],$parentId));
            foreach($v['racikan'] as $kk=>$vv)
            {
              // pastikan ini parent atau child ?
              if($vv['srowId']==$rowId && !isset($vv['parentId'])) 
              { 
                if($cellId==4)// qty di rubah
                {
                  $_SESSION['input_brg'][$k]['racikan'][$kk]['subtotal'] = $subtot;
                }

                if($cellId==2)
                {
                  if($newValue==1)
                  {
                    $newValue = 't';
                  }
                  else
                  {             
                    $newValue = 'f';
                  }
                }
                
                
                if($cellId==$key) // qty di rubah
                {             
                  //$posisi = "> sebagai racikan parent";
                  $_SESSION['input_brg'][$k]['racikan'][$kk][$value] = $newValue;
                }
              }
              elseif($vv['srowId']==$rowId && isset($vv['parentId'])) // 
              { 
                // parent                             
                $_SESSION['input_brg'][$k]['racikan'][$keyss[0]]['subtotal'] = $total_parent;
                $pqty = $_SESSION['input_brg'][$k]['racikan'][$keyss[0]]['qty'];
                $_SESSION['input_brg'][$k]['racikan'][$keyss[0]]['harga'] = $total_parent/$pqty;
                if($cellId==4)// qty di rubah
                {
                  $_SESSION['input_brg'][$k]['racikan'][$kk]['subtotal'] = $subtot;
                  //$_SESSION['input_brg'][$k]['racikan'][$kk]['subtotal'] = $subtot;
                }

                if($cellId==2)
                {
                  if($newValue==1)
                  {
                    $newValue = 't';
                  }
                  else
                  {             
                    $newValue = 'f';
                  }
                }
                
                
                if($cellId==$key)
                {
                  //$posisi = "> sebagai racikan child";
                  $_SESSION['input_brg'][$k]['racikan'][$kk][$value] = $newValue;
                }
              }
            }
          }
       }
     }
    }
    //print_r($_SESSION['input_brg']);
    //echo $cellId."\r\n";
    //echo $key."\r\n";
    die;
  }/*}}}*/

  function sub_updateSessOnce($base)/*{{{*/
  {
    $cellname = $this->get_var('cellname');
    $newValue = $this->get_var('newValue');
    $rowId = $this->get_var('rowId');
    $formId = $this->get_var('formId');

    if(isset($_SESSION['input_brg_'.$formId]) && $_SESSION['input_brg_'.$formId]!='')
    {             
      foreach ($_SESSION['input_brg_'.$formId] as $k=>$v) 
      {
        // obat
        if($v['srowId']==$rowId) // update session
        {           
          $_SESSION['input_brg_'.$formId][$k][$cellname] = $newValue;
        }
        //racikan
        if($v['racikan'] && is_array($v['racikan'])) 
        {
          $keyss = array_keys($this->multidimArrayLocate($v['racikan'],$parentId));
          foreach($v['racikan'] as $kk=>$vv)
          {
            // pastikan ini parent atau child ?
            if($vv['srowId']==$rowId && !isset($vv['parentId'])) 
            { 
              $_SESSION['input_brg_'.$formId][$k]['racikan'][$kk][$cellname] = $newValue;
            }
            elseif($vv['srowId']==$rowId && isset($vv['parentId'])) // 
            { 
              $_SESSION['input_brg_'.$formId][$k]['racikan'][$kk][$cellname] = $newValue;
            }
          }
        }
      }
    }
    //print_r($_SESSION['input_brg_'.$formId]);
    //echo $cellname."\r\n";
    //echo $newValue."\r\n";
    die;

  }/*}}}*/  

  function sub_updateSessOnce_racikan($base)/*{{{*/
  {
    $cellname = $this->get_var('cellname');
    $newValue = $this->get_var('newValue');
    $rowId = $this->get_var('rowId');
    $alldata = json_decode($this->get_var('alldata'),true);
    // myprint_r($alldata);
    // myprint_r($_SESSION['input_brg']);
    //die();
    if(isset($_SESSION['input_brg']) && $_SESSION['input_brg']!='')
    {
      foreach ($alldata as $kz=>$vz)
      {
        foreach ($_SESSION['input_brg'] as $k=>$v)
        {
          if($v['racikan'] && is_array($v['racikan']))
          {
            foreach($v['racikan'] as $kk=>$vv)
            {
              if($vv['srowId']==$kz){
                $_SESSION['input_brg'][$k]['racikan'][$kk][$cellname] = $vz;
              }
            }
          }
        }
      }
    }
    die;

  }/*}}}*/ 

  function sub_setSessionPatient($base)/*{{{*/
  {
    $formId = $this->get_var('formId');

    if(!isset($_SESSION['sessPatient_'.$formId]))
    { 
      $data = array();
      $data['norm'] = $this->get_var('norm');
      $data['no_reg'] = $this->get_var('no_reg');
      $data['nama_pasien'] = $this->get_var('nama_pasien');
      $data['no_telp'] = $this->get_var('no_telp');
      $data['asal_pasien'] = $this->get_var('asal_pasien');
      $data['tipe_pasien'] = $this->get_var('tipe_pasien');
      $data['dept'] = $this->get_var('dept');
      $data['penjamin'] = $this->get_var('penjamin');
      $data['dr_id'] = $this->get_var('dr_id');
      $data['dr_luar'] = $this->get_var('dr_luar');
            $data['resep'] = $this->get_var('resep');
            $data['jml_lbr_resep'] = $this->get_var('jml_lbr_resep',1);
            $data['pid'] = $this->get_var('pid');
            $data['regpid'] = $this->get_var('regpid');
            $data['gudang'] = $this->get_var('gudang');

      $data['jk'] = $this->get_var('jk');
            $data['datebirth'] = $this->get_var('datebirth');
            $data['usia'] = $this->get_var('usia');
            $data['penjamin_cob'] = $this->get_var('penjamin_cob'); // TID 130555 penjamin_cob

      $_SESSION['sessPatient_'.$formId][] = $data;
      $response = array('message' => 'ok');
    }
    else
    {
      // reset dulu
      $_SESSION['sessPatient_'.$formId] = array(); 
      $data = array();
      $data['norm'] = $this->get_var('norm');
      $data['no_reg'] = $this->get_var('no_reg');
      $data['nama_pasien'] = $this->get_var('nama_pasien');
      $data['no_telp'] = $this->get_var('no_telp');
      $data['asal_pasien'] = $this->get_var('asal_pasien');
      $data['tipe_pasien'] = $this->get_var('tipe_pasien');
      $data['dept'] = $this->get_var('dept');
      $data['penjamin'] = $this->get_var('penjamin');
      $data['dr_id'] = $this->get_var('dr_id');
      $data['dr_luar'] = $this->get_var('dr_luar');
            $data['resep'] = $this->get_var('resep');
            $data['jml_lbr_resep'] = $this->get_var('jml_lbr_resep',1);
            $data['pid'] = $this->get_var('pid');
            $data['regpid'] = $this->get_var('regpid');
            $data['gudang'] = $this->get_var('gudang');

      $data['jk'] = $this->get_var('jk');
            $data['datebirth'] = $this->get_var('datebirth');
            $data['usia'] = $this->get_var('usia');
            $data['penjamin_cob'] = $this->get_var('penjamin_cob'); // TID 130555 penjamin_cob

      $_SESSION['sessPatient_'.$formId][] = $data;
      $response = array('message' => 'ok');
    }
    //print_r($_SESSION['sessPatient_'.$formId]);
    header("Content-Type: application/json");
    echo json_encode($response);
    exit;
  }/*}}}*/
  
  function sub_setSessionOutPatient($base)/*{{{*/
  {
    $formId = $this->get_var('formId');
    if(!isset($_SESSION['sessOutPatient_'.$formId]))
    { 
      $data = array();
      $data['norm'] = $this->get_var('norm');
      $data['no_reg'] = $this->get_var('no_reg');
      $data['nama_pasien'] = $this->get_var('nama_pasien');
      $data['no_telp'] = $this->get_var('no_telp');
      $data['asal_pasien'] = $this->get_var('asal_pasien');
      $data['tipe_pasien'] = $this->get_var('tipe_pasien');
      $data['dept'] = $this->get_var('dept');
      $data['penjamin'] = $this->get_var('penjamin');
      $data['dr_id'] = $this->get_var('dr_id');
      $data['dr_luar'] = $this->get_var('dr_luar');
            $data['resep'] = $this->get_var('resep');
            $data['jml_lbr_resep'] = $this->get_var('jml_lbr_resep',1);
            $data['pid'] = $this->get_var('pid');
            $data['regpid'] = $this->get_var('regpid');
            $data['gudang'] = $this->get_var('gudang');            

      $data['jk'] = $this->get_var('jk');
            $data['datebirth'] = $this->get_var('datebirth');
            $data['usia'] = $this->get_var('usia');
            $data['penjamin_cob'] = $this->get_var('penjamin_cob'); // TID 130555 penjamin_cob

      $_SESSION['sessOutPatient_'.$formId][] = $data;
      $response = array('message' => 'ok');
    }
    else
    {
      // reset dulu
      $_SESSION['sessOutPatient_'.$formId] = array();  
      $data = array();
      $data['norm'] = $this->get_var('norm');
      $data['no_reg'] = $this->get_var('no_reg');
      $data['nama_pasien'] = $this->get_var('nama_pasien');
      $data['no_telp'] = $this->get_var('no_telp');
      $data['asal_pasien'] = $this->get_var('asal_pasien');
      $data['tipe_pasien'] = $this->get_var('tipe_pasien');
      $data['dept'] = $this->get_var('dept');
      $data['penjamin'] = $this->get_var('penjamin');
      $data['dr_id'] = $this->get_var('dr_id');
      $data['dr_luar'] = $this->get_var('dr_luar');
            $data['resep'] = $this->get_var('resep');
            $data['jml_lbr_resep'] = $this->get_var('jml_lbr_resep',1);
            $data['pid'] = $this->get_var('pid');
            $data['regpid'] = $this->get_var('regpid');
            $data['gudang'] = $this->get_var('gudang');           

      $data['jk'] = $this->get_var('jk');
            $data['datebirth'] = $this->get_var('datebirth');
            $data['usia'] = $this->get_var('usia');
            $data['penjamin_cob'] = $this->get_var('penjamin_cob'); // TID 130555 penjamin_cob

      $_SESSION['sessOutPatient_'.$formId][] = $data;
      $response = array('message' => 'ok');
    }
    //print_r($_SESSION['sessPatient_'.$formId]);
    header("Content-Type: application/json");
    echo json_encode($response);
    exit;
  }/*}}}*/  

  function sub_setSession($base)
  {
    $sessName = $this->get_var('sess_name');
    $sessKey = $this->get_var('sess_key');
    $sessValue = $this->get_var('sess_value');
    
    if(isset($_SESSION[$sessName]) && $_SESSION[$sessName]!='')
    {
      // ambil nama dokter
      if($sessKey=='dr_id')
      {
        $dr_luar = $this->_get_doctor_name($base, $sessValue);
        $_SESSION[$sessName][0]['dr_luar'] = $dr_luar;
      }     
      $_SESSION[$sessName][0][$sessKey] = $sessValue;     
    }
    //print_r($_SESSION['sessEmployee']);
    die;
  }

  function sub_setSessionEmployee($base)/*{{{*/
  {
    $formId = $this->get_var('formId');
    if(!isset($_SESSION['sessEmployee_'.$formId]))
    { 
      $data = array();
      $data['norm'] = $this->get_var('norm');
      $data['no_reg'] = $this->get_var('no_reg');
      $data['nama_pasien'] = $this->get_var('nama_pasien');
      $data['no_telp'] = $this->get_var('no_telp');
      $data['asal_pasien'] = $this->get_var('asal_pasien');
      $data['tipe_pasien'] = $this->get_var('tipe_pasien');
      $data['dept'] = $this->get_var('dept');
      $data['penjamin'] = $this->get_var('penjamin');
      $data['dr_id'] = $this->get_var('dr_id');
      $data['dr_luar'] = $this->get_var('dr_luar');
            $data['resep'] = $this->get_var('resep');
            $data['gudang'] = $this->get_var('gudang');
            $data['date_birth'] = $this->get_var('date_birth');
      $_SESSION['sessEmployee_'.$formId][] = $data;
      $response = array('message' => 'ok');
    }
    else
    {
      // reset dulu
      $_SESSION['sessEmployee_'.$formId] = array();
  
      $data = array();
      $data['norm'] = $this->get_var('norm');
      $data['no_reg'] = $this->get_var('no_reg');
      $data['nama_pasien'] = $this->get_var('nama_pasien');
      $data['no_telp'] = $this->get_var('no_telp');
      $data['asal_pasien'] = $this->get_var('asal_pasien');
      $data['tipe_pasien'] = $this->get_var('tipe_pasien');
      $data['dept'] = $this->get_var('dept');
      $data['penjamin'] = $this->get_var('penjamin');
      $data['dr_id'] = $this->get_var('dr_id');
      $data['dr_luar'] = $this->get_var('dr_luar');
            $data['resep'] = $this->get_var('resep');
            $data['gudang'] = $this->get_var('gudang');
            $data['date_birth'] = $this->get_var('date_birth');
      $_SESSION['sessEmployee_'.$formId][] = $data;
      $response = array('message' => 'ok');
    }
    //print_r($_SESSION['sessEmployee_'.$formId]);
    header("Content-Type: application/json");
    echo json_encode($response);
    die;
  }/*}}}*/

  // Mohon maaf ini Bukan solusi .. peace
  function sub_getSessionLost($base)/*{{{*/
  {
    //$base->db->debug = 1;
    $kode_trans_daily = $this->get_var('kode_trans_daily');

    $sql = "SELECT a.kode_trans,a.nama_pasien,a.tanggal, a.create_time,a.no_resep,c.regpid as noreg,f.class_name,f.room_location,
                  c.ifirm_id,e.name_real as dokter,c.no_reg,f.hcid,c.doctor_id as dr_id,c.current_bed_nr as hbid, c.pid,
                  g.name_short,c.is_inpatient,a.kode_gk, a.resep_manual, a.type_data, d.kode_trans_daily AS resep_hari_ini,
                  (CASE WHEN e.pid=0 THEN c.sex_bebas ELSE p.sex END) as jk,
                (CASE WHEN e.pid=0 THEN c.lahir_bebas ELSE p.date_birth END) as datebirth,
                (CASE WHEN e.pid=0 THEN AGE(DATE(c.reg_date), c.lahir_bebas) ELSE AGE(DATE(c.reg_date), p.date_birth) END) as usia,
                (CASE WHEN e.pid=0 THEN c.ph_nr_bebas ELSE p.ph_nr END) as ph_nr,
                i.ifirm_name, a.jml_lbr_resep 
        FROM transaksi_daily a
            JOIN regpatient c ON (a.noreg_new=c.no_reg)
            JOIN person e ON (a.kode_dr=e.pid AND is_doctor='t')
            LEFT JOIN vhotel_allbed f ON (c.current_bed_nr = f.hbid)
            LEFT JOIN department g ON (g.did=c.current_bed_nr)
                    LEFT JOIN (SELECT kode_trans_daily FROM transaksi 
                      WHERE kode_trans_daily>0 AND date(tanggal)=date(NOW()) GROUP BY kode_trans_daily) d ON(a.kode_trans=d.kode_trans_daily)
            LEFT JOIN person p ON p.pid = c.pid
            LEFT JOIN insurance_firm i ON i.ifirm_id=c.ifirm_id
        WHERE a.kode_trans = {$kode_trans_daily}";
    $rs = $base->dbquery($sql);

    $data = array();

    $asal_pasien = $rs->fields['pid']==0 ? $base->getLang('OTC') : ($rs->fields['is_inpatient']=='t' ? $base->getLang('Rawat Inap') : $base->getLang('Rawat Jalan'));
    $tipe_pasien = $rs->fields['ifirm_id'] > 0 ? $base->getLang('PERUSAHAAN') : $base->getLang('PASIEN UMUM');
    $dr_luar = $this->_get_doctor_name($base, $rs->fields['dr_id']);

    if($rs->fields['ifirm_id']){
      $gudang = $base->dbGetOne("SELECT kode_gk FROM insurance_firm WHERE ifirm_id = ".$rs->fields['ifirm_id']);
      if(!$gudang) $gudang = 0;
    }else{
      $gudang = 225; //hardcode ke farmasi sentral reguler
    }

    $data['code'] = 1;      
    $data['norm'] = $this->get_medical_record_id($rs->fields['pid']);
    $data['no_reg'] = $rs->fields['no_reg'];
    $data['nama_pasien'] = $rs->fields['nama_pasien'];
    $data['no_telp'] = $rs->fields['ph_nr'];
    $data['asal_pasien'] = $asal_pasien;
    $data['tipe_pasien'] = $tipe_pasien;
    $data['dept'] = $rs->fields['name_short'];
    $data['penjamin'] = $rs->fields['ifirm_name'];
    $data['dr_id'] = $rs->fields['dr_id'];
    $data['dr_luar'] = $dr_luar;
    $data['resep'] = $rs->fields['no_resep'];
    $data['jml_lbr_resep'] = $rs->fields['jml_lbr_resep'];
    $data['pid'] = $rs->fields['pid'];
    $data['regpid'] = $rs->fields['regpid'];
    $data['gudang'] = $gudang;
    //icep
    $data['jk'] = ($rs->fields['jk']=='f')? 'Perempuan' : 'Laki-laki';
    $data['datebirth'] = $rs->fields['datebirth'];
    $data['usia'] = $rs->fields['usia'];

    header("Content-Type: application/json");
    echo json_encode($data);
    die;
  }
  
  function sub_getSessionPatient($base)/*{{{*/
  {

    $formId = $this->get_var('formId');
    $keystroke = $this->getInfoMachineKeys();
    if(!isset($_SESSION['sessPatient_'.$formId]))
    {       
      $data = array();      
      $data['code'] = 1;      
      $data['norm'] = '';
      $data['no_reg'] = '';
      $data['nama_pasien'] = '';
      $data['no_telp'] = '';
      $data['asal_pasien'] = '';
      $data['tipe_pasien'] = '';
      $data['dept'] = '';
      $data['penjamin'] = '';
      $data['dr_id'] = '';
      $data['dr_luar'] = '';
			$data['resep'] = 'Resep pasien IP';
			$data['jml_lbr_resep'] = 1;
			$data['pid'] = '';
			$data['regpid'] = '';
			$data['gudang'] = '';
			//icep
			$data['jk'] = '';
			$data['datebirth'] = '';
			$data['usia'] = '';
      $data['penjamin_cob'] = ''; // TID 130555 penjamin_cob
    }
    elseif(isset($_SESSION['sessPatient_'.$formId]))
    {
      // reset dulu
      $sess = $_SESSION['sessPatient_'.$formId];

      if ( floatval($sess[0]['regpid']) == 0 && $sess[0]['no_reg'] != '' ) {
        $sess[0]['regpid'] = $base->dbGetOne("SELECT regpid FROM regpatient WHERE no_reg = '".$sess[0]['no_reg']."'");
      }
      
      $data = array();      
      $data['code'] = 1;      
      $data['norm'] = $sess[0]['norm'];
      $data['no_reg'] = $sess[0]['no_reg'];
      $data['nama_pasien'] = $sess[0]['nama_pasien'];
      $data['no_telp'] = $sess[0]['no_telp'];
      $data['asal_pasien'] = $sess[0]['asal_pasien'];
      $data['tipe_pasien'] = $sess[0]['tipe_pasien'];
      $data['dept'] = $sess[0]['dept'];
      $data['penjamin'] = $sess[0]['penjamin'];
      $data['dr_id'] = $sess[0]['dr_id'];
      $data['dr_luar'] = $sess[0]['dr_luar'];
			$data['resep'] = $sess[0]['resep'];
			$data['jml_lbr_resep'] = $sess[0]['jml_lbr_resep'];
			$data['pid'] = $sess[0]['pid'];
			$data['regpid'] = $sess[0]['regpid'];
			$data['gudang'] = $sess[0]['gudang'];
			//icep
			$data['jk'] = $sess[0]['jk'];
			$data['datebirth'] = $sess[0]['datebirth'];
			$data['usia'] = $sess[0]['usia'];
			$data['penjamin_cob'] = $sess[0]['penjamin_cob']; // TID 130555 penjamin_cob
    }

    $data['countItem'] = count($_SESSION['input_brg_'.$formId]); 

    //print_r($data);
    header("Content-Type: application/json");
    echo json_encode($data);
    die;    
  }/*}}}*/
  
  function sub_getSessionOutPatient($base)/*{{{*/
  {  
    $formId = $this->get_var('formId');
    $keystroke = $this->getInfoMachineKeys();
    if(!isset($_SESSION['sessOutPatient_'.$formId]))
    {       
      $data = array();      
      $data['code'] = 1;      
      $data['norm'] = '';
      $data['no_reg'] = '';
      $data['nama_pasien'] = '';
      $data['no_telp'] = '';
      $data['asal_pasien'] = '';
      $data['tipe_pasien'] = '';
      $data['dept'] = '';
      $data['penjamin'] = '';
      $data['dr_id'] = '';
      $data['dr_luar'] = '';
			$data['resep'] = 'Resep pasien OP';
			$data['jml_lbr_resep'] = 1;
			$data['pid'] = '';
			$data['regpid'] = '';
			$data['gudang'] = '';    
			//icep
			$data['jk'] = '';
			$data['datebirth'] = '';
			$data['usia'] = '';      
			$data['penjamin_cob'] = ''; // TID 130555 penjamin_cob

    }
    elseif(isset($_SESSION['sessOutPatient_'.$formId]))
    {
      // reset dulu
      $sess = $_SESSION['sessOutPatient_'.$formId];
      
      /*echo '<pre>';
      print_r($sess);
      echo '</pre>';*/

      if ( floatval($sess[0]['regpid']) == 0 && $sess[0]['no_reg'] != '' ) {
        $sess[0]['regpid'] = $base->dbGetOne("SELECT regpid FROM regpatient WHERE no_reg = '".$sess[0]['no_reg']."'");
      }
            
      $data = array();      
      $data['code']          = 1;     
      $data['norm']          = $sess[0]['norm'];
      $data['no_reg']        = $sess[0]['no_reg'];
      $data['nama_pasien']   = $sess[0]['nama_pasien'];
      $data['no_telp']       = $sess[0]['no_telp'];
      $data['asal_pasien']   = $sess[0]['asal_pasien'];
      $data['tipe_pasien']   = $sess[0]['tipe_pasien'];
      $data['dept']          = $sess[0]['dept'];
      $data['penjamin']      = $sess[0]['penjamin'];
      $data['dr_id']         = $sess[0]['dr_id'];
      $data['dr_luar']       = $sess[0]['dr_luar'];
			$data['resep']         = $sess[0]['resep'];
			$data['jml_lbr_resep'] = $sess[0]['jml_lbr_resep'];
			$data['pid']           = $sess[0]['pid'];
			$data['regpid']      = $sess[0]['regpid'];
			$data['gudang']        = $sess[0]['gudang'];     
			//icep
			$data['jk']            = $sess[0]['jk'];
			$data['datebirth']     = $sess[0]['datebirth'];
			$data['usia']          = $sess[0]['usia'];       
			$data['penjamin_cob']  = $sess[0]['penjamin_cob']; // TID 130555 penjamin_cob
    }

    $data['countItem'] = count($_SESSION['input_brg_'.$formId]);

    //print_r($data);
    header("Content-Type: application/json");
    echo json_encode($data);
    die;    
  }/*}}}*/  
  
  function sub_getSessionEmployee($base)/*{{{*/
  {
    $formId = $this->get_var('formId');
    if(!isset($_SESSION['sessEmployee_'.$formId]))
    {       
      $data = array();      
      $data['code'] = 1;
      $data['message'] = '';      
      $data['norm'] = '';
      $data['no_reg'] = '';
      $data['nama_pasien'] = '';
      $data['no_telp'] = '';
      $data['asal_pasien'] = 'OTC';
      $data['tipe_pasien'] = '';
      $data['dept'] = '';
      $data['penjamin'] = '';
      $data['dr_id'] = '';
      $data['dr_luar'] = '';
      $data['gudang'] = ''; 
      $data['date_birth'] = ''; 
    }
    elseif(isset($_SESSION['sessEmployee_'.$formId]))
    {
      // reset dulu
      $sess = $_SESSION['sessEmployee_'.$formId];
      $data = array();      
      $data['code'] = 1;      
      $data['norm'] = $sess[0]['norm'];
      $data['no_reg'] = $sess[0]['no_reg'];
      $data['nama_pasien'] = $sess[0]['nama_pasien'];
      $data['no_telp'] = $sess[0]['no_telp'];
      $data['asal_pasien'] = $sess[0]['asal_pasien'];
      $data['tipe_pasien'] = $sess[0]['tipe_pasien'];
      $data['dept'] = $sess[0]['dept'];
      $data['penjamin'] = $sess[0]['penjamin'];
      $data['dr_id'] = $sess[0]['dr_id'];
      $data['dr_luar'] = $sess[0]['dr_luar'];
      $data['gudang'] = $sess[0]['gudang'];
      $data['date_birth'] = $sess[0]['date_birth'];
            //$data['resep'] = $sess[0]['resep'];
    }
    
    header("Content-Type: application/json");
    echo json_encode($data);
    //print_r($this->S);
    die;    
  }/*}}}*/

  
  function sub_transaksi_apotek_ori($base)
  {
    $tpl = $base->_get_tpl('transaksi_farmasi_add.html');
    $tpl1 =& $tpl->defineDynamicBlock('row');
    $tpl2 =& $tpl1->defineDynamicBlock('racikan');
    $kode_trans = $this->get_var('kode_trans');
    $kode_brg = $this->get_var('kode_brg');
    $errms = '';
  
    if($this->get_var('actInp') == '') {
      $_SESSION['input_brg'] = array();
      $tpl->assignDynamic('row', array(
        'selected'    =>  '',
        'vno'     =>  1,
        'vnod'      =>  '',
        'vnamaobat'   =>  '',
        'vjml'      =>  '',
        'vsat'      =>  '',
        'vhargajual'  =>  '',
        'vsubtotal'   =>  '',
        'vsigna'    =>  '',
        'vsigna+'   =>  '',
        'vdosis'    =>  '',
        'vperingatan' =>  '',
        'vjaminan'    =>  '',
        'vasalitems'  =>  '',
        'vstok'     =>  '',
        'del'     =>  '',
      ));
      
      $tpl1->assign('racikan','');
    } else {
      
      if($this->get_var('actInp') == 'insert') {
        //init new value to session
        $data = array();
        $data['kode_brg']   = $kode_brg;
        $data['nama_brg']   = $this->get_var('nama_brg');
        $data['qty']      = $this->get_var('qty', 0);
        $data['kode_satuan']  = $this->get_var('satuan');
        $data['harga']      = str_replace('.','',$this->get_var('harga', 0));
        
        $subtotal = $data['qty'] * $data['harga'];
        $data['subtotal']   = $subtotal;
        $data['stok_akhir'] = $this->get_var('stok');
      } elseif($this->get_var('actInp') == 'update') {
        //$this->_updateSession($base, $tpl);
        #return '';
      } elseif($this->get_var('actInp') == 'save') {
        $this->sub_actTransaction($base);
        return '';
      } elseif($this->get_var('actInp') == 'insert_racikan') {
        $arr = array();
        $arr['nama'] = $this->get_var('nama');
        $data['racikan'][] = $arr;
      }
      
      if ($this->_duplicate_record($this->get_var('kode_brg')))
                  $errmsg .= '\nWarning: Data yang sama telah berada dalam list.';
      
      if ($errmsg == '')//valid
              $_SESSION['input_brg'][] = $data;
      
      //echo '<pre>';
      //print_r($this->S);
      //echo '</pre>';
        
      foreach ($_SESSION['input_brg'] as $k=>$v) 
      {
        $racikan_header='';
        if($v['kode_brg']=='OBT00000') $racikan_header = '#';
        $tpl->assignDynamic('row',array(
          'selected'    =>  '',
          'vno'     =>  ($k+1),
          'vnod'      =>  $racikan_header,
          'vnamaobat'   =>  $v['nama_brg'],
          'vjml'      =>  $v['qty'],
          'vsat'      =>  $v['kode_satuan'],
          'vhargajual'  =>  $v['harga'],
          'vsubtotal'   =>  $v['subtotal'],
          'vsigna'    =>  $v['signa'],
          'vsigna+'   =>  $v['signaPlus'],
          'vdosis'    =>  $v['dosis'],
          'vperingatan' =>  $v['warning'],
          'vjaminan'    =>  '',
          'vasalitems'  =>  '',
          'vstok'     =>  $v['stok_akhir'],
          'del'     =>  '',
        ));
        
        if($v['racikan'] && is_array($v['racikan'])) 
        {
          foreach ($v['racikan'] as $kk=>$vv) 
          {
            $tpl1->assignDynamic('racikan',array(
              'selected2'   =>  '',
              'vno2'      =>  ++$k,//$vv['image'],//($kk+1),
              'vnod2'     =>  $vv['nama'],
              'vnamaobat2'  =>  'kadieu mereun',
              'vjml2'     =>  '',
              'vsat2'     =>  '',
              'vhargajual2' =>  '',
              'vsubtotal2'  =>  '',
              'vjaminan2'   =>  '',
              'vasalitems2' =>  '',
              'vstok2'    =>  '',
              'del2'      =>  '',
              'vid'       => 'node-'.++$k
            ));
            $tpl1->parseConcatDynamic('racikan');
          }
        } 
        else 
        {
            $tpl1->assignDynamic('racikan',array(
              'selected2'   =>  '',
              'vno2'      =>  '',
              'vnod2'     =>  '',
              'vnamaobat2'  =>  'sanes tapi kadie',
              'vjml2'     =>  '',
              'vsat2'     =>  '',
              'vhargajual2' =>  '',
              'vsubtotal2'  =>  '',
              'vjaminan2'   =>  '',
              'vasalitems2' =>  '',
              'vstok2'    =>  '',
              'del2'      =>  '',
            ));       
            $tpl1->parseConcatDynamic('racikan');
        }       
        $tpl->parseConcatDynamic('row');
        $tpl2->emptyParsedPage();
      }
    }
  
    $this->_static_transaksi_apotek($base, $tpl);
    $this->_dynamic_transaksi_apotek($base, $tpl, $rs);
  
    $this->tpl = $tpl;
  }
  
  function _updateSession($base, &$tpl)
  {
    $tpl = $base->_get_tpl('transaksi_farmasi_updateSession.html');
  $tpl1 =& $tpl->defineDynamicBlock('row');
    $tpl2 =& $tpl1->defineDynamicBlock('racikan');
  $baris = $this->get_var('baris');
  $baris = $baris - 1;
  $kolom = $this->get_var('kolom');
  $nilai = $this->get_var('nilai');
  switch($kolom) {
    case 3  : // qty
          $_SESSION['input_brg'][$baris]['qty'] = $nilai;
          $subtotal = $nilai * $_SESSION['input_brg'][$baris]['harga'];
          $_SESSION['input_brg'][$baris]['subtotal'] = $subtotal;
          $selectedRow = 'mygrid.selectCell('.($baris+1).',4,true,true);';
          break;
    case 4  : // satuan
          $_SESSION['input_brg'][$baris]['qty'] = $nilai;
          $subtotal = $nilai * $_SESSION['input_brg'][$baris]['harga'];
          $_SESSION['input_brg'][$baris]['subtotal'] = $subtotal;
          break;
    case 5  : // harga jual
          $_SESSION['input_brg'][$baris]['harga'] = $nilai;
          $subtotal = $nilai * $_SESSION['input_brg'][$baris]['qty'];
          $_SESSION['input_brg'][$baris]['subtotal'] = $subtotal;
          break;
    case 7  : // signa
          $_SESSION['input_brg'][$baris]['signa'] = $nilai;         
          break;
    case 8  : // signa Tambahan
          $_SESSION['input_brg'][$baris]['signaPlus'] = $nilai;         
          break;
    case 9  : // Dosis
          $_SESSION['input_brg'][$baris]['dosis'] = $nilai;         
          break;
    case 10 : // Warning
          $_SESSION['input_brg'][$baris]['warning'] = $nilai;         
          break;
  }
  
  /*echo '<pre>';
  print_r($this->Q);
  echo '</pre><hr>';
  echo '<pre>';
  print_r($_SESSION['input_brg']);
  echo '</pre>';*/
  
  foreach ($_SESSION['input_brg'] as $k=>$v) {      
    $racikan_header='';
    if($v['kode_brg']=='OBT00000') $racikan_header = '#';
    $tpl->assignDynamic('row',array(
      'selected'    =>  '',
      'vno'     =>  ($k+1),
      'vnod'      =>  $racikan_header,
      'vnamaobat'   =>  $v['nama_brg'],
      'vjml'      =>  $v['qty'],
      'vsat'      =>  $v['kode_satuan'],
      'vhargajual'  =>  $v['harga'],
      'vsubtotal'   =>  $v['subtotal'],
      'vsigna'    =>  $v['signa'],
      'vsigna+'   =>  $v['signaPlus'],
      'vdosis'    =>  $v['dosis'],
      'vperingatan' =>  $v['warning'],
      'vjaminan'    =>  '',
      'vasalitems'  =>  '',
      'vstok'     =>  $v['stok_akhir'],
      'del'     =>  '',
    ));
    
    if($v['racikan'] && is_array($v['racikan'])) {
      foreach ($v['racikan'] as $kk=>$vv) {
        $tpl1->assignDynamic('racikan',array(
          'selected2'   =>  '',
          'vno2'      =>  ($kk+1),
          'vnod2'     =>  '',
          'vnamaobat2'  =>  '',
          'vjml2'     =>  '',
          'vsat2'     =>  '',
          'vhargajual2' =>  '',
          'vsubtotal2'  =>  '',
          'vjaminan2'   =>  '',
          'vasalitems2' =>  '',
          'vstok2'    =>  '',
          'del2'      =>  '',
        ));
    
        $tpl1->parseConcatDynamic('racikan');
      }
    } else $tpl1->assign('racikan','');
    
    $tpl->parseConcatDynamic('row');
    $tpl2->emptyParsedPage();
  }
  
  $tpl->assign(array(
    'selectedRow' =>  $selectedRow,
  ));
  
  #$this->tpl = $tpl;
  return $tpl;
  }

  function sub_getSessValue($base)/*{{{*/
  {
    $cell = $this->get_var('cell');
    $rInd = $this->get_var('rowInd');
    $result = array();
    if(array_key_exists($cell, $_SESSION['input_brg'][$rInd]))
    {
      $result = array('cell' => $cell,
              'value' => $_SESSION['input_brg'][$rInd][$cell],
              'rowind' => $rInd,
          );
    }

    header("Content-Type: application/json");
    echo json_encode($result);
    die;
  }/*}}}*/

  /* setup723, fungsi insert obat23 BPJS */
  function _insert_obat23($base, $app, $regpid, $kode_trans, $kode_trans_daily='null', $gltid, $pid_pasien, $rawat_inap, $periode_id, $kode_gk, $lists)
  {
    # get kode_trans untuk resep obat23
    $kode_trans23 = $base->dbGetOne("SELECT nextval('transapotik_seq') as kode");

    # $resep23 = $this->_get_next_noresep($base, $regpid);
    $resep23 = $this->get_no_resep_rev($base, 't', $kode_gk);

    # ambil detail data by kode_trans
    $clone_data_resep = $base->dbQuery("SELECT * FROM transaksi WHERE kode_trans = '$kode_trans'");

    $clone_data_resep->fields['kode_trans'] = $kode_trans23;
    $clone_data_resep->fields['no_resep']   = $resep23;
    $data = $clone_data_resep->fields;

    # insert resep baru untuk obat23
    $qi = $base->dbQuery("SELECT * FROM transaksi WHERE 1=2");
    $ins = $base->db->getInsertSql($qi, $data);
    $ok = $base->dbQuery($ins);
    
    # ambil detail data by gltid
    $gltid23 = $base->dbGetOne("SELECT nextval('gl_trans_gltid_seq') as kode");
    $clone_data_gl = $base->dbQuery("SELECT * FROM gl_trans WHERE gltid = $gltid");

    $clone_data_gl->fields['gltid'] = $gltid23;
    $clone_data_gl->fields['reff_code'] = $resep23;
    $data_gl = $clone_data_gl->fields;

    # insert ke gl_trans
    $qi_gl = $base->dbQuery("SELECT * FROM gl_trans WHERE 1=2");
    $ins_gl = $base->db->getInsertSql($qi_gl, $data_gl);
    if($ok) $ok = $base->dbQuery($ins_gl);
        
    $i = 1;
    $key_stok = 0;
    $rec2 = array();
    $rec3 = array();
    $rec4 = array();
    $rec5 = array();

    $sqli     = array();
    $kode_brg = array();
    $quantity = array();

    foreach($lists as $k => $v)
    {
      if(!$ok) break;

      # pakai ceil jika kebijakan rumah sakit tidak bisa input qty obat dengan decimal
      # $v[4] = ceil($v[4]);

      # pakai parseFloat jika qty boleh diinput dengan decimal
      $v[29] = floatVal($v[29]);

      # get tuslah
      $jenis_perawatan = $rawat_inap == 't' ? 2 : 1;
      $sql = "SELECT get_tuslah(1,'',".$jenis_perawatan.",".$v[29].")";
      $tuslah = $base->dbgetone($sql);
      $v[7] = $tuslah;

      $kode_brg      = $v[13];
      $nama_barang   = $v[3];

      $fields_change = ($rawat_inap=='t') ? 'coa_cogs_inpatient' : 'coa_cogs';
      $scogs         = "SELECT b.".$fields_change." FROM mst_barang a, mst_kel_brg b WHERE b.kel_brg=a.kel_brg AND a.kode_brg='".trim($kode_brg)."'";
      $coaid_cogs    = ($v[13] != '') ? $base->dbGetOne($scogs) : 0;
            
      $stok       = $base->dbGetOne("SELECT get_item_qty_new('".rtrim($kode_brg)."',$kode_gk,'".rtrim($v[5])."','".$this->get_var('tanggal')."',false) as qty");
      $isi_kecil  = $base->dbGetOne("SELECT get_isikecil('".$kode_brg."','".$v[5]."') as isikecil");
      $avg        = $base->dbGetOne("SELECT get_avg_value_new('".$kode_brg."','".$v[5]."')");

      # jika bukan racikan
      if(is_numeric($v[0]) && $v[0] != '' && $v[13] != '') # bukan hdr racikan, normal
      {
        $kode[$k]     = $kode_brg;
        $quantity[$k] = ceil($v[29]);
            
        $qty            = $isi_kecil * ceil($v[29]);
        $kode_trans_d23 = $base->dbGetOne("SELECT nextval('transapotik_d_seq') as kode");
                
        $rec2["kode_brg"]               = $kode_brg;

        # jika input tidak diizinkan pakai decimal uncomend yg ini
        # $rec2["banyak"]                 = $v[29];
        # $rec2["jumlah"]                 = ($v[29] * $v[6]) + $v[7];

        # jika input diizinkan pakai decimal dan jika obat paten maka qty bulatkan
        $rec2["banyak"]                 = ceil($v[29]);
        $rec2["jumlah"]                 = (ceil($v[29]) * $v[6]) + $v[7];

        $rec2["harga_satuan"]           = $v[6];
        $rec2["embalase"]               = $v[7];
        $rec2["kode_trans"]             = $kode_trans23;
        $rec2["kode_satuan"]            = $v[5];

        # di omni, signa nya di concate dengan satuan beri / satuan pakai, jadi harus di pisahkan dulu
        $signa_val = $v[9];
        if ( strpos($v[9], '(') )
        {
          $_idx = strpos($v[9], '(');
          $signa_val = substr($v[9], 0, $_idx-1);
        }

        $rec2["signa"]                  = $signa_val;
        
        # $rec2["signa_tambahan"]       = $v[10]; # penyesuaian omni
        $rec2["waktu_minum"]            = $v[10]; # penyesuaian omni

        $rec2["kode_trans_d"]           = $kode_trans_d23;
        $rec2["nama_barang"]            = $v[3];
        $rec2["tuslah"]                 = 0;
        $rec2["is_apotik"]              = 't';
        $rec2["is_dijamin"]             = ($v[15]=='') ? 'f' : $v[15];
        $rec2["potongan"]               = $this->get_var('total_potongan');
        $rec2["bphid"]                  = 16;
        $rec2["puyer"]                  = '';
        $rec2["harga_jaminan"]          = 0; # ($v['jamin']=='t') ? $v['subtotal'] : 0; # $this->get_var('total_dijamin');
        
        # $rec2["dosis"]                = $v[11]; # penyesuaian omni
        $rec2["waktu_minum_tambahan"]   = $v[11]; # penyesuaian omni

        $rec2["peringatan"]             = $v[12];
        $rec2["hargaratarata"]          = $v[6];
        $rec2["kode_gk_obat"]           = $kode_gk;
        $rec2["is_order"]               = $v[20];
        $rec2["periode_id"]             = $periode_id;
        $rec2["kode_trans_d_daily"]     = $v[23];
        $rec2["lama_penggunaan"]        = $v[24]; # penyesuaian omni
        $rec2["satuan_pakai"]           = $v[25]; # penyesuaian omni
        $rec2["ppid"]                   = $v[26]; # ppid paket
        $rec2["status_obat"]            = 1; # flagging obat 23
        
        $sql = "SELECT * FROM transaksi_d WHERE 1 = 2";
        $rs = $base->dbquery($sql);
        $sql = $base->db->getInsertSql($rs, $rec2);
        if($ok) $ok = $base->dbQuery($sql);
                
        if($ok)
        {
          if($kode_trans_daily != 'null')
          {
            $ok = $base->dbQuery("UPDATE transaksi_daily_d 
                                  SET telah_diberi= COALESCE(telah_diberi,0) + ".ceil($v[29])." 
                                  WHERE kode_brg='".$kode_brg."' AND kode_trans=$kode_trans_daily");
          }
        }
      }

      if(is_numeric($v[0]) && $v[0] != '' && $v[13] != '')
      {
        $data                     = array();
        $data['pid']              = $pid_pasien;
        $data['regpid']           = $regpid;
        $data['gttid']            = 10;
        $data['reff_code']        = $resep23;
        $data['other_reff_code']  = $this->get_var('nama_pasien');
        $data['gltid']            = $gltid23;
        $data['check_pid']        = true;
        $data['items']            = array();

        $myrec                    = array();
        $myrec['kode_brg']        = trim($v[13]);
        $arr_nama_brg             = explode('-',$v[3]);
        $nama_brg                 = $arr_nama_brg[1];
        $myrec['nama_brg']        = $nama_brg;
        $myrec['kode_gk']         = $kode_gk;
        $myrec['log_data']        = 'satuan_dosis';
        $myrec['kode_trans_d']    = $kode_trans_d23;
        $myrec['qty']             = -1 * (ceil($v[29])*$isi_kecil);
        $myrec['avg']             = $avg;
        $myrec['other_code']      = $v[9]; # cygna
        $myrec['other_value']     = $this->get_var('embalase'); # tuslah
        $myrec['other_subtotal']  = $v[6] * $v[29]; # harga jual sesuai qty
        $myrec['other_id']        = $pid_pasien; //pid pasien
        $myrec['gttid_type']      = $kode_trans_d23; # kode_trans_d di transaksi_d

        if ($v[1] != '') $myrec['kode_satuan'] = $v[22];
        else $myrec['kode_satuan']             = $v[5];

        $data['items'][] = $myrec;

        # create gl_transdetail & update inventory_daily
        $ok = $app->inventory_min($base, $data,'boolean');

        if (!$ok) 
        {
          echo "ERROR: {$app->errmsg}<br>";
          echo '<script>
                    alert("Proses GAGAL ! '.$app->errmsg.'");
                    history.back(-1); 
                </script>';
            $tpl->assign('ONE',$ret);

        }
      }

    }

    if($ok) $ok = $base->dbQuery("UPDATE gl_trans SET is_posted='t' WHERE gltid = " . $gltid23);

    if ( $ok && $regpid )
    {
      $ifirm_bpjs_obat = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='ifirm_bpjs_obat'");

      if (!$ifirm_bpjs_obat)
      {
        $base->db->rollBackTrans();
        die("<script language='javascript'>alert('Config Penjamin BPJS Obat 23 belum di set'); history.back(-1);</script>");
      }

      $cek = $base->dbGetOne("SELECT riid FROM regpatient_insurance WHERE regpid = $regpid AND ifirm_id = $ifirm_bpjs_obat");

      /* masukan penjamin BPJS Obat jika belum ada */
      if ( $cek == '' )
      {
        $data_penjamin = $base->dbQuery("SELECT firm_member,bagian,subgroup,nopeg,nama_pegawai,hub_pegawai FROM regpatient WHERE regpid = $regpid");

        $rec_penjamin = array();
        $rec_penjamin[] = $data_penjamin->fields;
        $rec_penjamin['ifirm_id']   = $ifirm_bpjs_obat;
        $rec_penjamin['regpid']     = $regpid;
        $rec_penjamin['create_id']  = $_SESSION['userdata']->pid;
        $rec_penjamin['modify_id']  = $_SESSION['userdata']->pid;
        $sql = "SELECT * FROM regpatient_insurance WHERE 1 = 2";
        $rs  = $base->dbQuery($sql);
        $sqlu = $base->db->getInsertSql($rs, $rec_penjamin);
        if ($sqlu) if($ok) $ok = $base->dbQuery($sqlu);
      }

    }

    return $ok;
  }

  function sub_actTransaction ($base) /*{{{*/
  {
    //if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;
    //if($this->S['userdata']->pid==1 && $_SERVER['REMOTE_ADDR'] == '10.100.4.51')  $base->db->debug = true;

    /**
    * * * * * * * * * * * * * * * * * * * * * * * * * * * * * *
    *                                                         *
    *   ================= NOTE PENTING ====================   *
    *   jika ada perubahan pada fungsi ini : actTransaction   *
    *   sesuaikan / check juga pada fungsi : _insert_obat23   *
    *   untuk kebutuhan insert obat 23 bpjs                   *
    *                                                         *
    * * * * * * * * * * * * * * * * * * * * * * * * * * * * * *
    **/

    $tpl = $base->_get_tpl('one_var.html');

      # new modules
      require_once($base->kcfg['basedir'] . 'templates/v5/modules/inventory/inventory_transaction/inventory_transaction.php');
      $app = new inventory_transaction($base);

    $total_net              = number_format($this->get_var('total_nett','0'), 2, '.', '');
    $total_setelah_potongan   = preg_replace('/[^-0-9]/i', '', $this->get_var('total_setelah_potongan', '0'));
    $mode                   = $this->get_var('md');
    $norm                   = $this->get_var('norm');
    $nama_pasien            = $this->get_var('nama_pasien');
    $tanggal                = $this->get_var('tanggal');
    $tanggal_resep          = date('Y-m-d', strtotime($tanggal)).' '.date('H:i:s');
    $kode_gk                = $this->get_var('kode_otoritas_d') == '' ? $this->get_var('kode_gk') : $this->get_var('kode_otoritas_d');
    $kode_trans_daily       = $this->get_var('kode_trans_daily', 'null');
    $no_antrian_old         = $this->get_var('no_antrian',0);
    $fgid_jp                = $this->get_var('fgid_jp', 0);
    $patient_otc_bpjs       = $this->get_var('patient_otc_bpjs');

    if ($this->get_var('md') == 'edit_resep')
    {
      $kode_trans = $this->get_var('kode_trans');
      $gltid = $this->get_var('gltid');
      $kode_trans_daily = $base->dbGetOne('SELECT kode_trans_daily FROM transaksi WHERE kode_trans = '.$kode_trans);
      $kode_trans_daily = $kode_trans_daily == '' ? 'null' : $kode_trans_daily;
    }

    $ok = true;
    $rec = array();
    $base->kcfg['soft_error'] = false;
    
    $base->db->begintrans();
    
    # $this->_lock_sql($base,$kode_gk);
    $base->dbquery($this->_new_lock_sql_gk($base,$kode_gk,'t'));
    $sqli = array();

    $add_field_antrian = "";
    $add_value_antrian = "";

    // untuk mencegah double input resep elektronik rawat jalan
    if($this->get_var('tipe_rawat')=='op' && $this->get_var('md') != 'edit_resep' && $kode_trans_daily!='null')
    {
      $cek_resep = $base->dbgetone("SELECT no_resep FROM transaksi WHERE kode_trans_daily = ".$kode_trans_daily);
      if($cek_resep!='')
      {
        die('Resep Elektronik sudah diproses pada no resep '.$cek_resep.'. Please wait... 
          <script>
              alert(\'Resep Elektronik sudah diproses pada no resep '.$cek_resep.'\'); 
              window.location.replace(\'index.php?mod=resep_pasien&&cmd=transaksi_apotek&'.MYSID.'\');
          </script>');
      }
    }
    
      # action edit resep
    if ($this->get_var('md') == 'edit_resep')
    {
      $kode_trans = $this->get_var('kode_trans');
      $gltid      = $this->get_var('gltid');
      $old_no_resep = $base->dbGetOne("SELECT no_resep FROM transaksi WHERE kode_trans=".$kode_trans);
      
      # check dulu apa sudah di confirmed bill ?
      $r = $base->dbGetOne("SELECT kode_trans_d FROM transaksi_d WHERE kode_trans=$kode_trans");
      
      $bill_id = ($r != '' ) ? $r : 0;
      
      $is_confirmed = $base->dbGetOne("SELECT bpid FROM bill_patient_row WHERE bphid=16 AND bill_id=$bill_id");   

      if($is_confirmed != '')
      {
        $msg = $base->getLang('You Cannot Delete Confirmed Bill');
        $url = $_SERVER['HTTP_REFERER'];
        echo '<script>alert(\'You Cannot Delete Confirmed Bill\');window.location.replace(\''.$url.'\');</script>';
        die;
      }
      
      $rs_dtantrian         = $base->dbQuery("SELECT * FROM transaksi WHERE kode_trans=$kode_trans");
      $estimasi_waktu       = ($rs_dtantrian->fields['estimasi_waktu']=='')?'null':$rs_dtantrian->fields['estimasi_waktu'];
      $waktu_penyerahan     = ($rs_dtantrian->fields['waktu_penyerahan']=='')?'null':"'".$rs_dtantrian->fields['waktu_penyerahan']."'";
      $no_antrian           = ($rs_dtantrian->fields['no_antrian']=='')?'null':$rs_dtantrian->fields['no_antrian'];
      $pid_penyerah         = ($rs_dtantrian->fields['pid_penyerah']=='')?'null':$rs_dtantrian->fields['pid_penyerah'];
      $telah_diserahkan     = ($rs_dtantrian->fields['telah_diserahkan']=='')?'null':$rs_dtantrian->fields['telah_diserahkan'];
      $waktu_pemrosesan     = ($rs_dtantrian->fields['waktu_pemrosesan']=='')?'null':"'".$rs_dtantrian->fields['waktu_pemrosesan']."'";
      $pid_pemroses         = ($rs_dtantrian->fields['pid_pemroses']=='')?'null':$rs_dtantrian->fields['pid_pemroses'];
      $waktu_selesai_proses = ($rs_dtantrian->fields['waktu_selesai_proses']=='')?'null':"'".$rs_dtantrian->fields['waktu_selesai_proses']."'";
      $pid_selesai_proses   = ($rs_dtantrian->fields['pid_selesai_proses']=='')?'null':$rs_dtantrian->fields['pid_selesai_proses'];
      $plasmoid             = ($rs_dtantrian->fields['plasmoid']=='')?'null':$rs_dtantrian->fields['plasmoid'];
      $plasmocur            = ($rs_dtantrian->fields['plasmocur']=='')?'null':"'".$rs_dtantrian->fields['plasmocur']."'";
      $isshow_antrian       = ($rs_dtantrian->fields['isshow_antrian']=='')?'null': "'".$rs_dtantrian->fields['isshow_antrian']."'";
      $tanggal_resep        = ($rs_dtantrian->fields['tanggal']=='')?'null': $rs_dtantrian->fields['tanggal'];
      
      $add_field_antrian    = ", estimasi_waktu,waktu_penyerahan, no_antrian, pid_penyerah
                               , telah_diserahkan, waktu_pemrosesan, pid_pemroses, waktu_selesai_proses, pid_selesai_proses
                               , plasmoid, plasmocur, isshow_antrian";
      $add_value_antrian    = ",".$estimasi_waktu.",".$waktu_penyerahan.",".$no_antrian.",".$pid_penyerah.
                              ",".$telah_diserahkan.",".$waktu_pemrosesan.",".$pid_pemroses.",".$waktu_selesai_proses.",".$pid_selesai_proses.
                              ",".$plasmoid.",".$plasmocur.",".$isshow_antrian; 

      #######
      ## Backup dulu
      ######
      $timestamp = $base->dbGetOne("SELECT current_timestamp;");

      /*
      //$ok = $base->dbQuery("INSERT INTO transaksi_backup SELECT *,(select nextval('transaksi_backup_transid_seq')) as transid,'now()' as transtime FROM transaksi WHERE kode_trans=$kode_trans;");
        
     $ok = $base->dbQuery("INSERT INTO transaksi_backup 
                                        SELECT nama_pasien, tanggal, total,kode_dr,dr_luar,noreg,kode_trans,kode_gk,no_resep, nama_user,is_paid, is_paketrawat,
                                               is_perusahaan,is_validate,jml_lbr_resep,total_potongan, create_id, modify_id, modify_time, create_time,
                                               tgl_resep, kode_ruang,total_nett, status_pasien,asal_pasien,norm,total_dijamin,biaya_lain,shift,no_kwitansi1,no_kwitansi2,
                                               id_otc,noreg_new,notlp,keterangan,kode_trans_daily,not_billed,odid, 
                                               (select nextval('transaksi_backup_transid_seq')) as transid,'now()' as transtime, estimasi_waktu, 
                                               waktu_penyerahan, no_antrian, pid_penyerah, telah_diserahkan, waktu_pemrosesan, pid_pemroses, waktu_selesai_proses, pid_selesai_proses
                                               
                                        FROM transaksi 
                                        WHERE kode_trans=$kode_trans;");
                                        
     if($ok)
        $ok = $base->dbQuery("UPDATE transaksi_backup SET modify_id=".$_SESSION['userdata']->pid." WHERE kode_trans=$kode_trans;");
            
            if($ok)//icep, penanda kalo ini itu edit 200613
        $ok = $base->dbQuery("UPDATE transaksi_backup SET du='u' WHERE kode_trans=$kode_trans;");
              
      if($ok)
        //$ok = $base->dbQuery("INSERT INTO transaksi_d_backup SELECT *,(select nextval('transaksi_d_backup_transdid_seq')) as transdid,(select current_timestamp) as transdtime FROM transaksi_d WHERE kode_trans=$kode_trans;");
                $ok = $base->dbQuery("INSERT INTO transaksi_d_backup 
                                    SELECT kode_brg,banyak,jumlah,harga_satuan,embalase,kode_trans,kode_satuan,signa,signa_tambahan,kode_trans_d,
                                    nama_barang,kode_supp,exp_date,tuslah,is_apotik,is_dijamin,potongan,bphid,id_stock,puyer,harga_jaminan,biaya_pasien,
                                    dosis,duration,peringatan,hargaratarata,selisih_edit,kode_gk_obat,not_billed,is_order,is_closed,
                                    (select nextval('transaksi_d_backup_transdid_seq')) as transdid,(select current_timestamp) as transdtime,
                                    satuan_dosis,isi_dosis
                                    FROM transaksi_d WHERE kode_trans=$kode_trans;");
                
      if($ok)
        $ok = $base->dbQuery("INSERT INTO transaksi_puyer_d_backup SELECT *,(select nextval('transaksi_puyer_d_backup_transpuyerid_seq')) as transpuyerid,(select current_timestamp) as transpuyertime FROM transaksi_puyer_d WHERE kode_trans=$kode_trans;");
      */
      
      # delete first
      $sqlb = array();

      if (intval($regpid) == 0) $regpid = intval($this->get_var('regpid'));

      if (($no_reg == '') && ($regpid != 0))
      {
        $no_reg = $base->dbGetOne("SELECT no_reg FROM regpatient WHERE regpid=$regpid");
      }

      if (($regpid == 0) && ($no_reg != ''))
      {
        $regpid = $base->dbGetOne("SELECT regpid FROM regpatient WHERE no_reg='$no_reg'");
      }

      if (intval($regpid) == 0)
      {
        $regpid = $base->dbGetOne("SELECT noreg FROM transaksi WHERE kode_trans='$kode_trans'");
        $no_reg = $base->dbGetOne("SELECT no_reg FROM regpatient WHERE regpid=$regpid");
      }

      if (($this->get_var('asal_pasien')=='OTC') && (intval($regpid) == 0))
      {
        $regpid = $base->dbGetOne("SELECT regpid FROM regpatient WHERE no_reg='".$this->get_var('no_reg')."'");
        $regpid = ($regpid=='')?0:$regpid;
      }

      if($kode_trans_daily!='null')
      {
        $rs_old = $base->dbQuery("SELECT kode_brg, banyak FROM transaksi_d WHERE kode_trans=$kode_trans");
        while(!$rs_old->EOF)
        {
          if(!$ok) break;
          $ok = $base->dbQuery("UPDATE transaksi_daily_d SET telah_diberi= telah_diberi - ".$rs_old->fields['banyak']." WHERE kode_brg='".$rs_old->fields['kode_brg']."' AND kode_trans=$kode_trans_daily");
          $rs_old->movenext();
        }
      }

      # start cek status_obat buat_obat23 - isal 1 november 2022
      if($base->dbGetOne("SELECT status_obat FROM transaksi_d WHERE kode_trans = ".$kode_trans) == 1){
        $is_edit_23 = 't';
      }
      # end cek status_obat buat_obat23 - isal isal 1 november 2022

      # backup dan hapus
      require_once($base->kcfg['basedir'] . 'templates/v5/modules/inventory/inventory_transaction/inventory_transaction.php');
      $app = new inventory_transaction($base);
      $ok = $app->delete_resep($base, $regpid, $kode_trans, $_SESSION['userdata']->pid, 'boolean', 'u');
      if (!$ok)
      {
        $base->db->rollbackTrans();
        die("ERROR DELETE $regpid::$no_reg, $kode_trans : $app->errmsg");
      }

      /*
      if($ok) $ok = $base->dbQuery("DELETE FROM transaksi WHERE kode_trans=$kode_trans");
      if($ok) $ok = $base->dbQuery("DELETE FROM transaksi_d WHERE kode_trans=$kode_trans");
      if($ok) $ok = $base->dbQuery("DELETE FROM transaksi_puyer_d WHERE kode_trans=$kode_trans");
      if($ok) $ok = $base->dbQuery("SELECT reverse_journal_by_gltid($gltid)");
      */
      if($this->get_var('asal_pasien')=='OTC')
      {
       if($ok) $ok = $base->dbQuery("DELETE FROM regpatient WHERE regpid=".$regpid);
      }
            
    } # E: edit resep

    # JIKA PASIEN OTC INSERT DULU KE regpatient
    if($this->get_var('asal_pasien')=='OTC')
    {
      $regpid = $base->dbGetOne("SELECT nextval('regpatient_regpid_seq') as kode");

      $rm = 0;
      $dr_id = $this->get_var('dr_id','null');

      if ( intval($kode_trans_daily) ) {
        $rm = $base->dbGetOne("SELECT b.pid FROM transaksi_daily a INNER JOIN regpatient b ON b.regpid = a.noreg WHERE a.kode_trans = $kode_trans_daily");
        $dr_id = $base->dbGetOne("SELECT b.doctor_id FROM transaksi_daily a INNER JOIN regpatient b ON b.regpid = a.noreg WHERE a.kode_trans = $kode_trans_daily");
      }
       
      //sfii
// salah name     $id_no_mr_otc = $this->get_var('id_no_mr_otc');
			 $id_no_mr_otc = $this->get_var('no_mr_otc');
      $id_no_mr_otc = preg_replace('/[^0-9]/', '', $id_no_mr_otc);
      $id_edit_penjamin = $this->get_var('id_edit_penjamin') ? $this->get_var('id_edit_penjamin') : 'NULL';
      $no_antrian_pendaftaran = $this->get_var('no_antrian_pendaftaran', '', 'txt');

      $add_col ='';
      $add_val = '';
      if($no_antrian_pendaftaran != '')
	{
		$add_col .= 'no_antrian_pendaftaran,';
		$add_val .= "$no_antrian_pendaftaran";
	}

      if($id_no_mr_otc !='')
      {
        $sql = "INSERT INTO regpatient (ifirm_id,regpid,pid,is_perjanjian,current_dept_nr,nama_bebas,doctor_id,is_discharged,no_antrian_pendaftaran,create_id,modify_id) VALUES
                                           (".$id_edit_penjamin.", $regpid,".$id_no_mr_otc.",'f',57,'".$this->get_var('nama_pasien')."',".$this->get_var('dr_id','null').",'t','$no_antrian_pendaftaran',".$this->S['userdata']->pid.",".$this->S['userdata']->pid.")";
      }
      else
      { 
      $sql = "INSERT INTO regpatient (ifirm_id,regpid,pid,is_perjanjian,current_dept_nr,nama_bebas,doctor_id,is_discharged,discharge_date,create_id,modify_id,lahir_bebas,sex_bebas, no_antrian_pendaftaran) 
                              VALUES (".$id_edit_penjamin.", $regpid,$rm,'f',57,'".$this->get_var('nama_pasien')."',".$dr_id.",'t','NOW()',".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",'".$this->get_var('tgl_lahir_otc')."','".$this->get_var('jk_o')."','$no_antrian_pendaftaran')";    
        // $sql = "INSERT INTO regpatient (regpid,pid,is_perjanjian,current_dept_nr,nama_bebas,doctor_id,is_discharged,discharge_date,create_id,modify_id,lahir_bebas,sex_bebas) 
        //                       VALUES ($regpid,$rm,'f',57,'".$this->get_var('nama_pasien')."',".$dr_id.",'t','NOW()',".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",'".$this->get_var('tgl_lahir_otc')."','".$this->get_var('jk_o')."')";
        $id_no_mr_otc = $rm;
      }
      if($ok) $ok = $base->dbQuery($sql);
    }
    
    # INSERT KE TABLE TRANSAKSI
    $kode_trans = $base->dbGetOne("SELECT nextval('transapotik_seq') as kode");   
    // $resep      = $this->_getResep($base);
    // $pid        = ($this->get_var('asal_pasien')=='OTC')?$id_no_mr_otc:str_replace('-','',$norm); // hotfix_bug_norm
    $kode_ruang = ($this->get_var('asal_pasien')=='Rawat Inap')?$this->get_var('hcid'):'0';
        
    if($this->get_var('no_reg')!='') 
      $pid_pasien = $base->dbGetOne("SELECT pid FROM regpatient WHERE no_reg='".$this->get_var('no_reg')."'");

    $pid = !empty($pid_pasien) ? $pid_pasien : $id_no_mr_otc; // hotfix_bug_norm
        
    if($this->get_var('no_reg')!='' && ($this->get_var('tipe_rawat')=='ip' || $this->get_var('tipe_rawat')=='op'))
    {
      $regpid = $base->dbGetOne("SELECT regpid FROM regpatient WHERE no_reg='".$this->get_var('no_reg')."'");
    }
    
    if($this->get_var('penjamin')!='' && $this->get_var('firm_id')!='' && ($this->get_var('tipe_rawat')=='ip' || $this->get_var('tipe_rawat')=='op'))
    {
      $rec['is_perusahaan'] = 't';
      $is_perusahaan = 't'; 
    }
    else
    {
      $rec['is_perusahaan'] = 'f';
      $is_perusahaan = 'f';
    }
          
    if (intval($this->get_var('no_reg')) != 0)
    {
      $rec['is_paketrawat'] = 't';
      $is_paketrawat = 't';
    }
    else
    {
      $is_paketrawat = 'f';
    }

    $is_paketrawat = 't';   
  
    if($this->get_var('dr_id') != '') 
      $mydoctor = $base->dbgetone("SELECT name_real FROM person WHERE pid = ".$this->get_var('dr_id'));

    $list_barang = array();

    foreach($this->get_var('lists') AS $dataBrg)
    {
        $list_barang[] = $dataBrg[13]; //KODE BARANG, JIKA MENGUBAH URUTAN GRID (ADA PENYISIPAN ROW TAMBAHAN) WAJIB DISESUAIKAN  JUGA
    }
    
    $this->inventory_lock_system($base, $kode_gk, $list_barang);

    # $resep = $this->_get_next_noresep($base, $regpid);
    $resep      = ($old_no_resep=='')?$this->get_no_resep_rev($base,'t',$kode_trans):$old_no_resep;

        $sqlo = "INSERT INTO transaksi (nama_pasien, tanggal,total, kode_dr,dr_luar,noreg,kode_trans,kode_gk,no_resep,nama_user,is_paid,is_perusahaan,
                                        is_validate,jml_lbr_resep,create_id,modify_id,kode_ruang,total_nett,tgl_resep,status_pasien,asal_pasien,norm,total_dijamin,biaya_lain,
                                        shift,no_kwitansi1,no_kwitansi2,id_otc,noreg_new,notlp,keterangan,kode_trans_daily,is_paketrawat,odid $add_field_antrian, fgid_jp,patient_otc_bpjs) VALUES
                                        ('".$nama_pasien."','".$tanggal_resep."',$total_setelah_potongan,".$this->get_var('dr_id','null').",'".$mydoctor."',
                                         $regpid,$kode_trans,$kode_gk,'$resep','".$_SESSION['userdata']->login_name."','t','$is_perusahaan','f',".$this->get_var('jml_lbr_resep',1).",".
                                         $_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",".$kode_ruang.",
                                         $total_net,'".$this->get_var('tgl_resep')."','".$this->get_var('tipe_pasien')."','".$this->get_var('asal_pasien')."',$pid,
                                         ".$this->get_var('total_dijamin',0).",".$this->get_var('biaya_lain',0).",'','-','-','','','".$this->get_var('no_telp')."','',$kode_trans_daily,
                                         '$is_paketrawat',".$this->get_var('odid','0').$add_value_antrian.", ".$fgid_jp.",'".$patient_otc_bpjs."')";
    
       
    if($ok) $ok = $base->dbQuery($sqlo);
    # END INSERT TABLE TRANSAKSI
        
    ### insert ke gl_trans  

    $pid = str_replace('-','',$norm);
    $rec1 = array();
    $rec1['gttid']        = 10;
    $rec1['description']  = "GS PID#".$pid." ".$this->get_var('nama_pasien');
    $rec1['create_id']    = $rec1['modify_id'] = $_SESSION['userdata']->pid;
    $rec1['trans_date']   = 'now()';
    $rec1['gcid']         = 1;
    $rec1['kode_gk']      = $kode_gk; # 1 = id gudang
    $rec1['other_id']     = 1; # pid pasien
    $rec1['reff_id']      = ($this->get_var('dr_id')!='') ? $this->get_var('dr_id') : 0; # id dokter kalau pasien OTC dokter harus ada ? digimanakan?
    $rec1['regpid']       = $regpid;
    $rec1['reff_name']    = $this->get_var('nama_pasien');
    $rec1['reff_code']    = $resep;
    $sql = "SELECT * FROM gl_trans WHERE 1=2";
    $rs = $base->dbQuery($sql);
    
    $sqlp = $base->db->getInsertSql($rs, $rec1);
    if($ok) $ok = $base->dbQuery($sqlp);
    
    # rawat inap atau rawat jalan ? untuk membedakan masuk ke coa_cogs atau ke coa_cogs_inpatient
    if($this->get_var('no_reg') != ''){
      $px = $base->dbQuery("SELECT is_inpatient, ifirm_id from regpatient where regpid='".$regpid."'");
      $rawat_inap = $px->fields['is_inpatient'];
      $ifirm_id = $px->fields['ifirm_id'];
    }

    if($id_edit_penjamin != '')
      $ifirm_id = $id_edit_penjamin;
        
    $i = 1;
    $key_stok = 0;
    $rec2 = array();
    $rec3 = array();
    $rec4 = array();
    $rec5 = array();

    /***
     *array {
       * [0] => nomor
       * [1] => nomor anak racikan
       * [2] => checkbox
       * [3] => nama obat
       * [4] => qty
       * [5] => kode satuan
       * [6] => harga jual
       * [7] => tuslah
       * [8] => subtotal
       * [9] => signa
       * [10] => signa+
       * [11] => dosis
       * [12] => warning
       * [13] => kode barang
       * [14] => 
       * [15] => dijamin
       * [20] => is_order
    ***/

    $sqli     = array();
    $kode_brg = array();
    $quantity = array();
        
    $kode_trans = $base->dbGetOne("SELECT currval('transapotik_seq') as kode");
    $gltid      = $base->dbGetOne("SELECT currval('gl_trans_gltid_seq') as kode");
    $sudah_pr = false;  

    # setup723, variable buat nampung data obat 23 nya
    $list_obat_23 = array();

		$count_jumlah_obat = 0; // ttid_129202

    $ifirm_bpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs'");
    $cost_bpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'cost_bpjs'");
    $cost_non_bpjs_sc = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'cost_non_bpjs_sc'");
    $cost_bpjs_sc = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'cost_bpjs_sc'");

    $map_reuse = array();
    if (count($list_barang) > 0)
    {
      $kode_brg_in = array();
      foreach ($list_barang as $kd) $kode_brg_in[] = "'".$this->safe_sql($kd, 'txt')."'";

      $rs_brg = $base->dbQuery("SELECT kode_brg, limit_reuse, special_reuse
                            FROM mst_barang
                            WHERE kode_brg IN (".implode(',', $kode_brg_in).")");
      while (!$rs_brg->EOF)
      {
        $map_reuse[$rs_brg->fields['kode_brg']] = array(
          'limit_reuse'   => $rs_brg->fields['limit_reuse'],
          'special_reuse' => $rs_brg->fields['special_reuse'],
        );
        $rs_brg->MoveNext();
      }
    }

		$zz = 1;
    foreach($this->get_var('lists') as $k => $v)
    {
      if(!$ok) break;

			// B:ttid_129202
      $dont_skip_insert_ke_transd = true;
      $tambah_count_obat = 1;
      // E:ttid_129202

      # setup723, kalau ada data obat 23 masukan ke list obat 23
      if ( floatval($v[29]) > 0 )
      {
        $list_obat_23[] = $v;
      }

      # setup723, override $v[4] kalau ada obat 7 - 23
      if ( floatval($v[28]) > 0 )
      {
        $v[4] = $v[28];
        $jenis_perawatan = $rawat_inap == 't' ? 2 : 1;
        $sql = "SELECT get_tuslah(1,'',".$jenis_perawatan.",".$v[4].")";   
        $tuslah = $base->dbgetone($sql);
        $v[7] = $tuslah;
      } else if(floatval($v[28]) == 0 && floatval($v[29]) > 0 && $this->get_var('md') != 'edit_resep'){ // B:ttid_129202 //hanya jangan input ketika resep baru, dengan 7 = 0 dan 23 > 0
        $v[4] = $v[28];
        $dont_skip_insert_ke_transd = false;
        $tambah_count_obat = 0;
      } // E:ttid_129202


      # pakai ceil jika kebijakan rumah sakit tidak bisa input qty obat dengan decimal
      # $v[4] = ceil($v[4]);

      # pakai parseFloat jika qty boleh diinput dengan decimal
      $v[4] = floatval($v[4]);

			$count_jumlah_obat += $tambah_count_obat; // ttid_129202

      $kode_brg      = $v[13]; # substr($v[3],0,8);
      $nama_barang   = $v[3];

      $reff_id       = $base->dbGetOne("select nextval('gl_transdetail_gltdid_seq') as kode");

      #$isi_kecil     = ($v[13]!='')?$base->dbGetOne("select get_isikecil('".$kode_brg."','".$v[5]."') as isikecil"):0;
      #$avg           = ($v[13]!='')?$base->dbGetOne("select get_avg_value('".$kode_brg."','".$v[5]."')"):0;

      $fields_change = ($rawat_inap=='t') ? 'coa_cogs_inpatient' : 'coa_cogs';
      $scogs         = "SELECT b.".$fields_change." FROM mst_barang a, mst_kel_brg b WHERE b.kel_brg=a.kel_brg AND a.kode_brg='".trim($kode_brg)."'";
      $coaid_cogs    = ($v[13] != '') ? $base->dbGetOne($scogs) : 0;

      # $stok          = ($v[13]!='')?$base->dbGetOne("select get_item_qty('".rtrim($kode_brg)."',$kode_gk,'".rtrim($v[5])."','".$this->get_var('tanggal')."',false) as qty"):0;
            
      # Jika header racikan maka
      if($v[13] == '') # hdr racikan
      {
        $qty_racikan = $v[4]; # simpan dulu qty nya
        $isi_kecil   = 0; # isi kecil default nol (tidak ada isi kecil),
        $avg         = 0; # header racikan tidak mempunyai wacc
        $stok        = 0;
      }
      else
      {
        # jika record ini adalah anak racikan maka gunakan satuan default yang ada di kolom 22 bukan dari kolom 5, 
        # karena kolom 5 bisa diganti ke satuan dosis 
        if($v[1] != '') # anak racikan
        {  
          $stok       = $base->dbGetOne("SELECT get_item_qty_new('".rtrim($kode_brg)."',$kode_gk,'".rtrim($v[22])."','".$this->get_var('tanggal')."',false) as qty");
          $isi_kecil  = $base->dbGetOne("SELECT get_isikecil('".$kode_brg."','".$v[22]."') as isikecil");
          $avg        = $base->dbGetOne("SELECT get_avg_value_new('".$kode_brg."','".$v[22]."')");
        }
        else
        {
          $stok       = $base->dbGetOne("SELECT get_item_qty_new('".rtrim($kode_brg)."',$kode_gk,'".rtrim($v[5])."','".$this->get_var('tanggal')."',false) as qty");
          $isi_kecil  = $base->dbGetOne("SELECT get_isikecil('".$kode_brg."','".$v[5]."') as isikecil");
          $avg        = $base->dbGetOne("SELECT get_avg_value_new('".$kode_brg."','".$v[5]."')");
        }
      } 

      # jika bukan racikan
      if(is_numeric($v[0]) && $v[0] != '' && $v[13] != '') # bukan hdr racikan, normal
      {
        $kode[$k] = $kode_brg;
        $quantity[$k] = ($v[4]); //ceil($v[4]);

        if($this->get_var('md') == 'edit_resep')
        {
          $kuantiti = $base->dbGetOne("SELECT banyak FROM transaksi_d WHERE kode_trans='".$this->get_var('kode_trans')."' AND kode_brg='".$kode_brg."'");
          $stok = $stok + $kuantiti;
        }
        
        // untuk ngecek jangan lupa di cek juga dengan resep 23, ngeceknya di sini aja, karena kalau di _insert_obat23, itu diujung, bikin berat
        if(($v[4]+$v[29]) < $stok && $v[20] == 1)
        {
          $ok = false;
          die('Stok Item '.$nama_barang.' Masih Mencukupi Tidak bisa Order pasien. Please wait ...<script>alert(\'Stok Item '.$nama_barang.' Masih Mencukupi Tidak bisa Order pasien.\')</script><script>window.location.replace(\'index.php?mod=resep_pasien&&cmd='.$cmd.'&'.MYSID.'\');</script>');
          break;
        
        }
               
        // untuk ngecek jangan lupa di cek juga dengan resep 23 , ngeceknya di sini aja, karena kalau di _insert_obat23, itu diujung, bikin berat
        if(($v[4]+$v[29]) > $stok && $v[20] == 0 && $v[1] == '')
        {
          $ok = false;
                   
          $url_back  = $this->get_var('linknya').'&tipe_rawat='.$this->get_var('tipe_rawat').'&dept='.$this->get_var('dept');
 
					if ($this->S['userdata']->pid == 1) var_dump($stok);
					if ($this->S['userdata']->pid == 1) die('Stok Item '.$nama_barang.' Tidak Mencukupi.');
          die('Stok Item '.$nama_barang.' Tidak Mencukupi. Please wait ...<script>alert(\'Stok Item '.$nama_barang.' Tidak Mencukupi.\')</script><script>window.location.replace(\''.$url_back.'\');</script>');
          break;
        }     
            
        $qty          = $isi_kecil * ($v[4]);
        $kode_trans_d = $base->dbGetOne("SELECT nextval('transapotik_d_seq') as kode");
                
        $periode_id = $base->dbgetone("SELECT MAX(periode_id) FROM periode_tarif WHERE periode_start <= now() ");
                
        $rec2["kode_brg"]               = $kode_brg;

        # jika input tidak diizinkan pakai decimal uncomend yg ini
        # $rec2["banyak"]                 = $v[4];
        # $rec2["jumlah"]                 = ($v[4] * $v[6]) + $v[7];

        # jika input diizinkan pakai decimal dan jika obat paten maka qty bulatkan
        $rec2["banyak"]                 = ($v[4]);

        if (isset($map_reuse[$kode_brg]) && $map_reuse[$kode_brg]['special_reuse'] == 't')
				{
					$limit_reuse = $map_reuse[$kode_brg]['limit_reuse'];
					if ($limit_reuse == 1) $limit_reuse = 2;

					$reduce_cost = ($ifirm_id == $ifirm_bpjs) ? $cost_bpjs_sc / 100 : $cost_non_bpjs_sc / 100;

					if ($limit_reuse > 0 && $reduce_cost > 0)
						$v[6] = ($v[6] / ($limit_reuse * $reduce_cost));
				}
        
        $rec2["jumlah"]                 = (($v[4]) * $v[6]) + $v[7];
        $rec2["harga_satuan"]           = $v[6];
        $rec2["embalase"]               = $v[7];
        $rec2["kode_trans"]             = $kode_trans;
        $rec2["kode_satuan"]            = $v[5];

        # di omni, signa nya di concate dengan satuna beri / satuan pakai, jadi harus di pisahkan dulu
        $signa_val = $v[9];
        if ( strpos($v[9], '(') )
        {
          $_idx = strpos($v[9], '(');
          $signa_val = substr($v[9], 0, $_idx-1);
        }

        $rec2["signa"]                  = $signa_val;
        
        # $rec2["signa_tambahan"] = $v[10]; # penyesuaian omni
        $rec2["waktu_minum"]            = $v[10]; # penyesuaian omni

        $rec2["kode_trans_d"]           = $kode_trans_d;
        $rec2["nama_barang"]            = $v[3];
        $rec2["tuslah"]                 = 0;
        $rec2["is_apotik"]              = 't';
        $rec2["is_dijamin"]             = ($v[15]=='')?'f':$v[15];
        $rec2["potongan"]               = $this->get_var('total_potongan');
        $rec2["bphid"]                  = 16;
        $rec2["puyer"]                  = '';
        $rec2["harga_jaminan"]          = 0; # ($v['jamin']=='t') ? $v['subtotal'] : 0; # $this->get_var('total_dijamin');
        
        # $rec2["dosis"]          = $v[11]; # penyesuaian omni
        $rec2["waktu_minum_tambahan"]   = $v[11]; # penyesuaian omni

        $rec2["peringatan"]             = $v[12];
        $rec2["hargaratarata"]          = $v[6];
        $rec2["kode_gk_obat"]           = $kode_gk;
        $rec2["is_order"]               = $v[20];
        $rec2["periode_id"]             = $periode_id;
        $rec2["kode_trans_d_daily"]     = $v[23];
        $rec2["lama_penggunaan"]        = $v[24]; # penyesuaian omni
        $rec2["satuan_pakai"]           = $v[25]; # penyesuaian omni
        $rec2["ppid"]                   = $v[26]; # ppid paket
        $rec2['is_reuse']        = $base->dbGetOne("Select is_reuse from mst_barang where kode_brg = '".$kode_brg."'");

        if($is_edit_23 == 't'){
					$rec2["status_obat"] = 1; # update status_obat buat_obat23 - isal 22 juli 2021
        }
       
			if($dont_skip_insert_ke_transd){ // ttid_129202
        $rec2["medis_type"]             = 'NC'; //HARDCODE SEMENTARA JIKA NON-RACIKAN MAKA TYPE NC
        
        $sql = "SELECT * FROM transaksi_d WHERE 1=2";
        $rs = $base->dbquery($sql);
        $sql = $base->db->getInsertSql($rs, $rec2);
        if($ok) $ok = $base->dbQuery($sql);
                
        if($ok)
        {
          if($kode_trans_daily != 'null')
          {
            $ok = $base->dbQuery("UPDATE transaksi_daily_d 
                                  SET telah_diberi= COALESCE(telah_diberi,0) + ".ceil($v[4])." 
                                  WHERE kode_brg='".$kode_brg."' AND kode_trans=$kode_trans_daily");
          }
        }
			 }
      }

      # header racikan
      if($v[13] == '')
      {
        $v[6] = 0;
        foreach ($this->get_var('lists') as $kz => $vz) {
          if (isset($vz[1]) && strpos($vz[1], $v[0].'.')===0) {
            $data_dosis = str_replace("\\", "", $vz[21]);
            $data_dosis = json_decode($data_dosis);
            $konversi = $data_dosis->$vz[5];
            if($vz[5] != $vz[22] && $konversi[0]>0 && $konversi[0]!='')
            {
              $v[6] += ceil($qty_racikan * $vz[4] / $konversi[0])*$vz[6];
            }
            else
            {
              $v[6] += ceil($qty_racikan * $vz[4])*$vz[6];
            }
          }
        }
        $v[6] = $v[6]/$qty_racikan;
        if(!isset($v[6]) || $v[6] === '' || strtolower($v[6]) === 'nan' || strtolower($v[6]) === 'undefined')
        {
          $ok = false;
          die('<script>alert(\'Nilai Header Racikan 0\')</script><script>window.location.replace(\'index.php?mod=resep_pasien&&cmd='.$cmd.'&'.MYSID.'\');</script>');
          break;
        }
        $kode_trans_d_p                 = $base->dbGetOne("SELECT nextval('transapotik_d_seq') as kode");
        $periode_id                     = $base->dbgetone("SELECT MAX(periode_id) FROM periode_tarif WHERE periode_start <= now() ");
        
        $rec3["kode_trans"]             = $kode_trans;
        $rec3["kode_trans_d"]           = $kode_trans_d_p;
        $rec3["kode_brg"]               = 'OBT00000';
        $rec3["banyak"]                 = $v[4];
        $rec3["jumlah"]                 = ($v[4] * $v[6]) + $v[7];
        $rec3["harga_satuan"]           = $v[6];
        $rec3["embalase"]               = $v[7];
        $rec3["kode_satuan"]            = $v[5];
        
        # di omni, signa nya di concate dengan satuna beri / satuan pakai, jadi harus di pisahkan dulu
        $signa_val = $v[9];
        if ( strpos($v[9], '(') )
        {
          $_idx = strpos($v[9], '(');
          $signa_val = substr($v[9], 0, $_idx-1);
        }

        $rec3["signa"]                  = $signa_val;

        # $rec3["signa_tambahan"]         = $v[10];
        # $rec3["dosis"]                  = $v[11];
        $rec3["waktu_minum"]            = $v[10]; # penyesuaian omni
        $rec3["waktu_minum_tambahan"]   = $v[11]; # penyesuaian omni

        $rec3["peringatan"]             = $v[12];   
        $rec3["is_dijamin"]             = ($v[15] == '') ? 'f' : $v[15];        
        $rec3["nama_barang"]            = $v[3];        
        $rec3["tuslah"]                 = 0;
        $rec3["hargaratarata"]          = 0;
        $rec3["kode_gk_obat"]           = $kode_gk;
        $rec3["selisih_edit_puyer"]     = '';
        $rec3["periode_id"]             = $periode_id;
        $rec3["kode_trans_d_daily"]     = $v[23];
        $rec3["lama_penggunaan"]        = $v[24]; # penyesuaian omni
        $rec3["satuan_pakai"]           = $v[25]; # penyesuaian omni
        $rec3["medis_type"]             = 'SD'; //HARDCODE SEMENTARA JIKA RACIKAN MAKA TYPE SD (RESEP D.T.D)
        
        $sql = "SELECT * FROM transaksi_d WHERE 1=2";
        $rs = $base->dbquery($sql);
        $sql = $base->db->getInsertSql($rs, $rec3);
        if($ok) $ok = $base->dbQuery($sql);
      }
      
      # Jika anak racikan
      if($v[1] != '')
      {
        # $stok = $base->dbGetOne("select get_item_qty('".rtrim($kode_brg)."',$kode_gk,'".rtrim($v[5])."','".$this->get_var('tanggal')."',false) as qty");

        #$banyak = 0;
        $banyak = $v[4];
                
        # Jika satuan resep tidak sama dengan satuan default(transaksi menggunakan satuan dosis), maka qty harus dibagi satuan konversi & dikali qty header racikannnya
        if($v[5] != $v[22])
        {
          $data_dosis = str_replace("\\", "", $v[21]);
          $data_dosis = json_decode($data_dosis);
          $konversi = $data_dosis->$v[5];
          $v[4] = ceil($qty_racikan * $v[4] / $konversi[0]);
        }
        else
        {
          $v[4] = ceil($qty_racikan * $v[4]);
        }

        $jumlah = ($kode[$k] == $kode_brg) ? ($quantity[$k]+$v[4]) : $v[4];
                            
        if($this->get_var('md') == 'edit_resep')
        {
          $kuantiti = $base->dbGetOne("SELECT banyak FROM transaksi_d WHERE kode_trans='".$this->get_var('kode_trans')."' AND kode_brg='".$kode_brg."'");
          $stok = $stok + $kuantiti;
        }
          
        if($jumlah > $stok)
        {
          $ok = false;
          die('Stok Item '.$nama_barang.' Tidak Mencukupi. Please wait ...<script>alert(\'Stok Item '.$nama_barang.' Tidak Mencukupi\')</script><script>window.location.replace(\'index.php?mod=resep_pasien&&cmd='.$cmd.'&'.MYSID.'\');</script>');
          break;
        }

        $qty2 = $isi_kecil * $v[4];

        # anak puyer
        $kode_trans_d_d              = $base->dbGetOne("SELECT nextval('transaksi_puyer_d_kode_trans_d_d_seq') as kode");
        $rec3["kode_trans"]          = $kode_trans;
        $rec3["kode_trans_d"]        = $kode_trans_d_p;
        $rec3["kode_brg"]            = $kode_brg;

        # $rec3["banyak"]              = ($v[5] != $v[22]) ? $banyak : $v[4];

        $rec3["banyak"]              = $banyak;
        $rec3["jumlah"]              = $v[8];# ($v[4]*$v[6]) + $v[7]; # masukan apa adanya
        $rec3["harga_satuan"]        = $v[6];
        $rec3["embalase"]            = $v[7];
        $rec3["kode_satuan"]         = $v[5];
        $rec3["biaya_pasien"]        = $this->_getHargaStandar($base,$kode_brg);
        $rec2["is_dijamin"]          = ($v[15]=='')?'f':$v[15];
        $rec3["nama_barang"]         = $v[3];
        $rec3["kode_trans_d_d"]      = $kode_trans_d_d;
        $rec3["tuslah"]              = 0;
        $rec3["hargaratarata"]       = 0;
        $rec3["kode_gk_obat_puyer"]  = $kode_gk;
        $rec3["selisih_edit_puyer"]  = '';
        $rec3["kode_satuan_default"] = $v[22];
        $rec3["qty_konversi"]        = ($konversi[0] == '') ? 0 : $konversi[0];

        $sql = "SELECT * FROM transaksi_puyer_d WHERE 1=2";
        $rs = $base->dbquery($sql);
        $sql = $base->db->getInsertSql($rs, $rec3);
        if($ok) $ok = $base->dbQuery($sql);
      }

      //############################
      //############################
      // gl_trans & gl_transdetail
      //############################
      //############################

      /**
        //Jika header racikan(OBT00000) ga usah query stok coy berat2in aja, dah ga ada stoknya ini  
        //Jangan difilter trans_date, stok masalah jika ada item yg sama dalam satu transaksi resep(ada dilist biasa & list racikan)
        $sql_stok = "SELECT a.kode_brg,c.kode_satuan, a.coaid AS coa_inv, a.volume_sisa AS vol,a.reff_date, a.stock_id
                     FROM (SELECT a.kode_brg, a.coaid, SUM(a.vol * b.IsiKecil) As volume_sisa,a.reff_date, 
                                  (CASE WHEN a.vol<0 THEN a.reff_id ELSE a.gltdid END) AS stock_id 
                           FROM gl_transdetail a, barang_satuan b 
                           WHERE a.kode_brg IS NOT NULL AND a.kode_gk IS NOT NULL AND a.vol IS NOT NULL AND 
                           a.kode_satuan IS NOT NULL AND a.reff_date NOTNULL AND 
                                 DATE(a.reff_date) > DATE(NOW()) AND a.kode_gk=$kode_gk AND a.kode_brg ='$kode_brg' AND 
                                 a.gttid <> 6 AND ---a.trans_date <= NOW() AND  
                                 a.kode_brg = b.kode_brg And a.kode_satuan = b.kode_satuan 
                              GROUP BY a.kode_brg, (CASE WHEN a.vol<0 THEN a.reff_id ELSE a.gltdid END), a.reff_date , a.coaid 
                              HAVING SUM(a.vol * b.isikecil) > 0.001) a 
                     INNER JOIN mst_barang c ON(a.kode_brg = c.kode_brg)
                     ORDER BY a.reff_date";
        $rs_stok = $base->dbquery($sql_stok);
      **/

      if(is_numeric($v[0]) && $v[0] != '' && $v[13] != '')
      {
        $data                     = array();
        $data['pid']              = $pid_pasien;
        $data['regpid']           = $regpid;
        $data['gttid']            = 10;
        $data['reff_code']        = $resep;
        $data['other_reff_code']  = $this->get_var('nama_pasien');
        $data['gltid']            = $gltid;
        $data['check_pid']        = true;
        $data['items']            = array();

        $myrec                    = array();
        $myrec['kode_brg']        = trim($v[13]);
        $arr_nama_brg             = explode('-',$v[3]);
        $nama_brg                 = $arr_nama_brg[1];
        $myrec['nama_brg']        = $nama_brg;
        $myrec['kode_gk']         = $kode_gk;
        $myrec['log_data']        = 'satuan_dosis';
        $myrec['kode_trans_d']    = $kode_trans_d;
        $myrec['qty']             = -1 * (($v[4])*$isi_kecil);
        $myrec['avg']             = $avg;
        $myrec['other_code']      = $v[9]; # cygna
        $myrec['other_value']     = $this->get_var('embalase'); # tuslah
        $myrec['other_subtotal']  = $v[8]; # harga jual sesuai qty
        $myrec['other_id']        = $pid_pasien; //pid pasien
        $myrec['gttid_type']      = $kode_trans_d; # kode_trans_d di transaksi_d

        if ($v[1] != '') $myrec['kode_satuan'] = $v[22];
        else $myrec['kode_satuan'] = $v[5];

        $data['items'][] = $myrec;



				if($dont_skip_insert_ke_transd){ // ttid_129202
        	# create gl_transdetail & update inventory_daily
        	$ok = $app->inventory_min($base, $data,'boolean');

        	if (!$ok) 
        	{
          	echo "ERROR: {$app->errmsg}<br>";
          	echo '<script>
                    alert("Proses GAGAL ! '.$app->errmsg.'");
                    history.back(-1); 
                </script>';
          	$tpl->assign('ONE',$ret);

        	}
				}
        /**
        $v['jumlah_kirim'] = $v[4]*$isi_kecil;
        for($stat=1; $stat<=2; $stat++)
        {
          unset($jumlah_kirim);
          $jumlah_kirim       = $v['jumlah_kirim'];
          $rec4['gltid']      = $gltid;
          $rec4['gttid']      = 10;           
          $rec4['gttid_type'] = $kode_trans_d;
          $arr_nama_brg       = explode('-',$v[3]);
          $nama_brg           = $arr_nama_brg[1];
          $rec4['detailnote'] = 'GS BRG#'.$kode_brg.$nama_brg;
          $rec4['create_id']  = $rec4['modify_id'] = $_SESSION['userdata']->pid;
          $rec4['trans_date'] = 'now()';// date('Y-m-d', strtotime($this->get_var('tanggal'))).' '.date('H:i:s');
          $rec4['gcid']       = 1; # selalu 1
          $rec4['kode_brg']   = trim($v[13]);
          $rec4['kode_gk']    = $kode_gk;
          $rec4['regpid']     = $regpid;
          $rec4['reff_code']  = $resep;
          $rec4['log_data']   = 'satuan_dosis';
          //foreach($arr_stok[$kode_brg] as $key => $value)
          $rs_stok->movefirst();
          while(!$rs_stok->EOF)
          {   
            $rec4['credit']       = 0;
            $rec4['debet']        = 0;
            $rec4['debet_curr']   = 0;                
            $rec4['credit_curr']  = 0;
              
            //$isikecil = $base->dbGetOne("select get_isikecil('".$kode_brg."','".$value['kode_satuan']."') as isikecil");
            if($jumlah_kirim <= 0)
            {
              if($v[20]=='0') break;
            }
            $temp = $jumlah_kirim;
            $jumlah_kirim = $jumlah_kirim - ($rs_stok->fields['vol']*$isi_kecil);
            
            if ($jumlah_kirim<=0)
            {
              $kirim = ($temp*$isi_kecil);
            }           
            else
            {
              $kirim = ($rs_stok->fields['vol']*$isi_kecil);
            }                                                         
            
            if($stat==1) // coa inventory
            { 
              #echo $avg;
              $rec4['vol']             = -($kirim);       
              $rec4['coaid']           = $rs_stok->fields['coa_inv'];
              $rec4['credit']          = ($kirim*$isi_kecil*$avg);
              $rec4['credit_curr']     = '';//$v['harga'];
              $rec4['reff_id']         = $rs_stok->fields['stock_id'];
              $rec4['kode_satuan']     = trim($rs_stok->fields['kode_satuan']);
              $rec4['other_code']      = $v[9]; // cygna
              $rec4['other_reff_code'] = $this->get_var('nama_pasien'); // nama pasien
              $rec4['other_value']     = $this->get_var('embalase'); // tuslah
              $rec4['other_subtotal']  = $v[8]; // harga jual sesuai qty
              $rec4['reff_date']       = $rs_stok->fields['reff_date']; // expired date
              $rec4['other_id']        = $pid_pasien; //pid pasien
              $rec4['coid']            = $rs_stok->fields['coid'];                
            }
            if($stat==2) // insert u/ coa cogs
            {             
              //$avg2 = $base->dbGetOne("select get_avg_value('".$kode_brg."','".$value['kode_satuan']."') as harga");
              #var_dump($avg2);     
              $rec4['vol']             = ($kirim);
              $rec4['coaid']           = $coaid_cogs;
              $rec4['debet']           = ($kirim*$isi_kecil*$avg);
              $rec4['kode_satuan']     = trim($rs_stok->fields['kode_satuan']);
              $rec4['debet_curr']      = 0;
              $rec4['reff_date']       = null;
              $rec4['other_id']        = null;
              $rec4['reff_id']         = $reff_id;
              $rec4['coid']            = $rs_stok->fields['coid'];
              $rec4['other_subtotal']  = null;
            }
            $sql = "SELECT * FROM gl_transdetail WHERE 1=2";
            $rs = $base->dbquery($sql);
            //$sqli[] = $base->db->getInsertSQL($rs,$rec4);
            $sql = $base->db->getInsertSql($rs, $rec4);
            if($ok) $ok = $base->dbQuery($sql);
            $rs_stok->movenext();             
          }
                    
          // jika jumlah permintaan masih ada dan ini adalah hutang serta untuk inventori maka
          if($jumlah_kirim > 0 AND $v[20]=='1' AND $stat==1 AND $ok) 
          {
             $ok=$this->_auto_adjusment($base,$avg,$rec4['gltid'],$jumlah_kirim,$kode_brg,$v[5],$kode_gk,$rec4['reff_date'],$kode_trans_d,$rec4['other_id'],$rec4['reff_code'],$rec4['other_reff_code'],$rec4['regpid'],$rec4['coaid']);
          }
        }               
        **/
      }

      # untuk racikan
      # header racikan, skip , ga ada update ke inventory_daily
      if($v[13] == '')
      {
        $rec6['credit']      = 0;
        $rec6['debet']       = 0;
        $rec6['debet_curr']  = 0;           
        $rec6['credit_curr'] = 0;         
        
        # Biar Ga banyak query & Berat coa racikan didefault ke 4308(kategori obat) karena ini sudah pasti, 
        # kecuali terjadi perubahan master gl_coa tuk inventory
        
        /*
          $coa_racikan = $base->dbGetOne("SELECT a.coa_inv,b.kode_brg,b.kode_satuan 
                          FROM mst_kel_brg a, mst_barang b
                          WHERE b.kel_brg=a.kel_brg AND b.kode_brg='OBT00000'");
        */

        $coa_racikan = 6301;
        
        # header puyer / racikan
        $rec6['gltid']           = $gltid;
        $rec6['gttid']           = 10;
        $rec6['coaid']           = $coa_racikan;
        $rec6['vol']             = 0;
        $rec6['kode_satuan']     = $v[5];
        $rec6['credit']          = 0;
        $rec6['credit_curr']     = 0;
        $rec6['detailnote']      = $v[3];
        $rec6['create_id']       = $rec6['modify_id'] = $_SESSION['userdata']->pid;
        $rec6['trans_date']      = 'now()';
        $rec6['gcid']            = 1; # selalu 1
        $rec6['gttid_type']      = $kode_trans_d_p; # kode_trans_d di transaksi_d
        $rec6['kode_brg']        = 'OBT00000'; # OBT00000 khusus puyer
        $rec6['kode_gk']         = $kode_gk; # kode_gk combo departemen
        $rec6['reff_id']         = NULL;
        $rec6['regpid']          = $regpid;
        $rec6['reff_code']       = $resep;
        $rec6['other_reff_code'] = $this->get_var('nama_pasien'); # nama pasien
        $rec6['other_value']     = ($v[4]); # untuk puyer, vol nya
        $arr_date                = explode('-',$this->get_var('tanggal'));
        $t                       = date('Y-m-d',strtotime($arr_date[2].'-'.$arr_date[1].'-'.$arr_date[0]));             
        $date                    = strtotime(date("Y-m-d", strtotime($tanggal )) . " +2 week");
        $rec6['reff_date']       = date('Y-m-d',$date); # expired date puyer: 2 minggu stlh trans_date
        $rec6['other_id']        = $pid_pasien; # pid pasien
            
        $sql = "SELECT * FROM gl_transdetail WHERE 1=2";
        $rs = $base->dbquery($sql);

        $sql = $base->db->getInsertSql($rs, $rec6);
        if($ok) $ok = $base->dbQuery($sql);
      }
      
      # jika ada anak racikan
      if($v[1] != '')
      {
        $data                     = array();
        $data['pid']              = $pid_pasien;
        $data['regpid']           = $regpid;
        $data['gttid']            = 10;
        $data['reff_code']        = $resep;
        $data['other_reff_code']  = $this->get_var('nama_pasien');
        $data['check_pid']        = true;

        $data['gltid']            = $gltid;
        $data['items']            = array();

        $myrec                    = array();
        $myrec['kode_brg']        = trim($v[13]);
        $arr_nama_brg             = explode('-',$v[3]);
        $nama_brg                 = $arr_nama_brg[1];
        $myrec['nama_brg']        = $nama_brg;
        $myrec['kode_gk']         = $kode_gk;
        $myrec['log_data']        = 'satuan_dosis';
        $myrec['kode_trans_d']    = $kode_trans_d;
        $myrec['qty']             = -1 * (($v[4]) * $isi_kecil);
        $myrec['avg']             = $avg;
        $myrec['other_code']      = $v[9]; # cygna
        $myrec['other_subtotal']  = $v[8]; # harga jual sesuai qty
        $myrec['other_id']        = $pid_pasien; # pid pasien
        $myrec['gttid_type']      = $kode_trans_d_p; # kode_trans_d di transaksi_d
        $myrec['subid']           = $kode_trans_d_d; # kode_trans_d_d dari transaksi_puyer_d (khusus untuk detail puyer)

        if ($v[1]!='') $myrec['kode_satuan'] = $v[22];
        else $myrec['kode_satuan'] = $v[5];

        $data['items'][] = $myrec;


    //if($this->S['userdata']->pid==1 && $_SERVER['REMOTE_ADDR'] == '10.100.4.51')  $this->myprint_r($rec6);


        # create gl_transdetail & update inventory_daily
        $ok = $app->inventory_min($base, $data,'boolean');
         
        /**
        $v['jumlah_kirim'] = $v[4];
        for($stat=1; $stat<=2; $stat++)
        {
          unset($jumlah_kirim);
          $jumlah_kirim      = $v['jumlah_kirim'];
                  
          $rec5['gltid']      = $gltid;
          $rec5['gttid']      = 10;         
          $arr_nama_brg       = explode('-',$v[3]);
          $nama_brg           = $arr_nama_brg[1];
          $rec5['detailnote'] = 'GS BRG#'.$kode_brg.$nama_brg;
          $rec5['create_id']  = $rec5['modify_id'] = $_SESSION['userdata']->pid;
          $rec5['trans_date'] = 'now()';//date('Y-m-d', strtotime($this->get_var('tanggal'))).' '.date('H:i:s');
          $rec5['gcid']       = 1; # selalu 1
          $rec5['gttid_type'] = $kode_trans_d_p; # kode_trans_d di transaksi_d
          $rec5['kode_brg']   = trim($v[13]);
          $rec5['kode_gk']    = $kode_gk; # kode_gk combo departemen
          $rec5['regpid']     = $regpid;
          $rec5['reff_code']  = $resep;
          //$rec5['other_value'] = null;
                    
          //foreach($arr_stok[$kode_brg] as $key => $value)
          $rs_stok->movefirst();
          while(!$rs_stok->EOF)
          {
            $rec5['credit']      = 0;
            $rec5['debet']       = 0;
            $rec5['debet_curr']  = 0;               
            $rec5['credit_curr'] = 0;                 
                      
            //$isikecil = $base->dbGetOne("select get_isikecil('".$kode_brg."','".$value['kode_satuan']."') as isikecil");
            if($jumlah_kirim <= 0)
            {
              break;
            }
            $temp = $jumlah_kirim;
            $jumlah_kirim = $jumlah_kirim - ($rs_stok->fields['vol']*$isi_kecil);
                      
            if ($jumlah_kirim<=0)
            {
              $kirim = ($temp*$isi_kecil);
            }           
            else
            {
              $kirim = ($rs_stok->fields['vol']*$isi_kecil);
            }                                                         
                                      
            if($stat==1) // coa inventory
            {               
              //$avg = $base->dbGetOne("select get_avg_value('".$kode_brg."','".$value['kode_satuan']."') as harga");
              //$isikecil = $base->dbGetOne("select get_isikecil('".$kode_brg."','".$value['kode_satuan']."') as isikecil");
              
              $rec5['vol']             = -($kirim);       
              $rec5['coaid']           = $rs_stok->fields['coa_inv'];
              $rec5['credit']          = ($kirim*$isi_kecil*$avg);
              $rec5['credit_curr']     = '';//$vv['harga'];
              $rec5['reff_id']         = $rs_stok->fields['stock_id'];
              $rec5['kode_satuan']     = trim($rs_stok->fields['kode_satuan']);
              $rec5['other_code']      = $v[9]; // cygna
              $rec5['other_reff_code'] = $this->get_var('nama_pasien'); // nama pasien
              //$rec5['other_value'] = $this->get_var('embalase'); // tuslah
              $rec5['other_subtotal']  = $v[8]; // harga jual sesuai qty
              $rec5['reff_date']       = $rs_stok->fields['reff_date']; // expired date
              $rec5['other_id']        = $pid_pasien; //pid pasien  
              $rec5['subid']           = $kode_trans_d_d; # kode_trans_d_d dari transaksi_puyer_d (khusus untuk detail puyer)
              $rec5['coid']            =$rs_stok->fields['coid'];
            }
                      
            if($stat==2) // insert u/ coa cogs
            {
              //$avg2 = $base->dbGetOne("select get_avg_value('".$kode_brg."','".$value['kode_satuan']."') as harga");
              $fields_change           = ($rawat_inap=='t')?'coa_cogs_inpatient':'coa_cogs';
              $rec5['vol']             = ($kirim);
              $scogs                   = "SELECT b.".$fields_change." FROM mst_barang a, mst_kel_brg b WHERE b.kel_brg=a.kel_brg AND a.kode_brg='".trim($kode_brg)."'";
              $coaid                   = $base->dbGetOne($scogs);
              $rec5['coaid']           = $coaid;
              $rec5['debet']           = ($kirim*$isi_kecil*$avg);
              $rec5['kode_satuan']     = trim($rs_stok->fields['kode_satuan']);
              $rec5['debet_curr']      = 0;               
              $rec5['reff_id']         = $reff_id; #ref ke row source gltdid di gl_transdetail sebelumnya 
              $rec5['subid']           = null;
              $rec5['other_reff_code'] = null;
              $rec5['other_id']        = null;
              $rec5['reff_date']       = null;
              $rec5['coid']            = $rs_stok->fields['coid'];
              $rec5['other_subtotal']  = null;
            }
            //print_r($rec5);
            $sql = "SELECT * FROM gl_transdetail WHERE 1=2";
            $rs = $base->dbquery($sql);
            //$sqli[] = $base->db->getInsertSQL($rs,$rec5);
                        $sql = $base->db->getInsertSql($rs, $rec5);
                  if($ok) $ok = $base->dbQuery($sql);
                        $rs_stok->movenext();
          }
        }
        **/
      }       

      // if($ok AND ($this->get_var('md') != 'edit_resep'))
      if($ok) 
			{

        $cek_kons = $base->dbQuery("SELECT is_consignee, harga_beli  FROM mst_barang a, mst_kel_brg b WHERE a.kel_brg=b.kel_brg AND a.kode_brg='".trim($v[13])."'");
        if($cek_kons->fields['is_consignee']=='t'){
                    if($ok AND !$sudah_pr){
												$is_inpatient    = $base->dbGetOne("SELECT is_inpatient FROM mst_otoritas_d WHERE kode_otoritas_d = $kode_gk") == 't' ? 't' : 'f';
												$kode_spbgk      = $base->dbGetOne("select get_next_kode_pr('PR PHARMACY', '$is_inpatient')");
                        $kode_po         = $base->dbGetOne("select nextval('spb_gudang_kecil_kode_po_seq') as kode");

												$kode_gk_pr = $base->dbGetOne("SELECT kode_otoritas_d FROM mst_otoritas_d a
													WHERE ((kode_otoritas = 1 AND is_farmasi IS TRUE AND is_inpatient = '$is_inpatient') AND is_req_gudang IS TRUE)
													ORDER BY otoritas_d LIMIT 1");
                        $ok = $base->dbquery("INSERT INTO spb_gudang_kecil(kode_spbgk,kode_po,tgl_spbgk,keterangan, status,total, kode_gk, petugas_peminta, create_id, modify_id, is_purchase, is_obat, kode_trans, is_inpatient) VALUES('".$kode_spbgk."',$kode_po,'".date('Y-m-d')."','Auto PR konsinyasi','1',0,$kode_gk_pr,'".trim(sprintf("%99s",$_SESSION['userdata']->real_name))."',".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",'t','t',".$kode_trans.", '$is_inpatient')");
                        $sudah_pr = true;
                    }

                    $kode_spbgk_d    = $this->_get_next_po_ruang_detail($kode_spbgk,$zz++);
                    $status          = 2;
                    $harga_beli = $cek_kons->fields['harga_beli']*1;
            $obatsupp = $base->dbQuery("SELECT harga, disc_persen, kode_supp FROM obatsupplier WHERE is_supplier_utama='t' AND kode_brg='".trim($v[13])."'");
                    $harga_beli = ($obatsupplier->fields['harga']!='')?$obatsupplier->fields['harga']:$harga_beli;
                    $diskon_supp = ($obatsupplier->fields['disc_persen']=='')?0:$obatsupplier->fields['disc_persen'];
                    $subtotal_pr = $harga_beli * ($v[4] * $isi_kecil);

                    $kode_satuan_pr = ($v[1]!='')? $myrec['kode_satuan'] = $v[22]: $myrec['kode_satuan'] = $v[5];
                    if($ok){
                         $sql = "INSERT INTO spb_gudang_kecil_d 
                          (kode_spbgk_d, kode_po, kode_spbgk, kode_brg, kode_satuan,
                           banyak, harga_dasar, sub_total, status_item, 
                           kode_gk_ruangan, is_approve,discount_persen,kode_satuan_awal, keterangan_detail_pr, kode_supp)
                    VALUES('".$kode_spbgk_d."',".$kode_po.",'".$kode_spbgk."','".trim($v[13])."','".$kode_satuan_pr."',
                           ".($v[4] * $isi_kecil).",".$harga_beli.",".$subtotal_pr.",".$status.",
                           $kode_gk_pr,'f',".$diskon_supp.",'".$kode_satuan_pr."','Auto PR konsinyasi','".$obatsupplier->fields['kode_supp']."')";
                    $ok  = $base->dbquery($sql);    
                    }
                }
      }
    }

    # update jadi true
    if($ok) 
    {
           
      $ok = $base->dbQuery("UPDATE gl_trans SET is_posted='t' WHERE gltid=".$gltid);

      # setup723 , insert obat723 jika ada dan bukan dari edit resep
      if ( count($list_obat_23) > 0 AND ($this->get_var('md') != 'edit_resep') )
      {
        $ok = $this->_insert_obat23($base, $app, $regpid, $kode_trans, $kode_trans_daily, $gltid, $pid_pasien, $rawat_inap, $periode_id, $kode_gk, $list_obat_23);
      }
            
      # update juga resep pasien
      if($this->get_var('odid') != '')
      {
        if($ok) 
          $ok = $base->dbQuery("UPDATE ops_diagnosa SET ops_diagnosa='t',is_check_resep='t' WHERE odid=".$this->get_var('odid'));
      }
    }

		if($count_jumlah_obat == 0 && $this->get_var('md') != 'edit_resep'){ // hapus obat 7 jika detail obat 0
      if($ok)
        $ok = $base->dbQuery("DELETE FROM transaksi WHERE kode_trans=".$kode_trans);

      if($ok)
        $ok = $base->dbQuery("DELETE FROM gl_trans WHERE gltid=".$gltid);
    }

    if($ok)
    {
      if($kode_trans_daily!='null')
      {

        $type_data = $base->dbGetOne("SELECT type_data FROM transaksi_daily WHERE kode_trans = $kode_trans_daily");

        if($rawat_inap == 't' && $type_data == '1')
        {
          $cek_pemberian = $base->dbGetOne("SELECT kode_trans 
              FROM transaksi_daily_d 
              WHERE kode_trans=$kode_trans_daily AND status <> '2' 
              AND ( CASE WHEN is_tipe_udd <> 't' THEN banyak > telah_diberi ELSE (banyak*duration::integer) > telah_diberi END )");
        
          if($cek_pemberian=='') {
            $ok = $base->dbQuery("UPDATE transaksi_daily SET is_done='t' WHERE kode_trans=".$kode_trans_daily);
          }
        }
        else
        {
          $ok = $base->dbQuery("UPDATE transaksi_daily SET is_done='t' WHERE kode_trans=".$kode_trans_daily);
        }

        # Update Note dikasir
        $ok = $base->dbQuery("UPDATE note_patient SET is_closed='t' WHERE kode_trans=".$kode_trans_daily." AND src='Dokter'");
      }
    }

    if($base->db->debug == true)
    {
      $base->db->rollBackTrans();
      die('TESTER');
    }

    if($ok)
    {
      $base->db->commitTrans();

      $pid = ($this->get_var('asal_pasien')=='OTC') ? 0 : $this->get_var('pid');

      if($this->get_var('asal_pasien') == 'OTC' ||  $this->get_var('asal_pasien') == 'Rawat Jalan')
      {
        //B: mobile_jknv2_new
        // antfarm_jkn (ganti ke data_jkn)
        $data_jkn = $base->dbQuery("SELECT dsid, kode_booking_jkn FROM regpatient WHERE regpid = ".$regpid);
        if($data_jkn->fields['dsid'] != ''){
          LoadClass('modules.webservice_jknv2');
          $jkn = new webservice_jknv2($base);

          //B: antfarm_jkn (Khusus konsep antrian farmasi)
          $kode_update = -5; // Antrian Farmasi

          $cek_jkn_ant_farmasi = $base->dbGetOne("SELECT lwjid FROM log_waktu_jkn WHERE status = '".$kode_update."' AND regpid = ".$regpid." ");
          if($cek_jkn_ant_farmasi != '') $is_kirim_ant_farmasi = 'f'; // Info kang eko, jika pernah kirim antrian farmasi, maka jangan kirim lagi
          else $is_kirim_ant_farmasi = 't';

					## AMBIL FLAG ANTRIAN
					# A => PASIEN UMUM
					# B => PASIEN ASURANSI
					# C => PASIEN BPJS
					$ifirm_bpjsnya = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs'");
					$arr_ifirm_bpjs     = explode(",",$ifirm_bpjsnya);
					$ifirm_idnya   = $base->dbGetOne("SELECT ifirm_id FROM regpatient WHERE regpid = ".$regpid);

					// if($ifirm_idnya == $ifirm_bpjsnya)
					if (in_array($ifirm_idnya,$arr_ifirm_bpjs))
					{
						$flag_antrian = 'C';
					}
					// elseif($ifirm_idnya!='' and $ifirm_idnya!=$ifirm_bpjsnya)
					elseif($ifirm_idnya!='' and (!in_array($ifirm_idnya,$arr_ifirm_bpjs)))
					{
						$flag_antrian = 'B';
					}
					else
					{
						$flag_antrian = 'A';
					}

          // if ($this->get_var('md') != 'edit_resep' && $this->S['userdata']->is_admin == 't')
          if ($this->get_var('md') != 'edit_resep' && in_array($ifirm_idnya,$arr_ifirm_bpjs)) // (Khusus BPJS)
          {
            # END AMBIL FLAG ANTRIAN

            if($ok){
              //no tansaksi update disini 14-02-2013
              //karena kode gk bisa banyak maka
              $sgk = "SELECT DISTINCT t.kode_gk
              FROM transaksi_d td
              INNER JOIN bill_patient_row r ON td.kode_trans_d = r.bill_id
              INNER JOIN transaksi t ON td.kode_trans = t.kode_trans
              WHERE r.bphid=16 AND t.kode_trans = ".$kode_trans;
              $rgk = $base->dbquery($sgk);
              while(!$rgk->EOF)
              {
                $kode_gk = $rgk->fields['kode_gk'];
                //algoritma antrian
                //jika edit ambil noantrian lamanya
                //jika insert maka cek dulu apakah racikan atau bukan dan harus rawat jalan
                //jika racikan maka ambil data antrian terbesar hari ini yg 300 keatas trus plus 1
                //jika bukan racikan maka ambil data antrian terbesar hari ini yg 300 kebawah trus plus 1
                $qs = "SELECT kode_trans
                FROM transaksi
                WHERE kode_trans = ".$kode_trans."
                AND kode_gk=$kode_gk ";
                $rq = $base->dbquery($qs);
                $vcr  = "500";
                while(!$rq->EOF)
                {
                  $find_racikan = $base->dbGetOne("SELECT count(kode_trans_d) FROM transaksi_d WHERE kode_brg = 'OBT00000' AND kode_trans = ".$rq->fields['kode_trans']);
                  //var_dump($find_racikan);


                  if($find_racikan>0){
                    $no_antrian = $base->dbGetOne(" SELECT COALESCE(MAX(no_antrian),$vcr)
                    FROM transaksi
                    WHERE date(create_time) = DATE('now()')
                    /*AND kode_gk = $kode_gk */
                            AND flag_antrian = '".$flag_antrian."'
                    AND no_antrian>500 ");
                  }else{
                    $no_antrian = $base->dbGetOne(" SELECT COALESCE(MAX(no_antrian),0)
                    FROM transaksi
                    WHERE date(create_time) = DATE('now()')
                    AND flag_antrian = '".$flag_antrian."'
                    AND no_antrian<500 ");
                  }
                  $no_antrian = $no_antrian+1;
                  //update weh
                  $up_qtrans = "UPDATE transaksi SET
                  isshow_antrian = 't',
                  no_antrian = $no_antrian ,
                      flag_antrian = '".$flag_antrian."'
                  WHERE kode_trans = ".$rq->fields['kode_trans'];
                  $ok = $base->dbquery($up_qtrans);

                  if(($ok) && $is_kirim_ant_farmasi == 't'){
                    //B: Kirim Tambah Antrean Farmasi
                    $data_req_farm = array();
                    $cek_jkn = $base->dbQuery("SELECT * FROM perjanjian_for_backup WHERE regpid = ".$regpid." AND delete_note = 'registered' AND no_kartu_jkn IS NOT NULL");
                    $cek_is_mobile_jkn = $cek_jkn->fields['kode_booking_jkn'];

                    if($cek_is_mobile_jkn){ // Jika data dari mobile JKN
                      $real_kode_booking = $cek_is_mobile_jkn;
                    }
                    else // Jika walk-in (Bukan dari mobile JKN)
                      $real_kode_booking = $data_jkn->fields['kode_booking_jkn'];

                    $data_req_farm['kodebooking'] = $real_kode_booking;
                    $data_req_farm['jenisresep'] = ($find_racikan>0) ? 'racikan' : 'non racikan'; // jika dirubah, rubah juga yg di webservice_jknv2 (getStatusAntreanFarmasi)
                    $data_req_farm['nomorantrean'] = @intval($no_antrian);
                    $data_req_farm['keterangan'] = 'Antrean Farmasi'; // Hardcode
                    $ok_save_jkn = $jkn->sub_save_log_jkn_new($base, $real_kode_booking, $kode_update, $data_req_farm, $this->S['userdata']->pid, $regpid);
                    if($ok_save_jkn) {
                      if($jkn->sub_get_config_send_jkn($base,11)){ // Cek config pengiriman
                        //$jkn->sub_send_log_jkn($base, $real_kode_booking, $kode_update);
                      }
                    }
                    //E: Kirim Tambah Antrean Farmasi
                  }

                  $rq->moveNext();
                }
                $rgk->moveNext();
              }
            }
          }
          //E: antfarm_jkn

					//B: mobile_jknv2_new (perngiriman taskid 6 (newJKNtaskid))
					$kode_update = 6; // Sepakat acuan akhir waktu tunggu farmasi/mulai waktu layan farmasi membuat obat
					$data_req = array(); // DIkosongkan, pengambilan data di webservice_jknv2
					$petugas_id = $this->S['userdata']->pid;
					LoadClass('modules.webservice_jknv2');
					$jkn = new webservice_jknv2($base);
					$ok_save_jkn = $jkn->sub_save_log_jkn_new($base, '', $kode_update, $data_req, $petugas_id, $regpid); 
					if($ok_save_jkn){
						if($jkn->sub_get_config_send_jkn($base,$kode_update)){ // Cek config pengiriman
							// $jkn->sub_send_log_jkn($base, '', $kode_update, $regpid); // Kirim taskid // pending pengiriman, kirim nanti di taskid 7
						}
					}
					//E: mobile_jknv2_new (perngiriman taskid 6 (newJKNtaskid))
        }
        //E: mobile_jknv2_new
				if($count_jumlah_obat == 0 && $this->get_var('md') != 'edit_resep'){
        //jangan munculin print (karna obatn ya cuman 1 dan 23 semua dan ngga ada kode trans sama gltid 23)
        }
        else if($this->get_var('asal_pasien') == 'OTC' ||  $this->get_var('asal_pasien') == 'Rawat Jalan')
        {
        if($this->get_var('odid') != '')
        {
          echo '<script>window.open("?mod=resep_pasien_noheader&cmd=choosePrint&mode=elektronik&asl=rawat inap&tgl='.$tanggal.'&kode_gk='.$kode_gk.'&kode_trans='.$kode_trans.'&gltid='.$gltid.'&pid='.$pid.'&regpid='.$regpid.'&'.MYSID.'","mywindow2","status=1,toolbar=0,scrollbars=1,width=600,height=200");</script>'; 
//          echo '<script>window.open("cetak.php?mod=resep_pasien_noheader&cmd=print_penjualan_resep&kode_trans='.$kode_trans.'&'.MYSID.'","Print Penjualan Resep","status=1,toolbar=0,scrollbars=1,width=1800;height=1800");</script>';

        }
        else
        {     
          echo '<script>window.open("?mod=resep_pasien_noheader&cmd=choosePrint&mode=&asl=rawat inap&tgl='.$tanggal.'&kode_gk='.$kode_gk.'&kode_trans='.$kode_trans.'&gltid='.$gltid.'&pid='.$pid.'&regpid='.$regpid.'&'.MYSID.'","mywindow2","status=1,toolbar=0,scrollbars=1,width=600,height=200");</script>';
//          echo '<script>window.open("cetak.php?mod=resep_pasien_noheader&cmd=print_penjualan_resep&kode_trans='.$kode_trans.'&'.MYSID.'","Print Penjualan Resep","status=1,toolbar=0,scrollbars=1,width=1800;height=1800");</script>';
        }
				}
      }
      else # rawat inap
      {       
        if($mode == 'dailydose')
        {
          echo '<script>window.open("?mod=resep_pasien_noheader&cmd=choosePrint&mode=dailydose&asl=rawat inap&tgl='.$tanggal.'&kode_gk='.$kode_gk.'&kode_trans='.$kode_trans.'&gltid='.$gltid.'&pid='.$pid.'&regpid='.$regpid.'&'.MYSID.'","mywindow","status=1,toolbar=0,scrollbars=1,width=600,height=200");</script>';
//          echo '<script>window.open("cetak.php?mod=resep_pasien_noheader&cmd=print_penjualan_resep&kode_trans='.$kode_trans.'&'.MYSID.'","Print Penjualan Resep","status=1,toolbar=0,scrollbars=1,width=1800;height=1800");</script>';
        }
        else
        {
          echo '<script>window.open("?mod=resep_pasien_noheader&cmd=choosePrint&mode=&asl=rawat inap&tgl='.$tanggal.'&kode_gk='.$kode_gk.'&kode_trans='.$kode_trans.'&gltid='.$gltid.'&pid='.$pid.'&regpid='.$regpid.'&'.MYSID.'","mywindow","status=1,toolbar=0,scrollbars=1,width=600,height=200");</script>'; 
//          echo '<script>window.open("cetak.php?mod=resep_pasien_noheader&cmd=print_penjualan_resep&kode_trans='.$kode_trans.'&'.MYSID.'","Print Penjualan Resep","status=1,toolbar=0,scrollbars=1,width=1800;height=1800");</script>';        
        }
      }

      if($this->get_var('asal_pasien') == 'OTC')
      {
        $asl ='otc';
      }
      else if($this->get_var('asal_pasien') == 'Rawat Jalan')
      {
        $asl = 'op';
      }
      else
      {
        $asl = 'ip';
      }

      $tpl->assign('ONE','OK. Please wait ...<script>window.location.replace(\'?mod=resep_pasien&cmd=transaksi_apotek&info=clear&tipe_rawat='.$asl.'\')</script>');
      // $tpl->assign('ONE','OK. Please wait ...<script>window.location.replace(\'?mod=resep_pasien&cmd=transaksi_apotek&mode=edit_resep&md=edit_resep&tgl='.$tanggal.'&kode='.$kode_trans.'&kode_gk='.$kode_gk.'&asl='.$asl.'&gltid='.$gltid.'&pid='.$pid.'&regpid='.$regpid.'&'.MYSID.'\')</script>');
    }
    else 
    {
      $base->db->rollBackTrans();
      echo '<script>
              alert("Proses GAGAL ! '.$app->errmsg.'");
              history.back(-1); 
            </script>';
        $tpl->assign('ONE',$ret);
    }

    $base->kcfg['soft_error'] = false;
    $this->tpl = $tpl;
  }/*}}}*/
  
  function sub_choosePrint($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('transaksi_farmasi_print_list.html');
    $kode = $this->get_var('kode_trans');
    $kode_gk = $this->get_var('kode_gk');
    $gltid = $this->get_var('gltid');
    $pid = $this->get_var('pid');
    $regpid = $this->get_var('regpid');
    $tgl = $this->get_var('tgl');
    $asl = $this->get_var('asl');
    $mode = $this->get_var('mode');

    $kuisioner_hidden = "";
    if($pid == 0){
      $kuisioner_hidden .= "display:none;";
    }
    // E: CEK JIKA PASIEN OTC, DAN RANAP
  
    $tpl->assign(array(
      'vkode'     =>  $kode,    
      'vkode_gk'    =>  $kode_gk,
      'vgltid'  =>  $gltid,
      'vpid'    =>  $pid,
      'vregpid' =>  $regpid,
      'vtgl'    => $tgl,
      'vasl'    => $asl,
      'vmode'   => $mode,
      'Alamat Pasien' =>  $tgl,
      'SID'     =>  MYSID,
      'vkode_trans_daily' => ($kode!='')? $base->db->GetOne('SELECT kode_trans_daily FROM transaksi WHERE kode_trans='.$kode):'0',//add icep
      'VDISP_KUISIONER' => $kuisioner_hidden,
    ));
    $this->tpl = $tpl;
  }/*}}}*/
  
  function sub_printSerahterima($base)/*{{{*/
  {   
    $tpl = $base->_get_tpl('print_serah_terima.html');
    $tpl1 =& $tpl->defineDynamicBlock('row');   
    
    #$base->db->debug = true;
    
    loadclass('dateparse');
    $dp = new dateparse;
    
    $tgl = $this->get_var('tgl');
    $kode_trans = $this->get_var('kode');
    $gltid = $this->get_var('gltid');
    $mode = $this->get_var('mode');
    $kode_gk = $this->get_var('kode_gk');
    
    $s = "SELECT b.is_inpatient,b.pid,a.nama_pasien,a.noreg, b.no_reg
      ,a.tanggal
      ,b.doctor_id
      ,a.no_resep
      ,b.alamat_bebas
      ,d.name_short
      ,b.current_bed_nr as hbid
      ,b.reg_date
      ,EXTRACT(year from AGE(NOW(), c.date_birth)) as umur
        FROM transaksi a, regpatient b, person c, department d
        where b.pid=c.pid AND a.noreg=b.regpid AND d.did=b.current_dept_nr AND a.kode_trans=$kode_trans";
    $pasien = $base->dbQuery($s);
    
    #echo $s;
    if($pasien->fields['is_inpatient']=='t') {
      $sqd = "SELECT class_name || ' / ' || bed_prefix FROM vhotel_bed WHERE hbid=".$pasien->fields['hbid'];
      $room = $base->dbGetOne("SELECT room_location FROM vhotel_bed WHERE hbid=".$pasien->fields['hbid']);  
      #echo "SELECT hcid FROM vhotel_bed WHERE hbid=".$pasien->fields['hbid'];
      $vdept = $base->dbGetOne($sqd);
      $asal = $base->getLang('Rawat Inap');
    } else {
      $vdept = $rs->fields['name_short'];
      $asal = $base->getLang('Rawat Jalan');
      //$hcid = 0;//$rs->fields['did'];
      $hcid = ($rs->fields['did']!='')?$rs->fields['did']:0;
    }
    
    $sql = "SELECT 
        b.kode_trans_d,
        CASE WHEN a.kode_brg='OBT00000' THEN b.nama_barang ELSE c.nama_brg END AS nama_brg,
        CASE WHEN a.kode_brg='OBT00000' THEN SUM(b.banyak) ELSE SUM(abs(a.vol)) END as jml,
        a.kode_satuan,b.signa,a.subid,a.kode_brg,d.kode_trans_daily,f.duration,
        f.banyak,f.jumlah,d.nama_user,d.no_resep,d.tanggal, e.no_resep AS resep_daily,
        (select sum(x.banyak)
          from transaksi y, transaksi_d x
          where y.kode_trans = x.kode_trans
          and y.kode_trans_daily = d.kode_trans_daily
          and x.kode_brg = a.kode_brg
          AND y.tanggal < d.tanggal ORDER BY max(y.tanggal) DESC limit 1) AS prev       
        FROM gl_transdetail a
        LEFT JOIN transaksi_d b ON (a.gttid_type=b.kode_trans_d)
        LEFT JOIN transaksi d ON (d.kode_trans=b.kode_trans)
        LEFT JOIN transaksi_daily e ON (e.kode_trans=d.kode_trans_daily)
        LEFT JOIN transaksi_daily_d f ON (f.kode_trans=e.kode_trans AND a.kode_brg=f.kode_brg)        
        --LEFT JOIN signa d ON (trim(b.signa)=trim(d.sdesc))
        LEFT JOIN mst_barang c ON (a.kode_brg=c.kode_brg)       
        WHERE a.kode_gk=$kode_gk AND b.kode_trans=$kode_trans 
        AND a.gttid=10 AND a.kode_brg IS NOT NULL AND a.kode_gk IS NOT NULL AND a.vol IS NOT NULL 
        AND a.reff_date IS NOT NULL AND a.kode_satuan IS NOT NULL
        GROUP BY b.kode_trans_d,a.kode_brg,b.nama_barang,c.nama_brg,b.banyak,a.kode_satuan,
            b.signa,a.subid,a.kode_brg,d.kode_trans_daily,f.duration,
            f.banyak,f.jumlah,d.nama_user,d.no_resep,d.tanggal,e.no_resep
        ORDER BY a.subid DESC";
    $rs = $base->dbQuery($sql);
    $i = 1;
        $no_resep = $rs->fields['no_resep'];
        $no_resep_daily = $rs->fields['resep_daily'];
    while(!$rs->EOF)
    {     
      $jdtotal = $rs->fields['jml'];
              
      $freq = @floatval($rs->fields['jumlah']);
      $jmlhari = $rs->fields['duration'];
      $qty = @floatval($rs->fields['banyak']);
      $total = round($qty/**$jmlhari*/,0);    // field banyak itu sudah total, bukan perhari

      if($rs->fields['prev']!="")
      {
        $sisa_out = @floatval($total-$rs->fields['prev']);
        $sisa = ($sisa_out-$jdtotal);
      }
      else
      {
        $sisa_out = 0;
        $sisa = ($total-$jdtotal);
      }

      $sisa = ($sisa<0)?'-':$sisa;      
      $tpl->assignDynamic('row', array(
          'VNAMAPASIEN'  => $rs->fields['nama_pasien'],         
          'VASAL'      => $asal,          
          'VQTY'    => round($jdtotal,2),
          'VNAMA_OBAT'  => ($rs->fields['kode_trans_d']==$kode_trans_d)?"&nbsp;&nbsp;&nbsp;&nbsp;".$rs->fields['nama_brg']:$rs->fields['nama_brg'],
          'VDOSIS'  => ($rs->fields['dosis']=='')?"****":$rs->fields['dosis'],
          'VSIGNA'  => ($rs->fields['signa']=='')?"****":$rs->fields['signa'],
          'VSIGNAPLUS' => ($rs->fields['signa_tambahan']=='')?"****":$rs->fields['signa_tambahan'],
          'VWARNING'  => ($rs->fields['peringatan']=='')?"****":$rs->fields['peringatan'],
          'VSATUAN' => $rs->fields['kode_satuan'],
          'VKODE_OBAT' => $rs->fields['kode_brg'],
          'VJMLMINTA' => $total,
          'VSISA'   => $sisa_out,
          'VSISA2'    => $sisa,
          'VRESEP'  => $pasien->fields['no_resep'],
          'VNO'   => $i,
          'VNO_RESEP_DAILY' => $rs->fields['resep_daily'],
          'VUSER'   => $rs->fields['nama_user']
        ));                     
      $tpl->parseConcatDynamic('row');
      
      $kode_trans_d = $rs->fields['kode_trans_d'];
      
      $rs->moveNext();
      $i++;
      
    } 
        
        $tpl->Assign(array(
      'VNORM'     => $this->get_medical_record_id($pasien->fields['pid']),
      'VREG'  => $pasien->fields['no_reg'],
      'VNAMA_PASIEN' => $pasien->fields['nama_pasien'],
      'VALAMAT' => $pasien->fields['alamat_bebas'],
      'VTGL'   => $dp->dbtstamp2stringlong($pasien->fields['tanggal']),
      'VDOC'  => $this->_get_doctor_name($base, $pasien->fields['doctor_id']),
      'VNO_RESEP' => $no_resep,
                'VRESEP_DAILY'  => $no_resep_daily,
      'VUMUR'   => $pasien->fields['umur'],
      'VNOW'    => $dp->dbtstamp2string(date('Y-m-d')),
      'VCLASS'  => $vdept,
      'VROOM'   => $room,
      'VTGL_IN' => $dp->dbtstamp2stringlong($pasien->fields['reg_date']),
    ));
          
    $this->tpl = $tpl;
  }/*}}}*/
  
  function sub_printResepElektronik($base)/*{{{*/
  {   
    $tpl = $base->_get_tpl('print_resep_elektronik.html');
    $tpl1 =& $tpl->defineDynamicBlock('row');   
    
    //if($_SESSION['userdata']->pid=='1')$base->db->debug = true;
    //$base->db->debug = true;
    
    loadclass('dateparse');
    $dp = new dateparse;
    
    $tgl = $this->get_var('tgl');
    $kode_trans = $this->get_var('kode');
    $gltid = $this->get_var('gltid');
    $mode = $this->get_var('mode');
    $kode_gk = $this->get_var('kode_gk');
    
    $s = "SELECT a.asal_pasien,b.pid,a.nama_pasien,a.noreg, b.no_reg,a.tanggal,b.doctor_id,a.no_resep,b.alamat_bebas,EXTRACT(year from AGE(NOW(), c.date_birth)) as umur
        FROM transaksi a, regpatient b, person c
        where b.pid=c.pid AND a.noreg=b.regpid AND a.kode_trans=$kode_trans";
        //echo "<pre>".$s."</pre>";
    $pasien = $base->dbQuery($s);
    $addrm= ($pasien->fields['asal_pasien']=='OTC')? $pasien->fields['nama_pasien']: '['.$this->get_medical_record_id($pasien->fields['pid']).'] '.$pasien->fields['nama_pasien'];
    $asalnya=($pasien->fields['asal_pasien']=='OTC')?' [ FARMASI ]':'  ['.$pasien->fields['asal_pasien'].']';

    $tpl->Assign(array(
      'TITLE'   => $base->getLang('Resep Dokter'),
      'VNORM'         => $this->get_medical_record_id($pasien->fields['pid']),
      'VREG'    => $pasien->fields['no_reg'],
      'VNAMA_PASIEN'  => $addrm,//$pasien->fields['nama_pasien'],
      'VALAMAT' => $pasien->fields['alamat_bebas'],
      'VTGL'    => $dp->dbtstamp2string($pasien->fields['tanggal']),
      'VDOC'    => $this->_get_doctor_name($base, $pasien->fields['doctor_id']),
      'VRESEP'  => $pasien->fields['no_resep'].$asalnya,//'  ['.$pasien->fields['asal_pasien'].']',
      'VUMUR'   => ($pasien->fields['asal_pasien']=='OTC')?'-':$pasien->fields['umur'].' Thn',//$pasien->fields['umur'],
      'VNOW'    => $dp->dbtstamp2string(date('Y-m-d')),
            'VUSERIN'   => $base->dbGetOne('SELECT b.name_real FROM transaksi a, person b WHERE a.create_id=b.pid AND a.kode_trans='.$kode_trans),
    ));
                  $sql = "SELECT 
                                        b.kode_trans_d,
                                        CASE WHEN a.kode_brg='OBT00000' THEN b.nama_barang ELSE c.nama_brg END AS nama_brg,
                                        CASE WHEN a.kode_brg='OBT00000' THEN max(b.banyak) ELSE abs(sum(a.vol)) END as jml,b.banyak,
                                        a.kode_satuan,b.signa, d.sdesc AS signa_tambahan, a.subid
                                        FROM gl_transdetail a
                                        INNER JOIN mst_barang c ON (a.kode_brg=c.kode_brg)
          INNER JOIN transaksi_d b ON (a.gttid_type=b.kode_trans_d)
                                        LEFT JOIN signa d ON (trim(b.signa_tambahan)=trim(d.sdesc) AND d.type=1)
                                        WHERE a.gltid={$gltid} AND  a.kode_gk=$kode_gk
                                        AND a.gttid=10 AND a.kode_brg IS NOT NULL AND a.kode_gk IS NOT NULL AND a.vol IS NOT NULL 
                                        AND a.reff_date IS NOT NULL AND a.kode_satuan IS NOT NULL -- AND subid IS NULL -- <=buang ini kalau detail racikan akan di tampilkan
                                        GROUP BY b.kode_trans_d, a.kode_brg, b.nama_barang, c.nama_brg,
                                        a.kode_satuan, b.signa, a.subid, d.sdesc, b.banyak         
                                        ORDER BY b.kode_trans_d,a.subid DESC";
  
      #echo "<pre>".$sql."</pre>";
      $rs = $base->dbQuery($sql);
      
      while(!$rs->EOF)
      { 
        $scode = $base->dbGetOne("SELECT scode FROM signa WHERE sdesc='".$rs->fields['signa']."'");
        //icep
                $vdosis = ($rs->fields['dosis']=='')?"****":$rs->fields['dosis'];
                $vsigna = ($rs->fields['signa']=='')?"****":$rs->fields['signa'];
                $vsignaplus = ($rs->fields['signa_tambahan']=='')?"":$rs->fields['signa_tambahan'];
        $tpl->assignDynamic('row', array(
            'VNAMAPASIEN'  => $rs->fields['nama_pasien'],         
            'VASAL'      => $asal,          
            'VQTY'    => $this->romanNumerals(number_format($rs->fields['jml'])),
            'VNAMA_OBAT'  => ($rs->fields['kode_trans_d']==$kode_trans_d)?"&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;".$rs->fields['nama_brg']:$rs->fields['nama_brg'],
            'VDOSIS'  => ($rs->fields['kode_trans_d']==$kode_trans_d)?"&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;".$vdosis : $vdosis,
            'VSIGNA'  => ($rs->fields['kode_trans_d']==$kode_trans_d)?"&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;".$vsigna : $vsigna,
            'VSIGNAPLUS' => ($rs->fields['kode_trans_d']==$kode_trans_d)?"&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;".$vsignaplus : $vsignaplus,
            'VWARNING'  => ($rs->fields['peringatan']=='')?"****":$rs->fields['peringatan'],          
            'VRESEP'  => $rs->fields['no_resep'],
            'VSATUAN' => $rs->fields['kode_satuan'],
          ));                     
        $tpl->parseConcatDynamic('row');      
        $kode_trans_d = $rs->fields['kode_trans_d'];      
        $rs->moveNext();
      }
    $this->tpl = $tpl;
  }/*}}}*/
  
  
  function sub_printResepElektronikAuto($base)/*{{{*/
  {   
    $tpl = $base->_get_tpl('print_resep_elektronik_auto.html');
    $tpl1 =& $tpl->defineDynamicBlock('row');   
    
    #$base->db->debug = true;
    
    loadclass('dateparse');
    $dp = new dateparse;
    
    $tgl = $this->get_var('tgl');
    $kode_trans = $this->get_var('kode');
    $gltid = $this->get_var('gltid');
    $mode = $this->get_var('mode');
    $kode_gk = $this->get_var('kode_gk');
    
    $s = "SELECT b.pid,a.nama_pasien,asal_pasien,a.noreg, b.no_reg,a.tanggal,b.doctor_id,a.no_resep,b.alamat_bebas,CASE WHEN b.pid <> 0 THEN EXTRACT(year from AGE(NOW(), c.date_birth)) ELSE 0 END as umur, b.is_inpatient
        FROM transaksi a, regpatient b, person c
        where b.pid=c.pid AND a.noreg=b.regpid AND a.kode_trans=$kode_trans";
    $pasien = $base->dbQuery($s);
    $total = $base->dbGetOne("SELECT SUM(jumlah) FROM transaksi_d WHERE kode_trans=".$kode_trans);
    $harga = $this->format_money($base,$total);
    $norm=$this->get_medical_record_id($pasien->fields['pid']);
    $html = "<br>";
    $html .= "<br>";
    $html .= "No Resep. ".$pasien->fields['no_resep']."<br>";
    $html .= "Resep Dokter"."<br>";
    $html .= "-----------------------------------------"."<br>";
    //$html .= "Jakarta"."<br>";
    
    $tpl->Assign(array(
      'VNORM'     => $norm,
      'VREG'  => $pasien->fields['no_reg'],
      'VNAMA_PASIEN' => $pasien->fields['nama_pasien']." - ".($pasien->fields['is_inpatient'] == 't') ? 'IP' : 'OP',
      'VALAMAT' => $pasien->fields['alamat_bebas'],
      'VTGL'   => $dp->dbtstamp2string($pasien->fields['tanggal']),
      'VDOC'  => $this->_get_doctor_name($base, $pasien->fields['doctor_id']),
      'VRESEP'  => $pasien->fields['no_resep'],
      'VUMUR'   => $pasien->fields['umur'],
      'VNOW'    => $dp->dbtstamp2string(date('Y-m-d')),
    ));
                  $sql = "SELECT 
                                        b.kode_trans_d,
                                        CASE WHEN a.kode_brg='OBT00000' THEN b.nama_barang ELSE c.nama_brg END AS nama_brg,
                                        CASE WHEN a.kode_brg='OBT00000' THEN max(b.banyak) ELSE abs(sum(a.vol)) END as jml,
                                        a.kode_satuan,
                                        b.signa,
                                        a.subid
                                        FROM gl_transdetail a
                                        LEFT JOIN transaksi_d b ON (a.gttid_type=b.kode_trans_d)
                                        --LEFT JOIN signa d ON (trim(b.signa)=trim(d.sdesc))
                                        LEFT JOIN mst_barang c ON (a.kode_brg=c.kode_brg)                               
                                        WHERE a.kode_gk=$kode_gk AND b.kode_trans=$kode_trans 
                                        AND a.gttid=10 AND a.kode_brg IS NOT NULL AND a.kode_gk IS NOT NULL AND a.vol IS NOT NULL 
                                        AND a.reff_date IS NOT NULL AND a.kode_satuan IS NOT NULL 
                    --AND subid IS NULL 
                                        GROUP BY b.kode_trans_d, a.kode_brg, b.nama_barang, c.nama_brg,
                                        a.kode_satuan, b.signa, a.subid         
                                        ORDER BY b.kode_trans_d,a.subid DESC";
  
      #echo "<pre>".$sql."</pre>";
      $rs = $base->dbQuery($sql);
      
      while(!$rs->EOF)
      {               
        $scode = $base->dbGetOne("SELECT scode FROM signa WHERE sdesc='".$rs->fields['signa']."'");
        $html .=(is_null($rs->fields['subid']))?'/R  ':'';
                                $html .= "  ".($rs->fields['kode_trans_d']==$kode_trans_d)?"&nbsp;&nbsp;&nbsp;&nbsp;".$rs->fields['nama_brg']:$rs->fields['nama_brg'];
                                $html .= "  ".$rs->fields['kode_satuan'];
                                //$html .= " (".$this->romanNumerals(number_format($rs->fields['jml'])).")<br>";
                                $html .= " (".number_format($rs->fields['jml']).")<br>";
        $html .= "  ".($rs->fields['signa']=='')?"****<br>":$rs->fields['signa']."<br>"; 
        
        $tpl->assignDynamic('row', array(
            'VNAMAPASIEN'  => $rs->fields['nama_pasien'],         
            'VASAL'      => $asal,          
            'VQTY'    => $this->romanNumerals(number_format($rs->fields['jml'])),
            'VNAMA_OBAT'  => ($rs->fields['kode_trans_d']==$kode_trans_d)?"&nbsp;&nbsp;&nbsp;&nbsp;".$rs->fields['nama_brg']:$rs->fields['nama_brg'],
            'VDOSIS'  => ($rs->fields['dosis']=='')?"****":$rs->fields['dosis'],
            'VSIGNA'  => ($rs->fields['signa']=='')?"****":$rs->fields['signa'],
            'VSIGNAPLUS' => ($rs->fields['signa_tambahan']=='')?"****":$rs->fields['signa_tambahan'],
            'VWARNING'  => ($rs->fields['peringatan']=='')?"****":$rs->fields['peringatan'],          
            'VRESEP'  => $rs->fields['no_resep'],
            'VSATUAN' => $rs->fields['kode_satuan'],
            'VR'    => (is_null($rs->fields['subid']))?'/R':'',
          ));                     
        $tpl->parseConcatDynamic('row');      
        $kode_trans_d = $rs->fields['kode_trans_d'];      
        $rs->moveNext();
      }
    
    $this->tpl = $tpl;
    $type_pasien = ($pasien->fields['is_inpatient'] == 't') ? ' (IP)' : ' (OP)';
    
    $html .= "Harga Rp. ".$harga."<br>";
    $html .= "------------------------------------------"."<br>";
    $html .= "Nama Pasien : [".$norm."] ".$pasien->fields['nama_pasien']. $type_pasien ."<br>";
    $html .= "Umur Pasien : ".$pasien->fields['umur']."<br>";
    $html .= "Nama Dokter : ".$this->_get_doctor_name($base, $pasien->fields['doctor_id'])."<br>";

    $html .= "<br>";
    $html .= "<br>";
    $html .= "<br>";
    $html .= "<br>";
    $html .= "<br>";
    $html .= "<br>";
    $html .= "<br>";
    $html .= "<br>";
    $html .= "<br>";
    
    //echo ($html);
    
                
    if ($pasien->fields['asal_pasien']=='Rawat Inap')
    {  
            LoadClass('modules.person.patient.printpopup');
            $tpr = new PrintPopUp($base,'do_nothing');
      $tpr->post_string_resep_ri($base,urlencode($html),$pid=0);
    }
    else
    {
      LoadClass('modules.person.patient.printpopup');
      $tpr = new PrintPopUp($base,'do_nothing');
      $tpr->post_string_resep($base,$html,$pid=0);
    }
  }/*}}}*/
  
  function sub_jsonSatuanList($base)
  {
    $klm = $this->get_var('klm');
    $brs = $this->get_var('brs');
    $kode_brg = $this->get_var('kode');
  
    $sql = "SELECT trim(kode_satuan) as kode_satuan FROM barang_satuan WHERE kode_brg ILIKE '%{$kode_brg}%'";
    $rs = $base->dbQuery($sql);
    
    $res['results'] = array();
    while(!$rs->EOF) {
      $res['results'][] = array(
            'value' => $rs->fields['kode_satuan'],
            'info' => '',
            'id' => $rs->fields['kode_satuan']
        );
      $rs->moveNext();
    }
                
  //print_r($res);      
    header("Content-Type: application/json");
    echo json_encode($res);exit;
  }

  function sub_checkStock($base)
  {
    $kode_brg = $this->get_var('kode_brg');
    $kode_satuan = $this->get_var('kode_satuan');
    $kode_gk = $this->get_var('kode_gk');
    $tanggal = date('Y-m-d');
    
    $sql="select get_item_qty_new('".$kode_brg."',$kode_gk,'".$kode_satuan."','".$tanggal."',false) as qty";    
    $rs = $base->dbQuery($sql);
    
    $hasil = array();   
    if($rs->numRows()>0)
    {   
      $hasil = array(
        'ada' => 1,
        'qty' => $rs->fields['qty'],
        'message' => ''
      );
    }
    else
    {     
      $hasil = array(
        'ada' => 0,
        'qty' => 0,
        'message' => 'Maaf, terjadi kesalah ketika mencoba mengambil data dari database',
      );
    }
    header("Content-Type: application/json");
    echo json_encode($hasil);   
    die;
  }
  // yang ini fungsi di peruntukan checkstock memakai dhtmlxAjax
  function sub_checkStock2($base)
  {
    $kode_brg = $this->get_var('kode_brg');
    $kode_satuan = $this->get_var('kode_satuan');
    $kode_gk = $this->get_var('kode_gk');
    $tanggal = date('Y-m-d');
    $kode_trans = $this->get_var('kode_trans');   
    $mode = $this->get_var('mode');
    $act = $this->get_var('actInp');
    $racikan = $this->get_var('racikan');   
    #$base->db->debug =true;
        
        if($racikan!=''){
            
            $kode_satuan = $base->dbGetOne("SELECT kode_satuan FROM mst_barang WHERE kode_brg='$kode_brg'");
        }
        
    if($mode=='edit_resep')
    {
      $sisa=$base->dbGetOne("select get_item_qty_new('".$kode_brg."',$kode_gk,'".$kode_satuan."','".$tanggal."',false) as qty");
      
      $sql = "SELECT sum(abs(a.vol)) as banyak
        FROM gl_transdetail a
        LEFT JOIN transaksi_d b ON (a.gttid_type=b.kode_trans_d)
        LEFT JOIN mst_barang c ON (a.kode_brg=c.kode_brg)
        WHERE a.kode_gk=$kode_gk AND b.kode_trans=$kode_trans 
        AND a.gttid=10 AND a.kode_brg IS NOT NULL AND a.kode_gk IS NOT NULL AND a.vol IS NOT NULL 
        AND a.reff_date IS NOT NULL AND a.kode_satuan IS NOT NULL     
        AND a.kode_brg <> 'OBT00000' AND a.kode_brg='$kode_brg'"; 
      $rs = $base->dbQuery($sql);       
      
      $hasil = array();   
      if($rs->numRows()>0)
      {   
        $banyak = $rs->fields['banyak'];
        $hasil = ($banyak+$sisa);
      }
      else
      {     
        $hasil = $base->dbGetOne("select get_item_qty_new('".$kode_brg."',$kode_gk,'".$kode_satuan."','".$tanggal."',false) as qty");
      }
    }
    else
    {
      $sql="select get_item_qty_new('".$kode_brg."',$kode_gk,'".$kode_satuan."','".$tanggal."',false) as qty";
      $rs = $base->dbQuery($sql);   
      $hasil = array();   
      if($rs->numRows()>0)
      {   
        $hasil = $rs->fields['qty'];
      }
      else
      {
        $hasil = 0;
      }
    }
          
    die(strval($hasil));
    
  }

  function sub_checkOldStock($base)
  {
    $kode_brg = $this->get_var('kode_brg');
    $kode_satuan = $this->get_var('kode_satuan');
    $kode_gk = $this->get_var('kode_gk');
    $tanggal = date('Y-m-d');
    
    $sql="select get_item_qty_new('".$kode_brg."',$kode_gk,'".$kode_satuan."','".$tanggal."',false) as qty";
    $rs = $base->dbQuery($sql);   
    $hasil = array();   
    if($rs->numRows()>0)
    {   
      $hasil = $rs->fields['qty'];
    }
    else
    {
      $hasil = 0;
    }
    print($hasil);
    die;
  }
  
  function sub_autoSuggest($base)/*{{{*/
  {
    $kode = $this->get_var('kode');
  
    $sql = "SELECT DISTINCT trim(kode_satuan) as kode_satuan FROM barang_satuan WHERE kode_satuan ILIKE '%{$kode}%' LIMIT 10";
    $rs = $base->dbQuery($sql);
    
    $hasil = '<ul>';
    $i = 1;
    while(!$rs->EOF) {
      $hasil .= '<li tabindex="'.$i.'" onClick="fill(\''.addslashes($rs->fields['kode_satuan']).'\');">'.$rs->fields['kode_satuan'].'</li>';
      $rs->moveNext();
      $i++;
    }
    $hasil .= "</ul>";
    echo $hasil;
    die;
  }/*}}}*/

  function sub_jQueryPopup($base)/*{{{*/
  {
    //$kode = $this->get_var('kode');

    $sql = "SELECT DISTINCT trim(kode_satuan) as kode_satuan FROM barang_satuan";
    $rs = $base->dbQuery($sql);

    $xml = '<?xml version="1.0" encoding="UTF-8"?><head>
                <column width="50" type="ro" align="right" sort="str">
            <rows>          
            No.</column>
                <column width="150" type="ro" align="left" sort="str">Kode Satuan</column>
                <settings>
                    <colwidth>px</colwidth>
                </settings>
            </head>';
    $i = 1;
    while(!$rs->EOF) 
    {
      $xml .= '<row id="'.$i.'">
                <cell>'.$i.'</cell>
                <cell>'.htmlentities(trim($rs->fields['kode_satuan'])).'</cell>
              </row>';
      $rs->moveNext();
      $i++;
    }
    $xml .= '</rows>';
    header("Content-Type: text/xml");
    echo $xml;exit;

  }/*}}}*/
  
  function sub_chooseSatuan($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('transaksi_farmasi_satuan_list.html');
    $tpl->defineDynamicBlock('row');
    $dolist = $this->get_var('dolist');
    $kode = $this->get_var('kode');
    $kode_brg = $this->get_var('kode_brg');
    $ind = $this->get_var('ind');
    $rowid = $this->get_var('rowId');   
    $ada = $this->get_var('ada');
    $rid = $this->get_var('rid');   
    $racik = $this->get_var('racik');   
    $kode_gk = $this->get_var('kode_gk');
    $kode_trans = $this->get_var('kode_trans');
    $parentId = $this->get_var('parentid');
    $tanggal = date('Y-m-d');
    $mode = $this->get_var('mode');
    $sqladd = '';
    
    #$base->db->debug = true;
    //$sql="select get_item_qty('".$kode_brg."',$kode_gk,'".$kode_satuan."','".$tanggal."') as qty";
    if($dolist) 
    {
      $sqladd = ($racik!=1)?" AND kode_brg='{$kode_brg}'":'';
      
      if($mode=='edit_resep')
      {
        $sql = "SELECT d.kode_satuan,abs(a.vol/get_isikecil(a.kode_brg,d.kode_satuan)) as stokkecil
        FROM gl_transdetail a
        LEFT JOIN transaksi_d b ON (a.gttid_type=b.kode_trans_d)
        LEFT JOIN mst_barang c ON (a.kode_brg=c.kode_brg)
        LEFT JOIN barang_satuan d ON (a.kode_brg=d.kode_brg AND d.kode_brg='$kode_brg')
        WHERE a.kode_gk=$kode_gk AND b.kode_trans=$kode_trans 
        AND a.gttid=10 AND a.kode_brg IS NOT NULL AND a.kode_gk IS NOT NULL AND a.vol IS NOT NULL 
        AND a.reff_date IS NOT NULL AND a.kode_satuan IS NOT NULL     
        AND a.kode_brg <> 'OBT00000' AND a.kode_brg='$kode_brg'"; 
      }
      else
      {
        $sql = "SELECT DISTINCT get_item_qty_new('{$kode_brg}',$kode_gk,kode_satuan,'{$tanggal}',false) AS stokkecil,trim(kode_satuan) as kode_satuan FROM barang_satuan WHERE 1=1 $sqladd";
      }     
      
      #echo $sql;
      $p = new TeraNavbar($base,'row');   
      $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
      $l = "";
      $links = $p->getlinks("all", "on");
      for ($y = 0; $y < count($links); $y++)
        $l .= $links[$y] . "&nbsp;&nbsp;";
      $tpl->assign('PREVNEXT',$l);
      
      $row = $this->get_var('row',0);
      $no = ($row*$base->kcfg['maxnum']) + 1;
      if(!$rs->EOF) while(!$rs->EOF) {
        $ada = 'iya';
        $tpl->assignDynamic('row', array(
          'selected'    =>  $no==1?' selected="1"' : '',
          'vno'     =>  $no++,
          'vkodesatuan' =>  $rs->fields['kode_satuan'],
          'vstokkecil'  =>  $rs->fields['stokkecil'],
        ));
        
        $tpl->parseConcatDynamic('row');
        $rs->moveNext();
      } else 
        $tpl->assign(array(
          'row' =>  $base->getLang('Tidak ada data'),
          'PREVNEXT'  =>  '',
        ));
    } else {
      $tpl->assign(array(
        'row' =>  $base->getLang('Tidak ada data'),
        'PREVNEXT'  =>  '',
      ));
    }
  
    //$r = explode('-',$rid);
    //$new_rid = "$r[0]-$r[1]"; 
    //$rid = $new_rid.'-'.($r[2]+1);
  
    $tpl->assign(array(
      'title'   =>  $base->getLang('Cari Data Satuan'),
      'Cari Item'   =>  $base->getLang('Cari Item'),
      'RACIKAN'   =>  $base->getLang('RACIKAN'),
      'CARI'      =>  $base->getLang('CARI'),
      
      'Kode Satuan'     =>  $base->getLang('Kode Satuan'),
      'Stok Available'  =>  $base->getLang('Stok Available'),
      'no'    =>  $base->getLang('No'),
      'ind'   =>  $ind,
      'rowid'   => $rowid,
      'mod'     =>  $this->get_var('mod'),
      'cmd'     =>  $this->get_var('cmd'),
      'vkode' =>  '',
      'vkode_brg' =>  $kode_brg,
      'ada'     =>  $ada,
      'rid'     =>  $rid,
      'racik'     =>  $racik,
      'parentid'  => $parentId,
      'sid'     =>  MYSID
    ));
  
    $this->tpl = $tpl;
  }/*}}}*/
  
  function sub_chooseSigna($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('transaksi_farmasi_signa_list.html');
    $tpl->defineDynamicBlock('row');
    $dolist = $this->get_var('dolist');
    $ind = $this->get_var('ind');
    $rowid = $this->get_var('rowId');
    $kode = $this->get_var('kode');
    $kode_brg = $this->get_var('kode_brg');
    $ada = $this->get_var('ada');
    $rid = $this->get_var('rid');   
    $racik = $this->get_var('racik');   
    $parentId = $this->get_var('parentid');       
    $sqladd = '';
    if($dolist) 
    {
      if($kode!='') $sqladd=" AND scode ILIKE '%{$kode}%' OR sdesc ILIKE '%{$kode}%'";

      $sql = "SELECT sdesc,scode FROM signa WHERE type=1 $sqladd ORDER BY UPPER(scode)";
      
      //$sql = "SELECT signa,signa_tambahan,dosis,peringatan FROM mst_barang WHERE kode_brg='$kode_brg'";
      $p = new TeraNavbar($base,'row');   
      $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
      $l = "";
      $links = $p->getlinks("all", "on");
      for ($y = 0; $y < count($links); $y++)
        $l .= $links[$y] . "&nbsp;&nbsp;";
      $tpl->assign('PREVNEXT',$l);
      
      $row = $this->get_var('row',0);
      $no = ($row*$base->kcfg['maxnum']) + 1;
      if(!$rs->EOF) while(!$rs->EOF) {
        $ada = 'iya';
        $tpl->assignDynamic('row', array(
          'selected'    =>  $no==1?' selected="1"' : '',
          'vno'     =>  $no++,
          'vkodesigna'    =>  $rs->fields['scode'],
          'vnamasigna'    =>  $rs->fields['sdesc'],
        ));
        
        $tpl->parseConcatDynamic('row');
        $rs->moveNext();
      } else 
        $tpl->assign(array(
          'row' =>  $base->getLang('Tidak ada data'),
          'PREVNEXT'  =>  '',
        ));
    } else {
      $tpl->assign(array(
        'row' =>  $base->getLang('Tidak ada data'),
        'PREVNEXT'  =>  '',
      ));
    }
  
    //$r = explode('-',$rid);
    //$new_rid = "$r[0]-$r[1]"; 
    //$rid = $new_rid.'-'.($r[2]+1);
  
    $tpl->assign(array(
      'title'   =>  $base->getLang('Cari Data Signa'),
      'Cari Item'   =>  $base->getLang('Cari Item'),
      'RACIKAN'   =>  $base->getLang('RACIKAN'),
      'CARI'      =>  $base->getLang('CARI'),
      
      'Kode Signa'      =>  $base->getLang('Kode Signa'),
      'Nama Signa'      =>  $base->getLang('Nama Signa'),
      'no'    =>  $base->getLang('No'),
      'ind'   =>  $ind,
      'rowid'   => $rowid,
      'mod'     =>  $this->get_var('mod'),
      'cmd'     =>  $this->get_var('cmd'),
      'vkode' =>  $kode,
      'ada'     =>  $ada,
      'rid'     =>  $rid,
      'racik'     =>  $racik,
      'parentid'  => $parentId,
      'sid'     =>  MYSID
    ));
  
    $this->tpl = $tpl;
  }/*}}}*/

  function sub_chooseSignaplus($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('transaksi_farmasi_signa_list.html');
    $tpl->defineDynamicBlock('row');
    $dolist = $this->get_var('dolist');
    $ind = $this->get_var('ind');
    $rowid = $this->get_var('rowId');
    $kode = $this->get_var('kode');
    $ada = $this->get_var('ada');
    $rid = $this->get_var('rid');   
    $racik = $this->get_var('racik');   
    $parentId = $this->get_var('parentid');
    $sqladd = '';
    if($dolist) 
    {
      if($kode!='') $sqladd=" AND scode ILIKE '%{$kode}%' OR sdesc ILIKE '%{$kode}%'";
      $sql = "SELECT sdesc,scode FROM signa WHERE type=2 $sqladd ORDER BY UPPER(scode)";
      $p = new TeraNavbar($base,'row');   
      $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
      $l = "";
      $links = $p->getlinks("all", "on");
      for ($y = 0; $y < count($links); $y++)
        $l .= $links[$y] . "&nbsp;&nbsp;";
      $tpl->assign('PREVNEXT',$l);
      
      $row = $this->get_var('row',0);
      $no = ($row*$base->kcfg['maxnum']) + 1;
      if(!$rs->EOF) while(!$rs->EOF) {
        $ada = 'iya';
        $tpl->assignDynamic('row', array(
          'selected'    =>  $no==1?' selected="1"' : '',
          'vno'     =>  $no++,
          'vkodesigna'    =>  $rs->fields['scode'],
          'vnamasigna'    =>  $rs->fields['sdesc'],
        ));
        
        $tpl->parseConcatDynamic('row');
        $rs->moveNext();
      } else 
        $tpl->assign(array(
          'row' =>  $base->getLang('Tidak ada data'),
          'PREVNEXT'  =>  '',
        ));
    } else {
      $tpl->assign(array(
        'row' =>  $base->getLang('Tidak ada data'),
        'PREVNEXT'  =>  '',
      ));
    }
  
    //$r = explode('-',$rid);
    //$new_rid = "$r[0]-$r[1]"; 
    //$rid = $new_rid.'-'.($r[2]+1);
  
    $tpl->assign(array(
      'title'   =>  $base->getLang('Cari Data Signa+'),
      'Cari Item'   =>  $base->getLang('Cari Item'),
      'RACIKAN'   =>  $base->getLang('RACIKAN'),
      'CARI'      =>  $base->getLang('CARI'),
      
      'Kode Signa'      =>  $base->getLang('Kode Signa'),
      'Nama Signa'      =>  $base->getLang('Nama Signa'),
      'no'    =>  $base->getLang('No'),
      'ind'   =>  $ind,
      'rowid'   => $rowid,
      'mod'     =>  $this->get_var('mod'),
      'cmd'     =>  $this->get_var('cmd'),
      'vkode' =>  $kode,
      'ada'     =>  $ada,
      'rid'     =>  $rid,
      'racik'     =>  $racik,
      'parentid'  => $parentId,
      'sid'     =>  MYSID
    ));
  
    $this->tpl = $tpl;
  }/*}}}*/

  function sub_chooseDosis($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('transaksi_farmasi_signa_list.html');
    $tpl->defineDynamicBlock('row');
    $dolist = $this->get_var('dolist');
    $ind = $this->get_var('ind');
    $rowid = $this->get_var('rowId');
    $kode = $this->get_var('kode');
    $ada = $this->get_var('ada');
    $rid = $this->get_var('rid');   
    $racik = $this->get_var('racik');   
    $parentId = $this->get_var('parentid');
    $sqladd = '';
    if($dolist) 
    {
      if($kode!='') $sqladd=" AND scode ILIKE '%{$kode}%' OR sdesc ILIKE '%{$kode}%'";
      $sql = "SELECT sdesc,scode FROM signa WHERE type=0 $sqladd ORDER BY UPPER(scode)";
      $p = new TeraNavbar($base,'row');   
      $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
      $l = "";
      $links = $p->getlinks("all", "on");
      for ($y = 0; $y < count($links); $y++)
        $l .= $links[$y] . "&nbsp;&nbsp;";
      $tpl->assign('PREVNEXT',$l);
      
      $row = $this->get_var('row',0);
      $no = ($row*$base->kcfg['maxnum']) + 1;
      if(!$rs->EOF) while(!$rs->EOF) {
        $ada = 'iya';
        $tpl->assignDynamic('row', array(
          'selected'    =>  $no==1?' selected="1"' : '',
          'vno'     =>  $no++,
          'vkodesigna'    =>  $rs->fields['scode'],
          'vnamasigna'    =>  $rs->fields['sdesc'],
        ));
        
        $tpl->parseConcatDynamic('row');
        $rs->moveNext();
      } else 
        $tpl->assign(array(
          'row' =>  $base->getLang('Tidak ada data'),
          'PREVNEXT'  =>  '',
        ));
    } else {
      $tpl->assign(array(
        'row' =>  $base->getLang('Tidak ada data'),
        'PREVNEXT'  =>  '',
      ));
    }
  
    //$r = explode('-',$rid);
    //$new_rid = "$r[0]-$r[1]"; 
    //$rid = $new_rid.'-'.($r[2]+1);
  
    $tpl->assign(array(
      'title'   =>  $base->getLang('Cari Data Dosis'),
      'Cari Item'   =>  $base->getLang('Cari Item'),
      'RACIKAN'   =>  $base->getLang('RACIKAN'),
      'CARI'      =>  $base->getLang('CARI'),
      
      'Kode Signa'      =>  $base->getLang('Kode Signa'),
      'Nama Signa'      =>  $base->getLang('Nama Signa'),
      'no'    =>  $base->getLang('No'),
      'ind'   =>  $ind,
      'rowid'   => $rowid,
      'mod'     =>  $this->get_var('mod'),
      'cmd'     =>  $this->get_var('cmd'),
      'vkode' =>  $kode,
      'ada'     =>  $ada,
      'rid'     =>  $rid,
      'racik'     =>  $racik,
      'parentid'  => $parentId,
      'sid'     =>  MYSID
    ));
  
    $this->tpl = $tpl;
  }/*}}}*/

  function sub_chooseWarning($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('transaksi_farmasi_signa_list.html');
    $tpl->defineDynamicBlock('row');
    $dolist = $this->get_var('dolist');
    $ind = $this->get_var('ind');
    $rowid = $this->get_var('rowId');
    $kode = $this->get_var('kode');
    $ada = $this->get_var('ada');
    $rid = $this->get_var('rid');   
    $racik = $this->get_var('racik');   
    $parentId = $this->get_var('parentid');
    $sqladd = '';
    if($dolist) 
    {
      if($kode!='') $sqladd=" AND scode ILIKE '%{$kode}%' OR sdesc ILIKE '%{$kode}%'";
      $sql = "SELECT sdesc,scode FROM signa WHERE type=4 $sqladd ORDER BY UPPER(scode)";
      $p = new TeraNavbar($base,'row');   
      $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
      $l = "";
      $links = $p->getlinks("all", "on");
      for ($y = 0; $y < count($links); $y++)
        $l .= $links[$y] . "&nbsp;&nbsp;";
      $tpl->assign('PREVNEXT',$l);
      
      $row = $this->get_var('row',0);
      $no = ($row*$base->kcfg['maxnum']) + 1;
      if(!$rs->EOF) while(!$rs->EOF) {
        $ada = 'iya';
        $tpl->assignDynamic('row', array(
          'selected'    =>  $no==1?' selected="1"' : '',
          'vno'     =>  $no++,
          'vkodesigna'    =>  $rs->fields['scode'],
          'vnamasigna'    =>  $rs->fields['sdesc'],
        ));
        
        $tpl->parseConcatDynamic('row');
        $rs->moveNext();
      } else 
        $tpl->assign(array(
          'row' =>  $base->getLang('Tidak ada data'),
          'PREVNEXT'  =>  '',
        ));
    } else {
      $tpl->assign(array(
        'row' =>  $base->getLang('Tidak ada data'),
        'PREVNEXT'  =>  '',
      ));
    }
  
    //$r = explode('-',$rid);
    //$new_rid = "$r[0]-$r[1]"; 
    //$rid = $new_rid.'-'.($r[2]+1);
  
    $tpl->assign(array(
      'title'   =>  $base->getLang('Cari Data Warning'),
      'Cari Item'   =>  $base->getLang('Cari Item'),
      'RACIKAN'   =>  $base->getLang('RACIKAN'),
      'CARI'      =>  $base->getLang('CARI'),
      
      'Kode Signa'      =>  $base->getLang('Kode Signa'),
      'Nama Signa'      =>  $base->getLang('Nama Signa'),
      'no'    =>  $base->getLang('No'),
      'ind'   =>  $ind,
      'rowid'   => $rowid,
      'mod'     =>  $this->get_var('mod'),
      'cmd'     =>  $this->get_var('cmd'),
      'vkode' =>  $kode,
      'ada'     =>  $ada,
      'rid'     =>  $rid,
      'racik'     =>  $racik,
      'parentid'  => $parentId,
      'sid'     =>  MYSID
    ));
  
    $this->tpl = $tpl;
  }/*}}}*/

  function sub_loadCombo($base)/*{{{*/
  {
    $row = $this->get_var('row');
    $selected = $this->get_var('data');
    $type = 1;
    $sqladd = '';
    if($row=='signa') 
    {
      $type = 1;
    }
    elseif($row=='signaplus')
    {
      $type = 2;
    }
    elseif($row=='dosis')
    {
      $type = 0;
    }
    elseif($row=='warning')
    {
      $type = 4;
    }
    
    if($selected!='')
    {
      $sqladd = " AND sdesc='$selected'";
    }
        
    $sql = "SELECT sdesc,scode FROM signa WHERE type=$type $sqladd ORDER BY UPPER(scode)";
    $rs = $base->dbquery($sql);
    $result = "<?xml version=\"1.0\" encoding=\"utf-8\"?>\r\n";
    $result .= "<complete>";
    while(!$rs->EOF) 
    {
      $result .= '<option value="'.$rs->fields['scode'].'">'.$rs->fields['sdesc']."</option>\r\n";
      $rs->moveNext();
    }
    $result .= "</complete>";
    header("Content-type:text/xml");
    print($result);
    die;
  }/*}}}*/
  
  
  function sub_getItem($base)/*{{{*/
  {
    $mbid = $this->get_var('mbid');
    $kode_gk = $this->get_var('kode_gk');
    $asal = $this->get_var('asal');
    $firm_id = $this->get_var('penjamin');
    $today = date('Y-m-d');
    
    if(($asal=='rawat inap' || $asal=='rawat jalan') AND $firm_id!=0)
    {       
      $fgid = $base->dbGetOne("SELECT fgid FROM insurance_firm WHERE ifirm_id=$firm_id");
      $addsql = ",(SELECT selling FROM mst_harga_perusahaan dd WHERE (dd.kode_brg=a.kode_brg AND dd.fgid=$fgid AND dd.hcid=$hcid) LIMIT 1) AS harga_khusus";
    }
    
    $sql = "SELECT a.*,(SELECT selling FROM mst_harga_perusahaan dd WHERE (rtrim(dd.kode_brg)=trim(a.kode_brg) AND dd.fgid=1 AND dd.hcid=0) LIMIT 1) AS harga_std
        ,ltrim(get_satuan_custom(a.kode_brg)) AS allsatuan        
        FROM
        (
           SELECT a.kode_brg, c.nama_brg, c.kode_satuan,SUM(a.vol*b.isikecil) AS volume_sisa 
          FROM gl_transdetail a
          JOIN barang_satuan b ON (a.kode_brg=b.kode_brg AND a.kode_satuan=b.kode_satuan)
          JOIN mst_barang c ON (c.kode_brg=a.kode_brg)-- AND c.kode_satuan=a.kode_satuan)
          JOIN mst_golongan d ON (c.kode_golbrg=d.kode_golongan)
          JOIN mst_kel_brg e ON (c.kel_brg=e.kel_brg AND e.coa_inv=a.coaid)
          WHERE a.kode_brg IS NOT NULL AND a.kode_gk IS NOT NULL AND a.vol IS NOT NULL
          AND a.reff_date IS NOT NULL AND a.kode_satuan IS NOT NULL AND c.kode_brg=a.kode_brg
          AND a.kode_brg=b.kode_brg AND a.kode_satuan=b.kode_satuan AND c.mbid=$mbid                 
                AND a.kode_gk=$kode_gk AND DATE(a.reff_date) > '$today'
                AND DATE(a.trans_date) <= '$today' AND d.is_log IS NOT TRUE
            GROUP BY a.kode_brg, c.nama_brg, c.kode_satuan --,d.selling, e.selling
            HAVING SUM(a.vol*b.isikecil) <> 0
            ORDER BY a.kode_brg,c.nama_brg
        ) a";
    $rs = $base->dbQuery($sql);
    
    if($rs->numRows()>0)
    {
      $res=$base->dbQuery("select signa,signa_tambahan,dosis,peringatan from mst_barang where kode_brg='".$rs->fields['kode_brg']."'");
      
      $satuan = explode(' ',$rs->fields['allsatuan']);
        
      $sat = array();
      for($i=0;$i<count($satuan);$i++)
      {
         $data = explode(':', $satuan[$i]);
         $sat[$data[0]][] = $data[1];
      }
        
      $kode_satuan = json_encode($sat);
      
      $data = array();
      $data['result'] = 1;
      $data['kode_brg'] = $rs->fields['kode_brg'];
      $data['nama_brg'] = $rs->fields['nama_brg'];
      $data['kode_satuan'] = $rs->fields['kode_satuan'];
      $data['volume_sisa'] = $rs->fields['volume_sisa'];
      $data['harga_std'] = $rs->fields['harga_std'];
      $data['harga_prsh'] = $rs->fields['harga_khusus'];
      $data['allsatuan'] = $kode_satuan;
      $data['signa'] = $res->fields['signa'];
      $data['signa_tambahan'] = $res->fields['signa_tambahan'];
      $data['dosis'] = $res->fields['dosis'];
      $data['peringatan'] = $res->fields['peringatan'];
    }
    else
    {
      $data = array();
      $data['result'] = 0;
      $data['message'] = 'Tidak ada Data';
    }
    
    header("Content-Type: application/json");
    echo json_encode($data);
    die;    
  }/*}}}*/
  
  function sub_getCaption($base)/*{{{*/
  {
    $kode = $this->get_var('kode_brg');
    $firm_id = $this->get_var('firm_id',0);
    $hcid = $this->get_var('hcid',0);
    $harga = '';    
    $from = '';
    $asal = $this->get_var('asal');
    $regpid = $this->get_var('regpid');
      
    if($asal=='otc')
      $periode_date = 'now()';
    else
      $periode_date = $this->_get_tanggal_periode_tarif($base,$regpid,'now()');
    
    // BG-247618-perbaikan_acuan_tarif_obat/alkes_untuk_kelas_ditempati_dan_titipan[AI] START
    // rawat inap: tarif mengikuti kelas efektif (kelas titipan / bayi ikut kelas ibu), sama dengan harga di daftar obat (sub_chooseMedicine)
    if (strtolower(trim($asal)) == 'rawat inap' && $regpid != '')
      $hcid = $this->get_patient_default_hcid($base, $regpid);
    // BG-247618-perbaikan_acuan_tarif_obat/alkes_untuk_kelas_ditempati_dan_titipan[AI] END

        //if($hcid!=0)
        //{
            if($firm_id!=0)
                $fgid = $base->dbGetOne("SELECT fgid FROM insurance_firm WHERE ifirm_id=$firm_id");
            else
                $fgid = -1;
        $result = $base->dbQuery("SELECT selling FROM mst_harga_perusahaan 
                                  WHERE kode_brg='$kode' AND fgid=$fgid AND hcid=$hcid 
                                    AND periode_start <= '$periode_date' AND selling > 0 AND is_active = 't'
                                  ORDER BY periode_start DESC
                                  LIMIT 1");
        
        if($result->numRows()>0)
        {
          $harga = $result->fields['selling'];
          $from = 'harga_perusahaan';
        }
        else
        {
                 
                if($firm_id!=0)
                {//Jika pasien perusahaan & harga perusahaan belum disetting maka cari harga standar tp digroup yg sama
                    $result2 = $base->dbQuery("SELECT selling FROM mst_harga_perusahaan 
                                              WHERE kode_brg='$kode' AND fgid=$fgid AND hcid=0
                                                AND periode_start <= '$periode_date' AND selling > 0 AND is_active = 't'
                                              ORDER BY periode_start DESC
                                              LIMIT 1");
              if($result2->numRows()>0)
              {
                $harga = $result2->fields['selling'];
                $from  = 'harga_standar';
              }
              else
              {//JIka tidak ada maka cari harga standar di group standar
                $harga = $base->dbGetOne("SELECT selling FROM mst_harga_perusahaan dd 
                                          WHERE dd.kode_brg='".$kode."' AND dd.fgid=1 AND dd.hcid=0
                                            AND periode_start <= '$periode_date' AND selling > 0 AND is_active = 't'
                                          ORDER BY periode_start DESC
                                          LIMIT 1");
                $from = 'harga_standar';
              }
                }
                else //Jika Pasien Umum 
                {
                    if($hcid==0)
                    {//Jika pasien RAJAL umum maka cari harga standar di group standar
                        $harga = $base->dbGetOne("SELECT selling FROM mst_harga_perusahaan dd 
                                                  WHERE dd.kode_brg='".$kode."' AND dd.fgid=1 AND dd.hcid=0
                                                    AND periode_start <= '$periode_date' AND selling > 0 AND is_active = 't'
                                                  ORDER BY periode_start DESC
                                                  LIMIT 1");
                        $from = '';
                    }
                    else
                    {//Jika pasien RANAP umum maka cari harga digroup umum sesuai dengan kelasnya
                        $result2 = $base->dbQuery("SELECT selling FROM mst_harga_perusahaan 
                                                    WHERE kode_brg='$kode' AND fgid=1 AND hcid=$hcid
                                                      AND periode_start <= '$periode_date' AND selling > 0 AND is_active = 't'
                                                    ORDER BY periode_start DESC
                                                    LIMIT 1");
                        if($result2->numRows()>0)
                  {
                    $harga = $result2->fields['selling'];
                    $from  = '';
                  }
                  else
                  {//JIka tidak ada maka cari harga standar di group standar
                    $harga = $base->dbGetOne("SELECT selling FROM mst_harga_perusahaan dd 
                                              WHERE dd.kode_brg='".$kode."' AND dd.fgid=1 AND dd.hcid=0 
                                                AND periode_start <= '$periode_date' AND selling > 0 AND is_active = 't'
                                              ORDER BY periode_start DESC
                                              LIMIT 1");
                    $from = 'harga_standar';
                  }   
                    }
                }
        }
        //}
        

  
    $res=$base->dbQuery("select signa,signa_tambahan,dosis,peringatan from mst_barang where kode_brg='$kode'");

    # myTask : alergi obat pasien
    $pid = $regpid ? $base->dbGetOne("SELECT pid FROM regpatient WHERE regpid = $regpid") : 0;
    $alergi = '';
    if ( $pid )
    {
      $arr_alergi_raw = $base->dbGetOne("SELECT array_to_string(array_agg(COALESCE(LOWER(data),'')),',') FROM patient_alergi WHERE pid = $pid");
      $zat_aktif_obat = $base->dbGetOne("SELECT LOWER(komposisi) FROM mst_barang WHERE kode_brg = '$kode'");
      $arr_zat_aktif = explode(';', $zat_aktif_obat);
      if ( $arr_alergi_raw && count($arr_zat_aktif) > 0 )
      {
        $arr_alergi = explode(',', $arr_alergi_raw);
        $ada_alergi = array_intersect($arr_zat_aktif, $arr_alergi);
        if ( count($ada_alergi) > 0 ) $alergi = trim(implode(', ', $ada_alergi));
      }
    }
    
    if($res->numRows()>0)
    {
      $result = array(
        'signa'=>$res->fields['signa'],
        'signa_tambahan'=>$res->fields['signa_tambahan'],
        'dosis'=> '',//$res->fields['dosis'],
        'peringatan'=>$res->fields['peringatan'],
        'harga' => $this->format_money($base,$harga),
        'from' => $from,
        'alergi' => $alergi, # myTask : alergi obat pasien
        );
    }
    else
    {
        $result = array(
        'signa'=>'***',
        'signa_tambahan'=>'***',
        'dosis'=>'',
        'peringatan'=>'***',
        'harga' => $this->format_money($base,$harga),
        'from' => $from,
        'alergi' => $alergi, # myTask : alergi obat pasien
        );
      
    }     
    //header("Content-Type: application/json");
    die(json_encode($result));
    
  }/*}}}*/

  function sub_getPrice($base)/*{{{*/
  {
    $kode = $this->get_var('kode_brg');
    $firm_id = $this->get_var('firm_id');
    $hcid = $this->get_var('hcid');
    $harga = '';    
    
        
    if($firm_id!='' && $firm_id!=0)
    {
      $fgid = $base->dbGetOne("SELECT fgid FROM insurance_firm WHERE ifirm_id=$firm_id");
      $result = $base->dbQuery("SELECT selling FROM mst_harga_perusahaan WHERE trim(kode_brg)=trim('$kode') AND fgid=$fgid AND hcid=$hcid");            
      if($result->numRows()>0)
      {
        $harga .= $result->fields['selling'];
      }
      else
      {
        // standar
        //$harga .= $base->dbGetOne("SELECT selling FROM mst_harga_perusahaan dd WHERE (rtrim(dd.kode_brg)=rtrim('".$kode."') AND dd.fgid=$fgid AND dd.hcid=0) LIMIT 1");
        $result2 = $base->dbQuery("SELECT selling FROM mst_harga_perusahaan WHERE trim(kode_brg)=trim('$kode') AND fgid=$fgid AND hcid=0");
        if($result2->numRows()>0)
        {
          $harga .= $result2->fields['selling'];
        }
        else
        {
          $harga .= $base->dbGetOne("SELECT selling FROM mst_harga_perusahaan dd WHERE (rtrim(dd.kode_brg)=rtrim('".$kode."') AND dd.fgid=1 AND dd.hcid=0) LIMIT 1");
        }
      }
    }
    else
    {     
      $result = $base->dbQuery("SELECT selling FROM mst_harga_perusahaan dd WHERE (rtrim(dd.kode_brg)=rtrim('".$kode."') AND dd.fgid=1 AND dd.hcid=0) LIMIT 1");
      if($result->numRows()>0)
      {
        $harga .= $result->fields['selling'];
      }
    }
    echo $harga;
    die;
  } /* }}} */
  
  function sub_cancelResep($base)/*{{{*/
  {
    //$base->db->debug = true;
    $kode = $this->get_var('kode');
    $gltid = $this->get_var('gltid');
    $mode = $this->get_var('mode');
    $no_reg = $this->get_var('no_reg');
    $tipe_rawat = $this->get_var('tipe_rawat');
    $kode_gk = $this->get_var('kode_gk');
    $pid = $_SESSION['userdata']->pid;
    $base->db->begintrans();
    $base->dbquery($this->_new_lock_sql_gk($base,$kode_gk));
    $ok =true;
       
     //if($_SESSION['userdata']->is_admin=='t') $base->db->debug = true;
    if($mode!='' && $mode=='edit_resep')
    {     
      // check apakah user punya akses ke gudang
      if($tipe_rawat=="ip")
      {
        $gudang = $base->dbGetOne("SELECT setup_value FROM global_setup WHERE setup_name='gudang_ip'");
      }
      else
      {
        $gudang = $base->dbGetOne("SELECT setup_value FROM global_setup WHERE setup_name='gudang_op'");
      }
      
      if($_SESSION['userdata']->is_admin=='t')
      {
        $gudang = rtrim($gudang, ';');
      }     
      else
      {
        $warehouse = $base->dbGetOne("SELECT gudang FROM web_users WHERE pid=$pid");
        $wh = unserialize($warehouse);
      }

      
      $data = "";
      $arr = explode(";",$gudang);
      
      for($i=0;$i<count($arr);$i++)
      {   
        if($_SESSION['userdata']->is_admin!='t' && is_array($wh))
        {     
          for($j=0;$j<count($wh);$j++)
          {
            if($wh[$j]==$arr[$i])
            { 
              $data .= $arr[$i];          
              $qadd .= $arr[$i].',';
            }
          }
        }
        elseif($_SESSION['userdata']->is_admin=='t')
        {     
          $qadd .= $arr[$i].',';
          $data .= $arr[$i];
        }
      }
      
      if($data=="")
      {
        $msg = $base->getLang('Anda tidak mempunyai akses ke gudang');
        //$msg = "tipe_rawat=".$tipe_rawat." pid=".$pid." gudang=".$gudang;
        $url = '';
        echo "1;$msg;$url;";
        die;
      }
      
      // check dulu apa sudah di confirmed bill ?
      //$r = $base->dbGetOne("SELECT kode_trans_d FROM transaksi_d WHERE kode_trans=$kode");
       $r = $base->dbQuery("SELECT noreg,kode_trans_d,coalesce(b.kode_trans_daily,-999) as kode_daily FROM transaksi_d a, transaksi b WHERE a.kode_trans=b.kode_trans AND a.kode_trans=$kode LIMIT 1 OFFSET 0");
      //$bill_id = ($r!='')?$r:0;
      
      //$is_confirmed = $base->dbGetOne("SELECT bpid FROM bill_patient_row WHERE bphid=16 AND bill_id=$bill_id");   
      $kode_daily = $r->fields['kode_daily'];
      $bill_id = $r->fields['kode_trans_d'];
                        $regpid  =  $r->fields['noreg'];
                        // untuk bill obat pake bphid=16
                        $is_confirmed = $base->dbGetOne("SELECT bpid FROM bill_patient_row WHERE bphid=16 AND COALESCE(bpid,0) <> 0 AND bill_id=$bill_id AND lower(title)<>'retur'");
      if($is_confirmed!='')
      {
        $msg = $base->getLang('You Cannot Delete Confirmed Bill');
        $url = '';
        echo "1;$msg;$url;";
        die;
      }
      
      //Cek apakah sudah ada retur
                $rs_item = $base->dbQuery("SELECT kode_brg, banyak FROM transaksi_d WHERE kode_trans=".$kode);
                $no_resep = $base->dbGetOne("SELECT no_resep FROM transaksi WHERE kode_trans=$kode");
                    
                $ada_retur = false;
                while(!$rs_item->EOF)
                {
                    $cek_retur = $base->dbGetOne("SELECT kode_brg FROM gl_transdetail WHERE gttid=55 AND kode_brg='".$rs_item->fields['kode_brg']."' AND other_reff_code='".$no_resep."'");
                        
                        if($kode_daily!='-999')
                        {
                            if($ok)
                            $ok = $base->dbQuery("UPDATE transaksi_daily_d SET telah_diberi= telah_diberi - ".$rs_item->fields['banyak']." WHERE kode_brg='".$rs_item->fields['kode_brg']."' AND kode_trans=$kode_daily");
                        }
                        
                      if($cek_retur!='')
                      {
                        $ada_retur = true;
                        break;
                      }
                      $rs_item->movenext();
                }
            
                if($ada_retur)
                {
                      $msg = $base->getLang('Telah ada retur untuk resep ini. Proses hapus resep dibatalkan');
                $url = '';
                echo "1;$msg;$url;";
                die;
                }
      
    $timestamp = $base->dbGetOne("select current_timestamp;");      

      //hapus sudah berikut backup ke transaksi_backup
      $regpid = $base->dbGetOne("SELECT regpid FROM regpatient WHERE no_reg='$no_reg'");
      require_once($base->kcfg['basedir'] . 'templates/v5/modules/inventory/inventory_transaction/inventory_transaction.php');
      $app = new inventory_transaction($base);
      $ok = $app->delete_resep($base, $regpid, $kode, $_SESSION['userdata']->pid, 'boolean');

      if($ok && $kode_daily !='-999') $ok=$base->dbQuery("UPDATE transaksi_daily set is_done=false WHERE kode_trans=$kode_daily");  
    
      //if($_SESSION['userdata']->is_admin=='t')  $debug=true; else $debug=false;
            
      if($tipe_rawat=='otc')
      {
        $regpid = $base->dbGetOne("SELECT regpid FROM regpatient WHERE no_reg='$no_reg'");
        if($ok) $ok = $base->dbQuery("DELETE FROM regpatient WHERE regpid=".$regpid);
      }
            
      if( !$ok || $base->db->debug == true)
       {
        $base->db->rollBackTrans();
        $msg = 'Tidak Bisa Dihapus !!!';
        $url = '';
        echo "1;$msg;$url;";
        die;
      }
      else
      {       
        $base->db->commitTrans();
        $url = '?mod=resep_pasien&cmd=transaksi_apotek&info=clear&'.MYSID;
        $msg = '';
        echo "0;$msg;$url;";
        die;        
      }
      return true;
      die;
    }       
    return false;
    die;
  }/*}}}*/

  function sub_getTuslah($base)/*{{{*/
  {
    /*
    $tipe = $this->get_var('tipes');
    $v1=$base->dbGetOne("select tuslah from mst_tuslah_obat where id_tuslah=$tipe");
    echo $v1;
    die;
    */

    $nama = $this->get_var('nama','');
    $mtrid = $this->get_var('mtrid',0);
    $tipe = $this->get_var('tipe',1);
    $jenis_perawatan = $this->get_var('jenis_perawatan',1);
    $kode_brg = $this->get_var('kode_brg');
    $jumlah = $this->get_var('jumlah',1);
    $satuan = $this->get_var('satuan');
    
    $jumlah = intval($jumlah);
    
    if($tipe==1)  // untuk barang biasa / bukan racikan, cek satuan 
    {
      $jumlah = $jumlah * $base->dbgetone("SELECT isikecil FROM barang_satuan 
                         WHERE kode_brg = '".$kode_brg."' AND kode_satuan = '".$satuan."' AND is_aktif IS NOT FALSE");
    }
    else // untuk racikan,  cek tipe racikan
    {
      $tipe_racikan = $base->dbgetone("SELECT tipe_racikan
                                        FROM mst_tipe_racikan 
                                        WHERE lower('".$nama."') LIKE lower(tipe_racikan)||'%'");
    }
        
    $sql = "SELECT get_tuslah(".$tipe.",'".$tipe_racikan."',".$jenis_perawatan.",".$jumlah.")";   
    $tuslah = $base->dbgetone($sql);

    echo $tuslah;
    die;
  }/*}}}*/

  function sub_calcSatuan($base)/*{{{*/
  {
    $kode_brg = $this->get_var('KdBarang');
    $kode_satuan = $this->get_var('NmSatuan');
    $v1=$base->dbGetOne("select isikecil from barang_satuan where kode_brg='$kode_brg' AND kode_satuan='$kode_satuan'");
    print($v1);
    die;
  }/*}}}*/

  function sub_getHargaPerusahaan($base)/*{{{*/
  {
    $kode_brg = $this->get_var('KdBarang');
    $kode_satuan = $this->get_var('NmSatuan');
    $asal = strtolower($this->get_var('asal'));
    $checked = $this->get_var('checked');
    $hcid = $this->get_var('hcid');
    $ifirm_id = $this->get_var('firm_id');
    $result = array();
    
    if($asal=='rawat inap' AND $ifirm_id!=0)
    {
      $fgid = $base->dbGetOne("SELECT fgid FROM insurance_firm WHERE ifirm_id=$ifirm_id");
    }   
    
    if($checked=='true')
    {
      $sql = "select selling from mst_harga_perusahaan where kode_brg ='$kode_brg' AND fgid=$fgid AND hcid=$hcid";
      
      $rs = $base->dbQuery($sql);
      if($rs->numRows()>0)
      {
        //$v1 = $rs->fields['selling'];
        $result = array(
          'selling' => $rs->fields['selling'],
          'data'  => 'ada'
        );
      }
      else
      {
        $v1=$base->dbGetOne("select selling from mst_harga_perusahaan where (kode_brg)='$kode_brg' AND fgid=1 AND hcid=0");
        $result = array(
          'selling' => $v1,
          'data'  => 'tidak ada'
        );
      }
    }
    elseif ($checked=='false')
    { 
      $v1=$base->dbGetOne("select selling from mst_harga_perusahaan where (kode_brg)='$kode_brg' AND fgid=1 AND hcid=0");
      $result = array(
        'selling' => $v1,
        'data'  => 'tidak ada'
      );
    }
    //echo $this->format_money($base,$v1);
    header("Content-Type: application/json");
    echo json_encode($result);  
    die;
  }/*}}}*/

    
  function _dynamic_transaksi_apotek($base, &$tpl, $rs, $no_resep, $formId='')
  {
    /*$sqAsal = "SELECT 'RAWAT JALAN', 'RAWAT JALAN' UNION ALL 
         SELECT 'RAWAT INAP', 'RAWAT INAP' UNION ALL 
         SELECT 'OTC', 'OTC'";
  $rsAsal = $base->dbQuery($sqAsal);
    $vasalPasien = $rsAsal->getMenu2('asal_pasien', $this->get_var('asal_pasien'), false,false,0,'class="textbox"');
  
  $sqStatus = "SELECT 'PASIEN UMUM', 'PASIEN UMUM' UNION ALL
        SELECT 'PERUSAHAAN', 'PERUSAHAAN' UNION ALL
        SELECT 'KARYAWAN', 'KARYAWAN' UNION ALL
        SELECT 'KHUSUS','KHUSUS'";
  $rsStatus = $base->dbQuery($sqStatus);
  $vtipepasien = $rsStatus->getMenu2('status_pasien', $this->get_var('status_pasien'), false,false,0,'class="textbox"');*/
  #$tipe_rawat = $this->get_var('tipe_rawat');
  
  # satuan  
  /*$kode_brg = $this->get_var('kode_brg');
  $tpl->defineDynamicBlock('dynSatuan');
  if($kode_brg!="")
  {
    $sql = "SELECT DISTINCT trim(kode_satuan) as kode_satuan FROM barang_satuan WHERE kode_brg='{$kode_brg}'";
    $rS = $base->dbQuery($sql);
    
    //$result = '[';
    while(!$rS->EOF) {
      $tpl->assignDynamic('dynSatuan', array(
        'cSatuan' =>  'mygrid.getCombo(5).put("'.$rS->fields['kode_satuan'].'","'.$rS->fields['kode_satuan'].'");',
      ));
      $tpl->parseConcatDynamic('dynSatuan');      
      $rS->moveNext();
    }   
    
  }
  else
  {
    $tpl->assign(array(
    'cSatuan'   => '',
    ));
  }*/
    
  if($rs!='')    
    $rs->moveFirst();

    $resep_manual = ($rs->fields['resep_manual']=='')?$this->get_var('resep'):$rs->fields['resep_manual'];
    
    $keystroke = $this->getInfoMachineKeys();
    
  # SIGNA
  $sqS = "SELECT scode,sdesc FROM signa WHERE type=1 ORDER BY UPPER(scode)";
  $rS = $base->dbQuery($sqS);
  #$cbsigna = $rS->getMenu2('signa', $this->get_var('signa'), false,false,0,'class="textbox"');
  
  $tpl->defineDynamicBlock('dynSigna');
  //$result = '[';
  while(!$rS->EOF) {
    $tpl->assignDynamic('dynSigna', array(
      #'cSigna' =>  'mygrid.getCombo(9).put("'.$rS->fields['scode'].'","'.$rS->fields['scode'].'");',
      'cSigna'  =>  'mygrid.getCombo(9).put("'.$rS->fields['sdesc'].'","'.$rS->fields['sdesc'].'");',
    ));
    $tpl->parseConcatDynamic('dynSigna');
    //$result .= '["'.$rS->fields['scode'].'","'.$rS->fields['sdesc'].'"]'.',';
    $rS->moveNext();
  }   
  
  //$result .= '["",""]]';
  
  //echo $result;
  
  # SIGNA+ akim
  $sqS = "SELECT scode,sdesc FROM signa WHERE type=2 ORDER BY UPPER(scode)";
  $rS = $base->dbQuery($sqS);
  #$cbsignaPlus = $rS->getMenu2('signa_tambahan', $this->get_var('signa_tambahan'), false,false,0,'class="textbox"');
  $tpl->defineDynamicBlock('dynSignaPlus');
  while(!$rS->EOF) {
    $tpl->assignDynamic('dynSignaPlus', array(
      //'signaName+'  =>  $rS->fields['sdesc'],
      //'cSignaplus'  =>  'mygrid.getCombo(10).put("'.$rS->fields['scode'].'","'.$rS->fields['scode'].'");',
      'cSignaplus'  =>  'mygrid.getCombo(10).put("'.$rS->fields['sdesc'].'","'.$rS->fields['sdesc'].'");',
      //'cSignaplus'  =>  '<input name=\"x\" type=\"checkbox\"> vv',
      
      
    ));
    
    $tpl->parseConcatDynamic('dynSignaPlus');
    $rS->moveNext();
  }
  
  # DOSIS
  $sqS = "SELECT scode,sdesc FROM signa WHERE type=0 ORDER BY UPPER(scode)";
  $rS = $base->dbQuery($sqS);
  #$cbdosis = $rS->getMenu2('dosis', $this->get_var('dosis'), false,false,0,'class="textbox"');
  $tpl->defineDynamicBlock('dynDosis');
  while(!$rS->EOF) {
    $tpl->assignDynamic('dynDosis', array(
      //'dosisName' =>  $rS->fields['sdesc'],
      #'cDosis' =>  'mygrid.getCombo(11).put("'.$rS->fields['scode'].'","'.$rS->fields['sdesc'].'");',
      'cDosis'  =>  'mygrid.getCombo(11).put("'.$rS->fields['sdesc'].'","'.$rS->fields['sdesc'].'");',
    ));
    
    $tpl->parseConcatDynamic('dynDosis');
    $rS->moveNext();
  }
  
  # WARNING
  # $sqS = "SELECT scode,sdesc FROM signa WHERE type=4 ORDER BY UPPER(scode)";
  $sqS = "SELECT nama FROM mst_instruksi_tambahan WHERE 1 = 1 ORDER BY nama";
  $rS = $base->dbQuery($sqS);
  #$cbperingatan = $rS->getMenu2('peringatan', $this->get_var('peringatan'), false,false,0,'class="textbox"');
  $tpl->defineDynamicBlock('dynWarning');
  while(!$rS->EOF) {
    $tpl->assignDynamic('dynWarning', array(
      //'warningName' =>  $rS->fields['sdesc'],
      # 'cWarning'  =>  'mygrid.getCombo(12).put("'.$rS->fields['scode'].'","'.$rS->fields['sdesc'].'");',
      'cWarning'  =>  'mygrid.getCombo(12).put("'.$rS->fields['nama'].'","'.$rS->fields['nama'].'");',
    ));
    
    $tpl->parseConcatDynamic('dynWarning');
    $rS->moveNext();
  }
    
  
  # VARIABLE
  $default = 'ip';

	// check apakah user punya akses ke gudang ranap
	$gudang = $base->dbGetOne("SELECT setup_value FROM global_setup WHERE setup_name='gudang_ip'");
	if($_SESSION['userdata']->is_admin=='t') {
		$gudang = rtrim($gudang, ';');
	} else {
		$warehouse = $base->dbGetOne("SELECT gudang FROM web_users WHERE pid={$this->S['userdata']->pid}");
		$wh = unserialize($warehouse);
	}

	$data = "";
	$arr = explode(";",$gudang);
	
	for($i=0;$i<count($arr);$i++)
	{   
		if($_SESSION['userdata']->is_admin!='t' && is_array($wh))
		{     
			for($j=0;$j<count($wh);$j++)
			{
				if($wh[$j]==$arr[$i])
				{ 
					$data .= $arr[$i];          
					$qadd .= $arr[$i].',';
				}
			}
		}
		elseif($_SESSION['userdata']->is_admin=='t')
		{     
			$qadd .= $arr[$i].',';
			$data .= $arr[$i];
		}
	}
	$default = ($data == '') ? 'op' : 'ip';

  $getDataEmp = '';
  if(($this->get_var('mode')=='edit_resep' || $this->get_var('actInp')=='deleteSuccess') && isset($_SESSION['sessEmployee_'.$formId]) && !empty($_SESSION['sessEmployee_'.$formId]) )
  {
    $default = 'otc';
  }
  else if(($this->get_var('mode')=='edit_resep' || $this->get_var('actInp')=='deleteSuccess') && isset($_SESSION['sessOutPatient_'.$formId]) && !empty($_SESSION['sessOutPatient_'.$formId]) )
  {
    $default = 'op';
  }
  
  if($this->get_var('aksi')=='new' && $this->get_var('tipe')!='')
  {
    $default = $this->get_var('tipe');
  }
  
  $tipe_rawat = $this->get_var('tipe_rawat',$default);
  if($tipe_rawat=='ip') {
    #echo '';
    $nonekaryawan = 'none';
    $c1 = 'checked';
    $c2 = '';
    $c3 = '';
    $c4 = '';   
    $changeTipe = "changeTipeRawat('ip')";
    //$gudang = $base->dbGetOne("SELECT setup_value FROM global_setup WHERE setup_name='gudang_ip'");
    $disp_jk = '';
    $disp_ant = 'none';

    ///**
    if ($this->get_var('no_reg')=='')
    {  
      $sql = "SELECT b.name_real AS nama_pasien,b.pid AS norm,AGE(b.date_birth) AS usia
        ,(SELECT ifirm_name FROM insurance_firm WHERE ifirm_id=a.ifirm_id) AS penjamin
        ,h.class_name||' '||f.bed_prefix AS kelas,dok.name_real AS dokter
        ,g.room_nr
        ,b.*,a.* 
        FROM regpatient a
        LEFT JOIN hotel_bed f ON (f.hbid=a.current_bed_nr)
        LEFT JOIN hotel_room g ON (g.hrid=f.hrid)
        LEFT JOIN hotel_class h ON (h.hcid=g.hcid)
        JOIN person b  ON (a.pid=b.pid)
        LEFT JOIN person dok  ON (a.doctor_id=dok.pid)
        WHERE a.regpid=".intval($rs->fields['regpid']);
      $rsz = $base->dbquery($sql);
      //print_r($rsz);
      $this->P['nama_pasien'] = $rsz->fields['nama_pasien'];
      $this->P['no_reg'] = $rsz->fields['no_reg'];
      $this->P['pid'] = $rsz->fields['pid'];
      $this->P['norm'] = $this->get_medical_record_id($rsz->fields['pid']);
      $this->P['datebirth'] = $rsz->fields['date_birth'];
      $this->P['jk'] = $this->get_sex($rsz->fields['sex']);
      $this->P['no_telp'] = $rsz->fields['mobile_nr1'] . ($rsz->fields['ph_nr1'] == '' ? '': " , {$rsz->fields['ph_code']} {$rsz->fields['ph_nr1']}");
      $this->P['dr_id'] = $rsz->fields['doctor_id'];
      $this->P['usia'] = $rsz->fields['usia'];
      $this->P['asal_pasien'] = 'Rawat Inap';
      $this->P['dept'] = $rsz->fields['kelas'];
      $this->P['penjamin'] = $rsz->fields['penjamin'];
      $this->P['dr_luar'] = $rsz->fields['dokter'];
      if ($rsz->fields['penjamin'] == '') $this->P['tipe_pasien'] = 'PASIEN UMUM';
      else $this->P['tipe_pasien'] = 'PASIEN PERUSAHAAN';
      if($rsz->fields['ifirm_id']){
              $gudang = $base->dbGetOne("SELECT kode_gk FROM insurance_firm WHERE ifirm_id = ".$rsz->fields['ifirm_id']);
              if(!$gudang) $gudang = 0;
      }else{
              $gudang = 225; //hardcode ke farmasi sentral reguler
      }
      $this->P['gudang'] = $gudang;



    //$getDataReg .= "getDataReg('".$this->get_var('norm')."','".$this->get_var('no_reg')."','".$this->get_var('nama_pasien')."','".$this->get_var('no_telp')."','".$this->get_var('asal_pasien')."','".$this->get_var('tipe_pasien')."','".$this->get_var('dept')."','".$this->get_var('penjamin')."','".$this->get_var('dr_luar')."','".$this->get_var('dr_id')."','','".$this->get_var('jml_lbr_resep')."','".$this->get_var('pid')."','".$regpid."','".$this->get_var('gudang')."','".$this->get_var('jk')."','".$this->get_var('datebirth')."','".$this->get_var('usia')."');";
    }
    //**/

  } 
  else if($tipe_rawat=='op')
  {
    #echo '';
    $nonekaryawan = 'none';
    $c1 = '';
    $c2 = 'checked';
    $c3 = '';
    $c4 = '';   
    $changeTipe = "changeTipeRawat('op')";
    //$gudang = $base->dbGetOne("SELECT setup_value FROM global_setup WHERE setup_name='gudang_op'");
    $disp_jk = '';
    $disp_ant = 'none';
  } 
  else 
  {
    $nonekaryawan = '';
    $c1 = '';
    $c2 = '';
    $c3 = 'checked';
    $c4 = '';
    $changeTipe = "changeTipeRawat('otc')";
    //$gudang = $base->dbGetOne("SELECT setup_value FROM global_setup WHERE setup_name='gudang_op'");
    $disp_jk = 'none';
    $disp_ant = 'none';
  }
  
  /*$arr = explode(";",$gudang);
  $qadd = ' AND kode_otoritas_d IN (';
  for($i=0;$i<count($arr)-1;$i++)
  {
    $qadd .= $arr[$i].',';
  }
  $qadd .= "0)";*/
  
  
  //$rsdept = $base->dbQuery("SELECT otoritas_d,kode_otoritas_d FROM mst_otoritas_d WHERE is_apotek='1' ORDER BY otoritas_d DESC"); 
  //$dept = $rsdept->getMenu2('kode_otoritas_d', $this->get_var('kode_otoritas_d',$kode_gk), false,false,0,$disabled.' class="textbox" onKeyPress="checkKey(event,this,this.form);" onChange="refreshPage(this.value);" id="kode_otoritas_d"');

  
  $calc = "";
  if($this->get_var('mode')=='edit_resep' || $this->get_var('actInp')=='insert' || $this->get_var('actInp')=='insert_racikan' || $this->get_var('actInp')=='deleteSuccess')
  {
    $calc = "calculateFooterValues();";
  }
  
  //'echo $this->get_var('no_reg')."<>";
  //echo $tipe_rawat;
  
  $getDataReg = "";
  $getDataEmp = "";
  $onLoad = "$changeTipe;disableCheckbox();fillItOnload();";
  /**
  echo "<script language=\"javascript\">console.log(\"\n";
  print_r($this->Q);
  print_r($this->P);
  print_r($this->S);
  echo "\");</script>";
  **/
  if($this->get_var('no_reg')!='' && $tipe_rawat=='ip') 
  {
    $regpid  = $base->dbgetone("select regpid FROM regpatient WHERE no_reg = '".$this->get_var('no_reg')."'");
    
    $getDataReg .= "getDataReg('".$this->get_var('norm')."','".$this->get_var('no_reg')."','".$this->get_var('nama_pasien')."','".$this->get_var('no_telp')."','".$this->get_var('asal_pasien')."','".$this->get_var('tipe_pasien')."','".$this->get_var('dept')."','".$this->get_var('penjamin')."','".$this->get_var('dr_luar')."','".$this->get_var('dr_id')."','','".$this->get_var('jml_lbr_resep')."','".$this->get_var('pid')."','".$regpid."','".$this->get_var('gudang')."','".$this->get_var('jk')."','".$this->get_var('datebirth')."','".$this->get_var('usia')."','".$this->get_var('penjamin_cob')."');"; // TID 130555 penjamin_cob
    $getDataReg .= "document.getElementById('tipe_rawat').value = 'ip';";
    $onLoad = "$changeTipe;disableCheckbox();$calc";
  }
  elseif($this->get_var('no_reg')!='' && $tipe_rawat=='op')
  { 
    $regpid  = $base->dbgetone("select regpid FROM regpatient WHERE no_reg = '".$this->get_var('no_reg')."'");
  
    $getDataReg .= "getDataReg2('".$this->get_var('norm')."','".$this->get_var('no_reg')."','".$this->get_var('nama_pasien')."','".$this->get_var('no_telp')."','".$this->get_var('asal_pasien')."','".$this->get_var('tipe_pasien')."','".$this->get_var('dept')."','".$this->get_var('penjamin')."','".$this->get_var('dr_luar')."','".$this->get_var('dr_id')."','".str_replace("\r\n",";",$this->get_var('resep'))."','".$this->get_var('jml_lbr_resep')."','".$this->get_var('pid')."','".$regpid."','".$this->get_var('gudang')."','".$this->get_var('jk')."','".$this->get_var('datebirth')."','".$this->get_var('usia')."','".$this->get_var('penjamin_cob')."');"; // TID 130555 penjamin_cob
    $getDataReg .= "document.getElementById('tipe_rawat').value = 'op';";
    $onLoad = "$changeTipe;disableCheckbox();$calc";
  }
  elseif(isset($_SESSION['sessPatient_'.$formId]) && $tipe_rawat=='ip')// jika ada di session
  {   
    $getDataReg .= "getDataReg('".$_SESSION['sessPatient_'.$formId][0]['norm']."','".$_SESSION['sessPatient_'.$formId][0]['no_reg']."','".$_SESSION['sessPatient_'.$formId][0]['nama_pasien']."','".$_SESSION['sessPatient_'.$formId][0]['no_telp']."','".$_SESSION['sessPatient_'.$formId][0]['asal_pasien']."','".$_SESSION['sessPatient_'.$formId][0]['tipe_pasien']."','".$_SESSION['sessPatient_'.$formId][0]['dept']."','".$_SESSION['sessPatient_'.$formId][0]['penjamin']."','".$_SESSION['sessPatient_'.$formId][0]['dr_luar']."','".$_SESSION['sessPatient_'.$formId][0]['dr_id']."','".str_replace("\r\n",";",$_SESSION['sessPatient_'.$formId][0]['resep'])."','".$_SESSION['sessPatient_'.$formId][0]['jml_lbr_resep']."','".$_SESSION['sessPatient_'.$formId][0]['pid']."','".$_SESSION['sessPatient_'.$formId][0]['regpid']."','".$_SESSION['sessPatient_'.$formId][0]['gudang']."','".$this->get_var('jk')."','".$this->get_var('datebirth')."','".$this->get_var('usia')."','".$this->get_var('penjamin_cob')."');"; // TID 130555 penjamin_cob
    $getDataReg .= "document.getElementById('tipe_rawat').value = 'ip';";
    $onLoad = "$changeTipe;disableCheckbox();$calc";
  }
  elseif(isset($_SESSION['sessOutPatient_'.$formId]) && $tipe_rawat=='op')// jika ada di session
  {
    $getDataReg .= "getDataReg2('".$_SESSION['sessOutPatient_'.$formId][0]['norm']."','".$_SESSION['sessOutPatient_'.$formId][0]['no_reg']."','".$_SESSION['sessOutPatient_'.$formId][0]['nama_pasien']."','".$_SESSION['sessPatient_'.$formId][0]['no_telp']."','".$_SESSION['sessOutPatient_'.$formId][0]['asal_pasien']."','".$_SESSION['sessOutPatient_'.$formId][0]['tipe_pasien']."','".$_SESSION['sessPatient_'.$formId][0]['dept']."','".$_SESSION['sessOutPatient_'.$formId][0]['penjamin']."','".$_SESSION['sessOutPatient_'.$formId][0]['dr_luar']."','".$_SESSION['sessOutPatient_'.$formId][0]['dr_id']."','".str_replace("\r\n",";",$_SESSION['sessOutPatient_'.$formId][0]['resep'])."','".$_SESSION['sessOutPatient_'.$formId][0]['jml_lbr_resep']."','".$_SESSION['sessOutPatient_'.$formId][0]['pid']."','".$_SESSION['sessPatient_'.$formId][0]['regpid']."','".$_SESSION['sessOutPatient_'.$formId][0]['gudang']."','".$this->get_var('jk')."','".$this->get_var('datebirth')."','".$this->get_var('usia')."','".$this->get_var('penjamin_cob')."');"; // TID 130555 penjamin_cob
    $getDataReg .= "document.getElementById('tipe_rawat').value = 'op';";
    $onLoad = "$changeTipe;disableCheckbox();$calc";    
  }
  
  if(!isset($_SESSION['sessEmployee_'.$formId]) && $tipe_rawat=='otc')
  {       
    $getDataEmp .= "getDataEmp('".$this->get_var('norm')."','".$this->get_var('no_reg')."','".$this->get_var('nama_pasien')."','".$this->get_var('no_telp')."','".$this->get_var('asal_pasien')."','".$this->get_var('tipe_pasien')."','".$this->get_var('dept')."','".$this->get_var('penjamin')."','".$this->get_var('dr_luar')."','".$this->get_var('dr_id')."','".$this->get_var('gudang')."','".$this->get_var('date_birth')."');";
    $onLoad = "$changeTipe;disableCheckbox();$calc";
  }
  elseif(isset($_SESSION['sessEmployee_'.$formId]) && $tipe_rawat=='otc')
  {   
    $gudang = ($_SESSION['sessEmployee_'.$formId][0]['gudang']=="")?$this->get_var('gudang'):$_SESSION['sessEmployee_'.$formId][0]['gudang'];
    $getDataEmp .= "getDataEmp('".$_SESSION['sessEmployee_'.$formId][0]['norm']."','".$_SESSION['sessEmployee_'.$formId][0]['no_reg']."','".$_SESSION['sessEmployee_'.$formId][0]['nama_pasien']."','".$_SESSION['sessEmployee_'.$formId][0]['no_telp']."','".$_SESSION['sessEmployee_'.$formId][0]['asal_pasien']."','".$_SESSION['sessEmployee_'.$formId][0]['tipe_pasien']."','".$_SESSION['sessEmployee_'.$formId][0]['dept']."','".$_SESSION['sessEmployee_'.$formId][0]['penjamin']."','".$_SESSION['sessEmployee_'.$formId][0]['dr_luar']."','".$_SESSION['sessEmployee_'.$formId][0]['dr_id']."','".$gudang."','".$_SESSION['sessEmployee_'.$formId][0]['date_birth']."');";
    //$onLoad = "$calc";
        $onLoad = "$changeTipe;disableCheckbox();$calc";
  }
  
  // biofit : SELECT otoritas_d,kode_otoritas_d,is_apotek FROM mst_otoritas_d WHERE kode_otoritas_d=1 ORDER BY otoritas_d DESC
  $kode_gk = $this->get_var('kode_gk');
  $disabled = ($this->get_var('mode')=='edit_resep' || $this->get_var('md')=='edit_resep')?'disabled="disabled"':'';
  //$disabled = 'disabled="disabled"';


  //$mode = $this->get_var('md')!=""?$this->get_var('md'):$this->get_var('mode');
  $mode = $this->get_var('md')!=""?$this->get_var('md'):'';//$this->get_var('mode');

  if($this->get_var('md')=='edit_resep')
  {
    if(isset($_SESSION['sessPatient_'.$formId]) && !empty($_SESSION['sessPatient_'.$formId]))
    {
      $hcid = ($_SESSION['sessPatient_'.$formId][0]['hcid']=='')?$this->get_var('hcid','0'):$_SESSION['sessPatient_'.$formId][0]['hcid'];
      $ifirm_id = ($_SESSION['sessPatient_'.$formId][0]['ifirm_id']=='')?$this->get_var('firm_id'):$_SESSION['sessPatient_'.$formId][0]['ifirm_id'];
    }
    elseif(isset($_SESSION['sessOutPatient_'.$formId]) && !empty($_SESSION['sessOutPatient_'.$formId]))
    { 
      //$hcid = ($_SESSION['sessOutPatient_'.$formId][0]['hcid']=='')?$this->get_var('hcid','0'):$_SESSION['sessOutPatient_'.$formId][0]['hcid'];
            $hcid = 0;
      $ifirm_id = ($_SESSION['sessOutPatient_'.$formId][0]['ifirm_id']=='')?$this->get_var('firm_id'):$_SESSION['sessOutPatient_'.$formId][0]['ifirm_id'];      
    }
    elseif(isset($_SESSION['sessEmployee_'.$formId]) && !empty($_SESSION['sessEmployee_'.$formId]))
    {
      $hcid = $_SESSION['sessEmployee_'.$formId][0]['hcid'];
      $ifirm_id = $_SESSION['sessEmployee_'.$formId][0]['ifirm_id'];     
    }

    $_kode_trans = $this->get_var('kode');
    $_kode_trans_daily = $base->dbGetOne("SELECT kode_trans_daily FROM transaksi WHERE kode_trans = $_kode_trans");
    $_daily = $_kode_trans_daily ? $_kode_trans_daily : '';
  }
  else
  {
    $hcid = $this->get_var('hcid');
    $ifirm_id = $this->get_var('firm_id');
    $_daily = '';
  }
    //var_dump($_SESSION['sessOutPatient_'.$formId], $resep_manual,$_SESSION['sessPatient_'.$formId]);  
  if($this->get_var('tgl_resep')=='')
        $tgl_resep = ($no_resep=='')?date('d-m-Y'):date('d-m-Y',strtotime($base->dbGetOne("SELECT tgl_resep FROM transaksi WHERE no_resep='$no_resep'")));
    else
        $tgl_resep = $this->get_var('tgl_resep');
    
  
  //add icep 260813
    if( $this->get_var('pid')!=''){
        $sqlInfo = "SELECT sex FROM person WHERE pid=". $this->get_var('pid');
        $rsinfo = $base->dbQuery($sqlInfo);
    }

    $fgid_jp = @intval($this->get_var('fgid_jp'));
    $sqljp = "SELECT nama_jenis, mjpid FROM mst_jenis_pasien ORDER BY mjpid";
    $rsjp = $base->dbQuery($sqljp);

    if ($no_resep != '') {
      $fgid_jp = $base->dbGetOne("SELECT fgid_jp FROM transaksi WHERE no_resep = '$no_resep'");
      $regpid = $base->dbGetOne("SELECT noreg FROM transaksi WHERE no_resep = '$no_resep'");
    }

    if ($regpid != '')
    {
    $sqicd10 = "SELECT b.nama, b.kode, a.is_utama
          FROM patient_icd a, icd10 b
          WHERE b.icdid = a.icdid AND a.regpid = ".$regpid."
          ORDER BY is_utama DESC"; # myTask : pindah posisi diagnosa
    $rsicd10 = $base->dbQuery($sqicd10);

        $mulai_icd = $br_icd = $diag10 = '';
        $i = 0; # myTask : pindah posisi diagnosa
        while (!$rsicd10->EOF) {
            # myTask : pindah posisi diagnosa
            # if ($mulai_icd) $br_icd = "<br />";
            if ($mulai_icd) {
              if ( $i % 4 ) {
                $br_icd = " &nbsp; ";
              } else {
                $br_icd = "<br />";
              }
            }

            $is_utama = $rsicd10->fields['is_utama'] == 't' ? '(Utama)' : '(Tambahan)';

            # myTask : pindah posisi diagnosa, ubah - jadi &bull;
            $diag10 .= $br_icd.'&bull; '.$rsicd10->fields['kode'].' '.$rsicd10->fields['nama'].' '.$is_utama;
            $mulai_icd = true;

            $rsicd10->MoveNext();
        }

        $sqla = "SELECT a.data, a.severity, a.nature_of_reaction
        FROM patient_alergi a
        WHERE a.regpid = ".$regpid;
    $rsa = $base->dbQuery($sqla);

        $mulai_alergy = $br_alergy = $alergy = '';
        while (!$rsa->EOF)
        {
            if ($mulai_alergy) $br_alergy = "<br />";

            if ($rsa->fields['severity'] == '1') $severity = $base->getLang('High');
            if ($rsa->fields['severity'] == '2') $severity = $base->getLang('Medium');
            if ($rsa->fields['severity'] == '3') $severity = $base->getLang('Low');

            $alergy .= $br_alergy.'- '.$rsa->fields['data'].' ( '.$severity.' )';
            $mulai_alergy = true;

            $rsa->MoveNext();
        }
    }

    $checked_jk1="";
    $checked_jk2="";
    if($regpid)
    {
      $cek_jk = $base->dbgetone("SELECT sex_bebas FROM regpatient WHERE regpid = ".$regpid);
      if($cek_jk=='m')
      {
        $checked_jk1 = "checked='checked'";
      }
      else
      {
        $checked_jk2 = "checked='checked'";
      }
    }
    else{
      $get_var_jk = $this->get_var('jk_o');

      if($get_var_jk=='m')
      {
        $checked_jk1 = "checked='checked'";
      }
      elseif($get_var_jk=='f')
      {
        $checked_jk2 = "checked='checked'";
      }
    }



    # setup723 : check jika menggunakan asuransi BPJS
    $is_bpjs = false;
    if ( $ifirm_id )
    {
      $ifirm_bpjs = explode(',',$base->dbGetOne("SELECT data FROM configs_rs WHERE confname='ifirm_bpjs' "));
      if ( in_array($ifirm_id, $ifirm_bpjs) ) {
        $is_bpjs = true;
      }
    }

    $tpl->assign(array(

      '_daily' => $_daily,
    '1' => $keystroke."+1",
    '2' => $keystroke."+2",
    '3' => $keystroke."+3",
    '4' => $keystroke."+4",
    '5' => $keystroke."+5",
    '6' => $keystroke."+6",
    '7' => $keystroke."+7",
        '8' => $keystroke."+8",
    '9' => $keystroke."+9",   
        '0' => $keystroke."+0",
      'ONE' => '',
    'CDEPT' => $dept,
    'vtemp_kode_gk' => $this->get_var('kode_otoritas_d'),
    'vgudang' => $this->get_var('gudang'),
    'kode_trans'  =>  $this->get_var('kode_trans'),
    'vkode_trans_daily' =>  $this->get_var('kode_trans_daily'),
		'cek_racikan' => ($this->get_var('kode_trans_daily')) ? $base->dbGetOne("SELECT COUNT(kode_trans_d) FROM transaksi_daily_d WHERE kode_brg = 'OBT00000' AND kode_trans = ".$this->get_var('kode_trans_daily')) : 0,
    'mod'       =>  $this->get_var('mod'),
    'cmd'       =>  $this->get_var('cmd'),
    'act'       =>  $this->get_var('act'),
    'vtipe_rawat'   =>  $tipe_rawat,
    'V_BTN_ERESEP'                  => ($tipe_rawat == 'op') ? '' : 'none', //tid : 136227
    'V_BTN_ERESEPIP'                  => ($tipe_rawat == 'op') ? 'none' : '', //tid : 136717
    'c1'        =>  $c1,
    'c2'        =>  $c2,
    'c3'        =>  $c3,
    'c4'        =>  $c4,
    'vtanggal'      =>  $this->get_var('tanggal', date('d-m-Y')),
    'vno_resep'     =>  $this->get_var('no_resep',$no_resep),
    'vno_reg'     =>  $this->get_var('no_reg'),
    'vnama_pasien'    =>  $this->get_var('nama_pasien'),
    'vtgl_resep'    =>  $tgl_resep,
    'vtgl_lahir_otc'    =>  ($regpid) ? date('d-m-Y',strtotime($base->dbgetone("SELECT lahir_bebas FROM regpatient WHERE regpid ='".$regpid."'"))) : $this->get_var('tgl_lahir_otc'),
    'vjml_lbr_resep'  =>  $this->get_var('jml_lbr_resep', 1),
    'vnorm'       =>  $this->get_var('norm'),
    'vasal'       =>  $vasalPasien,
    'vtemp_asal_pasien' =>  $this->get_var('temp_asal_pasien', $vtemp_asalPasien),
    'vtemptipepasien' =>  $this->get_var('temp_tipe_pasien', $vtemp_asalPasien),
    'vtipepasien'   =>  $vtipepasien,
    'vdept'       =>  $this->get_var('dept'),
    'vpenjamin'     =>  $this->get_var('penjamin'),
    'vpenjamin_cob'     =>  $this->get_var('penjamin_cob'), // TID 130555 penjamin_cob
    'vdr_luar'      =>  $this->get_var('dr_luar'),
    'vdr_id'      =>  $this->get_var('dr_id'),
    'noneKaryawan'    =>  $nonekaryawan,
    'readNamaPasien'  =>  ($tipe_rawat=='ip'||$tipe_rawat=='op')?'readonly':'',
    'vno_telp'      =>  $this->get_var('no_telp'),
    'readTelp'      =>  ($tipe_rawat=='ip'||$tipe_rawat=='op')?'readonly':'',
    //'vresep'      =>  ($resep_manual=='')?$base->getLang('Resep pasien OP ['.$keystroke.'+3], Resep pasien IP ['.$keystroke.'+9]'):$resep_manual,
        'vresep'      =>  $resep_manual,
    # TOTAL PERHITUNGAN
    'vembalase'     =>  $this->get_var('embalase'),
    'vbiaya_lain'   =>  $this->get_var('biaya_lain'),
    'vtotal'      =>  $this->get_var('total'),
    'vtotal_dijamin'  =>  $this->get_var('total_dijamin'),
    'vtotr'       =>  $this->get_var('totr'),
    'vtotal_potongan' =>  $this->get_var('total_potongan'),   
    'vtotal_setelah_potongan' =>  $this->get_var('total_setelah_potongan'),
    'vtotal_nett'   =>  $this->get_var('total_nett'),
    
    'getDataReg'    =>  $getDataReg,
    'getDataEmp'    => $getDataEmp,
    'onLoad'      =>  $onLoad,
    
    # INPUTAN OBAT    
    'cRacikan'      =>  $cRacikan,
    'ikode_brg'     =>  $this->get_var('kode_brg'),
    'ijumlah'     =>  $this->get_var('jumlah'),
    'cbsat'       =>  $cbsat,
    'iharga_jual'   =>  $this->get_var('harga_jual'),
    'idisc'       =>  $this->get_var('disc'),
    'cbsigna'     =>  $cbsigna,
    'cbsigna+'      =>  $cbsignaPlus,
    'cbdosis'     =>  $cbdosis,
    'cbperingatan'    =>  $cbperingatan,
    'ijaminan'      =>  $this->get_var('jaminan'),
    'iasal_items'   =>  $this->get_var('asal_items'),
    'istok'       =>  $this->get_var('stok'),
    'sid'       =>  MYSID,
      'vmd'       => $mode,
      'vkode_trans'   => $this->get_var('kode'),
      'vgltid'      => $this->get_var('gltid'),
      'vfirmid'     => $ifirm_id,
      'vhcid'     => $hcid,
      'vodid'   => $this->get_var('odid'),
      'vpid'    => $this->get_var('pid'),
      'close'   => $base->getLang('Tutup'),
        //add icep
        'disp_jk'   => $disp_jk,
        'vjk' => $this->get_var('jk'),
        'vtgl_lahir' => $this->get_var('datebirth')." / ".$this->get_var('usia'),
        'VDISP_JP'  => ($tipe_rawat == 'otc') ? '' : 'style="display: none;"',
        'CB_JENPAS' => $rsjp->getMenu2('fgid_jp', $fgid_jp, false, false, 0, 'class="textbox" id="fgid_jp"'),
        'VREGPID' => $regpid,
        'VDIAGNOSA'=> $diag10,
        'VALERGI'=> $alergy,
        'vchecked_jk1'=>$checked_jk1,
        'vchecked_jk2'=>$checked_jk2,
        'is_bpjs' => $is_bpjs, # setup723
	'vno_antrian_pendaftaran' => $this->get_var('no_antrian_pendaftaran'),
        'vno_mr_otc'  => $this->get_var("no_mr_otc"),
        'vid_no_mr_otc' => $this->get_var("id_no_mr_otc"),
        'vedit_penjamin'  => $this->get_var("edit_penjamin"),
        'vid_edit_penjamin' => $this->get_var("id_edit_penjamin"),
        'DISP_ANT' => $disp_ant,
  ));
  }
  

  function sub_get_icd10($base)/*{{{*/
    {
      $regpid = $this->get_var('regpid');

      if($regpid !='')
      {

       $sqicd10 = "SELECT b.nama, b.kode, a.is_utama
                          FROM patient_icd a, icd10 b
                          WHERE b.icdid = a.icdid AND a.regpid = ".$regpid."
                          ORDER BY is_utama DESC"; # myTask : pindah posisi diagnosa
              $rsicd10 = $base->dbQuery($sqicd10);

              $mulai_icd = $br_icd = $diag10 = '';
              $i = 0; # myTask : pindah posisi diagnosa
              while (!$rsicd10->EOF) {
                  # myTask : pindah posisi diagnosa
                  # if ($mulai_icd) $br_icd = "<br />";
                  if ($mulai_icd) {
                    if ( $i % 4 ) {
                      $br_icd = " &nbsp; ";
                    } else {
                      $br_icd = "<br />";
                    }
                  }

                  $is_utama = $rsicd10->fields['is_utama'] == 't' ? '(Utama)' : '(Tambahan)';

                  # myTask : pindah posisi diagnosa, ubah - jadi &bull;
                  $diag10 .= $br_icd.'&bull; '.$rsicd10->fields['kode'].' '.$rsicd10->fields['nama'].' '.$is_utama;
                  $mulai_icd = true;

                  $i++;

                  $rsicd10->MoveNext();
              }
      }

      die($diag10);
    }/*}}}*/

  function _static_transaksi_apotek($base, &$tpl)
  {
  $keystroke = $this->getInfoMachineKeys(); 
  $cancel_resep = '';
  if($this->get_var('mode')=='edit_resep' || $this->get_var('md')=='edit_resep')
  {
    $cancel_resep = '<input name="bCancel" id="bCancel" type="button" class="btn btn-primary" value="Hapus Resep ['.$keystroke.'+0]" onclick="cancelResep();";>';
  }
  
    $tpl->assign(array(
    'VCANCEL'   => $cancel_resep,
    'title'     =>  $base->getLang('Input Resep Pasien'),
    'Tipe Rawat'  =>  $base->getLang('Tipe Rawat'),
    'Tgl Trans'   =>  $base->getLang('Tgl. Penjualan'),
    'Nomor Resep' =>  $base->getLang('No. Resep'),
    'No. Reg'   =>  $base->getLang('No. Reg'),
    'Nama Pasien' =>  $base->getLang('Nama Pasien'),
    'PETUGAS R/'  =>  $base->getLang('Petugas Tuslah R/'),
    'Tgl Resep'   =>  $base->getLang('Tgl Resep'),
    'Jml Lembar Resep'  =>  $base->getLang('Jml Lembar Resep'),
    'No. RM'      =>  $base->getLang('No. RM'),
    'Asal Pasien'   =>  $base->getLang('Asal Pasien'),
    'Daftar Karyawan' =>  $base->getLang('Pegawai ['.$keystroke.'+0]'),
    'Tipe Pasien' =>  $base->getLang('Tipe Pasien'),
    'Departemen'  =>  $base->getLang('Bagian'),
    'Penjamin'    =>  $base->getLang('Penjamin'),
    'Nama Dokter' =>  $base->getLang('Nama Dokter'),
    'Nama Obat'   =>  $base->getLang('Nama Obat'),
    'Jml'     =>  $base->getLang('Jml'),
    'Satuan'    =>  $base->getLang('Satuan'),
    'Harga Jual'  =>  $base->getLang('Harga Jual'),
    'Sub Total'   =>  $base->getLang('Sub Total'),
    'Signa'     =>  $base->getLang('Signa'),
    'Signa Tambahan'=>  $base->getLang('Waktu Minum'),
    'Cara Pembuatan'=>  $base->getLang('AC / DC / PC'),
    'Dosis'     =>  $base->getLang('Satuan Etiket'),
    'Peringatan'  =>  $base->getLang('Instruksi Tambahan'),
    'Jaminan'   =>  $base->getLang('Jaminan'),
    'Asal Items'  =>  $base->getLang('Asal Items'),
    'Stok Available'  =>  $base->getLang('Stok Available'),
    'Total Embalase'  =>  $base->getLang('Total Embalase'),
    'Biaya Lain'  =>  $base->getLang('Biaya Lain'),
    'Total'     =>  $base->getLang('Total'),
    'Total Jaminan' =>  $base->getLang('Total Jaminan'),
    'Total Disc'  =>  $base->getLang('Total Disc'),
    'Total Setelah Disc'  =>  $base->getLang('Total Setelah Disc'),
    'T O T A L B A Y A R' =>  $base->getLang('T O T A L &nbsp;&nbsp; B A Y A R'),
    'SIMPAN'    =>  $base->getLang('SIMPAN'),
    'BATAL'     =>  $base->getLang('BATAL'),
    'Racikan'   =>  $base->getLang('Racikan'),
    'Ya'      =>  $base->getLang('Ya'),
    'Kode Item'   =>  $base->getLang('Kode Item'),
    'Jumlah'    =>  $base->getLang('Jumlah'),
    'INPUT'     =>  $base->getLang('INPUT'),
    'No. Telp'    =>  $base->getLang('No. Telp'),
    'Pilih pasien dahulu' =>  $base->getLang('Pilih pasien dahulu'),
    'SID' =>  MYSID,
    'tambah obat' => $base->getLang('Tambah Obat'),
    'tambah obat racikan' => $base->getLang('Tambah R/ Obat dan Header Racikan'),
    'hapus item' => $base->getLang('Batal Item'),
    'pilih item delete' => $base->getLang('Tolong, pilih item yang akan di delete!!!'),
    'tambah dosis' => $base->getLang('Ambil dosis'),
    'dijamin' => $base->getLang('Di Jamin'),
    'Tuslah' => $base->getLang('Tuslah'),
    'save data' => $base->getLang('Simpan transaksi ini ?'),
    'vkode_gk' => $this->get_var('kode_gk'),
    'cancel resep' => $base->getLang('Yakin akan menghapus transaksi ini ?'),
    'pilih pasien' => $base->getLang('Pilih Pasien'),
    'pilih obat' => $base->getLang('Pilih Obat'),
    'Resep Baru' => $base->getLang('Resep Baru'),
        'Jenis Kelamin' => $base->getLang('Jenis Kelamin'),
        'Tanggal Lahir / Usia' => $base->getLang('Tanggal Lahir / Usia'),
        'JEN_PAS' => $base->getLang('Jenis Pasien'),
	'IS_NOTIF_OP' => $base->dbGetOne("select data from configs_rs cr where confname ='notifikasi_farmasi_op'"),//tid : 136227
        'IS_NOTIF_IP' => $base->dbGetOne("select data from configs_rs cr where confname ='notifikasi_farmasi_ip'"),//tid : 136717
  ));
  
  return $tpl;
  } 
  
  function sub_autoRefreshResep_old($base)
  {
    $tpl = $base->_get_tpl('one_var.html');
  
  $sql = "select COUNT(a.odid) from ops_diagnosa a 
      where (a.status_resep='f' and a.is_check_resep='f') and a.resep is not null 
          --and date(a.diag_date)=date(now())";
  $count_resep = $base->dbGetOne($sql);
  if($count_resep>0) {
    $one = '<script type="text/javascript">
        function blinkColor()
        {
          document.getElementById("blink").style.background="red"
          setTimeout("setblinkColor()",500)
        }
        function setblinkColor()
        {
          document.getElementById("blink").style.background="green"
          setTimeout("blinkColor()",500)
        }
        
        $(function() { 
          blinkColor(); 
        });
        </script>';
    $one .= '<table id="blink" style="color:#fff;" align="right">
        <tr>
          <td>'.$base->getLang('Ada resep baru, tekan [Alt+Z] untuk menampilkan halaman resep.').'</td>
        </tr>
        </table>';
  } else $one = '';
  $tpl->assign('ONE', $one);
  $this->tpl = $tpl;
  }
  
  function sub_autoRefreshResep($base)
  {
    $tpl = $base->_get_tpl('one_var.html');
  
  $keystroke = $this->getInfoMachineKeys();
  
  $sql = "select COUNT(a.odid) from ops_diagnosa a 
      where (a.status_resep='f' and a.is_check_resep='f') and a.resep is not null 
          --and date(a.diag_date)=date(now())";
  $count_resep = $base->dbGetOne($sql);
  if($count_resep>0) { 
    //$one .= '<blink>'.$base->getLang('Ada resep baru, tekan [Alt+Z] untuk menampilkan halaman resep.').'</blink>';
    $one .= '&nbsp;&nbsp;&nbsp;<img id="img_resep" src="images/icons/resep_ip.png" style="cursor: pointer;" title="'.$base->getLang('Ada resep baru, tekan ['.$keystroke.'+9] untuk menampilkan halaman resep.').'"></img>';
  } else $one = '';
  echo $one;
  die;  
  }
  
  function sub_newDailyDose($base)/*{{{*/
  {
  $keystroke = $this->getInfoMachineKeys();
  
  $sql = "SELECT COUNT(no_resep) FROM transaksi_daily a
     JOIN transaksi_daily_d b ON (a.kode_trans=b.kode_trans)
      JOIN regpatient c ON (a.noreg_new=c.no_reg)
      JOIN mst_barang d ON (b.kode_brg=d.kode_brg) 
      LEFT JOIN note_patient n ON (a.kode_trans=n.kode_trans)
      WHERE c.is_discharged='f' AND n.is_closed='f' AND a.is_done='f'";

  $dosis = $base->dbGetOne($sql);
  if($dosis>0)
  {     
    $one .= '&nbsp;&nbsp;&nbsp;<img id="img_dose" src="images/icons/resep_op.png" style="cursor: pointer;" title="'.$base->getLang('Ada Resep pasien OP, tekan ['.$keystroke.'+3].').'"></img>';
  } else $one = '';
  echo $one;
  die;
  }/*}}}*/
  
  
  function sub_newResepIP($base)/*{{{*/
  {
//    if($_SESSION['userdata']->pid == 1) $base->db->debug = true;
  $keystroke = $this->getInfoMachineKeys();
  
  $sql = "SELECT COUNT(no_resep) FROM transaksi_daily a
      JOIN transaksi_daily_d b ON (a.kode_trans=b.kode_trans)
      JOIN regpatient c ON (a.noreg_new=c.no_reg)
      ---JOIN mst_barang d ON (b.kode_brg=d.kode_brg) 
      WHERE c.is_discharged='f' AND a.is_done='f' AND a.is_draft='f' AND a.type_data='1'";
            
    $sql = "SELECT a.kode_trans FROM transaksi_daily a
            JOIN transaksi_daily_d b ON (a.kode_trans=b.kode_trans)
            JOIN regpatient c ON (a.noreg_new=c.no_reg)
            LEFT JOIN (SELECT kode_trans_daily FROM transaksi 
                  WHERE kode_trans_daily>0 AND date(tanggal)=date(NOW())) d ON(a.kode_trans=d.kode_trans_daily)
            LEFT JOIN note_patient n ON (a.kode_trans=n.kode_trans)
            WHERE c.is_discharged='f' AND n.is_closed='f' AND (b.banyak*b.duration::integer) > b.telah_diberi::integer AND a.type_data IN ('1','3') AND a.is_done IS NOT TRUE AND b.status <> '2' AND a.is_draft IS NOT TRUE--AND d.kode_trans_daily ISNULL";

            
  $dosis = $base->dbGetOne($sql);
  if($dosis>0)
  {     
    $one .= '&nbsp;&nbsp;&nbsp;<img id="img_resepIP" src="images/icons/resep_ip.png" style="cursor: pointer;" title="'.$base->getLang('Ada Resep pasien rawat inap (IP), tekan ['.$keystroke.'+8].').'"></img>';
  } else $one = '';
  echo $one;
  die;
  }/*}}}*/
    
  
  function sub_newResepOP($base)/*{{{*/
  {
  $keystroke = $this->getInfoMachineKeys();
  //$base->db->debug=true;
  $sql = "SELECT COUNT(no_resep) FROM transaksi_daily a
            INNER JOIN regpatient c ON (a.noreg_new=c.no_reg)
      LEFT JOIN transaksi_daily_d b ON (a.kode_trans=b.kode_trans)
      LEFT JOIN mst_barang d ON (b.kode_brg=d.kode_brg) 
      WHERE a.is_done='f' AND c.is_discharged='f' AND a.is_draft='f' AND a.is_acknowledge='f' AND a.type_data='2' AND date(tanggal)=date(now())";
  //echo "<pre>$sql</pre>";
  $dosis = $base->dbGetOne($sql);
  if($dosis>0)
  {     
    $one .= '&nbsp;&nbsp;&nbsp;<img id="img_resepOP" src="images/icons/resep_op.png" style="cursor: pointer;" title="'.$base->getLang('Ada Resep pasien rawat jalan (OP), tekan ['.$keystroke.'+3].').'"></img>';
  } else $one = '';
  echo $one;
  die;
  }/*}}}*/
  
  function sub_autoRefreshTemplate($base) /*{{{*/
  {
    $tpl = $base->_get_tpl('one_var.html');
  
  $keystroke = $this->getInfoMachineKeys();
  
  $sql = "SELECT COUNT(no_resep) FROM transaksi_daily a
      JOIN transaksi_daily_d b ON (a.kode_trans=b.kode_trans)
      JOIN regpatient c ON (a.noreg_new=c.no_reg)
      JOIN mst_barang d ON (b.kode_brg=d.kode_brg) 
      WHERE c.is_discharged='f' AND is_template IS TRUE";
  $count_resep = $base->dbGetOne($sql);
  if($count_resep>0) { 
    //$one .= '<blink>'.$base->getLang('Ada resep baru, tekan [Alt+Z] untuk menampilkan halaman resep.').'</blink>';
    $one .= '&nbsp;&nbsp;&nbsp;<img id="img_template" src="images/icons/template_doctor.jpg" title="'.$base->getLang('Ada template obat baru, tekan [F12] untuk menampilkan halaman template.').'"></img>';
  } else $one = '';
  echo $one;
  die;  
  }/*}}}*/
  
  function getInfoMachineKeys()
  {
  //$keystroke = 'ALT';  
  if (stripos($_SERVER['HTTP_USER_AGENT'], 'win') !== FALSE)
  {
    $keystroke = 'ALT';
  } 
  else
  {
    $keystroke = 'CTRL';
  }
  
  return $keystroke;
  }
  
  function sub_tester($base)
  {
    $tpl = $base->_get_tpl('tester.html');
    $this->tpl = $tpl;
  }
  
  function sub_chooseRegPatient($base)
  {
    //if($_SESSION['userdata']->pid=='1') $base->db->debug =true;
    $tpl = $base->_get_tpl('transaksi_farmasi_regpatient_list.html');
  $tpl->defineDynamicBlock('row');
  $dolist = $this->get_var('dolist');
  $ada = $this->get_var('ada');
  $tipe_rawat = $this->get_var('tipe_rawat');
  $tr_asal = $this->get_var('tr_asal'); //add cv 3-11-14
  $today = date('Y-m-d');
  $dp = new dateparse;
  
  if($tipe_rawat=='ip') {
      $c1 = 'checked';
      $c2 = 'disabled';
      $c3 = 'disabled';
      $c4 = 'disabled';
  } elseif($tipe_rawat=='op') {
      $c1 = 'disabled';
      $c2 = 'checked';
      $c3 = 'disabled';
      $c4 = '';
  } elseif($tipe_rawat=='otc') {
      $c1 = 'disabled';
      $c2 = 'disabled';
      $c3 = 'checked';
      $c4 = '';
  } elseif($tipe_rawat=='all') {
      $c1 = 'disabled';
      $c2 = '';
      $c3 = '';
      $c4 = 'checked';
  } else {
      $c1 = '';
      $c2 = '';
      $c3 = '';
      $c4 = '';     
  }
  
  if($dolist) {
    $ada = 'iya';
    $tipe_rawat = $this->get_var('tipe_rawat');
    $norm = $this->get_var('norm');
    $no_reg = $this->get_var('no_reg');
    $name_real = $this->get_var('name_real');
        $dp = new dateparse;
    //$reg_date = $this->get_var('reg_date'); 
        $reg_date = $this->get_var('tgl_reg'); //edit icep, di link &reg_date itu jadi @_date, jadi ganti aja dengan tgl_reg    
    $addSql = "";
    if($tipe_rawat=='ip') {
      //$addSql .= " AND a.pid<>0";
      $addSql .= " AND a.pid<>0 AND a.bill_status <> 2 AND a.is_discharged=false AND a.is_inpatient='t'"; 
      //$addSql .= " AND a.is_discharged=false";
                $c1 = 'checked';
      $c2 = 'disabled';
      $c3 = 'disabled';
      $c4 = 'disabled';
    } elseif($tipe_rawat=='op') {
      $addSql .= " AND a.pid<>0 AND a.is_inpatient='f' AND a.is_discharged=false "; 
      $c1 = 'disabled';
      $c2 = 'checked';
      $c3 = 'disabled';
      $c4 = '';
    } elseif($tipe_rawat=='otc') {
      $addSql .= " AND a.is_discharged=false AND a.pid=0";
      $c1 = 'disabled';
      $c2 = 'disabled';
      $c3 = 'checked';
      $c4 = '';
    } elseif($tipe_rawat=='all') {
      //$addSql .= " AND a.is_discharged=true";
      $addSql .= " AND (CASE WHEN a.is_inpatient = 't' THEN a.bill_status <> 2 END) AND a.is_discharged=false";
      $c1 = 'disabled';
      $c2 = '';
      $c3 = '';
      $c4 = 'checked';
    } 
    //B : cv ,3-11-14
          elseif($tipe_rawat=='odc') {
      $addSql .= " AND a.is_discharged=false AND a.current_dept_nr=26";
      $c1 = ($tr_asal=='ip')? '' : 'disabled';
      $c2 = ($tr_asal=='op')? '' : 'disabled';
      $c3 = ($tr_asal=='otc')? '' : 'disabled';
      $c4 = 'disabled';
                $c5 = 'checked';
    } 
          //E : cv
        elseif($tipe_rawat=='all_today') {
      $mynow = date('d-m-Y');
      $addSql .= " AND DATE(a.reg_date) = '$mynow' AND (CASE WHEN a.is_inpatient = 't' THEN a.bill_status <> 2 END) AND a.is_discharged = false";
      $c1 = ($tr_asal == 'ip') ? '' : 'disabled';
      $c2 = ($tr_asal == 'op') ? '' : 'disabled';
      $c3 = ($tr_asal == 'otc') ? '' : 'disabled';
      $c4 = ($tr_asal == 'all') ? '' : 'disabled';
      $c5 = ($tr_asal == 'odc') ? '' : 'disabled';
        $c6 = 'checked';
    } 
    else {
      $addSql .= " AND (CASE WHEN a.is_inpatient = 't' THEN a.bill_status <> 2 END) AND a.is_discharged=false";
      $c1 = '';
      $c2 = '';
      $c3 = '';
      $c4 = '';     
    }

    if ($tr_asal == 'ip')
      $addSql .= " AND is_inpatient IS TRUE";
    elseif ($tr_asal == 'op')
      $addSql .= " AND is_inpatient IS FALSE AND a.pid <> 0";
    elseif ($tr_asal == 'otc')
      $addSql .= " AND is_inpatient IS FALSE AND a.pid = 0";
    elseif ($tr_asal == 'odc')
      $addSql .= " AND is_inpatient IS FALSE AND a.current_dept_nr = 26";

    $pid = preg_replace("/\D/","",$norm);

    $addSql .= (empty($pid))?"":" AND a.pid='{$pid}'";
    $addSql .= (empty($no_reg))?"":" AND a.no_reg='{$no_reg}'";
    $addSql .= (empty($name_real))?"":" AND UPPER (b.name_real) LIKE '%".strtoupper($name_real)."%'";
    $addSql .= (empty($reg_date))?"":" AND DATE(b.date_birth) = DATE('{$reg_date}')";   
    
    /*$sql = "SELECT a.pid, a.no_reg, b.date_birth, b.name_real, b.addr_str, b.sex, c.name_short, a.is_inpatient, a.current_bed_nr as hbid 
            , b.ph_nr1, a.ifirm_id, a.doctor_id as dr_id, a.reg_date,a.regpid,c.did 
        FROM regpatient a, person b, department c 
        WHERE a.pid=b.pid AND c.did=a.current_dept_nr 
          $addSql 
        ORDER BY b.name_real,a.reg_date DESC";*/
    $sql = "SELECT a.pid, a.no_reg, b.date_birth, b.name_real, b.addr_str, b.sex, c.name_short, a.is_inpatient, a.current_bed_nr as hbid 
            , b.ph_nr1, a.ifirm_id, a.doctor_id as dr_id, a.reg_date,a.regpid,c.did,d.ifirm_name 
                        , AGE(b.date_birth) AS usia
						, (SELECT array_to_string(array_agg(y.ifirm_name), '<br>')
							FROM regpatient_insurance x, insurance_firm y
							WHERE x.ifirm_id = y.ifirm_id AND x.regpid = a.regpid) AS penjamin_cob -- TID 130555 penjamin_cob
							,a.no_sep
        FROM regpatient a
        JOIN person b ON (a.pid=b.pid)
        JOIN department c ON (c.did=a.current_dept_nr) 
        LEFT JOIN insurance_firm d ON (d.ifirm_id=a.ifirm_id)
        WHERE 1=1 $addSql 
        ORDER BY b.name_real,a.reg_date DESC";
    //echo '<pre>'.$sql.'</pre>';
    $p = new TeraNavbar($base,'row');   
    $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
    $l = "";
    $links = $p->getlinks("all", "on");
    for ($y = 0; $y < count($links); $y++)
      $l .= $links[$y] . "&nbsp;&nbsp;";
    $tpl->assign('PREVNEXT',$l);
    
    $row = $this->get_var('row',0);
    $no = ($row*$base->kcfg['maxnum']) + 1;
    if(!$rs->EOF) while(!$rs->EOF) {
      if($rs->fields['is_inpatient']=='t') {
        $sqd = "SELECT class_name || ' ' || bed_prefix FROM vhotel_bed WHERE hbid=".$rs->fields['hbid'];        
        $vdept = $base->dbGetOne($sqd);
        $hcid = $base->dbGetOne("SELECT hcid FROM vhotel_bed WHERE hbid=".$rs->fields['hbid']);
        $asal = $base->getLang('Rawat Inap');
        //$gudang = $base->dbGetOne("SELECT setup_value FROM global_setup WHERE setup_name='gudang_ip'");
      } else {
        //$gudang = $base->dbGetOne("SELECT setup_value FROM global_setup WHERE setup_name='gudang_op'");
        $hcid = 0; // karena rawat jalan
        //$hcid = $base->dbGetOne("SELECT hcid FROM vhotel_bed WHERE hbid=".$rs->fields['hbid']);
        $vdept = $rs->fields['name_short'];
        $asal = $base->getLang('Rawat Jalan');
      }
      
      //gudang jadi per penjamin::OMNI roh
      if($rs->fields['ifirm_id']){
        $gudang = $base->dbGetOne("SELECT kode_gk FROM insurance_firm WHERE ifirm_id = ".$rs->fields['ifirm_id']);
        if(!$gudang) $gudang = 0;
      }else{
        $gudang = 225; //hardcode ke farmasi sentral reguler
      }

      if($rs->fields['ifirm_id']==0 || $rs->fields['ifirm_id']=='') 
      {
        $tipe = 'PASIEN UMUM';
        $ifirm_name = '';
      }
      else {
        $tipe = 'PASIEN PERUSAHAAN';
        $ifirm_name = $this->get_firm_name($base,$rs->fields['ifirm_id']);
      }
      
      $dr_luar = $this->_get_doctor_name($base, $rs->fields['dr_id']);
      
            //konversi age default dari postgre
            $konversi_age = str_replace('mons',$base->getlang('bulan'),$rs->fields['usia']);
            $konversi_age = str_replace('years',$base->getlang('tahun'),$konversi_age);
            $konversi_age = str_replace('days',$base->getlang('hari'),$konversi_age);
        
            $konversi_age = str_replace('mon',$base->getlang('bulan'),$konversi_age);
            $konversi_age = str_replace('year',$base->getlang('tahun'),$konversi_age);
            $konversi_age = str_replace('day',$base->getlang('hari'),$konversi_age);
    
      $tpl->assignDynamic('row', array(
        'selected'  =>  $no==1?' selected="1"' : '',
        'vno'   =>  $no++,
        'vnorm'   =>  $this->get_medical_record_id($rs->fields['pid']),
        'vno_reg' =>  $rs->fields['no_reg'],
        'vno_telp'  =>  $rs->fields['ph_nr1'],
        'vasal'   =>  $asal,
        'vtipe'   =>  $tipe,
        'vpenjamin' =>  $ifirm_name,
				'vno_sep' => $rs->fields['no_sep'],
        'vpenjamin_cob' => $rs->fields['penjamin_cob'], // TID 130555 penjamin_cob
        'vdr_id'  =>  $rs->fields['dr_id'],
        'vdr_luar'  =>  $dr_luar,
        'vtgllahir' =>  $dp->dbtstamp2string($rs->fields['date_birth']),
        'vdept'   =>  $vdept,
        'vnamapasien' =>  $rs->fields['name_real'],
        'vdokter' =>  $this->_get_doctor_name($base,$rs->fields['dr_id']),
        'vsex'    =>  $rs->fields['sex']=='m'?'male':'female',
        'vregpid' =>  $rs->fields['regpid'],
        'vifirmid' => $rs->fields['ifirm_id'],
        'vhcid' => $hcid,
        'vpid'  => $rs->fields['pid'],
        'vgudang' => $gudang,
        'vpenjamin' => $rs->fields['ifirm_name'],
                //add icep 260813
                'vjk'      => ($rs->fields['sex']=='f')? 'Perempuan' : 'Laki-laki',
                'vdatebirth'=> $dp->isodate2stringina($rs->fields['date_birth']),
                'vusia'     => $konversi_age,
      ));
      
      $tpl->parseConcatDynamic('row');
      $rs->moveNext();
    } else $tpl->assign('row', '<tr><td colspan="7">'.$base->getLang('Tidak ada data').'</td></tr>'); 
  } else $tpl->assign(array(
        'row'   => '<tr><td colspoan="7">&nbsp;</td></tr>',
        'PREVNEXT'  =>  '',
      ));
      
  $tpl->assign(array(
    'title'     =>  $base->getLang('Daftar Pasien Registrasi'),   
    'Tipe Rawat'  =>  $base->getLang('Tipe Rawat'),
    'No. RM'    =>  $base->getLang('No. RM'),
    'No. Reg'   =>  $base->getLang('No. Reg'),
    'Dept'      =>  $base->getLang('Departemen'),
    'Nama Pasien' =>  $base->getLang('Nama Pasien'),
    'Tgl Lahir'   =>  $base->getLang('Tgl Lahir'),
    'CARI'      =>  $base->getLang('CARI'),
    'Nama Dokter' =>  $base->getLang('Nama Dokter'),
    'Nama Penjamin' =>  $base->getLang('Nama Penjamin'),
    'Karakter minimal 3 huruf'  =>  $base->getLang('Karakter minimal 3 huruf'),
    'ada'     =>  $ada,
    'mod'     =>  $this->get_var('mod'),
    'cmd'     =>  $this->get_var('cmd'),
    'c1'      =>  $c1,
    'c2'      =>  $c2,
    'c3'      =>  $c3,
    'c4'      =>  $c4,    
    'vnorm'     =>  $norm,
    'vno_reg'   =>  $no_reg,
    'vname_real'  =>  $name_real,
    //'vreg_date'   =>  $reg_date,
          'vtgl_reg'    =>  $reg_date, //edit icep
    'c5'      =>  $c5,//add cv 3-11-14
    'c6'      =>  $c6,//add cv 3-11-14
          'tr_asal'   =>  $tr_asal,//add cv 3-11-14
    'sid'     =>  MYSID
  ));
  
    $this->tpl = $tpl;
  }
  
  function sub_chooseEmployee($base)
  {
    $tpl = $base->_get_tpl('transaksi_farmasi_employee_list.html');
  $tpl->defineDynamicBlock('row');
  $dolist = $this->get_var('dolist');
  $ada = $this->get_var('ada');
  $dp = new dateparse;
  
  if($dolist) {
    $ada = 'iya';
    $name_real = $this->get_var('name_real');
    $addSql .= (empty($name_real))?"":" AND UPPER(b.name_real) LIKE '%".strtoupper($name_real)."%'";
    
    $sql = "SELECT b.pid, to_char(b.date_birth, 'DD-MM-YYYY') as date_birth, b.name_real, b.addr_str, b.sex, b.ph_nr1 
        FROM person b
        WHERE b.pid<0 $addSql 
        ORDER BY UPPER(b.name_real)";
    #echo '<pre>'.$sql.'</pre>';
    $p = new TeraNavbar($base,'row');
    #$p->show_page_num = false;   
    $rs = $p->Execute($sql,$base->kcfg['maxnum'],15);
    $l = "";
    $links = $p->getlinks("all", "on");
    for ($y = 0; $y < count($links); $y++)
      $l .= $links[$y] . "&nbsp;&nbsp;";
    $tpl->assign('PREVNEXT',$l);
    
    $row = $this->get_var('row',0);
    $no = ($row*$base->kcfg['maxnum']) + 1;
    if(!$rs->EOF) while(!$rs->EOF) {
      $tpl->assignDynamic('row', array(
        'selected'    =>  $no==1?' selected="1"' : '',
        'vno'     =>  $no++,
        'vnamapasien' =>  $rs->fields['name_real'],
        'vsex'      =>  $rs->fields['sex']=='m'?'male':'female',
        'vno_telp'    =>  $rs->fields['ph_nr1'],
        'vnorm'     =>  $rs->fields['pid'],
        'vdate_birth'     =>  $rs->fields['date_birth'],
      ));
      
      $tpl->parseConcatDynamic('row');
      $rs->moveNext();
    } else $tpl->assign('row', $base->getLang('Tidak ada data'));   
  } else $tpl->assign(array(
        'row'   => $base->getLang('Tidak ada data'),
        'PREVNEXT'  =>  '',
      ));
      
  $tpl->assign(array(
    'title'     =>  $base->getLang('Daftar Karyawan'),    
    'No. RM'    =>  $base->getLang('No. RM'),
    'Nama Karyawan' =>  $base->getLang('Nama Karyawan'),
    'Tgl Lahir'   =>  $base->getLang('Tgl Lahir'),
    'CARI'      =>  $base->getLang('CARI'),
    'Alamat Pasien' =>  $base->getLang('Alamat Pasien'),
    'mod'     =>  $this->get_var('mod'),
    'cmd'     =>  $this->get_var('cmd'),
    'vnorm'     =>  $norm,
    'ada'     =>  $ada,
    'vname_real'  =>  $name_real,
    'sid'     =>  MYSID
  ));
  
    $this->tpl = $tpl;
  }
  
  function sub_chooseDoctor($base)
  {
    $tpl = $base->_get_tpl('transaksi_farmasi_doctor_list.html');
  $tpl->defineDynamicBlock('row');
  $dolist = $this->get_var('dolist');
  $ada = $this->get_var('ada');
  $dp = new dateparse;
  
  if($dolist) {
    $ada = 'iya';
    $name_real = $this->get_var('name_real');
    $addSql .= (empty($name_real))?"":" AND UPPER(nama) LIKE '%".strtoupper($name_real)."%'";
    
    $sql = "Select * from list_dokter where is_dead='f' $addSql ORDER BY UPPER(nama)";
    #echo '<pre>'.$sql.'</pre>';
    $p = new TeraNavbar($base,'row');
    #$p->show_page_num = false;   
    $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
    $l = "";
    $links = $p->getlinks("all", "on");
    for ($y = 0; $y < count($links); $y++)
      $l .= $links[$y] . "&nbsp;&nbsp;";
    $tpl->assign('PREVNEXT',$l);
    
    $row = $this->get_var('row',0);
    $no = ($row*$base->kcfg['maxnum']) + 1;
    if(!$rs->EOF) while(!$rs->EOF) {
      $tpl->assignDynamic('row', array(
        'selected'    =>  $no==1?' selected="1"' : '',
        'vno'     =>  $no++,
        'vdr_id'    =>  $rs->fields['pid'],
        'vnamapasien' =>  $rs->fields['nama'],
      ));
      
      $tpl->parseConcatDynamic('row');
      $rs->moveNext();
    } else $tpl->assign('row', $base->getLang('Tidak ada data'));   
  } else $tpl->assign(array(
        'row'   => '',
        'PREVNEXT'  =>  '',
      ));
      
  $tpl->assign(array(
    'title'     =>  $base->getLang('Daftar Dokter'),    
    'No. RM'    =>  $base->getLang('No. RM'),
    'Nama Dokter' =>  $base->getLang('Nama Dokter'),
    'Tgl Lahir'   =>  $base->getLang('Tgl Lahir'),
    'CARI'      =>  $base->getLang('CARI'),
    'Alamat Pasien' =>  $base->getLang('Alamat Pasien'),
    'mod'     =>  $this->get_var('mod'),
    'cmd'     =>  $this->get_var('cmd'),
    'vnorm'     =>  $norm,
    'vname_real'  =>  $name_real,
    'ada'     =>  $ada,
    'sid'     =>  MYSID   
  ));
  
    $this->tpl = $tpl;
  }
  
  function sub_chooseMedicine($base)
  {
   // if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

    $tpl = $base->_get_tpl('transaksi_farmasi_medicine_list.html');
    $tpl->defineDynamicBlock('row');
    $dolist = $this->get_var('dolist');
    $nama_item = $this->get_var('nama_item');
    $nama_racikan = $this->get_var('nama_racikan');
    $ada = $this->get_var('ada');
    $rid = $this->get_var('rid');
    $realid = $this->get_var('realid');
    $racik = $this->get_var('racik');   
    $parentId = $this->get_var('parentid');
    $asal = strtolower($this->get_var('asal'));
    $jamin = $this->get_var('jamin');
    $tuslah = $this->get_var('tuslah');
    $tanggal = date('Y-m-d');
    $dept = $this->get_var('dept');
    $firm_id = $this->get_var('firm_id');
    $hcid = $this->get_var('hcid');
    $rm_peg = @intval($this->get_var('rm_peg'));
    $regpid = $this->get_var('regpid');
    #$mjpid = $this->get_var('fgid_jp',0);
    #$fgid_jp = $base->dbGetOne("SELECT fgid FROM mst_jenis_pasien WHERE mjpid = $mjpid");
    if($regpid=='') $regpid = $base->dbgetone("SELECT regpid FROM regpatient WHERE no_reg = '".$no_reg."'");
    
    if($asal=='otc')
      $periode_date = 'now()';
    else
      $periode_date = $this->_get_tanggal_periode_tarif($base,$regpid,'now()'); 
      
    if($dept=='') 
          {
              echo "<script>
                    alert('Departemen/Gudang pengeluaran barang belum dipilih !');
                    window.close();
                 </script>";
          }
  
    if($this->get_var('mode')=='edit_resep' && $this->get_var('md')=='edit_resep')
    {   
      $kode_trans = $this->get_var('kode');
      
      // check dulu apa sudah di confirmed bill ?
      $r = $base->dbGetOne("SELECT kode_trans_d FROM transaksi_d WHERE kode_trans=$kode_trans");
      
      $bill_id = ($r!='')?$r:0;
      
      $is_confirmed = $base->dbGetOne("SELECT bpid FROM bill_patient_row WHERE bphid=16 AND bill_id=$bill_id");   
      if($is_confirmed!='')
      {
        //$url = $_SERVER['HTTP_REFERER'];         
        /*$tpl->assign('ONE','<script>alert(\'You Cannot Delete Confirmed Bill\');window.location.replace(\'?mod=resep_pasien&cmd=transaksi_apotek&info=clear&'.MYSID.'\');</script>');       */
        echo '<script>alert(\'You Cannot Add Item Confirmed Bill\');window.close();</script>';
        die;
      }
    }
    
    
    if($dolist=='t') 
    { 
      $addsql = '';
      if(($asal=='rawat inap' || $asal=='rawat jalan'))
      {
           if($hcid==''){
               echo '<script>alert(\'hcid nya kodong, silahkan di cek lagi !\');window.close();</script>';
             die;
          }
           if ($firm_id!=0)
                    $fgid = $base->dbGetOne("SELECT fgid FROM insurance_firm WHERE ifirm_id=$firm_id");
                else
                    $fgid=-1;

        $hcid     = $this->get_patient_default_hcid($base, $regpid); //NEW REY : biar baca kondisi juga kalo ada kelas bayi ikut tarif ibu 
          
        $addsql = ",(SELECT selling FROM mst_harga_perusahaan dd 
                WHERE (dd.kode_brg=a.kode_brg AND dd.fgid=$fgid AND dd.hcid=$hcid) AND dd.periode_start <= '".$periode_date."'
                  AND selling > 0 AND is_active = 't'
                ORDER BY dd.periode_start DESC
                LIMIT 1) AS harga_khusus";
      }
      else
      {
        $hcid = 0;
      }
      
      
      $filter = " AND (UPPER(c.kode_brg) LIKE '%".strtoupper($nama_item)."%' OR UPPER(c.nama_brg) LIKE '%".strtoupper($nama_item)."%' OR UPPER(c.komposisi) LIKE '%".strtoupper($nama_item)."%') ";
      
      if(is_numeric($nama_item))
      {
        $filter = " AND c.mbid=$nama_item";
      }
  
      if($asal=='otc' && $rm_peg!='') // untuk pasien OTC dan rm_peg nya harus ada masuk kondisi
      { 
        //check fgid pegawai
        $fgid_karyawan = $base->dbgetone("SELECT fgid FROM firm_group a, configs_rs b WHERE UPPER(TRIM(a.fgname)) = UPPER(TRIM(b.data)) AND b.confname='fgid_employe' ");
        $fgid_peg = $base->dbgetone("SELECT fgid FROM person WHERE pid = ".$rm_peg);
        if($fgid_peg > 0){
          #$fgid = ($fgid_jp == '') ? $fgid_peg : $fgid_jp;
          $fgid = $fgid_peg;
          $addsql = ",(SELECT selling FROM mst_harga_perusahaan dd 
                  WHERE (dd.kode_brg=a.kode_brg AND dd.fgid=$fgid AND dd.hcid=0) AND dd.periode_start <= '".$periode_date."' 
                      AND selling > 0 AND is_active = 't'
                  ORDER BY dd.periode_start DESC
                  LIMIT 1) AS harga_khusus";
        } else if (intval($fgid_karyawan) > 0) {          
          $fgid = ($fgid_jp == '') ? $fgid_karyawan : $fgid_jp;
          $fgid = $fgid_karyawan;
          $addsql = ",(SELECT selling FROM mst_harga_perusahaan dd 
                  WHERE (dd.kode_brg=a.kode_brg AND dd.fgid=$fgid AND dd.hcid=0) AND dd.periode_start <= '".$periode_date."' 
                      AND selling > 0 AND is_active = 't'
                  ORDER BY dd.periode_start DESC
                  LIMIT 1) AS harga_khusus";
        }
      }
      // harga standar

      $add_harga_kelas ="";
      if($asal=='rawat inap' && $firm_id!=0)
      {
        $fgid = $base->dbGetOne("SELECT fgid FROM insurance_firm WHERE ifirm_id=$firm_id");
        $addsql = ",(SELECT selling FROM mst_harga_perusahaan dd 
                WHERE (dd.kode_brg=a.kode_brg AND dd.fgid=$fgid AND dd.hcid=$hcid) AND dd.periode_start <= '".$periode_date."'
                  AND selling > 0 AND is_active = 't'
                ORDER BY dd.periode_start DESC
                LIMIT 1) AS harga_khusus";
      }

      if ($asal=='otc' && $firm_id!=0){
        $fgid = $base->dbGetOne("SELECT fgid FROM insurance_firm WHERE ifirm_id=$firm_id");
        $addsql = ",(SELECT selling FROM mst_harga_perusahaan dd 
                WHERE (dd.kode_brg=a.kode_brg AND dd.fgid=$fgid AND dd.hcid=0) AND dd.periode_start <= '".$periode_date."' 
                  AND selling > 0 AND is_active = 't'
                ORDER BY dd.periode_start DESC
                LIMIT 1) AS harga_khusus";
      }

      /*if ($asal=='otc') // untuk pasien OTC, fgidnya sesuai fgid_jp
        if ($fgid < 0 || $fgid == '')
          $fgid = $fgid_jp;*/

      if($fgid < 0 || $fgid=='')
      {
        $fgid = 1;
      }   

      $firm_bpjs           = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs'");
      $ifirm_bpjstk        = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjstk'");
      $ifirm_obat_bpjs     = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_obat_bpjs'");
      $ifirm_obat_penjamin = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_obat_penjamin'");

      $arr_bpjs     = explode(',', $ifirm_obat_bpjs);
      $arr_bpjstk   = explode(',', $ifirm_bpjstk);
      $arr_penjamin = explode(',', $ifirm_obat_penjamin);

      $jenisPasien = " AND c.p_umum IS TRUE";

      if ($firm_id) {
        $filter .= " AND (jenis_penjamin IS NULL OR jenis_penjamin = 'umum' OR jenis_penjamin = '')";

        if (in_array($firm_id, $arr_bpjs)) {
          $jenisPasien = " AND c.p_bpjs IS TRUE";
        }elseif (in_array($firm_id, $arr_bpjstk)) {
            $jenisPasien = " AND (c.p_umum IS TRUE AND UPPER(d.lokasi) = 'FORNAS')";
        }elseif (in_array($firm_id, $arr_penjamin)) {
          $jenisPasien = "";
        }
      }

      $filter .= " AND (c.kel_brg <> 'OBAT' OR (c.kel_brg = 'OBAT' $jenisPasien))";
            
      if($this->get_var('all_item')!='yes') $having =" HAVING SUM(a.vol*b.isikecil) <> 0";

	$sql = "SELECT a.kode_brg, c.nama_brg, c.kode_satuan,SUM(a.vol*b.isikecil) AS volume_sisa, c.satuan_dosis , c.komposisi
              FROM inventory_daily a
                  JOIN barang_satuan b ON (a.kode_brg=b.kode_brg AND a.kode_satuan=b.kode_satuan)
                  JOIN mst_barang c ON (c.kode_brg=a.kode_brg)
                  LEFT JOIN mst_lokasi d ON c.kode_lokasi = d.kode_lokasi
              WHERE a.kode_brg IS NOT NULL AND a.kode_gk IS NOT NULL AND a.vol IS NOT NULL
                  AND a.reff_date IS NOT NULL AND a.kode_satuan IS NOT NULL AND c.kode_brg=a.kode_brg
                  $filter
                  AND a.kode_gk=$dept
                  AND DATE(a.reff_date) > '$tanggal'
                  AND DATE(a.trans_date) <= '$tanggal' AND c.is_logistik='f'
                  AND c.is_aktif='t'
              GROUP BY a.kode_brg, c.nama_brg, c.kode_satuan, c.satuan_dosis, c.komposisi
              {$having}
              ORDER BY a.kode_brg,c.nama_brg";


      if(!empty($this->P))  
                $arr=$this->P;
            else if(!empty($this->Q)) 
                $arr=$this->Q;
                
            // add---------------
            $p = new TeraNavbar($base,'row');

            $p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...
            $base->kcfg['maxnum'] = 15;

            if ($this->get_var('xls') == 'yes')
            {
              $rs = $base->dbquery($sql); //ngga ada paging
            }
            else
            {
              $rs = $p->Execute($sql,($base->kcfg['maxnum']),($base->kcfg['maxnum']));
            }
        
            $l= "";
            $links = $p->getlinks("all","on");
            if(count($links) > 0)
            {
              for ($y = 0; $y < count($links); $y++)
              {
                $l .= $links[$y] ."&nbsp;&nbsp;"; 
              }
              $tpl->assign('PREVNEXT',$l);
            }
            else
            {
              $tpl->assign('PREVNEXT','');
            }
      
      $row = $this->get_var('row',0);
      $no = ($row*$base->kcfg['maxnum']) + 1;
      if(!$rs->EOF) while(!$rs->EOF) 
      {
        $ada = 'iya';
        
        //$harga = ($rs->fields['harga_kelas']=='' OR $rs->fields['harga_kelas']=='0')?$this->format_money($base,$rs->fields['harga_std']):$this->format_money($base,$rs->fields['harga_kelas']);       

				$sqlHarga ="SELECT selling FROM mst_harga_perusahaan dd 
										 WHERE dd.kode_brg='".$rs->fields['kode_brg']."' AND dd.fgid=".$fgid." AND dd.hcid=".$hcid."  
											AND dd.periode_start <= '".$periode_date."' AND selling > 0 AND is_active = 't'
										 ORDER BY dd.periode_start DESC
										 LIMIT 1";
				$harga = $base->dbgetone($sqlHarga);

        #if($asal=='rawat inap' AND $firm_id!=0)
        if(($asal=='rawat inap' || $asal=='rawat jalan' || $asal=='otc'))
        {
          //$harga_prsh = $this->format_money($base,$rs->fields['harga_khusus']);
          
					if($fgid > 1)
					{
						$sqlHargaStd ="SELECT selling FROM mst_harga_perusahaan dd 
												 WHERE dd.kode_brg='".$rs->fields['kode_brg']."' AND dd.fgid=1 AND dd.hcid=".$hcid."  
													AND dd.periode_start <= '".$periode_date."' AND selling > 0 AND is_active = 't'
												 ORDER BY dd.periode_start DESC
												 LIMIT 1";
						$harga_std = $base->dbgetone($sqlHargaStd);						
					}
					else
						$harga_std = 0;	

          $harga = $this->format_money($base,$harga);
					$harga_std = $this->format_money($base,$harga_std);
        }
        
                if($parentId!='') $list_satuan = ($rs->fields['satuan_dosis']!='')?$rs->fields['kode_satuan'].' '.$rs->fields['satuan_dosis']:$rs->fields['kode_satuan'];
                
                else $list_satuan = $rs->fields['kode_satuan'];
             
        $satuan = explode(' ',$list_satuan);

        $sat = array();
        for($i=0;$i<count($satuan);$i++)
        {
           $data = explode(':', $satuan[$i]);
           $sat[$data[0]][] = $data[1];
        }
        
        $kode_satuan = json_encode($sat);
        
        $tpl->assignDynamic('row', array(
          'selected'    => $no==1?' selected="1"' : '',
          'vno'     => $no++,
          'kode_brg'    => $rs->fields['kode_brg'],
          'vitem'     => $rs->fields['kode_brg'].'-'.$rs->fields['nama_brg'],
	  'zat_aktif' => $rs->fields['komposisi'],
          'vstok'     => $rs->fields['volume_sisa'],
          'sat'     => $rs->fields['kode_satuan'],
          'harga'     => $harga,
          'harga_std'  => $harga_std,
          // BG-247618-perbaikan_acuan_tarif_obat/alkes_untuk_kelas_ditempati_dan_titipan[AI] START
          // harga perusahaan (penjamin + kelas efektif) untuk hidden harga2, dipakai saat checkbox Di Jamin dicentang
          'harga_prsh'  => $harga,
          // BG-247618-perbaikan_acuan_tarif_obat/alkes_untuk_kelas_ditempati_dan_titipan[AI] END
          'stok_akhir'  => $rs->fields['stok_akhir'],
          'reff_date'     => $rs->fields['reff_date'],
          'kode_satuan'   => $rs->fields['kode_satuan'],
                    'list_satuan'   => $kode_satuan,
        ));
        
        $tpl->parseConcatDynamic('row');
        $rs->moveNext();
      } else 
        $tpl->assign(array(
          'row' =>  '<tr><td colspan="4">'.$base->getLang('Tidak ada data')."</td></tr>",
          'PREVNEXT'  =>  '',
        ));
    } else {
      $tpl->assign(array(
        'row' =>  '<tr><td colspan="4">'.$base->getLang('Tidak ada data')."</td></tr>",
        'PREVNEXT'  =>  '',
      ));
    }
  
    //$r = explode('-',$rid);
    //$new_rid = "$r[0]-$r[1]"; 
    //$rid = $new_rid.'-'.($r[2]+1);  
    
    if ($regpid != '' ) {
      $sql_pasien = " SELECT (CASE WHEN a.pid=0 THEN a.nama_bebas ELSE get_name(a.pid) END) nama,
                      a.pid, a.no_reg, b.weight, b.ket_alergi, b.obt_alergi,b.alergi
                  FROM regpatient a LEFT JOIN general b ON (a.regpid=b.regpid)
                  WHERE a.regpid=$regpid";
      $rs_person = $base->dbQuery($sql_pasien);
      
      $tpl->assign(array(
        'VNORM' => $this->get_medical_record_id($rs_person->fields['pid']),
        'VNAMA' => $rs_person->fields['nama'],
        'VNNO_REG'  => $rs_person->fields['no_reg'],
        'VBB' => ($rs_person->fields['weight'] !='' ) ? $rs_person->fields['weight'] . ' Gram' : '',
        'VALERGI' => ($rs_person->fields['alergi'] =='t') ? nl2br('<b>Ada Alergi</b>.<br>' . $rs_person->fields['ket_alergi']) : 'Tidak ada alergi',
        'VOBAT_ALERGI'  => nl2br($rs_person->fields['obt_alergi']),
      ));
    } else {
      $tpl->assign(array(
        'VNORM' => '',
        'VNAMA' => '',
        'VNNO_REG'  => '',
        'VBB' => '',
        'VALERGI' => '',
        'VOBAT_ALERGI'  => '',
      ));
    }

    $sql_cb = "SELECT tipe_racikan, tipe_racikan FROM mst_tipe_racikan ORDER BY mtrid";   
    $rs_cb = $base->dbquery($sql_cb);     
    $cmbtiperacikan = $rs_cb->getmenu2('tipe_racikan','',true,false,0,'class="textbox" id="tipe_racikan"');
    
    $tpl->assign(array(
      'CMBTIPERACIKAN' => $cmbtiperacikan,
      'title'   =>  $base->getLang('Cari Data Obat'),
      'Cari Item' =>  $base->getLang('Cari Item'),
      'RACIKAN' =>  $base->getLang('RACIKAN'),
      'CARI'    =>  $base->getLang('CARI'),     
      'Nama Item' =>  $base->getLang('Nama Item'),
      'Stok Available' => $base->getLang('Stok Available'),
      'Jumlah'  =>  $base->getLang('Jumlah'),
      'Satuan'  =>  $base->getLang('Satuan'),
      'Harga'   =>  $base->getLang('Harga Standar'),
      'Harga2'  =>  $base->getLang('Harga Perusahaan'),
      'Disc'    =>  $base->getLang('Disc'),
      'Tuslah/Embalase' =>  $base->getLang('Tuslah/Embalase'),
      'Signa' =>  $base->getLang('Signa'),
      'Signa Tambahan' => $base->getLang('Signa Tambahan'),
      'Dosis'     =>  $base->getLang('Dosis'),
      'Peringatan'  =>  $base->getLang('Peringatan'),
      'Jaminan'   =>  $base->getLang('Jaminan'),
      'Karakter minimal 3 huruf'  =>  $base->getLang('Karakter minimal 3 huruf'),   
      'mod' =>  $this->get_var('mod'),
      'cmd' =>  $this->get_var('cmd'),
      'vnama_item' => $nama_item,
      'vnama_racikan' =>  $nama_racikan,
      'ada' =>  $ada,
      'rid' =>  $rid,
      'realid'  =>  $realid,
      'asal'  =>  $asal,
      'jamin' =>  $jamin,   
      'racik' =>  $racik,
      'parentid'  => $parentId,
      'sid'     =>  MYSID,
      'SID'     =>  MYSID,
      'tuslah' => $tuslah,
      'dept' => $dept,
      'Departemen' => $base->getLang('Departemen'),
      'mode' => $this->get_var('mode'),
      'vkode_trans' => $this->get_var('kode'),
      'vkode_trans_daily' => $this->get_var('kode_trans_daily'),
      'vgltid' => $this->get_var('gltid'),
      'vifirmid' => $this->get_var('firm_id'),
      'vhcid' => $this->get_var('hcid'),
      'vgudang' => $this->get_var('gudang'),
      'rawat inap' => $base->getLang('rawat inap'),
      'rawat jalan' => $base->getLang('rawat jalan'),
      'otc' => $base->getLang('otc'),
      'vrm_peg' => $rm_peg,
      'regpid'  => $regpid,   
      'DISP'  => ($asal=='otc') ? " display:none;" : "",
      'VFGID_JP'  => $mjpid,
    )); 
    $this->tpl = $tpl;
  }
  
  function sub_chooseDailyDose($base)
  {
  //   	  if($_SESSION['userdata']->pid=='1')$base->db->debug =true;
  $tpl = $base->_get_tpl('transaksi_farmasi_daily_dose_list.html');
  $tpl->defineDynamicBlock('row');
  //$no_reg = $this->get_var('no_reg');
  
  $start_date  = $this->get_var('start_date',date('d-m-Y'));
  $end_date    = $this->get_var('end_date',date('d-m-Y'));
  $norek       = $this->get_var('norek');
  $nama_dr     = $this->get_var('nama_dokter');
  $nama_pasien = $this->get_var('nama_pasien');
  $no_resep    = $this->get_var('no_resep');
  $type_data   = $this->get_var('type_data'); 
  $deptnya = $this->get_var('deptnya');
  $gudangnya = $this->get_var('gudangnya');
  $ifirmnya = $this->get_var('ifirmnya'); 
  $norm 			 = $this->get_var('norm');
  $pid_search  = intval(preg_replace('/\D/', '', $norm));
  $tgk = $this->get_var('tgk', '', 'txt');

    $tpl->assign(array(
          'VTYPE_DATA'=> $type_data
    ));
    
  //if($this->get_var('dolist')=='t')
  //{
    $addsql = '';
    if($start_date!='' && $end_date!='')
    {
      $addsql .= " AND DATE(a.tanggal) BETWEEN date('$start_date') AND date('$end_date')";
    }

    if(!empty($pid_search))
    {
      $addsql .= " AND c.pid = '{$pid_search}'";
    }
    
    if($norek!='')
    {
      $addsql .= " AND c.no_reg='".str_replace("'","''",$norek)."'";
    }
    
    if($nama_dr!='')
    {
      $addsql .= " AND lower(e.name_real) LIKE '%".str_replace("'","''",$nama_dr)."%'";
    }
    
    if($nama_pasien!='')
    {
      $addsql .= " AND lower(a.nama_pasien) ILIKE '%".str_replace("'","''",$nama_pasien)."%'";
    }
    
    if($no_resep!='')
    {
      $addsql .= " AND a.no_resep LIKE '%".str_replace("'","''",$no_resep)."%'";
    }
        
		if($gudangnya!='')
    {
      $addsql .= " AND a.kode_gk = ".$gudangnya;
    }

		if($deptnya!='')
    {
      $addsql .= " AND c.current_dept_nr = ".$deptnya;
    }

		 if($ifirmnya!='')
    {
			if($ifirmnya == -1){
      	$addsql .= " AND c.ifirm_id IS NULL";
			}else{
				$addsql .= " AND c.ifirm_id = ".$ifirmnya;
			}
		 }
		
    if($tgk == 'sudah'){
        $addsql .= " AND tgk.kode_trans_farmasi IS NOT NULL";
    }else if($tgk == 'belum'){
        $addsql  .= " AND tgk.kode_trans_farmasi IS NULL";
    }


    $tview   = $this->get_var('tview','f');
    if($tview=='f')
    {
            # $addsql .= " AND a.is_done='f' AND a.is_draft='f' AND a.type_data='2' AND a.is_acknowledge='f' ";
            $addsql .= " AND a.is_done='f' AND a.type_data='2' AND a.is_acknowledge='f' ";
    }
  //}

  $sql = "SELECT a.kode_trans,a.nama_pasien,a.tanggal, a.create_time,a.no_resep,c.regpid as noreg,f.class_name,f.room_location,
                c.ifirm_id,e.name_real as dokter,c.no_reg,f.hcid,c.doctor_id as dr_id,c.current_bed_nr as hbid, c.pid,
                g.name_short,c.is_inpatient,a.kode_gk, a.resep_manual, a.type_data,
              (CASE WHEN e.pid=0 THEN c.sex_bebas ELSE p.sex END) as jk,
                (CASE WHEN e.pid=0 THEN c.lahir_bebas ELSE p.date_birth END) as datebirth,
                (CASE WHEN e.pid=0 THEN AGE(DATE(c.reg_date), c.lahir_bebas) ELSE AGE(DATE(c.reg_date), p.date_birth) END) as usia,
                (CASE WHEN e.pid=0 THEN c.ph_nr_bebas ELSE p.ph_nr END) as ph_nr, get_department_name(c.current_dept_nr) AS dept, 
                x.is_closed as acknowledge_kasir,a.is_cito
                /*, COALESCE(
                  (SELECT TRUE FROM mst_barang aa, transaksi_daily_d ab 
                    WHERE aa.kode_brg=ab.kode_brg AND ab.kode_trans=a.kode_trans AND aa.is_high_alert IS TRUE LIMIT 1), 
                  FALSE
                ) AS is_high_alert*/
								, (CASE WHEN COALESCE(bb.is_high_alert,0) > 0 THEN TRUE ELSE FALSE END) as is_high_alert
								, ri.ifirm_id as ifirm_tambahan
								, (SELECT array_to_string(array_agg(y.ifirm_name), '<br>')
									FROM regpatient_insurance x, insurance_firm y
									WHERE x.ifirm_id = y.ifirm_id AND x.regpid = c.regpid) AS penjamin_cob -- TID 130555 penjamin_cob
									,p.vip_position,c.no_sep
								,tgk.kode_trans_farmasi
        FROM transaksi_daily a
            LEFT JOIN note_patient x ON a.kode_trans = x.kode_trans AND a.noreg = x.regpid
              JOIN regpatient c ON (a.noreg_new=c.no_reg)
              JOIN person e ON (a.kode_dr=e.pid AND is_doctor='t')
              LEFT JOIN vhotel_allbed f ON (c.current_bed_nr = f.hbid)
              LEFT JOIN department g ON (g.did=c.current_bed_nr)
              LEFT JOIN person p ON p.pid = c.pid
              LEFT JOIN note_patient n ON (a.kode_trans=n.kode_trans)
	      LEFT JOIN regpatient_insurance ri ON c.regpid = ri.regpid
	      LEFT JOIN transaksi_tanggapan_kuisioner tgk ON tgk.kode_trans_farmasi = a.kode_trans
							LEFT JOIN(
								SELECT COUNT(yy.kode_brg) as is_high_alert,xx.kode_trans
    						FROM transaksi_daily xx
    						JOIN transaksi_daily_d yy ON (xx.kode_trans = yy.kode_trans)
    						JOIN mst_barang zz ON (yy.kode_brg = zz.kode_brg)
    						JOIN regpatient aa ON (xx.noreg=aa.regpid)
    						WHERE aa.is_discharged IS NOT TRUE AND zz.is_logistik IS NOT TRUE
    						AND zz.is_high_alert IS TRUE
    						GROUP BY xx.kode_trans
							) bb ON (a.kode_trans = bb.kode_trans)
        WHERE 1=1 AND n.is_closed='f' AND a.is_draft IS NOT TRUE $addsql     
        ORDER BY a.is_cito DESC, a.create_time";
    //$this->myprint_r( $sql);
      if(!empty($this->P))  
                $arr=$this->P;
            else if(!empty($this->Q)) 
                $arr=$this->Q;
   
            // add---------------
            $p = new TeraNavbar($base,'row');
            $p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...
            if ($this->get_var('xls') == 'yes')
            {
              $rs = $base->dbquery($sql); //ngga ada paging
            }
            else
            {
              $rs = $p->Execute($sql,($base->kcfg['maxnum']),($base->kcfg['maxnum']));
            }
        
            $l= "";
            $links = $p->getlinks("all","on");
            if(count($links) > 0)
            {
              for ($y = 0; $y < count($links); $y++)
              {
                $l .= $links[$y] ."&nbsp;&nbsp;"; 
              }
              $tpl->assign('PREVNEXT',$l);
            }
            else
            {
              $tpl->assign('PREVNEXT','');
            }
              
      $row = $this->get_var('row',0);
      $no = ($row*$base->kcfg['maxnum']) + 1;
      
            if($rs->EOF) $tpl->assign('row','<tr><td colspan="7">'.$base->getLang('Tidak ada data').'</td></tr>');     
            
            while(!$rs->EOF)
            {
        $ada = 'iya';
                
        if($rs->fields['is_inpatient']=='t') {
          $sqd = "SELECT class_name || ' ' || bed_prefix FROM vhotel_bed WHERE hbid=".$rs->fields['hbid'];
          $vdept = $base->dbGetOne($sqd);
          $asal = $base->getLang('Rawat Inap');
          //$gudang = $base->dbGetOne("SELECT setup_value FROM global_setup WHERE setup_name='gudang_ip'");
        } else {
          $vdept = $rs->fields['name_short'];
          $asal = $base->getLang('Rawat Jalan');
          //$gudang = $base->dbGetOne("SELECT setup_value FROM global_setup WHERE setup_name='gudang_op'");
        }
        
        //gudang jadi per penjamin::OMNI roh
                                if($rs->fields['ifirm_id']){
                                        $gudang = $base->dbGetOne("SELECT kode_gk FROM insurance_firm WHERE ifirm_id = ".$rs->fields['ifirm_id']);
                                        if(!$gudang) $gudang = 0;
                                }else{
                                        $gudang = 225; //hardcode ke farmasi sentral reguler
                                }

        if($rs->fields['ifirm_id']==0 || $rs->fields['ifirm_id']=='')
        { 
          $tipe = 'PASIEN UMUM';
          $ifirm_name = 'UMUM';
        }
        else 
        {
          $tipe = 'PASIEN PERUSAHAAN';
          $ifirm_name = $this->get_firm_name($base,$rs->fields['ifirm_id']);
					if($rs->fields['ifirm_tambahan'] != ''){
						$ifirm_name .= ' / '.$this->get_firm_name($base,$rs->fields['ifirm_tambahan']);
					}
        }
        $dr_luar = $this->_get_doctor_name($base, $rs->fields['dr_id']);
        
                $fungsi  ='<img src="images/acknowledge.png" title="Acknowledge Recipe" onclick="acknowledge('.$rs->fields['kode_trans'].',\''.$rs->fields['no_resep'].'\',\''.$rs->fields['type_data'].'\');" style="cursor:pointer;" />';
                #$fungsi .='<img src="images/print16x16_green.png" title="Print Nota Resep" onclick="print_nota_resep('.$rs->fields['kode_trans'].');" style="cursor:pointer;" />';
                // $fungsi .='<img src="images/icon/printButton.png" title="Print Copy Resep" onclick="print_copy_resep('.$rs->fields['kode_trans'].');" style="cursor:pointer;" />';
        
        $fungsi .= "<a href=\"javascript:void(0);\" onclick=\"NewWindow('cetak.php?mod=resep_pasien_noheader&cmd=print_copy_resep_baru&from=copy&&kode_trans=".$rs->fields['kode_trans']."&".MYSID."', 'copy_resep', 600, 600, 'yes');\"><img src=\"images/icon/print[1].gif\" style=\"float:left;\" border=\"0\" title=\"Print Resep\" alt=\"Print Resep\"></a>";
        //$fungsi .='<img src="images/icon/documents.gif" title="Free Text Copy Resep" onclick="free_text_copy_resep('.$rs->fields['kode_trans'].');" style="cursor:pointer;" /> &nbsp;';

				if($rs->fields['vip_position']){
          $style = "filter:saturate(20);";
        }else{
          $style = "filter: brightness(1.50);";
        }

        $fungsi .= "<a href=\"javascript:void(0);\" onclick=\"NewWindow('index.php?mod=patient_noheader&cmd=catatan_penting&regpid=".$rs->fields['noreg']."&pid=".$rs->fields['pid']."&".MYSID."', 'copy_resep', 600, 600, 'yes');\"><img src=\"images/icon/data_medis.gif\" style=\"float:none;".$style."\" border=\"0\" title=\"Catatan Penting\" alt=\"Print Copy Resep\"></a>";

      /*  $db_kuisioner = "SELECT b.kode_trans_farmasi, d.did, c.regpid
                            FROM transaksi_daily a
                            LEFT JOIN transaksi_tanggapan_kuisioner b ON b.kode_trans_farmasi = a.kode_trans
                            LEFT JOIN regpatient c ON c.regpid = a.noreg
                            LEFT JOIN department d ON d.did = c.current_dept_nr
                            WHERE a.kode_trans=".$rs->fields['kode_trans'];
	$rs_kuisioner = $base->dbquery($db_kuisioner);*/

        $kuisioner_color = "";
        $kuisioner_hidden = "";

        if($rs->fields['kode_trans'] != $rs->fields['kode_trans_farmasi']){
          $kuisioner_color .= "color:red;";
          if($rs->fields['pid'] == 0){
            $kuisioner_hidden .= "display:none;";
          }
        } else {
          $kuisioner_color .= "color:green;";
        }

        $fungsi .= "<a href=\"javascript:void(0);\" onclick=\"NewWindow('?mod=resep_pasien_noheader&cmd=tanggapan_kuisioner&pid=".$rs->fields['pid']."&regpid=".$rs->fields['noreg']."&kode_trans=".$rs->fields['kode_trans']."&".MYSID."', 'tanggapan_kuisioner', 'fullscreen=yes');\"><i title=\"Tanggapan Kuisioner\" class=\"fas fa-folder-open\" style=\"font-size: 1.5em; float:left; ".$kuisioner_color." ".$kuisioner_hidden."\"></i></a>";


        if($rs->fields['jk']=='m') $jk = $base->getLang('Laki-laki');
        else $jk = $base->getLang('Perempuan');

            // check acknowledge_kasir
            if($rs->fields['acknowledge_kasir']=='t')
              $rs->fields['nama_pasien'] .= ' <font color=red><b>[ Acknowledge Kasir ]</b></font>';

        $tpl->assignDynamic('row', array(
          'selected'    => $no==1?' selected="1"' : '',
          'vno'     => $no++,
          'vtgl'        => date("d-m-Y H:i:s",strtotime($rs->fields['create_time'])),
          'vnoresep'    => $rs->fields['no_resep'],
          'vnorm'     => $this->get_medical_record_id($rs->fields['pid']),
          'vno_reg'   => $rs->fields['no_reg'],
          'vnamapasien' => $rs->fields['nama_pasien'],
          'vdokter'     => $rs->fields['dokter'].' [ '.$rs->fields['dept'].' ]',
          'vkelas'      => $rs->fields['class_name'],
          'vkamar'      => $rs->fields['room_location'],
          'vstatus'     => $rs->fields['status'],
          'vno_telp'      => $rs->fields['ph_nr'],
          'vasal'       => $asal,
            'vtipe'       => $tipe,
          'vdept'       => $vdept,
          'vpenjamin'     => $ifirm_name,
					'vno_sep'		=> $rs->fields['no_sep'],
          'vpenjamin_cob' => $rs->fields['penjamin_cob'], // TID 130555 penjamin_cob
          'vdr_id'      => $rs->fields['dr_id'],
          'vdr_luar'      => $dr_luar,
          'vregpid'     => $rs->fields['noreg'],
          'vfirmid'     => $rs->fields['ifirm_id'],
          'vhcid'         => $rs->fields['hcid'],
          'vkode_trans'   => $rs->fields['kode_trans'],
          //'vstatus' => $rs->fields['status'],
          'vsigna'      => $rs->fields['signa'],
          
          'vdosis'      => $rs->fields['dosis'],
          'vgudang'     => $gudang,

          'vjk'         => $jk,
          'vdatebirth'  => $rs->fields['datebirth'],
          'vusia'         => $rs->fields['usia'],

          'vkode_gk'      => $rs->fields['kode_gk'],
          'VRESEP_ELEKRONIK' => htmlentities($rs->fields['resep_manual']),
          'vcito'       => $rs->fields['is_cito'] == 't' ? '<font color="red">[CITO]</font>' : '',
          'vis_high_alert' => $rs->fields['is_high_alert'] == 't' ? '<font color="red">[HIGH ALERT]</font>' : '',
          'BG_CITO'     => $rs->fields['is_cito'] == 't' ? 'rgb(250, 161, 161) none repeat scroll 0% 0%' : '',
          'VFUNGSI'       => $fungsi,
        ));

        $tpl->parseConcatDynamic('row');
        $rs->moveNext();
             }
               
        
  
  //$r = explode('-',$rid);
  //$new_rid = "$r[0]-$r[1]"; 
  //$rid = $new_rid.'-'.($r[2]+1);  
   
		$list_gudang = $base->dbGetOne("SELECT setup_value FROM global_setup WHERE setup_name='gudang_op'");
 		$list_gudang = str_replace(';',',',$list_gudang);
		$sql = "SELECT otoritas_d,kode_otoritas_d FROM mst_otoritas_d WHERE 1=1 AND kode_otoritas_d IN($list_gudang)  ORDER BY kode_otoritas_d, is_apotek DESC";
    $rs = $base->dbquery($sql);

		$sqld = "SELECT name_formal,did FROM department WHERE is_dept_list IN ('2','3') ORDER BY name_formal ASC";
    $rsd = $base->dbquery($sqld);

		$sql_penjamin = "SELECT 'UMUM' as ifirm_name, -1 as ifirm_id UNION ALL SELECT ifirm_name, ifirm_id FROM insurance_firm ORDER BY ifirm_id ";
		$rs_penjamin = $base->dbQuery($sql_penjamin);

    $tpl->assign(array(
			'CBGUDANG' => $rs->getMenu2('gudangnya',$gudangnya,true,false,0,"class='textbox' id='gudangnya'"),
			'CBDEPT' => $rsd->getMenu2('deptnya',$deptnya,true,false,0,"class='textbox' id='deptnya'"),
			'CBPENJAMIN' => $rs_penjamin->getMenu2('ifirmnya',$ifirmnya,true,false,0,"class='textbox' id='ifirmnya'"),
      'title'   =>  ($type_data=='2')?$base->getLang('Rawat Jalan'):$base->getLang('Rawat Inap'),
      'PERIODE' => $base->getLang('<u>P</u>eriode Tanggal'),
      'NOREK' => $base->getLang('No. <u>R</u>ekam'),
      'NMDOKTER'  => $base->getLang('Na<u>m</u>a Dokter'),
      'NMPASIEN'  => $base->getLang('Nama Pa<u>s</u>ien'),
      'NORES' => $base->getLang('<u>N</u>o. Resep'),
      'Cari Item'   =>  $base->getLang('Cari Item'),
      'RACIKAN'   =>  $base->getLang('RACIKAN'),
      'CARI'      =>  $base->getLang('CARI'),     
      'Nama Item'     =>  $base->getLang('Nama Item'),
      'Stok Available'  =>  $base->getLang('Stok Available'),
      'Jumlah'    =>  $base->getLang('Jumlah'),
      'Satuan'    =>  $base->getLang('Satuan'),
      'Harga'     =>  $base->getLang('Harga'),
      'Disc'      =>  $base->getLang('Disc'),
      'Tuslah/Embalase' =>  $base->getLang('Tuslah/Embalase'),
      'Signa'     =>  $base->getLang('Signa'),
      'Signa Tambahan'  =>  $base->getLang('Signa Tambahan'),
      'Dosis'     =>  $base->getLang('Dosis'),
      'Peringatan'  =>  $base->getLang('Peringatan'),
      'Jaminan'   =>  $base->getLang('Jaminan'),
      'Karakter minimal 3 huruf'  =>  $base->getLang('Karakter minimal 3 huruf'),   
      'mod'     =>  $this->get_var('mod'),
      'cmd'     =>  $this->get_var('cmd'),
      'vnama_item'  =>  $nama_item,
      'vnama_racikan' =>  $nama_racikan,
      'ada'     =>  $ada,
      'rid'     =>  $rid,
      'asal'      =>  $asal,
      'jamin'     =>  $jamin,   
      'racik'     =>  $racik,
      'parentid'  => $parentId,
      'sid'     =>  MYSID,
      'SID'     =>  MYSID,
      'tuslah' => $tuslah,
      'dept' => $dept,
      'Departemen' => $base->getLang('Departemen'),
      'mode' => $this->get_var('mode'),
      'STOP' => $base->getLang('Stop'),
      'TODAY' => $base->getLang('Sudah Untuk Hari Ini'),
      'FINISH' => $base->getLang('Selesai'),
      'Ke Daftar Pasien' => $base->getLang('Ke Daftar Pasien'),
      'Ke Daftar Obat' => $base->getLang('Ke Daftar Obat'),
      'vstart_date' => $start_date,
      'vend_date' => $end_date,
      'vnorek' => $norek,
      'vnama_dokter' => $nama_dr,
      'vnama_pasien' => $nama_pasien,
      'vno_resep' => $no_resep,
      'select1_tgk' => $tgk == '' ? 'selected' : '',
      'select2_tgk' => $tgk == 'sudah' ? 'selected' : '',
      'select3_tgk' => $tgk == 'belum' ? 'selected' : '',
			'vnorm' => $norm,
    ));
  
    $this->tpl = $tpl;
  }  
  
  function sub_chooseDailyDose_old8juli2011($base)
  {
    #$base->db->debug =true;
  $tpl = $base->_get_tpl('transaksi_farmasi_daily_dose_list.html');
  $tpl->defineDynamicBlock('row');
  //$no_reg = $this->get_var('no_reg');
  
  $start_date  = $this->get_var('start_date',date('d-m-Y'));
  $end_date    = $this->get_var('end_date',date('d-m-Y'));
  $norek       = $this->get_var('norek');
  $nama_dr     = $this->get_var('nama_dokter');
  $nama_pasien = $this->get_var('nama_pasien');
  $no_resep    = $this->get_var('no_resep');
    $type_data   = $this->get_var('type_data'); 
  
    $tpl->assign(array(
          'VTYPE_DATA'=> $type_data
    ));
    
  if($this->get_var('dolist')=='t')
  {
    $addsql = '';
    if($start_date!='' && $end_date!='')
    {
      $addsql .= " AND DATE(a.tanggal) BETWEEN '$start_date' AND '$end_date'";
    }
    
    if($norek!='')
    {
      $addsql .= " AND c.regpid=$norek";
    }
    
    if($nama_dr!='')
    {
      $addsql .= " AND lower(e.name_real) LIKE '%$nama_dr%'";
    }
    
    if($nama_pasien!='')
    {
      $addsql .= " AND lower(a.nama_pasien) ILIKE '%$nama_pasien%'";
    }
    
    if($no_resep!='')
    {
      $addsql .= " AND a.no_resep LIKE '%$no_resep%'";
    }
  }

  $sql = "SELECT a.kode_trans,a.nama_pasien,a.tanggal,a.no_resep,c.regpid as noreg,f.class_name,f.room_location,
        e.ph_nr1,c.ifirm_id,e.name_real as dokter,c.no_reg,f.hcid,c.doctor_id as dr_id,c.current_bed_nr as hbid,
                g.name_short,c.is_inpatient,a.kode_gk, a.resep_manual
        FROM transaksi_daily a
        JOIN transaksi_daily_d b ON (a.kode_trans=b.kode_trans)
        JOIN regpatient c ON (a.noreg_new=c.no_reg)
        JOIN person e ON (a.kode_dr=e.pid AND is_doctor='t')
        LEFT JOIN vhotel_allbed f ON (c.current_bed_nr = f.hbid)
        LEFT JOIN department g ON (g.did=c.current_bed_nr)
        WHERE c.is_discharged='f' AND a.is_done='f' AND a.is_draft='f' AND a.type_data='{$type_data}' AND a.is_template IS FALSE $addsql
        GROUP BY a.kode_trans,c.no_reg,a.nama_pasien,a.tanggal,a.no_resep,c.regpid, e.name_real,f.class_name,
                         f.room_location,e.ph_nr1,c.ifirm_id,f.hcid,c.doctor_id,c.current_bed_nr,g.name_short,c.is_inpatient,a.kode_gk, a.resep_manual        
        ORDER BY a.tanggal";
    #echo $sql;
      $p = new TeraNavbar($base,'row');   
      //$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
      $rs = $p->Execute($sql,5,5);
      $l = "";
      $links = $p->getlinks("all", "on");
      for ($y = 0; $y < count($links); $y++)
        $l .= $links[$y] . "&nbsp;&nbsp;";
      $tpl->assign('PREVNEXT',$l);
      
      $row = $this->get_var('row',0);
      $no = ($row*$base->kcfg['maxnum']) + 1;
      if(!$rs->EOF) while(!$rs->EOF) {
        $ada = 'iya';
        if($rs->fields['is_inpatient']=='t') {
          $sqd = "SELECT class_name || ' ' || bed_prefix FROM vhotel_bed WHERE hbid=".$rs->fields['hbid'];
          $vdept = $base->dbGetOne($sqd);
          $asal = $base->getLang('Rawat Inap');
          $gudang = $base->dbGetOne("SELECT setup_value FROM global_setup WHERE setup_name='gudang_ip'");
        } else {
          $vdept = $rs->fields['name_short'];
          $asal = $base->getLang('Rawat Jalan');
          $gudang = $base->dbGetOne("SELECT setup_value FROM global_setup WHERE setup_name='gudang_op'");
        }
        
        if($rs->fields['ifirm_id']==0 || $rs->fields['ifirm_id']=='')
        { 
          $tipe = 'PASIEN UMUM';
          $ifirm_name = '';
        }
        else 
        {
          $tipe = 'PASIEN PERUSAHAAN';
          $ifirm_name = $this->get_firm_name($base,$rs->fields['ifirm_id']);
        }
        $dr_luar = $this->_get_doctor_name($base, $rs->fields['dr_id']);
        
        
        $tpl->assignDynamic('row', array(
          'selected'    =>  $no==1?' selected="1"' : '',
          'vno'     =>  $no++,
          'vtgl'    =>  date("Y-m-d",strtotime($rs->fields['tanggal'])),
          'vnoresep'    =>  $rs->fields['no_resep'],
          'vnorm'     =>  $this->get_medical_record_id($rs->fields['noreg']),
          'vno_reg'   =>  $rs->fields['no_reg'],
          'vnamapasien' =>  $rs->fields['nama_pasien'],
          'vdokter' =>  $rs->fields['dokter'],
          'vkelas'  => $rs->fields['class_name'],
          'vkamar'  => $rs->fields['room_location'],
          'vstatus' => $rs->fields['status'],
          'vno_telp'  => $rs->fields['ph_nr1'],
          'vasal'   =>  $asal,
          'vtipe'   =>  $tipe,
          'vdept'   =>  $vdept,
          'vpenjamin' =>  $ifirm_name,
          'vdr_id'  =>  $rs->fields['dr_id'],
          'vdr_luar'  =>  $dr_luar,
          'vregpid' =>  $rs->fields['noreg'],
          'vfirmid' =>  $rs->fields['ifirm_id'],
          'vhcid' =>  $rs->fields['hcid'],
          'vkode_trans' => $rs->fields['kode_trans'],
          //'vstatus' => $rs->fields['status'],
          'vsigna'  => $rs->fields['signa'],
          'vdosis'  => $rs->fields['dosis'],
          'vgudang' => $gudang,
          'vkode_gk'  => $rs->fields['kode_gk'],
                    'VRESEP_ELEKRONIK' => htmlentities($rs->fields['resep_manual'])
        ));
        
        $tpl->parseConcatDynamic('row');
        $rs->moveNext();
      } else 
        $tpl->assign(array(
          'row' =>  '<tr><td>'.$base->getLang('Tidak ada data').'</td></tr>',
          'PREVNEXT'  =>  '',
      ));   
  
  //$r = explode('-',$rid);
  //$new_rid = "$r[0]-$r[1]"; 
  //$rid = $new_rid.'-'.($r[2]+1);  
    
    $tpl->assign(array(
      'title'   =>  ($type_data=='2')?$base->getLang('Rawat Jalan'):$base->getLang('Rawat Inap'),
      'PERIODE' => $base->getLang('<u>P</u>eriode Tanggal'),
      'NOREK' => $base->getLang('No. <u>R</u>ekam'),
      'NMDOKTER'  => $base->getLang('Na<u>m</u>a Dokter'),
      'NMPASIEN'  => $base->getLang('Nama Pa<u>s</u>ien'),
      'NORES' => $base->getLang('<u>N</u>o. Resep'),
      'Cari Item'   =>  $base->getLang('Cari Item'),
      'RACIKAN'   =>  $base->getLang('RACIKAN'),
      'CARI'      =>  $base->getLang('CARI'),     
      'Nama Item'     =>  $base->getLang('Nama Item'),
      'Stok Available'  =>  $base->getLang('Stok Available'),
      'Jumlah'    =>  $base->getLang('Jumlah'),
      'Satuan'    =>  $base->getLang('Satuan'),
      'Harga'     =>  $base->getLang('Harga'),
      'Disc'      =>  $base->getLang('Disc'),
      'Tuslah/Embalase' =>  $base->getLang('Tuslah/Embalase'),
      'Signa'     =>  $base->getLang('Signa'),
      'Signa Tambahan'  =>  $base->getLang('Signa Tambahan'),
      'Dosis'     =>  $base->getLang('Dosis'),
      'Peringatan'  =>  $base->getLang('Peringatan'),
      'Jaminan'   =>  $base->getLang('Jaminan'),
      'Karakter minimal 3 huruf'  =>  $base->getLang('Karakter minimal 3 huruf'),   
      'mod'     =>  $this->get_var('mod'),
      'cmd'     =>  $this->get_var('cmd'),
      'vnama_item'  =>  $nama_item,
      'vnama_racikan' =>  $nama_racikan,
      'ada'     =>  $ada,
      'rid'     =>  $rid,
      'asal'      =>  $asal,
      'jamin'     =>  $jamin,   
      'racik'     =>  $racik,
      'parentid'  => $parentId,
      'sid'     =>  MYSID,
      'SID'     =>  MYSID,
      'tuslah' => $tuslah,
      'dept' => $dept,
      'Departemen' => $base->getLang('Departemen'),
      'mode' => $this->get_var('mode'),
      'STOP' => $base->getLang('Stop'),
      'TODAY' => $base->getLang('Sudah Untuk Hari Ini'),
      'FINISH' => $base->getLang('Selesai'),
      'Ke Daftar Pasien' => $base->getLang('Ke Daftar Pasien'),
      'Ke Daftar Obat' => $base->getLang('Ke Daftar Obat'),
      'vstart_date' => $start_date,
      'vend_date' => $end_date,
      'vnorek' => $norek,
      'vnama_dokter' => $nama_dr,
      'vnama_pasien' => $nama_pasien,
      'vno_resep' => $no_resep,
    ));
  
    $this->tpl = $tpl;
  }  
  
  function sub_detailDose($base)/*{{{*/
  {
    $no_resep = $this->get_var('no_resep');
    $firm_id = $this->get_var('firm_id');
    $hcid = $this->get_var('hcid');
    
    if($no_resep!="")
    {
      $sql = "SELECT a.kode_trans,a.no_resep,a.asal_pasien,a.norm,b.kode_brg,b.banyak,
                         b.jumlah,b.kode_satuan,b.signa,b.kode_trans_d,b.nama_barang, a.resep_manual,
                 b.duration,b.status,b.waktu_minum,b.waktu_minum_tambahan,b.peringatan
          FROM transaksi_daily a
          LEFT JOIN transaksi_daily_d b ON (a.kode_trans=b.kode_trans)              
          WHERE a.no_resep = '$no_resep'
          ORDER BY b.kode_trans_d";
      #echo $sql;
      $rs = $base->dbquery($sql);
      $row = $this->get_var('row',0);
      
      $resep_racikan = 0;
      while(!$rs->EOF) 
      {
        if($rs->fields['kode_brg']=='OBT00000') $resep_racikan++;
        $rs->Movenext();
      }
      $rs->MoveFirst();

      $resep_manual = ($rs->fields['resep_manual']=='')?'Tidak ada resep racikan ':$rs->fields['resep_manual'];
      $resep_manual = ($resep_racikan==0)?'Tidak ada resep racikan ': "Ada $resep_racikan resep racikan";
      $result = '<rows>';
      $result .='<row id="1"><cell colspan="5">Resep Racikan :</cell></row>';
      $result .='<row id="2"><cell colspan="5">&lt;pre&gt;'.$resep_manual.'&lt;pre/&gt;</cell></row>';
      $result .='<row id="3"><cell colspan="5">Resep Biasa :</cell></row>';
      $input = '';
      $today = date('Y-m-d');
      $no = 1;
      $id = 4;
      while(!$rs->EOF) 
      {
        $selected = $id==3?' selected="3"' : '';
        $kode_brg = $rs->fields['kode_brg'];
        $vitem = $rs->fields['nama_barang'];
        //$harga = $rs->fields['harga'];
        $qty = @floatval($rs->fields['banyak']);
        $sat = $rs->fields['kode_satuan'];
            $signa = $rs->fields['signa'];
        $waktu_minum=$rs->fields['waktu_minum'];
        $waktu_minum_tambahan=$rs->fields['waktu_minum_tambahan'];
        $peringatan=$rs->fields['peringatan'];
            
        $result .= '<row id="'.$id.'" '.$selected.'>
              <cell>'.$no.'</cell>
              <cell></cell>       
                <cell>'.htmlentities($vitem).'</cell>
                <cell>'.trim($sat).'</cell>
                <cell>'.$qty.'</cell>
                <cell>'.$signa.'</cell>
                <cell>'.$waktu_minum.'</cell>
                <cell>'.$waktu_minum_tambahan.'</cell>
                <cell>'.$peringatan.'</cell>

            </row>';

        # B: detail resep racikan
        if($kode_brg=='OBT00000')
        {
          $sql_puyer = "SELECT a.* FROM transaksi_daily_puyer_d a
                          JOIN transaksi_daily_d b ON (b.kode_trans_d=a.kode_trans_d)
                        WHERE b.kode_trans_d = ".$rs->fields['kode_trans_d']."
                        ORDER BY a.kode_trans_d_pd";
          $rs_puyer = $base->dbQuery($sql_puyer);
          
          $no2 = 1;
          while(!$rs_puyer->EOF) 
          {
            $kode_brg = $rs_puyer->fields['kode_brg'];
            $vitem = $rs_puyer->fields['nama_barang'];
            $qty = @floatval($rs_puyer->fields['banyak']);
            $sat = $rs_puyer->fields['kode_satuan'];
            $signa = $rs_puyer->fields['signa'];
        
            $id++;
            $result .= '<row id="'.$id.'" '.$selected.'>
                <cell type="img">images/tree1.gif</cell>
                <cell >'.$no.'.'.$no2++.'</cell>
                <cell>'.htmlentities($vitem).'</cell>
                <cell>'.trim($sat).'</cell>
                <cell>'.$qty.'</cell>
                <cell>'.$signa.'</cell>
                  </row>';
            $rs_puyer->Movenext();
          }
        } 
        # E: detail resep racikan

        $rs->Movenext();
        $no++; $id++;
      }
      $result .= '</rows>';
    }
    header("Content-Type: text/xml");
    die($result); 
  }/*}}}*/

  function sub_detailDose_OLD8juli2011($base)/*{{{*/
  {
  $no_resep = $this->get_var('no_resep');
  $firm_id = $this->get_var('firm_id');
  $hcid = $this->get_var('hcid');
  
  if($no_resep!="")
  {
    $sql = "SELECT a.kode_trans,a.no_resep,a.asal_pasien,a.norm,b.kode_brg,b.banyak
        ,b.jumlah       
        ,b.kode_satuan
        ,b.signa
        ,b.kode_trans_d
        ,b.nama_barang
        ,b.duration
        ,b.status
        FROM transaksi_daily a
          JOIN transaksi_daily_d b ON (a.kode_trans=b.kode_trans)
          JOIN regpatient c ON (a.noreg_new=c.no_reg)                 
          WHERE a.no_resep = '$no_resep'
          ORDER BY b.kode_brg";
    #echo $sql;
    $rs = $base->dbquery($sql);
    $row = $this->get_var('row',0);
    $no =1;

    $result = '<rows>';
    $input = '';
    $today = date('Y-m-d');
    while(!$rs->EOF) 
    {
      $selected = $no==1?' selected="1"' : '';
      $kode_brg = $rs->fields['kode_brg'];
      $vitem = $rs->fields['kode_brg'].'-'.$rs->fields['nama_barang'];
      //$harga = $rs->fields['harga'];
      $qty = @floatval($rs->fields['banyak']);
      $sat = $rs->fields['kode_satuan'];
      $freq = @floatval($rs->fields['jumlah']);
      $jmlhari = $rs->fields['duration'];
      $jdtotal = @intval($base->dbGetOne("select COALESCE(sum(b.banyak),0)
              from transaksi a, transaksi_d b
              where a.kode_trans = b.kode_trans
              and a.kode_trans_daily = ".$rs->fields['kode_trans']."
              and b.kode_brg = '".$kode_brg."'"));

      $jmltoday = @intval($base->dbGetOne("select COALESCE(sum(b.banyak),0)
              from transaksi a, transaksi_d b
              where a.kode_trans = b.kode_trans
              and a.kode_trans_daily = ".$rs->fields['kode_trans']."
              and b.kode_brg = '".$kode_brg."'
              and DATE(a.tanggal) = '$today'"));
/*      if($firm_id!=0 || $firm_id!='')
      {
        $res = $base->dbQuery("select a.selling FROM
                    mst_harga_perusahaan a
                    JOIN mst_barang b ON (a.kode_brg=b.kode_brg)
                    JOIN insurance_firm c ON (a.fgid=c.fgid)
                    JOIN hotel_class d ON (a.hcid=d.hcid)
                    WHERE b.kode_brg='$kode_brg' AND c.ifirm_id=$firm_id AND a.hcid=$hcid");
        if($res->numRows()>0)
        {
          $harga = $res->fields['selling'];
        }
        else
        {
          $harga = $base->dbGetOne("select a.selling FROM
                    mst_harga_perusahaan a
                    JOIN mst_barang b ON (a.kode_brg=b.kode_brg)
                    JOIN insurance_firm c ON (a.fgid=c.fgid)
                    JOIN hotel_class d ON (a.hcid=d.hcid)
                    WHERE b.kode_brg='$kode_brg' AND c.ifirm_id=$firm_id AND a.hcid=0");        
        }       
      }
      else
      {
        
        $harga = $base->dbGetOne("SELECT selling FROM mst_harga_perusahaan dd WHERE (trim(dd.kode_brg)=trim('$kode_brg') AND dd.fgid=1 AND dd.hcid=0) AS harga");
      
      }
*/            
      $status = $rs->fields['status'];      
      $total = round($qty*$freq*$jmlhari,0);
      /*$result = '<tr id="'.$no++.'" '.$selected.'>
          <td>'.$no.'
          <input type="hidden" name="kode_brg['.$no.']" id="kode_brg['.$no.']" value="'.$kode_brg.'">
          <input type="hidden" name="nama_brg['.$no.']" id="nama_brg['.$no.']" value="'.$vitem.'">
          <input type="hidden" name="harga['.$no.']" id="harga['.$no.']" value="'.$harga.'">
          <input type="hidden" name="qty['.$no.']" id="qty['.$no.']" value="'.$qty.'">
          <input type="hidden" name="satuan['.$no.']" id="satuan['.$no.']" value="'.$sat.'">              
          </td>   
          <td>'.$vitem.'&nbsp;</td>
          <td>'.$freq.'&nbsp;</td>
          <td>'.$qty.'&nbsp;</td>
          <td>'.$sat.'&nbsp;</td>
          <td>'.$jmlhari.'&nbsp;</td>
          <td>'.$total.'&nbsp;</td>
          <td>'.$jdhariini.'&nbsp;</td>
          <td>'.$jdtotal.'&nbsp;</td>
          <td>'.$status.'&nbsp;</td>
        </tr>';*/
          
      $result .= '<row id="'.$no.'" '.$selected.'>
              <cell>'.$no.'</cell>
              <cell>'.htmlentities($vitem).'</cell>
              <cell>'.$freq.'</cell>
              <cell>'.$qty.'</cell>
              <cell>'.trim($sat).'</cell>
              <cell>'.$jmlhari.'</cell>
              <cell>'.$total.'</cell>
              <cell>'.$jdtotal.'</cell>
              <cell>'.$status.'</cell>
              <cell>'.$jmltoday.'</cell>
            </row>';
      $rs->Movenext();
      $no++;
    }
    $result .= '</rows>';
  }
  header("Content-Type: text/xml");
  die($result); 
  }/*}}}*/
  
  function sub_chooseresep_reload($base)
  {
    //if($_SESSION['userdata']->pid=='1')$base->db->debug =true;
    $tpl = $base->_get_tpl('transaksi_farmasi_resep_reload.html');
    $tpl->defineDynamicBlock('row');
    $mr    = $this->get_var('mr');
    $type_data   = $this->get_var('type_data'); 
    $no_resep    = $this->get_var('no_resep');
  
    $tpl->assign(array(
          'VTYPE_DATA'=> $type_data,
          'mr'        => $mr
    ));


    $pid = preg_replace("/\D/","",$mr);

    $addsql .= " AND c.pid = ".$pid;

    if($no_resep!='')  $addsql .= " AND LOWER(a.no_resep) = LOWER('".$no_resep."')";

    $sql = "SELECT a.kode_trans,a.nama_pasien,a.tanggal, a.create_time,a.no_resep,c.regpid as noreg,f.class_name,f.room_location,
                  e.ph_nr1,c.ifirm_id,(CASE WHEN c.current_dept_nr = 57 THEN 'OTC APOTEK' ELSE e.name_real END) as dokter,c.no_reg,f.hcid,c.doctor_id as dr_id,c.current_bed_nr as hbid, c.pid,
                  g.name_short,c.is_inpatient,a.kode_gk
          FROM transaksi a
                JOIN regpatient c ON (a.noreg=c.regpid)
                LEFT JOIN person e ON (a.kode_dr=e.pid AND is_doctor='t') -- karena OTC ngga ada DR nya
                LEFT JOIN vhotel_allbed f ON (c.current_bed_nr = f.hbid)
                LEFT JOIN department g ON (g.did=c.current_bed_nr)
          WHERE 1=1 $addsql      
          ORDER BY a.create_time DESC";

       //$this->myprint_r( $sql);

      if(!empty($this->P))  
                $arr=$this->P;
            else if(!empty($this->Q)) 
                $arr=$this->Q;
   
            // add---------------
            $p = new TeraNavbar($base,'row');
            $p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...
            if ($this->get_var('xls') == 'yes')
            {
              $rs = $base->dbquery($sql); //ngga ada paging
            }
            else
            {
              $rs = $p->Execute($sql,($base->kcfg['maxnum']),($base->kcfg['maxnum']));
            }
        
            $l= "";
            $links = $p->getlinks("all","on");
            if(count($links) > 0)
            {
              for ($y = 0; $y < count($links); $y++)
              {
                $l .= $links[$y] ."&nbsp;&nbsp;"; 
              }
              $tpl->assign('PREVNEXT',$l);
            }
            else
            {
              $tpl->assign('PREVNEXT','');
            }
              
      $row = $this->get_var('row',0);
      $no = ($row*$base->kcfg['maxnum']) + 1;
      
            if($rs->EOF) $tpl->assign('row','<tr><td colspan="7">'.$base->getLang('Tidak ada data').'</td></tr>');     
            
            while(!$rs->EOF)
            {
        $ada = 'iya';
                
        if($rs->fields['is_inpatient']=='t') {
          $sqd = "SELECT class_name || ' ' || bed_prefix FROM vhotel_bed WHERE hbid=".$rs->fields['hbid'];
          $vdept = $base->dbGetOne($sqd);
          $asal = $base->getLang('Rawat Inap');
          $gudang = $base->dbGetOne("SELECT setup_value FROM global_setup WHERE setup_name='gudang_ip'");
        } else {
          $vdept = $rs->fields['name_short'];
          $asal = $base->getLang('Rawat Jalan');
          $gudang = $base->dbGetOne("SELECT setup_value FROM global_setup WHERE setup_name='gudang_op'");
        }
        
        if($rs->fields['ifirm_id']==0 || $rs->fields['ifirm_id']=='')
        { 
          $tipe = 'PASIEN UMUM';
          $ifirm_name = '';
        }
        else 
        {
          $tipe = 'PASIEN PERUSAHAAN';
          $ifirm_name = $this->get_firm_name($base,$rs->fields['ifirm_id']);
        }
        $dr_luar = $this->_get_doctor_name($base, $rs->fields['dr_id']);
        
                $fungsi  ='<img src="images/acknowledge.png" title="Acknowledge Recipe" onclick="acknowledge('.$rs->fields['kode_trans'].',\''.$rs->fields['no_resep'].'\',\''.$rs->fields['type_data'].'\');" style="cursor:pointer;" />';
                $fungsi .='<img src="images/print16x16_green.png" title="Print Nota Resep" onclick="print_nota_resep('.$rs->fields['kode_trans'].');" style="cursor:pointer;" />';
                $fungsi .='<img src="images/icon/printButton.png" title="Print Copy Resep" onclick="print_copy_resep('.$rs->fields['kode_trans'].');" style="cursor:pointer;" />';
        //$fungsi .='<img src="images/icon/documents.gif" title="Free Text Copy Resep" onclick="free_text_copy_resep('.$rs->fields['kode_trans'].');" style="cursor:pointer;" /> &nbsp;';
        $tpl->assignDynamic('row', array(
          'selected'    => $no==1?' selected="1"' : '',
          'vno'     => $no++,
          'vtgl'        => date("d-m-Y H:i:s",strtotime($rs->fields['create_time'])),
          'vnoresep'    => $rs->fields['no_resep'],
          'vsisaiter'   => $rs->fields['jml_iter'] - $rs->fields['jml_terresep'],
          'viter'       => $rs->fields['jml_terresep']."/".$rs->fields['jml_iter'],
          'vnorm'     => $this->get_medical_record_id($rs->fields['pid']),
          'vno_reg'   => $rs->fields['no_reg'],
          'vnamapasien' => $rs->fields['nama_pasien'],
          'vdokter'     => $rs->fields['dokter'],
          'vkelas'      => $rs->fields['class_name'],
          'vkamar'      => $rs->fields['room_location'],
          'vstatus'     => $rs->fields['status'],
          'vno_telp'      => $rs->fields['ph_nr1'],
          'vasal'       => $asal,
            'vtipe'       => $tipe,
          'vdept'       => $vdept,
          'vpenjamin'     => $ifirm_name,
          'vdr_id'      => $rs->fields['dr_id'],
          'vdr_luar'      => $dr_luar,
          'vregpid'     => $rs->fields['noreg'],
          'vfirmid'     => $rs->fields['ifirm_id'],
          'vhcid'         => $rs->fields['hcid'],
          'vkode_trans'   => $rs->fields['kode_trans'],
          //'vstatus' => $rs->fields['status'],
          'vsigna'      => $rs->fields['signa'],
          
          'vdosis'      => $rs->fields['dosis'],
          'vgudang'     => $gudang,
          'vkode_gk'      => $rs->fields['kode_gk'],
                    'VRESEP_ELEKRONIK' => htmlentities($rs->fields['resep_manual']),
                    'VFUNGSI'       => $fungsi
        ));
        
        $tpl->parseConcatDynamic('row');
        $rs->moveNext();
             }
               
        
  
  //$r = explode('-',$rid);
  //$new_rid = "$r[0]-$r[1]"; 
  //$rid = $new_rid.'-'.($r[2]+1);  
    
    $tpl->assign(array(
      'title'   =>  ($type_data=='2')?$base->getLang('Rawat Jalan'):$base->getLang('Rawat Inap'),
      'PERIODE' => $base->getLang('<u>P</u>eriode Tanggal'),
      'NOREK' => $base->getLang('No. <u>R</u>ekam'),
      'NMDOKTER'  => $base->getLang('Na<u>m</u>a Dokter'),
      'NMPASIEN'  => $base->getLang('Nama Pa<u>s</u>ien'),
      'NORES' => $base->getLang('<u>N</u>o. Resep'),
      'Cari Item'   =>  $base->getLang('Cari Item'),
      'RACIKAN'   =>  $base->getLang('RACIKAN'),
      'CARI'      =>  $base->getLang('CARI'),     
      'Nama Item'     =>  $base->getLang('Nama Item'),
      'Stok Available'  =>  $base->getLang('Stok Available'),
      'Jumlah'    =>  $base->getLang('Jumlah'),
      'Satuan'    =>  $base->getLang('Satuan'),
      'Harga'     =>  $base->getLang('Harga'),
      'Disc'      =>  $base->getLang('Disc'),
      'Tuslah/Embalase' =>  $base->getLang('Tuslah/Embalase'),
      'Signa'     =>  $base->getLang('Signa'),
      'Signa Tambahan'  =>  $base->getLang('Signa Tambahan'),
      'Dosis'     =>  $base->getLang('Dosis'),
      'Peringatan'  =>  $base->getLang('Peringatan'),
      'Jaminan'   =>  $base->getLang('Jaminan'),
      'Karakter minimal 3 huruf'  =>  $base->getLang('Karakter minimal 3 huruf'),   
      'mod'     =>  $this->get_var('mod'),
      'cmd'     =>  $this->get_var('cmd'),
      'vnama_item'  =>  $nama_item,
      'vnama_racikan' =>  $nama_racikan,
      'ada'     =>  $ada,
      'rid'     =>  $rid,
      'asal'      =>  $asal,
      'jamin'     =>  $jamin,   
      'racik'     =>  $racik,
      'parentid'  => $parentId,
      'sid'     =>  MYSID,
      'SID'     =>  MYSID,
      'tuslah' => $tuslah,
      'dept' => $dept,
      'Departemen' => $base->getLang('Departemen'),
      'mode' => $this->get_var('mode'),
      'STOP' => $base->getLang('Stop'),
      'TODAY' => $base->getLang('Sudah Untuk Hari Ini'),
      'FINISH' => $base->getLang('Selesai'),
      'Ke Daftar Pasien' => $base->getLang('Ke Daftar Pasien'),
      'Ke Daftar Obat' => $base->getLang('Ke Daftar Obat'),
      'vstart_date' => $start_date,
      'vend_date' => $end_date,
      'vnorek' => $norek,
      'vnama_dokter' => $nama_dr,
      'vnama_pasien' => $nama_pasien,
      'vno_resep' => $no_resep,
    ));
  
    $this->tpl = $tpl;
  } 

   function sub_detailresepreload($base)/*{{{*/
  {
    //$base->db->debug = true;

    $no_resep = $this->get_var('no_resep');
    $firm_id = $this->get_var('firm_id');
    $hcid = $this->get_var('hcid');
    
    if($no_resep!="")
    {
      $sql = "SELECT a.kode_trans,a.no_resep,a.asal_pasien,a.norm,b.kode_brg,b.banyak,
                         b.jumlah,b.kode_satuan,b.signa,b.kode_trans_d,b.nama_barang, 
                 b.duration,b.waktu_minum,b.waktu_minum_tambahan,b.peringatan
          FROM transaksi a
          LEFT JOIN transaksi_d b ON (a.kode_trans=b.kode_trans)              
          WHERE a.no_resep = '$no_resep' 
          ORDER BY b.kode_trans_d";
      #echo $sql;
      $rs = $base->dbquery($sql);
      $row = $this->get_var('row',0);
      
      $resep_racikan = 0;
      while(!$rs->EOF) 
      {
        if($rs->fields['kode_brg']=='OBT00000') $resep_racikan++;
        $rs->Movenext();
      }
      $rs->MoveFirst();

      $resep_manual = ($rs->fields['resep_manual']=='')?'Tidak ada resep racikan ':$rs->fields['resep_manual'];
      $resep_manual = ($resep_racikan==0)?'Tidak ada resep racikan ': "Ada $resep_racikan resep racikan";
      $result = '<rows>';
      $result .='<row id="1"><cell colspan="5">Resep Racikan :</cell></row>';
      $result .='<row id="2"><cell colspan="5">&lt;pre&gt;'.$resep_manual.'&lt;pre/&gt;</cell></row>';
      $result .='<row id="3"><cell colspan="5">Resep Biasa :</cell></row>';
      $input = '';
      $today = date('Y-m-d');
      $no = 1;
      $id = 4;
      while(!$rs->EOF) 
      {
        $selected = $id==3?' selected="3"' : '';
        $kode_brg = $rs->fields['kode_brg'];
        $vitem = $rs->fields['nama_barang'];
        //$harga = $rs->fields['harga'];
        $qty = @floatval($rs->fields['banyak']);
        $sat = $rs->fields['kode_satuan'];
            $signa = $rs->fields['signa'];
        $waktu_minum=$rs->fields['waktu_minum'];
        $waktu_minum_tambahan=$rs->fields['waktu_minum_tambahan'];
        $peringatan=$rs->fields['peringatan'];
            
        $result .= '<row id="'.$id.'" '.$selected.'>
              <cell>'.$no.'</cell>
              <cell></cell>       
                <cell>'.htmlentities($vitem).'</cell>
                <cell>'.trim($sat).'</cell>
                <cell>'.$qty.'</cell>
                <cell>'.$signa.'</cell>
                <cell>'.$waktu_minum.'</cell>
                <cell>'.$waktu_minum_tambahan.'</cell>
                <cell>'.$peringatan.'</cell>

            </row>';

        # B: detail resep racikan
        if($kode_brg=='OBT00000')
        {
          $sql_puyer = "SELECT a.* FROM transaksi_puyer_d a
                          JOIN transaksi_d b ON (b.kode_trans_d=a.kode_trans_d)
                        WHERE b.kode_trans_d = ".$rs->fields['kode_trans_d']."
                        ORDER BY a.kode_trans_d_d";
          $rs_puyer = $base->dbQuery($sql_puyer);
          
          $no2 = 1;
          while(!$rs_puyer->EOF) 
          {
            $kode_brg = $rs_puyer->fields['kode_brg'];
            $vitem = $rs_puyer->fields['nama_barang'];
            $qty = @floatval($rs_puyer->fields['banyak']);
            $sat = $rs_puyer->fields['kode_satuan'];
            $signa = $rs_puyer->fields['signa'];
        
            $id++;
            $result .= '<row id="'.$id.'" '.$selected.'>
                <cell type="img">images/tree1.gif</cell>
                <cell >'.$no.'.'.$no2++.'</cell>
                <cell>'.htmlentities($vitem).'</cell>
                <cell>'.trim($sat).'</cell>
                <cell>'.$qty.'</cell>
                <cell>'.$signa.'</cell>
                  </row>';
            $rs_puyer->Movenext();
          }
        } 
        # E: detail resep racikan

        $rs->Movenext();
        $no++; $id++;
      }
      $result .= '</rows>';
    }
    header("Content-Type: text/xml");
    die($result); 
  }/*}}}*/ 

  function sub_chooseTemplate($base)
  {
    //$base->db->debug =true;
  $tpl = $base->_get_tpl('transaksi_farmasi_daily_dose_list.html');
  $tpl->defineDynamicBlock('row');
  //$no_reg = $this->get_var('no_reg');
  
  $start_date = $this->get_var('start_date',date('d-m-Y'));
  $end_date = $this->get_var('end_date',date('d-m-Y'));
  $norek = $this->get_var('norek');
  $nama_dr = $this->get_var('nama_dokter');
  $nama_pasien = $this->get_var('nama_pasien');
  $no_resep = $this->get_var('no_resep');
  
  if($this->get_var('dolist')=='t')
  {
    $addsql = '';
    if($start_date!='' && $end_date!='')
    {
      $addsql .= " AND DATE(a.tanggal) BETWEEN '$start_date' AND '$end_date'";
    }
    
    if($norek!='')
    {
      $addsql .= " AND c.regpid=$norek";
    }
    
    if($nama_dr!='')
    {
      $addsql .= " AND lower(e.name_real) LIKE '%$nama_dr%'";
    }
    
    if($nama_pasien!='')
    {
      $addsql .= " AND lower(a.nama_pasien) ILIKE '%$nama_pasien%'";
    }
    
    if($no_resep!='')
    {
      $addsql .= " AND a.no_resep LIKE '%$no_resep%'";
    }
  }

  $sql = "SELECT a.kode_trans,a.nama_pasien,a.tanggal,a.no_resep,c.regpid as noreg,f.class_name,f.room_location,
        e.ph_nr1,c.ifirm_id,e.name_real as dokter,c.no_reg,f.hcid,c.doctor_id as dr_id,c.current_bed_nr as hbid,g.name_short,c.is_inpatient
        --,(CASE WHEN SUM(b.jumlah*b.banyak)>=sum(i.banyak) THEN 'selesai' ELSE '' END) as status
        FROM transaksi_daily a
        JOIN transaksi_daily_d b ON (a.kode_trans=b.kode_trans)
        LEFT JOIN transaksi h ON (a.kode_trans=h.kode_trans_daily)
        LEFT JOIN transaksi_d i ON (h.kode_trans=i.kode_trans)
        JOIN regpatient c ON (a.noreg_new=c.no_reg)
        JOIN person e ON (a.kode_dr=e.pid AND is_doctor='t')
        JOIN vhotel_allbed f ON (c.current_bed_nr = f.hbid)
        LEFT JOIN department g ON (g.did=c.current_bed_nr)
        WHERE c.is_discharged='f' AND a.is_template IS TRUE $addsql
        GROUP By a.kode_trans,c.no_reg,a.nama_pasien,a.tanggal,a.no_resep,c.regpid,
        e.name_real,f.class_name,f.room_location,e.ph_nr1,c.ifirm_id,f.hcid,c.doctor_id,c.current_bed_nr,g.name_short,c.is_inpatient        
        ORDER BY a.tanggal";
        #echo $sql;
      $p = new TeraNavbar($base,'row');   
      //$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
      $rs = $p->Execute($sql,5,5);
      $l = "";
      $links = $p->getlinks("all", "on");
      for ($y = 0; $y < count($links); $y++)
        $l .= $links[$y] . "&nbsp;&nbsp;";
      $tpl->assign('PREVNEXT',$l);
      
      $row = $this->get_var('row',0);
      $no = ($row*$base->kcfg['maxnum']) + 1;
      if(!$rs->EOF) while(!$rs->EOF) {
        $ada = 'iya';
        if($rs->fields['is_inpatient']=='t') {
          $sqd = "SELECT class_name || ' ' || bed_prefix FROM vhotel_bed WHERE hbid=".$rs->fields['hbid'];
          $vdept = $base->dbGetOne($sqd);
          $asal = $base->getLang('Rawat Inap');
          $gudang = $base->dbGetOne("SELECT setup_value FROM global_setup WHERE setup_name='gudang_ip'");
          
        } else {
          $vdept = $rs->fields['name_short'];
          $asal = $base->getLang('Rawat Jalan');
          $gudang = $base->dbGetOne("SELECT setup_value FROM global_setup WHERE setup_name='gudang_op'");
        }
        
        if($rs->fields['ifirm_id']==0 || $rs->fields['ifirm_id']=='')
        { 
          $tipe = 'PASIEN UMUM';
          $ifirm_name = '';
        }
        else 
        {
          $tipe = 'PASIEN PERUSAHAAN';
          $ifirm_name = $this->get_firm_name($base,$rs->fields['ifirm_id']);
        }
        $dr_luar = $this->_get_doctor_name($base, $rs->fields['dr_id']);
        
        
        $tpl->assignDynamic('row', array(
          'selected'    =>  $no==1?' selected="1"' : '',
          'vno'     =>  $no++,
          'vtgl'    =>  date("Y-m-d",strtotime($rs->fields['tanggal'])),
          'vnoresep'    =>  $rs->fields['no_resep'],
          'vnorm'     =>  $this->get_medical_record_id($rs->fields['noreg']),
          'vno_reg'   =>  $rs->fields['no_reg'],
          'vnamapasien' =>  $rs->fields['nama_pasien'],
          'vdokter' =>  $rs->fields['dokter'],
          'vkelas'  => $rs->fields['class_name'],
          'vkamar'  => $rs->fields['room_location'],
          'vstatus' => $rs->fields['status'],
          'vno_telp'  => $rs->fields['ph_nr1'],
          'vasal'   =>  $asal,
          'vtipe'   =>  $tipe,
          'vdept'   =>  $vdept,
          'vpenjamin' =>  $ifirm_name,
          'vdr_id'  =>  $rs->fields['dr_id'],
          'vdr_luar'  =>  $dr_luar,
          'vregpid' =>  $rs->fields['noreg'],
          'vfirmid' =>  $rs->fields['ifirm_id'],
          'vhcid' =>  $rs->fields['hcid'],
          'vkode_trans' => $rs->fields['kode_trans'],
          'vstatus' => $rs->fields['status'],
          'vsigna'  => $rs->fields['signa'],
          'vdosis'  => $rs->fields['dosis'],
        ));
        
        $tpl->parseConcatDynamic('row');
        $rs->moveNext();
      } else 
        $tpl->assign(array(
          'row' =>  $base->getLang('Tidak ada data'),
          'PREVNEXT'  =>  '',
      ));   
  
  //$r = explode('-',$rid);
  //$new_rid = "$r[0]-$r[1]"; 
  //$rid = $new_rid.'-'.($r[2]+1);  
    
    $tpl->assign(array(
      'title'   =>  $base->getLang('Template Obat'),
      'PERIODE' => $base->getLang('<u>P</u>eriode Tanggal'),
      'NOREK' => $base->getLang('No. <u>R</u>ekam'),
      'NMDOKTER'  => $base->getLang('Na<u>m</u>a Dokter'),
      'NMPASIEN'  => $base->getLang('Nama Pa<u>s</u>ien'),
      'NORES' => $base->getLang('<u>N</u>o. Resep'),
      'Cari Item'   =>  $base->getLang('Cari Item'),
      'RACIKAN'   =>  $base->getLang('RACIKAN'),
      'CARI'      =>  $base->getLang('CARI'),     
      'Nama Item'     =>  $base->getLang('Nama Item'),
      'Stok Available'  =>  $base->getLang('Stok Available'),
      'Jumlah'    =>  $base->getLang('Jumlah'),
      'Satuan'    =>  $base->getLang('Satuan'),
      'Harga'     =>  $base->getLang('Harga'),
      'Disc'      =>  $base->getLang('Disc'),
      'Tuslah/Embalase' =>  $base->getLang('Tuslah/Embalase'),
      'Signa'     =>  $base->getLang('Signa'),
      'Signa Tambahan'  =>  $base->getLang('Signa Tambahan'),
      'Dosis'     =>  $base->getLang('Dosis'),
      'Peringatan'  =>  $base->getLang('Peringatan'),
      'Jaminan'   =>  $base->getLang('Jaminan'),
      'Karakter minimal 3 huruf'  =>  $base->getLang('Karakter minimal 3 huruf'),   
      'mod'     =>  $this->get_var('mod'),
      'cmd'     =>  $this->get_var('cmd'),
      'vnama_item'  =>  $nama_item,
      'vnama_racikan' =>  $nama_racikan,
      'ada'     =>  $ada,
      'rid'     =>  $rid,
      'asal'      =>  $asal,
      'jamin'     =>  $jamin,   
      'racik'     =>  $racik,
      'parentid'  => $parentId,
      'sid'     =>  MYSID,
      'SID'     =>  MYSID,
      'tuslah' => $tuslah,
      'dept' => $dept,
      'Departemen' => $base->getLang('Departemen'),
      'mode' => $this->get_var('mode'),
      'STOP' => $base->getLang('Stop'),
      'TODAY' => $base->getLang('Sudah Untuk Hari Ini'),
      'FINISH' => $base->getLang('Selesai'),
      'Ke Daftar Pasien' => $base->getLang('Ke Daftar Pasien'),
      'Ke Daftar Obat' => $base->getLang('Ke Daftar Obat'),
      'vstart_date' => $start_date,
      'vend_date' => $end_date,
      'vnorek' => $norek,
      'vnama_dokter' => $nama_dr,
      'vnama_pasien' => $nama_pasien,
      'vno_resep' => $no_resep,
    ));
  
    $this->tpl = $tpl;
  }/*}}}*/
  
  function sub_detailTemplate($base)/*{{{*/
  {
  $no_resep = $this->get_var('no_resep');
  $firm_id = $this->get_var('firm_id');
  $hcid = $this->get_var('hcid');
  
  if($no_resep!="")
  {
    $sql = "SELECT a.kode_trans,a.no_resep,a.asal_pasien,a.norm,b.kode_brg,b.banyak,b.kode_satuan,b.signa,b.kode_trans_d,b.nama_barang,b.duration,b.status FROM transaksi_daily a
          JOIN transaksi_daily_d b ON (a.kode_trans=b.kode_trans)
          JOIN regpatient c ON (a.noreg_new=c.no_reg)                 
          WHERE a.no_resep = '$no_resep'
          ORDER BY b.kode_brg";
    #echo $sql;
    $rs = $base->dbquery($sql);
    $row = $this->get_var('row',0);
    $no =1;

    $result = '<rows>';
    $input = '';
    while(!$rs->EOF) 
    {
      $selected = $no==1?' selected="1"' : '';
      $kode_brg = $rs->fields['kode_brg'];
      $vitem = $rs->fields['nama_barang'];
      //$harga = $rs->fields['harga'];
      $qty = @floatval($rs->fields['banyak']);
      $sat = $rs->fields['kode_satuan'];
      $freq = substr($rs->fields['signa'],0,1);       
      $jmlhari = $rs->fields['duration'];
      $jdtotal = @intval($base->dbGetOne("select COALESCE(sum(b.banyak),0)
              from transaksi a, transaksi_d b
              where a.kode_trans = b.kode_trans
              and a.kode_trans_daily = ".$rs->fields['kode_trans']."
              and b.kode_brg = '".$kode_brg."'"));
      
/*      if($firm_id!=0 || $firm_id!='')
      {
        $res = $base->dbQuery("select a.selling FROM
                    mst_harga_perusahaan a
                    JOIN mst_barang b ON (a.kode_brg=b.kode_brg)
                    JOIN insurance_firm c ON (a.fgid=c.fgid)
                    JOIN hotel_class d ON (a.hcid=d.hcid)
                    WHERE b.kode_brg='$kode_brg' AND c.ifirm_id=$firm_id AND a.hcid=$hcid");
        if($res->numRows()>0)
        {
          $harga = $res->fields['selling'];
        }
        else
        {
          $harga = $base->dbGetOne("select a.selling FROM
                    mst_harga_perusahaan a
                    JOIN mst_barang b ON (a.kode_brg=b.kode_brg)
                    JOIN insurance_firm c ON (a.fgid=c.fgid)
                    JOIN hotel_class d ON (a.hcid=d.hcid)
                    WHERE b.kode_brg='$kode_brg' AND c.ifirm_id=$firm_id AND a.hcid=0");        
        }       
      }
      else
      {
        
        $harga = $base->dbGetOne("SELECT selling FROM mst_harga_perusahaan dd WHERE (trim(dd.kode_brg)=trim('$kode_brg') AND dd.fgid=1 AND dd.hcid=0) AS harga");
      
      }
*/            
      $status = $rs->fields['status'];
      $total = round($qty*$freq*$jmlhari,0);                
      /*$result = '<tr id="'.$no++.'" '.$selected.'>
          <td>'.$no.'
          <input type="hidden" name="kode_brg['.$no.']" id="kode_brg['.$no.']" value="'.$kode_brg.'">
          <input type="hidden" name="nama_brg['.$no.']" id="nama_brg['.$no.']" value="'.$vitem.'">
          <input type="hidden" name="harga['.$no.']" id="harga['.$no.']" value="'.$harga.'">
          <input type="hidden" name="qty['.$no.']" id="qty['.$no.']" value="'.$qty.'">
          <input type="hidden" name="satuan['.$no.']" id="satuan['.$no.']" value="'.$sat.'">              
          </td>   
          <td>'.$vitem.'&nbsp;</td>
          <td>'.$freq.'&nbsp;</td>
          <td>'.$qty.'&nbsp;</td>
          <td>'.$sat.'&nbsp;</td>
          <td>'.$jmlhari.'&nbsp;</td>
          <td>'.$total.'&nbsp;</td>
          <td>'.$jdhariini.'&nbsp;</td>
          <td>'.$jdtotal.'&nbsp;</td>
          <td>'.$status.'&nbsp;</td>
        </tr>';*/
          
      $result .= '<row id="'.$no.'" '.$selected.'>
              <cell>'.$no.'</cell>
              <cell>'.htmlentities($vitem).'</cell>
              <cell>'.$freq.'</cell>
              <cell>'.$qty.'</cell>
              <cell>'.trim($sat).'</cell>
              <cell>'.$jmlhari.'</cell>
              <cell>'.$total.'</cell>             
              <cell>'.$jdtotal.'</cell>
              <cell>'.$status.'</cell>              
            </row>';
      $rs->Movenext();
      $no++;
    }
    $result .= '</rows>';
  }
  header("Content-Type: text/xml");
  die($result); 
  }/*}}}*/
  
  function sub_dynamicComboDeptOTC($base)/*{{{*/
  {
    $opsi = $this->get_var('opsi');
    $pid = $_SESSION['userdata']->pid;
    $mode = $this->get_var('mode'); 
    $kode_gk = $this->get_var('kode_gk');
      
    $gudang = $base->dbGetOne("SELECT setup_value FROM global_setup WHERE setup_name='gudang_otc'");
    //gudang jadi per penjamin::OMNI roh
  //              $gudang = 225; //hardcode ke farmasi sentral reguler
 
    // jika admin 
    if($_SESSION['userdata']->is_admin=='t')
    {
      $gudang = rtrim($gudang, ';');
    }
    else
    {     
      $warehouse = $base->dbGetOne("SELECT gudang FROM web_users WHERE pid=$pid");
      $wh = unserialize($warehouse);
      // jika users tidak mempunyai gudang sama sekali maka
      if($warehouse=="")
      {
        $html .= "<script>
          alert(Anda tidak mempunyai access atau gudang belum diset');
          window.location.replace('?mod=apotek&".MYSID."');
        </script>";
        echo $html;
        die;
      }     
      elseif($mode!="" && $mode=="edit_resep" && !in_array($kode_gk, $wh))
      {
        $html .= "
          <script>
            alert('Anda tidak mempunyai access atau gudang belum diset');
            window.location.replace('?mod=apotek&cmd=transaksi_apotek&info=clear&".MYSID."');
          </script>";
        echo $html;
        die;
      }
    }
    
    
      $arr = explode(";",$gudang);
      $hasil = "";
    $qadd = ' AND kode_otoritas_d IN (';
    for($i=0;$i<count($arr);$i++)
    {
      if($_SESSION['userdata']->is_admin!='t' && is_array($wh))
      {
        for($j=0;$j<count($wh);$j++)
        {
          if($wh[$j]==$arr[$i])
          {
            $hasil .= $arr[$i];
            $qadd .= $arr[$i].',';
          }
        }
      }
      elseif($_SESSION['userdata']->is_admin=='t')
      {
        $qadd .= $arr[$i].',';
        $hasil .= $arr[$i];
      }
    }
    $qadd .= "0)";
    
    if($gudang!="" && $hasil=="")
    {
      $html .= "<script>
          alert('warehouse kosong Anda tidak mempunyai access atau gudang belum diset');
          window.location.replace('?mod=apotek&".MYSID."');
        </script>";
        echo $html;
        die;
    }
    
    $sql = "SELECT otoritas_d,kode_otoritas_d FROM mst_otoritas_d WHERE 1=1 $qadd ORDER BY kode_otoritas_d, is_apotek DESC";
    $rs = $base->dbquery($sql);
    
    $html = '<select name="kode_otoritas_d" id="kode_otoritas_d">';
    while(!$rs->EOF)
    {
      $html .= '<option value="'.$rs->fields['kode_otoritas_d'].'">'.$rs->fields['otoritas_d'].'</option>';
      $rs->movenext();
    }
    $html .= '</select>';
    
    $result = array(
          'html'    =>  $html,
          'gudang'  =>  $gudang
    );
    
    echo json_encode($result);
    die;    
  }/*}}}*/
  
  function sub_dynamicComboDept($base)/*{{{*/
  {   
  $gudang = $this->get_var('gudang');
  //var_dump($gudang);
  $mode = $this->get_var('mode');
  $asal = $this->get_var('asal');
  $kode_gk = $this->get_var('kode_gk');
  $tipe_rawat = $this->get_var('tipe_rawat');
  $pid = $_SESSION['userdata']->pid;
  $html = "";
  
  if($gudang == "" || $gudang=='undefined' || $gudang=='null')
  {
    $gudang = "";
  }
  
  if($mode!="" && $mode=='edit_resep')
  { 
    // Kalo aad kode_gk nya jadi ke kode_gk aja:OMNI
    if(!$kode_gk){
      if($asal=="Rawat Inap")
      {
        $opsi = 'gudang_ip';
        $gudang = $base->dbGetOne("SELECT setup_value FROM global_setup WHERE setup_name='$opsi'");
      }
      else{
        $opsi = 'gudang_op';
        $gudang = $base->dbGetOne("SELECT setup_value FROM global_setup WHERE setup_name='$opsi'");
      }
    }else $gudang = $kode_gk;
  }
  else{
      if($asal=="Rawat Inap" || $tipe_rawat == 'ip')
      {
        $opsi = 'gudang_ip';
        $gudang = $base->dbGetOne("SELECT setup_value FROM global_setup WHERE setup_name='$opsi'");
      }
      else{
        $opsi = 'gudang_op';
        $gudang = $base->dbGetOne("SELECT setup_value FROM global_setup WHERE setup_name='$opsi'");
      }
  }
  
  // jika admin 
  if($_SESSION['userdata']->is_admin=='t')
  {
    $gudang = rtrim($gudang, ';');
    if($gudang == "" || $gudang=='undefined' || $gudang=='null')
    {
      $html .= '<select name="kode_otoritas_d" id="kode_otoritas_d">';
      $html .= '<option value="0">--</option>';
      $html .= '</select>';
      echo $html;
      die;
    }
  }
  else
  {     
    $warehouse = $base->dbGetOne("SELECT gudang FROM web_users WHERE pid=$pid");
    $wh = unserialize($warehouse);
//myprint_r($wh);die();
    // jika users tidak mempunyai gudang sama sekali maka
    if($warehouse=="")
    {
      $html .= "<script>
        alert('warehouse kosong Anda tidak mempunyai access atau gudang belum diset');
        window.location.replace('?mod=apotek&".MYSID."');
      </script>";
      echo $html;
      die;
    }
    elseif($mode!="" && $mode=="edit_resep" && !in_array($kode_gk, $wh))
    {
//myprint_r($wh);
//echo $kode_gk;die();
      $html .= "
        <script>
          alert('Anda tidak mempunyai access atau gudang belum diset');
          window.location.replace('?mod=resep_pasien&cmd=transaksi_apotek&info=clear&".MYSID."');
        </script>";
      echo $html;
      die;
    }
  }
  
  $arr = explode(";",$gudang);
  $hasil = "";
  $qadd = ' AND kode_otoritas_d IN (';
  for($i=0;$i<count($arr);$i++)
  {   
    if($_SESSION['userdata']->is_admin!='t' && is_array($wh))
    {     
      for($j=0;$j<count($wh);$j++)
      {
        if($wh[$j]==$arr[$i])
        { 
          $hasil .= $arr[$i];         
          $qadd .= $arr[$i].',';
        }
      }
    }
    elseif($_SESSION['userdata']->is_admin=='t')
    {     
      $qadd .= $arr[$i].',';
      $hasil .= $arr[$i];
    }
  }
  $qadd .= "0)";
  //$qadd = ' AND kode_otoritas_d in (78)'  ;
//	echo $gudang ." - ".$hasil;die(); 
  if($gudang!="" && $hasil=="")
  {
    $html .= "<script>
        alert('warehouse kosong Anda tidak mempunyai access atau gudang belum diset');
        window.location.replace('?mod=apotek&".MYSID."');
      </script>";
      echo $html;
      die;
  }
  $addorderby = "";
  if($asal=='Rawat Inap'){
    $addorderby = " ASC";
  }else if($asal == 'Rawat Jalan'){
    $addorderby = " DESC";
  }
  
  $sql = "SELECT otoritas_d,kode_otoritas_d FROM mst_otoritas_d WHERE is_apotek='1' $qadd ORDER BY otoritas_d $addorderby ";  
  $rs = $base->dbquery($sql);
  
  $html = '<select name="kode_otoritas_d" id="kode_otoritas_d">';
  while(!$rs->EOF)
  {
    $html .= '<option value="'.$rs->fields['kode_otoritas_d'].'">'.$rs->fields['otoritas_d'].'</option>';
    $rs->movenext();
  }
  $html .= '</select>';
  
  echo $html;
  die;
  }/*}}}*/
   
  function sub_chooseRecipe($base)
  {
    $tpl = $base->_get_tpl('transaksi_farmasi_recipe_list.html');
  $tpl->defineDynamicBlock('row');
  $dp = new dateparse;
  
  $sql = "select b.pid, a.odid, c.no_reg, b.name_real, b.ph_nr1, b.sex, c.reg_date, f.name_short, a.resep 
          , c.is_inpatient, c.current_bed_nr as hbid, c.ifirm_id, e.pid as dr_id, e.nama as dr_luar 
      from ops_diagnosa a,person b,regpatient c,list_dokter e, department f
      where (a.status_resep='f' and a.is_check_resep='f') and a.regpid=c.regpid 
          and c.pid = b.pid and resep <> '' and a.doctor_id=e.pid and f.did=c.current_dept_nr 
      ORDER BY c.reg_date DESC
          --and date(a.diag_date)=date(now())";
  $p = new TeraNavbar($base,'row');
  $rs = $p->Execute($sql,$base->kcfg['maxnum'],15);
  $l = "";
  $links = $p->getlinks("all", "on");
  for ($y = 0; $y < count($links); $y++)
    $l .= $links[$y] . "&nbsp;&nbsp;";
  $tpl->assign('PREVNEXT',$l);
  
  $row = $this->get_var('row',0);
  $no = ($row*$base->kcfg['maxnum']) + 1;
  if(!$rs->EOF) while(!$rs->EOF) {
    if($rs->fields['is_inpatient']=='t') {
      $sqd = "SELECT class_name || ' ' || bed_prefix FROM vhotel_bed WHERE hbid=".$rs->fields['hbid'];
      $vdept = $base->dbGetOne($sqd);
      $asal = $base->getLang('Rawat Inap');
      $gudang = $base->dbGetOne("SELECT setup_value FROM global_setup WHERE setup_name='gudang_ip'");
    } else {
      $vdept = $rs->fields['name_short'];
      $asal = $base->getLang('Rawat Jalan');
      $gudang = $base->dbGetOne("SELECT setup_value FROM global_setup WHERE setup_name='gudang_op'");
    }
    
    if($rs->fields['ifirm_id']==0 || $rs->fields['ifirm_id']=='') {
      $tipe = 'PASIEN UMUM';
      $ifirm_name = '-';
    } else {
      $tipe = 'PASIEN PERUSAHAAN';
      $ifirm_name = $this->get_firm_name($base,$rs->fields['ifirm_id']);
    }
      
    $tpl->assignDynamic('row', array(     
      'selected'    =>  $no==1?' selected="1"' : '',
      'vno'     =>  $no++,
      'vnorm'     =>  $this->get_medical_record_id($rs->fields['pid']),
      'vodid'     =>  $rs->fields['odid'],
      'vno_reg'   =>  $rs->fields['no_reg'],
      'vnamapasien' =>  $rs->fields['name_real'],
      'vno_telp'    =>  $rs->fields['ph_nr1'],
      'vasal'     =>  $asal,
      'vtipe'     =>  $tipe,
      'vdept'     =>  $vdept,
      'vpenjamin'   =>  $ifirm_name,
      'vdr_id'    =>  $rs->fields['dr_id'],
      'vdr_luar'    =>  $rs->fields['dr_luar'],
      'vtgl_reg'    =>  $dp->dbtstamp2string($rs->fields['reg_date']),
      'vsex'      =>  $rs->fields['sex']=='m'?'male':'female',
      'vresep'    =>  htmlspecialchars($rs->fields['resep']),
      'vpid'    =>  $rs->fields['pid'],
      'vgudang' => $gudang,
    ));
    
    $tpl->parseConcatDynamic('row');
    $rs->moveNext();
  } else $tpl->assign('row', $base->getLang('Tidak ada data'));
  
  $tpl->assign(array(
    'No. RM'    =>  $base->getLang('No. RM'),
    'Tgl. Reg'    =>  $base->getLang('Tgl. Reg'),
    'Nama Pasien' =>  $base->getLang('Nama Pasien'),
    'Dept'      =>  $base->getLang('Dept'),
    'Nama Dokter' =>  $base->getLang('Nama Dokter'),
    'Resep'     =>  $base->getLang('Resep'),  
    'sid'     =>  MYSID 
    ));
  
    $this->tpl = $tpl;
  }
  
  function sub_detailResepPasien($base)
  {
    //$tpl = $base->_get_tpl('transaksi_farmasi_detailResepPasien.html');
  $odid = $this->get_var('odid');
  
  $sql = "SELECT resep FROM ops_diagnosa WHERE odid=$odid";
  $rs = $base->dbQuery($sql);
  
  /*$tpl->assign(array(
    'Resep'   =>  $base->getLang('Resep'),
    'vresep'  =>  htmlspecialchars($rs->fields['resep']),
  ));
  
  $this->tpl = $tpl;*/
  $resep = htmlspecialchars($rs->fields['resep']);
  $lresep = $base->getLang('Resep');
  $html = '<!-- start transaksi_farmasi_detailResepPasien -->
      <div id="listing">
      <table width="100%">
      <thead>
      <tr>
        <th>'.$lresep.'</th>
      </tr>
      </thead>
      <tbody>
      <tr>
        <td>
        <textarea name="resep" rows="5" style="width:100%;">'.$resep.'</textarea>
        </td>
      </tr>
      </tbody>
      </table>
      </div>
      <!-- end transaksi_farmasi_detailResepPasien -->';
  
  die($html);
  }
  
  function sub_autoRefreshResepUpdateStatus($base)
  {
    $odid = $this->get_var('odid');
  $sqlu = "UPDATE ops_diagnosa SET is_check_resep=true WHERE odid=$odid";
  #$ok = $base->dbQuery($sqlu); # SEMENTARA DITUTUP
    die('<script language="javascript">     
      window.close();
    </script>');
  }
  
  function _duplicate_record($kode_brg,$racikan=0, $formId)
  {
    $ada = false;
    $parentId = $this->get_var('parentid');
    if(is_array($_SESSION['input_brg_'.$formId]))
    {   
      foreach($_SESSION['input_brg_'.$formId] as $k=>$v)
      {
        if(!$racikan)
        {
          //echo $kode_brg." ".$v['kode_brg'];
          if($kode_brg == $v['kode_brg'])
        {
          $ada = true;
          break;
        }
        }
        elseif($racikan)
        {
        if($v['racikan'] && is_array($v['racikan'])) 
        {     
          foreach($v['racikan'] as $kk=>$vv)
          {
            // jika dalam satu group racikan
            $arr = explode("-",$vv['srowId']);
            $hitung = count($arr);  
            $srowId = ($hitung>2)?substr($vv['srowId'],0,-2):'';
            
            if($srowId!='' && $srowId==$parentId)
            {       
              if($kode_brg!='' && $kode_brg == $vv['kode_brg'])
                {
                $ada = true;
                break;
                }
            }
          }
        }
        }
      }
    }
    else return false;  
  
    return $ada;
  }

  function _getHargaStandar($base,$kode_brg)/*{{{*/
  {
    $harga = $base->dbGetOne("SELECT selling FROM mst_harga_perusahaan dd WHERE (rtrim(dd.kode_brg)=rtrim('".$kode_brg."') AND dd.fgid=1 AND dd.hcid=0) LIMIT 1");
    return $harga;
  }/*}}}*/

  function _getResep ($base) /*{{{*/
  {
    // get function _get_next_noresep modules.inc.php, biar seragam sama yg obat / alkes
    // hardcode ke false, karena kodenya R. R = RAJAL
    $no_resep = $this->_get_next_noresep($base, FALSE);

    return $no_resep;
  } /*}}}*/
    
  function _getResep_old($base)
  {
    $tipe = $this->get_var('asal_pasien');
    if($tipe=='Rawat Jalan') {
      $strkode = 'R'.date('Y').date('m');
    } else {
      $strkode = 'R'.date('Y').date('m');
    }
    
    //$sql = "select max(substr(no_resep,6)) as kode from transaksi where no_resep like '" . $strkode . "%'";
    $sql = "select max(substr(no_resep,6)) as kode from transaksi where substr(no_resep,1,7) ='".$strkode."'";
    
    $rs = $base->dbQuery($sql);
    
    $getKode = $strkode . "00001";
    if(!$rs->EOF) 
    {
      //$kode = substr($kode,2);
      if($rs->fields['kode']=='' || empty($rs->fields['kode'])) $no = 0;
      else $no = substr($rs->fields['kode'],2)+1;

      if($no<10) $getKode = $strkode . "0000" . $no;
      elseif($no<100) $getKode = $strkode . "000" . $no;
      elseif($no<1000) $getKode = $strkode . "00" . $no;
      elseif($no<10000) $getKode = $strkode . "0" . $no;
      else $getKode = $strkode . $no;
    } 
    return $getKode;
  }

  function sub_checkResep($base)

  {
    $kode = $this->get_var('kode_trans');
    //echo $kode;
    $rs = $base->dbQuery("SELECT noreg,kode_trans_d FROM transaksi_d a, transaksi b WHERE a.kode_trans=b.kode_trans AND a.kode_trans=$kode LIMIT 1 OFFSET 0");
    //$bill_id = $base->dbGetOne("SELECT kode_trans_d FROM transaksi_d WHERE kode_trans=$kode");
    $rsa = $base->dbGetOne("SELECT asal_pasien FROM transaksi WHERE kode_trans=$kode");
    
    $res = array(
      'msg' => '',
      'error' => 0,
      'is_inpatient'=>'f',
    );
    
    
    if($rs->numRows()>0)
    {   
      
        $bill_id = $rs->fields['kode_trans_d'];   
        $regpid  =  $rs->fields['noreg'];
        // untuk bill obat pake bphid=16
        $is_confirmed = $base->dbGetOne("SELECT bpid FROM bill_patient_row WHERE bphid=16 AND COALESCE(bpid,0) <> 0 AND bill_id=$bill_id AND lower(title)<>'retur'");   
        //if ($_SESSION['userdata']->pid == '1') var_dump($is_confirmed,$bill_id);  
        $res = array();

                //dikomen karena ini per regis
                // $returan        = $base->dbGetOne("select count(regpid) from gl_trans where regpid='".$regpid."' and gttid=55");
                //dirubah ke pengecekan berdasarkan no resep
                $noresep =  $base->dbGetOne("SELECT no_resep from transaksi where kode_trans = ".$kode);
                $returan = $base->dbGetOne("SELECT count(other_reff_code) FROM gl_transdetail WHERE other_reff_code = '".$noresep."' AND gttid = 55");
                if($returan >=1){
                      $msg = $base->getLang('Resep Tidak Bisa Di Edit Sudah Ada Retur Obat');
                      $res = array(
                          'msg' => $msg,
                          'error' => 1,
                        );
                }else{


        if($is_confirmed!='')
        {
          $msg = $base->getLang('You Cannot Edit Confirmed Bill');
          $res = array(
              'msg' => $msg,
              'error' => 1,
            );
        }
        else
        {
          if ($rsa =='Rawat Inap')
            { $msg = $base->getLang('You Cannot Edit Confirmed Bill');
              $res = array(
                  'msg' => $msg,
                  'error' => 0,
                );
            }
          else
          {
            $res = array(
              'msg' => '',
              'error' => 0,
            );
          }
        }
      }   
    }
    echo json_encode($res);
    die;
  }

  function sub_list_resep_lama($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('transaksi_apotek_list_resep.html');
    $tgl1 = $this->get_var('tgl1',date('d-m-Y'));
    $tgl2 = $this->get_var('tgl2',date('d-m-Y'));
    
    //if($_SESSION['userdata']->pid=='1')$base->db->debug = true;
    
    $kode_gk = $this->get_var('kode_gk','79');
    $nama_pasien = $this->get_var('nama_pasien');
    $pid = $this->get_var('pid');
        $status_bill = $this->get_var('status_bill','1');

    //XLS ATAU HTML ?
    if ($this->get_var('xls') == 'yes')
    {
      //echo "tgl1=".$tgl1." tgl2=".$tgl2." kode_gk=".$kode_gk." napas=".$nama_pasien." pid=".$pid." status_bill=".$status_bill;
          //die();
          $tpl->defineDynamicBlock(array('row','xlshide'));
      $tpl->Assign('xlshide','');
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename=stok_status_report.xls');

      $filename   = $base->kcfg['basedir']."/images/style.css";
      $fd     = fopen ($filename, "r");
      $css    = fread ($fd, filesize ($filename));
      fclose ($fd);
      $filename   = $base->kcfg['basedir']."assets/styles/reset.css";
      $fd     = fopen ($filename, "r");
      $css    .= fread ($fd, filesize ($filename));
      fclose ($fd);
      $filename   = $base->kcfg['basedir']."assets/styles/frame.css";
      $fd     = fopen ($filename, "r");
      $css    .= fread ($fd, filesize ($filename));
      fclose ($fd);
      $newtpl = $base->_get_tpl('one_var.html');
      $newtpl->assign('ONE'  , '<html><head><style>'.$css.'</style></head><body>');
      $newtpl->parseConcat();
    }
    else
    {
      $tpl->defineDynamicBlock(array('row'));
    }

    $sql = " SELECT b.otoritas_d AS nama_ruang,b.kode_otoritas_d AS kode_ruang 
         FROM mst_otoritas_d b WHERE is_apotek='1' ORDER BY otoritas_d DESC";
    $rs  = $base->dbquery($sql);  

    $tpl->assign(array(
        'TUTUP' => $base->getLang('Tutup'),
        'nama pasien'  => $base->getLang('Nama Pasien'),
        'ruangan'  => $base->getLang('Ruangan'),
        'SEMUA_GDG'  => $base->getLang('Semua'),
        'LIHAT'  => $base->getLang('Lihat'),
        'No'  => $base->getLang('NO'),
        'barang'  => $base->getLang('Kode Item'),
        'Nama'  => $base->getLang('Nama Pasien'),
        'GOL' => $base->getLang('Tipe Item'),
        'SAT' => $base->getLang('Satuan'),
        'AWAL' => $base->getLang('Awal'),
        'ADJ' => $base->getLang('Adjustment'),
        'IN' => $base->getLang('Masuk'),
        'OUT' => $base->getLang('Keluar'),
        'AKHIR' => $base->getLang('Akhir'),
        'brg'  => $brg,
        'tanggal' => $base->getLang('Tanggal'),
        'TERSEDIA'  => $base->getLang('Tersedia'),
        'DLM_PESANAN'  => $base->getLang('Dlm Pesanan'),
        'UNIT'  => $base->getLang('Satuan'),
        'EXP'  => $base->getLang('Expired'),
        'MIN'  => $base->getLang('Min Qty'),
        'FUNGSI'  => $base->getLang('Fungsi'),
        'EXP_TIME'=> $base->getLang('Jenis'),
        'TYPETRANS'=> $base->getLang('Type transaksi'),
        'TGLTRANS'=> $base->getLang('Tanggal Transaksi'),
        'combo_ruangan' => $rs->getMenu2('kode_gk',$kode_gk,false,false,0,"class='textbox' id='kode_gk'"),       
        'KODEGK' => $kode_gk,
        'KELBRG' => $kel_brg,
        'SID'=>MYSID,
        'tgl1' => $tgl1,
        'tgl2' => $tgl2,
        'KDBRG' => $kd_brg,
        'NMBRG'   => $this->get_var("nm_brg"),
        'noreg' => $base->getLang('No. Reg'),
        'norm' => $base->getLang('No. RM'),
        'noresep' => $base->getLang('No. Resep'),
        'nmdokter' => $base->getLang('Dokter'),
        'penjamin' => $base->getLang('Penjamin'),
          'asal'  => $base->getLang('Asal Pasien'),
          'HARGA' => $base->getLang('Harga'),
          'cancel resep' => $base->getLang('Yakin akan menghapus resep ini?'),
          'Search'  => $base->getLang('Cari'),
          'Add' => $base->getLang('Tambah'),
          'JMLPRINT' => $base->getLang('Jumlah di Print'),
          'USER' => $base->getLang('User Input'),
              'SEL1' => ($status_bill=='1')?'selected="selected"':'',
              'SEL2' => ($status_bill=='2')?'selected="selected"':'',
              'SEL3' => ($status_bill=='3')?'selected="selected"':'',
              'VRM'  => $pid,
              'VNAMA_PASIEN' => $nama_pasien,
          'STATUSBAYAR' => $base->getLang('Status'),
        ));

    $addsql = '';
    if ($kode_gk != '' && $kode_gk !='0')
    {
      $addsql = " AND a.kode_gk='$kode_gk' ";
    }   
    
    if ($nama_pasien != '')
    {
      //$addsql2 .= " AND a.reff_name='$nama_pasien'";
      $addsql2 .= " AND a.nama_pasien ILIKE '%$nama_pasien%'";
    }
    
    $pid = preg_replace("/\D/","",$pid); //change this to reflect medrec numbering format
    if($pid !='')
    {
      $chars = preg_split('//', $pid, -1, PREG_SPLIT_NO_EMPTY);
      foreach($chars as $k=>$v)
      {
        if($v>0)
        {
        $pid=substr($pid,$k);
        break;
        }
      }
      $addsql3 = " AND r.pid='$pid'";
    }
      

    $tglcek = explode("-",$tgl1);       
    $tglstart = $tglcek[2]."-".$tglcek[1]."-".$tglcek[0];
          
    $tglcek = explode("-",$tgl2);       
    $tglend = $tglcek[2]."-".$tglcek[1]."-".$tglcek[0];
    
    if($this->get_var('aksi')=='ok')
    {     
/*      $sql = "SELECT a.gltid,a.trans_date,b.reff_name     
          FROM gl_transdetail a
          LEFT JOIN gl_trans b ON (a.gltid=b.gltid)       
              WHERE 
              a.gttid IS NOT NULL AND a.kode_brg IS NOT NULL AND a.kode_gk IS NOT NULL AND a.vol IS NOT NULL            
              AND a.kode_satuan IS NOT NULL AND a.gttid=10
              $addsql                       
        AND DATE(a.trans_date) BETWEEN '$tglstart' AND '$tglend' $addsql2
        GROUP BY a.gltid,a.trans_date,b.reff_name";*/
            
            $addCondition ="";    
            //if($status_bill=='2') $addCondition = " AND bp.is_closed='f' ";
            //if($status_bill=='3') $addCondition = " AND bp.is_closed='t' ";
      $sql_old = "SELECT a.kode_trans_daily,a.no_resep,a.kode_trans,a.nama_pasien,a.tanggal,e.gltid,r.no_reg,r.pid,r.doctor_id,i.ifirm_name,r.is_inpatient
      ,xx.name_real, MAX(br.bill_id) AS bill_id, MAX(bp.bpid) AS bpid
          FROM transaksi a
            LEFT JOIN transaksi_d b ON (a.kode_trans = b.kode_trans)
            LEFT JOIN transaksi_puyer_d c ON (a.kode_trans = c.kode_trans)
            LEFT JOIN transaksi_puyer_d d ON (c.kode_trans_d = d.kode_trans_d)
            --LEFT JOIN gl_trans e ON (a.no_resep=e.reff_code)
            INNER JOIN gl_transdetail e ON (b.kode_trans_d=e.gttid_type AND e.gttid=10) 
            LEFT JOIN regpatient r ON (a.noreg=r.regpid) 
            LEFT JOIN insurance_firm i ON (r.ifirm_id=i.ifirm_id)
            LEFT JOIN person xx on a.create_id=xx.pid
                        LEFT JOIN (SELECT bill_id,bpid FROM bill_patient_row WHERE bphid=16 AND title<>'Retur') br ON (br.bill_id=b.kode_trans_d)
                        LEFT JOIN bill_patient bp ON(br.bpid=bp.bpid)                        
            WHERE DATE(a.tanggal) BETWEEN DATE('$tglstart') AND DATE('$tglend') $addsql2 $addsql $addsql3 $addCondition
            GROUP BY a.kode_trans_daily,a.no_resep,a.kode_trans,a.nama_pasien,a.tanggal,e.gltid,r.no_reg,r.pid,r.doctor_id,i.ifirm_name,r.is_inpatient,xx.name_real
            ORDER BY a.no_resep DESC";          
      $sql = "SELECT a.kode_trans_daily,a.no_resep,a.kode_trans,a.nama_pasien,a.tanggal,e.gltid,r.no_reg,r.pid,r.doctor_id,i.ifirm_name,r.is_inpatient
      ,xx.name_real
  ,
      (select z.is_closed
      from transaksi_d x
                join bill_patient_row y on y.bill_id=x.kode_trans_d and y.bphid=x.bphid
            join bill_patient z on y.bpid=z.bpid
      where x.kode_trans=a.kode_trans
      group by z.bpid, z.is_closed) as is_closed
          FROM transaksi a
            INNER JOIN gl_trans e ON (a.no_resep=e.reff_code AND e.gttid=10) 
            LEFT JOIN regpatient r ON (a.noreg=r.regpid) 
            LEFT JOIN insurance_firm i ON (r.ifirm_id=i.ifirm_id)
            LEFT JOIN person xx on a.create_id=xx.pid
            WHERE DATE(a.tanggal) BETWEEN DATE('$tglstart') AND DATE('$tglend')   $addsql2 $addsql $addsql3 $addCondition
            ORDER BY a.no_resep DESC";
      #$rs  = $base->dbQuery($sql);             
    //if($_SESSION['userdata']->pid==1) echo '<pre>'. $sql.'</pre>';
                    
      $p = new TeraNavbar($base);
      $p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...
      if ($this->get_var('xls') == 'yes')
      {
        $rs = $base->dbquery($sql); //ngga ada paging
      }
      else
      {
        $rs = $base->dbquery($sql); //$p->Execute($sql,($base->kcfg['maxnum']*2),($base->kcfg['maxnum']*2));
      }  
      
      while (!$rs->EOF)
      {
        $rowcount ++;
        break;
      }
      
      if ($rowcount>0)
      {
        $rs = $rs;
      }     
      
      $tpl->assign('PREVNEXT','');
      //$rs = $base->dbquery($sql);
      if ($rs->EOF)
      {
        $tpl->Assign('row','');
      }

      $tpl->assign("TITLE", $base->getLang('List Resep Pasien'));
      
        
      loadclass('dateparse');
      $dp = new dateparse;
      $i = 1;
      while (!$rs->EOF)
      {
        $tgl = date('Y-m-d',strtotime($rs->fields['tanggal']));
        $gltid = $rs->fields['gltid'];
                $kode_trans_daily = $rs->fields['kode_trans_daily'];
        $kode_trans = $rs->fields['kode_trans'];
        
        $total = $base->dbGetOne("SELECT SUM(jumlah) FROM transaksi_d WHERE kode_trans=".$kode_trans);
        
        if($rs->fields['is_inpatient']=='t') 
        {
          $asal = $base->getLang('Rawat Inap');
          $asl = 'ip';
          $harga = '';
        } 
        else if($rs->fields['pid']==0) 
        {
          $asal = $base->getLang('OTC');
          $asl = 'otc';
          $harga = $this->format_money($base,$total);
        }
        else
        {
          $asal = $base->getLang('Rawat Jalan');
          $asl = 'op';
          $harga = $this->format_money($base,$total);
        }
          
        $regpid = $rs->fields['no_reg'];
                
                //add icep
                $userlog = $_SESSION["userdata"]->real_name;
                //otorisasi akses di atur di configs, jika 't' maka otorisasi inidigunakan, jika 'f' berarti tidak
                $otorisasi = $base->dbGetOne("SELECT COALESCE(data,'f') FROM configs WHERE confname='auth_del_resep'");
        
                //end add icep
        if ($this->get_var('xls') != 'yes')
        {   
          $edit_ref="<a href=\"javascript:void(0);\" onclick=\"editThis('".$tgl."',".$gltid.",".$kode_trans.",".$rs->fields['no_reg'].",'".$asl."','edit_resep',".$kode_gk.");\"><img src=\"images/icon/note.gif\" border=\"0\" title=\"Edit Resep\" alt=\"Edit Resep\"></a>";
          //$del_ref="<a href=\"javascript:void(0);\" onclick=\"cancelResep(".$gltid.",".$kode_trans.",".$rs->fields['no_reg'].",'".$asl."',".$kode_gk.");\"><img src=\"images/icon/rejected.gif\" border=\"0\" title=\"Cancel Resep\" alt=\"Cancel Resep\"></a>";
          //$del_ref="<img src=\"images/icon/rejected.gif\" border=\"0\" title=\"Cancel Resep\" style=\"cursor: pointer;\" alt=\"Cancel Resep\" onclick=\"cancelResep(".$gltid.",".$kode_trans.",".$regpid.",'".$asl."',".$kode_gk.");\">";
          
                    //icep 200613, regpid = no_reg ingat!
                    //$del_ref="<img src=\"images/icon/rejected.gif\" border=\"0\" title=\"Cancel Resep\" style=\"cursor: pointer;\" alt=\"Cancel Resep\" onclick=\"otorisasiAkses(".$gltid.",".$kode_trans.",".$regpid.",'".$asl."',".$kode_gk.");\">";
                    if($otorisasi!='' && $otorisasi=='t'){
                        $del_ref="<img src=\"images/icon/rejected.gif\" border=\"0\" title=\"Cancel Resep\" style=\"cursor: pointer;\" alt=\"Cancel Resep\" onclick=\"if (confirm('Hapus resep ?')) { otorisasi('".$gltid."_".$kode_trans."_".$regpid."_".$asl."_".$kode_gk."_".$userlog."');return false;}\">";
                    }else{
                        $del_ref="<img src=\"images/icon/rejected.gif\" border=\"0\" title=\"Cancel Resep\" style=\"cursor: pointer;\" alt=\"Cancel Resep\" onclick=\"cancelResep(".$gltid.",".$kode_trans.",".$regpid.",'".$asl."',".$kode_gk.");\">";
                    }
                    //end icep
                    $prev_ref="<a href=\"javascript:void(0);\" onclick=\"NewWindow('?mod=resep_pasien_noheader&cmd=printPreview&tgl=".$tgl."&kode=".$kode_trans."&mode=printPreview&gltid=".$gltid."&kode_gk=".$kode_gk."&asl=".$asl."&".MYSID."', 'DaftarDosis', 1024, 800, 'yes');\"><img src=\"images/icon/PrintPreview.gif\" border=\"0\" title=\"Print Preview\" alt=\"Print Preview\"></a>";
          $etiket="<a href=\"javascript:void(0);\" onclick=\"NewWindow('?mod=resep_pasien_noheader&cmd=jmlPrint&tgl=".$tgl."&kode=".$kode_trans."&mode=printEtiket&gltid=".$gltid."&kode_gk=".$kode_gk."&asl=".$asl."&".MYSID."', 'etiket', 800, 400, 'yes');\"><img src=\"images/icon/tb_print.png\" border=\"0\" title=\"Print Etiket\" alt=\"Print Etiket\"></a>";
          $lresep="<a href=\"javascript:void(0);\" onclick=\"NewWindow('?mod=resep_pasien_noheader&cmd=printResep&tgl=".$tgl."&kode=".$kode_trans."&mode=printResep&gltid=".$gltid."&kode_trans_daily=".$kode_trans_daily."&kode_gk=".$kode_gk."&asl=".$asl."&".MYSID."', 'resep', 1024, 800, 'yes');\"><img src=\"images/icon/printButton.png\" border=\"0\" title=\"Print Salinan Resep\" alt=\"Print Salinan Resep\"></a>";
          
          $resepe="<a href=\"javascript:void(0);\" onclick=\"NewWindow('?mod=resep_pasien_noheader&cmd=printResepElektronik&tgl=".$tgl."&kode=".$kode_trans."&mode=printElektronik&gltid=".$gltid."&kode_gk=".$kode_gk."&asl=".$asl."&".MYSID."', 'resep', 1024, 800, 'yes');\"><img src=\"images/icon/bubble-jet-printer-icon.png\" border=\"0\" title=\"Print Resep\" alt=\"Print Resep\"></a>";
          $freetext="<a href=\"javascript:void(0);\" onclick=\"NewWindow('?mod=resep_pasien_noheader&cmd=freeTextResep&tgl=".$tgl."&kode=".$kode_trans."&mode=printElektronik&gltid=".$gltid."&kode_gk=".$kode_gk."&kode_trans_daily=".$kode_trans_daily."&asl=".$asl."&".MYSID."', 'resep', 600, 500, 'yes');\"><img src=\"images/icon/documents.gif\" border=\"0\" title=\"Free Text Resep\" alt=\"Free Text Resep\"></a>";
          $resepaotoprint="<a href=\"javascript:void(0);\" onclick=\"cekBayar('".$tgl."',".$gltid.",".$kode_trans.",".$rs->fields['no_reg'].",'".$asl."','edit_resep',".$kode_gk.");\"> <img src=\"images/print.gif\" border=\"0\" title=\"Print Resep Ke Farmasi\" alt=\"Print Resep Ke Farmasi\"></a>";
          
          $penjualan="<a href=\"javascript:void(0);\" onclick=\"NewWindow('?mod=resep_pasien_noheader&cmd=print_penjualan_resep&kode_trans=".$kode_trans."&".MYSID."', 'penjualan_resep', 600, 600, 'yes');\"><img src=\"images/icon/print[1].gif\" border=\"0\" title=\"Print penjualan resep\" alt=\"Print penjualan resep\"></a>";
          
                    $hutang='';
          if ($this->_is_order($base,$kode_trans)==true)
          {   
             $hutang="&nbsp;&nbsp;<img src=\"images/mark2.gif\" border=\"0\" title=\"Hutang pasien\" style=\"cursor: pointer;\" alt=\"Hutang pasien\" onclick=\"add_hutang(".$kode_trans.");\">";
          }
          $tambahan_link = '';
          if($asl=='ip' && ($rs->fields['kode_trans_daily']!='' && $rs->fields['kode_trans_daily']!=0))
          {
            $sterima="<a href=\"javascript:void(0);\" onclick=\"NewWindow('?mod=resep_pasien_noheader&cmd=printSerahterima&tgl=".$tgl."&kode=".$kode_trans."&mode=printSerah&gltid=".$gltid."&kode_gk=".$kode_gk."&asl=".$asl."&".MYSID."', 'etiket', 1024, 800, 'yes');\"><img src=\"images/icon/print-icon24.png\" border=\"0\" title=\"Print Serah Terima\" alt=\"Print Serah Terima\"></a>";
            $tambahan_link .= "&nbsp;".$sterima;
          }
          else if($asl=='op')
          {
            $tambahan_link .= "&nbsp;".$resepe."&nbsp;".$freetext;
          }
          else if($asl=='otc')
          {
            $tambahan_link .= "&nbsp;".$resepe;
          }
          $tambahan_link .= "&nbsp;".$resepaotoprint;
        }
                
          //if($_SESSION['userdata']->pid=='1') var_dump($rs->fields['bill_id']);
        $tpl->assignDynamic('row', array(
          'VNO'       => $i,
          'VNAMA'     => $rs->fields['nama_pasien'],
          'VTGL'      => $dp->dbtstamp2stringlong($rs->fields['tanggal']),
          'VFUNGSI'   => $edit_ref."&nbsp;".$prev_ref."&nbsp;".$etiket."&nbsp;".$lresep.$tambahan_link."&nbsp;".$penjualan.'&nbsp;'.$hutang,
                    'VDEL'      => $del_ref,
          'VNORM'   => $this->get_medical_record_id($rs->fields['pid']),
          'VNOREG'  => $rs->fields['no_reg'],
          'VNORESEP'  => $rs->fields['no_resep'],
          'VDOKTER' => $this->_get_doctor_name($base,$rs->fields['doctor_id']),
          'VPENJAMIN' => $rs->fields['ifirm_name'],
          'VHARGA'  => $harga,
                    //'VBILL'     => ($rs->fields['bill_id']=='')?'Belum Bayar':'Sudah Bayar',
          'VASAL'   => $asal,
          'VUSER'   => $rs->fields['name_real'],
          'VPRINT'  => '<input type="text" name="jml['.$i.']" id="jml['.$i.']" value="1" size="1" style="text-align:right">',
                    'STATUS_BILL'=> ($rs->fields['bill_id']!='')?"Sudah Bayar":"Belum Bayar",
          'VSTATUSBAYAR'=>$rs->fields['is_closed']=='t'?$base->getLang('Lunas'):$base->getLang('Belum Lunas'),
        ));
        $tpl->parseConcatDynamic('row');
        $rs->moveNext();
        $i++;
      }
      }
      else
      {
        $tpl->Assign(array('row'=>'','TITLE'=>$base->getLang('List Resep Pasien'),'PREVNEXT'=>''));
      }
    
    if ($this->get_var('xls') == 'yes')
    {
      $tpl->assign("PREVNEXT"," ");  
      $newtpl->assign("PREVNEXT"," ");  
      $newtpl->assign('ONE',$tpl,'template');
      $newtpl->parseConcat();
      $newtpl->assign('ONE','</body></html>');
      $newtpl->parseConcat();
      $newtpl->echoParsedPage();
      exit;
    }
    $this->tpl = $tpl;
  }/*}}}*/

  function sub_list_resep($base)/*{{{*/
  {
		// if($this->S['userdata']->pid == '1') $base->db->debug = 1;
    $tgl1 = $this->get_var('tgl1',date('d-m-Y'));
    $tgl2 = $this->get_var('tgl2',date('d-m-Y'));
    
    //if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;
    
    $kode_gk = $this->get_var('kode_gk','79');
    $nama_pasien = $this->get_var('nama_pasien');
    $pid = $this->get_var('pid');
        $status_bill = $this->get_var('status_bill','1');
    $kodeUser = $this->get_var('kodeUser');
    $all_gud = $this->get_var('all_gud');
    $tipe_pasien = $this->get_var('tipe_pasien');
    $tipe_penjamin = $this->get_var('tipe_penjamin');
    $print = $this->get_var('print');
    $doctor_id = $this->get_var('doctor_id');
    $status_id = $this->get_var('status_id');
    $jamin = $this->get_var('jamin');
    $status_obat = $this->get_var('status_obat');
    $tgk = $this->get_var('tgk', '', 'txt');

    //XLS ATAU HTML ?
    if ($this->get_var('xls') == 'yes')
    {
      $tpl = $base->_get_tpl('transaksi_apotek_list_resep_print.html');
      $tpl->defineDynamicBlock(array('row','xlshide'));
      $tpl->Assign('xlshide','');
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename=stok_status_report.xls');

      $filename   = $base->kcfg['basedir']."/images/style.css";
      $fd     = fopen ($filename, "r");
      $css    = fread ($fd, filesize ($filename));
      fclose ($fd);
      $filename   = $base->kcfg['basedir']."assets/styles/reset.css";
      $fd     = fopen ($filename, "r");
      $css    .= fread ($fd, filesize ($filename));
      fclose ($fd);
      $filename   = $base->kcfg['basedir']."assets/styles/frame.css";
      $fd     = fopen ($filename, "r");
      $css    .= fread ($fd, filesize ($filename));
      fclose ($fd);
      $newtpl = $base->_get_tpl('one_var.html');
      $newtpl->assign('ONE'  , '<html><head><style>'.$css.'</style></head><body>');
      $newtpl->parseConcat();
    }else if($print=='yes'){
      $tpl = $base->_get_tpl('transaksi_apotek_list_resep_print.html');
      $tpl->defineDynamicBlock(array('row'));
    }
    else
    {
      $tpl = $base->_get_tpl('transaksi_apotek_list_resep.html');
      $tpl->defineDynamicBlock(array('row'));
    }

    $sql = " SELECT b.otoritas_d AS nama_ruang,b.kode_otoritas_d AS kode_ruang 
         FROM mst_otoritas_d b WHERE is_apotek='1' OR kode_otoritas_d=1 ORDER BY otoritas_d ASC";
    $rs  = $base->dbquery($sql);
    
    $sql_user = "SELECT name_real, pid  
                  FROM person 
                  WHERE pid < 0 AND is_nurse = TRUE
                  ORDER BY LOWER(name_real)";
    $rsuser  = $base->dbquery($sql_user);
    $cb_user = $rsuser->GetMenu2('kodeUser',$this->get_var('kodeUser'),true,false,0,'class="textbox" id="kodeUser"'); 
    
    $sql_dokter = "SELECT nama, pid FROM list_dokter ORDER BY nama";
    $rs_dokter = $base->dbQuery($sql_dokter);   
    $cb_dokter = $rs_dokter->getMenu2("doctor_id",$doctor_id,true,0,false,"id=doctor_id");

    $sql_status = "SELECT 'Lunas' AS desc , 't' AS id UNION ALL
            SELECT 'Belum Lunas' AS desc , 'f' AS id";
    $rs_status = $base->dbQuery($sql_status);   
    $cb_status = $rs_status->getMenu2("status_id", $status_id, true, false, 0, "class='textbox' id='status_id'");
    
    /*$sql_jamin = "SELECT 'UMUM' as desc , 0 as id UNION ALL
               SELECT 'JKN / BPJS' as desc , 1 as id UNION ALL
               SELECT 'KONTRAKTOR' as desc , 2 as id ";*/
    $sql_jamin = "SELECT 'UMUM' AS ifirm_name, -1 AS ifirm_id UNION
          SELECT ifirm_name, ifirm_id FROM insurance_firm
          ORDER BY ifirm_name";
    $rs_jamin = $base->dbquery($sql_jamin);
    $cb_penjamin = $rs_jamin->getMenu2('jamin',$jamin,true,0,true,'class="textbox" id="jamin" ');

    $rs_723 = $base->dbQuery("SELECT 'Resep 7 hari' as label, 7 as val union all select 'Resep 23 hari' as label, 23 as val");
    
    if($all_gud=='t'){
      $is_disabled = 'disabled';
    }
    if ($tipe_pasien!=''){
      if($tipe_pasien=='inap'){
        $select1 = "";
        $select2 = "selected";
        $select3 = "";
        $select4 = "";
      }else if($tipe_pasien=='jalan') {
        $select1 = "";
        $select2 = "";
        $select3 = "selected";
        $select4 = "";
      }else {
        $select1 = "";
        $select2 = "";
        $select3 = "";
        $select4 = "selected";
      }
    }else{
      $select1 = "selected";
      $select2 = "";
      $select3 = "";
      $select4 = "";
    }
    
    if($tipe_penjamin=='t'){
      $sel1 = '';
      $sel2 = 'selected';
      $sel3 = '';
    }else if($tipe_penjamin=='f'){
      $sel1 = '';
      $sel2 = '';
      $sel3 = 'selected';
    }else{
      $sel1 = 'selected';
      $sel2 = '';
      $sel3 = '';
    }

    $tpl->assign(array(
        'TUTUP' => $base->getLang('Tutup'),
        'nama pasien'  => $base->getLang('Nama Pasien'),
        'ruangan'  => $base->getLang('Ruangan'),
        'SEMUA_GDG'  => $base->getLang('Semua'),
        'LIHAT'  => $base->getLang('Lihat'),
        'No'  => $base->getLang('NO'),
        'barang'  => $base->getLang('Kode Item'),
        'Nama'  => $base->getLang('Nama Pasien'),
        'GOL' => $base->getLang('Tipe Item'),
        'SAT' => $base->getLang('Satuan'),
        'AWAL' => $base->getLang('Awal'),
        'ADJ' => $base->getLang('Adjustment'),
        'IN' => $base->getLang('Masuk'),
        'OUT' => $base->getLang('Keluar'),
        'AKHIR' => $base->getLang('Akhir'),
        'brg'  => $brg,
        'tanggal' => $base->getLang('Tanggal'),
        'TERSEDIA'  => $base->getLang('Tersedia'),
        'DLM_PESANAN'  => $base->getLang('Dlm Pesanan'),
        'UNIT'  => $base->getLang('Satuan'),
        'EXP'  => $base->getLang('Expired'),
        'MIN'  => $base->getLang('Min Qty'),
        'FUNGSI'  => $base->getLang('Fungsi'),
        'EXP_TIME'=> $base->getLang('Jenis'),
        'TYPETRANS'=> $base->getLang('Type transaksi'),
        'TGLTRANS'=> $base->getLang('Tanggal Transaksi'),
        'combo_ruangan' => $rs->getMenu2('kode_gk',$kode_gk,false,false,0,"class='textbox' id='kode_gk' ".$is_disabled.""),
        'KODEGK' => $kode_gk,
        'KELBRG' => $kel_brg,
        'SID'=>MYSID,
        'tgl1' => $tgl1,
        'tgl2' => $tgl2,
        'KDBRG' => $kd_brg,
        'NMBRG'   => $this->get_var("nm_brg"),
        'noreg' => $base->getLang('No. Reg'),
        'norm' => $base->getLang('No. RM'),
        'noresep' => $base->getLang('No. Resep'),
        'nmdokter' => $base->getLang('Dokter'),
        'penjamin' => $base->getLang('Penjamin'),
          'asal'  => $base->getLang('Asal Pasien'),
          'HARGA' => $base->getLang('Harga'),
          'cancel resep' => $base->getLang('Yakin akan menghapus resep ini?'),
          'Search'  => $base->getLang('Cari'),
          'Add' => $base->getLang('Tambah'),
          'JMLPRINT' => $base->getLang('Jumlah di Print'),
          'USER' => $base->getLang('User Input'),
              'SEL1' => ($status_bill=='1')?'selected="selected"':'',
              'SEL2' => ($status_bill=='2')?'selected="selected"':'',
              'SEL3' => ($status_bill=='3')?'selected="selected"':'',
              'VRM'  => $pid,
              'VNAMA_PASIEN' => $nama_pasien,
          'STATUSBAYAR' => $base->getLang('Status'),
        'CUSER' =>  $cb_user,
        'CBDOKTER'  =>  $cb_dokter,
        'CBSTATUS'  =>  $cb_status,
        'CB_PENJAMIN' =>  $cb_penjamin,
        'CHECKED' => ($all_gud=='t')?'checked':'',
        'GUDANG'  => $base->getLang('Gudang'),
        'TIPE_BAYAR'  => $base->getLang('Tipe Bayar'),
        'select1' =>  $select1,
        'select2' =>  $select2,
        'select3' =>  $select3,
        'select4' =>  $select4,
        'sel1'  => $sel1,
        'sel2'  => $sel2,
	'sel3'  => $sel3,
	'select1_tgk' => $tgk == '' ? 'selected' : '',
	'select2_tgk' => $tgk == 'sudah' ? 'selected' : '',
	'select3_tgk' => $tgk == 'belum' ? 'selected' : '',
        'cb_723' => $rs_723->getMenu2('status_obat',$status_obat,true,false,1,'id="status_obat"')
        ));


    if($all_gud=='t'){
      $kode_gk = '';
    }
    $addsql = '';
    if ($kode_gk != '' && $kode_gk !='0')
    {
      $addsql = " AND a.kode_gk='$kode_gk' ";
    }   
    
    if ($nama_pasien != '')
    {
      //$addsql2 .= " AND a.reff_name='$nama_pasien'";
      $addsql2 .= " AND a.nama_pasien ILIKE '%$nama_pasien%'";
    }
    if ($kodeUser!=''){
      $addsql2 .= " AND a.create_id = ".$kodeUser;
    }
    
    $pid = preg_replace("/\D/","",$pid); //change this to reflect medrec numbering format
    if($pid !='')
    {
      $chars = preg_split('//', $pid, -1, PREG_SPLIT_NO_EMPTY);
      foreach($chars as $k=>$v)
      {
        if($v>0)
        {
        $pid=substr($pid,$k);
        break;
        }
      }
      $addsql3 = " AND r.pid='$pid'";
    }
      
    if($tipe_pasien!=''){
      if($tipe_pasien == 'inap'){
        $addsql .= " AND r.is_inpatient = 't'";
      }else if($tipe_pasien == 'jalan'){
        $addsql .= " AND r.is_inpatient = 'f' AND r.pid <> 0";
      }else {
        $addsql .= " AND r.pid = 0";
      }
    }
    
    if($tipe_penjamin=='t'){
      $addsql .= " AND r.ifirm_id=6561";
    }else if($tipe_penjamin=='f'){
      $addsql .= " AND (r.ifirm_id<>6561 OR r.ifirm_id IS NULL)";
    }else{
      $addsql .= " ";
    }
    
    if($doctor_id !='' ){
      $addsql .= " AND r.doctor_id=$doctor_id";
    }else{
      $addsql .= "";
    }

    if ($status_id)
      $addsql_level2 = " AND COALESCE(dd.is_closed,FALSE) = '$status_id' ";
 
    if ($jamin != '') {
      if ($jamin == -1)
        $addsql .= " AND COALESCE(r.ifirm_id, 0) = 0";
      else
        $addsql .= " AND r.ifirm_id = ".$jamin;
    }

    if($tgk == 'sudah'){
	$addsql .= " AND tgk.kode_trans_farmasi IS NOT NULL";
    }else if($tgk == 'belum'){
	$addsql  .= " AND tgk.kode_trans_farmasi IS NULL";
    }

    $tglcek = explode("-",$tgl1);       
    $tglstart = $tglcek[2]."-".$tglcek[1]."-".$tglcek[0];
          
    $tglcek = explode("-",$tgl2);       
    $tglend = $tglcek[2]."-".$tglcek[1]."-".$tglcek[0];

    if($status_obat!='')
    {
      $ifirm_bpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='ifirm_bpjs' ");

      if($status_obat =='7')
      $addsql .= " AND r.ifirm_id=".$ifirm_bpjs." AND (SELECT count(z.kode_trans) FROM transaksi_d z WHERE a.kode_trans=z.kode_trans AND z.status_obat is null) > 0";
      elseif($status_obat=='23')
      $addsql .= " AND r.ifirm_id=".$ifirm_bpjs." AND (SELECT count(z.kode_trans) FROM transaksi_d z WHERE a.kode_trans=z.kode_trans AND z.status_obat=1) > 0";
    }

    
    if($this->get_var('aksi')=='ok')
    {     
/*      $sql = "SELECT a.gltid,a.trans_date,b.reff_name     
          FROM gl_transdetail a
          LEFT JOIN gl_trans b ON (a.gltid=b.gltid)       
              WHERE 
              a.gttid IS NOT NULL AND a.kode_brg IS NOT NULL AND a.kode_gk IS NOT NULL AND a.vol IS NOT NULL            
              AND a.kode_satuan IS NOT NULL AND a.gttid=10
              $addsql                       
        AND DATE(a.trans_date) BETWEEN '$tglstart' AND '$tglend' $addsql2
        GROUP BY a.gltid,a.trans_date,b.reff_name";*/
            
            $addCondition ="";    
            //if($status_bill=='2') $addCondition = " AND bp.is_closed='f' ";
            //if($status_bill=='3') $addCondition = " AND bp.is_closed='t' ";
      /*$sql_old = "SELECT a.kode_trans_daily,a.no_resep,a.kode_trans,a.nama_pasien,a.tanggal,e.gltid,r.no_reg,r.pid,r.doctor_id,i.ifirm_name,r.is_inpatient
      ,xx.name_real, MAX(br.bill_id) AS bill_id, MAX(bp.bpid) AS bpid
          FROM transaksi a
            LEFT JOIN transaksi_d b ON (a.kode_trans = b.kode_trans)
            LEFT JOIN transaksi_puyer_d c ON (a.kode_trans = c.kode_trans)
            LEFT JOIN transaksi_puyer_d d ON (c.kode_trans_d = d.kode_trans_d)
            --LEFT JOIN gl_trans e ON (a.no_resep=e.reff_code)
            INNER JOIN gl_transdetail e ON (b.kode_trans_d=e.gttid_type AND e.gttid=10) 
            LEFT JOIN regpatient r ON (a.noreg=r.regpid) 
            LEFT JOIN insurance_firm i ON (r.ifirm_id=i.ifirm_id)
            LEFT JOIN person xx on a.create_id=xx.pid
                        LEFT JOIN (SELECT bill_id,bpid FROM bill_patient_row WHERE bphid=16 AND title<>'Retur') br ON (br.bill_id=b.kode_trans_d)
                        LEFT JOIN bill_patient bp ON(br.bpid=bp.bpid)                        
            WHERE DATE(a.tanggal) BETWEEN DATE('$tglstart') AND DATE('$tglend') $addsql2 $addsql $addsql3 $addCondition
            GROUP BY a.kode_trans_daily,a.no_resep,a.kode_trans,a.nama_pasien,a.tanggal,e.gltid,r.no_reg,r.pid,r.doctor_id,i.ifirm_name,r.is_inpatient,xx.name_real
            ORDER BY a.no_resep DESC";    */

      // SQL LAMA (20210210)
      /*$sql = "SELECT a.kode_trans_daily,a.no_resep,a.kode_trans,a.nama_pasien,a.tanggal,e.gltid,r.no_reg,r.pid,r.doctor_id,i.ifirm_name,r.is_inpatient
          ,xx.name_real
        ,
          (select z.is_closed
            from transaksi_d x
                join bill_patient_row y on y.bill_id=x.kode_trans_d and y.bphid=x.bphid
              join bill_patient z on y.bpid=z.bpid
            where x.kode_trans=a.kode_trans
            group by z.bpid, z.is_closed limit 1) as is_closed
          ,h.otoritas_d as gudang
          ,(CASE WHEN r.ins_pay_type=0 
          THEN (CASE WHEN r.ifirm_id IS NULL THEN array_to_string(array(SELECT  zz.pay_type::text
                      from transaksi_d x
                      join bill_patient_row y on y.bill_id=x.kode_trans_d and y.bphid=x.bphid
                      join bill_patient z on y.bpid=z.bpid
                      join bill_patient_payment zz on z.bpid = zz.bpid
                      where x.kode_trans=a.kode_trans AND zz.pay_type <> 5
                      group by zz.pay_type),',')  ELSE 3::text END) 
          ELSE array_to_string(array(SELECT  zz.pay_type::text
              from transaksi_d x
              join bill_patient_row y on y.bill_id=x.kode_trans_d and y.bphid=x.bphid
              join bill_patient z on y.bpid=z.bpid
              join bill_patient_payment zz on z.bpid = zz.bpid
              where x.kode_trans=a.kode_trans AND zz.pay_type <> 5 
              group by zz.pay_type),',') END) as tipe_bayar 
              ,a.kode_gk
        FROM transaksi a
        INNER JOIN gl_trans e ON (a.no_resep=e.reff_code AND e.gttid=10) 
        LEFT JOIN regpatient r ON (a.noreg=r.regpid) 
        LEFT JOIN insurance_firm i ON (r.ifirm_id=i.ifirm_id)
        LEFT JOIN person xx on a.create_id=xx.pid
        LEFT JOIN mst_otoritas_d h ON h.kode_otoritas_d = a.kode_gk
        WHERE DATE(a.tanggal) BETWEEN DATE('$tglstart') AND DATE('$tglend')   $addsql2 $addsql $addsql3 $addCondition
        ORDER BY a.no_resep DESC";*/
      #$rs  = $base->dbQuery($sql);             
    // if($_SESSION['userdata']->pid==1) echo '<pre>'. $sql.'</pre>';
    
    
      // level 1 (list resepnya)
      $sql = "SELECT a.kode_trans_daily,a.no_resep,a.kode_trans,a.nama_pasien,a.tanggal,e.gltid,r.no_reg,r.pid,r.doctor_id, doc.name_real as doctor_name,i.ifirm_name,r.is_inpatient
          ,xx.name_real
          ,h.otoritas_d as gudang
          ,a.kode_gk,r.current_dept_nr, a.asal_pasien, r.dsid,a.waktu_selesai_jkn
					, r.ifirm_id
					, (SELECT count(z.kode_trans) FROM transaksi_d z WHERE a.kode_trans=z.kode_trans AND z.status_obat=1) as status_obat
					,a.noreg,r.vip_position_reg as vip_position
        FROM transaksi a
        INNER JOIN gl_trans e ON (a.no_resep=e.reff_code AND e.gttid=10) 
        LEFT JOIN regpatient r ON (a.noreg=r.regpid) 
        LEFT JOIN person doc on r.doctor_id= doc.pid
        LEFT JOIN insurance_firm i ON (r.ifirm_id=i.ifirm_id)
        LEFT JOIN person xx on a.create_id=xx.pid
	LEFT JOIN mst_otoritas_d h ON h.kode_otoritas_d = a.kode_gk
	LEFT JOIN transaksi_tanggapan_kuisioner tgk ON tgk.kode_trans_farmasi = a.kode_trans
        WHERE DATE(a.tanggal) BETWEEN '$tglstart' AND '$tglend'   $addsql2 $addsql $addsql3 $addCondition 
        ORDER BY a.no_resep DESC";

    //level 2 (cek status bayar, status order(hutang), dan total resep)
    $sql = "SELECT aa.kode_trans_daily, aa.no_resep, aa.kode_trans, aa.nama_pasien,aa.tanggal,aa.gltid,aa.no_reg,aa.pid,aa.doctor_id, aa.doctor_name, 
            aa.ifirm_name,aa.is_inpatient ,aa.name_real,aa.gudang ,aa.kode_gk, aa.current_dept_nr
            , SUM(bb.jumlah) as total_resep
            , MAX(CASE WHEN bb.is_order IS TRUE THEN 1 ELSE 0 END) as is_order
            , COALESCE(dd.is_closed,FALSE) as is_closed
            , dd.bpid, aa.asal_pasien
            -- B: mobile_jknv2_new
            , aa.dsid
            , aa.waktu_selesai_jkn 
            -- E: mobile_jknv2_new
	    , aa.ifirm_id, aa.status_obat,aa.noreg,aa.vip_position
        FROM (".$sql.") aa
           JOIN transaksi_d bb ON aa.kode_trans = bb.kode_trans
           JOIN bill_patient_row cc ON cc.bill_id= bb.kode_trans_d and bb.bphid=cc.bphid AND lower(cc.title)<>'retur'
           LEFT JOIN bill_patient dd ON cc.bpid = dd.bpid
        WHERE 1=1 AND bb.kode_reuse IS NULL $addsql_level2
        GROUP BY aa.kode_trans_daily, aa.no_resep, aa.kode_trans, aa.nama_pasien,aa.tanggal,aa.gltid,aa.no_reg,aa.pid,aa.doctor_id, aa.doctor_name, 
            aa.ifirm_name,aa.is_inpatient ,aa.name_real,aa.gudang ,aa.kode_gk, aa.current_dept_nr, dd.bpid,aa.asal_pasien
            -- B: mobile_jknv2_new
            , aa.dsid
            , aa.waktu_selesai_jkn 
            -- E: mobile_jknv2_new
						, aa.ifirm_id, aa.status_obat,aa.noreg,aa.vip_position
        ORDER BY aa.no_resep DESC";

    // level 3 (cek jenis bayar)
    $sql = "SELECT aaa.kode_trans_daily, aaa.no_resep, aaa.kode_trans, aaa.nama_pasien,aaa.tanggal,aaa.gltid,aaa.no_reg,aaa.pid,aaa.doctor_id, aaa.doctor_name, 
            aaa.ifirm_name,aaa.is_inpatient ,aaa.name_real,aaa.gudang ,aaa.kode_gk, aaa.current_dept_nr
            , aaa.total_resep, aaa.is_order, aaa.is_closed, aaa.bpid, aaa.asal_pasien
            , (CASE WHEN aaa.ifirm_name IS NOT NULL THEN 
                    3::varchar 
                  ELSE 
                      array_to_string(array_agg(bbb.pay_type::varchar), ',') 
                  END) as tipe_bayar
            -- B: mobile_jknv2_new
            , aaa.dsid
            , aaa.waktu_selesai_jkn 
            -- E: mobile_jknv2_new
						, aaa.ifirm_id, aaa.status_obat,aaa.noreg,aaa.vip_position
        FROM (".$sql.") aaa
            LEFT JOIN bill_patient_payment bbb ON aaa.bpid = bbb.bpid
        GROUP BY aaa.kode_trans_daily, aaa.no_resep, aaa.kode_trans, aaa.nama_pasien,aaa.tanggal,aaa.gltid,aaa.no_reg,aaa.pid,aaa.doctor_id, aaa.doctor_name, 
            aaa.ifirm_name,aaa.is_inpatient ,aaa.name_real,aaa.gudang ,aaa.kode_gk, aaa.current_dept_nr
            , aaa.total_resep, aaa.is_order, aaa.is_closed, aaa.bpid, aaa.asal_pasien
            -- B: mobile_jknv2_new
            , aaa.dsid
            , aaa.waktu_selesai_jkn 
            -- E: mobile_jknv2_new
						, aaa.ifirm_id, aaa.status_obat,aaa.noreg,aaa.vip_position
        ORDER BY aaa.no_resep DESC";
                    
      $p = new TeraNavbar($base);
      $p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...
      if ($this->get_var('xls') == 'yes')
      {
        $rs = $base->dbquery($sql); //ngga ada paging
      }
      else
      {
        $rs = $base->dbquery($sql); //$p->Execute($sql,($base->kcfg['maxnum']*2),($base->kcfg['maxnum']*2));
      }  
      
      while (!$rs->EOF)
      {
        $rowcount ++;
        break;
      }
      
      if ($rowcount>0)
      {
        $rs = $rs;
      }     
      
      $tpl->assign('PREVNEXT','');
      //$rs = $base->dbquery($sql);
      if ($rs->EOF)
      {
        $tpl->Assign('row','');
      }

      //$tpl->assign("TITLE", $base->getLang('List Resep Pasien'));
      $tpl->assign("TITLE", $base->getLang('Daftar Resep Pasien')); // andri faj
        
      loadclass('dateparse');
      $dp = new dateparse;
      $i = 1;
      $no_resep = '';
      $tot_harga = 0;
      while (!$rs->EOF)
      { 
        $tgl = date('Y-m-d',strtotime($rs->fields['tanggal']));
        $gltid = $rs->fields['gltid'];
                $kode_trans_daily = $rs->fields['kode_trans_daily'];
        $kode_trans = $rs->fields['kode_trans'];
        
        $total = $base->dbGetOne("SELECT SUM(jumlah) FROM transaksi_d WHERE kode_trans=".$kode_trans);
        $kode_gk = $rs->fields['kode_gk'];
        $tipe_bayar = explode(',',$rs->fields['tipe_bayar']);
        //var_dump($tipe_bayar);
        $no_resep = $rs->fields['no_resep'];
        foreach($tipe_bayar as $kk => $vv){
          //1=cash,2=creditcard,3=asuransi,4=company,5=uangmuka,6=all_discount,7=transfer,8=balikin um dgn kartu kredit,9=deposit via CC, 10=piutang karyawan
          if($vv==1){
            $val_bayar = "Cash";
          }else if($vv==2){
            $val_bayar = "Kartu Kredit";
          }else if($vv==3){
            $val_bayar="Asuransi";
          }else if($vv==4){
            $val_bayar="Perusahaan";
          }else if($vv==5){
            $val_bayar="Uang Muka";
          }else if($vv==6){
            $val_bayar="Discount All";
          }else if($vv==7){
            $val_bayar="Transfer";
          }else if($vv==8){
            $val_bayar="Kembali UM CC";
          }else if($vv==9){
            $val_bayar="Deposit via CC";
          }else if($vv==10){
            $val_bayar="Dijamin Dokter/Pegawai";
          
          }else{
            $val_bayar="Belum Bayar";
          }
          
            $value_bayar .= $val_bayar.",";
            
        }
        
        $value_bayar = rtrim($value_bayar,',');
        
        if($rs->fields['is_inpatient']=='t') 
        {
          $asal = $base->getLang('Rawat Inap');
          $asl = 'ip';
          //$harga = ''; dicomment atas request tgl 14 11 2013
          $harga = $this->format_money($base,$total);
        } 
        else if($rs->fields['pid']==0) 
        {
          $asal = $base->getLang('OTC');
          $asl = 'otc';
          $harga = $this->format_money($base,$total);
        }
        else
        {
          $asal = $base->getLang('Rawat Jalan');
          $asl = 'op';
          $harga = $this->format_money($base,$total);
        }

        $asal = $rs->fields['asal_pasien'];
          
        $regpid = $rs->fields['no_reg'];
                
                //add icep
                $userlog = $_SESSION["userdata"]->real_name;
                //otorisasi akses di atur di configs, jika 't' maka otorisasi inidigunakan, jika 'f' berarti tidak
                $otorisasi = $base->dbGetOne("SELECT COALESCE(data,'f') FROM configs WHERE confname='auth_del_resep'");
								$tpl->assign('OTORISASI_DEL', $otorisasi);
        
                //end add icep
        if ($this->get_var('xls') != 'yes')
        {   
          if($all_gud!='t'){
            // $edit_ref="<a href=\"javascript:void(0);\" onclick=\"editThis('".$tgl."',".$gltid.",".$kode_trans.",".$rs->fields['no_reg'].",'".$asl."','edit_resep',".$kode_gk.");\"><img src=\"images/icon/note.gif\" style=\"float:none\" border=\"0\" title=\"Edit Resep\" alt=\"Edit Resep\"></a>";
            $edit_ref="<a href=\"javascript:void(0);\" onclick=\"editThis('".$tgl."',".$gltid.",".$kode_trans.",".$rs->fields['no_reg'].",'".$asl."','edit_resep',".$kode_gk.");\"><i title=\"Edit Resep\" class=\"fas fa-edit fa-lg\"></i></a>";
          }else{
            $edit_ref=""; 
          }
          //$del_ref="<a href=\"javascript:void(0);\" onclick=\"cancelResep(".$gltid.",".$kode_trans.",".$rs->fields['no_reg'].",'".$asl."',".$kode_gk.");\"><img src=\"images/icon/rejected.gif\" border=\"0\" title=\"Cancel Resep\" alt=\"Cancel Resep\"></a>";
          //$del_ref="<img src=\"images/icon/rejected.gif\" border=\"0\" title=\"Cancel Resep\" style=\"cursor: pointer;\" alt=\"Cancel Resep\" onclick=\"cancelResep(".$gltid.",".$kode_trans.",".$regpid.",'".$asl."',".$kode_gk.");\">";
          
                    //icep 200613, regpid = no_reg ingat!
                    //$del_ref="<img src=\"images/icon/rejected.gif\" border=\"0\" title=\"Cancel Resep\" style=\"cursor: pointer;\" alt=\"Cancel Resep\" onclick=\"otorisasiAkses(".$gltid.",".$kode_trans.",".$regpid.",'".$asl."',".$kode_gk.");\">";
                    if($otorisasi!='' && $otorisasi=='t'){
                        $del_ref="<img src=\"images/icon/rejected.gif\" style=\"float:none\" border=\"0\" title=\"Cancel Resep\" style=\"cursor: pointer;\" alt=\"Cancel Resep\" onclick=\"if (confirm('Hapus resep ?')) { otorisasi('".$gltid."_".$kode_trans."_".$regpid."_".$asl."_".$kode_gk."_".$userlog."');return false;}\">";
                    }else{
                        $del_ref="<img src=\"images/icon/rejected.gif\" style=\"float:none\" border=\"0\" title=\"Cancel Resep\" style=\"cursor: pointer;\" alt=\"Cancel Resep\" onclick=\"cancelResep(".$gltid.",".$kode_trans.",".$regpid.",'".$asl."',".$kode_gk.");\">";
                    }
                    //end icep
                    // $prev_ref="<a href=\"javascript:void(0);\" onclick=\"NewWindow('?mod=resep_pasien_noheader&cmd=printPreview&tgl=".$tgl."&kode=".$kode_trans."&mode=printPreview&gltid=".$gltid."&kode_gk=".$kode_gk."&asl=".$asl."&".MYSID."', 'DaftarDosis', 1024, 800, 'yes');\"><img src=\"images/icon/PrintPreview.gif\" style=\"float:none\" border=\"0\" title=\"Print Preview\" alt=\"Print Preview\"></a>";
                    $prev_ref="<a href=\"javascript:void(0);\" onclick=\"NewWindow('?mod=resep_pasien_noheader&cmd=printPreview&tgl=".$tgl."&kode=".$kode_trans."&mode=printPreview&gltid=".$gltid."&kode_gk=".$kode_gk."&asl=".$asl."&".MYSID."', 'DaftarDosis', 1024, 800, 'yes');\"><i title=\"Print Preview\" class=\"fas fa-search fa-lg\"></i></a>";

					if($rs->fields['vip_position']){
          $style = "color:red";
        }else{
          $style = "";
        }
					 $cat_pen= "<a href=\"javascript:void(0);\" onclick=\"NewWindow('index.php?mod=patient_noheader&cmd=catatan_penting&regpid=".$rs->fields['noreg']."&pid=".$rs->fields['pid']."&".MYSID."', 'copy_resep', 600, 600, 'yes');\"><i class=\"fas fa-clipboard fa-lg\" style=\"float:none;".$style."\" border=\"0\" title=\"Catatan Penting\"/></i></a>";




          // $etiket="<a href=\"javascript:void(0);\" onclick=\"NewWindow('?mod=resep_pasien_noheader&cmd=jmlPrint&tgl=".$tgl."&kode=".$kode_trans."&mode=printEtiket&gltid=".$gltid."&kode_gk=".$kode_gk."&asl=".$asl."&".MYSID."', 'etiket', 800, 400, 'yes');\"><img src=\"images/icon/tb_print.png\" style=\"float:none\" border=\"0\" title=\"Print Etiket\" alt=\"Print Etiket\"></a>";
          $etiket="<a href=\"javascript:void(0);\" onclick=\"NewWindow('?mod=resep_pasien_noheader&cmd=jmlPrint&tgl=".$tgl."&kode=".$kode_trans."&mode=printEtiket&gltid=".$gltid."&kode_gk=".$kode_gk."&asl=".$asl."&".MYSID."', 'etiket', 800, 400, 'yes');\"><i title=\"Print Etiket\" class=\"fas fa-ticket-alt fa-lg\"></i></a>";
          /*$lresep="<a href=\"javascript:void(0);\" onclick=\"NewWindow('?mod=resep_pasien_noheader&cmd=printResep&tgl=".$tgl."&kode=".$kode_trans."&mode=printResep&gltid=".$gltid."&kode_trans_daily=".$kode_trans_daily."&kode_gk=".$kode_gk."&asl=".$asl."&".MYSID."', 'resep', 1024, 800, 'yes');\"><img src=\"images/icon/printButton.png\" style=\"float:none\" border=\"0\" title=\"Print Salinan Resep\" alt=\"Print Salinan Resep\"></a>";*/
          $lresep = "";
          
          /*$resepe="<a href=\"javascript:void(0);\" onclick=\"NewWindow('?mod=resep_pasien_noheader&cmd=printResepElektronik&tgl=".$tgl."&kode=".$kode_trans."&mode=printElektronik&gltid=".$gltid."&kode_gk=".$kode_gk."&asl=".$asl."&".MYSID."', 'resep', 1024, 800, 'yes');\"><img src=\"images/icon/bubble-jet-printer-icon.png\" style=\"float:none\" border=\"0\" title=\"Print Resep\" alt=\"Print Resep\"></a>";*/
          $resepe = "";
          // $freetext="<a href=\"javascript:void(0);\" onclick=\"NewWindow('?mod=resep_pasien_noheader&cmd=freeTextResep&tgl=".$tgl."&kode=".$kode_trans."&mode=printElektronik&gltid=".$gltid."&kode_gk=".$kode_gk."&kode_trans_daily=".$kode_trans_daily."&asl=".$asl."&".MYSID."', 'resep', 600, 500, 'yes');\"><img src=\"images/icon/documents.gif\" style=\"float:none\" border=\"0\" title=\"Free Text Resep\" alt=\"Free Text Resep\"></a>";
          $freetext="<a href=\"javascript:void(0);\" onclick=\"NewWindow('?mod=resep_pasien_noheader&cmd=freeTextResep&tgl=".$tgl."&kode=".$kode_trans."&mode=printElektronik&gltid=".$gltid."&kode_gk=".$kode_gk."&kode_trans_daily=".$kode_trans_daily."&asl=".$asl."&".MYSID."', 'resep', 600, 500, 'yes');\"><i title=\"Free Text Resep\" class='fas fa-clipboard fa-lg'></i></a>";
          /*$resepaotoprint="<a href=\"javascript:void(0);\" onclick=\"cekBayar('".$tgl."',".$gltid.",".$kode_trans.",".$rs->fields['no_reg'].",'".$asl."','edit_resep',".$kode_gk.");\"> <img src=\"images/print.gif\" style=\"float:none\" border=\"0\" title=\"Print Resep Ke Farmasi\" alt=\"Print Resep Ke Farmasi\"></a>";*/
          $resepaotoprint = "";
          
          // $penjualan="<a href=\"javascript:void(0);\" onclick=\"NewWindow('cetak.php?mod=resep_pasien_noheader&cmd=print_penjualan_resep&kode_trans=".$kode_trans."&".MYSID."', 'penjualan_resep', 600, 600, 'yes');\"><img src=\"images/icon/print[1].gif\" style=\"float:none\" border=\"0\" title=\"Print penjualan resep\" alt=\"Print penjualan resep\"></a>";
          // $penjualan .= "<a href=\"javascript:void(0);\" onclick=\"NewWindow('cetak.php?mod=resep_pasien_noheader&cmd=print_penjualan_resep&from=copy&&kode_trans=".$kode_trans."&".MYSID."', 'penjualan_resep', 600, 600, 'yes');\"><img src=\"images/icon/print[1].gif\" style=\"float:none\" border=\"0\" title=\"Print Copy Resep\" alt=\"Print Copy Resep\"></a>"; 
          $penjualan="<a href=\"javascript:void(0);\" onclick=\"NewWindow('cetak.php?mod=resep_pasien_noheader&cmd=print_penjualan_resep&kode_trans=".$kode_trans."&".MYSID."', 'penjualan_resep', 600, 600, 'yes');\"><i title=\"Print Penjualan Resep\" class=\"fas fa-file-alt fa-lg\"></i></a>";
          // $penjualan .= "&nbsp; <a href=\"javascript:void(0);\" onclick=\"NewWindow('cetak.php?mod=resep_pasien_noheader&cmd=print_penjualan_resep&from=copy&&kode_trans=".$kode_trans."&".MYSID."', 'penjualan_resep', 600, 600, 'yes');\"><i title=\"Print Copy Resep\" class=\"fas fa-copy fa-lg\"></i></a>";

          // B: CEK JIKA KUISIONER BELUM DIISI, OTC, DAN RANAP
          $db_kuisioner = "SELECT b.kode_trans_farmasi, d.did, c.regpid
                            FROM transaksi a
                            LEFT JOIN transaksi_tanggapan_kuisioner b ON b.kode_trans_farmasi = a.kode_trans
                            LEFT JOIN regpatient c ON c.regpid = a.noreg
                            LEFT JOIN department d ON d.did = c.current_dept_nr
                            WHERE a.kode_trans=".$kode_trans;
          $rs_kuisioner = $base->dbquery($db_kuisioner);
          $kuisioner_color = "";
          $kuisioner_hidden = "";

          if($kode_trans != $rs_kuisioner->fields['kode_trans_farmasi']){
            $kuisioner_color .= "red";
            if($this->get_medical_record_id($rs->fields['pid']) == 'OTC'){
              $kuisioner_hidden .= "none";
            }
          } else {
            $kuisioner_color .= "green";
          }
          // E: CEK JIKA KUISIONER BELUM DIISI, OTC, DAN RANAP

          $kuisioner = "<a href=\"javascript:void(0);\" onclick=\"NewWindow('?mod=resep_pasien_noheader&cmd=tanggapan_kuisioner&pid=".$pid."&regpid=".$rs_kuisioner->fields['regpid']."&kode_trans=".$kode_trans."&".MYSID."', 'tanggapan_kuisioner', 'fullscreen=yes');\"><i title=\"Tanggapan Kuisioner\" class=\"fas fa-folder-open fa-lg\" style=\"color:".$kuisioner_color."; display:".$kuisioner_hidden."\"></i></a>";
          
                    $hutang='';
          if ($this->_is_order($base,$kode_trans)==true)
          {   
             $hutang="&nbsp;&nbsp;<img src=\"images/mark2.gif\" style=\"float:none\" border=\"0\" title=\"Hutang pasien\" style=\"cursor: pointer;\" alt=\"Hutang pasien\" onclick=\"add_hutang(".$kode_trans.");\">";
          }
          $tambahan_link = '';
          if($asl=='ip' && ($rs->fields['kode_trans_daily']!='' && $rs->fields['kode_trans_daily']!=0))
          {
            /*$sterima="<a href=\"javascript:void(0);\" onclick=\"NewWindow('?mod=resep_pasien_noheader&cmd=printSerahterima&tgl=".$tgl."&kode=".$kode_trans."&mode=printSerah&gltid=".$gltid."&kode_gk=".$kode_gk."&asl=".$asl."&".MYSID."', 'etiket', 1024, 800, 'yes');\"><img src=\"images/icon/print-icon24.png\" style=\"float:none\" border=\"0\" title=\"Print Serah Terima\" alt=\"Print Serah Terima\"></a>";*/
            $sterima = "";
            $tambahan_link .= "&nbsp;".$sterima;
          }
          else if($asl=='op')
          {
            $tambahan_link .= "&nbsp;".$resepe.$freetext;
          }
          else if($asl=='otc')
          {
            $tambahan_link .= "&nbsp;".$resepe;
          }
          $tambahan_link .= "&nbsp;".$resepaotoprint;

          if($rs->fields['pid'] == 0 && (preg_match("/[KLINIK]*/", $rs->fields['nama_pasien']) OR preg_match("/[RS]*/", $rs->fields['nama_pasien'])))
          {

            // $kwitansi_blank = "<a href=\"javascript:void(0);\" onclick=\"NewWindow('?mod=resep_pasien_noheader&cmd=printBlankKwitansi&kode=".$kode_trans."&".MYSID."', 'blank_kwitansi', 600, 400, 'yes');\"><img src=\"images/icon/etiket.gif\" style=\"float:none\" width=\"21\" border=\"0\" title=\"Print Serah Terima\" alt=\"Print Blank Kwitansi\"></a>";
            $kwitansi_blank = "<a href=\"javascript:void(0);\" onclick=\"NewWindow('?mod=resep_pasien_noheader&cmd=printBlankKwitansi&kode=".$kode_trans."&".MYSID."', 'blank_kwitansi', 600, 400, 'yes');\"><i title=\"Print Serah Terima OTC\" class=\"fas fa-file-excel fa-lg\"></i></a>";
            
          }
          else
          {

            $kwitansi_blank = "";
            
          }

  }
    // $serah = "<a href=\"#\" onclick=\"popFullScreen('?mod=resep_pasien_noheader&cmd=printSerahterima&tgl=".$tgl."&kode=".$kode_trans."&kode_gk=".$kode_gk."&mode=printSerah&RSEDELWEIS_TRN=mt7e78apl1sfgdoag4r6ecqp03');\"><img src=\"images/icon/printer.png\" border=\"0\" name=\"serah_terima\" id=\"serah_terima\" alt=\"Print Lembar Serah Terima\" title=\"Print Lembar Serah Terima\" style=\"cursor: pointer; width:17px; height: 17px;\"></a>";
    $serah = "<a href=\"#\" onclick=\"popFullScreen('?mod=resep_pasien_noheader&cmd=printSerahterima&tgl=".$tgl."&kode=".$kode_trans."&kode_gk=".$kode_gk."&mode=printSerah&RSEDELWEIS_TRN=mt7e78apl1sfgdoag4r6ecqp03');\"><i title=\"Print Lembar Serah Terima\" class=\"fas fa-paste fa-lg\"></i></a>";
    // $telaah="<a href=\"javascript:void(0);\" onclick=\"NewWindow('cetak.php?mod=resep_pasien_noheader&cmd=print_penjualan_resep&kode_trans=".$kode_trans."&from=telaah&".MYSID."', 'penjualan_resep', 600, 600, 'yes');\"><img src=\"images/print.gif\" style=\"float:none\" border=\"0\" title=\"Print Telaah Resep\" alt=\"Print Telaah Resep\"></a>";
    $telaah="<a href=\"javascript:void(0);\" onclick=\"NewWindow('cetak.php?mod=resep_pasien_noheader&cmd=print_penjualan_resep&kode_trans=".$kode_trans."&from=telaah&".MYSID."', 'penjualan_resep', 600, 600, 'yes');\"><i title=\"Print Telaah Resep\" class=\"fas fa-clipboard-check fa-lg\"></i></a>";
    // $print_resep="<a href=\"javascript:void(0);\" onclick=\"NewWindow('cetak.php?mod=resep_pasien_noheader&cmd=print_copy_resep_baru&from=copy&kode_trans=".$kode_trans_daily."&from=telaah&".MYSID."', 'penjualan_resep', 600, 600, 'yes');\"><img src=\"images/icon/print[1].gif\" style=\"float:none\" border=\"0\" title=\"Print Resep\" alt=\"Print Resep\"></a>";
    $print_resep="<a href=\"javascript:void(0);\" onclick=\"NewWindow('cetak.php?mod=resep_pasien_noheader&cmd=print_copy_resep_baru&from=copy&kode_trans=".$kode_trans_daily."&from=telaah&".MYSID."', 'penjualan_resep', 600, 600, 'yes');\"><i title=\"Print Resep\" class=\"fas fa-print fa-lg\"></i></a>";




        //B: mobile_jknv2_new
        if($rs->fields['waktu_selesai_jkn'] == '' && $rs->fields['dsid'] != ''){
          /*
            $selesai_resep = "<a href=\"javascript:void(0);\" onclick=\"if(confirm('Resep sudah selesai dan di berikan ke pasien ?')){NewWindow('cetak.php?mod=resep_pasien_noheader&cmd=selesai_layanan_farmasi&kode_trans=".$kode_trans."&".MYSID."', 'selesai_layanan_farmasi', 600, 600, 'yes');}else {return false}\"><img src=\"img/system/icons/insurance.png\" style=\"float:none\" border=\"0\" title=\"Selesai Layanan Farmasi\" alt=\"Selesai Layanan Farmasi\"></a>";
           */

          $selesai_resep="<a style='display:none;' href=\"javascript:void(0);\" onclick=\"if(confirm('Resep sudah selesai dan di berikan ke pasien ?')){NewWindow('cetak.php?mod=resep_pasien_noheader&cmd=selesai_layanan_farmasi&kode_trans=".$kode_trans."&".MYSID."', 'selesai_layanan_farmasi', 600, 600, 'yes');}else {return false}\"><i title=\"Selesai Layanan Farmasi\" class=\"fas fa-edit fa-lg\"></i></a>";
        }else{
          $selesai_resep = "";
        }
        //E: mobile_jknv2_new

          //if($_SESSION['userdata']->pid=='1') var_dump($rs->fields['bill_id']);
        $tpl->assignDynamic('row', array(
          //KEBUTUHAN POPUP BARU
          'tgl' => $tgl,
          'kode_trans' => $kode_trans,
          'kode_gk' => $kode_gk,
          'kode_trans_daily' => $kode_trans_daily,
          'gltid' => $gltid,
          'asl' => $asl,
          //KEBUTUHAN POPUP BARU

          'VNO'       => $i,
          'VNAMA'     => $rs->fields['nama_pasien'],
          'VTGL'      => $dp->dbtstamp2stringlong($rs->fields['tanggal']),
          // 'VFUNGSI'   => $kwitansi_blank."&nbsp;".$edit_ref."&nbsp;".$prev_ref."&nbsp;".$etiket."&nbsp;".$lresep.$tambahan_link."&nbsp;".$penjualan."&nbsp;".$hutang."&nbsp;".$serah."&nbsp;".$telaah."&nbsp;".$print_resep,
          'VFUNGSI'   => $edit_ref."&nbsp;&nbsp;".$etiket."&nbsp;&nbsp;".$penjualan."&nbsp;&nbsp;".$prev_ref.'&nbsp;'.$selesai_resep.'&nbsp;'.$kuisioner.'&nbsp;'.$cat_pen, //mobile_jknv2_new (tambah selesai_resep)
                    'VDEL'      => $del_ref,
          'VNORM'   => $this->get_medical_record_id($rs->fields['pid']),
          'VNOREG'  => $rs->fields['no_reg'],
          'VNORESEP'  => $rs->fields['no_resep'],
          'VDOKTER' => $this->_get_doctor_name($base,$rs->fields['doctor_id']),
          // 'VPENJAMIN' => $rs->fields['ifirm_name'],
          'VPENJAMIN' => $rs->fields['status_obat'] > 0 ? 'BPJS Obat [OBAT 23 Hari] ' :$rs->fields['ifirm_name'],
          'VHARGA'  => $harga,
                    //'VBILL'     => ($rs->fields['bill_id']=='')?'Belum Bayar':'Sudah Bayar',
          'VASAL'   => $asal,
          'VUSER'   => $rs->fields['name_real'],
          'VPRINT'  => '<input type="text" name="jml['.$i.']" id="jml['.$i.']" value="1" size="1" style="text-align:right">',
                    'STATUS_BILL'=> ($rs->fields['bill_id']!='')?"Sudah Bayar":"Belum Bayar",
        'VSTATUSBAYAR'=>$rs->fields['is_closed']=='t'?$base->getLang('Lunas'):$base->getLang('Belum Lunas'),
        'BG_LUNAS' => $rs->fields['is_closed']=='t' ? '#85bef0e0' :'',
          'VGUDANG' => $rs->fields['gudang'],
          'VTIPE_BAYAR' => $value_bayar,
          'BG_RESEP' => $rs->fields['status_obat'] > 0 ? '#afe3aa' :'',
        ));
        $tot_harga = $tot_harga + $total;
        $tpl->parseConcatDynamic('row');
        $rs->moveNext();
        $i++;
        $value_bayar = '';
      }
      $tpl->assign(array(
      'VJML_ROW'  => $i - 1,
      'VTOT_HARGA' => $this->format_money($base,$tot_harga),
      'VCITY'    => ucfirst(strtolower($base->dbGetOne("SELECT data FROM configs WHERE confname='city' "))),
      'VTGL'     => $dp->dbtstamp2string(date('Y-m-d')),
      'NM_PTG'   => $base->dbGetOne("SELECT name_real FROM person WHERE pid = ".$_SESSION['userdata']->pid),
      'KPL_FAR'  => $base->dbGetOne("SELECT data FROM configs WHERE confname='apoteker' "),
      'KD_FAR'   => $base->dbGetOne("SELECT data FROM configs WHERE confname='apotek_sp' "),
      ));
      }
      else
      {
        $tpl->Assign(array(
          'row'=>'',
          //'TITLE'=>$base->getLang('List Resep Pasien'),
          'TITLE'=>$base->getLang('Daftar Resep Pasien'), // andri faj
          'PREVNEXT'=>'',
          'VJML_ROW'  => 0,
        ));
      }
    
    if ($this->get_var('xls') == 'yes')
    {
      $tpl->assign("PREVNEXT"," ");  
      $newtpl->assign("PREVNEXT"," ");  
      $newtpl->assign('ONE',$tpl,'template');
      $newtpl->parseConcat();
      $newtpl->assign('ONE','</body></html>');
      $newtpl->parseConcat();
      $newtpl->echoParsedPage();
      exit;
    }
    $this->tpl = $tpl;
  }/*}}}*/  
  function sub_freeTextResep($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('freeTextResep.html');
    $tgl = $this->get_var('tgl');
    $kode = $this->get_var('kode');
    $gltid = $this->get_var('gltid');
    $kode_gk = $this->get_var('kode_gk');
    
    $tpl->assign(array(
        'TITLE'  => $base->getLang('Free Text Copy Resep'),
        'VTGL'   => $tgl,
        'VKODE'  => $kode,
        'VGLTID' => $gltid,
        'VGK'  => $kode_gk,
        'SID'  => MYSID,
        'VALERT' => $base->getLang('Resep Tidak Boleh Kosong'),
    ));
        
    $this->tpl = $tpl;
  }/*}}}*/
  
  function sub_outstanding($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('transaksi_apotek_outstanding_daily_resep.html');
    
    $base->db->debug = true;
    $tgl1 = $this->get_var('tgl1',date('d-m-Y'));
    $tgl2 = $this->get_var('tgl2',date('d-m-Y'));
    
    $kode_gk = $this->get_var('kode_gk');
    $nama_pasien = $this->get_var('nama_pasien');

    //XLS ATAU HTML ?
    if ($this->get_var('xls') == 'yes')
    {
      $tpl->defineDynamicBlock(array('row','xlshide'));
      $tpl->Assign('xlshide','');
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename=stok_status_report.xls');

      $filename   = $base->kcfg['basedir']."/images/style.css";
      $fd     = fopen ($filename, "r");
      $css    = fread ($fd, filesize ($filename));
      fclose ($fd);
      $filename   = $base->kcfg['basedir']."assets/styles/reset.css";
      $fd     = fopen ($filename, "r");
      $css    .= fread ($fd, filesize ($filename));
      fclose ($fd);
      $filename   = $base->kcfg['basedir']."assets/styles/frame.css";
      $fd     = fopen ($filename, "r");
      $css    .= fread ($fd, filesize ($filename));
      fclose ($fd);
      $newtpl = $base->_get_tpl('one_var.html');
      $newtpl->assign('ONE'  , '<html><head><style>'.$css.'</style></head><body>');
      $newtpl->parseConcat();
    }
    else
    {     
      $tpl->defineDynamicBlock(array("row"));
    }

    $sql = " SELECT b.otoritas_d AS nama_ruang,b.kode_otoritas_d AS kode_ruang 
         FROM mst_otoritas_d b WHERE is_apotek='1' ORDER BY otoritas_d DESC";
    $rs  = $base->dbquery($sql);

    $tpl->assign(array(
				'VPASIEN' => $nama_pasien,
        'TUTUP' => $base->getLang('Tutup'),
        'nama pasien'  => $base->getLang('Nama Pasien'),
        'ruangan'  => $base->getLang('Ruangan'),
        'SEMUA_GDG'  => $base->getLang('Semua'),
        'LIHAT'  => $base->getLang('Lihat'),
        'No'  => $base->getLang('NO'),
        'barang'  => $base->getLang('Kode Item'),
        'Nama'  => $base->getLang('Nama Pasien'),
        'GOL' => $base->getLang('Tipe Item'),
        'SAT' => $base->getLang('Satuan'),
        'AWAL' => $base->getLang('Awal'),
        'ADJ' => $base->getLang('Adjustment'),
        'IN' => $base->getLang('Masuk'),
        'OUT' => $base->getLang('Keluar'),
        'AKHIR' => $base->getLang('Akhir'),
        'brg'  => $brg,
        'tanggal' => $base->getLang('Tanggal'),
        'TERSEDIA'  => $base->getLang('Tersedia'),
        'DLM_PESANAN'  => $base->getLang('Dlm Pesanan'),
        'UNIT'  => $base->getLang('Satuan'),
        'EXP'  => $base->getLang('Expired'),
        'MIN'  => $base->getLang('Min Qty'),
        'FUNGSI'  => $base->getLang('Fungsi'),
        'EXP_TIME'=> $base->getLang('Jenis'),
        'TYPETRANS'=> $base->getLang('Type transaksi'),
        'TGLTRANS'=> $base->getLang('Tanggal Transaksi'),
        'combo_ruangan' => $rs->getMenu2('kode_gk',$kode_gk,false,false,0,"class='textbox' id='kode_gk'"),       
        'KODEGK' => $kode_gk,
        'KELBRG' => $kel_brg,
        'SID'=>MYSID,
        'tgl1' => $tgl1,
        'tgl2' => $tgl2,
        'KDBRG' => $kd_brg,
        'NMBRG'   => $this->get_var("nm_brg"),
        'noreg' => $base->getLang('No. Reg'),
        'norm' => $base->getLang('No. RM'),
        'noresep' => $base->getLang('No. Resep'),
        'nmdokter' => $base->getLang('Dokter'),
        'penjamin' => $base->getLang('Penjamin'),
        'asal'  => $base->getLang('Asal Pasien'),
        'HARGA' => $base->getLang('Harga'),
        'cancel resep' => $base->getLang('Yakin akan menghapus resep ini?'),
        'Search'  => $base->getLang('Cari'),
        'Add' => $base->getLang('Tambah'),
        'JMLPRINT' => $base->getLang('Jumlah di Print'),
        'STATUS' => $base->getLang('Status'),
        'BERIDOKTER' => $base->getLang('Jml diberi Dokter'),
        'BERIAPOTEK' => $base->getLang('Jml diberi Apotek'),
        'SISA'    => $base->getLang('Sisa'),
        'Item'    => $base->getLang('Item'),
        ));

    $addsql = '';
    if ($kode_gk != '' && $kode_gk !='0')
    {
      $addsql = " AND a.kode_gk='$kode_gk'";
    }   
    
    if ($nama_pasien != '')
    {
      //$addsql2 .= " AND a.reff_name='$nama_pasien'";
      $addsql2 .= " AND a.nama_pasien ILIKE '%$nama_pasien%'";
    }

    $tglcek = explode("-",$tgl1);       
    $tglstart = $tglcek[2]."-".$tglcek[1]."-".$tglcek[0];
          
    $tglcek = explode("-",$tgl2);       
    $tglend = $tglcek[2]."-".$tglcek[1]."-".$tglcek[0];
    
    if($this->get_var('aksi')=='ok')
    {     
/*      $sql = "SELECT a.gltid,a.trans_date,b.reff_name     
          FROM gl_transdetail a
          LEFT JOIN gl_trans b ON (a.gltid=b.gltid)       
              WHERE 
              a.gttid IS NOT NULL AND a.kode_brg IS NOT NULL AND a.kode_gk IS NOT NULL AND a.vol IS NOT NULL            
              AND a.kode_satuan IS NOT NULL AND a.gttid=10
              $addsql                       
        AND DATE(a.trans_date) BETWEEN '$tglstart' AND '$tglend' $addsql2
        GROUP BY a.gltid,a.trans_date,b.reff_name";*/     
      $sql = "SELECT  b.status,a.kode_trans,a.nama_pasien,a.tanggal,a.no_resep,c.pid as noreg
          ,f.class_name,f.room_location, e.ph_nr1,c.ifirm_id,e.name_real as dokter,c.no_reg,f.hcid
          ,c.doctor_id as dr_id,c.current_bed_nr as hbid,g.name_short,c.is_inpatient
          ,b.kode_brg,b.nama_barang,(b.banyak*b.jumlah*b.duration::integer)::integer as total_dokter
          ,(select COALESCE(sum(x.banyak),0) from transaksi z, transaksi_d x
          where z.kode_trans = x.kode_trans and z.kode_trans_daily = a.kode_trans
          and x.kode_brg = b.kode_brg)::integer as total_apotek
          FROM transaksi_daily a 
          JOIN transaksi_daily_d b ON (a.kode_trans=b.kode_trans) 
          JOIN regpatient c ON (a.noreg_new=c.no_reg) 
          JOIN person e ON (a.kode_dr=e.pid AND is_doctor='t') 
          JOIN vhotel_allbed f ON (c.current_bed_nr = f.hbid) 
          LEFT JOIN department g ON (g.did=c.current_bed_nr) 
          WHERE c.is_discharged='f' AND a.is_template IS FALSE 
          AND DATE(a.tanggal) BETWEEN '$tglstart' AND '$tglend' 
          $addsql2
          ORDER BY a.kode_trans";

      $rs  = $base->dbQuery($sql);

      #echo  $sql;

      $p = new TeraNavbar($base);
      $p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...
      if ($this->get_var('xls') == 'yes')
      {
        $rs = $base->dbquery($sql); //ngga ada paging
      }
      else
      {
        $rs = $base->dbquery($sql); //$p->Execute($sql,($base->kcfg['maxnum']*2),($base->kcfg['maxnum']*2));
      }  
      
      while (!$rs->EOF)
      {
        $rowcount ++;
        break;
      }
      
      if ($rowcount>0)
      {
        $rs = $rs;
      }     
      
      $tpl->assign('PREVNEXT','');
      //$rs = $base->dbquery($sql);
      if ($rs->EOF)
      {
        $tpl->Assign('row','');
      }

      $tpl->assign("TITLE", $base->getLang('Outstanding Daily Resep'));
      
        
      loadclass('dateparse');
      $dp = new dateparse;
      $i = 1;
      $kode_trans = '';
      while (!$rs->EOF)
      {       
        $tgl = date('Y-m-d',strtotime($rs->fields['tanggal']));
        $gltid = $rs->fields['gltid'];
        if($rs->fields['is_inpatient']=='t') 
        {
          $asal = $base->getLang('Rawat Inap');
          $asl = 'ip';
          $harga = '';
        } 
        else if($rs->fields['pid']==0) 
        {
          $asal = $base->getLang('OTC');
          $asl = 'otc';
          $harga = $this->format_money($base,$total);
        }
        else
        {
          $asal = $base->getLang('Rawat Jalan');
          $asl = 'op';
          $harga = $this->format_money($base,$total);
        }
          
        
        if ($this->get_var('xls') != 'yes')
        {   
          $edit_ref="<a href=\"javascript:void(0);\" onclick=\"editThis('".$tgl."',".$gltid.",".$kode_trans.",".$rs->fields['no_reg'].",'".$asl."','edit_resep',".$kode_gk.");\"><img src=\"images/icon/note.gif\" border=\"0\" title=\"Edit Resep\" alt=\"Edit Resep\"></a>";
          $del_ref="<a href=\"javascript:void(0);\" onclick=\"cancelResep(".$gltid.",".$kode_trans.",".$rs->fields['no_reg'].",'".$asl."');\"><img src=\"images/icon/rejected.gif\" border=\"0\" title=\"Cancel Resep\" alt=\"Cancel Resep\"></a>";
          $prev_ref="<a href=\"javascript:void(0);\" onclick=\"NewWindow('?mod=resep_pasien_noheader&cmd=printPreview&tgl=".$tgl."&kode=".$kode_trans."&mode=printPreview&gltid=".$gltid."&kode_gk=".$kode_gk."&asl=".$asl."&".MYSID."', 'DaftarDosis', 1024, 800, 'yes');\"><img src=\"images/icon/PrintPreview.gif\" border=\"0\" title=\"Print Preview\" alt=\"Print Preview\"></a>";
          $etiket="<a href=\"javascript:void(0);\" onclick=\"NewWindow('?mod=resep_pasien_noheader&cmd=jmlPrint&tgl=".$tgl."&kode=".$kode_trans."&mode=printEtiket&gltid=".$gltid."&kode_gk=".$kode_gk."&asl=".$asl."&".MYSID."', 'etiket', 800, 400, 'yes');\"><img src=\"images/icon/tb_print.png\" border=\"0\" title=\"Print Etiket\" alt=\"Print Etiket\"></a>";
          $lresep="<a href=\"javascript:void(0);\" onclick=\"NewWindow('?mod=resep_pasien_noheader&cmd=printResep&tgl=".$tgl."&kode=".$kode_trans."&mode=printResep&gltid=".$gltid."&kode_gk=".$kode_gk."&asl=".$asl."&".MYSID."', 'resep', 1024, 800, 'yes');\"><img src=\"images/icon/printButton.png\" border=\"0\" title=\"Print Salinan Resep\" alt=\"Print Salinan Resep\"></a>";
        }
        
        $status = $rs->fields['status'];
        if($rs->fields['status']=='-' && ($rs->fields['total_dokter']==$rs->fields['total_apotek']))
        {
          $status = 'SELESAI';
        }
        else
        {
          if($status=='1'){
						if($rs->fields['total_dokter']-$rs->fields['total_apotek'] <= 0)
                $status = 'SELESAI';
            else
            		$status = 'BELUM SELESAI';
					}elseif($status=='2')
            $status = 'STOP';        
					else
						if($rs->fields['total_dokter']-$rs->fields['total_apotek'] <= 0)
                $status = 'SELESAI';
            else
                $status = 'BELUM SELESAI';
        }
        
				$sisa = ($rs->fields['total_dokter']-$rs->fields['total_apotek']);
   
        if($kode_trans != $rs->fields['kode_trans'])
        {         
          $tpl->assignDynamic('row', array(
            'VNO'       => $i,
            'VNAMA'     => $rs->fields['nama_pasien'],
            'VITEM'     => $rs->fields['kode_brg']." - ".$rs->fields['nama_barang'],
            'VTGL'      => $dp->dbtstamp2string($rs->fields['tanggal']),
            //'VFUNGSI'   => $edit_ref."&nbsp;".$prev_ref."&nbsp;".$del_ref."&nbsp;".$etiket."&nbsp;".$lresep,
            'VNORM'   => $this->get_medical_record_id($rs->fields['noreg']),
            'VNOREG'  => $rs->fields['no_reg'],
            'VNORESEP'  => $rs->fields['no_resep'],
            'VDOKTER' => $this->_get_doctor_name($base,$rs->fields['doctor_id']),
            'VPENJAMIN' => $rs->fields['ifirm_name'],
            'VHARGA'  => $harga,
            'VASAL'   => $asal,
            'VBERIDOKTER' => $rs->fields['total_dokter'],
            'VBERIAPOTEK' => $rs->fields['total_apotek'],
            'VPRINT'  => '<input type="text" name="jml['.$i.']" id="jml['.$i.']" value="1" size="1" style="text-align:right">',
            'VSISA'   => ($sisa < 0)? 0 : $sisa,
            'VSTATUS' => $status
          ));
          $tpl->parseConcatDynamic('row');
          $i++;
        }
        else
        {
          $tpl->assignDynamic('row', array(
            'VNO'       => '',
            'VNAMA'     => '',
            'VITEM'     => $rs->fields['kode_brg']." - ".$rs->fields['nama_barang'],
            'VTGL'      => '',
            //'VFUNGSI'   => '',
            'VNORM'   => '',
            'VNOREG'  => '',
            'VNORESEP'  => '',
            'VDOKTER' => '',
            'VPENJAMIN' => '',
            'VHARGA'  => '',
            'VASAL'   => '',
            'VBERIDOKTER' => $rs->fields['total_dokter'],
            'VBERIAPOTEK' => $rs->fields['total_apotek'],
            'VPRINT'  => '',
            'VSISA'   => ($sisa < 0)? 0 : $sisa,
            'VSTATUS' => $status
          ));
          $tpl->parseConcatDynamic('row');
        }
        
        $kode_trans = $rs->fields['kode_trans'];
        //$tpl->parseConcatDynamic('row');
        $rs->moveNext();
        
      }
      }
      else
      {
        $tpl->Assign(array('row'=>'','TITLE'=>$base->getLang('Outstanding Daily Resep'),'PREVNEXT'=>''));
      }
    
    if ($this->get_var('xls') == 'yes')
    {
      $tpl->assign("PREVNEXT"," ");  
      $newtpl->assign("PREVNEXT"," ");  
      $newtpl->assign('ONE',$tpl,'template');
      $newtpl->parseConcat();
      $newtpl->assign('ONE','</body></html>');
      $newtpl->parseConcat();
      $newtpl->echoParsedPage();
      exit;
    }
    $this->tpl = $tpl;
  }/*}}}*/  
  
  function sub_jmlPrint_udd($base,$kode_trans_dailys)/*{{{*/
  {
    $tpl = $base->_get_tpl('print_etiket_preview_udd.html');

    $tpl->defineDynamicBlock(array('row', 'btn_udd', 'btn_non_udd'));
    $tgl = $this->get_var('tgl');
    $kode_trans = $this->get_var('kode');
    $gltid = $this->get_var('gltid');
    $mode = $this->get_var('mode');
    $kode_gk = $this->get_var('kode_gk');
    $asl = $this->get_var('asl');
    
    #$base->db->debug = true;

    # KUERI HEADER WAKTU MINUM UDD

      /*$waktu_minum_udd = explode(',',$base->dbGetone("SELECT max(waktu_minum) FROM transaksi_d WHERE kode_trans = '".$kode_trans."' AND (waktu_minum is not null or waktu_minum != '')"));*/

      $waktu_minum_udd = array("PAGI","SIANG","SORE","MALAM","KETIKA DIPERLUKAN");

      $header_waktu_minum = "";
      if(count($waktu_minum_udd)>0)
      {
        foreach ($waktu_minum_udd as $key => $value) {

          $header_waktu_minum .= "";
        
        }
      }

    # KUERI HEADER WAKTU MINUM UDD

    
    $tpl->Assign(array(
      'No'  => $base->getLang('No'),
      'Nama'  => $base->getLang('Nama'),
      'signa' => $base->getLang('Signa'),

      'HEADER_WAKTU_MINUM'=> $header_waktu_minum,

      'signaplus' => $base->getLang('Signa Tambahan'),
      //'dosis' => $base->getLang('Dosis'),
      'peringatan'  => $base->getLang('Peringatan'),
      'Nama pasien' => $base->getLang('Nama Pasien'),
      'Ward'      => $base->getLang('Ruangan'),
      'Room'    => $base->getLang('Departemen'),
      'VTGL' => $tgl,
      'VKODE' => $kode_trans,
      'VGLTID' => $gltid,
      'VKODEGK' => $kode_gk,
      'VASAL' => $asl,
      'SID' => MYSID,
    ));
    
    $sql = "SELECT a.kode_trans_d,b.tanggal,a.banyak,b.nama_pasien,e.nama_brg,a.signa,a.signa_tambahan,a.dosis,a.peringatan,b.no_resep,c.pid,c.is_inpatient,c.current_bed_nr as hbid,f.name_short,f.did,a.kode_brg
      ,a.exp_date_etiket
      ,e.kode_brg as kode_brg
      ,a.kode_trans_d_daily as kode_daily_d
      ,a.lama_penggunaan as lama_penggunaan
      ,a.satuan_pakai
        FROM transaksi_d a
        JOIN transaksi b ON (a.kode_trans=b.kode_trans)
        JOIN mst_barang e ON (a.kode_brg=e.kode_brg)
        JOIN regpatient c ON (b.noreg=c.regpid)
        JOIN department f ON (f.did=c.current_dept_nr)
        --LEFT JOIN bill_patient d ON (d.regpid=b.noreg)
        WHERE DATE(b.tanggal) = DATE('$tgl') AND b.kode_trans=$kode_trans AND b.kode_gk=$kode_gk";
    
    $rs = $base->dbQuery($sql);
    
    loadclass('dateparse');
    $dp = new dateparse;
    $i=1;
    $blank_btn_udd = true;
    $blank_btn_non_udd = true;
    while(!$rs->EOF)
    {
        if($rs->fields['is_inpatient']=='t') {
          $sqd = "SELECT class_name || ' ' || bed_prefix FROM vhotel_bed WHERE hbid=".$rs->fields['hbid'];
          //$hcid = $base->dbGetOne("SELECT hcid FROM vhotel_bed WHERE hbid=".$rs->fields['hbid']);
          $vdept = $base->dbGetOne($sqd);
          $asal = $base->getLang('Rawat Inap');
        } else {
          $vdept = $rs->fields['name_short'];
          $asal = $base->getLang('Rawat Jalan');          
          //$hcid = ($rs->fields['did']!='')?$rs->fields['did']:0;
        } 
        
        $nama_pasien = $rs->fields['nama_pasien'];
        //$bpid = ($rs->fields['bpid']=='')?0:$rs->fields['bpid'];
        $obat =  $rs->fields['kode_trans_d'];

        ## ambil jumlah udd
        if($rs->fields['kode_daily_d']==0)
        {
          $jml_udd = $base->dbgetone("SELECT jumlah_udd FROM transaksi_daily_d WHERE kode_trans = '".$kode_trans_dailys."' AND kode_brg_ganti = '".$rs->fields['kode_brg']."'");
          if ( !$jml_udd || floatVal($jml_udd) == 0 ){
            $jml_dari_signa = $base->dbGetOne("SELECT TRIM(split_part(LOWER(signa),LOWER('dd'),1))
                                       FROM transaksi_daily_d 
                                       WHERE kode_trans = '".$kode_trans_dailys."' AND kode_brg_ganti = '".$rs->fields['kode_brg']."'");
            if ( $jml_dari_signa ) $jml_udd = $jml_dari_signa;
          }
        }
        else
        {
          $jml_udd = $base->dbgetone("SELECT jumlah_udd FROM transaksi_daily_d WHERE kode_trans = '".$kode_trans_dailys."' AND kode_brg = '".$rs->fields['kode_brg']."'");
          if ( !$jml_udd || floatVal($jml_udd) == 0 ){
            $jml_dari_signa = $base->dbGetOne("SELECT TRIM(split_part(LOWER(signa),LOWER('dd'),1))
                                               FROM transaksi_daily_d 
                                               WHERE kode_trans = '".$kode_trans_dailys."' AND kode_brg = '".$rs->fields['kode_brg']."'");
            if ( $jml_dari_signa ) $jml_udd = $jml_dari_signa;
          }
        }

        ## ambil jam mulai

        $jam_mulais = $base->dbgetone("SELECT jam_mulai FROM transaksi_daily_d WHERE kode_trans = '".$kode_trans_dailys."' and kode_brg = '".$rs->fields['kode_brg']."'");

        $is_tipe_udd = $base->dbgetone("SELECT is_tipe_udd FROM transaksi_daily_d WHERE kode_trans = '".$kode_trans_dailys."' and kode_brg = '".$rs->fields['kode_brg']."'");

        if ($is_tipe_udd == 't') $blank_btn_udd = false;
        if ($is_tipe_udd != 't') $blank_btn_non_udd = false;

        $body_waktu_minum = "";
        $checked_waktu_minum = array();

        if(count($waktu_minum_udd)>0)
        {
          $no_minum = 1;
          $jam_mual = $jam_mulais ? $jam_mulais : 0;
          foreach ($waktu_minum_udd as $k => $v) {

            if($no_minum<=$jml_udd) $checked_waktu_minum[$k] = 'checked="checked"';
            else $checked_waktu_minum[$k] = '';



            if($checked_waktu_minum[$k] == 'checked="checked"')
            {
              if($jam_mual > 24) $jam_mual = $jam_mual-24;
              else $jam_mual = $jam_mual;
            }
            else
            {
              $jam_mual = "";
            }

            $jam_mual = $jam_mual.'_'.$v;
            
            $jml_udd_bagi = $jml_udd ? 24 / $jml_udd : 0;

              $body_waktu_minum .= "<td style='display:none'><input name='waktumin[".$rs->fields['kode_brg']."][".$k."]' value='$jam_mual' type='checkbox' $checked_waktu_minum[$k]>
                 <input type='hidden' value='".$jml_udd_bagi."' name='selisih[".$rs->fields['kode_brg']."]'/>
              </td>";

          $no_minum++;
          $jam_mual = $jam_mual + $jml_udd_bagi;
          }
        }


        $checkbox_detail = "";

        if($rs->fields['kode_brg']=='OBT00000')
        {
          $checkbox_detail = "<span style='float:right'>
                      <input type='checkbox' name='is_detail[".$obat."]' value='t'> Tampilkan Detail Racikan
                    </span>";
        }

        if (preg_match("/DD/i", $rs->fields['signa'])) {            
            $msigna = $base->dbGetone("SELECT sdesc FROM signa WHERE scode = '{$rs->fields['signa']}'");
            if($msigna) $rs->fields['signa'] = $msigna;
            else $rs->fields['signa'] = str_replace('DD', 'X SEHARI ', str_replace('dd', 'X SEHARI ', $rs->fields['signa']));
        }

        $tpl->assignDynamic('row', array(
            'VNO' => $i,
            'VNAMAPASIEN'  => $rs->fields['nama_pasien'],
            'VROOM'   => $vdept,
            'VTGL'   => $dp->dbtstamp2string($rs->fields['tanggal']),
            'VQTY'    => number_format($rs->fields['banyak']),
            'VNAMA' => $rs->fields['nama_brg'].$checkbox_detail,
            'BODY_WAKTU_MINUM' => $body_waktu_minum,
            //'VDOSIS'  => ($rs->fields['dosis']=='')?"****":$rs->fields['dosis'],
            'VSIGNA'  => ($rs->fields['signa']=='')?"****":$rs->fields['signa'],
            'VSIGNAPLUS' => ($rs->fields['signa_tambahan']=='')?"****":$rs->fields['signa_tambahan'],
            'VWARNING'  => ($rs->fields['peringatan']=='')?"****":$rs->fields['peringatan'],
            'VRESEP'  => $rs->fields['no_resep'],
            'VPRINT'  => '<input type="text" name="jml['.$obat.'][]" id="jml['.$i.']" value="1" size="1" style="text-align:right">',
            'VEXP_DATE_ETIKET'=>($rs->fields['exp_date_etiket']) ? date('d-m-Y',strtotime($rs->fields['exp_date_etiket'])) : '',
            'VOBAT' => $obat,
          ));
      $tpl->parseConcatDynamic('row');          
      $rs->moveNext();
      $i++;
    }

    if ($blank_btn_udd) $tpl->assign('btn_udd', '');

    if ($blank_btn_non_udd) $tpl->assign('btn_non_udd', '');
    
    $tpl->Assign(array(
      'VPASIEN'  => $nama_pasien,
      'VASAL' => $asal,
      'VRUANG' => $vdept,     
    ));
    
    $this->tpl = $tpl;
  }/*}}}*/

  function sub_jmlPrint($base)/*{{{*/
  {
    
    $tgl = $this->get_var('tgl');
    $kode_trans = $this->get_var('kode');
    $gltid = $this->get_var('gltid');
    $mode = $this->get_var('mode');
    $kode_gk = $this->get_var('kode_gk');
    $asl = $this->get_var('asl');
    

    ## START CHECK IF RESEP UDD MAKA DI REDIRECT KE FUNGSI BARU 

      $kode_trans_daily = $base->dbgetone("SELECT kode_trans_daily FROM transaksi WHERE kode_trans = '".$kode_trans."' AND lower(asal_pasien) like lower('%rawat inap%')");
      $is_udd       = 'f';
      
      $type_resep_ranap = ($kode_trans_daily) ? $base->dbGetone("SELECT type_data FROM transaksi_daily WHERE kode_trans = '".$kode_trans_daily."'") : 0;
    
      if($type_resep_ranap == '1') # UDD
      {
        $is_udd = 't';
      }

      if($is_udd == 't')
      {
        return $this->sub_jmlPrint_udd($base,$kode_trans_daily);
      }

    ## END CHECK IF RESEP UDD MAKA DI REDIRECT KE FUNGSI BARU

    


    $tpl = $base->_get_tpl('print_etiket_preview.html');
    $tpl->defineDynamicBlock(array('row'));
    #$base->db->debug = true;

    $silentPrintURL = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'silent_print_url'");
    
    $tpl->Assign(array(
      'No'  => $base->getLang('No'),
      'Nama'  => $base->getLang('Nama'),
      'signa' => $base->getLang('Signa'),
      'signaplus' => $base->getLang('Signa Tambahan'),
      //'dosis' => $base->getLang('Dosis'),
      'peringatan'  => $base->getLang('Peringatan'),
      'Nama pasien' => $base->getLang('Nama Pasien'),
      'Ward'      => $base->getLang('Ruangan'),
      'Room'    => $base->getLang('Departemen'),
      'VTGL' => $tgl,
      'VKODE' => $kode_trans,
      'VGLTID' => $gltid,
      'VKODEGK' => $kode_gk,
      'VASAL' => $asl,
      'SID' => MYSID,
      'link_print' => $silentPrintURL,
    ));

    $sql = "SELECT a.kode_trans_d,b.tanggal,a.banyak,b.nama_pasien,e.nama_brg
            ,(CASE WHEN b.norm = 0 AND asal_pasien = 'OTC' THEN a.signa ||' '|| a.kode_satuan ELSE a.signa END) as signa
            ,a.peringatan as signa_tambahan
            ,a.dosis,a.peringatan,b.no_resep,c.pid,c.is_inpatient,c.current_bed_nr as hbid,f.name_short,f.did
            ,a.exp_date_etiket
            ,e.kode_brg as kode_brg,e.is_obat_luar
        FROM transaksi_d a
        JOIN transaksi b ON (a.kode_trans=b.kode_trans)
        JOIN mst_barang e ON (a.kode_brg=e.kode_brg)
        JOIN regpatient c ON (b.noreg=c.regpid)
        JOIN department f ON (f.did=c.current_dept_nr)
        --LEFT JOIN bill_patient d ON (d.regpid=b.noreg)
        WHERE DATE(b.tanggal) = DATE('$tgl') AND b.kode_trans=$kode_trans AND b.kode_gk=$kode_gk";
    
    $rs = $base->dbQuery($sql);
    
    loadclass('dateparse');
    $dp = new dateparse;
    $i=1;
    while(!$rs->EOF)
    {
        if($rs->fields['is_inpatient']=='t') {
          $sqd = "SELECT class_name || ' ' || bed_prefix FROM vhotel_bed WHERE hbid=".$rs->fields['hbid'];
          //$hcid = $base->dbGetOne("SELECT hcid FROM vhotel_bed WHERE hbid=".$rs->fields['hbid']);
          $vdept = $base->dbGetOne($sqd);
          $asal = $base->getLang('Rawat Inap');
        } else {
          $vdept = $rs->fields['name_short'];
          $asal = $base->getLang('Rawat Jalan');          
          //$hcid = ($rs->fields['did']!='')?$rs->fields['did']:0;
        } 
        
        $nama_pasien = $rs->fields['nama_pasien'];
        //$bpid = ($rs->fields['bpid']=='')?0:$rs->fields['bpid'];
        $obat =  $rs->fields['kode_trans_d'];

        $checkbox_detail = "";

        if($rs->fields['kode_brg']=='OBT00000')
        {
          $checkbox_detail = "<span style='float:right'>
                      <input type='checkbox' name='is_detail[".$obat."]' value='t'> Tampilkan Detail Racikan
                    </span>";
        }

        if (preg_match("/DD/i", $rs->fields['signa'])) {            
            $msigna = $base->dbGetone("SELECT sdesc FROM signa WHERE scode = '{$rs->fields['signa']}'");
            if($msigna) $rs->fields['signa'] = $msigna;
            else $rs->fields['signa'] = str_replace('DD', 'X SEHARI ', str_replace('dd', 'X SEHARI ', $rs->fields['signa']));
        }

        //echo $rs->fields['is_obat_luar']." <br>";

        if($rs->fields['is_obat_luar'] == null){
          $isi_jumlah = 1;
        }else{
          $isi_jumlah = 1;
        }

        $tpl->assignDynamic('row', array(
            'VNO' => $i,
            'VNAMAPASIEN'  => $rs->fields['nama_pasien'],
            'VROOM'   => $vdept,
            'VTGL'   => $dp->dbtstamp2string($rs->fields['tanggal']),
            'VQTY'    => number_format($rs->fields['banyak']),
            'VNAMA' => $rs->fields['nama_brg'].$checkbox_detail,
            //'VDOSIS'  => ($rs->fields['dosis']=='')?"****":$rs->fields['dosis'],
            'VSIGNA'  => ($rs->fields['signa']=='')?"****":$rs->fields['signa'],
            'VSIGNAPLUS' => ($rs->fields['signa_tambahan']=='')?"****":$rs->fields['signa_tambahan'],
            'VWARNING'  => ($rs->fields['peringatan']=='')?"****":$rs->fields['peringatan'],
            'VRESEP'  => $rs->fields['no_resep'],
            'VPRINT'  => '<input type="text" name="jml['.$obat.'][]" id="jml['.$i.']" value="'.$isi_jumlah.'" size="1" style="text-align:right">',
            'VEXP_DATE_ETIKET'=>($rs->fields['exp_date_etiket']) ? date('d-m-Y',strtotime($rs->fields['exp_date_etiket'])) : '',
            'VOBAT' => $obat,
            'ceked_putih' =>($rs->fields['is_obat_luar']=='f')?"checked='checked'":"",
            'ceked_biru'  =>($rs->fields['is_obat_luar']!='f')?"checked='checked'":"",
          ));
      $tpl->parseConcatDynamic('row');          
      $rs->moveNext();
      $i++;
    }
    
    $tpl->Assign(array(
      'VPASIEN'  => $nama_pasien,
      'VASAL' => $asal,
      'VRUANG' => $vdept,     
    ));
    
    $this->tpl = $tpl;
  }/*}}}*/
  
  function sub_printPreview($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('transaksi_farmasi_preview.html');
    $tpl1 =& $tpl->defineDynamicBlock('row');
    $tpl2 =& $tpl1->defineDynamicBlock('racikan');
    $kode_trans = $this->get_var('kode_trans');
    $kode_brg = $this->get_var('kode_brg');
    $rowId = $this->get_var('rid');
    $parentId = $this->get_var('parentid');
    $racik = $this->get_var('racik');
    $formId = $this->get_var('formId');
    // if($this->S['userdata']->pid == 1) $base->db->debug = true;
    
    // echo $this->get_var('mode');
    // jika klik dari menu clear all session
    if($this->get_var('info')=='clear')
    {     
      $_SESSION['sessPatient_'.$formId] = null;
      $_SESSION['sessEmployee_'.$formId] = null;
      $_SESSION['input_brg_'.$formId] = null;
    }
    
    if($this->get_var('mode')=='printPreview') // jika mode edit maka isi datanya ke session
    {     
      //clear up the session
      $_SESSION['sessPatient_'.$formId] = array();
      $_SESSION['sessEmployee_'.$formId] = array();
      $_SESSION['input_brg_'.$formId] = array();
      
      $tanggal = $this->get_var('tgl');
      $kode_gk = $this->get_var('kode_gk');
      $kode = $this->get_var('kode');
      //$sql = "SELECT a.*,b.* FROM transaksi a, transaksi_d b 
        //    WHERE DATE(a.tanggal) ='$tanggal' AND a.kode_trans=$kode AND kode_gk=$kode_gk";
      /*$sql = "SELECT a.*,b.*,d.name_short,c.doctor_id AS kode_dr,c.pid,c.is_inpatient,c.ifirm_id,c.current_bed_nr as hbid,d.did,e.resep 
          FROM transaksi_d a
            LEFT JOIN transaksi b ON (b.kode_trans=a.kode_trans)
            JOIN regpatient c ON (b.noreg=c.regpid)
            JOIN department d ON (d.did=c.current_dept_nr)
            LEFT JOIN ops_diagnosa e ON (b.odid=e.odid)
          WHERE 
            DATE(b.tanggal) ='$tanggal' AND b.kode_trans=$kode AND b.kode_gk=$kode_gk";*/
      $sql = "SELECT a.banyak,ltrim(get_satuan_custom(a.kode_brg)) AS allsatuan,a.*,b.*,d.name_short
          ,c.doctor_id AS kode_dr,c.pid,c.is_inpatient
          ,c.ifirm_id,c.current_bed_nr as hbid,d.did,e.resep, b.no_resep, td.resep_manual as resep
          FROM transaksi_d a
            LEFT JOIN transaksi b ON (b.kode_trans=a.kode_trans)
            LEFT JOIN regpatient c ON (b.noreg=c.regpid)
            LEFT JOIN department d ON (d.did=c.current_dept_nr)
	    LEFT JOIN ops_diagnosa e ON (b.odid=e.odid)
	    LEFT JOIN transaksi_daily td on b.kode_trans_daily = td.kode_trans
          WHERE 
            DATE(b.tanggal) ='$tanggal' AND b.kode_trans=$kode AND b.kode_gk=$kode_gk";
      #echo $sql;
      $rs = $base->dbQuery($sql);
      
      $regpid = ($rs->fields['noreg']=='')?0:$rs->fields['noreg'];
      $no_resep = $rs->fields['no_resep'];
      if($rs->EOF)
      {
        $tpl->Assign('Error','Tidak ada Data');
      }
      $i = 1;
      $k = 0;
      while(!$rs->EOF)
      {     
        $noreg = $base->dbGetOne("SELECT no_reg FROM regpatient WHERE regpid=$regpid");
        
        if($rs->fields['is_inpatient']=='t') {
          $sqd = "SELECT class_name || ' ' || bed_prefix FROM vhotel_bed WHERE hbid=".$rs->fields['hbid'];
          $hcid = $base->dbGetOne("SELECT hcid FROM vhotel_bed WHERE hbid=".$rs->fields['hbid']);
          $vdept = $base->dbGetOne($sqd);
          $asal = $base->getLang('Rawat Inap');
        } else {
          $vdept = $rs->fields['name_short'];
          $asal = $base->getLang('Rawat Jalan');
          //$hcid = 0;//$rs->fields['did'];
          $hcid = ($rs->fields['did']!='')?$rs->fields['did']:0;
        }
        
          $patient = array();
          $patient['norm'] = $this->get_medical_record_id($rs->fields['pid']);
          $patient['no_reg'] = $noreg;
          $patient['nama_pasien'] = $rs->fields['nama_pasien'];
          $patient['no_telp'] = $rs->fields['notlp'];
          $patient['asal_pasien'] = $rs->fields['asal_pasien'];
          if($rs->fields['ifirm_id']==0 || $rs->fields['ifirm_id']=='')
          { 
            $tipe = 'PASIEN UMUM';
            $ifirm_name = '';
          }
          else 
          {
            $tipe = 'PASIEN PERUSAHAAN';
            $ifirm_name = $this->get_firm_name($base,$rs->fields['ifirm_id']);
          }   
          $patient['tipe_pasien'] = $tipe;
          $patient['dept'] = $vdept;
          $patient['penjamin'] = $ifirm_name;
          $patient['dr_id'] = $rs->fields['kode_dr'];
          $patient['dr_luar'] = $rs->fields['dr_luar'];
          $patient['hcid'] = $hcid;
          $patient['ifirm_id'] = $rs->fields['ifirm_id'];           
          $patient['jml_lbr_resep'] = $rs->fields['jml_lbr_resep'];
          $patient['resep'] = $rs->fields['resep'];
        if($rs->fields['kode_brg']=='OBT00000')
        {
          $data = array();
          $data['srowId'] = "node-".($i);
          $data['kode_brg']   = '';
          $data['nama']   = $rs->fields['nama_barang'];
          $data['nama_brg']   = $rs->fields['nama_barang'];
          $data['qty']      = round($rs->fields['banyak'],2);
          $data['tuslah']     = str_replace('.00','',$rs->fields['embalase']);
          $data['kode_satuan'] = $rs->fields['kode_satuan'];
          $data['harga']      = $rs->fields['harga_satuan'];
          $data['jamin']    = $rs->fields['is_dijamin'];
          $subtotal = $data['qty'] * $data['harga'];
          $data['subtotal']   = $subtotal;
          $data['stok_akhir'] = '';
          $data['signa'] = $rs->fields['signa'];
          $data['signaplus'] = $rs->fields['signa_tambahan'];
          $data['dosis'] = $rs->fields['dosis'];
          $data['warning'] = $rs->fields['peringatan'];
          $data['chk_jamin'] = ($rs->fields['is_dijamin']=='t') ? 'true' : 'false';
          
          // list obat/barang
          $_SESSION['input_brg_'.$formId][$k]['racikan'][] = $data;
        }
        else
        {       
          $data = array();
          $data['srowId'] = "node-".$i;
          $data['kode_brg']   = $rs->fields['kode_brg'];
          $data['nama_brg']   = $rs->fields['nama_barang'];
          $data['qty']      = round($rs->fields['banyak'],2);
          $data['tuslah']     = str_replace('.00','',$rs->fields['embalase']);
          $data['kode_satuan'] = $rs->fields['kode_satuan'];
          $data['harga']      = $rs->fields['harga_satuan'];
          $data['jamin']    = $rs->fields['is_dijamin'];
          $subtotal = $data['qty'] * $data['harga'];
          $data['subtotal']   = $subtotal;
          $data['stok_akhir'] = '';
          $data['signa'] = $rs->fields['signa'];
          $data['signaplus'] = $rs->fields['signa_tambahan'];
          $data['dosis'] = $rs->fields['dosis'];
          $data['warning'] = $rs->fields['peringatan'];
          $data['chk_jamin'] = ($rs->fields['is_dijamin']=='t') ? 'true' : 'false';
          
          // list obat/barang
          $_SESSION['input_brg_'.$formId][] = $data;
        }
        if($rs->fields['asal_pasien']=='OTC')
        { 
          // patient
    $_SESSION['sessEmployee_'.$formId][] = $patient;
    $_SESSION['sessPatient_'.$formId][] = $patient;
        }
        else
        {
          // patient
          $_SESSION['sessPatient_'.$formId][] = $patient;        
        }
        
        //print_r($patient);
        $sqlpuyer = "SELECT a.* FROM transaksi_puyer_d a
                JOIN transaksi_d b ON (b.kode_trans_d=a.kode_trans_d)
                WHERE b.kode_trans_d=".$rs->fields['kode_trans_d'];
        $res = $base->dbQuery($sqlpuyer);
        
        if($res->numRows()>0)
        {
          $j=1;
          $arr = array();
          $nomor = ++$i;
          while(!$res->EOF)
          {           
                        
            if($res->fields['kode_brg']!='OBT00000') $arr['parentId'] = "node-".($nomor-1);
            $arr['srowId'] = ($res->fields['kode_brg']=='OBT00000')?"node-".($nomor):"node-".($nomor-1)."-".$j;
            $arr['nama'] = $res->fields['nama_barang'];
            $arr['kode_brg']   = ($res->fields['kode_brg']=='OBT00000')?'':$res->fields['kode_brg'];
            $arr['nama_brg']   = $res->fields['nama_barang'];
            $arr['qty']     =  round($res->fields['banyak'],2);
            $arr['tuslah']      = str_replace('.00','',$res->fields['embalase']);       
            $arr['kode_satuan'] = $res->fields['kode_satuan'];
            $arr['harga']     =  $res->fields['harga_satuan'];
            $arr['jamin']     =  $res->fields['is_dijamin'];  
            $subtotal = $arr['qty'] * $arr['harga'];
            $arr['subtotal']    = $subtotal;            
            $arr['signa'] = '';
            $arr['signaplus'] = '';
            $arr['dosis'] = '';
            $arr['warning'] = '';
            $arr['chk_jamin'] = ($res->fields['is_dijamin']=='t') ? 'true' : 'false';
						$arr['jumlah'] = str_replace('.00','',$res->fields['jumlah']);
            $_SESSION['input_brg_'.$formId][$k]['racikan'][] = $arr;
            $j++;
            
            $res->moveNext();
          }
        }
        
        $i++;
        $k++;
        $rs->moveNext();
      }
      /*echo '<pre>';
      print_r($_SESSION['sessEmployee_'.$formId]);
      echo '</pre>';*/
    }
    
    //echo '<pre>';
    ///print_r($_SESSION['input_brg_'.$formId]);
    //echo '</pre>';
    $image = '';
    $errms = '';    
    $def_row = '<tr id="node-0">                  
            <td type="ro">1</td>
            <td type="ro"></td>
            <td type="ch" style="text-align:center"></td>
            <td type="ro"></td>
            <td type="ro"></td>
            <td id="kdsatuan" type="ro"></td>
            <td align="right" type="ro"></td>
            <td type="ro" align="right"></td>
            <td align="right" type="ro[=c4*c6]"></td>
            <td type="ro"></td>
            <td type="ro"></td>
            <td type="ro"></td>                 
            <td type="ro"></td>
            <td style="display:none;" type="ro"></td>
            <td style="display:none;" type="ro"></td>
            <td style="display:none;" type="ro"></td>
          </tr>';
    //$def_row = '';
    /*  echo '<pre>';
      print_r($this->S);      
      echo '</pre>';
    */  
      #echo '<br>kadieu</b>';
            
      foreach ($_SESSION['input_brg_'.$formId] as $k=>$v) 
      {
        $racikan_header='';
        if($v['kode_brg']=='OBT00000') $racikan_header = '#';
        $vrow = '<tr id="'.$v['srowId'].'">                   
          <td type="ro">'.($k+1).'</td>
          <td type="ro">'.$racikan_header.'</td>
          <td type="ch" style="text-align:center">'.$v['chk_jamin'].'</td>
          <td type="ro">'.$v['nama_brg'].'</td>
          <td type="ro">'.$v['qty'].'</td>
          <td id="kdsatuan" type="ro">'.$v['kode_satuan'].'</td>
          <td align="right" type="ro">'.$v['harga'].'</td>
          <td type="ro" align="right">'.$v['tuslah'].'</td>
          <td align="right" type="math">=c4*c6+c7</td>
          <td type="ro">'.$v['signa'].'</td>
          <td type="ro">'.$v['signaplus'].'</td>
          <td type="ro">'.$v['dosis'].'</td>
          <td type="ro">'.$v['warning'].'</td>                    
          <td style="display:none;" type="ro">'.$v['kode_brg'].'</td>
          <td style="display:none;" type="ro">'.$v['reff_date'].'</td>
          <td style="display:none;" type="ro">'.$v['jamin'].'</td>
          </tr>';
            
        if($v['kode_brg']!='')
        {
          $tpl->assignDynamic('row',array('VROW' => $vrow));
        }
        else
        {
          $tpl->assignDynamic('row',array('VROW' => ''));
        }
        //if($this->get_var('mode')=='edit_resep' || $this->get_var('md')=='edit_resep') $k=($k+1);
        if($v['racikan'] && is_array($v['racikan'])) 
        {
          $head = ++$k;
          foreach ($v['racikan'] as $kk=>$vv) 
          {
            $count = ++$k;                          
            if($vv['parentId']!='') // isi detail racikan
            {
              //$tambahan = '-'.$racik.'" class="'.($kk+1).'" title="'.$vv['parentId'];
              $trId = $vv['srowId'].'" class="'.($kk+1).'" title="'.$vv['parentId'];
              $image = '<img src="images/tree1.gif" border="0" style="border:none;">';
              $nomor = ($head).'.'.($kk);
              $nama = $vv['nama_brg'];              
            }
            elseif($vv['parentId']=='')
            {
              // header racikan
              //$tambahan = '" class="'.($kk+1).'" title="'.$vv['srowId'];              
              $trId = $vv['srowId'].'" class="'.($kk+1).'" title="'.$vv['srowId'];
              $image = $head;
              $nomor = '';
              $nama = $vv['nama'];              
              $chk_jamin = ($vv['jamin'] == 't') ? 'true' : 'false';
            }
                        
            //$this->_updateSessions2($v['racikan']);             
            //$vracikan_blank = '<tr id="'.$vv['srowId'].$tambahan.'">
						if($vv['kode_brg']){
							$jml = $vv['jumlah'];
						}else{
							$jml = "=c4*c6+c7";
						}
            $vracikan_blank = '<tr id="'.$trId.'">                  
              <td type="ro">'.$image.'</td>
              <td type="ro">'.$nomor.'</td>
              <td type="ch" style="text-align:center">'.$chk_jamin.'</td>
              <td type="ro">'.$nama.'</td>
              <td type="ro">'.$vv['qty'].'</td>
              <td id="kdsatuan" type="ro">'.$vv['kode_satuan'].'</td>
              <td align="right" type="ro">'.$vv['harga'].'</td>
              <td type="ro" align="right">'.$vv['tuslah'].'</td>
              <td align="right" type="math">'.$jml.'</td>
              <td type="ro">'.$vv['signa'].'</td>
              <td type="ro">'.$vv['signaplus'].'</td>
              <td type="ro">'.$vv['dosis'].'</td>
              <td type="ro">'.$vv['warning'].'</td>
              <td style="display:none;" type="ro">'.$vv['kode_brg'].'</td>
              <td style="display:none;" type="ro">'.$vv['reff_date'].'</td>
              <td style="display:none;" type="ro">'.$vv['jamin'].'</td>
              </tr>';
            $tpl1->assignDynamic('racikan', array('VRACIKAN' => $vracikan."\r\n".$vracikan_blank));
            $tpl1->parseConcatDynamic('racikan');
          }       
        } 
        else 
        {
          $tpl1->assignDynamic('racikan', array('VRACIKAN' => ''));
          $tpl1->parseConcatDynamic('racikan');
        }       
        $tpl->parseConcatDynamic('row');
        $tpl2->emptyParsedPage();
        
      }   
    $this->_static_transaksi_apotek($base, $tpl);
    $this->_dynamic_transaksi_apotek($base, $tpl, $rs, $no_resep);
    $this->tpl = $tpl;
  }/*}}}*/

  function update_exp_etiket($base,$exp_date_etiket, $signa)/*{{{*/
  { 
    if(count($exp_date_etiket)>0)
    {
      foreach ($exp_date_etiket as $key => $value) {
        foreach($value as $a => $b)
        {
          if($b!='')
          {
            $ok = $base->dbquery("UPDATE transaksi_d SET exp_date_etiket='".$b."' WHERE kode_trans_d = '".$key."'");
          }
        }
      }
    }

	  if($signa)
  {
    foreach ($signa as $key => $value) {
      foreach($value as $a => $b)
      {
        if($b!='' AND $key != '')
        {
          $signanya = $base->dbGetone("SELECT signa FROM transaksi_d WHERE kode_trans_d = '".$key."' ");
          //echo $signanya;
          if (preg_match("/DD/i", $signanya)) {
            $msigna = $base->dbGetone("SELECT sdesc FROM signa WHERE scode = '{$signanya}'");
            if($msigna) $sigsig = $msigna;
            else $sigsig = str_replace('DD', 'X SEHARI ', str_replace('dd', 'X SEHARI ', $signanya));
          }else{
            $sigsig = $signanya;
          }
          if($b != $sigsig){

            $cek_bill = $base->dbGetone("SELECT bpid FROM bill_patient_row WHERE bill_id =  ".$key);
            if($cek_bill){
              $ok = $base->dbquery("UPDATE transaksi_d SET is_etiket = 't',  signa='".$b."' WHERE kode_trans_d = '".$key."'");
            }else{
              $ok = $base->dbquery("UPDATE transaksi_d SET signa='".$b."' WHERE kode_trans_d = '".$key."'");
            }
          }
        }
      }
    }
  }


  }/*}}}*/

  function sub_printEtiket($base)
  {
    $tpl = $base->_get_tpl('printEtiket.html');
    $tpl->defineDynamicBlock(array('row'));
    
    // if($this->S['userdata']->pid == 1) $base->db->debug = true;
    
    $tgl = $this->get_var('tgl');
    $kode_trans = $this->get_var('kode_trans');
    $gltid = $this->get_var('gltid');
    $mode = $this->get_var('mode');
    $kode_gk = $this->get_var('kode_gk');
    $print = $this->get_var('jml');
    $is_detail = $this->get_var('is_detail');
    $exp_date_etiket = $this->get_var('exp_date_etiket');
    $type_resep = $this->get_var('type_resep');
		$signa = $this->get_var('signa');

    $is_pdf = $this->get_var('is_pdf');

    if ($is_pdf != 't') $this->info_rs($base,$tpl);

    ## run fungsi update exp_dulu
    $this->update_exp_etiket($base,$exp_date_etiket, $signa);
    ## end run update;

    $addjoin = '';
    $addwhere = '';
    if ($type_resep == 'non_udd')
    {
      // $addjoin = "JOIN transaksi_daily_d td ON td.kode_trans_d = a.kode_trans_d_daily AND td.is_tipe_udd = 'f'";
      $addjoin = "LEFT JOIN transaksi_daily_d td ON a.kode_trans_d_daily = td.kode_trans_d";
      $addwhere = "AND COALESCE(td.is_tipe_udd, 'f') = 'f'";
    }

    //$this->myprint_r($exp_date_etiket);
    
    //akim
    $sql = "SELECT h.desc,h.desc2,h.satuan,g.otoritas_d
                ,c.no_reg,a.kode_trans_d,b.tanggal,a.banyak
                ,b.nama_pasien,
        CASE WHEN a.kode_brg='OBT00000' THEN 
          a.nama_barang
        ELSE
          e.nama_brg
        END
        as nama_brg
                ,(SELECT x.sdesc FROM signa x WHERE x.type=1 and lower(x.scode)=lower(a.signa)) AS signa
                ,(SELECT x.sdesc FROM signa x WHERE x.type=2 and lower(x.scode)=lower(a.signa_tambahan)) AS signa_tambahan
                ,a.waktu_minum_tambahan
                ,a.waktu_minum
                ,a.peringatan
                ,(SELECT x.sdesc FROM signa x WHERE x.type=0 and lower(x.scode)=lower(a.dosis)) AS dosis
                ,(SELECT x.sdesc FROM signa x WHERE x.type=4 and lower(x.scode)=lower(a.peringatan)) AS peringatan
                ,b.no_resep,c.pid,c.is_inpatient
                ,c.current_bed_nr as hbid,f.name_short,f.did,a.kode_brg,a.kode_satuan
                ,a.signa as signa_b
                ,z.sdesc as signa_b_sdesc
                ,a.signa_tambahan as signa_tambahan_b
                ,a.dosis as dosis_b
                ,a.peringatan as peringatan_b
        , get_age_tera((CASE WHEN c.pid=0 THEN c.lahir_bebas ELSE x.date_birth END)) AS um
        -- ,(CASE WHEN c.pid=0 THEN AGE(c.reg_date, c.lahir_bebas) ELSE AGE(c.reg_date, x.date_birth) END) as um
        ,(CASE WHEN c.pid=0 THEN c.sex_bebas ELSE x.sex END) as jk
        ,(CASE WHEN c.pid=0 THEN c.lahir_bebas ELSE x.date_birth END) as tgl_lahir 
        ,(CASE WHEN c.pid=0 THEN c.title_bebas ELSE x.title END) as title
        ,c.doctor_id
        , y.name_real AS doctor_name
        ,e.route as route_b
        ,a.exp_date_etiket as exp_date_etiket_b
        ,a.kode_trans_d as kode_d
        ,b.noreg
        ,v.satuan_dosis
                FROM transaksi_d a
                LEFT JOIN transaksi_daily_d v ON v.kode_trans_d = a.kode_trans_d_daily
                JOIN transaksi b ON (a.kode_trans=b.kode_trans)               
                JOIN mst_otoritas_d g ON (b.kode_gk = g.kode_otoritas_d)
                JOIN mst_barang e ON (a.kode_brg=e.kode_brg)
                LEFT JOIN mst_satuan h ON (h.kode_satuan=e.kode_satuan AND h.kode_satuan=a.kode_satuan)
                JOIN regpatient c ON (b.noreg=c.regpid)
                JOIN department f ON (f.did=c.current_dept_nr)
                LEFT JOIN person x ON (c.pid=x.pid)
                LEFT JOIN person y ON (c.doctor_id=y.pid)	
                LEFT JOIN signa z ON (z.scode=a.signa)
                $addjoin
                --LEFT JOIN bill_patient d ON (d.regpid=b.noreg)
                WHERE DATE(b.tanggal) = DATE('$tgl') AND b.kode_trans=$kode_trans AND b.kode_gk=$kode_gk $addwhere";
    
    $rs = $base->dbQuery($sql);
    //EXTRACT(year from AGE(NOW(), c.date_birth)) as umur
    // if($_SESSION['userdata']->pid==1)echo "<pre>".$sql."</pre>";
    loadclass('dateparse');
    $dp = new dateparse;
    
    $dataEtiket = array();
    $tipe_print_biruputih = $this->get_var('tipe_print_biruputih');
		if($rs->fields['is_inpatient']=='t') {
			$sqd = "SELECT class_name,bed_prefix FROM vhotel_bed WHERE hbid=".$rs->fields['hbid'];
			//$hcid = $base->dbGetOne("SELECT hcid FROM vhotel_bed WHERE hbid=".$rs->fields['hbid']);
			$vdept = $base->dbQuery($sqd);
		}
    while(!$rs->EOF)
    {
      if($tipe_print_biruputih != ''){
        if($tipe_print_biruputih == 'biru'){
          if($this->get_var('print_biru_putih_'.$rs->fields['kode_trans_d'])=='putih'){
            $print[$rs->fields['kode_trans_d']][0] = 0;
          }

        }else if($tipe_print_biruputih == 'putih'){ 
          if($this->get_var('print_biru_putih_'.$rs->fields['kode_trans_d'])=='biru'){
            $print[$rs->fields['kode_trans_d']][0] = 0;
          }
        }
      }

        $kode_brg = $rs->fields['kode_brg'];
        $kode_satuan = $rs->fields['kode_satuan'];
        $nomor_resep = $rs->fields['no_resep'];
        if($rs->fields['is_inpatient']=='t') {
          $asal = $base->getLang('Rawat Inap');
          $norm = "[".$this->get_medical_record_id($rs->fields['pid'])."]";
          $txtnoreg = "".$rs->fields['no_reg']."";
          $vward = "Farmasi ". $asal . " / " .$vdept->fields['bed_prefix']. " / " . $vdept->fields['class_name'] . " / ". $rs->fields['otoritas_d'];
        } else {
          $vdept = $rs->fields['name_short'];
          $asal = $base->getLang('Rawat Jalan');          
          $norm = "[".$this->get_medical_record_id($rs->fields['pid'])."]";
          $txtnoreg = "".$rs->fields['no_reg']."";
          //$hcid = ($rs->fields['did']!='')?$rs->fields['did']:0;
          $vward = $rs->fields['otoritas_d'];
        }   
      
      //$bpid = ($rs->fields['bpid']=='')?0:$rs->fields['bpid'];
      //if($rs->fields['kode_trans_d']==$print[$rs->fields['kode_trans_d']]      
      // $cek_mst_signa = $base->dbGetOne("SELECT sdesc FROM signa WHERE scode = '".$rs->fields['signa']."'"); // ? lah di query udah sdesc?
			$cek_mst_signa = $rs->fields['signa'];
      if ( !$cek_mst_signa )        
        $rs->fields['signa'] = str_replace('DD', 'X SEHARI ', str_replace('dd', 'X SEHARI ', $rs->fields['signa']));

      // $cek_mst_signa_b = $base->dbGetOne("SELECT sdesc FROM signa WHERE scode = '".$rs->fields['signa_b']."'");
			$cek_mst_signa_b = $rs->fields['signa_b_sdesc'];
      if ( !$cek_mst_signa_b )        
        $rs->fields['signa_b'] = str_replace('DD', 'X SEHARI ', str_replace('dd', 'X SEHARI ', $rs->fields['signa_b']));

      $signa = $this->compare2statement($rs->fields['signa'], $rs->fields['signa_b']);
      $signaPlus = $this->compare2statement($rs->fields['signa_tambahan'], $rs->fields['signa_tambahan_b']);
      $satuan_tambahan = $rs->fields['kode_satuan'];//$this->compare2statement($rs->fields['kode_satuan'], $rs->fields['dosis_b'],'satuan');
      $warning = $this->compare2statement($rs->fields['peringatan'], $rs->fields['peringatan_b']);
            $keterangan = $rs->fields['dosis_b'];

			$usia = $rs->fields['um'];
      
      for($i=0;$i<$print[$rs->fields['kode_trans_d']][0];$i++)
      {
        //$signa = $this->_signaCalculation($base,$kode_brg,$kode_satuan);
  
				if ($is_pdf != 't') {
					$tpl->assignDynamic('row', array(
            'VNAMAPASIEN'     => strtoupper($rs->fields['nama_pasien']) . (!empty($rs->fields['title']) ? ', '.$rs->fields['title'] : ''),
            'VNORM'           => $norm,
            'VASAL'           => $asal,
            'VROOM'         => $vdept,
            'VWARD'         => $vward,            
            'VTGL'            => $dp->dbtstamp2string_short($rs->fields['tanggal']),
            'VQTY'          => floatval($rs->fields['banyak']).' '.$satuan_tambahan,
            'VNMOBAT'       => $rs->fields['nama_brg'],
            'VSIGNA'        => $signa." ".$rs->fields['satuan_dosis']." ".ucwords(strtolower($rs->fields['desc2'])),
            'VACDCPC'       => $rs->fields['waktu_minum_tambahan'],
            'VMINUM'       	=> $rs->fields['waktu_minum'],
            'VPERINGATAN'   => $rs->fields['peringatan'],
            'DOC'       => ($rs->fields['doctor_id']!='') ? $rs->fields['doctor_name'] : '',
            'VSIGNAPLUS'      => $signaPlus,
            'VWARNING'        => $warning,
            'VKETERANGAN'     => $keterangan,
            'VRESEP'        => $rs->fields['no_resep'], 
            'TGL_LAHIR'     => date('d/m/Y',strtotime($rs->fields['tgl_lahir'])),
            'VNOREG'        => $txtnoreg,         
            'VUMUR'       => ($usia == '') ? '' : " / ($usia)",
            'VJK'       => ($rs->fields['jk'] != '' ) ? (($rs->fields['jk'] == 'm' ) ? 'M' : 'F') : '',
            'VROUTE'      => ($rs->fields['route_b']) ? $rs->fields['route_b'] : '&nbsp;',
            //'EXP_DATE_ETIKET' => ($rs->fields['exp_date_etiket']) ? date('d-m-Y',strtotime($rs->fields['exp_date_etiket'])) : '',
            'EXP_DATE_ETIKET' => ($exp_date_etiket[$rs->fields['kode_trans_d']][0]) ? date('d-m-Y',strtotime($exp_date_etiket[$rs->fields['kode_trans_d']][0])) : '',
            'VNONE_RACIK'=> ($is_detail[$rs->fields['kode_trans_d']]=='t') ? 'none' : '',
            'VNONE_PATEN'=> ($is_detail[$rs->fields['kode_trans_d']]=='t') ? '' : 'none',
            'VDETAIL_RACIKAN'=> ($kode_brg == 'OBT00000' && $is_detail[$rs->fields['kode_trans_d']] == 't') ? $this->detail_racikan($base,$rs->fields['noreg'],$rs->fields['kode_trans_d'],false) : '',
            'VSTYLE_RACIK'=> ($is_detail[$rs->fields['kode_trans_d']]=='t') ? 'text-align:center' : '',
            'VHEIGHT_RACIK'=> ($is_detail[$rs->fields['kode_trans_d']]=='t') ? '0px' : '10px',
            'VHEIGHT_PATEN'=> ($is_detail[$rs->fields['kode_trans_d']]=='t') ? '10px' : '0px',

          ));

					$tpl->parseConcatDynamic('row');
				} else {
					$dataEtiket[$i]['tipe'][]             = 'rajal';
					$dataEtiket[$i]['VNAMAPASIEN'][]      = strtoupper($rs->fields['nama_pasien']) . (!empty($rs->fields['title']) ? ', '.$rs->fields['title'] : '');
					$dataEtiket[$i]['VNORM'][]            = $norm;
					$dataEtiket[$i]['VDAY'][]             = strtoupper($day);
					$dataEtiket[$i]['VASAL'][]            = $asal;
					$dataEtiket[$i]['WAKTU_TGL'][]        = date('d',strtotime($text_tanggal));
					$dataEtiket[$i]['WAKTU_KEADAAN'][]    = $ket_waktu;
					$dataEtiket[$i]['VWARD'][]            = $vward;
					$dataEtiket[$i]['VTGL'][]             = date('d/m/Y', strtotime($rs->fields['tanggal']));
					$dataEtiket[$i]['VTGL_TEXT'][]        = strtoupper($dp->isodate2stringina(date('Y-m-d',strtotime($text_tanggal))));
					$dataEtiket[$i]['VQTY'][]             = floatval($rs->fields['banyak']).' '.$satuan_tambahan;
					$dataEtiket[$i]['QTOT'][]             = floatval($rs->fields['banyak']).' '.$rs->fields['satuan_ori'];
					$dataEtiket[$i]['DOC'][]              = ($rs->fields['doctor_id']!='') ? $rs->fields['doctor_name'] : '';
					$dataEtiket[$i]['VNMOBAT'][]          = $rs->fields['nama_brg'];
					$dataEtiket[$i]['VSIGNA'][]           = $signa." ".$rs->fields['satuan_dosis']." ".ucwords(strtolower($rs->fields['desc2']));
					$dataEtiket[$i]['VACDCPC'][]          = $rs->fields['waktu_minum_tambahan'];
					$dataEtiket[$i]['VMINUM'][]          	= $rs->fields['waktu_minum'];
					$dataEtiket[$i]['VPERINGATAN'][]      = $rs->fields['peringatan'];
					$dataEtiket[$i]['TGL_LAHIR'][]        = date('d/m/Y',strtotime($rs->fields['tgl_lahir']));
					$dataEtiket[$i]['VSIGNAPLUS'][]       = $signaPlus;
					$dataEtiket[$i]['VWARNING'][]         = $warning;
					$dataEtiket[$i]['VKETERANGAN'][]      = $keterangan;
					$dataEtiket[$i]['VRESEP'][]           = $rs->fields['no_resep'];
					$dataEtiket[$i]['VNOREG'][]           = $txtnoreg;
					$dataEtiket[$i]['VUMUR'][]            = ($usia == '') ? '' : " / ($usia)";
					$dataEtiket[$i]['VJAM_MINU'][]        = $jam_minu;
					$dataEtiket[$i]['VROUTE'][]           = ($rs->fields['route_b']) ? $rs->fields['route_b'] : '';
					$dataEtiket[$i]['VJK'][]              = strtoupper($rs->fields['jk']);
					$dataEtiket[$i]['EXP_DATE_ETIKET'][]  = ($exp_date_etiket[$rs->fields['kode_trans_d']][0]) ? date('d-m-Y',strtotime($exp_date_etiket[$rs->fields['kode_trans_d']][0])) : '';
					$dataEtiket[$i]['VNONE_RACIK'][]      = ($is_detail[$rs->fields['kode_trans_d']]=='t') ? 'none' : '';
					$dataEtiket[$i]['VNONE_PATEN'][]      = ($is_detail[$rs->fields['kode_trans_d']]=='t') ? '' : 'none';
					$dataEtiket[$i]['VDETAIL_RACIKAN'][]  = ($kode_brg == 'OBT00000' && $is_detail[$rs->fields['kode_trans_d']] == 't') ? $this->detail_racikan($base,$rs->fields['noreg'],$rs->fields['kode_trans_d'],true) : '';
					$dataEtiket[$i]['VSTYLE_RACIK'][]     = ($is_detail[$rs->fields['kode_trans_d']]=='t') ? 'text-align:center' : '';
					$dataEtiket[$i]['VHEIGHT_RACIK'][]    = ($is_detail[$rs->fields['kode_trans_d']]=='t') ? '0px' : '10px';
					$dataEtiket[$i]['VHEIGHT_PATEN'][]    = ($is_detail[$rs->fields['kode_trans_d']]=='t') ? '10px' : '0px';
					$dataEtiket[$i]['VKODE_SATUAN'][]     = $rs->fields['kode_satuan'];

					$dataEtiket[$i]['VALAMAT_RS'][]     = $base->dbgetone("SELECT data from configs where confname='company_address'");
					$dataEtiket[$i]['VTELP_RS'][]     = $base->dbgetone("SELECT data from configs where confname='company_phone'");
					$dataEtiket[$i]['VED'][]     = 'ED :';
				}
      }

      $rs->moveNext();
    }

    if( $is_pdf == 't' )
    {
      if($tipe_print_biruputih != ''){
        if(empty($dataEtiket)){
          myprint_r($dataEtiket);
          die("<script>window.close();</script>");
        } 
      }
      
      $data_header['logo']     = $base->dbGetOne("select data from configs where confname='logo_print_pdf'");
      $data_header['addr']     = $base->dbGetOne("select data from configs where confname='company_address'");
      $data_header['phone']    = $base->dbGetOne("select data from configs where confname='company_phone'");
      $data_header['city']     = $base->dbGetOne("select data from configs where confname='city'");
      $data_header['prov']     = $base->dbGetOne("select data from configs where confname='provinsi'");
      $data_header['rsname']   = $base->dbGetOne("select data from configs where confname='company_name'");
      $data = serialize($dataEtiket);
      return $this->_printEtiketPdf($base,$data,$data_header,'jalan');
    }
    
    $tpl->Assign(array( 
      'apoteker'  => $base->dbGetOne("SELECT data FROM configs WHERE confname='apoteker'"),
      'SIPA'  => $base->dbGetOne("SELECT data FROM configs WHERE confname='apotek_sp'"),
      'ward'  => $base->getLang('Farmasi'),
      'tgl' => $base->getLang('Tgl'),
      'posting' => $base->getLang('No. Kwitansi'),
      'resep' => $base->getLang('No. Resep'),
      'qty' => $base->getLang('Qty'),
      'NOMOR_RESEP'=> $nomor_resep,
    ));
    
    $this->tpl = $tpl;
  }

  function detail_racikan($base,$regpid,$kode_trans_d,$pdf=false)/*{{{*/
  {
    // if($this->S['userdata']->pid == 1) $base->db->debug = true;
    $sql = "SELECT distinct d.gltdid,e.kode_brg,e.nama_brg,(CASE WHEN d.subid is not null THEN 'anak racikan' ELSE 'header' END) as status
    ,d.kode_satuan,(d.vol*-1) as vol,a.kode_trans,
    e.satuan_dosis,e.dosis,a.kode_trans_daily as kode_elek FROM transaksi a
    JOIN transaksi_d b on (a.kode_trans = b.kode_trans)
    JOIN gl_trans c on (a.noreg = c.regpid and c.gttid=10)
    JOIN gl_transdetail d on(c.gltid = d.gltid AND d.gttid_type = b.kode_trans_d)
    JOIN mst_barang e on (d.kode_brg = e.kode_brg)
    AND d.reff_date is not null
    AND d.kode_brg is not null
    AND d.kode_satuan is not NULL
    and d.kode_gk is not null
    AND b.kode_trans_d = '".$kode_trans_d."'
    AND d.subid is not null
    AND a.noreg={$regpid}
    
    ";

    $rs = $base->dbquery($sql);

    $table = "";

    $data_array = array();

    if(!$rs->EOF)
    { 
      $table = "<table width='100%'>";
      while(!$rs->EOF)
      {
        $satuan_dosis = "";
        $satuan_puyer = $base->dbgetone("SELECT kode_satuan FROM transaksi_puyer_d WHERE kode_brg = '".$rs->fields['kode_brg']."' AND kode_trans = '".$rs->fields['kode_trans']."'");
        $banyak_puyer = $base->dbgetone("SELECT banyak FROM transaksi_puyer_d WHERE kode_brg = '".$rs->fields['kode_brg']."' AND kode_trans = '".$rs->fields['kode_trans']."'");

        if($satuan_puyer == $rs->fields['satuan_dosis'])
        {
          $satuan_dosis = abs($banyak_puyer).'/'.$rs->fields['dosis'];
        }
        else
        {
          $satuan_dosis = $banyak_puyer;
        }

        /*if($rs->fields['kode_elek']!='')
        {
          $vol_elek = $base->dbgetone("SELECT banyak FROM transaksi_daily_d WHERE kode_trans = '".$rs->fields['kode_elek']."' AND kode_brg = '".$rs->fields['kode_brg']."' AND upper(kode_satuan) = upper('".$rs->fields['satuan_dosis']."')");
        }*/

        $table .= "<tr>";
        $table .= "<td width='70%'>".$rs->fields['nama_brg']."</td>";
        $table .= "<td width='10%' align='center' >".$satuan_dosis."</td>";
        $table .= "<td width='10%' align='center'>".$rs->fields['kode_satuan']."</td>";
        $table .= "<td width='10%' align='center'>".(number_format($rs->fields['vol'],'2','.',','))."</td>";
        $table .= "</tr>";

        $data_array[] = array($rs->fields['nama_brg'], $satuan_dosis, $rs->fields['kode_satuan'], floatVal(number_format($rs->fields['vol'],'2','.',',')));

        $rs->moveNext();
      }
      $table .= "</table>";
    }

    if ( $pdf ){
      return $data_array;
    } else {
      return $table;
    }

  }/*}}}*/
  
  function sub_printEtiket_olds($base)
  {
    $tpl = $base->_get_tpl('printEtiket.html');
    $tpl->defineDynamicBlock(array('row'));
    
    #$base->db->debug = true;
    $this->info_rs($base,$tpl);
    
    $tgl = $this->get_var('tgl');
    $kode_trans = $this->get_var('kode_trans');
    $gltid = $this->get_var('gltid');
    $mode = $this->get_var('mode');
    $kode_gk = $this->get_var('kode_gk');
    $print = $this->get_var('jml');
    
    //akim
    $sql = "SELECT h.desc,h.desc2,h.satuan,g.otoritas_d
                ,c.no_reg,a.kode_trans_d,b.tanggal,a.banyak
                ,b.nama_pasien,
        CASE WHEN a.kode_brg='OBT00000' THEN 
          a.nama_barang
        ELSE
          e.nama_brg
        END
        as nama_brg
                ,(SELECT x.sdesc FROM signa x WHERE x.type=1 and lower(x.scode)=lower(a.signa)) AS signa
                ,(SELECT x.sdesc FROM signa x WHERE x.type=2 and lower(x.scode)=lower(a.signa_tambahan)) AS signa_tambahan
                ,(SELECT x.sdesc FROM signa x WHERE x.type=0 and lower(x.scode)=lower(a.dosis)) AS dosis
                ,(SELECT x.sdesc FROM signa x WHERE x.type=4 and lower(x.scode)=lower(a.peringatan)) AS peringatan
                ,b.no_resep,c.pid,c.is_inpatient
                ,c.current_bed_nr as hbid,f.name_short,f.did,a.kode_brg,a.kode_satuan
                ,(CASE WHEN b.norm = 0 AND asal_pasien = 'OTC' THEN a.signa ||' '|| a.kode_satuan ELSE a.signa END) as signa_b
                -- ,a.signa_tambahan as signa_tambahan_b
                ,a.peringatan as signa_tambahan_b
                ,a.dosis as dosis_b
                ,a.peringatan as peringatan_b
        ,(CASE WHEN c.pid=0 THEN AGE(c.reg_date, c.lahir_bebas) ELSE AGE(c.reg_date, x.date_birth) END) as um
        ,(CASE WHEN c.pid=0 THEN c.sex_bebas ELSE x.sex END) as jk
                FROM transaksi_d a
                JOIN transaksi b ON (a.kode_trans=b.kode_trans)               
                JOIN mst_otoritas_d g ON (b.kode_gk = g.kode_otoritas_d)
                JOIN mst_barang e ON (a.kode_brg=e.kode_brg)
                LEFT JOIN mst_satuan h ON (h.kode_satuan=e.kode_satuan AND h.kode_satuan=a.kode_satuan)
                JOIN regpatient c ON (b.noreg=c.regpid)
                JOIN department f ON (f.did=c.current_dept_nr)
                LEFT JOIN person x ON (c.pid=x.pid)
                --LEFT JOIN bill_patient d ON (d.regpid=b.noreg)
                WHERE DATE(b.tanggal) = DATE('$tgl') AND b.kode_trans=$kode_trans AND b.kode_gk=$kode_gk";
    
    $rs = $base->dbQuery($sql);
    //EXTRACT(year from AGE(NOW(), c.date_birth)) as umur
    // if($_SESSION['userdata']->pid==1)echo "<pre>".$sql."</pre>";
    loadclass('dateparse');
    $dp = new dateparse;
    
    while(!$rs->EOF)
    {
        $kode_brg = $rs->fields['kode_brg'];
        $kode_satuan = $rs->fields['kode_satuan'];
        if($rs->fields['is_inpatient']=='t') {
          $sqd = "SELECT class_name,bed_prefix FROM vhotel_bed WHERE hbid=".$rs->fields['hbid'];
          //$hcid = $base->dbGetOne("SELECT hcid FROM vhotel_bed WHERE hbid=".$rs->fields['hbid']);
          $vdept = $base->dbQuery($sqd);
          $asal = $base->getLang('Rawat Inap');
          $norm = "[".$this->get_medical_record_id($rs->fields['pid'])."]";
          $txtnoreg = "[".$rs->fields['no_reg']."]";
          $vward = "Farmasi ". $asal . " / " .$vdept->fields['bed_prefix']. " / " . $vdept->fields['class_name'] . " / ". $rs->fields['otoritas_d'];
        } else {
          $vdept = $rs->fields['name_short'];
          $asal = $base->getLang('Rawat Jalan');          
          $norm = "[".$this->get_medical_record_id($rs->fields['pid'])."]";
          $txtnoreg = "[".$rs->fields['no_reg']."]";
          //$hcid = ($rs->fields['did']!='')?$rs->fields['did']:0;
          $vward = $rs->fields['otoritas_d'];
        }   
      
      //$bpid = ($rs->fields['bpid']=='')?0:$rs->fields['bpid'];
      //if($rs->fields['kode_trans_d']==$print[$rs->fields['kode_trans_d']]
      $signa = $this->compare2statement($rs->fields['signa'], $rs->fields['signa_b']);
      $signaPlus = $this->compare2statement($rs->fields['signa_tambahan'], $rs->fields['signa_tambahan_b']);
      $satuan_tambahan = $rs->fields['kode_satuan'];//$this->compare2statement($rs->fields['kode_satuan'], $rs->fields['dosis_b'],'satuan');
      $warning = $this->compare2statement($rs->fields['peringatan'], $rs->fields['peringatan_b']);
            $keterangan = $rs->fields['dosis_b'];

      if($rs->fields['um'] != '') {
        $usia = $base->dbGetOne("SELECT EXTRACT(YEAR FROM INTERVAL '{$rs->fields['um']}')");
        if  ( @intval($usia) == 0 ) {
          $usia = $base->dbGetOne("SELECT EXTRACT(MONTH FROM INTERVAL '{$rs->fields['um']}')");
          if  ( @intval($usia) == 0 ) {
            $usia = $base->dbGetOne("SELECT EXTRACT(DAY FROM INTERVAL '{$rs->fields['um']}')");   
            $usia .= ' hari';
          } else {
            $usia .= ' bln';    
          }
        } else {
          $usia .= ' Th';
        }
      } else {
        $usia = '';
      }
      
      for($i=0;$i<$print[$rs->fields['kode_trans_d']][0];$i++)
      {
        //$signa = $this->_signaCalculation($base,$kode_brg,$kode_satuan);
        
        $tpl->assignDynamic('row', array(
            'VNAMAPASIEN'     => strtoupper($rs->fields['nama_pasien']),
            'VNORM'           => $norm,
            'VASAL'           => $asal,
            'VROOM'         => $vdept,
            'VWARD'         => $vward,            
            'VTGL'            => $dp->dbtstamp2string($rs->fields['tanggal']),
            'VQTY'          => number_format($rs->fields['banyak']).' '.$satuan_tambahan,
            'VNMOBAT'       => $rs->fields['nama_brg'],
            'VSIGNA'        => $signa." ".ucwords(strtolower($rs->fields['desc2'])),
            'VSIGNAPLUS'      => $signaPlus,
            'VWARNING'        => $warning,
            'VKETERANGAN'     => $keterangan,
            'VRESEP'        => $rs->fields['no_resep'], 
            'VNOREG'        => $txtnoreg,         
            'VUMUR'       => ($usia == '') ? '' : " / ($usia)",
            'VJK'       => strtoupper($rs->fields['jk']),//($rs->fields['jk'] != '' ) ? (($rs->fields['jk'] == 'm' ) ? '(L)' : '(P)') : '',
          ));
        $tpl->parseConcatDynamic('row');
      }
      
      
      $rs->moveNext();
    }
    
    $tpl->Assign(array( 
      'apoteker'  => $base->dbGetOne("SELECT data FROM configs WHERE confname='apoteker'"),
      'SIPA'  => $base->dbGetOne("SELECT data FROM configs WHERE confname='apotek_sp'"),
      'ward'  => $base->getLang('Farmasi'),
      'tgl' => $base->getLang('Tgl'),
      'posting' => $base->getLang('No. Kwitansi'),
      'resep' => $base->getLang('No. Resep'),
      'qty' => $base->getLang('Qty'),
    ));
    
    $this->tpl = $tpl;
  }


  function sub_printEtiketUdd($base)
  {
    $tpl = $base->_get_tpl('printEtiketUdd.html');
    $tpl->defineDynamicBlock(array('row'));
    
    //$base->db->debug = true;
    $this->info_rs($base,$tpl);
    
    $tgl = $this->get_var('tgl');
    $kode_trans = $this->get_var('kode_trans');
    $gltid = $this->get_var('gltid');
    $mode = $this->get_var('mode');
    $kode_gk = $this->get_var('kode_gk');
    $print = $this->get_var('jml');
    $waktumin = $this->get_var('waktumin');
    $is_detail = $this->get_var('is_detail');
    $exp_date_etiket = $this->get_var('exp_date_etiket');
    $selisih = $this->get_var('selisih');
    $type_resep = $this->get_var('type_resep');

    ## run fungsi update exp_dulu
    $this->update_exp_etiket($base,$exp_date_etiket);
    ## end run update;

    $addjoin = '';
    if ($type_resep == 'udd') $addjoin = "JOIN transaksi_daily_d td ON td.kode_trans_d = a.kode_trans_d_daily AND td.is_tipe_udd = 't'";

  //  $this->myprint_r($waktumin);  
    //akim
    $sql = "SELECT h.desc,h.desc2,h.satuan,g.otoritas_d
                ,c.no_reg,a.kode_trans_d,b.tanggal,a.banyak
                ,b.nama_pasien,
        CASE WHEN a.kode_brg='OBT00000' THEN 
          a.nama_barang
        ELSE
          e.nama_brg
        END
        as nama_brg
                ,(SELECT x.sdesc FROM signa x WHERE x.type=1 and lower(x.scode)=lower(a.signa)) AS signa
                ,(SELECT x.sdesc FROM signa x WHERE x.type=2 and lower(x.scode)=lower(a.signa_tambahan)) AS signa_tambahan
                ,(SELECT x.sdesc FROM signa x WHERE x.type=0 and lower(x.scode)=lower(a.dosis)) AS dosis
                ,(SELECT x.sdesc FROM signa x WHERE x.type=4 and lower(x.scode)=lower(a.peringatan)) AS peringatan
                ,b.no_resep,c.pid,c.is_inpatient
                ,c.current_bed_nr as hbid,f.name_short,f.did,a.kode_brg,a.kode_satuan
                ,a.signa as signa_b
                ,a.signa_tambahan as signa_tambahan_b
                ,a.dosis as dosis_b
                ,a.peringatan as peringatan_b
        ,(CASE WHEN c.pid=0 THEN AGE(c.reg_date, c.lahir_bebas) ELSE AGE(c.reg_date, x.date_birth) END) as um
        ,(CASE WHEN c.pid=0 THEN c.sex_bebas ELSE x.sex END) as jk
        ,(CASE WHEN c.pid=0 THEN c.lahir_bebas ELSE x.date_birth END) as tgl_lahir 
        ,c.doctor_id
        ,e.route as route_b
        ,a.exp_date_etiket as exp_date_etiket_b
        ,a.kode_trans_d as kode_d
        ,b.noreg
        ,a.kode_satuan as kode_satuan
        ,a.duration as duration
        ,b.kode_trans_daily as kode_udd
        ,b.kode_trans as id_header
        ,a.kode_trans_d_daily as kode_daily_d
        ,a.signa as signa_ori
        ,a.kode_satuan as satuan_ori
        ,a.waktu_minum_tambahan
                FROM transaksi_d a
                JOIN transaksi b ON (a.kode_trans=b.kode_trans)               
                JOIN mst_otoritas_d g ON (b.kode_gk = g.kode_otoritas_d)
                JOIN mst_barang e ON (a.kode_brg=e.kode_brg)
                LEFT JOIN mst_satuan h ON (h.kode_satuan=e.kode_satuan AND h.kode_satuan=a.kode_satuan)
                JOIN regpatient c ON (b.noreg=c.regpid)
                JOIN department f ON (f.did=c.current_dept_nr)
                LEFT JOIN person x ON (c.pid=x.pid)
                $addjoin
                --LEFT JOIN bill_patient d ON (d.regpid=b.noreg)
                WHERE DATE(b.tanggal) = DATE('$tgl') AND b.kode_trans=$kode_trans AND b.kode_gk=$kode_gk";
    
    $rs = $base->dbQuery($sql);
    //EXTRACT(year from AGE(NOW(), c.date_birth)) as umur
     //if($_SESSION['userdata']->pid==1)echo "<pre>".$sql."</pre>";
    loadclass('dateparse');
    $dp = new dateparse;
    
    while(!$rs->EOF)
    {
        $kode_brg = $rs->fields['kode_brg'];
        $nomor_resep = $rs->fields['no_resep'];
        $kode_satuan = $rs->fields['kode_satuan'];
        if($rs->fields['is_inpatient']=='t') {
          $sqd = "SELECT class_name,bed_prefix FROM vhotel_bed WHERE hbid=".$rs->fields['hbid'];
          //$hcid = $base->dbGetOne("SELECT hcid FROM vhotel_bed WHERE hbid=".$rs->fields['hbid']);
          $vdept = $base->dbQuery($sqd);
          $asal = $base->getLang('Rawat Inap');
          $norm = "[".$this->get_medical_record_id($rs->fields['pid'])."]";
          $txtnoreg = "[".$rs->fields['no_reg']."]";
          $vward = "Farmasi ". $asal . " / " .$vdept->fields['bed_prefix']. " / " . $vdept->fields['class_name'] . " / ". $rs->fields['otoritas_d'];
        } else {
          $vdept = $rs->fields['name_short'];
          $asal = $base->getLang('Rawat Jalan');          
          $norm = "[".$this->get_medical_record_id($rs->fields['pid'])."]";
          $txtnoreg = "[".$rs->fields['no_reg']."]";
          //$hcid = ($rs->fields['did']!='')?$rs->fields['did']:0;
          $vward = $rs->fields['otoritas_d'];
        }   
      
      //$bpid = ($rs->fields['bpid']=='')?0:$rs->fields['bpid'];
      //if($rs->fields['kode_trans_d']==$print[$rs->fields['kode_trans_d']]
      $signa = $this->compare2statement($rs->fields['signa'], $rs->fields['signa_b']);
      $signaPlus = $this->compare2statement($rs->fields['signa_tambahan'], $rs->fields['signa_tambahan_b']);

      if($rs->fields['kode_daily_d'] == 0)
      {
        $satuan_tambahan = $rs->fields['kode_satuan'];//$this->compare2statement($rs->fields['kode_satuan'], $rs->fields['dosis_b'],'satuan');
      }
      else
      {
        $get_satuan_dosis = $base->dbgetone("SELECT satuan_dosis FROM transaksi_daily_d WHERE kode_trans = '".$rs->fields['kode_udd']."' AND kode_brg = '".$rs->fields['kode_brg']."'");

        if($rs->fields['kode_satuan'] == strtoupper($get_satuan_dosis))
        {
          $satuan_tambahan = $rs->fields['kode_satuan'];
        }
        else
        {
          $satuan_tambahan = $get_satuan_dosis;//$rs->fields['kode_satuan'];//$this->compare2statement($rs->fields['kode_satuan'], $rs->fields['dosis_b'],'satuan');
        }

      }
      

      $warning = $this->compare2statement($rs->fields['peringatan'], $rs->fields['peringatan_b']);
            $keterangan = $rs->fields['dosis_b'];

      if($rs->fields['um'] != '') {
        $usia = $base->dbGetOne("SELECT EXTRACT(YEAR FROM INTERVAL '{$rs->fields['um']}')");
        if  ( @intval($usia) == 0 ) {
          $usia = $base->dbGetOne("SELECT EXTRACT(MONTH FROM INTERVAL '{$rs->fields['um']}')");
          if  ( @intval($usia) == 0 ) {
            $usia = $base->dbGetOne("SELECT EXTRACT(DAY FROM INTERVAL '{$rs->fields['um']}')");   
            $usia .= ' hari';
          } else {
            $usia .= ' bln';    
          }
        } else {
          $usia .= ' Th';
        }
      } else {
        $usia = '';
      }

      if($rs->fields['kode_daily_d'] == 0)
      {

        $duration[$rs->fields['kode_brg']] = $base->dbgetone("SELECT duration FROM transaksi_daily_d WHERE kode_trans = '".$rs->fields['kode_udd']."' AND kode_brg_ganti = '".$rs->fields['kode_brg']."'");

      $jam_mulais[$rs->fields['kode_brg']] = $base->dbgetone("SELECT jam_mulai FROM transaksi_daily_d WHERE kode_trans = '".$rs->fields['kode_udd']."' AND kode_brg_ganti = '".$rs->fields['kode_brg']."'");
      }
      else
      {
        
      $duration[$rs->fields['kode_brg']] = $base->dbgetone("SELECT duration FROM transaksi_daily_d WHERE kode_trans = '".$rs->fields['kode_udd']."' AND kode_brg = '".$rs->fields['kode_brg']."'");

      $jam_mulais[$rs->fields['kode_brg']] = $base->dbgetone("SELECT jam_mulai FROM transaksi_daily_d WHERE kode_trans = '".$rs->fields['kode_udd']."' and kode_brg = '".$rs->fields['kode_brg']."'");
      }



    //  $this->myprint_r($duration);

      if(count($waktumin[$rs->fields['kode_brg']]) > 0){
        
        $tot_awal = 1;
        $is_awal = 0;
        $num_a[$rs->fields['kode_brg']] = 0;
        $a_waktu = array();
        $a_tgl = array();

        for($p=0;$p<$duration[$rs->fields['kode_brg']];$p++){

        foreach ($waktumin[$rs->fields['kode_brg']] as $x => $y) {
          $y = explode('_',$y);

          if( $is_awal > 0 )
          {
            $num_b[$rs->fields['kode_brg']] = $num_a[$rs->fields['kode_brg']] + $selisih[$rs->fields['kode_brg']];
            $text_tanggal = $base->dbgetone("select (SELECT date(tanggal)||' '||'".$jam_mulais[$rs->fields['kode_brg']].":00'::time FROM transaksi WHERE kode_trans = ".$rs->fields['id_header'].")::timestamp + INTERVAL '".$num_b[$rs->fields['kode_brg']]." Hour' ");
          

            $date_tanggal = date('d-m-Y',strtotime($text_tanggal));
            array_push($a_tgl,$date_tanggal);

          }
          else
          {

            $text_tanggal = $rs->fields['tanggal'];

            $date_tanggal = date('d-m-Y',strtotime($text_tanggal));
            array_push($a_tgl,$date_tanggal);

            
          }


          //$num_b = $num_a + $selisih[$rs->fields['kode_brg']];
          for($i=0;$i<$print[$rs->fields['kode_trans_d']][0];$i++)
          {

            $jam_minu = "";
            $ket_waktu = "";
            if($y[0] != "")
            {

              $y[0] = ($y[0]==24) ? 0 : $y[0];


              if($y[0]<10) {$jam_minu = "0".$y[0].".00";}
              elseif($y[0]>=10){$jam_minu = $y[0].".00";}


              if($y[0]>=0 && $y[0]<=10)
              {
                $ket_waktu = 'PAGI';
                array_push($a_waktu,$ket_waktu);
              }
              elseif($y[0]>10 && $y[0]<=16)
              {
                $ket_waktu = 'SIANG';
                array_push($a_waktu,$ket_waktu);

              }
              elseif($y[0]>16 && $y[0]<=24)
              {
                $ket_waktu = 'MALAM';
                array_push($a_waktu,$ket_waktu);

              }
            }




            switch (date('w',strtotime($text_tanggal))) {
              case '1':
                $day = 'Senin';
                break;
              case '2':
                $day = 'Selasa';
                break;
              case '3':
                $day = 'Rabu';
                break;
              case '4':
                $day = 'Kamis';
                break;
              case '5':
                $day = 'Jumat';
                break;
              case '6':
                $day = 'Sabtu';
                break;
              case '0':
                $day = 'Minggu';
                break;

              
              default:
                # code...
                break;
            }

            if ( strpos($rs->fields['signa_ori'], 'DD') )
              $qty_signa = explode('DD', strtoupper($rs->fields['signa_ori']))[1];
            else
              $qty_signa = $rs->fields['signa_ori'];

            $tpl->assignDynamic('row', array(
                'VNAMAPASIEN'     => strtoupper($rs->fields['nama_pasien']),
                'VNORM'           => $norm,
                'VDAY'        => strtoupper($day),
                'VASAL'           => $asal,
                'VROOM'         => $vdept,
                'WAKTU_TGL'     => date('d',strtotime($text_tanggal)),
                'WAKTU_KEADAAN'   => $ket_waktu,
                'VWARD'         => $vward,            
                'VTGL'            => $dp->dbtstamp2string_short($rs->fields['tanggal']),
                'VTGL_TEXT'     => strtoupper($dp->isodate2stringina(date('Y-m-d',strtotime($text_tanggal)))),
                #'VQTY'         => number_format($rs->fields['banyak']).' '.$satuan_tambahan,
    'VQTY'          => floatval($qty_signa).' '.$satuan_tambahan,
    'VSIGNANYA'     => $rs->fields['signa_ori'],
                'QTOT'          => floatval($rs->fields['banyak']).' '.$rs->fields['satuan_ori'],
                'DOC'       => ($rs->fields['doctor_id']!='') ? $base->dbGetone("SELECT name_real FROM person WHERE pid = '".$rs->fields['doctor_id']."'") : '',    
                'VNMOBAT'       => $rs->fields['nama_brg'],
                'VSIGNA'        => $signa." ".ucwords(strtolower($rs->fields['desc2'])),
                'VACDCPC'       => $rs->fields['waktu_minum_tambahan'],
                'TGL_LAHIR'     => date('M d, Y',strtotime($rs->fields['tgl_lahir'])),
                'VSIGNAPLUS'      => $signaPlus,
                'VWARNING'        => $warning,
                'VKETERANGAN'     => $keterangan,
                'VRESEP'        => $rs->fields['no_resep'], 
                'VNOREG'        => $txtnoreg,         
                'VUMUR'       => ($usia == '') ? '' : " / ($usia)",
                'VJAM_MINU'     => $jam_minu,
                'VROUTE'      => ($rs->fields['route_b']) ? $rs->fields['route_b'] : '&nbsp;',
                'VJK'       => strtoupper($rs->fields['jk']),//($rs->fields['jk'] != '' ) ? (($rs->fields['jk'] == 'm' ) ? '(L)' : '(P)') : '',
                'EXP_DATE_ETIKET' => ($exp_date_etiket[$rs->fields['kode_trans_d']][0]) ? date('d-m-Y',strtotime($exp_date_etiket[$rs->fields['kode_trans_d']][0])) : '',
                'VNONE_RACIK'=> ($is_detail[$rs->fields['kode_trans_d']]=='t') ? 'none' : '',
                'VNONE_PATEN'=> ($is_detail[$rs->fields['kode_trans_d']]=='t') ? '' : 'none',
                'VDETAIL_RACIKAN'=> $this->detail_racikan($base,$rs->fields['noreg'],$rs->fields['kode_trans_d']),
                'VSTYLE_RACIK'=> ($is_detail[$rs->fields['kode_trans_d']]=='t') ? 'text-align:center' : '',
                'VHEIGHT_RACIK'=> ($is_detail[$rs->fields['kode_trans_d']]=='t') ? '0px' : '10px',
                'VHEIGHT_PATEN'=> ($is_detail[$rs->fields['kode_trans_d']]=='t') ? '10px' : '0px',
                'VKODE_SATUAN'=> $rs->fields['kode_satuan'],
              ));
            $tpl->parseConcatDynamic('row');
          }
        
          $num_a[$rs->fields['kode_brg']] = $num_b[$rs->fields['kode_brg']];
          $is_awal = 1;
          $tot_awal++;
        }

      }

    }
      
      
      
      $rs->moveNext();
    }


  //  $this->myprint_r(array_unique($a_tgl));

    $combo_waktu = "<select name='waktunya' id='waktunya' ><option></option>";

    foreach (array_unique($a_waktu) as $key => $value) {
      $combo_waktu .= "<option value='".$value."'>".$value."</option>";
    }
    $combo_waktu .= "</select>";


    $combo_tgl = "<select name='tglnya' id='tglnya'><option></option>";

    foreach (array_unique($a_tgl) as $k => $v) {
      $combo_tgl .= "<option value='".(date('d',strtotime($v)))."'>".(date('d F Y',strtotime($v)))."</option>";
    }
    $combo_tgl .= "</select>";
    
    $tpl->Assign(array( 
      'apoteker'  => $base->dbGetOne("SELECT data FROM configs WHERE confname='apoteker'"),
      'SIPA'  => $base->dbGetOne("SELECT data FROM configs WHERE confname='apotek_sp'"),
      'ward'  => $base->getLang('Farmasi'),
      'tgl' => $base->getLang('Tgl'),
      'posting' => $base->getLang('No. Kwitansi'),
      'resep' => $base->getLang('No. Resep'),
      'qty' => $base->getLang('Qty'),
      'NOMOR_RESEP'=> $nomor_resep,
      'COMBO_WAKTU'=> "Waktu ".$combo_waktu,
      'COMBO_TGL'=> "Tanggal ".$combo_tgl,
    ));
    
    $this->tpl = $tpl;
  }
  
  /***
  * digunakan buat check signa dan teman2nya
  * $s1 = signa dari table signa
  * $s2   = signa dari table transaksi
  **/
  function compare2statement($s1,$s2,$custom='')/*{{{*/
  {
          $res = '****';
      if($custom=='')
      {
          if($s1=='' && $s2=='')
          {
                  $res = "****";
          }
          elseif($s1=='' && $s2!='')
          {
                  $res = ucwords(strtolower($s2));
          }
          else
          {
                  $res = ucwords(strtolower($s1));
          }
      }
      else if($custom=='satuan')
      {
        if($s1==$s2)
        {
          $res = ucwords(strtolower($s1));
        }
        else if($s2=='')
        {
          $res = ucwords(strtolower($s1));
        }
        else
        {
          $res = ucwords(strtolower($s2));
        }
      }
      return $res;
  }/*}}}*/  
  
  function _signaCalculation($base,$kode_brg,$kode_satuan)
  {
    $hasil = array();
    #$base->db->debug = true;
    // ambil 2 digit di depan
    $kode_brg = substr($kode_brg,0,2);
    $sql = "SELECT ket1,ket2 FROM signa_fixed WHERE kodebrg='$kode_brg' AND kodesatuan='$kode_satuan'";
    $rs = $base->dbQuery($sql); 
    $hasil[0] = $rs->fields['ket1'];
    $hasil[1] = $rs->fields['ket2'];
    return $hasil;
  }
  
  function sub_autoComplete($base)
  {
    $q = $this->get_var('q');
    $sql = "SELECT name_real, to_char(date_birth, 'DD-MM-YYYY') as tgl_lahir,pid FROM person WHERE pid > 1";
    $rs = $base->dbQuery($sql);
        
    //$result = '';
    
    while(!$rs->EOF)
    {
      //$result .= $rs->fields['name_real'] . ';';
      if (strpos(strtolower($rs->fields['name_real']), $q) !== false) {
        echo $rs->fields['name_real'].'|'.$rs->fields['tgl_lahir'].'|'.$rs->fields['pid']."\n";        
      }
      $rs->moveNext();
    }
    
    //$result .= '';
    
    //$result = split(';',$result);
    //print_r($result);
    die;
  }
  
  function sub_printFreeText($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('print_free_resep.html');    
    $tpl1 =& $tpl->defineDynamicBlock('row');
    $tgl = $this->get_var('tgl');
    $kode_trans = $this->get_var('kode');
        $kode_trans_daily = $this->get_var('kode_trans_daily',0);
    $gltid = $this->get_var('gltid');
    $mode = $this->get_var('mode');
    $kode_gk = $this->get_var('kode_gk');
    $resep = $this->get_var('resep');
    
    loadclass('dateparse');
    $dp = new dateparse;

    $this->info_rs($base, $tpl);
    
    $s = "SELECT a.nama_user,b.pid,a.nama_pasien,a.noreg, b.no_reg,a.tanggal,b.doctor_id,a.no_resep,b.alamat_bebas,EXTRACT(year from AGE(NOW(), c.date_birth)) as umur
        FROM transaksi a, regpatient b, person c
        where b.pid=c.pid AND a.noreg=b.regpid AND a.kode_trans=$kode_trans";
    $pasien = $base->dbQuery($s);
    
    $apoteker = $base->dbGetOne("SELECT data FROM configs WHERE confname='apoteker'");
    $sp = $base->dbGetOne("SELECT data FROM configs WHERE confname='apotek_sp'");
    
    $tpl->Assign(array(
      'VNORM'     => $this->get_medical_record_id($pasien->fields['pid']),
      'VREG'  => $pasien->fields['no_reg'],
      'VNAMA_PASIEN' => $pasien->fields['nama_pasien'],
      'VALAMAT' => $pasien->fields['alamat_bebas'],
      'VTGL'   => $dp->dbtstamp2string($pasien->fields['tanggal']),
      'VDOC'  => $this->_get_doctor_name($base, $pasien->fields['doctor_id']),
      'VRESEP'  => $pasien->fields['no_resep'],
      'VUMUR'   => $pasien->fields['umur'],
      'VNOW'    => $dp->dbtstamp2string(date('Y-m-d')),
      'VUSER'   => $apoteker,//$pasien->fields['nama_user'],
      'SP'    => $sp,
    ));
    
    
    if($resep=="") die('Resep tidak boleh kosong');
    $arr = explode("\r",$resep);

    foreach($arr as $key=>$val)
    {       
      $tpl->assignDynamic('row', array(
          'VFREETEXT' => '<td>'.$val.'</td>',
      ));
      $tpl->parseConcatDynamic('row');
    }   
    
    $this->tpl = $tpl;
  }/*}}}*/
  
  function sub_printResep($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('print_copy_resep.html');    
    $tpl1 =& $tpl->defineDynamicBlock('row');   
    
    $tgl = $this->get_var('tgl');
    $kode_trans = $this->get_var('kode');
        $kode_trans_daily = $this->get_var('kode_trans_daily',0);
    $gltid = $this->get_var('gltid');
    $mode = $this->get_var('mode');
    $kode_gk = $this->get_var('kode_gk');
    
    #$base->db->debug = true;
    
    loadclass('dateparse');
    $dp = new dateparse;
    
    $s = "SELECT a.asal_pasien,a.nama_user,b.pid,a.nama_pasien,a.noreg, b.no_reg,a.tanggal,b.doctor_id,a.no_resep,
                     b.alamat_bebas,EXTRACT(year from AGE(NOW(), c.date_birth)) as umur, resep_manual
        FROM transaksi_daily a, regpatient b, person c
        where b.pid=c.pid AND a.noreg=b.regpid AND a.kode_trans=$kode_trans_daily";
    $pasien = $base->dbQuery($s);
    
    $apoteker = $base->dbGetOne("SELECT data FROM configs WHERE confname='apoteker'");
    $sp = $base->dbGetOne("SELECT data FROM configs WHERE confname='apotek_sp'");
    
    $tpl->Assign(array(
      'VNORM'        => $this->get_medical_record_id($pasien->fields['pid']),
      'VREG'         => $pasien->fields['no_reg'],
      'VNAMA_PASIEN' => ucwords(strtolower($pasien->fields['nama_pasien'])),
      'VALAMAT'    => $pasien->fields['alamat_bebas'],
      'VTGL'         => $dp->dbtstamp2string($pasien->fields['tanggal']),
      'VDOC'         => ucwords(strtolower($this->_get_doctor_name($base, $pasien->fields['doctor_id']))),
      'VRESEP'     => $pasien->fields['no_resep'],
      'VUMUR'      => ($pasien->fields['asal_pasien']=='OTC')?"-":$pasien->fields['umur'],
      'VNOW'       => $dp->dbtstamp2string(date('Y-m-d')),
      'VUSER'      => $apoteker,
      'SP'       => $sp,
            'VRACIKAN'     => $pasien->fields['resep_manual']
    ));
    
        if($kode_trans_daily=='0')
        {
            $tpl->assign('row','Data Resep Elektronik tidak ditemukan. Sumber resep bukan dari Resep Elektronik Dokter. <br />Note : Copy Resep bisa dibuat manual di Free Text Copy Resep yang ada di list resep apotek (icon no 6).');
        }
        else
        {
            $sql = "SELECT c.nama_brg, b.kode_satuan, b.banyak, b.signa,b.signa_tambahan, b.peringatan, a.no_resep, b.dosis FROM transaksi_daily a
                    LEFT JOIN transaksi_daily_d b ON(a.kode_trans=b.kode_trans) 
                    LEFT JOIN mst_barang c ON(b.kode_brg=c.kode_brg)
                    WHERE a.kode_trans=".$kode_trans_daily;
    
        $rs = $base->dbQuery($sql);
          
        while(!$rs->EOF)
        {               
          $scode = $base->dbGetOne("SELECT scode FROM signa WHERE sdesc='".$rs->fields['signa']."'");
          $tpl->assignDynamic('row', array(
              'VNAMAPASIEN'  => $rs->fields['nama_pasien'],         
              'VASAL'        => $asal,          
              'VQTY'       => $this->romanNumerals(number_format($rs->fields['banyak'])),
              'VNAMA_OBAT'   => $rs->fields['nama_brg'],
              'VDOSIS'     => ($rs->fields['dosis']=='')?"****":$rs->fields['dosis'],
              'VSIGNA'     => ($rs->fields['signa']=='')?"****":$rs->fields['signa'],
              'VSIGNAPLUS'   => ($rs->fields['signa_tambahan']=='')?"****":$rs->fields['signa_tambahan'],
              'VWARNING'     => ($rs->fields['peringatan']=='')?"****":$rs->fields['peringatan'],         
              'VRESEP'     => $rs->fields['no_resep'],
              'VSATUAN'    => $rs->fields['kode_satuan']          
            ));                     
          $tpl->parseConcatDynamic('row');
          
          $kode_trans_d = $rs->fields['kode_trans_d'];
          
          $rs->moveNext();
        }
        }
      
    $this->tpl = $tpl;
  }/*}}}*/
  
  function romanNumerals($num)/*{{{*/ 
  {
    $n = intval($num);
    $res = '';
     /*** roman_numerals array  ***/
    $roman_numerals = array(
          'M'  => 1000,
          'CM' => 900,
          'D'  => 500,
          'CD' => 400,
          'C'  => 100,
          'XC' => 90,
          'L'  => 50,
          'XL' => 40,
          'X'  => 10,
          'IX' => 9,
          'V'  => 5,
          'IV' => 4,
          'I'  => 1
    );
    
    foreach ($roman_numerals as $roman => $number) 
    {
      /*** divide to get  matches ***/
      $matches = intval($n / $number);
       /*** assign the roman char * $matches ***/
      $res .= str_repeat($roman, $matches);
       /*** substract from the number ***/
      $n = $n % $number;
    }
    /*** return the res ***/
    return $res;
    }/*}}}*/
    
  function sub_acknowledge($base)/*{{{*/
  {
    if($this->get_var('odid')!='')
    {
      $sql = "UPDATE ops_diagnosa SET STATUS_RESEP='t', IS_CHECK_RESEP=TRUE WHERE odid=".$this->get_var('odid');
      $ok = $base->dbQuery($sql);

      echo 'OK';
    }
    die;
  }/*}}}*/
  
  function sub_acknowledge_resep($base)/*{{{*/
  {
        $kode_trans = $this->get_var('kode_trans');
        $type_data  = $this->get_var('type_data');
        $user_id    = $_SESSION['userdata']->pid;
        
        $ok = $base->dbQuery("UPDATE transaksi_daily SET 
                                   is_acknowledge='t', 
                                   acknowledge_time=now(), 
                                   userid_acknowledge=$user_id 
                              WHERE kode_trans=".$kode_trans);

  $ok = $base->dbQuery("UPDATE transaksi_daily_d SET status = '2' WHERE kode_trans = ".$kode_trans);

  $ok = $base->dbQuery("UPDATE note_patient SET is_closed = 't', modify_id = ".$user_id.", modify_time = 'now()' WHERE kode_trans = ".$kode_trans);
        
        $cmd = $this->get_var('from') == 'ranap' ? 'chooseDailyDose_ri' : 'chooseDailyDose';
        if($ok)
        {
          echo "<script language='javascript'>
            alert('Resep telah di acknowledge !');  
            location.replace('?mod=resep_pasien_noheader&cmd=$cmd&type_data=$type_data');
          </script>";
        }
        else
        {
          echo "<script language='javascript'>
            alert('Proses acknowledge GAGAL !');  
            location.replace('?mod=resep_pasien_noheader&cmd=$cmd&type_data=$type_data');
          </script>";
        }
        
  }/*}}}*/
  
  // search multidimention array
  function multidimArrayLocate($array, $text)/*{{{*/
  {
    $arrayResult = array();
    foreach($array as $key => $arrayValue){
      if (is_array($arrayValue)){
        if ($key == $text) $arrayResult[$key] = $arrayValue;
        $temp[$key] = $this->multidimArrayLocate($arrayValue, $text);
        if ($temp[$key]) $arrayResult[$key] = $temp[$key];
      }
      else{
        if ($key == $text) $arrayResult[$key] = $arrayValue;
      }
    }
    return $arrayResult;
  }/*}}}*/

  function getNumberResep($base,$kode_trans)/*{{{*/
  {
        $sql = "SELECT no_resep FROM transaksi WHERE kode_trans=$kode_trans";
        $rs = $base->dbQuery($sql);
        $resep = '';
        if($rs->numRows()>0)
        {
                $resep = $rs->fields['no_resep'];
        }
        return $resep;
  }/*}}}*/

  function sub_print_nota_resep($base) /*{{{*/
    {
        $tpl = $base->_get_tpl("print_nota_resep.html");
        $tpl->defineDynamicBlock('row');
        
        $kode_trans = $this->get_var('kode_trans');
        
        $sql = "SELECT d.pid, a.kode_dr, a.tanggal, a.nama_pasien, a.resep_manual, e.name_real AS nama_dok, 
                       c.nama_brg, b.kode_satuan, b.banyak, b.signa, d.ifirm_id, a.no_resep, d.is_inpatient
                FROM transaksi_daily a
                LEFT JOIN transaksi_daily_d b ON(a.kode_trans=b.kode_trans)
                LEFT JOIN mst_barang c ON (b.kode_brg=c.kode_brg)
                INNER JOIN regpatient d ON (a.noreg=d.regpid) 
                INNER JOIN person e ON(e.pid=a.kode_dr)
                WHERE a.kode_trans=".$kode_trans;
        
        $rs = $base->dbQuery($sql);
        
        $umur = $base->dbGetOne("SELECT AGE(date_birth) FROM person WHERE pid=".$rs->fields['pid']);
        $pos  = strpos($umur,'years');
      $umur = substr_replace($umur,' tahun', $pos);
    
        $tpl->assign(array(
              'TITLE'        => $base->getLang(($rs->fields['is_inpatient']=='t')?'Resep Rawat Inap':'Resep Rawat Jalan'),
              'Nama Pasien'  => $base->getLang('Nama Pasien'),
              'Tanggal'      => $base->getLang('Tanggal'),
              'Dokter'       => $base->getLang('Dokter'),
              'VNAMA_PASIEN' => $rs->fields['nama_pasien'],
              'VNORM'        => $this->get_medical_record_id($rs->fields['pid']),
              'VTGL'         => date('d F Y',strtotime($rs->fields['tanggal'])),
              'VDOKTER'      => $rs->fields['nama_dok'],
              'VUMUR'        => $umur,
              'VPENJAMIN'    => ($rs->fields['ifirm_id']=='')?'UMUM':$base->dbGetOne("SELECT ifirm_name FROM insurance_firm WHERE ifirm_id=".$rs->fields['ifirm_id']),
              'VRACIKAN'     => ($rs->fields['resep_manual']=='')?"":$rs->fields['resep_manual'],
              'VRESEP'       => $rs->fields['no_resep']
        ));
        
        while(!$rs->EOF)
        {
            $tpl->assignDynamic('row',array(
                  'VITEM' => 'R/ '.$rs->fields['nama_brg'].' '.$rs->fields['kode_satuan'].' NO.'.$this->romanNumerals(number_format($rs->fields['banyak'])).' '.$rs->fields['signa'],
            ));
            
            $tpl->parseConcatDynamic('row');
            $rs->movenext();
        }
        $this->tpl = $tpl;
    }/*}}}*/
    
    function sub_print_copy_resep($base) /*{{{*/
    {
        $tpl = $base->_get_tpl("print_copy_resep.html");
        $tpl->defineDynamicBlock('row');
        
        $kode_trans = $this->get_var('kode_trans');
        $apoteker   = $base->dbGetOne("SELECT data FROM configs WHERE confname='apoteker'");
    $sp         = $base->dbGetOne("SELECT data FROM configs WHERE confname='apotek_sp'");
        #$base->db->debug = true;
        $sql = "SELECT d.pid, a.kode_dr, a.tanggal, a.nama_pasien, a.resep_manual, a.no_resep,
                       c.nama_brg, b.kode_satuan, b.banyak, b.signa, sg.sdesc AS signa_tambahan, d.no_reg,
                       d.alamat_bebas,EXTRACT(year from AGE(NOW(), ps.date_birth)) as umur, a.kode_dr
                FROM transaksi_daily a
                LEFT JOIN transaksi_daily_d b ON(a.kode_trans=b.kode_trans)
                LEFT JOIN mst_barang c ON (b.kode_brg=c.kode_brg)
                INNER JOIN regpatient d ON (a.noreg=d.regpid) 
                INNER JOIN person ps ON(ps.pid=d.pid)
                LEFT JOIN signa sg ON(sg.scode=b.signa_tambahan)
                WHERE a.kode_trans=".$kode_trans;
        
        $rs = $base->dbQuery($sql);
        $addrm= ($rs->fields['asal_pasien']=='OTC')? $rs->fields['nama_pasien']: '['.$this->get_medical_record_id($rs->fields['pid']).'] '.$rs->fields['nama_pasien'];
    $asalnya=($rs->fields['asal_pasien']=='OTC')?' [ FARMASI ]':'  ['.$rs->fields['asal_pasien'].']';
        $tpl->Assign(array(
            'TITLE'        => $base->getLang('SALINAN RESEP'),
      'VNORM'        => $this->get_medical_record_id($rs->fields['pid']),
      'VREG'         => $rs->fields['no_reg'],
      'VNAMA_PASIEN' => $rs->fields['nama_pasien'],//$pasien->fields['nama_pasien'],
      'VALAMAT'    => $rs->fields['alamat_bebas'],
      'VTGL'         => date('d F Y',strtotime($rs->fields['tanggal'])),
      'VDOC'         => $this->_get_doctor_name($base, $rs->fields['kode_dr']),
      'VRESEP'     => $rs->fields['no_resep'],//'  ['.$pasien->fields['asal_pasien'].']',
      'VUMUR'      => ($rs->fields['asal_pasien']=='OTC')?'-':$rs->fields['umur'],//$pasien->fields['umur'],
            'VUSER'      => $base->dbGetOne("SELECT data FROM configs WHERE confname='apoteker'"),//$pasien->fields['nama_user'],
      'SP'       => $base->dbGetOne("SELECT data FROM configs WHERE confname='apotek_sp'"),
            'VNOW'         => date('d F Y'),
            'VRACIKAN'     => $rs->fields['resep_manual']
    ));
        
        while(!$rs->EOF)
    {               
      $scode = $base->dbGetOne("SELECT scode FROM signa WHERE sdesc='".$rs->fields['signa']."'");
      $tpl->assignDynamic('row', array(
          'VNAMAPASIEN'  => $rs->fields['nama_pasien'],         
          'VASAL'      => $asal,          
          'VQTY'    => $this->romanNumerals(number_format($rs->fields['banyak'])),
          'VNAMA_OBAT'  => ($rs->fields['kode_trans_d']==$kode_trans_d)?$rs->fields['nama_brg']:$rs->fields['nama_brg'],
          'VDOSIS'  => ($rs->fields['dosis']=='')?"****":$rs->fields['dosis'],
          'VSIGNA'  => ($rs->fields['signa']=='')?"****":$rs->fields['signa'],
          'VSIGNAPLUS' => ($rs->fields['signa_tambahan']=='')?"":$rs->fields['signa_tambahan'],
          'VWARNING'  => ($rs->fields['peringatan']=='')?"****":$rs->fields['peringatan'],          
          'VRESEP'  => $rs->fields['no_resep'],
          'VSATUAN' => $rs->fields['kode_satuan'],
        ));                     
      $tpl->parseConcatDynamic('row');      
      $kode_trans_d = $rs->fields['kode_trans_d'];      
      $rs->moveNext();
    }
        $this->tpl = $tpl;
    }/*}}}*/
    
    function sub_chooseDailyDose_ri($base)
  {
//    if($_SESSION['userdata']->pid=='1')$base->db->debug =true;
  $tpl = $base->_get_tpl('transaksi_farmasi_daily_dose_list_ri.html');
  $tpl->defineDynamicBlock('row');
  //$no_reg = $this->get_var('no_reg');
  
  // $start_date = $this->get_var('start_date',date('d-m-Y'));
  // $end_date = $this->get_var('end_date',date('d-m-Y'));
  $start_date = $this->get_var('start_date');
  $end_date = $this->get_var('end_date');
  $norek = $this->get_var('norek');
  $norek = preg_replace("/\D/","",$this->get_var('norek'));
  $nama_dr = $this->get_var('nama_dokter');
  $nama_pasien = $this->get_var('nama_pasien');
  $no_resep = $this->get_var('no_resep'); 
  $tipe_resep = $this->get_var('tipe_resep');
	$deptnya = $this->get_var('deptnya');
  $gudangnya = $this->get_var('gudangnya');
	$ifirmnya = $this->get_var('ifirmnya');
	$kelas = $this->get_var('kelas');
	$status_resep = $this->get_var('status_resep', 2);

  $jns_resep = $this->get_var('jns_resep');
  $rs_jns_resep = $base->dbQuery("SELECT 'UDD DOKTER' AS judul, -1 AS mjrid
    UNION ALL
    SELECT 'ORDER PERAWAT' AS judul, -2 AS mjrid
    UNION ALL
    SELECT judul, mjrid FROM mst_jenis_resep WHERE is_deleted IS NOT TRUE ORDER BY mjrid");
  $cb_jns_resep = $rs_jns_resep->GetMenu2('jns_resep', $jns_resep, true, false, 0, 'class="textbox" id="jns_resep"');

  $hcid = $this->get_var('hcid');
  $rs_hcid = $base->dbQuery("SELECT class_name, hcid FROM hotel_class hc 
		WHERE (is_temp_closed OR is_delete) IS NOT TRUE AND is_aktif IS TRUE");
  $cb_hcid = $rs_hcid->GetMenu2('hcid', $hcid, true, false, 0, 'class="textbox" id="hcid"');

	$hrid = $this->get_var('hrid');
  $rs_hrid = $base->dbQuery("SELECT room_location, hrid FROM hotel_room hc
    WHERE (is_temporary_closed OR is_del) IS NOT TRUE AND is_aktif IS TRUE");
  $cb_hrid = $rs_hrid->GetMenu2('hrid', $hrid, true, false, 0, 'class="textbox" id="hrid"');

	$room = $this->get_var('room');
  $rs_room = $base->dbQuery("SELECT DISTINCT room_prefix, room_prefix FROM hotel_room hc
    WHERE (is_temporary_closed OR is_del) IS NOT TRUE AND is_aktif IS TRUE ORDER BY room_prefix");
  $cb_room = $rs_room->GetMenu2('room', $room, true, false, 0, 'class="textbox" id="room"');

  if($this->get_var('dolist', 't')=='t')
  {
    $addsql = '';
    if($start_date!='' && $end_date!='')
    {
      $addsql .= " AND DATE(a.tanggal) BETWEEN '$start_date' AND '$end_date'";
    }
    
    if($norek!='')
    {
      $addsql .= " AND c.pid=$norek";
    }
    
    if($nama_dr!='')
    {
      $addsql .= " AND lower(e.name_real) LIKE '%".str_replace("'","''",$nama_dr)."%'";
    }
    
    if($nama_pasien!='')
    {
      $addsql .= " AND lower(a.nama_pasien) ILIKE '%".str_replace("'","''",$nama_pasien)."%'";
    }
    
    if($no_resep!='')
    {
      $addsql .= " AND a.no_resep LIKE '%".str_replace("'","''",$no_resep)."%'";
    }

   // if($tipe_resep == 'udd' || $jns_resep == -1) $addsql .= " AND a.type_data <> '3' AND a.is_nurse IS NOT TRUE";
   // elseif($tipe_resep == 'udd' || $jns_resep == -2) $addsql .= " AND a.type_data <> '3' AND a.is_nurse IS TRUE";
   // elseif($tipe_resep == 'homed') $addsql .= " AND a.type_data = '3' ";

	 	if($jns_resep == -1) {
			$addsql .= " AND a.type_data <> '3' AND a.is_nurse IS NOT TRUE";
		} elseif($jns_resep == -2) {
			$addsql .= " AND a.is_nurse IS TRUE";
		} elseif($tipe_resep == 'udd' || $tipe_resep == 'homed') {
			$addsql .= " AND a.type_data <> '3'";
		}

    if (!empty($jns_resep) && $jns_resep > 0) {
      $addsql .= " AND a.jns_resep = '$jns_resep'";
    }

    if (!empty($hcid)) {
      $addsql .= " AND f.hcid = '$hcid'";
    }

		if(!empty($hrid)){
			$addsql .= " AND f.hrid = '$hrid'";
		}

		if(!empty($room)){
			$addsql .= " AND f.room_prefix = '$room'";
		}

	  if($gudangnya!='')
    {
      $addsql .= " AND a.kode_gk = ".$gudangnya;
    }

    if($deptnya!='')
    {
      $addsql .= " AND c.current_dept_nr = ".$deptnya;
    }

		if($ifirmnya!='')
    {
      if($ifirmnya == -1){
        $addsql .= " AND c.ifirm_id IS NULL";
      }else{
        $addsql .= " AND c.ifirm_id = ".$ifirmnya;
      }
    }

		if($kelas!=''){
			$addsql .= " AND f.hcid = ".$kelas;
		}

		if($status_resep != ''){
			if($status_resep == 1){
				$addsql .= " AND d.kode_trans_daily NOTNULL";
			}else{
				$addsql .= " AND d.kode_trans_daily IS NULL";
			}
		}

  }

  $sql = "SELECT a.kode_trans,a.nama_pasien,a.tanggal, a.create_time,a.no_resep,c.regpid as noreg,f.class_name,f.room_location,
        c.ifirm_id,e.name_real as dokter,c.no_reg,f.hcid,c.doctor_id as dr_id,c.current_bed_nr as hbid, c.pid,
                g.name_short,c.is_inpatient,a.kode_gk, a.resep_manual, a.type_data, d.kode_trans_daily AS resep_hari_ini,
        (CASE WHEN e.pid=0 THEN c.sex_bebas ELSE p.sex END) as jk,
                (CASE WHEN e.pid=0 THEN c.lahir_bebas ELSE p.date_birth END) as datebirth,
                (CASE WHEN e.pid=0 THEN AGE(DATE(c.reg_date), c.lahir_bebas) ELSE AGE(DATE(c.reg_date), p.date_birth) END) as usia,
                (CASE WHEN e.pid=0 THEN c.ph_nr_bebas ELSE p.ph_nr END) as ph_nr, a.is_cito
                /*, COALESCE(
                  (SELECT TRUE FROM mst_barang aa, transaksi_daily_d ab 
                    WHERE aa.kode_brg=ab.kode_brg AND ab.kode_trans=a.kode_trans AND aa.is_high_alert IS TRUE LIMIT 1), 
                  FALSE
                ) AS is_high_alert*/
								, (CASE WHEN COALESCE(bb.is_high_alert,0) > 0 THEN TRUE ELSE FALSE END) as is_high_alert
                , a.jns_resep,a.is_nurse
					, (SELECT array_to_string(array_agg(y.ifirm_name), '<br>')
						FROM regpatient_insurance x, insurance_firm y
						WHERE x.ifirm_id = y.ifirm_id AND x.regpid = c.regpid) AS penjamin_cob -- TID 130555 penjamin_cob
						,p.vip_position,c.no_sep
						,tgk.kode_trans_farmasi
        FROM transaksi_daily a
        JOIN regpatient c ON (a.noreg_new=c.no_reg)
        JOIN person e ON (a.kode_dr=e.pid AND is_doctor='t')
        LEFT JOIN vhotel_allbed f ON (c.current_bed_nr = f.hbid)
        LEFT JOIN department g ON (g.did=c.current_bed_nr)
	 LEFT JOIN transaksi_tanggapan_kuisioner tgk ON tgk.kode_trans_farmasi = a.kode_trans
                LEFT JOIN (SELECT kode_trans_daily FROM transaksi 
                  WHERE kode_trans_daily>0 AND date(tanggal)=date(NOW()) GROUP BY kode_trans_daily) d ON(a.kode_trans=d.kode_trans_daily)
				LEFT JOIN(
					SELECT COUNT(yy.kode_brg) as is_high_alert,xx.kode_trans
			    FROM transaksi_daily xx
			    JOIN transaksi_daily_d yy ON (xx.kode_trans = yy.kode_trans)
			    JOIN mst_barang zz ON (yy.kode_brg = zz.kode_brg)
			    JOIN regpatient aa ON (xx.noreg=aa.regpid)
			    WHERE aa.is_discharged IS NOT TRUE AND zz.is_logistik IS NOT TRUE
			    AND zz.is_high_alert IS TRUE
			    GROUP BY xx.kode_trans
				) bb ON (a.kode_trans = bb.kode_trans)
        LEFT JOIN person p ON p.pid = c.pid
        -- LEFT JOIN note_patient n ON (a.kode_trans=n.kode_trans)
        WHERE a.is_done='f'
          -- AND n.is_closed='f'
          AND a.is_acknowledge='f'
          AND c.is_discharged='f' AND a.is_draft='f' AND a.type_data IN ('1','3') $addsql
        ORDER BY a.is_cito DESC, resep_hari_ini DESC,a.create_time DESC";

      if(!empty($this->P))  
                $arr=$this->P;
            else if(!empty($this->Q)) 
                $arr=$this->Q;
                
            // add---------------
            $p = new TeraNavbar($base,'row');
            $p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...
            if ($this->get_var('xls') == 'yes')
            {
              $rs = $base->dbquery($sql); //ngga ada paging
            }
            else
            {
              $rs = $p->Execute($sql,($base->kcfg['maxnum']),($base->kcfg['maxnum']));
            }
        
            $l= "";
            $links = $p->getlinks("all","on");
            if(count($links) > 0)
            {
              for ($y = 0; $y < count($links); $y++)
              {
                $l .= $links[$y] ."&nbsp;&nbsp;"; 
              }
              $tpl->assign('PREVNEXT',$l);
            }
            else
            {
              $tpl->assign('PREVNEXT','');
            }
      
      $row = $this->get_var('row',0);
      $no = ($row*$base->kcfg['maxnum']) + 1;
      if(!$rs->EOF) while(!$rs->EOF) {
        $ada = 'iya';
        if($rs->fields['is_inpatient']=='t') {
          $sqd = "SELECT class_name || ' ' || bed_prefix FROM vhotel_bed WHERE hbid=".$rs->fields['hbid'];
          $vdept = $base->dbGetOne($sqd);
          $asal = $base->getLang('Rawat Inap');
          $gudang = $base->dbGetOne("SELECT setup_value FROM global_setup WHERE setup_name='gudang_ip'");
        } else {
          $vdept = $rs->fields['name_short'];
          $asal = $base->getLang('Rawat Jalan');
          $gudang = $base->dbGetOne("SELECT setup_value FROM global_setup WHERE setup_name='gudang_op'");
        }

        //gudang jadi per penjamin::OMNI roh
                          if($rs->fields['ifirm_id']){
                                  $gudang = $base->dbGetOne("SELECT kode_gk FROM insurance_firm WHERE ifirm_id = ".$rs->fields['ifirm_id']);
                                  if(!$gudang) $gudang = 0;
                          }else{
                                  $gudang = 225; //hardcode ke farmasi sentral reguler
                          }
        
        if($rs->fields['ifirm_id']==0 || $rs->fields['ifirm_id']=='')
        { 
          $tipe = 'PASIEN UMUM';
          $ifirm_name = 'UMUM';
        }
        else 
        {
          $tipe = 'PASIEN PERUSAHAAN';
          $ifirm_name = $this->get_firm_name($base,$rs->fields['ifirm_id']);
        }
        $dr_luar = $this->_get_doctor_name($base, $rs->fields['dr_id']);

        if($rs->fields['jk']=='m') $jk = $base->getLang('Laki-laki');
        else $jk = $base->getLang('Perempuan');

       /* $db_kuisioner = "SELECT b.kode_trans_farmasi, d.did, c.regpid
                            FROM transaksi_daily a
                            LEFT JOIN transaksi_tanggapan_kuisioner b ON b.kode_trans_farmasi = a.kode_trans
                            LEFT JOIN regpatient c ON c.regpid = a.noreg
                            LEFT JOIN department d ON d.did = c.current_dept_nr
                            WHERE a.kode_trans=".$rs->fields['kode_trans'];
	$rs_kuisioner = $base->dbquery($db_kuisioner);*/

        $kuisioner_color = "";
        $kuisioner_hidden = "";

        if($rs->fields['kode_trans'] != $rs->fields['kode_trans_farmasi']){
          $kuisioner_color .= "color:red;";
          if($rs->fields['pid'] == 0){
            $kuisioner_hidden .= "display:none;";
          }
        } else {
          $kuisioner_color .= "color:green;";
        }

        $fungsi  ='<img src="images/acknowledge.png" title="Acknowledge Recipe" onclick="acknowledge('.$rs->fields['kode_trans'].',\''.$rs->fields['no_resep'].'\',\''.$rs->fields['type_data'].'\');" style="cursor:pointer;" />';

        $fungsi .= "<a href=\"javascript:void(0);\" onclick=\"NewWindow('cetak.php?mod=resep_pasien_noheader&cmd=print_copy_resep_baru&from=copy&&kode_trans=".$rs->fields['kode_trans']."&".MYSID."', 'copy_resep', 600, 600, 'yes');\"><img src=\"images/icon/print[1].gif\" style=\"float:none\" border=\"0\" title=\"Print Copy Resep\" alt=\"Print Copy Resep\"></a>";

				if($rs->fields['vip_position']){
          $style = "filter:saturate(20);";
        }else{
          $style = "filter: brightness(1.50);";
        }


        $fungsi .= "<a href=\"javascript:void(0);\" onclick=\"NewWindow('index.php?mod=patient_noheader&cmd=catatan_penting&regpid=".$rs->fields['noreg']."&pid=".$rs->fields['pid']."&".MYSID."', 'copy_resep', 600, 600, 'yes');\"><img src=\"images/icon/data_medis.gif\" style=\"float:none;".$style."\" border=\"0\" title=\"Catatan Penting\" alt=\"Print Copy Resep\"></a>";

        $fungsi .= "<a href=\"javascript:void(0);\" onclick=\"popFullScreen('index5.php?mod=v5_only#m/patient/patient_medication/medication_chart/?pid=".$rs->fields['pid']."&regpid=".$rs->fields['noreg']."');\"><img src=\"images/charmap.gif\" style=\"float:none;\" border=\"0\" title=\"Medication Chart\" alt=\"Medication Chart\"></a>";

        $fungsi .= "<a href=\"javascript:void(0);\" onclick=\"NewWindow('?mod=resep_pasien_noheader&cmd=tanggapan_kuisioner&pid=".$rs->fields['pid']."&regpid=".$rs->fields['noreg']."&kode_trans=".$rs->fields['kode_trans']."&".MYSID."', 'tanggapan_kuisioner', 'fullscreen=yes');\"><i title=\"Tanggapan Kuisioner\" class=\"fas fa-folder-open\" style=\"font-size: 1.5em; float:left; ".$kuisioner_color." ".$kuisioner_hidden."\"></i></a>";

        if($rs->fields['resep_hari_ini']=='') { 
          if($rs->fields['is_cito'] == 't') {
           //$vstatus = 'style="background:rgb(250, 161, 161) none repeat scroll 0% 0%;"' ;
           $vstatus = 'style="color:red"' ;
          } else  {
            $vstatus = '';
          } 
        }else {
          $vstatus = 'style="color: green;"';
        }

        $vjns_resep = '';
        if (!empty($rs->fields['jns_resep']) && $rs->fields['jns_resep'] != '2') {
          $mjrid = $base->dbGetOne("SELECT judul FROM mst_jenis_resep WHERE mjrid = '{$rs->fields['jns_resep']}'");
          $vjns_resep = '<font color="red">['.$mjrid.']</font>';
        }

        //echo $rs->fields['type_data'] ." | ".$rs->fields['is_nurse']; 
        if($rs->fields['type_data'] != '3' AND $rs->fields['is_nurse'] != 't'){
          $vjns_resep = '<font color="red">[UDD DOKTER]</font>';
        }else if($rs->fields['is_nurse'] == 't'){
          $vjns_resep = '<font color="red">[ORDER PERAWAT]</font>';
        }

        $tpl->assignDynamic('row', array(
          'selected'     => $no==1?' selected="1"' : '',
          'vno'      => $no++,
          'vtgl'         => date("Y-m-d H:i:s",strtotime($rs->fields['tanggal'])),
          'vnoresep'     => $rs->fields['no_resep'],
          'vnorm'      => $this->get_medical_record_id($rs->fields['pid']),
          'vno_reg'    => $rs->fields['no_reg'],
          'vnamapasien'  => $rs->fields['nama_pasien'],
          'udd_non_udd'  => $rs->fields['type_data'] == '3' ? '[HOME MED]' : '[UDD]',
          'vcito' => $rs->fields['is_cito'] == 't' ? '<font color="red">[CITO]</font>' : '',
          'vis_high_alert' => $rs->fields['is_high_alert'] == 't' ? '<font color="red">[HIGH ALERT]</font>' : '',
          'vjns_resep'   => $vjns_resep,
          'vdokter'      => $rs->fields['dokter'],
          'vkelas'       => $rs->fields['class_name'],
          'vkamar'       => $rs->fields['room_location'],
          'vstatus'      => $rs->fields['status'],
          'vno_telp'       => $rs->fields['ph_nr'],
          'vasal'        => $asal,
          'vtipe'        => $tipe,
          'vdept'        => $vdept,
          'vpenjamin'      => $ifirm_name,
					'vno_sep'			=> $rs->fields['no_sep'],
          'vpenjamin_cob'=> $rs->fields['penjamin_cob'], // TID 130555 penjamin_cob
          'vdr_id'       => $rs->fields['dr_id'],
          'vdr_luar'       => $dr_luar,
          'vregpid'      => $rs->fields['noreg'],
          'vfirmid'      => $rs->fields['ifirm_id'],
          'vhcid'          => $rs->fields['hcid'],
          'vkode_trans'    => $rs->fields['kode_trans'],
          //'vstatus' => $rs->fields['status'],
          'vsigna'       => $rs->fields['signa'],
          'vdosis'       => $rs->fields['dosis'],
          'vgudang'      => $gudang,

          'vjk'         => $jk,
          'vdatebirth'  => $rs->fields['datebirth'],
          'vusia'         => $rs->fields['usia'],

          'vkode_gk'       => $rs->fields['kode_gk'],
          'vresep_hari_ini'=> ($rs->fields['resep_hari_ini']=='')?'BELUM DIBERIKAN':'SUDAH DIBERIKAN',
          // 'status'         => ($rs->fields['resep_hari_ini']=='')?'':'style="color: green;"',
          'status'         => $vstatus,
          'VFUNGSI'      => $fungsi,
          'VRESEP_ELEKRONIK' => htmlentities($rs->fields['resep_manual']),
        ));
        
        $tpl->parseConcatDynamic('row');
        $rs->moveNext();
      } else 
        $tpl->assign(array(
          'row' =>  '<tr><td colspan="9">'.$base->getLang('Tidak ada data').'</td></tr>',
          'PREVNEXT'  =>  '',
      ));   
  
  //$r = explode('-',$rid);
  //$new_rid = "$r[0]-$r[1]"; 
  //$rid = $new_rid.'-'.($r[2]+1);  

		$list_gudang = $base->dbGetOne("SELECT setup_value FROM global_setup WHERE setup_name='gudang_ip'");
    $list_gudang = str_replace(';',',',$list_gudang);
    $sql = "SELECT otoritas_d,kode_otoritas_d FROM mst_otoritas_d WHERE 1=1 AND kode_otoritas_d IN($list_gudang)  ORDER BY kode_otoritas_d, is_apotek DESC";
    $rs = $base->dbquery($sql);

    $sqld = "SELECT name_formal,did FROM department WHERE is_dept_list IN ('2','3') OR DID = 5 ORDER BY name_formal ASC";
    $rsd = $base->dbquery($sqld);	
   
		$sql_penjamin = "SELECT 'UMUM' as ifirm_name, -1 as ifirm_id UNION ALL SELECT ifirm_name, ifirm_id FROM insurance_firm ORDER BY ifirm_id ";
    $rs_penjamin = $base->dbQuery($sql_penjamin);

		$sql_kelas = "SELECT class_name,hcid FROM hotel_class ORDER BY class_name";
		$rs_kelas = $base->dbQuery($sql_kelas);

		$sql_stat = "SELECT 'SUDAH DIBERIKAN' as ifirm_name, 1 as ifirm_id UNION ALL SELECT 'BELUM DIBERIKAN' as ifirm_name, 2 as ifirm_id ";
		$rs_stat = $base->dbQuery($sql_stat);
 
    $tpl->assign(array(
			'CBGUDANG' => $rs->getMenu2('gudangnya',$gudangnya,true,false,0,"class='textbox' id='gudangnya'"),
      'CBDEPT' => $rsd->getMenu2('deptnya',$deptnya,true,false,0,"class='textbox' id='deptnya'"),
			'CBPENJAMIN' => $rs_penjamin->getMenu2('ifirmnya',$ifirmnya,true,false,0,"class='textbox' id='ifirmnya'"),
			'CBKELAS' => $rs_kelas->getMenu2('kelas',$kelas,true,false,0,"class='textbox' id='kelas'"),
			// 'CBSTAT' => $rs_stat->getMenu2('status_resep',$status_resep,true,false,0,"class='textbox' id='status_resep'"),
			'CBSTAT' => $rs_stat->getMenu2('status_resep',$status_resep,false,false,0,"class='textbox' id='status_resep'"),
      'title'   =>  $base->getLang('Rawat Inap'),
      'PERIODE' => $base->getLang('<u>P</u>eriode Tanggal'),
      'NOREK' => $base->getLang('No. <u>R</u>ekam'),
      'NMDOKTER'  => $base->getLang('Na<u>m</u>a Dokter'),
      'NMPASIEN'  => $base->getLang('Nama Pa<u>s</u>ien'),
      'NORES' => $base->getLang('<u>N</u>o. Resep'),
      'Cari Item'   =>  $base->getLang('Cari Item'),
      'RACIKAN'   =>  $base->getLang('RACIKAN'),
      'CARI'      =>  $base->getLang('CARI'),     
      'Nama Item'     =>  $base->getLang('Nama Item'),
      'Stok Available'  =>  $base->getLang('Stok Available'),
      'Jumlah'    =>  $base->getLang('Jumlah'),
      'Satuan'    =>  $base->getLang('Satuan'),
      'Harga'     =>  $base->getLang('Harga'),
      'Disc'      =>  $base->getLang('Disc'),
      'Tuslah/Embalase' =>  $base->getLang('Tuslah/Embalase'),
      'Signa'     =>  $base->getLang('Signa'),
      'Signa Tambahan'  =>  $base->getLang('Signa Tambahan'),
      'Dosis'     =>  $base->getLang('Dosis'),
      'Peringatan'  =>  $base->getLang('Peringatan'),
      'Jaminan'   =>  $base->getLang('Jaminan'),
      'Karakter minimal 3 huruf'  =>  $base->getLang('Karakter minimal 3 huruf'),   
      'mod'     =>  $this->get_var('mod'),
      'cmd'     =>  $this->get_var('cmd'),
      'vnama_item'  =>  $nama_item,
      'vnama_racikan' =>  $nama_racikan,
      'ada'     =>  $ada,
      'rid'     =>  $rid,
      'asal'      =>  $asal,
      'jamin'     =>  $jamin,   
      'racik'     =>  $racik,
      'parentid'  => $parentId,
      'sid'     =>  MYSID,
      'SID'     =>  MYSID,
      'tuslah' => $tuslah,
      'dept' => $dept,
      'Departemen' => $base->getLang('Departemen'),
      'mode' => $this->get_var('mode'),
      'STOP' => $base->getLang('Stop'),
      'TODAY' => $base->getLang('Sudah Untuk Hari Ini'),
      'FINISH' => $base->getLang('Selesai'),
      'Ke Daftar Pasien' => $base->getLang('Ke Daftar Pasien'),
      'Ke Daftar Obat' => $base->getLang('Ke Daftar Obat'),
      'vstart_date' => $start_date,
      'vend_date' => $end_date,
      'vnorek' => $norek,
      'vnama_dokter' => $nama_dr,
      'vnama_pasien' => $nama_pasien,
      'vno_resep' => $no_resep,
      'chktipe_'.$tipe_resep => 'selected',
      'VCB_JNS_RESEP' => $cb_jns_resep,
      'VCB_HCID' => $cb_hcid,
			'VCB_HRID' => $cb_hrid,
			'VCB_ROOM' => $cb_room,
    ));
  
    $this->tpl = $tpl;
  }  
  
  function sub_detailDose_ri($base)/*{{{*/
  {
  $no_resep = $this->get_var('no_resep');
  $firm_id = $this->get_var('firm_id');
  $hcid = $this->get_var('hcid');

  if($no_resep!="")
  {
    $sql = "SELECT a.kode_trans,a.no_resep,a.asal_pasien,a.norm,b.kode_brg,b.banyak,
               b.jumlah,b.kode_satuan,b.signa,b.kode_trans_d,b.nama_barang,b.duration,
               b.status
               ,b.kode_satuan, b.satuan_dosis, a.type_data, b.is_tipe_udd,a.resep_manual
          FROM transaksi_daily a
          LEFT JOIN transaksi_daily_d b ON (a.kode_trans=b.kode_trans)
          WHERE a.no_resep = '$no_resep'
          ORDER BY b.kode_brg";
    #echo $sql;
    $rs = $base->dbquery($sql);
    $row = $this->get_var('row',0);


    $resep_racikan = 0;
    while(!$rs->EOF)
    {
      if($rs->fields['kode_brg']=='OBT00000') $resep_racikan++;
      $rs->Movenext();
    }
    $rs->MoveFirst();

    $resep_manual = ($rs->fields['resep_manual']=='')?'Tidak ada resep racikan ':$rs->fields['resep_manual'];
    $resep_racikan_elek = ($resep_racikan==0)?'Tidak ada resep racikan ': "Ada $resep_racikan resep racikan";
    $result = '<rows>';
    $result .='<row id="1"><cell></cell><cell></cell><cell colspan="5">Resep / Racikan Manual:</cell></row>';
    $result .='<row id="2"><cell></cell><cell></cell><cell colspan="5">&lt;pre&gt;'.$resep_manual.'&lt;pre/&gt;</cell></row>';
    $result .='<row id="3"><cell></cell><cell></cell><cell colspan="5">Racikan Elektronik:</cell></row>';
    $result .='<row id="4"><cell></cell><cell></cell><cell colspan="5">&lt;pre&gt;'.$resep_racikan_elek.'&lt;pre/&gt;</cell></row>';
    $result .='<row id="5"><cell></cell><cell></cell><cell colspan="5">Resep Biasa :</cell></row>';

    $no =1;
    $id = 6;
    //$result = '<rows>';
    $input = '';
    $today = date('Y-m-d');
    while(!$rs->EOF)
    {
      $selected = $id==5?' selected="5"' : '';
      $kode_brg = $rs->fields['kode_brg'];
      $vitem = $rs->fields['kode_brg'].'-'.$rs->fields['nama_barang'];
      $qty = @floatval($rs->fields['banyak']);
      $sat = $rs->fields['kode_satuan'];
      $freq = @floatval($rs->fields['jumlah']);
      $jmlhari = $rs->fields['duration'];
      $jdtotal = @intval($base->dbGetOne("select COALESCE(sum(b.banyak),0)
              from transaksi a, transaksi_d b
              where a.kode_trans = b.kode_trans
              and a.kode_trans_daily = ".$rs->fields['kode_trans']."
              and b.kode_brg = '".$kode_brg."'"));

      $jmltoday = @intval($base->dbGetOne("select COALESCE(sum(b.banyak),0)
              from transaksi a, transaksi_d b
              where a.kode_trans = b.kode_trans
              and a.kode_trans_daily = ".$rs->fields['kode_trans']."
              and b.kode_brg = '".$kode_brg."'
              and DATE(a.tanggal) = '$today'"));

      $status = ($rs->fields['status']=='2'?'STOP':'');
      #$total = round($qty*$jmlhari,0);
      $total = strtolower($rs->fields['kode_satuan']) == strtolower($rs->fields['satuan_dosis']) ? round($qty*$jmlhari,0) : round($qty,0);
      if ( ($rs->fields['is_tipe_udd'] != 't' && $rs->fields['type_data'] == '1') || $rs->fields['type_data'] == '3' ) {
        $total = round($qty,0);
        #$status = $jdtotal == $total ? 'SELESAI' : '';
      }

      $result .= '<row id="'.$id.'" '.$selected.'>
                    <cell>'.$no.'</cell>
                    <cell></cell>
                    <cell>'.htmlentities($vitem).'</cell>
                    <cell>'.$freq.'</cell>
                    <cell>'.$qty.'</cell>
                    <cell>'.trim($sat).'</cell>
                    <cell>'.$jmlhari.'</cell>
                    <cell>'.$total.'</cell>
                    <cell>'.$jdtotal.'</cell>
                    <cell>'.$status.'</cell>
                    <cell>'.$jmltoday.'</cell>
                  </row>';

      //B: detail resep racikan
      if($kode_brg=='OBT00000') {
        $sql_puyer = "SELECT a.* FROM transaksi_daily_puyer_d a
                          JOIN transaksi_daily_d b ON (b.kode_trans_d=a.kode_trans_d)
                      WHERE b.kode_trans_d=".$rs->fields['kode_trans_d']."
                      ORDER BY a.kode_trans_d_pd
                    ";
        $rs_puyer = $base->dbQuery($sql_puyer);

        $no2 = 1;
        while(!$rs_puyer->EOF)
        {
          $kode_brg = $rs_puyer->fields['kode_brg'];
          $vitem = $rs_puyer->fields['nama_barang'];
          $qty = @floatval($rs_puyer->fields['banyak']);
          $sat = $rs_puyer->fields['kode_satuan'];
          $signa = $rs_puyer->fields['signa'];

          $id++;
          $result .= '<row id="'.$id.'" '.$selected.'>
                        <cell type="img">images/tree1.gif</cell>
                        <cell>'.$no.'.'.$no2++.'</cell>
                        <cell>'.htmlentities($vitem).'</cell>
                        <cell></cell>
                        <cell>'.$qty.'</cell>
                        <cell>'.trim($sat).'</cell>
                        <cell></cell>
                        <cell></cell>
                        <cell></cell>
                        <cell></cell>
                        <cell></cell>
                      </row>';

          $rs_puyer->Movenext();
        }
      }
      //E: detail resep racikan

      $rs->Movenext();
      $no++; $id++;
    }
    $result .= '</rows>';
  }
  header("Content-Type: text/xml");
  die($result);
  }/*}}}*/
  
  function sub_detailDose_ri_OLD1ags2022($base)/*{{{*/
  {
  $no_resep = $this->get_var('no_resep');
  $firm_id = $this->get_var('firm_id');
  $hcid = $this->get_var('hcid');
  
  if($no_resep!="")
  {
    $sql = "SELECT a.kode_trans,a.no_resep,a.asal_pasien,a.norm,b.kode_brg,b.banyak,
               b.jumlah,b.kode_satuan,b.signa,b.kode_trans_d,b.nama_barang,b.duration,
               b.status
               ,b.kode_satuan, b.satuan_dosis, a.type_data, b.is_tipe_udd
        FROM transaksi_daily a
          JOIN transaksi_daily_d b ON (a.kode_trans=b.kode_trans)
          WHERE a.no_resep = '$no_resep'
          ORDER BY b.kode_brg";
    #echo $sql;
    $rs = $base->dbquery($sql);
    $row = $this->get_var('row',0);
    $no =1;
    $id = 1;
    $result = '<rows>';
    $input = '';
    $today = date('Y-m-d');
    while(!$rs->EOF) 
    {
      $selected = $no==1?' selected="1"' : '';
      $kode_brg = $rs->fields['kode_brg'];
      $vitem = $rs->fields['kode_brg'].'-'.$rs->fields['nama_barang'];
      $qty = @floatval($rs->fields['banyak']);
      $sat = $rs->fields['kode_satuan'];
      $freq = @floatval($rs->fields['jumlah']);
      $jmlhari = $rs->fields['duration'];
      $jdtotal = @intval($base->dbGetOne("select COALESCE(sum(b.banyak),0)
              from transaksi a, transaksi_d b
              where a.kode_trans = b.kode_trans
              and a.kode_trans_daily = ".$rs->fields['kode_trans']."
              and b.kode_brg = '".$kode_brg."'"));

      $jmltoday = @intval($base->dbGetOne("select COALESCE(sum(b.banyak),0)
              from transaksi a, transaksi_d b
              where a.kode_trans = b.kode_trans
              and a.kode_trans_daily = ".$rs->fields['kode_trans']."
              and b.kode_brg = '".$kode_brg."'
              and DATE(a.tanggal) = '$today'"));
  
      $status = ($rs->fields['status']=='2'?'STOP':'');     
      #$total = round($qty*$jmlhari,0);
      $total = strtolower($rs->fields['kode_satuan']) == strtolower($rs->fields['satuan_dosis']) ? round($qty*$jmlhari,0) : round($qty,0);
      if ( ($rs->fields['is_tipe_udd'] != 't' && $rs->fields['type_data'] == '1') || $rs->fields['type_data'] == '3' ) {
        $total = round($qty,0);
        #$status = $jdtotal == $total ? 'SELESAI' : '';
      }
      
      $result .= '<row id="'.$id.'" '.$selected.'>
                    <cell>'.$no.'</cell>
                    <cell></cell>
                    <cell>'.htmlentities($vitem).'</cell>
                    <cell>'.$freq.'</cell>
                    <cell>'.$qty.'</cell>
                    <cell>'.trim($sat).'</cell>
                    <cell>'.$jmlhari.'</cell>
                    <cell>'.$total.'</cell>
                    <cell>'.$jdtotal.'</cell>
                    <cell>'.$status.'</cell>
                    <cell>'.$jmltoday.'</cell>
                  </row>';

      //B: detail resep racikan
      if($kode_brg=='OBT00000') {
        $sql_puyer = "SELECT a.* FROM transaksi_daily_puyer_d a
                          JOIN transaksi_daily_d b ON (b.kode_trans_d=a.kode_trans_d)
                      WHERE b.kode_trans_d=".$rs->fields['kode_trans_d']."
                      ORDER BY a.kode_trans_d_pd
                    ";
        $rs_puyer = $base->dbQuery($sql_puyer);
        
        $no2 = 1;
        while(!$rs_puyer->EOF) 
        {
          $kode_brg = $rs_puyer->fields['kode_brg'];
          $vitem = $rs_puyer->fields['nama_barang'];
          $qty = @floatval($rs_puyer->fields['banyak']);
          $sat = $rs_puyer->fields['kode_satuan'];
          $signa = $rs_puyer->fields['signa'];
      
          $id++;
          $result .= '<row id="'.$id.'" '.$selected.'>
                        <cell type="img">images/tree1.gif</cell>
                        <cell>'.$no.'.'.$no2++.'</cell>
                        <cell>'.htmlentities($vitem).'</cell>
                        <cell></cell>
                        <cell>'.$qty.'</cell>
                        <cell>'.trim($sat).'</cell>
                        <cell></cell>
                        <cell></cell>
                        <cell></cell>
                        <cell></cell>
                        <cell></cell>
                      </row>';
                  
          $rs_puyer->Movenext();
        }
      } 
      //E: detail resep racikan

      $rs->Movenext();
      $no++; $id++;
    }
    $result .= '</rows>';
  }
  header("Content-Type: text/xml");
  die($result); 
  }/*}}}*/

  function sub_print_penjualan_resep ($base) /*{{{*/
  {
   if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

    $from = $this->get_var('from');
    if ($from == 'telaah'){
      $tpl = $base->_get_tpl('print_telaah_resep.html');
    }
    else{
      // $tpl = $base->_get_tpl('print_penjualan_resep.html');
      $tpl = $base->_get_tpl('print_penjualan_resep_new.html');
    }

		$dynamic_block = ($from == 'copy') ? 'row2' : 'row';

    $tpl->defineDynamicBlock($dynamic_block);
    $kode_trans = $this->get_var('kode_trans');

    #Ridwan - Optimalisasi 25 Agustus 2026
    $sql_header_resep = "SELECT * FROM transaksi WHERE kode_trans = $kode_trans";
    $rs_header_resep = $base->dbQuery($sql_header_resep);

    #Ridwan - Optimalisasi 25 Agustus 2026
    #$cek_otc = $base->dbgetone("SELECT asal_pasien FROM transaksi WHERE kode_trans = $kode_trans");
    $cek_otc   = $rs_header_resep->fields['asal_pasien'];
    $regpidnya = $rs_header_resep->fields['noreg']; 	

    //echo $cek_otc;
    $tpl->assign(array(
      'TITLE'         => $from == 'copy' ? $base->getLang('Copy Resep'): $base->getLang('Penjualan Resep'),
      'Nama Pasien'   => $base->getLang('Nama Pasien'),
      'Alamat'        => $base->getLang('Alamat'),
      'Tanggal'       => $base->getLang('Tanggal Resep'),
      'Dokter'        => $base->getLang('Dokter'),
      'Nomor Resep'   => $base->getLang('Nomor Resep'),
      'Items'         => $base->getLang('Nama Obat'),
      'Penjamin'      => $base->getLang('Penjamin'),
      'ONLYCOPY'    => $from == 'copy' ? 'none' : '',
      'USER_FARMASI'  => $from == 'copy' ? '' : '('.$base->dbGetOne("SELECT name_real FROM person WHERE pid = ".$this->S['userdata']->pid).')',
      // 'vraknone'    => $from == 'copy' ? 'none' : '',
      'vraknone'    => 'none',
      'Cara'        => $from == 'copy' ? 'Aturan Pakai' : 'Cara Pakai',
      'VTTD'      => $from == 'copy' ? 'PCC' : '&nbsp;',
      'VDISP_COPY'    => $from == 'copy' ? '' : 'none',
      'VDISP_SA' => $cek_otc == 'OTC' ? '' : 'none',
    ));

    $this->info_rs($base, $tpl);

    // OLD comment By cx 24jan2011
    /*
    $sql = "SELECT a.nama_pasien, c.contact_addr AS alamat, a.tanggal, a.dr_luar, a.no_resep, a.norm, d.no_reg,
                   b.nama_barang, b.kode_satuan, b.banyak AS qty, jumlah  AS subtotal, 
       (CASE WHEN d.pid=0 THEN a.notlp ELSE c.office_ph_code || '-' || c.office_ph_nr END) AS notelp
            FROM transaksi a
            INNER JOIN transaksi_d b ON(a.kode_trans=b.kode_trans)
            INNER JOIN regpatient d ON(a.noreg=d.regpid)
            INNER JOIN person c ON(c.pid=d.pid)
            WHERE a.kode_trans={$kode_trans}";
    */

    #Ridwan - Optimalisasi 25 Agustus 2026	
    #$cek_kode_trans_daily = $base->dbGetOne("SELECT COALESCE(kode_trans_daily, 0) FROM transaksi WHERE kode_trans = $kode_trans");
    $cek_kode_trans_daily  = intval($rs_header_resep->fields['kode_trans_daily']);	

    if ( $cek_kode_trans_daily > 0 && $from == 'copy' )
    {
      $sql = "SELECT
    CASE
        WHEN d.current_dept_nr = 57 THEN 'INSTALASI FARMASI'
        ELSE get_department_name(d.current_dept_nr)
    END AS current_dept_nr,

    COALESCE(bed.room_location, '-') AS lokasi,

    d.regpid,
    d.current_bed_nr,
    b.signa,
    a.nama_pasien,
    c.title,
    c.addr_str1 AS alamat,
    get_doctor_name(a.kode_dr) AS dr_luar,
    a.no_resep,
    a.norm,
    d.no_reg,
    c.pid,

    MAX(b.kode_satuan) AS kode_satuan,
    b.jumlah AS subtotal,
    br.nama_brg,
    b.kode_trans_d,
    '' AS subid,
    b.nama_barang,
    b.banyak,
    ifirm.ifirm_name,
    c.mobile_nr1 AS notlp,
    a.tanggal,
    a.create_time,
    b.kode_trans_d,

    AGE(
        CASE
            WHEN d.pid = 0 THEN d.lahir_bebas
            ELSE c.date_birth
        END
    ) AS usia,

    b.is_dijamin,

    CASE
        WHEN d.pid = 0 THEN d.lahir_bebas
        ELSE c.date_birth
    END AS tgl_lahir,

    a.kode_gk,
    0 AS gltid,
    d.is_inpatient,
    a.kode_trans_daily,
    b.kode_brg,

    x.sip,
    x.npwp,
    z.status_obat,
    d.doctor_id,
    b.satuan_dosis,
    b.banyak AS qty,

    bed.class_name || ' / ' || bed.room_prefix || ' / ' || bed.bed_nr AS kelas,

    b.waktu_minum,
    b.waktu_minum_tambahan,
    b.peringatan,

    det.det,

    z.banyak AS qty_jual,

    CASE
        WHEN z.kode_brg = b.kode_brg THEN NULL
        ELSE z.kode_brg
    END AS kode_brg_ganti,

    d.single_antrian

FROM transaksi_daily a

INNER JOIN transaksi_daily_d b
    ON b.kode_trans = a.kode_trans

INNER JOIN regpatient d
    ON d.regpid = a.noreg

INNER JOIN person c
    ON c.pid = d.pid

INNER JOIN mst_barang br
    ON br.kode_brg = b.kode_brg

LEFT JOIN insurance_firm ifirm
    ON ifirm.ifirm_id = d.ifirm_id

LEFT JOIN emp x
    ON x.pid = d.doctor_id

LEFT JOIN transaksi y
    ON y.kode_trans = $kode_trans

LEFT JOIN transaksi_d z
    ON z.kode_brg IN (b.kode_brg_ganti, b.kode_brg)
    AND y.kode_trans = z.kode_trans
LEFT JOIN vhotel_allbed bed
    ON bed.hbid = d.current_bed_nr
LEFT JOIN (
    SELECT
        cc.kode_trans_daily,
        aa.kode_gk,
        aa.kode_brg,
        SUM(
            CASE
                WHEN aa.kode_brg = 'OBT00000' THEN bb.banyak
                WHEN bb.status_obat = 1 THEN bb.banyak
                ELSE ABS(aa.vol)
            END
        ) AS det
    FROM gl_transdetail aa
    INNER JOIN transaksi_d bb
        ON bb.kode_trans_d = aa.gttid_type
    INNER JOIN transaksi cc
        ON cc.kode_trans = bb.kode_trans
    WHERE
        aa.gttid = 10
        AND aa.kode_brg IS NOT NULL
        AND aa.kode_gk IS NOT NULL
        AND aa.vol IS NOT NULL
        AND aa.reff_date IS NOT NULL
        AND aa.kode_satuan IS NOT NULL
    GROUP BY
        cc.kode_trans_daily,
        aa.kode_gk,
        aa.kode_brg
) det
    ON det.kode_trans_daily = a.kode_trans
    AND det.kode_gk = a.kode_gk
    AND det.kode_brg = COALESCE(b.kode_brg_ganti, b.kode_brg)

WHERE
    a.kode_trans = $cek_kode_trans_daily

GROUP BY
    d.current_dept_nr,
    bed.room_location,
    bed.class_name,
    bed.room_prefix,
    bed.bed_nr,
    d.regpid,
    d.current_bed_nr,
    b.signa,
    a.nama_pasien,
    c.title,
    c.addr_str1,
    a.kode_dr,
    a.no_resep,
    a.norm,
    d.no_reg,
    c.pid,
    b.jumlah,
    br.nama_brg,
    b.kode_trans_d,
    b.nama_barang,
    b.banyak,
    ifirm.ifirm_name,
    c.mobile_nr1,
    a.tanggal,
    a.create_time,
    b.is_dijamin,
    a.kode_gk,
    d.is_inpatient,
    a.kode_trans_daily,
    b.kode_brg,
    x.sip,
    x.npwp,
    z.status_obat,
    d.doctor_id,
    b.satuan_dosis,
    b.waktu_minum,
    b.waktu_minum_tambahan,
    b.peringatan,
    z.banyak,
    z.kode_brg,
    d.single_antrian,
    det.det,
    c.date_birth,
    d.lahir_bebas

ORDER BY
    b.kode_trans_d";
    }
    else
    {
      $sql = "SELECT
  CASE
    WHEN d.current_dept_nr = 57 THEN 'INSTALASI FARMASI'
    ELSE get_department_name(d.current_dept_nr)
  END AS current_dept_nr,

  CASE
    WHEN d.current_bed_nr IS NULL THEN '-'
    ELSE bed.room_location
  END AS lokasi,

  d.regpid,
  d.current_bed_nr,
  b.signa,
  a.nama_pasien,
  c.title,
  c.addr_str1 AS alamat,
  a.dr_luar,
  a.no_resep,
  a.norm,
  d.no_reg,
  c.pid,

  CASE
    WHEN COALESCE(gl.kode_brg, 'OBT00000') = 'OBT00000'
      THEN MAX(b.kode_satuan)
    ELSE MAX(gl.kode_satuan)
  END AS kode_satuan,

  b.jumlah AS subtotal,
  br.nama_brg,
  b.kode_trans_d,
  gl.subid,

  CASE
    WHEN gl.kode_brg = 'OBT00000'
      THEN b.nama_barang
    ELSE br.nama_brg
  END AS nama_barang,

  CASE
    WHEN COALESCE(gl.kode_brg, 'OBT00000') = 'OBT00000'
      THEN MAX(b.banyak)
    ELSE SUM(ABS(gl.vol))
  END AS qty,

  ifirm.ifirm_name,

  CASE
    WHEN d.current_dept_nr = 57 THEN a.notlp
    WHEN d.pid = 0 THEN d.mobile_nr_bebas
    ELSE c.mobile_nr1
  END AS notlp,

  a.tanggal,
  b.kode_trans_d_daily,

  AGE(
    CASE
      WHEN d.pid = 0 THEN d.lahir_bebas
      ELSE c.date_birth
    END
  ) AS usia,

  b.is_dijamin,

  CASE
    WHEN d.pid = 0 THEN d.lahir_bebas
    ELSE c.date_birth
  END AS tgl_lahir,

  a.kode_gk,
  gl.gltid,
  d.is_inpatient,
  a.kode_trans_daily,

  CASE
    WHEN gl.subid IS NOT NULL THEN gl.kode_brg
    ELSE b.kode_brg
  END AS kode_brg,

  x.sip,
  x.npwp,
  b.status_obat,
  d.doctor_id,

  COALESCE(v.satuan_dosis, b.satuan_pakai) AS satuan_dosis,

  bed.class_name || ' / ' || bed.room_prefix || ' / ' || bed.bed_nr AS kelas,

  alergi.data AS alergi,
  vital.weight AS bb,
  vital.height AS tb,

  CASE
    WHEN v.is_tipe_udd IS TRUE AND v.jumlah_udd > 0
      THEN 'RESEP HARIAN'
    ELSE 'RESEP PULANG'
  END AS tipe_resep,

  det.det AS det,

  jr.judul AS jenis_resep,

  b.peringatan,
  v.banyak AS qty_eresep,
  d.single_antrian

FROM transaksi a

INNER JOIN transaksi_d b
  ON b.kode_trans = a.kode_trans

LEFT JOIN transaksi_daily_d v
  ON v.kode_trans_d = b.kode_trans_d_daily

LEFT JOIN gl_transdetail gl
  ON gl.gttid_type = b.kode_trans_d
  AND gl.gttid = 10
  AND gl.kode_brg IS NOT NULL
  AND gl.kode_gk IS NOT NULL
  AND gl.vol IS NOT NULL
  AND gl.reff_date IS NOT NULL
  AND gl.kode_satuan IS NOT NULL

INNER JOIN regpatient d
  ON d.regpid = a.noreg

INNER JOIN person c
  ON c.pid = d.pid

INNER JOIN mst_barang br
  ON br.kode_brg = gl.kode_brg

LEFT JOIN insurance_firm ifirm
  ON ifirm.ifirm_id = d.ifirm_id

LEFT JOIN emp x
  ON x.pid = d.doctor_id

LEFT JOIN vhotel_allbed bed
  ON bed.hbid = d.current_bed_nr

LEFT JOIN (
    SELECT DISTINCT ON (regpid)
        regpid,
        data
    FROM patient_alergi
    WHERE regpid = ".$regpidnya."	
    ORDER BY regpid, palid DESC
) alergi
  ON alergi.regpid = d.regpid

LEFT JOIN (
    SELECT DISTINCT ON (regpid)
        regpid,
        weight,
        height
    FROM patient_vital_signs
    WHERE regpid = ".$regpidnya."	
    ORDER BY regpid, pvsid DESC
) vital
  ON vital.regpid = d.regpid
LEFT JOIN (
    SELECT
        cc.kode_trans,
        cc.kode_trans_daily,
        aa.kode_gk,
        aa.kode_brg,
        SUM(
            CASE
                WHEN aa.kode_brg = 'OBT00000' THEN bb.banyak
                WHEN bb.status_obat = 1 THEN bb.banyak
                ELSE ABS(aa.vol)
            END
        ) AS det
    FROM gl_transdetail aa
    INNER JOIN transaksi_d bb
        ON bb.kode_trans_d = aa.gttid_type
    INNER JOIN transaksi cc
        ON cc.kode_trans = bb.kode_trans
    WHERE aa.gttid = 10
    GROUP BY
        cc.kode_trans,
        cc.kode_trans_daily,
        aa.kode_gk,
        aa.kode_brg
) det
  ON det.kode_trans = a.kode_trans
  AND det.kode_trans_daily = a.kode_trans_daily
  AND det.kode_gk = a.kode_gk
  AND det.kode_brg = b.kode_brg

LEFT JOIN (
    SELECT
        ab.kode_trans,
        aa.judul
    FROM transaksi_daily ab
    INNER JOIN mst_jenis_resep aa
        ON aa.mjrid = ab.jns_resep
) jr
  ON jr.kode_trans = a.kode_trans_daily

WHERE a.kode_trans = $kode_trans

GROUP BY
  d.current_dept_nr,
  bed.room_location,
  d.regpid,
  d.current_bed_nr,
  b.signa,
  a.nama_pasien,
  c.title,
  c.addr_str1,
  a.dr_luar,
  a.no_resep,
  a.norm,
  d.no_reg,
  c.pid,
  b.jumlah,
  br.nama_brg,
  b.kode_trans_d,
  gl.subid,
  gl.kode_brg,
  ifirm.ifirm_name,
  a.notlp,
  d.mobile_nr_bebas,
  c.mobile_nr1,
  a.tanggal,
  b.kode_trans_d_daily,
  b.is_dijamin,
  a.kode_gk,
  gl.gltid,
  d.is_inpatient,
  a.kode_trans_daily,
  x.sip,
  x.npwp,
  b.status_obat,
  d.doctor_id,
  v.satuan_dosis,
  b.satuan_pakai,
  bed.class_name,
  bed.room_prefix,
  bed.bed_nr,
  alergi.data,
  vital.weight,
  vital.height,
  v.is_tipe_udd,
  v.jumlah_udd,
  det.det,
  jr.judul,
  b.peringatan,
  v.banyak,
  d.single_antrian

ORDER BY
  b.kode_trans_d,
  gl.subid DESC";
    }
 

    $rs = $base->dbQuery($sql);
    // if($_SESSION['userdata']->pid == 1) echo '<PRE>'.$sql.'</PRE>';

    if (is_null($rs->fields['kode_trans_daily'])) // bukan resep elektronik
      $nores = $koderesep = $rs->fields['no_resep'];
    else
    {
			$detail_eresep = $base->dbQuery("SELECT b.no_resep, c.judul FROM transaksi_daily b
				LEFT JOIN mst_jenis_resep c ON b.jns_resep = c.mjrid
				WHERE b.kode_trans = {$rs->fields['kode_trans_daily']}");
      // $koderesep = $base->db->GetOne("SELECT b.no_resep FROM transaksi_daily b WHERE b.kode_trans = ".$rs->fields['kode_trans_daily']);
			$koderesep = $detail_eresep->fields['no_resep'];
			$jns_resep = $detail_eresep->fields['judul'];
      $nores = $from == 'copy' ? $rs->fields['no_resep'] : $rs->fields['no_resep'].' / '. $koderesep;
			if (!empty($jns_resep)) $nores .= " <b>({$jns_resep})</b>";
    }

    if ($rs->EOF)
      $tpl->assign($dynamic_block, '<tr><td colspan="3">'.$base->getLang('Data tidak ditemukan').'</td></tr>');

    if ($rs->fields['is_inpatient'] == 't') $asl = 'ip';
    elseif ($rs->fields['pid'] == 0) $asl = 'otc';
    else $asl = 'op';

    $usia = str_replace('years', 'thn', str_replace('mons', 'bln', str_replace('days', 'hr', $rs->fields['usia'])));
    $usia = str_replace('year', 'thn', str_replace('mon', 'bln', str_replace('day', 'hr', $usia)));

		if($rs->fields['regpid']){
			$rs_icd = $base->dbQuery("SELECT b.nama,b.kode FROM patient_icd a JOIN icd10 b ON (a.icdid = b.icdid) WHERE a.is_utama IS TRUE AND a.regpid = ".$rs->fields['regpid']);
			$vicd = "";
			$first = 1;
			while(!$rs_icd->EOF){
				if($first == 1){
					$vicd .= $rs_icd->fields['kode']." - ".$rs_icd->fields['nama'];
					$first = 2;
				}else{
					$vicd .= "<br>".$rs_icd->fields['kode']." - ".$rs_icd->fields['nama'];
				}
				$rs_icd->moveNext();
			}
		}

    $qr_data = $rs->fields['single_antrian'];
    $qr_src = $base->kcfg['url'] . '/qrcode.php?data=' . urlencode($qr_data);

		$cek_obat_kronis = $base->dbGetOne("SELECT COUNT(kode_trans) FROM transaksi_d WHERE status_obat = 1 AND kode_trans = ".$this->get_var('kode_trans'));
    $tpl->assign(array(
			'VICD'								 => $vicd,
      'VNORM'                => $this->get_medical_record_id($rs->fields['pid']),
      'VREG'                 => $rs->fields['no_reg'],
      'VNAMA_PASIEN'         => trim($rs->fields['nama_pasien']).(!empty($rs->fields['title']) ? ', '.$rs->fields['title'] : ''),
      'VALAMAT'              => $rs->fields['alamat'],
      // 'VTGL'                 => date('d-M-Y H:i:s', strtotime($rs->fields['tanggal'])),
      // 'VTGL'                 => $from == 'copy' ? date('d-M-Y', strtotime($rs->fields['tanggal'])).'&nbsp;&nbsp;&nbsp;Jam : '.date('H:i:s', strtotime($rs->fields['create_time'])) : date('d-M-Y H:i:s', strtotime($rs->fields['tanggal'])),
      'VTGL'                 => $from == 'copy' ? date('d M Y', strtotime($rs->fields['tanggal'])) : date('d-M-Y H:i:s', strtotime($rs->fields['tanggal'])),
      'VTG'                  => date('Y-m-d',strtotime($rs->fields['tanggal'])),
      'VKODE_TRANS'          => $kode_trans,
      'VGLTID'               => $rs->fields['gltid'],
      'VKODE_GK'             => $rs->fields['kode_gk'],
      'VASL'                 => $asl,
      //      'VDOKTER'              => $rs->fields['dr_luar'],
      'VDOKTER' => $this->_get_doctor_name($base,$rs->fields['doctor_id']),
      'VSIP'              => $rs->fields['sip'],
      'VNPWP'                => $rs->fields['npwp'],
      'VNO_RESEP'            => $nores, // $rs->fields['no_resep'],
      'POLYNAME'             => $asl=='ip' ? ($rs->fields['kode_trans_daily']=='' ? $rs->fields['lokasi'] : $rs->fields['lokasi']) : $rs->fields['current_dept_nr'],
			'VDATE_NOW'						 => date('d/m/Y'),
      'VNO_TELP'             => $rs->fields['notlp'],
      'VPENJAMIN'            => ($rs->fields['ifirm_name'] == '') ? 'PRIBADI' : (($cek_obat_kronis) ? 'BPJS Obat [OBAT 23 Hari]' : $rs->fields['ifirm_name']),
      // 'RUANG'                => $asl=='ip' ? $rs->fields['kelas'] : $rs->fields['lokasi'],
      'RUANG'                => $rs->fields['current_dept_nr'] . ($asl=='ip' ? ' ('.$rs->fields['kelas'].')' : ''),
      'VUSERIN'              => $base->dbGetOne('SELECT b.name_real FROM transaksi a, person b WHERE a.create_id = b.pid AND a.kode_trans = '.$kode_trans),
      'VUMUR'                => date('d-m-Y', strtotime($rs->fields['tgl_lahir'])).' / '.$usia.' / '.($rs->fields['bb'] ?: '-').' Kg / '.($rs->fields['tb'] ?: '-'),
      'VALERGI'         => $rs->fields['alergi'],
      'VBB'        => $rs->fields['bb'],
			'VAPOTEKER' => $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'nama_apoteker_copy_resep'"),
			'VSIPA' => $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'sipa_apoteker_copy_resep'"),
			'CHECKED_23' => $rs->fields['status_obat'] == 1 ? 't' : 'f',
      'VQR_DATA' => $qr_data,
      'VQR_SRC'  => $qr_src,
    ));

    $total = $total_jamin = $total_tunai = 0;
    $kode_trans_daily = 0;
    $kode_trans_d_daily = 0;
    while (!$rs->EOF)
    {
      $kode_trans_daily = $rs->fields['kode_trans_daily'];
      $kode_gk = $rs->fields['kode_gk'];
      $kode_brg = $rs->fields['kode_brg'];
      $nma_item = $rs->fields['subid'] != '' ? '<img border="0" style="border: medium none;" src="images/tree1.gif">'.($base->dbGetOne("SELECT nama_brg FROM mst_barang WHERE kode_brg = '$kode_brg'")) : $rs->fields['nama_barang'];
      $nma_item = $rs->fields['is_dijamin'] == 't' ? "<b>$nma_item **</b>" : $nma_item;

      $rak_locator = array();
      $rak = $base->dbGetone("SELECT b.nama_rak
                  FROM mst_setup_minimal a
                  INNER JOIN mst_rak_penyimpanan b ON b.mrpid = a.mrpid
                  WHERE a.kode_brg = '$kode_brg' AND a.kode_gk = ".$kode_gk);

      if ($rak) array_push($rak_locator, $rak);

      $locator = $base->dbGetone("SELECT locator FROM mst_setup_minimal WHERE kode_brg = '$kode_brg' AND kode_gk = ".$kode_gk);

      if ($locator) array_push($rak_locator, $locator);

      if ($from == 'copy' && $rs->fields['subid'] == '') $nma_item = "R/ ".$nma_item;

      if (is_null($kode_trans_daily)) // bukan resep elektronik
      {
        $sisa = $rs->fields['qty'];
        $obat_yg_diganti = '';
        $sisa = $rs->fields['qty'] - $rs->fields['det'];

        /*
        $tpl->assignDynamic('row', array(
          'rak_locator'     => implode(' / ', $rak_locator),
          'VNAMA_ITEM'      => $nma_item,
          'VQTY'            => $sisa.' '.$rs->fields['kode_satuan'], // $rs->fields['qty']
          'SIGNA'           => $rs->fields['subid'] == '' ? $rs->fields['signa'] : '', // edit icep
          'VSUBTOTAL'       => $rs->fields['subid'] != '' ? "" : number_format($rs->fields['subtotal'], 0, ',', '.'),
          'obat_yg_diganti' => '',
          'vraknone1'     => $from == 'copy' ? 'none' : '',
        ));
        */
      }
      else
      {
        $kode_trans_d_daily = $rs->fields['kode_trans_d_daily'];

				if ($kode_trans_d_daily == 0) {
					$kode_trans_d_daily = $base->dbGetOne("SELECT kode_trans_d FROM transaksi_daily_d
						WHERE kode_trans = $kode_trans_daily AND kode_brg_ganti = '$kode_brg'");
				}

        /*
        $_jml = $base->db->GetOne("SELECT COALESCE((a.banyak - a.telah_diberi), 0) AS jml
                    FROM transaksi_daily_d a
                    INNER JOIN transaksi_daily b ON b.kode_trans = a.kode_trans
                    WHERE b.kode_trans = ".$rs->fields['kode_trans_daily']." AND a.kode_brg = '".$rs->fields['kode_brg']."'");
        */

        if (is_null($kode_trans_d_daily)) // bukan detail resep elektronik
          $_jml = $rs->fields['qty'];
        else
          $_jml = $base->db->GetOne("SELECT (CASE WHEN c.kode_trans IS NOT NULL THEN c.banyak ELSE a.banyak END) AS jml
                        FROM transaksi_daily_d a
                        INNER JOIN transaksi_daily b ON b.kode_trans = a.kode_trans
                        LEFT JOIN transaksi_daily_puyer_d c ON a.kode_trans_d = c.kode_trans_d AND c.kode_brg = '$kode_brg'
                        WHERE a.kode_trans_d = ".$kode_trans_d_daily);

        // $sisa = $from == 'copy' ? $_jml * 1 : $rs->fields['qty'];
        // $sisa = $rs->fields['qty'];
        $sisa = $_jml - $rs->fields['det'];
        // $sisa = $rs->fields['banyak_item_racik'] ?: $rs->fields['qty'];

        $obat_yg_diganti = $base->dbGetOne("SELECT COALESCE(b.nama_brg,'')
                          FROM transaksi_daily_d a, mst_barang b
                          WHERE b.kode_brg = a.kode_brg AND a.kode_trans = $kode_trans_daily AND a.kode_brg_ganti = '$kode_brg'");
      }

      $signa_text = $rs->fields['signa'] .' '. strtoupper($rs->fields['satuan_dosis']);
      $cek_mst_signa = $base->dbGetOne("SELECT sdesc FROM signa WHERE scode = '".$rs->fields['signa']."'");
      if ( $cek_mst_signa )
        $signa_text = $cek_mst_signa .' '. strtoupper($rs->fields['satuan_dosis']);
      else
        $signa_text = str_replace('DD', 'X SEHARI ', str_replace('dd', 'X SEHARI ', $rs->fields['signa'])) .' '. strtoupper($rs->fields['satuan_dosis']);

      // if ( $cek_kode_trans_daily > 0 && $from == 'copy' )
      if ( $cek_kode_trans_daily > 0 )
      {
				if (!empty($obat_yg_diganti) || !empty($rs->fields['kode_brg_ganti'])) $det_da = "da ";
				else $det_da = "";

        // if (!empty($sisa) && empty($det_da)) $jml_det = "nedet";
        if ($from == 'copy' && empty($rs->fields['qty_jual'])) $jml_det = "nedet";
        elseif (floatVal($rs->fields['det']) >= floatVal($sisa) && empty($det_da)) $jml_det = "det ";
        else $jml_det = "det ". $det_da;

				if ($jml_det != 'nedet') {
					if (
						($from == 'copy' && $rs->fields['qty_jual'] != $rs->fields['qty'])
						||
						(!empty($rs->fields['kode_brg_ganti']) || !empty($obat_yg_diganti))
						||
						($rs->fields['qty'] != $rs->fields['qty_eresep'])
					) {
						$jml_det .= " ".(($rs->fields['qty_jual'] ?: $rs->fields['qty'])*1);
					}
				}

				if ($from == 'copy' && !empty($rs->fields['kode_brg_ganti'])) {
					$jml_det .= " ".$base->dbGetOne("SELECT COALESCE(b.nama_brg,'')
						FROM transaksi_d a, mst_barang b
						WHERE b.kode_brg = a.kode_brg AND a.kode_trans = {$kode_trans} AND a.kode_brg = '{$rs->fields['kode_brg_ganti']}'");
				}
      }
      else
        $jml_det = "";

      $qty = floatVal($rs->fields['qty']).' '.$rs->fields['kode_satuan'];

			$nma_item = $nma_item .' '. $qty;
			if ($from != 'copy' && (!empty($obat_yg_diganti) || !empty($rs->fields['kode_brg_ganti'])) ){
				$tmp = $obat_yg_diganti;
				$obat_yg_diganti = $nma_item;
				$nma_item = '<strike>'.$tmp.'</strike>';
			}
      $tpl->assignDynamic($dynamic_block, array(
        'rak_locator'     => implode(' / ', $rak_locator),
        'VNAMA_ITEM'      => $nma_item,
        'VQTY'            => $qty,
        'SIGNA'           => $rs->fields['subid'] == '' ? $signa_text : '', // edit icep
        'VSUBTOTAL'       => $rs->fields['subid'] != '' ? "" : number_format($rs->fields['subtotal'], 0, ',', '.'),
        'obat_yg_diganti' => $obat_yg_diganti,
        'obat_yg_diganti2'  => $obat_yg_diganti ? 'DA: '.$obat_yg_diganti : '',
        'vraknone1'     => $from == 'copy' ? 'none' : '',
        'VDET'            => $jml_det,
				'VWAKTU_MINUM' => 'Waktu Pemberian ('.($rs->fields['waktu_minum'] ?: 'none').')',
				'VWAKTU_MINUM_TAMBAHAN' => $rs->fields['waktu_minum_tambahan'],
				'PERINGATAN' => $rs->fields['peringatan'],
				'DISP_23' => $rs->fields['status_obat'] == 1 ? '' : 'hidden',
      ));

      if ($rs->fields['subid'] == '')
      {
        $total = $total + $rs->fields['subtotal'];

        if ($rs->fields['is_dijamin'] == 't') $total_jamin += $rs->fields['subtotal'];
        else $total_tunai += $rs->fields['subtotal'];
      }

      $tpl->parseConcatDynamic($dynamic_block);
      $rs->MoveNext();
    }

    // B: rounding total wajib bayar
    $nom_round = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'nom_round'");
    if ($nom_round != '' && $nom_round > 0)
    {
      $totround = $total_tunai % $nom_round;

      if ($totround != 0) $totround = $nom_round - $totround;

      $total_tunai_bulat = $total_tunai + $totround;
    }
    // E: rounding total wajib bayar

    srand(time());
    $rnd = rand(0, 1000);

    $tpl->assign(array(
      'SID'           => MYSID,
      'RND'           => $rnd,
      'MBID'          => $koderesep, // $kode_trans,
      'VTOTAL'              => number_format($total, 0, ',', '.'),
      'VTOTAL_JAMIN'        => number_format($total_jamin, 0, ',', '.'),
      'VTOTAL_TUNAI'        => number_format($total_tunai, 0, ',', '.'),
      'VTOTAL_TUNAI_BULAT'  => number_format($total_tunai_bulat, 0, ',', '.'),
    ));

    $this->tpl = $tpl;
  } /*}}}*/

    function sub_template_resep($base) /*{{{*/
    {
        
        $tpl = $base->_get_tpl('list_template_resep.html');
        $tpl->defineDynamicBlock('row');
        //$base->db->debug =true;
        $nama_template_s = $this->get_var('nama_template_s');
        $tipe = $this->get_var('tipe','1');
        
        $rs_cb_tipe = $base->dbQuery("SELECT 'Paket' AS tipe, 1 AS id UNION SELECT 'Racikan' AS tipe, 2 AS id");
        
        $tpl->assign(array(
            'title' => $base->getLang('List Template Resep'),
            'mod'   => $this->get_var('mod'),
            'cmd'   => $this->get_var('cmd'),
            'vnama_template_s' => $nama_template_s,
            'VCB_TIPE'  => $rs_cb_tipe->getMenu2('tipe',$tipe,false,false,1,'id="tipe" onchange="frm_main.submit();"')
            
        ));
        
        if($nama_template_s!='') $sqlcari = " AND lower(title) LIKE lower('%".$nama_template_s."%') ";
        
        $sql = "SELECT a.* FROM template_paket a WHERE tipe='".$tipe."' $sqlcari ORDER BY title";
        
        if(!empty($this->P))  
            $arr=$this->P;
        else if(!empty($this->Q)) 
            $arr=$this->Q;
            
        // add---------------
        $p = new TeraNavbar($base,'row');
        $p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...
        if ($this->get_var('xls') == 'yes')
        {
          $rs = $base->dbquery($sql); //ngga ada paging
        }
        else
        {
          $rs = $p->Execute($sql,($base->kcfg['maxnum']),($base->kcfg['maxnum']));
        }
    
        $l= "";
        $links = $p->getlinks("all","on");
        if(count($links) > 0)
        {
          for ($y = 0; $y < count($links); $y++)
          {
            $l .= $links[$y] ."&nbsp;&nbsp;"; 
          }
          $tpl->assign('PREVNEXT',$l);
        }
        else
        {
          $tpl->assign('PREVNEXT','');
        }
        
        if($rs->EOF) $tpl->assign('row','<tr><td colspan="4">Data Tidak ditemukan</td></tr>');
        
        $row = $this->get_var('row',0);
      $no = ($row*$base->kcfg['maxnum']) + 1;
     
        while(!$rs->EOF)
        {
            $arrobt=split(':',$rs->fields['isi']);
      //print_r ($arrobt);
      $isitampil='';
            $jml=0;
      foreach ($arrobt as $k=>$v)
      {
        
        $isi=split(';',$v);
                $jml=$jml+($isi[5]*$isi[2]);
        $isitampil .='/R ';
        foreach ($isi as $kk=>$vv)
        {
          $isitampil .= $vv."&nbsp;&nbsp;&nbsp;&nbsp;";
        }
        $isitampil .='<br>';
      }

      $fungsi ='<input type="button" style="padding: 5px;margin-top:10px;" name="btn_copy_resep" class="btn btn-default" id="btn_copy_resep" value="Pilih" onClick="pilih_resep('.$rs->fields['tpid'].');">';
            
            $tpl->assignDynamic('row',array(
                'selected'  => $no==1?' selected="1"' : '',
                'vno'   => $no++,
                'VTIPE'     => ($rs->fields['tipe']=='1')?'Paket':'Racikan',
                'VNAMA'     => $rs->fields['title'],
                'VISI'      => $isitampil,
    'VTPID'     => $rs->fields['tpid'],
    'VFUNGSI'       => $fungsi,
                'VACTION'   => ''
            ));
            $tpl->parseConcatDynamic('row');
            $rs->movenext();
        }
            
        $this->tpl = $tpl;
        
    }/*}}}*/
  
  //=== Add by kimsen
  function _auto_adjusment($base,$pavg,$gltid,$dataAdj,$kode_brg,$kode_satuan,$kode_gk,$reff_date,$kode_trans_d,$norm,$noresep,$nama,$regpid,$coid,$kode_trans_d_d='',$is_trans='t',$is_racikan='f')
  {
      //die('aing nying');
    
      $coaadj = $base->db->getOne("SELECT coa_adjustment FROM mst_kel_brg a,mst_barang b WHERE a.kel_brg=b.kel_brg and b.kode_brg='".$kode_brg."'");
        $coainv = $base->db->getOne("SELECT a.coa_inv FROM mst_kel_brg a,mst_barang b WHERE a.kel_brg=b.kel_brg and b.kode_brg='".$kode_brg."'");
    $coa_cogs = $base->db->getOne("SELECT a.coa_cogs FROM mst_kel_brg a,mst_barang b WHERE a.kel_brg=b.kel_brg and b.kode_brg='".$kode_brg."'");
        $dccid = $base->db->getOne("SELECT a.dccid FROM mst_otoritas_d a WHERE a.kode_otoritas_d=".$kode_gk);
        if ($pavg==0)
          {  
            
            $sql = " select case when (a.vol*f.isikecil)=0 then 0 else coalesce((a.debet)/(a.vol*f.isikecil),0) 
                  end as wac from gl_transdetail a,gl_trans b,mst_barang c,mst_kel_brg d, mst_golongan e,barang_satuan f 
                Where a.kode_brg Is Not Null And a.kode_gk Is Not Null And a.vol Is Not Null And a.reff_date Is Not Null
                AND a.kode_satuan IS NOT NULL and (a.kode_brg)=(f.kode_brg) and (a.kode_satuan)=(f.kode_satuan)
                and a.gltid=b.gltid and (a.kode_brg)=(c.kode_brg) AND c.kode_golbrg=e.kode_golongan AND coalesce(e.is_log,'f')='f'
                AND a.coaid=d.coa_inv AND d.kel_brg=c.kel_brg AND d.is_freeze='t' AND a.gttid=5 AND a.kode_brg='".$kode_brg."'
                  order by gltdid desc limit 1 ";
            $pavg = $base->db->getOne($sql);
            
            if ($pavg == 0) 
         {
         $sqladj = "select harga_dasar from mst_barang where kode_brg='".$kode_brg."'";
               $pavg = $base->db->getOne($sqladj);
         }
           if ($pavg == 0) 
           {
               die('<script language="javascript"> alert( \'Untuk Obat '.$kode_brg.' Isi Harga beli/dasar di master obat\'); </script>');
               }
    }
    
    if ($gltid==0 && $is_trans=='f')
    {
      if($coaadj != '' && $coainv != '') // JIKA COANYA SUDAH ADA
      { 
        $sqlgl = " SELECT a.kode_brg,c.kode_satuan,(CASE WHEN a.vol<0 THEN a.reff_id ELSE a.gltdid END) AS stock_id , a.reff_date,
                     SUM(a.vol * b.IsiKecil) As volume_sisa,coalesce(a.other_text,'-') as other_text
                     FROM  gl_transdetail a, barang_satuan b, mst_barang c,mst_kel_brg d 
                     Where a.kode_brg Is Not Null And a.kode_gk Is Not Null And a.vol Is Not Null 
                           AND a.reff_date IS NOT NULL AND a.kode_satuan IS NOT NULL AND a.reff_date is not null and coalesce(a.other_text,'-') is not null
                           AND a.kode_brg=b.kode_brg AND a.kode_satuan=b.kode_satuan 
                           AND a.kode_brg ='".$kode_brg."' AND a.kode_gk=$kode_gk
                           AND a.kode_brg=c.kode_brg AND c.kel_brg=d.kel_brg
                           AND date(a.reff_date) > date(now()) AND a.coaid=d.coa_inv
                     GROUP BY a.kode_brg,(CASE WHEN a.vol<0 THEN a.reff_id ELSE a.gltdid END),
                            a.reff_date , c.kode_satuan,coalesce(a.other_text,'-')
                            Having SUM(a.vol * b.IsiKecil) > 0
                     ORDER BY a.reff_date ";
               $rsgl = $base->dbQuery($sqlgl);
         if ($rsgl->EOF)
        {
         $base->db->rollBackTrans();
         die('Stok kode barang :'.$kode_brg.' Belum Ada...!');
        }
         $gltidauto = $base->db->GetOne("select nextval('gl_trans_gltid_seq') as gttid ");
          $ok=$base->dbQuery("INSERT INTO gl_trans(gltid,gttid,description,modify_id,create_id,gcid,kode_gk,reff_code) 
        values($gltidauto,69,'GADJ CLOSED PASIEN',".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",1,$kode_gk,'GADJ2 CLOSED PASIEN')");
        $debet =0;
        $credit=0;
        $NewJml = 0;
        $pJumlah = abs($dataAdj);
          while (!$rsgl->EOF)
      {
              $pIsi = $rsgl->fields['volume_sisa'];
        if ($NewJml < 0 ) $pSelisih = $pIsi - (-1 * $NewJml);
              else $pSelisih = $pIsi - $pJumlah;
        
              if ($pSelisih >= 0)
        {
            if ($NewJml < 0 ) $pKurangi = -1 * ($NewJml);
            else $pKurangi = $pJumlah;
        }
        else 
                {$pKurangi = $pIsi;}
            
        $credit = round((abs($pKurangi) * $pavg), 0);
              $debet = 0;
              $StrKurangi = $pKurangi;
              $gltdid =$base->db->getOne("select nextval('gl_transdetail_gltdid_seq') as gttid ");
          $data['gltdid']   = $gltdid;
        $data['gltid']    = $gltidauto;
        $data['gttid']    = 69;
        $data['coaid']    = $coainv;
        $data['vol']    = -1*($pKurangi);
        $data['kode_satuan']= $kode_satuan;
        $data['other_value']= $rsgl->fields['volume_sisa'];
        $data['credit']   = $credit;
        $data['debet']    = $debet;
        $data['credit_curr']= $credit;
        $data['debet_curr'] = $debet;
        $data['detailnote'] ='GADJ BRG# '.$kode_brg.'('.abs($pKurangi).$kode_satuan.') ADJ CLOSED ORDER PASIEN ';
        $data['modify_id']  = $_SESSION['userdata']->pid;
        $data['create_id']  = $_SESSION['userdata']->pid;
        $data['gcid']   = 1;
        $data['gttid_type'] = 1;
        $data['kode_brg'] = $kode_brg;
        $data['kode_gk']  = $kode_gk;
        $data['reff_date']  = $rsgl->fields['reff_date'];
        $data['log_data'] = 'ADJ CLOSED ORDER PASIEN';
        $data['other_text'] = $rsgl->fields['other_text'];
        $data['reff_id']  = $rsgl->fields['stock_id'];
        $data['other_code'] = $kode_trans_d_d;
          $data['other_reff_code']  = $kode_trans_d;//kode_trans sebenarnya mah
        
        $sql = "SELECT * FROM gl_transdetail WHERE 1=2";
        $rs = $base->dbquery($sql);
        $sqli = $base->db->getInsertSQL($rs,$data);   
        if($ok) $ok = $base->dbQuery($sqli);  
          if ($credit > 0) 
            {
            $debet = $credit;
            $credit = 0;
            }
            else
            {
            $credit = $debet;
            $debet = 0;
             }
          $gltdid2 = $base->db->getOne("select nextval('gl_transdetail_gltdid_seq') as gttid ");
          $datacogs['gltdid']   = $gltdid2;
          $datacogs['gltid']    = $gltidauto;
          $datacogs['gttid']    = 69;
          $datacogs['coaid']    = $coaadj;
          $datacogs['credit']   = $credit;
          $datacogs['debet']    = $debet;
          $datacogs['credit_curr']= $credit;
          $datacogs['debet_curr'] = $debet;
          $datacogs['detailnote'] = 'GADJ BRG# '.$kode_brg.'('.abs($pKurangi).$kode_satuan.') ADJ CLOSED ORDER PASIEN ';
          $datacogs['modify_id']  = $_SESSION['userdata']->pid;
          $datacogs['create_id']  = $_SESSION['userdata']->pid;
          $datacogs['gcid']   = 1;
          $datacogs['kode_brg'] = $kode_brg;
          $datacogs['kode_gk']  = $kode_gk;
          $datacogs['reff_code']  = 'GADJ2';
          $datacogs['reff_id']  = $gltdid;
          $datacogs['gttid_type'] = 2;
          $datacogs['log_data'] = 'ADJ2 CLOSED ORDER PASIEN';
          $datacogs['dccid']    = $dccid;
          $datacogs['vol']    = $pKurangi;
          
           
          $sql = "SELECT * FROM gl_transdetail WHERE 1=2";
          $rs = $base->dbquery($sql);
          $sqli = $base->db->getInsertSQL($rs,$datacogs);   
          if($ok) $ok = $base->dbQuery($sqli);  
          if($ok) $ok = $base->dbQuery("UPDATE gl_trans SET is_posted=true WHERE gltid=".$gltidauto); 
       
                if ($pSelisih >= 0)
                    {
             $NewJml = 0;
             break;
          }
        else  
                    {$NewJml = $pSelisih;}
          
                $rsgl->Movenext();
          }
      if ($NewJml < 0 )
            {
        $base->db->rollBackTrans();
        die('Terjadi pergerakan stok yang menyebabkan stok di sistem negatif. Proses adjusment ditolak !');
            }
      
      }
    }
    else
    {   
     $gltidauto =  $base->db->getOne("select nextval('gl_trans_gltid_seq') as gttid ");
         $ok=$base->dbQuery("INSERT INTO gl_trans(gltid,gttid,description,modify_id,create_id,gcid,kode_gk,reff_code) 
        values($gltidauto,69,'GADJ ORDER PASIEN',".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",1,$kode_gk,'GADJ2 ORDER PASIEN')");
       $debet = abs($dataAdj) * $pavg;
     $credit=0;
         $tgl   =($reff_date=='')?'2050-01-01':$reff_date; 
     
      $gltdid =$base->db->getOne("select nextval('gl_transdetail_gltdid_seq') as gttid ");
          $data['gltdid']   = $gltdid;
      $data['gltid']    = $gltidauto;
      $data['gttid']    = 69;
      $data['coaid']    = $coainv;
      $data['vol']      = $dataAdj;
      $data['kode_satuan']  = $kode_satuan;
      $data['other_value']  = 0;
      $data['credit']   = $credit;
      $data['debet']    = $debet;
      $data['credit_curr']  = $credit;
      $data['debet_curr'] = $debet;
      $data['detailnote'] = 'GADJ BRG# '.$kode_brg.'('.abs($dataAdj).$kode_satuan.') ADJ ORDER PASIEN ';
      $data['modify_id']  = $_SESSION['userdata']->pid;
      $data['create_id']  = $_SESSION['userdata']->pid;
      $data['gcid']     = 1;
      $data['gttid_type'] = 1;
      $data['kode_brg']   = $kode_brg;
      $data['kode_gk']    = $kode_gk;
      $data['reff_code']  = 'GADJ2 ORDER PASIEN';
      $data['reff_date']  = $tgl;
      $data['log_data']   = 'ADJ ORDER PASIEN';
      $data['other_text'] = '-';
      $data['other_code'] = ($is_racikan=='t')?$kode_trans_d_d:$kode_trans_d;
      
      $sql = "SELECT * FROM gl_transdetail WHERE 1=2";
      $rs = $base->dbquery($sql);
      $sqli = $base->db->getInsertSQL($rs,$data);   
      if($ok) $ok = $base->dbQuery($sqli);    
         
     if ($credit > 0) 
      {
            $debet = $credit;
            $credit = 0;
          }
      else
      {
            $credit = $debet;
            $debet = 0;
          }
        $gltdid2 = $base->db->getOne("select nextval('gl_transdetail_gltdid_seq') as gttid ");
    $datacogs['gltdid']   = $gltdid2;
    $datacogs['gltid']    = $gltidauto;
    $datacogs['gttid']    = 69;
    $datacogs['coaid']    = $coaadj;
    $datacogs['credit']   = $credit;
    $datacogs['debet']    = $debet;
    $datacogs['credit_curr']= $credit;
    $datacogs['debet_curr'] = $debet;
    $datacogs['detailnote'] = 'GADJ BRG# '.$kode_brg.'('.abs($dataAdj).$kode_satuan.') ADJ ORDER PASIEN ';
    $datacogs['modify_id']  = $_SESSION['userdata']->pid;
    $datacogs['create_id']  = $_SESSION['userdata']->pid;
    $datacogs['gcid']   = 1;
    $datacogs['kode_brg'] = $kode_brg;
    $datacogs['kode_gk']  = $kode_gk;
    $datacogs['reff_code']  = 'GADJ2';
    $datacogs['reff_id']  = $gltdid;
    $datacogs['gttid_type'] = 2;
    $datacogs['log_data'] = 'ADJ2 ORDER PASIEN';
    $datacogs['dccid']    = $dccid;
    $datacogs['vol']    = $dataAdj;
    
     
    $sql = "SELECT * FROM gl_transdetail WHERE 1=2";
    $rs = $base->dbquery($sql);
    $sqli = $base->db->getInsertSQL($rs,$datacogs);   
    if($ok) $ok = $base->dbQuery($sqli);  
        if($ok) $ok = $base->dbQuery("UPDATE gl_trans SET is_posted=true WHERE gltid=".$gltidauto);
     
    // insert tnraksai yang kurangnya khusus transaksi;;;
    $isikecil= $base->dbGetOne("select get_isikecil('".$kode_brg."','".$kode_satuan."') as isikecil");
    $gltdid_inv = $base->db->getOne("Select nextval('gl_transdetail_gltdid_seq')");
    $datainv['gltdid']    = $gltdid_inv;
    $datainv['gltid']   = $gltid;
    $datainv['gttid']   = 10;
    $datainv['coaid']   = $coainv;
    $datainv['vol']     = -($dataAdj);
    $datainv['kode_satuan'] = $kode_satuan;
    $datainv['credit']    = $dataAdj*$pavg*$isikecil;
    $datainv['credit_curr'] = $dataAdj*$pavg*$isikecil;
    $datainv['detailnote']  = 'GS BRG#'.$kode_brg.' '.$nama_brg;
    $datainv['modify_id'] = $_SESSION['userdata']->pid;
    $datainv['create_id'] = $_SESSION['userdata']->pid;
    #$datainv['trans_date'] = 'now()';
    $datainv['gcid']    = 1;
    $datainv['gttid_type']  = $kode_trans_d;
    $datainv['kode_brg']  = $kode_brg;
    $datainv['kode_gk']   = $kode_gk;
    $datainv['reff_id']   = $gltdid;
    $datainv['regpid']    = $regpid;
    $datainv['reff_code'] = $noresep;
    $datainv['other_reff_code']=$nama;
    $datainv['reff_date'] = $tgl;
    $datainv['other_id']  = $norm;
    $datainv['coid']    = $value['coid'];
    $datainv['subid']   = $kode_trans_d_d;
    $datainv['other_text']  = '-';
    
    $sql = "SELECT * FROM gl_transdetail WHERE 1=2";
    $rs = $base->dbquery($sql);
    $sqli = $base->db->getInsertSQL($rs,$datainv);    
    if($ok) $ok = $base->dbQuery($sqli);  
         //' cogs
         $gltdid_inv = $base->db->getOne("Select nextval('gl_transdetail_gltdid_seq')");
        $dcogs['gltdid']    = $gltdid_inv;
    $dcogs['gltid']     = $gltid;
    $dcogs['gttid']     = 10;
    $dcogs['coaid']     = $coa_cogs;
    $dcogs['vol']     = $dataAdj;
    $dcogs['kode_satuan'] = $kode_satuan;
    $dcogs['debet']     = $dataAdj*$pavg*$isikecil;
    $dcogs['debet_curr']  = $dataAdj*$pavg*$isikecil;
    $dcogs['detailnote']  = 'GS BRG#'.$kode_brg.' '.$nama_brg;
    $dcogs['modify_id']   = $_SESSION['userdata']->pid;
    $dcogs['create_id']   = $_SESSION['userdata']->pid;
    #$dcogs['trans_date'] = 'now()';
    $dcogs['gcid']      = 1;
    $dcogs['gttid_type']  = $kode_trans_d;
    $dcogs['kode_brg']    = $kode_brg;
    $dcogs['kode_gk']   = $kode_gk;
    $dcogs['reff_id']   = $gltdid_inv;
    $dcogs['regpid']    = $regpid;
    $dcogs['reff_code']   = $noresep;
    
    $sql = "SELECT * FROM gl_transdetail WHERE 1=2";
    $rs = $base->dbquery($sql);
    $sqli = $base->db->getInsertSQL($rs,$dcogs);    
    if($ok) $ok = $base->dbQuery($sqli);
    }
    return $ok; 
  } 
  
  function _is_order($base,$kode_trans)
  {
    $order=true;
    $sql="select is_order from transaksi_d a where kode_trans=$kode_trans and is_order=true";
    $rs  = $base->dbquery($sql);
    if ($rs->EOF) $order=false;
    return $order;
  }
 function sub_farmasi_add_hutang_pasien($base) 
 {
  #$base->db->debug=true;
  $tpl = $base->_get_tpl('farmasi_add_hutang_pasien.html');
  $tpl->defineDynamicBlock(array('row','row2'));
  $kode_trans=$this->get_var('kode_trans');
  // check dulu apa sudah di confirmed bill ?
  $r = $base->dbQuery("SELECT noreg,kode_trans_d FROM transaksi_d a, transaksi b WHERE a.kode_trans=b.kode_trans AND a.kode_trans=$kode_trans LIMIT 1 OFFSET 0");
  $bill_id = $r->fields['kode_trans_d'];
  $regpid  =  $r->fields['noreg'];
   // untuk bill obat pake bphid=16
   $is_confirmed = $base->dbGetOne("SELECT bpid FROM bill_patient_row WHERE bphid=16 AND COALESCE(bpid,0) <> 0 AND bill_id=$bill_id AND amount > 0 AND lower(title)<>'retur'");
  if($is_confirmed=='')
  {
    die ('<script> alert(\'Belum melakukan pembayaran\') ;window.location.replace("?mod=resep_pasien&cmd=list_resep&'.MYSID.'");</script>');
  }
  
  
  $sql="select b.kode_brg,b.banyak ,c.nama_brg,b.kode_satuan,a.no_resep,a.nama_pasien,a.tanggal,a.norm,a.noreg
      ,case WHEN (b.kode_gk_obat=0) THEN a.kode_gk ELSE b.kode_gk_obat END as kode_gk,coalesce(b.is_order,false) as is_order
      ,b.kode_trans_d,coalesce(b.is_closed,false) as is_closed
      ,cc.nama_brg as nmbrgdetail,dd.kode_satuan as kode_sat,dd.banyak as bnyk
      ,CASE WHEN dd.kode_brg is null THEN b.kode_brg ELSE dd.kode_brg END  as kdbrg
      ,coalesce(dd.is_closed,false) as closed
      ,coalesce(dd.is_order,false) as order
            ,dd.kode_trans_d_d
      from transaksi_d b
        INNER JOIN transaksi a ON a.kode_trans=b.kode_trans
        INNER JOIN mst_barang c  ON  b.kode_brg=c.kode_brg 
        LEFT JOIN transaksi_puyer_d dd ON b.kode_trans_d=dd.kode_trans_d
        LEFT JOIN mst_barang cc  ON  dd.kode_brg=cc.kode_brg  
        where  b.kode_trans=".$kode_trans;
    #echo '<PRE>'.$sql.'</PRE>';    
  $rs=$base->dbQuery($sql);
  $no=1;
  $i=0;
  $tpl->assign(array(
    'Nama'        =>$base->getLang('Nama Barang'),
    'Satuan'      =>$base->getLang('Satuan'),
    'Jumlah'      =>$base->getLang('Jumlah Pemebelian'),
    'Jumlah Sisa'   =>$base->getLang('Jumlah Sisa'),
    'Jumlah Diberikan'  =>$base->getLang('Jumlah Diberikan'),
    'Tgl Trans'     =>$base->getLang('Tgl Trans'),
    'Nomor Resep'   =>$base->getLang('Nomor Resep'),
    'No. Reg'     =>$base->getLang('No. Reg'),
    'No. RM'      =>$base->getLang('No. RM'),
    'Nama Pasien'   =>$base->getLang('Nama Pasien'),
    'vtanggal'      =>$rs->fields['tanggal'],
    'vno_resep'     =>$rs->fields['no_resep'],
    'vno_reg'     =>$rs->fields['noreg'].' / '.$this->get_medical_record_id($rs->fields['norm']),
    'vnama_pasien'    =>$rs->fields['nama_pasien'],
  ));
  //$base->db->debug=true;
  $awal=true;
  while (!$rs->EOF)
  {
    $gk=(is_null($rs->fields['kode_gk_obat']))?$rs->fields['kode_gk']:$rs->fields['kode_gk_obat'];
      
    $sisa=0;
    $read='';
    $vsave='';
    
    if ($rs->fields['kode_brg']=='OBT00000' && $awal==false)    
    {
      $sqlx="SELECT coalesce(sum(vol),0) as vol FROM gl_transdetail 
        WHERE kode_satuan IS NOT NULL AND kode_brg IS NOT NULL AND kode_gk IS NOT NULL AND vol IS NOT NULL 
        AND (log_data='ADJ ORDER PASIEN' OR log_data='ADJ CLOSED ORDER PASIEN')  AND reff_date IS NOT NULL AND kode_brg='".$rs->fields['kdbrg']."' 
        AND kode_gk=".$gk." AND gttid=20 AND other_code='".$rs->fields['kode_trans_d_d']."'";
    #echo '<PRE>'.$sqlx.'</PRE>'; 
      if ($rs->fields['order']=='t' and $rs->fields['closed']=='f')
      {
        $sisa=$base->db->getOne($sqlx);
        $vsave='<input name="ch['.$i.']" id="ch['.$i.']" type="checkbox">';     
      }
      else
      {
        $read='readonly="readonly"';  
      }
    }
    else
    {
    $sqlx="SELECT coalesce(sum(vol),0) as vol FROM gl_transdetail 
        WHERE kode_satuan IS NOT NULL AND kode_brg IS NOT NULL AND kode_gk IS NOT NULL AND vol IS NOT NULL AND other_text IS NOT NULL 
        AND (log_data='ADJ ORDER PASIEN' OR log_data='ADJ CLOSED ORDER PASIEN')  AND reff_date IS NOT NULL AND kode_brg='".$rs->fields['kode_brg']."' 
        AND kode_gk=".$gk." AND gttid=20 AND other_code='".$rs->fields['kode_trans_d']."'";
    #echo '<PRE>'.$sqlx.'</PRE>'; 
      if ($rs->fields['is_order']=='t' and $rs->fields['is_closed']=='f' and $rs->fields['kode_brg']!='OBT00000')
      {
        $sisa=$base->db->getOne($sqlx);
        $vsave='<input name="ch['.$i.']" id="ch['.$i.']" type="checkbox">';     
      }
      else
      {
        $read='readonly="readonly"';  
      }
    } 
      #echo '<PRE>'.$sqlx.'</PRE>';
      if ($awal && $rs->fields['kode_brg']=='OBT00000')
      {
        $tpl->assignDynamic('row', array(
        'VNO'     =>  $no,
        'VC'      =>  $i++,
        'VKODE'     =>  $rs->fields['kode_brg'],
        'VKODETRANS'  =>  $kode_trans,
        'VKODETRANSD' =>  $rs->fields['kode_trans_d'],
        'VKODETRANSDD'  =>  $rs->fields['kode_trans_d_d'],
        'VNM'     =>  $rs->fields['kode_brg'].' - '.$rs->fields['nama_brg'],
        'VSAT'      =>  $rs->fields['kode_satuan'],
        'VJML'      =>  $rs->fields['banyak'],
        'VSISA'     =>  $sisa,
        'vread'     =>  $read,
        'SAVE'      =>  $vsave,
        'VGK'     =>  $rs->fields['kode_gk'],
        ));
        $tpl->parseConcatDynamic('row');
        $awal=false;
      }
      $nk='';
      if($rs->fields['kode_brg']!='OBT00000') {$awal=true;$no++;$nk=$no;}
      
      $tpl->assignDynamic('row', array(
        'VNO'     =>  $nk,
        'VC'      =>  $i++,
        'VKODE'     =>  $rs->fields['kdbrg'],
        'VKODETRANS'  =>  $kode_trans,
        'VKODETRANSD' =>  $rs->fields['kode_trans_d'],
        'VKODETRANSDD'  =>  $rs->fields['kode_trans_d_d'],
        'VNM'     =>  ($rs->fields['kode_brg']=='OBT00000' && $awal==false)?"<img src='images/tree1.gif' border='0' />".$rs->fields['kdbrg'].' - '.$rs->fields['nmbrgdetail']:$rs->fields['kode_brg'].' - '.$rs->fields['nama_brg'],
        'VSAT'      =>  ($rs->fields['kode_brg']=='OBT00000' && $awal==false)?$rs->fields['kode_sat']:$rs->fields['kode_satuan'],
        'VJML'      =>  ($rs->fields['kode_brg']=='OBT00000' && $awal==false)?$rs->fields['bnyk']:$rs->fields['banyak'],
        'VSISA'     =>  $sisa,
        'vread'     =>  $read,
        'SAVE'      =>  $vsave,
        'VGK'     =>  $rs->fields['kode_gk'],
        ));
      $tpl->parseConcatDynamic('row');
      
    $rs->Movenext();
  }
  //Ambil detail pmeberian Obat
    $sqld="SELECT a.*,b.nama_brg FROM gl_transdetail a,mst_barang b   Where a.kode_brg=b.kode_brg 
        AND a.kode_brg Is Not Null And a.kode_gk Is Not Null And a.vol Is Not Null AND a.reff_date IS NOT NULL 
        AND a.kode_satuan IS NOT NULL AND a.gttid=20 AND a.other_reff_code='".$kode_trans."'";
    $rsd=$base->dbQuery($sqld);
    $no=1;
    if ($rsd->EOF) $tpl->assign('row2','');
    
        while (!$rsd->EOF)
      {
                 $tpl->assignDynamic('row2', array(
            'VNO'     =>  $no++,       
              'VJML2'     => abs($rsd->fields['vol']),
            'VTGL'      => $rsd->fields['create_time'],
            'VSAT2'     => $rsd->fields['kode_satuan'],
            'VNM2'      => $rsd->fields['nama_brg'],
            'VFUNG'     =>"<img src=\"images/icon/rejected.gif\" border=\"0\" title=\"Delete Pmeberian Obat\" style=\"cursor: pointer;\" alt=\"Delete Pmeberian Obat\" onclick=\"deletepemberian(".$rsd->fields['gltid'].",".$kode_trans.",".$rsd->fields['other_code'].");\">",
                  ));
        $tpl->parseConcatDynamic('row2');
        $rsd->Movenext();
      }
  $this->tpl = $tpl;
 }
 
 function sub_hutang_act($base)/*{{{*/
 {
  
  #$base->db->debug=true;
  #print_r($data);
  $data=$this->P;
  
  if (!is_array($data['ch']))
  {
    die ('<script> alert(\'Data Yang Akan di Simpan Belum Di isi dan Di Cheklist...\') ;window.location.replace("?mod=resep_pasien&cmd=farmasi_add_hutang_pasien&kode_trans='.$data['kode_trans'][0].'&'.MYSID.'");</script>'); 
  
  }
  #print_r($data);
  $ok = true;
  $base->kcfg['soft_error'] = true;
  $base->db->begintrans();
  $this->inventory_lock_system($base, $data['kode_gk'][0],$data['kode_brg']);
  foreach($data['ch'] as $k=>$v)
  {
    
    if($data['beri'][$k]==0)
    {
    die ('<script> alert(\'Data dengan Kode obat : '.$data['kode_brg'][$k].' yang diinput masih ada yang nol\') ;window.location.replace("?mod=resep_pasien&cmd=farmasi_add_hutang_pasien&kode_trans='.$data['kode_trans'][0].'&'.MYSID.'");</script>');  
    }
  
    $avg = $base->dbGetOne("select get_avg_value_new('".$data['kode_brg'][$k]."','".$data['kode_satuan'][$k]."')");
    if ($ok) 
     {
     $kode_trans_d_d=($data['kode_trans_d'][$k]=='')?$data['kode_trans']:$data['kode_trans_d'][$k];
     $ok=$this->_auto_adjusment($base,$avg,0,$data['beri'][$k],$data['kode_brg'][$k],$data['kode_satuan'][$k],$data['kode_gk'][$k],$reff_date
    ,$data['kode_trans'][$k],$norm,$noresep,$nama,$regpid,$coid,$kode_trans_d_d,'f');
    
    }
    if($data['sisa'][$k]==0)
      {
      if($ok) $ok=$base->dbquery("alter table transaksi_d DISABLE TRIGGER tfaiud_transaksi_d");
      if($ok) $ok=$base->dbquery("update transaksi_d set is_closed=true where kode_trans_d=".$data['kode_trans_d'][$k]);
      if($ok) $ok=$base->dbquery("alter table transaksi_d ENABLE TRIGGER tfaiud_transaksi_d");
      }
  }
  if($base->db->debug==true || !$ok)
    {
      $base->db->rollBackTrans();
      $base->kcfg['soft_error'] = false;                     
      die('TESTER Brow.....');
    }
  $base->db->commitTrans();
  //die('ok mas bro');
  die ('<script> alert(\'transaksi sukses\') ;window.location.replace("?mod=resep_pasien&cmd=list_resep&'.MYSID.'");</script>');  

 }
 
 
 function sub_hutang_delete($base)/*{{{*/
 {
  #$base->db->debug=true;
  $gltid=$this->get_var('gltid');
  $kode_trans=$this->get_var('kode_trans');
  $kode_trans_d=$this->get_var('kode_trans_d');
  $ok=true;
  $base->db->begintrans();
  $base->dbquery($this->_new_lock_sql_gk($base,$kode_gk));
  $ok=$base->dbquery("UPDATE gl_trans SET modify_id= ".$_SESSION['userdata']->pid.",  modify_time=now() WHERE gltid =$gltid;");
    if($ok) $ok=$base->dbquery("UPDATE gl_transdetail SET modify_id= ".$_SESSION['userdata']->pid.",  modify_time=now() WHERE gltid = $gltid;");
  if($ok) $ok=$base->dbquery("SELECT reverse_journal_by_gltid($gltid) as delete;");
  
  if($ok) $ok=$base->dbquery("alter table transaksi_d DISABLE TRIGGER tfaiud_transaksi_d");
  if($ok) $ok=$base->dbquery("update transaksi_d set is_closed=false where kode_trans_d=".$kode_trans_d);
  if($ok) $ok=$base->dbquery("alter table transaksi_d ENABLE TRIGGER tfaiud_transaksi_d");
  
  
  if($base->db->debug==true || !$ok)
    {
      $base->db->rollBackTrans();
      $base->kcfg['soft_error'] = false;                     
      die('TESTER Brow.....');
    }
  $base->db->commitTrans();
  die ('<script> alert(\'Delete Sukses ...\') ;window.location.replace("?mod=resep_pasien&cmd=farmasi_add_hutang_pasien&kode_trans='.$kode_trans.'&'.MYSID.'");</script>'); 
        
 }/*}}}*/         
 //=== end akim

  function sub_printBlankKwitansi($base)
  {

    $prin = $this->get_var('prin');

    if($prin) {

      $tpl = $base->_get_tpl('farmasi_print_blank_kwitansi_eksekusi.html');

      $rec = $this->P;

      $rec['kode_trans'] = $this->get_var('kode');

      $rec['create_id'] = $_SESSION['userdata']->pid;

      $sql = "SELECT * FROM history_farmasi_print_kwitansi_blank WHERE 1=2";

      $rs = $base->dbquery($sql);

      $sqli = $base->db->getInsertSql($rs, $rec);

      $ok = $base->dbquery($sqli);

    } else

      $tpl = $base->_get_tpl('farmasi_print_blank_kwitansi.html');

    $dp = new dateparse;    

    $kode_trans = $this->get_var('kode');     


    $sql = "SELECT --(SELECT aa.name_formal from department aa where aa.did=d.current_dept_nr) as current_dept_nr, 
              (CASE WHEN d.current_dept_nr=57 THEN 'INSTALASI FARMASI' ELSE (SELECT aa.name_formal from department aa where aa.did=d.current_dept_nr) END) as current_dept_nr,
              (CASE WHEN d.current_bed_nr IS NULL 
                  THEN '-' 
                    ELSE 
                       ( select xx.room_location from vhotel_allbed xx where xx.hbid = d.current_bed_nr)
                    END
              ) AS lokasi,
              d.regpid,d.current_bed_nr,b.signa,a.nama_pasien, c.addr_str1 AS alamat, a.dr_luar, a.no_resep, a.norm, d.no_reg,c.pid,
              gl.kode_satuan, b.jumlah  AS subtotal, br.nama_brg, b.kode_trans_d, gl.subid,
              (CASE WHEN gl.kode_brg='OBT00000' THEN b.nama_barang ELSE br.nama_brg END) AS nama_barang,
              CASE WHEN gl.kode_brg='OBT00000' THEN MAX(b.banyak) ELSE SUM(abs(gl.vol)) END AS qty, if.ifirm_name,a.notlp, a.tanggal 
              ,(CASE WHEN d.pid=0 THEN age(d.lahir_bebas) ELSE age(c.date_birth) END) as usia, b.is_dijamin
          FROM transaksi a
              INNER JOIN transaksi_d b ON(a.kode_trans=b.kode_trans)
              INNER JOIN gl_transdetail gl ON(gl.gttid_type=b.kode_trans_d)
              INNER JOIN regpatient d ON(a.noreg=d.regpid) 
              INNER JOIN person c ON(c.pid=d.pid)
              INNER JOIN mst_barang br ON (br.kode_brg=gl.kode_brg)
              LEFT JOIN insurance_firm if ON(if.ifirm_id=d.ifirm_id)
          WHERE a.kode_trans={$kode_trans} AND gl.gttid=10 AND gl.kode_brg IS NOT NULL AND gl.kode_gk IS NOT NULL AND gl.vol IS NOT NULL 
              AND gl.reff_date IS NOT NULL AND gl.kode_satuan IS NOT NULL
          GROUP BY  b.signa,b.kode_trans_d, gl.subid, a.nama_pasien, c.addr_str1, a.tanggal, a.dr_luar, a.no_resep, a.norm, d.no_reg,
              d.current_dept_nr,d.regpid,d.current_bed_nr,b.nama_barang, br.nama_brg, gl.kode_satuan, b.jumlah, br.nama_brg, gl.kode_brg,if.ifirm_name,c.pid,a.notlp, a.tanggal
              ,(CASE WHEN d.pid=0 THEN age(d.lahir_bebas) ELSE age(c.date_birth) END), b.is_dijamin
          ORDER BY b.kode_trans_d, gl.subid DESC";
                
        $rs = $base->dbQuery($sql);

        $nama_pasien = $rs->fields['nama_pasien'];

        $total =  $total_jamin = $total_tunai = 0; 
        while(!$rs->EOF)
        {     
            
            if($rs->fields['subid']=='') {
                $total = $total +$rs->fields['subtotal'];
        if ($rs->fields['is_dijamin'] == 't' ) {
          $total_jamin += $rs->fields['subtotal'];
        } else {
          $total_tunai += $rs->fields['subtotal'];
        }
      }            

            $rs->movenext();
        }

        $terbilang = $base->money2string($total,$_SESSION['language']);


    $this->info_rs($base,$tpl);

    $vcompanycity = $base->dbgetone("SELECT data FROM configs WHERE confname = 'city' ");

    $vlogin = $base->dbgetone("SELECT data FROM configs WHERE confname = 'nama_01' ");

    $tpl->Assign(array(

      'NAMA'        => $this->get_var('pembayar', $nama_pasien),

      'BAYAR'       => $this->get_var('jumlah') ? $this->get_var('jumlah') : number_format($total,0,',','.'),

      'VTERBILANG'    => $this->get_var('terbilang') ? $this->get_var('terbilang') : $terbilang,

      'TEXT_BAYAR'    => $this->get_var('notes'),

      'VNOW'              => date('d-m-Y H:i:s'),

      'DATE'        => $dp->dbtstamp2string(date('Y-m-d')),

      'VCITY'       => $vcompanycity,

      'VLOGIN'      => $vlogin,

      'VKODE'       => $kode_trans,

      'SID'       => MYSID,

      'Sudah terima dari' => $base->getLang('Sudah terima dari'),

      'Pasien'      => $base->getLang('Nama Pasien'),

      'DitanggungOleh'  => $base->getLang('Ditanggung Oleh'),

      'Jumlah'      => $base->getLang('Jumlah'),

      'Banyaknya uang'  => $base->getLang('Terbilang'),

      'Untuk pembayaran'  => $base->getLang('Untuk pembayaran'),

      'Cetak'       => $base->getLang('Cetak'),

      'Tutup'       => $base->getLang('Tutup'),

    ));

    $this->tpl = $tpl;

  }

  function sub_searchObatPengganti($base)
  {
	  //if($this->S['userdata']->pid == 1) $base->db->debug = true;
	  $kode_brg = $this->get_var('q');
    $kode_gk  = $this->get_var('kode_gk');
    $regpid = $this->get_var('regpid');

    $ifirm = $this->get_firm_id_by_reg($base, $regpid);

    $firm_bpjs           = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs'");
    $ifirm_bpjstk        = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjstk'");
    $ifirm_obat_bpjs     = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_obat_bpjs'");
    $ifirm_obat_penjamin = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_obat_penjamin'");

    $arr_bpjs     = explode(',', $ifirm_obat_bpjs);
    $arr_bpjstk   = explode(',', $ifirm_bpjstk);
    $arr_penjamin = explode(',', $ifirm_obat_penjamin);

    $addCond = '';
    $jenisPasien = " AND c.p_umum IS TRUE";

    if ($ifirm) {
      $addCond .= " AND (jenis_penjamin IS NULL OR jenis_penjamin = 'umum' OR jenis_penjamin = '')";

      if (in_array($ifirm, $arr_bpjs)) {
        $jenisPasien = " AND c.p_bpjs IS TRUE";
      }elseif (in_array($ifirm, $arr_bpjstk)) {
        $jenisPasien = " AND (c.p_umum IS TRUE AND UPPER(d.lokasi) = 'FORNAS')";
      } elseif (in_array($ifirm, $arr_penjamin)) {
        $jenisPasien = "";
      }
    }

    $addCond .= " AND (c.kel_brg <> 'OBAT' OR (c.kel_brg = 'OBAT' $jenisPasien))";

    $sql = "SELECT a.kode_brg, a.kode_brg || '-' || c.nama_brg as nama_brg
            FROM inventory_daily a
              JOIN barang_satuan b ON (a.kode_brg=b.kode_brg AND a.kode_satuan=b.kode_satuan)
              JOIN mst_barang c ON (c.kode_brg=a.kode_brg)
              LEFT JOIN mst_lokasi d ON c.kode_lokasi = d.kode_lokasi
            WHERE 1 = 1
            AND (
              UPPER(c.kode_brg) LIKE UPPER('%$kode_brg%')
              OR UPPER(c.nama_brg) LIKE UPPER('%$kode_brg%')
              OR (komposisi IS NOT NULL AND komposisi <> '' AND lower(komposisi) LIKE lower('%$kode_brg%'))
            )
            AND a.kode_gk = $kode_gk 
            AND DATE(a.reff_date) > DATE('NOW()')
            AND DATE(a.trans_date) <= DATE('NOW()') AND c.is_logistik = 'f'
            AND c.is_aktif = 't'
            $addCond
            GROUP BY a.kode_brg, c.nama_brg, c.kode_satuan, c.satuan_dosis
            HAVING SUM(a.vol * b.isikecil) <> 0
            ORDER BY c.nama_brg";
    $rs  = $base->dbQuery($sql);

    while(!$rs->EOF)
    {
      echo $rs->fields['nama_brg'].'|'.$rs->fields['kode_brg']."\n";        
      $rs->moveNext();
    }     

    die();
  }

  function sub_cekHarga($base)
  {

    /*
      * fungsi ini hanya akan diakses jika resep bukan OTC
    */

    $regpid   = $this->get_var('regpid');
    $kode_brg = $this->get_var('kode_brg');
    $kode_gk  = $this->get_var('kode_gk');
    $parentId = $this->get_var('parentid');

    if ( !$kode_brg ) die('kode barang kosong!');
    if ( !$regpid ) die('regpid kosong!');

    $fgid = $this->get_patient_fgid($base, $regpid);
    // BG-247618-perbaikan_acuan_tarif_obat/alkes_untuk_kelas_ditempati_dan_titipan[AI] START
    // rawat inap: obat pengganti mengikuti kelas efektif (kelas titipan / bayi ikut kelas ibu), rawat jalan tetap kelas pasien
    $is_inp = $base->dbGetOne("SELECT is_inpatient FROM regpatient WHERE regpid = $regpid");
    if ( $is_inp == 't' )
      $hcid = $this->get_patient_default_hcid($base, $regpid);
    else
      $hcid = $this->get_patient_hcid($base, $regpid);
    // BG-247618-perbaikan_acuan_tarif_obat/alkes_untuk_kelas_ditempati_dan_titipan[AI] END

    $q = "SELECT COALESCE(selling,0) FROM mst_harga_perusahaan 
          WHERE (kode_brg = '$kode_brg' AND fgid = $fgid AND hcid = $hcid)
            AND periode_start <= 'now()' AND selling > 0 AND is_active = 't'
          ORDER BY periode_start DESC
          LIMIT 1";
    $r = $base->dbGetOne($q);

    if ( $r > 0 )
    {
      $firm_id = $this->get_firm_id_by_reg($base, $regpid);

      $periode_date = $this->_get_tanggal_periode_tarif($base, $regpid, 'now()');

      if ( $firm_id )
        $fgid = $base->dbGetOne("SELECT fgid FROM insurance_firm WHERE ifirm_id = $firm_id");
      else
        $fgid = -1;

      $addsql = ",(SELECT selling FROM mst_harga_perusahaan dd 
                   WHERE (dd.kode_brg=a.kode_brg AND dd.fgid = $fgid AND dd.hcid = $hcid) 
                    AND dd.periode_start <= '".$periode_date."' AND selling > 0 AND is_active = 't'
                   ORDER BY dd.periode_start DESC LIMIT 1) AS harga_khusus";

      if( $is_inp == 't' )
      {
        $addsql = ",(SELECT selling FROM mst_harga_perusahaan dd 
                     WHERE (dd.kode_brg=a.kode_brg AND dd.fgid = 1 AND dd.hcid = $hcid) AND dd.periode_start <= '".$periode_date."' 
                      AND selling > 0 AND is_active = 't'
                     ORDER BY dd.periode_start DESC LIMIT 1) AS harga_khusus";
      }

      if( $fgid < 0 || $fgid == '' )
      {
        $fgid = 1;
      }

      $s = "SELECT a.*
              , (SELECT selling FROM mst_harga_perusahaan dd 
                 WHERE (dd.kode_brg=a.kode_brg AND dd.fgid = $fgid AND dd.hcid = $hcid)
                  AND dd.periode_start <= '$periode_date' AND selling > 0 AND is_active = 't'
                 ORDER BY dd.periode_start DESC LIMIT 1) AS harga_std
                $addsql
            FROM
            (
              SELECT a.kode_brg, c.nama_brg, c.kode_satuan, SUM(a.vol * b.isikecil) AS volume_sisa, c.satuan_dosis, MAX(a.reff_date) as reff_date
              FROM inventory_daily a
                JOIN barang_satuan b ON (a.kode_brg = b.kode_brg AND a.kode_satuan = b.kode_satuan)
                JOIN mst_barang c ON (c.kode_brg = a.kode_brg)
              WHERE 1 = 1
                AND c.kode_brg = '$kode_brg' 
                AND a.kode_gk = $kode_gk AND date(a.reff_date) > date('NOW()')
                AND date(a.trans_date) <= date('NOW()') AND c.is_logistik = 'f'
                AND c.is_aktif = 't'
              GROUP BY a.kode_brg, c.nama_brg, c.kode_satuan, c.satuan_dosis
              HAVING SUM(a.vol * b.isikecil) <> 0
              ORDER BY a.kode_brg,c.nama_brg
            ) a";

      $r = $base->dbQuery($s);

      if ( !$r->EOF )
      {
        if( $parentId != '' )
          $list_satuan = ( $r->fields['satuan_dosis'] ) ? $r->fields['kode_satuan'].' '.$r->fields['satuan_dosis'] : $r->fields['kode_satuan'];
        else
          $list_satuan = $r->fields['kode_satuan'];
           
        $satuan = explode(' ',$list_satuan);

        $sat = array();

        for($i=0; $i < count($satuan); $i++)
        {
          $data = explode(':', $satuan[$i]);
          $sat[$data[0]][] = $data[1];
        }
        
        $kode_satuan = json_encode($sat);

        $dt = array(
          'kode_brg'      => $r->fields['kode_brg'],
          'vitem'         => $r->fields['kode_brg'].'-'.$r->fields['nama_brg'],
          'vstok'         => $r->fields['volume_sisa'],
          'sat'           => $r->fields['kode_satuan'],
          'harga'         => $r->fields['harga_std'],
          'harga_prsh'    => $r->fields['harga_khusus'],
          'stok_akhir'    => $r->fields['volume_sisa'],
          'reff_date'     => $r->fields['reff_date'],
          'kode_satuan'   => $r->fields['kode_satuan'],
          'list_satuan'   => $kode_satuan,
        );

        die(json_encode($dt));
      }
      else
      {
        die(json_encode(false));
      }

    }
    else
    {
      die(json_encode(false));
    }
  }

  function sub_chooseddose_reload($base)
  {
    #if($_SESSION['userdata']->pid=='1')$base->db->debug =true;
  $tpl = $base->_get_tpl('transaksi_farmasi_daily_dose_reload.html');
  $tpl->defineDynamicBlock('row');
  $mr    = $this->get_var('mr');
    $type_data   = $this->get_var('type_data'); 
  $no_resep    = $this->get_var('no_resep');
  
    $tpl->assign(array(
          'VTYPE_DATA'=> $type_data,
          'mr'        => $mr
    ));


    $pid = preg_replace("/\D/","",$mr);

    $addsql .= " AND c.pid = ".$pid;

    if($no_resep!='')  $addsql .= " AND LOWER(a.no_resep) = LOWER('".$no_resep."')";

  $sql = "SELECT a.kode_trans,a.nama_pasien,a.tanggal, a.create_time,a.no_resep,c.regpid as noreg,f.class_name,f.room_location,
                e.ph_nr1,c.ifirm_id,e.name_real as dokter,c.no_reg,f.hcid,c.doctor_id as dr_id,c.current_bed_nr as hbid, c.pid,
                g.name_short,c.is_inpatient,a.kode_gk, a.resep_manual, a.type_data, COALESCE(a.jml_iter,1) as jml_iter, COUNT(b.kode_trans) as jml_terresep
        FROM transaksi_daily a
              JOIN regpatient c ON (a.noreg_new=c.no_reg)
              JOIN person e ON (a.kode_dr=e.pid AND is_doctor='t')
              LEFT JOIN vhotel_allbed f ON (c.current_bed_nr = f.hbid)
              LEFT JOIN department g ON (g.did=c.current_bed_nr)
              LEFT JOIN transaksi b ON a.kode_trans = b.kode_trans_daily
        WHERE 1=1 $addsql      
        GROUP BY a.kode_trans,a.nama_pasien,a.tanggal, a.create_time,a.no_resep,c.regpid,f.class_name,f.room_location,
                e.ph_nr1,c.ifirm_id,e.name_real,c.no_reg,f.hcid,c.doctor_id,c.current_bed_nr, c.pid,
                g.name_short,c.is_inpatient,a.kode_gk, a.resep_manual, a.type_data, COALESCE(a.jml_iter,1)
        HAVING COALESCE(a.jml_iter,0) > COUNT(b.kode_trans)
        ORDER BY a.create_time";

       //$this->myprint_r( $sql);

      if(!empty($this->P))  
                $arr=$this->P;
            else if(!empty($this->Q)) 
                $arr=$this->Q;
   
            // add---------------
            $p = new TeraNavbar($base,'row');
            $p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...
            if ($this->get_var('xls') == 'yes')
            {
              $rs = $base->dbquery($sql); //ngga ada paging
            }
            else
            {
              $rs = $p->Execute($sql,($base->kcfg['maxnum']),($base->kcfg['maxnum']));
            }
        
            $l= "";
            $links = $p->getlinks("all","on");
            if(count($links) > 0)
            {
              for ($y = 0; $y < count($links); $y++)
              {
                $l .= $links[$y] ."&nbsp;&nbsp;"; 
              }
              $tpl->assign('PREVNEXT',$l);
            }
            else
            {
              $tpl->assign('PREVNEXT','');
            }
              
      $row = $this->get_var('row',0);
      $no = ($row*$base->kcfg['maxnum']) + 1;
      
            if($rs->EOF) $tpl->assign('row','<tr><td colspan="7">'.$base->getLang('Tidak ada data').'</td></tr>');     
            
            while(!$rs->EOF)
            {
        $ada = 'iya';
                
        if($rs->fields['is_inpatient']=='t') {
          $sqd = "SELECT class_name || ' ' || bed_prefix FROM vhotel_bed WHERE hbid=".$rs->fields['hbid'];
          $vdept = $base->dbGetOne($sqd);
          $asal = $base->getLang('Rawat Inap');
          $gudang = $base->dbGetOne("SELECT setup_value FROM global_setup WHERE setup_name='gudang_ip'");
        } else {
          $vdept = $rs->fields['name_short'];
          $asal = $base->getLang('Rawat Jalan');
          $gudang = $base->dbGetOne("SELECT setup_value FROM global_setup WHERE setup_name='gudang_op'");
        }
        
        if($rs->fields['ifirm_id']==0 || $rs->fields['ifirm_id']=='')
        { 
          $tipe = 'PASIEN UMUM';
          $ifirm_name = '';
        }
        else 
        {
          $tipe = 'PASIEN PERUSAHAAN';
          $ifirm_name = $this->get_firm_name($base,$rs->fields['ifirm_id']);
        }
        $dr_luar = $this->_get_doctor_name($base, $rs->fields['dr_id']);
        
                $fungsi  ='<img src="images/acknowledge.png" title="Acknowledge Recipe" onclick="acknowledge('.$rs->fields['kode_trans'].',\''.$rs->fields['no_resep'].'\',\''.$rs->fields['type_data'].'\');" style="cursor:pointer;" />';
                $fungsi .='<img src="images/print16x16_green.png" title="Print Nota Resep" onclick="print_nota_resep('.$rs->fields['kode_trans'].');" style="cursor:pointer;" />';
                $fungsi .='<img src="images/icon/printButton.png" title="Print Copy Resep" onclick="print_copy_resep('.$rs->fields['kode_trans'].');" style="cursor:pointer;" />';
        //$fungsi .='<img src="images/icon/documents.gif" title="Free Text Copy Resep" onclick="free_text_copy_resep('.$rs->fields['kode_trans'].');" style="cursor:pointer;" /> &nbsp;';
        $tpl->assignDynamic('row', array(
          'selected'    => $no==1?' selected="1"' : '',
          'vno'     => $no++,
          'vtgl'        => date("d-m-Y H:i:s",strtotime($rs->fields['create_time'])),
          'vnoresep'    => $rs->fields['no_resep'],
          'vsisaiter'   => $rs->fields['jml_iter'] - $rs->fields['jml_terresep'],
          'viter'       => $rs->fields['jml_terresep']."/".$rs->fields['jml_iter'],
          'vnorm'     => $this->get_medical_record_id($rs->fields['pid']),
          'vno_reg'   => $rs->fields['no_reg'],
          'vnamapasien' => $rs->fields['nama_pasien'],
          'vdokter'     => $rs->fields['dokter'],
          'vkelas'      => $rs->fields['class_name'],
          'vkamar'      => $rs->fields['room_location'],
          'vstatus'     => $rs->fields['status'],
          'vno_telp'      => $rs->fields['ph_nr1'],
          'vasal'       => $asal,
            'vtipe'       => $tipe,
          'vdept'       => $vdept,
          'vpenjamin'     => $ifirm_name,
          'vdr_id'      => $rs->fields['dr_id'],
          'vdr_luar'      => $dr_luar,
          'vregpid'     => $rs->fields['noreg'],
          'vfirmid'     => $rs->fields['ifirm_id'],
          'vhcid'         => $rs->fields['hcid'],
          'vkode_trans'   => $rs->fields['kode_trans'],
          //'vstatus' => $rs->fields['status'],
          'vsigna'      => $rs->fields['signa'],
          
          'vdosis'      => $rs->fields['dosis'],
          'vgudang'     => $gudang,
          'vkode_gk'      => $rs->fields['kode_gk'],
                    'VRESEP_ELEKRONIK' => htmlentities($rs->fields['resep_manual']),
                    'VFUNGSI'       => $fungsi
        ));
        
        $tpl->parseConcatDynamic('row');
        $rs->moveNext();
             }
               
        
  
  //$r = explode('-',$rid);
  //$new_rid = "$r[0]-$r[1]"; 
  //$rid = $new_rid.'-'.($r[2]+1);  
    
    $tpl->assign(array(
      'title'   =>  ($type_data=='2')?$base->getLang('Rawat Jalan'):$base->getLang('Rawat Inap'),
      'PERIODE' => $base->getLang('<u>P</u>eriode Tanggal'),
      'NOREK' => $base->getLang('No. <u>R</u>ekam'),
      'NMDOKTER'  => $base->getLang('Na<u>m</u>a Dokter'),
      'NMPASIEN'  => $base->getLang('Nama Pa<u>s</u>ien'),
      'NORES' => $base->getLang('<u>N</u>o. Resep Elektronik'),
      'Cari Item'   =>  $base->getLang('Cari Item'),
      'RACIKAN'   =>  $base->getLang('RACIKAN'),
      'CARI'      =>  $base->getLang('CARI'),     
      'Nama Item'     =>  $base->getLang('Nama Item'),
      'Stok Available'  =>  $base->getLang('Stok Available'),
      'Jumlah'    =>  $base->getLang('Jumlah'),
      'Satuan'    =>  $base->getLang('Satuan'),
      'Harga'     =>  $base->getLang('Harga'),
      'Disc'      =>  $base->getLang('Disc'),
      'Tuslah/Embalase' =>  $base->getLang('Tuslah/Embalase'),
      'Signa'     =>  $base->getLang('Signa'),
      'Signa Tambahan'  =>  $base->getLang('Signa Tambahan'),
      'Dosis'     =>  $base->getLang('Dosis'),
      'Peringatan'  =>  $base->getLang('Peringatan'),
      'Jaminan'   =>  $base->getLang('Jaminan'),
      'Karakter minimal 3 huruf'  =>  $base->getLang('Karakter minimal 3 huruf'),   
      'mod'     =>  $this->get_var('mod'),
      'cmd'     =>  $this->get_var('cmd'),
      'vnama_item'  =>  $nama_item,
      'vnama_racikan' =>  $nama_racikan,
      'ada'     =>  $ada,
      'rid'     =>  $rid,
      'asal'      =>  $asal,
      'jamin'     =>  $jamin,   
      'racik'     =>  $racik,
      'parentid'  => $parentId,
      'sid'     =>  MYSID,
      'SID'     =>  MYSID,
      'tuslah' => $tuslah,
      'dept' => $dept,
      'Departemen' => $base->getLang('Departemen'),
      'mode' => $this->get_var('mode'),
      'STOP' => $base->getLang('Stop'),
      'TODAY' => $base->getLang('Sudah Untuk Hari Ini'),
      'FINISH' => $base->getLang('Selesai'),
      'Ke Daftar Pasien' => $base->getLang('Ke Daftar Pasien'),
      'Ke Daftar Obat' => $base->getLang('Ke Daftar Obat'),
      'vstart_date' => $start_date,
      'vend_date' => $end_date,
      'vnorek' => $norek,
      'vnama_dokter' => $nama_dr,
      'vnama_pasien' => $nama_pasien,
      'vno_resep' => $no_resep,
    ));
  
    $this->tpl = $tpl;
  } 

  function sub_chooseddose_reload_20210211($base)
  {
    #if($_SESSION['userdata']->pid=='1')$base->db->debug =true;
  $tpl = $base->_get_tpl('transaksi_farmasi_daily_dose_reload.html');
  $tpl->defineDynamicBlock('row');
  $no_resep    = $this->get_var('no_resep');
    $type_data   = $this->get_var('type_data'); 
  
    $tpl->assign(array(
          'VTYPE_DATA'=> $type_data
    ));
    
    
    
    
    if($no_resep!='')
    {
      $addsql .= " AND a.no_resep LIKE '%$no_resep%'";
    }
    else
    {$addsql .= " AND 1=2 ";}
        
  /*  $tview   = $this->get_var('tview','t');
    if($tview=='f')
    {
            $addsql .= " AND a.is_done='f' AND a.is_draft='f' AND a.type_data='2' AND a.is_acknowledge='f' ";
    }
   if($tview=='t')
    {*/
            $addsql .= " AND a.is_done='t'";
   // }
  //}

  $sql = "SELECT a.kode_trans,a.nama_pasien,a.tanggal, a.create_time,a.no_resep,c.regpid as noreg,f.class_name,f.room_location,
        e.ph_nr1,c.ifirm_id,e.name_real as dokter,c.no_reg,f.hcid,c.doctor_id as dr_id,c.current_bed_nr as hbid, c.pid,
                g.name_short,c.is_inpatient,a.kode_gk, a.resep_manual, a.type_data
        FROM transaksi_daily a
        JOIN regpatient c ON (a.noreg_new=c.no_reg)
        JOIN person e ON (a.kode_dr=e.pid AND is_doctor='t')
        LEFT JOIN vhotel_allbed f ON (c.current_bed_nr = f.hbid)
        LEFT JOIN department g ON (g.did=c.current_bed_nr)
        WHERE 1=1 AND c.is_inpatient <> 't' $addsql       
            AND a.kode_trans IN (SELECT kode_trans
                                                    FROM transaksi_daily_d
                                                    WHERE kode_trans=a.kode_trans AND status <> '2'
                                                        AND banyak > telah_diberi)
        ORDER BY a.create_time";
    //$this->myprint_r( $sql);
      if(!empty($this->P))  
                $arr=$this->P;
            else if(!empty($this->Q)) 
                $arr=$this->Q;
   
            // add---------------
            $p = new TeraNavbar($base,'row');
            $p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...
            if ($this->get_var('xls') == 'yes')
            {
              $rs = $base->dbquery($sql); //ngga ada paging
            }
            else
            {
              $rs = $p->Execute($sql,($base->kcfg['maxnum']),($base->kcfg['maxnum']));
            }
        
            $l= "";
            $links = $p->getlinks("all","on");
            if(count($links) > 0)
            {
              for ($y = 0; $y < count($links); $y++)
              {
                $l .= $links[$y] ."&nbsp;&nbsp;"; 
              }
              $tpl->assign('PREVNEXT',$l);
            }
            else
            {
              $tpl->assign('PREVNEXT','');
            }
              
      $row = $this->get_var('row',0);
      $no = ($row*$base->kcfg['maxnum']) + 1;
      
            if($rs->EOF) $tpl->assign('row','<tr><td colspan="7">'.$base->getLang('Tidak ada data').'</td></tr>');     
            
            while(!$rs->EOF)
            {
        $ada = 'iya';
                
        if($rs->fields['is_inpatient']=='t') {
          $sqd = "SELECT class_name || ' ' || bed_prefix FROM vhotel_bed WHERE hbid=".$rs->fields['hbid'];
          $vdept = $base->dbGetOne($sqd);
          $asal = $base->getLang('Rawat Inap');
          $gudang = $base->dbGetOne("SELECT setup_value FROM global_setup WHERE setup_name='gudang_ip'");
        } else {
          $vdept = $rs->fields['name_short'];
          $asal = $base->getLang('Rawat Jalan');
          $gudang = $base->dbGetOne("SELECT setup_value FROM global_setup WHERE setup_name='gudang_op'");
        }
        
        if($rs->fields['ifirm_id']==0 || $rs->fields['ifirm_id']=='')
        { 
          $tipe = 'PASIEN UMUM';
          $ifirm_name = '';
        }
        else 
        {
          $tipe = 'PASIEN PERUSAHAAN';
          $ifirm_name = $this->get_firm_name($base,$rs->fields['ifirm_id']);
        }
        $dr_luar = $this->_get_doctor_name($base, $rs->fields['dr_id']);
        
                $fungsi  ='<img src="images/acknowledge.png" title="Acknowledge Recipe" onclick="acknowledge('.$rs->fields['kode_trans'].',\''.$rs->fields['no_resep'].'\',\''.$rs->fields['type_data'].'\');" style="cursor:pointer;" />';
                $fungsi .='<img src="images/print16x16_green.png" title="Print Nota Resep" onclick="print_nota_resep('.$rs->fields['kode_trans'].');" style="cursor:pointer;" />';
                $fungsi .='<img src="images/icon/printButton.png" title="Print Copy Resep" onclick="print_copy_resep('.$rs->fields['kode_trans'].');" style="cursor:pointer;" />';
        //$fungsi .='<img src="images/icon/documents.gif" title="Free Text Copy Resep" onclick="free_text_copy_resep('.$rs->fields['kode_trans'].');" style="cursor:pointer;" /> &nbsp;';
        $tpl->assignDynamic('row', array(
          'selected'    => $no==1?' selected="1"' : '',
          'vno'     => $no++,
          'vtgl'        => date("d-m-Y H:i:s",strtotime($rs->fields['create_time'])),
          'vnoresep'    => $rs->fields['no_resep'],
          'vnorm'     => $this->get_medical_record_id($rs->fields['pid']),
          'vno_reg'   => $rs->fields['no_reg'],
          'vnamapasien' => $rs->fields['nama_pasien'],
          'vdokter'     => $rs->fields['dokter'],
          'vkelas'      => $rs->fields['class_name'],
          'vkamar'      => $rs->fields['room_location'],
          'vstatus'     => $rs->fields['status'],
          'vno_telp'      => $rs->fields['ph_nr1'],
          'vasal'       => $asal,
            'vtipe'       => $tipe,
          'vdept'       => $vdept,
          'vpenjamin'     => $ifirm_name,
          'vdr_id'      => $rs->fields['dr_id'],
          'vdr_luar'      => $dr_luar,
          'vregpid'     => $rs->fields['noreg'],
          'vfirmid'     => $rs->fields['ifirm_id'],
          'vhcid'         => $rs->fields['hcid'],
          'vkode_trans'   => $rs->fields['kode_trans'],
          //'vstatus' => $rs->fields['status'],
          'vsigna'      => $rs->fields['signa'],
          
          'vdosis'      => $rs->fields['dosis'],
          'vgudang'     => $gudang,
          'vkode_gk'      => $rs->fields['kode_gk'],
                    'VRESEP_ELEKRONIK' => htmlentities($rs->fields['resep_manual']),
                    'VFUNGSI'       => $fungsi
        ));
        
        $tpl->parseConcatDynamic('row');
        $rs->moveNext();
             }
               
        
  
  //$r = explode('-',$rid);
  //$new_rid = "$r[0]-$r[1]"; 
  //$rid = $new_rid.'-'.($r[2]+1);  
    
    $tpl->assign(array(
      'title'   =>  ($type_data=='2')?$base->getLang('Rawat Jalan'):$base->getLang('Rawat Inap'),
      'PERIODE' => $base->getLang('<u>P</u>eriode Tanggal'),
      'NOREK' => $base->getLang('No. <u>R</u>ekam'),
      'NMDOKTER'  => $base->getLang('Na<u>m</u>a Dokter'),
      'NMPASIEN'  => $base->getLang('Nama Pa<u>s</u>ien'),
      'NORES' => $base->getLang('<u>N</u>o. Resep Elektronik'),
      'Cari Item'   =>  $base->getLang('Cari Item'),
      'RACIKAN'   =>  $base->getLang('RACIKAN'),
      'CARI'      =>  $base->getLang('CARI'),     
      'Nama Item'     =>  $base->getLang('Nama Item'),
      'Stok Available'  =>  $base->getLang('Stok Available'),
      'Jumlah'    =>  $base->getLang('Jumlah'),
      'Satuan'    =>  $base->getLang('Satuan'),
      'Harga'     =>  $base->getLang('Harga'),
      'Disc'      =>  $base->getLang('Disc'),
      'Tuslah/Embalase' =>  $base->getLang('Tuslah/Embalase'),
      'Signa'     =>  $base->getLang('Signa'),
      'Signa Tambahan'  =>  $base->getLang('Signa Tambahan'),
      'Dosis'     =>  $base->getLang('Dosis'),
      'Peringatan'  =>  $base->getLang('Peringatan'),
      'Jaminan'   =>  $base->getLang('Jaminan'),
      'Karakter minimal 3 huruf'  =>  $base->getLang('Karakter minimal 3 huruf'),   
      'mod'     =>  $this->get_var('mod'),
      'cmd'     =>  $this->get_var('cmd'),
      'vnama_item'  =>  $nama_item,
      'vnama_racikan' =>  $nama_racikan,
      'ada'     =>  $ada,
      'rid'     =>  $rid,
      'asal'      =>  $asal,
      'jamin'     =>  $jamin,   
      'racik'     =>  $racik,
      'parentid'  => $parentId,
      'sid'     =>  MYSID,
      'SID'     =>  MYSID,
      'tuslah' => $tuslah,
      'dept' => $dept,
      'Departemen' => $base->getLang('Departemen'),
      'mode' => $this->get_var('mode'),
      'STOP' => $base->getLang('Stop'),
      'TODAY' => $base->getLang('Sudah Untuk Hari Ini'),
      'FINISH' => $base->getLang('Selesai'),
      'Ke Daftar Pasien' => $base->getLang('Ke Daftar Pasien'),
      'Ke Daftar Obat' => $base->getLang('Ke Daftar Obat'),
      'vstart_date' => $start_date,
      'vend_date' => $end_date,
      'vnorek' => $norek,
      'vnama_dokter' => $nama_dr,
      'vnama_pasien' => $nama_pasien,
      'vno_resep' => $no_resep,
    ));
  
    $this->tpl = $tpl;
  } 
  
   function sub_detailDoseReload($base)/*{{{*/
  {
    $no_resep = $this->get_var('no_resep');
    $firm_id = $this->get_var('firm_id');
    $hcid = $this->get_var('hcid');
    
    if($no_resep!="")
    {
      $sql = "SELECT a.kode_trans,a.no_resep,a.asal_pasien,a.norm,b.kode_brg,b.banyak,
                         b.jumlah,b.kode_satuan,b.signa,b.kode_trans_d,b.nama_barang, a.resep_manual,
                 b.duration,b.status,b.waktu_minum,b.waktu_minum_tambahan,b.peringatan
          FROM transaksi_daily a
          LEFT JOIN transaksi_daily_d b ON (a.kode_trans=b.kode_trans)              
          WHERE a.no_resep = '$no_resep' 
          ORDER BY b.kode_trans_d";
      #echo $sql;
      $rs = $base->dbquery($sql);
      $row = $this->get_var('row',0);
      
      $resep_racikan = 0;
      while(!$rs->EOF) 
      {
        if($rs->fields['kode_brg']=='OBT00000') $resep_racikan++;
        $rs->Movenext();
      }
      $rs->MoveFirst();

      $resep_manual = ($rs->fields['resep_manual']=='')?'Tidak ada resep racikan ':$rs->fields['resep_manual'];
      $resep_manual = ($resep_racikan==0)?'Tidak ada resep racikan ': "Ada $resep_racikan resep racikan";
      $result = '<rows>';
      $result .='<row id="1"><cell colspan="5">Resep Racikan :</cell></row>';
      $result .='<row id="2"><cell colspan="5">&lt;pre&gt;'.$resep_manual.'&lt;pre/&gt;</cell></row>';
      $result .='<row id="3"><cell colspan="5">Resep Biasa :</cell></row>';
      $input = '';
      $today = date('Y-m-d');
      $no = 1;
      $id = 4;
      while(!$rs->EOF) 
      {
        $selected = $id==3?' selected="3"' : '';
        $kode_brg = $rs->fields['kode_brg'];
        $vitem = $rs->fields['nama_barang'];
        //$harga = $rs->fields['harga'];
        $qty = @floatval($rs->fields['banyak']);
        $sat = $rs->fields['kode_satuan'];
            $signa = $rs->fields['signa'];
        $waktu_minum=$rs->fields['waktu_minum'];
        $waktu_minum_tambahan=$rs->fields['waktu_minum_tambahan'];
        $peringatan=$rs->fields['peringatan'];
            
        $result .= '<row id="'.$id.'" '.$selected.'>
              <cell>'.$no.'</cell>
              <cell></cell>       
                <cell>'.htmlentities($vitem).'</cell>
                <cell>'.trim($sat).'</cell>
                <cell>'.$qty.'</cell>
                <cell>'.$signa.'</cell>
                <cell>'.$waktu_minum.'</cell>
                <cell>'.$waktu_minum_tambahan.'</cell>
                <cell>'.$peringatan.'</cell>

            </row>';

        # B: detail resep racikan
        if($kode_brg=='OBT00000')
        {
          $sql_puyer = "SELECT a.* FROM transaksi_daily_puyer_d a
                          JOIN transaksi_daily_d b ON (b.kode_trans_d=a.kode_trans_d)
                        WHERE b.kode_trans_d = ".$rs->fields['kode_trans_d']."
                        ORDER BY a.kode_trans_d_pd";
          $rs_puyer = $base->dbQuery($sql_puyer);
          
          $no2 = 1;
          while(!$rs_puyer->EOF) 
          {
            $kode_brg = $rs_puyer->fields['kode_brg'];
            $vitem = $rs_puyer->fields['nama_barang'];
            $qty = @floatval($rs_puyer->fields['banyak']);
            $sat = $rs_puyer->fields['kode_satuan'];
            $signa = $rs_puyer->fields['signa'];
        
            $id++;
            $result .= '<row id="'.$id.'" '.$selected.'>
                <cell type="img">images/tree1.gif</cell>
                <cell >'.$no.'.'.$no2++.'</cell>
                <cell>'.htmlentities($vitem).'</cell>
                <cell>'.trim($sat).'</cell>
                <cell>'.$qty.'</cell>
                <cell>'.$signa.'</cell>
                  </row>';
            $rs_puyer->Movenext();
          }
        } 
        # E: detail resep racikan

        $rs->Movenext();
        $no++; $id++;
      }
      $result .= '</rows>';
    }
    header("Content-Type: text/xml");
    die($result); 
  }/*}}}*/ 

   function sub_detailDoseReload_20210211($base)/*{{{*/
  {
    $no_resep = $this->get_var('no_resep');
    $firm_id = $this->get_var('firm_id');
    $hcid = $this->get_var('hcid');
    
    if($no_resep!="")
    {
      $sql = "SELECT a.kode_trans,a.no_resep,a.asal_pasien,a.norm,b.kode_brg,(b.banyak-b.telah_diberi) as banyak,
                         b.jumlah,b.kode_satuan,b.signa,b.kode_trans_d,b.nama_barang, a.resep_manual,
                 b.duration,b.status,b.waktu_minum,b.waktu_minum_tambahan,b.peringatan
          FROM transaksi_daily a
          LEFT JOIN transaksi_daily_d b ON (a.kode_trans=b.kode_trans)              
          WHERE a.no_resep = '$no_resep'  and (b.banyak-b.telah_diberi) > 0
          ORDER BY b.kode_trans_d";
      #echo $sql;
      $rs = $base->dbquery($sql);
      $row = $this->get_var('row',0);
      
      $resep_racikan = 0;
      while(!$rs->EOF) 
      {
        if($rs->fields['kode_brg']=='OBT00000') $resep_racikan++;
        $rs->Movenext();
      }
      $rs->MoveFirst();

      $resep_manual = ($rs->fields['resep_manual']=='')?'Tidak ada resep racikan ':$rs->fields['resep_manual'];
      $resep_manual = ($resep_racikan==0)?'Tidak ada resep racikan ': "Ada $resep_racikan resep racikan";
      $result = '<rows>';
      $result .='<row id="1"><cell colspan="5">Resep Racikan :</cell></row>';
      $result .='<row id="2"><cell colspan="5">&lt;pre&gt;'.$resep_manual.'&lt;pre/&gt;</cell></row>';
      $result .='<row id="3"><cell colspan="5">Resep Biasa :</cell></row>';
      $input = '';
      $today = date('Y-m-d');
      $no = 1;
      $id = 4;
      while(!$rs->EOF) 
      {
        $selected = $id==3?' selected="3"' : '';
        $kode_brg = $rs->fields['kode_brg'];
        $vitem = $rs->fields['nama_barang'];
        //$harga = $rs->fields['harga'];
        $qty = @floatval($rs->fields['banyak']);
        $sat = $rs->fields['kode_satuan'];
            $signa = $rs->fields['signa'];
        $waktu_minum=$rs->fields['waktu_minum'];
        $waktu_minum_tambahan=$rs->fields['waktu_minum_tambahan'];
        $peringatan=$rs->fields['peringatan'];
            
        $result .= '<row id="'.$id.'" '.$selected.'>
              <cell>'.$no.'</cell>
              <cell></cell>       
                <cell>'.htmlentities($vitem).'</cell>
                <cell>'.trim($sat).'</cell>
                <cell>'.$qty.'</cell>
                <cell>'.$signa.'</cell>
                <cell>'.$waktu_minum.'</cell>
                <cell>'.$waktu_minum_tambahan.'</cell>
                <cell>'.$peringatan.'</cell>

            </row>';

        # B: detail resep racikan
        if($kode_brg=='OBT00000')
        {
          $sql_puyer = "SELECT a.* FROM transaksi_daily_puyer_d a
                          JOIN transaksi_daily_d b ON (b.kode_trans_d=a.kode_trans_d)
                        WHERE b.kode_trans_d = ".$rs->fields['kode_trans_d']."
                        ORDER BY a.kode_trans_d_pd";
          $rs_puyer = $base->dbQuery($sql_puyer);
          
          $no2 = 1;
          while(!$rs_puyer->EOF) 
          {
            $kode_brg = $rs_puyer->fields['kode_brg'];
            $vitem = $rs_puyer->fields['nama_barang'];
            $qty = @floatval($rs_puyer->fields['banyak']);
            $sat = $rs_puyer->fields['kode_satuan'];
            $signa = $rs_puyer->fields['signa'];
        
            $id++;
            $result .= '<row id="'.$id.'" '.$selected.'>
                <cell type="img">images/tree1.gif</cell>
                <cell >'.$no.'.'.$no2++.'</cell>
                <cell>'.htmlentities($vitem).'</cell>
                <cell>'.trim($sat).'</cell>
                <cell>'.$qty.'</cell>
                <cell>'.$signa.'</cell>
                  </row>';
            $rs_puyer->Movenext();
          }
        } 
        # E: detail resep racikan

        $rs->Movenext();
        $no++; $id++;
      }
      $result .= '</rows>';
    }
    header("Content-Type: text/xml");
    die($result); 
  }/*}}}*/ 

    function sub_print_copy_resep_baru ($base) /*{{{*/
  {
    #if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

    $tpl = $base->_get_tpl('print_penjualan_resep.html');

    $tpl->defineDynamicBlock('row');
    $from = $this->get_var('from');
    $kode_trans = $this->get_var('kode_trans');
    if($kode_trans==''){
      die("<script language='javascript'>window.alert('Tidak bisa Print Resep, Print Resep hanya berlaku untuk eResep.');window.close();</script>");
    }

    $tpl->assign(array(
      'TITLE'         => $base->getLang('Resep'),
      'Nama Pasien'   => $base->getLang('Nama Pasien'),
      'Alamat'        => $base->getLang('Alamat'),
      'Tanggal'       => $base->getLang('Tanggal Resep'),
      'Dokter'        => $base->getLang('Dokter'),
      'Nomor Resep'   => $base->getLang('Nomor Resep'),
      'Items'         => $base->getLang('Nama Obat'),
      'Penjamin'      => $base->getLang('Penjamin'),
      'ONLYCOPY'    => 'none',
      'USER_FARMASI'  => $base->dbGetOne("SELECT name_real FROM person WHERE pid = ".$this->S['userdata']->pid),
      'vraknone'    => 'none',
      'Cara'        => 'Aturan Pakai',
      'VTTD'      => '&nbsp;',
      'VFROM_RES'   => 'none',
    ));

    $this->info_rs($base, $tpl);

    #Ridwan - Optimalisasi 25 Agustus 2026
    $sql_header_resep = "SELECT * FROM transaksi_daily WHERE kode_trans = $kode_trans";
    $rs_header_resep = $base->dbQuery($sql_header_resep);	
    $regpidnya = $rs_header_resep->fields['noreg'];

    $sql = "SELECT (CASE WHEN d.current_dept_nr = 57 THEN
            'INSTALASI FARMASI'
          ELSE
              dp.name_formal
            END) AS current_dept_nr, d.regpid, d.current_bed_nr, b.signa, a.nama_pasien, c.addr_str1 AS alamat,
            cd.name_real AS dr_luar, a.no_resep, a.norm, d.no_reg, c.pid,
            b.jumlah AS subtotal, br.nama_brg, b.kode_trans_d, if.ifirm_name, a.notlp, a.tanggal,
            AGE(CASE WHEN d.pid = 0 THEN d.lahir_bebas ELSE c.date_birth END) AS usia, b.is_dijamin,
            (CASE WHEN d.pid = 0 THEN d.lahir_bebas ELSE c.date_birth END) AS tgl_lahir, a.kode_gk, d.is_inpatient,
            b.kode_brg, b.kode_satuan,
            (CASE WHEN b.kode_brg = 'OBT00000' THEN b.nama_barang ELSE br.nama_brg END) AS nama_barang, b.banyak 
    	    ,x.sip,d.doctor_id
	    ,xx.class_name||' / '||xx.room_prefix||' / '||xx.bed_nr AS kelas
   	    ,pa.data AS alergi
    	    ,pvs.weight AS bb
	    ,pvs.height AS tb
      	    ,(CASE WHEN b.is_tipe_udd IS TRUE AND b.jumlah_udd > 0  THEN 'RESEP HARIAN' ELSE 'RESEP PULANG' END) as tipe_resep
   	    ,(CASE WHEN d.current_bed_nr IS NULL THEN '-' ELSE xx.room_location END) AS lokasi
        FROM transaksi_daily a
        INNER JOIN emp x ON x.pid = a.kode_dr
        INNER JOIN transaksi_daily_d b ON b.kode_trans = a.kode_trans
        INNER JOIN regpatient d ON d.regpid = a.noreg
        INNER JOIN person c ON c.pid = d.pid
	INNER JOIN mst_barang br ON br.kode_brg = b.kode_brg
	LEFT JOIN vhotel_allbed xx ON xx.hbid = d.current_bed_nr
	LEFT JOIN insurance_firm if ON if.ifirm_id = d.ifirm_id
	LEFT JOIN person cd ON a.kode_dr = cd.pid
	INNER JOIN department dp ON d.current_dept_nr = dp.did
	-- ambil alergi terakhir
	LEFT JOIN (
    		SELECT DISTINCT ON (regpid) regpid, data
    		FROM patient_alergi
		WHERE regpid = '".$regpidnya."'
		ORDER BY regpid, palid DESC
	) pa ON pa.regpid = d.regpid
	-- ambil vital sign terakhir (bb & tb)
	LEFT JOIN (
	    	SELECT DISTINCT ON (regpid) regpid, weight, height
		FROM patient_vital_signs
		WHERE regpid = '".$regpidnya."'
    		ORDER BY regpid, pvsid DESC
	) pvs ON pvs.regpid = d.regpid
        WHERE a.kode_trans = $kode_trans
        ORDER BY b.kode_trans_d";
    $rs = $base->dbQuery($sql);

    if ($rs->EOF)
      $tpl->assign('row', '<tr><td colspan="3">'.$base->getLang('Data tidak ditemukan').'</td></tr>');

    if ($rs->fields['is_inpatient'] == 't') $asl = 'ip';
    elseif ($rs->fields['pid'] == 0) $asl = 'otc';
    else $asl = 'op';

    $usia = str_replace('years', 'thn', str_replace('mons', 'bln', str_replace('days', 'hr', $rs->fields['usia'])));
    $usia = str_replace('year', 'thn', str_replace('mon', 'bln', str_replace('day', 'hr', $usia)));

    $jam_resep = date('H:i:s', strtotime($rs->fields['tanggal']));
    $jam_resep = $jam_resep == '00:00:00' ? '' : '&nbsp;&nbsp;&nbsp;Jam : '.$jam_resep;

    $tpl->assign(array(
      'VNORM'                => $this->get_medical_record_id($rs->fields['pid']),
      'VREG'                 => $rs->fields['no_reg'],
      'VNAMA_PASIEN'         => $rs->fields['nama_pasien'],
      'VALAMAT'              => $rs->fields['alamat'],
      'VTGL'                 => date('d-M-Y', strtotime($rs->fields['tanggal'])).$jam_resep,
      'VTG'                  => date('Y-m-d',strtotime($rs->fields['tanggal'])),
      'VKODE_TRANS'          => $kode_trans,
      'VKODE_GK'             => $rs->fields['kode_gk'],
      'VASL'                 => $asl,
      //      'VDOKTER'              => $rs->fields['dr_luar'],
      'VDOKTER' => $this->_get_doctor_name($base,$rs->fields['doctor_id']),
      'VSIP'                 => $rs->fields['sip'] ? $rs->fields['sip'] : '-',
      'VNO_RESEP'            => $rs->fields['no_resep'],
//      'POLYNAME'             => $rs->fields['current_dept_nr'],
  'POLYNAME'             => $asl=='ip' ? $rs->fields['kode_trans_d']=='' ? $rs->fields['current_dept_nr'] : $rs->fields['current_dept_nr'].' - '.$rs->fields['tipe_resep'] : $rs->fields['current_dept_nr'],
      'VNO_TELP'             => $rs->fields['notlp'],
      'VPENJAMIN'            => ($rs->fields['ifirm_name'] == '')? 'PRIBADI' : $rs->fields['ifirm_name'] ,
      //      'VUMUR'                => date('d-m-Y', strtotime($rs->fields['tgl_lahir'])).' / '.$usia,
      'VUMUR'                => date('d-m-Y', strtotime($rs->fields['tgl_lahir'])).' / '.$usia.' / '.$rs->fields['bb'].' Kg / '.$rs->fields['tb'],
      'VALERGI'         => $rs->fields['alergi'],
      'VBB'        => $rs->fields['bb'],
      'RUANG'                => $asl=='ip' ? $rs->fields['kelas'] : $rs->fields['lokasi'],
    ));

    $total = $total_jamin = $total_tunai = 0;
    while (!$rs->EOF)
    {
      $detail_racikan = false;
      $kode_trans_d = $rs->fields['kode_trans_d'];
      $nma_item = 'R/ '.$rs->fields['nama_barang'];

      if ($rs->fields['kode_brg'] == 'OBT00000')
      {
        $sqldr = "SELECT b.nama_brg, a.banyak, a.kode_satuan
            FROM transaksi_daily_puyer_d a
            INNER JOIN mst_barang b ON b.kode_brg = a.kode_brg
            WHERE kode_trans_d = $kode_trans_d
            ORDER BY a.kode_trans";
        $rsdr = $base->dbQuery($sqldr);

        $detail_racikan = true;
      }

      $tpl->assignDynamic('row', array(
        'VNAMA_ITEM'      => $nma_item,
        'VQTY'            => floatval($rs->fields['banyak']).' '.$rs->fields['kode_satuan'],
        'SIGNA'           => $rs->fields['signa'],
        'VSUBTOTAL'       => number_format($rs->fields['subtotal'], 0, ',', '.'),
        'obat_yg_diganti' => '',
        'vraknone1'     => 'none',
      ));

      $tpl->parseConcatDynamic('row');

      if ($detail_racikan)
      {
        while (!$rsdr->EOF)
        {
          $tpl->assignDynamic('row', array(
            'VNAMA_ITEM'      => '<img border="0" style="border: medium none;" src="images/tree1.gif">'.$rsdr->fields['nama_brg'],
            'VQTY'            => floatval($rsdr->fields['banyak']).' '.$rsdr->fields['kode_satuan'],
            'SIGNA'           => '',
            'VSUBTOTAL'       => '',
            'obat_yg_diganti' => '',
            'vraknone1'     => 'none',
          ));

          $tpl->parseConcatDynamic('row');
          $rsdr->MoveNext();
        }
      }

      $total = $total + $rs->fields['subtotal'];

      if ($rs->fields['is_dijamin'] == 't') $total_jamin += $rs->fields['subtotal'];
      else $total_tunai += $rs->fields['subtotal'];

      $rs->MoveNext();
    }

    // B: rounding total wajib bayar
    $nom_round = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'nom_round'");
    if ($nom_round != '' && $nom_round > 0)
    {
      $totround = $total_tunai % $nom_round;

      if ($totround != 0) $totround = $nom_round - $totround;

      $total_tunai_bulat = $total_tunai + $totround;
    }
    // E: rounding total wajib bayar

    srand(time());
    $rnd = rand(0, 1000);

    $tpl->assign(array(
      'RND'           => $rnd,
      'VTOTAL'              => number_format($total, 0, ',', '.'),
      'VTOTAL_JAMIN'        => number_format($total_jamin, 0, ',', '.'),
      'VTOTAL_TUNAI'        => number_format($total_tunai, 0, ',', '.'),
      'VTOTAL_TUNAI_BULAT'  => number_format($total_tunai_bulat, 0, ',', '.'),
      'SID'           => MYSID,
    ));

    $this->tpl = $tpl;
  } /*}}}*/
  
  function sub_print_copy_resep_new($base) /*{{{*/
  {

//    if($_SESSION['userdata']->pid=='1')$base->db->debug =true;
    $tpl = $base->_get_tpl('print_penjualan_resep.html');
    
    $tpl->defineDynamicBlock('row');
    $from = $this->get_var('from');
    
    $kode_trans = $this->get_var('kode_trans');
    $tpl->assign(array(
      'TITLE'       => ($from == 'copy') ? $base->getLang('Copy Resep'): $base->getLang('Penjualan Resep'),
      'Nama Pasien' => $base->getLang('Nama Paisen'),
      'Alamat'      => $base->getLang('Alamat'),
      'Tanggal'     => $base->getLang('Tanggal'),
      'Dokter'      => $base->getLang('Dokter'),
      'Nomor Resep' => $base->getLang('Nomor Resep'),
      'Items'       => $base->getLang('Items'),
      'Penjamin'    => $base->getLang('Penjamin'),
      'ONLYCOPY'=> $from=='copy' ? 'none' : '',
    ));
    
      $this->info_rs($base,$tpl);
      $sqloldddd = "SELECT --(SELECT aa.name_formal from department aa where aa.did=d.current_dept_nr) as current_dept_nr, 
                (CASE WHEN d.current_dept_nr=57 THEN 'INSTALASI FARMASI' ELSE (SELECT aa.name_formal from department aa where aa.did=d.current_dept_nr) END) as current_dept_nr,
                (CASE WHEN d.current_bed_nr IS NULL 
                    THEN '-' 
                      ELSE 
                         ( select xx.room_location from vhotel_allbed xx where xx.hbid = d.current_bed_nr)
                      END
                ) AS lokasi,
                d.regpid,d.current_bed_nr,b.signa,a.nama_pasien, c.addr_str1 AS alamat, a.dr_luar, a.no_resep, a.norm, d.no_reg,c.pid,
                gl.kode_satuan, b.jumlah  AS subtotal, br.nama_brg, b.kode_trans_d, gl.subid,
                (CASE WHEN gl.kode_brg='OBT00000' THEN b.nama_barang ELSE br.nama_brg END) AS nama_barang,
                CASE WHEN gl.kode_brg='OBT00000' THEN MAX(b.banyak) ELSE SUM(abs(gl.vol)) END AS qty, if.ifirm_name,a.notlp, a.tanggal 
                ,(CASE WHEN d.pid=0 THEN age(d.lahir_bebas) ELSE age(c.date_birth) END) as usia, b.is_dijamin,
                (CASE WHEN d.pid=0 THEN d.lahir_bebas ELSE c.date_birth END) as tgl_lahir, a.kode_gk, gl.gltid
                , d.is_inpatient,a.kode_trans_daily,gl.kode_brg
            FROM transaksi a
                INNER JOIN transaksi_d b ON(a.kode_trans=b.kode_trans)
                INNER JOIN gl_trans glt on (a.no_resep = glt.reff_code)
                INNER JOIN gl_transdetail gl ON(gl.gltid=glt.gltid AND gl.kode_brg = b.kode_brg)
                INNER JOIN regpatient d ON(a.noreg=d.regpid) 
                INNER JOIN person c ON(c.pid=d.pid)
                INNER JOIN mst_barang br ON (br.kode_brg=gl.kode_brg)
                LEFT JOIN insurance_firm if ON(if.ifirm_id=d.ifirm_id)
            WHERE a.kode_trans={$kode_trans} AND gl.gttid=10 AND gl.kode_brg IS NOT NULL AND gl.kode_gk IS NOT NULL AND gl.vol IS NOT NULL 
                AND gl.reff_date IS NOT NULL AND gl.kode_satuan IS NOT NULL
            GROUP BY  b.signa,b.kode_trans_d, gl.subid, a.nama_pasien, c.addr_str1, a.tanggal, a.dr_luar, a.no_resep, a.norm, d.no_reg,
                d.current_dept_nr,d.regpid,d.current_bed_nr,b.nama_barang, br.nama_brg, gl.kode_satuan, b.jumlah, 
                br.nama_brg, gl.kode_brg,if.ifirm_name,c.pid,a.notlp,a.tanggal
                ,(CASE WHEN d.pid=0 THEN age(d.lahir_bebas) ELSE age(c.date_birth) END), b.is_dijamin, a.kode_gk, gl.gltid, d.is_inpatient,a.kode_trans_daily
            ORDER BY b.kode_trans_d, gl.subid DESC";
                
        
      $sql = "SELECT d.pid, a.kode_dr, a.tanggal, a.nama_pasien, a.resep_manual, a.no_resep,
                       c.nama_brg as nama_barang, b.kode_satuan, (b.banyak ) as qty , b.signa, sg.sdesc AS signa_tambahan, d.no_reg,
                       d.alamat_bebas,EXTRACT(year from AGE(NOW(), ps.date_birth)) as usia, a.kode_dr
             ,ps.addr_str1 AS alamat,ps.date_birth as tgl_lahir
            , (CASE WHEN d.current_dept_nr=57 THEN 'INSTALASI FARMASI' ELSE (SELECT aa.name_formal from department aa where aa.did=d.current_dept_nr) END) as current_dept_nr,
                (CASE WHEN d.current_bed_nr IS NULL 
                    THEN '-' 
                      ELSE 
                         ( select xx.room_location from vhotel_allbed xx where xx.hbid = d.current_bed_nr)
                      END
                ) AS lokasi
                ,ps.ph_nr1 as notlp
                ,pd.name_real as dr_luar
            FROM transaksi_daily a
            LEFT JOIN transaksi_daily_d b ON(a.kode_trans=b.kode_trans)
            LEFT JOIN mst_barang c ON (b.kode_brg=c.kode_brg)
            INNER JOIN regpatient d ON (a.noreg=d.regpid) 
            INNER JOIN person ps ON(ps.pid=d.pid)
            INNER JOIN (select * from person where pid < 0) pd ON(pd.pid=a.kode_dr)
            LEFT JOIN signa sg ON(sg.scode=b.signa_tambahan)
            WHERE a.kode_trans=".$kode_trans;
        
        $rs = $base->dbQuery($sql);
        $nores=$koderesep=$rs->fields['no_resep'];
    
    
    if($rs->EOF)
      $tpl->assign('row','<tr><td colspan="3">'.$base->getLang('Data tidak ditemukan').'</td></tr>');

    if($rs->fields['is_inpatient']=='t') 
      $asl = 'ip';
    else if($rs->fields['pid']==0) 
      $asl = 'otc';
    else
      $asl = 'op';
        
    $usia = str_replace('years','thn', str_replace('mons', 'bln', str_replace('days','hr',$rs->fields['usia'])));//cv
    $usia = str_replace('year','thn', str_replace('mon', 'bln', str_replace('day','hr',$usia)));//cv
    $tpl->assign(array(
      'VNORM'                => $this->get_medical_record_id($rs->fields['pid']),
      'VREG'                 => $rs->fields['no_reg'],
      'VNAMA_PASIEN'         => $rs->fields['nama_pasien'],
      'VALAMAT'              => $rs->fields['alamat'],
      'VTGL'                 => date('d-M-Y H:i:s', strtotime($rs->fields['tanggal'])),
      'VTG'                  => date('Y-m-d',strtotime($rs->fields['tanggal'])),
      'VKODE_TRANS'          => $kode_trans,
      'VGLTID'               => $rs->fields['gltid'],
      'VKODE_GK'             => $rs->fields['kode_gk'],
      'VASL'                 => $asl,
      'VDOKTER'              => $rs->fields['dr_luar'],
      'VNO_RESEP'            => $nores,//$rs->fields['no_resep'],
      'POLYNAME'             => $rs->fields['current_dept_nr'],
      'VNO_TELP'             => $rs->fields['notlp'],
      'VPENJAMIN'            => $rs->fields['ifirm_name'],
      'RUANG'                => $rs->fields['lokasi'],
      
      'VUMUR'                => $usia.' / '.date('d-m-Y', strtotime($rs->fields['tgl_lahir'])),
    ));
        
    $total =  $total_jamin = $total_tunai = 0; 
    $kode_trans_daily=0;
    while(!$rs->EOF)
    {
      $nma_item = ($rs->fields['subid']!='')?'<img border="0" style="border: medium none;" src="images/tree1.gif" title=""> '.$rs->fields['nama_barang']:$rs->fields['nama_barang'];      
      $nma_item = ($rs->fields['is_dijamin'] == 't' ) ? "<b>$nma_item **</b>" : $nma_item;
      
        $sisa=$rs->fields['qty']*1;
        $tpl->assignDynamic('row',array(
        'VNAMA_ITEM'  => $nma_item,
        'VQTY'        => $sisa.' '.$rs->fields['kode_satuan'],//// $rs->fields['qty']
        'SIGNA'       => ($rs->fields['subid']=='')? $rs->fields['signa']:'' ,//edit icep
        'VSUBTOTAL'   => ($rs->fields['subid']!='')?"":number_format($rs->fields['subtotal'],0,',','.')
        ));
            
      
      
      $tpl->parseConcatDynamic('row');
      $rs->movenext();
    }
    
    //B: rounding total wajib bayar
    $nom_round = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='nom_round'");
    if($nom_round !='' && $nom_round > 0){
      $totround = $total_tunai % $nom_round;
      if($totround!=0) $totround = $nom_round - $totround;
      $total_tunai_bulat = $total_tunai+$totround;
    }
    //E: rounding total wajib bayar
      
      srand(time());
      $rnd = rand(0,1000);
      
    $tpl->assign(array(
      'SID' => MYSID,
      'RND' => $rnd,
      'MBID' =>$koderesep,//$kode_trans,
      'VTOTAL'             => number_format($total,0,',','.'),
      'VTOTAL_JAMIN'       => number_format($total_jamin,0,',','.'),
      'VTOTAL_TUNAI'       => number_format($total_tunai,0,',','.'),
      'VTOTAL_TUNAI_BULAT' => number_format($total_tunai_bulat,0,',','.'),
    ));
    $this->tpl = $tpl;
  }/*}}}*/

  function sub_update_trans_daily_notes($base)
  {
    $kode         = $this->get_var('kode');
    $notes        = $this->get_var('notes');
    $kode_brg     = $this->get_var('kode_brg','');
    $old_kode_brg = $this->get_var('old_kode_brg');

    $q = "UPDATE transaksi_daily_d 
          SET notes = '$notes', kode_brg_ganti = '$kode_brg' 
          WHERE kode_trans = $kode 
            AND ((CASE WHEN kode_brg_ganti <> '' THEN kode_brg_ganti ELSE kode_brg END) = '$old_kode_brg')";
    $r = $base->dbQuery($q);

    if ( $r )
      die(json_encode(true));
    else
      die(json_encode(false));
  }

  function _get_next_po_ruang_detail($kode_po,$i)
    {
        if ($i <10){$nomor=$kode_po.'-000'.$i;}
        elseif ($i <100){$nomor=$kode_po.'-00'.$i;}
        elseif ($i <1000){$nomor=$kode_po.'-0'.$i;}
        else {$nomor=$kode_po.'-'.$i;}
        return $nomor;
    }

  function sub_get_satuan_pakai($base)
  {
    #$base->db->debug = true;
    $q = $this->get_var('q');
    $kode_brg = $this->get_Var('kode_brg');
    $satuan = $this->get_Var('satuan');

    $satuan_list = $base->dbGetOne("SELECT (CASE WHEN satuan_dosis NOTNULL THEN 
                                              UPPER(satuan_dosis) ||','|| UPPER(kode_satuan) ||','|| (SELECT data FROM configs_rs WHERE confname = 'satuan_obat_resep_elektronik')
                                            ELSE
                                              UPPER(kode_satuan) ||','|| (SELECT data FROM configs_rs WHERE confname = 'satuan_obat_resep_elektronik')
                                            END)
                                    FROM mst_barang
                                    WHERE kode_brg = '$kode_brg'
                                    AND (CASE WHEN satuan_dosis NOTNULL THEN lower(satuan_dosis) <> lower(kode_satuan) ELSE TRUE END)");

    $cbsatuan = '';

    if ( $satuan_list ) {
      $q = "SELECT field
            FROM ( SELECT unnest(string_to_array('$satuan_list',',')) as field ) as x
            WHERE x.field LIKE '$q%'";
      $r = $base->dbQuery($q);

      $cbsatuan = $r->getMenu2('satuan_pakai_select', $satuan, true,false,0, 'id="satuan_pakai_select" style="width:100px;"');
    }

    echo $cbsatuan;
    die;
  }


  

	function _printEtiketPdf($base, $data,$header)
  {
    require('code128.php');
    $data = unserialize($data);
    $pdf  = new PDF_Code128('P', 'mm', array(80,50));

    foreach ($data as $key => $val)
    {
      for ( $i = 0; $i < count($val['tipe']); $i++ )
      {

        if(strtoupper($val['VACDCPC'][$i]) == "AC") {
          $acdc_text = "Sebelum Makan";
        } else if(strtoupper($val['VACDCPC'][$i]) == "DC") {
          $acdc_text = "Saat Makan";
        } else if(strtoupper($val['VACDCPC'][$i]) == "PC") {
          $acdc_text = "Sesudah Makan";
        } else {
          $acdc_text = strtoupper($val['VACDCPC'][$i]);
				}

        if ( $val['VNONE_RACIK'][$i] == 'none' )
        {
          $pdf->AddPage();
          $pdf->SetAutoPageBreak(false);
          $pdf->SetLeftMargin(3);

          /*$pdf->Ln(5);
          $pdf->SetFont('Arial', 'B', 9);
          $pdf->Cell(55, -10, $val['VJK'][$i] . ' / ' . $val['VNAMAPASIEN'][$i]);
          $pdf->SetFont('Arial', 'B', 9);
          $pdf->Cell(50.5, -10, $val['VRESEP'][$i] .' - '. $val['VTGL'][$i], 0, 0, 'R');

          $pdf->Ln(5);
          $pdf->SetFont('Arial', 'B', 9);
          $pdf->Cell(72.5, -10, 'DOB - '. $val['TGL_LAHIR'][$i] .' '. $val['VNORM'][$i]);
          $pdf->SetFont('Arial', '', 8);
          $pdf->Cell(33, -10, $val['DOC'][$i], 0, 0, 'R');

          $pdf->Ln(5);
          $pdf->SetFont('Arial', 'B', 9);
          $pdf->Cell(108, -10, $val['VNMOBAT'][$i], 0, 0, 'C');
					*/
					$header['rsname'] = str_replace('Rumah Sakit', 'RS', $header['rsname']);

          $pdf->Ln(3);
          $pdf->SetFont('Arial', 'B', 10);
          $pdf->Cell(72, -16, $header['rsname'], 0, 0, 'C');

          $pdf->Ln(3);
          $pdf->SetFont('Arial', 'B', 9);
          // $pdf->Cell(55, -10, $val['VJK'][$i] . ' / ' . $val['VNAMAPASIEN'][$i]);
          $pdf->Cell(72, -10, $val['VNAMAPASIEN'][$i]);

          $pdf->Ln(4);
          $pdf->SetFont('Arial', '', 9);
          // $pdf->Cell(72.5, -10, 'DOB : '. $val['TGL_LAHIR'][$i] .' '. $val['VNORM'][$i]);
          $pdf->Cell(72.5, -10, 'DOB : '. $val['TGL_LAHIR'][$i]);
          // $pdf->SetFont('Arial', 'B', 6);
          // $pdf->Cell(3, -10, $val['VRESEP'][$i] .' - '. $val['VTGL'][$i], 0, 0, 'R');
          $pdf->SetX(0);
          $pdf->Cell(76, -10, 'No. RM : ' . $val['VNORM'][$i], 0, 0, 'R');

          $pdf->SetY(12);
          $pdf->Ln(5);
          $pdf->SetFont('Arial', 'B', 9);
          // $pdf->Cell(83.5, -10, $val['VNMOBAT'][$i]);
          // $pdf->MultiCell(72, 4, $val['VNMOBAT'][$i] . ' [ Qty : ' . $val['VQTY'][$i] . ']');
          $pdf->MultiCell(72, 4, $val['VNMOBAT'][$i] . ' [Qty : ' . $val['VQTY'][$i] . ']');
          // $pdf->SetFont('Arial', '', 7);
					$is = 1;
					//myprint_r($val['VDETAIL_RACIKAN']);die();
					foreach ($val['VDETAIL_RACIKAN'][$i] as $k => $v)
          {
						if($is < 2){
            $pdf->SetFont('Arial', '', 9);
            $pdf->Cell(60.5, 4, $v[0]); # nama obat
            $pdf->Cell(15, 4, $v[1], 0, 0, 'R'); # jml anak racikan
            $pdf->Cell(15, 4, $v[2], 0, 0, 'R'); # satuan jual
            $pdf->Cell(15, 4, $v[3], 0, 0, 'R'); # jml total obat
						}
						$is++;
          }
					$pdf->SetFont('Arial', 'B', 9);
          $pdf->Ln(12);
          $pdf->Cell(83.5, -10, strtoupper($val['VSIGNA'][$i]));
          // $pdf->SetFont('Arial', '', 6);
          // $pdf->Cell(5, -10, 'ED :', 0, 0, 'R');
          $pdf->SetX(0);
          $pdf->Cell(76, -10, $acdc_text, 0, 0, 'R');

          $pdf->Ln(4);
          $pdf->Cell(83.5, -10, str_replace(',', ', ', strtoupper($val['VMINUM'][$i])));

          $pdf->Ln(4);
          $pdf->Cell(83.5, -10, str_replace(',', ', ', strtoupper($val['VWARNING'][$i])));

          $pdf->SetY(46);
          $pdf->Cell(80, -10, 'Exp. Date : ');

          if($val['EXP_DATE_ETIKET']){
            $tgl_exp = $val['EXP_DATE_ETIKET'][$i];
          }else{
            $tgl_exp = $val['VTGL'][$i];
          }

          $pdf->Ln(4);
          $pdf->SetFont('Arial', '', 9);
          $pdf->Cell(83.5, -10, $val['VRESEP'][$i]);
          $pdf->SetX(0);
          $pdf->Cell(76, -10, $tgl_exp, 0, 0, 'R');

        }
        else
        {
          $pdf->AddPage();
          $pdf->SetAutoPageBreak(false);
          $pdf->SetLeftMargin(3);

          // $pdf->Image('/var/www/teramedik/images/logoRSDH.png',18,1,10,10);
          // $pdf->Image('./images/LOGO_PDF.png',5,1,15,15);
          // $pdf->Image('./'.$header['logo'],5,1,15,15);

					$header['rsname'] = str_replace('Rumah Sakit', 'RS', $header['rsname']);

          $pdf->Ln(3);
          $pdf->SetFont('Arial', 'B', 10);
          $pdf->Cell(72, -16, $header['rsname'], 0, 0, 'C');

					/*
					$pdf->Ln(4);          
					$pdf->SetFont('Arial', '', 5);
					$pdf->Cell(73, -15, $header['addr'], 0, 0, 'R');

					$pdf->Ln(3);
          $pdf->SetFont('Arial', '', 5);
          $pdf->Cell(50, -15, $header['phone'], 0, 0, 'R');
					*/

          $pdf->Ln(3);
          $pdf->SetFont('Arial', 'B', 9);
          // $pdf->Cell(55, -10, $val['VJK'][$i] . ' / ' . $val['VNAMAPASIEN'][$i]);
          $pdf->Cell(72, -10, $val['VNAMAPASIEN'][$i]);

          $pdf->Ln(4);
          $pdf->SetFont('Arial', '', 9);
          // $pdf->Cell(72.5, -10, 'DOB : '. $val['TGL_LAHIR'][$i] .' '. $val['VNORM'][$i]);
          $pdf->Cell(72.5, -10, 'DOB : '. $val['TGL_LAHIR'][$i]);
          // $pdf->SetFont('Arial', 'B', 6);
          // $pdf->Cell(3, -10, $val['VRESEP'][$i] .' - '. $val['VTGL'][$i], 0, 0, 'R');          
					$pdf->SetX(0);
          $pdf->Cell(76, -10, 'No. RM : ' . $val['VNORM'][$i], 0, 0, 'R');

					$pdf->SetY(12);
          $pdf->Ln(5);
          $pdf->SetFont('Arial', 'B', 9);
          // $pdf->Cell(83.5, -10, $val['VNMOBAT'][$i]);
          // $pdf->MultiCell(72, 4, $val['VNMOBAT'][$i] . ' [ Qty : ' . $val['VQTY'][$i] . ']');
          $pdf->MultiCell(72, 4, $val['VNMOBAT'][$i] . ' [Qty : ' . $val['VQTY'][$i] . ']');
          // $pdf->SetFont('Arial', '', 7);

          $pdf->Ln(8);
          $pdf->Cell(83.5, -10, strtoupper($val['VSIGNA'][$i]));
          // $pdf->SetFont('Arial', '', 6);
          // $pdf->Cell(5, -10, 'ED :', 0, 0, 'R');  
					$pdf->SetX(0);
          $pdf->Cell(76, -10, $acdc_text, 0, 0, 'R');

          $pdf->Ln(4);
          $pdf->Cell(83.5, -10, str_replace(',', ', ', strtoupper($val['VMINUM'][$i])));

          $pdf->Ln(4);
          $pdf->Cell(83.5, -10, str_replace(',', ', ', strtoupper($val['VWARNING'][$i])));

					/*
          $pdf->Ln(4);
          $pdf->SetFont('Arial', 'B', 7);
          $pdf->Cell(83.5, -10, $val['VROUTE'][$i]);

          $pdf->Code128(4,50,$val['VRESEP'][$i],60,6);

          $pdf->Ln(0.1);
          $pdf->SetFont('Arial', '', 8);
          // $pdf->Cell(30, -10, substr($val['DOC'][$i],0,20)."...", 0, 0, 'R');
          $pdf->Cell(55, -10, $val['DOC'][$i]);
					*/

					$pdf->SetY(46);
          $pdf->Cell(80, -10, 'Exp. Date : ');

          if($val['EXP_DATE_ETIKET']){
            $tgl_exp = $val['EXP_DATE_ETIKET'][$i];
          }else{
            $tgl_exp = $val['VTGL'][$i];
          }

          $pdf->Ln(4);
          $pdf->SetFont('Arial', '', 9);
          $pdf->Cell(83.5, -10, $val['VRESEP'][$i]);
					$pdf->SetX(0);
          //$pdf->Cell(76, -10, $tgl_exp, 0, 0, 'R');
					$pdf->Cell(76, -10, $val['VTGL'][$i], 0, 0, 'R');
        }

      }
    }

    $file = 'etiket_'.$val['VNORM'][$i].date('_YmdHis').'.pdf';
    $filename = 'tmp/tracer_pdf/'.$file;

    $target_ip = $_SERVER['REMOTE_ADDR'];
    // if ($this->S['userdata']->pid == 1) $target_ip = '10.5.9.16';
    if ($base->kcfg['etiket']['ip'][$target_ip]) $target_ip = $base->kcfg['etiket']['ip'][$target_ip];
    $target_printer = $base->kcfg['etiket'][$target_ip][$this->get_var('tipe_print_biruputih')];
    if ($target_printer) {
      LoadClass('modules.person.patient.printpopup');
      $tpr = new PrintPopUp($base,'do_nothing');
      $print_settings = 'landscape';
      $ok = $tpr->_send_to_autoprint($base, $pdf, $filename, $target_ip, $target_printer, $print_settings);
      @unlink($filename);
    }

    ob_end_clean();
    $pdf->output($file, 'I');
  }





  function _printEtiketPdf05082020($base, $data)
  {
    require('code128.php');
    $data = unserialize($data);
    $pdf  = new PDF_Code128('P', 'mm', array(110,75));

    foreach ($data as $key => $val)
    {
      for ( $i = 0; $i < count($val['tipe']); $i++ )
      {

        if ( $val['VNONE_RACIK'][$i] == 'none' )
        {
          $pdf->AddPage();
          $pdf->SetAutoPageBreak(false);
          $pdf->SetLeftMargin(3);

          $pdf->Ln(5);
          $pdf->SetFont('Arial', 'B', 9);
          $pdf->Cell(55, -10, $val['VJK'][$i] . ' / ' . $val['VNAMAPASIEN'][$i]);
          $pdf->SetFont('Arial', '', 9);
          $pdf->Cell(50.5, -10, $val['VRESEP'][$i] .' - '. $val['VTGL'][$i], 0, 0, 'R');

          $pdf->Ln(5);
          $pdf->SetFont('Arial', 'B', 9);
          $pdf->Cell(72.5, -10, 'DOB - '. $val['TGL_LAHIR'][$i] .' '. $val['VNORM'][$i]);
          $pdf->SetFont('Arial', '', 8);
          $pdf->Cell(33, -10, $val['DOC'][$i], 0, 0, 'R');

          $pdf->Ln(5);
          $pdf->SetFont('Arial', 'B', 9);
          $pdf->Cell(108, -10, $val['VNMOBAT'][$i], 0, 0, 'C');

          foreach ($val['VDETAIL_RACIKAN'][$i] as $k => $v)
          {
            $pdf->Ln(5);
            $pdf->SetFont('Arial', '', 9);
            $pdf->Cell(60.5, -10, $v[0]); # nama obat
            $pdf->Cell(15, -10, $v[1], 0, 0, 'R'); # jml anak racikan
            $pdf->Cell(15, -10, $v[2], 0, 0, 'R'); # satuan jual
            $pdf->Cell(15, -10, $v[3], 0, 0, 'R'); # jml total obat
          }
        }
        else
        {
          $pdf->AddPage();
          $pdf->SetAutoPageBreak(false);
          $pdf->SetLeftMargin(3);

          // $pdf->Image('/var/www/teramedik/images/logoRSDH.png',18,1,10,10);
          $pdf->Image('./images/LOGO_PDF.png',30,1,15,15);

          $pdf->Ln(5);
          $pdf->SetFont('Arial', 'B', 14);
          $pdf->Cell(78, -16, 'Rumah Sakit', 0, 0, 'R');

          $pdf->Ln(3);
          $pdf->SetFont('Arial', 'B', 16);
    $pdf->Cell(80, -12, 'EDELWEISS', 0, 0, 'R');

     $pdf->Ln(5);          
          $pdf->SetFont('Arial', '', 9);
    $pdf->Cell(101, -10, $val['VALAMAT_RS'][$i], 0, 0, 'R');

     $pdf->Ln(5);
          $pdf->SetFont('Arial', '', 9);
          $pdf->Cell(65, -10, $val['VTELP_RS'][$i], 0, 0, 'R');

          $pdf->Ln(6);
          $pdf->SetFont('Arial', 'B', 9);
          $pdf->Cell(55, -10, $val['VJK'][$i] . ' / ' . $val['VNAMAPASIEN'][$i]);
          $pdf->SetFont('Arial', '', 9);
          $pdf->Cell(50.5, -10, $val['VRESEP'][$i] .' - '. $val['VTGL'][$i], 0, 0, 'R');

          $pdf->Ln(5);
          $pdf->SetFont('Arial', 'B', 9);
          $pdf->Cell(72.5, -10, 'DOB - '. $val['TGL_LAHIR'][$i] .' '. $val['VNORM'][$i]);
          $pdf->SetFont('Arial', '', 8);
          $pdf->Cell(33, -10, $val['DOC'][$i], 0, 0, 'R');

          $pdf->Ln(5);
          $pdf->SetFont('Arial', 'B', 9);
          $pdf->Cell(83.5, -10, $val['VNMOBAT'][$i]);
          $pdf->SetFont('Arial', '', 9);
          $pdf->Cell(22, -10, 'QTY : ' . $val['VQTY'][$i], 0, 0, 'R');

          $pdf->Ln(5);
          $pdf->SetFont('Arial', 'B', 9);
          $pdf->Cell(83.5, -10, $val['VSIGNA'][$i].' ('.$val['VACDCPC'][$i].')');

          $pdf->Ln(5);
          $pdf->SetFont('Arial', 'B', 9);
          $pdf->Cell(83.5, -10, $val['VWARNING'][$i]);

          $pdf->Ln(5);
          $pdf->SetFont('Arial', 'B', 9);
          $pdf->Cell(83.5, -10, $val['VROUTE'][$i]);

          $pdf->Code128(4,50,$val['VRESEP'][$i],60,6);

          $pdf->Ln(5);
          $pdf->SetFont('Arial', '', 9);
          $pdf->Cell(68, -5, '');
          $pdf->Cell(40, -5, 'Expired : ');
        }

      }
    }

    $pdf->output();
  }
  
  function _printEtiketPdf__($base, $data, $tipe)
  {
    require('code128.php');
    $data = unserialize($data);
    $pdf  = new PDF_Code128('P', 'mm', array(110,75));

    foreach ($data as $key => $val)
    {
      for ( $i = 0; $i < count($val['tipe']); $i++ )
      {

        if ( $val['VNONE_RACIK'][$i] == 'none' )
        {
          $pdf->AddPage();
          $pdf->SetAutoPageBreak(false);
          $pdf->SetLeftMargin(3);
          $pdf->Ln(10);

          $pdf->Ln(1);
          $pdf->SetFont('Arial', 'B', 9);
          $pdf->Cell(55, -10, $val['VJK'][$i] . ' / ' . $val['VNAMAPASIEN'][$i]);
          $pdf->SetFont('Arial', '', 9);
          $pdf->Cell(50.5, -10, $val['VRESEP'][$i] .' - '. $val['VTGL'][$i], 0, 0, 'R');

          $pdf->Ln(5);
          $pdf->SetFont('Arial', 'B', 9);
          $pdf->Cell(72.5, -10, 'DOB - '. $val['TGL_LAHIR'][$i] .' '. $val['VNORM'][$i]);
          $pdf->SetFont('Arial', '', 9);
          $pdf->Cell(33, -10, $val['DOC'][$i], 0, 0, 'R');

          $pdf->Ln(5);
          $pdf->SetFont('Arial', 'B', 9);
          $pdf->Cell(108, -10, $val['VNMOBAT'][$i], 0, 0, 'C');

          foreach ($val['VDETAIL_RACIKAN'][$i] as $k => $v)
          {
            $pdf->Ln(5);
            $pdf->SetFont('Arial', '', 9);
            $pdf->Cell(60.5, -10, $v[0]); # nama obat
            $pdf->Cell(15, -10, $v[1], 0, 0, 'R'); # jml anak racikan
            $pdf->Cell(15, -10, $v[2], 0, 0, 'R'); # satuan jual
            $pdf->Cell(15, -10, $v[3], 0, 0, 'R'); # jml total obat
          }
        }
        else
        {
          $pdf->AddPage();
          $pdf->SetAutoPageBreak(false);
          $pdf->SetLeftMargin(3);
          $pdf->Ln(10);

          $pdf->Ln(1);
          $pdf->SetFont('Arial', 'B', 9);
          $pdf->Cell(55, -10, $val['VJK'][$i] . ' / ' . $val['VNAMAPASIEN'][$i]);
          $pdf->SetFont('Arial', '', 9);
          $pdf->Cell(50.5, -10, $val['VRESEP'][$i] .' - '. $val['VTGL'][$i], 0, 0, 'R');

          $pdf->Ln(5);
          $pdf->SetFont('Arial', 'B', 9);
          $pdf->Cell(72.5, -10, 'DOB - '. $val['TGL_LAHIR'][$i] .' '. $val['VNORM'][$i]);
          $pdf->SetFont('Arial', '', 9);
          $pdf->Cell(33, -10, $val['DOC'][$i], 0, 0, 'R');

          $pdf->Ln(5);
          $pdf->SetFont('Arial', 'B', 9);
          $pdf->Cell(83.5, -10, $val['VNMOBAT'][$i]);
          $pdf->SetFont('Arial', '', 9);
          $pdf->Cell(22, -10, 'QTY : ' . $val['VQTY'][$i], 0, 0, 'R');

          $pdf->Ln(5);
          $pdf->SetFont('Arial', 'B', 9);
          $pdf->Cell(83.5, -10, $val['VSIGNA'][$i]);

          $pdf->Ln(5);
          $pdf->SetFont('Arial', 'B', 9);
          $pdf->Cell(83.5, -10, $val['VWARNING'][$i]);

          $pdf->Ln(5);
          $pdf->SetFont('Arial', 'B', 9);
          $pdf->Cell(83.5, -10, $val['VROUTE'][$i]);

          $pdf->Code128(4,34,$val['VRESEP'][$i],60,6);

          $pdf->Ln(5);
          $pdf->SetFont('Arial', '', 9);
          $pdf->Cell(68, -10, '');
          $pdf->Cell(40, -10, 'Expired : ');
        }

      }
    }

    $pdf->output();
  }

  function sub_printEtiketPdfInap__($base)
  {
    $data = json_decode($this->get_var('input_json'),true);

    require('code128.php');
    $pdf  = new PDF_Code128('P', 'mm', array(110,75));

    foreach ($data as $key => $val)
    {

      $pdf->AddPage();
      $pdf->SetAutoPageBreak(false);
      $pdf->SetLeftMargin(3);
      $pdf->Ln(1);

      $pdf->Ln(1);
      $pdf->SetFont('Arial', 'B', 9);
      $pdf->Cell(55, -10, $val['NAMA']);
      $pdf->SetFont('Arial', '', 9);
      $pdf->Cell(50.5, -10, $val['NO_RES'] .' - '. $val['TGL_RES'], 0, 0, 'R');

      $pdf->Ln(5);
      $pdf->SetFont('Arial', 'B', 9);
      $pdf->Cell(72.5, -10, 'DOB - '. $val['DOB']);
      $pdf->SetFont('Arial', '', 9);
      $pdf->Cell(33, -10, $val['DOC'], 0, 0, 'R');

      $pdf->Ln(5);
      $pdf->SetFont('Arial', 'B', 9);
      $pdf->Cell(86.5, -10, $val['HARI_TGL'], 0, 0, 'L');
      $pdf->SetFont('Arial', '', 9);
      $pdf->Cell(9.5, -10, $val['WAKTU_KEADAAN'], 0, 0, 'R');
      $pdf->Cell(9.5, -10, $val['JAM_MINUM'], 0, 0, 'R');

      $pdf->Ln(5);
      $pdf->SetFont('Arial', 'B', 9);
      $pdf->Cell(22, -10, $val['QTY'], 0, 0, 'L');
      $pdf->Cell(61.5, -10, $val['NAMAOBAT'], 0, 0, 'C');
      $pdf->Cell(22, -10, $val['QTOT'], 0, 0, 'R');

      if ( $val['DETAIL_RACIKAN'] != '' )
      {
        $spl_data = explode("\n", $val['DETAIL_RACIKAN']);
        foreach ($spl_data as $idx => $nm)
        {
          $sp_data = explode('__', $nm);
          $pdf->Ln(5);
          $pdf->SetFont('Arial', 'B', 9);
          $pdf->Cell(70, -10, trim($sp_data[0]), 0, 0, 'L'); # nama obat racikan
          $pdf->Cell(13.5, -10, trim($sp_data[1]), 0, 0, 'L'); # jumlah obat racikan
          $pdf->Cell(13.5, -10, trim($sp_data[2]), 0, 0, 'L'); # satuan obat
          $pdf->Cell(13.5, -10, trim($sp_data[3]), 0, 0, 'L'); # jumlah total obat racikan
        }
      }
      else
      {
        $pdf->Ln(5);
        $pdf->SetFont('Arial', 'B', 9);
        $pdf->Cell(83.5, -10, $val['INTRUKSI_TAMBAHAN']);

        $pdf->Ln(5);
        $pdf->SetFont('Arial', 'B', 9);
        $pdf->Cell(83.5, -10, $val['ROUTE']);

        $pdf->Code128(4,35,$val['NO_RES'],60,6);

        $pdf->Ln(5);
        $pdf->SetFont('Arial', '', 9);
        $pdf->Cell(68, -10, '');
        $pdf->Cell(40, -10, 'Expired : ');
      }
    }

    $pdf->Output();

  }

  function sub_printEtiketPdfInap($base)
  {
    $data = json_decode($this->get_var('input_json'),true);

    require('code128.php');
    $pdf  = new PDF_Code128('P', 'mm', array(110,60));

    foreach ($data as $key => $val)
    {

      $pdf->AddPage();
      $pdf->SetAutoPageBreak(false);
      $pdf->SetLeftMargin(3);

      $pdf->Ln(1);
      $pdf->SetFont('Arial', 'B', 9);
      $pdf->Cell(55, -10, $val['NAMA']);
      $pdf->SetFont('Arial', '', 9);
      $pdf->Cell(50.5, -10, $val['NO_RES'] .' - '. $val['TGL_RES'], 0, 0, 'R');

      $pdf->Ln(5);
      $pdf->SetFont('Arial', 'B', 9);
      $pdf->Cell(72.5, -10, 'DOB - '. $val['DOB']);
      $pdf->SetFont('Arial', '', 9);
      $pdf->Cell(33, -10, $val['DOC'], 0, 0, 'R');

      $pdf->Ln(5);
      $pdf->SetFont('Arial', 'B', 9);
      $pdf->Cell(86.5, -10, $val['HARI_TGL'], 0, 0, 'L');
      $pdf->SetFont('Arial', '', 9);
      $pdf->Cell(9.5, -10, $val['WAKTU_KEADAAN'], 0, 0, 'R');
      $pdf->Cell(9.5, -10, $val['JAM_MINUM'], 0, 0, 'R');

      $pdf->Ln(5);
      $pdf->SetFont('Arial', 'B', 9);
      $pdf->Cell(22, -10, $val['QTY'], 0, 0, 'L');
      $pdf->Cell(61.5, -10, $val['NAMAOBAT'], 0, 0, 'C');
      $pdf->Cell(22, -10, $val['QTOT'], 0, 0, 'R');

      if ( $val['DETAIL_RACIKAN'] != '' )
      {
        $spl_data = explode("\n", $val['DETAIL_RACIKAN']);
        foreach ($spl_data as $idx => $nm)
        {
          $sp_data = explode('__', $nm);
          $pdf->Ln(5);
          $pdf->SetFont('Arial', 'B', 9);
          $pdf->Cell(70, -10, trim($sp_data[0]), 0, 0, 'L'); # nama obat racikan
          $pdf->Cell(13.5, -10, trim($sp_data[1]), 0, 0, 'L'); # jumlah obat racikan
          $pdf->Cell(13.5, -10, trim($sp_data[2]), 0, 0, 'L'); # satuan obat
          $pdf->Cell(13.5, -10, trim($sp_data[3]), 0, 0, 'L'); # jumlah total obat racikan
        }
      }
      else
      {
        $pdf->Ln(5);
        $pdf->SetFont('Arial', 'B', 9);
        $pdf->Cell(83.5, -10, $val['SIGNA_ACDC']);

        $pdf->Ln(5);
        $pdf->SetFont('Arial', 'B', 9);
        $pdf->Cell(83.5, -10, $val['INTRUKSI_TAMBAHAN']);

        $pdf->Ln(5);
        $pdf->SetFont('Arial', 'B', 9);
        $pdf->Cell(83.5, -10, $val['ROUTE']);

        $pdf->Code128(4,34,$val['NO_RES'],60,6);

        $pdf->Ln(5);
        $pdf->SetFont('Arial', '', 9);
        $pdf->Cell(68, -10, '');
        $pdf->Cell(40, -10, 'Expired : ');
      }
    }

    $pdf->Output();

  }

  //sfii
  function sub_searchByMR($base) {
    $q = str_replace('-','',$this->get_var('q'));
    // $s = "SELECT name_real,pid, date_birth FROM person WHERE pid >1 AND pid::varchar = '".$q."' ORDER BY name_real";
    $s = "SELECT name_real,pid, date_birth FROM person WHERE pid >1 AND pid = ".$q." ORDER BY name_real";
    $r = $base->dbQuery($s);

    while(!$r->EOF)
    {
      echo $r->fields['name_real'].'|'.$r->fields['pid'].'|'.date('d-m-Y', strtotime($r->fields['date_birth']))."\n";
      $r->moveNext();
    }
        
        die();
  }

  function sub_searchByPenjamin($base) {
    $q = $this->get_var('q');
    $s = "SELECT ifirm_name,ifirm_id FROM insurance_firm WHERE UPPER(ifirm_name) like upper('%".$q."%') ORDER BY ifirm_name";
    $r = $base->dbQuery($s);

    while(!$r->EOF)
    {
      echo $r->fields['ifirm_name'].'|'.$r->fields['ifirm_id']."\n";
      $r->moveNext();
    }
        
        die();
  }

  function sub_searchByPenjaminOTC($base) {
    $q = $this->get_var('q');
    $s = "SELECT ifirm_name,ifirm_id FROM insurance_firm WHERE UPPER(ifirm_name) like upper('%".$q."%') AND allow_otc='t' AND is_penjamin='t' ORDER BY ifirm_name";
    $r = $base->dbQuery($s);
    while(!$r->EOF)
    {
      echo $r->fields['ifirm_name'].'|'.$r->fields['ifirm_id']."\n";
      $r->moveNext();
    }
        
        die();
  }


  function sub_print_utilities($base)
  {
    $tpl = $base->_get_tpl('print_utilities.html');
    $tgl = $this->get_var('tgl');
    $kode_trans = $this->get_var('kode_trans');
    $kode_trans_daily = $this->get_var('kode_trans_daily');
    $kode_gk = $this->get_var('kode_gk');
    $gltid = $this->get_var('gltid');
    $asl = $this->get_var('asl');

    $tpl->assign(array(
      'tgl'               => $tgl,
      'kode_trans'        => $kode_trans,
      'kode_gk'           => $kode_gk,
      'kode_trans_daily'  => $kode_trans_daily,
      'gltid'             => $gltid,
      'asl'               => $asl,
    ));

    $this->tpl = $tpl;
  }

  function sub_refreshFormId($base)
  {
      $formId = uniqid(mt_rand());
      unset($_SESSION['sessPatient_'.$formId]);
      unset($_SESSION['sessOutPatient_'.$formId]);
      unset($_SESSION['sessEmployee_'.$formId]);
      unset($_SESSION['input_brg_'.$formId]);
      
      $_SESSION['sessPatient_'.$formId]    = array();
      $_SESSION['sessOutPatient_'.$formId] = array();
      $_SESSION['sessEmployee_'.$formId]   = array();
      $_SESSION['input_brg_'.$formId]      = array();
      die($formId);
  }

	function sub_cekStok_depan($base) {
  //echo "test";
  	$kode = $this->get_var('kode');
  	$kode_satuan = $this->get_var('kode_satuan');
  	$vol = $this->get_var('vol');
  	$gdg = $this->get_var('gdg');
  	$racikan = $this->get_var('racikan');
  	$arr_kode = explode(":::",$kode);
  	$arr_satuan = explode(":::",$kode_satuan);
  	$arr_vol = explode(":::",$vol);
  	$arr_racikan = explode(":::",$racikan);
  	$ada = 0;
  	foreach($arr_kode as $k => $v){
    	if($v != ''){
      	$check_stok = @round($base->dbGetOne("SELECT get_item_qty_new('".rtrim($v)."',$gdg,'".rtrim($arr_satuan[$k])."','".date('d-m-Y')."',false) as qty"),4);

      	if($arr_racikan[$k] == 't'){
              $cek_dosis = $base->dbGetOne("SELECT dosis FROM mst_barang WHERE kode_brg = '".rtrim($v)."'");
							if($cek_dosis == 0) $cek_dosis=1;
              if(($check_stok * $cek_dosis) < $arr_vol[$k]){
                $nama_brg = $base->dbGetOne("SELECT nama_brg FROM mst_barang WHERE kode_brg = '".$v."'");
                $ada = 1;
                $data_ret[] = '- '.$v.' '.$nama_brg.', sisa stok : '.($check_stok * $cek_dosis);
              }
      	}else{
              if($check_stok < $arr_vol[$k]){
                $nama_brg = $base->dbGetOne("SELECT nama_brg FROM mst_barang WHERE kode_brg = '".$v."'");
                $ada = 1;
                $data_ret[] = '- '.$v.' '.$nama_brg.', sisa stok : '.$check_stok;
              }
     	 	}
    	}
  	}
	  if($ada == 1){
  	  die(json_encode($data_ret));
	  }else{
    	die('200');
  	}
  }


  //B: mobile_jknv2_new
  function sub_selesai_layanan_farmasi($base) {
    //  $base->db->debug = true;
    $kode_trans = $this->get_var('kode_trans');
    if(@intval($kode_trans) < 1){
      die("<script>alert('Gagal Proses data, kode tidak sesuai !!');window.close();</script>");
    }else{
      $cek = $base->dbGetOne("SELECT waktu_selesai_jkn FROM transaksi WHERE kode_trans = ".$kode_trans);
      if($cek != ''){
        die("<script>alert('Gagal Proses data, Sudah dilakukan proses sebelumnya !!');window.close();</script>");
      }
      $petugas_id = $this->S['userdata']->pid;
      $ok = $base->dbQuery("UPDATE transaksi SET waktu_selesai_jkn = 'NOW()', user_selesai_jkn = ".$petugas_id." WHERE kode_trans = ".$kode_trans);

      if($ok){
        $regpid = $base->dbGetOne("SELECT noreg FROM transaksi WHERE kode_trans = ".$kode_trans);
        $kode_update = 7; // Sepakat acuan akhir waktu layan farmasi
        $data_req = array(); // DIkosongkan, pengambilan data di webservice_jknv2
        LoadClass('modules.webservice_jknv2');
                  $jkn = new webservice_jknv2($base);
        $ok_save_jkn = $jkn->sub_save_log_jkn_new($base, '', $kode_update, $data_req, $petugas_id, $regpid); // hanya di save lokal tanpa kirim karna data belum lengkap
        if($ok_save_jkn){
          if($jkn->sub_get_config_send_jkn($base,$kode_update)){ // Cek config pengiriman
            $jkn->sub_send_log_jkn($base, '', $kode_update, $regpid); // Kirim taskid
          }
        }

        die("<script>alert('Berhasil Proses Data !!');window.close();window.opener.location.reload();</script>");
      }else{
        die("<script>alert('Gagal Proses data !!');window.close();</script>");
      }
    }
  }
  //E: mobile_jknv2_new

  function sub_tanggapan_kuisioner($base) 
  {
    // if($_SESSION['userdata']->pid=='1') $base->db->debug = true;
    $tpl = $base->_get_tpl('tanggapan_kuisioner.html');
    $pid = $this->get_var('pid', '', 'txt');
    $regpid = $this->get_var('regpid', '', 'txt');
    $kode_trans = $this->get_var('kode_trans', '', 'txt');

    $check_kode_trans_farmasi = $base->dbgetone("SELECT kode_trans FROM transaksi WHERE kode_trans = ".$kode_trans);

    if($check_kode_trans_farmasi){
      $sql = "SELECT get_name(a.kode_dr) AS nama_dokter, a.nama_pasien, a.noreg, a.no_resep, a.tgl_resep, c.name_formal, d.data 
              FROM transaksi a
              LEFT JOIN regpatient b ON b.regpid = a.noreg
              LEFT JOIN department c ON c.did = b.current_dept_nr
              LEFT JOIN transaksi_tanggapan_kuisioner d ON d.kode_trans_farmasi = a.kode_trans
              WHERE a.kode_trans = ".$kode_trans;
      $rs = $base->dbQuery($sql);
    } else {
      $sql = "SELECT get_name(a.kode_dr) AS nama_dokter, a.nama_pasien, a.noreg, a.no_resep, a.tgl_resep, c.name_formal, d.data 
            FROM transaksi_daily a
            LEFT JOIN regpatient b ON b.regpid = a.noreg
            LEFT JOIN department c ON c.did = b.current_dept_nr
            LEFT JOIN transaksi_tanggapan_kuisioner d ON d.kode_trans_farmasi = a.kode_trans
            WHERE a.kode_trans = ".$kode_trans;
      $rs = $base->dbQuery($sql);
    }

    $dataKuisioner = json_decode($rs->fields['data'], true);
    $data = [];
    $no = 0;

    if($dataKuisioner != null) {
      foreach($dataKuisioner as $key => $val)
      {
        $no++;
        foreach($val['pertanyaan_'.$no] as $key => $value)
        {
          $data[$key] = $value;
        }
      } 
    }

    $tpl->assign(array(
        'VNAMA_DOKTER' => $rs->fields['nama_dokter'],
        'VNAMA_PASIEN' => $rs->fields['nama_pasien'],
        'VNOREG' => $rs->fields['noreg'],
        'VNO_RESEP' => $rs->fields['no_resep'],
        'VTGL_RESEP' => date('d-m-Y',strtotime($rs->fields['tgl_resep'])),
        'VDEPARTMENT' => $rs->fields['name_formal'],
        'vpid' => $pid,
        'vregpid' => $regpid,
        'vkode' => $kode_trans,
        // SELECT DATA 1-1 - 1-4
        'SEL1_1_1' => $data['1_1'] == 'OV000052' ? 'checked' : '',
        'SEL1_1_2' => $data['1_1'] == 'OV000053' ? 'checked' : '',
        'SEL1_2_1' => $data['1_2'] == 'OV000052' ? 'checked' : '',
        'SEL1_2_2' => $data['1_2'] == 'OV000053' ? 'checked' : '',
        'SEL1_3_1' => $data['1_3'] == 'OV000052' ? 'checked' : '',
        'SEL1_3_2' => $data['1_3'] == 'OV000053' ? 'checked' : '',
        'SEL1_4_1' => $data['1_4'] == 'OV000052' ? 'checked' : '',
        'SEL1_4_2' => $data['1_4'] == 'OV000053' ? 'checked' : '',
        // SELECT DATA 2-1 - 2-4
        'SEL2_1_1' => $data['2_1'] == 'OV000052' ? 'checked' : '',
        'SEL2_1_2' => $data['2_1'] == 'OV000053' ? 'checked' : '',
        'SEL2_2_1' => $data['2_2'] == 'OV000052' ? 'checked' : '',
        'SEL2_2_2' => $data['2_2'] == 'OV000053' ? 'checked' : '',
        'SEL2_3_1' => $data['2_3'] == 'OV000052' ? 'checked' : '',
        'SEL2_3_2' => $data['2_3'] == 'OV000053' ? 'checked' : '',
        'SEL2_4_1' => $data['2_4'] == 'OV000052' ? 'checked' : '',
        'SEL2_4_2' => $data['2_4'] == 'OV000053' ? 'checked' : '',
        // SELECT DATA 3-1 - 3-5
        'SEL3_1_1' => $data['3_1'] == 'OV000052' ? 'checked' : '',
        'SEL3_1_2' => $data['3_1'] == 'OV000053' ? 'checked' : '',
        'SEL3_2_1' => $data['3_2'] == 'OV000052' ? 'checked' : '',
        'SEL3_2_2' => $data['3_2'] == 'OV000053' ? 'checked' : '',
        'SEL3_3_1' => $data['3_3'] == 'OV000052' ? 'checked' : '',
        'SEL3_3_2' => $data['3_3'] == 'OV000053' ? 'checked' : '',
        'SEL3_4_1' => $data['3_4'] == 'OV000052' ? 'checked' : '',
        'SEL3_4_2' => $data['3_4'] == 'OV000053' ? 'checked' : '',
        'SEL3_5_1' => $data['3_5'] == 'OV000052' ? 'checked' : '',
        'SEL3_5_2' => $data['3_5'] == 'OV000053' ? 'checked' : '',
        'SID' => MYSID,
    ));
    $this->tpl = &$tpl;
  }

  function sub_act_tanggapan_kuisioner($base) 
  {
    // if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;
    $kode_trans = $this->get_var('kode_trans', '', 'txt');
    $pid = $this->get_var('pid', '', 'txt');
    $regpid = $this->get_var('regpid', '', 'txt');

    // AMBIL DATA TANGGAPAN KUISIONER
    $data_1_1 = $this->get_var('1_1', '', 'txt');
    $data_1_2 = $this->get_var('1_2', '', 'txt');
    $data_1_3 = $this->get_var('1_3', '', 'txt');
    $data_1_4 = $this->get_var('1_4', '', 'txt');

    $data_2_1 = $this->get_var('2_1', '', 'txt');
    $data_2_2 = $this->get_var('2_2', '', 'txt');
    $data_2_3 = $this->get_var('2_3', '', 'txt');
    $data_2_4 = $this->get_var('2_4', '', 'txt');

    $data_3_1 = $this->get_var('3_1', '', 'txt');
    $data_3_2 = $this->get_var('3_2', '', 'txt');
    $data_3_3 = $this->get_var('3_3', '', 'txt');
    $data_3_4 = $this->get_var('3_4', '', 'txt');
    $data_3_5 = $this->get_var('3_5', '', 'txt');

    $check_kode_trans_farmasi = $base->dbgetone("SELECT kode_trans FROM transaksi WHERE kode_trans = $kode_trans AND noreg = $regpid");

    if($check_kode_trans_farmasi == ''){
        $sql_header = "SELECT a.pid, b.did, b.name_formal, c.kode_dr AS pid_dokter, get_name(c.kode_dr) AS nama_dokter, c.tgl_resep, c.no_resep, c.nama_pasien, d.kode_trans_farmasi
                    FROM regpatient a
                    LEFT JOIN department b ON b.did = a.current_dept_nr
                    LEFT JOIN transaksi_daily c ON c.noreg = a.regpid
                    LEFT JOIN transaksi_tanggapan_kuisioner d ON d.kode_trans_farmasi = c.kode_trans
                    WHERE regpid = ".$regpid;
    }else{
        $sql_header = "SELECT a.pid, b.did, b.name_formal, c.kode_dr AS pid_dokter, get_name(c.kode_dr) AS nama_dokter, c.tgl_resep, c.no_resep, c.nama_pasien, d.kode_trans_farmasi
                    FROM regpatient a
                    LEFT JOIN department b ON b.did = a.current_dept_nr
                    LEFT JOIN transaksi c ON c.noreg = a.regpid
                    LEFT JOIN transaksi_tanggapan_kuisioner d ON d.kode_trans_farmasi = c.kode_trans
                    WHERE regpid = ".$regpid;
    }

    $rs_header = $base->dbQuery($sql_header); 

    $base->db->BeginTrans();

    $arrData = array(
      array(
        'pertanyaan_1' => array(
          '1_1' => $data_1_1,
          '1_2' => $data_1_2,
          '1_3' => $data_1_3,
          '1_4' => $data_1_4
        )
      ),
      array(
        'pertanyaan_2' => array(
          '2_1' => $data_2_1,
          '2_2' => $data_2_2,
          '2_3' => $data_2_3,
          '2_4' => $data_2_4
        )
      ),
      array(
        'pertanyaan_3' => array(
          '3_1' => $data_3_1,
          '3_2' => $data_3_2,
          '3_3' => $data_3_3,
          '3_4' => $data_3_4,
          '3_5' => $data_3_5
        )
      )
    );

    $data_json = json_encode($arrData);

    if ($rs_header->fields['kode_trans_farmasi'] != ''){
      $sql 	= "UPDATE transaksi_tanggapan_kuisioner SET
                data = '".$data_json."',
                modify_id = '".$_SESSION['userdata']->pid."',
                modify_time = NOW()
              WHERE kode_trans_farmasi='".$kode_trans."'";
    } else {
      $sql = "INSERT INTO transaksi_tanggapan_kuisioner (kode_trans_farmasi, pid_pasien, regpid_pasien, nama_pasien, pid_dokter, nama_dokter, dept_id, nama_dept, no_resep, tgl_resep, data, create_time, create_id) VALUES ('".$kode_trans."','".$rs_header->fields['pid']."','".$regpid."','".ucwords($rs_header->fields['nama_pasien'])."','".$rs_header->fields['pid_dokter']."','".$rs_header->fields['nama_dokter']."','".$rs_header->fields['did']."','".$rs_header->fields['name_formal']."','".$rs_header->fields['no_resep']."','".$rs_header->fields['tgl_resep']."','".$data_json."','NOW()','".$_SESSION['userdata']->pid."')";
    }

    $ok = $base->dbQuery($sql);

    if ($base->db->debug) {
      $base->db->RollBackTrans();
      die('DEBUG SYSTEM');
    }

    if ($ok) {
      $base->db->CommitTrans();
      die('<script language="javascript">window.alert(\'Data Berhasil Disimpan !\');window.close();window.opener.location.reload();</script>');
    } else {
      $base->db->RollBackTrans();
      die('<script language="javascript">window.alert(\'Data Gagal Disimpan !\');window.location.replace(\'?mod=resep_pasien_noheader&cmd=tanggapan_kuisioner&pid='.$pid.'&regpid='.$regpid.'&kode_trans='.$kode_trans.'&'.MYSID.'\');</script>');
    }
  }
  
  function sub_print_single_antrian ($base) /*{{{*/
                {
                        $regpid = $this->get_var('regpid', $_REQUEST['regpid']);

                        $sql = "SELECT (CASE WHEN a.current_dept_nr IN (15,16) THEN a.no_antrian_pendaftaran ELSE a.single_antrian END) as single_antrian, a.pid, format_rm(b.pid) AS norm, a.kode_reg||'#'||a.no_reg AS no_reg,
                                        COALESCE(b.title, a.title_bebas) AS title_pasien,
                                        COALESCE(b.name_real, a.nama_bebas) AS nama_pasien, c.name_formal,
                                        get_name(a.doctor_id) AS nama_dokter, get_name(a.doctor_id) AS nama_dokter, to_char(a.reg_date, 'YYYY-MM-DD') AS reg_date,
                                        COALESCE(' '||LPAD(e.start_hour::varchar, 2, '0')||':'||LPAD(e.start_minute::varchar, 2, '0'), '') AS time_txt,
                                        (CASE WHEN d.peid IS NOT NULL THEN 'PERJANJIAN' ELSE 'WALK-IN' END) AS asal_booking
                                FROM regpatient a
                                LEFT JOIN person b ON a.pid = b.pid
                                INNER JOIN department c ON a.current_dept_nr = c.did
                                LEFT JOIN perjanjian_for_backup d ON a.regpid = d.regpid
                                LEFT JOIN doctor_schedule e ON a.dsid = e.dsid
                                WHERE a.regpid = ?";
                        $rs = $base->db->Execute($sql, array($regpid));

                        ob_start();
                        require('code128.php');
                //      $pdf=new PDF_Code128('P', 'mm', array(148, 210));
                        $pdf = new PDF_Code128('L', 'mm', 'A5');
                        $pdf->AddPage();
                        $pdf->SetLeftMargin(0);
                        $pdf->SetTopMargin(0);
                //      $pdf->SetMargins(10, 10);
                        $pdf->SetAutoPageBreak(false);

                        $pdf->AddFont('TwCenMT','','TwCenMT.php');
                        $pdf->AddFont('TwCenMT','B','TwCenMTBold.php');
                        $pdf->AddFont('TwCenMT','I','TwCenMTItalic.php');

                        $space = 5;
                        $print_width = 210;
                        $print_height = 148;
                        $font_family = 'TwCenMT';
                        $font_size = 15;
			$pdf->SetFont($font_family, '', $font_size);
                        $pdf->SetXY(0, $space + 4);

                        $pdf->ln($space);
                        $pdf->Cell($print_width, 0, $rs->fields['asal_booking'], '', 1, 'C');

                        $pdf->ln($space + 10);
                        $pdf->SetFont($font_family, '', $font_size + 40);
                        $pdf->Cell($print_width, 0, $rs->fields['single_antrian'], '', 1, 'C');

                        $pdf->ln($space);
			$qr_size = 70;
			
                        $pdf->Image(
                                "{$base->kcfg['url']}/qrcode.php?data={$rs->fields['single_antrian']}",
                                $pdf->GetX() + (($print_width - $qr_size) / 2),
                                $pdf->GetY() + 2,
                                $qr_size,
                                $qr_size,
                                "png"
                        );

                        $pdf->ln($space + $qr_size);
                        $pdf->SetFont($font_family, '', $font_size);
                        $pdf->Cell($print_width, 0, $rs->fields['norm'], '', 1, 'C');

                        $pdf->ln($space);
                        $pdf->Cell($print_width, 0, $rs->fields['nama_pasien'].', '.$rs->fields['title_pasien'], '', 1, 'C');

                        $pdf->ln($space);
                        $pdf->Cell($print_width, 0, $rs->fields['no_reg'], '', 1, 'C');

                        $pdf->ln($space);
                        $pdf->Cell($print_width, 0, $rs->fields['name_formal'], '', 1, 'C');

                        $pdf->ln($space);
                        $pdf->Cell($print_width, 0, $rs->fields['nama_dokter'], '', 1, 'C');

                        $tz = date_default_timezone_get() == 'Asia/Jakarta' ? 'WIB' : 'WITA';
                        $pdf->ln($space);
                        $pdf->Cell($print_width, 0, date('d F Y H:i ', strtotime($rs->fields['reg_date'].' '.$rs->fields['time_txt'])).$tz, '', 1, 'C');

                        $pdf->ln($space);
                        $pdf->Cell($print_width, 0, 'Silahkan Menunggu Panggilan', '', 1, 'C');

                        $file = $rs->fields['pid'].date('_YmdHis').'.pdf';
                        $filename = 'tmp/tracer_pdf/'.$file;

                        $ok = $pdf->Output($file, 'I');
                } /*}}}*/

}
?>
