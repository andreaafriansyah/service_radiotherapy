<?php

/***
Quick & Dirty modifikasi apotek

1. Ubah table detail obat: 
		- ubah obj id=tblRanap di apotek.html
		- 



***/

  	require_once(dirname(__FILE__)."/../tera.php");
  	class apotek extends tera
		{
      //=====internal=======
      var $debug_error_msg = true;
      //=====internal=======
      var $is_anak_racikan_kali_header = true;
			
			function __construct(&$base)
			{
	      		$this->tera($base);
			}

	    function index (&$base)
	    {
        //$base->dbquery("SELECT 'COBA COBA' WHERE a=2' and");
	    	$tpl = $base->_get_tpl('modules/apotek/apotek.html');

        $pid = $this->get_var('pid');
        $regnum = $this->get_var('regnum');
        $regpid = $this->get_var('regpid');
        $mdl = $this->get_var('mdl','ip');
        $back = $this->get_var('back', '');
        $jwt = create_token();
        $realpath = $base->kcfg['relpath'] . 'templates/' . $_SESSION['template'];
        $no_resep = $this->get_var('no_resep');
        if ($no_resep == '')
        {
          $rsg = $base->dbquery( "SELECT -1, '...'");          
          $gudang = $rsg->getMenu2('dept','',false,false,0,'id="dept" class="form-control input-sm"');
          $resep = array(
            'tgl_jual' => date('d-m-Y'),
            'tgl_resep' => date('d-m-Y'),
            'gudang' => $gudang,
          );

          $data = array(
            'asal' => '',
            'firm_id'=> '',
            'hcid'=> '',
            'rm_peg'=> '',
          );
        }
        else //todo: isi detail resep
        {
          //diisi oleh js
        }

        foreach ($data as $k => $v) { 
          $tpl->assign('V_'.strtoupper($k), $v);
        }

        //signa
        $signa = "[";
        $sql = "SELECT scode,sdesc FROM signa WHERE type=1 ORDER BY UPPER(scode)";
        $rss = $base->dbquery($sql);
        while (!$rss->EOF)
        {
          $signa .= "{'id':'{$rss->fields['scode']}','value':'".str_replace(array("'","{","}","[","]",'"'),"",$rss->fields['sdesc'])."'},";
          $rss->moveNext();
        }
        $signa .= ']';


        //instruksi
        $sql = "SELECT nama FROM mst_instruksi_tambahan ORDER BY mitid";
        $rs = $base->dbquery($sql);
        $arr = "[";
        while (!$rs->EOF)
        {
          $arr .= "'" . str_replace(array("'","{","}","[","]",'"'),"",$rs->fields['nama']) . "',";
          $rs->moveNext();
        }        
        $arr .= ']';

        //editmode
        $mode = $this->get_var('mode');
        $kode_trans = $this->get_var('kode_trans');

	    	$tpl->assign(array(
	    		'NAV' =>'',
	    		'RELPATH' => $realpath,
	    		'JWT' => $jwt,
	    		'PROFILE_HEADER' => '',
	    		'DATE' => date('d-m-Y'),
					'_PATH' => $realpath,
					'_JWT' => $jwt,
					'_PID' => $pid,
					'_MDL' => $mdl,
					'_REGPID' => $regpid,
					'_REGNUM' => $regnum,
					'_ISBACK' => $back,   		
					'randomId' => uniqid('',true),
          '_MODE' => $mode,
          '_KODE_TRANS' => $kode_trans,

          'TGLJUAL' => $resep['tgl_jual'],
          'TGLRESEP' => $resep['tgl_resep'],
          'CBBAGIAN' => $gudang,
          'VSIGNA' => $signa,
          'VINSTRUKSI' => $arr,
	    	));
	    	$tpl->echoParsedPage();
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

	  	function sub_popPilihPasien(&$base)
	  	{

	      $tpl = $base->_get_tpl('modules/apotek/pilih_pasien.html');
        $realpath = $base->kcfg['relpath'] . 'templates/' . $_SESSION['template'];

	    	$tpl->assign(array(
	    		'RELPATH' => $realpath,
	    	));

	      $tpl->echoParsedPage();
	  	}


      /**
	  	function sub_popPilihObat(&$base)
	  	{

	      $tpl = $base->_get_tpl('modules/apotek/pilih_obat.html');
        $realpath = $base->kcfg['relpath'] . 'templates/' . $_SESSION['template'];

	    	$tpl->assign(array(
	    		'RELPATH' => $realpath,
	    	));

	      $tpl->echoParsedPage();
	  	}
      **/


	  	function sub_apiSearchPatient(&$base)
	  	{

	  		//$base->db->debug = true;

	      $tipe = $this->get_var('tipe');
	      $name_real = $this->get_var('name_real');
	      $norm = $this->get_var('norm');
	      $no_reg = $this->get_var('no_reg');
	      $tgl_lahir = $this->get_var('tgl_lahir');

	      $addSql = '';

	      if ($tipe == 'ip')
	      {
	      	$addSql .= " AND a.pid<>0 AND a.bill_status <> 2 AND a.is_discharged=false AND a.is_inpatient='t'"; 
	      }
	      elseif ($tipe == 'op') 
	      {
	      	$addSql .= " AND a.pid<>0 AND a.is_inpatient='f' AND a.is_discharged=false "; 
	      }
	      elseif ($tipe == 'all') 
	      {
	      	$addSql .= " AND (CASE WHEN a.is_inpatient = 't' THEN a.bill_status <> 2 END) AND a.is_discharged=false";
	      }
	      elseif ($tipe == 'odc') 
	      {
	      	$addSql .= " AND a.is_discharged=false AND a.current_dept_nr=26 AND a.is_inpatient='f'";
	      }
	      elseif ($tipe == 'otc') 
	      {
	      	$addSql .= " AND a.is_discharged=false AND a.pid=0";
	      }	      
	      elseif ($tipe == 'all_today') 
	      {
		      $mynow = date('d-m-Y');
		      $addSql .= " AND DATE(a.reg_date) = '{$mynow}' AND (CASE WHEN a.is_inpatient = 't' THEN a.bill_status <> 2 END) AND a.is_discharged = false";	      	
	      }
	      else
	      {
	      	$addSql = " AND 1=2";
	      }	      

		    $addSql .= ($norm=='')?"":" AND (format_rm(a.pid) LIKE '%{$norm}%' OR a.pid=".intval($norm).")";
		    $addSql .= ($no_reg=='')?"":" AND a.no_reg='{$no_reg}'";
		    $addSql .= ($name_real=='')?"":" AND UPPER (b.name_real) LIKE '%".strtoupper($name_real)."%'";
		    $addSql .= ($tgl_lahir=='')?"":" AND DATE(b.date_birth) = DATE('{$tgl_lahir}')";   

        $sql = "SELECT a.pid, a.no_reg, b.date_birth	, b.name_real, b.addr_str, b.sex, c.name_short, a.is_inpatient, a.current_bed_nr as hbid 
        , b.ph_nr1, a.ifirm_id, a.doctor_id as dr_id, a.reg_date,a.regpid,c.did,d.ifirm_name 
          , AGE(b.date_birth) AS usia
          ,format_rm(a.pid) AS norm
        FROM regpatient a
        JOIN person b ON (a.pid=b.pid)
        JOIN department c ON (c.did=a.current_dept_nr) 
        LEFT JOIN insurance_firm d ON (d.ifirm_id=a.ifirm_id)
        WHERE 1=1 $addSql 
        ORDER BY b.name_real,a.reg_date DESC";
        $rs = $base->dbquery($sql);
        $data = array();
        while (!$rs->EOF)
        {

		      if($rs->fields['is_inpatient']=='t') {
		        $sqd = "SELECT class_name || ' ' || bed_prefix FROM vhotel_bed WHERE hbid=".$rs->fields['hbid'];        
		        $vdept = $base->dbGetOne($sqd);
		        $hcid = $base->dbGetOne("SELECT hcid FROM vhotel_bed WHERE hbid=".$rs->fields['hbid']);
		      } else {
		        $hcid = 0; // karena rawat jalan
		        $vdept = $rs->fields['name_short'];
		      }        	
          $res = array(
	          //$this->get_medical_record_id($rs->fields['pid']),
            $rs->fields['norm'],
	          $rs->fields['name_real'],
	          $rs->fields['no_reg'],	          
	          $rs->fields['date_birth'],
	          $vdept,
	          $this->_get_doctor_name($base, $rs->fields['dr_id']),
	          $rs->fields['ifirm_name']
          );

          $data[] = $res;
          $rs->moveNext();
        }
        echo json_encode($data);
	  	}


	  	function sub_apiGetPatient(&$base, $print_data = true, $myregpid = '')
	  	{
	  		//$base->db->debug = true;
        if ($print_data)
        {
          $regpid = $this->get_var('regpid');
          $fld = 'no_reg';
        }
        else
        {
          $regpid = $myregpid;
          $fld = 'regpid';
        }
	  	  
	  	  $sql = "SELECT a.*,b.name_real,b.sex,b.date_birth
        ,format_rm(a.pid) AS norm,age(b.date_birth) as usia 
        ,(select d.hcid from hotel_room d, hotel_bed e
            WHERE d.hrid = e.hrid AND e.hbid = a.current_bed_nr limit 1
         ) as hcid
        ,(select f.class_name from hotel_room d, hotel_bed e, hotel_class f
            WHERE d.hrid = e.hrid AND e.hbid = a.current_bed_nr AND d.hcid=f.hcid limit 1
         ) as kelas
        ,(select aaa.name_real from person aaa
            WHERE aaa.pid = a.doctor_id
         ) as dokter
        ,(select ins.ifirm_name from insurance_firm ins
            WHERE ins.ifirm_id=a.ifirm_id
         ) as penjamin
        ,(select dept.name_short from department dept
            WHERE dept.did=a.current_dept_nr
         ) as dari         
        FROM regpatient a, person b WHERE a.pid=b.pid AND a.$fld=?";
	  	  $param = array($regpid);
	  	  $rs = $base->db->execute($sql, $param);
        if ($rs->EOF)
        {
          $ret = array('status'=>'not found', 'sql'=>$sql.$regpid);
          echo json_encode($ret);
          exit;
        }
	  	  $data = $rs->fields;

        if ($rs->fields['is_inpatient'] == 't') 
        {
          $data['asal'] = 'ip';
          $data['dept'] = $data['kelas'];
        }
        elseif ($regpid != '') 
        {
          $data['asal'] = 'op';
          $data['dept'] = $data['dari']; 
        }
        else 
        {
          $data['asal'] = 'otc';
          $data['dept'] = $data['dari'];
        }

	  	  //icd
        $param = array($data['regpid']);
    		$sqicd10 = "SELECT b.nama, b.kode, a.is_utama
          FROM patient_icd a, icd10 b
          WHERE b.icdid = a.icdid AND a.regpid = ?
          ORDER BY is_utama DESC";
    		$rsicd10 = $base->db->execute($sqicd10, $param);

        $mulai_icd = $br_icd = $diag10 = '';
        $i = 0;
        while (!$rsicd10->EOF) {
            if ($mulai_icd) {
              if ( $i % 4 ) {
                $br_icd = " &nbsp; ";
              } else {
                $br_icd = " , ";
              }
            }

            $is_utama = $rsicd10->fields['is_utama'] == 't' ? '(Utama)' : '(Tambahan)';

            $diag10 .= $br_icd.'&bull; '.$rsicd10->fields['kode'].' '.$rsicd10->fields['nama'].' '.$is_utama;
            $mulai_icd = true;

            $rsicd10->MoveNext();
        }

        $data['icd'] = $diag10;
        $param2 = array($data['pid']);
        $sqla = "SELECT a.data, a.severity, a.nature_of_reaction
        FROM patient_alergi a, regpatient b
        WHERE a.regpid = b.regpid and b.pid=?";
    		$rsa = $base->db->execute($sqla, $param2);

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

        $data['alergi'] = $alergy;

        $data['kelamin'] = ($data['sex']=='f')? 'Perempuan' : 'Laki-laki';

        $usia = $base->dbGetOne("SELECT EXTRACT(YEAR FROM INTERVAL '{$data['usia']}')");
        if  ( @intval($usia) == 0 ) 
        {
          $usia = $base->dbGetOne("SELECT EXTRACT(MONTH FROM INTERVAL '{$data['usia']}')");
          if  ( @intval($usia) == 0 ) 
          {
            $usia = $base->dbGetOne("SELECT EXTRACT(DAY FROM INTERVAL '{$data['usia']}')");   
            $usia .= ' hari';
          } else {
            $usia .= ' bln';    
          }
        } else {
          $usia .= ' Th';
        }
 
	      $data['umur'] = $usia;

        //gudang

        //umum, bukan omni
        /**
        $data['gudang'] = array();
        if ($data['is_inpatient'] == 't')
        {
          $sql = "SELECT * FROM global_setup WHERE setup_name='gudang_ip'";
        }
        else
        {
          if ($data['nama_bebas'] == '') //rajal
          {
            $sql = "SELECT * FROM global_setup WHERE setup_name='gudang_op'";
          }
          else //pasien otc
          {
            $sql = "SELECT * FROM global_setup WHERE setup_name='gudang_otc'";
          }
        }
        $rsgdg = $base->dbquery($sql);
        if ($rsgdg->fields['setup_value'] != '')
        {
          $arr = explode(';', $rsgdg->fields['setup_value']);
          $ret = array();
          foreach ($arr as $k=>$v)
          {
            $sql = "SELECT otoritas_d FROM mst_otoritas_d a where a.kode_otoritas_d='$v'";
            $gudang = $base->dbGetOne($sql);
            if ($gudang != '')
            {
              $data['gudang'][] = array('label'=>$gudang, 'value'=> $v);
            }                      
          }
          
        }  
        **/

        //khusus omni
        if(intval($data['ifirm_id']) != 0)
        {
          $gudang = $base->dbGetOne("SELECT kode_gk FROM insurance_firm WHERE ifirm_id = ".$data['ifirm_id']);
          if(!$gudang) $gudang = 0;
        }
        else
        {
          $gudang = 225; //hardcode ke farmasi sentral reguler
        }
        $nama_gudang = $base->dbGetOne('SELECT otoritas_d FROM mst_otoritas_d a where a.kode_otoritas_d='.$gudang);
        $data['gudang'][] = array('label'=>$nama_gudang, 'value'=> $gudang);

        //kode_gk default
        $data['kode_gk'] = $gudang;

        if ($print_data)
	  		 echo json_encode($data);
        else
          return $data;
	  	}

      /**
	  	function sub_apiPilihObat(&$base)
	  	{
            $q   = $this->get_var('q');
            $regpid = $this->get_var('regpid');
            $kode_gk = $this->get_var('kode_gk');

            $ifirm = $this->get_firm_id_by_reg($base, $regpid);

            $firm_bpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs'");
            $firm_inhealth = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_inhealth'");

            $addCond = " AND (jenis_penjamin is null OR jenis_penjamin = 'umum' OR jenis_penjamin = '') ";

            if ( $ifirm )
            {
              if ( $ifirm == $firm_bpjs )
                $addCond = " AND jenis_penjamin = 'bpjs' ";

              if ( $ifirm == $firm_inhealth )
                $addCond = " AND jenis_penjamin = 'inhealth' ";
            }

            # query pencarian obat + pengecekan stok
            $sql = "SELECT a.kode_brg
                      , CASE WHEN c.komposisi <> '' THEN c.nama_brg || ' [ <font color=red>' || replace(c.komposisi, ';', ',') || '</font>] ' ELSE c.nama_brg END as nama_brg
                    FROM inventory_daily a
                      JOIN barang_satuan b ON (a.kode_brg=b.kode_brg AND a.kode_satuan=b.kode_satuan)
                      JOIN mst_barang c ON (c.kode_brg=a.kode_brg)
                    WHERE 1 = 1
                      AND c.kel_brg IN('OBAT', 'ALKES', 'ALKES KONSINYASI', 'OBAT KONSINYASI') 
                      AND (lower(c.komposisi) LIKE lower('%$q%') OR lower(c.nama_brg) LIKE lower('%$q%'))
                      AND a.kode_gk = $kode_gk AND DATE(a.reff_date) > DATE('NOW()')
                      AND DATE(a.trans_date) <= DATE('NOW()') AND c.is_logistik = 'f'
                      AND c.is_aktif = 't'
                    GROUP BY a.kode_brg, c.nama_brg, c.kode_satuan, c.satuan_dosis, c.komposisi
                    HAVING SUM(a.vol * b.isikecil) > 0
                    ORDER BY c.nama_brg";

            $rs  = $base->dbQuery($sql);

        $rets = array();
        while(!$rs->EOF)
        {
        		$ret = array();
            $ret['name']=$rs->fields['nama_brg'];
            $ret['id']=$rs->fields['kode_brg'];
            $rets[] = $ret;
          $rs->moveNext();
        }
        echo json_encode($rets);
        exit;
	  	}
      **/

      function sub_apiCariObat(&$base)
      {
        $q   = $this->get_var('term');
        $regpid = intval($this->get_var('regpid'));
        $kode_gk = intval($this->get_var('kode_gk'));

        /**
        $ifirm = $this->get_firm_id_by_reg($base, $regpid);

        $firm_bpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs'");
        $firm_inhealth = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_inhealth'");

        $addCond = " AND (jenis_penjamin is null OR jenis_penjamin = 'umum' OR jenis_penjamin = '') ";

        if ( $ifirm )
        {
          if ( $ifirm == $firm_bpjs )
            $addCond = " AND jenis_penjamin = 'bpjs' ";

          if ( $ifirm == $firm_inhealth )
            $addCond = " AND jenis_penjamin = 'inhealth' ";
        }
        **/

        /**
        # query pencarian obat + pengecekan stok
        $sql = "SELECT a.kode_brg
                  , CASE WHEN c.komposisi <> '' THEN c.nama_brg || ' [ <font color=red>' || replace(c.komposisi, ';', ',') || '</font>] ' ELSE c.nama_brg END as nama_brg
                FROM inventory_daily a
                  JOIN barang_satuan b ON (a.kode_brg=b.kode_brg AND a.kode_satuan=b.kode_satuan)
                  JOIN mst_barang c ON (c.kode_brg=a.kode_brg)
                WHERE 1 = 1
                  AND c.kel_brg IN('OBAT', 'ALKES', 'ALKES KONSINYASI', 'OBAT KONSINYASI') 
                  AND (lower(c.komposisi) LIKE lower('%$q%') OR lower(c.nama_brg) LIKE lower('%$q%'))
                  AND a.kode_gk = $kode_gk AND DATE(a.reff_date) > DATE('NOW()')
                  AND DATE(a.trans_date) <= DATE('NOW()') AND c.is_logistik = 'f'
                  AND c.is_aktif = 't'
                GROUP BY a.kode_brg, c.nama_brg, c.kode_satuan, c.satuan_dosis, c.komposisi
                HAVING SUM(a.vol * b.isikecil) <> 0
                ORDER BY c.nama_brg";
        **/
        $sql = "SELECT a.kode_brg , c.nama_brg, c.kode_satuan
                FROM inventory_daily a
                  JOIN mst_barang c ON (c.kode_brg=a.kode_brg)
                WHERE c.kel_brg IN('OBAT', 'ALKES', 'ALKES KONSINYASI', 'OBAT KONSINYASI') 
                  AND (lower(c.komposisi) LIKE lower('$q%') OR lower(c.nama_brg) LIKE lower('$q%'))
                  AND a.kode_gk = $kode_gk 
                  AND c.is_logistik = 'f'
                  AND c.is_aktif = 't'
                GROUP BY a.kode_brg, c.nama_brg, c.kode_satuan
                ORDER BY c.nama_brg";                

        $rs  = $base->dbQuery($sql);

        $rets = array();
        while(!$rs->EOF)
        {
          $ret = array();
          $ret['value']=$rs->fields['nama_brg'];
          $ret['id']=$rs->fields['kode_brg'];
          $ret['satuan']=$rs->fields['kode_satuan'];
          $rets[] = $ret;
          $rs->moveNext();
        }
        echo json_encode($rets);
        exit;
      }

      function sub_apiCariDokter($base)
      {
        $q = $this->get_var('term');
        $sql = "SELECT pid,nama FROM list_dokter where lower(nama) like lower('%$q%') ORDER BY nama";
        $rs = $base->dbquery($sql);
        $rets = array();
        while(!$rs->EOF)
        {
          $ret = array();
          $ret['value']=$rs->fields['nama'];
          $ret['id']=$rs->fields['pid'];
          $rets[] = $ret;
          $rs->moveNext();
        }
        echo json_encode($rets);
        exit;        
      }


      function sub_apiCariObatDetail(&$base, $from_internal=false)
      {
        $kode_brg = $this->get_var('kode_brg');
        $parentId = $this->get_var('parentid');
        $asal = strtolower($this->get_var('asal'));
        $tanggal = date('Y-m-d');
        $dept = $this->get_var('dept');
        $firm_id = $this->get_var('firm_id');
        $hcid = intval($this->get_var('hcid'));
        $rm_peg = @intval($this->get_var('rm_peg'));
        $regpid = $this->get_var('regpid');
        
        if($asal=='otc')
          $periode_date = 'now()';
        else
          $periode_date = $this->_get_tanggal_periode_tarif($base,$regpid,'now()'); 

        $sqlp = "SELECT periode_id FROM periode_tarif WHERE periode_start <= '$periode_date' ORDER BY periode_start DESC limit 1";


          
        /** check di js juga **/
        /**
        if($dept=='') 
        {
            echo json_encode(array("error"=>"Departemen/Gudang pengeluaran barang belum dipilih"));
            exit;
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
            
            echo '<script>alert(\'You Cannot Add Item Confirmed Bill\');window.close();</script>';
            die;
          }
        }
        **/    
    

        $addsql = '';
        if(($asal=='ip' || $asal=='op'))
        {
          if(intval($hcid) <> 0 && $hcid==''){
             die(json_encode(array("status"=>"error", "msg"=>"$hcid:hcid nya kosong, silahkan di cek lagi")));
          }

          if ($firm_id!=0)
            $fgid = $base->dbGetOne("SELECT fgid FROM insurance_firm WHERE ifirm_id=$firm_id");
          else
            $fgid=-1;
            
          $addsql = ",(SELECT selling FROM mst_harga_perusahaan dd 
                  WHERE (dd.kode_brg=a.kode_brg AND dd.fgid=$fgid AND dd.hcid=$hcid) AND dd.periode_start <= '".$periode_date."' AND selling > 0 AND is_active = 't'
                  ORDER BY dd.periode_start DESC
                  LIMIT 1) AS harga_khusus, (SELECT periode_id FROM mst_harga_perusahaan dd 
                  WHERE (dd.kode_brg=a.kode_brg AND dd.fgid=$fgid AND dd.hcid=$hcid) AND dd.periode_start <= '".$periode_date."' AND selling > 0 AND is_active = 't'
                  ORDER BY dd.periode_start DESC
                  LIMIT 1) AS p_id_haarga_khusus";
        }
        else
        {
          $hcid = 0;
        }
                
        $filter = " AND c.kode_brg = '".$kode_brg."'";        
    
        if($asal=='otc' && $rm_peg!='') // untuk pasien OTC dan rm_peg nya harus ada masuk kondisi
        { 
          //check fgid pegawai
          $fgid_peg = $base->dbgetone("SELECT fgid FROM person WHERE pid = ".$rm_peg);
          $fgid_karyawan = $base->dbgetone("SELECT fgid FROM firm_group a, configs_rs b WHERE UPPER(TRIM(a.fgname)) = UPPER(TRIM(b.data)) AND b.confname='fgid_employe' ");
          $fgid_peg = $base->dbgetone("SELECT fgid FROM person WHERE pid = ".$rm_peg);
          if($fgid_peg > 0){
            $fgid = $fgid_peg;
            $addsql = ",(SELECT selling FROM mst_harga_perusahaan dd 
                    WHERE (dd.kode_brg=a.kode_brg AND dd.fgid=$fgid AND dd.hcid=0) AND dd.periode_start <= '".$periode_date."' 
                        AND selling > 0 AND is_active = 't'
                    ORDER BY dd.periode_start DESC
                    LIMIT 1) AS harga_khusus, (SELECT periode_id FROM mst_harga_perusahaan dd 
                    WHERE (dd.kode_brg=a.kode_brg AND dd.fgid=$fgid AND dd.hcid=0) AND dd.periode_start <= '".$periode_date."' 
                        AND selling > 0 AND is_active = 't'
                    ORDER BY dd.periode_start DESC
                    LIMIT 1) AS p_id_harga_khusus";
          } else if (intval($fgid_karyawan) > 0) {          
            $fgid = ($fgid_jp == '') ? $fgid_karyawan : $fgid_jp;
            $fgid = $fgid_karyawan;
            $addsql = ",(SELECT selling FROM mst_harga_perusahaan dd 
                    WHERE (dd.kode_brg=a.kode_brg AND dd.fgid=$fgid AND dd.hcid=0) AND dd.periode_start <= '".$periode_date."' 
                        AND selling > 0 AND is_active = 't'
                    ORDER BY dd.periode_start DESC
                    LIMIT 1) AS harga_khusus, (SELECT periode_id FROM mst_harga_perusahaan dd 
                    WHERE (dd.kode_brg=a.kode_brg AND dd.fgid=$fgid AND dd.hcid=0) AND dd.periode_start <= '".$periode_date."' 
                        AND selling > 0 AND is_active = 't'
                    ORDER BY dd.periode_start DESC
                    LIMIT 1) AS p_id_harga_khusus";
          }
        }

        $add_harga_kelas ="";
        if($asal=='ip')
        {
          $addsql = ",(SELECT selling FROM mst_harga_perusahaan dd 
                  WHERE (dd.kode_brg=a.kode_brg AND dd.fgid=1 AND dd.hcid=$hcid) AND dd.periode_start <= '".$periode_date."' 
                    AND selling > 0 AND is_active = 't'
                  ORDER BY dd.periode_start DESC
                  LIMIT 1) AS harga_khusus, (SELECT periode_id FROM mst_harga_perusahaan dd 
                  WHERE (dd.kode_brg=a.kode_brg AND dd.fgid=1 AND dd.hcid=$hcid) AND dd.periode_start <= '".$periode_date."' 
                    AND selling > 0 AND is_active = 't'
                  ORDER BY dd.periode_start DESC
                  LIMIT 1) AS p_id_harga_khusus";
        }

        if($fgid < 0 || $fgid=='')
        {
          $fgid = 1;
        }   
              
        if($this->get_var('all_item')!='yes') $having =" HAVING SUM(a.vol*b.isikecil) <> 0";

        $sql = "SELECT a.*,
              
                (SELECT selling FROM mst_harga_perusahaan dd 
                 WHERE (rtrim(dd.kode_brg)=trim(a.kode_brg) AND dd.fgid=$fgid AND dd.hcid=".$hcid.")  
                  AND dd.periode_start <= '".$periode_date."' AND selling > 0 AND is_active = 't'
                 ORDER BY dd.periode_start DESC
                 LIMIT 1) AS harga_std, (SELECT periode_id FROM mst_harga_perusahaan dd 
                 WHERE (rtrim(dd.kode_brg)=trim(a.kode_brg) AND dd.fgid=$fgid AND dd.hcid=".$hcid.")  
                  AND dd.periode_start <= '".$periode_date."' AND selling > 0 AND is_active = 't'
                 ORDER BY dd.periode_start DESC
                 LIMIT 1) AS p_id_harga_std
                 
                $add_harga_kelas $addsql
            FROM
            (
               SELECT a.kode_brg, c.nama_brg, c.kode_satuan,SUM(a.vol*b.isikecil) AS volume_sisa, c.satuan_dosis 
              FROM inventory_daily a
                  JOIN barang_satuan b ON (a.kode_brg=b.kode_brg AND a.kode_satuan=b.kode_satuan)
                  JOIN mst_barang c ON (c.kode_brg=a.kode_brg)
              WHERE 1=1
                  $filter
                  AND a.kode_gk=$dept AND a.reff_date > '$tanggal'
                  AND a.trans_date <= '$tanggal' AND c.is_logistik='f'
                  AND c.is_aktif='t'
              GROUP BY a.kode_brg, c.nama_brg, c.kode_satuan, c.satuan_dosis
              {$having}
              ORDER BY a.kode_brg,c.nama_brg
            ) a";

        #echo "<pre>".$sql."</pre>";
        $rs = $base->dbquery($sql);

        if(!$rs->EOF) while(!$rs->EOF) 
        {
          
          $harga = ($rs->fields['harga_kelas']=='' OR $rs->fields['harga_kelas']=='0')?$rs->fields['harga_std']:$rs->fields['harga_kelas'];       

          $periode_id = ($rs->fields['harga_kelas']=='' OR $rs->fields['harga_kelas']=='0')?$rs->fields['p_id_harga_std']:$rs->fields['p_id_harga_kelas'];       

          if(($asal=='ip' || $asal=='op'))
          {
            $harga_prsh = $rs->fields['harga_khusus'];
            $periode_id = $rs->fields['p_id_harga_khusus'];
          }
          
          if($parentId!='') $list_satuan = ($rs->fields['satuan_dosis']!='')?$rs->fields['kode_satuan'].' '.$rs->fields['satuan_dosis']:$rs->fields['kode_satuan'];
          
          else $list_satuan = $rs->fields['kode_satuan'];
               
          $satuan = explode(' ',$list_satuan);

          // Saya komen ya, because RSDH ga ngambil ke hna di mst_barang :D by Rahmat
          /*
          // kalau pegawai harga ambil dari hna + ppn (kalau di DB fieldnya : HNA)
                  if ($_SESSION['sessEmployee'][0]['norm'] < 0 && $_SESSION['sessEmployee'][0]['asal_pasien'] == 'OTC') {
                      $harga = $base->dbgetone("SELECT hna FROM mst_barang WHERE kode_brg = '".$rs->fields['kode_brg']."'");
                      $harga = round($harga, 0);
                      $harga_prsh = $harga;
                  }
                  */

          $sat = array();
          for($i=0;$i<count($satuan);$i++)
          {
             $data = explode(':', $satuan[$i]);
             $sat[$data[0]][] = $data[1];
          }
          
          $kode_satuan = json_encode($sat);
          
          $ret[] = array(
            'kode_brg'    => $rs->fields['kode_brg'],
            'vitem'     => $rs->fields['kode_brg'].'-'.$rs->fields['nama_brg'],
            'vstok'     => $rs->fields['volume_sisa'],
            'sat'     => $rs->fields['kode_satuan'],
            'harga'     => $harga,
            'harga_prsh'  => $harga_prsh,
            'periode_id'  => $periode_id,
            //'stok_akhir'  => $rs->fields['stok_akhir'],
            //'reff_date'     => $rs->fields['reff_date'],
            'kode_satuan'   => $rs->fields['kode_satuan'],
            'list_satuan'   => $kode_satuan,
            'regpid' => $regpid,
            'periode_date' => $periode_date,
            'asal' => $asal,
            'hcid' => $hcid,
            //'sql' => $sql,
          );
          
          $rs->moveNext();
        } 
        else 
        {
          if (!$from_internal)
            die(json_encode(array()));
          else
            return json_encode(array());
        }
        if (!$from_internal)
        {
          echo json_encode($ret);
          exit;
        }
        else
        {
          return $ret;
        }
        
      }


      function sub_apiCariPasienOTC($base)
      {
        $name_odc = $this->get_var('term');
        $is_emp = $this->get_var('is_emp');
        $addsql = "AND pid > 1";
        if ($is_emp=='true')
        {
          $addsql = "AND pid < 0";
        }
        $sql = "SELECT name_real as value, pid as id FROM person WHERE LOWER(name_real) LIKE LOWER(?) $addsql";
        $param = array("%".$name_odc."%");
        $rs = $base->db->execute($sql, $param);
        $ret = array();
        while (!$rs->EOF)
        {
          $ret[] = $rs->fields;
          $rs->moveNext();
        }
        echo json_encode($ret);exit;
      }


      function sub_apiCariSatuanRacikan($base) {
        $tipe = $this->get_var('from');
        $ret = array();
        $sql = "select distinct kode_satuan from barang_satuan where kode_brg like 'OBT00000' order by kode_satuan";
        $rs = $base->dbquery($sql);
        while (!$rs->EOF)
        {
          if ($tipe == 'dropdown')
          {
            $ret[] = array('name'=>$rs->fields['kode_satuan'], 'id'=>$rs->fields['kode_satuan']);
          }
          else
            $ret[] = $rs->fields['kode_satuan'];
          $rs->moveNext();
        }

        echo json_encode($ret);exit;
      }


      function sub_apiCariSatuanPakai($base) {
        #$base->db->debug = true;
        $q = $this->get_var('q');
        $kode_brg = $this->get_var('kode_brg');
        $satuan = $this->get_var('satuan');

        $satuan_list = $base->dbGetOne("SELECT (CASE WHEN satuan_dosis NOTNULL THEN 
                                                  UPPER(satuan_dosis) ||','|| UPPER(kode_satuan) ||','|| (SELECT data FROM configs_rs WHERE confname = 'satuan_obat_resep_elektronik')
                                                ELSE
                                                  UPPER(kode_satuan) ||','|| (SELECT data FROM configs_rs WHERE confname = 'satuan_obat_resep_elektronik')
                                                END)
                                        FROM mst_barang
                                        WHERE kode_brg = '$kode_brg'
                                        AND (CASE WHEN satuan_dosis NOTNULL THEN lower(satuan_dosis) <> lower(kode_satuan) ELSE TRUE END)");
        $ret = array();
        
        if ( $satuan_list ) 
        {
          $q = "SELECT field
                FROM ( SELECT unnest(string_to_array('$satuan_list',',')) as field ) as x
                WHERE x.field LIKE '$q%'";
          $r = $base->dbQuery($q);
          
          while (!$r->EOF)
          {
            $v = array('id'=>$r->fields['field'], 'value'=>$r->fields['field']);
            $ret[] = $v;
            $r->moveNext();
          }
        }

        echo json_encode($ret);
        exit;        
      }

      function sub_apiCariInstruksi($base) {
        $sql = "SELECT nama FROM mst_instruksi_tambahan ORDER BY mitid";
        $rs = $base->dbquery($sql);
        $arr = array();
        while (!$rs->EOF)
        {
          $arr[] = $rs->fields['nama'];
          $rs->moveNext();
        }
        echo json_encode($arr);
        exit;                
      }

      function _check_ok($base, $ok, $msg='', $json=true){
        if (!$ok)
        {
          if ($msg == '' && $this->debug_error_msg)          
          {
            $msg = @$base->db->errormsg();
          }
          elseif ($this->debug_error_msg)
          {
            $msg .= @$base->db->errormsg(); 
          }
          else
          {
            $msg = "Error, Check not passed";
          }
          @$base->db->rollbackTrans();
          if ($json) 
          {
            echo json_encode(array('status'=>'error', msg=>$msg));
            exit;
          }
          else die($msg);
        }
      }

      //todo: update daily dose saat save
      function sub_apiSave($base) {
        $ok = true;
        $data = $this->get_var('data');

        //check 1: regpid match pid
        //check 2: cek apakah pasien sudah discharge
        //check 3: rawin blm di confirm bill
        //check 4: check doble resepdaily
        //check 5: ada item ngga
        //check 6: chek daily dose sisa berap & sdh stop
        //check 7: 
        //check 8:
        //heck 4:                                 
        //$base->db->debug = true;

        //untuk resep dari daily dose
        $kode_trans_daily = intval($data['kode_trans_daily']);

        //begin transaction
        $base->kcfg['soft_error'] = true;
        $base->db->beginTrans();  
        $ok = true;      

        $rsnama = $base->dbquery("SELECT name_real AS nama,format_rm(pid) AS norm FROM person WHERE pid = ". intval($data['pid']));
        
        $data['regpid'] = intval($data['regpid']);
        if ($data['regpid'] > 0) //bukan OTC
        {
          $nama_pasien = $rsnama->fields['nama'];        
          $norm = $rsnama->fields['norm'];

          $sql = "SELECT bill_status, is_discharged, is_inpatient, pid,  ifirm_id 
          FROM regpatient WHERE regpid=? AND pid=?";
          $rs = $base->db->execute($sql, array($data['regpid'], $data['pid']));

          //check 1: regpid match pid
          if ($rs->fields['pid'] != $data['pid']) {
            echo json_encode(array("status"=>"error", "msg"=>"PID TIDAK MATCH  DENGAN REGPID!"));
            exit;
          }
          //check 2: cek apakah pasien sudah discharge
          if ($rs->fields['is_discharged'] == 't') {
            echo json_encode(array("status"=>"error", "msg"=>"Pasien sudah keluar, silakan muat ulang halaman untuk mengupdate data"));
            exit;            
          }
          //check 3: rawin blm di confirm bill
          else if ( $rs->fields['is_inpatient'] == 't' && $rs->fields['bill_status'] == 2 )
          {
            echo json_encode(array("status"=>"error", "msg"=>"Pasien sudah dikonfirmasi oleh perawat, silakan muat ulang halaman untuk mengupdate data"));
            exit;
          }
          //check 4: doble
          // untuk mencegah double input resep elektronik rawat jalan
          if($data['asal']=='op' && $this->get_var('md') != 'edit_resep' && $kode_trans_daily!='')
          {
            $cek_resep = $base->dbgetone("SELECT no_resep FROM transaksi WHERE kode_trans_daily = ".$kode_trans_daily);
            if($cek_resep!='')
            {
              $errmesg = 'Resep Elektronik sudah diproses pada no resep '.$cek_resep.'.';
              $this->_check_ok($base, false, $errmesg);
            }
          }          
        }
        else
        {
          # JIKA PASIEN OTC INSERT DULU KE regpatient
          if($data['asal']=='otc')
          {
            $nama_pasien = $data['nama_pasien'];        
            $norm = $rsnama->fields['norm'];

            $regpid = $base->dbGetOne("SELECT nextval('regpatient_regpid_seq') as kode");
            $data['regpid'] = $regpid;

            $rm = 0;
            $data['pid'] = $rm;

            $dr_id = $data['dr_id'];
            if ($dr_id == '') $dr_id = null;

            ///if ( intval($kode_trans_daily) ) {
            ///  $rm = $base->dbGetOne("SELECT b.pid FROM transaksi_daily a INNER JOIN regpatient b ON b.regpid = a.noreg WHERE a.kode_trans = $kode_trans_daily");
            ///  $dr_id = $base->dbGetOne("SELECT b.doctor_id FROM transaksi_daily a INNER JOIN regpatient b ON b.regpid = a.noreg WHERE a.kode_trans = $kode_trans_daily");
            ///}

            if ($data['tgl_lahir_otc'] == '') $data['tgl_lahir_otc'] = date('Y-m-d');

            if ($data['jk_o'] == '') $data['jk_o'] = 'f';

            /**      
            $sql = "INSERT INTO regpatient (regpid,pid,is_perjanjian,current_dept_nr,nama_bebas,doctor_id,is_discharged,discharge_date,create_id,modify_id,lahir_bebas,sex_bebas) 
                                  VALUES ($regpid,$rm,'f',57,'".$data['nama_pasien']."',".$dr_id.",'t','NOW()',".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",'".$data['tgl_lahir_otc']."','".$data['jk_o']."')";
            **/

            $sql = "INSERT INTO regpatient (regpid,pid,is_perjanjian,current_dept_nr,nama_bebas,doctor_id,is_discharged,discharge_date,create_id,modify_id,lahir_bebas,sex_bebas) 
                                  VALUES ($regpid,$rm,'f',57,?,?,'t','NOW()',".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",?,?)";

            //if($ok) $ok = $base->dbQuery($sql);
            $inp = array($data['nama_pasien'], $dr_id, $data['tgl_lahir_otc'], $data['jk_o']);
            if($ok) $ok = $base->db->execute($sql, $inp);
            //qery lg
            $sql = "SELECT bill_status, is_discharged, is_inpatient, pid,  ifirm_id FROM regpatient WHERE regpid=$regpid";
            $rs = $base->db->execute($sql);            
          }
          else
          {
            echo json_encode(array("status"=>"error", "msg"=>"Tidak ada data registrasi"));
            exit;          
          }          

        }

        //chek 5: ada item ngga
        if (count($data['item']) < 1)
        {
          echo json_encode(array("status"=>"error", "msg"=>"Tidak ada data input"));
          exit;          
        }

        if ($rs->fields['is_inpatient'] == 't') 
        {
          $current_bed_nr = $base->dbGetOne("select current_bed_nr from regpatient where regpid='".$data['regpid']."'");
          $kode_ruang   = $base->dbGetOne("select hcid from vhotel_bed where hbid=$current_bed_nr");
        } else {
          $kode_ruang = $base->dbGetOne("select current_dept_nr from regpatient where regpid=".$data['regpid']."");
        }                

        
        

        $nama_user   = $base->dbGetOne("select name_real from person where pid='".$_SESSION['userdata']->pid."'");
        $std_tuslah = $base->dbGetOne("SELECT data FROM configs WHERE confname='tuslah'");
        $regpid = $data['regpid'];
        $pid = $data['pid'];
        $ifirm_id = $rs->fields['ifirm_id'];
        $rawat_inap = $rs->fields['is_inpatient'];
        $tanggal = date('Y-m-d');
        

        $kode_gk = $data['dept'];
        $this->_lock_sql($base, $kode_gk);
        //$base->db->debug = true;

        $record = array();

        $record['status']    = 0;
        $record['kode_gk']     = $data['dept'];
        $record['kode_dr']     = $data['dr_id'];
        $record['dr_luar']     = $data['dokter'];
        //$record['total']     = $this->get_var('total'); ngisi'a di bawah
        $record['nama_pasien']   = $nama_pasien;  
        $record['notlp']   = $data['no_telp'];  

        $record['noreg']     = $regpid;
        $record['is_paid']     = 't';
        $record['is_paketrawat'] = 't';
        $record['is_perusahaan'] = ($ifirm_id!="")?'t':'f';
        //$record['noreg_new']   = $this->get_var('noreg_new');
        $record['modify_id']   = $_SESSION['userdata']->pid;
        $record['create_id']   = $_SESSION['userdata']->pid;
        //$record['total_nett']  = $data['total'];
        $record['asal_pasien']   = ($rawat_inap=='t')?'RAWAT INAP':'RAWAT JALAN';
        if($data['asal']=='otc') $record['asal_pasien']   = 'OTC';
        $record['norm']      = $base->dbGetOne("SELECT pid FROM regpatient WHERE regpid='".$regpid."'");
        $record['nama_pasien']   = $nama_pasien;
        $record['nama_user']   = $base->dbGetOne("select name_real from person where pid='".$_SESSION['userdata']->pid."'");
        //$record['keterangan']  = $this->get_var('keterangan');          
        $record['fgid_jp'] = $this->get_var('fgid_jp',0);
        $record['patient_otc_bpjs'] = $this->get_var('patient_otc_bpjs','f');
        $record['status_pasien'] = ($ifirm_id=="")?'PASIEN UMUM': 'PASIEN PERUSAHAAN';

        $record['no_resep'] = $this->_get_next_noresep($base, $regpid);

        if ($rawat_inap=='t') 
        {
          $current_bed_nr = $base->dbGetOne("select current_bed_nr from regpatient where regpid='".$regpid."'");
          //$kode_ruang   = $base->dbGetOne("select hcid from vhotel_bed where hbid=$current_bed_nr");
          $kode_ruang   = $data['hcid'];
        } 
        else 
        {
          //$kode_ruang = $base->dbGetOne("select current_dept_nr from regpatient where regpid=".$regpid."");
          $kode_ruang = 0;
        }

        $record['kode_ruang'] = $kode_ruang;
        $real_trans_date = 'now()';         
        $record['tanggal']  = $real_trans_date;


        $sqls = array();
        $sql  = "SELECT * FROM transaksi WHERE 1=2";
        $rst   = $base->dbquery($sql);
        $sql  = "SELECT * FROM transaksi_d WHERE 1=2";
        $rss  = $base->dbquery($sql);
          
        $record['kode_trans'] = $base->dbGetOne("select nextval('public.transapotik_seq'::text) as tid");
        if($kode_trans_daily != '')
        {
          $record['kode_trans_daily'] = $kode_trans_daily;
        }
        $sql = $base->db->getInsertSQL($rst,$record);      

        //print_r($record);echo $sql;
      
        $ok  = $base->dbquery($sql);
        $this->_check_ok($base, $ok);

        // masuk ke gl trans
        $rec_gl = array();
        $rec_gl['gttid'] = 10;
        $rec_gl['description'] = 'GS PID#'.$norm.' '.$nama_pasien;
        $rec_gl['modify_id']   = $_SESSION['userdata']->pid;
        $rec_gl['create_id']   = $_SESSION['userdata']->pid;
        $rec_gl['trans_date']  = 'now()';//$real_trans_date;
        $rec_gl['gcid']        = 1;
        $rec_gl['is_posted']   = 'f';
        $rec_gl['kode_gk']     = $record['kode_gk'];
        $rec_gl['other_id']    = $pid;
        $rec_gl['reff_id']     = intval($data['dr_id']);
        $rec_gl['regpid']      = $regpid;
        $rec_gl['reff_name']   = $nama_pasien;
        $rec_gl['reff_code']   = $record['no_resep'];
        
        $rs_gl = $base->dbquery("SELECT * FROM gl_trans WHERE 1=2");
        $sql_insert = $base->db->getInsertSQL($rs_gl,$rec_gl);
              
        if($ok)
          $ok  = $base->dbquery($sql_insert);

        $this->_check_ok($base, $ok);
        
        $gltid_curr  = $base->dbgetone("SELECT currval('gl_trans_gltid_seq')");
        $rs_gl_d_ins = $base->dbquery("SELECT * FROM gl_transdetail WHERE 1=2");
        
        //insert ke transaksi_d
        $sudah_pr = false;
        $zz = 1;        
        $datax = array();
        $datax_hdr_racikan = array();
        //loop
        foreach ($data['item'] as $k => $v) 
        {
          $raw = array();
          $raw = json_decode($v['header']['raw'], true);

          $rec = array();
          if($v['header']['dijamin']=='1'){
            $rec['harga_jaminan'] = $v['header']['harga_jual'];
          }else{
            $rec['harga_jaminan'] = 0;
          }          

          if($v['header']['satuanberi'] != '' && $v['header']['satuan'] != $v['header']['satuanberi'])
          {
              
              //$jum_pesan               = ceil($v['header']['qty']) / $isi_dosis[$k];
              //$rec['satuan_dosis']   = $v['header']['satuanberi'];
              //$rec['isi_dosis']    = $isi_dosis[$k];
              $jum_pesan               = ceil($v['header']['qty']);
              $rec['satuan_dosis']   = '';
              $rec['isi_dosis']    = 0;            
          }
          else 
          {
              
              $jum_pesan               = ceil($v['header']['qty']);
              $rec['satuan_dosis']   = '';
              $rec['isi_dosis']    = 0;
          }
          
          $rec['kode_brg']   = $v['header']['kode_brg'];
          if ($rec['kode_brg'] == '') //racikan
          {
            $rec['kode_brg'] = 'OBT00000';
            //todo racikan
          }
          
          if ($rec['kode_brg'] != 'OBT00000')
          {
            $rec["puyer"] = 0; //bukan hdr racikan
            if($v['header']['harga_jual']==0 || $v['header']['harga_jual'] =='' || $v['header']['harga_jual'] == 'null')
            {
              $ok = false;
              $errmsg = $base->getLang('Belum ada harga Untuk item') .': '. $v['header']['nama_brg'];
              $this->_check_ok($base, $ok, $errmsg);
            }
          }


          $rec['kode_trans']   = $record['kode_trans'];
          $rec['kode_trans_d'] = $base->dbgetOne("select nextval('public.transapotik_d_seq'::text) as tdid");
          $kode_trans_d        = $rec['kode_trans_d'];
          $rec['periode_id']   = $raw['periode_id'];
          $rec['banyak']       = ceil($v['header']['qty']);
          //bila versi racikan adalah qty anak x header
          //di check lagi di bawah

          $rec['embalase']     = $v['header']['tuslah'];          
          $rec['kode_satuan']  = $v['header']['satuan'];
          $rec['is_dijamin']   = $v['header']['dijamin'] == "1" ? 't' : 'f';
          $rec['nama_barang']  = $v['header']['kode_brg'].'-'.$v['header']['nama_brg'];          
          $rec['harga_satuan'] = $v['header']['harga_jual'];
          if (intval($rec['harga_satuan']) == 0) $rec['harga_satuan'] = $v['header']['subtotal'] / $rec['banyak'];
          $rec['jumlah']       = ($rec['banyak']*$rec['harga_satuan']) + $rec['embalase'];          
          if (intval($rec['jumlah']) == 0) $rec['jumlah'] = $v['header']['subtotal']; //kemungkinan puyer          
          
          $rec['gttid_type']   = $rec['kode_trans_d'];          
          //$rec['hargaratarata']= $base->dbGetOne("select get_avg_value_new('".$v['header']['kode_brg']."','".$v['header']['satuan']."')");
          if ($rec['kode_brg'] != 'OBT00000')
          {
            $rec['hargaratarata'] = $rec['harga_satuan'];
            $rec["is_apotik"] = 't';
            $rec["is_order"] = 'f';
          }
          else
          {
            $rec['hargaratarata'] = 0;
            $rec["is_apotik"] = 'f';
          }
          $rec['signa'] = $v['header']['signa'];
          $rec['waktu_minum'] = $v['header']['waktuberi'];
          $rec['peringatan'] = $v['header']['instruksi'];
          $rec['waktu_minum_tambahan'] = $v['header']['acdc'];
          $rec['satuan_pakai'] = $v['header']['satuanberi'] == '' ? $v['header']['kode_satuan']:$v['header']['satuanberi'];
          
          $rec['kode_gk_obat'] = $record['kode_gk'];
          //apotek
          $rec['bphid']   = 16;          
          //# CEK JIKA BARANG LOGISTIK MAKA BPHID = 43
          //$sqc = "SELECT b.is_log,c.is_consignee FROM mst_barang a, mst_golongan b, mst_kel_brg c WHERE a.kode_golbrg = b.kode_golongan AND a.kel_brg=c.kel_brg AND a.kode_brg = '".$rec['kode_brg']."'";
          //$rschek = $base->dbquery($sqc);
          //$is_log = $rschek->fields['is_log'];
          //$is_consignee = $rschek->fields['is_consignee'];
          //if($is_log == 't') $rec['bphid']   = 43;          

          if($kode_trans_daily != '')
          {
            $ok = $base->dbQuery("UPDATE transaksi_daily_d 
                                  SET telah_diberi= COALESCE(telah_diberi,0) + ".ceil($rec['banyak'])." 
                                  WHERE kode_brg='".$rec['kode_brg']."' AND kode_trans=$kode_trans_daily");
            $rec['kode_trans_d_daily'] = $base->dbGetone("SELECT kode_trans_d FROM transaksi_daily_d WHERE kode_trans='{$kode_trans_daily}' AND kode_brg='{$rec['kode_brg']}'");
          }          

          if ($rec['kode_brg'] != 'OBT00000')
          {
            $rec['avg'] = $base->dbGetOne("SELECT get_avg_value_new('".$rec['kode_brg']."','".$rec['kode_satuan']."')");
            $sql_stok_real = "SELECT get_valid_qty('{$rec['kode_brg']}', '{$rec['kode_satuan']}', '{$record['kode_gk']}') AS stok";
            $rs_stok_real = $base->dbquery($sql_stok_real);
            $banyak_stok = $rs_stok_real->fields['stok'];
          }
          else
          {
            $rec['nama_barang'] = $v['header']['nama_brg'];
            $rec['avg'] = 0;
            $banyak_stok = $jum_pesan;                         
            $rec['periode_id'] = $base->dbgetone("SELECT MAX(periode_id) FROM periode_tarif WHERE periode_start <= now() ");
          }
          
          if ($rec['periode_id'] == '')
          {
            $rec['periode_id'] = $base->dbgetone("SELECT MAX(periode_id) FROM periode_tarif WHERE periode_start <= now() ");
          }

          if($banyak_stok < $jum_pesan)
          {
            $ok = false;
            $msg_error = 'Stok '.$rec['nama_barang'].' tidak mencukupi ('.$banyak_stok .'<'. $jum_pesan.'). Proses Gagal ! ';
            $this->_check_ok($base, $ok, $msg_error);
          }         

          $sql_insert = $base->db->getInsertSQL($rss,$rec);

          if($ok)
            $ok  = $base->dbquery($sql_insert);

          $this->_check_ok($base, $ok, 'gagal insert transaksi detail!.'.json_encode($rec));   

          if($is_consignee=='t')
          {
            if($ok AND !$sudah_pr)
            {
                  $kode_spbgk      = $base->dbGetOne("select get_next_kode_pr('PR PHARMACY')");
                  $kode_po         = $base->dbGetOne("select nextval('spb_gudang_kecil_kode_po_seq') as kode");

                  $ok = $base->dbquery("INSERT INTO spb_gudang_kecil(kode_spbgk,kode_po,tgl_spbgk,keterangan, status,total, kode_gk, petugas_peminta, create_id, modify_id, is_purchase, is_obat, kode_trans, is_inpatient) VALUES('".$kode_spbgk."',$kode_po,'".date('Y-m-d')."','Auto PR konsinyasi','1',0,1,'".trim(sprintf("%99s",$_SESSION['userdata']->real_name))."',".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",'t','t',".$record['kode_trans'].", 't')");
                  $sudah_pr = true;
            }

            $kode_spbgk_d    = $this->_get_next_po_ruang_detail($kode_spbgk,$zz++);
            $status          = 2;
            $harga_beli = $base->dbGetone("SELECT harga_beli FROM mst_barang WHERE kode_brg='".$rec['kode_brg']."'");
            $obatsupplier = $base->dbQuery("SELECT harga, disc_persen, kode_supp FROM obatsupplier WHERE is_supplier_utama='t' AND kode_brg='".$rec['kode_brg']."'");
            $harga_beli = ($obatsupplier->fields['harga']!='')?$obatsupplier->fields['harga']:$harga_beli;
            $diskon_supp = ($obatsupplier->fields['disc_persen']=='')?0:$obatsupplier->fields['disc_persen'];
            $subtotal_pr = $harga_beli * $rec['banyak'];
            if($ok){
                 $sql = "INSERT INTO spb_gudang_kecil_d 
                  (kode_spbgk_d, kode_po, kode_spbgk, kode_brg, kode_satuan,
                   banyak, harga_dasar, sub_total, status_item, 
                   kode_gk_ruangan, is_approve,discount_persen,kode_satuan_awal, keterangan_detail_pr, kode_supp)
            VALUES('".$kode_spbgk_d."',".$kode_po.",'".$kode_spbgk."','".$rec['kode_brg']."','".$rec['kode_satuan']."',
                   ".$rec['banyak'].",".$harga_beli.",".$subtotal_pr.",".$status.",
                   1,'f',".$diskon_supp.",'".$rec['kode_satuan']."','Auto PR konsinyasi','".$obatsupplier->fields['kode_supp']."')";
            $ok  = $base->dbquery($sql);    
            }
          }

          $rec['kode_gk'] = $record['kode_gk'];
          $rec['qty'] = $rec['banyak'];          

          if ($rec['kode_brg'] != 'OBT00000')
          {
            $datax['items'][] = $rec;
            $data_debug[] = $rec;
          }
          else
          {
            //ga ada update ke inventory_daily,
            //manual insert gl_transdetail
            $rec6 = array();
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

            $coa_racikan = 5373;
            
            # header puyer / racikan
            $rec6['gltid']           = $gltid_curr;
            $rec6['gttid']           = 10;
            $rec6['coaid']           = $coa_racikan;
            $rec6['vol']             = 0;
            $rec6['kode_satuan']     = $rec['kode_satuan'];
            $rec6['credit']          = 0;
            $rec6['credit_curr']     = 0;
            $rec6['detailnote']      = $rec['nama_barang'];
            $rec6['create_id']       = $rec6['modify_id'] = $_SESSION['userdata']->pid;
            $rec6['trans_date']      = 'now()';
            $rec6['gcid']            = 1; # selalu 1
            $rec6['gttid_type']      = $rec['kode_trans_d']; # kode_trans_d di transaksi_d
            $rec6['kode_brg']        = 'OBT00000'; # OBT00000 khusus puyer
            $rec6['kode_gk']         = $record['kode_gk']; # kode_gk combo departemen
            $rec6['reff_id']         = NULL;
            $rec6['regpid']          = $regpid;
            $rec6['reff_code']       = $record['no_resep'];
            $rec6['other_reff_code'] = $nama_pasien; # nama pasien
            $rec6['other_value']     = ceil($rec['banyak']); # untuk puyer, vol nya
            //$arr_date                = explode('-',$this->get_var('tanggal'));
            //$t                       = date('Y-m-d',strtotime($arr_date[2].'-'.$arr_date[1].'-'.$arr_date[0]));                         
            $date                    = strtotime(date("Y-m-d", strtotime($tanggal )) . " +2 week");
            $rec6['reff_date']       = date('Y-m-d',$date); # expired date puyer: 2 minggu stlh trans_date
            $rec6['other_id']        = $record['norm']; # pid pasien
                
            $sql = $base->db->getInsertSql($rs_gl_d_ins, $rec6);
            if($ok) $ok = $base->dbQuery($sql);
            $data_debug[] = $rec6;

            //===insert anak racikan ke transaksi_puyer_d
            $sql = "SELECT * FROM transaksi_puyer_d WHERE 1=2";
            $rsp = $base->dbquery($sql);
            //print_r($v['child']);
            
            //cari anak racikan
            foreach ($v['child'] as $kk=>$vv)
            {
              $rec3 = array();
              $rawchild = json_decode($vv['raw'], true);
              # anak puyer
              $kode_trans_d_d              = $base->dbGetOne("SELECT nextval('transaksi_puyer_d_kode_trans_d_d_seq') as kode");
              $rec3["kode_trans"]          = $rec['kode_trans'];
              $rec3["kode_trans_d"]        = $rec['kode_trans_d'];
              $rec3["kode_brg"]            = $vv['kode_brg'];

              # $rec3["banyak"]              = ($v[5] != $v[22]) ? $banyak : $v[4];

              $rec3["banyak"]              = ceil($vv['qty']);
              $rec3["jumlah"]              = $vv['subtotal'];# ($v[4]*$v[6]) + $v[7]; # masukan apa adanya
              //di transaksi_puyer_d vol sesuai resep, di gl_trasndetail vol sesuai pengeluaran

              $rec3["harga_satuan"]        = $vv['harga_jual'];
              $rec3["embalase"]            = $vv['tuslah'];
              $rec3["kode_satuan"]         = $vv['satuan'];
              $rec3["biaya_pasien"]        = $base->dbGetOne("SELECT selling FROM mst_harga_perusahaan dd WHERE (rtrim(dd.kode_brg)=rtrim('".$vv['kode_brg']."') AND dd.fgid=1 AND dd.hcid=0) LIMIT 1");
              //$rec2["is_dijamin"]          = $vv['dijamin'];
              $rec3["nama_barang"]         = $vv['kode_brg'] .'-'.$vv['nama_brg'];
              $rec3["kode_trans_d_d"]      = $kode_trans_d_d;
              $rec3["tuslah"]              = 0;
              $rec3["hargaratarata"]       = 0;
              $rec3["kode_gk_obat_puyer"]  = $record['kode_gk'];
              $rec3["selisih_edit_puyer"]  = '';
              $rec3["kode_satuan_default"] = $vv['satuanberi'];
              $rec3["qty_konversi"]        = 0;//($konversi[0] == '') ? 0 : $konversi[0];              

              //print_r($rec3);

              $sql = $base->db->getInsertSql($rsp, $rec3);
              if($ok) $ok = $base->dbQuery($sql);

              //===gl_transdetail anak racikan===============

              $raw = $rawchild;
              $rec9 = array();
              if($vv['dijamin']=='1'){
                $rec9['harga_jaminan'] = $vv['harga_jual'];
              }else{
                $rec9['harga_jaminan'] = 0;
              }          

              if($vv['satuanberi'] != '' && $vv['satuan'] != $vv['satuanberi'])
              {
                  $jum_pesan               = ceil($vv['qty']);
                  $rec9['satuan_dosis']   = '';
                  $rec9['isi_dosis']    = 0;            
              }
              else 
              {                  
                  $jum_pesan               = ceil($vv['qty']);
                  $rec9['satuan_dosis']   = '';
                  $rec9['isi_dosis']    = 0;
              }
              
              $rec9['kode_brg']   = $vv['kode_brg'];
              
              if($vv['harga_jual']==0 || $vv['harga_jual'] =='' || $vv['harga_jual'] == 'null')
              {
                $ok = false;
                $errmsg = $base->getLang('Belum ada harga Untuk item') .': '. $vv['nama_brg'];
                $this->_check_ok($base, $ok, $errmsg);
              }

              $rec9['subid']        = $kode_trans_d_d; //khusus anak racikan reff ke id transaksi_puyer_d
              $rec9['kode_trans']   = $record['kode_trans'];
              $rec9['periode_id']   = $raw['periode_id'];
              $rec9['banyak']       = $rec3["banyak"];
              if ($this->is_anak_racikan_kali_header)
              {
                $rec9['banyak'] *= $rec['banyak'];//qty anak x qty header
              }
              $rec9['qty']          = $rec9["banyak"];
              $rec9['embalase'] = $vv['tuslah'];
              $rec9['harga_satuan'] = $vv['harga_jual'];
              $rec9['kode_satuan']  = $vv['satuan'];
              $rec9['is_dijamin']   = $vv['dijamin'] == "1" ? 't' : 'f';
              $rec9['nama_barang']  = $vv['kode_brg'].'-'.$vv['nama_brg'];
              $rec9['jumlah']       = ($rec9['banyak']*$rec9['harga_satuan']) + $rec9['embalase'];          
              $rec9['gttid_type']   = $rec['kode_trans_d'];          
              $rec9['hargaratarata'] = $rec9['harga_satuan'];
              //$rec['signa'] = $vv['signa'];
              //$rec['waktu_minum'] = $vv['waktuberi'];
              //$rec['peringatan'] = $vv['instruksi'];
              //$rec['waktu_minum_tambahan'] = $vv['acdc'];
              $rec9['satuan_pakai'] = $vv['satuanberi'] == '' ? $vv['kode_satuan']:$vv['satuanberi'];
              //$rec9["is_apotik"] = 't';
              $rec9['kode_gk_obat'] = $record['kode_gk'];
              $rec9['kode_gk'] = $record['kode_gk'];
              //apotek
              $rec9['bphid']   = 16;  
              //input array gl_transdetail
              $datax['items'][] = $rec9;        
            }
          }                  
        }

        $this->_check_ok($base, $ok, 'Error after transaksi_d');

        //gl_transdetail untuk selain racikan
        if ($ok)
        {
          require_once($base->kcfg['basedir'] . 'templates/v5/modules/inventory/inventory_transaction/inventory_transaction.php');        
          $app = new inventory_transaction($base);
          $datax['regpid'] = $regpid;
          $datax['pid'] = $pid;
          $datax['gttid'] = 10;
          $datax['begin_trans'] = false;
          $datax['lock_trans'] = false;
          $datax['reff_code'] = $record['no_resep'];;
          $datax['other_reff_code'] = $nama_pasien;
          $datax['gltid'] = $gltid_curr;
          $datax['post_gl'] = false;
          $datax['check_pid'] = true;

          //create gl_transdetail & update inventory_daily
          $ok = $app->inventory_min($base, $datax,'boolean');            
        }

        $this->_check_ok($base, $ok, 'Error after gl_transdetail');        



        if ($ok)
        {
          //debug
          //$base->db->rollbackTrans();          
          $base->db->commitTrans();
          echo json_encode(array("status"=>"ok", "id"=>$record['kode_trans'],"url"=>$base->kcfg['relpath'], "data"=>''));
        }
        else
        {
          echo json_encode(array("status"=>"error", "msg"=>"Error Save"));
        }
        exit;
      }

      function sub_apiGetResep($base)
      {
        //global $ADODB_FETCH_MODE;  
        //$ADODB_FETCH_MODE = ADODB_FETCH_ASSOC;  
        $kode_trans = intval($this->get_var('kode_trans'));
        $sql = "SELECT *,to_char(tanggal,'DD-MM-YYYY') AS tanggalx, to_char(tgl_resep,'DD-MM-YYYY') AS tgl_resepx FROM transaksi WHERE kode_trans=$kode_trans";
        $rs = $base->dbquery($sql);
        if ($rs->EOF)
        {
          $ret = array('status'=>'error', 'msg'=>'Resep tidak ditemukan');
          echo json_encode($ret);
          exit;
        }
        $regpid = $rs->fields['noreg'];
        $header = $rs->fields;
        $data_pasien = $this->sub_apiGetPatient($base, false, $regpid);
        //detail
        $sql = "SELECT * FROM transaksi_d WHERE kode_trans=$kode_trans ORDER BY kode_trans_d";
        $rs = $base->dbquery($sql);
        while (!$rs->EOF)
        {
          if ($rs->fields['kode_brg'] != 'OBT00000')
          {
            //$child[] = $rs->fields;
            $data_pasien['rawdetail'][] = $rs->fields;
          }
          else
          {
            //cari anak racikan
            $sql = "SELECT * FROM transaksi_puyer_d WHERE kode_trans={$kode_trans} AND kode_trans_d={$rs->fields['kode_trans_d']}";
            $rss = $base->dbquery($sql);
            $puyer = array();
            while (!$rss->EOF)
            {
              $puyer[] = $rss->fields;
              $rss->moveNext();
            }
            $rs->fields['child'] = $puyer;
            $data_pasien['rawdetail'][] = $rs->fields;
          }
          $rs->moveNext();
        }

        $data_pasien['rawdata'] = $header;



        echo json_encode($data_pasien);
        exit;
      }

      //todo: msh ada yg kosong ...
      function sub_apiGetDailyDose($base)
      {
        //global $ADODB_FETCH_MODE;  
        //$ADODB_FETCH_MODE = ADODB_FETCH_ASSOC;  
        $kode_trans = intval($this->get_var('kode_trans'));
        $sql = "SELECT *,to_char(tanggal,'DD-MM-YYYY') AS tanggalx, to_char(tgl_resep,'DD-MM-YYYY') AS tgl_resepx FROM transaksi_daily WHERE kode_trans=$kode_trans";
        $rs = $base->dbquery($sql);
        if ($rs->EOF)
        {
          $ret = array('status'=>'error', 'msg'=>'Resep tidak ditemukan');
          echo json_encode($ret);
          exit;
        }

        $regpid = $rs->fields['noreg'];
        $header = $rs->fields;
        $data_pasien = $this->sub_apiGetPatient($base, false, $regpid);
        //simulasi vars from api
        $this->P['asal'] = $data_pasien['asal'];
        $this->P['firm_id'] = $data_pasien['ifirm_id'];
        $this->P['regpid'] = $data_pasien['regpid'];
        $this->P['hcid'] = intval($data_pasien['hcid']);        
        $this->P['dept'] = $data_pasien['kode_gk'];   

        //detail
        $sql = "SELECT * FROM transaksi_daily_d WHERE kode_trans=$kode_trans ORDER BY kode_trans_d";
        $rs = $base->dbquery($sql);
        $i = 0;
        while (!$rs->EOF)
        {
          $kode_brg = $rs->fields['kode_brg'];
          //chek bila sudah STOp maka skip
          if ($rs->fields['status']=='2')
          {
            $rs->moveNext();
            continue;
          }

          //chek bl jumlah total shh cukup mk skip
          $qty = @floatval($rs->fields['banyak']);
          $sat = $rs->fields['kode_satuan'];
          $freq = @floatval($rs->fields['jumlah']);
          $jmlhari = $rs->fields['duration'];          
          $jdtotal = @intval($base->dbGetOne("select COALESCE(sum(b.banyak),0)
                  from transaksi a, transaksi_d b
                  where a.kode_trans = b.kode_trans
                  and a.kode_trans_daily = ".$rs->fields['kode_trans']."
                  and b.kode_brg = '".$kode_brg."'"));    
          $total = strtolower($rs->fields['kode_satuan']) == strtolower($rs->fields['satuan_dosis']) ? round($qty*$jmlhari,0) : round($qty,0);      
          if ($jdtotal >= $total)
          {
            //echo "{$rs->fields['kode_brg']} $jdtotal === $qty <br>";
            $rs->moveNext();
            continue;            
          }

          $jmltoday = @intval($base->dbGetOne("select COALESCE(sum(b.banyak),0)
                  from transaksi a, transaksi_d b
                  where a.kode_trans = b.kode_trans
                  and a.kode_trans_daily = ".$rs->fields['kode_trans']."
                  and b.kode_brg = '".$kode_brg."'
                  and DATE(a.tanggal) = DATE(NOW())"));          
          if ($jmltoday > 0)
          {
            $rs->moveNext();
            continue;                        
          }

          if ($rs->fields['kode_brg'] != 'OBT00000')
          {
            //$child[] = $rs->fields;
            
            //simulate GET
            $this->P['kode_brg'] = $rs->fields['kode_brg'];
            $data_brg = $this->sub_apiCariObatDetail($base, true);
            /**
            foreach ($data_brg as $k=>$v)
            {
              $rs->fields[$k] = $v;
            }
            **/
            $rs->fields['detail'] = $data_brg[0];
            $data_pasien['rawdetail'][] = $rs->fields;            
          }
          else
          {
            //cari anak racikan
            $sql = "SELECT * FROM transaksi_daily_puyer_d WHERE kode_trans={$kode_trans} AND kode_trans_d={$rs->fields['kode_trans_d']}";
            $rss = $base->dbquery($sql);
            $puyer = array();
            while (!$rss->EOF)
            {
            //simulate GET
              $this->P['kode_brg'] = $rss->fields['kode_brg'];
              $data_brg = $this->sub_apiCariObatDetail($base, true);              
              $rss->fields['detail'] = $data_brg[0];
              $puyer[] = $rss->fields;
              $rss->moveNext();
            }
            $rs->fields['child'] = $puyer;
            $rs->fields['detail'] = array('vstok'=>0, 'harga'=>0);
            $data_pasien['rawdetail'][] = $rs->fields;
          }
          $rs->moveNext();
          $i++;
        }

        $data_pasien['rawdata'] = $header;



        echo json_encode($data_pasien);
        exit;
      }

      function sub_chooseDailyDose($base)
      {
        #if($_SESSION['userdata']->pid=='1')$base->db->debug =true;
        $tpl = $base->_get_tpl('modules/apotek/transaksi_farmasi_daily_dose_list_ri.html');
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

        if ($this->get_var('tipe') == 'rawin')
        {
          $addsql .= " AND a.type_data IN ('1','3')";
          $hide0 = '';
          $hide1 = '';
        }
        elseif($this->get_var('tipe') == 'rajal')
        {
          $addsql .= " AND a.type_data ='2'";
          $hide0 = '<!--';
          $hide1 = '-->';          
        }        
        

        $sql = "SELECT a.kode_trans,a.nama_pasien,a.tanggal, a.create_time,a.no_resep,c.regpid as noreg,f.class_name,f.room_location,
              c.ifirm_id,e.name_real as dokter,c.no_reg,f.hcid,c.doctor_id as dr_id,c.current_bed_nr as hbid, c.pid,
                      g.name_short,c.is_inpatient,a.kode_gk, a.resep_manual, a.type_data, d.kode_trans_daily AS resep_hari_ini,
              (CASE WHEN e.pid=0 THEN c.sex_bebas ELSE p.sex END) as jk,
                      (CASE WHEN e.pid=0 THEN c.lahir_bebas ELSE p.date_birth END) as datebirth,
                      (CASE WHEN e.pid=0 THEN AGE(DATE(c.reg_date), c.lahir_bebas) ELSE AGE(DATE(c.reg_date), p.date_birth) END) as usia,
                      (CASE WHEN e.pid=0 THEN c.ph_nr_bebas ELSE p.ph_nr END) as ph_nr
              FROM transaksi_daily a
              JOIN regpatient c ON (a.noreg_new=c.no_reg)
              JOIN person e ON (a.kode_dr=e.pid AND is_doctor='t')
              LEFT JOIN vhotel_allbed f ON (c.current_bed_nr = f.hbid)
              LEFT JOIN department g ON (g.did=c.current_bed_nr)
                      LEFT JOIN (SELECT kode_trans_daily FROM transaksi 
                        WHERE kode_trans_daily>0 AND date(tanggal)=date(NOW()) GROUP BY kode_trans_daily) d ON(a.kode_trans=d.kode_trans_daily)
              LEFT JOIN person p ON p.pid = c.pid
              WHERE a.is_done='f' AND c.is_discharged='f' AND a.is_draft='f'  $addsql       
              ORDER BY resep_hari_ini DESC,a.create_time DESC";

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
                  //$rs = $p->Execute($sql,($base->kcfg['maxnum']),($base->kcfg['maxnum']));
                  $rs = $p->Execute($sql,10,10);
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
              $ifirm_name = '';
            }
            else 
            {
              $tipe = 'PASIEN PERUSAHAAN';
              $ifirm_name = $this->get_firm_name($base,$rs->fields['ifirm_id']);
            }
            $dr_luar = $this->_get_doctor_name($base, $rs->fields['dr_id']);

            if($rs->fields['jk']=='m') $jk = $base->getLang('Laki-laki');
            else $jk = $base->getLang('Perempuan');

            $fungsi = "<a href=\"javascript:void(0);\" onclick=\"NewWindow('cetak.php?mod=resep_pasien_noheader&cmd=print_copy_resep_baru&from=copy&&kode_trans=".$rs->fields['kode_trans']."&".MYSID."', 'copy_resep', 600, 600, 'yes');\"><img src=\"../../../../images/icon/print[1].gif\" style=\"float:none\" border=\"0\" title=\"Print Copy Resep\" alt=\"Print Copy Resep\"></a>";

            $fungsi .= "<a href=\"javascript:void(0);\" onclick=\"popFullScreen('index5.php?mod=v5_only#m/patient/patient_medication/medication_chart/?pid=".$rs->fields['pid']."&regpid=".$rs->fields['noreg']."');\"><img src=\"../../../../images/charmap.gif\" style=\"float:none;\" border=\"0\" title=\"Medication Chart\" alt=\"Medication Chart\"></a>";

            $tpl->assignDynamic('row', array(
              'selected'     => $no==1?' selected="1"' : '',
              'vno'      => $no++,
              'vtgl'         => date("Y-m-d",strtotime($rs->fields['tanggal'])),
              'vnoresep'     => $rs->fields['no_resep'],
              'vnorm'      => $this->get_medical_record_id($rs->fields['pid']),
              'vno_reg'    => $rs->fields['no_reg'],
              'vnamapasien'  => $rs->fields['nama_pasien'],
              'udd_non_udd'  => $rs->fields['type_data'] == '3' ? '[HOME MED]' : '[UDD]',
              'vdokter'      => $rs->fields['dokter'],
              'vkelas'       => $rs->fields['class_name'],
              'vkamar'       => $rs->fields['room_location'],
              'vstatus'      => $rs->fields['status'],
              'vno_telp'       => $rs->fields['ph_nr'],
              'vasal'        => $asal,
              'vtipe'        => $tipe,
              'vdept'        => $vdept,
              'vpenjamin'      => $ifirm_name,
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
                        'status'         => ($rs->fields['resep_hari_ini']=='')?'':'style="color: green;"',
              'VFUNGSI'      => $fungsi,
              'HIDE0'         => $hide0,
              'HIDE1'         => $hide1,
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
        
          $tpl->assign(array(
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
              'HIDE0'         => $hide0,
              'HIDE1'         => $hide1,            
          ));
        
          $tpl->echoParsedPage();
      }

      function sub_chooseDailyDoseRJ($base)
      {
        #if($_SESSION['userdata']->pid=='1')$base->db->debug =true;
      $tpl = $base->_get_tpl('modules/apotek/transaksi_farmasi_daily_dose_list.html');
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
        
      //if($this->get_var('dolist')=='t')
      //{
        $addsql = '';
        if($start_date!='' && $end_date!='')
        {
          $addsql .= " AND DATE(a.tanggal) BETWEEN date('$start_date') AND date('$end_date')";
        }
        
        if($norek!='')
        {
          $addsql .= " AND c.no_reg='$norek'";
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
                    (CASE WHEN e.pid=0 THEN c.ph_nr_bebas ELSE p.ph_nr END) as ph_nr, get_department_name(c.current_dept_nr) AS dept
            FROM transaksi_daily a
            JOIN regpatient c ON (a.noreg_new=c.no_reg)
            JOIN person e ON (a.kode_dr=e.pid AND is_doctor='t')
            LEFT JOIN vhotel_allbed f ON (c.current_bed_nr = f.hbid)
            LEFT JOIN department g ON (g.did=c.current_bed_nr)
            LEFT JOIN person p ON p.pid = c.pid
            WHERE 1=1 AND a.is_draft IS NOT TRUE $addsql       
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
              $ifirm_name = '';
            }
            else 
            {
              $tipe = 'PASIEN PERUSAHAAN';
              $ifirm_name = $this->get_firm_name($base,$rs->fields['ifirm_id']);
            }
            $dr_luar = $this->_get_doctor_name($base, $rs->fields['dr_id']);
            
                    $fungsi  ='<img src="images/acknowledge.png" title="Acknowledge Recipe" onclick="acknowledge('.$rs->fields['kode_trans'].',\''.$rs->fields['no_resep'].'\',\''.$rs->fields['type_data'].'\');" style="cursor:pointer;" />';
                    #$fungsi .='<img src="images/print16x16_green.png" title="Print Nota Resep" onclick="print_nota_resep('.$rs->fields['kode_trans'].');" style="cursor:pointer;" />';
                    // $fungsi .='<img src="images/icon/printButton.png" title="Print Copy Resep" onclick="print_copy_resep('.$rs->fields['kode_trans'].');" style="cursor:pointer;" />';
            
            $fungsi .= "<a href=\"javascript:void(0);\" onclick=\"NewWindow('cetak.php?mod=resep_pasien_noheader&cmd=print_copy_resep_baru&from=copy&&kode_trans=".$rs->fields['kode_trans']."&".MYSID."', 'copy_resep', 600, 600, 'yes');\"><img src=\"images/icon/print[1].gif\" style=\"float:left;\" border=\"0\" title=\"Print Resep\" alt=\"Print Resep\"></a>";
            //$fungsi .='<img src="images/icon/documents.gif" title="Free Text Copy Resep" onclick="free_text_copy_resep('.$rs->fields['kode_trans'].');" style="cursor:pointer;" /> &nbsp;';

            if($rs->fields['jk']=='m') $jk = $base->getLang('Laki-laki');
            else $jk = $base->getLang('Perempuan');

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
      
        $tpl->echoParsedPage();
      }  


      //check apakah ada resep daily
      function sub_checkDailyDose($base) 
      {
        //lsg 22 nya
        //$tipe = $this->get_var('tipe');
          $sql = "SELECT a.kode_trans FROM transaksi_daily a
            JOIN transaksi_daily_d b ON (a.kode_trans=b.kode_trans)
            JOIN regpatient c ON (a.noreg_new=c.no_reg)
            LEFT JOIN (SELECT kode_trans_daily FROM transaksi 
                  WHERE kode_trans_daily>0 AND date(tanggal)=date(NOW())) d ON(a.kode_trans=d.kode_trans_daily)
            WHERE c.is_discharged='f' AND (b.banyak*b.duration::integer) > b.telah_diberi AND a.type_data IN ('1','3') AND a.is_done IS NOT TRUE AND b.status <> '2' AND a.is_draft IS NOT TRUE";
          $ret = $base->dbGetone($sql);
          $arr['ip'] = $ret;

          //op
          $sql = "SELECT COUNT(no_resep) FROM transaksi_daily a
            INNER JOIN regpatient c ON (a.noreg_new=c.no_reg)
            LEFT JOIN transaksi_daily_d b ON (a.kode_trans=b.kode_trans)
            LEFT JOIN mst_barang d ON (b.kode_brg=d.kode_brg) 
            WHERE a.is_done='f' AND c.is_discharged='f' AND a.is_draft='f' AND a.is_acknowledge='f' AND a.type_data='2'";
          $ret = $base->dbGetone($sql);
          $arr['op'] = $ret;

        
        echo json_encode($arr);
        exit;
      }

	  }




    auto_exec(__FILE__);
