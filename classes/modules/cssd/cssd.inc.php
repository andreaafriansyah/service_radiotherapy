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
                $base->getLang('Approve CSSD')  => array('daftar_tunggu_pasien_igd.png','?mod=cssd&cmd=daftar_cssd&'.MYSID),
            );

            $mod = $this->get_var('mod');
            $this->set_topmenu($menus, $tpl);

            $this->tpl =& $tpl;
        } /*}}}*/

        function sub_daftar_cssd($base) /*{{{*/
        {
            $tpl = $base->_get_tpl('cssd/daftar_cssd.html');
            $tpl ->defineDynamicBlock('row');
            $regpid = $this->get_var('regpid');  
            $no_reg = $this->get_var('no_reg');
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

            $sql = "SELECT a.tanggal, b.kode_trans_d, (CASE WHEN c.pid = 0 THEN c.nama_bebas ELSE f.name_real END) as nama_pasien,
                           c.pid, b.kode_brg, b.nama_barang, a.no_resep, (CASE WHEN c.is_inpatient IS TRUE THEN h.class_name||','||h.room_prefix||h.room_nr||','||h.bed_prefix||h.bed_nr ELSE g.name_short END) as poli,
                           c.no_reg, b.banyak
                    FROM transaksi a
                    JOIN transaksi_d b ON a.kode_trans = b.kode_trans
                    JOIN regpatient c ON a.noreg = c.regpid
                    JOIN mst_barang d ON b.kode_brg = d.kode_brg
                    LEFT JOIN reuse_brg e ON b.kode_brg = e.kode_brg AND e.kode_trans_d = b.kode_trans_d
                    LEFT JOIN person f ON c.pid = f.pid
                    LEFT JOIN department g ON c.current_dept_nr = g.did
                    LEFT JOIN vhotel_allbed h ON c.current_bed_nr = h.hbid
                    WHERE DATE(a.tanggal) BETWEEN DATE('".$startdate."') AND DATE('".$enddate."') 
                    AND e.kode_brg IS NULL
                    $addsql
                    AND b.is_reuse IS TRUE
                    AND a.not_billed = 'f'
                    ORDER BY a.tanggal ASC";

            $rs = $base->dbquery($sql);

            if($printx!=1){
                $rss= $base->db->Execute($sql);
                $count_row= $rss->RecordCount();

                $p = new TeraNavbar($base);
                $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
                $l= "";
                $links = $p->getlinks("all","on");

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
                    'VNO'               => $no+$num,
                    'VTGL_ORDER' => $d->dbtstamp2stringlong($rs->fields['tanggal']),
                    'VNM_PASIEN' => $rs->fields['nama_pasien'],
                    'VNO_RM'     => $this->get_medical_record_id($rs->fields['pid']),
                    'VKODE_BRG'  => $rs->fields['kode_brg'],
                    'VNAMA_BRG'  => $rs->fields['nama_barang'],
                    'VNO_RESEP'  => $rs->fields['no_resep'],
                    'VPOLI'      => $rs->fields['poli'],
                    'VNOREG'     => $rs->fields['no_reg'],
                    'VKODE_TD'   => $rs->fields['kode_trans_d'],
                    'VJUMLAH'    => $rs->fields['banyak']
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

                'TITLE_LIST_ORDER'  =>$base->getLang('Approve CSSD'),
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

        function sub_approve_cssd ($base)/*{{{*/
        {
            $kode_trans_d = $this->get_var('kode_trans_d', '', 'txt');
            $status = $this->get_var('is_reject', '', 'txt');
            $kode_brg = $this->get_var('kode_brg', '', 'txt');

            $barang_d = $base->dbQuery("SELECT banyak, harga_satuan, kode_satuan, nama_barang FROM transaksi_d WHERE kode_trans_d = $kode_trans_d AND kode_brg = '$kode_brg'");

            $record = array();
            $record['kode_brg'] = $kode_brg;
            $record['kode_trans_d'] = $kode_trans_d;
            $record['jumlah']    = $barang_d->fields['banyak'];
            $record['harga_satuan']   = $barang_d->fields['harga_satuan'];
            $record['kode_trans_d']   = $kode_trans_d;
            $record['kode_satuan'] = $barang_d->fields['kode_satuan'];
            $record['nama_barang']   = $barang_d->fields['nama_barang'];
            $record['kode_reuse']   = 'RS'.$kode_brg;
            $record['status']   = $status;
            $record['create_id']   = $this->S['userdata']->pid;
            $record['create_time']   = 'now()';

            $sql = "select * from reuse_brg where 1=1";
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

            if($ok)
            {
                $base->db->CommitTrans();
                $result['status'] = 'success';
                $result['result'] = 'Barang berhasil ' . ($status == '1' ? 'Direject' : 'Diapprove');
            }
            else
            {
                $base->db->rollBackTrans();
                $result['status'] = 'gagal';
                $result['result'] = 'Barang Gagal ' . ($status == '1' ? 'Direject' : 'Diapprove');
            }

            $dtJSON[] = array(
                'status'    => $result['status'],
                'result'    => $result['result'],
                'kode_brg' => $kode_brg
            );

            die(json_encode($dtJSON));
        }
    }
