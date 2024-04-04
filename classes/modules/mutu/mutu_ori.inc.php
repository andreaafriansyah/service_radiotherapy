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
            $tpl->assign('TITLE', $base->getLang('Mutu'));

            $this->tpl =& $tpl;
        } /*}}}*/

        function sub_mutu_menu ($base) /*{{{*/
        {
            $tpl = $base->_get_tpl("top_menu.html");
            $tpl->defineDynamicBlock('lst');

            $menus = array(
                $base->getlang('PPI')    => array('report.png', array(
                    $base->getLang('SURVEILANS IDO I')                  => '?mod=mutu&cmd=mutu_list_ppi_1&'.MYSID,
                    $base->getLang('SURVEILANS INFEKSI DAERAH OPERASI') => '?mod=mutu&cmd=mutu_list_ppi_sido&'.MYSID,
                    $base->getLang('SURVEILANS HARIAN')                 => '?mod=mutu&cmd=mutu_list_ppi_sh&'.MYSID,
                    $base->getLang('SENSUS HARIAN RUANGAN RAWAT INAP')  => '?mod=mutu&cmd=mutu_list_ppi_sh_inap&'.MYSID,
                    $base->getLang('FORMULIR SURVEILANS HARIAN IDO')    => '?mod=mutu&cmd=mutu_list_ppi_form_sh_ido&'.MYSID,
                    $base->getLang('LAPORAN HASIL SURVEILANS')          => '?mod=mutu&cmd=mutu_laporan_hasil_surveilans&'.MYSID,
                )),

                $base->getLang('SKP')       => array('report.png', '?mod=mutu_list_skp&'.MYSID),
                $base->getLang('IKP')       => array('report.png', '?mod=mutu_list_ikp&'.MYSID),
                $base->getLang('KMKP')      => array('report.png', '?mod=mutu_list_kmkp&'.MYSID),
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
                'TITLE'         => $base->getLang('List Master SKP'),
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
            $room_id = $this->get_var('room_id', 643);
            $bulan = ($m < 10) ? "0".@intval($m) : $m;
            $tgl = date('d-m-Y', strtotime($d.'-'.$m.'-'.$y));

            $sql = "SELECT * FROM mutu_list_ppi WHERE type = 1 AND is_show IS TRUE AND TO_CHAR(tanggal, 'MM-YYYY') = '$bulan-$y' AND room_id = $room_id ORDER BY mlpid";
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
                'TITLE'     => $base->getLang('SURVEILANS IDO I'),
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
            $room_id = $this->get_var('room_id', 643);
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

                    $sqli[] = "INSERT INTO mutu_list_ppi (type, room_id, tanggal, data, mlpid_old, create_id, modify_id)
                                VALUES (1, $room_id, '$tgl', '$data', $mlpid[$k], $userid, $userid)";

                    if ($mlpid[$k] <> 0)
                        $sqli[] = "UPDATE mutu_list_ppi SET is_show = 'f', mlpid_old = $mlpid[$k], modify_time = NOW(), modify_id = $userid WHERE mlpid = ".$mlpid[$k];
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
                'TITLE'     => $base->getLang('LIHAT SURVEILANS IDO I'),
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
            $room_id = $this->get_var('room_id', 643);
            $bulan = ($m < 10) ? "0".@intval($m) : $m;

            $sql = "SELECT a.mlpid, a.room_id, a.tanggal, a.data AS data_header, b.data AS data_detail
                    FROM mutu_list_ppi a, mutu_list_ppi_d b
                    WHERE a.mlpid = b.mlpid AND a.type = 2 AND a.is_show IS TRUE AND TO_CHAR(a.tanggal, 'MM-YYYY') = '$bulan-$y' AND a.room_id = $room_id
                    ORDER BY a.mlpid ";
            $rs = $base->dbQuery($sql);

            if ($rs->EOF)
                $tpl->assign('row', '<tr><td colspan="18" align="center">Data Tidak Ditemukan</td></tr>');

            $no = 1;
            $pid = '';
            while (!$rs->EOF) {
                // Data Utama
                $data_rec = unserialize($rs->fields['data_header']);
                $data = $data_rec['ppi_sido'];

                // Data Detail
                $data_rec = unserialize($rs->fields['data_detail']);
                $data2 = $data_rec['ppi_sido_d'];

                if ($pid != $data['pid']) {
                    ++$nomer;
                    $mlpid = $rs->fields['mlpid'];
                    $tgl = $dp->dbtstamp2stringina($rs->fields['tanggal']);
                    $norm = $this->get_medical_record_id($data['pid']);
                    $nama = $data['nama_pasien'];

                    $umur = str_replace('years', 'Tahun', str_replace('mons', 'Bulan', str_replace('days', 'Hari', $data['umur'])));
                    $umur = str_replace('year', 'Tahun', str_replace('mon', 'Bulan', str_replace('day', 'Hari', $umur)));
                    $sex = $data['sex'];
                    $alamat = $data['alamat'];
                    $dokter = $this->_get_doctor_name($base, @intval($data['dokter']));
                    $room = $this->_get_room_name($base, @intval($data['room_id']));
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
                    'VTGL_KON'  => $dp->dbtstamp2stringina(date('Y-m-d', strtotime($data2['tgl_kontrol']))),
                    'VPEN_PEN'  => $data2['penyakit_penyerta'],
                    'VNUT'      => $data2['nutrisi'],
                    'VGANBAL'   => $data2['ganti_balut'],
                    'VFUNGSI'   => $fungsi,
                ));

                $pid = $data['pid'];

                $tpl->parseConcatDynamic('row');
                $rs->MoveNext();
            }

            $this->_infors($base, $tpl);
            $tpl->assign(array(
                'TITLE'     => $base->getLang('SURVEILANS INFEKSI DAERAH OPERASI'),
                'PERIODE'   => $base->getLang('Periode'),
                'CBBLN'     => '<select name="m" id="m">'.$dp->get_combo_option_month_long($m)."</select>",
                'VBLN'      => $this->_get_month($m),
                'CBTHN'     => '<select name="y" id="y">'.$dp->get_combo_option_year($y, 2016, date('Y')).'</select>',
                'VTHN'      => $y,
                'VTGL'      => $tgl,
                'ROOM'      => $base->getLang('Ruangan'),
                'CBROOM'    => $this->_get_room_name($base, $room_id, 'combo'),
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
                'TGL_KON'   => $base->getLang('Tanggal Kontrol'),
                'PEN_PEN'   => $base->getLang('Penyakit Penyerta'),
                'NUT'       => $base->getLang('Nutrisi (Pantangan)'),
                'GANBAL'    => $base->getLang('Ganti Balut (Sebelumnya)'),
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
                $mlpdid = $this->get_var('mlpdid');
                $tgl_kon = $this->get_var('tgl_kon');
                $pen_pen = $this->get_var('pen_pen');
                $nutrisi = $this->get_var('nutrisi');
                $gan_bul = $this->get_var('gan_bul');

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
                    'tgl_op'        => $tgl_op
                );

                $data_rec['ppi_sido'] = $colom;
                $data = serialize($data_rec);

                if ($mlpid <> 0) {
                    $sqli[] = "UPDATE mutu_list_ppi SET is_show = 'f', modify_time = NOW(), modify_id = $userid WHERE mlpid = ".$mlpid;
                    $sqli[] = "UPDATE mutu_list_ppi_d SET is_show = 'f' WHERE mlpid = ".$mlpid;
                }

                $sqli[] = "INSERT INTO mutu_list_ppi (type, room_id, tanggal, data, mlpid_old)
                            VALUES (2, $room_id, '$tanggal', '$data', $mlpid)";

                foreach ($mlpdid as $k => $v) {
                    $colom = array(
                        'tgl_kontrol'       => $tgl_kon[$k],
                        'penyakit_penyerta' => $pen_pen[$k],
                        'nutrisi'           => $nutrisi[$k],
                        'ganti_balut'       => $gan_bul[$k]
                    );

                    $data_rec2['ppi_sido_d'] = $colom;
                    $data = serialize($data_rec2);

                    $sqli[] = "INSERT INTO mutu_list_ppi_d (mlpid, data, mlpdid_old)
                                VALUES (CURRVAL('mutu_list_ppi_mlpid_seq'), '$data', $v)";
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
                    FROM mutu_list_ppi a, mutu_list_ppi_d b
                    WHERE a.mlpid = b.mlpid AND a.type = 2 AND a.is_show IS TRUE AND a.mlpid = ".$mlpid;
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
                $room = $this->_get_room_name($base, @intval($data['room_id']));
                $room_id = @intval($data['room_id']);
                $lama_rawat = $data['lama_rawat'];
                $diagnosa = $data['diagnosa'];
                $jenis_op = $data['jenis_op'];
                $tgl_op = $data['tgl_op'];

                // Data Detail
                $data_rec = unserialize($rs->fields['data_detail']);
                $data2 = $data_rec['ppi_sido_d'];

                $tpl->assignDynamic('row', array(
                    'VMLPDID'   => $rs->fields['mlpdid'],
                    'VTGL_KON'   => $data2['tgl_kontrol'],
                    'VPEN_PEN'   => $data2['penyakit_penyerta'],
                    'VNUTRISI'   => $data2['nutrisi'],
                    'VGAN_BUL'   => $data2['ganti_balut'],
                ));

                $tpl->parseConcatDynamic('row');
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
                'TGL_KON'   => $base->getLang('Tanggal Kontrol'),
                'PEN_PEN'   => $base->getLang('Penyakit Penyerta'),
                'NUT'       => $base->getLang('Nutrisi (Pantangan)'),
                'GANBAL'    => $base->getLang('Ganti Balut (Sebelumnya)'),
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
            $room_id = $this->get_var('room_id', 643);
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

                    if ($rs->fields['mmpid'] == 13) {
                        $header2 .= '<th>'.$base->getLang('AB').'</th>';
                        $header2 .= '<th>'.$base->getLang('Hasil Kultur').'</th>';
                    }
                }

                $rs->MoveNext();
            }

            $addSQL = '';
            if ($room_id)
                $addSQL .= "AND a.room_id = ".$room_id;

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
                $tgl = ($is_excel=='yes' || $is_print=='yes') ? $dp->dbtstamp2stringina($tgl) : '<a href="#" onclick="viewData('.$room_id.', \''.$tgl.'\')" title="Lihat Data">'.$dp->dbtstamp2stringina($tgl).'</a>';

                $tr_tgl = '<tr><td colspan="17"><b style="margin-left: 30px;">'.$tgl.'</b></td></tr>';
                if ($record[$i])
                    $tr_tgl .= $record[$i];

                $tpl->assignDynamic('row', array(
                    'TR_TGL'    => $tr_tgl,
                ));

                $tpl->parseConcatDynamic('row');
            }

            $this->_infors($base, $tpl);
            $tr_total = '<tr><td colspan="17"><b style="margin-left: 30px;">TOTAL PASIEN : '.$total_pasien.'</b></td></tr>';
            $tpl->assign(array(
                'TITLE'     => $base->getLang('SURVEILANS HARIAN'),
                'PERIODE'   => $base->getLang('Periode'),
                'CBBLN'     => '<select name="m" id="m">'.$dp->get_combo_option_month_long($m)."</select>",
                'VBLN'      => $this->_get_month($m),
                'CBTHN'     => '<select name="y" id="y">'.$dp->get_combo_option_year($y, 2016, date('Y')).'</select>',
                'VTHN'      => $y,
                'ROOM'      => $base->getLang('Ruangan'),
                'CBROOM'    => $this->_get_room_name($base, $room_id, 'combo'),
                'VROOM'     => $this->_get_room_name($base, $room_id),
                'VIEW'      => $base->getLang('View'),
                'TGL'       => $base->getLang('Tanggal'),
                'RM'        => $base->getLang('No. RM'),
                'NAMA'      => $base->getLang('Nama Pasien'),
                'HEAD'      => $header,
                'HEAD2'     => $header2,
                'TR_TOT'    => $tr_total,
                'SID'       => MYSID,
            ));

            $this->tpl = $tpl;
        } /*}}}*/

        function sub_mutu_list_ppi_sh_add ($base) /*{{{*/
        {
            #if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

            $tpl = $base->_get_tpl('mutu_list_ppi_sh_add.html');

            $dp = New Dateparse;
            $tpl->defineDynamicBlock('row');
            $room_id = $this->get_var('room_id', 643);
            $tanggal = $this->get_var('tgl', date('Y-m-d'));
            $pid = $this->get_var('pid');
            $nama_pasien = $this->get_var('nama_pasien');
            $jak_ivl = $this->get_var('jak_ivl');
            $jak_cvl = $this->get_var('jak_cvl');
            $jak_uc = $this->get_var('jak_uc');
            $jak_vent = $this->get_var('jak_vent');
            $ki_iadp = $this->get_var('ki_iadp');
            $ki_isk = $this->get_var('ki_isk');
            $ki_vap = $this->get_var('ki_vap');
            $ki_pleb = $this->get_var('ki_pleb');
            $ki_hap = $this->get_var('ki_hap');
            $ki_dekub = $this->get_var('ki_dekub');
            $ket_ab = $this->get_var('ket_ab');
            $hasil_kultur = $this->get_var('hasil_kultur');
            $diagnosa = $this->get_var('diagnosa');
            $tibar = $this->get_var('tibar');
            $mlpid = $this->get_var('mlpid');
            $userid = $_SESSION['userdata']->pid;
            $act = $this->get_var('act');

            if ($act) {
                $base->db->BeginTrans();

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
                                VALUES (3, $room_id, '$tanggal', '$data', $userid, $mlpid[$k], $userid)";

                    if ($jak_ivl[$k] == 4)
                        $sqli[] = "INSERT INTO mutu_list_ppi_d (mlpid, mmpid, jumlah)
                                    VALUES (CURRVAL('mutu_list_ppi_mlpid_seq'), $jak_ivl[$k], 1)";

                    if ($jak_cvl[$k] == 5)
                        $sqli[] = "INSERT INTO mutu_list_ppi_d (mlpid, mmpid, jumlah)
                                    VALUES (CURRVAL('mutu_list_ppi_mlpid_seq'), $jak_cvl[$k], 1)";

                    if ($jak_uc[$k] == 6)
                        $sqli[] = "INSERT INTO mutu_list_ppi_d (mlpid, mmpid, jumlah)
                                    VALUES (CURRVAL('mutu_list_ppi_mlpid_seq'), $jak_uc[$k], 1)";

                    if ($jak_vent[$k] == 7)
                        $sqli[] = "INSERT INTO mutu_list_ppi_d (mlpid, mmpid, jumlah)
                                    VALUES (CURRVAL('mutu_list_ppi_mlpid_seq'), $jak_vent[$k], 1)";

                    if ($ki_iadp[$k] == 8)
                        $sqli[] = "INSERT INTO mutu_list_ppi_d (mlpid, mmpid, jumlah)
                                    VALUES (CURRVAL('mutu_list_ppi_mlpid_seq'), $ki_iadp[$k], 1)";

                    if ($ki_isk[$k] == 9)
                        $sqli[] = "INSERT INTO mutu_list_ppi_d (mlpid, mmpid, jumlah)
                                    VALUES (CURRVAL('mutu_list_ppi_mlpid_seq'), $ki_isk[$k], 1)";

                    if ($ki_vap[$k] == 10)
                        $sqli[] = "INSERT INTO mutu_list_ppi_d (mlpid, mmpid, jumlah)
                                    VALUES (CURRVAL('mutu_list_ppi_mlpid_seq'), $ki_vap[$k], 1)";

                    if ($ki_pleb[$k] == 11)
                        $sqli[] = "INSERT INTO mutu_list_ppi_d (mlpid, mmpid, jumlah)
                                    VALUES (CURRVAL('mutu_list_ppi_mlpid_seq'), $ki_pleb[$k], 1)";

                    if ($ki_hap[$k] == 12)
                        $sqli[] = "INSERT INTO mutu_list_ppi_d (mlpid, mmpid, jumlah)
                                    VALUES (CURRVAL('mutu_list_ppi_mlpid_seq'), $ki_hap[$k], 1)";

                    if ($ki_dekub[$k] == 13)
                        $sqli[] = "INSERT INTO mutu_list_ppi_d (mlpid, mmpid, jumlah)
                                    VALUES (CURRVAL('mutu_list_ppi_mlpid_seq'), $ki_dekub[$k], 1)";

                    if ($tibar[$k] == 3)
                        $sqli[] = "INSERT INTO mutu_list_ppi_d (mlpid, mmpid, jumlah)
                                    VALUES (CURRVAL('mutu_list_ppi_mlpid_seq'), $tibar[$k], 1)";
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
                        WHERE a.type = 3 AND a.is_show IS TRUE AND DATE(a.tanggal) = '$tanggal' AND a.room_id = $room_id) aa
                    GROUP BY aa.mlpid, aa.room_id, aa.tgl, aa.data
                    ORDER BY aa.tgl";
            $rs = $base->dbQuery($sql);

            if ($rs->EOF)
                $tpl->assign('row', '');

            while (!$rs->EOF) {
                $data_rec = unserialize($rs->fields['data']);
                $data = $data_rec['ppi_sh'];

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
                'TITLE'     => $base->getLang('LIHAT SURVEILANS HARIAN'),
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
                'SID'       => MYSID,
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
            $room_id = $this->get_var('room_id', 643);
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
                    LEFT JOIN mutu_list_ppi c ON (b.mlpid = c.mlpid AND c.type IN (4) AND TO_CHAR(c.tanggal, 'MM-YYYY') = '$bulan-$y' AND COALESCE(c.room_id, 0) = $room_id AND COALESCE(c.is_show, 'f') IS TRUE)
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
                    $tgl = date('d-m-Y', strtotime($i.'-'.$m.'-'.$y));
                    $jumlah = ($v[$i] == '') ? 0 : $v[$i];
                    $jumlah = ($is_excel=='yes' || $is_print=='yes') ? $jumlah : '<a href="#" onclick="viewData('.$mmpid.', '.$room_id.', \''.$tgl.'\')";>'.$jumlah.'</a>';
                    $jmlbln .= '<td align="center">'.$jumlah.'</td>';

                    $totalvar += $jumlah;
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
                'TITLE'     => $base->getLang('SENSUS HARIAN RUANGAN RAWAT INAP'),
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
            $room_id = @intval($this->get_var('room_id'));
            $tgl = $this->get_var('tgl', date('d-m-Y'));
            $mlpid = @intval($this->get_var('mlpid'));
            $mlpdid = @intval($this->get_var('mlpdid'));
            $jumlah = @intval($this->get_var('jumlah'));
            $userid = $_SESSION['userdata']->pid;
            $act = $this->get_var('act');

            if ($act) {
                $base->db->BeginTrans();

                $sqli[] = "INSERT INTO mutu_list_ppi (type, room_id, tanggal, mlpid_old, create_id, modify_id)
                            VALUES (4, $room_id, '$tgl', $mlpid, $userid, $userid)";

                $sqli[] = "INSERT INTO mutu_list_ppi_d (mlpid, mmpid, jumlah, mlpdid_old)
                            VALUES (CURRVAL('mutu_list_ppi_mlpid_seq'), $mmpid, $jumlah, $mlpdid)";

                if ($mlpid <> 0)
                    $sqli[] = "UPDATE mutu_list_ppi SET is_show = 'f', modify_time = NOW(), modify_id = $userid WHERE mlpid = ".$mlpid;

                if ($mlpdid <> 0)
                    $sqli[] = "UPDATE mutu_list_ppi_d SET is_show = 'f' WHERE mlpdid = ".$mlpdid;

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
                        WHERE b.mlpid = a.mlpid AND b.type = 4 AND DATE(b.tanggal) = '$tgl' AND COALESCE(b.room_id, 0) = $room_id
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
            $room_id = $this->get_var('room_id', 643);
            $bulan = ($m < 10) ? "0".@intval($m) : $m;
            $tgl = date('d-m-Y', strtotime($d.'-'.$m.'-'.$y));

            $sql = "SELECT * FROM mutu_list_ppi a WHERE a.type = 5 AND a.is_show IS TRUE AND TO_CHAR(a.tanggal, 'MM-YYYY') = '$bulan-$y' AND a.room_id = $room_id ORDER BY mlpid";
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
                'TITLE'     => $base->getLang('FORMULIR SURVEILANS HARIAN INFEKSI LUKA DAERAH OPERASI ( IDO )'),
                'PERIODE'   => $base->getLang('Periode'),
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
            $room_id = $this->get_var('room_id', 643);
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

                    $sqli[] = "INSERT INTO mutu_list_ppi (type, room_id, tanggal, data, mlpid_old, create_id, modify_id)
                                VALUES (5, $room_id, '$tgl', '$data', $mlpid[$k], $userid, $userid)";

                    if ($mlpid[$k] <> 0)
                        $sqli[] = "UPDATE mutu_list_ppi SET is_show = 'f', mlpid_old = $mlpid[$k], modify_time = NOW(), modify_id = $userid WHERE mlpid = ".$mlpid[$k];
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
                'TITLE'     => $base->getLang('LIHAT FORMULIR SURVEILANS HARIAN INFEKSI LUKA DAERAH OPERASI ( IDO )'),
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
            $room_id = $this->get_var('room_id', 643);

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
                            WHERE is_show IS TRUE AND TO_CHAR(tanggal, 'MM-YYYY') = '$bulan-$y' AND mmsid = {$rs->fields['mmsid']} AND room_id = ".$room_id;
                else
                    $sqlj = "SELECT {$rs->fields['mmsid']} AS mmsid, DATE_PART('day', a.start_date) AS tgl, COUNT(a.regpid) AS jumlah
                            FROM patient_bed_usage a
                            INNER JOIN vhotel_allbed b ON (b.hbid = a.hbid)
                            WHERE b.hrid = $room_id AND TO_CHAR(a.start_date, 'MM-YYYY') = '$bulan-$y'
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
                            $jumlah = ($rs->fields['mmsid'] == 2 || $rs->fields['mmsid'] == 12 || $is_excel=='yes' || $is_print=='yes') ? $jumlah : '<a href="#" onclick="viewData('.$rs->fields['mmsid'].', '.$room_id.', \''.$tgl.'\')";>'.$jumlah.'</a>';
                            $jmlbln .= '<td align="center">'.$jumlah.'</td>';
                        }
                    }
                } else {
                    for ($i = 1; $i <= $day; $i++) {
                        $tgl = date('d-m-Y', strtotime($i.'-'.$m.'-'.$y));
                        $jumlah = ($rs->fields['mmsid'] == 2 || $rs->fields['mmsid'] == 12 || $is_excel=='yes' || $is_print=='yes') ? 0 : '<a href="#" onclick="viewData('.$rs->fields['mmsid'].', '.$room_id.', \''.$tgl.'\')";>0</a>';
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

                if ($mslid <> 0) {
                    $sql = "UPDATE mutu_skp_list SET is_show = 'f', modify_time = NOW(), modify_id = {$_SESSION['userdata']->pid} WHERE mslid = ".$mslid;
                    $ok = $base->dbQuery($sql);
                }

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
                    LEFT JOIN mutu_skp_list b ON (a.mmsid = b.mmsid AND b.room_id = $room_id AND DATE(b.tanggal) = '$tgl')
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
            $room_id = $this->get_var('room_id', 643);
            $bulan = ($m < 10) ? "0".@intval($m) : $m;

            $sql = "SELECT * FROM mutu_list_ikp a WHERE a.is_show IS TRUE AND TO_CHAR(a.tanggal, 'MM-YYYY') = '$bulan-$y' AND a.room_id = $room_id ORDER BY mliid";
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
            $room_id = $this->get_var('room_id', 643);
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

                if ($mliid <> 0) {
                    $sql = "UPDATE mutu_list_ikp SET is_show = 'f', mliid_old = $mliid, modify_time = NOW(), modify_id = {$_SESSION['userdata']->pid} WHERE mliid = ".$mliid;
                    $ok = $base->dbQuery($sql);
                }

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
                #$sql = "SELECT * FROM mutu_list_ikp WHERE mliid = $mliid OR mliid_old = $mliid ORDER BY is_show DESC, mliid";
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
            $room_id = $this->get_var('room_id', 643);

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
                            WHERE a.is_show IS TRUE AND TO_CHAR(a.tanggal, 'MM-YYYY') = '$bulan-$y' AND a.mmkid = {$rs->fields['mmkid']} AND a.room_id = $room_id
                            ORDER BY DATE_PART('day', a.tanggal), get_name(a.pid)";
                else {
                    if ($rs->fields['mmkid'] == 1)
                        $sqlj = "SELECT 1 AS mmkid, DATE_PART('day', a.tgl_kajian_score) AS tgl, COUNT(a.kpnnid) AS jml
                                FROM kajian_patient_nurse_nyeri a
                                INNER JOIN regpatient b ON (b.regpid = a.regpid)
                                INNER JOIN vhotel_allbed c ON (c.hbid = b.current_bed_nr)
                                WHERE b.is_inpatient IS TRUE AND TO_CHAR(tgl_kajian_score, 'MM-YYYY') = '$bulan-$y' AND c.hrid = $room_id
                                GROUP BY DATE_PART('day', a.tgl_kajian_score)";
                    elseif ($rs->fields['mmkid'] == 2)
                        $sqlj = "SELECT 2 AS mmkid, DATE_PART('day', a.dead_time) AS tgl, COUNT(a.regpid) AS jml
                                FROM regpatient a
                                INNER JOIN vhotel_allbed b ON (b.hbid = a.current_bed_nr)
                                WHERE a.is_inpatient IS TRUE AND TO_CHAR(a.dead_time, 'MM-YYYY') = '$bulan-$y' AND b.hrid = $room_id
                                GROUP BY DATE_PART('day', a.dead_time)";
                    elseif ($rs->fields['mmkid'] == 5)
                        $sqlj = "SELECT 5 AS mmkid, aa.tgl, COUNT(aa.regpid) AS jml
                                FROM (SELECT DATE_PART('day', a.tgl_tindakan) AS tgl, a.regpid
                                    FROM hemodialisa_tindakan_list a
                                    INNER JOIN regpatient b ON (b.regpid = a.regpid)
                                    INNER JOIN vhotel_allbed c ON (c.hbid = b.current_bed_nr)
                                    WHERE b.is_inpatient IS TRUE AND TO_CHAR(a.tgl_tindakan, 'MM-YYYY') = '$bulan-$y' AND c.hrid = $room_id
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
                            $jumlah = ($rs->fields['is_manual'] == 't' && $is_excel == '' && $is_print == '') ? '<a href="#" onclick="viewData('.$rs->fields['mmkid'].', '.$room_id.', \''.$tgl.'\')";>'.$jumlah.'</a>' : $jumlah;
                            $jmlbln .= '<td align="center">'.$jumlah.'</td>';
                        }
                    }
                } else {
                    for ($i = 1; $i <= $day; $i++) {
                        $tgl = date('d-m-Y', strtotime($i.'-'.$m.'-'.$y));
                        $jumlah = ($rs->fields['is_manual'] == 't' && $is_excel == '' && $is_print == '') ? '<a href="#" onclick="viewData('.$rs->fields['mmkid'].', '.$room_id.', \''.$tgl.'\')";>0</a>' : 0;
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

                if ($mlkid <> 0) {
                    $sql = "UPDATE mutu_list_kmkp SET is_show = 'f', modify_time = NOW(), modify_id = {$_SESSION['userdata']->pid} WHERE mlkid = ".$mlkid;
                    $ok = $base->dbQuery($sql);
                }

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

            $sql = "SELECT a.mmkid, a.nama_kmkp AS var, COALESCE(b.mlkid, 0) AS mlkid, b.tanggal AS tgl, COALESCE(b.room_id, 0) AS room_id, b.create_time AS tglc, b.modify_time AS tgle, 
                        get_name(b.modify_id) AS user, COALESCE(b.is_show, 't') AS is_show, COALESCE(b.jumlah, 0) AS jumlah, COALESCE(b.mandiri, 0) AS mandiri, COALESCE(b.parsial_care, 0) AS parsial_care,
                        COALESCE(b.total_care, 0) AS total_care, COALESCE(b.intensive_care, 0) AS intensive_care
                    FROM mutu_mst_kmkp a
                    LEFT JOIN mutu_list_kmkp b ON (a.mmkid = b.mmkid AND b.room_id = $room_id AND DATE(b.tanggal) = '$tgl')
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

                $sqli[] = "UPDATE mutu_list_kmkp SET is_show = 'f', modify_time = NOW(), modify_id = $userid WHERE mmkid = $mmkid AND room_id = $room_id AND DATE(tanggal) = '$tgl'";

                foreach ($pid as $k => $v) {
                    $sqli[] = "INSERT INTO mutu_list_kmkp (mmkid, room_id, tanggal, jumlah, pid, diagnosa, hasil, create_id, modify_id)
                                VALUES ($mmkid, $room_id, '$tgl', 1, $v, '$diagnosa[$k]', '$hasil[$k]', $userid, $userid)";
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

            $sql = "SELECT a.mmkid, a.nama_kmkp AS var, COALESCE(b.mlkid, 0) AS mlkid, b.tanggal AS tgl, COALESCE(b.room_id, 0) AS room_id, b.create_time AS tglc, 
                        b.modify_time AS tgle, get_name(b.modify_id) AS user, COALESCE(b.is_show, 't') AS is_show, b.pid, get_name(b.pid) AS nama_pasien, c.date_birth, b.diagnosa, b.hasil
                    FROM mutu_mst_kmkp a
                    LEFT JOIN mutu_list_kmkp b ON (a.mmkid = b.mmkid AND b.room_id = $room_id AND DATE(b.tanggal) = '$tgl')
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

                if ($mlkid <> 0) {
                    $sql = "UPDATE mutu_list_kmkp SET is_show = 'f', modify_time = NOW(), modify_id = {$_SESSION['userdata']->pid} WHERE mlkid = ".$mlkid;
                    $ok = $base->dbQuery($sql);
                }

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
                    LEFT JOIN mutu_list_kmkp b ON (a.mmkid = b.mmkid AND b.room_id = $room_id AND DATE(b.tanggal) = '$tgl')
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
            $room_id = $this->get_var('room_id', 643);

            $sql = "SELECT a.room_id, DATE_PART('month', a.tanggal) AS bln, COALESCE(b.mmpid, 0) AS mmpid, a.data, b.jumlah, a.type
                    FROM mutu_list_ppi a
                    LEFT JOIN mutu_list_ppi_d b ON (a.mlpid = b.mlpid)
                    WHERE a.is_show IS TRUE AND COALESCE(b.is_show, 't') IS TRUE AND DATE_PART('year', a.tanggal) = '$y' AND a.room_id = $room_id";
            $rs = $base->dbQuery($sql);

            if ($rs->EOF)
                $record = array();

            while (!$rs->EOF) {
                $data_rec = unserialize($rs->fields['data']);
                $data = $data_rec['ppi_form_sh_ido'];

                if ($rs->fields['mmpid'] <> 0){
                    if ($rs->fields['mmpid'] == 3 || $rs->fields['mmpid'] == 21)
                        $record['TB'][$rs->fields['bln']] += $rs->fields['jumlah'];
                    if ($rs->fields['mmpid'] == 12 || $rs->fields['mmpid'] == 22)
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
                $tpl->assignDynamic('row', array(
                    'VBLN'      => ($bulan[$i]) ? $bulan[$i] : 0,
                    'VCVL'      => ($record[5][$i]) ? $record[5][$i] : 0,
                    'VADP'      => ($record[8][$i]) ? $record[8][$i] : 0,
                    'VIVL'      => ($record[4][$i]) ? $record[4][$i] : 0,
                    'VPLEB'     => ($record[11][$i]) ? $record[11][$i] : 0,
                    'VUC'       => ($record[6][$i]) ? $record[6][$i] : 0,
                    'VISK'      => ($record[9][$i]) ? $record[9][$i] : 0,
                    'VB'        => ($record['B'][$i]) ? $record['B'][$i] : 0,
                    'VBT'       => ($record['BT'][$i]) ? $record['BT'][$i] : 0,
                    'VT'        => ($record['T'][$i]) ? $record['T'][$i] : 0,
                    'VK'        => ($record['K'][$i]) ? $record['K'][$i] : 0,
                    'VIDO'      => ($record['IDO'][$i]) ? $record['IDO'][$i] : 0,
                    'VTB'       => ($record['TB'][$i]) ? $record['TB'][$i] : 0,
                    'VHAP'      => ($record['HAP'][$i]) ? $record['HAP'][$i] : 0,
                    'VVENT'     => ($record[7][$i]) ? $record[7][$i] : 0,
                    'VVAP'      => ($record[10][$i]) ? $record[10][$i] : 0,
                    'VDEKUB'    => ($record[13][$i]) ? $record[13][$i] : 0,
                    'VTUSUK'    => ($record[21][$i]) ? $record[21][$i] : 0,
                ));

                $tpl->parseConcatDynamic('row');
            }

            $this->_infors($base, $tpl);
            $tpl->assign(array(
                'TITLE'     => $base->getLang('LAPORAN HASIL SURVEILANS'),
                'PERIODE'   => $base->getLang('Periode'),
                'CBTHN'     => '<select name="y" id="y">'.$dp->get_combo_option_year($y, 2016, date('Y')).'</select>',
                'VTHN'      => $y,
                'ROOM'      => $base->getLang('Ruangan'),
                'CBROOM'    => $this->_get_room_name($base, $room_id, 'combo'),
                'VROOM'     => $this->_get_room_name($base, $room_id),
                'BLN'       => $base->getLang('Bulan'),
                'VAR'       => $base->getLang('Variabel'),
                'TIRAH'     => $base->getLang('Tirah Baring'),
                'N_CVL'     => $base->getLang('N (Jumlah Pemakaian CVL di ICU Dan PICU)'),
                'JML_IADP'  => $base->getLang('Jumlah IADP'),
                'N_IVL'     => $base->getLang('N (Jumlah Pemakaian IVL di ICU Dan PICU)'),
                'B'         => $base->getLang('B Jumlah B Di Seluruh Ruang Inap'),
                'TUSUK'     => $base->getLang('Tertusuk Jarum Bekas Pakai'),
                'VIEW'      => $base->getLang('View'),
                'SID'       => MYSID,
            ));

            $this->tpl = $tpl;
        } /*}}}*/

        function sub_searchPasien ($base) /*{{{*/
        {
            #if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

            $from = $this->get_var('from');
            $q = $this->get_var('q');

            if ($from == 'ppi')
                $sql = "SELECT a.ooid AS pid, format_rm(b.pid) || ' ' || c.name_real AS nama_pasien
                        FROM or_order a
                        INNER JOIN regpatient b ON (b.regpid = a.regpid)
                        INNER JOIN person c ON (c.pid = b.pid)
                        WHERE b.is_inpatient IS TRUE AND c.is_dead IS FALSE AND c.pid > 1 AND LOWER(c.name_real) LIKE LOWER('%$q%')
                        ORDER BY a.ooid DESC, nama_pasien";
            elseif ($from == 'ppi_sh1')
                    $sql = "SELECT a.pid, format_rm(a.pid) || ' ' || a.name_real AS nama_pasien
                            FROM person a
                            INNER JOIN regpatient b ON (b.pid = a.pid)
                            WHERE a.is_dead IS FALSE AND a.pid > 1 AND b.is_inpatient IS TRUE AND LOWER(a.name_real) LIKE LOWER('%$q%')
                            GROUP BY a.pid, nama_pasien
                            ORDER BY nama_pasien";
            elseif ($from == 'ppi_sido')
                    $sql = "SELECT a.pid, format_rm(a.pid) || ' ' || a.name_real AS nama_pasien, MAX(c.tgl_operasi) AS tgl_op
                            FROM person a
                            INNER JOIN regpatient b ON (b.pid = a.pid)
                            LEFT JOIN or_order c ON (b.regpid = c.regpid)
                            WHERE a.is_dead IS FALSE AND a.pid > 1 AND b.is_inpatient IS TRUE AND LOWER(a.name_real) LIKE LOWER('%$q%')
                            GROUP BY a.pid, nama_pasien
                            ORDER BY nama_pasien";
            else
                $sql = "SELECT pid, format_rm(pid) || ' ' || name_real AS nama_pasien FROM person WHERE is_dead IS FALSE AND pid > 1 AND LOWER(name_real) LIKE LOWER('%$q%') ORDER BY nama_pasien";

            $rs = $base->dbQuery($sql);

            while (!$rs->EOF) {
                echo $rs->fields['nama_pasien'].'|'.$rs->fields['pid']."\n";

                $rs->moveNext();
            }

            die();
        } /*}}}*/

        function sub_getPasien ($base) /*{{{*/
        {
            #if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

            $from = $this->get_var('from');
            $pid = @intval($this->get_var('pid'));
            $ooid = @intval($this->get_var('ooid'));

            if ($from == 'ppi')
                $sql = "SELECT b.pid, format_rm(b.pid) AS no_rm, c.name_real AS nama_pasien, a.log_operasi AS diagnosa
                        FROM or_order a
                        INNER JOIN regpatient b ON (b.regpid = a.regpid)
                        INNER JOIN person c ON (c.pid = b.pid)
                        WHERE b.is_inpatient IS TRUE AND c.is_dead IS FALSE AND a.ooid = ".$ooid;
            elseif ($from == 'ppi_sh1')
                $sql = "SELECT a.pid, format_rm(a.pid) AS no_rm, a.name_real AS nama_pasien, a.addr_str1 AS alamat, TO_CHAR(MAX(b.reg_date), 'DD-MM-YYYY') AS tgl_op
                        FROM person a
                        INNER JOIN regpatient b ON (b.pid = a.pid AND COALESCE(b.is_inpatient, 'f') IS FALSE)
                        WHERE a.is_dead IS FALSE AND a.pid > 1 AND a.pid = $pid
                        GROUP BY a.pid, no_rm, nama_pasien, alamat";
            elseif ($from == 'ppi_sido')
                $sql = "SELECT a.pid, format_rm(a.pid) AS no_rm, a.name_real AS nama_pasien, AGE(a.date_birth) AS umur,
                            (CASE WHEN a.sex = 'm' THEN 'Laki - Laki' ELSE 'Perempuan' END) AS sex, a.addr_str1 AS alamat, b.doctor_id,
                            get_name(b.doctor_id) AS dokter, (c.class_name || ' - ' || c.room_location) AS ruang, c.hrid, 
                            (CASE WHEN b.is_discharged IS TRUE THEN date_part('day', DATE(b.reg_date)::timestamp - DATE(b.discharge_date)::timestamp) ELSE 0 END) AS lama,
                            d.log_operasi AS diagnosa, TO_CHAR(d.tgl_operasi, 'DD-MM-YYYY') AS tgl_op
                        FROM person a
                        INNER JOIN regpatient b ON (b.pid = a.pid)
                        INNER JOIN vhotel_allbed c ON (c.hbid = b.current_bed_nr)
                        LEFT JOIN or_order d ON (b.regpid = d.regpid)
                        WHERE a.is_dead IS FALSE AND a.pid > 1 AND b.is_inpatient IS TRUE AND a.pid = $pid
                        ORDER BY d.tgl_operasi DESC LIMIT 1";
            else
                $sql = "SELECT pid, format_rm(pid) || ' ' || name_real AS nama_pasien, TO_CHAR(date_birth, 'DD-MM-YYYY') AS tgl_lhr
                        FROM person
                        WHERE is_dead IS FALSE AND pid > 1 AND pid = ".$pid;

            $rs = $base->dbQuery($sql);

            $dtJSON = array();
            if ($rs->EOF)
                $dtJSON[] = array('status'  => '0');
            else {
                $dtJSON[] = array('status'  => '1');

                while (!$rs->EOF) {
                    $dtJSON[] = $rs->fields;

                    $rs->movenext();
                }
            }

            die(json_encode($dtJSON));
        }/*}}}*/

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

        function _fill_dynamic_ikp ($base, $dp, $room_id, $m, $y, &$tpl) /*{{{*/
        {
            $tpl->assign(array(
                'CBBLN'     => '<select name="m" id="m">'.$dp->get_combo_option_month_long($m)."</select>",
                'VBLN'      => $this->_get_month($m),
                'BLN'       => $m,
                'CBTHN'     => '<select name="y" id="y">'.$dp->get_combo_option_year($y, 2016, date('Y')).'</select>',
                'VTHN'      => $y,
                'CBROOM'    => $this->_get_room_name($base, $room_id, 'combo'),
                'ROOMID'    => $room_id,
                'VROOM'     => $this->_get_room_name($base, $room_id),
            ));
        } /*}}}*/

        function _get_room_name ($base, $hrid, $type='') /*{{{*/
        {
            $addSQL = "";
            if ($type == '')
                $addSQL = "AND a.hrid = ".$hrid;

            $sql = "SELECT b.class_name || ' - ' || a.room_location AS ruang, a.hrid
                    FROM hotel_room a
                    JOIN hotel_class b ON (b.hcid = a.hcid)
                    WHERE a.is_temporary_closed IS FALSE AND a.is_del IS FALSE $addSQL
                    ORDER BY b.urutan, b.class_name || ' - ' || a.room_location";
            $rs = $base->dbQuery($sql);

            if ($rs->EOF)
                return '-';
            else {
                if ($type == '')
                    return $rs->fields['ruang'];
                else
                    return $rs->getMenu2('room_id', $hrid, false, false, 0, 'class="textbox" id="room_id"');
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
    }
?>