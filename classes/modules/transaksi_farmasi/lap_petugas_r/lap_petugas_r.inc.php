<?php
/**
  * @author erik <erik@terakorp.com>  
  * last: 07 17 2012
*/
loadClass('dateparse');
class lap_petugas_r extends transaksi_farmasi
{
	function lap_petugas_r(&$base,$submenu="")/*{{{*/
	{
		if (!defined("BASE_LOADED")) die("lap_petugas_r: base class not loaded");
		#run parent's constructor
		$this->Modules();
		if(method_exists($this,"sub_$submenu"))
		{
		  $func = "sub_$submenu";
		  $this->$func($base);
		}
		else
		{
		  htmldie("lap_petugas_r: no submenu '$submenu' function");
		}
		return $this;
	}/*}}}*/
	
	function sub_controller($base) /*{{{*/
	{
		$submenu = $this->Q['cmd'];
		$func = "sub_".$submenu;
		if(method_exists($this,$func))
		{
			return $this->$func($base);
		}
		else
		{
			die("controller : no submenu '".$submenu."'");
		}
	}/*}}}*/
	
	function sub_list_uang_r($base)/*{{{*/
	{
		// if ($this->S['userdata']->pid == 1) $base->db->debug = true;
		$tpl = $base->_get_tpl('lap_petugas_r.html');
		$tgl1 = $this->get_var('tgl1',date('d-m-Y'));		
		$tgl2 = $this->get_var('tgl2',date('d-m-Y'));	
		$id_user = 	$this->get_var('id_user');
		/*$selisih = $this->get_var('selisih');
		
		$tipe_resep = $this->get_var('tipe_resep');
		$sq_cbtr = "SELECT 'Racikan', 'racikan' UNION ALL
					SELECT 'Non Racikan', 'nonracikan'";
		$rs_cbtr = $base->dbquery($sq_cbtr);
		$cbtr    = $rs_cbtr->getMenu2('tipe_resep',$tipe_resep,true,false,true,' id="tipe_resep" class="textbox"');
		
		$status_resep = $this->get_var('status_resep');
		$sq_cbsr = "SELECT 'Sudah Diambil', 'sudah' UNION ALL
					SELECT 'Belum Diambil', 'belum'";
		$rs_cbsr = $base->dbquery($sq_cbsr);
		$cbsr    = $rs_cbsr->getMenu2('status_resep',$status_resep,true,false,true,' id="status_resep" class="textbox"');
		
		$smat = $this->get_var('smat','=');
		$sq_cbmat = "SELECT '=', 1 UNION ALL
					 SELECT '>', 2 UNION ALL
					 SELECT '>=', 3 UNION ALL
					 SELECT '<', 4 UNION ALL
					 SELECT '<=', 5";
		$rs_cbmat = $base->dbquery($sq_cbmat);
		$cbmat    = $rs_cbmat->getMenu2('smat',$smat,false,false,true,' id="smat" class="textbox"');
		
		$kode_gk = $this->get_var('kode_gk',78);
		$sql = " SELECT b.otoritas_d AS nama_ruang,b.kode_otoritas_d AS kode_ruang 
				 FROM mst_otoritas_d b WHERE is_apotek='1' 
				 AND kode_otoritas_d = $kode_gk 
				 ORDER BY otoritas_d DESC";
		$rs_gudang = $base->dbquery($sql);
		$cbgudang  = $rs_gudang->getMenu2('kode_gk',$kode_gk,false,false,0,'id="kode_gk"');*/
		
		$rs_cmbuser = $base->dbquery("SELECT y.name_real, y.pid
									  FROM
										 (SELECT DISTINCT aa.create_id
										  FROM 
											  ((SELECT DISTINCT a.create_id FROM transaksi a)
											  UNION ALL
											  (SELECT DISTINCT a.create_id FROM gl_trans a WHERE a.gttid = 55)) aa) x,
										  person y
									  WHERE x.create_id = y.pid
									  ORDER BY y.name_real");
		$cmbuser = $rs_cmbuser->getmenu2('id_user',$id_user,true,false,0,'class="textbox" id="id_user"');
	
		$sql = "(SELECT 'UMUM' as ifirm_name, -1 as ifirm_id)
        UNION ALL
        (SELECT '[ALL PENJAMIN]' as ifirm_name, -2 as ifirm_id)
        UNION ALL
        (SELECT ifirm_name, ifirm_id
        FROM insurance_firm
        WHERE is_penjamin IS TRUE
        ORDER BY LOWER(ifirm_name))";
    $rsPenjamin  = $base->dbquery($sql);
    $cb_penjamin = $rsPenjamin->GetMenu2('penjamin',$this->get_var('penjamin', 'ALL'),true,false,0,'class="textbox" id="penjamin"');

		$is_inpatient = $this->get_var('is_inpatient');
		$sql = "SELECT '[ALL]', ''
        UNION ALL
        SELECT 'Rawat Inap', 't'
        UNION ALL
        SELECT 'Rawat Jalan', 'f'";
    $rs_inpatient = $base->dbquery($sql);
    $cb_inpatient = $rs_inpatient->GetMenu2('is_inpatient', $is_inpatient, false, false, 0, 'class="textbox" id="is_inpatient"');
		
		$tpl->assign(array(
		'tgl1' 		=> $tgl1,
		'tgl2' 		=> $tgl2,
		'CMBUSER'	=> $cmbuser,
		'CMBPENJAMIN' => $cb_penjamin,
		'CMBINPATIENT' => $cb_inpatient,
		//'CBTR'		=> $cbtr,
		//'CBSR'		=> $cbsr,
		//'CBMAT'		=> $cbmat,
		//'vselisih'	=> $selisih,
		//'CBGUDANG'  => $cbgudang,
		));
		
		if($this->get_var('is_show') == 't')
		{
			$this->_list_uang_r_grid($base);
			$tpl->assign('GRID', $this->tpl ? $this->tpl->parsedPage() : '');
		}
		else
		{
			$tpl->assign('GRID', '');
		}
    	$this->tpl = $tpl;
	}/*}}}*/
	
	//new edit icep 050814, supaya sama dengan laporan penjualan obat, qry nya di rubah
    function _list_uang_r_grid($base, $prn='_grid')/*{{{*/
  	{
		//$base->db->debug = true;
    	$tpl = $base->_get_tpl('lap_petugas_r'.$prn.'.html');
    	$tpl->defineDynamicBlock('row');
    	$dp = new dateparse;
		//get post variable
		$tgl1 = $this->get_var('tgl1',date('d-m-Y'));
		$tgl2 = $this->get_var('tgl2',date('d-m-Y'));
		$id_user = 	$this->get_var('id_user');
		$penjamin = $this->get_var('penjamin');
		$is_inpatient = $this->get_var('is_inpatient');
		
		$addsql = "";
        $addsql_retur = "";
        //nyari jumlah tuslah
        $xpot = array();
        $kodepot = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='kode_brg_pot' ");
        if($kodepot!=""){
            $arpot = explode(",",$kodepot);
            foreach($arpot as $k=>$v){
                $xpot[$v] = $v;
            }
        }
		
		if($id_user != '')
		{
			$addsql .= " AND a.create_id = ".$id_user." ";
            $addsql_retur .= " AND create_id = ".$id_user." ";
		}

		if($penjamin!='')
    {
      if($penjamin=='-1') // UMUM
        #$sqlwhere .= ' AND f.ifirm_id IS NULL ';
        $addsql .= ' AND d.ifirm_id IS NULL ';
      if($penjamin=='-2') // ALL DIJAMIN
        #$sqlwhere .= ' AND f.ifirm_id IS NOT NULL ';
        $addsql .= ' AND d.ifirm_id IS NOT NULL ';
      if($penjamin=='-3') // ALL
              $addsql .= '';
      if($penjamin > 0)
        $addsql .= ' AND d.ifirm_id = '.$penjamin.' ';
    }

		if (!empty($is_inpatient)) {
			$addsql .= " AND d.is_inpatient = '{$is_inpatient}'";
		}
		
        $sqx = "SELECT 
                (CASE WHEN LOWER(a.title) = 'retur' THEN a.bill_id ELSE c.kode_trans END) as kode_trans,
                COALESCE(b.embalase,0) as embalase, 
                (CASE WHEN LOWER(a.title) = 'retur' THEN i.kode_brg ELSE b.kode_brg END) as kode_brg,
                COALESCE((a.amount+a.potongan),0) as jumlah
                FROM bill_patient_row a
                LEFT JOIN transaksi_d b ON a.bill_id = b.kode_trans_d
                LEFT JOIN transaksi c ON b.kode_trans = c.kode_trans
                INNER JOIN regpatient d ON a.regpid = d.regpid
                LEFT JOIN person e ON d.pid = e.pid
                LEFT JOIN (
                            SELECT kode_brg, kode_satuan, SUM(vol) as banyak, other_id, reff_code,gltid
                            FROM gl_transdetail
                            WHERE gttid = 55
                                  AND (DATE(trans_date) BETWEEN date('$tgl1')  AND date('$tgl2'))
                                  AND gttid_type = 1
                    			 {$addsql_retur}					  
                            GROUP BY kode_brg, kode_satuan, other_id, reff_code, gltid
                            ) i ON a.retur_bprid = i.other_id
                                    -- biar ga duplikat di filter BILL_ID nya
                                     AND i.gltid = a.bill_id
                WHERE a.bphid IN (16,29,30,40,43) {$addsql}
                AND (DATE(a.input_date) BETWEEN date('$tgl1')  AND date('$tgl2'))";
		//echo "<pre>$sqx</pre>";
        $rsx = $base->dbQuery($sqx);
        $tuslah = array();
        $resep = array();
        while(!$rsx->EOF)
		{			
			$resep[$rsx->fields['kode_trans']]['jumlah'] += $rsx->fields['jumlah'];
			$resep[$rsx->fields['kode_trans']]['embalace'] += $rsx->fields['embalase'];
			$tuslah['jumlah'] += $rsx->fields['jumlah'];
			$tuslah['embalace'] += floatval($rsx->fields['embalase']);
			
			if($rsx->fields['kode_brg'] == 'OBT00000')
			{
				$resep[$rsx->fields['kode_trans']]['racik'] += $rsx->fields['embalase'];
				$tuslah['racik'] += $rsx->fields['embalase'];
			}
			else
			{
				$resep[$rsx->fields['kode_trans']]['obat'] += $rsx->fields['embalase'];
				$tuslah['obat'] += $rsx->fields['embalase'];
			}			
			
            $rsx->moveNext();
        }
        //var_dump($tuslah);
		//query utama
   		$sql = "SELECT 
                    (CASE WHEN LOWER(a.title) = 'retur' THEN a.input_date ELSE c.tanggal END) as tanggal,
                    d.no_reg,d.regpid,d.pid,
                    (CASE WHEN LOWER(a.title) = 'retur' THEN i.reff_code ELSE c.no_resep END) as no_resep,
                    (CASE WHEN d.pid=0 THEN d.nama_bebas ELSE e.name_real END) as nama_pasien,COALESCE(c.shift,null) as shift,
                    (CASE WHEN LOWER(a.title) = 'retur' THEN get_name(a.create_id) ELSE get_name(c.create_id) END) as nm_pegawai,
                    (CASE WHEN LOWER(a.title) = 'retur' THEN a.bill_id ELSE c.kode_trans END) as kode_trans,
										f.ifirm_name as penjamin
                    FROM bill_patient_row a
                    LEFT JOIN transaksi_d b ON a.bill_id = b.kode_trans_d
                    LEFT JOIN transaksi c ON b.kode_trans = c.kode_trans
                    INNER JOIN regpatient d ON a.regpid = d.regpid
                    LEFT JOIN person e ON d.pid = e.pid
                    LEFT JOIN (
                                SELECT kode_brg, kode_satuan, SUM(vol) as banyak, other_id, reff_code,gltid
                                FROM gl_transdetail
                                WHERE gttid = 55
                                      AND (DATE(trans_date) BETWEEN date('$tgl1') AND date('$tgl2'))
                                      AND gttid_type = 1
                        			  {$addsql_retur}						  
                                GROUP BY kode_brg, kode_satuan, other_id, reff_code, gltid
                                ) i ON a.retur_bprid = i.other_id
                                        -- biar ga duplikat di filter BILL_ID nya
                                         AND i.gltid = a.bill_id
										LEFT JOIN insurance_firm f ON d.ifirm_id = f.ifirm_id
                    WHERE a.bphid IN (16,29,30,40,43)
                    AND (DATE(a.input_date) BETWEEN date('{$tgl1}') AND date('{$tgl2}'))
                    {$addsql}
                    GROUP BY (CASE WHEN LOWER(a.title) = 'retur' THEN a.input_date ELSE c.tanggal END),
                    			(CASE WHEN LOWER(a.title) = 'retur' THEN i.reff_code ELSE c.no_resep END),
                                d.no_reg,d.regpid,d.pid,(CASE WHEN d.pid=0 THEN d.nama_bebas ELSE e.name_real END),c.shift,
                                (CASE WHEN LOWER(a.title) = 'retur' THEN get_name(a.create_id) ELSE get_name(c.create_id) END),
                                (CASE WHEN LOWER(a.title) = 'retur' THEN a.bill_id ELSE c.kode_trans END),f.ifirm_name
                    ORDER BY tanggal ASC";
		//echo '<pre>'.$sql.'</pre>';die();
		if ($prn=='_prn'){
			$rs = $base->dbQuery($sql);
			$tpl->assign('PREVNEXT', '');
			$no = 0;
		}else{
			$rs = $rss= $base->db->Execute($sql);
    		$count_row= $rss->RecordCount();
		
			$p = new TeraNavbar($base);
			$rsn = $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
			$l= "";
			$links = $p->getlinks("all","on");
		
			if($count_row > $base->kcfg['maxnum'])
			{
			  for ($y = 0; $y < count($links); $y++)
				{
				  $l .= $links[$y] ."&nbsp;&nbsp;";
				}
				$tpl->assign('PREVNEXT',$l);
			}else{
			  $tpl->assign('PREVNEXT','');
			}
			$no = ($this->get_var('row', 0) * 20);
		}
		
		if($rs->EOF){
			$tpl->assign('row', '<tr><td colspan=10>Data Tidak Ditemukan</td></tr>');
		}else{
			while(!$rs->EOF)
			{
				$tpl->assignDynamic('row', array(
				'VNO' 		=> ++$no,
				'VREGDATE' 	=> $dp->dbtstamp2string($rs->fields['tanggal']),
				'VNOREG'  	=> $rs->fields['no_reg'],
				'VNORES'   	=> $rs->fields['no_resep'],
				'VPENJAMIN'	=> $rs->fields['penjamin'],
				'VRM'		=> $this->get_medical_record_id($rs->fields['pid']),
				'VNAMA'  	=> $rs->fields['nama_pasien'],
				'VJMLRESEP'	=> ($this->get_var('xls')=='t') ? $resep[$rs->fields['kode_trans']]['jumlah'] : $this->format_money($base,$resep[$rs->fields['kode_trans']]['jumlah']), 
				'VRACIK'	=> ($this->get_var('xls')=='t') ? $resep[$rs->fields['kode_trans']]['racik'] : $this->format_money($base,$resep[$rs->fields['kode_trans']]['racik']), 
				'VNONRACIK'	=> ($this->get_var('xls')=='t') ? $resep[$rs->fields['kode_trans']]['obat'] : $this->format_money($base,$resep[$rs->fields['kode_trans']]['obat']), 
				'VJML' 	    => ($this->get_var('xls')=='t') ? $resep[$rs->fields['kode_trans']]['embalace'] : $this->format_money($base,$resep[$rs->fields['kode_trans']]['embalace']), 
				'VPEGAWAI'  => $rs->fields['nm_pegawai'],
				'VSHIFT'  	=> $rs->fields['shift'],
				));
				$tpl->parseConcatDynamic('row');
				$total_charge += $rs->fields['chargeable'];
				$rs->moveNext();
			}
		}
		$print = $this->get_var('prn');
		if($print=='t') $onload = 'window.print();';
				
		$tpl->assign(array(
			'tgl1' => $tgl1,
			'tgl2' => $tgl2,
			'VTOTJMLRESEP'  => ($this->get_var('xls')=='t') ? $tuslah['jumlah'] : $this->format_money($base,$tuslah['jumlah']),
			'VTOTRACIK'  	=> ($this->get_var('xls')=='t') ? $tuslah['racik'] : $this->format_money($base,$tuslah['racik']),
			'VTOTNONRACIK'  => ($this->get_var('xls')=='t') ? $tuslah['obat'] : $this->format_money($base,$tuslah['obat']),
			'VTOTJML' 		=> ($this->get_var('xls')=='t') ? $tuslah['embalace'] : $this->format_money($base,$tuslah['embalace']),
			'SID' => MYSID
		));
        $tpl->assign('POPLINK', str_replace("index.php?","print.php?",
                                str_replace("mod=lap_petugas_r","mod=lap_petugas_r_nh",
                                str_replace("cmd=list_uang_r","cmd=list_uang_r_prn",
                                $_SERVER['REQUEST_URI']))));
    	$this->tpl = $tpl;
	}/*}}}*/

	 function sub_list_uang_r_new($base)/*{{{*/
  {
    // if ($this->S['userdata']->pid == 1) $base->db->debug = true;
    $tpl = $base->_get_tpl('lap_petugas_r_new.html');
    $tgl1 = $this->get_var('tgl1',date('d-m-Y'));
    $tgl2 = $this->get_var('tgl2',date('d-m-Y'));
    $id_user =  $this->get_var('id_user');
    $rs_cmbuser = $base->dbquery("SELECT y.name_real, y.pid
                    FROM
                     (SELECT DISTINCT aa.create_id
                      FROM
                        ((SELECT DISTINCT a.create_id FROM transaksi a)
                        UNION ALL
                        (SELECT DISTINCT a.create_id FROM gl_trans a WHERE a.gttid = 55)) aa) x,
                      person y
                    WHERE x.create_id = y.pid
                    ORDER BY y.name_real");
    $cmbuser = $rs_cmbuser->getmenu2('id_user',$id_user,true,false,0,'class="textbox" id="id_user"');

    $sql = "(SELECT 'UMUM' as ifirm_name, -1 as ifirm_id)
        UNION ALL
        (SELECT '[ALL PENJAMIN]' as ifirm_name, -2 as ifirm_id)
        UNION ALL
        (SELECT ifirm_name, ifirm_id
        FROM insurance_firm
        WHERE is_penjamin IS TRUE
        ORDER BY LOWER(ifirm_name))";
    $rsPenjamin  = $base->dbquery($sql);
    $cb_penjamin = $rsPenjamin->GetMenu2('penjamin',$this->get_var('penjamin', 'ALL'),true,false,0,'class="textbox" id="penjamin"');

    $is_inpatient = $this->get_var('is_inpatient');
    $sql = "SELECT '[ALL]', ''
        UNION ALL
        SELECT 'Rawat Inap', 't'
        UNION ALL
        SELECT 'Rawat Jalan', 'f'";
    $rs_inpatient = $base->dbquery($sql);
    $cb_inpatient = $rs_inpatient->GetMenu2('is_inpatient', $is_inpatient, false, false, 0, 'class="textbox" id="is_inpatient"');

    $tpl->assign(array(
    'tgl1'    => $tgl1,
    'tgl2'    => $tgl2,
    'CMBUSER' => $cmbuser,
    'CMBPENJAMIN' => $cb_penjamin,
    'CMBINPATIENT' => $cb_inpatient,
    ));

    if($this->get_var('is_show') == 't')
    {
      $this->_list_uang_r_new_grid($base);
      $tpl->assign('GRID', $this->tpl ? $this->tpl->parsedPage() : '');
    }
    else
    {
      $tpl->assign('GRID', '');
    }
      $this->tpl = $tpl;
  }/*}}}*/

    function _list_uang_r_new_grid($base, $prn='_grid')/*{{{*/
    {
			// if ($this->S['userdata']->pid == 1) $base->db->debug = true;
      $tpl = $base->_get_tpl('lap_petugas_r_new'.$prn.'.html');
      $tpl->defineDynamicBlock('row');
      $dp = new dateparse;
    //get post variable
    $tgl1 = $this->get_var('tgl1',date('d-m-Y'));
    $tgl2 = $this->get_var('tgl2',date('d-m-Y'));
    $id_user =  $this->get_var('id_user');
    $penjamin = $this->get_var('penjamin');
    $is_inpatient = $this->get_var('is_inpatient');

    $addsql = "";
        $addsql_retur = "";
        //nyari jumlah tuslah
        $xpot = array();
        $kodepot = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='kode_brg_pot' ");
        if($kodepot!=""){
            $arpot = explode(",",$kodepot);
            foreach($arpot as $k=>$v){
                $xpot[$v] = $v;
            }
        }

    if($id_user != '')
    {
      $addsql .= " AND a.create_id = ".$id_user." ";
            $addsql_retur .= " AND create_id = ".$id_user." ";
    }

    if($penjamin!='')
    {
      if($penjamin=='-1') // UMUM
        #$sqlwhere .= ' AND f.ifirm_id IS NULL ';
        $addsql .= ' AND d.ifirm_id IS NULL ';
      if($penjamin=='-2') // ALL DIJAMIN
        #$sqlwhere .= ' AND f.ifirm_id IS NOT NULL ';
        $addsql .= ' AND d.ifirm_id IS NOT NULL ';
      if($penjamin=='-3') // ALL
              $addsql .= '';
      if($penjamin > 0)
        $addsql .= ' AND d.ifirm_id = '.$penjamin.' ';
    }

    if (!empty($is_inpatient)) {
      $addsql .= " AND d.is_inpatient = '{$is_inpatient}'";
    }

		/*
		$config_penjamin = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'exclude_penjamin_tuslah'");
		$config_penjamin_ranap = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'exclude_penjamin_tuslah_ranap'");

		if($config_penjamin){
			$addsql .= " AND (CASE WHEN d.is_inpatient IS NOT TRUE THEN COALESCE(a.ifirm_id,0) NOT IN ($config_penjamin) ELSE COALESCE(a.ifirm_id,0) NOT IN ($config_penjamin_ranap) END)";
		}
		*/

        $sqx = "SELECT
                (CASE WHEN LOWER(a.title) = 'retur' THEN a.bill_id ELSE c.kode_trans END) as kode_trans,
                COALESCE(b.embalase,0) as embalase,
                (CASE WHEN LOWER(a.title) = 'retur' THEN i.kode_brg ELSE b.kode_brg END) as kode_brg,
                COALESCE((a.amount+a.potongan),0) as jumlah
								, d.is_inpatient
                FROM bill_patient_row a
                LEFT JOIN transaksi_d b ON a.bill_id = b.kode_trans_d
                LEFT JOIN transaksi c ON b.kode_trans = c.kode_trans
                INNER JOIN regpatient d ON a.regpid = d.regpid
                LEFT JOIN person e ON d.pid = e.pid
                LEFT JOIN insurance_firm f ON d.ifirm_id = f.ifirm_id
                LEFT JOIN mst_firm_tuslah g ON f.ifirm_id = g.ifirm_id
                LEFT JOIN (
                            SELECT kode_brg, kode_satuan, SUM(vol) as banyak, other_id, reff_code,gltid
                            FROM gl_transdetail
                            WHERE gttid = 55
                                  AND (DATE(trans_date) BETWEEN date('$tgl1')  AND date('$tgl2'))
                                  AND gttid_type = 1
                           {$addsql_retur}
                            GROUP BY kode_brg, kode_satuan, other_id, reff_code, gltid
                            ) i ON a.retur_bprid = i.other_id
                                    -- biar ga duplikat di filter BILL_ID nya
                                     AND i.gltid = a.bill_id
                WHERE 1=1
									AND a.bphid IN (16,29,30,40,43) {$addsql} 
									AND (DATE(a.input_date) BETWEEN date('$tgl1')  AND date('$tgl2'))
									AND (d.ifirm_id IS NULL OR ((d.is_inpatient IS TRUE AND g.is_ranap IS TRUE) OR (d.is_inpatient IS NOT TRUE AND g.is_rajal IS TRUE)))";
    //echo "<pre>$sqx</pre>";
        $rsx = $base->dbQuery($sqx);
        $tuslah = array();
        $resep = array();
				$rekap = array();
        while(!$rsx->EOF)
    {
      $resep[$rsx->fields['kode_trans']]['jumlah'] += $rsx->fields['jumlah'];
      $resep[$rsx->fields['kode_trans']]['embalace'] += $rsx->fields['embalase'];
      $tuslah['jumlah'] += $rsx->fields['jumlah'];
      $tuslah['embalace'] += floatval($rsx->fields['embalase']/2);

      if($rsx->fields['kode_brg'] == 'OBT00000')
      {
        $resep[$rsx->fields['kode_trans']]['racik'] += $rsx->fields['embalase'];
        $tuslah['racik'] += $rsx->fields['embalase']/2;
				$rekap[$rsx->fields['is_inpatient']]['racik'] += floatval($rsx->fields['embalase']/2);
      }
      else
      {
        $resep[$rsx->fields['kode_trans']]['obat'] += $rsx->fields['embalase'];
        $tuslah['obat'] += $rsx->fields['embalase']/2;
				$rekap[$rsx->fields['is_inpatient']]['obat'] += floatval($rsx->fields['embalase']/2);
      }

			$rsx->moveNext();
		}

		//BEGIN: DASHBOARD
		$tpl->assign(array(
			'VTOT_RJ_NR' => $this->format_money($base, $rekap['f']['obat']),
			'VTOT_RJ_R' => $this->format_money($base, $rekap['f']['racik']),
			'VTOT_RI_NR' => $this->format_money($base, $rekap['t']['obat']),
			'VTOT_RI_R' => $this->format_money($base, $rekap['t']['racik']),
			'VTOTALL_RJ' => $this->format_money($base, ($rekap['f']['racik'] + $rekap['f']['obat'])),
			'VTOTALL_RI' => $this->format_money($base, ($rekap['t']['racik'] + $rekap['t']['obat'])),
			'VTOTALL' => $this->format_money($base, $tuslah['embalace']),
		));
		//END: DASHBOARD

        //var_dump($tuslah);
    //query utama
      $sql = "SELECT
                    (CASE WHEN LOWER(a.title) = 'retur' THEN a.input_date ELSE c.tanggal END) as tanggal,
                    d.no_reg,d.regpid,d.pid,
                    (CASE WHEN LOWER(a.title) = 'retur' THEN i.reff_code ELSE c.no_resep END) as no_resep,
                    (CASE WHEN d.pid=0 THEN d.nama_bebas ELSE e.name_real END) as nama_pasien,COALESCE(c.shift,null) as shift,
                    (CASE WHEN LOWER(a.title) = 'retur' THEN get_name(a.create_id) ELSE get_name(c.create_id) END) as nm_pegawai,
                    (CASE WHEN LOWER(a.title) = 'retur' THEN a.bill_id ELSE c.kode_trans END) as kode_trans,
                    f.ifirm_name as penjamin
                    FROM bill_patient_row a
                    LEFT JOIN transaksi_d b ON a.bill_id = b.kode_trans_d
                    LEFT JOIN transaksi c ON b.kode_trans = c.kode_trans
                    INNER JOIN regpatient d ON a.regpid = d.regpid
                    LEFT JOIN person e ON d.pid = e.pid
                    LEFT JOIN (
                                SELECT kode_brg, kode_satuan, SUM(vol) as banyak, other_id, reff_code,gltid
                                FROM gl_transdetail
                                WHERE gttid = 55
                                      AND (DATE(trans_date) BETWEEN date('$tgl1') AND date('$tgl2'))
                                      AND gttid_type = 1
                                {$addsql_retur}
                                GROUP BY kode_brg, kode_satuan, other_id, reff_code, gltid
                                ) i ON a.retur_bprid = i.other_id
                                        -- biar ga duplikat di filter BILL_ID nya
                                         AND i.gltid = a.bill_id
                    LEFT JOIN insurance_firm f ON d.ifirm_id = f.ifirm_id
										LEFT JOIN mst_firm_tuslah g ON f.ifirm_id = g.ifirm_id
                    WHERE 1=1
											AND a.bphid IN (16,29,30,40,43)
											AND (DATE(a.input_date) BETWEEN date('{$tgl1}') AND date('{$tgl2}'))
											AND (d.ifirm_id IS NULL OR ((d.is_inpatient IS TRUE AND g.is_ranap IS TRUE) OR (d.is_inpatient IS NOT TRUE AND g.is_rajal IS TRUE)))
											{$addsql}
                    GROUP BY (CASE WHEN LOWER(a.title) = 'retur' THEN a.input_date ELSE c.tanggal END),
                          (CASE WHEN LOWER(a.title) = 'retur' THEN i.reff_code ELSE c.no_resep END),
                                d.no_reg,d.regpid,d.pid,(CASE WHEN d.pid=0 THEN d.nama_bebas ELSE e.name_real END),c.shift,
                                (CASE WHEN LOWER(a.title) = 'retur' THEN get_name(a.create_id) ELSE get_name(c.create_id) END),
                                (CASE WHEN LOWER(a.title) = 'retur' THEN a.bill_id ELSE c.kode_trans END),f.ifirm_name
                    ORDER BY tanggal ASC";
    //echo '<pre>'.$sql.'</pre>';die();
    if ($prn=='_prn'){
			if ($this->get_var('xls') == 't') $this->no_format_money = true;
      $rs = $base->dbQuery($sql);
      $tpl->assign('PREVNEXT', '');
      $no = 0;
    }else{
      $rs = $rss= $base->db->Execute($sql);
        $count_row= $rss->RecordCount();

      $p = new TeraNavbar($base);
      $rsn = $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
      $l= "";
      $links = $p->getlinks("all","on");

      if($count_row > $base->kcfg['maxnum'])
      {
        for ($y = 0; $y < count($links); $y++)
        {
          $l .= $links[$y] ."&nbsp;&nbsp;";
        }
        $tpl->assign('PREVNEXT',$l);
      }else{
        $tpl->assign('PREVNEXT','');
      }
      $no = ($this->get_var('row', 0) * 20);
    }

    if($rs->EOF){
      $tpl->assign('row', '<tr><td colspan=10>Data Tidak Ditemukan</td></tr>');
    }else{
      while(!$rs->EOF)
      {
        $tpl->assignDynamic('row', array(
        'VNO'     => ++$no,
        'VREGDATE'  => $dp->dbtstamp2string($rs->fields['tanggal']),
        'VNOREG'    => $rs->fields['no_reg'],
        'VNORES'    => $rs->fields['no_resep'],
        'VPENJAMIN' => $rs->fields['penjamin'],
        'VRM'   => $this->get_medical_record_id($rs->fields['pid']),
        'VNAMA'   => $rs->fields['nama_pasien'],
        'VJMLRESEP' => $this->format_money($base,$resep[$rs->fields['kode_trans']]['jumlah']),
        'VRACIK'  => $this->format_money($base,($resep[$rs->fields['kode_trans']]['racik']/2)),
        'VNONRACIK' => $this->format_money($base,($resep[$rs->fields['kode_trans']]['obat']/2)),
        'VJML'      => $this->format_money($base,($resep[$rs->fields['kode_trans']]['embalace']/2)),
        'VPEGAWAI'  => $rs->fields['nm_pegawai'],
        'VSHIFT'    => $rs->fields['shift'],
        ));
        $tpl->parseConcatDynamic('row');
        $total_charge += $rs->fields['chargeable'];
        $rs->moveNext();
      }
    }
    $print = $this->get_var('prn');
    if($print=='t') $onload = 'window.print();';

    $tpl->assign(array(
      'tgl1' => $tgl1,
      'tgl2' => $tgl2,
      'VTOTJMLRESEP'  => $this->format_money($base,$tuslah['jumlah']),
      'VTOTRACIK'   => $this->format_money($base,$tuslah['racik']),
      'VTOTNONRACIK'  => $this->format_money($base,$tuslah['obat']),
      'VTOTJML'     => $this->format_money($base,$tuslah['embalace']),
      'SID' => MYSID
    ));
        $tpl->assign('POPLINK', str_replace("index.php?","print.php?",
                                str_replace("mod=lap_petugas_r","mod=lap_petugas_r_nh",
                                str_replace("cmd=list_uang_r_new","cmd=list_uang_r_new_prn",
                                $_SERVER['REQUEST_URI']))));
      $this->tpl = $tpl;
  }/*}}}*/


	function _list_uang_r_grid_old050814($base, $prn='_grid')/*{{{*/
  	{
	//	$base->db->debug = true;
    	$tpl = $base->_get_tpl('lap_petugas_r'.$prn.'.html');
    	$tpl->defineDynamicBlock('row');
    	$dp = new dateparse;
		//get post variable
		$tgl1 = $this->get_var('tgl1',date('d-m-Y'));
		$tgl2 = $this->get_var('tgl2',date('d-m-Y'));
		$id_user = 	$this->get_var('id_user');
		
		$addsql = "";
		$addsql_retur = "";
		//tentukan addsql berdasarkan post
		if($tgl1!=''){
                        $addsqlARR .= " AND date(f.input_date) >= date('$tgl1') ";
			$addsql .= " AND date(t.tanggal) >= date('$tgl1') ";
			$addsql_retur .= "AND date(a.input_date) >= date('$tgl1') ";
		}
		
		if($tgl2!=''){
                        $addsqlARR .= " AND date(f.input_date) <= date('$tgl2') ";
			$addsql .= " AND date(t.tanggal) <= date('$tgl2') ";
			$addsql_retur .= "AND date(a.input_date) <= date('$tgl2') ";
		}
        //nyari jumlah tuslah
        $xpot = array();
        $kodepot = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='kode_brg_pot' ");
        if($kodepot!=""){
            $arpot = explode(",",$kodepot);
            foreach($arpot as $k=>$v){
                $xpot[$v] = $v;
            }
        }
		
		if($id_user != '')
		{
			$addsql .= " AND t.create_id = ".$id_user." ";
			$addsql_retur .= " AND a.create_id = ".$id_user." ";
		}
		
        $sqx = "(SELECT t.kode_trans, d.tuslah,d.embalase, d.kode_brg, COALESCE((f.amount + f.potongan),0) jumlah
                FROM transaksi t 
					INNER JOIN transaksi_d d ON t.kode_trans = d.kode_trans
					INNER JOIN regpatient c ON t.noreg = c.regpid
					LEFT JOIN bill_patient_row f ON d.kode_trans_d = f.bill_id AND f.bphid IN (16,29,30,40,43)
                WHERE 1=1 {$addsqlARR} )
				UNION ALL (
					SELECT a.bill_id as kode_trans,0 as tuslah,0 as emalase,'' as kode_brg,(a.amount+a.potongan) as jumlah FROM bill_patient_row a
					WHERE a.bphid IN (16,29,30,40,43) AND lower(title)=lower('Retur') {$addsql_retur} 
				)";
		//echo "<pre>$sqx</pre>";
        $rsx = $base->dbQuery($sqx);
        $tuslah = array();
        $resep = array();
        while(!$rsx->EOF)
		{			
			$resep[$rsx->fields['kode_trans']]['jumlah'] += $rsx->fields['jumlah'];
			$resep[$rsx->fields['kode_trans']]['embalace'] += $rsx->fields['embalase'];
			$tuslah['jumlah'] += $rsx->fields['jumlah'];
			$tuslah['embalace'] += floatval($rsx->fields['embalase']);
			
			if($rsx->fields['kode_brg'] == 'OBT00000')
			{
				$resep[$rsx->fields['kode_trans']]['racik'] += $rsx->fields['embalase'];
				$tuslah['racik'] += $rsx->fields['embalase'];
			}
			else
			{
				$resep[$rsx->fields['kode_trans']]['obat'] += $rsx->fields['embalase'];
				$tuslah['obat'] += $rsx->fields['embalase'];
			}			
			
            $rsx->moveNext();
        }
        //var_dump($tuslah);
		//query utama
   		$sql = "SELECT * 
				FROM
					((
						SELECT t.tanggal, c.no_reg, c.pid,
							   t.no_resep, t.nama_pasien, t.shift, t.kode_trans,  
							   cr.name_real as nm_pegawai,
							   cr.pid as id_pegawai
						FROM transaksi t 
						INNER JOIN regpatient c ON t.noreg = c.regpid
						LEFT JOIN person cr ON cr.pid = t.create_id
						WHERE 1=1 {$addsql} 
						ORDER BY t.tanggal ASC
					)
					UNION ALL 
					(
							SELECT DISTINCT a.input_date as tanggal,b.no_reg,c.pid,x.reff_code as no_resep,
									(CASE WHEN b.pid=0 THEN b.nama_bebas ELSE c.name_real END) as nama_pasien,null as shift
									,bill_id as kode_trans,
									d.name_real as nm_pegawai,
							   		d.pid as id_pegawai
							FROM bill_patient_row a 
								LEFT JOIN gl_transdetail x ON a.retur_bprid = x.other_id AND x.regpid = a.regpid AND a.bill_id = x.gltid AND x.gttid_type = 2
								JOIN regpatient b ON (a.regpid=b.regpid)
								JOIN person c ON(b.pid=c.pid) 
								JOIN person d ON a.create_id = d.pid
							WHERE a.bphid IN(16,29,30,40,43) AND lower(a.title) = lower('Retur') 
							{$addsql_retur} 
							ORDER BY a.input_date
					)) aa
				ORDER BY aa.tanggal";
		//echo '<pre>'.$sql.'</pre>';die();
		if ($prn=='_prn'){
			$rs = $base->dbQuery($sql);
			$tpl->assign('PREVNEXT', '');
			$no = 0;
		}else{
			$rs = $rss= $base->db->Execute($sql);
    		$count_row= $rss->RecordCount();
		
			$p = new TeraNavbar($base);
			$rsn = $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
			$l= "";
			$links = $p->getlinks("all","on");
		
			if($count_row > $base->kcfg['maxnum'])
			{
			  for ($y = 0; $y < count($links); $y++)
				{
				  $l .= $links[$y] ."&nbsp;&nbsp;";
				}
				$tpl->assign('PREVNEXT',$l);
			}else{
			  $tpl->assign('PREVNEXT','');
			}
			$no = ($this->get_var('row', 0) * 20);
		}
		
		if($rs->EOF){
			$tpl->assign('row', '<tr><td colspan=10>Data Tidak Ditemukan</td></tr>');
		}else{
			while(!$rs->EOF)
			{
				$tpl->assignDynamic('row', array(
				'VNO' 		=> ++$no,
				'VREGDATE' 	=> $dp->dbtstamp2string($rs->fields['tanggal']),
				'VNOREG'  	=> $rs->fields['no_reg'],
				'VNORES'   	=> $rs->fields['no_resep'],
				'VRM'		=> $this->get_medical_record_id($rs->fields['pid']),
				'VNAMA'  	=> $rs->fields['nama_pasien'],
				'VJMLRESEP'	=> ($this->get_var('xls')=='t') ? $resep[$rs->fields['kode_trans']]['jumlah'] : $this->format_money($base,$resep[$rs->fields['kode_trans']]['jumlah']), 
				'VRACIK'	=> ($this->get_var('xls')=='t') ? $resep[$rs->fields['kode_trans']]['racik'] : $this->format_money($base,$resep[$rs->fields['kode_trans']]['racik']), 
				'VNONRACIK'	=> ($this->get_var('xls')=='t') ? $resep[$rs->fields['kode_trans']]['obat'] : $this->format_money($base,$resep[$rs->fields['kode_trans']]['obat']), 
				'VJML' 	    => ($this->get_var('xls')=='t') ? $resep[$rs->fields['kode_trans']]['embalace'] : $this->format_money($base,$resep[$rs->fields['kode_trans']]['embalace']), 
				'VPEGAWAI'  => $rs->fields['nm_pegawai'],
				'VSHIFT'  	=> $rs->fields['shift'],
				));
				$tpl->parseConcatDynamic('row');
				$total_charge += $rs->fields['chargeable'];
				$rs->moveNext();
			}
		}
		$print = $this->get_var('prn');
		if($print=='t') $onload = 'window.print();';
				
		$tpl->assign(array(
			'tgl1' => $tgl1,
			'tgl2' => $tgl2,
			'VTOTJMLRESEP'  => ($this->get_var('xls')=='t') ? $tuslah['jumlah'] : $this->format_money($base,$tuslah['jumlah']),
			'VTOTRACIK'  	=> ($this->get_var('xls')=='t') ? $tuslah['racik'] : $this->format_money($base,$tuslah['racik']),
			'VTOTNONRACIK'  => ($this->get_var('xls')=='t') ? $tuslah['obat'] : $this->format_money($base,$tuslah['obat']),
			'VTOTJML' 		=> ($this->get_var('xls')=='t') ? $tuslah['embalace'] : $this->format_money($base,$tuslah['embalace']),
			'SID' => MYSID
		));
        $tpl->assign('POPLINK', str_replace("index.php?","print.php?",
                                str_replace("mod=lap_petugas_r","mod=lap_petugas_r_nh",
                                str_replace("cmd=list_uang_r","cmd=list_uang_r_prn",
                                $_SERVER['REQUEST_URI']))));
    	$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_list_uang_r_prn($base)/*{{{*/
	{
		$this->_list_uang_r_grid($base, '_prn');

		if ($this->get_var('xls')=='t')
		{
			$this->tpl->defineDynamicBlock(array('header', 'footer'));
			$this->tpl->assign(array(
			'header'  => '',
			'footer'  => ''
			));
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; '.'filename=laporan_pendapatan_tuslah.xls');
		}
		$this->tpl->assign('XLSLINK', $_SERVER['REQUEST_URI'].'&xls=t');
		$this->tpl->assign('PRNLINK', $_SERVER['REQUEST_URI'].'&prn=t');
	}

	function sub_list_uang_r_new_prn($base)/*{{{*/
  {
    $this->_list_uang_r_new_grid($base, '_prn');

    if ($this->get_var('xls')=='t')
    {
      $this->tpl->defineDynamicBlock(array('header', 'footer'));
      $this->tpl->assign(array(
      'header'  => '',
      'footer'  => ''
      ));
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; '.'filename=laporan_insentif_tuslah.xls');
    }
    $this->tpl->assign('XLSLINK', $_SERVER['REQUEST_URI'].'&xls=t');
    $this->tpl->assign('PRNLINK', $_SERVER['REQUEST_URI'].'&prn=t');
  }


	function sub_confirm_pasien_pulang($base)/*{{{*/
	{
		#if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;
		// initial

		$tpl = $base->_get_tpl('lap_konfirmasi_pasien_pulang.html');

        $tpl->defineDynamicBlock('row');
		$dp = new dateparse;

		// variable initial
		$show = $this->get_var('is_show');
		$tgl1 = $this->get_var('tgl1',date('d-m-Y'));
		$tgl2 = $this->get_var('tgl2',date('d-m-Y'));
		$status = $this->get_var('status', 1);
		$pid 		= preg_replace("/\D/","",$this->get_var('pid'));
    	$penjamins   = $this->get_var('penjamin');
		$nm 		= strtolower($this->get_var('nama'));
		$almt 		= strtolower($this->get_var('alamat'));
		$no   = 0;


		$sql  	= "SELECT ifirm_name,ifirm_id 
					 FROM insurance_firm 
					WHERE is_penjamin = true 
					  AND ifirm_id IN ( SELECT ifirm_id 
					  					  FROM regpatient 
					  					 WHERE is_discharged IS NOT TRUE 
					  					   AND is_inpatient = TRUE)
					ORDER BY ifirm_name";
		$penjamin = $base->dbquery($sql);

		$sql 	= " SELECT class_name,class_name FROM hotel_class ORDER BY hcid ASC";
		$kelas 	= $base->dbquery($sql);

		$sql_ruangan = "SELECT a.room_prefix, a.room_prefix
                          FROM hotel_room a
                         GROUP BY a.room_prefix
                         ORDER BY a.room_prefix ASC";
		$ruangan 	 = $base->dbquery($sql_ruangan);

		$sql_status = "SELECT 'BELUM DIKONFIRMASI FARMASI' AS name, '1' AS id UNION ALL
					   SELECT 'SUDAH DIKONFIRMASI FARMASI' AS name, '2' AS id UNION ALL
					   SELECT 'BELUM DIKONFIRMASI PERAWAT' AS name, '3' AS id UNION ALL
					   SELECT 'SEMUA' AS name, '4' AS id ORDER BY id";
		$rstatus = $base->dbquery($sql_status);

	  
		$get_status = $rstatus->getMenu2('status',$status,false,false,0," class='textbox'");

		// variable assignment template
		$tpl->assign(array(
			'app_id'	=> $this->get_var('CIPDEV'),
			'show'		=> $show,
			'POPLINK'	=> '?mod=lap_petugas_r_nh&cmd=confirm_pasien_pulang&prn=t&pid='.$this->get_var('pid').'&nama='.$this->get_var('nama').'&alamat='.$this->get_var('almt').'&kelas='.$this->get_var('kelas').'&ruangan='.$this->get_var('ruangan').'&penjamin='.$this->get_var('penjamin').'&CIPDEV='.$this->get_var('CIPDEV'),
			'NAMA'		=>	$base->getLang('Nama Pasien'),
			'ALAMAT'	=>	$base->getLang('Alamat Pasien'),
			'KELAS'		=>	$base->getLang('Kelas'),
			'RUANGAN'	=>  $base->getLang('Ruangan'),
			'PENJAMIN' 	=>  $base->getLang('Penjamin'),
            'STATUS' 	=>  $base->getLang('Status'),
			'VPID'		=>	$this->get_var('pid'),
			'VNAMA'		=>	$this->get_var('nama'),
			'VALMT'		=>	$this->get_var('almt'),	
			'VPENJAMIN' => $penjamin->getMenu2('penjamin',$this->get_var('penjamin'),true,0,true,'class="textbox autotext" id="penjamin" '),
			'VKELAS'	=>	$kelas->getMenu2('kelas',$this->get_var('kelas'),true,0,true,'class="textbox autotext" id="kelas"'),
			'COMBORUANGAN' => $ruangan->getMenu2('ruangan',$this->get_var('ruangan'),true,0,true,'class="textbox autotext" id="ruangan"'),
			'tgl1'		=> $tgl1,
			'tgl2'		=> $tgl2,
			'VSTATUS'	=> $get_status,
			'FARMASI_KONFIRM'	=> $base->getLang('Konfirmasi Farmasi Oleh'), 
			'PERAWAT_KONFIRM'	=> $base->getLang('Konfirmasi Perawat Oleh'), 
		));




		/* Head Tittle Variable assignment template */
		$tpl->assign(
			array(
				'Tittle'			=> 'Konfirmasi Pasien Pulang',
				'hNO' 				=> 'NO',
				'hKELAS' 			=> 'KELAS',
				'hRUANG' 			=> 'RUANG',
				'hNO_TEMPAT_TIDUR' 	=> 'NO TEMPAT TIDUR',
				'hNAMA' 			=> 'NAMA',
				'hDOKTER' 			=> 'DOKTER',
				'hTGL_REGISTRASI' 	=> 'TGL REGISTRASI',
				'hPENJAMIN' 		=> 'PENJAMIN',
				'hFUNGSI' 			=> 'FUNGSI',

			)
		);

		
		if ($pid&&!$nm&&!$almt){$sql_search = "AND a.pid='$pid' ";}				
		if ($nm&&!$pid&&!$almt){$sql_search =" AND LOWER(e.name_real) LIKE '%%$nm%%' ";}
		if ($almt&&!$pid&&!$nm){$sql_search =" AND LOWER(e.addr_str1) LIKE '%%$almt%%' ";}

		$addsql = '';
		$addawal = '';
		if($penjamins!="")
		{
			$addsql = " AND f.ifirm_id=$penjamins";
			$addawal = "";
		}
        
        if($status=="1")
		{
			$addsql .= " AND (a.konfirmasi_apotek is null) AND a.bill_status = 2";
			$addawal .= "";
		}
        
        if($status=="2")
		{
			#$addsql .= " AND (a.konfirmasi_apotek is not null or a.konfirmasi_apotek != '')";
			$addsql .= " AND a.konfirmasi_apotek is not null AND a.bill_status = 2";
			$addawal .= "";
		}

		if($status=="3")
		{
			#$addsql .= " AND (a.konfirmasi_apotek is not null or a.konfirmasi_apotek != '')";
			$addsql .= " AND a.bill_status <> 2";
			$addawal .= "";
		}

        if($status=="4")
		{
			$addsql .= " ";
			$addawal .= "";
		}
        $kelas = $this->get_var('kelas');
        if($kelas!="" && $kelas!="ODC"){
            $addsql .= " AND b.class_name='".$kelas."'";
            $addawal .= "";
        }
		$ruangan = $this->get_var('ruangan');
		if ($ruangan!="" && $ruangan!="ODC"){
			$addsql .= " AND c.room_prefix='".$ruangan."'";
			$addawal .= "";
		}
        
        if($ruangan=="ODC"){
            $addsql .= " AND a.current_dept_nr = 26";
            $addawal .= "";
        }
        
        if($kelas=="ODC"){
            $addsql .= " AND a.current_dept_nr = 26";
            $addawal .= "";
        }

        if($this->get_var('is_show') == '')
        {
        	$addsql .= "";
		}
		/* Query sementara 	*/
	    $sql2 =" SELECT a.req_hcid,
	    				b.hcid,
	    				a.regpid,
	    				a.pid,
	    				e.name_real,
	    				e.name_marga,
	    				a.current_dept_nr,
	    				a.current_bed_nr, 
	    				a.bill_status, 
	    				a.current_dept_nr,
	    				a.konfirmasi_perawat as date_confirm_nurse,
	    				a.perawat_konfirmasi_by as id_confirm_nurse,
	    				a.konfirmasi_apotek as date_confirm_apotek,
						b.is_temp_closed AS class_closed,
						(case when a.current_dept_nr = 26 then 'ODC'
						else b.class_name end) as class_name,
						e.sex,
						a.is_in_dept,
						a.is_inpatient,
						c.is_temporary_closed AS room_closed,
						(case when a.current_dept_nr = 26 then 'ODC'
						else c.room_prefix
						end) as room_prefix,
						c.hrid,
						c.room_nr,
						d.is_temporary_closed AS bed_closed,
						d.hbid,d.status,
						d.bed_nr,
						a.no_reg,
                        a.is_discharged,
						(case when a.current_dept_nr = 26 then 'ODC'
						else d.bed_prefix
						end) as description,
						a.reg_date,
						d.start_booked,
						a.ifirm_id,
						f.ifirm_name,
						a.doctor_id, 
						a.apotek_konfirmasi_by as user_verif_apotik,
						get_doctor_name(a.doctor_id) as doctor,
						a.referrer_notes,
						AGE(now(), a.reg_date) as umur_rawat
						--, date_part('day', now() - reg_date) as bedahari   
						, menghitung_hari(reg_date, now()::timestamp) as bedahari
						, aa.no_resep_pulang
                        , a.reg_status
				   FROM regpatient a 
			  LEFT JOIN hotel_bed d ON a.current_bed_nr=d.hbid AND d.is_del <> 't'
			  LEFT JOIN hotel_room c ON d.hrid=c.hrid
			  LEFT JOIN hotel_class b ON c.hcid=b.hcid
			  LEFT JOIN insurance_firm f ON (a.ifirm_id = f.ifirm_id)
			  LEFT JOIN (
                    SELECT STRING_AGG(a.no_resep , '<br>') AS no_resep_pulang, a.noreg
                    FROM transaksi_daily a
                    WHERE a.type_data = '3' 
                    GROUP BY a.noreg
                ) aa ON (a.regpid = aa.noreg),person e
				  WHERE a.pid=e.pid
				    AND (a.is_inpatient='t' or a.current_dept_nr = 26) 
            AND a.is_discharged = 'f' 
        --AND date(a.reg_date) between '$tgl1' AND '$tgl2' 
            --  AND date(a.konfirmasi_perawat) between '$tgl1' AND '$tgl2'
          --  AND a.konfirmasi_perawat is not null
           -- AND a.perawat_konfirmasi_by is not null
				    $sql_search $addsql
			   ORDER BY date_confirm_nurse, a.reg_date DESC";			   

	   // echo"<pre>".$sql2."</pre>";

		$p 		= new TeraNavbar($base);
		$rs 	= $p->Execute($sql2,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
		$l 		= "";
		$links 	= $p->getlinks("all", "on");
		for ($y = 0; $y < count($links); $y++) 
		{
		  $l .= $links[$y] . "&nbsp;&nbsp;";
		}
		$rs_count=$base->dbquery($sql2);
		
		if($this->get_var('is_show') == 't' or $this->get_var('is_show') == '')
		{

			if($rs->EOF){
				$tpl->assign('row', '<tr><td colspan=10>Data Tidak Ditemukan</td></tr>');
				$tpl->assign('PREVNEXT','');
			}else{

				$row = $this->get_var('row');
				if($row != '')
				{
					$no = ($row * ($base->kcfg['maxnum'])) + 1;
				}
				else
				{
					$no= 0;
				}

				if($rs_count->RecordCount()>15){
					$tpl->assign('PREVNEXT',$l);
				}else{
					$tpl->assign('PREVNEXT','');
				} 
                
$warna = "";	
             
				while(!$rs->EOF)
				{
					$get_status_bill = $base->dbGetOne("SELECT count(*) from bill_patient where regpid = '".$rs->fields['regpid']."'");
                    
                    if($get_status_bill > 0){
                        $warna="class='red'";
                    }
                    elseif($get_status_bill == 0 and $rs->fields['date_confirm_apotek'] != '' and $rs->fields['user_verif_apotik'] != ''){
                    	$warna = "class='green'";
                    } 
                    else
                    {
                    	$warna = "";
                    }

					//$img_trans = '<img src="images/icon/transfer.gif"/>';
					$img_post  = '<img src="images/icon/post_discussion.gif"/>';
					if($get_status_bill > 0)
					{
						$link_post = '';
					}
					else
					{
						$link_post = '<a href="" onclick="NewWindow(\'?mod=patient_discharge&act_ref=farmasi&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'].'&konfirm_from=farm&'.MYSID.'\',\'Ubah Status\',800,1500,\'yes\'); return false;">'.$img_post.'</a>';
					//$link_transfer = '<a href="" onclick="NewWindow(\'?mod=pasien_transfer&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'].'&'.MYSID.'\',\'Transfer Status\',650,440,\'yes\'); return false;">'.$img_trans.'</a>';
					}
					
					$link_post = '<a href="" onclick="NewWindow(\'?mod=patient_discharge&act_ref=farmasi&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'].'&konfirm_from=farm&'.MYSID.'\',\'Ubah Status\',800,1500,\'yes\'); return false;">'.$img_post.'</a>';

					$tpl->assignDynamic('row', array( 
							'VNO' 				=> ++$no,
							'VKELAS' 			=>$rs->fields['class_name'],
                            'WARNA' 			=> $warna,
							'VRUANG'  			=> $rs->fields['room_prefix'],
							'VNO_TEMPAT_TIDUR'  => $rs->fields['description'],
							'VNAMA'             => $rs->fields['name_real'].'<span style="color: red">[ '.$this->get_medical_record_id($rs->fields['pid']).' ]</span>',
							'VDOKTER'  			=> $rs->fields['doctor'],
							'VTGL_REGISTRASI'	=> $dp->dbtstamp2string($rs->fields['reg_date']), 
							'VPENJAMIN'			=> $rs->fields['ifirm_name'], 
							'VFUNGSI' 	    	=> $link_post , 
							'VFARMASI'			=> ($rs->fields['user_verif_apotik'] != '') ? $base->dbGetOne("SELECT name_real from person where pid = '".$rs->fields['user_verif_apotik']."'") : ' - ',
							'VPERAWAT'			=> ($rs->fields['id_confirm_nurse'] != '') ? $base->dbGetOne("SELECT name_real from person where pid = '".$rs->fields['id_confirm_nurse']."'") : ' - ',
							'VREG'				=> $rs->fields['no_reg'],
							'VRESEPPULANG'		=> $rs->fields['no_resep_pulang'],
                            'VREG_STATUS'		=> $rs->fields['reg_status'],
                            'VFARMASI_DATE'     => $rs->fields['date_confirm_apotek'] ? $dp->dbtstamp2string($rs->fields['date_confirm_apotek']).' '.date('H:i:s', strtotime($rs->fields['date_confirm_apotek'])) : '',
                            'VPERAWAT_DATE'     => $rs->fields['date_confirm_nurse'] ? $dp->dbtstamp2string($rs->fields['date_confirm_nurse']).' '.date('H:i:s', strtotime($rs->fields['date_confirm_nurse'])) : '',
					));
					$tpl->parseConcatDynamic('row');
					$rs->moveNext();

				}
			}
		}else{
			$tpl->assign('row', '<tr><td colspan=10>&nbsp;</td></tr>');
			$tpl->assign('PREVNEXT','');	
		}

		$this->tpl = $tpl;

	}/*}}}*/

	function sub_mst_firm_tuslah($base) /*{{{*/
	{
		$tpl = $base->_get_tpl('mst_firm_tuslah.html');

		$rs = $base->dbQuery("SELECT a.ifirm_name, a.ifirm_id, b.is_ranap, b.is_rajal
			FROM insurance_firm a
			LEFT JOIN mst_firm_tuslah b ON a.ifirm_id = b.ifirm_id
			WHERE a.is_penjamin IS TRUE
			ORDER BY a.ifirm_name");

		$tpl->defineDynamicBlock(array('row'));

		$no = 1;
		while(!$rs->EOF) {
			$tpl->assignDynamic('row', $rs->fields);
			$tpl->assignDynamic('row', array(
				'no' => $no++,
				'is_ranap' => $rs->fields['is_ranap'] == 't' ? 'checked' : '',
				'is_rajal' => $rs->fields['is_rajal'] == 't' ? 'checked' : '',
			));
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}

		$this->tpl = $tpl;
	} /*}}}*/

	function sub_act_mst_firm_tuslah($base) /*{{{*/
	{
		// if ($this->S['userdata']->pid == 1) $base->db->debug = true;
		$base->db->beginTrans();
		$data_ifirm_id = $this->get_var('data_ifirm_id', array());
		$data_is_ranap = $this->get_var('data_is_ranap', array());
		$data_is_rajal = $this->get_var('data_is_rajal', array());

		$ok = $base->dbQuery("DELETE FROM mst_firm_tuslah WHERE 1=1");
		$rs = $base->dbQuery("SELECT * FROM mst_firm_tuslah WHERE 1=2");
		foreach ($data_ifirm_id as $ifirm_id) {
			if (!$ok) return false;
			$rec = array();
			$rec['ifirm_id'] = $ifirm_id;
			$rec['is_ranap'] = $data_is_ranap[$ifirm_id] == 't' ? 't' : 'f';
			$rec['is_rajal'] = $data_is_rajal[$ifirm_id] == 't' ? 't' : 'f';
			if ($rs->EOF) {
				$sql = $base->db->GetInsertSQL($rs, $rec);
				$ok = $base->dbQuery($sql);
			}
		}

		if ($base->db->debug) {
			echo('Error: '.$base->db->errormsg().'<br><br>');
			$base->db->rollbackTrans();
			die('D.E.B.U.G');
		} else if (!$ok) {
			$msg = 'Error: '.$base->db->errormsg();
			$base->db->rollbackTrans();
			$alert = 'Data gagal disimpan ['.$msg.']!';
		} else {
			$base->db->commitTrans();
			$alert = 'Data berhasil disimpan!';
		}

		die('<script>
			alert(\''.$alert.'\');
			window.opener.location.reload();
			window.close();
		</script>');
	} /*}}}*/
}
?>
