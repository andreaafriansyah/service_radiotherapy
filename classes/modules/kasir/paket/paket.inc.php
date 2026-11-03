<?php
/**
 * File yang berisi kelas module untuk mengolah paket pada billing.
 * 
 * author 			: amb
 * create date	: 2008-01-05
 */

/**
 * Load TeraNavbar for page navigation.
 */
loadClass('navbar.teranavbar');

/**
 * Load DateParse for date parse.
 */
loadClass('dateparse');

class paket extends kasir
{
    // {{{ Properties
    /**
     * An instance of TeraTemplate object.
     *
     * @var object
     * @access protected
     */
    var $tpl = null;

    /**
     * Module name.
     *
     * @var string
     * @access protected
     */
    var $modname = 'Kasir';

    /**
     * Error message.
     *
     * @var string
     * @access protected
     */
    var $errmsg = '';

    // {{{ Constructor
    /**
     * PHP4 compatible constructor.
     *
     * @param object $base An instance of Base object.
     * @param string $submenu Submenu.
     *
     * @access public
     */
    function paket(&$base, $submenu = '')
    {
        $this->__construct($base, $submenu);
    }

    /**
     * PHP5 compatible constructor.
     *
     * @param object $base An instance of Base object.
     * @param string $submenu Submenu.
     *
     * @access public
     */
    function __construct(&$base, $submenu = '')
    {
        if (!defined("BASE_LOADED")) die("kasir.printout: base class not loaded");

        //run parent's constructor
        $this->modules();

        if (method_exists($this,"sub_$submenu"))
        {
            $func = "sub_$submenu";
            $this->$func($base);
        }
        else
        {
            htmldie("kasir.printout: no submenu '$submenu' function");
        }

        return $this;
    }

    // }}}

    /**
     * Controller for command using $_GET['cmd'].
     *
     * @param object $base An instance of Base object.
     *
     * @access public
     */
    function sub_controller($base)/*{{{*/
    {
        $submenu = $this->get_var('cmd');
        if (method_exists($this,"sub_$submenu") &&
            (!eregi('controller',$submenu)))
        {
            $func = "sub_$submenu";
            $this->$func($base);
        } else {
            return $this->sub_view_flow($base);
        }
    }
		
