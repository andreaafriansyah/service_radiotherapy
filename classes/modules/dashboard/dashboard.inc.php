<?php
/**
  * @author: luki@terakorp.com
  * @last modified: 2009-01-07 12:59:48 PM
**/  

class dashboard extends modules
{
	var $tpl = '';

	function dashboard(&$base,$submenu="")/*{{{*/
	{
		if (!defined("BASE_LOADED")) die("farmasi_report: base class not loaded");

		//run parent's constructor
		$this->modules();

		if (method_exists($this,"sub_$submenu"))
		{
			$func = "sub_$submenu";
			$this->$func($base);
		}
		else htmldie("farmasi_report: no submenu '$submenu' function");
		return $this;
	}/*}}}*/

	function sub_controller($base)/*{{{*/
	{
		$submenu = $this->get_var('cmd');
		//echo( "HERE submenu=$submenu <br>\r\n");
		if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu)))
		{
			$func = "sub_$submenu";
			$this->$func($base);
		}
		else return;
	}/*}}}*/
	
	function sub_notifyme($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('notifyme.html');
		
		$tanggal = date('Y-m-d');
		
		$sql = "SELECT date_part('month', age(c.reff_date, date(now()))) AS expire,a.nama_pabrik,a.kode_pabrik,c.reff_date,b.kode_brg,b.nama_brg,a.info_expired
					FROM mst_pabrik a
					JOIN mst_barang b ON (a.kode_pabrik=b.kode_pabrik)
					LEFT JOIN gl_transdetail c ON (b.kode_brg=c.kode_brg)
					WHERE c.kode_brg IS NOT NULL AND
					c.kode_gk IS NOT NULL AND
					c.vol IS NOT NULL AND
					c.reff_date IS NOT NULL AND
					c.kode_satuan IS NOT NULL AND a.info_expired IS NOT NULL
					AND DATE(c.reff_date) > '$tanggal'
					GROUP BY a.nama_pabrik,a.kode_pabrik,c.reff_date,b.kode_brg,b.nama_brg,a.info_expired
					ORDER BY a.nama_pabrik,b.kode_brg";
		$rs  = $base->dbquery($sql);
		
		
		
		$this->tpl =& $tpl;
	}/*}}}*/	

	// RG-254080-hide_si_management[AI] START
	// sub_popup() dihapus: hanya redirect ke dash.php (menu SI Management) yang sudah dihapus
	// RG-254080-hide_si_management[AI] END

	// NEW REY DASHBOARD

	function sub_dash_new($base)
	{
		//$base->db->debug = true;

		$tpl = $base->_get_tpl('dash_new.html');

		// BEGIN AR
		$tpl->defineDynamicBlock('row_ar');
		$group = $_SESSION['userdata']->group;
		
		$sql = "SELECT * FROM (SELECT f.invoice_num,f.myamount,g.ifirm_name,f.coid, ROUND(SUM(e.invoice_value - COALESCE(e.dp_reversed,0))) AS sisa,SUM(COALESCE(e.dp_reversed,0)) as receive_payment,date(f.duedate) AS duedate,EXTRACT(DAY FROM f.duedate) - EXTRACT(DAY FROM now()) as jmlhr,f.gaaid
				FROM bill_patient a, person b, regpatient c, gl_ap_ar f 
				JOIN gl_ar_ap_jo e ON (e.gaaid=f.gaaid)
  				JOIN insurance_firm g ON (f.coid=g.ifirm_id)
				WHERE a.regpid=c.regpid AND b.pid=c.pid AND a.bpid IS NOT NULL AND a.regpid = c.regpid AND e.bpid=a.bpid AND e.gaaid=f.gaaid AND f.coid=g.ifirm_id                     
	 			GROUP BY f.invoice_num,f.myamount,f.gaaid,f.coid, g.ifirm_name,f.duedate) a WHERE a.sisa>0 AND a.jmlhr <= 4 ORDER BY a.ifirm_name";
 		$rs= $base->db->Execute($sql);
		$jum1= $rs->RecordCount();

		if($jum1 <= 0)
		{
			$tpl->assign('row_ar' , '<li><div>0 Data AR yang Jatuh Tempo</div></li>');
		}
		else
		{
			$sql = "SELECT 	DATE(reg_date) AS fdate FROM regpatient 
						WHERE 	is_inpatient='f' AND current_dept_nr<>23 AND DATE(reg_date)<DATE(NOW()) AND is_discharged='f'
						ORDER BY reg_date LIMIT 1";
			$first_date = $base->dbGetOne($sql);
			$fdate = explode("-",$first_date);
			
			$sql = "SELECT 	DATE(reg_date) AS date FROM regpatient 
						WHERE 	is_inpatient='f' AND current_dept_nr<>23 AND DATE(reg_date)<DATE(NOW()) AND is_discharged='f'
						ORDER BY reg_date DESC LIMIT 1";
			$last_date = $base->dbGetOne($sql);
			$ldate = explode("-",$last_date);
			
			$msglink = '<a href="?mod=report_company_bill_duedate&cmd=ar_company_bill_list_duedate&doList=Lihat&'.MYSID.'">'.$base->getLang('Lihat AR').'</a>';
			
			$tpl->assignDynamic('row_ar',array(
				'VARMSG'			=> $base->getLang('<b>Ada '.$jum1.' AR <= 4 hari lagi jatuh tempo</b>'),
				'VARMSGLINK'	=> $msglink,
			));
		}
		// END AR

		// BEGIN MONITORING TRANSAKSI
		$blm_simpan_bill = $base->dbGetOne("SELECT count(x.regpid)
											FROM (
											SELECT a.regpid,b.pid,c.name_real,b.no_reg,b.reg_date 
		                                    FROM bill_patient_row a
		                                    INNER JOIN regpatient b ON a.regpid = b.regpid
		                                    INNER JOIN person c ON c.pid = b.pid
		                                    WHERE (a.bpid is null OR a.bpid = 0) AND b.is_inpatient is FALSE AND (b.ifirm_id = 0  OR b.ifirm_id is NULL)
		                                    GROUP BY a.regpid,b.pid,c.name_real,b.no_reg,b.reg_date
											) x");

		$blm_simpan_bill2 = $base->dbGetOne("SELECT count(x.regpid)
											FROM (
											SELECT a.regpid,b.pid,c.name_real,b.no_reg,b.reg_date 
		                                    FROM bill_patient_row a
		                                    INNER JOIN regpatient b ON a.regpid = b.regpid
		                                    INNER JOIN person c ON c.pid = b.pid
		                                    WHERE (a.bpid is null OR a.bpid = 0) AND b.is_inpatient is TRUE AND (b.ifirm_id = 0  OR b.ifirm_id is NULL)
		                                    GROUP BY a.regpid,b.pid,c.name_real,b.no_reg,b.reg_date
											) x");

		$blm_bayar = $base->dbGetOne("SELECT count(x.regpid)
											FROM (
											SELECT a.regpid,b.pid,c.name_real,b.no_reg,b.reg_date 
		                                    FROM bill_patient a
		                                    LEFT JOIN regpatient b ON a.regpid = b.regpid
		                                    LEFT JOIN person c ON c.pid = b.pid
		                                    WHERE a.is_closed is FALSE AND b.is_inpatient is FALSE AND (b.ifirm_id = 0  OR b.ifirm_id is NULL)
		                                    GROUP BY a.regpid,b.pid,c.name_real,b.no_reg,b.reg_date
											) x");

		$blm_bayar2 = $base->dbGetOne("SELECT count(x.regpid)
											FROM (
											SELECT a.regpid,b.pid,c.name_real,b.no_reg,b.reg_date 
		                                    FROM bill_patient a
		                                    LEFT JOIN regpatient b ON a.regpid = b.regpid
		                                    LEFT JOIN person c ON c.pid = b.pid
		                                    WHERE a.is_closed is FALSE AND b.is_inpatient is TRUE AND (b.ifirm_id = 0  OR b.ifirm_id is NULL)
		                                    GROUP BY a.regpid,b.pid,c.name_real,b.no_reg,b.reg_date
											) x");

		$tambah_komponen = $base->dbGetOne("SELECT count(x.regpid)
											FROM (
												SELECT 	a.regpid,c.no_reg,a.description,b.name_real,c.reg_date
												FROM   bill_patient_row a
														, person b, regpatient c
												WHERE  c.pid=b.pid 
													   AND a.regpid=c.regpid
													   AND a.bphid=17 --AND LOWER(a.title)='(tambahan dari kasir)'
													   AND a.bill_id=0 AND a.bpid IS NOT NULL
											) x");
		$blm_tutup_kunjungan = $base->dbGetOne("SELECT count(x.regpid)
											FROM (
											SELECT b.regpid,b.pid,c.name_real,b.no_reg,b.reg_date 
		                                    FROM regpatient b
		                                    INNER JOIN person c ON c.pid = b.pid
		                                    WHERE b.is_discharged is FALSE AND b.is_inpatient is FALSE
		                                    GROUP BY b.regpid,b.pid,c.name_real,b.no_reg,b.reg_date
											) x");

		$blm_tutup_kunjungan2 = $base->dbGetOne("SELECT count(x.regpid)
											FROM (
											SELECT b.regpid,b.pid,c.name_real,b.no_reg,b.reg_date 
		                                    FROM regpatient b
		                                    INNER JOIN person c ON c.pid = b.pid
		                                    WHERE b.is_discharged is FALSE AND b.is_inpatient is TRUE
		                                    GROUP BY b.regpid,b.pid,c.name_real,b.no_reg,b.reg_date
											) x");
		// END MONITORING TRANSAKSI

		// BEGIN REGIS AKTIF
		$igd = $base->dbGetOne("SELECT count(x.regpid)
								FROM (
								SELECT b.regpid,b.pid,c.name_real,b.no_reg,b.reg_date 
                                FROM regpatient b
                                INNER JOIN person c ON c.pid = b.pid
                                WHERE b.is_discharged is FALSE AND b.current_dept_nr = 18
                                GROUP BY b.regpid,b.pid,c.name_real,b.no_reg,b.reg_date
								) x");

		$rajal = $base->dbGetOne("SELECT count(x.regpid)
								FROM (
								SELECT b.regpid,b.pid,c.name_real,b.no_reg,b.reg_date 
                                FROM regpatient b
                                INNER JOIN person c ON c.pid = b.pid
                                WHERE b.is_discharged is FALSE AND b.current_dept_nr NOT IN (18,5)
                                GROUP BY b.regpid,b.pid,c.name_real,b.no_reg,b.reg_date
								) x");

		$ranap = $base->dbGetOne("SELECT count(x.regpid)
								FROM (
								SELECT b.regpid,b.pid,c.name_real,b.no_reg,b.reg_date 
                                FROM regpatient b
                                INNER JOIN person c ON c.pid = b.pid
                                WHERE b.is_discharged is FALSE AND b.current_dept_nr = 5
                                GROUP BY b.regpid,b.pid,c.name_real,b.no_reg,b.reg_date
								) x");

		// END REGIS AKTIF

		// BEGIN PENERIMAAN TANPA PO
		$tpl->defineDynamicBlock('row_xpo');		
		$sql = "SELECT count(spb.kode_spbgb)
   				FROM gl_transdetail a
                 LEFT JOIN mst_supplier c ON (a.coid = c.coid)
                 INNER JOIN spb_gudang_besar spb ON (spb.kode_spbgb = a.other_reff_code)
                 INNER JOIN spb_gudang_besar_d spbd ON (spb.po_id = spbd.po_id AND spbd.kode_brg=a.kode_brg)
                 LEFT JOIN gl_trans glt ON (a.gltid = glt.gltid)
                 INNER JOIN mst_barang b ON (a.kode_brg = b.kode_brg)
                 INNER JOIN mst_golongan gol ON (gol.kode_golongan=b.kode_golbrg )
                 INNER JOIN mst_kel_brg e ON (e.kel_brg=b.kel_brg)
                 INNER JOIN person d ON(d.pid <= 2 AND a.create_id = d.pid)
                 LEFT JOIN mst_pabrik pp ON(pp.kode_pabrik=b.kode_pabrik)
       			WHERE a.gttid = 5 AND a.kode_brg NOTNULL AND a.kode_gk NOTNULL AND 
                 a.vol NOTNULL AND a.kode_satuan NOTNULL AND a.reff_date NOTNULL AND a.vol>0
                 AND lower(spb.kode_spbgb) LIKE lower('%XPO%')";
      	$jum = $base->dbGetOne($sql);
      	if($jum<=0)
      	{
            $tpl->assign('row_xpo','<li><div>0 Data Penerimaan Barang Tanpa PO</div></li>');
      	}
      	else
      	{
            $msglink = '<a href="?mod=dash_new&cmd=list_xpo&" onclick="NewWindow(this.href,0,1250,600,\'yes\');return false;">'.$base->getLang('Lihat Data').'</a>';

            $tpl->assignDynamic('row_xpo',array(
                    'VRMSG'                 => $base->getLang('Ada '.$jum.' Pemesanan Barang Tanpa PO'),
                    'VRMSGLINK'             => $msglink,
            ));
      	}
      	// END PENERIMAAN TANPA PO


      	// BEGIN KONFIRMASI DISTRIBUSI BARANG
		$tpl->defineDynamicBlock('row_konfir_distribusi');		
		$sql = "SELECT COUNT(a.reff_code) 
				FROM (
				  SELECT a.reff_code
				  FROM (SELECT a.reff_code
				          FROM gl_transdetail a
				        LEFT JOIN ( select g.other_code, g.kode_brg, g.trans_date, g.create_id
				                    from gl_transdetail g 
				                    where g.other_code IS NOT NULL AND g.gttid=52 AND g.vol<0 AND g.kode_gk=-3
				                    group by  g.other_code, g.kode_brg, g.trans_date, g.create_id
				                  ) gg ON (a.gltid::TEXT=gg.other_code AND gg.kode_brg=a.kode_brg)
				        LEFT JOIN mst_otoritas_d c ON a.kode_gk = c.kode_otoritas_d
				        LEFT JOIN person xy ON xy.pid=gg.create_id
				        LEFT JOIN mst_otoritas_d d ON a.reff_kode_gk = d.kode_otoritas_d,
				        mst_barang b, person e, gl_trans f
				        WHERE a.vol<0
				        AND a.gttid=52 AND (a.gttid_sub_type<>'yes' OR a.gttid_sub_type IS NULL)
				        AND a.kode_brg=b.kode_brg
				        AND a.modify_id=e.pid AND a.gltid = f.gltid 
				        AND a.other_value=-1  AND a.kode_gk<>-3                        
				  GROUP BY a.reff_code) a 
				  GROUP BY a.reff_code
				      ) a   ";
      	$jum = $base->dbGetOne($sql);
      	if($jum<=0)
      	{
            $tpl->assign('row_konfir_distribusi','<li><div>0 Data Konfirmasi Distribusi Barang</div></li>');
      	}
      	else
      	{
            $msglink = '<a href="?mod=dash_new&cmd=list_konfir_distribusi&" onclick="NewWindow(this.href,0,1250,600,\'yes\');return false;">'.$base->getLang('Lihat Data').'</a>';

            $tpl->assignDynamic('row_konfir_distribusi',array(
                    'VRMSG'                 => $base->getLang('Ada '.$jum.' Menunggu Konfirmasi Distribusi Barang'),
                    'VRMSGLINK'             => $msglink,
            ));
      	}
      	// END KONFIRMASI DISTRIBUSI BARANG


      	// BEGIN PEMESANAN BARANG RUANGAN
		$tpl->defineDynamicBlock('row_distribusi');
        // Notifikasi pemesanan barang dari ruangan
      	$sql = "SELECT COUNT(a.kode_spbgk) 
              	FROM spb_gudang_kecil a 
                    INNER JOIN mst_otoritas_d b ON (a.kode_gk=b.kode_otoritas_d) 
                    INNER JOIN mst_otoritas_d c ON (a.kode_gk_tujuan=c.kode_otoritas_d) 
              		WHERE status<>'0'  AND COALESCE(a.is_obat,'f')='t' 
                    AND kode_gk_tujuan IN (SELECT kode_otoritas_d as kode_gk FROM mst_otoritas_d WHERE is_farmasi IS TRUE )";
      	$jum = $base->dbGetOne($sql);

      	if($jum<=0)
      	{
            $tpl->assign('row_distribusi','<li><div>0 Data Pemesanan Barang Ruangan</div></li>');
      	}
      	else
      	{
            $msglink = '<br><a href="?mod=farmasi_list_transfer_gudang&cmd=popup_select_gudang_rev&from=&key=&darimana=permintaan&kode_gk_tujuan=&ord_type=amprah_obt&button=Cari&darihome=darihome" onclick="NewWindow(this.href,0,1250,600,\'yes\');return false;">'.$base->getLang('Lihat').'</a>';

            $tpl->assignDynamic('row_distribusi',array(
                    'VRMSG'                 => $base->getLang('Ada '.$jum.' Pemesanan Barang Dari Ruangan'),
                    'VRMSGLINK'             => $msglink,
            ));
      	}
      	// BEGIN PEMESANAN BARANG RUANGAN


      	// BEGIN PENJAMIN
      	$tpl->defineDynamicBlock('row_ar_ap2');
        // Notifikasi penjamin yang akan jatuh tempo  
      	$now = date('Y-m-d');
      	$exp_penjamin = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'exp_penjamin'");
      	if($exp_penjamin=='')
      		$exp_penjamin = 14;

      	$sql = "select count(*) from insurance_firm where (cast((to_char(end_date,'yyyy') || '-' || to_char(end_date,'mm') || '-' || to_char(end_date,'dd')) as timestamp))-(cast('".$now."' as timestamp)) <= '".$exp_penjamin." days'";
      	$jml = $base->dbgetOne($sql);

      	if($jml <= 0)
      	{
        	$tpl->assign('row_ar_ap2','<li><div>0 Data Penjamin Jatuh Tempo  dari PKS Asuransi</div></li>');
      	}
      	else
      	{
            $first_date = "SELECT start_date from insurance_firm where (cast((to_char(end_date,'yyyy') || '-' || to_char(end_date,'mm') || '-' || to_char(end_date,'dd')) as timestamp))-(cast('".$now."' as timestamp)) <= '".$exp_penjamin." days' order by ifirm_id limit 1";
            $first_d = $base->dbgetone($first_date);

             $last_date = "SELECT end_date from insurance_firm where (cast((to_char(end_date,'yyyy') || '-' || to_char(end_date,'mm') || '-' || to_char(end_date,'dd')) as timestamp))-(cast('".$now."' as timestamp)) <= '".$exp_penjamin." days' order by ifirm_id desc limit 1";
            $last_d = $base->dbgetone($last_date);

            $msglink = '<a href="?mod=list_penjamin_jatuh_tempo&tgl1='.$first_d.'&tgl2='.$last_d.'" onclick="NewWindow(this.href,0,700,400);return false;">'.$base->getLang('Lihat Penjamin').'</a>';

            $tpl->assignDynamic('row_ar_ap2',array(
              'VARAPSG'     => $base->getLang('<font>Ada '.$jml.' Penjamin yang akan jatuh tempo dari PKS Asuransi</font>'),
              'VARAPSGLINK' => $msglink,
            ));
      	}
      	// END PENJAMIN


      	// BEGIN OBAT EXP
      	$tpl->defineDynamicBlock('row_obat_exp');
      	$exp_obat = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'exp_obat'");
      	$qty = " INTEGER '".$exp_obat."'";
      	$jum = $base->dbGetOne("SELECT COUNT(xx.*) FROM (
				SELECT e.otoritas_d,d.kode_brg,d.nama_brg,SUM(c.vol*b.isikecil) as stok
		        FROM gl_transdetail c
		        JOIN barang_satuan b ON (c.kode_brg = b.kode_brg AND b.kode_satuan = c.kode_satuan)
		        JOIN mst_barang d ON (c.kode_brg = d.kode_brg and d.is_logistik is false)
		        JOIN mst_otoritas_d e ON (c.kode_gk = e.kode_otoritas_d)
		        LEFT JOIN signa f ON(f.scode=d.expire AND f.type=3)
		        WHERE --c.kode_brg = 'ALK00001' AND 
		        c.kode_gk IS NOT NULL AND
		        c.vol IS NOT NULL AND
		        c.reff_date IS NOT NULL AND
		        c.kode_satuan IS NOT NULL AND
		        c.gttid IS NOT NULL 
		        AND  c.reff_date::DATE <= (NOW()::DATE + {$qty})
		        AND c.kode_brg <> 'OBT00000'
		        AND d.is_logistik = 'f'
		        GROUP BY d.nama_brg, e.otoritas_d,d.kode_brg
		        HAVING SUM(c.vol*b.isikecil) > 0)xx");
			
		$msglink = '<a href="?mod=messages_popup&cmd=list_exp_obat&'.MYSID.'" onclick="NewWindow(this.href,0,700,400,\'yes\');return false;">'.$base->getLang('Lihat Data').'</a>';
		$tpl->assignDynamic('row_obat_exp',array(
			// 'VRMSG'			=> $base->getLang('Ada '.$jum.' Obat Yang Kadaluarsa'),
			'VRMSG'			=> $jum,
			'VMSG'	=> "Obat Yang Expired ",
			'VRMSGLINK'	=> $msglink,
			'VDISP' => $jum==0?'none':'',
		));
		// END OBAT EXP

		$tpl->assign(array(
			'RS_NAME_LONG' => $base->dbGetOne("SELECT data FROM configs WHERE confname='company_name'"),
			'RS ADDRESS' => $base->dbGetOne("SELECT data FROM configs WHERE confname='company_address'"),
			'RS CITY' => $base->dbGetOne("SELECT data FROM configs WHERE confname='city'"),
			'RS PROVINSI' => $base->dbGetOne("SELECT data FROM configs WHERE confname='provinsi'"),
			'RS PHONE' => $base->dbGetOne("SELECT data FROM configs WHERE confname='company_phone'"),
			'blm_simpan_bill' => $blm_simpan_bill,
			'blm_simpan_bill2' => $blm_simpan_bill2,
			'blm_bayar' => $blm_bayar,
			'blm_bayar2' => $blm_bayar2,
			'tambah_komponen' => $tambah_komponen,
			'blm_tutup_kunjungan' => $blm_tutup_kunjungan,
			'blm_tutup_kunjungan2' => $blm_tutup_kunjungan2,
			'IGD' => $igd,
			'RAJAL' => $rajal,
			'RANAP' => $ranap,
			'NOW'	=> date('d-F-Y'),
		));

		$this->tpl =& $tpl;
	}

	function sub_list_exp_obat($base)
	  {
	    // $base->db->debug=true;
	    $tpl = $base->_get_tpl('al_list_exp_obat.html');
	    $tpl->defineDynamicBlock('row');
	    $no = 0;
	    if($this->get_var('gudang') ==1) $qty = ' f.sqty::INTEGER';
	    else $qty = " INTEGER '14'";

	    $sql = "SELECT e.otoritas_d,d.kode_brg,d.nama_brg,SUM(c.vol*b.isikecil) as stok
	        FROM gl_transdetail c
	        JOIN barang_satuan b ON (c.kode_brg = b.kode_brg AND b.kode_satuan = c.kode_satuan)
	        JOIN mst_barang d ON (c.kode_brg = d.kode_brg and d.is_logistik is false)
	        JOIN mst_otoritas_d e ON (c.kode_gk = e.kode_otoritas_d)
	        LEFT JOIN signa f ON(f.scode=d.expire AND f.type=3)
	        WHERE --c.kode_brg = 'ALK00001' AND 
	        c.kode_gk IS NOT NULL AND
	        c.vol IS NOT NULL AND
	        c.reff_date IS NOT NULL AND
	        c.kode_satuan IS NOT NULL AND
	        c.gttid IS NOT NULL 
	        AND  c.reff_date::DATE <= (NOW()::DATE + {$qty})
	        AND c.kode_brg <> 'OBT00000'
	        AND d.is_logistik = 'f'
	        GROUP BY d.nama_brg, e.otoritas_d,d.kode_brg
	        HAVING SUM(c.vol*b.isikecil) > 0";
	    $rs = $base->dbQuery($sql);
	    if($rs->EOF) $tpl->assign('row','<tr><td colspan="10" align="center"> Tidak Ada Data </td></tr>');
	    else
	    while (!$rs->EOF) {
	      $no++;
	      $tpl->assignDynamic('row',array(
	        'No'    => $no,
	        'Kode Obat'   => $rs->fields['kode_brg'],
	        'Nama Obat'   => $rs->fields['nama_brg'],
	        'otoritas_d'    => $rs->fields['otoritas_d'],
	        'Tgl. Exp'    => date('d-m-Y',strtotime($rs->fields['exp'])),
	        'Jumlah'    => $rs->fields['stok'],
	      ));
	      $tpl->parseConcatDynamic('row');
	      
	      
	      $rs->movenext();
	    }
	    if($no==0) $tpl->assign('row','<tr><td colspan="10" align="center"> Tidak Ada Data </td></tr>');
	      

	    $this->tpl = $tpl;
	  }

	function sub_detail_monitoring($base)
    {
        $tpl = $base->_get_tpl('detail_monitoring.html');

        $tipe = $this->get_var('tipe');
        $inap = $this->get_var('inap','f');

        $tpl->defineDynamicBlock('row');

        if ($tipe==1) {
            $judul = "Pasien umum rawat jalan belum simpan bill";
            $rs = $base->dbQuery("SELECT a.regpid,b.pid,c.name_real,b.no_reg,b.reg_date 
                                    FROM bill_patient_row a
                                    INNER JOIN regpatient b ON a.regpid = b.regpid
                                    INNER JOIN person c ON c.pid = b.pid
                                    WHERE (a.bpid is null OR a.bpid = 0) AND b.is_inpatient = '".$inap."' AND (b.ifirm_id = 0  OR b.ifirm_id is NULL)
                                    GROUP BY a.regpid,b.pid,c.name_real,b.no_reg,b.reg_date ORDER BY a.regpid");
        }elseif ($tipe==2) {
            $judul = "Pasien umum rawat jalan belum payment";
            $rs = $base->dbQuery("SELECT a.regpid,b.pid,c.name_real,b.no_reg,b.reg_date 
                                    FROM bill_patient a
                                    LEFT JOIN regpatient b ON a.regpid = b.regpid
                                    LEFT JOIN person c ON c.pid = b.pid
                                    WHERE a.is_closed is FALSE AND b.is_inpatient = '".$inap."' AND (b.ifirm_id = 0  OR b.ifirm_id is NULL)
                                    GROUP BY a.regpid,b.pid,c.name_real,b.no_reg,b.reg_date ORDER BY a.regpid");
        }elseif ($tipe==3) {
            $judul = "Transaksi biaya lain-lain";
            $rs = $base->dbQuery("SELECT 	a.regpid,c.no_reg,a.description,b.name_real,c.reg_date
									FROM   bill_patient_row a
											, person b, regpatient c
									WHERE  c.pid=b.pid 
										   AND a.regpid=c.regpid
										   AND a.bphid=17 --AND LOWER(a.title)='(tambahan dari kasir)'
										   AND a.bill_id=0 AND a.bpid IS NOT NULL");
        }elseif ($tipe==4) {
            $judul = "Pasien rawat jalan belum tutup kunjungan";
            $rs = $base->dbQuery("SELECT b.regpid,b.pid,c.name_real,b.no_reg,b.reg_date 
                                    FROM regpatient b
                                    INNER JOIN person c ON c.pid = b.pid
                                    WHERE b.is_discharged is FALSE AND b.is_inpatient = '".$inap."'
                                    GROUP BY b.regpid,b.pid,c.name_real,b.no_reg,b.reg_date ORDER BY b.regpid");
        }

        $no = 1;
        while (!$rs->EOF) {

        	if ($tipe==3) {
        		$ket = '';
        		$rs_ket = $base->dbQuery("SELECT 	a.description as ket
											FROM   bill_patient_row a
													, person b, regpatient c
											WHERE  c.pid=b.pid 
												   AND a.regpid=c.regpid
												   AND a.bphid=17 --AND LOWER(a.title)='(tambahan dari kasir)'
												   AND a.bill_id=0 AND a.bpid IS NOT NULL
		                                    AND a.regpid = ".$rs->fields['regpid']);
        		while (!$rs_ket->EOF) {
        			$ket .= '- '.$rs_ket->fields['ket']."<br>";
        			$rs_ket->movenext();
        		}
        	}

            $tpl->assignDynamic('row',array(
                'vno'   => $no++,
                'norm'  => $rs->fields['pid'],
                'nama'  => $rs->fields['name_real'],
                'noreg'  => $rs->fields['no_reg'],
                'ket'  => $ket,
                'regdate'  => date('d-m-Y H:i',strtotime($rs->fields['reg_date'])),
                'disp' => $tipe == 3 ? '' : 'none',
            ));
            $tpl->parseConcatDynamic('row');
            $rs->moveNext();
        }

        $tpl->assign(array(
        	'disp' => $tipe == 3 ? '' : 'none',
            'TITTLE'    => $judul,
            'SID'           => MYSID,
        ));

        $this->tpl =& $tpl;
    }

    function sub_list_aktif_pasien($base)
    {
    	$tpl = $base->_get_tpl('list_aktif_pasien.html');

        $tpl->defineDynamicBlock('row');
    	$is_ranap = $this->get_var('is_ranap');
    	$did = $this->get_var('did');

    	if ($is_ranap=='t') {
    		$addsql = "AND b.current_dept_nr = 5";
    	}elseif($is_ranap=='f'){
    		if ($did) {
    			$addsql = "AND b.current_dept_nr = 18";
    		}else{
    			$addsql = "AND b.current_dept_nr NOT IN (5,18)";	
    		}
    	}

    	$rs = $base->dbQuery("SELECT b.regpid,b.pid,c.name_real,b.no_reg,b.reg_date 
                            FROM regpatient b
                            INNER JOIN person c ON c.pid = b.pid
                            WHERE b.is_discharged is FALSE
                            $addsql
                            GROUP BY b.regpid,b.pid,c.name_real,b.no_reg,b.reg_date 
                            ORDER BY b.regpid");

    	$no = 1;
        while (!$rs->EOF) {
            $tpl->assignDynamic('row',array(
                'vno'   => $no++,
                'norm'  => $rs->fields['pid'],
                'nama'  => $rs->fields['name_real'],
                'noreg'  => $rs->fields['no_reg'],
                'regdate'  => date('d-m-Y',strtotime($rs->fields['reg_date'])),
                'fungsi' => "<a onclick=\"NewWindow('index.php?mod=patient_discharge&fr=dash&act_ref=patient&regpid=".$rs->fields['regpid']."&pid=".$rs->fields['pid']."&TERAMEDIK_MASTER=t8h169qkg7v82hkgl2q11293a2','','500','600','yes')\">Pasien Keluar</a>",
                'DISP' => $is_ranap == 't' ? 'none' : '',
            ));
            $tpl->parseConcatDynamic('row');
            $rs->moveNext();
        }

        $tpl->assign(array(
            'DISP' => $is_ranap == 't' ? 'none' : '',
            'SID'           => MYSID,
        ));

        $this->tpl =& $tpl;
    }

	function sub_list_xpo($base)
	{
		$tpl = $base->_get_tpl('list_xpo.html');

        $tpl->defineDynamicBlock('row');

        $rs = $base->dbQuery("SELECT a.reff_code,spb.kode_spbgb,a.trans_date
					           FROM gl_transdetail a
					                 LEFT JOIN mst_supplier c ON (a.coid = c.coid)
					                 INNER JOIN spb_gudang_besar spb ON (spb.kode_spbgb = a.other_reff_code)
					                 INNER JOIN spb_gudang_besar_d spbd ON (spb.po_id = spbd.po_id AND spbd.kode_brg=a.kode_brg)
					                 LEFT JOIN gl_trans glt ON (a.gltid = glt.gltid)
					                 INNER JOIN mst_barang b ON (a.kode_brg = b.kode_brg)
					                 INNER JOIN mst_golongan gol ON (gol.kode_golongan=b.kode_golbrg )
					                 INNER JOIN mst_kel_brg e ON (e.kel_brg=b.kel_brg)
					                 INNER JOIN person d ON(d.pid <= 2 AND a.create_id = d.pid)
					                 LEFT JOIN mst_pabrik pp ON(pp.kode_pabrik=b.kode_pabrik)
					           WHERE a.gttid = 5 AND a.kode_brg NOTNULL AND a.kode_gk NOTNULL AND 
					                 a.vol NOTNULL AND a.kode_satuan NOTNULL AND a.reff_date NOTNULL AND a.vol>0
					                 AND lower(spb.kode_spbgb) LIKE lower('%XPO%')
					            ORDER BY a.trans_date");

        $no = 1;
        while (!$rs->EOF) {
            $tpl->assignDynamic('row',array(
                'vno'   => $no++,
                'grn'  => $rs->fields['reff_code'],
                'xpo'  => $rs->fields['kode_spbgb'],
                'trans_date'  => date('d-m-Y',strtotime($rs->fields['trans_date'])),
            ));
            $tpl->parseConcatDynamic('row');
            $rs->moveNext();
        }

        $tpl->assign(array(
            'TITTLE'    => 'List Penerimaan Barang Tanpa PO',
            'SID'           => MYSID,
        ));

        $this->tpl =& $tpl;
	}

	function sub_list_konfir_distribusi($base)
	{
		$tpl = $base->_get_tpl('list_konfir_distribusi.html');

        $tpl->defineDynamicBlock('row');

        $rs = $base->dbQuery("SELECT a.reff_code,a.trans_date,
								      (CASE WHEN a.kode_gk=-3 THEN (SELECT otoritas_d FROM mst_otoritas_d WHERE kode_otoritas_d=a.subid)||'-'||c.otoritas_d ELSE c.otoritas_d END) as pengirim, 
								      (CASE WHEN a.reff_kode_gk=-3 THEN d.otoritas_d||'-'||(SELECT otoritas_d FROM mst_otoritas_d WHERE kode_otoritas_d=a.subid) ELSE d.otoritas_d END) as penerima,
								      a.other_reff_code as kode_spbgk
								FROM gl_transdetail a
								LEFT JOIN (
								            select g.other_code, g.kode_brg, g.trans_date, g.create_id
								            from gl_transdetail g 
								            where g.other_code IS NOT NULL AND g.gttid=52 AND g.vol<0 AND g.kode_gk=-3
								            group by  g.other_code, g.kode_brg, g.trans_date, g.create_id
								           ) gg ON (a.gltid::TEXT=gg.other_code AND gg.kode_brg=a.kode_brg)
								LEFT JOIN mst_otoritas_d c ON a.kode_gk = c.kode_otoritas_d
								LEFT JOIN person xy ON xy.pid=gg.create_id
								LEFT JOIN mst_otoritas_d d ON a.reff_kode_gk = d.kode_otoritas_d,
								mst_barang b, person e, gl_trans f
								WHERE a.vol<0
								AND a.gttid=52 AND (a.gttid_sub_type<>'yes' OR a.gttid_sub_type IS NULL)
								AND a.kode_brg=b.kode_brg
								AND a.modify_id=e.pid AND a.gltid = f.gltid
								AND a.other_value=-1  AND a.kode_gk<>-3
								GROUP BY a.reff_code, pengirim, penerima,a.other_reff_code,a.trans_date
								ORDER BY a.trans_date");

        $no = 1;
        while (!$rs->EOF) {
            $tpl->assignDynamic('row',array(
                'vno'   => $no++,
                'penerima'  => $rs->fields['penerima'],
                'pengirim'  => $rs->fields['pengirim'],
                'mov'  => $rs->fields['reff_code'],
                'pr'  => $rs->fields['kode_spbgk'],
                'trans_date'  => date('d-m-Y',strtotime($rs->fields['trans_date'])),
            ));
            $tpl->parseConcatDynamic('row');
            $rs->moveNext();
        }

        $tpl->assign(array(
            'TITTLE'    => 'List Konfirmasi Distribusi Barang',
            'SID'           => MYSID,
        ));

        $this->tpl =& $tpl;
	}

	// NEW REY DASHBOARD
}