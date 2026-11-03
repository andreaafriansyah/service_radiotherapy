<?php
/** 
  * @author Devin Ferdynand 
  * Email : devin@teramedik.com 
  * Create : 17 Apr 2026
*/
loadClass('dateparse');
class saran_order extends purchasing
{
	var $tpl = "";
	var $modname = "Saran Order";
	var $errormsg="";
	
	function saran_order(&$base,$submenu="")/*{{{*/
	{
    		if (!defined("BASE_LOADED")) die("pharmacy_report.saran_order: base class not loaded");

    		//run parent's constructor
    		$this->modules();

    		if (method_exists($this,"sub_$submenu")){
      			$func = "sub_$submenu";
      			$this->$func($base);
    		}
    		else htmldie("pharmacy_report.saran_order: no submenu '$submenu' function");
    		return $this;
	}/*}}}*/
  
  	function sub_controller($base)/*{{{*/
  	{
    		$submenu = $this->get_var('cmd');
    		if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu))){
	      		$func = "sub_$submenu";
	      		$this->$func($base);
    		}
    		else return $this->sub_saran_order($base);
	}/*}}}*/
	
    function sub_saran_order($base){
        //$base->db->debug=true;
        $xls = $this->get_var('xls', '', 'txt');

	set_time_limit(0);
	$sql = "set statement_timeout=0";
	$base->dbquery($sql);

	//B: use_db_mirror
	$this->_check_use_db_mirror($base);
	if($this->use_db_mirror == 't') {        $db = $base->db; // simpan state $base->db ke variabel sementara
	$base->db = $base->db2; // ubah variabel $base->db jadi diarahkan ke $base->db2 (server report)

	$base->dbQuery("set statement_timeout=0"); // no timeout
	$base->dbQuery("set work_mem to '1GB'"); // set work memory
	}
	//E: use_db_mirror

        if($xls == 't'){
            header('content-type: application/vnd.ms-excel');
            header('Content-Disposition: attachment; filename=sr_system.xls');
            $tpl = $base->_get_tpl('saran_order_xls.html');
        } else {
            $tpl = &$base->_get_tpl("saran_order.html");
        }
		$tpl->defineDynamicBlock('row');
        $tgl1 = $this->get_var('tgl1', date('d-m-Y') , 'txt');



        $rsgudang = $base->dbQuery("SELECT p.otoritas_d,p.kode_otoritas_d FROM mst_otoritas_d p where p.is_farmasi IS true  AND p.kode_otoritas = 1 ORDER BY p.kode_otoritas_d desc");

         $act = $this->get_var('act', '', 'txt');
         $kode_gk = $this->get_var('kode_gk', '93', 'txt');
         $kode_gk_pag = $this->get_var('kode_gk_pag', '', 'txt');
         $jenis_barang = $this->get_var('jenis_barang', 'OBAT', 'txt');

	 $cek_kode_gk = $this->get_var('cek_kode_gk', '', 'txt');

	 if($cek_kode_gk == 't'){
	     $kode_gk = $kode_gk;
	 }else{
	     $kode_gk = $kode_gk;
	 }

	  $sql = "SELECT CASE 
            WHEN EXISTS (
                SELECT 1 
                FROM pr_saran_order so 
                WHERE so.kategori_barang = p.kel_brg 
                AND so.create_time::date = CURRENT_DATE AND so.kode_gk = '$kode_gk'
            ) THEN p.kel_brg || ' !' 
            ELSE p.kel_brg END AS jenis_barang, p.kel_brg AS kode_jenis FROM mst_kel_brg p  WHERE p.is_log IS false   ORDER BY p.kel_brg";
		$rsjenis_barang = $base->dbQuery($sql);
       


		if($jenis_barang != 'ALL'){
			$addwhere .= "AND cc.kel_brg = '$jenis_barang'";
		}else{
			$addwhere .= "";
		}

		if($kode_gk_pag){
			$kode_gk = $kode_gk_pag;
		}else{
			$kode_gk = $kode_gk;
		}

		if($act == 't'){

			  $sqlcheck = $base->dbGetOne("SELECT count(pso.psoid) AS jumlah
                        FROM pr_saran_order pso
                        WHERE pso.kode_gk = '$kode_gk'
                        AND pso.kategori_barang = '$jenis_barang'
                        AND DATE(pso.create_time ) = CURRENT_DATE;");

                if ($sqlcheck > 0 && $xls != 't') {
                       echo "<script> alert('Penarikan saran PO untuk kategori $jenis_barang sudah dilakukan pada hari ini');
                                    </script>";
                }

			  /*
			if($kode_gk == 245){
				$kkode_gk_arr = $base->dbGetOne("SELECT string_agg(p.kode_otoritas_d::text, ',') AS kode_gk_all FROM mst_otoritas_d p WHERE p.relasi_gk = 245");
				$_tmp_array_kode_gk = $base->dbGetOne("SELECT string_agg(p.kode_otoritas_d::text, ',') AS kode_gk_all FROM mst_otoritas_d p WHERE p.relasi_gk = 244");
				$array_kode_gk = !empty($_tmp_array_kode_gk) ? $_tmp_array_kode_gk .",245" : "245";
			}else{
				$kkode_gk_arr = $base->dbGetOne("SELECT string_agg(p.kode_otoritas_d::text, ',') AS kode_gk_all FROM mst_otoritas_d p WHERE p.relasi_gk = 244");
				$_tmp_array_kode_gk = $base->dbGetOne("SELECT string_agg(p.kode_otoritas_d::text, ',') AS kode_gk_all FROM mst_otoritas_d p WHERE p.relasi_gk = 245");
				$array_kode_gk = !empty($_tmp_array_kode_gk) ? $_tmp_array_kode_gk .",244" : "244";
			}
			if(empty($kkode_gk_arr)){
				$kkode_gk_arr = $kode_gk;
			} */

			if($kode_gk == 93){
				$kkode_gk_arr = $base->dbGetOne("SELECT string_agg(p.kode_otoritas_d::text, ',') AS kode_gk_all FROM mst_otoritas_d p WHERE p.relasi_gk = 93");
				$array_kode_gk = $base->dbGetOne("SELECT string_agg(p.kode_otoritas_d::text, ',') AS kode_gk_all FROM mst_otoritas_d p WHERE p.relasi_gk = 1");
				$array_kode_gk = $array_kode_gk .",93";
			  $filter_otoritas = " AND h.is_inpatient  = 'f'";
			}else{
				$kkode_gk_arr = $base->dbGetOne("SELECT string_agg(p.kode_otoritas_d::text, ',') AS kode_gk_all FROM mst_otoritas_d p WHERE p.relasi_gk = 1");
				$array_kode_gk = $base->dbGetOne("SELECT string_agg(p.kode_otoritas_d::text, ',') AS kode_gk_all FROM mst_otoritas_d p WHERE p.relasi_gk = 93");
				$array_kode_gk = $array_kode_gk .",1";
				$filter_otoritas = " AND h.is_inpatient  = 't'";
			}

			$check_status = $base->dbGetOne("SELECT p.is_inpatient FROM mst_otoritas_d p WHERE p.relasi_gk = $kode_gk");
			if($check_status == 't'){
			  $check_status = 't';
			}else{
			   $check_status = 'f';
			}
			// untuk menghitung 2 minggu kebelakang
			$date = new DateTime($tgl1);
			$date->modify('-14 days');
			$tgl_awal = $date->format('Y-m-d');


			$date_mont = new DateTime($tgl1);
			$date_mont->modify('-30 days');
			$tgl_awal_mont = $date_mont->format('Y-m-d');


			$tgl1X = dateparse::iddate2isodate($tgl1);

			$sql = "SELECT cc.kode_brg, cc.nama_brg, cc.kode_satuan,
							MAX(CASE WHEN aa.kode_gk = $kode_gk THEN ee.otoritas_d ELSE NULL END) AS nama_ruang,
						        	SUM(CASE 
			WHEN aa.kode_gk NOT IN ($array_kode_gk) --AND DATE(aa.reff_date) > DATE(NOW()) 
			THEN (aa.vol * bb.isikecil) 
			ELSE 0 
			END) AS stok_gudang_kecil,	
							SUM(CASE 
								WHEN aa.kode_gk = $kode_gk AND DATE(aa.reff_date) > DATE(NOW()) 
								THEN (aa.vol * bb.isikecil) 
								ELSE 0 
							END) AS stok_gudang_besar ,
							MAX(COALESCE(x.nominal_gudang_besar, 0)) AS nominal_gudang_besar,
							MAX(COALESCE(x.nominal_gudang_kecil, 0)) AS nominal_gudang_kecil,
							MAX(COALESCE(bg.issue_patient_unit, 0)) AS issue_patient_unit,
							MAX(COALESCE(y.banyak, 0)) AS po_outsanding,
							MAX(COALESCE(y.jumlah_terima, 0)) AS po_outsanding_terima,
							MAX(l.total_durasi_po_grn) AS lead_time_days,
							MAX(l.jumlah_reff_code_terisi) AS jumlah_reff_code_terisi,
							MAX(COALESCE(po_isi.isikecil_po, 1)) AS isikecil_po,
                                                         MAX(COALESCE(o.masuk, 0)) AS status
						FROM mst_barang cc
							INNER JOIN gl_transdetail aa ON (
								aa.kode_brg = cc.kode_brg
								AND aa.kode_brg <> 'OBT00000'
								AND aa.kode_gk IN ($kkode_gk_arr,$kode_gk)
								AND aa.vol IS NOT NULL
								AND aa.reff_date IS NOT NULL
								AND aa.kode_satuan IS NOT NULL
								AND DATE(aa.trans_date) <= '$tgl1X'
							)
							LEFT JOIN barang_satuan bb ON aa.kode_brg = bb.kode_brg AND aa.kode_satuan = bb.kode_satuan
							LEFT JOIN mst_otoritas_d ee ON aa.kode_gk = ee.kode_otoritas_d

							LEFT JOIN (
								SELECT a.kode_brg,
                                                                 SUM(CASE WHEN a.kode_gk = a.reff_kode_gk AND a.kode_gk = '$kode_gk' THEN ABS(a.vol) ELSE 0 END) AS nominal_gudang_besar,
                                                                 SUM(CASE WHEN a.kode_gk IS DISTINCT FROM a.reff_kode_gk THEN ABS(a.vol) ELSE 0 END) AS nominal_gudang_kecil
								FROM gl_transdetail a 
                                                                        WHERE a.vol < 0 AND COALESCE(a.other_code, '') NOT IN ('1', '2') 
                                                 			AND a.gttid = 59
									AND a.trans_date >= DATE('$tgl_awal')
									AND a.trans_date < DATE('$tgl1X') + INTERVAL '1 day'
                                                                        AND a.kode_gk = $kode_gk
								GROUP BY a.kode_brg
							) x ON x.kode_brg = cc.kode_brg 
							
							LEFT JOIN (
								SELECT kode_brg, SUM(issue_patient_unit) AS issue_patient_unit 
								FROM (

									SELECT  b.kode_brg,  SUM(
										CASE  WHEN gt.kode_gk IN ($kkode_gk_arr)  THEN ABS(gt.vol)
										ELSE a.numcount
										END
										) AS issue_patient_unit
									FROM bill_patient_row a
									JOIN transaksi_d b     ON a.bill_id = b.kode_trans_d
									JOIN regpatient r      ON r.regpid = a.regpid
									JOIN transaksi c       ON b.kode_trans = c.kode_trans
									JOIN mst_otoritas_d h  ON h.kode_otoritas_d = c.kode_gk
									JOIN gl_transdetail gt ON gt.gttid_type = b.kode_trans_d AND gt.gttid = 10
									WHERE a.input_date >= DATE('$tgl_awal')
									AND a.input_date <  DATE('$tgl1X') + INTERVAL '1 day'
									AND (
										(COALESCE(gt.other_code, '') <> '2' AND gt.vol < 0)
										OR (COALESCE(gt.other_code, '') =  '2' AND gt.vol > 0)
										)
									AND r.is_inpatient = '$check_status'
									$filter_otoritas
									GROUP BY b.kode_brg
									
									UNION ALL
									
									SELECT td.kode_brg, td.banyak AS issue_patient_unit
									FROM transaksi a
										LEFT JOIN transaksi_d td ON td.kode_trans = a.kode_trans
                                                                        LEFT JOIN regpatient r ON r.regpid = a.noreg
									WHERE a.noreg IS NOT NULL AND a.not_billed = 't'  AND a.tanggal >= DATE('$tgl_awal') AND a.tanggal < DATE('$tgl1X') + INTERVAL '1 day' AND r.is_inpatient = '$check_status'
									
									UNION ALL
									
									SELECT aa.kode_brg, -SUM(aa.vol) AS issue_patient_unit FROM gl_trans a 
										JOIN gl_transdetail aa ON aa.gltid = a.gltid AND aa.gttid_type = 1
									 LEFT JOIN regpatient r ON r.regpid = a.regpid
                                                                        WHERE DATE(a.trans_date) BETWEEN DATE('$tgl_awal') AND DATE('$tgl1X')  AND aa.gttid = 55  AND r.is_inpatient = '$check_status'
									GROUP BY aa.kode_brg
								) z
								GROUP BY kode_brg
							) bg ON bg.kode_brg = cc.kode_brg
							
							LEFT JOIN (
								SELECT b.kode_brg, SUM(b.banyak) AS banyak, SUM(COALESCE(bb.jumlah_terima, 0)) AS jumlah_terima
								FROM spb_gudang_besar p
								INNER JOIN spb_gudang_besar_d b ON b.po_id = p.po_id
								LEFT JOIN (
									SELECT  other_reff_code,  kode_brg, SUM(vol) AS jumlah_terima 
									FROM gl_transdetail 
									WHERE gttid = 5 
										AND kode_brg IS NOT NULL 
										AND kode_gk IS NOT NULL 
										AND vol IS NOT NULL 
										AND kode_satuan IS NOT NULL 
										AND reff_date IS NOT NULL 
										AND vol > 0 
										AND gttid_sub_type <> 'bonus'
									GROUP BY other_reff_code, kode_brg
								) bb ON (bb.other_reff_code = p.kode_spbgb AND b.kode_brg = bb.kode_brg)
								WHERE p.tgl_spbgb >= '$tgl_awal'::DATE
									AND p.tgl_spbgb < '$tgl1X'::DATE + INTERVAL '1 day' -- Perbaikan format tanggal YYYY-MM-DD
									AND p.is_closed = 'f'  AND p.kode_gk = $kode_gk 
								GROUP BY b.kode_brg
							) y  ON y.kode_brg = cc.kode_brg 
						
							LEFT JOIN (
								SELECT a.kode_brg,
									SUM(COALESCE( NULLIF( DATE_PART( 'day', ka.create_time::timestamp - jb.create_time::timestamp),0), 1)) AS total_durasi_po_grn,
									COUNT(ka.reff_code) AS jumlah_reff_code_terisi
								FROM spb_gudang_kecil_d a
									JOIN spb_gudang_kecil b  ON b.kode_spbgk = a.kode_spbgk
									JOIN mst_barang c ON c.kode_brg = a.kode_brg
									JOIN mst_golongan d ON d.kode_golongan = c.kode_golbrg AND (d.is_log = 'f' OR d.is_log IS NULL)
									LEFT JOIN spb_gudang_besar_d ja ON ja.nomorpr_d = a.kode_spbgk_d AND ja.kode_brg = a.kode_brg
									LEFT JOIN spb_gudang_besar jb  ON jb.po_id = ja.po_id
									LEFT JOIN gl_transdetail ka ON ka.gttid = 5 AND ka.gttid_type = 1 AND ka.other_reff_code = jb.kode_spbgb  AND ka.kode_brg = a.kode_brg
								WHERE b.is_purchase = 't' AND b.create_time >= DATE('$tgl_awal_mont') AND b.create_time < DATE('$tgl1X') + INTERVAL '1 day'
								AND b.kode_gk = $kode_gk 
                                                                AND ka.reff_code IS NOT null
								GROUP BY a.kode_brg
							) l ON l.kode_brg = cc.kode_brg
				   
			                                LEFT JOIN (
                                                                  SELECT pso.kode_brg, 1 AS masuk 
                                                                  FROM pr_saran_order pso 
                                                                  WHERE pso.create_time::date = CURRENT_DATE 
                                                                  AND pso.kategori_barang = '$jenis_barang' AND pso.kode_gk = '$kode_gk'
                                                       ) o ON o.kode_brg = cc.kode_brg                 

							LEFT JOIN (
								SELECT b.kode_brg, COALESCE(MAX(bs.isikecil), 1) AS isikecil_po
								FROM spb_gudang_besar p
								INNER JOIN spb_gudang_besar_d b ON b.po_id = p.po_id
								INNER JOIN barang_satuan bs ON bs.kode_brg = b.kode_brg AND bs.kode_satuan = b.kode_satuan
								WHERE p.is_closed = 'f' AND b.kode_satuan IS NOT NULL AND p.kode_gk = $kode_gk 
								GROUP BY b.kode_brg
							) po_isi ON po_isi.kode_brg = cc.kode_brg
						WHERE 1=1
							$addwhere --AND cc.kode_brg =  'OBT00010' 
						GROUP BY cc.kode_brg, cc.nama_brg, cc.kode_satuan";

			$p = new TeraNavbar($base,'row');
			
			// $p->show_page_num = true; 
			// if ($this->get_var('xls') == 'yes'){
			$rs = $base->dbquery($sql); //ngga ada paging

			$kode_brg_list = array();
			while (!$rs->EOF) {
				$kode_brg_list[$rs->fields['kode_brg']] = true;
				$rs->moveNext();
			}
			$rs->movefirst();

			$satuan_by_barang = array();
			if (!empty($kode_brg_list)) {
				$in_kode_brg = implode(',', array_map(function ($k) use ($base) {
					return "'" . pg_escape_string($k) . "'";
				}, array_keys($kode_brg_list)));

				$rs_satuan_all = $base->dbQuery("SELECT kode_brg, kode_satuan, isikecil
					FROM barang_satuan
					WHERE is_aktif IS true AND kode_brg IN ($in_kode_brg)
					ORDER BY kode_brg, isikecil");
				while (!$rs_satuan_all->EOF) {
					$satuan_by_barang[$rs_satuan_all->fields['kode_brg']][] = $rs_satuan_all->fields;
					$rs_satuan_all->moveNext();
				}
			}

			// }else{
			// 	$rs = $p->Execute($sql,($base->kcfg['maxnum']),($base->kcfg['maxnum']));
			// }
			// $l= "";
			// $links = $p->getlinks("all","on");
			// if(count($links) > 0)
			// {
			//   for ($y = 0; $y < count($links); $y++)
			//   {
			// 	$l .= $links[$y] ."&nbsp;&nbsp;"; 
			//   }
			//   $tpl->assign('PREVNEXT',$l);
			// }
			// else
			// {
			//   $tpl->assign('PREVNEXT','');
			// }
			$no=1;
			$found = false;
			$nocheck = 0;
                         $nama_ruangan = $base->dbgetOne("SELECT mod2.otoritas_d FROM mst_otoritas_d mod2 WHERE mod2.kode_otoritas_d = $kode_gk");
			while (!$rs->EOF)
			{

				if ($rs->fields['jumlah_reff_code_terisi'] != 0) {
					if($rs->fields['jumlah_reff_code_terisi'] == 1){
						$lead_time_day = $rs->fields['jumlah_reff_code_terisi'];
					}else{
						$lead_time_day =  $rs->fields['lead_time_days'] / $rs->fields['jumlah_reff_code_terisi'];
					}
					
				} else {
					$lead_time_day = 0; // atau nilai default lain
				}

				$lead_time_day = round($lead_time_day);


				if($lead_time_day == ''){
				   $lead_time_day = 3;
				} 

				$total_out = trim($this->format_money($base,$rs->fields['nominal_gudang_besar'],false,3,false)*1, "-") + trim($this->format_money($base,$rs->fields['nominal_gudang_kecil'],false,3,false)*1, "-") +  $rs->fields['issue_patient_unit'];
				$rata_rata_outharian = ceil($total_out / 14);
	
				$mininum_stock_lead = round($rata_rata_outharian) * $lead_time_day;
				$buffer_stock = round($rata_rata_outharian) * 7;
				$max_stock = $mininum_stock_lead + $buffer_stock;
	
				$total_sisa_stock_akhir = $rs->fields['stok_gudang_besar']+ $rs->fields['stok_gudang_kecil'];

				$stock_akhir = $this->format_money($base,$total_sisa_stock_akhir);
				$kode_barang = $rs->fields['kode_brg'];
				$isikecil_po = (float)($rs->fields['isikecil_po'] ?: 1);

				$po_outstanding = (float)$rs->fields['po_outsanding'] * $isikecil_po;
				$po_outsanding_terima = (float)$rs->fields['po_outsanding_terima'] * $isikecil_po;

				$po_outstanding_final = $po_outstanding - $po_outsanding_terima;
				$saran_order = $max_stock - $stock_akhir - $po_outstanding_final;
				if ($saran_order <= 0) {
				 $rs->moveNext();
				 continue;
				} 
				// FT-210312-TC84119-Penambahan_fitur_Forecasting_PO_SMHG#NEW[AI] START
				// Dropdown satuan dibangun dari hasil prefetch $satuan_by_barang (bukan query per baris)
				$opsi_satuan = isset($satuan_by_barang[$kode_barang]) ? $satuan_by_barang[$kode_barang] : array();
				$select_satuan = '<select class="textbox" id="barang_satuan" name="barang_satuan">';
				foreach ($opsi_satuan as $opsi) {
					$val_satuan = htmlspecialchars($opsi['kode_satuan']);
					$select_satuan .= '<option value="'.$val_satuan.'">'.$val_satuan.'</option>';
				}
				$select_satuan .= '</select>';
				// FT-210312-TC84119-Penambahan_fitur_Forecasting_PO_SMHG#NEW[AI] END
				//
				// FT-235611-TC97921-Forecasting_-_Fitur_Tambahan_Perbaikan_UOM[AI] START
				// Teks Konversi Unit dibangun dari data prefetch $satuan_by_barang — setiap baris
				// satuan (termasuk satuan dasar isikecil=1) tetap ditampilkan, contoh: "1 BOTOL : 1"
				$konversi_txt = '';
				foreach ($opsi_satuan as $opsi) {
					$konversi_txt .= '<b>1 '.$opsi['kode_satuan'].'</b> : '.$opsi['isikecil'].'<br>';
				}
				// FT-235611-TC97921-Forecasting_-_Fitur_Tambahan_Perbaikan_UOM[AI] END
				//
				$found = true;
				$tpl->AssignDynamic('row', array(
					'VNO'     => $no++,
					'VGUDANG'     => $nama_ruangan, //$rs->fields['nama_ruang'],
					'VKODE_BARANG'     => $rs->fields['kode_brg'],
					'VNAMA_BARANG'     =>$rs->fields['nama_brg'],
					'VSATUAN'     =>$rs->fields['kode_satuan'],
					'VSATUAN_ORDER' => $rs->fields['kode_satuan'],
					'VSELECT_SATUAN' =>  $select_satuan,
					// FT-235611-TC97921-Forecasting_-_Fitur_Tambahan_Perbaikan_UOM[AI] START
					'VKONVERSI' => $konversi_txt,
					// FT-235611-TC97921-Forecasting_-_Fitur_Tambahan_Perbaikan_UOM[AI] END
					'STOK_GUDANG_BESAR'     => $this->format_money($base,$rs->fields['stok_gudang_besar']),
					'STOK_GUDANG_KECIL' => $this->format_money($base,$rs->fields['stok_gudang_kecil']),
					'VKALKULASI' => $this->format_money($base ,$rs->fields['stok_gudang_besar']+ $rs->fields['stok_gudang_kecil']),
					'STOK_DISTRIBUSI_GD_BESAR' => trim($this->format_money($base,$rs->fields['nominal_gudang_besar'],false,3,false)*1, "-"),
					'STOK_DISTRIBUSI_GD_KECIL' => trim($this->format_money($base,$rs->fields['nominal_gudang_kecil'],false,3,false)*1, "-"),
					'VISSUE_UNIT' => $this->format_money($base,$rs->fields['issue_patient_unit']),
					'VTOTAL_OUT' => $this->format_money($base,$total_out),
					'VRATA_RATA_OUT' => round($rata_rata_outharian),
					'VTOTAL_DAYS' => 14,
					'VPO_OUTSTANDING' => $this->format_money($base,$po_outstanding_final),
					'VLEAD' => $lead_time_day,
					'VMINIMUM_STOCK_LEAD_TIME_STOCK' => round($rata_rata_outharian) * $lead_time_day,
					'BUFFER_STOCK' =>  $buffer_stock,
					'VSTATUS' => $rs->fields['status'] == '1'  ? '<span style="color:green"> V </span>' : '',
					'VDISPLAY'   => $rs->fields['status'] == '1' ? 'display:none': 'display:block',
					'MAX_STOCK' => $mininum_stock_lead + $buffer_stock,
					'SARAN_ORDER' => round($saran_order),
				));
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
				$nocheck = 1;
			}
		}else{
			$tpl->assign('row',"<tr><td colspan='22' align='center'>".$base->getLang('Data tidak ditemukan')."</td></tr>");
		}

		if($nocheck == 0){
		    $tpl->assign('row',"<tr><td colspan='22' align='center'>".$base->getLang('Data tidak ditemukan')."</td></tr>");
		}
                $kategori = $base->dbgetOne("SELECT p.kel_brg FROM mst_kel_brg p  WHERE p.kel_brg  =  '$jenis_barang'");
	
	$tpl->assign(array(
		'CB_GUDANG' => $rsgudang->getMenu2('kode_gk',$kode_gk,false,false,0,'class="textbox" id="kode_gk"'),
		'KATEGORI' => $kategori,
            'CB_BARANG' => $rsjenis_barang->getMenu2('jenis_barang',$jenis_barang,false,false,0,'class="textbox" id="jenis_barang"'),
	    'VTGL1' => $tgl1X,
	    'nama_ruangan' => $nama_ruangan,
			'VNOW' => $tgl1,
			'SID'    => MYSID,
            'VTGL2' => $tgl_awal,
			'VKODE_GK' => $kode_gk,
        ));

		if($this->use_db_mirror == 't') {
			$base->db->Execute("set statement_timeout={$base->kcfg['statement_timeout']}");
			$base->dbQuery("set work_mem to DEFAULT"); // set back to DEFAULT
			$base->db = $db; // kembalikan variabel $base->db ke state awal
		}

        $this->tpl = $tpl;
    }

	
	function sub_pr_by_saran_order($base)
	{
		// if($this->S['userdata']->pid == 1) {
			 //$base->db->debug=true;
		// }
		$xls = $this->get_var('xls','' , 'txt');
		if($xls == 't'){
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=saran_pr_sr_system.xls');
			$tpl = $base->_get_tpl('pr_by_saran_order_xls.html');
	  
			// CSS. dadan 2006-08-31
			$filename   = $base->kcfg['basedir']."/images/style.css";
			$fd         = fopen ($filename, "r");
			$css        = fread ($fd, filesize ($filename));
			fclose ($fd);
			$tpl->assign('STYLE.CSS', $css);
	  
			$tpl->defineDynamicBlock('XLSHIDE');
			$tpl->assign('XLSHIDE', '');
		}else{
			$tpl = &$base->_get_tpl("pr_by_saran_order.html");
		}
		$tpl->defineDynamicBlock('row');
		$tgl1 = $this->get_var('tgl1', date('d-m-Y') , 'txt');
		$tgl2 = $this->get_var('tgl2', date('d-m-Y') , 'txt');
	
		$kode_gk = $this->get_var('kode_gk','93' , 'txt');
		$no_saran_order = $this->get_var('no_saran_order','' , 'txt');
		$nama_barang = $this->get_var('nama_barang','' , 'txt');
		$jenis_barang = $this->get_var('jenis_barang', 'OBAT', 'txt');
		$status_pr = $this->get_var('status_pr', 'ALL', 'txt');
		$rsgudang = $base->dbQuery("SELECT p.otoritas_d,p.kode_otoritas_d FROM mst_otoritas_d p where p.is_farmasi IS true AND p.kode_otoritas = 1  ORDER BY p.kode_otoritas_d desc");
		$rsjenis_barang = $base->dbQuery("SELECT
			p.kel_brg AS jenis_barang,
			p.kel_brg AS kode_jenis
			FROM mst_kel_brg p
			WHERE p.is_log IS FALSE
			UNION ALL
			SELECT
			'All' AS jenis_barang,
			'ALL' AS kode_jenis
			ORDER BY jenis_barang;");

		$addsql = "";
		if($no_saran_order){
			$addsql .= " AND pso.no_saran_order = '$no_saran_order'";
		}

		if($nama_barang){
			$addsql .= " AND UPPER(mb.nama_brg) LIKE '%" . strtoupper($nama_barang) . "%'";
		}
		if($jenis_barang != 'ALL'){
			$addsql .= " AND mb.kel_brg = '$jenis_barang'";
		}
		if($status_pr == 'SUDAH'){
			$addsql .= " AND pso.status_pr_acc = 't'";
		} elseif($status_pr == 'BELUM'){
			$addsql .= " AND (pso.status_pr_acc IS NULL OR pso.status_pr_acc <> 't')";
		}

		$tgl1X = dateparse::iddate2isodate($tgl1);

		// FT-210312-TC84119-Penambahan_fitur_Forecasting_PO_SMHG#NEW[AI] START
		// Gabung hitungan jumlah barang per kfa_bza lewat JOIN, menggantikan
		// query dbGetOne per kfa_bza di dalam loop (lihat Step 2 di bawah)
		$sql = "SELECT m.otoritas_d, pso.kode_brg, mb.nama_brg, pso.saran_order, pso.no_saran_order,
					   pso.keterangan, pso.status, pso.status_pr_acc, pso.barang_satuan_order, mb.kfa_bza,
					   COALESCE(cnt_bza.jumlah_kfa_bza, 0) AS jumlah_kfa_bza,pso.kategori_barang
				FROM pr_saran_order pso
				LEFT JOIN mst_otoritas_d m ON m.kode_otoritas_d = pso.kode_gk::integer
				LEFT JOIN mst_barang mb ON mb.kode_brg  = pso.kode_brg
				LEFT JOIN (
					SELECT kfa_bza, COUNT(kode_brg) AS jumlah_kfa_bza
					FROM mst_barang
					WHERE kfa_bza IS NOT NULL AND kfa_bza <> ''
					GROUP BY kfa_bza
				) cnt_bza ON cnt_bza.kfa_bza = mb.kfa_bza
				WHERE DATE(pso.create_time) BETWEEN DATE('$tgl1X') AND DATE('$tgl2')
				AND pso.kode_gk = '$kode_gk'  $addsql";
		// FT-210312-TC84119-Penambahan_fitur_Forecasting_PO_SMHG#NEW[AI] END
		$rs = $base->dbQuery($sql);

		$no = 1;
		if(!$rs->EOF){
			// Step 1: Ambil semua data list utama & kumpulkan daftar KFA_BZA
			$temp_data = array();
			$all_kfa_bza = array();
			// FT-210312-TC84119-Penambahan_fitur_Forecasting_PO_SMHG#NEW[AI] START
			$jumlah_kfa_bza_map = array(); // jumlah barang per kfa_bza, diambil dari hasil JOIN di atas
			// FT-210312-TC84119-Penambahan_fitur_Forecasting_PO_SMHG#NEW[AI] END
			while (!$rs->EOF) {
				$temp_data[] = $rs->fields;
				$bza = $rs->fields['kfa_bza'];
				if(!empty($bza)){
					$all_kfa_bza[$bza] = $bza;
					$jumlah_kfa_bza_map[$bza] = (int) $rs->fields['jumlah_kfa_bza']; // FT-210312-TC84119-Penambahan_fitur_Forecasting_PO_SMHG#NEW[AI]
				}
				$rs->moveNext();
			}
	
			// Step 2: Identifikasi BZA mana saja yang memiliki hitungan minus berdasarkan data real-time stock
			$bza_has_minus = array();
			$bza_minus_details = array();
	
			if(!empty($all_kfa_bza)){


				if($kode_gk == 93){
					$kkode_gk_arr = $base->dbGetOne("SELECT string_agg(p.kode_otoritas_d::text, ',') AS kode_gk_all FROM mst_otoritas_d p WHERE p.relasi_gk = 93");
					$array_kode_gk = $base->dbGetOne("SELECT string_agg(p.kode_otoritas_d::text, ',') AS kode_gk_all FROM mst_otoritas_d p WHERE p.relasi_gk = 1");
					$array_kode_gk = $array_kode_gk .",93";
				   $filter_otoritas = " AND h.is_inpatient  = 'f'";
				}else{
					$kkode_gk_arr = $base->dbGetOne("SELECT string_agg(p.kode_otoritas_d::text, ',') AS kode_gk_all FROM mst_otoritas_d p WHERE p.relasi_gk = 1");
					$array_kode_gk = $base->dbGetOne("SELECT string_agg(p.kode_otoritas_d::text, ',') AS kode_gk_all FROM mst_otoritas_d p WHERE p.relasi_gk = 93");
					$array_kode_gk = $array_kode_gk .",1";
					 $filter_otoritas = " AND h.is_inpatient  = 't'";
				}

				$check_status = $base->dbGetOne("SELECT p.is_inpatient FROM mst_otoritas_d p WHERE p.relasi_gk = $kode_gk");
				if($check_status == 't'){
					$check_status = 't';
				}else{
					$check_status = 'f';
				}

					$date = new DateTime($tgl1);
			$date->modify('-14 days');
			$tgl_awal = $date->format('Y-m-d');


			$date_mont = new DateTime($tgl1);
			$date_mont->modify('-30 days');
			$tgl_awal_mont = $date_mont->format('Y-m-d'); 
			
				// FT-210312-TC84119-Penambahan_fitur_Forecasting_PO_SMHG#NEW[AI] START
				// Kumpulkan dulu kfa_bza yang perlu dicek stok real-time (jumlah barang > 1),
				// lalu jalankan query berat ini SEKALI untuk semua kfa_bza sekaligus — bukan per-kfa_bza di dalam loop
				$kfa_bza_to_check = array();
				foreach($all_kfa_bza as $kfa_bza){
					$check = isset($jumlah_kfa_bza_map[$kfa_bza]) ? $jumlah_kfa_bza_map[$kfa_bza] : 0;
					if($check > 1){
						$kfa_bza_to_check[] = $kfa_bza;
					}
				}

				if(!empty($kfa_bza_to_check)){
					$in_kfa_bza = implode(',', array_map(function($k) use ($base) {
						return "'" . pg_escape_string($k) . "'";
					}, $kfa_bza_to_check));

					$check_duplikat = "SELECT cc.kfa_bza, cc.kode_brg, cc.nama_brg, cc.kode_satuan,
					MAX(CASE WHEN aa.kode_gk = $kode_gk THEN ee.otoritas_d ELSE NULL END) AS nama_ruang,
					SUM(CASE
						WHEN aa.kode_gk NOT IN ($array_kode_gk)  AND DATE(aa.reff_date) > DATE(NOW())
						THEN (aa.vol * bb.isikecil)
						ELSE 0
					END) AS stok_gudang_kecil,
					SUM(CASE
						WHEN aa.kode_gk = $kode_gk AND DATE(aa.reff_date) > DATE(NOW())
						THEN (aa.vol * bb.isikecil)
						ELSE 0
					END) AS stok_gudang_besar,
					MAX(COALESCE(x.nominal_gudang_besar, 0)) AS nominal_gudang_besar,
					MAX(COALESCE(x.nominal_gudang_kecil, 0)) AS nominal_gudang_kecil,
					MAX(COALESCE(bg.issue_patient_unit, 0)) AS issue_patient_unit,
					MAX(COALESCE(y.banyak, 0)) AS po_outsanding,
					MAX(COALESCE(y.jumlah_terima, 0)) AS po_outsanding_terima,
					MAX(l.total_durasi_po_grn) AS lead_time_days,
					MAX(l.jumlah_reff_code_terisi) AS jumlah_reff_code_terisi
					FROM mst_barang cc
					INNER JOIN gl_transdetail aa ON (
						cc.kode_brg = aa.kode_brg
						AND aa.kode_brg <> 'OBT00000'
						AND DATE(aa.trans_date) <= '$tgl1X'
						AND aa.kode_gk IN ($kkode_gk_arr,$kode_gk)
						AND aa.vol IS NOT NULL 
						AND aa.reff_date IS NOT NULL 
						AND aa.kode_satuan IS NOT NULL 
						AND aa.kode_gk IS NOT NULL
						AND aa.kode_brg IS NOT NULL
					)
					LEFT JOIN barang_satuan bb ON aa.kode_brg = bb.kode_brg AND aa.kode_satuan = bb.kode_satuan
					LEFT JOIN mst_otoritas_d ee ON aa.kode_gk = ee.kode_otoritas_d
					LEFT JOIN (
						 SELECT a.kode_brg,
                                                                 SUM(CASE WHEN a.kode_gk = a.reff_kode_gk AND a.kode_gk = '$kode_gk' THEN ABS(a.vol) ELSE 0 END) AS nominal_gudang_besar,
                                                                 SUM(CASE WHEN a.kode_gk IS DISTINCT FROM a.reff_kode_gk THEN ABS(a.vol) ELSE 0 END) AS nominal_gudang_kecil
                                                                FROM gl_transdetail a 
                                                                        WHERE a.vol < 0 AND COALESCE(a.other_code, '') NOT IN ('1', '2') 
                                                                        AND a.gttid = 59
                                                                        AND a.trans_date >= DATE('$tgl_awal')
                                                                        AND a.trans_date < DATE('$tgl1X') + INTERVAL '1 day'
                                                                        AND a.kode_gk = $kode_gk
                                                                GROUP BY a.kode_brg
					) x ON x.kode_brg = cc.kode_brg
					LEFT JOIN (
						SELECT kode_brg, SUM(issue_patient_unit) AS issue_patient_unit FROM (
					
					     SELECT  b.kode_brg,  SUM(
                            CASE  WHEN gt.kode_gk IN ($kkode_gk_arr)  THEN ABS(gt.vol)
                                ELSE a.numcount
                            END
                            ) AS issue_patient_unit
                    FROM bill_patient_row a
                    JOIN transaksi_d b     ON a.bill_id = b.kode_trans_d
                    JOIN regpatient r      ON r.regpid = a.regpid
                    JOIN transaksi c       ON b.kode_trans = c.kode_trans
                    JOIN mst_otoritas_d h  ON h.kode_otoritas_d = c.kode_gk
                    JOIN gl_transdetail gt ON gt.gttid_type = b.kode_trans_d AND gt.gttid = 10
                    WHERE a.input_date >= DATE('$tgl_awal')
                    AND a.input_date <  DATE('$tgl1X') + INTERVAL '1 day'
                    AND (
                         (COALESCE(gt.other_code, '') <> '2' AND gt.vol < 0)
                         OR (COALESCE(gt.other_code, '') =  '2' AND gt.vol > 0)
                    )
                    AND r.is_inpatient = '$check_status'
                    $filter_otoritas
                    GROUP BY b.kode_brg

							UNION ALL
							SELECT td.kode_brg, td.banyak AS issue_patient_unit
							FROM transaksi a
							LEFT JOIN transaksi_d td ON td.kode_trans = a.kode_trans
							LEFT JOIN regpatient r ON r.regpid = a.noreg
                                                        WHERE a.noreg IS NOT NULL AND a.not_billed = 't'  AND a.tanggal >= DATE('$tgl_awal') AND a.tanggal < DATE('$tgl1X') + INTERVAL '1 day'
							AND r.is_inpatient = '$check_status'
                                                        UNION ALL

							SELECT aa2.kode_brg, -SUM(aa2.vol) AS issue_patient_unit
							FROM gl_trans a2
							JOIN gl_transdetail aa2 ON aa2.gltid = a2.gltid AND aa2.gttid_type = 1
                                                        LEFT JOIN regpatient r ON r.regpid = a2.regpid
							WHERE DATE(a2.trans_date) BETWEEN DATE('$tgl_awal') AND DATE('$tgl1X') AND aa2.gttid = 55
                                                        AND r.is_inpatient = '$check_status'
							GROUP BY aa2.kode_brg
						) z
						GROUP BY kode_brg
					) bg ON bg.kode_brg = cc.kode_brg
					LEFT JOIN (
						SELECT b.kode_brg, SUM(b.banyak) AS banyak, SUM(COALESCE(bb2.jumlah_terima, 0)) AS jumlah_terima
						FROM spb_gudang_besar p
						INNER JOIN spb_gudang_besar_d b ON b.po_id = p.po_id
						LEFT JOIN (
							SELECT other_reff_code, kode_brg, SUM(vol) AS jumlah_terima
							FROM gl_transdetail
							WHERE gttid = 5 AND kode_brg IS NOT NULL AND kode_gk IS NOT NULL AND vol IS NOT NULL
							  AND kode_satuan IS NOT NULL AND reff_date IS NOT NULL AND vol > 0 AND gttid_sub_type <> 'bonus'
							GROUP BY other_reff_code, kode_brg
						) bb2 ON (bb2.other_reff_code = p.kode_spbgb AND b.kode_brg = bb2.kode_brg)
						WHERE p.tgl_spbgb >= '$tgl_awal'::DATE
						AND p.tgl_spbgb < '$tgl1X'::DATE + INTERVAL '1 day'
						AND p.is_closed = 'f' AND p.kode_gk = $kode_gk 
						GROUP BY b.kode_brg
					) y ON y.kode_brg = cc.kode_brg
					LEFT JOIN (
						SELECT a.kode_brg,
						SUM(COALESCE(NULLIF(DATE_PART('day', ka.create_time::timestamp - jb.create_time::timestamp), 0), 1)) AS total_durasi_po_grn,
						COUNT(ka.reff_code) AS jumlah_reff_code_terisi
						FROM spb_gudang_kecil_d a
						JOIN spb_gudang_kecil b ON b.kode_spbgk = a.kode_spbgk
						JOIN mst_barang c ON c.kode_brg = a.kode_brg
						JOIN mst_golongan d ON d.kode_golongan = c.kode_golbrg AND (d.is_log = 'f' OR d.is_log IS NULL)
						LEFT JOIN spb_gudang_besar_d ja ON ja.nomorpr_d = a.kode_spbgk_d AND ja.kode_brg = a.kode_brg
						LEFT JOIN spb_gudang_besar jb ON jb.po_id = ja.po_id
						LEFT JOIN gl_transdetail ka ON ka.gttid = 5 AND ka.gttid_type = 1 AND ka.other_reff_code = jb.kode_spbgb AND ka.kode_brg = a.kode_brg
						WHERE b.is_purchase = 't' AND b.create_time >= DATE('$tgl_awal_mont') AND b.create_time < DATE('$tgl1X') + INTERVAL '1 day' AND ka.reff_code IS NOT null
						GROUP BY a.kode_brg
					) l ON l.kode_brg = cc.kode_brg
					WHERE 1=1 
					AND cc.kfa_bza IN ($in_kfa_bza)
					GROUP BY cc.kfa_bza, cc.kode_brg, cc.nama_brg, cc.kode_satuan;";

					$rs_detail = $base->dbQuery($check_duplikat);

					if($rs_detail && !$rs_detail->EOF){
						while(!$rs_detail->EOF){
							$kfa_bza = $rs_detail->fields['kfa_bza'];

							// --- HITUNG RUMUS MATEMATIKA SARAN ORDER ---
							if ($rs_detail->fields['jumlah_reff_code_terisi'] != 0) {
								$lead_time_day = $rs_detail->fields['lead_time_days'] / $rs_detail->fields['jumlah_reff_code_terisi'];
							} else {
								$lead_time_day = 0;
							}
							$lead_time_day = floor($lead_time_day);
							if($lead_time_day == '' || $lead_time_day == 0){
							   $lead_time_day = 3;
							}

							$total_out = trim($this->format_money($base,$rs_detail->fields['nominal_gudang_besar'],false,3,false)*1, "-") + trim($this->format_money($base,$rs_detail->fields['nominal_gudang_kecil'],false,3,false)*1, "-") +  $rs_detail->fields['issue_patient_unit'];
							$rata_rata_outharian = ceil($total_out / 14);

							$mininum_stock_lead = round($rata_rata_outharian) * $lead_time_day;
							$buffer_stock = round($rata_rata_outharian) * 7;
							$max_stock = $mininum_stock_lead + $buffer_stock;

							$total_sisa_stock_akhir = $rs_detail->fields['stok_gudang_besar']+ $rs_detail->fields['stok_gudang_kecil'];
							$stock_akhir = $total_sisa_stock_akhir;

							$po_outstanding = $rs_detail->fields['po_outsanding'];
							$po_outsanding_terima = $rs_detail->fields['po_outsanding_terima'];
							$po_outstanding_final = $po_outstanding - $po_outsanding_terima;

							// Hasil saran order dari hitungan rumus
							$saran_order_calc = $max_stock - $stock_akhir - $po_outstanding_final;

							// JIKA TERDAPAT BARANG YANG MINUS, TANDAI BZA INI
							if($saran_order_calc < 0){
								$bza_has_minus[$kfa_bza] = true;
								$bza_minus_details[$kfa_bza][] = $rs_detail->fields['kode_brg'] . ' - ' . $rs_detail->fields['nama_brg'];
							}
							$rs_detail->moveNext();
						}
					}
				}
				// FT-210312-TC84119-Penambahan_fitur_Forecasting_PO_SMHG#NEW[AI] END
			}
	
			// Step 3: Lakukan Render Assignment Baris Data HTML
			foreach ($temp_data as $fields) {
				$kfa_bza = $fields['kfa_bza'];
				$kode_brg = $fields['kode_brg'];
				
				$show_warning = (isset($bza_has_minus[$kfa_bza]) && $bza_has_minus[$kfa_bza] === true);
    
				// Gabungkan detail item minus menjadi teks tunggal
				$detail_minus = isset($bza_minus_details[$kfa_bza]) ? implode(', ', $bza_minus_details[$kfa_bza]) : '';
				$title_hover = $show_warning ? "Ada Item Dead Stock BZA sama : " . $detail_minus : "";
			
				// 2. Ambil teks dasar ACC (jika ada)
				$vcheck_ket = $fields['status_pr_acc'] == 't' ? 'Sudah Di Acc / Simpan PR' : '';
				
				// 3. Buat element HTML tanda seru dengan class tambahan untuk handle Klik/Hover
				$warning_bza = '';
				if ($show_warning) {
					$warning_bza = '<span class="trigger-warning" ' .
								   'title="'.htmlspecialchars($title_hover).'" ' .
								   'data-pesan="'.htmlspecialchars($title_hover).'" ' . // Digunakan untuk alert klik
								   'style="color:#e67e22; cursor:pointer; margin-left:4px; font-weight:bold; font-size:14px;">' .
								   '&#9888;</span>';
				}
			
				// 4. Tentukan status tampilan CHECKBOX
				if ($fields['status_pr_acc'] == 't') {
				//	$check_style = 'display:none;';
			                 $check_style = 'display:none;';
				} else {
					$check_style = 'display:block;';
				}
			
				$tpl->AssignDynamic('row', array(
					'VNO'     => $no++,
					'VJENIS_BARANG' => $fields['kategori_barang'],
					'VGUDANG_FARMASI' => $fields['otoritas_d'],
					'VKODE_ITEM' => $fields['kode_brg'],
					'VNAMA_ITEM' => $fields['nama_brg'],
					'VSARAN_ORDER' => $fields['saran_order'],
					'VNO_SARANOR' => $fields['no_saran_order'],
					'KETERANGAN' => $fields['keterangan'],
					'STATUS' => $fields['status'],
					'SID'    => MYSID,
					'BARANG_SATUAN_ORDER' => $fields['barang_satuan_order'],
					'CHECK'  => $check_style,
					'VCHECK_KETERANGAN'  => $vcheck_ket . $warning_bza,
					'VBZA_WARNING' => '',
					'VROW_BG' => $show_warning ? '#ffe0e0' : '#ffffff',
					'VSTATUS_PR' => $fields['status_pr_acc'] == 't' ? 'Sudah Dilanjutkan PR' : 'Belum Dilanjutkan PR',
				));
				$tpl->parseConcatDynamic('row');
			}
		}else{
			$tpl->assign('row',"<tr><td colspan='22' align='center'>".$base->getLang('Data tidak ditemukan')."</td></tr>");
		}
	
		$tpl->assign(array(
			'CB_GUDANG' => $rsgudang->getMenu2('kode_gk',$kode_gk,false,false,0,'class="textbox" id="kode_gk"'),
			'CB_BARANG' => $rsjenis_barang->getMenu2('jenis_barang',$jenis_barang,false,false,0,'class="textbox" id="jenis_barang"'),
			'VTGL1' => $tgl1,
			'VTGL2' => $tgl2,
			'VKODE_GK' => $kode_gk,
			'VSEL_ALL'   => ($status_pr == 'ALL')   ? 'selected' : '',
			'VSEL_SUDAH' => ($status_pr == 'SUDAH') ? 'selected' : '',
			'VSEL_BELUM' => ($status_pr == 'BELUM') ? 'selected' : '',
		));
		$this->tpl = $tpl;
		
		if($base->db->debug) {
			$base->dbGetOne("SELECT 1=2");
		}
	}


	function sub_act_pr_saran_order($base){
	        //if ($this->S['userdata']->pid == 1) $base->db->debug = true;
		$kode_barang = $this->get_var('kode_barang', '', 'txt');
		$kode_gk = $this->get_var('kode_gk','' , 'txt');
		$saran_order = $this->get_var('saran_order','' , 'txt');
		$jenis_barang = $this->get_var('jenis_barang','' , 'txt');
		$barang_satuan_order = $this->get_var('barang_satuan','' , 'txt');
		$user_id = $this->S['userdata']->pid;
		$now = date('dmY');

		$prefix_hari = 'SR-' . $now;
		$last_seq = $base->dbGetOne("SELECT COALESCE(MAX(CAST(NULLIF(REGEXP_REPLACE(no_saran_order, '^SR-[0-9]{8}-', ''), '') AS INTEGER)), 0)
									 FROM pr_saran_order
									 WHERE no_saran_order LIKE '$prefix_hari-%'
									 AND create_time::date = CURRENT_DATE");
		$next_seq = (int)$last_seq + 1;
		$no_saran_order = $prefix_hari . '-' . str_pad($next_seq, 3, '0', STR_PAD_LEFT);

		header('Content-Type: application/json');
		if(empty($kode_barang)){
			echo json_encode([
				'status' => 'error',
				'msg' => 'Tidak ada barang yang dipilih'
			]);
			exit;
		}
		$base->db->beginTrans();
		if($no_saran_order){
			/* $check = $base->dbgetOne("SELECT count(p.psoid) as checks 
									 FROM pr_saran_order p 
									 WHERE p.create_time::date = CURRENT_DATE AND p.no_saran_order = '$no_saran_order' AND p.kategori_barang = '$jenis_barang'");
	
			if($check >  0){
				echo json_encode([
					'status' => 'error',
					'msg' => 'Hari ini Sudah Melakukan Saran Order'
				]);
				 $base->db->rollbackTrans();
				exit;
			}else{ */


				$valid_barang_data = [];

				foreach($kode_barang as $i => $kb){
					$so = isset($saran_order[$i]) ? $saran_order[$i] : 0;
					$so = (int) str_replace('.', '', $so);
					$satuan_item = isset($barang_satuan_order[$i]) ? $barang_satuan_order[$i] : '';
					$valid_barang_data[$i] = [
						'kb' => $kb,
						'so' => $so,
						'satuan_item' => $satuan_item
					];
				}
				
				$insert = true; 
				
				foreach($valid_barang_data as $data){
					if($data['so'] == '0' || $data['so'] == 0){
						echo json_encode([
							'status' => 'error',
							'msg' => 'Proses simpan SR Sytem tidak bisa dilakukan karena masih ada qty 0'
						]);
						$base->db->rollbackTrans();
						exit;
					}
					$insert = $base->dbQuery("INSERT INTO pr_saran_order (kode_gk, kode_brg, saran_order, no_saran_order, status, keterangan ,  create_time, create_id, kategori_barang,
								barang_satuan_order)    VALUES('$kode_gk', '{$data['kb']}', {$data['so']}, '$no_saran_order', 'Reguler', 'SR SYSTEM', NOW(), '$user_id', '$jenis_barang', '{$data['satuan_item']}')");
				
					if(!$insert){
						$base->db->rollbackTrans();
						echo json_encode([
							'status' => 'failed',
							'msg' => 'Data gagal disimpan, terjadi kesalahan pada proses insert'
						]);
						exit;
					}
				}
				
				if($insert){
					$base->db->commitTrans();
					echo json_encode([
						'status' => 'success',
						'msg' => 'Data berhasil disimpan'
					]);
					exit;
				}



			//}
		}

		 // --- HANDLE COMMIT / ROLLBACK ---
                if ($base->db->debug == true) {
                        $base->db->rollbackTrans();
                        die("DEBUG MODE ACTIVE");
                }
	}


	function sub_simpan_pr_saran_order_act($base) {
		//if ($this->S['userdata']->pid == 1) $base->db->debug = true;

		$check_list       = $this->get_var('check_list', array(), 'txt');
		$arr_nomor_saran  = $this->get_var('vnomor_saran_order', array(), 'txt');
		$arr_qty          = $this->get_var('saran_order_qty', array(), 'txt');
		$arr_kode_item    = $this->get_var('kode_item', array(), 'txt');
		$arr_kode_gk      = $this->get_var('kode_gk', array(), 'txt');
		$arr_satuan_order = $this->get_var('satuan_order', array(), 'txt');

		// get_var() tidak meng-escape ISI array, jadi escape manual tiap elemen
		$esc = function ($v) { return pg_escape_string((string) $v); };

		$base->kcfg['soft_error'] = true;
		$base->db->beginTrans();
		$ok = true;

		// --- LOGIKA GROUPING ---
		// Kita kelompokkan data berdasarkan kode_gk agar 1 kode_gk = 1 header
		$grouped_data = [];
		if (is_array($check_list)) {
			foreach ($check_list as $key => $val) {
				$gk = $esc($arr_kode_gk[$key]);
				$grouped_data[$gk][] = [
					'no_saran'     => $esc($arr_nomor_saran[$key]),
					'qty'          => (float) $arr_qty[$key],
					'kode_item'    => $esc($arr_kode_item[$key]),
					'satuan_order' => $esc($arr_satuan_order[$key]),
				];
			}
		}

		if (empty($grouped_data)) {
			$base->db->rollbackTrans();
			$base->kcfg['soft_error'] = false;
			$base->getMessagePage("Tidak ada data yang dipilih.");
			return;
		}

		// Prefetch SEMUA kode_brg yang dibutuhkan (gabungan semua grup) dalam 1 query,
		// bukan query mst_barang berulang per item di dalam loop
		$all_kode_item = array();
		foreach ($grouped_data as $items) {
			foreach ($items as $item) {
				$all_kode_item[$item['kode_item']] = true;
			}
		}
		$in_kode_item = "'" . implode("','", array_keys($all_kode_item)) . "'";
		$rs_barang = $base->dbQuery("SELECT kode_brg, harga_dasar, kel_brg, nama_brg, kode_satuan
									  FROM mst_barang WHERE kode_brg IN ($in_kode_item)");
		$barang_map = array();
		while (!$rs_barang->EOF) {
			$barang_map[$rs_barang->fields['kode_brg']] = $rs_barang->fields;
			$rs_barang->moveNext();
		}

		// Struktur tabel diambil sekali, dipakai berulang oleh GetInsertSQL()
		$rs_header_struct = $base->dbQuery("SELECT * FROM spb_gudang_kecil WHERE 1 = 2");
		$rs_detail_struct = $base->dbQuery("SELECT * FROM spb_gudang_kecil_d WHERE 1 = 2");

		$tgl_spbgk = date('Y-m-d');
		$create_time = date('Y-m-d H:i:s');
		$petugas_peminta = $this->S['userdata']->real_name;
		$create_id = $this->S['userdata']->pid;

		$update_pairs = array(); // dikumpulkan dulu, di-UPDATE sekaligus di akhir (bukan per item)

		// FT-228138-TC84119-Penambahan_fitur_Forecasting_PO_SMHG[AI] START
		// Iterasi per grup kode_gk, lalu pecah menjadi chunks maks 20 item per PR header
		foreach ($grouped_data as $kode_gk => $items) {
			$is_inpatient = ($kode_gk == 93) ? 'f' : 't';
			$param_kode_pr = 'PR PHARMACY';

			$chunks = array_chunk($items, 20);

			foreach ($chunks as $chunk) {
				$kode_spbgk = $base->dbGetOne("select get_next_kode_pr('$param_kode_pr', '$is_inpatient')");

				$total_header = 0;
				$all_no_saran = [];

				foreach ($chunk as $item) {
					$harga = isset($barang_map[$item['kode_item']]) ? $barang_map[$item['kode_item']]['harga_dasar'] : 0;
					$total_header += ($item['qty'] * $harga);
					$all_no_saran[] = $item['no_saran'];
				}
				$keterangan = "SR System: " . implode(', ', array_unique($all_no_saran));

				// 1. INSERT HEADER — satu per chunk (maks 20 item)
				$record = array(
					'tgl_spbgk'       => $tgl_spbgk,
					'petugas_peminta' => $petugas_peminta,
					'status'          => 1,
					'keterangan'      => $keterangan,
					'kode_gk'         => $kode_gk,
					'create_id'       => $create_id,
					'create_time'     => $create_time,
					'kode_spbgk'      => $kode_spbgk,
					'is_farmasi'      => 't',
					'is_purchase'     => 't',
					'is_inpatient'    => $is_inpatient,
					'total'           => $total_header,
				);
				$ok = $base->dbQuery($base->db->GetInsertSQL($rs_header_struct, $record));

				if ($ok) {
					$zz = 1;
					// 2. INSERT DETAIL per item dalam chunk
					foreach ($chunk as $item) {
						$fields      = isset($barang_map[$item['kode_item']]) ? $barang_map[$item['kode_item']] : array();
						$harga_dasar = isset($fields['harga_dasar']) ? $fields['harga_dasar'] : 0;
						$sub_total   = $harga_dasar * $item['qty'];
						$kode_spbgk_d = $this->_get_next_po_ruang_detail($kode_spbgk, $zz++);

						$record_d = array(
							'kode_brg'        => $item['kode_item'],
							'banyak'          => $item['qty'],
							'kode_spbgk'      => $kode_spbgk,
							'nama_barang'     => isset($fields['nama_brg']) ? $fields['nama_brg'] : '',
							'harga_dasar'     => $harga_dasar,
							'sub_total'       => $sub_total,
							'kode_spbgk_d'    => $kode_spbgk_d,
							'kode_satuan'     => $item['satuan_order'],
							'kode_gk_ruangan' => $kode_gk,
						);
						$ok = $base->dbQuery($base->db->GetInsertSQL($rs_detail_struct, $record_d));
						if (!$ok) break 3; // Keluar dari ketiga loop jika error

						$update_pairs[] = "('{$item['no_saran']}','{$item['kode_item']}')";
					}
				}

				if (!$ok) break 2;
			}
		}
		// FT-228138-TC84119-Penambahan_fitur_Forecasting_PO_SMHG[AI] END

		// 3. UPDATE status_pr_acc — SATU query untuk semua pasangan, bukan per item di dalam loop
		if ($ok && !empty($update_pairs)) {
			$ok = $base->dbQuery("UPDATE pr_saran_order SET status_pr_acc = true
								   WHERE (no_saran_order, kode_brg) IN (" . implode(',', $update_pairs) . ")");
		}

		$base->kcfg['soft_error'] = false;

		if (!$ok) {
			$errmsg = $base->db->errorMsg();
			$base->db->rollbackTrans();
			$base->getMessagePage("Error: " . $errmsg);
		} else {
			$base->db->commitTrans();
			echo "<script>location.replace('?mod=pr_saran_saran_order');</script>";
		}
	}

	function sub_show_satuan_barang($base){
		//if ($this->S['userdata']->pid == 1) $base->db->debug = true;
		$nama_satuan = $this->get_var('nama_satuan'); 
		$isi_satuan  = $this->get_var('isi_satuan'); 
		$kode_barang = $this->get_var('kode_barang'); 
		$saran_order = $this->get_var('saran_order'); 
		header('Content-Type: application/json');
		$rs = $base->dbQuery("SELECT p.kode_satuan , p.isikecil FROM barang_satuan p WHERE p.kode_brg = '$kode_barang' AND p.kode_satuan = '$nama_satuan' AND p.is_aktif IS true");
		$data  = $rs->fields;
		if($data['isikecil'] > 1){

			$perhitungan = ceil($saran_order / $data['isikecil']);


			echo json_encode([
				'status' => 'success',
				'qty' => $perhitungan
			]);
			exit;
		}else{
			echo json_encode([
				'status' => 'success',
				'qty' => $saran_order
			]);
			exit;
		}
	}

	function _get_next_po_ruang_detail($kode_po,$i)
	{
	  if ($i <10){$nomor=$kode_po.'-000'.$i;}
	  elseif ($i <100){$nomor=$kode_po.'-00'.$i;}
	  elseif ($i <1000){$nomor=$kode_po.'-0'.$i;}
	  else {$nomor=$kode_po.'-'.$i;}
	  return $nomor;
	}

}
?>
