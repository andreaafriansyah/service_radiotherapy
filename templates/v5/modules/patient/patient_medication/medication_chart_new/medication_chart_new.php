<?php

    # load class patient
    require_once('../../patient.php');
    LoadClass('dateparse');

    class medication_chart_new extends patient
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
	    $dp = New Dateparse;
            $jwt = create_token();
            //check_login($base);
            //if ($this->S['userdata']->pid == 1) $base->db->debug = true;

            $tpl = $base->_get_tpl('modules/patient/patient_medication/medication_chart_new/medication_chart_new.html');
            $pid = $this->get_var('pid');
            $regnum = $this->get_var('regnum');
            $regpid = intval($this->get_var('regpid'));
            $mdl = $this->get_var('mdl', 'Bill');
            $back = $this->get_var('back', '');
            $realpath = $base->kcfg['relpath'] . 'templates/' . $_SESSION['template'];
            $mode = $this->get_var('mode');
            $is_inpatient = $base->dbQuery("SELECT is_inpatient FROM regpatient WHERE regpid = ".$regpid);

			$iframe = $this->get_var('iframe', '', 'txt');

            $tpl->assign(array(
                'RELPATH'           => $realpath,
                'PROFILE_HEADER'    => $iframe == 'v6' ? '' : _getProfilePasientHeader ($base, $pid, $regnum, $jwt, $regpid),
                'NAV'               => $iframe == 'v6' ? '' : _getNav($base, $pid, $regnum, $jwt, $regpid),
                'class_nav_col'     => $iframe == 'v6' ? 'col-sm-12' : 'col-sm-10',
                'is_v6'             => $iframe == 'v6' ? 't' : 'f',
                'disp_v6'           => $iframe == 'v6' ? 'none' : '',
                'PID'               => $pid,
                'REGNUM'            => $regnum,
                'REGPID'            => $regpid,
                'RND'               => rand(100,100000),
                'MDL'               => $mdl,
                'BACK'              => $back,
                'MRNUMBER'          => $pid,

            ));

	    $tpl->defineDynamicBlock(array('row','rowtop','rowhari','rowjam'));
            //print_r($_GET);

	    //B: Set data plotting
	    $rs_daily = $base->dbQuery("SELECT a.*, COALESCE(b.kode_trans_d,b.kode_trans_daily_d) as kode_trans_daily_d, c.tgl_realisasi, c.jam_realisasi
						, get_name(c.create_id) as user_beri, get_name(d.create_id) as user_verif
						, a.tidak_diberikan, a.alasan_tidak_diberikan, a.alasan_tidak_diberikan_txt, a.data_tidak_diberikan
						, b.obat_dihentikan, b.obat_dihentikan_ket, b.kegunaan, get_name(a.create_id) as user_plotting
						, b.konversi_satuan
                                        FROM patient_medication_daily a
                                        JOIN patient_medication_setting b ON (a.pmsid = b.pmsid)
					LEFT JOIN patient_medication_daily_d c ON (a.pmdid = c.pmdid)
					LEFT JOIN patient_medication_daily_verif d ON (a.pmdid = d.pmdid)
                                        WHERE b.regpid = ".$regpid);
		
	    if(!$rs_daily->EOF){
		$sudah_plotting = 't';

		$min = $max = '';
		while(!$rs_daily->EOF){
			//B: Get minmax
			if($min == '') $min = strtotime($rs_daily->fields['tgl_plot']);
			else{
				if($min > strtotime($rs_daily->fields['tgl_plot']) ) $min = strtotime($rs_daily->fields['tgl_plot']);
			}

			if($max == '') $max = strtotime($rs_daily->fields['tgl_plot']);
			else{
				if($max < strtotime($rs_daily->fields['tgl_plot']) ) $max = strtotime($rs_daily->fields['tgl_plot']);
			}
			//E: Get minmax

			$tgl_plot = date('Y-m-d', strtotime($rs_daily->fields['tgl_plot']));
			$plotting['flag'][$rs_daily->fields['kode_trans_daily_d']][$tgl_plot][$rs_daily->fields['jam_plot']] = 't';
			$plotting['id_plot'][$rs_daily->fields['kode_trans_daily_d']][$tgl_plot][$rs_daily->fields['jam_plot']] = $rs_daily->fields['pmdid'];
			$plotting['qty_plot'][$rs_daily->fields['kode_trans_daily_d']][$tgl_plot][$rs_daily->fields['jam_plot']] = $rs_daily->fields['qty_plot'];
			$plotting['tgl_realisasi'][$rs_daily->fields['kode_trans_daily_d']][$tgl_plot][$rs_daily->fields['jam_plot']] = $rs_daily->fields['tgl_realisasi'];
                        $plotting['jam_realisasi'][$rs_daily->fields['kode_trans_daily_d']][$tgl_plot][$rs_daily->fields['jam_plot']] = $rs_daily->fields['jam_realisasi'];
                        $plotting['user_beri'][$rs_daily->fields['kode_trans_daily_d']][$tgl_plot][$rs_daily->fields['jam_plot']] = $rs_daily->fields['user_beri'];
                        $plotting['user_verif'][$rs_daily->fields['kode_trans_daily_d']][$tgl_plot][$rs_daily->fields['jam_plot']] = $rs_daily->fields['user_verif'];
			$plotting['tidak_diberikan'][$rs_daily->fields['kode_trans_daily_d']][$tgl_plot][$rs_daily->fields['jam_plot']] = $rs_daily->fields['tidak_diberikan'];
                        $plotting['alasan_tidak_diberikan'][$rs_daily->fields['kode_trans_daily_d']][$tgl_plot][$rs_daily->fields['jam_plot']] = $rs_daily->fields['alasan_tidak_diberikan'];
                        $plotting['alasan_tidak_diberikan_txt'][$rs_daily->fields['kode_trans_daily_d']][$tgl_plot][$rs_daily->fields['jam_plot']] = $rs_daily->fields['alasan_tidak_diberikan_txt'];
                        $plotting['data_tidak_diberikan'][$rs_daily->fields['kode_trans_daily_d']][$tgl_plot][$rs_daily->fields['jam_plot']] = $rs_daily->fields['data_tidak_diberikan'];
			$plotting['obat_dihentikan'][$rs_daily->fields['kode_trans_daily_d']][$tgl_plot][$rs_daily->fields['jam_plot']] = $rs_daily->fields['obat_dihentikan'];
			$plotting['obat_dihentikan_ket'][$rs_daily->fields['kode_trans_daily_d']][$tgl_plot][$rs_daily->fields['jam_plot']] = $rs_daily->fields['obat_dihentikan_ket'];
			$plotting['kegunaan'][$rs_daily->fields['kode_trans_daily_d']][$tgl_plot][$rs_daily->fields['jam_plot']] = $rs_daily->fields['kegunaan'];
			$plotting['user_plotting'][$rs_daily->fields['kode_trans_daily_d']][$tgl_plot][$rs_daily->fields['jam_plot']] = $rs_daily->fields['user_plotting'];
			$plotting['konversi_satuan'][$rs_daily->fields['kode_trans_daily_d']][$tgl_plot][$rs_daily->fields['jam_plot']] = $rs_daily->fields['konversi_satuan'];

			$rs_daily->moveNext();
		}

		//B: rev_mc_new
		$rs_ttd_pas = $base->dbQuery("SELECT a.* FROM patient_medication_ttd_patient a WHERE a.regpid = ".$regpid);
		while(!$rs_ttd_pas->EOF){
			$data_ttdp[date('dmY',strtotime($rs_ttd_pas->fields['tgl']))][$rs_ttd_pas->fields['jam']] = $rs_ttd_pas->fields['pmtpid'];

			$rs_ttd_pas->moveNext();
		}
		//E: rev_mc_new

		//B: Loop Tgl
		$begin = $min;
		$end = $max;
		$datediff = $end - $begin;
		$num = round($datediff / (60 * 60 * 24));

		$x = $z = 0;
		$tgl = date('Y-m-d', $min);
		do {
			$z++;
                        if (($z % 2) == 0) $warna = '#81a0d1';
                        else $warna = '#9ac477';

			$loop_tgl[] = $tgl;

			$tpl->assignDynamic('rowtop',array(
				'TGL'   => $dp->isodate2stringina($tgl),
				'WARNA' => $warna,
				'tgl_js'=> date('dmY', strtotime($tgl)),
                        ));
                        $tpl->parseConcatDynamic('rowtop');
			$tpl->parseConcatDynamic('rowhari');

			//B: rev_mc_new	
			for($xxx=1;$xxx<=23;$xxx++){
				$jamp = str_pad($xxx,2,'0',STR_PAD_LEFT);
				if($data_ttdp[date('dmY', strtotime($tgl))][$jamp] != '') $bg = '#7bfff9';
				else $bg = '';

				$tpl->assignDynamic('rowjam',array(
        	                        'bgjam_'.$jamp => $bg,
	                        ));
			}
			$tpl->assignDynamic('rowjam',array(
                                'tgl_js'=> date('dmY', strtotime($tgl)),
                        ));
			//E: rev_mc_new
                	$tpl->parseConcatDynamic('rowjam');

			$tgl = date('Y-m-d', strtotime($tgl." + 1 day"));
			$x++;
		} while($x <= $num);
		//E: Loop Tgl
	    }
	    //E: Set data plotting

	    //Cek yg sudah kadung terverif/diberi
	    $rs_trans = $base->dbQuery("SELECT a.*
                                        FROM patient_medication_daily_trans a
                                        JOIN patient_medication_daily b ON (a.pmdid = b.pmdid)
                                        JOIN patient_medication_setting c ON (b.pmsid = c.pmsid)
                                        WHERE b.tidak_diberikan IS NOT TRUE AND c.regpid = ".$regpid);

	    while(!$rs_trans->EOF){
		$data_kadung1['qty'][$rs_trans->fields['kode_trans_d']] += $rs_trans->fields['qty_use'];

		$data_kadung2['kode_trans_d'][$rs_trans->fields['pmdid']][] = $rs_trans->fields['kode_trans_d'];
		$data_kadung2['kode_trans_d_qty'][$rs_trans->fields['pmdid']][$rs_trans->fields['kode_trans_d']] += $rs_trans->fields['qty_use'];

		$rs_trans->moveNext();
	    }

	    //B: Set data eksekusi farmasi
	    $rs_farm = $base->dbQuery("SELECT tr.kode_brg as kode_brg_trans,
                (CASE
                    WHEN pmc2.kode_trans_d IS NOT NULL THEN pmc2.kode_brg_orig
                    WHEN pmc1.kode_trans_d IS NOT NULL THEN pmc1.kode_brg_orig
                    ELSE tr.kode_brg
                END) as kode_brg
                , pmc2.kode_brg_orig,pmc1.kode_brg_orig, pmc2.kode_trans_d, pmc1.kode_trans_d
                , sum(tr.banyak) as diberi0 , DATE(t.tgl_resep) AS tgl
                , t.kode_trans_daily,tr.nama_barang, t.no_resep, t.noreg
                , sum(tr.banyak)-COALESCE((
                        SELECT SUM(COALESCE(x.vol,0))
                                FROM gl_transdetail x
                        WHERE x.other_reff_code = t.no_resep AND x.vol > 0
                                 AND x.kode_brg = tr.kode_brg
                        AND x.gttid = 55
                ),0) AS diberi
               ,tr.kode_trans_d
            FROM transaksi t INNER JOIN transaksi_d tr ON (t.kode_trans=tr.kode_trans)
               INNER JOIN mst_barang mb ON mb.kode_brg = tr.kode_brg
               LEFT JOIN patient_medication_changes pmc1 ON (tr.kode_trans_d = pmc1.kode_trans_d)
               LEFT JOIN patient_medication_changes pmc2 ON (pmc1.kode_trans_d_head = pmc2.kode_trans_d AND pmc1.kode_trans_d_head IS NOT NULL)
               WHERE t.noreg = ".$regpid."
            GROUP BY tr.kode_brg,
              (CASE
                    WHEN pmc2.kode_trans_d IS NOT NULL THEN pmc2.kode_brg_orig
                    WHEN pmc1.kode_trans_d IS NOT NULL THEN pmc1.kode_brg_orig
                    ELSE tr.kode_brg
              END)
            , DATE(t.tgl_resep),t.kode_trans_daily,tr.nama_barang, t.no_resep, tr.kode_trans_d, t.noreg
            , pmc2.kode_brg_orig,pmc1.kode_brg_orig, pmc2.kode_trans_d, pmc1.kode_trans_d
            ORDER BY tr.kode_trans_d ASC");

	    while(!$rs_farm->EOF){
		if(@intval($rs_farm->fields['kode_trans_daily']) > 0){
			//Kurangi diberi dari data kadung
			if($data_kadung1['qty'][$rs_farm->fields['kode_trans_d']] != '') {
				$rs_farm->fields['diberi'] = $rs_farm->fields['diberi'] - @floatval($data_kadung1['qty'][$rs_farm->fields['kode_trans_d']]);
			}

			//B: Data total diberi
			$data_farm[$rs_farm->fields['kode_trans_daily']][$rs_farm->fields['kode_brg']] += $rs_farm->fields['diberi'];
			if($rs_farm->fields['kode_brg'] == 'OBT00000'){
				$data_farm_racik[$rs_farm->fields['kode_trans_daily']][$rs_farm->fields['kode_brg']][$rs_farm->fields['nama_barang']] += $rs_farm->fields['diberi'];
			}
			//E: Data total diberi

			//B: Detail per kode trans diberi
			$d_farm['qty'][$rs_farm->fields['kode_trans_daily']][$rs_farm->fields['kode_brg']][$rs_farm->fields['kode_trans_d']] += $rs_farm->fields['diberi'];
			$d_farm['no_resep'][$rs_farm->fields['kode_trans_daily']][$rs_farm->fields['kode_brg']][$rs_farm->fields['kode_trans_d']] = $rs_farm->fields['no_resep'];
			if($rs_farm->fields['kode_brg'] == 'OBT00000'){
                                $d_farm_racik['qty'][$rs_farm->fields['kode_trans_daily']][$rs_farm->fields['kode_brg']][$rs_farm->fields['nama_barang']][$rs_farm->fields['kode_trans_d']] += $rs_farm->fields['diberi'];
				$d_farm_racik['no_resep'][$rs_farm->fields['kode_trans_daily']][$rs_farm->fields['kode_brg']][$rs_farm->fields['nama_barang']][$rs_farm->fields['kode_trans_d']] = $rs_farm->fields['no_resep'];
			}
			//E: Detail per kode trans diberi
		}

		$rs_farm->moveNext();
	    }

		//$this->myprint_r($data_farm);
		//$this->myprint_r($data_farm_racik);
		//$this->myprint_r($d_farm);
		//$this->myprint_r($d_farm_racik);
	    //E: Set data eksekusi farmasi


	    $sql1 = "SELECT 'f' as is_manual, td.kode_trans, g.name_real AS dokter ,f.is_tipe_udd, f.nama_barang, f.signa, 
                   f.kode_satuan AS kode_satuan_obat, f.peringatan, 
		   (CASE WHEN rr.is_inpatient IS TRUE THEN ((CASE WHEN COALESCE(f.banyak_udd,0) = 0 THEN f.banyak ELSE f.banyak_udd END) *COALESCE(bs.isikecil,1)) ELSE (f.banyak*COALESCE(bs.isikecil,1)) END) AS banyak_udd, -- konversi_satuan_farm
		   (CASE WHEN COALESCE(f.duration,'0') = '0' THEN '1' ELSE f.duration END) as duration, 
		   COALESCE(f.tanggal_mulai,DATE(td.tgl_resep)) AS tgl, 
		   DATE(COALESCE(f.tanggal_mulai,DATE(td.tgl_resep))+(interval '1 day' * (CASE WHEN COALESCE(duration,'0') = '0' THEN '1' ELSE duration END)::integer)) AS tgl_akhir, 
                   COALESCE(f.satuan_dosis,f.kode_satuan) AS kode_satuan, f.satuan_dosis, f.kode_trans_d, f.kode_brg
		   , f.status, /*f.kegunaan_obat,*/ f.waktu_minum_tambahan, mb.kode_satuan as real_satuan, mb.dosis
                   , 1 as tipe_resep
            from transaksi_daily td 
            INNER JOIN transaksi_daily_d f ON (td.kode_trans=f.kode_trans)
            INNER JOIN mst_barang mb ON mb.kode_brg = f.kode_brg
            LEFT JOIN person g ON (td.kode_dr=g.pid)
	    LEFT JOIN barang_satuan bs ON (f.kode_brg = bs.kode_brg AND f.kode_satuan = bs.kode_satuan) -- konversi_satuan_farm
	    JOIN regpatient rr ON (td.noreg = rr.regpid)
            where td.noreg = ".$regpid."
            AND td.kode_trans = f.kode_trans 
            AND td.is_draft=false
            -- AND td.type_data IN ('1','2')
	    -- AND mb.kel_brg IN ('OBAT','ITEM SPESIAL')
	    -- AND COALESCE(f.kegunaan_obat,'') <> 'NON-SELECTIVE'
	    -- ORDER BY tgl, td.kode_trans";

	    $sql2 = "SELECT 't' as is_manual, td.pmimid as kode_trans, g.name_real AS dokter ,'t' as is_tipe_udd, td.nama_brg as nama_barang, 
		        td.signa, td.satuan_obat AS kode_satuan_obat, '' as peringatan, td.jumlah as banyak_udd,
		         '1' as duration, DATE(td.create_time) AS tgl, DATE(NOW()) AS tgl_akhir,
		         td.satuan_obat AS kode_satuan, td.satuan_obat as satuan_dosis, td.kode_manual as kode_trans_d, '' as kode_brg
			 , '' as status, /*td.kegunaan_obat,*/ td.waktu_minum_tambahan, td.satuan_obat as real_satuan, '1' as dosis
                         , 2 as tipe_resep
		  from patient_medication_item_manual td
		  JOIN regpatient r on (td.regpid = r.regpid)
		  JOIN person g ON (r.doctor_id = g.pid)
		  where td.regpid = ".$regpid;

            $sql3 = "SELECT 'f' as is_manual, td.kode_trans, g.name_real AS dokter ,'f' as is_tipe_udd, f.nama_barang, f.signa,
                   f.kode_satuan AS kode_satuan_obat, f.peringatan,
                   (f.banyak*COALESCE(bs.isikecil,1)) AS banyak_udd, -- konversi_satuan_farm
                   (CASE WHEN COALESCE(f.duration,'0') = '0' THEN '1' ELSE f.duration END) as duration,
                   tr.tgl_resep AS tgl,
                   DATE(tr.tgl_resep) AS tgl_akhir,
                   COALESCE(f.satuan_dosis,f.kode_satuan) AS kode_satuan, f.satuan_dosis, f.kode_trans_d, f.kode_brg
                   , '' as status, f.waktu_minum_tambahan, mb.kode_satuan as real_satuan, mb.dosis
                   , 3 as tipe_resep
            FROM transaksi tr
            INNER JOIN transaksi_d f ON (tr.kode_trans=f.kode_trans)
            INNER JOIN transaksi_daily td ON (tr.kode_trans_daily = td.kode_trans)
            LEFT JOIN transaksi_daily_d tdd ON (td.kode_trans = tdd.kode_trans AND tdd.kode_brg = f.kode_brg)
            LEFT JOIN patient_medication_changes pmc1 ON (f.kode_trans_d = pmc1.kode_trans_d)
            LEFT JOIN patient_medication_changes pmc2 ON (f.kode_trans_d = pmc2.kode_trans_d_head AND pmc2.kode_trans_d_head IS NOT NULL)
            INNER JOIN mst_barang mb ON mb.kode_brg = f.kode_brg
            LEFT JOIN person g ON (td.kode_dr=g.pid)
                LEFT JOIN barang_satuan bs ON (f.kode_brg = bs.kode_brg AND f.kode_satuan = bs.kode_satuan) -- konversi_satuan_farm
            JOIN regpatient rr ON (td.noreg = rr.regpid)
            where td.noreg = ".$regpid."
            AND tr.kode_trans = f.kode_trans
            AND td.is_draft=false
            AND tdd.kode_trans_d IS NULL
            AND pmc1.kode_trans_d IS NULL
            AND pmc2.kode_trans_d IS NULL";

	    $sql = "SELECT xx.* FROM (
					{$sql1} 
					UNION ALL 
					{$sql2}
                                        UNION ALL
                                        {$sql3}
				     ) xx 
		    ORDER BY xx.tgl, xx.kode_trans";

	    $rs = $base->dbQuery($sql);

	    if($rs->EOF){
		$tpl->assign('row','');
	    }else{
		while(!$rs->EOF){
			$last_guna[$rs->fields['kode_trans_d']] = $rs->fields['kegunaan_obat'];
			$rs->moveNext();
		}
		$rs->moveFirst();
	    	//Get data Kegunaan
            	$rs_kegunaan = $base->dbQuery("SELECT COALESCE(a.kode_trans_d,a.kode_trans_daily_d) as kode_trans_daily_d, a.kegunaan
                                                FROM patient_medication_setting a
                                                WHERE a.regpid = ".$regpid." ORDER BY a.create_time");

            	while(!$rs_kegunaan->EOF){
        	        if($last_guna[$rs_kegunaan->fields['kode_trans_daily_d']] != $rs_kegunaan->fields['kegunaan']){
	                        $data_guna[$rs_kegunaan->fields['kode_trans_daily_d']] .= " -> ".$rs_kegunaan->fields['kegunaan'];
                        	$last_guna[$rs_kegunaan->fields['kode_trans_daily_d']] = $rs_kegunaan->fields['kegunaan'];
                	}

                	$rs_kegunaan->moveNext();
            	}

		$no = 1;
		while(!$rs->EOF){
                        if($rs->fields['tipe_resep'] == '3'){
                                $kode_satuan = $rs->fields['kode_satuan_obat'];
                        }else{
                                $kode_satuan = (trim(strtolower($rs->fields['satuan_dosis'])) != trim(strtolower($rs->fields['kode_satuan_obat'])) ? strtoupper($rs->fields['satuan_dosis']) : $rs->fields['kode_satuan_obat']);
                        }
			$rs->fields['banyak_udd'] = ceil($rs->fields['banyak_udd']);

			$arr_sig = explode("DD", strtoupper(trim($rs->fields['signa'])));
                        if(@floatval($arr_sig[1]) < 1){
				$def_round = 2;
			}else{
				$def_round = strlen(substr(strrchr($arr_sig[1], "."), 1)); // ambil digit dibelakang koma
			}

			$is_dosis = 'f';
			$konversi_dosis = 1;
			//Jika menggunakan satauan dosis
			if($kode_satuan != $rs->fields['real_satuan'])
			{
				$is_dosis = 't';
				$konversi_dosis = (@floatval($rs->fields['dosis']) <= 0) ? 1 : @floatval($rs->fields['dosis']);
			}

			$diberi = '';
                        if($rs->fields['kode_brg'] == 'OBT00000'){
                                $diberi = $data_farm_racik[$rs->fields['kode_trans']][$rs->fields['kode_brg']][$rs->fields['nama_barang']];
				$diberi_d = $d_farm_racik['qty'][$rs->fields['kode_trans']][$rs->fields['kode_brg']][$rs->fields['nama_barang']];
				$noresep_d = $d_farm_racik['no_resep'][$rs->fields['kode_trans']][$rs->fields['kode_brg']][$rs->fields['nama_barang']];
                        }else{
                                $diberi = $data_farm[$rs->fields['kode_trans']][$rs->fields['kode_brg']];
				$diberi_d = $d_farm['qty'][$rs->fields['kode_trans']][$rs->fields['kode_brg']];
				$noresep_d = $d_farm['no_resep'][$rs->fields['kode_trans']][$rs->fields['kode_brg']];
                        }
			$detail = '';
			if($sudah_plotting == 't'){
				$sisa = @floatval($rs->fields['banyak_udd']);
				$sisa_diberi = $diberi;
				$detail .= '';
				foreach($loop_tgl as $k_tgl => $v_tgl){
					for($x = 1; $x <= 23; $x++){
						$atribut_td = 'class="table-bordered td-center" '; 
						$atribut_td .= ' tgl="'.date('d/m/Y',strtotime($v_tgl)).'" ';
                                                $atribut_td .= ' jam="'.str_pad($x,2,'0',STR_PAD_LEFT).':00" ';
                                                $atribut_td .= ' kode_brg="'.$rs->fields['kode_brg'].'" ';
                                                $atribut_td .= ' kode_trans="'.$rs->fields['kode_trans'].'" ';

						//Jika ada plotting di tgl looping
						if(is_array($plotting['flag'][$rs->fields['kode_trans_d']][$v_tgl])){
							//Jika jam plotting match dengan jam looping
							if($plotting['flag'][$rs->fields['kode_trans_d']][$v_tgl][$x] == 't'){
								// ID Plotting
                                                                $id_plot = @intval($plotting['id_plot'][$rs->fields['kode_trans_d']][$v_tgl][$x]);
								$qty_plot = @floatval($plotting['qty_plot'][$rs->fields['kode_trans_d']][$v_tgl][$x]);
								$tgl_realisasi = $plotting['tgl_realisasi'][$rs->fields['kode_trans_d']][$v_tgl][$x];
                                                                $jam_realisasi = $plotting['jam_realisasi'][$rs->fields['kode_trans_d']][$v_tgl][$x];
                                                                $user_beri = $plotting['user_beri'][$rs->fields['kode_trans_d']][$v_tgl][$x];
                                                                $user_verif = $plotting['user_verif'][$rs->fields['kode_trans_d']][$v_tgl][$x];
								$tidak_diberikan = $plotting['tidak_diberikan'][$rs->fields['kode_trans_d']][$v_tgl][$x];
								$alasan_tidak_diberikan = $plotting['alasan_tidak_diberikan'][$rs->fields['kode_trans_d']][$v_tgl][$x];
								$alasan_tidak_diberikan_txt = $plotting['alasan_tidak_diberikan_txt'][$rs->fields['kode_trans_d']][$v_tgl][$x];
								$data_tidak_diberikan = $plotting['data_tidak_diberikan'][$rs->fields['kode_trans_d']][$v_tgl][$x];
								$obat_dihentikan = $plotting['obat_dihentikan'][$rs->fields['kode_trans_d']][$v_tgl][$x];
								$obat_dihentikan_ket = $plotting['obat_dihentikan_ket'][$rs->fields['kode_trans_d']][$v_tgl][$x];
								$kegunaan = $plotting['kegunaan'][$rs->fields['kode_trans_d']][$v_tgl][$x];
                                                                $user_plotting = $plotting['user_plotting'][$rs->fields['kode_trans_d']][$v_tgl][$x];
								$konversi_satuan = $plotting['konversi_satuan'][$rs->fields['kode_trans_d']][$v_tgl][$x];

								if($tidak_diberikan == 't') // jika plotting daily ini tidak diberikan
								{
									$tooltip_detail = '';
									$tooltip_detail .= '<table style=\'margin:-10px;width:300px;background-color:black;border-radius:10px; \' ><tr><td style=\'text-align:left;padding:5px !important;\'>';
									$tooltip_detail .= '<b><i>'.$rs->fields['nama_barang'].' ['.$kegunaan.']</i>
                                                                                                <br>'.$alasan_tidak_diberikan.'<br>Alasan : '.$alasan_tidak_diberikan_txt;
                                                                        $tooltip_detail .= '</td></tr></table>';

									$atribut_td .= ' style="background-color:#ff2020;cursor:pointer;padding-left:0px;padding-right:0px;" ';

									$show_qty_plot = round($qty_plot * $konversi_satuan, $def_round);

									$detail .= '<td '.$atribut_td.' ><div data-toggle="tooltip" title="'.$tooltip_detail.'" style="width:100%;text-align:center;font-weight:bold;cursor:pointer;" data-pmdid='.$id_plot.' >'.$show_qty_plot.'</div></td>';
								}
								elseif($rs->fields['is_manual'] == 't')
								{
									$list_kd_trans_d = $list_qty_d = $tooltip_detail = '';
									$list_kd_trans_d = $rs->fields['kode_trans_d'].",";
									$list_qty_d = $qty_plot.",";
									$atribut_td .= ' onClick="pemberianObat('.$id_plot.',\''.$list_kd_trans_d.'\',\''.$list_qty_d.'\','.$rs->fields['tipe_resep'].')" ';
									$qty_show = $qty_plot;

									$tooltip_detail .= '<table style=\'margin:-10px;width:300px;background-color:black;border-radius:10px; \' ><tr><td style=\'text-align:left;padding:5px !important;\'>';
									if($tgl_realisasi != '') {
                                                                                $style_custom = ' style="background-color:#00e300;cursor:pointer;padding-left:0px;padding-right:0px;" ';
                                                                                $tooltip_detail .= 'Realisasi Pemberian: '.date('d F Y',strtotime($tgl_realisasi)).' '.$jam_realisasi.'<br>';
                                                                                $tooltip_detail .= 'Diberikan Oleh: '.$user_beri.'<br>';
                                                                        }else{
                                                                                $style_custom = ' style="background-color:yellow;cursor:pointer;padding-left:0px;padding-right:0px;" ';
                                                                        }

                                                                        if($user_verif != '') {
                                                                                $tooltip_detail .= 'Verifikator: '.$user_verif.'<br><br>';
                                                                                if($tgl_realisasi == '')
                                                                                        $style_custom = ' style="background-color:#ffc04c;cursor:pointer;padding-left:0px;padding-right:0px;" ';
                                                                        }

									$atribut_td .= $style_custom;

                                                                        $tooltip_detail .= '<b><i>'.$rs->fields['nama_barang'].' ['.$kegunaan.']</i>
                                                                                                <br>QTY: '.$qty_show;
                                                                        $tooltip_detail .= '</td></tr></table>';

                                                                        $tooltip_detail = str_replace('\\\'','@#', $tooltip_detail);
                                                                        $tooltip_detail = str_replace(array('"','\''),' ', $tooltip_detail);
                                                                        $tooltip_detail = str_replace('@#', '\\\'', $tooltip_detail);

									$show_qty_plot = round($qty_plot * $konversi_satuan, $def_round);

                                                                        $detail .= '<td '.$atribut_td.' ><div data-toggle="tooltip" title="'.$tooltip_detail.'" style="width:100%;text-align:center;font-weight:bold;cursor:pointer;" data-pmdid='.$id_plot.' >'.$show_qty_plot.'</div></td>';

                                                                        $sisa = $sisa - $qty_plot;
								}
								elseif(is_array($data_kadung2['kode_trans_d'][$id_plot])) // apabila yg sudah kadung di verif/beri
								{
                                                                        $list_no_resep = $list_kd_trans_d = $list_qty_d = $tooltip_detail = '';
                                                                        foreach($data_kadung2['kode_trans_d'][$id_plot] as $kdd => $vdd){
                                                                                $list_no_resep .= $noresep_d[$vdd].",";
                                                                                $list_kd_trans_d .= $vdd.",";
										$list_qty_d .= $data_kadung2['kode_trans_d_qty'][$id_plot][$vdd].",";
                                                                        }

									$atribut_td .= ' onClick="pemberianObat('.$id_plot.',\''.$list_kd_trans_d.'\',\''.$list_qty_d.'\','.$rs->fields['tipe_resep'].')" ';
                                                                        $qty_show = $qty_plot;

										
									$tooltip_detail .= '<table style=\'margin:-10px;width:300px;background-color:black;border-radius:10px; \' ><tr><td style=\'text-align:left;padding:5px !important;\'>';
									if($tgl_realisasi != '') {
										$style_custom = ' style="background-color:#00e300;cursor:pointer;padding-left:0px;padding-right:0px;" ';
										$tooltip_detail .= 'Realisasi Pemberian: '.date('d F Y',strtotime($tgl_realisasi)).' '.$jam_realisasi.'<br>';
                                                                                $tooltip_detail .= 'Diberikan Oleh: '.$user_beri.'<br>';
									}else{
										$style_custom = ' style="background-color:yellow;cursor:pointer;padding-left:0px;padding-right:0px;" ';
									}

									if($user_verif != '') {
										$tooltip_detail .= 'Verifikator: '.$user_verif.'<br><br>';
										if($tgl_realisasi == '')
											$style_custom = ' style="background-color:#ffc04c;cursor:pointer;padding-left:0px;padding-right:0px;" ';
									}

									$atribut_td .= $style_custom;

                                                                        $tooltip_detail .= '<b><i>'.$rs->fields['nama_barang'].' ['.$kegunaan.']</i>
                                                                                                <br>No. Resep Farmasi: </b>'.$list_no_resep.'
                                                                                                <br>QTY Farmasi: '.$qty_show;
									$tooltip_detail .= '</td></tr></table>';

                                                                        $tooltip_detail = str_replace('\\\'','@#', $tooltip_detail);
                                                                        $tooltip_detail = str_replace(array('"','\''),' ', $tooltip_detail);
                                                                        $tooltip_detail = str_replace('@#', '\\\'', $tooltip_detail);

									$show_qty_plot = round($qty_plot * $konversi_satuan, $def_round);

                                                                        $detail .= '<td '.$atribut_td.' ><div data-toggle="tooltip" title="'.$tooltip_detail.'" style="width:100%;text-align:center;font-weight:bold;cursor:pointer;" data-pmdid='.$id_plot.' >'.$show_qty_plot.'</div></td>';

									$sisa = $sisa - $qty_plot;
								}
								else
								{
								   //Jika masih ada sisa loop diberi, matchingin dengan plotting
								   if($sisa_diberi > 0){

									if($sisa_diberi < $qty_plot){
										$pake_sisa = 't';
									}else{
                                                                                $pake_sisa = 'f';
									}
									$kode_d[$id_plot] = $qty_d[$id_plot] = array();
									$detail_match = $list_no_resep = $list_kd_trans_d = $list_qty_d = $tooltip_detail = '';
									$loop_qty_d = 0;
									foreach($diberi_d as $kd => $vd){
										if($detail_match == 't' || $vd == 0) continue; // jika sudah match atau qty loop 0 continue saja

										if( ($loop_qty_d + $vd) - $qty_plot >= 0){
											$kode_d[$id_plot][] = $kd;
											$qty_d[$id_plot][] = $qty_plot - $loop_qty_d; // buat simpen qty_use -pm_trans
											$diberi_d[$kd] = ($loop_qty_d + $diberi_d[$kd]) - $qty_plot; // Set penyesuaian diberi
											
											$detail_match = 't';
										}else{
											$kode_d[$id_plot][] = $kd;
											$qty_d[$id_plot][] = $vd; // buat simpen qty_use -pm_trans
											$diberi_d[$kd] = 0; // set penyesuaian diberi dibuat kosong untuk habisi di loop berjalan
											$loop_qty_d = $loop_qty_d + $vd; //temp qty untuk ngecek ke loop selanjutnya
										}
									}
									
									foreach($kode_d[$id_plot] as $kdd => $vdd){
										$list_no_resep .= $noresep_d[$vdd].",";
                                                                                $list_kd_trans_d .= $vdd.",";
										$list_qty_d .= $qty_d[$id_plot][$kdd].",";
                                                                        }

									if($pake_sisa == 't'){
										$qty_show = $sisa_diberi;
									}else{
										$atribut_td .= ' style="background-color:yellow;cursor:pointer;padding-left:0px;padding-right:0px;" ';
	                                                                        $atribut_td .= ' onClick="pemberianObat('.$id_plot.',\''.$list_kd_trans_d.'\',\''.$list_qty_d.'\','.$rs->fields['tipe_resep'].')" ';
										$qty_show = $qty_plot;
									}
				
									$tooltip_detail .= '<table style=\'margin:-10px;width:300px;background-color:black;border-radius:10px; \' ><tr><td style=\'text-align:left;padding:5px !important;\'>';
									$tooltip_detail .= '<b><i>'.$rs->fields['nama_barang'].' ['.$kegunaan.']</i>
                                                                                                <br>No. Resep Farmasi: </b>'.$list_no_resep.'
												<br>QTY Farmasi: '.$qty_show.'</p>';
									$tooltip_detail .= '</td></tr></table>';

									$tooltip_detail = str_replace('\\\'','@#', $tooltip_detail);
                                                                        $tooltip_detail = str_replace(array('"','\''),' ', $tooltip_detail);
                                                                        $tooltip_detail = str_replace('@#', '\\\'', $tooltip_detail);

									$show_qty_plot = round($qty_plot * $konversi_satuan, $def_round);

									$detail .= '<td '.$atribut_td.' ><div data-toggle="tooltip" title="'.$tooltip_detail.'" style="width:100%;text-align:center;font-weight:bold;cursor:pointer;" data-pmdid='.$id_plot.' >'.$show_qty_plot.'</div></td>';
                                                                        $sisa_diberi = $sisa_diberi - $qty_plot;
								   }else{
									$show_qty_plot = round($qty_plot * $konversi_satuan, $def_round);

									if($obat_dihentikan == 't'){
										$tooltip_detail = '';
                                	                                        $tooltip_detail .= '<table style=\'margin:-10px;width:300px;background-color:black;border-radius:10px; \' ><tr><td style=\'text-align:left;padding:5px !important;\'>';
                        	                                                $tooltip_detail .= 'Obat Dihentikan<br>Alasan : '.$obat_dihentikan_ket;
                	                                                        $tooltip_detail .= '</td></tr></table>';

        	                                                                $atribut_td .= ' style="background-color:grey;cursor:pointer;padding-left:0px;padding-right:0px;" ';
	                                                                        $detail .= '<td '.$atribut_td.' ><div data-toggle="tooltip" title="'.$tooltip_detail.'" style="width:100%;text-align:center;font-weight:bold;cursor:pointer;" data-pmdid='.$id_plot.' >'.$show_qty_plot.'</div></td>';
		
									}else{ // kolom normal pisan
										$tooltip_detail = '';
                                                                                $tooltip_detail .= '<table style=\'margin:-10px;width:300px;background-color:black;border-radius:10px; \' ><tr><td style=\'text-align:left;padding:5px !important;\'>';
                                                                                $tooltip_detail .= 'Kegunaan Obat : '.$kegunaan.' ('.$user_plotting.')';
                                                                                $tooltip_detail .= '</td></tr></table>';
										$detail .= '<td '.$atribut_td.' ><div data-toggle="tooltip" title="'.$tooltip_detail.'" style="width:100%;text-align:center;font-weight:bold;cursor:pointer;" data-pmdid='.$id_plot.' >'.$show_qty_plot.'</div></td>';
									}
								   }
								   $sisa = $sisa - $qty_plot;
								}
                                                        }else{
                                                                $detail .= '<td '.$atribut_td.' ></td>';
                                                        }
						}else{
							$detail .= '<td '.$atribut_td.' ></td>';
						}
					}
					$detail .= '<td class="table-bordered" style="text-align:center;">'.@floatval(round(abs($sisa * $konversi_dosis),$def_round)).'</td>';
				}
				$detail .= '';
			}else{
				$detail = '<td colspan="24" style="text-align:center;">&nbsp;</td>';
			}

			if($rs->fields['status'] == '2') // Jika item sudah di close
			{
				$pengaturan = '<i style="color:red;">(Item di Stop)</i>';
			}
			else{
	                        $pengaturan = '<input type="button" name="btn_setting" class="btn btn-primary btn-xs" id="btn_setting" value="Pengaturan" onClick="setting_medication('.$rs->fields['kode_trans_d'].','.$rs->fields['tipe_resep'].');"></input>';
			}

			$waktu_minum_tambahan = '';
			if($rs->fields['waktu_minum_tambahan'] != ''){
				if($rs->fields['waktu_minum_tambahan'] == 'SEBELUM MAKAN') $waktu_minum_tambahan = 'AC';
				elseif($rs->fields['waktu_minum_tambahan'] == 'SAAT MAKAN') $waktu_minum_tambahan = 'DC';
				elseif($rs->fields['waktu_minum_tambahan'] == 'SESUDAH MAKAN') $waktu_minum_tambahan = 'PC';
				elseif($rs->fields['waktu_minum_tambahan'] == 'PENGGUNAAN LUAR') $waktu_minum_tambahan = 'UE';
				elseif($rs->fields['waktu_minum_tambahan'] == 'PEMAKAIAN DIKETAHUI') $waktu_minum_tambahan = 'UC';
				elseif($rs->fields['waktu_minum_tambahan'] == 'SETIAP JAM') $waktu_minum_tambahan = 'OH';
				elseif($rs->fields['waktu_minum_tambahan'] == 'SETIAP PAGI') $waktu_minum_tambahan = 'OM';
				elseif($rs->fields['waktu_minum_tambahan'] == 'SETIAP MALAM') $waktu_minum_tambahan = 'ON';
				elseif($rs->fields['waktu_minum_tambahan'] == 'SEBELUM TIDUR') $waktu_minum_tambahan = 'AN';
			}

                        if($rs->fields['is_manual'] != 't'){
                                if($rs->fields['tipe_resep'] == '1'){
                                        $act_diberi = "<b style='cursor:pointer;color:blue;' title='Detail Disiapkan' onClick='detailDisiapkan(".$rs->fields['kode_trans_d'].");'>".$diberi."</b>";
                                }else{
                                        $act_diberi = $diberi;
                                }
                        }else{
                                $act_diberi = @floatval($rs->fields['banyak_udd']);
                        }

			$tpl->assignDynamic('row',array(
				'no'		=> $no,
				'dr'		=> $rs->fields['dokter'],
				'UDD'		=> $rs->fields['is_tipe_udd'] == 'f' ? 'Non UDD' : 'UDD',
                                'obat'		=> $rs->fields['nama_barang'] . ($rs->fields['is_manual'] == 't' ? "&nbsp; <b style='color:red;'>Obat Dibawa Pasien</b>" : '') . ($rs->fields['kegunaan_obat'] == '' ? '' : " &nbsp; <b style='color:red;'>".$rs->fields['kegunaan_obat']."</b>") .($data_guna[$rs->fields['kode_trans_d']] != '' ? "<b style='color:red;'>".$data_guna[$rs->fields['kode_trans_d']]."</b>":""). ' &nbsp; ('.$rs->fields['signa'] . ' ' . $kode_satuan . ') ',
                                'qty'		=> @floatval($rs->fields['banyak_udd'] * $konversi_dosis),
                                'startdate'	=> $rs->fields['tgl'],
				'enddate'	=> $rs->fields['tgl_akhir'],
				'sat'		=> $kode_satuan,
				'diberi'	=> $act_diberi,
				'detail'	=> $detail,
				'pengaturan'	=> $pengaturan,
				'waktu_minum_tambahan' => $waktu_minum_tambahan,
			));
			$no++;
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}
	    }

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

            $tpl->echoParsedPage();

	} /*}}}*/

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
                    , to_char(a.modify_time,'DD-Mon-YYYY HH24:MI') AS modify_time,a.ttd_petugas,a.ttd_pasienkel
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
	//print_r($this->P);
	#if($this->S['userdata']->pid == 1) $base->db->debug = true;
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
	    $rec['ttd_petugas'] = $param['ptmed_chart1'];
	    $rec['ttd_pasienkel'] = $param['ptmed_chart2'];
            $q = array("{$param['tanggalku']} {$jamku[0]}:00:00", "{$param['tanggalku']} $jam2:59:59", $rec['kode_brg'], $rec['kode_trans_daily']);

            if ($rec['is_reject'] != 't') 
            {
              $rec['qty'] = $param['jml'];
              $rec['is_reject'] = 'f';
            }
            else $rec['qty'] = 0;

            //$base->db->debug = true;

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
        $tpl = $base->_get_tpl('modules/patient/patient_medication/medication_chart_new/test.html');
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

            $tpl = $base->_get_tpl('modules/patient/patient_medication/medication_chart_new/one.html');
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
              DATE(DATE(td.tgl_resep)+(interval '1 day' * (CASE WHEN COALESCE(duration,'0') = '0' THEN '1' ELSE duration END)::integer)) AS tgl_akhir,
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
               MAX(tgl_resep +  (interval '1 day' * (CASE WHEN COALESCE(duration,'0') = '0' THEN '1' ELSE duration END)::integer) ) AS akhir, 
               MAX(tgl_resep +  (interval '1 day' * (CASE WHEN COALESCE(duration,'0') = '0' THEN '1' ELSE duration END)::integer) )-MIN(tgl_resep) AS totalhari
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

	function sub_setting_medication_chart($base)
	{
		$tpl = $base->_get_tpl('modules/patient/patient_medication/medication_chart_new/setting_medication_chart.html');
		$tpl->defineDynamicBlock('row_first');
		$dp = New Dateparse;
		$jm = date('H');
		//$mt = date('i');
		$tgl_mulai = date('d-m-Y');
		$id = $this->get_var('id','','int');
                $tipe_resep = $this->get_var('tipe_resep','','txt');
		$def_qty_plot_manual = 1; // default qty plot

		if($id < 0){
			$is_manual = 't';
		}else{
			$is_manual = 'f';
		}

                if($tipe_resep == '3'){
                        $fieldTransid = 'kode_trans_d';
                }else{
                        $fieldTransid = 'kode_trans_daily_d';
                }

		if($is_manual != 't'){
			if($tipe_resep == '3'){
                                $rs = $base->dbQuery("SELECT a.kode_trans_d, format_rm(d.pid) as no_rm, d.name_real as nama_pasien
                                                , a.nama_barang, a.signa, /*a.rute_obat, a.kegunaan_obat,*/ a.kode_brg, e.kode_satuan, e.satuan_dosis, e.dosis
                                                , a.satuan_dosis as satuan_dosis_resep
                                        FROM transaksi_d a
                                        JOIN transaksi b ON (a.kode_trans = b.kode_trans)
                                        JOIN regpatient c ON (b.noreg = c.regpid)
                                        JOIN person d ON (c.pid = d.pid)
                                        JOIN mst_barang e ON (a.kode_brg = e.kode_brg)
                                        WHERE a.kode_trans_d = ".$id);
                        }else{
                                $rs = $base->dbQuery("SELECT a.kode_trans_d, format_rm(d.pid) as no_rm, d.name_real as nama_pasien
						, a.nama_barang, a.signa, /*a.rute_obat, a.kegunaan_obat,*/ a.kode_brg, e.kode_satuan, e.satuan_dosis, e.dosis
						, a.satuan_dosis as satuan_dosis_resep
					FROM transaksi_daily_d a
					JOIN transaksi_daily b ON (a.kode_trans = b.kode_trans)
					JOIN regpatient c ON (b.noreg = c.regpid)
					JOIN person d ON (c.pid = d.pid)
					JOIN mst_barang e ON (a.kode_brg = e.kode_brg)
					WHERE a.kode_trans_d = ".$id);
                        }

			if($rs->EOF){
				die("<script type='text/javascript'>alert('Data Tidak Ditemukan');window.close();</script>");
			}
			
			$konversi_dosis = $rs->fields['dosis'];
			$real_satuan = $rs->fields['kode_satuan'];
			$satuan_dosis_resep = $rs->fields['satuan_dosis_resep'];

			$sel_dosis = $sel_satuan = '';
			if(trim(strtolower($satuan_dosis_resep)) != trim(strtolower($real_satuan))) // Jika peresepan pada signa diisi satuan dosis
			{
				$sel_dosis = 'selected';
			}else{
				$sel_satuan = 'selected';
			}

			if($rs->fields['satuan_dosis'] != ''){
				$addKodeSat = '<option value="'.$rs->fields['satuan_dosis'].'" '.$sel_dosis.'>'.$rs->fields['satuan_dosis'].'</option>';
			}
			$cb_satuan = '<select name="satuan" style="width:20%;" onChange="chSat();">
					<option value="'.$rs->fields['kode_satuan'].'" '.$sel_satuan.'>'.$rs->fields['kode_satuan'].'</option>
					'.$addKodeSat.'
					</select>';
		}else{
			$rs = $base->dbQuery("SELECT a.kode_manual as kode_trans_d, format_rm(d.pid) as no_rm, d.name_real as nama_pasien
                                                ,a.nama_brg as nama_barang, a.signa, a.rute_obat, a.kegunaan_obat
                                        FROM patient_medication_item_manual a
                                        JOIN regpatient c ON (a.regpid = c.regpid)
                                        JOIN person d ON (c.pid = d.pid)
                                        WHERE a.kode_manual = ".$id);

			if($rs->EOF){
                                die("<script type='text/javascript'>alert('Data Tidak Ditemukan');window.close();</script>");
                        }
		}

		$arr_sig = explode("DD", strtoupper(trim($rs->fields['signa'])));
                if(@floatval($arr_sig[1]) > 0){
			$def_qty_plot_manual = @floatval($arr_sig[1]);
		}

		// Cek ada settingan stop atau tidak
		$rs_henti = $base->dbQuery("SELECT a.obat_dihentikan, a.obat_dihentikan_ket 
					FROM patient_medication_setting a
					WHERE a.obat_dihentikan IS TRUE
					AND a.".$fieldTransid." = ".$id." ORDER BY a.pmsid DESC LIMIT 1");

		if(!$rs_henti->EOF) // Jika trans_d sudah di hentikan
		{
			die("<script type='text/javascript'>alert('Transaksi Obat Sudah Dihentikan');window.close();</script>");
		}

		// Cek apakah sudah pernah setting rutin
		$data_setting = $base->dbQuery("SELECT a.* FROM patient_medication_setting a WHERE a.".$fieldTransid." = ".$id." AND kegunaan = 'RUTIN' ");

		$pasien = $rs->fields['no_rm']."::".$rs->fields['nama_pasien'];
		
		$rs_interval = $base->dbQuery("SELECT * FROM patient_medication_interval ORDER BY pmiid");
		$cb_interval = "<select name='aturan_interval' id='aturan_interval' ><option></option>";
		while(!$rs_interval->EOF){
			$arr_standard_interval_jam = explode(",",$rs_interval->fields['standard_interval_jam']);
			$standard_interval_jam = ' &nbsp;&nbsp;[';
			foreach($arr_standard_interval_jam as $k => $v){
				if($v != '' && @intval($v) > 0) $standard_interval_jam .= str_pad(trim($v), 2, "0", STR_PAD_LEFT).", ";
			}
			if($standard_interval_jam) $standard_interval_jam = substr($standard_interval_jam,0,-2).']';

			$sel_interval = '';
			if($data_setting->fields['aturan_interval'] == $rs_interval->fields['pmiid']) {
				$sel_interval = 'selected';
				if($data_setting->fields['pmsid'] != '')
					$sel_interval_txt = strtoupper($rs_interval->fields['signa']." :: ".$rs_interval->fields['aturan_pakai'])." ".$standard_interval_jam;
			}

			$cb_interval .= "<option value='".$rs_interval->fields['pmiid']."' ".$sel_interval.">".strtoupper($rs_interval->fields['signa']." :: ".$rs_interval->fields['aturan_pakai'])." ".$standard_interval_jam."</option>";
			$rs_interval->moveNext();
		}
		$cb_interval .= "</select>";

		$hp = array();
		if($data_setting->fields['data_hari_pertama'] != ''){
			$arr_hari_pertama = unserialize($data_setting->fields['data_hari_pertama']);
			foreach($arr_hari_pertama as $kahp => $vahp){
				$hp['jam'][$kahp] = $vahp['jam'];
				$hp['menit'][$kahp] = $vahp['menit'];
			}
		}

		$arr_signa = explode("dd",strtolower(trim($rs->fields['signa'])));
		$tpl->assign('VROW_FIRST', @intval($arr_signa[0]));
		if(@intval($arr_signa[0]) > 0){
			for($x = 1; $x <= $arr_signa[0]; $x++){
				$txtjamke = '';
				if($data_setting->fields['pmsid'] != ''){
					$txtjamke .= str_pad(@intval($hp['jam'][$x]),2,"0",STR_PAD_LEFT).":";
					$txtjamke .= str_pad(@intval($hp['menit'][$x]),2,"0",STR_PAD_LEFT);
				}
				$tpl->assignDynamic('row_first',array(
					'JAMKE'		=> $x,
					'HOURS_FIRST'	=> $dp->get_combo_option_hour(@intval($hp['jam'][$x])),
					'MINUTES_FIRST'	=> $dp->get_combo_option_minute(@intval($hp['menit'][$x])),
					'TXTJAMKE'	=> $txtjamke,
				));
				$tpl->parseConcatDynamic('row_first');
			}
		}else{
			$tpl->assign('row_first','<tr><td colspan="2">Data Signa Tidak Sesuai</td></tr>');
		}		

		$kegunaan_obat = $rs->fields['kegunaan_obat'];
		$pmsid_rutin = 0;
		if(!$data_setting->EOF){
			$kegunaan_obat = $data_setting->fields['kegunaan'];
			$pmsid_rutin = $data_setting->fields['pmsid'];
		}

		$tpl->Assign(array(
			'VNAMA_OBAT'		=> $rs->fields['nama_barang'],
			'PASIEN'		=> $pasien,
			'HOURS'			=> $dp->get_combo_option_hour($jm),
			'MINUTES'		=> $dp->get_combo_option_minute($mt),
			'VTGL_MULAI'		=> $tgl_mulai,
			'VSIGNA'		=> $rs->fields['signa'],
			'VRUTE'			=> $rs->fields['rute_obat'],
			'CHK_KEGUNAAN_'.$kegunaan_obat => 'checked',
			'SEL_INTERVAL'		=> $cb_interval,
			'SEL_INTERVAL_TXT'	=> $sel_interval_txt,
			'VID'			=> $id,
			'VPMSID_RUTIN'		=> $pmsid_rutin,
			'VIS_MANUAL'		=> $is_manual,
			'CB_SATUAN'		=> $cb_satuan,
			'REAL_SATUAN'		=> $real_satuan,
			'VQTY_PLOT_MANUAL'	=> $def_qty_plot_manual,
			'PATH_ASSETS'           => '../../../../../',
                        'VTIPE_RESEP'           => $tipe_resep,
		));
		$this->tpl = $tpl;

		$tpl->echoParsedPage();
	}

	function sub_setting_medication_chart_act($base)
	{
		//$base->db->debug = true;
		//$this->myprint_r($this->P);
		$kode_trans_d 	= @intval($this->get_var('kode_trans_d','','int'));
		$tgl_mulai 	= $this->get_var('tgl_mulai','','txt');
                $jam_mulai	= $this->get_var('jam_mulai','','txt');
                $menit_mulai	= $this->get_var('menit_mulai','','txt');
                $signa		= $this->get_var('signa','','txt');
                $rute		= $this->get_var('rute','','txt');
                $kegunaan_obat	= $this->get_var('kegunaan_obat','','txt');
                $aturan_interval = $this->get_var('aturan_interval','','txt');
                $row_hari_pertama = $this->get_var('row_hari_pertama','','txt');
		$obat_dihentikan = $this->get_var('obat_dihentikan','','txt');
		$alasan_dihentikan = $this->get_var('alasan_dihentikan','','txt');
		$pmsid_rutin	= $this->get_var('pmsid_rutin',0,'int');
		$qty_plot_manual = @floatval($this->get_var('qty_plot_manual','0','txt'));
		$satuan 	= $this->get_var('satuan','','txt');
                $tipe_resep     = $this->get_var('tipe_resep','','txt');

		if($kode_trans_d < 0){
                        $is_manual = 't';
                }else{
                        $is_manual = 'f';
                }

                if($tipe_resep == '3'){
                        $fieldTransid = 'kode_trans_d';
                }else{
                        $fieldTransid = 'kode_trans_daily_d';
                }

		if($is_manual != 't'){
			if($tipe_resep == '3'){
                                $rs = $base->dbQuery("SELECT a.kode_trans_d, b.noreg
                                                , DATE(b.tgl_resep) as tgl
                                                , (a.banyak*COALESCE(bs.isikecil,1)) as total_resep
                                                , a.signa, e.kode_satuan, e.satuan_dosis, e.dosis
                                                , a.satuan_dosis as satuan_dosis_resep
                                        FROM transaksi_d a
                                        JOIN transaksi b ON (a.kode_trans = b.kode_trans)
                                        JOIN mst_barang e ON (a.kode_brg = e.kode_brg)
                                        JOIN regpatient rr ON (b.noreg = rr.regpid)
                                        LEFT JOIN barang_satuan bs ON (a.kode_brg = bs.kode_brg AND a.kode_satuan = bs.kode_satuan) -- konversi_satuan_farm
                                        WHERE a.kode_trans_d = ".@intval($kode_trans_d));
                        }else{
                                $rs = $base->dbQuery("SELECT a.kode_trans_d, b.noreg 
						, COALESCE(a.tanggal_mulai,DATE(b.tgl_resep)) as tgl
						, (CASE WHEN rr.is_inpatient IS TRUE THEN ((CASE WHEN COALESCE(a.banyak_udd,0) = 0 THEN a.banyak ELSE a.banyak_udd END)*COALESCE(bs.isikecil,1)) ELSE (a.banyak*COALESCE(bs.isikecil,1)) END) as total_resep -- konversi_satuan_farm
						, a.signa, e.kode_satuan, e.satuan_dosis, e.dosis
                                                , a.satuan_dosis as satuan_dosis_resep
					FROM transaksi_daily_d a
					JOIN transaksi_daily b ON (a.kode_trans = b.kode_trans)
					JOIN mst_barang e ON (a.kode_brg = e.kode_brg)
					JOIN regpatient rr ON (b.noreg = rr.regpid)
					LEFT JOIN barang_satuan bs ON (a.kode_brg = bs.kode_brg AND a.kode_satuan = bs.kode_satuan) -- konversi_satuan_farm
					WHERE a.kode_trans_d = ".@intval($kode_trans_d));
			}

			if($rs->EOF){
				die("<script type='text/javascript'>alert('Data Resep Elektronik Obat Tidak Ditemukan');window.history.go(-1);</script>");
			}

                        $konversi_dosis = $rs->fields['dosis'];
                        $real_satuan = $rs->fields['kode_satuan'];
                        $satuan_dosis_resep = $rs->fields['satuan_dosis_resep'];

		}else{
			$rs = $base->dbQuery("SELECT a.kode_manual as kode_trans_d, a.regpid as noreg
                                                ,DATE(b.reg_date) as tgl, a.jumlah as total_resep, a.signa
                                        FROM patient_medication_item_manual a, regpatient b
                                        WHERE a.regpid = b.regpid AND a.kode_manual = ".@intval($kode_trans_d));
                        if($rs->EOF){
                                die("<script type='text/javascript'>alert('Data Obat Dibawa Pasien Obat Tidak Ditemukan');window.history.go(-1);</script>");
                        }
		}
		// Cek ada settingan stop atau tidak
                $rs_henti = $base->dbQuery("SELECT a.obat_dihentikan, a.obat_dihentikan_ket
                                        FROM patient_medication_setting a
                                        WHERE a.obat_dihentikan IS TRUE
                                        AND a.".$fieldTransid." = ".@intval($kode_trans_d)." ORDER BY a.pmsid DESC LIMIT 1");

                if(!$rs_henti->EOF) // Jika trans_d sudah di hentikan
                {
                        die("<script type='text/javascript'>alert('Transaksi Obat Sudah Dihentikan !');window.close();</script>");
                }

		$str_resep = strtotime($rs->fields['tgl']);
                $str = strtotime($tgl_mulai);

		if($str < $str_resep){
			if($is_manual != 't')
				die("<script type='text/javascript'>alert('Tanggal Mulai tidak boleh lebih kecil dari tanggal resep');window.history.go(-1);</script>");
			else
				die("<script type='text/javascript'>alert('Tanggal Mulai tidak boleh lebih kecil dari tanggal registrasi');window.history.go(-1);</script>");
		}

		$base->db->beginTrans();

		if($pmsid_rutin != 0){
			if($obat_dihentikan != 't') // Jika sudah ada pmsid rutin dan juga ga ada update dihentikan, balikin lagi sajo
			{
				$base->db->rollBackTrans();
				die("<script type='text/javascript'>alert('Tidak ada perubahan data');window.close();</script>");
			}
		}

		if($obat_dihentikan == 't') // jika belum ada pmsid rutin, tapi obat dihentikan
		{
			$cek_ada_pmsid = $base->dbGetOne("SELECT pmsid FROM patient_medication_setting WHERE ".$fieldTransid." = ".$kode_trans_d);
			if($cek_ada_pmsid == ''){ // jika belum ada sama sekali pmsid, insert aja seadanya (buat flag obat dihentikan saja)
				$record = array();
				$record['pmsid'] = $base->dbGetOne("SELECT nextval('public.patient_medication_setting_pmsid_seq') as pmsid");
				$record['regpid'] = $rs->fields['noreg'];
				$record[$fieldTransid] = $kode_trans_d;
				$record['signa'] = $signa;
				$record['rute'] = $rute;
				$record['kegunaan'] = $kegunaan_obat;
				$record['obat_dihentikan'] = ($obat_dihentikan) ? 't' : 'f' ;
				$record['obat_dihentikan_ket'] = ($obat_dihentikan) ? $alasan_dihentikan : '';
				$record['create_id'] = $record['modify_id'] = $this->S['userdata']->pid;

				$sql_ins = "SELECT * FROM patient_medication_setting WHERE 1=2";
				$rs_ins = $base->dbquery($sql_ins);
				$sql_insert = $base->db->getInsertSQL($rs_ins,$record);
				$ok = $base->dbquery($sql_insert);
			}
			else // Jika sudah pernah ada settingan
			{ 
				//Hentikan semua settingan plotting berdasarkan kode_trans_daily_d / kode_trans_d
                                $ok = $base->dbQuery("UPDATE patient_medication_setting SET obat_dihentikan = 't' ,
                                                                                obat_dihentikan_ket = '".$alasan_dihentikan."' ,
                                                                                modify_id = ".$this->S['userdata']->pid." ,
                                                                                modify_time = 'NOW()'
                                                        WHERE ".$fieldTransid." = ".$kode_trans_d);
			}

			if($ok){
				if($is_manual != 't'){
					//Sekalian stop resep elektronik
					$ok = $base->dbQuery("UPDATE transaksi_daily_d SET status = '2' ,
                                                                      tanggal_stop = 'NOW()'
                	       	                                WHERE kode_trans_d = ".$kode_trans_d);
				}
			}

		}else{
			//Hitung semua yang sudah di plotting
                        $qty_all_plotting = $base->dbGetOne("SELECT SUM(a.qty_plot)
                                                        FROM patient_medication_daily a
                                                        JOIN patient_medication_setting b ON (a.pmsid = b.pmsid)
                                                     WHERE a.tidak_diberikan IS NOT TRUE AND b.".$fieldTransid." = ".@intval($kode_trans_d));

                        //Jika sudah di plotting semua
                        if($rs->fields['total_resep'] <= $qty_all_plotting)
                        {
				$base->db->rollBackTrans();
                                die("<script type='text/javascript'>alert('Gagal Proses Pengaturan, Total ".$rs->fields['total_resep']." item sudah dilakukan proses pengaturan semua !!');window.history.go(-1);</script>");
                        }

                        if($kegunaan_obat != 'RUTIN'){
                                // Cek jika terdapat double penjadwalan
                                $cek_plotting = $base->dbGetOne("SELECT a.pmsid
                                                                FROM patient_medication_daily a
                                                                JOIN patient_medication_setting b ON (a.pmsid = b.pmsid)
                                                        WHERE b.".$fieldTransid." = ".@intval($kode_trans_d)."
                                                        AND DATE(a.tgl_plot) = DATE('".$tgl_mulai."') AND a.jam_plot = ".@intval($jam_mulai)." ");

                                if($cek_plotting != ''){
					$base->db->rollBackTrans();
                                        die("<script type='text/javascript'>alert('Gagal proses pengaturan, tgl ".$tgl_mulai." jam ".$jam_mulai.":00 sudah terdapat jadwal pemberian');window.history.go(-1);</script>");
                                }

                        }
                        else // Jika tipe rutin
                        {
                                if($aturan_interval == ''){
					$base->db->rollBackTrans();
                                        die("<script type='text/javascript'>alert('Aturan Interval tidak boleh kosong untuk tipe kegunaan RUTIN');window.history.go(-1);</script>");
                                }

                                $rs_interval = $base->dbQuery("SELECT standard_interval_jam, signa, aturan_pakai FROM patient_medication_interval WHERE pmiid = ".$aturan_interval);
                                $arr_interval = explode(",",$rs_interval->fields['standard_interval_jam']);
                        }
                        //$this->myprint_r($arr_interval);

			$record = array();
			$record['pmsid'] = $base->dbGetOne("SELECT nextval('public.patient_medication_setting_pmsid_seq') as pmsid");
			$record['regpid'] = $rs->fields['noreg'];
			$record[$fieldTransid] = $kode_trans_d;
			$record['tgl_mulai'] = $tgl_mulai;
			$record['jam_mulai'] = $jam_mulai.":00";
			$record['jam_mulai_real'] = $jam_mulai.":".$menit_mulai;
			$record['signa'] = $signa;
			$record['rute'] = $rute;
	                $record['kegunaan'] = $kegunaan_obat;
        	        $record['aturan_interval'] = $aturan_interval;
			$record['obat_dihentikan'] = ($obat_dihentikan) ? 't' : 'f' ;
	                $record['obat_dihentikan_ket'] = ($obat_dihentikan) ? $alasan_dihentikan : '';
        	        $record['create_id'] = $record['modify_id'] = $this->S['userdata']->pid;
			$record['satuan'] = $satuan;
			$record['konversi_satuan'] = 1;

			$sql_ins = "SELECT * FROM patient_medication_setting WHERE 1=2";
			$rs_ins = $base->dbquery($sql_ins);
			$sql_insert = $base->db->getInsertSQL($rs_ins,$record);
			$ok = $base->dbquery($sql_insert);
		
			if($ok){
				$rec = array();
				$selisih = @floatval($rs->fields['total_resep'] - $qty_all_plotting); // ini maksudnya sisa yg belum di plot
				$original_qty_plot = $qty_plot_manual;
				// proses jika satuan yg dipilih bukan satuan kecil dari master alias dipilih satuan dosis, konvert qty plotting
				if(trim(strtolower($real_satuan)) != trim(strtolower($satuan))) 
				{
					if(@floatval($qty_plot_manual) <= 0){
						$base->db->rollBackTrans();
                                                die("<script type='text/javascript'>alert('Gagal proses pengaturan, Jumlah Pemberian tidak boleh kosong !');window.history.go(-1);</script>");
					}

					if(@floatval($konversi_dosis) <= 0 || $konversi_dosis == ''){
						$base->db->rollBackTrans();
                                                die("<script type='text/javascript'>alert('Gagal proses pengaturan, Konversi dosis pada master barang belum di setting !');window.history.go(-1);</script>");
					}

					// proses konvert plotting
					$qty_plot_manual = round( ( @floatval($qty_plot_manual) / @floatval($konversi_dosis) ) ,4);
					$original_qty_plot = $qty_plot_manual;

					// Update konversi satuan
                                        $ok = $base->dbQuery("UPDATE patient_medication_setting SET konversi_satuan = '".$konversi_dosis."' WHERE pmsid = ".$record['pmsid']);
				}

				if($kegunaan_obat == 'NON-SELECTIVE' || ($is_manual == 't') ){
					$qty_plot = @floatval($qty_plot_manual); // QTY kmha user

					//Cek apakah QTY Plot cekap dengan sisa yg belum plotting
                        	        if($qty_plot > $selisih){
                	                        $base->db->rollBackTrans();
        	                                die("<script type='text/javascript'>alert('Gagal proses pengaturan, Sisa plotting tidak cukup dengan Jumlah Pemberian !');window.history.go(-1);</script>");
	                                }
				}
				else{
					$arr_sig = explode("DD", strtoupper(trim($rs->fields['signa'])));
                                	if(@floatval($arr_sig[1]) < 1 && @floatval($qty_plot_manual) <= 0 ){
                                        	$base->db->rollBackTrans();
	                                        die("<script type='text/javascript'>alert('Gagal proses pengaturan, format signa tidak sesuai (".$rs->fields['signa'].") !');window.history.go(-1);</script>");
                                	}

					if(@floatval($qty_plot_manual) > 0)
					{
						if(@floatval($arr_sig[1]) < 1 ) $arr_sig[1] = 1;

						if(@floatval($original_qty_plot) > @floatval($arr_sig[1])){ // Jika kmh auser lebih dari settingan signa
							die("<script type='text/javascript'>alert('Gagal proses pengaturan, jumlah pemberian melebihi signa (".$rs->fields['signa'].") !');window.history.go(-1);</script>");
						}
						else{
							$qty_plot = @floatval($qty_plot_manual); // QTY kmha user

                                		        //Cek apakah QTY Plot cekap dengan sisa yg belum plotting
                        	                	if($qty_plot > $selisih){
                	                                	$base->db->rollBackTrans();
	        	                                        die("<script type='text/javascript'>alert('Gagal proses pengaturan, Sisa plotting tidak cukup dengan Jumlah Pemberian !!');window.history.go(-1);</script>");
		                                        }
						}
					}
					else{
	                                	$qty_plot = @floatval($arr_sig[1]);
					}
				}

				// Jika selain rutin, langsung di plot
        	                if($kegunaan_obat != 'RUTIN'){
					
					$rec['pmsid'] = $record['pmsid'];
					$rec['tgl_plot'] = $record['tgl_mulai'];
					$rec['jam_plot'] = $jam_mulai;
					$rec['create_id'] = $rec['modify_id'] = $record['create_id'];
					$rec['qty_plot'] = ($selisih - $qty_plot) < 0 ? $selisih : $qty_plot;

					$sql_ins_d = "SELECT * FROM patient_medication_daily WHERE 1=2";
                			$rs_ins_d = $base->dbquery($sql_ins_d);
                			$sql_insert_d = $base->db->getInsertSQL($rs_ins_d,$rec);
                			$ok = $base->dbquery($sql_insert_d);
        	                }
				else
				{
					// Proses terlebih dahulu hari pertama
					if(@intval($row_hari_pertama) > 0){
						for($x = 1; $x <= @intval($row_hari_pertama); $x++){
							$jam_first = $this->get_var('jam_first_'.$x);
							$menit_first = $this->get_var('menit_first_'.$x);
							if($jam_first != '00' && $jam_first != ''){
								if($selisih > 0){
									// Cek jika terdapat double penjadwalan
						                        $cek_plotting = $base->dbGetOne("SELECT a.pmsid
                                                					            FROM patient_medication_daily a
					                                                            JOIN patient_medication_setting b ON (a.pmsid = b.pmsid)
                                        						            WHERE b.".$fieldTransid." = ".@intval($kode_trans_d)."
						                                                    AND DATE(a.tgl_plot) = DATE('".$tgl_mulai."') AND a.jam_plot = ".@intval($jam_first));
									if($cek_plotting){
										$base->db->rollBackTrans();
										die("<script type='text/javascript'>alert('Gagal proses pengaturan, tgl ".$tgl_mulai." jam ".$jam_first.":00 sudah terdapat jadwal pemberian !');window.history.go(-1);</script>");
									}
									$real_qty_plot = @floatval(($selisih - $qty_plot) < 0 ? $selisih : $qty_plot);
									$sqli[] = "INSERT INTO patient_medication_daily (pmsid, tgl_plot, jam_plot, create_id, modify_id, qty_plot) VALUES
											(".$record['pmsid'].", '".$tgl_mulai."', ".@intval($jam_first).", ".$record['create_id'].", ".$record['create_id'].", ".$real_qty_plot.")";
									$selisih = $selisih - $real_qty_plot;
								}
								$arr_jam_first[$x]['jam'] = $jam_first;
								$arr_jam_first[$x]['menit'] = $menit_first;
							}
						}

						$ok = $base->dbQuery("UPDATE patient_medication_setting 
										SET data_hari_pertama = '".serialize($arr_jam_first)."' 
										WHERE pmsid = ".$record['pmsid']);
					}
					
					// Proses interval waktu (hari kedua dan seterusnya)
					if($selisih > 0){ // jika masih ada sisa
						$newarr = array_filter($arr_interval); // ilangin data yg tak bernilai
						$cn_arr = count($newarr) * $qty_plot;
						$row_hari = ceil($selisih/$cn_arr);

						for($x = 1; $x <= $row_hari; $x++){ // Looping per hari
							$tgl_plot = date('d-m-Y', strtotime( date('d-m-Y',strtotime($tgl_mulai)) .' +'.$x.' day'));
							foreach($newarr as $ki => $vi){
								$jam_plot = @intval(trim($vi));
								if($selisih > 0){
									$cek_plotting = $base->dbGetOne("SELECT a.pmsid
                                                                                                    FROM patient_medication_daily a
                                                                                                    JOIN patient_medication_setting b ON (a.pmsid = b.pmsid)
                                                                                                    WHERE b.".$fieldTransid." = ".@intval($kode_trans_d)."
                                                                                                    AND DATE(a.tgl_plot) = DATE('".$tgl_plot."') AND a.jam_plot = ".$jam_plot);
									if($cek_plotting){
                                                                                $base->db->rollBackTrans();
                                                                                die("<script type='text/javascript'>alert('Gagal proses pengaturan, tgl ".$tgl_plot." jam ".$jam_plot.":00 sudah terdapat jadwal pemberian !!');window.history.go(-1);</script>");
									}

									$real_qty_plot = @floatval(($selisih - $qty_plot) < 0 ? $selisih : $qty_plot);
                                                                        $sqli[] = "INSERT INTO patient_medication_daily (pmsid, tgl_plot, jam_plot, create_id, modify_id, qty_plot) VALUES
                                                                                        (".$record['pmsid'].", '".$tgl_plot."', ".$jam_plot.", ".$record['create_id'].", ".$record['create_id'].", ".$real_qty_plot.")";
                                                                        $selisih = $selisih - $real_qty_plot;
								}
							}
						}
					}

					if(is_array($sqli)){
						foreach($sqli as $kk => $vv){
							$ok = $base->dbQuery($vv);
						}
					}
				}
			}
		}
		//$this->myprint_r($record);

		if($base->db->debug == true){
			$base->db->rollBackTrans();
			die('DEBUG');
		}

		if($ok){
			$base->db->commitTrans();
			die("<script type='text/javascript'>alert('Data Pengaturan Berhasil Disimpan !!');window.opener.location.reload();window.close();</script>");
		}else{
			$base->db->rollBackTrans();
			die("<script type='text/javascript'>alert('Gagal proses pengaturan !!');window.history.go(-1);</script>");
		}
	}

	function sub_pemberian_medication_chart($base)
	{
		//if($this->S['userdata']->pid == 1) $base->db->debug = true;
		$tpl = $base->_get_tpl('modules/patient/patient_medication/medication_chart_new/pemberian_medication_chart.html');
		$dp = New Dateparse;
		$pmdid = $this->get_var('id','','int');
		$trans_d = $this->get_var('trans_d','0,','txt');
		$qty_d = $this->get_var('qty_d','0,','txt');
                $tipe_resep= $this->get_var('tipe_resep','','txt');
                if($tipe_resep == '3'){
                        $fieldTransid = 'kode_trans_d';
                }else{
                        $fieldTransid = 'kode_trans_daily_d';
                }
		$petugas_id = $this->S['userdata']->pid;
		$rs_verif = $base->dbQuery("SELECT a.pmdvid , a.create_id, a.data_benar, get_name(a.create_id) as user_verif, a.is_completed, a.ttd_verif, a.modify_time
						FROM patient_medication_daily_verif a
						WHERE a.pmdid = ".$pmdid);

		if($tipe_resep == '3') $is_manual = 'f';
                else {
                        $is_manual = (@intval($base->dbGetOne("SELECT a.kode_trans_daily_d 
								FROM patient_medication_setting a 
								JOIN patient_medication_daily b ON (a.pmsid = b.pmsid)
							WHERE b.pmdid = ".$pmdid)) < 0 ? 't' : 'f' );
                }

		//Jika belom perip
		$verif_lengkap = 'f';
		if($rs_verif->EOF){
			$is_sdh_verif = 'f';
		}
		else{
			$is_sdh_verif = 't';
			$verif_lengkap = ($rs_verif->fields['is_completed'] == 't') ? 't' : 'f';
		}

		if($is_manual != 't'){
			if($tipe_resep == '3'){
                                $rs = $base->dbQuery("SELECT a.pmdid, format_rm(d.pid) as no_rm, d.name_real as nama_pasien, e.nama_barang
                                                ,a.tgl_plot, a.jam_plot, a.qty_plot, a.tidak_diberikan
                                                ,b.kode_trans_d as kode_trans_daily_d
                                                ,c.regpid -- rev_mc_new
                                        FROM patient_medication_daily a
                                        JOIN patient_medication_setting b ON (a.pmsid = b.pmsid)
                                        JOIN regpatient c ON (b.regpid = c.regpid)
                                        JOIN person d ON (c.pid = d.pid)
                                        JOIN transaksi_d e ON (b.kode_trans_d = e.kode_trans_d)
                                        WHERE a.pmdid = ".$pmdid);
                        }else{
                                $rs = $base->dbQuery("SELECT a.pmdid, format_rm(d.pid) as no_rm, d.name_real as nama_pasien, e.nama_barang
						,a.tgl_plot, a.jam_plot, a.qty_plot, a.tidak_diberikan
						,b.kode_trans_daily_d
						,c.regpid -- rev_mc_new
					FROM patient_medication_daily a
					JOIN patient_medication_setting b ON (a.pmsid = b.pmsid)
					JOIN regpatient c ON (b.regpid = c.regpid)
                                        JOIN person d ON (c.pid = d.pid)
					JOIN transaksi_daily_d e ON (b.kode_trans_daily_d = e.kode_trans_d)
					WHERE a.pmdid = ".$pmdid);
                        }
		}else{
			$rs = $base->dbQuery("SELECT a.pmdid, format_rm(d.pid) as no_rm, d.name_real as nama_pasien, e.nama_brg as nama_barang
                                                ,a.tgl_plot, a.jam_plot, a.qty_plot, a.tidak_diberikan
                                                ,b.kode_trans_daily_d
						,c.regpid -- rev_mc_new
                                        FROM patient_medication_daily a
                                        JOIN patient_medication_setting b ON (a.pmsid = b.pmsid)
                                        JOIN regpatient c ON (b.regpid = c.regpid)
                                        JOIN person d ON (c.pid = d.pid)	
					JOIN patient_medication_item_manual e ON (b.kode_trans_daily_d = e.kode_manual)
                                        WHERE a.pmdid = ".$pmdid);
		}

		if($rs->EOF){
                        die("<script type='text/javascript'>alert('Data Plotting Tidak Ditemukan');window.close();</script>");
                }

		if($is_manual != 't'){
			$rs_trans = $base->dbQuery("SELECT a.kode_trans_d, b.no_resep
						FROM transaksi_d a
						JOIN transaksi b ON (a.kode_trans = b.kode_trans)
						WHERE a.kode_trans_d IN (".substr($trans_d,0,-1).") ");

			if($rs_trans->EOF){
				die("<script type='text/javascript'>alert('Data Transaksi Farmasi Tidak Ditemukan');window.close();</script>");
			}else{ // cek jumlah row
	                        $jum = 0;
				$list_no_resep = '';
                	        while(!$rs_trans->EOF){
        	                        $jum++;
					$list_no_resep .= $rs_trans->fields['no_resep'].',';
					$data_no_resep[$rs_trans->fields['kode_trans_d']] = $rs_trans->fields['no_resep'];
                                	$rs_trans->moveNext();
                        	}
				$list_no_resep = substr($list_no_resep,0,-1);
				$list_no_resep = "<br>[No. Resep : ".$list_no_resep."] &nbsp; <span class='a_span' onClick='detailResep();'>[Detail Resep]</span>";
	                        $cn = count(explode(",",substr($trans_d,0,-1)));
                        	if($jum != $cn){
                	                die("<script type='text/javascript'>alert('Data Transaksi Farmasi Tidak Valid ! (2)');window.close();</script>");
        	                }

				$arr_trans_d = explode(",",substr($trans_d,0,-1));
                                $arr_qty_d = explode(",",substr($qty_d,0,-1));
				
				$detail_resep = "";
				foreach($arr_trans_d as $ktd => $vtd){
					if(trim($vtd) != ''){
						$detail_resep .= "<br> - ".$data_no_resep[$vtd]." (Qty : ".$arr_qty_d[$ktd].")";
					}
				}
	                }
		}

		if($is_sdh_verif == 't') // Jika sudah verif, cek relasi trans_d nya
		{
			$rs_trans_d = $base->dbQuery("SELECT a.* FROM patient_medication_daily_trans a
								WHERE a.pmdid = ".$pmdid." AND a.kode_trans_d IN (".substr($trans_d,0,-1).")");
			if($rs_trans_d->EOF) // Jika sudah verif tapi realsi dengan transaksi.kode_trans_d tidak sama dengan parameter trans_d
			{
				die("<script type='text/javascript'>alert('Data Transaksi Farmasi Tidak Valid ! (1)');window.close();</script>");
			}else{ // Jika sudah verif tapi realsi dengan transaksi.kode_trans_d tidak sama dengan parameter trans_d
				$jum = 0;
				while(!$rs_trans_d->EOF){
                	                $jum++;
        	                        $rs_trans_d->moveNext();
	                        }
                        	$cn = count(explode(",",substr($trans_d,0,-1)));
                	        if($jum != $cn){
        	                        die("<script type='text/javascript'>alert('Data Transaksi Farmasi Tidak Valid ! (3)');window.close();</script>");
	                        }
			}
		
			//Cek user login
			if($rs_verif->fields['create_id'] != $petugas_id){
				$beda_login_verif = 't';
			}

			$data_benar = $rs_verif->fields['data_benar'];
			$sudah_simpan_verif = 'f'; // rev_mc_new
			if($data_benar != ''){
				$arr_db = unserialize($data_benar);
				$list_user_verif = '';
				foreach($arr_db as $kdb => $vdb){
					if($vdb['status'] == 't'){
						$list_user_verif .= $vdb['user'].",";
					}
				}
				if($list_user_verif != ''){
					$list_user_verif = substr($list_user_verif,0,-1);
					$rs_p_verif = $base->dbQuery("SELECT name_real, pid FROM person WHERE pid IN (".$list_user_verif.") ");
					while(!$rs_p_verif->EOF){
						$data_p[$rs_p_verif->fields['pid']] = $rs_p_verif->fields['name_real'];
						$rs_p_verif->moveNext();
					}
				}
				foreach($arr_db as $kdb => $vdb){
					$tpl->assign(array(
						'chk_'.$kdb	=> (($vdb['status'] == 't') ? 'checked="checked" title="'.$data_p[$vdb['user']].' ('.$vdb['waktu'].')" style="cursor:pointer;" disabled' : ''),
					));
				}
				//$this->myprint_r($arr_db);
				//if(is_array($arr_db['benar_pasien'])) $this->myprint_r($arr_db['benar_pasien']);
				if(is_array($arr_db['benar_pasien'])) $sudah_simpan_verif = 't'; // rev_mc_new
			}
		}

                $pasien = $rs->fields['no_rm']."::".$rs->fields['nama_pasien'];

		if($verif_lengkap != 't'){
			$dis_realisasi1 = 'none';
		}

		//B: alert apabila buka halaman pemberian, tapi plot jam sebelumnya belum di verif
                $cek_before = $base->dbGetOne("SELECT MIN((a.tgl_plot::TEXT||' '||a.jam_plot::TEXT||':'||'00')::TIMESTAMP)
                                                FROM patient_medication_daily a
						JOIN patient_medication_setting b ON (a.pmsid = b.pmsid)
						LEFT JOIN patient_medication_daily_verif c ON (a.pmdid = c.pmdid)
					      WHERE (a.tgl_plot::TEXT||' '||a.jam_plot::TEXT||':'||'00')::TIMESTAMP < ('".date('d-m-Y', strtotime($rs->fields['tgl_plot']))." ".@intval($rs->fields['jam_plot']).":00')::TIMESTAMP
						AND c.pmdid IS NULL
						AND a.tidak_diberikan IS NOT TRUE
						AND b.".$fieldTransid." = ".$rs->fields['kode_trans_daily_d']);
		if($cek_before != ''){
			echo "<script type='text/javascript'>alert('Terdapat data yang belum di verifikasi untuk item ".$rs->fields['nama_barang']." pada ".$cek_before." ');</script>";
		}
		//E: alert apabila buka halaman pemberian, tapi plot jam sebelumnya belum di verif

		$rs_beri = $base->dbQuery("SELECT a.* , get_name(a.create_id) as user_realisasi
						FROM patient_medication_daily_d a
                                                WHERE a.pmdid = ".$pmdid);

		$is_ada_realisasi = ($rs_beri->fields['pmddid'] != '') ? 't' : 'f';

		//apabila belum lengkap dan user login sama dengan user beri
		if($verif_lengkap != 't' || ($rs_verif->fields['create_id'] == $petugas_id))
		{
			$disbtn_ttdpetugas = $disbtn_ttdpasien = 'none';
		}
		if($rs_beri->fields['ttd_petugas'] != ''){
			$disbtn_ttdpetugas = 'none';
		}

		//B: rev_mc_new
		$use_ttd_pasien = "";
		$rs_ttd_pas = $base->dbGetOne("SELECT ttd_pasien 
						FROM patient_medication_ttd_patient 
						WHERE regpid = ".$rs->fields['regpid']." 
							AND jam = '".str_pad($rs->fields['jam_plot'], 2, "0", STR_PAD_LEFT)."' 
							AND DATE(tgl) = DATE('".date('d-m-Y',strtotime($rs->fields['tgl_plot']))."') ");
		if($rs_beri->fields['ttd_pasien'] != '') $use_ttd_pasien = $rs_beri->fields['ttd_pasien'];
		elseif($rs_ttd_pas != '') {
			$use_ttd_pasien = $rs_ttd_pas;
			$flag_ttd_pasien = 't'; // penanda ttd ambil per jam
		}

		$rs_beri->fields['ttd_pasien'] = $use_ttd_pasien;
		//E: rev_mc_new
		
                if($rs_beri->fields['ttd_pasien'] != ''){
                        $disbtn_ttdpasien = 'none';
                }

		if($cek_before != '') // apabila plotting sebelumnya belum di verif
		{
			$disp_simpan = 'none';
		}
		elseif($verif_lengkap != 't'){
			if($beda_login_verif == 't') // apabila sudah ada verifikasi tapi belum lengkap, saat buka kembali dan beda login dgn user verif pertama
			{
				$disp_simpan = 'none';
			}
		}
		else // verifikasi sudha complete
		{
			if($rs_verif->fields['create_id'] == $petugas_id) // apabila verif sudah lengkap, maka user beri harus beda dgn user verif
			{
				$disp_simpan = 'none';
			}
			elseif($rs_beri->fields['ttd_petugas'] != '' && $rs_beri->fields['ttd_pasien'] != '')
			{
				$disp_simpan = 'none';
			}
		}

		if($verif_lengkap != 't'){
			$stat_verif = '<span style="color:red;float:left;text-align:left;font-size:9pt;">* Note : Verifikasi Belum Lengkap<br>* Petugas Verifikasi : '.$rs_verif->fields['user_verif'].'</span><br>';
		}else{
			if($rs_verif->fields['create_id'] == $petugas_id)
				$stat_verif = '<span style="color:red;float:left;text-align:left;font-size:9pt;">* Note : User yang melakukan proses Verifikasi tidak bisa melakukan proses pemberian obat<br><br>* Petugas Verifikasi : '.$rs_verif->fields['user_verif'].' ('.date('d F Y H:i:s', strtotime($rs_verif->fields['modify_time'])).')</span><br><br><br>';
			else
				$stat_verif = '<span style="color:red;float:left;text-align:left;font-size:9pt;">* Petugas Verifikasi : '.$rs_verif->fields['user_verif'].' ('.date('d F Y H:i:s', strtotime($rs_verif->fields['modify_time'])).')</span><br>';
		}

		if($is_ada_realisasi == 't'){
			$waktu_realisasi = $dp->isodate2stringina(date('Y-m-d',strtotime($rs_beri->fields['tgl_realisasi'])))." ".$rs_beri->fields['jam_realisasi'];
			$stat_waktu_realisasi = '<span style="color:red;float:left;text-align:left;font-size:9pt;">* Realisasi Pemberian : '.$waktu_realisasi.'</span><br>';
			$stat_user_realisasi = '<span style="color:red;float:left;text-align:left;font-size:9pt;">* Petugas Realisasi : '.$rs_beri->fields['user_realisasi'].'</span>';
		}

		$tpl->assign(array(
			'PASIEN'		=> $pasien,
			'VNAMA_OBAT'		=> $rs->fields['nama_barang'],
			'HOURS'                 => $dp->get_combo_option_hour($rs->fields['jam_plot']),
                        'MINUTES'               => $dp->get_combo_option_minute(0),
			'VTGL_PLOT'		=> $dp->isodate2stringina(date('Y-m-d',strtotime($rs->fields['tgl_plot']))),
			'VJAM_PLOT'		=> str_pad($rs->fields['jam_plot'], 2, "0", STR_PAD_LEFT).":00",
			'VDISREALISASI1'	=> $dis_realisasi1,
			'KET_VERIF'		=> $verif_lengkap != 't' ? '<b style="color:red;">(Verifikasi)</b>' : '',
			'VID'			=> $pmdid,
			'VSTATUS'		=> $is_sdh_verif == 'f' ? 'verifikasi-baru' : ($verif_lengkap != 't' ? 'verifikasi-edit' : 'realisasi'),
			'VTRANS_D'		=> $trans_d,
			'VQTY_D'		=> $qty_d,
			'VDISP_SIMPAN'		=> $disp_simpan,
			'VSTATVERIF'		=> $stat_verif,
			'VTTD_VERIF'		=> $rs_verif->fields['ttd_verif'],
			'VDISBTN_TTDVERIF'	=> ($verif_lengkap != 't') ? ($cek_before != '' ? 'none' : '') : 'none',
			'VDIS_VERIF_COMPLETE1'	=> ($verif_lengkap != 't') ? 'none' : '',
			'VQTY_PLOT'		=> round($rs->fields['qty_plot'],4),
			'VTGL_REALISASI'	=> ($is_ada_realisasi == 't') ? date('d-m-Y',strtotime($rs_beri->fields['tgl_realisasi'])) : date('d-m-Y'),
			'VTGL_REALISASI_TXT'	=> ($is_ada_realisasi == 't') ? $waktu_realisasi : '',
			'VDISP_REALISASI'	=> ($is_ada_realisasi == 't') ? 'none' : '',
			'VNO_RESEP'		=> $list_no_resep,
			'VDETAIL_RESEP'		=> $detail_resep,
			'VDISBTN_TTDPETUGAS'	=> $disbtn_ttdpetugas,
			'VDISBTN_TTDPASIEN'	=> $disbtn_ttdpasien,
			'VTTD_PETUGAS'		=> $rs_beri->fields['ttd_petugas'],
			'VTTD_PASIEN'		=> $rs_beri->fields['ttd_pasien'],
			'VDISTIDAKBERI'		=> ($rs->fields['tidak_diberikan'] == 't' ? '' : ($is_ada_realisasi == 't' ? 'none' : ($cek_before != '' ? 'none' : ''))),
			'VSTATWKT_REALISASI'	=> $stat_waktu_realisasi,
			'VSTATUSR_REALISASI'	=> $stat_user_realisasi,
			'vis_ada_verif_before'	=> $sudah_simpan_verif, // rev_mc_new
			'VDIS_VERIF_COMPLETE2'  => ($verif_lengkap != 't') ? '' : 'none', // rev_mc_new
			'VTTD_PASIEN_FLAG'	=> $flag_ttd_pasien, // rev_mc_new
                        'VTIPE_RESEP'           => $tipe_resep,
			'PATH_ASSETS'           => '../../../../../',
		));

		$this->tpl = $tpl;
		$tpl->echoParsedPage();
	}

	function sub_pemberian_medication_chart_act($base)
	{
		//if($this->S['userdata']->pid == 1) $base->db->debug = true;
		$pmdid = $this->get_var('pmdid');
		$status = $this->get_var('status');
		$trans_d = $this->get_var('trans_d');
		$qty_d = $this->get_var('qty_d');
		$benar_pasien = $this->get_var('benar_pasien','f');
		$benar_obat = $this->get_var('benar_obat','f');
		$benar_dosis = $this->get_var('benar_dosis','f');
		$benar_rute = $this->get_var('benar_rute','f');
		$benar_waktu = $this->get_var('benar_waktu','f');
		$benar_indikasi = $this->get_var('benar_indikasi','f');
		$benar_dokumentasi = $this->get_var('benar_dokumentasi','f');
		$ttd_verif = $this->get_var('ptmed_chart1_new');
		$ttd_petugas = $this->get_var('ptmed_chart2_new');
		$ttd_pasien = $this->get_var('ptmed_chart3_new');
		$tgl_realisasi = $this->get_var('tgl_realisasi');
                $jam_realisasi = $this->get_var('jam_realisasi');
                $menit_realisasi = $this->get_var('menit_realisasi');
		$tidak_diberikan = $this->get_var('tidak_diberikan','f');
		$alasan_tidak_diberikan = $this->get_var('alasan_tidak_diberikan','');
		$alasan_tidak_diberikan_txt = $this->get_var('alasan_tidak_diberikan_txt','','txt');
                $tipe_resep= $this->get_var('tipe_resep','','txt');
                if($tipe_resep == '3'){
                        $fieldTransid = 'kode_trans_d';
                }else{
                        $fieldTransid = 'kode_trans_daily_d';
                }

		//B: rev_mc_new
		$ttd_pasien_flag = $this->get_var('ttd_pasien_flag');
		$benar_7 = $this->get_var('benar_7');
		if($benar_7 == 'f'){ // auto dibuat tidak di berikan
			$tidak_diberikan = 't';
			$alasan_tidak_diberikan = 'Petugas : '.$base->dbGetOne("SELECT name_real FROM person WHERE pid = ".$this->S['userdata']->pid);
			$alasan_tidak_diberikan_txt = 'Tidak Memenuhi 7 Benar';
		}
		//E: rev_mc_new

		if($tipe_resep == '3') $is_manual = 'f';
                else $is_manual = (@intval($base->dbGetOne("SELECT a.kode_trans_daily_d
                                                                FROM patient_medication_setting a
                                                                JOIN patient_medication_daily b ON (a.pmsid = b.pmsid)
                                                        WHERE b.pmdid = ".$pmdid)) < 0 ? 't' : 'f' );

		if($is_manual != 't'){
			$rs_trans = $base->dbQuery("SELECT a.kode_trans_d
                                                FROM transaksi_d a
                                                WHERE a.kode_trans_d IN (".substr($trans_d,0,-1).") ");

	                if($rs_trans->EOF){
                        	die("<script type='text/javascript'>alert('Data Transaksi Farmasi Tidak Ditemukan');window.close();</script>");
                	}else{ // cek jumlah row
				$jum = 0;
				while(!$rs_trans->EOF){
					$jum++;
					$rs_trans->moveNext();
				}
				$cn = count(explode(",",substr($trans_d,0,-1)));
				if($jum != $cn){
					die("<script type='text/javascript'>alert('Data Transaksi Farmasi Tidak Valid ! (4)');window.close();</script>");
				}
	
				$sudah_nempel_trans = 't';
			}	
		}

		$petugas = $this->S['userdata']->pid;

		//Data daily
		$rs = $base->dbQuery("SELECT b.regpid
					FROM patient_medication_daily a
					JOIN patient_medication_setting b ON (a.pmsid = b.pmsid)
					WHERE a.pmdid = ".$pmdid);

		//cek_verif
		$rs_verif = $base->dbQuery("SELECT a.pmdvid , get_name(a.create_id) as user_verif, a.create_id, a.data_benar, c.regpid
                                                FROM patient_medication_daily_verif a
						JOIN patient_medication_daily b ON (a.pmdid = b.pmdid)
						JOIN patient_medication_setting c ON (b.pmsid = c.pmsid)
                                                WHERE a.pmdid = ".$pmdid);
	
		if($tidak_diberikan == 't'){ // Jika tidak diberikan
			$is_sdh_beri = $base->dbGetOne("SELECT a.pmddid FROM patient_medication_daily_d a WHERE a.pmdid = ".$pmdid);
			if($is_sdh_beri != ''){
				die("<script type='text/javascript'>alert('Obat sudah diberikan, gagal proses aksi tidak diberikan');window.close();</script>");
			}

			$data_tdk_beri['user'] = $petugas;
			$data_tdk_beri['waktu'] = date('d-m-Y H:i:s');

			$sqli[] = "UPDATE patient_medication_daily SET tidak_diberikan = 't' ,
									data_tidak_diberikan = '".serialize($data_tdk_beri)."' ,
									alasan_tidak_diberikan = '".$alasan_tidak_diberikan."' ,
									alasan_tidak_diberikan_txt = '".$alasan_tidak_diberikan_txt."' ,
									modify_id = ".$petugas." ,
									modify_time = 'now()' 
				  WHERE pmdid = ".$pmdid;
		
			$rs_setting = $base->dbQuery("SELECT a.pmsid , a.kegunaan, c.standard_interval_jam, b.qty_plot
								FROM patient_medication_setting a
								JOIN patient_medication_daily b ON (a.pmsid = b.pmsid)
								JOIN patient_medication_interval c ON (a.aturan_interval = c.pmiid)
							WHERE b.pmdid = ".$pmdid);

			//Terkhusus rutin, dibuat auto plotting sebiji di next nya
			if($rs_setting->fields['kegunaan'] == 'RUTIN')
			{
				// Ambil max plotting per settingan
				$max_daily = $base->dbQuery("SELECT a.tgl_plot, a.jam_plot
								FROM patient_medication_daily a
								WHERE a.pmsid = ".$rs_setting->fields['pmsid']."
								ORDER BY (a.tgl_plot::TEXT||' '||a.jam_plot::TEXT||':'||'00')::TIMESTAMP DESC LIMIT 1");

				$arr_interval = explode(",",$rs_setting->fields['standard_interval_jam']);
				$newarr = array_filter($arr_interval); // ilangin data yg tak bernilai
				$cn = count($newarr);
				foreach($newarr as $karr => $varr){
					if(@intval(trim($varr)) == @intval($max_daily->fields['jam_plot']) ) $nemu = $karr;
				}

				$qty_plot = $rs_setting->fields['qty_plot'];
				if( (@intval($nemu) + 1) == @intval($cn)) // jika merupakan interval yg terakhir , maka auto plotting sebiji next day
				{
					$tgl_plot = date('d-m-Y', strtotime( date('d-m-Y',strtotime($max_daily->fields['tgl_plot'])) .' + 1 day'));
					$jam_plot = $newarr[0]; // ambil jam pertama karna memulai hari baru
				}
				else
				{
					$tgl_plot = date('d-m-Y', strtotime($max_daily->fields['tgl_plot']));
					$jam_plot = $newarr[@intval($nemu) + 1]; // ambil next interval
				}

				$sqli[] = "INSERT INTO patient_medication_daily (pmsid, tgl_plot, jam_plot, create_id, modify_id, qty_plot) VALUES
                                                      (".$rs_setting->fields['pmsid'].", '".$tgl_plot."', ".$jam_plot.", ".$petugas.", ".$petugas.", ".$qty_plot.")";
			}
		}else{
	
		   //Jika belum pernah verif
		   if($rs_verif->EOF){
			if($status == 'verifikasi-baru'){
				$data_benar = array(
					'benar_pasien' => array( 'status' => $benar_pasien, 'user' => $petugas, 'waktu' => date('d-m-Y H:i:s') ),
	                                'benar_obat' => array( 'status' => $benar_obat, 'user' => $petugas, 'waktu' => date('d-m-Y H:i:s') ),
                                	'benar_dosis' => array( 'status' => $benar_dosis, 'user' => $petugas, 'waktu' => date('d-m-Y H:i:s') ),
                        	        'benar_rute' => array( 'status' => $benar_rute, 'user' => $petugas, 'waktu' => date('d-m-Y H:i:s') ),
                	                'benar_waktu' => array( 'status' => $benar_waktu, 'user' => $petugas, 'waktu' => date('d-m-Y H:i:s') ),
        	                        'benar_indikasi' => array( 'status' => $benar_indikasi, 'user' => $petugas, 'waktu' => date('d-m-Y H:i:s') ),
	                                'benar_dokumentasi' => array( 'status' => $benar_dokumentasi, 'user' => $petugas, 'waktu' => date('d-m-Y H:i:s') ),
				);

				$is_completed = 'f';
				if($benar_pasien == 't' && $benar_obat == 't' && $benar_dosis == 't' && $benar_rute == 't' && $benar_waktu == 't' && $benar_indikasi == 't' && $benar_dokumentasi == 't'){
					$is_completed = 't';
				}

				if($is_completed == 't' && $ttd_verif == ''){
					die("<script type='text/javascript'>alert('Proses Gagal, TTD Verifikasi belum diisi');window.history.go(-1);</script>");
				}

				$pmdvid = $base->dbGetOne("SELECT nextval('public.patient_medication_daily_verif_pmdvid_seq') as id");

				if($ttd_verif != ''){
                                        $ttd_verif = $this->convert_base64_to_jpeg_medchart($base, $pmdvid, 'medication_chart/reg_'.$rs->fields['regpid'], $ttd_verif, '', 'ttd_verif_mc');
                                }
	
				// insert data verif
				$sqli[] = "INSERT INTO patient_medication_daily_verif (pmdvid, pmdid, data_benar, is_completed, ttd_verif, create_id, modify_id)
						VALUES (".$pmdvid.", ".$pmdid.", '".serialize($data_benar)."', '".$is_completed."', '".$ttd_verif."', ".$petugas.", ".$petugas.")";

				// insert patient_medication_daily_trans (relasi dengan transaksi.kode_trans_d
				$arr_trans_d = explode(",",substr($trans_d,0,-1));
				$arr_qty_d = explode(",",substr($qty_d,0,-1));
				foreach($arr_trans_d as $k => $v){
					$sqli[] = "INSERT INTO patient_medication_daily_trans(pmdid, kode_trans_d, qty_use) VALUES (".$pmdid.", ".$v.", ".$arr_qty_d[$k].")";
				}
			}else{
				die("<script type='text/javascript'>alert('Proses Gagal, harap lakukan proses verifikasi terlebih dahulu');window.history.go(-1);</script>");
			}
		   }else{
			if($status == 'verifikasi-baru'){ // jika status verif baru padahal sudah pernah ada
				die("<script type='text/javascript'>alert('Verifikasi Sudah Dilakukan oleh user ".$rs_verif->fields['user_verif']."');window.history.go(-1);</script>");
			}

			if($status == 'verifikasi-edit'){
				if($rs_verif->fields['is_completed'] == 't'){ // Jika edit verifikasi yg sudah lengkap
					die("<script type='text/javascript'>alert('Verifikasi Sudah Lengkap oleh user ".$rs_verif->fields['user_verif'].", Gagal proses data verifikasi');window.history.go(-1);</script>");
				}

				if($petugas != $rs_verif->fields['create_id']){ // infonya user verifikasi hanya 1 org sehingga harus sama jika ada edit verifikasi
					die("<script type='text/javascript'>alert('Verifikasi Sudah Pernah Dilakukan oleh user ".$rs_verif->fields['user_verif'].", User login tidak sesuai');window.history.go(-1);</script>");
				}

				$arr_db = unserialize($rs_verif->fields['data_benar']);
				//$this->myprint_r($arr_db);
				if($arr_db['benar_pasien']['status'] != 't'){
					$arr_db['benar_pasien'] = array( 'status' => $benar_pasien, 'user' => $petugas, 'waktu' => date('d-m-Y H:i:s') );
				}

				if($arr_db['benar_obat']['status'] != 't'){
					$arr_db['benar_obat'] = array( 'status' => $benar_obat, 'user' => $petugas, 'waktu' => date('d-m-Y H:i:s') );
				}

				if($arr_db['benar_dosis']['status'] != 't'){
					$arr_db['benar_dosis'] = array( 'status' => $benar_dosis, 'user' => $petugas, 'waktu' => date('d-m-Y H:i:s') );
				}

				if($arr_db['benar_rute']['status'] != 't'){
					$arr_db['benar_rute'] = array( 'status' => $benar_rute, 'user' => $petugas, 'waktu' => date('d-m-Y H:i:s') );
				}

				if($arr_db['benar_waktu']['status'] != 't'){
					$arr_db['benar_waktu'] = array( 'status' => $benar_waktu, 'user' => $petugas, 'waktu' => date('d-m-Y H:i:s') );
				}

				if($arr_db['benar_indikasi']['status'] != 't'){
					$arr_db['benar_indikasi'] = array( 'status' => $benar_indikasi, 'user' => $petugas, 'waktu' => date('d-m-Y H:i:s') );
				}

				if($arr_db['benar_dokumentasi']['status'] != 't'){
					$arr_db['benar_dokumentasi'] = array( 'status' => $benar_dokumentasi, 'user' => $petugas, 'waktu' => date('d-m-Y H:i:s') );
				}

				$is_completed = 'f';
                                if($benar_pasien == 't' && $benar_obat == 't' && $benar_dosis == 't' && $benar_rute == 't' && $benar_waktu == 't' && $benar_indikasi == 't' && $benar_dokumentasi == 't'){
                                        $is_completed = 't';
                                }

                                if($is_completed == 't' && $ttd_verif == ''){
                                        die("<script type='text/javascript'>alert('Proses Gagal, TTD Verifikasi belum diisi');window.history.go(-1);</script>");
                                }

				if($ttd_verif != ''){
					$ttd_verif = $this->convert_base64_to_jpeg_medchart($base, $rs_verif->fields['pmdvid'], 'medication_chart/reg_'.$rs_verif->fields['regpid'], $ttd_verif, '', 'ttd_verif_mc');
				}
	
				// update data verif
				$sqli[] = "UPDATE patient_medication_daily_verif SET
							data_benar = '".serialize($arr_db)."' ,
							is_completed = '".$is_completed."' ,
							ttd_verif = '".$ttd_verif."' ,
							modify_id = ".$petugas." ,
							modify_time = 'now()'
					  WHERE pmdvid = ".$rs_verif->fields['pmdvid'];
	
			}

			if($status == 'realisasi')
			{
				//Cek sudah pernah realisasi atau belum
				$rs_realisasi = $base->dbQuery("SELECT a.pmddid, a.ttd_pasien
									FROM patient_medication_daily_d a
									WHERE a.pmdid = ".$pmdid);
				if(!$rs_realisasi->EOF){
					if($rs_realisasi->fields['ttd_pasien'] != ''){
						die("<script type='text/javascript'>alert('Proses Gagal, Data Realisasi Sudah Lengkap');window.history.go(-1);</script>");
					}

					$pmddid = $rs_realisasi->fields['pmddid'];
					if($ttd_pasien == ''){
                                                die("<script type='text/javascript'>alert('Proses Gagal, TTD Pasien belum diisi');window.history.go(-1);</script>");
                                        }

					if($ttd_pasien != ''){
						if($ttd_pasien_flag != 't') // rev_mc_new
	                                                $ttd_pasien = $this->convert_base64_to_jpeg_medchart($base, $pmddid, 'medication_chart/reg_'.$rs_verif->fields['regpid'], $ttd_pasien, '', 'ttd_pasien_mc');
                                        }

					$sqli[] = "UPDATE patient_medication_daily_d SET
                                                        	ttd_pasien = '".$ttd_pasien."' ,
                                                        	modify_id = ".$petugas." ,
                                                        	modify_time = 'now()'
                                          	   WHERE pmddid = ".$pmddid;
				}else{
					$jam_realisasi = str_pad(@intval($jam_realisasi),2,'0',STR_PAD_LEFT).":".str_pad(@intval($menit_realisasi),2,'0',STR_PAD_LEFT);
				
					if($ttd_petugas == ''){
						die("<script type='text/javascript'>alert('Proses Gagal, TTD Petugas belum diisi');window.history.go(-1);</script>");
					}

					$pmddid = $base->dbGetOne("SELECT nextval('public.patient_medication_daily_d_pmddid_seq') as id");	

					if($ttd_pasien != ''){
						if($ttd_pasien_flag != 't') // rev_mc_new
							$ttd_pasien = $this->convert_base64_to_jpeg_medchart($base, $pmddid, 'medication_chart/reg_'.$rs_verif->fields['regpid'], $ttd_pasien, '', 'ttd_pasien_mc');
					}

					if($ttd_petugas != ''){
                                        	$ttd_petugas = $this->convert_base64_to_jpeg_medchart($base, $pmddid, 'medication_chart/reg_'.$rs_verif->fields['regpid'], $ttd_petugas, '', 'ttd_petugas_mc');
                                	}

					$sqli[] = "INSERT INTO patient_medication_daily_d (pmddid, pmdid, tgl_realisasi, jam_realisasi, ttd_petugas, ttd_pasien, create_id, modify_id)
						VALUES (".$pmddid.", ".$pmdid.", DATE('".date('d-m-Y',strtotime($tgl_realisasi))."'), '".$jam_realisasi."', '".$ttd_petugas."', '".$ttd_pasien."', ".$petugas.", ".$petugas.")";
				}
			}
		   }
		}

		$base->db->beginTrans();
		if(is_array($sqli)){
			foreach($sqli as $k => $v){
				$ok = $base->dbQuery($v);
			}
		}
		//$this->myprint_r($this->P);

		if($base->db->debug == true){
                        $base->db->rollBackTrans();
                        die('DEBUG');
                }

                if($ok){
                        $base->db->commitTrans();
                        die("<script type='text/javascript'>alert('Data Berhasil Disimpan !!');window.opener.location.reload();window.close();</script>");
                }else{
                        $base->db->rollBackTrans();
                        die("<script type='text/javascript'>alert('Gagal proses data !!');window.history.go(-1);</script>");
                }
	}

	function sub_chart_obat_manual_add($base)
	{
		$tpl = $base->_get_tpl('modules/patient/patient_medication/medication_chart_new/chart_obat_manual_add.html');
		$regpid = $this->get_var('regpid');

		$tpl->assign(array(
			'VREGPID'		=> $regpid,
			'PATH_ASSETS'		=> '../../../../../',
		));

		$this->tpl = $tpl;

		$realpath = $base->kcfg['relpath'] . 'templates/' . $_SESSION['template'];

		echo "<script>
                    var _PATH = '".$realpath."';
                    var _SID = '".MYSID."';
                </script>";

		$tpl->echoParsedPage();
	}

	function sub_chart_obat_manual_add_act($base)
	{
		$regpid = $this->get_var('regpid');
		$nama_brg = $this->get_var('nama_brg');
		$signa_free = $this->get_var('signa_free');
                $kode_signa = $this->get_var('kode_signa');
                $satuan_obat = $this->get_var('satuan_obat');
                $kegunaan_obat = $this->get_var('kegunaan_obat');
                $waktu_minum_tambahan = $this->get_var('waktu_minum_tambahan');
                $instruksi_tambahan = $this->get_var('instruksi_tambahan');
                $rute_obat = $this->get_var('rute_obat');
                $jumlah = $this->get_var('jumlah');
		$petugas = $this->S['userdata']->pid;

		//$this->myprint_r($this->P);

		if(!is_array($nama_brg)){
			die("<script type='text/javascript'>alert('Proses Gagal, Tidak Ada Item yang Disimpan !');window.history.go(-1);</script>");
		}else{
			$base->db->beginTrans();
			foreach($nama_brg as $k => $v){
				if(trim($v) != ''){ // Acuan simpan dari nama item
					$kode_manual = $base->dbGetOne("SELECT CASE WHEN (MIN(kode_manual)-1 IS NULL OR MIN(kode_manual)-1 > -2)
                                                                                THEN -2
                                                                                ELSE (MIN(kode_manual)-1) END
                                                                        FROM patient_medication_item_manual");
					if ($kode_manual > -2) $kode_manual = -2;
					$v = trim(str_replace("'","`",$v));
					$sql_ins = "INSERT INTO patient_medication_item_manual (kode_manual, regpid, nama_brg, signa, kode_signa, satuan_obat, kegunaan_obat, waktu_minum_tambahan, instruksi_tambahan, rute_obat, jumlah, create_id, modify_id) VALUES
                                                (".$kode_manual.", ".$regpid.", '".$nama_brg[$k]."', '".$signa_free[$k]."', '".$kode_signa[$k]."', '".$satuan_obat[$k]."', '".$kegunaan_obat[$k]."', '".$waktu_minum_tambahan[$k]."', '".$instruksi_tambahan[$k]."', '".$rute_obat[$k]."', ".@floatval($jumlah[$k]).", ".$petugas.", ".$petugas.")";

					$ok = $base->dbQuery($sql_ins);

					$sqli[] = $sql_ins;
				}
			}
		}

		//$this->myprint_r($sqli);

        	if($base->db->debug == true){
                        $base->db->rollBackTrans();
	                die('DEBUG');
                }

		if(count($sqli) > 0){
			if($ok){
                	        $base->db->commitTrans();
        	                die("<script type='text/javascript'>alert('Data Berhasil Disimpan !!');window.opener.location.reload();window.close();</script>");
	                }else{
                	        $base->db->rollBackTrans();
        	                die("<script type='text/javascript'>alert('Gagal proses data !!');window.history.go(-1);</script>");
	                }
		}else{
			$base->db->rollBackTrans();
			die("<script type='text/javascript'>alert('Proses Gagal, Tidak Ada Item yang Disimpan !!');window.history.go(-1);</script>");
		}
	}

	//B: rev_mc_new
	function sub_ttd_pasien_medication_chart($base){
		//$base->db->debug = true;
		$tpl = $base->_get_tpl('modules/patient/patient_medication/medication_chart_new/ttd_pasien_medication_chart.html');
		$regpid = $this->get_var('regpid');
		$tgl = $this->get_var('tgl');
		$d = substr($tgl,0,2);
		$m = substr($tgl,2,2);
                $y = substr($tgl,4,4);
		$format_date = $d."-".$m."-".$y;
		$jam = $this->get_var('jam');

		if(@intval($d) == 0){
			die('<script type="text/javascript">alert("Tanggal dan Jam Tidak Valid");window.close();</script>');
		}

		$rs = $base->dbQuery("SELECT format_rm(a.pid) as no_rm, get_name(a.pid) as nama_pasien
					, b.pmtpid, get_name(b.create_id) as nama_petugas, b.create_time, b.ttd_pasien
					FROM regpatient a
					LEFT JOIN patient_medication_ttd_patient b ON (a.regpid= b.regpid AND DATE(b.tgl) = DATE('".$format_date."') AND b.jam = '".$jam."')
					WHERE a.regpid = ".$regpid);


		$pasien = $rs->fields['no_rm']."::".$rs->fields['nama_pasien'];
		$tpl->assign(array(
                        'PASIEN'                => $pasien,
			'VTGL_PLOT'		=> date('d F Y',strtotime($format_date)),
			'VJAM_PLOT'		=> $jam.":00",
			'VREGPID'		=> $regpid,
			'VTGL'			=> $tgl,
			'VJAM'			=> $jam,
			'VTTD_PASIEN'		=> $rs->fields['ttd_pasien'],
			'VDISBTN_TTDPASIEN'	=> $rs->fields['ttd_pasien'] != '' ? 'none' : '',
			'DETTTD'		=> $rs->fields['ttd_pasien'] != '' ? 'Petugas : '.$rs->fields['nama_petugas'].'<br>Waktu : '.date('d F Y H:i:s',strtotime($rs->fields['create_time'])) : '',
			'PATH_ASSETS'           => '../../../../../',
		));
		$this->tpl = $tpl;

		$tpl->echoParsedPage();
	}

	function sub_ttd_pasien_medication_chart_act($base){

		//if($this->S['usredata']->pid == 1) $base->db->debug = true;
                $regpid = $this->get_var('regpid');
                $tgl = $this->get_var('tgl');
		$d = substr($tgl,0,2);
                $m = substr($tgl,2,2);
                $y = substr($tgl,4,4);
		$format_date = $d."-".$m."-".$y;
                $jam = $this->get_var('jam');
		$ttd_pasien = $this->get_var('ptmed_chart3_new');
		$petugas = $this->S['userdata']->pid;

		if($ttd_pasien == ''){
                	die("<script type='text/javascript'>alert('Proses Gagal, TTD Pasien belum diisi');window.history.go(-1);</script>");
                }

		$rs = $base->dbQuery("SELECT pmtpid FROM patient_medication_ttd_patient WHERE regpid = ".$regpid." AND DATE(tgl) = DATE('".$format_date."') AND jam = '".$jam."' ");
		if($ttd_pasien != '' && (!$rs->EOF)){
			die("<script type='text/javascript'>alert('Proses Gagal, TTD Pasien sudah ada');window.history.go(-1);</script>");
		}

		$base->db->beginTrans();

		$pmtpid = $base->dbGetOne("SELECT nextval('public.patient_medication_ttd_patient_pmtpid_seq') as id");

                $ttd_pasien = $this->convert_base64_to_jpeg_medchart($base, $pmtpid, 'medication_chart/reg_'.$regpid, $ttd_pasien, '', 'ttd_pasien_mc_all');
                $ok = $base->dbQuery("INSERT INTO patient_medication_ttd_patient (pmtpid, regpid, tgl, jam, ttd_pasien, create_id)
                        VALUES (".$pmtpid.", ".$regpid.", DATE('".$format_date."'), '".$jam."', '".$ttd_pasien."', ".$petugas.")");

                if($base->db->debug == true){
                        $base->db->rollBackTrans();
                        die('DEBUG');
                }

                if($ok){
                	$base->db->commitTrans();
                        die("<script type='text/javascript'>alert('Data Berhasil Disimpan !!');window.opener.location.reload();window.close();</script>");
                }else{
                	$base->db->rollBackTrans();
                        die("<script type='text/javascript'>alert('Gagal proses data !!');window.history.go(-1);</script>");
                }
		
        }
	//E: rev_mc_new

        function sub_detailDisiapkan($base){
                //if($_SESSION['userdata']->pid != 1) die('');
                //$base->db->debug = true;
                $tpl = $base->_get_tpl('modules/patient/patient_medication/medication_chart_new/data_detail_transaksi_obat.html');
                $tpl->defineDynamicBlock(array('row'));
                $id = $this->get_var('id');

                $rs = $base->dbQuery("SELECT a.kode_trans as kode_trans_daily, b.kode_brg, b.nama_barang
                        FROM transaksi_daily a
                        JOIN transaksi_daily_d b ON (a.kode_trans = b.kode_trans)
                        WHERE b.kode_trans_d = ".$id." ");

                if($rs->EOF){
                        die('<script type="text/javascript">alert("Tidak Ada Data Resep !");window.close();</script>');
                }

                //Base pengambilan data disamakan dengan pengambilan data "Diberi" pada rs_farm fungsi "index" dengan tidak di sum
                //Transaksi Obat
                $sql1 = "SELECT tr.kode_brg as kode_brg_trans
                        , (CASE
                            WHEN pmc2.kode_trans_d IS NOT NULL THEN pmc2.kode_brg_orig
                            WHEN pmc1.kode_trans_d IS NOT NULL THEN pmc1.kode_brg_orig
                            ELSE tr.kode_brg
                        END) as kode_brg
                        , tr.banyak, DATE(t.tgl_resep) AS tgl
                        , t.no_resep, p.name_real as petugas
                        , t.create_time, 1 as tks
                        , mb.nama_brg
                        , (CASE
                            WHEN pmc2.kode_trans_d IS NOT NULL THEN pmc2.notes
                            WHEN pmc1.kode_trans_d IS NOT NULL THEN pmc1.notes
                            ELSE ''
                        END) as alasan_ganti
                FROM transaksi t INNER JOIN transaksi_d tr ON (t.kode_trans=tr.kode_trans)
                LEFT JOIN patient_medication_changes pmc1 ON (tr.kode_trans_d = pmc1.kode_trans_d)
                LEFT JOIN patient_medication_changes pmc2 ON (pmc1.kode_trans_d_head = pmc2.kode_trans_d AND pmc1.kode_trans_d_head IS NOT NULL)
                LEFT JOIN person p ON (t.create_id = p.pid)
                INNER JOIN mst_barang mb ON mb.kode_brg = tr.kode_brg
                WHERE t.kode_trans_daily = ".$rs->fields['kode_trans_daily']."
                        AND (CASE
                            WHEN pmc2.kode_trans_d IS NOT NULL THEN pmc2.kode_brg_orig
                            WHEN pmc1.kode_trans_d IS NOT NULL THEN pmc1.kode_brg_orig
                            ELSE tr.kode_brg
                        END) = '".$rs->fields['kode_brg']."'";

                //Retur (Jurnal retur)
                $sql2 = "SELECT x.kode_brg as kode_brg_trans
                        , (CASE
                            WHEN pmc2.kode_trans_d IS NOT NULL THEN pmc2.kode_brg_orig
                            WHEN pmc1.kode_trans_d IS NOT NULL THEN pmc1.kode_brg_orig
                            ELSE tr.kode_brg
                        END) as kode_brg
                        , (x.vol * -1), DATE(x.trans_date) AS tgl
                        , t.no_resep, p.name_real as petugas
                        , x.create_time, 2 as tks
                        , mb.nama_brg
                        , (CASE
                            WHEN pmc2.kode_trans_d IS NOT NULL THEN pmc2.notes
                            WHEN pmc1.kode_trans_d IS NOT NULL THEN pmc1.notes
                            ELSE ''
                        END) as alasan_ganti
                FROM gl_transdetail x
                JOIN transaksi t ON (x.other_reff_code = t.no_resep)
                INNER JOIN transaksi_d tr ON (t.kode_trans=tr.kode_trans AND x.kode_brg = tr.kode_brg)
                LEFT JOIN patient_medication_changes pmc1 ON (tr.kode_trans_d = pmc1.kode_trans_d)
                LEFT JOIN patient_medication_changes pmc2 ON (pmc1.kode_trans_d_head = pmc2.kode_trans_d AND pmc1.kode_trans_d_head IS NOT NULL)
                LEFT JOIN person p ON (x.create_id = p.pid)
                INNER JOIN mst_barang mb ON mb.kode_brg = tr.kode_brg
                WHERE t.kode_trans_daily = ".$rs->fields['kode_trans_daily']."
                        AND (CASE
                            WHEN pmc2.kode_trans_d IS NOT NULL THEN pmc2.kode_brg_orig
                            WHEN pmc1.kode_trans_d IS NOT NULL THEN pmc1.kode_brg_orig
                            ELSE tr.kode_brg
                        END) = '".$rs->fields['kode_brg']."'";


                $rs_farm = $base->dbQuery("SELECT xx.*
                                        FROM (
                                                ({$sql1})
                                                UNION ALL
                                                ({$sql2})

                                        ) xx
                                        ORDER BY xx.create_time");

                if($rs_farm->EOF){
                        $tpl->assign('row', '<tr><td colspan="10" style="text-align:center;">Tidak Ada Data</td></tr>');
                }else{
                        while(!$rs_farm->EOF){
                                $tks = $ket = '';
                                if($rs_farm->fields['tks'] == '1'){
                                        $tks = 'Penjualan Obat';
                                }elseif($rs_farm->fields['tks'] == '2'){
                                        $tks = 'Retur Obat';
                                }

                                $tks .= '<br>No. Resep : '.$rs_farm->fields['no_resep'];
                                if($rs_farm->fields['kode_brg_trans'] != $rs_farm->fields['kode_brg']){
                                        $ket = 'Obat diganti dengan item : <br>'.$rs_farm->fields['kode_brg']." - ".$rs_farm->fields['nama_brg'];
                                        $ket .= '<br>Alasan : '.$rs_farm->fields['alasan_ganti'];
                                }else{
                                        $ket = '-';
                                }
                                $tpl->assignDynamic('row',array(
                                        'VTANGGAL'      => date('d F Y H:i:s',strtotime($rs_farm->fields['create_time'])),
                                        'VTRANSAKSI'    => $tks,
                                        'VUSER'         => $rs_farm->fields['petugas'],
                                        'VKETERANGAN'   => $ket,
                                        'VQTY'          => @floatval($rs_farm->fields['banyak']),
                                ));

                                $tpl->parseConcatDynamic('row');
                                $tot_qty += $rs_farm->fields['banyak'];
                                $rs_farm->moveNext();
                        }
                }

                $tpl->assign(array(
                        'VITEM'         => " [".$rs->fields['kode_brg']."::".$rs->fields['nama_barang']."]",
                        'VTOTAL_QTY'    => $tot_qty,
                ));

                $this->tpl = $tpl;
                $tpl->echoParsedPage();
        }

	function UniqueRandomNumbersWithinRange_medchart($min, $max, $quantity) {
            $numbers = range($min, $max);
            shuffle($numbers);
            return array_slice($numbers, 0, $quantity);
        }

        function convert_base64_to_jpeg_medchart($base, $data_id, $regpid, $base64_string, $nm,$tipe_file='kode_trans')
        {
            $folder_name = "gambar_".$regpid;
            $source_dir = "askep_image/";
            //$get_rand_number = UniqueRandomNumbersWithinRange_medchart(0,25,5);
            $get_rand_number = $this->UniqueRandomNumbersWithinRange_medchart(0,50,3);
            $row_rand_number = implode('',$get_rand_number);
            $dir = $base->kcfg['basedir'].$source_dir . $folder_name . '/';

            if(!is_dir($dir)) //Cek apakah direktorinya sudah ada, kalau belum ada buat direktori baru
            {
                    mkdir($dir,0777);
            }
            $file_name = $source_dir.$folder_name."/".$tipe_file."_".$data_id."_".$nm."_".$row_rand_number.".png";

            $ifp = fopen( $base->kcfg['basedir'].$file_name, 'wb' );
            $data = explode( ',', $base64_string );
            fwrite( $ifp, base64_decode( $data[ 1 ] ) );
            fclose( $ifp );

            return $file_name;
        }

        function is_base64_encoded_medchart($str) {
            $cek_match = "data:image/png;base64";
            if(strpos($str, $cek_match) !== false){
                return true;
            } else{
                return false;
             }
        }

        function sub_get_array_image_medchart($base,$data_id,$data_regpid,$value,$key, $kk='',$tipe_file=''){
            if(is_array($value)){
                foreach($value as $k => $v){
                    if(is_array($v)){
                        $ret[$k] = $this->sub_get_array_image_medchart($base,$data_id,$data_regpid,$v,$k, $key,$tipe_file);
                    }else{
                        if($this->is_base64_encoded_medchart($v)){
                            $ret[$k] = $this->convert_base64_to_jpeg_medchart($base,$data_id,$data_regpid,$v,($key.$k), $tipe_file);
                        }else{
                            $ret[$k] = $v;
                        }

                    }
                }
            }else{
                if($this->is_base64_encoded_medchart($value)){
                    $ret = $this->convert_base64_to_jpeg_medchart($base, $data_id, $this->get_var('regpid'), $value, $key);
                }else{
                    $ret = $value;
                }
            }
            return $ret;
	}

	function sub_initInstruksiAutocomplete($base)
  	{
	    $q = $this->get_var('q');
	    $sql = "SELECT nama as id, nama as value FROM mst_instruksi_tambahan WHERE 1 = 1 AND lower(nama) LIKE lower('$q%')";
	    $rs  = $base->dbQuery($sql);
	    $data = array();
	    while(!$rs->EOF)
	    {
		$data[] = $rs->fields;
	      	$rs->moveNext();
	    }

	      header("Content-type:application/json");
	      die(json_encode($data));
  	}
    }

    

    auto_exec(__FILE__);
?>
