<?php

    # load class patient
    require_once('../patient.php');

    class patient_medication extends patient
    {

        function __construct (&$base)
        {
            parent::__construct($base);
        }

        function run (&$base)
        {
            $submenu = $this->get_var('cmd');
            if (method_exists($this, "sub_$submenu") && (!eregi('run', $submenu)))
            {
                $func = "sub_$submenu";
                $this->$func($base);
            }
            else
                $this->index($base);
        }

        function index (&$base)
        {
            $jwt = create_token();

            $tpl = $base->_get_tpl('modules/patient/patient_medication/patient_medication.html');
            $pid = $this->get_var('pid');
            $regnum = $this->get_var('regnum');
            $regpid = $this->get_var('regpid');
            $mdl = $this->get_var('mdl', 'Bill');
            $back = $this->get_var('back', '');
            $realpath = $base->kcfg['relpath'] . 'templates/' . $_SESSION['template'];
						//if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

            $is_bill = _getIsBill($base,$regpid);

            $tpl->defineDynamicBlock(array('rowd','rowd_per', 'data','row_resep'));

            # s: untuk list resep harian
            $sqlr = "SELECT count(*) as jml FROM transaksi_daily td WHERE td.noreg=$regpid AND td.type_data='1' AND td.is_nurse IS NOT TRUE ";
            $rsrr = $base->dbquery($sqlr);
            $jml = $rsrr->fields['jml'];
            if ($jml>0)
            {
                $sqld_old = "SELECT td.kode_trans, td.tgl_resep, td.no_resep, td.kode_dr, td.nama_user, f.*, COALESCE(x.diberi,0) as diberi,td.kode_gk 
                            ,td.is_done
                         from transaksi_daily td 
                         INNER JOIN transaksi_daily_d f ON (td.kode_trans=f.kode_trans)
                         LEFT JOIN (SELECT t.kode_trans_daily, tr.kode_brg, sum(tr.banyak) as diberi 
                                    FROM transaksi t INNER JOIN transaksi_d tr ON (t.kode_trans=tr.kode_trans AND t.noreg=$regpid)
                                    GROUP BY t.kode_trans_daily, tr.kode_brg
                                    ) x ON (x.kode_trans_daily=td.kode_trans AND x.kode_brg=f.kode_brg)
                         where td.noreg=$regpid
                         AND td.kode_trans = f.kode_trans AND td.is_draft IS NOT TRUE
                         AND td.type_data='1'
                          AND td.is_nurse IS NOT TRUE 
                         ORDER BY td.tgl_resep DESC,  td.no_resep, td.kode_trans ASC";

									$sqld = "SELECT td.kode_trans, td.tgl_resep, td.no_resep, td.kode_dr, td.nama_user,
                        f.banyak, f.kode_brg, f.banyak_udd, f.duration, f.nama_barang, f.kode_satuan, f.signa, f.status,
                        ff.nama_brg as nama_barang_ganti,
                        --COALESCE(x.diberi,0) as diberi,
                        SUM(CASE WHEN f.kode_brg = tr.kode_brg THEN tr.banyak ELSE 0 END) AS diberi,
                        SUM(CASE WHEN f.kode_brg_ganti = tr.kode_brg AND tr.kode_trans_d_daily = 0 THEN tr.banyak ELSE 0 END) AS diberi_ganti,
                        td.kode_gk ,td.is_done
                        from transaksi_daily td
                        LEFT JOIN transaksi_daily_d f ON (td.kode_trans=f.kode_trans)
                        LEFT JOIN mst_barang ff ON (f.kode_brg_ganti = ff.kode_brg)
                        LEFT JOIN transaksi x ON (x.kode_trans_daily=td.kode_trans)
                        LEFT JOIN transaksi_d tr ON (x.kode_trans=tr.kode_trans)
                        where td.noreg=$regpid
                        --AND td.kode_trans = f.kode_trans
                        AND td.type_data='1'
                        AND td.is_draft IS NOT TRUE AND td.is_nurse IS NOT TRUE
                        GROUP BY td.kode_trans, td.tgl_resep, td.no_resep, td.kode_dr, td.nama_user,
                        f.banyak, f.kode_brg, f.banyak_udd, f.duration, f.nama_barang, f.kode_satuan, f.signa, f.status,
                        ff.nama_brg, td.kode_gk ,td.is_done
                        ORDER BY td.tgl_resep DESC,  td.no_resep, td.kode_trans ASC";

                         
                $rsrd = $base->dbquery($sqld);
                $no = 0; 
                $noresep = "";
                while(!$rsrd->EOF)
                {
                    
                    if($noresep!=$rsrd->fields['no_resep'])
                    {
                        $no++;
                        $stop_dd  = '<a class="pointer" onclick="Medication.stop_daily_dose(\''.$rsrd->fields['kode_trans'].'\', this);"><img src="images/icons/functions/data-delete.png" border=0></a>';
                        $edit_d   = '<a class="pointer" onclick="Medication.edit_row_d(\''.$rsrd->fields['kode_trans'].'\', this, \'edit\');"><img src="images/icon/note.gif" border=0></a>';
                        $hapus_d  = '<a class="pointer" onclick="Medication.delete_row_d(\''.$rsrd->fields['kode_trans'].'\', this, \'del\');"><img src="images/cancel_admission.gif" border=0></a>';

                        $cek_eksekusi_farmasi = $base->dbGetOne("SELECT COUNT(kode_trans) FROM transaksi WHERE kode_trans_daily = " . $rsrd->fields['kode_trans']);

                        if ( $rsrd->fields['is_done'] == 't' ) {
                            $fungsi_d = '';
                        } else if ( $cek_eksekusi_farmasi > 0 ) {
                            $fungsi_d = $edit_d." &nbsp; ".$stop_dd;
                        } else {
                            $fungsi_d = $edit_d." &nbsp; ".$hapus_d;
                        }

                        if( ($paskon=="2") && ($paspul==true) )
                            $fungsi_d = "";

                        if ($rsrd->fields["is_confirmed"] == "t")
                          $is_confirm = "yes";
                        else
                          $is_confirm = "no";
                        
                        $tpl->assignDynamic('rowd',array(
                        'VNORES_D'  => '['.$rsrd->fields['no_resep'].']',
                        'VNO_D'     => $no,
                        'DATE_D'    => date('d-m-Y', strtotime(substr($rsrd->fields['tgl_resep'],0,10))),
                        'VUSER_D'   => $rsrd->fields['nama_user'], 
                        'VDOKTER_D' => $base->dbGetOne("select nama from list_dokter where pid='".$rsrd->fields['kode_dr']."'"),
                        'VFUNC_D'   => $fungsi_d,
                        'ROWID_D'          => $rsrd->fields['kode_trans'],
                        #'LOCATIONEDIT_D'   => 'index.php?mod=patient_obat_daily_v2&cmd=resep_daily_v2&kode_gk='.$rsrd->fields['kode_gk'].'&id_resep='.$rsrd->fields['kode_trans'].'&pid='.$this->get_var('pid').'&regpid='.$regpid.'&from=medication&'.MYSID,
                        'LOCATIONEDIT_D'   => 'index.php?mod=patient_outpatient_resep_noheader&cmd=resep_daily&type_data=1&is_udd=t&kode_gk='.$rsrd->fields['kode_gk'].'&id_resep='.$rsrd->fields['kode_trans'].'&pid='.$this->get_var('pid').'&regpid='.$regpid.'&from=medication&'.MYSID,
                        'LOCATIONDEL_D'    => 'index.php?mod=patient_obat&cmd=hapus_resep_daily&transid='.$rsrd->fields['kode_trans'].'&pid='.$this->get_var('pid').'&regpid='.$regpid.'&from=medication&'.MYSID,
                        'LOCATIONDETAIL_D' => 'index.php?mod=patient_obat&cmd=detail_resep_daily&transid='.$rsrd->fields['kode_trans'].'&pid='.$this->get_var('pid').'&regpid='.$regpid.'&'.MYSID,
                        'ISCONFM_D'        => "yes",
                        'LOCATIONSTOP_D' => 'index.php?mod=patient_obat&cmd=stop_resep_daily&transid='.$rsrd->fields['kode_trans'].'&pid='.$this->get_var('pid').'&regpid='.$regpid.'&'.MYSID,
                        ));
                    }
                    else
                    {
                      $tpl->assignDynamic('rowd',array(
                        'VNORES_D'  => '',
                        'DATE_F'    => '',
                        'VNO_D'     => '',
                        'DATE_D'    => '',
                        'VUSER_D'   => '', 
                        'VDOKTER_D' => '',
                        'VFUNC_D'   => '',
                      ));
                    }

                    $banyaknya = explode(".",$rsrd->fields['banyak']);
                    # $banyaknya = explode(".",$rsrd->fields['jumlah']);

                    if( $banyaknya[1] > 0 )
                      $banyaknya[0] = $banyaknya[0].".".$banyaknya[1];

                    $ktrans_daily = $rsrd->fields['kode_trans'];
                    $kbrg_daily   = $rsrd->fields['kode_brg'];        
                    
                    // $vtotalobat   = round($rsrd->fields['duration']*$banyaknya[0],0);
                    $vtotalobat   = round(floatval($rsrd->fields['banyak_udd']), 0);
                    $vdiberi      = $rsrd->fields['diberi'];
                    $vsisa        = $vtotalobat - $vdiberi;
                    
                    $tanggal_f    = $base->dbGetOne("SELECT date('".$rsrd->fields['tgl_resep']."')+".@intval($rsrd->fields['duration'])."-1 ");

										$barang_ganti = '';
                    if($rsrd->fields['nama_barang_ganti'] != ''){
                            $barang_ganti = $rsrd->fields['nama_barang_ganti'] . ' (' . $rsrd->fields['diberi_ganti'] . ')';
                    }

                    $tpl->assignDynamic('rowd',array(
											'VOBATGANTI'    =>  $barang_ganti,
                      'DATE_F'    => date('d-m-Y', strtotime($tanggal_f)),
                      'VNAMAITEM' => $rsrd->fields['nama_barang'],
                      'VHARI'     => $rsrd->fields['duration'],
                      'VDOSIS'    => $banyaknya[0]." ".$rsrd->fields['kode_satuan'],
                      'VTOTOBAT'  => $vtotalobat,
                      'VDIBERI'   => floatval($vdiberi),
                      'VSIGNA'    => $rsrd->fields['signa'],
                      'VSISA'     => (($vsisa<1)||(strtolower($rsrd->fields['status'])=='stop'))? $vsisa : "<font color='#FF0000'>".$vsisa."</font>",
                      'VSTATUS'   => ($rsrd->fields['status']==2)? 'STOP' : '-',
                    ));

                    $noresep  = $rsrd->fields['no_resep'];
                    
                    $tpl->parseConcatDynamic('rowd');
                    $rsrd->moveNext();
                }
            }
            else
            {
              $tpl->assign(array(
                'rowd'=>"<tr bgcolor=\"#DEE0E0\"><td align=\"center\" colspan=\"16\">".$base->getLang('Data Tidak ditemukan')."&nbsp;</td></tr>"
              ));
            }
            # e: untuk list resep harian

             # s: untuk list resep harian perawat
            $sqlr = "SELECT count(*) as jml FROM transaksi_daily td WHERE td.noreg=$regpid /* AND td.type_data='3' */ AND td.is_nurse IS TRUE ";
            $rsrr = $base->dbquery($sqlr);
            $jml = $rsrr->fields['jml'];
            if ($jml>0)
            {
                $sqld = "SELECT td.kode_trans, td.tgl_resep, td.no_resep, td.kode_dr, td.nama_user, f.*, COALESCE(x.diberi,0) as diberi,td.kode_gk 
                            ,td.is_done
                         from transaksi_daily td 
                         INNER JOIN transaksi_daily_d f ON (td.kode_trans=f.kode_trans)
                         LEFT JOIN (SELECT t.kode_trans_daily, tr.kode_brg, sum(tr.banyak) as diberi 
                                    FROM transaksi t INNER JOIN transaksi_d tr ON (t.kode_trans=tr.kode_trans AND t.noreg=$regpid)
                                    GROUP BY t.kode_trans_daily, tr.kode_brg
                                    ) x ON (x.kode_trans_daily=td.kode_trans AND x.kode_brg=f.kode_brg)
                         where td.noreg=$regpid
                         AND td.kode_trans = f.kode_trans AND td.is_draft IS NOT TRUE
                         -- AND td.type_data='3'
                          AND td.is_nurse IS TRUE 
                         ORDER BY td.tgl_resep DESC,  td.no_resep, td.kode_trans ASC";
                         
                $rsrd = $base->dbquery($sqld);
                $no = 0; 
                $noresep = "";
                while(!$rsrd->EOF)
                {
                    
                    if($noresep!=$rsrd->fields['no_resep'])
                    {
                        $no++;
                        if ($rs->fields['type_data'] == '1') {
                        	$stop_dd  = '<a class="pointer" onclick="Medication.stop_daily_dose(\''.$rsrd->fields['kode_trans'].'\', this);"><img src="images/icons/functions/data-delete.png" border=0></a>';
												} else {
													$stop_dd = '';
												}
                        $edit_d   = '<a class="pointer" onclick="Medication.edit_row_d(\''.$rsrd->fields['kode_trans'].'\', this, \'edit\');"><img src="images/icon/note.gif" border=0></a>';
                        $hapus_d  = '<a class="pointer" onclick="Medication.delete_row_d(\''.$rsrd->fields['kode_trans'].'\', this, \'del\');"><img src="images/cancel_admission.gif" border=0></a>';

                        $cek_eksekusi_farmasi = $base->dbGetOne("SELECT COUNT(kode_trans) FROM transaksi WHERE kode_trans_daily = " . $rsrd->fields['kode_trans']);

                        if ( $rsrd->fields['is_done'] == 't' ) {
                            $fungsi_d = '';
                        } else if ( $cek_eksekusi_farmasi > 0 ) {
                            $fungsi_d = $edit_d." &nbsp; ".$stop_dd;
                        } else {
                            $fungsi_d = $edit_d." &nbsp; ".$stop_dd." &nbsp; ".$hapus_d;
                        }

                        if( ($paskon=="2") && ($paspul==true) )
                            $fungsi_d = "";

                        if ($rsrd->fields["is_confirmed"] == "t")
                          $is_confirm = "yes";
                        else
                          $is_confirm = "no";
                        
                        $tpl->assignDynamic('rowd_per',array(
                        'VNORES_D'  => '['.$rsrd->fields['no_resep'].']',
                        'VNO_D'     => $no,
                        'DATE_D'    => date('d-m-Y', strtotime(substr($rsrd->fields['tgl_resep'],0,10))),
                        'VUSER_D'   => $rsrd->fields['nama_user'], 
                        'VDOKTER_D' => $base->dbGetOne("select nama from list_dokter where pid='".$rsrd->fields['kode_dr']."'"),
                        'VFUNC_D'   => $fungsi_d,
                        'ROWID_D'          => $rsrd->fields['kode_trans'],
                        #'LOCATIONEDIT_D'   => 'index.php?mod=patient_obat_daily_v2&cmd=resep_daily_v2&kode_gk='.$rsrd->fields['kode_gk'].'&id_resep='.$rsrd->fields['kode_trans'].'&pid='.$this->get_var('pid').'&regpid='.$regpid.'&from=medication&'.MYSID,
                        'LOCATIONEDIT_D'   => 'index.php?mod=patient_outpatient_resep_noheader&cmd=resep_daily&type_data=3&is_nurse=t&kode_gk='.$rsrd->fields['kode_gk'].'&id_resep='.$rsrd->fields['kode_trans'].'&pid='.$this->get_var('pid').'&regpid='.$regpid.'&from=medication&'.MYSID,
                        'LOCATIONDEL_D'    => 'index.php?mod=patient_obat&cmd=hapus_resep_daily&transid='.$rsrd->fields['kode_trans'].'&pid='.$this->get_var('pid').'&regpid='.$regpid.'&from=medication&'.MYSID,
                        'LOCATIONDETAIL_D' => 'index.php?mod=patient_obat&cmd=detail_resep_daily&transid='.$rsrd->fields['kode_trans'].'&pid='.$this->get_var('pid').'&regpid='.$regpid.'&'.MYSID,
                        'ISCONFM_D'        => "yes",
                        'LOCATIONSTOP_D' => 'index.php?mod=patient_obat&cmd=stop_resep_daily&transid='.$rsrd->fields['kode_trans'].'&pid='.$this->get_var('pid').'&regpid='.$regpid.'&'.MYSID,
                        ));
                    }
                    else
                    {
                      $tpl->assignDynamic('rowd_per',array(
                        'VNORES_D'  => '',
                        'DATE_F'    => '',
                        'VNO_D'     => '',
                        'DATE_D'    => '',
                        'VUSER_D'   => '', 
                        'VDOKTER_D' => '',
                        'VFUNC_D'   => '',
                      ));
                    }

                    $banyaknya = explode(".",$rsrd->fields['banyak']);
                    # $banyaknya = explode(".",$rsrd->fields['jumlah']);

                    if( $banyaknya[1] > 0 )
                      $banyaknya[0] = $banyaknya[0].".".$banyaknya[1];

                    $ktrans_daily = $rsrd->fields['kode_trans'];
                    $kbrg_daily   = $rsrd->fields['kode_brg'];        
                    
                    // $vtotalobat   = round($rsrd->fields['duration']*$banyaknya[0],0);
                    // $vtotalobat   = round(floatval($rsrd->fields['banyak_udd']), 0);
                    $vtotalobat   = round(floatval($rsrd->fields['banyak']), 0);
                    $vdiberi      = $rsrd->fields['diberi'];
                    $vsisa        = $vtotalobat - $vdiberi;
                    
                    $tanggal_f    = $base->dbGetOne("SELECT date('".$rsrd->fields['tgl_resep']."')+".@intval($rsrd->fields['duration'])."-1 ");

                    $tpl->assignDynamic('rowd_per',array(
                      'DATE_F'    => date('d-m-Y', strtotime($tanggal_f)),
                      'VNAMAITEM' => $rsrd->fields['nama_barang'],
                      'VHARI'     => $rsrd->fields['duration'],
                      'VDOSIS'    => $banyaknya[0]." ".$rsrd->fields['kode_satuan'],
                      'VTOTOBAT'  => $vtotalobat,
                      'VDIBERI'   => floatval($vdiberi),
                      'VSIGNA'    => $rsrd->fields['signa'],
                      'VSISA'     => (($vsisa<1)||(strtolower($rsrd->fields['status'])=='stop'))? $vsisa : "<font color='#FF0000'>".$vsisa."</font>",
                      'VSTATUS'   => ($rsrd->fields['status']==2)? 'STOP' : '-',
                    ));

                    $noresep  = $rsrd->fields['no_resep'];
                    
                    $tpl->parseConcatDynamic('rowd_per');
                    $rsrd->moveNext();
                }
            }
            else
            {
              $tpl->assign(array(
                'rowd_per'=>"<tr bgcolor=\"#DEE0E0\"><td align=\"center\" colspan=\"16\">".$base->getLang('Data Tidak ditemukan')."&nbsp;</td></tr>"
              ));
            }
            # e: untuk list resep harian perawat

            # s: untuk resep non udd
            $sqlr = "SELECT count(*) as jml FROM transaksi_daily td WHERE td.noreg=$regpid AND td.type_data='3' AND td.is_nurse IS NOT TRUE";
            $rsrr = $base->dbquery($sqlr);
            $jml = $rsrr->fields['jml'];
            if ( $jml > 0 )
            {
                $sqld = "select td.kode_trans, td.tgl_resep, td.no_resep, td.kode_dr, td.nama_user, f.*, COALESCE(x.diberi,0) as diberi,td.kode_gk, y.judul AS jns_resep
                            ,td.is_done
                         from transaksi_daily td 
                         INNER JOIN transaksi_daily_d f ON (td.kode_trans=f.kode_trans)
                         LEFT JOIN (SELECT t.kode_trans_daily, tr.kode_brg, sum(tr.banyak) as diberi 
                                    FROM transaksi t INNER JOIN transaksi_d tr ON (t.kode_trans=tr.kode_trans AND t.noreg=$regpid)
                                    GROUP BY t.kode_trans_daily, tr.kode_brg
                                    ) x ON (x.kode_trans_daily=td.kode_trans AND x.kode_brg=f.kode_brg)
                         LEFT JOIN mst_jenis_resep y ON td.jns_resep = y.mjrid
                         where td.noreg=$regpid
                         AND td.kode_trans = f.kode_trans  AND td.is_draft IS NOT TRUE
                         AND td.type_data='3'
												 AND td.is_nurse IS NOT TRUE
                         ORDER BY td.tgl_resep DESC,  td.no_resep, td.kode_trans ASC";
                         
                $rsrd = $base->dbquery($sqld);
                $no = 0; 
                $noresep = "";
                while(!$rsrd->EOF)
                {
                    
                    if($noresep!=$rsrd->fields['no_resep'])
                    {
                        $no++;
                        $edit_d   = '<a class="pointer" onclick="Medication.edit_row_d(\''.$rsrd->fields['kode_trans'].'\', this, \'edit\');"><img src="images/icon/note.gif" border=0></a>';
                        $hapus_d  = '<a class="pointer" onclick="Medication.delete_row_d(\''.$rsrd->fields['kode_trans'].'\', this, \'del\');"><img src="images/cancel_admission.gif" border=0></a>';
                        #$fungsi_d = $edit_d." &nbsp; ".$hapus_d;
                        $fungsi_d = $hapus_d;

                        if ( $rsrd->fields['is_done'] == 't' ) {
                            $fungsi_d = '';
                        } else {
                            $fungsi_d = $hapus_d;
                        }

                        if( ($paskon=="2") && ($paspul==true) )
                            $fungsi_d = "";

                        if ($rsrd->fields["is_confirmed"] == "t")
                          $is_confirm = "yes";
                        else
                          $is_confirm = "no";
                        
                        $tpl->assignDynamic('data',array(
                        'VNORES_D'  => '['.$rsrd->fields['no_resep'].']',
                        'VNO_D'     => $no,
                        'DATE_D'    => date('d-m-Y', strtotime(substr($rsrd->fields['tgl_resep'],0,10))),
                        'VUSER_D'   => $rsrd->fields['nama_user'], 
                        'VDOKTER_D' => $base->dbGetOne("select nama from list_dokter where pid='".$rsrd->fields['kode_dr']."'"),
                        'VFUNC_D'   => $fungsi_d,
                        'ROWID_D'          => $rsrd->fields['kode_trans'],
                        'VJNS_RESEP' => $rsrd->fields['jns_resep'],
                        #'LOCATIONEDIT_D'   => 'index.php?mod=patient_obat_daily_v2&cmd=resep_daily_v2&kode_gk='.$rsrd->fields['kode_gk'].'&id_resep='.$rsrd->fields['kode_trans'].'&pid='.$this->get_var('pid').'&regpid='.$regpid.'&from=medication&'.MYSID,
                        'LOCATIONEDIT_D'   => 'index.php?mod=patient_outpatient_resep_noheader&cmd=resep_daily&type_data=3&is_udd=t&kode_gk='.$rsrd->fields['kode_gk'].'&id_resep='.$rsrd->fields['kode_trans'].'&pid='.$this->get_var('pid').'&regpid='.$regpid.'&from=medication&'.MYSID,
                        'LOCATIONDEL_D'    => 'index.php?mod=patient_obat&cmd=hapus_resep_daily&transid='.$rsrd->fields['kode_trans'].'&pid='.$this->get_var('pid').'&regpid='.$regpid.'&from=medication&'.MYSID,
                        'LOCATIONDETAIL_D' => 'index.php?mod=patient_obat&cmd=detail_resep_daily&transid='.$rsrd->fields['kode_trans'].'&pid='.$this->get_var('pid').'&regpid='.$regpid.'&'.MYSID,
                        'ISCONFM_D'        => "yes",
                        ));
                    }
                    else
                    {
                      $tpl->assignDynamic('data',array(
                        'VNORES_D'  => '',
                        'DATE_F'    => '',
                        'VNO_D'     => '',
                        'DATE_D'    => '',
                        'VUSER_D'   => '', 
                        'VDOKTER_D' => '',
                        'VFUNC_D'   => '',
                      ));
                    }

                    $banyaknya = explode(".",$rsrd->fields['banyak']);

                    if( $banyaknya[1] > 0 )
                      $banyaknya[0] = $banyaknya[0].".".$banyaknya[1];

                    $ktrans_daily = $rsrd->fields['kode_trans'];
                    $kbrg_daily   = $rsrd->fields['kode_brg'];        
                    
                    $vtotalobat   = round($rsrd->fields['duration']*$banyaknya[0],0);
                    $vdiberi      = $rsrd->fields['diberi'];
                    $vsisa        = $vtotalobat - $vdiberi;
                    
                    $tanggal_f    = $base->dbGetOne("SELECT date('".$rsrd->fields['tgl_resep']."')+".@intval($rsrd->fields['duration'])."-1 ");

                    $tpl->assignDynamic('data',array(
                      'DATE_F'    => date('d-m-Y', strtotime($tanggal_f)),
                      'VNAMAITEM' => $rsrd->fields['nama_barang'],
                      'VHARI'     => $rsrd->fields['duration'],
                      'VDOSIS'    => $banyaknya[0]." ".$rsrd->fields['kode_satuan'],
                      'VTOTOBAT'  => $vtotalobat,
                      'VDIBERI'   => $vdiberi,
                      'VSIGNA'    => $rsrd->fields['signa'],
                      'VSISA'     => (($vsisa<1)||(strtolower($rsrd->fields['status'])=='stop'))? $vsisa : "<font color='#FF0000'>".$vsisa."</font>",
                      'VSTATUS'   => ($rsrd->fields['status']==2)? 'STOP' : '-',
                    ));

                    $noresep  = $rsrd->fields['no_resep'];
                    
                    $tpl->parseConcatDynamic('data');
                    $rsrd->moveNext();
                }
            }
            else
            {
              $tpl->assign(array(
                'data' => "<tr bgcolor=\"#DEE0E0\"><td align=\"center\" colspan=\"16\">".$base->getLang('Data Tidak ditemukan')."&nbsp;</td></tr>"
              ));
            }
	    # e: untuk resep non udd
	    
	    # s: untuk resep obat
            $sqlr = "SELECT count(td.*) as jml FROM transaksi_daily td,regpatient r WHERE td.noreg = r.regpid /* AND r.current_dept_nr = 18 */ AND td.noreg=$regpid AND td.type_data='2' ";
            $rsrr = $base->dbquery($sqlr);
            $jml = $rsrr->fields['jml'];
            if ( $jml > 0 )
            {
                $sqld_old = "select td.kode_trans, td.tgl_resep, td.no_resep, td.kode_dr, td.nama_user, f.*, COALESCE(x.diberi,0) as diberi,td.kode_gk
                            ,td.is_done, (CASE WHEN f.kode_brg_ganti = x.kode_brg THEN x.nama_barang ELSE NULL END) AS nama_barang_ganti, x.kode_brg AS kode_brg_exec
														, td.is_acknowledge, get_name(td.userid_acknowledge) AS user_acknowledge
                         from transaksi_daily td
                         INNER JOIN transaksi_daily_d f ON (td.kode_trans=f.kode_trans)
                         INNER JOIN regpatient r ON (td.noreg=r.regpid)
                         LEFT JOIN (SELECT t.kode_trans_daily, tr.kode_brg, tr.nama_barang, sum(tr.banyak) as diberi
                                    FROM transaksi t INNER JOIN transaksi_d tr ON (t.kode_trans=tr.kode_trans AND t.noreg=$regpid)
                                    GROUP BY t.kode_trans_daily, tr.kode_brg, tr.nama_barang
                                    ) x ON (x.kode_trans_daily=td.kode_trans AND x.kode_brg=COALESCE(f.kode_brg_ganti, f.kode_brg))
                         where td.noreg = r.regpid 
												 -- AND r.current_dept_nr = 18 
												 AND td.noreg=$regpid
                         AND td.kode_trans = f.kode_trans AND td.is_draft IS NOT TRUE
                         AND td.type_data='2'
                         ORDER BY td.tgl_resep DESC,  td.no_resep, td.kode_trans ASC";

								$sqld = "SELECT td.kode_trans, td.tgl_resep, td.no_resep, td.kode_dr, td.nama_user, f.*, COALESCE(SUM(tr.banyak),0) as diberi,td.kode_gk
                            ,td.is_done, (CASE WHEN f.kode_brg_ganti = tr.kode_brg THEN tr.nama_barang ELSE NULL END) AS nama_barang_ganti, tr.kode_brg AS kode_brg_exec
                            , td.is_acknowledge, get_name(td.userid_acknowledge) AS user_acknowledge, td.acknowledge_time
														, t.nama_user AS nama_user_exec, t.kode_trans AS kode_trans_exec, t.create_time AS create_time_exec
                         from transaksi_daily td
                         INNER JOIN transaksi_daily_d f ON (td.kode_trans=f.kode_trans)
                         INNER JOIN regpatient r ON (td.noreg=r.regpid)
                         LEFT JOIN transaksi t ON td.kode_trans = t.kode_trans_daily
                         LEFT JOIN transaksi_d tr ON t.kode_trans = tr.kode_trans AND tr.kode_brg=COALESCE(f.kode_brg_ganti, f.kode_brg)
                         where td.noreg = r.regpid 
	                         -- AND r.current_dept_nr = 18 
	                         AND td.noreg=$regpid
	                         AND td.kode_trans = f.kode_trans AND td.is_draft IS NOT TRUE
	                         AND td.type_data='2'
	                       GROUP BY td.kode_trans, f.kode_trans_d, tr.kode_brg, tr.nama_barang, t.kode_trans
                         ORDER BY td.tgl_resep DESC,  td.no_resep, td.kode_trans ASC";

                $rsrd = $base->dbquery($sqld);
                $no = 0;
                $noresep = "";
                while(!$rsrd->EOF)
                {

										$status = '';
										$timestamp_exec = '';
										if ($rsrd->fields['kode_trans_exec'] != '') {
											$timestamp_exec = date('d-m-Y H:i', strtotime($rsrd->fields['create_time_exec'])).'<br/>oleh '.$rsrd->fields['nama_user_exec'];
											if ($rsrd->fields['nama_barang_ganti'] != '') {
												$status = 'Diganti '.$rsrd->fields['nama_barang_ganti'];
											} else if ($rsrd->fields['kode_brg_exec'] == '') {
												$status = 'Dihapus';
											} else {
												$status = 'Selesai';
											}
										} else if ($rsrd->fields['is_acknowledge'] == 't') {
											$status = 'Acknowledged';
											$timestamp_exec = date('d-m-Y H:i', strtotime($rsrd->fields['acknowledge_time'])).'<br/>oleh '.$rsrd->fields['user_acknowledge'];
										}

                    if($noresep!=$rsrd->fields['no_resep'])
                    {
                        $no++;
                        $edit_d   = '<a class="pointer" onclick="Medication.edit_row_d(\''.$rsrd->fields['kode_trans'].'\', this, \'edit\');"><img src="images/icon/note.gif" border=0></a>';
                        $hapus_d  = '<a class="pointer" onclick="Medication.delete_row_d(\''.$rsrd->fields['kode_trans'].'\', this, \'del\');"><img src="images/cancel_admission.gif" border=0></a>';
                        #$fungsi_d = $edit_d." &nbsp; ".$hapus_d;
                        $fungsi_d = $hapus_d;

                        if ( $rsrd->fields['is_done'] == 't' ) {
                            $fungsi_d = '';
                        } else {
                            $fungsi_d = $hapus_d;
                        }

                        if( ($paskon=="2") && ($paspul==true) )
                            $fungsi_d = "";

                        if ($rsrd->fields["is_confirmed"] == "t")
                          $is_confirm = "yes";
                        else
                          $is_confirm = "no";

                        $tpl->assignDynamic('row_resep',array(
                        'VNORES_D'  => '['.$rsrd->fields['no_resep'].']',
                        'VNO_D'     => $no,
                        'DATE_D'    => date('d-m-Y', strtotime(substr($rsrd->fields['tgl_resep'],0,10))),
                        'VUSER_D'   => $rsrd->fields['nama_user'],
                        'VDOKTER_D' => $base->dbGetOne("select nama from list_dokter where pid='".$rsrd->fields['kode_dr']."'"),
                        'VFUNC_D'   => $fungsi_d,
                        'ROWID_D'          => $rsrd->fields['kode_trans'],
                        #'LOCATIONEDIT_D'   => 'index.php?mod=patient_obat_daily_v2&cmd=resep_daily_v2&kode_gk='.$rsrd->fields['kode_gk'].'&id_resep='.$rsrd->fields['kode_trans'].'&pid='.$this->get_var('pid').'&regpid='.$regpid.'&from=medication&'.MYSID,
                        'LOCATIONEDIT_D'   => 'index.php?mod=patient_outpatient_resep_noheader&cmd=resep_daily&type_data=2&kode_gk='.$rsrd->fields['kode_gk'].'&id_resep='.$rsrd->fields['kode_trans'].'&pid='.$this->get_var('pid').'&regpid='.$regpid.'&from=medication&'.MYSID,
                        'LOCATIONDEL_D'    => 'index.php?mod=patient_obat&cmd=hapus_resep_daily&transid='.$rsrd->fields['kode_trans'].'&pid='.$this->get_var('pid').'&regpid='.$regpid.'&from=medication&'.MYSID,
                        'LOCATIONDETAIL_D' => 'index.php?mod=patient_obat&cmd=detail_resep_daily&transid='.$rsrd->fields['kode_trans'].'&pid='.$this->get_var('pid').'&regpid='.$regpid.'&'.MYSID,
                        'ISCONFM_D'        => "yes",
                        'VSTATUS_D'        => $status,
												'VTIMESTAMP_FARMASI' => $timestamp_exec,
                        ));
                    }
                    else
                    {
                      $tpl->assignDynamic('row_resep',array(
                        'VNORES_D'  => '',
                        'DATE_F'    => '',
                        'VNO_D'     => '',
                        'DATE_D'    => '',
                        'VUSER_D'   => '',
                        'VDOKTER_D' => '',
                        'VFUNC_D'   => '',
                        'VSTATUS_D' => '',
												'VTIMESTAMP_FARMASI' => '',
                      ));
                    }

                    $banyaknya = explode(".",$rsrd->fields['banyak']);

                    if( $banyaknya[1] > 0 )
                      $banyaknya[0] = $banyaknya[0].".".$banyaknya[1];

                    $ktrans_daily = $rsrd->fields['kode_trans'];
                    $kbrg_daily   = $rsrd->fields['kode_brg'];

                    $vtotalobat   = round($rsrd->fields['duration']*$banyaknya[0],0);
                    $vdiberi      = $rsrd->fields['diberi'];
                    $vsisa        = $vtotalobat - $vdiberi;

                    $tanggal_f    = $base->dbGetOne("SELECT date('".$rsrd->fields['tgl_resep']."')+".@intval($rsrd->fields['duration'])."-1 ");

                    $tpl->assignDynamic('row_resep',array(
                      'DATE_F'    => date('d-m-Y', strtotime($tanggal_f)),
                      'VNAMAITEM' => $rsrd->fields['nama_barang'],
                      'VHARI'     => $rsrd->fields['duration'],
                      'VDOSIS'    => $banyaknya[0]." ".$rsrd->fields['kode_satuan'],
                      'VTOTOBAT'  => $vtotalobat,
                      'VDIBERI'   => $vdiberi,
                      'VSIGNA'    => $rsrd->fields['signa'],
                      'VSISA'     => (($vsisa<1)||(strtolower($rsrd->fields['status'])=='stop'))? $vsisa : "<font color='#FF0000'>".$vsisa."</font>",
                      'VSTATUS'   => ($rsrd->fields['status']==2)? 'STOP' : '-',
											'VSTATUS_D' => $status,
                    ));

                    $noresep  = $rsrd->fields['no_resep'];

                    $tpl->parseConcatDynamic('row_resep');
                    $rsrd->moveNext();
                }
            }
            else
            {
              $tpl->assign(array(
                'row_resep' => "<tr bgcolor=\"#DEE0E0\"><td align=\"center\" colspan=\"16\">".$base->getLang('Data Tidak ditemukan')."&nbsp;</td></tr>"
              ));
            }
            # e: untuk resep obat

	    $inpatient = $base->dbGetOne("SELECT is_inpatient FROM regpatient WHERE regpid = $regpid");
	    $current_dept_nr = $base->dbGetOne("SELECT current_dept_nr FROM regpatient WHERE regpid = $regpid");
	    $is_igd = $base->dbGetOne("SELECT 't' FROM regpatient WHERE regpid = $regpid and current_dept_nr=18") ?: 'f';

            $tpl->assign(array(
                'RELPATH'           => $realpath,
                'PROFILE_HEADER'    => _getProfilePasientHeader ($base, $pid, $regnum, $jwt, $regpid),
                'NAV'               => _getNav($base, $pid, $regnum, $jwt, $regpid),
                'PID'               => $pid,
                'REGNUM'            => $regnum,
                'REGPID'            => $regpid,
                'RND'               => rand(100,100000),
                'MDL'               => $mdl,
                'BACK'              => $back,
								'disp_inp'          => $inpatient == 't' ? '' : 'hidden',
								'disp_igd'          => $is_igd == 't' ? '' : 'hidden',
								'disp_out'          => $inpatient != 't' ? '' : 'hidden',
								'disp_adm'          => ($_SESSION['userdata']->pid == 1) ? '' : 'hidden',
            ));

            # set javascript variable
            echo "<script>
                    var _PATH = '".$realpath."';
                    var _JWT = '".$jwt."';
                    var _PID = '".$pid."';
                    var _REGNUM = '".$regnum."';
                    var _REGPID = '".$regpid."';
                    var _CURRENT_DEPT_NR = ".$current_dept_nr.";
                    var _MDL = '".$mdl."';
                    var _ISBACK = '".$back."';
                    var _SID = '".MYSID."';
                    var _ISBILL = '".$is_bill."';
										var _IS_INPATIENT = '".$inpatient."';
										var _IS_IGD = '".$is_igd."';
                </script>";

            $tpl->echoParsedPage();
        }

        function sub_apiGetResultPatient ($base)
        {
            # untuk function api harus validasi token dulu
            # validate_token();

            $type = $this->get_var('type', 'Bill');

            switch ($type)
            {
                case 'Bill':
                    $this->_MedData($base, 'f');
                    break;

                case 'NotBill':
                    $this->_MedData($base, 't');
                    break;

                case 'HistoryMed':
                    $this->_HistoryMedData($base);
                    break;
                
                case 'GasMedis':
                    $this->_GasMedisData($base);
                    break;
                case 'Reuse':
                    $this->_ReuseData($base);
                    break;
                default:
                    $this->_MedData($base, 'f');
                    break;
            }
        }

        function _MedData (&$base, $not_billed = 'f') /*{{{*/
        {
            // validate_token();

            // if($this->S['userdata']->pid == 1) $base->db->debug = true;

            $pid = $this->get_var('pid');
            $regpid = $this->get_var('regpid');
            $regnum = $this->get_var('regnum');

	          $rs_gk = $base->dbQuery("SELECT setup_value FROM global_setup WHERE setup_group='apotek'");
            $kode_gk = '';
            while(!$rs_gk->EOF) {
                $kode_gk .= str_replace(';',',',$rs_gk->fields['setup_value']).',';
                $rs_gk->moveNext();
            }
            $kode_gk = rtrim($kode_gk,',');

            $kode_gk_gudang = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='gudang_gas_medis'");

            $sql_backup = "SELECT a.*, c.otoritas_d AS nm_ru, get_name(a.create_id) AS user,
                        get_doctor_name(a.kode_dr) AS nm_dok, get_department_name(b.current_dept_nr) AS nm_dept,
                        (SELECT SUM(e.jumlah) FROM transaksi_d e WHERE e.kode_trans = a.kode_trans) AS total_jumlah,
                        h.is_confirmed, b.pid, b.no_reg AS regnum, b.regpid
                    FROM transaksi a
                    LEFT JOIN ( 
                        SELECT 
                            kode_trans,
                            MAX(kode_reuse) AS kode_reuse
                        FROM transaksi_d
                        GROUP BY kode_trans
                    ) l ON a.kode_trans = l.kode_trans
                    LEFT JOIN (SELECT f.is_confirmed, g.kode_trans
                        FROM bill_patient_row f, transaksi_d g
                        WHERE f.bill_id = g.kode_trans_d
                            AND f.is_confirmed = 't'
                            AND f.bphid IN (16, 40)
                            LIMIT 1) h ON a.kode_trans = h.kode_trans, regpatient b, mst_otoritas_d c
                    WHERE c.kode_otoritas_d = a.kode_gk AND c.kode_otoritas = '2' AND c.is_apotek IN ('0', '1')
                        AND l.kode_reuse IS NULL
                        AND b.regpid = a.noreg AND a.not_billed = '$not_billed' AND b.regpid = ? AND kode_gk NOT IN ({$kode_gk}, {$kode_gk_gudang})
                    ORDER BY a.tgl_resep DESC";

	    $sql = "SELECT 
    a.kode_trans,
    a.tgl_resep,
    a.no_resep,
    a.not_billed,
    c.otoritas_d AS nm_ru,
    get_name(a.create_id) AS user,
    get_doctor_name(a.kode_dr) AS nm_dok,
    get_department_name(b.current_dept_nr) AS nm_dept,
    COALESCE(SUM(d.jumlah), 0) AS total_jumlah,
    -- h.is_confirmed,
    b.pid,
    b.no_reg AS regnum,
    b.regpid
FROM transaksi a
JOIN regpatient b 
    ON b.regpid = a.noreg
LEFT JOIN mst_otoritas_d c 
    ON c.kode_otoritas_d = a.kode_gk
    AND c.kode_otoritas = '2'
    AND c.is_apotek IN ('0','1')
LEFT JOIN transaksi_d d ON d.kode_trans = a.kode_trans
/* saya cek JOIN ke h ini tidak berpengaruh kemana mana, hanya memperlambat query saja [Statement Confidence: Tinggi] */
/* LEFT JOIN (
    SELECT 
        g.kode_trans,
        't' AS is_confirmed
    FROM bill_patient_row f
    JOIN transaksi_d g 
        ON f.bill_id = g.kode_trans_d
    WHERE f.is_confirmed = 't'
      AND f.bphid IN (16,40)
    GROUP BY g.kode_trans
) h 
    ON h.kode_trans = a.kode_trans */
WHERE 
    a.not_billed = '$not_billed'
    AND b.regpid = ?
    AND a.kode_gk NOT IN ({$kode_gk}, {$kode_gk_gudang})
GROUP BY 
    a.kode_trans, a.tgl_resep, a.no_resep, a.not_billed,
    c.otoritas_d, b.current_dept_nr, b.pid, b.no_reg, b.regpid
HAVING MAX(d.kode_reuse) IS NULL
ORDER BY a.tgl_resep DESC;
";
            // supaya ga terlalu besar return nya krn default adalah numeric (fields[0]='nama') dan assoc (fields['name_real'] = 'nama')
            $base->dbsetMode(ADODB_FETCH_ASSOC);

            $rs = $base->db->Execute($sql, array($regpid));

            $data = array();
            $no = 1;
            while (!$rs->EOF)
            {
                $data[] = array(
                    $rs->fields['kode_trans'].'|'.$rs->fields['pid'].'|'.$rs->fields['regnum'].'|'.$rs->fields['regpid'].'|Med',
                    '',
                    date('F d, Y',strtotime($rs->fields['tgl_resep'])),
                    $rs->fields['no_resep'],
                    $rs->fields['nm_dok'],
                    $rs->fields['nm_ru'],
                    $rs->fields['not_billed'],
                    $rs->fields['user'],
                    ''
                );

                $rs->MoveNext();
            }

            header('Content-Type: application/json');
            die(json_encode($data));
        } /*}}}*/

        function _ReuseData (&$base) /*{{{*/
        {
            // $base->db->debug = true;

            $pid = $this->get_var('pid');
            $regpid = $this->get_var('regpid');
            $regnum = $this->get_var('regnum');
            
            $sql = "SELECT a.*, c.otoritas_d AS nm_ru, get_name(a.user_order) AS user,
                        get_doctor_name(b.doctor_id) AS nm_dok, get_department_name(b.current_dept_nr) AS nm_dept,
                        b.pid, b.no_reg AS regnum, b.regpid
                    FROM reuse_order a
                    JOIN regpatient b ON a.regpid = b.regpid
                    JOIN mst_otoritas_d c ON a.kode_gk = c.kode_otoritas_d
                    WHERE b.regpid = ?
                    ORDER BY a.tgl_order DESC"; 

            // supaya ga terlalu besar return nya krn default adalah numeric (fields[0]='nama') dan assoc (fields['name_real'] = 'nama')
            $base->dbsetMode(ADODB_FETCH_ASSOC);

            $rs = $base->db->Execute($sql, array($regpid));

            $data = array();
            $no = 1;
            while (!$rs->EOF)
            {
                $data[] = array(
                    $rs->fields['kode_reuse'].'|'.$rs->fields['pid'].'|'.$rs->fields['regnum'].'|'.$rs->fields['regpid'].'|Med',
                    '',
                    date('F d, Y',strtotime($rs->fields['tgl_order'])),
                    $rs->fields['kode_reuse'],
                    $rs->fields['nama_barang'],
                    $rs->fields['jumlah'],
                    $rs->fields['user'],
                    $rs->fields['status'],
                    ''
                );

                $rs->MoveNext();
            }

            header('Content-Type: application/json');
            die(json_encode($data));
        } /*}}}*/

        function _GasMedisData (&$base, $not_billed = 'f') /*{{{*/
        {
            // validate_token();

            // $base->db->debug = true;
	
            $pid = $this->get_var('pid');
            $regpid = $this->get_var('regpid');
            $regnum = $this->get_var('regnum');

	          $kode_gk = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='gudang_gas_medis'");
            
           /* $sql = "SELECT a.*, c.otoritas_d AS nm_ru, get_name(a.create_id) AS user,
                        get_doctor_name(a.kode_dr) AS nm_dok, get_department_name(b.current_dept_nr) AS nm_dept,
                        (SELECT SUM(e.jumlah) FROM transaksi_d e WHERE e.kode_trans = a.kode_trans) AS total_jumlah,
                        h.is_confirmed, b.pid, b.no_reg AS regnum, b.regpid
                    FROM transaksi a
                    LEFT JOIN (SELECT f.is_confirmed, g.kode_trans
                        FROM bill_patient_row f, transaksi_d g
                        WHERE f.bill_id = g.kode_trans_d
                            AND f.is_confirmed = 't'
                            AND f.bphid IN (16, 40)
                            LIMIT 1) h ON a.kode_trans = h.kode_trans, regpatient b, mst_otoritas_d c
                    WHERE c.kode_otoritas_d = a.kode_gk AND c.kode_otoritas = '2' AND c.is_apotek IN ('0', '1')
                        AND b.regpid = a.noreg AND b.regpid = ? AND kode_gk IN ({$kode_gk})
			ORDER BY a.tgl_resep DESC"*/;
$sql = "SELECT 
  a.*, c.otoritas_d AS nm_ru, get_name(a.create_id) AS user,
  get_doctor_name(a.kode_dr) AS nm_dok, get_department_name(b.current_dept_nr) AS nm_dept,
  COALESCE(td.total_jumlah,0) AS total_jumlah, h.is_confirmed,
  b.pid, b.no_reg AS regnum, b.regpid
FROM transaksi a
JOIN regpatient b ON b.regpid = a.noreg
JOIN mst_otoritas_d c ON c.kode_otoritas_d = a.kode_gk
LEFT JOIN (
  SELECT e.kode_trans, SUM(e.jumlah) AS total_jumlah
  FROM transaksi_d e
  GROUP BY e.kode_trans
) td ON td.kode_trans = a.kode_trans
LEFT JOIN (
  SELECT DISTINCT ON (g.kode_trans) g.kode_trans, f.is_confirmed
  FROM bill_patient_row f
  JOIN transaksi_d g ON f.bill_id = g.kode_trans_d
  WHERE f.is_confirmed = 't'
    AND f.bphid IN (16,40)
) h ON h.kode_trans = a.kode_trans
WHERE c.kode_otoritas = '2'
  AND c.is_apotek IN ('0','1')
  AND b.regpid = ?
  AND a.kode_gk IN ({$kode_gk})
ORDER BY a.tgl_resep DESC;";


            // supaya ga terlalu besar return nya krn default adalah numeric (fields[0]='nama') dan assoc (fields['name_real'] = 'nama')
            $base->dbsetMode(ADODB_FETCH_ASSOC);

            $rs = $base->db->Execute($sql, array($regpid));

            $data = array();
            $no = 1;
            while (!$rs->EOF)
            {
                $data[] = array(
                    $rs->fields['kode_trans'].'|'.$rs->fields['pid'].'|'.$rs->fields['regnum'].'|'.$rs->fields['regpid'].'|Med',
                    '',
                    date('F d, Y',strtotime($rs->fields['tgl_resep'])),
                    $rs->fields['no_resep'],
                    $rs->fields['nm_dok'],
                    $rs->fields['nm_ru'],
                    $rs->fields['not_billed'],
                    $rs->fields['user'],
                    ''
                );

                $rs->MoveNext();
            }

            header('Content-Type: application/json');
            die(json_encode($data));
        } /*}}}*/

        function sub_apiGetDetail ($base)
        {
            // $base->db->debug = true;

            $idorder = $this->get_var('idorder');
            $idtab = $this->get_var('idtab');

            $sql = "SELECT b.kode_brg, b.nama_brg, a.banyak, a.jumlah, a.kode_satuan
                    FROM transaksi_d a, mst_barang b, mst_satuan c
                    WHERE b.kode_brg = a.kode_brg AND c.kode_satuan = a.kode_satuan AND a.kode_trans = ?
                    ORDER BY a.kode_trans_d";

            $base->dbsetMode(ADODB_FETCH_ASSOC);
            $rs = $base->db->Execute($sql, array($idorder));

            $data = array();
            $i = 0;
            while (!$rs->EOF)
            {
                $data[$i] = $rs->fields;
                $i++;

                $rs->MoveNext();
            }

            header('Content-Type: application/json');
            die(json_encode($data));
        }

        function sub_apiDelResep (&$base) /*{{{*/
        {
            # untuk function api harus validasi token dulu
            # validate_token();

            $type = $this->get_var('type');

            switch ($type)
            {
                case 'Bill':
                    $this->_MedDel($base);
                    break;
                case 'NotBill':
                    $this->_MedDel($base);
                    break;
                case 'Reuse':
                    $this->_ReuseDel($base);
                    break;
                case 'GasMedis':
                    $this->_MedDel($base);
                    break;
                default:
                    // empty return
                    break;
            }
        } /*}}}*/

        function _MedDel (&$base) /*{{{*/
        {
             #$base->db->debug = true; # DEBUG

            $type = $this->get_var('type');
            $pid = $this->get_var('pid');
            $regpid = $this->get_var('regpid');
            $regnum = $this->get_var('regnum');
            $idorder = $this->get_var('idorder');
            $notes = $this->get_var('val');
            $userid = $_SESSION['userdata']->pid;

            $jml_request = $base->dbGetOne("SELECT COUNT(c.rreid) as jml_request 
                                    FROM transaksi a
                                    INNER JOIN transaksi_d b ON a.kode_trans = b.kode_trans
                                    LEFT JOIN request_reuse c ON b.kode_trans_d = c.kode_trans_d
                                    WHERE a.kode_trans = $idorder");

            if($jml_request > 0){

                $data['msg']    = 'Barang sudah diajukan ke CSSD. Harap cancel pengajuan terlebih dahulu.';
                $data['status'] = 'failed';

                header('Content-Type: application/json');
                die(json_encode($data));                
            }

            $is_orderable = $this->is_orderable($base, $regpid);
            if ($is_orderable != 1)
                $data['status'] = 'billConfirm';
            else
            {

                // sebelum dianggap sukses, ada tahapan 1 lagi
                // s: pengecekan jika inputan nya dari radiologi yg ostomatis memotong stok item
                $sqlcekitem = "SELECT b.rshid FROM transaksi_d a, radiologi_stok_history b WHERE a.kode_trans_d=b.kode_trans_d AND a.kode_trans = ?";
                $rscekitem = $base->db->Execute($sqlcekitem, array($idorder));
                if(!$rscekitem->EOF) {
                    $data['status']     = 'AutoReduceItem';
                    $data['no_resep']   = $no_resep;
                } 
                else
                {
                // e: pengecekan jika inputan nya dari radiologi yg ostomatis memotong stok item

                    $sqc = "SELECT bpid
                            FROM bill_patient_row
                            WHERE regpid = ? AND bphid IN (16, 40) AND bpid NOTNULL
                                AND bill_id IN (SELECT x.kode_trans_d FROM transaksi_d x WHERE x.kode_trans = ?)";
                    $bpid = $base->db->GetOne($sqc, array($regpid, $idorder));

                    if ($bpid == '')
                    {
                        require_once($base->kcfg['basedir'] . 'templates/v5/modules/inventory/inventory_transaction/inventory_transaction.php');
                        $app = new inventory_transaction($base);
                        $ok = $app->delete_resep($base, $regpid, $idorder, $userid, 'boolean');

                        if (!$ok)
                        {
                            $data['msg']    = $app->errmsg;
                            $data['status'] = 'failed';
                        }
                        else {
                            $data['status'] = 'success';
                        }
                    }
                    else
                    {
                        $sqd = "SELECT a.no_resep FROM transaksi a WHERE a.kode_trans = ?";
                        $no_resep = $base->db->GetOne($sqd, array($idorder));

                        $data['status']     = 'billPayment';
                        $data['no_resep']   = $no_resep;
                    }

                }
            }

            header('Content-Type: application/json');
            die(json_encode($data));
        } /*}}}*/

        function _ReuseDel (&$base) /*{{{*/
        {
             //if($this->S['userdata']->pid == 1) $base->db->debug = true; # DEBUG

            $type = $this->get_var('type');
            $pid = $this->get_var('pid');
            $regpid = $this->get_var('regpid');
            $regnum = $this->get_var('regnum');
            $kode_reuse = $this->get_var('idorder');
            $notes = $this->get_var('val');
            $userid = $_SESSION['userdata']->pid;

            $jml_request = $base->dbGetOne("SELECT COUNT(c.rreid) as jml_request 
                                    FROM transaksi a
                                    INNER JOIN transaksi_d b ON a.kode_trans = b.kode_trans
                                    LEFT JOIN request_reuse c ON b.kode_trans_d = c.kode_trans_d
                                    WHERE b.kode_reuse = '$kode_reuse' AND a.noreg = $regpid");

            if($jml_request > 0){

                $data['msg']    = 'Barang sudah diajukan ke CSSD. Harap cancel pengajuan terlebih dahulu.';
                $data['status'] = 'requestedCssd';

                header('Content-Type: application/json');
                die(json_encode($data));                
            }

            $is_orderable = $this->is_orderable($base, $regpid);
            if ($is_orderable != 1)
                $data['status'] = 'billConfirm';
            else
            {
                $sqc = "SELECT bpid
                        FROM bill_patient_row
                        WHERE regpid = $regpid AND bphid IN (16, 40) AND bpid NOTNULL
                            AND bill_id IN (SELECT xd.kode_trans_d FROM transaksi x
                                           JOIN transaksi_d xd ON x.kode_trans = xd.kode_trans
                                           WHERE xd.kode_reuse = '$kode_reuse' AND noreg = $regpid)";
 
                $bpid = $base->dbGetOne($sqc);

                if ($bpid == '')
		{
		    $idorder = $base->dbGetOne("SELECT xd.kode_trans FROM transaksi x
                                           JOIN transaksi_d xd ON x.kode_trans = xd.kode_trans
                                           WHERE xd.kode_reuse = '$kode_reuse' AND noreg = $regpid");
                    require_once($base->kcfg['basedir'] . 'templates/v5/modules/inventory/inventory_transaction/inventory_transaction.php');
                    $app = new inventory_transaction($base);
                    $ok = $app->delete_resep($base, $regpid, $idorder, $userid, 'boolean', 'd', 't');

                    if (!$ok)
                    {
                        $data['msg']    = $app->errmsg;
                        $data['status'] = 'failed';
                    }
                    else {
                        $data['status'] = 'success';
                    }
                }
                else
                {
                    $sqd = "SELECT a.no_resep FROM transaksi a WHERE a.kode_trans = ?";
                    $no_resep = $base->db->GetOne($sqd, array($idorder));

                    $data['status']     = 'billPayment';
                    $data['no_resep']   = $no_resep;
                }                
            }

            header('Content-Type: application/json');
            die(json_encode($data));
        } /*}}}*/

				function _HistoryMedData($base) /*{{{*/
				{
					#$base->db->debug = true; # DEBUG

					$type = $this->get_var('type');
					$pid = $this->get_var('pid');
					$regpid = $this->get_var('regpid');
					$regnum = $this->get_var('regnum');
					$userid = $_SESSION['userdata']->pid;

					$sql = "SELECT b.tanggal, b.no_resep, d.nama_barang, d.signa, d.duration, ROUND(d.banyak) AS banyak, f.satuan,
							g.nama_brg AS nama_barang_ganti,
							get_name(b.kode_dr) AS nama_dokter, a.kode_trans_daily, a.kode_trans, (CASE
								WHEN b.type_data = '1' THEN 'Resep Harian Dokter'
								WHEN b.type_data = '2' THEN 'Resep Rawat Jalan'
								WHEN b.type_data = '3' THEN 'Resep Pulang Rawat Inap'
							END) AS type_data
						FROM transaksi a
						INNER JOIN transaksi_daily b ON a.kode_trans_daily = b.kode_trans 
						INNER JOIN regpatient c ON a.noreg = c.regpid
						LEFT JOIN transaksi_daily_d d ON b.kode_trans = d.kode_trans
						LEFT JOIN mst_satuan f ON d.kode_satuan = f.kode_satuan
            LEFT JOIN mst_barang g ON d.kode_brg_ganti = g.kode_brg
						WHERE a.kode_trans IN (SELECT x.kode_trans 
								FROM transaksi x 
								INNER JOIN transaksi_daily y ON x.kode_trans_daily = y.kode_trans 
								INNER JOIN regpatient z ON x.noreg = z.regpid 
								WHERE y.is_nurse IS NOT TRUE AND z.pid = ? AND z.regpid < ?
								ORDER BY x.kode_trans DESC LIMIT 10)
						ORDER BY a.kode_trans DESC";
					$base->db->SetFetchMode(ADODB_FETCH_ASSOC);
					$rs = $base->db->Execute($sql, array($pid, $regpid));
					$base->db->SetFetchMode(ADODB_FETCH_DEFAULT);

					$data = array();
					$no = 0;
					while (!$rs->EOF)
					{
						$is_hide_exc = $rs->fields['kode_trans'] == $last_trans;
						if (!$is_hide_exc) {
							$no++;
						}
						$data[] = array(
							date('d F Y', strtotime($rs->fields['tanggal'])),
							$rs->fields['no_resep'],
							$rs->fields['nama_dokter'],
							$rs->fields['type_data'],
							$is_hide_exc ? '' : $no,
							$is_hide_exc ? '' : date('d F Y', strtotime($rs->fields['tanggal'])),
							$is_hide_exc ? '' : $rs->fields['no_resep'],
							$is_hide_exc ? '' : $rs->fields['nama_dokter'],
							$is_hide_exc ? '' : $rs->fields['type_data'],
							$rs->fields['nama_barang'],
							$rs->fields['signa'],
							$rs->fields['duration'],
							$rs->fields['banyak'],
							$rs->fields['satuan'],
							$rs->fields['nama_barang_ganti'],
						);
						$last_trans = $rs->fields['kode_trans'];
						$rs->moveNext();
					}

					header('Content-Type: application/json');
					die(json_encode($data));
				} /*}}}*/
    }

    auto_exec(__FILE__);
?>
