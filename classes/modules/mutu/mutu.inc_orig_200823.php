<?php
    /**
        * @author Rahmat <rahmat.hidayat@terakorp.com> [fri Mei 27 13:43:10 WIB 2016]
    */

    loadClass('navbar.teranavbar');
    loadClass('dateparse');

    class mutu extends modules
    {
        var $tpl     = "";
        var $modname = "Mutu";
        var $errmsg  = "";

        //parameter 'base' is a caller class that extends base class
        function mutu (&$base, $submenu = "") /*{{{*/
        {
            if (!defined("BASE_LOADED")) die("mutu: base class not loaded");

            //run parent's constructor
            $this->Modules();

            if (method_exists($this, "sub_$submenu")) {
                $func = "sub_$submenu";
                $this->$func($base);
            } else
                htmldie("mutu: no submenu '$submenu' function");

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
            $tpl->assign('IMG', 'Mutu');
            $this->info_rs($base, $tpl);
            $this->tpl =& $tpl;
        } /*}}}*/

        function sub_mutu_menu ($base) /*{{{*/
        {
            $tpl = $base->_get_tpl("top_menu.html");
            $tpl->defineDynamicBlock('lst');

            $menus = array(
                $base->getlang('PPI')    => array('surveilans.png', array(
                    #$base->getLang('SURVEILANS IDO')                    => '?mod=mutu&cmd=mutu_list_ppi_1&'.MYSID,
                    $base->getLang('SURVELANS INFEKSI DAERAH OPERASI') => '?mod=mutu&cmd=mutu_list_ppi_sido&'.MYSID,
                    $base->getLang('SURVELANS HARIAN ICU DAN NICU')                => '?mod=mutu&cmd=mutu_list_ppi_sh&'.MYSID,
                    $base->getLang('SENSUS HARIAN RUANGAN RAWAT INAP')              => '?mod=mutu&cmd=mutu_list_ppi_sh_inap&'.MYSID,
                    $base->getLang('SENSUS HARIAN RUANGAN RAWAT INAP (SETUP)')      => '?mod=mutu&cmd=mutu_list_ppi_sh_inap_setup&'.MYSID,
                    $base->getLang('FORMULIR SURVELANS HARIAN IDO RAWAT INAP')     => '?mod=mutu&cmd=mutu_list_ppi_form_sh_ido&'.MYSID,
                    $base->getLang('LAPORAN HASIL SURVELANS')                      => '?mod=mutu&cmd=mutu_laporan_hasil_surveilans&'.MYSID,
                    $base->getLang('REKAPANN MUTU RANAP')                           => '?mod=mutu&cmd=mutu_rekapan_mutu_ranap&'.MYSID,
                )),

                #$base->getLang('SKP')       => array('report.png', '?mod=mutu_list_skp&'.MYSID),
                #$base->getLang('IKP')               => array('report.png', '?mod=mutu_list_ikp&'.MYSID),

                $base->getlang('IKP')   => array('risk.png', array(
                    $base->getLang('Tabel Assesment Resiko')            => '?mod=mutu&cmd=mutu_list_ikp_new&'.MYSID,

                    $base->getlang('Rekap Insiden Keselamatan Pasien')   => array('report.png', array(
                        $base->getLang('Insiden')   => '?mod=mutu&cmd=mutu_rekap_ikp&var=insiden&'.MYSID,
                        $base->getLang('Band')      => '?mod=mutu&cmd=mutu_rekap_ikp&var=band&'.MYSID,
                    )),
                )),

                $base->getlang('Mutu')    => array('indicator.png', array(
                    $base->getLang('Daftar Master Indikator')           => '?mod=mutu&cmd=mutu_list_indikator&'.MYSID,
                    $base->getLang('Laporan Rekapan Sensus Harian') => '?mod=mutu&cmd=mutu_laporan_rekapan_sensus_harian&'.MYSID,
                    $base->getLang('Setup Indikator Mutu')          => '?mod=mutu&cmd=mutu_setup_indikator&'.MYSID,
                )),

                $base->getlang('Angka Kepuasan Pasien')    => array('laporan.png', array(
                    $base->getLang('List Angka Kepuasan Pasien')           => '?mod=mutu&cmd=mutu_list_angket&'.MYSID,
                    $base->getLang('Laporan Rekapan Angka Kepuasan Pasien') => '?mod=mutu&cmd=mutu_list_angket&rekap=t&'.MYSID,
                    // $base->getLang('Setup Angka Kepuasan Pasien')          => '?mod=mutu&cmd=mutu_setup_angket&'.MYSID,
                )),

                #$base->getLang('KMKP')      => array('report.png', '?mod=mutu_list_kmkp&'.MYSID),
            );

            $mod = $this->get_var('mod');
            $this->set_topmenu($menus, $tpl);

            $this->tpl =& $tpl;
        } /*}}}*/

        function sub_master_skp ($base) /*{{{*/
        {
            #if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

            $tpl = $base->_get_tpl('mutu_list_master_skp.html');

            $tpl->defineDynamicBlock('row');
            $key = trim($this->get_var('key'));
            $is_aktif = $this->get_var('is_aktif');

            $sql = "SELECT * FROM mutu_mst_skp ORDER BY no_urut";
            $rs = $base->dbQuery($sql);

            if ($rs->EOF)
                $tpl->assign('row', '<tr><td colspan="4" align="center">Data Tidak Ditemukan</td></tr>');

            $no = 1;
            while (!$rs->EOF) {
                $tpl->assignDynamic('row', array(
                    'VNO'       => $no++,
                    'VMMSID'    => $rs->fields['mmsid'],
                    'VNAMA'     => $rs->fields['nama_skp'],
                    'VURUT'     => $rs->fields['no_urut'],
                    'VCOL'      => ($rs->fields['is_aktif'] == 't') ? '' : 'style="color: red;"',
                ));

                $tpl->parseConcatDynamic('row');
                $rs->MoveNext();
            }

            $tpl->assign(array(
                'TITLE'         => $base->getLang('DAFTAR MASTER INDIKATOR'),
                'KEY'           => $base->getLang('Key'),
                'VKEY'          => $key,
                'STATUS'        => $base->getLang('Status Aktif'),
                'ALL'           => $base->getLang('ALL'),
                'CHKALL'        => ($is_aktif == '') ? 'checked=checked' : '',
                'AKTIF'         => $base->getLang('Aktif'),
                'CHKAKTIF'      => ($is_aktif == 't') ? 'checked=checked' : '',
                'UNAKTIF'       => $base->getLang('Tidak Aktif'),
                'CHKUNAKTIF'    => ($is_aktif == 'f') ? 'checked=checked' : '',
                'VIEW'          => $base->getLang('View'),
                'ADD'           => $base->getLang('Tambah'),
                'NO'            => $base->getLang('No'),
                'NAMA'          => $base->getLang('Nama SKP'),
                'URUT'          => $base->getLang('No. Urut'),
                'EDIT'          => $base->getLang('Edit'),
                'SID'           => MYSID,
            ));

            $this->tpl = $tpl;
        } /*}}}*/

        function sub_master_skp_add ($base) /*{{{*/
        {
            #if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

            $tpl = $base->_get_tpl('mutu_master_skp_add.html');

            $mmsid = @intval($this->get_var('mmsid'));
            $act = $this->get_var('act');

            if ($act) {
                $base->db->BeginTrans();

                $record = array();
                $record['nama_skp'] = $this->get_var('nama_skp');
                $record['no_urut'] = $this->get_var('no_urut');
                $record['is_aktif'] = $this->get_var('is_aktif');
                $record['is_jumlah'] = $this->get_var('is_jumlah');
                $record['parent_mmsid'] = ($record['is_jumlah'] == 't') ? $this->get_var('parent_mmsid') : NULL;

                if ($act == 'edit') {
                    $record['modify_id'] = $_SESSION['userdata']->pid;
                    $record['modify_time'] = 'NOW()';

                    $sql = "SELECT * FROM mutu_mst_skp WHERE mmsid = ".$mmsid;
                    $rs = $base->dbQuery($sql);
                    $newsql = $base->db->GetUpdateSQL($rs, $record);
                    $ok = $base->dbQuery($newsql);

                    $msg = "Edit";
                } elseif ($act == 'add') {
                    $record['create_id'] = $record['modify_id'] = $_SESSION['userdata']->pid;

                    $sql = "SELECT * FROM mutu_mst_skp WHERE 1 = 2";
                    $rs = $base->dbQuery($sql);
                    $newsql = $base->db->GetInsertSQL($rs, $record);
                    $ok = $base->dbQuery($newsql);

                    $msg = "Tambah";
                }

                if ($base->db->debug) {
                    $base->db->RollBackTrans();
                    die('DEBUG SYSTEM');
                }

                if ($ok) {
                    $base->db->CommitTrans();

                    if ($act == 'delete')
                        die('<script language="javascript">window.alert(\''.$msg.' Data Berhasil !!!\');window.location.replace(\'?mod=mutu&cmd=master_skp&'.MYSID.'\');</script>');
                    else
                        die('<script language="javascript">window.alert(\''.$msg.' Data Berhasil !!!\');window.close();window.opener.location.reload();</script>');
                } else {
                    $base->db->RollBackTrans();
                    die('<script language="javascript">window.alert(\'Gagal '.$msg.' Data !!!\');window.history.back();</script>');
                }
            }

            $sql = "SELECT * FROM mutu_mst_skp WHERE mmsid = ".$mmsid;
            $rs = $base->dbQuery($sql);

            if ($rs->EOF) {
                $nama_skp = $no_urut = '';
                $is_aktif = 't';
                $is_jumlah = 'f';
                $parent_mmsid = '';
            } else {
                $nama_skp = $rs->fields['nama_skp'];
                $no_urut = $rs->fields['no_urut'];
                $is_aktif = $rs->fields['is_aktif'];
                $is_jumlah = $rs->fields['is_jumlah'];
                $parent_mmsid = $rs->fields['parent_mmsid'];
            }

            $sqlp = "SELECT nama_skp, mmsid FROM mutu_mst_skp WHERE is_jumlah IS FALSE ORDER BY nama_skp";
            $rsp = $base->dbQuery($sqlp);

            $tpl->assign(array(
                'VACT'          => ($mmsid == 0) ? 'add' : 'edit',
                'VMMSID'        => $mmsid,
                'TITLE'         => ($mmsid == 0) ? $base->getLang('Tambah Master SKP') : $base->getLang('Edit Master SKP'),
                'NAMA'          => $base->getLang('Nama SKP'),
                'VNAMA'         => $nama_skp,
                'NO_URUT'       => $base->getLang('No. Urut'),
                'VNO_URUT'      => $no_urut,
                'STATUS'        => $base->getLang('Status Aktif'),
                'AKTIF'         => $base->getLang('Aktif'),
                'CHKAKTIF'      => ($is_aktif == 't') ? 'checked=checked' : '',
                'UNAKTIF'       => $base->getLang('Tidak Aktif'),
                'CHKUNAKTIF'    => ($is_aktif == 'f') ? 'checked=checked' : '',
                'IS_JML'        => $base->getLang('Is Jumlah'),
                'YA'            => $base->getLang('Ya'),
                'CHKYA'         => ($is_jumlah == 't') ? 'checked=checked' : '',
                'TDK'           => $base->getLang('Tidak'),
                'CHKTDK'        => ($is_jumlah == 'f') ? 'checked=checked' : '',
                'PARVAR'        => $base->getLang('Parent Variabel'),
                'CBPARVAR'      => $rsp->getMenu2('parent_mmsid', $parent_mmsid, true, false, 0, 'class="textbox" id="parent_mmsid"'),
                'VISJML'        => $is_jumlah,
                'SAVE'          => $base->getLang('Simpan'),
                'CLOSE'         => $base->getLang('Tutup'),
                'SID'           => MYSID,
            ));

            $this->tpl = $tpl;
        } /*}}}*/

        function sub_mutu_list_ppi_1 ($base) /*{{{*/
        {
            #if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

            $tpl = $base->_get_tpl('mutu_list_ppi_1.html');

            $is_excel = $this->get_var('is_excel');
            $is_print = $this->get_var('is_print');
            if ($is_excel=='yes') {
                header('content-type: application/vnd.ms-excel');
                header('Content-Disposition: attachment; filename=mutu_list_ppi_1.xls');
                $tpl = $base->_get_tpl('mutu_list_ppi_1_prn.html');

                // CSS. dadan 2006-08-31
                $filename   = $base->kcfg['basedir']."/images/style.css";
                $fd         = fopen ($filename, "r");
                $css        = fread ($fd, filesize ($filename));
                fclose ($fd);
                $tpl->assign('STYLE.CSS', $css);

                $tpl->defineDynamicBlock('XLSHIDE');
                $tpl->assign('XLSHIDE', '');
            } elseif ($is_print=='yes')
                $tpl = $base->_get_tpl('mutu_list_ppi_1_prn.html');

            $dp = New Dateparse;
            $tpl->defineDynamicBlock('row');
            $y = $this->get_var('y', date('Y'));
            $m = $this->get_var('m', date('m'));
            $d = $this->get_var('d', date('d'));
            $room_id = $this->get_var('room_id', 'BAYI');
            $bulan = ($m < 10) ? "0".@intval($m) : $m;
            $tgl = date('d-m-Y', strtotime($d.'-'.$m.'-'.$y));

            $sql = "SELECT * FROM mutu_list_ppi WHERE type = 1 AND is_show IS TRUE AND TO_CHAR(tanggal, 'MM-YYYY') = '$bulan-$y' AND room_id = '$room_id' ORDER BY mlpid";
            $rs = $base->dbQuery($sql);

            if ($rs->EOF)
                $tpl->assign('row', '<tr><td colspan="12" align="center">Data Tidak Ditemukan</td></tr>');

            $no = 1;
            while (!$rs->EOF) {
                $data_rec = unserialize($rs->fields['data']);
                $data = $data_rec['ppi_form_sh_1'];

                $tpl->assignDynamic('row', array(
                    'VNO'       => $no++,
                    'VMLPID'    => $rs->fields['mlpid'],
                    'VTG'       => $rs->fields['tanggal'],
                    'VROOM_ID'  => $rs->fields['room_id'],
                    'VRM'       => $this->get_medical_record_id($data['pid']),
                    'VNAMA'     => $data['nama_pasien'],
                    'VADDR'     => $data['alamat'],
                    'VROOM'     => $data['ruangan'],
                    'VDOC'      => $data['dokter'],
                    'VTGL_OP'   => $dp->dbtstamp2stringina(date('Y-m-d', strtotime($data['tgl_op']))),
                    'VKON1'     => $dp->dbtstamp2stringina(date('Y-m-d', strtotime($data['kon_1']))),
                    'VKON2'     => $dp->dbtstamp2stringina(date('Y-m-d', strtotime($data['kon_2']))),
                    'VKON3'     => $dp->dbtstamp2stringina(date('Y-m-d', strtotime($data['kon_3']))),
                    'VKON4'     => $dp->dbtstamp2stringina(date('Y-m-d', strtotime($data['kon_4']))),
                    'VJEN_OP'   => $data['jenis_op'],
                ));

                $tpl->parseConcatDynamic('row');
                $rs->MoveNext();
            }

            $this->_infors($base, $tpl);
            $tpl->assign(array(
                'TITLE'     => $base->getLang('SURVEILANS IDO'),
                'PERIODE'   => $base->getLang('Periode'),
                'CBBLN'     => '<select name="m" id="m">'.$dp->get_combo_option_month_long($m)."</select>",
                'VBLN'      => $this->_get_month($m),
                'CBTHN'     => '<select name="y" id="y">'.$dp->get_combo_option_year($y, 2016, date('Y')).'</select>',
                'VTHN'      => $y,
                'VTGL'      => $tgl,
                'ROOM'      => $base->getLang('Ruangan'),
                'CBROOM'    => $this->_get_room_name($base, $room_id, 'combo'),
                'VROOM'     => $this->_get_room_name($base, $room_id),
                'VROOMID'   => $room_id,
                'VIEW'      => $base->getLang('View'),
                'RM'        => $base->getLang('No. RM'),
                'NAMA'      => $base->getLang('Nama Pasien'),
                'ADDR'      => $base->getLang('Alamat Pasien'),
                'DOC'       => $base->getLang('Dokter'),
                'TGL_OP'    => $base->getLang('Tanggal OP'),
                'TGL'       => $base->getLang('Tanggal'),
                'JEN_OP'    => $base->getLang('Jenis Operasi'),
                'KON1'      => $base->getLang('Kontrol 1'),
                'KON2'      => $base->getLang('Kontrol 2'),
                'KON3'      => $base->getLang('Kontrol 3'),
                'KON4'      => $base->getLang('Kontrol 4'),
                'EDIT'      => $base->getLang('Edit'),
                'TAMBAH'    => $base->getLang('Tambah'),
                'SID'       => MYSID,
            ));

            $this->tpl = $tpl;
        } /*}}}*/

        function sub_mutu_list_ppi_1_add ($base) /*{{{*/
        {
            #if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

            $tpl = $base->_get_tpl('mutu_list_ppi_1_add.html');

            $dp = New Dateparse;
            $tpl->defineDynamicBlock('row');
            $room_id = $this->get_var('room_id', 'BAYI');
            $tgl = $this->get_var('tgl', date('d-m-Y'));
            $pid = $this->get_var('pid');
            $mlpid = $this->get_var('mlpid');
            $nama_pasien = $this->get_var('nama_pasien');
            $alamat = $this->get_var('alamat');
            $ruangan = $this->get_var('ruangan');
            $dokter = $this->get_var('dokter');
            $tgl_op = $this->get_var('tgl_op');
            $kon_1 = $this->get_var('kon_1');
            $kon_2 = $this->get_var('kon_2');
            $kon_3 = $this->get_var('kon_3');
            $kon_4 = $this->get_var('kon_4');
            $jenis_op = $this->get_var('jenis_op');
            $userid = $_SESSION['userdata']->pid;
            $act = $this->get_var('act');

            if ($act) {
                $base->db->BeginTrans();

                foreach ($pid as $k => $v) {
                    $colom = array(
                        'pid'           => $v,
                        'nama_pasien'   => $nama_pasien[$k],
                        'alamat'        => $alamat[$k],
                        'ruangan'       => $ruangan[$k],
                        'dokter'        => $dokter[$k],
                        'tgl_op'        => $tgl_op[$k],
                        'kon_1'         => $kon_1[$k],
                        'kon_2'         => $kon_2[$k],
                        'kon_3'         => $kon_3[$k],
                        'kon_4'         => $kon_4[$k],
                        'jenis_op'      => $jenis_op[$k],
                    );

                    $data_rec['ppi_form_sh_1'] = $colom;
                    $data = serialize($data_rec);

                    if ($mlpid[$k] <> 0)
                        $sqli[] = "UPDATE mutu_list_ppi SET is_show = 'f', mlpid_old = $mlpid[$k], modify_time = NOW(), modify_id = $userid WHERE mlpid = ".$mlpid[$k];

                    $sqli[] = "INSERT INTO mutu_list_ppi (type, room_id, tanggal, data, mlpid_old, create_id, modify_id)
                                VALUES (1, '$room_id', '$tgl', '$data', $mlpid[$k], $userid, $userid)";
                }

                $ret = $base->array_trans_execute($sqli, false);

                if ($base->db->debug) {
                    $base->db->RollBackTrans();
                    die('DEBUG SYSTEM');
                }

                if ($ret == '') {
                    $base->db->CommitTrans();
                    die('<script language="javascript">window.alert(\'Data Berhasil Diproses !!!\');window.close();window.opener.location.reload();</script>');
                } else {
                    $base->db->RollBackTrans();
                    die('<script language="javascript">window.alert(\'Data Gagal Diproses !!!\');window.history.back();</script>');
                }
            }

            $sql = "SELECT * FROM mutu_list_ppi WHERE type = 1 AND is_show IS TRUE AND mlpid = ".$mlpid;
            $rs = $base->dbQuery($sql);

            if (!$rs->EOF) {
                $data_rec = unserialize($rs->fields['data']);
                $data = $data_rec['ppi_form_sh_1'];
                $room_id = $rs->fields['room_id'];
                $tgl = $rs->fields['tanggal'];

                $tpl->assignDynamic('row', array(
                    'VMLPID'    => $rs->fields['mlpid'],
                    'VPID'      => $data['pid'],
                    'VRM'       => $this->get_medical_record_id($data['pid']),
                    'VNAMA'     => $data['nama_pasien'],
                    'VADDR'     => $data['alamat'],
                    'VROOM'     => $data['ruangan'],
                    'VDOC'      => $data['dokter'],
                    'VTGL_OP'   => date('d-m-Y', strtotime($data['tgl_op'])),
                    'VKON1'     => date('d-m-Y', strtotime($data['kon_1'])),
                    'VKON2'     => date('d-m-Y', strtotime($data['kon_2'])),
                    'VKON3'     => date('d-m-Y', strtotime($data['kon_3'])),
                    'VKON4'     => date('d-m-Y', strtotime($data['kon_4'])),
                    'VJEN_OP'   => $data['jenis_op'],
                ));

                $tpl->parseConcatDynamic('row');
            } else
                $tpl->assign('row', '');

            $tpl->assign(array(
                'TITLE'     => $base->getLang('LIHAT SURVEILANS IDO'),
                'ROOM'      => $base->getLang('Ruangan'),
                'VROOM'     => $this->_get_room_name($base, $room_id),
                'VROOMID'   => $room_id,
                'TGL'       => $base->getLang('Tanggal'),
                'VTGL'      => date('d-m-Y', strtotime($tgl)),
                'CARPAS'    => $base->getLang('Cari Pasien'),
                'SUBTITLE'  => $base->getLang('List Pasien'),
                'RM'        => $base->getLang('No. RM'),
                'NAMA'      => $base->getLang('Nama Pasien'),
                'ADDR'      => $base->getLang('Alamat Pasien'),
                'DOC'       => $base->getLang('Dokter'),
                'TGL_OP'    => $base->getLang('Tanggal OP'),
                'TGL'       => $base->getLang('Tanggal'),
                'JEN_OP'    => $base->getLang('Jenis Operasi'),
                'KON1'      => $base->getLang('Kontrol 1'),
                'KON2'      => $base->getLang('Kontrol 2'),
                'KON3'      => $base->getLang('Kontrol 3'),
                'KON4'      => $base->getLang('Kontrol 4'),
                'SAVE'      => $base->getLang('Simpan'),
                'CLOSE'     => $base->getLang('Tutup'),
                'SID'       => MYSID,
            ));

            $this->tpl = $tpl;
        } /*}}}*/

        function sub_mutu_list_ppi_sido ($base) /*{{{*/
        {
            #if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

            $tpl = $base->_get_tpl('mutu_list_ppi_sido.html');

            $is_excel = $this->get_var('is_excel');
            $is_print = $this->get_var('is_print');
            if ($is_excel=='yes') {
                header('content-type: application/vnd.ms-excel');
                header('Content-Disposition: attachment; filename=mutu_list_ppi_sido.xls');
                $tpl = $base->_get_tpl('mutu_list_ppi_sido_prn.html');

                // CSS. dadan 2006-08-31
                $filename   = $base->kcfg['basedir']."/images/style.css";
                $fd         = fopen ($filename, "r");
                $css        = fread ($fd, filesize ($filename));
                fclose ($fd);
                $tpl->assign('STYLE.CSS', $css);

                $tpl->defineDynamicBlock('XLSHIDE');
                $tpl->assign('XLSHIDE', '');
            } elseif ($is_print=='yes')
                $tpl = $base->_get_tpl('mutu_list_ppi_sido_prn.html');

            $dp = New Dateparse;
            $tpl->defineDynamicBlock('row');
            $y = $this->get_var('y', date('Y'));
            $m = $this->get_var('m', date('m'));
	    $tgl1 = $this->get_var('tgl1', date('d-m-Y'));
            $tgl2 = $this->get_var('tgl2', date('d-m-Y'));
            $room_id = $this->get_var('room_id', 'RAWAT JALAN');
            $bulan = ($m < 10) ? "0".@intval($m) : $m;

            $sql = "SELECT a.mlpid, a.room_id, a.tanggal, a.data AS data_header, b.data AS data_detail
                    FROM mutu_list_ppi a
                    LEFT JOIN mutu_list_ppi_d b ON (a.mlpid = b.mlpid AND COALESCE(b.is_show, 't') IS TRUE)
                    WHERE a.type = 2 AND a.is_show IS TRUE --AND TO_CHAR(a.tanggal, 'MM-YYYY') = '$bulan-$y'
			AND DATE(a.tanggal) BETWEEN '$tgl1' AND '$tgl2' AND a.room_id = '$room_id'
                    ORDER BY a.mlpid";
            $rs = $base->dbQuery($sql);

            if ($rs->EOF)
                $tpl->assign('row', '<tr><td colspan="19" align="center">Data Tidak Ditemukan</td></tr>');

            $no = 1;
            $mlpid = '';
            while (!$rs->EOF) {
                // Data Utama
                $data_rec = unserialize($rs->fields['data_header']);
                $data = $data_rec['ppi_sido'];

                // Data Detail
                $data_rec = unserialize($rs->fields['data_detail']);
                $data2 = $data_rec['ppi_sido_d'];

                if ($mlpid != $rs->fields['mlpid']) {
                    $nomer = $no++;
                    $mlpid = $rs->fields['mlpid'];
                    $tgl = $dp->dbtstamp2stringina($rs->fields['tanggal']);
                    $norm = $this->get_medical_record_id($data['pid']);
                    $nama = $data['nama_pasien'];

                    $umur = str_replace('years', 'Tahun', str_replace('mons', 'Bulan', str_replace('days', 'Hari', $data['umur'])));
                    $umur = str_replace('year', 'Tahun', str_replace('mon', 'Bulan', str_replace('day', 'Hari', $umur)));
                    $sex = $data['sex'];
                    $alamat = $data['alamat'];
                    $dokter = $this->_get_doctor_name($base, @intval($data['dokter']));
                    #$room = $this->_get_room_name($base, $data['room_id']);
		    $room = $rs->fields['room_id'];
                    $lama_rawat = $data['lama_rawat'];
                    $diagnosa = $data['diagnosa'];
                    $jenis_op = $data['jenis_op'];

                    $tgl_op = date('Y-m-d', strtotime($data['tgl_op']));
                    $tgl_op = $dp->dbtstamp2stringina($tgl_op);
                    $fungsi = '<input type="button" name="edit[]" id="edit[]" value="'.$base->getLang('Edit').'" onclick="viewData(\''.$mlpid.'\');" />';
                } else
                    $nomer = $tgl = $norm = $nama = $umur = $sex = $alamat = $dokter = $room = $alamat = $lama_rawat = $diagnosa = $jenis_op = $tgl_op = $fungsi = '';

                $tpl->assignDynamic('row', array(
                    'VNO'       => $nomer,
                    'VTGL'      => $tgl,
                    'VRM'       => $norm,
                    'VNAMA'     => $nama,
                    'VUMUR'     => $umur,
                    'VSEX'      => $sex,
                    'VADDR'     => $alamat,
                    'VDOC'      => $dokter,
                    'VROOM'     => $room,
                    'VLAMA'     => $lama_rawat,
                    'VDIAG'     => $diagnosa,
                    'VJEN_OP'   => $jenis_op,
                    'VTGL_OP'   => $tgl_op,
                    'VTGL_KON1' => ($data2['tgl_kontrol1']) ? $dp->dbtstamp2stringina(date('Y-m-d', strtotime($data2['tgl_kontrol1']))) : '-',
                    'VTGL_KON2' => ($data2['tgl_kontrol2']) ? $dp->dbtstamp2stringina(date('Y-m-d', strtotime($data2['tgl_kontrol2']))) : '-',
                    'VTGL_KON3' => ($data2['tgl_kontrol3']) ? $dp->dbtstamp2stringina(date('Y-m-d', strtotime($data2['tgl_kontrol3']))) : '-',
                    'VTGL_KON4' => ($data2['tgl_kontrol4']) ? $dp->dbtstamp2stringina(date('Y-m-d', strtotime($data2['tgl_kontrol4']))) : '-',
                    'VKET_KTRL1' => ($data2['ket_ktrl1'] !='') ? "<br>(Ket : " .$data2['ket_ktrl1'] . ")" : '',
                    'VKET_KTRL2' => ($data2['ket_ktrl2'] !='') ? "<br>(Ket : " .$data2['ket_ktrl2'] . ")" : '',
                    'VKET_KTRL3' => ($data2['ket_ktrl3'] !='') ? "<br>(Ket : " .$data2['ket_ktrl3'] . ")" : '',
                    'VKET_KTRL4' => ($data2['ket_ktrl4'] !='') ? "<br>(Ket : " .$data2['ket_ktrl4'] . ")" : '',
                    'VPEN_PEN'  => $data2['penyakit_penyerta'],
                    'VNUT'      => $data2['nutrisi'],
                    'VGANBAL'   => $data2['ganti_balut'],
                    'VFUNGSI'   => $fungsi,
                ));

                $mlpid = $rs->fields['mlpid'];

                $tpl->parseConcatDynamic('row');
                $rs->MoveNext();
            }

            $this->_infors($base, $tpl);
            $tpl->assign(array(
                'TITLE'     => $base->getLang('Survelans Infeksi Daerah Operasi'),
                'PERIODE'   => $base->getLang('Periode'),
                'CBBLN'     => '<select name="m" id="m">'.$dp->get_combo_option_month_long($m)."</select>",
                'VBLN'      => $this->_get_month($m),
                'CBTHN'     => '<select name="y" id="y">'.$dp->get_combo_option_year($y, 2016, date('Y')).'</select>',
                'VTHN'      => $y,
                //'VTGL'      => $tgl,
		'VTG1'      => $dp->dbtstamp2stringina(date('Y-m-d', strtotime($tgl1))),
                'VTGL1'     => $tgl1,
                'VTG2'      => $dp->dbtstamp2stringina(date('Y-m-d', strtotime($tgl2))),
                'VTGL2'     => $tgl2,
                'ROOM'      => $base->getLang('Ruangan'),
                'CBROOM'    => $this->_get_room_name($base, $room_id, 'combo', 'rajal'),
                'VROOM'     => $this->_get_room_name($base, $room_id),
                'VIEW'      => $base->getLang('View'),
                'RM'        => $base->getLang('No. RM'),
                'TGL'       => $base->getLang('Tanggal'),
                'NAMA'      => $base->getLang('Nama Pasien'),
                'UMUR'      => $base->getLang('Umur Pasien'),
                'SEX'       => $base->getLang('Jenis Kelamin'),
                'ADDR'      => $base->getLang('Alamat Pasien'),
                'DOC'       => $base->getLang('Dokter'),
                'LAMA'      => $base->getLang('Lama Rawat'),
                'DIAG'      => $base->getLang('Diagnosa'),
                'JEN_OP'    => $base->getLang('Jenis Operasi'),
                'TGL_OP'    => $base->getLang('Tanggal OP'),
                'TGL_KON1'  => $base->getLang('Tanggal Kontrol 1'),
                'TGL_KON2'  => $base->getLang('Tanggal Kontrol 2'),
                'TGL_KON3'  => $base->getLang('Tanggal Kontrol 3'),
                'TGL_KON4'  => $base->getLang('Tanggal Kontrol 4'),
                'PEN_PEN'   => $base->getLang('Penyakit Penyerta'),
                'NUT'       => $base->getLang('Nutrisi (Pantangan)'),
                //'GANBAL'    => $base->getLang('Ganti Balut (Sebelumnya)'),
                'GANBAL'    => $base->getLang('Ganti Verban'),
                'TAMBAH'    => $base->getLang('Tambah'),
                'SID'       => MYSID,
            ));

            $this->tpl = $tpl;
        } /*}}}*/

        function sub_mutu_list_ppi_sido_add ($base) /*{{{*/
        {
            #if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

            $tpl = $base->_get_tpl('mutu_list_ppi_sido_add.html');

            $dp = New Dateparse;
            $tpl->defineDynamicBlock('row');
            $mlpid = @intval($this->get_var('mlpid'));
            $tanggal = $this->get_var('tgl', date('d-m-Y'));
            $userid = $_SESSION['userdata']->pid;
            $act = $this->get_var('act');

            if ($act) {
		// if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;
                $base->db->BeginTrans();

                $norm = $this->get_var('norm');
                $nama_pasien = $this->get_var('nama_pasien');
                $umur = $this->get_var('umur');
                $sex = $this->get_var('sex');
                $alamat = $this->get_var('alamat');
                $dokter = $this->get_var('dokter');
                $room_id = $this->get_var('room_id');
                $lama_rawat = $this->get_var('lama_rawat');
                $diagnosa = $this->get_var('diagnosa');
                $jenis_op = $this->get_var('jenis_op');
                $tgl_op = $this->get_var('tgl_op');
                $orrid = $this->get_var('orrid');
                $room_op = $this->get_var('room_op_h');
                $mlpdid = $this->get_var('mlpdid');
                $tgl_kon1 = $this->get_var('tgl_kon1');
                $tgl_kon2 = $this->get_var('tgl_kon2');
                $tgl_kon3 = $this->get_var('tgl_kon3');
                $tgl_kon4 = $this->get_var('tgl_kon4');
                $pen_pen = $this->get_var('pen_pen');
                $nutrisi = $this->get_var('nutrisi');
                $gan_bul = $this->get_var('gan_bul');
                $ket_ktrl1 = $this->get_var('ket_ktrl1');
                $ket_ktrl2 = $this->get_var('ket_ktrl2');
                $ket_ktrl3 = $this->get_var('ket_ktrl3');
                $ket_ktrl4 = $this->get_var('ket_ktrl4');

                $colom = array(
                    'pid'           => $norm,
                    'nama_pasien'   => $nama_pasien,
                    'umur'          => $umur,
                    'sex'           => $sex,
                    'alamat'        => $alamat,
                    'dokter'        => $dokter,
                    'room_id'       => $room_id,
                    'lama_rawat'    => $lama_rawat,
                    'diagnosa'      => $diagnosa,
                    'jenis_op'      => $jenis_op,
                    'tgl_op'        => $tgl_op,
                    'orrid'        	=> $orrid,
                    'room_op'       => $room_op,
                );

                $data_rec['ppi_sido'] = $colom;
                $data = serialize($data_rec);

                if ($mlpid <> 0) {
                    $sqli[] = "UPDATE mutu_list_ppi SET is_show = 'f', modify_time = NOW(), modify_id = $userid WHERE mlpid = ".$mlpid;
                    $sqli[] = "UPDATE mutu_list_ppi_d SET is_show = 'f' WHERE mlpid = ".$mlpid;
                }

		$orrid = ($orrid!='') ? $orrid : 'NULL';
                $sqli[] = "INSERT INTO mutu_list_ppi (type, room_id, orrid, tanggal, data, mlpid_old, create_id, modify_id)
                            VALUES (2, '$room_id', $orrid, '$tanggal', '$data', $mlpid, $userid, $userid)";

                if (is_array($nutrisi)) {
                    foreach ($nutrisi as $k => $v) {
			$vket_ktrl1 = (is_array($ket_ktrl1[$k])) ? implode(",",$ket_ktrl1[$k]) : '';
			$vket_ktrl2 = (is_array($ket_ktrl2[$k])) ? implode(",",$ket_ktrl2[$k]) : '';
			$vket_ktrl3 = (is_array($ket_ktrl3[$k])) ? implode(",",$ket_ktrl3[$k]) : '';
			$vket_ktrl4 = (is_array($ket_ktrl4[$k])) ? implode(",",$ket_ktrl4[$k]) : '';

                        $colom = array(
                            'tgl_kontrol1'      => $tgl_kon1[$k],
                            'tgl_kontrol2'      => $tgl_kon2[$k],
                            'tgl_kontrol3'      => $tgl_kon3[$k],
                            'tgl_kontrol4'      => $tgl_kon4[$k],
                            'penyakit_penyerta' => $pen_pen[$k],
                            'nutrisi'           => $v,
                            'ganti_balut'       => $gan_bul[$k],
			    'ket_ktrl1'		=> $vket_ktrl1,
			    'ket_ktrl2'		=> $vket_ktrl2,
			    'ket_ktrl3'		=> $vket_ktrl3,
			    'ket_ktrl4'		=> $vket_ktrl4,
			    'arr_ket_ktrl1'	=> ($ket_ktrl1[$k]) ? $ket_ktrl1[$k] : '',
			    'arr_ket_ktrl2'	=> ($ket_ktrl2[$k]) ? $ket_ktrl2[$k] : '',
			    'arr_ket_ktrl3'	=> ($ket_ktrl3[$k]) ? $ket_ktrl3[$k] : '',	
			    'arr_ket_ktrl4'	=> ($ket_ktrl4[$k]) ? $ket_ktrl4[$k] : '',
                        );

                        $data_rec2['ppi_sido_d'] = $colom;
                        $data = serialize($data_rec2);

                        $sqli[] = "INSERT INTO mutu_list_ppi_d (mlpid, data, mlpdid_old)
                                    VALUES (CURRVAL('mutu_list_ppi_mlpid_seq'), '$data', $mlpdid[$k])";
                    }
                }

                $ret = $base->array_trans_execute($sqli, false);

                if ($base->db->debug) {
                    $base->db->RollBackTrans();
                    die('DEBUG SYSTEM');
                }

                if ($ret == '') {
                    $base->db->CommitTrans();
                    die('<script language="javascript">window.alert(\'Data Berhasil Diproses !!!\');window.close();window.opener.location.reload();</script>');
                } else {
                    $base->db->RollBackTrans();
                    die('<script language="javascript">window.alert(\'Data Gagal Diproses !!!\');window.history.back();</script>');
                }
            }

            $sql = "SELECT a.mlpid, a.room_id, a.tanggal, a.data AS data_header, b.mlpdid, b.data AS data_detail
                    FROM mutu_list_ppi a
                    LEFT JOIN mutu_list_ppi_d b ON (a.mlpid = b.mlpid)
                    WHERE a.type = 2 AND a.is_show IS TRUE AND a.mlpid = ".$mlpid;
            $rs = $base->dbQuery($sql);

            if ($rs->EOF)
                $tpl->assign('row', '');

            while (!$rs->EOF) {
                // Data Utama
                $data_rec = unserialize($rs->fields['data_header']);
                $data = $data_rec['ppi_sido'];

                $mlpid = $rs->fields['mlpid'];
                $pid = $data['pid'];
                $norm = $this->get_medical_record_id($data['pid']);
                $nama_pasien = $data['nama_pasien'];
                $umur = $data['umur'];
                $sex = $data['sex'];
                $alamat = $data['alamat'];
                $dokter = $this->_get_doctor_name($base, @intval($data['dokter']));
                $docid = @intval($data['dokter']);
                $room = $this->_get_room_name($base, $data['room_id']);
                $room_id = $data['room_id'];
                $lama_rawat = $data['lama_rawat'];
                $diagnosa = $data['diagnosa'];
                $jenis_op = $data['jenis_op'];
                $tgl_op = $data['tgl_op'];
                $orrid = $data['orrid'];
                $room_op = $data['room_op'];
		$tanggal = date('d-m-Y', strtotime($rs->fields['tanggal']));

                if ($rs->fields['mlpdid'] == '')
                    $tpl->assign('row', '');
                else {
                    // Data Detail
                    $data_rec = unserialize($rs->fields['data_detail']);
                    $data2 = $data_rec['ppi_sido_d'];
										
		    //B:detail keterangan kontrol
		    for($i=1;$i<=5;$i++) {											
			$arr_ket_ktrl1[$i] = ($data2['arr_ket_ktrl1'][$i] != '') ? "checked" : "";
			$arr_ket_ktrl2[$i] = ($data2['arr_ket_ktrl2'][$i] != '') ? "checked" : "";
			$arr_ket_ktrl3[$i] = ($data2['arr_ket_ktrl3'][$i] != '') ? "checked" : "";
			$arr_ket_ktrl4[$i] = ($data2['arr_ket_ktrl4'][$i] != '') ? "checked" : "";
		    }
										
		    $jsn_ket_ktrl1 = json_encode($arr_ket_ktrl1);
		    $jsn_ket_ktrl2 = json_encode($arr_ket_ktrl2);
		    $jsn_ket_ktrl3 = json_encode($arr_ket_ktrl3);
		    $jsn_ket_ktrl4 = json_encode($arr_ket_ktrl4);
		    //E:detail keterangan kontrol

                    $tpl->assignDynamic('row', array(
                        'VMLPDID'   => $rs->fields['mlpdid'],
                        'VTGL_KON1' => $data2['tgl_kontrol1'],
                        'VTGL_KON2' => $data2['tgl_kontrol2'],
                        'VTGL_KON3' => $data2['tgl_kontrol3'],
                        'VTGL_KON4' => $data2['tgl_kontrol4'],
                        'VPEN_PEN'  => $data2['penyakit_penyerta'],
                        'VNUTRISI'  => $data2['nutrisi'],
                        'VGAN_BUL'  => $data2['ganti_balut'],
                        'VKET_KTRL1'  => $jsn_ket_ktrl1,
                        'VKET_KTRL2'  => $jsn_ket_ktrl2,
                        'VKET_KTRL3'  => $jsn_ket_ktrl3,
                        'VKET_KTRL4'  => $jsn_ket_ktrl4,
                    ));

                    $tpl->parseConcatDynamic('row');
                }

                $rs->MoveNext();
            }

            $tpl->assign(array(
                'TITLE'     => $base->getLang('LIHAT SURVEILANS INFEKSI DAERAH OPERASI'),
                'CARPAS'    => $base->getLang('Cari Pasien'),
                'VDISP'     => ($mlpid == 0) ? '' : 'style="display: none";',
                'RM'        => $base->getLang('No. RM'),
                'VMLPID'    => $mlpid,
                'VPID'      => $pid,
                'VRM'       => $norm,
                'NAMA'      => $base->getLang('Nama Pasien'),
                'VNAMA'     => $nama_pasien,
                'UMUR'      => $base->getLang('Umur Pasien'),
                'VUMUR'     => $umur,
                'SEX'       => $base->getLang('Jenis Kelamin'),
                'VSEX'      => $sex,
                'ADDR'      => $base->getLang('Alamat Pasien'),
                'VADDR'     => $alamat,
                'DOC'       => $base->getLang('Dokter'),
                'VDOCID'    => $docid,
                'VDOKTER'   => $dokter,
                'ROOM'      => $base->getLang('Ruangan'),
                'VROOM'     => $room,
                'VROOM_ID'  => $room_id,
                'LAMA'      => $base->getLang('Lama Rawat'),
                'VLAMA'     => $lama_rawat,
                'DIAG'      => $base->getLang('Diagnosa'),
                'VDIAG'     => $diagnosa,
                'JEN_OP'    => $base->getLang('Jenis Operasi'),
                'VJEN_OP'   => $jenis_op,
                'TGL_OP'    => $base->getLang('Tanggal OP'),
                'VTGL_OP'   => $tgl_op,
                'TGL'       => $base->getLang('Tanggal'),
                'VTGL'      => $tanggal,
                'VORRID'    => $orrid,
                'VROOM_OP'  => $room_op,
                'TGL_KON1'   => $base->getLang('Tanggal Kontrol1'),
                'TGL_KON2'   => $base->getLang('Tanggal Kontrol2'),
                'TGL_KON3'   => $base->getLang('Tanggal Kontrol3'),
                'TGL_KON4'   => $base->getLang('Tanggal Kontrol4'),
                'PEN_PEN'   => $base->getLang('Penyakit Penyerta'),
                'NUT'       => $base->getLang('Nutrisi (Pantangan)'),
                //'GANBAL'    => $base->getLang('Ganti Balut (Sebelumnya)'),
                'GANBAL'    => $base->getLang('Ganti Verban'),
                'ADD'       => $base->getLang('Tambah Baris'),
                'SAVE'      => $base->getLang('Simpan'),
                'CLOSE'     => $base->getLang('Tutup'),
                'SID'       => MYSID,
            ));

            $this->tpl = $tpl;
        } /*}}}*/

        function sub_mutu_list_ppi_sh ($base) /*{{{*/
        {
            #if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

            $tpl = $base->_get_tpl('mutu_list_ppi_sh.html');

            $is_excel = $this->get_var('is_excel');
            $is_print = $this->get_var('is_print');
            if ($is_excel=='yes') {
                header('content-type: application/vnd.ms-excel');
                header('Content-Disposition: attachment; filename=mutu_list_ppi_sh.xls');
                $tpl = $base->_get_tpl('mutu_list_ppi_sh_prn.html');

                // CSS. dadan 2006-08-31
                $filename   = $base->kcfg['basedir']."/images/style.css";
                $fd         = fopen ($filename, "r");
                $css        = fread ($fd, filesize ($filename));
                fclose ($fd);
                $tpl->assign('STYLE.CSS', $css);

                $tpl->defineDynamicBlock('XLSHIDE');
                $tpl->assign('XLSHIDE', '');
            } elseif ($is_print=='yes')
                $tpl = $base->_get_tpl('mutu_list_ppi_sh_prn.html');

            $dp = New Dateparse;
            $tpl->defineDynamicBlock('row');
            $y = $this->get_var('y', date('Y'));
            $m = $this->get_var('m', date('m'));
            $room_id = $this->get_var('room_id', 'ICU');
            $bulan = ($m < 10) ? "0".@intval($m) : $m;

            // Query Header
            $sql = "SELECT b.mmpid, b.nama_ppi, COUNT(a.mmpid) AS col, 0 AS row, b.is_header FROM mutu_mst_ppi a, mutu_mst_ppi b WHERE b.mmpid = a.parent_mmpid GROUP BY b.mmpid, b.nama_ppi, b.is_header
                    UNION
                    SELECT mmpid, nama_ppi, 0 AS col, 2 AS row, is_header FROM mutu_mst_ppi WHERE mmpid = 3
                    UNION
                    SELECT mmpid, nama_ppi, 0 AS col, 0 AS row, is_header FROM mutu_mst_ppi WHERE is_header IS FALSE ORDER BY mmpid";
            $rs = $base->dbQuery($sql);

            while (!$rs->EOF) {
                if ($rs->fields['is_header'] == 't') {
                    if ($rs->fields['row'] <> 0)
                        $header .= '<th colspan="2">'.$base->getLang('Keterangan').'</th>
                                    <th rowspan="'.$rs->fields['row'].'">'.$base->getLang('Diagnosa').'</th>
                                    <th rowspan="'.$rs->fields['row'].'">'.$rs->fields['nama_ppi'].'</th>';
                    else
                        $header .= '<th colspan="'.$rs->fields['col'].'">'.$rs->fields['nama_ppi'].'</th>';
                } else {
                    $header2 .= '<th>'.$rs->fields['nama_ppi'].'</th>';
                    $subheader[$rs->fields['mmpid']] = strtolower($rs->fields['nama_ppi']);

                    if ($rs->fields['mmpid'] == 13) {
                        $header2 .= '<th>'.$base->getLang('AB').'</th>';
                        $header2 .= '<th>'.$base->getLang('Hasil Kultur').'</th>';
                    }
                }

                $rs->MoveNext();
            }

            $addSQL = '';
            if ($room_id)
                $addSQL .= "AND a.room_id = '$room_id'";

            $sql = "SELECT aa.room_id, aa.tgl, aa.data, SUM(aa.ivl) AS ivl, SUM(aa.cvl) AS cvl, SUM(aa.uc) AS uc, SUM(aa.vent) AS vent, SUM(aa.iadp) AS iadp, 
                        SUM(aa.isk) AS isk, SUM(aa.vap) AS vap, SUM(aa.pleb) AS pleb, SUM(aa.hap) AS hap, SUM(aa.dekub) AS dekub, SUM(aa.iber) AS iber
                    FROM (SELECT a.room_id, DATE_PART('day', a.tanggal) AS tgl, a.data, (CASE WHEN b.mmpid = 4 THEN b.mmpid ELSE 0 END) AS ivl,
                            (CASE WHEN b.mmpid = 5 THEN b.mmpid ELSE 0 END) AS cvl, (CASE WHEN b.mmpid = 6 THEN b.mmpid ELSE 0 END) AS uc,
                            (CASE WHEN b.mmpid = 7 THEN b.mmpid ELSE 0 END) AS vent, (CASE WHEN b.mmpid = 8 THEN b.mmpid ELSE 0 END) AS iadp,
                            (CASE WHEN b.mmpid = 9 THEN b.mmpid ELSE 0 END) AS isk, (CASE WHEN b.mmpid = 10 THEN b.mmpid ELSE 0 END) AS vap,
                            (CASE WHEN b.mmpid = 11 THEN b.mmpid ELSE 0 END) AS pleb, (CASE WHEN b.mmpid = 12 THEN b.mmpid ELSE 0 END) AS hap,
                            (CASE WHEN b.mmpid = 13 THEN b.mmpid ELSE 0 END) AS dekub, (CASE WHEN b.mmpid = 3 THEN b.mmpid ELSE 0 END) AS iber
                        FROM mutu_list_ppi a
                        LEFT JOIN mutu_list_ppi_d b ON (a.mlpid = b.mlpid)
                        WHERE a.type = 3 AND a.is_show IS TRUE AND TO_CHAR(a.tanggal, 'MM-YYYY') = '$bulan-$y' $addSQL) aa
                    GROUP BY aa.room_id, aa.tgl, aa.data
                    ORDER BY aa.tgl";
            $rs = $base->dbQuery($sql);

            if ($rs->EOF)
                $record = array();

            $total_pasien = 0;
            while (!$rs->EOF) {
                $data_rec = unserialize($rs->fields['data']);
                $data = $data_rec['ppi_sh'];

                $ivl = ($rs->fields['ivl'] == '4') ? '<img src="images/ceklist.gif" />' : '';
                $cvl = ($rs->fields['cvl'] == '5') ? '<img src="images/ceklist.gif" />' : '';
                $uc = ($rs->fields['uc'] == '6') ? '<img src="images/ceklist.gif" />' : '';
                $vent = ($rs->fields['vent'] == '7') ? '<img src="images/ceklist.gif" />' : '';
                $iadp = ($rs->fields['iadp'] == '8') ? '<img src="images/ceklist.gif" />' : '';
                $isk = ($rs->fields['isk'] == '9') ? '<img src="images/ceklist.gif" />' : '';
                $vap = ($rs->fields['vap'] == '10') ? '<img src="images/ceklist.gif" />' : '';
                $pleb = ($rs->fields['pleb'] == '11') ? '<img src="images/ceklist.gif" />' : '';
                $hap = ($rs->fields['hap'] == '12') ? '<img src="images/ceklist.gif" />' : '';
                $dekub = ($rs->fields['dekub'] == '13') ? '<img src="images/ceklist.gif" />' : '';
                $iber = ($rs->fields['iber'] == '3') ? '<img src="images/ceklist.gif" />' : '';

                $total_pasien += 1;
                if ($rs->fields['ivl'] == '4')
                    $record2[$rs->fields['ivl']] += 1;

                if ($rs->fields['cvl'] == '5')
                    $record2[$rs->fields['cvl']] += 1;

                if ($rs->fields['uc'] == '6')
                    $record2[$rs->fields['uc']] += 1;

                if ($rs->fields['vent'] == '7')
                    $record2[$rs->fields['vent']] += 1;

                if ($rs->fields['iadp'] == '8')
                    $record2[$rs->fields['iadp']] += 1;

                if ($rs->fields['isk'] == '9')
                    $record2[$rs->fields['isk']] += 1;

                if ($rs->fields['vap'] == '10')
                    $record2[$rs->fields['vap']] += 1;

                if ($rs->fields['pleb'] == '11')
                    $record2[$rs->fields['pleb']] += 1;

                if ($rs->fields['hap'] == '12')
                    $record2[$rs->fields['hap']] += 1;

                if ($rs->fields['dekub'] == '13')
                    $record2[$rs->fields['dekub']] += 1;

                if ($rs->fields['iber'] == '3')
                    $record2[$rs->fields['iber']] += 1;

                $record[$rs->fields['tgl']] .= '<tr>
                                        <td align="center">&nbsp;</td>
                                        <td align="center">'.$this->get_medical_record_id($data['pid']).'</td>
                                        <td>'.$data['nama_pasien'].'</td>
                                        <td align="center">'.$ivl.'</td>
                                        <td align="center">'.$cvl.'</td>
                                        <td align="center">'.$uc.'</td>
                                        <td align="center">'.$vent.'</td>
                                        <td align="center">'.$iadp.'</td>
                                        <td align="center">'.$isk.'</td>
                                        <td align="center">'.$vap.'</td>
                                        <td align="center">'.$pleb.'</td>
                                        <td align="center">'.$hap.'</td>
                                        <td align="center">'.$dekub.'</td>
                                        <td>'.$data['Keterangan_ab'].'</td>
                                        <td>'.$data['hasil_kultur'].'</td>
                                        <td>'.$data['diagnosa'].'</td>
                                        <td align="center">'.$iber.'</td>
                                    </tr>';

                $rs->MoveNext();
            }

            $day = @intval(date('t', strtotime("01-".$m."-".$y)));  
            for ($i = 1; $i <= $day; $i++) {
                $d = ($i < 10) ? "0".$i : $i;
                $tgl = $y.'-'.$m.'-'.$d;
                $tgl = ($is_excel=='yes' || $is_print=='yes') ? $dp->dbtstamp2stringina($tgl) : '<a href="#" onclick="viewData(\''.$room_id.'\', \''.$tgl.'\')" title="Lihat Data">'.$dp->dbtstamp2stringina($tgl).'</a>';

                $tr_tgl = '<tr><td colspan="17"><b style="margin-left: 30px;">'.$tgl.'</b></td></tr>';
                if ($record[$i])
                    $tr_tgl .= $record[$i];

                $tpl->assignDynamic('row', array(
                    'TR_TGL'    => $tr_tgl,
                ));

                $tpl->parseConcatDynamic('row');
            }

            $tr_sub = '<tr><td align="right" colspan="3"><b style="margin-left: 30px;">'.$base->getLang('SUBTOTAL').'</b></td>';
            foreach ($subheader as $k => $v) {
                $totalsub = ($record2[$k]) ? $record2[$k] : 0;
                $tr_sub .= '<td align="center">'.$totalsub.'</td>';
            }

            $totaltb = ($record2['3']) ? $record2['3'] : 0;
            $tr_sub .= '<td align="center" colspan="3">&nbsp;</td>
                        <td align="center">'.$totaltb.'</td>
                        </tr>';

            $this->_infors($base, $tpl);
            $tr_total = '<tr><td colspan="17"><b style="margin-left: 30px;">TOTAL PASIEN : '.$total_pasien.'</b></td></tr>';
            $tpl->assign(array(
                'TITLE'     => $base->getLang('Survelans Harian ICU Dan NICU'),
                'PERIODE'   => $base->getLang('Periode'),
                'CBBLN'     => '<select name="m" id="m">'.$dp->get_combo_option_month_long_ina($m)."</select>",
                'VBLN'      => $this->_get_month($m),
                'CBTHN'     => '<select name="y" id="y">'.$dp->get_combo_option_year($y, 2016, date('Y')).'</select>',
                'VTHN'      => $y,
                'ROOM'      => $base->getLang('Ruangan'),
                'CBROOM'    => $this->_get_room_name($base, $room_id, 'combo', 'icu_picu'),
                'VROOM'     => $this->_get_room_name($base, $room_id),
                'VIEW'      => $base->getLang('View'),
                'TGL'       => $base->getLang('Tanggal'),
                'RM'        => $base->getLang('No. RM'),
                'NAMA'      => $base->getLang('Nama Pasien'),
                'HEAD'      => $header,
                'HEAD2'     => $header2,
                'TR_TOT'    => $tr_total,
                'TR_SUB'    => $tr_sub,
                'SID'       => MYSID,
            ));

            $this->tpl = $tpl;
        } /*}}}*/

        function sub_mutu_list_ppi_sh_add ($base) /*{{{*/
        {
            //if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

            $tpl = $base->_get_tpl('mutu_list_ppi_sh_add.html');

            $dp = New Dateparse;
            $tpl->defineDynamicBlock('row');
            $room_id = $this->get_var('room_id', 'ICU');
            $tanggal = $this->get_var('tgl', date('Y-m-d'));
            $pid = $this->get_var('pid');
            $nama_pasien = $this->get_var('nama_pasien');
            $jak_ivl = $this->get_var('jak_ivl',array());
            $jak_cvl = $this->get_var('jak_cvl',array());
            $jak_uc = $this->get_var('jak_uc',array());
            $jak_vent = $this->get_var('jak_vent',array());
            $ki_iadp = $this->get_var('ki_iadp',array());
            $ki_isk = $this->get_var('ki_isk',array());
            $ki_vap = $this->get_var('ki_vap',array());
            $ki_pleb = $this->get_var('ki_pleb',array());
            $ki_hap = $this->get_var('ki_hap',array());
            $ki_dekub = $this->get_var('ki_dekub',array());
            $ket_ab = $this->get_var('ket_ab',array());
            $hasil_kultur = $this->get_var('hasil_kultur',array());
            $diagnosa = $this->get_var('diagnosa',array());
            $tibar = $this->get_var('tibar',array());
            $mlpid_hapus = $this->get_var('mlpid_hapus');
            $mlpid = $this->get_var('mlpid');
            $userid = $_SESSION['userdata']->pid;
            $act = $this->get_var('act');
            $status = $this->get_var('status');

            if ($act) {
                $base->db->BeginTrans();
								
		if ($mlpid_hapus != '0') {
		  $sqli[] = "UPDATE mutu_list_ppi SET is_show = 'f', modify_time = NOW(), modify_id = $userid WHERE mlpid IN ($mlpid_hapus)";
                  $sqli[] = "UPDATE mutu_list_ppi_d SET is_show = 'f' WHERE mlpid IN ($mlpid_hapus)";
		}

                if ($status == '') {
		  if(is_array($pid)) {
                    foreach ($pid as $k => $v) {
                        $colom = array(
                            'pid'           => $v,
                            'nama_pasien'   => $nama_pasien[$k],
                            'Keterangan_ab' => $ket_ab[$k],
                            'hasil_kultur'  => $hasil_kultur[$k],
                            'diagnosa'      => $diagnosa[$k],
                        );

                        $data_rec['ppi_sh'] = $colom;
                        $data = serialize($data_rec);

                    	if ($mlpid[$k] <> 0) {
                           $sqli[] = "UPDATE mutu_list_ppi SET is_show = 'f', modify_time = NOW(), modify_id = $userid WHERE mlpid = ".$mlpid[$k];
                           $sqli[] = "UPDATE mutu_list_ppi_d SET is_show = 'f' WHERE mlpid = ".$mlpid[$k];
                    	}

                        $sqli[] = "INSERT INTO mutu_list_ppi (type, room_id, tanggal, data, mlpid_old, create_id, modify_id)
                                    VALUES (3, '$room_id', '$tanggal', '$data', {$mlpid[$k]}, $userid, $userid)";

                        if ($jak_ivl[$v][0] == 4)
                            $sqli[] = "INSERT INTO mutu_list_ppi_d (mlpid, mmpid, jumlah)
                                        VALUES (CURRVAL('mutu_list_ppi_mlpid_seq'), ".$jak_ivl[$v][0].", 1)";

                        if ($jak_cvl[$v][0] == 5)
                            $sqli[] = "INSERT INTO mutu_list_ppi_d (mlpid, mmpid, jumlah)
                                        VALUES (CURRVAL('mutu_list_ppi_mlpid_seq'), ".$jak_cvl[$v][0].", 1)";

                        if ($jak_uc[$v][0] == 6)
                            $sqli[] = "INSERT INTO mutu_list_ppi_d (mlpid, mmpid, jumlah)
                                        VALUES (CURRVAL('mutu_list_ppi_mlpid_seq'), ".$jak_uc[$v][0].", 1)";

                        if ($jak_vent[$v][0] == 7)
                            $sqli[] = "INSERT INTO mutu_list_ppi_d (mlpid, mmpid, jumlah)
                                        VALUES (CURRVAL('mutu_list_ppi_mlpid_seq'), ".$jak_vent[$v][0].", 1)";

                        if ($ki_iadp[$v][0] == 8)
                            $sqli[] = "INSERT INTO mutu_list_ppi_d (mlpid, mmpid, jumlah)
                                        VALUES (CURRVAL('mutu_list_ppi_mlpid_seq'), ".$ki_iadp[$v][0].", 1)";

                        if ($ki_isk[$v][0] == 9)
                            $sqli[] = "INSERT INTO mutu_list_ppi_d (mlpid, mmpid, jumlah)
                                        VALUES (CURRVAL('mutu_list_ppi_mlpid_seq'), ".$ki_isk[$v][0].", 1)";

                        if ($ki_vap[$v][0] == 10)
                            $sqli[] = "INSERT INTO mutu_list_ppi_d (mlpid, mmpid, jumlah)
                                        VALUES (CURRVAL('mutu_list_ppi_mlpid_seq'), ".$ki_vap[$v][0].", 1)";

                        if ($ki_pleb[$v][0] == 11)
                            $sqli[] = "INSERT INTO mutu_list_ppi_d (mlpid, mmpid, jumlah)
                                        VALUES (CURRVAL('mutu_list_ppi_mlpid_seq'), ".$ki_pleb[$v][0].", 1)";

                        if ($ki_hap[$v][0] == 12)
                            $sqli[] = "INSERT INTO mutu_list_ppi_d (mlpid, mmpid, jumlah)
                                        VALUES (CURRVAL('mutu_list_ppi_mlpid_seq'), ".$ki_hap[$v][0].", 1)";

                        if ($ki_dekub[$v][0] == 13)
                            $sqli[] = "INSERT INTO mutu_list_ppi_d (mlpid, mmpid, jumlah)
                                        VALUES (CURRVAL('mutu_list_ppi_mlpid_seq'), ".$ki_dekub[$v][0].", 1)";

                        if ($tibar[$v][0] == 3)
                            $sqli[] = "INSERT INTO mutu_list_ppi_d (mlpid, mmpid, jumlah)
                                        VALUES (CURRVAL('mutu_list_ppi_mlpid_seq'), ".$tibar[$v][0].", 1)";
                    }
		  }
                }

                $ret = $base->array_trans_execute($sqli,false);

                if ($base->db->debug) {
                    $base->db->RollBackTrans();
                    die('DEBUG SYSTEM');
                }

                if ($ret == '') {
                    $base->db->CommitTrans();
                    die('<script language="javascript">window.alert(\'Data Berhasil Diproses !!!\');window.close();window.opener.location.reload();</script>');
                } else {
                    $base->db->RollBackTrans();
                    die('<script language="javascript">window.alert(\'Data Gagal Diproses !!!\');window.history.back();</script>');
                }
            }

            // Query Header
            $sql = "SELECT b.mmpid, b.nama_ppi, COUNT(a.mmpid) AS col, 0 AS row, b.is_header FROM mutu_mst_ppi a, mutu_mst_ppi b WHERE b.mmpid = a.parent_mmpid GROUP BY b.mmpid, b.nama_ppi, b.is_header
                    UNION
                    SELECT mmpid, nama_ppi, 0 AS col, 2 AS row, is_header FROM mutu_mst_ppi WHERE mmpid = 3
                    UNION
                    SELECT mmpid, nama_ppi, 0 AS col, 0 AS row, is_header FROM mutu_mst_ppi WHERE is_header IS FALSE ORDER BY mmpid";
            $rs = $base->dbQuery($sql);

            while (!$rs->EOF) {
                if ($rs->fields['is_header'] == 't') {
                    if ($rs->fields['row'] <> 0)
                        $header .= '<th colspan="2">'.$base->getLang('Keterangan').'</th>
                                    <th rowspan="'.$rs->fields['row'].'">'.$base->getLang('Diagnosa').'</th>
                                    <th rowspan="'.$rs->fields['row'].'">'.$rs->fields['nama_ppi'].'</th>';
                    else
                        $header .= '<th colspan="'.$rs->fields['col'].'">'.$rs->fields['nama_ppi'].'</th>';
                } else {
                    $header2 .= '<th>'.$rs->fields['nama_ppi'].'</th>';

                    if ($rs->fields['mmpid'] == 13) {
                        $header2 .= '<th>'.$base->getLang('AB').'</th>';
                        $header2 .= '<th>'.$base->getLang('Hasil Kultur').'</th>';
                    }
                }

                $rs->MoveNext();
            }

            $sql = "SELECT aa.mlpid, aa.room_id, aa.tgl, aa.data, SUM(aa.ivl) AS ivl, SUM(aa.cvl) AS cvl, SUM(aa.uc) AS uc, SUM(aa.vent) AS vent, SUM(aa.iadp) AS iadp, 
                        SUM(aa.isk) AS isk, SUM(aa.vap) AS vap, SUM(aa.pleb) AS pleb, SUM(aa.hap) AS hap, SUM(aa.dekub) AS dekub, SUM(aa.iber) AS iber
                    FROM (SELECT a.mlpid, a.room_id, DATE_PART('day', a.tanggal) AS tgl, a.data, (CASE WHEN b.mmpid = 4 THEN b.mmpid ELSE 0 END) AS ivl,
                            (CASE WHEN b.mmpid = 5 THEN b.mmpid ELSE 0 END) AS cvl, (CASE WHEN b.mmpid = 6 THEN b.mmpid ELSE 0 END) AS uc,
                            (CASE WHEN b.mmpid = 7 THEN b.mmpid ELSE 0 END) AS vent, (CASE WHEN b.mmpid = 8 THEN b.mmpid ELSE 0 END) AS iadp,
                            (CASE WHEN b.mmpid = 9 THEN b.mmpid ELSE 0 END) AS isk, (CASE WHEN b.mmpid = 10 THEN b.mmpid ELSE 0 END) AS vap,
                            (CASE WHEN b.mmpid = 11 THEN b.mmpid ELSE 0 END) AS pleb, (CASE WHEN b.mmpid = 12 THEN b.mmpid ELSE 0 END) AS hap,
                            (CASE WHEN b.mmpid = 13 THEN b.mmpid ELSE 0 END) AS dekub, (CASE WHEN b.mmpid = 3 THEN b.mmpid ELSE 0 END) AS iber
                        FROM mutu_list_ppi a
                        LEFT JOIN mutu_list_ppi_d b ON (a.mlpid = b.mlpid)
                        WHERE a.type = 3 AND a.is_show IS TRUE AND DATE(a.tanggal) = '$tanggal' AND a.room_id = '$room_id') aa
                    GROUP BY aa.mlpid, aa.room_id, aa.tgl, aa.data
                    ORDER BY aa.tgl";
            $rs = $base->dbQuery($sql);

            if ($rs->EOF)
                $tpl->assign('row', '');

            $disp_del = "none";
            while (!$rs->EOF) {
                $data_rec = unserialize($rs->fields['data']);
                $data = $data_rec['ppi_sh'];
                $mlpid = $rs->fields['mlpid'];
                $disp_del = "";

                $tpl->assignDynamic('row', array(
                    'VMLPID'        => $rs->fields['mlpid'],
                    'VPID'          => $data['pid'],
                    'VRM'           => $this->get_medical_record_id($data['pid']),
                    'VNAMA'         => $data['nama_pasien'],
                    'VJAK_IVL'      => $rs->fields['ivl'],
                    'VJAK_CVL'      => $rs->fields['cvl'],
                    'VJAK_UC'       => $rs->fields['uc'],
                    'VJAK_VENT'     => $rs->fields['vent'],
                    'VKID_IADP'     => $rs->fields['iadp'],
                    'VKID_ISK'      => $rs->fields['isk'],
                    'VKID_VAP'      => $rs->fields['vap'] ,
                    'VKID_PLEB'     => $rs->fields['pleb'] ,
                    'VKID_HAP'      => $rs->fields['hap'] ,
                    'VKID_DEKUB'    => $rs->fields['dekub'] ,
                    'VKET_AB'       => $data['Keterangan_ab'],
                    'VHAS_KULTUR'   => $data['hasil_kultur'],
                    'VDIAG'         => $data['diagnosa'],
                    'VTIBAR'        => $rs->fields['iber'],
                ));

                $tpl->parseConcatDynamic('row');
                $rs->MoveNext();
            }

            $tpl->assign(array(
                'VMLPID'    => $mlpid,
                'TITLE'     => $base->getLang('LIHAT SURVEILANS HARIAN ICU DAN NICU'),
                'ROOM'      => $base->getLang('Ruangan'),
                'VROOM'     => $this->_get_room_name($base, $room_id),
                'VROOMID'   => $room_id,
                'TGL'       => $base->getLang('Tanggal'),
                'VTGL'      => $dp->dbtstamp2stringina($tanggal),
                'VTG'       => $tanggal,
                'SUBTITLE'  => $base->getLang('List Pasien'),
                'CARPAS'    => $base->getLang('Cari Pasien'),
                'RM'        => $base->getLang('No. RM'),
                'NAMA'      => $base->getLang('Nama Pasien'),
                'HEAD'      => $header,
                'HEAD2'     => $header2,
                'SAVE'      => $base->getLang('Simpan'),
                'CLOSE'     => $base->getLang('Tutup'),
                'DEL'       => $base->getLang('Hapus ALL'),
                'VNONE'     => $disp_del,
                'SID'       => MYSID,
            ));

            $this->tpl = $tpl;
        } /*}}}*/
				
				function sub_mutu_list_ppi_sh_inap_setup ($base) /*{{{*/
        {
					$var = $this->get_var('variable');
					$rad_status = $this->get_var('rad_status','1');
					
					$tpl = $base->_get_tpl('setup_mutu_list_ppi_sh_inap.html');
					
					$tpl->defineDynamicBlock('row');
					
					$addSql = '';
					$addSql .= ($var != '') ? " AND a.nama_ppi ILIKE '%$var%' " : "";
					$chk_status0 = $chk_status1 = $chk_status2 = '';
					if ($rad_status == '1') {
						$addSql .= " AND COALESCE(a.is_aktif,'f') = 't' ";
						$chk_status1 = "checked='checked'";
					} else if ($rad_status == '2') {
						$addSql .= " AND COALESCE(a.is_aktif,'f') = 'f' ";
						$chk_status2 = "checked='checked'";
					} else {
						$addSql .= '';
						$chk_status0 = "checked='checked'";
					}
					
					$sql = "SELECT * FROM mutu_mst_ppi a 
									WHERE a.is_manual IS TRUE 
										$addSql
									ORDER BY a.no_urut";
					$rs = $base->dbQuery($sql);
					
					if($rs->EOF) {
						$tpl->assign('row',"<tr><td colspan='3' align='center'>Data tidak ada.</td></tr>");
					} else {
						$no = 1;
						while(!$rs->EOF) {
							
							//variabel yg udah dipake ga bisa di edit/non-aktifkan
							$cek_variable = $base->dbGetOne("SELECT mmpid FROM mutu_list_ppi_d WHERE mmpid={$rs->fields['mmpid']} LIMIT 1");
							if ($cek_variable!='') {
								$btn_edit = "";
								$btn_delete = "";
							} else {
								$txt_delete = ($rs->fields['is_aktif']=='t') ? 'Non-aktifkan' : 'Aktifkan' ;
								$btn_edit = "<input type='button' name='btn_edit' id='btn_edit' value='Edit' onClick=\"add_edit_act('edit',{$rs->fields['mmpid']},'');\">";
								$btn_delete = "<input type='button' name='btn_delete' id='btn_delete' value='$txt_delete' onClick=\"add_edit_act('delete',{$rs->fields['mmpid']},'{$rs->fields['is_aktif']}');\">";
							}
							
							$tpl->assignDynamic('row',array(
								'VNO'		=> $no++,
								'MMPID'	=> $rs->fields['mmpid'],
								'VVARIABLE'	=> $rs->fields['nama_ppi'],
								'VIS_AKTIF'	=> $rs->fields['is_aktif'],
								'VIS_HEADER'	=> ($rs->fields['is_header'] == 't') ? $base->getLang('Ya'): $base->getLang('Tidak'),
								'VIS_MANUAL'	=> ($rs->fields['is_manual'] == 't') ? $base->getLang('Ya'): $base->getLang('Tidak'),
								'VNO_URUT'	=> $rs->fields['no_urut'],
								'EDIT'	=> $btn_edit,
								'DELETE'	=> $btn_delete,
							));
							$tpl->parseConcatDynamic('row');
							$rs->moveNext();
						}
					}
					
					$tpl->assign(array(		 
						'SID'			        => MYSID,
						'VAR'			        => $var,
						'CHK_STATUS0'			=> $chk_status0,
						'CHK_STATUS1'			=> $chk_status1,
						'CHK_STATUS2'			=> $chk_status2,
					));
					
					$this->tpl = $tpl;
				}
				
				function sub_mutu_list_ppi_sh_inap_setup_frm($base) /**/
				{
					$base->db->beginTrans();
					$act = $this->get_var('act');
					$mmpid = $this->get_var('mmpid');
					$variable = $this->get_var('variable');
					$is_aktif = $this->get_var('is_aktif');
					$is_header = $this->get_var('is_header');
					$is_manual = $this->get_var('is_manual');
					$no_urut = $this->get_var('no_urut');
					
					$tpl = $base->_get_tpl("setup_form_mutu_list_ppi_sh_inap.html");
					
					if($act=='delete' && $mmpid!='' && $mmpid!='0') {
						// $base->db->debug = true;
						$sql = "SELECT * FROM mutu_mst_ppi WHERE mmpid = $mmpid";
						$rs = $base->dbQuery($sql);
						
						$res = 1;
						$is_aktifX = ($is_aktif=='t') ? 'f' : 't';
						$rec = array();
						$rec['is_aktif'] = $is_aktifX;
						$rec['modify_id'] = $_SESSION['userdata']->pid;
						$rec['modify_time'] = 'now()';
						
						$newSql = $base->db->GetUpdateSQL($rs, $rec);
						$ok = $base->dbQuery($newSql);
						
						if($base->db->debug) {
							die('debug');
							$base->db->rollBackTrans();
						}
						
						if($ok) {
							$base->db->commitTrans();
							$res = 0;
						} else {
							$base->db->rollBackTrans();
							$res = 1;
						}
						die($res);
					} else if($act=='edit' && $mmpid!='' && $mmpid!='0') {
						$sql = "SELECT * FROM mutu_mst_ppi WHERE mmpid = $mmpid";
						$rs = $base->dbQuery($sql);
						
						if ($this->get_var('proses_act') == 't') {
							// $base->db->debug = true;
							$rec = array();
							$rec['nama_ppi'] = $variable;
							$rec['is_aktif'] = $is_aktif;
							$rec['is_header'] = $is_header;
							$rec['is_manual'] = $is_manual;
							$rec['no_urut'] = $no_urut;
							$rec['modify_id'] = $_SESSION['userdata']->pid;
							$rec['modify_time'] = 'now()';
							
							$newSql = $base->db->GetUpdateSQL($rs, $rec);
							$ok = $base->dbQuery($newSql);
							
							if($ok) {
								$base->db->commitTrans();
								$msg = "Proses Berhasil!.";
							} else {
								$base->db->rollBackTrans();
								$msg = "Proses Gagal!.";
							}
								die("<script type='text/javascript'>alert('$msg');window.opener.location.reload();window.close();</script>");
						} else {							
							$var = $rs->fields['nama_ppi'];
							$is_aktif = $rs->fields['is_aktif'];
							$is_header = $rs->fields['is_header'];
							$is_manual = $rs->fields['is_manual'];
							$no_urut = $rs->fields['no_urut'];
						}
					} else {
						if ($this->get_var('proses_act') == 't') {
							// $base->db->debug = true;
							$rs = $base->dbQuery("SELECT * FROM mutu_mst_ppi WHERE 1=2");
							$rec = array();
							$rec['nama_ppi'] = $variable;
							$rec['is_aktif'] = $is_aktif;
							$rec['is_header'] = $is_header;
							$rec['is_manual'] = $is_manual;
							$rec['no_urut'] = $no_urut;
							$rec['create_id'] = $_SESSION['userdata']->pid;
							$rec['create_time'] = 'now()';
							
							$newSql = $base->db->GetInsertSQL($rs, $rec);
							$ok = $base->dbQuery($newSql);
							
							if($ok) {
								$base->db->commitTrans();
								$msg = "Proses Berhasil!.";
							} else {
								$base->db->rollBackTrans();
								$msg = "Proses Gagal!.";
							}
								die("<script type='text/javascript'>alert('$msg');window.opener.location.reload();window.close();</script>");
						} else {
							$var = '';
							$is_aktif = '';
							$is_header = '';
							$is_manual = '';
							$no_urut = '';
						}
					}
					
					$tpl->assign(array(
						'SID'			      => MYSID,
						'ACT'			    	=> $act,
						'MMPID'			    => $mmpid,
						'VAR'			      => $var,						
						'CHK_STATUS_T'	=> ($is_aktif=='t') ? "checked='checked'": "",
						'CHK_STATUS_F'	=> ($is_aktif=='f') ? "checked='checked'": "",
						'CHK_HEAD_T'	  => ($is_header=='t') ? "checked='checked'": "",
						'CHK_HEAD_F'	  => ($is_header=='f') ? "checked='checked'": "",
						'CHK_MANUAL_T'	=> ($is_manual=='t') ? "checked='checked'": "",
						'CHK_MANUAL_F'	=> ($is_manual=='f') ? "checked='checked'": "",
						'VNO_URURT'			=> $no_urut,
					));
					
					$this->tpl = $tpl;
				} /*}}}*/

        function sub_mutu_list_ppi_sh_inap ($base) /*{{{*/
        {
            #if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

            $tpl = $base->_get_tpl('mutu_list_ppi_sh_inap.html');

            $is_excel = $this->get_var('is_excel');
            $is_print = $this->get_var('is_print');
            if ($is_excel=='yes') {
                header('content-type: application/vnd.ms-excel');
                header('Content-Disposition: attachment; filename=mutu_list_ppi_sh_inap.xls');
                $tpl = $base->_get_tpl('mutu_list_ppi_sh_inap_prn.html');

                // CSS. dadan 2006-08-31
                $filename   = $base->kcfg['basedir']."/images/style.css";
                $fd         = fopen ($filename, "r");
                $css        = fread ($fd, filesize ($filename));
                fclose ($fd);
                $tpl->assign('STYLE.CSS', $css);

                $tpl->defineDynamicBlock('XLSHIDE');
                $tpl->assign('XLSHIDE', '');
            } elseif ($is_print=='yes')
                $tpl = $base->_get_tpl('mutu_list_ppi_sh_inap_prn.html');

            $dp = New Dateparse;
            $tpl->defineDynamicBlock('tgl');
            $y = $this->get_var('y', date('Y'));
            $m = $this->get_var('m', date('m'));
            $room_id = $this->get_var('room_id', 'BAYI');
            $bulan = ($m < 10) ? "0".@intval($m) : $m;

            $day = @intval(date('t', strtotime("01-".$m."-".$y)));  
            for ($i = 1; $i <= $day; $i++) { 
                $tpl->assignDynamic('tgl', array(
                    'VTGL'  => $i,
                ));

                $tpl->parseConcatDynamic('tgl');
            }

            $sql = "SELECT a.mmpid, a.nama_ppi, DATE_PART('day', c.tanggal) AS tgl, SUM(b.jumlah) AS jml
                    FROM mutu_mst_ppi a
                    LEFT JOIN mutu_list_ppi_d b ON (a.mmpid = b.mmpid AND COALESCE(b.is_show, 'f') IS TRUE)
                    LEFT JOIN mutu_list_ppi c ON (b.mlpid = c.mlpid AND c.type IN (4) AND TO_CHAR(c.tanggal, 'MM-YYYY') = '$bulan-$y' AND c.room_id = '$room_id' AND COALESCE(c.is_show, 'f') IS TRUE)
                    WHERE a.is_aktif IS TRUE AND a.is_manual IS TRUE
                    GROUP BY a.mmpid, a.nama_ppi, a.no_urut, tgl
                    ORDER BY a.no_urut";
            $rs = $base->dbQuery($sql);

            $tpl->defineDynamicBlock('row');
            $colrow = $day+3;
            if ($rs->EOF)
                $record = array();

            while (!$rs->EOF) {
                $record[$rs->fields['nama_ppi']][$rs->fields['tgl']] += $rs->fields['jml'];
                $record[$rs->fields['nama_ppi']][0] = $rs->fields['mmpid'];

                $rs->MoveNext();
            }

            $no = 1;
            foreach ($record as $k => $v) {
                $mmpid = $v[0];

                for ($i = 1; $i <= $day; $i++) {
		    if($mmpid=='17' && $room_id !='VK' && false) {
			/*
			per tgl 12 juni 2017 setelah kang ilyas konfirm lagi ke pihak RSDH 
			utk variable ini akhirnya dibuat manual lagi
			jadi ditambahin kondisi "&& false"
			*/
			/*
			Jumlah Operasi Hari Ini dibuat otomatis, 
			kecuali VK karena disitem ga ada penanda operasi yg dari VK
			*/
			$tgl_operasi = "$y-$bulan-$i";
			$sql_ok ="SELECT count(a.ooid)
			FROM or_order a
			LEFT JOIN (
			    select aa.hcid,aa.room_prefix
			    from vhotel_allbed aa
			    group by aa.hcid,aa.room_prefix
			) b ON (a.hcid=b.hcid)
			WHERE date(a.tgl_operasi) = date('$tgl_operasi')
		 	    AND b.room_prefix='$room_id'
			LIMIT 1";
			$jml_ok = $base->dbGetOne($sql_ok);
			$jmlbln .= '<td align="center">'.$jml_ok.'</td>';
			$totalvar += $jml_ok;
		    } else if($mmpid=='27' && $room_id !='VK') {
			/*
			Jumlah seluruh pasien yang dirawat, kecuali VK
			*/
			loadclass('modules.report');
			$report = new report($base,'_dummy');
			$tgl_skrg=date('Y-m-d 00:00:00');
			$tgl_inap1=date('Y-m-d H:i:s',mktime (0,0,0,$bulan,$i,$y));
			$tgl_inap=date('Y-m-d H:i:s',mktime (0,0,0,$bulan,$i+1,$y));
			$jml_pasien_ranap = ($tgl_inap1<=$tgl_skrg) ? $report->_patient_sebelum_hrid($base,-1,$tgl_inap,$room_id,true) : 0;
			$jmlbln .= '<td align="center">'.$jml_pasien_ranap.'</td>';
			$totalvar += $jml_pasien_ranap;
		    } else {
                    	$tgl = date('d-m-Y', strtotime($i.'-'.$m.'-'.$y));
                    	$jml = ($v[$i] == '') ? 0 : $v[$i];
                    	$jumlah = ($is_excel=='yes' || $is_print=='yes') ? $jml : '<a href="#" onclick="viewData('.$mmpid.', \''.$room_id.'\', \''.$tgl.'\')";>'.$jml.'</a>';
                    	$jmlbln .= '<td align="center">'.$jumlah.'</td>';
		    
                    	$totalvar += $jml;
		    }
                }

                $tpl->assignDynamic('row', array(
                    'VNO'   => $no++,
                    'VVAR'  => $k,
                    'VJML'  => $jmlbln,
                    'VTOT'  => $totalvar,
                ));

                $jmlbln = '';
                $totalvar = 0;

                $tpl->parseConcatDynamic('row');
            }

            $this->_infors($base, $tpl);
            $tpl->assign(array(
                'TITLE'     => $base->getLang('Sensus Harian Ruangan Rawat Inap'),
                'PERIODE'   => $base->getLang('Periode'),
                'CBBLN'     => '<select name="m" id="m">'.$dp->get_combo_option_month_long_ina($m)."</select>",
                'VBLN'      => $this->_get_month($m),
                'CBTHN'     => '<select name="y" id="y">'.$dp->get_combo_option_year($y, 2016, date('Y')).'</select>',
                'VTHN'      => $y,
                'ROOM'      => $base->getLang('Ruangan'),
                'CBROOM'    => $this->_get_room_name($base, $room_id, 'combo', 'no_icu_picu'),
                'VROOM'     => $this->_get_room_name($base, $room_id),
                'VIEW'      => $base->getLang('View'),
                'NO'        => $base->getLang('No'),
                'VAR'       => $base->getLang('Variabel'),
                'VCOLS'     => $day,
                'TGL'       => $base->getLang('Tanggal'),
                'TOT'       => $base->getLang('Jumlah Total'),
                'SID'       => MYSID,
            ));

            $this->tpl = $tpl;
        } /*}}}*/

        function sub_mutu_list_ppi_sh_inap_add ($base) /*{{{*/
        {
            #if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

            $tpl = $base->_get_tpl('mutu_list_ppi_sh_inap_add.html');

            $dp = New Dateparse;
            $tpl->defineDynamicBlock('row');
            $mmpid = @intval($this->get_var('mmpid'));
            $room_id = $this->get_var('room_id');
            $tgl = $this->get_var('tgl', date('d-m-Y'));
            $mlpid = @intval($this->get_var('mlpid'));
            $mlpdid = @intval($this->get_var('mlpdid'));
            $jumlah = @intval($this->get_var('jumlah'));
            $userid = $_SESSION['userdata']->pid;
            $act = $this->get_var('act');

            if ($act) {
                $base->db->BeginTrans();

                if ($mlpid <> 0)
                    $sqli[] = "UPDATE mutu_list_ppi SET is_show = 'f', modify_time = NOW(), modify_id = $userid WHERE mlpid = ".$mlpid;

                if ($mlpdid <> 0)
                    $sqli[] = "UPDATE mutu_list_ppi_d SET is_show = 'f' WHERE mlpdid = ".$mlpdid;

                $sqli[] = "INSERT INTO mutu_list_ppi (type, room_id, tanggal, mlpid_old, create_id, modify_id)
                            VALUES (4, '$room_id', '$tgl', $mlpid, $userid, $userid)";

                $sqli[] = "INSERT INTO mutu_list_ppi_d (mlpid, mmpid, jumlah, mlpdid_old)
                            VALUES (CURRVAL('mutu_list_ppi_mlpid_seq'), $mmpid, $jumlah, $mlpdid)";

                $ret = $base->array_trans_execute($sqli, false);

                if ($ret == '') {
                    $base->db->CommitTrans();
                    die('<script language="javascript">window.alert(\'Data Berhasil Diproses !!!\');window.close();window.opener.location.reload();</script>');
                } else {
                    $base->db->RollBackTrans();
                    die('<script language="javascript">window.alert(\'Data Gagal Diproses !!!\');window.history.back();</script>');
                }
            }

            $sql = "SELECT a.mmpid, a.nama_ppi AS var, COALESCE(b.mlpid, 0) AS mlpid, b.tgl, b.tglc, b.tgle, b.user, COALESCE(b.is_show, 't') AS is_show,
                        b.jumlah, COALESCE(b.mlpdid, 0) AS mlpdid
                    FROM mutu_mst_ppi a
                    LEFT JOIN (SELECT b.mlpid, b.tanggal AS tgl, b.create_time AS tglc, b.modify_time AS tgle, get_name(b.modify_id) AS user, 
                            b.is_show, a.jumlah, a.mlpdid, a.mmpid
                        FROM mutu_list_ppi_d a, mutu_list_ppi b
                        WHERE b.mlpid = a.mlpid AND b.type = 4 AND DATE(b.tanggal) = '$tgl' AND b.room_id = '$room_id'
                        ORDER BY COALESCE(b.is_show, 't') DESC, b.modify_time DESC LIMIT 6) b ON (a.mmpid = b.mmpid)
                    WHERE a.is_aktif IS TRUE AND a.is_manual IS TRUE AND a.mmpid = ".$mmpid;
            $rs = $base->dbQuery($sql);

            $no = 1;
            while (!$rs->EOF) {
                if ($rs->fields['is_show'] == 't') {
                    $variabel = $rs->fields['var'];
                    $mlpid = $rs->fields['mlpid'];
                    $mlpdid = $rs->fields['mlpdid'];
                    $jumlah = $rs->fields['jumlah'];
                } else {
                    $history = true;
                    $tpl->assignDynamic('row', array(
                        'VNO'       => $no++,
                        'VTGL'      => $dp->dbtstamp2stringina(date('Y-m-d', strtotime($rs->fields['tgl']))).' '.date('h:i', strtotime($rs->fields['tglc'])),
                        'VTGLE'     => $dp->dbtstamp2stringina(date('Y-m-d', strtotime($rs->fields['tgle']))).' '.date('h:i', strtotime($rs->fields['tgle'])),
                        'VUSERE'    => $rs->fields['user'],
                        'VJMLE'     => $rs->fields['jumlah'],
                    ));

                    $tpl->parseConcatDynamic('row');
                }

                $rs->MoveNext();
            }

            if (!$history)
                $tpl->assign('row', '<tr><td colspan="5" align="center">Data Tidak Ditemukan</td></tr>');

            $tpl->assign(array(
                'TITLE'     => $base->getLang('Lihat Jumlah (').$variabel.')',
                'VAR'       => $base->getLang('Variabel'),
                'VVAR'      => $variabel,
                'VMMPID'    => $mmpid,
                'ROOM'      => $base->getLang('Ruangan'),
                'VROOM'     => $this->_get_room_name($base, $room_id),
                'VROOMID'   => $room_id,
                'TGL'       => $base->getLang('Tanggal'),
                'VTGL'      => $tgl,
                'VTG'       => $dp->dbtstamp2stringina(date('Y-m-d', strtotime($tgl))),
                'JML'       => $base->getLang('Jumlah'),
                'VMLPID'    => $mlpid,
                'VMLPDID'   => $mlpdid,
                'VJML'      => $jumlah,
                'SUBTITLE'  => $base->getLang('History 5 Jumlah (').$variabel.')',
                'NO'        => $base->getLang('No'),
                'TGLE'      => $base->getLang('Tanggal Edit'),
                'USERE'     => $base->getLang('User Edit'),
                'SAVE'      => $base->getLang('Simpan'),
                'CLOSE'     => $base->getLang('Tutup'),
                'SID'       => MYSID,
            ));

            $this->tpl = $tpl;
        } /*}}}*/

	function sub_mutu_list_ppi_form_sh_ido ($base) /*{{{*/
        {
            #if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

            $tpl = $base->_get_tpl('mutu_list_ppi_form_sh_ido.html');

            $is_excel = $this->get_var('is_excel');
            $is_print = $this->get_var('is_print');
            if ($is_excel=='yes') {
                header('content-type: application/vnd.ms-excel');
                header('Content-Disposition: attachment; filename=mutu_list_ppi_form_sh_ido.xls');
                $tpl = $base->_get_tpl('mutu_list_ppi_form_sh_ido_prn.html');

                // CSS. dadan 2006-08-31
                $filename   = $base->kcfg['basedir']."/images/style.css";
                $fd         = fopen ($filename, "r");
                $css        = fread ($fd, filesize ($filename));
                fclose ($fd);
                $tpl->assign('STYLE.CSS', $css);

                $tpl->defineDynamicBlock('XLSHIDE');
                $tpl->assign('XLSHIDE', '');
            } elseif ($is_print=='yes')
                $tpl = $base->_get_tpl('mutu_list_ppi_form_sh_ido_prn.html');

            $dp = New Dateparse;
            $tpl->defineDynamicBlock('row');
            $y = $this->get_var('y', date('Y'));
            $m = $this->get_var('m', date('m'));
            $d = $this->get_var('d', date('d'));
            $tgl1 = $this->get_var('tgl1', date('d-m-Y'));
            $tgl2 = $this->get_var('tgl2', date('d-m-Y'));
            $room_id = $this->get_var('room_id', 'BAYI');
            $bulan = ($m < 10) ? "0".@intval($m) : $m;
            $tgl = date('d-m-Y', strtotime($d.'-'.$m.'-'.$y));

            $sql = "SELECT *
                    FROM mutu_list_ppi a
                    WHERE a.type = 5 AND a.is_show IS TRUE --AND TO_CHAR(a.tanggal, 'MM-YYYY') = '$bulan-$y'
                        AND DATE(a.tanggal) BETWEEN '$tgl1' AND '$tgl2'
                        AND a.room_id = '$room_id'
                    ORDER BY mlpid";
            $rs = $base->dbQuery($sql);

            if ($rs->EOF)
                $tpl->assign('row' , '<tr><td colspan="21" align="center">Data Tidak Ditemukan</td></tr>');

            $no = 1;
            while (!$rs->EOF) {
                $data_rec = unserialize($rs->fields['data']);
                $data = $data_rec['ppi_form_sh_ido'];

                $tpl->assignDynamic('row', array(
                    'VNO'       => $no++,
                    'VMLPID'    => $rs->fields['mlpid'],
                    'VROOM_ID'  => $rs->fields['room_id'],
                    'VTGL'      => $dp->dbtstamp2stringina(date('Y-m-d', strtotime($rs->fields['tanggal']))),
                    'VTGL2'     => date('d-m-Y', strtotime($rs->fields['tanggal'])),
                    'VRM'       => $this->get_medical_record_id($data['pid']),
                    'VNAMA'     => $data['nama_pasien'],
                    'VDIAG'     => $data['diagnosa'],
                    'VDX_OP'    => $data['dx_op'],
                    'VJOP_B'    => ($data['jo_1'] == 'B') ? '<img src="images/ceklist.gif" />' : '',
                    'VJOP_BT'   => ($data['jo_2'] == 'BT') ? '<img src="images/ceklist.gif" />' : '',
                    'VJOP_T'    => ($data['jo_3'] == 'T') ? '<img src="images/ceklist.gif" />' : '',
                    'VJOP_K'    => ($data['jo_4'] == 'K') ? '<img src="images/ceklist.gif" />' : '',
                    'VAS_1'     => ($data['asa_score'] == 1) ? '<img src="images/ceklist.gif" />' : '',
                    'VAS_2'     => ($data['asa_score'] == 2) ? '<img src="images/ceklist.gif" />' : '',
                    'VAS_3'     => ($data['asa_score'] == 3) ? '<img src="images/ceklist.gif" />' : '',
                    'VAS_4'     => ($data['asa_score'] == 4) ? '<img src="images/ceklist.gif" />' : '',
                    'VAS_5'     => ($data['asa_score'] == 5) ? '<img src="images/ceklist.gif" />' : '',
                    'VAS_SC'    => $data['ascore'],
                    'VLP_K1'    => ($data['lp_jam'] == 1) ? '<img src="images/ceklist.gif" />' : '',
                    'VLP_L1'    => ($data['lp_jam'] == 2) ? '<img src="images/ceklist.gif" />' : '',
                    'VLP_SC'    => $data['lp_score'],
                    'VAB_PROF'  => $data['ab_prof'],
                    'VAB_TER'   => $data['ab_ter'],
                ));

                $tpl->parseConcatDynamic('row');
                $rs->MoveNext();
            }

            $this->_infors($base, $tpl);
            $tpl->assign(array(
                'TITLE'     => $base->getLang('Formulir Survelans Harian Infeksi Luka Daerah Operasi ( IDO ) Rawat Inap'),
                'PERIODE'   => $base->getLang('Periode'),
                'VTGL1'     => $tgl1,
                'VTG1'      => $dp->dbtstamp2stringina(date('Y-m-d', strtotime($tgl1))),
                'VTGL2'     => $tgl2,
                'VTG2'      => $dp->dbtstamp2stringina(date('Y-m-d', strtotime($tgl2))),
                'CBBLN'     => '<select name="m" id="m">'.$dp->get_combo_option_month_long($m)."</select>",
                'VBLN'      => $this->_get_month($m),
                'CBTHN'     => '<select name="y" id="y">'.$dp->get_combo_option_year($y, 2016, date('Y')).'</select>',
                'VTHN'      => $y,
                'ROOM'      => $base->getLang('Ruangan'),
                'VTG'       => $tgl,
                'CBROOM'    => $this->_get_room_name($base, $room_id, 'combo'),
                'VROOM'     => $this->_get_room_name($base, $room_id),
                'VROOMID'   => $room_id,
                'VIEW'      => $base->getLang('View'),
                'TGL'       => $base->getLang('Tanggal'),
                'RM'        => $base->getLang('No. RM'),
                'NAMA'      => $base->getLang('Nama Pasien'),
                'DIAG'      => $base->getLang('Diagnosa'),
                'DX_OP'     => $base->getLang('Dx. Operasi'),
                'JEN_OP'    => $base->getLang('Jenis Operasi'),
                'ASA_SC'    => $base->getLang('ASA Score'),
                'LAM_PEM'   => $base->getLang('Lama Pembedahan'),
                'AB'        => $base->getLang('Antibiotik'),
                'SC'        => $base->getLang('Score'),
                'PROF'      => $base->getLang('Profilak'),
                'TER'       => $base->getLang('Terapi'),
                'EDIT'      => $base->getLang('Edit'),
                'DEL'       => $base->getLang('Delete'),
                'TAMBAH'    => $base->getLang('Tambah'),
                'SID'       => MYSID,
            ));

            $this->tpl = $tpl;
        } /*}}}*/

        function sub_mutu_list_ppi_form_sh_ido_add ($base) /*{{{*/
        {
            #if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

            $tpl = $base->_get_tpl('mutu_list_ppi_form_sh_ido_add.html');

            $dp = New Dateparse;
            $tpl->defineDynamicBlock('row');
            $room_id = $this->get_var('room_id', 'BAYI');
            $tgl = $this->get_var('tgl', date('d-m-Y'));
            $pid = $this->get_var('pid');
            $nama_pasien = $this->get_var('nama_pasien');
            $diagnosa = $this->get_var('diagnosa');
            $dx_op = $this->get_var('dx_op');
            $jo_1 = $this->get_var('jo_1');
            $jo_2 = $this->get_var('jo_2');
            $jo_3 = $this->get_var('jo_3');
            $jo_4 = $this->get_var('jo_4');
            $as_1 = $this->get_var('as_1');
            $as_2 = $this->get_var('as_2');
            $as_3 = $this->get_var('as_3');
            $as_4 = $this->get_var('as_4');
            $as_5 = $this->get_var('as_5');
            $ascore = $this->get_var('ascore');
            $lp_1 = $this->get_var('lp_1');
            $lp_2 = $this->get_var('lp_2');
            $lp_score = $this->get_var('lp_score');
            $ab_prof = $this->get_var('ab_prof');
            $ab_ter = $this->get_var('ab_te');
            $mlpid = $this->get_var('mlpid');
            $userid = $_SESSION['userdata']->pid;
            $act = $this->get_var('act');

            if ($act) {
                $base->db->BeginTrans();

                foreach ($pid as $k => $v) {
                    if ($as_1[$k] == 1)
                        $asa_score = $as_1[$k];
                    elseif ($as_2[$k] == 2)
                        $asa_score = $as_2[$k];
                    elseif ($as_3[$k] == 3)
                        $asa_score = $as_3[$k];
                    elseif ($as_4[$k] == 4)
                        $asa_score = $as_4[$k];
                    elseif ($as_5[$k] == 5)
                        $asa_score = $as_5[$k];

                    if ($lp_1[$k] == 1)
                        $lp_jam = $lp_1[$k];
                    elseif ($lp_2[$k] == 2)
                        $lp_jam = $lp_2[$k];

                    $colom = array(
                        'pid'           => $v,
                        'nama_pasien'   => $nama_pasien[$k],
                        'diagnosa'      => $diagnosa[$k],
                        'dx_op'         => $dx_op[$k],
                        'jo_1'          => $jo_1[$k],
                        'jo_2'          => $jo_2[$k],
                        'jo_3'          => $jo_3[$k],
                        'jo_4'          => $jo_4[$k],
                        'asa_score'     => $asa_score,
                        'ascore'        => $ascore[$k],
                        'lp_jam'        => $lp_jam,
                        'lp_score'      => $lp_score[$k],
                        'ab_prof'       => $ab_prof[$k],
                        'ab_ter'        => $ab_ter[$k],
                    );

                    $data_rec['ppi_form_sh_ido'] = $colom;
                    $data = serialize($data_rec);

                    if ($mlpid[$k] <> 0)
                        $sqli[] = "UPDATE mutu_list_ppi SET is_show = 'f', mlpid_old = $mlpid[$k], modify_time = NOW(), modify_id = $userid WHERE mlpid = ".$mlpid[$k];

                    $sqli[] = "INSERT INTO mutu_list_ppi (type, room_id, tanggal, data, mlpid_old, create_id, modify_id)
                                VALUES (5, '$room_id', '$tgl', '$data', $mlpid[$k], $userid, $userid)";
                }

                $ret = $base->array_trans_execute($sqli, false);

                if ($base->db->debug) {
                    $base->db->RollBackTrans();
                    die('DEBUG SYSTEM');
                }

                if ($ret == '') {
                    $base->db->CommitTrans();
                    die('<script language="javascript">window.alert(\'Data Berhasil Diproses !!!\');window.close();window.opener.location.reload();</script>');
                } else {
                    $base->db->RollBackTrans();
                    die('<script language="javascript">window.alert(\'Data Gagal Diproses !!!\');window.history.back();</script>');
                }
            }

            $sql = "SELECT * FROM mutu_list_ppi WHERE type = 5 AND mlpid = ".$mlpid;
            $rs = $base->dbQuery($sql);

            if ($rs->EOF)
                $tpl->assign('row', '');

            while (!$rs->EOF) {
                $tgl = date('d-m-Y', strtotime($rs->fields['tanggal']));
                $data_rec = unserialize($rs->fields['data']);
                $data = $data_rec['ppi_form_sh_ido'];

                $tpl->assignDynamic('row', array(
                    'VMLPID'        => $rs->fields['mlpid'],
                    'VPID'          => $data['pid'],
                    'VRM'           => $this->get_medical_record_id($data['pid']),
                    'VNAMA'         => $data['nama_pasien'],
                    'VDIAG'         => $data['diagnosa'],
                    'VDX_OP'        => $data['dx_op'],
                    'VJO_B'         => $data['jo_1'],
                    'VJO_BT'        => $data['jo_2'],
                    'VJO_T'         => $data['jo_3'],
                    'VJO_K'         => $data['jo_4'],
                    'VASA_SCORE'    => $data['asa_score'],
                    'VAS_SCORE'     => $data['ascore'],
                    'VLP'           => $data['lp_jam'],
                    'VLP_SCORE'     => $data['lp_score'],
                    'VAB_PROF'      => $data['ab_prof'],
                    'VAB_TER'       => $data['ab_ter'],
                ));

                $tpl->parseConcatDynamic('row');
                $rs->MoveNext();
            }

            $tpl->assign(array(
                'TITLE'     => $base->getLang('LIHAT FORMULIR SURVEILANS HARIAN INFEKSI LUKA DAERAH OPERASI ( IDO ) RAWAT INAP'),
                'ROOM'      => $base->getLang('Ruangan'),
                'VROOM'     => $this->_get_room_name($base, $room_id),
                'VROOMID'   => $room_id,
                'TGL'       => $base->getLang('Tanggal'),
                'VTGL'      => $tgl,
                'CARPAS'    => $base->getLang('Cari Pasien'),
                'SUBTITLE'  => $base->getLang('List Pasien'),
                'RM'        => $base->getLang('No. RM'),
                'NAMA'      => $base->getLang('Nama Pasien'),
                'DIAG'      => $base->getLang('Diagnosa'),
                'DX_OP'     => $base->getLang('Dx. Operasi'),
                'JEN_OP'    => $base->getLang('Jenis Operasi'),
                'ASA_SC'    => $base->getLang('ASA Score'),
                'LAM_PEM'   => $base->getLang('Lama Pembedahan'),
                'AB'        => $base->getLang('Antibiotik'),
                'SC'        => $base->getLang('Score'),
                'PROF'      => $base->getLang('Profilak'),
                'TER'       => $base->getLang('Terapi'),
                'SAVE'      => $base->getLang('Simpan'),
                'CLOSE'     => $base->getLang('Tutup'),
                'SID'       => MYSID,
            ));

            $this->tpl = $tpl;
        } /*}}}*/

        function sub_mutu_list_ppi_form_sh_ido_delete ($base) /*{{{*/
        {
            #if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

            $mlpid = $this->get_var('mlpid');
            $userid = $_SESSION['userdata']->pid;

            $base->db->BeginTrans();

            $sql = "UPDATE mutu_list_ppi SET is_show = 'f', mlpid_old = $mlpid, modify_time = NOW(), modify_id = $userid WHERE mlpid = ".$mlpid;
            $rs = $base->dbQuery($sql);

            if ($base->db->debug) {
                $base->db->RollBackTrans();
                die('DEBUG SYSTEM');
            }

            if ($ret == '') {
                $base->db->CommitTrans();
                die('<script language="javascript">window.alert(\'Data Berhasil Dihapus !!!\');window.location.replace(\'?mod=mutu&cmd=mutu_list_ppi_form_sh_ido&'.MYSID.'\');</script>');
            } else {
                $base->db->RollBackTrans();
                die('<script language="javascript">window.alert(\'Data Gagal Dihapus !!!\');window.history.back();</script>');
            }
        } /*}}}*/

        function sub_mutu_list_skp ($base) /*{{{*/
        {
            #if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

            $tpl = $base->_get_tpl('mutu_list_skp.html');

            $is_excel = $this->get_var('is_excel');
            $is_print = $this->get_var('is_print');
            if ($is_excel=='yes') {
                header('content-type: application/vnd.ms-excel');
                header('Content-Disposition: attachment; filename=mutu_list_skp.xls');
                $tpl = $base->_get_tpl('mutu_list_skp_prn.html');

                // CSS. dadan 2006-08-31
                $filename   = $base->kcfg['basedir']."/images/style.css";
                $fd         = fopen ($filename, "r");
                $css        = fread ($fd, filesize ($filename));
                fclose ($fd);
                $tpl->assign('STYLE.CSS', $css);

                $tpl->defineDynamicBlock('XLSHIDE');
                $tpl->assign('XLSHIDE', '');
            } elseif ($is_print=='yes')
                $tpl = $base->_get_tpl('mutu_list_skp_prn.html');

            $dp = New Dateparse;
            $tpl->defineDynamicBlock('tgl');
            $y = $this->get_var('y', date('Y'));
            $m = $this->get_var('m', date('m'));
            $room_id = $this->get_var('room_id', 'BAYI');

            $day = @intval(date('t', strtotime("01-".$m."-".$y)));  
            for ($i = 1; $i <= $day; $i++) { 
                $tpl->assignDynamic('tgl', array(
                    'VTGL'  => $i,
                ));

                $tpl->parseConcatDynamic('tgl');
            }

            $sql = "SELECT mmsid, nama_skp, is_jumlah FROM mutu_mst_skp WHERE is_aktif IS TRUE ORDER BY no_urut";
            $rs = $base->dbQuery($sql);

            $tpl->defineDynamicBlock('row');
            $colrow = $day+3;
            if ($rs->EOF)
                $tpl->assign('row', '<tr><td colspan="'.$colrow.'" align="center">Data Tidak Ditemukan</td></tr>');

            $no = 1;
            while (!$rs->EOF) {
                $bulan = ($m < 10) ? "0".@intval($m) : $m;
                if ($rs->fields['is_jumlah'] == 'f' || ($rs->fields['mmsid'] <> 2 && $rs->fields['mmsid'] <> 12))
                    $sqlj = "SELECT mmsid, DATE_PART('day', tanggal) AS tgl, jumlah
                            FROM mutu_skp_list
                            WHERE is_show IS TRUE AND TO_CHAR(tanggal, 'MM-YYYY') = '$bulan-$y' AND mmsid = {$rs->fields['mmsid']} AND room_id = '$room_id'";
                else
                    $sqlj = "SELECT {$rs->fields['mmsid']} AS mmsid, DATE_PART('day', a.start_date) AS tgl, COUNT(a.regpid) AS jumlah
                            FROM patient_bed_usage a
                            INNER JOIN vhotel_allbed b ON (b.hbid = a.hbid)
                            WHERE b.hrid IN ($room_id) AND TO_CHAR(a.start_date, 'MM-YYYY') = '$bulan-$y'
                            GROUP BY DATE_PART('day', a.start_date)";

                $rsj = $base->dbQuery($sqlj);

                if ($rsj->EOF)
                    $variabel = array();

                while (!$rsj->EOF) {
                    $variabel[$rsj->fields['mmsid']][$rsj->fields['tgl']] += $rsj->fields['jumlah'];

                    $rsj->MoveNext();
                }

                if ($variabel) {
                    foreach ($variabel as $myid => $myjum) {
                        for ($i = 1; $i <= $day; $i++) {
                            $tgl = date('d-m-Y', strtotime($i.'-'.$m.'-'.$y));
                            $jumlah = ($myjum[$i]) ? $myjum[$i] : 0;
                            $jumlah = ($rs->fields['mmsid'] == 2 || $rs->fields['mmsid'] == 12 || $is_excel=='yes' || $is_print=='yes') ? $jumlah : '<a href="#" onclick="viewData('.$rs->fields['mmsid'].', \''.$room_id.'\', \''.$tgl.'\')";>'.$jumlah.'</a>';
                            $jmlbln .= '<td align="center">'.$jumlah.'</td>';
                        }
                    }
                } else {
                    for ($i = 1; $i <= $day; $i++) {
                        $tgl = date('d-m-Y', strtotime($i.'-'.$m.'-'.$y));
                        $jumlah = ($rs->fields['mmsid'] == 2 || $rs->fields['mmsid'] == 12 || $is_excel=='yes' || $is_print=='yes') ? 0 : '<a href="#" onclick="viewData('.$rs->fields['mmsid'].', \''.$room_id.'\', \''.$tgl.'\')";>0</a>';
                        $jmlbln .= '<td align="center">'.$jumlah.'</td>';
                    }
                }

                $tpl->assignDynamic('row', array(
                    'VNO'       => ($rs->fields['is_jumlah'] == 't') ? '' : $no++,
                    'VVAR'      => $rs->fields['nama_skp'],
                    'VJML'      => $jmlbln,
                    'VPERSEN'   => $persen,
                ));

                unset($variabel);
                $jmlbln = '';

                $tpl->parseConcatDynamic('row');
                $rs->MoveNext();
            }

            $this->_infors($base, $tpl);
            $tpl->assign(array(
                'TITLE'     => $base->getLang('AUDIT SASARAN KESELAMTAN PASIEN ( SKP )'),
                'PERIODE'   => $base->getLang('Periode'),
                'CBBLN'     => '<select name="m" id="m">'.$dp->get_combo_option_month_long($m)."</select>",
                'VBLN'      => $this->_get_month($m),
                'CBTHN'     => '<select name="y" id="y">'.$dp->get_combo_option_year($y, 2016, date('Y')).'</select>',
                'VTHN'      => $y,
                'ROOM'      => $base->getLang('Ruangan'),
                'CBROOM'    => $this->_get_room_name($base, $room_id, 'combo'),
                'VROOM'     => $this->_get_room_name($base, $room_id),
                'VIEW'      => $base->getLang('View'),
                'NO'        => $base->getLang('No'),
                'VAR'       => $base->getLang('Variabel'),
                'VCOLS'     => $day,
                'TGL'       => $base->getLang('Tanggal'),
                'SID'       => MYSID,
            ));

            $this->tpl = $tpl;
        } /*}}}*/

        function sub_mutu_list_skp_add ($base) /*{{{*/
        {
            #if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

            $tpl = $base->_get_tpl('mutu_list_skp_add.html');

            $dp = New Dateparse;
            $tpl->defineDynamicBlock('row');
            $mmsid = @intval($this->get_var('mmsid'));
            $room_id = @intval($this->get_var('room_id'));
            $tgl = $this->get_var('tgl', date('d-m-Y'));
            $act = $this->get_var('act');

            if ($act) {
                $base->db->BeginTrans();

                $mslid = @intval($this->get_var('mslid'));

                if ($mslid <> 0) {
                    $sql = "UPDATE mutu_skp_list SET is_show = 'f', modify_time = NOW(), modify_id = {$_SESSION['userdata']->pid} WHERE mslid = ".$mslid;
                    $ok = $base->dbQuery($sql);
                }

                $record = array();
                $record['mmsid'] = $mmsid;
                $record['tanggal'] = $tgl;
                $record['room_id'] = $room_id;
                $record['jumlah'] = $this->get_var('jumlah');
                $record['create_id'] = $record['modify_id'] = $_SESSION['userdata']->pid;

                $sql = "SELECT * FROM mutu_skp_list WHERE 1 = 2";
                $rs = $base->dbQuery($sql);
                $newsql = $base->db->GetInsertSQL($rs, $record);
                $ok = $base->dbQuery($newsql);

                if ($base->db->debug) {
                    $base->db->RollBackTrans();
                    die('DEBUG SYSTEM');
                }

                if ($ok) {
                    $base->db->CommitTrans();
                    die('<script language="javascript">window.alert(\'Data Berhasil Diproses !!!\');window.close();window.opener.location.reload();</script>');
                } else {
                    $base->db->RollBackTrans();
                    die('<script language="javascript">window.alert(\'Data Gagal Diproses !!!\');window.history.back();</script>');
                }
            }

            $sql = "SELECT a.mmsid, a.nama_skp AS var, COALESCE(b.mslid, 0) AS mslid, b.tanggal AS tgl, b.create_time AS tglc, b.modify_time AS tgle, get_name(b.modify_id) AS user,
                        COALESCE(b.is_show, 't') AS is_show, COALESCE(b.jumlah, 0) AS jumlah
                    FROM mutu_mst_skp a
                    LEFT JOIN mutu_skp_list b ON (a.mmsid = b.mmsid AND b.room_id = '$room_id' AND DATE(b.tanggal) = '$tgl')
                    WHERE a.mmsid = $mmsid
                    ORDER BY COALESCE(b.is_show, 't') DESC, b.modify_time DESC LIMIT 6";
            $rs = $base->dbQuery($sql);

            $no = 1;
            while (!$rs->EOF) {
                if ($rs->fields['is_show'] == 't') {
                    $variabel = $rs->fields['var'];
                    $mslid = $rs->fields['mslid'];
                    $jumlah = $rs->fields['jumlah'];
                } else {
                    $history = true;
                    $tpl->assignDynamic('row', array(
                        'VNO'       => $no++,
                        'VTGL'      => $dp->dbtstamp2stringina(date('Y-m-d', strtotime($rs->fields['tgl']))).' '.date('h:i', strtotime($rs->fields['tglc'])),
                        'VTGLE'     => $dp->dbtstamp2stringina(date('Y-m-d', strtotime($rs->fields['tgle']))).' '.date('h:i', strtotime($rs->fields['tgle'])),
                        'VUSERE'    => $rs->fields['user'],
                        'VJMLE'     => $rs->fields['jumlah'],
                    ));

                    $tpl->parseConcatDynamic('row');
                }

                $rs->MoveNext();
            }

            if (!$history)
                $tpl->assign('row', '<tr><td colspan="5" align="center">Data Tidak Ditemukan</td></tr>');

            $tpl->assign(array(
                'TITLE'     => $base->getLang('Lihat Jumlah (').$variabel.')',
                'VAR'       => $base->getLang('Variabel'),
                'VVAR'      => $variabel,
                'VMMSID'    => $mmsid,
                'ROOM'      => $base->getLang('Ruangan'),
                'VROOM'     => $this->_get_room_name($base, $room_id),
                'VROOMID'   => $room_id,
                'TGL'       => $base->getLang('Tanggal'),
                'VTGL'      => $tgl,
                'VTG'       => $dp->dbtstamp2stringina(date('Y-m-d', strtotime($tgl))),
                'JML'       => $base->getLang('Jumlah'),
                'VMSLID'    => $mslid,
                'VJML'      => $jumlah,
                'SUBTITLE'  => $base->getLang('History 5 Jumlah (').$variabel.')',
                'NO'        => $base->getLang('No'),
                'TGLE'      => $base->getLang('Tanggal Edit'),
                'USERE'     => $base->getLang('User Edit'),
                'SAVE'      => $base->getLang('Simpan'),
                'CLOSE'     => $base->getLang('Tutup'),
                'SID'       => MYSID,
            ));

            $this->tpl = $tpl;
        } /*}}}*/

        function sub_mutu_list_ikp ($base) /*{{{*/
        {
            #if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

            $tpl = $base->_get_tpl('mutu_list_ikp.html');

            $is_excel = $this->get_var('is_excel');
            $is_print = $this->get_var('is_print');
            if ($is_excel=='yes') {
                header('content-type: application/vnd.ms-excel');
                header('Content-Disposition: attachment; filename=mutu_list_ikp.xls');
                $tpl = $base->_get_tpl('mutu_list_ikp_prn.html');

                // CSS. dadan 2006-08-31
                $filename   = $base->kcfg['basedir']."/images/style.css";
                $fd         = fopen ($filename, "r");
                $css        = fread ($fd, filesize ($filename));
                fclose ($fd);
                $tpl->assign('STYLE.CSS', $css);

                $tpl->defineDynamicBlock('XLSHIDE');
                $tpl->assign('XLSHIDE', '');
            } elseif ($is_print=='yes')
                $tpl = $base->_get_tpl('mutu_list_ikp_prn.html');

            $dp = New Dateparse;
            $tpl->defineDynamicBlock('row');
            $m = $this->get_var('m', date('m'));
            $y = $this->get_var('y', date('Y'));
            $room_id = $this->get_var('room_id', 'BAYI');
            $bulan = ($m < 10) ? "0".@intval($m) : $m;

            $sql = "SELECT * FROM mutu_list_ikp a WHERE a.is_show IS TRUE AND TO_CHAR(a.tanggal, 'MM-YYYY') = '$bulan-$y' AND a.room_id = '$room_id' ORDER BY mliid";
            $rs = $base->dbQuery($sql);

            if ($rs->EOF)
                $tpl->assign('row' , '<tr><td colspan="22" align="center">Data Tidak Ditemukan</td></tr>');

            $no = 1;
            while (!$rs->EOF) {
                $data_rec = unserialize($rs->fields['data']);
                $data = $data_rec['ikpdata'];

                $tpl->assignDynamic('row', array(
                    'VNO'       => $no++,
                    'VMLIID'    => $rs->fields['mliid'],
                    'VJENIS'    => ($data['parent_mmiid'] == '126') ? $data['ins_other'] : $base->dbGetOne("SELECT nama_ikp FROM mutu_mst_ikp WHERE mmiid = ".$data['parent_mmiid']),
                    'VROOM'     => $this->_get_room_name($base, $rs->fields['room_id']),
                    'VTDK_SGR'  => $data['tdk_sgr'],
                    'VLAP_TGL'  => $dp->dbtstamp2stringina(date('Y-m-d', strtotime($data['lap_tgl']))),
                    'VAKMAR'    => $data['akmar'],
                    'VD1'       => ($data['d1'] == 1) ? '<img src="images/ceklist.gif" />' : '',
                    'VD2'       => ($data['d2'] == 2) ? '<img src="images/ceklist.gif" />' : '',
                    'VD3'       => ($data['d3'] == 3) ? '<img src="images/ceklist.gif" />' : '',
                    'VD4'       => ($data['d4'] == 4) ? '<img src="images/ceklist.gif" />' : '',
                    'VD5'       => ($data['d5'] == 5) ? '<img src="images/ceklist.gif" />' : '',
                    'VP1'       => ($data['p1'] == 1) ? '<img src="images/ceklist.gif" />' : '',
                    'VP2'       => ($data['p2'] == 2) ? '<img src="images/ceklist.gif" />' : '',
                    'VP3'       => ($data['p3'] == 3) ? '<img src="images/ceklist.gif" />' : '',
                    'VP4'       => ($data['p4'] == 4) ? '<img src="images/ceklist.gif" />' : '',
                    'VP5'       => ($data['p5'] == 5) ? '<img src="images/ceklist.gif" />' : '',
                    'VTDK_SGR'  => $data['tdk_sgr'],
                    'VDXP'      => $data['dxp'],
                    'VPET_RES'  => $data['pet_res'],
                    'VIKP'      => ($data['mmiid'] == '127') ? $data['ikp_other'] : $base->dbGetOne("SELECT nama_ikp FROM mutu_mst_ikp WHERE mmiid = ".$data['mmiid']),
                    'VTDK_LAN'  => $data['tdk_lan'],
                    'VTGL_SEL'  => $dp->dbtstamp2stringina(date('Y-m-d', strtotime($data['tgl_sel']))),
                    'VNURSE'    => $base->dbGetOne("SELECT get_name(".$data['nurse_id'].")"),
                ));

                $tpl->parseConcatDynamic('row');
                $rs->MoveNext();
            }

            $this->_infors($base, $tpl);
            $this->_fill_static_ikp($base, $tpl);
            $this->_fill_dynamic_ikp($base, $dp, $room_id, $m, $y, $tpl);

            $this->tpl = $tpl;
        } /*}}}*/

        function sub_mutu_list_ikp_add ($base) /*{{{*/
        {
            #if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

            $tpl = $base->_get_tpl('mutu_list_ikp_add.html');

            $dp = New Dateparse;
            $tpl->defineDynamicBlock('row');
            $room_id = $this->get_var('room_id', 'BAYI');
            $mliid = @intval($this->get_var('mliid'));
            $m = $this->get_var('m', date('m'));
            $y = $this->get_var('y', date('Y'));
            $act = $this->get_var('act');
            $parent_mmiid = $this->get_var('parent_mmiid');
            $ins_other = $this->get_var('insiden_other');
            $tdk_sgr = $this->get_var('tdk_sgr');
            $lap_tgl = $this->get_var('lap_tgl', date('d-m-Y'));
            $akmar = $this->get_var('akmar');
            $d1 = $this->get_var('d1');
            $d2 = $this->get_var('d2');
            $d3 = $this->get_var('d3');
            $d4 = $this->get_var('d4');
            $d5 = $this->get_var('d5');
            $p1 = $this->get_var('p1');
            $p2 = $this->get_var('p2');
            $p3 = $this->get_var('p3');
            $p4 = $this->get_var('p4');
            $p5 = $this->get_var('p5');
            $dxp = $this->get_var('skor_res_dxp');
            $pet_res = $this->get_var('peta_res');
            $mmiid = $this->get_var('mmiid');
            $ikp_other = $this->get_var('ikp_other');
            $tdk_lan = $this->get_var('tdk_lan');
            $tgl_sel = $this->get_var('tgl_sel', date('d-m-Y'));
            $nurse_id = $this->get_var('nurse_id');

            if ($act) {
                $base->db->BeginTrans();
                $mliid = @intval($this->get_var('mliid'));

                if ($mliid <> 0) {
                    $sql = "UPDATE mutu_list_ikp SET is_show = 'f', mliid_old = $mliid, modify_time = NOW(), modify_id = {$_SESSION['userdata']->pid} WHERE mliid = ".$mliid;
                    $ok = $base->dbQuery($sql);
                }

                $colom = array(
                    'parent_mmiid'  => $parent_mmiid,
                    'ins_other'     => $ins_other,
                    'tdk_sgr'       => $tdk_sgr,
                    'lap_tgl'       => $lap_tgl,
                    'akmar'         => $akmar,
                    'd1'            => $d1,
                    'd2'            => $d2,
                    'd3'            => $d3,
                    'd4'            => $d4,
                    'd5'            => $d5,
                    'p1'            => $p1,
                    'p2'            => $p2,
                    'p3'            => $p3,
                    'p4'            => $p4,
                    'p5'            => $p5,
                    'dxp'           => $dxp,
                    'pet_res'       => $pet_res,
                    'mmiid'         => $mmiid,
                    'ikp_other'     => $ikp_other,
                    'tdk_lan'       => $tdk_lan,
                    'tgl_sel'       => $tgl_sel,
                    'nurse_id'      => $nurse_id,
                );

                $data_rec['ikpdata'] = $colom;
                $data = serialize($data_rec);

                $record = array();
                $record['room_id'] = $room_id;
                $record['tanggal'] = date('d').'-'.$m.'-'.$y;
                $record['data'] = $data;
                $record['mliid_old'] = $mliid;
                $record['create_id'] = $record['modify_id'] = $_SESSION['userdata']->pid;

                $sql = "SELECT * FROM mutu_list_ikp WHERE 1 = 2";
                $rs = $base->dbQuery($sql);
                $newsql = $base->db->GetInsertSQL($rs, $record);
                $ok = $base->dbQuery($newsql);

                if ($base->db->debug) {
                    $base->db->RollBackTrans();
                    die('DEBUG SYSTEM');
                }

                if ($ok) {
                    $base->db->CommitTrans();
                    die('<script language="javascript">window.alert(\'Data Berhasil Diproses !!!\');window.close();window.opener.location.reload();</script>');
                } else {
                    $base->db->RollBackTrans();
                    die('<script language="javascript">window.alert(\'Data Gagal Diproses !!!\');window.history.back();</script>');
                }
            }

            $this->_fill_static_ikp($base, $tpl);
            $this->_fill_dynamic_ikp($base, $dp, $room_id, $m, $y, $tpl);

            if ($mliid <> 0) {
                $sql = "SELECT * FROM mutu_list_ikp WHERE mliid = ".$mliid;
                $rs = $base->dbQuery($sql);

                if (!$rs->EOF) {
                    $data_rec = unserialize($rs->fields['data']);
                    $data = $data_rec['ikpdata'];

                    $parent_mmiid = $data['parent_mmiid'];
                    $ins_other = $data['ins_other'];
                    $tdk_sgr = $data['tdk_sgr'];
                    $lap_tgl = $data['lap_tgl'];
                    $akmar = $data['akmar'];
                    $d1 = $data['d1'];
                    $d2 = $data['d2'];
                    $d3 = $data['d3'];
                    $d4 = $data['d4'];
                    $d5 = $data['d5'];
                    $p1 = $data['p1'];
                    $p2 = $data['p2'];
                    $p3 = $data['p3'];
                    $p4 = $data['p4'];
                    $p5 = $data['p5'];
                    $dxp = $data['dxp'];
                    $pet_res = $data['pet_res'];
                    $mmiid = $data['mmiid'];
                    $ikp_other = $data['ikp_other'];
                    $tdk_lan = $data['tdk_lan'];
                    $dxp = $data['dxp'];
                    $tgl_sel = $data['tgl_sel'];
                    $nurse_id = $data['nurse_id'];
                }
            }

            $sqlp = "SELECT nama_ikp, mmiid FROM mutu_mst_ikp WHERE is_aktif IS TRUE AND COALESCE(parent_mmiid, 0) = 0 ORDER BY mmiid";
            $rsp = $base->dbQuery($sqlp);

            $sqlm = "SELECT a.nama_ikp, a.mmiid, a.parent_ikp
                    FROM (SELECT TRIM(COALESCE(a.kode, '') || ' ' || a.nama_ikp) AS nama_ikp, a.mmiid, b.nama_ikp AS parent_ikp
                        FROM mutu_mst_ikp a, mutu_mst_ikp b
                        WHERE b.mmiid = a.parent_mmiid AND a.is_aktif IS TRUE AND a.mmiid <> 127
                        UNION
                        SELECT TRIM(COALESCE(a.kode, '') || ' ' || a.nama_ikp) AS nama_ikp, a.mmiid, b.nama_ikp AS parent_ikp
                        FROM mutu_mst_ikp a, mutu_mst_ikp b
                        WHERE b.mmiid = a.parent_mmiid AND a.is_aktif IS TRUE AND a.mmiid = 127) a
                    ORDER BY a.mmiid";
            $rsm = $base->dbQuery($sqlm);

            $sqln = "SELECT nama, pid FROM list_perawat WHERE is_dead IS FALSE AND is_discharged IS FALSE ORDER BY nama";
            $rsn = $base->dbQuery($sqln);

            $tpl->assign(array(
                'TITLE'         => $base->getLang('LIHAT TABEL INSIDEN KESELAMATAN PASIEN ( IKP )'),
                'VMLIID'        => $mliid,
                'NURSE_ID'      => $_SESSION['userdata']->pid,
                'CBJENINS'      => $rsp->getMenu2('parent_mmiid', $parent_mmiid, true, false, 0, 'class="parent_mmiid" id="parent_mmiid" onchange="showOther();"'),
                'VINS_OTHER'    => $ins_other,
                'VTDK_SGR'      => $tdk_sgr,
                'VLAPO_DATE'    => $lap_tgl,
                'VAKMAR'        => $akmar,
                'CHKD1'         => ($d1 == 1) ? 'checked=checked' : '',
                'CHKD2'         => ($d2 == 2) ? 'checked=checked' : '',
                'CHKD3'         => ($d3 == 3) ? 'checked=checked' : '',
                'CHKD4'         => ($d4 == 4) ? 'checked=checked' : '',
                'CHKD5'         => ($d5 == 5) ? 'checked=checked' : '',
                'CHKP1'         => ($p1 == 1) ? 'checked=checked' : '',
                'CHKP2'         => ($p2 == 2) ? 'checked=checked' : '',
                'CHKP3'         => ($p3 == 3) ? 'checked=checked' : '',
                'CHKP4'         => ($p4 == 4) ? 'checked=checked' : '',
                'CHKP5'         => ($p5 == 5) ? 'checked=checked' : '',
                'VDXP'          => $dxp,
                'VPETRES'       => $pet_res,
                'CBIKP'         => $rsm->getMenu3('mmiid', $mmiid, true, false, 1, 'class="textbox" id="mmiid" onchange="showOther(1);"'),
                'VIKP_OTHER'    => $ikp_other,
                'VTDK_LAN'      => $tdk_lan,
                'VTGL_SEL'      => $tgl_sel,
                'CBNURSE'       => $rsn->getMenu2('nurse_id', $nurse_id, true, false, 0, 'class="textbox" id="nurse_id"'),
            ));

            $this->tpl = $tpl;
        } /*}}}*/

        function sub_mutu_list_kmkp ($base) /*{{{*/
        {
            #if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

            $tpl = $base->_get_tpl('mutu_list_kmkp.html');

            $is_excel = $this->get_var('is_excel');
            $is_print = $this->get_var('is_print');
            if ($is_excel=='yes') {
                header('content-type: application/vnd.ms-excel');
                header('Content-Disposition: attachment; filename=mutu_list_kmkp.xls');
                $tpl = $base->_get_tpl('mutu_list_kmkp_prn.html');

                // CSS. dadan 2006-08-31
                $filename   = $base->kcfg['basedir']."/images/style.css";
                $fd         = fopen ($filename, "r");
                $css        = fread ($fd, filesize ($filename));
                fclose ($fd);
                $tpl->assign('STYLE.CSS', $css);

                $tpl->defineDynamicBlock('XLSHIDE');
                $tpl->assign('XLSHIDE', '');
            } elseif ($is_print=='yes')
                $tpl = $base->_get_tpl('mutu_list_kmkp_prn.html');

            $dp = New Dateparse;
            $tpl->defineDynamicBlock('tgl');
            $y = $this->get_var('y', date('Y'));
            $m = $this->get_var('m', date('m'));
            $room_id = $this->get_var('room_id', 'BAYI');

            $day = @intval(date('t', strtotime("01-".$m."-".$y)));  
            for ($i = 1; $i <= $day; $i++) { 
                $tpl->assignDynamic('tgl', array(
                    'VTGL'  => $i,
                ));

                $tpl->parseConcatDynamic('tgl');
            }

            $sql = "SELECT * FROM mutu_mst_kmkp WHERE is_aktif IS TRUE ORDER BY mmkid";
            $rs = $base->dbQuery($sql);

            $tpl->defineDynamicBlock('row');
            $colrow = $day+2;
            if ($rs->EOF)
                $tpl->assign('row', '<tr><td colspan="'.$colrow.'" align="center">Data Tidak Ditemukan</td></tr>');

            $no = 1;
            while (!$rs->EOF) {
                $bulan = ($m < 10) ? "0".@intval($m) : $m;
                if ($rs->fields['is_manual'] == 't')
                    $sqlj = "SELECT a.mmkid, a.room_id, DATE_PART('day', a.tanggal) AS tgl, a.jumlah AS jml, COALESCE(a.mandiri, 0) AS mandiri, COALESCE(a.parsial_care, 0) AS parsial_care,
                                COALESCE(a.total_care, 0) AS total_care, COALESCE(a.intensive_care, 0) AS intensive_care, format_rm(a.pid) || ' ' || get_name(a.pid) AS nama_pasien,
                                b.date_birth AS tgl_lhr, a.diagnosa, a.hasil
                            FROM mutu_list_kmkp a
                            LEFT JOIN person b ON (a.pid = b.pid)
                            WHERE a.is_show IS TRUE AND TO_CHAR(a.tanggal, 'MM-YYYY') = '$bulan-$y' AND a.mmkid = {$rs->fields['mmkid']} AND a.room_id = '$room_id'
                            ORDER BY DATE_PART('day', a.tanggal), get_name(a.pid)";
                else {
                    if ($rs->fields['mmkid'] == 1)
                        $sqlj = "SELECT 1 AS mmkid, DATE_PART('day', a.tgl_kajian_score) AS tgl, COUNT(a.kpnnid) AS jml
                                FROM kajian_patient_nurse_nyeri a
                                INNER JOIN regpatient b ON (b.regpid = a.regpid)
                                INNER JOIN vhotel_allbed c ON (c.hbid = b.current_bed_nr)
                                WHERE b.is_inpatient IS TRUE AND TO_CHAR(tgl_kajian_score, 'MM-YYYY') = '$bulan-$y' AND c.hrid IN ($room_id)
                                GROUP BY DATE_PART('day', a.tgl_kajian_score)";
                    elseif ($rs->fields['mmkid'] == 2)
                        $sqlj = "SELECT 2 AS mmkid, DATE_PART('day', a.dead_time) AS tgl, COUNT(a.regpid) AS jml
                                FROM regpatient a
                                INNER JOIN vhotel_allbed b ON (b.hbid = a.current_bed_nr)
                                WHERE a.is_inpatient IS TRUE AND TO_CHAR(a.dead_time, 'MM-YYYY') = '$bulan-$y' AND b.hrid IN ($room_id)
                                GROUP BY DATE_PART('day', a.dead_time)";
                    elseif ($rs->fields['mmkid'] == 5)
                        $sqlj = "SELECT 5 AS mmkid, aa.tgl, COUNT(aa.regpid) AS jml
                                FROM (SELECT DATE_PART('day', a.tgl_tindakan) AS tgl, a.regpid
                                    FROM hemodialisa_tindakan_list a
                                    INNER JOIN regpatient b ON (b.regpid = a.regpid)
                                    INNER JOIN vhotel_allbed c ON (c.hbid = b.current_bed_nr)
                                    WHERE b.is_inpatient IS TRUE AND TO_CHAR(a.tgl_tindakan, 'MM-YYYY') = '$bulan-$y' AND c.hrid IN ($room_id)
                                    GROUP BY DATE_PART('day', a.tgl_tindakan), a.ptid, a.regpid) aa
                                GROUP BY aa.tgl";
                }

                $rsj = $base->dbQuery($sqlj);

                if ($rsj->EOF)
                    $variabel = array();

                $trisi = '';
                while (!$rsj->EOF) {
                    $variabel[$rsj->fields['mmkid']][$rsj->fields['tgl']] += $rsj->fields['jml'];
                    $tanggal = $y.'-'.$m.'-'.$rsj->fields['tgl'];
                    if ($rs->fields['mmkid'] == 4)
                        $trisi .= '<tr>
                                        <td align="center">'.$dp->dbtstamp2stringina($tanggal).'</td>
                                        <td align="center">'.$this->_get_room_name($base, $room_id).'</td>
                                        <td align="center">'.$rsj->fields['mandiri'].'</td>
                                        <td align="center">'.$rsj->fields['parsial_care'].'</td>
                                        <td align="center">'.$rsj->fields['total_care'].'</td>
                                        <td align="center">'.$rsj->fields['intensive_care'].'</td>
                                    </tr>';
                    elseif ($rs->fields['mmkid'] == 8)
                        $trisi .= '<tr>
                                        <td align="center">'.$dp->dbtstamp2stringina($tanggal).'</td>
                                        <td>'.$rsj->fields['nama_pasien'].'</td>
                                        <td align="center">'.$dp->dbtstamp2stringina($rsj->fields['tgl_lhr']).'</td>
                                        <td>'.$rsj->fields['diagnosa'].'</td>
                                        <td align="center">'.$rsj->fields['hasil'].'</td>
                                    </tr>';

                    $totman += $rsj->fields['mandiri'];
                    $totpar += $rsj->fields['parsial_care'];
                    $totota += $rsj->fields['total_care'];
                    $totint += $rsj->fields['intensive_care'];

                    $rsj->MoveNext();
                }

                if ($variabel) {
                    foreach ($variabel as $myid => $myjum) {
                        for ($i = 1; $i <= $day; $i++) {
                            $tgl = date('d-m-Y', strtotime($i.'-'.$m.'-'.$y));
                            $jumlah = ($myjum[$i]) ? $myjum[$i] : 0;
                            $jumlah = ($rs->fields['is_manual'] == 't' && $is_excel == '' && $is_print == '') ? '<a href="#" onclick="viewData('.$rs->fields['mmkid'].', \''.$room_id.'\', \''.$tgl.'\')";>'.$jumlah.'</a>' : $jumlah;
                            $jmlbln .= '<td align="center">'.$jumlah.'</td>';
                        }
                    }
                } else {
                    for ($i = 1; $i <= $day; $i++) {
                        $tgl = date('d-m-Y', strtotime($i.'-'.$m.'-'.$y));
                        $jumlah = ($rs->fields['is_manual'] == 't' && $is_excel == '' && $is_print == '') ? '<a href="#" onclick="viewData('.$rs->fields['mmkid'].', \''.$room_id.'\', \''.$tgl.'\')";>0</a>' : 0;
                        $jmlbln .= '<td align="center">'.$jumlah.'</td>';
                    }
                }

                $trlist = '';
                if ($rs->fields['mmkid'] == 4)
                    $trlist = '<tr>
                                    <td colspan="'.$colrow.'">
                                        <table width="90%" style="margin-left: 77px;">
                                            <thead>
                                                <tr>
                                                    <th width="5%">'.$base->getLang('Tanggal').'</th>
                                                    <th width="10%">'.$base->getLang('Ruangan').'</th>
                                                    <th width="5%">'.$base->getLang('Mandiri').'</th>
                                                    <th width="5%">'.$base->getLang('Parsial Care').'</th>
                                                    <th width="5%">'.$base->getLang('Total Care').'</th>
                                                    <th width="5%">'.$base->getLang('Intensive Care').'</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                '.$trisi.'
                                            </tbody>
                                            <tfooter>
                                                <td colspan="2" align="right"><b>'.$base->getLang('JUMLAH').'</b></td>
                                                <td align="center"><b>'.$totman.'</b></td>
                                                <td align="center"><b>'.$totpar.'</b></td>
                                                <td align="center"><b>'.$totota.'</b></td>
                                                <td align="center"><b>'.$totint.'</b></td>
                                            </tfooter>
                                        </table>
                                    </td>
                                </tr>';
                elseif ($rs->fields['mmkid'] == 8)
                    $trlist = '<tr>
                                    <td colspan="'.$colrow.'">
                                        <table width="90%" style="margin-left: 77px;">
                                            <thead>
                                                <tr>
                                                    <th width="5%">'.$base->getLang('Tanggal').'</th>
                                                    <th width="5%">'.$base->getLang('Nama').'</th>
                                                    <th width="10%">'.$base->getLang('Tanggal Lahir').'</th>
                                                    <th width="5%">'.$base->getLang('Diagnosa').'</th>
                                                    <th width="5%">'.$base->getLang('Hasil').'</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                '.$trisi.'
                                            </tbody>
                                        </table>
                                    </td>
                                </tr>';

                $tpl->assignDynamic('row', array(
                    'VNO'   => $no++,
                    'VVAR'  => $rs->fields['nama_kmkp'],
                    'VCOL'  => (($rs->fields['mmkid'] == 4 || $rs->fields['mmkid'] == 8) && ($is_excel == 'yes' || $is_print == 'yes')) ? 'colspan="'.($colrow-1).'"' : '',
                    'VJML'  => (($rs->fields['mmkid'] == 4 || $rs->fields['mmkid'] == 8) && ($is_excel == 'yes' || $is_print == 'yes')) ? '' : $jmlbln,
                    'VLIST' => $trlist,
                ));

                unset($variabel);
                $jmlbln = '';

                $tpl->parseConcatDynamic('row');
                $rs->MoveNext();
            }

            $this->_infors($base, $tpl);
            $tpl->assign(array(
                'TITLE' => $base->getLang('List KMKP'),
                'PERIODE'   => $base->getLang('Periode'),
                'CBBLN'     => '<select name="m" id="m">'.$dp->get_combo_option_month_long($m)."</select>",
                'VBLN'      => $this->_get_month($m),
                'CBTHN'     => '<select name="y" id="y">'.$dp->get_combo_option_year($y, 2016, date('Y')).'</select>',
                'VTHN'      => $y,
                'ROOM'      => $base->getLang('Ruangan'),
                'CBROOM'    => $this->_get_room_name($base, $room_id, 'combo'),
                'VROOM'     => $this->_get_room_name($base, $room_id),
                'VIEW'      => $base->getLang('View'),
                'NO'        => $base->getLang('No'),
                'VAR'       => $base->getLang('Variabel'),
                'TGL'       => $base->getLang('Tanggal'),
                'VCOLS'     => $day,
                'SID'       => MYSID,
            ));

            $this->tpl = $tpl;
        } /*}}}*/

        function sub_mutu_list_kmkp_add ($base)/*{{{*/
        {
            #if ($_SESSION['userdata']->pid==1) $base->db->debug = true;

            $mmkid = @intval($this->get_var('mmkid'));

            switch ($mmkid){
                case 4:
                    $this->sub_mutu_list_kmkp_4_add($base);
                    break;
                case 8:
                    $this->sub_mutu_list_kmkp_8_add($base);
                    break;
                default:
                    $this->sub_mutu_list_kmkp_other_add($base);
                    break;
            }
        }/*{{{*/

        function sub_mutu_list_kmkp_4_add ($base) /*{{{*/
        {
            #if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

            $tpl = $base->_get_tpl('mutu_list_kmkp_4_add.html');

            $dp = New Dateparse;
            $tpl->defineDynamicBlock('row');
            $mmkid = @intval($this->get_var('mmkid'));
            $room_id = @intval($this->get_var('room_id'));
            $tgl = $this->get_var('tgl', date('d-m-Y'));
            $act = $this->get_var('act');

            if ($act) {
                $base->db->BeginTrans();
                $mlkid = @intval($this->get_var('mlkid'));

                if ($mlkid <> 0) {
                    $sql = "UPDATE mutu_list_kmkp SET is_show = 'f', modify_time = NOW(), modify_id = {$_SESSION['userdata']->pid} WHERE mlkid = ".$mlkid;
                    $ok = $base->dbQuery($sql);
                }

                $record = array();
                $record['mmkid'] = $mmkid;
                $record['tanggal'] = $tgl;
                $record['room_id'] = $room_id;
                $record['jumlah'] = $this->get_var('mandiri')+$this->get_var('parsial')+$this->get_var('total')+$this->get_var('intensive');
                $record['mandiri'] = $this->get_var('mandiri');
                $record['parsial_care'] = $this->get_var('parsial');
                $record['total_care'] = $this->get_var('total');
                $record['intensive_care'] = $this->get_var('intensive');
                $record['create_id'] = $record['modify_id'] = $_SESSION['userdata']->pid;

                $sql = "SELECT * FROM mutu_list_kmkp WHERE 1 = 2";
                $rs = $base->dbQuery($sql);
                $newsql = $base->db->GetInsertSQL($rs, $record);
                $ok = $base->dbQuery($newsql);

                if ($base->db->debug) {
                    $base->db->RollBackTrans();
                    die('DEBUG SYSTEM');
                }

                if ($ok) {
                    $base->db->CommitTrans();
                    die('<script language="javascript">window.alert(\'Data Berhasil Diproses !!!\');window.close();window.opener.location.reload();</script>');
                } else {
                    $base->db->RollBackTrans();
                    die('<script language="javascript">window.alert(\'Data Gagal Diproses !!!\');window.history.back();</script>');
                }
            }

            $sql = "SELECT a.mmkid, a.nama_kmkp AS var, COALESCE(b.mlkid, 0) AS mlkid, b.tanggal AS tgl, b.room_id, b.create_time AS tglc, b.modify_time AS tgle, 
                        get_name(b.modify_id) AS user, COALESCE(b.is_show, 't') AS is_show, COALESCE(b.jumlah, 0) AS jumlah, COALESCE(b.mandiri, 0) AS mandiri, COALESCE(b.parsial_care, 0) AS parsial_care,
                        COALESCE(b.total_care, 0) AS total_care, COALESCE(b.intensive_care, 0) AS intensive_care
                    FROM mutu_mst_kmkp a
                    LEFT JOIN mutu_list_kmkp b ON (a.mmkid = b.mmkid AND b.room_id = '$room_id' AND DATE(b.tanggal) = '$tgl')
                    WHERE a.is_aktif IS TRUE AND a.is_manual IS TRUE AND a.mmkid = $mmkid
                    ORDER BY COALESCE(b.is_show, 't') DESC, b.modify_time DESC LIMIT 6";
            $rs = $base->dbQuery($sql);

            $no = 1;
            while (!$rs->EOF) {
                if ($rs->fields['is_show'] == 't') {
                    $variabel = $rs->fields['var'];
                    $mlkid = $rs->fields['mlkid'];
                    $mandiri = $rs->fields['mandiri'];
                    $parsial = $rs->fields['parsial_care'];
                    $total_care = $rs->fields['total_care'];
                    $intensive = $rs->fields['intensive_care'];
                } else {
                    $history = true;
                    $tpl->assignDynamic('row', array(
                        'VNO'       => $no++,
                        'VTGLE'     => $dp->dbtstamp2stringina(date('Y-m-d', strtotime($rs->fields['tgle']))).' '.date('h:i', strtotime($rs->fields['tgle'])),
                        'VUSERE'    => $rs->fields['user'],
                        'VTGL'      => $dp->dbtstamp2stringina(date('Y-m-d', strtotime($rs->fields['tgl']))).' '.date('h:i', strtotime($rs->fields['tglc'])),
                        'VMANE'     => $rs->fields['mandiri'],
                        'VPARE'     => $rs->fields['parsial_care'],
                        'VTOTE'     => $rs->fields['total_care'],
                        'VINTE'     => $rs->fields['intensive_care'],
                    ));

                    $tot_mandiri += $rs->fields['mandiri'];
                    $tot_parsial += $rs->fields['parsial_care'];
                    $tot_total_care += $rs->fields['total_care'];
                    $tot_insentive += $rs->fields['intensive_care'];

                    $tpl->parseConcatDynamic('row');
                }

                $rs->MoveNext();
            }

            if (!$history)
                $tpl->assign('row', '<tr><td colspan="9" align="center">Data Tidak Ditemukan</td></tr>');

            $tpl->assign(array(
                'TITLE'     => $base->getLang('Lihat Jumlah (').$variabel.')',
                'VAR'       => $base->getLang('Variabel'),
                'VVAR'      => $variabel,
                'VMMKID'    => $mmkid,
                'VMLKID'    => $mlkid,
                'ROOM'      => $base->getLang('Ruangan'),
                'VROOM'     => $this->_get_room_name($base, $room_id),
                'VROOMID'   => $room_id,
                'TGL'       => $base->getLang('Tanggal'),
                'VTGL'      => $tgl,
                'VTG'       => $dp->dbtstamp2stringina(date('Y-m-d', strtotime($tgl))),
                'MAN'       => $base->getLang('Mandiri'),
                'VMAN'      => $mandiri,
                'PAR'       => $base->getLang('Parsial Care'),
                'VPAR'      => $parsial,
                'TOT'       => $base->getLang('Total Care'),
                'VTOT'      => $total_care,
                'INT'       => $base->getLang('Intensive Care'),
                'VINT'      => $intensive,
                'SUBTITLE'  => $base->getLang('History 5 Jumlah (').$variabel.')',
                'NO'        => $base->getLang('No'),
                'TGLE'      => $base->getLang('Tanggal Edit'),
                'USERE'     => $base->getLang('User Edit'),
                'JUM'       => $base->getLang('Jumlah'),
                'VTOTMAN'   => $tot_mandiri,
                'VTOTPAR'   => $tot_parsial,
                'VTOTOT'    => $tot_total_care,
                'VTOTINT'   => $tot_insentive,
                'SAVE'      => $base->getLang('Simpan'),
                'CLOSE'     => $base->getLang('Tutup'),
                'SID'       => MYSID,
            ));

            $this->tpl = $tpl;
        } /*}}}*/

        function sub_mutu_list_kmkp_8_add ($base) /*{{{*/
        {
            #if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

            $tpl = $base->_get_tpl('mutu_list_kmkp_8_add.html');

            $dp = New Dateparse;
            $tpl->defineDynamicBlock(array('row', 'row2'));
            $mmkid = @intval($this->get_var('mmkid'));
            $room_id = @intval($this->get_var('room_id'));
            $tgl = $this->get_var('tgl', date('d-m-Y'));
            $act = $this->get_var('act');

            if ($act) {
                $base->db->BeginTrans();
                $mlkid = $this->get_var('mlkid');
                $pid = $this->get_var('pid');
                $diagnosa = $this->get_var('diagnosa');
                $hasil = $this->get_var('hasil');
                $userid = $_SESSION['userdata']->pid;

                $sqli[] = "UPDATE mutu_list_kmkp SET is_show = 'f', modify_time = NOW(), modify_id = $userid WHERE mmkid = $mmkid AND room_id = '$room_id' AND DATE(tanggal) = '$tgl'";

                foreach ($pid as $k => $v) {
                    $sqli[] = "INSERT INTO mutu_list_kmkp (mmkid, room_id, tanggal, jumlah, pid, diagnosa, hasil, create_id, modify_id)
                                VALUES ($mmkid, '$room_id', '$tgl', 1, $v, '$diagnosa[$k]', '$hasil[$k]', $userid, $userid)";
                }

                $ret = $base->array_trans_execute($sqli, false);

                if ($base->db->debug) {
                    $base->db->RollBackTrans();
                    die('DEBUG SYSTEM');
                }

                if ($ret == '') {
                    $base->db->CommitTrans();
                    die('<script language="javascript">window.alert(\'Data Berhasil Diproses !!!\');window.close();window.opener.location.reload();</script>');
                } else {
                    $base->db->RollBackTrans();
                    die('<script language="javascript">window.alert(\'Data Gagal Diproses !!!\');window.history.back();</script>');
                }
            }

            $sql = "SELECT a.mmkid, a.nama_kmkp AS var, COALESCE(b.mlkid, 0) AS mlkid, b.tanggal AS tgl, b.room_id, b.create_time AS tglc, 
                        b.modify_time AS tgle, get_name(b.modify_id) AS user, COALESCE(b.is_show, 't') AS is_show, b.pid, get_name(b.pid) AS nama_pasien, c.date_birth, b.diagnosa, b.hasil
                    FROM mutu_mst_kmkp a
                    LEFT JOIN mutu_list_kmkp b ON (a.mmkid = b.mmkid AND b.room_id = '$room_id' AND DATE(b.tanggal) = '$tgl')
                    LEFT JOIN person c ON (b.pid = c.pid)
                    WHERE a.is_aktif IS TRUE AND a.is_manual IS TRUE AND a.mmkid = $mmkid
                    ORDER BY COALESCE(b.is_show, 't') DESC, b.modify_time";
            $rs = $base->dbQuery($sql);

            $no = 1;
            while (!$rs->EOF) {
                if ($rs->fields['is_show'] == 't') {
                    $list = ($rs->fields['mlkid'] == 0) ? false : true;
                    $variabel = $rs->fields['var'];

                    $tpl->assignDynamic('row', array(
                        'VPID'          => $rs->fields['pid'],
                        'VNAMA_PASIEN'  => $this->get_medical_record_id($rs->fields['pid']).' '.$rs->fields['nama_pasien'],
                        'VTGL_LHR'      => $dp->dbtstamp2stringina($rs->fields['date_birth']),
                        'VDIAG'         => $rs->fields['diagnosa'],
                        'VHAS'          => $rs->fields['hasil'],
                        'VMLKID'        => $rs->fields['mlkid'],
                    ));

                    $tpl->parseConcatDynamic('row');
                } else {
                    $history = true;
                    $tpl->assignDynamic('row2', array(
                        'VNOH'      => $no++,
                        'VTGLEH'    => $dp->dbtstamp2stringina(date('Y-m-d', strtotime($rs->fields['tgle']))).' '.date('h:i', strtotime($rs->fields['tgle'])),
                        'VUSEREH'   => $rs->fields['user'],
                        'VTGLH'     => $dp->dbtstamp2stringina(date('Y-m-d', strtotime($rs->fields['tgl']))).' '.date('h:i', strtotime($rs->fields['tglc'])),
                        'VNAMAH'    => $this->get_medical_record_id($rs->fields['pid']).' '.$rs->fields['nama_pasien'],
                        'VTGL_LHRH' => $dp->dbtstamp2stringina($rs->fields['date_birth']),
                        'VDIAGH'    => $rs->fields['diagnosa'],
                        'VHASILH'   => $rs->fields['hasil'],
                    ));

                    $tpl->parseConcatDynamic('row2');
                }

                $rs->MoveNext();
            }

            if (!$list)
                $tpl->assign('row', '');

            if (!$history)
                $tpl->assign('row2', '');

            $tpl->assign(array(
                'TITLE'     => $base->getLang('Lihat Jumlah (').$variabel.')',
                'VAR'       => $base->getLang('Variabel'),
                'VVAR'      => $variabel,
                'VMMKID'    => $mmkid,
                'ROOM'      => $base->getLang('Ruangan'),
                'VROOM'     => $this->_get_room_name($base, $room_id),
                'VROOMID'   => $room_id,
                'TGL'       => $base->getLang('Tanggal'),
                'VTGL'      => $tgl,
                'VTG'       => $dp->dbtstamp2stringina(date('Y-m-d', strtotime($tgl))),
                'CARPAS'    => $base->getLang('Cari Pasien'),
                'SUBTITLE'  => $base->getLang('List Pasien (').$variabel.')',
                'NO'        => $base->getLang('No'),
                'NAMA'      => $base->getLang('Nama Pasien'),
                'TGL_LHR'   => $base->getLang('Tanggal Lahir'),
                'DIAG'      => $base->getLang('Diagnosa'),
                'HASIL'     => $base->getLang('Hasil'),
                'SUBTITLE2' => $base->getLang('History 5 Pasien (').$variabel.')',
                'TGLH'      => $base->getLang('Tanggal Edit'),
                'USERH'     => $base->getLang('User Edit'),
                'SAVE'      => $base->getLang('Simpan'),
                'CLOSE'     => $base->getLang('Tutup'),
                'SID'       => MYSID,
            ));

            $this->tpl = $tpl;
        } /*}}}*/

        function sub_mutu_list_kmkp_other_add ($base) /*{{{*/
        {
            #if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

            $tpl = $base->_get_tpl('mutu_list_kmkp_other_add.html');

            $dp = New Dateparse;
            $tpl->defineDynamicBlock('row');
            $mmkid = @intval($this->get_var('mmkid'));
            $room_id = @intval($this->get_var('room_id'));
            $tgl = $this->get_var('tgl', date('d-m-Y'));
            $act = $this->get_var('act');

            if ($act) {
                $base->db->BeginTrans();

                $mlkid = @intval($this->get_var('mlkid'));

                if ($mlkid <> 0) {
                    $sql = "UPDATE mutu_list_kmkp SET is_show = 'f', modify_time = NOW(), modify_id = {$_SESSION['userdata']->pid} WHERE mlkid = ".$mlkid;
                    $ok = $base->dbQuery($sql);
                }

                $record = array();
                $record['mmkid'] = $mmkid;
                $record['tanggal'] = $tgl;
                $record['room_id'] = $room_id;
                $record['jumlah'] = $this->get_var('jumlah');
                $record['create_id'] = $record['modify_id'] = $_SESSION['userdata']->pid;

                $sql = "SELECT * FROM mutu_list_kmkp WHERE 1 = 2";
                $rs = $base->dbQuery($sql);
                $newsql = $base->db->GetInsertSQL($rs, $record);
                $ok = $base->dbQuery($newsql);

                if ($base->db->debug) {
                    $base->db->RollBackTrans();
                    die('DEBUG SYSTEM');
                }

                if ($ok) {
                    $base->db->CommitTrans();
                    die('<script language="javascript">window.alert(\'Data Berhasil Diproses !!!\');window.close();window.opener.location.reload();</script>');
                } else {
                    $base->db->RollBackTrans();
                    die('<script language="javascript">window.alert(\'Data Gagal Diproses !!!\');window.history.back();</script>');
                }
            }

            $sql = "SELECT a.mmkid, a.nama_kmkp AS var, COALESCE(b.mlkid, 0) AS mlkid, b.tanggal AS tgl, b.create_time AS tglc, b.modify_time AS tgle, get_name(b.modify_id) AS user,
                        COALESCE(b.is_show, 't') AS is_show, COALESCE(b.jumlah, 0) AS jumlah
                    FROM mutu_mst_kmkp a
                    LEFT JOIN mutu_list_kmkp b ON (a.mmkid = b.mmkid AND b.room_id = '$room_id' AND DATE(b.tanggal) = '$tgl')
                    WHERE a.is_aktif IS TRUE AND a.is_manual IS TRUE AND a.mmkid = $mmkid
                    ORDER BY COALESCE(b.is_show, 't') DESC, b.modify_time DESC LIMIT 6";
            $rs = $base->dbQuery($sql);

            $no = 1;
            while (!$rs->EOF) {
                if ($rs->fields['is_show'] == 't') {
                    $variabel = $rs->fields['var'];
                    $mlkid = $rs->fields['mlkid'];
                    $jumlah = $rs->fields['jumlah'];
                } else {
                    $history = true;
                    $tpl->assignDynamic('row', array(
                        'VNO'       => $no++,
                        'VTGL'      => $dp->dbtstamp2stringina(date('Y-m-d', strtotime($rs->fields['tgl']))).' '.date('h:i', strtotime($rs->fields['tglc'])),
                        'VTGLE'     => $dp->dbtstamp2stringina(date('Y-m-d', strtotime($rs->fields['tgle']))).' '.date('h:i', strtotime($rs->fields['tgle'])),
                        'VUSERE'    => $rs->fields['user'],
                        'VJMLE'     => $rs->fields['jumlah'],
                    ));

                    $tpl->parseConcatDynamic('row');
                }

                $rs->MoveNext();
            }

            if (!$history)
                $tpl->assign('row', '<tr><td colspan="5" align="center">Data Tidak Ditemukan</td></tr>');

            $tpl->assign(array(
                'TITLE'     => $base->getLang('Lihat Jumlah (').$variabel.')',
                'VAR'       => $base->getLang('Variabel'),
                'VVAR'      => $variabel,
                'VMMKID'    => $mmkid,
                'ROOM'      => $base->getLang('Ruangan'),
                'VROOM'     => $this->_get_room_name($base, $room_id),
                'VROOMID'   => $room_id,
                'TGL'       => $base->getLang('Tanggal'),
                'VTGL'      => $tgl,
                'VTG'       => $dp->dbtstamp2stringina(date('Y-m-d', strtotime($tgl))),
                'JML'       => $base->getLang('Jumlah'),
                'VMLKID'    => $mlkid,
                'VJML'      => $jumlah,
                'SUBTITLE'  => $base->getLang('History 5 Jumlah (').$variabel.')',
                'NO'        => $base->getLang('No'),
                'TGLE'      => $base->getLang('Tanggal Edit'),
                'USERE'     => $base->getLang('User Edit'),
                'SAVE'      => $base->getLang('Simpan'),
                'CLOSE'     => $base->getLang('Tutup'),
                'SID'       => MYSID,
            ));

            $this->tpl = $tpl;
        } /*}}}*/

        function sub_mutu_laporan_hasil_surveilans ($base) /*{{{*/
        {
            #if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

            $tpl = $base->_get_tpl('mutu_laporan_hasil_surveilans.html');

            $is_excel = $this->get_var('is_excel');
            $is_print = $this->get_var('is_print');
            if ($is_excel=='yes') {
                header('content-type: application/vnd.ms-excel');
                header('Content-Disposition: attachment; filename=mutu_laporan_hasil_surveilans.xls');
                $tpl = $base->_get_tpl('mutu_laporan_hasil_surveilans_prn.html');

                // CSS. dadan 2006-08-31
                $filename   = $base->kcfg['basedir']."/images/style.css";
                $fd         = fopen ($filename, "r");
                $css        = fread ($fd, filesize ($filename));
                fclose ($fd);
                $tpl->assign('STYLE.CSS', $css);

                $tpl->defineDynamicBlock('XLSHIDE');
                $tpl->assign('XLSHIDE', '');
            } elseif ($is_print=='yes')
                $tpl = $base->_get_tpl('mutu_laporan_hasil_surveilans_prn.html');

            $dp = New Dateparse;
            $tpl->defineDynamicBlock('row');
            $y = $this->get_var('y', date('Y'));
            $room_id = $this->get_var('room_id', 'BAYI');

            $sql = "SELECT a.room_id, DATE_PART('month', a.tanggal) AS bln, COALESCE(b.mmpid, 0) AS mmpid, a.data, b.jumlah, a.type
                    FROM mutu_list_ppi a
                    LEFT JOIN mutu_list_ppi_d b ON (a.mlpid = b.mlpid)
                    WHERE a.is_show IS TRUE AND COALESCE(b.is_show, 't') IS TRUE AND DATE_PART('year', a.tanggal) = '$y' AND a.room_id = '$room_id'";
            $rs = $base->dbQuery($sql);

            if ($rs->EOF)
                $record = array();

            while (!$rs->EOF) {
                $data_rec = unserialize($rs->fields['data']);
                $data = $data_rec['ppi_form_sh_ido'];

                if ($rs->fields['mmpid'] <> 0){
                    if ($rs->fields['mmpid'] == 3 || $rs->fields['mmpid'] == 21)
                        $record['TB'][$rs->fields['bln']] += $rs->fields['jumlah'];
                    elseif ($rs->fields['mmpid'] == 4 && ($rs->fields['room_id'] == 'ICU' || $rs->fields['room_id'] == 'NICU' || $rs->fields['room_id'] == 'PICU'))
                        $record['IVL'][$rs->fields['bln']] += $rs->fields['jumlah'];
                    elseif ($rs->fields['mmpid'] == 5 && ($rs->fields['room_id'] == 'ICU' || $rs->fields['room_id'] == 'NICU' || $rs->fields['room_id'] == 'PICU'))
                        $record['CVL'][$rs->fields['bln']] += $rs->fields['jumlah'];
                    elseif ($rs->fields['mmpid'] == 12)
                        $record['HAP'][$rs->fields['bln']] += $rs->fields['jumlah'];
                    else
                        $record[$rs->fields['mmpid']][$rs->fields['bln']] += $rs->fields['jumlah'];
                }

                if ($data['jo_1'] == 'B')
                    $record['B'][$rs->fields['bln']] += 1;

                if ($data['jo_2'] == 'BT')
                    $record['BT'][$rs->fields['bln']] += 1;

                if ($data['jo_3'] == 'T')
                    $record['T'][$rs->fields['bln']] += 1;

                if ($data['jo_4'] == 'K')
                    $record['K'][$rs->fields['bln']] += 1;

                if ($rs->fields['type'] == 2)
                    $record['IDO'][$rs->fields['bln']] += 1;

                $rs->MoveNext();
            }

            $bulan = array("none", "Januari", "Februari", "Maret", "April", "Mei", "Juni", "Juli", "Agustus", "September", "Oktober", "November", "Desember");
            for ($i = 1; $i <= 12; $i++) {
                $cvl = ($record['CVL'][$i]) ? $record['CVL'][$i] : 0;
                $iadp = ($record[8][$i]) ? $record[8][$i] : 0;

                $pleb = ($record[11][$i]) ? $record[11][$i] : 0;
                $ivl = ($record['IVL'][$i]) ? $record['IVL'][$i] : 0;

                $isk = ($record[9][$i]) ? $record[9][$i] : 0;
                $uc = ($record[6][$i]) ? $record[6][$i] : 0;

                #$dekub = ($record[20][$i]) ? $record[20][$i] : 0;
		$dekub = ($record[20][$i] || $record[13][$i]) ? ($record[20][$i] + $record[13][$i]) : 0;
                $tb2 = ($record[21][$i]) ? $record[21][$i] : 0;

                $vent = ($record[7][$i]) ? $record[7][$i] : 0;
                $vap = ($record[10][$i]) ? $record[10][$i] : 0;

                $tb = ($record[21][$i]) ? $record[21][$i] : 0;
                #$hap = ($record[22][$i]) ? $record[22][$i] : 0;
		$hap = ($record[22][$i] || $record['HAP'][$i]) ? ($record[22][$i] + $record['HAP'][$i]) : 0;

                $tpl->assignDynamic('row', array(
                    'VBLN'      => ($bulan[$i]) ? $bulan[$i] : 0,
                    'VCVL'      => $cvl,
                    'VADP'      => $iadp,
                    'VPCVL'     => ($iadp == 0 || $cvl == 0) ? 0 : round(($iadp / $cvl) * 1000, 2),
                    'VIVL'      => $ivl,
                    'VPLEB'     => $pleb,
                    'VPIVL'     => ($pleb == 0 || $ivl == 0) ? 0 : round(($pleb / $ivl) * 1000, 2),
                    'VUC'       => $uc,
                    'VISK'      => $isk,
                    'VPUC'      => ($isk == 0 || $uc == 0) ? 0 : round(($isk / $uc) * 1000, 2),
                    'VB'        => ($record['B'][$i]) ? $record['B'][$i] : 0,
                    'VBT'       => ($record['BT'][$i]) ? $record['BT'][$i] : 0,
                    'VT'        => ($record['T'][$i]) ? $record['T'][$i] : 0,
                    'VK'        => ($record['K'][$i]) ? $record['K'][$i] : 0,
                    'VIDO'      => ($record[16][$i]) ? $record[16][$i] : 0,
                    'VTB'       => $tb,
                    'VHAP'      => $hap,
                    'VPTB'      => ($hap == 0 || $tb == 0) ? 0 : round(($hap / $tb) * 1000, 2),
                    'VVENT'     => $vent,
                    'VVAP'      => $vap,
                    'VPVAP'     => ($vap == 0 || $ven == 0) ? 0 : round(($vap / $vent) * 1000, 2),
                    'VTB2'      => $tb2,
                    'VDEKUB'    => $dekub,
                    'VPTB2'     => ($dekub == 0 || $tb2 == 0) ? 0 : round(($dekub / $tb2) * 1000, 2),
                    'VTUSUK'    => ($record[23][$i]) ? $record[23][$i] : 0,
                ));

                $tpl->parseConcatDynamic('row');
            }

            $this->_infors($base, $tpl);
            $tpl->assign(array(
                'TITLE'     => $base->getLang('Laporan Hasil Survelans'),
                'PERIODE'   => $base->getLang('Periode'),
                'CBTHN'     => '<select name="y" id="y">'.$dp->get_combo_option_year($y, 2016, date('Y')).'</select>',
                'VTHN'      => $y,
                'ROOM'      => $base->getLang('Ruangan'),
                'CBROOM'    => $this->_get_room_name($base, $room_id, 'combo'),
                'VROOM'     => $this->_get_room_name($base, $room_id),
                'BLN'       => $base->getLang('Bulan'),
                'VAR'       => $base->getLang('Variabel'),
                'TIRAH'     => $base->getLang('Tirah Baring'),
                'N_CVL'     => $base->getLang('N (Jumlah Hari Pemakaian CVL di ICU Dan PICU)'),
                'JML_IADP'  => $base->getLang('Jumlah IADP'),
                'N_IVL'     => $base->getLang('N (Jumlah Hari Pemakaian IVL)'),
                'TUSUK'     => $base->getLang('Tertusuk Jarum Bekas Pakai'),
                'VIEW'      => $base->getLang('View'),
                'SID'       => MYSID,
            ));

            $this->tpl = $tpl;
        } /*}}}*/

        function sub_searchPasien ($base) /*{{{*/
        {
            //if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

            $tpl = $base->_get_tpl('mutu_searchPasien.html');

            $dp = New Dateparse;
            $tpl->defineDynamicBlock('row');
            $key = $this->get_var('key');
            $room = $this->get_var('room');
            $from = $this->get_var('from');

            $addSQL = '';
            if ($key)
                $addSQL = "AND (LOWER(b.pid) LIKE lower('%".$key."%') OR LOWER(c.name_real) LIKE LOWER('%".$key."%'))";

            if ($room)
                $addSQL .= "AND d.room_prefix = '$room'";

	    if ($from == 'ido')
                $addSQL .= "AND b.current_dept_nr IN (5,9, 18, 250, 261, 299, 300, 304, 307, 309, 310)";

            if ($room == 'ICU' || $room == 'NICU' || $room == 'PICU')
                $sql = "SELECT a.pid, c.name_real, a.no_reg, a.reg_date, a.discharge_date, (CASE WHEN a.is_inpatient IS TRUE THEN 'IP' ELSE 'OP' END) AS type_kunjungan,
                            get_department_name(a.current_dept_nr) AS unit, (CASE WHEN a.is_inpatient IS TRUE THEN d.room_prefix ELSE 'RAWAT JALAN' END) AS hrid,
                            a.doctor_id, NULL AS tgl_operasi, NULL AS diagnosa, NULL AS jenis_op, NULL AS orrid, NULL AS room_op
                        FROM regpatient a
                        INNER JOIN vhotel_allbed d ON d.hbid = a.current_bed_nr
                        INNER JOIN person c ON c.pid = a.pid
                        WHERE a.is_inpatient IS TRUE AND a.is_discharged IS FALSE $addSQL
                        ORDER BY DATE(a.reg_date) DESC";
            else
                $sql = "SELECT b.pid, c.name_real, c.addr_str1 AS alamat, b.no_reg, b.reg_date, b.discharge_date, (CASE WHEN b.is_inpatient IS TRUE THEN 'IP' ELSE 'OP' END) AS type_kunjungan,
                            get_department_name(b.current_dept_nr) AS unit, (CASE WHEN b.is_inpatient IS TRUE THEN
                                (SELECT room_prefix FROM hotel_room WHERE room_prefix = d.room_prefix GROUP BY room_prefix)
                            ELSE
                                'RAWAT JALAN'
                            END) AS hrid, b.doctor_id, a.tgl_operasi, AGE(c.date_birth) AS usia, (CASE WHEN c.sex = 'm' THEN 'Laki - Laki' ELSE 'Perempuan' END) AS sex,
                            date_part('day', DATE(b.discharge_date)::timestamp - DATE(b.reg_date)::timestamp) AS lama_rawat, a.log_operasi AS diagnosa,
			    a.program_ok AS jenis_op, a.orrid, e.room_name AS room_op
                        FROM or_order a
                        INNER JOIN regpatient b ON (b.regpid = a.regpid)
                        INNER JOIN person c ON (c.pid = b.pid)
                        LEFT JOIN vhotel_allbed d ON (b.current_bed_nr = d.hbid)
			LEFT JOIN or_room e ON (a.orrid=e.orrid)
                        WHERE 1 = 1 $addSQL
                        ORDER BY DATE(b.reg_date) DESC, DATE(a.tgl_operasi) DESC";

            if (!empty($this->P))
                $arr = $this->P;
            else if (!empty($this->Q))
                $arr = $this->Q;

            $p = new TeraNavbar($base,'row');
            $p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...
            if ($this->get_var('xls') == 'yes')
                $rs = $base->dbquery($sql); //ngga ada paging
            else
                $rs = $p->Execute($sql, $base->kcfg['maxnum'], $base->kcfg['maxnum']);

            $l = "";
            $links = $p->getlinks("all", "on");
            if (count($links) > 0) {
                for ($y = 0; $y < count($links); $y++)
                    $l .= $links[$y] ."&nbsp;&nbsp;";

                $tpl->assign('PREVNEXT', $l);
            } else
                $tpl->assign('PREVNEXT', '');

            if ($rs->EOF)
                $tpl->assign('row', '<tr><td colspan="12">Data Tidak Ditemukan</td></tr>');

            $id = 0;
            while (!$rs->EOF) {
                $umur = str_replace('years', 'Tahun', str_replace('mons', 'Bulan', str_replace('days', 'Hari', $rs->fields['usia'])));
                $umur = str_replace('year', 'Tahun', str_replace('mon', 'Bulan', str_replace('day', 'Hari', $umur)));

                $tpl->assignDynamic('row', array(
                    'VID'       => $id++,
                    'VPID'      => $rs->fields['pid'],
                    'VRM'       => $this->get_medical_record_id($rs->fields['pid']),
                    'VNAMA'     => $rs->fields['name_real'],
                    'VUMUR'     => $umur,
                    'VADDR'     => $rs->fields['alamat'],
                    'VSEX'      => $rs->fields['sex'],
                    'VREG'      => $rs->fields['no_reg'],
                    'VTGL_MSK'  => $dp->dbtstamp2stringina($rs->fields['reg_date']),
                    'VTGL_KLR'  => ($rs->fields['discharge_date'] == '') ? '-' : $dp->dbtstamp2stringina($rs->fields['discharge_date']),
                    'VTYPE_KUN' => $rs->fields['type_kunjungan'],
                    'VUNIT'     => $rs->fields['unit'],
                    #'VROOM'     => $this->_get_room_name($base, $rs->fields['hrid']),
                    'VROOM'     => $rs->fields['hrid'],
                    'VROOM_ID'  => $rs->fields['hrid'],
                    'VLAMA'     => ($rs->fields['lama_rawat'] == '') ? 0 : $rs->fields['lama_rawat'],
                    'VDIAG'     => $rs->fields['diagnosa'],
                    'VDOK'      => $this->_get_doctor_name($base, $rs->fields['doctor_id']),
                    'VDOCID'    => $this->_get_doctor_name($base, $rs->fields['doctor_id']),
                    'VTGL_OK'   => $dp->dbtstamp2stringina($rs->fields['tgl_operasi']),
                    'VTGL_OP'   => date('d-m-Y', strtotime($rs->fields['tgl_operasi'])),
                    'VJEN_OP'   => $rs->fields['jenis_op'],
                    'VORRID'   	=> $rs->fields['orrid'],
                    'VROOM_OP'  => $rs->fields['room_op'],
                ));

                $tpl->parseConcatDynamic('row');
                $rs->moveNext();
            }

            $tpl->assign(array(
                'TITLE'     => $base->getLang('Cari Pasien Operasi'),
                'VFROM'     => $from,
                'VROOMS'    => $room,
                'KEY'       => $base->getLang('Key Search'),
                'VKEY'      => $key,
                'VIEW'      => $base->getLang('View'),
                'RM'        => $base->getLang('No. RM'),
                'NAMA'      => $base->getLang('Nama Pasien'),
                'REG'       => $base->getLang('No. Registrasi'),
                'TGL_MSK'   => $base->getLang('Tanggal Masuk'),
                'TGL_KLR'   => $base->getLang('Tanggal Keluar'),
                'TYPE_KUN'  => $base->getLang('Type Kunjungan'),
                'UNIT'      => $base->getLang('Unit'),
                'ROOM'      => $base->getLang('Ruangan'),
                'DOK'       => $base->getLang('Nama Dokter'),
                'TGL_OK'    => $base->getLang('Tanggal OP'),
                'JEN_OP'    => $base->getLang('Jenis OP'),
                'PILIH'     => $base->getLang('Pilih'),
                'SID'       => MYSID,
            ));

            $this->tpl = $tpl;
        } /*}}}*/

        function _fill_static_ikp ($base, &$tpl) /*{{{*/
        {
            $tpl->assign(array(
                'TITLE'     => $base->getLang('TABEL INSIDEN KESELAMATAN PASIEN ( IKP )'),
                'PERIODE'   => $base->getLang('Periode'),
                'ROOM'      => $base->getLang('Ruangan'),
                'VIEW'      => $base->getLang('View'),
                'JENIS_INS' => $base->getLang('Jenis Insiden'),
                'ROOM'      => $base->getLang('Nama / Ruang'),
                'TDK_SGR'   => $base->getLang('Tindakan Segera Dari Unit Kerja'),
                'LAPO_DATE' => $base->getLang('Dilaporkan Tanggal'),
                'AKAR_MASA' => $base->getLang('Akar Masalah'),
                'DAMPAK'    => $base->getLang('Dampak (D)'),
                'PROB'      => $base->getLang('Probabilitas (P)'),
                'SKOR_RES'  => $base->getLang('Skor Resiko'),
                'PETA_RES'  => $base->getLang('Peta Resiko'),
                'JEN_IKP'   => $base->getLang('Jenis IKP'),
                'TDK_LAN'   => $base->getLang('Tindak Lanjut Unit Kerja'),
                'TGL_SEL'   => $base->getLang('Tanggal Penyelesaian'),
                'PEN_JAW'   => $base->getLang('Penanggung Jawab'),
                'TAMBAH'    => $base->getLang('Tambah'),
                'SAVE'      => $base->getLang('Simpan'),
                'CLOSE'     => $base->getLang('Tutup'),
                'SID'       => MYSID,
            ));
        } /*}}}*/

	function _fill_dynamic_ikp ($base, $dp, $did, $room_id, $m, $y, &$tpl) /*{{{*/
        {
            $sqld = "SELECT name_formal, did FROM department WHERE did NOT IN (29, 66, 57, 67, 23, 316, 81, 27, 26, 301, 302, 77, 54, 10, 97, 308, 309, 310, 307, 306) ORDER BY name_formal";
            $rsd = $base->dbQuery($sqld);

            $tpl->assign(array(
                'CBBLN'     => '<select name="m" id="m">'.$dp->get_combo_option_month_long($m)."</select>",
                'VBLN'      => $this->_get_month($m),
                'BLN'       => $m,
                'CBTHN'     => '<select name="y" id="y">'.$dp->get_combo_option_year($y, 2016, date('Y')).'</select>',
                'VTHN'      => $y,
                'CBDID'     => $rsd->getMenu2('did', $did, false, false, 0, 'class="textbox" id="did" onchange="cekRoom();"'),
                'VDID'      => $did,
                'VDEPT'     => (intval($did) == 0) ? '-' : $base->dbGetOne("SELECT name_formal FROM department WHERE did = ".$did),
                'CBROOM'    => $this->_get_room_name($base, $room_id, 'combo_indikator'),
                'ROOMID'    => $room_id,
                'VROOM'     => $room_id == '' ? '' : $this->_get_room_name($base, $room_id),
            ));
        } /*}}}*/

        function _get_room_name ($base, $hrid, $type = '', $from = '') /*{{{*/
        {
            #if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

            $addSQL = "";
            if ($type == '')
                $addSQL = "AND TRIM(room_prefix) = '$hrid'";

            if ($from == 'rajal') {
                $sql = "SELECT 'RAWAT JALAN' AS ruang, 'RAWAT JALAN' AS room_id";
            } else {
                /*if ($from == 'icu_picu')
                    $addSQL = "AND TRIM(room_prefix) IN ('ICU', 'NICU', 'PICU')";
                elseif ($from == 'no_icu_picu')
                    $addSQL = "AND TRIM(room_prefix) NOT IN ('ICU', 'NICU', 'PICU')";*/

                $sql = "SELECT 'VK' AS ruang, 'VK' AS room_id UNION
                        SELECT TRIM(room_prefix) AS ruang, TRIM(room_prefix) AS room_id FROM hotel_room WHERE 1 = 1 $addSQL GROUP BY room_id ORDER BY room_id";
            }

            $rs = $base->dbQuery($sql);
            $rss = $base->dbQuery($sql);

            if ($rs->EOF)
                return '-';
            else {
                if ($type == 'combo_indikator')
                    $room_id = true;
                else
                    $room_id = false;

                if ($type == 'list' OR $type == 'list2') {
                    $list_room = '';
                    while (!$rs->EOF) {
                        $list_room .= '<th>'.$rs->fields['ruang'].'</th>';
                        $list_room2[$rs->fields['room_id']] = $rs->fields['ruang'];

                        $rs->MoveNext();
                    }

                    if ($type == 'list')
                        return $list_room;
                    else
                        return $list_room2;
                } elseif ($type == 'jumlah')
                    return @intval($rss->recordcount());
                elseif ($type == 'combo' || $type == 'combo_indikator')
                    return $rs->getMenu2('room_id', $hrid, $room_id, false, 0, 'class="textbox" id="room_id"');
                else
                    return $rs->fields['ruang'];                    
            }
        } /*}}}*/

        function _get_month ($bln) /*{{{*/
        {
            $monthnamelong = array("", "Januari", "Februari", "Maret", "April", "Mei", "Juni", "Juli", "Agustus",  "September", "Oktober", "November", "Desember");
            $bulan = $monthnamelong[$bln];

            return $bulan;
        } /*}}}*/

        function _infors($base, &$tpl) { /*{{{*/
            $tpl->Assign(array(
                'RSNAME'  => $base->dbGetOne("SELECT data FROM configs WHERE confname='company_name'"),
                'RSADDR'  => $base->dbGetOne("SELECT data FROM configs WHERE confname='company_address'"),
                'RSPHONE' => $base->dbGetOne("SELECT data FROM configs WHERE confname='company_phone'"),
                'RSFAX'   => $base->dbGetOne("SELECT data FROM configs WHERE confname='company_fax'"),
                'RSCITY'  => $base->dbGetOne("SELECT data FROM configs WHERE confname='city'"),
                'RSPROV'  => $base->dbGetOne("SELECT data FROM configs WHERE confname='provinsi'"),
                'RSLOGO'  => $base->dbGetOne("SELECT data FROM configs WHERE confname='report_image'"),
            ));
        } /*}}}*/

        function sub_mutu_list_ikp_new ($base) /*{{{*/
	{
            #if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

            $tpl = $base->_get_tpl('mutu_list_ikp_new.html');

            $is_excel = $this->get_var('is_excel');
            $is_print = $this->get_var('is_print');
            if ($is_excel=='yes') {
                header('content-type: application/vnd.ms-excel');
                header('Content-Disposition: attachment; filename=mutu_list_ikp_new.xls');
                $tpl = $base->_get_tpl('mutu_list_ikp_new_prn.html');

                // CSS. dadan 2006-08-31
                $filename   = $base->kcfg['basedir']."/images/style.css";
                $fd         = fopen ($filename, "r");
                $css        = fread ($fd, filesize ($filename));
                fclose ($fd);
                $tpl->assign('STYLE.CSS', $css);

                $tpl->defineDynamicBlock('XLSHIDE');
                $tpl->assign('XLSHIDE', '');
            } elseif ($is_print=='yes')
                $tpl = $base->_get_tpl('mutu_list_ikp_new_prn.html');

            $dp = New Dateparse;
            $tpl->defineDynamicBlock('row');
            $m = $this->get_var('m', date('m'));
            $y = $this->get_var('y', date('Y'));
            $did = $this->get_var('did', 5);
            $room_id = $this->get_var('room_id');
            $bulan = ($m < 10) ? "0".@intval($m) : $m;

            $addSQL = "";
            if ($did == 5 && $room_id != '')
                $addSQL = "AND a.room_id = '$room_id'";

            $sql = "SELECT * FROM mutu_list_ikp a WHERE a.is_show IS TRUE AND TO_CHAR(a.tanggal, 'MM-YYYY') = '$bulan-$y' AND a.did = $did ORDER BY mliid";
            $rs = $base->dbQuery($sql);

            if ($rs->EOF)
                $tpl->assign('row' , '<tr><td colspan="22" align="center">Data Tidak Ditemukan</td></tr>');

            $no = 1;
            while (!$rs->EOF) {
                $data_rec = unserialize($rs->fields['data']);
                $data = $data_rec['ikpdata'];

                if ($data['ikp'] == '1')
                    $jenis_ikp = 'Sentinel';
                elseif ($data['ikp'] == '2')
                    $jenis_ikp = 'KTD';
                elseif ($data['ikp'] == '3')
                    $jenis_ikp = 'KNC';
                elseif ($data['ikp'] == '4')
                    $jenis_ikp = 'KPC';
                elseif ($data['ikp'] == '5')
                    $jenis_ikp = 'KTC';

                if ($data['parent_mmiid'] == '126')
                    $jenis_insiden = $data['ins_other'];
                else
                    $jenis_insiden = ($data['mmiid'] == '') ? "" : $base->dbGetOne("SELECT nama_ikp FROM mutu_mst_ikp WHERE mmiid = ".$data['mmiid']);

                $parent_insiden = ($data['parent_mmiid'] == '') ? "" : $base->dbGetOne("SELECT nama_ikp FROM mutu_mst_ikp WHERE mmiid = ".$data['parent_mmiid']);

                $tpl->assignDynamic('row', array(
                    'VNO'           => $no++,
                    'VMLIID'        => $rs->fields['mliid'],
                    'VTGL'          => $dp->dbtstamp2stringina($rs->fields['tanggal']),
                    'VJENIS_INS'    => $parent_insiden.'<br />'.$jenis_insiden,
                    'VD1'           => ($data['d'] == 1) ? '<img src="images/ceklist.gif" />' : '',
                    'VD2'           => ($data['d'] == 2) ? '<img src="images/ceklist.gif" />' : '',
                    'VD3'           => ($data['d'] == 3) ? '<img src="images/ceklist.gif" />' : '',
                    'VD4'           => ($data['d'] == 4) ? '<img src="images/ceklist.gif" />' : '',
                    'VD5'           => ($data['d'] == 5) ? '<img src="images/ceklist.gif" />' : '',
                    'VP1'           => ($data['p'] == 1) ? '<img src="images/ceklist.gif" />' : '',
                    'VP2'           => ($data['p'] == 2) ? '<img src="images/ceklist.gif" />' : '',
                    'VP3'           => ($data['p'] == 3) ? '<img src="images/ceklist.gif" />' : '',
                    'VP4'           => ($data['p'] == 4) ? '<img src="images/ceklist.gif" />' : '',
                    'VP5'           => ($data['p'] == 5) ? '<img src="images/ceklist.gif" />' : '',
                    'VDXP'          => ($data['dxp']) ? $data['dxp'] : 0,
                    'VBL'           => ($data['bl'] == 1) ? '<img src="images/ceklist.gif" />' : '',
                    'VBM'           => ($data['bm'] == 2) ? '<img src="images/ceklist.gif" />' : '',
                    'VBH'           => ($data['bh'] == 3) ? '<img src="images/ceklist.gif" />' : '',
                    'VBE'           => ($data['be'] == 4) ? '<img src="images/ceklist.gif" />' : '',
                    'VJEN_IKP'      => $jenis_ikp,
                    'VTDK'          => $data['tindakan'],
                    'VPEN_JAW'      => ($data['nurse_id'] == '') ? "" : $base->dbGetOne("SELECT get_name(".$data['nurse_id'].")"),
                ));

		$tpl->assign('VJML', ($no - 1));

                $tpl->parseConcatDynamic('row');
                $rs->MoveNext();
            }

            $this->_infors($base, $tpl);
            $this->_fill_static_ikp_new($base, $tpl);
            $this->_fill_dynamic_ikp($base, $dp, $did, $room_id, $m, $y, $tpl);

            $this->tpl = $tpl;
        } /*}}}*/

	function sub_mutu_list_ikp_new_add ($base) /*{{{*/
        {
            #if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

            $tpl = $base->_get_tpl('mutu_list_ikp_new_add.html');

            $dp = New Dateparse;
            $tpl->defineDynamicBlock('row');
            $did = $this->get_var('did', 5);
            $room_id = $this->get_var('room_id', '');
            $mliid = @intval($this->get_var('mliid'));
            $m = $this->get_var('m', date('m'));
            $y = $this->get_var('y', date('Y'));
            $act = $this->get_var('act');
            $parent_mmiid = $this->get_var('parent_mmiid');
            $ins_other = $this->get_var('insiden_other');
            $d = $this->get_var('d');
            $p = $this->get_var('p');
            $dxp = $this->get_var('skor_res_dxp');
            $bl = $this->get_var('bl');
            $bm = $this->get_var('bm');
            $bh = $this->get_var('bh');
            $be = $this->get_var('be');
            $mmiid = $this->get_var('mmiid');
            $ikp = $this->get_var('ikp');
            $tindakan = $this->get_var('tindakan');
            $tgl = $this->get_var('tgl', date('d-m-Y'));
            $nurse_id = $this->get_var('nurse_id');

            if ($act) {
                $base->db->BeginTrans();
                $mliid = @intval($this->get_var('mliid'));

                if ($mliid <> 0) {
                    $sql = "UPDATE mutu_list_ikp SET is_show = 'f', mliid_old = $mliid, modify_time = NOW(), modify_id = {$_SESSION['userdata']->pid} WHERE mliid = ".$mliid;
                    $ok = $base->dbQuery($sql);
                }

                $colom = array(
                    'parent_mmiid'  => $parent_mmiid,
                    'ins_other'     => $ins_other,
                    'tindakan'      => $tindakan,
                    'tgl'           => $tgl,
                    'd'             => $d,
                    'p'             => $p,
                    'bl'            => $bl,
                    'bm'            => $bm,
                    'bh'            => $bh,
                    'be'            => $be,
                    'dxp'           => $dxp,
                    'mmiid'         => $mmiid,
                    'ikp'           => $ikp,
                    'nurse_id'      => $nurse_id,
                );

                $data_rec['ikpdata'] = $colom;
                $data = serialize($data_rec);

                $record = array();
                $record['did'] = $did;
                $record['room_id'] = $room_id ? $room_id : NULL;
                $record['tanggal'] = date('d').'-'.$m.'-'.$y;
                $record['data'] = $data;
                $record['mliid_old'] = $mliid;
                $record['create_id'] = $record['modify_id'] = $_SESSION['userdata']->pid;

                $sql = "SELECT * FROM mutu_list_ikp WHERE 1 = 2";
                $rs = $base->dbQuery($sql);
                $newsql = $base->db->GetInsertSQL($rs, $record);
                $ok = $base->dbQuery($newsql);

                if ($base->db->debug) {
                    $base->db->RollBackTrans();
                    die('DEBUG SYSTEM');
                }

                if ($ok) {
                    $base->db->CommitTrans();
                    die('<script language="javascript">window.alert(\'Data Berhasil Diproses !!!\');window.close();window.opener.location.reload();</script>');
                } else {
                    $base->db->RollBackTrans();
                    die('<script language="javascript">window.alert(\'Data Gagal Diproses !!!\');window.history.back();</script>');
                }
            }

            $this->_fill_static_ikp_new($base, $tpl);
            $this->_fill_dynamic_ikp($base, $dp, $did, $room_id, $m, $y, $tpl);

            if ($mliid <> 0) {
                $sql = "SELECT * FROM mutu_list_ikp WHERE mliid = ".$mliid;
                $rs = $base->dbQuery($sql);

                if (!$rs->EOF) {
                    $data_rec = unserialize($rs->fields['data']);
                    $data = $data_rec['ikpdata'];

                    $parent_mmiid = $data['parent_mmiid'];
                    $ins_other = $data['ins_other'];
                    $tindakan = $data['tindakan'];
                    $tgl = $data['tgl'];
                    $d = $data['d'];
                    $p = $data['p'];
                    $dxp = $data['dxp'];
                    $bl = $data['bl'];
                    $bm = $data['bm'];
                    $bh = $data['bh'];
                    $be = $data['be']; 
                    $mmiid = $data['mmiid'];
                    $ikp = $data['ikp'];
                    $dxp = $data['dxp'];
                    $nurse_id = $data['nurse_id'];
                }
            }

            $sqlp = "SELECT nama_ikp, mmiid FROM mutu_mst_ikp WHERE is_aktif IS TRUE AND COALESCE(parent_mmiid, 0) = 0 ORDER BY nama_ikp";
            $rsp = $base->dbQuery($sqlp);

            $sqlm = "SELECT a.nama_ikp, a.mmiid, a.parent_ikp
                    FROM (SELECT TRIM(COALESCE(a.kode, '') || ' ' || a.nama_ikp) AS nama_ikp, a.mmiid, b.nama_ikp AS parent_ikp
                        FROM mutu_mst_ikp a, mutu_mst_ikp b
                        WHERE b.mmiid = a.parent_mmiid AND a.is_aktif IS TRUE AND a.mmiid <> 127
                        UNION
                        SELECT TRIM(COALESCE(a.kode, '') || ' ' || a.nama_ikp) AS nama_ikp, a.mmiid, b.nama_ikp AS parent_ikp
                        FROM mutu_mst_ikp a, mutu_mst_ikp b
                        WHERE b.mmiid = a.parent_mmiid AND a.is_aktif IS TRUE AND a.mmiid = 127) a
                    ORDER BY a.mmiid";
            $rsm = $base->dbQuery($sqlm);

            $sqli = "SELECT 'Sentinel' AS ikp, '1' AS id UNION
                    SELECT 'KTD' AS ikp, '2' AS id UNION
                    SELECT 'KNC' AS ikp, '3' AS id 
                    ORDER BY id";
            $rsi = $base->dbQuery($sqli);

            $nurse_id = ($nurse_id == '') ? $_SESSION['userdata']->pid : $nurse_id;
            $sqln = "SELECT nama, pid FROM list_perawat WHERE is_dead IS FALSE AND is_discharged IS FALSE ORDER BY nama";
            $rsn = $base->dbQuery($sqln);

            $tpl->assign(array(
                'TITLE'         => $base->getLang('TABEL ASSESMENT RESIKO'),
                'VMLIID'        => $mliid,
                'NURSE_ID'      => $_SESSION['userdata']->pid,
                'CBJENINS'      => $rsp->getMenu2('parent_mmiid', $parent_mmiid, true, false, 0, 'class="parent_mmiid" id="parent_mmiid" onchange="showOther();"'),
                'VINS_OTHER'    => $ins_other,
                'CHKD1'         => ($d == 1) ? 'checked=checked' : '',
                'CHKD2'         => ($d == 2) ? 'checked=checked' : '',
                'CHKD3'         => ($d == 3) ? 'checked=checked' : '',
                'CHKD4'         => ($d == 4) ? 'checked=checked' : '',
                'CHKD5'         => ($d == 5) ? 'checked=checked' : '',
                'CHKP1'         => ($p == 1) ? 'checked=checked' : '',
                'CHKP2'         => ($p == 2) ? 'checked=checked' : '',
                'CHKP3'         => ($p == 3) ? 'checked=checked' : '',
                'CHKP4'         => ($p == 4) ? 'checked=checked' : '',
                'CHKP5'         => ($p == 5) ? 'checked=checked' : '',
                'VDXP'          => $dxp,
                'CHKBL'         => ($bl == 1) ? 'checked=checked' : '',
                'CHKBM'         => ($bm == 2) ? 'checked=checked' : '',
                'CHKBH'         => ($bh == 3) ? 'checked=checked' : '',
                'CHKBE'         => ($be == 4) ? 'checked=checked' : '',
                'CBMMIID'       => $rsm->getMenu3('mmiid', $mmiid, true, false, 1, 'class="textbox" id="mmiid"'),
                'CBIKP'         => $rsi->getMenu3('ikp', $ikp, true, false, 1, 'class="textbox" id="ikp"'),
                'VTDK'          => $tindakan,
                'VTGL'          => $tgl,
                'CBNURSE'       => $rsn->getMenu2('nurse_id', $nurse_id, true, false, 0, 'class="textbox" id="nurse_id"'),
            ));

            $this->tpl = $tpl;
        } /*}}}*/

	function sub_mutu_list_ikp_new_delete ($base) /*{{{*/
        {
            #if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

            $base->db->BeginTrans();

            $arraymliid = $this->get_var('arraymliid');
            $arraymliid = explode(',', $arraymliid);
            $userid = $_SESSION['userdata']->pid;

            foreach ($arraymliid as $k => $v)
                $sqlu[] = "UPDATE mutu_list_ikp SET is_show = 'f', mliid_old = NULL, modify_time = NOW(), modify_id = $userid WHERE mliid = ".$v;

            $ret = $base->array_trans_execute($sqlu);

            if ($base->db->debug) {
                $base->db->RollBackTrans();
                die('DEBUG SYSTEM');
            }

            if ($ret == '') {
                $base->db->CommitTrans();
                die('<script language="javascript">window.alert(\'Data Berhasil Diproses !!!\');window.location.replace(\'?mod=mutu&cmd=mutu_list_ikp_new&'.MYSID.'\');</script>');
            } else {
                $base->db->RollBackTrans();
                die('<script language="javascript">window.alert(\'Data Gagal Diproses !!!\');window.location.replace(\'?mod=mutu&cmd=mutu_list_ikp_new&'.MYSID.'\');</script>');
            }
        } /*}}}*/

        function sub_mutu_rekap_ikp ($base) /*{{{*/
        {
            #if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

            $tpl = $base->_get_tpl('mutu_rekap_ikp.html');

            $is_excel = $this->get_var('is_excel');
            $is_print = $this->get_var('is_print');
            if ($is_excel=='yes') {
                header('content-type: application/vnd.ms-excel');
                header('Content-Disposition: attachment; filename=mutu_list_ikp_new.xls');
                $tpl = $base->_get_tpl('mutu_rekap_ikp_prn.html');

                // CSS. dadan 2006-08-31
                $filename   = $base->kcfg['basedir']."/images/style.css";
                $fd         = fopen ($filename, "r");
                $css        = fread ($fd, filesize ($filename));
                fclose ($fd);
                $tpl->assign('STYLE.CSS', $css);

                $tpl->defineDynamicBlock('XLSHIDE');
                $tpl->assign('XLSHIDE', '');
            } elseif ($is_print=='yes')
                $tpl = $base->_get_tpl('mutu_rekap_ikp_prn.html');

            $dp = New Dateparse;
            $tpl->defineDynamicBlock('row');
            $var = $this->get_var('var');
            $m = $this->get_var('m', date('m'));
            $y = $this->get_var('y', date('Y'));
            $did = $this->get_var('did');
            $no_ranap = $this->get_var('no_ranap', 'f');
            $bulan = ($m < 10) ? "0".@intval($m) : $m;

            if ($did == 5) {
                $subhead = 'Ruangan';
                $tr_head = $this->_get_room_name($base, $room_id, 'list');
                $tr_cols = $this->_get_room_name($base, $room_id, 'jumlah');
                $tr_body = $this->_get_room_name($base, $room_id, 'list2');
                $arr_key = 'room_id';
            } else {
                $subhead = 'Bagian';
                $arr_key = 'did';

                if ($no_ranap == 't') {
                    $tr_head = $this->_get_dept_name($base, $did, 'list');
                    $tr_cols = $this->_get_dept_name($base, $did, 'jumlah');
                    $tr_body = $this->_get_dept_name($base, $did, 'list2');
                } else {
                    if ($did == '') {
                        $tr_head = $this->_get_dept_name($base, $did, 'list3');
                        $tr_cols = $this->_get_dept_name($base, $did, 'jumlah');
                        $tr_body = $this->_get_dept_name($base, $did, 'list4');
                    } else {
                        $tr_head = $this->_get_dept_name($base, $did, 'list', 'one_did');
                        $tr_cols = $this->_get_dept_name($base, $did, 'jumlah', 'one_did');
                        $tr_body = $this->_get_dept_name($base, $did, 'list2', 'one_did');
                    }
                }
            }

            $sql = "SELECT * FROM mutu_list_ikp WHERE is_show IS TRUE AND TO_CHAR(tanggal, 'MM-YYYY') = '$bulan-$y'";
            $rs = $base->dbQuery($sql);

            if ($rs->EOF)
                $record = array();

            while (!$rs->EOF) {
                $data_rec = unserialize($rs->fields['data']);
                $data = $data_rec['ikpdata'];

                if ($data['bl'] == '1') {
                    $record['Biru']['all'] += 1;
                    #$record['Biru'][$rs->fields['room_id']] += 1;
                    $record['Biru'][$rs->fields[$arr_key]] += 1;
                }

                if ($data['bm'] == '2') {
                    $record['Hijau']['all'] += 1;
                    #$record['Hijau'][$rs->fields['room_id']] += 1;
                    $record['Hijau'][$rs->fields[$arr_key]] += 1;
                }

                if ($data['bh'] == '3') {
                    $record['Kuning']['all'] += 1;
                    #$record['Kuning'][$rs->fields['room_id']] += 1;
                    $record['Kuning'][$rs->fields[$arr_key]] += 1;
                }

                if ($data['be'] == '4') {
                    $record['Merah']['all'] += 1;
                    #$record['Merah'][$rs->fields['room_id']] += 1;
                    $record['Merah'][$rs->fields[$arr_key]] += 1;
                }

                if ($data['ikp'] == '1') {
                    $record['Sentinel']['all'] += 1;
                    #$record['Sentinel'][$rs->fields['room_id']] += 1;
                    $record['Sentinel'][$rs->fields[$arr_key]] += 1;
                }

                if ($data['ikp'] == '2') {
                    $record['KTD']['all'] += 1;
                    #$record['KTD'][$rs->fields['room_id']] += 1;
                    $record['KTD'][$rs->fields[$arr_key]] += 1;
                }

                if ($data['ikp'] == '3') {
                    $record['KNC']['all'] += 1;
                    #$record['KNC'][$rs->fields['room_id']] += 1;
                    $record['KNC'][$rs->fields[$arr_key]] += 1;
                }

                if ($data['ikp'] == '4') {
                    $record['KPC']['all'] += 1;
                    #$record['KPC'][$rs->fields['room_id']] += 1;
                    $record['KPC'][$rs->fields[$arr_key]] += 1;
                }

                if ($data['ikp'] == '5') {
                    $record['KTC']['all'] += 1;
                    #$record['KTC'][$rs->fields['room_id']] += 1;
                    $record['KTC'][$rs->fields[$arr_key]] += 1;
                }

                $rs->MoveNext();
            }

            $variabel = array();
            if ($var == 'insiden') {
                $variabel['1'] = 'Sentinel';
                $variabel['2'] = 'KTD';
                $variabel['3'] = 'KNC';
                #$variabel['4'] = 'KPC';
                #$variabel['5'] = 'KTC';
            } else {
                $variabel['1'] = 'Biru';
                $variabel['2'] = 'Hijau';
                $variabel['3'] = 'Kuning';
                $variabel['4'] = 'Merah';
            }

            foreach ($variabel as $k => $v) {
                // $hrid = $this->_get_room_name($base, $room_id, 'list2');
                $td_room = '';

                foreach ($tr_body as $x => $z) {
                    $jml_room = ($record[$v][$x] == '') ? 0 : $record[$v][$x];
                    $td_room .= '<td align="center">'.$jml_room.'</td>';
                }

                $tpl->assignDynamic('row', array(
                    'VNO'       => ++$no,
                    'VJENIS'    => $v,
                    'VJML'      => ($record[$v]['all'] == '') ? 0 : $record[$v]['all'],
                    'VROOM'     => $td_room,
                ));

                $tpl->parseConcatDynamic('row');
            }

            $this->_infors($base, $tpl);
            $this->_fill_static_ikp_new($base, $tpl);
            $this->_fill_dynamic_ikp($base, $dp, $did, $room_id, $m, $y, $tpl);

            $tpl->assign(array(
                'VVAR'      => $var,
                'TITLE'     => ($var == 'insiden') ? $base->getLang('REKAP INSIDEN KESELAMATAN PASIEN') : $base->getLang('REKAP INSIDEN KESELAMATAN PASIEN BAND'),
                'JENIS'     => ($var == 'insiden') ? $base->getLang('Jenis Insiden') : $base->getLang('Jenis Band'),
                #'TR_ROOM'   => $this->_get_room_name($base, $room_id, 'list'),
                #'COLS'      => $this->_get_room_name($base, $room_id, 'jumlah'),
                'ROOM'      => $subhead,
                'TR_ROOM'   => $tr_head,
                'COLS'      => $tr_cols,
                'CBDID2'    => $this->_get_dept_name($base, $did, 'combo', '', 'rekap_ikp'),
                'VDEPT'     => (intval($did) == 0) ? '-' : $this->_get_dept_name($base, $did),
                'CHK_NORI'  => $no_ranap == 't' ? 'checked=checked' : '',
            ));

            $this->tpl = $tpl;
        }

        function _get_dept_name ($base, $did, $type = '', $type2 = '', $from = '') /*{{{*/
        {
            #if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

            $addSQL = "";
            if ($type == '')
                $addSQL = "AND did = ".$did;

            if ($type2 != '')
                $addSQL = "AND did = ".$did;

            if ($from == 'rekap_ikp')
                $sql = "(SELECT 'ALL' AS name_formal, '' AS did)
                        UNION
                        (SELECT name_formal, did::VARCHAR FROM department WHERE did NOT IN (29, 66, 57, 67, 23, 316, 81, 27, 26, 301, 302, 77, 54, 10, 97, 308, 309, 310, 307, 306))
                        ORDER BY name_formal";
            else
                $sql = "SELECT name_formal, did FROM department WHERE did NOT IN (29, 66, 57, 67, 23, 316, 81, 27, 26, 301, 302, 77, 54, 10, 97, 308, 309, 310, 307, 306) $addSQL ORDER BY name_formal";

            $rs = $base->dbQuery($sql);
            $rss = $base->dbQuery($sql);

            if ($rs->EOF)
                return '-';
            else {
                if ($type == 'list' OR $type == 'list2' OR $type == 'list3' OR $type == 'list4') {
                    while (!$rs->EOF) {
                        $name_formal = $rs->fields['name_formal'];
                        $dept = $rs->fields['did'];

                        if ($dept != 5) {
                            $list_dept .= '<th>'.$name_formal.'</th>';
                            $list_dept2[$rs->fields['did']] = $name_formal;
                        }

                        $list_dept3 .= '<th>'.$name_formal.'</th>';
                        $list_dept4[$rs->fields['did']] = $name_formal;

                        $rs->MoveNext();
                    }

                    if ($type == 'list') return $list_dept;
                    elseif ($type == 'list3') return $list_dept3;
                    elseif ($type == 'list4') return $list_dept4;
                    else return $list_dept2;
                } elseif ($type == 'jumlah')
                    return @intval($rss->recordcount());
                elseif ($type == 'combo')
                    return $rs->getMenu2('did', $did, false, false, 0, 'class="textbox" id="did"');
                else
                    return $rs->fields['name_formal'];                    
            }
        } /*}}}*/

        function _fill_static_ikp_new ($base, &$tpl) /*{{{*/
        {
            $tpl->assign(array(
                'TITLE'     => $base->getLang('TABEL ASSESMENT RESIKO'),
                'PERIODE'   => $base->getLang('Periode'),
		'DID'       => $base->getLang('Bagian'),
                'ROOM'      => $base->getLang('Ruangan'),
                'VIEW'      => $base->getLang('View'),
                'TGL'       => $base->getLang('Tanggal'),
                'JENIS_INS' => $base->getLang('Insiden'),
                'DAMPAK'    => $base->getLang('Dampak (D)'),
                'PROB'      => $base->getLang('Probabilitas (P)'),
                'SKOR_RES'  => $base->getLang('Skor Resiko (D x P)'),
                'BANDS'     => $base->getLang('Bands'),
                'JEN_IKP'   => $base->getLang('Jenis IKP'),
                'TDK'       => $base->getLang('Tindakan'),
                'PEN_JAW'   => $base->getLang('Penanggung Jawab'),
                'LEGEND'    => $base->getLang('Legend'),
                'JML'       => $base->getLang('Jumlah'),
                'TAMBAH'    => $base->getLang('Tambah'),
                'SAVE'      => $base->getLang('Simpan'),
                'CLOSE'     => $base->getLang('Tutup'),
                'SID'       => MYSID,
            ));
        } /*}}}*/

        function sub_mutu_setup_indikator ($base) /*{{{*/
        {
            #if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

            $tpl = $base->_get_tpl('mutu_setup_indikator.html');

            $tpl->defineDynamicBlock('row');
            $key = trim($this->get_var('key'));
            $is_aktif = $this->get_var('is_aktif');
            $did = $this->get_var('did', 5);

            $addSQL = '';
            if ($key)
                $addSQL .= "AND LOWER(indikator_name) LIKE LOWER('%$key%')";

            if ($is_aktif)
                $addSQL .= "AND is_aktif = '$is_aktif'";

            $sql = "SELECT * FROM mutu_mst_indikator WHERE parent_mmiid IS NULL AND did = $did $addSQL ORDER BY mmiid";
            $rs = $base->dbQuery($sql);

            if ($rs->EOF)
                $tpl->assign('row', '<tr><td colspan="5" align="center">Data Tidak Ditemukan</td></tr>');

            while (!$rs->EOF) {
                $sqld = "SELECT * FROM mutu_mst_indikator WHERE parent_mmiid = ".$rs->fields['mmiid']." $addSQL ORDER BY type_detail, mmiid";
                $rsd = $base->dbQuery($sqld);

                while (!$rsd->EOF) {
                    $detail_manual = ($rsd->fields['is_manual'] == 't') ? $base->getLang('Manual') : $base->getLang('System');
                    $detail_aktif = ($rsd->fields['is_aktif'] == 't') ? $base->getLang('Aktif') : $base->getLang('Tidak Aktif');

                    if ($rsd->fields['type_detail'] == 1)
                        $type_detail = $base->getLang('Numerator');
                    elseif ($rsd->fields['type_detail'] == 2)
                        $type_detail = $base->getLang('Denominator');

                    $tr_detail .= '<tr>
                                        <td>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;'.$rsd->fields['indikator_name'].'</td>
                                        <td align="center">'.$type_detail.'</td>
                                        <td align="center">'.$detail_manual.'</td>
                                        <td align="center">'.$detail_aktif.'</td>
                                        <td align="center"><input type="button" name="pilih" id="pilih" value="{EDIT}" onclick="viewData(\''.$rsd->fields['mmiid'].'\');" /></td>
                                    </tr>';

                    $rsd->MoveNext();
                }

                $tpl->assignDynamic('row', array(
                    'VMMIID'    => $rs->fields['mmiid'],
                    'VNAMA'     => $rs->fields['indikator_name'],
                    'VTYPE'     => '',
                    'VIS_MAN'   => ($rs->fields['is_manual'] == 't') ? $base->getLang('Manual') : $base->getLang('System'),
                    'VSTAT'     => ($rs->fields['is_aktif'] == 't') ? $base->getLang('Aktif') : $base->getLang('Tidak Aktif'),
                    'VCOL'      => ($rs->fields['is_aktif'] == 't') ? '' : 'style="color: red;"',
                    'DETAIL'    => $tr_detail,
                ));

                $tr_detail = '';

                $tpl->parseConcatDynamic('row');
                $rs->MoveNext();
            }

            $sqld = "SELECT (CASE WHEN did='304' THEN 'IGD'
                                  WHEN did='324' THEN 'OK UMUM'
                                  ELSE name_formal END) as name_formal, did FROM department WHERE did NOT IN (29, 66, 57, 67, 316, 81, 26, 301, 302, 77, 54, 10, 97, 308, 309, 310, 307, 306) ORDER BY name_formal";
            $rsd = $base->dbQuery($sqld);

            $tpl->assign(array(
                'TITLE'         => $base->getLang('DAFTAR Master Indikator'),
                'KEY'           => $base->getLang('Kata Kunci'),
                'VKEY'          => $key,
                'DEPT'          => $base->getLang('Bagian'),
                'CBDID'         => $rsd->getMenu2('did', $did, true, false, 0, 'class="textbox" id="did"'),
                'STATUS'        => $base->getLang('Status Aktif'),
                'ALL'           => $base->getLang('ALL'),
                'CHKALL'        => ($is_aktif == '') ? 'checked=checked' : '',
                'AKTIF'         => $base->getLang('Aktif'),
                'CHKAKTIF'      => ($is_aktif == 't') ? 'checked=checked' : '',
                'UNAKTIF'       => $base->getLang('Tidak Aktif'),
                'CHKUNAKTIF'    => ($is_aktif == 'f') ? 'checked=checked' : '',
                'VIEW'          => $base->getLang('View'),
                'ADD'           => $base->getLang('Tambah'),
                'NAMA'          => $base->getLang('Nama Indikator'),
                'TYPE'          => $base->getLang('Tipe'),
                'IS_MAN'        => $base->getLang(' Oleh Sistem/Manual'),
                'STAT'          => $base->getLang('Status'),
                'EDIT'          => $base->getLang('Edit'),
                'SID'           => MYSID,
            ));

            $this->tpl = $tpl;
        } /*}}}*/

        function sub_mutu_setup_indikator_add ($base) /*{{{*/
        {
            #if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

            $tpl = $base->_get_tpl('mutu_setup_indikator_add.html');

            $mmiid = @intval($this->get_var('mmiid'));
            $act = $this->get_var('act');

            if ($act) {
                $base->db->BeginTrans();

                $record = array();
                $record['indikator_name'] = $this->get_var('indikator_name');
                $record['parent_mmiid'] = ($this->get_var('parent_mmiid')) ? $this->get_var('parent_mmiid') : NULL;
                $record['is_aktif'] = $this->get_var('is_aktif');
                $record['is_manual'] = $this->get_var('is_manual');
                $record['level'] = ($this->get_var('parent_mmiid')) ? 2 : 1;
                $record['type_detail'] = $this->get_var('type_detail');
                $record['did'] = ($this->get_var('did')) ? $this->get_var('did') : NULL;
                $record['standard'] = $this->get_var('standard');

                if ($mmiid <> 0 ) {
                    $record['modify_id'] = $_SESSION['userdata']->pid;
                    $record['modify_time'] = 'NOW()';

                    $sql = "SELECT * FROM mutu_mst_indikator WHERE mmiid = ".$mmiid;
                    $rs = $base->dbQuery($sql);
                    $newsql = $base->db->GetUpdateSQL($rs, $record);
                    $ok = $base->dbQuery($newsql);

                } else {
                    $record['create_id'] = $record['modify_id'] = $_SESSION['userdata']->pid;

                    $sql = "SELECT * FROM mutu_mst_indikator WHERE 1 = 2";
                    $rs = $base->dbQuery($sql);
                    $newsql = $base->db->GetInsertSQL($rs, $record);
                    $ok = $base->dbQuery($newsql);
                }

                if ($base->db->debug) {
                    $base->db->RollBackTrans();
                    die('DEBUG SYSTEM');
                }

                if ($ok) {
                    $base->db->CommitTrans();
                    die('<script language="javascript">window.alert(\'Data Berhasil Disimpan !!!\');window.close();window.opener.location.reload();</script>');
                } else {
                    $base->db->RollBackTrans();
                    die('<script language="javascript">window.alert(\'Data Gagal Disimpan !!!\');window.history.back();</script>');
                }
            }

            $sql = "SELECT * FROM mutu_mst_indikator WHERE mmiid = ".$mmiid;
            $rs = $base->dbQuery($sql);

            if ($rs->EOF) {
                $indikator_name = $parent_mmiid = $type_detail = $did = $standard = '';
                $is_aktif = $is_manual = 't';
            } else {
                $indikator_name = $rs->fields['indikator_name'];
                $parent_mmiid = $rs->fields['parent_mmiid'];
                $type_detail = ($rs->fields['parent_mmiid']) ? $rs->fields['type_detail'] : '';
                $did = $rs->fields['did'];
                $is_aktif = $rs->fields['is_aktif'];
                $is_manual = $rs->fields['is_manual'];
                $standard = $rs->fields['standard'];
            }

            $sqlp = "SELECT indikator_name, mmiid FROM mutu_mst_indikator WHERE parent_mmiid IS NULL ORDER BY mmiid";
            $rsp = $base->dbQuery($sqlp);

            $sqlt = "SELECT 'Numerator' AS name, 1 AS id UNION SELECT 'Denominator' AS name, 2 AS id ORDER BY id";
            $rst = $base->dbQuery($sqlt);

            $sqld = "SELECT name_formal, did FROM department WHERE did NOT IN (29, 66, 57, 67, 316, 81, 26, 301, 302, 77, 54, 10, 97, 308, 309, 310, 307, 306) ORDER BY name_formal";
            $rsd = $base->dbQuery($sqld);

            $tpl->assign(array(
                'VMMIID'        => $mmiid,
                'TITLE'         => ($mmiid == 0) ? $base->getLang('Tambah Master Indikator') : $base->getLang('Edit Master Indikator'),
                'NAMA'          => $base->getLang('Nama Indikator'),
                'VNAMA'         => $indikator_name,
                'HEADER'        => $base->getLang('Header Indikator'),
                'CBHEADER'      => $rsp->getMenu2('parent_mmiid', $parent_mmiid, true, false, 0, 'class="textbox" id="parent_mmiid" onchange="cekType();"'),
                'TYPE'          => $base->getLang('Type Detail'),
                'CBTYPE'        => $rst->getMenu2('type_detail', $type_detail, true, false, 0, 'class="textbox" id="type_detail" onchange="cekType();"'),
                'DEPT'          => $base->getLang('Department'),
                'CBDID'         => $rsd->getMenu2('did', $did, true, false, 0, 'class="textbox" id="did" onchange="cekDid();"'),
                'STATUS'        => $base->getLang('Status Aktif'),
                'AKTIF'         => $base->getLang('Aktif'),
                'CHKAKTIF'      => ($is_aktif == 't') ? 'checked=checked' : '',
                'UNAKTIF'       => $base->getLang('Tidak Aktif'),
                'CHKUNAKTIF'    => ($is_aktif == 't') ? '' : 'checked=checked',
                'MANUAL'        => $base->getLang('Is Manual'),
                'CHKMANUAL'     => ($is_manual == 't') ? 'checked=checked' : '',
                'CHKSYSTEM'     => ($is_manual == 't') ? '' : 'checked=checked',
                'STD'           => $base->getLang('Standard'),
                'VSTD'          => $standard,
                'SAVE'          => $base->getLang('Simpan'),
                'CLOSE'         => $base->getLang('Tutup'),
                'SID'           => MYSID,
            ));

            $this->tpl = $tpl;
        } /*}}}*/

        function sub_mutu_list_indikator ($base) /*{{{*/
        {
                //if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

            $tpl = $base->_get_tpl('mutu_list_indikator.html');
            $show = $this->get_var('show','0');
            $is_excel = $this->get_var('is_excel');
            $is_print = $this->get_var('is_print');
            if ($is_excel=='yes') {
                header('content-type: application/vnd.ms-excel');
                header('Content-Disposition: attachment; filename=mutu_list_indikator.xls');
                $tpl = $base->_get_tpl('mutu_list_indikator_prn.html');

                // CSS. dadan 2006-08-31
                $filename   = $base->kcfg['basedir']."/images/style.css";
                $fd         = fopen ($filename, "r");
                $css        = fread ($fd, filesize ($filename));
                fclose ($fd);
                $tpl->assign('STYLE.CSS', $css);

                $tpl->defineDynamicBlock('XLSHIDE');
                $tpl->assign('XLSHIDE', '');
            } elseif ($is_print=='yes')
                $tpl = $base->_get_tpl('mutu_list_indikator_prn.html');

            $dp = New Dateparse;
            $tpl->defineDynamicBlock('tgl');
            $m = $this->get_var('m', date('m'));
            $y = $this->get_var('y', date('Y'));
            $room_id = $this->get_var('room_id');
            $did = $this->get_var('did', 5);
            $bulan = ($m < 10) ? "0".@intval($m) : $m;

            $day = @intval(date('t', strtotime("01-".$m."-".$y)));  
            for ($i = 1; $i <= $day; $i++) { 
                $tpl->assignDynamic('tgl', array(
                    'VTGL'  => $i,
                ));

                $tpl->parseConcatDynamic('tgl');
            }

            $addSQL = '';
            if ($did)
                $addSQL = "AND b.did = ".$did;

        if($show=='1'){
            $sql = "SELECT a.mmiid, a.indikator_name, a.is_manual, a.is_aktif, a.parent_mmiid, a.type_detail,
			b.indikator_name AS header_name, b.is_manual AS header_manual, b.is_aktif AS header_status
                    FROM mutu_mst_indikator a, mutu_mst_indikator b
                    WHERE b.mmiid = a.parent_mmiid AND a.is_aktif IS TRUE $addSQL
                    ORDER BY a.parent_mmiid, a.mmiid";
	  //   $this->myprint_r($sql);
            $rs = $base->dbQuery($sql);

            $tpl->defineDynamicBlock('row');
            $colrow = $day+2;
	    $data_kosong = false;
            if ($rs->EOF) {
                $tpl->assign('row', '<tr><td colspan="'.$colrow.'" align="center">Data Tidak Ditemukan</td></tr>');
		$data_kosong = true;
	    }

            $parent_mmiid = '';
            $header_name = '';
            while (!$rs->EOF) {
                if ($parent_mmiid != $rs->fields['parent_mmiid'])
                    $tr_head = '<tr><td colspan="'.$colrow.'"><b>'.$rs->fields['header_name'].' '.$rs->fields['parent_mmiid'].'</b></td></tr>';
                else
                    $tr_head = '';

                $addSQL = "";
                if ($room_id)
                    $addSQL = "AND room_id = '$room_id'";

                $bulan = ($m < 10) ? "0".@intval($m) : $m;
                if ($rs->fields['is_manual'] == 't')
                    $sqld = "SELECT mmiid, DATE_PART('day', tanggal) AS tgl, jumlah
                            FROM mutu_list_indikator
                            WHERE is_show IS TRUE AND TO_CHAR(tanggal, 'MM-YYYY') = '$bulan-$y' AND mmiid = {$rs->fields['mmiid']} $addSQL";
                elseif ($rs->fields['mmiid'] == 19 || $rs->fields['mmiid'] == 30 || $rs->fields['mmiid'] == 41) // Jumlah Pasien Baru
                    $sqld = "SELECT {$rs->fields['mmiid']} AS mmiid, DATE_PART('day', c.start_booked) AS tgl, COUNT(b.regpid) AS jumlah
                            FROM person a, regpatient b, vhotel_allbed c
                            WHERE a.pid = b.pid AND c.hbid = b.current_bed_nr AND c.room_prefix = '$room_id'
                                AND TO_CHAR(c.start_booked, 'MM-YYYY') = '$bulan-$y' AND b.is_inpatient IS TRUE
                            GROUP BY DATE_PART('day', c.start_booked)
                            UNION ALL
                            SELECT {$rs->fields['mmiid']} AS mmiid, DATE_PART('day', a.start_date) AS tgl, COUNT(a.regpid) AS jumlah
                            FROM patient_bed_usage a, vhotel_allbed b
                            WHERE b.hbid = a.hbid  AND b.room_prefix = '$room_id'
                                AND TO_CHAR(a.start_date, 'MM-YYYY') = '$bulan-$y' AND a.hbid_to IS NOT NULL
                            GROUP BY DATE_PART('day', a.start_date)";
                elseif ($rs->fields['mmiid'] == 24 || $rs->fields['mmiid'] == 33) // Jumlah Pasien Operasi
                    $sqld = "SELECT {$rs->fields['mmiid']} AS mmiid, DATE_PART('day', a.tgl_operasi) AS tgl, COUNT(a.regpid) AS jumlah
                            FROM or_order a
                            INNER JOIN regpatient b ON (b.regpid = a.regpid)
                            INNER JOIN vhotel_allbed c ON (c.hbid = b.current_bed_nr)
                            WHERE a.status_approve = 1 AND c.room_prefix = '$room_id' AND TO_CHAR(a.tgl_operasi, 'MM-YYYY') = '$bulan-$y'
                            GROUP BY DATE_PART('day', a.tgl_operasi)";
                elseif ($rs->fields['mmiid'] == 45) // Jumlah Pasien Bayi Lahir
                    $sqld = "SELECT {$rs->fields['mmiid']} AS mmiid, DATE_PART('day', b.date_birth) AS tgl, COUNT(a.childpid) AS jumlah
                            FROM mom_child a
                            INNER JOIN person b ON (b.pid = a.childpid)
                            INNER JOIN regpatient c ON (c.regpid = a.child_regpid)
                            INNER JOIN vhotel_allbed d ON (d.hbid = c.current_bed_nr)
                            WHERE d.room_prefix = '$room_id' AND TO_CHAR(b.date_birth, 'MM-YYYY') = '$bulan-$y'
                            GROUP BY DATE_PART('day', b.date_birth)";
                elseif ($rs->fields['mmiid'] == 26) // Jumlah Visit
                    $sqld = "SELECT {$rs->fields['mmiid']} AS mmiid, DATE_PART('day', a.tgl_kunjungan) AS tgl, COUNT(a.regpid) AS jumlah
                            FROM kunjungan_dokter a
                            INNER JOIN regpatient b ON (b.regpid = a.regpid)
                            INNER JOIN vhotel_allbed c ON (c.hbid = b.current_bed_nr)
                            WHERE c.room_prefix = '$room_id' AND TO_CHAR(a.tgl_kunjungan, 'MM-YYYY') = '$bulan-$y'
                            GROUP BY DATE_PART('day', a.tgl_kunjungan)";
                elseif ($rs->fields['mmiid'] == 270 || $rs->fields['mmiid'] == 273) // Jumlah semua pasien true emergency yang mendapat pertolongan diunit gawat darurat dalam periode waktu yang sama
                    $sqld = "SELECT {$rs->fields['mmiid']} AS mmiid, DATE_PART('day', a.reg_date) AS tgl,
                                COUNT(CASE WHEN a.emg_type = 'Darurat' OR a.emg_type = 'Gawat Darurat' OR a.emg_type = 'True Emergency' THEN a.regpid END) AS jumlah
                            FROM regpatient a
                            INNER JOIN department b ON b.did = a.current_dept_nr
                            WHERE a.is_discharged = 't' AND b.dept_code IN ('ugd') AND TO_CHAR(a.reg_date, 'MM-YYYY') = '$bulan-$y'
                            GROUP BY tgl";
                elseif ($rs->fields['mmiid'] == 49) // Jumlah Operasi Cito SC
                    $sqld = "SELECT {$rs->fields['mmiid']} AS mmiid, DATE_PART('day', a.tgl_operasi) AS tgl, COUNT(a.regpid) AS jumlah
                            FROM or_order a
                            INNER JOIN regpatient b ON (b.regpid = a.regpid)
                            INNER JOIN vhotel_allbed c ON (c.hbid = b.current_bed_nr)
                            WHERE a.status_approve = 1 AND c.room_prefix = '$room_id' AND TO_CHAR(a.tgl_operasi, 'MM-YYYY') = '$bulan-$y' AND a.use_type = 2
                            GROUP BY DATE_PART('day', a.tgl_operasi)";
                elseif ($rs->fields['mmiid'] == 143){ // Jumlah Pasien Operasi Elektif
                    $sqld = "SELECT {$rs->fields['mmiid']} AS mmiid, DATE_PART('day', a.tgl_operasi) AS tgl, COUNT(a.ooid) AS jumlah
                            FROM or_order a
                            LEFT JOIN or_order_tdk c on a.ooid = c.ooid
                            LEFT JOIN or_tindakan d on c.otdkid = d.otdkid
                            LEFT JOIN or_jenis e on e.orjid = d.orjid
                            LEFT JOIN or_anastesi f ON (c.oaid=f.oaid)
                            LEFT JOIN or_asa g ON (c.oasaid=g.oasaid)
                            LEFT JOIN use_type j ON c.use_type = j.utid, regpatient b
                            LEFT JOIN insurance_firm h ON (b.ifirm_id = h.ifirm_id)
                            WHERE a.regpid = b.regpid AND a.status_approve = 1 AND c.use_type = 1
                                AND TO_CHAR(a.tgl_operasi, 'MM-YYYY') = '$bulan-$y' AND a.type_ok = 1
                            GROUP BY a.ooid, b.pid, b.reg_date, b.discharge_date, a.tgl_operasi, a.tgl_selesai, a.doctor_id,
                                a.log_operasi, a.is_odc, a.or_type, e.nama, d.tdkname, c.ootid, a.regpid, f.oa_name, g.asa_name,
                                h.ifirm_name, c.detail_tindakan, j.utname, c.jam_masuk_kamar_ok, c.jam_keluar_kamar_ok, c.jam_selesai_operasi";

//                                echo "<pre>".$sqld."</pre>";
                }
                elseif ($rs->fields['mmiid'] == 147 || $rs->fields['mmiid'] == 149 || $rs->fields['mmiid'] == 151 || $rs->fields['mmiid'] == 153 || $rs->fields['mmiid'] == 156 || $rs->fields['mmiid'] == 158 || $rs->fields['mmiid'] == 336){ // Jumlah Pasien Yang Dilakukan Operasi
                    $sqld = "SELECT {$rs->fields['mmiid']} AS mmiid, DATE_PART('day', a.tgl_operasi) AS tgl, COUNT(a.ooid) AS jumlah
                            FROM or_order a
                            WHERE a.status_approve = 1 AND TO_CHAR(a.tgl_operasi, 'MM-YYYY') = '$bulan-$y' AND a.type_ok = 1
                            GROUP BY DATE_PART('day', a.tgl_operasi)";
                         //   echo "<pre>".$sqld."</pre>";
                        }
                elseif ($rs->fields['mmiid'] == 189 || $rs->fields['mmiid'] == 263 || $rs->fields['mmiid'] == 264){ // Jumlah Pemeriksaan Radiologi
                    $sqld = "SELECT {$rs->fields['mmiid']} AS mmiid, DATE_PART('day', a.tgl_order) AS tgl, COUNT(b.roid) AS jumlah
                            FROM radiologi_order_mst a
                            INNER JOIN radiologi_order b ON b.romid = a.romid
                            INNER JOIN radiologi_setup c ON c.rsid = b.rsid
                            WHERE TO_CHAR(a.tgl_order, 'MM-YYYY') = '$bulan-$y' AND a.is_valid = 't' AND c.rgrid = 109
                            GROUP BY DATE_PART('day', a.tgl_order)";
                          //  echo "<pre>".$sqld."</pre>";
                        }
    		elseif ($rs->fields['mmiid'] == 174) // Jumlah Kertas Resep Dalam Sebulan
                    $sqld = "SELECT {$rs->fields['mmiid']} AS mmiid, DATE_PART('day', a.tanggal) AS tgl, COUNT(a.no_resep) AS jumlah
                            FROM transaksi a
                            WHERE a.not_billed = 'f' AND TO_CHAR(a.tanggal, 'MM-YYYY') = '$bulan-$y'
                            GROUP BY DATE_PART('day', a.tanggal)";
		elseif ($rs->fields['mmiid'] == 182) // Jumlah Seluruh Pengambilan Sampel
                    $sqld = "SELECT {$rs->fields['mmiid']} AS mmiid, DATE_PART('day', a.order_date) AS tgl, COUNT(a.locid) AS jumlah
                            FROM laboratory_order_chem a
                            WHERE a.is_valid IS TRUE AND TO_CHAR(a.order_date, 'MM-YYYY') = '$bulan-$y'
                            GROUP BY DATE_PART('day', a.order_date)";
        elseif($rs->fields['mmiid'] == 160) ## jumlah pasien yang dirawat di ICU
        {
                
                    $sqld = "
                    SELECT x.mmiid as mmiid,x.tgl as tgl,sum(x.jumlah) as jumlah FROM (SELECT 160 as mmiid,DATE_PART('day', a.reg_date) AS tgl,(count(a.regpid)) as jumlah
                    FROM regpatient a 
                    where a.is_inpatient = 't'
                    and a.current_dept_nr='5'
                    and ((a.current_bed_nr in (SELECT hbid FROM hotel_bed where hrid in (select hrid from hotel_room where hcid = 8))) or (a.current_bed_nr in (SELECT hbid_to::integer FROM patient_bed_usage where date(create_time)= date(now()) and hbid_to::integer in(SELECT hbid FROM hotel_bed where hrid in (select hrid from hotel_room where hcid = 8)))))
                    and TO_CHAR(a.reg_date, 'MM-YYYY') = '$bulan-$y' 
                    group by a.reg_date

                    UNION ALL

                    SELECT 160 as mmiid,DATE_PART('day', a.create_time) AS tgl,count(a.*) as jumlah
                        FROM patient_bed_usage a where hbid_to != ''
                        and a.hbid_to::integer in (SELECT hbid FROM hotel_bed where hrid in (SELECT hrid FROM hotel_room where hcid = 8))
                         and TO_CHAR(a.create_time, 'MM-YYYY') = '$bulan-$y'
                         group by a.create_time) x

                    group by x.mmiid,x.tgl
                    ";
             
        }
        elseif($rs->fields['mmiid']==28 || $rs->fields['mmiid']==242 || $rs->fields['mmiid']==323 || $rs->fields['mmiid']==238)
        {
            if($room_id == '')
            {

            }
            else
            {

                # set_bulan_sebelum 
               if($bulan == '01')
               {
                $bulan_before = '12';
                $tahun_before = $y-1;
               }
               else
               {
                $bulan_before = $bulan-1;
                $tahun_before = $y;

                    if($bulan_before < 10)
                    {
                        $bulan_before = '0'.$bulan_before;
                    }
               }

             $day_last = explode('-',date('d-'.$bulan_before.'-'.$tahun_before));

             $jum_before = $base->dbGetone("SELECT sum(x.jumlah) as jumlah FROM (SELECT {$rs->fields['mmiid']} as mmiid,DATE_PART('day', a.start_date) AS tgl,count(a.*) as jumlah
                        FROM patient_bed_usage a where hbid is not null
                        and a.hbid in (SELECT hbid FROM hotel_bed where hrid in (SELECT hrid FROM hotel_room where room_prefix = '".$this->get_var('room_id')."'))
                         and TO_CHAR(a.start_date, 'MM-YYYY') = '$bulan_before-$tahun_before'
                         and DATE_PART('day', a.start_date) = '".$day_last[0]."'
                         group by a.start_date

                    UNION ALL

                    SELECT {$rs->fields['mmiid']} as mmiid,DATE_PART('day', a.create_time) AS tgl,count(a.*) as jumlah
                        FROM patient_bed_usage a where hbid_to != ''
                        and a.hbid_to::integer in (SELECT hbid FROM hotel_bed where hrid in (SELECT hrid FROM hotel_room where room_prefix = '".$this->get_var('room_id')."'))
                         and TO_CHAR(a.create_time, 'MM-YYYY') = '$bulan_before-$tahun_before'
                         and DATE_PART('day', a.create_time) = '".$day_last[0]."'
                         group by a.create_time) x

                    group by x.mmiid,x.tgl");
             

            if($jum_before == '')
            {
                $jum_before = 0;
            }

             //      echo "<pre>".$ssq."</pre>";


            $sqld = "
                    SELECT x.mmiid as mmiid,x.tgl as tgl,(sum(x.jumlah) + (CASE WHEN x.tgl = 1 THEN {$jum_before} ELSE 0 END)) as jumlah FROM ( SELECT {$rs->fields['mmiid']} as mmiid,DATE_PART('day', a.start_date) AS tgl,count(a.*) as jumlah
                        FROM patient_bed_usage a where hbid is not null
                        and a.hbid::integer in (SELECT hbid FROM hotel_bed where hrid in (SELECT hrid FROM hotel_room where room_prefix = '".$this->get_var('room_id')."'))
                         and TO_CHAR(a.start_date, 'MM-YYYY') = '$bulan-$y'
                         group by a.start_date

                    UNION ALL

                    SELECT {$rs->fields['mmiid']} as mmiid,DATE_PART('day', a.create_time) AS tgl,count(a.*) as jumlah
                        FROM patient_bed_usage a where hbid_to != ''
                        and a.hbid_to::integer in (SELECT hbid FROM hotel_bed where hrid in (SELECT hrid FROM hotel_room where room_prefix = '".$this->get_var('room_id')."'))
                         and TO_CHAR(a.create_time, 'MM-YYYY') = '$bulan-$y'
                         group by a.create_time) x

                    group by x.mmiid,x.tgl
                    ";
                
                // echo "<pre>".$sqld."</pre>";
            }
        }

        elseif($rs->fields['mmiid']==184)
        {
            $sqld = "SELECT {$rs->fields['mmiid']} as mmiid,DATE_PART('day',a.order_date) as tgl,COALESCE(COUNT(a.locid),0) as jumlah
                                    FROM laboratory_order_chem a
                                    LEFT JOIN regpatient b ON (a.regpid=b.regpid)
                                    WHERE TO_CHAR(a.order_date, 'MM-YYYY') = '$bulan-$y'
                                    group by DATE_PART('day',a.order_date)
                                    ";


//                                    echo "<pre>".$sqld."</pre>";
        }


        elseif($rs->fields['mmiid']==307)
        {
            $sqld = "SELECT {$rs->fields['mmiid']} as mmiid,DATE_PART('day',b.order_date) as tgl, COUNT(a.lodid) as jumlah
                    FROM laboratory_order_chem_detail a
                    LEFT JOIN bill_patient_row e ON e.bphid = 4 AND e.bill_id = a.lodid, laboratory_order_chem b, laboratory_param c, lab_paramgroup d, regpatient f
                    WHERE a.locid = b.locid AND a.lpid = c.lpid AND c.lpgid = d.lpgid AND TO_CHAR(b.order_date, 'MM-YYYY') = '$bulan-$y'
                        AND f.regpid = b.regpid
                        AND a.is_result IS TRUE
                        --AND a.is_billed='t' AND a.lpid_parent IS NULL
                    GROUP BY DATE_PART('day',b.order_date)";
        }

                /*elseif ($rs->fields['mmiid'] == 238) // Jumlah Pasien Baru Rawat Inap Dalam 1 Bulan
                {
                    loadClass('modules.report');
                    $rp = new report($base);





                    for ($i = 1; $i <= $day; $i++) {
                        $dnow = date('d-m-Y');
                        $sdate = $i.'-'.$bulan."-".$y;
                        $nextday = date ("d-m-Y", strtotime("+1 day", strtotime($sdate)));

                        // Jika Lebih Dari Tanggal Sekarang Harus 0
                        $jumlah_pasien = (strtotime($sdate) > strtotime($dnow)) ? 0 : $rp->_patient_sebelum_hrid($base, -1, $nextday, $room_id, true);

                        // Data Jumlah Pasien Per Tanggal
                        $variabel_238[$rs->fields['mmiid']][$i] += $jumlah_pasien;

                        // Data Jumlah Pasien Per Bulan
                        $total_238[$rs->fields['mmiid']] += $jumlah_pasien;

                        // Data Jumlah Pasien Dalam Persen
                        if ($rs->fields['type_detail'] == 1) //numerator
                            $tot_persen_238[$rs->fields['parent_mmiid']]['numerator'] += $jumlah_pasien;
                        else
                            $tot_persen_238[$rs->fields['parent_mmiid']]['denumerator'] += $jumlah_pasien;
                    }
                }*/
                else {										
                    // $sqld = "SELECT NULL WHERE 1=2";
                    $rs->fields['is_manual'] = 't';
                    $sqld = "SELECT mmiid, DATE_PART('day', tanggal) AS tgl, jumlah
                            FROM mutu_list_indikator
                            WHERE is_show IS TRUE AND TO_CHAR(tanggal, 'MM-YYYY') = '$bulan-$y' AND mmiid = {$rs->fields['mmiid']} $addSQL";
                }

                $rsd = $base->dbQuery($sqld);

               //if($rs->fields['mmiid']==160) echo '<br><br><br><br><br>'.$rsd;
								
		if ($parent_mmiid != $rs->fields['parent_mmiid'] && $parent_mmiid!='') {
		    $colrow2 = $colrow-2;
                    // $tot_persen = '<tr><td colspan="' . $colrow2 . '"><b>Total '.$header_name.' ()</b></td></tr>';
                    $tr_tot_persen = '<tr>
					<td colspan="' . $colrow2 . '" align="right"><b>TOTAL (%)</b>&nbsp;&nbsp;&nbsp;<i>((Numerator/Denominator) * 100)</i></td>
					<td>&nbsp;</td>
					<td align="center">' . $tot_persen2 . '</td>			
				      </tr>';
                } else {
                    $tr_tot_persen = '';
		}

                if ($rsd->EOF)
                    $variabel = array();

                while (!$rsd->EOF) {
                    $variabel[$rsd->fields['mmiid']][$rsd->fields['tgl']] += $rsd->fields['jumlah'];
                    $total[$rsd->fields['mmiid']] += $rsd->fields['jumlah'];
										
		    if ($rs->fields['type_detail']==1) { //numerator
			$tot_persen[$rs->fields['parent_mmiid']]['numerator'] += $rsd->fields['jumlah'];
		    } else {
			$tot_persen[$rs->fields['parent_mmiid']]['denumerator'] += $rsd->fields['jumlah'];
		    }

                    $rsd->MoveNext();
                }


           //     if($rs->fields['mmiid']) $this->myprint_r($variabel);

		/*if ($rs->fields['mmiid'] == 238) {
                    // Data Jumlah Pasien Per Tanggal
                    $variabel = $variabel_238;

                    // Data Jumlah Pasien Per Bulan
                    $total = $total_238;

                    // Data Jumlah Pasien Dalam Persen
                    $tot_persen = $tot_persen_238;
                }*/
								
		if ($tot_persen[$rs->fields['parent_mmiid']]['denumerator']!='' AND $tot_persen[$rs->fields['parent_mmiid']]['denumerator']!='0') {
		    $tot_persen2 = ($tot_persen[$rs->fields['parent_mmiid']]['numerator'] / $tot_persen[$rs->fields['parent_mmiid']]['denumerator'])*100;
		    $tot_persen2 = round($tot_persen2,2);
		} else {
		    $tot_persen2 = 0;
		}

                if ($variabel) {
                    foreach ($variabel as $myid => $myjum) {
                        for ($i = 1; $i <= $day; $i++) {
                            $tgl = date('d-m-Y', strtotime($i.'-'.$m.'-'.$y));
                            $jumlah = ($myjum[$i]) ? $myjum[$i] : 0;
                            $jumlah = ($rs->fields['is_manual'] == 'f' || $is_excel=='yes' || $is_print=='yes') ? $jumlah : '<a href="#" onclick="viewData('.$rs->fields['mmiid'].', \''.$room_id.'\', \''.$tgl.'\', \''.$did.'\')";>'.$jumlah.'</a>';
                            $jmlbln .= '<td align="center">'.$jumlah.'</td>';
                        }
                    }
                } else {
                    for ($i = 1; $i <= $day; $i++) {
                        $tgl = date('d-m-Y', strtotime($i.'-'.$m.'-'.$y));
                        $jumlah = ($rs->fields['is_manual'] == 'f' || $is_excel=='yes' || $is_print=='yes') ? 0 : '<a href="#" onclick="viewData('.$rs->fields['mmiid'].', \''.$room_id.'\', \''.$tgl.'\', \''.$did.'\')";>0</a>';
                        $jmlbln .= '<td align="center">'.$jumlah.'</td>';
                    }
                }

                $tpl->assignDynamic('row', array(
                    'HEAD'      => $tr_head,
                    'VNAMA'      => "&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;".$rs->fields['indikator_name'].' '.$rs->fields['mmiid']


                    ,
                    'VJML'      => $jmlbln,
                    'TOTAL_PERSEN'	=> $tr_tot_persen,
                    'VTOT'      => ($total[$rs->fields['mmiid']]) ? $total[$rs->fields['mmiid']] : 0,
                ));

                $parent_mmiid = $rs->fields['parent_mmiid'];
                $header_name = $rs->fields['header_name'];
                unset($variabel);
                $jmlbln = '';

                $tpl->parseConcatDynamic('row');
                $rs->MoveNext();
            }
            
        }
        else
        {
            $tpl->assign(array(
                'TOTAL_PERSEN'=>'',
                'HEAD'=>'',
                'VNAMA'=>'',
                'VJML'=>'',
                'VTOT'=>'',
                ));
        }

            $sqld = "SELECT (CASE WHEN did='304' THEN 'IGD'
                                  WHEN did='324' THEN 'OK UMUM'
                                  ELSE name_formal END) as name_formal,did FROM department WHERE did NOT IN (29, 66, 57, 67, 316, 81, 6, 301, 302, 77, 54, 10, 97, 308, 309, 310, 307, 306) ORDER BY name_formal";
            $rsd = $base->dbQuery($sqld);
						
	    if (!$data_kosong && $show == '1') {
		$tr_tot_persen = '<tr>
					<td colspan="' . $colrow2 . '" align="right"><b>TOTAL (%)</b>&nbsp;&nbsp;&nbsp;<i>((Numerator/Denominator) * 100)</i></td>
					<td>&nbsp;</td>
					<td align="center">' . $tot_persen2 . '</td>
				</tr>';
	    } else {
		$tr_tot_persen = '';
	    }


       // echo $show;

            if ($did != 5)
                $room_name = "-";
            elseif ($room_id == '')
                $room_name = "Semua";
            elseif ($room_id != '')
                $room_name = $this->_get_room_name($base, $room_id);

            $this->_infors($base, $tpl);
            $tpl->assign(array(
							'TITLE'     => $base->getLang('LIST INDIKATOR MUTU'),
							'PERIODE'   => $base->getLang('Periode'),
							'CBBLN'     => '<select name="m" id="m">'.$dp->get_combo_option_month_long_ina($m)."</select>",
							'VBLN'      => $this->_get_month($m),
							'BLN'       => $m,
							'CBTHN'     => '<select name="y" id="y">'.$dp->get_combo_option_year($y, 2016, date('Y')).'</select>',
							'VTHN'      => $y,
							'DEPT'      => $base->getLang('Department'),
							'CBDID'     => $rsd->getMenu2('did', $did, false, false, 0, 'class="textbox" id="did" onchange="cekRoom();"'),
							'VDEPT'     => $base->dbGetOne("SELECT name_formal FROM department WHERE is_inactive IS FALSE AND is_del IS FALSE AND did = ".$did),
							'ROOM'      => $base->getLang('Ruangan'),
							'CBROOM'    => $this->_get_room_name($base, $room_id, 'combo_indikator'),
							'ROOMID'    => $room_id,
							'VROOM'     => $room_name,
							'VIEW'      => $base->getLang('View'),
							'ADD'       => $base->getLang('Add'),
							'NAMA'      => $base->getLang('Nama Indikator'),
							'TGL'       => $base->getLang('Tanggal'),
							'VCOLS'     => $day,
							'JML'       => $base->getLang('Jumlah'),
							'TOTAL_PERSEN2'	=> $tr_tot_persen,
							'komen_depan'=> ($show=='0') ? '<!--' : '',
							'komen_belakang'=> ($show=='0') ? '-->' : '',
							'DISP_LISTING'=> ($show=='0') ? 'display:none;' : '',
							'SID'       => MYSID,
            ));

            $this->tpl = $tpl;
        } /*}}}*/

        function sub_mutu_list_indikator_add ($base) /*{{{*/
        {
            #if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

            $tpl = $base->_get_tpl('mutu_list_indikator_add.html');

            $dp = New Dateparse;
            $tpl->defineDynamicBlock('row');
            $mmiid = @intval($this->get_var('mmiid'));
            $did = $this->get_var('did');
            $room_id = $this->get_var('room_id');
            $tgl = $this->get_var('tgl', date('d-m-Y'));
            $tgl =  date('Y-m-d', strtotime($tgl));
            $userid = $_SESSION['userdata']->pid;
            $act = $this->get_var('act');

            if ($act) {
                $base->db->BeginTrans();

                $mliid = @intval($this->get_var('mliid'));

                if ($mliid <> 0) {
                    $sql = "UPDATE mutu_list_indikator SET is_show = 'f', modify_time = NOW(), modify_id = $userid WHERE mliid = ".$mliid;
                    $ok = $base->dbQuery($sql);
                }

                $record = array();
                $record['mmiid'] = $mmiid;
                $record['tanggal'] = $tgl;
                $record['room_id'] = $room_id;
                $record['jumlah'] = $this->get_var('jumlah');
                $record['create_id'] = $record['modify_id'] = $userid;

                $sql = "SELECT * FROM mutu_list_indikator WHERE 1 = 2";
                $rs = $base->dbQuery($sql);
                $newsql = $base->db->GetInsertSQL($rs, $record);
                $ok = $base->dbQuery($newsql);

                if ($base->db->debug) {
                    $base->db->RollBackTrans();
                    die('DEBUG SYSTEM');
                }

                if ($ok) {
                    $base->db->CommitTrans();
                    die('<script language="javascript">window.alert(\'Data Berhasil Diproses !!!\');window.close();window.opener.location.reload();</script>');
                } else {
                    $base->db->RollBackTrans();
                    die('<script language="javascript">window.alert(\'Data Gagal Diproses !!!\');window.history.back();</script>');
                }
            }

            $sql = "SELECT a.mmiid, a.indikator_name AS var, COALESCE(b.mliid, 0) AS mliid, b.tanggal AS tgl, b.create_time AS tglc, b.modify_time AS tgle, get_name(b.modify_id) AS user,
                        COALESCE(b.is_show, 't') AS is_show, COALESCE(b.jumlah, 0) AS jumlah
                    FROM mutu_mst_indikator a
                    LEFT JOIN mutu_list_indikator b ON (a.mmiid = b.mmiid AND b.room_id = '$room_id' AND DATE(b.tanggal) = '$tgl')
                    WHERE a.mmiid = $mmiid
                    ORDER BY COALESCE(b.is_show, 't') DESC, b.modify_time DESC LIMIT 6";
            $rs = $base->dbQuery($sql);

            $no = 1;
            while (!$rs->EOF) {
                if ($rs->fields['is_show'] == 't') {
                    $variabel = $rs->fields['var'];
                    $mliid = $rs->fields['mliid'];
                    $jumlah = $rs->fields['jumlah'];
                } else {
                    $history = true;
                    $tpl->assignDynamic('row', array(
                        'VNO'       => $no++,
                        'VTGL'      => $dp->dbtstamp2stringina(date('Y-m-d', strtotime($rs->fields['tgl']))).' '.date('h:i', strtotime($rs->fields['tglc'])),
                        'VTGLE'     => $dp->dbtstamp2stringina(date('Y-m-d', strtotime($rs->fields['tgle']))).' '.date('h:i', strtotime($rs->fields['tgle'])),
                        'VUSERE'    => $rs->fields['user'],
                        'VJMLE'     => $rs->fields['jumlah'],
                    ));

                    $tpl->parseConcatDynamic('row');
                }

                $rs->MoveNext();
            }

            if (!$history)
                $tpl->assign('row', '<tr><td colspan="5" align="center">Data Tidak Ditemukan</td></tr>');

            $tpl->assign(array(
                'TITLE'     => $base->getLang('Lihat Jumlah (').$variabel.')',
                'VAR'       => $base->getLang('Variabel'),
                'VVAR'      => $variabel,
                'VMMIID'    => $mmiid,
                'DEPT'      => $base->getLang('Department'),
                'VDEPT'     => $base->dbGetOne("SELECT name_formal FROM department WHERE did = ".$did),
                'ROOM'      => $base->getLang('Ruangan'),
                'VROOM'     => $room_id ? $this->_get_room_name($base, $room_id) : '',
                'VROOMID'   => $room_id,
                'TGL'       => $base->getLang('Tanggal'),
                'VTGL'      => $tgl,
                'VTG'       => $dp->dbtstamp2stringina(date('Y-m-d', strtotime($tgl))),
                'JML'       => $base->getLang('Jumlah'),
                'VMLIID'    => $mliid,
                'VJML'      => $jumlah,
                'SUBTITLE'  => $base->getLang('History 5 Jumlah (').$variabel.')',
                'NO'        => $base->getLang('No'),
                'TGLE'      => $base->getLang('Tanggal Edit'),
                'USERE'     => $base->getLang('User Edit'),
                'SAVE'      => $base->getLang('Simpan'),
                'CLOSE'     => $base->getLang('Tutup'),
                'SID'       => MYSID,
            ));

            $this->tpl = $tpl;
        } /*}}}*/

        function sub_mutu_laporan_rekapan_sensus_harian ($base) /*{{{*/
        {
           // if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

            $tpl = $base->_get_tpl('mutu_laporan_rekapan_sensus_harian.html');

            $is_excel = $this->get_var('is_excel');
            $is_print = $this->get_var('is_print');
            if ($is_excel == 'yes') {
                header('content-type: application/vnd.ms-excel');
                header('Content-Disposition: attachment; filename=mutu_laporan_rekapan_sensus_harian.xls');
                $tpl = $base->_get_tpl('mutu_laporan_rekapan_sensus_harian_prn.html');

                // CSS. dadan 2006-08-31
                $filename   = $base->kcfg['basedir']."/images/style.css";
                $fd         = fopen ($filename, "r");
                $css        = fread ($fd, filesize ($filename));
                fclose ($fd);
                $tpl->assign('STYLE.CSS', $css);

                $tpl->defineDynamicBlock('XLSHIDE');
                $tpl->assign('XLSHIDE', '');
            } elseif ($is_print == 'yes')
                $tpl = $base->_get_tpl('mutu_laporan_rekapan_sensus_harian_prn.html');

            $dp = New Dateparse;
            $tpl->defineDynamicBlock('bln');
            $y = $this->get_var('y', date('Y'));
            $m1 = $this->get_var('m1', 1);
            $d1 = $this->get_var('d1', 1);
            $m2 = $this->get_var('m2', 12);
            $d2 = $this->get_var('d2', 31);
            $did = $this->get_var('did', 5);
						
	    // $m2=($m2<$m1)?$m1:$m2;
            $tinvar = $this->get_var('tinvar');


            # KHUSUS VARIABLE PER DID

            $scm = "SELECT indikator_name as nama, mmiid FROM mutu_mst_indikator WHERE is_aktif IS TRUE AND did = '$did' ORDER BY mmiid";
            $rm= $base->dbQuery($scm);
            $combo_var = $rm->getMenu2('tinvar',$tinvar,true,false,0,"class='textbox' id='tinvar'");
            $tpl->assign('VCOMBO_VAR',$combo_var);
            # END KHUSUS VARIABLE PER DID

              $addsa = "";
              $addsa2 = "";
                if($tinvar != '')
                {
                    $addsa .= " AND a.mmiid = '".$tinvar."'";
                    $addsa2 .= " AND cc.mmiid = '".$tinvar."'";
                }



	    $d2=($d2>date("t",mktime(0,0,0,$m2,1,$y)))?date("t",mktime(0,0,0,$m2,1,$y)):$d2; 
	    $sdate = date('Y-m-d',mktime(0,0,0,$m1,$d1,$y));
	    $edate = date('Y-m-d',mktime(0,0,0,$m2,$d2,$y));
	    $cols_month = (abs($m2-$m1))+3;
						
	    if ($sdate > $edate) {
		$temp_date = $sdate;
	 	$sdate = $edate;
		$edate = $temp_date;
						
		$temp_month = $m1;
		$m1 = $m2;
		$m2 = $temp_month;
	    }
						
            $bulan = array("", "Januari", "Februari", "Maret", "April", "Mei", "Juni", "Juli", "Agustus", "September", "Oktober", "November", "Desember");
            for ($i = intval($m1); $i <= intval($m2); $i++) {
                $tpl->assignDynamic('bln', array(
                    'VBLN'  => $bulan[$i],
                ));

                $tpl->parseConcatDynamic('bln');
            }

            $sql = "SELECT a.mmiid, a.indikator_name, COALESCE(b.bln, 0) AS bln, COALESCE(b.jml, 0) AS jml,b.type_detail, a.standard,b.is_manual,b.mmiid as mmiid_detail
                    FROM mutu_mst_indikator a
                    LEFT JOIN (
			SELECT a.mmiid, b.parent_mmiid, DATE_PART('MONTH', a.tanggal) AS bln, 
			    SUM(a.jumlah) AS jml,b.type_detail,b.is_manual
                        FROM  mutu_mst_indikator b
                            LEFT JOIN  mutu_list_indikator a ON b.mmiid = a.mmiid
                        --WHERE a.is_show IS TRUE 
			    -- AND DATE_PART('YEAR', a.tanggal) = $y
			    AND date(a.tanggal) BETWEEN date('$sdate') AND date('$edate')
                        GROUP BY a.mmiid, b.parent_mmiid, bln,b.type_detail,b.is_manual) b ON a.mmiid = b.parent_mmiid
                    WHERE a.is_aktif IS TRUE AND a.did = $did
                    $addsa
                    ORDER BY a.mmiid";
		     $this->myprint_r($sql);
            $rs = $base->dbQuery($sql);

            $jmls = array();

            $yes = false;
            $mmiids = '';
            while (!$rs->EOF) {
               // echo $rs->fields['type_detail'];
        if ($rs->fields['type_detail'] == '1') { //Numerator
            $data[$rs->fields['indikator_name']]['numerator'][$rs->fields('bln')] += $rs->fields['jml'];
        } else { //Denumerator (['type_detail'] == '2')
           
            $jml = $rs->fields['jml'];

//             echo 'dnm = '.$mmiids.' , asli='.$rs->fields['mmiid'].' '.$yes.'<br>';
             
            if($rs->fields['is_manual']=='f')
            {

                if($rs->fields['mmiid'] != $mmiids)
                {
                    $yes = false;
                }
                else
                {
                    $yes = true;
                }


                for($x=1;$x<=12;$x++)
                {
                    for($p=1;$p<=2;$p++)
                    {
                        if($rs->fields['mmiid']== 6 || $rs->fields['mmiid']== 236 || $rs->fields['mmiid']== 239 || $rs->fields['mmiid']== 321){
                            
                             if($p==1 && $yes == false)
                            {

                            $jmls[$x][$p] =$this->get_denumerator($base,'ranap',$rs->fields['mmid'],$y,$x);
                            }
                            else
                            {
                                $jmls[$x][$p] = 0;
                            }
                           
                        }
                        elseif($rs->fields['mmiid']== 99 || $rs->fields['mmiid']== 100 || $rs->fields['mmiid']== 101)
                        {
                             if($p==1 && $yes == false)
                            {

                            $jmls[$x][$p] = $this->get_denumerator($base,'rad',$rs->fields['mmid'],$y,$x);
                            }
                            else
                            {
                                $jmls[$x][$p] = 0;
                            }
                           
                        }
                        elseif($rs->fields['mmiid']==65)
                        {
                             if($p==1 && $yes == false)
                            {

                            $jmls[$x][$p] = $this->get_denumerator($base,'ok_umum_1',$rs->fields['mmiid'],$y,$rs->fields['bln']);
                            }
                            else
                            {
                                $jmls[$x][$p] = 0;
                            }
                           
                        }
                        elseif ($rs->fields['mmiid'] == 67 || $rs->fields['mmiid'] == 68 || $rs->fields['mmiid'] == 69 || $rs->fields['mmiid'] == 70 || $rs->fields['mmiid'] == 71 || $rs->fields['mmiid'] == 72 || $rs->fields['mmiid'] == 73)
                        {
                            if($p==1 && $yes == false)
                            {

                            $jmls[$x][$p] = $this->get_denumerator($base,'ok_umum_all',$rs->fields['mmiid'],$y,$x);
                            }
                            else
                            {
                                $jmls[$x][$p] = 0;
                            }
                            
                        }
                        elseif($rs->fields['mmiid']==268 || $rs->fields['mmiid']==271)
                        {
                            if($p==1 && $yes == false)
                            {

                            $jmls[$x][$p] = $this->get_denumerator($base,'igd_umum',$rs->fields['mmiid'],$y,$x);
                            }
                            else
                            {
                                $jmls[$x][$p] = 0;
                            }
                        }
                        elseif($rs->fields['mmiid']==96 || $rs->fields['mmiid']==97)
                        {
                            
                            
                            if($p==1 && $yes==false)
                            {
                                $jmls[$x][$p] = $this->get_denumerator($base,'lab_1',$rs->fields['mmiid'],$y,$x);
                            }
                            else
                            {
                                $jmls[$x][$p] = 0;
                            }

                        }
                        elseif($rs->fields['mmiid']==305)
                        {
                                if($p==1 && $yes == false)
                            {

                            $jmls[$x][$p] =$this->get_denumerator($base,'lab_2',$rs->fields['mmiid'],$y,$x);
                            }
                            else
                            {
                                $jmls[$x][$p] = 0;
                            }
                           
                           
                        }
                        elseif($rs->fields['mmiid']==76)
                        {
                              if($p==1 && $yes == false)
                            {

                            $jmls[$x][$p] =$this->get_denumerator($base,'icu',$rs->fields['mmiid'],$y,$x);
                            }
                            else
                            {
                                $jmls[$x][$p] = 0;
                            }
                           
                        }
                    }

                        $data[$rs->fields['indikator_name']]['denumerator'][$x] += $jmls[$x][1];
                        

                        $mmnya[$rs->fields['indikator_name']][$x] = $rs->fields['mmiid'];
              
                }

            }
            else
            {
    		    $data[$rs->fields['indikator_name']]['denumerator'][$rs->fields['bln']] += $rs->fields['jml'];
            }

            
                $mmiids = $rs->fields['mmiid'];

        }


        $data[$rs->fields['indikator_name']][$rs->fields['bln']] += $rs->fields['jml'];

                
        $data2[$rs->fields['indikator_name']] = $rs->fields['standard'];

                $rs->MoveNext();
                $yes = true;
            }




          //  $this->myprint_r($data);
            $tpl->defineDynamicBlock('row');
            if (is_array($data)) {
                $no = 1;
                foreach ($data as $var => $row) {
                    $jml = "";
                    $rata = 0;
                    for ($i = intval($m1); $i <= intval($m2); $i++) {
			
                			$tot_persen2 = 0;
                			if ($row['denumerator'][$i]!='' AND $row['denumerator'][$i]!='0') {
                			    $tot_persen2 = $row['numerator'][$i] / $row['denumerator'][$i];
                			    $tot_persen2 = round(($tot_persen2*100),2);
                			} else {
                			    $tot_persen2 = 0;
                			}
                												
                                        $jumlah = $row[$i] ? $row[$i] : 0;
                                        //$jml .= '<td align="center">'.$jumlah.'</td>';
                			$jml .= '<td align="center">'.$tot_persen2.'</td>';

                                        //$rata += $jumlah;
                			$rata += $tot_persen2;
                    }

                    $get_bulan_m2 = $this->get_var('m2');



                    $tpl->assignDynamic('row', array(
                        'VNO'   => $no++,
                        'VVAR'  => $var,
                        'VJML'  => $jml,
                        'VAVG'  => $rata == 0 ? 0 : round($rata / (($m2-$m1)+1), 2),
			'VSTD'  => $data2[$var],
                    ));

                    $tpl->parseConcatDynamic('row');
                }
            } else
                $tpl->assign('row', '<tr><td align="center" colspan="16">Data Tidak Ditemukan</td></tr>');

            //$sqld = "SELECT name_formal, did FROM department a WHERE a.is_del='f' AND a.is_inactive='f' ORDER BY name_formal";
            $sqld = "SELECT (CASE WHEN did='304' THEN 'IGD'
                                  WHEN did='324' THEN 'OK UMUM'
                                  ELSE name_formal END) as name_formal, did FROM department WHERE did NOT IN (29, 66, 57, 67, 316, 81, 6, 301, 302, 77, 54, 10, 97, 308, 309, 310, 307, 306) ORDER BY name_formal";
	    $rsd = $base->dbQuery($sqld);

            # bummithere
            $m = $this->get_var('m', date('m'));

            $this->_infors($base, $tpl);
	    $periode = $d1.' '.$bulan[$m1] .' - '.$d2.' '.$bulan[$m2] .' '. $y;

        if($m1 == $$m2)
        {

        }
        else
        {
              
            
                $sqla = "SELECT a.indikator_name as nama, a.mmiid FROM mutu_mst_indikator a WHERE a.is_aktif IS TRUE AND a.did = '$did' $addsa ORDER BY mmiid";
                $resa = $base->dbQuery($sqla);

                $datab = array();
            $xml  = '';

            $no=1;
            while ( !$resa->EOF ) {
                        
               //     echo $res->fields['mmiid'];

                $datab[$resa->fields['mmiid']] = $resa->fields['nama'];

                $no++;
                $resa->moveNext();
            }

             $vcat = "";
                for($bln=$m1;$bln<=$m2;$bln++)
                {                   
                    $bulan = $bln;
                    $vcat .= "'{$dp->monthnamelong[$bulan]}',";
                }

                $vcat = rtrim($vcat, "'");

              /*  $s_sql = "SELECT
                            SUM(CASE WHEN bb.type_detail=1 THEN aa.jumlah ELSE 0 END) AS jml_numerator,
                            SUM(CASE WHEN bb.type_detail=2 THEN aa.jumlah ELSE 0 END) AS jml_denumerator,
                             cc.indikator_name as nama_indi,
                             cc.mmiid,
                            DATE_PART('MONTH',aa.tanggal) as blny
                          FROM mutu_list_indikator aa, mutu_mst_indikator bb ,mutu_mst_indikator cc
                          WHERE aa.mmiid = bb.mmiid AND aa.is_show IS TRUE
                             AND DATE_PART('MONTH', aa.tanggal) >= $m1 AND DATE_PART('MONTH', aa.tanggal) <= $m2
                            AND cc.did = $did
                            AND bb.parent_mmiid = cc.mmiid
                            AND DATE_PART('year', aa.tanggal) = '$y'
                            $addsa2
                            GROUP BY DATE_PART('MONTH',aa.tanggal), cc.indikator_name,cc.mmiid
                            ORDER BY DATE_PART('MONTH',aa.tanggal) ";
                     
                echo "<pre>".$s_sql."</pre>";
                $rs2 = $base->dbQuery($s_sql);
                $arrnew = array();

                if(!$rs2->EOF) while(!$rs2->EOF){

                     if($rs2->fields['jml_denumerator'] !='0' && $rs2->fields['jml_denumerator'] !='' ) {

                                $s_res = $rs2->fields['jml_numerator'] / $rs2->fields['jml_denumerator'];
                                $s_res = round(($s_res*100),2);
                                $arrnew[$rs2->fields['mmiid']][$rs2->fields['blny']] = $s_res;
                            }

                            $rs2->movenext();
                }*/


               // echo $this->myprint_r($data);
                     if (is_array($data)) {
                $no = 1;
                foreach ($data as $vars => $rows) {
                  
                    for ($i = intval($m1); $i <= intval($m2); $i++) {
            
                            $tot_persen2 = 0;
                            if ($rows['denumerator'][$i]!='' AND $rows['denumerator'][$i]!='0') {
                                $tot_persen2 = $rows['numerator'][$i] / $rows['denumerator'][$i];
                                $tot_persen2 = round(($tot_persen2*100),2);
                            } else {
                                $tot_persen2 = 0;
                            }
                                                                
                            $arrnew[$mmnya[$vars][$i]][$i] = $tot_persen2;
                    }

                
                }
            } 
            else
            {

            }

                  


                         $vseries = "";
                    if ($arrnew && is_array($arrnew) && count($arrnew) > 0) foreach ($arrnew as $akun => $arr_isi) {
                        $vseries .= "{name:'{$datab[$akun]}', data:[";
                        $vseries_isi = "";

                        for ($bln = $m1; $bln <= $m2; $bln++)
                        {
                            if ($arrnew[$akun][$bln]) $vseries_isi .= "{$arrnew[$akun][$bln]},";
                            else $vseries_isi .= "0,";
                        }

                        $vseries_isi = rtrim($vseries_isi, ',');
                        $vseries .= "{$vseries_isi}]},";
                    }

                    $vseries = rtrim($vseries, ',');
                
              //  echo $vseries;
               
        }

       

     //   echo $vseries;
        //$this->myprint_r($row_data);

      //  $this->myprint_r($row_data);
           
						
            $tpl->assign(array(
                'TITLE'     => $base->getLang('Laporan Rekapan Sensus Harian'),
                'PERIODE'   => $base->getLang('Periode'),
                'COLS_MONTH' => $cols_month,
		'CBBLN1'     => '<select name="m1" id="m1">'.$dp->get_combo_option_month_long_ina($m1)."</select>",
                'CBDAY1'     => '<select name="d1" id="d1">'.$dp->get_combo_option_date($d1).'</select>',
		'CBBLN2'     => '<select name="m2" id="m2">'.$dp->get_combo_option_month_long_ina($m2)."</select>",
                'CBDAY2'     => '<select name="d2" id="d2">'.$dp->get_combo_option_date($d2).'</select>',
                'VPERIODE'  => $periode,
                'VTHN'      => $y,
                'DEPT'      => $base->getLang('Department'),
                'CBDID'     => $rsd->getMenu2('did', $did, false, false, 0, 'class="textbox" id="did" onchange="change_var(this);"'),
                'VDEPT'     => $base->dbGetOne("SELECT name_formal FROM department WHERE is_inactive IS FALSE AND is_del IS FALSE AND did = ".$did),
                'VIEW'      => $base->getLang('View'),
                'VAR'       => $base->getLang('Besaran / Variabel'),
                'BLN'       => $base->getLang('Bulan'),
                'AVG'       => $base->getLang('Hasil'),
                'VCAT'      => $vcat,
                'STD'       => $base->getLang('Standar'),
                'VTAHUN'        => $y,
                'SID'       => MYSID,
                'CBBLN'     => '<select name="m" id="m" onchange="change_bln(this.value);">'.$dp->get_combo_option_month_long($m)."</select>", # bummithere
                'CBTHN'     => '<select name="y" id="y" onchange="change_bln(0);">'.$dp->get_combo_option_year($y, 2016, date('Y')).'</select>',
                'VDID'      => $did, # bummithere
                'VMON'      => $m, # bummithere
                'VSERIES'   => $vseries,
            ));

            $this->tpl = $tpl;
        } /*}}}*/

        function get_denumerator($base,$did,$mmiid,$y,$bulan)
        {   

            if($bulan < 10)
            {
                $bulan = '0'.$bulan;
            }

            if($did == 'ranap')
            {

                $sqld = "
                         SELECT (sum(x.jumlah)) as jumlah FROM ( SELECT count(a.*) as jumlah
                            FROM patient_bed_usage a where hbid is not null
                            and a.hbid::integer in (SELECT hbid FROM hotel_bed where hrid in (SELECT hrid FROM hotel_room where room_prefix = 'RANAP 1'))
                             and TO_CHAR(a.start_date, 'MM-YYYY') = '$bulan-$y'
                             group by a.start_date

                        UNION ALL

                        SELECT count(a.*) as jumlah
                            FROM patient_bed_usage a where hbid_to != ''
                            and a.hbid_to::integer in (SELECT hbid FROM hotel_bed where hrid in (SELECT hrid FROM hotel_room where room_prefix = 'RANAP 1'))
                             and TO_CHAR(a.create_time, 'MM-YYYY') = '$bulan-$y'
                             group by a.create_time) x

                       

                        ";
            }
            elseif($did == 'rad')
            {
                $sqld = "SELECT COUNT(b.roid) AS jumlah
                            FROM radiologi_order_mst a
                            INNER JOIN radiologi_order b ON b.romid = a.romid
                            INNER JOIN radiologi_setup c ON c.rsid = b.rsid
                            WHERE TO_CHAR(a.tgl_order, 'MM-YYYY') = '$bulan-$y' AND a.is_valid = 't' AND c.rgrid = 109
                            ";
            }
            elseif($did=='ok_umum_1')
            {
                $sqld = "SELECT COUNT(a.ooid) AS jumlah
                            FROM or_order a
                            LEFT JOIN or_order_tdk c on a.ooid = c.ooid
                            LEFT JOIN or_tindakan d on c.otdkid = d.otdkid
                            LEFT JOIN or_jenis e on e.orjid = d.orjid
                            LEFT JOIN or_anastesi f ON (c.oaid=f.oaid)
                            LEFT JOIN or_asa g ON (c.oasaid=g.oasaid)
                            LEFT JOIN use_type j ON c.use_type = j.utid, regpatient b
                            LEFT JOIN insurance_firm h ON (b.ifirm_id = h.ifirm_id)
                            WHERE a.regpid = b.regpid AND a.status_approve = 1 AND c.use_type = 1
                                AND TO_CHAR(a.tgl_operasi, 'MM-YYYY') = '$bulan-$y' AND a.type_ok = 1
                           ";
            }
            elseif($did=='ok_umum_all')
            {
               //echo 'Untuk_umum all';
                $sqld = "SELECT COUNT(a.ooid) AS jumlah
                            FROM or_order a
                            WHERE a.status_approve = 1 AND TO_CHAR(a.tgl_operasi, 'MM-YYYY') = '$bulan-$y' AND a.type_ok = 1
                           ";
            }
            elseif($did=='igd_umum')
            {
                $sqld ="SELECT 
                                COUNT(CASE WHEN a.emg_type = 'Darurat' OR a.emg_type = 'Gawat Darurat' OR a.emg_type = 'True Emergency' THEN a.regpid END) AS jumlah
                            FROM regpatient a
                            INNER JOIN department b ON b.did = a.current_dept_nr
                            WHERE a.is_discharged = 't' AND b.dept_code IN ('ugd') AND TO_CHAR(a.reg_date, 'MM-YYYY') = '$bulan-$y'
                           ";
            }
            elseif($did=='lab_1')
            {
                $sqld = "SELECT COALESCE(COUNT(a.locid),0) as jumlah
                                    FROM laboratory_order_chem a
                                    LEFT JOIN regpatient b ON (a.regpid=b.regpid)
                                    WHERE TO_CHAR(a.order_date, 'MM-YYYY') = '$bulan-$y'
                                   
                                    
                                    ";

            }
            elseif($did=='lab_2')
            {
                 $sqld = "SELECT COUNT(a.lodid) as jumlah
                    FROM laboratory_order_chem_detail a
                    LEFT JOIN bill_patient_row e ON e.bphid = 4 AND e.bill_id = a.lodid, laboratory_order_chem b, laboratory_param c, lab_paramgroup d, regpatient f
                    WHERE a.locid = b.locid AND a.lpid = c.lpid AND c.lpgid = d.lpgid AND TO_CHAR(b.order_date, 'MM-YYYY') = '$bulan-$y'
                        AND f.regpid = b.regpid
                        AND a.is_result IS TRUE
                        --AND a.is_billed='t' AND a.lpid_parent IS NULL
                    ";
            }
            elseif($did=='icu')
            {
                 $sqld = "
                    SELECT sum(x.jumlah) as jumlah FROM (SELECT (count(a.regpid)) as jumlah
                    FROM regpatient a 
                    where a.is_inpatient = 't'
                    and a.current_dept_nr='5'
                    and ((a.current_bed_nr in (SELECT hbid FROM hotel_bed where hrid in (select hrid from hotel_room where hcid = 8))) or (a.current_bed_nr in (SELECT hbid_to::integer FROM patient_bed_usage where date(create_time)= date(now()) and hbid_to::integer in(SELECT hbid FROM hotel_bed where hrid in (select hrid from hotel_room where hcid = 8)))))
                    and TO_CHAR(a.reg_date, 'MM-YYYY') = '$bulan-$y' 
                    

                    UNION ALL

                    SELECT count(a.*) as jumlah
                        FROM patient_bed_usage a where hbid_to != ''
                        and a.hbid_to::integer in (SELECT hbid FROM hotel_bed where hrid in (SELECT hrid FROM hotel_room where hcid = 8))
                         and TO_CHAR(a.create_time, 'MM-YYYY') = '$bulan-$y'
                        ) x

                    
                    ";
            }

            return $base->dbGetone($sqld);
        }

        function sub_get_varible($base)
        {
            $did = $this->get_var('did');

            # KHUSUS VARIABLE PER DID

            $scm = "SELECT indikator_name as nama, mmiid FROM mutu_mst_indikator WHERE is_aktif IS TRUE AND did = '$did' ORDER BY mmiid";
            $rm= $base->dbQuery($scm);
            $combo_var = $rm->getMenu2('tinvar',$tinvar,true,false,0,"class='textbox' id='tinvar'");
            die($combo_var);
            # END KHUSUS VARIABLE PER DID
        }

        function sub_mutu_rekapan_mutu_ranap ($base) /*{{{*/
        {
            #if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

            $tpl = $base->_get_tpl('mutu_rekapan_mutu_ranap.html');

            $is_excel = $this->get_var('is_excel');
            $is_print = $this->get_var('is_print');
            if ($is_excel == 'yes') {
                header('content-type: application/vnd.ms-excel');
                header('Content-Disposition: attachment; filename=mutu_rekapan_mutu_ranap.xls');
                $tpl = $base->_get_tpl('mutu_rekapan_mutu_ranap_prn.html');

                // CSS. dadan 2006-08-31
                $filename   = $base->kcfg['basedir']."/images/style.css";
                $fd         = fopen ($filename, "r");
                $css        = fread ($fd, filesize ($filename));
                fclose ($fd);
                $tpl->assign('STYLE.CSS', $css);

                $tpl->defineDynamicBlock('XLSHIDE');
                $tpl->assign('XLSHIDE', '');
            } elseif ($is_print == 'yes')
                $tpl = $base->_get_tpl('mutu_rekapan_mutu_ranap_prn.html');

            $dp = New Dateparse;
            $tpl->defineDynamicBlock('row');
            $m = $this->get_var('m', date('m'));
            $y = $this->get_var('y', date('Y'));
            $bulan = ($m < 10) ? "0".@intval($m) : $m;
	    $day = @intval(date('t', strtotime("01-".$m."-".$y)));
            $cols = $this->_get_room_name($base, $room_id, 'jumlah');
	    $dnow = date('d-m-Y');

            $sql = "SELECT a.mmpid, a.nama_ppi, a.standar, c.room_id, SUM(b.jumlah) AS jml
                    FROM mutu_mst_ppi a
                    LEFT JOIN mutu_list_ppi_d b ON (a.mmpid = b.mmpid AND COALESCE(b.is_show, 'f') IS TRUE)
                    LEFT JOIN mutu_list_ppi c ON (b.mlpid = c.mlpid AND c.type = 4 AND TO_CHAR(c.tanggal, 'MM-YYYY') = '$bulan-$y' AND COALESCE(c.is_show, 'f') IS TRUE)
                    WHERE a.is_aktif IS TRUE AND a.is_manual IS TRUE
                    GROUP BY a.mmpid, a.nama_ppi, a.no_urut, c.room_id
                    ORDER BY a.no_urut";
            $rs = $base->dbQuery($sql);

            $record = array();
            while (!$rs->EOF) {
                $record[$rs->fields['nama_ppi'].'||'.$rs->fields['standar'].'||'.$rs->fields['mmpid']][$rs->fields['room_id']] += $rs->fields['jml'];

                $rs->MoveNext();
            }

            $colspan = $cols + 4;
            if (is_array($record)) {
                $no = 1;
		loadclass('modules.report');
                $report = new report($base,'_dummy');
                foreach ($record as $var => $row) {
		    $uraian = explode('||', $var);
                    $hrid = $this->_get_room_name($base, $room_id, 'list2');
                    $td_room = '';
                    $rata = 0;

                    foreach ($hrid as $x => $z) {
                        if ($uraian[2] == 27) {
                            $jml_pasien_ranap = 0;
                            for ($i = 1; $i <= $day; $i++) {
                                $sdate = $i.'-'.$m."-".$y;
                                $nextday = date ("d-m-Y", strtotime("+1 day", strtotime($sdate)));
                                $jml_pasien = (strtotime($sdate) > strtotime($dnow)) ? 0 : $report->_patient_sebelum_hrid($base, -1, $nextday, $x, true);
                                $jml_pasien_ranap += $jml_pasien;
                            }

                            $jumlah = $jml_pasien_ranap;
                        } else
                            $jumlah = ($record[$var][$x] == '') ? 0 : $record[$var][$x];

                        $td_room .= '<td align="center">'.$jumlah.'</td>';

                        $rata += $jumlah;
                    }

                    $tpl->assignDynamic('row', array(
                        'VNO'   => $no++,
                        'VVAR'  => $uraian[0],
                        'VROOM' => $td_room,
                        'VAVG'  => $rata == 0 ? 0 : round($rata / 12, 2),
                        'VSTD'  => $uraian[1],
                    ));

                    $tpl->parseConcatDynamic('row');
                }
            } else
                $tpl->assign('row', '<tr><td align="center" colspan="'.$colspan.'">Data Tidak Ditemukan</td></tr>');

            # bummithere
            $sql_r = "SELECT TRIM(room_prefix) AS ruang, TRIM(room_prefix) AS room_id FROM hotel_room WHERE 1 = 1 GROUP BY TRIM(room_prefix) ORDER BY TRIM(room_prefix)";
            $res_r = $base->dbQuery($sql_r);

            $r_id = $this->get_var('r_id');

            $this->_infors($base, $tpl);
            $tpl->assign(array(
                'TITLE'     => $base->getLang('Laporan Rekapan Sensus Harian'),
                'PERIODE'   => $base->getLang('Periode'),
                'CBBLN'     => '<select name="m" id="m">'.$dp->get_combo_option_month_long($m)."</select>",
                'VBLN'      => $this->_get_month($m),
                'CBTHN'     => '<select name="y" id="y">'.$dp->get_combo_option_year($y, 2016, date('Y')).'</select>',
                'VTHN'      => $y,
                'VIEW'      => $base->getLang('View'),
                'VAR'       => $base->getLang('Besaran / Variabel'),
                'ROOM'      => $base->getLang('Ruangan'),
                'AVG'       => $base->getLang('Rata - Rata'),
                'STD'       => $base->getLang('Standar'),
                'TH_ROOM'   => $this->_get_room_name($base, $room_id, 'list'),
                'COLS'      => $cols,
                'SID'       => MYSID,
                'CBROOM'    => $res_r->getMenu2('room_id',$r_id,false,0,false, 'class="textbox" id="room_id" onchange="change_r_id(this.value);"'),
                'm_chart'   => $m,
                'y_chart'   => $y,
            ));

            $this->tpl = $tpl;
        } /*}}}*/

        # bummithere
        function sub_getChartDataRanap($base) {
            $m = $this->get_var('m');
            $y = $this->get_var('y');
            $r = $this->get_var('r');
	    $day = @intval(date('t', strtotime("01-".$m."-".$y)));
            $dnow = date('d-m-Y');

            loadclass('modules.report');
            $report = new report($base,'_dummy');

            $sql = "SELECT nama_ppi as nama, mmpid FROM mutu_mst_ppi WHERE is_aktif IS TRUE AND is_manual IS TRUE ORDER BY nama_ppi";
            $res = $base->dbQuery($sql);

            $data = array();
            $xml  = '';

            while ( !$res->EOF ) {
		if ($res->fields['mmpid'] == 27) {
                    $jml_pasien_ranap = 0;

                    for ($i = 1; $i <= $day; $i++) {
                        $sdate = $i.'-'.$m."-".$y;
                        $nextday = date ("d-m-Y", strtotime("+1 day", strtotime($sdate)));
                        $jml_pasien = (strtotime($sdate) > strtotime($dnow)) ? 0 : $report->_patient_sebelum_hrid($base, -1, $nextday, $r, true);
                        $jml_pasien_ranap += $jml_pasien;
                    }

                    $s_res = $jml_pasien_ranap;
                } else {
                    $s_sql = "SELECT SUM(aa.jumlah) as qty FROM mutu_list_ppi_d aa, mutu_list_ppi bb WHERE aa.mlpid = bb.mlpid
                             AND aa.is_show IS TRUE AND aa.mmpid = ".$res->fields['mmpid']." AND bb.type = 4 AND bb.is_show IS TRUE AND DATE_PART('month', bb.tanggal) = '$m' AND DATE_PART('year', bb.tanggal) = '$y' AND bb.room_id = '$r'";
                    $s_res = $base->dbGetOne($s_sql);
                }

                $data[$res->fields['nama']] = $s_res ? $s_res : 0;

                $res->moveNext();
            }

            $xml  = "<chart caption='Jumlah Pasien ".ucwords(strtolower($r))."' subcaption='".$this->_get_month($m)." - ".$y."' yAxisName='Total' showValues='1' numberPrefix='' formatNumber='1' decimals='0' formatNumberScale='0' exportEnabled='1' >";

            $xml .= "<dataset seriesname='".ucwords(strtolower($r))."'>";
            foreach ($data as $k => $v) {
                $xml .= "<set label='".$k."' value='".$v."' />";
            }
            $xml .= "</dataset>";

            $xml .= "</chart>";

            die(json_encode(array('chart_' => $xml)));
        }

        # bummithere
        function sub_getChartDataSensus($base) {
            $m = $this->get_var('m');
            $y = $this->get_var('y');
            $d = $this->get_var('d');

            $sql = "SELECT indikator_name as nama, mmiid FROM mutu_mst_indikator WHERE is_aktif IS TRUE AND did = '$d' ORDER BY mmiid";
            $res = $base->dbQuery($sql);

            $data = array();
            $xml  = '';

            while ( !$res->EOF ) {
		/*
                $s_sql = "SELECT SUM(aa.jumlah) as qty FROM mutu_list_indikator aa, mutu_mst_indikator bb WHERE aa.mmiid = bb.mmiid
                         AND aa.is_show IS TRUE AND bb.parent_mmiid = ".$res->fields['mmiid']." AND DATE_PART('month', aa.tanggal) = '$m' AND DATE_PART('year', aa.tanggal) = '$y'";
		
                $s_res = $base->dbGetOne($s_sql);
		*/

		$s_sql = "SELECT
				SUM(CASE WHEN bb.type_detail=1 THEN aa.jumlah ELSE 0 END) AS jml_numerator,
				SUM(CASE WHEN bb.type_detail=2 THEN aa.jumlah ELSE 0 END) AS jml_denumerator
			  FROM mutu_list_indikator aa, mutu_mst_indikator bb 
			  WHERE aa.mmiid = bb.mmiid AND aa.is_show IS TRUE AND bb.parent_mmiid = ".$res->fields['mmiid']." 
			  	AND DATE_PART('month', aa.tanggal) = '$m' 
				AND DATE_PART('year', aa.tanggal) = '$y'";
			  // $this->myprint_r($s_sql);
                $rs2 = $base->dbQuery($s_sql);

		$s_res = 0;
		if(!$rs2->EOF) {
			if($rs2->fields['jml_denumerator'] !='0' && $rs2->fields['jml_denumerator'] !='' ) {
				$s_res = $rs2->fields['jml_numerator'] / $rs2->fields['jml_denumerator'];
				$s_res = round($s_res,2);
			}
		} 

             	$data[$res->fields['nama']] = $s_res ? $s_res : 0;

                $res->moveNext();
            }

            $d = $base->dbGetOne("SELECT name_formal FROM department WHERE did = ".$d);

            $xml  = "<chart caption='Jumlah ".ucwords(strtolower($d))."' subcaption='".$this->_get_month($m)." - ".$y."' yAxisName='Total' showValues='1' numberPrefix='' formatNumber='1' decimals='2' formatNumberScale='0' exportEnabled='1' >";

            $xml .= "<dataset seriesname='".ucwords(strtolower($d))."'>";
            foreach ($data as $k => $v) {
                $k = str_replace(array('<','>'), array('&lt;','&gt;'), $k);
                $xml .= "<set label='".$k."' value='".$v."' />";
            }
            $xml .= "</dataset>";

            $xml .= "</chart>";

            die(json_encode(array('chart_' => $xml)));
        }

			function sub_mutu_list_angket($base) /*{{{*/
		{
			$dp = new dateparse;
			$var['is_rekap'] = $is_rekap = $this->get_var('rekap');
			$var['is_print'] = $is_print = $this->get_var('is_print');
			$var['is_excel'] = $is_excel = $this->get_var('is_excel');
			if($is_rekap == 't') {
				if($is_print=='yes') {
					$tpl = $base->_get_tpl("mutu_list_angket_rekap_prn.html");
					
					if($is_excel=='yes') {
						$tpl->defineDynamicBlock('hidexls');
						$tpl->assign('hidexls','');	
						
						header('content-type: application/vnd.ms-excel');
						header('Content-Disposition: attachment; filename=mutu_list_angket.xls');
					}
				} else {
					$tpl = $base->_get_tpl("mutu_list_angket_rekap.html");
				}
			} else {
				if($is_print=='yes') {
					$tpl = $base->_get_tpl("mutu_list_angket_prn.html");
					
					if($is_excel=='yes') {
						$tpl->defineDynamicBlock('hidexls');
						$tpl->assign('hidexls','');	
						
						header('content-type: application/vnd.ms-excel');
						header('Content-Disposition: attachment; filename=mutu_list_angket.xls');
					}
				} else {
					$tpl = $base->_get_tpl("mutu_list_angket.html");
				}
			}
			
			$tpl->defineDynamicBlock(array('minggu1','minggu2'));
			
			$tpl2 =& $tpl->defineDynamicBlock("row");
			$tpl3 =& $tpl2->defineDynamicBlock("inrow");
			
			$var['thn'] = $thn = $this->get_var('thn',date('Y'));
			$var['bln'] = $bln = $this->get_var('bln',date('m'));
			$var['blnX'] = $blnX = ltrim($bln,'0');
			$var['mgu'] = $mgu = $this->get_var('mgu');
			$var['jml_mgu'] = $jml_mgu = 4;
			
			if($mgu != '') {
				$colspan = 8;
				$tpl->assignDynamic('minggu1',array(
					'MINGGU'	=> "MINGGU $mgu",
				));
				$tpl->parseConcatDynamic('minggu1');
				
				$tpl->assignDynamic('minggu2',array(
				));
				$tpl->parseConcatDynamic('minggu2');
			} else {
				$colspan = 26;
				for($i=1;$i<=$jml_mgu;$i++) {
					$tpl->assignDynamic('minggu1',array(
						'MINGGU'	=> "MINGGU $i",
					));
					$tpl->parseConcatDynamic('minggu1');
					
					$tpl->assignDynamic('minggu2',array(
					));
					$tpl->parseConcatDynamic('minggu2');
				}
			}
			// B: Set Data
			$addSql = ($mgu != '') ? " AND b.minggu='$mgu'" : ""; 
			$sql_data ="SELECT a.urutan, a.parent_mmaid, c.indikator_name as parent_name, 
											a.mmaid, a.indikator_name, b.minggu,b.angka_kepuasan,b.jumlah,b.keterangan
									FROM mutu_mst_angket a
											LEFT JOIN mutu_list_angket b ON (a.mmaid=b.mmaid AND b.is_show='t' AND b.tahun='$thn' AND b.bulan='$blnX' $addSql)
											LEFT JOIN mutu_mst_angket c ON (a.parent_mmaid=c.mmaid)
									WHERE a.is_aktif='t' AND a.is_header='f'	
									ORDER BY c.urutan, a.urutan, b.minggu, b.angka_kepuasan";
			// $this->myprint_r($sql_data);
			$rs_data = $base->dbQuery($sql_data);
			
			if($rs_data->EOF) {
				
			} else {
				while(!$rs_data->EOF) {
					if($rs_data->fields['angka_kepuasan'] == 'F') {
						$data[$rs_data->fields['mmaid']][$rs_data->fields['minggu']][$rs_data->fields['angka_kepuasan']] = $rs_data->fields['keterangan'];
					} else {
						$data[$rs_data->fields['mmaid']][$rs_data->fields['minggu']][$rs_data->fields['angka_kepuasan']] = $rs_data->fields['jumlah'];
					}
					
					$data_rekap[$rs_data->fields['parent_mmaid']][$rs_data->fields['minggu']][$rs_data->fields['angka_kepuasan']] += $rs_data->fields['jumlah'];
					$rs_data->moveNext();
				}
			}
			
			// $this->myprint_r($data);
			// $this->myprint_r($data_rekap);
			// E: Set Data
			
			if($is_rekap == 't') {
				//B:rekap
				$this->_mutu_laporan_rekapan_angket($base,$tpl,$tpl2,$tpl3,$data_rekap,$var);
				//E:rekap
			} 
			else 
			{
			
				// B: Show Data
				$sql = "SELECT b.urutan as urutan_parent, a.parent_mmaid, b.indikator_name as parent_name, 
															a.urutan, a.mmaid, a.indikator_name
													FROM mutu_mst_angket a
															LEFT JOIN mutu_mst_angket b ON (a.parent_mmaid=b.mmaid)
													WHERE a.is_aktif='t' AND a.is_header='f'	
													ORDER BY b.urutan, a.urutan";
													
				$rs = $base->dbQuery($sql);
				
				if($rs->EOF){
					
				} else {
					while(!$rs->EOF){								
						if($rs->fields['parent_mmaid'] != $parent_mmaid_tmp) {
							$urutan = chr($rs->fields['urutan_parent'] + 64);
							$head_karakter = "<tr><td class='label' colspan='$colspan'><b>$urutan. {$rs->fields['parent_name']}</b></td></tr>";
						} else {
							$head_karakter = '';
							$tr_total = '';
						}
						$parent_mmaid_tmp = $rs->fields['parent_mmaid'];								
						
						$tpl->assignDynamic('row',array(
							'VNO'							=> $rs->fields['urutan'],
							'VKARAKTER'				=> $rs->fields['indikator_name'],
							'HEAD_KARAKTER'		=> $head_karakter,
							'TR_TOTAL'				=> $tr_total,
							'VJML'						=> $vjml,
						));
						
						$tr_total = "<tr><td colspan='2' class='label' align='center'><b>TOTAL</b></td>";
						if($mgu != '') {
							for($ang_kep='A';$ang_kep<='F';$ang_kep++) { //looping angka kepuasan
								if($data[$rs->fields['mmaid']][$mgu][$ang_kep]=='' && $ang_kep=='F') {
									$jml = '-';
								} else if($data[$rs->fields['mmaid']][$mgu][$ang_kep]=='') {
									$jml = '0';
								} else {
									$jml = $data[$rs->fields['mmaid']][$mgu][$ang_kep];
								}
								
								if($data_rekap[$rs->fields['parent_mmaid']][$mgu][$ang_kep]=='' && $ang_kep=='F') {
									$jml_total = '';
								} else if($data_rekap[$rs->fields['parent_mmaid']][$mgu][$ang_kep]=='') {
									$jml_total = '0';
								} else {
									$jml_total = $data_rekap[$rs->fields['parent_mmaid']][$mgu][$ang_kep];
								}
								
								$tr_total .= "<td align='center' class='label'><b>$jml_total</b></td>";
								
								$editjml='<a href="#" onclick="viewData('.$rs->fields['mmaid'].', \''.$mgu.'\', \''.$ang_kep.'\')";>'.$jml.'</a>';
							
								$tpl2->assignDynamic('inrow',array(
									'VJML'		=> ($is_print=='yes') ? $jml : $editjml,
									'VALIGN'	=> ($ang_kep=='F') ? 'left' : 'center',
								));
								$tpl2->parseConcatDynamic('inrow');
							}
						} else {
							for($minggu=1;$minggu<=$jml_mgu;$minggu++){ //looping minggu
								for($ang_kep='A';$ang_kep<='F';$ang_kep++) { //looping angka kepuasan
									
									if($data[$rs->fields['mmaid']][$minggu][$ang_kep]=='' && $ang_kep=='F') {
										$jml = '-';
									} else if($data[$rs->fields['mmaid']][$minggu][$ang_kep]=='') {
										$jml = '0';
									} else {
										$jml = $data[$rs->fields['mmaid']][$minggu][$ang_kep];
									}
								
									if($data_rekap[$rs->fields['parent_mmaid']][$minggu][$ang_kep]=='' && $ang_kep=='F') {
										$jml_total = '';
									} else if($data_rekap[$rs->fields['parent_mmaid']][$minggu][$ang_kep]=='') {
										$jml_total = '0';
									} else {
										$jml_total = $data_rekap[$rs->fields['parent_mmaid']][$minggu][$ang_kep];
									}
									
									$tr_total .= "<td align='center' class='label'><b>$jml_total</b></td>";
									
									$editjml='<a href="#" onclick="viewData('.$rs->fields['mmaid'].', \''.$minggu.'\', \''.$ang_kep.'\')";>'.$jml.'</a>';
								
									$tpl2->assignDynamic('inrow',array(
										'VJML'		=> ($is_print=='yes') ? $jml : $editjml,
										'VALIGN'	=> ($ang_kep=='F') ? 'left' : 'center',
									));
									$tpl2->parseConcatDynamic('inrow');
								}
							}
						}
						$tr_total .= "</tr>";
						
						$tpl->parseConcatDynamic('row');
						
						$tpl3->emptyparsedpage();
						
						$rs->moveNext();
					}
				}
				// E: Show Data	
			}					
			
			$cb_tahun = '<select name="thn" id="thn">'.$dp->get_combo_option_year($thn, 2016, $thn).'</select>';
			$cb_bulan = '<select name="bln" id="bln">'.$dp->get_combo_option_month_long($bln)."</select>";
			
			$sql_mgu = "(select 'Semua Minggu' as ket, '' as id )
									union all
									(SELECT * FROM (	
											select 'Minggu 1' as ket, '1' as id union all
											select 'Minggu 2' as ket, '2' as id union all
											select 'Minggu 3' as ket, '3' as id union all
											select 'Minggu 4' as ket, '4' as id
									) a ORDER BY a.id)";
			$rs_mgu = $base->dbQuery($sql_mgu);
			$cb_minggu = $rs_mgu->getMenu2('mgu',$mgu,false,false,0,"id='mgu'");
			
			$arr_minggu = array('','Satu','Dua','Tiga','Empat');
			
			$tpl->assign(array(
				'TITLE'			=> ($is_rekap=='t') ? $base->getLang('Laporan Rekapan Angka Kepuasan Pasien') : $base->getLang('List Angka Kepuasan Pasien'),
				'CBTHN'			=> $cb_tahun,
				'CBBLN'			=> $cb_bulan,
				'CBMGU'			=> $cb_minggu,
				'VTHN'			=> $thn,
				'VBLN'			=> $dp->monthnamelong[$bln],
				'VMGU'			=> ($mgu=='')? $base->getLang('Semua') : $base->getLang($arr_minggu[$mgu]),
				'TR_TOTAL2'	=> $tr_total ,
				'IS_REKAP'	=> $is_rekap,
				'SID'				=> MYSID,
			));
			$this->tpl = $tpl;
		}/*}}}*/
		
		function sub_mutu_list_angket_add($base) /*{{{*/
		{
			$dp = new dateparse;
			$tpl = $base->_get_tpl("mutu_list_angket_add.html");
			$tpl->defineDynamicBlock('row');
			
			$mmaid = $this->get_var('mmaid');
			$ang_kep = $this->get_var('ang_kep');
			$minggu = $this->get_var('minggu');
			$bulan = $this->get_var('bulan');
			$tahun = $this->get_var('tahun');
			$userid = $_SESSION['userdata']->pid;
			$act = $this->get_var('act');

			if ($act) {
				$base->db->BeginTrans();
				// if($userid=='1') $base->db->debug = true;

				$mlaid = @intval($this->get_var('mlaid'));

				if ($mlaid <> 0) {
						$sql = "UPDATE mutu_list_angket SET is_show = 'f', modify_time = NOW(), modify_id = $userid WHERE mlaid = ".$mlaid;
						$ok = $base->dbQuery($sql);
				}

				$record = array();
				$record['mmaid'] = $mmaid;
				$record['tahun'] = $tahun;
				$record['bulan'] = $bulan;
				$record['minggu'] = $minggu;
				$record['angka_kepuasan'] = $ang_kep;
				$record['jumlah'] = ($ang_kep=='F') ? NULL : $this->get_var('jumlah');
				$record['keterangan'] = ($ang_kep=='F') ? $this->get_var('keterangan') : NULL;
				$record['create_id'] = $record['modify_id'] = $userid;

				$sql = "SELECT * FROM mutu_list_angket WHERE 1 = 2";
				$rs = $base->dbQuery($sql);
				$newsql = $base->db->GetInsertSQL($rs, $record);
				$ok = $base->dbQuery($newsql);

				if ($base->db->debug) {
						$base->db->RollBackTrans();
						die('DEBUG SYSTEM');
				}

				if ($ok) {
					$base->db->CommitTrans();
					die('<script language="javascript">window.alert(\'Data Berhasil Diproses !!!\');window.close();window.opener.location.reload();</script>');
				} else {
					$base->db->RollBackTrans();
					die('<script language="javascript">window.alert(\'Data Gagal Diproses !!!\');window.history.back();</script>');
				}
			}
			
			$arr_ang_kep = array(
												'A' => 'Sangat Tidak Puas',
												'B' => 'Tidak Puas',
												'C' => 'Cukup',
												'D' => 'Puas',
												'E' => 'Sangat Puas',
												'F' => 'Keterangan / Saran',
										 );
			
			
			$sql = "SELECT a.mmaid, a.indikator_name AS var, COALESCE(b.mlaid, 0) AS mlaid, 
									 b.minggu,b.angka_kepuasan,COALESCE(b.is_show, 't') AS is_show, 
									 COALESCE(b.jumlah, 0) AS jumlah,COALESCE(b.keterangan,'') AS keterangan,
									 b.create_time AS tglc, b.modify_time AS tgle, get_name(b.modify_id) AS user
							FROM mutu_mst_angket a
									LEFT JOIN mutu_list_angket b ON (a.mmaid=b.mmaid AND b.tahun='$tahun' AND b.bulan='$bulan' AND b.minggu='$minggu' AND b.angka_kepuasan='$ang_kep')
							WHERE a.is_aktif='t' AND a.is_header='f' AND a.mmaid=$mmaid
							ORDER BY COALESCE(b.is_show, 't') DESC, b.modify_time DESC LIMIT 6";
			// $this->myprint_r($sql);
			$rs = $base->dbQuery($sql);

			$no = 1;
			$history = false;
			while (!$rs->EOF) {
					if ($rs->fields['is_show'] == 't') {
							$variabel = $rs->fields['var'];
							$mlaid = $rs->fields['mlaid'];
							$jumlah = $rs->fields['jumlah'];
							$keterangan = $rs->fields['keterangan'];
					} else {
							$history = true;
							$tpl->assignDynamic('row', array(
									'VNO'       => $no++,
									'VTGL'      => $dp->dbtstamp2stringina(date('Y-m-d', strtotime($rs->fields['tglc']))).' '.date('h:i', strtotime($rs->fields['tglc'])),
									'VTGLE'     => $dp->dbtstamp2stringina(date('Y-m-d', strtotime($rs->fields['tgle']))).' '.date('h:i', strtotime($rs->fields['tgle'])),
									'VUSERE'    => $rs->fields['user'],
									'VJMLE'     => ($ang_kep=='F') ? $rs->fields['keterangan'] : $rs->fields['jumlah'],
							));

							$tpl->parseConcatDynamic('row');
					}

					$rs->MoveNext();
			}

			if (!$history)
					$tpl->assign('row', '<tr><td colspan="5" align="center">Data Tidak Ditemukan</td></tr>');
			
			$tpl->assign(array(
				'TITLE'			=> $base->getLang('Edit Jumlah Angka Kepuasan Pasien'),
				'Periode'		=> $base->getLang('Periode'),
				'THN'				=> $base->getLang('Tahun'),
				'BLN'				=> $base->getLang('Bulan'),
				'MGU'				=> $base->getLang('Minggu ke'),
				'VAR'				=> $base->getLang('Karakteristik'),
				'ANG_KEP'		=> $base->getLang('Angka Kepuasan'),
				'SAVE'			=> $base->getLang('Simpan'),
				'CLOSE'			=> $base->getLang('Tutup'),
				'JML'				=> ($ang_kep=='F') ? $base->getLang('Keterangan / Saran') : $base->getLang('Jumlah'),
				'DISP1'			=> ($ang_kep=='F') ? "display:none;" : "",
				'DISP2'			=> ($ang_kep=='F') ? "" : "display:none;",
				'VMMAID'		=> $mmaid,
				'VMLAID'		=> $mlaid,
				'VJML'			=> $jumlah,
				'VKET'			=> $keterangan,
				'VVAR'			=> $variabel,
				'VTHN'			=> $tahun,
				'VBLN'			=> $bulan,
				'VBLN_TXT'	=> $dp->monthnamelong[$bulan],
				'VMGU'			=> $minggu,
				'VANG_KEP'	=> $ang_kep,
				'VANG_KEP_TXT'=> $arr_ang_kep[$ang_kep],
				
				'SUBTITLE'	=> $base->getLang('Histori 5 Jumlah (').$variabel.')',
				'NO'        => $base->getLang('No'),
				'TGL'      => $base->getLang('Tanggal Input'),
				'TGLE'      => $base->getLang('Tanggal Edit'),
				'USERE'     => $base->getLang('User Edit'),
				'SID'				=> MYSID,
			));
			
			$this->tpl = $tpl;
		}/*}}}*/
		
		function _mutu_laporan_rekapan_angket($base,$tpl,$tpl2,$tpl3,$data_rekap,$var) /*{{{*/
		{
			$is_rekap = $var['is_rekap'];
			$is_print = $var['is_print'];
			$is_excel = $var['is_excel'];
			$mgu = $var['mgu'];
			$jml_mgu = $var['jml_mgu'];
			// B: Show Data
			$sql = "SELECT a.urutan, a.mmaid, a.indikator_name
							FROM mutu_mst_angket a
							WHERE a.is_aktif='t' AND a.is_header='t'	
							ORDER BY a.urutan";
			
			$rs = $base->dbQuery($sql);
			
			if($rs->EOF){
				
			} else {
				while(!$rs->EOF){
					
					$tpl->assignDynamic('row',array(
						'VNO'							=> $rs->fields['urutan'],
						'VKARAKTER'				=> $rs->fields['indikator_name'],
						'VJML'						=> $vjml,
					));
					
					if($mgu != '') {
						for($ang_kep='A';$ang_kep<='E';$ang_kep++) { //looping angka kepuasan										
							if($data_rekap[$rs->fields['mmaid']][$mgu][$ang_kep]=='') {
								$jml = '0';
							} else {
								$jml = $data_rekap[$rs->fields['mmaid']][$mgu][$ang_kep];
							}
							
							$editjml='<a href="#" >'.$jml.'</a>';
						
							$tpl2->assignDynamic('inrow',array(
								'VJML'		=> ($is_print == 'yes') ? $jml : $editjml,
								'VALIGN'	=> ($ang_kep=='F') ? 'left' : 'center',
							));
							$tpl2->parseConcatDynamic('inrow');
						}
					} else {
						for($minggu=1;$minggu<=$jml_mgu;$minggu++){ //looping minggu
							for($ang_kep='A';$ang_kep<='E';$ang_kep++) { //looping angka kepuasan
								if($data_rekap[$rs->fields['mmaid']][$minggu][$ang_kep]=='') {
									$jml = '0';
								} else {
									$jml = $data_rekap[$rs->fields['mmaid']][$minggu][$ang_kep];
								}
								
								$editjml='<a href="#" >'.$jml.'</a>';
							
								$tpl2->assignDynamic('inrow',array(
									'VJML'		=> ($is_print == 'yes') ? $jml : $editjml,
									'VALIGN'	=> ($ang_kep=='F') ? 'left' : 'center',
								));
								$tpl2->parseConcatDynamic('inrow');
							}
						}
					}
					
					$tpl->parseConcatDynamic('row');
					
					$tpl3->emptyparsedpage();
					
					$rs->moveNext();
				}
			}
			// E: Show Data
			$this->page_msg = '';
		}/*}}}*/
		
		function sub_mutu_setup_angket($base) /*{{{*/
		{
			
		}/*}}}*/

    }
?>
