<?php
/**
 * @author MegaLoman
 * created by developer <developer@yahoo.com> 29 Aug 2015 10:32 WIB
*/
loadClass('navbar.teranavbar');
loadClass('dateparse');

class optik extends Rajal_pengkajian
{
	var $tpl = "";
	var $modname = "Rajal Optik";
	var $page_msg = "";

		//parameter 'base' is a caller class that extends base class
	function optik(&$base,$submenu="")/*{{{*/
	{
	    if (!defined("BASE_LOADED")) die("Rajal Optik: base class not loaded");

	    //run parent's constructor
	    $this->Modules();

	    if (method_exists($this,"sub_$submenu"))
	    {
	      $func = "sub_$submenu";
	      $this->$func($base);
	    }
	    else htmldie("optik: no submenu '$submenu' function");
	    return $this;
	}/*}}}*/

	function sub_controller($base)/*{{{*/
  	{
        $submenu = $this->get_var('cmd');
        if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu)))
        {
        	$func = "sub_$submenu";
        	$this->$func($base);
        }
        else return $this->sub_view_flow($base);
  	}/*}}}*/

	function sub_view_flow($base)/*{{{*/
	{

		$tpl = $base->_get_tpl('module_flow.html');
		$tpl->assign('IMG','optik');
		$this->info_rs($base,$tpl);
		$this->tpl =& $tpl;
	}/*}}}*/

  	function sub_optik_menu($base)/*{{{*/
  	{
	    $tpl = $base->_get_tpl("top_menu.html");
	    $tpl->defineDynamicBlock('lst');
	    $menus = array(
				$base->getLang('Daftar Pasien Poli Mata') 		=> array('pasien_terdaftar.png','?mod=optik&cmd=list_poli_mata&' . MYSID),
				$base->getLang('Resep Kacamata') 				=> array('eyeglasses.png','?mod=optik&cmd=optik_controllpanel&' . MYSID),
			//	$base->getLang('Report') 						=> array('report.png','?mod=optik&cmd=report_optik&' . MYSID),
				$base->getLang('Report')	=> array('laporan.png', array(
					$base->getLang('Penjualan Frame & Aksesoris Kacamata')	=> '?mod=optik&cmd=laporan_penjualan_barang&' . MYSID,
					$base->getLang('Laporan Penjualan Lensa')	=> '?mod=optik_kasir&cmd=laporan_tambah_komponen&from=optik&' . MYSID,
				)),	
				);


	    $this->set_topmenu($menus,$tpl);
	    $this->tpl =& $tpl;

  	}/*}}}*/

	function sub_laporan_penjualan_barang($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('filter_laporan_penjualan_barang.html');
        $jenis_pasien = $this->get_var('jenis_pasien');
		
    $dp = New DateParse;
		$sql = "SELECT nama_pabrik, kode_pabrik 
				FROM mst_pabrik
				ORDER BY LOWER(nama_pabrik)";
		$rspabrik  = $base->dbquery($sql);
		$cb_pabrik = $rspabrik->GetMenu2('kodePabrik',$this->get_var('kodePabrik', 'ALL'),true,false,0,'class="textbox" id="kodePabrik"');
		
        $sql = "(SELECT 'ALL' AS name_real, '' AS create_id)
        		UNION
    			(SELECT b.name_real, a.create_id::VARCHAR 
				FROM transaksi a INNER JOIN person b ON a.create_id = b.pid  
            	GROUP BY b.name_real, a.create_id)
                ORDER BY name_real";
		$rsuser  = $base->dbquery($sql);
		$cb_user = $rsuser->GetMenu2('kodeUser',$this->get_var('kodeUser', ''),false,false,0,'class="textbox" id="kodeUser"');

    $sqljp = "SELECT nama_jenis, mjpid FROM mst_jenis_pasien ORDER BY mjpid";
    $rsjp = $base->dbQuery($sqljp);
		
        
		$sql = "SELECT nama_supp, kode_supp 
				FROM mst_supplier
				ORDER BY LOWER(nama_supp)";
		$rsSupp  = $base->dbquery($sql);
		$cb_pbf = $rsSupp->GetMenu2('kodeSupp',$this->get_var('kodeSupp', 'ALL'),true,false,0,'class="textbox" id="kodeSupp"');
		
		$sql = "(SELECT '---- ALL -----' as ifirm_name, -3 as ifirm_id)
				UNION ALL
				(SELECT '-------- UMUM ---------' as ifirm_name, -1 as ifirm_id)
				UNION ALL
				(SELECT '---- ALL PENJAMIN -----' as ifirm_name, -2 as ifirm_id)
				UNION ALL
				(SELECT ifirm_name, ifirm_id 
				FROM insurance_firm
				WHERE is_penjamin IS TRUE
				ORDER BY LOWER(ifirm_name))";
		$rsPenjamin  = $base->dbquery($sql);
		$cb_penjamin = $rsPenjamin->GetMenu2('kodePenjamin',$this->get_var('kodePenjamin', '-3'),false,false,0,'class="textbox" id="kodePenjamin"');
		
		$sql = "SELECT otoritas_d AS nama_ruang, kode_otoritas_d AS kode_ruang 
				FROM mst_otoritas_d 
				ORDER BY LOWER(otoritas_d),otoritas_d";
		$rsKodeGK  = $base->dbquery($sql);
		$cb_ruangan = $rsKodeGK->GetMenu2('kodeGk',$this->get_var('kodeGk', 'ALL'),true,false,0,'class="textbox" id="kodeGk"');
		
		$sql = "(SELECT 'ALL' AS name_formal, '' AS did)
        		UNION
        		(SELECT name_formal, did::VARCHAR
				FROM department 
				--WHERE dept_type IN('0','1') AND is_del IS NOT TRUE
                WHERE is_dept_list IN ('2','3') AND  is_del = FALSE AND is_inactive = FALSE)
				ORDER BY name_formal";
		$rsKodePoli  = $base->dbquery($sql);
		$cb_poli = $rsKodePoli->GetMenu2('kodePoli',$this->get_var('kodePoli', ''),false,false,0,'class="textbox" id="kodePoli"');
	
		$sql = "SELECT golongan,kode_golongan 
				FROM mst_golongan 
				ORDER BY golongan";
		$rsKodeGol = $base->dbquery($sql);
		$cb_gol = $rsKodeGol->GetMenu2('kodeGol',$this->get_var('kodeGol', 'ALL'),true,false,0,'class="textbox" id="kodeGol"');
		
		$sql = "(SELECT 'ALL' AS kel_brg, '' AS id)
        		UNION
				(SELECT kel_brg, REPLACE(kel_brg, '&', '||') AS id
				FROM mst_kel_brg 
				WHERE kel_brg IN ('AKSESORIS OPTIK', 'FRAME OPTIK', 'KACAMATA BACA & APHAKIA'))
				ORDER BY kel_brg";
		$rsKodeKat = $base->dbquery($sql);
		$cb_kat = $rsKodeKat->GetMenu2('kodeKat',$this->get_var('kodeKat', ''),false,false,0,'class="textbox" id="kodeKat"');
		
		$sql = "(SELECT 'ALL' AS nama, '' AS pid)
        		UNION
        		(SELECT nama,pid::VARCHAR
				FROM list_dokter 
				WHERE pid IN (SELECT a.pid FROM emp a, doctor_dept b WHERE b.empid = a.empid AND b.did IN (9, 307)))
				ORDER BY nama";
		$rsdokter = $base->dbquery($sql);
		$cb_dokter = $rsdokter->GetMenu2('kodedokter',$this->get_var('kodedokter', ''),false,false,0,'class="textbox" id="kodedokter"');
		
		//--6.Table Lokasi Barang di RS kedoya diisi dengan Commodity
		$sql_lokasi= "select keterangan,kode_lokasi from mst_lokasi ORDER BY keterangan"; 
		$rs_lokasi=$base->dbQuery($sql_lokasi); 
    		$comb_lokasi=$rs_lokasi->getMenu2('lokasi',$lokasi,true,0,true,'class="textbox" id="lokasi"');
		$tpl->assign(array(
		 	'Periode' 				=> $base->getLang('Periode'),
			'Jenis Laporan' 		=> $base->getLang('Jenis Laporan'),
			'Pabrik' 				=> $base->getLang('Pabrik'),
			'PBF'	 				=> $base->getLang('Suplier/PBF'),
			'Penjamin'				=> $base->getLang('Penjamin'),
			'Gudang' 				=> $base->getLang('Gudang'),
			'Poliklinik' 			=> $base->getLang('Departemen/Poliklinik'),
			'Golongan' 				=> $base->getLang('Golongan'),
			'Kategori' 				=> $base->getLang('Kategori'),
			'Dokter' 				=> $base->getLang('Dokter'),
			'Asal Pasien' 			=> $base->getLang('Asal Pasien'),
			'Nama Obat' 			=> $base->getLang('Nama Barang'),
			'Detail/Rekap' 			=> $base->getLang('Detail/Rekap'),
			'ASKES/NON ASKES' 		=> $base->getLang('Fornas/Non Fornas'),
			'Kategori Generik Obat' => $base->getLang('Generik/Non Generik'),
			'Nomor Rekam Medis' 	=> $base->getLang('Nomor Rekam Medis'),
			'Nama Pasien' 			=> $base->getLang('Nama Pasien'),
			'Nomor Registrasi' 		=> $base->getLang('Nomor Registrasi'),
			
			'tgl1'					=> $this->get_var('tgl1', date('d-m-Y')),
			'tgl2'					=> $this->get_var('tgl2', date('d-m-Y')),
			
			'ALL'					=> $base->getLang('All'),
			
            'Laporan Penjualan Obat' 						=> $base->getLang('Laporan Penjualan Frame & Aksesoris Kacamata'),
            'Laporan Penjualan Obat Per Pasien' 			=> $base->getLang('Laporan Penjualan Frame & Aksesoris Kacamata Per Pasien'),
            'Laporan Penjualan Obat Per Penjamin' 			=> $base->getLang('Laporan Penjualan Frame & Aksesoris Kacamata Per Penjamin'),
            'Laporan Penjualan Obat Per Dokter' 			=> $base->getLang('Laporan Penjualan Frame & Aksesoris Kacamata Per Dokter'),
            'Laporan Penjualan Obat Per Departemen/Poliklinik' => $base->getLang('Laporan Penjualan Frame & Aksesoris Kacamata Per Departemen/Poliklinik'),
            'Laporan Penjualan Obat Per Golongan Barang' 	=> $base->getLang('Laporan Penjualan Frame & Aksesoris Kacamata Per Golongan Barang'),
            'Laporan Penjualan Obat Per Kategori Barang' 	=> $base->getLang('Laporan Penjualan Frame & Aksesoris Kacamata Per Kategori Barang'),
            'Laporan Penjualan Obat Psikotropika' 			=> $base->getLang('Laporan Penjualan Frame & Aksesoris Kacamata Psikotropika'),
            'Laporan Penjualan Obat Narkotika' 				=> $base->getLang('Laporan Penjualan Frame & Aksesoris Kacamata Narkotika'),
            'Laporan Penjualan Obat Per Pabrik' 			=> $base->getLang('Laporan Penjualan Frame & Aksesoris Kacamata Per Pabrik'),
            'Laporan Penjualan Obat Per Suplier/PBF' 		=> $base->getLang('Laporan Penjualan Frame & Aksesoris Kacamata Per Suplier/PBF'),
            'Laporan Penjualan Obat Per Dokter dan Per Pabrik' => $base->getLang('Laporan Penjualan Frame & Aksesoris Kacamata Per Dokter dan Per Pabrik'),
	    'Laporan Penjualan Obat Per Commodity Barang' 	=> $base->getLang('Laporan Penjualan Frame & Aksesoris Kacamata Per Commodity Barang'),
			
			'CB_PABRIK'		=> $cb_pabrik,
            'CB_USER'       => $cb_user,
			'CB_PBF'		=> $cb_pbf,		
			'CB_PENJAMIN'	=> $cb_penjamin,	
			'CB_RUANGAN'	=> $cb_ruangan,
			'CB_POLI'		=> $cb_poli,
			'CB_GOL'		=> $cb_gol,
			'CB_KAT'		=> $cb_kat,
			'CB_DOK'		=> $cb_dokter,
			
			'RAWAT INAP'	=> $base->getLang('Rawat Inap'),
			'RAWAT JALAN'	=> $base->getLang('Rawat Jalan'),
			'OTC'			=> $base->getLang('OTC'),
			
			'VITEM'			=> '',
			
			'ASKES'			=> $base->getLang('Fornas'),
			'NON ASKES'		=> $base->getLang('Non Fornas'),
			
			'Generik'		=> $base->getLang('Generik'),
			'Non Generik'	=> $base->getLang('Non Generik'),
			
			'VRM'			=> '',
			'VNAMA'			=> '',
			'VREG'			=> '',
			
			'Detail'		=> $base->getLang('Detail'),
			'Rekap'			=> $base->getLang('Rekap'),
			'Comodity'		=> $base->getLang('Commodity'),
      'CB_COM'    => $comb_lokasi,

      'VH'    => '<select name="h" id="h">'.$dp->get_combo_option_hour(date('H')).'</select>',
      'VI'    => '<select name="i" id="i">'.$dp->get_combo_option_minute(date('i')).'</select>',
      'VH2'    => '<select name="h2" id="h2">'.$dp->get_combo_option_hour(date('H')).'</select>',
      'VI2'    => '<select name="i2" id="i2">'.$dp->get_combo_option_minute(date('i')).'</select>',
       'JEN_PAS' => $base->getLang('Jenis Pasien'),
      'CB_JENPAS' => $rsjp->getMenu2('jenis_pasien', $jenis_pasien, true, false, 0, 'class="textbox" id="jenis_pasien"'),
      'VFROM' => 'optik',
		));
		
        $this->tpl = $tpl;          
	}/*}}}*/

  	function sub_optik_controllpanel($base)/*{{{*/
  	{
			$d = new Dateparse();
			
  		$tpl = $base->_get_tpl('panel_resep_kacamata.html');
			$tpl->defineDynamicBlock('row');
			#echo $_SESSION['userdata']->is_perawat; 
			// if($_SESSION['userdata']->pid == 1) $base->db->debug = true;
			$tgl1 = $this->get_var('tgl1');
			$tgl2 = $this->get_var('tgl2');
			$doctor_id = $this->get_var('doctor_id');
			$tgl1X = dateparse::iddate2isodate($tgl1);
			$tgl2X = dateparse::iddate2isodate($tgl2);
			$resep_system = $base->dbGetone("select data from configs_rs where confname='resep_kacamata_system_base' ");

			$addsql = "";
			if($tgl1!='' && $tgl2!=''){
				$addsql .= " AND DATE(rk.resep_date) >= DATE('".$tgl1X."') AND DATE(rk.resep_date)<=DATE('".$tgl2X."') ";
			} elseif ($tgl1!='' && $tgl2=='') {
				$addsql .= " AND DATE(rk.resep_date) >= DATE('".$tgl1X."')";
			} elseif ($tgl1=='' && $tgl2!='') {
				$addsql .= " AND DATE(rk.resep_date) <= DATE('".$tgl2X."')";
			} else {
				$addsql .= "";
			}

			if ($doctor_id)
				$addsql .= " AND p.doc_id = ".$doctor_id;

  		$sql_resep = "SELECT rk.*, get_name(p.doc_id) name_real,
											(CASE WHEN reg.pid = 0 THEN reg.nama_bebas ELSE get_name(reg.pid) END) as nama_pasien,
											reg.pid as pid,
												'OD UCVA    : '||od_dv_ucva||'\n' 
											'OD Spheris : '||od_dv_spher||'\n' 
											'OD Cyl     : '||od_dv_cyl||'\n' 
											'OD Axis    : '||od_dv_axis||'\n'
											'OD ADD    : '||add||'\n'
											'OD BCVA    : '||od_dv_bcva||'\n'
											'OS UCVA    : '||os_dv_ucva||'\n'   
											'OS Spheris : '||os_dv_spher||'\n' 
											'OS Cyl     : '||os_dv_cyl||'\n' 
											'OS Axis    : '||os_dv_axis||'\n'
											'OS ADD    : '||add_os||'\n'
											'OS BCVA    : '||os_dv_bcva||'\n' 
											as resep   
										FROM resep_kacamata rk 
											LEFT JOIN resep_kacamata_doc_config p ON (rk.doc_id::integer=p.id) 
											LEFT JOIN regpatient reg ON (reg.regpid=rk.regpid)
										WHERE 1=1 $addsql 
										ORDER BY rk.resep_date ASC";
										
			// $this->myprint_r($sql_resep);
			
			$rs_resep = $base->db->Execute($sql_resep);
			
			if ($rs_resep->EOF)
	    {
	      $tpl->assign('row','');
	    }
	    $no=1;
	    $idx=0;
	    if(!$rs_resep->EOF){

	    	while(!$rs_resep->EOF)
				{
					$tpl->assignDynamic('row',array(
						'VNo'          =>$no++,
						'VTanggal'     =>substr($d->dbtstamp2stringlong($rs_resep->fields['resep_date']),0,-3),
						'VPasien'      =>$rs_resep->fields['nama_pasien'],
						'VRM'          =>$this->get_medical_record_id($rs_resep->fields['pid']),
						'VNomor_Resep' =>($resep_system=='t')?$rs_resep->fields['no_resep']:$rs_resep->fields['no_resep_manual'],
						'VDokter'      =>$rs_resep->fields['name_real'],
						'VDetail_Resep'=>$rs_resep->fields['resep'],
						'VFUNGSI'      =>($rs_resep->fields['is_taken']=='f')?'<a href="#" class="list_resep" id="resep_'.$idx++.'" data-resep="'.$rs_resep->fields['rkid'].'" data-resep_no="'.$rs_resep->fields['no_resep'].'">Belum diambil</a>':'Sudah diambil',
						));
					$tpl->parseConcatDynamic('row');
					$rs_resep->moveNext();
				}

	    }

	    $sqld = "SELECT nama, pid FROM list_dokter WHERE pid IN (SELECT a.pid FROM emp a, doctor_dept b WHERE b.empid = a.empid AND b.did IN (9, 303, 307)) ORDER BY UPPER(nama)";
		$rsd = $base->dbQuery($sqld);
			
			$tpl->assign(array(
				'tgl1' 		=> $tgl1,
				'tgl2' 		=> $tgl2,
				'CBDOKTER'	=> $rsd->getMenu2('doctor_id', $doctor_id, true, false, 0, ' class="textbox" id="doctor_id"'),
				'SID'  		=> MYSID,
			));

	    $this->tpl = $tpl;
  	}/*}}}*/

  	function sub_receipt_taken($base)/*{{{*/
  	{

  		$rkid = $this->get_var('rkid');
  		$no_resep = $this->get_var('no_resep');

  		$sqlupdate="UPDATE resep_kacamata set is_taken='t'  WHERE rkid=$rkid";
  		$ok = $base->dbQuery($sqlupdate);

  		if($ok){
  			$ret = true;
  			$msg = "Update berhasil";
  		}else{
  			$ret = false;
  			$msg = "Update Gagal";
  		}
  		$return = array(
  			'success'=>$ret,
  			'message'=>$msg,
  			);

  		echo json_encode($return);
  		die();

  	}/*}}}*/

  	function sub_list_poli_mata($base)/*{{{*/
    {		
		#$base->db->debug=true;
		// if(($this->get_var('mod') == 'bloodbank_order') || ($this->get_var('mod') == 'hemodialisa_order')) {
		// 	$tpl = $base->_get_tpl('patient_list_optik.html');
		// 	$vsearch = $this->get_var('search');
		// } else {
		    if($this->get_var('cetak')=='yes')
                $tpl = $base->_get_tpl('print_list_patient.html');
            else
			    $tpl = $base->_get_tpl('patient_list_optik.html');
			$vsearch = $this->get_var('search');
		// }
				
        if ($this->get_var('xls') == 'yes')
        {
			$tpl->defineDynamicBlock(array('row','search'));
			$tpl->Assign('search','');
          
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=purchase_order.xls');
			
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
		$d = new dateparse;
        
		// $is_lab = $this->get_var('is_lab');
		// $is_rmedik = $this->get_var('is_rmedik');
		// $is_inp = $this->get_var('is_inp');
		// $is_mcu = $this->get_var('is_mcu');
		// $is_igd = $this->get_var('is_igd');
		// $is_bebas = $this->get_var('is_bebas');
		
        if (!$this->Q['d'] || !$this->Q['m'] || !$this->Q['y'])
        {
            $this->Q['d'] = date('d',time());
            $this->Q['m'] = date('m',time());
            $this->Q['y'] = date('Y',time());
        }

        $dsearch = "{$this->Q['y']}-{$this->Q['m']}-{$this->Q['d']}";

        if ($this->Q['cmd'] == 'archive') //list pasien masuk per tgl
        {
            $addsql = " AND b.reg_date='{$dsearch}'";
        }
        else //current pasien rawat list
        {
            $addsql = " AND b.is_discharged='f'";
        }
				
        $now = date('Y-m-d');
		$dt = $this->fill_date_options($base,$tpl);		
		
		$tpl->assign(array(
			'DATE' => $d->isodate2string($dt['start']).' - '.$d->isodate2string($dt['end']),			
		));
		
		$did_optik = $base->kcfg['did_optik'];
		
		$kosong ="<tr align=\"center\" style=\"BACKGROUND-COLOR:#F5F5F5\"><td align=\"center\" colspan=\"9\"><font color=\"maroon\"><em>".$base->getLang('Tidak ada pasien yang dirawat')."<em></font></td></tr>";
		//echo $vsearch."<br>";
	
		if($vsearch == '') {
			$sql = 'SELECT		b.doctor_id,a.pid
							--,x.name_real AS nama_dokter
							,a.name_real,
                            a.name_family,a.name_marga,a.pid,a.addr_str,a.addr_str1,a.sex,b.ifirm_id,
                            b.regpid,b.reg_date,b.current_dept_nr,b.is_inpatient,b.is_icu,
                            (SELECT c.name_short FROM department c WHERE c.did=b.current_dept_nr) as dept,                            
                            b.nama_bebas,b.alamat_bebas,b.sex_bebas,b.current_bed_nr,
							b.surat_jamin_masuk
							,b.surat_jamin_nomor,b.urutan,a_counter,v_counter, a.old_rm
                        FROM person a,regpatient b
							--,person x
                        WHERE 1=2';
			$rs = $base->dbQuery($sql);
			$tpl->assign('PREVNEXT','');
			$kosong ="<tr align=\"center\" style=\"BACKGROUND-COLOR:#F5F5F5\"><td align=\"center\" colspan=\"9\"><font color=\"maroon\"><em>".$base->getLang('Lakukan Pencarian Pasien')."<em></font></td></tr>";
    	} 
		else 
		{
		   $sql = "SELECT	b.doctor_id,a.pid,a.name_real
		   					--,x.name_real AS nama_dokter
							, a.name_family,a.name_marga,a.pid,a.addr_str,addr_str1,a.sex,b.ifirm_id,
	                        b.regpid,b.reg_date,b.current_dept_nr,b.is_inpatient,b.is_icu,
	                        (SELECT c.name_short FROM department c WHERE c.did=b.current_dept_nr) as dept,                            
							b.nama_bebas,b.alamat_bebas,b.sex_bebas,b.current_bed_nr,
							b.surat_jamin_masuk,b.surat_jamin_nomor,b.urutan,a_counter,v_counter, a.old_rm
	               FROM 	person a,regpatient b
				   			--,person x
	               WHERE   	
				   			--x.pid = b.doctor_id AND
				   			b.current_dept_nr in ($did_optik) AND
	                        a.pid=b.pid $addsql 
							AND b.is_perjanjian='f'
			";		
			// searching pasien
			$no_rm = str_replace("-","",$this->get_var('no_rm'));
			$sql .= ($no_rm!='')?" AND a.pid=".$no_rm:"";
			
			$old_rm = $this->get_var('old_rm');
			$sql .= ($old_rm!='')? " AND a.old_rm like '%".$old_rm."%'"  : "";
			
			$nama = strtolower($this->get_var('nama'));
			
			if($nama!='') {
				if (strlen($nama)<3)
				{			  			  		  
				  die('<script language="javascript">
							alert(\''.$base->getLang('Pencarian berdasar nama minimal harus 3 huruf').'.\');
							window.location.replace(\'?mod=optik&cmd=list_poli_mata&'.MYSID.'\');
						</script>');		  
				}
			}
			$sql .= ($nama!='')?" AND ((lower(a.name_real) like '%%".$nama."%%') or (lower(a.name_family) like '%%".$nama."%%') or (lower(b.nama_bebas) like '%%".$nama."%%'))":"";
			$ortu = strtolower($this->get_var('ortu'));
			$sql .= ($ortu!='')?" AND ((lower(a.ayah) like '%%".$ortu."%%') or (lower(a.ibu) like '%%".$ortu."%%'))":"";
			
			$alamat = strtolower($this->get_var('alamat'));
			
			$sql .= ($alamat!='')?" AND lower(a.addr_str1) like '%%".$alamat."%%'":"";
			$nohp = $this->get_var('nohp');
			$sql .= ($nohp!='')?" AND a.mobile_nr = '".$nohp."'":"";		
			$date_birth = $this->get_var('date_birth');		
			$sql .= ($date_birth!='')?" AND date(a.date_birth) = '".$date_birth."'":"";
				
			$sql .= ($is_inp!='') ? " AND is_inpatient='$is_inp'" : "";
			$sql .= ($is_inp=='f') ? " AND b.current_dept_nr <> '27'" : "";
			
			$sql .= ($is_igd=='t')? " AND b.current_dept_nr = '18'":"";	
			
			$sql .= ($is_mcu=='t')? " AND b.current_dept_nr = '27'" : "";
			
			$sql .= ($is_bebas=='t') ? " AND a.pid='0'" : "";
			$sql .= ($is_bebas=='f') ? " AND a.pid<>'0'" : "";
			
			$current_dept_nr = $this->get_var('did');
			$sql .= ($current_dept_nr!='')?" AND b.current_dept_nr=".$current_dept_nr:"";
			
			$sql .= " AND DATE(b.reg_date) BETWEEN DATE('".$dt['start']."') AND DATE('".$dt['end']."') ";
			
			$order_by = $this->get_var('order_by',5);
			
			// iwenk : test dulu diganti order_by
			//if($order_by=='') $sql .= " order by date(b.reg_date) desc";
			if($order_by=='') $sql .= " order by (SELECT c.name_short FROM department c
	         		WHERE c.did=b.current_dept_nr), date(b.reg_date) desc";				
			
			else {
				switch($order_by)
				{
					case 1 : $sql .= " order by a.pid, date(b.reg_date) desc";break;							
					case 2 : $sql .= " order by lower(a.name_real), date(b.reg_date) desc";break;
					case 3 : $sql .= " order by lower(a.addr_str1), date(b.reg_date) desc";break;
					case 4 : $sql .= " order by (SELECT c.name_short FROM department c 
												WHERE c.did=b.current_dept_nr), date(b.reg_date) desc";break;
					case 5 : $sql .= " order by b.reg_date desc";break;
				}
			}
			
			$sql .= ", b.urutan";		
			$rss= $base->db->Execute($sql);		  
			$no_rm = $this->get_var('no_rm');
			$s .= ($no_rm!='')?"&no_rm=".$no_rm:"";
			$old_rm = $this->get_var('old_rm');
			$s .= ($old_rm!='')?"&old_rm=".$old_rm:"";
			$nama = $this->get_var('nama');
			$s .= ($nama!='')?"&nama=".$nama:"";
			$ortu = $this->get_var('ortu');
			$s .= ($ortu!='')?"&ortu=".$ortu:"";
			$alamat = $this->get_var('alamat');
			$s .= ($alamat!='')?"&alamat=".$alamat:"";
			$nohp = $this->get_var('nohp');
			$s .= ($nohp!='')?"&nohp=".$nohp:"";
			$date_birth = $this->get_var('date_birth');
			$s .= ($date_birth!='')?"&date_birth=".$date_birth:"";
			$day = $this->get_var('d'); $d2 = $this->get_var('d2');
			$m = $this->get_var('m'); $m2 = $this->get_var('m2');
			$y = $this->get_var('y'); $y2 = $this->get_var('y2');		
			$s .= "&d=$day&m=$m&y=$y&d2=$d2&m2=$m2&y2=$y2";
			 		 				  
			  if($rss=='') {								
			  	die('<script language="javascript">					
						window.location.replace(\'?mod=optik&cmd=list_poli_mata'.$s.'&'.MYSID.'\');
					</script>');
			  }
			  
			  $count_row= $rss->RecordCount();
			  	
	            if($this->get_var('cetak')!='yes')
	            {
	                $p = new TeraNavbar($base);
	    			$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
	    			$l= "";
	    			$links = $p->getlinks("all","on");
	    			if($count_row > $base->kcfg['maxnum'])
	    			{
	    				for ($y = 0; $y < count($links); $y++)
	    					{
	    						$l .= $links[$y] ."&nbsp;&nbsp;";
	    					}
	    					$tpl->assign('PREVNEXT', $l);
	    				}else{
	    				$tpl->assign('PREVNEXT','');
	    			}
	            }
	            else
	            $rs = $base->dbQuery($sql);
				
			} // end if search
	        		
	        if ($rs->EOF)
	        {
	            $tpl->assign('row','');
	            $tpl->assign('KOSONG',$kosong);
	        }else{
	            $tpl->assign('KOSONG','');
	        }	
			
	        $xx = @intval($this->get_var('row') * $base->kcfg['maxnum']) + 1;
	        while (!$rs->EOF)        
	        {        			
	        	// VISIT INFORMATION -- Iwenk		        	        	
			/*$tipe_2=$this->get_admit_type_outpatient($base,$rs->fields['pid']);		
			if($tipe_2=='Rawat Jalan'){				
				$nilai_2='V'.$rs->fields['v_counter'];					
			}				
			$tipe_3=$this->get_admit_type_inpatient($base,$rs->fields['pid']);		
			if($tipe_3=='Rawat Inap'){				
				$nilai_2='A'.$rs->fields['a_counter'];			
			}
			echo $nilai_2;*/
			if($rs->fields['v_counter']!="")
				$nilai_2="V".$rs->fields['v_counter'];
			else
				$nilai_2="A".$rs->fields['a_counter'];		
			// END VISIT iNFORMATION --iwenk
			
				if($rs->fields['is_inpatient']=='t')
				{
					// $sqlx ="SELECT b.room_prefix||''||b.room_nr as ruang
					$sqlx ="SELECT ( c.class_name||' / '||b.room_prefix||' / '||a.bed_prefix )  as ruang
								FROM hotel_bed a
									JOIN hotel_room b ON (b.hrid=a.hrid)
									JOIN hotel_class c ON (c.hcid=b.hcid)
								WHERE a.hbid=".$rs->fields['current_bed_nr'];
					#$rsx = $base->dbGetOne($sql);
					$vdept = $base->dbGetOne($sqlx);				
				}
				else
				{ 	
					$vdept = $rs->fields['dept'];
				}

	            $nama1=ucwords($rs->fields['name_real'])."&nbsp;".ucwords($rs->fields['name_marga']);
	            $nama2=$rs->fields['nama_bebas'];
	            $href1="?mod=patient_select&pid={$rs->fields['pid']}&regpid={$rs->fields['regpid']}&cmd=view_detail&".MYSID."";
	            $href2="?mod=patient_select&pid={$rs->fields['pid']}&regpid={$rs->fields['regpid']}&cmd=view_detail&".MYSID."";
			  	$onclick = '';
			 
			  
				//luthfi nambah perusahaan
				$vprshn = "-";
				$sjm = '-';
			   	if($rs->fields['ifirm_id']!='')
				{
					$sql="SELECT ifirm_name FROM insurance_firm WHERE ifirm_id =".$rs->fields['ifirm_id'];
					$vprshn = $base->dbGetOne($sql);
					if($rs->fields['is_inpatient']=='t')
					{
						if($rs->fields['surat_jamin_masuk']=='f')
							$sjm = '[<a href="?mod=patient_surat_jamin_masuk&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'].'&'.MYSID.'" onClick="NewWindow(this.href,\'add_nomor_jamin\',400,200,\'no\');return false;">Masukan</a>]';
						else
							$sjm = $rs->fields['surat_jamin_nomor'];
					}
				}				
	            $img = ($rs->fields['pid']==0)?$this->get_sex_image($rs->fields['sex_bebas']):$this->get_sex_image($rs->fields['sex']);

	            $tpl->assignDynamic('row', array(
					'VNORM'   		=> $this->get_medical_record_id($rs->fields['pid']),
					'VOLDRM'   		=> ($rs->fields['old_rm']!='') ? '<br><font color="red">['.$rs->fields['old_rm']."]</font>" : "",
					//'NU'			=> $rs->fields['urutan'],
					'NU'			=> $xx,
					'VVISIT'			=> $nilai_2,
					'VSEXX'   		=> $this->get_sex($rs->fields['sex']),
					'VSEX'    		=> ($rs->fields['pid']==0)?$this->get_sex_image($rs->fields['sex_bebas']):$this->get_sex_image($rs->fields['sex']),
					'VALAMAT' 		=> ($rs->fields['pid']==0)?$rs->fields['alamat_bebas']:$rs->fields['addr_str1'],
					'VTGL'    		=> $d->dbtstamp2stringlong($rs->fields['reg_date']),
					'VDEPT'   		=> $vdept,
					//'VDOKTER'   		=> $rs->fields['nama_dokter'],
					'VDOKTER'   	=> $this->_get_doctor_name($base,$rs->fields['doctor_id']),
					'VONCLICK'		=> $onclick,
					'HREF'    		=> ($rs->fields['pid']==0)?$href2:$href1,
					'VNAMA'   		=> ($rs->fields['pid']==0)?$nama2:$nama1,
	                'VICON'         => ($this->get_var('cetak')=='yes')?"":'<img src="images/icon/'.$img.'" title="'.$this->get_sex($rs->fields['sex']).'" />',
					'VPRSHN'  		=>  $vprshn,
					'VSRT_JAMIN'	=> $sjm,
					'VTIPE'   		=> $this->get_admit_type_name($base,$rs->fields['regpid']),
					'PILIH'   		=> "<a href='?mod=patient_select&pid={$rs->fields['pid']}&cmd=view_detail&".MYSID."'>".$base->getLang('Pilih')."</a>"));

				$xx++;
	            $tpl->parseConcatDynamic('row');
	            $rs->moveNext();
	        }
					
			// STATIC ---------
			if($is_inp!='')
				$rawat = ($is_inp=='t') ? 'Rawat Inap' : 'Rawat Jalan';
			elseif($is_mcu=='t') // Asalnya Medical Check up
				$rawat = ($this->get_var('mod')=='bloodbank_order')?'IGD':'MCU'; 
			elseif($is_bebas=='t')
				$rawat = 'Bebas';
			
			$link  = ($is_inp!='')?'&is_inp='.$this->get_var('is_inp'):'';
			$link .= ($is_bebas!='')?'&is_bebas='.$this->get_var('is_bebas'):'';
			$link .= ($is_mcu!='')?'&is_mcu='.$this->get_var('is_mcu'):'';
			
			$tpl->Assign(array(
					'TITLE'	=> $base->getLang('Daftar Pasien '.$rawat),
					'ACT_BYNAMA'=> '?mod='.$this->get_var('mod').$link.'&sortby=name&'.MYSID,
					'ACT_BYTGL'=> '?mod='.$this->get_var('mod').$link.'&sortby=date&'.MYSID,
					'TABCLR_RI'	=> ($is_inp=='t') ? '#B15DAB' : '#D1A1CF', // #B15DAB || #D1A1CF
					'TABCLR_RJ'	=> ($is_inp=='f') ? '#B15DAB' : '#D1A1CF',
					'TABCLR_MC' => ($is_mcu=='t') ? '#B15DAB' : '#D1A1CF',
					'TABCLR_BE' => ($is_bebas=='t') ? '#B15DAB' : '#D1A1CF',
					'SID'			=> MYSID,
				));

			$s .= ($this->get_var('search')!='')?"&search=yes":"";
			
			 
			  
			  	//$rd = $base->dbQuery("SELECT name_short, did FROM department where dept_type='0' order by lower(name_short)");
				$sql_dept = "select name_formal, did from department where is_del='f' and dept_type='0'  and admit_outpatient='t' and did in ($did_optik) order by upper(name_formal) ";
				$rd = $base->dbQuery($sql_dept);
				$dept = $rd->getMenu2('did', $this->get_var('did'), true, false, 0, 'class="textbox" id="did"');
			  
			  	$sob = "select '".$base->getLang('No. RM')."', 1 union
						select '".$base->getLang('Nama')."', 2 union
						select '".$base->getLang('Alamat')."', 3 union
						select '".$base->getLang('Keterangan')."', 4 union
						select '".$base->getLang('Tanggal Masuk')."', 5";
			  	$ob = $base->dbQuery($sob);
			  	$tpl->assign(array(
					'MOD'		=>	$this->get_var('mod'),
					'CMD'		=>	$this->get_var('cmd'),
					'TABCLR_RI'	 => $st,	
					'VDISP_RI'	=> $disp_ri,
					'VDISP_SRC'	=> $disp_src,
					'SID'	=> MYSID,
					'URL'		=> $vurl,
					
					// ------------ Searching ------------ //
					'is_inp'	=>	$this->get_var('is_inp'),
					'is_mcu'	=>	$this->get_var('is_mcu'),
					'VRM'		=>	$this->get_var('no_rm'),
					'VCOLDRM'		=>	$this->get_var('old_rm'),
					'NAMA'		=>	$this->get_var('nama'),
					'ORTU'		=>	$this->get_var('ortu'),
					'VALM'		=>	$this->get_var('alamat'),
					'NOHP'		=>	$this->get_var('nohp'),
					'VLHR'		=>	$this->get_var('date_birth'),
					'DEPT'		=>	$dept,
					'ORDER_BY'	=>	$ob->getMenu2('order_by', $this->get_var('order_by'), true, false, 0, 'class="textbox" id="order_by"'),
					
					'Nama'		=>	$base->getLang('Nama'),
					'Nama Ibu'		=>	$base->getLang('Nama Ibu'),
					'Alamat'		=>	$base->getLang('Alamat'),
					'No.HP'		=>	$base->getLang('No. HP'),
					'Tgl.Lahir'		=>	$base->getLang('Tgl. Lahir'),
					'Order_By'		=>	$base->getLang('Diurutkan Berdasarkan'),
					
					'CARI'		=>	$base->getLang('Cari'),
					'No.RM'		=>	$base->getLang('No. RM'),
					'No.Urut'		=>	$base->getLang('No'),
					'Dokter'		=>	$base->getLang('Dokter'),
					'Keterangan'		=>	$base->getLang('Keterangan'),
					'Tgl.Masuk'		=>	$base->getLang('Tgl. Masuk'),
					'Perusahaan'		=>	$base->getLang('Perusahaan'),
					'Surat_Jaminan'		=>	$base->getLang('Surat Jaminan'),
					'(Contoh:21-12-1998)'=>$base->getlang('(Contoh:21-12-1998)'),
					'List Pasien'	=>$base->getlang('List Pasien'),
					'Departemen'	=> $base->getlang('Bagian'),
					'Order By'		=> $base->getlang('Order by'),
	                'TGL'           => 'Periode',
	                'VTGL'          => $this->get_var('d').'/'.$this->get_var('m').'/'.$this->get_var('y').' - '.$this->get_var('d2').'/'.$this->get_var('m2').'/'.$this->get_var('y2')		
	                ));
	                
					
			// ----------------
	        
	        if ($this->get_var('xls') == 'yes')
	        {
	          $tpl->assign('PREVNEXT','');  
	          $newtpl->assign('ONE',$tpl,'template');
	          $newtpl->parseConcat();
	          $newtpl->assign('ONE','</body></html>');
	          $newtpl->parseConcat();
	          $newtpl->echoParsedPage();
	          exit;
	        }
	        
	        $this->tpl = $tpl;

    }/*}}}*/

    function sub_report_optik($base)/*{{{*/
    {
    	//report_resep_kacamata.html
			$d = new Dateparse();
    	$tpl = $base->_get_tpl('report_resep_kacamata.html');
			$tpl->defineDynamicBlock('row');
			#echo $_SESSION['userdata']->is_perawat; 
			// if($_SESSION['userdata']->pid == 1) $base->db->debug = true;
			$cari 	    = $this->get_var('cari');
			$doc_id 	  = $this->get_var('doc_id');
			$no_resep 	= $this->get_var('no_resep');
			$resep_flag = $this->get_var('resep_flag');
			$rmid 		  = $this->get_var('rmid');
			$rmidX 		  = str_replace("-","",$rmid);
			$tgl1 		  = $this->get_var('tgl1',date('d-m-Y'));
			$tgl2 		  = $this->get_var('tgl2',date('d-m-Y'));
			$tgl1X      = dateparse::iddate2isodate($tgl1);
			$tgl2X      = dateparse::iddate2isodate($tgl2);
			$did_optik  = $base->kcfg['did_optik'];

			$resep_system = $base->dbGetone("select data from configs_rs where confname='resep_kacamata_system_base' ");

			$no_resep_fld = ($resep_system=='t')? 'no_resep' : 'no_resep_manual';
			$addsql = " ";
			$addsql .= ($cari != 't' ) ? " AND 1=2 " : "";
			$addsql .= ($doc_id!='')?" AND rk.doc_id::integer=$doc_id ": " "; 
			$addsql .= ($resep_flag!='')?" AND rk.is_taken='$resep_flag' ": " "; 
			$addsql .= ($no_resep!='')?" AND rk.$no_resep_fld LIKE '%$no_resep%' ": " "; 
			$addsql .= ($rmid!='')?" AND rk.pid='$rmidX'::integer ": " "; 

			if($tgl1!='' && $tgl2!=''){
				$addsql .= " AND DATE(rk.resep_date) >= DATE('".$tgl1X."') AND DATE(rk.resep_date)<=DATE('".$tgl2X."') ";
			} elseif ($tgl1!='' && $tgl2=='') {
				$addsql .= " AND DATE(rk.resep_date) >= DATE('".$tgl1X."')";
			} elseif ($tgl1=='' && $tgl2!='') {
				$addsql .= " AND DATE(rk.resep_date) <= DATE('".$tgl2X."')";
			} else {
				$addsql .= "";
			}

			$dok = $base->dbQuery(" SELECT DISTINCT a.nama ---, a.pid 
																	, LPAD(rkd.id::text, 3, '0') as pid
																	--- , LPAD(abs(a.pid)::text, 2, '0') as pid
															FROM list_dokter a 
																	INNER JOIN (
																		SELECT b.empid FROM doctor_dept b WHERE b.did in ($did_optik)
																	) x ON x.empid=a.empid
																	LEFT JOIN resep_kacamata_doc_config rkd on (a.pid=rkd.doc_id)
															WHERE a.is_discharged='f' AND a.is_dead='f'
															ORDER BY a.nama
								");
			$list_doc   = $dok->getMenu2('doc_id', $doc_id, true, false, 0, 'class="textbox" id="doc_id"');

			$total_resep = $base->dbGetOne("SELECT count(*) FROM resep_kacamata rk WHERE 1=1  $addsql ");
			$diambil = $base->dbGetOne("SELECT count(*) FROM resep_kacamata rk WHERE 1=1 AND rk.is_taken='t' $addsql ");
			$tidak = $base->dbGetOne("SELECT count(*) FROM resep_kacamata rk WHERE 1=1 AND rk.is_taken='f'  $addsql ");

			$tpl->assign(array(
				'VDOC'          =>$list_doc,
				'VDOCID'        =>$doc_id,
				'VFLAG'         =>$resep_flag,
				'VRESEP'        =>$no_resep,
				'VRMID'        	=>$rmid,
				'Vtotal'        =>$total_resep,
				'vdiambil'      =>$diambil,
				'vtidak_diambil'=>$tidak,
				'VTGL1'         =>$tgl1,
				'VTGL2'         =>$tgl2,
			));

  		$sql_resep = "SELECT rk.*, get_name(p.doc_id) name_real,
												(CASE WHEN reg.pid = 0 THEN reg.nama_bebas ELSE get_name(reg.pid) END) as nama_pasien,
												reg.pid as pid,
												'OD UCVA    : '||od_dv_ucva||'\n' 
												'OD Spheris : '||od_dv_spher||'\n' 
												'OD Cyl     : '||od_dv_cyl||'\n' 
												'OD Axis    : '||od_dv_axis||'\n'
												'OD BCVA    : '||od_dv_bcva||'\n'
												'OS UCVA    : '||os_dv_ucva||'\n'   
												'OS Spheris : '||os_dv_spher||'\n' 
												'OS Cyl     : '||os_dv_cyl||'\n' 
												'OS Axis    : '||os_dv_axis||'\n'
												'OS BCVA    : '||os_dv_bcva||'\n' 
											as resep   
										FROM resep_kacamata rk 
											LEFT JOIN resep_kacamata_doc_config p ON (rk.doc_id::integer=p.id) 
											LEFT JOIN regpatient reg ON (reg.regpid=rk.regpid)
										WHERE 1=1 $addsql 
										ORDER BY rk.resep_date ASC";
		// echo $sql_resep."</br>";
		$rs_resep = $base->db->Execute($sql_resep);
		if ($rs_resep->EOF)
	    {
	      $tpl->assign('row','');
	    }
	    $no=1;
	    $idx=0;
	    if(!$rs_resep->EOF){

	    	while(!$rs_resep->EOF)
		 	{
		 		$rmid = $this->get_medical_record_id($rs_resep->fields['pid']);	
		 		$tpl->assignDynamic('row',array(
		 			'VNo'=>$no++,
					'VTanggal'=>substr($d->dbtstamp2stringlong($rs_resep->fields['resep_date']),0,-3),
					'VNomor_Resep'=>($resep_system=='t')?$rs_resep->fields['no_resep']:$rs_resep->fields['no_resep_manual'],
					'VDokter'=>$rs_resep->fields['name_real'],
					'VPasien'=>$rs_resep->fields['nama_pasien'].' ('.$rmid.')',
					'VDetail_Resep'=>$rs_resep->fields['resep'],
					'VFUNGSI'=>($rs_resep->fields['is_taken']=='f')?'Tidak':'Ya',
					));
		 		$tpl->parseConcatDynamic('row');
	  			$rs_resep->moveNext();
		 	}

	    }
		

	    $this->tpl = $tpl;

    }/*}}}*/

    function sub_print_resep_kacamata($base)/*{{{*/
	{

		$tpl = $base->_get_tpl('resep_kacamata.html');
		#echo $_SESSION['userdata']->is_perawat; 
		// if($_SESSION['userdata']->pid == 1) $base->db->debug = true;
		$d = new Dateparse();

		$mod 	= $this->get_var('mod');
		$mode 	= $this->get_var('mode');
  		$cmd 	= $this->get_var('cmd');
	    $pid 	= $this->get_var('pid');
	    $regpid = $this->get_var('regpid');
	    $page 	= $this->get_var('page');

	    $resep_system = $base->dbGetone("select data from configs_rs where confname='resep_kacamata_system_base' ");

	    if ($mode == 'tampil') {
	    	$tpl->assign('vtambah', 'f');
	    }else{

	    	$tpl->assign('vtambah', 't');
	    }
	    $sql = "select * from resep_kacamata where regpid = $regpid limit 1";
	    $rs = $base->dbQuery($sql);
	    if (!$rs->EOF) {
	    	$tpl->assign('VMODE', 'tampil');
	    	$tpl->assign('vtambah', 'f');
	    }else{
	    	$tpl->assign('VMODE', 'add');
	    }

	    $sql2 = "select *,age(date_birth) as usia from person where pid = $pid";
	    $rs2 = $base->dbQuery($sql2);

	    $usia=$rs2->fields['usia'];
		$usia=str_replace('years','tahun',$usia);
		$usia=str_replace('mons','bulan',$usia);
		$usia=str_replace('days','hari',$usia);
		$sql2 = "select * from rajal_resume_medis WHERE regpid = $regpid";

		$usia_en = $rs2->fields['usia'];
		$usia_en=str_replace('mons','months',$usia_en);

	    $focus = $rs->fields['kacamata'];
	    if ($focus == 1) $focus = 'Singlevision';
	    else if ($focus == 2) $focus = 'Bifocal';
	    // else if ($focus == 3) $focus = 'Trifocus';
	    else if ($focus == 4) $focus = 'Progressive';
	    else $focus = '-';
	    $tpl->assign(array(
	    	'Simpan'   => $base->getLang('Simpan'),
	    	'VPID'   => $pid,
	    	'VREGPID'   => $regpid,
	    	'VFOCUS'   => $focus,
		    'vod_dv_ucva'   => $rs->fields['od_dv_ucva'],
		    'vod_dv_bcva'   => $rs->fields['od_dv_bcva'],
		    'vod_dv_spher'  => $rs->fields['od_dv_spher'],
		    'vod_dv_cyl'   	=> $rs->fields['od_dv_cyl'],
		    'vod_dv_axis'   => $rs->fields['od_dv_axis'],

		    'vos_dv_ucva'   => $rs->fields['os_dv_ucva'],
		    'vos_dv_bcva'   => $rs->fields['os_dv_bcva'],
		    'vos_dv_spher'  => $rs->fields['os_dv_spher'],
		    'vos_dv_cyl'   	=> $rs->fields['os_dv_cyl'],
		    'vos_dv_axis'   => $rs->fields['os_dv_axis'],
		    'vos_dv_pd'   	=> $rs->fields['os_dv_pd'],
		    'vod_dv_pd'   	=> $rs->fields['od_dv_pd'],
		    'vadd'   		=> $rs->fields['add'],
		    'vadd_os'   	=> $rs->fields['add_os'],
		    'vodrid'   		=> $rs->fields['odrid'],

		    'vod_ar_spher'  => $rs->fields['od_ar_spher'],
		    'vod_ar_cyl'   	=> $rs->fields['od_ar_cyl'],
		    'vod_ar_axis'   => $rs->fields['od_ar_axis'],

		    'vos_ar_spher'  => $rs->fields['os_ar_spher'],
		    'vos_ar_cyl'   	=> $rs->fields['os_ar_cyl'],
		    'vos_ar_axis'   => $rs->fields['os_ar_axis'],
		    'vos_k1'   => $rs->fields['os_k1'],
		    'vos_k2'   => $rs->fields['os_k2'],
		    'vod_k1'   => $rs->fields['od_k1'],
		    'vod_k2'   => $rs->fields['od_k2'],
		    'vod_nct'   => $rs->fields['od_nct'],
		    'vos_nct'   => $rs->fields['os_nct'],
		    'vcatatan'   => $rs->fields['notes'],
		    'DOCTOR'   => ($rs->fields['doc_id'] != '') ? $base->dbGetOne('select name_real from person where pid = '.$rs->fields['doc_id']) : $base->dbGetOne('select name_real from person where pid = '.$base->dbGetOne('select doctor_id from regpatient where regpid = '.$regpid)),
		    'VDATE'  => $d->isodate2stringina(date('Y-m-d')),
		    'NAMA'   => $rs2->fields['name_real'],
	    	'UMUR'   => $usia,
	    	'NO_RESEP_KACAMATA'   => ($resep_system=='t')?$rs->fields['no_resep']:$rs->fields['no_resep_manual'],
	    	'UMUR_EN'   => $usia_en,
	    	'JENISKELAMIN'   => ($rs2->fields['sex'] == 'm') ? 'Laki-laki' : 'Perempuan',
	    	'JENISKELAMIN_EN'   => ($rs2->fields['sex'] == 'm') ? 'Male' : 'Female',
	    	'NORM'   => $this->get_medical_record_id($rs2->fields['pid']),

	    ));

	    $this->tpl = $tpl;

	}

}
