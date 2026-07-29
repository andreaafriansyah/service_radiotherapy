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
		    $base->getlang('Survelan')   => array('report.png', array(
                    	$base->getLang('SURVELAN HAIs RAWAT JALAN') => '?mod=mutu&cmd=mutu_list_ppi_sido&'.MYSID,
                    	$base->getLang('SURVELANS HAIs RAWAT INAP')                => '?mod=mutu&cmd=mutu_list_ppi_sh&'.MYSID,
                    	$base->getLang('SENSUS HARIAN RUANGAN RAWAT INAP')              => '?mod=mutu&cmd=mutu_list_ppi_sh_inap&'.MYSID,
                    	$base->getLang('SENSUS HARIAN RUANGAN RAWAT INAP (SETUP)')      => '?mod=mutu&cmd=mutu_list_ppi_sh_inap_setup&'.MYSID,
                    	$base->getLang('SURVELAN HAIs OK')     => '?mod=mutu&cmd=mutu_list_ppi_form_sh_ido&'.MYSID,
                        $base->getLang('GRAFIK SURVELANS HAIs RAWAT INAP')                => '?mod=mutu&cmd=mutu_chart_ppi_sh&'.MYSID,    
		    )),
		    $base->getlang('Laporan')   => array('report.png', array(
			$base->getLang('LAPORAN HASIL SURVELANS')                      => '?mod=mutu&cmd=mutu_laporan_hasil_surveilans&'.MYSID,
                    $base->getLang('REKAPAN SENSUS HARIAN')                           => '?mod=mutu&cmd=mutu_rekapan_mutu_ranap&'.MYSID,
            $base->getLang('LAPORAN HASIL KULTUR PASIEN')                      => '?mod=mutu&cmd=lap_lab&'.MYSID,
            $base->getLang('LAPORAN PENCEGAHAN PNEUMONIA')                      => '?mod=mutu&cmd=lap_pneu&'.MYSID,
            $base->getLang('LAPORAN PENCEGAHAN INFEKSI ALIRAN DARAH PRIMER')                      => '?mod=mutu&cmd=lap_infeksi&'.MYSID,
            $base->getLang('LAPORAN PENCEGAHAN INFEKSI DAERAH OPERASI (IDO)')                      => '?mod=mutu&cmd=lap_ido&'.MYSID,
            $base->getLang('LAPORAN PENCEGAHAN INFEKSI SALURAN KEMIH AKIBAT PEMASANGAN KATETER (ISK)')                      => '?mod=mutu&cmd=lap_isk&'.MYSID,
            $base->getLang('LAPORAN KEPATUHAN CUCI TANGAN')                      => '?mod=mutu&cmd=lap_cuci_tangan&'.MYSID,	
		    )),
                    
                )),

                #$base->getLang('SKP')       => array('report.png', '?mod=mutu_list_skp&'.MYSID),
                #$base->getLang('IKP')               => array('report.png', '?mod=mutu_list_ikp&'.MYSID),

                $base->getlang('IKP')   => array('risk.png', array(
                    $base->getLang('Laporan Insiden')            => '?mod=mutu&cmd=lap_insiden&'.MYSID,
                    $base->getLang('Laporan Investigasi')            => '?mod=mutu&cmd=mutu_list_ikp_new&'.MYSID,

                    $base->getlang('Rekap Insiden Keselamatan Pasien')   => array('report.png', array(
                        $base->getLang('Insiden')   => '?mod=mutu&cmd=mutu_rekap_ikp&var=insiden&'.MYSID,
                        $base->getLang('Band')      => '?mod=mutu&cmd=mutu_rekap_ikp&var=band&'.MYSID,
                    )),
               // $base->getLang('Laporan Investigasi Baru RS Royal Progress')            => '?mod=mutu&cmd=lap_investigasi&'.MYSID,
                )),

                $base->getlang('Kecelakaan Kerja')   => array('risk.png', array(
        
                    $base->getLang('Kecelakaan Kerja')            => '?mod=mutu&cmd=mutu_list_kecelakaan_kerja&'.MYSID,
                    $base->getLang('Report Kecelakaan Kerja')            => '?mod=mutu&cmd=report_mutu_list_kecelakaan_kerja&'.MYSID,
                    $base->getLang('Report Insiden Kecelakaan')            => '?mod=mutu&cmd=report_insiden_kecelakaan&'.MYSID,
               //     $base->getLang('Tabel Assesment Resiko')            => '?mod=mutu&cmd=mutu_list_ikp_new&kecelakaan=t&'.MYSID,

                //    $base->getlang('Rekap Insiden Kecelakaan Pasien')   => array('report.png', array(
                //        $base->getLang('Insiden')   => '?mod=mutu&cmd=mutu_rekap_ikp&var=insiden&&kecelakaan=t&'.MYSID,
                        // $base->getLang('Band')      => '?mod=mutu&cmd=mutu_rekap_ikp&var=band&&kecelakaan=t&'.MYSID,
               //     )),
                )),

                $base->getlang('Mutu')    => array('indicator.png', array(
                    $base->getLang('Daftar Master Indikator')           => '?mod=mutu&cmd=mutu_list_indikator&'.MYSID,
                    $base->getLang('Laporan Rekapan Sensus Harian') => '?mod=mutu&cmd=mutu_laporan_rekapan_sensus_harian&'.MYSID,
                 //   $base->getLang('Setup Indikator Mutu')          => '?mod=mutu&cmd=mutu_setup_indikator&'.MYSID,
                )),

                $base->getlang('Angka Kepuasan Pasien')    => array('laporan.png', array(
                    $base->getLang('List Angka Kepuasan Pasien')           => '?mod=mutu&cmd=mutu_list_angket&'.MYSID,
                    $base->getLang('Laporan Rekapan Angka Kepuasan Pasien') => '?mod=mutu&cmd=mutu_list_angket&rekap=t&'.MYSID,
                    // $base->getLang('Setup Angka Kepuasan Pasien')          => '?mod=mutu&cmd=mutu_setup_angket&'.MYSID,
                )),

        $base->getlang('Setup')   => array('setup.png', array(
            $base->getlang('IKP')   => array('report.png', array(
                    $base->getLang('List Insiden')            => '?mod=mutu&cmd=list_insiden&'.MYSID,   
                    $base->getLang('List IKP')            => '?mod=mutu&cmd=list_ikp&'.MYSID,       
                    $base->getLang('List Kontributor dan Komponen')            => '?mod=mutu&cmd=list_kontributor&'.MYSID,       
                    $base->getLang('List Grading Resiko Kejadian')            => '?mod=mutu&cmd=list_grading&'.MYSID,      
                )),
                  
                $base->getLang('Jenis Kejadian Kecelakaan')            => '?mod=mutu&cmd=list_insiden&kecelakaan=t&'.MYSID,

                $base->getlang('UNIT IKP dan K3')   => array('report.png', array(
                    $base->getLang('List Unit')            => '?mod=mutu&cmd=list_unit&'.MYSID,
                    $base->getLang('List Kepala Unit')            => '?mod=mutu&cmd=list_kepala_unit&'.MYSID,        
                )),

                $base->getlang('MUTU')   => array('report.png', array(
                    $base->getLang('List Struktur Unit Mutu')            => '?mod=mutu&cmd=unit_mutu&'.MYSID,       
                    $base->getLang('List Header Indikator')            => '?mod=mutu&cmd=list_indikator&'.MYSID,
                    $base->getLang('Setup Indikator Mutu')          => '?mod=mutu&cmd=mutu_setup_indikator&'.MYSID,
                )),                  
                    )),

                #$base->getLang('KMKP')      => array('report.png', '?mod=mutu_list_kmkp&'.MYSID),
            );

            $mod = $this->get_var('mod');
            $this->set_topmenu($menus, $tpl);

            $this->tpl =& $tpl;
        } /*}}}*/

    function sub_mutu_act_list_unit_kecelakaan_add($base){

            //$base->db->debug = true;
            $act = $this->get_var('action');

            $base->db->BeginTrans();

            $record = array();
            $mmukid = $this->get_var('mmukid');

            if ($act == 'edit') {
                $record['mmukhid'] = $this->get_var('mmukhid');
                $record['name'] = $this->get_var('name');
                $record['modify_id'] = $this->S['userdata']->pid;
                $record['modify_time'] = 'NOW()';

                $sql = "SELECT * FROM mutu_mst_unit_kec WHERE mmukid = ".$mmukid;
                $rs = $base->dbQuery($sql);
                $newsql = $base->db->GetUpdateSQL($rs, $record);
                $ok = $base->dbQuery($newsql);

                $msg = "Edit";
            } else if($act == 'del'){
                $record['is_del'] = 't';
                $record['modify_id'] = $this->S['userdata']->pid;
                $record['modify_time'] = 'NOW()';

                $sql = "SELECT * FROM mutu_mst_unit_kec WHERE mmukid = ".$mmukid;
                $rs = $base->dbQuery($sql);
                $newsql = $base->db->GetUpdateSQL($rs, $record);
                $ok = $base->dbQuery($newsql);

                $msg = "Hapus";
            } else {
                $seqpid = @intval($base->dbgetone('SELECT MAX(mmukid) FROM mutu_mst_unit_kec ')) + 1;
                $record['mmukid'] = $seqpid;
                $record['mmukhid'] = $this->get_var('mmukhid');
                $record['name'] = $this->get_var('name');
                $record['create_id'] = $record['modify_id'] = $this->S['userdata']->pid;
                $record['modify_time'] = $record['create_time'] = 'NOW()';

                $sql = "SELECT * FROM mutu_mst_unit_kec WHERE 1 = 2";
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

                    if ($act == 'del')
                        die('<script language="javascript">window.alert(\''.$msg.' Data Berhasil !!!\');window.close();window.opener.location.reload();</script>');
                    else
                        die('<script language="javascript">window.alert(\''.$msg.' Data Berhasil !!!\');window.close();window.opener.location.reload();</script>');
                } else {
                    $base->db->RollBackTrans();
                    die('<script language="javascript">window.alert(\'Gagal '.$msg.' Data !!!\');window.history.back();</script>');
                }
        }

        function sub_mutu_list_unit_kecelakaan_add($base){

            // $base->db->debug = true;
            $tpl = $base->_get_tpl('mutu_list_unit_kecelakaan_add.html');
            $mmukid = $this->get_var('mmukid');
            $action = $this->get_var('action');

            $mmuhkid = "";
            $name = "";
            if($action == 'edit'){
                $title = "EDIT";
                $sql = "SELECT * FROM mutu_mst_unit_kec where mmukid='".$mmukid."'";
                $rs = $base->dbQuery($sql);

                if(!$rs->EOF){
                    while (!$rs->EOF) {
                        $mmuhkid = $rs->fields['mmukhid'];
                        $name = $rs->fields['name'];

                    $rs->MoveNext();               
                    }
                }
            }else {
                $title = "TAMBAH";
            }

            $sql_head = "SELECT name , mmukhid FROM mutu_mst_unit_header_kec order by name ";
            $rs_head = $base->dbQuery($sql_head);
            $cmb_head = $rs_head->getMenu2('mmukhid', $mmuhkid , true, false, true, 'class="textbox" id="mmukhid"');

             $tpl->assign(array(
                'VNAME'       => $name,
                'VACTION'       => $action,
                'VCMBHEAD'       => $cmb_head,
                'TITLE'       => $title . " DATA UNIT KECELAKAAN",
                'SID'        => MYSID,
                'MMUKID'       => $mmukid,
            ));

             $this->tpl = $tpl;
        }

        function sub_list_unit($base){
            // $base->db->debug = true;

            $tpl = $base->_get_tpl('mutu_list_unit_kecelakaan.html');
            $tpl->defineDynamicBlock('row');
            $name=$this->get_var('name');

            if($name) $addSQL = " AND lower(name) LIKE '%".strtolower($name)."%' ";

            $sql = "SELECT * FROM mutu_mst_unit_kec WHERE is_del = 'f' AND 1=1 $addSQL order by mmukid asc";
            $rs  = $base->dbQuery($sql);

            $no = 1;
            if ($rs->EOF)
                $tpl->assign('row', '<tr><td colspan="4" align="center">Data Tidak Ditemukan</td></tr>');
            while (!$rs->EOF) {
                $tpl->assignDynamic('row', array(
                        'VNO'   => $no,
                        'VNAMA' => $rs->fields['name'],
                        'VMMUKID' => $rs->fields['mmukid'],
            'KEPALA' => $base->dbGetone("SELECT name FROM mutu_mst_unit_header_kec WHERE mmukhid = ".$rs->fields['mmukhid']),
                ));

                    $tpl->parseConcatDynamic('row');
                    $rs->MoveNext();                    
                    $no++;
                }

            $tpl->assign(array(
                'VNAME'       => $name,
                'TITLE'       => $base->getLang('DAFTAR MASTER UNIT KECELAKAAN'),
                'SID'        => MYSID,
            ));
             $this->tpl = $tpl;
        }

    function sub_act_mutu_list_kecelakaan_kerja_add($base){
//            $base->db->debug=true;
            $mmukid=$this->get_var('col15');
            $mmid=$this->get_var('col93');
            $mkklid=$this->get_var('mkklid');
            $action=$this->get_var('action');
            $data_post = serialize($_POST);
            $tanggal=$this->get_var('tanggal' , date('d-m-Y'));
            $waktu = $this->get_var('waktu' , date('H:i:s'));
            $date_kejadian = $tanggal . " " . $waktu;
            $user = $this->S['userdata']->pid;
          
            //NEW RENALDI
            if ($mkklid=='') {
                $seqpid = @intval($base->dbgetone('SELECT MAX(mkklid) FROM mutu_kecelakaan_kerja_list ')) + 1;
                $record['mkklid'] = $seqpid;
            }
            $record['mmukid'] = $mmukid;
            $record['tanggal'] = $date_kejadian;
            $record['mmid'] = $mmid;
            $record['data'] = $data_post;
            $record['is_del'] = 'f';
            $record['modify_time'] = $record['create_time'] = 'NOW()';
            $record['create_id'] = $record['modify_id'] = $this->S['userdata']->pid;

            //NEW RENALDI
            if ($mkklid!='') {
                $sql = "SELECT * FROM mutu_kecelakaan_kerja_list WHERE mkklid = ".$mkklid;
                $rs = $base->dbQuery($sql);
                $newsql = $base->db->GetUpdateSQL($rs, $record);
                $ok = $base->dbQuery($newsql);   
            }else{
                $sql = "SELECT * FROM mutu_kecelakaan_kerja_list WHERE 1 = 2";
                $rs = $base->dbQuery($sql);
                $newsql = $base->db->GetInsertSQL($rs, $record);
                $ok = $base->dbQuery($newsql);   
            }


            $nama    = $this->get_var('nama');
            $jk    = $this->get_var('jk');
            $usia    = $this->get_var('usia');
            $nik    = $this->get_var('nik');
            $jabatan    = $this->get_var('jabatan');
            $unit    = $this->get_var('unit');
            $jenis    = $this->get_var('jenis');
            $cedera    = $this->get_var('cedera');
            $bidang    = $this->get_var('bidang');
            $lt    = $this->get_var('lt');

            if ($mkklid!='') {
                $cek = $base->dbGetone("SELECT count(kid) FROM mutu_kecelakaan_kerja_list_korban WHERE mkklid = ".$mkklid);
                if ($cek>0) {
                    $sqlhapus = "DELETE FROM mutu_kecelakaan_kerja_list_korban WHERE mkklid = ".$mkklid;
                    $rshapus  = $base->dbquery($sqlhapus);      
                }
            }
            if ( $nama ) {
                foreach ($nama as $k=>$v) 
                {
                    $data['nama']       = $nama[$k];
                    $data['jk']         = $jk[$k];
                    $data['usia']       = $usia[$k];
                    $data['nik']        = $nik[$k];
                    $data['jabatan']    = $jabatan[$k];
                    $data['unit']       = $unit[$k];
                    $data['jenis']      = $jenis[$k];
                    $data['cedera']     = $cedera[$k];
                    $data['bidang']     = $bidang[$k];
                    $data['lt']     = $lt[$k];
                    $data['mkklid']     = $mkklid == '' ? $seqpid : $mkklid;
                    $data['create_id']  = $this->S['userdata']->pid;
            $data['create_time']  = 'NOW()';

                    $sql_korban = "SELECT * FROM mutu_kecelakaan_kerja_list_korban WHERE 2=1";
                    $rs_korban = $base->dbquery($sql_korban);
                    $sqli[] = $base->db->getInsertSQL($rs_korban,$data);
                }
            }
            $ok = $base->array_trans_execute($sqli,false);
            //NEW RENALDI

//      die();

            die("<script>window.location.replace('?mod=mutu&cmd=mutu_list_kecelakaan_kerja');</script>");
        }

    function sub_mutu_list_kecelakaan_kerja_add ($base)
        {
            // if ($this->S['userdata']->pid == 1) $base->db->debug = true;

            $action=$this->get_var('action');
            $mkklid = $this->get_var('mkklid');

            //NEW RENALDI
            $print = $this->get_var('print');

            if ($print) {
                $tpl = $base->_get_tpl('mutu_list_kecelakaan_kerja_add_print.html');    
            }else{
                $tpl = $base->_get_tpl('mutu_list_kecelakaan_kerja_add.html');
            }
            //NEW RENALDI
            
            $tpl->defineDynamicBlock('row');

            // echo $action;
            if($action == 'edit'){

                $sql = "SELECT * FROM mutu_kecelakaan_kerja_list where mkklid='".$mkklid."'";
                $rs = $base->dbQuery($sql);
        
        $tgl = $rs->fields['tanggal'];

                if(!$rs->EOF){
                    while (!$rs->EOF) {
                        $data = unserialize($rs->fields['data']);

                        $tpl->Assign('VWAKTU', $data['waktu']);
                        for($i=0;$i<94;$i++)
                        { 
                            if($i >= 88 && $i <= 92) {
                                $tpl->Assign('VCOL'.$i.'', $data['col'.$i.'']);
                            }else {
                                $tpl->Assign('VCOL'.$i.'',$data['col'.$i.'']);
                            }
                            $rs->moveNext();
                        }

                        $VWAKTU = $data['waktu'];
                        $VCOL18 = $data['col18'];
                        $VCOL27 = $data['col27'];
                        $VCOL36 = $data['col36'];
                        $VCOL45 = $data['col45'];
                        $VCOL54 = $data['col54'];
                        $VCOL11 = $data['col11'];
                        $VCOL20 = $data['col20'];
                        $VCOL29 = $data['col29'];
                        $VCOL38 = $data['col38'];
                        $VCOL47 = $data['col47'];
                        // $VCOL93 = $data['col93'];
                        $VCOL93 = ($print) ? ($data['col93'] == '' ? '' : $base->dbGetone("SELECT nama_ikp from mutu_mst_ikp where mmiid = '".$data['col93']."'")) : $data['col93'];
                        $VCOL15 = $data['col15'];
                    }
                }else {
                for($i=0;$i<94;$i++)
                    {  
                        $tpl->Assign('VWAKTU', $data['waktu']);
                        if($i >= 88 && $i <= 92) {
                            $tpl->Assign('VCOL'.$i.'', date('d-m-Y'));
                        }else {
                            $tpl->Assign('VCOL'.$i.'','');
                        }
                    }
                }

                $korban = $base->dbQuery("SELECT * FROM mutu_kecelakaan_kerja_list_korban WHERE mkklid = ".$mkklid);
                $addrow = '';
                $unit = '';
                $jenis = '';
                $bidang = '';
                while (!$korban->EOF) {
                    $rs_unit = $base->dbQuery("SELECT name,mmukid FROM mutu_mst_unit_kec WHERE is_del is FALSE ORDER BY name");
                    $cmbunit = $rs_unit->getMenu2('unit[]', $korban->fields['unit'], true, false, true, 'class="textbox" required=""');

                    $rs_jenis = $base->dbQuery("SELECT nama_ikp,mmiid FROM mutu_mst_ikp WHERE is_aktif is TRUE AND is_kecelakaan is TRUE ORDER BY nama_ikp");
                    $cmbjenis = $rs_jenis->getMenu2('jenis[]', $korban->fields['jenis'], true, false, true, 'class="textbox" required=""');


                    $rs_bidang = $base->dbQuery("SELECT name,mmukhid FROM mutu_mst_unit_header_kec   WHERE is_del is FALSE ORDER BY name");
                    $cmbbidang = $rs_bidang->getMenu2('bidang[]', $korban->fields['bidang'], true, false, true, 'class="textbox" required=""');
                    
                    $addrow .= " addRow('".$korban->fields['nama']."','".$korban->fields['jk']."','".$korban->fields['usia']."','".$korban->fields['nik']."','".$korban->fields['jabatan']."','".trim(preg_replace('/\s+/', ' ', str_replace("'", '"', $cmbunit)))."','".trim(preg_replace('/\s+/', ' ', str_replace("'", '"', $cmbjenis)))."','".$korban->fields['cedera']."','data','t','".trim(preg_replace('/\s+/', ' ', str_replace("'", '"', $cmbbidang)))."','".$korban->fields['lt']."'); ";
                    $korban->moveNext();
                }
                

            }else {
                for($i=0;$i<94;$i++)
                {
                    $tpl->Assign('VWAKTU', $data['waktu']);
                    if($i >= 88 && $i <= 92) {
                        $tpl->Assign('VCOL'.$i.'', date('d-m-Y'));
                    }else {
                        $tpl->Assign('VCOL'.$i.'','');
                    }
                }
            }
            
             $sql_jenis = "SELECT nama_ikp, mmiid FROM mutu_mst_ikp WHERE is_aktif IS TRUE AND COALESCE(parent_mmiid, 0) = 0 AND is_kecelakaan ='t' ORDER BY nama_ikp";
            $rs_jenis = $base->dbQuery($sql_jenis);
            $cmbjenis = $rs_jenis->getMenu2('col93', $VCOL93, true, false, true, 'class="textbox" id="col93"');

            $sql_unit = "SELECT name as name , name as id FROM mutu_mst_unit_kec WHERE is_del = 'f' ORDER BY name";
            $rs_unit = $base->dbQuery($sql_unit);

            $cmbunit = $rs_unit->getMenu2('col15', $VCOL15, true, false, true, 'class="textbox" id="col15"');

            $sql_kat = "SELECT 'Ringan' as name , 'Ringan' as id 
                        UNION ALL
                        SELECT 'Sedang' as name , 'Sedang' as id 
                        UNION ALL 
                        SELECT 'Berat' as name , 'Berat' as id 
                        UNION ALL
                        SELECT 'Fatal' as name , 'Fatal' as id ";
            $rs_kat = $base->dbQuery($sql_kat);

            $cmbket1 = $rs_kat->getMenu2('col18', $VCOL18, true, false, true, 'class="textbox" id="col18"');
            $rs_kat->moveFirst();
            $cmbket2 = $rs_kat->getMenu2('col27', $VCOL27, true, false, true, 'class="textbox" id="col27"');
            $rs_kat->moveFirst();
            $cmbket3 = $rs_kat->getMenu2('col36', $VCOL36, true, false, true, 'class="textbox" id="col36"');
            $rs_kat->moveFirst();
            $cmbket4 = $rs_kat->getMenu2('col45', $VCOL45, true, false, true, 'class="textbox" id="col45"');
            $rs_kat->moveFirst();
            $cmbket5 = $rs_kat->getMenu2('col54', $VCOL54, true, false, true, 'class="textbox" id="col54"');

            $sql_jk = "SELECT 'Laki-Laki' as name , 'm' as id 
                        UNION ALL
                        SELECT 'Perempuan' as name , 'f' as id ";
            $rs_jk = $base->dbQuery($sql_jk);

            $cmbjk1 = $rs_jk->getMenu2('col11', $VCOL11, true, false, true, 'class="textbox" id="col11"');
            $rs_jk->moveFirst();
            $cmbjk2 = $rs_jk->getMenu2('col20', $VCOL20, true, false, true, 'class="textbox" id="col20"');
            $rs_jk->moveFirst();
            $cmbjk3 = $rs_jk->getMenu2('col29', $VCOL29, true, false, true, 'class="textbox" id="col29"');
            $rs_jk->moveFirst();
            $cmbjk4 = $rs_jk->getMenu2('col38', $VCOL38, true, false, true, 'class="textbox" id="col38"');
            $rs_jk->moveFirst();
            $cmbjk5 = $rs_jk->getMenu2('col47', $VCOL47, true, false, true, 'class="textbox" id="col47"');

            $rs_unit = $base->dbQuery("SELECT mmukid,name FROM mutu_mst_unit_kec WHERE is_del is FALSE ORDER BY name");
            $isi_unit = '';
            while (!$rs_unit->EOF) {
                $isi_unit .= '<option value="'.$rs_unit->fields['mmukid'].'">'.$rs_unit->fields['name'].'</option>';
                $rs_unit->moveNext();
            }

            $rs_jenis = $base->dbQuery("SELECT mmiid,nama_ikp FROM mutu_mst_ikp WHERE is_aktif is TRUE AND is_kecelakaan is TRUE ORDER BY nama_ikp");
            $isi_jenis = '';
            while (!$rs_jenis->EOF) {
                $isi_jenis .= '<option value="'.$rs_jenis->fields['mmiid'].'">'.$rs_jenis->fields['nama_ikp'].'</option>';
                $rs_jenis->moveNext();
            }
            

            $rs_bidang = $base->dbQuery("SELECT mmukhid,name FROM mutu_mst_unit_header_kec   WHERE is_del is FALSE ORDER BY name");
            $isi_bidang = '';
            while (!$rs_bidang->EOF) {
                $isi_bidang .= '<option value="'.$rs_bidang->fields['mmukhid'].'">'.$rs_bidang->fields['name'].'</option>';
                $rs_bidang->moveNext();
            }
            $tpl->assign(array(
                'isi_unit'    => $isi_unit,
                'isi_jenis'    => $isi_jenis,
                'isi_bidang'    => $isi_bidang,
                'addrow'    => $addrow,
                'VACTION'       => $action,
                'VMKKLID'       => $mkklid,
                'VCBJK1'        => $cmbjk1,
                'VCBJK2'        => $cmbjk2,
                'VCBJK3'        => $cmbjk3,
                'VCBJK4'        => $cmbjk4,
                'VCBJK5'        => $cmbjk5,
                'ISI_VCBJK1'        => $VCOL11,
                'ISI_VCBJK2'        => $VCOL20,
                'ISI_VCBJK3'        => $VCOL29,
                'ISI_VCBJK4'        => $VCOL38,
                'ISI_VCBJK5'        => $VCOL47,
                'VCOL15'        => $cmbunit,
                'ISI_VCOL15'        => $VCOL15,
                'CMBJENIS'      => $cmbjenis,
                'ISI_CMBJENIS'      => $VCOL93,
                'CMBKET1'       => $cmbket1,
                'CMBKET2'       => $cmbket2,
                'CMBKET3'       => $cmbket3,
                'CMBKET4'       => $cmbket4,
                'CMBKET5'       => $cmbket5,
                'ISI_CMBKET1'       => $VCOL18,
                'ISI_CMBKET2'       => $VCOL27,
                'ISI_CMBKET3'       => $VCOL36,
                'ISI_CMBKET4'       => $VCOL45,
                'ISI_CMBKET5'       => $VCOL54,
                'TITLE'         => $base->getLang('DAFTAR MASTER INDIKATOR'),
                'KEY'           => $base->getLang('Key'),
                'VKEY'          => $key,
                'STATUS'        => $base->getLang('Status Aktif'),
                'ALL'           => $base->getLang('ALL'),
                'CHKALL'        => ($is_aktif == '') ? 'checked=checked' : '',
                'AKTIF'         => $base->getLang('Aktif'),
                'VTANGGAL'      => $tgl == '' ? date('d-m-Y') : date('d-m-Y',strtotime($tgl)),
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
        }


        function sub_mutu_list_kecelakaan_kerja_del($base){

            // if ($this->S['userdata']->pid == 1) $base->db->debug = true;
            $mkklid = $this->get_var('mkklid');

            $sql = "DELETE FROM mutu_kecelakaan_kerja_list where mkklid='".$mkklid."'";
            $oke = $base->dbQuery($sql);

            if($oke){
                die("<script>window.location.replace('?mod=mutu&cmd=mutu_list_kecelakaan_kerja');</script>");
            }else {
                echo "<script>alert('GAGAL')</script>";
            }

        }


    function sub_mutu_list_kecelakaan_kerja ($base)
        {
            // if ($this->S['userdata']->pid == 1) $base->db->debug = true;

            $tgl1 = $this->get_var('tgl1',date('d-m-Y'));
            $tgl2 = $this->get_var('tgl2',date('d-m-Y'));

//            $tpl = $base->_get_tpl('mutu_list_kecelakaan_kerja.html');
        if ($this->get_var('is_print')) {
                $tpl = $base->_get_tpl('mutu_list_kecelakaan_kerja_print.html');   
            }else{
                $tpl = $base->_get_tpl('mutu_list_kecelakaan_kerja.html');   
            }
            $tpl->defineDynamicBlock('row');

            $sql = "SELECT * FROM mutu_kecelakaan_kerja_list where DATE(create_time) BETWEEN DATE('$tgl1') AND DATE ('$tgl2')";
            $rs = $base->dbQuery($sql);

            if(!$rs->EOF){
                $no = 1;

                while (!$rs->EOF) {
                    $delete = '<img src="images/icon/cancel_admission.gif" Title="'.$base->getLang('Pembatalan Operasi').'!" border=0 />';

                    $data = unserialize($rs->fields['data']);
                    $tanggal = explode(" " , $rs->fields['tanggal']);

                    $detail = $base->dbQuery("SELECT * FROM mutu_kecelakaan_kerja_list_korban WHERE mkklid = ".$rs->fields['mkklid']);
                    $isi = '';
                    while (!$detail->EOF) {
            $jenis = $detail->fields['jenis'] == '' ? '' : (filter_var($detail->fields['jenis'], FILTER_VALIDATE_INT) ? $base->dbGetone("SELECT nama_ikp from mutu_mst_ikp where mmiid = '" . $detail->fields['jenis'] . "'") : $detail->fields['jenis']) ;
                        $unit = $detail->fields['unit'] == '' ? '' : (filter_var($detail->fields['unit'], FILTER_VALIDATE_INT) ? $base->dbGetone("SELECT name from mutu_mst_unit_kec where mmukid = '" . $detail->fields['unit'] . "'") : $detail->fields['unit']) ;
                        $isi .= '<table width="100%">';
                        $isi .= '<tr><td class="label" width="20%">Nama</td><td>'.$detail->fields['nama'].'</td><td class="label" width="20%">Jenis Kelamin</td><td>'.($detail->fields['jk'] == 'l' ? 'Laki-Laki' : 'Perempuan').'</td></tr>';
                        $isi .= '<tr><td class="label" width="20%">Usia</td><td>'.$detail->fields['usia'].'</td><td class="label" width="20%">NIK</td><td>'.$detail->fields['nik'].'</td></tr>';
                        $isi .= '<tr><td class="label" width="20%">Jabatan</td><td>'.$detail->fields['jabatan'].'</td><td class="label" width="20%">Unit</td><td>'.$unit.'</td></tr>';
                        $isi .= '<tr><td class="label" width="20%">Jenis Kejadian</td><td>'.$jenis.'</td><td class="label" width="20%">Cidera</td><td>'.$detail->fields['cedera'].'</td></tr>';
                        $isi .= '</table>';
                        $detail->movenext();
                    }

                    // $btn_edit = '<a onclick=''>'..'</a>';
                    $tpl->assignDynamic('row', array(
                        'VNO'           => $no++,
                        'DETAIL_KEJADIAN' => $isi,
                        'VTANGGAL'      => $tanggal[0],
                        'VWAKTU'        => $tanggal[1],
                        'VTEMPAT'       => $data['col2'],
                        'VJENIS'        => $jenis,
                        'VNAMA'         => $data['col10'] . "  <br> " . $data['col19'] . "  <br> " . $data['col28'] . "  <br> " . $data['col37'] . "  <br> " . $data['col46'] ,
                        'VJK'           => ($data['col11'] == 'm' ? 'L' : ($data['col11'] == 'f' ? 'P' : '') ) . "  <br> " . ($data['col20'] == 'm' ? 'L' : ($data['col20'] == 'f' ? 'P' : '') ) . "  <br> " . ($data['col29'] == 'm' ? 'L' : ($data['col29'] == 'f' ? 'P' : '') ) . "  <br> " . ($data['col38'] == 'm' ? 'L' : ($data['col38'] == 'f' ? 'P' : '') ) . "  <br> " . ($data['col47'] == 'm' ? 'L' : ($data['col47'] == 'f' ? 'P' : '') ) ,
                        'VUSIA'         => $data['col12'] . "  <br> " . $data['col21'] . "  <br> " . $data['col30'] . "  <br> " . $data['col39'] . "  <br> " . $data['col48'] ,
                        'VNIK'          => $data['col13'] . "  <br> " . $data['col22'] . "  <br> " . $data['col31'] . "  <br> " . $data['col40'] . "  <br> " . $data['col49'] ,
                        'VJABATAN'      => $data['col14'] . "  <br> " . $data['col23'] . "  <br> " . $data['col32'] . "  <br> " . $data['col41'] . "  <br> " . $data['col50'] ,
                        'VCEDERA'       => $data['col16'] . "  <br> " . $data['col25'] . "  <br> " . $data['col34'] . "  <br> " . $data['col43'] . "  <br> " . $data['col52'] ,
                        'VJCEDERA'      => $data['col18'] . "  <br> " . $data['col27'] . "  <br> " . $data['col36'] . "  <br> " . $data['col45'] . "  <br> " . $data['col54'] ,
                        'VUNIT'         => $unit,
                        'VKRONOLOGIS'   => $data['col1'],
                        'VPELAPOR'      => $data['col84'],
                        'VTANGGALLAPOR' => $data['col88'],
                        'VPENYEBAB'     => $data['col55'] . "  <br> " . $data['col56'] . "  <br> " . $data['col57'] . "  <br> " . $data['col58'] . "  <br> " . $data['col59'] . "  <br> " . $data['col60'] . "  <br> " . $data['col61'] ,
                        'VTINDAKAN'     => $data['col62'] . "  <br> " . $data['col66'] . "  <br> " . $data['col70'] . "  <br> " . $data['col74'] . "  <br> " . $data['col78'] ,
                        'VCATATAN'      => $data['col82'],
                        'VMKKLID'      => $rs->fields['mkklid'],
                    ));

                    $tpl->parseConcatDynamic('row');
                    $rs->MoveNext();                    
                }

            }else {
               $tpl->assign('row', '<tr><td colspan="20" align="center">Silahkan Lakukan Pencarian</td></tr>');


                    // $tpl->parseConcatDynamic('row');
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
                'TGL'           => $tgl1,
                'TGL2'           => $tgl2,
                'NAMA'          => $base->getLang('Nama SKP'),
                'URUT'          => $base->getLang('No. Urut'),
                'EDIT'          => $base->getLang('Edit'),
                'SID'           => MYSID,
            ));

            $this->tpl = $tpl;
        }

         function sub_mutu_list_kecelakaan_kerja_rekap ($base)
        {
            // if ($this->S['userdata']->pid == 1) $base->db->debug = true;

            $tgl1 = $this->get_var('tgl1',date('d-m-Y'));
            $tgl2 = $this->get_var('tgl2',date('d-m-Y'));

            $tpl = $base->_get_tpl('mutu_list_kecelakaan_kerja_rekap.html');
            $tpl->defineDynamicBlock('row');

            $sql = "SELECT  DATE_PART('MONTH', a.create_time) as y , COUNT(DATE_PART('MONTH', a.create_time)) as x , b.nama_ikp , c.name , a.create_time
                    FROM mutu_kecelakaan_kerja_list a 
                    LEFT JOIN mutu_mst_ikp b ON a.mmid = b.mmid
                    LEFT JOIN mutu_mst_unit_kec c ON a.mmukid = c.mmukid 
                    where DATE(a.create_time)
                    BETWEEN DATE('$tgl1') AND DATE ('$tgl2')
                    GROUP BY a.create_time,b.nama_ikp,c.name 
                    ORDER BY a.create_time";

            $sql_count = "SELECT DATE_PART('MONTH', a.create_time) as y , COUNT(DATE_PART('MONTH', a.create_time)) as x 
                    FROM mutu_kecelakaan_kerja_list a 
                    where DATE(a.create_time)
                    BETWEEN DATE('$tgl1') AND DATE ('$tgl2')
                    GROUP BY DATE_PART('MONTH', a.create_time)";

            
            $rs = $base->dbQuery($sql);
            $rs_count = $base->dbQuery($sql_count);

            if(!$rs_count->EOF){
                while (!$rs_count->EOF) {
                    
                    $first = 0;

                    while (!$rs->EOF) {

                        if($rs_count->fields['y'] ==  $rs->fields['y']){

                        $data = unserialize($rs->fields['data']);

                        $dif_day = strtotime($rs->fields['tanggal']) - strtotime($data['col88']);
                        $pelaporan = ($dif_day > 1) ? "H +" . $dif_day : "Hari H";

                        if($rs->fields['y'] != $lastmonth){
                        $mont = str_pad($rs_count->fields['y'], 2, "0", STR_PAD_LEFT);
                        $table .= "<tr> 
                                <td rowspan=\"" . $rs_count->fields['x'] . "\" style=\"border-right:none;border-left:none;border-bottom:none\">" . $this->namabulan[$mont] . "</td>
                                <td rowspan=\"" . $rs_count->fields['x'] . "\">" . $rs_count->fields['x'] . " Kejadian</td>";
                        }else {
                        $table .= "<tr> ";

                        }
                        $table .= "
                                        <td>".$rs->fields['nama_ikp'] . "</td>
                                        <td>".$rs->fields['name'] . "</td>
                                        <td>".$pelaporan."</td>
                                        <td name='vanalisa'>
                                            <input name='analisa' type='text' style='border:0; border-bottom: 1px solid #333;width:100%'>
                                        </td></tr>";

                        $rs->MoveNext();
                        $lastmonth =  $rs->fields['y'];
                        }
                    }
                    $rs_count->MoveNext();   
                    $rs->moveFirst();
                }
            }else {
                // $tpl->assignDynamic('row', array(
                //     'VBULAN'         => "",
                //     'VANGKAKEJ'      => "",
                //     'VJENISKEJ'      => "",
                //     'VUNITKEJ'       => "",
                //     'VHARI'          => "",
                //     "VANALISA"       => '',
                // ));


                // $tpl->parseConcatDynamic('row');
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
                'VTABLE'         => $table,
                'TGL'           => $tgl1,
                'TGL2'           => $tgl2,
                'NAMA'          => $base->getLang('Nama SKP'),
                'URUT'          => $base->getLang('No. Urut'),
                'EDIT'          => $base->getLang('Edit'),
                'SID'           => MYSID,
            ));

            $this->tpl = $tpl;
        }

        function sub_generate_chart1 ($base) /*{{{*/
        {
            $m1 = $this->get_var('m1');
            $m2 = $this->get_var('m2');
            $y = $this->get_var('y');
            $xml_chart1 = str_replace("\\", "", $this->_get_count_kecelakaan($base, $m1, $m2, $y));

            $dtJSON[] = array('status'  => '1');
            $dtJSON[] = array(
                'chart1' => $xml_chart1,
            );

            die(json_encode($dtJSON));
        }

    function _get_count_kecelakaan ($base, $m1, $m2, $y) /*{{{*/
        {
            #$base->db->debug = true;
            //add cv 110516

            $strSQL = "SELECT    COUNT(*) as x , DATE_PART('MONTH', create_time) as y
                        FROM      mutu_kecelakaan_kerja_list 
                        WHERE DATE_PART('MONTH', create_time) 
                        BETWEEN '$m1' AND '$m2'
                        GROUP BY DATE_PART('MONTH', create_time) ";
            $rs = $base->dbquery($strSQL);


            while (!$rs->EOF) {
                $ruangan[$rs->fields['y']] += $rs->fields['x'];

                $rs->MoveNext();
            }
            $rangewaktu = $this->_getRangewaktu($base, $m1, $m2, $y);
            $xmlHEAD = "<chart caption='Angka Kejadian Kecelakaan Kerja' subcaption='".$rangewaktu." ' showValues='1' numberPrefix='' formatNumber='1' decimals='0' formatNumberScale='0' xAxisName='Bulan' yAxisName='Angka Kejadian' >";
            $xmlCAT = "<categories>";
            $xmlDATA = "<dataset>";

            if(!$ruangan->EOF){
                // foreach ($ruangan as $data => $nilai) {
                 for($i=$m1;$i<=$m2;$i++)
                {
                    // $data = str_pad($data, 2, "0", STR_PAD_LEFT);
                    $bulan = str_pad($i, 2, "0", STR_PAD_LEFT);
                    $namabulan = array("none", "Januari", "Februari", "Maret", "April", "Mei", "Juni", "Juli", "Agustus", "September", "Oktober", "November", "Desember");
                    $xmlCAT .= "<category label='".$namabulan[$i]."' />";
                    $xmlDATA  .= "<set label='".$namabulan[$i]."' toolText='".$ruangan[$i]."' value='".$ruangan[$i]."'/>";
                }
            }

            $xmlCAT .= "</categories>";
            $xmlDATA .= "</dataset>";
            $xmlFOOT = "</chart>";
            $strXML = $xmlHEAD.$xmlCAT.$xmlDATA.$xmlFOOT;

            return $strXML;
        } /*}}}*/

          function _getRangewaktu($base, $m1, $m2, $y)/*{{{*/
            {
            $xm1 = str_pad($m1, 2, "0", STR_PAD_LEFT);
            $xm2 = str_pad($m2, 2, "0", STR_PAD_LEFT);
            if($xm1==$xm2){
                $rangewaktu = $this->namabulan[$xm1]." ".$y;
            }else{
                $rangewaktu = $this->namabulan[$xm1]." s/d ".$this->namabulan[$xm2]." ".$y;
            }
            return $rangewaktu;
        }/*}}}*/

        function sub_generate_chart2 ($base) /*{{{*/
        {
            $m1 = $this->get_var('m1');
            $m2 = $this->get_var('m2');
            $y = $this->get_var('y');
            $xml_chart2 = str_replace("\\", "", $this->get_unit_kecelakaan($base, $m1, $m2, $y));

            $dtJSON[] = array('status'  => '1');
            $dtJSON[] = array(
                'chart2' => $xml_chart2,
            );

            die(json_encode($dtJSON));
        }

    function get_unit_kecelakaan($base, $m1, $m2, $y) /*{{{*/
        {
            // $datapoli = $this->_get_config_poli($base, $poli);

            $strSQL = "SELECT    COUNT(*) as x , b.name as y
                        FROM      mutu_kecelakaan_kerja_list_korban a
                        LEFT JOIN mutu_mst_unit_kec b ON (a.unit::integer = b.mmukid)
                        WHERE DATE_PART('MONTH', a.create_time) 
                        BETWEEN '$m1' AND '$m2'
                        GROUP BY a.unit , b.name";
            $rs = $base->dbquery($strSQL);

            $rangewaktu = $this->_getRangewaktu($base, $m1, $m2, $y);
            //showLegend='1'
            $strXML = "<chart caption='UNIT KERJA KEJADIAN KECELAKAAN' subcaption='".$rangewaktu." ' formatNumberScale='0' manageLabelOverflow='1' useEllipsesWhenOverflow='1'>";

            if ($rs) {
                while (!$rs->EOF) {
                    if(!$rs->fields['y']){
                        $rs->fields['y'] = "Lain Lain";
                    }
                    $strXML .= "<set label=' ".str_replace('&', '-',$rs->fields['y'])."' value=' ".$rs->fields['x']."'/>";

                    $rs->MoveNext();
                }
            }

            $strXML .= "</chart>";

            return $strXML;
        }

        function sub_generate_chart3 ($base) /*{{{*/
        {
            $m1 = $this->get_var('m1');
            $m2 = $this->get_var('m2');
            $y = $this->get_var('y');
            $xml_chart1 = str_replace("\\", "", $this->_get_jenis_kecelakaan($base, $m1, $m2, $y));

            $dtJSON[] = array('status'  => '1');
            $dtJSON[] = array(
                'chart3' => $xml_chart1,
            );

            die(json_encode($dtJSON));
        }

    function _get_jenis_kecelakaan ($base, $m1, $m2, $y) /*{{{*/
        {
            #$base->db->debug = true;
            //add cv 110516
            $strSQL = "SELECT    COUNT(*) as x , b.nama_ikp as y
                        FROM      mutu_kecelakaan_kerja_list_korban a
                        LEFT JOIN mutu_mst_ikp b ON (a.jenis::integer = b.mmiid)
                        WHERE DATE_PART('MONTH', a.create_time) 
                        BETWEEN '$m1' AND '$m2'
                        GROUP BY a.jenis , b.nama_ikp";
            $rs = $base->dbquery($strSQL);

            $rangewaktu = $this->_getRangewaktu($base, $m1, $m2, $y);
            //showLegend='1'
            $strXML = "<chart caption='Jenis Kecelakaan Kejadian Kerja' subcaption='".$rangewaktu." ' formatNumberScale='0' manageLabelOverflow='1' useEllipsesWhenOverflow='1'>";

            if ($rs) {
                while (!$rs->EOF) {
                    if(!$rs->fields['y']){
                        $rs->fields['y'] = "Lain Lain";
                    }
                    $strXML .= "<set label=' ".str_replace('&', '-',$rs->fields['y'])."' value=' ".$rs->fields['x']."'/>";

                    $rs->MoveNext();
                }
            }

            $strXML .= "</chart>";

            return $strXML;
        } /*}}}*/       
 
        function sub_report_mutu_list_kecelakaan_kerja($base){

            $tpl = $base->_get_tpl('report_mutu_list_kecelakaan_kerja.html');

            $dp = new DateParse();
            $m1 = $this->get_var('m1', date('m'));
            $m2 = $this->get_var('m2', date('m'));
            $y  = $this->get_var('y', date('Y'));
            $poli  = $this->get_var('poli');

            $bulan1 = "<select id=\"m1\" name=\"m1\" class=\"textbox\">\r\n".$dp->get_combo_option_month_long($m1)."</select>";
            $bulan2 = "<select id=\"m2\" name=\"m2\" class=\"textbox\">\r\n".$dp->get_combo_option_month_long($m2)."</select>";
            $tahun  = "<select id=\"y\" name=\"y\" class=\"textbox\">\r\n".$dp->get_combo_option_year($y, $y - 3, $y)."</select>";

            $sqlp = "SELECT 'ALL' AS name, '' AS id UNION
                    SELECT 'IGD' AS name, '-1' AS id UNION
                    SELECT 'OTC' AS name, '-2' AS id UNION
                    SELECT 'POLIKLINIK' AS name, '-3' AS id
                    ORDER BY name";
            $rsp = $base->dbQuery($sqlp);

            $tpl->assign(array(
                'title'      => 'Data Kunjungan Pasien - Rawat Jalan',
                'vbulan1'    => $bulan1,
                'vbulan2'    => $bulan2,
                'vtahun'     => $tahun,
                'm1'         => $m1,
                'm2'         => $m2,
                'y'          => $y,
                'poli'       => $poli,
                'did'        => '',
                'CBPOLI'     => $rsp->getMenu2('poli', $poli, false, false, 0, 'class="textbox" id="poli"'),
            ));

            $this->tpl = $tpl;

        }
        function sub_report_insiden_kecelakaan ($base)
        {
            // if ($this->S['userdata']->pid == 1) $base->db->debug = true;

            $tgl1 = $this->get_var('tgl1',date('d-m-Y'));
            $tgl2 = $this->get_var('tgl2',date('d-m-Y'));

            if ($this->get_var('is_print')) {
                $tpl = $base->_get_tpl('report_insiden_kecelakaan_print.html');   
            }else{
                $tpl = $base->_get_tpl('report_insiden_kecelakaan.html');   
            }
            $tpl->defineDynamicBlock('row');

            $sql = "SELECT * FROM mutu_kecelakaan_kerja_list where DATE(create_time) BETWEEN DATE('$tgl1') AND DATE ('$tgl2')";
            $rs = $base->dbQuery($sql);

            if(!$rs->EOF){
                $no = 1;

                while (!$rs->EOF) {
                    $delete = '<img src="images/icon/cancel_admission.gif" Title="'.$base->getLang('Pembatalan Operasi').'!" border=0 />';

                    $data = unserialize($rs->fields['data']);
                    $tanggal = explode(" " , $rs->fields['tanggal']);

                    $detail = $base->dbQuery("SELECT * FROM mutu_kecelakaan_kerja_list_korban WHERE mkklid = ".$rs->fields['mkklid']);
                    $isi = '';
                    while (!$detail->EOF) {
                        $jenis = $detail->fields['jenis'] == '' ? '' : (filter_var($detail->fields['jenis'], FILTER_VALIDATE_INT) ? $base->dbGetone("SELECT nama_ikp from mutu_mst_ikp where mmiid = '" . $detail->fields['jenis'] . "'") : $detail->fields['jenis']) ;
                        $unit = $detail->fields['unit'] == '' ? '' : (filter_var($detail->fields['unit'], FILTER_VALIDATE_INT) ? $base->dbGetone("SELECT name from mutu_mst_unit_kec where mmukid = '" . $detail->fields['unit'] . "'") : $detail->fields['unit']) ;
                        $nama = $detail->fields['nama'];
                        $nik = $detail->fields['nik'];
                        $cedera = $detail->fields['cedera'];
                        $jk = $detail->fields['jk'];
                        $usia = $detail->fields['usia'];
                        $jabatan = $detail->fields['jabatan'];
                        $jcedera = $detail->fields['jcedera'];
                        $isi .= '<table width="100%">';
                        $isi .= '<tr><td class="label" width="20%">Nama</td><td>'.$detail->fields['nama'].'</td><td class="label" width="20%">Jenis Kelamin</td><td>'.($detail->fields['jk'] == 'l' ? 'Laki-Laki' : 'Perempuan').'</td></tr>';
                        $isi .= '<tr><td class="label" width="20%">Usia</td><td>'.$detail->fields['usia'].'</td><td class="label" width="20%">NIK</td><td>'.$detail->fields['nik'].'</td></tr>';
                        $isi .= '<tr><td class="label" width="20%">Jabatan</td><td>'.$detail->fields['jabatan'].'</td><td class="label" width="20%">Unit</td><td>'.$unit.'</td></tr>';
                        $isi .= '<tr><td class="label" width="20%">Jenis Kejadian</td><td>'.$jenis.'</td><td class="label" width="20%">Cidera</td><td>'.$detail->fields['cedera'].'</td></tr>';
                        $isi .= '</table>';
                        $detail->movenext();
                    }

                    // $btn_edit = '<a onclick=''>'..'</a>';
                    $tpl->assignDynamic('row', array(
                        'VNO'           => $no++,
                        'DETAIL_KEJADIAN' => $isi,
                        'VTANGGAL'      => $tanggal[0],
                        'VWAKTU'        => $tanggal[1],
                        'VTEMPAT'       => $data['col2'],
                        'VJENIS'        => $jenis,
                        // 'VNAMA'         => $data['col10'] . "  <br> " . $data['col19'] . "  <br> " . $data['col28'] . "  <br> " . $data['col37'] . "  <br> " . $data['col46'] ,
                        // 'VJK'           => ($data['col11'] == 'm' ? 'L' : ($data['col11'] == 'f' ? 'P' : '') ) . "  <br> " . ($data['col20'] == 'm' ? 'L' : ($data['col20'] == 'f' ? 'P' : '') ) . "  <br> " . ($data['col29'] == 'm' ? 'L' : ($data['col29'] == 'f' ? 'P' : '') ) . "  <br> " . ($data['col38'] == 'm' ? 'L' : ($data['col38'] == 'f' ? 'P' : '') ) . "  <br> " . ($data['col47'] == 'm' ? 'L' : ($data['col47'] == 'f' ? 'P' : '') ) ,
                        // 'VUSIA'         => $data['col12'] . "  <br> " . $data['col21'] . "  <br> " . $data['col30'] . "  <br> " . $data['col39'] . "  <br> " . $data['col48'] ,
                        // 'VNIK'          => $data['col13'] . "  <br> " . $data['col22'] . "  <br> " . $data['col31'] . "  <br> " . $data['col40'] . "  <br> " . $data['col49'] ,
                        // 'VJABATAN'      => $data['col14'] . "  <br> " . $data['col23'] . "  <br> " . $data['col32'] . "  <br> " . $data['col41'] . "  <br> " . $data['col50'] ,
                        // 'VCEDERA'       => $data['col16'] . "  <br> " . $data['col25'] . "  <br> " . $data['col34'] . "  <br> " . $data['col43'] . "  <br> " . $data['col52'] ,
                        // 'VJCEDERA'      => $data['col18'] . "  <br> " . $data['col27'] . "  <br> " . $data['col36'] . "  <br> " . $data['col45'] . "  <br> " . $data['col54'] ,
                        'VNAMA'         => $nama,
                        'VCEDERA'         => $cedera,
                        'VNIK'         => $nik,
                        'VJK'         => $jk,
                        'VUSIA'         => $usia,
                        'VJABATAN'      => $jabatan,
                        'VJCEDERA'      => $jcedera,
                        'VTEPATWAKTU'      => $tepat_waktu,
                        'VUNIT'         => $unit,
                        'VKRONOLOGIS'   => $data['col1'],
                        'VPELAPOR'      => $data['col84'],
                        'VTANGGALLAPOR' => $data['col88'],
                        'VPENYEBAB'     => $data['col55'] . "  <br> " . $data['col56'] . "  <br> " . $data['col57'] . "  <br> " . $data['col58'] . "  <br> " . $data['col59'] . "  <br> " . $data['col60'] . "  <br> " . $data['col61'] ,
                        'VTINDAKAN'     => $data['col62'] . "  <br> " . $data['col66'] . "  <br> " . $data['col70'] . "  <br> " . $data['col74'] . "  <br> " . $data['col78'] ,
                        'VCATATAN'      => $data['col82'],
                        'VMKKLID'      => $rs->fields['mkklid'],
                    ));

                    $tpl->parseConcatDynamic('row');
                    $rs->MoveNext();                    
                }

            }else {
               $tpl->assign('row', '<tr><td colspan="20" align="center">Silahkan Lakukan Pencarian</td></tr>');


                    // $tpl->parseConcatDynamic('row');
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
                'TGL'           => $tgl1,
                'TGL2'           => $tgl2,
                'NAMA'          => $base->getLang('Nama SKP'),
                'URUT'          => $base->getLang('No. Urut'),
                'EDIT'          => $base->getLang('Edit'),
                'SID'           => MYSID,
            ));

            $this->tpl = $tpl;
        }




        function sub_master_skp ($base) /*{{{*/
        {
            #if ($this->S['userdata']->pid == 1) $base->db->debug = true;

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
            #if ($this->S['userdata']->pid == 1) $base->db->debug = true;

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
                    $record['modify_id'] = $this->S['userdata']->pid;
                    $record['modify_time'] = 'NOW()';

                    $sql = "SELECT * FROM mutu_mst_skp WHERE mmsid = ".$mmsid;
                    $rs = $base->dbQuery($sql);
                    $newsql = $base->db->GetUpdateSQL($rs, $record);
                    $ok = $base->dbQuery($newsql);

                    $msg = "Edit";
                } elseif ($act == 'add') {
                    $record['create_id'] = $record['modify_id'] = $this->S['userdata']->pid;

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
            #if ($this->S['userdata']->pid == 1) $base->db->debug = true;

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
            #if ($this->S['userdata']->pid == 1) $base->db->debug = true;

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
            $userid = $this->S['userdata']->pid;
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
            if ($this->S['userdata']->pid == 1) $base->db->debug = true;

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
            $room_id = $this->get_var('room_id', '', 'txt');
            $dept = $this->get_var('dept', '', 'txt');
            $bulan = ($m < 10) ? "0".@intval($m) : $m;

            $rs_unit = $base->dbQuery("select name_formal,did 
                                        from department 
                                        WHERE is_del != 't' AND ( is_mobile IS TRUE OR did IN (18))
                                        --AND did NOT IN (6,10,29, 66, 57, 67, 23, 316, 81, 27, 26, 301, 302, 77, 54, 10, 97, 308, 309, 310, 307, 306)
                                        order by name_formal asc");
            $cb_unit = $rs_unit->getMenu2('dept',$dept,true,false,0,"class='textbox'");

            $addsql = "";

            if($dept != '') {
                $addsql .= "AND a.dept = $dept";
            }

            $sql = "SELECT a.mlpid, a.room_id, a.tanggal, a.data AS data_header, b.data AS data_detail, d.name_formal
                    FROM mutu_list_ppi a
                    LEFT JOIN mutu_list_ppi_d b ON (a.mlpid = b.mlpid AND COALESCE(b.is_show, 't') IS TRUE)
                    LEFT JOIN department d ON a.dept = d.did
                    WHERE a.type = 2 AND a.is_show IS TRUE --AND TO_CHAR(a.tanggal, 'MM-YYYY') = '$bulan-$y'
                    AND DATE(a.tanggal) BETWEEN '$tgl1' AND '$tgl2' $addsql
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
                    $fungsi = '<input class="btn btn-default" type="button" name="edit[]" id="edit[]" value="'.$base->getLang('Edit').'" onclick="viewData(\''.$mlpid.'\');" />';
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
                    'VDEPT'     => $rs->fields['name_formal'],
                ));

                $mlpid = $rs->fields['mlpid'];

                $tpl->parseConcatDynamic('row');
                $rs->MoveNext();
            }

            $this->_infors($base, $tpl);
            $tpl->assign(array(
                'TITLE'     => $base->getLang('Survelan Hais Rawat Jalan'),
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
                //'CBROOM'    => $this->_get_room_name($base, $room_id, 'combo', 'rajal'),
                'CBROOM'    => $cb_unit,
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
                'UNIT'      => $base->getLang('UNIT'),
                'SID'       => MYSID,
            ));

            $this->tpl = $tpl;
        } /*}}}*/

        function sub_mutu_list_ppi_sido_add ($base) /*{{{*/
        {
            #if ($this->S['userdata']->pid == 1) $base->db->debug = true;

            $tpl = $base->_get_tpl('mutu_list_ppi_sido_add.html');

            $dp = New Dateparse;
            $tpl->defineDynamicBlock('row');
            $mlpid = @intval($this->get_var('mlpid'));
            $tanggal = $this->get_var('tgl', date('d-m-Y'));
            $userid = $this->S['userdata']->pid;
            $act = $this->get_var('act');

            if ($act) {
        // if ($this->S['userdata']->pid == 1) $base->db->debug = true;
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
                $dept = $this->get_var('dept');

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
                    'orrid'         => $orrid,
                    'room_op'       => $room_op,
                    'dept'          => $dept,
                );

                $data_rec['ppi_sido'] = $colom;
                $data = serialize($data_rec);

                if ($mlpid <> 0) {
                    $sqli[] = "UPDATE mutu_list_ppi SET is_show = 'f', modify_time = NOW(), modify_id = $userid WHERE mlpid = ".$mlpid;
                    $sqli[] = "UPDATE mutu_list_ppi_d SET is_show = 'f' WHERE mlpid = ".$mlpid;
                }

        $orrid = ($orrid!='') ? $orrid : 'NULL';
                $sqli[] = "INSERT INTO mutu_list_ppi (type, room_id, dept, orrid, tanggal, data, mlpid_old, create_id, modify_id)
                            VALUES (2, '$room_id', $dept, $orrid, '$tanggal', '$data', $mlpid, $userid, $userid)";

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
                'ket_ktrl1'     => $vket_ktrl1,
                'ket_ktrl2'     => $vket_ktrl2,
                'ket_ktrl3'     => $vket_ktrl3,
                'ket_ktrl4'     => $vket_ktrl4,
                'arr_ket_ktrl1' => ($ket_ktrl1[$k]) ? $ket_ktrl1[$k] : '',
                'arr_ket_ktrl2' => ($ket_ktrl2[$k]) ? $ket_ktrl2[$k] : '',
                'arr_ket_ktrl3' => ($ket_ktrl3[$k]) ? $ket_ktrl3[$k] : '',  
                'arr_ket_ktrl4' => ($ket_ktrl4[$k]) ? $ket_ktrl4[$k] : '',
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
            #if ($this->S['userdata']->pid == 1) $base->db->debug = true;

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
            $sql = "SELECT b.mmpid, b.nama_ppi, COUNT(a.mmpid) AS col, 0 AS row, b.is_header FROM mutu_mst_ppi a, mutu_mst_ppi b WHERE b.mmpid = a.parent_mmpid and a.is_aktif IS TRUE GROUP BY b.mmpid, b.nama_ppi, b.is_header
                    UNION
                    SELECT mmpid, nama_ppi, 0 AS col, 2 AS row, is_header FROM mutu_mst_ppi WHERE mmpid = 3
                    UNION
                    SELECT mmpid, nama_ppi, 0 AS col, 0 AS row, is_header FROM mutu_mst_ppi WHERE is_header IS FALSE and is_aktif is TRUE ORDER BY mmpid";
            $rs = $base->dbQuery($sql);

            while (!$rs->EOF) {
                if ($rs->fields['is_header'] == 't') {
                    if ($rs->fields['row'] <> 0)
                        $header .= '<th rowspan="2">'.$base->getLang('Keterangan').'</th>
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
                        , SUM(aa.op) AS op, SUM(aa.ido) AS ido
                    FROM (SELECT a.room_id, DATE_PART('day', a.tanggal) AS tgl, a.data, (CASE WHEN b.mmpid = 4 THEN b.mmpid ELSE 0 END) AS ivl,
                            (CASE WHEN b.mmpid = 5 THEN b.mmpid ELSE 0 END) AS cvl, (CASE WHEN b.mmpid = 6 THEN b.mmpid ELSE 0 END) AS uc,
                            (CASE WHEN b.mmpid = 7 THEN b.mmpid ELSE 0 END) AS vent, (CASE WHEN b.mmpid = 8 THEN b.mmpid ELSE 0 END) AS iadp,
                            (CASE WHEN b.mmpid = 9 THEN b.mmpid ELSE 0 END) AS isk, (CASE WHEN b.mmpid = 10 THEN b.mmpid ELSE 0 END) AS vap,
                            (CASE WHEN b.mmpid = 11 THEN b.mmpid ELSE 0 END) AS pleb, (CASE WHEN b.mmpid = 12 THEN b.mmpid ELSE 0 END) AS hap,
                            (CASE WHEN b.mmpid = 13 THEN b.mmpid ELSE 0 END) AS dekub, (CASE WHEN b.mmpid = 3 THEN b.mmpid ELSE 0 END) AS iber,
                            (CASE WHEN b.mmpid = 14 THEN b.mmpid ELSE 0 END) AS op, (CASE WHEN b.mmpid = 15 THEN b.mmpid ELSE 0 END) AS ido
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

                if (!empty($data['hasil_kultur_locid'])) {
                    $kuman_text = htmlspecialchars($data['hasil_kultur_kuman']);
                    if ($is_excel == 'yes' || $is_print == 'yes') {
                        $kultur_display = $kuman_text;
                    } else {
                        $locids_js = addslashes($data['hasil_kultur_locid']);
                        $kultur_display = $kuman_text
                            .' <button class="btn btn-default btn-xs" onclick="lihatHasilKultur(\''.$locids_js.'\');return false;">Lihat Hasil</button>';
                    }
                } else {
                    $kultur_display = htmlspecialchars($data['hasil_kultur']);
                }

                if ($is_excel == 'yes') {
                    $ivl  = ($rs->fields['ivl'] == '4') ? '1' : '0';
                    $cvl  = ($rs->fields['cvl'] == '5') ? '1' : '0';
                    $uc   = ($rs->fields['uc'] == '6') ? '1' : '0';
                    $vent = ($rs->fields['vent'] == '7') ? '1' : '0';
                    $iadp = ($rs->fields['iadp'] == '8') ? '1' : '0';
                    $isk  = ($rs->fields['isk'] == '9') ? '1' : '0';
                    $vap  = ($rs->fields['vap'] == '10') ? '1' : '0';
                    $pleb = ($rs->fields['pleb'] == '11') ? '1' : '0';
                    $hap  = ($rs->fields['hap'] == '12') ? '1' : '0';
                    $dekub= ($rs->fields['dekub'] == '13') ? '1' : '0';
                    $iber = ($rs->fields['iber'] == '3') ? '1' : '0';
                    $op   = ($rs->fields['op'] == '14') ? '1' : '0';
                    $ido  = ($rs->fields['ido'] == '15') ? '1' : '0';
                } else {
                    $ivl  = ($rs->fields['ivl'] == '4') ? '<img src="images/ceklist.gif" />' : '';
                    $cvl  = ($rs->fields['cvl'] == '5') ? '<img src="images/ceklist.gif" />' : '';
                    $uc   = ($rs->fields['uc'] == '6') ? '<img src="images/ceklist.gif" />' : '';
                    $vent = ($rs->fields['vent'] == '7') ? '<img src="images/ceklist.gif" />' : '';
                    $iadp = ($rs->fields['iadp'] == '8') ? '<img src="images/ceklist.gif" />' : '';
                    $isk  = ($rs->fields['isk'] == '9') ? '<img src="images/ceklist.gif" />' : '';
                    $vap  = ($rs->fields['vap'] == '10') ? '<img src="images/ceklist.gif" />' : '';
                    $pleb = ($rs->fields['pleb'] == '11') ? '<img src="images/ceklist.gif" />' : '';
                    $hap  = ($rs->fields['hap'] == '12') ? '<img src="images/ceklist.gif" />' : '';
                    $dekub= ($rs->fields['dekub'] == '13') ? '<img src="images/ceklist.gif" />' : '';
                    $iber = ($rs->fields['iber'] == '3') ? '<img src="images/ceklist.gif" />' : '';
                    $op   = ($rs->fields['op'] == '14') ? '<img src="images/ceklist.gif" />' : '';
                    $ido  = ($rs->fields['ido'] == '15') ? '<img src="images/ceklist.gif" />' : '';
                }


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

                if ($rs->fields['op'] == '14')
                    $record2[$rs->fields['op']] += 1;

                if ($rs->fields['ido'] == '15')
                    $record2[$rs->fields['ido']] += 1;

                $record[$rs->fields['tgl']] .= '<tr>
                                        <td align="center">&nbsp;</td>
                                        <td align="center">'.$this->get_medical_record_id($data['pid']).'</td>
                                        <td>'.$data['nama_pasien'].'</td>
                                        <td align="center">'.$ivl.'</td>                                         <!-- IVL -->
                                        <td align="center">'.$pleb.'</td>                                        <!-- Pleb -->
                                        <td align="center">'.$cvl.'</td>                                         <!-- CVL -->
                                        <td align="center">'.$iadp.'</td>                                        <!-- IAD -->
                                        <td align="center">'.$uc.'</td>                                          <!-- UC -->
                                        <td align="center">'.$isk.'</td>                                         <!-- ISK -->
                                        <td align="center">'.$vent.'</td>                                        <!-- Vent -->
                                        <td align="center">'.$vap.'</td>                                         <!-- VAP -->
                                        <td align="center">'.$op.'</td>                                          <!-- OP -->
                                        <td align="center">'.$ido.'</td>                                         <!-- IDO -->
                                        <td align="center">'.$iber.'</td>                                        <!-- Tirah Baring -->
                                        <td align="center">'.$hap.'</td>                                         <!-- HAP -->
                                        <td align="center">'.$dekub.'</td>                                       <!-- Dekub -->
                                        <td>'.$data['Keterangan_ab'].'</td>                                      <!-- AB -->
                                        <td>'.$kultur_display.'</td>                                       <!-- Hasil Kultur -->
                                        <td>'.$data['diagnosa'].'</td>                                           <!-- ICD10 -->
                                        <td>'.$data['diagnosa_freetext'].'</td>                                  <!-- ICD10 Freetext -->
                                    </tr>';

                $rs->MoveNext();
            }

            $day = @intval(date('t', strtotime("01-".$m."-".$y)));  
            for ($i = 1; $i <= $day; $i++) {
                $d = ($i < 10) ? "0".$i : $i;
                $tgl = $y.'-'.$m.'-'.$d;
                $tgl = ($is_excel=='yes' || $is_print=='yes') ? $dp->dbtstamp2stringina($tgl) : '<a href="#" onclick="viewData(\''.$room_id.'\', \''.$tgl.'\')" title="Lihat Data">'.$dp->dbtstamp2stringina($tgl).'</a>';

                $tr_tgl = '<tr><td colspan="22" style="mso-number-format:\'\@\';"><b style="margin-left: 30px;">'.$tgl.'</b></td></tr>';
                if ($record[$i])
                    $tr_tgl .= $record[$i];

                $tpl->assignDynamic('row', array(
                    'TR_TGL'    => $tr_tgl,
                ));

                $tpl->parseConcatDynamic('row');
            }

            // $tr_sub = '<tr><td align="right" colspan="3"><b style="margin-left: 30px;">'.$base->getLang('SUBTOTAL').'</b></td>';
            // foreach ($subheader as $k => $v) {
            //     $totalsub = ($record2[$k]) ? $record2[$k] : 0;
            //     $tr_sub .= '<td align="center">'.$totalsub.'</td>';
            // }
            $tr_sub = '<tr><td align="right" colspan="3"><b style="margin-left: 30px;">'.$base->getLang('SUBTOTAL').'</b></td>';

            // Hitung manual untuk setiap kolom yang ingin ditampilkan
             $ivl_total = isset($record2[4]) ? $record2[4] : 0;
            $pleb_total = isset($record2[11]) ? $record2[11] : 0;
            $cvl_total = isset($record2[5]) ? $record2[5] : 0;
            $iadp_total = isset($record2[8]) ? $record2[8] : 0;
            $uc_total = isset($record2[6]) ? $record2[6] : 0;
            $isk_total = isset($record2[9]) ? $record2[9] : 0;
            $vent_total = isset($record2[7]) ? $record2[7] : 0;
            $vap_total = isset($record2[10]) ? $record2[10] : 0;
            $op_total = isset($record2[14]) ? $record2[7] : 0;
            $ido_total = isset($record2[15]) ? $record2[14] : 0;
            $tibar_total = isset($record2[3]) ? $record2[3] : 0;
            $hap_total = isset($record2[12]) ? $record2[15] : 0;
            $dekub_total = isset($record2[13]) ? $record2[13] : 0;

            $tr_sub .= '
                <td align="center">'.$ivl_total.'</td>      <!-- IVL -->
                <td align="center">'.$pleb_total.'</td>     <!-- Pleb -->
                <td align="center">'.$cvl_total.'</td>      <!-- CVL -->
                <td align="center">'.$iadp_total.'</td>     <!-- IAD -->
                <td align="center">'.$uc_total.'</td>       <!-- UC -->
                <td align="center">'.$isk_total.'</td>      <!-- ISK -->
                <td align="center">'.$vent_total.'</td>     <!-- Vent -->
                <td align="center">'.$vap_total.'</td>      <!-- VAP -->
                <td align="center">'.$ido_total.'</td>     <!-- IDO -->
                <td align="center">'.$op_total.'</td>      <!-- OP -->
                <td align="center">'.$tibar_total.'</td>      <!-- TIBAR -->
                <td align="center">'.$hap_total.'</td>      <!-- HAP -->
                <td align="center">'.$dekub_total.'</td>    <!-- Dekub -->
            ';

            $tr_sub .= '<td align="center" colspan="3">&nbsp;</td>
                        <td align="center">'.$totaltb.'</td>
                        </tr>';
            

            $pleb_ivl = ($ivl_total > 0) ? round(($pleb_total/$ivl_total)*1000, 2) : 0;
            $iad_cvl = ($cvl_total > 0) ? round(($iadp_total/$cvl_total)*1000, 2) : 0;
            $isk_uc = ($uc_total > 0) ? round(($isk_total/$uc_total)*1000, 2) : 0;
            $vap_vent = ($vent_total > 0) ? round(($vap_total/$vent_total)*1000, 2) : 0;
            $ido_op = ($op_total > 0) ? round(($ido_total/$op_total)*100, 2) : 0;
            $hap_tibar = ($tibar_total > 0) ? round(($hap_total/$tibar_total)*1000, 2) : 0;
            $dekub_tibar = ($tibar_total > 0) ? round(($dekub_total/$tibar_total)*1000, 2) : 0;

            $tr_calculation = '<tr><td align="right" colspan="3"><b style="margin-left: 30px;">HASIL PERHITUNGAN</b></td>
                <td align="center" colspan="2">Pleb/IVL: '.number_format($pleb_ivl, 2).'‰</td>  <!-- (pleb/ivl)*1000 -->
                <td align="center" colspan="2">IAD/CVL: '.number_format($iad_cvl, 2).'‰</td>    <!-- (iad/cvl)*1000 -->
                <td align="center" colspan="2">ISK/UC: '.number_format($isk_uc, 2).'‰</td>     <!-- (isk/uc)*1000 -->
                <td align="center" colspan="2">VAP/VENT: '.number_format($vap_vent, 2).'‰</td>   <!-- (vap/vent)*1000 -->
                <td align="center" colspan="2">IDO/OP: '.number_format($ido_op, 2).'%</td>     <!-- (ido/op)*1000 -->
                <td align="center" colspan="2">HAP/TIBAR: '.number_format($hap_tibar, 2).'‰</td>              <!-- (hap/tibar)*1000 -->
                <td align="center" colspan="2">DEKUB/TIBAR: '.number_format($dekub_tibar, 2).'‰</td>            <!-- (dekub/tibar)*1000 -->
                <td align="center" colspan="5">&nbsp;</td>
            </tr>';

            $this->_infors($base, $tpl);
            $tr_total = '<tr><td colspan="22"><b style="margin-left: 30px;">TOTAL PASIEN : '.$total_pasien.'</b></td></tr>';
            $tpl->assign(array(
                'TITLE'     => $base->getLang('Survelans Rawat Inap'),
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
                'TR_CALC'   => $tr_calculation,
                'SID'       => MYSID,
            ));

            $this->tpl = $tpl;
        } /*}}}*/

        function _get_patient_autofill_data($base, $regpid) {

            

            $data = array(
                'ab' => array(),
                'diagnosa' => array(),
                'diagnosa_freetext' => array()
            );

            // Query untuk AB
            $sql = "SELECT select d.nama_barang from transaksi t join transaksi_d d on (t.kode_trans = d.kode_trans ) WHERE noreg = '$regpid'";
            $rs = $this->base->dbQuery($sql);
            while (!$rs->EOF) {
                $data['nama_barang'][] = $rs->fields; // Sesuaikan dengan field yang diperlukan
                $rs->MoveNext();
            }

            // Query untuk diagnosa
            $sql = "SELECT i.kode || ' - ' || i.nama as icd10 FROM patient_icd p 
                    LEFT JOIN icd10 i ON (p.icdid = i.icdid) 
                    WHERE p.regpid = $regpid";
            $rs = $this->base->dbQuery($sql);
            while (!$rs->EOF) {
                $data['diagnosa'][] = $rs->fields['icd10'];
                $rs->MoveNext();
            }

            // Query untuk diagnosa_freetext
            $sql = "SELECT assesment FROM kunjungan_dokter WHERE regpid = $regpid";
            $rs = $this->base->dbQuery($sql);
            while (!$rs->EOF) {
                $data['diagnosa_freetext'][] = $rs->fields['assesment'];
                $rs->MoveNext();
            }

            return $data;
        }

        function sub_mutu_list_ppi_sh_add ($base) /*{{{*/
        {
           //if ($this->S['userdata']->pid == 1) $base->db->debug = true;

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
            $hasil_kultur_locid = $this->get_var('hasil_kultur_locid', array());
            $hasil_kultur_kuman = $this->get_var('hasil_kultur_kuman', array());
            $diagnosa = $this->get_var('diagnosa',array());
            $tibar = $this->get_var('tibar',array());
            $mlpid_hapus = $this->get_var('mlpid_hapus');
            $mlpid = $this->get_var('mlpid');
            $userid = $this->S['userdata']->pid;
            $act = $this->get_var('act');
            $status = $this->get_var('status');
            $diagnosa_freetext = $this->get_var('diagnosa_freetext',array());
            $regpid = $this->get_var('regpid'); 

            $hasil_kultur_locid = $this->get_var('hasil_kultur_locid', array());
            $hasil_kultur_kuman = $this->get_var('hasil_kultur_kuman', array());


            // Start - Penambahan R_2166
           $jak_op = $this->get_var('jak_op',array());
           $ki_ido = $this->get_var('ki_ido',array());
            // END 

            if ($act) {
                $base->db->BeginTrans();
                                
           /* if ($mlpid_hapus != '0') {
            $sqli[] = "UPDATE mutu_list_ppi SET is_show = 'f', modify_time = NOW(), modify_id = $userid WHERE mlpid IN ($mlpid_hapus)";
                    $sqli[] = "UPDATE mutu_list_ppi_d SET is_show = 'f' WHERE mlpid IN ($mlpid_hapus)";
            }*/

            if ($mlpid_hapus != '0') {
                $sqli[] = "UPDATE mutu_list_ppi SET is_show = 'f', modify_time = NOW(), modify_id = $userid 
                        WHERE mlpid IN ($mlpid_hapus) 
                        AND DATE(tanggal) = '$tanggal'
                        AND room_id = '$room_id'";
                $sqli[] = "UPDATE mutu_list_ppi_d SET is_show = 'f' 
                        WHERE mlpid IN ($mlpid_hapus)
                        AND mlpid IN (
                            SELECT mlpid FROM mutu_list_ppi 
                            WHERE DATE(tanggal) = '$tanggal' AND room_id = '$room_id'
                        )";
            }

                if ($status == '') {
          if(is_array($pid)) {
                    foreach ($pid as $k => $v) {
                        $colom = array(
                            'pid'           => $v,
                            'nama_pasien'   => $nama_pasien[$k],
                            'Keterangan_ab' => $ket_ab[$k],
                            'hasil_kultur_locid'  => $hasil_kultur_locid[$k],
                            'hasil_kultur_kuman'  => $hasil_kultur_kuman[$k],
                            'diagnosa'      => $diagnosa[$k],
                            'diagnosa_freetext'      => $diagnosa_freetext[$k],
                            'regpid' => $regpid[$k]
                        );

                        $data_rec['ppi_sh'] = $colom;
                        $data = serialize($data_rec);

                        /*if ($mlpid[$k] <> 0) {
                           $sqli[] = "UPDATE mutu_list_ppi SET is_show = 'f', modify_time = NOW(), modify_id = $userid WHERE mlpid = ".$mlpid[$k];
                           $sqli[] = "UPDATE mutu_list_ppi_d SET is_show = 'f' WHERE mlpid = ".$mlpid[$k];
                        }*/

                        if ($mlpid[$k] <> 0) {
                            $sqli[] = "UPDATE mutu_list_ppi SET is_show = 'f', modify_time = NOW(), modify_id = $userid 
                                    WHERE mlpid = ".$mlpid[$k]."
                                    AND DATE(tanggal) = '$tanggal'
                                    AND room_id = '$room_id'"; 
                            $sqli[] = "UPDATE mutu_list_ppi_d SET is_show = 'f' 
                                    WHERE mlpid = ".$mlpid[$k];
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

                        if ($jak_op[$v][0] == 14)
                            $sqli[] = "INSERT INTO mutu_list_ppi_d (mlpid, mmpid, jumlah)
                                        VALUES (CURRVAL('mutu_list_ppi_mlpid_seq'), ".$jak_op[$v][0].", 1)";

                        if ($ki_ido[$v][0] == 15)
                            $sqli[] = "INSERT INTO mutu_list_ppi_d (mlpid, mmpid, jumlah)
                                        VALUES (CURRVAL('mutu_list_ppi_mlpid_seq'), ".$ki_ido[$v][0].", 1)";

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
            $sql = "SELECT b.mmpid, b.nama_ppi, COUNT(a.mmpid) AS col, 0 AS row, b.is_header FROM mutu_mst_ppi a, mutu_mst_ppi b WHERE b.mmpid = a.parent_mmpid  AND a.is_aktif IS TRUE GROUP BY b.mmpid, b.nama_ppi, b.is_header
                    UNION
                    SELECT mmpid, nama_ppi, 0 AS col, 2 AS row, is_header FROM mutu_mst_ppi WHERE mmpid = 3
                    UNION
                    SELECT mmpid, nama_ppi, 0 AS col, 0 AS row, is_header FROM mutu_mst_ppi WHERE is_header IS FALSE and is_aktif is true ORDER BY mmpid";
            $rs = $base->dbQuery($sql);

            while (!$rs->EOF) {
                if ($rs->fields['is_header'] == 't') {
                    if ($rs->fields['row'] <> 0)
                        $header .= '<th rowspan="2">'.$base->getLang('Keterangan').'</th>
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
                        SUM(aa.isk) AS isk, SUM(aa.vap) AS vap, SUM(aa.pleb) AS pleb, SUM(aa.hap) AS hap, SUM(aa.dekub) AS dekub, SUM(aa.iber) AS iber,
                        SUM(aa.op) AS op, SUM(aa.ido) AS ido
                    FROM (SELECT a.mlpid, a.room_id, DATE_PART('day', a.tanggal) AS tgl, a.data, (CASE WHEN b.mmpid = 4 THEN b.mmpid ELSE 0 END) AS ivl,
                            (CASE WHEN b.mmpid = 5 THEN b.mmpid ELSE 0 END) AS cvl, (CASE WHEN b.mmpid = 6 THEN b.mmpid ELSE 0 END) AS uc,
                            (CASE WHEN b.mmpid = 7 THEN b.mmpid ELSE 0 END) AS vent, (CASE WHEN b.mmpid = 8 THEN b.mmpid ELSE 0 END) AS iadp,
                            (CASE WHEN b.mmpid = 9 THEN b.mmpid ELSE 0 END) AS isk, (CASE WHEN b.mmpid = 10 THEN b.mmpid ELSE 0 END) AS vap,
                            (CASE WHEN b.mmpid = 11 THEN b.mmpid ELSE 0 END) AS pleb, (CASE WHEN b.mmpid = 12 THEN b.mmpid ELSE 0 END) AS hap,
                            (CASE WHEN b.mmpid = 13 THEN b.mmpid ELSE 0 END) AS dekub, (CASE WHEN b.mmpid = 3 THEN b.mmpid ELSE 0 END) AS iber,
                            (CASE WHEN b.mmpid = 14 THEN b.mmpid ELSE 0 END) AS op, (CASE WHEN b.mmpid = 15 THEN b.mmpid ELSE 0 END) AS ido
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
                    'VKET_AB'            => implode('<br>', array_map('trim', explode(',', $data['Keterangan_ab']))),
                    'VHAS_KULTUR_LOCID'  => $data['hasil_kultur_locid'],
                    'VHAS_KULTUR_KUMAN'  => $data['hasil_kultur_kuman'],
                    'VDIAG'              => implode('<br>', array_map('trim', explode(',', $data['diagnosa']))),
                    'VTIBAR'        => $rs->fields['iber'],
                    'VJAK_OP'        => $rs->fields['op'],
                    'VKID_IDO'        => $rs->fields['ido'],
                    'VDIAG_FREE'         => implode('<br>', array_map('trim', explode(',', $data['diagnosa_freetext']))),
                    'VREGPID'          => $data['regpid'],
                    'VHAS_KULTUR_LOCID' => $data['hasil_kultur_locid'],
                    'VHAS_KULTUR_KUMAN' => $data['hasil_kultur_kuman'],

                ));

                $tpl->parseConcatDynamic('row');
                $rs->MoveNext();
            }

            $tpl->assign(array(
                'VMLPID_LAST'    => $mlpid,
                'TITLE'     => $base->getLang('LIHAT SURVEILANS HARIAN '.$room_id),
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
                                'VNO'       => $no++,
                                'MMPID' => $rs->fields['mmpid'],
                                'VVARIABLE' => $rs->fields['nama_ppi'],
                                'VIS_AKTIF' => $rs->fields['is_aktif'],
                                'VIS_HEADER'    => ($rs->fields['is_header'] == 't') ? $base->getLang('Ya'): $base->getLang('Tidak'),
                                'VIS_MANUAL'    => ($rs->fields['is_manual'] == 't') ? $base->getLang('Ya'): $base->getLang('Tidak'),
                                'VNO_URUT'  => $rs->fields['no_urut'],
                                'EDIT'  => $btn_edit,
                                'DELETE'    => $btn_delete,
                            ));
                            $tpl->parseConcatDynamic('row');
                            $rs->moveNext();
                        }
                    }
                    
                    $tpl->assign(array(      
                        'SID'                   => MYSID,
                        'VAR'                   => $var,
                        'CHK_STATUS0'           => $chk_status0,
                        'CHK_STATUS1'           => $chk_status1,
                        'CHK_STATUS2'           => $chk_status2,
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
                        $rec['modify_id'] = $this->S['userdata']->pid;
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
                            $rec['modify_id'] = $this->S['userdata']->pid;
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
                            $rec['create_id'] = $this->S['userdata']->pid;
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
                        'SID'                 => MYSID,
                        'ACT'                   => $act,
                        'MMPID'             => $mmpid,
                        'VAR'                 => $var,                      
                        'CHK_STATUS_T'  => ($is_aktif=='t') ? "checked='checked'": "",
                        'CHK_STATUS_F'  => ($is_aktif=='f') ? "checked='checked'": "",
                        'CHK_HEAD_T'      => ($is_header=='t') ? "checked='checked'": "",
                        'CHK_HEAD_F'      => ($is_header=='f') ? "checked='checked'": "",
                        'CHK_MANUAL_T'  => ($is_manual=='t') ? "checked='checked'": "",
                        'CHK_MANUAL_F'  => ($is_manual=='f') ? "checked='checked'": "",
                        'VNO_URURT'         => $no_urut,
                    ));
                    
                    $this->tpl = $tpl;
                } /*}}}*/

        function sub_mutu_list_ppi_sh_inap ($base) /*{{{*/
        {
            #if ($this->S['userdata']->pid == 1) $base->db->debug = true;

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
            #if ($this->S['userdata']->pid == 1) $base->db->debug = true;

            $tpl = $base->_get_tpl('mutu_list_ppi_sh_inap_add.html');

            $dp = New Dateparse;
            $tpl->defineDynamicBlock('row');
            $mmpid = @intval($this->get_var('mmpid'));
            $room_id = $this->get_var('room_id');
            $tgl = $this->get_var('tgl', date('d-m-Y'));
            $mlpid = @intval($this->get_var('mlpid'));
            $mlpdid = @intval($this->get_var('mlpdid'));
            $jumlah = @intval($this->get_var('jumlah'));
            $userid = $this->S['userdata']->pid;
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
            #if ($this->S['userdata']->pid == 1) $base->db->debug = true;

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
                    WHERE a.type = 5 AND a.is_show IS TRUE AND TO_CHAR(a.tanggal, 'MM-YYYY') = '$bulan-$y'
                        --AND DATE(a.tanggal) BETWEEN '$tgl1' AND '$tgl2'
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
                    'VJOP_S'    => $data['jo_5'],
                    'VAS_1'     => ($data['asa_score'] == 1) ? '<img src="images/ceklist.gif" />' : '',
                    'VAS_2'     => ($data['asa_score'] == 2) ? '<img src="images/ceklist.gif" />' : '',
                    'VAS_3'     => ($data['asa_score'] == 3) ? '<img src="images/ceklist.gif" />' : '',
                    'VAS_4'     => ($data['asa_score'] == 4) ? '<img src="images/ceklist.gif" />' : '',
                    'VAS_5'     => ($data['asa_score'] == 5) ? '<img src="images/ceklist.gif" />' : '',
                    'IR'    => $data['ir'],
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
                //'TITLE'     => $base->getLang('Formulir Survelans Harian Infeksi Luka Daerah Operasi ( IDO ) Rawat Inap'),
                'TITLE'     => $base->getLang('Surveilan Hias Kamar Bedah'),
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
            #if ($this->S['userdata']->pid == 1) $base->db->debug = true;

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
            $jo_5 = $this->get_var('jo_5');
            $as_1 = $this->get_var('as_1');
            $as_2 = $this->get_var('as_2');
            $as_3 = $this->get_var('as_3');
            $as_4 = $this->get_var('as_4');
            $as_5 = $this->get_var('as_5');
            $ascore = $this->get_var('ascore');
            $lp_1 = $this->get_var('lp_1');
            $lp_2 = $this->get_var('lp_2');
            $lp_score = $this->get_var('lp_score');
            $ir = $this->get_var('ir');
            $ab_prof = $this->get_var('ab_prof');
            $ab_ter = $this->get_var('ab_te');
            $mlpid = $this->get_var('mlpid');
            $userid = $this->S['userdata']->pid;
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
                        'jo_5'          => $jo_5[$k],
                        'asa_score'     => $asa_score,
                        'ascore'        => $ascore[$k],
                        'lp_jam'        => $lp_jam,
                        'lp_score'      => $lp_score[$k],
                        'ir'      => $ir[$k],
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
                    'VJO_S'         => $data['jo_5'],
                    'VASA_SCORE'    => $data['asa_score'],
                    'VAS_SCORE'     => $data['ascore'],
                    'VLP'           => $data['lp_jam'],
                    'VLP_SCORE'     => $data['lp_score'],
                    'VIR'     => $data['ir'],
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
            #if ($this->S['userdata']->pid == 1) $base->db->debug = true;

            $mlpid = $this->get_var('mlpid');
            $userid = $this->S['userdata']->pid;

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
            #if ($this->S['userdata']->pid == 1) $base->db->debug = true;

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
            #if ($this->S['userdata']->pid == 1) $base->db->debug = true;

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
                    $sql = "UPDATE mutu_skp_list SET is_show = 'f', modify_time = NOW(), modify_id = {$this->S['userdata']->pid} WHERE mslid = ".$mslid;
                    $ok = $base->dbQuery($sql);
                }

                $record = array();
                $record['mmsid'] = $mmsid;
                $record['tanggal'] = $tgl;
                $record['room_id'] = $room_id;
                $record['jumlah'] = $this->get_var('jumlah');
                $record['create_id'] = $record['modify_id'] = $this->S['userdata']->pid;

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
            //if ($this->S['userdata']->pid == 1) $base->db->debug = true;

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
            #if ($this->S['userdata']->pid == 1) $base->db->debug = true;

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
                    $sql = "UPDATE mutu_list_ikp SET is_show = 'f', mliid_old = $mliid, modify_time = NOW(), modify_id = {$this->S['userdata']->pid} WHERE mliid = ".$mliid;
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
                $record['create_id'] = $record['modify_id'] = $this->S['userdata']->pid;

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
                'NURSE_ID'      => $this->S['userdata']->pid,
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
            #if ($this->S['userdata']->pid == 1) $base->db->debug = true;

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
            #if ($this->S['userdata']->pid==1) $base->db->debug = true;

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
            #if ($this->S['userdata']->pid == 1) $base->db->debug = true;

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
                    $sql = "UPDATE mutu_list_kmkp SET is_show = 'f', modify_time = NOW(), modify_id = {$this->S['userdata']->pid} WHERE mlkid = ".$mlkid;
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
                $record['create_id'] = $record['modify_id'] = $this->S['userdata']->pid;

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
            #if ($this->S['userdata']->pid == 1) $base->db->debug = true;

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
                $userid = $this->S['userdata']->pid;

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
            #if ($this->S['userdata']->pid == 1) $base->db->debug = true;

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
                    $sql = "UPDATE mutu_list_kmkp SET is_show = 'f', modify_time = NOW(), modify_id = {$this->S['userdata']->pid} WHERE mlkid = ".$mlkid;
                    $ok = $base->dbQuery($sql);
                }

                $record = array();
                $record['mmkid'] = $mmkid;
                $record['tanggal'] = $tgl;
                $record['room_id'] = $room_id;
                $record['jumlah'] = $this->get_var('jumlah');
                $record['create_id'] = $record['modify_id'] = $this->S['userdata']->pid;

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
            #if ($this->S['userdata']->pid == 1) $base->db->debug = true;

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
           //if ($this->S['userdata']->pid == 1) $base->db->debug = true;

            $tpl = $base->_get_tpl('mutu_searchPasien.html');

            $dp = New Dateparse;
            $tpl->defineDynamicBlock('row');
            $key = $this->get_var('key');
            $room = $this->get_var('room');
            $from = $this->get_var('from');
            $bulan = $this->get_var('bulan');
            $ceklis = $this->get_var('ceklis');
            $tahun  = $this->get_var('yy'); 
            $klinik = $this->get_var('klinik');
            $dokter = $this->get_var('dokter');
            $tanggal = $this->get_var('tanggal');
	    //$tgl1 = $this->get_var('tgl1', date('d-m-Y'));
            $tgl1_raw = $this->get_var('tgl1', '');
            $tgl2_raw = $this->get_var('tgl2', '');

            $tgl2 = ($tgl2_raw != '') ? $tgl2_raw : date('d-m-Y');

            if ($room == 'ICU' || $room == 'NICU' || $room == 'PICU' || $from == 'harian') {
                $tgl1 = ($tgl1_raw != '') 
                    ? $tgl1_raw 
                    : date('d-m-Y', strtotime('-1 month', strtotime($tgl2)));
            } else {
                $tgl1 = ($tgl1_raw != '') ? $tgl1_raw : date('d-m-Y');
            }

            $klinik = $this->get_var('klinik', '', 'txt');
            $norm	        = trim($this->get_var('norm', '', 'txt'));
            $pid		= str_replace("-","",$norm);
		    $noreg	      = trim($this->get_var('noreg', '', 'txt'));	
		    $nama_pasien	= $this->get_var('nama_pasien', '', 'txt');	
            $status_pasien = $this->get_var('status_pasien', 'aktif', 'txt');
           
             
            $rs_klinik = $base->dbQuery("select name_formal,did 
                                        from department 
                                        WHERE is_del != 't' AND did NOT IN (6,10,29, 66, 57, 67, 23, 316, 81, 27, 26, 301, 302, 77, 54, 10, 97, 308, 309, 310, 307, 306)
                                        order by name_formal asc");
            $cb_klinik = $rs_klinik->getMenu2('klinik',$klinik,true,false,0,"class='textbox'");
            $rs_dokter = $base->dbQuery("select nama,pid  from list_dokter order by nama asc");
            $cb_dokter = $rs_dokter->getMenu2('dokter',$dokter,true,false,0,"class='textbox'");
            
            $tanggalakhir = ($tanggal != '')?$tanggal:date('d');
            $bulanakhir = ($bulan != '')?$bulan:date('m');
            $tahunakhir = ($tahun != '')?$tahun:date('Y');
            $tbt = "1-".$bulanakhir."-".$tahunakhir;
            $tanggalakhir = intval(date("t",strtotime($tbt)));
            $sqltanggal = ""; 
            for($i = 1;$i <= $tanggalakhir;$i++){
                $sqltanggal .= "SELECT $i , $i";
                if($tanggalakhir == $i){
                  $sqltanggal .= "";
                }else{
                  $sqltanggal .= " UNION ALL ";
                }
            }
            $tanggalfix =($tanggalakhir <= $tanggal)?$tanggalakhir:$tanggal;
            $tanggal = $tanggalfix; 
            $tanggalbulantahun = $tanggalfix."-".$bulanakhir."-".$tahunakhir;
            $rs_tanggal = $base->dbQuery($sqltanggal);
            $cb_tanggal = $rs_tanggal->getMenu2('tanggal',$tanggal,true,false,0,"class='textbox'");

            $cb_status = '<select name="status_pasien" class="textbox">
                            <option value="">-- Semua --</option>
                            <option value="aktif" '.($status_pasien=='aktif'?'selected':'').'>Aktif</option>
                            <option value="nonaktif" '.($status_pasien=='nonaktif'?'selected':'').'>Non Aktif</option>
                        </select>';

             
            $tpl->assign(array(
                'CMBKLINIK' =>$cb_klinik,
                'CMBDOKTER' =>$cb_dokter,
                'CMBTANGGAL' => $cb_tanggal,
                'VTGL1' => ($tgl1 != '') ? $tgl1 : date('d-m-Y'),
                'VTGL2' => ($tgl2 != '') ? $tgl2 : date('d-m-Y'),
                'NORM'    		=> $norm,
			    'NOREG'    		=> $noreg,
			    'NAMAPASIEN'  => $nama_pasien,
                'CMBSTATUS' => $cb_status,
            ));
            $addSQL = '';
            if ($key)
                $addSQL = " AND (LOWER(b.pid) LIKE lower('%".$key."%') OR LOWER(c.name_real) LIKE LOWER('%".$key."%'))";

            if ($room)
                $addSQL .= " AND d.room_prefix = '$room'";

            if ($dokter)
                $addSQL .= " AND b.doctor_id = '$dokter'";

            if ($klinik)
                $addSQL .= " AND b.current_dept_nr = '$klinik'";

            if($pid) 
                $addSQL .= " AND b.pid='$pid'";
		    if($noreg) 
                $addSQL .= " AND b.no_reg='$noreg'";
		    if($nama_pasien) 
                $addSQL  .= " AND (upper(c.name_real) like upper('%$nama_pasien%') OR  upper(b.nama_bebas) like upper('%$nama_pasien%'))  ";

            if ($tanggal != '' && $bulan != ''){
                $addSQLx = " AND date(b.reg_date) = date('$tanggalbulantahun')";
            }else{
              if ($bulan != ''){
                $addSQLx = " AND date_part('month',date(b.reg_date)) = ".$bulan." AND date_part('year',date(b.reg_date)) = ".$tahun;
              }else{
                $addSQLx = '';
              }
            }

            if ($status_pasien == 'aktif') {
                if ($room == 'ICU' || $room == 'NICU' || $room == 'PICU') {
                    $addSQL .= " AND a.is_discharged IS FALSE";
                } else {
                    $addSQL .= " AND b.is_discharged IS FALSE";
                }
            }
            else if ($status_pasien == 'nonaktif') {
                $addSQL .= " AND a.is_discharged IS TRUE";
                if ($room == 'ICU' || $room == 'NICU' || $room == 'PICU') {
                    $addSQL .= " AND a.is_discharged IS TRUE";
                } else {
                    $addSQL .= " AND b.is_discharged IS TRUE";
                }
            }

            // echo $bulan;

        if ($from == 'ido')
                $addSQL .= " AND b.current_dept_nr IN (5,9, 18, 250, 261, 299, 300, 304, 307, 309, 310)";

            if ($room == 'ICU' || $room == 'NICU' || $room == 'PICU')
                $sql = "SELECT a.pid, c.name_real, a.no_reg, a.reg_date, a.discharge_date, (CASE WHEN a.is_inpatient IS TRUE THEN 'IP' ELSE 'OP' END) AS type_kunjungan,
                            get_department_name(a.current_dept_nr) AS unit, (CASE WHEN a.is_inpatient IS TRUE THEN d.room_prefix ELSE 'RAWAT JALAN' END) AS hrid,
                            a.doctor_id, NULL AS tgl_operasi, NULL AS diagnosa, NULL AS jenis_op, NULL AS orrid, NULL AS room_op, a.regpid
                        FROM regpatient a
                        INNER JOIN vhotel_allbed d ON d.hbid = a.current_bed_nr
                        INNER JOIN person c ON c.pid = a.pid
                        WHERE a.is_inpatient IS TRUE 
                        AND DATE(a.reg_date) BETWEEN '$tgl1' AND '$tgl2'
                        $addSQL
                        ORDER BY DATE(a.reg_date) DESC";
            else
                if ($ceklis == 't') {
                     $sql = "
                               SELECT b.pid, c.name_real, c.addr_str1 AS alamat, b.no_reg, b.reg_date, b.discharge_date, (CASE WHEN b.is_inpatient IS TRUE THEN 'IP' ELSE 'OP' END) AS type_kunjungan,
                                                get_department_name(b.current_dept_nr) AS unit, (CASE WHEN b.is_inpatient IS TRUE THEN
                                                    (SELECT room_prefix FROM hotel_room WHERE room_prefix = d.room_prefix GROUP BY room_prefix)
                                                ELSE
                                                    'RAWAT JALAN'
                                                END) AS hrid, b.doctor_id, a.tgl_operasi, AGE(c.date_birth) AS usia, (CASE WHEN c.sex = 'm' THEN 'Laki - Laki' ELSE 'Perempuan' END) AS sex,
                                                date_part('day', DATE(b.discharge_date)::timestamp - DATE(b.reg_date)::timestamp) AS lama_rawat, a.log_operasi AS diagnosa,
                                    a.program_ok AS jenis_op, a.orrid, e.room_name AS room_op, b.regpid
                                            FROM or_order a
                                            INNER JOIN regpatient b ON (b.regpid = a.regpid)
                                            INNER JOIN person c ON (c.pid = b.pid)
                                            LEFT JOIN vhotel_allbed d ON (b.current_bed_nr = d.hbid)
                                            LEFT JOIN or_room e ON (a.orrid=e.orrid)
                                            WHERE 1 = 1 DATE(a.reg_date) BETWEEN '$tgl1' AND '$tgl2'
                                            $addSQL $addSQLx
                                            ORDER BY DATE(b.reg_date) DESC, DATE(a.tgl_operasi) DESC 
                            ";
                }else{
                $sql = "SELECT aa.* FROM 
                        (
                            (
                               SELECT b.pid, c.name_real, c.addr_str1 AS alamat, b.no_reg, b.reg_date, b.discharge_date, (CASE WHEN b.is_inpatient IS TRUE THEN 'IP' ELSE 'OP' END) AS type_kunjungan,
                                                get_department_name(b.current_dept_nr) AS unit,b.current_dept_nr as dept, (CASE WHEN b.is_inpatient IS TRUE THEN
                                                    (SELECT room_prefix FROM hotel_room WHERE room_prefix = d.room_prefix GROUP BY room_prefix)
                                                ELSE
                                                    'RAWAT JALAN'
                                                END) AS hrid, b.doctor_id, a.tgl_operasi, AGE(c.date_birth) AS usia, (CASE WHEN c.sex = 'm' THEN 'Laki - Laki' ELSE 'Perempuan' END) AS sex,
                                                date_part('day', DATE(b.discharge_date)::timestamp - DATE(b.reg_date)::timestamp) AS lama_rawat, a.log_operasi AS diagnosa,
                                    a.program_ok AS jenis_op, a.orrid, e.room_name AS room_op, b.regpid
                                            FROM or_order a
                                            INNER JOIN regpatient b ON (b.regpid = a.regpid)
                                            INNER JOIN person c ON (c.pid = b.pid)
                                            LEFT JOIN vhotel_allbed d ON (b.current_bed_nr = d.hbid)
                                            LEFT JOIN or_room e ON (a.orrid=e.orrid)
                                            WHERE 1 = 1 --AND b.is_discharged IS FALSE 
                                            AND DATE(b.reg_date) BETWEEN '$tgl1' AND '$tgl2'
                                            $addSQL $addSQLx
                                            ORDER BY DATE(b.reg_date) DESC, DATE(a.tgl_operasi) DESC 
                            )
                            UNION ALL
                            (
                                SELECT b.pid, c.name_real, c.addr_str1 AS alamat, b.no_reg, b.reg_date, b.discharge_date, (CASE WHEN b.is_inpatient IS TRUE THEN 'IP' ELSE 'OP' END) AS type_kunjungan,
                                            get_department_name(b.current_dept_nr) AS unit,b.current_dept_nr as dept, (CASE WHEN b.is_inpatient IS TRUE THEN
                                                (SELECT room_prefix FROM hotel_room WHERE room_prefix = d.room_prefix GROUP BY room_prefix)
                                            ELSE
                                                'RAWAT JALAN'
                                            END) AS hrid, b.doctor_id, null as tgl_operasi, AGE(c.date_birth) AS usia, (CASE WHEN c.sex = 'm' THEN 'Laki - Laki' ELSE 'Perempuan' END) AS sex,
                                            date_part('day', DATE(b.discharge_date)::timestamp - DATE(b.reg_date)::timestamp) AS lama_rawat, null AS diagnosa,
                                        '' AS jenis_op, null as orrid, null AS room_op, b.regpid
                                        FROM regpatient b 
                                        INNER JOIN person c ON (c.pid = b.pid)
                                        LEFT JOIN vhotel_allbed d ON (b.current_bed_nr = d.hbid)
                                        WHERE 1 = 1 --AND b.is_discharged IS FALSE 
                                        AND DATE(b.reg_date) BETWEEN '$tgl1' AND '$tgl2'
                                        $addSQL $addSQLx
                                        ORDER BY DATE(b.reg_date) DESC
                            )
                        ) aa
                        GROUP BY aa.pid,aa.name_real,aa.alamat,aa.no_reg,aa.reg_date,aa.discharge_date,aa.type_kunjungan,aa.unit,aa.dept,aa.hrid,aa.doctor_id,aa.tgl_operasi,
                        aa.usia,aa.sex,aa.lama_rawat,aa.diagnosa,aa.jenis_op,aa.orrid,aa.room_op, aa.regpid";
                }

   //              $sql = "SELECT b.pid, c.name_real, c.addr_str1 AS alamat, b.no_reg, b.reg_date, b.discharge_date, (CASE WHEN b.is_inpatient IS TRUE THEN 'IP' ELSE 'OP' END) AS type_kunjungan,
   //                          get_department_name(b.current_dept_nr) AS unit, (CASE WHEN b.is_inpatient IS TRUE THEN
   //                              (SELECT room_prefix FROM hotel_room WHERE room_prefix = d.room_prefix GROUP BY room_prefix)
   //                          ELSE
   //                              'RAWAT JALAN'
   //                          END) AS hrid, b.doctor_id, a.tgl_operasi, AGE(c.date_birth) AS usia, (CASE WHEN c.sex = 'm' THEN 'Laki - Laki' ELSE 'Perempuan' END) AS sex,
   //                          date_part('day', DATE(b.discharge_date)::timestamp - DATE(b.reg_date)::timestamp) AS lama_rawat, a.log_operasi AS diagnosa,
            //     a.program_ok AS jenis_op, a.orrid, e.room_name AS room_op
   //                      FROM or_order a
   //                      INNER JOIN regpatient b ON (b.regpid = a.regpid)
   //                      INNER JOIN person c ON (c.pid = b.pid)
   //                      LEFT JOIN vhotel_allbed d ON (b.current_bed_nr = d.hbid)
            // LEFT JOIN or_room e ON (a.orrid=e.orrid)
   //                      WHERE 1 = 1 $addSQL
   //                      ORDER BY DATE(b.reg_date) DESC, DATE(a.tgl_operasi) DESC";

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
                    'VORRID'    => $rs->fields['orrid'],
                    'VROOM_OP'  => $rs->fields['room_op'],
                    'VREGPID'  => $rs->fields['regpid'],
                    'VDEPT'     => $rs->fields['dept'],
                ));

                $tpl->parseConcatDynamic('row');
                $rs->moveNext();
            }

            $rs_bulan = $base->dbQuery("SELECT 'Januari','1' 
                                    UNION ALL
                                    SELECT 'Februari','2'
                                    UNION ALL
                                    SELECT 'Maret','3'
                                    UNION ALL
                                    SELECT 'April','4'
                                    UNION ALL
                                    SELECT 'Mei','5'
                                    UNION ALL
                                    SELECT 'Juni','6'
                                    UNION ALL
                                    SELECT 'Juli','7'
                                    UNION ALL
                                    SELECT 'Agustus','8'
                                    UNION ALL
                                    SELECT 'September','9'
                                    UNION ALL
                                    SELECT 'Oktober','10'
                                    UNION ALL
                                    SELECT 'November','11'
                                    UNION ALL
                                    SELECT 'Desember','12'");
            $cb_bulan = $rs_bulan->getMenu2('bulan',$bulan,true,false,0,"class='textbox'");

            
            $now    = date("Y");
            $year   =  "<select name=yy style=' font-size:11px'>";
                $pilihan = '';
                for($thn=2018; $thn<=$now; $thn++){
                $pilih = '';
                if($thn==$this->get_var('yy')){
                  $pilih="selected";
                  $pilihan = $pilih;
                }elseif($this->get_var('tahun') =='' AND $thn == $now AND $pilihan == ''){ 
                  $pilih="selected";
                }else{
                  $pilih="";
                }
            $year    .= "<option value=$thn $pilih>$thn</option>";}
            $year    .= "</select>";

            $tpl->assign(array(
                'TITLE'     => $base->getLang('Cari Pasien Rawat'),
                'ceklis'     => $ceklis=='t'?'checked':'',
                'VROOMS'    => $room,
                'VBULAN'    => $cb_bulan,
                'VTAHUN'    => $year,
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
                'VFROM'     => $from,
                'PERIODE'   => $base->getLang('Periode'),
            ));

            $this->tpl = $tpl;
        } /*}}}*/

    function sub_searchPasien_xxx ($base) /*{{{*/
        {
            // if ($this->S['userdata']->pid == 1) $base->db->debug = true;

            $tpl = $base->_get_tpl('mutu_searchPasien.html');

            $dp = New Dateparse;
            $tpl->defineDynamicBlock('row');
            $key = $this->get_var('key');
            $room = $this->get_var('room');
            $from = $this->get_var('from');
            $ceklis = $this->get_var('ceklis');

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
                if ($ceklis == 't') {
                     $sql = "
                               SELECT b.pid, c.name_real, c.addr_str1 AS alamat, b.no_reg, b.reg_date, b.discharge_date, (CASE WHEN b.is_inpatient IS TRUE THEN 'IP' ELSE 'OP' END) AS type_kunjungan,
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
                                            WHERE 1 = 1 AND b.is_discharged IS FALSE $addSQL
                                            ORDER BY DATE(b.reg_date) DESC, DATE(a.tgl_operasi) DESC 
                            ";
                }else{
                $sql = "SELECT aa.* FROM 
                        (
                            (
                               SELECT b.pid, c.name_real, c.addr_str1 AS alamat, b.no_reg, b.reg_date, b.discharge_date, (CASE WHEN b.is_inpatient IS TRUE THEN 'IP' ELSE 'OP' END) AS type_kunjungan,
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
                                            WHERE 1 = 1 AND b.is_discharged IS FALSE $addSQL
                                            ORDER BY DATE(b.reg_date) DESC, DATE(a.tgl_operasi) DESC 
                            )
                            UNION ALL
                            (
                                SELECT b.pid, c.name_real, c.addr_str1 AS alamat, b.no_reg, b.reg_date, b.discharge_date, (CASE WHEN b.is_inpatient IS TRUE THEN 'IP' ELSE 'OP' END) AS type_kunjungan,
                                            get_department_name(b.current_dept_nr) AS unit, (CASE WHEN b.is_inpatient IS TRUE THEN
                                                (SELECT room_prefix FROM hotel_room WHERE room_prefix = d.room_prefix GROUP BY room_prefix)
                                            ELSE
                                                'RAWAT JALAN'
                                            END) AS hrid, b.doctor_id, null as tgl_operasi, AGE(c.date_birth) AS usia, (CASE WHEN c.sex = 'm' THEN 'Laki - Laki' ELSE 'Perempuan' END) AS sex,
                                            date_part('day', DATE(b.discharge_date)::timestamp - DATE(b.reg_date)::timestamp) AS lama_rawat, null AS diagnosa,
                                        '' AS jenis_op, null as orrid, null AS room_op
                                        FROM regpatient b 
                                        INNER JOIN person c ON (c.pid = b.pid)
                                        LEFT JOIN vhotel_allbed d ON (b.current_bed_nr = d.hbid)
                                        WHERE 1 = 1 AND b.is_discharged IS FALSE $addSQL
                                        ORDER BY DATE(b.reg_date) DESC
                            )
                        ) aa
                        GROUP BY aa.pid,aa.name_real,aa.alamat,aa.no_reg,aa.reg_date,aa.discharge_date,aa.type_kunjungan,aa.unit,aa.hrid,aa.doctor_id,aa.tgl_operasi,
                        aa.usia,aa.sex,aa.lama_rawat,aa.diagnosa,aa.jenis_op,aa.orrid,aa.room_op";
                }

   //              $sql = "SELECT b.pid, c.name_real, c.addr_str1 AS alamat, b.no_reg, b.reg_date, b.discharge_date, (CASE WHEN b.is_inpatient IS TRUE THEN 'IP' ELSE 'OP' END) AS type_kunjungan,
   //                          get_department_name(b.current_dept_nr) AS unit, (CASE WHEN b.is_inpatient IS TRUE THEN
   //                              (SELECT room_prefix FROM hotel_room WHERE room_prefix = d.room_prefix GROUP BY room_prefix)
   //                          ELSE
   //                              'RAWAT JALAN'
   //                          END) AS hrid, b.doctor_id, a.tgl_operasi, AGE(c.date_birth) AS usia, (CASE WHEN c.sex = 'm' THEN 'Laki - Laki' ELSE 'Perempuan' END) AS sex,
   //                          date_part('day', DATE(b.discharge_date)::timestamp - DATE(b.reg_date)::timestamp) AS lama_rawat, a.log_operasi AS diagnosa,
            //     a.program_ok AS jenis_op, a.orrid, e.room_name AS room_op
   //                      FROM or_order a
   //                      INNER JOIN regpatient b ON (b.regpid = a.regpid)
   //                      INNER JOIN person c ON (c.pid = b.pid)
   //                      LEFT JOIN vhotel_allbed d ON (b.current_bed_nr = d.hbid)
            // LEFT JOIN or_room e ON (a.orrid=e.orrid)
   //                      WHERE 1 = 1 $addSQL
   //                      ORDER BY DATE(b.reg_date) DESC, DATE(a.tgl_operasi) DESC";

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
                    'VORRID'    => $rs->fields['orrid'],
                    'VROOM_OP'  => $rs->fields['room_op'],
                ));

                $tpl->parseConcatDynamic('row');
                $rs->moveNext();
            }

            $tpl->assign(array(
                'TITLE'     => $base->getLang('Cari Pasien Rawat'),
                'ceklis'     => $ceklis=='t'?'checked':'',
                'VROOMS'    => $room,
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
        'VFROM'     => $from,
            ));

            $this->tpl = $tpl;
        } /*}}}*/

        function sub_searchPasien_xxxx ($base) /*{{{*/
        {
            // if ($this->S['userdata']->pid == 1) $base->db->debug = true;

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
                $sql = "SELECT aa.* FROM 
                        (
                            (
                               SELECT b.pid, c.name_real, c.addr_str1 AS alamat, b.no_reg, b.reg_date, b.discharge_date, (CASE WHEN b.is_inpatient IS TRUE THEN 'IP' ELSE 'OP' END) AS type_kunjungan,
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
                                            WHERE 1 = 1 AND b.is_discharged IS FALSE $addSQL
                                            ORDER BY DATE(b.reg_date) DESC, DATE(a.tgl_operasi) DESC 
                            )
                            UNION ALL
                            (
                                SELECT b.pid, c.name_real, c.addr_str1 AS alamat, b.no_reg, b.reg_date, b.discharge_date, (CASE WHEN b.is_inpatient IS TRUE THEN 'IP' ELSE 'OP' END) AS type_kunjungan,
                                            get_department_name(b.current_dept_nr) AS unit, (CASE WHEN b.is_inpatient IS TRUE THEN
                                                (SELECT room_prefix FROM hotel_room WHERE room_prefix = d.room_prefix GROUP BY room_prefix)
                                            ELSE
                                                'RAWAT JALAN'
                                            END) AS hrid, b.doctor_id, null as tgl_operasi, AGE(c.date_birth) AS usia, (CASE WHEN c.sex = 'm' THEN 'Laki - Laki' ELSE 'Perempuan' END) AS sex,
                                            date_part('day', DATE(b.discharge_date)::timestamp - DATE(b.reg_date)::timestamp) AS lama_rawat, null AS diagnosa,
                                        '' AS jenis_op, null as orrid, null AS room_op
                                        FROM regpatient b 
                                        INNER JOIN person c ON (c.pid = b.pid)
                                        LEFT JOIN vhotel_allbed d ON (b.current_bed_nr = d.hbid)
                                        WHERE 1 = 1 AND b.is_discharged IS FALSE $addSQL
                                        ORDER BY DATE(b.reg_date) DESC
                            )
                        ) aa
                        GROUP BY aa.pid,aa.name_real,aa.alamat,aa.no_reg,aa.reg_date,aa.discharge_date,aa.type_kunjungan,aa.unit,aa.hrid,aa.doctor_id,aa.tgl_operasi,
                        aa.usia,aa.sex,aa.lama_rawat,aa.diagnosa,aa.jenis_op,aa.orrid,aa.room_op";

   //              $sql = "SELECT b.pid, c.name_real, c.addr_str1 AS alamat, b.no_reg, b.reg_date, b.discharge_date, (CASE WHEN b.is_inpatient IS TRUE THEN 'IP' ELSE 'OP' END) AS type_kunjungan,
   //                          get_department_name(b.current_dept_nr) AS unit, (CASE WHEN b.is_inpatient IS TRUE THEN
   //                              (SELECT room_prefix FROM hotel_room WHERE room_prefix = d.room_prefix GROUP BY room_prefix)
   //                          ELSE
   //                              'RAWAT JALAN'
   //                          END) AS hrid, b.doctor_id, a.tgl_operasi, AGE(c.date_birth) AS usia, (CASE WHEN c.sex = 'm' THEN 'Laki - Laki' ELSE 'Perempuan' END) AS sex,
   //                          date_part('day', DATE(b.discharge_date)::timestamp - DATE(b.reg_date)::timestamp) AS lama_rawat, a.log_operasi AS diagnosa,
            //     a.program_ok AS jenis_op, a.orrid, e.room_name AS room_op
   //                      FROM or_order a
   //                      INNER JOIN regpatient b ON (b.regpid = a.regpid)
   //                      INNER JOIN person c ON (c.pid = b.pid)
   //                      LEFT JOIN vhotel_allbed d ON (b.current_bed_nr = d.hbid)
            // LEFT JOIN or_room e ON (a.orrid=e.orrid)
   //                      WHERE 1 = 1 $addSQL
   //                      ORDER BY DATE(b.reg_date) DESC, DATE(a.tgl_operasi) DESC";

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
                    'VORRID'    => $rs->fields['orrid'],
                    'VROOM_OP'  => $rs->fields['room_op'],
                ));

                $tpl->parseConcatDynamic('row');
                $rs->moveNext();
            }

            $tpl->assign(array(
                'TITLE'     => $base->getLang('Cari Pasien Rawat'),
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
            #if ($this->S['userdata']->pid == 1) $base->db->debug = true;

            $addSQL = "";
            if ($type == '')
                $addSQL = "AND TRIM(room_prefix) = '$hrid'";

            if ($from == 'rajal') {
                //$sql = "SELECT 'RAWAT JALAN' AS ruang, 'RAWAT JALAN' AS room_id";
                $sql = "SELECT name_short AS ruang, name_short AS room_id FROM department WHERE is_del != 't' AND dept_type = '0' AND did NOT IN (1, 29, 103, 116, 67, 46)
                --AND did not in (5, 6,10,29, 66, 57, 67, 23, 316, 81, 27, 26, 301, 302, 77, 54, 10, 97, 308, 309, 310, 307, 306)
UNION SELECT 'RAWAT JALAN' AS ruang, 'RAWAT JALAN' AS room_id";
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

    function sub_act_mutu_ikp_list_add($base){
            // $base->db->debug = true;
            $mmukid=$this->get_var('col11');
            $mmukid_report=$this->get_var('col12');
            $tipe=$this->get_var('col4');
            $mmiid=$this->get_var('col3');

            $split = explode("(" , $this->get_var('col1'));
            $hilang = str_replace(')',  '', $split[1]);
            $pid= str_replace('-',  '',$hilang);
            $pid = intval($pid);

            $action=$this->get_var('action');
            $data_post = serialize($_POST);
            $tanggal=$this->get_var('tanggal' , date('d-m-Y'));
            $waktu = $this->get_var('waktu' , date('H:i:s'));
            $create_time=$this->get_var('create_time' , date('d-m-Y'));
            $waktu1 = $this->get_var('waktu1' , date('H:i:s'));
            $date_kejadian = $tanggal . " " . $waktu;
            $create_time = $create_time . " " . $waktu1;
            $user = $this->S['userdata']->pid;
            $milid = $this->get_var('milid');
          
            $seqpid = @intval($base->dbgetone('SELECT MAX(milid) FROM mutu_ikp_list ')) + 1;
            //$record['milid'] = $seqpid;
            $record['mmukid'] = $mmukid;
            $record['mmukid_report'] = $mmukid_report;
            $record['tanggal'] = $date_kejadian;
            $record['mmiid'] = $mmiid;
            $record['tipe'] = $tipe;
            $record['data'] = $data_post;
            $record['is_del'] = 'f';
            $record['pid'] = $pid;
            $record['grading'] = $this->get_var('col10');
            $record['unit_kejadian'] = $this->get_var('col11');
            $record['unit_penyebab'] = $this->get_var('col12');
            
           // $record['create_time'] = $create_time;
            //$record['modify_time'] = 'NOW()';
            //$record['create_id'] = $record['modify_id'] = $this->S['userdata']->pid;
            
            if($action == 'edit'){
                    $record['modify_time'] = 'now()';
                    $record['modify_id'] = $this->S['userdata']->pid;

                    $sql = "SELECT * FROM mutu_ikp_list WHERE milid = ".$milid;
                    $rs = $base->dbQuery($sql);
                    $newsql = $base->db->GetUpdateSQL($rs, $record);
                    $ok = $base->dbQuery($newsql);
            }else{
            $record['create_time'] = 'NOW()';
            $record['create_id'] = $this->S['userdata']->pid;
            $sql = "SELECT * FROM mutu_ikp_list WHERE 1 = 2";
            $rs = $base->dbQuery($sql);
            $newsql = $base->db->GetInsertSQL($rs, $record);
            $ok = $base->dbQuery($newsql);
            }
            // die();

            die("<script>window.location.replace('?mod=mutu&cmd=mutu_list_ikp_new');</script>");
        }

    function sub_mutu_list_ikp_new_add ($base){
            // if ($this->S['userdata']->pid == 1) $base->db->debug = true;

            $action=$this->get_var('action');
            $tgl1 = $this->get_var($tgl1 , date('d-m-Y'));
            $tgl2 = $this->get_var($tgl2 , date('d-m-Y'));
            $milid = $this->get_var('milid');
            $is_print = $this->get_var('is_print');

            $tpl = $base->_get_tpl('mutu_ikp_list_add.html');
            $tpl->defineDynamicBlock('row');
            if ($is_print=='yes')
                $tpl = $base->_get_tpl('mutu_ikp_list_prn.html');

            // echo $action;
            if($action == 'edit' || $is_print=='yes'){

                $sql = "SELECT * FROM mutu_ikp_list where milid='".$milid."'";
                $rs = $base->dbQuery($sql);

                if(!$rs->EOF){
                        $tgl1 = date('d-m-Y' , strtotime($rs->fields['tanggal']));
                        $waktu1 = date('H:i' , strtotime($rs->fields['tanggal']));
                        $tgl2 = date('d-m-Y' , strtotime($rs->fields['create_time']));
                        $waktu2 = date('H:i' , strtotime($rs->fields['create_time']));

                        $data = unserialize($rs->fields['data']);

                        for($i=0;$i<=45;$i++){ 
                                if($i == 3){
                                    $VCOL3 = $data['col'.$i.''];
                                }else if($i == 11){
                                    $VCOL11 = $data['col'.$i.''];
                                }else if($i == 12){
                                    $VCOL12 = $data['col'.$i.''];
                                }else if($i == 4){
                                    $VCOL4 = $data['col'.$i.''];
                                }else if($i == 5){
                                    $VCOL5 = $data['col'.$i.''];
                                }else if($i == 34){
                                    $VCOL34 = $data['col'.$i.''];
                                }

                            $tpl->Assign('VCOL'.$i.'',$data['col'.$i.'']);
                            $rs->moveNext();
                        }
                }else {
                    for($i=0;$i<=45;$i++){  
                        $tpl->Assign('VCOL'.$i.'','');
                    }
                }
            }else {
                $tgl1 = date('d-m-Y');
                $tgl2 = date('d-m-Y');

                for($i=0;$i<=45;$i++){
                    $tpl->Assign('VCOL'.$i.'','');
                }
            }
          
            $this->_infors($base, $tpl); 
            $col3 = ($this->get_var('col3') != '' ) ? $this->get_var('col3') : $data['col3'];
            $VCOL3 = ($col3 == '') ? 0 : $col3;

            $col6 = ($this->get_var('col6') != '' ) ? $this->get_var('col6') : $data['col6'];
            $VCOL6 = ($col6 == '') ? 0 : $col6;

            $col7 = ($this->get_var('col7') != '' ) ? $this->get_var('col7') : $data['col7'];
            $VCOL7 = ($col7 == '') ? 0 : $col7;


            $col8 = ($this->get_var('col8') != '' ) ? $this->get_var('col8') : $data['col8'];
            $VCOL8 = ($col8 == '') ? 0 : $col8;


            $col9 = ($this->get_var('col9') != '' ) ? $this->get_var('col9') : $data['col9'];
            $VCOL9 = ($col9 == '') ? 0 : $col9;

            $col10 = ($this->get_var('col10') != '' ) ? $this->get_var('col10') : $data['col10'];
            $VCOL10 = ($col10 == '') ? 0 : $col10; 
           // $sql_jenis = "SELECT nama_ikp, mmiid FROM mutu_mst_ikp WHERE is_aktif IS TRUE AND COALESCE(parent_mmiid, 0) = 0 AND (is_kecelakaan IS NULL OR is_kecelakaan = 'f') ORDER BY nama_ikp";
            $sql_jenis = "SELECT masalah, jpid FROM jenis_permasalahan ORDER BY jpid ";
            $rs_jenis = $base->dbQuery($sql_jenis);
            $cmbjenis = $rs_jenis->getMenu2('col3', $VCOL3, true, false, true, 'class="textbox" id="col3" onchange="change_jpid(this.value);"');

            

            $sql_subjenis = "SELECT name, jpsid FROM jenis_permasalahan_sub1 where jpid = $VCOL3 ORDER BY jpid ";
            $rs_subjenis = $base->dbQuery($sql_subjenis);
            $cmbsubjenis = $rs_subjenis->getMenu2('col6', $VCOL6, true, false, true, 'class="textbox" id="col6" ');

            $sql_kontributor = "SELECT keterangan, lkid FROM list_kontributor ORDER BY lkid ";
            $rs_kontributor = $base->dbQuery($sql_kontributor);
            $cmbkontributor = $rs_kontributor->getMenu2('col7', $VCOL7, true, false, true, 'class="textbox" id="col7" onchange="change_col7(this.value);" ');

            $sql_kontributor1 = "SELECT keterangan, lksid FROM list_kontributor_sub1 where lkid = $VCOL7  ORDER BY lksid ";
            $rs_kontributor1 = $base->dbQuery($sql_kontributor1);
            $cmbkontributor1 = $rs_kontributor1->getMenu2('col8', $VCOL8, true, false, true, 'class="textbox" id="col8" onchange="change_col8(this.value);"');

            $sql_kontributor2 = "SELECT keterangan, lksdid FROM list_kontributor_sub2 where lksid = $VCOL8  ORDER BY lksdid ";
            $rs_kontributor2 = $base->dbQuery($sql_kontributor2);
            $cmbkontributor2 = $rs_kontributor2->getMenu2('col9', $VCOL9, true, false, true, 'class="textbox" id="col9" ');

            $sql_grading = "SELECT keterangan, grkid FROM grading_risiko_kejadian ORDER BY grkid ";
            $rs_grading = $base->dbQuery($sql_grading);
            $cmbgrading = $rs_grading->getMenu2('col10', $VCOL10, true, false, true, 'class="textbox" id="col10" ');

           // $sql_unit = "SELECT name as name , mmukid as id FROM mutu_mst_unit_kec WHERE is_del = 'f' ORDER BY name";
            //$sql_unit = "SELECT room_prefix,room_prefix FROM hotel_room GROUP BY room_prefix ORDER BY room_prefix";
            $sql_unit ="SELECT name,umdid FROM unit_mutu_sub2 WHERE is_del is FALSE ORDER BY name";
            $rs_unit = $base->dbQuery($sql_unit);

            $cmbunit = $rs_unit->getMenu2('col11', $VCOL11, true, false, true, 'style="width:300px" class="textbox" id="col11"');
            $rs_unit->moveFirst();
            $cmbunit_penyebab = $rs_unit->getMenu2('col12', $VCOL12, true, false, true, 'style="width:300px" class="textbox" id="col12"');

            $sql_kat = "SELECT 'Tidak signifikan' as name , 'Tidak signifikan' as id 
                        UNION ALL
                        SELECT 'Minor' as name , 'Minor' as id 
                        UNION ALL 
                        SELECT 'Moderat' as name , 'Moderat' as id 
                        UNION ALL 
                        SELECT 'Mayor' as name , 'Mayor' as id 
                        UNION ALL
                        SELECT 'Katastropik' as name , 'Katastropik' as id ";
            $rs_kat = $base->dbQuery($sql_kat);
            $cmbket = $rs_kat->getMenu2('col4', $VCOL4, true, false, true, 'class="textbox" id="col4"');

            $sql_tipe = "SELECT 'Sentinel' AS ikp, 'Sentinel' AS id UNION
                    SELECT 'KTD' AS ikp, 'KTD' AS id UNION
                    SELECT 'KNC' AS ikp, 'KNC' AS id UNION
                    SELECT 'KTC' AS ikp, 'KTC' AS id  
                    ORDER BY id";
            $rs_tipe = $base->dbQuery($sql_tipe);
            $cmbtipe = $rs_tipe->getMenu2('col5', $VCOL5, true, false, true, 'class="textbox" id="col5"');

            $sql_jk = "SELECT 'Laki-Laki' as name , 'm' as id 
                        UNION ALL
                        SELECT 'Perempuan' as name , 'f' as id ";
            $rs_jk = $base->dbQuery($sql_jk);
            $cmbjk = $rs_jk->getMenu2('col34', $VCOL34, true, false, true, 'class="textbox" id="col34"');

            $tpl->assign(array(
                'TGL'         => $tgl1,
                'TGL2'        => $tgl2,
                'VACTION'       => $action,
                'VMKKLID'       => $mkklid,
                'VMILID'      => $milid,
                'VCBJK'        => $cmbjk,
                'CMBUNIT'        => $cmbunit,
                'CMBUNITP'        => $cmbunit_penyebab,
                'CMBJENIS'      => $cmbjenis,
                'CMBSUBJENIS'      => $cmbsubjenis,
                'CMBKET'       => $cmbket,
                'CMBGRADING'      => $cmbgrading,
                'CMBKONTRIBUTOR'      => $cmbkontributor,
                'CMBKONTRIBUTOR1'      => $cmbkontributor1,
                'CMBKONTRIBUTOR2'      => $cmbkontributor2,
                'VWAKTU' =>$waktu1,
                'VWAKTU1' =>$waktu2,
                'CMBTIPE'       => $cmbtipe,
                'TITLE'         => $base->getLang('DAFTAR MASTER INDIKATOR'),
                'KEY'           => $base->getLang('Key'),
                'VKEY'          => $key,
                'STATUS'        => $base->getLang('Status Aktif'),
                'ALL'           => $base->getLang('ALL'),
                'CHKALL'        => ($is_aktif == '') ? 'checked=checked' : '',
                'AKTIF'         => $base->getLang('Aktif'),
                'VTANGGAL'      => date('d-m-Y'),
                'UNAKTIF'       => $base->getLang('Tidak Aktif'),
                'CHKUNAKTIF'    => ($is_aktif == 'f') ? 'checked=checked' : '',
                'VIEW'          => $base->getLang('View'),
                'ADD'           => $base->getLang('Tambah'),
                'NO'            => $base->getLang('No'),
                'NAMA'          => $base->getLang('Nama SKP'),
                'URUT'          => $base->getLang('No. Urut'),
                'EDIT'          => $base->getLang('Edit'),
                'col46_1'      => ($data['col46'] == '1') ? 'checked=checked' : '',
                'col46_2'      => ($data['col46'] == '2') ? 'checked=checked' : '',
                'col46_3'      => ($data['col46'] == '3') ? 'checked=checked' : '',
                'col46_4'      => ($data['col46'] == '4') ? 'checked=checked' : '',
                'col46_5'      => ($data['col46'] == '5') ? 'checked=checked' : '',
                'col46_6'      => ($data['col46'] == '6') ? 'checked=checked' : '',
                'SID'           => MYSID,
            ));

            $this->tpl = $tpl;
        }


        function sub_searchPat($base) /*{{{*/
        {
            $q   = $this->get_var('q');
            
            $sql = "SELECT name_real,pid
                    FROM person 
                    WHERE lower(name_real) LIKE lower('%$q%')";
            $rs  = $base->dbQuery($sql);
            while(!$rs->EOF)
            {    
             //$pos =strpos(strtolower($rs->fields['nama_brg']), strtolower($q));  
                //if ($pos!== false) {
                  echo $rs->fields['name_real'] . " (" . $this->get_medical_record_id($rs->fields['pid'])  .")\n";                
             //}
                $rs->moveNext();
            }
            
            die();
            
        }/*}}}*/

        function sub_searchRM($base) /*{{{*/
        {
            $q   = $this->get_var('q');
            
            $sql = "SELECT name_real,pid, AGE(cast(cast(date_birth as text) as timestamp)) as umur, sex
                    FROM person 
                    WHERE pid = $q";
            $rs  = $base->dbQuery($sql);
            while(!$rs->EOF)
            {    
             //$pos =strpos(strtolower($rs->fields['nama_brg']), strtolower($q));  
                //if ($pos!== false) {

                    echo $rs->fields['pid'].'|s'.$rs->fields['umur'].'|s'.$rs->fields['sex'].'|s'.$rs->fields['name_real']."\n";                
             //}
                $rs->moveNext();
            }
            
            die();
            
        }/*}}}*/

        function sub_mutu_ikp_list_del($base){

            // if ($this->S['userdata']->pid == 1) $base->db->debug = true;
            $milid = $this->get_var('milid');

            $sql = "DELETE FROM mutu_ikp_list where milid='".$milid."'";
            $oke = $base->dbQuery($sql);

            if($oke){
                die("<script>window.location.replace('?mod=mutu&cmd=mutu_list_ikp_new');</script>");
            }else {
                echo "<script>alert('GAGAL')</script>";
            }

        }

    function sub_mutu_list_ikp_new ($base) /*{{{*/
        {
             //if ($this->S['userdata']->pid == 1) $base->db->debug = true;

            $tpl = $base->_get_tpl('mutu_list_ikp_new.html');

            $kecelakaan = $this->get_var('kecelakaan','f');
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

            $tgl1 = $this->get_var('tgl1' , date('d-m-Y'));
            $tgl2 = $this->get_var('tgl2' , date('d-m-Y'));
            $utama = $this->get_var('utama',0);
            $sub1 = $this->get_var('sub1',0);
            $sub2 = $this->get_var('sub2',0);
            $sub3 = $this->get_var('sub3',0);

            // $sql = "SELECT * FROM mutu_ikp_list a WHERE a.is_del IS TRUE AND a.tanggal BETWEEN $tgl1 AND $tgl2";
            if ($utama && $utama != 0){
                $addSQL .= "AND d.umid = '$utama'";
            }

            if ($sub1 && $sub1 != 0){
                $addSQL .= "AND cc.umdid = '$sub1'";
            }

            if ($sub2 && $sub2 != 0){
                $addSQL .= "AND b.umdid = '$sub2'";
            }

            $sql = "SELECT * , b.name as m_penyebab , a.create_id as pelapor, c.name as m_report , a.create_time as tgl_pelaporan ,  a.tanggal as tgl_ea FROM mutu_ikp_list a
                    LEFT JOIN unit_mutu_sub2 b ON (a.mmukid = b.umdid)
                    LEFT JOIN unit_mutu_sub2 c ON (a.mmukid_report = c.umdid)
                              LEFT JOIN unit_mutu_sub1 cc on b.umid =  cc.umdid
                              LEFT JOIN unit_mutu d on d.umid = cc.umid
                    --LEFT JOIN  mutu_mst_unit_kec b ON (a.mmukid = b.mmukid)
                    --LEFT JOIN  mutu_mst_unit_kec c ON (a.mmukid_report = c.mmukid) 
                    where DATE(a.tanggal) BETWEEN DATE('$tgl1') AND DATE ('$tgl2') $addSQL";
            $rs = $base->dbQuery($sql);

            if ($rs->EOF)
                $tpl->assign('row' , '<tr><td colspan="22" align="center">Data Tidak Ditemukan</td></tr>');

            $no = 1;
            while (!$rs->EOF) {
                $data = unserialize($rs->fields['data']);
                $rs_person = $base->dbQuery("SELECT sex , AGE(date_birth) as usia FROM person where pid = " . $rs->fields['pid']);

                $tpl->assignDynamic('row', array(
                    'VNO'           => $no++,
                    'VMILID'        => $rs->fields['milid'],
                    'VTGL_KEJADIAN'          => $dp->dbtstamp2stringina($rs->fields['tgl_ea']),
                    'VTGL_PELAPORAN' => $dp->dbtstamp2stringina($rs->fields['tgl_pelaporan']),
                    'VTEMPAT'        => $rs->fields['m_penyebab'],//$data['col11'],
                    'VTINGKAT'        => $data['col4'],
                    // 'VTINGKAT'        => 'Tidak Signifikan : '.$data['col39'].'<br>Minor : '.$data['col40'].'<br>Moderat : '.$data['col41'].'<br>Mayor : '.$data['col42'].'<br>Katastropik : '.$data['col43'],
                   // 'VTIPE'        => ($rs->fields['mmiid']) ? $base->dbGetOne("SELECT nama_ikp from mutu_mst_ikp where mmiid = " . $rs->fields['mmiid']) : "",
                    
                    'VTIPE'        => ($rs->fields['mmiid']) ? $base->dbGetOne("SELECT masalah from jenis_permasalahan where jpid = " . $rs->fields['mmiid']) : "",
                    'VSUB_TIPE'        => ($data['col6']) ? $base->dbGetOne("SELECT name from jenis_permasalahan_sub1 where jpid = " . $data['col6']) : "",
                    'VFAKTOR'        => ($data['col7']) ? $base->dbGetOne("SELECT keterangan from list_kontributor where lkid = " . $data['col7']) : "",
                    'VKOMPONEN'        => ($data['col8']) ? $base->dbGetOne("SELECT keterangan from list_kontributor_sub1 where lksid = " . $data['col8']) : "",
                    'VSUB_KOMPO'        => ($data['col9']) ? $base->dbGetOne("SELECT keterangan from list_kontributor_sub2 where lksid = " . $data['col9']) : "",
                    'VGRADING'        => ($data['col10']) ? $base->dbGetOne("SELECT keterangan from grading_risiko_kejadian where grkid = " . $data['col10']) : "",    
                    'VPENYEBAB'        => "Langung : " . $data['col30'] . "<br> Yang Melatar Belakangi : " . $data['col31'],    
                    'VTINDAKAN'         => "Jangka Pendek : " . $data['col32'] . "<br> Jangka Panjang : " . $data['col33'],    
                    'VUNIT_PEYEBAB'     => $rs->fields['m_report'],//$rs->fields['m_penyebab'] ,
                    'VUNIT_PELAPOR'     => $rs->fields['m_penyebab'] ,//$rs->fields['m_report'] ,
                    'VSKP'        => $data['col36'],
                    'VNAMA'        => $data['col1'],
                    // 'VJK'        => ($rs_person->fields['sex'] == 'f') ? 'Perempuan' : 'Laki-Laki',
                    'VJK'        => $data['col37']=='l'?'Laki-laki':'Perempuan',
                    // 'VUSIA'         => $rs_person->fields['usia'],
                    'VUSIA'         => $data['col38'],
                    'VJENIS'         => $data['col5'],
                    'VPELAPOR'      => ($rs->fields['pelapor'] != '') ? $base->dbgetone("SELECT login_name FROM web_users WHERE pid=".$rs->fields['pelapor']) : 'a',
                    
                ));

                // $tpl->assign('VJML', ($no - 1));

                $tpl->parseConcatDynamic('row');
                $rs->MoveNext();
            }

            $this->_infors($base, $tpl);
            
      $rs_utama = $base->dbQuery("SELECT unit,umid FROM unit_mutu WHERE is_del is FALSE ORDER BY UMID");
            $rs_sub1 = $base->dbQuery("SELECT name,umdid FROM unit_mutu_sub1 WHERE umid = ".$utama." AND is_del is FALSE");
            $rs_sub2 = $base->dbQuery("SELECT name,umdid FROM unit_mutu_sub2 WHERE umid = ".$sub1." AND is_del is FALSE");
            $rs_sub3 = $base->dbQuery("SELECT name,umdid FROM unit_mutu_sub3 WHERE umid = ".$sub2." AND is_del is FALSE");
            if($sub1 != 0){
                $rs_sub2 = $base->dbQuery("SELECT name,umdid FROM unit_mutu_sub2 WHERE umid = ".$sub1." AND is_del is FALSE");
            }else{
                $rs_sub2 = $base->dbQuery("SELECT name,umdid FROM unit_mutu_sub2 WHERE umid IN (SELECT umdid FROM unit_mutu_sub1 WHERE umid = ".$utama.") AND is_del is FALSE");
            }
            if($sub2 != 0){
                $rs_sub3 = $base->dbQuery("SELECT name,umdid FROM unit_mutu_sub3 WHERE umid = ".$sub2." AND is_del is FALSE");
            }else{
                $rs_sub3 = $base->dbQuery("SELECT name,umdid FROM unit_mutu_sub3 WHERE umid IN (SELECT umdid FROM unit_mutu_sub2 WHERE umid IN (SELECT umdid FROM unit_mutu_sub1 WHERE umid = ".$utama.") AND is_del is FALSE)");
            }

            $rs_kelompok = $base->dbQuery("SELECT 'IMU','IMU' UNION ALL SELECT 'IMN','IMN' UNION ALL SELECT 'IKR','IKR' UNION ALL SELECT 'IMP RS','IMP RS' UNION ALL SELECT 'IMS','IMS'  UNION ALL SELECT 'IMP UNIT','IMP UNIT'");

           $tpl->assign(array(
                'TGL'         => $tgl1,
                'PERIODE'       => $base->getLang("Periode"),
                'TGL2'        => $tgl2,
                'TITLE'         => $base->getLang("Insiden Keselamatan Pasien"),
                'TGL_KEJADIAN' => $base->getLang("Tanggal Kejadian"),
                'TGL_PELAPORAN' => $base->getLang("Tanggal pelaporan"),
                'TEMPAT' => $base->getLang("Tempat Kejadian"),
                'NAMA' => $base->getLang("Nama Pasien"),
                'JK' => $base->getLang("Jenis Kelamin"),
                'USIA' => $base->getLang("Usia"),
                'JENIS' => $base->getLang("Jenis Insiden"),
                'TINGKAT' => $base->getLang("Tingkat Cedera"),
                'TIPE' => $base->getLang("Tipe Insiden"),
                'SUB_TIPE' => $base->getLang("Sub Tipe"),
                'FAKTOR' => $base->getLang("Faktor Contributor"),
                'KOMPONEN' => $base->getLang("Komponen"),
                'SUB_KOMPO' => ("Sub Komponen"),
                'GRADING' => $base->getLang("Grading Resiko"),
                'PENYEBAB' => $base->getLang("Penyebab Insiden"),
                'TINDAKAN' => $base->getLang("Tindakan Rekomendasi"),
                'UNIT_PELAPOR' => $base->getLang("Unit Pelapor"),
                'UNIT_PEYEBAB' => $base->getLang("Unit Penyebab"),
                'SKP' => $base->getLang("SKP"),
                'MYSID' => SID,
                'cb_utama'  => $rs_utama->getMenu2('utama', $utama, true, false, 0, 'class="textbox" id="utama" onchange="change_utama(this.value);"'),
                'cb_sub1'  => $rs_sub1->getMenu2('sub1', $sub1, true, false, 0, 'class="textbox" id="sub1" onchange="change_sub1(this.value);"'),
                'cb_sub2'  => $rs_sub2->getMenu2('sub2', $sub2, true, false, 0, 'class="textbox" id="sub2" onchange="change_sub2(this.value);"'),
                'cb_sub3'  => $rs_sub3->getMenu2('sub3', $sub3, true, false, 0, 'class="textbox" id="sub3" onchange="change_sub3(this.value);"'),
                'cb_kelompok'  => $rs_kelompok->getMenu2('kelompok', $kelompok, true, false, 0, 'class="textbox" id="kelompok"'),

                'CBTHN'     => '<select name="y" id="y" onchange="change_bln(0);">'.$dp->get_combo_option_year($y, 2016, date('Y')).'</select>',
                'utama' =>$utama,
                'sub1' =>$sub1,
                'sub2' =>$sub2,
                'sub3' =>$sub3,
                'name_utama'    => $base->dbGetone("SELECT unit FROM unit_mutu WHERE umid = ".$utama),
                'name_sub1'    => $base->dbGetone("SELECT name FROM unit_mutu_sub1 WHERE umdid = ".$sub1),
                'name_sub2'    => $base->dbGetone("SELECT name FROM unit_mutu_sub2 WHERE umdid = ".$sub2),
                'name_sub3'    => $base->dbGetone("SELECT name FROM unit_mutu_sub3 WHERE umdid = ".$sub3),
            ));
            $this->tpl = $tpl;
        } /*}}}*/

        function sub_mutu_list_ikp_new_03092019 ($base) /*{{{*/
    {
            #if ($this->S['userdata']->pid == 1) $base->db->debug = true;

            $tpl = $base->_get_tpl('mutu_list_ikp_new.html');

            $kecelakaan = $this->get_var('kecelakaan','f');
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

            $tpl->assign('is_kecelakaan' , $kecelakaan=='t'?'none':'');
            $tpl->assign('kecelakaan' , $kecelakaan);

            $addSQL = "";
            if ($did == 5 && $room_id != '')
                $addSQL = "AND a.room_id = '$room_id'";

            $sql = "SELECT * FROM mutu_list_ikp a WHERE a.is_show IS TRUE AND is_kecelakaan = '".$kecelakaan."' AND TO_CHAR(a.tanggal, 'MM-YYYY') = '$bulan-$y' AND a.did = $did ORDER BY mliid";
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

    function sub_mutu_list_ikp_new_add_06092019 ($base) /*{{{*/
        {
            #if ($this->S['userdata']->pid == 1) $base->db->debug = true;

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
            $kecelakaan = $this->get_var('kecelakaan','f');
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

            $tpl->assign('is_kecelakaan' , $kecelakaan=='t'?'none':'');
            $tpl->assign('kecelakaan' , $kecelakaan);

            if ($act) {
                $base->db->BeginTrans();
                $mliid = @intval($this->get_var('mliid'));

                if ($mliid <> 0) {
                    $sql = "UPDATE mutu_list_ikp SET is_show = 'f', mliid_old = $mliid, modify_time = NOW(), modify_id = {$this->S['userdata']->pid} WHERE mliid = ".$mliid;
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
                $record['is_kecelakaan'] = $kecelakaan;
                $record['create_id'] = $record['modify_id'] = $this->S['userdata']->pid;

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

        if($kecelakaan=='t'){$add="AND is_kecelakaan is TRUE";}else{$add="";}

            $sqlp = "SELECT nama_ikp, mmiid FROM mutu_mst_ikp WHERE is_aktif IS TRUE AND COALESCE(parent_mmiid, 0) = 0 $add ORDER BY nama_ikp";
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

            $nurse_id = ($nurse_id == '') ? $this->S['userdata']->pid : $nurse_id;
            $sqln = "SELECT nama, pid FROM list_perawat WHERE is_dead IS FALSE AND is_discharged IS FALSE ORDER BY nama";
            $rsn = $base->dbQuery($sqln);

            $tpl->assign(array(
                'TITLE'         => $base->getLang('TABEL ASSESMENT RESIKO'),
                'VMLIID'        => $mliid,
                'NURSE_ID'      => $this->S['userdata']->pid,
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
            #if ($this->S['userdata']->pid == 1) $base->db->debug = true;

            $base->db->BeginTrans();

            $arraymliid = $this->get_var('arraymliid');
            $arraymliid = explode(',', $arraymliid);
            $userid = $this->S['userdata']->pid;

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
            #if ($this->S['userdata']->pid == 1) $base->db->debug = true;

            $tpl = $base->_get_tpl('mutu_rekap_ikp.html');

            $kecelakaan = $this->get_var('kecelakaan','f');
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
            $utama = $this->get_var('utama',0);
            $sub1 = $this->get_var('sub1',0);
            $sub2 = $this->get_var('sub2',0);
            $sub3 = $this->get_var('sub3',0);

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

            //$sql = "SELECT * FROM mutu_list_ikp WHERE is_show IS TRUE AND is_kecelakaan = '".$kecelakaan."' AND TO_CHAR(tanggal, 'MM-YYYY') = '$bulan-$y'";
            $sql = "SELECT * FROM mutu_ikp_list WHERE   TO_CHAR(tanggal, 'MM-YYYY') = '$bulan-$y'";
            $rs = $base->dbQuery($sql);

            if ($rs->EOF)
                $record = array();

            while (!$rs->EOF) {
                $data_rec = unserialize($rs->fields['data']);
                $data = $data_rec['col5'];

                

            if ($rs->fields['grading'] == '2') {
                    $record['Biru']['all'] += 1;
                    $record['Biru'][$rs->fields['unit_kejadian']] += 1;
                    $record['Biru'][$rs->fields[$arr_key]] += 1;
                }

                if ($rs->fields['grading'] == '3') {
                    $record['Hijau']['all'] += 1;
                    $record['Hijau'][$rs->fields['unit_kejadian']] += 1;
                    $record['Hijau'][$rs->fields[$arr_key]] += 1;
                }

                if ($rs->fields['grading'] == '4') {
                    $record['Kuning']['all'] += 1;
                    $record['Kuning'][$rs->fields['unit_kejadian']] += 1;
                    $record['Kuning'][$rs->fields[$arr_key]] += 1;
                }

                if ($rs->fields['grading'] == '5') {
                    $record['Merah']['all'] += 1;
                    $record['Merah'][$rs->fields['unit_kejadian']] += 1;
                    $record['Merah'][$rs->fields[$arr_key]] += 1;
                }

                if ($data == 'Sentinel') {
                    $record['Sentinel']['all'] += 1;
                    $record['Sentinel'][$rs->fields['unit_kejadian']] += 1;
                    $record['Sentinel'][$rs->fields[$arr_key]] += 1;
                }

                if ($data == 'KTD') {
                    $record['KTD']['all'] += 1;
                    $record['KTD'][$rs->fields['unit_kejadian']] += 1;
                    $record['KTD'][$rs->fields[$arr_key]] += 1;
                }

                if ($data == 'KNC') {
                    $record['KNC']['all'] += 1;
                    $record['KNC'][$rs->fields['unit_kejadian']] += 1;
                    $record['KNC'][$rs->fields[$arr_key]] += 1;
                }

                if ($data == 'KPC') {
                    $record['KPC']['all'] += 1;
                    $record['KPC'][$rs->fields['unit_kejadian']] += 1;
                    $record['KPC'][$rs->fields[$arr_key]] += 1;
                }

                if ($data == 'KTC') {
                    $record['KTC']['all'] += 1;
                    $record['KTC'][$rs->fields['unit_kejadian']] += 1;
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
                #$hrid = $this->_get_room_name($base, $room_id, 'list2');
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
        
            
      $rs_utama = $base->dbQuery("SELECT unit,umid FROM unit_mutu WHERE is_del is FALSE ORDER BY UMID");
            $rs_sub1 = $base->dbQuery("SELECT name,umdid FROM unit_mutu_sub1 WHERE umid = ".$utama." AND is_del is FALSE");
            $rs_sub2 = $base->dbQuery("SELECT name,umdid FROM unit_mutu_sub2 WHERE umid = ".$sub1." AND is_del is FALSE");
            $rs_sub3 = $base->dbQuery("SELECT name,umdid FROM unit_mutu_sub3 WHERE umid = ".$sub2." AND is_del is FALSE");
            if($sub1 != 0){
                $rs_sub2 = $base->dbQuery("SELECT name,umdid FROM unit_mutu_sub2 WHERE umid = ".$sub1." AND is_del is FALSE");
            }else{
                $rs_sub2 = $base->dbQuery("SELECT name,umdid FROM unit_mutu_sub2 WHERE umid IN (SELECT umdid FROM unit_mutu_sub1 WHERE umid = ".$utama.") AND is_del is FALSE");
            }
            if($sub2 != 0){
                $rs_sub3 = $base->dbQuery("SELECT name,umdid FROM unit_mutu_sub3 WHERE umid = ".$sub2." AND is_del is FALSE");
            }else{
                $rs_sub3 = $base->dbQuery("SELECT name,umdid FROM unit_mutu_sub3 WHERE umid IN (SELECT umdid FROM unit_mutu_sub2 WHERE umid IN (SELECT umdid FROM unit_mutu_sub1 WHERE umid = ".$utama.") AND is_del is FALSE)");
            }

            $rs_kelompok = $base->dbQuery("SELECT 'IMU','IMU' UNION ALL SELECT 'IMN','IMN' UNION ALL SELECT 'IKR','IKR' UNION ALL SELECT 'IMP RS','IMP RS' UNION ALL SELECT 'IMS','IMS'  UNION ALL SELECT 'IMP UNIT','IMP UNIT'");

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
                'cb_utama'  => $rs_utama->getMenu2('utama', $utama, true, false, 0, 'class="textbox" id="utama" onchange="change_utama(this.value);"'),
                'cb_sub1'  => $rs_sub1->getMenu2('sub1', $sub1, true, false, 0, 'class="textbox" id="sub1" onchange="change_sub1(this.value);"'),
                'cb_sub2'  => $rs_sub2->getMenu2('sub2', $sub2, true, false, 0, 'class="textbox" id="sub2" onchange="change_sub2(this.value);" required=""'),
                'cb_sub3'  => $rs_sub3->getMenu2('sub3', $sub3, true, false, 0, 'class="textbox" id="sub3" onchange="change_sub3(this.value);"'),
                'cb_kelompok'  => $rs_kelompok->getMenu2('kelompok', $kelompok, true, false, 0, 'class="textbox" id="kelompok"'),

                'CBTHN'     => '<select name="y" id="y" onchange="change_bln(0);">'.$dp->get_combo_option_year($y, 2016, date('Y')).'</select>',
                'utama' =>$utama,
                'sub1' =>$sub1,
                'sub2' =>$sub2,
                'sub3' =>$sub3,
                'name_utama'    => $base->dbGetone("SELECT unit FROM unit_mutu WHERE umid = ".$utama),
                'name_sub1'    => $base->dbGetone("SELECT name FROM unit_mutu_sub1 WHERE umdid = ".$sub1),
                'name_sub2'    => $base->dbGetone("SELECT name FROM unit_mutu_sub2 WHERE umdid = ".$sub2),
                'name_sub3'    => $base->dbGetone("SELECT name FROM unit_mutu_sub3 WHERE umdid = ".$sub3),
            ));

            $this->tpl = $tpl;
        }

    function _get_dept_name ($base, $did, $type = '', $type2 = '', $from = '') /*{{{*/
        {
            #if ($this->S['userdata']->pid == 1) $base->db->debug = true;

            $addSQL = "";
            if ($type == '')
                $addSQL = "AND did = ".$did;

            if ($type2 != '')
                $addSQL = "AND did = ".$did;

        /*if ($from == 'rekap_ikp')
                $sql = "(SELECT 'ALL' AS name_formal, '' AS did)
                        UNION
                        (SELECT name_formal, did::VARCHAR FROM department WHERE did NOT IN (29, 66, 57, 67, 23, 316, 81, 27, 26, 301, 302, 77, 54, 10, 97, 308, 309, 310, 307, 306))
                        ORDER BY name_formal";
            else
                $sql = "SELECT name_formal, did FROM department WHERE did NOT IN (29, 66, 57, 67, 23, 316, 81, 27, 26, 301, 302, 77, 54, 10, 97, 308, 309, 310, 307, 306) $addSQL ORDER BY name_formal";*/
                $sql = "SELECT room_prefix as name_formal,room_prefix did FROM hotel_room GROUP BY room_prefix ORDER BY room_prefix";
            $rs = $base->dbQuery($sql);
            $rss = $base->dbQuery($sql);

            if ($rs->EOF)
                return '-';
            else {
                if ($type == 'list' OR $type == 'list2' OR $type == 'list3' OR $type == 'list4') {
                    $list_dept = '';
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
           // if ($this->S['userdata']->pid == 1) $base->db->debug = true;

            $tpl = $base->_get_tpl('mutu_setup_indikator.html');

            $tpl->defineDynamicBlock('row');
            $key = trim($this->get_var('key'));
            $is_aktif = $this->get_var('is_aktif');
            $utama = $this->get_var('utama',0);
            $sub1 = $this->get_var('sub1');
            $did = $this->get_var('did', 5);
            $kelompok = $this->get_var('kelompok');

            $addSQL = '';
            $addSQL2 = '';
            if ($key)
                $addSQL .= "AND LOWER(a.indikator_name) LIKE LOWER('%$key%')";

            if ($is_aktif)
                $addSQL .= "AND a.is_aktif = '$is_aktif'";

            if ($utama!=0 || $utama!='') 
                $addSQL2 .= "AND d.umid = ".$utama;

            if ($sub1) 
                $addSQL2 .= "AND b.umdid = ".$sub1;

            if($kelompok)
                $addSQL2 .=  "AND a.kelompok ='".$kelompok."'";

            // $sql = "SELECT * FROM mutu_mst_indikator WHERE parent_mmiid IS NULL AND did = $did $addSQL ORDER BY mmiid";
            // $sql = "SELECT * FROM mutu_mst_indikator WHERE parent_mmiid IS NULL $addSQL $addSQL2 ORDER BY mmiid";
            $sql = "SELECT a.* 
                        FROM mutu_mst_indikator a 
                        LEFT JOIN unit_mutu_sub1_sub b ON b.mmiid = a.mmiid
                        LEFT JOIN unit_mutu_sub1 c ON c.umdid = b.umdid
                        LEFT JOIN unit_mutu d ON c.umid = d.umid
                        WHERE a.parent_mmiid IS NULL $addSQL $addSQL2 
                        GROUP BY a.mmiid,a.indikator_name
                        ORDER BY a.mmiid";
            $rs = $base->dbQuery($sql);

            if ($rs->EOF)
                $tpl->assign('row', '<tr><td colspan="5" align="center">Data Tidak Ditemukan</td></tr>');

            while (!$rs->EOF) {
                $sqld = "SELECT * FROM mutu_mst_indikator a WHERE a.parent_mmiid = ".$rs->fields['mmiid']." $addSQL ORDER BY a.type_detail, a.mmiid";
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
                                        <td align="center">'.$rsd->fields['kelompok'].'</td>
                                        <td align="center">'.$type_detail.'</td>
                                        <td align="center">'.$detail_manual.'</td>
                                        <td align="center">'.$detail_aktif.'</td>
                                        <td align="center"><input class="btn btn-primary" type="button" name="pilih" id="pilih" value="{EDIT}" onclick="viewData(\''.$rsd->fields['mmiid'].'\');" /></td>
                                    </tr>';

                    $rsd->MoveNext();
                }

                $tpl->assignDynamic('row', array(
                    'VMMIID'    => $rs->fields['mmiid'],
                    'VNAMA'     => $rs->fields['indikator_name'],
                    'kelompok'     => $rs->fields['kelompok'],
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

            $rs_utama = $base->dbQuery("SELECT unit,umid FROM unit_mutu WHERE is_del is FALSE");
            $rs_sub1 = $base->dbQuery("SELECT name,umdid FROM unit_mutu_sub1 WHERE umid = ".$utama." AND is_del is FALSE");
            $rs_kelompok = $base->dbQuery("SELECT 'IMU','IMU' UNION ALL SELECT 'IMN','IMN' UNION ALL SELECT 'IKR','IKR' UNION ALL SELECT 'IMP RS','IMP RS' UNION ALL SELECT 'IMS','IMS'  UNION ALL SELECT 'IMP UNIT','IMP UNIT'");

            $tpl->assign(array(
                'cb_utama'  => $rs_utama->getMenu2('utama', $utama, true, false, 0, 'class="textbox" id="utama" onchange="change_utama(this.value);"'),
                'cb_sub1'  => $rs_sub1->getMenu2('sub1', $sub1, true, false, 0, 'class="textbox" id="sub1" onchange="change_sub1(this.value);"'),
                'cb_kelompok'  => $rs_kelompok->getMenu2('kelompok', $kelompok, true, false, 0, 'class="textbox" id="kelompok"'),
                'utama'          => $utama,
                'sub1'          => $sub1,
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
            #if ($this->S['userdata']->pid == 1) $base->db->debug = true;

            $tpl = $base->_get_tpl('mutu_setup_indikator_add.html');

            $mmiid = @intval($this->get_var('mmiid'));
            $parent_mmiidnya = @intval($this->get_var('parent_mmiid'));
            $utama = $this->get_var('utama',0);
            $sub1 = $this->get_var('sub1',0);
            $act = $this->get_var('act');

            if ($act) {
                // $base->db->debug=true;
                $base->db->BeginTrans();

                
                $record = array();
                $record['indikator_name'] = $this->get_var('indikator_name');
                $record['parent_mmiid'] = ($this->get_var('parent_mmiid')) ? $this->get_var('parent_mmiid') : NULL;
                $record['is_aktif'] = $this->get_var('is_aktif');
                $record['is_manual'] = $this->get_var('is_manual','t');
                $record['level'] = ($this->get_var('parent_mmiid')) ? 2 : 1;
                $record['type_detail'] = $this->get_var('type_detail');
                $record['did'] = ($this->get_var('did')) ? $this->get_var('did') : NULL;
                $record['standard'] = $this->get_var('standard');
                $record['unit_utama'] = $this->get_var('utama');
                $record['unit_sub1'] = $this->get_var('sub1');
                $record['kelompok'] = $this->get_var('kelompok');

                if ($mmiid <> 0 ) {
                    $record['modify_id'] = $this->S['userdata']->pid;
                    $record['modify_time'] = 'NOW()';

                    $sql = "SELECT * FROM mutu_mst_indikator WHERE mmiid = ".$mmiid;
                    $rs = $base->dbQuery($sql);
                    $newsql = $base->db->GetUpdateSQL($rs, $record);
                    $ok = $base->dbQuery($newsql);

                } else {
                    $record['create_id'] = $record['modify_id'] = $this->S['userdata']->pid;

                    $sql = "SELECT * FROM mutu_mst_indikator WHERE 1 = 2";
                    $rs = $base->dbQuery($sql);
                    $newsql = $base->db->GetInsertSQL($rs, $record);
                    $ok = $base->dbQuery($newsql);
                }

                //setup matriks
                //delete dulu list yg sudah ada
                $delete = $base->dbQuery("DELETE FROM unit_mutu_sub1_sub WHERE mmiid = ".$mmiid);
                foreach ($this->get_var('sub1') as $key => $value) {
                    if ($mmiid) {
                       $mmiid = $mmiid;
                    }else{
                        $mmiid = $base->dbGetone("SELECT NEXTVAL('mutu_mst_indikator_mmiid_seq')");
                    }     
                    $insert = $base->dbQuery("INSERT INTO unit_mutu_sub1_sub (mmiid,umdid,create_id,create_time) VALUES (".$mmiid.",".$value.",".$this->S['userdata']->pid.",'NOW()')");
                }

                if (!$this->get_var('parent_mmiid')) {
                    $turunan = $base->dbQuery("SELECT mmiid FROM mutu_mst_indikator WHERE parent_mmiid = ".$mmiid);
                    while (!$turunan->EOF) {
                        //delete dulu list yg sudah ada
                        $delete = $base->dbQuery("DELETE FROM unit_mutu_sub1_sub WHERE mmiid = ".$turunan->fields['mmiid']);
                        foreach ($this->get_var('sub1') as $key => $value) {
                            $insert = $base->dbQuery("INSERT INTO unit_mutu_sub1_sub (mmiid,umdid,create_id,create_time) VALUES (".$turunan->fields['mmiid'].",".$value.",".$this->S['userdata']->pid.",'NOW()')");                            
                        }
                        $turunan->movenext();
                    }
                }
                //setup matriks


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
            if($rs->fields['parent_mmiid'] == '' && $mmiid != '0'){
              $disabled = 'disabled';
            }else{
              $displaynya = 'none';
            }

            if ($rs->EOF) {
                $indikator_name =  $type_detail = $did = $standard = $unit_utama = $unit_sub1 = '';
                $parent_mmiid = $parent_mmiidnya;
                $is_aktif = $is_manual = 't';
            } else {
                $indikator_name = $rs->fields['indikator_name'];
                $parent_mmiid = $rs->fields['parent_mmiid'];
                $type_detail = ($rs->fields['parent_mmiid']) ? $rs->fields['type_detail'] : '';
                $did = $rs->fields['did'];
                $is_aktif = $rs->fields['is_aktif'];
                $is_manual = $rs->fields['is_manual'];
                $kelompok = $rs->fields['kelompok'];
                $standard = $rs->fields['standard'];
                $unit_utama = $rs->fields['unit_utama'];
                $unit_sub1 = $rs->fields['unit_sub1'];
            }

            $sqlp = "SELECT indikator_name, mmiid FROM mutu_mst_indikator WHERE parent_mmiid IS NULL ORDER BY mmiid";
            $rsp = $base->dbQuery($sqlp);

            $sqlt = "SELECT 'Numerator' AS name, 1 AS id UNION SELECT 'Denominator' AS name, 2 AS id ORDER BY id";
            $rst = $base->dbQuery($sqlt);

            $sqld = "SELECT name_formal, did FROM department WHERE did NOT IN (29, 66, 57, 67, 316, 81, 26, 301, 302, 77, 54, 10, 97, 308, 309, 310, 307, 306) ORDER BY name_formal";
            $rsd = $base->dbQuery($sqld);


            if ($unit_utama!='') 
                $utama = $this->get_var('edit') ? $utama : $unit_utama;

            if ($unit_sub1!='') 
                $sub1 = $this->get_var('edit') ? $sub1 : $unit_sub1;

            $rs_utama = $base->dbQuery("SELECT unit,umid FROM unit_mutu WHERE is_del is FALSE");
            // $rs_sub1 = $base->dbQuery("SELECT name,umdid FROM unit_mutu_sub1 WHERE umid = ".$utama." AND is_del is FALSE");

            $rs_sub1 = $base->dbQuery("SELECT name,umdid FROM unit_mutu_sub2 WHERE is_del is FALSE ORDER BY name");
            $ceklis_sub1 = '';
            $no = 1;
            while (!$rs_sub1->EOF) {
                if(($no-1)%4==0){
                    $ceklis_sub1 .= '<tr>';
                    if ($mmiid) {
                        $cek = $base->dbGetone("SELECT umssid FROM unit_mutu_sub1_sub WHERE umdid = ".$rs_sub1->fields['umdid']." AND mmiid = ".$mmiid);    
                        if ($cek) {
                            $ckls = 'checked';
                        }else{
                            $ckls = '';
                        }
                    }else{
                        $ckls = '';
                    }
                    
                    $ceklis_sub1 .= '<td width="25%"><input type="checkbox" name="sub1[]" value="'.$rs_sub1->fields['umdid'].'"'.$ckls.'>'.$rs_sub1->fields['name'].'</td>'; 
                }elseif($no%2==1 || $no==1) {
                    $ceklis_sub1 .= '<tr>';
                    if ($mmiid) {
                        $cek = $base->dbGetone("SELECT umssid FROM unit_mutu_sub1_sub WHERE umdid = ".$rs_sub1->fields['umdid']." AND mmiid = ".$mmiid);    
                        if ($cek) {
                            $ckls = 'checked';
                        }else{
                            $ckls = '';
                        }
                    }else{
                        $ckls = '';
                    }
                    
                    $ceklis_sub1 .= '<td width="25%"><input type="checkbox" name="sub1[]" value="'.$rs_sub1->fields['umdid'].'"'.$ckls.'>'.$rs_sub1->fields['name'].'</td>';
                }else{
                    if ($mmiid) {
                        $cek = $base->dbGetone("SELECT umssid FROM unit_mutu_sub1_sub WHERE umdid = ".$rs_sub1->fields['umdid']." AND mmiid = ".$mmiid);    
                        if ($cek) {
                            $ckls = 'checked';
                        }else{
                            $ckls = '';
                        }
                    }else{
                        $ckls = '';
                    }
                    
                    $ceklis_sub1 .= '<td width="25%"><input type="checkbox" name="sub1[]" value="'.$rs_sub1->fields['umdid'].'"'.$ckls.'>'.$rs_sub1->fields['name'].'</td>';    
                }

                if (($no % 4) == 0) {
                    $ceklis_sub1 .= '</tr>';
                }else{

                }
                $no++;
                $rs_sub1->movenext();
            }

            $rs_kelompok = $base->dbQuery("SELECT 'IMN','IMN' UNION ALL SELECT 'IMP RS','IMP RS' UNION ALL SELECT 'IMP UNIT','IMP UNIT'");

            $tpl->assign(array(
                'ceklis_sub1' => $ceklis_sub1,
                'cbkelompok'  => $rs_kelompok->getMenu2('kelompok', $kelompok, true, false, 0, 'class="textbox" id="kelompok"'.$disabled),
                'cb_utama'  => $rs_utama->getMenu2('utama', $utama, true, false, 0, 'class="textbox" id="utama" onchange="change_utama(this.value);"'),
                'cb_sub1'  => $rs_sub1->getMenu2('sub1', $sub1, true, false, 0, 'class="textbox" id="sub1"'),
                'VMMIID'        => $mmiid,
                'TITLE'         => ($mmiid == 0) ? $base->getLang('Tambah Master Indikator') : $base->getLang('Edit Master Indikator'),
                'NAMA'          => $base->getLang('Formula'),
                'VNAMA'         => $indikator_name,
                'HEADER'        => $base->getLang('Header Indikator'),
                'CBHEADER'      => $rsp->getMenu2('parent_mmiid', $parent_mmiid, true, false, 0, 'class="textbox" id="parent_mmiid" onchange="cekType();"'.$disabled),
                'TYPE'          => $base->getLang('Type Detail'),
                'CBTYPE'        => $rst->getMenu2('type_detail', $type_detail, true, false, 0, 'class="textbox" id="type_detail" onchange="cekType();"'.$disabled),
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
                'DISPLAYNYA'    => $displaynya,
            ));

            $this->tpl = $tpl;
        } /*}}}*/

    
    function sub_mutu_list_indikator ($base) /*{{{*/
        {
            //if ($this->S['userdata']->pid == 1) $base->db->debug = true;

            $tpl = $base->_get_tpl('mutu_list_indikator.html');

            $show = $this->get_var('show',1);
        $is_excel = $this->get_var('is_excel');
            $is_print = $this->get_var('is_print');
            
            $utama = $this->get_var('utama',0);
            $sub1 = $this->get_var('sub1',0);
            $sub2 = $this->get_var('sub2',0);
            $sub3 = $this->get_var('sub3',0);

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
            $kelompok = $this->get_var('kelompok');

            $day = @intval(date('t', strtotime("01-".$m."-".$y)));  
            for ($i = 1; $i <= $day; $i++) { 
                $tpl->assignDynamic('tgl', array(
                    'VTGL'  => $i,
                ));

                $tpl->parseConcatDynamic('tgl');
            }

            $addSQL = '';
            // if ($did)
            //     $addSQL = "AND b.did = ".$did;

            if ($utama)
                $addSQL .= " AND e.umid = ".$utama;

            if ($sub1)
                $addSQL .= " AND dd.umdid = ".$sub1;

            if($sub2)
                 $addSQL .= " AND d.umdid = ".$sub2;

            if($kelompok)
                $addSQL .=  "AND a.kelompok ='".$kelompok."'";


    
       if($show == '1'){

            $sql_exp = "SELECT a.mmiid, a.indikator_name, a.is_manual, a.is_aktif, a.parent_mmiid, a.type_detail,
            b.indikator_name AS header_name, b.is_manual AS header_manual, b.is_aktif AS header_status
                    FROM mutu_mst_indikator a
                    LEFT JOIN mutu_mst_indikator b ON b.mmiid = a.mmiid
                    LEFT JOIN unit_mutu_sub1_sub c ON (c.mmiid = b.mmiid OR c.mmiid = a.mmiid)
                    LEFT JOIN unit_mutu_sub1 d ON d.umdid = c.umdid
                    LEFT JOIN unit_mutu e ON d.umid = e.umid
                    WHERE a.is_aktif IS TRUE $addSQL
                    ORDER BY a.parent_mmiid, a.mmiid";
            $sql = "SELECT DISTINCT a.mmiid, a.indikator_name, a.is_manual, a.is_aktif, a.parent_mmiid, a.type_detail,
            b.indikator_name AS header_name, b.is_manual AS header_manual, b.is_aktif AS header_status
                    FROM mutu_mst_indikator a, mutu_mst_indikator b
                    LEFT JOIN unit_mutu_sub1_sub c ON c.mmiid = b.mmiid --AND c.mmiid = a.mmiid
                    LEFT JOIN unit_mutu_sub2 d ON d.umdid = c.umdid
                    LEFT JOIN unit_mutu_sub1 dd ON dd.umdid = d.umid
                    LEFT JOIN unit_mutu e ON dd.umid = e.umid
                    WHERE b.mmiid = a.parent_mmiid  AND a.is_aktif IS TRUE $addSQL
                    ORDER BY a.parent_mmiid, a.mmiid";
        // $this->myprint_r($sql);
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
                    $tr_head = '<tr><td colspan="'.$colrow.'"><b>'.$rs->fields['header_name'].'</b></td></tr>';
                else
                    $tr_head = '';

                $addSQL = "";
                if ($room_id)
                    $addSQL .= "AND room_id = '$room_id'";

                if ($utama)
                    $addSQL .= "AND utama = '$utama'";

                if ($sub1)
                    $addSQL .= "AND sub1 = '$sub1'";

                if ($sub2)
                    $addSQL .= "AND sub2 = '$sub2'";

                if ($sub3)
                    $addSQL .= "AND sub3 = '$sub3'";

                $bulan = ($m < 10) ? "0".@intval($m) : $m;
                if ($rs->fields['is_manual'] == 't'){
                    $sqld = "SELECT mmiid, DATE_PART('day', tanggal) AS tgl, jumlah
                            FROM mutu_list_indikator
                            WHERE is_show IS TRUE AND TO_CHAR(tanggal, 'MM-YYYY') = '$bulan-$y' AND mmiid = {$rs->fields['mmiid']} $addSQL";
                }
  //               elseif ($rs->fields['mmiid'] == 19 || $rs->fields['mmiid'] == 30 || $rs->fields['mmiid'] == 41) // Jumlah Pasien Baru
  //                   $sqld = "SELECT {$rs->fields['mmiid']} AS mmiid, DATE_PART('day', c.start_booked) AS tgl, COUNT(b.regpid) AS jumlah
  //                           FROM person a, regpatient b, vhotel_allbed c
  //                           WHERE a.pid = b.pid AND c.hbid = b.current_bed_nr AND c.room_prefix = '$room_id'
  //                               AND TO_CHAR(c.start_booked, 'MM-YYYY') = '$bulan-$y' AND b.is_inpatient IS TRUE
  //                           GROUP BY DATE_PART('day', c.start_booked)
  //                           UNION ALL
  //                           SELECT {$rs->fields['mmiid']} AS mmiid, DATE_PART('day', a.start_date) AS tgl, COUNT(a.regpid) AS jumlah
  //                           FROM patient_bed_usage a, vhotel_allbed b
  //                           WHERE b.hbid = a.hbid  AND b.room_prefix = '$room_id'
  //                               AND TO_CHAR(a.start_date, 'MM-YYYY') = '$bulan-$y' AND a.hbid_to IS NOT NULL
  //                           GROUP BY DATE_PART('day', a.start_date)";
  //               elseif ($rs->fields['mmiid'] == 24 || $rs->fields['mmiid'] == 33) // Jumlah Pasien Operasi
  //                   $sqld = "SELECT {$rs->fields['mmiid']} AS mmiid, DATE_PART('day', a.tgl_operasi) AS tgl, COUNT(a.regpid) AS jumlah
  //                           FROM or_order a
  //                           INNER JOIN regpatient b ON (b.regpid = a.regpid)
  //                           INNER JOIN vhotel_allbed c ON (c.hbid = b.current_bed_nr)
  //                           WHERE a.status_approve = 1 AND c.room_prefix = '$room_id' AND TO_CHAR(a.tgl_operasi, 'MM-YYYY') = '$bulan-$y'
  //                           GROUP BY DATE_PART('day', a.tgl_operasi)";
  //               elseif ($rs->fields['mmiid'] == 45) // Jumlah Pasien Bayi Lahir
  //                   $sqld = "SELECT {$rs->fields['mmiid']} AS mmiid, DATE_PART('day', b.date_birth) AS tgl, COUNT(a.childpid) AS jumlah
  //                           FROM mom_child a
  //                           INNER JOIN person b ON (b.pid = a.childpid)
  //                           INNER JOIN regpatient c ON (c.regpid = a.child_regpid)
  //                           INNER JOIN vhotel_allbed d ON (d.hbid = c.current_bed_nr)
  //                           WHERE d.room_prefix = '$room_id' AND TO_CHAR(b.date_birth, 'MM-YYYY') = '$bulan-$y'
  //                           GROUP BY DATE_PART('day', b.date_birth)";
  //               elseif ($rs->fields['mmiid'] == 26) // Jumlah Visit
  //                   $sqld = "SELECT {$rs->fields['mmiid']} AS mmiid, DATE_PART('day', a.tgl_kunjungan) AS tgl, COUNT(a.regpid) AS jumlah
  //                           FROM kunjungan_dokter a
  //                           INNER JOIN regpatient b ON (b.regpid = a.regpid)
  //                           INNER JOIN vhotel_allbed c ON (c.hbid = b.current_bed_nr)
  //                           WHERE c.room_prefix = '$room_id' AND TO_CHAR(a.tgl_kunjungan, 'MM-YYYY') = '$bulan-$y'
  //                           GROUP BY DATE_PART('day', a.tgl_kunjungan)";
        // elseif ($rs->fields['mmiid'] == 270 || $rs->fields['mmiid'] == 273) // Jumlah semua pasien true emergency yang mendapat pertolongan diunit gawat darurat dalam periode waktu yang sama
  //                   $sqld = "SELECT {$rs->fields['mmiid']} AS mmiid, DATE_PART('day', a.reg_date) AS tgl,
  //                               COUNT(CASE WHEN a.emg_type = 'Darurat' OR a.emg_type = 'Gawat Darurat' OR a.emg_type = 'True Emergency' THEN a.regpid END) AS jumlah
  //                           FROM regpatient a
  //                           INNER JOIN department b ON b.did = a.current_dept_nr
  //                           WHERE a.is_discharged = 't' AND b.dept_code IN ('ugd') AND TO_CHAR(a.reg_date, 'MM-YYYY') = '$bulan-$y'
  //                           GROUP BY tgl";
  //               elseif ($rs->fields['mmiid'] == 49) // Jumlah Operasi Cito SC
  //                   $sqld = "SELECT {$rs->fields['mmiid']} AS mmiid, DATE_PART('day', a.tgl_operasi) AS tgl, COUNT(a.regpid) AS jumlah
  //                           FROM or_order a
  //                           INNER JOIN regpatient b ON (b.regpid = a.regpid)
  //                           INNER JOIN vhotel_allbed c ON (c.hbid = b.current_bed_nr)
  //                           WHERE a.status_approve = 1 AND c.room_prefix = '$room_id' AND TO_CHAR(a.tgl_operasi, 'MM-YYYY') = '$bulan-$y' AND a.use_type = 2
  //                           GROUP BY DATE_PART('day', a.tgl_operasi)";
        // elseif ($rs->fields['mmiid'] == 143) // Jumlah Pasien Operasi Elektif
  //                   $sqld = "SELECT {$rs->fields['mmiid']} AS mmiid, DATE_PART('day', a.tgl_operasi) AS tgl, COUNT(a.ooid) AS jumlah
  //                           FROM or_order a
  //                           LEFT JOIN or_order_tdk c on a.ooid = c.ooid
  //                           LEFT JOIN or_tindakan d on c.otdkid = d.otdkid
  //                           LEFT JOIN or_jenis e on e.orjid = d.orjid
  //                           LEFT JOIN or_anastesi f ON (c.oaid=f.oaid)
  //                           LEFT JOIN or_asa g ON (c.oasaid=g.oasaid)
  //                           LEFT JOIN use_type j ON c.use_type = j.utid, regpatient b
  //                           LEFT JOIN insurance_firm h ON (b.ifirm_id = h.ifirm_id)
  //                           WHERE a.regpid = b.regpid AND a.status_approve = 1 AND c.use_type = 1
  //                               AND TO_CHAR(a.tgl_operasi, 'MM-YYYY') = '$bulan-$y' AND a.type_ok = 1
  //                           GROUP BY a.ooid, b.pid, b.reg_date, b.discharge_date, a.tgl_operasi, a.tgl_selesai, a.doctor_id,
  //                               a.log_operasi, a.is_odc, a.or_type, e.nama, d.tdkname, c.ootid, a.regpid, f.oa_name, g.asa_name,
  //                               h.ifirm_name, c.detail_tindakan, j.utname, c.jam_masuk_kamar_ok, c.jam_keluar_kamar_ok, c.jam_selesai_operasi";
  //               elseif ($rs->fields['mmiid'] == 147 || $rs->fields['mmiid'] == 149 || $rs->fields['mmiid'] == 151 || $rs->fields['mmiid'] == 153 || $rs->fields['mmiid'] == 156 || $rs->fields['mmiid'] == 158 || $rs->fields['mmiid'] == 336) // Jumlah Pasien Yang Dilakukan Operasi
  //                   $sqld = "SELECT {$rs->fields['mmiid']} AS mmiid, DATE_PART('day', a.tgl_operasi) AS tgl, COUNT(a.ooid) AS jumlah
  //                           FROM or_order a
  //                           WHERE a.status_approve = 1 AND TO_CHAR(a.tgl_operasi, 'MM-YYYY') = '$bulan-$y' AND a.type_ok = 1
  //                           GROUP BY DATE_PART('day', a.tgl_operasi)";
        // elseif ($rs->fields['mmiid'] == 189 || $rs->fields['mmiid'] == 263 || $rs->fields['mmiid'] == 264) // Jumlah Pemeriksaan Radiologi
  //                   $sqld = "SELECT {$rs->fields['mmiid']} AS mmiid, DATE_PART('day', a.tgl_order) AS tgl, COUNT(b.roid) AS jumlah
  //                           FROM radiologi_order_mst a
  //                           INNER JOIN radiologi_order b ON b.romid = a.romid
  //                           INNER JOIN radiologi_setup c ON c.rsid = b.rsid
  //                           WHERE TO_CHAR(a.tgl_order, 'MM-YYYY') = '$bulan-$y' AND a.is_valid = 't' AND c.rgrid = 109
  //                           GROUP BY DATE_PART('day', a.tgl_order)";
        // elseif ($rs->fields['mmiid'] == 174) // Jumlah Kertas Resep Dalam Sebulan
  //                   $sqld = "SELECT {$rs->fields['mmiid']} AS mmiid, DATE_PART('day', a.tanggal) AS tgl, COUNT(a.no_resep) AS jumlah
  //                           FROM transaksi a
  //                           WHERE a.not_billed = 'f' AND TO_CHAR(a.tanggal, 'MM-YYYY') = '$bulan-$y'
  //                           GROUP BY DATE_PART('day', a.tanggal)";
        // elseif ($rs->fields['mmiid'] == 182) // Jumlah Seluruh Pengambilan Sampel
  //                   $sqld = "SELECT {$rs->fields['mmiid']} AS mmiid, DATE_PART('day', a.order_date) AS tgl, COUNT(a.locid) AS jumlah
  //                           FROM laboratory_order_chem a
  //                           WHERE a.is_valid IS TRUE AND TO_CHAR(a.order_date, 'MM-YYYY') = '$bulan-$y'
  //                           GROUP BY DATE_PART('day', a.order_date)";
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
        // elseif($rs->fields['mmiid'] == 160) ## jumlah pasien yang dirawat di ICU
  //       {
                
  //                   $sqld = "
  //                   SELECT x.mmiid as mmiid,x.tgl as tgl,sum(x.jumlah) as jumlah FROM (SELECT 160 as mmiid,DATE_PART('day', a.reg_date) AS tgl,(count(a.regpid)) as jumlah
  //                   FROM regpatient a 
  //                   where a.is_inpatient = 't'
  //                   and a.current_dept_nr='5'
  //                   and ((a.current_bed_nr in (SELECT hbid FROM hotel_bed where hrid in (select hrid from hotel_room where hcid = 8))) or (a.current_bed_nr in (SELECT hbid_to::integer FROM patient_bed_usage where date(create_time)= date(now()) and hbid_to::integer in(SELECT hbid FROM hotel_bed where hrid in (select hrid from hotel_room where hcid = 8)))))
  //                   and TO_CHAR(a.reg_date, 'MM-YYYY') = '$bulan-$y' 
  //                   group by a.reg_date

  //                   UNION ALL

  //                   SELECT 160 as mmiid,DATE_PART('day', a.create_time) AS tgl,count(a.*) as jumlah
  //                       FROM patient_bed_usage a where hbid_to != ''
  //                       and a.hbid_to::integer in (SELECT hbid FROM hotel_bed where hrid in (SELECT hrid FROM hotel_room where hcid = 8))
  //                        and TO_CHAR(a.create_time, 'MM-YYYY') = '$bulan-$y'
  //                        group by a.create_time) x

  //                   group by x.mmiid,x.tgl
  //                   ";
             
  //       }
  //       elseif($rs->fields['mmiid']==28 || $rs->fields['mmiid']==242 || $rs->fields['mmiid']==323 || $rs->fields['mmiid']==238)
  //       {
  //           if($room_id == '')
  //           {

  //           }
  //           else
  //           {

  //               # set_bulan_sebelum 
  //              if($bulan == '01')
  //              {
  //               $bulan_before = '12';
  //               $tahun_before = $y-1;
  //              }
  //              else
  //              {
  //               $bulan_before = $bulan-1;
  //               $tahun_before = $y;

  //                   if($bulan_before < 10)
  //                   {
  //                       $bulan_before = '0'.$bulan_before;
  //                   }
  //              }

  //            $day_last = explode('-',date('d-'.$bulan_before.'-'.$tahun_before));

  //            $jum_before = $base->dbGetone("SELECT sum(x.jumlah) as jumlah FROM (SELECT {$rs->fields['mmiid']} as mmiid,DATE_PART('day', a.start_date) AS tgl,count(a.*) as jumlah
  //                       FROM patient_bed_usage a where hbid is not null
  //                       and a.hbid in (SELECT hbid FROM hotel_bed where hrid in (SELECT hrid FROM hotel_room where room_prefix = '".$this->get_var('room_id')."'))
  //                        and TO_CHAR(a.start_date, 'MM-YYYY') = '$bulan_before-$tahun_before'
  //                        and DATE_PART('day', a.start_date) = '".$day_last[0]."'
  //                        group by a.start_date

  //                   UNION ALL

  //                   SELECT {$rs->fields['mmiid']} as mmiid,DATE_PART('day', a.create_time) AS tgl,count(a.*) as jumlah
  //                       FROM patient_bed_usage a where hbid_to != ''
  //                       and a.hbid_to::integer in (SELECT hbid FROM hotel_bed where hrid in (SELECT hrid FROM hotel_room where room_prefix = '".$this->get_var('room_id')."'))
  //                        and TO_CHAR(a.create_time, 'MM-YYYY') = '$bulan_before-$tahun_before'
  //                        and DATE_PART('day', a.create_time) = '".$day_last[0]."'
  //                        group by a.create_time) x

  //                   group by x.mmiid,x.tgl");
             

  //           if($jum_before == '')
  //           {
  //               $jum_before = 0;
  //           }

  //            //      echo "<pre>".$ssq."</pre>";


  //           $sqld = "
  //                   SELECT x.mmiid as mmiid,x.tgl as tgl,(sum(x.jumlah) + (CASE WHEN x.tgl = 1 THEN 0 ELSE 0 END)) as jumlah FROM ( SELECT {$rs->fields['mmiid']} as mmiid,DATE_PART('day', a.start_date) AS tgl,count(a.*) as jumlah
  //                       FROM patient_bed_usage a where hbid is not null
  //                       and a.hbid::integer in (SELECT hbid FROM hotel_bed where hrid in (SELECT hrid FROM hotel_room where room_prefix = '".$this->get_var('room_id')."'))
  //                        and TO_CHAR(a.start_date, 'MM-YYYY') = '$bulan-$y'
  //                        group by a.start_date

  //                   UNION ALL

  //                   SELECT {$rs->fields['mmiid']} as mmiid,DATE_PART('day', a.create_time) AS tgl,count(a.*) as jumlah
  //                       FROM patient_bed_usage a where hbid_to != ''
  //                       and a.hbid_to::integer in (SELECT hbid FROM hotel_bed where hrid in (SELECT hrid FROM hotel_room where room_prefix = '".$this->get_var('room_id')."'))
  //                        and TO_CHAR(a.create_time, 'MM-YYYY') = '$bulan-$y'
  //                        group by a.create_time) x

  //                   group by x.mmiid,x.tgl
  //                   ";
                
  //                //echo "<pre>".$sqld."</pre>";
  //           }
  //       }
     //  elseif($rs->fields['mmiid']==184)
  //       {
  //           $sqld = "SELECT {$rs->fields['mmiid']} as mmiid,DATE_PART('day',a.order_date) as tgl,COALESCE(COUNT(a.locid),0) as jumlah
  //                                   FROM laboratory_order_chem a
  //                                   LEFT JOIN regpatient b ON (a.regpid=b.regpid)
  //                                   WHERE TO_CHAR(a.order_date, 'MM-YYYY') = '$bulan-$y'
  //                                   group by DATE_PART('day',a.order_date)
  //                                   ";
  //       }


  //       elseif($rs->fields['mmiid']==307)
  //       {
  //           $sqld = "SELECT {$rs->fields['mmiid']} as mmiid,DATE_PART('day',b.order_date) as tgl, COUNT(a.lodid) as jumlah
  //                   FROM laboratory_order_chem_detail a
  //                   LEFT JOIN bill_patient_row e ON e.bphid = 4 AND e.bill_id = a.lodid, laboratory_order_chem b, laboratory_param c, lab_paramgroup d, regpatient f
  //                   WHERE a.locid = b.locid AND a.lpid = c.lpid AND c.lpgid = d.lpgid AND TO_CHAR(b.order_date, 'MM-YYYY') = '$bulan-$y'
  //                       AND f.regpid = b.regpid
  //                       AND a.is_result IS TRUE
  //                       --AND a.is_billed='t' AND a.lpid_parent IS NULL
  //                   GROUP BY DATE_PART('day',b.order_date)";
  //       }
                else {                                      
                    // $sqld = "SELECT NULL WHERE 1=2";
                    $rs->fields['is_manual'] = 't';
                    $sqld = "SELECT mmiid, DATE_PART('day', tanggal) AS tgl, jumlah
                            FROM mutu_list_indikator
                            WHERE is_show IS TRUE AND TO_CHAR(tanggal, 'MM-YYYY') = '$bulan-$y' AND mmiid = {$rs->fields['mmiid']} $addSQL";
                }

                $rsd = $base->dbQuery($sqld);
                                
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
                            $jumlah = ($rs->fields['is_manual'] == 'f' || $is_excel=='yes' || $is_print=='yes') ? $jumlah : '<a href="#" onclick="viewData('.$rs->fields['mmiid'].', \''.$utama.'\', \''.$tgl.'\', \''.$sub1.'\', \''.$sub2.'\', \''.$sub3.'\')";>'.$jumlah.'</a>';
                            $jmlbln .= '<td align="center">'.$jumlah.'</td>';
                        }
                    }
                } else {
                    for ($i = 1; $i <= $day; $i++) {
                        $tgl = date('d-m-Y', strtotime($i.'-'.$m.'-'.$y));
                        $jumlah = ($rs->fields['is_manual'] == 'f' || $is_excel=='yes' || $is_print=='yes') ? 0 : '<a href="#" onclick="viewData('.$rs->fields['mmiid'].', \''.$utama.'\', \''.$tgl.'\', \''.$sub1.'\', \''.$sub2.'\', \''.$sub3.'\')";>0</a>';
                        $jmlbln .= '<td align="center">'.$jumlah.'</td>';
                    }
                }

                $tpl->assignDynamic('row', array(
                    'HEAD'      => $tr_head,
                    'VNAMA'      => "&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;".$rs->fields['indikator_name'],
                    'VJML'      => $jmlbln,
                    'TOTAL_PERSEN'  => $tr_tot_persen,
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
                        
        if (!$data_kosong && $show=='1') {
        $tr_tot_persen = '<tr>
                    <td colspan="' . $colrow2 . '" align="right"><b>TOTAL (%)</b>&nbsp;&nbsp;&nbsp;<i>((Numerator/Denominator) * 100)</i></td>
                    <td>&nbsp;</td>
                    <td align="center">' . $tot_persen2 . '</td>
                </tr>';
        } else {
        $tr_tot_persen = '';
        }

            if ($did != 5)
                $room_name = "-";
            elseif ($room_id == '')
                $room_name = "Semua";
            elseif ($room_id != '')
                $room_name = $this->_get_room_name($base, $room_id);

            $this->_infors($base, $tpl);


            $rs_utama = $base->dbQuery("SELECT unit,umid FROM unit_mutu WHERE is_del is FALSE");
            $rs_sub1 = $base->dbQuery("SELECT name,umdid FROM unit_mutu_sub1 WHERE umid = ".$utama." AND is_del is FALSE");
            $rs_sub2 = $base->dbQuery("SELECT name,umdid FROM unit_mutu_sub2 WHERE umid = ".$sub1." AND is_del is FALSE");
            $rs_sub3 = $base->dbQuery("SELECT name,umdid FROM unit_mutu_sub3 WHERE umid = ".$sub2." AND is_del is FALSE");
            $rs_kelompok = $base->dbQuery("SELECT 'IMN','IMN' UNION ALL SELECT 'IMP RS','IMP RS' UNION ALL SELECT 'IMP UNIT','IMP UNIT'");


            $tpl->assign(array(
                'cb_utama'  => $rs_utama->getMenu2('utama', $utama, true, false, 0, 'class="textbox" id="utama" onchange="change_utama(this.value);"'),
                'cb_sub1'  => $rs_sub1->getMenu2('sub1', $sub1, true, false, 0, 'class="textbox" id="sub1" onchange="change_sub1(this.value);"'),
                'cb_sub2'  => $rs_sub2->getMenu2('sub2', $sub2, true, false, 0, 'class="textbox" id="sub2" onchange="change_sub2(this.value);"'),
                'cb_sub3'  => $rs_sub3->getMenu2('sub3', $sub3, true, false, 0, 'class="textbox" id="sub3" onchange="change_sub3(this.value);"'),
                'cb_kelompok'  => $rs_kelompok->getMenu2('kelompok', $kelompok, true, false, 0, 'class="textbox" id="kelompok"'),
                'utama' =>$utama,
                'sub1' =>$sub1,
                'sub2' =>$sub2,
                'sub3' =>$sub3,
                'name_utama'    => $base->dbGetone("SELECT unit FROM unit_mutu WHERE umid = ".$utama),
                'name_sub1'    => $base->dbGetone("SELECT name FROM unit_mutu_sub1 WHERE umdid = ".$sub1),
                'name_sub2'    => $base->dbGetone("SELECT name FROM unit_mutu_sub2 WHERE umdid = ".$sub2),
                'name_sub3'    => $base->dbGetone("SELECT name FROM unit_mutu_sub3 WHERE umdid = ".$sub3),


                'TITLE'     => $base->getLang('LIST INDIKATOR MUTU'),
                'PERIODE'   => $base->getLang('Periode'),
                'CBBLN'     => '<select name="m" id="m" onchange="change_bln(this.value);">'.$dp->get_combo_option_month_long_ina($m)."</select>",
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
        'TOTAL_PERSEN2' => $tr_tot_persen,
        'komen_depan'=> ($show=='0') ? '<!--' : '',
            'komen_belakang'=> ($show=='0') ? '-->' : '',
            'DISP_LISTING'=> ($show=='0') ? 'display:none;' : '',
                'SID'       => MYSID,
            ));

            $this->tpl = $tpl;
        } /*}}}*/

        function sub_mutu_list_indikator_add ($base) /*{{{*/
        {
            #if ($this->S['userdata']->pid == 1) $base->db->debug = true;

            $tpl = $base->_get_tpl('mutu_list_indikator_add.html');

            $dp = New Dateparse;
            $tpl->defineDynamicBlock('row');
            $mmiid = @intval($this->get_var('mmiid'));
            $did = $this->get_var('did');
            $room_id = $this->get_var('room_id');
            $tgl = $this->get_var('tgl', date('d-m-Y'));
            $tgl =  date('Y-m-d', strtotime($tgl));
            $userid = $this->S['userdata']->pid;
            $act = $this->get_var('act');
            $sub1 = $this->get_var('sub1');
            $sub2 = $this->get_var('sub2');
            $sub3 = $this->get_var('sub3');
            $utama = $this->get_var('utama');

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
                $record['sub1'] = $sub1;
                $record['sub2'] = $sub2;
                $record['sub3'] = $sub3;
                $record['utama'] = $utama;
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
                'VDEPT'     => ($did!= '')? $base->dbGetOne("SELECT name_formal FROM department WHERE did = ".$did) : '',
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
                'VSUB1'   => $sub1,
                'VSUB2'   => $sub2,
                'VSUB3'   => $sub3,
                'VUTAMA'  => $utama,
                'SID'       => MYSID,
            ));

            $this->tpl = $tpl;
        } /*}}}*/

     function sub_mutu_laporan_rekapan_sensus_harian ($base) /*{{{*/
        {
           //if ($this->S['userdata']->pid == 1) $base->db->debug = true;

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
           // $did = $this->get_var('did', 5);

            $utama = $this->get_var('utama',0);
            $sub1 = $this->get_var('sub1',0);
            $sub2 = $this->get_var('sub2',0);
            $sub3 = $this->get_var('sub3',0);
                        
        // $m2=($m2<$m1)?$m1:$m2;
            $tinvar = $this->get_var('tinvar');
            $kelompok = $this->get_var('kelompok');

            # KHUSUS VARIABLE PER DID

            //$scm = "SELECT indikator_name as nama, mmiid FROM mutu_mst_indikator WHERE is_aktif IS TRUE AND did = '$did' ORDER BY mmiid";
            //$rm= $base->dbQuery($scm);
            //$combo_var = $rm->getMenu2('tinvar',$tinvar,true,false,0,"class='textbox' id='tinvar'");
            //$tpl->assign('VCOMBO_VAR',$combo_var);
            # END KHUSUS VARIABLE PER DID

              $addsa = "";
              $addsa2 = "";
                if($tinvar != '')
                {
                    $addsa .= " AND a.mmiid = '".$tinvar."'";
                    $addsa2 .= " AND cc.mmiid = '".$tinvar."'";
                }

              
            if($kelompok)
                $addsa .=  "AND a.kelompok ='".$kelompok."'";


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

            $addSQL = '';
            $addSQL2 = '';

            if ($utama && $utama != 0){
                $addSQL .= "AND a.utama = '$utama'";
                $addSQL2 .= "AND dd.umid = '$utama'";
               // $addSQL3 .= "AND b.unit_utama = '$utama'";
            }

            if ($sub1 && $sub1 != 0){
                $addSQL .= "AND a.sub1 = '$sub1'";
                $addSQL2 .= "AND dd.umdid = '$sub1'";
               // $addSQL3 .= "AND b.unit_sub1 = '$sub1'";
            }

            if ($sub2 && $sub2 != 0){
                $addSQL .= "AND a.sub2 = '$sub2'";
                $addSQL2 .= "AND cc.umdid = '$sub2'";
            }

            if ($sub3 && $sub3 != 0){
                $addSQL .= "AND a.sub3 = '$sub3'";
            }
          
            
            $sql = "SELECT DISTINCT a.mmiid, a.indikator_name, COALESCE(b.bln, 0) AS bln, COALESCE(b.jml, 0) AS jml,b.type_detail, a.standard,b.is_manual,b.mmiid as mmiid_detail
                    FROM mutu_mst_indikator a, mutu_mst_indikator bb
                    LEFT JOIN unit_mutu_sub1_sub cc ON cc.mmiid = bb.mmiid --AND c.mmiid = a.mmiid
                    LEFT JOIN unit_mutu_sub2 d ON d.umdid = cc.umdid
                    LEFT JOIN unit_mutu_sub1 dd ON dd.umdid = d.umid
                    LEFT JOIN unit_mutu e ON dd.umid = e.umid
                    LEFT JOIN (
      SELECT a.mmiid, b.parent_mmiid, DATE_PART('MONTH', a.tanggal) AS bln,
          SUM(a.jumlah) AS jml,b.type_detail,b.is_manual
                        FROM  mutu_mst_indikator b
                            LEFT JOIN  mutu_list_indikator a ON b.mmiid = a.mmiid
                        --WHERE a.is_show IS TRUE
          -- AND DATE_PART('YEAR', a.tanggal) = $y
          AND date(a.tanggal) BETWEEN date('$sdate') AND date('$edate')
                          WHERE 1=1 $addSQL $addSQL3 AND  a.is_show IS TRUE
                        GROUP BY a.mmiid, b.parent_mmiid, bln,b.type_detail,b.is_manual) b ON bb.mmiid = b.parent_mmiid
                    WHERE a.is_aktif IS TRUE AND  a.mmiid=bb.mmiid and a.parent_mmiid IS NULL --AND a.did = $did
                    $addsa
                    $addSQL2
                    ORDER BY a.mmiid";

            $sqlold = "SELECT DISTINCT a.mmiid, a.indikator_name, COALESCE(b.bln, 0) AS bln, COALESCE(b.jml, 0) AS jml,b.type_detail, a.standard,b.is_manual,b.mmiid as mmiid_detail
                    FROM mutu_mst_indikator a, mutu_mst_indikator bb
                    LEFT JOIN unit_mutu_sub1_sub cc ON cc.mmiid = bb.mmiid --AND c.mmiid = a.mmiid
                    LEFT JOIN unit_mutu_sub3 dd ON dd.umdid = cc.umdid
                    LEFT JOIN unit_mutu_sub2 ddd ON ddd.umid = dd.umdid
                    LEFT JOIN unit_mutu_sub1 dddd ON ddd.umid = dddd.umdid
                    LEFT JOIN (
            SELECT a.mmiid, b.parent_mmiid, DATE_PART('MONTH', a.tanggal) AS bln, 
                SUM(a.jumlah) AS jml,b.type_detail,b.is_manual
                        FROM  mutu_mst_indikator b
                            LEFT JOIN  mutu_list_indikator a ON b.mmiid = a.mmiid
                        --WHERE a.is_show IS TRUE 
                -- AND DATE_PART('YEAR', a.tanggal) = $y
                AND date(a.tanggal) BETWEEN date('$sdate') AND date('$edate')
                          WHERE 1=1 $addSQL $addSQL3
                        GROUP BY a.mmiid, b.parent_mmiid, bln,b.type_detail,b.is_manual) b ON bb.mmiid = b.parent_mmiid
                    WHERE a.is_aktif IS TRUE AND  a.mmiid=bb.mmiid  --AND a.did = $did
                    $addsa
                    $addSQL2
                    ORDER BY a.mmiid";
             //$this->myprint_r($sql);
            $rs = $base->dbQuery($sql);

            $jmls = array();

            $yes = false;
            $mmiids = '';

            $mmnyatext = array();
            while (!$rs->EOF) {
               // echo $rs->fields['type_detail'];
        if ($rs->fields['type_detail'] == '1') { //Numerator
            $data[$rs->fields['indikator_name']]['numerator'][$rs->fields('bln')] += $rs->fields['jml'];
        } else if($rs->fields['type_detail'] == '2'){
                    $data[$rs->fields['indikator_name']]['denumerator'][$rs->fields['bln']] += $rs->fields['jml'];
              
               for($x=1;$x<=12;$x++)
                {   
                        $mmnya[$rs->fields['indikator_name']][$x] = $rs->fields['mmiid'];
                        $mmnyatext[$rs->fields['indikator_name']][$x] = $rs->fields['indikator_name'];

              }
        }else { //Denumerator (['type_detail'] == '2')
           
            $jml = $rs->fields['jml'];

//             echo 'dnm = '.$mmiids.' , asli='.$rs->fields['mmiid'].' '.$yes.'<br>';
             
            if($rs->fields['is_manual']=='t')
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
                        $mmnyatext[$rs->fields['indikator_name']][$x] = $rs->fields['indikator_name'];
              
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
                //myprint_r($data);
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
                                                            //myprint_r($row);  
                                        $jumlah = $row[$i] ? $row[$i] : 0;
                    //                    $jml .= '<td align="center">'.$jumlah.'</td>';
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
              
            
                $sqla = "SELECT a.indikator_name as nama, a.mmiid FROM mutu_mst_indikator a, mutu_mst_indikator bb
                    LEFT JOIN unit_mutu_sub1_sub cc ON cc.mmiid = bb.mmiid --AND c.mmiid = a.mmiid
                    LEFT JOIN unit_mutu_sub3 dd ON dd.umdid = cc.umdid
                    LEFT JOIN unit_mutu_sub2 ddd ON ddd.umid = dd.umdid
                    LEFT JOIN unit_mutu_sub1 dddd ON ddd.umid = dddd.umdid WHERE a.is_aktif IS TRUE AND  a.mmiid=bb.mmiid $addSQL2 $addsa ORDER BY mmiid";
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
                                     //myprint_r($data);         
                            $data_denum = ($data[$vars]['denumerator'][$i] != '0' && $data[$vars]['denumerator'][$i] != '') ? $data[$vars]['denumerator'][$i] : '1';
                            //echo $data_denum.'aaa'; 
                            $arrnew[$mmnyatext[$vars][$i]][$i] = $data[$vars]['numerator'][$i]/$data_denum*100;
                            //echo $data['Pemasangan Dower Cateter sesuai Gender']['numerator'][7];
                    }

                
                }
            } 
            else
            {

            }

                    if ( $this->S['userdata']->pid == 1 ) {
                         //$this->myprint_r($mmnya);
//                        $this->myprint_r($data);
//                    }
                 //  $this-> myprint_r ($data); 
                    }
                    
                //foreach ($data as $vars => $rows) {
                  //  echo $vars;
               // }
                         $vseries = "";
                    if ($arrnew && is_array($arrnew) && count($arrnew) > 0) foreach ($data as $value => $arr_isi) {
                        //myprint_r($akun);
                        $vseries .= "{name:'{$value}', data:[";
                        $vseries_isi = "";

                        for ($bln = $m1; $bln <= $m2; $bln++)
                        {
                            if ($arrnew[$value][$bln]) $vseries_isi .= "{$arrnew[$value][$bln]},";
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
          
           
            $rs_utama = $base->dbQuery("SELECT unit,umid FROM unit_mutu WHERE is_del is FALSE ORDER BY UMID");
            $rs_sub1 = $base->dbQuery("SELECT name,umdid FROM unit_mutu_sub1 WHERE umid = ".$utama." AND is_del is FALSE");
            $rs_sub2 = $base->dbQuery("SELECT name,umdid FROM unit_mutu_sub2 WHERE umid = ".$sub1." AND is_del is FALSE");
            $rs_sub3 = $base->dbQuery("SELECT name,umdid FROM unit_mutu_sub3 WHERE umid = ".$sub2." AND is_del is FALSE");
            if($sub1 != 0){
                $rs_sub2 = $base->dbQuery("SELECT name,umdid FROM unit_mutu_sub2 WHERE umid = ".$sub1." AND is_del is FALSE");
            }else{
                $rs_sub2 = $base->dbQuery("SELECT name,umdid FROM unit_mutu_sub2 WHERE umid IN (SELECT umdid FROM unit_mutu_sub1 WHERE umid = ".$utama.") AND is_del is FALSE");
            }
            if($sub2 != 0){
                $rs_sub3 = $base->dbQuery("SELECT name,umdid FROM unit_mutu_sub3 WHERE umid = ".$sub2." AND is_del is FALSE");
            }else{
                $rs_sub3 = $base->dbQuery("SELECT name,umdid FROM unit_mutu_sub3 WHERE umid IN (SELECT umdid FROM unit_mutu_sub2 WHERE umid IN (SELECT umdid FROM unit_mutu_sub1 WHERE umid = ".$utama.") AND is_del is FALSE)");
            } 
                      
            $rs_kelompok = $base->dbQuery("SELECT 'IMU','IMU' UNION ALL SELECT 'IMN','IMN' UNION ALL SELECT 'IKR','IKR' UNION ALL SELECT 'IMP RS','IMP RS' UNION ALL SELECT 'IMS','IMS'  UNION ALL SELECT 'IMP UNIT','IMP UNIT'");
    
            if ( $this->S['userdata']->pid == 1) {
//          echo $vseries;
            }

            $tpl->assign(array(
                'cb_utama'  => $rs_utama->getMenu2('utama', $utama, true, false, 0, 'class="textbox" id="utama" onchange="change_utama(this.value);"'),
                'cb_sub1'  => $rs_sub1->getMenu2('sub1', $sub1, true, false, 0, 'class="textbox" id="sub1" onchange="change_sub1(this.value);"'),
                'cb_sub2'  => $rs_sub2->getMenu2('sub2', $sub2, true, false, 0, 'class="textbox" id="sub2" onchange="change_sub2(this.value);" required=""'),
                'cb_sub3'  => $rs_sub3->getMenu2('sub3', $sub3, true, false, 0, 'class="textbox" id="sub3" onchange="change_sub3(this.value);"'),
                'cb_kelompok'  => $rs_kelompok->getMenu2('kelompok', $kelompok, true, false, 0, 'class="textbox" id="kelompok"'),

                'utama' =>$utama,
                'sub1' =>$sub1,
                'sub2' =>$sub2,
                'sub3' =>$sub3,
                'name_utama'    => $base->dbGetone("SELECT unit FROM unit_mutu WHERE umid = ".$utama),
                'name_sub1'    => $base->dbGetone("SELECT name FROM unit_mutu_sub1 WHERE umdid = ".$sub1),
                'name_sub2'    => $base->dbGetone("SELECT name FROM unit_mutu_sub2 WHERE umdid = ".$sub2),
                'name_sub3'    => $base->dbGetone("SELECT name FROM unit_mutu_sub3 WHERE umdid = ".$sub3),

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
                //'VDEPT'     => $base->dbGetOne("SELECT name_formal FROM department WHERE is_inactive IS FALSE AND is_del IS FALSE AND did = ".$did),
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

    function sub_mutu_laporan_rekapan_sensus_harianold4oct2017 ($base) /*{{{*/
        {
           // if ($this->S['userdata']->pid == 1) $base->db->debug = true;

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
            // $this->myprint_r($sql);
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
              //  echo "tes {$rs->fields['mmiid']}";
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
                    
              
                }

            }
            else
            {
                $data[$rs->fields['indikator_name']]['denumerator'][$rs->fields['bln']] += $jml;
            }

            
                $mmiids = $rs->fields['mmiid'];

        }


        $data[$rs->fields['indikator_name']][$rs->fields['bln']] += $rs->fields['jml'];

        
        $data2[$rs->fields['indikator_name']] = $rs->fields['standard'];

                $rs->MoveNext();
                $yes = true;
            }




          //  $this->myprint_r(array_unique($datas));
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

                $data = array();
            $xml  = '';

            $no=1;
            while ( !$resa->EOF ) {
                        
               //     echo $res->fields['mmiid'];

                $data[$resa->fields['mmiid']] = $resa->fields['nama'];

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

                $s_sql = "SELECT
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
                     

                $rs2 = $base->dbQuery($s_sql);
                $arrnew = array();

                if(!$rs2->EOF) while(!$rs2->EOF){

                     if($rs2->fields['jml_denumerator'] !='0' && $rs2->fields['jml_denumerator'] !='' ) {

                                $s_res = $rs2->fields['jml_numerator'] / $rs2->fields['jml_denumerator'];
                                $s_res = round(($s_res*100),2);
                                $arrnew[$rs2->fields['mmiid']][$rs2->fields['blny']] = $s_res;
                            }

                            $rs2->movenext();
                }


                         $vseries = "";
                    if ($arrnew && is_array($arrnew) && count($arrnew) > 0) foreach ($arrnew as $akun => $arr_isi) {
                        $vseries .= "{name:'{$data[$akun]}', data:[";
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

         function sub_mutu_laporan_rekapan_sensus_harianold_3okt2016 ($base) /*{{{*/
        {
            //if ($this->S['userdata']->pid == 1) $base->db->debug = true;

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

    
        
                
        // $m2=($m2<$m1)?$m1:$m2;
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

            $sql = "SELECT a.mmiid, a.indikator_name, COALESCE(b.bln, 0) AS bln, COALESCE(b.jml, 0) AS jml,b.type_detail, a.standard
                    FROM mutu_mst_indikator a
                    LEFT JOIN (
            SELECT a.mmiid, b.parent_mmiid, DATE_PART('MONTH', a.tanggal) AS bln, 
                SUM(a.jumlah) AS jml,b.type_detail
                        FROM mutu_list_indikator a
                            INNER JOIN mutu_mst_indikator b ON b.mmiid = a.mmiid
                        WHERE a.is_show IS TRUE 
                -- AND DATE_PART('YEAR', a.tanggal) = $y
                AND date(a.tanggal) BETWEEN date('$sdate') AND date('$edate')
                        GROUP BY a.mmiid, b.parent_mmiid, bln,b.type_detail) b ON a.mmiid = b.parent_mmiid
                    WHERE a.is_aktif IS TRUE AND a.did = $did
               $addsa 
                ORDER BY a.mmiid";
            // $this->myprint_r($sql);
            $rs = $base->dbQuery($sql);

            while (!$rs->EOF) {
        if ($rs->fields['type_detail'] == '1') { //Numerator
            $data[$rs->fields['indikator_name']]['numerator'][$rs->fields('bln')] += $rs->fields['jml'];
        } else { //Denumerator (['type_detail'] == '2')
            $data[$rs->fields['indikator_name']]['denumerator'][$rs->fields('bln')] += $rs->fields['jml'];
        }

                $data[$rs->fields['indikator_name']][$rs->fields['bln']] += $rs->fields['jml'];
        $data2[$rs->fields['indikator_name']] = $rs->fields['standard'];

                $rs->MoveNext();
            }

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
                $tot_persen2 = round($tot_persen2,2);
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
            
                $sqla = "SELECT a.indikator_name as nama, a.mmiid FROM mutu_mst_indikator a WHERE a.is_aktif IS TRUE AND a.did = '$did' $addsa ORDER BY a.mmiid";
                $resa = $base->dbQuery($sqla);

                $data = array();
            $xml  = '';

            $no=1;
            while ( !$resa->EOF ) {
                        
               //     echo $res->fields['mmiid'];

                $data[$resa->fields['mmiid']] = $resa->fields['nama'];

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

                $s_sql = "SELECT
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
                        $addsa2
                    AND DATE_PART('year', aa.tanggal) = '$y'
                            GROUP BY DATE_PART('MONTH',aa.tanggal), cc.indikator_name,cc.mmiid
                            ORDER BY DATE_PART('MONTH',aa.tanggal) ";
                     

                $rs2 = $base->dbQuery($s_sql);
                $arrnew = array();

                if(!$rs2->EOF) while(!$rs2->EOF){

                     if($rs2->fields['jml_denumerator'] !='0' && $rs2->fields['jml_denumerator'] !='' ) {

                                $s_res = $rs2->fields['jml_numerator'] / $rs2->fields['jml_denumerator'];
                                $s_res = round($s_res,2);
                                $arrnew[$rs2->fields['mmiid']][$rs2->fields['blny']] = $s_res;
                            }

                            $rs2->movenext();
                }


                         $vseries = "";
                    if ($arrnew && is_array($arrnew) && count($arrnew) > 0) foreach ($arrnew as $akun => $arr_isi) {
                        $vseries .= "{name:'{$data[$akun]}', data:[";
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
                'CBDID'     => $rsd->getMenu2('did', $did, false, false, 0, 'class="textbox" id="did" onchange="change_bln(0);"'),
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
    
        function sub_mutu_laporan_rekapan_sensus_harianold19sept2017 ($base) /*{{{*/
        {
            #if ($this->S['userdata']->pid == 1) $base->db->debug = true;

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

            $sql = "SELECT a.mmiid, a.indikator_name, COALESCE(b.bln, 0) AS bln, COALESCE(b.jml, 0) AS jml,b.type_detail, a.standard
                    FROM mutu_mst_indikator a
                    LEFT JOIN (
            SELECT a.mmiid, b.parent_mmiid, DATE_PART('MONTH', a.tanggal) AS bln, 
                SUM(a.jumlah) AS jml,b.type_detail
                        FROM mutu_list_indikator a
                            INNER JOIN mutu_mst_indikator b ON b.mmiid = a.mmiid
                        WHERE a.is_show IS TRUE 
                -- AND DATE_PART('YEAR', a.tanggal) = $y
                AND date(a.tanggal) BETWEEN date('$sdate') AND date('$edate')
                        GROUP BY a.mmiid, b.parent_mmiid, bln,b.type_detail) b ON a.mmiid = b.parent_mmiid
                    WHERE a.is_aktif IS TRUE AND a.did = $did
                    ORDER BY a.mmiid";
            // $this->myprint_r($sql);
            $rs = $base->dbQuery($sql);

            while (!$rs->EOF) {
        if ($rs->fields['type_detail'] == '1') { //Numerator
            $data[$rs->fields['indikator_name']]['numerator'][$rs->fields('bln')] += $rs->fields['jml'];
        } else { //Denumerator (['type_detail'] == '2')
            $data[$rs->fields['indikator_name']]['denumerator'][$rs->fields('bln')] += $rs->fields['jml'];
        }

                $data[$rs->fields['indikator_name']][$rs->fields['bln']] += $rs->fields['jml'];
        $data2[$rs->fields['indikator_name']] = $rs->fields['standard'];

                $rs->MoveNext();
            }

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
                $tot_persen2 = round($tot_persen2,2);
            } else {
                $tot_persen2 = 0;
            }
                                                
                        $jumlah = $row[$i] ? $row[$i] : 0;
                        //$jml .= '<td align="center">'.$jumlah.'</td>';
            $jml .= '<td align="center">'.$tot_persen2.'</td>';

                        //$rata += $jumlah;
            $rata += $tot_persen2;
                    }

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
                'CBDID'     => $rsd->getMenu2('did', $did, false, false, 0, 'class="textbox" id="did" onchange="change_bln(0);"'),
                'VDEPT'     => $base->dbGetOne("SELECT name_formal FROM department WHERE is_inactive IS FALSE AND is_del IS FALSE AND did = ".$did),
                'VIEW'      => $base->getLang('View'),
                'VAR'       => $base->getLang('Besaran / Variabel'),
                'BLN'       => $base->getLang('Bulan'),
                'AVG'       => $base->getLang('Hasil'),
                'STD'       => $base->getLang('Standar'),
                'SID'       => MYSID,
                'CBBLN'     => '<select name="m" id="m" onchange="change_bln(this.value);">'.$dp->get_combo_option_month_long($m)."</select>", # bummithere
                'CBTHN'     => '<select name="y" id="y" onchange="change_bln(0);">'.$dp->get_combo_option_year($y, 2016, date('Y')).'</select>',
                'VDID'      => $did, # bummithere
                'VMON'      => $m, # bummithere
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
            #if ($this->S['userdata']->pid == 1) $base->db->debug = true;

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
                    'MINGGU'    => "MINGGU $mgu",
                ));
                $tpl->parseConcatDynamic('minggu1');
                
                $tpl->assignDynamic('minggu2',array(
                ));
                $tpl->parseConcatDynamic('minggu2');
            } else {
                $colspan = 26;
                for($i=1;$i<=$jml_mgu;$i++) {
                    $tpl->assignDynamic('minggu1',array(
                        'MINGGU'    => "MINGGU $i",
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
                            'VNO'                           => $rs->fields['urutan'],
                            'VKARAKTER'             => $rs->fields['indikator_name'],
                            'HEAD_KARAKTER'     => $head_karakter,
                            'TR_TOTAL'              => $tr_total,
                            'VJML'                      => $vjml,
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
                                    'VJML'      => ($is_print=='yes') ? $jml : $editjml,
                                    'VALIGN'    => ($ang_kep=='F') ? 'left' : 'center',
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
                                        'VJML'      => ($is_print=='yes') ? $jml : $editjml,
                                        'VALIGN'    => ($ang_kep=='F') ? 'left' : 'center',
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
                'TITLE'         => ($is_rekap=='t') ? $base->getLang('Laporan Rekapan Angka Kepuasan Pasien') : $base->getLang('List Angka Kepuasan Pasien'),
                'CBTHN'         => $cb_tahun,
                'CBBLN'         => $cb_bulan,
                'CBMGU'         => $cb_minggu,
                'VTHN'          => $thn,
                'VBLN'          => $dp->monthnamelong[$bln],
                'VMGU'          => ($mgu=='')? $base->getLang('Semua') : $base->getLang($arr_minggu[$mgu]),
                'TR_TOTAL2' => $tr_total ,
                'IS_REKAP'  => $is_rekap,
                'SID'               => MYSID,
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
            $userid = $this->S['userdata']->pid;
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
                'TITLE'         => $base->getLang('Edit Jumlah Angka Kepuasan Pasien'),
                'Periode'       => $base->getLang('Periode'),
                'THN'               => $base->getLang('Tahun'),
                'BLN'               => $base->getLang('Bulan'),
                'MGU'               => $base->getLang('Minggu ke'),
                'VAR'               => $base->getLang('Karakteristik'),
                'ANG_KEP'       => $base->getLang('Angka Kepuasan'),
                'SAVE'          => $base->getLang('Simpan'),
                'CLOSE'         => $base->getLang('Tutup'),
                'JML'               => ($ang_kep=='F') ? $base->getLang('Keterangan / Saran') : $base->getLang('Jumlah'),
                'DISP1'         => ($ang_kep=='F') ? "display:none;" : "",
                'DISP2'         => ($ang_kep=='F') ? "" : "display:none;",
                'VMMAID'        => $mmaid,
                'VMLAID'        => $mlaid,
                'VJML'          => $jumlah,
                'VKET'          => $keterangan,
                'VVAR'          => $variabel,
                'VTHN'          => $tahun,
                'VBLN'          => $bulan,
                'VBLN_TXT'  => $dp->monthnamelong[$bulan],
                'VMGU'          => $minggu,
                'VANG_KEP'  => $ang_kep,
                'VANG_KEP_TXT'=> $arr_ang_kep[$ang_kep],
                
                'SUBTITLE'  => $base->getLang('Histori 5 Jumlah (').$variabel.')',
                'NO'        => $base->getLang('No'),
                'TGL'      => $base->getLang('Tanggal Input'),
                'TGLE'      => $base->getLang('Tanggal Edit'),
                'USERE'     => $base->getLang('User Edit'),
                'SID'               => MYSID,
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
                        'VNO'                           => $rs->fields['urutan'],
                        'VKARAKTER'             => $rs->fields['indikator_name'],
                        'VJML'                      => $vjml,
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
                                'VJML'      => ($is_print == 'yes') ? $jml : $editjml,
                                'VALIGN'    => ($ang_kep=='F') ? 'left' : 'center',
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
                                    'VJML'      => ($is_print == 'yes') ? $jml : $editjml,
                                    'VALIGN'    => ($ang_kep=='F') ? 'left' : 'center',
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

    function sub_list_insiden($base){
        // if($this->S['userdata']->pid == 1) $base->db->debug = true;
            $tpl = $base->_get_tpl('list_insiden.html');
            $tpl->defineDynamicBlock('row');
        $kecelakaan = $this->get_var('kecelakaan');
        if ($kecelakaan=='t') {
                $add = "AND is_kecelakaan is TRUE";
            }else{
                $add = "";
            }
            $sql = "SELECT nama_ikp, mmiid FROM mutu_mst_ikp WHERE is_aktif IS TRUE AND COALESCE(parent_mmiid, 0) = 0 $add  ORDER BY nama_ikp";
            $rs = $base->dbQuery($sql);

            if($rs->EOF)
            {
                $tpl->assign('row','<tr><td colspan="3" align="center">Tidak ada data</td></tr>');
            }
            else
            {
                $no = 1;
                while(!$rs->EOF)
                {
                    $tpl->assignDynamic('row', array(
                    'VNO'       => $no,
                    'VNAMA'     => $rs->fields['nama_ikp'],
                    'mmiid'      => $rs->fields['mmiid'],
                    'SID'       => MYSID,
                    ));
                    $tpl->parseConcatDynamic('row');
                    $no++;
                    $rs->moveNext();
                }
            }

         $tpl->assign(array(
            'kecelakaan'   => $kecelakaan,
            ));

            $this->tpl = $tpl;
        }

        function sub_add_insiden($base){
            $tpl = $base->_get_tpl('add_insiden.html');
            $mmiid = $this->get_var('mmiid');
        $kecelakaan = $this->get_var('kecelakaan');
            if($mmiid!=="")
            {
                $act = '2';
                $sql = "SELECT * FROM mutu_mst_ikp WHERE mmiid = ".intval($mmiid);
                $rs = $base->dbQuery($sql);
                $nama_ikp = $rs->fields['nama_ikp'];
            }
            else
            {
                $act = '1';
                $nama_ikp = '';
            }
            $tpl->assign(array(
            'mmiid'   => $mmiid,
            'nama_ikp' => $nama_ikp,
        'kecelakaan'   => $kecelakaan,
            'act'    => $act,
            ));
            $this->tpl = $tpl;
        }

        function sub_insiden_act($base){
            $mmiid = $this->get_var('mmiid');
            $nama_ikp = $this->get_var('nama_ikp');
        $kecelakaan = $this->get_var('kecelakaan','f');
            $act  = $this->get_var('act');
            $userid = $this->S['userdata']->pid;
            if($act==1)
            {
                $aksi = "Tambah";
                $close = "window.close();window.opener.location.reload();";
                $mmiid = $base->dbGetOne("SELECT max(mmiid)+1 FROM mutu_mst_ikp");
//                $sql = "INSERT INTO mutu_mst_ikp(mmiid,nama_ikp,create_id,create_time) VALUES ($mmiid, '".$nama_ikp."',$userid,now())";
        $sql = "INSERT INTO mutu_mst_ikp(mmiid,nama_ikp,create_id,create_time,is_kecelakaan) VALUES ($mmiid, '".$nama_ikp."',$userid,now(),'".$kecelakaan."')";
                $ok = $base->dbQuery($sql);
            }
            else if($act==2)
            {
                $aksi = "Edit";
                $close = "window.close();window.opener.location.reload();";
                $sql = "UPDATE mutu_mst_ikp SET
                        nama_ikp = '".$nama_ikp."',
                        modify_id = $userid,
                        modify_time = now()  
                        WHERE mmiid = ".intval($mmiid);
                $ok = $base->dbQuery($sql);
            }
            else if($act==3)
            {
                $aksi = "Hapus";
                $close = "window.location.replace('?mod=mutu&cmd=list_insiden&kecelakaan=$kecelakaan');";
                $sql = "DELETE FROM mutu_mst_ikp WHERE mmiid = ".intval($mmiid);
                $ok = $base->dbQuery($sql);
            }
            
            if($ok)
            {
                die("<script>alert('$aksi Berhasil'); $close</script>");
            }
            else
            {
                die("<script>alert('$aksi Gagal'); $close</script>");
            }
        }

    function sub_list_indikator($base){
            $tpl = $base->_get_tpl('list_indikator.html');
            $tpl->defineDynamicBlock('row');
            $sql = "SELECT indikator_name, mmiid FROM mutu_mst_indikator WHERE parent_mmiid IS NULL ORDER BY mmiid";
            $rs = $base->dbQuery($sql);

            if($rs->EOF)
            {
                $tpl->assign('row','<tr><td colspan="3" align="center">Tidak ada data</td></tr>');
            }
            else
            {
                $no = 1;
                while(!$rs->EOF)
                {
                    $tpl->assignDynamic('row', array(
                    'VNO'       => $no,
                    'VNAMA'     => $rs->fields['indikator_name'],
                    'mmiid'      => $rs->fields['mmiid'],
                    'SID'       => MYSID,
                    ));
                    $tpl->parseConcatDynamic('row');
                    $no++;
                    $rs->moveNext();
                }
            }

            $this->tpl = $tpl;
        }

        function sub_add_indikator($base){
            $tpl = $base->_get_tpl('add_indikator.html');
            $mmiid = $this->get_var('mmiid');
            if($mmiid!=="")
            {
                $act = '2';
                $sql = "SELECT * FROM mutu_mst_indikator WHERE mmiid = ".intval($mmiid);
                $rs = $base->dbQuery($sql);
                $indikator_name = $rs->fields['indikator_name'];
            }
            else
            {
                $act = '1';
                $indikator_name = '';
            }
            $tpl->assign(array(
            'mmiid'   => $mmiid,
            'indikator_name' => $indikator_name,
            'act'    => $act,
            ));
            $this->tpl = $tpl;
        }

        function sub_indikator_act($base){
            $mmiid = $this->get_var('mmiid');
            $indikator_name = $this->get_var('indikator_name');
            $act  = $this->get_var('act');
            $userid = $this->S['userdata']->pid;
            if($act==1)
            {
                $aksi = "Tambah";
                $close = "window.close();window.opener.location.reload();";
                //$mmiid = $base->dbGetOne("SELECT max(mmiid)+1 FROM mutu_mst_indikator");
                $sql = "INSERT INTO mutu_mst_indikator(indikator_name,create_id,create_time) VALUES ( '".$indikator_name."',$userid,now())";
                $ok = $base->dbQuery($sql);
            }
            else if($act==2)
            {
                $aksi = "Edit";
                $close = "window.close();window.opener.location.reload();";
                $sql = "UPDATE mutu_mst_indikator SET
                        indikator_name = '".$indikator_name."',
                        modify_id = $userid,
                        modify_time = now()  
                        WHERE mmiid = ".intval($mmiid);
                $ok = $base->dbQuery($sql);
            }
            else if($act==3)
            {
                $aksi = "Hapus";
                $close = "window.location.replace('?mod=mutu&cmd=list_indikator');";
                $sql = "DELETE FROM mutu_mst_indikator WHERE mmiid = ".intval($mmiid);
                $ok = $base->dbQuery($sql);
            }
            
            if($ok)
            {
                die("<script>alert('$aksi Berhasil'); $close</script>");
            }
            else
            {
                die("<script>alert('$aksi Gagal'); $close</script>");
            }
        }

    function sub_list_kepala_unit($base)
    {
        $key = $this->get_var('key_name');
        $tpl = $base->_get_tpl('list_kepala_unit.html');

        $tpl->defineDynamicBlock('row');
        if ($key) $add_sql = " WHERE upper(name) LIKE upper('%".$key."%')";
        $rs = $base->dbQuery("SELECT * FROM mutu_mst_unit_header_kec".$add_sql);
        if($rs->EOF)
        {
            $tpl->assign('row','<tr><td align="left" colspan="3">Tidak ada data</td></tr>');
        }else{
            $no = 1;
            while(!$rs->EOF)
            {
                $tpl->assignDynamic('row',array(
                    'VNO'       => $no,
                    'VNAMA'     => $rs->fields['name'],
                    'kuid'      => $rs->fields['mmukhid'],
                    'VFUNGSI'       => $fungsi,
                ));
                $no++;
                $tpl->parseConcatDynamic('row');
                $rs->movenext();
            }
        }

        $tpl->assign(array(
             'VKEY' => $key,
        ));

        $this->tpl = $tpl;
    }

    function sub_list_kepala_unit_add($base)
    {
        $tpl = $base->_get_tpl('list_kepala_unit_add.html');
        $kuid = $this->get_var('kuid');
        $act = $this->get_var('act');
        $aksi = $this->get_var('aksi');
        $nama = $this->get_var('nama');
        $is_aktif = $this->get_var('is_aktif','t');
        if ($kuid) {
            $rs = $base->dbQuery("SELECT * FROM mutu_mst_unit_header_kec WHERE mmukhid = ".$kuid);

            $tpl->assign(array(
                 'nama' => $rs->fields['name'],
                 'is_aktif_t' => $rs->fields['is_aktif']=='t'?'checked':'',
                 'is_aktif_f' => $rs->fields['is_aktif']=='f'?'checked':'',
            ));
        }else{
            $tpl->assign(array(
                 'nama' => '',
                 'is_aktif_t' => 'checked',
                 'is_aktif_f' => '',
            ));
        }

        if ($aksi) {
            if ($act==1) {
                $insert = $base->dbQuery("INSERT INTO mutu_mst_unit_header_kec (name,create_id,create_time) VALUES ('".$nama."',".$this->S['userdata']->pid.",'NOW()')");
                die("<script language='javascript'>window.alert('Data Berhasil Ditambah');window.opener.location.reload();window.close(); </script>");
            }elseif ($act==2) {
                $update = $base->dbQuery("UPDATE mutu_mst_unit_header_kec SET name = '".$nama."',create_time='NOW()' WHERE mmukhid = ".$kuid);
                die("<script language='javascript'>window.alert('Data Berhasil Dirubah');window.opener.location.reload();window.close(); </script>");
            }elseif ($act==3) {
                $delete = $base->dbQuery("DELETE FROM mutu_mst_unit_header_kec WHERE mmukhid = ".$kuid);
                die("<script language='javascript'>window.alert('Data Berhasil Dihapus');window.opener.location.reload();window.close(); </script>");
            }else{
                
            }   
        }
        

        $tpl->assign(array(
             'act' => $act,
             'kuid' => $kuid,
        ));


        $this->tpl = $tpl;
    }

    function sub_list_ikp($base)
    {
        $key = $this->get_var('key_name');
        $tpl = $base->_get_tpl('list_ikp.html');
        $tpl->defineDynamicBlock('row');
        if ($key) $add_sql = " WHERE upper(masalah) LIKE upper('%".$key."%')";
        $rs = $base->dbQuery("SELECT * FROM jenis_permasalahan".$add_sql." ORDER BY jpid");
        if($rs->EOF)
        {
            $tpl->assign('row','<tr><td align="left" colspan="3">Tidak ada data</td></tr>');
        }else{
            $no = 1;
            while(!$rs->EOF)
            {
                $tpl->assignDynamic('row',array(
                    'VNO'       => $no,
                    'VNAMA'     => $rs->fields['masalah'],
                    'jpid'      => $rs->fields['jpid'],
                    'del'      => $rs->fields['is_del']=='t'?'#ffa4a4':'',
                ));
                $no++;
                $tpl->parseConcatDynamic('row');
                $rs->movenext();
            }
        }

        $tpl->assign(array(
             'VKEY' => $key,
        ));

        $this->tpl = $tpl;
    }

    function sub_list_ikp_add($base)
    {
        $tpl = $base->_get_tpl('list_ikp_add.html');
        $jpid = $this->get_var('jpid');
        $act = $this->get_var('act');
        $aksi = $this->get_var('aksi');
        $nama = $this->get_var('nama');
        $is_del = $this->get_var('is_del','t');
        if ($jpid) {
            $rs = $base->dbQuery("SELECT * FROM jenis_permasalahan WHERE jpid = ".$jpid);

            $tpl->assign(array(
                 'nama' => $rs->fields['masalah'],
            ));
        }else{
            $tpl->assign(array(
                 'nama' => '',
            ));
        }

        if ($aksi) {
            if ($act==1) {
                $insert = $base->dbQuery("INSERT INTO jenis_permasalahan (masalah) VALUES ('".$nama."')");
                die("<script language='javascript'>window.alert('Data Berhasil Ditambah');window.opener.location.reload();window.close(); </script>");
            }elseif ($act==2) {
                $update = $base->dbQuery("UPDATE jenis_permasalahan SET masalah = '".$nama."' WHERE jpid = ".$jpid);
                die("<script language='javascript'>window.alert('Data Berhasil Dirubah');window.opener.location.reload();window.close(); </script>");
            }elseif ($act==3) {
                $update = $base->dbQuery("UPDATE jenis_permasalahan SET is_del = 't' WHERE jpid = ".$jpid);
                die("<script language='javascript'>window.alert('Data Berhasil Dihapus');window.opener.location.reload();window.close(); </script>");
            }else{
                
            }   
        }
        

        $tpl->assign(array(
             'act' => $act,
             'jpid' => $jpid,
        ));


        $this->tpl = $tpl;
    }

    function sub_list_ikp_sub1($base)
    {
        $key = $this->get_var('key_name');
        $jpid = $this->get_var('jpid');
        $tpl = $base->_get_tpl('list_ikp_sub1.html');
        $tpl->defineDynamicBlock('row');
        if ($key) $add_sql = " AND upper(name) LIKE upper('%".$key."%')";
        $rs = $base->dbQuery("SELECT * FROM jenis_permasalahan_sub1 WHERE jpid = ".$jpid." ".$add_sql." ORDER BY jpsid");
        if($rs->EOF)
        {
            $tpl->assign('row','<tr><td align="left" colspan="3">Tidak ada data</td></tr>');
        }else{
            $no = 1;
            while(!$rs->EOF)
            {
                $tpl->assignDynamic('row',array(
                    'VNO'       => $no,
                    'VNAMA'     => $rs->fields['name'],
                    'jpsid'      => $rs->fields['jpsid'],
                    'jpid'      => $jpid,
                    'del'      => $rs->fields['is_del']=='t'?'#ffa4a4':'',
                ));
                $no++;
                $tpl->parseConcatDynamic('row');
                $rs->movenext();
            }
        }

        $tpl->assign(array(
             'VKEY' => $key,
             'jpid' => $jpid,
             'masalah_head' => $base->dbGetone("SELECT masalah FROM jenis_permasalahan WHERE jpid = ".$jpid),
        ));

        $this->tpl = $tpl;
    }

    function sub_list_ikp_sub1_add($base)
    {
        $tpl = $base->_get_tpl('list_ikp_sub1_add.html');
        $jpsid = $this->get_var('jpsid');
        $jpid = $this->get_var('jpid');
        $act = $this->get_var('act');
        $aksi = $this->get_var('aksi');
        $nama = $this->get_var('nama');
        $is_del = $this->get_var('is_del','t');
        if ($jpsid) {
            $rs = $base->dbQuery("SELECT * FROM jenis_permasalahan_sub1 WHERE jpsid = ".$jpsid);

            $tpl->assign(array(
                 'nama' => $rs->fields['name'],
            ));
        }else{
            $tpl->assign(array(
                 'nama' => '',
            ));
        }

        if ($aksi) {
            if ($act==1) {
                $insert = $base->dbQuery("INSERT INTO jenis_permasalahan_sub1 (name,jpid) VALUES ('".$nama."',".$jpid.")");
                die("<script language='javascript'>window.alert('Data Berhasil Ditambah');window.opener.location.reload();window.close(); </script>");
            }elseif ($act==2) {
                $update = $base->dbQuery("UPDATE jenis_permasalahan_sub1 SET name = '".$nama."' WHERE jpsid = ".$jpsid);
                die("<script language='javascript'>window.alert('Data Berhasil Dirubah');window.opener.location.reload();window.close(); </script>");
            }elseif ($act==3) {
                $update = $base->dbQuery("UPDATE jenis_permasalahan_sub1 SET is_del = 't' WHERE jpsid = ".$jpsid);
                die("<script language='javascript'>window.alert('Data Berhasil Dihapus');window.opener.location.reload();window.close(); </script>");
            }else{
                
            }   
        }
        

        $tpl->assign(array(
             'act' => $act,
             'jpid' => $jpid,
             'jpsid' => $jpsid,
        ));


        $this->tpl = $tpl;
    }

    function sub_list_ikp_sub2($base)
    {
        $key = $this->get_var('key_name');
        $jpid = $this->get_var('jpid');
        $tpl = $base->_get_tpl('list_ikp_sub2.html');
        $tpl->defineDynamicBlock('row');
        if ($key) $add_sql = " AND upper(name) LIKE upper('%".$key."%')";
        $rs = $base->dbQuery("SELECT * FROM jenis_permasalahan_sub2 WHERE jpid = ".$jpid." ".$add_sql." ORDER BY jpsid");
        if($rs->EOF)
        {
            $tpl->assign('row','<tr><td align="left" colspan="3">Tidak ada data</td></tr>');
        }else{
            $no = 1;
            while(!$rs->EOF)
            {
                $tpl->assignDynamic('row',array(
                    'VNO'       => $no,
                    'VNAMA'     => $rs->fields['name'],
                    'jpsid'      => $rs->fields['jpsid'],
                    'jpid'      => $jpid,
                    'del'      => $rs->fields['is_del']=='t'?'#ffa4a4':'',
                ));
                $no++;
                $tpl->parseConcatDynamic('row');
                $rs->movenext();
            }
        }

        $tpl->assign(array(
             'VKEY' => $key,
             'jpid' => $jpid,
             'masalah_head' => $base->dbGetone("SELECT name FROM jenis_permasalahan_sub1 WHERE jpsid = ".$jpid),
        ));

        $this->tpl = $tpl;
    }

    function sub_list_ikp_sub2_add($base)
    {
        $tpl = $base->_get_tpl('list_ikp_sub2_add.html');
        $jpsid = $this->get_var('jpsid');
        $jpid = $this->get_var('jpid');
        $act = $this->get_var('act');
        $aksi = $this->get_var('aksi');
        $nama = $this->get_var('nama');
        $is_del = $this->get_var('is_del','t');
        if ($jpsid) {
            $rs = $base->dbQuery("SELECT * FROM jenis_permasalahan_sub2 WHERE jpsid = ".$jpsid);

            $tpl->assign(array(
                 'nama' => $rs->fields['name'],
            ));
        }else{
            $tpl->assign(array(
                 'nama' => '',
            ));
        }

        if ($aksi) {
            if ($act==1) {
                $insert = $base->dbQuery("INSERT INTO jenis_permasalahan_sub2 (name,jpid) VALUES ('".$nama."',".$jpid.")");
                die("<script language='javascript'>window.alert('Data Berhasil Ditambah');window.opener.location.reload();window.close(); </script>");
            }elseif ($act==2) {
                $update = $base->dbQuery("UPDATE jenis_permasalahan_sub2 SET name = '".$nama."' WHERE jpsid = ".$jpsid);
                die("<script language='javascript'>window.alert('Data Berhasil Dirubah');window.opener.location.reload();window.close(); </script>");
            }elseif ($act==3) {
                $update = $base->dbQuery("UPDATE jenis_permasalahan_sub2 SET is_del = 't' WHERE jpsid = ".$jpsid);
                die("<script language='javascript'>window.alert('Data Berhasil Dihapus');window.opener.location.reload();window.close(); </script>");
            }else{
                
            }   
        }
        

        $tpl->assign(array(
             'act' => $act,
             'jpid' => $jpid,
             'jpsid' => $jpsid,
        ));


        $this->tpl = $tpl;
    }

    function sub_list_ikp_sub3($base)
    {
        $key = $this->get_var('key_name');
        $jpid = $this->get_var('jpid');
        $tpl = $base->_get_tpl('list_ikp_sub3.html');
        $tpl->defineDynamicBlock('row');
        if ($key) $add_sql = " AND upper(name) LIKE upper('%".$key."%')";
        $rs = $base->dbQuery("SELECT * FROM jenis_permasalahan_sub3 WHERE jpid = ".$jpid." ".$add_sql." ORDER BY jpsid");
        if($rs->EOF)
        {
            $tpl->assign('row','<tr><td align="left" colspan="3">Tidak ada data</td></tr>');
        }else{
            $no = 1;
            while(!$rs->EOF)
            {
                $tpl->assignDynamic('row',array(
                    'VNO'       => $no,
                    'VNAMA'     => $rs->fields['name'],
                    'jpsid'      => $rs->fields['jpsid'],
                    'jpid'      => $jpid,
                    'del'      => $rs->fields['is_del']=='t'?'#ffa4a4':'',
                ));
                $no++;
                $tpl->parseConcatDynamic('row');
                $rs->movenext();
            }
        }

        $tpl->assign(array(
             'VKEY' => $key,
             'jpid' => $jpid,
             'masalah_head' => $base->dbGetone("SELECT name FROM jenis_permasalahan_sub2 WHERE jpsid = ".$jpid),
        ));

        $this->tpl = $tpl;
    }

    function sub_list_ikp_sub3_add($base)
    {
        $tpl = $base->_get_tpl('list_ikp_sub3_add.html');
        $jpsid = $this->get_var('jpsid');
        $jpid = $this->get_var('jpid');
        $act = $this->get_var('act');
        $aksi = $this->get_var('aksi');
        $nama = $this->get_var('nama');
        $is_del = $this->get_var('is_del','t');
        if ($jpsid) {
            $rs = $base->dbQuery("SELECT * FROM jenis_permasalahan_sub3 WHERE jpsid = ".$jpsid);

            $tpl->assign(array(
                 'nama' => $rs->fields['name'],
            ));
        }else{
            $tpl->assign(array(
                 'nama' => '',
            ));
        }

        if ($aksi) {
            if ($act==1) {
                $insert = $base->dbQuery("INSERT INTO jenis_permasalahan_sub3 (name,jpid) VALUES ('".$nama."',".$jpid.")");
                die("<script language='javascript'>window.alert('Data Berhasil Ditambah');window.opener.location.reload();window.close(); </script>");
            }elseif ($act==2) {
                $update = $base->dbQuery("UPDATE jenis_permasalahan_sub3 SET name = '".$nama."' WHERE jpsid = ".$jpsid);
                die("<script language='javascript'>window.alert('Data Berhasil Dirubah');window.opener.location.reload();window.close(); </script>");
            }elseif ($act==3) {
                $update = $base->dbQuery("UPDATE jenis_permasalahan_sub3 SET is_del = 't' WHERE jpsid = ".$jpsid);
                die("<script language='javascript'>window.alert('Data Berhasil Dihapus');window.opener.location.reload();window.close(); </script>");
            }else{
                
            }   
        }
        

        $tpl->assign(array(
             'act' => $act,
             'jpid' => $jpid,
             'jpsid' => $jpsid,
        ));


        $this->tpl = $tpl;
    } 

    function sub_unit_mutu($base)
    {
        $key = $this->get_var('key_name');
        $tpl = $base->_get_tpl('unit_mutu.html');
        $tpl->defineDynamicBlock('row');
        if ($key) $add_sql = " WHERE upper(unit) LIKE upper('%".$key."%')";
        $rs = $base->dbQuery("SELECT * FROM unit_mutu".$add_sql." ORDER BY umid");
        if($rs->EOF)
        {
            $tpl->assign('row','<tr><td align="left" colspan="3">Tidak ada data</td></tr>');
        }else{
            $no = 1;
            while(!$rs->EOF)
            {
                $tpl->assignDynamic('row',array(
                    'VNO'       => $no,
                    'VNAMA'     => $rs->fields['unit'],
                    'umid'      => $rs->fields['umid'],
                    'del'      => $rs->fields['is_del']=='t'?'#ffa4a4':'',
                ));
                $no++;
                $tpl->parseConcatDynamic('row');
                $rs->movenext();
            }
        }

        $tpl->assign(array(
             'VKEY' => $key,
        ));

        $this->tpl = $tpl;
    }

    function sub_unit_mutu_add($base)
    {
        $tpl = $base->_get_tpl('unit_mutu_add.html');
        $umid = $this->get_var('umid');
        $act = $this->get_var('act');
        $aksi = $this->get_var('aksi');
        $nama = $this->get_var('nama');
        $is_del = $this->get_var('is_del','t');
        if ($umid) {
            $rs = $base->dbQuery("SELECT * FROM unit_mutu WHERE umid = ".$umid);

            $tpl->assign(array(
                 'nama' => $rs->fields['unit'],
            ));
        }else{
            $tpl->assign(array(
                 'nama' => '',
            ));
        }

        if ($aksi) {
            if ($act==1) {
                $insert = $base->dbQuery("INSERT INTO unit_mutu (unit) VALUES ('".$nama."')");
                die("<script language='javascript'>window.alert('Data Berhasil Ditambah');window.opener.location.reload();window.close(); </script>");
            }elseif ($act==2) {
                $update = $base->dbQuery("UPDATE unit_mutu SET unit = '".$nama."' WHERE umid = ".$umid);
                die("<script language='javascript'>window.alert('Data Berhasil Dirubah');window.opener.location.reload();window.close(); </script>");
            }elseif ($act==3) {
                $cek = $base->dbGetone("SELECT is_del FROM unit_mutu WHERE umid = ".$umid);
                if ($cek=='t') {
                    $update = $base->dbQuery("UPDATE unit_mutu SET is_del = 'f' WHERE umid = ".$umid);
                }else{
                    $update = $base->dbQuery("UPDATE unit_mutu SET is_del = 't' WHERE umid = ".$umid);
                }
                
                die("<script language='javascript'>window.alert('Data Berhasil Dirubah Statusnya');window.opener.location.reload();window.close(); </script>");
            }else{
                
            }   
        }
        

        $tpl->assign(array(
             'act' => $act,
             'umid' => $umid,
        ));


        $this->tpl = $tpl;
    }

    function sub_unit_mutu_sub1($base)
    {
        $key = $this->get_var('key_name');
        $umid = $this->get_var('umid');
        $tpl = $base->_get_tpl('unit_mutu_sub1.html');
        $tpl->defineDynamicBlock('row');
        if ($key) $add_sql = " AND upper(name) LIKE upper('%".$key."%')";
        $rs = $base->dbQuery("SELECT * FROM unit_mutu_sub1 WHERE umid = ".$umid." ".$add_sql." ORDER BY umdid");
        if($rs->EOF)
        {
            $tpl->assign('row','<tr><td align="left" colspan="3">Tidak ada data</td></tr>');
        }else{
            $no = 1;
            while(!$rs->EOF)
            {
                $tpl->assignDynamic('row',array(
                    'VNO'       => $no,
                    'VNAMA'     => $rs->fields['name'],
                    'umdid'      => $rs->fields['umdid'],
                    'umid'      => $umid,
                    'del'      => $rs->fields['is_del']=='t'?'#ffa4a4':'',
                ));
                $no++;
                $tpl->parseConcatDynamic('row');
                $rs->movenext();
            }
        }

        $tpl->assign(array(
             'VKEY' => $key,
             'umid' => $umid,
             'unit_head' => $base->dbGetone("SELECT unit FROM unit_mutu WHERE umid = ".$umid),
        ));

        $this->tpl = $tpl;
    }

    function sub_unit_mutu_sub1_add($base)
    {
        $tpl = $base->_get_tpl('unit_mutu_sub1_add.html');
        $umdid = $this->get_var('umdid');
        $umid = $this->get_var('umid');
        $act = $this->get_var('act');
        $aksi = $this->get_var('aksi');
        $nama = $this->get_var('nama');
        $is_del = $this->get_var('is_del','t');
        if ($umdid) {
            $rs = $base->dbQuery("SELECT * FROM unit_mutu_sub1 WHERE umdid = ".$umdid);

            $tpl->assign(array(
                 'nama' => $rs->fields['name'],
            ));
        }else{
            $tpl->assign(array(
                 'nama' => '',
            ));
        }

        if ($aksi) {
            if ($act==1) {
                $insert = $base->dbQuery("INSERT INTO unit_mutu_sub1 (name,umid) VALUES ('".$nama."',".$umid.")");
                die("<script language='javascript'>window.alert('Data Berhasil Ditambah');window.opener.location.reload();window.close(); </script>");
            }elseif ($act==2) {
                $update = $base->dbQuery("UPDATE unit_mutu_sub1 SET name = '".$nama."' WHERE umdid = ".$umdid);
                die("<script language='javascript'>window.alert('Data Berhasil Dirubah');window.opener.location.reload();window.close(); </script>");
            }elseif ($act==3) {
                $cek = $base->dbGetone("SELECT is_del FROM unit_mutu_sub1 WHERE umdid = ".$umdid);
                if ($cek=='t') {
                    $update = $base->dbQuery("UPDATE unit_mutu_sub1 SET is_del = 'f' WHERE umdid = ".$umdid);
                }else{
                    $update = $base->dbQuery("UPDATE unit_mutu_sub1 SET is_del = 't' WHERE umdid = ".$umdid);
                }
                
                die("<script language='javascript'>window.alert('Data Berhasil Dirubah Statusnya');window.opener.location.reload();window.close(); </script>");

                /*$update = $base->dbQuery("UPDATE unit_mutu_sub1 SET is_del = 't' WHERE umdid = ".$umdid);
                die("<script language='javascript'>window.alert('Data Berhasil Dihapus');window.opener.location.reload();window.close(); </script>");*/
            }else{
                
            }   
        }
        

        $tpl->assign(array(
             'act' => $act,
             'umid' => $umid,
             'umdid' => $umdid,
        ));


        $this->tpl = $tpl;
    }

    function sub_unit_mutu_sub2($base)
    {
        $key = $this->get_var('key_name');
        $umid = $this->get_var('umid');
        $tpl = $base->_get_tpl('unit_mutu_sub2.html');
        $tpl->defineDynamicBlock('row');
        if ($key) $add_sql = " AND upper(name) LIKE upper('%".$key."%')";
        $rs = $base->dbQuery("SELECT * FROM unit_mutu_sub2 WHERE umid = ".$umid." ".$add_sql." ORDER BY umdid");
        if($rs->EOF)
        {
            $tpl->assign('row','<tr><td align="left" colspan="3">Tidak ada data</td></tr>');
        }else{
            $no = 1;
            while(!$rs->EOF)
            {
                $tpl->assignDynamic('row',array(
                    'VNO'       => $no,
                    'VNAMA'     => $rs->fields['name'],
                    'umdid'      => $rs->fields['umdid'],
                    'umid'      => $umid,
                    'del'      => $rs->fields['is_del']=='t'?'#ffa4a4':'',
                ));
                $no++;
                $tpl->parseConcatDynamic('row');
                $rs->movenext();
            }
        }

        $tpl->assign(array(
             'VKEY' => $key,
             'umid' => $umid,
             'unit_head' => $base->dbGetone("SELECT name FROM unit_mutu_sub1 WHERE umdid = ".$umid),
        ));

        $this->tpl = $tpl;
    }

    function sub_unit_mutu_sub2_add($base)
    {
        $tpl = $base->_get_tpl('unit_mutu_sub2_add.html');
        $umdid = $this->get_var('umdid');
        $umid = $this->get_var('umid');
        $act = $this->get_var('act');
        $aksi = $this->get_var('aksi');
        $nama = $this->get_var('nama');
        $is_del = $this->get_var('is_del','t');
        if ($umdid) {
            $rs = $base->dbQuery("SELECT * FROM unit_mutu_sub2 WHERE umdid = ".$umdid);

            $tpl->assign(array(
                 'nama' => $rs->fields['name'],
            ));
        }else{
            $tpl->assign(array(
                 'nama' => '',
            ));
        }

        echo $aksi;
        if ($aksi) {
            if ($act==1) {
                $insert = $base->dbQuery("INSERT INTO unit_mutu_sub2 (name,umid) VALUES ('".$nama."',".$umid.")");
                die("<script language='javascript'>window.alert('Data Berhasil Ditambah');window.opener.location.reload();window.close(); </script>");
            }elseif ($act==2) {
                $update = $base->dbQuery("UPDATE unit_mutu_sub2 SET name = '".$nama."' WHERE umdid = ".$umdid);
                die("<script language='javascript'>window.alert('Data Berhasil Dirubah');window.opener.location.reload();window.close(); </script>");
            }elseif ($act==3) {
                $cek = $base->dbGetone("SELECT is_del FROM unit_mutu_sub2 WHERE umdid = ".$umdid);
                if ($cek=='t') {
                    $update = $base->dbQuery("UPDATE unit_mutu_sub2 SET is_del = 'f' WHERE umdid = ".$umdid);
                }else{
                    $update = $base->dbQuery("UPDATE unit_mutu_sub2 SET is_del = 't' WHERE umdid = ".$umdid);
                }
                die("<script language='javascript'>window.alert('Data Berhasil Dirubah Statusnya');window.opener.location.reload();window.close(); </script>");
                // $update = $base->dbQuery("UPDATE unit_mutu_sub2 SET is_del = 't' WHERE umdid = ".$umdid);
                // die("<script language='javascript'>window.alert('Data Berhasil Dihapus');window.opener.location.reload();window.close(); </script>");
            }else{
                
            }   
        }
        

        $tpl->assign(array(
             'act' => $act,
             'umid' => $umid,
             'umdid' => $umdid,
        ));


        $this->tpl = $tpl;
    }

    function sub_unit_mutu_sub3($base)
    {
        $key = $this->get_var('key_name');
        $umid = $this->get_var('umid');
        $tpl = $base->_get_tpl('unit_mutu_sub3.html');
        $tpl->defineDynamicBlock('row');
        if ($key) $add_sql = " AND upper(name) LIKE upper('%".$key."%')";
        $rs = $base->dbQuery("SELECT * FROM unit_mutu_sub3 WHERE umid = ".$umid." ".$add_sql." ORDER BY umdid");
        if($rs->EOF)
        {
            $tpl->assign('row','<tr><td align="left" colspan="3">Tidak ada data</td></tr>');
        }else{
            $no = 1;
            while(!$rs->EOF)
            {
                $tpl->assignDynamic('row',array(
                    'VNO'       => $no,
                    'VNAMA'     => $rs->fields['name'],
                    'umdid'      => $rs->fields['umdid'],
                    'umid'      => $umid,
                    'del'      => $rs->fields['is_del']=='t'?'#ffa4a4':'',
                ));
                $no++;
                $tpl->parseConcatDynamic('row');
                $rs->movenext();
            }
        }

        $tpl->assign(array(
             'VKEY' => $key,
             'umid' => $umid,
             'unit_head' => $base->dbGetone("SELECT name FROM unit_mutu_sub2 WHERE umdid = ".$umid),
        ));

        $this->tpl = $tpl;
    }

    function sub_unit_mutu_sub3_add($base)
    {
        $tpl = $base->_get_tpl('unit_mutu_sub3_add.html');
        $umdid = $this->get_var('umdid');
        $umid = $this->get_var('umid');
        $act = $this->get_var('act');
        $aksi = $this->get_var('aksi');
        $nama = $this->get_var('nama');
        $is_del = $this->get_var('is_del','t');
        if ($umdid) {
            $rs = $base->dbQuery("SELECT * FROM unit_mutu_sub3 WHERE umdid = ".$umdid);

            $tpl->assign(array(
                 'nama' => $rs->fields['name'],
            ));
        }else{
            $tpl->assign(array(
                 'nama' => '',
            ));
        }

        if ($aksi) {    
            if ($act==1) {
                $insert = $base->dbQuery("INSERT INTO unit_mutu_sub3 (name,umid) VALUES ('".$nama."',".$umid.")");
                die("<script language='javascript'>window.alert('Data Berhasil Ditambah');window.opener.location.reload();window.close(); </script>");
            }elseif ($act==2) {
                $update = $base->dbQuery("UPDATE unit_mutu_sub3 SET name = '".$nama."' WHERE umdid = ".$umdid);
                die("<script language='javascript'>window.alert('Data Berhasil Dirubah');window.opener.location.reload();window.close(); </script>");
            }elseif ($act==3) {
                $cek = $base->dbGetone("SELECT is_del FROM unit_mutu_sub3 WHERE umdid = ".$umdid);
                if ($cek=='t') {
                    $update = $base->dbQuery("UPDATE unit_mutu_sub3 SET is_del = 'f' WHERE umdid = ".$umdid);
                }else{
                    $update = $base->dbQuery("UPDATE unit_mutu_sub3 SET is_del = 't' WHERE umdid = ".$umdid);
                }
                die("<script language='javascript'>window.alert('Data Berhasil Dirubah Statusnya');window.opener.location.reload();window.close(); </script>");
                // $update = $base->dbQuery("UPDATE unit_mutu_sub3 SET is_del = 't' WHERE umdid = ".$umdid);
                // die("<script language='javascript'>window.alert('Data Berhasil Dihapus');window.opener.location.reload();window.close(); </script>");
            }else{
                
            }   
        }
        

        $tpl->assign(array(
             'act' => $act,
             'umid' => $umid,
             'umdid' => $umdid,
        ));


        $this->tpl = $tpl;
    }

    function sub_lap_investigasi($base)
    {
        $tpl = $base->_get_tpl('lap_investigasi.html');

        $is_excel = $this->get_var('is_excel');
        if ($is_excel) {
            header('content-type: application/vnd.ms-excel');
            header('Content-Disposition: attachment; filename=lap_insiden_sentra_medika.xls');
            $tpl = $base->_get_tpl('lap_investigasi_xls.html');
            // CSS. dadan 2006-08-31
            $filename   = $base->kcfg['basedir']."/images/style.css";
            $fd         = fopen ($filename, "r");
            $css        = fread ($fd, filesize ($filename));
            fclose ($fd);
            $tpl->assign('STYLE.CSS'    , $css);            
        }
        
        $tgl1 = $this->get_var('tgl1' , date('d-m-Y'));
        $tgl2 = $this->get_var('tgl2' , date('d-m-Y'));

        $dp = New Dateparse;
        $tpl->defineDynamicBlock('row');

        $rs = $base->dbQuery("SELECT * FROM mutu_investigasi WHERE date(create_time) BETWEEN date('".$tgl1."') AND date('".$tgl2."') ORDER BY create_time");

        if ($rs->EOF)
            $tpl->assign('row' , '<tr><td colspan="13" align="center">Data Tidak Ditemukan</td></tr>');

        $no = 1;
        while (!$rs->EOF) {
            $data = unserialize($rs->fields['data']);

            $tpl->assignDynamic('row', array(
                'no' => $no++, 
                'miid' => $rs->fields['miid'],
                'data2' => $data['data2'],
                'data3' => $data['data3'],
                'data4' => $data['data4'],
                'data5' => $data['data5'],
                'data6' => $data['data6'],
                'data7' => $data['data7'],
                'data8' => $data['data8'],
                'data9' => $data['data9'],
                'data10' => $data['data10'],
                'data11' => $data['data11'],
            ));
            $tpl->parseConcatDynamic('row');
            $rs->movenext();
        }


        $this->_infors($base, $tpl);
        $tpl->assign(array(
            'TGL'         => $tgl1,
            'TGL2'        => $tgl2,
            'TITLE'         => $base->getLang("Laporan Investigasi Baru RS Royal Progress"),
            'MYSID' => SID,
        ));

        $this->tpl = $tpl;   
    }

    function sub_lap_investigasi_add($base)
    {
        if ($this->get_var('print')) {
            $tpl = $base->_get_tpl('lap_investigasi_print.html');    
        }else{
            $tpl = $base->_get_tpl('lap_investigasi_add.html');
        }

        $miid = $this->get_var('miid');

        if ($miid) {
            $rs = $base->dbQuery("SELECT * FROM mutu_investigasi WHERE miid = ".$miid);
        $rs_ikp = $base->dbQuery("SELECT * FROM jenis_permasalahan WHERE jpid IN (".$rs->fields['header_masalah'].") ORDER BY jpid");
        }else{
            $rs = $base->dbQuery("SELECT * FROM mutu_investigasi WHERE 1 = 2");
        $rs_ikp = $base->dbQuery("SELECT * FROM jenis_permasalahan WHERE is_del is FALSE ORDER BY jpid");
        }

        $data = unserialize($rs->fields['data']);

        $this->_infors($base, $tpl);

        $mst_ikp = '';
        $no = 3;
        $ar_sub1 = explode(',', $rs->fields['data_sub1']);
        $ar_sub2 = explode(',', $rs->fields['data_sub2']);
        $ar_sub3 = explode(',', $rs->fields['data_sub3']);

        $ar_sub1x = count($ar_sub1);
        $ar_sub2x = count($ar_sub2);
        $ar_sub3x = count($ar_sub3);
    $header_masalah = '';
        while (!$rs_ikp->EOF) {
         
            for ($i=0; $i < $ar_sub1x; $i++) { 
                $ada = 0;
                $isi_sub1 = '';
                $sub1 = explode(':', $ar_sub1[$i]);
                if ($rs_ikp->fields['jpid'] == $sub1[0]) {
                    $def = $sub1[1];
                    $rs_sub1 = $base->dbQuery("SELECT name,jpsid FROM jenis_permasalahan_sub1 WHERE (is_del is FALSE OR jpsid = ".$def.") AND jpid = ".$rs_ikp->fields['jpid']);
                    $cbsub1 = $rs_sub1->getMenu2('ikp_'.$rs_ikp->fields['jpid'],$def, true, false, true, 'class="textbox" style="width:100%" id="ikp_'.$rs_ikp->fields['jpid'].'" onchange="change_dinamis(this.value,'.$rs_ikp->fields['jpid'].')"');
                    $ada = 1;
                    $isi_sub1 = $sub1[1];
                    break;
                }
            }

            if($ada == 0){
                $rs_sub1 = $base->dbQuery("SELECT name,jpsid FROM jenis_permasalahan_sub1 WHERE is_del is FALSE AND jpid = ".$rs_ikp->fields['jpid']);
                $cbsub1 = $rs_sub1->getMenu2('ikp_'.$rs_ikp->fields['jpid'], '' , true, false, true, 'class="textbox" style="width:100%" id="ikp_'.$rs_ikp->fields['jpid'].'" onchange="change_dinamis(this.value,'.$rs_ikp->fields['jpid'].')"');
            }

            if ($isi_sub1!='') {
                for ($i=0; $i < $ar_sub2x; $i++) { 
                    $ada2 = 0;
                    $isi_sub2 = '';
                    $sub2 = explode(':', $ar_sub2[$i]);
                    if ($rs_ikp->fields['jpid'] == $sub2[0]) {
                        $def = $sub2[1];
                        $rs_sub2 = $base->dbQuery("SELECT name,jpsid FROM jenis_permasalahan_sub2 WHERE (is_del is FALSE OR jpsid = ".$def.") AND jpid = ".$isi_sub1);
                        $cbsub2 = $rs_sub2->getMenu2('ikp_sub1_'.$rs_ikp->fields['jpid'],$def, true, false, true, 'class="textbox" style="width:100%" id="ikp_sub1_'.$rs_ikp->fields['jpid'].'" onchange="change_dinamis(this.value,'.$rs_ikp->fields['jpid'].')"');
                        $ada2 = 1;
                        $isi_sub2 = $sub2[1];
                        break;
                    }
                }
                
                if($ada2 == 0){
                    $cbsub2 = '<select name="ikp_sub1_'.$rs_ikp->fields['jpid'].'" id="ikp_sub1_'.$rs_ikp->fields['jpid'].'" style="display:none;width:100%" onchange="change_dinamis2(this.value,'.$rs_ikp->fields['jpid'].')">
                                    <option value=""></option>
                                </select>';
                }   
            }else{
                $cbsub2 = '<select name="ikp_sub1_'.$rs_ikp->fields['jpid'].'" id="ikp_sub1_'.$rs_ikp->fields['jpid'].'" style="display:none;width:100%" onchange="change_dinamis2(this.value,'.$rs_ikp->fields['jpid'].')">
                                    <option value=""></option>
                                </select>';
            }

            if ($isi_sub2!='') {
                for ($i=0; $i < $ar_sub3x; $i++) { 
                    $ada2 = 0;
                    $isi_sub3 = '';
                    $sub3 = explode(':', $ar_sub3[$i]);
                    if ($rs_ikp->fields['jpid'] == $sub3[0]) {
                        $def = $sub3[1];
                        $rs_sub3 = $base->dbQuery("SELECT name,jpsid FROM jenis_permasalahan_sub3 WHERE (is_del is FALSE OR jpsid = ".$def.") AND jpid = ".$isi_sub2);
                        $cbsub3 = $rs_sub3->getMenu2('ikp_sub2_'.$rs_ikp->fields['jpid'],$def, true, false, true, 'class="textbox" style="width:100%" id="ikp_sub2_'.$rs_ikp->fields['jpid'].'"');
                        $ada2 = 1;
                        $isi_sub3 = $sub3[1];
                        break;
                    }
                }
                
                if($ada2 == 0){
                    $cbsub3 = '<select name="ikp_sub2_'.$rs_ikp->fields['jpid'].'" id="ikp_sub2_'.$rs_ikp->fields['jpid'].'" style="display:none;width:100%">
                                    <option value=""></option>
                                </select>';
                }   
            }else{
                $cbsub3 = '<select name="ikp_sub2_'.$rs_ikp->fields['jpid'].'" id="ikp_sub2_'.$rs_ikp->fields['jpid'].'" style="display:none;width:100%">
                                    <option value=""></option>
                                </select>';
            }

            if ($this->get_var('print')) {
                $mst_ikp .= '<tr>
                                <td style="border:1px solid;" class="label">'.$no++.'</td>
                                <td style="border:1px solid;" class="label">'.$rs_ikp->fields['masalah'].'</td>
                                <td style="border:1px solid;">
                                    '.$cbsub1.'
                                    <br>
                                    '.$cbsub2.'
                                    <br>
                                    '.$cbsub3.'
                                </td>
                            </tr>';
            }else{
                $mst_ikp .= '<tr>
                                <td class="label">'.$no++.'</td>
                                <td class="label">'.$rs_ikp->fields['masalah'].'</td>
                                <td>
                                    '.$cbsub1.'
                                    '.$cbsub2.'
                                    '.$cbsub3.'
                                </td>
                            </tr>';
            }
        $header_masalah .= $rs_ikp->fields['jpid'].",";
            $rs_ikp->movenext();
        }

        $tpl->assign(array(
            'mst_ikp'   => $mst_ikp,
        'header_masalah' => substr($header_masalah, 0,-1),
            'miid'  => $miid,
            'data1' => $data['data1'] == '' ? date('d F Y') : $data['data1'],
            'data2' => $data['data2'],
            'data3' => $data['data3'],
            'data4' => $data['data4'],
            'data5' => $data['data5'],
            'data6' => $data['data6'],
            'data7' => $data['data7'],
            'data8' => $data['data8'],
            'data9' => $data['data9'],
            'data10' => $data['data10'],
            'data11' => $data['data11'],
            'data12' => $data['data12'],
            'data13' => $data['data13'],
            'data14' => $data['data14'],
            'data15' => $data['data15'],
            'data16' => $data['data16'],
            'data17' => $data['data17'],
            'data18' => $this->get_var('print') ? nl2br($data['data18']) : $data['data18'],
            'data19' => $data['data19'],
            'data20' => $data['data20'],
            'data21' => $data['data21'],
            'data22' => $data['data22'],
            'data23' => $data['data23'],
            'data24' => $data['data24'],
            'data25' => $data['data25'],
            'data26' => $data['data26'],
            'data27' => $data['data27'],
            'data28' => $data['data28'],
            'data29' => $this->get_var('print') ? nl2br($data['data29']) : $data['data29'],
            'data30' => $this->get_var('print') ? nl2br($data['data30']) : $data['data30'],
            'data31' => $this->get_var('print') ? nl2br($data['data31']) : $data['data31'],
            'data32' => $this->get_var('print') ? nl2br($data['data32']) : $data['data32'],
            'data33' => $data['data33'],
            'data34' => $data['data34'],
            'SRC_IMAGE_TTD' => $data['data33'],
            'MYSID' => SID,
        ));

        $this->tpl = $tpl;   
    }

    function sub_act_lap_investigasi($base)
    {
        // $base->db->debug=true;

        $utama = $base->dbQuery("SELECT * FROM jenis_permasalahan WHERE is_del is FALSE ORDER BY jpid");
        $data_sub1 = "";
        $data_sub2 = "";
        $data_sub3 = "";
        while (!$utama->EOF) {
            if ($this->get_var('ikp_'.$utama->fields['jpid']) && $this->get_var('ikp_'.$utama->fields['jpid']) != 0)
                $data_sub1 .= $utama->fields['jpid'].":".$this->get_var('ikp_'.$utama->fields['jpid']).",";

            if ($this->get_var('ikp_sub1_'.$utama->fields['jpid']) && $this->get_var('ikp_sub1_'.$utama->fields['jpid']) != 0)
                $data_sub2 .= $utama->fields['jpid'].":".$this->get_var('ikp_sub1_'.$utama->fields['jpid']).",";

            if ($this->get_var('ikp_sub2_'.$utama->fields['jpid']) && $this->get_var('ikp_sub2_'.$utama->fields['jpid']) != 0)
                $data_sub3 .= $utama->fields['jpid'].":".$this->get_var('ikp_sub2_'.$utama->fields['jpid']).",";

            $utama->movenext();
        }

        $data_sub1 =  substr($data_sub1,0,-1);
        $data_sub2 =  substr($data_sub2,0,-1);
        $data_sub3 =  substr($data_sub3,0,-1);

        $miid = $this->get_var('miid');
        $data['data_sub1'] = $data_sub1;
        $data['data_sub2'] = $data_sub2;
        $data['data_sub3'] = $data_sub3;
    $data['header_masalah'] = $this->get_var('header_masalah');
        $data['data1'] = $this->get_var('data1');
        $data['data2'] = $this->get_var('data2');
        $data['data3'] = $this->get_var('data3');
        $data['data4'] = $this->get_var('data4');
        $data['data5'] = $this->get_var('data5');
        $data['data6'] = $this->get_var('data6');
        $data['data7'] = $this->get_var('data7');
        $data['data8'] = $this->get_var('data8');
        $data['data9'] = $this->get_var('data9');
        $data['data10'] = $this->get_var('data10');
        $data['data11'] = $this->get_var('data11');
        $data['data12'] = $this->get_var('data12');
        $data['data13'] = $this->get_var('data13');
        $data['data14'] = $this->get_var('data14');
        $data['data15'] = $this->get_var('data15');
        $data['data16'] = $this->get_var('data16');
        $data['data17'] = $this->get_var('data17');
        $data['data18'] = $this->get_var('data18');
        $data['data19'] = $this->get_var('data19');
        $data['data20'] = $this->get_var('data20');
        $data['data21'] = $this->get_var('data21');
        $data['data22'] = $this->get_var('data22');
        $data['data23'] = $this->get_var('data23');
        $data['data24'] = $this->get_var('data24');
        $data['data25'] = $this->get_var('data25');
        $data['data26'] = $this->get_var('data26');
        $data['data27'] = $this->get_var('data27');
        $data['data28'] = $this->get_var('data28');
        $data['data29'] = $this->get_var('data29');
        $data['data30'] = $this->get_var('data30');
        $data['data31'] = $this->get_var('data31');
        $data['data32'] = $this->get_var('data32');
        $data['data33'] = $this->get_var('data33');
        $data['data34'] = $this->get_var('data34');

        $data_post = serialize($data);

        $data['data'] = $data_post;
        if ($miid) {
            $data['modify_id'] = $this->S['userdata']->pid;
            $data['modify_time'] = 'NOW()';

            $sql = "SELECT * FROM mutu_investigasi WHERE miid = ".$miid;
            $rs = $base->dbQuery($sql);
            $newsql = $base->db->GetUpdateSQL($rs, $data);
            $ok = $base->dbQuery($newsql);

        }else{
            $data['create_id'] = $this->S['userdata']->pid;
            $data['create_time'] = 'NOW()';

            $sql = "SELECT * FROM mutu_investigasi WHERE 1=2";
            $rs  = $base->dbQuery($sql);
            $newsql = $base->db->GetInsertSQL($rs, $data);
            $ok = $base->dbQuery($newsql);
        }

        die("<script>window.location.replace('?mod=mutu&cmd=lap_investigasi&".MYSID."');</script>");
    }

    function sub_lap_insiden($base)
    {
        $tpl = $base->_get_tpl('lap_insiden.html');
        //$base->db->debug=true;
        $is_excel = $this->get_var('is_excel');
        if ($is_excel) {
            header('content-type: application/vnd.ms-excel');
            header('Content-Disposition: attachment; filename=lap_insiden_sentra_medika.xls');
            $tpl = $base->_get_tpl('lap_insiden_xls.html');
            // CSS. dadan 2006-08-31
            $filename   = $base->kcfg['basedir']."/images/style.css";
            $fd         = fopen ($filename, "r");
            $css        = fread ($fd, filesize ($filename));
            fclose ($fd);
            $tpl->assign('STYLE.CSS'    , $css);            
        }
        
        $tgl1 = $this->get_var('tgl1' , date('d-m-Y'));
        $tgl2 = $this->get_var('tgl2' , date('d-m-Y'));
            $utama = $this->get_var('utama',0);
            $sub1 = $this->get_var('sub1',0);
            $sub2 = $this->get_var('sub2',0);
            $sub3 = $this->get_var('sub3',0);

      // $m2=($m2<$m1)?$m1:$m2;
            $tinvar = $this->get_var('tinvar');
            $kelompok = $this->get_var('kelompok');


        $dp = New Dateparse;
        $tpl->defineDynamicBlock('row');
      
        
            if ($utama && $utama != 0){
                $addSQL .= "AND d.umid = '$utama'";
            }

            if ($sub1 && $sub1 != 0){
                $addSQL .= "AND c.umdid = '$sub1'";
            }

            if ($sub2 && $sub2 != 0){
                $addSQL .= "AND b.umdid = '$sub2'";
            }

        $rs = $base->dbQuery("SELECT a.* 
                              FROM mutu_insiden a  
                              LEFT JOIN unit_mutu_sub2 b  on a.unit_kerja = b.umdid
                              LEFT JOIN unit_mutu_sub1 c on b.umid =  c.umdid
                              LEFT JOIN unit_mutu d on d.umid = c.umid
                              WHERE date(a.create_time) BETWEEN date('".$tgl1."') AND date('".$tgl2."') $addSQL  ORDER BY a.create_time");

        if ($rs->EOF)
            $tpl->assign('row' , '<tr><td colspan="13" align="center">Data Tidak Ditemukan</td></tr>');

        $no = 1;
        while (!$rs->EOF) {
            $data = unserialize($rs->fields['data']);

            $tpl->assignDynamic('row', array(
                'no' => $no++, 
                'miid' => $rs->fields['miid'],
                'data1' => $data['data1'],
                'data2' => $data['data2'],
                'data3' => ($rs->fields['unit_kerja'] != '') ? $base->dbgetone("SELECT name from unit_mutu_sub2 WHERE umdid = ".$rs->fields['unit_kerja']) : $data['data3'],
                'data16' => $data['data16'],
                'data30' => $data['data30'],
                'perif' => $rs->fields['is_verif'] == 't' ? ('Terverifikasi Oleh : '.$base->dbGetone("SELECT name_real FROM person WHERE pid = ".$rs->fields['verif_by'])." (".date('d-m-Y H:i',strtotime($rs->fields['verif_time'])).")") : 'Belum Diverifikasi',
                'disp_perif' => $rs->fields['is_verif'] == 't' ? 'none' : '',
            ));
            $tpl->parseConcatDynamic('row');
            $rs->movenext();
        }

        
      $rs_utama = $base->dbQuery("SELECT unit,umid FROM unit_mutu WHERE is_del is FALSE ORDER BY UMID");
            $rs_sub1 = $base->dbQuery("SELECT name,umdid FROM unit_mutu_sub1 WHERE umid = ".$utama." AND is_del is FALSE");
            $rs_sub2 = $base->dbQuery("SELECT name,umdid FROM unit_mutu_sub2 WHERE umid = ".$sub1." AND is_del is FALSE");
            $rs_sub3 = $base->dbQuery("SELECT name,umdid FROM unit_mutu_sub3 WHERE umid = ".$sub2." AND is_del is FALSE");
            if($sub1 != 0){
                $rs_sub2 = $base->dbQuery("SELECT name,umdid FROM unit_mutu_sub2 WHERE umid = ".$sub1." AND is_del is FALSE");
            }else{
                $rs_sub2 = $base->dbQuery("SELECT name,umdid FROM unit_mutu_sub2 WHERE umid IN (SELECT umdid FROM unit_mutu_sub1 WHERE umid = ".$utama.") AND is_del is FALSE");
            }
            if($sub2 != 0){
                $rs_sub3 = $base->dbQuery("SELECT name,umdid FROM unit_mutu_sub3 WHERE umid = ".$sub2." AND is_del is FALSE");
            }else{
                $rs_sub3 = $base->dbQuery("SELECT name,umdid FROM unit_mutu_sub3 WHERE umid IN (SELECT umdid FROM unit_mutu_sub2 WHERE umid IN (SELECT umdid FROM unit_mutu_sub1 WHERE umid = ".$utama.") AND is_del is FALSE)");
            }

            $rs_kelompok = $base->dbQuery("SELECT 'IMU','IMU' UNION ALL SELECT 'IMN','IMN' UNION ALL SELECT 'IKR','IKR' UNION ALL SELECT 'IMP RS','IMP RS' UNION ALL SELECT 'IMS','IMS'  UNION ALL SELECT 'IMP UNIT','IMP UNIT'");
        $this->_infors($base, $tpl);
        $tpl->assign(array(
            'TGL'         => $tgl1,
            'TGL2'        => $tgl2,
            'TITLE'         => $base->getLang("Laporan Insiden Baru RS Sentra Medika"),
            'MYSID' => SID,
                'cb_utama'  => $rs_utama->getMenu2('utama', $utama, true, false, 0, 'class="textbox" id="utama" onchange="change_utama(this.value);"'),
                'cb_sub1'  => $rs_sub1->getMenu2('sub1', $sub1, true, false, 0, 'class="textbox" id="sub1" onchange="change_sub1(this.value);"'),
                'cb_sub2'  => $rs_sub2->getMenu2('sub2', $sub2, true, false, 0, 'class="textbox" id="sub2" onchange="change_sub2(this.value);"'),
                'cb_sub3'  => $rs_sub3->getMenu2('sub3', $sub3, true, false, 0, 'class="textbox" id="sub3" onchange="change_sub3(this.value);"'),
                'cb_kelompok'  => $rs_kelompok->getMenu2('kelompok', $kelompok, true, false, 0, 'class="textbox" id="kelompok"'),

                'CBTHN'     => '<select name="y" id="y" onchange="change_bln(0);">'.$dp->get_combo_option_year($y, 2016, date('Y')).'</select>',
                'utama' =>$utama,
                'sub1' =>$sub1,
                'sub2' =>$sub2,
                'sub3' =>$sub3,
                'name_utama'    => $base->dbGetone("SELECT unit FROM unit_mutu WHERE umid = ".$utama),
                'name_sub1'    => $base->dbGetone("SELECT name FROM unit_mutu_sub1 WHERE umdid = ".$sub1),
                'name_sub2'    => $base->dbGetone("SELECT name FROM unit_mutu_sub2 WHERE umdid = ".$sub2),
                'name_sub3'    => $base->dbGetone("SELECT name FROM unit_mutu_sub3 WHERE umdid = ".$sub3),

        ));

        $this->tpl = $tpl;   
    }

    public function sub_lap_insiden_delete($base)
    {
        $miid = $this->get_var('miid');

        if ($miid != '')
        {
            // echo'<script type="text/javascript">
            //     alert('.$miid.');
            // </script>';

            $sql = "DELETE FROM mutu_insiden WHERE miid = ".$miid;
            $ok = $base->dbQuery($sql);
        }
        else
        {
            echo'<script type="text/javascript">
                alert("Data not found");
            </script>';
        }
        
        die('<script type="text/javascript">
            window.location.replace(document.referrer);
        </script>');
    }

    function sub_lap_insiden_add($base)
    {

        $miid = $this->get_var('miid');
        if ($this->get_var('verif')) {
            $update = $base->dbQuery("UPDATE mutu_insiden SET is_verif = 't',verif_by = '".$this->S['userdata']->pid."',verif_time = 'NOW()' WHERE miid = ".$miid);
            die('<script>window.opener.location.reload(); window.close();</script>');
        }

        if ($this->get_var('print')) {
            $tpl = $base->_get_tpl('lap_insiden_print.html');    
        }else{
            // $tpl = $base->_get_tpl('lap_insiden_add.html');
            $tpl = $base->_get_tpl('lap_insiden_add_new.html');
        }


        if ($miid) {
            $rs = $base->dbQuery("SELECT * FROM mutu_insiden WHERE miid = ".$miid);
        }else{
            $rs = $base->dbQuery("SELECT * FROM mutu_insiden WHERE 1 = 2");
        }

        $data = unserialize($rs->fields['data']);

        $this->_infors($base, $tpl);

        //$ru = $base->dbQuery("SELECT room_prefix, room_prefix FROM hotel_room GROUP BY room_prefix ORDER BY room_prefix");
        // $ru = $base->dbQuery("SELECT name,umdid FROM unit_mutu_sub2 WHERE is_del is FALSE ORDER BY name");
        $ru = $base->dbQuery("SELECT room_location||' - Bed '||bed_nr as nama_ruang, 
						room_location||' - Bed '||bed_nr as value
					FROM vhotel_allbed ORDER BY nama_ruang");
        $data['data6'] = $ru->getMenu2('data6', $data['data6'] , true, false, true, 'class="textbox" id="data6"');

        //$dc = $base->dbQuery("SELECT room_prefix,room_prefix FROM hotel_room GROUP BY room_prefix ORDER BY room_prefix");
        // $dc = $base->dbQuery("SELECT name,umdid FROM unit_mutu_sub2 WHERE is_del is FALSE ORDER BY name");
        $dc = $base->dbQuery("SELECT name_short,name_short FROM department GROUP BY name_short ORDER BY name_short");
        $data['data5'] = $dc->getMenu2('data5', $data['data5'] , true, false, true, 'class="textbox" id="data5"');
				$dc->moveFirst();
        $data['data10'] = $dc->getMenu2('data10', $data['data10'] , true, false, true, 'class="textbox" id="data10"');

        $doc = $base->dbQuery("SELECT TRIM(nama), TRIM(nama) FROM list_dokter ORDER BY nama");
        $data['data7'] = $doc->getMenu2('data7', $data['data7'] , true, false, true, 'class="textbox" id="data7"');

        $tpl->assign(array(
            'miid'  => $miid,
            'incident_no'  => $incident_no,
            'MYSID' => SID,
        ));

				for ($i = 0; $i <= 19; $i++) {
					$tpl->assign(array(
						'data'.$i => $data['data'.$i],
					));
				}

        $this->tpl = $tpl;   
    }

    function sub_act_lap_insiden($base)
    {
        // $base->db->debug=true;
				$base->db->beginTrans();
        $miid = $this->get_var('miid');
        $data['incident_no'] = $this->get_var('incident_no');
				for ($i = 0; $i <= 19; $i++) {
					$data['data'.$i] = $this->get_var('data'.$i);
				}
        /* $data['pid'] = $this->get_var('data2');
        $data['kronologis'] = $this->get_var('data17');
        $data['grading'] = $this->get_var('data60');
        $data['tgl_insiden'] = $this->get_var('data14');
        $data['jam_insiden'] = $this->get_var('data15');
        $data['unit_kerja'] = $this->get_var('data3');
        $data['unit_kerja_penyebab'] = $this->get_var('data43'); */

        $data_post = serialize($data);

        $data['data'] = $data_post;
        if ($miid) {
            $data['modify_id'] = $this->S['userdata']->pid;
            $data['modify_time'] = 'NOW()';

            $sql = "SELECT * FROM mutu_insiden WHERE miid = ".$miid;
            $rs = $base->dbQuery($sql);
            $newsql = $base->db->GetUpdateSQL($rs, $data);
            $ok = $base->dbQuery($newsql);

        }else{
            $data['create_id'] = $this->S['userdata']->pid;
            $data['create_time'] = 'NOW()';

            $sql = "SELECT * FROM mutu_insiden WHERE 1=2";
            $rs  = $base->dbQuery($sql);
            $newsql = $base->db->GetInsertSQL($rs, $data);
            $ok = $base->dbQuery($newsql);
        }

				if ($base->db->debug || !$ok) {
					$base->db->rollbackTrans();
					myprint_r($data);
					die('DEBUG / GAGAL');
				}

				$base->db->commitTrans();
       
        die("<script>window.location.replace('?mod=mutu&cmd=lap_insiden&".MYSID."');</script>");
    }

    function sub_searchPegawai($base)
    {
        $q   = $this->get_var('q');
        $sql = "SELECT a.name_real,a.pid, AGE(cast(cast(a.date_birth as text) as timestamp)) as umur, a.nat_id_nr as nik, a.sex, b.job_function_title FROM person a, emp b WHERE a.pid=b.pid and lower(a.name_real) like lower('%".$q."%') AND a.pid < 0 ";
        $rs  = $base->dbQuery($sql);
        while(!$rs->EOF)
        {   
            echo $rs->fields['name_real'].'|s'.$rs->fields['umur'].'|s'.$rs->fields['nik'].'|s'.$rs->fields['sex'].'|s'.$rs->fields['job_function_title']."\n"; 
            $rs->moveNext();
        }
        
        die();
    }

    function sub_searchPasien_new($base)
    {
        $q   = $this->get_var('q');
            
        $sql = "SELECT name_real,pid, format_rm(pid) as mrn FROM person WHERE pid = ".$q;
        $rs  = $base->dbQuery($sql);
        while(!$rs->EOF)
        {    
            echo $rs->fields['mrn'].' - '.$rs->fields['name_real'] .'|'.$rs->fields['mrn'].'|'.$rs->fields['name_real']."\n";                
            $rs->moveNext();
        }
        
        die();
    }

    function sub_getDetailPasien($base)/*{{{*/
    {
        $pid = $this->get_var('pid');
        $pid = str_replace('CBG', '', $pid);
        $sql = "SELECT pid,name_real,sex,date_part('YEAR', age(date_birth)) as tahun,date_part('MONTH', age(date_birth)) as bulan,date_part('DAYS', age(date_birth)) as hari  FROM person  WHERE pid =".$pid;
        $rs  = $base->dbQuery($sql);
        
        $dtJSON = array();
        if($rs->EOF)
        {
            $dtJSON[] = array('status'=>'0');
        }
        else
        {   
            $dtJSON[] = array('status'=>'1');
            while(!$rs->EOF)
            {
                $dtJSON[] = $rs->fields;
                $rs->movenext();
            }
        }
         #  print_r($dtJSON); 
        die(json_encode($dtJSON));
    }/*}}}*/

    function sub_getKronologis($base)/*{{{*/
    {
        $pid = $this->get_var('pid');

        $sql = "SELECT kronologis,grading,tgl_insiden, jam_insiden FROM mutu_insiden  WHERE pid =".$pid;
        $rs  = $base->dbQuery($sql);
        
        $dtJSON = array();
        if($rs->EOF)
        {
            $dtJSON[] = array('status'=>'0');
        }
        else
        {   
            $dtJSON[] = array('status'=>'1');
            while(!$rs->EOF)
            {
                $dtJSON[] = $rs->fields;
                $rs->movenext();
            }
        }
         #  print_r($dtJSON); 
        die(json_encode($dtJSON));
    }/*}}}*/


    function sub_getTTDPegawai($base)/*{{{*/
    {
        $pid = $this->get_var('pid');

        $sql = "SELECT ttd FROM emp  WHERE pid =".$pid;
        $rs  = $base->dbQuery($sql);
        
        $dtJSON = array();
        if($rs->EOF)
        {
            $dtJSON[] = array('status'=>'0');
        }
        else
        {   
            $dtJSON[] = array('status'=>'1');
            while(!$rs->EOF)
            {
                $dtJSON[] = $rs->fields;
                $rs->movenext();
            }
        }
         #  print_r($dtJSON); 
        die(json_encode($dtJSON));
    }/*}}}*/

    function sub_get_sub1($base)/*{{{*/
    {
        $jpid = $this->get_var('jpid');

        $sql = "SELECT jpsid,name FROM jenis_permasalahan_sub2 WHERE jpid =".$jpid;
        $rs  = $base->dbQuery($sql);
        
        $dtJSON = array();
        if($rs->EOF)
        {
            $dtJSON[] = array('status'=>'0');
        }
        else
        {   
            $dtJSON[] = array('status'=>'1');
            while(!$rs->EOF)
            {
                $dtJSON[] = $rs->fields;
                $rs->movenext();
            }
        }
          // print_r($dtJSON); 
        die(json_encode($dtJSON));
    }/*}}}*/

    function sub_get_tot_sub1($base)/*{{{*/
    {
        $jpid = $this->get_var('jpid');

        $sql = "SELECT count(jpid) as jml FROM jenis_permasalahan_sub2 WHERE jpid =".$jpid;
        $rs  = $base->dbQuery($sql);
        
        $dtJSON = array();
        if($rs->EOF)
        {
            $dtJSON[] = array('status'=>'0');
        }
        else
        {   
            $dtJSON[] = array('status'=>'1');
            while(!$rs->EOF)
            {
                $dtJSON[] = $rs->fields;
                $rs->movenext();
            }
        }
          // print_r($dtJSON); 
        die(json_encode($dtJSON));
    }/*}}}*/

    function sub_get_sub2($base)/*{{{*/
    {
        $jpid = $this->get_var('jpid');

        $sql = "SELECT jpsid,name FROM jenis_permasalahan_sub3 WHERE jpid =".$jpid;
        $rs  = $base->dbQuery($sql);
        
        $dtJSON = array();
        if($rs->EOF)
        {
            $dtJSON[] = array('status'=>'0');
        }
        else
        {   
            $dtJSON[] = array('status'=>'1');
            while(!$rs->EOF)
            {
                $dtJSON[] = $rs->fields;
                $rs->movenext();
            }
        }
          // print_r($dtJSON); 
        die(json_encode($dtJSON));
    }/*}}}*/

    function sub_get_tot_sub2($base)/*{{{*/
    {
        $jpid = $this->get_var('jpid');

        $sql = "SELECT count(jpid) as jml FROM jenis_permasalahan_sub3 WHERE jpid =".$jpid;
        $rs  = $base->dbQuery($sql);
        
        $dtJSON = array();
        if($rs->EOF)
        {
            $dtJSON[] = array('status'=>'0');
        }
        else
        {   
            $dtJSON[] = array('status'=>'1');
            while(!$rs->EOF)
            {
                $dtJSON[] = $rs->fields;
                $rs->movenext();
            }
        }
          // print_r($dtJSON); 
        die(json_encode($dtJSON));
    }/*}}}*/

     function sub_lap_lab($base)
    {
        //if($this->S['userdata']->pid == 1) $base->db->debug = true;

        $tpl = $base->_get_tpl('lap_lab.html');
        $is_excel = $this->get_var('is_excel');
        $is_print = $this->get_var('is_print');
        if ($is_excel) {
            header('content-type: application/vnd.ms-excel');
            header('Content-Disposition: attachment; filename=lap_lab_ppi.xls');
            $tpl = $base->_get_tpl('lap_lab_xls.html');
            // CSS. dadan 2006-08-31
            $filename   = $base->kcfg['basedir']."/images/style.css";
            $fd         = fopen ($filename, "r");
            $css        = fread ($fd, filesize ($filename));
            fclose ($fd);
            $tpl->assign('STYLE.CSS'    , $css);
        }

        if ($is_print) {
            $tpl = $base->_get_tpl('lap_lab_prn.html');
        }

        $this->_infors($base, $tpl);

        $param = $this->get_var('param');
        $param_id = $this->get_var('param_id');
        $inp = $this->get_var('inp');
        $tgl1 = $this->get_var('tgl1' , date('d-m-Y'));
        $tgl2 = $this->get_var('tgl2' , date('d-m-Y'));
        $pid = $this->get_var('norm', '', 'txt');
        $norm       = str_replace('-','',$pid);
        $noreg = $this->get_var('noreg', '', 'txt');
        $nama_pasien = $this->get_var('nama_pasien', '', 'txt');
        $no_order = $this->get_var('no_order', '', 'txt');

        $dp = New Dateparse;
        $tpl->defineDynamicBlock('row');

        $addSQL = '';
        if ($inp=='f') {
            $addSQL .= ' AND c.is_inpatient is FALSE';
        }elseif ($inp == 't') {
            $addSQL .= ' AND c.is_inpatient is TRUE';
        }else{
            $addSQL .= '';
        }

        if ($param) {
            $addSQL .= " AND lower(lp.lpname) like lower('%".$param."%')";
        }

        if ($norm) {
            $addSQL .= " AND c.pid = $norm";
        }

        if ($noreg) {
            $addSQL .= " AND c.no_reg = '$noreg'";
        }

        if ($nama_pasien) {
            $addSQL .= " AND lower(d.name_real) LIKE LOWER('%".$nama_pasien."%')";
        }

        if ($no_order) {
            $addSQL .= " AND b.locid = $no_order";
        }

        $rs = $base->dbQuery("SELECT b.locid,dep.name_formal as unit,b.order_date,c.pid,d.name_real
                                , CASE WHEN c.is_inpatient IS FALSE THEN dep_current.name_short ELSE (hc.class_name || ' - ' || hr.room_prefix) END AS dept
                                , c.no_reg
				, CASE WHEN l.result_ft != '' THEN  l.result_ft ELSE l.test_nm END AS nama_kuman
                                FROM laboratory_order_chem b 
                                LEFT JOIN laboratory_bridging_order_chem_detail l ON b.locid::text = l.ono
                                INNER JOIN regpatient c ON b.regpid = c.regpid
                                INNER JOIN person d ON d.pid = c.pid
                                INNER JOIN department dep ON dep.did = c.current_dept_nr
                                LEFT JOIN department dep_current ON dep_current.did = c.current_dept_nr
								LEFT JOIN hotel_bed hb ON hb.hbid = c.current_bed_nr
								LEFT JOIN hotel_room hr ON hr.hrid = hb.hrid
								LEFT JOIN hotel_class hc ON hc.hcid = hr.hcid
                                WHERE date(b.order_date) BETWEEN date('".$tgl1."') AND date('".$tgl2."') AND c.pid <> 0 
				AND EXISTS (
					SELECT 1
					FROM laboratory_order_chem_detail a
					JOIN laboratory_param lp ON a.lpid = lp.lpid
					JOIN lab_paramgroup lg ON lp.lpgid = lg.lpgid
					WHERE a.locid = b.locid
					AND lg.lpgid = '195'
				)
				AND b.is_finished = 't' AND l.test_group = 'MIKROBIOLOGI' 
				AND lower(l.test_nm) LIKE '%kuman%'
				AND COALESCE(NULLIF(l.authorize_dt, ''), NULL) IS NOT NULL
                                $addSQL
                                ORDER BY c.pid,b.order_date");

        if ($rs->EOF)
            $tpl->assign('row' , '<tr><td colspan="7" align="center">Data Tidak Ditemukan</td></tr>');

        $no = 1;
        while (!$rs->EOF) {
            $data = unserialize($rs->fields['data']);

            if ($rm == $rs->fields['pid']) {
                $tpl->assignDynamic('row', array(
                    'no' => '',
                    'bghead' => '',
                    'nama' => '',
                    'norm' => '',
                    'tgl'   => date('d-m-Y',strtotime($rs->fields['order_date'])),
                    'dept' => $rs->fields['dept'],
                    'locid' => $rs->fields['locid'],
                    //'hasil' => $rs->fields['hasil_kultur'],
                    'hasil' => '',
                    'VREG'  => $rs->fields['no_reg'],
                    'kuman' => $rs->fields['nama_kuman'],
                ));
            }else{
                $tpl->assignDynamic('row', array(
                    'no' => $no++,
                    'bghead' => '#c3edea',
                    'nama' => $rs->fields['name_real'],
                    'norm' => $rs->fields['pid'],
                    'tgl'   => date('d-m-Y',strtotime($rs->fields['order_date'])),
                    'dept' => $rs->fields['dept'],
                    'param' => $rs->fields['nama_pemeriksaan'],
                    'locid' => $rs->fields['locid'],
                    //'hasil' => $rs->fields['hasil_kultur'],
                    'hasil' => '',
                    'VREG'  => $rs->fields['no_reg'],
                    'kuman' => $rs->fields['nama_kuman'],
                ));
            }

            $rm = $rs->fields['pid'];
            $tpl->parseConcatDynamic('row');
            $rs->movenext();
        }


        $this->_infors($base, $tpl);
        $rs_tipe_pasien = $base->dbQuery("SELECT 'Semua', 'all' UNION SELECT 'Rawat Jalan', 'f' UNION SELECT 'Rawat Inap', 't'");
        $cb_tipe_pasien = $rs_tipe_pasien->getMenu2('inp', $inp, false, false, 0, 'id="inp"');
        $tpl->assign(array(
            'TGL'         => $tgl1,
            'TGL2'        => $tgl2,
            'param'        => $param,
            'param_id'        => $param_id,
            'cbtipe'    => $cb_tipe_pasien,
            'TITLE'         => $base->getLang("Laporan Hasil Kultur Pasien"),
            'norm'          => $norm,
            'noreg'         => $noreg,
            'nama_pasien'   => $nama_pasien,
            'no_order'      => $no_order,
            'MYSID' => SID,
        ));

        $this->tpl = $tpl;
     }

    function sub_searchParamLab($base)/*{{{*/
    {
        $q = $this->get_var('q');

//        $sql = "SELECT lpid,lpname FROM laboratory_param WHERE lower(lpname) LIKE lower('%".$q."%')";
    $sql = "SELECT nama_pemeriksaan,nama_pemeriksaan FROM lab_hasil WHERE lower(nama_pemeriksaan) LIKE lower('%".$q."%') GROUP BY nama_pemeriksaan";
        $rs  = $base->dbQuery($sql);
        
        while(!$rs->EOF)
        {    
//            echo $rs->fields['lpname'].'|'.$rs->fields['lpid']."\n";                
        echo $rs->fields['nama_pemeriksaan'].'|'.$rs->fields['nama_pemeriksaan']."\n";
            $rs->moveNext();
        }
        
        die();
    }/*}}}*/

    function sub_lap_pneu($base)
    {
        //$base->db->debug=true;
        $tpl = $base->_get_tpl('lap_pneu.html');
        $is_excel = $this->get_var('is_excel');
        if ($is_excel) {
            header('content-type: application/vnd.ms-excel');
            header('Content-Disposition: attachment; filename=lap_pencegahan_pneumonia.xls');
            $tpl = $base->_get_tpl('lap_pneu_xls.html');
            // CSS. dadan 2006-08-31
            $filename   = $base->kcfg['basedir']."/images/style.css";
            $fd         = fopen ($filename, "r");
            $css        = fread ($fd, filesize ($filename));
            fclose ($fd);
            $tpl->assign('STYLE.CSS'    , $css);            
        }

        $norm = $this->get_var('norm');
        $nama = $this->get_var('nama');
        $kelas = $this->get_var('kelas');
        $ruang = $this->get_var('ruang');
        $tgl1 = $this->get_var('tgl1');
        $tgl2 = $this->get_var('tgl2');
        $act = $this->get_var('act');

        $dp = New Dateparse;
        $tpl->defineDynamicBlock('row');

        if ($act) {

            $addSQL = '';

            if ($norm) 
                $addSQL .= ' AND b.pid = '.$norm;

            if ($nama) 
                $addSQL .= " AND lower(c.name_real) like lower('%".$nama."%')";

            if ($kelas) 
                $addSQL .= ' AND z.hcid = '.$kelas;

            if ($ruang) 
                $addSQL .= " AND y.room_prefix = '".$ruang."'";

            if ($tgl1 && $tgl2)
                $addSQL .= "a.tanggal BETWEEN '$tgl1' AND '$tgl2' ";

            $rs = $base->dbQuery("SELECT a.*, TO_CHAR(a.create_time, 'DD Mon YYYY') as tanggal_input,c.name_real,c.pid,c.date_birth,age(c.date_birth) as umur,(CASE WHEN b.is_inpatient is false 
                                        THEN dept.name_formal
                                        ELSE  y.room_prefix END) as dept,b.regpid,b.no_reg,z.class_name, us.name_real as user_input
                                FROM mutu_pneu a
                                LEFT JOIN regpatient b ON a.regpid = b.regpid
                                LEFT JOIN person c ON b.pid = c.pid
                                LEFT JOIN hotel_bed x ON x.hbid = b.current_bed_nr
                                LEFT JOIN hotel_room y ON x.hrid = y.hrid
                                LEFT JOIN hotel_class z ON y.hcid = z.hcid
                                LEFT JOIN person us ON a.create_id = us.pid
                                LEFT JOIN department dept ON b.current_dept_nr = dept.did
                                WHERE ".$addSQL);
            if ($rs->EOF)
            $tpl->assign('row' , '<tr><td colspan="9" align="center">Data Tidak Ditemukan</td></tr>');

            $no = 1;
            while (!$rs->EOF) {
                $tpl->assignDynamic('row', array(
                    'no' => $no++, 
                    'mpid' => $rs->fields['mpid'],
                    'regpid' => $rs->fields['regpid'],
                    'nama' => $rs->fields['name_real'],
                    'norm' => $rs->fields['pid'],
                    'noreg' => $rs->fields['no_reg'],
                    'umur' => $rs->fields['umur'],
                    'kelas' => $rs->fields['class_name'],
                    'tgl'   => date('d-m-Y',strtotime($rs->fields['date_birth'])),
                    'ruang' => $rs->fields['dept'],
                    'regpid' => $rs->fields['regpid'],
                    'tanggal_input' => $rs->fields['tanggal_input'],
                    'user_input' => $rs->fields['user_input'],
                ));
                $tpl->parseConcatDynamic('row');
                $rs->movenext();
            }   
        }else{
            $tpl->assign('row' , '<tr><td colspan="9" align="center">Data Tidak Ditemukan</td></tr>');            
        }

        $rs_ruangan = $base->dbQuery("SELECT room_prefix,room_prefix FROM hotel_room GROUP BY room_prefix ORDER BY room_prefix");
        $cbruang = $rs_ruangan->getMenu2('ruang', $ruang, true, false, 0, 'id="ruang"');
        $rs_kelas = $base->dbQuery("SELECT class_name,hcid FROM hotel_class ORDER BY class_name");
        $cbkelas = $rs_kelas->getMenu2('kelas', $kelas, true, false, 0, 'id="kelas"');
        $tpl->assign(array(
            'TITLE'         => $base->getLang("List Pencarian Bundles Ventilator Associated Pneumonia"),
            'nama'  => $nama,
            'norm'  => $norm,
            'cbruang'  => $cbruang,
            'cbkelas'  => $cbkelas,
            'MYSID' => SID,
            'vtgl1' => ($tgl1 != '') ? $tgl1 : date('d-m-Y'),
            'vtgl2' => ($tgl2 != '') ? $tgl2 : date('d-m-Y'),
        ));

        $this->tpl = $tpl; 
    }

    function sub_lap_pneu_add($base)
    {
        $tpl = $base->_get_tpl('lap_pneu_add.html');

        $norm = $this->get_var('norm');
        $nama = $this->get_var('nama');
        $act = $this->get_var('act');

        $dp = New Dateparse;
        $tpl->defineDynamicBlock('row');

        if ($act) {
            $addSQL = '';

            if ($norm) 
                $addSQL .= ' AND a.pid = '.$norm;

            if ($nama) 
                $addSQL .= " AND lower(a.name_real) like lower('%".$nama."%')";

            $rs = $base->dbQuery("SELECT a.name_real,a.pid,a.date_birth,age(a.date_birth) as umur,(CASE WHEN b.is_inpatient is false 
                                        THEN (SELECT name_short FROM department WHERE did = b.current_dept_nr) 
                                        ELSE (SELECT z.class_name || ' - ' || y.room_prefix
                                                FROM hotel_bed x,hotel_room y,hotel_class z
                                                WHERE x.hbid = b.current_bed_nr AND x.hrid = y.hrid AND y.hcid = z.hcid) END) as dept,b.regpid,b.no_reg
                                    FROM person a,regpatient b
                                    WHERE a.pid = b.pid ".$addSQL);
            if ($rs->EOF)
            $tpl->assign('row' , '<tr><td colspan="7" align="center">Data Tidak Ditemukan</td></tr>');

            $no = 1;
            while (!$rs->EOF) {
                $tpl->assignDynamic('row', array(
                    'no' => $no++, 
                    'nama' => $rs->fields['name_real'],
                    'norm' => $rs->fields['pid'],
                    'noreg' => $rs->fields['no_reg'],
                    'umur' => $rs->fields['umur'],
                    'tgl'   => date('d-m-Y',strtotime($rs->fields['date_birth'])),
                    'ruang' => $rs->fields['dept'],
                    'regpid' => $rs->fields['regpid'],
                ));
                $tpl->parseConcatDynamic('row');
                $rs->movenext();
            }
        }else{
            $tpl->assign('row' , '<tr><td colspan="8" align="center">Data Tidak Ditemukan</td></tr>');
        }



        $tpl->assign(array(
            'TITLE'         => $base->getLang("Cari Pasien"),
            'nama'  => $nama,
            'norm'  => $norm,
            'MYSID' => SID,
        ));

        $this->tpl = $tpl;    
    }

    private function checked($val)
    {
        return ($val === 't') ? 'checked' : '';
    }

    function sub_lap_pneu_add_laporan($base)
    {
        //$base->db->debug=true;
        $tpl = $base->_get_tpl('lap_pneu_add_laporan.html');
        $regpid = $this->get_var('regpid');
        $mpid = $this->get_var('mpid');
        $pid = $this->get_var('pid');
        $tpl->defineDynamicBlock('row');
        $allhis = $this->get_var('all', '1');
        $d = new dateparse;

        $pasien = $base->dbQuery("SELECT a.name_real,a.pid,a.date_birth,age(a.date_birth) as umur,(CASE WHEN b.is_inpatient is false 
                                        THEN (SELECT name_short FROM department WHERE did = b.current_dept_nr) 
                                        ELSE (SELECT z.class_name || ' - ' || y.room_prefix
                                                FROM hotel_bed x,hotel_room y,hotel_class z
                                                WHERE x.hbid = b.current_bed_nr AND x.hrid = y.hrid AND y.hcid = z.hcid) END) as dept,b.regpid,b.no_reg
                                    FROM person a,regpatient b
                                    WHERE a.pid = b.pid AND b.regpid = ".$regpid);
        if ($mpid) {
            $rs = $base->dbQuery("SELECT * FROM mutu_pneu WHERE mpid = ".$mpid);
        }else{
            $rs = $base->dbQuery("SELECT * FROM mutu_pneu WHERE 1=2 ");
        }

        /* ================= DESERIALIZE ================= */
        $fields = [
            'bun1','bun2','bun3','bun4_1','bun4_2','bun4_3',
            'bun4_4','bun4_5','bun4_6','bun5_1','bun5_2',
            'bun6','bun7','bun8','bun9'
        ];

        $bun = [];
        foreach ($fields as $f) {
            $bun[$f] = $rs->fields[$f] ? unserialize($rs->fields[$f]) : '';
        }

        $bun11 = unserialize($rs->fields['bun11']);

        // ================= SHIFT =================
        $shift = '';
        if ($rs && isset($rs->fields['shift'])) {
            $shift = trim($rs->fields['shift']);
        }

        if($allhis == '1') {$addsql = "AND date(a.create_time) = date(now())"; $addsql2=" LIMIT 5";}

        $sqlhis = "SELECT a.*,c.name_real,c.pid,c.date_birth FROM mutu_pneu a
                JOIN regpatient b ON (a.regpid = b.regpid)
                JOIN person c ON (b.pid = c.pid) WHERE a.regpid = '$regpid' $addsql ORDER BY a.create_time DESC $addsql2";
        $rshis  = $base->dbQuery($sqlhis);


        if($rshis->EOF)
            $tpl->assign('row','<tr><td colspan="4" align="center">Data Tidak Ditemukan</td></tr>');    
        $no = 1;
        while(!$rshis->EOF){


            $revisi = ' <button type="button" class="btn btn-default" onclick="revisi('.$rshis->fields['mpid'].')">  '.$base->getLang('Revisi').'</button>';

            $tpl->assignDynamic('row',array(
                    'VNO'  => $no++,
                    'VTANGGAL'                      => $rshis->fields['create_time'],
                    'VUSER'                         => ($rshis->fields['create_id'] != '') ? $base->dbGetone("SELECT name_real FROM person WHERE pid = ".$rshis->fields['create_id']) : $this->S['userdata']->real_name,
                    'REVISI'                        => $revisi,
                    'HAPUS'                         => $hapus,
                    'PREVIEW'                       => $preview,
                    'REGPID'                        => $rshis->fields['regpid'],
                    'PID'                           => $rshis->fields['pid'],
              ));
            $tpl->parseConcatDynamic('row');
            $rshis->moveNext();
        }

        $tpl->assign(array(
            'nama'  => $pasien->fields['name_real'],
            'norm'  => $pasien->fields['pid'],
            'tgl'   => date('d-m-Y',strtotime($pasien->fields['date_birth'])),
            'ruang' => $pasien->fields['dept'].' / '.$pasien->fields['no_reg'],

            'regpid' => $regpid,
            'pid' => $pid,
            'mpid' => $mpid,

            'SHIFT_PAGI'  => ($shift === 'Pagi')  ? 'selected' : '',
            'SHIFT_SIANG' => ($shift === 'Siang') ? 'selected' : '',
            'SHIFT_MALAM' => ($shift === 'Malam') ? 'selected' : '',

            'tanggal' => $rs->fields['tanggal'] == '' ? date('d-m-Y') : date('d-m-Y',strtotime($rs->fields['tanggal'])),
            'MYSID' => SID,
            'mod'       => $this->get_var('mod'),
            'VALLHIS'   => $allhis,
            'VDESKRIPSIHIS'   => ($allhis == '1') ? 'Lihat semua history' : 'History hari ini saja',
            'bun11_1'  => $bun11['bun11_1'],
            'bun11_2'  => $bun11['bun11_2'],
            'bun11_3'  => $bun11['bun11_3'],
        ));  
        
        foreach ($bun as $k => $v) {
            $assign[$k.'_ya']    = ($v === 't') ? 'checked' : '';
            $assign[$k.'_tidak'] = ($v === 'f') ? 'checked' : '';
        }


        $tpl->assign($assign);

        $this->tpl = $tpl;
    }

    function sub_act_lap_pneu_add_laporan($base)
    {
        //$base->db->debug=true;
        $mpid = $this->get_var('mpid');
        $mod = $this->get_var('mod');
        $regpid = $this->get_var('regpid');
        $pid = $this->get_var('pid');
        $bun11['bun11_1'] = $this->get_var('bun11_1');
        $bun11['bun11_2'] = $this->get_var('bun11_2');
        $bun11['bun11_3'] = $this->get_var('bun11_3');

        /*if($mod == 'ranap_pengkajian_mutu'){
            $mpid = $base->dbGetone("SELECT mpid FROM mutu_pneu WHERE regpid=".$regpid);
        } */   

        $data = [];
        $data['tanggal'] = $this->get_var('tanggal');
        $data['shift']   = $this->get_var('shift');
        $data['regpid']  = $regpid;
        $data['bun11'] = serialize($bun11);

       $fields = [
            'bun1','bun2','bun3','bun4_1','bun4_2','bun4_3',
            'bun4_4','bun4_5','bun4_6','bun5_1','bun5_2',
            'bun6','bun7','bun8','bun9'
        ];

        foreach ($fields as $f) {
            $data[$f] = serialize($this->get_var($f) === 't' ? 't' : 'f');
        }

        if ($mpid) {
            $data['modify_id'] = $this->S['userdata']->pid;
            $data['modify_time'] = 'NOW()';

            $sql = "SELECT * FROM mutu_pneu WHERE mpid = ".$mpid;
            $rs = $base->dbQuery($sql);
            $newsql = $base->db->GetUpdateSQL($rs, $data);
            $ok = $base->dbQuery($newsql);

        }else{
            $data['create_id'] = $this->S['userdata']->pid;
            $data['create_time'] = 'NOW()';

            $sql = "SELECT * FROM mutu_pneu WHERE 1=2";
            $rs  = $base->dbQuery($sql);
            $newsql = $base->db->GetInsertSQL($rs, $data);
            $ok = $base->dbQuery($newsql);
        }
        
        if($mod == 'ranap_pengkajian_mutu'){
            die("<script>window.location.replace('?mod=ranap_pengkajian_mutu&cmd=lap_pneu_add_laporan&regpid=".$regpid."&pid=".$pid."&".MYSID."');</script>");
        }else if($mod == 'igd_pengkajian_mutu'){
            die("<script>window.location.replace('?mod=igd_pengkajian_mutu&cmd=lap_pneu_add_laporan&regpid=".$regpid."&pid=".$pid."&".MYSID."');</script>");
        }else{  
            die("<script>window.location.replace('?mod=mutu&cmd=lap_pneu&".MYSID."');</script>");   
        }
    }

    function sub_lap_pneu_add_laporan_hide($base)
    {
        $tpl = $base->_get_tpl('lap_pneu_add_laporan.html');
        $regpid = $this->get_var('regpid');
        $mpid = $this->get_var('mpid');
        $pid = $this->get_var('pid');
        $tpl->defineDynamicBlock('row');
        $allhis = $this->get_var('all', '1');
        $d = new dateparse;

        //if($this->get_var('mod') == 'ranap_pengkajian_mutu'){
        //    $mpid = $base->dbGetone("SELECT mpid FROM mutu_pneu WHERE regpid = $regpid");
        //}

        $pasien = $base->dbQuery("SELECT a.name_real,a.pid,a.date_birth,age(a.date_birth) as umur,(CASE WHEN b.is_inpatient is false 
                                        THEN (SELECT name_short FROM department WHERE did = b.current_dept_nr) 
                                        ELSE (SELECT z.class_name || ' - ' || y.room_prefix
                                                FROM hotel_bed x,hotel_room y,hotel_class z
                                                WHERE x.hbid = b.current_bed_nr AND x.hrid = y.hrid AND y.hcid = z.hcid) END) as dept,b.regpid,b.no_reg
                                    FROM person a,regpatient b
                                    WHERE a.pid = b.pid AND b.regpid = ".$regpid);
        if ($mpid) {
            $rs = $base->dbQuery("SELECT * FROM mutu_pneu WHERE mpid = ".$mpid);
        }else{
            $rs = $base->dbQuery("SELECT * FROM mutu_pneu WHERE 1=2 ");
        }

        if($allhis == '1') {$addsql = "AND date(a.create_time) = date(now())"; $addsql2=" LIMIT 5";}

        $sqlhis = "SELECT a.*,c.name_real,c.pid,c.date_birth FROM mutu_pneu a
                JOIN regpatient b ON (a.regpid = b.regpid)
                JOIN person c ON (b.pid = c.pid) WHERE a.regpid = '$regpid' $addsql ORDER BY a.create_time DESC $addsql2";
        $rshis  = $base->dbQuery($sqlhis);


        if($rshis->EOF)
            $tpl->assign('row','<tr><td colspan="4" align="center">Data Tidak Ditemukan</td></tr>');    
        $no = 1;
        while(!$rshis->EOF){

            $revisi = ' <button type="button" class="btn btn-default" onclick="revisi('.$rshis->fields['mpid'].')">  '.$base->getLang('Revisi').'</button>';

            $tpl->assignDynamic('row',array(
                    'VNO'  => $no++,
                    'VTANGGAL'                      => $rshis->fields['create_time'],
                    'VUSER'                         => ($rshis->fields['create_id'] != '') ? $base->dbGetone("SELECT name_real FROM person WHERE pid = ".$rshis->fields['create_id']) : $this->S['userdata']->real_name,
                    'REVISI'                        => $revisi,
                    'HAPUS'                         => $hapus,
                    'PREVIEW'                       => $preview,
                    'REGPID'                        => $rshis->fields['regpid'],
                    'PID'                       => $rshis->fields['pid'],
              ));
            $tpl->parseConcatDynamic('row');
            $rshis->moveNext();
        }

        $bun1 = unserialize($rs->fields['bun1']);
        $bun2 = unserialize($rs->fields['bun2']);
        $bun3 = unserialize($rs->fields['bun3']);
        $bun4_1 = unserialize($rs->fields['bun4_1']);
        $bun4_2 = unserialize($rs->fields['bun4_2']);
        $bun4_3 = unserialize($rs->fields['bun4_3']);
        $bun4_4 = unserialize($rs->fields['bun4_4']);
        $bun4_5 = unserialize($rs->fields['bun4_5']);
        $bun4_6 = unserialize($rs->fields['bun4_6']);
        $bun5_1 = unserialize($rs->fields['bun5_1']);
        $bun5_2 = unserialize($rs->fields['bun5_2']);
        $bun6 = unserialize($rs->fields['bun6']);
        $bun7 = unserialize($rs->fields['bun7']);
        $bun8 = unserialize($rs->fields['bun8']);
        $bun9 = unserialize($rs->fields['bun9']);
        $bun10 = unserialize($rs->fields['bun10']);
        $bun11 = unserialize($rs->fields['bun11']);

        $tpl->assign(array(
            'nama'  => $pasien->fields['name_real'],
            'norm'  => $pasien->fields['pid'],
            'tgl'   => date('d-m-Y',strtotime($pasien->fields['date_birth'])),
            'ruang' => $pasien->fields['dept'].' / '.$pasien->fields['no_reg'],

            'regpid' => $regpid,
            'pid' => $pid,
            'mpid' => $mpid,

            'tanggal' => $rs->fields['tanggal'] == '' ? date('d-m-Y') : date('d-m-Y',strtotime($rs->fields['tanggal'])),
            'bun1_1'  => $bun1['bun1_1'] == 't' ? 'checked' : '',
            'bun1_2'  => $bun1['bun1_2'] == 't' ? 'checked' : '',
            'bun1_3'  => $bun1['bun1_3'] == 't' ? 'checked' : '',
            'bun2_1'  => $bun2['bun2_1'] == 't' ? 'checked' : '',
            'bun2_2'  => $bun2['bun2_2'] == 't' ? 'checked' : '',
            'bun2_3'  => $bun2['bun2_3'] == 't' ? 'checked' : '',
            'bun3_1'  => $bun3['bun3_1'] == 't' ? 'checked' : '',
            'bun3_2'  => $bun3['bun3_2'] == 't' ? 'checked' : '',
            'bun3_3'  => $bun3['bun3_3'] == 't' ? 'checked' : '',
            'bun4_1_1'  => $bun4_1['bun4_1_1'] == 't' ? 'checked' : '',
            'bun4_1_2'  => $bun4_1['bun4_1_2'] == 't' ? 'checked' : '',
            'bun4_1_3'  => $bun4_1['bun4_1_3'] == 't' ? 'checked' : '',
            'bun4_2_1'  => $bun4_2['bun4_2_1'] == 't' ? 'checked' : '',
            'bun4_2_2'  => $bun4_2['bun4_2_2'] == 't' ? 'checked' : '',
            'bun4_2_3'  => $bun4_2['bun4_2_3'] == 't' ? 'checked' : '',
            'bun4_3_1'  => $bun4_3['bun4_3_1'] == 't' ? 'checked' : '',
            'bun4_3_2'  => $bun4_3['bun4_3_2'] == 't' ? 'checked' : '',
            'bun4_3_3'  => $bun4_3['bun4_3_3'] == 't' ? 'checked' : '',
            'bun4_4_1'  => $bun4_4['bun4_4_1'] == 't' ? 'checked' : '',
            'bun4_4_2'  => $bun4_4['bun4_4_2'] == 't' ? 'checked' : '',
            'bun4_4_3'  => $bun4_4['bun4_4_3'] == 't' ? 'checked' : '',
            'bun4_5_1'  => $bun4_5['bun4_5_1'] == 't' ? 'checked' : '',
            'bun4_5_2'  => $bun4_5['bun4_5_2'] == 't' ? 'checked' : '',
            'bun4_5_3'  => $bun4_5['bun4_5_3'] == 't' ? 'checked' : '',
            'bun4_6_1'  => $bun4_6['bun4_6_1'] == 't' ? 'checked' : '',
            'bun4_6_2'  => $bun4_6['bun4_6_2'] == 't' ? 'checked' : '',
            'bun4_6_3'  => $bun4_6['bun4_6_3'] == 't' ? 'checked' : '',
            'bun5_1_1'  => $bun5_1['bun5_1_1'] == 't' ? 'checked' : '',
            'bun5_1_2'  => $bun5_1['bun5_1_2'] == 't' ? 'checked' : '',
            'bun5_1_3'  => $bun5_1['bun5_1_3'] == 't' ? 'checked' : '',
            'bun5_2_1'  => $bun5_2['bun5_2_1'] == 't' ? 'checked' : '',
            'bun5_2_2'  => $bun5_2['bun5_2_2'] == 't' ? 'checked' : '',
            'bun5_2_3'  => $bun5_2['bun5_2_3'] == 't' ? 'checked' : '',
            'bun6_1'  => $bun6['bun6_1'] == 't' ? 'checked' : '',
            'bun6_2'  => $bun6['bun6_2'] == 't' ? 'checked' : '',
            'bun6_3'  => $bun6['bun6_3'] == 't' ? 'checked' : '',
            'bun7_1'  => $bun7['bun7_1'] == 't' ? 'checked' : '',
            'bun7_2'  => $bun7['bun7_2'] == 't' ? 'checked' : '',
            'bun7_3'  => $bun7['bun7_3'] == 't' ? 'checked' : '',
            'bun8_1'  => $bun8['bun8_1'] == 't' ? 'checked' : '',
            'bun8_2'  => $bun8['bun8_2'] == 't' ? 'checked' : '',
            'bun8_3'  => $bun8['bun8_3'] == 't' ? 'checked' : '',
            'bun9_1'  => $bun9['bun9_1'] == 't' ? 'checked' : '',
            'bun9_2'  => $bun9['bun9_2'] == 't' ? 'checked' : '',
            'bun9_3'  => $bun9['bun9_3'] == 't' ? 'checked' : '',
            'bun10_1'  => $bun10['bun10_1'],
            'bun10_2'  => $bun10['bun10_2'],
            'bun10_3'  => $bun10['bun10_3'],
            'bun11_1'  => $bun11['bun11_1'],
            'bun11_2'  => $bun11['bun11_2'],
            'bun11_3'  => $bun11['bun11_3'],
            'MYSID' => SID,
            'mod'       => $this->get_var('mod'),
            'VALLHIS'   => $allhis,
            'VDESKRIPSIHIS'   => ($allhis == '1') ? 'Lihat semua history' : 'History hari ini saja',
        ));        

        $this->tpl = $tpl;
    }

    function sub_act_lap_pneu_add_laporan_hide($base)
    {
        $mpid = $this->get_var('mpid');
        $mod = $this->get_var('mod');
        $regpid = $this->get_var('regpid');
        $pid = $this->get_var('pid');

        /*if($mod == 'ranap_pengkajian_mutu'){
            $mpid = $base->dbGetone("SELECT mpid FROM mutu_pneu WHERE regpid=".$regpid);
        } */   

        $bun1['bun1_1'] = $this->get_var('bun1_1');
        $bun1['bun1_2'] = $this->get_var('bun1_2');
        $bun1['bun1_3'] = $this->get_var('bun1_3');
        $bun2['bun2_1'] = $this->get_var('bun2_1');
        $bun2['bun2_2'] = $this->get_var('bun2_2');
        $bun2['bun2_3'] = $this->get_var('bun2_3');
        $bun3['bun3_1'] = $this->get_var('bun3_1');
        $bun3['bun3_2'] = $this->get_var('bun3_2');
        $bun3['bun3_3'] = $this->get_var('bun3_3');
        $bun4_1['bun4_1_1'] = $this->get_var('bun4_1_1');
        $bun4_1['bun4_1_2'] = $this->get_var('bun4_1_2');
        $bun4_1['bun4_1_3'] = $this->get_var('bun4_1_3');
        $bun4_2['bun4_2_1'] = $this->get_var('bun4_2_1');
        $bun4_2['bun4_2_2'] = $this->get_var('bun4_2_2');
        $bun4_2['bun4_2_3'] = $this->get_var('bun4_2_3');
        $bun4_3['bun4_3_1'] = $this->get_var('bun4_3_1');
        $bun4_3['bun4_3_2'] = $this->get_var('bun4_3_2');
        $bun4_3['bun4_3_3'] = $this->get_var('bun4_3_3');
        $bun4_4['bun4_4_1'] = $this->get_var('bun4_4_1');
        $bun4_4['bun4_4_2'] = $this->get_var('bun4_4_2');
        $bun4_4['bun4_4_3'] = $this->get_var('bun4_4_3');
        $bun4_5['bun4_5_1'] = $this->get_var('bun4_5_1');
        $bun4_5['bun4_5_2'] = $this->get_var('bun4_5_2');
        $bun4_5['bun4_5_3'] = $this->get_var('bun4_5_3');
        $bun4_6['bun4_6_1'] = $this->get_var('bun4_6_1');
        $bun4_6['bun4_6_2'] = $this->get_var('bun4_6_2');
        $bun4_6['bun4_6_3'] = $this->get_var('bun4_6_3');
        $bun5_1['bun5_1_1'] = $this->get_var('bun5_1_1');
        $bun5_1['bun5_1_2'] = $this->get_var('bun5_1_2');
        $bun5_1['bun5_1_3'] = $this->get_var('bun5_1_3');
        $bun5_2['bun5_2_1'] = $this->get_var('bun5_2_1');
        $bun5_2['bun5_2_2'] = $this->get_var('bun5_2_2');
        $bun5_2['bun5_2_3'] = $this->get_var('bun5_2_3');
        $bun6['bun6_1'] = $this->get_var('bun6_1');
        $bun6['bun6_2'] = $this->get_var('bun6_2');
        $bun6['bun6_3'] = $this->get_var('bun6_3');
        $bun7['bun7_1'] = $this->get_var('bun7_1');
        $bun7['bun7_2'] = $this->get_var('bun7_2');
        $bun7['bun7_3'] = $this->get_var('bun7_3');
        $bun8['bun8_1'] = $this->get_var('bun8_1');
        $bun8['bun8_2'] = $this->get_var('bun8_2');
        $bun8['bun8_3'] = $this->get_var('bun8_3');
        $bun9['bun9_1'] = $this->get_var('bun9_1');
        $bun9['bun9_2'] = $this->get_var('bun9_2');
        $bun9['bun9_3'] = $this->get_var('bun9_3');
        $bun10['bun10_1'] = $this->get_var('bun10_1');
        $bun10['bun10_2'] = $this->get_var('bun10_2');
        $bun10['bun10_3'] = $this->get_var('bun10_3');
        $bun11['bun11_1'] = $this->get_var('bun11_1');
        $bun11['bun11_2'] = $this->get_var('bun11_2');
        $bun11['bun11_3'] = $this->get_var('bun11_3');

        $data['bun1'] = serialize($bun1);
        $data['bun2'] = serialize($bun2);
        $data['bun3'] = serialize($bun3);
        $data['bun4_1'] = serialize($bun4_1);
        $data['bun4_2'] = serialize($bun4_2);
        $data['bun4_3'] = serialize($bun4_3);
        $data['bun4_4'] = serialize($bun4_4);
        $data['bun4_5'] = serialize($bun4_5);
        $data['bun4_6'] = serialize($bun4_6);
        $data['bun5_1'] = serialize($bun5_1);
        $data['bun5_2'] = serialize($bun5_2);
        $data['bun6'] = serialize($bun6);
        $data['bun7'] = serialize($bun7);
        $data['bun8'] = serialize($bun8);
        $data['bun9'] = serialize($bun9);
        $data['bun10'] = serialize($bun10);
        $data['bun11'] = serialize($bun11);
        $data['tanggal'] = $this->get_var('tanggal');
        $data['regpid'] = $this->get_var('regpid');

        if ($mpid) {
            $data['modify_id'] = $this->S['userdata']->pid;
            $data['modify_time'] = 'NOW()';

            $sql = "SELECT * FROM mutu_pneu WHERE mpid = ".$mpid;
            $rs = $base->dbQuery($sql);
            $newsql = $base->db->GetUpdateSQL($rs, $data);
            $ok = $base->dbQuery($newsql);

        }else{
            $data['create_id'] = $this->S['userdata']->pid;
            $data['create_time'] = 'NOW()';

            $sql = "SELECT * FROM mutu_pneu WHERE 1=2";
            $rs  = $base->dbQuery($sql);
            $newsql = $base->db->GetInsertSQL($rs, $data);
            $ok = $base->dbQuery($newsql);
        }
      
        
        if($mod == 'ranap_pengkajian_mutu'){
            die("<script>window.location.replace('?mod=ranap_pengkajian_mutu&cmd=lap_pneu_add_laporan&regpid=".$regpid."&pid=".$pid."&".MYSID."');</script>");
        }else if($mod == 'igd_pengkajian_mutu'){
            die("<script>window.location.replace('?mod=igd_pengkajian_mutu&cmd=lap_pneu_add_laporan&regpid=".$regpid."&pid=".$pid."&".MYSID."');</script>");
        }else{  
            die("<script>window.location.replace('?mod=mutu&cmd=lap_pneu&".MYSID."');</script>");   
        }
    }

    function sub_lap_pneu_history($base)
    {
        $is_print = $this->get_var('is_print');
        if ($is_print) {
            $tpl = $base->_get_tpl('lap_pneu_history_print.html');    
        }else{
            $tpl = $base->_get_tpl('lap_pneu_history.html');
        }
        
        $regpid = $this->get_var('regpid');
        $rs = $base->dbQuery("SELECT *, get_name(create_id ) as user FROM mutu_pneu WHERE regpid = ".$regpid." ORDER BY tanggal");

        $pasien = $base->dbQuery("SELECT a.name_real,a.pid,a.date_birth,age(a.date_birth) as umur,(CASE WHEN b.is_inpatient is false 
                                        THEN (SELECT name_short FROM department WHERE did = b.current_dept_nr) 
                                        ELSE (SELECT z.class_name || ' - ' || y.room_prefix
                                                FROM hotel_bed x,hotel_room y,hotel_class z
                                                WHERE x.hbid = b.current_bed_nr AND x.hrid = y.hrid AND y.hcid = z.hcid) END) as dept,b.regpid,b.no_reg
                                    FROM person a,regpatient b
                                    WHERE a.pid = b.pid AND b.regpid = ".$regpid);

        $this->_infors($base, $tpl);
        $tpl->assign(array(
            'regpid' => $regpid,
            'nama'  => $pasien->fields['name_real'],
            'norm'  => $pasien->fields['pid'],
            'tgl'   => date('d-m-Y',strtotime($pasien->fields['date_birth'])),
            'ruang' => $pasien->fields['dept'].' / '.$pasien->fields['no_reg'],
        ));

        $dp = New Dateparse;
        $tpl->defineDynamicBlock('row');

        if ($rs->EOF)
        $tpl->assign('row' , '<tr><td colspan="48" align="center">Data Tidak Ditemukan</td></tr>');

        $no = 1;
        while (!$rs->EOF) {
            $bun1 = unserialize($rs->fields['bun1']);
            $bun2 = unserialize($rs->fields['bun2']);
            $bun3 = unserialize($rs->fields['bun3']);
            $bun4_1 = unserialize($rs->fields['bun4_1']);
            $bun4_2 = unserialize($rs->fields['bun4_2']);
            $bun4_3 = unserialize($rs->fields['bun4_3']);
            $bun4_4 = unserialize($rs->fields['bun4_4']);
            $bun4_5 = unserialize($rs->fields['bun4_5']);
            $bun4_6 = unserialize($rs->fields['bun4_6']);
            $bun5_1 = unserialize($rs->fields['bun5_1']);
            $bun5_2 = unserialize($rs->fields['bun5_2']);
            $bun6 = unserialize($rs->fields['bun6']);
            $bun7 = unserialize($rs->fields['bun7']);
            $bun8 = unserialize($rs->fields['bun8']);
            $bun9 = unserialize($rs->fields['bun9']);
            $bun10 = unserialize($rs->fields['bun10']);
            $bun11 = unserialize($rs->fields['bun11']);


            $tpl->assignDynamic('row', array(
                'no' => $no++,
                'mpid' => $rs->fields['mpid'],
                'regpid' => $rs->fields['regpid'],
                'tanggal' => $rs->fields['tanggal'] == '' ? date('d-m-Y') : date('d-m-Y',strtotime($rs->fields['tanggal'])),
                'bun1_1'  => $bun1['bun1_1'] == 't' ? 'checked="" disabled=""' : 'disabled',
                'bun1_2'  => $bun1['bun1_2'] == 't' ? 'checked="" disabled=""' : 'disabled',
                'bun1_3'  => $bun1['bun1_3'] == 't' ? 'checked="" disabled=""' : 'disabled',
                'bun2_1'  => $bun2['bun2_1'] == 't' ? 'checked="" disabled=""' : 'disabled',
                'bun2_2'  => $bun2['bun2_2'] == 't' ? 'checked="" disabled=""' : 'disabled',
                'bun2_3'  => $bun2['bun2_3'] == 't' ? 'checked="" disabled=""' : 'disabled',
                'bun3_1'  => $bun3['bun3_1'] == 't' ? 'checked="" disabled=""' : 'disabled',
                'bun3_2'  => $bun3['bun3_2'] == 't' ? 'checked="" disabled=""' : 'disabled',
                'bun3_3'  => $bun3['bun3_3'] == 't' ? 'checked="" disabled=""' : 'disabled',
                'bun4_1_1'  => $bun4_1['bun4_1_1'] == 't' ? 'checked="" disabled=""' : 'disabled',
                'bun4_1_2'  => $bun4_1['bun4_1_2'] == 't' ? 'checked="" disabled=""' : 'disabled',
                'bun4_1_3'  => $bun4_1['bun4_1_3'] == 't' ? 'checked="" disabled=""' : 'disabled',
                'bun4_2_1'  => $bun4_2['bun4_2_1'] == 't' ? 'checked="" disabled=""' : 'disabled',
                'bun4_2_2'  => $bun4_2['bun4_2_2'] == 't' ? 'checked="" disabled=""' : 'disabled',
                'bun4_2_3'  => $bun4_2['bun4_2_3'] == 't' ? 'checked="" disabled=""' : 'disabled',
                'bun4_3_1'  => $bun4_3['bun4_3_1'] == 't' ? 'checked="" disabled=""' : 'disabled',
                'bun4_3_2'  => $bun4_3['bun4_3_2'] == 't' ? 'checked="" disabled=""' : 'disabled',
                'bun4_3_3'  => $bun4_3['bun4_3_3'] == 't' ? 'checked="" disabled=""' : 'disabled',
                'bun4_4_1'  => $bun4_4['bun4_4_1'] == 't' ? 'checked="" disabled=""' : 'disabled',
                'bun4_4_2'  => $bun4_4['bun4_4_2'] == 't' ? 'checked="" disabled=""' : 'disabled',
                'bun4_4_3'  => $bun4_4['bun4_4_3'] == 't' ? 'checked="" disabled=""' : 'disabled',
                'bun4_5_1'  => $bun4_5['bun4_5_1'] == 't' ? 'checked="" disabled=""' : 'disabled',
                'bun4_5_2'  => $bun4_5['bun4_5_2'] == 't' ? 'checked="" disabled=""' : 'disabled',
                'bun4_5_3'  => $bun4_5['bun4_5_3'] == 't' ? 'checked="" disabled=""' : 'disabled',
                'bun4_6_1'  => $bun4_6['bun4_6_1'] == 't' ? 'checked="" disabled=""' : 'disabled',
                'bun4_6_2'  => $bun4_6['bun4_6_2'] == 't' ? 'checked="" disabled=""' : 'disabled',
                'bun4_6_3'  => $bun4_6['bun4_6_3'] == 't' ? 'checked="" disabled=""' : 'disabled',
                'bun5_1_1'  => $bun5_1['bun5_1_1'] == 't' ? 'checked="" disabled=""' : 'disabled',
                'bun5_1_2'  => $bun5_1['bun5_1_2'] == 't' ? 'checked="" disabled=""' : 'disabled',
                'bun5_1_3'  => $bun5_1['bun5_1_3'] == 't' ? 'checked="" disabled=""' : 'disabled',
                'bun5_2_1'  => $bun5_2['bun5_2_1'] == 't' ? 'checked="" disabled=""' : 'disabled',
                'bun5_2_2'  => $bun5_2['bun5_2_2'] == 't' ? 'checked="" disabled=""' : 'disabled',
                'bun5_2_3'  => $bun5_2['bun5_2_3'] == 't' ? 'checked="" disabled=""' : 'disabled',
                'bun6_1'  => $bun6['bun6_1'] == 't' ? 'checked="" disabled=""' : 'disabled',
                'bun6_2'  => $bun6['bun6_2'] == 't' ? 'checked="" disabled=""' : 'disabled',
                'bun6_3'  => $bun6['bun6_3'] == 't' ? 'checked="" disabled=""' : 'disabled',
                'bun7_1'  => $bun7['bun7_1'] == 't' ? 'checked="" disabled=""' : 'disabled',
                'bun7_2'  => $bun7['bun7_2'] == 't' ? 'checked="" disabled=""' : 'disabled',
                'bun7_3'  => $bun7['bun7_3'] == 't' ? 'checked="" disabled=""' : 'disabled',
                'bun8_1'  => $bun8['bun8_1'] == 't' ? 'checked="" disabled=""' : 'disabled',
                'bun8_2'  => $bun8['bun8_2'] == 't' ? 'checked="" disabled=""' : 'disabled',
                'bun8_3'  => $bun8['bun8_3'] == 't' ? 'checked="" disabled=""' : 'disabled',
                'bun9_1'  => $bun9['bun9_1'] == 't' ? 'checked="" disabled=""' : 'disabled',
                'bun9_2'  => $bun9['bun9_2'] == 't' ? 'checked="" disabled=""' : 'disabled',
                'bun9_3'  => $bun9['bun9_3'] == 't' ? 'checked="" disabled=""' : 'disabled',
                'bun10_1'  => $bun10['bun10_1'],
                'bun10_2'  => $bun10['bun10_2'],
                'bun10_3'  => $bun10['bun10_3'],
                'bun11_1'  => $bun11['bun11_1'],
                'bun11_2'  => $bun11['bun11_2'],
                'bun11_3'  => $bun11['bun11_3'],
                'VUSER'   => $rs->fields['user']
            ));
            $tpl->parseConcatDynamic('row');
            $rs->movenext();
        }

        $this->tpl = $tpl;
    }

    function sub_lap_pneu_delete($base)
    {
        $mpid = $this->get_var('mpid');

        if ($mpid != '')
        {
            // echo'<script type="text/javascript">
            //     alert('.$mpid.');
            // </script>';

            $sql = "DELETE FROM mutu_pneu WHERE mpid = ".$mpid;
            $ok = $base->dbQuery($sql);
        }
        else
        {
            echo'<script type="text/javascript">
                alert("Data not found");
            </script>';
        }
      
        die('<script type="text/javascript">
            window.location.replace(document.referrer);
        </script>');
    }

    function sub_lap_ido($base)
    {
        //$base->db->debug=true;
        $tpl = $base->_get_tpl('lap_ido.html');
        $is_excel = $this->get_var('is_excel');
        if ($is_excel) {
            header('content-type: application/vnd.ms-excel');
            header('Content-Disposition: attachment; filename=lap_pencegahan_infeksi_daerah_operasi.xls');
            $tpl = $base->_get_tpl('lap_ido_xls.html');
            // CSS. dadan 2006-08-31
            $filename   = $base->kcfg['basedir']."/images/style.css";
            $fd         = fopen ($filename, "r");
            $css        = fread ($fd, filesize ($filename));
            fclose ($fd);
            $tpl->assign('STYLE.CSS'    , $css);            
        }

        $norm = $this->get_var('norm');
        $nama = $this->get_var('nama');
        $kelas = $this->get_var('kelas');
        $ruang = $this->get_var('ruang');
        $act = $this->get_var('act');
        $tgl1 = $this->get_var('tgl1',date('d-m-Y'));
        $tgl2 = $this->get_var('tgl2',date('d-m-Y'));


        $dp = New Dateparse;
        $tpl->defineDynamicBlock('row');

        if ($act) {

            $addSQL = '';

            if ($norm) 
                $addSQL .= ' AND b.pid = '.$norm;

            if ($nama) 
                $addSQL .= " AND lower(c.name_real) like lower('%".$nama."%')";

            if ($kelas) 
                $addSQL .= ' AND z.hcid = '.$kelas;

            if ($ruang) 
                $addSQL .= " AND y.room_prefix = '".$ruang."'";

            $rs = $base->dbQuery("SELECT a.*,c.name_real,c.pid,c.date_birth,age(c.date_birth) as umur,(CASE WHEN b.is_inpatient is false 
                                        THEN (SELECT name_short FROM department WHERE did = b.current_dept_nr) 
                                        ELSE  y.room_prefix END) as dept,b.regpid,b.no_reg,z.class_name, us.name_real as user_input, a.create_time as tanggal_input
                                FROM mutu_ido a
                                LEFT JOIN regpatient b ON a.regpid = b.regpid
                                LEFT JOIN person c ON b.pid = c.pid
                                LEFT JOIN hotel_bed x ON x.hbid = b.current_bed_nr
                                LEFT JOIN hotel_room y ON x.hrid = y.hrid
                                LEFT JOIN hotel_class z ON y.hcid = z.hcid
                                LEFT JOIN person us ON us.pid = a.create_id
                                WHERE date(a.create_time) BETWEEN '".$tgl1."' AND '".$tgl2."'".$addSQL);
            if ($rs->EOF)
            $tpl->assign('row' , '<tr><td colspan="9" align="center">Data Tidak Ditemukan</td></tr>');

            $no = 1;
            while (!$rs->EOF) {
                $data_array = unserialize($rs->fields['data']);

                // Daftar pertanyaan
                $fields_pertanyaan = [
                    'data1','data2','data3','data4','data5',
                    'data9','data10','data11','data12','data13',
                    'data16','data17'
                ];

                $total_ya = 0;
                $total_pertanyaan = count($fields_pertanyaan);

                // Hitung Nilai YA
                foreach ($fields_pertanyaan as $f) {
                    if (!empty($data_array[$f]) && $data_array[$f] === '1') {
                        $total_ya++;
                    }
                }

                // Hitung persen
                $kepatuhan = 0;
                if ($total_pertanyaan > 0) {
                    $kepatuhan = round(($total_ya / $total_pertanyaan) * 100, 2);
                }

                $tpl->assignDynamic('row', array(
                    'no' => $no++, 
                    'miid' => $rs->fields['miid'],
                    'regpid' => $rs->fields['regpid'],
                    'nama' => $rs->fields['name_real'],
                    'norm' => $rs->fields['pid'],
                    'noreg' => $rs->fields['no_reg'],
                    'umur' => $rs->fields['umur'],
                    'kelas' => $rs->fields['class_name'],
                    'tgl'   => date('d-m-Y',strtotime($rs->fields['date_birth'])),
                    'ruang' => $rs->fields['dept'],
                    'regpid' => $rs->fields['regpid'],
                    'tanggal_input' => $rs->fields['tanggal_input'],
                    'user_input' => $rs->fields['user_input'],
                    'kepatuhan' => $kepatuhan . ' %',
                ));
                $tpl->parseConcatDynamic('row');
                $rs->movenext();
            }   
        }else{
            $tpl->assign('row' , '<tr><td colspan="9" align="center">Data Tidak Ditemukan</td></tr>');            
        }

        $rs_ruangan = $base->dbQuery("SELECT room_prefix,room_prefix FROM hotel_room GROUP BY room_prefix ORDER BY room_prefix");
        $cbruang = $rs_ruangan->getMenu2('ruang', $ruang, true, false, 0, 'id="ruang"');
        $rs_kelas = $base->dbQuery("SELECT class_name,hcid FROM hotel_class ORDER BY class_name");
        $cbkelas = $rs_kelas->getMenu2('kelas', $kelas, true, false, 0, 'id="kelas"');
        $tpl->assign(array(
            'TITLE'         => $base->getLang("List Pencarian UPAYA PENCEGAHAN DAERAH INFEKSI OPERASI (IDO)"),
            'nama'  => $nama,
            'norm'  => $norm,
            'cbruang'  => $cbruang,
            'cbkelas'  => $cbkelas,
            'MYSID' => SID,
                'TGL'           => $tgl1,
                'TGL2'           => $tgl2,

        ));

        $this->tpl = $tpl; 
    }

     function sub_lap_ido_add($base)
    {
        $tpl = $base->_get_tpl('lap_ido_add.html');

        $norm = $this->get_var('norm');
        $nama = $this->get_var('nama');
        $act = $this->get_var('act');

        $dp = New Dateparse;
        $tpl->defineDynamicBlock('row');

        if ($act) {
            $addSQL = '';

            if ($norm) 
                $addSQL .= ' AND a.pid = '.$norm;

            if ($nama) 
                $addSQL .= " AND lower(a.name_real) like lower('%".$nama."%')";

            $rs = $base->dbQuery("SELECT a.name_real,a.pid,a.date_birth,age(a.date_birth) as umur,(CASE WHEN b.is_inpatient is false 
                                        THEN (SELECT name_short FROM department WHERE did = b.current_dept_nr) 
                                        ELSE (SELECT z.class_name || ' - ' || y.room_prefix
                                                FROM hotel_bed x,hotel_room y,hotel_class z
                                                WHERE x.hbid = b.current_bed_nr AND x.hrid = y.hrid AND y.hcid = z.hcid) END) as dept,b.regpid,b.no_reg
                                    FROM person a,regpatient b
                                    WHERE a.pid = b.pid ".$addSQL);
            if ($rs->EOF)
            $tpl->assign('row' , '<tr><td colspan="7" align="center">Data Tidak Ditemukan</td></tr>');

            $no = 1;
            while (!$rs->EOF) {
                $tpl->assignDynamic('row', array(
                    'no' => $no++, 
                    'nama' => $rs->fields['name_real'],
                    'norm' => $rs->fields['pid'],
                    'noreg' => $rs->fields['no_reg'],
                    'umur' => $rs->fields['umur'],
                    'tgl'   => date('d-m-Y',strtotime($rs->fields['date_birth'])),
                    'ruang' => $rs->fields['dept'],
                    'regpid' => $rs->fields['regpid'],
                ));
                $tpl->parseConcatDynamic('row');
                $rs->movenext();
            }
        }else{
            $tpl->assign('row' , '<tr><td colspan="8" align="center">Data Tidak Ditemukan</td></tr>');
        }



        $tpl->assign(array(
            'TITLE'         => $base->getLang("Cari Pasien"),
            'nama'  => $nama,
            'norm'  => $norm,
            'MYSID' => SID,
        ));

        $this->tpl = $tpl;    
    }

    function sub_lap_ido_add_laporan($base)
    {
        //$base->db->debug=true;
        $print = $this->get_var('print');
        if ($print) {
            $tpl = $base->_get_tpl('lap_ido_add_laporan_print.html');    
        }else{
            $tpl = $base->_get_tpl('lap_ido_add_laporan.html');
        }
        
        $regpid = $this->get_var('regpid');
        $miid = $this->get_var('miid');
        $pid = $this->get_var('pid');
        $from = $this->get_var('from');
        $tpl->defineDynamicBlock('row');
        $allhis = $this->get_var('all', '1');
        $d = new dateparse;

        /*if($this->get_var('mod') == 'ranap_pengkajian_mutu'){
            $miid = $base->dbGetone("SELECT miid FROM mutu_ido WHERE regpid = $regpid");
        }*/

        $pasien = $base->dbQuery("SELECT a.name_real,a.pid,a.date_birth,age(a.date_birth) as umur,(CASE WHEN b.is_inpatient is false 
                                        THEN (SELECT name_short FROM department WHERE did = b.current_dept_nr) 
                                        ELSE (SELECT z.class_name || ' - ' || y.room_prefix
                                                FROM hotel_bed x,hotel_room y,hotel_class z
                                                WHERE x.hbid = b.current_bed_nr AND x.hrid = y.hrid AND y.hcid = z.hcid) END) as dept,b.regpid,b.no_reg
                                    FROM person a,regpatient b
                                    WHERE a.pid = b.pid AND b.regpid = ".$regpid);
        if ($miid) {
            $rs = $base->dbQuery("SELECT * FROM mutu_ido WHERE miid = ".$miid);
        }else{
            $rs = $base->dbQuery("SELECT * FROM mutu_ido WHERE 1=2 ");
        }
        if($allhis == '1') {$addsql = "AND date(a.create_time) = 'now()'"; $addsql2=" LIMIT 5";}

        $sqlhis = "SELECT a.*,c.name_real,c.pid,c.date_birth FROM mutu_ido a
                JOIN regpatient b ON (a.regpid = b.regpid)
                JOIN person c ON (b.pid = c.pid) WHERE a.regpid = '$regpid' ORDER BY a.create_time DESC $addsql2";
        $rshis  = $base->dbQuery($sqlhis);


        if($rshis->EOF)
            $tpl->assign('row','<tr><td colspan="4" align="center">Data Tidak Ditemukan</td></tr>');    
        $no = 1;

        $shift = '';
        if ($rs && isset($rs->fields['shift'])) {
            $shift = trim($rs->fields['shift']);
        }

        while(!$rshis->EOF){

            $revisi = ' <button type="button" class="btn btn-default" onclick="revisi('.$rshis->fields['mpid'].')">  '.$base->getLang('Revisi').'</button>';

            $tpl->assignDynamic('row',array(
                    'VNO'  => $no++,
                    'VTANGGAL'                      => $rshis->fields['create_time'],
                    'VUSER'                         => ($rshis->fields['modify_id'] != '') ? $base->dbGetone("SELECT name_real FROM person WHERE pid = ".$rshis->fields['modify_id']) : $this->S['userdata']->real_name,
                    'REVISI'                        => $revisi,
                    'HAPUS'                         => $hapus,
                    'PREVIEW'                       => $preview,
                    'REGPID'                        => $rshis->fields['regpid'],
                    'PID'                       => $rshis->fields['pid'],
              ));
            $tpl->parseConcatDynamic('row');
            $rshis->moveNext();
        }

        $data = unserialize($rs->fields['data']);
        $this->_infors($base, $tpl);
        $tpl->assign(array(
            'nama'  => $pasien->fields['name_real'],
            'norm'  => $pasien->fields['pid'],
            'tgl'   => date('d-m-Y',strtotime($pasien->fields['date_birth'])),
            'ruang' => $pasien->fields['dept'].' / '.$pasien->fields['no_reg'],

            'regpid' => $regpid,
            'pid' => $pid,
            'miid' => $miid,

            'SHIFT_PAGI'  => ($shift === 'Pagi')  ? 'selected' : '',
            'SHIFT_SIANG' => ($shift === 'Siang') ? 'selected' : '',
            'SHIFT_MALAM' => ($shift === 'Malam') ? 'selected' : '',

            'tanggal' => $rs->fields['tanggal'] == '' ? date('d-m-Y') : date('d-m-Y',strtotime($rs->fields['tanggal'])),
            'tanggal2' => $rs->fields['tanggal2'] == '' ? date('d-m-Y') : date('d-m-Y',strtotime($rs->fields['tanggal2'])),
            
            'data1_1' => $data['data1'] == '1' ? 'checked' : '',
            'data1_2' => $data['data1'] == '2' ? 'checked' : '',
            'data2_1' => $data['data2'] == '1' ? 'checked' : '',
            'data2_2' => $data['data2'] == '2' ? 'checked' : '',
            'data3_1' => $data['data3'] == '1' ? 'checked' : '',
            'data3_2' => $data['data3'] == '2' ? 'checked' : '',
            'data4_1' => $data['data4'] == '1' ? 'checked' : '',
            'data4_2' => $data['data4'] == '2' ? 'checked' : '',
            'data5_1' => $data['data5'] == '1' ? 'checked' : '',
            'data5_2' => $data['data5'] == '2' ? 'checked' : '',
            'data6' => $data['data6'],
            'data7' => $data['data7'],
            'data8' => $data['data8'],
            'data9_1' => $data['data9'] == '1' ? 'checked' : '',
            'data9_2' => $data['data9'] == '2' ? 'checked' : '',
            'data10_1' => $data['data10'] == '1' ? 'checked' : '',
            'data10_2' => $data['data10'] == '2' ? 'checked' : '',
            'data11_1' => $data['data11'] == '1' ? 'checked' : '',
            'data11_2' => $data['data11'] == '2' ? 'checked' : '',
            'data12_1' => $data['data12'] == '1' ? 'checked' : '',
            'data12_2' => $data['data12'] == '2' ? 'checked' : '',
            'data13_1' => $data['data13'] == '1' ? 'checked' : '',
            'data13_2' => $data['data13'] == '2' ? 'checked' : '',
            'data14' => $data['data14'],
            'data15' => $data['data15'],
            'data16_1' => $data['data16'] == '1' ? 'checked' : '',
            'data16_2' => $data['data16'] == '2' ? 'checked' : '',
            'data17_1' => $data['data17'] == '1' ? 'checked' : '',
            'data17_2' => $data['data17'] == '2' ? 'checked' : '',
            'data18' => $data['data18'],
            'data19' => $data['data19'],
            'data20_1' => $data['data20'] == '1' ? 'checked' : '',
            'data20_2' => $data['data20'] == '2' ? 'checked' : '',
            'data21_1' => $data['data21'] == '1' ? 'checked' : '',
            'data21_2' => $data['data21'] == '2' ? 'checked' : '',
            'data22_1' => $data['data22'] == '1' ? 'checked' : '',
            'data22_2' => $data['data22'] == '2' ? 'checked' : '',
            'data23_1' => $data['data23'] == '1' ? 'checked' : '',
            'data23_2' => $data['data23'] == '2' ? 'checked' : '',
            'data24_1' => $data['data24'] == '1' ? 'checked' : '',
            'data24_2' => $data['data24'] == '2' ? 'checked' : '',
            'data25_1' => $data['data25'] == '1' ? 'checked' : '',
            'data25_2' => $data['data25'] == '2' ? 'checked' : '',
            'data26_1' => $data['data26'] == '1' ? 'checked' : '',
            'data26_2' => $data['data26'] == '2' ? 'checked' : '',
            'data27_1' => $data['data27'] == '1' ? 'checked' : '',
            'data27_2' => $data['data27'] == '2' ? 'checked' : '',
            'data44_1' => $data['data44'] == '1' ? 'checked' : '',
            'data44_2' => $data['data44'] == '2' ? 'checked' : '',
            'data28' => $data['data28'],
            'data29' => $data['data29'],
            'data30' => $data['data30'],
            'data31' => $data['data31'],
            'data32' => $data['data32'],
            'data33' => $data['data33'],
            'data34' => $data['data34'],
            'data35' => $data['data35'],
            'data36' => $data['data36'],
            'data37' => $data['data37'],
            'data38' => $data['data38'],
            'data39' => $data['data39'],
            'data40' => $data['data40'],
            'data41' => $data['data41'],
            'data42' => $data['data42'],
            'data43' => $data['data43'],
            'data45' => $data['data45'],
            'data46' => $data['data46'],
            
            'mod'       => $this->get_var('mod'),
            'VALLHIS'   => $allhis,
            'VDESKRIPSIHIS'   => ($allhis == '1') ? 'Lihat semua history' : 'History hari ini saja',

            'MYSID' => SID,
        ));        

        $this->tpl = $tpl;
    }

    function sub_act_lap_ido_add_laporan($base)
    {
        $miid = $this->get_var('miid');
        $mod = $this->get_var('mod');
        $pid = $this->get_var('pid');
        $regpid = $this->get_var('regpid');


        /*if($mod == 'ranap_pengkajian_mutu'){
            $miid = $base->dbGetone("SELECT miid FROM mutu_ido WHERE regpid=".$regpid);
        } */   

        $data['data1'] = $this->get_var('data1');
        $data['data2'] = $this->get_var('data2');
        $data['data3'] = $this->get_var('data3');
        $data['data4'] = $this->get_var('data4');
        $data['data5'] = $this->get_var('data5');
        $data['data6'] = $this->get_var('data6');
        $data['data7'] = $this->get_var('data7');
        $data['data8'] = $this->get_var('data8');
        $data['data9'] = $this->get_var('data9');
        $data['data10'] = $this->get_var('data10');
        $data['data11'] = $this->get_var('data11');
        $data['data12'] = $this->get_var('data12');
        $data['data13'] = $this->get_var('data13');
        $data['data14'] = $this->get_var('data14');
        $data['data15'] = $this->get_var('data15');
        $data['data16'] = $this->get_var('data16');
        $data['data17'] = $this->get_var('data17');
        $data['data18'] = $this->get_var('data18');
        $data['data19'] = $this->get_var('data19');
        $data['data20'] = $this->get_var('data20');
        $data['data21'] = $this->get_var('data21'); 
        $data['data22'] = $this->get_var('data22');
        $data['data23'] = $this->get_var('data23');
        $data['data24'] = $this->get_var('data24');
        $data['data25'] = $this->get_var('data25');
        $data['data26'] = $this->get_var('data26');
        $data['data27'] = $this->get_var('data27');
        $data['data28'] = $this->get_var('data28');
        $data['data29'] = $this->get_var('data29');
        $data['data30'] = $this->get_var('data30');
        $data['data31'] = $this->get_var('data31');
        $data['data32'] = $this->get_var('data32');
        $data['data33'] = $this->get_var('data33');
        $data['data34'] = $this->get_var('data34');
        $data['data35'] = $this->get_var('data35');
        $data['data36'] = $this->get_var('data36');
        $data['data37'] = $this->get_var('data37');
        $data['data38'] = $this->get_var('data38');
        $data['data39'] = $this->get_var('data39');
        $data['data40'] = $this->get_var('data40');
        $data['data41'] = $this->get_var('data41');
        $data['data42'] = $this->get_var('data42');
        $data['data43'] = $this->get_var('data43');
        $data['data44'] = $this->get_var('data44');
        $data['data45'] = $this->get_var('data45');
        $data['data46'] = $this->get_var('data46');

        $data_post = serialize($data);
            
        $data['data'] = $data_post;
        $data['tanggal'] = $this->get_var('tanggal');
        $data['tanggal2'] = $this->get_var('tanggal2');
        $data['regpid'] = $this->get_var('regpid');
        $data['shift'] = $this->get_var('shift');

        if ($miid) {
            $data['modify_id'] = $this->S['userdata']->pid;
            $data['modify_time'] = 'NOW()';

            $sql = "SELECT * FROM mutu_ido WHERE miid = ".$miid;
            $rs = $base->dbQuery($sql);
            $newsql = $base->db->GetUpdateSQL($rs, $data);
            $ok = $base->dbQuery($newsql);

        }else{
            $data['create_id'] = $this->S['userdata']->pid;
            $data['create_time'] = 'NOW()';

            $sql = "SELECT * FROM mutu_ido WHERE 1=2";
            $rs  = $base->dbQuery($sql);
            $newsql = $base->db->GetInsertSQL($rs, $data);
            $ok = $base->dbQuery($newsql);
        }
        

        if($mod == 'ranap_pengkajian_mutu'){
            die("<script>window.location.replace('?mod=ranap_pengkajian_mutu&cmd=lap_ido_add_laporan&regpid=".$regpid."&pid=".$pid."&".MYSID."');</script>");
        }else if($mod == 'igd_pengkajian_mutu'){
            die("<script>window.location.replace('?mod=igd_pengkajian_mutu&cmd=lap_ido_add_laporan&regpid=".$regpid."&pid=".$pid."&".MYSID."');</script>");
        }else{
            die("<script>window.location.replace('?mod=mutu&cmd=lap_ido&".MYSID."');</script>");
        }
    }

    function sub_lap_ido_delete($base)
    {
        $miid = $this->get_var('miid');

        if ($miid != '')
        {
            // echo'<script type="text/javascript">
            //     alert('.$miid.');
            // </script>';

            $sql = "DELETE FROM mutu_ido WHERE miid = ".$miid;
            $ok = $base->dbQuery($sql);
        }
        else
        {
            echo'<script type="text/javascript">
                alert("Data not found");
            </script>';
        }

        die('<script type="text/javascript">
            window.location.replace(document.referrer);
        </script>');
    }

    function sub_lap_infeksi($base)
    {
        $tpl = $base->_get_tpl('lap_infeksi.html');
        $is_excel = $this->get_var('is_excel');
        if ($is_excel) {
            header('content-type: application/vnd.ms-excel');
            header('Content-Disposition: attachment; filename=lap_pencegahan_infeksi_aliran_darah_primer.xls');
            $tpl = $base->_get_tpl('lap_infeksi_xls.html');
            // CSS. dadan 2006-08-31
            $filename   = $base->kcfg['basedir']."/images/style.css";
            $fd         = fopen ($filename, "r");
            $css        = fread ($fd, filesize ($filename));
            fclose ($fd);
            $tpl->assign('STYLE.CSS'    , $css);            
        }

        $norm = $this->get_var('norm');
        $nama = $this->get_var('nama');
        $kelas = $this->get_var('kelas');
        $ruang = $this->get_var('ruang');
        $act = $this->get_var('act');
        $tgl1 = $this->get_var('tgl1',date('d-m-Y'));
        $tgl2 = $this->get_var('tgl2',date('d-m-Y'));

        $dp = New Dateparse;
        $tpl->defineDynamicBlock('row');

        if ($act) {

            $addSQL = '';

            if ($norm) 
                $addSQL .= ' AND b.pid = '.$norm;

            if ($nama) 
                $addSQL .= " AND lower(c.name_real) like lower('%".$nama."%')";

            if ($kelas) 
                $addSQL .= ' AND z.hcid = '.$kelas;

            if ($ruang) 
                $addSQL .= " AND y.room_prefix = '".$ruang."'";

            $rs = $base->dbQuery("SELECT a.*,c.name_real,c.pid,c.date_birth,age(c.date_birth) as umur,(CASE WHEN b.is_inpatient is false 
                                        THEN (SELECT name_short FROM department WHERE did = b.current_dept_nr) 
                                        ELSE  y.room_prefix END) as dept,b.regpid,b.no_reg,z.class_name, us.name_real as user_input, a.create_time as tanggal_input
                                FROM mutu_infeksi a
                                LEFT JOIN regpatient b ON a.regpid = b.regpid 
                                LEFT JOIN person c ON b.pid = c.pid
                                LEFT JOIN hotel_bed x ON x.hbid = b.current_bed_nr
                                LEFT JOIN hotel_room y ON x.hrid = y.hrid
                                LEFT JOIN hotel_class z ON y.hcid = z.hcid
                                LEFT JOIN person us ON us.pid = a.create_id
                                WHERE date(a.create_time) BETWEEN '".$tgl1."' AND '".$tgl2."'".$addSQL);
            if ($rs->EOF)
            $tpl->assign('row' , '<tr><td colspan="9" align="center">Data Tidak Ditemukan</td></tr>');

            $no = 1;
            while (!$rs->EOF) {
                $tpl->assignDynamic('row', array(
                    'no' => $no++, 
                    'miid' => $rs->fields['miid'],
                    'regpid' => $rs->fields['regpid'],
                    'nama' => $rs->fields['name_real'],
                    'norm' => $rs->fields['pid'],
                    'noreg' => $rs->fields['no_reg'],
                    'umur' => $rs->fields['umur'],
                    'kelas' => $rs->fields['class_name'],
                    'tgl'   => date('d-m-Y',strtotime($rs->fields['date_birth'])),
                    'ruang' => $rs->fields['dept'],
                    'regpid' => $rs->fields['regpid'],
                    'tanggal_input'   => date('d-m-Y',strtotime($rs->fields['tanggal_input'])),
                    'user_input' => $rs->fields['user_input'],
                ));
                $tpl->parseConcatDynamic('row');
                $rs->movenext();
            }   
        }else{
            $tpl->assign('row' , '<tr><td colspan="9" align="center">Data Tidak Ditemukan</td></tr>');            
        }

        $rs_ruangan = $base->dbQuery("SELECT room_prefix,room_prefix FROM hotel_room GROUP BY room_prefix ORDER BY room_prefix");
        $cbruang = $rs_ruangan->getMenu2('ruang', $ruang, true, false, 0, 'id="ruang"');
        $rs_kelas = $base->dbQuery("SELECT class_name,hcid FROM hotel_class ORDER BY class_name");
        $cbkelas = $rs_kelas->getMenu2('kelas', $kelas, true, false, 0, 'id="kelas"');
        $tpl->assign(array(
            'TITLE'         => $base->getLang("List Pencarian BUNDLES UPAYA PENCEGAHAN INFEKSI ALIRAN DARAH"),
            'nama'  => $nama,
            'norm'  => $norm,
            'cbruang'  => $cbruang,
            'cbkelas'  => $cbkelas,
            'MYSID' => SID,
                'TGL'           => $tgl1,
                'TGL2'           => $tgl2,

        ));

        $this->tpl = $tpl; 
    }

    function sub_lap_infeksi_add($base)
    {
        $tpl = $base->_get_tpl('lap_infeksi_add.html');

        $norm = $this->get_var('norm');
        $nama = $this->get_var('nama');
        $act = $this->get_var('act');

        $dp = New Dateparse;
        $tpl->defineDynamicBlock('row');

        if ($act) {
            $addSQL = '';

            if ($norm) 
                $addSQL .= ' AND a.pid = '.str_replace('-', '', $norm);

            if ($nama) 
                $addSQL .= " AND lower(a.name_real) like lower('%".$nama."%')";

            $rs = $base->dbQuery("SELECT a.name_real,a.pid,a.date_birth,age(a.date_birth) as umur,(CASE WHEN b.is_inpatient is false 
                                        THEN (SELECT name_short FROM department WHERE did = b.current_dept_nr) 
                                        ELSE (SELECT z.class_name || ' - ' || y.room_prefix
                                                FROM hotel_bed x,hotel_room y,hotel_class z
                                                WHERE x.hbid = b.current_bed_nr AND x.hrid = y.hrid AND y.hcid = z.hcid) END) as dept,b.regpid,b.no_reg
                                    FROM person a,regpatient b
                                    WHERE a.pid = b.pid ".$addSQL);
            if ($rs->EOF)
            $tpl->assign('row' , '<tr><td colspan="7" align="center">Data Tidak Ditemukan</td></tr>');

            $no = 1;
            while (!$rs->EOF) {
                $tpl->assignDynamic('row', array(
                    'no' => $no++, 
                    'nama' => $rs->fields['name_real'],
                    'norm' => $rs->fields['pid'],
                    'noreg' => $rs->fields['no_reg'],
                    'umur' => $rs->fields['umur'],
                    'tgl'   => date('d-m-Y',strtotime($rs->fields['date_birth'])),
                    'ruang' => $rs->fields['dept'],
                    'regpid' => $rs->fields['regpid'],
                ));
                $tpl->parseConcatDynamic('row');
                $rs->movenext();
            }
        }else{
            $tpl->assign('row' , '<tr><td colspan="8" align="center">Data Tidak Ditemukan</td></tr>');
        }



        $tpl->assign(array(
            'TITLE'         => $base->getLang("Cari Pasien"),
            'nama'  => $nama,
            'norm'  => $norm,
            'MYSID' => SID,
        ));

        $this->tpl = $tpl;    
    }

    function sub_lap_infeksi_add_laporan($base)
    {
        $tpl = $base->_get_tpl('lap_infeksi_add_laporan.html');
        $regpid = $this->get_var('regpid');
        $pid = $this->get_var('pid');
        $miid = $this->get_var('miid');
        $from = $this->get_var('from');
        $tpl->defineDynamicBlock('row');
        $allhis = $this->get_var('all', '1');
        $d = new dateparse;

        $pasien = $base->dbQuery("SELECT a.name_real,a.pid,a.date_birth,age(a.date_birth) as umur,(CASE WHEN b.is_inpatient is false 
                                        THEN (SELECT name_short FROM department WHERE did = b.current_dept_nr) 
                                        ELSE (SELECT z.class_name || ' - ' || y.room_prefix
                                                FROM hotel_bed x,hotel_room y,hotel_class z
                                                WHERE x.hbid = b.current_bed_nr AND x.hrid = y.hrid AND y.hcid = z.hcid) END) as dept,b.regpid,b.no_reg
                                    FROM person a,regpatient b
                                    WHERE a.pid = b.pid AND b.regpid = ".$regpid);

        /*if($this->get_var('mod') == 'ranap_pengkajian_mutu'){
            $miid = $base->dbGetone("SELECT miid FROM mutu_infeksi WHERE regpid = $regpid");
        }*/

        if ($miid || $from) {
            $rs = ($miid != '') ? $base->dbQuery("SELECT * FROM mutu_infeksi WHERE miid = ".$miid) : $base->dbQuery("SELECT * FROM mutu_infeksi WHERE 1=2 ");
            $rs2 = $base->dbQuery("SELECT * FROM mutu_infeksi_header WHERE regpid = ".$regpid);
        }else{
            $rs = $base->dbQuery("SELECT * FROM mutu_infeksi WHERE 1=2 ");
            $rs2 = $base->dbQuery("SELECT * FROM mutu_infeksi_header WHERE 1=2");
        }


        if($allhis == '1') {$addsql = "AND date(a.create_time) = date(now())";$addsql2 = " LIMIT 5";}
        $sqlhis = "SELECT DATE(aa.create_time) as create_time, a.modify_id, a.regpid ,c.name_real,c.pid,c.date_birth, aa.miid FROM mutu_infeksi_header a LEFT JOIN mutu_infeksi aa ON (aa.regpid=a.regpid)
                JOIN regpatient b ON (a.regpid = b.regpid)
                JOIN person c ON (b.pid = c.pid) WHERE a.regpid = '$regpid'  $addsql GROUP BY aa.create_time, a.modify_id, a.regpid ,c.name_real,c.pid,c.date_birth, aa.miid ORDER BY aa.create_time DESC $addsql2";
        $rshis  = $base->dbQuery($sqlhis);


        if($rshis->EOF)
            $tpl->assign('row','<tr><td colspan="4" align="center">Data Tidak Ditemukan</td></tr>');    
        $no = 1;
        while(!$rshis->EOF){

            $revisi = ' <button type="button" class="btn btn-default" onclick="revisi('.$rshis->fields['mpid'].')">  '.$base->getLang('Revisi').'</button>';

            $tpl->assignDynamic('row',array(
                    'VNO'  => $no++,
                    'VTANGGAL'                      => $rshis->fields['create_time'],
                    'VUSER'                         => ($rshis->fields['create_id'] != '') ? $base->dbGetone("SELECT name_real FROM person WHERE pid = ".$rshis->fields['create_id']) : $this->S['userdata']->real_name,
                    'REVISI'                        => $revisi,
                    'HAPUS'                         => $hapus,
                    'PREVIEW'                       => $preview,
                    'REGPID'                        => $rshis->fields['regpid'],
                    'PID'                       => $rshis->fields['pid'],
              ));
            $tpl->parseConcatDynamic('row');
            $rshis->moveNext();
        }

        $shift = '';
        if ($rs && isset($rs->fields['shift'])) {
            $shift = trim($rs->fields['shift']);
        }

        $data = unserialize($rs->fields['data']);
        $data2 = unserialize($rs2->fields['data']);

        $tpl->assign(array(
            'nama'  => $pasien->fields['name_real'],
            'norm'  => $pasien->fields['pid'],
            'tgl'   => date('d-m-Y',strtotime($pasien->fields['date_birth'])),
            'ruang' => $pasien->fields['dept'].' / '.$pasien->fields['no_reg'],

            'regpid' => $regpid,
            'pid' => $pid,
            'miid' => $miid,
            'mihid' => $rs2->fields['mihid'],

            'data1' => $data2['data1'],
            'data2' => $data2['data2'],
            'data3_1' => $data2['data3'] == '1' ? 'checked' : '',
            'data3_2' => $data2['data3'] == '2' ? 'checked' : '',
            'data4' => $data2['data4'] == 't' ? 'checked' : '',
            'data5' => $data2['data5'] == 't' ? 'checked' : '',
            'data6' => $data2['data6'] == 't' ? 'checked' : '',
            'data7' => $data2['data7'] == 't' ? 'checked' : '',
            'data8_1' => $data2['data8'] == '1' ? 'checked' : '',
            'data8_2' => $data2['data8'] == '2' ? 'checked' : '',
            'data9_1' => $data2['data9'] == '1' ? 'checked' : '',
            'data9_2' => $data2['data9'] == '2' ? 'checked' : '',
            'data10' => $data2['data10'],
            'data11' => $data2['data11'],
            'data12' => $data2['data12'] == 't' ? 'checked' : '',
            'data13' => $data2['data13'] == 't' ? 'checked' : '',
            'data14' => $data2['data14'] == 't' ? 'checked' : '',
            'data15_1' => $data2['data15'] == '1' ? 'checked' : '',
            'data15_2' => $data2['data15'] == '2' ? 'checked' : '',
            'data16' => $data2['data16'] == 't' ? 'checked' : '',
            'data17' => $data2['data17'] == 't' ? 'checked' : '',
            'data18' => $data2['data18'] == 't' ? 'checked' : '',
            'data19' => $data2['data19'] == 't' ? 'checked' : '',
            'data20' => $data2['data20'],
            'data21_1' => $data2['data21'] == '1' ? 'checked' : '',
            'data21_2' => $data2['data21'] == '2' ? 'checked' : '',
            'data22' => $data['data22'] == 't' ? 'checked' : '',
            'data23' => $data['data23'] == 't' ? 'checked' : '',
            'data24' => $data['data24'] == 't' ? 'checked' : '',
            'data25' => $data['data25'] == 't' ? 'checked' : '',
            'data26' => $data['data26'] == 't' ? 'checked' : '',
            'data27' => $data['data27'] == 't' ? 'checked' : '',
            'data28' => $data['data28'] == 't' ? 'checked' : '',
            'data29' => $data['data29'] == 't' ? 'checked' : '',
            'data30' => $data['data30'] == 't' ? 'checked' : '',
            'data31' => $data['data31'] == 't' ? 'checked' : '',
            'data32' => $data['data32'] == 't' ? 'checked' : '',
            'data33' => $data['data33'] == 't' ? 'checked' : '',
            'data34' => $data['data34'] == 't' ? 'checked' : '',
            'data35' => $data['data35'] == 't' ? 'checked' : '',
            'data36' => $data['data36'] == 't' ? 'checked' : '',
            'data37' => $data['data37'],
            'data38' => $data['data38'],
            'data39' => $data['data39'],
            'data40' => $data['data40'],
            'data41' => $data['data41'],
            'data42' => $data['data42'],
            'data22_ya'    => ($data['data22'] == 't') ? 'checked' : '',
            'data22_tidak' => ($data['data22'] == 'f') ? 'checked' : '',
            'data23_ya'    => ($data['data23'] == 't') ? 'checked' : '',
            'data23_tidak' => ($data['data23'] == 'f') ? 'checked' : '',
            'data24_ya'    => ($data['data24'] == 't') ? 'checked' : '',
            'data24_tidak' => ($data['data24'] == 'f') ? 'checked' : '',
            'data25_ya'    => ($data['data25'] == 't') ? 'checked' : '',
            'data25_tidak' => ($data['data25'] == 'f') ? 'checked' : '',
            'data26_ya'    => ($data['data26'] == 't') ? 'checked' : '',
            'data26_tidak' => ($data['data26'] == 'f') ? 'checked' : '',


            'tanggal' => $rs->fields['tanggal'] == '' ? date('d-m-Y') : date('d-m-Y',strtotime($rs->fields['tanggal'])),
            'MYSID' => SID,
            'mod'       => $this->get_var('mod'),
            'VALLHIS'   => $allhis,
            'VDESKRIPSIHIS'   => ($allhis == '1') ? 'Lihat semua history' : 'History hari ini saja',
            'SHIFT_PAGI'  => ($shift === 'Pagi')  ? 'selected' : '',
            'SHIFT_SIANG' => ($shift === 'Siang') ? 'selected' : '',
            'SHIFT_MALAM' => ($shift === 'Malam') ? 'selected' : '',
        ));        

        $this->tpl = $tpl;
    }

    function sub_lap_infeksi_add_laporan_hide($base)
    {
        $tpl = $base->_get_tpl('lap_infeksi_add_laporan.html');
        $regpid = $this->get_var('regpid');
        $pid = $this->get_var('pid');
        $miid = $this->get_var('miid');
        $from = $this->get_var('from');
        $tpl->defineDynamicBlock('row');
        $allhis = $this->get_var('all', '1');
        $d = new dateparse;

        $pasien = $base->dbQuery("SELECT a.name_real,a.pid,a.date_birth,age(a.date_birth) as umur,(CASE WHEN b.is_inpatient is false 
                                        THEN (SELECT name_short FROM department WHERE did = b.current_dept_nr) 
                                        ELSE (SELECT z.class_name || ' - ' || y.room_prefix
                                                FROM hotel_bed x,hotel_room y,hotel_class z
                                                WHERE x.hbid = b.current_bed_nr AND x.hrid = y.hrid AND y.hcid = z.hcid) END) as dept,b.regpid,b.no_reg
                                    FROM person a,regpatient b
                                    WHERE a.pid = b.pid AND b.regpid = ".$regpid);

        /*if($this->get_var('mod') == 'ranap_pengkajian_mutu'){
            $miid = $base->dbGetone("SELECT miid FROM mutu_infeksi WHERE regpid = $regpid");
        }*/

        if ($miid || $from) {
            $rs = ($miid != '') ? $base->dbQuery("SELECT * FROM mutu_infeksi WHERE miid = ".$miid) : $base->dbQuery("SELECT * FROM mutu_infeksi WHERE 1=2 ");
            $rs2 = $base->dbQuery("SELECT * FROM mutu_infeksi_header WHERE regpid = ".$regpid);
        }else{
            $rs = $base->dbQuery("SELECT * FROM mutu_infeksi WHERE 1=2 ");
            $rs2 = $base->dbQuery("SELECT * FROM mutu_infeksi_header WHERE 1=2");
        }


        if($allhis == '1') {$addsql = "AND date(a.create_time) = date(now())";$addsql2 = " LIMIT 5";}
        $sqlhis = "SELECT DATE(aa.create_time) as create_time, a.modify_id, a.regpid ,c.name_real,c.pid,c.date_birth, aa.miid FROM mutu_infeksi_header a LEFT JOIN mutu_infeksi aa ON (aa.regpid=a.regpid)
                JOIN regpatient b ON (a.regpid = b.regpid)
                JOIN person c ON (b.pid = c.pid) WHERE a.regpid = '$regpid'  $addsql GROUP BY aa.create_time, a.modify_id, a.regpid ,c.name_real,c.pid,c.date_birth, aa.miid ORDER BY aa.create_time DESC $addsql2";
        $rshis  = $base->dbQuery($sqlhis);


        if($rshis->EOF)
            $tpl->assign('row','<tr><td colspan="4" align="center">Data Tidak Ditemukan</td></tr>');    
        $no = 1;
        while(!$rshis->EOF){

            $revisi = ' <button type="button" class="btn btn-default" onclick="revisi('.$rshis->fields['mpid'].')">  '.$base->getLang('Revisi').'</button>';

            $tpl->assignDynamic('row',array(
                    'VNO'  => $no++,
                    'VTANGGAL'                      => $rshis->fields['create_time'],
                    'VUSER'                         => ($rshis->fields['create_id'] != '') ? $base->dbGetone("SELECT name_real FROM person WHERE pid = ".$rshis->fields['create_id']) : $this->S['userdata']->real_name,
                    'REVISI'                        => $revisi,
                    'HAPUS'                         => $hapus,
                    'PREVIEW'                       => $preview,
                    'REGPID'                        => $rshis->fields['regpid'],
                    'PID'                       => $rshis->fields['pid'],
              ));
            $tpl->parseConcatDynamic('row');
            $rshis->moveNext();
        }

        $data = unserialize($rs->fields['data']);
        $data2 = unserialize($rs2->fields['data']);

        $tpl->assign(array(
            'nama'  => $pasien->fields['name_real'],
            'norm'  => $pasien->fields['pid'],
            'tgl'   => date('d-m-Y',strtotime($pasien->fields['date_birth'])),
            'ruang' => $pasien->fields['dept'].' / '.$pasien->fields['no_reg'],

            'regpid' => $regpid,
            'pid' => $pid,
            'miid' => $miid,
            'mihid' => $rs2->fields['mihid'],

            'data1' => $data2['data1'],
            'data2' => $data2['data2'],
            'data3_1' => $data2['data3'] == '1' ? 'checked' : '',
            'data3_2' => $data2['data3'] == '2' ? 'checked' : '',
            'data4' => $data2['data4'] == 't' ? 'checked' : '',
            'data5' => $data2['data5'] == 't' ? 'checked' : '',
            'data6' => $data2['data6'] == 't' ? 'checked' : '',
            'data7' => $data2['data7'] == 't' ? 'checked' : '',
            'data8_1' => $data2['data8'] == '1' ? 'checked' : '',
            'data8_2' => $data2['data8'] == '2' ? 'checked' : '',
            'data9_1' => $data2['data9'] == '1' ? 'checked' : '',
            'data9_2' => $data2['data9'] == '2' ? 'checked' : '',
            'data10' => $data2['data10'],
            'data11' => $data2['data11'],
            'data12' => $data2['data12'] == 't' ? 'checked' : '',
            'data13' => $data2['data13'] == 't' ? 'checked' : '',
            'data14' => $data2['data14'] == 't' ? 'checked' : '',
            'data15_1' => $data2['data15'] == '1' ? 'checked' : '',
            'data15_2' => $data2['data15'] == '2' ? 'checked' : '',
            'data16' => $data2['data16'] == 't' ? 'checked' : '',
            'data17' => $data2['data17'] == 't' ? 'checked' : '',
            'data18' => $data2['data18'] == 't' ? 'checked' : '',
            'data19' => $data2['data19'] == 't' ? 'checked' : '',
            'data20' => $data2['data20'],
            'data21_1' => $data2['data21'] == '1' ? 'checked' : '',
            'data21_2' => $data2['data21'] == '2' ? 'checked' : '',
            'data22' => $data['data22'] == 't' ? 'checked' : '',
            'data23' => $data['data23'] == 't' ? 'checked' : '',
            'data24' => $data['data24'] == 't' ? 'checked' : '',
            'data25' => $data['data25'] == 't' ? 'checked' : '',
            'data26' => $data['data26'] == 't' ? 'checked' : '',
            'data27' => $data['data27'] == 't' ? 'checked' : '',
            'data28' => $data['data28'] == 't' ? 'checked' : '',
            'data29' => $data['data29'] == 't' ? 'checked' : '',
            'data30' => $data['data30'] == 't' ? 'checked' : '',
            'data31' => $data['data31'] == 't' ? 'checked' : '',
            'data32' => $data['data32'] == 't' ? 'checked' : '',
            'data33' => $data['data33'] == 't' ? 'checked' : '',
            'data34' => $data['data34'] == 't' ? 'checked' : '',
            'data35' => $data['data35'] == 't' ? 'checked' : '',
            'data36' => $data['data36'] == 't' ? 'checked' : '',
            'data37' => $data['data37'],
            'data38' => $data['data38'],
            'data39' => $data['data39'],
            'data40' => $data['data40'],
            'data41' => $data['data41'],
            'data42' => $data['data42'],


            'tanggal' => $rs->fields['tanggal'] == '' ? date('d-m-Y') : date('d-m-Y',strtotime($rs->fields['tanggal'])),
            'MYSID' => SID,
            'mod'       => $this->get_var('mod'),
            'VALLHIS'   => $allhis,
            'VDESKRIPSIHIS'   => ($allhis == '1') ? 'Lihat semua history' : 'History hari ini saja',
        ));        

        $this->tpl = $tpl;
    }

    function sub_act_lap_infeksi_add_laporan($base)
    {
        //$base->db->debug=true;
        $miid = $this->get_var('miid');
        $mihid = $this->get_var('mihid');
        $from = $this->get_var('from');
        $mod = $this->get_var('mod');
        $regpid = $this->get_var('regpid');
        $pid = $this->get_var('pid');


        /*if($mod == 'ranap_pengkajian_mutu'){
            $miid = $base->dbGetone("SELECT miid FROM mutu_infeksi WHERE regpid=".$regpid);
        } */       

        if ($from == 'head') {
            $data['data1'] = $this->get_var('data1');
            $data['data2'] = $this->get_var('data2');
            $data['data3'] = $this->get_var('data3');
            $data['data4'] = $this->get_var('data4');
            $data['data5'] = $this->get_var('data5');
            $data['data6'] = $this->get_var('data6');
            $data['data7'] = $this->get_var('data7');
            $data['data8'] = $this->get_var('data8');
            $data['data9'] = $this->get_var('data9');
            $data['data10'] = $this->get_var('data10');
            $data['data11'] = $this->get_var('data11');
            $data['data12'] = $this->get_var('data12');
            $data['data13'] = $this->get_var('data13');
            $data['data14'] = $this->get_var('data14');
            $data['data15'] = $this->get_var('data15');
            $data['data16'] = $this->get_var('data16');
            $data['data17'] = $this->get_var('data17');
            $data['data18'] = $this->get_var('data18');
            $data['data19'] = $this->get_var('data19');
            $data['data20'] = $this->get_var('data20');
            $data['data21'] = $this->get_var('data21'); 

            $data_post = serialize($data);
            $data['data'] = $data_post;
            $data['tanggal'] = $this->get_var('tanggal');
            $data['regpid'] = $this->get_var('regpid');

            if ($mihid) {
                $data['modify_id'] = $this->S['userdata']->pid;
                $data['modify_time'] = 'NOW()';

                $sql = "SELECT * FROM mutu_infeksi_header WHERE mihid = ".$mihid;
                $rs = $base->dbQuery($sql);
                $newsql = $base->db->GetUpdateSQL($rs, $data);
                $ok = $base->dbQuery($newsql);

            }else{
                $data['create_id'] = $this->S['userdata']->pid;
                $data['create_time'] = 'NOW()';

                $sql = "SELECT * FROM mutu_infeksi_header WHERE 1=2";
                $rs  = $base->dbQuery($sql);
                $newsql = $base->db->GetInsertSQL($rs, $data);
                $ok = $base->dbQuery($newsql);
            }
        }else{

            $cek_header = $base->dbGetone("SELECT mihid FROM mutu_infeksi_header WHERE regpid = ".$this->get_var('regpid'));
            if (!$cek_header) {
                $data2['data1'] = $this->get_var('data1');
                $data2['data2'] = $this->get_var('data2');
                $data2['data3'] = $this->get_var('data3');
                $data2['data4'] = $this->get_var('data4');
                $data2['data5'] = $this->get_var('data5');
                $data2['data6'] = $this->get_var('data6');
                $data2['data7'] = $this->get_var('data7');
                $data2['data8'] = $this->get_var('data8');
                $data2['data9'] = $this->get_var('data9');
                $data2['data10'] = $this->get_var('data10');
                $data2['data11'] = $this->get_var('data11');
                $data2['data12'] = $this->get_var('data12');
                $data2['data13'] = $this->get_var('data13');
                $data2['data14'] = $this->get_var('data14');
                $data2['data15'] = $this->get_var('data15');
                $data2['data16'] = $this->get_var('data16');
                $data2['data17'] = $this->get_var('data17');
                $data2['data18'] = $this->get_var('data18');
                $data2['data19'] = $this->get_var('data19');
                $data2['data20'] = $this->get_var('data20');
                $data2['data21'] = $this->get_var('data21'); 

                $data_post2 = serialize($data2);
                $data2['data'] = $data_post2;
                $data2['tanggal'] = $this->get_var('tanggal');
                $data2['regpid'] = $this->get_var('regpid');
                $data2['create_id'] = $this->S['userdata']->pid;
                $data2['create_time'] = 'NOW()';

                $sql = "SELECT * FROM mutu_infeksi_header WHERE 1=2";
                $rs  = $base->dbQuery($sql);
                $newsql = $base->db->GetInsertSQL($rs, $data2);
                $ok = $base->dbQuery($newsql);
            }

            $data['data22'] = $this->get_var('data22');
            $data['data23'] = $this->get_var('data23');
            $data['data24'] = $this->get_var('data24');
            $data['data25'] = $this->get_var('data25');
            $data['data26'] = $this->get_var('data26');
            $data['data27'] = $this->get_var('data27');
            $data['data28'] = $this->get_var('data28');
            $data['data29'] = $this->get_var('data29');
            $data['data30'] = $this->get_var('data30');
            $data['data31'] = $this->get_var('data31');
            $data['data32'] = $this->get_var('data32');
            $data['data33'] = $this->get_var('data33');
            $data['data34'] = $this->get_var('data34');
            $data['data35'] = $this->get_var('data35');
            $data['data36'] = $this->get_var('data36');
            $data['data37'] = $this->get_var('data37');
            $data['data38'] = $this->get_var('data38');
            $data['data39'] = $this->get_var('data39');
            $data['data40'] = $this->get_var('data40');
            $data['data41'] = $this->get_var('data41');
            $data['data42'] = $this->get_var('data42');

            $data_post = serialize($data);
            
            $data['data'] = $data_post;
            $data['tanggal'] = $this->get_var('tanggal');
            $data['regpid'] = $this->get_var('regpid');
            $data['shift']   = $this->get_var('shift');

            if ($miid) {
                $data['modify_id'] = $this->S['userdata']->pid;
                $data['modify_time'] = 'NOW()';

                $sql = "SELECT * FROM mutu_infeksi WHERE miid = ".$miid;
                $rs = $base->dbQuery($sql);
                $newsql = $base->db->GetUpdateSQL($rs, $data);
                $ok = $base->dbQuery($newsql);

            }else{
                $data['create_id'] = $this->S['userdata']->pid;
                $data['create_time'] = 'NOW()';

                $sql = "SELECT * FROM mutu_infeksi WHERE 1=2";
                $rs  = $base->dbQuery($sql);
                $newsql = $base->db->GetInsertSQL($rs, $data);
                $ok = $base->dbQuery($newsql);
            }


        }

       
        if($mod == 'ranap_pengkajian_mutu' && $from == 'head'){
            die("<script>window.location.replace('?mod=ranap_pengkajian_mutu&cmd=lap_infeksi_add_laporan&regpid=".$this->get_var('regpid')."&pid=".$this->get_var('pid')."&from=head&".MYSID."');</script>");
        }else if($mod == 'ranap_pengkajian_mutu'){
            die("<script>window.location.replace('?mod=ranap_pengkajian_mutu&cmd=lap_infeksi_add_laporan&regpid=".$this->get_var('regpid')."&pid=".$this->get_var('pid')."&".MYSID."');</script>");
        }else if ($from == 'head') {
            die("<script>window.location.replace('?mod=mutu&cmd=lap_infeksi_add_laporan&miid=".$miid."&regpid=".$this->get_var('regpid')."&".MYSID."');</script>");
        }else if($mod == 'igd_pengkajian_mutu'){
            die("<script>window.location.replace('?mod=igd_pengkajian_mutu&cmd=lap_infeksi_add_laporan&regpid=".$this->get_var('regpid')."&pid=".$this->get_var('pid')."&".MYSID."');</script>");
        }
        else{
            die("<script>window.location.replace('?mod=mutu&cmd=lap_infeksi&".MYSID."');</script>");    
        }
 
    }


    function sub_lap_infeksi_history($base)
    {
        $is_print = $this->get_var('is_print');
        if ($is_print) {
            $tpl = $base->_get_tpl('lap_infeksi_history_print.html');    
        }else{
            $tpl = $base->_get_tpl('lap_infeksi_history.html');
        }
        
        $regpid = $this->get_var('regpid');
        $rs = $base->dbQuery("SELECT * FROM mutu_infeksi WHERE regpid = ".$regpid." ORDER BY tanggal");
        $rs2 = $base->dbQuery("SELECT * FROM mutu_infeksi_header WHERE regpid = ".$regpid);

        $data2 = unserialize($rs2->fields['data']);

        $pasien = $base->dbQuery("SELECT a.name_real,a.pid,a.date_birth,age(a.date_birth) as umur,(CASE WHEN b.is_inpatient is false 
                                        THEN (SELECT name_short FROM department WHERE did = b.current_dept_nr) 
                                        ELSE (SELECT z.class_name || ' - ' || y.room_prefix
                                                FROM hotel_bed x,hotel_room y,hotel_class z
                                                WHERE x.hbid = b.current_bed_nr AND x.hrid = y.hrid AND y.hcid = z.hcid) END) as dept,b.regpid,b.no_reg
                                    FROM person a,regpatient b
                                    WHERE a.pid = b.pid AND b.regpid = ".$regpid);

        $this->_infors($base, $tpl);
        $tpl->assign(array(
            'regpid' => $regpid,
            'nama'  => $pasien->fields['name_real'],
            'norm'  => $pasien->fields['pid'],
            'tgl'   => date('d-m-Y',strtotime($pasien->fields['date_birth'])),
            'ruang' => $pasien->fields['dept'].' / '.$pasien->fields['no_reg'],

            'data1' => $data2['data1'],
            'data2' => $data2['data2'],
            'data3_1' => $data2['data3'] == '1' ? 'checked="" disabled=""' : 'disabled',
            'data3_2' => $data2['data3'] == '2' ? 'checked="" disabled=""' : 'disabled',
            'data4' => $data2['data4'] == 't' ? 'checked="" disabled=""' : 'disabled',
            'data5' => $data2['data5'] == 't' ? 'checked="" disabled=""' : 'disabled',
            'data6' => $data2['data6'] == 't' ? 'checked="" disabled=""' : 'disabled',
            'data7' => $data2['data7'] == 't' ? 'checked="" disabled=""' : 'disabled',
            'data8_1' => $data2['data8'] == '1' ? 'checked="" disabled=""' : 'disabled',
            'data8_2' => $data2['data8'] == '2' ? 'checked="" disabled=""' : 'disabled',
            'data9_1' => $data2['data9'] == '1' ? 'checked="" disabled=""' : 'disabled',
            'data9_2' => $data2['data9'] == '2' ? 'checked="" disabled=""' : 'disabled',
            'data10' => $data2['data10'],
            'data11' => $data2['data11'],
            'data12' => $data2['data12'] == 't' ? 'checked="" disabled=""' : 'disabled',
            'data13' => $data2['data13'] == 't' ? 'checked="" disabled=""' : 'disabled',
            'data14' => $data2['data14'] == 't' ? 'checked="" disabled=""' : 'disabled',
            'data15_1' => $data2['data15'] == '1' ? 'checked="" disabled=""' : 'disabled',
            'data15_2' => $data2['data15'] == '2' ? 'checked="" disabled=""' : 'disabled',
            'data16' => $data2['data16'] == 't' ? 'checked="" disabled=""' : 'disabled',
            'data17' => $data2['data17'] == 't' ? 'checked="" disabled=""' : 'disabled',
            'data18' => $data2['data18'] == 't' ? 'checked="" disabled=""' : 'disabled',
            'data19' => $data2['data19'] == 't' ? 'checked="" disabled=""' : 'disabled',
            'data20' => $data2['data20'],
            'data21_1' => $data2['data21'] == '1' ? 'checked="" disabled=""' : 'disabled',
            'data21_2' => $data2['data21'] == '2' ? 'checked="" disabled=""' : 'disabled',

        ));

        $dp = New Dateparse;
        $tpl->defineDynamicBlock('row');

        if ($rs->EOF)
        $tpl->assign('row' , '<tr><td colspan="48" align="center">Data Tidak Ditemukan</td></tr>');

        $no = 1;
        while (!$rs->EOF) {
            $data = unserialize($rs->fields['data']);

            $tpl->assignDynamic('row', array(
                'no' => $no++,
                'miid' => $rs->fields['miid'],
                'regpid' => $rs->fields['regpid'],
                'tanggal' => $rs->fields['tanggal'] == '' ? date('d-m-Y') : date('d-m-Y',strtotime($rs->fields['tanggal'])),
                'VUSER' => ($rs->fields['create_id'] != '') ? $base->dbgetone("SELECT get_name(".$rs->fields['create_id'].")") : '',

                
                'data22' => $data['data22'] == 't' ? 'checked="" disabled=""' : 'disabled',
                'data23' => $data['data23'] == 't' ? 'checked="" disabled=""' : 'disabled',
                'data24' => $data['data24'] == 't' ? 'checked="" disabled=""' : 'disabled',
                'data25' => $data['data25'] == 't' ? 'checked="" disabled=""' : 'disabled',
                'data26' => $data['data26'] == 't' ? 'checked="" disabled=""' : 'disabled',
                'data27' => $data['data27'] == 't' ? 'checked="" disabled=""' : 'disabled',
                'data28' => $data['data28'] == 't' ? 'checked="" disabled=""' : 'disabled',
                'data29' => $data['data29'] == 't' ? 'checked="" disabled=""' : 'disabled',
                'data30' => $data['data30'] == 't' ? 'checked="" disabled=""' : 'disabled',
                'data31' => $data['data31'] == 't' ? 'checked="" disabled=""' : 'disabled',
                'data32' => $data['data32'] == 't' ? 'checked="" disabled=""' : 'disabled',
                'data33' => $data['data33'] == 't' ? 'checked="" disabled=""' : 'disabled',
                'data34' => $data['data34'] == 't' ? 'checked="" disabled=""' : 'disabled',
                'data35' => $data['data35'] == 't' ? 'checked="" disabled=""' : 'disabled',
                'data36' => $data['data36'] == 't' ? 'checked="" disabled=""' : 'disabled',
                'data37' => $data['data37'],
                'data38' => $data['data38'],
                'data39' => $data['data39'],
                'data40' => $data['data40'],
                'data41' => $data['data41'],
                'data42' => $data['data42'],
            ));
            $tpl->parseConcatDynamic('row');
            $rs->movenext();
        }

        $this->tpl = $tpl;
    }

    function sub_lap_infeksi_delete($base)
    {
      $miid = $this->get_var('miid');

      if ($miid != '')
      {
        // echo'<script type="text/javascript">
        //     alert('.$miid.');
        // </script>';


        $sql = "DELETE FROM mutu_infeksi WHERE miid = ".$miid;
        $ok = $base->dbQuery($sql);
      }
      else
      {
        echo'<script type="text/javascript">
          alert("Data not found");
        </script>';
      }              
              
      die('<script type="text/javascript">
        window.location.replace(document.referrer);
      </script>');
    }


    function sub_lap_isk($base)
    {
        $tpl = $base->_get_tpl('lap_isk.html');
        $is_excel = $this->get_var('is_excel');
        if ($is_excel) {
            header('content-type: application/vnd.ms-excel');
            header('Content-Disposition: attachment; filename=lap_pencegahan_infeksi_saluran_kemih.xls');
            $tpl = $base->_get_tpl('lap_isk_xls.html');
            // CSS. dadan 2006-08-31
            $filename   = $base->kcfg['basedir']."/images/style.css";
            $fd         = fopen ($filename, "r");
            $css        = fread ($fd, filesize ($filename));
            fclose ($fd);
            $tpl->assign('STYLE.CSS'    , $css);            
        }

        $norm = $this->get_var('norm');
        $nama = $this->get_var('nama');
        $kelas = $this->get_var('kelas');
        $ruang = $this->get_var('ruang');
        $act = $this->get_var('act');
        $tgl1 = $this->get_var('tgl1',date('d-m-Y'));
        $tgl2 = $this->get_var('tgl2',date('d-m-Y'));


        $dp = New Dateparse;
        $tpl->defineDynamicBlock('row');

        if ($act) {

            $addSQL = '';

            if ($norm) 
                $addSQL .= ' AND b.pid = '.str_replace('-', '', $norm);

            if ($nama) 
                $addSQL .= " AND lower(c.name_real) like lower('%".$nama."%')";

            if ($kelas) 
                $addSQL .= ' AND z.hcid = '.$kelas;

            if ($ruang) 
                $addSQL .= " AND y.room_prefix = '".$ruang."'";

            $rs = $base->dbQuery("SELECT a.*,c.name_real,c.pid,c.date_birth,age(c.date_birth) as umur,(CASE WHEN b.is_inpatient is false 
                                        THEN (SELECT name_short FROM department WHERE did = b.current_dept_nr) 
                                        ELSE  y.room_prefix END) as dept,b.regpid,b.no_reg,z.class_name, us.name_real as user_input, a.create_time
                                FROM mutu_isk a
                                LEFT JOIN regpatient b ON a.regpid = b.regpid
                                LEFT JOIN person c ON b.pid = c.pid
                                LEFT JOIN hotel_bed x ON x.hbid = b.current_bed_nr
                                LEFT JOIN hotel_room y ON x.hrid = y.hrid
                                LEFT JOIN hotel_class z ON y.hcid = z.hcid
                                LEFT JOIN person us ON us.pid = a.create_id
                                WHERE date(a.create_time) BETWEEN '".$tgl1."' AND '".$tgl2."'".$addSQL);
            if ($rs->EOF)
            $tpl->assign('row' , '<tr><td colspan="9" align="center">Data Tidak Ditemukan</td></tr>');

            $no = 1;
            while (!$rs->EOF) {
                $tpl->assignDynamic('row', array(
                    'no' => $no++, 
                    'miid' => $rs->fields['miid'],
                    'regpid' => $rs->fields['regpid'],
                    'nama' => $rs->fields['name_real'],
                    'norm' => $rs->fields['pid'],
                    'noreg' => $rs->fields['no_reg'],
                    'umur' => $rs->fields['umur'],
                    'kelas' => $rs->fields['class_name'],
                    'tgl'   => date('d-m-Y',strtotime($rs->fields['date_birth'])),
                    'ruang' => $rs->fields['dept'],
                    'regpid' => $rs->fields['regpid'],
                    'user_input' => $rs->fields['user_input'],
                    'tanggal_input'   => date('d-m-Y',strtotime($rs->fields['tanggal_input'])),
                ));
                $tpl->parseConcatDynamic('row');
                $rs->movenext();
            }   
        }else{
            $tpl->assign('row' , '<tr><td colspan="9" align="center">Data Tidak Ditemukan</td></tr>');            
        }

        $rs_ruangan = $base->dbQuery("SELECT room_prefix,room_prefix FROM hotel_room GROUP BY room_prefix ORDER BY room_prefix");
        $cbruang = $rs_ruangan->getMenu2('ruang', $ruang, true, false, 0, 'id="ruang"');
        $rs_kelas = $base->dbQuery("SELECT class_name,hcid FROM hotel_class ORDER BY class_name");
        $cbkelas = $rs_kelas->getMenu2('kelas', $kelas, true, false, 0, 'id="kelas"');
        $tpl->assign(array(
            'TITLE'         => $base->getLang("List Pencarian BUNDLES UPAYA PENCEGAHAN INFEKSI SALURAN KEMIH AKIBAT PEMASANGAN KATETER (ISK)"),
            'nama'  => $nama,
            'norm'  => $norm,
            'cbruang'  => $cbruang,
            'cbkelas'  => $cbkelas,
            'MYSID' => SID,
                'TGL'           => $tgl1,
                'TGL2'           => $tgl2,

        ));

        $this->tpl = $tpl; 
    }

    function sub_lap_isk_add($base)
    {
        $tpl = $base->_get_tpl('lap_isk_add.html');

        $norm = $this->get_var('norm');
        $nama = $this->get_var('nama');
        $act = $this->get_var('act');

        $dp = New Dateparse;
        $tpl->defineDynamicBlock('row');

        if ($act) {
            $addSQL = '';

            if ($norm) 
                $addSQL .= ' AND a.pid = '.str_replace('-', '', $norm);

            if ($nama) 
                $addSQL .= " AND lower(a.name_real) like lower('%".$nama."%')";

            $rs = $base->dbQuery("SELECT a.name_real,a.pid,a.date_birth,age(a.date_birth) as umur,(CASE WHEN b.is_inpatient is false 
                                        THEN (SELECT name_short FROM department WHERE did = b.current_dept_nr) 
                                        ELSE (SELECT z.class_name || ' - ' || y.room_prefix
                                                FROM hotel_bed x,hotel_room y,hotel_class z
                                                WHERE x.hbid = b.current_bed_nr AND x.hrid = y.hrid AND y.hcid = z.hcid) END) as dept,b.regpid,b.no_reg
                                    FROM person a,regpatient b
                                    WHERE a.pid = b.pid ".$addSQL);
            if ($rs->EOF)
            $tpl->assign('row' , '<tr><td colspan="7" align="center">Data Tidak Ditemukan</td></tr>');

            $no = 1;
            while (!$rs->EOF) {
                $tpl->assignDynamic('row', array(
                    'no' => $no++, 
                    'nama' => $rs->fields['name_real'],
                    'norm' => $rs->fields['pid'],
                    'noreg' => $rs->fields['no_reg'],
                    'umur' => $rs->fields['umur'],
                    'tgl'   => date('d-m-Y',strtotime($rs->fields['date_birth'])),
                    'ruang' => $rs->fields['dept'],
                    'regpid' => $rs->fields['regpid'],
                ));
                $tpl->parseConcatDynamic('row');
                $rs->movenext();
            }
        }else{
            $tpl->assign('row' , '<tr><td colspan="8" align="center">Data Tidak Ditemukan</td></tr>');
        }



        $tpl->assign(array(
            'TITLE'         => $base->getLang("Cari Pasien"),
            'nama'  => $nama,
            'norm'  => $norm,
            'MYSID' => SID,
        ));

        $this->tpl = $tpl;    
    }

    function sub_lap_isk_add_laporan($base)
    {
        //$base->db->debug=true;
        $tpl = $base->_get_tpl('lap_isk_add_laporan.html');
        $regpid = $this->get_var('regpid');
        $miid = $this->get_var('miid');
        $pid = $this->get_var('pid');
        $tpl->defineDynamicBlock('row');
        $from = $this->get_var('from');
        $allhis = $this->get_var('all', '1');
        $d = new dateparse;
        /*if($this->get_var('mod') == 'ranap_pengkajian_mutu'){
            $miid = $base->dbGetone("SELECT miid FROM mutu_isk WHERE regpid = $regpid");
        }*/


        $pasien = $base->dbQuery("SELECT a.name_real,a.pid,a.date_birth,age(a.date_birth) as umur,(CASE WHEN b.is_inpatient is false 
                                        THEN (SELECT name_short FROM department WHERE did = b.current_dept_nr) 
                                        ELSE (SELECT z.class_name || ' - ' || y.room_prefix
                                                FROM hotel_bed x,hotel_room y,hotel_class z
                                                WHERE x.hbid = b.current_bed_nr AND x.hrid = y.hrid AND y.hcid = z.hcid) END) as dept,b.regpid,b.no_reg
                                    FROM person a,regpatient b
                                    WHERE a.pid = b.pid AND b.regpid = ".$regpid);
        

        if ($miid || $from) {
            $rs = ($miid != '') ? $base->dbQuery("SELECT * FROM mutu_isk WHERE miid = ".$miid) : $base->dbQuery("SELECT * FROM mutu_isk WHERE 1=2 ");
            $rs2 = $base->dbQuery("SELECT * FROM mutu_isk_header WHERE regpid = ".$regpid);
        }else{
            $rs = $base->dbQuery("SELECT * FROM mutu_isk WHERE 1=2 ");
            $rs2 = $base->dbQuery("SELECT * FROM mutu_isk_header WHERE 1=2 ");
        }

        
        if($allhis == '1') {$addsql = "AND date(aa.create_time) = 'now()' "; $addsql2 = " LIMIT 5";}
        $sqlhis = "SELECT date(aa.create_time) as create_time, aa.create_id, a.regpid,c.name_real,c.pid,c.date_birth, aa.miid FROM mutu_isk_header a LEFT JOIN mutu_isk aa ON (aa.regpid = a.regpid)
                JOIN regpatient b ON (a.regpid = b.regpid)
                JOIN person c ON (b.pid = c.pid) WHERE a.regpid = '$regpid' $addsql GROUP BY aa.create_time, a.create_id, a.regpid,c.name_real,c.pid,c.date_birth, aa.miid ORDER BY aa.create_time DESC $addsql2";
        $rshis  = $base->dbQuery($sqlhis);


        if($rshis->EOF)
            $tpl->assign('row','<tr><td colspan="4" align="center">Data Tidak Ditemukan</td></tr>');    
        $no = 1;
        while(!$rshis->EOF){

            $revisi = ' <button type="button" class="btn btn-default" onclick="revisi('.$rshis->fields['mpid'].')">  '.$base->getLang('Revisi').'</button>';

            $tpl->assignDynamic('row',array(
                    'VNO'  => $no++,
                    'VTANGGAL'                      => $rshis->fields['create_time'],
                    'VUSER'                         => ($rshis->fields['create_id'] != '') ? $base->dbGetone("SELECT name_real FROM person WHERE pid = ".$rshis->fields['create_id']) : $this->S['userdata']->real_name,
                    'REVISI'                        => $revisi,
                    'HAPUS'                         => $hapus,
                    'PREVIEW'                       => $preview,
                    'REGPID'                        => $rshis->fields['regpid'],
                    'PID'                       => $rshis->fields['pid'],
              ));
            $tpl->parseConcatDynamic('row');
            $rshis->moveNext();
        }
        $data = unserialize($rs->fields['data']);
        $data2 = unserialize($rs2->fields['data']);

        $fields = [
            'data21','data22','data23','data24','data25','data26',
            'data27','data28','data29','data30','data31'
        ];

        $data3 = [];
        foreach ($fields as $f) {
            $data3[$f] = $rs->fields[$f] ? unserialize($rs->fields[$f]) : '';
        }

        // ================= SHIFT =================
        $shift = '';
        if ($rs && isset($rs->fields['shift'])) {
            $shift = trim($rs->fields['shift']);
        }

        $tpl->assign(array(
            'nama'  => $pasien->fields['name_real'],
            'norm'  => $pasien->fields['pid'],
            'tgl'   => date('d-m-Y',strtotime($pasien->fields['date_birth'])),
            'ruang' => $pasien->fields['dept'].' / '.$pasien->fields['no_reg'],

            'regpid' => $regpid,
            'miid' => $miid,
            'mihid' => $rs2->fields['mihid'],
            'pid' => $pid,
            'mod'       => $this->get_var('mod'),
            'SHIFT_PAGI'  => ($shift === 'Pagi')  ? 'selected' : '',
            'SHIFT_SIANG' => ($shift === 'Siang') ? 'selected' : '',
            'SHIFT_MALAM' => ($shift === 'Malam') ? 'selected' : '',

            'data1_1' => $data2['data1'] == '1' ? 'checked' : '',
            'data1_2' => $data2['data1'] == '2' ? 'checked' : '',
            'data2' => $data2['data2'] == 't' ? 'checked' : '',
            'data3' => $data2['data3'] == 't' ? 'checked' : '',
            'data4' => $data2['data4'] == 't' ? 'checked' : '',
            'data5' => $data2['data5'] == 't' ? 'checked' : '',
            'data6' => $data2['data6'] == 't' ? 'checked' : '',
            'data7' => $data2['data7'] == 't' ? 'checked' : '',
            'data8_1' => $data2['data8'] == '1' ? 'checked' : '',
            'data8_2' => $data2['data8'] == '2' ? 'checked' : '',
            'data9' => $data2['data9'],
            'data10' => $data2['data10'],
            'data11' => $data2['data11'],
            'data12_1' => $data2['data12'] == '1' ? 'checked' : '',
            'data12_2' => $data2['data12'] == '2' ? 'checked' : '',
            'data13_1' => $data2['data13'] == '1' ? 'checked' : '',
            'data13_2' => $data2['data13'] == '2' ? 'checked' : '',
            'data14' => $data2['data14'],
            'data15' => $data2['data15'],
            'data16' => $data2['data16'],

            'data17' => $data['data17'] == 't' ? 'checked' : '',
            'data18' => $data['data18'] == 't' ? 'checked' : '',
            'data19' => $data['data19'] == 't' ? 'checked' : '',
            'data20' => $data['data20'] == 't' ? 'checked' : '',
            'data21' => $data['data21'] == 't' ? 'checked' : '',
            'data22' => $data['data22'] == 't' ? 'checked' : '',
            'data23' => $data['data23'] == 't' ? 'checked' : '',
            'data24' => $data['data24'] == 't' ? 'checked' : '',
            'data25' => $data['data25'] == 't' ? 'checked' : '',
            'data26' => $data['data26'] == 't' ? 'checked' : '',
            'data27' => $data['data27'] == 't' ? 'checked' : '',
            'data28' => $data['data28'] == 't' ? 'checked' : '',
            'data29' => $data['data29'] == 't' ? 'checked' : '',
            'data30' => $data['data30'] == 't' ? 'checked' : '',
            'data31' => $data['data31'] == 't' ? 'checked' : '',
            'data32' => $data['data32'] == 't' ? 'checked' : '',
            'data33' => $data['data33'] == 't' ? 'checked' : '',
            'data34' => $data['data34'] == 't' ? 'checked' : '',
            'data35' => $data['data35'] == 't' ? 'checked' : '',
            'data36' => $data['data36'] == 't' ? 'checked' : '',
            'data37' => $data['data37'] == 't' ? 'checked' : '',
            'data38' => $data['data38'] == 't' ? 'checked' : '',
            'data39' => $data['data39'] == 't' ? 'checked' : '',
            'data40' => $data['data40'] == 't' ? 'checked' : '',
            'data41' => $data['data41'] == 't' ? 'checked' : '',
            'data42' => $data['data42'] == 't' ? 'checked' : '',
            'data43' => $data['data43'] == 't' ? 'checked' : '',
            'data44' => $data['data44'] == 't' ? 'checked' : '',
            'data45' => $data['data45'] == 't' ? 'checked' : '',
            'data46' => $data['data46'] == 't' ? 'checked' : '',
            'data47' => $data['data47'] == 't' ? 'checked' : '',
            'data48' => $data['data48'] == 't' ? 'checked' : '',
            'data49' => $data['data49'] == 't' ? 'checked' : '',
            'data50' => $data['data50'],
            'data51' => $data['data51'],
            'data52' => $data['data52'],
            'data53' => $data['data53'],
            'data54' => $data['data54'],
            'data55' => $data['data55'],


            'tanggal' => $rs->fields['tanggal'] == '' ? date('d-m-Y') : date('d-m-Y',strtotime($rs->fields['tanggal'])),
            'MYSID' => SID,
            'VALLHIS'   => $allhis,
            'VDESKRIPSIHIS'   => ($allhis == '1') ? 'Lihat semua history' : 'History hari ini saja',
        ));   
        
        $assign = [];
        foreach ($fields as $f) {
            $val = isset($data[$f]) ? $data[$f] : '';
            
            $assign[$f.'_ya']    = ($val === 't') ? 'checked' : '';
            $assign[$f.'_tidak'] = ($val === 'f') ? 'checked' : '';
        }
        $tpl->assign($assign);

        $this->tpl = $tpl;
    }

    function sub_act_lap_isk_add_laporan($base)
    {
        $miid = $this->get_var('miid');
        $mihid = $this->get_var('mihid');
        $from = $this->get_var('from');
        $mod = $this->get_var('mod');
        $pid = $this->get_var('pid');
        $regpid = $this->get_var('regpid');


        /*if($mod == 'ranap_pengkajian_mutu'){
            $miid = $base->dbGetone("SELECT miid FROM mutu_isk WHERE regpid=".$regpid);
            $mihid = $base->dbGetone("SELECT mihid FROM mutu_isk_header WHERE regpid=".$regpid);
        } */   

        if ($from == 'head') {
            $data['data1'] = $this->get_var('data1');
            $data['data2'] = $this->get_var('data2');
            $data['data3'] = $this->get_var('data3');
            $data['data4'] = $this->get_var('data4');
            $data['data5'] = $this->get_var('data5');
            $data['data6'] = $this->get_var('data6');
            $data['data7'] = $this->get_var('data7');
            $data['data8'] = $this->get_var('data8');
            $data['data9'] = $this->get_var('data9');
            $data['data10'] = $this->get_var('data10');
            $data['data11'] = $this->get_var('data11');
            $data['data12'] = $this->get_var('data12');
            $data['data13'] = $this->get_var('data13');
            $data['data14'] = $this->get_var('data14');
            $data['data15'] = $this->get_var('data15');
            $data['data16'] = $this->get_var('data16');

            $data_post = serialize($data);
            $data['data'] = $data_post;
            $data['tanggal'] = $this->get_var('tanggal');
            $data['regpid'] = $this->get_var('regpid');

            if ($mihid) {
                $data['modify_id'] = $this->S['userdata']->pid;
                $data['modify_time'] = 'NOW()';

                $sql = "SELECT * FROM mutu_isk_header WHERE mihid = ".$mihid;
                $rs = $base->dbQuery($sql);
                $newsql = $base->db->GetUpdateSQL($rs, $data);
                $ok = $base->dbQuery($newsql);

            }else{
                $data['create_id'] = $this->S['userdata']->pid;
                $data['create_time'] = 'NOW()';

                $sql = "SELECT * FROM mutu_isk_header WHERE 1=2";
                $rs  = $base->dbQuery($sql);
                $newsql = $base->db->GetInsertSQL($rs, $data);
                $ok = $base->dbQuery($newsql);
            }
        }else{

            $cek_header = $base->dbGetone("SELECT mihid FROM mutu_isk_header WHERE regpid = ".$this->get_var('regpid'));
            if (!$cek_header) {
                $data2['data1'] = $this->get_var('data1');
                $data2['data2'] = $this->get_var('data2');
                $data2['data3'] = $this->get_var('data3');
                $data2['data4'] = $this->get_var('data4');
                $data2['data5'] = $this->get_var('data5');
                $data2['data6'] = $this->get_var('data6');
                $data2['data7'] = $this->get_var('data7');
                $data2['data8'] = $this->get_var('data8');
                $data2['data9'] = $this->get_var('data9');
                $data2['data10'] = $this->get_var('data10');
                $data2['data11'] = $this->get_var('data11');
                $data2['data12'] = $this->get_var('data12');
                $data2['data13'] = $this->get_var('data13');
                $data2['data14'] = $this->get_var('data14');
                $data2['data15'] = $this->get_var('data15');
                $data2['data16'] = $this->get_var('data16');

                $data_post2 = serialize($data2);
                $data2['data'] = $data_post2;
                $data2['tanggal'] = $this->get_var('tanggal');
                $data2['regpid'] = $this->get_var('regpid');
                $data2['create_id'] = $this->S['userdata']->pid;
                $data2['create_time'] = 'NOW()';

                $sql = "SELECT * FROM mutu_isk_header WHERE 1=2";
                $rs  = $base->dbQuery($sql);
                $newsql = $base->db->GetInsertSQL($rs, $data2);
                $ok = $base->dbQuery($newsql);
            }
            $data['data17'] = $this->get_var('data17');
            $data['data18'] = $this->get_var('data18');
            $data['data19'] = $this->get_var('data19');
            $data['data20'] = $this->get_var('data20');
            $data['data21'] = $this->get_var('data21'); 
            $data['data22'] = $this->get_var('data22');
            $data['data23'] = $this->get_var('data23');
            $data['data24'] = $this->get_var('data24');
            $data['data25'] = $this->get_var('data25');
            $data['data26'] = $this->get_var('data26');
            $data['data27'] = $this->get_var('data27');
            $data['data28'] = $this->get_var('data28');
            $data['data29'] = $this->get_var('data29');
            $data['data30'] = $this->get_var('data30');
            $data['data31'] = $this->get_var('data31');
            $data['data32'] = $this->get_var('data32');
            $data['data33'] = $this->get_var('data33');
            $data['data34'] = $this->get_var('data34');
            $data['data35'] = $this->get_var('data35');
            $data['data36'] = $this->get_var('data36');
            $data['data37'] = $this->get_var('data37');
            $data['data38'] = $this->get_var('data38');
            $data['data39'] = $this->get_var('data39');
            $data['data40'] = $this->get_var('data40');
            $data['data41'] = $this->get_var('data41');
            $data['data42'] = $this->get_var('data42');
            $data['data43'] = $this->get_var('data43');
            $data['data44'] = $this->get_var('data44');
            $data['data45'] = $this->get_var('data45');
            $data['data46'] = $this->get_var('data46');
            $data['data47'] = $this->get_var('data47');
            $data['data48'] = $this->get_var('data48');
            $data['data49'] = $this->get_var('data49');
            $data['data50'] = $this->get_var('data50');
            $data['data51'] = $this->get_var('data51');
            $data['data52'] = $this->get_var('data52');
            $data['data53'] = $this->get_var('data53');
            $data['data54'] = $this->get_var('data54');
            $data['data55'] = $this->get_var('data55');

            $data_post = serialize($data);
            
            $data['data'] = $data_post;
            $data['tanggal'] = $this->get_var('tanggal');
            $data['regpid'] = $this->get_var('regpid');
            $data['shift'] = $this->get_var('shift');

            if ($miid) {
                $data['modify_id'] = $this->S['userdata']->pid;
                $data['modify_time'] = 'NOW()';

                $sql = "SELECT * FROM mutu_isk WHERE miid = ".$miid;
                $rs = $base->dbQuery($sql);
                $newsql = $base->db->GetUpdateSQL($rs, $data);
                $ok = $base->dbQuery($newsql);

            }else{
                $data['create_id'] = $this->S['userdata']->pid;
                $data['create_time'] = 'NOW()';

                $sql = "SELECT * FROM mutu_isk WHERE 1=2";
                $rs  = $base->dbQuery($sql);
                $newsql = $base->db->GetInsertSQL($rs, $data);
                $ok = $base->dbQuery($newsql);
            }


        }

       
        if($mod == 'ranap_pengkajian_mutu' && $from == 'head'){
            die("<script>window.location.replace('?mod=ranap_pengkajian_mutu&cmd=lap_isk_add_laporan&regpid=".$this->get_var('regpid')."&pid=".$this->get_var('pid')."&from=head&".MYSID."');</script>");
        }elseif($mod == 'ranap_pengkajian_mutu'){
            die("<script>window.location.replace('?mod=ranap_pengkajian_mutu&cmd=lap_isk_add_laporan&regpid=".$this->get_var('regpid')."&pid=".$this->get_var('pid')."&".MYSID."');</script>");
        }elseif ($from == 'head') {
            die("<script>window.location.replace('?mod=mutu&cmd=lap_isk_add_laporan&miid=".$miid."&regpid=".$this->get_var('regpid')."&".MYSID."');</script>");
        }elseif($mod == 'igd_pengkajian_mutu'){
            die("<script>window.location.replace('?mod=igd_pengkajian_mutu&cmd=lap_isk_add_laporan&regpid=".$this->get_var('regpid')."&pid=".$this->get_var('pid')."&".MYSID."');</script>");
        }
        else {
            die("<script>window.location.replace('?mod=mutu&cmd=lap_isk&".MYSID."');</script>");    
        } 
    }

    function sub_lap_isk_history($base)
    {
        $is_print = $this->get_var('is_print');
        if ($is_print) {
            $tpl = $base->_get_tpl('lap_isk_history_print.html');    
        }else{
            $tpl = $base->_get_tpl('lap_isk_history.html');
        }
        
        $regpid = $this->get_var('regpid');
        $rs = $base->dbQuery("SELECT * FROM mutu_isk WHERE regpid = ".$regpid." ORDER BY tanggal");
        $rs2 = $base->dbQuery("SELECT * FROM mutu_isk_header WHERE regpid = ".$regpid);

        $data2 = unserialize($rs2->fields['data']);

        $pasien = $base->dbQuery("SELECT a.name_real,a.pid,a.date_birth,age(a.date_birth) as umur,(CASE WHEN b.is_inpatient is false 
                                        THEN (SELECT name_short FROM department WHERE did = b.current_dept_nr) 
                                        ELSE (SELECT z.class_name || ' - ' || y.room_prefix
                                                FROM hotel_bed x,hotel_room y,hotel_class z
                                                WHERE x.hbid = b.current_bed_nr AND x.hrid = y.hrid AND y.hcid = z.hcid) END) as dept,b.regpid,b.no_reg
                                    FROM person a,regpatient b
                                    WHERE a.pid = b.pid AND b.regpid = ".$regpid);

        $this->_infors($base, $tpl);
        $tpl->assign(array(
            'regpid' => $regpid,
            'nama'  => $pasien->fields['name_real'],
            'norm'  => $pasien->fields['pid'],
            'tgl'   => date('d-m-Y',strtotime($pasien->fields['date_birth'])),
            'ruang' => $pasien->fields['dept'].' / '.$pasien->fields['no_reg'],

            'data1_1' => $data2['data1'] == '1' ? 'checked="" disabled=""' : 'disabled',
            'data1_2' => $data2['data1'] == '2' ? 'checked="" disabled=""' : 'disabled',
            'data2' => $data2['data2'] == 't' ? 'checked="" disabled=""' : 'disabled',
            'data3' => $data2['data3'] == 't' ? 'checked="" disabled=""' : 'disabled',
            'data4' => $data2['data4'] == 't' ? 'checked="" disabled=""' : 'disabled',
            'data5' => $data2['data5'] == 't' ? 'checked="" disabled=""' : 'disabled',
            'data6' => $data2['data6'] == 't' ? 'checked="" disabled=""' : 'disabled',
            'data7' => $data2['data7'] == 't' ? 'checked="" disabled=""' : 'disabled',
            'data8_1' => $data2['data8'] == '1' ? 'checked="" disabled=""' : 'disabled',
            'data8_2' => $data2['data8'] == '2' ? 'checked="" disabled=""' : 'disabled',
            'data9' => $data2['data9'],
            'data10' => $data2['data10'],
            'data11' => $data2['data11'],
            'data12_1' => $data2['data12'] == '1' ? 'checked="" disabled=""' : 'disabled',
            'data12_2' => $data2['data12'] == '2' ? 'checked="" disabled=""' : 'disabled',
            'data13_1' => $data2['data13'] == '1' ? 'checked="" disabled=""' : 'disabled',
            'data13_2' => $data2['data13'] == '2' ? 'checked="" disabled=""' : 'disabled',
            'data14' => $data2['data14'],
            'data15' => $data2['data15'],
            'data16' => $data2['data16'],

        ));

        $dp = New Dateparse;
        $tpl->defineDynamicBlock('row');

        if ($rs->EOF)
        $tpl->assign('row' , '<tr><td colspan="48" align="center">Data Tidak Ditemukan</td></tr>');

        $no = 1;
        while (!$rs->EOF) {
            $data = unserialize($rs->fields['data']);

            $tpl->assignDynamic('row', array(
                'no' => $no++,
                'miid' => $rs->fields['miid'],
                'regpid' => $rs->fields['regpid'],
                'tanggal' => $rs->fields['tanggal'] == '' ? date('d-m-Y') : date('d-m-Y',strtotime($rs->fields['tanggal'])),
                
                'VUSER' => ($rs->fields['create_id'] != '') ? $base->dbgetone("SELECT get_name(".$rs->fields['create_id'].")") : '',
                'data17' => $data['data17'] == 't' ? 'checked="" disabled=""' : 'disabled',
                'data18' => $data['data18'] == 't' ? 'checked="" disabled=""' : 'disabled',
                'data19' => $data['data19'] == 't' ? 'checked="" disabled=""' : 'disabled',
                'data20' => $data['data20'] == 't' ? 'checked="" disabled=""' : 'disabled',
                'data21' => $data['data21'] == 't' ? 'checked="" disabled=""' : 'disabled',
                'data22' => $data['data22'] == 't' ? 'checked="" disabled=""' : 'disabled',
                'data23' => $data['data23'] == 't' ? 'checked="" disabled=""' : 'disabled',
                'data24' => $data['data24'] == 't' ? 'checked="" disabled=""' : 'disabled',
                'data25' => $data['data25'] == 't' ? 'checked="" disabled=""' : 'disabled',
                'data26' => $data['data26'] == 't' ? 'checked="" disabled=""' : 'disabled',
                'data27' => $data['data27'] == 't' ? 'checked="" disabled=""' : 'disabled',
                'data28' => $data['data28'] == 't' ? 'checked="" disabled=""' : 'disabled',
                'data29' => $data['data29'] == 't' ? 'checked="" disabled=""' : 'disabled',
                'data30' => $data['data30'] == 't' ? 'checked="" disabled=""' : 'disabled',
                'data31' => $data['data31'] == 't' ? 'checked="" disabled=""' : 'disabled',
                'data32' => $data['data32'] == 't' ? 'checked="" disabled=""' : 'disabled',
                'data33' => $data['data33'] == 't' ? 'checked="" disabled=""' : 'disabled',
                'data34' => $data['data34'] == 't' ? 'checked="" disabled=""' : 'disabled',
                'data35' => $data['data35'] == 't' ? 'checked="" disabled=""' : 'disabled',
                'data36' => $data['data36'] == 't' ? 'checked="" disabled=""' : 'disabled',
                'data37' => $data['data37'] == 't' ? 'checked="" disabled=""' : 'disabled',
                'data38' => $data['data38'] == 't' ? 'checked="" disabled=""' : 'disabled',
                'data39' => $data['data39'] == 't' ? 'checked="" disabled=""' : 'disabled',
                'data40' => $data['data40'] == 't' ? 'checked="" disabled=""' : 'disabled',
                'data41' => $data['data41'] == 't' ? 'checked="" disabled=""' : 'disabled',
                'data42' => $data['data42'] == 't' ? 'checked="" disabled=""' : 'disabled',
                'data43' => $data['data43'] == 't' ? 'checked="" disabled=""' : 'disabled',
                'data44' => $data['data44'] == 't' ? 'checked="" disabled=""' : 'disabled',
                'data45' => $data['data45'] == 't' ? 'checked="" disabled=""' : 'disabled',
                'data46' => $data['data46'] == 't' ? 'checked="" disabled=""' : 'disabled',
                'data47' => $data['data47'] == 't' ? 'checked="" disabled=""' : 'disabled',
                'data48' => $data['data48'] == 't' ? 'checked="" disabled=""' : 'disabled',
                'data49' => $data['data49'] == 't' ? 'checked="" disabled=""' : 'disabled',
                'data50' => $data['data50'],
                'data51' => $data['data51'],
                'data52' => $data['data52'],
                'data53' => $data['data53'],
                'data54' => $data['data54'],
                'data55' => $data['data55'],
            ));
            $tpl->parseConcatDynamic('row');
            $rs->movenext();
        }

        $this->tpl = $tpl;
    }

    function sub_lap_isk_delete($base)
    {
        $miid = $this->get_var('miid');

        if ($miid != '')
        {
            // echo'<script type="text/javascript">
            //     alert('.$miid.');
            // </script>';

            $sql = "DELETE FROM mutu_isk WHERE miid = ".$miid;
            $ok = $base->dbQuery($sql);
        }
        else
        {
          echo'<script type="text/javascript">
              alert("Data not found");
          </script>';
        }

        die('<script type="text/javascript">
           window.location.replace(document.referrer);
        </script>');
    }

    function sub_lap_cuci_tangan($base)
    {
        $is_excel = $this->get_var('is_excel');
        if ($is_excel) {
            header('content-type: application/vnd.ms-excel');
            header('Content-Disposition: attachment; filename=lap_cuci_tangan.xls');
            $tpl = $base->_get_tpl('lap_cuci_tangan_xls.html');
            // CSS. dadan 2006-08-31
            $filename   = $base->kcfg['basedir']."/images/style.css";
            $fd         = fopen ($filename, "r");
            $css        = fread ($fd, filesize ($filename));
            fclose ($fd);
            $tpl->assign('STYLE.CSS'    , $css);            
        }
        $tgl1 = $this->get_var('tgl1' , date('d-m-Y'));
        $tgl2 = $this->get_var('tgl2' , date('d-m-Y'));
        $unit = $this->get_var('unit');
        $addsql = '';
        if($unit){
          $addsql= " AND unit ='".$unit."' ";
        }
        
        $dp = New Dateparse;

        $mctid = $this->get_var('mctid');
        $is_print = $this->get_var('is_print');
        if ($is_print) {
            $tpl = $base->_get_tpl('lap_cuci_tangan_print.html');
            $rs = $base->dbQuery("SELECT * FROM mutu_cuci_tangan WHERE mctid IN ($mctid) $addsql  ORDER BY create_time");
            $no = 1;
            $isi = '';
            while (!$rs->EOF) {
                $data = unserialize($rs->fields['data']);
                

                // if (($no % 2) == 1 || $no == 1) {
                if(($no-1)%4==0){
                    $isi .='<tr style="page-break-after:always;">';
                    $isi .= '<td width="50%" style="border:1px solid;">
                                <table width="100%">
                                    <tr>
                                        <td style="border:1px solid;" class="label" width="20%">Unit</td>
                                        <td style="border:1px solid;" width="30%">'.$rs->fields['unit'].'</td>
                                        <td style="border:1px solid;" class="label" width="20%">Bulan</td>
                                        <td style="border:1px solid;" width="30%">'.$data['data1'].'</td>
                                    </tr>
                                </table>
                                <table width="100%" style="border:1px solid;"> 
                                    <tr>
                                        <td style="border:1px solid;" class="label" width="20%">PROF</td>
                                        <td style="border:1px solid;" width="30%">'.$rs->fields['profesi'].'</td>
                                        <td style="border:1px solid;" class="label" width="20%">NAMA</td>
                                        <td style="border:1px solid;" width="30%">'.$data['data2'].'</td>
                                    </tr>
                                    <tr>
                                        <td colspan="4">
                                            <table width="100%">
                                                <tr>
                                                    <td style="border:1px solid;" class="label" width="5%" align="center">OPP</td>
                                                    <td style="border:1px solid;" class="label" width="47%" align="center">Indikasi (salah satu)</td>
                                                    <td style="border:1px solid;" class="label" width="47%" align="center">6 Langkah</td>
                                                </tr>
                                                <tr>
                                                    <td style="border:1px solid;" rowspan="3" align="center" class="label">1</td>
                                                    <td style="border:1px solid;">
                                                        <input type="radio" name="data3" value="1" '.($data['data3'] == 1 ? 'checked' : '').'>SEBLM kontak pasien <br>
                                                        <input type="radio" name="data3" value="2" '.($data['data3'] == 2 ? 'checked' : '').'>SEBLM aseptic <br>
                                                        <input type="radio" name="data3" value="3" '.($data['data3'] == 3 ? 'checked' : '').'>SESDH kontak cairan pasien <br>
                                                        <input type="radio" name="data3" value="4" '.($data['data3'] == 4 ? 'checked' : '').'>SESDH kontak pasien <br>
                                                        <input type="radio" name="data3" value="5" '.($data['data3'] == 5 ? 'checked' : '').'>SESDH kontak lingkungan
                                                    </td>
                                                    <td style="border:1px solid;" rowspan="3">
                                                        <input type="checkbox" name="data4" value="t" '.($data['data4'] == 't' ? 'checked' : '').'> Gosok untuk ratakan ditelapak tangan <br>
                                                        <input type="checkbox" name="data5" value="t" '.($data['data5'] == 't' ? 'checked' : '').'> Gosok punggung tangan <br>
                                                        <input type="checkbox" name="data6" value="t" '.($data['data6'] == 't' ? 'checked' : '').'> Gosok sela jari dan telapak tangan <br>
                                                        <input type="checkbox" name="data7" value="t" '.($data['data7'] == 't' ? 'checked' : '').'> Gosok buku jari dalam kuncian <br>
                                                        <input type="checkbox" name="data8" value="t" '.($data['data8'] == 't' ? 'checked' : '').'> Gosok ibu jari <br>
                                                        <input type="checkbox" name="data9" value="t" '.($data['data9'] == 't' ? 'checked' : '').'> Gosok ujung-ujung jari dan garis telapak tangan
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td style="border:1px solid;" class="label" align="center">HR ACTION</td>
                                                </tr>
                                                <tr>
                                                    <td style="border:1px solid;">
                                                        <input type="checkbox" name="data10" value="t" '.($data['data10'] == 't' ? 'checked' : '') .'> HR <br>
                                                        <input type="checkbox" name="data11" value="t" '.($data['data11'] == 't' ? 'checked' : '') .'> HW <br>
                                                        <input type="checkbox" name="data12" value="t" '.($data['data12'] == 't' ? 'checked' : '') .'> Pakai aksesoris tangan <br>
                                                        <input type="checkbox" name="data13" value="t" '.($data['data13'] == 't' ? 'checked' : '') .'> Terlewat
                                                    </td>
                                                </tr>
                                            </table>
                                        </td>
                                    </tr>
                                </table>
                             </td>'; 
                }elseif($no%2==1 || $no==1) {
                    $isi .="<tr>";
                    $isi .= '<td width="50%" style="border:1px solid;">
                                <table width="100%">
                                    <tr>
                                        <td style="border:1px solid;" class="label" width="20%">Unit</td>
                                        <td style="border:1px solid;" width="30%">'.$rs->fields['unit'].'</td>
                                        <td style="border:1px solid;" class="label" width="20%">Bulan</td>
                                        <td style="border:1px solid;" width="30%">'.$data['data1'].'</td>
                                    </tr>
                                </table>
                                <table width="100%" style="border:1px solid;"> 
                                    <tr>
                                        <td style="border:1px solid;" class="label" width="20%">PROF</td>
                                        <td style="border:1px solid;" width="30%">'.$rs->fields['profesi'].'</td>
                                        <td style="border:1px solid;" class="label" width="20%">NAMA</td>
                                        <td style="border:1px solid;" width="30%">'.$data['data2'].'</td>
                                    </tr>
                                    <tr>
                                        <td colspan="4">
                                            <table width="100%">
                                                <tr>
                                                    <td style="border:1px solid;" class="label" width="5%" align="center">OPP</td>
                                                    <td style="border:1px solid;" class="label" width="47%" align="center">Indikasi (salah satu)</td>
                                                    <td style="border:1px solid;" class="label" width="47%" align="center">6 Langkah</td>
                                                </tr>
                                                <tr>
                                                    <td style="border:1px solid;" rowspan="3" align="center" class="label">1</td>
                                                    <td style="border:1px solid;">
                                                        <input type="radio" name="data3" value="1" '.($data['data3'] == 1 ? 'checked' : '').'>SEBLM kontak pasien <br>
                                                        <input type="radio" name="data3" value="2" '.($data['data3'] == 2 ? 'checked' : '').'>SEBLM aseptic <br>
                                                        <input type="radio" name="data3" value="3" '.($data['data3'] == 3 ? 'checked' : '').'>SESDH kontak cairan pasien <br>
                                                        <input type="radio" name="data3" value="4" '.($data['data3'] == 4 ? 'checked' : '').'>SESDH kontak pasien <br>
                                                        <input type="radio" name="data3" value="5" '.($data['data3'] == 5 ? 'checked' : '').'>SESDH kontak lingkungan
                                                    </td>
                                                    <td style="border:1px solid;" rowspan="3">
                                                        <input type="checkbox" name="data4" value="t" '.($data['data4'] == 't' ? 'checked' : '').'> Gosok untuk ratakan ditelapak tangan <br>
                                                        <input type="checkbox" name="data5" value="t" '.($data['data5'] == 't' ? 'checked' : '').'> Gosok punggung tangan <br>
                                                        <input type="checkbox" name="data6" value="t" '.($data['data6'] == 't' ? 'checked' : '').'> Gosok sela jari dan telapak tangan <br>
                                                        <input type="checkbox" name="data7" value="t" '.($data['data7'] == 't' ? 'checked' : '').'> Gosok buku jari dalam kuncian <br>
                                                        <input type="checkbox" name="data8" value="t" '.($data['data8'] == 't' ? 'checked' : '').'> Gosok ibu jari <br>
                                                        <input type="checkbox" name="data9" value="t" '.($data['data9'] == 't' ? 'checked' : '').'> Gosok ujung-ujung jari dan garis telapak tangan
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td style="border:1px solid;" class="label" align="center">HR ACTION</td>
                                                </tr>
                                                <tr>
                                                    <td style="border:1px solid;">
                                                        <input type="checkbox" name="data10" value="t" '.($data['data10'] == 't' ? 'checked' : '') .'> HR <br>
                                                        <input type="checkbox" name="data11" value="t" '.($data['data11'] == 't' ? 'checked' : '') .'> HW <br>
                                                        <input type="checkbox" name="data12" value="t" '.($data['data12'] == 't' ? 'checked' : '') .'> Pakai aksesoris tangan <br>
                                                        <input type="checkbox" name="data13" value="t" '.($data['data13'] == 't' ? 'checked' : '') .'> Terlewat
                                                    </td>
                                                </tr>
                                            </table>
                                        </td>
                                    </tr>
                                </table>
                             </td>'; 
                }else{
                    $isi .= '<td width="50%" style="border:1px solid;">
                                <table width="100%">
                                    <tr>
                                        <td style="border:1px solid;" class="label" width="20%">Unit</td>
                                        <td style="border:1px solid;" width="30%">'.$rs->fields['unit'].'</td>
                                        <td style="border:1px solid;" class="label" width="20%">Bulan</td>
                                        <td style="border:1px solid;" width="30%">'.$data['data1'].'</td>
                                    </tr>
                                </table>
                                <table width="100%" style="border:1px solid;"> 
                                    <tr>
                                        <td style="border:1px solid;" class="label" width="20%">PROF</td>
                                        <td style="border:1px solid;" width="30%">'.$rs->fields['profesi'].'</td>
                                        <td style="border:1px solid;" class="label" width="20%">NAMA</td>
                                        <td style="border:1px solid;" width="30%">'.$data['data2'].'</td>
                                    </tr>
                                    <tr>
                                        <td colspan="4">
                                            <table width="100%">
                                                <tr>
                                                    <td style="border:1px solid;" class="label" width="5%" align="center">OPP</td>
                                                    <td style="border:1px solid;" class="label" width="47%" align="center">Indikasi (salah satu)</td>
                                                    <td style="border:1px solid;" class="label" width="47%" align="center">6 Langkah</td>
                                                </tr>
                                                <tr>
                                                    <td style="border:1px solid;" rowspan="3" align="center" class="label">1</td>
                                                    <td style="border:1px solid;">
                                                        <input type="radio" name="data3_'.$rs->fields['mctid'].'" value="1" '.($data['data3'] == 1 ? 'checked' : '').'>SEBLM kontak pasien <br>
                                                        <input type="radio" name="data3_'.$rs->fields['mctid'].'" value="2" '.($data['data3'] == 2 ? 'checked' : '').'>SEBLM aseptic <br>
                                                        <input type="radio" name="data3_'.$rs->fields['mctid'].'" value="3" '.($data['data3'] == 3 ? 'checked' : '').'>SESDH kontak cairan pasien <br>
                                                        <input type="radio" name="data3_'.$rs->fields['mctid'].'" value="4" '.($data['data3'] == 4 ? 'checked' : '').'>SESDH kontak pasien <br>
                                                        <input type="radio" name="data3_'.$rs->fields['mctid'].'" value="5" '.($data['data3'] == 5 ? 'checked' : '').'>SESDH kontak lingkungan
                                                    </td>
                                                    <td style="border:1px solid;" rowspan="3">
                                                        <input type="checkbox" name="data4" value="t" '.($data['data4'] == 't' ? 'checked' : '').'> Gosok untuk ratakan ditelapak tangan <br>
                                                        <input type="checkbox" name="data5" value="t" '.($data['data5'] == 't' ? 'checked' : '').'> Gosok punggung tangan <br>
                                                        <input type="checkbox" name="data6" value="t" '.($data['data6'] == 't' ? 'checked' : '').'> Gosok sela jari dan telapak tangan <br>
                                                        <input type="checkbox" name="data7" value="t" '.($data['data7'] == 't' ? 'checked' : '').'> Gosok buku jari dalam kuncian <br>
                                                        <input type="checkbox" name="data8" value="t" '.($data['data8'] == 't' ? 'checked' : '').'> Gosok ibu jari <br>
                                                        <input type="checkbox" name="data9" value="t" '.($data['data9'] == 't' ? 'checked' : '').'> Gosok ujung-ujung jari dan garis telapak tangan
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td style="border:1px solid;" class="label" align="center">HR ACTION</td>
                                                </tr>
                                                <tr>
                                                    <td style="border:1px solid;">
                                                        <input type="checkbox" name="data10" value="t" '.($data['data10'] == 't' ? 'checked' : '') .'> HR <br>
                                                        <input type="checkbox" name="data11" value="t" '.($data['data11'] == 't' ? 'checked' : '') .'> HW <br>
                                                        <input type="checkbox" name="data12" value="t" '.($data['data12'] == 't' ? 'checked' : '') .'> Pakai aksesoris tangan <br>
                                                        <input type="checkbox" name="data13" value="t" '.($data['data13'] == 't' ? 'checked' : '') .'> Terlewat
                                                    </td>
                                                </tr>
                                            </table>
                                        </td>
                                    </tr>
                                </table>
                             </td>';    
                }

                if (($no % 2) == 0) {
                    $isi .= '</tr>';
                }
                $isi = $isi;
                $no++;
                $rs->movenext();
            }
            $tpl->assign(array(
                'isi' => $isi,
            ));
        }else{
            $tpl = $base->_get_tpl('lap_cuci_tangan.html');
            $rs = $base->dbQuery("SELECT * FROM mutu_cuci_tangan WHERE date(create_time) BETWEEN date('".$tgl1."') AND date('".$tgl2."') $addsql ORDER BY create_time");
            $tpl->defineDynamicBlock('row');

            if ($rs->EOF)
                $tpl->assign('row' , '<tr><td colspan="6" align="center">Data Tidak Ditemukan</td></tr>');

            $no = 1;
            while (!$rs->EOF) {
                $data = unserialize($rs->fields['data']);

                $tpl->assignDynamic('row', array(
                    'no' => $no++, 
                    'mctid' => $rs->fields['mctid'],
                    'unit' => $rs->fields['unit'],
                    'profesi' => $rs->fields['profesi'],
                    'nama' => $data['data2'],
                    'tanggal' => date('d F Y',strtotime($rs->fields['create_time'])),
                ));
                $tpl->parseConcatDynamic('row');
                $rs->movenext();
            }
        }
        

        $this->_infors($base, $tpl);
        $rs_ruangan = $base->dbQuery("SELECT x.desc2,x.desc1 FROM ((SELECT room_prefix AS desc2,room_prefix AS desc1 FROM hotel_room GROUP BY room_prefix ORDER BY room_prefix) UNION ALL (SELECT name_short AS desc2,name_short AS desc1 FROM department WHERE is_del is FALSE ORDER BY name_short)) x");
        $cbunit = $rs_ruangan->getMenu2('unit', $unit, true, false, 0, 'id="unit"');


        $tpl->assign(array(
            'VJML'  => $base->dbGetone("SELECT  count(mctid) FROM  mutu_cuci_tangan WHERE date(create_time) BETWEEN date('".$tgl1."') AND date('".$tgl2."')"),
            'TGL'         => $tgl1,
            'isi'         => $isi,
            'TGL2'        => $tgl2,
            'CBUNIT'      => $cbunit,
            'TITLE'         => $base->getLang("Laporan Kepatuhan Cuci Tangan"),
            'MYSID' => SID,
        ));

        $this->tpl = $tpl;   
    }

    function sub_lap_cuci_tangan_add($base)
    {
        $tpl = $base->_get_tpl('lap_cuci_tangan_add.html');

        $mctid = $this->get_var('mctid');

        if ($mctid) {
            $rs = $base->dbQuery("SELECT * FROM mutu_cuci_tangan WHERE mctid = ".$mctid);
        }else{
            $rs = $base->dbQuery("SELECT * FROM mutu_cuci_tangan WHERE 1=2 ");
        }

        $data = unserialize($rs->fields['data']);

        $rs_bulan = $base->dbQuery("SELECT 'Januari','Januari' 
                                    UNION ALL
                                    SELECT 'Februari','Februari'
                                    UNION ALL
                                    SELECT 'Maret','Maret'
                                    UNION ALL
                                    SELECT 'April','April'
                                    UNION ALL
                                    SELECT 'Mei','Mei'
                                    UNION ALL
                                    SELECT 'Juni','Juni'
                                    UNION ALL
                                    SELECT 'Juli','Juli'
                                    UNION ALL
                                    SELECT 'Agustus','Agustus'
                                    UNION ALL
                                    SELECT 'September','September'
                                    UNION ALL
                                    SELECT 'Oktober','Oktober'
                                    UNION ALL
                                    SELECT 'November','November'
                                    UNION ALL
                                    SELECT 'Desember','Desember'");
        $cb_bulan = $rs_bulan->getMenu2('data1',$data['data1'],true,false,0,"class='textbox'");

        $rs_ruangan = $base->dbQuery("SELECT x.desc2,x.desc1 FROM ((SELECT room_prefix AS desc2,room_prefix AS desc1 FROM hotel_room GROUP BY room_prefix ORDER BY room_prefix) UNION ALL (SELECT name_short AS desc2,name_short AS desc1 FROM department WHERE is_del is FALSE ORDER BY name_short)) x");
        $cbunit = $rs_ruangan->getMenu2('unit', $rs->fields['unit'], true, false, 0, 'id="unit"');

        $rs_prof = $base->dbQuery(" SELECT 'Dokter','Dokter' UNION ALL SELECT 'Perawat','Perawat' UNION ALL SELECT 'Petugas Kebersihan','Petugas Kebersihan' UNION ALL SELECT 'Helper','Helper' UNION ALL SELECT 'Penunjang','Penunjang' UNION ALL SELECT 'Mahasiswa','Mahasiswa'");
        $cbprof = $rs_prof->getMenu2('profesi', $rs->fields['profesi'], true, false, 0, 'id="profesi"');

        $tpl->assign(array(
            'mctid' => $mctid,
            'data1' => $cb_bulan,
            'data2' => $data['data2'],
            'data3_1' => $data['data3'] == 1 ? 'checked' : '',
            'data3_2' => $data['data3'] == 2 ? 'checked' : '',
            'data3_3' => $data['data3'] == 3 ? 'checked' : '',
            'data3_4' => $data['data3'] == 4 ? 'checked' : '',
            'data3_5' => $data['data3'] == 5 ? 'checked' : '',
            'data4' => $data['data4'] == t ? 'checked' : '',
            'data5' => $data['data5'] == t ? 'checked' : '',
            'data6' => $data['data6'] == t ? 'checked' : '',
            'data7' => $data['data7'] == t ? 'checked' : '',
            'data8' => $data['data8'] == t ? 'checked' : '',
            'data9' => $data['data9'] == t ? 'checked' : '',
            'data10' => $data['data10'] == t ? 'checked' : '',
            'data11' => $data['data11'] == t ? 'checked' : '',
            'data12' => $data['data12'] == t ? 'checked' : '',
            'data13' => $data['data13'] == t ? 'checked' : '',
            'CBUNIT'    => $cbunit,
            'CBPROF'    => $cbprof,
            'MYSID' => SID,
        ));

        $this->tpl = $tpl;   
    }

    function sub_act_lap_cuci_tangan($base)
    {
        $mctid = $this->get_var('mctid');
        $unit = $this->get_var('unit');
        $profesi = $this->get_var('profesi');
        $data['data1'] = $this->get_var('data1');
        $data['data2'] = $this->get_var('data2');
        $data['data3'] = $this->get_var('data3');
        $data['data4'] = $this->get_var('data4');
        $data['data5'] = $this->get_var('data5');
        $data['data6'] = $this->get_var('data6');
        $data['data7'] = $this->get_var('data7');
        $data['data8'] = $this->get_var('data8');
        $data['data9'] = $this->get_var('data9');
        $data['data10'] = $this->get_var('data10');
        $data['data11'] = $this->get_var('data11');
        $data['data12'] = $this->get_var('data12');
        $data['data13'] = $this->get_var('data13');

        $data_post = serialize($data);
        $data['data'] = $data_post;
        $data['unit'] = $unit;
        $data['profesi'] = $profesi;
        if ($mctid) {
            $data['modify_id'] = $this->S['userdata']->pid;
            $data['modify_time'] = 'NOW()';

            $sql = "SELECT * FROM mutu_cuci_tangan WHERE mctid = ".$mctid;
            $rs = $base->dbQuery($sql);
            $newsql = $base->db->GetUpdateSQL($rs, $data);
            $ok = $base->dbQuery($newsql);

        }else{
            $data['create_id'] = $this->S['userdata']->pid;
            $data['create_time'] = 'NOW()';

            $sql = "SELECT * FROM mutu_cuci_tangan WHERE 1=2";
            $rs  = $base->dbQuery($sql);
            $newsql = $base->db->GetInsertSQL($rs, $data);
            $ok = $base->dbQuery($newsql);
        }

        die("<script>window.location.replace('?mod=mutu&cmd=lap_cuci_tangan&".MYSID."');</script>");
    }

    function sub_act_delete_cuci_tangan($base)
    {
        //$base->db->debug=true;
        $mctid = $this->get_var('mctid');
       
            $sql = "delete FROM mutu_cuci_tangan WHERE mctid = ".$mctid;
            $rs = $base->db->Execute($sql);
          
        die("<script>window.location.replace('?mod=mutu&cmd=lap_cuci_tangan&".MYSID."');</script>");
    }



    function sub_list_grading($base)
    {
        $key = $this->get_var('key_name');
        $tpl = $base->_get_tpl('list_grading.html');
        $tpl->defineDynamicBlock('row');
        if ($key) $add_sql = " WHERE upper(keterangan) LIKE upper('%".$key."%')";
        $rs = $base->dbQuery("SELECT * FROM grading_risiko_kejadian".$add_sql." ORDER BY grkid");
        if($rs->EOF)
        {
            $tpl->assign('row','<tr><td align="left" colspan="3">Tidak ada data</td></tr>');
        }else{
            $no = 1;
            while(!$rs->EOF)
            {
                $tpl->assignDynamic('row',array(
                    'VNO'       => $no,
                    'VNAMA'     => $rs->fields['keterangan'],
                    'grkid'      => $rs->fields['grkid'],
                    'del'      => $rs->fields['is_del']=='t'?'#ffa4a4':'',
                ));
                $no++;
                $tpl->parseConcatDynamic('row');
                $rs->movenext();
            }
        }

        $tpl->assign(array(
             'VKEY' => $key,
        ));

        $this->tpl = $tpl;
    }

    function sub_list_grading_add($base)
    {
        $tpl = $base->_get_tpl('list_grading_add.html');
        $grkid = $this->get_var('grkid');
        $act = $this->get_var('act');
        $aksi = $this->get_var('aksi');
        $nama = $this->get_var('nama');
        $is_del = $this->get_var('is_del','t');
        if ($grkid) {
            $rs = $base->dbQuery("SELECT * FROM grading_risiko_kejadian WHERE grkid = ".$grkid);

            $tpl->assign(array(
                 'nama' => $rs->fields['keterangan'],
            ));
        }else{
            $tpl->assign(array(
                 'nama' => '',
            ));
        }

        if ($aksi) {
            if ($act==1) {
                $insert = $base->dbQuery("INSERT INTO grading_risiko_kejadian (keterangan) VALUES ('".$nama."')");
                die("<script language='javascript'>window.alert('Data Berhasil ditambahin');window.opener.location.reload();window.close(); </script>");
            }elseif ($act==2) {
                $update = $base->dbQuery("UPDATE grading_risiko_kejadian SET keterangan = '".$nama."' WHERE grkid = ".$grkid);
                die("<script language='javascript'>window.alert('Data Berhasil Dirubah');window.opener.location.reload();window.close(); </script>");
            }elseif ($act==3) {
                $update = $base->dbQuery("UPDATE grading_risiko_kejadian SET is_del = 't' WHERE grkid = ".$grkid);
                die("<script language='javascript'>window.alert('Data Berhasil Dihapus');window.opener.location.reload();window.close(); </script>");
            }else{
                
            }   
        }
        

        $tpl->assign(array(
             'act' => $act,
             'grkid' => $grkid,
        ));


        $this->tpl = $tpl;
    }

    function sub_list_kontributor($base)
    {
        $key = $this->get_var('key_name');
        $tpl = $base->_get_tpl('list_kontributor.html');
        $tpl->defineDynamicBlock('row');
        if ($key) $add_sql = " WHERE upper(keterangan) LIKE upper('%".$key."%')";
        $rs = $base->dbQuery("SELECT * FROM list_kontributor".$add_sql." ORDER BY lkid");
        if($rs->EOF)
        {
            $tpl->assign('row','<tr><td align="left" colspan="3">Tidak ada data</td></tr>');
        }else{
            $no = 1;
            while(!$rs->EOF)
            {
                $tpl->assignDynamic('row',array(
                    'VNO'       => $no,
                    'VNAMA'     => $rs->fields['keterangan'],
                    'lkid'      => $rs->fields['lkid'],
                    'del'      => $rs->fields['is_del']=='t'?'#ffa4a4':'',
                ));
                $no++;
                $tpl->parseConcatDynamic('row');
                $rs->movenext();
            }
        }

        $tpl->assign(array(
             'VKEY' => $key,
        ));

        $this->tpl = $tpl;
    }

    function sub_list_kontributor_add($base)
    {
        $tpl = $base->_get_tpl('list_kontributor_add.html');
        $lkid = $this->get_var('lkid');
        $act = $this->get_var('act');
        $aksi = $this->get_var('aksi');
        $nama = $this->get_var('nama');
        $is_del = $this->get_var('is_del','t');
        if ($lkid) {
            $rs = $base->dbQuery("SELECT * FROM list_kontributor WHERE lkid = ".$lkid);

            $tpl->assign(array(
                 'nama' => $rs->fields['keterangan'],
            ));
        }else{
            $tpl->assign(array(
                 'nama' => '',
            ));
        }

        if ($aksi) {
            if ($act==1) {
                $insert = $base->dbQuery("INSERT INTO list_kontributor (keterangan) VALUES ('".$nama."')");
                die("<script language='javascript'>window.alert('Data Berhasil Ditambah');window.opener.location.reload();window.close(); </script>");
            }elseif ($act==2) {
                $update = $base->dbQuery("UPDATE list_kontributor SET keterangan = '".$nama."' WHERE lkid = ".$lkid);
                die("<script language='javascript'>window.alert('Data Berhasil Dirubah');window.opener.location.reload();window.close(); </script>");
            }elseif ($act==3) {
                $update = $base->dbQuery("UPDATE list_kontributor SET is_del = 't' WHERE lkid = ".$lkid);
                die("<script language='javascript'>window.alert('Data Berhasil Dihapus');window.opener.location.reload();window.close(); </script>");
            }else{
                
            }   
        }
        

        $tpl->assign(array(
             'act' => $act,
             'lkid' => $lkid,
        ));


        $this->tpl = $tpl;
    }

    function sub_list_kontributor_sub1($base)
    {
        $key = $this->get_var('key_name');
        $lkid = $this->get_var('lkid');
        $tpl = $base->_get_tpl('list_kontributor_sub1.html');
        $tpl->defineDynamicBlock('row');
        if ($key) $add_sql = " AND upper(keterangan) LIKE upper('%".$key."%')";
        $rs = $base->dbQuery("SELECT * FROM list_kontributor_sub1 WHERE lkid = ".$lkid." ".$add_sql." ORDER BY lksid");
        if($rs->EOF)
        {
            $tpl->assign('row','<tr><td align="left" colspan="3">Tidak ada data</td></tr>');
        }else{
            $no = 1;
            while(!$rs->EOF)
            {
                $tpl->assignDynamic('row',array(
                    'VNO'       => $no,
                    'VNAMA'     => $rs->fields['keterangan'],
                    'lksid'      => $rs->fields['lksid'],
                    'lkid'      => $lkid,
                    'del'      => $rs->fields['is_del']=='t'?'#ffa4a4':'',
                ));
                $no++;
                $tpl->parseConcatDynamic('row');
                $rs->movenext();
            }
        }

        $tpl->assign(array(
             'VKEY' => $key,
             'lkid' => $lkid,
             'keterangan_head' => $base->dbGetone("SELECT keterangan FROM list_kontributor WHERE lkid = ".$lkid),
        ));

        $this->tpl = $tpl;
    }

    function sub_list_kontributor_sub1_add($base)
    {
        $tpl = $base->_get_tpl('list_kontributor_sub1_add.html');
        $lksid = $this->get_var('lksid');
        $lkid = $this->get_var('lkid');
        $act = $this->get_var('act');
        $aksi = $this->get_var('aksi');
        $nama = $this->get_var('nama');
        $is_del = $this->get_var('is_del','t');
        if ($lksid) {
            $rs = $base->dbQuery("SELECT * FROM list_kontributor_sub1 WHERE lksid = ".$lksid);

            $tpl->assign(array(
                 'nama' => $rs->fields['keterangan'],
            ));
        }else{
            $tpl->assign(array(
                 'nama' => '',
            ));
        }

        if ($aksi) {
            if ($act==1) {
                $insert = $base->dbQuery("INSERT INTO list_kontributor_sub1 (keterangan,lkid) VALUES ('".$nama."',".$lkid.")");
                die("<script language='javascript'>window.alert('Data Berhasil Ditambah');window.opener.location.reload();window.close(); </script>");
            }elseif ($act==2) {
                $update = $base->dbQuery("UPDATE list_kontributor_sub1 SET keterangan = '".$nama."' WHERE lksid = ".$lksid);
                die("<script language='javascript'>window.alert('Data Berhasil Dirubah');window.opener.location.reload();window.close(); </script>");
            }elseif ($act==3) {
                $update = $base->dbQuery("UPDATE list_kontributor_sub1 SET is_del = 't' WHERE lksid = ".$lksid);
                die("<script language='javascript'>window.alert('Data Berhasil Dihapus');window.opener.location.reload();window.close(); </script>");
            }else{
                
            }   
        }
        

        $tpl->assign(array(
             'act' => $act,
             'lkid' => $lkid,
             'lksid' => $lksid,
        ));


        $this->tpl = $tpl;
    }

    function sub_list_kontributor_sub2($base)
    {
        //$base->db->debug=true;
        $key = $this->get_var('key_name');
        $lksid = $this->get_var('lksid');
        $lkid = $this->get_var('lkid');
        $tpl = $base->_get_tpl('list_kontributor_sub2.html');
        $tpl->defineDynamicBlock('row');
        if ($key) $add_sql = " AND upper(keterangan) LIKE upper('%".$key."%')";
        $rs = $base->dbQuery("SELECT * FROM list_kontributor_sub2 WHERE lksid = ".$lksid." ".$add_sql." ORDER BY lksdid");
        if($rs->EOF)
        {
            $tpl->assign('row','<tr><td align="left" colspan="3">Tidak ada data</td></tr>');
        }else{
            $no = 1;
            while(!$rs->EOF)
            {
                $tpl->assignDynamic('row',array(
                    'VNO'       => $no,
                    'VNAMA'     => $rs->fields['keterangan'],
                    'lksdid'      => $rs->fields['lksdid'],
                    'lkid'      => $lkid,
                    'lksid'      => $lksid,
                    'del'      => $rs->fields['is_del']=='t'?'#ffa4a4':'',
                ));
                $no++;
                $tpl->parseConcatDynamic('row');
                $rs->movenext();
            }
        }

        $tpl->assign(array(
             'VKEY' => $key,
             'lksid' => $lksid,
             'lkid' => $lkid,
             'keterangan_head' => $base->dbGetone("SELECT keterangan FROM list_kontributor_sub1 WHERE lksid = ".$lksid),
        ));

        $this->tpl = $tpl;
    }

    function sub_list_kontributor_sub2_add($base)
    {
        $tpl = $base->_get_tpl('list_kontributor_sub2_add.html');
        $lksdid = $this->get_var('lksdid');
        $lksid = $this->get_var('lksid');
        $lkid = $this->get_var('lkid');
        $act = $this->get_var('act');
        $aksi = $this->get_var('aksi');
        $nama = $this->get_var('nama');
        $is_del = $this->get_var('is_del','t');
        if ($lksdid) {
            $rs = $base->dbQuery("SELECT * FROM list_kontributor_sub2 WHERE lksdid = ".$lksdid);

            $tpl->assign(array(
                 'nama' => $rs->fields['keterangan'],
            ));
        }else{
            $tpl->assign(array(
                 'nama' => '',
            ));
        }

        if ($aksi) {
            if ($act==1) {
                $insert = $base->dbQuery("INSERT INTO list_kontributor_sub2 (keterangan,lksid,lkid) VALUES ('".$nama."',".$lksid.",".$lkid.")");
                die("<script language='javascript'>window.alert('Data Berhasil Ditambah');window.opener.location.reload();window.close(); </script>");
            }elseif ($act==2) {
                $update = $base->dbQuery("UPDATE list_kontributor_sub2 SET keterangan = '".$nama."' WHERE lksdid = ".$lksdid);
                die("<script language='javascript'>window.alert('Data Berhasil Dirubah');window.opener.location.reload();window.close(); </script>");
            }elseif ($act==3) {
                $update = $base->dbQuery("UPDATE list_kontributor_sub2 SET is_del = 't' WHERE lksdid = ".$lksdid);
                die("<script language='javascript'>window.alert('Data Berhasil Dihapus');window.opener.location.reload();window.close(); </script>");
            }else{
                
            }   
        }
        

        $tpl->assign(array(
             'act' => $act,
             'lkid' => $lkid,
             'lksid' => $lksid,
             'lksdid' => $lksdid,
        ));


        $this->tpl = $tpl;
    }

    function sub_list_cb_jenis_masalah($base)
    {
        $col3 = $this->get_var('col3');
        $sql_subjenis = "SELECT name, jpsid FROM jenis_permasalahan_sub1 where jpid = $col3 ORDER BY jpid ";
        $rs_subjenis = $base->dbQuery($sql_subjenis);
        $data = array();
        foreach ($rs_subjenis as $k => $v) {
            $data[$k]['id'] = $rs_subjenis->fields['jpsid'];
            $data[$k]['name'] = $rs_subjenis->fields['name'];
        }
        // $this->myprint_r($data);
        die(json_encode($data));
        // return $data;
    }



    function sub_list_cb_kontributor($base)
    {
        $col7 = $this->get_var('col7');
        $sql_subkontributor = "SELECT keterangan, lksid FROM list_kontributor_sub1 where lkid = $col7  ORDER BY lksid ";
        $rs_subkontributor = $base->dbQuery($sql_subkontributor);
        $data = array();
        foreach ($rs_subkontributor as $k => $v) {
            $data[$k]['id'] = $rs_subkontributor->fields['lksid'];
            $data[$k]['name'] = $rs_subkontributor->fields['keterangan'];
        }
        // $this->myprint_r($data);
        die(json_encode($data));
        // return $data;
    }


    function sub_list_cb_kontributor1($base)
    {
        $col8 = $this->get_var('col8');
        $sql_subkontributor = "SELECT keterangan, lksdid FROM list_kontributor_sub2 where lksid = $col8  ORDER BY lksdid ";
        $rs_subkontributor = $base->dbQuery($sql_subkontributor);
        $data = array();
        foreach ($rs_subkontributor as $k => $v) {
            $data[$k]['id'] = $rs_subkontributor->fields['lksdid'];
            $data[$k]['name'] = $rs_subkontributor->fields['keterangan'];
        }
        // $this->myprint_r($data);
        die(json_encode($data));
        // return $data;
    }

    function sub_searchRegistrasi($base)
    {
				// if ($this->S['userdata']->pid == 1) $base->db->debug = true;
        $q   = $this->get_var('q');
        $sql = "SELECT regpid, no_reg, get_name(pid) as patient FROM regpatient WHERE no_reg ~* '{$q}'";
        $rs  = $base->dbQuery($sql);
        while(!$rs->EOF)
        {   
            echo $rs->fields['no_reg']. ' - '. $rs->fields['patient'] .'|'.$rs->fields['regpid']."\n";
            $rs->moveNext();
        }
        
        die();
    }

		function sub_getDataRegistrasi($base) /*{{{*/
		{
			$regpid = $this->get_var("regpid");

			$base->db->setFetchMode(ADODB_FETCH_ASSOC);
			$rs = $base->dbQuery("SELECT a.*, format_rm(a.pid) as norm, COALESCE(b.name_real, a.nama_bebas) as name_real,
					get_age_tera(COALESCE(b.date_birth, a.lahir_bebas)) as umur, 
					(CASE WHEN COALESCE(b.sex, a.sex_bebas) = 'm' THEN 'Laki-laki' ELSE 'Perempuan' END) as sex,
					room_location||' - Kasur '||bed_prefix as room_bed,
					d.name_short as dept, get_name(doctor_id) as doctor_name
        FROM regpatient a
        LEFT JOIN person b ON a.pid = b.pid AND b.pid > 0
        LEFT JOIN vhotel_allbed c ON a.current_bed_nr = c.hbid
        INNER JOIN department d ON a.current_dept_nr = d.did
				WHERE regpid = $regpid");

			header('content-type: application/json');
			echo json_encode(array(
				'success'	=> true,
				'message'	=> 'OK',
				'data'		=> $rs->fields,
			));
			die();
		} /*}}}*/

        function sub_showSelectionData($base) {
            //$base->db->debug=true;
            $tpl = $base->_get_tpl('mutu_selection_popup.html');
            $tpl->defineDynamicBlock('row');
            
            $type = $this->get_var('type');
            $regpid = $this->get_var('regpid');
            $current = $this->get_var('current');
            $currentItems = explode(', ', $current);
            
            // Ambil data dari database berdasarkan type
            $data = array();
            $title = '';
            
            switch ($type) {
                case 'diagnosa':
                    $title = 'Diagnosa';
                    $sql = "SELECT i.kode || ' - ' || i.nama as icd10 
                            FROM patient_icd p 
                            LEFT JOIN icd10 i ON (p.icdid = i.icdid) 
                            WHERE p.regpid = $regpid";
                    $rs = $base->dbQuery($sql);
                    while (!$rs->EOF) {
                        $data[] = $rs->fields['icd10'];
                        $rs->MoveNext();
                    }
                    break;
                    
                case 'diagnosa_freetext':
                    $title = 'Diagnosa Freetext';
                    $sql = "SELECT 
                            REPLACE(
                                REPLACE(
                                REPLACE(
                                    REPLACE(assesment, '[DIAGNOSIS]', ''),
                                '[/DIAGNOSIS]', ''),
                                '[DIAGNOSIS_FREETEXT]', ''),
                            '[/DIAGNOSIS_FREETEXT]', '') AS assesment 
                            FROM kunjungan_dokter 
                            WHERE regpid = $regpid";
                    $rs = $base->dbQuery($sql);
                    while (!$rs->EOF) {
                        $data[] = $rs->fields['assesment'];
                        $rs->MoveNext();
                    }
                    break;
                    
                case 'ket_ab':
                    $title = 'AB';
                    $sql = "SELECT d.nama_barang  || ' - ' || d.signa as nama_barang
                    FROM transaksi t 
                    JOIN transaksi_d d ON (t.kode_trans = d.kode_trans ) 
                    JOIN mst_barang m ON (d.kode_brg = m.kode_brg )
                    WHERE m.kode_benbrg ='M002' AND t.noreg = '$regpid'";
                    $rs = $base->dbQuery($sql);
                    while (!$rs->EOF) {
                        $data[] = $rs->fields['nama_barang'];
                        $rs->MoveNext();
                    }
                    break;

                case 'hasil_kultur':
                    $title = 'Hasil Kultur';
                    $sql = "SELECT b.listcode || ' - ' || b.listname as listname, a.adlid
                            FROM askep_data_list a
                            JOIN askep_list b ON (a.alid = b.alid)
                            WHERE b.listcode = 'UPHK001' AND a.regpid = $regpid";
                    $rs = $base->dbQuery($sql);
                    while (!$rs->EOF) {
                        $data[] = $rs->fields['listname'];
                        $rs->MoveNext();
                    }
                    break;
            }
            
            // Tampilkan data
            if (empty($data)) {
                $tpl->assign('VDATA', 'Data Tidak Ada');
                $tpl->parse('row');
            } else {
                foreach ($data as $item) {
                    $checked = in_array($item, $currentItems) ? 'checked="checked"' : '';
                    $tpl->assignDynamic('row', array(
                        'VDATA' => htmlspecialchars($item),
                        'VCHECKED' => $checked
                    ));
                    $tpl->parseConcatDynamic('row');
                }
            }
            
            $tpl->assign(array(
                'VTITLE' => $title,
                'VTYPE' => $type,
                'VREGPID' => $regpid
            ));
            
            $this->tpl = $tpl;
        }


       function sub_mutu_chart_ppi_sh($base) {
            $tpl = $base->_get_tpl('mutu_chart_ppi_sh.html');

            $year = $this->get_var('y', date('Y'));
            $event_type = $this->get_var('event_type', 'pleb'); 
            $room_id = $this->get_var('room_id', 'ICU');

            $addSQL = '';
            if ($room_id != '') {
                $addSQL = " AND a.room_id = '$room_id'";
            }
            

            $sql = "SELECT 
                        TO_CHAR(a.tanggal, 'MM') as bulan,
                        COUNT(CASE WHEN b.mmpid = 4 THEN 1 END) as ivl,
                        COUNT(CASE WHEN b.mmpid = 11 THEN 1 END) as pleb,
                        COUNT(CASE WHEN b.mmpid = 3 THEN 1 END) as tibar,
                        COUNT(CASE WHEN b.mmpid = 5 THEN 1 END) as cvl,
                        COUNT(CASE WHEN b.mmpid = 8 THEN 1 END) as iadp,
                        COUNT(CASE WHEN b.mmpid = 6 THEN 1 END) as uc,
                        COUNT(CASE WHEN b.mmpid = 9 THEN 1 END) as isk,
                        COUNT(CASE WHEN b.mmpid = 7 THEN 1 END) as vent,
                        COUNT(CASE WHEN b.mmpid = 10 THEN 1 END) as vap,
                        COUNT(CASE WHEN b.mmpid = 12 THEN 1 END) as hap,
                        COUNT(CASE WHEN b.mmpid = 13 THEN 1 END) as dekub,
                        COUNT(CASE WHEN b.mmpid = 14 THEN 1 END) as ido
                    FROM mutu_list_ppi a
                    LEFT JOIN mutu_list_ppi_d b ON (a.mlpid = b.mlpid)
                    WHERE a.type = 3 AND a.is_show IS TRUE AND TO_CHAR(a.tanggal, 'YYYY') = '$year'
                    $addSQL
                    GROUP BY TO_CHAR(a.tanggal, 'MM')
                    ORDER BY bulan";

            $rs = $base->dbQuery($sql);

            $months = ['01','02','03','04','05','06','07','08','09','10','11','12'];
            $month_names = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];

            $chart_data = array_fill_keys($months, 0);

            // === Definisi acuan_satuan_permenkes ===
            $standards_by_event = [
                'pleb'  => 1,
                'iadp'  => 3.5,
                'isk'   => 4.7,
                'vap'   => 5.8,
                'ido'   => 2,
                'hap'   => 1,
                'dekub' => 1
            ];
            
            $permenkes_standards = array_fill_keys(
            $months, 
            isset($standards_by_event[$event_type]) ? $standards_by_event[$event_type] : 1
        );

            // === Simpan total untuk perhitungan quantity ===
            $totals = [];
            foreach ($months as $m) {
                $totals[$m] = [
                    'ivl' => 0, 'pleb' => 0,
                    'tibar' => 0, 'cvl' => 0,
                    'iadp' => 0, 'uc' => 0,
                    'isk' => 0, 'vent' => 0,
                    'vap' => 0, 'hap' => 0,
                    'dekub' => 0, 'ido' => 0
                ];
            }

            while (!$rs->EOF) {
                $bulan = $rs->fields['bulan'];
                foreach ($totals[$bulan] as $key => $val) {
                    $totals[$bulan][$key] = (int)$rs->fields[$key];
                }
                $rs->MoveNext();
            }

            // === Hitung quantity ===
            foreach ($months as $m) {
                $ivl_total   = $totals[$m]['ivl'];
                $pleb_total  = $totals[$m]['pleb'];
                $cvl_total   = $totals[$m]['cvl'];
                $iadp_total  = $totals[$m]['iadp'];
                $uc_total    = $totals[$m]['uc'];
                $isk_total   = $totals[$m]['isk'];
                $vent_total  = $totals[$m]['vent'];
                $vap_total   = $totals[$m]['vap'];
                $op_total    = $totals[$m]['ido']; 
                $hap_total   = $totals[$m]['hap'];
                $dekub_total = $totals[$m]['dekub'];
                $tibar_total = $totals[$m]['tibar'];

                $quantities = [
                    'pleb'  => ($ivl_total   > 0) ? round(($pleb_total / $ivl_total) * 1000, 2) : 0,
                    'iadp'  => ($cvl_total   > 0) ? round(($iadp_total / $cvl_total) * 1000, 2) : 0,
                    'isk'   => ($uc_total    > 0) ? round(($isk_total / $uc_total) * 1000, 2) : 0,
                    'vap'   => ($vent_total  > 0) ? round(($vap_total / $vent_total) * 1000, 2) : 0,
                    'ido'   => ($op_total    > 0) ? round(($op_total / $op_total) * 100, 2) : 0,
                    'hap'   => ($tibar_total > 0) ? round(($hap_total / $tibar_total) * 1000, 2) : 0,
                    'dekub' => ($tibar_total > 0) ? round(($dekub_total / $tibar_total) * 1000, 2) : 0
                ];

                $chart_data[$m] = isset($quantities[$event_type]) ? $quantities[$event_type] : 0;

            }

            // === Label untuk chart ===
            $label_line1 = [];
            $label_line2 = [];
            $label_line3 = [];

            foreach ($months as $i => $month) {
                $label_line1[] = $month_names[$i];
                $label_line2[] = 'Std: ' . $permenkes_standards[$month];
                $label_line3[] = 'Qty: ' . $chart_data[$month];
            }

            $x_labels_js = json_encode($label_line1);
            $extra_labels = json_encode([
                'std' => $label_line2,
                'qty' => $label_line3
            ]);

            $event_data = json_encode(array_values($chart_data));
            $permenkes_js = json_encode(array_values($permenkes_standards));

            // === Pilihan event ===
            $event_options = [
                'pleb'  => 'PLEB',
                'iadp'  => 'IAD',
                'isk'   => 'ISK',
                'vap'   => 'VAP',
                'ido'   => 'IDO',
                'hap'   => 'HAP',
                'dekub' => 'Dekub'
            ];

            $event_select = '<select name="event_type" id="event_type" class="form-control">';
            foreach ($event_options as $value => $label) {
                $selected = ($value == $event_type) ? 'selected' : '';
                $event_select .= "<option value='$value' $selected>$label</option>";
            }
            $event_select .= '</select>';

            $dp = new Dateparse;
            $year_select = '<select name="y" id="y" class="form-control">' . $dp->get_combo_option_year($year, 2016, date('Y')) . '</select>';

            $tpl->assign([
                'TITLE' => 'Grafik Line Surveilans Infeksi',
                'YEAR_SELECT' => $year_select,
                'EVENT_SELECT' => $event_select,
                'CHART_LABELS' => $x_labels_js,
                'CHART_LABELS_EXTRA' => $extra_labels,
                'EVENT_DATA' => $event_data,
                'PERMENKES_DATA' => $permenkes_js,
                'EVENT_LABEL' => $event_options[$event_type],
                'YEAR' => $year,
                'CBROOM' => $this->_get_room_name($base, $room_id, 'combo', 'icu_picu'),
                'VROOM' => $this->_get_room_name($base, $room_id),
                'SID' => MYSID
            ]);

            $this->tpl = $tpl;
        }

        function sub_mutu_chart_ppi_sh_old($base) {
            
            $tpl = $base->_get_tpl('mutu_chart_ppi_sh.html');

            $year = $this->get_var('y', date('Y'));
            $event_type = $this->get_var('event_type', 'ivl');

            $sql = "SELECT 
                        TO_CHAR(a.tanggal, 'MM') as bulan,
                        COUNT(CASE WHEN b.mmpid = 4 THEN 1 END) as ivl,
                        COUNT(CASE WHEN b.mmpid = 11 THEN 1 END) as pleb,
                        COUNT(CASE WHEN b.mmpid = 3 THEN 1 END) as tibar,
                        COUNT(CASE WHEN b.mmpid = 5 THEN 1 END) as cvl,
                        COUNT(CASE WHEN b.mmpid = 8 THEN 1 END) as iadp,
                        COUNT(CASE WHEN b.mmpid = 6 THEN 1 END) as uc,
                        COUNT(CASE WHEN b.mmpid = 9 THEN 1 END) as isk,
                        COUNT(CASE WHEN b.mmpid = 7 THEN 1 END) as vent,
                        COUNT(CASE WHEN b.mmpid = 10 THEN 1 END) as vap,
                        COUNT(CASE WHEN b.mmpid = 12 THEN 1 END) as hap,
                        COUNT(CASE WHEN b.mmpid = 13 THEN 1 END) as dekub
                    FROM mutu_list_ppi a
                    LEFT JOIN mutu_list_ppi_d b ON (a.mlpid = b.mlpid)
                    WHERE a.type = 3 AND a.is_show IS TRUE AND TO_CHAR(a.tanggal, 'YYYY') = '$year'
                    GROUP BY TO_CHAR(a.tanggal, 'MM')
                    ORDER BY bulan";

            $rs = $base->dbQuery($sql);

            $months = ['01', '02', '03', '04', '05', '06', '07', '08', '09', '10', '11', '12'];
            $month_names = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

            $chart_data = array_fill_keys($months, 0);

            // Acuan permenkes
            $sql_config = "SELECT data FROM configs_rs WHERE confname = 'acuan_permenkes_survelans'";
            $rs_config = $base->dbQuery($sql_config);
            $permenkes_standards = array_fill_keys($months, 1);

            if (!$rs_config->EOF) {
                $config_data = $rs_config->fields['data'];
                $standards = explode(',', $config_data);
                if (count($standards) >= 12) {
                    foreach ($months as $i => $month) {
                        $permenkes_standards[$month] = floatval($standards[$i]);
                    }
                }
            }

            while (!$rs->EOF) {
                $bulan = $rs->fields['bulan'];
                $chart_data[$bulan] = (int)$rs->fields[$event_type];
                $rs->MoveNext();
            }

            // Generate multi-line x-axis label
            $label_line1 = [];
            $label_line2 = [];
            $label_line3 = [];

            foreach ($months as $i => $month) {
                $label_line1[] = $month_names[$i];
                $label_line2[] = 'Std: ' . $permenkes_standards[$month];
                $label_line3[] = 'Qty: ' . $chart_data[$month];
            }

            $x_labels_js = json_encode($label_line1);
            $extra_labels = json_encode([
                'std' => $label_line2,
                'qty' => $label_line3
            ]);

            $event_data = json_encode(array_values($chart_data));
            $permenkes_js = json_encode(array_values($permenkes_standards));

            $event_options = [
                'ivl' => 'IVL',
                'pleb' => 'PLEB',
                'tibar' => 'Tirah Baring',
                'cvl' => 'CVL',
                'iadp' => 'IADP',
                'uc' => 'UC',
                'isk' => 'ISK',
                'vent' => 'Ventilator',
                'vap' => 'VAP',
                'hap' => 'HAP',
                'dekub' => 'Dekubitus'
            ];

            $event_select = '<select name="event_type" id="event_type" class="form-control">';
            foreach ($event_options as $value => $label) {
                $selected = ($value == $event_type) ? 'selected' : '';
                $event_select .= "<option value='$value' $selected>$label</option>";
            }
            $event_select .= '</select>';

            $dp = new Dateparse;
            $year_select = '<select name="y" id="y" class="form-control">' . $dp->get_combo_option_year($year, 2016, date('Y')) . '</select>';

            $tpl->assign([
                'TITLE' => 'Grafik Line Surveilans Infeksi',
                'YEAR_SELECT' => $year_select,
                'EVENT_SELECT' => $event_select,
                'CHART_LABELS' => $x_labels_js,
                'CHART_LABELS_EXTRA' => $extra_labels,
                'EVENT_DATA' => $event_data,
                'PERMENKES_DATA' => $permenkes_js,
                'EVENT_LABEL' => $event_options[$event_type],
                'YEAR' => $year,
                'SID' => MYSID
            ]);

            $this->tpl = $tpl;
        }



        function sub_popup_dokumen_kultur($base) {
            $tpl = $base->_get_tpl("popup_dokumen_kultur.html");
            $tpl->defineDynamicBlock('row');

            $regpid = $this->get_var('regpid', '', 'int');

            $sql = "SELECT ad.adlid, TO_CHAR(ad.create_time, 'DD Mon YYYY, HH12:MI AM') as create_time ,a.listname, p.name_real, r.pid, r.no_reg
                    FROM askep_data_list ad 
                    JOIN askep_list a ON (ad.alid = a.alid)
                    JOIN person p ON (p.pid = ad.create_id )
                    JOIN regpatient r ON (ad.regpid = r.regpid)
                    WHERE ad.regpid = {$regpid} AND a.listcode = 'UPHK001'
                    ORDER BY ad.create_time DESC";

            $rs = $base->dbQuery($sql);
            
            while (!$rs->EOF) {
                $tpl->assignDynamic('row', [
                    'TGL_DOKUMEN' => $rs->fields['create_time'],
                    'NAMA_FORM'   => $rs->fields['listname'],
                    'DOKTER'      => $rs->fields['name_real'],
                    'LINK_LIHAT' => "<a href=\"#\" class=\"btn btn-default\"  onclick=\"openFormPopup('?mod=mutu_nh&cmd=printAskepForm&pid=".$rs->fields['pid']."&regnum=".$rs->fields['no_reg']."&regpid={$regpid}&adlid=".$rs->fields['adlid']."'); return false;\">Lihat</a>",

                ]);
                $tpl->parseConcatDynamic('row');
                $rs->MoveNext();
            }

             if ($rs->EOF) {
                $tpl->assignDynamic('row', [
                    'TGL_DOKUMEN' => '-',
                    'NAMA_FORM'   => '<i>Tidak ada dokumen hasil kultur.</i>',
                    'DOKTER'      => '-',
                    'LINK_LIHAT'  => '',
                ]);
                $tpl->parseConcatDynamic('row');
            }


            $tpl->assign([
                'TITLE' => 'List Dokumen Hasil Kultur',
            ]);

            $this->tpl = $tpl;
        }

        function sub_getKulturLisByRegpid($base)
        {
            $regpid = intval($this->get_var('regpid', 0, 'int'));

            $sql = "SELECT b.locid,
                           CASE WHEN l.result_ft != '' THEN l.result_ft ELSE l.test_nm END AS nama_kuman
                    FROM laboratory_order_chem b
                    LEFT JOIN laboratory_bridging_order_chem_detail l ON b.locid::text = l.ono
                    INNER JOIN regpatient c ON b.regpid = c.regpid
                    WHERE c.regpid = $regpid
                      AND b.is_finished = 't'
                      AND l.test_group = 'MIKROBIOLOGI'
                      AND lower(l.test_nm) LIKE '%kuman%'
                      AND COALESCE(NULLIF(l.authorize_dt, ''), NULL) IS NOT NULL
                    ORDER BY b.order_date DESC";

            $rs = $base->dbQuery($sql);

            $locids = array();
            $kumans = array();
            while (!$rs->EOF) {
                $locids[] = $rs->fields['locid'];
                $kumans[]  = $rs->fields['nama_kuman'];
                $rs->MoveNext();
            }

            echo json_encode(array(
                'locid' => implode(',', $locids),
                'kuman' => implode(', ', $kumans),
            ));
            die();
        }

        function sub_popup_kultur_lis($base)
        {
            $tpl = $base->_get_tpl('popup_kultur_lis.html');
            $tpl->defineDynamicBlock('row');

            $regpid = intval($this->get_var('regpid', 0, 'int'));
            $dp = New Dateparse;

            $sql = "SELECT b.locid,
                           b.order_date,
                           CASE WHEN l.result_ft != '' THEN l.result_ft ELSE l.test_nm END AS nama_kuman
                    FROM laboratory_order_chem b
                    LEFT JOIN laboratory_bridging_order_chem_detail l ON b.locid::text = l.ono
                    INNER JOIN regpatient c ON b.regpid = c.regpid
                    WHERE c.regpid = $regpid
                      AND b.is_finished = 't'
                      AND l.test_group = 'MIKROBIOLOGI'
                      AND lower(l.test_nm) LIKE '%kuman%'
                      AND COALESCE(NULLIF(l.authorize_dt, ''), NULL) IS NOT NULL
                    ORDER BY b.order_date DESC";

            $rs = $base->dbQuery($sql);

            $no = 1;
            while (!$rs->EOF) {
                $tpl->assignDynamic('row', array(
                    'NO'    => $no++,
                    'TGL'   => $dp->dbtstamp2stringina(date('Y-m-d', strtotime($rs->fields['order_date']))),
                    'KUMAN' => htmlspecialchars($rs->fields['nama_kuman']),
                    'LOCID' => $rs->fields['locid'],
                ));
                $tpl->parseConcatDynamic('row');
                $rs->MoveNext();
            }

            if ($no == 1) {
                $tpl->assign('row', '<tr><td colspan="4" align="center"><i>Tidak ada hasil kultur dari LIS untuk pasien ini.</i></td></tr>');
            }

            $tpl->assign(array(
                'REGPID' => $regpid,
                'TITLE'  => $base->getLang('Pilih Hasil Kultur'),
                'MYSID'  => SID,
            ));

            $this->tpl = $tpl;
        }

        function sub_printAskepForm ($base) /*{{{*/
      {
        $tpl = $base->_get_tpl('bpjs/printAskepForm.html');
        loadClass('dateparse');
        $dp = New DateParse;
        $adlid = intval($this->get_var('adlid'));
        $sql = "SELECT *, d.name_real AS nama_lengkap
                FROM askep_data_list a, askep_list b, regpatient c, person d
                WHERE b.alid = a.alid AND c.regpid = a.regpid AND d.pid = c.pid AND a.adlid = $adlid";
        $rs = $base->dbQuery($sql);
        $data = json_decode($rs->fields['data_json']);
        $t = $rs->fields['form_data'];
        $judul = $rs->fields['listname'];

        
            $udah = array();
            foreach ($data as $k => $v)
            {
                $udah[$k] = 1;

                if (is_array($v))
                {
                    $s = '';
                    foreach ($v as $kk => $vv)
                    {
                        if ($s != '') $s .= ", ";

                        if(strpos($vv, 'askep_image/') !== FALSE){
                            $vv = '{PATH_ASSETS}'.$vv;
                        }

                        $s .= $vv;
                    }

                    $t = str_replace('{'.strtolower($k).'}', $s, $t);
                    $t = str_replace('{'.strtoupper($k).'}', $s, $t);

                }
                else
                {
                    if(strpos($v, 'askep_image/') !== FALSE){
                        $v = '{PATH_ASSETS}'.$v;
                    }
                    $data_txt = nl2br($v);

                    $t = str_replace('{'.strtolower($k).'}', $data_txt, $t);
                    $t = str_replace('{'.strtoupper($k).'}', $data_txt, $t);
                }
            }
        // myprint_r($data);
        // die();

        //std values
        $sql = "SELECT (CASE WHEN a.pid = 0 THEN a.nama_bebas ELSE b.name_real END) AS name_real,
                    (CASE WHEN a.pid = 0 THEN a.sex_bebas ELSE b.sex END) AS sex, a.no_reg, a.reg_date,
                    AGE(DATE(a.reg_date), DATE(CASE WHEN a.pid = 0 THEN a.lahir_bebas ELSE b.date_birth END)) AS age,
                    (CASE WHEN a.is_inpatient = 'f' THEN 'OP' ELSE 'IP' END) as code_inpatient, c.name_formal,
                    (COALESCE(d.class_name, '') || ' - ' || COALESCE(d.room_prefix, '')) AS class_name,
                    e.name_real AS doctor, f.weight, f.height, f.bmi, b.blood_group, b.photo, format_rm(b.pid) AS norm,
                    b.pid, a.regpid, (CASE WHEN a.pid = 0 THEN a.lahir_bebas ELSE b.date_birth END) AS date_of_birth,
                    a.referrer_dr, a.referrer_internal_dr, a.referrer_name, a.referrer_individu_perujuk, a.referrer_address,
                    a.kode_provider, a.nama_provider, a.alamat_provider, b.birth_place,g.ifirm_name as penjamin
                FROM person b
                LEFT JOIN regpatient a ON b.pid = a.pid
                LEFT JOIN department c ON a.current_dept_nr = c.did
                LEFT JOIN vhotel_allbed d ON a.current_bed_nr = d.hbid
                LEFT JOIN person e ON a.doctor_id = e.pid
                LEFT JOIN general f ON a.regpid = f.regpid
                LEFT JOIN insurance_firm g ON a.ifirm_id = g.ifirm_id
                WHERE a.regpid = ".$rs->fields['regpid'];
        $rs_header = $base->dbQuery($sql);

        $form_data = json_decode($rs->fields['data_json']);

        $data_form = array();
        foreach ($form_data as $k => $v)
        {
            $data_form[$k] = str_replace(array("'", '"'), '', $v);
            $data_form[$k] = str_replace('\\', '/', $data_form[$k]);
        }

        $data_json = json_encode($data_form);

        $tpl->assign('DATA_BODY', $t);

        $sqld = "SELECT a.nama,a.pid FROM list_dokter a";
        $rsd = $base->dbquery($sqld);
        $sqlp = "SELECT nama, pid FROM list_perawat ORDER BY LOWER(nama)";
        $rsp = $base->dbquery($sqlp);
        $sql_rs="select data from configs where confname='company_name_sort'";
        $rs_name=$base->dbGetOne($sql_rs);
        $sql_rs="select data from configs where confname='company_address'";
        $rs_address=$base->dbGetOne($sql_rs);
        $sql_rs="select data from configs where confname='company_phone'";
        $rs_phone=$base->dbGetOne($sql_rs);
        $sql_rs="select data from configs where confname='city'";
        $rs_city=$base->dbGetOne($sql_rs);
        $sql_rs="select data from configs where confname='provinsi'";
        $rs_provinsi=$base->dbGetOne($sql_rs);

        $dataHeaderPatient = array(
            'PID'               => $pid,
            'IS_FINAL'          => $rs->fields['is_final'],
            'REGPID'            => $regpid,
            'MYJSON'            => $data_json,
            'RELPATH'           => $base->kcfg['relpath'] . 'templates/v5',
            'RND'               => rand(999,999999),

            'PATH_ASSETS'               => '',
            'no_rm'                     => $rs_header->fields['norm'],
            'nama_lengkap'               => $rs_header->fields['name_real'],
            'GENDER'                    => $rs_header->fields['sex'] == 'f' ? 'Female' : 'Male',
            'gender'                       => $rs_header->fields['sex'] == 'f' ? 'Perempuan' : 'Laki - Laki',
            'UMUR'                      => str_replace('years', 'Th.', str_replace('mon', 'bln.', str_replace('mons', 'bln.', str_replace('days', 'hr.', $rs_header->fields['age'])))),
            'NOREG'                     => $rs_header->fields['code_inpatient'].'#'.$rs->fields['no_reg'],
            'reg_date'                  => date('d F, Y', strtotime($rs_header->fields['reg_date'])),
            'kelas'               => $rs_header->fields['name_formal'] .' / '. ($rs_header->fields['code_inpatient'] == 'IP' ? ', ' . $rs_header->fields['class_name'] : ''),
            'dokter_pemeriksa'                    => $rs_header->fields['doctor'],
            'weight'                    => $rs_header->fields['weight'] ? $rs_header->fields['weight'] : '-',
            'height'                    => $rs->fields['height'] ? $rs->fields['height'] : '-',
            'bmi'                       => $rs->fields['bmi'] ? $rs->fields['bmi'] : '-',
            'blood_group'               => $rs->fields['blood_group'] ? $rs->fields['blood_group'] : '-',
            // 'photo'                     => _show_person_photo($pid, $regpid, $rs->fields['sex'], $rs->fields['photo']),
            'PLACE_LAHIR'               => $rs_header->fields['birth_place'],
            'tgl_lahir'                 => $dp->dbtstamp2stringina($rs_header->fields['date_of_birth']),
            'referrer_dr'               => $rs->fields['referrer_dr'],
            'referrer_internal_dr'      => $rs->fields['referrer_internal_dr'] < 0 ? $this->_get_doctor_name($base, $rs->fields['referrer_internal_dr']) : '',
            'referrer_name'             => $rs->fields['kode_provider'] ? $rs->fields['kode_provider'] : $rs->fields['referrer_name'],
            'referrer_individu_perujuk' => $rs->fields['kode_provider'] ? $rs->fields['nama_provider'] : $rs->fields['referrer_individu_perujuk'],
            'referrer_address'          => $rs->fields['kode_provider'] ? $rs->fields['alamat_provider'] : $rs->fields['referrer_address'],
            'VNOW'                      => date('d-m-Y'),
            'perusahaan_penjamin'       => $rs_header->fields['penjamin'],
            'judul'                     => $judul,
            'RS_NAME'                 =>    $rs_name,
            'RS_ADDRESS'            =>  $rs_address,
            'RS_CITY'                 =>    $rs_city,
            'RS_PROVINSI'           =>  $rs_provinsi,
            'RS_PHONE'              =>  $rs_phone,
            'RS_FAX'            => $base->dbGetOne("select data from configs where confname='company_fax'"),
            'RS_EMAIL'          => $base->dbGetOne("select data from configs where confname='company_email'"),
            'KODE_ASKEP'    => $rs->fields['listcode'],
            'JUDUL_ASKEP'   => $rs->fields['listname']
        );

        $tpl->assign(array(
            'PID'               => $pid,
            'IS_FINAL'          => $rs->fields['is_final'],
            'REGPID'            => $regpid,
            'MYJSON'            => $data_json,
            'RELPATH'           => $base->kcfg['relpath'] . 'templates/v5',
            'RND'               => rand(999,999999),

            'PATH_ASSETS'               => '',
            'no_rm'                     => $rs_header->fields['norm'],
            'nama_lengkap'               => $rs_header->fields['name_real'],
            'GENDER'                    => $rs_header->fields['sex'] == 'f' ? 'Female' : 'Male',
            'gender'                       => $rs_header->fields['sex'] == 'f' ? 'Perempuan' : 'Laki - Laki',
            'UMUR'                      => str_replace('years', 'Th.', str_replace('mon', 'bln.', str_replace('mons', 'bln.', str_replace('days', 'hr.', $rs_header->fields['age'])))),
            'NOREG'                     => $rs_header->fields['code_inpatient'].'#'.$rs->fields['no_reg'],
            'reg_date'                  => date('d F, Y', strtotime($rs_header->fields['reg_date'])),
            'kelas'               => $rs_header->fields['name_formal'] .' / '. ($rs_header->fields['code_inpatient'] == 'IP' ? ', ' . $rs_header->fields['class_name'] : ''),
            'dokter_pemeriksa'                    => $rs_header->fields['doctor'],
            'weight'                    => $rs_header->fields['weight'] ? $rs_header->fields['weight'] : '-',
            'height'                    => $rs->fields['height'] ? $rs->fields['height'] : '-',
            'bmi'                       => $rs->fields['bmi'] ? $rs->fields['bmi'] : '-',
            'blood_group'               => $rs->fields['blood_group'] ? $rs->fields['blood_group'] : '-',
            // 'photo'                     => _show_person_photo($pid, $regpid, $rs->fields['sex'], $rs->fields['photo']),
            'PLACE_LAHIR'               => $rs_header->fields['birth_place'],
            'tgl_lahir'                 => $dp->dbtstamp2stringina($rs_header->fields['date_of_birth']),
            'referrer_dr'               => $rs->fields['referrer_dr'],
            'referrer_internal_dr'      => $rs->fields['referrer_internal_dr'] < 0 ? $this->_get_doctor_name($base, $rs->fields['referrer_internal_dr']) : '',
            'referrer_name'             => $rs->fields['kode_provider'] ? $rs->fields['kode_provider'] : $rs->fields['referrer_name'],
            'referrer_individu_perujuk' => $rs->fields['kode_provider'] ? $rs->fields['nama_provider'] : $rs->fields['referrer_individu_perujuk'],
            'referrer_address'          => $rs->fields['kode_provider'] ? $rs->fields['alamat_provider'] : $rs->fields['referrer_address'],
            'VNOW'                      => date('d-m-Y'),
            'perusahaan_penjamin'       => $rs_header->fields['penjamin'],
            'judul'                     => $judul,
            'DOCTOR_LIST' => str_replace(array('<select name="def_doc_id" >', '</select>'), array('',''), $rsd->getMenu2('def_doc_id','',true,false,0,'')),
            'NURSE_LIST' => str_replace(array('<select name="def_nurse_id" >', '</select>'), array('',''), $rsp->getMenu2('def_nurse_id','',true,false,0,'')),
            // 'TTD_USER'      => $base->dbGetone("SELECT ttd FROM emp WHERE pid = '{$_SESSION['userdata']->pid}'"),
            // 'NAME_USER'     => $base->dbGetone("SELECT name_real FROM person WHERE pid = '{$_SESSION['userdata']->pid}'")
        ));

        $this->_infors($base, $tpl);

        $this->tpl = $tpl;
      }



}
?>

