<?php
    /**
        * @author Rahmat <rahmat.hidayat@terakorp.com> [tue Mei 16 08:30:10 WIB 2017]
    */

    loadClass('navbar.teranavbar');
    loadClass('dateparse');

    class cssd extends modules
    {
        var $tpl     = "";
        var $modname = "Mutu";
        var $errmsg  = "";

        //parameter 'base' is a caller class that extends base class
        function cssd (&$base, $submenu = "") /*{{{*/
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

            $menus = array(
                $base->getLang('Pemakaian Mesin Sterilisasi Mesin Geting')          => array('daftar_tunggu_pasien_igd.png','?mod=cssd&cmd=pemakaian_sterilisasi_mesin_geting&'.MYSID),
                $base->getLang('Laporan Pemakaian Mesin Sterilisasi Mesin Geting')  => array('laporan.png','?mod=cssd&cmd=laporan_pemakaian_sterilisasi_mesin_geting&'.MYSID),

                $base->getLang('Setup') => array('setup.png', array(
                    $base->getLang('Jenis') => '?mod=cssd&cmd=setup_jenis&'.MYSID,
                )),
            );

            $mod = $this->get_var('mod');
            $this->set_topmenu($menus, $tpl);

            $this->tpl =& $tpl;
        } /*}}}*/

        function sub_setup_jenis ($base) /*{{{*/
        {
            #if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

            $tpl = $base->_get_tpl("setup_jenis.html");
            $dp  = New DateParse;
            $tpl->defineDynamicBlock('row');
            $key = $this->get_var('key');

            $sql = "SELECT * FROM cssd_mst_jenis WHERE 1 = 1 $addSQL ORDER BY nama_jenis";
            $rs = $base->dbQuery($sql);

            if ($rs->EOF)
                $tpl->assign('row', '<tr><td align="center" colspan="4">Data Tidak Ditemukan</td></tr>');

            $no = 1;
            while (!$rs->EOF) {
                $tpl->assignDynamic('row', array(
                    'VNO'           => $no++,
                    'VCMJID'        => $rs->fields['cmjid'],
                    'VNAMA_JENIS'   => $rs->fields['nama_jenis'],
                    'VSTATUS'       => $rs->fields['is_aktif'] == 't' ? 'Aktif' : 'Tidak Aktif',
                ));

                $tpl->parseConcatDynamic('row');
                $rs->MoveNext();
            }

            $tpl->assign(array(
                'TITLE'         => $base->getlang('Setup Jenis'),
                'KEY'           => $base->getlang('Keyword'),
                'VKEY'          => $key,
                'ADD'           => $base->getlang('Tambah Jenis'),
                'NAMA_JENIS'    => $base->getlang('Nama Jenis'),
                'STATUS'        => $base->getlang('Status'),
                'SID'           => MYSID,
            ));


            $this->tpl = $tpl;
        } /*}}}*/

        function sub_setup_jenis_add ($base) /*{{{*/
        {
            #if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

            $tpl = $base->_get_tpl('setup_jenis_add.html');

            $cmjid = $this->get_var('cmjid', 0);
            $act = $this->get_var('act');

            if ($act == 'yes') {
                $base->db->BeginTrans();

                $record = array();
                $record['nama_jenis'] = $this->get_var('nama_jenis');
                $record['is_aktif'] = $this->get_var('is_aktif');

                if ($cmjid <> 0) {
                    $record['modify_id'] = $_SESSION['userdata']->pid;
                    $record['modify_time'] = 'NOW()';

                    $sql = "SELECT * FROM cssd_mst_jenis WHERE cmjid = ".$cmjid;
                    $rs = $base->dbQuery($sql);
                    $newsql = $base->db->GetUpdateSQL($rs, $record);
                    $ok = $base->dbQuery($newsql);
                } else {
                    $record['create_id'] = $record['modify_id'] = $_SESSION['userdata']->pid;

                    $sql = "SELECT * FROM cssd_mst_jenis WHERE 1 = 2";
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

            $sql = "SELECT * FROM cssd_mst_jenis WHERE cmjid = ".$cmjid;
            $rs = $base->dbQuery($sql);

            if (!$rs->EOF) {
                $nama_jenis = $rs->fields['nama_jenis'];
                $status = $rs->fields['is_aktif'];
            } else {
                $nama_jenis = "";
                $status = "t";
            }

            $tpl->assign(array(
                'TITLE'         => $base->getLang('Tambah Setup Jenis'),
                'VCMJID'        => $cmjid,
                'NAMA_JENIS'    => $base->getLang('Nama Jenis'),
                'VNAMA_JENIS'   => $nama_jenis,
                'STATUS'        => $base->getLang('Status'),
                'CHK_AKTIF'     => $status == 't' ? 'checked="checked"' : '',
                'CHK_NON_AKTIF' => $status != 't' ? 'checked="checked"' : '',
                'SAVE'          => $base->getLang('Simpan'),
                'CLOSE'         => $base->getLang('Tutup'),
                'SID'           => MYSID,
            ));

            $this->tpl = $tpl;
        } /*}}}*/

        function sub_pemakaian_sterilisasi_mesin_geting ($base) /*{{{*/
        {
            #if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

            $tpl = $base->_get_tpl("pemakaian_sterilisasi_mesin_geting.html");

            $dp  = New DateParse;
            $tpl->defineDynamicBlock('row');
            $tgl1 = $this->get_var('tgl1', date('d-m-Y'));
            $tgl2 = $this->get_var('tgl2', date('d-m-Y'));

            $sql = "SELECT a.cusmg, a.tanggal, a.cmjid, b.nama_jenis, a.volume, a.unit, c.otoritas_d,
                        a.waktu_tempuh, a.keterangan
                    FROM cssd_use_sterilisasi_mesin_geting a
                    LEFT JOIN cssd_mst_jenis b ON a.cmjid = b.cmjid
                    LEFT JOIN mst_otoritas_d c ON a.unit = c.kode_otoritas_d
                    WHERE DATE(a.tanggal) BETWEEN '$tgl1' AND '$tgl2'
                    ORDER BY a.tanggal DESC";
            $rs = $base->dbQuery($sql);

            if ($rs->EOF)
                $tpl->assign('row', '<tr><td align="center" colspan="8">Data Tidak Ditemukan</td></tr>');

            $no = 1;
            while (!$rs->EOF) {
                $tpl->assignDynamic('row', array(
                    'VNO'       => $no++,
                    'VCUSMG'    => $rs->fields['cusmg'],
                    'VDAY_TGL'  => $dp->dbtstamp2stringina($rs->fields['tanggal']).' '.date('H:i:s', strtotime($rs->fields['tanggal'])),
                    'VJENIS'    => $rs->fields['nama_jenis'],
                    'VVOL'      => $rs->fields['volume'],
                    'VUNIT'     => $rs->fields['otoritas_d'],
                    'VWKT_TMP'  => $rs->fields['waktu_tempuh'],
                    'VKET'      => $rs->fields['keterangan'],
                ));

                $tpl->parseConcatDynamic('row');
                $rs->MoveNext();
            }

            $tpl->assign(array(
                'TITLE'     => $base->getlang('Pemakaian Sterilisasi Mesin Geting'),
                'PERIODE'   => $base->getlang('Periode'),
                'VTGL1'     => $tgl1,
                'VTGL2'     => $tgl2,
                'ADD'       => $base->getlang('Tambah'),
                'DAY_TGL'   => $base->getlang('Hari / Tgl / Jam'),
                'JENIS'     => $base->getlang('Jenis'),
                'VOL'       => $base->getlang('Volume'),
                'UNIT'      => $base->getlang('Unit'),
                'WKT_TMP'   => $base->getlang('Waktu Tempuh'),
                'KET'       => $base->getlang('Keterangan'),
                'SID'       => MYSID,
            ));


            $this->tpl = $tpl;
        } /*}}}*/

        function sub_pemakaian_sterilisasi_mesin_geting_add ($base) /*{{{*/
        {
            #if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

            $tpl = $base->_get_tpl('pemakaian_sterilisasi_mesin_geting_add.html');

            $dp = New Dateparse;
            $cusmg = $this->get_var('cusmg');
            $tgl = $this->get_var('tgl', date('d-m-Y'));
            $rhour = $this->get_var('rhour', date('H'));
            $rminute = $this->get_var('rminute', date('i'));
            $rsecond = $this->get_var('rsecond', date('s'));
            $act = $this->get_var('act');

            if ($act == 'yes') {
                $base->db->BeginTrans();

                $record = array();
                $record['tanggal'] = $this->get_var('tgl').' '.$this->get_var('rhour').':'.$this->get_var('rminute').':'.$this->get_var('rsecond');
                $record['cmjid'] = $this->get_var('cmjid');
                $record['volume'] = $this->get_var('volume');
                $record['unit'] = $this->get_var('unit');
                $record['waktu_tempuh'] = $this->get_var('waktu_tempuh');
                $record['keterangan'] = $this->get_var('keterangan');

                if ($cusmg <> 0) {
                    $record['modify_id'] = $_SESSION['userdata']->pid;
                    $record['modify_time'] = 'NOW()';

                    $sql = "SELECT * FROM cssd_use_sterilisasi_mesin_geting WHERE cusmg = ".$cusmg;
                    $rs = $base->dbQuery($sql);
                    $newsql = $base->db->GetUpdateSQL($rs, $record);
                    $ok = $base->dbQuery($newsql);
                } else {
                    $record['create_id'] = $record['modify_id'] = $_SESSION['userdata']->pid;

                    $sql = "SELECT * FROM cssd_use_sterilisasi_mesin_geting WHERE 1 = 2";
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

            $sql = "SELECT a.cusmg, a.tanggal, a.cmjid, b.nama_jenis, a.volume, a.unit, c.otoritas_d,
                        a.waktu_tempuh, a.keterangan
                    FROM cssd_use_sterilisasi_mesin_geting a
                    LEFT JOIN cssd_mst_jenis b ON a.cmjid = b.cmjid
                    LEFT JOIN mst_otoritas_d c ON a.unit = c.kode_otoritas_d
                    WHERE a.cusmg = ".$cusmg;
            $rs = $base->dbQuery($sql);

            if (!$rs->EOF) {
                $tgl = date('d-m-Y', strtotime($rs->fields['tanggal']));
                $rhour = date('H', strtotime($rs->fields['tanggal']));
                $rminute = date('i', strtotime($rs->fields['tanggal']));
                $rsecond = date('s', strtotime($rs->fields['tanggal']));
                $cmjid = $rs->fields['cmjid'];
                $volume = $rs->fields['volume'];
                $unit = $rs->fields['unit'];
                $waktu_tempuh = $rs->fields['waktu_tempuh'];
                $keterangan = $rs->fields['keterangan'];
            }

            $sqlj = "SELECT nama_jenis, cmjid FROM cssd_mst_jenis WHERE is_aktif = 't' ORDER BY nama_jenis";
            $rsj = $base->dbQuery($sqlj);

            $sqlu = "SELECT otoritas_d, kode_otoritas_d  FROM mst_otoritas_d  WHERE is_show = 't' ORDER BY otoritas_d";
            $rsu = $base->dbQuery($sqlu);

            $tpl->assign(array(
                'VCUSMG'    => $cusmg,
                'TITLE'     => $base->getLang('Tambah Pemakaian Sterilisasi Mesin Geting'),
                'TGL'       => $base->getLang('Tanggal'),
                'VTGL'      => $tgl,
                'CBHOUR'    => '<select name="rhour" id="rhour">'.$dp->get_combo_option_hour($rhour)."</select>",
                'CBMINUTE'  => '<select name="rminute" id="rminute">'.$dp->get_combo_option_minute($rminute)."</select>",
                'CBSECOND'  => '<select name="rsecond" id="rsecond">'.$dp->get_combo_option_minute($rsecond)."</select>",
                'JENIS'     => $base->getLang('Nama Jenis'),
                'CBJENIS'   => $rsj->getMenu2('cmjid', $cmjid, true, false, 0, 'class="textbox" id="cmjid"'),
                'VOL'       => $base->getLang('Volume'),
                'VVOL'      => $volume,
                'UNIT'      => $base->getLang('Unit'),
                'CBUNIT'    => $rsu->getMenu2('unit', $unit, true, false, 0, 'class="textbox" id="unit"'),
                'WKTU'      => $base->getLang('Waktu Tempuh'),
                'VWKTU'     => $waktu_tempuh,
                'KET'       => $base->getLang('Keterangan'),
                'VKET'      => $keterangan,
                'SAVE'      => $base->getLang('Simpan'),
                'CLOSE'     => $base->getLang('Tutup'),
                'SID'       => MYSID,
            ));

            $this->tpl = $tpl;
        } /*}}}*/

        function sub_laporan_pemakaian_sterilisasi_mesin_geting ($base) /*{{{*/
        {
            #if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

            $tpl = $base->_get_tpl("laporan_pemakaian_sterilisasi_mesin_geting.html");

            $is_excel = $this->get_var('is_excel');
            $is_print = $this->get_var('is_print');
            if ($is_excel == 'yes') {
                header('content-type: application/vnd.ms-excel');
                header('Content-Disposition: attachment; filename=laporan_pemakaian_sterilisasi_mesin_geting.xls');
                $tpl = $base->_get_tpl('laporan_pemakaian_sterilisasi_mesin_geting_prn.html');

                // CSS. dadan 2006-08-31
                $filename   = $base->kcfg['basedir']."/images/style.css";
                $fd         = fopen ($filename, "r");
                $css        = fread ($fd, filesize ($filename));
                fclose ($fd);
                $tpl->assign('STYLE.CSS', $css);

                $tpl->defineDynamicBlock('XLSHIDE');
                $tpl->assign('XLSHIDE', '');
            } elseif ($is_print == 'yes')
                $tpl = $base->_get_tpl('laporan_pemakaian_sterilisasi_mesin_geting_prn.html');

            $dp  = New DateParse;
            $tpl->defineDynamicBlock('row');
            $tgl1 = $this->get_var('tgl1', date('d-m-Y'));
            $tgl2 = $this->get_var('tgl2', date('d-m-Y'));

            $sql = "SELECT a.cusmg, a.tanggal, a.cmjid, b.nama_jenis, a.volume, a.unit, c.otoritas_d,
                        a.waktu_tempuh, a.keterangan
                    FROM cssd_use_sterilisasi_mesin_geting a
                    LEFT JOIN cssd_mst_jenis b ON a.cmjid = b.cmjid
                    LEFT JOIN mst_otoritas_d c ON a.unit = c.kode_otoritas_d
                    WHERE DATE(a.tanggal) BETWEEN '$tgl1' AND '$tgl2'
                    ORDER BY a.tanggal DESC";
            $rs = $base->dbQuery($sql);

            if ($rs->EOF)
                $tpl->assign('row', '<tr><td align="center" colspan="7">Data Tidak Ditemukan</td></tr>');

            $no = 1;
            $tr_tgl = '';
            while (!$rs->EOF) {
                $tgl = $rs->fields['tanggal'];

                if ($tr_tgl != $tgl) {
                    $tr_tgl = '<tr>
                                    <td align="center">&nbsp;</td>
                                    <td align="center">'.$dp->dbtstamp2stringina($tgl).'</td>
                                    <td>&nbsp;</td>
                                    <td align="center">&nbsp;</td>
                                    <td align="center">&nbsp;</td>
                                    <td align="center">&nbsp;</td>
                                    <td>&nbsp;</td>
                                </tr>';
                } else {
                    $tr_tgl = '';
                }

                $tpl->assignDynamic('row', array(
                    'TR_TGL'    => $tr_tgl,
                    'VNO'       => $no++,
                    'VCUSMG'    => $rs->fields['cusmg'],
                    'VDAY_TGL'  => date('H:i:s', strtotime($rs->fields['tanggal'])),
                    'VJENIS'    => $rs->fields['nama_jenis'],
                    'VVOL'      => $rs->fields['volume'],
                    'VUNIT'     => $rs->fields['otoritas_d'],
                    'VWKT_TMP'  => $rs->fields['waktu_tempuh'],
                    'VKET'      => $rs->fields['keterangan'],
                ));

                $tr_tgl = $tgl;

                $tpl->parseConcatDynamic('row');
                $rs->MoveNext();
            }

            $this->_infors($base, $tpl);
            $tpl->assign(array(
                'TITLE'     => $base->getlang('Laporan Pemakaian Sterilisasi Mesin Geting'),
                'PERIODE'   => $base->getlang('Periode'),
                'VTGL1'     => $tgl1,
                'VTG1'      => $dp->dbtstamp2stringina(date('Y-m-d', strtotime($tgl1))),
                'VTGL2'     => $tgl2,
                'VTG2'      => $dp->dbtstamp2stringina(date('Y-m-d', strtotime($tgl2))),
                'ADD'       => $base->getlang('Tambah'),
                'DAY_TGL'   => $base->getlang('Hari / Tgl / Jam'),
                'JENIS'     => $base->getlang('Jenis'),
                'VOL'       => $base->getlang('Volume (Kg)'),
                'UNIT'      => $base->getlang('Asal'),
                'WKT_TMP'   => $base->getlang('Waktu Tempuh'),
                'KET'       => $base->getlang('Keterangan'),
                'SID'       => MYSID,
            ));


            $this->tpl = $tpl;
        } /*}}}*/
    }
?>
