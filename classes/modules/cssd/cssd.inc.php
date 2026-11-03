<?php
    /**
        * @author isal borokokok <faizal.akbar@terakorp.com> [tue April 20 09:37:10 WIB 2021]
    */

    loadClass('navbar.teranavbar');
    loadClass('dateparse');

    class cssd extends modules
    {
        var $tpl     = "";
        var $modname = "Mutu";
        var $errmsg  = "";

        //parameter 'base' is a caller class that extends base class
        function cssd (&$base, $submenu= "") /*{{{*/
        {
            if (!defined("BASE_LOADED")) die("cssd: base class not loaded");

            //run parent's constructor
            $this->Modules();

            if (method_exists($this, "sub_$submenu")) {
                $func = "sub_$submenu";
                $this->$func($base);
            } else
                htmldie("cssd: no submenu '$submenu' function");

            return $this;
        } /*}}}*/

        /** controller, sub command dari module ini dari param 'cmd',
        *  dibuat spy file xml tdk terlalu banyak
        */
        function sub_controller($base) /*{{{*/
        {
            $submenu = $this->get_var('cmd');
            if (method_exists($this, "sub_$submenu") && (!eregi('controller', $submenu))) {
                $func = "sub_$submenu";
                $this->$func($base);
            } else
                return $this->sub_view_flow($base);
        } /*}}}*/

        function sub_view_flow ($base) /*{{{*/
        {
            $tpl = $base->_get_tpl('module_flow.html');
            $tpl->assign('IMG', $base->getLang('CSSD'));
            $this->info_rs($base,$tpl);

            $this->tpl =& $tpl;
        } /*}}}*/

        function sub_cssd_menu ($base) /*{{{*/
        {
            $tpl = $base->_get_tpl("top_menu.html");
            $tpl->defineDynamicBlock('lst');

            $cssdsoid = $base->dbGetOne("SELECT cssdsoid from cssd_stok_opname where end_freeze is null");

            if($cssdsoid!=''){
                $txt_opname = '<p1 style="color:red;font-weight:bold;">[PROSES STOK OPNAME]</p1>';
            }

            $menus = array(
                $base->getLang('Approve CSSD')  => array('daftar_tunggu_pasien_igd.png','?mod=cssd&cmd=approve_cssd&'.MYSID),
            );

            $mod = $this->get_var('mod');
            $this->set_topmenu($menus, $tpl);

            $this->tpl =& $tpl;
        } /*}}}*/

        function sub_daftar_cssd($base) /*{{{*/
        {
            //if($this->S['userdata']->pid == 1) $base->db->debug = true;
            $tpl = $base->_get_tpl('cssd/daftar_cssd.html');
            $tpl ->defineDynamicBlock('row');
            $regpid = $this->get_var('regpid');  
            $no_reg = $this->get_var('no_reg');
            $kode_reuse = $this->get_var('kode_reuse');
            $is_inp = $this->get_var('is_inp');

            //coding icep 9-4-12
            $pid = trim($this->get_var('pid'));//untuk menghilangkan spasi
            if($this->get_var('pid') != '')
            {
                $no_id = substr($pid,0,-9);
                if($no_id == '9000')
                {
                    $rm_pas = substr($this->get_var('pid'),-9);
                }
                else
                {
                    $rm_pas = $this->get_var('pid');
                }
            }
            
            $pid = preg_replace("/\D/","",$rm_pas);
            //end icep
            $nama=$this->get_var('nama');
            $start = $this->get_var('startdate', date('d-m-Y'));
            $end = $this->get_var('enddate', date('d-m-Y'));
            
            $tgl = explode('-',$start);
            $tgl2 = explode('-',$end);
            
            $startdate = $tgl[2].''.$tgl[1].''.$tgl[0];
            $enddate = $tgl2[2].''.$tgl2[1].''.$tgl2[0];

            $status_bill = $this->get_var('status_bill', 'x');
            $status_order = $this->get_var('status_order', 't');
            
            if($no_reg!='')
                $addsql.= " AND c.no_reg='$no_reg'";
            
            if($pid!='')
                $addsql.= " AND c.pid='$pid'";
            
            if($kode_reuse != '')
                $addsql.= " AND lower(b.kode_reuse) LIKE '%".strtolower($kode_reuse)."%'";

            if($nama!='')
                $addsql.= " AND (lower(f.name_real) LIKE '%%".strtolower($nama)."%%' OR lower(c.nama_bebas) LIKE '%%".strtolower($nama)."%%')";
            
            $tpl->assign('JAVA','');

            $sqlsb = "SELECT 'Semua' AS name, 'x' AS id UNION
                    SELECT 'Lunas' AS name, 't' AS id UNION
                    SELECT 'Belum Lunas'  AS name, 'f' AS id
                    ORDER BY id DESC";
            $rssb = $base->dbQuery($sqlsb);
            $cbstatbill = $rssb->getMenu2('status_bill', $status_bill, false, false, 0, 'class="textbox" id="status_bill"');

            $sqltp = "SELECT 'Rawat Inap' AS name, 't' AS id UNION
                    SELECT 'Rawat Jalan'  AS name, 'f' AS id UNION
                    SELECT 'IGD'  AS name, 'z' AS id
                    ORDER BY id";
            $rstp = $base->dbQuery($sqltp);
            $cbtypereg = $rstp->getMenu2('is_inp', $is_inp, true, false, 0, 'class="textbox" id="is_inp"');

            $sql_status = "SELECT 'Semua' AS name, 'x' AS id UNION
                    SELECT 'Buka' AS name, 't' AS id UNION
                    SELECT 'Tutup'  AS name, 'f' AS id
                    ORDER BY id DESC";
            $rs_status = $base->dbQuery($sql_status);
            $cb_status = $rs_status->getMenu2('status_order', $status_order, false, false, 0, 'class="textbox" id="status_order"');

            $sql = "SELECT * FROM (
                    SELECT 
                        a.tanggal,
                        get_name(a.create_id) as user_resep,
                        b.kode_trans_d,
                        (CASE 
                            WHEN c.pid = 0 THEN c.nama_bebas 
                            ELSE f.name_real 
                        END) as nama_pasien,
                        c.pid,
                        b.kode_brg,
                        d.nama_brg,
                        a.no_resep,

                        b.kode_reuse as kode_reuse_raw,
                        COALESCE(b.kode_reuse, '-') as kode_reuse,

                        (CASE 
                            WHEN c.is_inpatient IS TRUE 
                            THEN h.class_name||','||h.room_prefix||h.room_nr||','||h.bed_prefix||h.bed_nr 
                            ELSE g.name_short 
                        END) as poli,

                        c.no_reg,
                        b.banyak,
			d.limit_reuse,
			gs.n as qty_ke,
                        CASE 
                            WHEN NULLIF(TRIM(b.kode_reuse), '') IS NULL THEN 0
                            ELSE COUNT(*) OVER (
                                    PARTITION BY b.kode_reuse
                                )
                        END AS jumlah_reuse,
                        ROW_NUMBER() OVER (
                            PARTITION BY b.kode_reuse
                            ORDER BY a.tanggal DESC, a.kode_trans DESC
                        ) as rn_desc,

                        CASE 
                            WHEN rr.rreid IS NOT NULL THEN '1'
                            ELSE '0'
                        END AS status_request,
                        rr.rreid
                    FROM transaksi a
                    JOIN transaksi_d b ON a.kode_trans = b.kode_trans
                    JOIN regpatient c ON a.noreg = c.regpid
                    JOIN mst_barang d ON b.kode_brg = d.kode_brg                    
                    JOIN generate_series(1, b.banyak) gs(n) ON TRUE
                    LEFT JOIN (
                        SELECT
                            rreid,
                            kode_trans_d,
                            ROW_NUMBER() OVER (
                                PARTITION BY kode_trans_d
                                ORDER BY rreid
                            ) AS rn
                        FROM request_reuse
                    ) rr 
                        ON rr.kode_trans_d = b.kode_trans_d AND rr.rn = gs.n

                    LEFT JOIN person f ON c.pid = f.pid
                    LEFT JOIN department g ON c.current_dept_nr = g.did
                    LEFT JOIN vhotel_allbed h ON c.current_bed_nr = h.hbid
                    LEFT JOIN reuse_brg i ON b.kode_reuse = i.kode_reuse
                    WHERE DATE(a.tanggal) 
                        BETWEEN DATE('".$startdate."') 
                        AND DATE('".$enddate."')
                        $addsql
                        AND b.is_reuse IS TRUE
                        AND (
                            NULLIF(TRIM(b.kode_reuse), '') IS NULL
                            OR i.status NOT IN ('2', '4')
                        )
                        AND a.not_billed = 'f'
                ) x
                WHERE 
                    NULLIF(TRIM(x.kode_reuse_raw), '') IS NULL
                    OR x.rn_desc = 1
                ORDER BY x.tanggal ASC";

            $rs = $base->dbquery($sql);

            if($printx!=1){
                $rss= $base->db->Execute($sql);
                $count_row= $rss->RecordCount();

                $p = new TeraNavbar($base);
                $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
                $l= "";
                $links = $p->getlinks("all","on");

		$link_adds = '&cmd=daftar_cssd';
		if($no_reg!='')
			$link_adds .= '&no_reg='.urlencode($no_reg);

		if($pid!='')
			$link_adds .= '&pid='.urlencode($pid);

		if($kode_reuse!='')
			$link_adds .= '&kode_reuse='.urlencode($kode_reuse);

		if($nama!='')
			$link_adds .= '&nama='.urlencode($nama);

		if($start!='')
			$link_adds .= '&startdate='.urlencode($start);

		if($end!='')
			$link_adds .= '&enddate='.urlencode($end);

		if($count_row > 20)
		{
			for ($y = 0; $y < count($links); $y++)
			{
				$links[$y] = str_replace('&mod', $link_adds . '&mod', $links[$y]);
				$l .= $links[$y] ."&nbsp;&nbsp;";
			}
			$tpl->assign('PREVNEXT',$l);
		}else{
			$tpl->assign('PREVNEXT','');
		}

            }

            $kosong = "<tr><td colspan=\"7\" align=\"center\"><font color=\"red\">Tidak ada data baru !</font></td></tr>";
            if($rs->EOF)
            {
                $tpl->assign(array(
                    'row'    => '',
                    'KOSONG' => $kosong
                ));
            }
            else
            {
                $tpl->assign('KOSONG','');
                $d = new DateParse;
            }

            $num =(@intval($this->Q['row']))*20;
            $no=1;
            $regpid='';
            $no_order='';

            while(!$rs->EOF)
            {
                $tpl->assignDynamic('row',array(
                    'VNO'           => $no+$num,
                    'VTGL_ORDER'    => $d->dbtstamp2stringlong($rs->fields['tanggal']),
                    'VUSER_ORDER'   => $rs->fields['user_resep'],
                    'VNM_PASIEN'    => $rs->fields['nama_pasien'],
                    'VNO_RM'        => $this->get_medical_record_id($rs->fields['pid']),
                    'VKODE_BRG'     => $rs->fields['kode_brg'],
                    'VNAMA_BRG'     => $rs->fields['nama_brg'],
                    'VKODE_REUSE'   => $rs->fields['kode_reuse'],
                    'VNO_RESEP'     => $rs->fields['no_resep'],
                    'VPOLI'         => $rs->fields['poli'],
                    'VNOREG'        => $rs->fields['no_reg'],
                    'VKODE_TD'      => $rs->fields['kode_trans_d'],
                    'VJUMLAH'       => $rs->fields['banyak'],
                    'VLIMIT'        => $rs->fields['limit_reuse'],
                    'VJUMLAH_REUSE' => $rs->fields['jumlah_reuse'],
                    'DISP_0'        => ($rs->fields['status_request'] == 1) ? 'none' : '',
                    'DISP_1'        => ($rs->fields['status_request'] == 1) ? '' : 'none',
		    'VRREID'        => $rs->fields['rreid'],
		    'QTY_KE'	    => $rs->fields['qty_ke']
                ));
                
                $tpl->parseConcatDynamic('row');
                $rs->moveNext();
                $no++;
            }

            $tpl->assign(array(
                'pid'               => $this->get_var('pid'),
                'nama'              => $nama,
                'vkode_reuse'        => $kode_reuse,
                'regpid'            => $regpid,
                'no_reg'            => $no_reg,
                'VSTART'              => $start,
                'VEND'                => $end,
                'PERIODE'                 =>$base->getLang('Periode'),
                'SAMPAI'                  =>$base->getLang('Sampai'),
                'STATUS'                  =>$base->getLang('Status'),
                'STATUSORDER'           =>$base->getLang('Status Order'),
                'all'                       =>$base->getLang('Semua'),
                'buka'                    =>$base->getLang('Buka'),
                'tutup'                   =>$base->getLang('Tutup'),

                'CHKBUKA'                 => ($stator=='buka') ? 'checked' : '',
                'CHKTUTUP'              => ($stator=='tutup') ? 'checked' : '',
                'CHKALL'                  => ($stator=='all') ? 'checked' : '',
                'DISPPERIOD'            => ($stator=='buka') ? 'style="display:none"' : '',

                'TITLE_LIST_ORDER'  =>$base->getLang('Pengajuan Reuse'),
                'NO'                        =>$base->getLang('No'),
                'No.RM'                   =>$base->getLang('No.RM'),
                'FIND'                    =>$base->getLang('Cari'),
                'NO_REGISTRASI'       =>$base->getLang('No.Registrasi'),
                'NAMA'                    =>$base->getLang('Nama Pasien'),
                'NO_ORDER'              =>$base->getLang('No.Order'),
                'NO_RM'                   =>$base->getLang('No.RM'),
                'NM_PASIEN'             =>$base->getLang('Nama Pasien'),
                'JNS_PASIEN'            =>$base->getLang('Tipe kunjungan'),
                'TGL_ORDER'             =>$base->getLang('Tgl.Order'),
                'PAKET'                   =>$base->getLang('Paket'),
                'EDIT'                    =>$base->getLang('Isi Diagnosa'),
                'Diagnosa'              =>$base->getLang('Catatan'),
                'TINDAKAN PESANAN'  =>$base->getLang('TINDAKAN PESANAN'),
                'SID'                       =>MYSID,
                'FUNGSI'                  =>$base->getLang('Fungsi'),
                'MASKER'                  =>$base->getLang('Masker'),
                'CBSTATBILL'        => $cbstatbill,
                'TYPE_REG'          => $base->getLang('Jenis Registrasi'),
                'CBTYPE_REG'        => $cbtypereg,
                'CB_STATUS'        => $cb_status,
            ));

            $this->tpl=$tpl;
        }

        function sub_ajukan_cssd ($base)/*{{{*/
	{
	    #if($this->S['userdata']->pid == 1) $base->db->debug = true;
            $kode_trans_d = $this->get_var('kode_trans_d', '', 'txt');
            $kode_brg = $this->get_var('kode_brg', '', 'txt');
            $kode_reuse = $this->get_var('kode_reuse', '', 'txt');
            $status = $this->get_var('status', '0', 'txt');
	    $keterangan = $this->get_var('keterangan', '', 'txt');
	    $qty_ke	= $this->get_var('qty_ke', 1, 'int');

            $barang_d = $base->dbQuery("SELECT banyak, harga_satuan, kode_satuan, nama_barang FROM transaksi_d WHERE kode_trans_d = $kode_trans_d AND kode_brg = '$kode_brg'");

	    # check dulu udah ada belum
	    $check = $base->dbQuery("SELECT * FROM request_reuse WHERE kode_trans_d = $kode_trans_d AND qty_ke = $qty_ke");
	    if(!$check->EOF){
		$dtJSON[] = array(
                	'status'    => 'gagal',
                	'result'    => 'Gagal, barang sudah diajukan!',
                	'kode_brg' => $kode_brg
            	);
            	die(json_encode($dtJSON));
	    }

	    $base->db->beginTrans();

            $record = array();
            $record['kode_brg'] = $kode_brg;
            $record['kode_trans_d'] = $kode_trans_d;
            $record['kode_reuse']   = $kode_reuse;
            $record['jumlah']    = $barang_d->fields['banyak'];
            $record['harga_satuan']   = $barang_d->fields['harga_satuan'];
            $record['nama_barang']   = $barang_d->fields['nama_barang'];
            $record['status']   = $status;
            $record['keterangan']   = $keterangan;
            $record['create_id']   = $this->S['userdata']->pid;
            $record['create_time']   = 'now()';
            $record['modify_id']   = $this->S['userdata']->pid;
            $record['modify_time']   = 'now()';

            $sql = "select * from request_reuse where 1=1";
            $rs = $base->dbQuery($sql);
            $sqlu = $base->db->getInsertSql($rs, $record);

            $ok = true;
            $ok=$base->dbquery($sqlu); 

            if($base->db->debug)
            {
                $base->db->rollBackTrans();
                die('DEBUG');
            }
            /*-----------------DEBUG-----------------*/

	    if($status == 0)
		    $msg = 'Diajukan';
	    else
		    $msg = 'Ditolak';

            if($ok)
            {
                $base->db->CommitTrans();
                $result['status'] = 'success';
                $result['result'] = 'Barang berhasil ' . $msg;
            }
            else
            {
                $base->db->rollBackTrans();
                $result['status'] = 'gagal';
                $result['result'] = 'Barang Gagal ' . $msg;
            }

            $dtJSON[] = array(
                'status'    => $result['status'],
                'result'    => $result['result'],
                'kode_brg' => $kode_brg
            );

            die(json_encode($dtJSON));
        }

        function sub_cancel_reqReuse($base){
            $kode_trans_d = $this->get_var('kode_trans_d');  
            $kode_reuse = $this->get_var('kode_reuse');
            $rreid = $this->get_var('rreid');

            $cek_req = $base->dbGetOne("SELECT status FROM request_reuse WHERE rreid = $rreid");

            if($cek_req != '0' && $cek_req != '2'){
                $dtJSON[] = array(
                    'status'    => 'failed',
                    'result'    => 'Request sudah di-approve, tidak bisa melakukan pembatalan request',
                    'kode_brg' => $kode_brg
                );

                header('Content-Type: application/json');
                die(json_encode($dtJSON));            
            }

            $ok = true;
            $base->kcfg['soft_error'] = true;
            $base->db->beginTrans();

            $sql = "INSERT INTO request_reuse_backup SELECT *, ?, now() FROM request_reuse WHERE rreid=?";            
            if($ok) $ok = $base->db->Execute($sql,array($this->S['userdata']->pid, $rreid));

            $sql = "delete from request_reuse where rreid=?";            
            if($ok) $ok = $base->db->Execute($sql,array($rreid));

            if (($ok == false) || $base->db->debug){
                $errmsg = $base->getLang('Kesalahan Insert.' . $base->db->errormsg());
                $data['msg'] = $errmsg;
                $base->db->rollBackTrans();
                $data['status'] = 'debug';
            }else{
                $base->db->commitTrans();       
            }
            $base->kcfg['soft_error'] = false;

            if($ok)
            {
                $base->db->CommitTrans();
                $result['status'] = 'success';
                $result['result'] = 'Request berhasil dibatalkan' ;
            }
            else
            {
                $base->db->rollBackTrans();
                $result['status'] = 'failed';
                $result['result'] = 'Request gagal dibatalkan';
            }

            $dtJSON[] = array(
                'status'    => $result['status'],
                'result'    => $result['result'],
                'kode_brg' => $kode_brg
            );

            header('Content-Type: application/json');
            die(json_encode($dtJSON));
        }

        function sub_approve_cssd($base) /*{{{*/
        {
            //if($this->S['userdata']->pid == 1) $base->db->debug = true;
            $tpl = $base->_get_tpl('cssd/approve_cssd.html');
            $tpl ->defineDynamicBlock('row');
            $regpid = $this->get_var('regpid');  
            $no_reg = $this->get_var('no_reg');
            $kode_reuse = $this->get_var('kode_reuse');

            //coding icep 9-4-12
            $pid = trim($this->get_var('pid'));//untuk menghilangkan spasi
            if($this->get_var('pid') != '')
            {
                $no_id = substr($pid,0,-9);
                if($no_id == '9000')
                {
                    $rm_pas = substr($this->get_var('pid'),-9);
                }
                else
                {
                    $rm_pas = $this->get_var('pid');
                }
            }
            
            $pid = preg_replace("/\D/","",$rm_pas);
            //end icep
            $nama=$this->get_var('nama');
            $startdate = $this->get_var('startdate', date('d-m-Y'));
            $enddate = $this->get_var('enddate', date('d-m-Y'));
           

            $tpl->assign('JAVA','');

            if($no_reg!='')
                $addsql.= " AND e.no_reg='$no_reg'";
            
            if($pid!='')
                $addsql.= " AND e.pid='$pid'";
                
            if($nama!='')
                $addsql.= " AND (lower(f.name_real) LIKE '%%".strtolower($nama)."%%' OR lower(e.nama_bebas) LIKE '%%".strtolower($nama)."%%')";

            if($kode_reuse!='')
                $addsql.= " AND lower(a.kode_reuse) LIKE '%".strtolower($kode_reuse)."%'";

            $sqlsb = "SELECT 'Semua' AS name, 'x' AS id UNION
                    SELECT 'Lunas' AS name, 't' AS id UNION
                    SELECT 'Belum Lunas'  AS name, 'f' AS id
                    ORDER BY id DESC";
            $rssb = $base->dbQuery($sqlsb);
            $cbstatbill = $rssb->getMenu2('status_bill', $status_bill, false, false, 0, 'class="textbox" id="status_bill"');

            $sqltp = "SELECT 'Rawat Inap' AS name, 't' AS id UNION
                    SELECT 'Rawat Jalan'  AS name, 'f' AS id UNION
                    SELECT 'IGD'  AS name, 'z' AS id
                    ORDER BY id";
            $rstp = $base->dbQuery($sqltp);
            $cbtypereg = $rstp->getMenu2('is_inp', $is_inp, true, false, 0, 'class="textbox" id="is_inp"');

            $sql_status = "SELECT 'Semua' AS name, 'x' AS id UNION
                    SELECT 'Buka' AS name, 't' AS id UNION
                    SELECT 'Tutup'  AS name, 'f' AS id
                    ORDER BY id DESC";
            $rs_status = $base->dbQuery($sql_status);
            $cb_status = $rs_status->getMenu2('status_order', $status_order, false, false, 0, 'class="textbox" id="status_order"');

            $sql = "SELECT a.kode_brg, a.keterangan, a.kode_trans_d, a.rreid,
                        CASE 
                            WHEN (a.kode_reuse = '' OR a.kode_reuse = '-') AND a.status = '1' 
                            THEN j.kode_reuse 
                            ELSE a.kode_reuse 
                        END AS kode_reuse,
                        b.limit_reuse, COALESCE(x.jumlah_reuse,0) AS jumlah_reuse, get_name(a.create_id) AS user_req,
                        TO_CHAR(a.create_time,'DD Mon YYYY') AS tanggal_req, b.nama_brg,
                        CASE 
                            WHEN e.is_inpatient IS TRUE 
                            THEN h.class_name||','||h.room_prefix||h.room_nr||','||h.bed_prefix||h.bed_nr
                            ELSE g.name_short 
                        END AS poli,
                        CASE 
                            WHEN e.pid = 0 THEN e.nama_bebas 
                            ELSE f.name_real 
                        END AS nama_pasien,
                        e.pid, d.no_resep, TO_CHAR(d.tanggal,'DD Mon YYYY') AS tanggal, e.no_reg, a.status,
                        COALESCE(xx.otoritas_d,i.otoritas_d) AS gudang
                    FROM request_reuse a
                    JOIN mst_barang b ON a.kode_brg = b.kode_brg
                    LEFT JOIN transaksi_d c ON a.kode_trans_d = c.kode_trans_d
                    LEFT JOIN transaksi d ON c.kode_trans = d.kode_trans
                    LEFT JOIN regpatient e ON d.noreg = e.regpid
                    LEFT JOIN person f ON e.pid = f.pid
                    LEFT JOIN department g ON e.current_dept_nr = g.did
                    LEFT JOIN vhotel_allbed h ON e.current_bed_nr = h.hbid
                    LEFT JOIN mst_otoritas_d i ON d.kode_gk = i.kode_otoritas_d
                    LEFT JOIN reuse_brg j ON c.kode_trans_d = j.kode_trans_d
                    LEFT JOIN (
                        SELECT kode_reuse, COUNT(*) AS jumlah_reuse
                        FROM transaksi_d
                        GROUP BY kode_reuse
                    ) x ON x.kode_reuse = a.kode_reuse
                    LEFT JOIN (
                        SELECT rb.kode_reuse, mo.otoritas_d
                        FROM reuse_brg rb
                        JOIN transaksi_d td ON rb.kode_trans_d = td.kode_trans_d
                        JOIN transaksi t ON td.kode_trans = t.kode_trans
                        JOIN mst_otoritas_d mo ON t.kode_gk = mo.kode_otoritas_d
                        GROUP BY rb.kode_reuse, mo.otoritas_d
                    ) xx ON xx.kode_reuse = a.kode_reuse
                    WHERE DATE(a.create_time) 
                        BETWEEN DATE('".$startdate."') AND DATE('".$enddate."')
                    $addsql

                    ORDER BY a.create_time ASC";

            $rs = $base->dbquery($sql);

            if($printx!=1){ 
                $rss= $base->db->Execute($sql);
                $count_row= $rss->RecordCount();

                $p = new TeraNavbar($base);
                $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
                $l= "";
                $links = $p->getlinks("all","on");

                $link_adds = '&cmd=approve_cssd';
                if($no_reg!='')
                        $link_adds .= '&no_reg='.urlencode($no_reg);

                if($pid!='')
                        $link_adds .= '&pid='.urlencode($pid);

                if($kode_reuse!='')
                        $link_adds .= '&kode_reuse='.urlencode($kode_reuse);

                if($nama!='')
                        $link_adds .= '&nama='.urlencode($nama);

                if($startdate!='')
                        $link_adds .= '&startdate='.urlencode($startdate);

                if($enddate!='')
                        $link_adds .= '&enddate='.urlencode($enddate);

		if($kode_reuse!='')
			$link_adds .= '&kode_reuse='.urlencode($kode_reuse);

                if($count_row > 20)
                {
                        for ($y = 0; $y < count($links); $y++)
                        {
                                $links[$y] = str_replace('&mod', $link_adds . '&mod', $links[$y]);
                                $l .= $links[$y] ."&nbsp;&nbsp;";
                        }
                        $tpl->assign('PREVNEXT',$l);
                }else{
                        $tpl->assign('PREVNEXT','');
                }
            }

            $kosong = "<tr><td colspan=\"7\" align=\"center\"><font color=\"red\">Tidak ada data baru !</font></td></tr>";
            if($rs->EOF)
            {
                $tpl->assign(array(
                    'row'    => '',
                    'KOSONG' => $kosong
                ));
            }
            else
            {
                $tpl->assign('KOSONG','');
                $d = new DateParse;
            }

            $num =(@intval($this->Q['row']))*20;
            $no=1;
            $regpid='';
            $no_order='';

            while(!$rs->EOF)
            {
                $tpl->assignDynamic('row',array(
                    'VNO'           => $no+$num,
                    'VRREID'        => $rs->fields['rreid'],
                    'VKODE_REUSE'   => ($rs->fields['kode_reuse'] == '') ? '-' : $rs->fields['kode_reuse'],
                    'VLIMIT_REUSE'  => $rs->fields['limit_reuse'],
                    'VKODE_TD'      => $rs->fields['kode_trans_d'],
                    'VREUSE_KE'     => $rs->fields['jumlah_reuse'],
                    'VKODE_BRG'     => $rs->fields['kode_brg'],
                    'VNAMA_BRG'     => $rs->fields['nama_brg'],
                    'VTGL_RESEP'    => $rs->fields['tanggal'],
                    'VNM_PASIEN'    => $rs->fields['nama_pasien'],
                    'VKET'          => $rs->fields['keterangan'],
                    'VNO_RM'        => $this->get_medical_record_id($rs->fields['pid']),
                    'VPOLI'         => $rs->fields['poli'],
                    'VNOREG'        => $rs->fields['no_reg'],
                    'VNO_RESEP'     => $rs->fields['no_resep'],
                    'VTGL_REQ'      => $rs->fields['tanggal_req'],
                    'VUSER_REQ'     => $rs->fields['user_req'],
                    'VGUDANG'       => $rs->fields['gudang'],
                    'DISP1'         => ($rs->fields['status'] == '0') ? '' : 'display: none;',
                    'DISP2'         => ($rs->fields['status'] == '2') ? '' : 'display: none;',
                    'DISP3'         => ($rs->fields['status'] == '1' && ($rs->fields['kode_reuse'] != '-' && $rs->fields['kode_reuse'] != '')) ? '' : 'display: none;',
                ));
                
                $tpl->parseConcatDynamic('row');
                $rs->moveNext();
                $no++;
            }

            $tpl->assign(array(
                'pid'               => $this->get_var('pid'),
                'nama'              => $nama,
                'regpid'            => $regpid,
                'no_reg'            => $no_reg,
                'VSTART'              => $startdate,
                'VEND'                => $enddate,
                'kode_reuse'            => $kode_reuse,
                'TITLE_LIST_ORDER'  =>$base->getLang('Approve Reuse'),
                'NO'                        =>$base->getLang('No'),
                'No.RM'                   =>$base->getLang('No.RM'),
                'FIND'                    =>$base->getLang('Cari'),
                'NO_REGISTRASI'       =>$base->getLang('No.Registrasi'),
                'NAMA'                    =>$base->getLang('Nama Pasien'),
                'NO_ORDER'              =>$base->getLang('No.Order'),
                'NO_RM'                   =>$base->getLang('No.RM'),
                'NM_PASIEN'             =>$base->getLang('Nama Pasien'),
                'SID'                       =>MYSID,
                'TYPE_REG'          => $base->getLang('Jenis Registrasi'),
            ));

            $this->tpl=$tpl;
        }

        function sub_approve_reuse ($base)/*{{{*/
        {
            $kode_reuse = $this->get_var('kode_reuse', '', 'txt');
            $kode_trans_d = $this->get_var('kode_trans_d', '', 'int');
            $rreid = $this->get_var('rreid', '', 'int');
            $kode_brg = $this->get_var('kode_brg', '', 'txt');
            $d = new DateParse;

            $y1 = date("y");
            $y2 = date("Y");

            $base->db->commitTrans();

	    if($kode_reuse == '' || $kode_reuse == '-'){
                $sudah_ada = $base->dbGetOne(
                    "SELECT COALESCE(count(rbid), 0) FROM reuse_brg
                    WHERE kode_trans_d = $kode_trans_d
                    AND kode_brg = '$kode_brg'
                    AND status = '1'"
		);

                if ($sudah_ada > 0) {
                    // sudah pernah di-approve, jangan insert lagi
                    $dtJson = json_encode(array(array(
                        'status' => 'error',
                        'result' => 'Data sudah pernah di-approve.'
		    )));

                    die($dtJson);
		}

                $barang_d = $base->dbQuery("SELECT banyak, harga_satuan, kode_satuan, nama_barang FROM transaksi_d WHERE kode_trans_d = $kode_trans_d AND kode_brg = '$kode_brg'");
    
                $idx_reuse = $base->dbGetOne("SELECT COALESCE(count(rbid), 0) FROM reuse_brg WHERE kode_brg = '".$kode_brg."' AND create_time >= DATE '".$y2."-01-01' AND create_time < DATE '".($y2 + 1)."-01-01'"); 
                $idx_reuse = $idx_reuse + 1;
                $gk_reuse = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'gudang_reuse'");

                $record = array();
                $record['kode_brg'] = $kode_brg;
                $record['kode_trans_d'] = $kode_trans_d;
                $record['jumlah']    = $barang_d->fields['banyak'];
                $record['harga_satuan']   = $barang_d->fields['harga_satuan'];
                $record['kode_trans_d']   = $kode_trans_d;
                $record['kode_satuan'] = $barang_d->fields['kode_satuan'];
                $record['nama_barang']   = $barang_d->fields['nama_barang'];
                $record['kode_reuse']   = 'RS' . $kode_brg . '-' . $y1 . '-' . $idx_reuse;
                $record['status']   = '1';
                $record['kode_gk']  = $gk_reuse;
                $record['create_id']   = $this->S['userdata']->pid;
                $record['create_time']   = 'now()';
    
                $sql = "select * from reuse_brg where 1=1";
                $rs = $base->dbQuery($sql);
                $sqlu = $base->db->getInsertSql($rs, $record);
            }else{
                $record['status']   = '1';
                $record['modify_id']   = $this->S['userdata']->pid;
                $record['modify_time']   = 'now()';

                $sql = "SELECT * FROM reuse_brg WHERE kode_reuse = '".$kode_reuse."' AND kode_brg = '".$kode_brg."'";
				$rs = $base->db->Execute($sql);
				$sqlu = $base->db->GetUpdateSQL($rs, $record);
            }

            $ok = true;
            $ok=$base->dbquery($sqlu);

            if($ok){
                // FT-250190-TC109283-CR_2494_-_Report_Reuse[AI] START
                $ok = $base->dbQuery("UPDATE request_reuse SET status = '1', approve_time = now(), approve_id = ".$this->S['userdata']->pid." WHERE rreid = $rreid");
                // FT-250190-TC109283-CR_2494_-_Report_Reuse[AI] END
            }

            if($base->db->debug)
            {
                $base->db->rollBackTrans();
                die('DEBUG');
            }
            /*-----------------DEBUG-----------------*/

            if($ok)
            {
                $base->db->CommitTrans();
                $result['status'] = 'success';
                $result['result'] = 'Barang berhasil Diapprove' ;
            }
            else
            {
                $base->db->rollBackTrans();
                $result['status'] = 'gagal';
                $result['result'] = 'Barang Gagal Diapprove';
            }

            $dtJSON[] = array(
                'status'    => $result['status'],
                'result'    => $result['result'],
                'kode_brg' => $kode_brg
            );

            die(json_encode($dtJSON));
        }

        function sub_destroy_reuse ($base)/*{{{*/
        {
            $kode_reuse = $this->get_var('kode_reuse', '', 'txt');
            $kode_trans_d = $this->get_var('kode_trans_d', '', 'int');
            $rreid = $this->get_var('rreid', '', 'int');
            $kode_brg = $this->get_var('kode_brg', '', 'txt');
            $d = new DateParse;

            $y1 = date("y");
            $y2 = date("Y");

            $base->db->commitTrans();

            if($kode_reuse != '' && $kode_reuse != '-'){
                $record = array(); 
                $record['status']   = '5';
                $record['modify_id']   = $this->S['userdata']->pid;
                $record['modify_time']   = 'now()';

                $sql = "SELECT * FROM reuse_brg WHERE kode_reuse = '".$kode_reuse."' AND kode_brg = '".$kode_brg."'";
				$rs = $base->db->Execute($sql);
				$sqlu = $base->db->GetUpdateSQL($rs, $record);
            }

            $ok = true;
            $ok=$base->dbquery($sqlu);

	    // FT-250190-TC109283-CR_2494_-_Report_Reuse[AI] START
	    $ok = $base->dbQuery("UPDATE request_reuse SET status = '3', approve_time = now(), approve_id = ".$this->S['userdata']->pid." WHERE rreid = $rreid");
	    // FT-250190-TC109283-CR_2494_-_Report_Reuse[AI] END

            if($base->db->debug)
            {
                $base->db->rollBackTrans();
                die('DEBUG');
            }
            /*-----------------DEBUG-----------------*/

            if($ok)
            {
                $base->db->CommitTrans();
                $result['status'] = 'success';
                $result['result'] = 'Barang berhasil Dihanguskan' ;
            }
            else
            {
                $base->db->rollBackTrans();
                $result['status'] = 'gagal';
                $result['result'] = 'Barang Gagal Dihanguskan';
            }

            $dtJSON[] = array(
                'status'    => $result['status'],
                'result'    => $result['result'],
                'kode_brg' => $kode_brg
            );

            die(json_encode($dtJSON));
        }
    }