	function sub_patient_package($base) /*{{{*/
	{
		//if($this->S['userdata']->pid==1)$base->db->debug = true;
		$from = $this->get_var('from','pasien');
		
		if($from=='order')
			$tpl = $base->_get_tpl('patient_package_order.html');
		else
			$tpl = $base->_get_tpl('patient_package.html');
				
		$regpid = $this->get_var('regpid');
		$bphid = $this->get_var('bphid');	
		
		if($bphid=='') 
			$sql_filter .= "";
		else
			$sql_filter .= " and c.bphid = ".$bphid." ";
				
		$tplgroup  		=& $tpl->defineDynamicBlock('rowgroup');
		$tplsubgroup 	=& $tplgroup->defineDynamicBlock('rowsubgroup');
		$tpldetail 		=& $tplsubgroup->defineDynamicBlock('rowdetail');
		
		$autoload = '';
		
		$sql = "SELECT a.*, COALESCE(b.fgid,1) as fgid, c.name_real as doc_name
				FROM regpatient a
						LEFT JOIN insurance_firm b ON a.ifirm_id = b.ifirm_id
						LEFT JOIN person c ON a.doctor_id = c.pid
				WHERE a.regpid = ".$regpid;
		$rs_info = $base->dbquery($sql);
		
		$reg_date 			= $rs_info->fields['reg_date'];
		$default_doc_id 	= $rs_info->fields['doctor_id'];
		$default_doc_name 	= $rs_info->fields['doc_name'];	
		$default_hcid		= $this->get_patient_default_hcid($base,$regpid);	
		$default_fgid		= $rs_info->fields['fgid'];
		$is_inpatient		= $rs_info->fields['is_inpatient'];
		$current_dept_nr	= $rs_info->fields['current_dept_nr'];

		// untuk form = order 
		// 1. yang rawat inap, tindakannya hanya departemen inpatient procedure
		// 1. yang rawat jalan, tindakannya hanya departemen registrasi
		if($from=='order' && $bphid==3)
		{
			if($is_inpatient=='t' || $current_dept_nr==26)
				$sql_filter .= " AND c.ptsid IN (SELECT z.ptsid FROM department x, poly_tdk_sub z WHERE x.did = z.did AND x.dept_code='t_perawatan') ";
			else
				$sql_filter .= " AND c.ptsid IN (SELECT z.ptsid FROM poly_tdk_sub z WHERE z.did = ".$current_dept_nr.")";
		}

		$tpl->assign(array(
			'VREGDATE'	=> $rs_info->fields['tgl_reg'],
		));
				
		$cek_kamar_bayi = $base->dbgetone("SELECT data FROM configs_rs WHERE confname='baby_room_price_type'");
		if($cek_kamar_bayi=='') $cek_kamar_bayi = 1;
				
		// ambil data paket
		$sql = "SELECT a.*, b.*, c.*, f.class_name, e.hdrname, d.did ,
						(CASE WHEN c.bphid IN (10.1,10.2,10.3,10.4) THEN 
							(SELECT no_urut FROM bill_patient_header WHERE bphid =10)
						WHEN c.bphid IN (4.1) THEN
                        				(SELECT no_urut FROM bill_patient_header WHERE bphid =4)
						WHEN c.bphid IN (14.1,14.2,14.3,14.4) THEN 
							(SELECT no_urut FROM bill_patient_header WHERE bphid =14)
						WHEN c.bphid IN (7.1) THEN 
							(SELECT no_urut FROM bill_patient_header WHERE bphid =7)
						ELSE
							e.no_urut
						END) as myurut,
						g.kode_brg
				FROM paket_pasien a
						JOIN paket_rawat b ON a.prid = b.prid
						left JOIN hotel_class f ON a.hcid = f.hcid
						LEFT JOIN paket_rawat_detail c ON b.prid = c.prid AND c.hcid = ".$default_hcid." AND c.fgid = ".$default_fgid."
						LEFT JOIN poly_tdk_sub d ON c.ptsid = d.ptsid 
						LEFT JOIN bill_patient_header e ON c.bphid = e.bphid
						LEFT JOIN mst_barang g ON c.item_id = g.mbid AND c.bphid = 16
				WHERE a.regpid = ".$regpid." 
						".$sql_filter."
				ORDER BY a.ppid, myurut, c.bphid";
		$rs = $base->dbquery($sql);
		
		$ppid_lanjutan = array();
		$paket_nama = array();
		$paket_nama[''] = 'Item Di Luar Paket';
		$bphid_nama = array();
		$data_master = array();
		$data_autopick = array();
		
		$counter = 0;
		
		while(!$rs->EOF)
		{
			$ppid = $rs->fields['ppid'];
			$ppkid = $rs->fields['ppkid'];
			$bphid = str_replace(".0","",$rs->fields['bphid']);
			//$bphid = (float)$rs->fields['bphid'];
			
			//var_dump($bphid);
			
			$mytemp = array();			
		
			$mytemp['bphid']		= $bphid;
			$mytemp['ptsid']		= ($bphid==3) ? $rs->fields['ptsid'] : '';
			$mytemp['item_id']		= $rs->fields['item_id'];
			$mytemp['kode_brg']		= $rs->fields['kode_brg'];
			$mytemp['nama']			= $rs->fields['item_text'];	

			if($bphid==3) $mytemp['nama'] = str_replace("-", ":", $mytemp['nama']); // di SOAP pakai ":"

			$mytemp['total']		= ($rs->fields['satuan_quota']=='h') ? $rs->fields['pakai'] * $rs->fields['lama_rawat'] : $rs->fields['pakai'];
			$mytemp['sisa_total']	= $mytemp['total'];
			$mytemp['pakai']		= $rs->fields['pakai'];
			$mytemp['sisa']			= $rs->fields['pakai'];
			$mytemp['quota']		= $rs->fields['quota'];
			$mytemp['satuan_quota']	= $rs->fields['satuan_quota'];
			$mytemp['did']			= $rs->fields['did'];
			
			$mytemp['sales_rs']		= $rs->fields['sales_rs'];
			$mytemp['cost_dr']		= $rs->fields['cost_dr'];
			$mytemp['cost_jp']		= $rs->fields['cost_jp'];
			$mytemp['cost_other']	= $rs->fields['cost_other'];
			$mytemp['sales_bahp']	= $rs->fields['sales_bahp'];
			$mytemp['ppkid']	= $rs->fields['ppkid'];
			$data_master[$ppid][$bphid][] = $mytemp;

			if($ppkid!='')
			{					
				$jml_kunjungan = $base->dbgetone("SELECT COUNT(a.regpid) 
													FROM paket_pasien a, regpatient b 
													WHERE a.regpid = b.regpid AND 
															a.ppkid = ".$ppkid." AND 
															b.reg_date <= '".$reg_date."'");

				$lanjutan = " [Kunjungan ke :".$jml_kunjungan."]";

				// kalau kunjungan lanjutan, ngga usah ada detail
				if($jml_kunjungan > 1)
					$ppid_lanjutan[] = $ppid;
			}
			
			$data_autopick[$ppid] = array();
			
			//echo var_dump($bphid).'::'.$this->_bphid_paket[$bphid].'<br>';

			$paket_nama[$ppid] = $rs->fields['paket_nama'].$lanjutan.' - '.$rs->fields['lama_rawat'].' Hari ('.$rs->fields['class_name'].')' ;
			$bphid_nama[$bphid] = ($this->_bphid_paket[$bphid]!='') ? $this->_bphid_paket[$bphid] : $rs->fields['hdrname'];

			$counter++;
			
			$rs->movenext();
		}		

		// kalau paket kunjungan, cek tindakan yang sudah diambil di kunjungan sebelumnya
		if(!empty($ppid_lanjutan) && $from != 'kasir')
		{
			$filter_reg = " AND a.regpid IN (SELECT z.regpid FROM paket_pasien z WHERE ppkid = ".$ppkid.") ";
			$filter_reg2 = " AND a.noreg IN (SELECT z.regpid FROM paket_pasien z WHERE ppkid = ".$ppkid.") ";
		}
		else
		{
			$filter_reg = " AND a.regpid = ".$regpid." ";
			$filter_reg2 = " AND a.noreg = ".$regpid." ";
		}

		// ambil bill_patient_row
		$sql = "SELECT a.*, to_char(a.input_date,'dd-mm-YYYY HH24:mi:ss') as tgl_input, 
						m.ptsid,
						(CASE WHEN j.name_short IS NOT NULL THEN
							j.name_short||' - '||a.description
						ELSE
							a.description
						END) as item_name,
						g.paket_nama, b.hdrname,
					  (CASE WHEN c.status_dokter = 1 THEN
							10
						  WHEN c.status_dokter = 3 THEN
							  10.1
						  WHEN c.status_dokter = 5 THEN 
							  10.2
						  WHEN c.status_dokter = 10 THEN 
							  10.3
						  WHEN c.status_dokter = 9 THEN 
							  10.4
						  WHEN c.status_dokter = 2 THEN
							  11
						  WHEN c.status_dokter = 4 THEN
							  11.1
							
						  WHEN d.ob_detail_type = 2 THEN
							  14
						  WHEN d.ob_detail_type = 4 THEN
							  14.1
						  WHEN d.ob_detail_type = 3 THEN
							  14.2
						  WHEN d.ob_detail_type = 1 THEN
							  14.3
						  WHEN d.ob_detail_type = 5 THEN
							  14.4
						
						  WHEN a.bphid = 40 THEN
							  16
		
						  WHEN a.bphid = 7 AND a.old_regpid IS NOT NULL AND {$cek_kamar_bayi} IN (2,3) THEN -- kamar bayi
							  7.1
						  WHEN a.bphid = 4 AND x.is_pa IS TRUE THEN
                          	   			4.1
						  ELSE
						  a.bphid
					   END) AS mybphid, f.ppkid,
					   h.name_real as drname,
					   COALESCE(o.status, '2') as status_resep,
					   (CASE WHEN a.bphid = 8 THEN dr.ptvid ELSE a.base_id END ) as base_id -- untuk visit lihat dari ptvid
				  FROM bill_patient_row a
				  		LEFT JOIN person dr ON a.bphid = 8 AND a.base_id = dr.pid -- untuk visit lihat dari ptvid
				  		LEFT JOIN patient_tindakan i ON a.bphid = 3 AND a.bill_id = i.ptid
						LEFT JOIN department j ON i.did = j.did                        
                        LEFT JOIN (SELECT k.ptiid, k.ptsid, l.did
                        			FROM poly_tdk_list_sub k, poly_tdk_sub l
                                    WHERE k.ptsid = l.ptsid) m ON i.ptiid = m.ptiid AND i.did = m.did                      
						LEFT JOIN paket_pasien f ON a.is_paket IS TRUE AND a.ppid = f.ppid
						LEFT JOIN paket_rawat g ON f.prid = g.prid
						JOIN bill_patient_header b ON a.bphid = b.bphid
						LEFT JOIN person h ON a.doctor_id = h.pid
						LEFT JOIN (
                        				SELECT a.is_pa, b.lodid FROM 
                            					laboratory_order_chem a, laboratory_order_chem_detail b
                            				WHERE a.locid = b.locid
                        			) x ON x.lodid = a.bill_id AND a.bphid = 4
						LEFT JOIN or_order e ON a.bill_id = e.ooid AND a.bphid IN (9)
						LEFT JOIN or_order_dokter c ON a.bill_id = c.oodid AND a.bphid IN (10,11) -- bukan untuk kamat dan alat ok
						LEFT JOIN ob_order_detail d ON a.bill_id = d.obodid AND a.bphid = 14
						LEFT JOIN transaksi_d n ON a.bphid IN (16,40) AND a.bill_id = n.kode_trans_d
						LEFT JOIN transaksi p ON p.kode_trans = n.kode_trans
						LEFT JOIN transaksi_daily q ON q.kode_trans = p.kode_trans_daily
						LEFT JOIN transaksi_daily_d o ON o.kode_trans = q.kode_trans AND n.kode_brg = o.kode_brg
						-- kalau resep elektronik ambilnya yang stop aja, kalau belum stop ambil dari dari transaksi_daily (querynya ada di bawah)
				  WHERE a.bphid NOT IN (31,32) ".$filter_reg."
				  ORDER BY a.ppid, b.no_urut,mybphid,a.base_id, a.input_date";
		$rs = $base->dbquery($sql);
		
		$data_bill = array();
		//$data_autopick = array();
		
		while(!$rs->EOF)
		{			
			$bprid = $rs->fields['bprid'];
			$bphid = $rs->fields['mybphid'];
			
			$bphid_nama[$bphid] 		= ($this->_bphid_paket[$bphid]!='') ? $this->_bphid_paket[$bphid] : $rs->fields['hdrname'];
				
			$mytemp = array();
						
			$mytemp['bphid']		= $bphid;
			$mytemp['ptsid']		= $rs->fields['ptsid'];
			$mytemp['item_id']		= $rs->fields['base_id'];
			$mytemp['tgl']			= $rs->fields['tgl_input'];
			$mytemp['dr']			= $rs->fields['drname'];			
			$mytemp['nama']			= $rs->fields['item_name'];
			$mytemp['pakai']		= $rs->fields['numcount'];
			$mytemp['is_fix']		= $rs->fields['is_fix'];
			$mytemp['item_type']	= $rs->fields['item_type'];
			$mytemp['ppid']			= $rs->fields['ppid'];
			$mytemp['bprid']		= $rs->fields['bprid'];
			$mytemp['is_paket']		= $rs->fields['is_paket'];
			$mytemp['ppkid']		= $rs->fields['ppkid'];	

			$mytemp['sales_rs']		= $rs->fields['sales_rs'];
			$mytemp['cost_dr']		= $rs->fields['cost_dr'];
			$mytemp['cost_jp']		= $rs->fields['cost_jp'];
			$mytemp['cost_other']	= $rs->fields['cost_other'];
			$mytemp['sales_bahp']	= $rs->fields['sales_bahp'];
			
			if($from == 'pasien' || $from == 'order')
			{
				// kalau resep elektronik ambilnya yang stop aja, kalau belum stop ambil dari dari transaksi_daily (querynya ada di bawah)
				if(!($rs->fields['status_resep']==1))
					$data_bill[''][$bphid][]	= $mytemp;
			}
			else
				$data_bill[''][$bphid][]	= $mytemp;
			
			$rs->movenext();
		}

		// untuk biaya administrasi rawat inap, karena di bill_patient_row belum ada, maka dibuatkan row bayangan
		// - untuk rawat inap yang sudah dipulangkan
		// - belum ada di bill_patient_row
		if($from=='kasir')
		{
			$cek1 = $base->dbGetOne("SELECT 1 FROM regpatient WHERE regpid=".$regpid." AND is_discharged='t' AND is_inpatient='t' ");
			$cek2 = $base->dbGetOne("SELECT 1 FROM bill_patient_row WHERE regpid=".$regpid." AND bphid=24 AND bill_id=0");		
			$cek3 = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'menggunakan_biaya_materai' ");
			$cek4 = $base->dbGetOne("SELECT 1 FROM bill_patient_row WHERE regpid=".$regpid." AND bphid=24 AND bill_id<>0 AND description = 'Materai' ");
			
			if($cek1==1 && $cek2 != 1)
			{
				$bphid = 24;
						
				$mytemp = array();
							
				$mytemp['bphid']	= $bphid;
				$mytemp['ptsid']	= '';
				$mytemp['item_id']	= 1;
				$mytemp['tgl']		= date('d-m-Y H:i:s');
				$mytemp['dr']		= $default_doc_name;			
				$mytemp['nama']		= 'Biaya Administrasi Rawat Inap';
				$mytemp['pakai']	= 1;
				$mytemp['is_fix']	= 'f';
				$mytemp['ppid']		= '';
				$mytemp['bprid']	= -1;
				$mytemp['is_paket']	= 'f';
			
				$mytemp['sales_rs']		= 0;
				$mytemp['cost_dr']		= 0;
				$mytemp['cost_jp']		= 0;
				$mytemp['cost_other']	= 0;
				$mytemp['sales_bahp']	= 0;
				
				$data_bill[''][$bphid][]	= $mytemp;
			}
			
			if($cek1==1 && $cek3 == 't' && $cek4 != 1)
			{
				$bphid = 24;
						
				$mytemp = array();
							
				$mytemp['bphid']	= $bphid;
				$mytemp['ptsid']	= '';
				$mytemp['item_id']	= 2;
				$mytemp['tgl']		= date('d-m-Y H:i:s');
				$mytemp['dr']		= $default_doc_name;			
				$mytemp['nama']		= 'Materai';
				$mytemp['pakai']	= 1;
				$mytemp['is_fix']	= 'f';
				$mytemp['ppid']		= '';
				$mytemp['bprid']	= -2;
				$mytemp['is_paket']	= 'f';
			
				$mytemp['sales_rs']		= 0;
				$mytemp['cost_dr']		= 0;
				$mytemp['cost_jp']		= 0;
				$mytemp['cost_other']	= 0;
				$mytemp['sales_bahp']	= 0;
				
				$data_bill[''][$bphid][]	= $mytemp;
			}
		}		
		
		// ambil order yang belum di confirm, supaya ngga di order ulang
		if($from=='pasien' || $from == 'order')
		{
			// lab
			// ambil order yang belum di confirm, supaya ngga di order ulang
			$sql = "SELECT a.* , b.*, c.name_real as drname, d.lpname, to_char(a.order_date,'dd-mm-YYYY HH24:mi:ss') as order_date
					FROM laboratory_order_chem a
						 JOIN laboratory_order_chem_detail b ON a.locid = b.locid
						 LEFT JOIN person c ON a.doctor_id = c.pid
						 JOIN laboratory_param d ON b.lpid = d.lpid
					WHERE 1=1 --a.regpid = ".$regpid."
							AND b.is_billed = false
							AND b.is_bill = true ".$filter_reg;
			$rs = $base->dbquery($sql);
			
			while(!$rs->EOF)
			{	
				$bphid = 4;
				
				$mytemp = array();
				
				$mytemp['bphid']	= $bphid;
				$mytemp['ptsid']	= '';
				$mytemp['item_id']	= $rs->fields['lpid'];
				$mytemp['tgl']		= $rs->fields['order_date'];
				$mytemp['dr']		= $rs->fields['drname'];			
				$mytemp['nama']		= $rs->fields['lpname'];
				$mytemp['pakai']	= 1;
				$mytemp['is_fix']	= 'f';
				$mytemp['ppid']		= '';
				$mytemp['bprid']	= '';
				$mytemp['is_paket']	= 'f';
			
				$data_bill[''][$bphid][]	= $mytemp;
				
				$rs->movenext();
			}
			
			// rad
			// ambil order yang belum di confirm, supaya ngga di order ulang
			$sql = "SELECT a.* , b.*, c.name_real as drname, d.jenis_periksa, to_char(a.tgl_order,'dd-mm-YYYY HH24:mi:ss') as tgl_order
					FROM radiologi_order_mst a
						 JOIN radiologi_order b ON a.romid = b.romid
						 LEFT JOIN person c ON a.tester_id = c.pid
						 JOIN radiologi_setup d ON b.rsid = d.rsid
					WHERE 1=1 --a.regpid = ".$regpid."
							AND a.is_valid = false".$filter_reg;
			$rs = $base->dbquery($sql);
			
			while(!$rs->EOF)
			{	
				$bphid = 5;
				
				$mytemp = array();
				
				$mytemp['bphid']	= $bphid;
				$mytemp['ptsid']	= '';
				$mytemp['item_id']	= $rs->fields['rsid'];
				$mytemp['tgl']		= $rs->fields['tgl_order'];
				$mytemp['dr']		= $rs->fields['drname'];			
				$mytemp['nama']		= $rs->fields['jenis_periksa'];
				$mytemp['pakai']	= 1;
				$mytemp['is_fix']	= 'f';
				$mytemp['ppid']		= '';
				$mytemp['bprid']	= '';
				$mytemp['is_paket']	= 'f';
			
				$data_bill[''][$bphid][]	= $mytemp;
				
				$rs->movenext();
			}
			
				// rad
			// ambil order yang belum di confirm, supaya ngga di order ulang
			$sql = "SELECT a.* , b.*, c.name_real as drname, d.jenis_periksa, to_char(a.tgl_order,'dd-mm-YYYY HH24:mi:ss') as tgl_order
					FROM radio_therapy_order_mst a
						 JOIN radio_therapy_order b ON a.rtomid = b.rtomid
						 LEFT JOIN person c ON a.tester_id = c.pid
						 JOIN radio_therapy_setup d ON b.rtsid = d.rtsid
					WHERE 1=1 --a.regpid = ".$regpid."
							AND a.is_valid = false".$filter_reg;
			$rs = $base->dbquery($sql);
			
			while(!$rs->EOF)
			{	
				$bphid = 53;
				
				$mytemp = array();
				
				$mytemp['bphid']	= $bphid;
				$mytemp['ptsid']	= '';
				$mytemp['item_id']	= $rs->fields['rtsid'];
				$mytemp['tgl']		= $rs->fields['tgl_order'];
				$mytemp['dr']		= $rs->fields['drname'];			
				$mytemp['nama']		= $rs->fields['jenis_periksa'];
				$mytemp['pakai']	= 1;
				$mytemp['is_fix']	= 'f';
				$mytemp['ppid']		= '';
				$mytemp['bprid']	= '';
				$mytemp['is_paket']	= 'f';
			
				$data_bill[''][$bphid][]	= $mytemp;
				
				$rs->movenext();
			}

			// hemodialisa
			// ambil order yang belum di confirm, supaya ngga di order ulang
			$sql = "SELECT a.* , c.name_real as drname, d.tdkname, to_char(a.tgl_tindakan,'dd-mm-YYYY HH24:mi:ss') as tgl_tindakan
					FROM hemodialisa_tindakan_list a
						 LEFT JOIN person c ON a.doctor_id = c.pid
						 JOIN poly_tdk_list d ON a.ptiid = d.ptiid
					WHERE 1=1 --a.regpid = ".$regpid."
							AND a.is_billed = false ".$filter_reg;
			$rs = $base->dbquery($sql);
			
			while(!$rs->EOF)
			{	
				$bphid = 42;
				
				$mytemp = array();
				
				$mytemp['bphid']	= $bphid;
				$mytemp['ptsid']	= '';
				$mytemp['item_id']	= $rs->fields['ptiid'];
				$mytemp['tgl']		= $rs->fields['tgl_tindakan'];
				$mytemp['dr']		= $rs->fields['drname'];			
				$mytemp['nama']		= $rs->fields['tdkname'];
				$mytemp['pakai']	= $rs->fields['jumlah'];
				$mytemp['is_fix']	= 'f';
				$mytemp['ppid']		= '';
				$mytemp['bprid']	= '';
				$mytemp['is_paket']	= 'f';
			
				$data_bill[''][$bphid][]	= $mytemp;
				
				$rs->movenext();
			}
			
			// rehab medis / fisioterapi
			// ambil order yang belum di confirm, supaya ngga di order ulang
			$sql = "SELECT a.* , b.*, c.name_real as drname, d.tdkname, to_char(a.tgl_order,'dd-mm-YYYY HH24:mi:ss') as tgl_order
					FROM rehab_jangmed_order a
						 JOIN rehab_medik_tindakan_list b ON a.jmid = b.jmid
						 LEFT JOIN person c ON b.doctor_id = c.pid
						 JOIN poly_tdk_list d ON b.ptiid = d.ptiid
					WHERE 1=1 --a.regpid = ".$regpid."
							AND b.is_billed = false ".$filter_reg;
			$rs = $base->dbquery($sql);
			
			while(!$rs->EOF)
			{	
				$bphid = 48;
				
				$mytemp = array();
				
				$mytemp['bphid']	= $bphid;
				$mytemp['ptsid']	= '';
				$mytemp['item_id']	= $rs->fields['ptiid'];
				$mytemp['tgl']		= $rs->fields['tgl_order'];
				$mytemp['dr']		= $rs->fields['drname'];			
				$mytemp['nama']		= $rs->fields['tdkname'];
				$mytemp['pakai']	= $rs->fields['jumlah'];
				$mytemp['is_fix']	= 'f';
				$mytemp['ppid']		= '';
				$mytemp['bprid']	= '';
				$mytemp['is_paket']	= 'f';
			
				$data_bill[''][$bphid][]	= $mytemp;
				
				$rs->movenext();
			}
			
			// konsul gizi
			// ambil order yang belum di confirm, supaya ngga di order ulang
			$sql = "SELECT a.* , c.name_real as drname, to_char(a.tgl_order,'dd-mm-YYYY HH24:mi:ss') as tgl_order
					FROM jangmed_order a
						 LEFT JOIN person c ON a.tester_id = c.pid
					WHERE 1=1 --a.regpid = ".$regpid."
							AND a.is_billed = false".$filter_reg;
			$rs = $base->dbquery($sql);
			
			while(!$rs->EOF)
			{	
				$bphid = 6;
				
				$mytemp = array();
				
				$mytemp['bphid']	= $bphid;
				$mytemp['ptsid']	= '';
				$mytemp['item_id']	= $rs->fields['tester_id'];
				$mytemp['tgl']		= $rs->fields['tgl_order'];
				$mytemp['dr']		= $rs->fields['drname'];			
				$mytemp['nama']		= $rs->fields['drname'];
				$mytemp['pakai']	= 1;
				$mytemp['is_fix']	= 'f';
				$mytemp['ppid']		= '';
				$mytemp['bprid']	= '';
				$mytemp['is_paket']	= 'f';
			
				$data_bill[''][$bphid][]	= $mytemp;
				
				$rs->movenext();
			}
			
			// Operasi
			// ambil order operasi, supaya ngga di order ulang	
			// untuk operasi cukup operatornya saja	(order)
			$sql = "SELECT a.*, d.otdkid , c.name_real as drname, to_char(a.tgl_operasi,'dd-mm-YYYY HH24:mi:ss') as tgl_operasi
					FROM or_order a
						 LEFT JOIN or_order_rencana_tdk d ON a.ooid = d.ooid
						 LEFT JOIN or_order_tdk b ON a.ooid = b.ooid AND d.otdkid = b.otdkid
						 LEFT JOIN person c ON a.doc_op = c.pid
					WHERE 1=1 --a.regpid = ".$regpid."
							AND b.ootid IS NULL -- orderan (belum ada tindakan dan belum masuk billing) 
							".$filter_reg;
			$rs = $base->dbquery($sql);
			
			while(!$rs->EOF)
			{
				$bphid = 10;
						
				$mytemp = array();
				
				$mytemp['bphid']	= $bphid;
				$mytemp['ptsid']	= '';
				$mytemp['item_id']	= $rs->fields['otdkid'];
				$mytemp['tgl']		= $rs->fields['tgl_operasi'];
				$mytemp['dr']		= $rs->fields['doc_op'];			
				$mytemp['nama']		= $rs->fields['drname'];
				$mytemp['pakai']	= 1;
				$mytemp['is_fix']	= 'f';
				$mytemp['ppid']		= '';
				$mytemp['bprid']	= '';
				$mytemp['is_paket']	= 'f';
			
				$data_bill[''][$bphid][]	= $mytemp;
				
				$rs->movenext();
			}
			
			//echo 'BILL'; $this->myprint_r($data_bill[''][16]);

			// obat
			// ambil order resep elektronik, supaya ngga di order ulang
			$sql = "SELECT a.* , b.*, e.mbid, c.name_real as drname, to_char(a.tanggal,'dd-mm-YYYY HH24:mi:ss') as tanggal
					FROM transaksi_daily a
						 LEFT JOIN transaksi_daily_d b ON a.kode_trans = b.kode_trans
						 LEFT JOIN mst_barang e ON b.kode_brg = e.kode_brg
						 LEFT JOIN person c ON a.kode_dr = c.pid
						 LEFT JOIN transaksi d ON a.kode_trans = d.kode_trans_daily
					WHERE 1=1 --a.noreg = ".$regpid." 
						AND b.status = '1' -- kalau resep elektronik carinya yang belum di stop aja, kalau udah stop, ambilnya ke bill_patient_row aja
							 ".$filter_reg2;
			$rs = $base->dbquery($sql);	
			
			while(!$rs->EOF)
			{
				$bphid = 16;
				$durasi = $rs->fields['duration'];

				// dipecah perhari aja, biar mengakomodir yang satuannya harian
				for($x=1;$x<=$durasi;$x++)
				{
					$mytgl = ($rs->fields['tanggal_mulai']=='') ? $rs->fields['tanggal'] : $rs->fields['tanggal_mulai'];
					$mytrans_date = $base->dbgetone("SELECT date('".$mytgl."') + interval '".$x." day'");

					$mytemp = array();
					
					$mytemp['bphid']	= $bphid;
					$mytemp['ptsid']	= '';
					$mytemp['item_id']	= $rs->fields['mbid'];
					$mytemp['tgl']		= $mytrans_date;
					$mytemp['dr']		= $rs->fields['kode_dr'];			
					$mytemp['nama']		= $rs->fields['drname'];
					$mytemp['pakai']	= $rs->fields['banyak']; // pemakaian total
					$mytemp['is_fix']	= 'f';
					$mytemp['ppid']		= '';
					$mytemp['bprid']	= '';
					$mytemp['is_paket']	= 'f';
				
					$data_bill[''][$bphid][]	= $mytemp;					
				}

				$rs->movenext();
			}
		}
		
		//echo 'BILL'; $this->myprint_r($data_bill[''][16]);
		//echo 'BILL'; $this->myprint_r($data_bill);

		// auto pick bill to paket
		// cek apakah bill termasuk paket atau tidak		
		if(!empty($data_bill['']))
		{
			foreach($data_bill[''] as $bill_bphid => $bill_header)
			{
				foreach($bill_header as $bill_row => $bill_detail)
				{
					//if($bill_bphid==16) $this->myprint_r($bill_detail);
					
					if($bill_detail['is_paket']=='t')
					{
						$masuk_paket	= true;
						$masuk_ppid		= $bill_detail['ppid'];
						$masuk_bphid	= $bill_bphid;
					}
					else
					{
						$masuk_paket	= false;
						$masuk_ppid		= '';
						$masuk_bphid	= '';
					}
					
					// cek apakah bill termasuk paket atau tidak
					if(!empty($data_master)) // ada data
					{
						
						foreach($data_master as $myppid => $mypaket)
						{
							
							foreach($mypaket as $mybphid => $myheader)
							{
								
								foreach($myheader as $myrow => $mydetail)
								{
									//if($mybphid==16) $this->myprint_r($mydetail);
									//echo "BILLDETAIL :<br>".$this->myprint_r($mydetail);
									// bill sama dengan master paket
									if($bill_detail['bphid'] == $mydetail['bphid'] && $bill_detail['ptsid'] == $mydetail['ptsid'] && $bill_detail['item_id'] == $mydetail['item_id'] && $mydetail['bprid']=='')
									{
										// cek pemakaian
									
										if($mydetail['ppkid'] == $bill_detail['ppkid']){
										if($mydetail['satuan_quota']=='r') // perperawatan
										{			
											if($mydetail['sisa'] >= $bill_detail['pakai'])
											{
												$mydetail['bill'] += $bill_detail['pakai'];	
												$mydetail['sisa'] -= $bill_detail['pakai'];										
												$masuk_paket = true;
											}
											else
												$masuk_paket = false;
												
											//echo $masuk_paket.'::'.$bill_detail['bprid'].'::'.$mydetail['sisa'].'<br>';
											
											$data_master[$myppid][$mybphid][$myrow]['bill'] = $mydetail['bill'];
											$data_master[$myppid][$mybphid][$myrow]['sisa'] = $mydetail['sisa'];
										}		
										
										if($mydetail['satuan_quota']=='h') // perhari
										{
											if($mydetail['sisa_total'] > 0)
											{
												$mytemptgl = explode(" ",$bill_detail['tgl']);	
												$mytgl = $mytemptgl[0];

												// kalau masih belum ada set nilai awal
												if(empty($mydetail['perhari'][$mytgl]['jumlah']))
												{
													$mydetail['perhari'][$mytgl]['jumlah'] = $mydetail['pakai'];
													$mydetail['perhari'][$mytgl]['sisa'] = $mydetail['pakai'];
												}
												
												// kurangi quota perhari
												if($mydetail['perhari'][$mytgl]['sisa'] >= $bill_detail['pakai'])
												{
													$mydetail['perhari'][$mytgl]['bill'] += $bill_detail['pakai'];	
													$mydetail['perhari'][$mytgl]['sisa'] -= $bill_detail['pakai'];										
													$masuk_paket = true;
													$data_master[$myppid][$mybphid][$myrow]['sisa_total'] -= $bill_detail['pakai'];
												}
												
												//echo $mydetail['perhari'][$mytgl]['jumlah'].'::'.$mydetail['pakai'].'<br>';
												//$this->myprint_r($mydetail);
												$data_master[$myppid][$mybphid][$myrow]['perhari'] = $mydetail['perhari'];
											}
										}	

										if($bill_detail['is_paket']=='t')  // untuk item yang lebih dari quota tapi dipaksa masuk paket
										{
											$masuk_paket= true;
										}
										//echo "<br>masuk_paket=$masuk_paket";
										if($masuk_paket== true)
										{
											$masuk_ppid = $myppid;
											$masuk_bphid = $mybphid;
											
											$bill_detail['autopick']	= 't';
											
											// ganti data menjadi data dari paket
											
											$bill_detail['total']			= $mydetail['total'];
											$bill_detail['satuan_quota']	= $mydetail['satuan_quota'];
											
											$bill_detail['sales_rs']		= $bill_detail['pakai'] * $mydetail['sales_rs'];
											$bill_detail['cost_dr']			= $bill_detail['pakai'] * $mydetail['cost_dr'];
											$bill_detail['cost_jp']			= $bill_detail['pakai'] * $mydetail['cost_jp'];
											$bill_detail['cost_other']		= $bill_detail['pakai'] * $mydetail['cost_other'];
											$bill_detail['sales_bahp']		= $bill_detail['pakai'] * $mydetail['sales_bahp'];
										}
									    }
									}
								}						
							}
						}
					}
					
					// kalau masuk paket
					if($masuk_paket== true)
					{
						// counter supaya pas di merge tidak menimpa data masternya
						$data_autopick[$masuk_ppid][$masuk_bphid][$counter] = $bill_detail;
						$counter++;
						
						// yang udah auto pick hilangkan dari bill, biar ngga double
						unset($data_bill[''][$bill_bphid][$bill_row]);
						if(empty($data_bill[''][$bill_bphid])) unset($data_bill[''][$bill_bphid]);
					}				
				}
			}
		}		
		
		// echo 'MASTER'; $this->myprint_r($data_master);
		// echo 'AUTOPICK'; $this->myprint_r($data_autopick);
		// echo 'BILL'; $this->myprint_r($data_bill);
		// echo '<br>from='.$from;
		
		// gabung data data (master + item luar)
		$mydata = array();
		
		//$mydata = $data_master;
		//$mydata += $data_autopick;
		//$mydata += $data_bill;
		//if($this->S['userdata']->pid == 1 ) $this->myprint_r($data_master);

		if($from=='pasien' || $from == 'order')
		{
			// khusus untuk operasi yang munculkan hanya operator saja, lainnya dihapus
			// karena operasi hanya di rencana order saja, tidak masuk ke tindakan
			if(!empty($data_master)) // ada data
			{
				foreach($data_master as $myppid => $mypaket)
				{ 
					//echo "<br>PPID=$myppid<hr>";
					foreach($this->_bphid_paket_ok as $bphid => $header)
					{
						if($bphid!=10)				
						{
							unset($data_master[$myppid][$bphid]);
						}
					}
				}
			}
			
			$mydata = $data_master;
		}
		else
		{
			$mydata += $data_autopick;
			$mydata += $data_bill;
		}		
		//echo 'ALL'; $this->myprint_r($mydata);
				
		// data tambahan untuk operasi
		// tipe operasi		
		$sqlut = "SELECT UPPER(utname), utid FROM use_type ORDER BY utname ASC";
		$rsut = $base->dbQuery($sqlut);
		
		// kelas
		$sqlc = "SELECT class_name, hcid FROM hotel_class WHERE is_delete = 'f' AND is_aktif = 't' ORDER BY urutan";
		$rsc = $base->dbQuery($sqlc);
		
		// kamar ok
		$sqlr = "SELECT room_name, orrid FROM or_room ORDER BY orrid";
		$rsr = $base->dbQuery($sqlr);
		
		// tipe anastesi
		$sqlja = "SELECT oa_name, oaid FROM or_anastesi ORDER BY oa_name";
		$rsja = $base->dbQuery($sqlja);
		
		// diagnosa
		$sqicd10 = "SELECT b.nama, b.kode, a.is_utama
				  FROM patient_icd a, icd10 b
				  WHERE b.icdid = a.icdid AND a.regpid = ".$regpid;
		$rsicd10 = $base->dbQuery($sqicd10);
		
		$mulai_icd = $br_icd = $diagnosa_ok = '';
		while (!$rsicd10->EOF)
		{
			if ($mulai_icd) $br_icd = "\n";
			
			$is_utama = $rsicd10->fields['is_utama'] == 't' ? 'Utama' : 'Tambahan';
			$diagnosa_ok .= $br_icd.$is_utama.' : '.$rsicd10->fields['kode'].' '.$rsicd10->fields['nama'];
			$mulai_icd = true;
			
			$rsicd10->MoveNext();
		}
		
		// gudang
		$type_data='2';
		if($type_data=='2')
			$addGudang = " AND kode_otoritas_d IN (128,225,227)";
		else
			$addGudang = " AND kode_otoritas_d IN (77,87)";
	
		$sqlapt = "SELECT otoritas_d,kode_otoritas_d FROM mst_otoritas_d 
							 WHERE is_apotek = '1' {$addGudang} AND is_show is true ORDER BY kode_otoritas_d asc";		
		$resapt = $base->dbquery($sqlapt);
		
		// tampilkan data
		$no = 0;	
		
		if(!empty($mydata)) // ada data
		{
			foreach($mydata as $myppid => $mypaket)
			{
				if(!empty($mypaket)) // ada data
				{
					foreach($mypaket as $mybphid => $myheader)
					{
						foreach($myheader as $myrow => $mydetail)
						{
							//$this->myprint_r($mydetail);
							
							if($mydetail['satuan_quota']=='h')
							{
								$satuan = 'Harian';
								$datenow = $base->dbgetone("SELECT to_char(NOW(),'dd-mm-yyyy')");
								$total	= $mydetail['total'];
									
								if(!empty($mydetail['perhari'][$datenow]))
								{
									$quota 	= $mydetail['perhari'][$datenow]['jumlah'];
									$bill 	= $mydetail['perhari'][$datenow]['bill'];
									$sisa	= $mydetail['perhari'][$datenow]['sisa'];
								}
								else
								{
									$quota  = $mydetail['pakai'];
									$bill   = 0;
									$sisa = $quota;
								}
							}
							else
							{
								$satuan = 'Perawatan';
								$total	= $mydetail['pakai'];
								$quota	= $mydetail['pakai'];
								$bill	= $mydetail['bill'];
								$sisa	= $mydetail['sisa'];
							}
							
							// ngga ada order
							// untuk yang sudah masuk paket, autopick, dan luar paket
							if($mydetail['ppid']!='' || $mydetail['autopick']=='t' || $myppid=='')
							{
								$bill = $quota;
								$sisa = 0;
							}
							
							// kalau sisa = 0 ngga bisa dichecked
							// kalau sudah masuk paket ngga bisa dichecked
							if(($sisa==0 && $mydetail['bprid']==''))// || $mydetail['ppid']!='')
								$chkdisable = 'disabled="disabled"';
							else
								$chkdisable = '';
							
							// kalau bill ngga bisa diorder
							if($mydetail['bprid']!='')
							{
								$tanggal = $mydetail['tgl'];
								$dokter = $mydetail['dr'];
								$jml_order = '';
							}
							else
							{
								$jml_order = '<input type="text" name="jml_order['.$no.']" id="jml_order['.$no.']" size="3" value="0" style="width:50px" '.$chkdisable.' onkeyup="check_jml_order('.$no.');" ondblclick="dblclick_order('.$no.');" />';
								
								if($sisa==0 || $mydetail['bphid']==43)
								{
									$tanggal = '';
									$dokter = '';
								}
								else
								{
									$tanggal = '<input type="text" id="tgl_order['.$no.']" name="tgl_order['.$no.']" value="'.date('d-m-Y').'" maxlength="10" style="width:80px" onChange="cek_quota('.$no.')" > 
												<span class="float fas fa-calendar-alt append" onclick="return showCalendar(\'tgl_order['.$no.']\', \'dd-mm-y\')" ></span>'; 
									$tanggal .= '<input name="jam_order['.$no.']" type="text" id="jam_order['.$no.']" value="'.date('H:i').'" size="5" style="width:50px;">';
									
									//echo $mybphid;									
									$rs_dok = $this->_get_dr_by_bphid($base,$mybphid,$mydetail['item_id']); 
									$dokter = $rs_dok->getmenu2('doctor_id['.$no.']',$default_doc_id,false,false,0,'class="textbox" id="doctor_id['.$no.']" style="width:250px" ');  
								}
							}
							
							// data inputan tambahan untuk order
							$data_tambahan = '';
							
							if($from == 'pasien' || $from == 'order')
							{
								// kamar, visite, ngga boleh order dari paket (input SOAP)
								// item non medis ngga bisa diorder karena ngga ada fasilitasnya seperti resep elektronik
								if($mybphid==7 || $mybphid==7.1 || $mybphid==8 || $mybphid==43)
								{
									$chkdisable = 'disabled="disabled"';
								}

								if($mybphid==10) // operasi
								{
									// untuk multiple paket, supaya combonya berulang
									$rsut->movefirst();
									$rsc->movefirst();
									$rsr->movefirst();
									$rsja->movefirst();
									
									$use_type = $rsut->GetMenu2('use_type['.$no.']', $use_type, true, false, 0, 'id="use_type['.$no.']" style="width:140px;"');
									$kelas = $rsc->GetMenu2('hcid['.$no.']', $default_hcid, true, false, 0, 'id="hcid['.$no.']" style="width:140px;"');
									$ruang = $rsr->GetMenu2('orrid['.$no.']', $orrid, true, false, 0, 'id="orrid['.$no.']" style="width:100px;"');
									$jenis_anas = $rsja->getMenu2('jenis_anas['.$no.']', $jenis_anas, true, false, 0, 'id="jenis_anas['.$no.']" style="width:300px;"');
									
									$data_tambahan = '	<tr id="ok1_'.$no.'" style="display:none">
															<td></td>
															<td>Berat Badan : 
																<input type="text" name="berat_badan['.$no.']" id="berat_badan['.$no.']" value="" style="width:60px;" /> Kg 
															</td>
															<td>Jenis Anastesi : '.$jenis_anas.'</td>
															<td>Kelas : '.$kelas.'</td>
															<td rowspan="2">Diagnosa</td>
															<td colspan="5" rowspan="2" style="vertical-align:top">
																<textarea name="diagnosa['.$no.']" id="diagnosa['.$no.']" readonly="readonly">'.$diagnosa_ok.'</textarea>
															</td>
														</tr>
														<tr id="ok2_'.$no.'" style="display:none">
															<td></td>
															<td>Tensi : 
																<input type="text" name="tensi['.$no.']" id="tensi['.$no.']" value="" style="width:60px;" />
															</td>
															<td>Ruang : '.$ruang.'</td>
															<td>Tipe Penggunaan : '.$use_type.'</td>
														</tr>
														<tr id="ok3_'.$no.'" style="display:none">
															<td></td>
															<td colspan="2">Surat Persetujuan Operasi : 
																<input type="radio" name="surat_ok['.$no.']" id="surat_ok['.$no.']" value="t" > Sudah ada
																<input type="radio" name="surat_ok['.$no.']" id="surat_ok['.$no.']" value="f" > Belum ada
															</td>
															<td colspan="7">Riwayat Penyakit : 
																<input type="text" name="riwayat['.$no.']" id="riwayat['.$no.']" value="" style="width:350px;" />
															</td>
														</tr>';
								}
								
								if($mybphid==16) // obat alkes
								{
									$resapt->movefirst();
									
									$cbruang = $resapt->getMenu2('kode_gk['.$no.']',$kode_gk,false,false,0,'class="textbox" id="kode_gk['.$no.']" onchange="'.$dis.'" style="width:200px;"');
			
									$kodesatuan = $base->dbgetone("SELECT kode_satuan FROM mst_barang WHERE mbid = ".$mydetail['item_id']);
									
									if($is_inpatient=='f')
									{
										$satuans = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'satuan_obat_resep_elektronik'");
										
										$o_satuan = '';
								
										if ( $satuans )
										{
											foreach (explode(',', $satuans) as $satuan) {
												$o_satuan .= '<option value="'.$satuan.'"> '.strtoupper($satuan).' </option>';
											}
										}
									}
									
									$brgsatuan = '<select name="satuan_dosis['.$no.']" id="satuan_dosis['.$no.']" style="width:90px;" >
													  <option value="'.$kodesatuan.'" >'.$kodesatuan.'</option> 
													  '.$o_satuan.'
													</select>';
									
									$acdcpc =  '<select name="waktu_minum_tambahan['.$no.']" id="waktu_minum_tambahan['.$no.']" style="width:60px;" >
												  <option></option> 
												  <option value="sebelum makan" >AC</option> 
												  <option value="sesudah makan" >DC</option> 
												  <option value="saat makan" >PC</option> 
												</select>';
									
									if($is_inpatient=='t')
										$frekuensi = '<input type="text" name="jumlah['.$no.']" id="jumlah['.$no.']" value="" style="width:35px;" />
														X
														<input type="text" name="dosis['.$no.']" id="dosis['.$no.']" value="" style="width:35px;" />';
									else
										$frekuensi = '<input type="text" name="signa_free['.$no.']" id="signa_free['.$no.']" value="" style="width:120px;" />';
								
									$data_tambahan = '	<tr id="obat1_'.$no.'" style="display:none">
															<td></td>
															<td colspan="9">
																Gudang : '.$cbruang.'
																&nbsp;&nbsp;&nbsp;
																Frekuensi : 
																<input type="hidden" name="kode_signa['.$no.']" id="kode_signa['.$no.']" />
																'.$frekuensi.'
																'.$brgsatuan.' 
																<input type="hidden" name="kode_satuan['.$no.']" id="kode_satuan['.$no.']" value="'.$kodesatuan.'" />
																&nbsp;&nbsp;&nbsp;
																Durasi : 
																<input type="text" name="durasi['.$no.']" id="durasi['.$no.']" value="" style="width:50px;" /> 
																&nbsp;&nbsp;&nbsp;
																Waktu Minum :  
																<input name="waktu_minum1['.$no.']" id="waktu_minum1['.$no.']" value="pagi" title="Pagi" type="checkbox"> Pa
																<input name="waktu_minum2['.$no.']" id="waktu_minum1['.$no.']" value="siang" title="Siang" type="checkbox"> Si
																<input name="waktu_minum3['.$no.']" id="waktu_minum1['.$no.']" value="sore" title="Siang" type="checkbox"> So
																<input name="waktu_minum4['.$no.']" id="waktu_minum4['.$no.']" value="malam" title="Malam" type="checkbox"> Ma
																<input name="waktu_minum5['.$no.']" id="waktu_minum5['.$no.']" value="ketika diperlukan" title="Ketika diperlukan" type="checkbox"> Prn
															</td>
														</tr>
														<tr id="obat2_'.$no.'" style="display:none">
															<td></td>
															<td colspan="9">
																AC / DC / PC : '.$acdcpc.'
																&nbsp;&nbsp;&nbsp;
																Instruksi Tambahan :
																<input type="text" name="instruksi['.$no.']" id="instruksi['.$no.']" value="" style="width:200px;" />
															</td>
														</tr>';
														
									$autoload .= " signaAuto(".$no."); ";
								}
							}
							elseif($from == 'kasir')
							{
								/*if($myppid!='' && $mydetail['ppid'] != '')
								{
									$jml_order = '<a href="?mod=kasir_paket_detail&cmd=keluarkan_dari_paket&bprid='.$mydetail['bprid'].'&bphid='.$mybphid.'&regpid='.$regpid.'" onclick="if(!confirm(\'Keluarkan dari Paket?\')) return false;"><img src="images/mark1.gif" border="0" width="16" heigth="16" title="keluarkan dari paket" /></a>';
								}*/
							}
							
							// auto calculate item masuk paket
							if($myppid !='' && $mydetail['bprid']!='')
								$check_item  = 'checked="checked"';
							else
								$check_item  = '';

							// untuk item2 yang dipaksa keluar
							$keluar_paket = 'f';
							if($mydetail['item_type'] == 2)
							{
								$check_item  = '';		
								$keluar_paket = 't';						
							}

							$rowclass = "";

							if($mydetail['ppid']!='')
							{
								$rowclass = "bg-color-green";
							}
							else
							{
								if($mydetail['item_type'] == 2 && $myppid != '')
									$rowclass = "bg-color-redLight";
							}

							$tplsubgroup->assignDynamic('rowdetail',array(
								'VNO'			=> $no++,

								'ROWCLASS'		=> $rowclass,

								'CHKDISABLE'	=> $chkdisable,
								'CHECKED'		=> $check_item,

								'VKELUARPAKET'	=> $keluar_paket,
								'VOLDPPID'		=> $mydetail['ppid'],

								'VTANGGAL' 		=> $tanggal,
								'VPPID'			=> $myppid,
								'VBPHID'		=> $mybphid,
								'VBPRID'		=> $mydetail['bprid'],
								'VDID'			=> $mydetail['did'],
								'VPTSID'		=> $mydetail['ptsid'],
								'VITEM_ID'		=> $mydetail['item_id'],
								'VKODE_BRG'		=> $mydetail['kode_brg'],
								'VITEMNAME' 	=> $mydetail['nama'],
								'DOKTER' 		=> $dokter,
								
								'VTOTAL'		=> $this->format_money($base,$total),
								'VQUOTA'		=> $this->format_money($base,$quota),
								'VSATQUOTA'		=> $satuan,
								'VPAKAI'		=> ($bill=='') ? 0 : $this->format_money($base,$bill),
								'VSISA'			=> $this->format_money($base,$sisa),
								'VORDER'		=> $jml_order,
								
								'DATATAMBAHAN'	=> $data_tambahan,
								
								'VSALES_RS'		=> $mydetail['sales_rs'],
								'VCOST_DR'		=> $mydetail['cost_dr'],
								'VCOST_JP'		=> $mydetail['cost_jp'],
								'VCOST_OTHER'	=> $mydetail['cost_other'],
								'VSALES_BAHP'	=> $mydetail['sales_bahp'],
							));
							$tplsubgroup->parseConcatDynamic('rowdetail');
						}
						
						$tplgroup->assignDynamic('rowsubgroup',array(
							'VHDRNAME' => $bphid_nama[$mybphid],
						));
						$tplgroup->parseConcatDynamic('rowsubgroup');
						$tpldetail->emptyparsedpage();
					}											
				
					$tpl->assignDynamic('rowgroup',array(
						'PACKAGECLASS'=> ($myppid=='') ? 'class="bg-color-yellow"' : 'class="bg-color-blueLight"',
						'PACKAGENAME' => $paket_nama[$myppid],
					));	
					$tpl->parseConcatDynamic('rowgroup');
					$tplsubgroup->emptyparsedpage();
				}
				else
				{
					$tplsubgroup->assignDynamic('rowdetail',array(
						'VNO'     => $no++,
						'CHKDISABLE'	=> 'disabled="disabled"',
						'CHECKED'   => '',
						'VPPID'			=> '',
						'VTANGGAL' 		=> '',

						'VKELUARPAKET'	=> '',
						'VOLDPPID'		=> '',
						'VPPID'			=> '',
						'VBPHID'		=> '',
						'VBPRID'		=> '',
						'VDID'			=> '',
						'VPTSID'		=> '',
						'VITEM_ID'		=> '',
						'VKODE_BRG'		=> '',

						'VITEMNAME' 	=> '',
						'DOKTER' 		=> '',
						'VTOTAL'		=> '',
						'VQUOTA'		=> '',
						'VSATQUOTA'		=> '',
						'VPAKAI'		=> '',
						'VSISA'			=> '',
						'VORDER'		=> '',
						'DATATAMBAHAN'	=> '',
					));
					$tplsubgroup->parseConcatDynamic('rowdetail');
									
					$tplgroup->assignDynamic('rowsubgroup',array(
						'VHDRNAME' => '',
					));
					$tplgroup->parseConcatDynamic('rowsubgroup');
					$tpldetail->emptyparsedpage();
					
					$tpl->assignDynamic('rowgroup',array(
						'PACKAGECLASS'=> ($myppid=='') ? 'class="bg-color-yellow"' : 'class="bg-color-blueLight"',
						'PACKAGENAME' => $paket_nama[$myppid],
					));	
					$tpl->parseConcatDynamic('rowgroup');
					$tplsubgroup->emptyparsedpage();
				}
			}
			
		}
		else // kalau data kosong
		{				
			$tplsubgroup->assignDynamic('rowdetail',array(
				'VNO'     => $no++,
				'CHKDISABLE'	=> 'disabled="disabled"',
				'CHECKED'   => '',
				'VPPID'			=> '',
				'VTANGGAL' 		=> '',

				'VKELUARPAKET'	=> '',
				'VOLDPPID'		=> '',
				'VPPID'			=> '',
				'VBPHID'		=> '',
				'VBPRID'		=> '',
				'VDID'			=> '',
				'VPTSID'		=> '',
				'VITEM_ID'		=> '',
				'VKODE_BRG'		=> '',
								
				'VITEMNAME' 	=> '',
				'DOKTER' 		=> '',
				'VTOTAL'		=> '',
				'VQUOTA'		=> '',
				'VSATQUOTA'		=> '',
				'VPAKAI'		=> '',
				'VSISA'			=> '',
				'VORDER'		=> '',
				'DATATAMBAHAN'	=> '',
			));
			$tplsubgroup->parseConcatDynamic('rowdetail');
							
			$tplgroup->assignDynamic('rowsubgroup',array(
				'VHDRNAME' => '',
			));
			$tplgroup->parseConcatDynamic('rowsubgroup');
			$tpldetail->emptyparsedpage();
			
			$tpl->assignDynamic('rowgroup',array(
				'PACKAGECLASS'=> '',
				'PACKAGENAME' => '',
			));	
			$tpl->parseConcatDynamic('rowgroup');
			$tplsubgroup->emptyparsedpage();
		}
		
		$sql_paket = "SELECT b.paket_nama, a.ppid FROM paket_pasien a, paket_rawat b
						WHERE a.prid = b.prid AND a.regpid = ".$regpid;
		$rs_paket = $base->dbquery($sql_paket);
		$cmbmasukpaket = $rs_paket->getMenu2('masuk_ppid', '', true, false, 0, 'id="masuk_ppid" style="width:200px;"');
		
		$tpl->assign(array(
			'VTOTROW'			=> $no,
			'VFROM'				=> $from,
			'DISPBTNSIMPAN'		=> ($from=='order') ? 'display:none' : '',
			'REGPID'			=> $regpid,
			'SID'				=> MYSID,
			'DISPMASUKKANPAKET'	=> ($from=='kasir' && !empty($mydata[''])) ? '': 'style="display:none;"', // kalau dari kasir dan item luar paket ada isi nya
			'CMBMASUKPAKET'		=> $cmbmasukpaket,
			'AUTOLOAD'			=> $autoload,
		));
		
		$this->tpl = $tpl;
    } /*}}}*/
		
	function _get_dr_by_bphid($base, $mybphid, $mybase_id) /*{{{*/
	{		
        //$base->db->debug=true; echo "<br>bphid=".$mybphid;
        if($mybphid==4)
          $sql_filter = " AND empid IN (SELECT empid FROM doctor_dept WHERE did = 15) ";
        elseif($mybphid==5)
          $sql_filter = " AND empid IN (SELECT empid FROM doctor_dept WHERE did = 16) ";
        elseif($mybphid==8)
          $sql_filter = " AND pid IN (SELECT pid FROM person WHERE ptvid = ".$mybase_id.") ";
        elseif($mybphid==10.2)
          $sql_filter = " AND empid IN (SELECT empid FROM doctor_dept WHERE did = 10) ";
        elseif($mybphid==11)
          $sql_filter = " AND empid IN (SELECT empid FROM doctor_dept WHERE did = 66) ";
        elseif($mybphid=='14.1')
        {
          $sql_filter = " AND empid IN (SELECT empid FROM doctor_dept WHERE did = 66) ";
          $otherdocttid = $base->dbgetone("select b.ttid from list_dokter a, person b where a.pid = b.pid ".$sql_filter." Order by nama");
        }
        elseif($mybphid=='14.2')
        {
          $sql_filter = " AND empid IN (SELECT empid FROM doctor_dept WHERE did = 10) ";
          $otherdocttid = $base->dbgetone("select b.ttid from list_dokter a, person b where a.pid = b.pid ".$sql_filter." Order by nama");
        }
        else
          $sql_filter = "";
		  
			  $sql_cb = "select nama,pid from list_dokter where 1=1 ".$sql_filter." order by nama";
				$rs_cb = $base->dbquery($sql_cb);  
		
		return $rs_cb;	
    } /*}}}*/
		
	function sub_keluarkan_dari_paket($base) /*{{{*/
	{	
		$regpid		= $this->get_var('regpid');
		$bprid		= $this->get_var('bprid');
		$bphid 		= $this->get_var('bphid');

		if($bphid==24) // untuk biaya adm inap di hapus aja
			$sqlu = "DELETE FROM bill_patient_row WHERE bprid = ".$bprid;
		else
			$sqlu = "UPDATE bill_patient_row 
						SET amount=coalesce(cost_dr_orig,0) + coalesce(cost_jp_orig,0) + coalesce(cost_other_orig,0) + coalesce(sales_rs_orig,0),
						    potongan = 0,
							discount = 0,
							bill_type = 'n',
							cost_dr=cost_dr_orig, 
							cost_jp = cost_jp_orig,
							cost_other=cost_other_orig,
							sales_rs=sales_rs_orig,
							jml_masuk_paket = NULL,
							harga_masuk_paket = NULL,
							is_fix = 0,
							sales_paket = 0,
							coaid_paket_sales = NULL,
							coaid_paket_cost = NULL,
							is_paket='f',
							ppid=NULL,
							item_type=2
						WHERE regpid=".$regpid." AND bprid=".$bprid."";

		$ok = $base->dbquery($sqlu);

		if($ok)
			$error_msg = 'Item sudah dikeluarkan dari paket.';
		else
			$error_msg = 'Item GAGAL dikeluarkan dari paket.';

		die("<script>alert('".$error_msg."');window.location.replace('?mod=kasir_paket_detail&cmd=patient_package&from=kasir&regpid=".$regpid."&".MYSID."');window.opener.location.reload();</script>");
    } /*}}}*/

	function sub_patient_package_act($base) /*{{{*/
	{	
		//if($this->S['userdata']->pid==1) $base->db->debug = true;
		
		$from		= $this->get_var('from');
		$regpid		= $this->get_var('regpid');
		$tot_row	= $this->get_var('tot_row');
		
		$masuk_ppid = $this->get_var('masuk_ppid');
		
		$chk			= $this->get_var('chk');
		$keluar_paket 	= $this->get_var('keluar_paket');
		$ppid			= $this->get_var('ppid');
		$bphid			= $this->get_var('bphid');
		$bprid			= $this->get_var('bprid');
		$ptsid			= $this->get_var('ptsid');
		$item_id		= $this->get_var('item_id');
		$item_name		= $this->get_var('item_name');			
		
		$tgl_order	= $this->get_var('tgl_order');	
		$jam_order	= $this->get_var('jam_order');	
		
		$doctor_id	= $this->get_var('doctor_id');
		$jml_order	= $this->get_var('jml_order');	
		
		$sales_rs	= $this->get_var('sales_rs');
		$cost_dr	= $this->get_var('cost_dr');	
		$cost_jp	= $this->get_var('cost_jp');	
		$cost_other	= $this->get_var('cost_other');	
		$sales_bahp	= $this->get_var('sales_bahp');	

		if($from=='order')
			die('UNKNOW PROCESS');
		
		$this->myprint_r($_POST);
		
		// data reg
		$sql = "SELECT a.*, COALESCE(b.fgid,1) as fgid, c.dept_code, (d.name_real||' '||coalesce(d.name_marga,'')) as nama_pasien
				FROM regpatient a
					LEFT JOIN insurance_firm b ON a.ifirm_id = b.ifirm_id
					LEFT JOIN department c ON c.did = a.current_dept_nr
					LEFT JOIN person d ON a.pid = d.pid
				WHERE a.regpid = ".$regpid;
		$rs_reg = $base->dbquery($sql);
		
		$pid			= $rs_reg->fields['pid'];
		$noreg_new		= $rs_reg->fields['no_reg'];
		$is_inpatient	= $rs_reg->fields['is_inpatient'];
		$nama_pasien	= $rs_reg->fields['nama_pasien'];
		$ifirm_id		= $rs_reg->fields['ifirm_id'];
		$fgid			= $rs_reg->fields['fgid'];
		$patient_doc	= $rs_reg->fields['doctor_id'];
		$is_odc 		= ($rs_reg->fields['dept_code']=='odc') ? 't' : 'f';
		$did 			= $rs_reg->fields['current_dept_nr'];
		
		// data diagnosa
		$sqicd10 = "SELECT b.nama, b.kode, a.is_utama
				  FROM patient_icd a, icd10 b
				  WHERE b.icdid = a.icdid AND a.regpid = ".$regpid;
		$rsicd10 = $base->dbQuery($sqicd10);
		
		$mulai_icd = $br_icd = $diagnosa = '';
		while (!$rsicd10->EOF)
		{
			if ($mulai_icd) $br_icd = "\n";
			
			$is_utama = $rsicd10->fields['is_utama'] == 't' ? 'Utama' : 'Tambahan';
			$diagnosa .= $br_icd.$is_utama.' : '.$rsicd10->fields['kode'].' '.$rsicd10->fields['nama'];
			$mulai_icd = true;
			
			$rsicd10->MoveNext();
		}
		
		$did_hemo = $base->dbGetOne("SELECT did FROM department WHERE dept_code='hemodialisa'");
		$did_rehab = $base->dbGetOne("SELECT did FROM department WHERE dept_code='rehab'");
		
		$nama_user = $base->dbGetOne("SELECT name_real from person where pid='".$_SESSION['userdata']->pid."'");
		
		// data tambahan ok
		$jenis_anas		= $this->get_var('jenis_anas');
		$okhcid			= $this->get_var('hcid');
		$okdiagnosa		= $this->get_var('diagnosa');
		$orrid			= $this->get_var('orrid');
		$berat_badan	= $this->get_var('berat_badan');
		$tensi			= $this->get_var('tensi');	
		$use_type		= $this->get_var('use_type');
		$surat_ok		= $this->get_var('surat_ok');
		$riwayat		= $this->get_var('riwayat');	
			
		// data tambahan obat alkes
		$kode_gk		= $this->get_var('kode_gk');
		$kode_signa		= $this->get_var('kode_signa');
		$jumlah			= $this->get_var('jumlah');
		$dosis			= $this->get_var('dosis');
		$signa_free		= $this->get_var('signa_free');
		$satuan_dosis	= $this->get_var('satuan_dosis');
		$kode_satuan	= $this->get_var('kode_satuan');
		$durasi			= $this->get_var('durasi');
		$waktu_minum1	= $this->get_var('waktu_minum1');
		$waktu_minum2	= $this->get_var('waktu_minum2');
		$waktu_minum3	= $this->get_var('waktu_minum3');
		$waktu_minum4	= $this->get_var('waktu_minum4');
		$waktu_minum5	= $this->get_var('waktu_minum5');
		$waktu_minum_tambahan	= $this->get_var('waktu_minum_tambahan');
		$instruksi			= $this->get_var('instruksi');
		
		$obat_alkes  = array();
				
		// insert data		
		$base->db->beginTrans();
		
		$ok = true;	
		$bill_id = '';
		$no_urut_lab = 1;

		$spt = "SELECT * FROM bill_patient_row WHERE 1=2";
		$rs_bpr = $base->dbquery($spt);	
		
		if(!empty($chk))
		{
			foreach($chk as $idx => $row)
			{
				//echo '['.$row.'] ppid:'.$ppid[$row].' || bphid:'.$bphid[$row].' || ptsid:'.$ptsid[$row].' || item_id:'.$item_id[$row].' || tgl_order:'.$tgl_order[$row];
				//echo ' || doctor_id:'.$doctor_id[$row].' || item_name:'.$item_name[$row].' || jml_order:'.$jml_order[$row].'<br>';			
				//var_dump($row);
				$update_bpr_paket = false;
				
				if($from=='pasien')
				{
					$tgl_order[$row]	= $tgl_order[$row].' '.$jam_order[$row].':00';
			
					$hcid			= $base->dbgetone("SELECT COALESCE(hcid, 0) FROM paket_pasien WHERE ppid = ".$ppid[$row]);
					$periode_date	= $this->_get_tanggal_periode_tarif($base,$regpid,$tgl_order[$row]);			
					//echo $periode_date.'<br>';
					$sqd = "select COALESCE(ttid,1) from person where pid=".$doctor_id[$row];
					$ttid = $base->dbGetOne($sqd);

					$sales_rs[$row]   = $sales_rs[$row] * $jml_order[$row]; 
					$cost_dr[$row]    = $cost_dr[$row] * $jml_order[$row];
					$cost_jp[$row]    = $cost_jp[$row] * $jml_order[$row];
					$cost_other[$row]   = $cost_other[$row] * $jml_order[$row];
					$sales_bahp[$row]   = $sales_bahp[$row] * $jml_order[$row];
					   			
					$rec = array();				
						
					// administrasi
					if($bphid[$row]==1)
					{
						// FT-236555-TC98243-Ticket_Tarif_-_Automasi_admin_dan_konsul_didalam_Paket[AI] START
						// cek dulu apakah baris administrasi ini sudah ada (misal dari auto charge registrasi),
						// supaya tidak membuat baris baru yang bikin dobel - cukup update baris yang sudah ada
						$bprid_existing_admin = $base->dbgetone("SELECT bprid FROM bill_patient_row
							WHERE regpid = ".$regpid." AND bphid = 1 AND bill_id = ".$item_id[$row]." AND
									COALESCE(is_paket,false) IS NOT TRUE
							ORDER BY bprid LIMIT 1");

						if($bprid_existing_admin > 0)
						{
							$bprid[$row] = $bprid_existing_admin;
							$bill_id = $item_id[$row];
							$update_bpr_paket = true;
						}
						else
						{
						// FT-236555-TC98243-Ticket_Tarif_-_Automasi_admin_dan_konsul_didalam_Paket[AI] END
						$sql_tarif = "SELECT * 
									FROM tarif_statis a, tarif_statis_group b 
									WHERE a.tsid = b.tsid AND a.tsid = ".$item_id[$row]." AND b.fgid = ".$fgid." AND 
											periode_start <= '".$periode_date."' AND is_active ='t' AND tarif > 0
									ORDER BY periode_start DESC 
									LIMIT 1";
						$rs_tarif = $base->dbquery($sql_tarif);	
						
						if($rs_tarif->fields['tarif'] > 0)
						{
							$rec['regpid']			= $regpid;
							$rec['bphid']			= 1;
							$rec['bill_id']			= $item_id[$row];
							$rec['input_date']		= $tgl_order[$row];
							$rec['coaid']			= $rs_tarif->fields['coaid'];
							$rec['title']			= '';
							$rec['description'] 	= $rs_tarif->fields['tsname'];    
							$rec['numcount']		= $jml_order[$row];     
							$rec['amount']			= 0;
							$rec['real_amount'] 	= $rs_tarif->fields['tarif'];
							$rec['skb_amount'] 		= 0;								  
							$rec['bill_type']		= 'n';
							$rec['modify_id']		= $this->S['userdata']->pid;
							$rec['create_id']		= $this->S['userdata']->pid;
							$rec['base_id']			= $item_id[$row];
							$rec['ppid']			= $ppid[$row];
							$rec['is_paket']		= 't';
							$rec['periode_id']		= $rs_tarif->fields['periode_id'];
	                        $rec['ifirm_id']		= $ifirm_id;
							$rec['sales_rs']		= 0;
							$rec['sales_rs_orig']	= $rs_tarif->fields['tarif'];
							$rec['sales_paket']		= $sales_rs[$row];	
							$rec['cost_dr'] 		= $cost_dr[$row];
							$rec['cost_jp'] 		= $cost_jp[$row];
							$rec['cost_other'] 		= $cost_other[$row];
							$rec['sales_bahp'] 		= $sales_bahp[$row];
							
							$sqli = $base->db->getInsertSQL($rs_bpr,$rec); 
							
							$ok = $base->dbquery($sqli);
						}
						
						// update bill_patient_row menjadi paket
						$update_bpr_paket = false;
						// FT-236555-TC98243-Ticket_Tarif_-_Automasi_admin_dan_konsul_didalam_Paket[AI] START
						}
						// FT-236555-TC98243-Ticket_Tarif_-_Automasi_admin_dan_konsul_didalam_Paket[AI] END
					}
					// end - administrasi
									
					// peralatan
					if($bphid[$row]==2)
					{
						// cek tarif 
						$etid = $base->dbgetone("SELECT etid 
												FROM equipment_tarif 
												WHERE eqid = ".$item_id[$row]." AND hcid = ".$hcid." AND fgid = ".$fgid." AND 
														periode_start <= '".$periode_date."' AND is_active ='t' AND tarif_khusus > 0
												ORDER BY periode_start DESC 
												LIMIT 1");
												
						// kalau kosong cek tarif standard
						if($etid=='')
						{
							$etid = $base->dbgetone("SELECT etid 
													FROM equipment_tarif 
													WHERE eqid = ".$item_id[$row]." AND hcid = ".$hcid." AND fgid = 1 AND 
															periode_start <= '".$periode_date."' AND is_active ='t' AND tarif_khusus > 0
													ORDER BY periode_start DESC 
													LIMIT 1");
						}
						
						// kalau masih kosong, batal input
						if($etid=='')
						{
							$base->db->rollBackTrans();
							die("<script>
									alert('".$base->getLang('Belum ada tarif.')." ".$item_name[$row]."');
									window.location.replace('?mod=kasir_paket_detail&cmd=patient_package&regpid=".$regpid."&".MYSID."');
								</script>");
						}
										
						$newpaid = $base->dbGetOne("select nextval('patient_alat_paid_seq')");
						
						$rec['paid']		= $newpaid;
						$rec['regpid']		= $regpid;
						$rec['doctor_id']	= $doctor_id[$row];
						$rec['tgl_pakai']	= $tgl_order[$row];
						$rec['eqid']		= $item_id[$row];
						$rec['etid']		= $etid;
						$rec['numcount']	= $jml_order[$row];
						$rec['modify_id']	= $this->S['userdata']->pid;
						$rec['create_id']	= $this->S['userdata']->pid;
						$rec['is_tambahan_kasir'] = 'f';
						$rec['ppid']			= $ppid[$row];
							  
						$spt = "SELECT * FROM patient_alat WHERE 1=2";
						$rpt = $base->dbquery($spt);
						$sql = $base->db->getInsertSQL($rpt,$rec);
						$ok = $base->dbquery($sql);
						
						// update bill_patient_row menjadi paket
						$update_bpr_paket = true;
						$bill_id = $newpaid;
					}
					// end - peralatan
					
					// tindakan
					if($bphid[$row]==3)
					{ 										
						$did = $base->dbgetone("SELECT did FROM poly_tdk_sub WHERE ptsid = ".$ptsid[$row]);

						// FT-236555-TC98243-Ticket_Tarif_-_Automasi_admin_dan_konsul_didalam_Paket[AI] START
						// cek dulu apakah tindakan ini sudah ada & belum masuk paket (misal dari auto charge registrasi),
						// supaya tidak membuat baris baru yang bikin dobel - cukup update baris yang sudah ada
						$ptid_existing = $base->dbgetone("SELECT t.ptid
							FROM patient_tindakan t
								JOIN bill_patient_row b ON b.bphid = 3 AND b.bill_id = t.ptid
							WHERE t.regpid = ".$regpid." AND t.ptiid = ".$item_id[$row]." AND
									t.doctor_id = ".$doctor_id[$row]." AND
									COALESCE(b.is_paket,false) IS NOT TRUE
							ORDER BY t.ptid LIMIT 1");

						if($ptid_existing > 0)
						{
							$bill_id = $ptid_existing;
							$update_bpr_paket = true;
						}
						else
						{
						// FT-236555-TC98243-Ticket_Tarif_-_Automasi_admin_dan_konsul_didalam_Paket[AI] END
						$sqh = "select pttid 
								from poly_tdk_tarif 
								where hcid=".$hcid." AND ptiid=".$item_id[$row]." AND fgid=".$fgid." and ttid=".$ttid." AND
										periode_start <= '".$periode_date."' AND tarif_tdk > 0 AND is_active = 't'
	        					ORDER BY periode_start DESC LIMIT 1";
						$vpttid = $base->dbGetOne($sqh);    
						
						// kalau kosong cek tarif standard
						if($vpttid=='')
						{
							$sqh = "select pttid 
									from poly_tdk_tarif 
									where hcid=".$hcid." AND ptiid=".$item_id[$row]." AND fgid= 1 and ttid=".$ttid." AND
											periode_start <= '".$periode_date."' AND tarif_tdk > 0 AND is_active = 't'
									ORDER BY periode_start DESC LIMIT 1";
							$vpttid = $base->dbGetOne($sqh);    
						}
						
						// kalau masih kosong, batal input
						if($vpttid=='')
						{
							$base->db->rollBackTrans();
							die("<script>alert('".$base->getLang('Belum ada tarif.')." ".$item_name[$row]."');window.close();</script>");					
						}
							
						$newptid = $base->dbGetOne("select nextval('patient_tindakan_ptid_seq')");
						
						$rec['ptid']			= $newptid;
						$rec['jumlah']			= $jml_order[$row];      
						$rec['regpid']			= $regpid;
						$rec['doctor_id']		= $doctor_id[$row];
						$rec['tgl_tindakan']	= $tgl_order[$row];
						$rec['ptiid']			= $item_id[$row];
						$rec['status'] 			= 'null';
						$rec['modify_id'] 		= $this->S['userdata']->pid;
						$rec['create_id'] 		= $this->S['userdata']->pid;
						$rec['pttid'] 			= $vpttid;
						$rec['is_tambahan_kasir'] = 't';
						$rec['did'] 			= $did;
						$rec['ppid']			= $ppid[$row];

						
						//tambahan jika oncall
						$regsql = "SELECT is_phone_call 
									FROM regpatient WHERE regpid=".$regpid;
						$regres = $base->dbQuery($regsql);
						$oncall   = $regres->fields['is_phone_call'];
						if($oncall=='t'){
						  $oncall_persen = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'oncall_konsul_percen'");
						  if($oncall_persen=='') $oncall_persen = 0;
						  $rec['is_oncall']      = 't';
						  $rec['persentase_penambah_tarif'] = $oncall_persen;
						}
						
						$spt = "SELECT * FROM patient_tindakan WHERE 1=2";
						$rpt = $base->dbquery($spt);
						$sql = $base->db->getInsertSQL($rpt,$rec);  
						$ok = $base->dbquery($sql);

						if ($ok)
						{
							$is_rad = $base->dbGetOne("SELECT is_rad FROM poly_tdk_list WHERE ptiid = ".$item_id[$row]);

							if ($is_rad == 't')
							{
								$tgl_o       = date('Y-m-d H:i:s');
								$vrom        = $base->dbGetOne("SELECT NEXTVAL('radiologi_order_mst_romid_seq')");
								$tdkname_rad = $base->dbGetOne("SELECT tdkname FROM poly_tdk_list WHERE ptiid = ".$item_id[$row]);
								$doc_id_rad  = !empty($doctor_id[$row]) ? intval($doctor_id[$row]) : 'NULL';

								$sql_rad = "INSERT INTO radiologi_order_mst
												(romid, tgl_order, regpid, diag_klinik, tester_id, perujuk_id, no_photo, notes, source)
											VALUES
												({$vrom}, '{$tgl_o}', {$regpid}, '{$diagnosa}', {$doc_id_rad}, {$doc_id_rad},
												{$newptid}, '{$tdkname_rad}', 'tindakan')";
								$ok = $base->dbquery($sql_rad);
							}
						}
						
						// update bill_patient_row menjadi paket
						$update_bpr_paket = true;
						$bill_id = $newptid;
						// FT-236555-TC98243-Ticket_Tarif_-_Automasi_admin_dan_konsul_didalam_Paket[AI] START
						}
						// FT-236555-TC98243-Ticket_Tarif_-_Automasi_admin_dan_konsul_didalam_Paket[AI] END
					}
					// end - tindakan
					
					// laboratory
					if($bphid[$row]==4 || $bphid[$row]==4.1)
					{
						$newlocid = $base->dbGetOne("select nextval('laboratory_order_chem_locid_seq')");
					  
						//insert into laboratory_order_chem
						$rec['locid']		= $newlocid;
						$rec['regpid']		= $regpid;
						$rec['lpid']		= $item_id[$row];
						$rec['hcid']		= $hcid;
						$rec['modify_id']	= $this->S['userdata']->pid;
						$rec['create_id']	= $this->S['userdata']->pid;
						$rec['order_date']	= $tgl_order[$row];   
						$rec['tester_id']	= $doctor_id[$row];   
						$rec['doctor_id']	= $patient_doc; 

						if($bphid[$row] == 4.1){
							$rec['is_pa'] = 't';
						}else{
							$rec['is_pa'] = 'f';
						}

						$sql = "select * from laboratory_order_chem where 1=2";
						$rs  = $base->dbquery($sql);
						$sql = $base->db->getInsertSql($rs,$rec);
						$ok = $base->dbquery($sql);
						
						//insert into laboratory_order_chem_detail
						$tipe_hasil = $base->dbgetone("SELECT tipe_hasil FROM laboratory_param WHERE lpid = ".$item_id[$row]);
						$nreff = explode('::',$this->_get_nilai_normal2($base,$regpid,$item_id[$row],$tipe_hasil,''));
						$nilai_normal = $nreff[2];		
						
						for( $qty = 1; $qty <= $jml_order[$row]; $qty++ )
						{
							// kepala
							$rec_det = array();
							$rec_det['locid']			= $newlocid;
							$rec_det['lpid']			= $item_id[$row];
							$rec_det['modify_id']		= $this->S['userdata']->pid;
							$rec_det['create_id']		= $this->S['userdata']->pid;
							$rec_det['harga_rujukan']	= 0;
							$rec_det['is_cito']			= 'f';
							$rec_det['is_bill']			= 't';
							$rec_det['id_parent']		= 1;
							$rec_det['no_urut']		= $no_urut_lab;
							$rec_det['ppid']			= $ppid[$row];
							
							$sql = "select * from laboratory_order_chem_detail where 1=2";
							$rs  = $base->dbquery($sql);
							$sql = $base->db->getInsertSql($rs,$rec_det);
							$ok = $base->dbquery($sql);		
							
							// cek anaknya (1)
							$rs_anak_lab1 = $base->dbquery("SELECT * FROM laboratory_param_detail a, laboratory_param b
											WHERE a.lpid = b.lpid AND a.lpid_parent = ".$item_id[$row]." ORDER BY lpid_urut");  
							while(!$rs_anak_lab1->EOF)
							{
								$nreff = explode('::',$this->_get_nilai_normal2($base,$regpid,$rs_anak_lab1->fields['lpid'],$rs_anak_lab1->fields['tipe_hasil'],''));
								$nilai_normal 		= $nreff[2];
								$sub_note_nnormal	= $nreff[4];
								  
								$rec_det = array();
								$rec_det['locid']			= $newlocid;
								$rec_det['lpid_parent']		= $item_id[$row];
								$rec_det['lpid']			= $rs_anak_lab1->fields['lpid'];
								$rec_det['modify_id']		= $this->S['userdata']->pid;
								$rec_det['create_id']		= $this->S['userdata']->pid;
								$rec_det['harga_rujukan']	= 0;
								$rec_det['is_cito']			= 'f';
								$rec_det['is_bill']			= 'f';
								$rec_det['subdata']			= '';
								$rec_det['nnormal']			= $nilai_normal;
								$rec_det['note_nnormal']	= $sub_note_nnormal;
								$rec_det['nnormal_sub']		= '';
								$rec_det['no_urut']			= $no_urut_lab;
								$rec_det['lgdid']			= NULL;
								$rec_det['id_parent']		= 2;
								$rec_det['ppid']			= $ppid[$row];
								
								$sql = "select * from laboratory_order_chem_detail where 1=2";
								$rs  = $base->dbquery($sql);
								$sql = $base->db->getInsertSql($rs,$rec_det);
								$ok = $base->dbquery($sql);	
							  
								// cek anaknya lagi (2)
								$rs_anak_lab2 = $base->dbquery("SELECT * FROM laboratory_param_detail a, laboratory_param b
																WHERE a.lpid = b.lpid AND a.lpid_parent = ".$rs_anak_lab1->fields['lpid']." ORDER BY lpid_urut"); 
								while(!$rs_anak_lab2->EOF)
								{
									$nreff = explode('::',$this->_get_nilai_normal2($base,$regpid,$rs_anak_lab2->fields['lpid'],$rs_anak_lab2->fields['tipe_hasil'],''));
									$nilai_normal 		= $nreff[2];
									$sub_note_nnormal	= $nreff[4];
									
									$rec_det = array();
									$rec_det['locid']			= $newlocid;
									$rec_det['lpid_parent']		= $item_id[$row];
									$rec_det['lpid']			= $rs_anak_lab2->fields['lpid'];
									$rec_det['modify_id']		= $this->S['userdata']->pid;
									$rec_det['create_id']		= $this->S['userdata']->pid;
									$rec_det['harga_rujukan']	= 0;
									$rec_det['is_cito']			= 'f';
									$rec_det['is_bill']			= 'f';
									$rec_det['subdata']			= '';
									$rec_det['nnormal']			= $nilai_normal;
									$rec_det['note_nnormal']	= $sub_note_nnormal;
									$rec_det['nnormal_sub']		= '';
									$rec_det['no_urut']			= $no_urut_lab;
									$rec_det['lgdid']			= NULL;
									$rec_det['id_parent']		= 3;
									$rec_det['ppid']			= $ppid[$row];
									
									$sql = "select * from laboratory_order_chem_detail where 1=2";
									$rs  = $base->dbquery($sql);
									$sql = $base->db->getInsertSql($rs,$rec_det);
									$ok = $base->dbquery($sql);	
																
									// cek anaknya lagi (3)
									$rs_anak_lab3 = $base->dbquery("SELECT * FROM laboratory_param_detail a, laboratory_param b
																	WHERE a.lpid = b.lpid AND a.lpid_parent = ".$rs_anak_lab2->fields['lpid']." ORDER BY lpid_urut"); 
									while(!$rs_anak_lab3->EOF)
									{
										$nreff = explode('::',$this->_get_nilai_normal2($base,$regpid,$rs_anak_lab3->fields['lpid'],$rs_anak_lab3->fields['tipe_hasil'],''));
										$nilai_normal 		= $nreff[2];
										$sub_note_nnormal	= $nreff[4];
										
										$rec_det = array();
										$rec_det['locid']			= $newlocid;
										$rec_det['lpid_parent']		= $item_id[$row];
										$rec_det['lpid']			= $rs_anak_lab3->fields['lpid'];
										$rec_det['modify_id']		= $this->S['userdata']->pid;
										$rec_det['create_id']		= $this->S['userdata']->pid;
										$rec_det['harga_rujukan']	= 0;
										$rec_det['is_cito']			= 'f';
										$rec_det['is_bill']			= 'f';
										$rec_det['subdata']			= '';
										$rec_det['nnormal']			= $nilai_normal;
										$rec_det['note_nnormal']	= $sub_note_nnormal;
										$rec_det['nnormal_sub']		= '';
										$rec_det['no_urut']			= $no_urut_lab;
										$rec_det['lgdid']			= NULL;
										$rec_det['id_parent']		= 4;
										$rec_det['ppid']			= $ppid[$row];
										
										$sql = "select * from laboratory_order_chem_detail where 1=2";
										$rs  = $base->dbquery($sql);
										$sql = $base->db->getInsertSql($rs,$rec_det);
										$ok = $base->dbquery($sql);	
										
										$rs_anak_lab3->movenext();
									}
									// cek anaknya lagi (3) end
									
									$rs_anak_lab2->movenext();
								}
								// cek anaknya lagi (2) end
								
								$rs_anak_lab1->movenext();
							}
							// cek anaknya (1) end
						}

						$no_urut_lab++;
						// update bill_patient_row menjadi paket
						// umum auto confirm , jaminan manual konfirm
						if($ifirm_id=='')
						{
							$sql_confirm = "UPDATE laboratory_order_chem 
											SET is_valid = 't',
												confirmation_time = now()
											WHERE locid = ".$newlocid;
							$ok = $base->dbquery($sql_confirm);	

							$bill_id = $newlocid;
							$update_bpr_paket = true;
						}
						else
						{
							$update_bpr_paket = false;
						}
					}
					// end - lab
					
					// radiologi
					if($bphid[$row]==5)
					{
						$newromid = $base->dbGetOne("select nextval('radiologi_order_mst_romid_seq')");
						
						// kepala				
						//insert into radiologi order mst
						$rec['romid']			= $newromid;
						$rec['regpid']			= $regpid;
						$rec['tgl_order']		= $tgl_order[$row];
						$rec['tester_id']		= $doctor_id[$row];   
						$rec['perujuk_id']		= $patient_doc; 
						$rec['diag_klinik']		= $diagnosa;
						$rec['no_photo']		= $newromid;
						  
						$sql = "select * from radiologi_order_mst where 1=2";
						$rs  = $base->dbquery($sql);
						$sql = $base->db->getInsertSql($rs,$rec);
						$ok = $base->dbquery($sql);
						
						for( $qty = 1; $qty <= $jml_order[$row]; $qty++ )
						{
							// detail
							//insert into radiologi order
							$rec_det = array();
							$rec_det['romid']			= $newromid;
							$rec_det['regpid']			= $regpid;
							$rec_det['tgl_order']		= $tgl_order[$row];					     
							$rec_det['hcid']			= $hcid;				     
							$rec_det['rsid']			= $item_id[$row];
							$rec_det['modify_id']		= $this->S['userdata']->pid;
							$rec_det['create_id']		= $this->S['userdata']->pid;
							$rec_det['tester_id']		= $doctor_id[$row];
							$rec_det['tarif']			= 0; 
							$rec_det['is_billed']		= 'f';
							$rec_det['ppid']			= $ppid[$row];
							  
							$sql = "select * from radiologi_order where 1=2";
							$rs  = $base->dbquery($sql);
							$sql = $base->db->getInsertSql($rs,$rec_det);
							$ok = $base->dbquery($sql);
						}
						
						// update bill_patient_row menjadi paket
						// umum auto confirm , jaminan manual konfirm
						if($ifirm_id=='')
						{
							$sql_confirm = "UPDATE radiologi_order_mst 
											SET is_valid = 't',
												confirmation_time = now()
											WHERE romid = ".$newromid;
							$ok = $base->dbquery($sql_confirm);	

							$bill_id = $newromid;
							$update_bpr_paket = true;
						}
						else
						{
							$update_bpr_paket = false;
						}		
					}
					// end - radiologi

					// radio_therapy
					if($bphid[$row]==53)
					{
						$newromid = $base->dbGetOne("select nextval('radio_therapy_order_mst_rtomid_seq')");
						
						// kepala				
						//insert into radio_therapy order mst
						$rec['rtomid']			= $newromid;
						$rec['regpid']			= $regpid;
						$rec['tgl_order']		= $tgl_order[$row];
						$rec['tester_id']		= $doctor_id[$row];   
						$rec['perujuk_id']		= $patient_doc; 
						$rec['diag_klinik']		= $diagnosa;
						$rec['no_photo']		= $newromid;
						  
						$sql = "select * from radio_therapy_order_mst where 1=2";
						$rs  = $base->dbquery($sql);
						$sql = $base->db->getInsertSql($rs,$rec);
						$ok = $base->dbquery($sql);
						
						for( $qty = 1; $qty <= $jml_order[$row]; $qty++ )
						{
							// detail
							//insert into radio_therapy order
							$rec_det = array();
							$rec_det['rtomid']			= $newromid;
							$rec_det['regpid']			= $regpid;
							$rec_det['tgl_order']		= $tgl_order[$row];					     
							$rec_det['hcid']			= $hcid;				     
							$rec_det['rtsid']			= $item_id[$row];
							$rec_det['modify_id']		= $this->S['userdata']->pid;
							$rec_det['create_id']		= $this->S['userdata']->pid;
							$rec_det['tester_id']		= $doctor_id[$row];
							$rec_det['tarif']			= 0; 
							$rec_det['is_billed']		= 'f';
							$rec_det['ppid']			= $ppid[$row];
							$rec_det['radiotherapy_ke']	= $this->get_radiotherapy_ke($base, $pid, $item_id[$row]); 


							$sql = "select * from radio_therapy_order where 1=2";
							$rs  = $base->dbquery($sql);
							$sql = $base->db->getInsertSql($rs,$rec_det);
							$ok = $base->dbquery($sql);
						}
						
						// update bill_patient_row menjadi paket
						// umum auto confirm , jaminan manual konfirm
						if($ifirm_id=='')
						{
							$sql_confirm = "UPDATE radio_therapy_order_mst 
											SET is_valid = 't',
												confirmation_time = now()
											WHERE rtomid = ".$newromid;
							$ok = $base->dbquery($sql_confirm);	

							$bill_id = $newromid;
							$update_bpr_paket = true;
						}
						else
						{
							$update_bpr_paket = false;
						}		
					}
					// end - radio_therapy
					
					// kamar
					if($bphid[$row]==7 || $bphid[$row]==7.1)
					{
						if($hcid > 0) // kecuali rawat jalan
						{										  
											  
							$sql_hotel = ("SELECT * FROM hotel_class WHERE hcid=".$item_id[$row]);
							$rs_hotel = $base->dbquery($sql_hotel);
							
							if($bphid[$row]==7) // kamar biasa
							{
								$bayi = "";
								$rs_tarif = $base->dbgetone ("SELECT tarif, periode_id 
																FROM hotel_tarif 
																WHERE hcid=".$item_id[$row]." AND fgid=".$fgid." AND 
																		periode_start <= '".$periode_date."' AND tarif > 0 AND is_active = 't'
																ORDER BY periode_start DESC 
																LIMIT 1");
							}
							elseif($bphid[$row]==7.1) // kamar Bayi
							{
								$bayi = "Bayi-";
	  							$cek_kamar_bayi = $base->dbgetone("SELECT data FROM configs_rs WHERE confname='baby_room_price_type'");

	  							if($cek_kamar_bayi==2) // persentase
	  							{
					  				$persen_kamar_bayi = $base->dbgetone("SELECT data FROM configs_rs WHERE confname='baby_room_price_use_mom_class'");
					  				$persen_kamar_bayi = (int)$persen_kamar_bayi;

					  				if($persen_kamar_bayi=='' || $persen_kamar_bayi > 100)
					  					$persen_kamar_bayi = 0;

									$rs_tarif = $base->dbgetone ("SELECT (tarif * (".$persen_kamar_bayi." / 100)) as tarif, periode_id 
																	FROM hotel_tarif 
																	WHERE hcid=".$item_id[$row]." AND fgid=".$fgid." AND 
																			periode_start <= '".$periode_date."' AND tarif > 0 AND is_active = 't'
																	ORDER BY periode_start DESC 
																	LIMIT 1");  								
	  							}
	  							if($cek_kamar_bayi==3) // kamar bayi ikut ibu, tarif kamar bayi di kelas ibu
	  							{
									$rs_tarif = $base->dbgetone ("SELECT tarif_bayi as tarif, periode_id 
																	FROM hotel_tarif 
																	WHERE hcid=".$item_id[$row]." AND fgid=".$fgid." AND 
																			periode_start <= '".$periode_date."' AND tarif > 0 AND is_active = 't'
																	ORDER BY periode_start DESC 
																	LIMIT 1");
	  							}
							}

							$tarif = $rs_tarif->fields['tarif'];
							
							// kalau ngga ada tarif cek standard
							if($tarif=='' || $tarif==0)
							{
								$rs_tarif = $base->dbgetone ("SELECT tarif, periode_id 
																FROM hotel_tarif 
																WHERE hcid=".$item_id[$row]." AND fgid=1 AND 
																		periode_start <= '".$periode_date."' AND tarif > 0 AND is_active = 't'
																ORDER BY periode_start DESC 
																LIMIT 1");
								$tarif = $rs_tarif->fields['tarif'];							
							}
							
							$periode_id = $rs_tarif->fields['periode_id'];
											
							// kalau masih kosong, batal input
							if($tarif=='' || $tarif==0)
							{
								$base->db->rollBackTrans();
								die("<script>
										alert('".$base->getLang('Belum ada tarif.')." ".$item_name[$row]."');
										window.location.replace('?mod=kasir_paket_detail&cmd=patient_package&regpid=".$regpid."&".MYSID."');
									</script>");
							}
									
							$tamb = "Room Charge Kelas";
							$desc = $bayi."Room Charge ".$rs_hotel->fields['class_name'];
							
							// cek sudah ada di bill_patient_row atau belum
							$sql_chek1=$base->dbgetone("SELECT COUNT(regpid) FROM bill_patient_row 
														  WHERE bphid = 7 and regpid = $regpid 
																  AND (base_id) = ".$item_id[$row]."
																  AND DATE(input_date)= DATE('".$tgl_order[$row]."')");
							 // insert kalau belum ada di bill 
							if ($sql_chek1==0 || $sql_chek1 =='') 
							{
								$rec['regpid']		= $regpid;
								$rec['bphid']		= 7;
								$rec['bill_id']		= -7;
								$rec['coaid']		= $rs_hotel->fields['coaid'];
								$rec['title']		= '(Tambahan dari Kasir)';
								$rec['doctor_id']   = $doctor_id[$row];
								$rec['description'] = $desc;
								$rec['bphid_type']  = 'n';
								$rec['modify_id']   = $this->S['userdata']->pid;
								$rec['create_id']   = $this->S['userdata']->pid;
								$rec['bphid_type']  = 0;
								$rec['input_date']  = $tgl_order[$row];
								$rec['numcount']	= $jml_order[$row];
								$rec['fgid']		= $fgid;
								$rec['amount']      = 0;
								$rec['real_amount']	= $tarif;
								$rec['sales_rs']    = 0;
								$rec['sales_rs_orig']	= 0;
								$rec['base_id']			= $item_id[$row];
								$rec['ppid']			= $ppid[$row];
								$rec['is_paket']		= 't';
								$rec['periode_id']		= $periode_id;
	                        	$rec['ifirm_id']		= $ifirm_id;
								$rec['sales_paket']		= $sales_rs[$row];	
								$rec['cost_dr'] 		= $cost_dr[$row];
								$rec['cost_jp'] 		= $cost_jp[$row];
								$rec['cost_other'] 		= $cost_other[$row];
								$rec['sales_bahp'] 		= $sales_bahp[$row];
								
								$spt = "SELECT * FROM bill_patient_row WHERE 1=2";
								$rpt = $base->dbquery($spt);
								$sqli = $base->db->getInsertSQL($rpt,$rec); 
							}
							
							// update bill_patient_row menjadi paket
							$update_bpr_paket = false;
						}
					}
					// end - kamar
					
					// visite
					if($bphid[$row]==8)
					{
						if($hcid > 0) // kecuali rawat jalan
						{           
							// khusus untuk visite ambil data nya bukan dari item_id tapi dari doctor_id
							// karena item id itu paket_tipe_visite

							$sql_visite = "SELECT * FROM doctor_tarif_visite 
											WHERE pid= ".$doctor_id[$row]." and fgid='$fgid' AND hcid=".$hcid." AND 
													periode_start <= '".$periode_date."' AND (tarif_khusus + tarif_khusus_p) > 0 AND is_active = 't'
											ORDER BY periode_start DESC 
											LIMIT 1";
							$rs_visite = $base->dbquery($sql_visite);
							$tarif = $rs_visite->fields['tarif_khusus'] + $rs_visite->fields['tarif_khusus_p'];
							
							// kalau kosong, cek standard
							if($tarif=='' || $tarif==0)
							{
								$sql_visite = "SELECT * FROM doctor_tarif_visite 
												WHERE pid= ".$doctor_id[$row]." and fgid=1 AND hcid=".$hcid." 
														periode_start <= '".$periode_date."' AND (tarif_khusus + tarif_khusus_p) > 0 AND is_active = 't'
												ORDER BY periode_start DESC 
												LIMIT 1";
								$rs_visite = $base->dbquery($sql_visite);
								$tarif = $rs_visite->fields['tarif_khusus'] + $rs_visite->fields['tarif_khusus_p'];
							}
							
							// kalau masih kosong, batal input
							if($tarif=='' || $tarif==0)
							{
								$base->db->rollBackTrans();
								die("<script>
										alert('".$base->getLang('Belum ada tarif.')." ".$item_name[$row]."');
										window.location.replace('?mod=kasir_paket_detail&cmd=patient_package&regpid=".$regpid."&".MYSID."');
									</script>");
							}
							
							if($tarif > 0)  // kalau ada tarifnya
							{
								$desc = "Entry to system for billing concern";
								$did_doc = $base->dbgetone ("SELECT b.did FROM doctor_dept b, emp c 
															WHERE b.empid=c.empid AND c.pid = ".$item_id[$row]."
															LIMIT 1");   
								
								$sql = "select nextval('kunjungan_dokter_kdid_seq')";
								$newkdid = $base->dbGetOne($sql);
								
								$rec['kdid']			= $newkdid;
								$rec['regpid']			= $regpid;
								$rec['pid']				= $doctor_id[$row];
								if ($did_doc!=0) $rec['did'] = $did_doc;
								$rec['tgl_kunjungan']	= $tgl_order[$row];
								$rec['diagnosa']		= $desc;
								$rec['status']			= 1;
								$rec['modify_id']		= $this->S['userdata']->pid;
								$rec['create_id']		= $this->S['userdata']->pid;
								$rec['hcid']			= $hcid;
								$rec['is_addcomponent']	= 't';
															
								$spt = "SELECT * FROM kunjungan_dokter WHERE 1=2";
								$rpt = $base->dbquery($spt);
								$sql = $base->db->getInsertSQL($rpt,$rec);
								$ok = $base->dbquery($sql);
							
								// update bill_patient_row menjadi paket
								$update_bpr_paket = true;
								$bill_id = $newkdid;
							}						
						}
					}
					// end - visite
					
					// operasi
					if($bphid[$row]==10)
					{
						// data tambahan ok					
						$rec['is_odc']           = $is_odc;
						$rec['regpid']           = $regpid;
						$rec['doctor_id']        = $doctor_id[$row];
						$rec['tgl_operasi']      = $tgl_order[$row].' '.$oktime[$row];
						$rec['tgl_operasi_tmp']	 = $rec['tgl_operasi'];
						$rec['wkt_mulai']		 = $rec['tgl_operasi'];					
						$rec['log_operasi']      = $okdiagnosa[$row];
						$rec['hcid']             = $hcid;					
						$rec['create_id']        = $this->S['userdata']->pid;
						$rec['modify_id']        = $this->S['userdata']->pid;
						$rec['orrid']            = $orrid[$row];
						$rec['status_approve']   = 0;
						$rec['wkt_selesai']      = $rec['tgl_operasi'];
						$rec['estimasi_waktu']   = 0;
						$rec['use_type']         = $use_type;
						$rec['berat_badan']      = $berat_badan[$row];
						$rec['tensi_suhu']       = $tensi[$row];
						$rec['doc_op']           = $doctor_id[$row];
						$rec['otdkid']           = $item_id[$row];
						$rec['program_ok']       = $item_name[$row];
						$rec['jenis_anestesi']   = $jenis_anas[$row];
						$rec['riwayat_penyakit'] = $riwayat[$row];
						$rec['is_draft']         = 'f';
						$rec['is_perjanjian']    = 'f';		
						$rec['ppid']			= $ppid[$row];
						
						$spt = "SELECT * FROM or_order WHERE 1=2";
						$rpt = $base->dbquery($spt);
						$sql = $base->db->getInsertSQL($rpt,$rec);
						$ok = $base->dbquery($sql);
					
						// update bill_patient_row menjadi paket
						$update_bpr_paket = false;
					}
					// end - operasi
					
					// persalinan
					if($bphid[$row]==14)
					{ 		
						$dok_vk = $doctor_id[$row];		
						$prstid = $base->dbgetone("SELECT pttid FROM poly_tdk_tarif 
													WHERE ptiid = ".$item_id[$row]." AND ttid = ".$ttid." AND hcid = ".$hcid." AND fgid = ".$fgid."  AND 
															periode_start <= '".$periode_date."' AND tarif_tdk > 0 AND is_active = 't'
													ORDER BY periode_start DESC 
													LIMIT 1");
						
						if($prstid=='')
							$prstid = $base->dbgetone("SELECT pttid FROM poly_tdk_tarif 
														WHERE ptiid = ".$item_id[$row]." AND ttid = ".$ttid." AND hcid = ".$hcid." AND fgid = 1  AND 
																periode_start <= '".$periode_date."' AND tarif_tdk > 0 AND is_active = 't'
														ORDER BY periode_start DESC 
														LIMIT 1");
														
						// kalau masih kosong, batal input
						if($prstid=='')
						{
							$base->db->rollBackTrans();
							die("<script>
									alert('".$base->getLang('Belum ada tarif.')." ".$item_name[$row]."');
									window.location.replace('?mod=kasir_paket_detail&cmd=patient_package&regpid=".$regpid."&".MYSID."');
								</script>");
						}
						
						$doc_anas = '';
						$pttid_anas = '';					
						$doc_pediarik = '';
						$pttid_pediarik = '';					
						$doc_kamar = '';
						$vkkamar = '';					
						$doc_obs = '';
						$vkkamar_obs = '';
						
						$rec_vk_tambahan = array();
						
						// ambil data persalinan lainnya (looping ulang)
						foreach($chk as $idx_vk => $row_vk)
						{
	            			$ob_detail_type = '';

							// untuk paket yang sama
							if($ppid[$row] == $ppid[$row_vk])
							{
								$ttid_vk = $base->dbgetone("SELECT COALESCE(ttid,1) FROM person WHERE pid = ".$doctor_id[$row_vk]);
								// anastesi
								if($bphid[$row_vk]=='14.1')
								{
									$doc_anas = $doctor_id[$row_vk];
									$pttid_anas = $base->dbgetone("SELECT pttid FROM poly_tdk_tarif 
																	WHERE ptiid = ".$item_id[$row_vk]." AND ttid = ".$ttid_vk." AND hcid = ".$hcid." AND fgid = ".$fgid."  AND 
																			periode_start <= '".$periode_date."' AND tarif_tdk > 0 AND is_active = 't'
																	ORDER BY periode_start DESC 
																	LIMIT 1 ");
									if($pttid_anas=='')	
										$pttid_anas = $base->dbgetone("SELECT pttid FROM poly_tdk_tarif 
																		WHERE ptiid = ".$item_id[$row_vk]." AND ttid = ".$ttid_vk." AND hcid = ".$hcid." AND fgid = 1 AND 
																				periode_start <= '".$periode_date."' AND tarif_tdk > 0 AND is_active = 't'
																		ORDER BY periode_start DESC 
																		LIMIT 1");							
									
									// kalau masih kosong, batal input
									if($pttid_anas=='')
									{
										$base->db->rollBackTrans();
										die("<script>
												alert('".$base->getLang('Belum ada tarif.')." ".$item_name[$row_vk]."');
												window.location.replace('?mod=kasir_paket_detail&cmd=patient_package&regpid=".$regpid."&".MYSID."');
											</script>");
									}
									
									$ob_detail_type = 4;
								}
								
								// pediatrik
								if($bphid[$row_vk]=='14.2')
								{
									$doc_pediarik = $doctor_id[$row_vk];
									$pttid_pediarik = $base->dbgetone("SELECT pttid FROM poly_tdk_tarif 
																	WHERE ptiid = ".$item_id[$row_vk]." AND ttid = ".$ttid_vk." AND hcid = ".$hcid." AND fgid = ".$fgid." AND 
																			periode_start <= '".$periode_date."' AND tarif_tdk > 0 AND is_active = 't'
																	ORDER BY periode_start DESC 
																	LIMIT 1 ");
									if($pttid_pediarik=='')
										$pttid_pediarik = $base->dbgetone("SELECT pttid FROM poly_tdk_tarif 
																		WHERE ptiid = ".$item_id[$row_vk]." AND ttid = ".$ttid_vk." AND hcid = ".$hcid." AND fgid = 1 AND 
																				periode_start <= '".$periode_date."' AND tarif_tdk > 0 AND is_active = 't'
																		ORDER BY periode_start DESC 
																		LIMIT 1 ");
																		
									// kalau masih kosong, batal input
									if($pttid_pediarik=='')
									{
										$base->db->rollBackTrans();
										die("<script>
												alert('".$base->getLang('Belum ada tarif.')." ".$item_name[$row_vk]."');
												window.location.replace('?mod=kasir_paket_detail&cmd=patient_package&regpid=".$regpid."&".MYSID."');
											</script>");
									}
									
									$ob_detail_type = 3;
								}
								
								// kamar
								if($bphid[$row_vk]=='14.3')
								{
									$doc_kamar = $doctor_id[$row_vk];
									$vkkamar = $item_id[$row_vk];								
									$ob_detail_type = 1;
								}
								
								// kamar
								if($bphid[$row_vk]=='14.4')
								{
									$doc_obs = $doctor_id[$row_vk];
									$vkkamar_obs = $item_id[$row_vk];								
									$ob_detail_type = 5;
								}
							
								if($ob_detail_type!='')
								{	
									$rec_vk_tambahan[$ob_detail_type]['sales_rs']	  = $sales_rs[$row_vk] * 1; // supaya jadi angka
									$rec_vk_tambahan[$ob_detail_type]['cost_dr']		= $cost_dr[$row_vk] * 1;
									$rec_vk_tambahan[$ob_detail_type]['cost_jp']		= $cost_jp[$row_vk] * 1;
									$rec_vk_tambahan[$ob_detail_type]['cost_other']		= $cost_other[$row_vk] * 1;
									$rec_vk_tambahan[$ob_detail_type]['sales_bahp']		= $sales_bahp[$row_vk] * 1;
								}
							}
						}
												
						// insert persalinan
						$newoboid = $base->dbGetOne("select nextval('ob_order_oboid_seq')");
						
						$rec['oboid']			= $newoboid;
						$rec['regpid']			= $regpid;
						$rec['prstid']			= $prstid;
						$rec['tgl_persalinan']	= $tgl_order[$row];
						$rec['handle_by']		= $dok_vk;
						
						$rec['obrid']			= $vkkamar;
						$rec['obrid_observation'] = $vkkamar_obs;
						
						$rec['modify_id']		= $this->S['userdata']->pid;
						$rec['create_id']		= $this->S['userdata']->pid;
						
						$rec['doc_anastesi']	= $doc_anas;
						$rec['pttid_anesthesi'] = $pttid_anas;
						
						$rec['doc_res']			= $doc_pediarik;
						$rec['pttid_pediatric'] = $pttid_pediarik;
						
						$rec['hcid']			= $hcid;
						$rec['ppid']			= $ppid[$row];
						
						$spt = "SELECT * FROM ob_order WHERE 1=2";
						$rpt = $base->dbquery($spt);
						$sql = $base->db->getInsertSQL($rpt,$rec);
						$ok = $base->dbquery($sql);
						
						// update bill_patient_row menjadi paket
						$update_bpr_paket = true;
						$obodid_op = $base->dbgetone("SELECT obodid FROM ob_order_detail WHERE ob_detail_type = 2 AND oboid = ".$newoboid);
						$bill_id = $obodid_op;
														
						// update bill_patient_row untuk data persalinan tambahan
						if(!empty($rec_vk_tambahan))
						{
							foreach($rec_vk_tambahan as $ob_detail_type => $vkdetail)
							{
								$obodid_det = $base->dbgetone("SELECT obodid FROM ob_order_detail WHERE ob_detail_type = ".$ob_detail_type." AND oboid = ".$newoboid);
								$sql = "UPDATE bill_patient_row 
										SET ppid = ".$ppid[$row].",
											is_paket = 't',
											sales_paket = ".$vkdetail['sales_rs'].",
											cost_dr = ".$vkdetail['cost_dr'].",
											cost_jp = ".$vkdetail['cost_jp'].",
											cost_other = ".$vkdetail['cost_other'].",
											sales_bahp = ".$vkdetail['sales_bahp'].",
											sales_rs = 0,
											amount = 0,
											potongan = 0,
											discount = 0,

											coaid_paket_sales = coaid,
											coaid_paket_cost = coaid_cost,

											bill_type = 'n'
										WHERE regpid = ".$regpid." AND bphid = ".$bphid[$row]." AND bill_id = ".$obodid_det;
								$ok = $base->dbquery($sql);
							}
						}
						// pediatrik
					}
					// end - persalinan       
					
					
					// obat alkes
					if($bphid[$row]==16)
					{					
						$tarif = $base->dbgetone("SELECT selling 
												FROM mst_harga_perusahaan a
													 JOIN mst_barang b ON a.kode_brg = b.kode_brg
												WHERE b.mbid = ".$item_id[$row]." AND a.hcid = ".$hcid." AND a.fgid = ".$fgid." AND 
														periode_start <= '".$periode_date."' AND selling > 0 AND is_active = 't'
												ORDER BY periode_start DESC 
												LIMIT 1 ");
												
						if($tarif=='' || $tarif==0)
						{
							$tarif = $base->dbgetone("SELECT selling 
													FROM mst_harga_perusahaan a
														 JOIN mst_barang b ON a.kode_brg = b.kode_brg
													WHERE b.mbid = ".$item_id[$row]." AND a.hcid = ".$hcid." AND a.fgid = 1 AND 
															periode_start <= '".$periode_date."' AND selling > 0 AND is_active = 't'
													ORDER BY periode_start DESC 
													LIMIT 1 ");
						}
										
						// kalau masih kosong, batal input
						if($tarif=='' || $tarif==0)
						{
							$base->db->rollBackTrans();
							die("<script>
									alert('".$base->getLang('Belum ada tarif.')." ".$item_name[$row]."');
									window.location.replace('?mod=kasir_paket_detail&cmd=patient_package&regpid=".$regpid."&".MYSID."');
								</script>");
						}
						
						// kelompokkan obat sesuai dengan tanggalnya dan gudangnya
						// insert resep elektronik sesuai dengan tanggalnya		
						$temp = array();
						
						$temp['chk']					= $chk[$row];
						$temp['ppid']					= $ppid[$row];
						$temp['bphid']					= $bphid[$row];
						$temp['ptsid']					= $ptsid[$row];
						$temp['item_id']				= $item_id[$row];
						$temp['item_name']				= $item_name[$row];			
						
						$temp['tgl_order']				= $tgl_order[$row];	
						$temp['jam_order']				= $jam_order[$row];	
						
						$temp['doctor_id']				= $doctor_id[$row];
						$temp['jml_order']				= $jml_order[$row];	
						
						$temp['harga']					= $tarif;	
						$temp['cost_dr']				= $cost_dr[$row];	
						$temp['cost_jp']				= $cost_jp[$row];	
						$temp['cost_other']				= $cost_other[$row];	
						$temp['sales_bahp']				= $sales_bahp[$row];	
						
						$temp['kode_signa']				= $kode_signa[$row];
						$temp['jumlah']					= $jumlah[$row];
						$temp['dosis']					= $dosis[$row];
						$temp['signa_free']				= $signa_free[$row];
						$temp['satuan_dosis']			= $satuan_dosis[$row];
						$temp['kode_satuan']			= $kode_satuan[$row];
						$temp['durasi']					= $durasi[$row];
						$temp['waktu_minum1']			= $waktu_minum1[$row];
						$temp['waktu_minum2']			= $waktu_minum2[$row];
						$temp['waktu_minum3']			= $waktu_minum3[$row];
						$temp['waktu_minum4']			= $waktu_minum4[$row];
						$temp['waktu_minum5']			= $waktu_minum5[$row];
						$temp['waktu_minum_tambahan']	= $waktu_minum_tambahan[$row];
						$temp['instruksi']				= $instruksi[$row];
									
						$obatalkes[$ppid[$row]][$tgl_order[$row]][$kode_gk[$row]][] 		= $temp;
						
					}
					// end - obat alkes 
					
					// hemodialisa
					if($bphid[$row]==42)
					{
						// kepala
						$newjmid = $base->dbGetOne("SELECT NEXTVAL('jangmed_order_jmid_seq')");
						
						$rec['jmid']        = $newjmid;     
						$rec['regpid']		= $regpid; 
						$rec['did']			= $did_hemo;	
						$rec['tgl_order']   = $tgl_order[$row];
						$rec['hcid']		= $hcid;
						$rec['tester_id']	= $doctor_id[$row];
						$rec['diagnosa']    = $diagnosa; 
						$rec['status']      = 'f';					       
						$rec['create_id']	= $this->S['userdata']->pid;
						$rec['modify_id']	= $this->S['userdata']->pid; 
						
						$sql  = "SELECT * FROM jangmed_order WHERE 1=2";
						$rs   = $base->dbquery($sql);
						$sqli = $base->db->getInsertSql($rs,$rec);
						$ok = $base->dbquery($sqli);
						
						// detail
						$sql_cek = "SELECT A.pttid FROM poly_tdk_tarif A 
									WHERE A.hcid = ".$hcid." AND A.ptiid = ".$item_id[$row]."                          
										  AND A.ttid = ".$ttid." AND A.fgid = ".$fgid."                         
										  AND periode_start <= '".$periode_date."' 
										  AND is_active ='t' AND tarif_tdk > 0 
									ORDER BY periode_start DESC 
									LIMIT 1";
						$pttid = $base->dbGetOne($sql_cek);
						
						# kalau ngga ada tarif cek tarif umum
						if( $pttid == '' ) # kalo belum ada tarif
						{
							$sql_cek = "SELECT A.pttid FROM poly_tdk_tarif A 
										WHERE A.hcid = ".$hcid." AND A.ptiid = ".$item_id[$row]."                          
											  AND A.ttid = ".$ttid." AND A.fgid = 1                         
											  AND periode_start <= '".$periode_date."' 
											  AND is_active ='t' AND tarif_tdk > 0 
										ORDER BY periode_start DESC 
										LIMIT 1";
							$pttid = $base->dbGetOne($sql_cek);
						}
						
						# kalau masih belum ada juga, batal input
						if( $pttid == '' ) # kalo belum ada tarif
						{
							$base->db->rollBackTrans();
							die("<script>
									alert('".$base->getLang('Belum ada tarif.')." ".$item_name[$row]."');
									window.location.replace('?mod=kasir_paket_detail&cmd=patient_package&regpid=".$regpid."&".MYSID."');
								</script>");
						}
						
						$newptid = $base->dbGetOne("SELECT NEXTVAL('hemodialisa_tindakan_list_ptid_seq')");
						
						$rec_det = array();
						$rec_det['ptid']			= $newptid; 
						$rec_det['regpid']			= $regpid; 
						$rec_det['tgl_tindakan']	= $tgl_order[$row];
						$rec_det['ptiid']			= $item_id[$row];
						$rec_det['diagnosa']		= $diagnosa; 
						$rec_det['status']			= 'hemodialisa';
						$rec_det['create_id']		= $this->S['userdata']->pid;
						$rec_det['modify_id']		= $this->S['userdata']->pid; 
						$rec_det['pttid']			= $pttid;     
						$rec_det['jumlah']			= $jml_order[$row];
						$rec_det['jmid']			= $newjmid;  
						$rec_det['doctor_id']		= $doctor_id[$row];
						
						$sql  = "SELECT * FROM hemodialisa_tindakan_list WHERE 1=2";
						$rs   = $base->dbquery($sql);
						$sqli = $base->db->getInsertSql($rs,$rec_det);
						$ok = $base->dbquery($sqli);
						
						// update bill_patient_row menjadi paket
						// umum auto confim, penjamin manual confirm

						if($ifirm_id=='')
						{

							LoadClass('modules.person.patient.tindakan_hemodialisa');
		        			$konfirm = new tindakan_hemodialisa($base,'_dummy');
		        			
		        			$konfirm->Q['billid'] 		= $newptid;
							$konfirm->Q['regpid'] 		= $regpid;
							$konfirm->Q['pid'] 			= $pid;
							$konfirm->Q['jmid'] 		= $newjmid;
							$konfirm->Q['is_orderable'] = 'true';
							$konfirm->Q['desc'] 		= $base->dbGetOne("SELECT tdkname FROM poly_tdk_list WHERE ptiid=".$item_id[$row]);
							$konfirm->Q['from'] 		= 'paket';

							$konfirm->sub_medical_treatment_confirm($base);

							$update_bpr_paket = true;
							$bill_id = $newptid;
						}
						else
							$update_bpr_paket = false;
					}
					// end - hemodialisa
					
					// fisioterapi / rehab medik
					if($bphid[$row]==48)
					{
						// kepala
						$newjmid = $base->dbGetOne("SELECT NEXTVAL('rehab_jangmed_order_jmid_seq')");
						
						$rec['jmid']        = $newjmid;     
						$rec['regpid']		= $regpid; 
						$rec['did']			= $did_rehab;	
						$rec['tgl_order']   = $tgl_order[$row];
						$rec['hcid']		= $hcid;
						$rec['tester_id']	= $doctor_id[$row];
						$rec['diagnosa']    = $diagnosa; 
						$rec['status']      = 'f';					       
						$rec['create_id']	= $this->S['userdata']->pid;
						$rec['modify_id']	= $this->S['userdata']->pid; 
						$rec['perujuk_id']	= $patient_doc;
											
						$sql  = "SELECT * FROM rehab_jangmed_order WHERE 1=2";
						$rs   = $base->dbquery($sql);
						$sqli = $base->db->getInsertSql($rs,$rec);
						$ok = $base->dbquery($sqli);
						
						// detail
						$sql_cek = "SELECT A.pttid FROM poly_tdk_tarif A 
									WHERE A.hcid = ".$hcid." AND A.ptiid = ".$item_id[$row]."                          
										  AND A.ttid = ".$ttid." AND A.fgid = ".$fgid."                         
										  AND periode_start <= '".$periode_date."' 
										  AND is_active ='t' AND tarif_tdk > 0 
									ORDER BY periode_start DESC 
									LIMIT 1";
						$pttid = $base->dbGetOne($sql_cek);
						
						# kalau ngga ada tarif cek tarif umum
						if( $pttid == '' ) # kalo belum ada tarif
						{
							$sql_cek = "SELECT A.pttid FROM poly_tdk_tarif A 
										WHERE A.hcid = ".$hcid." AND A.ptiid = ".$item_id[$row]."                          
											  AND A.ttid = ".$ttid." AND A.fgid = 1                         
											  AND periode_start <= '".$periode_date."' 
											  AND is_active ='t' AND tarif_tdk > 0 
										ORDER BY periode_start DESC 
										LIMIT 1";
							$pttid = $base->dbGetOne($sql_cek);
						}
						
						# kalau masih belum ada juga, batal input
						if( $pttid == '' ) # kalo belum ada tarif
						{
							$base->db->rollBackTrans();
							die("<script>
									alert('".$base->getLang('Belum ada tarif.')." ".$item_name[$row]."');
									window.location.replace('?mod=kasir_paket_detail&cmd=patient_package&regpid=".$regpid."&".MYSID."');
								</script>");
						}
						
						$newptid = $base->dbGetOne("SELECT NEXTVAL('rehab_medik_tindakan_list_ptid_seq')");
						
						$rec_det = array();
						$rec_det['ptid']			= $newptid; 
						$rec_det['regpid']			= $regpid; 
						$rec_det['tgl_tindakan']	= $tgl_order[$row];
						$rec_det['ptiid']			= $item_id[$row];
						$rec_det['diagnosa']		= $diagnosa; 
						$rec_det['status']			= 'rehab';
						$rec_det['create_id']		= $this->S['userdata']->pid;
						$rec_det['modify_id']		= $this->S['userdata']->pid; 
						$rec_det['pttid']			= $pttid;     
						$rec_det['jumlah']			= $jml_order[$row];
						$rec_det['jmid']			= $newjmid;  
						$rec_det['doctor_id']		= $doctor_id[$row];
						
						$sql  = "SELECT * FROM rehab_medik_tindakan_list WHERE 1=2";
						$rs   = $base->dbquery($sql);
						$sqli = $base->db->getInsertSql($rs,$rec_det);
						$ok = $base->dbquery($sqli);
						
						// update bill_patient_row menjadi paket

						// umum auto confim, penjamin manual confirm

						if($ifirm_id=='')
						{
							LoadClass('modules.person.patient.tindakan_rehab_medik');                
							$konfirm = new tindakan_rehab_medik($base,'_dummy');

							$konfirm->Q['jmid'] 	= $newjmid;
							$konfirm->Q['pid'] 		= $pid;
							$konfirm->Q['billid'] 	= $newptid;
							$konfirm->Q['regpid'] 	= $regpid;
							$konfirm->Q['desc'] 	= $base->dbGetOne("SELECT tdkname FROM poly_tdk_list WHERE ptiid=".$item_id[$row]);
							$konfirm->Q['from'] 	= 'paket';
							 
							$konfirm->sub_medical_treatment_confirm($base);

							$update_bpr_paket = true;
							$bill_id = $newptid;
						}
						else
							$update_bpr_paket = false;
					}
					// end - fisioterapi / rehab medik
				}			
				elseif($from=='kasir')
				{
					$update_bpr_paket = true;
				}
				// end - from pasien
				
				// khusus untuk biaya administrasi rawat inap		
				// baik dari pasien maupun dari kasir 
				if($bphid[$row]==24)
				{
					$coaid_biaya_adm_ranap = $base->dbGetOne("SELECT coaid FROM gl_coa WHERE default_account = 'MY_ADM_INCOME_IP'");
					$ada_insert = false;

					if($item_id[$row]==1) // administrasi rawat inap
					{						
						$rec['regpid']			= $regpid;
						$rec['bphid']			= 24;
						$rec['bill_id']			= 0;
						$rec['input_date']		= ($from=='pasien') ? $tgl_order[$row] : date('d-m-Y H:i:s');
						$rec['coaid']			= $coaid_biaya_adm_ranap;
						$rec['title']			= '(Tambahan dari Kasir)';
						$rec['description'] 	= 'Biaya Administrasi Rawat Inap';  
						$rec['numcount']		= ($from=='pasien') ? $jml_order[$row] : 1;
						$rec['amount']			= 0;
						$rec['real_amount'] 	= 0;
						$rec['sales_rs']		= 0;
						$rec['sales_rs_orig']	= 0;
						$rec['skb_amount'] 		= 0;								  
						$rec['bill_type']		= 'n';
						$rec['modify_id']		= $this->S['userdata']->pid;
						$rec['create_id']		= $this->S['userdata']->pid;
						$rec['base_id']			= $item_id[$row];
						$rec['ppid']			= $ppid[$row];
						$rec['is_paket']		= 't';
						$rec['periode_id']		= $rs_tarif->fields['periode_id'];
						$rec['ifirm_id']		= $ifirm_id;
						
						$sqli = $base->db->getInsertSQL($rs_bpr,$rec); 

						$check_ada = $base->dbgetone("SELECT COUNT(regpid) FROM bill_patient_row WHERE bphid = 24 and regpid = $regpid
                                                     		AND bill_id = 0");

						if($check_ada == 0){
							$ok = $base->dbquery($sqli);
							$ada_insert = true;
						}
					}
					
					if($item_id[$row]==2) // materai
					{						
						$rec['regpid']			= $regpid;
						$rec['bphid']			= 24;
						$rec['bill_id']			= -1;
						$rec['input_date']		= ($from=='pasien') ? $tgl_order[$row] : date('d-m-Y H:i:s');
						$rec['coaid']			= $coaid_biaya_adm_ranap;
						$rec['title']			= '(Tambahan dari Kasir)';
						$rec['description'] 	= 'Materai';    
						$rec['numcount']		= ($from=='pasien') ? $jml_order[$row] : 1;
						$rec['amount']			= 0;
						$rec['real_amount'] 	= 0;
						$rec['sales_rs']		= 0;
						$rec['sales_rs_orig']	= 0;
						$rec['skb_amount'] 		= 0;								  
						$rec['bill_type']		= 'n';
						$rec['modify_id']		= $this->S['userdata']->pid;
						$rec['create_id']		= $this->S['userdata']->pid;
						$rec['base_id']			= $item_id[$row];
						$rec['ppid']			= $ppid[$row];
						$rec['is_paket']		= 't';
						$rec['periode_id']		= $rs_tarif->fields['periode_id'];
						$rec['ifirm_id']		= $ifirm_id;
						
						$sqli = $base->db->getInsertSQL($rs_bpr,$rec); 

						$check_ada = $base->dbgetone("SELECT COUNT(regpid) FROM bill_patient_row WHERE bphid = 24 and regpid = $regpid
                                                                AND bill_id = -1");
						if($check_ada == 0) {
							$ok = $base->dbquery($sqli);
							$ada_insert = true;
						}
					}
					
					// update bill_patient_row menjadi paket
					if($ada_insert){
						$bill_id = $rec['bill_id'];
						$update_bpr_paket = true;
						$bprid[$row] = $base->dbgetone("SELECT currval('bill_patient_row_bprid_seq')");
					}
				}
				// end - administrasi rawat inap
			
				// update bill_patient_row menjadi paket
				if($update_bpr_paket == true)
				{
					$recbpr = array();

					//echo 'MASUK';
					
					// masukkan ke paket
					if($from == 'kasir' && $ppid[$row]=='')
					{
						$recbpr['ppid'] 		= $masuk_ppid;
						//$recbpr['sales_paket']	= 0;	// kalau yang dipilih masuk (item luar paket dimasukan ke dalam paket), maka sales paketnya = 0
					}
					else
					{
						$recbpr['ppid'] = $ppid[$row];
						//$recbpr['sales_paket']	= $sales_rs[$row];	
					}
					
					$recbpr['is_paket'] 	= 't';			
					$recbpr['sales_paket']  = $sales_rs[$row];  
					$recbpr['cost_dr'] 		= $cost_dr[$row];
					$recbpr['cost_jp'] 		= $cost_jp[$row];
					$recbpr['cost_other'] 	= $cost_other[$row];
					$recbpr['sales_bahp'] 	= $sales_bahp[$row];				
					$recbpr['sales_rs'] 	= 0;
					$recbpr['amount'] 		= 0;
					$recbpr['potongan'] 	= 0;
					$recbpr['discount'] 	= 0;
					$recbpr['bill_type'] 	= 'n';
					$recbpr['item_type'] 	= 1;

	/*				if($bphid[$row]==3){//tindakan

						$coa_paket = ($is_inpatient=='t')?$base->dbquery("SELECT coaid, coaid_cost FROM department_coa WHERE did=$did AND mytype='paket_tindakan_ranap'"):$base->dbquery("SELECT coaid, coaid_cost FROM department_coa WHERE did=$did AND mytype='paket_tindakan_rajal'");
					}
					elseif ($bphid[$row]==4) { //lab
						$coa_paket = ($is_inpatient=='t')?$base->dbquery("SELECT coaid, coaid_cost FROM department_coa WHERE did=15 AND mytype='paket_tindakan_ranap'"):$base->dbquery("SELECT coaid, coaid_cost FROM department_coa WHERE did=15 AND mytype='paket_tindakan_rajal'");
					}
					elseif ($bphid[$row]==5) { //rad
						$coa_paket = ($is_inpatient=='t')?$base->dbquery("SELECT coaid, coaid_cost FROM department_coa WHERE did=16 AND mytype='paket_tindakan_ranap'"):$base->dbquery("SELECT coaid, coaid_cost FROM department_coa WHERE did=16 AND mytype='paket_tindakan_rajal'");
					}
					elseif ($bphid[$row]==7) { //kamar
						//$coa_paket = $base->dbQuery("SELECT d.coaid, d.coaid_cost FROM bill_patient_row a, patient_bed_usage b, hotel_room c, hotel_class d WHERE a.bprid=".$bprid[$row]." AND a.reff_id=b.pbuid AND b.hrid=c.hrid AND c.hcid=d.hcid LIMIT 1");
						$coa_paket = $base->dbQuery("SELECT b.coaid, null as coaid_cost FROM bill_patient_row a, vhotel_allbed b WHERE a.bprid=".$bprid[$row]." AND a.base_id=b.hbid LIMIT 1");
					}
					else if($bphid[$row]==8){//visite

						if($bprid[$row]!='') $coa_paket = $base->dbQuery("SELECT d.coaid, d.coaid_cost FROM bill_patient_row a, doctor_dept b, emp c, department_coa d WHERE a.bprid=".$bprid[$row]." AND a.doctor_id=c.pid AND b.empid=c.empid AND b.did=d.did AND mytype='paket_visite' LIMIT 1");
					}
					elseif ($bphid[$row]==9 OR $bphid[$row]==10 OR $bphid[$row]==11 OR $bphid[$row]==12) { //OK
						$coa_paket = ($is_inpatient=='t')?$base->dbquery("SELECT coaid, coaid_cost FROM department_coa WHERE did=$did AND mytype='paket_ok_ranap'"):$base->dbquery("SELECT coaid, coaid_cost FROM department_coa WHERE did=$did AND mytype='paket_ok_rajal'");
					}
					else{
					#unset($coa_paket);
					//obat OK VK langsung ambil pendapatan aslinya, jurnal cost hit ke pendapatan jg
					$coa_paket->fields['coaid'] = $recbpr->fields['coaid'];
					$coa_paket->fields['coaid_cost'] = $recbpr->fields['coaid'];
					}

					$recbpr['coaid_paket_sales'] = $coa_paket->fields['coaid'];
					$recbpr['coaid_paket_cost'] = $coa_paket->fields['coaid_cost']; */
					
					//$this->myprint_r($recbpr);

					if($from == 'pasien')
					{
						//untuk lab
						if ($bphid[$row]==4)
							$sql = "SELECT * FROM bill_patient_row 
									WHERE regpid = ".$regpid." AND bphid = ".$bphid[$row]." AND 
											bill_id IN (SELECT lodid FROM laboratory_order_chem_detail WHERE locid = ".$bill_id.")";
						// untuk rad
						elseif ($bphid[$row]==5)
							$sql = "SELECT * FROM bill_patient_row 
									WHERE regpid = ".$regpid." AND bphid = ".$bphid[$row]." AND 
											bill_id IN (SELECT roid FROM radiologi_order WHERE romid = ".$bill_id.")";
						else
							$sql = "SELECT * FROM bill_patient_row 
									WHERE regpid = ".$regpid." AND bphid = ".$bphid[$row]." AND bill_id = ".$bill_id;
					}
					elseif($from == 'kasir')
						$sql = "SELECT * FROM bill_patient_row WHERE regpid = ".$regpid." AND bprid = ".$bprid[$row];

					// ambil coa sales paket
					if($bphid[$row]==3 || $bphid[$row]==42 || $bphid[$row]==48){//tindakan
						if($bphid[$row]==42)
							$did = $did_hemo;
						elseif($bphid[$row]==48)
							$did = $did_rehab;
						elseif($bphid[$row]==3)
							$did = $base->dbgetone("SELECT did FROM poly_tdk_sub WHERE ptsid = ".$ptsid[$row]);

						if($is_inpatient=='t')          
							$coa_paket = $base->dbquery("SELECT coaid, coaid_cost FROM department_coa WHERE did=$did AND mytype='paket_tindakan_ranap'");
						else
							$coa_paket = $base->dbquery("SELECT coaid, coaid_cost FROM department_coa WHERE did=$did AND mytype='paket_tindakan_rajal'");
					}
					elseif ($bphid[$row]==4) { //lab
						if($is_inpatient=='t')      
							$coa_paket = $base->dbquery("SELECT coaid, coaid_cost FROM department_coa WHERE did=15 AND mytype='paket_tindakan_ranap'");
						else
							$coa_paket = $base->dbquery("SELECT coaid, coaid_cost FROM department_coa WHERE did=15 AND mytype='paket_tindakan_rajal'");
					}
					elseif ($bphid[$row]==5) { //rad
						if($is_inpatient=='t')  
							$coa_paket = $base->dbquery("SELECT coaid, coaid_cost FROM department_coa WHERE did=16 AND mytype='paket_tindakan_ranap'");
						else
							$coa_paket = $base->dbquery("SELECT coaid, coaid_cost FROM department_coa WHERE did=16 AND mytype='paket_tindakan_rajal'");
					}
					elseif ($bphid[$row]==9 OR $bphid[$row]==10 OR $bphid[$row]==11 OR $bphid[$row]==12) { //OK
						$did = $base->dbgetone("SELECT b.did FROM or_tindakan a, or_jenis b WHERE a.orjid = b.orjid AND a.otdkid = ".$item_id[$row]);
						if($did=='') $did = 0;

						if($is_inpatient=='t')  
							$coa_paket = $base->dbquery("SELECT coaid, coaid_cost FROM department_coa WHERE did=$did AND mytype='paket_ok_ranap'");
						else
							$coa_paket = $base->dbquery("SELECT coaid, coaid_cost FROM department_coa WHERE did=$did AND mytype='paket_ok_rajal'");
					}
					else{
						$coa_paket = $base->dbquery($sql); // sql dari bill_patient_row
					}

					// kalau masih kosong ambil dari bill_patient_row
					if($coa_paket->fields['coaid']=='')
					{
						$coa_paket = $base->dbquery($sql);          
					}

					$recbpr['coaid_paket_sales'] = $coa_paket->fields['coaid'];
					$recbpr['coaid_paket_cost'] = $coa_paket->fields['coaid_cost'];         
					// end - ambil coa sales paket

					$rs  = $base->dbQuery($sql);
					$sqli = $base->db->getUpdateSql($rs, $recbpr);
					$ok = $base->dbquery($sqli);
					//echo '#'.$sqli;
				}
				// end - update bill_patient_row
			}
		}

		// inputan obat alkes disini
		//$this->myprint_r($obatalkes);
		
		if(!empty($obatalkes))
		{
			$sql			= "SELECT * FROM transaksi_daily WHERE 1=2";
			$rs_trans		= $base->dbquery($sql);
			
			$sql  			= "SELECT * FROM transaksi_daily_d WHERE 1=2";
			$rs_trans_d		= $base->dbquery($sql);
			
			foreach($obatalkes as $obt_ppid => $obt_paket_detail)
			{
				foreach($obt_paket_detail as $obt_tgl_order => $obt_tgl_detail)
				{
					foreach($obt_tgl_detail as $obt_kode_gk => $obt_kode_gk_detail)
					{
						//kepala							
						$tmptgl = explode(" ",$obt_tgl_order);
						
						loadclass('modules.penggunaan_obat.resep_elektronik');
						$resep_elektronik = new resep_elektronik($base,'_dummy');											
						$nores_in = $resep_elektronik->_create_daily_nores($base, $tmptgl[0]);
						
						$newkode_trans					= $base->dbGetOne("SELECT nextval('public.transapotik_daily_seq') as tid");
						
						$isi_tdaily = array();
						$isi_tdaily['kode_trans']    	= $newkode_trans;
						$isi_tdaily['nama_pasien']   	= $nama_pasien;
						$isi_tdaily['tanggal']	     	= $obt_tgl_order;
						$isi_tdaily['kode_dr']			= $obt_kode_gk_detail[0]['doctor_id'];
						$isi_tdaily['total']			= 0;
						$isi_tdaily['noreg']			= $regpid;
						$isi_tdaily['kode_gk']			= $obt_kode_gk;
						$isi_tdaily['no_resep']      	= $nores_in;
						$isi_tdaily['nama_user']     	= $nama_user;
						$isi_tdaily['is_perusahaan'] 	= ($ifirm_id!="") ? 't' : 'f';
						$isi_tdaily['modify_id']		= $_SESSION['userdata']->pid;
						$isi_tdaily['create_id']		= $_SESSION['userdata']->pid;
						$isi_tdaily['modify_time']	 	= 'now()';
						$isi_tdaily['create_time']	 	= 'now()';
						$isi_tdaily['tgl_resep']		= $obt_tgl_order;
						$isi_tdaily['total_nett']		= 0;
						$isi_tdaily['asal_pasien']	 	= ($is_inpatient == 't') ? 'RAWAT INAP' : 'RAWAT JALAN';
						$isi_tdaily['norm']				= $pid;
						$isi_tdaily['noreg_new']		= $noreg_new;
						$isi_tdaily['keterangan']		= '';
						$isi_tdaily['type_data']    = ($is_inpatient == 't') ? 1 : 2;
						$isi_tdaily['resep_manual']		= '';			
						$isi_tdaily['is_draft']			= 'f';
						
						$sqli = $base->db->getInsertSql($rs_trans,$isi_tdaily);
						$ok = $base->dbquery($sqli);
						
						// detail
						foreach($obt_kode_gk_detail as $obt_idx => $obt_detail)
						{
							//$this->myprint_r($obt_detail);
							$isi_tdaily_d = array();
							
							$kode_brg = $base->dbgetone("SELECT kode_brg FROM mst_barang WHERE mbid = ".$obt_detail['item_id']);
														
							$isi_tdaily_d['kode_brg']    	= $kode_brg;
							$isi_tdaily_d['banyak']      	= $obt_detail['jml_order'];
							$isi_tdaily_d['kode_trans']  	= $newkode_trans;
							$isi_tdaily_d['satuan_dosis'] 	= $obt_detail['satuan_dosis'];
							$isi_tdaily_d['kode_satuan'] 	= $obt_detail['kode_satuan'];
							$isi_tdaily_d['signa']       	= $obt_detail['signa_free'];
							$isi_tdaily_d['nama_barang'] 	= $obt_detail['item_name'];
							$isi_tdaily_d['is_dijamin']  	= ($ifirm_id!="") ? 't' : 'f';
							$isi_tdaily_d['harga_satuan']	= $obt_detail['harga'];
							$isi_tdaily_d['jumlah']      	= $obt_detail['jml_order'];
							$isi_tdaily_d['status']      	= '-';
										
							# s : baru omni 
							$waktu_minum = array();
			
							if ( $obt_detail['waktu_minum1'] ) array_push($waktu_minum, $obt_detail['waktu_minum1']);
							if ( $obt_detail['waktu_minum2'] ) array_push($waktu_minum, $obt_detail['waktu_minum2']);
							if ( $obt_detail['waktu_minum3'] ) array_push($waktu_minum, $obt_detail['waktu_minum3']);
							if ( $obt_detail['waktu_minum4'] ) array_push($waktu_minum, $obt_detail['waktu_minum4']);
							if ( $obt_detail['waktu_minum5'] ) array_push($waktu_minum, $obt_detail['waktu_minum5']);
							
							$isi_tdaily_d['waktu_minum']	= implode(',',$waktu_minum);
							$isi_tdaily_d['peringatan']		= $obt_detail['instruksi'];
							$isi_tdaily_d['jumlah']			= $obt_detail['jumlah'];
							$isi_tdaily_d['dosis']			= $obt_detail['dosis'];
							$isi_tdaily_d['satuan_dosis']	= $obt_detail['satuan_dosis'];
							$isi_tdaily_d['waktu_minum_tambahan'] = $obt_detail['waktu_minum_tambahan'];
							$isi_tdaily_d['duration']		= $$obt_detail['durasi'];
							
							$sqli = $base->db->getInsertSql($rs_trans_d,$isi_tdaily_d);
							$ok = $base->dbquery($sqli);							
						}
					}
				}
			}
		}
		
		// untuk item-item yang dikeluarkan dari paket
		//$this->myprint_r($keluar_paket);

		if(!empty($keluar_paket))
		{
			foreach ($keluar_paket as $myrow => $myvalue) 
			{
				if($myvalue=='t')
				{
					if($from == 'kasir' && $bprid[$myrow]!='')
					{
						$old_ppid = $base->dbGetOne("SELECT ppid FROM bill_patient_row WHERE regpid=".$regpid." AND bprid = ".$bprid[$myrow]);

						// keluarkan item yang sudah masuk paket
						if($old_ppid!='')
						{							
							if($bphid[$myrow]==24) // untuk biaya adm inap di hapus aja
								$sqlu = "DELETE FROM bill_patient_row WHERE bprid = ".$bprid[$myrow];
							else
								$sqlu = "UPDATE bill_patient_row 
										SET amount=coalesce(cost_dr_orig,0) + coalesce(cost_jp_orig,0) + coalesce(cost_other_orig,0) + coalesce(sales_rs_orig,0),
										    potongan = 0,
											discount = 0,
											bill_type = 'n',
											cost_dr=cost_dr_orig, 
											cost_jp = cost_jp_orig,
											cost_other=cost_other_orig,
											sales_rs=sales_rs_orig,
											jml_masuk_paket = NULL,
											harga_masuk_paket = NULL,
											is_fix = 0,
											sales_paket = 0,
											coaid_paket_sales = NULL,
											coaid_paket_cost = NULL,
											is_paket='f',
											ppid=NULL,
											item_type=2
										WHERE regpid=".$regpid." AND bprid=".$bprid[$myrow]."";
						}
						else  // keluarkan item yang belum masuk paket (uncheck item yang belum di proses)
						{
							$sqlu = "UPDATE bill_patient_row 
									SET item_type=2
									WHERE regpid=".$regpid." AND bprid=".$bprid[$myrow]."";
						}

						$ok = $base->dbquery($sqlu);						
					}
				}
			}
		}

		/*-----------------DEBUG-----------------*/
		if($base->db->debug)
		{
			$base->db->rollBackTrans();
			die('DEBUG');
		}
		/*-----------------DEBUG-----------------*/
		
		if($ok)
		{
			$base->db->CommitTrans();		
			$error_msg = 'Data telah disimpan.';
		}
		else
		{
			$base->db->rollBackTrans();	
			$error_msg = 'Data GAGAL disimpan.';
		}
	
		die("<script>alert('".$error_msg."');window.location.replace('?mod=kasir_paket_detail&cmd=patient_package&from=".$from."&regpid=".$regpid."&".MYSID."');window.opener.location.reload();</script>");
		//die("<script>alert('".$error_msg."');window.close();window.opener.location.reload();</script>");
	} /*}}}*/

	function sub_patient_package_check_quota($base)/*{{{*/
	{
		//$base->db->debug = true;

		$regpid = $this->get_var('regpid');
		$bphid = $this->get_var('bphid');
		$item_id = $this->get_var('item_id');
		$tgl_order = $this->get_var('tgl_order');

		$qty = 0;

		$cek_kamar_bayi = $base->dbgetone("SELECT data FROM configs_rs WHERE confname='baby_room_price_type'");
		if($cek_kamar_bayi=='') $cek_kamar_bayi = 1;

		// check bill_patient_row
		$sql = "SELECT COALESCE(SUM(numcount),0)
				FROM bill_patient_row a
			  		LEFT JOIN person dr ON a.bphid = 8 AND a.base_id = dr.pid -- untuk visit lihat dari ptvid
			  		LEFT JOIN patient_tindakan i ON a.bphid = 3 AND a.bill_id = i.ptid           
					LEFT JOIN paket_pasien f ON a.is_paket IS TRUE AND a.ppid = f.ppid
					LEFT JOIN paket_rawat g ON f.prid = g.prid
					JOIN bill_patient_header b ON a.bphid = b.bphid
					LEFT JOIN person h ON a.doctor_id = h.pid
					LEFT JOIN or_order e ON a.bill_id = e.ooid AND a.bphid IN (9)
					LEFT JOIN or_order_dokter c ON a.bill_id = c.oodid AND a.bphid IN (10,11,12)
					LEFT JOIN ob_order_detail d ON a.bill_id = d.obodid AND a.bphid = 14
					LEFT JOIN transaksi_d n ON a.bphid IN (16,40) AND a.bill_id = n.kode_trans_d
					LEFT JOIN transaksi p ON p.kode_trans = n.kode_trans
					LEFT JOIN transaksi_daily q ON q.kode_trans = p.kode_trans_daily
					LEFT JOIN transaksi_daily_d o ON o.kode_trans = q.kode_trans AND n.kode_brg = o.kode_brg
				WHERE DATE(a.input_date) = '".$tgl_order."' AND
						COALESCE(o.status, '2') <> '1' AND
						a.regpid = ".$regpid." AND
						(CASE WHEN a.bphid = 8 THEN dr.ptvid ELSE a.base_id END) = ".$item_id." AND
						(CASE WHEN c.status_dokter = 1 THEN
							10
						  WHEN c.status_dokter = 3 THEN
							  10.1
						  WHEN c.status_dokter = 5 THEN 
							  10.2
						  WHEN c.status_dokter = 10 THEN 
							  10.3
						  WHEN c.status_dokter = 9 THEN 
							  10.4
						  WHEN c.status_dokter = 2 THEN
							  11
						  WHEN c.status_dokter = 4 THEN
							  11.1
							
						  WHEN d.ob_detail_type = 2 THEN
							  14
						  WHEN d.ob_detail_type = 4 THEN
							  14.1
						  WHEN d.ob_detail_type = 3 THEN
							  14.2
						  WHEN d.ob_detail_type = 1 THEN
							  14.3
						  WHEN d.ob_detail_type = 5 THEN
							  14.4
						
						  WHEN a.bphid = 40 THEN
							  16

						  WHEN a.bphid = 7 AND a.old_regpid IS NOT NULL AND {$cek_kamar_bayi} IN (2,3) THEN -- kamar bayi
							  7.1
					   ELSE
						  a.bphid
					   END) = ".$bphid;
		$qty_bpr = $base->dbGetOne($sql);

		$qty += $qty_bpr;

		// check order lab (yang belum confirm)
		if($bphid==4)
		{
			$sql = "SELECT count(b.lodid)
					FROM laboratory_order_chem a
						 JOIN laboratory_order_chem_detail b ON a.locid = b.locid
						 LEFT JOIN person c ON a.doctor_id = c.pid
						 JOIN laboratory_param d ON b.lpid = d.lpid
					WHERE a.regpid = ".$regpid." 
							AND b.is_billed = false
							AND b.is_bill = true
							AND DATE(a.order_date) = '".$tgl_order."'
							AND b.lpid = ".$item_id." ";
			$qty_bpr = $base->dbGetOne($sql);

			$qty += $qty_bpr;
		}

		// check order rad (yang belum confirm)
		if($bphid==5)
		{
			$sql = "SELECT count(b.roid)
					FROM radiologi_order_mst a
						 JOIN radiologi_order b ON a.romid = b.romid
						 LEFT JOIN person c ON a.tester_id = c.pid
						 JOIN radiologi_setup d ON b.rsid = d.rsid
					WHERE a.regpid = ".$regpid."
							AND a.is_valid = false
							AND DATE(a.tgl_order) = '".$tgl_order."'
							AND b.rsid = ".$item_id." ";
			$qty_bpr = $base->dbGetOne($sql);

			$qty += $qty_bpr;
		}

				// check order rad (yang belum confirm)
		if($bphid==53)
		{
			$sql = "SELECT count(b.rtoid)
					FROM radio_therapy_order_mst a
						 JOIN radio_therapy_order b ON a.rtomid = b.rtomid
						 LEFT JOIN person c ON a.tester_id = c.pid
						 JOIN radio_therapy_setup d ON b.rtsid = d.rtsid
					WHERE a.regpid = ".$regpid."
							AND a.is_valid = false
							AND DATE(a.tgl_order) = '".$tgl_order."'
							AND b.rtsid = ".$item_id." ";
			$qty_bpr = $base->dbGetOne($sql);

			$qty += $qty_bpr;
		}

		// check hemodialisa (yang belum confirm)
		if($bphid==42)
		{
			$sql = "SELECT count(a.ptid)
					FROM hemodialisa_tindakan_list a
						 LEFT JOIN person c ON a.doctor_id = c.pid
						 JOIN poly_tdk_list d ON a.ptiid = d.ptiid
					WHERE a.regpid = ".$regpid."
							AND a.is_billed = false
							AND DATE(a.tgl_tindakan) = '".$tgl_order."'
							AND a.ptiid = ".$item_id." ";
			$qty_bpr = $base->dbGetOne($sql);

			$qty += $qty_bpr;
		}

		// check rehab medis / fisioterapi (yang belum confirm)
		if($bphid==48)
		{
			$sql = "SELECT count(b.ptid)
					FROM rehab_jangmed_order a
						 JOIN rehab_medik_tindakan_list b ON a.jmid = b.jmid
						 LEFT JOIN person c ON b.doctor_id = c.pid
						 JOIN poly_tdk_list d ON b.ptiid = d.ptiid
					WHERE a.regpid = ".$regpid."
							AND b.is_billed = false
							AND DATE(a.tgl_order) = '".$tgl_order."'
							AND b.ptiid = ".$item_id." ";
			$qty_bpr = $base->dbGetOne($sql);

			$qty += $qty_bpr;
		}

		// operasi
		if($bphid==10)
		{
			$sql = "SELECT count(d.otdkid)
					FROM or_order a
						 LEFT JOIN or_order_rencana_tdk d ON a.ooid = d.ooid
						 LEFT JOIN or_order_tdk b ON a.ooid = b.ooid AND d.otdkid = b.otdkid
						 LEFT JOIN person c ON a.doc_op = c.pid
					WHERE a.regpid = ".$regpid."
							AND b.ootid IS NULL -- orderan (belum ada tindakan dan belum masuk billing) 
							AND DATE(a.tgl_operasi) = '".$tgl_order."'
							AND d.otdkid = ".$item_id." ";
			$qty_bpr = $base->dbGetOne($sql);

			$qty += $qty_bpr;
		}


		// check obat (yang belum diresepkan)
		if($bphid==16)
		{
			$sql = "SELECT SUM(b.banyak)
					FROM transaksi_daily a
						 LEFT JOIN transaksi_daily_d b ON a.kode_trans = b.kode_trans
						 LEFT JOIN mst_barang e ON b.kode_brg = e.kode_brg
						 LEFT JOIN person c ON a.kode_dr = c.pid
						 LEFT JOIN transaksi d ON a.kode_trans = d.kode_trans_daily
					WHERE a.noreg = ".$regpid."
							AND b.status = '1' -- kalau resep elektronik carinya yang belum di stop aja, kalau udah stop, ambilnya ke bill_patient_row aja
							AND ('".$tgl_order."' BETWEEN DATE(b.tanggal_mulai) AND (DATE(b.tanggal_mulai) + ((b.duration::varchar)||' day')::INTERVAL))
							AND e.mbid = ".$item_id." ";		
			//$this->myprint_r($sql);	
			$qty_bpr = $base->dbGetOne($sql);

			$qty += $qty_bpr;
		}

       	die(json_encode($qty));
       	
	}/*}}}*/
	
	function sub_daftar_paket_pasien($base) /*{{{*/
	{	
		$base->db->debug = true;

		$regpid = $this->get_var('regpid');
		
		$tpl = $base->_get_tpl('daftar_paket_pasien.html');
		
		$tpl->defineDynamicBlock('row');
		
		$rs_reg = $base->dbquery("SELECT * 
									FROM regpatient a 
									WHERE a.regpid = ".$regpid);
		
		$pid 			= $rs_reg->fields['pid'];
		$is_inpatient 	= $rs_reg->fields['is_inpatient'];
		$reg_date 		= $rs_reg->fields['reg_date'];
		
		$def_hcid = $this->get_patient_default_hcid($base,$regpid);		
		
		$sql = "SELECT 	a.*,b.paket_nama,c.name_real as petugas_entri , d.bpid
				FROM paket_pasien a 
						LEFT JOIN paket_pasien_kunjungan e ON a.ppkid = e.ppkid
						LEFT JOIN bill_patient_row d ON a.ppid = d.bill_id AND d.bphid = 31, 
						paket_rawat b, person c
				WHERE a.prid=b.prid AND c.pid=a.create_id AND a.regpid=".$regpid."
				ORDER BY a.ppid";
		$rs  = $base->dbQuery($sql);

		$start	= $this->get_var('tgl1',date('d-m-Y'));		
		$tpl->assign(array(
        	'tgl1' => $start,        
    	));	
		
		if($rs->EOF)		
			$tpl->assign('row' , '<tr align="center"><td colspan="5">No Data</td></tr>');
			
		$no = 1;
		$list_ppkid = array();

		while(!$rs->EOF)
		{
			$hapus = '<a href="?mod=kasir_paket_detail&cmd=daftar_paket_pasien_delete&regpid='.$regpid.'&ppid='.$rs->fields['ppid'].'&'.MYSID.'" 
									onclick="if(!confirm(\'Apakah anda yakin?\')) return false;"><img src="images/cancel_admission.gif" border=0 alt="hapus" /></a>';
			
			if($rs->fields['ppkid']!='')
			{
				$jml_kunjungan = $base->dbgetone("SELECT COUNT(a.regpid) 
													FROM paket_pasien a, regpatient b 
													WHERE a.regpid = b.regpid AND 
															a.ppkid = ".$rs->fields['ppkid']." AND 
															b.reg_date <= '".$reg_date."'");

				$lanjutan = " [Kunjungan ke :".$jml_kunjungan."]";
				$list_ppkid[] = $rs->fields['ppkid'];	
			}
			else
				$lanjutan = "";

			$tpl->assignDynamic('row',array(
				'VNO'				=> $no,
				'VPAKET_NAMA'		=> $rs->fields['paket_nama'].$lanjutan,
				'VPETUGAS'			=> $rs->fields['petugas_entri'],
				'VFUNGSI'			=> ($rs->fields['bpid']!='') ? 'Billed' : $hapus,
			));
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
			$no++;
		}

		$cek_rdt = $base->dbgetone('select current_dept_nr from regpatient where regpid = '.$regpid);
		$addsql = $cek_rdt == 205 ? "and a.is_paket_radiotherapy = 't' " : '';

		$sql = "SELECT 	a.paket_nama,a.prid
				FROM paket_rawat a 				
				WHERE DATE('".$reg_date."') BETWEEN period_from AND period_to
				$addsql
				ORDER BY a.prid";
		$rs_pkt = $base->dbQuery($sql);
		$dropd_pkt = $rs_pkt->GetMenu2('add_prid',$add_prid,true,false,0, 'class="texbox" id="add_prid"');
		
		$sql = "SELECT a.class_name,a.hcid
				FROM hotel_class a
				WHERE a.hcid = ".$def_hcid."
				ORDER BY a.urutan";
		$rs_cls = $base->dbQuery($sql);
		$dropd_cls = $rs_cls->GetMenu2('add_hcid',$def_hcid,false,false,0, 'class="texbox" id=add_hcid');
			
		$tpl->assign(array(
			'REGPID'			=> $regpid,
			'DROPD_PAKET'		=> $dropd_pkt,
			'DROPD_KELAS'		=> $dropd_cls,
			'SID'				=> MYSID,
		));
		// paket kunjungan

		//$this->myprint_r($list_ppkid);
		if(!empty($list_ppkid)) 
		{
			$list_ppkid = implode(",", $list_ppkid);
			$sql_notin = " AND a.ppkid NOT IN (".$list_ppkid.") ";
		}

		$tpl->defineDynamicBlock('rowpaketkunjungan');
		$sql = "SELECT a.ppkid, a.prid, b.paket_nama, COUNT(c.ppid) as kunjunganke
				FROM paket_pasien_kunjungan a
						JOIN paket_rawat b ON a.prid = b.prid
						LEFT JOIN paket_pasien c ON a.ppkid = c.ppkid
				WHERE a.status = 0 AND a.pid = ".$pid."
						".$sql_notin."
				GROUP BY a.ppkid, a.prid, b.paket_nama
				ORDER BY a.ppkid";
		//$this->myprint_r($sql);
		$rspaket = $base->dbquery($sql);

		if($rspaket->EOF)
			$tpl->assign('rowpaketkunjungan','');

		while(!$rspaket->EOF)
		{
			$kunjunganke = $rspaket->fields['kunjunganke'] + 1;
			$tpl->assignDynamic('rowpaketkunjungan',array(
				'VPPKID' 		=> $rspaket->fields['ppkid'],
				'VPAKET' 		=> $rspaket->fields['paket_nama'],
				'VKUNJUNGAN'	=> $kunjunganke,
			));
			$tpl->parseConcatDynamic('rowpaketkunjungan');
			$rspaket->movenext();
		}
		// END - paket kunjungan

		$this->tpl = $tpl;
	} /*}}}*/
	
	function sub_daftar_paket_pasien_act($base) /*{{{*/
	{	
		#if($this->S['userdata']->pid == 1)$base->db->debug = true;
		
		$regpid = $this->get_var('regpid');
		$add_prid = $this->get_var('add_prid');
		$add_hcid = $this->get_var('add_hcid');
				
		$rs_reg = $base->dbquery("SELECT * 
									FROM regpatient a 
									WHERE a.regpid = ".$regpid);
		
		$pid			= $rs_reg->fields['pid'];
		$is_inpatient	= $rs_reg->fields['is_inpatient'];
		$ifirm_id		= $rs_reg->fields['ifirm_id'];
		$fgid 			= $this->get_patient_fgid($base,$regpid);

		$rs_paket = $base->dbquery('SELECT *, COALESCE(paket_nama_bill,paket_nama) as nama_paket
									FROM paket_rawat 
									WHERE prid = '.$add_prid);	
		$text_for_bill		= $rs_paket->fields['nama_paket'];	
		$coaid_in			= $rs_paket->fields['coaid'];
		$coaid_out			= $rs_paket->fields['coaid_out'];
		$is_paket_kunjungan = $rs_paket->fields['is_paket_kunjungan'];
		$jumlah_kunjungan 	= $rs_paket->fields['jumlah_paket_kunjungan'];

		$tgl1	= $this->get_var('tgl1',date('d-m-Y'));

		
		
		if($is_inpatient=='t' && $coaid_in =='')
		{
			die("<script language='javascript'>
					alert('Gagal menyimpan. Set COA rawat inap untuk paket ini.');
					window.location.replace('?mod=kasir_paket_detail&cmd=daftar_paket_pasien&regpid=".$regpid."&".MYSID."');
				</script>");
		}
		if($is_inpatient=='f' && $coaid_out =='')
		{
			die("<script language='javascript'>
					alert('Gagal menyimpan. Set COA rawat jalan untuk paket ini.');
					window.location.replace('?mod=kasir_paket_detail&cmd=daftar_paket_pasien&regpid=".$regpid."&".MYSID."');
				</script>");
		}
		
		// cek tarif
		$sql = "SELECT tarif
				FROM paket_tarif 
				WHERE prid=".$add_prid." AND hcid=".$add_hcid." AND fgid= ".$fgid;
		$rs_tarif = $base->dbQuery($sql);
		$tarif = $rs_tarif->fields['tarif'];
				
		if($tarif == '' || $tarif == 0)
		{
			die("<script language='javascript'>
					alert('Gagal menyimpan. Belum ada tarif untuk paket ini.');
					window.location.replace('?mod=kasir_paket_detail&cmd=daftar_paket_pasien&regpid=".$regpid."&".MYSID."');
				</script>");
		}
		
		$base->db->beginTrans();
		

		 $cek_order = $base->dbgetone("select a.regpid from paket_pasien a, regpatient c  where a.regpid = c.regpid AND c.pid = $pid AND a.prid = $add_prid");
          if($cek_order != '' && 1==2 /*BG-201991 FMR sesuai koordinasi dengan mas Ari meski ada paket yg sama di registrasi sebelumnya harusnya bisa di tambahkan di registrasi sekarang*/){
                        die('<script language="javascript">
					alert("Paket yang sama sudah ada untuk registrasi ini.");
					window.location.replace("?mod=kasir_paket_detail&cmd=daftar_paket_pasien&regpid='.$regpid.'&'.MYSID.'");</script>');
				
          }

		if($is_paket_kunjungan=='t')
		{
			// jika paket kunjungan masukkan ke paket_pasien_kunjungan
			$ppkid = $base->dbgetone("SELECT nextval('paket_pasien_kunjungan_ppkid_seq')");
			// var_dump($ppkid);die();
			$rec_kunj = array();
			$rec_kunj['ppkid'] 		= $ppkid;
			$rec_kunj['prid'] 		= $add_prid;
			$rec_kunj['pid'] 		= $pid;
			$rec_kunj['status'] 	= 0;
			$rec_kunj['regpid'] 	= $regpid;
			$rec_kunj['tgl_register_paket'] = $tgl1;
			$rec_kunj['create_id'] 	= $this->S['userdata']->pid;
			$rec_kunj['modify_id'] 	= $this->S['userdata']->pid;
			$rec_kunj['hcid'] 		= $add_hcid;
			$rec_kunj['ifirm_id'] 	= $ifirm_id;
			$rec_kunj['tarif'] 		= $tarif;
			$rec_kunj['jumlah_kunjungan'] = $jumlah_kunjungan;

			$rs_kunj = $base->dbquery("SELECT * FROM paket_pasien_kunjungan WHERE 1=2");

			$sqli = $base->db->getInsertSql($rs_kunj, $rec_kunj);

			$ok = $base->dbquery($sqli);
		}
		else
		{
			$ppkid = 'null';
		}

		// insert ke paket pasien
		$new_ppid = $base->dbgetone("SELECT nextval('paket_pasien_ppid_seq')");
		
		$rec = array();
		$rec['ppid']			= $new_ppid;
		$rec['regpid']			= $regpid;
		$rec['prid']			= $add_prid;
		$rec['text_for_bill']	= $text_for_bill;
		$rec['create_id']		= $_SESSION['userdata']->pid;
		$rec['modify_id']		= $_SESSION['userdata']->pid;
		$rec['hcid']			= $add_hcid;
		$rec['amount']			= $tarif;
		$rec['ppkid']			= $ppkid;
		
		$sql = "SELECT * FROM paket_pasien WHERE 1=2";
		$rs = $base->dbquery($sql);
		$sqli = $base->db->getInsertSQL($rs,$rec); 
		
		$ok = $base->dbquery($sqli);
		
		// insert ke bill_patient_row		
		$rec_p = array();
		$rec_p['regpid'] 		= $regpid;
		$rec_p['bphid'] 		= 31;
		$rec_p['bill_id'] 		= $new_ppid;
		$rec_p['coaid'] 		= ($is_inpatient=='t') ? $coaid_in : $coaid_out;
		$rec_p['amount'] 		= $tarif;
		$rec_p['potongan']		= 0;
		$rec_p['real_amount'] 	= $tarif;
		$rec_p['sales_rs'] 		= $tarif;
		$rec_p['sales_rs_orig'] = $tarif;
		$rec_p['numcount'] 		= 1;
		$rec_p['title'] 		= 'Paket Rawat';
		$rec_p['description'] 	= $text_for_bill;
		$rec_p['modify_id'] 	= $_SESSION['userdata']->pid;
		$rec_p['create_id'] 	= $_SESSION['userdata']->pid;		
		$rec_p['ifirm_id'] 		= $ifirm_id;
		$rec_p['fgid'] 			= $fgid;
		$rec_p['paket_id'] 		= $add_prid;
		$rec_p['base_id'] 		= $add_prid;

		$sql = "SELECT * FROM bill_patient_row WHERE 1=2";
		$rs  = $base->dbQuery($sql);
		$sql_i = $base->db->getInsertSql($rs, $rec_p);
		$ok  = $base->dbQuery($sql_i);
				
		if($base->db->debug)
		{
			$base->db->rollBackTrans();
			die('END OF DEBUG');
		}
		
		if($ok)
		{
			$error_msg = 'Data telah disimpan.';
			$base->db->commitTrans();
		}
		else
		{
			$base->db->rollBackTrans();	
			$error_msg = 'Data GAGAL disimpan.';
		}
			
		die("<script>alert('".$error_msg."'); window.opener.location.reload(); window.location.replace('?mod=kasir_paket_detail&cmd=daftar_paket_pasien&regpid=".$regpid."&".MYSID."');</script>");
	} /*}}}*/
	
	function sub_daftar_paket_pasien_lanjutkan_act($base) /*{{{*/
	{	
		//$base->db->debug = true;

		
		$regpid = $this->get_var('regpid');
		$ppkid = $this->get_var('ppkid');
				
		$rs_reg = $base->dbquery("SELECT * 
									FROM regpatient a 
									WHERE a.regpid = ".$regpid);
		
		$pid			= $rs_reg->fields['pid'];
		$is_inpatient	= $rs_reg->fields['is_inpatient'];

		$ok  = true;	
		$base->db->beginTrans();

		if(!empty($ppkid) && is_array($ppkid))
		{
			$sql_pkt = "SELECT * FROM paket_pasien WHERE 1=2";
			$rs_pkt  = $base->dbQuery($sql_pkt);

			$sql_bpr = "SELECT * FROM bill_patient_row WHERE 1=2";
			$rs_bpr  = $base->dbQuery($sql_bpr);

			foreach($ppkid as $row => $ppkidval)
			{
				$rskunj = $base->dbquery("SELECT * FROM paket_pasien_kunjungan WHERE ppkid = ".$ppkidval);
				$prid 			= $rskunj->fields['prid'];
				$hcid			= $rskunj->fields['hcid'];
				$ifirm_id		= $rskunj->fields['ifirm_id'];
				$fgid 			= $this->get_patient_fgid($base,$regpid);

				$rs_paket = $base->dbquery('SELECT *, COALESCE(paket_nama_bill,paket_nama) as nama_paket
											FROM paket_rawat 
											WHERE prid = '.$prid);	
				$text_for_bill		= $rs_paket->fields['nama_paket'];	
				$coaid_in			= $rs_paket->fields['coaid'];
				$coaid_out			= $rs_paket->fields['coaid_out'];
				$is_paket_kunjungan = $rs_paket->fields['is_paket_kunjungan'];
				$jumlah_kunjungan 	= $rs_paket->fields['jumlah_paket_kunjungan'];
				
				if($is_inpatient=='t' && $coaid_in =='')
				{
					die("<script language='javascript'>
							alert('Gagal menyimpan. Set COA rawat inap untuk paket ini.');
							window.location.replace('?mod=kasir_paket_detail&cmd=daftar_paket_pasien&regpid=".$regpid."&".MYSID."');
						</script>");
				}
				if($is_inpatient=='f' && $coaid_out =='')
				{
					die("<script language='javascript'>
							alert('Gagal menyimpan. Set COA rawat jalan untuk paket ini.');
							window.location.replace('?mod=kasir_paket_detail&cmd=daftar_paket_pasien&regpid=".$regpid."&".MYSID."');
						</script>");
				}
				
				// cek jumlah reg (update status selesai kalau sudah memenuhi jumlah kunjungan)
				$jml_reg = $base->dbgetone("SELECT COUNT(regpid) FROM paket_pasien WHERE ppkid = ".$ppkidval) + 1;
				if($jumlah_kunjungan == $jml_reg)
					$sqli_pkt[] = "UPDATE paket_pasien_kunjungan SET status = 1 WHERE ppkid = ".$ppkidval;

				// tarif lanjutan = 0
				$tarif = 0;
								
				// insert ke paket pasien
				$new_ppid = $base->dbgetone("SELECT nextval('paket_pasien_ppid_seq')");
				
				$rec = array();
				$rec['ppid']			= $new_ppid;
				$rec['regpid']			= $regpid;
				$rec['prid']			= $prid;
				$rec['text_for_bill']	= $text_for_bill;
				$rec['create_id']		= $_SESSION['userdata']->pid;
				$rec['modify_id']		= $_SESSION['userdata']->pid;
				$rec['hcid']			= $add_hcid;
				$rec['amount']			= $tarif;
				$rec['ppkid']			= $ppkidval;
						
				$sql = "SELECT * FROM paket_pasien WHERE 1=2";
				$rs = $base->dbquery($sql);
				$sqli = $base->db->getInsertSQL($rs,$rec); 
				
				$ok = $base->dbquery($sqli);
				
				// insert ke bill_patient_row		
				$rec_p = array();
				$rec_p['regpid'] 		= $regpid;
				$rec_p['bphid'] 		= 31;
				$rec_p['bill_id'] 		= $new_ppid;
				$rec_p['coaid'] 		= ($is_inpatient=='t') ? $coaid_in : $coaid_out;
				$rec_p['amount'] 		= $tarif;
				$rec_p['potongan']		= 0;
				$rec_p['real_amount'] 	= $tarif;
				$rec_p['sales_rs'] 		= $tarif;
				$rec_p['sales_rs_orig'] = $tarif;
				$rec_p['numcount'] 		= 1;
				$rec_p['title'] 		= 'Paket Rawat';
				$rec_p['description'] 	= $text_for_bill;
				$rec_p['modify_id'] 	= $_SESSION['userdata']->pid;
				$rec_p['create_id'] 	= $_SESSION['userdata']->pid;		
				$rec_p['ifirm_id'] 		= $ifirm_id;
				$rec_p['fgid'] 			= $fgid;
				$rec_p['paket_id'] 		= $prid;
				$rec_p['base_id'] 		= $prid;

				$sql = "SELECT * FROM bill_patient_row WHERE 1=2";
				$rs  = $base->dbQuery($sql);
				$sql_i = $base->db->getInsertSql($rs, $rec_p);
				$ok  = $base->dbQuery($sql_i);
			}
		}

		if($base->db->debug)
		{
			$base->db->rollBackTrans();
			die('END OF DEBUG');
		}
		
		if($ok)
		{
			$error_msg = 'Data telah disimpan.';
			$base->db->commitTrans();
		}
		else
		{
			$base->db->rollBackTrans();	
			$error_msg = 'Data GAGAL disimpan.';
		}
			
		die("<script>alert('".$error_msg."'); window.opener.location.reload(); window.location.replace('?mod=kasir_paket_detail&cmd=daftar_paket_pasien&regpid=".$regpid."&".MYSID."');</script>");
	} /*}}}*/

	function sub_daftar_paket_pasien_delete($base) /*{{{*/
	{	
		//$base->db->debug = true;
		$regpid = $this->get_var('regpid');
		$ppid = $this->get_var('ppid');
			
		// cek apakah sudah ada yang masuk bill
		// cek detail
		$cek_detail = $base->dbgetone("SELECT count(bprid) FROM bill_patient_row WHERE bpid IS NOT NULL AND regpid=".$regpid." AND ppid=".$ppid." ");			
		if($cek_detail > 0)
		{
			die("<script language='javascript'>
					alert('Gagal hapus. Detail paket sudah ada yang simpan bill.');
					window.location.replace('?mod=kasir_paket_detail&cmd=daftar_paket_pasien&regpid=".$regpid."&".MYSID."');
				</script>");
		}
		// cek paket
		$cek_paket = $base->dbgetone("SELECT count(bprid) FROM bill_patient_row WHERE bpid IS NOT NULL AND regpid=".$regpid." AND bill_id=".$ppid." ");			
		if($cek_paket > 0)
		{
			die("<script language='javascript'>
					alert('Gagal menyimpan. Paket sudah simpan bill.');
					window.location.replace('?mod=kasir_paket_detail&cmd=daftar_paket_pasien&regpid=".$regpid."&".MYSID."');
				</script>");
		}
		
		$base->db->beginTrans();
		
		// update item_type jadi null
		$sql_u = "UPDATE bill_patient_row
					SET item_type = NULL
					WHERE regpid=".$regpid." AND ppid IS NULL";
		$ok = $base->dbquery($sql_u);

		// balikin detail bill yang sudah masuk paket
		// ngga usah ditambah cost_jp_orig, cost_other_orig, sales_bahp_orig karena sudah bagian dari sales_rs_orig
		
		$sql_u = "UPDATE bill_patient_row
					SET ppid = NULL,
						is_paket = 'f',
						cost_dr = cost_dr_orig,
						cost_jp = cost_jp_orig,
						cost_other = cost_other_orig,
						sales_bahp = sales_bahp_orig,
						sales_rs	= sales_rs_orig,
						amount = coalesce(cost_dr_orig,0) + coalesce(sales_rs_orig,0),
						sales_paket = 0,
						coaid_paket_sales = NULL,
						coaid_paket_cost = NULL,
						item_type = NULL
					WHERE regpid=".$regpid." AND ppid=".$ppid." ";		
		$ok = $base->dbquery($sql_u);
		
		// hapus biaya administrasi yang masuk paket 
		$sql_u = "DELETE FROM bill_patient_row WHERE regpid=".$regpid." AND bphid=24 ";		
		$ok = $base->dbquery($sql_u);
		
		// update status menjadi aktif (kecuali yang di tutup)
		$ppkid = $base->dbgetone("SELECT ppkid FROM paket_pasien WHERE ppid=".$ppid." ");
		if($ppkid!='')
		{	
			$sql_u = "UPDATE paket_pasien_kunjungan
						SET status = 0
						WHERE status <> 2 AND ppkid=".$ppkid;		
			$ok = $base->dbquery($sql_u);
		}

		// hapus paket 
		$sql_u = "DELETE FROM bill_patient_row WHERE regpid=".$regpid." AND bill_id=".$ppid." ";		
		$ok = $base->dbquery($sql_u);
		$sql_u = "DELETE FROM paket_pasien WHERE ppid=".$ppid." ";		
		$ok = $base->dbquery($sql_u);

		// hapus paket_pasien_kunjungan kalau registrasi pertama
		$sql_u = "DELETE FROM paket_pasien_kunjungan WHERE regpid=".$regpid." ";		
		$ok = $base->dbquery($sql_u);
		
		if($base->db->debug)
		{
			$base->db->rollBackTrans();
			die('END OF DEBUG');
		}
		
		if($ok)
		{
			$error_msg = 'Data telah disimpan.';
			$base->db->commitTrans();
		}
		else
		{
			$base->db->rollBackTrans();	
			$error_msg = 'Data GAGAL disimpan.';
		}
			
		die("<script>alert('".$error_msg."'); window.opener.location.reload(); window.location.replace('?mod=kasir_paket_detail&cmd=daftar_paket_pasien&regpid=".$regpid."&".MYSID."'); window.opener.opener.location.reload();</script>");
	} /*}}}*/
	
	
		function sub_list_hasil_calculate($base) /*{{{*/
		{
			//$base->db->debug = true;
			$tpl = $base->_get_tpl('paket_detail_hasil_calculate.html');
			$tpl->defineDynamicBlock('row');
			$regpid = $this->get_var('regpid');
			$pid = $this->get_var('pid');
			$clearpick = $this->get_var('clearpick');
			
			if($clearpick=='yes')  $_SESSION['data_paket_pick'] = array();
			
			$dp = new dateparse;
			
			$curr_fgid = $base->dbGetOne("SELECT COALESCE(b.fgid,1) 
										  FROM regpatient a LEFT JOIN insurance_firm b ON a.ifirm_id = b.ifirm_id
										  WHERE a.regpid=".$regpid." ");		
			
			if($curr_fgid)	
				$tpl->assign(array(
					'DISPKELASJAMIN' => 'style="display:none"',
				));
			
			// COMBO KELAS
			$rs_hcid = $base->dbquery("SELECT COALESCE(b.hcid,0) as hcid, class_name
										  FROM regpatient a, vhotel_allbed b 
										  WHERE a.regpid=".$regpid." AND a.current_bed_nr=b.hbid");
			$curr_hcid = $rs_hcid->fields['hcid'];
			$curr_class_name = $rs_hcid->fields['class_name'];
			
			$sqlk = "SELECT class_name,hcid FROM hotel_class ORDER BY urutan";
			$rsk = $base->dbquery($sqlk);
			$sjp  = $rsk->getMenu2('sjp',$curr_hcid,true,false,0,'id="sjp" class="textbox"');
			
			$sqlpaket = "SELECT text_for_bill,ppid FROM paket_pasien WHERE regpid=".$regpid." ORDER BY text_for_bill";
			$rspaket = $base->dbquery($sqlpaket);
			$cmbpaketada  = $rspaket->getMenu2('pickppid','',true,false,0,'id="pickppid" class="textbox"');
			
			// STATIC
			$tpl->assign(array(
				'TITLE'		=> 'DETAIL PAKET',
				'VREGPID'	=> $this->get_admit_id($regpid),
				'REGPID'	=> $regpid,
				'PID'			=> $pid,
				'SID'			=> MYSID,
				
				'Data Pasien' => $base->getLang('Data Pasien'),
				'No. RM' => $base->getLang('No. RM'),
				'Nama Pasien' => $base->getLang('Data Pasien'),
				'No.Registrasi' => $base->getLang('No.Registrasi'),
				'Jaminan Kelas Perawatan' => $base->getLang('Jaminan Kelas Perawatan'),
				'Fungsi' => $base->getLang('Fungsi'),
				'Tambahkan Selisih Biaya Obat Operasi' => $base->getLang('Tambahkan Selisih Biaya Obat Operasi'),
				'Tambahkan Selisih Operasi dengan Penyulit' => $base->getLang('Tambahkan Selisih Operasi dengan Penyulit'),
				'Tambahkan Selisih Biaya Operasi Cyto' => $base->getLang('Tambahkan Selisih Biaya Operasi Cyto'),
				
				'NO' => $base->getLang('NO'),
				'TTARIF' => $base->getLang('TARIF'),
				'TSKB' => $base->getLang('SKB'),
				'TIUR BAYAR' => $base->getLang('IUR BAYAR'),
				'WAKTU TINDAKAN' => $base->getLang('WAKTU TINDAKAN'),
				'ITEM' => $base->getLang('ITEM'),
				'UPDATE STAT' => $base->getLang('UPDATE STAT'),
				'QTY' => $base->getLang('QTY'),
				'HARGA' => $base->getLang('HARGA'),
				'DIJAMIN' => $base->getLang('DIJAMIN'),
				'WAJIB BAYAR' => $base->getLang('WAJIB BAYAR'),
				'FUNGSI' => $base->getLang('FUNGSI'),
				'Tambahkankepaket'	=> $base->getLang('Tambahkan ke paket ini'),
				'ADD'				=> $base->getLang('Tambahkan'),
				
				'SELISIH'		=> $base->getLang('SELISIH KELAS'),
				'UMUM'			=> $base->getLang('U-U'),
				'JAMIN'			=> $base->getLang('U-J'),
				
				'NORM'			=> $this->get_medical_record_id($pid),
				'NAME_REAL'		=> $this->_get_patient_name($base,$pid),
				'SJP'			=> $sjp,
				'KELAS'			=> $base->getLang('Kelas'),
				'VKELAS'		=> $curr_class_name,
				'CMBPAKETADA'	=> $cmbpaketada,
				
			));
			
			// Sarkodan
			// Inisialisasi paket yg digunakan oleh pasien. udah support lebih dari 1 paket.
			$sql = "SELECT a.*, d.* 
					FROM paket_rawat a, paket_pasien d
						LEFT JOIN bill_patient_row b ON d.regpid = b.regpid AND b.bphid = 31 AND d.ppid = b.bill_id
					WHERE d.prid=a.prid AND d.regpid=".$regpid." AND b.bpid IS NULL
					ORDER BY a.prioritas ";
			$rs  = $base->dbQuery($sql);
			
			if($rs->EOF)
			{
				//$tpl->assign('row' , '<tr align="center"><td colspan="5">Tidak Ada Data</td></tr>');
				//$this->tpl = $tpl;
				//exit; // nothing to process
			}	
		
      $nourut = 1;
			$_SESSION['data_paket']['no'] = 1;
			$_SESSION['data_paket']['bprid'] = array();
			while(!$rs->EOF)
			{
				$tpl->assignDynamic('row',array(
					'TPL_PAKET_DETAIL'	=> array($this->sub_paket_generator($base, $rs->fields['ppid'], $nourut),'template'),
				));
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();	
			} // end while(!$rs->EOF)
			
			// paket MCU			
			$sql = "SELECT * FROM bill_patient_row WHERE regpid=".$regpid." AND bphid = 32";
			$rs  = $base->dbQuery($sql);
			while(!$rs->EOF)
			{
				$tpl->assignDynamic('row',array(
					'TPL_PAKET_DETAIL'	=> array($this->sub_paket_MCU_generator($base, $nourut, $rs->fields['bill_id']),'template'),
				));
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();	
			}

			$tpl->assignDynamic('row',array(
					'TPL_PAKET_DETAIL'	=> array($this->sub_list_bill_patient($base, $nourut),'template'),
			));
			$tpl->parseConcatDynamic('row');
			
						
			/*$tpl->assignDynamic('row',array(
					'TPL_PAKET_DETAIL'	=> array($this->sub_list_bill_patient_non_askes($base),'template'),
			));
			$tpl->parseConcatDynamic('row');*/

			//$bill_created = $this->is_bill_created($base);
			//if($bill_created)
			//{
			//	$submit = '';
			//}
			//else
			//{
				$submit = "";
				$is_mcu = $base->dbGetOne("select case when current_dept_nr = 27 then 't' else 'f' end from regpatient where regpid = $regpid");        
				if($is_mcu<>'t')
					$submit .= '<input type="button" name="morepaket" id="morepaket" value="Tambah/Hapus Paket" class="btn btn-default" onClick="window.location.replace(\'?mod=kasir_paket_detail&cmd=paket_pasien_list&regpid='.$regpid.'&pid='.$pid.'&'.MYSID.'\');">';
					
				$submit .= '<input type="submit" name="button" id="button" value="Simpan" class="btn btn-primary" /> &nbsp;';
			//}
			$tpl->assign(array(
				'SUBMIT'		=> $submit,
				//'VJUMLINE'	=> $_SESSION['data_paket']['no'] - 1,
        'VJUMLINE'  => $nourut,
				'SID'				=> MYSID,
			));
			
			unset($_SESSION['data_paket']['bprid']);
			$this->tpl = $tpl;
		} /*}}}*/
		
	function sub_paket_generator($base, $ppid, &$nourut) /*{{{*/
	{
		    //$base->db->debug = true;
			$tpl = $base->_get_tpl('paket_detail_template.html');
			$tpl->defineDynamicBlock(array('row'));
			$regpid = $this->get_var('regpid');
			$ifirm_id = $this->get_firm_id_by_reg($base,$regpid);
			$fgid = $this->get_patient_fgid($base,$regpid);
			$pid = $this->get_var('pid');
			$hcid = $this->get_var('hcid');
			$dp = new dateparse;
						
			// STATIC
			$tpl->assign(array(
				'TITLE'			=> 'DETAIL PAKET',
				'SHAREDR'		=> 'Share DR',
				'VIEWPICK'		=> 'none',
			));
			
			$sql_info = "SELECT a.reg_date,DATE(a.reg_date) AS date_reg_date,b.prid, b.hcid,
								(CASE WHEN a.ifirm_id = 0 or a.ifirm_id IS NULL THEN
									1
								ELSE
									c.fgid
								END) as fgid,
								b.is_processed,
								(CASE WHEN text_for_bill IS NULL OR text_for_bill = '' THEN
									(SELECT x.paket_nama_bill FROM paket_rawat x WHERE x.prid = b.prid)
								ELSE
				                    text_for_bill
                                END) as text_for_bill, 
                                b.tanggal
						 FROM regpatient a LEFT JOIN insurance_firm c ON a.ifirm_id = c.ifirm_id,paket_pasien b 
						 WHERE a.regpid=b.regpid AND b.ppid=".$ppid;
			
			$rs_info = $base->dbQuery($sql_info);	
			$is_processed = $rs_info->fields['is_processed'];
			$prid = $rs_info->fields['prid'];
			$hcid = $rs_info->fields['hcid'];
			
			$text_for_bill = $rs_info->fields['text_for_bill'];
			
			$bill_created = $this->is_bill_created($base);
								
			if($is_processed=='f' && $bill_created==false)
			{
			
				// Inisialisasi paket yg digunakan oleh pasien. baru support 1 paket saja. belum didisain untuk multiple paket
				$sql = "SELECT *
						FROM paket_rawat a, paket_rawat_detail b
						WHERE a.prid=b.prid AND a.prid=".$prid." AND b.hcid=".$hcid." AND b.fgid=".$fgid."
						";
				$rs  = $base->dbQuery($sql);
				//echo '<pre>'.$sql."</pre>\n\n";
				$reg_date = $rs_info->fields['date_reg_date'];
				$now_date = date("Y-m-d");
				$exp_reg_date = explode("-",$reg_date);
				$bprid_tobe_paket = array();
								
				while(!$rs->EOF)
				{
					
					$sisa = $rs->fields['pakai'];
					
					if($rs->fields['bphid']==14.1 || $rs->fields['bphid']==14.2 || $rs->fields['bphid']==14.3 || $rs->fields['bphid']==14.4)  // kalo persalinan
						$sql_bphid = " = 14 ";
					if($rs->fields['bphid']==16)  // kalo obat
						$sql_bphid = " IN (16,29,30,40) ";
					else
						$sql_bphid = " = ".$rs->fields['bphid']." ";
					
					$imp_bprid_tobe_paket = "";
					if($rs->fields['satuan_quota']=='h') // untuk yg jatah detil paketnya perhari. kode satuan = 'h'
					{
						$daftar_date = array();
						
						$daftar_date = unserialize($rs_info->fields['tanggal']);
						
						if(empty($daftar_date))						
						{
							$rs_date = $base->dbquery("SELECT DISTINCT date(input_date) as input_date
													   FROM bill_patient_row 
													   WHERE regpid = ".$regpid." AND bphid ".$sql_bphid." ");
							while(!$rs_date->EOF)
							{
								$daftar_date[] = $rs_date->fields['input_date'];
								$rs_date->movenext();
							}
						}
										
						if(!empty($daftar_date))
						{
							foreach($daftar_date as $k => $v)
							{													
								$imp_bprid_tobe_paket = implode(",",$_SESSION['data_paket']['bprid']);
								
								//echo $rs->fields['bphid'].":".$rs->fields['item_id']."<br>";
								
								// cek di setiap hari perawatan. jika ada item yg harus masuk paket maka masukin ke variable $bprid_tobe_paket[]
								$sql = "SELECT 	a.bprid, a.numcount,
												(CASE WHEN a.bphid <> 11 AND a.bphid <> 10 AND a.bphid <> 12 THEN
														a.bill_id 
												 ELSE
														(CASE WHEN a.bphid <> 12 THEN
															(SELECT ooid FROM or_order_dokter WHERE oodid = a.bill_id)
														ELSE
															(SELECT ooid FROM or_order_alat WHERE ooaid = a.bill_id)																	
														END)
												 END) as bill_id
										FROM 		bill_patient_row a 
										WHERE 	bphid ".$sql_bphid." AND a.base_id=".$rs->fields['item_id']." AND regpid=".$regpid." AND bpid IS NULL 
														AND a.is_paket='f'
														AND DATE(a.input_date)='".$v."'
														AND a.bphid<>29 
														AND a.bpid IS NULL
														AND a.pdid IS NULL
														";
								$sql .= (!empty($imp_bprid_tobe_paket))?" AND a.bprid NOT IN(".$imp_bprid_tobe_paket.")":"";
								$sql .= "				ORDER BY a.input_date ";
								if($rs->fields['bphid'] != 14)
								// && $rs->fields['bphid'] != 9 && $rs->fields['bphid'] != 10 && $rs->fields['bphid'] != 11 && $rs->fields['bphid'] != 12)
								{
										$sql .= " LIMIT ".$rs->fields['pakai']." ";
								}
									
								//echo '<pre>'.$sql."</pre>\n\n";
								$rs_h = $base->dbQuery($sql);
								
								$last_bill_id = $rs_h->fields['bill_id'];
								
								while(!$rs_h->EOF)
								{						
									$now_bill_id = $rs_r->fields['bill_id'];
									/*if($last_bill_id != $now_bill_id && ($rs->fields['bphid'] == 9 || $rs->fields['bphid'] == 10 || $rs->fields['bphid'] == 11 || $rs->fields['bphid'] == 12)) // 14 persalinan
									{	
										$now_bill_id = '';
										break;
									}*/
									// simpen dulu bprid untuk proses selanjutnya
									$bprid_tobe_paket[] = $rs_h->fields['bprid'];
									$_SESSION['data_paket']['bprid'][] = $rs_h->fields['bprid'];
																					
									$last_bill_id = $rs_h->fields['bill_id'];
									$rs_h->moveNext();
								}
							}	//end foreach
						} //end if
					} // end. if($rs->fields['satuan_quota']=='h')
					else // untuk yg jatah detil paketnya per perawatan/registrasi. kode satuan = 'r'
					{
						$imp_bprid_tobe_paket = implode(",",$_SESSION['data_paket']['bprid']);
												
						$sql = "SELECT 	a.bprid, a.numcount,
											(CASE WHEN a.bphid <> 11 AND a.bphid <> 10 AND a.bphid <> 12 THEN
													a.bill_id 
											 ELSE
													(CASE WHEN a.bphid <> 12 THEN
														(SELECT ooid FROM or_order_dokter WHERE oodid = a.bill_id)
													ELSE
														(SELECT ooid FROM or_order_alat WHERE ooaid = a.bill_id)																	
													END)
											 END) as bill_id
								FROM 		bill_patient_row a 
								WHERE 	bphid ".$sql_bphid." AND a.base_id=".$rs->fields['item_id']." AND regpid=".$regpid." AND bpid IS NULL 
												AND a.is_paket='f'
												AND a.bphid<>29
													AND a.bpid IS NULL
														AND a.pdid IS NULL
												";
						$sql .= (!empty($imp_bprid_tobe_paket))?" AND a.bprid NOT IN(".$imp_bprid_tobe_paket.")":"";
						$sql .= "					ORDER BY a.input_date";
						if($rs->fields['bphid'] != 14)
						// && $rs->fields['bphid'] != 9 && $rs->fields['bphid'] != 10 && $rs->fields['bphid'] != 11 && $rs->fields['bphid'] != 12)
						{
								$sql .= " LIMIT ".$rs->fields['pakai']." ";
						}
						
						//echo "<pre>".$sql."</pre><br><br>\n\n";
						
						$rs_r = $base->dbQuery($sql);
						
						$last_bill_id = $rs_r->fields['bill_id'];
						
						while(!$rs_r->EOF)
						{								
							$now_bill_id = $rs_r->fields['bill_id'];
							
							if($last_bill_id != $now_bill_id && $rs->fields['bphid'] == 14)
							{	
								$cek_dokter_pengganti = $base->dbgetone("SELECT b.doc_ref 
																		 FROM ob_order_detail a, ob_order b 
																		 WHERE a.oboid = b.oboid AND a.ob_detail_type IN (2,6) AND a.obodid = ".$now_bill_id);
																		 
								if($cek_dokter_pengganti=='')
								{
									$now_bill_id = '';
									break;
								}
								else
									$sisa = 1;
							}
																								
							// simpen dulu bprid untuk proses selanjutnya
							if($sisa > 0)
							{
								$bprid_tobe_paket[] = $rs_r->fields['bprid'];
								$_SESSION['data_paket']['bprid'][] = $rs_r->fields['bprid'];							
							}
							
							$sisa = $sisa - $rs_r->fields['numcount'];
							
							$last_bill_id = $rs_r->fields['bill_id'];
							
							$rs_r->moveNext();
						}
					}
					
					$rs->moveNext();
					
				} // end while(!$rs->EOF)
			} // end if($is_processed=='f')
						
			//echo '<pre>';
			//print_r($_SESSION['data_paket_pick']);
			//echo '</pre>';
						
			//**************** START processing bprid further **********************
			$imp_bprid_tobe_paket = @implode(",",$bprid_tobe_paket);			
			//echo $imp_bprid_tobe_paket.'<br>';
			
			// yang di ambil dari fasilitas pick
			$pickppid = $this->get_var('pickppid');
			if($ppid==$pickppid)
			{
				$mypickchk = $this->get_var('mypickchk');							
				$mypickarray = explode(",",$mypickchk);
				foreach($mypickarray as $aa => $bb)
				{
					if($bb!='')
					{
						$_SESSION['data_paket_pick'][$ppid][$bb] = $bb;
					}
				}				
			}
			
			// yang udah di ambil sebelumnya dari fasilitas pick (disimpan di session)	
			if(is_array($_SESSION['data_paket_pick'][$ppid]))
			{
				foreach($_SESSION['data_paket_pick'][$ppid] as $cc => $dd)
				{
					if($dd!='')
					{
						$bprid_tobe_paket[] = $dd;
						$_SESSION['data_paket']['bprid'][] = $dd;
					}
				}
				
				$myallpickchk = implode(",",$_SESSION['data_paket_pick'][$ppid]);
				if($imp_bprid_tobe_paket!='')
					$imp_bprid_tobe_paket = $imp_bprid_tobe_paket.','.$myallpickchk;
				else
					$imp_bprid_tobe_paket = $myallpickchk;
			}
			
			//echo $imp_bprid_tobe_paket;
			
			$sql = "SELECT a.* 
							FROM bill_patient_row a
							WHERE a.regpid=".$regpid." ";
			$sql .= ($bill_created)?"":"				AND a.bpid IS NULL ";
			//$sql .= "				AND ((a.is_paket='t' AND a.ppid=".$ppid.") ";
			$sql .= "				AND ((a.item_type=1 AND a.ppid=".$ppid.") ";
			$sql .= (!empty($imp_bprid_tobe_paket))?"OR a.bprid IN (".$imp_bprid_tobe_paket.")":"";
			$sql .= "			
								) 
								AND a.bphid<>29
								AND a.bphid<>43
								AND a.bpid IS NULL
								AND a.pdid IS NULL
							ORDER BY a.input_date,a.base_id
										";
			//echo '<pre>'.$sql."</pre><br><br>";
			$rs = $base->dbQuery($sql);
			if($rs->EOF)
			{
				$tpl->assign('row' , '<tr align="center"><td colspan="5">Data belum ada</td></tr>');
			}
			
			$pakai = array();
			
			while(!$rs->EOF)
			{				
				// *** Untuk model baru
				$amount = round($rs->fields['amount'] + $rs->fields['potongan'] + $rs->fields['discount']);
						
				if($is_processed=='t')
				{					
					if($rs->fields['ppid']=='') // untuk yang masih belum di proses (tambahan di belakang)
					{
						$currskb = round($rs->fields['skb']);
						$curriur = round($rs->fields['amount']- $rs->fields['skb']);
						
						$newskb = 0;
						$newiur = 0;
					}
					else
					{
						$currskb = round($rs->fields['skb']);
						$curriur = round($rs->fields['amount']- $rs->fields['skb']);
						
						$newskb = 0;
						$newiur = round($rs->fields['amount']);
					}
					
				}
				else
				{
					$currskb = round($rs->fields['skb']);
					$curriur = round($rs->fields['amount']- $rs->fields['skb']);
					
					$newskb = 0;
					$newiur = 0;
				}
				
				$bphid_info[29] = ' [OP]';
				$bphid_info[30] = ' [OP Bayi]';
				
				if($rs->fields['bpid']!='')
					$is_billed = 't';
				
				$telahpakai[$rs->fields['base_id']] += $rs->fields['numcount'];
				
				if($rs->fields['base_id']=='') $rs->fields['base_id'] = -1;
									
				if($rs->fields['bphid'] == 10 || $rs->fields['bphid'] == 11 )				
				{
					if($rs->fields['title'] == 'Dokter Asisten')
						$cost_dr_bphid = '10.1';
					elseif($rs->fields['title'] == 'resusitator')
						$cost_dr_bphid = '10.2';
					elseif($rs->fields['title'] == 'Ass. anasthesi')
						$cost_dr_bphid = '11.1';
					else
						$cost_dr_bphid = $rs->fields['bphid'];
					
				}
				else
					$cost_dr_bphid = $rs->fields['bphid'];
								
				$rs_detail = $base->dbquery("SELECT cost_dr ,pakai, prdid
											FROM paket_rawat_detail 
											WHERE prid = ".$prid." AND
												  bphid = ".$cost_dr_bphid." and
												  hcid = ".$hcid." AND
												  fgid = ".$fgid." AND
												  item_id = ".$rs->fields['base_id']);
				
				$cek_dokter_pengganti = '';
				
				if($rs->fields['bphid']==14)
				{					
					$cek_dokter_pengganti = $base->dbgetone("SELECT b.doc_ref 
															 FROM ob_order_detail a, ob_order b 
															 WHERE a.oboid = b.oboid AND a.ob_detail_type IN (2,6) AND a.obodid = ".$rs->fields['bill_id']);
				}
				
				if($cek_dokter_pengganti != '' && $rs->fields['bphid']==14) // untuk persalinan dengan dokter pengganti
				{				
					$cost_dr = $rs_detail->fields['cost_dr'] * 0.5;
					$jmlpaket = $rs_detail->fields['pakai'] * 0.5;
				}
				else
				{				
					//jika tidak ada di master paket, ambil dari bill_patient_row
					if($rs_detail->fields['prdid']=='')
						$cost_dr = $rs->fields['cost_dr_orig'];
					else
						$cost_dr = $rs_detail->fields['cost_dr'];
						
					$jmlpaket = $rs_detail->fields['pakai'];
				}
				
				$harga = $rs->fields['amount']+$rs->fields['discount']+$rs->fields['amount_orig']+$rs->fields['discount_orig'];
				
				if(is_array($_SESSION['data_paket_pick'][$ppid]))
				{
					if($rs->fields['bphid']==16 && !in_array($rs->fields['bprid'],$_SESSION['data_paket_pick'][$ppid]))
					{					
						if($telahpakai[$rs->fields['base_id']] > $jmlpaket)
						{				
							$dipakai = 	$rs->fields['numcount'] - ($telahpakai[$rs->fields['base_id']] - $jmlpaket);
							
							$_SESSION['data_paket']['lebih'][$rs->fields['bprid']]['jumlah'] = $rs->fields['numcount'] - $dipakai;
							
							$cost_dr = ($dipakai/ $rs->fields['numcount']) * $cost_dr;
							$harga = ($dipakai/ $rs->fields['numcount']) * $harga;
							$amount = ($dipakai/ $rs->fields['numcount']) * $amount;
							
							$currskb = ($dipakai/ $rs->fields['numcount']) * $rs->fields['amount'];
							$curriur = ($dipakai/ $rs->fields['numcount']) * $rs->fields['skb'];
							
							$newskb = ($dipakai/ $rs->fields['numcount']) * $newskb;
							$newiur = ($dipakai/ $rs->fields['numcount']) * $newiur;
							$rs->fields['numcount'] = $dipakai;
							
							$is_parsial = true;
						}
						else
						{
							$is_parsial = false;
						}
					}				
				}
				//echo $cost_dr.'<br>';
				
				$tpl->assignDynamic('row',array(
					'VNO'					=> $_SESSION['data_paket']['no'],
					'BPRID'					=> ($is_parsial) ? '-'.$rs->fields['bprid'] : $rs->fields['bprid'],
					'PPID'					=> $ppid,
					'VOLD_IS_PAKET'			=> $rs->fields['is_paket'],
					'VORDERDATE'			=> $dp->dbtstamp2stringlong($rs->fields['input_date']),
					'VITEM'					=> $rs->fields['description'].$bphid_info[$rs->fields['bphid']],
					'VSHAREDR'				=> ($cost_dr =='') ? number_format($rs->fields['cost_dr'],0,',','') : number_format($cost_dr,0,',',''),
					'VQTY'					=> round($rs->fields['numcount'],0),
					'VTARIF'				=> $this->format_money2($base, $harga),
					'CHECKED'				=> $checked,
					'DISABLED'				=> $disabled,
					'TOBE_PAKET'			=> $dropdown_pkt2,
					'VOLD_ITEM_ASKES'		=> '',
					'CHECKED_ITEM_ASKES_T'	=> '',
					'CHECKED_ITEM_ASKES_F'	=> '',
					'DISABLED_IA'			=> 'disabled',
					'DISP_IA'				=> 'none',
					'DISABLEPAKET'			=> 'disabled="disabled"',
					'READOPAKET'			=> 'readonly="readonly"',
					'VDISP'					=> '',
					'VDISPEDIT'				=> ($bill_created) ? 'none' : '',
					
					'LASTMODE'				=> 1,
					'NEWMODE'				=> 1,
					'VAMOUNT'				=> $this->format_money2($base,$amount),
					
					'CURRSKB'				=> $currskb,
					'CURRIUR'				=> $curriur,
					
					'NEWSKB2'				=> $newskb,
					'NEWIUR2'				=> $newiur,
					'PPID'					=> $ppid,
					'ISMCU'					=> 'f',
				));
				
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
				$_SESSION['data_paket']['no']++;
			}

      		$nourut = $_SESSION['data_paket']['no'] - 1;
			
			$sql = "SELECT paket_nama FROM paket_rawat WHERE prid=".$prid;
			$nama_paket = $base->dbGetOne($sql);
			$nama_paket = $text_for_bill;
			if($is_processed=='t')
				$nama_paket.=' (Sudah proses)';
			
			$sql = "SELECT is_sub_paket FROM paket_rawat WHERE prid=".$prid;
			$is_sub_paket = $base->dbGetOne($sql);				
				
			$sql = "SELECT (b.amount + b.discount) AS tarif
						 ,(b.discount) AS total_skb
						 ,qty
						 , class_name
					FROM   paket_tarif a, paket_pasien b, hotel_class c
					WHERE  a.prid=b.prid AND b.ppid=".$ppid." AND a.hcid=b.hcid AND a.hcid=c.hcid AND a.fgid= ".$fgid;
			$rs_info3 	= $base->dbQuery($sql);
			
			$tarif 			= $rs_info3->fields['tarif'];
			$total_skb 	= $rs_info3->fields['total_skb'];
			$iurbayar 	= $tarif - $total_skb;
			$qty 				= $rs_info3->fields['qty'];
						
			$tpl->assign(array(
				'PPID'				=> $ppid,	
				'DISPEDIT'			=> ($is_sub_paket=='t') ? 'style="display:none"' : '',
				'VPAKET_NAME'		=> $nama_paket.' ['.$rs_info3->fields['class_name'].']',
				'VTARIF'			=> "Rp. ".$this->format_money2($base,$tarif)." (".$qty.")",
				'SKB'				=> "Rp. ".$this->format_money2($base,$total_skb),
				'IURBAYAR'			=> "Rp. ".$this->format_money2($base,$iurbayar),
				'VJUMLINE'			=> $no-1,
				'SID'				=> MYSID,
				'JAMINKELAS'		=> '',
				'VDISPEDIT'			=> '',
				'VDISPEDIT'			=> ($is_billed=='t') ? 'none' : '',
				'DISP_IA'			=> 'none',
				'VDISP'				=> '',				
			));
			return $tpl;
	} /*}}}*/
	
	function sub_paket_MCU_generator($base, &$nourut, &$ppid) /*{{{*/
	{
		#$base->db->debug = true;
			$tpl = $base->_get_tpl('paket_detail_template.html');
			$tpl->defineDynamicBlock(array('row'));
			$regpid = $this->get_var('regpid');
			$pid = $this->get_var('pid');
			$dp = new dateparse;
			
			$bill_created = $this->is_bill_created($base);
			
			if(is_array($_SESSION['data_paket']['bprid']))
				$imp_item_paket = implode(",",$_SESSION['data_paket']['bprid']);
			
			$ifirm_id = $this->get_firm_id_by_reg($base,$regpid);
			$fgid = $this->get_patient_fgid($base,$regpid);
					
			$yglebih = array();
			
			// cek ada obat yang berlebih atau ngga?
			if(!empty($_SESSION['data_paket']['lebih']))
			{
				foreach($_SESSION['data_paket']['lebih'] as $k => $jml)
				{
					$yglebih[] = $k;
				}
			}
			
			$yanglebih = implode(",",$yglebih);
			
			if($yanglebih=='') $yanglebih=0;
				
			// tampilin semua bill yg masuk paket MCU
			$sql = "SELECT 	a.* -- ,COALESCE(xy.is_dijamin,'f') AS is_dijamin
							FROM 		bill_patient_row a
											LEFT JOIN (SELECT x.kode_trans_d,x.is_dijamin 
																 FROM transaksi_d x,transaksi y 
																 WHERE x.kode_trans=y.kode_trans AND 
																 			 y.noreg=".$regpid." AND x.is_dijamin='t') xy
							        ON (xy.kode_trans_d=a.bill_id AND a.bphid=16)
							WHERE 	a.regpid=".$regpid." AND 
											a.bphid <> 31 ";
			$sql .= ($bill_created)?"":"				AND bpid IS NULL ";
			$sql .= "				
											--AND COALESCE(item_type,2)=2
											AND a.ppid = ".$ppid."
											AND a.bphid<>29
											AND a.bphid<>43
											AND a.bphid<>32
											AND a.bpid IS NULL
											AND a.pdid IS NULL
											AND a.is_paket = true
											--AND COALESCE(xy.is_dijamin,'f')='f'
							";
			$sql .= (!empty($imp_item_paket))?"AND (a.bprid NOT IN (".$imp_item_paket.") OR a.bprid IN (".$yanglebih."))":"";
			$sql .= "ORDER BY a.input_date";
			//echo "<pre>".$sql."</pre>";
			
			$rs2 = $base->dbQuery($sql);
			$rs = $base->dbQuery($sql);
			
			if($rs->EOF)
			{
				$tpl->assign('row' , '<tr align="center"><td colspan="5">Tidak Ada Data</td></tr>');
			}
			else
			{
				$sql = "SELECT paket_nama_bill||' '||COALESCE(b.text_for_bill,''),b.ppid 
								FROM paket_rawat a, paket_pasien b 
								WHERE a.prid=b.prid AND b.regpid=".$regpid." ORDER BY prioritas";
				$rs_pkt = $base->dbQuery($sql);
				$dropdown_pkt = $rs_pkt->GetMenu2('new_ppid[%s]','',true,false,0, 'class="textbox" id=new_ppid[%s] %s');
			}

			while(!$rs->EOF)
			{
				if($bill_created)
				{
					$rs->fields['amount'] = $rs->fields['amount'] + $rs->fields['potongan'];
					$disabled = 'disabled="disabled"';
				}
				$dropdown_pkt2 = sprintf($dropdown_pkt,$rs->fields['bprid'],$rs->fields['bprid'],'disabled');
				
				$bphid_info[29] = ' [OP]';
				$bphid_info[30] = ' [OP Bayi]';
				
				$cost_dr = $rs->fields['cost_dr'];
				
				if($ifirm_id=='')
				{
					$dijamin = 0;
					$dibayar = $rs->fields['amount'];
				}
				else
				{
					if($fgid == 3)
					{						
						$dijamin = $rs->fields['skb_amount'];
						if($rs->fields['bphid'] == 16)
						{
							if($rs->fields['is_dijamin'] == 't')
								$dijamin = $rs->fields['amount'];
							else
								$dijamin = 0;
						}
						//echo $rs->fields['description'].':'.$rs->fields['is_dijamin'].'<br>';
					}
					else
					{
						if($rs->fields['bphid']==16 && $rs->fields['is_dijamin']!='t' && $fgid > 1)
							$dijamin = 0;
						else
							$dijamin = $rs->fields['amount'];
					}			
					$dibayar = $rs->fields['amount'] - $dijamin;
				}	
								
				if($_SESSION['data_paket']['lebih'][$rs->fields['bprid']]['jumlah'] > 0)
				{
					$bprid_asal = $rs->fields['bprid'] ;
					$jml_sisa = $_SESSION['data_paket']['lebih'][$rs->fields['bprid']]['jumlah'];
					$cost_dr = $jml_sisa / $rs->fields['numcount'] * $rs->fields['cost_dr'];
					$dijamin = $jml_sisa / $rs->fields['numcount'] * $dijamin;
					$dibayar = $jml_sisa / $rs->fields['numcount'] * $dibayar;
					$rs->fields['numcount'] = $jml_sisa;
				}
				
				$_SESSION['data_paket']['bprid'][] = $rs->fields['bprid'];
				
				$tpl->assignDynamic('row',array(
					'VNO'					=> $_SESSION['data_paket']['no'],
					'BPRID'					=> $rs->fields['bprid'],
					'VOLD_IS_PAKET'			=> 'f',
					'VORDERDATE'			=> $dp->dbtstamp2stringlong($rs->fields['input_date']),
					'VITEM'					=> $rs->fields['description'].'<font color="#0000FF"><strong>'.$bphid_info[$rs->fields['bphid']].'</strong></font>',
					'VQTY'					=> round($rs->fields['numcount'],0),
					'CHECKED'				=> $checked,
					'DISABLED'				=> $disabled,
					'TOBE_PAKET'			=> $dropdown_pkt2,
					'VOLD_ITEM_ASKES'				=> 't',
					'CHECKED_ITEM_ASKES_T'	=> 'checked',
					'CHECKED_ITEM_ASKES_F'	=> '',
					'DISABLED_IA'			=> 'disabled',
					'DISP_IA'				=> 'none',
					'DISABLEPAKET'			=> 'disabled="disabled"',
					'READOPAKET'			=> 'readonly="readonly"',
					'VDISP'					=> '',
					'VDISPEDIT'				=> ($bill_created) ? 'none' : '',
					'LASTMODE'				=> 4,
					'NEWMODE'				=> 4,
					'VSHAREDR'				=> round($cost_dr,0),
					'CURRSKB'				=> round($dijamin,0),
					'CURRIUR'				=> round($dibayar,0),
					'NEWSKB2'				=> 0,
					'NEWIUR2'				=> 0,
					//'VDISPBB'				=> 'none',
					'PPID'					=> '',
					'ISMCU'					=> 't'
				));
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
				$_SESSION['data_paket']['no']++;
			}

      $nourut = $_SESSION['data_paket']['no'] - 1;
			
			$paket = $base->dbquery("SELECT amount,potongan,description FROM bill_patient_row WHERE  regpid=".$regpid." AND bphid = 32");
			
			$tpl->assign(array(
				'VTARIF'		=> '',
				'SKB'			=> "Rp. ".$this->format_money2($base,$paket->fields['potongan']),
				'IURBAYAR'		=> "Rp. ".$this->format_money2($base,$paket->fields['amount']),
				'VDISPSHARE' 	=> ($fgid == 3) ? '' : 'none',
				'VPAKET_NAME'	=> 'PAKET MCU : '.$paket->fields['description'],
				'DISPEDIT'		=>' style="display:none" ',
				'SHAREDR'		=> 'Share DR',
				'VDISPEDIT'		=> ($bill_created) ? 'none' : '',
				'VJUMLINE'		=> $no-1,
				'JAMINKELAS'		=> '',
				'SID'			=> MYSID,
				'VDISPAA'		=> 'none',			
				'VIEWPICK'		=> 'none',
				//'VDISPBB'		=> 'none',
			));
			
			//$_SESSION['data_paket'] = array();
			
			return $tpl;
	} /*}}}*/
	
	function sub_list_bill_patient($base, &$nourut) /*{{{*/
	{
		#$base->db->debug = true;
			$tpl = $base->_get_tpl('paket_detail_template.html');
			$tpl->defineDynamicBlock(array('row'));
			$regpid = $this->get_var('regpid');
			$pid = $this->get_var('pid');
			$dp = new dateparse;
			
			$bill_created = $this->is_bill_created($base);
			$imp_item_paket = implode(",",$_SESSION['data_paket']['bprid']);
						
			$ifirm_id = $this->get_firm_id_by_reg($base,$regpid);
			$fgid = $this->get_patient_fgid($base,$regpid);
					
			$yglebih = array();
			
			// cek ada obat yang berlebih atau ngga?
			if(!empty($_SESSION['data_paket']['lebih']))
			{
				foreach($_SESSION['data_paket']['lebih'] as $k => $jml)
				{
					$yglebih[] = $k;
				}
			}
			
			$yanglebih = implode(",",$yglebih);
			
			if($yanglebih=='') $yanglebih=0;
			
			// tampilin semua bill yg belum masuk paket
			$sql = "SELECT 	a.* -- ,COALESCE(xy.is_dijamin,'f') AS is_dijamin
							FROM 		bill_patient_row a
											LEFT JOIN (SELECT x.kode_trans_d,x.is_dijamin 
																 FROM transaksi_d x,transaksi y 
																 WHERE x.kode_trans=y.kode_trans AND 
																 			 y.noreg=".$regpid." AND x.is_dijamin='t') xy
							        ON (xy.kode_trans_d=a.bill_id AND a.bphid=16)
							WHERE 	a.regpid=".$regpid." AND 
											a.bphid <> 31 ";
			$sql .= ($bill_created)?"":"				AND bpid IS NULL ";
			$sql .= "				
											--AND COALESCE(item_type,2)=2
											AND a.ppid IS NULL
											AND a.bphid<>29
											AND a.bphid<>43
											AND a.bphid<>32
											AND a.bpid IS NULL
											AND a.pdid IS NULL
											--AND COALESCE(xy.is_dijamin,'f')='f'
							";
			$sql .= (!empty($imp_item_paket))?"AND (a.bprid NOT IN (".$imp_item_paket.") OR a.bprid IN (".$yanglebih."))":"";
			$sql .= "ORDER BY a.input_date";
			//echo "<pre>".$sql."</pre>";
			
			$rs2 = $base->dbQuery($sql);
			$rs = $base->dbQuery($sql);
			
			if($rs->EOF)
			{
				$tpl->assign('row' , '<tr align="center"><td colspan="5">Tidak Ada Data</td></tr>');
			}
			else
			{
				$sql = "SELECT paket_nama_bill||' '||COALESCE(b.text_for_bill,''),b.ppid 
								FROM paket_rawat a, paket_pasien b 
								WHERE a.prid=b.prid AND b.regpid=".$regpid." ORDER BY prioritas";
				$rs_pkt = $base->dbQuery($sql);
				$dropdown_pkt = $rs_pkt->GetMenu2('new_ppid[%s]','',true,false,0, 'class="textbox" id=new_ppid[%s] %s');
			}

			while(!$rs->EOF)
			{
				if($bill_created)
				{
					$rs->fields['amount'] = $rs->fields['amount'] + $rs->fields['potongan'];
					$disabled = 'disabled="disabled"';
				}
				$dropdown_pkt2 = sprintf($dropdown_pkt,$rs->fields['bprid'],$rs->fields['bprid'],'disabled');
				
				$bphid_info[29] = ' [OP]';
				$bphid_info[30] = ' [OP Bayi]';
				
				$cost_dr = $rs->fields['cost_dr'];
				
				if($ifirm_id=='')
				{
					$dijamin = 0;
					$dibayar = $rs->fields['amount'];
				}
				else
				{
					if($fgid == 3)
					{						
						$dijamin = $rs->fields['skb_amount'];
						if($rs->fields['bphid'] == 16)
						{
							if($rs->fields['is_dijamin'] == 't')
								$dijamin = $rs->fields['amount'];
							else
								$dijamin = 0;
						}
						//echo $rs->fields['description'].':'.$rs->fields['is_dijamin'].'<br>';
					}
					else
					{
						if($rs->fields['bphid']==16 && $rs->fields['is_dijamin']!='t' && $fgid > 1)
							$dijamin = 0;
						else
							$dijamin = $rs->fields['amount'];
					}			
					$dibayar = $rs->fields['amount'] - $dijamin;
				}	
								
				if($_SESSION['data_paket']['lebih'][$rs->fields['bprid']]['jumlah'] > 0)
				{
					$bprid_asal = $rs->fields['bprid'] ;
					$jml_sisa = $_SESSION['data_paket']['lebih'][$rs->fields['bprid']]['jumlah'];
					$cost_dr = $jml_sisa / $rs->fields['numcount'] * $rs->fields['cost_dr'];
					$dijamin = $jml_sisa / $rs->fields['numcount'] * $dijamin;
					$dibayar = $jml_sisa / $rs->fields['numcount'] * $dibayar;
					$rs->fields['numcount'] = $jml_sisa;
				}

				if($rs->fields['is_fix']==1)
				{
					$cost_dr = $rs->fields['cost_dr'];
					$dijamin = $rs->fields['potongan'];
					$dibayar = $rs->fields['amount'];
				}
				
				if($rs->fields['discount']<>0)
					$desc = $rs->fields['description'].' [Disc. '.$rs->fields['discount'].'] <font color="#0000FF"><strong>'.$bphid_info[$rs->fields['bphid']].'</strong></font>';
				else
					$desc = $rs->fields['description'].'<font color="#0000FF"><strong>'.$bphid_info[$rs->fields['bphid']].'</strong></font>';
				
				$tpl->assignDynamic('row',array(
					'VNO'						=> $_SESSION['data_paket']['no'],
					'BPRID'					=> $rs->fields['bprid'],
					'VOLD_IS_PAKET'			=> 'f',
					'VORDERDATE'			=> $dp->dbtstamp2stringlong($rs->fields['input_date']),
					'VITEM'					=> $desc,
					'VQTY'					=> round($rs->fields['numcount'],0),
					'CHECKED'				=> $checked,
					'DISABLED'				=> $disabled,
					'TOBE_PAKET'			=> $dropdown_pkt2,
					'VOLD_ITEM_ASKES'		=> 't',
					'CHECKED_ITEM_ASKES_T'	=> 'checked',
					'CHECKED_ITEM_ASKES_F'	=> '',
					'DISABLED_IA'			=> '',
					'DISP_IA'				=> '',
					'VDISPAA'				=> 'none',		
					'DISABLEPAKET'			=> '',
					'READOPAKET'			=> '',		
					'VDISPEDIT'				=> ($bill_created) ? 'none' : '',
					'LASTMODE'				=> 2,
					'NEWMODE'				=> 2,
					'VSHAREDR'				=> number_format($cost_dr,0,',',''),
					'CURRSKB'				=> number_format($dijamin,0,',',''),
					'CURRIUR'				=> number_format($dibayar,0,',',''),
					'NEWSKB2'				=> number_format($dijamin,0,',',''),
					'NEWIUR2'				=> number_format($dibayar,0,',',''),
					//'VDISPBB'				=> 'none',
					'PPID'					=> '',
					'ISMCU'					=> 'f',
				));
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
				$_SESSION['data_paket']['no']++;
			}

      $nourut = $_SESSION['data_paket']['no'] - 1;
			
			$sql_cb = "select class_name,hcid from hotel_class order by hcid";
			$rs_cb = $base->dbquery($sql_cb);
			$cmbhcid = $rs_cb->getmenu2('jaminan_hcid',$hcid,true,false,0,'id="jaminan_hcid" class="textbox"');					
			
			$tpl->assign(array(
				'VTARIF'		=> '',
				'SKB'			=> '',
				'IURBAYAR'		=> '',
				'JAMINKELAS'	=> $base->getLang('Jaminan').' : '.$cmbhcid,
				'VDISPSHARE' 	=> ($fgid == 3) ? '' : 'none',
				'VPAKET_NAME'	=> 'TAGIHAN DILUAR PAKET',
				'DISPEDIT'		=>' style="display:none" ',
				'SHAREDR'		=> 'Share DR',
				'VDISPEDIT'		=> ($bill_created) ? 'none' : '',
				'VJUMLINE'		=> $no-1,
				'SID'			=> MYSID,
				'VDISPAA'		=> 'none',			
				'Pick'			=> 'CHK',		
				'VIEWPICK'		=> '',		
				//'VDISPBB'		=> 'none',
			));
			
			$_SESSION['data_paket'] = array();
			
			return $tpl;
	} /*}}}*/
	
	function sub_list_bill_patient_non_askes($base) /*{{{*/
	{
		#$base->db->debug = true;
			//$tpl = $base->_get_tpl('paket_detail_template_non_askes.html');
			$tpl = $base->_get_tpl('paket_detail_template.html');
			$tpl->defineDynamicBlock(array('row'));
			$regpid = $this->get_var('regpid');
			$pid = $this->get_var('pid');
			$dp = new dateparse;
			
			$bill_created = $this->is_bill_created($base);
			$imp_item_paket = implode(",",$_SESSION['data_paket']['bprid']);
/*
			// OLD SQL . menampilkan bill di luar paket, tapi termasuk member master paket
			$sql = "SELECT 	a.*
							FROM 		bill_patient_row a 
											,(SELECT distinct y.item_id FROM paket_pasien x, paket_rawat_detail y WHERE x.prid=y.prid AND x.regpid=".$regpid.") xy
							WHERE 	xy.item_id = a.base_id
											AND a.regpid=".$regpid." AND bpid IS NULL AND is_paket='f'
							";
*/
			// NEW SQL. tampilin aja semua bill yg belum masuk paket
			$sql = "SELECT 	a.*
							FROM 		bill_patient_row a 
							WHERE 	a.regpid=".$regpid." ";
			$sql .= ($bill_created)?"":"				AND bpid IS NULL ";
			$sql .= "				--AND is_paket='f' 
											AND item_type=3 
											--AND a.discount <= 0 
											AND (a.bphid<>24 AND bill_id<>-2)
											AND a.bphid<>43
											AND a.bphid<>29
							";
			$sql .= (!empty($imp_item_paket))?"AND a.bprid NOT IN (".$imp_item_paket.")":"";
			$sql .= "ORDER 	BY a.input_date";
			$rs2 = $rs = $base->dbQuery($sql);
			
			if($rs->EOF)
			{
				$tpl->assign('row' , '<tr align="center"><td colspan="5">Tidak Ada Data</td></tr>');
			}
			else
			{
				$sql = "SELECT paket_nama||' '||b.text_for_bill,b.ppid FROM paket_rawat a, paket_pasien b WHERE a.prid=b.prid AND b.regpid=".$regpid." ORDER BY prioritas";
				$rs_pkt = $base->dbQuery($sql);
				$dropdown_pkt = $rs_pkt->GetMenu2('new_ppid[%s]','',true,false,0, 'class="textbox" id=new_ppid[%s] %s');
			}

			while(!$rs->EOF)
			{
				// drop down. pilihan paket harus sesuai dengan yg tersedia dalam paket
				/*
				//OLD SQL.
				$sql = "SELECT DISTINCT(paket_nama),a.prid FROM paket_rawat a, paket_pasien b,paket_rawat_detail c WHERE a.prid=b.prid AND c.prid=a.prid AND b.regpid=".$regpid." AND c.item_id=".$rs->fields['base_id']." AND c.bphid=".$rs->fields['bphid'];
				*/
				/*
				$sql = "SELECT DISTINCT(paket_nama),a.prid FROM paket_rawat a, paket_pasien b WHERE a.prid=b.prid AND b.regpid=".$regpid."";
				$rs_pkt = $base->dbQuery($sql);
				$dropdown_pkt = $rs_pkt->GetMenu2('new_prid[%s]',$prid,false,false,0, 'class="texbox" id=new_prid[%s] %s');
				*/
				if($bill_created)$disabled = 'disabled';
				$dropdown_pkt2 = sprintf($dropdown_pkt,$rs->fields['bprid'],$rs->fields['bprid'],'disabled');
				$tpl->assignDynamic('row',array(
					'VNO'						=> $_SESSION['data_paket']['no'],
					'BPRID'					=> $rs->fields['bprid'],
					'VOLD_IS_PAKET'			=> 'f',
					'VORDERDATE'			=> $dp->dbtstamp2stringlong($rs->fields['input_date']),
					'VITEM'					=> $rs->fields['description'],
					'VQTY'					=> round($rs->fields['numcount'],0),
					//'VTARIF'				=> $this->format_money2($base, $rs->fields['amount']+$rs->fields['discount']+$rs->fields['amount_orig']+$rs->fields['discount_orig']),
					'CHECKED'				=> $checked,
					'DISABLED'				=> $disabled,
					'TOBE_PAKET'			=> $dropdown_pkt2,
					'VOLD_ITEM_ASKES'				=> 'f',
					'VDISPBB'				=> 'none',
					'CHECKED_ITEM_ASKES_T'	=> '',
					'CHECKED_ITEM_ASKES_F'	=> 'checked',
					'DISABLED_IA'			=> '',
					'DISP_IA'				=> '',
					
					'LASTMODE'				=> 3,
					'NEWMODE'				=> 3,
					'NEWSKB'				=> 0,
					'NEWIUR'				=> round($rs->fields['amount']+$rs->fields['potongan']),
					'NEWSKB2'				=> $this->format_money2($base, 0),
					'NEWIUR2'				=> $this->format_money2($base, ($rs->fields['amount']+$rs->fields['potongan'])),
					'PPID'					=> '',
				));
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
				$_SESSION['data_paket']['no']++;
			}
			
			$tpl->assign(array(
				'VTARIF'			=> '',
				'SKB'				=> '',
				'IURBAYAR'			=> '',
				'VPAKET_NAME'		=> 'TAGIHAN UMUM',
				'VDISPBB'			=> 'none',
				'VJUMLINE'			=> $no-1,
				'SID'				=> MYSID,
			));
			return $tpl;
	} /*}}}*/
	
	function sub_kasir_paket_detail_act_OLD($base) /*{{{*/
	{
		#$base->db->debug = true;
		$regpid = $this->get_var('regpid');
		$pid 		= $this->get_var('pid');
		$masuk_paket = $this->get_var('masuk_paket');
		$old_is_paket = $this->get_var('old_is_paket');
		$item_askes = $this->get_var('item_askes');
		$old_item_askes = $this->get_var('old_item_askes');
		#print_r($item_askes);
		#die();
		$new_ppid = $this->get_var('new_ppid');
		
		$no = $this->get_var('no');
		$tobe_masuk_paket = array();
		$tobe_keluar_paket = array();
		foreach($no as $k => $v)
		{
/*
			if($masuk_paket[$v]=='') $masuk_paket[$v]='f';
			// compare existing nilai is_paket 
			if($masuk_paket[$v]==$old_is_paket[$v])
			{
				// kalo ga perubahan, lewat sajah.
				continue;
			}
			else
			{
*/
				if($masuk_paket[$v]=='t') 		// yg hendak masuk paket
				{
					if($new_ppid[$v]=='') // kalo masuk paket dicentang, maka harus pilih paket
						continue;
						
					if($old_is_paket[$v]=='t')
						$additional_update_sql = ",amount=0,discount=(amount+discount),amount_orig=(amount+amount_orig),discount_orig=(discount+discount_orig)";
					else
						$additional_update_sql = "";
						
					$sqlu[] = "	UPDATE 	bill_patient_row SET is_paket='t',ppid=".$new_ppid[$v]."
															".$additional_update_sql."
											WHERE 	regpid=".$regpid." AND bprid=".$v;
				}
				else													// yg akan dikeluarkan dari paket
				{
					if($old_is_paket[$v]=='t')
						$sqlu[] = "	UPDATE 	bill_patient_row SET is_paket='f',ppid=null
																,amount=amount_orig,discount=discount_orig,amount_orig=0,discount_orig=0
												WHERE 	regpid=".$regpid." AND bprid=".$v;
				}
//			}

				if(!empty($old_item_askes[$v]) && $old_item_askes[$v]!=$item_askes[$v])
				{
					$sql = "SELECT amount,discount,amount_orig,discount_orig FROM bill_patient_row WHERE regpid=".$regpid." AND bprid=".$v;
					$rsv = $base->dbQuery($sql);
					
					if($item_askes[$v]=='t')
					{	
						if($rsv->fields['amount_orig']==0 && $rsv->fields['discount_orig']==0)
						{
							// bypass
						}
						else
						{	
							$sqlu[] = "	UPDATE 	bill_patient_row SET amount=amount_orig,discount=discount_orig
																	,amount_orig=0,discount_orig=0
													WHERE 	regpid=".$regpid." AND bprid=".$v;
						}
					}
					else
					{
							$sqlu[] = "	UPDATE 	bill_patient_row SET amount=amount+discount,discount=0
																	,amount_orig=amount,discount_orig=discount
													WHERE 	regpid=".$regpid." AND bprid=".$v;
						
					} // END. if($item_askes[$v]=='t')
				} // END. if(!empty($old_item_askes[$v]) && $old_item_askes[$v]!=$item_askes[$v])
		} // end loop
		
		if(!empty($sqlu))
			$sqlu[] = "UPDATE paket_pasien SET is_processed='t' WHERE regpid=".$regpid."";
		
		$ok = false;
		if(!empty($sqlu))
		{
			$base->db->beginTrans();
			foreach($sqlu as $k => $v)
			{
				$ok = $base->dbQuery($v);
				if(!$ok)
				{
					$base->db->rollBackTrans();
					break;
				}
			}
		}
		if($base->db->debug)
		{
			$base->db->rollBackTrans();
			die('END OF DEBUG');
		}
		if($ok)
			$base->db->commitTrans();
		
		die("<script language='javascript'>window.opener.location.reload();window.location.replace('?mod=kasir_paket_detail&cmd=list_hasil_calculate&regpid=".$regpid."&pid=".$pid."&".MYSID."');</script>");
		/*	
		die("<script language='javascript'>window.location.replace('?mod=kasir_paket_detail&cmd=calculate_done&regpid=".$regpid."&pid=".$pid."&".MYSID."');</script>");
		*/
	} /*}}}*/
	
	function sub_calculate_done($base) /*{{{*/
	{
		die("<script language='javascript'>window.alert('Data berhasil diproses');window.close();</script>");
	} /*}}}*/
	
	function sub_normalize($base) /*{{{*/
	{
		$sql = '';
	} /*}}}*/
		
	function sub_edit_tgl_paket($base) /*{{{*/
	{
		$tpl = $base->_get_tpl('paket_pasien_edit_tanggal.html');
		$tpl->defineDynamicBlock('row');
		$ppid = $this->get_var('ppid');
		$regpid = $this->get_var('regpid');
		
		$sql = "SELECT *
				FROM paket_pasien a, paket_rawat b
				WHERE a.prid = b.prid AND
					  a.ppid = ".$ppid;
		$rs = $base->dbquery($sql);
		
		if($rs->fields['is_processed']=='t')
		{
			die("<script> alert('Tidak dapat di edit, karena sudah diproses. Untuk mengubahnya gunakan proses [Tambah/Hapus Paket]'); window.close();</script>");
		}
		
		$tpl->assign(array(
			'TITLE'				=> $base->getLang('EDIT TANGGAL').' : ',
			'NAMA PAKET'		=> $rs->fields['text_for_bill'],
			'TANGGAL'			=> $base->getLang('TANGGAL'),
			'PPID'				=> $ppid,
			'REGPID'			=> $regpid,
			'SID'				=> MYSID,
		));
		
		$tanggal = unserialize($rs->fields['tanggal']);
		$oldtgl = array();
		
		if(!empty($tanggal))
		{	
			foreach($tanggal as $k => $tgl)
			{
				$oldtgl[$tgl] = $tgl;
			}
		}
				
		$sqllist = "SELECT DISTINCT date(input_date) as tanggal FROM bill_patient_row WHERE regpid = ".$regpid." ORDER BY tanggal";
		$rslist = $base->dbquery($sqllist);
		
		while(!$rslist->EOF)
		{
			$tmpbill_tgl =  explode("-",$rslist->fields['tanggal']);
			
			$bill_tgl = $tmpbill_tgl[2].'-'.$tmpbill_tgl[1].'-'.$tmpbill_tgl[0];
		
			$tpl->assignDynamic('row',array(
				'VTGL'		=> $rslist->fields['tanggal'],
				'VTANGGAL'	=> $bill_tgl,
				'VCHECKED'	=> ($oldtgl[$rslist->fields['tanggal']]== $rslist->fields['tanggal']) ? 'checked="checked"': '',
			));
			$tpl->parseConcatDynamic('row');
			$rslist->moveNext();
		}
		$this->tpl = $tpl;
	} /*}}}*/
	
	function sub_edit_tgl_paket_act($base) /*{{{*/
	{
		$ppid = $this->get_var('ppid');
		$regpid = $this->get_var('regpid');
		$newtgl = $this->get_var('newtgl');
		$newqty = count($newtgl);
				
		if(empty($newtgl))
		{
			die("<script> alert('Tidak dapat di edit, tidak ada tanggal yang dipilih.'); window.close();</script>");
		}
		
		$sql = "SELECT * FROM paket_pasien WHERE ppid = ".$ppid." AND regpid = ".$regpid;
		
		$rs = $base->dbquery($sql);
		
		$oldqty 		= $rs->fields['qty'];
		$oldamount 		= $rs->fields['amount'];
		$olddiscount 	= $rs->fields['discount'];
		
		$newamount = $oldamount / $oldqty * $newqty;
		$newdiscount = $olddiscount / $oldqty * $newqty;
		
		$rec['qty'] 	= $newqty;
		$rec['amount'] 	= $newamount.'.00';
		$rec['discount']= $newdiscount.'.00';
		$rec['tanggal']	= serialize($newtgl);
		
		$sql = $base->db->getUpdateSql($rs, $rec);
		
		if($sql=='')
			die("<script>window.close();</script>");
		else
			$ok = $base->dbquery($sql);
		
		if(!$ok)
			die("<script>alert('Data GAGAL di ubah');window.opener.location.reload();window.close();</script>");
		else
			die("<script>alert('Data telah di ubah');window.opener.location.reload();window.close();</script>");
	} /*}}}*/
	
	function sub_paket_pasien_list($base) /*{{{*/
	{
	
		$tpl = $base->_get_tpl('paket_pasien_list.html');
		$tpl->defineDynamicBlock('row');
		$tpl->defineDynamicBlock('riw');
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		$add_prid = $this->get_var('add_prid');
				
		$is_sub_paket = $this->get_var('is_sub_paket','f');
		
		$fgid = $this->get_patient_fgid($base,$regpid);
		
		if($fgid==3)
			$umum = $this->get_var('vis_umum','f');
		else
			$umum = $this->get_var('vis_umum','t');
		
		$is_inpatient = $base->dbgetone("SELECT is_inpatient FROM regpatient WHERE regpid = ".$regpid);
		
		if($is_inpatient!='t')
		{
			$is_sub_paket ='t';
			$disable_normal = 'disabled';
		}		
				
		#$base->db->debug = true;
		$sql = "SELECT 	a.*,b.paket_nama,c.name_real as petugas_entri , d.bpid
						FROM paket_pasien a LEFT JOIN bill_patient_row d ON a.ppid = d.bill_id AND d.bphid = 31, paket_rawat b, person c
						WHERE 	a.prid=b.prid AND c.pid=a.create_id AND a.regpid=".$regpid."";
		$rs  = $base->dbQuery($sql);
		if($rs->EOF)
		{
			$tpl->assign('row' , '<tr align="center"><td colspan="5">No Data</td></tr>');
		}
		$no = 1;
		while(!$rs->EOF)
		{
			$hapus = '<a href="?mod=kasir_paket_detail&cmd=paket_pasien_hapus&regpid='.$regpid.'&pid='.$pid.'&ppid='.$rs->fields['ppid'].'&'.MYSID.'" 
									onclick="if(!confirm(\'Jika ada bill item didalam paket ini maka item akan dikeluarkan dari paket ini atau mungkin masuk paket lain. Lanjut dengan hapus?\')) return false;"><img src="images/cancel_admission.gif" border=0 alt="hapus" /></a>';
			
			$tanggal = '';
			$tgl = unserialize($rs->fields['tanggal']);
			
			if(!empty($tgl))
			{
				foreach($tgl as $k => $v)
				{
					$tanggal .= $v.'; ';
				}
			}
			
			$tpl->assignDynamic('row',array(
				'VNO'				=> $no,
				'VPAKET_NAMA'		=> $rs->fields['paket_nama'].'<br>'.$tanggal,
				'VQTY'				=> $rs->fields['qty'],
				'VPETUGAS'			=> $rs->fields['petugas_entri'],
				'VFUNGSI'			=> ($rs->fields['bpid']!='') ? 'Sudah Simpan Bill' : $hapus,
			));
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
			$no++;
		}
		
		// NEW SQL. paket boleh dobel, yg sama juga boleh
		$sql = "SELECT 	a.paket_nama,a.prid
				FROM paket_rawat a 
				WHERE is_sub_paket='".$is_sub_paket."' AND is_umum = '".$umum."' AND DATE(now()) BETWEEN period_from AND period_to
				ORDER BY a.prioritas";
		$rs_pkt = $base->dbQuery($sql);
		$dropd_pkt = $rs_pkt->GetMenu2('add_prid',$add_prid,true,false,0, 'class="texbox" id="combobox" onChange="frm.action=\'?mod=kasir_paket_detail&cmd=paket_pasien_list&regpid='.$regpid.'&pid='.$pid.'&'.MYSID.'\';frm.submit();"');
		
		if(!empty($add_prid))
		{			
			$curr_hcid = $this->get_patient_default_hcid($base,$regpid);
			
			$sql = "SELECT 	DISTINCT a.class_name,a.hcid
					FROM 		hotel_class a, paket_tarif b
					WHERE		a.hcid=b.hcid AND b.prid=".$add_prid." 
					ORDER BY a.class_name";
							#echo $sql;
			$rs_cls = $base->dbQuery($sql);
			$dropd_cls = $rs_cls->GetMenu2('add_hcid',$curr_hcid,false,false,0, 'class="texbox" id=add_hcid');
			
			//cek apakah sudah ada paket ini sebelumnya di paket pasien, kalau ada cek tanggalnya, supaya jgn ada yang double
			$sql = "SELECT tanggal FROM paket_pasien where prid=".$add_prid." AND regpid = ".$regpid;
			$rs_tgl = $base->dbquery($sql);
			$tanggal = array();
			while(!$rs_tgl->EOF)
			{
				$tanggal = array_merge($tanggal,unserialize($rs_tgl->fields['tanggal']));
				$rs_tgl->movenext();
			}
									
		}
		
		$is_sub_paket_f = ($is_sub_paket=='f')?'checked':'';
		$is_sub_paket_t = ($is_sub_paket=='t')?'checked':'';
		
		$i = 0;
				
		if($add_prid!='')
		{
			$sql_hari = "SELECT distinct to_char(a.input_date,'YYYY-MM-DD') as input_date,to_char(a.input_date,'DD-MM-YYYY') as date_v
									 FROM bill_patient_row a,regpatient b
									 WHERE a.regpid = ".$regpid." AND a.regpid = b.regpid
									 			 AND (CASE WHEN b.is_discharged IS TRUE THEN
												 					a.input_date <= b.discharge_date
												 			ELSE
												 					a.input_date <= NOW()
															END)
									 ORDER BY to_char(a.input_date,'YYYY-MM-DD') ";									 
			//echo '<pre>'.$sql_hari.'</pre>';			
			$rs_hari = $base->dbquery($sql_hari);			
			
			while(!$rs_hari->EOF)
			{
				if(is_array($tanggal))
				{
					foreach($tanggal as $k => $v)
					{
						if($v == $rs_hari->fields['input_date'])
						{
							$disable = true;
							break;
						}
						else
							$disable = false;
					}
				}
			
				$tpl->assignDynamic('riw',array(
					'VNO'					=> $i++,
					'VTGLREAL'		=> $rs_hari->fields['input_date'],
					'DISABLE'		=> ($disable) ? 'disabled="disabled"' : '',
					'VCEKKIN'			=> ($is_sub_paket=='t' || $disable) ? '' : " checked='checked' ",
					'VTGL'				=> $rs_hari->fields['date_v'],
				));
				$tpl->parseConcatDynamic('riw');
				$rs_hari->movenext();
			}
		}
		else
		{
			$tpl->assign('riw' , '');
		}
		
		$tpl->assign(array(
			'MAXROW'			=> $i,
			'REGPID'			=> $regpid,
			'PID'				=> $pid,
			'DROPD_PAKET'		=> $dropd_pkt,
			'DROPD_KELAS'		=> $dropd_cls,
			'SID'				=> MYSID,
			'IS_SUB_PAKET_F'=> $is_sub_paket_f,
			'IS_SUB_PAKET_T'=> $is_sub_paket_t,
			'cek_all'			=>	'check all',
			'uncek_all'			=>	'uncheck all',
			'DISABLED'			=> ($fgid==3) ? '' : 'disabled',
			'DISNORMAL'			=> $disable_normal,
			'DIS_UMUM_F'		=> ($umum!='t') ? 'checked="checked"' : '',
			'DIS_UMUM_T'		=> ($umum=='t') ? 'checked="checked"' : '',
			'VUMUM'				=> $umum,
			'VCEKALL'			=> ($add_prid=='' || $is_sub_paket == 't')? 'none' : '',
			'Normal'			=> $base->getLang('Paket Harian'),
			'Khusus'			=> $base->getLang('Paket Perawatan'),
			'KET'				=> $base->getLang('Pemilihan hari hanya untuk detail paket yang perhari')
		));
		$this->tpl = $tpl;
	} /*}}}*/
	
	function sub_paket_pasien_act_add($base) /*{{{*/
	{
		//$base->db->debug = true;
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		$add_prid = $this->get_var('add_prid');
		$add_hcid = $this->get_var('add_hcid');
		//$add_qty = $this->get_var('add_qty',1);
		
		$vtgl =  serialize($this->get_var('vtgl'));
		
		$add_qty = count($this->get_var('vtgl'));
		
		$fgid = $this->get_patient_fgid($base,$regpid);
		
		if($add_qty < 1)
			$add_qty = 1;
		
		if($add_hcid =='')
		{
			die("<script language='javascript'>alert('Gagal menyimpan. Belum ada tarif untuk paket ini.');window.close();</script>");
		}
		
		// init for bill
		$sql = "SELECT ((tarif-skb)*".$add_qty.") AS amount,((skb)*".$add_qty.") AS discount 
				FROM paket_tarif 
				WHERE prid=".$add_prid." AND hcid=".$add_hcid." AND fgid= ".$fgid;
		$rs_tarif = $base->dbQuery($sql);
		$amount = $rs_tarif->fields['amount'];
		$discount = $rs_tarif->fields['discount'];
		
		if($amount == '' && $discount == '')
		{
			die("<script language='javascript'>alert('Gagal menyimpan. Belum ada tarif untuk paket ini.');window.close();</script>");
		}
		
		$text_for_bill = $base->dbgetone('SELECT COALESCE(paket_nama_bill,paket_nama) FROM paket_rawat WHERE prid = '.$add_prid);
		
		$sqli = array();
		$sqli[] = "INSERT INTO paket_pasien(regpid,prid,text_for_bill,create_id,modify_id,hcid,qty,amount,discount,tanggal)
								VALUES(".$regpid.",".$add_prid.",'".$text_for_bill."',".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",".$add_hcid.",".$add_qty.",".$amount.",".$discount.",'".$vtgl."')";
		$base->db->beginTrans();
		foreach($sqli as $k => $v)
		{
			$ok = $base->dbQuery($v);
			if(!$ok)
			{
				$base->db->rollBackTrans();
				break;
			}
		}
		if($base->db->debug)
		{
			$base->db->rollBackTrans();
			die('END OF DEBUG');
		}
		if($ok)
			$base->db->commitTrans();
			
		die("<script language='javascript'>window.location.replace('?mod=kasir_paket_detail&cmd=paket_pasien_list&regpid=".$regpid."&pid=".$pid."&".MYSID."');</script>");
	} /*}}}*/
	
	function sub_paket_pasien_hapus($base) /*{{{*/
	{
		//$base->db->debug = true;
		$regpid = $this->get_var('regpid');
		$ppid = $this->get_var('ppid');
		$pid = $this->get_var('pid');
		
		$sqlu = array();
		
		

		$is_proses = $base->dbgetone("SELECT is_processed FROM paket_pasien WHERE ppid=".$ppid."");
		
		if($is_proses == 't')
		{
			$sqlu[] = "UPDATE bill_patient_row 
						SET amount=coalesce(cost_dr_orig,0) + coalesce(cost_jp_orig,0) + coalesce(cost_other_orig,0) + coalesce(sales_rs_orig,0),
						    potongan = 0,
							discount = 0,
							bill_type = 'n',
							cost_dr=cost_dr_orig, 
							cost_jp = cost_jp_orig,
							cost_other=cost_other_orig,
							sales_rs=sales_rs_orig,
							jml_masuk_paket = NULL,
							harga_masuk_paket = NULL,
							is_fix = NULL
						WHERE regpid=".$regpid." AND ppid=".$ppid."";
			/* $fgid = $this->get_patient_fgid($base,$regpid);
			if($fgid=='t')
			{
				$sqlu[] = "UPDATE bill_patient_row 
									SET cost_dr=cost_dr_orig, cost_jp = cost_jp_orig,cost_other=cost_other_orig,sales_rs=sales_rs_orig   
									WHERE regpid=".$regpid." AND bpid IS NULL AND ppid=".$ppid."";
			} */
		}
		
		$sqlu[] = "UPDATE bill_patient_row SET is_paket='f',ppid=NULL,item_type=2 WHERE regpid=".$regpid." AND bpid IS NULL AND ppid=".$ppid."";
		
/*		
		$sql = "SELECT DISTINCT(ppid) FROM bill_patient_row WHERE regpid=".$regpid." AND bpid IS NULL AND ppid IS NOT NULL";
		$arr_bpr_ppid  = $base->db->GetCol($sql);
		$imp_bpr_ppid = @implode(",",$arr_bpr_ppid);

		if(!empty($imp_bpr_ppid))
			$sqlu[] = "UPDATE paket_pasien SET is_processed='f' WHERE ppid IN(".$imp_bpr_ppid.")";
*/
		
		$sqlu[] = "DELETE FROM bill_patient_row WHERE bphid = 31 AND regpid = ".$regpid." AND bill_id=".$ppid;
		
		$sqlu[] = "DELETE FROM paket_pasien WHERE ppid=".$ppid;
		
		$base->db->beginTrans();
		foreach($sqlu as $k => $v)
		{
			$ok = $base->dbQuery($v);
			if(!$ok)
			{
				$base->db->rollBackTrans();
				break;
			}
		}
		if($base->db->debug)
		{
			$base->db->rollBackTrans();
			die('END OF DEBUG');
		}
		if($ok)
			$base->db->commitTrans();
		
		
		die("<script language='javascript'>window.location.replace('?mod=kasir_paket_detail&cmd=paket_pasien_list&regpid=".$regpid."&pid=".$pid."&".MYSID."');</script>");
	} /*}}}*/
	
	function sub_edit_item($base) /*{{{*/
	{
		//$base->db->debug = true;
		$tpl = $base->_get_tpl('paket_edit_item.html');
		$regpid = $this->get_var('regpid');
		$pid 		= $this->get_var('pid');
		$ifirm_id = $this->get_firm_id_by_reg($base,$regpid);
		$fgid = $this->get_patient_fgid($base,$regpid);
		
		$bprid 	= $this->get_var('bprid');
		$newmode = $this->get_var('newmode');
		$ppid = $this->get_var('ppid');
		
		$hcid = $base->dbgetone("SELECT b.hcid FROM regpatient a, vhotel_allbed b WHERE a.current_bed_nr = b.hbid AND a.regpid = ".$regpid);
		if($hcid=='') $hcid = 0;
		
		$sql = "SELECT (CASE WHEN a.numcount > 0 OR (a.numcount < 0 AND a.bphid NOT IN (16,40))  THEN  
                				get_bill_price_braw(a.bphid, a.bill_id, $hcid, a.title, a.ifirm_id, a.bphid_type, COALESCE((SELECT i.ttid FROM person i WHERE i.pid=a.doctor_id),1), COALESCE(c.fgid,1), a.input_date, a.regpid) 
                		ELSE
                				get_bill_price_braw(a.bphid, (SELECT bill_id FROM bill_patient_row WHERE bprid = a.retur_bprid), $hcid, a.title, b.ifirm_id, a.bphid_type, COALESCE((SELECT i.ttid FROM person i WHERE i.pid=a.doctor_id),1), COALESCE(c.fgid,1), a.input_date, a.regpid) 
                		END) * a.numcount AS tarif_master ,
						(CASE WHEN a.numcount > 0 OR (a.numcount < 0 AND a.bphid NOT IN (16,40))  THEN 
                				get_bill_price_braw_cost_dr(a.bphid, a.bill_id, $hcid, a.title, b.ifirm_id, a.bphid_type, COALESCE((SELECT i.ttid FROM person i WHERE i.pid=a.doctor_id),1), COALESCE(c.fgid,1), a.input_date, a.regpid) 
                 		 ELSE
                				get_bill_price_braw_cost_dr(a.bphid, (SELECT bill_id FROM bill_patient_row WHERE bprid = a.retur_bprid), $hcid, a.title, b.ifirm_id, a.bphid_type, COALESCE((SELECT i.ttid FROM person i WHERE i.pid=a.doctor_id),1), COALESCE(c.fgid,1), a.input_date, a.regpid) 
                 		 END) * a.numcount AS cost_dr_master ,
						a.* 
				FROM bill_patient_row a, regpatient b 
					 LEFT JOIN insurance_firm c ON b.ifirm_id = c.ifirm_id
				WHERE a.regpid=b.regpid AND a.bprid=".$bprid;
		$rs  = $base->dbQuery($sql);
		
		//echo '<pre>'.$sql.'</pre>';
		
		$dp = new dateparse;
		
		$check_mode_1 = ($newmode==1) ? 'CHECKED':'';
		$check_mode_2 = ($newmode==2) ? 'CHECKED':'';
		$check_mode_3 = ($newmode==3) ? 'CHECKED':'';
		$check_mode_4 = ($newmode==4) ? 'CHECKED':'';   // MCU
		
		// COMBO paket. kalo/buat mode 1 saja
		if($newmode!=1)
			$disabled_pkt = 'disabled' ;
			
		$sql = "SELECT a.paket_nama_bill , --||' '||COALESCE(b.text_for_bill,''),
						b.ppid 
				FROM paket_rawat a, paket_pasien b 
				WHERE a.prid=b.prid AND b.regpid=".$regpid." 
				ORDER BY a.prioritas";
				
		$rs_pkt = $base->dbQuery($sql);
		$dropdown_pkt = $rs_pkt->GetMenu2('new_ppid',$ppid,true,false,0, 'class="textbox" id="new_ppid" '.$disabled_pkt);
		
		if($ifirm_id=='')
		{
			$dijamin = 0;
			$dibayar = $rs->fields['tarif_master'];
		}
		else
		{
			if($fgid == 3)
			{						
				$dijamin = $rs->fields['tarif_master'];
				if($rs->fields['bphid'] == 16)
				{
					if($rs->fields['is_dijamin'] == 't')
						$dijamin = $rs->fields['tarif_master'];
					else
						$dijamin = 0;
				}
				//echo $rs->fields['description'].':'.$rs->fields['is_dijamin'].'<br>';
			}
			else
			{
				if($rs->fields['bphid']==16 && $rs->fields['is_dijamin']!='t' && $fgid > 1)
					$dijamin = 0;
				else
					$dijamin = $rs->fields['tarif_master'];
			}			
			$dibayar = $rs->fields['tarif_master'] - $dijamin;
		}	
				
		$tpl->assign(array(
			'REGPID'		=> $regpid,
			'PID'			=> $pid,
			'BPRID'			=> $bprid,
			'NEWMODE'		=> $newmode,
			'PPID'			=> $ppid,
			'SID'			=> MYSID,
			
			'ITEM'			=> $rs->fields['description'],
			'INP_DATE'		=> $dp->dbtstamp2stringlong($rs->fields['input_date']),
			'QTY'			=> round($rs->fields['numcount']),
			'CHECK_MODE_1'	=> $check_mode_1,
			'CHECK_MODE_2'	=> $check_mode_2,
			'CHECK_MODE_3'	=> $check_mode_3,
			'CHECK_MODE_4'	=> $check_mode_4,
			'CB_PKT'		=> $dropdown_pkt,
			'VDIJAMIN'		=> $dijamin,
			'VDIBAYAR'		=> $dibayar,
			'VMASTERPRICE'	=> round($rs->fields['tarif_master']),
			'VCOST_DR'		=> round($rs->fields['cost_dr_master']),
		));
		
		$this->tpl = $tpl;
	} /*}}}*/
	
	function sub_edit_item_act($base)
	{	
		// $base->db->debug = true;

		$regpid 		= $this->get_var('regpid');
		$pid 			= $this->get_var('pid');
		$sjp 			= $this->get_var('sjp',0);
		
		$no 			= $this->get_var('no');				// data array
		$newmode 		= $this->get_var('newmode');	// data array
		$newshare_dr 	= $this->get_var('newshare_dr');		// data array
		$newskb 		= $this->get_var('newtxtskb');		// data array
		$newiur 		= $this->get_var('newtxtiur');		// data array
		$newppid 		= $this->get_var('ppid');			// data array
		
		$newnumcount	= $this->get_var('newnumcount');			// data array
		
		$mcu_bill_id = $base->dbgetone("SELECT bill_id FROM bill_patient_row WHERE bphid = 32 AND regpid = ".$regpid);
		
		// Start Transactions
		$base->db->beginTrans();
		
		// masukan paket ke bill_patient_row
		$sql_p = "SELECT a.*, d.coaid, d.coaid_out, b.ifirm_id, c.fgid , b.is_inpatient
							FROM paket_pasien a , paket_rawat d, regpatient b 
										LEFT JOIN insurance_firm c ON b.ifirm_id = c.ifirm_id 
							WHERE a.regpid = b.regpid AND 
										a.prid = d.prid AND
										a.regpid = ".$regpid." AND
										a.ppid NOT IN (SELECT bill_id FROM bill_patient_row WHERE regpid = ".$regpid." AND bphid = 31)";
		$rs_p = $base->dbquery($sql_p);
		
		while(!$rs_p->EOF)
		{			
			$rec_p = array();
			$rec_p['regpid'] 		= $rs_p->fields['regpid'];
			$rec_p['bphid'] 		= 31;
			$rec_p['bill_id'] 		= $rs_p->fields['ppid'];
			$rec_p['coaid'] 		= ($rs_p->fields['is_inpatient']=='t') ? $rs_p->fields['coaid'] : $rs_p->fields['coaid_out'];
			$rec_p['amount'] 		= $rs_p->fields['amount'];
			$rec_p['potongan']		= $rs_p->fields['discount'];
			$rec_p['real_amount'] 	= $rs_p->fields['amount'] + $rs_p->fields['discount'];
			$rec_p['sales_rs'] 		= $rs_p->fields['amount'] + $rs_p->fields['discount'];
			$rec_p['sales_rs_orig'] = $rs_p->fields['amount'] + $rs_p->fields['discount'];
			$rec_p['numcount'] 		= $rs_p->fields['qty'];
			$rec_p['skb_amount'] 	= $rs_p->fields['discount'];
			$rec_p['title'] 		= 'Paket Rawat';
			$rec_p['description'] 	= $rs_p->fields['text_for_bill'];
			$rec_p['modify_id'] 	= $_SESSION['userdata']->pid;
			$rec_p['create_id'] 	= $_SESSION['userdata']->pid;
			$rec_p['ifirm_id'] 		= $rs_p->fields['ifirm_id'];
			//$rec_p['is_dijamin']	= ($rs_p->fields['ifirm_id'] > 0) ? 't' : 'f';
			$rec_p['fgid'] 			= $rs_p->fields['fgid'];
			$rec_p['paket_id'] 		= $rs_p->fields['prid'];

			// Tambah Id Master Paket By Rahmat
			$rec_p['base_id'] 		= $rs_p->fields['prid'];

			//$rec_p['is_fix'] 		= 1;
			//echo '<pre>';
			//print_r($rec_p);
			//echo '</pre>';
			
			$sql = "SELECT * FROM bill_patient_row WHERE 1=2";
			$rs  = $base->dbQuery($sql);
			$sql_i = $base->db->getInsertSql($rs, $rec_p);
			$ok  = $base->dbQuery($sql_i);
			if(!$ok)
			{
				$base->db->rollBackTrans();
				die('<script language="JavaScript">alert('.$base->getLang('Gagal Menyimpan Paket').');window.close();</script>');
			}
			
			$rs_p->movenext();
		}
		
		// DETAIL		
		$sqlu = array();
		foreach($newmode as $k => $v)
		{
			$rec = array();
			
			//echo $k.'<br>';
			
			$sql = "SELECT base_id, bphid,description, numcount,item_type,is_paket,ppid,discount,amount, potongan,real_amount, bill_type,
							cost_dr,cost_other,cost_jp,sales_rs,
							cost_dr_orig,cost_other_orig,cost_jp_orig,sales_rs_orig,
							jml_masuk_paket, harga_masuk_paket, skb_amount, is_fix
					FROM bill_patient_row 
					WHERE bprid=".(($k < 0) ? $k * -1 : $k)." AND regpid=".$regpid;
			$rs  = $base->dbQuery($sql);
									
			$nama_ruangan = "";
			if($rs->fields['bphid']==7 && preg_match("/Biaya Kamar/i",$rs->fields['description']) && !empty($newppid[$k]))
			{
				$sql = "SELECT b.room_prefix||' '||b.room_nr
								FROM   patient_bed_usage a,vhotel_allbed b,bill_patient_row c
								WHERE  a.hbid=b.hbid AND a.pbuid=c.bill_id
											 AND c.bprid=".(($k < 0) ? $k * -1 : $k);
				$nama_ruangan = $base->dbGetOne($sql);
				$addnote = "<br>&nbsp;Dirawat : ".$nama_ruangan;
				$sqlu[] = "UPDATE paket_pasien SET add_note='".$addnote."' WHERE ppid=".$newppid[$k];
				#echo $k;
			}
			
			//echo $newppid[$k];
						
			$rec['cost_dr'] = $newshare_dr[$k];
			$rec['sales_rs'] = $newskb[$k] + $newiur[$k] - $newshare_dr[$k];
			
			if($rs->fields['base_id']=='') $rs->fields['base_id'] = -1;
			
			if($newppid[$k]!= '')
			{
				$rs_tarif = $base->dbquery("SELECT c.* 
											FROM paket_pasien a, paket_rawat b, paket_rawat_detail c 
											WHERE a.prid = b.prid AND b.prid = c.prid AND 
												  c.item_id = ".$rs->fields['base_id']." AND 
												  a.ppid = ".$newppid[$k]." AND
												  c.hcid = a.hcid");
				if($newnumcount[$k] <> $rs->fields['numcount'])
				{
					$jumlah = $rs->fields['numcount'] - $newnumcount[$k];
					$rec['jml_masuk_paket']		= $newnumcount[$k];
					$rec['harga_masuk_paket']	= ($newnumcount[$k] / $rs->fields['numcount']) * ($rs->fields['amount'] + $rs->fields['potongan']);
				}
				else
				{
					$jumlah = $rs->fields['numcount'];
				}
				
				$rec['cost_dr'] 	= ($jumlah / $rs->fields['numcount']) * $newshare_dr[$k];
				$rec['cost_jp'] 	= ($jumlah / $rs->fields['numcount']) * 0;
				$rec['cost_other'] 	= ($jumlah / $rs->fields['numcount']) * 0;
				$rec['sales_rs'] 	= ($jumlah / $rs->fields['numcount']) * (($newiur[$k] + $newskb[$k]) - $rs_tarif->fields['sales_rs']);
				
				$rec['discount'] 	= 0;
				$rec['bill_type'] 	= 'n';				
				
				if($rs->fields['ppid'] == '')				
					$rec['real_amount'] = ($jumlah / $rs->fields['numcount']) * ($rs->fields['amount'] + $rs->fields['discount'] + $rs->fields['potongan']);
			}
										
			$rec['item_type'] 	= $v;
			$rec['is_paket'] 	= ($newmode[$k]==1 || $newmode[$k]==4)?'t':'f';
			
			if($newmode[$k]==4) // masuk mcu
				$rec['ppid'] 		= $mcu_bill_id;
			else
				$rec['ppid'] 		= (empty($newppid[$k])) ? "null" : $newppid[$k];		
			
			$rec['potongan'] 	= $newskb[$k];
			$rec['amount'] 		= $newiur[$k];
			$rec['skb_amount'] 	= $newskb[$k];
			$rec['is_fix'] 		= 1;
						
			$sqlu[] = $base->db->getUpdateSql($rs, $rec);
						
			// persiapin buat biaya administrasi
			if($newmode[$k]==3)
				$tot_umum += $newiur[$k];
			
			if($newmode[$k]==1 && $rand_ppid=='')
				$rand_ppid = $rec['ppid'];
		}
		// END ---- DETAIL
		
		
		// hapus dulu hitungan biaya selisih
		$sqlu[] = "DELETE FROM bill_patient_row WHERE regpid=".$regpid." AND bphid=1 AND bill_id=-1";
				
		// hitung selisih obat operasi
		$cbselisih 	= $this->get_var('cbselisih');
		$rpselisih 	= $this->get_var('rpselisih',100);
		if($cbselisih=='t')
		{
			$rec = array();
			$rec['regpid'] 			= $regpid;
			$rec['bphid'] 			= 1;
			$rec['bill_id'] 		= '-1';
			$rec['description'] 	= 'Selisih Biaya Obat Operasi';
			$rec['item_type'] 		= 3;
			$rec['is_paket'] 		= 'f';
			$rec['amount'] 			= $rpselisih; // default 100 biar tampil dulu
			$rec['real_amount']		= $rpselisih;
			$sql = "SELECT * FROM bill_patient_row WHERE 1=2";
			$rs  = $base->dbQuery($sql);
			$sqlu[] = $base->db->getInsertSql($rs, $rec);
			
			$totum += $rpselisih;
		}
		
		// hitung selisih operasi dgn penyulit
		$cbopselisih 	= $this->get_var('cbopselisih');
		$rpopselisih 	= $this->get_var('rpopselisih',100);
		if($cbopselisih=='t')
		{
			$rec = array();
			$rec['regpid'] 			= $regpid;
			$rec['bphid'] 			= 1;
			$rec['bill_id'] 		= '-1';
			$rec['description'] = 'Selisih Biaya Operasi dengan Penyulit';
			$rec['item_type'] 	= 3;
			$rec['is_paket'] 		= 'f';
			$rec['amount'] 			= $rpopselisih; // default 100 biar tampil dulu
			$rec['real_amount'] = $rpopselisih;
			$sql = "SELECT * FROM bill_patient_row WHERE 1=2";
			$rs  = $base->dbQuery($sql);
			$sqlu[] = $base->db->getInsertSql($rs, $rec);
			
			$totum += $rpopselisih;
		}
		
		// hitung selisih operasi cito
		$cbcito 	= $this->get_var('cbcito');
		$rpcito 	= $this->get_var('rpcito',100);
		if($cbcito=='t')
		{
			$rec = array();
			$rec['regpid'] 			= $regpid;
			$rec['bphid'] 			= 1;
			$rec['bill_id'] 		= '-1';
			$rec['description'] = 'Selisih Biaya Operasi Cyto';
			$rec['item_type'] 	= 3;
			$rec['is_paket'] 		= 'f';
			$rec['amount'] 			= $rpcito; // default 100 biar tampil dulu
			$rec['real_amount'] = $rpcito;
			$sql = "SELECT * FROM bill_patient_row WHERE 1=2";
			$rs  = $base->dbQuery($sql);
			$sqlu[] = $base->db->getInsertSql($rs, $rec);
			
			$totum += $rpcito;
		}
		
		// delete dulu administrasi
		//$sqlu[] = "DELETE FROM bill_patient_row WHERE regpid=".$regpid." AND bphid=24 AND bill_id=-2";
		// hitung and insert biaya administrasi
		
		//if($tot_umum>0)
		//{
		//	$rec = array();
		//	$rec['regpid'] 			= $regpid;
		//	$rec['bphid'] 			= 24;
		//	$rec['bill_id'] 		= '-2';
		//	$rec['description'] = 'Administrasi';
		//	$rec['item_type'] 	= 3;
		//	$rec['is_paket'] 		= 'f';
		//	$rec['amount'] 			= ($tot_umum * (5/100));
		//	$rec['real_amount'] = ($tot_umum * (5/100));
		//	$sql = "SELECT * FROM bill_patient_row WHERE 1=2";
		//	$rs  = $base->dbQuery($sql);
		//	$sqlu[] = $base->db->getInsertSql($rs, $rec);
		//} */
				
		// Update obat operasi secara otomatis
		/*if($rand_ppid!='')
		{
			//$sqlu[] = "UPDATE bill_patient_row SET amount=0,discount=(amount+discount),is_paket='t',item_type=1,ppid=".$rand_ppid." WHERE regpid=".$regpid." AND bphid=29";
			
			$sql = "SELECT x.kode_trans_d FROM transaksi_d x,transaksi y WHERE x.kode_trans=y.kode_trans AND y.noreg=".$regpid." AND x.is_dijamin='t'";
			$kode_trans_des = $base->db->GetCol($sql);
			
			if(!empty($kode_trans_des))
			{
				$imp_ktd = implode(",",$kode_trans_des);
				//$sqlu[] = "UPDATE bill_patient_row 
				//					 SET amount=0,discount=(amount+discount),is_paket='t',item_type=1,ppid=".$rand_ppid." 
				//					 WHERE regpid=".$regpid." AND bphid=16 AND bprid IN(".$imp_ktd.")";
				$sqlu[] = "UPDATE bill_patient_row 
									 SET is_paket='t',item_type=1,ppid=".$rand_ppid." 
									 WHERE regpid=".$regpid." AND bphid=16 AND bprid IN(".$imp_ktd.")";
			}
		}
		*/
		
		// SET proses =  true;
		if(!empty($sqlu))
			$sqlu[] = "UPDATE paket_pasien SET is_processed='t' WHERE regpid=".$regpid."";
		
		// Update sjp, cuma buat di kwitansinya aja
		$sqlu[] = "UPDATE regpatient SET sjp=".$sjp." WHERE regpid=".$regpid."";
			
		foreach($sqlu as $kk => $vv)
		{
			if($vv != '')
			{
				$ok = $base->dbQuery($vv);
				if(!$ok)
				{
					$base->db->rollBackTrans();
					break;
				}
			}
		}
		
		if($base->db->debug)
		{
			$base->db->rollBackTrans();
			die('END OF DEBUG');
		}
				
		if($ok)
		{
			$base->db->commitTrans();
		}
		
		die("<script language='javascript'>window.opener.location.reload();window.close();</script>");		
		/*die("<script language='javascript'>window.opener.location.reload();window.location.replace('?mod=kasir_paket_detail&cmd=list_hasil_calculate&regpid=".$regpid."&pid=".$pid."&".MYSID."');</script>");		
		*/
	} /*}}}*/
	
	function sub_edit_sjp_act($base) /*{{{*/
	{
		$base->db->debug = true;
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		$jkid = $this->get_var('jkid',0);
		
		$sqlu = array();
		
		$sqlu[] = "UPDATE regpatient SET sjp=".jkid." WHERE regpid=".$regpid;
		
		$sql = "SELECT a.bprid,a.description
									 ,get_tarif_bill_patient_row('perusahaan',a.bprid,".jkid.") AS perusahaan
									 ,get_tarif_bill_patient_row('pasien',a.bprid,".jkid.") AS pasien
									 ,get_tarif_bill_patient_row('perusahaan',a.bprid,".jkid.") + get_tarif_bill_patient_row('pasien',a.bprid,".jkid.") AS total
									 ,a.amount,a.discount
									 ,a.is_paket,a.item_type,a.ppid
									 ,(CASE WHEN a.item_type=1 THEN
													0
										 WHEN a.item_type=2 THEN
													get_tarif_bill_patient_row('pasien',a.bprid,".jkid.")
										 ELSE
													get_tarif_bill_patient_row('perusahaan',a.bprid,".jkid.") + get_tarif_bill_patient_row('pasien',a.bprid,".jkid.")
										 END) AS new_amount
									 ,(CASE WHEN a.item_type=1 THEN
													get_tarif_bill_patient_row('perusahaan',a.bprid,".jkid.") + get_tarif_bill_patient_row('pasien',a.bprid,".jkid.")
										 WHEN a.item_type=2 THEN
													get_tarif_bill_patient_row('perusahaan',a.bprid,".jkid.")
										 ELSE 0 END) AS new_discount
						FROM   bill_patient_row a
						WHERE  a.regpid=".$regpid;
		$rs  = $base->dbQuery($sql);
		while(!$rs->EOF)
		{
			if($rs->fields['new_amount']+$rs->fields['new_discount']==0)
			{
				/************************ KALO new_amount + new_discount = nol MAKA BYPASS SAJAH **********************/
				continue;
				/************************ KALO new_amount + new_discount = nol MAKA BYPASS SAJAH **********************/
			}
			
			$sqlu[] = "	UPDATE 	bill_patient_row SET amount=".$rs->fields['new_amount'].",discount=".$rs->fields['new_discount']." 
													,real_amount=".$rs->fields['new_amount']+$rs->fields['new_discount']."
									WHERE 	regpid=".$regpid." AND bprid=".$rs->fields['bprid'];
			
			
			// MULAI eksekyute
			$base->db->beginTrans();
			$base->kcfg['soft_error'] = true;
			
			foreach($sqlu as $k => $v)
			{
				$ok = $base->dbQuery($v);
				if(!$ok)
				{
					$base->db->rollBackTrans();
				}
			}
			
			if($base->db->debug)
			{
				$base->db->rollBackTrans();
				die('END OF DEBUG');
			}
			if($ok)
				$base->db->commitTrans();
				
			$rs->moveNext();
		}
		
		
		die("<script language='javascript'>window.opener.location.reload();window.location.replace('?mod=kasir_paket_detail&cmd=list_hasil_calculate&regpid=".$regpid."&pid=".$pid."&".MYSID."');</script>");		
	} /*}}}*/
	
	function is_bill_created($base)/*{{{*/
	{
		$regpid = $this->get_var('regpid');
		$sql = "SELECT 't' FROM bill_patient WHERE regpid=".$regpid." LIMIT 1";
		$created = $base->dbGetOne($sql);
		if($created=='t')
			return true;
		else
			return false;
	}/*}}}*/
	
	function sub_get_harga_std($base)/*{{{*/
	{
		$mybprid = $this->get_var('mybprid');
		$myregpid = $this->get_var('myregpid');
	
		$sql = "select a.*, b.hcid from regpatient a, vhotel_allbed b WHERE a.current_bed_nr = b.hbid AND a.regpid = ".$myregpid;
		$rsreg = $base->dbquery($sql);
		
		$sql = "select a.*, coalesce(b.ttid,1) as ttid from bill_patient_row a LEFT JOIN person b ON coalesce(a.doctor_id,0) = b.pid WHERE a.bprid = ".$mybprid;
		$rs = $base->dbquery($sql);
	
		$mybphid 		= $rs->fields['bphid'];
		
		if($rs->fields['numcount'] < 0) // untuk returan
			$mybill_id		= $base->dbgetone("select bill_id from bill_patient_row where bprid = ".$rs->fields['retur_bprid']);
		else
			$mybill_id		= $rs->fields['bill_id'];
		
		$myhcid			= $rsreg->fields['hcid'];
		if($myhcid=='') $myhcid = 0;
		$mytitle		= $rs->fields['description'];
		$myifirm_id		= 0;
		$mybphid_type	= ($rs->fields['bphid_type']=='') ? 'null' : $rs->fields['bphid_type'];
		$myttid			= $rs->fields['ttid'];
		$myfgid			= 1;
		
		$sql = "SELECT get_bill_price_braw(".$mybphid.",".$mybill_id.",".$myhcid.",'".$mytitle."',".$myifirm_id.",".$mybphid_type.",".$myttid.",".$myfgid.")";
		$hasil[0] = $base->dbgetone($sql);
		
		$sql = "SELECT get_bill_price_braw_cost_dr(".$mybphid.",".$mybill_id.",".$myhcid.",'".$mytitle."',".$myifirm_id.",".$mybphid_type.",".$myttid.",".$myfgid.")";
		$hasil[1] = $base->dbgetone($sql);
						
        die(json_encode($hasil));		
	}/*}}}*/
		
	function sub_get_selisih_umum($base)/*{{{*/
	{
		$mybprid = $this->get_var('mybprid');
		$myregpid = $this->get_var('myregpid');
		$myppid = $this->get_var('myppid');
		$jaminan = $this->get_var('jaminan');
	
		$sql = "select a.*, b.hcid , c.fgid as pasienfgid
				from regpatient a LEFT JOIN insurance_firm c ON a.ifirm_id = c.ifirm_id
						, vhotel_allbed b 
				WHERE a.current_bed_nr = b.hbid AND a.regpid = ".$myregpid;
		$rsreg = $base->dbquery($sql);
				
		$sql = "select a.*, coalesce(b.ttid,1) as ttid from bill_patient_row a LEFT JOIN person b ON coalesce(a.doctor_id,0) = b.pid WHERE a.bprid = ".$mybprid;
		$rs = $base->dbquery($sql);
	
		$mybphid 		= $rs->fields['bphid'];
		
		if($rs->fields['numcount'] < 0) // untuk returan
			$mybill_id		= $base->dbgetone("select bill_id from bill_patient_row where bprid = ".$rs->fields['retur_bprid']);
		else
			$mybill_id		= $rs->fields['bill_id'];
		
		if($myppid!='')
			$paket_hcid		= $base->dbgetone("select hcid from paket_pasien where ppid = ".$myppid);
		else
		{
			$paket_hcid = $jaminan;
			if($paket_hcid=='')
				$paket_hcid		= $rsreg->fields['hcid'];
		}
			
		if($paket_hcid =='') $paket_hcid = 0;
		$pasienfgid		= ($rsreg->fields['pasienfgid'] == '') ? 1 : $rsreg->fields['pasienfgid'];
		
		$myhcid			= $rsreg->fields['hcid'];	
		if($myhcid =='') $myhcid = 0;
		
		$mytitle		= $rs->fields['description'];
		$myifirm_id		= 0;
		$mybphid_type	= ($rs->fields['bphid_type']=='') ? 'null' : $rs->fields['bphid_type'];
		$myttid			= $rs->fields['ttid'];
		$myfgid			= 1;
		
		// untuk kelas registrasi [UMUM]
		$hasil1 = array();
		$sql = "SELECT get_bill_price_braw(".$mybphid.",".$mybill_id.",".$myhcid.",'".$mytitle."',".$myifirm_id.",".$mybphid_type.",".$myttid.",".$myfgid.")";
		$hasil1[0] = $base->dbgetone($sql);		
		$sql = "SELECT get_bill_price_braw_cost_dr(".$mybphid.",".$mybill_id.",".$myhcid.",'".$mytitle."',".$myifirm_id.",".$mybphid_type.",".$myttid.",".$myfgid.")";
		$hasil1[1] = $base->dbgetone($sql);		
		
		// untuk kelas paket [UMUM]		
		$hasil2 = array();
		$sql = "SELECT get_bill_price_braw(".$mybphid.",".$mybill_id.",".$paket_hcid.",'".$mytitle."',".$myifirm_id.",".$mybphid_type.",".$myttid.",".$myfgid.")";
		$hasil2[0] = $base->dbgetone($sql);		
		$sql = "SELECT get_bill_price_braw_cost_dr(".$mybphid.",".$mybill_id.",".$paket_hcid.",'".$mytitle."',".$myifirm_id.",".$mybphid_type.",".$myttid.",".$myfgid.")";
		$hasil2[1] = $base->dbgetone($sql);	
		
		// untuk kelas paket [PENJAMIN]		
		$hasil3 = array();
		$sql="SELECT get_bill_price_braw(".$mybphid.",".$mybill_id.",".$paket_hcid.",'".$mytitle."',".$myifirm_id.",".$mybphid_type.",".$myttid.",".$pasienfgid.")";
		$hasil3[0] = $base->dbgetone($sql);		
		$sql="SELECT get_bill_price_braw_cost_dr(".$mybphid.",".$mybill_id.",".$paket_hcid.",'".$mytitle."',".$myifirm_id.",".$mybphid_type.",".$myttid.",".$pasienfgid.")";
		$hasil3[1] = $base->dbgetone($sql);		
		
		$selisihdr = $hasil1[1] - $hasil2[1];
		$selisihtarif = $hasil1[0] - $hasil2[0];
		$paketkelasdr = $hasil3[1];
		
		$jasadr = $paketkelasdr + $selisihdr;
		
		$hasil = array();
		if($selisihtarif > 0)
		{
			$hasil[0] = $selisihtarif;
			$hasil[1] = $jasadr;		
		}
		else
		{
			$hasil[0] = 0;
			$hasil[1] = $hasil1[1];		
		}
				
        die(json_encode($hasil));		
	}/*}}}*/
	
	function sub_get_selisih_jamin($base)/*{{{*/
	{
		$mybprid = $this->get_var('mybprid');
		$myregpid = $this->get_var('myregpid');
		$myppid = $this->get_var('myppid');
		$jaminan = $this->get_var('jaminan');
	
		$sql = "select a.*, b.hcid , c.fgid as pasienfgid
				from regpatient a LEFT JOIN insurance_firm c ON a.ifirm_id = c.ifirm_id
						, vhotel_allbed b 
				WHERE a.current_bed_nr = b.hbid AND a.regpid = ".$myregpid;
		$rsreg = $base->dbquery($sql);
		
		$sql = "select a.*, coalesce(b.ttid,1) as ttid from bill_patient_row a LEFT JOIN person b ON coalesce(a.doctor_id,0) = b.pid WHERE a.bprid = ".$mybprid;
		$rs = $base->dbquery($sql);
	
		$mybphid 		= $rs->fields['bphid'];
		
		if($rs->fields['numcount'] < 0) // untuk returan
			$mybill_id		= $base->dbgetone("select bill_id from bill_patient_row where bprid = ".$rs->fields['retur_bprid']);
		else
			$mybill_id		= $rs->fields['bill_id'];
		
		if($myppid!='')
			$paket_hcid		= $base->dbgetone("select hcid from paket_pasien where ppid = ".$myppid);
		else
		{
			$paket_hcid = $jaminan;
			if($paket_hcid=='')
				$paket_hcid		= $rsreg->fields['hcid'];
		}
			
		if($paket_hcid =='') $paket_hcid = 0;
		
		$pasienfgid		= ($rsreg->fields['pasienfgid'] == '') ? 1 : $rsreg->fields['pasienfgid'];
		
		$myhcid			= $rsreg->fields['hcid'];			
		if($myhcid =='') $myhcid = 0;
		
		$mytitle		= $rs->fields['description'];
		$myifirm_id		= 0;
		$mybphid_type	= ($rs->fields['bphid_type']=='') ? 'null' : $rs->fields['bphid_type'];
		$myttid			= $rs->fields['ttid'];
		$myfgid			= 1;
		
		// untuk kelas registrasi [UMUM]
		$hasil1 = array();
		$sql = "SELECT get_bill_price_braw(".$mybphid.",".$mybill_id.",".$myhcid.",'".$mytitle."',".$myifirm_id.",".$mybphid_type.",".$myttid.",".$myfgid.")";
		$hasil1[0] = $base->dbgetone($sql);	
		$sql = "SELECT get_bill_price_braw_cost_dr(".$mybphid.",".$mybill_id.",".$myhcid.",'".$mytitle."',".$myifirm_id.",".$mybphid_type.",".$myttid.",".$myfgid.")";
		$hasil1[1] = $base->dbgetone($sql);		
		
		// untuk kelas paket [PENJAMIN]		
		$hasil2 = array();
		$sql = "SELECT get_bill_price_braw(".$mybphid.",".$mybill_id.",".$paket_hcid.",'".$mytitle."',".$myifirm_id.",".$mybphid_type.",".$myttid.",".$pasienfgid.")";
		$hasil2[0] = $base->dbgetone($sql);		
		$sql = "SELECT get_bill_price_braw_cost_dr(".$mybphid.",".$mybill_id.",".$paket_hcid.",'".$mytitle."',".$myifirm_id.",".$mybphid_type.",".$myttid.",".$pasienfgid.")";
		$hasil2[1] = $base->dbgetone($sql);		
		
		$selisihdr = $hasil1[1] - $hasil2[1];
		$selisihtarif = $hasil1[0] - $hasil2[0];
		$paketkelasdr = $hasil2[1];
		
		$jasadr = $paketkelasdr + $selisihdr;
		
		$hasil = array();
		if($selisihtarif > 0)
		{
			$hasil[0] = $selisihtarif;
			$hasil[1] = $jasadr;		
		}
		else
		{
			$hasil[0] = 0;
			$hasil[1] = $hasil1[1];		
		}
		
        die(json_encode($hasil));		
	}/*}}}*/

	function sub_paket_kunjungan_list($base) /*{{{*/
	{
		//$base->db->debug = true;
		
    	$tpl = $base->_get_tpl("paket_kunjungan_list.html");
		$tpl->defineDynamicBlock('row');
		$dp = new dateparse;
		
		$status = $this->get_var('status', 0);
		$pasien = $this->get_var('pasien');
		$prid = $this->get_var('prid');
		
		$mydate1 =$this->get_var('mydate1','01-'.date('m-Y'));
		$mydate2 =$this->get_var('mydate2',date('d-m-Y'));
				
		$mytgl1 = explode("-",$mydate1);
		$mytgl1 = $mytgl1[2].'-'.$mytgl1[1].'-'.$mytgl1[0];
		
		$mytgl2 = explode("-",$mydate2);
		$mytgl2 = $mytgl2[2].'-'.$mytgl2[1].'-'.$mytgl2[0];

		$sql_cb = "select 'ALL' as status,-1 as statusbayar
				   union ALL
				   select 'AKTIF' as status,0 as status 
				   union ALL
				   select 'SELESAI' as status,1 as status
				   union ALL
				   select 'TUTUP' as status,2 as status";
		
		$rs_cb = $base->dbquery($sql_cb);			
		$cmbstatus = $rs_cb->getmenu2('status',$status,false,false,0,'class="textbox" onchange="change_disp(this.value)"');
		
		$sql_cb = "select paket_nama, prid FROM paket_rawat WHERE is_paket_kunjungan = 't' ORDER BY paket_nama";
		
		$rs_cb = $base->dbquery($sql_cb);	
		$cmbpaket = $rs_cb->getmenu2('prid',$prid,true,false,0,'class="textbox"');

		$tpl->assign(array(						
			'TITLE' 		=> $base->getlang('LIST PAKET KUNJUNGAN'),
			'MYDATE1'		=> $mydate1,
			'MYDATE2'		=> $mydate2,
			'CMBSTATUS'		=> $cmbstatus,
			'CMBPAKET'		=> $cmbpaket,
			'DISPPERIOD'	=> ($status==0) ? 'style="display:none"' : '',
			'VCPASIEN'		=> $pasien,
			'SID'			=> MYSID,
		));
		
		if($status!=-1) // jika bukan all
			$sqlfilter .= " AND a.status = ".$status." ";
		
		if($status != 0) // jika bukan aktif, harus pakai periode
			$sqlfilter .= " AND DATE(a.tgl_register_paket) BETWEEN '".$mydate1."' AND '".$mydate2."' ";
									
		if($pasien!='')
			$sqlfilter .= " AND LOWER(b.name_real) LIKE '%".strtolower($pasien)."%' ";
		
		if($prid!='')
			$sqlfilter .= " AND a.prid = ".$prid." ";

		$sql = "SELECT a.ppkid, a.tgl_register_paket, a.tarif, a.jumlah_kunjungan, a.status,
						b.pid, b.name_real,
						c.paket_nama,
						COUNT(d.regpid) as jml_reg
				FROM paket_pasien_kunjungan a		
				 		JOIN person b ON a.pid = b.pid
						JOIN paket_rawat c ON a.prid = c.prid
						LEFT JOIN paket_pasien d ON a.ppkid = d.ppkid
				WHERE 1=1 ".$sqlfilter."
				GROUP BY a.ppkid, a.tgl_register_paket, a.tarif, a.jumlah_kunjungan, a.status,
						b.pid, b.name_real,
						c.paket_nama
				ORDER BY tgl_register_paket ";
		$rs = $base->dbquery($sql);
		
		if($rs->EOF)
			$tpl->assign('row','<tr><td colspan="9">'.$base->getLang('Data Kosong').'</td></tr>');

		$no = 1;

		while(!$rs->EOF)
		{
			//$this->myprint_r($rs->fields);

			if($rs->fields['status'] == 0)
			{
				$status = 'AKTIF';
				$vclass = '';
				$img = "rejected.gif";
			}
			elseif($rs->fields['status'] == 1)
			{
				$status = 'SELESAI';
				$vclass = 'bg-color-greenLight';
				$img = "approved.gif";
			}
			elseif($rs->fields['status'] == 2)
			{
				$status = 'TUTUP';
				$vclass = 'bg-color-redLight';
				$img = "pending.gif";
			}
						
			$tpl->assignDynamic('row',array(
				'VCLASS'		=> $vclass,
				'VNO'			=> $no++,
				'VPPKID'		=> $rs->fields['ppkid'],
				'VTGL'			=> $dp->dbtstamp2stringlong($rs->fields['tgl_register_paket']),
				'VRM'			=> $this->get_medical_record_id($rs->fields['pid']),
				'VPASIEN'		=> $rs->fields['name_real'],
				'VPAKET'		=> $rs->fields['paket_nama'],
				'VJMLKUNJ'		=> $rs->fields['jumlah_kunjungan'],
				'VJMLREG'		=> $rs->fields['jml_reg'],
				'VSTATUS'		=> $status,
				'VFIMG'			=> $img,
			));
			$tpl->parseConcatDynamic('row');
			$rs->movenext();
		}
		
    	$this->tpl =& $tpl;	
	} /*}}}*/

	function sub_edit_status_paket_kunjungan($base) /*{{{*/
	{
		//$base->db->debug = true;

    	$tpl = $base->_get_tpl("edit_status_paket_kunjungan.html");
		
		$ppkid = $this->get_var('ppkid');
		
		$sql = "SELECT a.ppkid, a.tgl_register_paket, a.tarif, a.jumlah_kunjungan, a.status,
						b.pid, b.name_real,
						c.paket_nama,
						COUNT(d.regpid) as jml_reg
				FROM paket_pasien_kunjungan a
				 		JOIN person b ON a.pid = b.pid
						JOIN paket_rawat c ON a.prid = c.prid
						LEFT JOIN paket_pasien d ON a.ppkid = d.ppkid
				WHERE 1=1 AND a.ppkid = ".$ppkid."
				GROUP BY a.ppkid, a.tgl_register_paket, a.tarif, a.jumlah_kunjungan, a.status,
						b.pid, b.name_real,
						c.paket_nama
				ORDER BY tgl_register_paket ";
		$rs = $base->dbquery($sql);
		
		$status = $rs->fields['status'];
				
		if($status==1) // kalau sudah selesai ngga bisa diapa2in lagi, mesti cancel dari kasir
			die("<script>alert('".$base->getlang('Paket Kunjungan sudah selesai')."');window.close();</script>");
		
		if($status==0) // kalau aktif maka aksinya adalah menutup
		{
			$title = $base->getlang('TUTUP PAKET KUNJUNGAN');
			$act = 'tutup';
		}
		if($status==2) // kalau tutup maka aksinya adalah mengaktifkan
		{
			$title = $base->getlang('AKTIFKAN PAKET KUNJUNGAN');
			$act = 'buka';
		}
				
		$tpl->assign(array(						
			'TITLE' 		=> $title,
			
			'VPPKID'		=> $ppkid,
			'VACT'			=> $act,
			
			'SIMPAN' 		=> $base->getlang('Simpan'),
			'TUTUP'			=> $base->getlang('Tutup'),
			
			'PAKET'			=> $base->getlang('Paket'),
			'RM'			=> $base->getlang('RM'),
			'PASIEN'		=> $base->getlang('Pasien'),
			'JMLKUNJ'		=> $base->getlang('Jumlah Kunjungan'),
			'JMLREG'		=> $base->getlang('Jumlah Reg.'),
			
			'VPAKET' 		=> $rs->fields['paket_nama'],
			'VPID'			=> $rs->fields['pid'],
			'VRM'			=> $this->get_medical_record_id($rs->fields['pid']),
			'VPASIEN' 		=> $rs->fields['name_real'],
			'VJMLKUNJ' 		=> $rs->fields['jumlah_kunjungan'],
			'VJMLREG'		=> $rs->fields['jml_reg'],
			
			'SID'			=> MYSID,
		));
		
    	$this->tpl =& $tpl;	
	} /*}}}*/
		
	function sub_edit_status_paket_kunjungan_act($base) /*{{{*/
	{
		//$base->db->debug = true;
		
		$act = $this->get_var('act');
		$ppkid = $this->get_var('ppkid');
		$pid = $this->get_var('pid');
		
		$base->db->beginTrans();
		
		// menutup paket yang masih aktif	
		if($act=='tutup')
		{			
			$sqli = "UPDATE paket_pasien_kunjungan 
						SET status = 2,
							close_id = ".$this->S['userdata']->pid.",
							close_time = now()
						WHERE ppkid = ".$ppkid;
		}
		
		// mengaktifkan kembali paket yg sudah ditutup
		if($act=='buka')
		{			
			$sqli = "UPDATE paket_pasien_kunjungan 
						SET status = 0,
							modify_id = ".$this->S['userdata']->pid.",
							modify_time = now(),
							close_id = NULL,
							close_time = NULL
						WHERE ppkid = ".$ppkid;
		}

		$ok  = $base->dbQuery($sqli);
					
		/*-----------------DEBUG-----------------*/
		if($base->db->debug)
		{
			$base->db->rollBackTrans();
			die('DEBUG');
		}
		/*-----------------DEBUG-----------------*/
		
		if($ok)
		{
			$base->db->CommitTrans();		
			$error_msg = 'Paket telah di'.$act.'.';
		}
		else
		{
			$base->db->rollBackTrans();	
			$error_msg = 'Paket GAGAL di'.$act.'.';
		}
	
		die("<script>alert('".$error_msg."');window.close();window.opener.location.reload();</script>");
		
	}/*}}}*/


  function get_radiotherapy_ke($base, $pid, $rtsid) {
    $sql = "WITH patient_orders AS (
            SELECT rto.radiotherapy_ke, rto.is_closed
            FROM radio_therapy_order rto
            JOIN regpatient rp ON rto.regpid = rp.regpid
            WHERE rp.pid = $pid
              AND rto.rtsid = $rtsid
        ),
        last_order AS (
            SELECT *
            FROM patient_orders
            ORDER BY radiotherapy_ke DESC
            LIMIT 1
        )
        SELECT
            CASE
                WHEN last_order.is_closed = TRUE THEN 1
                ELSE last_order.radiotherapy_ke + 1
            END AS next_radiotherapy_ke
        FROM last_order
    ";

    $result = $base->dbquery($sql);    
    // Jika tidak ada order sebelumnya, maka mulai dari 1
    return isset($result->fields['next_radiotherapy_ke']) ? (int)$result->fields['next_radiotherapy_ke'] : 1;
}



}
?>
