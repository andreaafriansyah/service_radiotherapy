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
            $base->getLang('Pasien Luar')          => array('daftar_tunggu_pasien_igd.png','?mod=patient_admit_cssd&cmd=admit_cssd_dev&is_perj=false&pid=0&from=cssd&'.MYSID),
                $base->getLang('Daftar Pesanan')          => array('daftar_tunggu_pasien_igd.png','?mod=cssd&cmd=daftar_cssd&'.MYSID),
        $base->getLang('Daftar Pasien Aktif Rawat Inap')          => array('daftar_tunggu_pasien_igd.png','?mod=cssd_active_inpatient&'.MYSID),
        $base->getLang('Transaksi') => array('setup.png', array(
		$base->getLang('Penerimaan Barang <br>'.$txt_opname) => '?mod=cssd&cmd=list_penerimaan&'.MYSID,
        // $base->getLang('Fabrikasi Barang <br>'.$txt_opname) => '?mod=cssd_fabrikasi&cmd=list_fabrikasi&'.MYSID,
		$base->getLang('Grouping Instrument') => 'index.php?mod=cssd&cmd=list_barang_cssd&is_fabrikasi=t&'.MYSID,
                    $base->getLang('Distribusi CSSD <br>'.$txt_opname) => '?mod=cssd&cmd=list_mutasi&'.MYSID,
                    $base->getLang('Konfirmasi Distribusi CSSD') => '?mod=cssd&cmd=list_konfirmasi_mutasi&'.MYSID,
            $base->getLang('Proses CSSD Unit') => '?mod=cssd&cmd=list_konfirmasi_mutasi_unit&'.MYSID,
            //$base->getLang('Stok Opname') => '?mod=cssd&cmd=stok_opname&'.MYSID,
            $base->getLang('Stok Opname') => array('ap.png', array(
                        $base->getLang('Stok Freeze') => '?mod=cssd&cmd=stok_freeze&' . MYSID,
                        $base->getLang('Proses Stok Opname') => '?mod=cssd&cmd=stok_opname&' . MYSID,                        
                    )),
                )),
                $base->getLang('Laporan') => array('setup.png', array(
                     $base->getLang('Laporan Stok') => array('ap.png', array(
                        $base->getLang('Laporan Stok Rekap') => '?mod=cssd&cmd=laporan_stok_rekap&' . MYSID,
            $base->getLang('Laporan Stok Detail') => '?mod=cssd&cmd=laporan_stok_detail&' . MYSID,
            $base->getLang('Laporan Kartu Stok') => '?mod=cssd&cmd=laporan_kartu_stok&' . MYSID,
        )), 
             // $base->getLang('Laporan Stok Opname') => '?mod=cssd&cmd=laporan_stok_opname&'.MYSID,

                )),
                $base->getLang('Master Data') => array('setup.png', array(
                    $base->getLang('Data Barang') => '?mod=cssd&cmd=list_barang_cssd&'.MYSID,
                    
		    $base->getLang('Data Ruangan') => '?mod=cssd&cmd=list_ruangan&'.MYSID,
		    $base->getLang('Data Alat Steril') => '?mod=cssd&cmd=list_alat&'.MYSID
                )),
                // $base->getLang('Setup') => array('setup.png', array(
                //     $base->getLang('Jenis') => '?mod=cssd&cmd=setup_jenis_cssd&'.MYSID,
                // )),
            );

            $mod = $this->get_var('mod');
            $this->set_topmenu($menus, $tpl);

            $this->tpl =& $tpl;
        } /*}}}*/

        function sub_daftar_cssd($base){

        // $base->db->debug = true;
        $printx = $this->get_var('print');
        
        if($printx==1){
            $tpl = $base->_get_tpl('cssd/daftar_cssd_print.html');
        }else{
            $tpl = $base->_get_tpl('cssd/daftar_cssd.html');
        }
        
        $tpl ->defineDynamicBlock('row');
        $romid=$this->get_var('romid');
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
        //$regpid = $this->get_reg_id($base,$regpid);
        $pid = preg_replace("/\D/","",$rm_pas);
        //end icep
        $nama=$this->get_var('nama');
        $stator=$this->get_var('stator','');
        
        $start = $this->get_var('startdate', date('d-m-Y'));
        $end = $this->get_var('enddate', date('d-m-Y'));
        
        $tgl = explode('-',$start);
        $tgl2 = explode('-',$end);
        
        $startdate = $tgl[2].''.$tgl[1].''.$tgl[0];
        $enddate = $tgl2[2].''.$tgl2[1].''.$tgl2[0];

        $status_bill = $this->get_var('status_bill', 'x');
        $status_order = $this->get_var('status_order', 't');
        
        if($no_reg!='')
            $addsql.= " AND b.no_reg='$no_reg'";
        
        if($pid!='')
            $addsql.= " AND b.pid='$pid'";
            
        if($nama!='')
            $addsql.= " AND (lower(c.name_real) LIKE '%%".strtolower($nama)."%%' OR lower(b.nama_bebas) LIKE '%%".strtolower($nama)."%%')";
           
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

            'TITLE_LIST_ORDER'  =>$base->getLang('Daftar Pesanan'),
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
        
        if($stator == "buka")
        {
            $addsqlfilter = " AND a.is_finished IS NOT TRUE ";
            $addsqlfilter2 = " ";
        }
        if($stator == "tutup")
        {
            $addsqlfilter = " AND a.is_finished IS TRUE AND DATE(a.tgl_order) BETWEEN '".$startdate."' AND '".$enddate."' ";
            $addsqlfilter2 = " AND 1=2 ";
        }
        if($stator == "all")
        {
            $addsqlfilter = " AND DATE(a.tgl_order) BETWEEN '".$startdate."' AND '".$enddate."'  ";
            $addsqlfilter2 = " AND DATE(b.reg_date) BETWEEN '".$startdate."' AND '".$enddate."'  ";
        }

        if ($status_bill != 'x') $addsqlfilter .= " AND COALESCE(d.is_closed, 'f') = '$status_bill'";

        if ($is_inp !='')
        {
            if ($is_inp == 'z')
                $addsqlfilter .= " AND b.current_dept_nr = 18";
            elseif ($is_inp == 't')
                $addsqlfilter .= " AND b.is_inpatient = 't'";
            elseif ($is_inp == 'f')
                $addsqlfilter .= " AND b.is_inpatient = 'f' AND b.current_dept_nr != 18";
        }

        if($status_order=='t'){
            $addsqlfilter .= "AND a.konfirm_id IS NULL";
        }
        else if($status_order=='f'){
            $addsqlfilter .= "AND a.konfirm_id IS NOT NULL";
        }
        else{
            $addsqlfilter .= "";
        }
        
        $sql = "SELECT * FROM (
                            SELECT   --'1' as id_tbl,
                                a.regpid,
                                a.tgl_order AS tgl_order,
                                a.diagnosa AS diagnosa,
                                a.cssdoid AS jmid,
                                b.pid AS pid,
                                b.regpid AS regpid,
                                b.is_inpatient AS is_inpatient,
                                b.nama_bebas AS nama_bebas,
                                b.ifirm_id AS ifirm_id,
                                c.name_real AS name_real,
                                c.sex AS sex,
                                c.name_marga AS name_marga,
                                (SELECT d.name_short FROM department d WHERE TRUE $addsql  AND d.did = b.current_dept_nr) AS deptname,
                                a.is_finished,
                                b.referrer_notes
                                ,b.masker_anak
                                ,b.masker_dewasa
                                --, d.status_bill, d.is_closed
                                , b.no_reg as regnum
                                ,a.consul_ordered as list_order_jangmet
                                ,a.notes,a.konfirm_id,a.tgl_konfirm
                            FROM cssd_order a
                                INNER JOIN regpatient b on (a.regpid=b.regpid AND b.is_perjanjian='f')
                                inner join person c on (b.pid=c.pid AND c.is_dead='f')
                            -- LEFT JOIN (SELECT a.jmid, c.is_closed, (CASE WHEN COALESCE(c.is_closed, 'f') IS TRUE THEN 'Lunas' ELSE 'Belum Lunas' END) AS status_bill
                            --     FROM rehab_medik_tindakan_list a
                            --     LEFT JOIN bill_patient_row b ON a.cssdtid = b.bill_id AND b.bphid = 48
                            --     LEFT JOIN bill_patient c ON b.bpid = c.bpid
                            --     GROUP BY a.jmid, c.is_closed, status_bill) d ON a.jmid = d.jmid
                            WHERE TRUE $addsql
                                    $addsqlfilter AND 
                                    a.status='f'
                                    -- AND a.did=(SELECT c.did FROM department c WHERE c.dept_code='cssd')
                                    AND (
                                        a.did=(SELECT c.did FROM department c WHERE c.dept_code='cssd')
                                        OR
                                        b.is_inpatient IS TRUE
                                    )
                        ) XY 
                        ORDER BY XY.tgl_order DESC";
            
        // if($_SESSION['userdata']->pid==1){
            // $this->myprint_r($sql);
            // die();
        // }
        
        $rs = $base->dbquery($sql);

        if($printx!=1){
            $rss= $base->db->Execute($sql);
            $count_row= $rss->RecordCount();

            $p = new TeraNavbar($base);
            $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
            $l= "";
            $links = $p->getlinks("all","on");

            $link_adds = '&romid='.$romid;
            $link_adds .= '&regpid='.$regpid;
            $link_adds .= '&no_reg='.$no_reg;
            $link_adds .= '&is_inp='.$is_inp;
            $link_adds .= '&pid='.$pid;
            $link_adds .= '&nama='.$nama;
            $link_adds .= '&stator='.$stator;
            $link_adds .= '&startdate='.$start;
            $link_adds .= '&enddate='.$end;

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
            $print = $bgcolor = $vnama_pasien = $tdk_diag2 = $order_treat = $ket_href =  $del_order = '';
            //$id_tbl = $rs->fields['id_tbl'];
            //if($id_tbl=='1'){
            
            $img = '<a href="" onClick="NewWindow(\'?mod=rehab_medik_nomenu&cmd=rehab_medik_finish&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'].'&jmid='.$rs->fields['jmid'].'\',\'kamar\',500,300,\'yes\');return false;"><img src="images/icon/discharge.gif" title="'.$base->getLang('Pasien Selesai Rehab Medik').'" width="16" height="16" border="0" align="absmiddle"></a>';
                
            $img_x = '<img src="images/icon/closed.gif" alt="'.$base->getLang('detail').'" width="18" height="18" border="0" align="absmiddle">';
            if($rs->fields['jmid']==0)
                $ket_href="<a href=?mod=cssd_noheader&cmd=tambah_tindakan&pid=".$rs->fields['pid']."&regpid=".$rs->fields['regpid']."&".MYSID." onclick=\"popFullScreen(this.href);return false;\">".$img_x."</a>";
            else
                $ket_href="<a href=?mod=cssd_noheader&cmd=tambah_tindakan&pid=".$rs->fields['pid']."&jmid=".$rs->fields['jmid']."&regpid=".$rs->fields['regpid']."&".MYSID. " onclick=\"popFullScreen(this.href);return false;\">".$img_x."</a>";   
            // $ket_href="<a href=?mod=view_bill_controller_popup&cmd=tambahan_komponen&pid=".$rs->fields['pid']."&regpid=".$rs->fields['regpid']."&jkid=&from=cssd&".MYSID. " onclick=\"popFullScreen(this.href);return false;\">".$img_x."</a>"; 


            # s : tombol status selesai order
            $img_selesai = '<img src="images/icon/discharge.gif" alt="'.$base->getLang('Selesai Order').'" width="18" height="18" border="0" align="absmiddle">';

            $btn_selesai="<a href=?mod=cssd&cmd=update_status&regpid=".$rs->fields['regpid']."&cssdoid=".$rs->fields['jmid']."&from=cssd&".MYSID. " onclick=\"if(confirm('Yakin Status Order Akan Ditutup?')){popFullScreen(this.href);}return false;\">".$img_selesai."</a>"; 
            # e : tombol status selesai order

            $sql_tindakan = "SELECT description,numcount from bill_patient_row where bphid=52 and regpid=".$rs->fields['regpid'];
            $rs_tindakan = $base->dbQuery($sql_tindakan);

            while(!$rs_tindakan->EOF){
                    $tindakan .= '- '.$rs_tindakan->fields['description'].' ['.floatval($rs_tindakan->fields['numcount']).']<br>';

                    $rs_tindakan->moveNext();
            }
                
            $bgcolor="#EEEEEE";
            $vnama_pasien = (@intval($rs->fields['pid'])==0) ? $rs->fields['nama_bebas'] : $rs->fields['name_real'].' '.$rs->fields['name_marga'];
            $vnama_pasien2 = (@intval($rs->fields['pid'])==0) ? $rs->fields['nama_bebas'] : $rs->fields['name_real'].' '.$rs->fields['name_marga'];
            //$url = "?mod=patient_select&pid=".$rs->fields['pid']."&regpid=".$rs->fields['regpid']."&cmd=view_detail&".MYSID;
            $url  = $base->kcfg['url']."index5.php#m/patient/medical_support/?pid=".$rs->fields['pid']."&regnum=".$rs->fields['regnum']."&regpid=".$rs->fields['regpid']."&mdl=Rehab&back=true&".MYSID;
            $vnama_pasien = "<a href=\"{$url}\" onClick=\"window.top.location.replace(this.href);\">{$vnama_pasien}</a>";

            $jmid = $rs->fields['jmid'];
                
            $sql="SELECT a.cssdtid, a.tgl_tindakan, a.paket_parent_cssdtid, a.diagnosa, b.tdkname, a.jml_tdk_paket
                        FROM cssd_tindakan_list a, poly_tdk_list b
                        WHERE a.ptiid=b.ptiid AND a.regpid=".$rs->fields['regpid']." 
                            AND a.cssdoid = ".$jmid." --AND paket_parent_cssdtid is not null
                        ORDER BY tdkname,jml_tdk_paket";
            //echo "<pre>$sql</pre><br>";
            $rs_diag = $base->dbQuery($sql);            
            $c2 = count($rs_diag->fields);              
                
            $tdk_diag2 = '';
            $order_treat ='';
            $tdk_diag ='';
            if($c2>1){
                while(!$rs_diag->EOF)
                {                               
                    // cek kalo paket, order nya itu tindakan yang keberapa
                    if(($rs_diag->fields['paket_parent_cssdtid']!='')||($rs_diag->fields['paket_parent_cssdtid']!=0))
                    { 
                        $sql_count_paket = "SELECT COUNT(cssdtid) 
                                                                FROM cssd_tindakan_list 
                                                                WHERE paket_parent_cssdtid = ".$rs_diag->fields['paket_parent_cssdtid']."
                                                                    AND paket_parent_cssdtid <> cssdtid
                                                                    AND tgl_tindakan <= '".$rs_diag->fields['tgl_tindakan']."'";
                        $counter_paket = $base->dbgetone($sql_count_paket); 
                    }
                    else
                    { 
                        $counter_paket = '';
                    }
                    
                    $tdk_diag .= '- '.$rs_diag->fields['tdkname'];
                    $tdk_diag .= ($rs_diag->fields['jml_tdk_paket'] > 0) ? '<strong> [Paket='.$rs_diag->fields['jml_tdk_paket'].']</strong>' : '';
                    $tdk_diag .= (($counter_paket < 1)? '' : ' ('.$base->getLang('Tindakan ke ').$counter_paket.')')."<br> ";
                    
                    //if($rs_diag->fields['paket_parent_cssdtid']!='' && $rs_diag->fields['paket_parent_cssdtid'] == $rs_diag->fields['cssdtid'])
                    if($rs_diag->fields['paket_parent_cssdtid']!='')
                    {
                        $sql_count_paket = "SELECT COUNT(cssdtid) 
                                                                FROM cssd_tindakan_list 
                                                                WHERE paket_parent_cssdtid = ".$rs_diag->fields['paket_parent_cssdtid']."
                                                                    AND paket_parent_cssdtid <> cssdtid 
                                                                    AND regpid = ".$rs->fields['regpid']."
                                                                    AND tgl_tindakan >= '".$rs_diag->fields['tgl_tindakan']."'";
                        $counter_per_reg = $base->dbgetone($sql_count_paket);
                                                                                                                                                
                    }
                    
                    //if($rs_diag->fields['paket_parent_cssdtid'] == $rs_diag->fields['cssdtid'] && $rs_diag->fields['paket_parent_cssdtid'] !='' && $counter_per_reg < 1)
                    if($counter_per_reg < 1)
                    //  $tdk_diag .= "- <strong><font color='red'>".$base->getLang("BELUM ADA TINDAKAN")."</font></strong><br>";
                    
                    $diag = $rs_diag->fields['diagnosa'];
                      $rs_diag->moveNext();
                }
                //dipisah antara title tindakan dan detailnya
                //$tdk_diag2 .= $diag ."/ ". $tdk_diag;

                $tdk_diag2 .= $diag;
                $order_treat .= $tdk_diag;
            }
            else
            {
                $sql_nama_tdk ="SELECT b.tdkname 
                                                FROM cssd_tindakan_list a, poly_tdk_list b
                                                WHERE a.ptiid=b.ptiid AND a.regpid=".$rs->fields['regpid']." 
                                                    AND a.cssdoid = ".$jmid." AND paket_parent_cssdtid is null
                                                ORDER BY tdkname,a.jml_tdk_paket";
                $nama_tdk = $base->dbGetOne($sql_nama_tdk);
                $tdk_diag2 = $diag;//$rs_diag->fields['diagnosa']." ". $rs_diag->fields['tdkname'];
                $order_treat = $nama_tdk;
            }
                
            //delete hanya bisa jika order belum dibayar dan belum dikonfirmasi
            $cek_bill = $base->dbGetOne("SELECT count(bpid) 
                                                                    FROM bill_patient_row 
                                                                    WHERE (regpid=".$rs->fields['regpid']." or from_regpid=".$rs->fields['regpid'].")
                                                                        AND bphid=48 
                                                                        AND bill_id IN (
                                                                            SELECT cssdtid from cssd_tindakan_list where cssdoid= ".$rs->fields['jmid']."
                                                                        ) 
                                                                    ");
                                                                    
            $sql_cek_payment = "SELECT count(a.bpid)
                                            FROM bill_patient_row a
                                                INNER JOIN regpatient b ON a.regpid = b.regpid
                                                LEFT JOIN bill_patient c ON a.bpid = c.bpid
                                            WHERE (a.regpid=".$rs->fields['regpid']." or a.from_regpid=".$rs->fields['regpid'].") AND a.bphid=48 
                                                AND a.bill_id IN (
                                                    SELECT cssdtid from cssd_tindakan_list where cssdoid= ".$rs->fields['jmid']."
                                                ) 
                                                AND a.is_billed IS TRUE AND c.is_closed IS TRUE
                                            GROUP BY b.ins_pay_type, b.is_inpatient, a.is_billed, b.regpid, c.is_closed, b.ifirm_id";
            $cek_payment = $base->dbGetOne($sql_cek_payment);
            
            // if($_SESSION['userdata']->pid==1) {
                // $this->myprint_r($cek_payment);
            // }
            
            if ($cek_payment > 0) {
                $status_bayar = 'Lunas';
            /*} else if ($cek_bill>0) {
                $status_bayar = 'Simpan Billing';*/
            } else if ($rs->fields['ifirm_id'] != '') {
                $status_bayar = 'Dijamin';
            } else {
                $status_bayar = 'Belum Lunas';
            }
            
            
            if($cek_bill>0)
            {
                $del_order = '';
            }
            else
            {
                if($rs->fields['is_finished'] == 't')
                {
                    $del_order = '';
                }
                else
                {
                    //$del_order = '<a href="" onClick="if(confirm(\'Yakin order akan dihapus?\')){window.location.replace(\'?mod=rehab_medik_nomenu&cmd=rehab_medik_delete_order&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'].'&jmid='.$rs->fields['jmid'].'\');}return false;"><img src="images/icon/rejected.gif" title="'.$base->getLang('Hapus Order').'" width="16" height="16" border="0" align="absmiddle"></a>';

                    //edit cv 02 dec 14
                    $del_order = '<a href="" onClick="if(confirm(\'Yakin order akan dihapus?\')){otorisasi(\''.$rs->fields['pid'].'_'.$rs->fields['regpid'].'_'.$rs->fields['jmid'].'\');}return false;"><img src="images/icon/rejected.gif" title="'.$base->getLang('Hapus Order').'" width="16" height="16" border="0" align="absmiddle"></a>';
                }
            }
            //bypass diagnosa
            // $tdk_diag2 = $rs->fields['referrer_notes'];
            $tdk_diag2 = $rs->fields['diagnosa'];
            
            //maskernya
            if($rs->fields['masker_anak']=='t' && $rs->fields['masker_dewasa']=='t'){
                    $masker = $base->getLang('Masker Anak & Dewasa');
            }else if($rs->fields['masker_dewasa']=='t'){
                    $masker = $base->getLang('Masker Dewasa');
            }else if($rs->fields['masker_anak']=='t'){
                    $masker = $base->getLang('Masker Anak');
            }else{
                    $masker = '';
            }
            // list roid
            // echo $print;

            # show list order consul -rezon

            $ket_konsul = "";
            $list_consul = explode('|', $rs->fields['list_order_jangmet']);
        
            if(count($list_consul)>0)
            {
                foreach ($list_consul as $k => $v) {
                   $ket_konsul .= "- ".$v.'<br>';       
                }
            }

            # show list order consul -rezon
            if($rs->fields['konfirm_id']!=''){

                $status = 'Tutup <br> <p1 style="color:red;">[ '.$this->_get_patient_name($base,$rs->fields['konfirm_id']).' - '.$d->dbtstamp2stringlong($rs->fields['tgl_konfirm']).' ]</p1>';
            }
            else{
                $status = 'Buka';
            }

            $tpl->assignDynamic('row',array(
                'VNO'               => $no+$num,
                'VKET_CONSUL'       => $ket_konsul,
                'VNO_RM'            => $this->get_medical_record_id($rs->fields['pid']),
                'VNOREG'            => $this->get_admit_id($rs->fields['regpid']),
                'VNM_PASIEN'      => ($printx==1)?$vnama_pasien2:$vnama_pasien,
                'VTGL_ORDER'      => $d->dbtstamp2stringlong($rs->fields['tgl_order']),
                'VNO_ORDER'       => str_pad($rs->fields('jmid'),6,"0", STR_PAD_LEFT),
                'VSEX'              => "",//"<img src=\"images/".$this->get_sex_image($rs->fields['sex'])."\" border=\"0\" width=\"50\" >",
                'V_ROMID'         => $rs->fields['jmid'],
                'VREGPID'         => $rs->fields['regpid'],
                'VJNS_PASIEN'     => ($rs->fields['is_inpatient']=='t')?$base->getlang('Rawat Inap'):$base->getlang('Rawat Jalan'),
                'BGCOLOR'           => $bgcolor,
                'PRT'                 => $print,
                'vtindak'         => $tdk_diag2,
                'VTREAT'          => $order_treat,  
                'VSTATUS'         => ($rs->fields['is_finished']=='t') ? '<font color="red">'.$base->getLang('Tutup').'</font>' : $base->getLang('Buka'),
                'IMG'               => ($rs->fields['is_finished']) ? '' : $img,
                'IMG_CONS'        => $rs->fields['konfirm_id']!='' ? '' : $ket_href,
                'IMG_SELESAI'        => $rs->fields['konfirm_id']!='' ? '' : $btn_selesai,
                'IMG_DEL'           => $del_order,
                'VMASKER'           => $masker,
                // 'VSTATUS_BAYAR' => $status_bayar,
                'VSTATUS_BAYAR'     => $rs->fields['status_bill'],
                'CAT_KLINIS'        => $rs->fields['notes'],
                'VTINDAKAN'         => $tindakan,
                'VSTATUS'           => $status,
            ));
            $tpl->parseConcatDynamic('row');
            $rs->moveNext();
            $no++;
        }

            $this->tpl=$tpl;
        }

        /* UNTUK CSSD NIH */
        function sub_active_inpatient($base)/*{{{*/
    {
        //$base->db->debug=1;
        $tpl = $base->_get_tpl('cssd/cssd_active_inpatient.html');     

        $mod = $this->get_var('mod');
        //assign static
        $tpl->defineDynamicBlock(array('jumlah_pasien'));
        
        $sql = "SELECT ifirm_name,ifirm_id 
                FROM insurance_firm 
                WHERE is_penjamin = true AND
                      ifirm_id IN (SELECT ifirm_id FROM regpatient WHERE is_discharged IS NOT TRUE AND is_inpatient = TRUE)
                ORDER BY ifirm_name";
        $penjamin = $base->dbquery($sql);
        
        //menampilkan kelas by icep 010612
        $sql = "SELECT class_name,hcid FROM hotel_class ORDER BY hcid ASC";
        $kelas = $base->dbquery($sql);
        
        //menampilkan ruangan by rino 
        #$sql_ruangan = "SELECT a.class_name||' - '||b.room_prefix,hrid FROM hotel_class a LEFT JOIN hotel_room b ON (a.hcid=b.hcid) WHERE a.hcid<>0 ORDER BY a.hcid,b.room_nr ASC";

        // Menampilkan Ruangan By Rahmat
        $sql_ruangan = "SELECT TRIM(room_prefix) AS name, TRIM(room_prefix) AS id FROM hotel_room GROUP BY TRIM(room_prefix) ORDER BY TRIM(room_prefix)";
        $ruangan = $base->dbquery($sql_ruangan);

        // Show DPJP By Rahmat 05-08-2016
        $sqld = "SELECT nama, pid FROM list_dokter WHERE is_dead IS FALSE AND is_discharged IS FALSE ORDER BY nama";
        $rsd = $base->dbquery($sqld);

        # start update menampilkan ruangan by isal - 23 maret 2020
        # update dari project CGC
        $sql_ruangan = "SELECT a.room_prefix, a.room_prefix
                            FROM hotel_room a
                            GROUP BY a.room_prefix
                            ORDER BY a.room_prefix ASC";
        $ruangan = $base->dbquery($sql_ruangan);
        
        
        $sql_ruangan2x = "SELECT a.room_prefix, a.room_prefix
                            FROM hotel_room a
                            GROUP BY a.room_prefix
                            ORDER BY a.room_prefix ASC";

        $sql_ruangan2 = "SELECT a.room_prefix, a.room_prefix, b.class_name, b.hcid
                        FROM hotel_room a
                        JOIN hotel_class b ON a.hcid=b.hcid
                        GROUP BY a.room_prefix, a.room_prefix, b.class_name, b.hcid
                        ORDER BY a.room_prefix, b.hcid ASC";
        $ruangan2 = $base->dbquery($sql_ruangan2);
        
        
        
        
        while(!$ruangan2->EOF){
        if($ruangan2->fields['room_prefix']!='ODC'){
        $sql_jumlah_pasien = "SELECT count(a.regpid) FROM regpatient a 
                                LEFT JOIN hotel_bed d ON a.current_bed_nr=d.hbid AND d.is_del <> 't'
                                LEFT JOIN hotel_room c ON d.hrid=c.hrid
                                LEFT JOIN hotel_class b ON (c.hcid=b.hcid),person e  
                                WHERE a.pid=e.pid AND (a.is_inpatient='t' or a.current_dept_nr = 26) 
                                AND a.is_discharged='f' AND b.hcid = ".$ruangan2->fields['hcid']." AND c.room_prefix  LIKE '".$ruangan2->fields['room_prefix']."%'";
                                }else{
        $sql_jumlah_pasien = "SELECT count(a.regpid) FROM regpatient a 
                                LEFT JOIN hotel_bed d ON a.current_bed_nr=d.hbid AND d.is_del <> 't'
                                LEFT JOIN hotel_room c ON d.hrid=c.hrid
                                LEFT JOIN hotel_class b ON (c.hcid=b.hcid),person e  
                                WHERE a.pid=e.pid AND (a.is_inpatient='t' or a.current_dept_nr = 26) 
                                AND a.is_discharged='f' AND a.current_dept_nr = 26 ";
                                }
         $jumlah_pasien = $base->dbquery($sql_jumlah_pasien);
         $jumlah_pasien = str_replace('count','', $jumlah_pasien);                               
        $tpl->assignDynamic('jumlah_pasien',array(
            'VRUANGAN'      =>  $ruangan2->fields['room_prefix'].' - '.$ruangan2->fields['class_name'].' <br> '. $jumlah_pasien.' Orang ',
            'SID'       => SID
            ));
            $tpl->parseConcatDynamic('jumlah_pasien');
            $ruangan2->moveNext();
        
        }
        # end update menampilkan ruangan by isal - 23 maret 2020
        
        $tpl->assign(array(
                    'TITLE'         => $base->getLang('Cari Pasien'),
                    'VMOD'          => $mod == 'hotelservice_search_patient' || $mod == 'act_hotelservice_search_patient' ? 'act_active_inpatient' : 'act_active_inpatient',
                    'NAMA'          => $base->getLang('Nama Pasien'),
                    'VNAMA_FAM'     => $this->get_var('nama_family'),
                    'ALAMAT'        => $base->getLang('Alamat Pasien'),
                    'FIND'          => $base->getLang('Tampil'),
                    'VPID'          => $this->get_var('pid'),
                    'VNAMA'         => $this->get_var('nama'),
                    'VALMT'         => $this->get_var('almt'),
                    'VNOREG'        => $this->get_var('noreg'),
                    'PENJAMIN'      => $base->getLang('Penjamin'),
                    'VPENJAMIN'     => $penjamin->getMenu2('penjamin',$this->get_var('penjamin'),true,0,true,'class="textbox"'),
                    'C A R I'       => $base->getlang('Cari'),
                    //add icep 010612
                    'KELAS'         => $base->getLang('Kelas'),
                    'VKELAS'        => $kelas->getMenu2('kelas',$this->get_var('kelas'),true,0,true,'class="textbox" id="kelas"'),
                    'RUANGAN'       => $base->getLang('Ruangan'),
                    'COMBORUANGAN'  => $ruangan->getMenu2('ruangan',$this->get_var('ruangan'),true,0,true,'class="textbox" id="ruangan"'),
                    'DOKTER'        => $base->getLang('Dokter'),
                    'CBDOK'         => $rsd->getMenu2('doctor_id', $this->get_var('doctor_id'), true, false, 0, 'class="textbox" id="doctor_id"'),
                    'mod'           => $mod,
                    )); 
        
        $this->tpl = $tpl;
    }   /*}}}*/



    function sub_act_active_inpatient($base)/*{{{*/
    {
        //die();
        #if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

        $dt = new dateparse;
        $tpl = $base->_get_tpl('cssd/cssd_list_active_inpatient.html');
        $tpl->defineDynamicBlock(array('row', 'legend_entry'));
        $colisi[0] = "";
        $colisi[1] = "";

        $legend = array(
            //array(
            //    'img'  => 'images/icon/discharge.gif',
            //   'desc' => $base->getLang('Pasien Keluar')
            //),
            array(
                'img'  => 'images/icon/transfer.gif',
                'desc' => $base->getLang('Transfer Pasien')
            ),
            /*array(
                'img'  => 'images/detail.gif',
                'desc' => $base->getLang('Penata Rekening')
            ),*/
            //array(
            //    'img'  => 'images/icon/admit.gif',
            //    'desc' => $base->getLang('Masukan Pasien ke Kamar Rawat')
            //),
            array(
                'img'  => 'images/star.gif',
                'desc' => $base->getLang('Pasien Siap Pulang')
            ),
            array(
                'img'  => 'images/icon/post_discussion.gif',
                'desc' => $base->getLang('Ubah Jadi Siap Pulang')
            ),
            array(
                'img'  => 'images/icon/graph.gif',
                'desc' => $base->getLang('Ubah Menjadi Tidak Siap Pulang')
            ),
            array(
                'img'  => 'images/ceklist.gif',
                'desc' => $base->getLang('Tagihan sudah dikonfirmasikan')
            )           
            ,
            array(
                'img'  => 'images/FCF2E2.png',
                'desc' => $base->getLang('Tempat Tidur Tambahan')
            )
            
        );

        $this->assignLegend($tpl, $legend);

        //assign static
        $tpl->assign(array(
        'TITLE' =>  $base->getLang('Hasil Pencarian Pasien'),
        'KELAS' =>  $base->getLang('Kelas'),
        'RUANG_/_KAMAR' =>  $base->getLang('Ruang'),
        'NO._TEMPAT_TIDUR'  =>  $base->getLang('No tempat tidur'),
        'NAMA_PASIEN'   =>  $base->getLang('Nama'),
        'NO_PASIEN' =>  $base->getLang('No.RM'),
        'KAMAR_MIN' =>  $base->getLang('Kamar Diminta'),
        'TANGGAL_REG'   =>  $base->getLang('Tanggal REGistrasi'),
        'PENJAMIN' => $base->getLang('Penjamin'),
        'DOKTER'    =>  $base->getLang('Dokter'),
        'DIAGNOSA_AWAL' => $base->getLang('Diagnosa Awal'),
        'FUNGSI'    =>  $base->getLang('Fungsi'),
        'NAMA_KELUARGA' => $base->getLang('Nama Keluarga'),
        'ALAMAT' => $base->getLang('Alamat'),
        'VNONE1'=> ($this->get_var('mod')=='act_hotelservice_search_patient_2') ? '' : 'none',
        ));
        //$pid=$this->get_var('pid');
        $pid = preg_replace("/\D/","",$this->get_var('pid'));
        
        $penjamin = $this->get_var('penjamin');     
        $nm=strtolower($this->get_var('nama'));
        $nama_family = $this->get_var('nama_family');

        //luthfi try
        $almt= strtolower($this->get_var('$alamat'));
        if ($pid&&!$nm&&!$almt){$sql_search = "a.pid='$pid' AND ";}             
        if ($nm&&!$pid&&!$almt){$sql_search ="LOWER(e.name_real) LIKE '%%$nm%%' AND ";}
        if ($nama_family) $sql_search ="LOWER(e.contact_person) LIKE '%$nama_family%' AND ";
        if ($almt&&!$pid&&!$nm){$sql_search ="LOWER(e.addr_str) LIKE '%%$almt%%' AND";}
        
        $noreg = $this->get_var('noreg');
        if($noreg!='') $sql_search = "a.no_reg = '".$noreg."' AND ";
        
        $addsql = '';
        if($penjamin!="")
        {
            $addsql = " AND f.ifirm_id=$penjamin";
        }
        //add icep 010612
        $kelas = $this->get_var('kelas');
        if($kelas!=""){
            $addsql .= " AND b.hcid='".$kelas."'";
        }
        $ruangan = $this->get_var('ruangan');
        if ($ruangan!=""){
            #$addsql .= " AND c.hrid=$ruangan";
            $addsql .= " AND c.room_prefix = '$ruangan'";
        }

        $doctor_id = $this->get_var('doctor_id');
        if ($doctor_id)
            $addsql .= " AND a.doctor_id = ".$doctor_id;

        $sql = "SELECT a.req_hcid,b.hcid,a.regpid,a.pid,e.name_real,e.name_marga,a.current_dept_nr,a.current_bed_nr, a.bill_status, a.current_dept_nr,
                                     b.is_temp_closed AS class_closed,
                                     (case when a.current_dept_nr = 26 then 'ODC'
                                     else b.class_name
                                     end) as class_name
                                     ,e.sex,a.is_in_dept,a.is_inpatient,
                                        c.is_temporary_closed AS room_closed,
                                     (case when a.current_dept_nr = 26 then 'ODC'
                                     else c.room_prefix
                                     end) as room_prefix,
                                     c.hrid,
                                        c.room_nr,
                                        d.is_temporary_closed AS bed_closed,d.hbid,d.status,
                                        d.bed_nr,
                                     (case when a.current_dept_nr = 26 then 'ODC'
                                     else d.bed_prefix
                                     end) as description,
                                        a.reg_date,d.start_booked,a.ifirm_id, f.ifirm_name,a.doctor_id, a.referrer_notes, e.addr_str1 , e.contact_person
                            , g.cssdoid
                        FROM regpatient a LEFT JOIN hotel_bed d ON a.current_bed_nr=d.hbid AND d.is_del <> 't'
                                 LEFT JOIN hotel_room c ON d.hrid=c.hrid
                                 LEFT JOIN hotel_class b ON c.hcid=b.hcid
                                 LEFT JOIN insurance_firm f ON (a.ifirm_id = f.ifirm_id)
                                 LEFT JOIN cssd_order g ON (a.regpid = g.regpid AND g.status = 'f')
                                 ,person e
                        WHERE ".$sql_search." a.pid=e.pid AND  
                                    (a.is_inpatient='t' or a.current_dept_nr = 26) AND 
                                    a.is_discharged='f' $addsql
                        ORDER BY a.reg_date DESC";
        // echo '<pre>';
        // echo $sql;               
        // echo '</pre>';
        /*$p = new TeraNavbar($base);
        $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
        $l = "";
        $links = $p->getlinks("all", "on");
        for ($y = 0; $y < count($links); $y++) 
        {
          $l .= $links[$y] . "&nbsp;&nbsp;";
        }
        $rs_count=$base->dbquery($sql);
        if ($rs_count->RecordCount()>15) $tpl->assign('PREVNEXT',$l);
        else $tpl->assign('PREVNEXT','');*/

        $rs = $base->dbQuery($sql);

        $vno = 1;
        if ($rs->EOF)
        {
            $tpl->assign('row','');
        }       
        while (!$rs->EOF)
        {
            $img    = '<img src="images/icon/'. $this->get_sex_image($rs->fields['sex']) .'" align="absmiddle" border="0" alt="'.
            $base->getLang($this->get_sex($rs->fields['sex'])).'">';
            $tglreg = $dt->dbtstamp2string($rs->fields['reg_date']);
            $hourreg = explode(' ', $rs->fields['reg_date']);
            $hourreg = substr($hourreg[1],0,8);
            $style  = ' style="border: outset #eeeeee 1px;" align="center" valign="middle" ';
            $icon   = array("","star","ceklist");
            $title  = array("","Pasien siap pilang","Tagihan sudah dikonfirmasikan");
            $star   = '';           
        
            if ($rs->fields['is_in_dept']=='t')
            {
                // $fungsi = '<td>&nbsp;</td>';                
                // $fungsi .= '<td bgcolor="'.$colisi[1].'" '.$style.'>
                //             <a title="'.$base->getLang('Transfer Pasien').'" href="" onclick="NewWindow(\'?mod=pasien_transfer&pid='.$pid.'&nama='.$nm.'&regpid='.$rs->fields['regpid'].
                //             '&hbid='.$rs->fields['hbid'].'&'.SID.'\',\'transfer\',\'650\',\'440\',\'yes\');return false;">
                //             <img src="images/icon/transfer.gif" align="absmiddle" border="0"></a>
                //             </td>';
                            
            }
            else
            {
                // if($rs->fields['current_dept_nr']==26)
                // {
                //     $fungsi = ' <td colspan="1">
                //                     <a title="'.$base->getLang('Masukkan Pasien ODC rawat inap').'" onclick="NewWindow(\'?mod=pasien_odc_masuk_inap&pid='.$pid.'&nama='.$nm.'&regpid='.$rs->fields['regpid'].'&hbid='.$rs->fields['hbid'].'&'.SID.'\',\'pasien ODC masuk kamar\',\'650\',\'440\',\'yes\'); return false;">
                //                         <img src="images/icon/admit.gif" height=15 width=15 align="absmiddle" border="0" alt="'.$base->getLang('Pasien Masuk').'">
                //                     </a>
                //                 </td>
                //             ';
                // }
                // else
                // {
                //     $fungsi = ' <td colspan="1">
                //                     <a href="?mod=pasien_masuk_bed&pid='.$pid.'&nama='.$nm.'&regpid='.$rs->fields['regpid'].'&hbid='.$rs->fields['hbid'].'&'.SID.'" onclick="return confirm(\'Pasien benar akan dimasukkan?\');">
                //                         <img src="images/icon/admit.gif" height=15 width=15 align="absmiddle" border="0" alt="'.$base->getLang('Pasien Masuk').'">
                //                     </a>
                //                 </td>
                //             ';
                // }
                /*
                $fungsi .= '<td bgcolor="'.$colisi[1].'" >
                            <a title="'.$base->getLang('Transfer Pasien').'" href="" onclick="NewWindow(\'?mod=pasien_transfer&first_enter=t&pid='.$pid.'&nama='.$nm.'&regpid='.$rs->fields['regpid'].'&hbid='.$rs->fields['hbid'].'&'.SID.'\',\'transfer\',\'650\',\'440\',\'yes\');return false;">
                            <img src="images/icon/transfer.gif" align="absmiddle" border="0"></a>
                            </td>';
                */
                if($rs->fields['is_in_dept']=='f'){
                    $cek_transfer_pasien = "alert('".$base->getLang('Pasien belum dimasukkan ke kamar ! ')."');return false;";
                }else{
                    $cek_transfer_pasien = 'NewWindow(\'?mod=pasien_transfer&first_enter=t&pid='.$pid.'&nama='.$nm.'&regpid='.$rs->fields['regpid'].'&hbid='.$rs->fields['hbid'].'&'.SID.'\',\'transfer\',\'650\',\'440\',\'yes\');return false;';
                }
                //sfii display none
                $fungsi .= '<td '.$disp_tp.' bgcolor="'.$colisi[1].'" >
                            <a title="'.$base->getLang('Transfer Pasien').'" href="" onclick="'.$cek_transfer_pasien.'">
                            <img src="images/icon/transfer.gif" align="absmiddle" border="0"></a>
                            </td>';
            }
            
         
            if($rs->fields['pid']!='')
                $penrek_butt = '<td '.$style.'><a href="?mod=pop_penata_rekening&cmd=patient_in_bed&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'].'&" onclick="popFullScreen(this.href);return false;" title="'.$base->getLang('Penata Rekening').'"><img src="images/detail.gif" border="0"></a>
                                </td>';
            else
                $penrek_butt = '';

            $exbed = $this->_get_tipebed($rs->fields['status']);
            
            //buat pasien titipan by rino
            if (($rs->fields['req_hcid']!='') && ($rs->fields['req_hcid'] != 0) && ($rs->fields['req_hcid']!=$rs->fields['hcid']) && ($rs->fields['hcid'] != '')) {
                $sql_cek = "SELECT class_name FROM hotel_class WHERE hcid =".$rs->fields['req_hcid'];
                $sql_get = $base->dbgetOne($sql_cek);
                $kamar_min = $sql_get;
                $bg_titipan = "#FEC46B";
            }else {
                $kamar_min = '';
                $bg_titipan = "";
            }



            # START DIAG 10 ICD IGD
            $sqicd10 = "SELECT b.nama, b.kode, a.is_utama
            FROM patient_icd a, icd10 b
            WHERE b.icdid = a.icdid AND a.regpid = ".$rs->fields['regpid'];
                $rsicd10 = $base->dbQuery($sqicd10);

                $mulai_icd = $br_icd = $diag10 = '';
                while (!$rsicd10->EOF) {
                    if ($mulai_icd) $br_icd = "<br />";

                    $is_utama = $rsicd10->fields['is_utama'] == 't' ? '(Utama)' : '(Tambahan)';
                    $diag10 .= $br_icd.'- '.$rsicd10->fields['kode'].' '.$rsicd10->fields['nama'].' '.$is_utama;
                    $mulai_icd = true;

                    $rsicd10->MoveNext();
                }

            # END DIAG 10 ICD IGD

                
            $tpl->assignDynamic('row',array(
            'VNO'       =>  $vno++,
            'VKELAS'    => $rs->fields['class_name'],
            'ROOMNO'    => "{$rs->fields['room_prefix']} {$rs->fields['room_nr']}",
            'BEDNO'     => $rs->fields['description'],
            'NOREG'     => $this->get_medical_record_id($rs->fields['pid']),
            'SEXIMG'    => $img,                    
            'NAMA'      => $rs->fields['name_real'].' '.$rs->fields['name_marga'],
            'VPENJAMIN' =>$rs->fields['ifirm_name'],
            'VTANGGAL_REG'     => $tglreg . ' ' . $hourreg,
            'BGCOL'     => $colisi[1],
            'IDPASIEN'  => $rs->fields['pid'],
            'REGPID'  => $rs->fields['regpid'],
            'VFUNGSI'   => $fungsi,//.$penrek_butt,
            'VSTAR'     => $star,
            'VKAMAR_MIN'=> $kamar_min,
            'BG_TITIPAN'=> $bg_titipan,
            'VDOK'      => $this->_get_doctor_name($base, $rs->fields['doctor_id']),
            'VDIAG'     => $rs->fields['referrer_notes'],
      // 'VDIAG'     => $diag10,
            'BEDTYPE'   => $exbed['text'],
            'CBEDTYPE'  => $exbed['color'],
            'VNAMA_KELUARGA'  => $rs->fields['contact_person'],
            'VALAMAT'   => $rs->fields['addr_str1'],
            'SID'       => SID,
            'VTOT_TAGIHAN'=> $this->format_money($base,($base->dbGetone("SELECT amount+potongan+discount FROM bill_patient_row WHERE regpid = '".$rs->fields['regpid']."'"))),
            'VTOT_DP'=> $this->format_money($base,($base->dbGetone("SELECT deposit FROM person where pid = '".$rs->fields['pid']."'"))),
            'VNONE2'=> ($this->get_var('mod')=='act_hotelservice_search_patient_2') ? '' : 'none',
            'from'   => $this->get_var('mod')=='cssd_active_inpatient' ? 'cssd' : 'cssd',
            'CSSDOID'   => $rs->fields['cssdoid'],
            ));
            $tpl->parseConcatDynamic('row');
            $rs->moveNext();
        }
        
        $this->tpl = $tpl;
    }/*}}}*/


    function _get_tipebed($status) /*{{{*/
    {
        $arrtype['text']  = '';
        $arrtype['color'] = '';
            if($status=='2')
            {
                $arrtype['text']  = ' +';
                $arrtype['color'] = '#FCF2E2';    
            }
        return $arrtype;
    }

    function sub_update_status($base){
        // $base->db->debug=true;
        $cssdoid   = $this->get_var('cssdoid');
        $regpid = $this->get_var('regpid');

        // $q = "UPDATE cssd_order SET tgl_konfirm = NOW(), konfirm_id = ".$_SESSION['userdata']->pid." WHERE cssdoid = ".$cssdoid."";
        $ok = $base->dbQuery("UPDATE cssd_order SET tgl_konfirm = NOW(), konfirm_id = ".$_SESSION['userdata']->pid." WHERE cssdoid = ".$cssdoid."");

        if ($ok) {
            $base->db->CommitTrans();
            die('<script language="javascript">window.alert(\'Data Berhasil Disimpan !!!\');window.close();window.opener.location.reload();</script>');
        } else {
            $base->db->RollBackTrans();
            die('<script language="javascript">window.alert(\'Data Gagal Disimpan !!!\');window.history.back();</script>');
        }
    }



  function _fill_static_tindakan($base,&$tpl)/*{{{*/
  {
    $cury = date('Y',time());
    $sy = $cury-1;
    $ey = $cury+1;
    $tpl->assign(array(
    'FROM'          => $this->get_var('from'),
    'NO_REG'        => $base->getLang('No Registrasi'),
    'NAME_PATIENT'  => $base->getLang('Nama Pasien'),
    'NO_RM'         => $base->getLang('No. Rekam Medis'),
    'INFO'          => $base->getLang('Info Ruang Inap'),
    'UNIT'          => $base->getLang('Departemen')." / Unit",
    'DOKTER'        => $base->getLang('Dokter Pemeriksa'),
    'TANGGAL'       => $base->getLang('Tanggal'),
    'CLASS'         => $base->getLang('Kelas'),
    'WAKTU'         => $base->getLang('Jam'),
    'TINDAKAN'      => $base->getLang('Tindakan'),
    'CATATAN'       => $base->getLang('Catatan'),
    'DEPT'          => $base->getLang('Departemen'),
    'TINDAK'        => $base->getLang('Tindakan'),
    'DATENOW'       => dateparse::get_combo_option_date(date('d',time())),
    'MONTHNOW'      => dateparse::get_combo_option_month(date('m',time())),
    'YEARNOW'       => dateparse::get_combo_option_year($cury,$sy,$ey),
    'TIMENOW'       => date('H:i',time()),
    'TITLE'         => $base->getLang('List Tindakan Medis Pasien'),
    'SAVE'          => $base->getLang('Simpan'),
    'TUTUP'         => $base->getLang('Tutup'),
    'NOR'           => $base->getLang('Normal'),
    'SPLC'          => $base->getLang('Subspecialist'),
    'Tarif'         => $base->getLang('Tarif'),
    'Jasa_Medik'    => $base->getLang('Jasa Medik'),
    'Dokter'        => $base->getLang('Dokter'),
    'Rumah_Sakit'   => $base->getLang('Rumah Sakit'),
    'Dokter_/_Perawat'  => $base->getLang('Dokter'),//." / ".$base->getLang('Perawat')."",
    'Terapis'   => $base->getLang('Terapis'),//." / ".$base->getLang('Perawat')."",
    'Dokter_Konsulen'   => $base->getLang('Dokter Konsulen'),
    'SID'           => MYSID,
    'LANJUTAN'      => $base->getLang('Lanjutan'),
    'NURSE'         => $base->getLang('perawat'),
    'CATATAN_MEDIS' => $base->getLang('Catatan')."<br>".$base->getLang('Perawatan'),
    'OBAT_ALKES'    => $base->getLang('Penggunaan Obat/Alkes'),
    ));
  }/*}}}*/

    function sub_medical_treatment_confirm($base)
    {
        // ------------ ATURAN PEKET KUNJUNGAN ---------------
        
        // kepala paket itu bukan tindakan, karena pasien bisa saja ambil paket tapi belum di tindak, bayar duluan
        // kepala paket itu bukan tindakan, jadi harus lakukan proses "lakukan tindakan ke 1" lagi
        // jadi jangan hitung jasa dokter di kepala paket
        // komponen tarif JASA DR dihitung per detail paket  (beban diakui hanya jika dilakukan tindakan)
        // kso dihitung tari paket (bisa di detail, gmn aturan rumah sakit aja) 
        // kalau ada yang mau modifikasi konsep harap hubungi JO_AMB
        
        #$base->db->debug = true;
        //die(print_r($this->Q));
        $cssdtid = $this->get_var("billid"); // ini teh cssdtlid
        $regpid = $this->get_var("regpid");
        $pid = $this->get_var("pid");
        $jmid = $this->get_var("jmid");
        $from = $this->get_var('from');
        
        // cek pasien masih bisa di tambahin bill atau tidak
        $cek_orderable = $this->is_orderable($base,$regpid);            
        
        if($cek_orderable== false)
        {
            die("<script>alert('".$base->getLang("Tidah dapat di konfirmasi karena pasien sudah dikeluarkan atau dikonfirmasi oleh bagian keuangan.")."');window.location.replace('?mod=tindakan_rehab_medik&jmid=".$jmid."&pid=".$pid."&regpid=".$regpid."&".MYSID."');</script>");
        }
        
        //Jika dari registrasi jangan ada begin & commit (sudah ada di registrasinya)
        if($from!='registrasi' && $from!='kasir')       
        $base->db->beginTrans();
        
        // cek dulu apakah masuk ke dalam paket atau tidak lihat paket_parent_cssdtid
        $sql = "SELECT paket_parent_cssdtid,pttid,doctor_id FROM cssd_tindakan_list WHERE cssdtlid = ".$cssdtid;
        $rs_hemo = $base->dbquery($sql);
        
        $paket_parent = $rs_hemo->fields['paket_parent_cssdtid'];
        $pttid = $rs_hemo->fields['pttid'];
        $doctor_id = $rs_hemo->fields['doctor_id'];
        
        
        if($regpid=='')
            $use_skb = 'f';
        else
            $use_skb = $base->dbgetone("SELECT is_use_skb(".$regpid.")");       
        
        if($use_skb == '') $use_skb = 'f';
        
        if($pttid!='') // jika ada id tarif
        {
            $rs_tarif = $base->dbquery("SELECT ptiid, coalesce(cost_dr,0) as cost_dr, coalesce(cost_jp,0) as cost_jp, 
                                                coalesce(cost_other,0) as cost_other, coalesce(sales_rs,0) as sales_rs,
                                                coalesce(sales_bahp,0) as sales_bahp, coalesce(kso,0) as kso,
                                                skb, periode_id
                                        FROM poly_tdk_tarif 
                                        WHERE pttid = ".$pttid);            
            $ptiid = $rs_tarif->fields['ptiid'];
            $periode_id = $rs_tarif->fields['periode_id'];
            $cost_dr = $rs_tarif->fields['cost_dr'];
            $cost_jp = $rs_tarif->fields['cost_jp'];
            $sales_bahp = $rs_tarif->fields['sales_bahp'];
            $cost_other = $rs_tarif->fields['cost_other'];
            $sales_rs = $rs_tarif->fields['sales_rs'];
            $skb = $rs_tarif->fields['skb'];
            $kso = $rs_tarif->fields['kso'];
            
            $tarif = $cost_dr + $sales_rs;
        }
        else
            $tarif = 0;
            
        if($tarif > 0) //jika ada tarif
        {   
            // jika tindakan bagian dari paket maka jasa dokter nya harus di bagi dengan jumlah tindakan dalam paket tersebut
            if($paket_parent!='' && $paket_parent != $cssdtid) 
            {
                #echo 'test1';
                $jumlah_paket = $base->dbgetone("SELECT jml_tdk_paket FROM cssd_tindakan_list WHERE cssdtid = ".$paket_parent);
                if($jumlah_paket < 1)
                {
                    $base->db->rollBackTrans();
                    $alert = $base->getLang('Jumlah tindakan untuk paket harus lebih dari 1');
                    die("<script>alert('".$alert."');window.location.replace('?mod=tindakan_rehab_medik&jmid=".$jmid."&pid=".$pid."&regpid=".$regpid."&".MYSID."');</script>");
                }
                $jumlah_paket   = 1;//direset jadi satu karena ini adalah data lanjutan paket, agar numcount di bill_patient_row satu
                $cost_dr        = $cost_dr;
                $cost_jp        = 0;
                $sales_bahp     = 0;
                $cost_other     = 0;
                $kso            = 0;            // kso dihitung tari paket
                $sales_rs       = 0;
                $tarif          = 0;
                $skb            = 0;
                $ket            = ($this->get_var('tindakan_ke','1')=='1')?' [Tindakan Ke '.$this->get_var('tindakan_ke','1').']':' [Paket Lanjutan Tindakan Ke '.$this->get_var('tindakan_ke','1').']';
                
            }
            elseif($paket_parent == $cssdtid) // jika paket
            {
                // kepala paket itu bukan tindakan, karena pasien bisa saja ambil paket tapi belum di tindak, bayar duluan
                // kepala paket itu bukan tindakan, jadi harus lakukan proses "lakukan tindakan ke 1" lagi
                // jadi jangan hitung jasa dokter, JP, BAHP, OTHER di kepala paket
                $jumlah_paket   = $base->dbgetone("SELECT jml_tdk_paket FROM cssd_tindakan_list WHERE cssdtid = ".$paket_parent);
                $tarif          = $tarif * $jumlah_paket;               
                $cost_dr        = 0;
                $cost_jp        = $cost_jp * $jumlah_paket;
                $sales_bahp     = $sales_bahp * $jumlah_paket;
                $cost_other     = $cost_other * $jumlah_paket;
                $sales_rs       = $tarif;
                $kso            = $kso * $jumlah_paket; // kso dihitung tari paket
                $skb            = $skb * $jumlah_paket; // skb dihitung tari paket
                
                $ket            = ' [PAKET]';
            }
            elseif(($paket_parent=='')&&($jumlah_paket==''))
            {
                $jumlah_paket = 1;//satu agar numcount dibill_patient_row 1
                $ket = '';
            }
            
            $is_inpatient = $base->dbgetone("SELECT is_inpatient FROM regpatient WHERE regpid = ".$regpid);
            $ifirm_id = $base->dbgetone("SELECT ifirm_id FROM regpatient WHERE regpid = ".$regpid);
            
            $is_consul = $base->dbgetone("SELECT b.is_konsul FROM cssd_tindakan_list a, poly_tdk_list b WHERE a.ptiid = b.ptiid AND a.cssdtid = ".$cssdtid);
            
            if($is_inpatient=='t')
            {
                if($is_consul=='t')
                {
                    $coaid = $base->dbgetone("SELECT coaid FROM department_coa WHERE did = 23 AND mytype = 'consult_in'");
                    $coaid_cost     = $base->dbgetone("SELECT coaid_cost FROM department_coa WHERE did = 23 AND mytype = 'consult_in'");
                    $coaid_charges  = $base->dbgetone("SELECT coaid_provision FROM department_coa WHERE did = 23 AND mytype = 'consult_in'");
                    $konsultasi = 'Konsultasi';
                }
                else
                {
                    $coaid = $base->dbgetone("SELECT coaid FROM department_coa WHERE did = 23 AND mytype = 'treatment_in'");
                    $coaid_cost     = $base->dbgetone("SELECT coaid_cost FROM department_coa WHERE did = 23 AND mytype = 'treatment_in'");
                    $coaid_charges  = $base->dbgetone("SELECT coaid_provision FROM department_coa WHERE did = 23 AND mytype = 'treatment_in'");
                    $konsultasi = 'Treatment';
                }
                
                $coaid_cost_jp      = $base->dbgetone("SELECT coaid FROM department_coa WHERE did = 23 AND mytype = 'jp_in'");
                $coaid_cost_other   = $base->dbgetone("SELECT coaid FROM department_coa WHERE did = 23 AND mytype = 'other_in'");
                $coaid_sales_bahp   = $base->dbgetone("SELECT coaid FROM department_coa WHERE did = 23 AND mytype = 'bahp_in'");
            }
            else
            {
                if($is_consul=='t')
                {
                    $coaid = $base->dbgetone("SELECT coaid FROM department_coa WHERE did = 23 AND mytype = 'consult_out'");
                    $coaid_cost     = $base->dbgetone("SELECT coaid_cost FROM department_coa WHERE did = 23 AND mytype = 'consult_out'");
                    $coaid_charges  = $base->dbgetone("SELECT coaid_provision FROM department_coa WHERE did = 23 AND mytype = 'consult_out'");
                    $konsultasi = 'Konsultasi';
                }
                else
                {
                    $coaid = $base->dbgetone("SELECT coaid FROM department_coa WHERE did = 23 AND mytype = 'treatment_out'");
                    $coaid_cost     = $base->dbgetone("SELECT coaid_cost FROM department_coa WHERE did = 23 AND mytype = 'treatment_out'");
                    $coaid_charges  = $base->dbgetone("SELECT coaid_provision FROM department_coa WHERE did = 23 AND mytype = 'treatment_out'");
                    $konsultasi = 'Treatment';
                }
                
                $coaid_cost_jp      = $base->dbgetone("SELECT coaid FROM department_coa WHERE did = 23 AND mytype = 'jp_out'");
                $coaid_cost_other   = $base->dbgetone("SELECT coaid FROM department_coa WHERE did = 23 AND mytype = 'other_out'");
                $coaid_sales_bahp   = $base->dbgetone("SELECT coaid FROM department_coa WHERE did = 23 AND mytype = 'bahp_out'");
            }
            
            if($coaid=='')
            {
                die("<script>alert('COA untuk ".$konsultasi." belum di set');window.location.replace('?mod=tindakan_pasien_inap&pid=".$pid."&regpid=".$regpid."&".MYSID."');</script>");
            }
            
            $tgl_tindakan = $base->dbGetOne("SELECT x.tgl_tindakan FROM cssd_tindakan_list x WHERE x.cssdtid =  $cssdtid");
            $rec["regpid"] = $regpid;
            $rec["bill_id"] = $cssdtid;
            $rec["doctor_id"] = $doctor_id;
            $rec["description"] = $this->get_var("desc").$ket;
            $rec["bphid"] = 48;
            $rec["amount"] = number_format($tarif,0,'','');
            $rec["numcount"] = number_format($jumlah_paket,0,'','');
            if($use_skb == 't')
                $rec["skb_amount"] = number_format($skb,0,'','');
            else
                $rec["skb_amount"] = 0;
                
            $rec["cost_dr"] = number_format($cost_dr,0,'','');
            $rec["cost_jp"] = number_format($cost_jp,0,'','');
            $rec["sales_bahp"] = number_format($sales_bahp,0,'','');
            $rec["cost_other"] = number_format($cost_other,0,'','');
            $rec["sales_rs"] = number_format($sales_rs,0,'','');
            $rec["real_amount"] = number_format($tarif,0,'','');
            $rec["cost_dr_orig"] = number_format($cost_dr,0,'','');
            $rec["cost_jp_orig"] = number_format($cost_jp,0,'','');
            $rec["sales_bahp_orig"] = number_format($sales_bahp,0,'','');
            $rec["cost_other_orig"] = number_format($cost_other,0,'','');
            $rec["sales_rs_orig"] = number_format($sales_rs,0,'','');
            $rec["input_date"] = $tgl_tindakan;
            $rec["base_id"] = $ptiid;
            $rec["coaid"] = $coaid;
            $rec["coaid_cost"] = $coaid_cost;
            $rec["coaid_charges"] = $coaid_charges;
            
            $rec["kso"] = number_format($kso,0,'','');
            $rec["kso_orig"] = number_format($kso,0,'','');
            
            $rec["is_dijamin"] = ($ifirm_id > 0) ? 't' : 'f';
            
            $rec["create_id"] = $_SESSION['userdata']->pid;
            $rec["modify_id"] = $_SESSION['userdata']->pid;
            $rec["periode_id"] = $periode_id;
            
            $rec["coaid_cost_jp"]       =   $coaid_cost_jp ;
            $rec["coaid_cost_other"]    =   $coaid_cost_other;
            $rec["coaid_sales_bahp"]    =   $coaid_sales_bahp;

            if($from == 'registrasi mcu')
            {
                $sql_coa_mcu = "SELECT b.coaid, b.coaid_cost
                              FROM department a, department_coa b, poly_tdk_list c, poly_tdk_list_sub x, poly_tdk_sub d
                              WHERE a.did = b.did AND a.did = d.did AND
                                    c.ptiid = x.ptiid AND x.ptsid = d.ptsid AND b.mytype::text = 'mcu' 
                                    AND c.ptiid={$ptiid} AND b.did = 23";           
                $rs_coa_mcu = $base->dbquery($sql_coa_mcu);

                $rec["amount"]          = 0;
                $rec["is_paket"]        = 't';
                $rec["ppid"]            = $this->get_var('mpaid');
                $rec["coaid_mcu_sales"] = $rs_coa_mcu->fields['coaid'];
                $rec["coaid_mcu_cost"]  = $rs_coa_mcu->fields['coaid_cost'];

                $sql_mcu  = "SELECT a.mpaid,c.module_name, b.cost_dr, b.sales_rs
                            FROM mcu_pasien a, mcu_paket_d b, mcu_module c
                            WHERE a.mpid = b.mpid AND b.mmid = c.mmid AND a.mpaid = {$rec["ppid"]} AND c.id_master = {$ptiid}";
                $rs_mcu = $base->dbquery($sql_mcu);
                
                $rec["cost_dr"]     = $rs_mcu->fields['cost_dr'];
                $rec["sales_rs"]    = $rs_mcu->fields['sales_rs'];
                $rec["cost_jp"]     = 0;
                $rec["cost_other"]  = 0;
                $rec["sales_bahp"]  = 0;                 
                $rec["skb_amount"]  = 0;
            }
            
            $sql = "SELECT * FROM bill_patient_row WHERE 1=2";
            $rs = $base->dbquery($sql);
            $sql = $base->db->getInsertSQL($rs,$rec);
            $rs = $base->dbquery($sql);
                    
            if(!$rs)
            {
                $base->db->rollBackTrans();
                $alert = $base->getLang('GAGAL KONFIRMASI TINDAKAN');
            }
                         
            $ok = $base->dbquery("UPDATE cssd_tindakan_list SET is_confirmed = true WHERE cssdtid = ".$cssdtid);
        }
        else
        {
            $base->db->rollBackTrans();
            $alert = $base->getLang('BELUM ADA TARIF');
        }
        
          
        if($base->db->debug == true)
        {
            $base->db->rollBackTrans();
            die('DEBUG');
        }
                    
        if($ok)
        {
            //Jika dari registrasi jangan ada begin & commit (sudah ada di registrasinya)
            if($from!='registrasi')  
            $base->db->commitTrans();
            $alert = $base->getLang('TINDAKAN SUDAH DIKONFIRMASI');
        }   
        else    
        {
            //Jika dari registrasi jangan ada begin & commit (sudah ada di registrasinya)
            if($from!='registrasi')
            $base->db->rollBackTrans();
            $alert = $base->getLang('GAGAL KONFIRMASI TINDAKAN');
        }

        if($from=='kasir'){ 
            die("<script>alert('".$alert."');
                window.opener.location.replace('?mod=view_bill_controller&add_treatment=t&pid=".$pid."&regpid=".$regpid."&".MYSID."');
                window.close();
                </script>");
        }        

        if($from!='registrasi'){
                if($from == 'Auto Confirm Kasir' || $from == 'registrasi mcu')
                {
                    //die("<script languange='javascript'>alert('Sudah Dikonfirmasi'); window.location.replace('?mod=kasir_controller&cmd=konfirmasi_penunjang_medis&".MYSID."');</script>");   
                }
                else
                {
                    die("<script>alert('".$alert."');window.location.replace('?mod=cssd_nh&cmd=add_cssd_treatment&jmid=".$jmid."&pid=".$pid."&regpid=".$regpid."&".MYSID."');</script>"); 
                }
        }
  }

  function sub_tambah_tindakan($base)/*{{{*/  // ini khusus untuk cssd
  {     
//     if($_SESSION['userdata']->pid=='1') $base->db->debug=true; 
    
    $d      = new dateparse;
    $regpid = @intval($this->get_var('regpid'));
    $jmid   = @intval($this->get_var('jmid'));
    $tpl    = $base->_get_tpl('cssd/patient_cssd_tindakan_dokter.html');
    
    $tpl->defineDynamicBlock('row');
    $tpl->defineDynamicBlock(array('rew','rew2'));
    
    //Disable form
    //if($this->is_orderable($base,$regpid)==false)
    $cek_bill = $base->dbGetOne("SELECT count(bpid) from bill_patient_row where regpid=".$regpid." and bphid=52 and bill_id IN (SELECT cssdtid from cssd_tindakan_list where cssdoid= ".$jmid." ) ");
    if($cek_bill>0)
    {
        $tpl->assign('VMSG','<center><h1><font color=red>'.$this->error_message($base,5).'</font></h1></center>');
        $tpl->assign('VDISPLAY1',' style="display:none"');
        $tpl->assign('VDISPLAY2','');
    }
    else
    {
        $tpl->assign('VDISPLAY1','');
        $tpl->assign('VDISPLAY2',' style="display:none"');
    }
    
    $tutup = $base->dbGetOne("SELECT is_finished FROM cssd_order WHERE cssdoid = {$jmid}");
    if($tutup =='t')
    {
        $tpl->assign('VMSG','<center><h1><font color=red>'.$base->getLang('Order telah ditutup').'</font></h1></center>');
        $tpl->assign('VDISPLAY1',' style="display:none"');
        $tpl->assign('DISPLANJUTPAKET',' style="display:none"');
        $tpl->assign('VDISPLAY2','');
    }
    
    $var_temp=$this->get_var('var_temp',0);
    if($var_temp==0)
        $tpl->assign('none_none','');
    else
        $tpl->assign('none_none','none');

    $diagnosa_s = $this->get_var('diagnosa_s');
    $diagnosa_o = $this->get_var('diagnosa_o');
    $diagnosa_a = $this->get_var('diagnosa_a');
    $diagnosa_p = $this->get_var('diagnosa_p');
    $weight     = $this->get_var('weight');
    $height_2   = $this->get_var('height_2');
    $bmi        = $this->get_var('bmi');
    $bp         = $this->get_var('bp');
    $pr         = $this->get_var('pr');
    $c_vr       = $this->get_var('c_vr',0);
    $textarea_2 = $this->get_var('textarea_2');
    $regpid     = (int) $this->get_var('regpid');
    $pid        = (int) $this->get_var('pid');
    

    # s : myTask : konfirmasi kedatangan penunjang
    $action = $this->get_var("action");
    // if ( $action == 'konfirm_datang' )
    // {
    //     $q = "UPDATE rehab_jangmed_order SET tgl_konfirm = NOW(), konfirm_id = ".$_SESSION['userdata']->pid." WHERE jmid = $jmid";
    //     $ok = $base->dbQuery($q);
    //     if ( $ok ) die('1');
    //     else { $base->db->debug = true; die('DEBUG ERROR UPDATE STATUS KEDATANGAN'); }
    // }

    // $konfirm_datang = " <text style=\"color:#3276B1\">Confirmed</text> ";
    // $konfirm_id = $base->dbGetOne("SELECT konfirm_id FROM rehab_jangmed_order WHERE jmid = $jmid");
    // if ( intval($konfirm_id) == 0 )
    // {
    //     $konfirm_datang = "<input type=\"button\" id='konfirm_datang' nama='konfirm_datang' value=\"Confirm\" class=\"buttons\" style=\"color:white;background:#3276B1;border:none;cursor:pointer;padding:4px 10px;border-radius:2px;text-transform:uppercase;font-size:.7em;letter-spacing:2px;\">";
    // }
    # e : myTask : konfirmasi kedatangan penunjang

    $tpl->assign(array(

        'konfirm_datang' => $konfirm_datang, # myTask : konfirmasi kedatangan penunjang

    'diagnosa_s'=>$diagnosa_s,
    'diagnosa_o'=>$diagnosa_o,
    'diagnosa_a'=>$diagnosa_a,
    'diagnosa_p'=>$diagnosa_p,
    'textarea_2'=>$textarea_2,
    'bmi'=>$bmi,
    'bp'=>$bp,
    'pr'=>$pr,
    'c_vr'=>$c_vr,
    'regpid'=>$regpid,
    'pid'=>$pid,
    'weight'=>$weight,
    'height_2'=>$height_2,
    'jmid'=>$jmid, // add ihsan
    ));

    if($c_vr==0)
        $tpl->assign('VAR_G',"window.close();");
    else
        $tpl->assign('VAR_G',"window.opener.location.replace('?mod=patient_ops&cmd=select_diagnosa&c_vr=".$c_vr."&regpid=".$regpid."&pid=".$pid."&diagnosa_s=".$diagnosa_s."&diagnosa_o=".$diagnosa_o."&diagnosa_a=".$diagnosa_a."&diagnosa_p=".$diagnosa_p."&height_2=".$height_2."&weight=".$weight."&bmi=".$bmi."&bp=".$bp."&pr=".$pr."&textarea_2=".$textarea_2."&SID=".MYSID."');window.close();");

    if ($this->errmsg != '')
    {
        $tpl->assign('ERRMSG',$this->errmsg . "<br>");
    }
    else
    {
        $tpl->assign('ERRMSG',"");
    }
    $pid = @intval($this->get_var('pid'));

    if($this->get_var('from')=='') {
       if($this->get_var('did') == 45) {
          die('<script language="javascript">window.location.replace(\'?mod=rehab_medik_detail_inap&regpid='.$regpid.'&pid='.$pid.'&from=rehab&'.MYSID.'\');</script>');
       }
    }
    
    // disable page input
    if($this->is_orderable($base,$regpid) != 't')
    {       
        if(($regpid < $base->dbgetOne("select MAX(regpid) from regpatient where pid='$pid' and is_perjanjian ='f'"))&&($pid!=0))
        {
            $tpl->assign('DISABLE','onload="return disable_form(document.all);"');
        }
        else
        {
            $tpl->assign('DISABLE',$regpid.'-'.$rs->fields['max_regpid']);
        }
    }
    elseif($base->dbGetOne("SELECT bill_status FROM regpatient WHERE regpid=$regpid")=='2')
    {
        $tpl->assign('DISABLE','onload="return disable_form_confirm(document.all);"');
    }
    # s : myTask : konfirmasi kedatangan penunjang
    // elseif(intval($konfirm_id) == 0)
    // {
    //     $tpl->assign('DISABLE','onload="return disable_input_before_confirm(document.all);"');
    // }
    # e : myTask : konfirmasi kedatangan penunjang
    else
    {
        $tpl->assign('DISABLE','');
    }

    $sql = "SELECT a.*, CASE WHEN a.pid=0 THEN a.nama_bebas ELSE c.name_real END AS name_real,c.name_marga,d.name_formal,
                (SELECT nama FROM list_dokter_perawat e WHERE e.pid=a.doctor_id) AS nama_dokter,
                (SELECT f.class_name||', room '||g.room_prefix||' bed '||h.bed_nr 
         FROM hotel_class f,hotel_room g,hotel_bed h 
         WHERE f.hcid=g.hcid AND g.hrid=h.hrid AND h.hbid=a.current_bed_nr
        ) as namabed,
        (SELECT f.hcid 
         FROM hotel_class f,hotel_room g,hotel_bed h 
         WHERE f.hcid=g.hcid AND g.hrid=h.hrid AND h.hbid=a.current_bed_nr
        ) as hcid, 
         a.req_hcid 
            FROM regpatient a,person c, department d
            WHERE a.regpid='{$regpid}' AND a.pid=c.pid AND a.current_dept_nr=d.did";
            #echo $sql.'<br><br>';
    $rs = $base->dbquery($sql);

    if ($rs->EOF)
    {
        $this->tpl = $base->getMessagePage($base->getLang('Data registrasi pasien tidak ditemukan'));
        return;
    }
    $is_inp = $rs->fields['is_inpatient'];
    $ifirm_id = $rs->fields['ifirm_id'];
    // $hcid = $rs->fields['hcid'];
    $hcid = $this->get_patient_default_hcid($base, $regpid);
    
    //$pttid = @intval($this->get_var('pttid', $rs->fields['req_hcid']));
    $pttid = @intval($this->get_var('pttid', $hcid));
    // $ptiid = @intval($this->get_var('ptiid'));
    $rs->fields['hcid'] = @intval($rs->fields['hcid']);
        
    $from = $this->get_var('from');
    $did = $base->dbGetone("SELECT did from department where dept_code='cssd'");
    // $did = ($from == '')?@intval($this->get_var('did',23)):23;
    $doc_id = @intval($this->get_var('doc_id'));
    
    if($did == 0)
    {
            $did = $rs->fields['current_dept_nr'];  
            if($this->get_var('mod')=='tindakan_pasien_inap_penrek') $did=54;
    }           
    if($doc_id == 0) $doc_id = $rs->fields['doctor_id'];
    if($rs->fields['ifirm_id']!="" && !isset($this->P['Submit']) && $ptiid!='')
    {
        $bphid = 3;
        $excepted = $base->dbGetOne("SELECT ieid FROM insurance_exception WHERE bphid=$bphid AND ifirm_id=".$rs->fields['ifirm_id']." AND service_id=$ptiid");
        if($excepted!="")
        {
            $tdkname = $base->dbGetOne("SELECT d.name_short||':'||b.tdkname as tdk
                                        FROM poly_tdk_list b, poly_tdk_list_sub bb, poly_tdk_sub c,department d 
                                        WHERE b.ptiid = bb.ptiid AND bb.ptsid=c.ptsid AND c.did=d.did AND b.ptiid=$ptiid
                                        ORDER BY d.did");
            echo "<script language='javascript'>window.alert('".$base->getLang('Biaya Tindakan')." \"".$tdkname."\" tidak dijamin oleh Perusahaan/Asuransi');</script>";
        }                       
    }
        
    $onclick = "onChange=\"window.location.replace('?mod=tindakan_rehab_medik&did='+did.options[did.selectedIndex].value+'&c_vr=".$c_vr."&textarea_2=".$textarea_2."&pr=".$pr."&bp=".$bp."&bmi=".$bmi."&weight=".$weight."&height_2=".$height_2."&diagnosa_p=".$diagnosa_p."&diagnosa_a=".$diagnosa_a."&diagnosa_o=".$diagnosa_o."&diagnosa_s=".$diagnosa_s."&jmid=".$jmid."&regpid=".$regpid."&pid=".$pid."&".MYSID."');\" ";
    
    $onclick_tdk = "onChange=\"window.location.replace('?mod=tindakan_rehab_medik&c_vr=".$c_vr."&textarea_2=".$textarea_2."&pr=".$pr."&bp=".$bp."&bmi=".$bmi."&weight=".$weight."&height_2=".$height_2."&diagnosa_p=".$diagnosa_p."&diagnosa_a=".$diagnosa_a."&diagnosa_o=".$diagnosa_o."&diagnosa_s=".$diagnosa_s."&did='+did.options[did.selectedIndex].value+'&ptiid='+ptiid.options[ptiid.selectedIndex].value+'&jmid=".$jmid."&regpid=".$regpid."&pid=".$pid."&".MYSID."');\" ";

    $sql = "SELECT name_short,did FROM department where 
            1=1 AND is_inactive='f' AND is_del='f' AND did = $did
            --did NOT IN(17,5,15) 
            $sqlh ORDER BY name_formal DESC";
    $rs1 = $base->dbquery($sql);        
    if($this->get_var('did')==""){
        $did = $base->dbGetone("SELECT did from department where dept_code='cssd'");
    }else{
        $def_did = $this->get_var('did');
    }

    if($from == ''){
        $dept = $rs1->getMenu2('did',$did,false,0,0,"class=\"textbox\" style=\"width:280\" $onclick");
    }else $dept = $rs1->fields['name_short'];

    //echo $did;
    if ($did==5)$did=54;// tmp by ary req by dede
    $sql = "SELECT  tdkname,a.ptiid 
            FROM poly_tdk_list a, poly_tdk_list_sub aa,poly_tdk_sub b 
            where a.ptiid = aa.ptiid AND aa.ptsid=b.ptsid AND a.tdkname NOT LIKE 'PRO CHARGE%' and b.did=$did 
                    AND a.is_del='f'
            ORDER BY LOWER(tdkname)";
    $rs2 = $base->dbquery($sql);

    if ($did==54)$did=5;// tmp by ary req by dede
    
    if($rs2->EOF){
        $sql = "SELECT '--".$base->getLang('Tidak ada Tindakan')."--' as tdkname,-1 as ptiid";
        $rs2 = $base->dbquery($sql);
        $tdk = $rs2->getMenu2('ptiid',$ptiid,true,false,0,'class=textbox style="width:280"');
    }else{
        $tdk = $rs2->getMenu2('ptiid',$ptiid,true,false,0,"class=textbox style=\"width:280\" $onclick_tdk");
    }
        
        $sqt = "SELECT  tdkname,a.ptiid 
                FROM poly_tdk_list a, poly_tdk_list_sub aa,poly_tdk_sub b 
                where a.ptiid = aa.ptiid AND aa.ptsid=b.ptsid and b.did=$did 
                AND a.is_del='f'
                ORDER BY LOWER(tdkname)
                ";
        $rt = $base->dbQuery($sqt);

        $count_rowx = $rt->RecordCount();
        $count_row = round(@intval($count_rowx) / 2);
        $sisa_count_row = @intval($count_row) % 2;

        //echo "$count_rowx";
        if($rt->EOF)
        {
            $tpl->assign('rew','');
        }
        else{
            $no=1;
            while (!$rt->EOF) {

                $ptiid =$rt->fields['ptiid'];

                if($no<=$count_row)
                {
                    $tpl->assignDynamic('rew',array(
                        'ID' => $rt->fields['ptiid'],
                        'VNAMA' => $rt->fields['tdkname'],
                        ));
                    $tpl->parseConcatDynamic('rew');
                    if($count_rowx == 1)
                    {
                        $tpl->assignDynamic('rew2',array(
                            'ID' => "",
                            'VNAMA' => "",
                        ));
                        $tpl->parseConcatDynamic('rew2');
                        $tpl->assign("DISPLAY","none");
                    }
                }
                else
                {
                    $tpl->assignDynamic('rew2',array(
                        'ID' => $rt->fields['ptiid'],
                        'VNAMA' => $rt->fields['tdkname'],
                    ));
                    $tpl->parseConcatDynamic('rew2');
                }
                $no++;
                $rt->movenext();
            }
        }
        
        $doc_id = $rs->fields['doctor_id'];
        $doc_id2 = $rs->fields['doctor_id_k'];

        $nurse_id = $base->dbGetOne("SELECT did FROM department WHERE dept_code='cssd'");
        if($did!=$nurse_id) {
            $dok = $base->dbquery("select nama,pid from list_dokter_perawat where is_discharged='f' and is_dead='f'");      
            $list_doc = $dok->getMenu2('doc_id',$doc_id,false,false,0,'class=textbox');
            $list_doc2 = '';
        }
        else
        {
            $dok = $base->dbquery("select nama,pid from list_dokter 
                                    where is_discharged<>'t' and is_dead<>'t'
                                                    AND empid IN (
                                                          SELECT a.empid
                                                          FROM doctor_dept a
                                                               JOIN department b ON b.did=a.did AND b.dept_code='cssd'
                                                           )
                                    ORDER BY nama 
                                    "); 
            $list_doc = $dok->getMenu2('doc_id',$doc_id,false,false,0,'class=textbox');// . ' / ';
            
            $dok2 = $base->dbquery("select nama,pid from list_perawat  
                                    where is_discharged<>'t' and is_dead<>'t'
                                    ORDER BY nama                                       
                                            ");
            $list_doc2 = $dok2->getMenu2('doc_id2', $doc_id2, false, false, 0, 'class=textbox');

            
        }   


        // list kelas
        $sql = "(SELECT '".$base->getLang('TEST')."' as class_name,-1 as pttid) UNION SELECT a.class_name as class_name,b.pttid as pttid FROM hotel_class a,poly_tdk_tarif b WHERE a.hcid=b.hcid AND b.ptiid='$ptiid' AND b.tarif_tdk !='0' order by pttid  ";
        
        if($rs->fields['hcid']=='0')
        {       
            $sql = "SELECT a.class_name as class_name,b.pttid as pttid FROM hotel_class a,poly_tdk_tarif b WHERE a.hcid=b.hcid AND b.ptiid='$ptiid' AND b.hcid='0' AND b.tarif_tdk !='0' order by pttid  ";
        }
        else
        {
            $sql = "SELECT a.class_name as class_name,b.pttid as pttid FROM hotel_class a,poly_tdk_tarif b WHERE a.hcid=b.hcid AND b.ptiid='$ptiid' AND b.hcid!='0' AND b.tarif_tdk !='0' order by pttid  ";
        }
        $rs2 = $base->dbquery($sql);
        
        // ============== BEGIN LIST NEW CLASS =================== //
        if($rs->fields['is_inpatient']=='t')
        {
            $sq_class="SELECT A.class_name,A.hcid FROM hotel_class A WHERE A.hcid!='0'";
            $rs_class=$base->dbquery($sq_class);
            $kls = $rs_class->getMenu2('pttid',$pttid,true,false,0,'class=textbox  id="kelas" onchange=kosong();');
        }
        else
        {
            $sq_class="SELECT A.class_name,A.hcid FROM hotel_class A WHERE A.hcid='0'";
            $rs_class=$base->dbquery($sq_class);
            $kls = $rs_class->getMenu2('pttid',$pttid,true,false,0,'class=textbox id="kelas"  onchange=kosong();');                             
        }
        
        $vnama = (@intval($pid)==0) ? $rs->fields['nama_bebas'] : $rs->fields['name_real'];
        if($from == '') $obat = '';
        else $obat = '<input type="button" name="button" value="'.$base->getLang('Pmk Obat dan Alkes').'" class="buttons"  onClick="popFullScreen(\'?mod=patient_obat&c_vr='.$c_vr.'&textarea_2='.$textarea_2.'&weight='.$weight.'&height_2='.$height_2.'&pr='.$pr.'&bp='.$bp.'&bmi='.$bmi.'&diagnosa_p='.$diagnosa_p.'&diagnosa_a='.$diagnosa_a.'&diagnosa_o='.$diagnosa_o.'&diagnosa_s='.$diagnosa_s.'&regpid='.$regpid.'&pid='.$pid.'&'.MYSID.'\');return false;">';

        $vtub = '<input name="is_tub" type="checkbox" id="is_tub" value="t">';
        // by kel mengenai masalah tarif paket gitu
        if($ptiid!=0) {
        $sqp = "select b.ptiid,a.regpid
        from regpatient a
        inner join regpatient_package b on (b.regpid=a.regpid)
        where a.regpid = " . $regpid;
        $rp = $base->dbQuery($sqp);
        if($rp->EOF) {
        $tpl->assign('none_paket', 'none');
        } else {        
        $sqpa = " select '' as tdkname, 0 as ptiid 
                    union all
                    select a.tdkname,a.ptiid
                    from poly_tdk_list a
                        JOIN poly_tdk_list_sub aa ON a.ptiid = aa.ptiid
                        inner join poly_tdk_sub b on (b.ptsid=aa.ptsid)
                        inner join poly_tdk_cost c on (c.ptiid=a.ptiid and c.bphid=21)
                    where b.did=0 and c.bill_id = " . $ptiid;
        $rpa = $base->dbQuery($sqpa);
        
        $tpl->assign(array(
        'none_paket'    =>  '',
        'PKT'           =>  $base->getLang('paket') .' : ',
        'VPKT'          =>  $rpa->getMenu2('paket_id', $this->get_var('paket_id', 0), false, false, 0, 'class="textbox"'),
        ));
        }
        $tpl->assign('none_paket', 'none');
    }else{
        $tpl->assign('none_paket', 'none');
    }
  // by kel mengenai masalah tarif paket gitu
  
    //B:cv 06-10-14
    $rs_dpjp = $base->dbquery("SELECT b.nama,b.pid,COALESCE(c.is_nurse,'f') is_nurse
                FROM doctor_dept a,list_dokter b, person c  
                WHERE a.did in ($did) AND b.empid=a.empid 
                    AND b.is_dead='f' 
                    AND b.is_discharged='f' 
                    AND b.pid = c.pid 
                    AND COALESCE(c.is_nurse,'f') = 'f'
                GROUP BY b.nama,b.pid,COALESCE(c.is_nurse,'f')
                ORDER BY b.nama");
    $list_dpjp = $rs_dpjp->getMenu2('doc_dpjp',$doc_dpjp,true,false,0,'class="textbox" id="doc_dpjp"');
    //E:cv


        $sql_terapis = $base->dbquery("SELECT a.name_real,(a.pid)::TEXT as pid,b.is_discharged,a.is_doctor,a.is_nurse, b.empid,c.did,d.name_formal
                                        FROM person a,emp b,doctor_dept c,department d
                                        WHERE a.pid=b.pid AND c.did = d.did  AND b.is_discharged='f'  AND b.empid=c.empid AND c.did=$did ORDER BY a.name_real ");
        $list_terapis = $sql_terapis->getMenu2('terapis', $terapis, false, false, 0, 'class=textbox');  
    
    $tpl->assign(array(
    'MESIN'             =>$base->getLang('Mesin'),
    'CATPER'            =>$base->getLang('Cat.').'<br/>'.$base->getLang('Rawat'),
    'Anda_Tidak_Bisa_Input_Data_Untuk_Registrasi_Pasien_yang_Lalu' => $base->getLang('Anda Tidak Bisa Input Data Untuk Registrasi Pasien yang Lalu'),
    'Apakah_Anda_Yakin' =>$base->getLang('apakah anda yakin'),
    'OBAT'              =>  $obat,
    'VDISP_HEADER'      => ($rs->fields['is_inpatient']=='t')?'none':'',
    'NOREG'             => $this->get_admit_id($rs->fields['regpid']),
    'NRM'               => $this->get_medical_record_id($rs->fields['pid']),
    'NAME_UNIT'         => ($rs->fields['name_formal'] =='Hotel Service')? $base->getLang('Rawat Inap'): $rs->fields['name_formal'],
    'NAME_REAL'         => $vnama,
    'NAME_FAMILY'       => (@intval($pid)==0) ? '' : $rs->fields['name_marga'],
    'RUANG'             => $rs->fields['namabed'],
    'DOCTOR_ID'         => $rs->fields['doctor_id'],
    'IS_SUB'            => ($from == '')?'<input name="is_subspecialist" type="checkbox" id="is_subspecialist" value="t">':'',
    'VTUB'              => '[FOC]',
    'TUB'               => $vtub,
    'PIL_DOK'           =>($from == '')?$list_doc:'Dokter Jaga <br>'.$list_doc,
    'PIL_DOK2'          =>($from == '')?$list_doc2:'Dokter Konsultan <br>'.$list_doc2,
    'PIL_TERAPIS'       =>$list_terapis,
    'VDEPT'             =>$dept,
    'VTINDAK'           => $tdk,
    'VCLASS'            =>$kls,
    'REGPID'            => $regpid,
    'JMID'              => $jmid,
    'PID'               => $this->get_var('pid'),
    'SID'               => MYSID,
    'NAME_DOKTER'       => $rs->fields['nama_dokter'],
    'STATUS'            => 'Konfirmasi BIlling',#"Status",
    //add cv
    'CB_DPJP'           => $list_dpjp,
    'Penanggung Jawab'  => $base->getLang('Dokter Penanggung Jawab'),
    'Pemeriksa'         => $base->getLang('Pemeriksa'),
    'Terapis'         => $base->getLang('Terapis'),
    'VTGL'              => date('d-m-Y'),
    'SID'               => MYSID
    //end cv 
    ));

    $sql_new = "SELECT a.cssdtid, a.ptiid, a.tgl_tindakan, b.tdkname, c.tarif_tdk as tarif
                       , c.cost_dr, d.class_name
                      , a.is_confirmed
                       , (CASE WHEN a.doctor_id!=0 THEN y.name_real ELSE '-' END) as doctor_name
                       , a.paket_parent_cssdtid
                       , a.jml_tdk_paket
                       , a.diagnosa
                       , a.mapid,a.jumlah
                FROM cssd_tindakan_list a            
                     JOIN poly_tdk_list b ON b.ptiid=a.ptiid
                     JOIN poly_tdk_tarif c ON c.pttid=a.pttid
                     JOIN hotel_class d ON d.hcid=c.hcid
                     LEFT JOIN person y ON a.doctor_id = y.pid
                WHERE a.regpid=$regpid AND COALESCE(a.cssdoid, 0) = ".$jmid."
                 ORDER BY a.cssdtid ASC";    
     //echo "<pre>$sql_new</pre>";
    $rs = $base->dbquery($sql_new);
    $this->_fill_static_tindakan($base,$tpl);
    
    $tpl->assign('SPLC', ($from == '')?'Subspecialist':'');
    $p = new TeraNavbar($base);
    $rs = $base->dbquery($sql_new);
    $tpl->assign('PREVNEXT',$l);

    if ($rs->EOF)
    {
        $tpl->assign(array('row'=>'','HAPUS'=>''));
        $tpl->assign('IS_TUB','');
    }else{
        $tpl->assign(array(
        'HAPUS'       =>  "<input class='btn btn-small btn-default' type=\"submit\" value=\"".$base->getLang('Hapus')."\" class=\"buttons\" name=\"Hapus\">",
        // 'HAPUS'     =>  "<input class='btn btn-small btn-default' type='button' value='Hapus' class='buttons' name='Hapus' onclick=\"otorisasi('{$idhapus}');\" />",//edit cv 191214
        'IS_TUB'    =>  " <input type=\"button\" value=\" [ FOC ] \" class=\"buttons\" name=\"FOC\" onClick=\"istub(this.form, $regpid, $pid);\">"
        ));
    }
    while (!$rs->EOF)
    {       
        $pakpar = $rs->fields['paket_parent_cssdtid'];
        $counter_paket = '';
        $nama_kelas = ($rs->fields['pttid'] !='')? $base->dbgetOne("select  a.class_name from hotel_class a,poly_tdk_tarif b where a.hcid=b.hcid and b.pttid=".$rs->fields['pttid'].""):"Standar";                      
        $sqn = "select c.name_formal
                from poly_tdk_list a,poly_tdk_list_sub aa, poly_tdk_sub b, department c
                where a.ptiid = aa.ptiid AND aa.ptsid=b.ptsid and b.did=c.did
                      and a.ptiid=".$rs->fields['ptiid'];   
        $vdep = '( '.$base->dbGetOne($sqn).' )';
        // subspecialist    
        if($rs->fields['is_subspecialist'] == 't') { 
            $persen_subspecialist = $base->dbGetOne("SELECT ROUND(data::numeric,2) FROM configs_rs WHERE confname='sub_specialist_prosentase'");
            if(($persen_subspecialist=='') || ($persen_subspecialist<=0)) $persen_subspecialist = 0.25;             
            $rs->fields['tarif'] = round($rs->fields['tarif'] * (1 + $persen_subspecialist),-2); 
        } else {
            $rs->fields['tarif'] = $rs->fields['tarif'];    
        }

        if($rs->fields['is_malam']!='t') {
            $jm = ($rs->fields['doctor_share'] / 100) * ($rs->fields['tarif']);
        } else {
            $jm = ($rs->fields['doctor_share_m'] / 100) * ($rs->fields['tarif']);
        }
        //echo '('.$rs->fields['doctor_share_m'].' / 100) * '.$rs->fields['tarif'].' = '.$jm.'<br>';
        if($rs->fields['is_tub']=='f') {                
            $jrs = round(@intval($rs->fields['tarif'] - $jm),-2);           
            $jdk = 0;
        } else {                            
            $jrs = round(@intval($rs->fields['tarif'] - $jm),-2);           
            $jdk = round(@intval($rs->fields['tarif'] - $jrs),-2);              
        }       
    
        if (preg_match("/usg/i", $rs->fields['tdkname']))
            $tindakan_pasien = '<a href="?mod=cssd_noheader&cmd=medical_usg_notes&cssdtid='.$rs->fields['cssdtid'].'&pid='.$pid.'&regpid='.$regpid.'&'.MYSID.'" onClick="NewWindow(this.href, \'usg_notes\', 900, 800, \'yes\');return false;">' . $rs->fields['tdkname'] . '</a>';
        else
            $tindakan_pasien = $rs->fields['tdkname'];
        
        if($rs->fields['ptsid']==30) $rs->fields['nama_dokter'] = $rs->fields['nama_dokter'] . ' / ' . $this->_get_doctor_name($base, $rs->fields['dokter_id_k']);
        else $rs->fields['nama_dokter'] = $rs->fields['nama_dokter'];
        
        if ($rs->fields["is_confirmed"]=='t')
        {
            $confm = "Confirmed";
            $is_confirm = "yes";
        }
        else
        {
            $location = "?mod=cssd_noheader&cmd=medical_treatment_confirm_cssd";
            $location .= "&desc=".$rs->fields['tdkname'];
            $location .= "&jmid=".$jmid;
            $location .= "&pid=".$pid;
            $location .= "&regpid=".$regpid;
            $location .= "&billid=".$rs->fields['cssdtid'];
            $location .= "&tarif=".$rs->fields['tarif'];
            
            $confm = "<input type=\"buttons\" style=\"color:white;background:#a90329;border:none;cursor:pointer;padding:4px 10px;border-radius:2px;text-transform:uppercase;font-size:.7em;letter-spacing:2px;\" value=\"Confirm\" id=\"confirmed\" />";
            $confm .= "<input type=\"hidden\" value=\"{$location}\" id=\"location\" />";
            $is_confirm = "no";
        }
        
        // cek kalo paket, order nya itu tindakan yang keberapa
        if($rs->fields['paket_parent_cssdtid']!='')
        {
            $counter_paket = $base->dbgetone("SELECT COUNT(cssdtid) 
                                              FROM cssd_tindakan_list 
                                              WHERE paket_parent_cssdtid = ".$rs->fields['paket_parent_cssdtid']."
                                                    AND cssdtid <> paket_parent_cssdtid
                                                AND tgl_tindakan <= '".$rs->fields['tgl_tindakan']."'");
            $dis_hapus='';
            $jml_cssdtid = $base->dbgetone("SELECT COUNT(cssdtid) FROM cssd_tindakan_list WHERE paket_parent_cssdtid = {$rs->fields['cssdtid']}");
            if(($rs->fields['cssdtid'] == $rs->fields['paket_parent_cssdtid']) and ($jml_cssdtid>1))
            {
                $dis_hapus=' disabled=true; ';
            }
        }
        else
        {
            $counter_paket = '';
        }
        
        if($rs->fields['paket_parent_cssdtid']!=''){
                if($rs->fields['jml_tdk_paket'] > 0)
                    $ket = '<br><strong>[PAKET='.$rs->fields['jml_tdk_paket'].']</strong>';
                else
                    $ket = '<br/>('.$base->getLang('Tindakan ke ').' : '.$counter_paket.')';
        }else{
            $ket='';
        }
        
        $catmed = '<a href="?mod=tindakan_rehab_medik&cmd=rehab_medik_catper&jmid='.$jmid.'&pid='.$pid.'&regpid='.$regpid.'&cssdtid='.$rs->fields['cssdtid'].'" onclick="NewWindow(this.href,\'cat_perawat\',870,400,\'n\');return false;"><img src="images/data_medis.gif" title="'.$base->getLang('Catatan Perawatan').'" width="16" height="16" border="0" align="absmiddle"></a>';    

        if ($rs->fields['mapid'] == '')
        {
            $img_mesin = '<a href="?mod=tindakan_rehab_medik&cmd=rehab_medik_mesin&jmid='.$jmid.'&pid='.$pid.'&regpid='.$regpid.'&cssdtid='.$rs->fields['cssdtid'].'" onclick="NewWindow(this.href, \'cat_perawat\', 800, 300, \'n\');return false;"><img src="images/icons/modules/operasi.png" title="'.$base->getLang('Tambah Penggunaan Mesin').'" width="16" height="16" border="0" align="absmiddle"></a>';
        }
        else
        {
            /*$img_mesin = '<a href="?mod=tindakan_rehab_medik&cmd=rehab_medik_mesin&jmid='.$jmid.'&pid='.$pid.'&regpid='.$regpid.'&cssdtid='.$rs->fields['cssdtid'].'" onclick="NewWindow(this.href, \'cat_perawat\', 870, 400, \'n\');return false;">
                            '.$this->_get_combo_alat_penunjang ($base, 3, $rs->fields['mapid'], true, 5).'
                        </a>';*/

        $data_mapid = explode('|',$rs->fields['mapid']);
        $img_mesin = '<a href="?mod=tindakan_rehab_medik&cmd=rehab_medik_mesin&jmid='.$jmid.'&pid='.$pid.'&regpid='.$regpid.'&cssdtid='.$rs->fields['cssdtid'].'" onclick="NewWindow(this.href, \'cat_perawat\', 870, 400, \'n\');return false;">';
        foreach($data_mapid as $k=>$v)
        {
          $img_mesin .= $this->_get_combo_alat_penunjang ($base, 3, $v, true, 5).'<br>';
        }
        $img_mesin .= "</a>";

        }
            
        $tpl->assignDynamic('row',array(
        'TUB' => ($rs->fields['is_tub']=='f')?'<font color=red><b>&nbsp;[ FOC ]</b></font>':'',
        'VBG'=>($rs->fields['is_subspecialist']=='f')?'#DEE0E0':'#EFEEFD',
        //'KDID'        => $rs->fields['kdid'], 
        'CONFM' => $confm,
        'ISCONFM' => $is_confirm,
        'TARIF' => $rs->fields['tarif'],                                    
        'REGPID'    => $regpid,
        'VDOKTER'   => $rs->fields['doctor_name'],  
        'DATE'      => $d->dbtstamp2string($rs->fields['tgl_tindakan']),
        //'ACT'     => '&nbsp;' . $rs->fields['tdkname'].' '.$vdep,
        'ACT'       => $tindakan_pasien.$ket,
        'QTY'   => $rs->fields['jumlah'],  
        'NOTE'      => '&nbsp;' . $rs->fields['diagnosa'],
        'DIS_DEL'   => $dis_hapus,
        'VCATATAN_MEDIS'        => $catmed,
        
        'VKELAS'    => $rs->fields['class_name'],//$nama_kelas,
        'TIME'      => $rs->userTimeStamp($rs->fields['tgl_tindakan'],'H:i'),
        'VDEL'      => $rs->fields['cssdtid'],
        'VT'        => $this->format_money($base,$rs->fields['tarif']),//$this->format_money($base,$rs->fields['tarif']),
        'JDK'       => $this->format_money($base,$rs->fields['cost_dr']),//$this->format_money($base,$jdk),
        'JRS'       => $this->format_money($base,$rs->fields['sales_rs']),//$this->format_money($base,$jrs),
        'DOK_K'     => ($rs->fields['dokter_id_k'] == '')?'-':$this->_get_doctor_name($base, $rs->fields['dokter_id_k']),
        //'VCATPER' =>$catper,
        //'IMG_MESIN'   =>$img_mesin,
        'VMESIN'        => $img_mesin,
        'SID'       => MYSID
        ));         
        $tpl->parseConcatDynamic('row');
        $rs->moveNext();
        $confm ="";
    }
            
        
        $readonly =($pid==0)?'readonly="readonly"':'';
        $tpl->assign(array(
        'TAMBAHTINDAKANBARU'=> $base->getLang('Tambah Tindakan Baru'),
        'DAFTARPAKET'       => $base->getLang('Daftar Paket Yang Masih Aktif'),
        'NAMAPAKET'         => $base->getLang('Nama Paket'),
        'AKSI'              => $base->getLang('Fungsi'),
        'DISPADDPAKET'      => '',//($counter_paket > 0) ? 'style="display:none"' : '',
        'PKT'               => '<font color="red">'.$base->getLang('Isi Jumlah Tindakan Jika Paket').'</font>',
        'JUMLAHTINDAKAN'    => $base->getLang('Jumlah Tindakan').' : '.'<input type="text" name="jmltdkpaket" value="" size="3" '.$readonly.'>',
        ));
        
        /*LoadClass('modules.person.patient.tindakan_pasien_inap');
        $mt = new tindakan_pasien_inap($base,'do_nothing');
        $tpl->assign('TAMBAHAN', $mt->sub_medical_treatment_add($base),'template');*/
        LoadClass('modules.penggunaan_obat');
        $mt = new penggunaan_obat($base,'do_nothing');
        
        $mt->Q['from'] = 'rehab';
        $mt->Q['page'] = 'consumable';
        $mt->Q['regpid'] = $regpid;
        $mt->Q['pid'] = $pid;
        $mt->Q['mod'] = 'patient_obat_menu';
        $mt->Q['jmid'] = $jmid;
        /*
        $this->Q['from'] = 'rehab';
        $this->Q['page'] = 'consumable';
        $this->Q['regpid'] = $regpid;
        $this->Q['pid'] = $pid;
        $this->Q['mod'] = 'patient_obat_menu';*/
        
        //cek rajal bukan
        $sqlCRI = "SELECT is_inpatient FROM regpatient 
        WHERE regpid='$regpid'";
        $resCRI = $base->dbquery($sqlCRI);
        $cekCRI = $resCRI->fields['is_inpatient'];
        
        $tpl->assign('TAMBAHAN1', $mt->sub_penggunaan_obat_list($base),'template');
        $tpl->assign('TAMBAHAN2', $mt->sub_penggunaan_obat_list_not_billed($base),'template');
        
        if($cekCRI=='f'){
            $tpl->assign('TAMBAHAN3', '','template');
            $tpl->assign('TAMBAHAN4', '','template');
        }else{
           // $tpl->assign('TAMBAHAN3', $mt->sub_daily_dose_list($base),'template');
            //$tpl->assign('TAMBAHAN4', $mt->sub_penggunaan_obat_list_apotik($base),'template');
            $tpl->assign('TAMBAHAN3','','template');
            $tpl->assign('TAMBAHAN4','','template');
        }
        //$tpl->assign('TAMBAHAN4', $this->sub_patient_obat_ip_menu($base),'template');
        
    $this->tpl = $tpl;      

  }/*}}}*/

  function sub_tambah_tindakan_act($base)
    {
        // if($_SESSION['userdata']->pid=='1') $base->db->debug = true;

        $doctor_id = $this->get_var('doctor_id');
        $regpid = $this->get_var('regpid');
        $pid=$this->get_var('pid');
        //$tm = $this->get_var('thn').'-'.$this->get_var('bln').'-'.$this->get_var('tgl').' '.$this->get_var('waktu');
        $tm = $this->get_var('tgl').' '.$this->get_var('waktu');
        $doc_id=$this->get_var('doc_id');
        $jmltdkpaket = $this->get_var('jmltdkpaket',null);
        $jmid = $this->get_var('jmid');
        $user_id = $this->S['userdata']->pid;
        
        if($doc_id=='')
            die("<script>alert('HARAP MEMILIH DOKTER');window.location.replace('?mod=cssd_noheader&cmd=tambah_tindakan&jmid=".$jmid."&regpid=".$regpid."&pid=".$pid."');</script>");
        
        $ptiid=$this->get_var('ptiid');
        $qty=$this->get_var('qty');
        $pttid=$this->get_var('pttid'); 
        
        //B : cp
        $terapis = $this->get_var('terapis','');

        /*$doc_dpjp = $this->get_var('doc_dpjp','');
        if($doc_dpjp=='')
            die("<script>alert('HARAP MEMILIH DOKTER PENANGGUNG JAWAB !');window.location.replace('?mod=tindakan_rehab_medik&jmid=".$jmid."&regpid=".$regpid."&pid=".$pid."');</script>");
        //E : cp*/
        
        // var_dump($ptiid);
        $sql = "SELECT * FROM cssd_tindakan_list WHERE 1=2";
        $rs = $base->dbquery($sql);
        $tm = $rs->UserTimeStamp($tm);

        $base->db->beginTrans();
        
        
        //die('stop'.$sql);
        if ($tm == '') $tm = date('Y-m-d H:i',time());
        
        $periode_date = $this->_get_tanggal_periode_tarif($base,$regpid,$tm);
        
        $pttid = ($this->get_var('pttid') !='-1')? $this->get_var('pttid'): '';  // ini adalah HCID
                
        if($this->get_var('Submit') !='')
        {
            if ($jmid == 0) {
                $jmid                   = $base->dbGetOne("SELECT nextval('cssd_order_cssdoid_seq')");
                $record2['cssdoid']     = $jmid;
                $record2['regpid']      = $regpid;
                $record2['did']         = $base->dbGetOne("SELECT current_dept_nr FROM regpatient WHERE regpid = $regpid");
                $record2['modify_id']   = $user_id;
                $record2['create_id']   = $user_id;
                $record2['tgl_order']   = $tm;
                $record2['tester_id']   = $base->dbGetOne("SELECT doctor_id FROM regpatient WHERE regpid = $regpid");
                $record2['status']      = 'f';
                // $record2['consul_ordered'] = implode("|", $this->get_var('consul_ordered'));

                $sql = "select * from cssd_order where 1=2";
                $rs = $base->dbquery($sql);
                $sql_loc = $base->db->getInsertSql($rs,$record2);
                $rs_loc = $base->dbquery($sql_loc);
            }

            // ============= BEGIN CEK UNTUK POLY TDK LIST ================== //
            
            $cek_fgid_pasien="SELECT B.fgid 
                              FROM regpatient A, insurance_firm B 
                              WHERE A.ifirm_id = B.ifirm_id 
                                    AND A.pid='$pid' 
                                    AND A.regpid='$regpid'";
            $fgid_=$base->dbGetOne($cek_fgid_pasien);
            
            if($fgid_== NULL)
                $fgid_=1;
            else
                $fgid_=$fgid_;
            
            $cek_id_doc="SELECT A.ttid FROM person A WHERE A.pid='$doc_id'";
            $ttid_2=$base->dbGetOne($cek_id_doc);
            if($ttid_2=='') $ttid_2=1;
            
             $pttid_new = array();
             $x = 0;            
                // var_dump($ptiid);
            foreach($ptiid as $k => $v) {
            $sql_cek_="SELECT A.pttid 
                        FROM poly_tdk_tarif A 
                        WHERE A.hcid='$pttid' 
                              AND A.ptiid='$v'
                              --AND A.ptiid='$ptiid' 
                              AND A.ttid='$ttid_2' 
                              AND A.fgid='$fgid_'
                              AND periode_start <= '".$periode_date."' 
                              AND is_active ='t' 
                              AND tarif_tdk > 0 
                        ORDER BY periode_start DESC 
                        LIMIT 1";
            $pttid_new=$base->dbGetOne($sql_cek_);
            
            // kalau tarif kosong coba cek group tarif umum
            if($pttid_new=='')
            {
                $sql_cek_="SELECT A.pttid 
                            FROM poly_tdk_tarif A 
                            WHERE A.hcid='$pttid' 
                                  AND A.ptiid='$v' 
                                  --AND A.ptiid='$ptiid' 
                                  AND A.ttid='$ttid_2' 
                                  AND A.fgid='1'
                                  AND periode_start <= '".$periode_date."' 
                                  AND is_active ='t' 
                                  AND tarif_tdk > 0 
                            ORDER BY periode_start DESC 
                            LIMIT 1";
                $pttid_new=$base->dbGetOne($sql_cek_);
            }
            
            // kalau masih kosong juga batal input
            if($pttid_new=='')
            {   
                    $base->db->rollbackTrans();
                    $tdk_name = $base->dbGetOne("SELECT tdkname FROM poly_tdk_list WHERE ptiid=$v");
                    die('<script language="javascript">alert(\''.$base->getLang('Tindakan '.$tdk_name.' Belum Ada Tarif').'\');window.location.replace(\'?mod=cssd_noheader&cmd=tambah_tindakan&regpid='.$regpid.'&pid='.$pid.'&jmid='.$jmid.'&'.MYSID.'\');</script>');
            }
            
            $record['pttid'] = $pttid_new;
            
            // ============== END CEK UNTUK POLY TDK LIST ================== //

            // echo $qty[$v];
                            
            $rec3['tgl_tindakan'] = $tm;
            //$rec3['ptiid'] = $this->get_var('ptiid');
            $rec3['ptiid'] = $v;
            $rec3['regpid'] = $this->get_var('regpid');
            $rec3['doctor_id'] = ($this->get_var('doc_id') == '')?0:$this->get_var('doc_id');
            $rec3['doctor_id_k'] = $this->get_var('doc_id2');
            $rec3['terapis'] = ($terapis == '')?0:$terapis;
            $rec3['diagnosa'] = $this->get_var('diagnosa');
            $rec3['is_subspecialist']=$this->get_var('is_subspecialist','f');
            $rec3['create_id'] = $_SESSION['userdata']->pid;
            $rec3['modify_id'] = $_SESSION['userdata']->pid;
            $rec3['is_tub'] = $this->get_var('is_tub','n');
            $rec3['paket_id'] = $this->get_var('paket_id');
            $rec3['status'] = 'cssd'; // untuk membedakan bahwa ini dari cssd       
            $rec3['cssdoid'] = $jmid;
            $rec3['pttid'] = $pttid_new;
            $rec3['jumlah'] = $qty[$v];
            #$rec3['doctor_id'] = ($doc_dpjp == '')?0:$doc_dpjp;//add cv 07-10-14
            
            $base->kcfg['soft_error'] = true;
            $base->db->beginTrans();
                
            $rs_hemotdk = $base->dbquery("SELECT * FROM cssd_tindakan_list WHERE 1=2");
            $xcssdtid = $base->dbgetone("SELECT nextval('cssd_tindakan_list_cssdtid_seq')");
            $rec3['cssdtid'] = $xcssdtid;
            $rec3['cssdoid'] = $jmid;
            
            if($jmltdkpaket > 1){           
                $rec3['cssdtid'] = $xcssdtid;
                $rec3['paket_parent_cssdtid'] = $xcssdtid;
                $rec3['jml_tdk_paket'] = $jmltdkpaket;
                $rec3['is_paket'] = 't';                
            }
            
            $sql = $base->db->getInsertSQL($rs_hemotdk,$rec3);
            $rs_hemo = $base->dbquery($sql);    

          $cek_konfirm = 't';   

      # if ( !$ifirm_id )
      /* e : myTask : konfirmasi kedatangan penunjang */
      if ( strtolower($cek_konfirm) == 't' )
      {
                $cssdtid = $xcssdtid;
                $desc = $base->dbGetOne("SELECT tdkname FROM poly_tdk_list WHERE ptiid=".$v);
                 $pttid_row = $pttid_new;

                // cek pasien masih bisa di tambahin bill atau tidak
                $cek_orderable = $this->is_orderable($base,$regpid);            
                
                if($cek_orderable== false)
                {
                    die("<script>alert('".$base->getLang("Tidah dapat di konfirmasi karena pasien sudah dikeluarkan atau dikonfirmasi oleh bagian keuangan.")."');window.location.replace('?mod=cssd_noheader&cmd=tambah_tindakan&jmid=".$jmid."&pid=".$pid."&regpid=".$regpid."&".MYSID."');</script>");
                }

                if($regpid=='')
                    $use_skb = 'f';
                else
                    $use_skb = $base->dbgetone("SELECT is_use_skb(".$regpid.")");       
                
                if($use_skb == '') $use_skb = 'f';
                
                if($pttid_row!='') // jika ada id tarif
                {
                    $rs_tarif = $base->dbquery("SELECT ptiid, coalesce(cost_dr,0) as cost_dr, coalesce(cost_jp,0) as cost_jp, 
                                                        coalesce(cost_other,0) as cost_other, coalesce(sales_rs,0) as sales_rs,
                                                        coalesce(sales_bahp,0) as sales_bahp, coalesce(kso,0) as kso,
                                                        skb, periode_id
                                                FROM poly_tdk_tarif 
                                                WHERE pttid = ".$pttid_row);            
                    $ptiid = $rs_tarif->fields['ptiid'];
                    $periode_id = $rs_tarif->fields['periode_id'];
                    $cost_dr = $rs_tarif->fields['cost_dr']*$qty[$v];
                    $cost_jp = $rs_tarif->fields['cost_jp'];
                    $sales_bahp = $rs_tarif->fields['sales_bahp'];
                    $cost_other = $rs_tarif->fields['cost_other'];
                    $sales_rs = $rs_tarif->fields['sales_rs']*$qty[$v];
                    $skb = $rs_tarif->fields['skb'];
                    $kso = $rs_tarif->fields['kso'];
                    
                    $tarif = $cost_dr + $sales_rs;
                }
                else
                    $tarif = 0;
                    
                if($tarif > 0) //jika ada tarif
                {   
                   
                    
                    $is_inpatient = $base->dbgetone("SELECT is_inpatient FROM regpatient WHERE regpid = ".$regpid);
                    $ifirm_id = $base->dbgetone("SELECT ifirm_id FROM regpatient WHERE regpid = ".$regpid);
                    
                    $is_consul = $base->dbgetone("SELECT b.is_konsul FROM cssd_tindakan_list a, poly_tdk_list b WHERE a.ptiid = b.ptiid AND a.cssdtid = ".$cssdtid);
                    $did = $base->dbgetone("SELECT did FROM department WHERE dept_code ='cssd'");
                    
                    if($is_inpatient=='t')
                    {
                        if($is_consul=='t')
                        {
                            $coaid = $base->dbgetone("SELECT coaid FROM department_coa WHERE did = $did AND mytype = 'consult_in'");
                            $coaid_cost     = $base->dbgetone("SELECT coaid_cost FROM department_coa WHERE did = $did AND mytype = 'consult_in'");
                            $coaid_charges  = $base->dbgetone("SELECT coaid_provision FROM department_coa WHERE did = $did AND mytype = 'consult_in'");
                            $konsultasi = 'Konsultasi';
                        }
                        else
                        {
                            $coaid = $base->dbgetone("SELECT coaid FROM department_coa WHERE did = $did AND mytype = 'treatment_in'");
                            $coaid_cost     = $base->dbgetone("SELECT coaid_cost FROM department_coa WHERE did = $did AND mytype = 'treatment_in'");
                            $coaid_charges  = $base->dbgetone("SELECT coaid_provision FROM department_coa WHERE did = $did AND mytype = 'treatment_in'");
                            $konsultasi = 'Treatment';
                        }
                        
                        $coaid_cost_jp      = $base->dbgetone("SELECT coaid FROM department_coa WHERE did = $did AND mytype = 'jp_in'");
                        $coaid_cost_other   = $base->dbgetone("SELECT coaid FROM department_coa WHERE did = $did AND mytype = 'other_in'");
                        $coaid_sales_bahp   = $base->dbgetone("SELECT coaid FROM department_coa WHERE did = $did AND mytype = 'bahp_in'");
                    }
                    else
                    {
                        if($is_consul=='t')
                        {
                            $coaid = $base->dbgetone("SELECT coaid FROM department_coa WHERE did = $did AND mytype = 'consult_out'");
                            $coaid_cost     = $base->dbgetone("SELECT coaid_cost FROM department_coa WHERE did = $did AND mytype = 'consult_out'");
                            $coaid_charges  = $base->dbgetone("SELECT coaid_provision FROM department_coa WHERE did = $did AND mytype = 'consult_out'");
                            $konsultasi = 'Konsultasi';
                        }
                        else
                        {
                            $coaid = $base->dbgetone("SELECT coaid FROM department_coa WHERE did = $did AND mytype = 'treatment_out'");
                            $coaid_cost     = $base->dbgetone("SELECT coaid_cost FROM department_coa WHERE did = $did AND mytype = 'treatment_out'");
                            $coaid_charges  = $base->dbgetone("SELECT coaid_provision FROM department_coa WHERE did = $did AND mytype = 'treatment_out'");
                            $konsultasi = 'Treatment';
                        }
                        
                        $coaid_cost_jp      = $base->dbgetone("SELECT coaid FROM department_coa WHERE did = $did AND mytype = 'jp_out'");
                        $coaid_cost_other   = $base->dbgetone("SELECT coaid FROM department_coa WHERE did = $did AND mytype = 'other_out'");
                        $coaid_sales_bahp   = $base->dbgetone("SELECT coaid FROM department_coa WHERE did = $did AND mytype = 'bahp_out'");
                    }
                    
                    if($coaid=='')
                    {
                        die("<script>alert('COA untuk ".$konsultasi." belum di set');window.location.replace('?mod=tindakan_pasien_inap&pid=".$pid."&regpid=".$regpid."&".MYSID."');</script>");
                    }
                    
                    $tgl_tindakan = $base->dbGetOne("SELECT x.tgl_tindakan FROM cssd_tindakan_list x WHERE x.cssdtid =  $cssdtid");
                    $rec["regpid"] = $regpid;
                    $rec["bill_id"] = $cssdtid;
                    $rec["doctor_id"] = $doctor_id;
                    $rec["description"] = $desc.$ket;
                    $rec["bphid"] = 52;
                    $rec["amount"] = number_format($tarif,0,'','');
                    $rec["numcount"] = number_format($qty[$v],0,'','');
                    if($use_skb == 't')
                        $rec["skb_amount"] = number_format($skb,0,'','');
                    else
                        $rec["skb_amount"] = 0;
                        
                    $rec["cost_dr"] = number_format($cost_dr,0,'','');
                    $rec["cost_jp"] = number_format($cost_jp,0,'','');
                    $rec["sales_bahp"] = number_format($sales_bahp,0,'','');
                    $rec["cost_other"] = number_format($cost_other,0,'','');
                    $rec["sales_rs"] = number_format($sales_rs,0,'','');
                    $rec["real_amount"] = number_format($tarif,0,'','');
                    $rec["cost_dr_orig"] = number_format($cost_dr,0,'','');
                    $rec["cost_jp_orig"] = number_format($cost_jp,0,'','');
                    $rec["sales_bahp_orig"] = number_format($sales_bahp,0,'','');
                    $rec["cost_other_orig"] = number_format($cost_other,0,'','');
                    $rec["sales_rs_orig"] = number_format($sales_rs,0,'','');
                    $rec["input_date"] = $tgl_tindakan;
                    $rec["base_id"] = $ptiid;
                    $rec["coaid"] = $coaid;
                    $rec["coaid_cost"] = $coaid_cost;
                    $rec["coaid_charges"] = $coaid_charges;
                    
                    $rec["kso"] = number_format($kso,0,'','');
                    $rec["kso_orig"] = number_format($kso,0,'','');
                    
                    $rec["is_dijamin"] = ($ifirm_id > 0) ? 't' : 'f';
                    
                    $rec["create_id"] = $_SESSION['userdata']->pid;
                    $rec["modify_id"] = $_SESSION['userdata']->pid;
                    $rec["periode_id"] = $periode_id;
                    
                    $rec["coaid_cost_jp"]       =   $coaid_cost_jp ;
                    $rec["coaid_cost_other"]    =   $coaid_cost_other;
                    $rec["coaid_sales_bahp"]    =   $coaid_sales_bahp;
                    
                    $sql = "SELECT * FROM bill_patient_row WHERE 1=2";
                    $rs = $base->dbquery($sql);
                    $sql = $base->db->getInsertSQL($rs,$rec);
                    $rs = $base->dbquery($sql);
                            
                    if(!$rs)
                    {
                        $base->db->rollBackTrans();
                        $alert = $base->getLang('GAGAL KONFIRMASI TINDAKAN');
                    }
                                 
                    $ok = $base->dbquery("UPDATE cssd_tindakan_list SET is_confirmed = true WHERE cssdtid = ".$cssdtid);
                }
                else
                {
                    $base->db->rollBackTrans();
                    $alert = $base->getLang('BELUM ADA TARIF');
                }
            }
            // END - auto confirm
            }
            
            if($base->db->debug==true)
            {
                $base->db->rollBackTrans();
                die('DEBUG');
            }
            
            if ($rs == false)
            {
                $this->errmsg = $base->getLang('Kesalahan Insert.' . $base->db->errormsg());
                $base->db->rollBackTrans();
            }
            else
            {
                $base->db->commitTrans();
                    
            }
            $base->kcfg['soft_error'] = false;
        }
        
        $from = $this->get_var('from');
        if($from == '') { 
            die('<script language="javascript">window.location.replace(\'?mod=cssd_noheader&cmd=tambah_tindakan&pid='.$pid.'&jmid='.$jmid.'&regpid='.$regpid.'&'.MYSID.'\');</script>');
            // return $this->sub_list_tindakan($base);
        }
        else 
        {
            die('<script language="javascript">window.location.replace(\'?mod=rehab_medik_detail_inap&regpid='.$regpid.'&pid='.$pid.'&from=hemo&'.MYSID.'\');</script>');
        }
    }

  function sub_del_tindakan($base)/*{{{*/
  {             
        $regpid = @intval($this->get_var('regpid'));
        $pid        = @intval($this->get_var('pid'));
        $del        = $this->get_var('del');
        $jmid       = $this->get_var('jmid');
        $tin        = '';
        $now_pid    = $_SESSION['userdata']->pid;
        $is_tub     = $this->get_var('vis_tub');
        $temp_soap  = $this->get_var('temp_soap',0);
        $hemodialisa_tindakan_list  = $this->get_var('rehab_medik_tindakan_list');      
        // =========== BEGIN LIEUR...!
            
        $diagnosa_s=$this->get_var('diagnosa_s');
        $diagnosa_o=$this->get_var('diagnosa_o');
        $diagnosa_a=$this->get_var('diagnosa_a');
        $diagnosa_p=$this->get_var('diagnosa_p');
        $weight=$this->get_var('weight');
        $height_2=$this->get_var('height_2');
        $bmi=$this->get_var('bmi');
        $bp=$this->get_var('bp');
        $pr=$this->get_var('pr');
        $c_vr=$this->get_var('c_vr',0);
        $textarea_2=$this->get_var('textarea_2');
        $regpid = (int) $this->get_var('regpid');
        $pid = (int) $this->get_var('pid');
    $pid_user = $this->S['userdata']->pid;
        
          
        // =========== END LIEUR ...!
        
       if(!empty($del))
       {    
            if(empty($is_tub)) {
                #$base->db->debug = true;
                foreach($del as $k=>$v)
                {
                    $bill=$base->dbGetOne("SELECT bpid FROM bill_patient_row WHERE regpid='{$regpid}' AND bphid='52' AND bill_id='{$del[$k]}'");            
                    if($bill=='')
                    {
                        //backup
                        $rs_del = $base->dbquery("INSERT INTO cssd_tindakan_list_history SELECT {$pid_user}, now(), * FROM cssd_tindakan_list WHERE cssdtid = {$del[$k]}");

                        if($rs_del) {
                        
                            $sql="delete from cssd_tindakan_list where cssdtid='".$del[$k]."'";
                            $rs = $base->dbquery($sql);
                        }
                    }
                    else
                    {
                        $tin .='- '.$base->dbGetOne("SELECT b.tdkname FROM cssd_tindakan_list a,poly_tdk_list b WHERE a.ptiid=b.ptiid AND a.cssdtid='".$del[$k]."'")."\\n";
                    }
                }
                
            } else { // perlakuan untuk tindakan yang pakai tub
                foreach($del as $k=>$v)
                {
                    $sqc = "select is_tub from cssd_tindakan_list where cssdtid=".$del[$k];
                    $rc = $base->dbGetOne($sqc);
                    $is_tub = ($rc=='t')?'f':'t';
                    $sql = "update cssd_tindakan_list set is_tub = '".$is_tub."' where cssdtid=".$del[$k];
                    $rs = $base->dbQuery($sql);
                }
            }
      
            if($tin!='')
            {
                $pesan="".$base->getLang('Tindakan')." \\n \\n".$tin." \\n".$base->getLang('Tidak bisa dihapus karena pembayaran pasien telah selesai dilakukan')." ! \\n\\n".$base->getLang('Harap konfirmasi dengan bagian keuangan dan bagian kasir')."";                
                
                if($temp_soap==0)
                {               
                    die('<script language="javascript">
                        window.alert("'.$pesan.'");
                        window.location.replace(\'?mod=cssd_noheader&cmd=tambah_tindakan&jmid='.$jmid.'&c_vr='.$c_vr.'&textarea_2='.$textarea_2.'&pr='.$pr.'&bp='.$bp.'&bmi='.$bmi.'&weight='.$weight.'&height_2='.$height_2.'&diagnosa_p='.$diagnosa_p.'&diagnosa_a='.$diagnosa_a.'&diagnosa_o='.$diagnosa_o.'&diagnosa_s='.$diagnosa_s.'&regpid='.$regpid.'&pid='.$pid.'&SID='.MYSID.'\'); '.(($deleteorder) ? 'window.opener.location.replace(\'?mod=rehab_medik_detail&cmd=list_order_hemo\');window.close();' : '').'
            </script>');
            
                }
                else
                {
                    die('<script language="javascript">
                        window.alert("'.$pesan.'");
                        window.location.replace(\'?mod=rehab_medik_order_soap_outpatient&temp_now='.$temp_soap.'&c_vr='.$c_vr.'&textarea_2='.$textarea_2.'&pr='.$pr.'&bp='.$bp.'&bmi='.$bmi.'&weight='.$weight.'&height_2='.$height_2.'&diagnosa_p='.$diagnosa_p.'&diagnosa_a='.$diagnosa_a.'&diagnosa_o='.$diagnosa_o.'&diagnosa_s='.$diagnosa_s.'&regpid='.$regpid.'&pid='.$pid.'&SID='.MYSID.'\');
            </script>');
                
                }
            }
        }
        else{
            die('<script>alert("Harap Checklist Tindakan Terlebih Dahulu !");window.history.back(-1)</script>');
        }
        if($temp_soap==0)
        {
            die('<script language="javascript">
                window.location.replace(\'?mod=cssd_noheader&cmd=tambah_tindakan&jmid='.$jmid.'&c_vr='.$c_vr.'&textarea_2='.$textarea_2.'&pr='.$pr.'&bp='.$bp.'&bmi='.$bmi.'&weight='.$weight.'&height_2='.$height_2.'&diagnosa_p='.$diagnosa_p.'&diagnosa_a='.$diagnosa_a.'&diagnosa_o='.$diagnosa_o.'&diagnosa_s='.$diagnosa_s.'&regpid='.$regpid.'&pid='.$pid.'&SID='.MYSID.'\'); '.(($deleteorder) ? 'window.opener.location.replace(\'?mod=rehab_medik_detail&cmd=list_order_hemo\');window.close();' : '').'
            </script>');
        }
        else
        {
            die('<script language="javascript">
                window.location.replace(\'?mod=rehab_medik_order_soap_outpatient&temp_now='.$temp_soap.'&c_vr='.$c_vr.'&textarea_2='.$textarea_2.'&pr='.$pr.'&bp='.$bp.'&bmi='.$bmi.'&weight='.$weight.'&height_2='.$height_2.'&diagnosa_p='.$diagnosa_p.'&diagnosa_a='.$diagnosa_a.'&diagnosa_o='.$diagnosa_o.'&diagnosa_s='.$diagnosa_s.'&regpid='.$regpid.'&pid='.$pid.'&SID='.MYSID.'\');
            </script>');
        
        }
        
        
  }/*}}}*/

  function sub_list_barang_cssd($base) /*{{{*/
    {

        // if($_SESSION['userdata']->pid=='1')$base->db->debug =true;
        if ($this->get_var('xls') == 'yes')
        {
          $tpl = $base->_get_tpl('cssd/list_barang_cssd_xls.html');
          $tpl->defineDynamicBlock(array('row','xlshide'));
          $tpl->Assign('xlshide','');
          header('content-type: application/vnd.ms-excel');
          header('Content-Disposition: attachment; filename=list_penerimaan.xls');

          $filename = $base->kcfg['basedir']."/images/style.css";
          $fd       = fopen ($filename, "r");
          $css      = fread ($fd, filesize ($filename));
          fclose ($fd);
          $filename = $base->kcfg['basedir']."assets/styles/reset.css";
          $fd       = fopen ($filename, "r");
          $css     .= fread ($fd, filesize ($filename));
          fclose ($fd);
          $filename = $base->kcfg['basedir']."assets/styles/frame.css";
          $fd       = fopen ($filename, "r");
          $css     .= fread ($fd, filesize ($filename));
          fclose ($fd);
          $newtpl   = $base->_get_tpl('cssd/one_var.html');
          $newtpl->assign('ONE'  , '<html><head><style>'.$css.'</style></head><body>');
          $newtpl->parseConcat();
        }
        else
        {
            $tpl = $base->_get_tpl('cssd/list_barang_cssd.html');
            $tpl->defineDynamicBlock('row');
         }


        $key_name=$this->get_var('key_name');

        $status = $this->get_var('status');
        $sql_status = "SELECT 'Aktif' as status,'t' as id
                      UNION ALL
                      SELECT 'Tidak Aktif' as status,'f' as id";
        $rs_status  = $base->dbQuery($sql_status);
        $cmb_status  = $rs_status->getMenu2('status',$status,false,false,0,'class="textbox"');

	$tipe_barang = $this->get_var('tipe_barang');
	$sql_barang = "SELECT 'Reguler' as tipe, 'reguler' as id
			UNION ALL
			SELECT 'Grouping' as tipe, 'grouping' as id";
	$rs_barang = $base->dbQuery($sql_barang);
	$cmb_barang = $rs_barang->getMenu2('tipe_barang', $tipe_barang, true,false,0,'class="textbox"');

        $tpl->assign(array(
            'CARI'                 => $base->getLang('Cari'),
            'TAMBAH'               => $base->getLang('Tambah'),
            'USERINPUT'            => $base->getLang('Petugas Input'),
            'USERUPDATE'           => $base->getLang('Petugas Edit'),

            'VKEY'                 => $key_name,
	    'CMB_STATUS'           => $cmb_status,
	    'CMB_BARANG'	   => $cmb_barang
        ));

        $sql_add  = "";
        //==============

        if($key_name!="")
            $sql_add = " AND upper(a.kode_brg||a.nama_brg) LIKE upper('%".$key_name."%') ";
            //$sql_add2 = " AND (upper(a.nama_brg) LIKE upper('%".$key_name."%') OR upper(trim(a.kode_brg)) LIKE upper('%".$key_name."%') )";

        if($status!=''){
            $sql_add .= " AND a.is_aktif='".$status."'";
	}

	if($tipe_barang == "grouping") $sql_add .= " AND is_fabrikasi = 't'";
	if($tipe_barang == "reguler") $sql_add .= " AND is_fabrikasi = 'f'";

	if($this->get_var('is_fabrikasi') == 't') {
		$tpl->assign(array(
				'HIDE_WHEN_FAB' => 'display: none',
				'IS_FABRIKASI' => $this->get_var('is_fabrikasi'),
				'TITLE'		=> 'Data Grouping Instrument'
			));

		$sql_add .= " AND is_fabrikasi = 't'";
	} else {
		$tpl->assign('TITLE', 'Data Barang CSSD');
	}

        $sql = "SELECT a.*,h.name_real as userinput,i.name_real as useredit
                FROM cssd_item a
                LEFT JOIN person h ON a.create_id=h.pid
                LEFT JOIN person i ON a.modify_id=i.pid
                WHERE 1=1 $sql_add
                --AND a.is_aktif = 't'
                ORDER BY a.kode_brg";
    //  $this->myPrint_r($sql);
        //$rs  = $base->dbQuery($sql);

        if(!empty($this->P))    $arr=$this->P;
        else if(!empty($this->Q))   $arr=$this->Q;
        foreach($arr as $k => $v){
                if($k!='row' && $k!='mod')$add_link .= "&".$k."=".$v;
        }
        $link .= $add_link;
        global $QUERY_STRING;
        $QUERY_STRING = $link;
        if ($this->get_var('xls') == 'yes')
        {
            $rs  = $base->dbQuery($sql);
            #echo 'xls==>'.$sql;
            }
        else
        {
            #echo 'bukan xls==>'.$sql;
            $p = new TeraNavbar($base,'row');
            $p->show_page_num = false;
            $maxnum = 30;
            $rs = $p->Execute($sql,$maxnum,$maxnum);
            $l = "";
            $links = $p->getlinks("all", "on");
            for ($y = 0; $y < count($links); $y++)
            {
                $l .= $links[$y] . "&nbsp;&nbsp;";
            }
            $tpl->assign('PREVNEXT',$l);
        }


        if($rs->EOF)
        {
            $tpl->assign('row','<tr><td align="left" colspan="8">Tidak ada data</td></tr>');
        }

        $no=1*$arr['row']*30;
        $dp = new dateparse;
        while(!$rs->EOF)
        {
            $fungsi="<img border='0' src='images/icns/edit.gif' style='cursor: pointer;' onClick=\"window.location.replace(\"index.php'?mod=cssd&cmd=add_barang_cssd&kode_brg=".$rs->fields['kode_brg']."&nama_brg=".$rs->fields['nama_brg']."&is_aktif=".$rs->fields['is_aktif']."&act=2','2');\">";

            $no++;

            if($rs->fields['is_aktif']=='f')
                $tpl->assignDynamic('row',array('VLEGEND'=>"style='color: red;'"));
            else
                $tpl->assignDynamic('row',array('VLEGEND'=>""));

            $tpl->assignDynamic('row',array(
                'VNO'       => $no,
                'VKODE'     => $rs->fields['kode_brg'],
                'VNAME'     => $rs->fields['nama_brg'],
                'VIS_AKTIF'     => $rs->fields['is_aktif'],
                'VSATUAN'     => $rs->fields['satuan'],
                'VBERAT'     => $rs->fields['berat'],
                'VESTIMASI_HARGA'=> $this->format_money($base,$rs->fields['estimasi_harga']),
                'VUSERINPUT'=> $rs->fields['userinput'].' <br><p1 style="color:red">['.$dp->dbtstamp2stringlong($rs->fields['create_time']).']</p1>',
		'VUSERUPDATE'=> $rs->fields['modify_time'] !='' ? $rs->fields['useredit'].' <br><p1 style="color:red">['.$dp->dbtstamp2stringlong($rs->fields['modify_time']).']</p1>' : '',
		'SHOW_FAB' => $rs->fields['is_fabrikasi'] == 't' ? '' : 'none'
            ));
            $tpl->parseConcatDynamic('row');
            $rs->movenext();
        }
        $this->tpl = $tpl;
  } /*}}}*/

  function sub_detail_fabrikasi($base) {
	//$base->db->debug = 1;  
	$kode = $this->get_var('kode_brg');
	$f = $base->dbQuery("SELECT a.kode_terima_detail, c.kode_brg, a.description, c.nama_brg FROM cssd_fabrikasi_detail a
		INNER JOIN cssd_terima_detail b ON b.kode_terima_detail = a.kode_terima_detail
		INNER JOIN cssd_item c ON c.cssdiid = b.cssdiid
		WHERE a.kode_brg_fabrikasi = '$kode'");
	$html = '<table width="100%" class="typ1 strp">
			<tr>
				<td>Kode Asset</td>
				<td>Kode Barang</td>
				<td>Nama Barang</td>
				<td>Deskripsi</td>
			</tr>';
	if(!$f->EOF) {
		while(!$f->EOF) {
			$html .= "<tr>
                                <td>{$f->fields['kode_terima_detail']}</td>
				<td>{$f->fields['kode_brg']}</td>
				<td>{$f->fields['nama_brg']}</td>
                                <td>{$f->fields['description']}</td>
                           </tr>";
			$f->moveNext();
		}
	} else {
		$html .= '<tr>
				<td colspan="3" align="center"> Data Tidak Ada </td>
			  </tr>';
	}
	$html .= '</table><br />';
die($html);
  }

    function sub_add_barang_cssd($base){
        // $base->db->debug=true;
        $tpl = $base->_get_tpl('cssd/add_barang_cssd.html');

        $kode_brg = $this->get_var('kode_brg');
        $nama_brg = $this->get_var('nama_brg');
        $estimasi_harga = str_replace('.', '.', $this->get_var('estimasi_harga',0));
        $is_aktif = $this->get_var('is_aktif','t');
        $act      = $this->get_var('act',1);
        $is_edit      = $this->get_var('is_edit');
        $satuan      = $this->get_var('satuan');
        $berat      = $this->get_var('berat');

        $cek_penerimaan = $base->dbGetOne("SELECT count(a.cssdtdid) FROM cssd_terima_detail a,cssd_item b WHERE a.cssdiid=b.cssdiid and b.kode_brg='".$kode_brg."'");

        $tpl->Assign(array(
            'VKODE_BRG'     => $kode_brg,
            'VNAMA_BRG'     => $nama_brg,
            'VESTIMASI_HARGA' => $estimasi_harga,
            'VBERAT' => $berat,
            'VSATUAN'       => $satuan,
            'CHK_AKTIF1'    => $is_aktif =='t' ? 'checked' :'',
            'CHK_AKTIF2'    => $is_aktif !='t' ? 'checked' :'',
            'ACT'           => $act,
            'IS_EDIT'       => $act=='2' ? 't' : 'f',
            'DISP_KODE'     => $cek_penerimaan > 0 ? 'readonly="readonly"' : '',
        ));

        if($act=='1' && $kode_brg!=''){
            $ok = $base->dbQuery("INSERT INTO cssd_item (kode_brg,nama_brg,estimasi_harga,create_id,create_time,is_aktif,satuan,berat) VALUES ('".$kode_brg."','".$nama_brg."','".$estimasi_harga."','".$this->S['userdata']->pid."','now()','".$is_aktif."','".$satuan."','".$berat."')");

            if($ok){
                die("<script>alert('Data Berhasil Disimpan !');window.location.replace('index.php?mod=cssd&cmd=list_barang_cssd');</script>");
            }else{
                die("<script>alert('Data Gagal Disimpan !');history.back(-1);</script>");
            }
        }

        if($is_edit=='t'){
            $ok = $base->dbQuery("UPDATE cssd_item SET kode_brg='".$kode_brg."',nama_brg='".$nama_brg."',estimasi_harga='".$estimasi_harga."',modify_id='".$this->S['userdata']->pid."',modify_time='now()',is_aktif='".$is_aktif."',satuan='".$satuan."',berat='".$berat."' where kode_brg='".$kode_brg."'");

            if($ok){
                die("<script>alert('Data Berhasil Disimpan !');window.location.replace('index.php?mod=cssd&cmd=list_barang_cssd');</script>");
            }else{
                die("<script>alert('Data Gagal Disimpan !');history.back(-1);</script>");
            }
        }

        $this->tpl = $tpl;
    }

    function sub_list_ruangan($base) /*{{{*/
    {

        //if($_SESSION['userdata']->pid=='1')$base->db->debug =true;

        if ($this->get_var('xls') == 'yes')
        {
          $tpl = $base->_get_tpl('cssd/list_ruangan_print.html');
          $tpl->defineDynamicBlock(array('row','xlshide'));
          $tpl->Assign('xlshide','');
          header('content-type: application/vnd.ms-excel');
          header('Content-Disposition: attachment; filename=master_obat.xls');

          $filename = $base->kcfg['basedir']."/images/style.css";
          $fd       = fopen ($filename, "r");
          $css      = fread ($fd, filesize ($filename));
          fclose ($fd);
          $filename = $base->kcfg['basedir']."assets/styles/reset.css";
          $fd       = fopen ($filename, "r");
          $css     .= fread ($fd, filesize ($filename));
          fclose ($fd);
          $filename = $base->kcfg['basedir']."assets/styles/frame.css";
          $fd       = fopen ($filename, "r");
          $css     .= fread ($fd, filesize ($filename));
          fclose ($fd);
          $newtpl   = $base->_get_tpl('cssd/one_var.html');
          $newtpl->assign('ONE'  , '<html><head><style>'.$css.'</style></head><body>');
          $newtpl->parseConcat();
        }
        else
         {
            $tpl = $base->_get_tpl('cssd/list_ruangan.html');
            $tpl->defineDynamicBlock('row');
         }


        $key_name=$this->get_var('key_name');

        $tpl->assign(array(
            'CARI'                 => $base->getLang('Cari'),
            'TAMBAH'               => $base->getLang('Tambah'),
            'VKEY'                 => $key_name,
            'USERINPUT'            => $base->getLang('Petugas Input'),
            'USERUPDATE'           => $base->getLang('Petugas Edit'),
        ));

        $sql_add  = "";
        //==============

        if($key_name!="")
            $sql_add = " AND upper(a.nama) LIKE upper('%".$key_name."%') ";
            //$sql_add2 = " AND (upper(a.nama_brg) LIKE upper('%".$key_name."%') OR upper(trim(a.kode_brg)) LIKE upper('%".$key_name."%') )";


        $sql = "SELECT a.*,h.name_real as userinput,i.name_real as useredit
                FROM cssd_room a
                LEFT JOIN person h ON a.create_id=h.pid
                LEFT JOIN person i ON a.modify_id=i.pid
                WHERE 1=1 $sql_add
                --AND a.is_aktif = 't'
                ORDER BY a.nama";
    //  $this->myPrint_r($sql);
        //$rs  = $base->dbQuery($sql);

        if(!empty($this->P))    $arr=$this->P;
        else if(!empty($this->Q))   $arr=$this->Q;
        foreach($arr as $k => $v){
                if($k!='row' && $k!='mod')$add_link .= "&".$k."=".$v;
        }
        $link .= $add_link;
        global $QUERY_STRING;
        $QUERY_STRING = $link;
        if ($this->get_var('xls') == 'yes')
        {
            $rs  = $base->dbQuery($sql);
            #echo 'xls==>'.$sql;
            }
        else
        {
            #echo 'bukan xls==>'.$sql;
            $p = new TeraNavbar($base,'row');
            $p->show_page_num = false;
            $maxnum = 30;
            $rs = $p->Execute($sql,$maxnum,$maxnum);
            $l = "";
            $links = $p->getlinks("all", "on");
            for ($y = 0; $y < count($links); $y++)
            {
                $l .= $links[$y] . "&nbsp;&nbsp;";
            }
            $tpl->assign('PREVNEXT',$l);
        }


        if($rs->EOF)
        {
            $tpl->assign('row','<tr><td align="left" colspan="8">Tidak ada data</td></tr>');
        }

        $no=1*$arr['row']*30;
        $dp = new dateparse;
        while(!$rs->EOF)
        {
            $fungsi="<img border='0' src='images/icns/edit.gif' style='cursor: pointer;' onClick=\"window.location.replace(\"index.php'?mod=cssd&cmd=add_barang_cssd&kode_brg=".$rs->fields['kode_brg']."&nama_brg=".$rs->fields['nama_brg']."&is_aktif=".$rs->fields['is_aktif']."&act=2','2');\">";

            $no++;

            if($rs->fields['is_aktif']=='f')
                $tpl->assignDynamic('row',array('VLEGEND'=>"style='color: red;'"));
            else
                $tpl->assignDynamic('row',array('VLEGEND'=>""));

            $tpl->assignDynamic('row',array(
                'VNO'       => $no,
                'VKODE'     => $rs->fields['kode'],
                'VTIPE'     => $rs->fields['tipe']==1 ? 'CSSD' : 'CSSD',
                'VNAME'     => $rs->fields['nama'],
                'Vcssdrid'     => $rs->fields['cssdrid'],
                'VIS_AKTIF'     => $rs->fields['is_aktif'],
                'VDESKRIPSI'=> $rs->fields['deskripsi'],
                'VUSERINPUT'=> $rs->fields['userinput'].' <br><p1 style="color:red">['.$dp->dbtstamp2stringlong($rs->fields['create_time']).']</p1>',
                'VUSERUPDATE'=> $rs->fields['modify_time'] !='' ? $rs->fields['useredit'].' <br><p1 style="color:red">['.$dp->dbtstamp2stringlong($rs->fields['modify_time']).']</p1>' : '',
            ));
            $tpl->parseConcatDynamic('row');
            $rs->movenext();
        }
        $this->tpl = $tpl;
    } /*}}}*/

    function sub_add_ruangan($base){
        // $base->db->debug=true;
        $tpl = $base->_get_tpl('cssd/add_ruangan_cssd.html');

        $cssdrid = $this->get_var('cssdrid');
        $kode = $this->get_var('kode');
        $nama = $this->get_var('nama');
        $deskripsi = $this->get_var('deskripsi');
        $tipe = $this->get_var('tipe');
        $act      = $this->get_var('act',1);
        $is_edit      = $this->get_var('is_edit');

        $sql_tipe = "SELECT 'CSSD' as name,1 as id";
        $rs_tipe = $base->dbQuery($sql_tipe);
        $cb_tipe = $rs_tipe->getMenu2('tipe',$tipe,true,false,0,'class="textbox" required');

        $tpl->Assign(array(
            'VKODE'     => $kode,
            'VNAMA'     => $nama,
            'Vcssdrid'     => $cssdrid,
            'VDESKRIPSI' => $deskripsi,
            'CB_TIPE'    => $cb_tipe,
            'ACT'           => $act,
            'IS_EDIT'       => $act=='2' ? 't' : 'f',
        ));

        if($act=='1' && $kode!=''){
            $ok = $base->dbQuery("INSERT INTO cssd_room (kode,nama,deskripsi,create_id,create_time) VALUES ('".$kode."','".$nama."','".$deskripsi."','".$this->S['userdata']->pid."','now()')");

            if($ok){
                die("<script>alert('Data Berhasil Disimpan !');window.location.replace('index.php?mod=cssd&cmd=list_ruangan');</script>");
            }else{
                die("<script>alert('Data Gagal Disimpan !');history.back(-1);</script>");
            }
        }

        if($is_edit=='t'){
            $ok = $base->dbQuery("UPDATE cssd_room SET kode='".$kode."',nama='".$nama."',deskripsi='".$deskripsi."',modify_id='".$this->S['userdata']->pid."',modify_time='now()' where cssdrid='".$cssdrid."'");

            if($ok){
                die("<script>alert('Data Berhasil Disimpan !');window.location.replace('index.php?mod=cssd&cmd=list_ruangan');</script>");
            }else{
                die("<script>alert('Data Gagal Disimpan !');history.back(-1);</script>");
            }
        }

        $this->tpl = $tpl;
    }

    function sub_list_penerimaan($base){
        // if($_SESSION['userdata']->pid == 1) $base->db->debug=true;
        if ($this->get_var('xls') == 'yes')
        {
          $tpl = $base->_get_tpl('cssd/list_penerimaan_xls.html');
          $tpl->defineDynamicBlock(array('row','xlshide'));
          $tpl->Assign('xlshide','');
          header('content-type: application/vnd.ms-excel');
          header('Content-Disposition: attachment; filename=list_penerimaan.xls');

          $filename = $base->kcfg['basedir']."/images/style.css";
          $fd       = fopen ($filename, "r");
          $css      = fread ($fd, filesize ($filename));
          fclose ($fd);
          $filename = $base->kcfg['basedir']."assets/styles/reset.css";
          $fd       = fopen ($filename, "r");
          $css     .= fread ($fd, filesize ($filename));
          fclose ($fd);
          $filename = $base->kcfg['basedir']."assets/styles/frame.css";
          $fd       = fopen ($filename, "r");
          $css     .= fread ($fd, filesize ($filename));
          fclose ($fd);
          $newtpl   = $base->_get_tpl('cssd/one_var.html');
          $newtpl->assign('ONE'  , '<html><head><style>'.$css.'</style></head><body>');
          $newtpl->parseConcat();
        }
        else
        {
            $tpl = $base->_get_tpl('cssd/list_penerimaan.html');
            $tpl->defineDynamicBlock('row');
        }

        $start = $this->get_var('startdate', date('d-m-Y'));
        $end = $this->get_var('enddate', date('d-m-Y'));
        $kd_terima = $this->get_var('kd_terima');
        $key_name = $this->get_var('key_name');
    $versi = $this->get_var('versi','2');

    $cek_so = $base->dbGetone("SELECT count(cssdsoid) from cssd_stok_opname where is_freeze is true");
    if($cek_so > 0){
        die("<script>alert('Sedang Berlangsung Proses Stok Opname.');window.location.replace('index.php?mod=cssd');</script>");
    }

        $tpl->assign(array(
            'VSTART'  => $start,
            'VEND'    => $end,
            'kd_terima'    => $kd_terima,
            'key_name'    => $key_name,
            'CHK_VERSI1'    => $versi=='1' ? 'checked="checked"' : '',
            'CHK_VERSI2'    => $versi=='2' ? 'checked="checked"' : '',
            'disp_laporan'   => $versi =='2' ? 'none' : '',
            'disp_qty'   => $versi =='2' ? '' : 'none',
        ));

        if($kd_terima!=''){
            $addsql .="AND a.kode_terima='".$kd_terima."' ";
        }

        if($key_name!=''){
            $addsql .="AND (upper(b.kode_brg) like '%%".strtoupper($key_name)."%%' OR upper(b.nama_brg) like '%%".strtoupper($key_name)."%%') ";
        }

        if($versi==2){
            $add_qty =",SUM(d.vol) as qty";
            $add_field ="";
        }else{
            $add_qty ="";
            $add_field =",d.kode_terima_detail";
        }

        $sql = "SELECT a.create_time,d.kode_terima,b.nama_brg,c.nama,get_name(a.create_id) as user_input $add_qty $add_field
                FROM cssd_terima a,cssd_terima_detail d,cssd_item b,cssd_room c
                WHERE a.kode_terima=d.kode_terima AND d.cssdiid=b.cssdiid and c.cssdrid=d.cssdrid 
                AND date(a.create_time) between date('".$start."') AND date('".$end."') $addsql
                GROUP BY a.create_time,b.nama_brg,c.nama,a.create_id,d.kode_terima $add_field
                ORDER BY a.create_time DESC,d.kode_terima ASC $add_field";
        $rs  = $base->dbQuery($sql);

        if(!empty($this->P))    $arr=$this->P;
        else if(!empty($this->Q))   $arr=$this->Q;
        foreach($arr as $k => $v){
                if($k!='row' && $k!='mod')$add_link .= "&".$k."=".$v;
        }
        $link .= $add_link;
        global $QUERY_STRING;
        $QUERY_STRING = $link;
        if ($this->get_var('xls') == 'yes')
        {
            $rs  = $base->dbQuery($sql);
            #echo 'xls==>'.$sql;
            }
        else
        {
            #echo 'bukan xls==>'.$sql;
            $p = new TeraNavbar($base,'row');
            $p->show_page_num = false;
            $maxnum = 50;
            $rs = $p->Execute($sql,$maxnum,$maxnum);
            $l = "";
            $links = $p->getlinks("all", "on");
            for ($y = 0; $y < count($links); $y++)
            {
                $l .= $links[$y] . "&nbsp;&nbsp;";
            }
            $tpl->assign('PREVNEXT',$l);
        }

        $no=1*$arr['row']*30;

        $kode_terima = '';

        if($rs->EOF){
            $tpl->assign('row', '<tr><td align="center" colspan="4">Data Tidak Ditemukan</td></tr>');
        }
        while (!$rs->EOF){

            if($kode_terima != $rs->fields['kode_terima']){
                $tpl->assignDynamic('row',array(
                    'vtgl_terima'    => $rs->fields['user_input'].'<br><p1 style="color:red"> [ '.$rs->fields['create_time'].' ]',
                    'vkode_terima'   => $rs->fields['kode_terima'],
                    'vkode_terima_detail'   => $rs->fields['kode_terima_detail'],
                    'vnama_item'     => $rs->fields['nama_brg'],
                    'vnama_ruangan'  => $rs->fields['nama'],
                    'vqty'           => $rs->fields['qty'],
                    'disp_id'        => '',
                    'disp_laporan'   => $versi =='2' ? 'none' : '',
                    'disp_qty'   => $versi =='2' ? '' : 'none',
                ));
            }else{
                $tpl->assignDynamic('row',array(
                    'vtgl_terima'    => '',
                    'vkode_terima'   => '',
                    'vkode_terima_detail'   => $rs->fields['kode_terima_detail'],
                    'vnama_item'     => $rs->fields['nama_brg'],
                    'vnama_ruangan'  => '',
                    'vqty'  => $rs->fields['qty'],
                    'disp_id'        => 'none',
                    'disp_laporan'   => $versi =='2' ? 'none' : '',
                    'disp_qty'   => $versi =='2' ? '' : 'none',
                ));
            }
            $kode_terima = $rs->fields['kode_terima'];

            $tpl->parseConcatDynamic('row');
            $rs->moveNext();
        }

        $this->tpl = $tpl;
    }

    function sub_penerimaan_baru($base){
        $tpl = $base->_get_tpl('cssd/penerimaan_baru.html');

        $kode = $this->get_var('kode');
        $cssdrid = $this->get_var('cssdrid');
        $act = $this->get_var('act');

        $tpl->defineDynamicBlock('row');

        $sql_ruang = "SELECT nama,cssdrid FROM cssd_room where tipe=1";
        $rs_ruang  = $base->dbQuery($sql_ruang);
        $cb_ruang  = $rs_ruang->getMenu2('cssdrid',$cssdrid,true,false,0,'class="textbox" required');

        $kode_terima = 'LND-'.str_replace('-','',date('d-m-Y'));

        $tpl->Assign(array(
            'kode'      => $kode,
            'kode_terima'      => $kode_terima,
            'cb_ruang'  => $cb_ruang,
            'vtgl_terima'           => date('d-m-Y'),
            'TIMENOW'                       => date('H:i:s'),
        ));

        $sql = "SELECT a.* FROM cssd_item a WHERE a.is_aktif is true";
        $rs  = $base->dbQuery($sql);

        while (!$rs->EOF) {

            $tpl->assignDynamic('row',array(
                'vkode_barang'  => $rs->fields['kode_brg'],
                'vnama_barang'  => $rs->fields['nama_brg'],
                'vcssdiid'         => $rs->fields['cssdiid'],
            ));

            $tpl->parseConcatDynamic('row');
            $rs->movenext();
        }


        $this->tpl = $tpl;
    }

    function sub_penerimaan_cssd($base) /*{{{*/
    {
    #if($_SESSION['userdata']->pid=='1')$base->db->debug = true;
        $tpl = $base->_get_tpl('cssd/penerimaan_cssd.html');
        $tpl->defineDynamicBlock('row');
    $aksi   = $this->get_var('act');
    $is_log = $this->get_var('is_log');
       // if($_SESSION['userdata']->pid=='1')$base->db->debug = true;       
        
    if($this->get_var('prosesInput')=="yes" && $aksi=="1") {
            $this->_action_insert_rev($base, $is_log);
            return;
    }
        //add cv
        $rs_cb            = $base->dbQuery("select name,name from location order by name asc");    

        $cblok = "<select name='lokasi[]' id='lokasi[]'><option value=''></option>";
        while(!$rs_cb->EOF)
        {
            $cblok .="<option value='".$rs_cb->fields['name']."'>".$rs_cb->fields['name']."</option>";
            
            $rs_cb->movenext();
        }
        $cblok .="</select>";

        $kode_gk = ($is_log=='t') ? 2 : 1;

    $cek_ptkp = $base->dbGetone("SELECT data FROM configs_rs where confname = 'is_use_ptkp'"); // ptkp

/*      $user_edit_faktur = $base->dbGetone("SELECT data FROM configs_rs WHERE confname = 'pid_edit_faktur'");
                $arr_user_edit_faktur = explode(',', $user_edit_faktur);

                    if(!in_array($this->S['userdata']->pid, $arr_user_edit_faktur)){
                        $disp_faktur = 'none';
                    }
                    else{*/
                        if($this->get_var('act') == '2'){
                            $disp_faktur = '';
                            $disp_lain = 'none';
                        }
                        else{
                            $disp_faktur = 'none';
                            $disp_lain = '';
                        }
//                  }

                if($this->get_var('act')=='2'){
                        $disp_onclick = "";
                    }
                    else{
                        $disp_onclick = 'onclick="input_faktur(\''.$this->get_var('id').'\',\''.$this->get_var('no_faktur',$rs->fields['other_code']).'\'); "';
                    }
        
        
        $tpl->assign(array(
        
            // munculkan tombol supplier karena memungkinkan untuk edit supplier
            'TIMENOW'                       => date('H:i:s'),
            'ISEDIT'               => ($this->get_var('act')=='2') ? 'yes' : '',
            'EDITSCRIPT'           => ($this->get_var('act')=='2') ? 'document.getElementById("btn_sup").style.display=""; ' : '',
        
            'CMBGUDANGTERIMA'      => $cmbgudang,
            'CURR'                 => "(Rp)",
            'VCURR'                => ($aksi=='2')?$gcid:'1',  
            'VCURR_FMT'            => ($aksi=='2')?$curr_fmt:'Rp',
            'VCURR_RATE'           => ($aksi=='2')?$rs->fields['curr_rate']:'1',
            'VTOTAL_ALL'           => '0',
            'VTOTAL_ALL_CURR'      => '0',
            'VTOT_AFTER_PPN'       => '0', 
            'VDISC_ALL'            => '0', 
            'CEK_PTKP'              => $cek_ptkp, # ptkp - isal
            'ASAL_PO'              => ($this->get_var('asal_bayar')=='1')?"selected='selected'":"",
            'ASAL_TANPA_PO'        => ($this->get_var('asal_bayar')=='2')?"selected='selected'":"",
            'ASAL_KONSINYASI_PO'   => ($this->get_var('asal_bayar')=='3')?"selected='selected'":"",
            'ASAL_KONSINYASI_NONPO'=> ($this->get_var('asal_bayar')=='4')?"selected='selected'":"",
            'ASAL_DONASI'=> ($this->get_var('asal_bayar')=='5')?"selected='selected'":"",
            'VMAKS_BELI'           => $maks_beli,  
            'NO_PO'                => $this->get_var('no_po',$rs->fields['reff_name']),
            'COID'                 => $this->get_var('coid',$rs->fields['coid']),
            'NAMA_SUPPLIER'        => $this->get_var('nama_supplier',$rs->fields['nama_supp']),
            'KET'                  => $this->get_var('ket',$rs->fields['description']),
            'NO_FAKTUR'            => $this->get_var('no_faktur',$rs->fields['other_code']),
            'MATERAI'              => $this->get_var('materai',$rs->fields['materai']),
            'ONGKIR'               => $this->get_var('ongkir',$rs->fields['ongkir']),
            'PPN_PERSEN'           => $this->get_var('ppn_persen',0),
            'PPN_RP'               => $this->get_var('ppn_curr',$ppn),
            'ID'                   => $this->get_var('id'),
            'ACT'                  => $aksi,
            'VIS_LOG'              => $is_log,
            'TITLE'                => $base->getLang('Penerimaan CSSD'),
            'Kode Penerimaan'      => $base->getLang('Kode Penerimaan'),
            'Tanggal Penerimaan'   => $base->getLang('Tanggal Penerimaan'),
            'Nomor Faktur'         => $base->getLang('Nomor Faktur'),
            'Surat Jalan'          => $base->getLang('Surat Jalan'),
            'Tanggal Faktur'       => $base->getLang('Tanggal Faktur'),
            'Petugas Penerima'     => $base->getLang('Petugas Penerima'),
            'Keterangan'           => $base->getLang('Keterangan'),
            'Cara Bayar'           => $base->getLang('Cara Bayar'),
            'Tgl Jatuh Tempo'      => $base->getLang('Tgl Jatuh Tempo'),
            'Asal Barang'          => $base->getLang('Asal Barang'),
            'Nomor PO'             => $base->getLang('Nomor PO'),
            'Nama Supplier'        => $base->getLang('Nama Supplier'),
            'Tambah Barang'        => $base->getLang('Tambah Barang'),
            'Bonus Item'           => $base->getLang('Bonus Item'),  
            'Nama Barang'          => $base->getLang('Nama Barang'),
            'Exp Date'             => $base->getLang('Exp Date'),
            'Jumlah'               => $base->getLang('Jumlah'),
            'Pesan'                => $base->getLang('Pesan'),
            'Sudah_Terima'         => $base->getLang('Sudah'),
            'Terima'               => $base->getLang('Terima'),
            'Proses'               => $base->getLang('Proses'),
            'VPETUGAS'             => $_SESSION['userdata']->real_name,
            'Back'                 => $base->getLang('Back'),
            'Satuan'               => $base->getLang('Satuan'),
            '@ Harga'              => $base->getLang('@ Harga'),
            'Beli'                 => $base->getLang('Beli'),
            'Dasar'                => $base->getLang('Dasar'),
            'Discount'             => $base->getLang('Discount'),
            'No Batch'             => $base->getLang('No Batch'),
            'After Discount'       => $base->getLang('After Discount'),
            'Action'               => $base->getLang('Action'),
            'Sub Total'            => $base->getLang('Sub Total'),
            'VMAX_TOTAL'           => $base->dbGetOne("SELECT g.setup_value FROM global_setup g WHERE g.setup_name='max_receipt_item_price'"),//tuk tanpa PO  
            'VTGL_TERIMA'          => date('d-m-Y'),
            'VTGL_JATUH_TEMPO'     => date('d-m-Y'),
            'VTGL_FAKTUR'          => date('d-m-Y'),
            'PRINT_PENERIMAAN'     => $base->getLang('Print Penerimaan'),
            'CANCEL_PENERIMAAN'    => $base->getLang('Cancel Penerimaan'),
            'CHECK_LIST'           => "",
            'DISABLE'              => "",
            //'DISABLE'              => "style='display: none'",
            'READ_ONLY'            => "",
            'OFF'                  => "",
            'SHOWBTN_SAVE'         => "",
            'SHOWBTN_PRINT'        => "style='display: none;'" ,
            'PO_ID'                => "",
            'VDISKON_FINAL'        => "0",
            'POToP'        => '',
            'VTOKO_LAINLAIN'       => '',
            'VDISP_LAIN_LAIN' => 'none',
            'VDISABLE_LAIN_LAIN' => '',         
            'VLOKASI'              => ($is_log=='t')?$cblok:'',//add cv
            'CONFIG_PTKP'          => ($cek_ptkp == 't') ? 10 : 0,
            'CEK_PTKP'              => $cek_ptkp,
        'VNONE_PKP'         => ($cek_ptkp == 't') ? '': 'none',
        'DISP_FAKTUR'   => $disp_faktur,
                'DISP_ONCLICK'  => $disp_onclick,
                'DISP_LAIN' => $disp_lain,
    ));
        
        $id = $this->get_var('id');
        if($this->get_var('act')=='2') //sebetulnya jgn ada total sudah terima, lama ... ga ada gunanya (luki)
        {
            $sql = "SELECT a.gcssdtdid, a.gcssdltid,a.gttid ,a.coaid, a.kode_satuan ,a.debet , 
                             a.debet_curr ,a.detailnote ,a.gcid, a.curr_rate, a.kode_brg,
                             a.kode_gk ,a.coid, a.gttid_type ,a.other_code AS no_faktur, a.reff_code AS kode_terima,
                             a.other_reff_code AS no_po, a.other_id AS asal_bayar, a.other_value AS disc_rp, a.other_text AS no_batch,
                             a.trans_date AS tgl_terima, a.reff_date AS expired_date, a.other_date AS tgl_faktur, glt.reff_date AS tgl_jatuh_tempo,
                             b.nama_brg, spbd.harga_satuan AS harga_po, spbd.harga_satuan_curr AS harga_po_curr,
                             SUM(spbd.banyak) AS jum_po, spb.lain_lain
                             --  , x.sudah_terima, (spbd.banyak-x.sudah_terima) AS belum_terima
                            ,(
                             SELECT SUM(aa.vol) AS sudah_terima
                                         FROM gl_transdetail aa 
                                         WHERE gttid = 5 AND gttid_type = 1 AND gttid_sub_type<>'bonus'
                                               AND aa.kode_brg=a.kode_brg AND aa.other_reff_code =a.other_reff_code
                                               AND aa.gcssdltid <> ".$id."
                             ) AS sudah_terima
                               , a.vol AS terima, 
                             glt.other_data AS materai, glt.other_value AS ppn_rp, c.nama_supp, glt.description, d.name_real
                             , a.gttid_sub_type, e.is_consignee, glt.other_data2 AS ongkir
                             , a.other_subtotal AS disc_all, spbd.ppn AS ppn_persen, spb.term
                             , e.is_fixed_asset, b.kel_brg, e.is_service, spb.po_id, a.ppn_persen_barang AS ptkp
                             , spb.bedaharga, a.other_data AS ket_item,a.ppn_persen_barang -- ptkp - isal
                      FROM gl_transdetail a
                             LEFT JOIN mst_supplier c ON (a.coid = c.coid)
                             LEFT JOIN spb_gudang_besar spb ON (spb.kode_spbgb = a.other_reff_code)
                             LEFT JOIN spb_gudang_besar_d spbd ON (spb.po_id = spbd.po_id AND spbd.kode_brg=a.kode_brg)
                             LEFT JOIN gl_trans glt ON (a.gcssdltid = glt.gcssdltid)
                             INNER JOIN mst_barang b ON (a.kode_brg = b.kode_brg)
                             INNER JOIN mst_kel_brg e ON (e.kel_brg = b.kel_brg)
                             LEFT JOIN person d ON(d.pid <= 2 AND a.create_id = d.pid)
                      WHERE a.gttid = 5 AND a.gttid_type = 1 AND a.gcssdltid = {$id}
                      GROUP BY a.gcssdtdid, a.gcssdltid, a.gttid, a.coaid, a.kode_satuan, a.debet, a.debet_curr, a.detailnote, a.gcid, a.curr_rate, a.kode_brg,
                      a.kode_gk, a.coid, a.gttid_type, a.other_code, a.reff_code, a.other_reff_code, a.other_id, a.other_value, a.other_text, a.trans_date,
                      a.reff_date, a.other_date, glt.reff_date, b.nama_brg, spbd.harga_satuan, spbd.harga_satuan_curr, spb.lain_lain, a.vol, glt.other_data,
                      glt.other_value, c.nama_supp, glt.description, d.name_real, a.gttid_sub_type, e.is_consignee, glt.other_data2, a.other_subtotal,
                      spbd.ppn, spb.term, e.is_fixed_asset, b.kel_brg, e.is_service, spb.po_id, spb.bedaharga, ket_item
              ORDER BY b.nama_brg ";
            $rs = $base->dbQuery($sql);
            //var_dump($sql);
            $kode_po = $rs->fields['no_po'];
        $kode_gk = $rs->fields['kode_gk'];
            $grn = $rs->fields['kode_terima'];
            $rsbedaharga = $rs->fields['bedaharga'];
            /*
               $sql_cek_hapus =  "(SELECT a.kode_brg 
                               FROM gl_transdetail a
                               INNER JOIN gl_transdetail b ON(a.gcssdtdid=b.reff_id)
                               INNER JOIN spb_gudang_besar c ON(a.other_reff_code=c.kode_spbgb)
                               WHERE b.vol<0 AND a.other_reff_code='{$kode_po}' AND a.reff_code='{$grn}'
                               LIMIT 1)
                                  UNION ALL
                              (SELECT kode_brg FROM gl_transdetail a
                               WHERE gttid=6 AND other_reff_code='{$kode_po}' LIMIT 1)"; */
            $sql_cek_hapus = "(SELECT a.kode_brg
                               FROM gl_transdetail a
                               INNER JOIN gl_transdetail b ON(a.gcssdtdid=b.reff_id)
                               INNER JOIN spb_gudang_besar c ON(a.other_reff_code=c.kode_spbgb)
                               WHERE b.vol<0 AND a.other_reff_code='{$kode_po}' AND a.reff_code='{$grn}'
                               LIMIT 1)
                                  UNION ALL
                              (SELECT DISTINCT a.kode_brg FROM gl_transdetail a, gl_transdetail b 
                WHERE a.other_reff_code='{$kode_po}' AND a.gttid=6 AND b.other_reff_code='{$kode_po}' 
                AND b.gttid=5 AND b.reff_code='{$grn}' AND a.gcssdtdid=b.other_id LIMIT 1)";
            $rs_cek_hapus = $base->dbQuery($sql_cek_hapus);
            $ppn_rp = $rs->fields['ppn_rp'];
            $materai = $rs->fields['materai'];
            $ongkir = $rs->fields['ongkir'];
            $POToP = $rs->fields['term'];
                                            
        if(is_numeric($POToP)) 
        {
            if($POToP == '0')
                $POToP == 'COD';
            else
                $POToP == $POToP.' Setelah Tukar Faktur';
        }
        else
            $POToP = 'Lain-lain: '.$POToP;


        if($rs->fields['asal_bayar']=='2' || $rs->fields['asal_bayar']=='4'){
                $display_lain_lain = '';
            }else{
                $display_lain_lain = 'none';
            }

            $data_id_update = $base->dbgetone("SELECT data FROM configs_rs WHERE confname = 'pid_update_penerimaan'");
            $show_tombol = false;
            if($data_id_update !=''){
              $query_pid = $base->dbquery("SELECT pid FROM person WHERE pid IN ($data_id_update)");

              while (!$query_pid->EOF) {
                
                if($_SESSION['userdata']->pid==$query_pid->fields['pid']){
                  $show_tombol = true;
                  break;
                }
                $query_pid->movenext();
              }
            }

            $sql_cek = "SELECT trans_date, kode_gk, kode_brg, kode_satuan, sum(vol) AS vol, reff_date FROM gl_transdetail WHERE gttid=5 AND gcssdltid=$id AND kode_gk IS NOT NULL AND reff_date IS NOT NULL
              GROUP BY trans_date, kode_gk, kode_brg, kode_satuan, reff_date";
            $rs_cek = $base->dbquery($sql_cek);
            // $rec = $rs_cek->fields;
            $kode_gk = $rs_cek->fields['kode_gk'];

            //mencari list kode_brg sambil check
            $kode_brg = array();
            while (!$rs_cek->EOF)
            {
              $kode_brg[$rs_cek->fields['kode_brg']] = $rs_cek->fields['kode_brg'];

                    $cek_used = $base->dbgetone("SELECT get_minus_date('{$rs_cek->fields['kode_brg']}','{$rs_cek->fields['kode_satuan']}',{$rs_cek->fields['kode_gk']},'{$rs_cek->fields['reff_date']}',{$rs_cek->fields['vol']},'{$rs_cek->fields['trans_date']}', DATE(NOW()))");
              if ($cek_used != '')
              {
                $disp_cancel = 'none';
              }
              else{
                $disp_cancel = '';  
              }

              $rs_cek->moveNext();
            }

            $tpl->assign(array(
                    'NO_FAKTUR'             => $rs->fields['no_faktur'],
                    'ASAL_PO'               => ($rs->fields['asal_bayar']=='1')?"selected='selected'":"",
                    'ASAL_TANPA_PO'         => ($rs->fields['asal_bayar']=='2')?"selected='selected'":"",
                    'ASAL_KONSINYASI_PO'    => ($rs->fields['asal_bayar']=='3')?"selected='selected'":"",
                    'ASAL_KONSINYASI_NONPO' => ($rs->fields['asal_bayar']=='4')?"selected='selected'":"",
                    'ASAL_DONASI'           => ($rs->fields['asal_bayar']=='5')?"selected='selected'":"",
                    'VTGL_TERIMA'           => date('d-m-Y',strtotime($rs->fields['tgl_terima'])),
                    'VTGL_JATUH_TEMPO'      => date('d-m-Y',strtotime($rs->fields['tgl_jatuh_tempo'])),
                    'POToP'                 => $POToP,
                    'VTGL_FAKTUR'           => date('d-m-Y',strtotime($rs->fields['tgl_faktur'])),
                    'NO_PO'                 => $rs->fields['no_po'],
                    'PO_ID'                 => $rs->fields['po_id'],
                    'VGRN'                  => $grn,
                    'NAMA_SUPPLIER'         => $rs->fields['nama_supp'],
                    'COID'                  => $rs->fields['coid'],
                    'KET'                   => $rs->fields['description'],
                    'VPETUGAS'              => $rs->fields['name_real'],
                    'VCURR_FMT'             => $base->dbGetOne("SELECT fmtcode FROM gl_currency WHERE gcid=".$rs->fields['gcid']),
                    'VCURR'                 => $rs->fields['gcid'],
                    'VCURR_RATE'            => $rs->fields['curr_rate'],
                    'MATERAI'               => $materai,
                    'ONGKIR'               => $ongkir,
                    'PPN_RP'                => $rs->fields['ppn_rp'],
                    'DISABLE'               => "style='display: none;'",
                    'READ_ONLY'             => "readonly='readonly'",
                    'OFF'                   => "disabled=disabled",
                    'SHOWBTN_SAVE'          => "style='display: none;'",
                    'SHOWBTN_PRINT'         => "",
                    'VTOMBOL_UPDATE'    => ($show_tombol==true)?'':'none',
                    //'HIDE'                  => ($rs_cek_hapus->recordCount()>0)?"style='display:none;'":"",
                    'HIDE'                  => ($rs_cek_hapus->recordCount()>0)?"style='display:none;'":($rsbedaharga=='t'?"style='display:none;'":""),
                    'VTOKO_LAINLAIN'        => $rs->fields['lain_lain'],
        //            'VDISP_LAIN_LAIN'       => ($rs->fields['asal_bayar']=='2' || $rs->fields['asal_bayar']=='4')?"":"none",
                'VDISP_LAIN_LAIN'       => $display_lain_lain,
                'DISP_CANCEL'           => $disp_cancel,
                'VDISABLE_LAIN_LAIN'    => ($rs->fields['asal_bayar']=='2' || $rs->fields['asal_bayar']=='4')?"readonly=\"readonly\"":""
          
           ));
            $total = 0;
            $total_curr = 0;
            while(!$rs->EOF)
            {   
                if($rs->fields['gttid_sub_type']=='bonus')
                {
                    $disc_rp    = $rs->fields['disc_rp'] * $rs->fields['terima'];  // discount itu di simpan per item       
                    $beli       = ($rs->fields['debet']+$disc_rp)/$rs->fields['terima'];
                    //$beli       = ($rs->fields['debet']+($rs->fields['disc_rp']*$rs->fields['terima']))/$rs->fields['terima'];                    
                    $beli_curr  = $beli/$rs->fields['curr_rate'];
                    $discount   = ($disc_rp/($rs->fields['debet']+$disc_rp))*100;
                    $discount   = floatval(number_format($discount,2,'.',''));
                    
                    $disc_curr  = $disc_rp/$rs->fields['curr_rate'];
                }
                else
                {                   
                    //$beli       = ($rs->fields['debet']+($rs->fields['disc_rp']*$rs->fields['terima']))/$rs->fields['terima'];                    
                    /*
                    $disc_rp    = $rs->fields['disc_rp'] * $rs->fields['terima']; // discount itu di simpan per item
                    $beli       = ($rs->fields['debet'] + $disc_rp) / $rs->fields['terima'];
                    $beli_curr  = $beli / $rs->fields['curr_rate'];

                    $discount   = ($disc_rp / ($rs->fields['debet'] + $disc_rp)) * 100;
                    $discount   = floatval(number_format($discount, 2, '.', ''));

                    $disc_curr  = $disc_rp/$rs->fields['curr_rate'];
                    */

                    // Cek Diskon Per Item nya
                    $disc_rp = $rs->fields['disc_rp'] * $rs->fields['terima']; // discount itu di simpan per item

                    // Cek Harga Beli Sesudah PTKP
                    $beli_before_ptkp = ($rs->fields['debet'] + $disc_rp) / $rs->fields['terima'];

                    // B: Cek PTKP
                    // Cek PTKP Dalam %
                    $ptkp = $rs->fields['ptkp'] <> 0 ? ($rs->fields['ptkp'] + 100) / 100 : 0;

                    // Cek Subtotal Sebelum PTKP
                    $subtotal_before_ptkp = $rs->fields['ptkp'] <> 0 ? $rs->fields['debet'] / $ptkp : $rs->fields['debet'];

                    // Cek PTKP Dalam Rp
                    $ptkp_rp = $rs->fields['ptkp'] <> 0 ? ($subtotal_before_ptkp * $rs->fields['ptkp']) / 100 : 0;
                    // E: Cek PTKP

                    // Cek Harga Beli Sebelum Diskon & PTKP
                    $beli = ($subtotal_before_ptkp + $disc_rp) / $rs->fields['terima'];

                    // Cek Harga Beli Sebelum Diskon & PTKP (Curr Rate)
                    $beli_curr  = $beli / $rs->fields['curr_rate'];

                    $discount   = $disc_rp <> 0 ? ($disc_rp / ($subtotal_before_ptkp + $disc_rp)) * 100 : 0;
                    $discount   = floatval(number_format($discount, 2, '.', ''));

                    $disc_curr  = $disc_rp / $rs->fields['curr_rate'];

                    //$diss         = $rs->fields['disc_rp']*$rs->fields['terima'];                
                    //$discount   = $diss/(($diss+$rs->fields['debet'])/100);
                    //$disc_curr  = $diss/$rs->fields['curr_rate'];
                }               
                
                
                $total      = $total + $rs->fields['debet'];
                $total_curr = $total_curr + $rs->fields['debet_curr'];
                (!empty($rs->fields['disc_all'])) ? $disc_all   = $rs->fields['disc_all'] : $disc_all = 0;
                (!empty($rs->fields['ppn_persen'])) ? $ppn_persen   = $rs->fields['ppn_persen'] : $ppn_persen = 0;
              
                $tpl->assignDynamic('row',array(
                            'is_bonus'      => $rs->fields['gttid_sub_type'],
                            'coa_inv'       => $rs->fields['coaid'],
                            'kode_brg'      => addslashes($rs->fields['kode_brg']),
                            'nama_brg'      => addslashes($rs->fields['nama_brg']),
                            'expired'       => date('d-m-Y',strtotime($rs->fields['expired_date'])),
                            'jum_po'        => $rs->fields['jum_po']*1,
                            'sudah_terima'  => $rs->fields['sudah_terima']*1,
                            //'jum_belum'     => $rs->fields['belum_terima']*1,
                            'jum_belum'     => ($rs->fields['jum_po'] - $rs->fields['sudah_terima']) *1,
                            'jum_terima'    => $rs->fields['terima']*1,
                            'satuan'        => addslashes($rs->fields['kode_satuan']),
                            'beli'          => $beli,
                            'beli_curr'     => $beli_curr,
                            'harga_po'      => $rs->fields['harga_po'],
                            'harga_po_curr' => $rs->fields['harga_po_curr'],
                            'discount'      => floatval(number_format($discount,2,'.','')),
                            'disc_rp'       => $rs->fields['disc_rp'],
                            'disc_curr'     => $disc_curr,
                            'no_batch'      => $rs->fields['no_batch'],
                            'subtotal'      => $rs->fields['debet'],
                            'subtotal_curr' => $rs->fields['debet_curr'],
                            'gcssdtdid'        => $rs->fields['gcssdtdid'],                           
                            'is_service'    => $rs->fields['is_service'],
                            'kel_brg'       => $rs->fields['kel_brg'],
                            'is_fixed_asset' => $rs->fields['is_fixed_asset'],
                            'kode_spbgb_d'  => '',
                            'ket_item'      => $rs->fields['ket_item'],
                            'ptkp'          => $rs->fields['ptkp'],
                ));
                $tpl->parseConcatDynamic('row');
                $rs->movenext();
            }
            $total_curr = $total_curr - $disc_all;
            //$ppn_persen = ($ppn_rp /$total) * 100;
            $tot_after_ppn = $total+$ppn_rp- $disc_all+$materai+$ongkir;
            
            $tpl->assign(array(
                'VTOTAL_ALL'      => $total,
                'VTOTAL_ALL_CURR' => $total_curr,
                'PPN_PERSEN'      => $ppn_persen,
                'VTOT_AFTER_PPN'  => $tot_after_ppn,
                'VDISKON_FINAL'   => $disc_all,
            ));
        }
        else
        {
            $tpl->assign('row','');
        }

    #$usergudang = $base->dbgetone("SELECT gudang FROM web_users WHERE login_id = ".$_SESSION['userdata']->login_id);
            
        if($_SESSION['userdata']->is_admin == 't')
        {
            if($is_log=='f')
            {
                $sql_where .= " AND is_req_gudang ='t' AND kode_otoritas = 1 AND is_farmasi='t'";
            }
            elseif($is_log == 't')
            {
                $sql_where .= " AND is_req_gudang = 't' AND is_farmasi = 'f'";
            }
        }
        else
        {
            $usergudang = $base->dbgetone("SELECT gudang FROM web_users WHERE login_id = ".$_SESSION['userdata']->login_id);
            $usergudang = @implode(",",unserialize($usergudang));
            $sql_where = " AND kode_otoritas_d IN (".$usergudang.")";

            if($usergudang==''){
                        die("<script language='javascript'>
            window.alert('Harap Setting Gudang Terlebih dahulu !');
            window.location.replace('?mod=farmasi_list_penerimaan_obat_alkes&is_log=$is_log&".MYSID."');
          </script>");
                }
        }


/*      if($usergudang==''){
            die("<script language='javascript'>
            window.alert('Harap Setting Gudang Terlebih dahulu !');
            window.location.replace('?mod=farmasi_list_penerimaan_obat_alkes&is_log=$is_log&".MYSID."');
          </script>");
        }*/ 

        $cssdrid = $this->get_var('cssdrid');
        $sql_ruang = "SELECT nama,cssdrid FROM cssd_room";
        $rs_ruang  = $base->dbQuery($sql_ruang);
        $cmbgudang  = $rs_ruang->getMenu2('cssdrid',$cssdrid,false,false,0,'class="textbox" required');
        
        $tpl->assign(array(
            'Gudang Penerima'       => $base->getLang('Gudang Penerima'),
            'CMBGUDANGTERIMA'       => $cmbgudang,
        ));
        
        $this->tpl = $tpl;
    } /*}}}*/

    function sub_pilih_item($base) /*{{{*/
    {
        $tpl = $base->_get_tpl('cssd/pilih_item.html');
        $tpl->defineDynamicBlock('row');
        
        //$base->db->debug = true;   
        $key_search  = $this->get_var('key_search');
        $addJOIN     = '';
        $addJOIN2    = '';
            
   
        $tpl->assign(array(
            'Title'         => $base->getLang('List Items'),
            'Jenis Items'   => $base->getLang('Jenis Items'),
            'Cari Item'     => $base->getLang('Cari Item'),
            'CARI'          => $base->getLang('CARI'),
            'Nama Item'     => $base->getLang('Nama Item'),
            'Satuan'        => $base->getLang('Satuan'),
            'No Batch'      => $base->getLang('No Batch'),
            'Di Pesan'      => $base->getLang('Di Pesan'),
            'Sudah diterima'=> $base->getLang('Sudah diterima'),
            'Belum Diterima'=> $base->getLang('Belum diterima'),
            'Harga Beli'    => $base->getLang('Estimasi Harga'),
            'Kode Item'     => $base->getLang('Kode Item'),    
            'Tutup'         => $base->getLang('Tutup'),
            'VKEY'          => $key_search,
            'VASAL_BRG'     => $asal_barang,
            'VIS_LOG'       => $is_log,
            'VNO_PO'        => $this->get_var('no_po'),
            'VKONSINYASI'   => $konsinyasi,
            'PREVNEXT'      => ''
        ));

        if($key_search!=''){
            $addsql = "AND (upper(a.kode_brg) like '%".strtoupper($key_search)."%' OR upper(a.nama_brg) like '%".strtoupper($key_search)."%')";
        }
        
        
        $sql="SELECT a.* FROM cssd_item a WHERE a.is_aktif is true $addsql";
        
        //echo $sql;
        if(!empty($this->P))  $arr=$this->P;
        else if(!empty($this->Q)) $arr=$this->Q;
        
        foreach($arr as $k => $v)
        {
          if($k!='row' && $k!='mod')$add_link .= "&".$k."=".$v;
        }
        $link .= $add_link;
    
        global $QUERY_STRING;
        $QUERY_STRING = $link;  
          
        $p = new TeraNavbar($base,'row');
        $p->show_page_num = false;
        $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
        $l= "";
        $links = $p->getlinks("all","on");
        if(count($links) > 0)
        {
          for ($y = 0; $y < count($links); $y++)
          {
            $l .= $links[$y] ."&nbsp;&nbsp;";
          }
          $tpl->assign('PREVNEXT',$l);
        }
        else
        {
          $tpl->assign('PREVNEXT','');
        }
        
        if($rs->EOF)
        {
            $tpl->assign('row','<tr><td colspan="6">Data tidak ditemukan</td></tr>');
        }
            
        
        $no=1*$arr['row']*$base->kcfg['maxnum'];
        $id=0;
        while((!$rs->EOF))
        {
            $no++;
            $tpl->assignDynamic('row',array(
                    'VNO'         => $no,
                    'VID'         => $id++,  
                    'VCSSDIID'       => $rs->fields['cssdiid'],
                    'VKODE_BRG'   => $rs->fields['kode_brg'],
                    'VCOA_INV'    => $rs->fields['coa_inv'],
                    'VITEM'       => $rs->fields['nama_brg'],
                    'VSATUAN'     => $rs->fields['satuan'],
                    'VHARGA'      => $this->format_money($base,$rs->fields['estimasi_harga']),                   
            ));
            
            $tpl->parseConcatDynamic('row');
            $rs->movenext();
        }
    
        $this->tpl = $tpl;
    } /*}}}*/

    function sub_act_terima_cssd($base){
        // if($_SESSION['userdata']->pid == 1) $base->db->debug=true;
        $kode_terima = $this->get_var('kode_terima');
        $kode_brg = $this->get_var('kode_brg');
        $cssdiid        = $this->get_var('cssdiid');
        $cssdrid        = $this->get_var('cssdrid');
        $jum_terima  = $this->get_var('jum_terima',0);
        $tgl_terima  = $this->get_var('tgl_terima');
        $jam         = $this->get_var('jam');
        $harga         = $this->get_var('harga');

        // echo $tgl_terima;


        $base->db->beginTrans();

        $generate = $base->dbgetone("SELECT nextval('cssd_terima_cssdltid_seq')");
        if($generate==1){
            $no_generate = '00001';
        }else{
            $no_generate = str_pad($generate+1,5,'0',STR_PAD_LEFT);
        }
        // $kode_terima = 'GRN/'.$kode_terima.''.str_replace('-', '', $tgl_terima).''.str_replace(':', '', $jam);
        $kode_terima = 'GRN-'.$kode_terima.''.str_replace('-', '', $tgl_terima).'-'.$no_generate;
        # start insert ke table penerimaan - isal [15 april 2021]
        $cek_terima = $base->dbGetone("SELECT count(cssdltid) from cssd_terima where cssdrid=".$cssdrid." and kode_terima='".$kode_terima."'");
            $rec_terima = array();
            if($cek_terima < 2){
                $rec_terima['kode_terima']  = $kode_terima;
                $rec_terima['cssdrid']         = $cssdrid;
                $rec_terima['create_id']    = $this->S['userdata']->pid;
                $rec_terima['create_time']  = $tgl_terima.' '.$jam;

                $sql  = "SELECT * FROM cssd_terima WHERE 1=2";
                $rs   = $base->dbQuery($sql);
                $sqli = $base->db->getInsertSQL($rs,$rec_terima);
                $ok   = $base->dbQuery($sqli);

            }else{
                $base->db->rollBackTrans();
                die("<script>alert('Simpan Data Stok Gagal !');history.back(-1);</script>");
            }
        # end insert ke table penerimaan - isal [15 april 2021]

        foreach ($cssdiid as $key => $value) {
            $estimasi_harga = str_replace('.','',$harga[$key]);
        // myPrint_r($cssdiid[$key]);
            $id_item = $cssdiid[$key];
            $kd_brg  = $kode_brg[$key];
            $vol     = $jum_terima[$key];


            $cek_item = $base->dbGetone("SELECT count(cssdsid) from cssd_stock where cssdrid=".$cssdrid." AND reff_id='".$kode_terima."' and cssdiid=".$id_item);

            $rec_stok = array();
            if($cek_item == 0){
                $rec_stok['trans_date']      = $tgl_terima;
                $rec_stok['cssdiid']            = $id_item;
                $rec_stok['cssdrid']            = $cssdrid;
                $rec_stok['vol']             = $vol;
                $rec_stok['reff_id']         = $kode_terima;                

                $sql  = "SELECT * FROM cssd_stock WHERE 1=2";
                $rs   = $base->dbQuery($sql);
                $sqli = $base->db->getInsertSQL($rs,$rec_stok);
                $ok   = $base->dbQuery($sqli);
            }else{
                $base->db->rollBackTrans();
                die("<script>alert('Simpan Data Stok Gagal !');history.back(-1);</script>");
            }            

                # start insert ke table detail penerimaan - isal [28 april 2021]            
                $a=0;
                $kode_terima_detail = $kode_terima.''.str_replace(':', '', $jam);     
                $sql  = "SELECT * FROM cssd_terima_detail WHERE 1=2";
                $rs   = $base->dbQuery($sql);
                for($b=1;$b<=$vol;$b++){
                    $a++;  
                    if($a < 10){
                        $kd_generate = '000'.$a;
                    }else if($a >= 10 && $a < 100){
                        $kd_generate = '00'.$a;
                    }else if($a >= 100 && $a < 1000){
                        $kd_generate = '0'.$a;
                    }else{
                        $kd_generate = $a;
                    }
                    // echo $kd_brg.'-'.$kode_terima.'-'.$kd_generate.'<br>';
                    $rec_terima_detail['kode_terima_detail']  = $kd_brg.'-'.$kode_terima.'-'.$kd_generate;
                    $rec_terima_detail['kode_terima']         = $kode_terima;
                    $rec_terima_detail['cssdiid']                = $id_item;
                    $rec_terima_detail['cssdrid']                = $cssdrid;
                    $rec_terima_detail['vol']                 = 1;
                    $rec_terima_detail['create_id']           = $this->S['userdata']->pid;
                    $rec_terima_detail['create_time']         = $tgl_terima.' '.$jam;
		    $rec_terima_detail['harga']               = $estimasi_harga;
		    $rec_terima_detail['is_ready']               = 't';

                    $sqli = $base->db->getInsertSQL($rs,$rec_terima_detail);
                    $ok   = $base->dbQuery($sqli);
                }

                # end insert ke table detail penerimaan - isal [28 april 2021]
                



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

        die("<script>alert('".$error_msg."');window.location.replace('index.php?mod=cssd&cmd=list_penerimaan&');</script>");

    }

    function sub_act_terima($base){
        $kode_terima = $this->get_var('kode_terima');
        $cssdiid        = $this->get_var('cssdiid');
        $cssdrid        = $this->get_var('cssdrid');
        $jml_terima  = $this->get_var('jml_terima',0);
        $tgl_terima  = $this->get_var('tgl_terima');
        $jam         = $this->get_var('jam');

        $base->db->beginTrans();

        $kode_terima = $kode_terima.''.str_replace(':', '', $jam);

        foreach ($cssdiid as $key => $value) {
            $id_item = $cssdiid[$value];
            $vol     = $jml_terima[$value];

            $cek_item = $base->dbGetone("SELECT count(cssdsid) from cssd_stock where cssdrid=".$cssdrid." and cssdiid=".$id_item);

            $rec_stok = array();
            if($cek_item == 0){
                $rec_stok['cssdiid']            = $id_item;
                $rec_stok['cssdrid']            = $cssdrid;
                $rec_stok['vol']             = $vol;
                $rec_stok['tipe_transaksi']  = 1;

                $sql  = "SELECT * FROM cssd_stock WHERE 1=2";
                $rs   = $base->dbQuery($sql);
                $sqli = $base->db->getInsertSQL($rs,$rec_stok);
                $ok   = $base->dbQuery($sqli);
            }else{
                $sqli = "UPDATE cssd_stock
                                 SET vol = vol + ".$vol."
                                 WHERE cssdrid=".$cssdrid." and cssdiid=".$id_item;
                $ok = $base->dbquery($sqli);
            }

            # start insert ke table penerimaan - isal [15 april 2021]
            $cek_terima = $base->dbGetone("SELECT count(cssdltid) from cssd_terima where cssdrid=".$cssdrid." and kode_terima='".$kode_terima."'");
            $rec_terima = array();
            if($cek_item == 0){
                $rec_terima['kode_terima']  = $kode_terima;
                $rec_terima['cssdrid']         = $cssdrid;
                $rec_terima['vol']          = $vol;
                $rec_terima['create_id']    = $this->S['userdata']->pid;
                $rec_terima['create_time']  = $tgl_terima.' '.$jam;

                $sql  = "SELECT * FROM cssd_terima WHERE 1=2";
                $rs   = $base->dbQuery($sql);
                $sqli = $base->db->getInsertSQL($rs,$rec_terima);
                $ok   = $base->dbQuery($sqli);
            }else{
                $sqli = "UPDATE cssd_terima
                                 SET vol = vol + ".$vol."
                                 WHERE  cssdrid=".$cssdrid." and kode_terima=".$kode_terima;
                $ok = $base->dbquery($sqli);
            }
            # end insert ke table penerimaan - isal [15 april 2021]

            # start insert ke table detail penerimaan - isal [28 april 2021]
            // $a=0;
            // for($b=1;$b<=$vol[$key];$b++){
            //     $a++;
                   
            // }
            # end insert ke table detail penerimaan - isal [28 april 2021]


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

        die("<script>alert('".$error_msg."');window.opener.location.reload();window.close();</script>");

    }

    function sub_list_mutasi($base){
       //  $base->db->debug=true;
        if ($this->get_var('xls') == 'yes')
        {
          $tpl = $base->_get_tpl('cssd/list_mutasi_xls.html');
          $tpl->defineDynamicBlock(array('row','xlshide'));
          $tpl->Assign('xlshide','');
          header('content-type: application/vnd.ms-excel');
          header('Content-Disposition: attachment; filename=list_penerimaan.xls');

          $filename = $base->kcfg['basedir']."/images/style.css";
          $fd       = fopen ($filename, "r");
          $css      = fread ($fd, filesize ($filename));
          fclose ($fd);
          $filename = $base->kcfg['basedir']."assets/styles/reset.css";
          $fd       = fopen ($filename, "r");
          $css     .= fread ($fd, filesize ($filename));
          fclose ($fd);
          $filename = $base->kcfg['basedir']."assets/styles/frame.css";
          $fd       = fopen ($filename, "r");
          $css     .= fread ($fd, filesize ($filename));
          fclose ($fd);
          $newtpl   = $base->_get_tpl('cssd/one_var.html');
          $newtpl->assign('ONE'  , '<html><head><style>'.$css.'</style></head><body>');
          $newtpl->parseConcat();
        }
        else
        {
            $tpl = $base->_get_tpl('cssd/list_mutasi.html');
            $tpl->defineDynamicBlock('row');
    }

    $cek_so = $base->dbGetone("SELECT count(cssdsoid) from cssd_stok_opname where is_freeze is true");
        if($cek_so > 0){
                die("<script>alert('Sedang Berlangsung Proses Stok Opname.');window.location.replace('index.php?mod=cssd');</script>");
        }

        $start = $this->get_var('startdate', date('d-m-Y'));
        $end = $this->get_var('enddate', date('d-m-Y'));
        $kd_transfer = $this->get_var('kd_transfer');
        $key_name = $this->get_var('key_name');
        $cssdrid = $this->get_var('cssdrid');
        $cssdrid_tujuan = $this->get_var('cssdrid_tujuan');

        $sql_ruang = "SELECT nama,cssdrid FROM cssd_room";
        $rs_ruang  = $base->dbQuery($sql_ruang);
        $cmbgudang  = $rs_ruang->getMenu2('cssdrid',$cssdrid,true,false,0,'class="textbox"');

        $rs_ruang_tujuan  = $base->dbQuery($sql_ruang);
        $cmbgudang_tujuan  = $rs_ruang_tujuan->getMenu2('cssdrid_tujuan',$cssdrid_tujuan,true,false,0,'class="textbox"');

        $tpl->assign(array(
            'VSTART'  => $start,
            'VEND'    => $end,
            'kd_transfer'    => $kd_transfer,
            'key_name'    => $key_name,
            'CMBGUDANG'    => $cmbgudang,
            'CMBGUDANG_TUJUAN'    => $cmbgudang_tujuan,
        ));

        if($kd_transfer!=''){
            $addsql .="AND a.kode_transfer='".$kd_transfer."' ";
        }

        if($key_name!=''){
            $addsql .="AND (upper(b.kode_brg) like '%%".strtoupper($key_name)."%%' OR upper(b.nama_brg) like '%%".strtoupper($key_name)."%%') ";
        }

        if($cssdrid!=''){
            $addsql .="AND a.cssdrid_from='".$cssdrid."' ";
        }

        if($cssdrid_tujuan!=''){
            $addsql .="AND a.cssdrid_to='".$cssdrid_tujuan."' ";
        }

        $sql = "SELECT a.*,b.nama_brg,c.nama,get_name(a.create_id) as user_input,d.nama|| ' - ' || (SELECT f.nama FROM cssd_movement e,cssd_room f where e.cssdrid_to=f.cssdrid and e.cssdrid_from=-1 and a.kode_transfer=e.kode_transfer LIMIT 1) as ruang_tujuan
                FROM cssd_movement a,cssd_item b,cssd_room c,cssd_room d
                WHERE a.cssdiid=b.cssdiid and a.cssdrid_from=c.cssdrid and a.cssdrid_to=d.cssdrid and a.is_posted is true AND a.is_unit is not true AND a.cssdrid_from !='-1'
                AND date(a.tgl_transfer) between date('".$start."') AND date('".$end."') $addsql
                ORDER BY a.kode_transfer,a.cssdmid";
        $rs  = $base->dbQuery($sql);

        $kode_movement = '';
        if($rs->EOF){
            $tpl->assign('row', '<tr><td align="center" colspan="4">Data Tidak Ditemukan</td></tr>');
        }
        while (!$rs->EOF){

            if($kode_movement != $rs->fields['kode_transfer']){
                $tpl->assignDynamic('row',array(
                    'vtgl_terima'    => $rs->fields['user_input'].'<br><p1 style="color:red"> [ '.$rs->fields['create_time'].' ]',
                    'vkode_asset'   => $rs->fields['kode_terima_detail'],
                    'vkode_mutasi'   => $rs->fields['kode_transfer'],
                    'vnama_item'     => $rs->fields['nama_brg'],
                    'vgudang_asal'    => $rs->fields['nama'],
                    'vgudang_tujuan'  => $rs->fields['ruang_tujuan'],
                    'disp_id'        => '',
                ));
            }else{
                $tpl->assignDynamic('row',array(
                    'vtgl_terima'    => '',
                    'vkode_asset'   => $rs->fields['kode_terima_detail'],
                    'vkode_mutasi'   => '',
                    'vnama_item'     => $rs->fields['nama_brg'],
                    'vgudang_asal'  => '',
                    'vgudang_tujuan'  => '',
                    'disp_id'        => 'none',
                ));
            }
            $kode_movement = $rs->fields['kode_transfer'];

            $tpl->parseConcatDynamic('row');
            $rs->moveNext();
        }

        $this->tpl = $tpl;
    }

    function sub_mutasi_cssd($base) /*{{{*/
    {
       // if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;
      $tpl = $base->_get_tpl('cssd/mutasi_cssd.html');
      $tpl->defineDynamicBlock('row');
        
        $is_cost = $this->get_var('is_cost');
    $from         = $this->get_var('from');
   $asal         = $this->get_var('asal');
      $amprah_id    = $this->get_var('amprah_id');

    $dispcost = 'style="display:none"'; 

   
        $vmod = 'cssd';
        $vcmd = 'act_mutasi_cssd';
        $vcmd_back = 'list_mutasi';
        $disp = '';   
      $title = $base->getLang('Distribusi Barang CSSD');
                        
    
    // jika cost item usage, munculkan pilihan untuk memilih coa cost nya
    if($dispcost == '')
    {
      // default dari kategori barang
      $coaidcost = '';
      
      $sql_cb = "select coacode||' - '||coaname,coaid from gl_coa WHERE coacode like '5%' and allow_post = 't' order by coacode";
      $rs_cb = $base->dbquery($sql_cb);     
      $cmbcoacost = $rs_cb->getmenu2('coaidcost',$coaidcost,true,false,0,'class="textbox"');
    }

    if ($amprah_id != '' || $asal == 'amprah') {       
        $sqla = "SELECT a.*, b.otoritas_d AS nama_ruang , c.otoritas_d AS nama_ruang_tujuan
                FROM spb_gudang_kecil a
                INNER JOIN mst_otoritas_d b ON (a.kode_gk=b.kode_otoritas_d)
                INNER JOIN mst_otoritas_d c ON (a.kode_gk_tujuan=c.kode_otoritas_d)
                WHERE status <> '0' AND a.kode_spbgk = '$amprah_id'";
        $rsa = $base->dbQuery($sqla);

        if ($rsa->EOF)
          $amprah_id = $amprah_kode_gk = $amprah_nama_ruang = $amprah_kode_gk_asal = $amprah_nama_ruang_asal = '';
        else {
          $amprah_id = $rsa->fields['kode_spbgk'];
          $amprah_kode_gk = $rsa->fields['kode_gk'];
          $amprah_nama_ruang = $rsa->fields['nama_ruang'];
          $amprah_kode_gk_asal = $rsa->fields['kode_gk_tujuan'];
          $amprah_nama_ruang_asal = $rsa->fields['nama_ruang_tujuan'];
        }
      }

        $tpl->assign(array(
        'VAMPRAH_ID'              => $amprah_id != '' ? $amprah_id : '',
              'VAMPRAH_KODE_GK'         => $amprah_id != '' ? $amprah_kode_gk : '',
              'VAMPRAH_NAMA_RUANG'      => $amprah_id != '' ? $amprah_nama_ruang : '',
              'VAMPRAH_KODE_GK_ASAL'    => $amprah_id != '' ? $amprah_kode_gk_asal : '',
              'VAMPRAH_NAMA_RUANG_ASAL' => $amprah_id != '' ? $amprah_nama_ruang_asal : '',

              'TITLE'              => ($is_cost=='yes')?$base->getLang('Pemakaian Barang di Unit/Bagian'):$title,
              'Tanggal'            => $base->getLang('Tanggal'),
              'Permintaan Ruangan' => $base->getLang('Permintaaan Ruangan'),
              'Tujuan Pengiriman'  => $base->getLang('Tujuan Pengiriman'),
              'Ruang Asal Pengirim'=> $base->getLang('Ruang Asal Pengirim'),
              'KET'                => $base->getLang('Keterangan'),
        'FROM'         => $from,
              'VIS_COST'           => $is_cost,
              'tgl1'               => date('d-m-Y'),
              'Legend'             => $base->getLang('Legend'),
              'Simpan'             => $base->getLang('Simpan'),
              'Tambah Item'        => $base->getLang('Tambah Item'),
              'Kode Item'          => $base->getLang('Kode Item'),
              'Nama Item'          => $base->getLang('Nama Item'),
              'Satuan'             => $base->getLang('satuan'),
              'Stok'               => $base->getLang('Stok'),
              'JML REQ'            => $base->getLang('JML Permintaan'),
              'JML KIRIM'          => $base->getLang('JML Kirim'),
              'Action'             => $base->getLang('Action'),
              'Hapus Item'         => $base->getLang('Hapus Item'),
              'Back'               => $base->getLang('Kembali'), 
        'MinStock'           => $base->getLang('MinStock G.Tujuan'), 
        'MaxStock'           => $base->getLang('MaxStock G.Tujuan'), 
        'Stock'              => $base->getLang('Stock G.Tujuan'), 
              'Harap menghapus stok yang kosong' => $base->getLang('Harap menghapus stok yang kosong'),
              'Permintaan melebihi stok'         => $base->getLang('Permintaan melebihi stok'),   
        'VNONE'            => $disp,
        'CMBCOACOST'      => $cmbcoacost,
        'DISPLAYCOACOST'    => $dispcost,
              'VMOD'               => $vmod,
              'VCMD'               => $vcmd,
              'VCMD_BACK'          => $vcmd_back,
              'VFROM'              => $from,
        'VDISP'      => ($is_cost=='yes') ? '' : 'style="display:none;"',
              'SID'                => MYSID
        ));
        
        $this->tpl = $tpl;
    }/*}}}*/     

    function sub_act_mutasi_cssd($base){
         // if($this->S['userdata']->pid==1)$base->db->debug=true;
        $kode_terima_detail   = $this->get_var('kode_asset');
        $kode_transfer= $this->get_var('kode_transfer');
        $kode_brg     = $this->get_var('kode_brg');
        $cssdiid         = $this->get_var('cssdiid');
        $cssdrid_from    = $this->get_var('kode_gk_asal');
        $cssdrid_to    = $this->get_var('kode_gk_tujuan');
        $jum_terima   = $this->get_var('stok',0);
        $tgl_transfer = $this->get_var('tgl_transfer');
        $jam          = date('H:i:s');
        $arr_src = $this->get_var('src');

        // echo $tgl_terima;


        $base->db->beginTrans();

         $generate = $base->dbgetone("SELECT nextval('cssd_movement_cssdmid_seq')");
        if($generate==1){
            $no_generate = '00001';
        }else{
            $no_generate = str_pad($generate+1,5,'0',STR_PAD_LEFT);
        }

        // $kode_transfer = 'MOV-'.$kode_transfer.''.str_replace('-', '', $tgl_transfer).''.str_replace(':', '', $jam);
        $kode_transfer = 'MOV-'.$kode_transfer.''.str_replace('-', '', $tgl_transfer).'-'.$no_generate;

        foreach ($kode_terima_detail as $key => $value) {
        // myPrint_r($kode_terima_detail[$key]);
            $kode_asset = $kode_terima_detail[$key];
            $id_item = $cssdiid[$key];
            $kd_brg  = $kode_brg[$key];
            $vol     = $jum_terima[$key];
            $src     = $arr_src[$key];

            # start insert stok gudang asal - gudang temporary ke table stok - isal [25 mei 2021]
            $cek_item_temporary = $base->dbGetone("SELECT count(cssdsid) from cssd_stock where cssdrid=-1 and reff_id='".$kode_transfer."' and cssdiid=".$id_item);

            $rec_stok = array();
            if($cek_item_temporary == 0){
                $rec_stok['trans_date']   = $tgl_transfer;
                $rec_stok['cssdiid']      = $id_item;
                $rec_stok['cssdrid']      = -1;
                $rec_stok['vol']          = $vol;
                $rec_stok['reff_id']      = $kode_transfer;

                $sql  = "SELECT * FROM cssd_stock WHERE 1=2";
                $rs   = $base->dbQuery($sql);
                $sqli = $base->db->getInsertSQL($rs,$rec_stok);
                $ok   = $base->dbQuery($sqli);
            }else{
                $sqli = "UPDATE cssd_stock
                                 SET vol = vol + ".$vol."
                                 WHERE cssdrid=-1 and reff_id='".$kode_transfer."' and cssdiid=".$id_item;
                $ok = $base->dbquery($sqli);
            }
    	    # end insert stok gudang asal - gudang temporary ke table stok - isal [25 mei 2021]

            if ($src == '1') {
        	    # start update ready stok ke table penerimaan - isal [27 oktober 2021]
                $sqli = "UPDATE cssd_terima_detail SET is_ready='f' where kode_terima_detail='".$kode_asset."'";
                $ok = $base->dbquery($sqli);
                # end update ready stok ke table penerimaan - isal [27 oktober 2021]
            }

            # start kurangi stok asal - isal
            $cek_item_asal = $base->dbGetone("SELECT count(cssdsid) from cssd_stock where cssdrid=".$cssdrid_from." and reff_id='".$kode_transfer."' and cssdiid=".$id_item);

            $rec_stok_asal = array();
            if($cek_item_asal == 0){
                $rec_stok_asal['trans_date']   = $tgl_transfer;
                $rec_stok_asal['cssdiid']         = $id_item;
                $rec_stok_asal['cssdrid']         = $cssdrid_from;
                $rec_stok_asal['vol']          = -$vol;
                $rec_stok_asal['reff_id']      = $kode_transfer;

                $sql  = "SELECT * FROM cssd_stock WHERE 1=2";
                $rs   = $base->dbQuery($sql);
                $sqli = $base->db->getInsertSQL($rs,$rec_stok_asal);
                $ok   = $base->dbQuery($sqli);
            }else{
                $sqli = "UPDATE cssd_stock
                                 SET vol = vol + -".$vol."
                                 WHERE cssdrid=".$cssdrid_from." and reff_id='".$kode_transfer."' and cssdiid=".$id_item;
                $ok = $base->dbquery($sqli);
            }
            // $sqli = "UPDATE cssd_stock
            //                  SET vol = vol - ".$vol."
            //                  WHERE cssdrid=".$cssdrid_from." and cssdiid=".$id_item;
            // $ok = $base->dbquery($sqli);
            # end kurangi stok asal - isal

            # start insert ke gudang tujuan dari gudang temporary table mutasi - isal [25 mei 2021]
            $cek_transfer_temporary = $base->dbGetone("SELECT count(cssdmid) from cssd_movement where cssdrid_to=-1 and is_posted is true and kode_terima_detail='".$kode_asset."' and kode_transfer='".$kode_transfer."' and cssdiid=".$id_item);
            $rec_transfer_temporary = array();
            if($cek_transfer_temporary == 0){
                $rec_transfer['kode_terima_detail']  = $kode_asset;
                $rec_transfer['kode_transfer']  = $kode_transfer;
                $rec_transfer['tgl_transfer'] = $tgl_transfer;
                $rec_transfer['cssdiid']         = $id_item;
                $rec_transfer['cssdrid_from']    = $cssdrid_from;
                $rec_transfer['cssdrid_to']      = -1;
                $rec_transfer['vol']          = $vol;
                $rec_transfer['create_id']    = $this->S['userdata']->pid;
                $rec_transfer['create_time']  = $tgl_transfer.' '.$jam;
                $rec_transfer['is_posted']    = 't';

                $sql  = "SELECT * FROM cssd_movement WHERE 1=2";
                $rs   = $base->dbQuery($sql);
                $sqli = $base->db->getInsertSQL($rs,$rec_transfer);
                $ok   = $base->dbQuery($sqli);
                              
            }else{
                $sqli = "UPDATE cssd_movement
                                 SET vol = vol + ".$vol."
                                 WHERE  cssdrid_to=-1 and kode_terima_detail='".$kode_asset."' and is_posted is true and cssdiid=".$id_item;
                $ok = $base->dbquery($sqli);
            }                
            # end insert ke gudang tujuan dari gudang temporary table mutasi - isal [25 mei 2021]        

            # start insert ke gudang temporary - gudang tujuan table mutasi - isal [25 mei 2021]
            $cek_transfer_approve = $base->dbGetone("SELECT count(cssdmid) from cssd_movement where cssdrid_from=-1 and is_posted is not true and kode_terima_detail='".$kode_asset."' and kode_transfer='".$kode_transfer."' and cssdiid=".$id_item);
            $rec_transfer_approve = array();
            if($cek_transfer_approve == 0){
                $rec_transfer_approve['kode_terima_detail']  = $kode_asset;
                $rec_transfer_approve['kode_transfer']  = $kode_transfer;
                $rec_transfer_approve['tgl_transfer'] = $tgl_transfer;
                $rec_transfer_approve['cssdiid']         = $id_item;
                $rec_transfer_approve['cssdrid_from']    = -1;
                $rec_transfer_approve['cssdrid_to']      = $cssdrid_to;
                $rec_transfer_approve['vol']          = $vol;
                $rec_transfer_approve['create_id']    = $this->S['userdata']->pid;
                $rec_transfer_approve['create_time']  = $tgl_transfer.' '.$jam;
                $rec_transfer_approve['is_posted']    = 'f';

                $sql  = "SELECT * FROM cssd_movement WHERE 1=2";
                $rs   = $base->dbQuery($sql);
                $sqli = $base->db->getInsertSQL($rs,$rec_transfer_approve);
                $ok   = $base->dbQuery($sqli);
                              
            }else{
                $sqli = "UPDATE cssd_movement
                                 SET vol = vol + ".$vol."
                                 WHERE  cssdrid_from=-1 and kode_terima_detail='".$kode_asset."' and is_posted is not true and cssdiid=".$id_item;
                $ok = $base->dbquery($sqli);
            }
            # end insert ke gudang temporary - gudang tujuan table mutasi - isal [25 mei 2021]    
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

        die("<script>alert('".$error_msg."');window.location.replace('index.php?mod=cssd&cmd=list_mutasi');</script>");

    }

    function sub_list_konfirmasi_mutasi($base){
        // $base->db->debug=true;
        $tpl = $base->_get_tpl('cssd/list_konfirmasi_mutasi.html');
        $tpl->defineDynamicBlock('row');

        $start = $this->get_var('startdate', date('d-m-Y'));
        $end = $this->get_var('enddate', date('d-m-Y'));
        $kd_transfer = $this->get_var('kd_transfer');
        $key_name = $this->get_var('key_name');
        $cssdrid = $this->get_var('cssdrid');
        $cssdrid_tujuan = $this->get_var('cssdrid_tujuan');
        $status = $this->get_var('status','f');
        $mod = $this->get_var('mod');

        $sql_ruang = "SELECT nama,cssdrid FROM cssd_room";
        $rs_ruang  = $base->dbQuery($sql_ruang);
        $cmbgudang  = $rs_ruang->getMenu2('cssdrid',$cssdrid,true,false,0,'class="textbox"');

        $rs_ruang_tujuan  = $base->dbQuery($sql_ruang);
        $cmbgudang_tujuan  = $rs_ruang_tujuan->getMenu2('cssdrid_tujuan',$cssdrid_tujuan,true,false,0,'class="textbox"');

        $sql_status = "SELECT 'Semua' as name,'0' as id
                       UNION ALL
                       SELECT 'Belum Konfirmasi' as name,'f' as id
                       UNION ALL
                       SELECT 'Sudah Konfirmasi' as name,'t' as id";
        $rs_status  = $base->dbQuery($sql_status);

        $cb_status = $rs_status->getMenu2('status',$status, false, false,0,'class="textbox"');

        $tpl->assign(array(
            'VMOD'  => $mod,
            'VSTART'  => $start,
            'VEND'    => $end,
            'kd_transfer'    => $kd_transfer,
            'key_name'    => $key_name,
            'CMBGUDANG'    => $cmbgudang,
            'CMBGUDANG_TUJUAN'    => $cmbgudang_tujuan,
            'CB_STATUS'    => $cb_status,
        ));

        if($kd_transfer!=''){
            $addsql .="AND a.kode_transfer='".$kd_transfer."' ";
        }

        if($key_name!=''){
            $addsql .="AND (upper(b.kode_brg) like '%%".strtoupper($key_name)."%%' OR upper(b.nama_brg) like '%%".strtoupper($key_name)."%%') ";
        }

        if($cssdrid!=''){
            $addsql .="AND a.cssdrid_from='".$cssdrid."' ";
        }

        if($cssdrid_tujuan!=''){
            $addsql .="AND a.cssdrid_to='".$cssdrid_tujuan."' ";
        }

        if($status=='f'){
            $addsql .="AND a.is_posted='".$status."' ";
        }else if($status=='t'){
            $addsql .="AND a.is_posted='".$status."' ";
        }else{
            $addsql .="";
        }

        $sql = "SELECT a.*,b.nama_brg,c.nama,get_name(a.create_id) as user_input,d.nama as ruang_tujuan,get_name(a.user_konfirmasi) as user_konfirmasi
                FROM cssd_movement a,cssd_item b,cssd_room c,cssd_room d
                WHERE a.cssdiid=b.cssdiid and a.cssdrid_from=c.cssdrid and a.cssdrid_to=d.cssdrid and a.cssdrid_from = -1 and a.is_unit is not true
                AND date(a.tgl_transfer) between date('".$start."') AND date('".$end."') $addsql
                ORDER BY a.kode_transfer,a.cssdmid";
        $rs  = $base->dbQuery($sql);

        $kode_movement = '';
        $dp = new dateparse;
        if($rs->EOF){
            $tpl->assign('row', '<tr><td align="center" colspan="4">Data Tidak Ditemukan</td></tr>');
        }
        while (!$rs->EOF){

            if($kode_movement != $rs->fields['kode_transfer']){
                if($rs->fields['is_posted']!='t'){
                    $btn_konfirmasi = "<input class='btn btn-small btn-default' type='button' value=' Konfirmasi  ' onclick=\"konfirmasi('".$rs->fields['kode_transfer']."')\" />";  
                    $disp_cancel = 'none';  
                }else{
                    $btn_konfirmasi = '<p1 style="color:#000;text-align:center"><b>Approved</b></p1><br> <p1 style="color:red"> [ '.$rs->fields['user_konfirmasi'].' - '.$dp->dbtstamp2stringlong($rs->fields['tgl_konfirmasi']).' ] <br>';
                    $disp_cancel = '';
                    // $btn_konfirmasi .= "<input class='btn btn-small btn-default' type='button' value=' Cancel Mutasi  ' onclick=\"konfirmasi('".$rs->fields['kode_transfer']."')\" />";    
                }
                
                $tpl->assignDynamic('row',array(
                    'vtgl_terima'    => $rs->fields['user_input'].'<br><p1 style="color:red"> [ '.$dp->dbtstamp2stringlong($rs->fields['create_time']).' ]',
                    'vkode_asset'   => $rs->fields['kode_terima_detail'],
                    'vkode_mutasi'   => $rs->fields['kode_transfer'],
                    'vnama_item'     => $rs->fields['nama_brg'],
                    'vgudang_asal'    => $rs->fields['nama'],
                    'vgudang_tujuan'  => $rs->fields['ruang_tujuan'],
                    'btn_konfirmasi'     => $btn_konfirmasi,
                    'disp_id'     => '',
                    'disp_cancel'     => $disp_cancel,
                ));
            }else{
                $tpl->assignDynamic('row',array(
                    'vtgl_terima'    => '',
                    'vkode_asset'   => $rs->fields['kode_terima_detail'],
                    'vkode_mutasi'   => '',
                    'vnama_item'     => $rs->fields['nama_brg'],
                    'vgudang_asal'  => '',
                    'vgudang_tujuan'  => '',
                    'btn_konfirmasi'  => '',
                    'disp_id'     => 'none',
                    'disp_cancel'     => 'none',
                ));
            }
            $kode_movement = $rs->fields['kode_transfer'];

            $tpl->parseConcatDynamic('row');
            $rs->moveNext();
        }

        $this->tpl = $tpl;
    }

    function sub_act_konfirmasi_mutasi($base){
//        $base->db->debug=true;
        $kode_transfer = $this->get_var('kode_transfer');
        $keterangan = $this->get_var('keterangan');
        $tgl_transfer = date('Y-m-d');

        // $tpl->defineDynamicBlock('row');

        $sql = "SELECT a.* FROM cssd_movement a WHERE a.cssdrid_from = -1 and a.is_posted is not true and a.kode_transfer = '".$kode_transfer."' ORDER BY a.kode_transfer";
        $rs  = $base->dbQuery($sql);

        $base->db->beginTrans();
 
        while (!$rs->EOF){
            $vol = $rs->fields['vol'];
            $id_item = $rs->fields['cssdiid'];
            $cssdrid_to = $rs->fields['cssdrid_to'];

            # start kurangi stok gudang temporary ke table stok - isal [3 juni 2021]                        
            $sqli = "INSERT INTO cssd_stock (trans_date,cssdiid,cssdrid,vol,reff_id) VALUES ('".$tgl_transfer."',".$id_item.",-1,-".$vol.",'".$kode_transfer."')";
            $ok = $base->dbquery($sqli);            
            #end kurangi stok gudang temporary ke table stok - isal [3 juni 2021]
            
            // $sqli = "UPDATE cssd_stock
            //          SET vol = vol - ".$vol."
            //          WHERE cssdrid=-1 and cssdiid=".$id_item;
            // $ok = $base->dbquery($sqli);

            # start insert stok gudang temporary - gudang tujuan ke table stok - isal [25 mei 2021]            
            // $cek_item = $base->dbGetone("SELECT count(cssdsid) from cssd_stock where cssdrid=".$cssdrid_to." and reff_id='".$kode_transfer."' and cssdiid=".$id_item);

            // if($cek_item==0){
                $sqli = "INSERT INTO cssd_stock (trans_date,cssdiid,cssdrid,vol,reff_id) VALUES ('".$tgl_transfer."',".$id_item.",".$cssdrid_to.",".$vol.",'".$kode_transfer."')";
                $ok = $base->dbquery($sqli);          
            // }else{
            //     $sqli = "UPDATE cssd_stock
            //      SET vol = vol + ".$vol."
            //      WHERE cssdrid=".$cssdrid_to." and reff_id='".$kode_transfer."' and cssdiid=".$id_item;
            //     $ok = $base->dbquery($sqli);      
            // }
            #end insert stok gudang temporary - gudang tujuan ke table stok - isal [25 mei 2021]


            $rs->movenext();
        }

        # start posting stok ke tabel mutasi - isal [25 mei 2021]
        if($ok){
            $sqli = "UPDATE cssd_movement SET is_posted = 't',user_konfirmasi='".$this->S['userdata']->pid."',tgl_konfirmasi='now()',keterangan_konfirmasi='".$keterangan."' WHERE kode_transfer='".$kode_transfer."' and is_posted is not true";
            $ok = $base->dbquery($sqli); 
        }
        # end posting stok ke tabel mutasi - isal [25 mei 2021]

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

        die("<script>alert('".$error_msg."');window.close();window.opener.location.reload();</script>");

    }

    function sub_mutasi_baru($base){
        $tpl = $base->_get_tpl('cssd/mutasi_baru.html');

        $cssdiid = $this->get_var('cssdiid');
        $kode_brg = $this->get_var('kode_brg');
        $nama_brg = $this->get_var('nama_brg');
        $cssdrid = $this->get_var('cssdrid',0);
        $cssdrid_tujuan = $this->get_var('cssdrid_tujuan',0);
        $ruang_asal = $this->get_var('ruang_asal');
        $cssdsid = $this->get_var('cssdsid');
        $jumlah_asal = $this->get_var('stok');
        $jumlah_tujuan = $this->get_var('jumlah_tujuan',0);
        $act = $this->get_var('act');

        $tpl->defineDynamicBlock('row');

        $sql_ruang = "SELECT nama,cssdrid FROM cssd_room";
        $rs_ruang  = $base->dbQuery($sql_ruang);
        $cb_ruang  = $rs_ruang->getMenu2('cssdrid_tujuan',$cssdrid_tujuan,true,false,0,'class="textbox" required');

        $sql_ruang_asal = "SELECT nama,cssdrid FROM cssd_room";
        $rs_ruang_asal  = $base->dbQuery($sql_ruang_asal);
        $cb_ruang_asal  = $rs_ruang_asal->getMenu2('cssdrid',$cssdrid,true,false,0,'class="textbox" required');



        $kode_mutasi = 'MOV-'.str_replace('-','',date('d-m-Y'));

        $tpl->Assign(array(
            'vkode_brg'      => $kode_brg,
            'vnama_brg'      => $nama_brg,
            'vruang_asal'      => $cssdrid !='' ? $base->dbGetone("SELECT nama from cssd_room where cssdrid=".$cssdrid) :'',
            'vjumlah_asal'      => $jumlah_asal,
            'vjumlah_tujuan'      => $jumlah_tujuan,
            'vcssdiid'      => $cssdiid,
            'vcssdrid'      => $cssdrid,
            'vcssdsid'      => $cssdsid,
            'kode'      => $kode,
            'kode_mutasi'      => $kode_mutasi,
            'cb_ruang'  => $cb_ruang,
            'cb_ruang_asal'  => $cb_ruang_asal,
            'vtgl_mutasi'           => date('d-m-Y'),
            'TIMENOW'                       => date('H:i:s'),
        ));

        $sql = "SELECT a.*,b.vol as stok_ruangan,c.nama FROM cssd_item a,cssd_stock b,cssd_room c WHERE b.cssdrid=c.cssdrid and a.cssdiid=b.cssdiid and b.vol > 0 and a.is_aktif is true and b.cssdrid=".$cssdrid." ORDER BY a.kode_brg";
        $rs  = $base->dbQuery($sql);

        if($rs->EOF){
            $tpl->assign('row','<tr><td colspan=4 style="text-align:center">Data Tidak Ditemukan</td></tr>');
        }

        while (!$rs->EOF) {

            $tpl->assignDynamic('row',array(
                'vkode_barang'  => $rs->fields['kode_brg'],
                'vnama_barang'  => $rs->fields['nama_brg'],
                'vstok'         => $rs->fields['stok_ruangan'],
                'vcssdiid'         => $rs->fields['cssdiid'],
            ));

            $tpl->parseConcatDynamic('row');
            $rs->movenext();
        }


        $this->tpl = $tpl;
    }    

    function sub_popup_select_ruangan($base) /*{{{*/
    {
        $tpl = $base->_get_tpl('select_ruangan.html');
        $tpl->defineDynamicBlock('row');
    // if($_SESSION['userdata']->pid == 1) $base->db->debug =truE;
        $key = $this->get_var('key');
        $asal = $this->get_var('asal');
  $is_cost = $this->get_var('is_cost');   
        $from = $this->get_var('from');
   
    if($asal == 'asal')
    {
      if($from == 'depo')
        //$filter = " AND kode_otoritas=2 AND is_apotek <> '1' AND (is_farmasi='f' OR is_farmasi IS NULL)";
        // $filter = " AND kode_otoritas in (2,5,6) ";
        $filter = "";
      if($from == 'apotek')
        //$filter = " AND kode_otoritas IN(5,6) AND is_apotek = '1' ";
        $filter = " AND kode_otoritas IN(2) AND is_apotek = '1' ";
      if($from=='')
        $filter = "";
      if($is_cost == 'yes')
        $filter = " ";
    }
    if($asal == 'tujuan')
    {
      if($from == 'apotek')
        $filter = " ";
      if($from == '')
        $filter = "";
            
    }
    
        $tpl->assign(array(
              'TITLE'        => $base->getLang('List Ruangan'),
              'Cari'         => $base->getLang('cari'),
              'Tutup'        => $base->getLang('Tutup'),
              'Nama Ruangan' => $base->getLang('Nama Ruangan'),
              'Pilih'        => $base->getLang('Pilih'),
              'VKEY'         => $key,
          'VASAL'        => $asal,
          'vmod'         => $this->get_var('mod'),
          'vcmd'         => $this->get_var('cmd'),
              'VFROM'        => $from 
        ));        
    
        $addSQL = ($key=='')?"":" AND LOWER(nama) LIKE LOWER('%$key%')";
        $sql = "SELECT nama,cssdrid FROM cssd_room where cssdrid > 0 $addSQL ORDER BY nama";
        
        if(!empty($this->P))  
            $arr=$this->P;
        else if(!empty($this->Q)) 
            $arr=$this->Q;
     
        $p = new TeraNavbar($base,'row');
        $p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...
        if ($this->get_var('xls') == 'yes')
        {
          $rs = $base->dbquery($sql); //ngga ada paging
        }
        else
        {
          $rs = $p->Execute($sql,($base->kcfg['maxnum']),($base->kcfg['maxnum']));
        }
    
        $l= "";
        $links = $p->getlinks("all","on");
        if(count($links) > 0)
        {
          for ($y = 0; $y < count($links); $y++)
          {
            $l .= $links[$y] ."&nbsp;&nbsp;"; 
          }
          $tpl->assign('PREVNEXT',$l);
        }
        else
        {
          $tpl->assign('PREVNEXT','');
        }
           
        if($rs->recordCount() < 1)
            $tpl->assign('row',"<tr><td colspan='3'>".$base->getLang("Data tidak ditemukan")."</td></tr>");
        
        $no =1*$arr['row']*$base->kcfg['maxnum'];
        while(!$rs->EOF)
        {
            $no++;
            $tpl->assignDynamic('row',array(
                  'VNO'     => $no,
                  'VKODE_GK' => $rs->fields['cssdrid'],
                  'VNAMA_RUANG' => $rs->fields['nama']  
            ));
            
            $tpl->parseConcatDynamic('row');
            $rs->movenext();
        }
        
        $this->tpl = $tpl;
    }/*}}}*/

    function sub_popup_select_barang_rev($base) /*{{{*/
    {
        $tpl = $base->_get_tpl('cssd/popup_select_barang_cssd.html');
        $tpl->defineDynamicBlock('row');
        //  $base->db->debug = true;
        $kode_gk        = $this->get_var('kode_gk');
        $nama_gudang    = $this->get_var('nama_gudang');
        $kode_gk_tujuan = $this->get_var('kode_gk_tujuan');
        $key            = $this->get_var('key');
        $from           = $this->get_var('from');
        $is_cost        = $this->get_var('is_cost');
        $obat           = $this->get_var('obat');
        $isload         = $this->get_var('isload','0');
        $type_tr        = $this->get_var('type_tr','1');
        $kat            = $this->get_var('kat');
        $mat_group    = $this->get_var('mat_group');

        $sql_katbarang = "SELECT kel_brg,kel_brg FROM mst_kel_brg  ORDER BY kel_brg";
        $rs_barang = $base->dbquery($sql_katbarang);
        $comb_kat=$rs_barang->getMenu2('kat',$kat,true,0,true,'class="textbox" id="kat"');
    
        $sql_material= "SELECT bentuk, kode_bentuk FROM mst_bentuk ORDER BY bentuk";
        $rs_material_group=$base->dbQuery($sql_material); 
        $comb_material_group=$rs_material_group->getMenu2('mat_group',$mat_group,true,0,true,'class="textbox" id="mat_group"');
        
        $tpl->assign(array(
            'TITLE'        => $base->getLang('Stok Gudang').' '.$nama_gudang,
            'Cari'         => $base->getLang('Cari'),
            'Tutup'        => $base->getLang('Tutup'),
            'Kode Item'    => $base->getLang('Kode Item'),
            'Nama Item'    => $base->getLang('Nama Item'),
            'Satuan'       => $base->getLang('Satuan'),
            'Stok'         => $base->getLang('Stok'),
            'Expired'      => $base->getLang('Expired'),
            'Sisa Stok'    => $base->getLang('Sisa Stok'),
            'Action'       => $base->getLang('Action'),
            'Pilih'        => $base->getLang('Pilih'),
            'VKODE_GK'     => $kode_gk,
            'VNAMA_GUDANG' => $nama_gudang,
            'VKODE_GK_TUJU'=> $kode_gk_tujuan,
            'VKEY'         => $key,
            'VFROM'        => $from,
            'VSEL1'        => ($type_tr=='1')?'selected="selected"':'',
            'VSEL2'        => ($type_tr=='2')?'selected="selected"':'',
            'VIS_COST'     => $is_cost, //add icep
            'CKATBARANG'    => $comb_kat,
            'COMB_MATERIAL_GROUP'   => $comb_material_group,
        ));

        if($key!=''){
            $addsql = "AND (upper(c.kode_brg) like '%".strtoupper($key)."%' OR upper(c.nama_brg) like '%".strtoupper($key)."%')";
        }
        
               
        $sql="SELECT b.*,c.kode_brg,c.nama_brg FROM cssd_terima a,cssd_terima_detail b,cssd_item c
              WHERE a.kode_terima=b.kode_terima and b.cssdiid=c.cssdiid $addsql
	       AND b.cssdrid IN ($kode_gk) AND b.is_ready is true AND b.kode_terima_detail not in (SELECT x.kode_terima_detail FROM cssd_movement x where x.kode_terima_detail=b.kode_terima_detail)
		
              GROUP BY b.cssdtdid,c.kode_brg,c.nama_brg
              ORDER BY b.cssdtdid";

        /* $sql = "SELECT 1 AS src, b.cssdiid, b.kode_terima_detail, c.kode_brg, c.nama_brg, b.create_time
            FROM cssd_terima a, cssd_terima_detail b, cssd_item c
            WHERE a.kode_terima=b.kode_terima and b.cssdiid=c.cssdiid
                AND b.cssdrid IN (1)
                AND b.is_ready is TRUE
                AND b.kode_terima_detail not in (
                    SELECT x.kode_terima_detail 
                    FROM cssd_movement x 
                    WHERE x.kode_terima_detail=b.kode_terima_detail)
                AND b.kode_terima_detail not in (
                    SELECT x.kode_reff 
                    FROM cssd_fabrikasi_transaksi_usage x 
                    WHERE x.kode_reff=b.kode_terima_detail)
            GROUP BY b.cssdtdid,c.kode_brg,c.nama_brg
            UNION ALL
            SELECT 2 AS src, b.cssdiid, b.kode_fabrikasi_d, c.kode_brg, c.nama_brg, b.create_time
            FROM cssd_fabrikasi_transaksi a, cssd_fabrikasi_transaksi_d b,cssd_item c
            WHERE a.kode_fabrikasi=b.kode_fabrikasi and b.cssdiid=c.cssdiid
                AND b.cssdrid IN (1)
                AND b.kode_fabrikasi not in (
                    SELECT x.kode_terima_detail 
                    FROM cssd_movement x 
                    WHERE x.kode_terima_detail=b.kode_fabrikasi)
                AND b.kode_fabrikasi not in (
                    SELECT x.kode_reff 
                    FROM cssd_fabrikasi_transaksi_usage x 
                    WHERE x.kode_reff=b.kode_fabrikasi)
            GROUP BY b.ftdid,c.kode_brg,c.nama_brg
            ORDER BY create_time"; */

        if(!empty($this->P))
            $arr=$this->P;
        else if(!empty($this->Q)) 
            $arr=$this->Q;

        $p = new TeraNavbar($base,'row');
        $p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...
        if ($this->get_var('xls') == 'yes' || $type_tr == 2)
        {
            $rs = $base->dbquery($sql); //ngga ada paging
        }
        else
        {
            $rs = $p->Execute($sql,($base->kcfg['maxnum']),($base->kcfg['maxnum']));
        }

        $l= "";
        $links = $p->getlinks("all","on");
        if(count($links) > 0)
        {
            for ($y = 0; $y < count($links); $y++)
            {
                $l .= $links[$y] ."&nbsp;&nbsp;"; 
            }
            $tpl->assign('PREVNEXT',$l);
        }
        else
        {
            $tpl->assign('PREVNEXT','');
        }

        if($rs->recordCount() < 1)
            $tpl->assign('row',"<tr><td colspan='10'>".$base->getLang("Data tidak ditemukan")."</td></tr>");

        $id = 0;
        $no =1*$arr['row']*$base->kcfg['maxnum'];

        while(!$rs->EOF)
        {           

            $no++;
            $tpl->assignDynamic('row',array(
                'VNO'          => $no, 
                'VID'          => $id++, 
                'VKODE_ASSET'  => $rs->fields['kode_terima_detail'],                  
                'VTGL_EFKETIF' => date('d-m-Y'),
                'VKODE_BRG'    => $rs->fields['kode_brg'],
                'VCSSDIID'     => $rs->fields['cssdiid'],
                'VNAMA_BRG'    => $rs->fields['nama_brg'],
                'VSTOK'        => $this->format_money($base,$rs->fields['vol_total'],false,3,false)*1,                 
                'VSRC'         => $rs->fields['src'],
            ));

            $tpl->parseConcatDynamic('row');
            $rs->movenext();
        }

        if ($obat == 'f') {
            $checked1 = "checked";
            $checked = '';
        }
        else
        {
            $checked = "checked";
            $checked1 = '';
        }

        $tpl->assign(array(
            'checked'=>$checked,
            'checked1'=>$checked1,
        ));
        $this->tpl = $tpl;
  }/*}}}*/

  function sub_print_penerimaan($base){
    $tpl = $base->_get_tpl('cssd/print_penerimaan_cssd.html');

    $dp = new dateparse;
    $tpl->defineDynamicBlock('row');
    $kode_terima = $this->get_var('kode_terima');
    $is_rekap = $this->get_var('is_rekap','t');
    // $base->db->debug=true;
    
    $this->info_rs($base,$tpl);
    if($is_rekap=='t'){
        $sql = "SELECT SUM(d.harga) as harga,a.create_time,d.kode_terima,b.nama_brg,c.nama,get_name(a.create_id) as user_input,sum(d.vol) as vol--,d.kode_terima_detail
                FROM cssd_terima a,cssd_terima_detail d,cssd_item b,cssd_room c
                WHERE a.kode_terima=d.kode_terima AND d.cssdiid=b.cssdiid and c.cssdrid=d.cssdrid AND a.kode_terima ='".$kode_terima."'
                GROUP BY a.create_time,d.kode_terima,b.nama_brg,c.nama,a.create_id--,d.kode_terima_detail
                ORDER BY b.nama_brg ASC";    
    }else{
        $sql = "SELECT SUM(d.harga) as harga,a.create_time,d.kode_terima,b.nama_brg,c.nama,get_name(a.create_id) as user_input,d.kode_terima_detail, 1 as vol
                FROM cssd_terima a,cssd_terima_detail d,cssd_item b,cssd_room c
                WHERE a.kode_terima=d.kode_terima AND d.cssdiid=b.cssdiid and c.cssdrid=d.cssdrid AND a.kode_terima ='".$kode_terima."'
                GROUP BY a.create_time,d.kode_terima,b.nama_brg,c.nama,a.create_id,d.kode_terima_detail
                ORDER BY d.kode_terima_detail ASC";
    }
    
    $rs  = $base->dbQuery($sql);

    $tpl->assign(array(
        'SURAT TERIMA BARANG' => $base->getLang('TANDA TERIMA BARANG'),
        'Kode Penerimaan'     => $base->getLang('Kode Penerimaan'),
        'Tanggal Terima'      => $base->getLang('Tanggal Terima'),

        'VTGL_TERIMA'         => $dp->dbtstamp2stringlong($rs->fields['create_time']),
        'VKODE_TERIMA'        => $rs->fields['kode_terima'],
        'DISP_REKAP'          => $is_rekap =='f' ? '' : 'none',
        'DISP_DETAIL'          => $is_rekap =='t' ? '' : 'none',
    ));

    $kode_terima = '';
    $no = 1;
    if($rs->EOF){
        $tpl->assign('row', '<tr><td align="center" colspan="4">Data Tidak Ditemukan</td></tr>');
    }
    while (!$rs->EOF){

        if($kode_terima != $rs->fields['kode_terima']){
            $tpl->assignDynamic('row',array(
                'vno'    => $no++,
                'vtgl_terima'    => $rs->fields['user_input'].'<br><p1 style="color:red"> [ '.$rs->fields['create_time'].' ]',
                'vkode_terima'   => $rs->fields['kode_terima'],
                'vkode_terima_detail'   => $rs->fields['kode_terima_detail'],
                'vnama_item'     => $rs->fields['nama_brg'],
                'vnama_ruangan'  => $rs->fields['nama'],
                'vqty'           => $rs->fields['vol'],
                'vharga'           => $rs->fields['harga'],
                'disp_id'        => '',
                'DISP_REKAP'          => $is_rekap =='f' ? '' : 'none',
            ));
        }else{
            $tpl->assignDynamic('row',array(
                'vno'    => $no++,
                'vtgl_terima'    => '',
                'vkode_terima'   => '',
                'vkode_terima_detail'   => $rs->fields['kode_terima_detail'],
                'vnama_item'     => $rs->fields['nama_brg'],
                'vqty'           => $rs->fields['vol'],
                'vharga'           => $rs->fields['harga'],
                'vnama_ruangan'  => '',
                'disp_id'        => 'none',
                'DISP_REKAP'          => $is_rekap =='f' ? '' : 'none',
            ));
        }
        $kode_terima = $rs->fields['kode_terima'];

        $tpl->parseConcatDynamic('row');
        $rs->moveNext();
    }    

    $this->tpl = $tpl;
  }

  function sub_print_mutasi($base){
    $tpl = $base->_get_tpl('cssd/print_mutasi_cssd.html');

    $dp = new dateparse;
    $tpl->defineDynamicBlock('row');
    $kode_transfer = $this->get_var('kode_transfer');
    $is_rekap = $this->get_var('is_rekap','t');
    // $base->db->debug=true;
    
    $this->info_rs($base,$tpl);   

    if($is_rekap=='t'){
        $sql = "SELECT a.create_time,a.kode_transfer,b.nama_brg,c.nama,get_name(a.create_id) as user_input,sum(a.vol) as vol,d.nama|| ' - ' || (SELECT f.nama FROM cssd_movement e,cssd_room f where e.cssdrid_to=f.cssdrid and e.cssdrid_from=-1 and a.kode_transfer=e.kode_transfer LIMIT 1) as ruang_tujuan
                FROM cssd_movement a,cssd_item b,cssd_room c,cssd_room d
                WHERE a.cssdiid=b.cssdiid and a.cssdrid_from=c.cssdrid and a.cssdrid_to=d.cssdrid and a.is_posted is true AND a.is_unit is not true AND a.cssdrid_from !='-1' AND a.kode_transfer ='".$kode_transfer."'
                GROUP BY a.create_time,a.kode_transfer,b.nama_brg,c.nama,a.create_id,d.nama
                ORDER BY b.nama_brg ASC,c.nama desc
                ";    
    }else{
        $sql = "SELECT a.create_time,a.kode_transfer,b.nama_brg,c.nama,get_name(a.create_id) as user_input,1 as vol,d.nama|| ' - ' || (SELECT f.nama FROM cssd_movement e,cssd_room f where e.cssdrid_to=f.cssdrid and e.cssdrid_from=-1 and a.kode_transfer=e.kode_transfer LIMIT 1) as ruang_tujuan,a.kode_terima_detail
                FROM cssd_movement a,cssd_item b,cssd_room c,cssd_room d
                WHERE a.cssdiid=b.cssdiid and a.cssdrid_from=c.cssdrid and a.cssdrid_to=d.cssdrid and a.is_posted is true AND a.is_unit is not true AND a.cssdrid_from !='-1' AND a.kode_transfer ='".$kode_transfer."'
                ORDER BY a.kode_transfer,a.cssdmid";    
    }
    $rs  = $base->dbQuery($sql);

    $tpl->assign(array(
        'SURAT MUTASI BARANG' => $base->getLang('TANDA MUTASI BARANG'),
        'Kode Penerimaan'     => $base->getLang('Kode Mutasi'),
        'Tanggal Terima'      => $base->getLang('Tanggal Terima'),

        'VTGL_TERIMA'         => $dp->dbtstamp2stringlong($rs->fields['create_time']),
        'VKODE_TERIMA'        => $rs->fields['kode_transfer'],
        'DISP_REKAP'          => $is_rekap =='f' ? '' : 'none',
        'DISP_DETAIL'          => $is_rekap =='t' ? '' : 'none',
    ));

    $no = 1;
    $kode_movement = '';
        if($rs->EOF){
            $tpl->assign('row', '<tr><td align="center" colspan="4">Data Tidak Ditemukan</td></tr>');
        }
        while (!$rs->EOF){

            if($kode_movement != $rs->fields['kode_transfer']){
                $tpl->assignDynamic('row',array(
                    'vtgl_terima'    => $rs->fields['user_input'].'<br><p1 style="color:red"> [ '.$rs->fields['create_time'].' ]',
                    'vkode_asset'   => $rs->fields['kode_terima_detail'],
                    'vkode_mutasi'   => $rs->fields['kode_transfer'],
                    'vnama_item'     => $rs->fields['nama_brg'],
                    'vgudang_asal'    => $rs->fields['nama'],
                    'vgudang_tujuan'  => $rs->fields['ruang_tujuan'],
                    'vol'  => $rs->fields['vol'],
                    'disp_id'        => '',
                    'vno'           => $no++,
                ));
            }else{
                $tpl->assignDynamic('row',array(
                    'vtgl_terima'    => '',
                    'vkode_asset'   => $rs->fields['kode_terima_detail'],
                    'vkode_mutasi'   => '',
                    'vnama_item'     => $rs->fields['nama_brg'],
                    'vgudang_asal'  => '',
                    'vol'  => $rs->fields['vol'],
                    'vgudang_tujuan'  => '',
                    'disp_id'        => 'none',
                    'vno'           => $no++,
                ));
            }
            $kode_movement = $rs->fields['kode_transfer'];

        $tpl->parseConcatDynamic('row');
        $rs->moveNext();
    }    

    $this->tpl = $tpl;
  }

  function sub_laporan_stok_rekap($base){
        if ($this->get_var('xls') == 'yes')
        {
          $tpl = $base->_get_tpl('cssd/laporan_stok_rekap_xls.html');
          $tpl->defineDynamicBlock(array('row','xlshide'));
          $tpl->Assign('xlshide','');
          header('content-type: application/vnd.ms-excel');
          header('Content-Disposition: attachment; filename=list_penerimaan.xls');

          $filename = $base->kcfg['basedir']."/images/style.css";
          $fd       = fopen ($filename, "r");
          $css      = fread ($fd, filesize ($filename));
          fclose ($fd);
          $filename = $base->kcfg['basedir']."assets/styles/reset.css";
          $fd       = fopen ($filename, "r");
          $css     .= fread ($fd, filesize ($filename));
          fclose ($fd);
          $filename = $base->kcfg['basedir']."assets/styles/frame.css";
          $fd       = fopen ($filename, "r");
          $css     .= fread ($fd, filesize ($filename));
          fclose ($fd);
          $newtpl   = $base->_get_tpl('cssd/one_var.html');
          $newtpl->assign('ONE'  , '<html><head><style>'.$css.'</style></head><body>');
          $newtpl->parseConcat();
        }
        else
        {
            $tpl = $base->_get_tpl('cssd/laporan_stok_rekap.html');
            $tpl->defineDynamicBlock('row');
        }
        $tgl_trans    = $this->get_var('tgl_trans',date('d-m-Y'));
        $key_name    = $this->get_var('key_name');

        $cssdrid = $this->get_var('cssdrid');
        $sql_ruang = "SELECT nama,cssdrid FROM cssd_room where cssdrid <> -2";
        $rs_ruang  = $base->dbQuery($sql_ruang);
        $cmbgudang  = $rs_ruang->getMenu2('cssdrid',$cssdrid,true,false,0,'class="textbox"');

        $status = $this->get_var('status');
        $sql_status = "SELECT 'Aktif' as status,'t' as id
                      UNION ALL
                      SELECT 'Tidak Aktif' as status,'f' as id";
        $rs_status  = $base->dbQuery($sql_status);
        $cmb_status  = $rs_status->getMenu2('status',$status,false,false,0,'class="textbox"');

        $tpl->assign(array(
            'tgl_trans' => $tgl_trans,
            'key_name' => $key_name,
            'CMBGUDANG' => $cmbgudang,
            'CMB_STATUS' => $cmb_status,
        ));

        if($key_name!=''){
            $addsql .= "AND (lower(b.kode_brg) like '%%".strtolower($key_name)."%%' OR lower(b.nama_brg) like '%%".strtolower($key_name)."%%')";
        }

        if($cssdrid!=''){
            $addsql .= "AND a.cssdrid=".$cssdrid."";
        }

        if($status!=''){
            $addsql .= "AND b.is_aktif='".$status."'";
        }

        $sql = "SELECT SUM(a.vol) as vol,b.kode_brg,b.nama_brg,b.satuan
                FROM cssd_stock a,cssd_item b,cssd_room c
                WHERE a.cssdiid=b.cssdiid and a.cssdrid=c.cssdrid AND a.cssdrid <> -2 AND date(a.trans_date) <= date('".$tgl_trans."') $addsql
                GROUP BY b.kode_brg,b.nama_brg,b.satuan
                ORDER BY b.nama_brg ASC";
        $rs  = $base->dbQuery($sql);

        $kode_terima = '';
        if($rs->EOF){
            $tpl->assign('row', '<tr><td align="center" colspan="4">Data Tidak Ditemukan</td></tr>');
        }
        while (!$rs->EOF){

            
                $tpl->assignDynamic('row',array(
                    'vkode_brg'   => $rs->fields['kode_brg'],
                    'vnama_item'     => $rs->fields['nama_brg'],
                    'vnama_ruangan'  => $rs->fields['nama'],
                    'vsatuan'  => $rs->fields['satuan'],
                    'vqty'  => $rs->fields['vol'],
                ));            
            

            $tpl->parseConcatDynamic('row');
            $rs->moveNext();
        }

        $this->tpl = $tpl;
    }

    function sub_laporan_stok_detail($base){
        //$base->db->debug=true;
        if ($this->get_var('xls') == 'yes')
        {
          $tpl = $base->_get_tpl('cssd/laporan_stok_detail_xls.html');
          $tpl->defineDynamicBlock(array('row','xlshide'));
          $tpl->Assign('xlshide','');
          header('content-type: application/vnd.ms-excel');
          header('Content-Disposition: attachment; filename=list_penerimaan.xls');

          $filename = $base->kcfg['basedir']."/images/style.css";
          $fd       = fopen ($filename, "r");
          $css      = fread ($fd, filesize ($filename));
          fclose ($fd);
          $filename = $base->kcfg['basedir']."assets/styles/reset.css";
          $fd       = fopen ($filename, "r");
          $css     .= fread ($fd, filesize ($filename));
          fclose ($fd);
          $filename = $base->kcfg['basedir']."assets/styles/frame.css";
          $fd       = fopen ($filename, "r");
          $css     .= fread ($fd, filesize ($filename));
          fclose ($fd);
          $newtpl   = $base->_get_tpl('cssd/one_var.html');
          $newtpl->assign('ONE'  , '<html><head><style>'.$css.'</style></head><body>');
          $newtpl->parseConcat();
        }
        else
        {
            $tpl = $base->_get_tpl('cssd/laporan_stok_detail.html');
            $tpl->defineDynamicBlock('row');
        }
        $tgl_trans    = $this->get_var('tgl_trans',date('d-m-Y'));
        $key_name    = $this->get_var('key_name');

        $cssdrid = $this->get_var('cssdrid');
        $sql_ruang = "SELECT nama,cssdrid FROM cssd_room";
        $rs_ruang  = $base->dbQuery($sql_ruang);
        $cmbgudang  = $rs_ruang->getMenu2('cssdrid',$cssdrid,true,false,0,'class="textbox"');

        $status = $this->get_var('status');
        $sql_status = "SELECT 'Aktif' as status,'t' as id
                      UNION ALL
                      SELECT 'Tidak Aktif' as status,'f' as id";
        $rs_status  = $base->dbQuery($sql_status);
        $cmb_status  = $rs_status->getMenu2('status',$status,false,false,0,'class="textbox"');

        $tpl->assign(array(
            'tgl_trans' => $tgl_trans,
            'key_name' => $key_name,
            'CMBGUDANG' => $cmbgudang,
            'CMB_STATUS' => $cmb_status,
        ));

        if($key_name!=''){
            $addsql .= "AND (lower(b.kode_brg) like '%%".strtolower($key_name)."%%' OR lower(b.nama_brg) like '%%".strtolower($key_name)."%%')";
        }

        if($cssdrid!=''){
            $addsql .= "AND CASE WHEN ".$cssdrid."='1' THEN a.cssdrid=".$cssdrid." ELSE (SELECT f.cssdrid FROM cssd_movement e,cssd_room f where e.cssdrid_to=f.cssdrid and e.cssdrid_from=-1 and d.kode_terima_detail=e.kode_terima_detail LIMIT 1)=".$cssdrid." END";
        }

        if($status!=''){
            $addsql .= " AND b.is_aktif='".$status."'";
        }

        $sql = "SELECT SUM(a.vol) as vol,d.kode_terima_detail,b.kode_brg,b.nama_brg,b.satuan,d.create_time as tgl_grn
            ,(SELECT x.create_time FROM cssd_movement x WHERE d.kode_terima_detail=x.kode_terima_detail ORDER BY x.create_time DESC LIMIT 1) as tgl_mutasi
            ,(SELECT f.nama FROM cssd_movement e,cssd_room f where e.cssdrid_to=f.cssdrid and e.cssdrid_from=-1 and d.kode_terima_detail=e.kode_terima_detail ORDER BY e.create_time DESC LIMIT 1) as ruangan
        ,c.nama as ruangan_asal,d.kode_terima
        ,(SELECT e.cssdrid_to FROM cssd_movement e,cssd_room f where e.cssdrid_to=f.cssdrid and e.cssdrid_from=-1 and d.kode_terima_detail=e.kode_terima_detail ORDER BY e.create_time DESC LIMIT 1) as cssdrid
        ,(SELECT e.kode_transfer FROM cssd_movement e,cssd_room f where e.cssdrid_to=f.cssdrid and e.cssdrid_from=-1 and d.kode_terima_detail=e.kode_terima_detail ORDER BY e.create_time DESC LIMIT 1) as kode_transfer
                FROM cssd_stock a,cssd_item b,cssd_room c,cssd_terima_detail d
                WHERE a.cssdiid=b.cssdiid and a.cssdrid=c.cssdrid AND a.reff_id=d.kode_terima AND d.cssdiid=b.cssdiid and d.cssdrid=c.cssdrid
                AND date(a.trans_date) <= date('".$tgl_trans."') $addsql
                GROUP BY b.kode_brg,b.nama_brg,b.satuan,d.kode_terima_detail,d.create_time,c.nama,d.kode_terima
                ORDER BY d.kode_terima_detail,b.nama_brg ASC";
        $rs  = $base->dbQuery($sql);

        $kode_terima = '';
        if($rs->EOF){
            $tpl->assign('row', '<tr><td align="center" colspan="4">Data Tidak Ditemukan</td></tr>');
        }
        while (!$rs->EOF){

            
                $tpl->assignDynamic('row',array(
                    'vkode_asset'   => $rs->fields['kode_terima_detail'],
                    'vkode_brg'   => $rs->fields['kode_brg'],
                    'vnama_item'     => $rs->fields['nama_brg'],
                    'vnama_ruangan'  => $rs->fields['nama'],
                    'vsatuan'  => $rs->fields['satuan'],
                    'vqty'  => $rs->fields['vol'],
                    'vtgl_grn'  => $rs->fields['tgl_grn'],
                    'vtgl_mutasi'  => $rs->fields['tgl_mutasi'],
            'vruangan'  => $rs->fields['ruangan'] !='' ? $rs->fields['ruangan'] : $rs->fields['ruangan_asal'],
            'vcssdrid'  =>$rs->fields['cssdrid'],
            'vkode' => $rs->fields['kode_transfer'] !='' ? $rs->fields['kode_transfer'] : $rs->fields['kode_terima'],
            'disp_pemutihan' => $rs->fields['cssdrid']=='-2' ? 'none' : '',
            'bg_pemutihan' => $rs->fields['cssdrid']=='-2' ? '#fb9e9e' : '',
                ));            
            

            $tpl->parseConcatDynamic('row');
            $rs->moveNext();
        }

        $this->tpl = $tpl;
    }

    function sub_cancel_penerimaan($base){
        // $base->db->debug=true;
        $kode_terima = $this->get_var('kode_terima');

        $cek_mutasi = $base->dbGetOne("SELECT count(a.kode_terima_detail) FROM cssd_terima_detail a,cssd_movement b WHERE a.kode_terima_detail=b.kode_terima_detail AND a.kode_terima ='".$kode_terima."'");

        if($cek_mutasi > 0){
            die("<script>alert('Cancel Penerimaan Gagal, Sudah Ada Pergerakan !');window.close();</script>");
        }


        $base->db->beginTrans();

        # start hapus tabel stok cssd - 4 juni 2021 [isal]
        $ok = $base->dbQuery("INSERT INTO cssd_stock_backup SELECT *,'".$this->S['userdata']->pid."' as user_cancel,'now()' as waktu_cancel FROM cssd_stock WHERE reff_id='".$kode_terima."'");
        $ok = $base->dbQuery("DELETE FROM cssd_stock WHERE reff_id='".$kode_terima."'");
        # end hapus tabel stok cssd - 4 juni 2021 [isal]

        # start hapus tabel penerimaan cssd - 4 juni 2021 [isal]
        $ok = $base->dbQuery("DELETE FROM cssd_terima WHERE kode_terima='".$kode_terima."'");

        $ok = $base->dbQuery("INSERT INTO cssd_terima_detail_backup SELECT *,'".$this->S['userdata']->pid."' as user_cancel,'now()' as waktu_cancel FROM cssd_terima_detail WHERE kode_terima='".$kode_terima."'");
        $ok = $base->dbQuery("DELETE FROM cssd_terima_detail WHERE kode_terima='".$kode_terima."'");
        # end hapus tabel penerimaan cssd - 4 juni 2021 [isal]

        // echo $kode_terima;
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

        die("<script>alert('".$error_msg."');window.close();window.opener.location.reload();</script>");
    }

    function sub_cancel_mutasi($base){
        // $base->db->debug=true;
        $kode_transfer = $this->get_var('kode_transfer');
        $is_konfirmasi = $this->get_var('is_konfirmasi','f');

        if($is_konfirmasi=='t'){
            // $cek_temporary = $base->dbGetOne("SELECT count(a.kode_transfer) FROM cssd_movement a WHERE a.is_posted is true and a.cssdrid_from = -1 and a.kode_transfer ='".$kode_transfer."'");

            // if($cek_temporary > 0){
            //     die("<script>alert('Cancel Mutasi Gagal, Mutasi Sudah Di Approve. Harap Cancel Mutasi Melalui Menu Konfirmasi Mutasi Barang !');window.close();</script>");
            // }


            $base->db->beginTrans();

            $rs_konfirmasi = $base->dbQuery("SELECT cssdrid_from,cssdrid_to from cssd_movement where user_konfirmasi is not null and kode_transfer='".$kode_transfer."' LIMIT 1");

            # start hapus gudang asal tabel stok cssd - 4 juni 2021 [isal]

            $ok = $base->dbQuery("INSERT INTO cssd_stock_backup SELECT *,'".$this->S['userdata']->pid."' as user_cancel,'now()' as waktu_cancel FROM cssd_stock WHERE cssdrid='".$rs_konfirmasi->fields['cssdrid_from']."' and vol < 0 AND reff_id='".$kode_transfer."'");
            $ok = $base->dbQuery("DELETE FROM cssd_stock WHERE cssdrid='".$rs_konfirmasi->fields['cssdrid_from']."' and vol < 0 AND reff_id='".$kode_transfer."'");

            # end hapus gudang asal tabel stok cssd - 4 juni 2021 [isal]

            # start hapus gudang tujuan tabel stok cssd - 4 juni 2021 [isal]

            $ok = $base->dbQuery("INSERT INTO cssd_stock_backup SELECT *,'".$this->S['userdata']->pid."' as user_cancel,'now()' as waktu_cancel FROM cssd_stock WHERE cssdrid='".$rs_konfirmasi->fields['cssdrid_to']."' AND reff_id='".$kode_transfer."'");
            $ok = $base->dbQuery("DELETE FROM cssd_stock WHERE cssdrid='".$rs_konfirmasi->fields['cssdrid_to']."' AND reff_id='".$kode_transfer."'");

            # end hapus gudang tujuan tabel stok cssd - 4 juni 2021 [isal]

            # start update tabel mutasi cssd - 4 juni 2021 [isal]

            $ok = $base->dbQuery("INSERT INTO cssd_movement_backup SELECT *,'".$this->S['userdata']->pid."' as user_cancel,'now()' as waktu_cancel FROM cssd_movement WHERE user_konfirmasi is not null and kode_transfer='".$kode_transfer."'");
            $ok = $base->dbQuery("UPDATE cssd_movement SET is_posted='f',user_konfirmasi=null,tgl_konfirmasi=null,keterangan_konfirmasi=null WHERE user_konfirmasi is not null and kode_transfer='".$kode_transfer."'");

            # end update tabel mutasi cssd - 4 juni 2021 [isal]
        }else{
            $cek_temporary = $base->dbGetOne("SELECT count(a.kode_transfer) FROM cssd_movement a WHERE a.is_posted is true and a.cssdrid_from = -1 and a.kode_transfer ='".$kode_transfer."'");

            if($cek_temporary > 0){
                die("<script>alert('Cancel Mutasi Gagal, Mutasi Sudah Di Approve. Harap Cancel Mutasi Melalui Menu Konfirmasi Mutasi Barang !');window.close();</script>");
            }


            $base->db->beginTrans();

            # start hapus tabel stok cssd - 4 juni 2021 [isal]

            $ok = $base->dbQuery("INSERT INTO cssd_stock_backup SELECT *,'".$this->S['userdata']->pid."' as user_cancel,'now()' as waktu_cancel FROM cssd_stock WHERE reff_id='".$kode_transfer."'");
            $ok = $base->dbQuery("DELETE FROM cssd_stock WHERE reff_id='".$kode_transfer."'");

            # end hapus tabel stok cssd - 4 juni 2021 [isal]

            # start hapus tabel mutasi cssd - 4 juni 2021 [isal]

            $ok = $base->dbQuery("INSERT INTO cssd_movement_backup SELECT *,'".$this->S['userdata']->pid."' as user_cancel,'now()' as waktu_cancel FROM cssd_movement WHERE kode_transfer='".$kode_transfer."'");
            $ok = $base->dbQuery("DELETE FROM cssd_movement WHERE kode_transfer='".$kode_transfer."'");

            # end hapus tabel mutasi cssd - 4 juni 2021 [isal]
        }

        // echo $kode_terima;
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

        die("<script>alert('".$error_msg."');window.close();window.opener.location.reload();</script>");
    }

    function sub_list_konfirmasi_mutasi_unit($base){
        $base->db->debug=true;
        $tpl = $base->_get_tpl('cssd/list_konfirmasi_mutasi_unit.html');
        $tpl->defineDynamicBlock('row');

        $start = $this->get_var('startdate', date('d-m-Y'));
        $end = $this->get_var('enddate', date('d-m-Y'));
        $kd_transfer = $this->get_var('kd_transfer');
        $key_name = $this->get_var('key_name');
        $cssdrid = $this->get_var('cssdrid');
        $cssdrid_tujuan = $this->get_var('cssdrid_tujuan');
        $status = $this->get_var('status','');

        $sql_ruang = "SELECT nama,cssdrid FROM cssd_room";
        $rs_ruang  = $base->dbQuery($sql_ruang);
        $cmbgudang  = $rs_ruang->getMenu2('cssdrid',$cssdrid,true,false,0,'class="textbox"');

        $rs_ruang_tujuan  = $base->dbQuery($sql_ruang);
        $cmbgudang_tujuan  = $rs_ruang_tujuan->getMenu2('cssdrid_tujuan',$cssdrid_tujuan,true,false,0,'class="textbox"');

        $sql_status = "SELECT 'Semua' as name,'0' as id
                       UNION ALL
                       SELECT 'Belum Konfirmasi' as name,'f' as id
                       UNION ALL
                       SELECT 'Sudah Konfirmasi' as name,'t' as id";
        $rs_status  = $base->dbQuery($sql_status);

        $cb_status = $rs_status->getMenu2('status',$status, false, false,0,'class="textbox"');

        $tpl->assign(array(
            'VSTART'  => $start,
            'VEND'    => $end,
            'kd_transfer'    => $kd_transfer,
            'key_name'    => $key_name,
            'CMBGUDANG'    => $cmbgudang,
            'CMBGUDANG_TUJUAN'    => $cmbgudang_tujuan,
            'CB_STATUS'    => $cb_status,
        ));

        if($kd_transfer!=''){
            $addsql .="AND a.kode_transfer='".$kd_transfer."' ";
        }

        if($key_name!=''){
            $addsql .="AND (upper(b.kode_brg) like '%%".strtoupper($key_name)."%%' OR upper(b.nama_brg) like '%%".strtoupper($key_name)."%%') ";
        }

        if($cssdrid!=''){
            $addsql .="AND a.cssdrid_from='".$cssdrid."' ";
        }

        if($cssdrid_tujuan!=''){
            $addsql .="AND a.cssdrid_to='".$cssdrid_tujuan."' ";
        }

        if($status=='f'){
            $addsql .="AND a.is_posted='".$status."' ";
        }else if($status=='t'){
            $addsql .="AND a.is_posted='".$status."' ";
        }else{
            $addsql .="";
        }

        $sql = "SELECT a.kode_terima_detail,a.kode_transfer,b.nama_brg,c.nama,get_name(a.create_id) as user_input,d.nama as ruang_tujuan,get_name(a.user_konfirmasi) as user_konfirmasi,a.create_time,a.tgl_konfirmasi,(CASE WHEN a.jpblid=1 THEN 'Ringan' ELSE 'Berat' END) as jenis_infeksius, a.berat
                FROM cssd_movement a,cssd_item b,cssd_room c,cssd_room d
        WHERE a.cssdiid=b.cssdiid and a.cssdrid_from=c.cssdrid and a.cssdrid_to=d.cssdrid and a.is_unit is true --and a.cssdrid_from = -1 
        AND a.tgl_konfirmasi IS NOT NULL
                AND date(a.tgl_konfirmasi) between date('".$start."') AND date('".$end."') $addsql
                ORDER BY a.kode_transfer,a.cssdmid";
        $rs  = $base->dbQuery($sql);

        $kode_movement = '';
        $dp = new dateparse;
        if($rs->EOF){
            $tpl->assign('row', '<tr><td align="center" colspan="4">Data Tidak Ditemukan</td></tr>');
        }
        while (!$rs->EOF){

            if($kode_movement != $rs->fields['kode_transfer']){
                if($rs->fields['is_posted']!='t'){
                    $btn_konfirmasi = "<input class='btn btn-small btn-default' type='button' value=' Konfirmasi  ' onclick=\"konfirmasi('".$rs->fields['kode_transfer']."')\" />";  
                    $disp_cancel = 'none';  
                }else{
                    $btn_konfirmasi = '<p1 style="color:#000;text-align:center"><b>Approved</b></p1><br> <p1 style="color:red"> [ '.$rs->fields['user_konfirmasi'].' - '.$dp->dbtstamp2stringlong($rs->fields['tgl_konfirmasi']).' ] <br>';
                    $disp_cancel = '';
                    // $btn_konfirmasi .= "<input class='btn btn-small btn-default' type='button' value=' Cancel Mutasi  ' onclick=\"konfirmasi('".$rs->fields['kode_transfer']."')\" />";    
                }
                
                $tpl->assignDynamic('row',array(
                    'vtgl_terima'    => $rs->fields['user_input'].'<br><p1 style="color:red"> [ '.$dp->dbtstamp2stringlong($rs->fields['create_time']).' ]',
                    'vtgl_konfirmasi'    => $rs->fields['user_konfirmasi'].'<br><p1 style="color:red"> [ '.$dp->dbtstamp2stringlong($rs->fields['tgl_konfirmasi']).' ]',
                    'vkode_asset'   => $rs->fields['kode_terima_detail'],
                    'vkode_mutasi'   => $rs->fields['kode_transfer'],
                    'vnama_item'     => $rs->fields['nama_brg'],
                    'vgudang_asal'    => $rs->fields['nama'],
            'vgudang_tujuan'  => $rs->fields['ruang_tujuan'],
            'vberat'          => $rs->fields['berat'],
            'vjenis_infeksius'=> $rs->fields['jenis_infeksius'],
                    'btn_konfirmasi'     => $btn_konfirmasi,
                    'disp_id'     => '',
                    'disp_cancel'     => $disp_cancel,
                ));
            }else{
                $tpl->assignDynamic('row',array(
                    'vtgl_terima'    => '',
                    'vtgl_konfirmasi'    => $rs->fields['user_konfirmasi'].'<br><p1 style="color:red"> [ '.$dp->dbtstamp2stringlong($rs->fields['tgl_konfirmasi']).' ]',
                    'vkode_asset'   => $rs->fields['kode_terima_detail'],
                    'vkode_mutasi'   => '',
                    'vnama_item'     => $rs->fields['nama_brg'],
                    'vgudang_asal'  => '',
            'vgudang_tujuan'  => '',
            'vberat'          => $rs->fields['berat'],
                    'vjenis_infeksius'=> $rs->fields['jenis_infeksius'],
                    'btn_konfirmasi'  => '',
                    'disp_id'     => 'none',
                    'disp_cancel'     => 'none',
                ));
            }
            $kode_movement = $rs->fields['kode_transfer'];

            $tpl->parseConcatDynamic('row');
            $rs->moveNext();
        }

        $this->tpl = $tpl;
    }    

    function sub_terima_cssd_unit($base) /*{{{*/
    {
       // if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;
      $tpl = $base->_get_tpl('cssd/terima_cssd_unit.html');
      $tpl->defineDynamicBlock('row');
        
        $is_cost = $this->get_var('is_cost');
    $from         = $this->get_var('from');
   $asal         = $this->get_var('asal');
      $amprah_id    = $this->get_var('amprah_id');

    $dispcost = 'style="display:none"'; 

   
        $vmod = 'cssd';
        $vcmd = 'act_terima_cssd_unit';
        $vcmd_back = 'cssd';
        $disp = '';   
      $title = $base->getLang('Proses CSSD');
                        
    
    // jika cost item usage, munculkan pilihan untuk memilih coa cost nya
    if($dispcost == '')
    {
      // default dari kategori barang
      $coaidcost = '';
      
      $sql_cb = "select coacode||' - '||coaname,coaid from gl_coa WHERE coacode like '5%' and allow_post = 't' order by coacode";
      $rs_cb = $base->dbquery($sql_cb);     
      $cmbcoacost = $rs_cb->getmenu2('coaidcost',$coaidcost,true,false,0,'class="textbox"');
    }

    if ($amprah_id != '' || $asal == 'amprah') {       
        $sqla = "SELECT a.*, b.otoritas_d AS nama_ruang , c.otoritas_d AS nama_ruang_tujuan
                FROM spb_gudang_kecil a
                INNER JOIN mst_otoritas_d b ON (a.kode_gk=b.kode_otoritas_d)
                INNER JOIN mst_otoritas_d c ON (a.kode_gk_tujuan=c.kode_otoritas_d)
                WHERE status <> '0' AND a.kode_spbgk = '$amprah_id'";
        $rsa = $base->dbQuery($sqla);

        if ($rsa->EOF)
          $amprah_id = $amprah_kode_gk = $amprah_nama_ruang = $amprah_kode_gk_asal = $amprah_nama_ruang_asal = '';
        else {
          $amprah_id = $rsa->fields['kode_spbgk'];
          $amprah_kode_gk = $rsa->fields['kode_gk'];
          $amprah_nama_ruang = $rsa->fields['nama_ruang'];
          $amprah_kode_gk_asal = $rsa->fields['kode_gk_tujuan'];
          $amprah_nama_ruang_asal = $rsa->fields['nama_ruang_tujuan'];
        }
      }

        $tpl->assign(array(
        'VAMPRAH_ID'              => $amprah_id != '' ? $amprah_id : '',
              'VAMPRAH_KODE_GK'         => $amprah_id != '' ? $amprah_kode_gk : '',
              'VAMPRAH_NAMA_RUANG'      => $amprah_id != '' ? $amprah_nama_ruang : '',
              'VAMPRAH_KODE_GK_ASAL'    => $amprah_id != '' ? $amprah_kode_gk_asal : '',
              'VAMPRAH_NAMA_RUANG_ASAL' => $amprah_id != '' ? $amprah_nama_ruang_asal : '',

              'TITLE'              => ($is_cost=='yes')?$base->getLang('Pemakaian Barang di Unit/Bagian'):$title,
              'Tanggal'            => $base->getLang('Tanggal'),
              'Permintaan Ruangan' => $base->getLang('Permintaaan Ruangan'),
              'Tujuan Pengiriman'  => $base->getLang('Tujuan Pengiriman'),
              'Ruang Asal Pengirim'=> $base->getLang('Ruang Asal Pengirim'),
              'KET'                => $base->getLang('Keterangan'),
        'FROM'         => $from,
              'VIS_COST'           => $is_cost,
              'tgl1'               => date('d-m-Y'),
              'Legend'             => $base->getLang('Legend'),
              'Simpan'             => $base->getLang('Simpan'),
              'Tambah Item'        => $base->getLang('Tambah Item'),
              'Kode Item'          => $base->getLang('Kode Item'),
              'Nama Item'          => $base->getLang('Nama Item'),
              'Satuan'             => $base->getLang('satuan'),
              'Stok'               => $base->getLang('Stok'),
              'JML REQ'            => $base->getLang('JML Permintaan'),
              'JML KIRIM'          => $base->getLang('JML Kirim'),
              'Action'             => $base->getLang('Action'),
              'Hapus Item'         => $base->getLang('Hapus Item'),
              'Back'               => $base->getLang('Kembali'), 
        'MinStock'           => $base->getLang('MinStock G.Tujuan'), 
        'MaxStock'           => $base->getLang('MaxStock G.Tujuan'), 
        'Stock'              => $base->getLang('Stock G.Tujuan'), 
              'Harap menghapus stok yang kosong' => $base->getLang('Harap menghapus stok yang kosong'),
              'Permintaan melebihi stok'         => $base->getLang('Permintaan melebihi stok'),   
        'VNONE'            => $disp,
        'CMBCOACOST'      => $cmbcoacost,
        'DISPLAYCOACOST'    => $dispcost,
              'VMOD'               => $vmod,
              'VCMD'               => $vcmd,
              'VCMD_BACK'          => $vcmd_back,
              'VFROM'              => $from,
        'VDISP'      => ($is_cost=='yes') ? '' : 'style="display:none;"',
              'SID'                => MYSID
        ));
        
        $this->tpl = $tpl;
    }/*}}}*/  

    function sub_popup_terima_unit($base) /*{{{*/
  {
        $tpl = $base->_get_tpl('cssd/popup_terima_unit.html');
        $tpl->defineDynamicBlock('row');
        // $base->db->debug = true;
        $kode_gk        = $this->get_var('kode_gk');
        $nama_gudang    = $this->get_var('nama_gudang');
        $kode_gk_tujuan = $this->get_var('kode_gk_tujuan');
        $key            = $this->get_var('key');
        $from           = $this->get_var('from');
        $is_cost        = $this->get_var('is_cost');
        $obat           = $this->get_var('obat');
        $isload         = $this->get_var('isload','0');
        $type_tr        = $this->get_var('type_tr','1');     
        
        $tpl->assign(array(
              'TITLE'        => $base->getLang('Stok Gudang').' '.$nama_gudang,
              'Cari'         => $base->getLang('Cari'),
              'Tutup'        => $base->getLang('Tutup'),
              'Kode Item'    => $base->getLang('Kode Item'),
              'Nama Item'    => $base->getLang('Nama Item'),
              'Satuan'       => $base->getLang('Satuan'),
              'Stok'         => $base->getLang('Stok'),
              'Expired'      => $base->getLang('Expired'),
              'Sisa Stok'    => $base->getLang('Sisa Stok'),
              'Action'       => $base->getLang('Action'),
              'Pilih'        => $base->getLang('Pilih'),
              'VKODE_GK'     => $kode_gk,
              'VNAMA_GUDANG' => $nama_gudang,
              'VKODE_GK_TUJU'=> $kode_gk_tujuan,
              'VKEY'         => $key,
              'VFROM'        => $from,
              'VSEL1'        => ($type_tr=='1')?'selected="selected"':'',
              'VSEL2'        => ($type_tr=='2')?'selected="selected"':'',
              'VIS_COST'     => $is_cost, //add icep
              'CKATBARANG'    => $comb_kat,
              'COMB_MATERIAL_GROUP'   => $comb_material_group,
        ));

        if($key!=''){
            $addsql = "AND (upper(c.kode_brg) like '%".strtoupper($key)."%' OR upper(c.nama_brg) like '%".strtoupper($key)."%')";
        }
        
               
        $sql="SELECT a.*,b.nama_brg,c.nama,get_name(a.create_id) as user_input,d.nama|| ' - ' || (SELECT f.nama FROM cssd_movement e,cssd_room f where e.cssdrid_to=f.cssdrid and e.cssdrid_from=-1 and a.kode_transfer=e.kode_transfer LIMIT 1) as ruang_tujuan,b.satuan
                FROM cssd_movement a,cssd_item b,cssd_room c,cssd_room d
                WHERE a.cssdiid=b.cssdiid and a.cssdrid_from=c.cssdrid and a.cssdrid_to=d.cssdrid and a.is_posted is true 
                AND a.cssdrid_from !='-1' AND a.is_unit is true             
                AND a.kode_terima_detail not in (SELECT x.kode_terima_detail FROM cssd_movement x where cssdrid_from=-1 and is_posted is true and is_unit is true and user_konfirmasi is not null)
                ORDER BY a.kode_transfer,a.cssdmid ";            
        
          
    if(!empty($this->P))  
            $arr=$this->P;
        else if(!empty($this->Q)) 
            $arr=$this->Q;
     
        $p = new TeraNavbar($base,'row');
        $base->kcfg['maxnum'] = 50;
        $p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...
        if ($this->get_var('xls') == 'yes' || $type_tr == 2)
        {
          $rs = $base->dbquery($sql); //ngga ada paging
        }
        else
        {
          $rs = $p->Execute($sql,($base->kcfg['maxnum']),($base->kcfg['maxnum']));
        }
    
        $l= "";
        $links = $p->getlinks("all","on");
        if(count($links) > 0)
        {
          for ($y = 0; $y < count($links); $y++)
          {
            $l .= $links[$y] ."&nbsp;&nbsp;"; 
          }
          $tpl->assign('PREVNEXT',$l);
        }
        else
        {
          $tpl->assign('PREVNEXT','');
        }
           
        if($rs->recordCount() < 1)
            $tpl->assign('row',"<tr><td colspan='10'>".$base->getLang("Data tidak ditemukan")."</td></tr>");
        
        $id = 0;
        $no =1*$arr['row']*$base->kcfg['maxnum'];

        $jpblid = $this->get_var('jpblid');

        $sql_jenis = "SELECT 'Ringan' as name,1 as id
                      UNION
                      SELECT 'Berat' as name,2 as id
                      ORDER BY id ASC";
        $rs_jenis  = $base->dbQuery($sql_jenis);

        $jenis_infeksius = $rs_jenis->getMenu2('jpblid',$jpblid, false, false, 0, 'class="textbox"');
        
        while(!$rs->EOF)
        {           

            $no++;
            $tpl->assignDynamic('row',array(
                  'VNO'          => $no, 
                  'VID'          => $id++, 
                  'VKODE_ASSET'  => $rs->fields['kode_terima_detail'],                  
                  'VKODE_MUTASI' => $rs->fields['kode_transfer'],                  
                  'VSATUAN'      => $rs->fields['satuan'],                  
                  'VGUDANG'      => $rs->fields['nama'],                  
                  'Vcssdrid_FROM'   => $rs->fields['cssdrid_from'],                  
                  'VTGL_EFKETIF' => date('d-m-Y'),
                  'VKODE_BRG'    => $rs->fields['kode_brg'],
                  'VCSSDIID'        => $rs->fields['cssdiid'],
                  'VNAMA_BRG'    => $rs->fields['nama_brg'],
                  'VJENIS_INFEKSIUS'    => $jenis_infeksius,
                  'VSTOK'        => $this->format_money($base,$rs->fields['vol_total'],false,3,false)*1,                 
            ));
            
            $tpl->parseConcatDynamic('row');
            $rs->movenext();
        }

  if ($obat == 'f') {
        $checked1 = "checked";
        $checked = '';
      }
      else
      {
        $checked = "checked";
        $checked1 = '';
      }

          $tpl->assign(array(
      'checked'=>$checked,
      'checked1'=>$checked1,
       ));
        $this->tpl = $tpl;
  }/*}}}*/   

    function sub_act_terima_cssd_unit($base){
//        $base->db->debug=true;
        $kode_terima_detail   = $this->get_var('kode_asset');
        $kode_transfer= $this->get_var('kode_transfer');
        $kode_brg     = $this->get_var('kode_brg');
        $cssdiid         = $this->get_var('cssdiid');
        $cssdrid_from    = $this->get_var('cssdrid_from');
        $jpblid    = $this->get_var('jpblid');
        $cssdrid_to    = 1;
        $jum_terima   = $this->get_var('stok',0);
        $tgl_transfer = $this->get_var('tgl_transfer');
    $jam          = date('H:i:s');
    $berat_bhp = $this->get_var('berat_bhp');

        $tot_item =count($kode_terima_detail);
        $tot_berat_bhp = $berat_bhp / $tot_item;
        $tot_berat_bhp = floatval(number_format($tot_berat_bhp,2,'.',''));

        // echo $tgl_terima;


        $base->db->beginTrans();

        foreach ($kode_terima_detail as $key => $value) {
        // myPrint_r($kode_terima_detail[$key]);
            $kode_asset = $kode_terima_detail[$key];
            $id_item = $cssdiid[$key];
            $kd_brg  = $kode_brg[$key];
            $vol     = $jum_terima[$key];
            $cssdrid_from     = $cssdrid_from[$key];
            $reff_id     = $kode_transfer[$key];
            $kode_jenis     = $jpblid[$key];

            # start kurangi stok gudang temporary ke table stok - isal [22 juli 2021]                        
            $sqli = "INSERT INTO cssd_stock (trans_date,cssdiid,cssdrid,vol,reff_id) VALUES ('".$tgl_transfer."',".$id_item.",-1,-".$vol.",'".$reff_id."')";
            $ok = $base->dbquery($sqli);            
            #end kurangi stok gudang temporary ke table stok - isal [22 juli 2021]

            # start insert stok gudang temporary - gudang tujuan ke table stok - isal [22 juli 2021]            
            $sqli = "INSERT INTO cssd_stock (trans_date,cssdiid,cssdrid,vol,reff_id) VALUES ('".$tgl_transfer."',".$id_item.",".$cssdrid_to.",".$vol.",'".$reff_id."')";
            $ok = $base->dbquery($sqli);  
            #end insert stok gudang temporary - gudang tujuan ke table stok - isal [22 juli 2021]

            # start posting stok ke tabel mutasi - isal [22 juli 2021]
            if($ok){
                $sqli = "UPDATE cssd_movement SET is_posted = 't',user_konfirmasi='".$this->S['userdata']->pid."',tgl_konfirmasi='now()',keterangan_konfirmasi='terima dari unit cssd',jpblid=".$jpblid.",berat='".$tot_berat_bhp."' WHERE kode_transfer='".$reff_id."' and kode_terima_detail='".$kode_asset."' and is_unit is true and is_posted is not true";
                $ok = $base->dbquery($sqli); 
            }
	    # end posting stok ke tabel mutasi - isal [22 juli 2021]
	    #
	    # # start update ready stok ke table penerimaan - isal [27 oktober 2021]
                $sqli = "UPDATE laundry_terima_detail SET is_ready='t' where kode_terima_detail='".$kode_asset."'";
                $ok = $base->dbquery($sqli);
            # end update ready stok ke table penerimaan - isal [27 oktober 2021]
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

        die("<script>alert('".$error_msg."');window.location.replace('index.php?mod=cssd&cmd=list_konfirmasi_mutasi_unit');</script>");

    }    

    function sub_list_bhp($base) /*{{{*/
    {

        //if($_SESSION['userdata']->pid=='1')$base->db->debug =true;
        if ($this->get_var('xls') == 'yes')
        {
          $tpl = $base->_get_tpl('cssd/list_barang_cssd_xls.html');
          $tpl->defineDynamicBlock(array('row','xlshide'));
          $tpl->Assign('xlshide','');
          header('content-type: application/vnd.ms-excel');
          header('Content-Disposition: attachment; filename=list_penerimaan.xls');

          $filename = $base->kcfg['basedir']."/images/style.css";
          $fd       = fopen ($filename, "r");
          $css      = fread ($fd, filesize ($filename));
          fclose ($fd);
          $filename = $base->kcfg['basedir']."assets/styles/reset.css";
          $fd       = fopen ($filename, "r");
          $css     .= fread ($fd, filesize ($filename));
          fclose ($fd);
          $filename = $base->kcfg['basedir']."assets/styles/frame.css";
          $fd       = fopen ($filename, "r");
          $css     .= fread ($fd, filesize ($filename));
          fclose ($fd);
          $newtpl   = $base->_get_tpl('cssd/one_var.html');
          $newtpl->assign('ONE'  , '<html><head><style>'.$css.'</style></head><body>');
          $newtpl->parseConcat();
        }
        else
        {
            $tpl = $base->_get_tpl('cssd/list_bhp.html');
            $tpl->defineDynamicBlock('row');
         }


        $key_name=$this->get_var('key_name');

        $status = $this->get_var('status');
        $sql_status = "SELECT 'Aktif' as status,'t' as id
                      UNION ALL
                      SELECT 'Tidak Aktif' as status,'f' as id";
        $rs_status  = $base->dbQuery($sql_status);
        $cmb_status  = $rs_status->getMenu2('status',$status,false,false,0,'class="textbox"');

        $tpl->assign(array(
            'CARI'                 => $base->getLang('Cari'),
            'TAMBAH'               => $base->getLang('Tambah'),
            'USERINPUT'            => $base->getLang('Petugas Input'),
            'USERUPDATE'           => $base->getLang('Petugas Edit'),

            'VKEY'                 => $key_name,
            'CMB_STATUS'           => $cmb_status,
        ));

        $sql_add  = "";
        //==============

        if($key_name!="")
            $sql_add = " AND upper(a.jenis_bhp) LIKE upper('%".$key_name."%') ";
            //$sql_add2 = " AND (upper(a.nama_brg) LIKE upper('%".$key_name."%') OR upper(trim(a.kode_brg)) LIKE upper('%".$key_name."%') )";


        $sql = "SELECT a.*
                FROM jenis_bhp_cssd a
                WHERE 1=1 $sql_add
                --AND a.is_aktif = 't'
                ORDER BY a.jenis_bhp,a.jpblid";
    //  $this->myPrint_r($sql);
        //$rs  = $base->dbQuery($sql);

        if(!empty($this->P))    $arr=$this->P;
        else if(!empty($this->Q))   $arr=$this->Q;
        foreach($arr as $k => $v){
                if($k!='row' && $k!='mod')$add_link .= "&".$k."=".$v;
        }
        $link .= $add_link;
        global $QUERY_STRING;
        $QUERY_STRING = $link;
        if ($this->get_var('xls') == 'yes')
        {
            $rs  = $base->dbQuery($sql);
            #echo 'xls==>'.$sql;
            }
        else
        {
            #echo 'bukan xls==>'.$sql;
            $p = new TeraNavbar($base,'row');
            $p->show_page_num = false;
            $maxnum = 30;
            $rs = $p->Execute($sql,$maxnum,$maxnum);
            $l = "";
            $links = $p->getlinks("all", "on");
            for ($y = 0; $y < count($links); $y++)
            {
                $l .= $links[$y] . "&nbsp;&nbsp;";
            }
            $tpl->assign('PREVNEXT',$l);
        }


        if($rs->EOF)
        {
            $tpl->assign('row','<tr><td align="left" colspan="8">Tidak ada data</td></tr>');
        }

        $no=1*$arr['row']*30;
        $dp = new dateparse;
        while(!$rs->EOF)
        {
            $fungsi="<img border='0' src='images/icns/edit.gif' style='cursor: pointer;' onClick=\"window.location.replace(\"index.php'?mod=cssd&cmd=add_barang_cssd&kode_brg=".$rs->fields['kode_brg']."&nama_brg=".$rs->fields['nama_brg']."&is_aktif=".$rs->fields['is_aktif']."&act=2','2');\">";

            $no++;

            if($rs->fields['is_aktif']=='f')
                $tpl->assignDynamic('row',array('VLEGEND'=>"style='color: red;'"));
            else
                $tpl->assignDynamic('row',array('VLEGEND'=>""));

            $tpl->assignDynamic('row',array(
                'VNO'       => $no,
                'VJENIS_PENGGUNAAN' => $rs->fields['jpblid']=='1' ? 'INFEKSIUS RINGAN' : 'INFEKSIUS BERAT',
                'VJENIS_BHP'     => $rs->fields['jenis_bhp'],
                'VDOSIS'     => $rs->fields['dosis'],
                'VJPBLID'     => $rs->fields['jpblid'],
                'VJBLID'     => $rs->fields['jblid'],
                'VUSERINPUT'=> $rs->fields['userinput'].' <br><p1 style="color:red">['.$dp->dbtstamp2stringlong($rs->fields['create_time']).']</p1>',
                'VUSERUPDATE'=> $rs->fields['modify_time'] !='' ? $rs->fields['useredit'].' <br><p1 style="color:red">['.$dp->dbtstamp2stringlong($rs->fields['modify_time']).']</p1>' : '',
            ));
            $tpl->parseConcatDynamic('row');
            $rs->movenext();
        }
        $this->tpl = $tpl;
    } /*}}}*/

    function sub_add_bhp($base){
        // $base->db->debug=true;
        $tpl = $base->_get_tpl('cssd/add_bhp.html');

        $jenis_bhp = $this->get_var('jenis_bhp');
        $dosis = $this->get_var('dosis',0);
        $act      = $this->get_var('act',1);
        $is_edit      = $this->get_var('is_edit');
        $jpblid      = $this->get_var('jpblid');
        $jblid      = $this->get_var('jblid');

        $cek_penerimaan = $base->dbGetOne("SELECT count(a.cssdtdid) FROM cssd_terima_detail a,cssd_item b WHERE a.cssdiid=b.cssdiid and b.kode_brg='".$kode_brg."'");

        $tpl->Assign(array(
            'VJENIS_BHP'     => $jenis_bhp,
            'VDOSIS'     => $dosis,
            'VJBLID'     => $jblid,
            'CHK_INFEKSI1'    => $jpblid =='1' ? 'selected="selected"' :'',
            'CHK_INFEKSI2'    => $jpblid !='1' ? 'selected="selected"' :'',
            'ACT'           => $act,
            'IS_EDIT'       => $act=='2' ? 't' : 'f',
            'DISP_KODE'     => $cek_penerimaan > 0 ? 'readonly="readonly"' : '',
        ));

        if($act=='1' && $jenis_bhp!=''){
            $ok = $base->dbQuery("INSERT INTO jenis_bhp_cssd (jpblid,jenis_bhp,dosis,create_id,create_time) VALUES ('".$jpblid."','".$jenis_bhp."','".$dosis."','".$this->S['userdata']->pid."','now()')");

            if($ok){
                die("<script>alert('Data Berhasil Disimpan !');window.location.replace('index.php?mod=cssd&cmd=list_bhp');</script>");
            }else{
                die("<script>alert('Data Gagal Disimpan !');history.back(-1);</script>");
            }
        }

        if($is_edit=='t'){
            $ok = $base->dbQuery("UPDATE jenis_bhp_cssd SET jpblid='".$jpblid."',jenis_bhp='".$jenis_bhp."',dosis='".$dosis."',modify_id='".$this->S['userdata']->pid."',modify_time='now()' where jblid='".$jblid."'");

            if($ok){
                die("<script>alert('Data Berhasil Disimpan !');window.location.replace('index.php?mod=cssd&cmd=list_bhp');</script>");
            }else{
                die("<script>alert('Data Gagal Disimpan !');history.back(-1);</script>");
            }
        }

        $this->tpl = $tpl;
    }

    function sub_laporan_bhp($base) /*{{{*/
    {

        //if($_SESSION['userdata']->pid=='1')$base->db->debug =true;
        if ($this->get_var('xls') == 'yes')
        {
          $tpl = $base->_get_tpl('cssd/laporan_bhp_xls.html');
          $tpl->defineDynamicBlock(array('row','xlshide'));
          $tpl->Assign('xlshide','');
          header('content-type: application/vnd.ms-excel');
          header('Content-Disposition: attachment; filename=list_penerimaan.xls');

          $filename = $base->kcfg['basedir']."/images/style.css";
          $fd       = fopen ($filename, "r");
          $css      = fread ($fd, filesize ($filename));
          fclose ($fd);
          $filename = $base->kcfg['basedir']."assets/styles/reset.css";
          $fd       = fopen ($filename, "r");
          $css     .= fread ($fd, filesize ($filename));
          fclose ($fd);
          $filename = $base->kcfg['basedir']."assets/styles/frame.css";
          $fd       = fopen ($filename, "r");
          $css     .= fread ($fd, filesize ($filename));
          fclose ($fd);
          $newtpl   = $base->_get_tpl('cssd/one_var.html');
          $newtpl->assign('ONE'  , '<html><head><style>'.$css.'</style></head><body>');
          $newtpl->parseConcat();
        }
        else
        {
            $tpl = $base->_get_tpl('cssd/laporan_bhp.html');
            $tpl->defineDynamicBlock('row');
         }


    $key_name=$this->get_var('key_name');
    $start = $this->get_var('startdate', date('d-m-Y'));
        $end = $this->get_var('enddate', date('d-m-Y'));

        $status = $this->get_var('status');
        $sql_status = "SELECT 'Aktif' as status,'t' as id
                      UNION ALL
                      SELECT 'Tidak Aktif' as status,'f' as id";
        $rs_status  = $base->dbQuery($sql_status);
        $cmb_status  = $rs_status->getMenu2('status',$status,false,false,0,'class="textbox"');

        $tpl->assign(array(
            'CARI'                 => $base->getLang('Cari'),
            'TAMBAH'               => $base->getLang('Tambah'),
            'USERINPUT'            => $base->getLang('Petugas Input'),
            'USERUPDATE'           => $base->getLang('Petugas Edit'),

            'VKEY'                 => $key_name,
        'CMB_STATUS'           => $cmb_status,
        'VSTART'  => $start,
            'VEND'    => $end,
        ));

        $sql_add  = "";
        //==============

        if($key_name!="")
            $sql_add = " AND upper(a.jenis_bhp) LIKE upper('%".$key_name."%') ";
            //$sql_add2 = " AND (upper(a.nama_brg) LIKE upper('%".$key_name."%') OR upper(trim(a.kode_brg)) LIKE upper('%".$key_name."%') )";


        $sql = "SELECT a.jblid,a.jpblid,a.jenis_bhp,dosis,sum(CAST(b.berat AS DECIMAL(10,2)))*dosis::numeric as berat
                FROM jenis_bhp_cssd a
                JOIN cssd_movement b ON a.jpblid::integer=b.jpblid
                WHERE 1=1 AND date(b.tgl_konfirmasi) between date('".$start."') AND date('".$end."') AND b.jpblid iS NOT NULL $sql_add
                group by a.jblid,a.jpblid,a.jenis_bhp,dosis
                ORDER BY a.jpblid,a.jenis_bhp";
//      $this->myPrint_r($sql);
        //$rs  = $base->dbQuery($sql);

        if(!empty($this->P))    $arr=$this->P;
        else if(!empty($this->Q))   $arr=$this->Q;
        foreach($arr as $k => $v){
                if($k!='row' && $k!='mod')$add_link .= "&".$k."=".$v;
        }
        $link .= $add_link;
        global $QUERY_STRING;
        $QUERY_STRING = $link;
        if ($this->get_var('xls') == 'yes')
        {
            $rs  = $base->dbQuery($sql);
            #echo 'xls==>'.$sql;
            }
        else
        {
            #echo 'bukan xls==>'.$sql;
            $p = new TeraNavbar($base,'row');
            $p->show_page_num = false;
            $maxnum = 30;
            $rs = $p->Execute($sql,$maxnum,$maxnum);
            $l = "";
            $links = $p->getlinks("all", "on");
            for ($y = 0; $y < count($links); $y++)
            {
                $l .= $links[$y] . "&nbsp;&nbsp;";
            }
            $tpl->assign('PREVNEXT',$l);
        }


        if($rs->EOF)
        {
            $tpl->assign('row','<tr><td align="left" colspan="8">Tidak ada data</td></tr>');
        }

        $no=1*$arr['row']*30;
        $dp = new dateparse;
        while(!$rs->EOF)
        {
            $fungsi="<img border='0' src='images/icns/edit.gif' style='cursor: pointer;' onClick=\"window.location.replace(\"index.php'?mod=cssd&cmd=add_barang_cssd&kode_brg=".$rs->fields['kode_brg']."&nama_brg=".$rs->fields['nama_brg']."&is_aktif=".$rs->fields['is_aktif']."&act=2','2');\">";

            $no++;

            if($rs->fields['is_aktif']=='f')
                $tpl->assignDynamic('row',array('VLEGEND'=>"style='color: red;'"));
            else
                $tpl->assignDynamic('row',array('VLEGEND'=>""));

            $tpl->assignDynamic('row',array(
                'VNO'       => $no,
                'VJENIS_PENGGUNAAN' => $rs->fields['jpblid']=='1' ? 'INFEKSIUS RINGAN' : 'INFEKSIUS BERAT',
                'VJENIS_BHP'     => $rs->fields['jenis_bhp'],
                'VDOSIS'     => $rs->fields['dosis'],
                'VJPBLID'     => $rs->fields['jpblid'],
        'VJBLID'     => $rs->fields['jblid'],
        'VTOT_KG'   => $rs->fields['berat'],
                'VUSERINPUT'=> $rs->fields['userinput'].' <br><p1 style="color:red">['.$dp->dbtstamp2stringlong($rs->fields['create_time']).']</p1>',
                'VUSERUPDATE'=> $rs->fields['modify_time'] !='' ? $rs->fields['useredit'].' <br><p1 style="color:red">['.$dp->dbtstamp2stringlong($rs->fields['modify_time']).']</p1>' : '',
            ));
            $tpl->parseConcatDynamic('row');
            $rs->movenext();
        }
        $this->tpl = $tpl;
    } /*}}}*/

        function sub_act_konfirmasi_pemutihan($base){
//        $base->db->debug=true;
        $kode = $this->get_var('kode');
    $kode_brg = $this->get_var('kode_brg');
    $id_item = $base->dbGetOne("SELECT cssdiid from cssd_item where kode_brg='".$kode_brg."'");
        $kode_asset = $this->get_var('kode_asset');
        $keterangan = $this->get_var('keterangan');
        $cssdrid = $this->get_var('cssdrid');
        $tgl = date('Y-m-d');

        $base->db->beginTrans();

        # start kurangi stok gudang asal ke table stok - isal [13 september 2021]
        if($cssdrid!=''){
            $sqli = "INSERT INTO cssd_stock (trans_date,cssdiid,cssdrid,vol,reff_id) VALUES ('".$tgl."',".$id_item.",".$cssdrid.",-1,'".$kode."')";
            $ok = $base->dbquery($sqli);
        }else{
            $sqli = "INSERT INTO cssd_stock (trans_date,cssdiid,cssdrid,vol,reff_id) VALUES ('".$tgl."',".$id_item.",1,-1,'".$kode."')";
            $ok = $base->dbquery($sqli);
        }
        # end kurangi stok gudang asal ke table stok - isal [13 september 2021]

        # start insert stok gudang asal - gudang pemutihan ke table stok - isal [13 september 2021]
        $sqli = "INSERT INTO cssd_stock (trans_date,cssdiid,cssdrid,vol,reff_id) VALUES ('".$tgl."',".$id_item.",-2,1,'".$kode."')";
        $ok = $base->dbquery($sqli);

        # start update gudang pemutihan ke tabel mutasi - isal [13 september 2021]
        if($ok){
            if($cssdrid!=''){
                $sqli = "UPDATE cssd_movement SET cssdrid_to=-2 WHERE cssdmid in (SELECT cssdmid FROM cssd_movement where kode_terima_detail='".$kode_asset."' order by cssdmid desc limit 1)";
                $ok = $base->dbquery($sqli);
            }else{
                $sqli = "UPDATE cssd_terima_detail SET cssdrid=-2 WHERE kode_terima_detail='".$kode_asset."'";
                $ok = $base->dbquery($sqli);
            }
        }
        # end update gudang pemutihan ke tabel mutasi - isal [13 september 2021]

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

        die("<script>alert('".$error_msg."');window.close();window.opener.location.reload();</script>");

    }

    function sub_laporan_kartu_stok($base){
    //      $base->db->debug=true;
        $tpl = $base->_get_tpl('cssd/laporan_kartu_stok.html');
        $kd_brg = $this->get_var('brg');
        $tgl1 = $this->get_var('tgl1',date('01-m-Y'));
        $tgl2 = $this->get_var('tgl2',date('d-m-Y'));
        $cssdrid = $this->get_var('cssdrid', 1, 'numeric');
        $brg = $this->get_var('brg');

        $tpl->defineDynamicBlock(array('row'));

            $sql_ruang = "SELECT nama,cssdrid FROM cssd_room ORDER BY cssdrid ASC";
            $rs_ruang  = $base->dbQuery($sql_ruang);
            $cmbgudang  = $rs_ruang->getMenu2('cssdrid',$cssdrid,false,false,0,'class="textbox"');

        $namab = $base->dbgetone("SELECT nama_brg FROM cssd_item where kode_brg='".$kd_brg."'");

        $tpl->assign(array(
            'TITLE'         => $base->getLang('Kartu Stok'), 
            'tanggal'       => $base->getLang('Tanggal'),
            'ruangan'       => $base->getLang('Ruangan'),
            'barang'    => $base->getLang('Barang'),
            'TYPETRANS'      => $base->getLang('Tipe transaksi'),
            'TGLTRANS'       => $base->getLang('Tanggal Transaksi'),
            'AWAL'           => $base->getLang('Stok Awal'),
          'ADJ'            => $base->getLang('Penyesuaian Stok'),
          'IN'             => $base->getLang('Stok Masuk'),
          'OUT'            => $base->getLang('Stok Keluar'),
      'AKHIR'          => $base->getLang('Akhir'),
      'UOM'            => $base->getLang('Satuan'),
      'MIN'            => $base->getLang('JMLH. MIN'),

            'VNAMAOBAT' => $namab,
            'tgl1'          => $tgl1,
            'tgl2'          => $tgl2,
            'combo_ruangan' => $cmbgudang,
            'brg'       => $brg,
            'VMOD'      => $this->get_var('mod'),
        ));


        if($this->get_var('tampil')=='yes')
    {
        $sql = "SELECT x.* from (SELECT 'Penerimaan Barang' as tipe_transaksi,a.kode_terima as kode, a.create_time as tgl_transaksi, SUM(CASE WHEN (DATE(a.create_time) BETWEEN DATE('$tgl1') AND DATE('$tgl2') AND a.vol > 0) THEN 
(a.vol) ELSE 0 END) AS masuk, SUM(CASE WHEN (DATE(a.create_time) BETWEEN DATE('$tgl1') AND DATE('$tgl2') AND a.vol < 0) THEN 
(a.vol) ELSE 0 END) AS keluar,a.create_id,'' as nama,'' as ruang_tujuan
FROM cssd_terima_detail a,cssd_item b
WHERE a.cssdiid=b.cssdiid AND DATE(a.create_time) BETWEEN DATE('$tgl1') AND DATE('$tgl2')
AND a.cssdrid={$cssdrid} AND b.kode_brg='{$kd_brg}' 
group by a.kode_terima, a.create_time,a.create_id
UNION ALL
SELECT 'Fabrikasi Barang' as tipe_transaksi,a.kode_fabrikasi as kode, a.create_time as tgl_transaksi, SUM(CASE WHEN (DATE(a.create_time) BETWEEN DATE('{$tgl1}') AND DATE('{$tgl2}') AND a.vol > 0) THEN 
(a.vol) ELSE 0 END) AS masuk, SUM(CASE WHEN (DATE(a.create_time) BETWEEN DATE('{$tgl1}') AND DATE('{$tgl2}') AND a.vol < 0) THEN 
(a.vol) ELSE 0 END) AS keluar,a.create_id,'' as nama,'' as ruang_tujuan
FROM cssd_fabrikasi_transaksi_d a, cssd_item b
WHERE a.cssdiid=b.cssdiid AND DATE(a.create_time) BETWEEN DATE('{$tgl1}') AND DATE('{$tgl2}')
AND a.cssdrid={$cssdrid} AND b.kode_brg='{$kd_brg}' 
group by a.kode_fabrikasi, a.create_time,a.create_id
UNION ALL
SELECT (CASE WHEN a.cssdrid_to={$cssdrid} THEN 'Proses CSSD Unit' ELSE 'Distribusi CSSD' END) as tipe_transaksi,a.kode_transfer as kode, a.create_time as tgl_transaksi, SUM(CASE WHEN (DATE(a.create_time) BETWEEN DATE('$tgl1') AND DATE('$tgl2') AND a.cssdrid_to={$cssdrid}) THEN 
(a.vol) ELSE 0 END) AS masuk, SUM(CASE WHEN (DATE(a.create_time) BETWEEN DATE('$tgl1') AND DATE('$tgl2') AND a.cssdrid_from={$cssdrid}) THEN 
(a.vol) ELSE 0 END) AS keluar,a.create_id,(CASE WHEN a.cssdrid_from ='-1' THEN (SELECT f.nama FROM cssd_movement e,cssd_room f where e.cssdrid_from=f.cssdrid and e.cssdrid_to=-1 and a.kode_transfer=e.kode_transfer LIMIT 1) ELSE c.nama END) as nama,(CASE WHEN a.cssdrid_from ='-1' THEN c.nama ELSE d.nama END)|| ' - ' || (SELECT f.nama FROM cssd_movement e,cssd_room f where e.cssdrid_to=f.cssdrid and e.cssdrid_from=-1 and a.kode_transfer=e.kode_transfer LIMIT 1) as ruang_tujuan
FROM cssd_movement a,cssd_item b,cssd_room c,cssd_room d
WHERE a.cssdiid=b.cssdiid and a.cssdrid_from=c.cssdrid and a.cssdrid_to=d.cssdrid AND DATE(a.create_time) BETWEEN DATE('$tgl1') AND DATE('$tgl2')
AND (a.cssdrid_from={$cssdrid} OR a.cssdrid_to={$cssdrid}) AND b.kode_brg='{$kd_brg}' AND a.is_posted is true
group by a.kode_transfer, a.create_time,a.cssdrid_to,a.create_id,c.nama,d.nama,a.cssdrid_from) as x
ORDER BY x.tgl_transaksi";
       if(!empty($this->P)) $arr=$this->P;
    else if(!empty($this->Q))   $arr=$this->Q;

       $rs = $base->dbQuery($sql);
       $tpl->assign('PREVNEXT','');

        $sql_stok = "SELECT x.* from (SELECT SUM(CASE WHEN (DATE(a.create_time) < DATE('$tgl1') AND a.vol > 0) THEN
(a.vol) ELSE 0 END) AS stok_awal
FROM cssd_terima_detail a,cssd_item b
WHERE a.cssdiid=b.cssdiid and a.cssdrid={$cssdrid} AND b.kode_brg='{$kd_brg}'
group by a.kode_terima, a.create_time,a.create_id
UNION ALL
SELECT SUM(CASE WHEN (DATE(a.create_time) < DATE('$tgl1') AND a.cssdrid_to={$cssdrid}) THEN
(a.vol) ELSE 0 END) AS stok_awal
FROM cssd_movement a,cssd_item b
WHERE a.cssdiid=b.cssdiid AND (a.cssdrid_from={$cssdrid} OR a.cssdrid_to={$cssdrid}) AND b.kode_brg='{$kd_brg}' AND a.is_posted is true
group by a.kode_transfer, a.create_time,a.cssdrid_to,a.create_id) as x";
        $rs_stok = $base->dbQuery($sql_stok);

       if($rs->EOF)
    {
        $tpl->assign('row','<tr><td>-</td><td>'.date('d F Y',strtotime($tgl2)).
                           '</td><td>'.$awal.'</td><td>0</td><td>0</td><td>0</td><td>'.$awal.
                           '</td><td>'.$rs->fields['stok_min'].'</td></tr>');
       } 

       while (!$rs->EOF)
       {
           if($rs->fields['ruang_tujuan'] !=''){
            $note = $rs->fields['kode'].', User : '.$this->_get_patient_name($base,$rs->fields['create_id']).', Gudang Asal : '.$rs->fields['nama'].', Gudang Tujuan : '.$rs->fields['ruang_tujuan'];
           }else{
            $note = $rs->fields['kode'].', User : '.$this->_get_patient_name($base,$rs->fields['create_id']);
           }
           $akhir = $awal + ($rs->fields['masuk'] - $rs->fields['keluar']);

           $tpl->assignDynamic('row', array(
              'VKODE'      => $rs->fields['kode_brg'],
              'VITEM'      => $rs->fields['nama_brg'],                            
              'VTGL'       => date('d F Y',strtotime($rs->fields['tgl_transaksi'])),
              'VAWAL'      => $awal,
              'VTYPETRANS' => $rs->fields['tipe_transaksi'].' : '.$note,
              'VIN'        =>  $this->format_money($base,$rs->fields['masuk'],false,3,false)*1,//$rs->fields['masuk'],              
              'VOUT'       => $this->format_money($base,ABS($rs->fields['keluar']),false,3,false)*1,// $rs->fields['keluar'],
              'VAKHIR'     =>  $this->format_money($base,$akhir,false,3,false)*1,//$akhir,
        ));
        $awal = $akhir;

      $tpl->parseConcatDynamic('row');
      $rs->moveNext();
       }
    
    }

        $this->tpl = $tpl;
    }

    function sub_popup_select_item_kartu($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('cssd/select_cssd_kartu.html');
    $tpl->defineDynamicBlock(array('row'));
    $keyw = $this->get_var('brg','');

    if($keyw!=''){
        $addSQL = "AND (lower(a.kode_brg) LIKE '%%".strtolower($keyw)."%%' OR lower(a.nama_brg) ILIKE '%%".strtolower($keyw)."%%')";
    }

    $sql = "SELECT a.* FROM cssd_item a WHERE a.is_aktif is true $addSQL ORDER BY a.nama_brg";
      #echo $sql;
    $p = new TeraNavbar($base);
    $p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...
    $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
    $l= "";
    $links = $p->getlinks("all","on");

    if(!$rs->EOF)
    {
        for ($y = 0; $y < count($links); $y++)
        {
            $l .= $links[$y] ."&nbsp;&nbsp;";
        }
        $tpl->assign('PREVNEXT',$l);
    }
    else
    {
        $tpl->assign('PREVNEXT','');
    }

    if ($rs->EOF)
    {
      $tpl->assign('row','');
    }

    while (!$rs->EOF)
    {
        /*$sql_sat = "SELECT b.kode_satuan,b.satuan FROM barang_satuan a,mst_satuan b WHERE a.kode_satuan=b.kode_satuan AND a.kode_brg='{$rs->fields['kode_brg']}'";
            $rs_sat = $base->dbquery($sql_sat);
            $sats = '';
            while (!$rs_sat->EOF)
            {
                $sats .= ",'{$rs_sat->fields['kode_satuan']}','{$rs_sat->fields['satuan']}'";
                $rs_sat->moveNext();
            }*/
            //---
            $nm_brg = $rs->fields['nama_brg'];
            $allsat = $rs->fields['allsatuan'];

            $tpl->AssignDynamic('row', array(
            'VKODE' => $rs->fields['kode_brg'],
            'VKODEASLI'=> $rs->fields['kode_brg'],
            //'VKODES'=> "'{$rs->fields['kode_brg']}' {$sats},'".htmlentities($nm_brg)."','{$rs->fields['kode_brg']}'",
            //'VKODES'=> "'{$rs->fields['kode_brg']}' {$psat},'".htmlentities($nm_brg)."'",
            'VITEM' =>$nm_brg ,
            'VSAT'  => $rs_sat->fields['kode_satuan']
          ));
      $tpl->parseConcatDynamic('row');
      $rs->moveNext();
    }
    $tpl->assign(array(
            'checked'=>$checked,
            'checked1'=>$checked1,
             ));

    $this->tpl = $tpl;
    }/*}}}*/

    function sub_stok_opname($base){
       // $base->db->debug=true;
        if ($this->get_var('xls') == 'yes')
        {
          $tpl = $base->_get_tpl('cssd/stok_opname_xls.html');
          $tpl->defineDynamicBlock(array('row','xlshide'));
          $tpl->Assign('xlshide','');
          header('content-type: application/vnd.ms-excel');
          header('Content-Disposition: attachment; filename=stok_opname.xls');

          $filename = $base->kcfg['basedir']."/images/style.css";
          $fd       = fopen ($filename, "r");
          $css      = fread ($fd, filesize ($filename));
          fclose ($fd);
          $filename = $base->kcfg['basedir']."assets/styles/reset.css";
          $fd       = fopen ($filename, "r");
          $css     .= fread ($fd, filesize ($filename));
          fclose ($fd);
          $filename = $base->kcfg['basedir']."assets/styles/frame.css";
          $fd       = fopen ($filename, "r");
          $css     .= fread ($fd, filesize ($filename));
          fclose ($fd);
          $newtpl   = $base->_get_tpl('cssd/one_var.html');
          $newtpl->assign('ONE'  , '<html><head><style>'.$css.'</style></head><body>');
          $newtpl->parseConcat();
        }
        else
        {
            $tpl = $base->_get_tpl('cssd/stok_opname.html');
            $tpl->defineDynamicBlock('row');
        }
        $tgl_trans    = $this->get_var('tgl_trans',date('d-m-Y'));
    $key_name    = $this->get_var('key_name');
    //  $cssdsoid = $this->get_var('cssdsoid');
    $cssdsoid = $base->dbGetOne("SELECT cssdsoid from cssd_stok_opname where is_freeze is true and end_freeze is null");
        $cssdrid = $this->get_var('cssdrid');
        $sql_ruang = "SELECT nama,cssdrid FROM cssd_room";
        $rs_ruang  = $base->dbQuery($sql_ruang);
        $cmbgudang  = $rs_ruang->getMenu2('cssdrid',$cssdrid,true,false,0,'class="textbox"');

        $status = $this->get_var('status');
        $sql_status = "SELECT 'Aktif' as status,'t' as id
                      UNION ALL
                      SELECT 'Tidak Aktif' as status,'f' as id";
        $rs_status  = $base->dbQuery($sql_status);
    $cmb_status  = $rs_status->getMenu2('status',$status,false,false,0,'class="textbox"');

    $is_freeze = $base->dbGetOne("SELECT is_freeze FROM cssd_stok_opname ORDER BY cssdsoid desc LIMIT 1");

        $tpl->assign(array(
            'tgl_trans' => $tgl_trans,
            'key_name' => $key_name,
            'CMBGUDANG' => $cmbgudang,
        'CMB_STATUS' => $cmb_status,
        'DISP_BTN1' => $cssdsoid !='' ? 'none' : '',
        'DISP_BTN2' => $cssdsoid !='' ? '' : 'none',
        'vcssdsoid' => $cssdsoid,
        ));

        if($key_name!=''){
            $addsql .= "AND (lower(b.kode_brg) like '%%".strtolower($key_name)."%%' OR lower(b.nama_brg) like '%%".strtolower($key_name)."%%')";
        }

        if($cssdrid!=''){
            $addsql .= "AND CASE WHEN ".$cssdrid."='1' THEN a.cssdrid=".$cssdrid." ELSE (SELECT f.cssdrid FROM cssd_movement e,cssd_room f where e.cssdrid_to=f.cssdrid and e.cssdrid_from=-1 and d.kode_terima_detail=e.kode_terima_detail LIMIT 1)=".$cssdrid." END";
        }

        if($status!=''){
            $addsql .= " AND b.is_aktif='".$status."'";
        }

        $sql = "SELECT SUM(a.vol) as vol,d.kode_terima_detail,b.kode_brg,b.nama_brg,b.satuan,d.create_time as tgl_grn
            ,(SELECT x.create_time FROM cssd_movement x WHERE d.kode_terima_detail=x.kode_terima_detail ORDER BY x.create_time DESC LIMIT 1) as tgl_mutasi
            ,(SELECT f.nama FROM cssd_movement e,cssd_room f where e.cssdrid_to=f.cssdrid and e.cssdrid_from=-1 and d.kode_terima_detail=e.kode_terima_detail ORDER BY e.create_time DESC LIMIT 1) as ruangan
        ,c.nama as ruangan_asal,d.kode_terima,c.cssdrid as cssdrid_asal
        ,(SELECT e.cssdrid_to FROM cssd_movement e,cssd_room f where e.cssdrid_to=f.cssdrid and e.cssdrid_from=-1 and d.kode_terima_detail=e.kode_terima_detail ORDER BY e.create_time DESC LIMIT 1) as cssdrid
        ,(SELECT e.kode_transfer FROM cssd_movement e,cssd_room f where e.cssdrid_to=f.cssdrid and e.cssdrid_from=-1 and d.kode_terima_detail=e.kode_terima_detail ORDER BY e.create_time DESC LIMIT 1) as kode_transfer
                FROM cssd_stock a,cssd_item b,cssd_room c,cssd_terima_detail d,cssd_stok_opname_detail e
                WHERE a.cssdiid=b.cssdiid and a.cssdrid=c.cssdrid AND a.reff_id=d.kode_terima AND d.cssdiid=b.cssdiid and d.cssdrid=c.cssdrid AND d.kode_terima_detail=e.kode_terima_detail
                AND date(a.trans_date) <= date('".$tgl_trans."') AND e.is_final is not true and e.is_final is not true AND e.cssdrid not in(-2) $addsql 
                GROUP BY b.kode_brg,b.nama_brg,b.satuan,d.kode_terima_detail,d.create_time,c.nama,d.kode_terima,c.cssdrid
                ORDER BY d.kode_terima_detail,b.nama_brg ASC";
        $rs  = $base->dbQuery($sql);

        $kode_terima = '';
        if($rs->EOF){
            $tpl->assign('row', '<tr><td align="center" colspan="4">Data Tidak Ditemukan</td></tr>');
        }
        while (!$rs->EOF){


                $tpl->assignDynamic('row',array(
                    'vkode_asset'   => $rs->fields['kode_terima_detail'],
                    'vkode_brg'   => $rs->fields['kode_brg'],
                    'vnama_item'     => $rs->fields['nama_brg'],
                    'vnama_ruangan'  => $rs->fields['nama'],
                    'vsatuan'  => $rs->fields['satuan'],
                    'vqty'  => $rs->fields['vol'],
                    'vtgl_grn'  => $rs->fields['tgl_grn'],
                    'vtgl_mutasi'  => $rs->fields['tgl_mutasi'],
            'vruangan'  => $rs->fields['ruangan'] !='' ? $rs->fields['ruangan'] : $rs->fields['ruangan_asal'],
            'vcssdrid' =>$rs->fields['cssdrid']!='' ? $rs->fields['cssdrid'] : $rs->fields['cssdrid_asal'],
            'vkode' => $rs->fields['kode_transfer'] !='' ? $rs->fields['kode_transfer'] : $rs->fields['kode_terima'],
            'disp_pemutihan' => $cssdsoid =='' || $rs->fields['cssdrid']=='-2' ? 'none' : '',
        'bg_pemutihan' => $rs->fields['cssdrid']=='-2' ? '#fb9e9e' : '',
        'vcssdsoid' => $cssdsoid,
                ));


            $tpl->parseConcatDynamic('row');
            $rs->moveNext();
        }

        $this->tpl = $tpl;
    }

    function sub_stok_opname_freeze($base){             
        //$base->db->debug=true;
        $sql = "select nextval('cssd_stok_opname_cssdsoid_seq')";
        $new_cssdsoid = $base->dbGetOne($sql);
        $tgl_trans = date('d-m-Y');
        $sql = "SELECT SUM(a.vol) as vol,d.kode_terima_detail,b.kode_brg,b.nama_brg,b.satuan,d.create_time as tgl_grn
            ,(SELECT x.create_time FROM cssd_movement x WHERE d.kode_terima_detail=x.kode_terima_detail ORDER BY x.create_time DESC LIMIT 1) as tgl_mutasi
            ,(SELECT f.nama FROM cssd_movement e,cssd_room f where e.cssdrid_to=f.cssdrid and e.cssdrid_from=-1 and d.kode_terima_detail=e.kode_terima_detail ORDER BY e.create_time DESC LIMIT 1) as ruangan
        ,c.nama as ruangan_asal,d.kode_terima
        ,(SELECT e.cssdrid_to FROM cssd_movement e,cssd_room f where e.cssdrid_to=f.cssdrid and e.cssdrid_from=-1 and d.kode_terima_detail=e.kode_terima_detail ORDER BY e.create_time DESC LIMIT 1) as cssdrid
        ,(SELECT e.kode_transfer FROM cssd_movement e,cssd_room f where e.cssdrid_to=f.cssdrid and e.cssdrid_from=-1 and d.kode_terima_detail=e.kode_terima_detail ORDER BY e.create_time DESC LIMIT 1) as kode_transfer
                FROM cssd_stock a,cssd_item b,cssd_room c,cssd_terima_detail d
                WHERE a.cssdiid=b.cssdiid and a.cssdrid=c.cssdrid AND a.reff_id=d.kode_terima AND d.cssdiid=b.cssdiid and d.cssdrid=c.cssdrid
                AND date(a.trans_date) <= date('".$tgl_trans."') $addsql
                GROUP BY b.kode_brg,b.nama_brg,b.satuan,d.kode_terima_detail,d.create_time,c.nama,d.kode_terima
                ORDER BY d.kode_terima_detail,b.nama_brg ASC";
            $rs_transaksi  = $base->dbQuery($sql);

        if($rs->EOF)
            {
            die("<script>alert('Data Tidak Ditemukan');window.close();window.opener.location.reload();</script>");
        }

        $base->db->beginTrans();

        $rec['cssdsoid']              = $new_cssdsoid;
        $rec['is_freeze']         = 't';
        $rec['start_freeze']      = 'now()';
        $rec['user_start_freeze'] = $this->S['userdata']->pid;

        $sql  = "SELECT * FROM cssd_stok_opname WHERE 1=2";
                $rs   = $base->dbQuery($sql);
        $sqli = $base->db->getInsertSQL($rs,$rec);
        $ok   = $base->dbQuery($sqli);

        while(!$rs_transaksi->EOF)
            {
            $rec_detail['cssdsoid']              = $new_cssdsoid;
                    $rec_detail['is_final']           = 'f';
                    $rec_detail['kode_terima_detail'] = $rs_transaksi->fields['kode_terima_detail'];
                    $rec_detail['kode_brg']           = $rs_transaksi->fields['kode_brg'];
                    $rec_detail['cssdrid']               = $rs_transaksi->fields['cssdrid'] !='' ? $rs_transaksi->fields['cssdrid'] : 1;

            $sql_detail  = "SELECT * FROM cssd_stok_opname_detail WHERE 1=2";
                    $rs_detail   = $base->dbQuery($sql_detail);
                    $sqli_detail = $base->db->getInsertSQL($rs_detail,$rec_detail);
            $ok   = $base->dbQuery($sqli_detail);

            $rs_transaksi->moveNext();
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

        die("<script>alert('".$error_msg."');window.location.replace('index.php?mod=cssd&cmd=stok_freeze');</script>");
    }

    function sub_stok_opname_unfreeze($base){
        //$base->db->debug=true;
    $cssdsoid = $this->get_var('cssdsoid');

    $cek_opname = $base->dbGetOne("SELECT kode_terima_detail from cssd_stok_opname_detail where is_final is not true and cssdrid not in(-2) and cssdsoid=".$cssdsoid);

    if($cek_opname !=''){
        die("<script>alert('Kode Asset ".$cek_opname." belum diproses stok opname !');window.location.replace('index.php?mod=cssd&cmd=stok_freeze');</script>");
    }

        $base->db->beginTrans();

        $rec['is_freeze']         = 'f';
        $rec['end_freeze']        = 'now()';
        $rec['user_end_freeze']   = $this->S['userdata']->pid;

        $sql  = "SELECT * FROM cssd_stok_opname WHERE cssdsoid=".$cssdsoid;
        $rs   = $base->dbQuery($sql);
        $sqli = $base->db->getUpdateSQL($rs,$rec);
        $ok   = $base->dbQuery($sqli);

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

        die("<script>alert('".$error_msg."');window.location.replace('index.php?mod=cssd&cmd=stok_freeze');</script>");
    }

    function sub_act_stok_opname($base){
//      $base->db->debug=true;
        $cssdsoid = $this->get_var('cssdsoid');
        
        $base->db->beginTrans();

        if($this->get_var('status')=='3'){
            $kode = $this->get_var('kode');
                        $kode_brg = $this->get_var('kode_brg');
                        $id_item = $base->dbGetOne("SELECT cssdiid from cssd_item where kode_brg='".$kode_brg."'");
                        $kode_asset = $this->get_var('kode_asset');
                        $keterangan = $this->get_var('keterangan');
            $cssdrid = $this->get_var('cssdrid');           

            return $this->sub_mutasi_opname($base,$kode,$kode_brg,$id_item,$kode_asset,$keterangan,$cssdrid,$cssdsoid);
        }

        if($this->get_var('status')=='2'){
            $kode = $this->get_var('kode');
                $kode_brg = $this->get_var('kode_brg');
                $id_item = $base->dbGetOne("SELECT cssdiid from cssd_item where kode_brg='".$kode_brg."'");
                $kode_asset = $this->get_var('kode_asset');
                $keterangan = $this->get_var('keterangan');
                $cssdrid = $this->get_var('cssdrid');
            $tgl = date('Y-m-d');   

                    # start kurangi stok gudang asal ke table stok - isal [13 september 2021]
        if($cssdrid!=''){
            $sqli = "INSERT INTO cssd_stock (trans_date,cssdiid,cssdrid,vol,reff_id) VALUES ('".$tgl."',".$id_item.",".$cssdrid.",-1,'".$kode."')";
            $ok = $base->dbquery($sqli);
        }else{
            $sqli = "INSERT INTO cssd_stock (trans_date,cssdiid,cssdrid,vol,reff_id) VALUES ('".$tgl."',".$id_item.",1,-1,'".$kode."')";
            $ok = $base->dbquery($sqli);
        }
            # end kurangi stok gudang asal ke table stok - isal [13 september 2021]
            
            # start insert stok gudang asal - gudang pemutihan ke table stok - isal [13 september 2021]
        $sqli = "INSERT INTO cssd_stock (trans_date,cssdiid,cssdrid,vol,reff_id) VALUES ('".$tgl."',".$id_item.",-2,1,'".$kode."')";
        $ok = $base->dbquery($sqli);

        # start update gudang pemutihan ke tabel mutasi - isal [13 september 2021]
        if($ok){
            if($cssdrid!=''){
                $sqli = "UPDATE cssd_movement SET cssdrid_to=-2 WHERE cssdmid in (SELECT cssdmid FROM cssd_movement where kode_terima_detail='".$kode_asset."' order by cssdmid desc limit 1)";
                $ok = $base->dbquery($sqli);
            }else{
                $sqli = "UPDATE cssd_terima_detail SET cssdrid=-2 WHERE kode_terima_detail='".$kode_asset."'";
                $ok = $base->dbquery($sqli);
            }
        }
        # end update gudang pemutihan ke tabel mutasi - isal [13 september 2021]
        }

                $rec['cssdsoid']              = $cssdsoid;
        $rec['kode_terima_detail'] = $this->get_var('kode_asset');
        $rec['kode_brg']       = $this->get_var('kode_brg');
        $rec['cssdrid']        = $this->get_var('cssdrid');
        $rec['status']             = $this->get_var('status');
        $rec['keterangan']         = $this->get_var('keterangan');
                $rec['tgl_opname']         = 'now()';
        $rec['user_opname']        = $this->S['userdata']->pid;
        $rec['is_final']       = 't';

                $sql  = "SELECT * FROM cssd_stok_opname_detail WHERE kode_terima_detail='".$this->get_var('kode_asset')."' and cssdsoid=".$cssdsoid;
                $rs   = $base->dbQuery($sql);
                $sqli = $base->db->getUpdateSQL($rs,$rec);
        $ok   = $base->dbQuery($sqli);      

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

        die("<script>alert('".$error_msg."');window.close();window.opener.location.reload();</script>");
    }

    function sub_mutasi_opname($base,$kode,$kode_brg,$id_item,$kode_asset,$keterangan,$cssdrid,$cssdsoid) /*{{{*/
    {
       // if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;
      $tpl = $base->_get_tpl('cssd/mutasi_opname.html');
      $tpl->defineDynamicBlock('row');

        $cssdrid = $this->get_var('cssdrid');
    $from         = $this->get_var('from');
   $asal         = $this->get_var('asal');
      $amprah_id    = $this->get_var('amprah_id');

//      echo $this->get_var('kode_asset');

    $dispcost = 'style="display:none"';


        $vmod = 'cssd';
        $vcmd = 'act_mutasi_opname';
        $vcmd_back = 'stok_opname';
        $disp = '';
      $title = $base->getLang('Distribusi Barang CSSD');

        $tpl->assign(array(
              'vkode_asset'   => $kode_asset,
          'vkode_transfer'   => $kode,
          'vkode_brg'   => $kode_brg,
          'vcssdiid'   => $id_item,
          'vketerangan'   => $keterangan,
          'vcssdrid'    => $cssdrid,
          'vgudang_asal' => $cssdrid !='' ? $base->dbGetOne("SELECT nama from cssd_room where cssdrid=".$cssdrid) : '',
          'vcssdsoid'   => $cssdsoid,

              'TITLE'              => ($is_cost=='yes')?$base->getLang('Pemakaian Barang di Unit/Bagian'):$title,
              'Tanggal'            => $base->getLang('Tanggal'),
              'Permintaan Ruangan' => $base->getLang('Permintaaan Ruangan'),
              'Tujuan Pengiriman'  => $base->getLang('Tujuan Pengiriman'),
              'Ruang Asal Pengirim'=> $base->getLang('Ruang Asal Pengirim'),
              'KET'                => $base->getLang('Keterangan'),
        'FROM'         => $from,
              'VIS_COST'           => $is_cost,
              'tgl1'               => date('d-m-Y'),
              'Legend'             => $base->getLang('Legend'),
              'Simpan'             => $base->getLang('Simpan'),
              'Tambah Item'        => $base->getLang('Tambah Item'),
              'Kode Item'          => $base->getLang('Kode Item'),
              'Nama Item'          => $base->getLang('Nama Item'),
              'Satuan'             => $base->getLang('satuan'),
              'Stok'               => $base->getLang('Stok'),
              'JML REQ'            => $base->getLang('JML Permintaan'),
              'JML KIRIM'          => $base->getLang('JML Kirim'),
              'Action'             => $base->getLang('Action'),
              'Hapus Item'         => $base->getLang('Hapus Item'),
              'Back'               => $base->getLang('Kembali'),
        'MinStock'           => $base->getLang('MinStock G.Tujuan'),
        'MaxStock'           => $base->getLang('MaxStock G.Tujuan'),
        'Stock'              => $base->getLang('Stock G.Tujuan'),
              'Harap menghapus stok yang kosong' => $base->getLang('Harap menghapus stok yang kosong'),
              'Permintaan melebihi stok'         => $base->getLang('Permintaan melebihi stok'),
        'VNONE'            => $disp,
        'CMBCOACOST'      => $cmbcoacost,
        'DISPLAYCOACOST'    => $dispcost,
              'VMOD'               => $vmod,
              'VCMD'               => $vcmd,
              'VCMD_BACK'          => $vcmd_back,
              'VFROM'              => $from,
        'VDISP'      => ($is_cost=='yes') ? '' : 'style="display:none;"',
              'SID'                => MYSID
        ));

        $this->tpl = $tpl;
    }/*}}}*/

    function sub_act_mutasi_opname($base){
//        if($this->S['userdata']->pid==1)$base->db->debug=true;
        $kode_terima_detail   = $this->get_var('kode_asset');
        $kode_transfer= $this->get_var('kode_transfer');
        $kode_brg     = $this->get_var('kode_brg');
        $cssdiid         = $this->get_var('cssdiid');
        $cssdrid_from    = $this->get_var('kode_gk_asal');
        $cssdrid_to    = $this->get_var('kode_gk_tujuan');
        $jum_terima   = $this->get_var('stok',1);
        $tgl_transfer = $this->get_var('tgl_transfer');
    $jam          = date('H:i:s');
    $cssdsoid         = $this->get_var('cssdsoid');

        // echo $tgl_terima;


        $base->db->beginTrans();
        // myPrint_r($kode_terima_detail[$key]);
        $kode_asset = $kode_terima_detail;
        $id_item = $cssdiid;
        $kd_brg  = $kode_brg;
        $vol     = $jum_terima;

        # start insert stok gudang asal - gudang temporary ke table stok - isal [12 oktober 2021]
        $rec_stok = array();

        $rec_stok['trans_date']   = $tgl_transfer;
        $rec_stok['cssdiid']         = $id_item;
        $rec_stok['cssdrid']         = -1;
        $rec_stok['vol']          = $vol;
        $rec_stok['reff_id']      = $kode_transfer;

        $sql  = "SELECT * FROM cssd_stock WHERE 1=2";
        $rs   = $base->dbQuery($sql);
        $sqli = $base->db->getInsertSQL($rs,$rec_stok);
        $ok   = $base->dbQuery($sqli);
        # end insert stok gudang asal - gudang temporary ke table stok - isal [12 oktober 2021]

        # start kurangi stok asal - isal
        $rec_stok_asal = array();

        $rec_stok_asal['trans_date']   = $tgl_transfer;
        $rec_stok_asal['cssdiid']         = $id_item;
        $rec_stok_asal['cssdrid']         = $cssdrid_from;
        $rec_stok_asal['vol']          = -$vol;
        $rec_stok_asal['reff_id']      = $kode_transfer;

        $sql  = "SELECT * FROM cssd_stock WHERE 1=2";
        $rs   = $base->dbQuery($sql);
        $sqli = $base->db->getInsertSQL($rs,$rec_stok_asal);
        $ok   = $base->dbQuery($sqli);
    # end kurangi stok asal - isal
    #
    # start insert stok gudang temporary - gudang tujuan ke table stok - isal [12 oktober 2021]
        $rec_stok = array();

        $rec_stok['trans_date']   = $tgl_transfer;
        $rec_stok['cssdiid']         = $id_item;
        $rec_stok['cssdrid']         = $cssdrid_to;
        $rec_stok['vol']          = $vol;
        $rec_stok['reff_id']      = $kode_transfer;

        $sql  = "SELECT * FROM cssd_stock WHERE 1=2";
        $rs   = $base->dbQuery($sql);
        $sqli = $base->db->getInsertSQL($rs,$rec_stok);
        $ok   = $base->dbQuery($sqli);
        # end insert stok gudang asal - gudang temporary ke table stok - isal [12 oktober 2021]

        # start kurangi stok asal - isal
        $rec_stok_asal = array();

        $rec_stok_asal['trans_date']   = $tgl_transfer;
        $rec_stok_asal['cssdiid']         = $id_item;
        $rec_stok_asal['cssdrid']         = -1;
        $rec_stok_asal['vol']          = -$vol;
        $rec_stok_asal['reff_id']      = $kode_transfer;

        $sql  = "SELECT * FROM cssd_stock WHERE 1=2";
        $rs   = $base->dbQuery($sql);
        $sqli = $base->db->getInsertSQL($rs,$rec_stok_asal);
        $ok   = $base->dbQuery($sqli);
        # end kurangi stok asal - isal

        # start insert ke gudang tujuan dari gudang temporary table mutasi - isal [12 oktober 2021]
        $rec_transfer_temporary = array();

        $rec_transfer['kode_terima_detail']  = $kode_asset;
        $rec_transfer['kode_transfer']  = $kode_transfer;
        $rec_transfer['tgl_transfer'] = $tgl_transfer;
        $rec_transfer['cssdiid']         = $id_item;
        $rec_transfer['cssdrid_from']    = $cssdrid_from;
        $rec_transfer['cssdrid_to']      = -1;
        $rec_transfer['vol']          = $vol;
        $rec_transfer['create_id']    = $this->S['userdata']->pid;
        $rec_transfer['create_time']  = $tgl_transfer.' '.$jam;
        $rec_transfer['user_konfirmasi']        = $this->S['userdata']->pid;
        $rec_transfer['tgl_konfirmasi']         = 'now()';
        $rec_transfer['keterangan_konfirmasi']  = 'Distribusi dari Stok Opname';
    $rec_transfer['is_posted']    = 't';
    $rec_transfer['is_opname']    = 't';

        $sql  = "SELECT * FROM cssd_movement WHERE 1=2";
        $rs   = $base->dbQuery($sql);
        $sqli = $base->db->getInsertSQL($rs,$rec_transfer);
        $ok   = $base->dbQuery($sqli);
        # end insert ke gudang tujuan dari gudang temporary table mutasi - isal [12 oktober 2021]

        # start insert ke gudang temporary - gudang tujuan table mutasi - isal [12 oktober 2021]
        $rec_transfer_approve = array();

        $rec_transfer_approve['kode_terima_detail']     = $kode_asset;  
        $rec_transfer_approve['kode_transfer']          = $kode_transfer;
        $rec_transfer_approve['tgl_transfer']           = $tgl_transfer;
        $rec_transfer_approve['cssdiid']                   = $id_item;
        $rec_transfer_approve['cssdrid_from']              = -1;
        $rec_transfer_approve['cssdrid_to']                = $cssdrid_to;
        $rec_transfer_approve['vol']                    = $vol;
        $rec_transfer_approve['create_id']              = $this->S['userdata']->pid;
        $rec_transfer_approve['create_time']            = $tgl_transfer.' '.$jam;
        $rec_transfer_approve['user_konfirmasi']        = $this->S['userdata']->pid;
        $rec_transfer_approve['tgl_konfirmasi']         = 'now()';
        $rec_transfer_approve['keterangan_konfirmasi']  = 'Distribusi dari Stok Opname';
    $rec_transfer_approve['is_posted']    = 't';
    $rec_transfer_approve['is_opname']    = 't';

        $sql  = "SELECT * FROM cssd_movement WHERE 1=2";
        $rs   = $base->dbQuery($sql);
        $sqli = $base->db->getInsertSQL($rs,$rec_transfer_approve);
        $ok   = $base->dbQuery($sqli);

    # end insert ke gudang temporary - gudang tujuan table mutasi - isal [12 oktober 2021]
    #
    # start insert detail stok opname - isal [12 oktober 2021]
        $rec['cssdsoid']              = $cssdsoid;
    $rec['kode_terima_detail'] = $kode_asset;
    $rec['kode_brg']       = $kode_brg;
    $rec['cssdrid']        = $cssdrid_from;
    $rec['status']             = 3;
    $rec['keterangan']         = $this->get_var('keterangan');
        $rec['tgl_opname']         = 'now()';
    $rec['user_opname']        = $this->S['userdata']->pid;
    $rec['is_final']       = 't';

        $sql  = "SELECT * FROM cssd_stok_opname_detail WHERE kode_terima_detail='".$kode_asset."' and cssdsoid=".$cssdsoid;
        $rs   = $base->dbQuery($sql);
        $sqli = $base->db->getUpdateSQL($rs,$rec);
        $ok   = $base->dbQuery($sqli);  
        # end insert detail stok opname - isal [12 oktober 2021]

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

        die("<script>alert('".$error_msg."');window.close();window.opener.location.reload();</script>");

    }

    function sub_stok_freeze($base){
        $tpl = $base->_get_tpl('cssd/stok_freeze.html');

        $cssdsoid = $base->dbGetOne("SELECT cssdsoid from cssd_stok_opname where is_freeze is true and end_freeze is null");
        if($cssdsoid!=''){
            $rs_user = $base->dbQuery("SELECT start_freeze,user_start_freeze FROM cssd_stok_opname where cssdsoid=".$cssdsoid);         
        }

        $dp = new dateparse;
 $tpl->assign(array(
    'DISP_BTN1'   => $cssdsoid !='' ? 'none' : '',
    'DISP_BTN2'   => $cssdsoid !='' ? '' : 'none',
    'cmd'     => $cssdsoid !='' ? 'stok_opname_unfreeze' : 'stok_opname_freeze',    
    'vcssdsoid'       => $cssdsoid,
    'user_freeze' => $rs_user->fields['user_start_freeze']!='' ? $this->_get_patient_name($base,$rs_user->fields['user_start_freeze']) : '',
    'tgl_freeze'  => $dp->dbtstamp2stringlong($rs_user->fields['start_freeze']),
 ));
        $this->tpl=$tpl;
    }

    function sub_fabrikasi($base) {
	$tpl = $base->_get_tpl('cssd/fabrikasi.html');
	
	$tpl->assign(array(
		'TITLE'	=> 'Grouping Barang',
		'VKODE_BRG' => '',
		'VNAMA_BRG' => '',
		'VSATUAN' => '',
		'VESTIMASI_HARGA' => ''
	));
	$this->tpl = $tpl;
    }

    function sub_act_fabrikasi($base) {
//	        $base->db->debug = 1;
//	    error_reporting(E_ALL);
//ini_set('display_errors', 'On');
	    $kode_brg = $this->get_var('kode_fabrikasi');
	    $nama_brg =  $this->get_var('nama_brg');
	    $satuan =  $this->get_var('satuan');
	    $estimasi_harga =  $this->get_var('estimasi_harga');
	    $is_aktif = ($this->get_var('is_aktif', 'f') == 't') ? 't' : 'f';
	    $desc = $this->get_var('description');
	    $kode_stok = $this->get_var('kode_terima_detail');
	    //First: Create Barang
	    $base->db->beginTrans();
	    $do = $base->dbQuery("INSERT INTO cssd_item(kode_brg,nama_brg,estimasi_harga,create_id,create_time,is_aktif,satuan,berat, is_fabrikasi) VALUES ('".$kode_brg."','".$nama_brg."','".$estimasi_harga."','".$this->S['userdata']->pid."','now()','".$is_aktif."','".$satuan."','0','t')");
	    $new_fab_cssdiid = $base->dbGetone("SELECT cssdiid FROM cssd_item WHERE kode_brg = '$kode_brg'");

	    if(!$do) {
		    die('Pembuatan Grouping Barang Baru Gagal [CODE: 1]');
		    $base->db->rollbackTrans();
		    return false;
	    }

	    //Second: Insert Stock Detail
	    $errno = 0;
	    for($i=0;$i<count($kode_stok);$i++) {
		    //Kurangi Dulu Stok Yang Ada Di Gudang
		$find = $base->dbQuery("SELECT cssdiid, cssdrid, kode_terima, kode_terima_detail FROM cssd_terima_detail WHERE kode_terima_detail = '{$kode_stok[$i]}'");
		$sqli = "INSERT INTO cssd_stock (trans_date,cssdiid,cssdrid,vol,reff_id) VALUES (NOW(),'{$find->fields['cssdiid']}','{$find->fields['cssdrid']}',-1,'{$find->fields['kode_terima']}')";
		$ok = $base->dbquery($sqli);	
		if(!$ok) $errno += 1;	

		   //Tambahin Stok Di Gudang Pemutihan
		   $sqli2 = "INSERT INTO cssd_stock (trans_date,cssdiid,cssdrid,vol,reff_id) VALUES (NOW(),'{$find->fields['cssdiid']}',-2,1, '{$find->fields['kode_terima']}')";
		$ok2	= $base->dbquery($sqli2);
		if(!$ok2) $errno += 1;

			//Tambahin Stock Fabrikasinya
		$sqli3  = "INSERT INTO cssd_stock (trans_date,cssdiid,cssdrid,vol,reff_id) VALUES (NOW(),'{$new_fab_cssdiid}',1,1, '{$find->fields['kode_terima']}')";
                $ok3= $base->dbquery($sqli3);
                if(!$ok3) $errno += 1;

		$generate = $base->dbgetone("SELECT nextval('cssd_movement_cssdmid_seq')");
        	if($generate==1){
            		$no_generate = '00001';
        	}else{
            		$no_generate = str_pad($generate+1,5,'0',STR_PAD_LEFT);
        	}

		$kode_transfer = 'MOV-'.$kode_transfer.''.str_replace('-', '', date('d-m-Y')).'-'.$no_generate;

		//Nah sekarang buat tracking movementnya
	$rec_transfer = array();

        $rec_transfer['kode_terima_detail']  = $find->fields['kode_terima_detail'];
        $rec_transfer['kode_transfer']  = $kode_transfer;
        $rec_transfer['tgl_transfer'] = date('d-m-Y');
        $rec_transfer['cssdiid']         = $find->fields['cssdiid'];
        $rec_transfer['cssdrid_from']    = $find->fields['cssdrid'];
        $rec_transfer['cssdrid_to']      = -2;
        $rec_transfer['vol']          = 1;
        $rec_transfer['create_id']    = $this->S['userdata']->pid;
        $rec_transfer['create_time']  = 'NOW()';
        $rec_transfer['user_konfirmasi']        = $this->S['userdata']->pid;
        $rec_transfer['tgl_konfirmasi']         = 'now()';
        $rec_transfer['keterangan_konfirmasi']  = "Grouping Instrument Item {$kode_brg}";
    $rec_transfer['is_posted']    = 't';
    $rec_transfer['is_opname']    = 'f';

        $sql  = "SELECT * FROM cssd_movement WHERE 1=2";
        $rs   = $base->dbQuery($sql);
        $sqli = $base->db->getInsertSQL($rs,$rec_transfer);
	$ok3   = $base->dbQuery($sqli);	
	if(!$ok3) $errno += 1;


	    }

	    $rec_transfer['cssdiid']         = $new_fab_cssdiid;
        $rec_transfer['cssdrid_from']    = -2;
        $rec_transfer['cssdrid_to']      = $find->fields['cssdrid'];
        $rec_transfer['vol']          = 1;
        $sql  = "SELECT * FROM cssd_movement WHERE 1=2";
        $rs   = $base->dbQuery($sql);
        $sqli = $base->db->getInsertSQL($rs,$rec_transfer);
        $ok3   = $base->dbQuery($sqli);
	if(!$ok3) $errno += 1;


		$generate = $base->dbgetone("SELECT nextval('cssd_terima_cssdltid_seq')");
                $no_generate = ($generate == 1) ? '00001' : str_pad($generate+1,5,'0',STR_PAD_LEFT);
                $kode_terima = 'FAB-'.date('dmY').'-'.$no_generate;

                $rec_terima['kode_terima']  = $kode_terima;
                $rec_terima['cssdrid']         = 1;
                $rec_terima['create_id']    = $this->S['userdata']->pid;
                $rec_terima['create_time']  = 'NOW()';

                $sql  = "SELECT * FROM cssd_terima WHERE 1=2";
                $rs   = $base->dbQuery($sql);
                $sqli = $base->db->getInsertSQL($rs,$rec_terima);
                $ok   = $base->dbQuery($sqli);

		if(!$ok) $errno += 1;

                $rec_terima_detail['kode_terima_detail']  = $kode_brg.'-'.$kode_terima.'-'.'STOCKFAB';
                $rec_terima_detail['kode_terima']         = $kode_terima;
                $rec_terima_detail['cssdiid']                = $new_fab_cssdiid;
                $rec_terima_detail['cssdrid']                = 1;
                $rec_terima_detail['vol']                 = 1;
                $rec_terima_detail['create_id']           = $this->S['userdata']->pid;
                $rec_terima_detail['create_time']         = 'NOW()';
                $rec_terima_detail['harga']               = $estimasi_harga;
                $rec_terima_detail['is_ready']               = 't';
		
		$rs = $base->dbQuery("SELECT * FROM cssd_terima_detail WHERE 1 = 2");
                $sqli = $base->db->getInsertSQL($rs,$rec_terima_detail);
		$ok   = $base->dbQuery($sqli);

		if(!$ok) $errno += 1;

	    if($errno > 0) {
		die('Pembuatan Grouping Instrument Item Baru Gagal. Tidak dapat menambahkan detail stock [CODE: 2]');
		$base->db->rollbackTrans();
		return false;
	    } 
	    
	    if($base->db->debug == 1) {
		    $base->db->rollbackTrans();
		    die('Mode: DEBUG');
		    return false;
	    }

	    $base->db->commitTrans();
	    die('<script>alert("Pembuatan Grouping Instrument Item Berhasil!");
	   		window.location.replace("index.php?mod=cssd&cmd=list_barang_cssd");
	   	</script>'); 
    }

    function sub_pilih_stok($base) /*{{{*/
    {
        $tpl = $base->_get_tpl('cssd/pilih_stock.html');
        $tpl->defineDynamicBlock('row');

        $base->db->debug = true;
        $key_search  = $this->get_var('key_search');
        $addJOIN     = '';
        $addJOIN2    = '';


        $tpl->assign(array(
            'Title'         => $base->getLang('List Items'),
            'Jenis Items'   => $base->getLang('Jenis Items'),
            'Cari Item'     => $base->getLang('Cari Item'),
            'CARI'          => $base->getLang('CARI'),
            'Nama Item'     => $base->getLang('Nama Item'),
            'Satuan'        => $base->getLang('Satuan'),
            'No Batch'      => $base->getLang('No Batch'),
            'Di Pesan'      => $base->getLang('Di Pesan'),
            'Sudah diterima'=> $base->getLang('Sudah diterima'),
            'Belum Diterima'=> $base->getLang('Belum diterima'),
            'Harga Beli'    => $base->getLang('Estimasi Harga'),
            'Kode Item'     => $base->getLang('Kode Item'),
            'Tutup'         => $base->getLang('Tutup'),
            'VKEY'          => $key_search,
            'VASAL_BRG'     => $asal_barang,
            'VIS_LOG'       => $is_log,
            'VNO_PO'        => $this->get_var('no_po'),
            'VKONSINYASI'   => $konsinyasi,
            'PREVNEXT'      => ''
        ));

        if($key_search!=''){
            $addsql = "AND (upper(b.kode_brg) like '%".strtoupper($key_search)."%' OR upper(b.nama_brg) like '%".strtoupper($key_search)."%')";
        }


        $sql="SELECT SUM(a.vol) as vol,d.kode_terima_detail,b.kode_brg,b.nama_brg,b.satuan,d.create_time as tgl_grn, b.estimasi_harga as harga
            ,(SELECT x.create_time FROM cssd_movement x WHERE d.kode_terima_detail=x.kode_terima_detail ORDER BY x.create_time DESC LIMIT 1) as tgl_mutasi
            ,(SELECT f.nama FROM cssd_movement e,cssd_room f where e.cssdrid_to=f.cssdrid and e.cssdrid_from=-1 and d.kode_terima_detail=e.kode_terima_detail ORDER BY e.create_time DESC LIMIT 1) as ruangan
        ,c.nama as ruangan_asal,d.kode_terima
        ,(SELECT e.cssdrid_to FROM cssd_movement e,cssd_room f where e.cssdrid_to=f.cssdrid and e.cssdrid_from=-1 and d.kode_terima_detail=e.kode_terima_detail ORDER BY e.create_time DESC LIMIT 1) as cssdrid
        ,(SELECT e.kode_transfer FROM cssd_movement e,cssd_room f where e.cssdrid_to=f.cssdrid and e.cssdrid_from=-1 and d.kode_terima_detail=e.kode_terima_detail ORDER BY e.create_time DESC LIMIT 1) as kode_transfer
                FROM cssd_stock a,cssd_item b,cssd_room c,cssd_terima_detail d
                WHERE a.cssdiid=b.cssdiid and a.cssdrid=c.cssdrid AND a.reff_id=d.kode_terima AND d.cssdiid=b.cssdiid and d.cssdrid=c.cssdrid
                AND b.is_aktif='t' $addsql
                GROUP BY b.kode_brg,b.nama_brg,b.satuan,d.kode_terima_detail,d.create_time,c.nama,d.kode_terima, b.estimasi_harga
                ORDER BY d.kode_terima_detail,b.nama_brg ASC
		 ";

        //echo $sql;
        if(!empty($this->P))  $arr=$this->P;
        else if(!empty($this->Q)) $arr=$this->Q;

        foreach($arr as $k => $v)
        {
          if($k!='row' && $k!='mod')$add_link .= "&".$k."=".$v;
        }
        $link .= $add_link;

        global $QUERY_STRING;
        $QUERY_STRING = $link;

        $p = new TeraNavbar($base,'row');
        $p->show_page_num = false;
        $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
        $l= "";
        $links = $p->getlinks("all","on");
        if(count($links) > 0)
        {
          for ($y = 0; $y < count($links); $y++)
          {
            $l .= $links[$y] ."&nbsp;&nbsp;";
          }
          $tpl->assign('PREVNEXT',$l);
        }
        else
        {
          $tpl->assign('PREVNEXT','');
        }

        if($rs->EOF)
        {
            $tpl->assign('row','<tr><td colspan="6">Data tidak ditemukan</td></tr>');
        }


        $no=1*$arr['row']*$base->kcfg['maxnum'];
        $id=0;
        while((!$rs->EOF))
        {
            $no++;
            //Kode Asset	Kode Barang	Nama Barang	Satuan	Tanggal GRN	Tanggal Efektif (Mutasi)	Ruangan	Fung
            $tpl->assignDynamic('row',array(
                    'VNO'         => $no,
			'VID'          => $id++,
		    'VKODE_ASET'	=> $rs->fields['kode_terima_detail'],
                    'VKODE_BRG'	=> $rs->fields['kode_brg'],
                    'VNAMA_BRG'	=> $rs->fields['nama_brg'],
                    'VSATUAN'	=> $rs->fields['satuan'],
                    'VTANGGAL_GRN' => $rs->fields['tgl_grn'],
                    'VTANGGAL_MUTASI' => $rs->fields['tgl_mutasi'],
		    'VRUANG'	=> $rs->fields['ruangan'],
		    'VHARGA'	=> $rs->fields['harga']
            ));

            $tpl->parseConcatDynamic('row');
            $rs->movenext();
        }

        $this->tpl = $tpl;
    } /*}}}*/
	
	function sub_list_alat($base) /*{{{*/
    {

        //if($_SESSION['userdata']->pid=='1')$base->db->debug =true;

        
            $tpl = $base->_get_tpl('cssd/list_alat.html');
            $tpl->defineDynamicBlock('row');
         


        $key_name=$this->get_var('key_name');

        $tpl->assign(array(
            'CARI'                 => $base->getLang('Cari'),
            'TAMBAH'               => $base->getLang('Tambah'),
            'VKEY'                 => $key_name,
            'USERINPUT'            => $base->getLang('Petugas Input'),
            'USERUPDATE'           => $base->getLang('Petugas Edit'),
        ));

        $sql_add  = "";
        //==============

        if($key_name!="")
            $sql_add = " AND upper(a.tools_name) LIKE upper('%".$key_name."%') ";
          


        $sql = "SELECT a.*,h.name_real as userinput,i.name_real as useredit
                FROM cssd_steril_tools a
                LEFT JOIN person h ON a.create_id=h.pid
                LEFT JOIN person i ON a.modify_id=i.pid
                WHERE 1=1 $sql_add
                --AND a.is_aktif = 't'
                ORDER BY a.tools_name";
    //  $this->myPrint_r($sql);
        //$rs  = $base->dbQuery($sql);

        if(!empty($this->P))    $arr=$this->P;
        else if(!empty($this->Q))   $arr=$this->Q;
        foreach($arr as $k => $v){
                if($k!='row' && $k!='mod')$add_link .= "&".$k."=".$v;
        }
        $link .= $add_link;
        global $QUERY_STRING;
        $QUERY_STRING = $link;
        if ($this->get_var('xls') == 'yes')
        {
            $rs  = $base->dbQuery($sql);
            #echo 'xls==>'.$sql;
            }
        else
        {
            #echo 'bukan xls==>'.$sql;
            $p = new TeraNavbar($base,'row');
            $p->show_page_num = false;
            $maxnum = 30;
            $rs = $p->Execute($sql,$maxnum,$maxnum);
            $l = "";
            $links = $p->getlinks("all", "on");
            for ($y = 0; $y < count($links); $y++)
            {
                $l .= $links[$y] . "&nbsp;&nbsp;";
            }
            $tpl->assign('PREVNEXT',$l);
        }


        if($rs->EOF)
        {
            $tpl->assign('row','<tr><td align="left" colspan="8">Tidak ada data</td></tr>');
        }

        $no=1*$arr['row']*30;
        $dp = new dateparse;
        while(!$rs->EOF)
        {
            $fungsi="<img border='0' src='images/icns/edit.gif' style='cursor: pointer;' onClick=\"window.location.replace(\"index.php'?mod=cssd&cmd=add_barang_cssd&kode_brg=".$rs->fields['kode_brg']."&nama_brg=".$rs->fields['nama_brg']."&is_aktif=".$rs->fields['is_aktif']."&act=2','2');\">";

            $no++;


	    $tpl->assignDynamic('row',array(
		    'VCSSDSTID' => $rs->fields['cssdstid'],
                'VNO'       => $no,
                'VNAME'     => $rs->fields['tools_name'],
                'VUSERINPUT'=> $rs->fields['userinput'].' <br><p1 style="color:red">['.$dp->dbtstamp2stringlong($rs->fields['create_time']).']</p1>',
                'VUSERUPDATE'=> $rs->fields['modify_time'] !='' ? $rs->fields['useredit'].' <br><p1 style="color:red">['.$dp->dbtstamp2stringlong($rs->fields['modify_time']).']</p1>' : '',
            ));
            $tpl->parseConcatDynamic('row');
            $rs->movenext();
        }
        $this->tpl = $tpl;
    } /*}}}*/
	
    function sub_add_alat($base){
        // $base->db->debug=true;
        $tpl = $base->_get_tpl('cssd/list_add_alat.html');

        $cssdstid = $this->get_var('cssdstid');
        $nama = $this->get_var('nama');
        $act      = $this->get_var('act',1);
        $is_edit      = $this->get_var('is_edit');


        $tpl->Assign(array(

            'VNAMA'     => $nama,
            'VCSSDSTID'     => $cssdstid,
            'ACT'           => $act,
            'IS_EDIT'       => $act=='2' ? 't' : 'f',
        ));

        if($act=='1' && $cssdstid==''){
            $ok = $base->dbQuery("INSERT INTO cssd_steril_tools (tools_name ,create_id,create_time) VALUES ('".$nama."', '".$this->S['userdata']->pid."','now()')");

            if($ok){
                die("<script>alert('Data Berhasil Disimpan !');window.location.replace('index.php?mod=cssd&cmd=list_alat');</script>");
            }else{
                die("<script>alert('Data Gagal Disimpan !');history.back(-1);</script>");
            }
        }

        if($is_edit=='t'){
            $ok = $base->dbQuery("UPDATE cssd_steril_tools SET tools_name='".$nama."',modify_id='".$this->S['userdata']->pid."',modify_time='now()' where cssdstid='".$cssdstid."'");

            if($ok){
                die("<script>alert('Data Berhasil Disimpan !');window.location.replace('index.php?mod=cssd&cmd=list_alat');</script>");
            }else{
                die("<script>alert('Data Gagal Disimpan !');history.back(-1);</script>");
            }
        }

        $this->tpl = $tpl;
    }
}
?>
