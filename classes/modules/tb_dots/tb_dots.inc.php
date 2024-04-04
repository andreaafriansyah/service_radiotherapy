<?php
    /**
        * @author Rahmat <rahmat.hidayat@terakorp.com> [mon Apr 17 10:18:10 WIB 2017]
    */

    loadClass('navbar.teranavbar');
    loadClass('dateparse');

    class tb_dots extends modules
    {
        var $tpl     = "";
        var $modname = "Mutu";
        var $errmsg  = "";

        //parameter 'base' is a caller class that extends base class
        function tb_dots (&$base, $submenu = "") /*{{{*/
        {
            if (!defined("BASE_LOADED")) die("tb_dots: base class not loaded");

            //run parent's constructor
            $this->Modules();

            if (method_exists($this, "sub_$submenu")) {
                $func = "sub_$submenu";
                $this->$func($base);
            } else
                htmldie("tb_dots: no submenu '$submenu' function");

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
            $tpl->assign('IMG', $base->getLang('Poli TB DOTS'));
            $this->info_rs($base,$tpl);

            $this->tpl =& $tpl;
        } /*}}}*/

        function sub_tb_dots_menu ($base) /*{{{*/
        {
            $tpl = $base->_get_tpl("top_menu.html");
            $tpl->defineDynamicBlock('lst');

            $menus = array(
                $base->getLang('DAFTAR PASIEN POLI TB VCT') => array('daftar_tunggu_pasien_igd.png','?mod=tb_dots_wait&' . MYSID),
            );

            $mod = $this->get_var('mod');
            $this->set_topmenu($menus, $tpl);

            $this->tpl =& $tpl;
        } /*}}}*/

        /*
        * fungsi sub_tb_dots_view_wait
        * author rahmat.hidayat@terakorp.com
        */
        function sub_tb_dots_view_wait ($base) /*{{{*/
        {
            #if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

            $tpl = $base->_get_tpl("tb_dots_wait_list.html");

            $dp  = New DateParse;
            $tpl->defineDynamicBlock('row');

            $nama = trim($this->get_var('srcnama', ''));
            $pid = trim($this->get_var('srcrm', ''));
            $start  = $this->get_var('tgl1', date('d-m-Y'));
            $end    = $this->get_var('tgl2', date('d-m-Y'));
            $pid2  = preg_replace("/\D/", "", $pid); // hilangkan semua karakter, yg di ambil cuma 0-9

            if ($pid2 > 2147483647)
                die('<script language="javascript">
                        alert(\''.$base->getLang('Masukkan No. RM dengan benar !').'\');
                        window.location.replace(\'?mod=tb_dots_wait&'.MYSID.'\');
                    </script>');

            $tpl->assign(array(
                'MSG'       => $base->getLang("Daftar Tunggu Pasien Poli TB DOTS"),
                'NORED'     => $base->getLang('No. Rekam Medis'),
                'NOREG'     => $base->getLang('No. Kunjungan'),
                'NOPGL'     => $base->getLang('No. Panggil'),
                'PNAME'     => $base->getLang('Nama Pasien'),
                'DOCTOR'    => $base->getLang('Dokter Pemeriksa'),
                'PJADWAL'   => $base->getLang('Jadwal'),
                'PTIME'     => $base->getLang('Waktu pertemuan'),
                'CARI'      => $base->getLang('Cari'),
                'FUNGSI'    => $base->getLang('Fungsi'),
                'VACT'      => '?mod=tb_dots_wait',
                'Periode'   => $base->getLang('Periode'),
                'Nama'      => $base->getLang('Nama'),
                'RM'        => $base->getLang('No RM'),
                's/d'       => $base->getLang('s/d'),
                'srcnama'   => $nama,
                'srcrm'     => $pid,
                'tgl1'      => $start,
                'tgl2'      => $end,
                'MYSUB'     => $base->getlang('Registrasi pasien sebelum hari ini'),
                'SID'       => MYSID,
            ));

            if ($nama)
                $addSQL = " AND LOWER(c.name_real) LIKE LOWER('%$nama%')";

            if ($pid)
                $addSQL = " AND a.pid = ".$pid2;

            $sql = "SELECT c.name_real, c.name_marga, a.pid, b.name_short, b.did, TO_CHAR(a.reg_date, 'DD Mon YYYY HH24:MI:SS') AS reg_date,
                        b.name_formal, c.sex, a.regpid, a.status AS nopanggil, get_doctor_name(a.doctor_id) AS nama_dokter,
                        (SELECT e.start_hour || '.00 - ' || e.end_hour || '.00'
                        FROM doctor_schedule e
                        WHERE e.pid = a.doctor_id
                            AND DATE_PART('DOW', a.reg_date) = e.weekday
                            AND DATE_PART('HOUR', a.reg_date) >= e.start_hour
                            AND DATE_PART('HOUR', a.reg_date) <= e.end_hour
                        LIMIT 1) AS jadwal, (CAST(CAST(a.reg_date AS TEXT) AS DATE) = CURRENT_DATE) AS wkt
                    FROM person c, regpatient a, department b
                    WHERE a.current_dept_nr = b.did AND a.pid = c.pid AND b.dept_code IN ('TBVCT')
                        AND a.is_discharged = 'f' AND  a.is_in_dept != 't'
                        AND date(a.reg_date) BETWEEN '$start' AND '$end'
                    ORDER BY a.reg_date DESC";

            if (!empty($this->P))
                $arr = $this->P;
            elseif (!empty($this->Q))
                $arr = $this->Q;

            foreach ($arr as $k => $v) {
                if ($k != 'row' && $k != 'mod')
                    $add_link .= "&".$k."=".$v;
            }

            $link .= $add_link;
            global $QUERY_STRING;
            $QUERY_STRING = $link;

            $p = new TeraNavbar($base, 'row');
            $maxnum = 20;
            $rs = $p->Execute($sql, $maxnum, $maxnum);
            $l = "";
            $links = $p->getlinks("all", "on");

            for ($y = 0; $y < count($links); $y++)
                $l .= $links[$y] . "&nbsp;&nbsp;";

            $tpl->assign('PREVNEXT', $l);

            $no = 1 + $arr['row'] * $maxnum;
            if ($rs->EOF)
                $tpl ->assign("row", "<tr><td colspan='6'>tidak ada data</td></tr>");
            else {
                while (!$rs->EOF) {
                    $nopanggil = intval($rs->fields['nopanggil']);
                    if ($nopanggil == 0)
                        $nopanggil = 1;

                    $tpl->assignDynamic('row', array(
                        'VBG'     => ($rs->fields['wkt'] == 'f') ? '#cccccc' : '#f5f5f5',
                        'NAME'    => $rs->fields['name_real'].' , '.$rs->fields['name_marga'],
                        'SEX'     => $base->getLang($this->get_sex($rs->fields['sex'])),
                        'SEXIMG'  => $this->get_sex_image($rs->fields['sex']),
                        'NUM'     => $i,
                        'PID'     => $rs->fields['pid'],
                        'REGPID'  => $rs->fields['regpid'],
                        'NDOCTOR' => $rs->fields['nama_dokter'],
                        'VJADWAL' => $rs->fields['jadwal'],
                        'NOP'     => $nopanggil,
                        'SELECT'  => $base->getLang("Sudah Periksa"),
                        'SELESAI' => $base->getLang("Pasien Sudah Selesai"),
                        'REGID'   => $this->get_medical_record_id($rs->fields['pid']),
                        'NOKUNJ'  => $this->get_admit_id($rs->fields['regpid']),
                        'TIME'    => $rs->fields['reg_date'],
                    ));

                    $no++;

                    $tpl->parseConcatDynamic('row');
                    $rs->MoveNext();
                }
            }

            $this->tpl = $tpl;
        }/*}}}*/

        function sub_tb_dots_notes ($base) /*{{{*/
        {
            $tpl = $base->_get_tpl('tb_dots_notes.html');

            $d = New DateParse;
            $regpid = $this->get_var('regpid');
            $pid = $this->get_var('pid');

            $sql = "SELECT a.reg_reason, a.emg_type, a.reg_status, a.treatment_notes_igd, b.pid, b.name_real, a.reg_date, a.js_kematian,
                        a.illnes_category, a.reg_type, a.regpid, a.a_counter, a.v_counter, a.no_reg, reg_status, dead_time,
                        (SELECT c.name_real FROM person c WHERE c.pid = a.doctor_id) AS dokter, a.keadaan_keluar, a.is_discharged, a.discharge_by,
                        a.reg_status_tb_dots, a.keadaan_keluar_tb_dots, a.js_kematian_tb_dots, a.treatment_notes_tb_dots, a.tb_hiv
                    FROM regpatient a
                    JOIN person b ON b.pid = a.pid
                    WHERE regpid = ".$regpid;
            $rs = $base->dbQuery($sql);

            $tipe_2 = $this->get_admit_type_name($base, $rs->fields['regpid']);
            if ($tipe_2 == 'Rawat Jalan')
                $nilai_2 = 'V'.$rs->fields['v_counter'];
            else
            {
                if ($tipe_2 == 'MCU')
                    $nilai_2 = 'V'.$rs->fields['v_counter'];
                else
                    $nilai_2 = 'A'.$rs->fields['a_counter'];
            }

            switch ($rs->fields['reg_status_tb_dots'])
            {
                case 'inpatient':
                    $sel_ip = 'selected';
                    break;
                case 'refusal':
                    $sel_refusal = 'selected';
                    $show_dead = 'none';
                    $show_dead1 = 'none';
                    break;
                case 'rujuk':
                    $sel_rujuk = 'selected';
                    $show_dead = 'none';
                    $show_dead1 = 'none';
                    break;
                case 'doa':
                    $sel_doa = 'selected';
                    $show_dead = 'none';
                    $show_dead1 = 'none';
                    break;
                case 'dead':
                    $sel_dead = 'selected';
                    $show_dead = 'none';
                    $show_dead1 = 'none';
                    break;
                case 'normal':
                    $sel_normal = 'selected';
                    $show_dead = 'none';
                    $show_dead1 = 'none';
                    break;
                default:
                    $sel_blank = 'selected';
                    $show_dead = 'none';
                    $show_dead1 = 'none';
                    break;
            }

            if ($rs->fields['keadaan_keluar_tb_dots'] == 4)
                $sel24 = 'checked';
            elseif($rs->fields['keadaan_keluar_tb_dots'] == 5)
                $sel72 = 'checked';
            else
                $sel24 = $sel72 = '';

            if ($rs->fields['js_kematian_tb_dots'] == 'dnr')
                $dnr = 'checked';
            elseif($rs->fields['js_kematian_tb_dots'] == 'doa')
                $doa = 'checked';
            else
                $dnr = $doa = '';

            $tpl->assign(array(
                'NAME'              => $base->getLang('Name'),
                'VNAME'             => $rs->fields['name_real'].' ( '.$this->get_medical_record_id($rs->fields['pid']).' )',
                'DOC'               => $base->getLang('Dokter'),
                'VDOC'              => $rs->fields['dokter'],
                'No. Reg'           => $base->getLang('No. Reg'),
                'VREG'              => $rs->fields['no_reg'].' ( '.$nilai_2.' )',
                'VREG_DATE'         => $d->dbtstamp2stringlong($rs->fields['reg_date']),
                'VEMERGENCY_TYPE'   => $emg_type,
                'VILLNES_CATEGORY'  => $illnes_category,
                'VTREAT'            => $rs->fields['treatment_notes_tb_dots'],
                'Catatan IGD'       => $base->getLang('Catatan IGD'),
                'REG_REASON'        => $base->getLang('Jenis Kasus'),
                'EMERGENCY_TYPE'    => $base->getLang('Tipe Emergensi'),
                'Tindakan'          => $base->getLang('Tindakan'),
                'regpid'            => $regpid,
                'pid'               => $pid,
                'SAVE'              => $base->getLang('Simpan'),
                'CLOSE'             => $base->getLang('Tutup'),
                'DISCHARGE_REASON'  => $base->getLang('Alasan Keluar'),
                'PULANG'            => $base->getLang('anjuran dokter (blh pulang)'),
                'TOLAK_RAWAT'       => $base->getLang('Tolak Rawat'),
                'DIRUJUK'           => $base->getLang('Dirujuk'),
                'MENINGGAL'         => $base->getLang('Meninggal'),
                'Kurang dari'       => $base->getLang('Kurang Dari'),
                'Lebih dari'        => $base->getLang('Lebih Dari'),
                'Jam'               => $base->getLang('jam '),
                'REG DATE'          => $base->getLang('Tgl Reg'),
                'DEAD_TIME'         => $base->getLang('Waktu Meninggal'),
                'RAWAT_INAP'        => $base->getLang('Rawat Inap'),
                'sel24'             => $sel24,
                'sel72'             => $sel72,
                'dnr'               => $dnr,
                'doa'               => $doa,
                'sel_normal'        => $rs->fields['reg_status_tb_dots'] == 'sembuh' ? 'selected' : '',
                'sel_lengkap'       => $rs->fields['reg_status_tb_dots'] == 'lengkap' ? 'selected' : '',
                'sel_gagal'         => $rs->fields['reg_status_tb_dots'] == 'gagal' ? 'selected' : '',
                'sel_default'       => $rs->fields['reg_status_tb_dots'] == 'default' ? 'selected' : '',
                'sel_pindah'        => $rs->fields['reg_status_tb_dots'] == 'pindah' ? 'selected' : '',
                'sel_dead'          => $rs->fields['reg_status_tb_dots'] == 'dead' ? 'selected' : '',
                'VSHOW_DEAD'        => $show_dead,
                'VSHOW_DEAD1'       => $show_dead1,
                'is_discharged'     => $is_discharged,
                'discharge_date'    => $exit_date,
                'discharge_by'      => $discharge_by,
                'tb_hiv_t'          => $rs->fields['tb_hiv'] == 't' ? 'checked' : '',
                'tb_hiv_f'          => $rs->fields['tb_hiv'] != 't' ? 'checked' : '',
            ));

            $this->tpl = $tpl;
        } /*}}}*/

        function sub_tb_dots_notes_act ($base) /*{{{*/
        {
            #if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

            $base->db->BeginTrans();

            $regpid = $this->get_var('regpid');
            $pid = $this->get_var('pid');

            $addSQL = "";
            if ($this->P['reg_status_tb_dots'] == '')
                $this->P['is_discharged'] = 'f';
            else {
                $addSQL = "discharge_by = '".$_SESSION['userdata']->pid."',
                            discharge_date = 'NOW()',
                            is_discharged = 't',";

                if ($this->P['reg_status_tb_dots'] == 'dead')
                    $addSQL .= "dead_time = 'NOW()',";
            }

            $sql = "UPDATE regpatient
                    SET reg_status_tb_dots = '".$this->P['reg_status_tb_dots']."',
                        reg_status = '".$this->P['reg_status_tb_dots']."',
                        keadaan_keluar_tb_dots = '".$this->P['keadaan_keluar_tb_dots']."',
                        keadaan_keluar = '".$this->P['keadaan_keluar_tb_dots']."',
                        js_kematian_tb_dots = '".$this->P['js_kematian_tb_dots']."',
                        js_kematian = '".$this->P['js_kematian_tb_dots']."',
                        treatment_notes_tb_dots = '".$this->P['treatment_notes_tb_dots']."',
                        tb_hiv = '".$this->P['tb_hiv']."',
                        $addSQL
                        modify_id = ".$_SESSION['userdata']->pid.",
                        modify_time = 'NOW()'
                    WHERE regpid = ".$regpid;
            $ok = $base->dbQuery($sql);

            if ($base->db->debug) {
                $base->db->RollbackTrans();
                die("DEBUG");
            }

            if ($ok) {
                $base->db->CommitTrans();
                die('<script language="javascript">
                        window.opener.location.reload();
                        window.close();
                    </script>');
            } else {
                $base->db->RollbackTrans();
                die('<script language="javascript">
                        alert(\''.$base->getLang('Error Insert').'\');
                        window.location.replace(\'?mod=tb_dots_popup&cmd=tb_dots_notes&pid='.$pid.'&regpid='.$regpid.'&'.MYSID.'\');
                    </script>');
            }
        } /*}}}*/
    }
?>
