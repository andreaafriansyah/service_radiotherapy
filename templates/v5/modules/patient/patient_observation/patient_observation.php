<?php

	/**
	*
	*  "...good code is easy to understand and readable..."
	*
	**/

	# load patient class
	require '../patient.php';

	class patient_observation extends patient
	{
		function __construct(&$base)
		{
			parent::__construct($base);
    }

    function run(&$base)
    {
      check_login($base);

      $base->dbsetMode(ADODB_FETCH_ASSOC);

      $submenu = $this->get_var('cmd');
      if (method_exists($this,"sub_{$submenu}") && (!eregi('run',$submenu)))
      {
        $func = "sub_{$submenu}";
        $this->$func($base);
      }
      else 
        $this->index($base);
    }

    function index(&$base)
    {
      /* start codingan */
      LoadClass('dateparse');
      $pid = $this->get_var('pid');
      $regpid = $this->get_var('regpid');
      $regnum = $this->get_var('regnum');
      $mdl = $this->get_var('mdl');
      $back = $this->get_var('back', '');
      $active_tab = $this->get_var('active_tab','TabCairan');

      $tpl = $base->_get_tpl('modules/patient/patient_observation/patient_observation.html');

      $_JWT = create_token();

      /* setiap tab di function yang berbeda supaya ga numpuk di 1 function */
      $this->_grafikcairan($base,$tpl);
      $this->_monitoring_nyeri($base,$tpl);
      $this->_diagnosadiet($base,$tpl);
      /* end */

      $tpl->assign(array(
        'RELPATH'         => $base->kcfg['relpath'] . 'templates/' . $_SESSION['template'], // m
        'PROFILE_HEADER'  => _getProfilePasientHeader ($base, $pid, $regnum, $_JWT, $regpid), // m for patient modul
        'NAV'             => _getNav($base, $pid, $regnum, $_JWT, $regpid), // m for patient modul
        'REGPID'          => $regpid,
        'ALERT'           => $alert,
        'PID'             => $pid,
        'randomId'        => uniqid('',true),
        'Intake & Output Cairan'  => $base->getlang('Intake & Output Cairan'),
        'actvive_tab' => $active_tab
      ));

      # set javascript variable
      echo "<script>
              var _PATH = '".$base->kcfg['relpath'] . 'templates/' . $_SESSION['template']."';
              var _JWT = '".$_JWT."';
              var _PID = '".$pid."';
              var _REGNUM = '".$regnum."';
              var _REGPID = '".$regpid."';
              var _MDL = '".$mdl."';
              var _ISBACK = '".$back."';
              var _SID = '".MYSID."';
          </script>";
      
      $tpl->echoParsedPage();
    }

    function _diagnosadiet($base,$tpl)/*{{{*/
    {
      //$base->db->debug = true;
      $dp = new dateparse;
      $pid = $this->get_var('pid');
      $regpid = $this->get_var('regpid');
      $regnum = $this->get_var('regnum');

      $tpl->DefineDynamicBlock('tblDiagnosDiet');

      /* start history table */

      $sql = "SELECT a.idmak,a.tanggal,a.diagnosa,a.diet,a.bentuk_makanan,a.keterangan_perawat as keterangan, get_name(a.modify_id) AS usere , case when a.status='1' then 'Pasien Baru' WHEN a.status='2' THEN 'Perubahan Diet' WHEN a.status='3' THEN 'Pasien Puasa' ELSE '' END AS vstatus, alergi
              FROM  makanan a, regpatient b 
              WHERE COALESCE(a.is_family,'f')='f'  AND a.regpid = b.regpid AND b.regpid = $regpid ORDER BY a.tanggal DESC";
        
		  $rs = $base->dbQuery($sql);

      //$link = '<a href="#" onclick="NewWindow(\'index.php?mod=patient_diagnosa_diet&cmd=patient_diagnosa_diet&regpid='.$regpid.'&pid='.$pid.'&viewall=1&'.MYSID.'\')">Lihat semua arsip hasil</a>';
      $link = '';
      if($rs->EOF){
        $tpl->assign('tblDiagnosDiet','<td colspan="7" align="center"><font color="red">Data Masih Kosong</font></td>');
        $link = '';
      }
    
      $i = 1;

      while(!$rs->EOF)
      {
        $date = explode(' ',$rs->fields['tanggal']);
        $time = explode(':', $date[1]);


	$foodServed = $base->dbGetone("SELECT COUNT(idmak) FROM makanan_d WHERE idmak = '{$rs->fields['idmak']}' LIMIT 1");

        $tpl->assignDynamic('tblDiagnosDiet', array(
          'VNO'             =>  $i++,
          'VIDMAK'          =>  $rs->fields['idmak'],
          'VDATE'           =>  $dp->dbtstamp2string($rs->fields['tanggal']).' '.$time[0].':'.$time[1],
          'VDIAG'           =>  nl2br($rs->fields['diagnosa']),
          'VDIET'           =>  nl2br($rs->fields['diet']),
          'VBENTUK_MAKANAN' =>  $rs->fields['bentuk_makanan'],
          'VALERGI'            =>  nl2br($rs->fields['alergi']),
          'VKET'            =>  nl2br($rs->fields['keterangan']),
          'VUSERE'          =>  $rs->fields['usere'],
          'VSTATUS'          =>  $rs->fields['vstatus'],
	   'DELETEBTN'       => ($foodServed == 0) ? '<a data-idmak="'.$rs->fields['idmak'].'" data-regpid="'.$regpid.'" href="javascript:void(0);" class="delete-gizi-order"><img src="images/cancel_admission.gif"></a>' : '' 
  ));
        
        $tpl->parseConcatDynamic('tblDiagnosDiet'); 
        $rs->movenext();
      }

      /* end history table */


      $idmak = $this->get_var('idmak',0);
      
      // Jika idmak = 0 (Data Baru), maka ambil 1 data histori terakhir
      // Jika tidak (Sedang Edit), ambil spesifik idmak tersebut
      if ($idmak == 0) {
          $sql_form = "SELECT idmak, tanggal, diagnosa, mdid, diet, bentuk_makanan, keterangan, keterangan_perawat, alergi, status 
                       FROM makanan 
                       WHERE regpid = $regpid 
                       ORDER BY tanggal DESC LIMIT 1";
      } else {
          $sql_form = "SELECT idmak, tanggal, diagnosa, mdid, diet, bentuk_makanan, keterangan, keterangan_perawat, alergi, status 
                       FROM makanan 
                       WHERE idmak = $idmak";
      }
      $rs_form = $base->dbQuery($sql_form);

      $def_diagnosa = '';
      $def_diet = '';
      $def_bentuk = '';
      $def_alergi = '';
      $def_status = 0;
      $def_ket_perawat = '';

      if (!$rs_form->EOF) {
          $def_diagnosa    = $rs_form->fields['diagnosa'];
          $def_diet        = $rs_form->fields['diet'];
          $def_mdid        = $rs_form->fields['mdid'];
          $def_bentuk      = $rs_form->fields['bentuk_makanan'];
          $def_alergi      = $rs_form->fields['alergi'];
          $def_status      = $rs_form->fields['status'];
          $def_ket_perawat = $rs_form->fields['keterangan_perawat'];
      }

      $sql_soap = "SELECT a.assesment 
                   FROM kunjungan_dokter a
                   JOIN regpatient b ON a.regpid = b.regpid
                   WHERE a.regpid = $regpid 
                     AND a.pid = b.doctor_id 
                   ORDER BY a.tgl_kunjungan ASC 
                   LIMIT 1";
                   
      $rs_soap = $base->dbQuery($sql_soap);
      $soap_diagnosa = '';
      
      if ($rs_soap && !$rs_soap->EOF) {
          $assesment_text = $rs_soap->fields['assesment'];
          
          if (preg_match('/\[DIAGNOSIS_FREETEXT\](.*?)\[\/DIAGNOSIS_FREETEXT\]/is', $assesment_text, $matches)) {
              $soap_diagnosa = trim($matches[1]);
          }
      }
      
      if ($soap_diagnosa != '') {
          $def_diagnosa = $soap_diagnosa;
      }

      $sqicd10 = "SELECT b.nama, b.kode, a.is_utama
                  FROM patient_icd a, icd10 b
                  WHERE b.icdid = a.icdid AND a.regpid = ?";
      $rsicd10 = $base->db->Execute($sqicd10, array($regpid));

      $mulai_icd = $br_icd = $diagnosa_ok = '';
      while (!$rsicd10->EOF)
      {
        if ($mulai_icd) $br_icd = "\n";
        $is_utama = $rsicd10->fields['is_utama'] == 't' ? 'Utama' : 'Tambahan';
        $diagnosa_ok .= $br_icd.$is_utama.' : '.$rsicd10->fields['kode'].' '.$rsicd10->fields['nama'];
        $mulai_icd = true;
        $rsicd10->MoveNext();
      }

      //$diagnosa_gabungan = $diagnosa_ok . "\n" . $def_diagnosa;
      $diagnosa = $def_diagnosa;

      $sqldiet = "SELECT a.nama_diet,a.mdid FROM mst_diet a WHERE a.is_aktif is true";
      $rsdiet = $base->dbQuery($sqldiet);
      $cbdiet = $rsdiet->getMenu2("mdid",'',"false:Lain Lain",true,false,'class="form-control" id="DietID"');

      $auto_add_diet_js = '';
      if (!empty($def_mdid)) {
          $arr_mdid = explode(':', $def_mdid);
          $arr_diet = explode(',', $def_diet);
          
          foreach ($arr_mdid as $idx => $id_diet) {
              if (trim($id_diet) != '') {
                  $nama_diet = isset($arr_diet[$idx]) ? trim($arr_diet[$idx]) : '';
                  $auto_add_diet_js .= "insertDiet('".addslashes($id_diet)."', '".addslashes($nama_diet)."');\n";
              }
          }
      }
      
      $sqlbentuk = "SELECT a.bentuk_makanan as nama,a.bentuk_makanan as id FROM mst_bentuk_makanan a ORDER by a.bentuk_makanan";
      $rsbentuk  = $base->dbquery($sqlbentuk);
      $cbbentukmakanan = $rsbentuk->getMenu2('bentuk_makanan', $def_bentuk, true, false, 0, "class='form-control' id='bentuk_makanan'");

      $arr_alergi = array('Tidak ada', 'Susu', 'Susu dan Olahan', 'Telur', 'Telur dan Olahan', 'Ikan', 'Seafood', 'Kacang-kacangan');

      $cbalergi = '<select id="alergi" name="alergi" class="form-control" style="width: 100%;">';
      if (empty($def_alergi)) {
	      $def_alergi = 'Tidak ada';
      }

      foreach($arr_alergi as $val) {
	      $sel = ($def_alergi == $val) ? 'selected' : '';
	      $cbalergi .= '<option value="'.$val.'" '.$sel.'>'.$val.'</option>';
      }
      $cbalergi .= '</select>';

      $arr_status = array('1'=>'Pasien Baru', '2'=>'Perubahan Diet', '3'=>'Pasien Puasa', '4'=>'Buka Puasa');
      $cbstatus = '<select id="vstatus" name="vstatus" class="form-control" style="width: 20%;"><option value="0"></option>';
      foreach($arr_status as $key => $val) {
          $sel = ($def_status == $key) ? 'selected' : '';
          $cbstatus .= '<option value="'.$key.'" '.$sel.'>'.$val.'</option>';
      }
      $cbstatus .= '</select>';


      $tpl->assign(array(
        'CBDIET'             => $cbdiet,
        'CBBENTUKMAKANAN'    => $cbbentukmakanan,
        'CBALERGI'           => $cbalergi,
        'CBSTATUS'           => $cbstatus,
        'lihatsemuaarsip'    => $link,
        'No.'                => $base->getlang('No.'),
        'Date'               => $base->getlang('Tanggal'),
        'Time'               => $base->getlang('Jam'),
        'Diagnosa'           => $base->getlang('Diagnosa'),
        'Diet'               => $base->getlang('Diet'),
        'Keterangan'         => $base->getlang('Keterangan'),
        'USERE'              => $base->getlang('User'),
        'Status'             => $base->getlang('Status'),
        'IDMAK'              => $idmak,
        'DIAGNOSA'           => trim($diagnosa),
        'DIET'               => $def_diet,
        'KETERANGAN_PERAWAT' => $def_ket_perawat,
        'AUTO_ADD_DIET'      => $auto_add_diet_js,
        'DISP_NURSE'         => ($_SESSION['userdata']->is_nurse == 't') ? '' : '' ,
      ));
    }/*}}}*/

    function _grafikcairan ($base, $tpl)
    {
      $tpl->defineDynamicBlock('row');

      $d = New DateParse;
      $regnum = $this->get_var('regnum');
      $regpid = $this->get_var('regpid');
      $pid = $this->get_var('pid');
      $jam = $this->get_var('jam');
      $day = $this->get_var('d');

      if ($day) $m = $this->get_var('m');
      if (!$day) $day = date("d");
      if ($m) $y = $this->get_var('y');
      if (!$m) $m = date("m");
      if ($y) $tgl_reg = $y.'-'.$m.'-'.$day;
      if (!$y) $y = date("Y");

      $tstamp = mktime(date('G'), 0, 0, $m, $day, $y);
      $tgl_key = date('Y-m-d', $tstamp);

      $tgls .= "<div class='col-sm-2'><select class='form-control' name=\"d\" id=\"d\" >\r\n".dateparse::get_combo_option_date($day)."</select></div>";
      $tgls .= "<div class='col-sm-2'><select class='form-control' name=\"m\" id=\"m\" >\r\n".dateparse::get_combo_option_month_long($m)."</select></div>";
      $tgls .= "<div class='col-sm-2'><select class='form-control' name=\"y\" id=\"y\" >\r\n".dateparse::get_combo_option_year($y, date('Y') - 3, date('Y'))."</select></div>";

      $i = 1;
      $jam = 7;
      $sqgraph = '';
      $asyik = 0;
      $rindu = 0;
      while ($i <= 24)
      {
        $sql = "SELECT all_describe, get_name(create_id) AS user FROM kesembangan_cairan WHERE DATE(create_time) = '$tgl_key' AND id_jam = '$i' AND regpid = '$regpid'";
        $rs_cairan = $base->dbQuery($sql);

        $all_describe = $rs_cairan->fields['all_describe'];
        $user_input = $rs_cairan->fields['user'] ? ', By : '.$rs_cairan->fields['user'] : '';

        $dc = unserialize($all_describe);
        $vjam = str_replace('00:00', '24:00', date("H:i", mktime($jam++, 0, 0, date("m"), date("d"), date("Y"))));
        $intake = @floatval($dc[0]) + @floatval($dc[1]);
        $output = @floatval($dc[2]) + @floatval($dc[3]) + @floatval($dc[4]) + @floatval($dc[5]) + @floatval($dc[6]) + @floatval($dc[7]) + @floatval($dc[8]);
        $parenteral = @floatval($dc[11]) + @floatval($dc[14]) + @floatval($dc[17]) + @floatval($dc[20]) + @floatval($dc[23]) + @floatval($dc[27]) + @floatval($dc[30]) + @floatval($dc[33]) + @floatval($dc[36]) + @floatval($dc[39]) + @floatval($dc[42]) + @floatval($dc[45]) + @floatval($dc[48]) + @floatval($dc[51]) + @floatval($dc[54]) + @floatval($dc[57]) + @floatval($dc[60]) + @floatval($dc[63]) + @floatval($dc[66]) + @floatval($dc[69]);
        $kesembangan_cairan = $intake - $output + $parenteral;

        $tpl->assignDynamic('row', array(
          'JAM'	      => $i,
          'VJAM'      => $vjam,
          'VTGL'      => $tgl_key,
          'I1'        => $dc[0],
          'I2'        => $dc[1],
          'O1'        => $dc[2],
          'O2'        => $dc[3],
          'O3'        => $dc[4],
          'O4'        => $dc[5],
          'O5'        => $dc[6],
          'O6'        => $dc[7],
          'O7' 	      => $dc[8],
          'IC1'       => $dc[9],
          'IC2'	      => $dc[10],
          'IC3'  	    => $dc[11],
          'IIC1'      => $dc[12],
          'IIC2' 	    => $dc[13],
          'IIC3'      => $dc[14],
          'IIIC1'	    => $dc[15],
          'IIIC2'     => $dc[16],
          'IIIC3'     => $dc[17],
          'IVC1'      => $dc[18],
          'IVC2' 	    => $dc[19],
          'IVC3'      => $dc[20],
          'VC1'	      => $dc[21],
          'VC2'       => $dc[22],
          'VC3'       => $dc[23],
          'VIC1'      => $dc[25],
          'VIC2'      => $dc[26],
          'VIC3'      => $dc[27],
          'VIIC1'     => $dc[28],
          'VIIC2'     => $dc[29],
          'VIIC3'     => $dc[30],
          'VIIIC1'    => $dc[31],
          'VIIIC2'    => $dc[32],
          'VIIIC3'    => $dc[33],
          'IXC1'      => $dc[34],
          'IXC2'      => $dc[35],
          'IXC3'      => $dc[36],
          'XC1'       => $dc[37],
          'XC2'       => $dc[38],
          'XC3'       => $dc[39],
          'XIC1'      => $dc[40],
          'XIC2'      => $dc[41],
          'XIC3'      => $dc[42],
          'XIIC1'     => $dc[43],
          'XIIC2'     => $dc[44],
          'XIIC3'     => $dc[45],
          'XIIIC1'    => $dc[46],
          'XIIIC2'    => $dc[47],
          'XIIIC3'    => $dc[48],
          'XIVC1'     => $dc[49],
          'XIVC2'     => $dc[50],
          'XIVC3'     => $dc[51],
          'XVC1'      => $dc[52],
          'XVC2'      => $dc[53],
          'XVC3'      => $dc[54],
          'XVIC1'     => $dc[55],
          'XVIC2'     => $dc[56],
          'XVIC3'     => $dc[57],
          'XVIIC1'    => $dc[58],
          'XVIIC2'    => $dc[59],
          'XVIIC3'    => $dc[60],
          'XVIIIC1'   => $dc[61],
          'XVIIIC2'   => $dc[62],
          'XVIIIC3'   => $dc[63],
          'XIXC1'     => $dc[64],
          'XIXC2'     => $dc[65],
          'XIXC3'     => $dc[66],
          'XXC1'      => $dc[67],
          'XXC2'      => $dc[68],
          'XXC3'      => $dc[69],
          'McDonald'  => $kesembangan_cairan,
          'KET'	      => $dc[24].$user_input,
        ));

        $graph_k_cairan = $kesembangan_cairan;
        $sqgraph .= " SELECT $x AS id, $graph_k_cairan AS jumlah, '$vjam' AS jam UNION ALL";

        // B: TOTAL PER 8 JAM
        if ($asyik == 0)
        {
          $subtot = $kesembangan_cairan > 0 ? $kesembangan_cairan : 0;
          $rindu = 1;
        }

        if ($asyik == 7)
        {
          $ribbon = '<tr>
                        <td colspan="50"><i>Total</i></td>
                        <td align="center">'.$subtot.'</td>
                        <td>&nbsp;</td>
                      </tr>';

          $asyik = 0;
          $sub_kesembangan_cairan[$x] = $subtot;
          $x++;
        }
        else
        {
          if ($rindu == 1) $rindu = 2;
          else $subtot += $kesembangan_cairan;

          $asyik++;
        }

        $tpl->assignDynamic('row', array(
          'RIBBON'  => $ribbon
        ));

        $ribbon = '';
        // E: TOTAL PER 8 JAM

        $i++;

        $tpl->parseConcatDynamic('row');
      }

      $sql = "SELECT * FROM kesembangan_cairan_title WHERE regpid = ".$regpid;
      $nama_cairan = $base->dbQuery($sql);

      // B: TOTAL ALL
      $kfc = 0;
      $oded = 0;
      $yana = 0;
      foreach ($sub_kesembangan_cairan as $k => $v)
      {
        if ($oded == 0)
        {
          $kfc = $v > 0 ? $v : 0;
          $yana = 1;
        }

        if ($oded == 7)
        {
          $oded = 0;
          $x++;
        }
        else
        {
          if ($yana == 1) $yana = 2;
          else $kfc += $v;

          $oded++;
        }
      }
      // E: TOTAL ALL

      $tpl->assign(array(
        // 'CAIRANA'				              => $nama_cairan->fields['cairan_a'],
        // 'CAIRANB'				              => $nama_cairan->fields['cairan_b'],
        // 'CAIRANC'				              => $nama_cairan->fields['cairan_c'],
        // 'CAIRAND'				              => $nama_cairan->fields['cairan_d'],
        // 'CAIRANE'				              => $nama_cairan->fields['cairan_e'],
        'TGL'				                  => $tgls,
        'KFC'                         => $kfc,
        'CARI'				                => $base->getLang('Cari'),
        'Tanggal'				              => $base->getLang('Tanggal'),
        'No. Rekam Medis'             => $base->getLang('No. Rekam Medis'),
        'No. Registrasi'				      => $base->getLang('No. Registrasi'),
        'Nama'				                => $base->getLang('Nama'),
        'Tgl. Lahir'				          => $base->getLang('Tgl. Lahir'),
        'Alamat'				              => $base->getLang('Alamat'),
        'Ruangan / Kelas'             => $base->getLang('Paviliun / Bangsal'),
        'JAM'				                  => $base->getLang('Jam'),
        'INTAKE'				              => $base->getLang('INTAKE'),
        'OUTPUT'				              => $base->getLang('OUTPUT'),
        'PARENTAL'				            => $base->getLang('PARENATAL'),
        'CAIRAN'				              => $base->getLang('Cairan'),
        'M<br>I<br>N<br>U<br>M'			  => $base->getLang('M<br>I<br>N<br>U<br>M'),
        'S<br>O<br>N<br>D<br>E'			  => $base->getLang('S<br>O<br>N<br>D<br>E'),
        'U<br>R<br>I<br>N'            => $base->getLang('U<br>R<br>I<br>N'),
        'D<br>R<br>A<br>I<br>N'       => $base->getLang('D<br>R<br>A<br>I<br>N'),
        'M<br>U<br>N<br>T<br>A<br>H'	=> $base->getLang('M<br>U<br>N<br>T<br>A<br>H'),
        'I<br>W<br>L'				          => $base->getLang('I<br>W<br>L'),
        'Keterangan dan Nama Perawat'	=> $base->getLang('Keterangan dan Nama Perawat'),
        'VREGPID'				              => $regpid,
        'VPID'				                => $pid,
        'VREGNUM'                     => $regnum,
        'Total'				                => $base->getLang('Total'),
        'Keseimbangan Cairan'         => $base->getLang('Keseimbangan Cairan'),
        'TITLE'                       => $base->getLAng('Grafik Keseimbangan'),
        'V_NOW'                       => $d->dbtstamp2stringlong(date("Y-m-d H:i:s")),
        'V_COMP_CITY'                 => $base->dbGetOne("SELECT data FROM configs WHERE confname = 'city'"),
        'NOREG'                       => $this->get_admit_id($regpid),
        'NORM'                        => $this->get_medical_record_id($pid),
        'PASIEN'                      => $base->dbGetOne("SELECT name_real FROM person WHERE pid = ".$pid),
        'CAIRANA'                     => $nama_cairan->fields['cairan_a'],
        'CAIRANB'                     => $nama_cairan->fields['cairan_b'],
        'CAIRANC'                     => $nama_cairan->fields['cairan_c'],
        'CAIRAND'                     => $nama_cairan->fields['cairan_d'],
        'CAIRANE'                     => $nama_cairan->fields['cairan_e'],
        'CAIRAN6'                     => $nama_cairan->fields['cairan_6'],
        'CAIRAN7'                     => $nama_cairan->fields['cairan_7'],
        'CAIRAN8'                     => $nama_cairan->fields['cairan_8'],
        'CAIRAN9'                     => $nama_cairan->fields['cairan_9'],
        'CAIRAN10'                    => $nama_cairan->fields['cairan_10'],
        'CAIRAN11'                    => $nama_cairan->fields['cairan_11'],
        'CAIRAN12'                    => $nama_cairan->fields['cairan_12'],
        'CAIRAN13'                    => $nama_cairan->fields['cairan_13'],
        'CAIRAN14'                    => $nama_cairan->fields['cairan_14'],
        'CAIRAN15'                    => $nama_cairan->fields['cairan_15'],
        'CAIRAN16'                    => $nama_cairan->fields['cairan_16'],
        'CAIRAN17'                    => $nama_cairan->fields['cairan_17'],
        'CAIRAN18'                    => $nama_cairan->fields['cairan_18'],
        'CAIRAN19'                    => $nama_cairan->fields['cairan_19'],
        'CAIRAN20'                    => $nama_cairan->fields['cairan_20'],
        'M<br>I<br>N<br>U<br>M'       => $base->getLang('M<br>I<br>N<br>U<br>M'),
        'S<br>O<br>N<br>D<br>E'       => $base->getLang('S<br>O<br>N<br>D<br>E'),
        'U<br>R<br>I<br>N'            => $base->getLang('U<br>R<br>I<br>N'),
        'D<br>R<br>A<br>I<br>N'       => $base->getLang('D<br>R<br>A<br>I<br>N'),
        'M<br>U<br>N<br>T<br>A<br>H'  => $base->getLang('M<br>U<br>N<br>T<br>A<br>H'),
        'I<br>W<br>L'                 => $base->getLang('I<br>W<br>L'),
        'SID'				                  => MYSID,
      ));

      $tpl->assign('GRAFIK MA MEN', $this->_graph_keseimbangan_cairan($base, $sqgraph), 'template');
      /* e codingan */
    }

    function _monitoring_nyeri($base,$tpl)/*{{{*/
    {

      $pid = $this->get_var('pid');
      $regpid = $this->get_var('regpid');

      $tpl->defineDynamicBlock('tableRow');

      $sql = "SELECT a.* FROM pengkajian_ranap a WHERE a.regpid = $regpid";

      $rs = $base->dbQuery($sql)->fields;

      if(!$rs)
      {
        $tpl->assign('tableRow','');
        $print = '';
      }else{
        $data = json_decode($rs['data'],true);
        $row = count($data['skala']);
        for($i=0;$i<$row;$i++)
        {
          $petugas = $base->dbGetOne("SELECT name_real FROM person WHERE pid = ".$data['petugas'][$i]);
          $isi .= '<tr id="TRNY" idtr="'.$i.'" status="saved" onclick="SetActiveTr(\''.$i.'\')">';
				  $isi .= '<td align="center"><input type="hidden" name="tgl[]" id="tgl_'.$i.'" value="'.$data['tgl'][$i].'"/>'.$data['tgl'][$i].'</td>';
				  $isi .= '<td align="center"><input type="hidden" name="keluhan[]" id="keluhan_'.$i.'" value="'.$data['keluhan'][$i].'"/>'.$data['keluhan'][$i].'</td>';	
				  $isi .= '<td align="center"><input type="hidden" name="skala[]" id="skala_'.$i.'" value="'.$data['skala'][$i].'"/>'.$data['skala'][$i].'</td>';
				  $isi .= '<td align="center"><input type="hidden" name="tindakan[]" id="tindakan_'.$i.'" value="'.$data['tindakan'][$i].'"/>'.$data['tindakan'][$i].'</td>';
				  $isi .= '<td align="center"><input type="hidden" name="petugas[]" value="'.$data['petugas'][$i].'"/>'.$petugas.'</td>';
				  $isi .= '</tr>';
        }
        $tpl->assignDynamic('tableRow',array(
            'ISITABLESKALA' => $isi
          ));
        $tpl->parseConcatDynamic('tableRow');

        $print = '<button class="btn btn-default btn-md" id="PrintNyeri">Print</button>';
      }
      
      
      $title = "Untuk digunakan pada pasien dengan nyeri yang memerlukan monitoring, tindakan dan evaluasi ( Penilaian nyeri lebih dari 3 kali sehari ).";

      $tpl->assign(array(
        'VPETUGASNYERI' => $base->dbGetOne("SELECT name_real FROM person WHERE pid =".$_SESSION["userdata"]->pid),
        'VIDPETUGAS'  => $_SESSION["userdata"]->pid,
        'Info'        => $base->getlang($title),
        'Title1'      => $base->getlang('Lokasi Nyeri'),
        'TglJam'      => $base->getlang('Tgl/Jam'),
        'keluhan'     => $base->getlang('Keluhan'),
        'SkalaNyeri'  => $base->getlang('Skala Nyeri'),
        'Tindakan'    => $base->getlang('Tindakan'),
        'Petugas'     => $base->getlang('Petugas'),
        'URLACTIONNYERI'  => 'index.php?mod=save_nyeri_v5&regpid='.$regpid.'&pid='.$pid,
        'PRINTNYERI'  => $print
      ));
    }/*}}}*/

    function _graph_keseimbangan_cairan($base, $sqgraph)/*{{{*/
	  {
	  	$tpl = $base->_get_tpl('one_var.html');
		$search = $this->get_var('Submit');
		if($search=='Search')
		{		
			loadClass('jpgraph');		
			$sql = substr($sqgraph, 0, -10);
			#$base->db->debug = true;
			$data = new JPGraph;
			$data->rawdata->tipe = "3dpie";
			$data->rawdata->title = "".$base->getLang('Perbandingan Kunjungan Poliklinik thn')." $y";
			$data->rawdata->ytitle = "";
			$data->rawdata->ydata = array();
			$data->rawdata->ydata = $graph_jam;
			$data->rawdata->xdata = $graph_k_cairan;
			$data->rawdata->ytitle = "".$base->getLang('Jumlah Kunjungan')."";
			$data->add_sql($sql,$base,false); //$data->add_sql($sqlc,$base,true);
			$data->rawdata->margin = array(40,40,10,40);
			$data->rawdata->center = 0.35;
			$data->rawdata->size = 0.5;
			$data->rawdata->angle = 65;
			//   $data->rawdata->theme = 'sand';
			$data->rawdata->imgsize = array(780,310);
			$data->rawdata->tick = 4;
			$tpl->Assign(array(
				'ONE'	=>	'<img src="'.$data->get_url_link().'" onLoad="mywait.innerHTML=\'\';return true;">'
			));		
			#$tpl->assign('ONE','');
		}
		else
		{
			$tpl->assign('ONE','');
		}
	  	return $tpl;
    }/*}}}*/

    function sub_apiGetRecordTransferPatient ($base)
    {
      // validate_token();

      // $base->db->debug = true;

      $pid = $this->get_var('pid');
      $regpid = $this->get_var('regpid');
      $regnum = $this->get_var('regnum');

      $sql = "SELECT a.*, b.no_reg AS regnum, get_name(a.create_id) AS petugas_input
              FROM observasi_transfer_pasien a
              INNER JOIN regpatient b ON b.regpid = a.regpid
              WHERE b.regpid = ?
              ORDER BY a.create_time";

      // supaya ga terlalu besar return nya krn default adalah numeric (fields[0]='nama') dan assoc (fields['name_real'] = 'nama')
      $base->dbsetMode(ADODB_FETCH_ASSOC);

      $rs = $base->db->Execute($sql, array($regpid));

      $data = array();
      $no = 1;
      while (!$rs->EOF)
      {
        $data_dokumen = json_decode($rs->fields['data_dokumen']);

        $data[] = array(
          $rs->fields['otpid'].'|'.$rs->fields['pid'].'|'.$rs->fields['regnum'].'|'.$rs->fields['regpid'],
          date('F d, Y',strtotime($rs->fields['create_time'])),
          ucfirst(strtolower($rs->fields['petugas_input'])),
          ''
        );

        $rs->MoveNext();
      }

      header('Content-Type: application/json');
      die(json_encode($data));
    }

    function sub_form_dokumen_transfer_patients (&$base) /*{{{*/
    {
      // if ($_SESSION["userdata"]->pid == 1) $base->db->debug = true;

      $tpl = $base->_get_tpl('modules/patient/patient_observation/form_dokumen_transfer_patients.html');

      $tpl->DefineDynamicBlock(array('row_alat', 'row_obat'));
      $orderid = intval($this->get_var('orderid'));
      $pid = intval($this->get_var('pid'));
      $regnum = $this->get_var('regnum');
      $regpid = intval($this->get_var('regpid'));
      $relpath = $base->kcfg['relpath'] . 'templates/' . $_SESSION['template'];
      $jwt = create_token();
      $detail_alat = false;
      $detail_obat = false;

      $sql = "SELECT * FROM observasi_transfer_pasien WHERE otpid = ?";
      $base->dbsetMode(ADODB_FETCH_ASSOC);
      $rs = $base->db->Execute($sql, array($orderid));

      if (!$rs->EOF)
      {
        $form_data = json_decode($rs->fields['data_dokumen']);

        $data_form = array();
        foreach ($form_data as $k => $v) $data_form[$k] = str_replace(array("'", '"'), '', $v);

        $data_dokumen = json_encode($data_form);

        # set javascript variable
        echo "<script>var _MYDATA = '".$data_dokumen."';</script>";

        $sql = "SELECT * FROM observasi_transfer_pasien_detail WHERE otpid = ? ORDER BY type_detail, otpdid";
        $base->dbsetMode(ADODB_FETCH_ASSOC);
        $rss = $base->db->Execute($sql, array($orderid));

        while (!$rss->EOF)
        {
          $otpdid = $rss->fields['otpdid'];
          $type_detail = $rss->fields['type_detail'];
          $kolom_detail_1 = $rss->fields['kolom_detail_1'];
          $kolom_detail_2 = $rss->fields['kolom_detail_2'];

          if ($type_detail == 1)
          {
            $tpl->assignDynamic('row_alat', array(
              'VID1'  => $otpdid,
              'VALAT' => $kolom_detail_1,
              'VTGL'  => $kolom_detail_2,
            ));
            
            $tpl->parseConcatDynamic('row_alat');
            $detail_alat = true;
          }
          elseif ($type_detail == 2)
          {
            $tpl->assignDynamic('row_obat', array(
              'VID2'  => $otpdid,
              'VOBAT' => $kolom_detail_1,
              'VJML'  => $kolom_detail_2,
            ));
            
            $tpl->parseConcatDynamic('row_obat');
            $detail_obat = true;
          }

          $rss->MoveNext();
        }
      }

      if (!$detail_alat)
        $tpl->Assign('row_alat', '');

      if (!$detail_obat)
        $tpl->Assign('row_obat', '');

      $tpl->Assign(array(
        'RELPATH'           => $relpath,
        'PROFILE_HEADER'    => _getProfilePasientHeader($base, $pid, $regnum, $jwt, $regpid),
        'NAV'               => _getNav($base, $pid, $regnum, $jwt, $regpid),
        'RND'               => uniqid('', true),
      ));

      # set javascript variable
      echo "<script>
              var _PATH = '".$relpath."';
              var _JWT = '".$jwt."';
              var _PID = '".$pid."';
              var _REGPID = '".$regpid."';
              var _REGNUM = '".$regnum."';
              var _ORDERID = '".$orderid."';
            </script>";

      $tpl->echoParsedPage();
    } /*}}}*/

    function sub_apiInsertTransferPatients (&$base) /*{{{*/
    {
      // if ($_SESSION["userdata"]->pid == 1) $base->db->debug = true;

      $base->kcfg['soft_error'] = true;
      $base->db->BeginTrans();

      $pid = $this->get_var('pid', 0);
      $regpid = $this->get_var('regpid', 0);
      $orderid = $this->get_var('orderid', 0);

      // Detail Alat Yang Digunakan
      $alat_terpasang_id = $this->get_var('alat_terpasang_id');
      $alat_terpasang_txt = $this->get_var('alat_terpasang_txt');
      $tgl_terpasang = $this->get_var('tgl_terpasang');

      // Detail Obat / Cairan
      $obat_cairan_id = $this->get_var('obat_cairan_id');
      $obat_cairan_txt = $this->get_var('obat_cairan_txt');
      $jumlah_obat = $this->get_var('jumlah_obat');
      $userid = $_SESSION["userdata"]->pid;

      $form_data = array();
      foreach ($this->P as $k => $v) $form_data[$k] = str_replace(array("'", '"'), '', $v);

      $sql = "SELECT * FROM observasi_transfer_pasien WHERE otpid = ?";
      $base->dbsetMode(ADODB_FETCH_ASSOC);
      $rs = $base->db->Execute($sql, array($orderid));

      $record = array();
      $record['pid']          = $pid;
      $record['regpid']       = $regpid;
      $record['data_dokumen'] = json_encode($form_data);

      if ($rs->EOF)
      {
        $record['create_id']  = $userid;
        $record['modify_id']  = $userid;

        $sqli = $base->db->GetInsertSQL($rs, $record);
        $ok = $base->dbQuery($sqli);
      }
      else
      {
        $record['modify_id']    = $userid;
        $record['modify_time']  = 'NOW()';

        $sqli = $base->db->GetUpdateSQL($rs, $record);
        $ok = $base->db->Execute($sqli, array($orderid));
      }

      $neworderid = $orderid == 0 ? $base->dbGetOne("SELECT CURRVAL('observasi_transfer_pasien_otpid_seq')") : $orderid;

      if ($alat_terpasang_id != '' || $alat_terpasang_txt != '' || $tgl_terpasang != '')
      {
        $data_detail['otpdid']          = $alat_terpasang_id;
        $data_detail['kolom_detail_1']  = $alat_terpasang_txt;
        $data_detail['kolom_detail_2']  = $tgl_terpasang;

        if ($ok)
          $ok = $this->_PostingDetailTransferPatients ($base, $neworderid, 1, $data_detail);
      }

      if ($obat_cairan_id != '' || $obat_cairan_txt != '' || $jumlah_obat != '')
      {
        $data_detail['otpdid']          = $obat_cairan_id;
        $data_detail['kolom_detail_1']  = $obat_cairan_txt;
        $data_detail['kolom_detail_2']  = $jumlah_obat;

        if ($ok)
          $ok = $this->_PostingDetailTransferPatients ($base, $neworderid, 2, $data_detail);
      }

      if ($base->db->debug == true)
      {
        $base->db->RollbackTrans();

        $data['success']    = false;
        $data['title']      = 'Peringatan';
        $data['msg']        = 'Transfer Patients Sedang Di Debug Developer';

        header('Content-Type: application/json');
        die(json_encode($data));
      }

      if (!$ok)
      {
        $base->db->RollbackTrans();

        $data['success']    = false;
        $data['title']      = 'Peringatan';
        $data['msg']        = 'Transfer Patients Gagal Disimpan';
      }
      else
      {
        $base->db->CommitTrans();

        $data['success']    = true;
        $data['title']      = 'Informasi';
        $data['msg']        = 'Transfer Patients Berhasil Disimpan';
      }

      $base->kcfg['soft_error'] = false;

      header('Content-Type: application/json');
      die(json_encode($data));
    } /*}}}*/

    function _PostingDetailTransferPatients ($base, $otpid = 0, $type_detail = 1, $data_detail = array())
    {
      $ok = true;
      $userid = $_SESSION["userdata"]->pid;
      $arr_otpdid = '0';

      foreach ($data_detail['otpdid'] as $k => $v)
      {
        $otpdid = @intval($v);

        $sql = "SELECT * FROM observasi_transfer_pasien_detail WHERE otpdid = ?";
        $base->dbsetMode(ADODB_FETCH_ASSOC);
        $rs = $base->db->Execute($sql, array($otpdid));

        $record['otpid']            = $otpid;
        $record['type_detail']      = $type_detail;
        $record['kolom_detail_1']   = $data_detail['kolom_detail_1'][$k];
        $record['kolom_detail_2']   = $data_detail['kolom_detail_2'][$k];

        if ($rs->EOF)
        {
          $record['create_id']  = $userid;
          $record['modify_id']  = $userid;

          $sqli = $base->db->GetInsertSQL($rs, $record);
          $ok = $base->dbQuery($sqli);

          $otpdid = $base->dbGetOne("SELECT CURRVAL('observasi_transfer_pasien_detail_otpdid_seq')");
        }
        else
        {
          $record['modify_id']    = $userid;
          $record['modify_time']  = 'NOW()';

          $sqli = $base->db->GetUpdateSQL($rs, $record);
          $ok = $base->db->Execute($sqli, array($otpdid));
        }

        $arr_otpdid .= ', '.$otpdid;
      }

      if ($ok)
      {
        $sql = "DELETE FROM observasi_transfer_pasien_detail WHERE type_detail = $type_detail AND otpid = $otpid AND otpdid NOT IN ($arr_otpdid)";
        $ok = $base->dbQuery($sql);
      }

      if ($base->db->debug == true)
      {
        $base->db->RollbackTrans();

        $data['success']    = false;
        $data['title']      = 'Peringatan';
        $data['msg']        = 'Order Operasi Sedang Di Debug Developer';

        header('Content-Type: application/json');
        die(json_encode($data));
      }

      return $ok;
    }

    function sub_apiDelTransferPatient (&$base) /*{{{*/
    {
      // if ($_SESSION["userdata"]->pid == 1) $base->db->debug = true;

      $pid = $this->get_var('pid');
      $regpid = $this->get_var('regpid');
      $regnum = $this->get_var('regnum');
      $orderid = $this->get_var('orderid');
      $notes = $this->get_var('val');
      $userid = $_SESSION['userdata']->pid;

      $sql = "SELECT is_discharged FROM regpatient WHERE regpid = ?";
      $is_discharged = $base->db->GetOne($sql, $regpid);

      if ($is_discharged == 't')
        $data['status'] = 'discharge';
      else
      {
        $base->kcfg['soft_error'] = true;
        $base->db->BeginTrans();

        $sql = "DELETE FROM observasi_transfer_pasien_detail WHERE otpid = ?";
        $ok = $base->db->Execute($sql, array($orderid));

        $sql = "DELETE FROM observasi_transfer_pasien WHERE otpid = ?";
        $ok = $base->db->Execute($sql, array($orderid));

        if ($base->db->debug == true)
        {
          $base->db->RollbackTrans();

          $data['status'] = 'debug';

          header('Content-Type: application/json');
          die(json_encode($data));
        }

        if (!$ok)
        {
          $base->db->RollbackTrans();

          $data['status'] = 'failed';
        }
        else
        {
          $base->db->CommitTrans();

          $data['status'] = 'success';
        }
      }

      header('Content-Type: application/json');
      die(json_encode($data));
    } /*}}}*/

    function sub_apiGetRecordTransfusiDarah ($base) /*{{{*/
    {
      // validate_token();

      // $base->db->debug = true;

      $pid = $this->get_var('pid');
      $regpid = $this->get_var('regpid');
      $regnum = $this->get_var('regnum');

      $sql = "SELECT a.*, b.no_reg AS regnum, get_name(a.create_id) AS petugas_input,
                get_doctor_name(a.dpjp) AS dpjp
              FROM monitoring_transfusi_darah a
              INNER JOIN regpatient b ON b.regpid = a.regpid
              WHERE b.regpid = ?
              ORDER BY a.tanggal";

      // supaya ga terlalu besar return nya krn default adalah numeric (fields[0]='nama') dan assoc (fields['name_real'] = 'nama')
      $base->dbsetMode(ADODB_FETCH_ASSOC);

      $rs = $base->db->Execute($sql, array($regpid));

      $data = array();
      $no = 1;
      while (!$rs->EOF)
      {
        if ($rs->fields['is_final'] == 't') $is_final = "<font color='green'>Final</font>";
        else $is_final = "<font color='red'>Draft</font>";

        $data[] = array(
          $rs->fields['mtdid'].'|'.$rs->fields['pid'].'|'.$rs->fields['regnum'].'|'.$rs->fields['regpid'].'|'.$rs->fields['is_final'],
          date('F d, Y',strtotime($rs->fields['tanggal'])),
          $rs->fields['dpjp'],
          ucfirst(strtolower($rs->fields['petugas_input'])),
          $is_final,
          ''
        );

        $rs->MoveNext();
      }

      header('Content-Type: application/json');
      die(json_encode($data));
    } /*}}}*/

    function sub_form_transfusi_darah (&$base) /*{{{*/
    {
      // if ($_SESSION["userdata"]->pid == 1) $base->db->debug = true;

      $tpl = $base->_get_tpl('modules/patient/patient_observation/form_transfusi_darah.html');

      $tpl->DefineDynamicBlock(array('row', 'row_btn'));
      $mtdid = intval($this->get_var('mtdid'));
      $pid = intval($this->get_var('pid'));
      $regnum = $this->get_var('regnum');
      $regpid = intval($this->get_var('regpid'));
      $relpath = $base->kcfg['relpath'] . 'templates/' . $_SESSION['template'];
      $jwt = create_token();
      $monitoring_transfusi = false;
      $show_btn_save = true;

      $sql = "SELECT * FROM monitoring_transfusi_darah WHERE mtdid = ?";
      $base->dbsetMode(ADODB_FETCH_ASSOC);
      $rs = $base->db->Execute($sql, array($mtdid));

      if (!$rs->EOF)
      {
        if ($rs->fields['is_final'] == 't') $show_btn_save = false;

        $form_data = json_decode($rs->fields['data_transfusi']);

        $data_form = array();
        foreach ($form_data as $k => $v)
        {
          $data_form[$k] = str_replace(array("'", '"'), '', $v);
          $data_form[$k] = str_replace('\\', '/', $data_form[$k]);
        }

        $data_transfusi = json_encode($data_form);

        # set javascript variable
        echo "<script>var _MYDATA = '".$data_transfusi."';</script>";

        $sql = "SELECT * FROM monitoring_transfusi_darah_d WHERE mtdid = ? ORDER BY mtddid";
        $base->dbsetMode(ADODB_FETCH_ASSOC);
        $rss = $base->db->Execute($sql, array($mtdid));

        while (!$rss->EOF)
        {
          $monitoring_transfusi = true;
          $detail_transfusi = json_decode($rss->fields['detail_transfusi']);

          $tpl->assignDynamic('row', array(
            'mtddid'            => $detail_transfusi->mtddid,
            'tgl_monitoring'    => $detail_transfusi->tgl_monitoring,
            'jam_monitoring'    => $detail_transfusi->jam_monitoring,
            'no_kantong_darah'  => $detail_transfusi->no_kantong_darah,
            'td'                => $detail_transfusi->td,
            'nadi'              => $detail_transfusi->nadi,
            'suhu'              => $detail_transfusi->suhu,
            'rr'                => $detail_transfusi->rr,
            'lokasi_insersi'    => $detail_transfusi->lokasi_insersi,
            'reaksi_alergi'     => $detail_transfusi->reaksi_alergi,
            'petugas'           => $detail_transfusi->petugas,
    
          ));

          $tpl->parseConcatDynamic('row');

          $rss->MoveNext();
        }
      }

      if (!$monitoring_transfusi) $tpl->Assign('row', '');

      if (!$show_btn_save) $tpl->Assign('row_btn', '');

      $sqld = "SELECT nama, pid FROM list_dokter WHERE is_discharged = 'f' AND is_dead = 'f' ORDER BY UPPER(nama)";
      $rsd = $base->dbQuery($sqld);

      if ($rsd->EOF) $opt_doctor = '';

      while (!$rsd->EOF)
      {
        $opt_doctor .= '<option value="'.$rsd->fields['pid'].'">'.$rsd->fields['nama'].'</option>';

        $rsd->MoveNext();
      }

      $sqln = "SELECT nama, pid FROM list_dokter_perawat WHERE is_nurse = 't' AND is_discharged = 'f' AND is_dead = 'f' ORDER BY UPPER(nama)";
      $rsn = $base->dbQuery($sqln);

      if ($rsn->EOF) $opt_nurse = '';

      while (!$rsn->EOF)
      {
        $opt_nurse .= '<option value="'.$rsn->fields['pid'].'">'.$rsn->fields['nama'].'</option>';

        $rsn->MoveNext();
      }

      $tpl->Assign(array(
        'RELPATH'           => $relpath,
        'PROFILE_HEADER'    => _getProfilePasientHeader($base, $pid, $regnum, $jwt, $regpid),
        'NAV'               => _getNav($base, $pid, $regnum, $jwt, $regpid),
        'OPT_DOCTOR'        => $opt_doctor,
        'OPT_NURSE'         => $opt_nurse,
        'RND'               => uniqid('', true),
      ));

      # set javascript variable
      echo "<script>
              var _PATH = '".$relpath."';
              var _JWT = '".$jwt."';
              var _PID = '".$pid."';
              var _REGPID = '".$regpid."';
              var _REGNUM = '".$regnum."';
              var _MTDID = '".$mtdid."';
              
              var _OPT_NURSE = ".json_encode($opt_nurse).";
                </script>";

      $tpl->echoParsedPage();
    } /*}}}*/

    function sub_apiInsertTransfusiDarah (&$base) /*{{{*/
    {
      // if ($_SESSION["userdata"]->pid == 1) $base->db->debug = true;

      $base->kcfg['soft_error'] = true;
      $base->db->BeginTrans();

      $pid = $this->get_var('pid', 0);
      $regpid = $this->get_var('regpid', 0);
      $mtdid = $this->get_var('mtdid', 0);
      $dpjp = $this->get_var('dpjp', 0);
      $tgl_transfusi = $this->get_var('tgl_transfusi', date('d-m-Y'));
      $jam_transfusi = $this->get_var('jam_transfusi', date('H:i:s'));
      $tanggal = $tgl_transfusi.' '.$jam_transfusi;
      $arr_mtddid = $this->get_var('mtddid');
      $is_final = $this->get_var('is_final', 'f');
      $userid = $_SESSION["userdata"]->pid;

      $detail_monitoring = array(
        0   => 'mtddid',
        1   => 'tgl_monitoring',
        2   => 'jam_monitoring',
        3   => 'no_kantong_darah',
        4   => 'td',
        5   => 'nadi',
        6   => 'suhu',
        7   => 'rr',
        8   => 'lokasi_insersi',
        9   => 'reaksi_alergi',
        10  => 'petugas',
      );

      $form_data = array();
      foreach ($this->P as $k => $v)
      {
        if (in_array($k, $detail_monitoring)) continue;

        $form_data[$k] = str_replace(array("'", '"'), '`', $v);
        $form_data[$k] = str_replace('\\', '/', $form_data[$k]);
      }

      $sql = "SELECT * FROM monitoring_transfusi_darah WHERE mtdid = ?";
      $base->dbsetMode(ADODB_FETCH_ASSOC);
      $rs = $base->db->Execute($sql, array($mtdid));

      $record = array();
      $record['pid']            = $pid;
      $record['regpid']         = $regpid;
      $record['dpjp']           = $dpjp;
      $record['diagnosa']       = $form_data['diagnosa'];
      $record['tanggal']        = $tanggal;
      $record['data_transfusi'] = json_encode($form_data);
      $record['is_final']       = $is_final;

      if ($rs->EOF)
      {
        $record['create_id']  = $userid;
        $record['modify_id']  = $userid;

        $sqli = $base->db->GetInsertSQL($rs, $record);
        $ok = $base->dbQuery($sqli);
      }
      else
      {
        $sql = "INSERT INTO monitoring_transfusi_darah_backup SELECT *, $userid, NOW(), 'Update' FROM monitoring_transfusi_darah WHERE mtdid = ?";
        $ok = $base->db->Execute($sql, array($mtdid));

        $record['modify_id']    = $userid;
        $record['modify_time']  = 'NOW()';

        $sqli = $base->db->GetUpdateSQL($rs, $record);
	if ($ok) {
		//$ok = $base->db->Execute($sqli, array($mtdid));
		// JSON data bisa mengandung '?' yang salah dianggap placeholder oleh ADOdb.
    		// Inline mtdid (integer) alih-alih binding positional.
    		$sqli = preg_replace('/mtdid\s*=\s*\?/i', 'mtdid = ' . intval($mtdid), $sqli, 1);
    		$ok = $base->db->Execute($sqli);   // tanpa array bind
	}
      }

      $newmtdid = $mtdid == 0 ? $base->dbGetOne("SELECT CURRVAL('monitoring_transfusi_darah_mtdid_seq')") : $mtdid;

      $mtddid_arr = '0';
      if (is_array($arr_mtddid))
      {
        $sql = "INSERT INTO monitoring_transfusi_darah_d_backup SELECT *, $userid, NOW(), 'Update' FROM monitoring_transfusi_darah_d WHERE mtdid = ?";
        if ($ok) $ok = $base->db->Execute($sql, array($mtdid));

        foreach ($arr_mtddid as $k => $v)
        {
          $mtddid = @intval($v);
          $form_data_detail = array();
          foreach ($this->P as $key => $val)
          {
            if (in_array($key, $detail_monitoring))
            {
              $form_data_detail[$key] = str_replace(array("'", '"'), '', $val[$k]);
              $form_data_detail[$key] = str_replace('\\', '/', $form_data_detail[$key]);
            }
          }

          $sql = "SELECT * FROM monitoring_transfusi_darah_d WHERE mtddid = ?";
          $base->dbsetMode(ADODB_FETCH_ASSOC);
          $rs = $base->db->Execute($sql, array($mtddid));

          $record['mtdid']            = $newmtdid;
          $record['detail_transfusi'] = json_encode($form_data_detail);

          if ($rs->EOF)
          {
            $record['create_id']  = $userid;
            $record['modify_id']  = $userid;

            $sqli = $base->db->GetInsertSQL($rs, $record);
            $ok = $base->dbQuery($sqli);

            $mtddid = $base->dbGetOne("SELECT CURRVAL('monitoring_transfusi_darah_d_mtddid_seq')");
          }
          else
          {
            $record['modify_id']    = $userid;
            $record['modify_time']  = 'NOW()';

            $sqli = $base->db->GetUpdateSQL($rs, $record);
            $ok = $base->db->Execute($sqli, array($mtddid));
          }

          $mtddid_arr .= ', '.$mtddid;
        }
      }

      if ($ok)
      {
        $sql = "DELETE FROM monitoring_transfusi_darah_d WHERE mtdid = $mtdid AND mtddid NOT IN ($mtddid_arr)";
        $ok = $base->dbQuery($sql);
      }

      if ($base->db->debug == true)
      {
        $base->db->RollbackTrans();

        $data['success']    = false;
        $data['title']      = 'Peringatan';
        $data['msg']        = 'Monitoring Transfusi Darah Sedang Di Debug Developer';

        header('Content-Type: application/json');
        die(json_encode($data));
      }

      if (!$ok)
      {
        $base->db->RollbackTrans();

        $data['success']    = false;
        $data['title']      = 'Peringatan';
        $data['msg']        = 'Monitoring Transfusi Darah Gagal Disimpan';
      }
      else
      {
        $base->db->CommitTrans();

        $data['success']    = true;
        $data['title']      = 'Informasi';
        $data['msg']        = 'Monitoring Transfusi Darah Berhasil Disimpan';
      }

      $base->kcfg['soft_error'] = false;

      header('Content-Type: application/json');
      die(json_encode($data));
    } /*}}}*/

    function sub_apiDelTransfusiDarah (&$base) /*{{{*/
    {
      // if ($_SESSION["userdata"]->pid == 1) $base->db->debug = true;

      $pid = $this->get_var('pid');
      $regpid = $this->get_var('regpid');
      $regnum = $this->get_var('regnum');
      $mtdid = $this->get_var('mtdid');
      $notes = $this->get_var('notes');
      $userid = $_SESSION['userdata']->pid;

      $sql = "SELECT is_discharged FROM regpatient WHERE regpid = ?";
      $is_discharged = $base->db->GetOne($sql, $regpid);

      if ($is_discharged == 't')
        $data['status'] = 'discharge';
      else
      {
        $base->kcfg['soft_error'] = true;
        $base->db->BeginTrans();

        $sql = "INSERT INTO monitoring_transfusi_darah_d_backup SELECT *, $userid, NOW(), '$notes' FROM monitoring_transfusi_darah_d WHERE mtdid = ?";
        $ok = $base->db->Execute($sql, array($mtdid));

        $sql = "DELETE FROM monitoring_transfusi_darah_d WHERE mtdid = ?";
        if ($ok) $ok = $base->db->Execute($sql, array($mtdid));

        $sql = "INSERT INTO monitoring_transfusi_darah_backup SELECT *, $userid, NOW(), '$notes' FROM monitoring_transfusi_darah WHERE mtdid = ?";
        if ($ok) $ok = $base->db->Execute($sql, array($mtdid));

        $sql = "DELETE FROM monitoring_transfusi_darah WHERE mtdid = ?";
        if ($ok) $ok = $base->db->Execute($sql, array($mtdid));

        if ($base->db->debug == true)
        {
          $base->db->RollbackTrans();

          $data['status'] = 'debug';

          header('Content-Type: application/json');
          die(json_encode($data));
        }

        if (!$ok)
        {
          $base->db->RollbackTrans();

          $data['status'] = 'failed';
        }
        else
        {
          $base->db->CommitTrans();

          $data['status'] = 'success';
        }
      }

      header('Content-Type: application/json');
      die(json_encode($data));
    } /*}}}*/

    function sub_apiUpdateStatusTransfusiDarah (&$base) /*{{{*/
    {
      // if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

      $pid = $this->get_var('pid');
      $regpid = $this->get_var('regpid');
      $mtdid = $this->get_var('mtdid');
      $note = $this->get_var('note');
      $userid = $_SESSION['userdata']->pid;
      $dataJson = array();
      $ok = true;

      $base->kcfg['soft_error'] = true;
      $base->db->BeginTrans();

      $sqlu = "INSERT INTO monitoring_transfusi_darah_backup SELECT *, $userid, NOW(), '$note' FROM monitoring_transfusi_darah WHERE mtdid = ?";
      $base->dbsetMode(ADODB_FETCH_ASSOC);
      $ok = $base->db->Execute($sqlu, array($mtdid));

      $sqlu = "UPDATE monitoring_transfusi_darah SET is_final = 'f', modify_id = $userid, modify_time = NOW() WHERE mtdid = ?";
      $base->dbsetMode(ADODB_FETCH_ASSOC);
      if ($ok) $ok = $base->db->Execute($sqlu, array($mtdid));

      if ($base->db->debug)
      {
        $base->db->RollbackTrans();

        $dataJson['title']      = 'Peringatan';
        $dataJson['success']    = false;
        $dataJson['msg']        = 'Status Monitoring Transfusi Darah Sedang Didebug';
        $dataJson['status']     = 'Debug';
      }
      else
      {
        if (!$ok)
        {
          $base->db->RollbackTrans();

          $dataJson['title']      = 'Peringatan';
          $dataJson['success']    = false;
          $dataJson['msg']        = 'Status Monitoring Transfusi Darah Gagal Dirubah Kesalahan Status.';
            $dataJson['status']     = 'failed';
        }
        else
        {
          $base->db->CommitTrans();

          $dataJson['title']      = 'Informasi';
          $dataJson['success']    = true;
          $dataJson['msg']        = 'Status Monitoring Transfusi Darah Berhasil Dirubah';
          $dataJson['status']     = 'success';
        }
      }

      $base->kcfg['soft_error'] = false;

      header('Content-Type: application/json');
      die(json_encode($dataJson));
    } /*}}}*/

    function sub_apiGetRecordChkTransfusiDarah ($base) /*{{{*/
    {
      // validate_token();

      // $base->db->debug = true;

      $pid = $this->get_var('pid');
      $regpid = $this->get_var('regpid');
      $regnum = $this->get_var('regnum');

      $sql = "SELECT a.*, a.data_transfusi->>'tgl_pengambilan' AS tgl_pengambilan, b.no_reg AS regnum, get_name(a.create_id) AS petugas_input
              FROM checklist_transfusi_darah a
              INNER JOIN regpatient b ON b.regpid = a.regpid
              WHERE b.regpid = ?
              ORDER BY a.create_time";

      // supaya ga terlalu besar return nya krn default adalah numeric (fields[0]='nama') dan assoc (fields['name_real'] = 'nama')
      $base->dbsetMode(ADODB_FETCH_ASSOC);

      $rs = $base->db->Execute($sql, array($regpid));

      $data = array();
      $no = 1;
      while (!$rs->EOF)
      {
        if ($rs->fields['is_final'] == 't') $is_final = "<font color='green'>Final</font>";
        else $is_final = "<font color='red'>Draft</font>";
        $tgl_pengambilan = ($rs->fields['tgl_pengambilan'] !='') ? date('F d, Y',strtotime($rs->fields['tgl_pengambilan'])):'-';
        $data[] = array(
          $rs->fields['ctdid'].'|'.$rs->fields['pid'].'|'.$rs->fields['regnum'].'|'.$rs->fields['regpid'].'|'.$rs->fields['is_final'],
          $tgl_pengambilan,
          ucfirst(strtolower($rs->fields['petugas_input'])),
          $is_final,
          ''
        );

        $rs->MoveNext();
      }

      header('Content-Type: application/json');
      die(json_encode($data));
    } /*}}}*/

    function sub_form_checklist_transfusi_darah (&$base) /*{{{*/
    {
      // if ($_SESSION["userdata"]->pid == 1) $base->db->debug = true;

      $tpl = $base->_get_tpl('modules/patient/patient_observation/form_checklist_transfusi_darah.html');

      $tpl->DefineDynamicBlock('row_btn');
      $ctdid = intval($this->get_var('ctdid'));
      $pid = intval($this->get_var('pid'));
      $regnum = $this->get_var('regnum');
      $regpid = intval($this->get_var('regpid'));
      $relpath = $base->kcfg['relpath'] . 'templates/' . $_SESSION['template'];
      $show_btn_save = true;
      $jwt = create_token();

      $sql = "SELECT * FROM checklist_transfusi_darah WHERE ctdid = ?";
      $base->dbsetMode(ADODB_FETCH_ASSOC);
      $rs = $base->db->Execute($sql, array($ctdid));

      if (!$rs->EOF)
      {
        if ($rs->fields['is_final'] == 't') $show_btn_save = false;

        $form_data = json_decode($rs->fields['data_transfusi']);

        $data_form = array();
        foreach ($form_data as $k => $v)
        {
          $data_form[$k] = str_replace(array("'", '"'), '', $v);
          $data_form[$k] = str_replace('\\', '/', $data_form[$k]);
        }

        $data_transfusi = json_encode($data_form);

        # set javascript variable
        echo "<script>var _MYDATA = '".$data_transfusi."';</script>";
      }

      if (!$show_btn_save) $tpl->Assign('row_btn', '');

      $sqld = "SELECT nama, pid FROM list_dokter WHERE is_discharged = 'f' AND is_dead = 'f' ORDER BY UPPER(nama)";
      $rsd = $base->dbQuery($sqld);

      if ($rsd->EOF) $opt_doctor = '';

      while (!$rsd->EOF)
      {
        $opt_doctor .= '<option value="'.$rsd->fields['pid'].'">'.$rsd->fields['nama'].'</option>';

        $rsd->MoveNext();
      }

      $sqln = "SELECT nama, pid FROM list_dokter_perawat WHERE is_nurse = 't' AND is_discharged = 'f' AND is_dead = 'f' ORDER BY UPPER(nama)";
      $rsn = $base->dbQuery($sqln);

      if ($rsn->EOF) $opt_nurse = '';

      while (!$rsn->EOF)
      {
        $opt_nurse .= '<option value="'.$rsn->fields['pid'].'">'.$rsn->fields['nama'].'</option>';

        $rsn->MoveNext();
      }

      $this->_infors($base, $tpl);

      $tpl->Assign(array(
        'RELPATH'           => $relpath,
        'PROFILE_HEADER'    => _getProfilePasientHeader($base, $pid, $regnum, $jwt, $regpid),
        'NAV'               => _getNav($base, $pid, $regnum, $jwt, $regpid),
        'OPT_DOCTOR'        => $opt_doctor,
        'OPT_NURSE'         => $opt_nurse,
        'RND'               => uniqid('', true),
      ));

      # set javascript variable
      echo "<script>
              var _PATH = '".$relpath."';
              var _JWT = '".$jwt."';
              var _PID = '".$pid."';
              var _REGPID = '".$regpid."';
              var _REGNUM = '".$regnum."';
              var _CTDID = '".$ctdid."';
            </script>";

      $tpl->echoParsedPage();
    } /*}}}*/

    function sub_apiInsertChkTransfusiDarah (&$base) /*{{{*/
    {
      // if ($_SESSION["userdata"]->pid == 1) $base->db->debug = true;

      $base->kcfg['soft_error'] = true;
      $base->db->BeginTrans();

      $pid = $this->get_var('pid', 0);
      $regpid = $this->get_var('regpid', 0);
      $ctdid = $this->get_var('ctdid', 0);
      $is_final = $this->get_var('is_final', 'f');
      $userid = $_SESSION["userdata"]->pid;

      $form_data = array();
      foreach ($this->P as $k => $v)
      {
        $form_data[$k] = str_replace(array("'", '"'), '`', $v);
        $form_data[$k] = str_replace('\\', '/', $form_data[$k]);
      }

      $sql = "SELECT * FROM checklist_transfusi_darah WHERE ctdid = ?";
      $base->dbsetMode(ADODB_FETCH_ASSOC);
      $rs = $base->db->Execute($sql, array($ctdid));

      $record = array();
      $record['pid']            = $pid;
      $record['regpid']         = $regpid;
      $record['data_transfusi'] = json_encode($form_data);
      $record['is_final']       = $is_final;

      if ($rs->EOF)
      {
        $record['create_id']  = $userid;
        $record['modify_id']  = $userid;

        $sqli = $base->db->GetInsertSQL($rs, $record);
        $ok = $base->dbQuery($sqli);
      }
      else
      {
        $sql = "INSERT INTO checklist_transfusi_darah_backup SELECT *, $userid, NOW(), 'Update' FROM checklist_transfusi_darah WHERE ctdid = ?";
        $ok = $base->db->Execute($sql, array($ctdid));

        $record['modify_id']    = $userid;
        $record['modify_time']  = 'NOW()';

        $sqli = $base->db->GetUpdateSQL($rs, $record);
        if ($ok) $ok = $base->db->Execute($sqli, array($ctdid));
      }

      if ($base->db->debug == true)
      {
        $base->db->RollbackTrans();

        $data['success']    = false;
        $data['title']      = 'Peringatan';
        $data['msg']        = 'Checklist Transfusi Darah Sedang Di Debug Developer';

        header('Content-Type: application/json');
        die(json_encode($data));
      }

      if (!$ok)
      {
        $base->db->RollbackTrans();

        $data['success']    = false;
        $data['title']      = 'Peringatan';
        $data['msg']        = 'Checklist Transfusi Darah Gagal Disimpan';
      }
      else
      {
        $base->db->CommitTrans();

        $data['success']    = true;
        $data['title']      = 'Informasi';
        $data['msg']        = 'Checklist Transfusi Darah Berhasil Disimpan';
      }

      $base->kcfg['soft_error'] = false;

      header('Content-Type: application/json');
      die(json_encode($data));
    } /*}}}*/

    function sub_apiDelChkTransfusiDarah (&$base) /*{{{*/
    {
      // if ($_SESSION["userdata"]->pid == 1) $base->db->debug = true;

      $pid = $this->get_var('pid');
      $regpid = $this->get_var('regpid');
      $regnum = $this->get_var('regnum');
      $ctdid = $this->get_var('ctdid');
      $notes = $this->get_var('notes');
      $userid = $_SESSION['userdata']->pid;

      $sql = "SELECT is_discharged FROM regpatient WHERE regpid = ?";
      $is_discharged = $base->db->GetOne($sql, $regpid);

      if ($is_discharged == 't')
        $data['status'] = 'discharge';
      else
      {
        $base->kcfg['soft_error'] = true;
        $base->db->BeginTrans();

        $sql = "INSERT INTO checklist_transfusi_darah_backup SELECT *, $userid, NOW(), '$notes' FROM checklist_transfusi_darah WHERE ctdid = ?";
        $ok = $base->db->Execute($sql, array($ctdid));

        $sql = "DELETE FROM checklist_transfusi_darah WHERE ctdid = ?";
        if ($ok) $ok = $base->db->Execute($sql, array($ctdid));

        if ($base->db->debug == true)
        {
          $base->db->RollbackTrans();

          $data['status'] = 'debug';

          header('Content-Type: application/json');
          die(json_encode($data));
        }

        if (!$ok)
        {
          $base->db->RollbackTrans();

          $data['status'] = 'failed';
        }
        else
        {
          $base->db->CommitTrans();

          $data['status'] = 'success';
        }
      }

      header('Content-Type: application/json');
      die(json_encode($data));
    } /*}}}*/

    function sub_apiUpdateStatusChkTransfusiDarah (&$base) /*{{{*/
    {
      // if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

      $pid = $this->get_var('pid');
      $regpid = $this->get_var('regpid');
      $ctdid = $this->get_var('ctdid');
      $note = $this->get_var('note');
      $userid = $_SESSION['userdata']->pid;
      $dataJson = array();
      $ok = true;

      $base->kcfg['soft_error'] = true;
      $base->db->BeginTrans();

      $sqlu = "INSERT INTO checklist_transfusi_darah_backup SELECT *, $userid, NOW(), '$note' FROM checklist_transfusi_darah WHERE ctdid = ?";
      $base->dbsetMode(ADODB_FETCH_ASSOC);
      $ok = $base->db->Execute($sqlu, array($ctdid));

      $sqlu = "UPDATE checklist_transfusi_darah SET is_final = 'f', modify_id = $userid, modify_time = NOW() WHERE ctdid = ?";
      $base->dbsetMode(ADODB_FETCH_ASSOC);
      if ($ok) $ok = $base->db->Execute($sqlu, array($ctdid));

      if ($base->db->debug)
      {
        $base->db->RollbackTrans();

        $dataJson['title']      = 'Peringatan';
        $dataJson['success']    = false;
        $dataJson['msg']        = 'Status Checklist Transfusi Darah Sedang Didebug';
        $dataJson['status']     = 'Debug';
      }
      else
      {
        if (!$ok)
        {
          $base->db->RollbackTrans();

          $dataJson['title']      = 'Peringatan';
          $dataJson['success']    = false;
          $dataJson['msg']        = 'Status Checklist Transfusi Darah Gagal Dirubah Kesalahan Status.';
            $dataJson['status']     = 'failed';
        }
        else
        {
          $base->db->CommitTrans();

          $dataJson['title']      = 'Informasi';
          $dataJson['success']    = true;
          $dataJson['msg']        = 'Status Checklist Transfusi Darah Berhasil Dirubah';
          $dataJson['status']     = 'success';
        }
      }

      $base->kcfg['soft_error'] = false;

      header('Content-Type: application/json');
      die(json_encode($dataJson));
    } /*}}}*/
  }

  auto_exec(__FILE__);
