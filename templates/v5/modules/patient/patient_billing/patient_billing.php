<?php

    # load class patient
    require_once('../patient.php');

    class patient_billing extends patient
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
        //     if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

            $tpl = $base->_get_tpl('modules/patient/patient_billing/patient_billing.html');

            $pid = $this->get_var('pid');
            $regnum = $this->get_var('regnum');
            $regpid = $this->get_var('regpid');
            $mdl = $this->get_var('mdl','ICD10');
            $back = $this->get_var('back', '');
            $hide_harga = $this->get_var('hide_harga', 'f');
            $is_hide_harga = $hide_harga == 't';

            $jwt = create_token();

            $realpath = $base->kcfg['relpath'] . 'templates/' . $_SESSION['template'];

            $sql_reg = "SELECT ifirm_id, is_discharged, is_inpatient FROM regpatient WHERE regpid = ".$regpid;
            $rs_reg = $base->dbQuery($sql_reg);

            $ifirm_id = $rs_reg->fields['ifirm_id'];
            $is_discharged = $rs_reg->fields['is_discharged'];
            $is_inpatient = $rs_reg->fields['is_inpatient'];
            // $cek_pulang = $rs_reg->fields['is_discharged'];

            $is_bill = _getIsBill($base, $regpid);
            $is_askes = $this->check_firm_is_askes($base, $ifirm_id);
            $fgid = $this->get_patient_fgid($base, $regpid);

            // $ifirm_bpjs = $base->dbGetone("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs'");
            $ifirm_bpjs = $base->dbGetone("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs_new'");

            $ipnodejs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ip_nodejs'");

            $sql_kelas_inacbg = "SELECT b.class_name, b.hcid
                                FROM mst_grouping_bpjs_kelas a, hotel_class b
                                WHERE b.hcid = a.hcid
                                ORDER BY b.urutan";
            $rs_kelas_inacbg = $base->dbQuery($sql_kelas_inacbg);
            $cmb_kelas_inacbg = $rs_kelas_inacbg->GetMenu2('hcid_grouping', $hcid_grouping, false, false, 0, 'class="input-sm" id="hcid-grouping"');

            $tpl->assign(array(
                'ipnodejs'          => $ipnodejs,
                'RELPATH'           => $realpath,
                'NAV'               => _getNav($base, $pid, $regnum, $jwt, $regpid),
                'PROFILE_HEADER'    => _getProfilePasientHeader ($base, $pid, $regnum, $jwt, $regpid),                
                'BACK'              => $back,
                'VREGPID'           => $regpid,
                'VPID'              => $pid,
                'randomId'          => uniqid('', true),
                'VUSER'             => $base->dbGetone("SELECT name_real FROM person WHERE pid = ".$_SESSION['userdata']->pid),
                'VTGL'              => date('d-m-Y'),
                //'HIDE_BPJS'         => in_array($ifirm_id, explode(",", $ifirm_bpjs)) ? '' : 'none',
                'HIDE_BPJS'         => @intval($ifirm_id) > 0  ? '' : 'none', // FITUR MONITORING BIAYA BERLAKU UNTUK SELURUH PASIEN PENJAMIN

                'read_inap_inacbg'  => in_array($ifirm_id, explode(",", $ifirm_bpjs)) && $is_inpatient == 't' ? 'readonly=""' : '',
                'hide_inap_inacbg'  => in_array($ifirm_id, explode(",", $ifirm_bpjs)) && $is_inpatient == 't' ? '' : 'hidden',
                'cmb_kelas_inacbg'  => $cmb_kelas_inacbg,
                'TXTINACBG'         => in_array($ifirm_id, explode(",", $ifirm_bpjs)) ? 'Perkiraan INACBG' : 'Perkiraan Biaya',
								'SHOW_HARGA'				=> $is_hide_harga ? 'hidden' : '',
								'HIDE_PERAWAT'			=> $is_hide_harga ? 'display: none;' : '',
								'HIDE_HARGA'				=> $is_hide_harga ? '' : 'hidden',
								'VHIDE_HARGA'				=> $hide_harga,
            ));

            $tpl->defineDynamicBlock('row');
            $tpl->defineDynamicBlock('monitoring');

            $sqlmon = "SELECT a.notes, a.create_time, get_name(a.create_id) AS input, a.tagihan_sementara, a.inacbg, a.updated_billing_total
													, b.class_name
                        FROM monitoring_biaya a
												LEFT JOIN hotel_class b ON a.hcid = b.hcid
                        WHERE regpid = $regpid
                        ORDER BY create_time DESC";
            $mon = $base->dbQuery($sqlmon);

            if ($mon->EOF)
                $tpl->assign('monitoring', '<tr><td colspan="8"><center><i>~ MONITORING BIAYA BELUM DIINPUT ~</i></center</td></tr>');
            else
            {
                $i = 1;
                while (!$mon->EOF)
                {
                    $percentage = (($mon->fields['tagihan_sementara']) / ($mon->fields['inacbg'])) * 100;

                    if ($percentage >= 0 && $percentage <= 25)
                    {
                        $status_color = 'green';
                        $status_text = 'Normal';
                    }
                    elseif ($percentage > 25 && $percentage <= 50)
                    {
                        $status_color = '#ffe01a; color: black;';
                        $status_text = 'Hati-Hati';
                    }
                    elseif ($percentage > 50 && $percentage <= 74)
                    {
                        $status_color = '#ffe01a; color: black;';
                        $status_text = 'Risiko Sedang Over Plafon';
                    }
                    elseif ($percentage > 75 && $percentage <= 100)
                    {
                        $status_color = '#a90329; color: white;';
                        $status_text = 'Pro Rujuk';
                    }
                    elseif ($percentage > 100)
                    {
                        $status_color = '#a90329; color: white;';
                        $status_text = 'Over Plafon';
                    }

                    if ($i == 1)
                    {
                        $total_inacbg = $mon->fields['inacbg'];
                        $total_percentage = (($mon->fields['updated_billing_total']) / ($mon->fields['inacbg'])) * 100;
                        $total_billing = $mon->fields['updated_billing_total'];
                    }

                    $selisih = $mon->fields['inacbg'] - $mon->fields['tagihan_sementara'];

                    $tpl->assignDynamic('monitoring', array(
                        'VNO'           => $i,
                        'VTGL'          => date('d-m-Y H:i:s', strtotime($mon->fields['create_time'])),
                        'VINPUT'        => $mon->fields['input'],
                        'VKELAS'        => $mon->fields['class_name'],
                        'VTS'           => number_format($mon->fields['tagihan_sementara'], 0, ",", "."),
                        'VINA'          => number_format($mon->fields['inacbg'], 0, ",", "."),
                        'VNOTE'         => $mon->fields['notes'],
                        'COLOR'         => $i == 1 ? '#b8d8e5' : '',
                        'VSELISIH'      => number_format($selisih, 0, ",", "."),
                        'VSTATUS'       => $status_text,
                        'VSTATUS_COLOR' => $status_color,
                        'VPERCENTAGE'   => number_format($percentage, 2),
                    ));

                    $i++;

                    $mon->MoveNext();
                    $tpl->parseConcatDynamic('monitoring');
                }
            }

            // $cek_bill = $base->dbGetOne("SELECT count(bpid) FROM bill_patient WHERE regpid = ".$regpid);
            if ($cek_pulang == 't' || $cek_bill > 0)
            {
                $tpl->assign('notif', '<div class="alert alert-warning"><strong><i class="fa fa-warning"></i>&nbsp;&nbsp;Pemberitahuan : </strong> Status kunjungan pasien untuk Registrasi ini sudah tutup, Silahkan hubungi bagian kasir/keuangan untuk melihat detail rincian biaya perawatan.</div>');
                $tpl->assign('disp', 'none');
            }
            else
            {
                $tpl->assign('notif', '');
                $tpl->assign('disp', '');
            }

            $sql = "SELECT * 
                    FROM (
                            SELECT a.potongan, a.discount, a.bprid,a.regpid,a.bpid,a.bphid,a.bill_id,a.coaid
                                ,a.amount
                                ,a.numcount,a.discount,a.title
                                ,a.description,a.doctor_id,a.is_billed,a.modify_id,a.modify_time,a.create_id,a.create_time
                                ,a.input_date,a.gmtid,a.real_amount,a.ifirm_id,a.jkid,a.is_paid,a.bill_type,a.potongan,a.bphid_type,a.is_acc_done
                                ,b.hdrname,b.no_urut, c.share_visite 
                                ,(select f.is_malam from regpatient f where f.regpid=a.regpid) as is_malam
                                , e.doctor_share, e.doctor_share_m, e.ptiid, a.paket_id, d.is_tub,
                                a.is_confirmed, a.confirm_date 
                                ,a.confirm_pid, a.skb_amount, a.is_paket,a.ppid,a.hcid
                            FROM bill_patient_row a
                                  LEFT JOIN emp c ON (a.doctor_id=c.pid)
                                  LEFT JOIN patient_tindakan d ON (a.bill_id=d.ptid AND a.bphid=3)
                                  LEFT JOIN poly_tdk_list e ON (d.ptiid=e.ptiid)
                                              --LEFT JOIN web_users f ON (a.confirm_pid=f.pid)
                                  ,bill_patient_header b
                            WHERE (CASE WHEN a.bphid_assign IS NOT NULL THEN a.bphid_assign ELSE a.bphid END)=b.bphid AND (a.bpid IS NULL OR a.is_billed='f') AND (a.title <> 'asisten' OR a.title IS NULL) 
                                      --AND a.bphid<>11 
                                  AND a.regpid='$regpid'
                                  AND a.parent_bprid IS NULL
                                  
                          UNION ALL
                            SELECT NULL as potongan, NULL as discount, NULL as bprid,a.regpid,NULL as bpid,a.bphid,NULL as bill_id,
                                    NULL as coaid,SUM(a.amount) AS amount,a.numcount,NULL as discount,
                                    a.title,'Jasa Tim Operasi' as description,
                                    NULL as doctor_id,'f' as is_billed,NULL as modify_id,NULL as modify_time,
                                    NULL as create_id,NULL as create_time,
                                    NULL as input_date,NULL as gmtid,NULL as real_amount,NULL as ifirm_id,NULL as jkid,
                                    NULL as is_paid,NULL as bill_type,NULL as potongan,NULL AS bphid_type,NULL AS is_acc_done,b.hdrname,b.no_urut, c.share_visite, 
                                    NULL as is_malam, NULL as doctor_share, NULL as doctor_share_m, NULL as ptiid, 
                                    NULL as paket_id ,
                                    NULL as is_tub, NULL as is_confirmed, NULL as confirm_date
                                    ,NULL as confirm_pid 
                                    , a.skb_amount, a.is_paket,a.ppid,null as hcid
                            FROM bill_patient_row a
                                  LEFT JOIN emp c ON (a.doctor_id=c.pid)
                                  ,bill_patient_header b 
                            WHERE a.bphid=b.bphid AND (a.bpid IS NULL OR a.is_billed='f') 
                                  AND a.regpid='$regpid' AND title='asisten' 
                                  AND a.parent_bprid IS NULL
                                  
                            GROUP BY title,a.bphid,a.numcount,a.regpid,b.hdrname,b.no_urut, c.share_visite , a.skb_amount, a.is_paket,a.ppid
                                   
                            ) a 
                  WHERE a.bphid<>39 {$sql_add} 
                  ORDER BY a.no_urut, a.input_date, a.skb_amount, a.is_paket,a.ppid";
          
            $rs = $base->dbQuery($sql);

            $no = 1;
            $total_harga = $total_diskon = $total_hargadiskon =  0;
            $total_harga_kamar = 0;
            $ada_bill_kamar = false;

            $tpl->assign(array(
                'VNO'   => '',
                'VHDRNAME'  => '',
                'VTINDAKAN' => '',
                'VDATE'     => '',
                'VJUM'      => '',
                'VHARGA'        => '',
                'VHARGA_ALL'=> '',
                'VDISKON'=> '',
                'VHARGA_DISKON'=> '',
            ));

            while(!$rs->EOF){
                $rs->fields['amount'] = $rs->fields['amount'] + $rs->fields['discount']+ $rs->fields['potongan'];

                if($curr_bphid != $rs->fields['bphid'])
                {
                  $curr_bphid = $rs->fields['bphid'];
                  $hdrname = '<tr class="green"><td colspan="7" height="20px" valign="bottom"><strong>'.$rs->fields['hdrname'].'</strong></td></tr>';
                }
                else
                  $hdrname = "";


                //kalo ditail paket harga yang dimunculkan 0
                $txt_paket = '';
                if($rs->fields['ppid']!= '')
                {
                    $txt_paket = "<font color='red'>[Masuk Paket]</font>";
                }

                if($rs->fields['is_tub']=='f') 
                      $foc = '&nbsp;<b><font color="black">[ Disc. '.$this->format_money2($base,$rs->fields['discount']).' ]</b></font><font color="red"><b> [FOC]</b></font>';
                else $foc = '';   

                $jum      = 0;
                $jum      = $rs->fields['numcount'];
                if($rs->fields['is_tub']=='f'){
                    //$harga_satuan   = ($rs->fields['amount'])/$rs->fields['numcount'];
                    $harga_satuan   = ($rs->fields['amount'])/$rs->fields['numcount'];// - $rs->fields['discount']; 
                    $amount         = $rs->fields['amount'];// - $rs->fields['discount'];
                }
                else{
                     $harga_satuan   = ($rs->fields['amount'])/$rs->fields['numcount'];
                    //$harga_satuan   = ($rs->fields['amount']+$rs->fields['discount'])/$rs->fields['numcount'] - $rs->fields['discount'];   
                    // $amount         = $rs->fields['amount']+$rs->fields['discount'];
                    $amount         = $rs->fields['amount'];// - $rs->fields['discount'];
                }

                //TOTAL
                $tot_harga  += $harga_satuan;
                $tot_amount += $amount;

                //TOTAL per header
                $htot_harga     += $harga_satuan;
                $htot_amount    += $amount;
                $tpl->assignDynamic('row',array(
                    'VNO'   => $no,
                    'VHDRNAME'  => $hdrname,
                    'VTINDAKAN' => $rs->fields['description'].$foc." ".$txt_paket,
                    'VDATE'     => date('d F Y H:i:s',strtotime($rs->fields['input_date'])),
                    'VJUM'      => round($jum,0),
                    'VHARGA'        => $this->format_money2($base,$harga_satuan),
                    'VHARGA_ALL'=> $this->format_money2($base,$amount),
                    'VDISKON'=> $this->format_money2($base,$rs->fields['discount']),
                    'VHARGA_DISKON'=> $this->format_money2($base,$amount-$rs->fields['discount']),
										'SHOW_HARGA'		=> $is_hide_harga ? 'hidden' : '',
										'HIDE_PERAWAT'	=> $is_hide_harga ? 'display: none;' : '',
										'HIDE_HARGA'		=> $is_hide_harga ? '' : 'hidden',
                ));

                $total_harga += $amount;
                $total_diskon += $rs->fields['discount'];
                $total_hargadiskon += ($amount-$rs->fields['discount']);

                if ( $rs->fields['bphid'] == 7 ){
                    if ($rs->fields['hcid']) {
                        $ada_hcid[] = $rs->fields['hcid'];
                    }
                    $ada_bill_kamar = true;
                    $total_harga_kamar += $amount;
                }

                $tpl->parseConcatDynamic('row');
                $rs->movenext();
                $no++;
            }

            // --------------------BIAYA PENGINAPAN------------------------------
            $pot = 0;
            $inp = $base->dbGetOne("SELECT is_inpatient FROM regpatient WHERE regpid = $regpid");
            if($inp == 't'){
                $htot_pot       = 0;
                $htot_bayar     = 0;
                $htot_amount    = 0;
                  
                $discharge_date = $base->dbGetOne("SELECT discharge_date FROM regpatient WHERE regpid = ".$regpid);
                if (!$discharge_date)
                    $discharge_date = 'NOW()';          
  
                $sql = "SELECT  menghitung_hari(COALESCE(b.start_booked,a.reg_date)::timestamp,NOW()::timestamp) AS hari,
                                c.hcid, b.start_booked
                        FROM regpatient a, vhotel_bed b, hotel_class c 
                        WHERE a.current_bed_nr = b.hbid AND 
                              b.hcid = c.hcid AND 
                              a.regpid = ".$regpid;         
                //echo '<pre>'.$sql.'</pre>';
                $rs = $base->dbquery($sql);

                if($rs->fields['start_booked']=='') 
                {
                    $sql_alternatif = "select reg_date, menghitung_hari(reg_date::timestamp,'".$discharge_date."'::timestamp) AS hari
                                        from regpatient where regpid='$regpid'";
                    $rs_alternatif = $base->dbquery($sql_alternatif);
                    $rs->fields['hari'] = $rs_alternatif->fields['hari'];
                    $rs->fields['start_booked'] = $rs_alternatif->fields['reg_date'];
                }

                $hari = @floatval($rs->fields['hari']);
                $hcid = @floatval($rs->fields['hcid']);
                $hcid     = $base->dbgetone("SELECT get_effective_hcid(".$hcid.", ".$regpid.")");
                $tgll = date('d M Y');
                $periode_date = $this->_get_tanggal_periode_tarif($base,$regpid,'now()');
                    
                $jamreg = $base->dbGetOne("select to_char('".$rs->fields['start_booked']."'::TIMESTAMP,'HH24:MI:SS')");
                $jamnow = $base->dbGetOne("select to_char(now(),'HH24:MI:SS')");

                $nhari = $hari - 1;
                $tgl_end = date('Y-m-d',strtotime($rs->fields['start_booked'] . "+$nhari days"));
                $cek_bprid = $base->dbGetOne("SELECT COUNT(bprid) AS jml 
                            FROM bill_patient_row
                            WHERE bphid = 7 AND DATE(input_date) BETWEEN '".$rs->fields['start_booked']."' AND '".$tgl_end."' AND regpid = ".$regpid);
                $hari = $hari - $cek_bprid;
                if ($hari < 1) $hari = 1;

                if (is_array($ada_hcid)){
                    if (!in_array($hcid, $ada_hcid)){
                        if (!$rs->EOF){
                            //cek configs_rs apakah rumah sakit ini pakai bayi ikut kelas ibu ata tidak
                            $use_mom_class = $base->dbgetone("SELECT data FROM configs_rs WHERE confname = 'baby_use_mom_class'");
                            //cek ibu atau bayi
                            $cek_child_regpid = $base->dbgetone("SELECT child_regpid FROM mom_child WHERE child_regpid = {$regpid}");
                            // jika bayi ikut tarif kamar ibu
                            
                            //if($use_mom_class == 't')
                            if(($use_mom_class == 't') && ($cek_child_regpid == $regpid)){

                                // cek tipe tarif kamar bayi, (jika tidak ada ke tipe 1)
                                $baby_price_type = $base->dbgetone("SELECT data FROM configs_rs WHERE confname = 'baby_room_price_type'");
                                        
                                if($baby_price_type == '1' || $baby_price_type == '')  // tarif kamar pada kelas bayi
                                {
                                    // ambil tarif kamar bayi pada kelas ibu
                                    $effective_hcid = $base->dbgetone("SELECT get_effective_hcid(".$hcid.", ".$regpid.")");
                                    
                                    $rs_effective_hcid = $base->dbquery("SELECT tarif as tarif_real,
                                                          tarif_service as tarif_service_real,
                                                          tarif_drjaga as tarif_drjaga_real,
                                                          skb as skb_real
                                                      FROM hotel_tarif
                                                      WHERE hcid = ".$effective_hcid." AND fgid = ".$fgid." AND 
                                                          periode_start <= '".$periode_date."' AND is_active = 't' AND tarif > 0
                                                      ORDER BY periode_start DESC
                                                      LIMIT 1");
                                                      
                                    $harga_kamar  = $rs_effective_hcid->fields['tarif_real'];
                                    $pot      = $rs_effective_hcid->fields['skb_real'];
                                    $harga_drjaga   = $rs_effective_hcid->fields['tarif_drjaga_real'];
                                    $harga_paramedik = $rs_effective_hcid->fields['tarif_service_real'];
                                }
                                elseif($baby_price_type == '2')  // tarif kamar persentase tarif kamar ibu
                                {
                                    // ambil tarif kamar ibu
                                    $effective_hcid = $base->dbgetone("SELECT get_effective_hcid(".$hcid.", ".$regpid.")");
                                    
                                    $rs_effective_hcid = $base->dbquery("SELECT tarif as tarif_real,
                                                          tarif_service as tarif_service_real,
                                                          tarif_drjaga as tarif_drjaga_real,
                                                          skb as skb_real
                                                      FROM hotel_tarif
                                                      WHERE hcid = ".$effective_hcid." AND fgid = ".$fgid." AND 
                                                          periode_start <= '".$periode_date."' AND is_active = 't' AND tarif > 0
                                                      ORDER BY periode_start DESC
                                                      LIMIT 1");
                                    // persentasenya                
                                    $use_room_price_mom_class = $base->dbgetone("SELECT data FROM configs_rs WHERE confname = 'baby_room_price_use_mom_class'");
                                    
                                    if($use_room_price_mom_class == '' || $use_room_price_mom_class > 100)
                                      $use_room_price_mom_class = 100;
                                      
                                    $harga_kamar  = $rs_effective_hcid->fields['tarif_real'] * ($use_room_price_mom_class/100);
                                    $pot      = $rs_effective_hcid->fields['skb_real'] * ($use_room_price_mom_class/100);
                                    $harga_drjaga   = $rs_effective_hcid->fields['tarif_drjaga_real'] * ($use_room_price_mom_class/100);
                                    $harga_paramedik = $rs_effective_hcid->fields['tarif_service_real'] * ($use_room_price_mom_class/100);   
                                }
                                elseif($baby_price_type == '3')  // tarif kamar bari pada mastering kelas ibu
                                {
                                        // ambil tarif kamar bayi pada kelas ibu
                                        $effective_hcid = $base->dbgetone("SELECT get_effective_hcid(".$hcid.", ".$regpid.")");
                                        //echo 'xx'.$hcid.'::'.$regpid.'::'.$effective_hcid;
                                        $rs_effective_hcid = $base->dbquery("SELECT tarif_bayi,tarif, 
                                                              tarif_service as tarif_service_real,
                                                              tarif_drjaga as tarif_drjaga_real
                                                          FROM hotel_tarif
                                                          WHERE hcid = ".$effective_hcid." AND fgid = ".$fgid." AND 
                                                              periode_start <= '".$periode_date."' AND is_active = 't' AND tarif_bayi > 0
                                                          ORDER BY periode_start DESC
                                                          LIMIT 1");
                                        // kalau special class ambil dari taif utamanya aja
                                      if($base->dbgetone("SELECT special_class FROM hotel_class WHERE hcid = ".$rs->fields['hcid'])=='t')
                                        $harga_kamar  = $rs_effective_hcid->fields['tarif'];
                                      else
                                        $harga_kamar  = $rs_effective_hcid->fields['tarif_bayi'];
                              
                                        $pot      = 0;
                                        $harga_drjaga   = $rs_effective_hcid->fields['tarif_drjaga_real'];
                                        $harga_paramedik = $rs_effective_hcid->fields['tarif_service_real'];  
                                }           
                    
                                $namakamar = $base->dbgetone("SELECT class_name FROM hotel_class WHERE hcid = ".$hcid);
                            }else{
                                // untuk kondisi pasien titipan adalah kamar yang diminta
                                $effective_hcid = $base->dbgetone("SELECT get_effective_hcid(".$hcid.", ".$regpid.")");
                                //$effective_hcid = $hcid;
                                $rs_effective_hcid = $base->dbquery("SELECT tarif as tarif_real,
                                                                        tarif_service as tarif_service_real,
                                                                        tarif_drjaga as tarif_drjaga_real,
                                                                        skb as skb_real
                                                                    FROM hotel_tarif
                                                                    WHERE hcid = ".$effective_hcid." AND fgid = ".$fgid." AND 
                                                                        periode_start <= '".$periode_date."' AND is_active = 't' AND tarif > 0
                                                                    ORDER BY periode_start DESC
                                                                    LIMIT 1");
                                                
                                $harga_kamar    = $rs_effective_hcid->fields['tarif_real'];
                                $pot        = $rs_effective_hcid->fields['skb_real'];
                                $harga_drjaga     = $rs_effective_hcid->fields['tarif_drjaga_real'];
                                $harga_paramedik  = $rs_effective_hcid->fields['tarif_service_real']; 
                                $namakamar = $base->dbgetone("SELECT class_name FROM hotel_class WHERE hcid = ".$effective_hcid);
                            }

                            if($is_askes=='t')
                            {
                                $harga_kamar = $harga_kamar - $pot;
                            }

                            $harga_inap = @floatval($harga_kamar) * $hari;
                            $tot_drjaga = @floatval($harga_drjaga) * $hari;
                            $tot_paramedik = @floatval($harga_paramedik) * $hari;
                            $pot = @floatval($pot) * $hari;
                                            
                            $hdrname = '<tr class="green"><td colspan="10" height="20px" valign="bottom"><strong>'.$base->getLang('Biaya Kamar').'</strong></td></tr>';
                            // biaya kamar skr
                            $tot_bayar  += $harga_inap;
                            $tot_amount += $harga_inap + $pot;          
                            $tot_pot    += $pot;
                            $htot_bayar += $harga_inap;
                            $htot_amount += $harga_inap + $pot; 
                            $htot_pot       += $pot;
                        
                            if($harga_kamar==0) $cek_harga = ' <font color="red"><strong>['.$base->getLang('CEK TARIF KAMAR').']</strong></font>';
                        
                            $tpl->assignDynamic('row',array(
                                'VNO'       => $no,
                                'VHDRNAME'  => $hdrname,
                                'VBPRID'    => $rs->fields['bprid'],
                                'DISP'      => "display:none",
                                'VTOTHEADER'=> '',      
                                'VDATE'     => '',
                                'VTINDAKAN' => $base->getLang('Biaya Kamar ').$namakamar." ($hari)".$base->getLang(' s/d ').date('d M Y').(($harga_kamar<1) ? $cek_harga : ''),
                                'VJUM'      => $hari,   
                                'VHARGA'    => $this->format_money2($base,$harga_kamar),
                                'VHARGA_ALL'=> $this->format_money2($base,$harga_inap),
                                'DK'        => '-',
                                'RS'        => '-',
                                'VPOT'      => $this->format_money2($base,$pot),
                                'vpaket'    => '',
                                'VBAYAR'    => $this->format_money2($base,$harga_inap),
                                'VDISKON'=> $this->format_money2($base,$rs->fields['discount']),
                                'VHARGA_DISKON'=> $this->format_money2($base,$harga_inap-$rs->fields['discount']),
                                'VDISP_MP'  => $disp_mp,
                            ));

                            $total_harga += $harga_inap;
                            $total_diskon += $rs->fields['discount'];
                            $total_hargadiskon += ($harga_inap-$rs->fields['discount']);

                            $total_harga_kamar += $harga_inap;
                            
                            $tpl->parseConcatDynamic('row');
                            $no++;

                            // cek apakah configs_rs menggunakan tarif service
                            // $ceksvc = $base->dbgetone("SELECT data FROM configs_rs WHERE confname='hotel_use_doctor_cost'");
                
                            if($ceksvc=='t')
                            {
                                // biaya dokter ruangan/jaga
                                $tot_bayar  += $tot_drjaga;
                                $tot_amount += $tot_drjaga;
                                $htot_bayar += $tot_drjaga;
                                $htot_amount += $tot_drjaga;
                                                    
                                $tpl->assignDynamic('row',array(
                                    'VNO'       => $no,
                                    'VHDRNAME'  => '',
                                    'VTOTHEADER'=> '',      
                                    'VDATE'     => '',
                                    'VTINDAKAN' => $base->getLang('Biaya Dokter Ruangan')." {$rs->fields['class_name']} ($hari)".$base->getLang(' s/d ').date('d M Y'),
                                    'VJUM'      => $hari,   
                                    'VHARGA'    => $this->format_money2($base,$harga_drjaga),
                                    'VHARGA_ALL'=> $this->format_money2($base,$tot_drjaga),
                                    'VPOT'      => $this->format_money2($base,$pot),
                                    'vpaket'    => '',
                                    'VBAYAR'    => $this->format_money2($base,$tot_drjaga),
                                    'VDISKON'=> $this->format_money2($base,$rs->fields['discount']),
                                'VHARGA_DISKON'=> $this->format_money2($base,$tot_drjaga-$rs->fields['discount']),

                                    'VDISP_MP'  => $disp_mp,
                                ));

                                $total_harga += $tot_drjaga;
                                $total_diskon += $rs->fields['discount'];
                            $total_hargadiskon += ($tot_drjaga-$rs->fields['discount']);

                                $tpl->parseConcatDynamic('row');
                                $no++;
                            }

                            //cek apakah configs_rs menggunakan tarif dokter jaga
                            $cekdrjaga = $base->dbgetone("SELECT data FROM configs_rs WHERE confname='hotel_use_service_cost'");
                            if($cekdrjaga=='t'){
                                // biaya paramedik
                                $tot_bayar  += $tot_paramedik;
                                $tot_amount += $tot_paramedik;
                                $htot_bayar += $tot_paramedik;
                                $htot_amount += $tot_paramedik;
                                $tot_svc += $tot_paramedik;
                                // TOTAL dari penginapan
                                $tot_per_header = 
                                            '  <tr class="purple"> 
                                                <td height="20px" colspan="4" valign="bottom"><strong>&nbsp;</strong></td>
                                                <!-- td height="20px" valign="bottom" align="right"><strong>'.$this->format_money2($base,$htot_amount).'</strong></td -->
                                                <td height="20px" valign="bottom" align="right">&nbsp;</strong></td>
                                                <!--td height="20px" valign="bottom">&nbsp;</td>
                                                <td height="20px" valign="bottom">&nbsp;</td-->
                                                <td height="20px" valign="bottom" align="right" style="display : '.$disp_mp.'"><strong>'.$this->format_money2($base,0).'</strong></td>
                                                <td height="20px" valign="bottom">&nbsp;</td>
                                                <td height="20px" valign="bottom" align="right"><strong>'.$this->format_money2($base,$htot_bayar).'</strong></td>
                                                <!--
                                                <td height="20px" valign="bottom" style="display : '.$disp_mp.'">&nbsp;</td>
                                                -->
                                              </tr>';
                                $htot_pot       = 0;
                                $htot_bayar     = 0;
                                $htot_amount    = 0;


                                $tpl->assignDynamic('row',array(
                                    'VNO'       => $no,
                                    'VHDRNAME'  => '',
                                    'VTOTHEADER'=> $tot_per_header,     
                                    'VDATE'     => '',
                                    'VTINDAKAN' => $base->getLang('Biaya Paramedis')." {$rs->fields['class_name']} ($hari)".$base->getLang(' s/d ').date('d M Y'),
                                    'VJUM'      => $hari,   
                                    'VHARGA'    => $this->format_money2($base,$harga_paramedik),
                                    'VHARGA_ALL'=> $this->format_money2($base,$tot_paramedik),
                                    'DK'        => '-',
                                    'RS'        => '-',
                                    'VPOT'      => $this->format_money2($base,$pot),
                                    'vpaket'    => '',
                                    'VBAYAR'    => $this->format_money2($base,$tot_paramedik),
                                    'VDISKON'=> $this->format_money2($base,$rs->fields['discount']),
                                    'VHARGA_DISKON'=> $this->format_money2($base,$tot_paramedik-$rs->fields['discount']),
                                    'VDISP_MP'  => $disp_mp,
                                ));

                                $total_harga += $tot_paramedik;
                                $total_diskon += $rs->fields['discount'];
                                $total_hargadiskon += ($tot_paramedik-$rs->fields['discount']);

                                $tpl->parseConcatDynamic('row');
                                $no++;
                            }
                        }
                    }
                }else{
                    if (!$rs->EOF){               

                        // $base->db->debug = true;
            
                        //cek configs_rs apakah rumah sakit ini pakai bayi ikut kelas ibu ata tidak
                        $use_mom_class = $base->dbgetone("SELECT data FROM configs_rs WHERE confname = 'baby_use_mom_class'");
                        //cek ibu atau bayi
                        $cek_child_regpid = $base->dbgetone("SELECT child_regpid FROM mom_child WHERE child_regpid = {$regpid}");
                
                        // jika bayi ikut tarif kamar ibu
                
                        //if($use_mom_class == 't')
                        if(($use_mom_class == 't') && ($cek_child_regpid == $regpid)){
                            // cek tipe tarif kamar bayi, (jika tidak ada ke tipe 1)
                            $baby_price_type = $base->dbgetone("SELECT data FROM configs_rs WHERE confname = 'baby_room_price_type'");
                                        
                            if($baby_price_type == '1' || $baby_price_type == '')  // tarif kamar pada kelas bayi
                            {
                                // ambil tarif kamar bayi pada kelas ibu
                                $effective_hcid = $base->dbgetone("SELECT get_effective_hcid(".$hcid.", ".$regpid.")");                        
                                $rs_effective_hcid = $base->dbquery("SELECT tarif as tarif_real,
                                                      tarif_service as tarif_service_real,
                                                      tarif_drjaga as tarif_drjaga_real,
                                                      skb as skb_real
                                                  FROM hotel_tarif
                                                  WHERE hcid = ".$effective_hcid." AND fgid = ".$fgid." AND 
                                                      periode_start <= '".$periode_date."' AND is_active = 't' AND tarif > 0
                                                  ORDER BY periode_start DESC
                                                  LIMIT 1");
                                              
                                $harga_kamar  = $rs_effective_hcid->fields['tarif_real'];
                                $pot      = $rs_effective_hcid->fields['skb_real'];
                                $harga_drjaga   = $rs_effective_hcid->fields['tarif_drjaga_real'];
                                $harga_paramedik = $rs_effective_hcid->fields['tarif_service_real'];
                            }
                            elseif($baby_price_type == '2')  // tarif kamar persentase tarif kamar ibu
                            {
                                // ambil tarif kamar ibu
                                $effective_hcid = $base->dbgetone("SELECT get_effective_hcid(".$hcid.", ".$regpid.")");
                            
                                $rs_effective_hcid = $base->dbquery("SELECT tarif as tarif_real,
                                                      tarif_service as tarif_service_real,
                                                      tarif_drjaga as tarif_drjaga_real,
                                                      skb as skb_real
                                                  FROM hotel_tarif
                                                  WHERE hcid = ".$effective_hcid." AND fgid = ".$fgid." AND 
                                                      periode_start <= '".$periode_date."' AND is_active = 't' AND tarif > 0
                                                  ORDER BY periode_start DESC
                                                  LIMIT 1");
                                // persentasenya                
                                $use_room_price_mom_class = $base->dbgetone("SELECT data FROM configs_rs WHERE confname = 'baby_room_price_use_mom_class'");
                            
                                if($use_room_price_mom_class == '' || $use_room_price_mom_class > 100)
                                  $use_room_price_mom_class = 100;
                              
                                $harga_kamar  = $rs_effective_hcid->fields['tarif_real'] * ($use_room_price_mom_class/100);
                                $pot      = $rs_effective_hcid->fields['skb_real'] * ($use_room_price_mom_class/100);
                                $harga_drjaga   = $rs_effective_hcid->fields['tarif_drjaga_real'] * ($use_room_price_mom_class/100);
                                $harga_paramedik = $rs_effective_hcid->fields['tarif_service_real'] * ($use_room_price_mom_class/100);   
                            }
                            elseif($baby_price_type == '3')  // tarif kamar bari pada mastering kelas ibu
                            {
                                // ambil tarif kamar bayi pada kelas ibu
                                $effective_hcid = $base->dbgetone("SELECT get_effective_hcid(".$hcid.", ".$regpid.")");
                                //echo 'xx'.$hcid.'::'.$regpid.'::'.$effective_hcid;
                                $rs_effective_hcid = $base->dbquery("SELECT tarif_bayi,tarif, 
                                                      tarif_service as tarif_service_real,
                                                      tarif_drjaga as tarif_drjaga_real
                                                  FROM hotel_tarif
                                                  WHERE hcid = ".$effective_hcid." AND fgid = ".$fgid." AND 
                                                      periode_start <= '".$periode_date."' AND is_active = 't' AND tarif_bayi > 0
                                                  ORDER BY periode_start DESC
                                                  LIMIT 1");
                                // kalau special class ambil dari taif utamanya aja
                                if($base->dbgetone("SELECT special_class FROM hotel_class WHERE hcid = ".$rs->fields['hcid'])=='t')
                                    $harga_kamar  = $rs_effective_hcid->fields['tarif'];
                                else
                                    $harga_kamar  = $rs_effective_hcid->fields['tarif_bayi'];
                                    $pot      = 0;
                                    $harga_drjaga   = $rs_effective_hcid->fields['tarif_drjaga_real'];
                                    $harga_paramedik = $rs_effective_hcid->fields['tarif_service_real'];  
                            }           
                            $namakamar = $base->dbgetone("SELECT class_name FROM hotel_class WHERE hcid = ".$hcid);
                    
                        }
                        else  // kodisi normal 
                        {
                            // untuk kondisi pasien titipan adalah kamar yang diminta
                            $effective_hcid = $base->dbgetone("SELECT get_effective_hcid(".$hcid.", ".$regpid.")");
                            //$effective_hcid = $hcid;
                            $rs_effective_hcid = $base->dbquery("SELECT tarif as tarif_real,
                                                tarif_service as tarif_service_real,
                                                tarif_drjaga as tarif_drjaga_real,
                                                skb as skb_real
                                            FROM hotel_tarif
                                            WHERE hcid = ".$effective_hcid." AND fgid = ".$fgid." AND 
                                                periode_start <= '".$periode_date."' AND is_active = 't' AND tarif > 0
                                            ORDER BY periode_start DESC
                                            LIMIT 1");
                                            
                            $harga_kamar    = $rs_effective_hcid->fields['tarif_real'];
                            $pot        = $rs_effective_hcid->fields['skb_real'];
                            $harga_drjaga     = $rs_effective_hcid->fields['tarif_drjaga_real'];
                            $harga_paramedik  = $rs_effective_hcid->fields['tarif_service_real']; 
                            $namakamar = $base->dbgetone("SELECT class_name FROM hotel_class WHERE hcid = ".$effective_hcid);
                        }
                
                        if($is_askes=='t')
                        {
                            $harga_kamar = $harga_kamar - $pot;
                        }
                        
                        $harga_inap = @floatval($harga_kamar) * $hari;
                        $tot_drjaga = @floatval($harga_drjaga) * $hari;
                        $tot_paramedik = @floatval($harga_paramedik) * $hari;
                        $pot = @floatval($pot) * $hari;
                                
                        $hdrname = '<tr class="green"><td colspan="10" height="20px" valign="bottom"><strong>'.$base->getLang('Biaya Kamar').'</strong></td></tr>';
                        // biaya kamar skr
                        $tot_bayar  += $harga_inap;
                        $tot_amount += $harga_inap + $pot;          
                        $tot_pot    += $pot;
                        $htot_bayar += $harga_inap;
                        $htot_amount += $harga_inap + $pot; 
                        $htot_pot       += $pot;
                    
                        if($harga_kamar==0) $cek_harga = ' <font color="red"><strong>['.$base->getLang('CEK TARIF KAMAR').']</strong></font>';
                    
                        $tpl->assignDynamic('row',array(
                            'VNO'       => $no,
                            'VHDRNAME'  => $hdrname,
                            'VBPRID'    => $rs->fields['bprid'],
                            'DISP'      => "display:none",
                            'VTOTHEADER'=> '',      
                            'VDATE'     => '',
                            'VTINDAKAN' => $base->getLang('Biaya Kamar ').$namakamar." ($hari)".$base->getLang(' s/d ').date('d M Y').(($harga_kamar<1) ? $cek_harga : ''),
                            'VJUM'      => $hari,   
                            'VHARGA'    => $this->format_money2($base,$harga_kamar),
                            'VHARGA_ALL'=> $this->format_money2($base,$harga_inap),
                            'DK'        => '-',
                            'RS'        => '-',
                            'VPOT'      => $this->format_money2($base,$pot),
                            'vpaket'    => '',
                            'VBAYAR'    => $this->format_money2($base,$harga_inap),
                            'VDISKON'=> $this->format_money2($base,$rs->fields['discount']),
                            'VHARGA_DISKON'=> $this->format_money2($base,$harga_inap-$rs->fields['discount']),
                            'VDISP_MP'  => $disp_mp,
                        ));

                        $total_harga += $harga_inap;
                        $total_diskon += $rs->fields['discount'];
                        $total_hargadiskon += ($harga_inap-$rs->fields['discount']);

                        $total_harga_kamar += $harga_inap;
                        
                        $tpl->parseConcatDynamic('row');
                        $no++;
                
                        //cek apakah configs_rs menggunakan tarif service
                        // $ceksvc = $base->dbgetone("SELECT data FROM configs_rs WHERE confname='hotel_use_doctor_cost'");
                
                        if($ceksvc=='t')
                        {
                            // biaya dokter ruangan/jaga
                            $tot_bayar  += $tot_drjaga;
                            $tot_amount += $tot_drjaga;
                            $htot_bayar += $tot_drjaga;
                            $htot_amount += $tot_drjaga;
                                                
                            $tpl->assignDynamic('row',array(
                                'VNO'       => $no,
                                'VHDRNAME'  => '',
                                'VTOTHEADER'=> '',      
                                'VDATE'     => '',
                                'VTINDAKAN' => $base->getLang('Biaya Dokter Ruangan')." {$rs->fields['class_name']} ($hari)".$base->getLang(' s/d ').date('d M Y'),
                                'VJUM'      => $hari,   
                                'VHARGA'    => $this->format_money2($base,$harga_drjaga),
                                'VHARGA_ALL'=> $this->format_money2($base,$tot_drjaga),
                                'VPOT'      => $this->format_money2($base,$pot),
                                'vpaket'    => '',
                                'VBAYAR'    => $this->format_money2($base,$tot_drjaga),
                                'VDISKON'=> $this->format_money2($base,$rs->fields['discount']),
                                'VHARGA_DISKON'=> $this->format_money2($base,$tot_drjaga-$rs->fields['discount']),
                                'VDISP_MP'  => $disp_mp,
                            ));

                            $total_harga += $tot_drjaga;
                            $total_diskon += $rs->fields['discount'];
                            $total_hargadiskon += ($tot_drjaga-$rs->fields['discount']);

                            $tpl->parseConcatDynamic('row');
                            $no++;
                        }
                
                        //cek apakah configs_rs menggunakan tarif dokter jaga
                        $cekdrjaga = $base->dbgetone("SELECT data FROM configs_rs WHERE confname='hotel_use_service_cost'");
                
                        if($cekdrjaga=='t'){
                            // biaya paramedik
                            $tot_bayar  += $tot_paramedik;
                            $tot_amount += $tot_paramedik;
                            $htot_bayar += $tot_paramedik;
                            $htot_amount += $tot_paramedik;
                            $tot_svc += $tot_paramedik;
                            // TOTAL dari penginapan
                            $tot_per_header = 
                                        '  <tr class="purple"> 
                                            <td height="20px" colspan="4" valign="bottom"><strong>&nbsp;</strong></td>
                                            <!-- td height="20px" valign="bottom" align="right"><strong>'.$this->format_money2($base,$htot_amount).'</strong></td -->
                                            <td height="20px" valign="bottom" align="right">&nbsp;</strong></td>
                                            <!--td height="20px" valign="bottom">&nbsp;</td>
                                            <td height="20px" valign="bottom">&nbsp;</td-->
                                            <td height="20px" valign="bottom" align="right" style="display : '.$disp_mp.'"><strong>'.$this->format_money2($base,0).'</strong></td>
                                            <td height="20px" valign="bottom">&nbsp;</td>
                                            <td height="20px" valign="bottom" align="right"><strong>'.$this->format_money2($base,$htot_bayar).'</strong></td>
                                            <!--
                                            <td height="20px" valign="bottom" style="display : '.$disp_mp.'">&nbsp;</td>
                                            -->
                                          </tr>';
                            $htot_pot       = 0;
                            $htot_bayar     = 0;
                            $htot_amount    = 0;


                            $tpl->assignDynamic('row',array(
                                'VNO'       => $no,
                                'VHDRNAME'  => '',
                                'VTOTHEADER'=> $tot_per_header,     
                                'VDATE'     => '',
                                'VTINDAKAN' => $base->getLang('Biaya Paramedis')." {$rs->fields['class_name']} ($hari)".$base->getLang(' s/d ').date('d M Y'),
                                'VJUM'      => $hari,   
                                'VHARGA'    => $this->format_money2($base,$harga_paramedik),
                                'VHARGA_ALL'=> $this->format_money2($base,$tot_paramedik),
                                'DK'        => '-',
                                'RS'        => '-',
                                'VPOT'      => $this->format_money2($base,$pot),
                                'vpaket'    => '',
                                'VBAYAR'    => $this->format_money2($base,$tot_paramedik),
                                'VDISKON'=> $this->format_money2($base,$rs->fields['discount']),
                                'VHARGA_DISKON'=> $this->format_money2($base,$tot_paramedik-$rs->fields['discount']),
                                'VDISP_MP'  => $disp_mp,
                            ));

                            $total_harga += $tot_paramedik;
                            $total_diskon += $rs->fields['discount'];
                            $total_hargadiskon += ($tot_paramedik-$rs->fields['discount']);

                            $tpl->parseConcatDynamic('row');
                            $no++;
                        }
                    }
                }

                // echo "kamar : ".$total_harga_kamar;
                

                 # perhitungan adm jasa keperawatan ranap
                // echo $total_harga;
                $cek_jasa = $base->dbgetone("SELECT data FROM configs_rs WHERE confname = 'is_aktif_jasa_keperawatan'");
                if ($cek_jasa == 't') {
                    $general_s = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'perhitungan_biaya_adm'");
                    // $general_s = 'Persentasi';

                    switch($general_s)
                    {
                        case 'Persentasi' :
                            # start biaya adm ranap hanya ambil ke total header kamar - isal 14 feb 2019 (kebijakan rs wava husada)
                           /* if($total_harga_kamar > 0) {
                                $subtotal = $total_harga_kamar;
                            } else {
                                $subtotal = $base->dbGetOne("SELECT SUM(amount+potongan) FROM bill_patient_row WHERE regpid={$regpid} AND bphid = 7");
                            }*/
                            # end biaya adm ranap hanya ambil ke total header kamar - isal 14 feb 2019 (kebijakan rs wava husada)
                        // echo $total_harga;
                        $subtotal = $total_harga;
                
                        if($subtotal !=''){
                            if($ifirm_id!='')
                                $cek_ifirm_id = $base->dbgetone("SELECT ifirm_id
                                                                    FROM adm_jasa_perawat
                                                                    WHERE fgid={$fgid} AND
                                                                        ifirm_id = ".$ifirm_id." AND
                                                                        periode_start <= '".$periode_date."' AND is_active ='t' AND
                                                                        persentasi > 0
                                                                    ORDER BY periode_start DESC
                                                                    LIMIT 1");
                            else
                                $cek_ifirm_id = '';

                            // jika tidak ada ikut ke "ALL" (ifirm_id = NULL)
                            if($cek_ifirm_id=='')
                              $sql_ifirm = " (ifirm_id IS NULL OR ifirm_id = 0) AND ";
                            else
                              $sql_ifirm = " ifirm_id = ".$ifirm_id." AND ";

                            $value_adm_ranap = $base->dbGetOne("SELECT
                                                    CASE WHEN is_min='t' AND persentasi*{$subtotal}/100 < harga_min THEN harga_min
                                                        WHEN is_max='t' AND persentasi*{$subtotal}/100 > harga_max THEN harga_max
                                                        ELSE persentasi*{$subtotal}/100 END
                                                    FROM adm_jasa_perawat
                                                    WHERE fgid={$fgid} AND
                                                            periode_start <= '".$periode_date."' AND is_active ='t' AND
                                                            persentasi > 0
                                                    ORDER BY periode_start DESC
                                                    LIMIT 1");
                        }
                        break;
                        case 'Perkelas' :
                            $value_adm_ranap = $base->dbGetOne("SELECT tarif_adm
                                                      FROM adm_inap_tarif
                                                      WHERE fgid={$fgid} AND hcid={$hcid} AND
                                                            periode_start <= '".$periode_date."' AND is_active ='t' AND tarif_adm > 0
                                                      ORDER BY periode_start DESC
                                                      LIMIT 1");
                            break;
                        default:
                            $value_adm_ranap = 0;
                            break;
                    }

                    $tpl->assignDynamic('row',array(
                        'VNO'       => $no,
                        'VHDRNAME'  => '<tr class="green"><td colspan="9" height="20px" valign="bottom"><strong>'.$base->getLang('Biaya Jasa Keperawatan').'</strong></td></tr>',
                        'VTOTHEADER'=> '',
                        'VDATE'     => '',
                        'VTINDAKAN' => $base->getLang('Biaya Jasa Keperawatan'),
                        'VJUM'      => '',
                        'VHARGA'    => $this->format_money2($base,$value_adm_ranap),
                        'VHARGA_ALL'=> $this->format_money2($base,$value_adm_ranap),
                        'DK'        => '-',
                        'RS'        => '-',
                        'VPOT'      => '',
                        'vpaket'    => '',
                        'VBAYAR'    => $this->format_money2($base,$value_adm_ranap),
                        'VDISKON'=> $this->format_money2($base,$rs->fields['discount']),
                        'VHARGA_DISKON'=> $this->format_money2($base,$value_adm_ranap-$rs->fields['discount']),
                        'VDISP_MP'  => '',
                    ));

                    $total_harga += $value_adm_ranap;
                    $total_diskon += $rs->fields['discount'];
                    $total_hargadiskon += ($value_adm_ranap-$rs->fields['discount']);
                    $tpl->parseConcatDynamic('row');
                    $no++;    
                }
                


                # perhitungan admin ranap
                $general_s = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'perhitungan_biaya_adm'");
                
                switch($general_s)
                {
                    case 'Persentasi' :
                        # start biaya adm ranap hanya ambil ke total header kamar - isal 14 feb 2019 (kebijakan rs wava husada)
                        /* if($total_harga_kamar > 0) {
                            $subtotal = $total_harga_kamar;
                        } else {
                            $subtotal = $base->dbGetOne("SELECT SUM(amount+potongan) FROM bill_patient_row WHERE regpid={$regpid} AND bphid = 7");
                        }*/             
                        # end biaya adm ranap hanya ambil ke total header kamar - isal 14 feb 2019 (kebijakan rs wava husada)
                    $subtotal = $total_harga;
                    if($subtotal !=''){
                        $value_adm_ranap = $base->dbGetOne("SELECT 
                                            CASE WHEN is_min='t' AND persentasi*{$subtotal}/100 < harga_min THEN harga_min
                                                WHEN is_max='t' AND persentasi*{$subtotal}/100 > harga_max THEN harga_max
                                                ELSE persentasi*{$subtotal}/100 END
                                            FROM adm_firm_group_inap 
                                            WHERE fgid={$fgid} AND 
                                                    periode_start <= '".$periode_date."' AND is_active ='t' AND 
                                                    persentasi > 0 
                                            ORDER BY periode_start DESC 
                                            LIMIT 1");
                    }
                    break;
                    case 'Perkelas' :
                        $value_adm_ranap = $base->dbGetOne("SELECT tarif_adm 
                                                  FROM adm_inap_tarif 
                                                  WHERE fgid={$fgid} AND hcid={$hcid} AND 
                                                        periode_start <= '".$periode_date."' AND is_active ='t' AND tarif_adm > 0 
                                                  ORDER BY periode_start DESC 
                                                  LIMIT 1");                                          
                    break;
                    default: 
                        $value_adm_ranap = 0;
                    break;
                }

                $tpl->assignDynamic('row',array(
                    'VNO'       => $no,
                    'VHDRNAME'  => '<tr class="green"><td colspan="9" height="20px" valign="bottom"><strong>'.$base->getLang('Biaya Administrasi').'</strong></td></tr>',
                    'VTOTHEADER'=> '',     
                    'VDATE'     => '',
                    'VTINDAKAN' => $base->getLang('Biaya Administrasi'),
                    'VJUM'      => '',
                    'VHARGA'    => $this->format_money2($base,$value_adm_ranap),
                    'VHARGA_ALL'=> $this->format_money2($base,$value_adm_ranap),
                    'VDISKON'=> $this->format_money2($base,$rs->fields['discount']),
                    'VHARGA_DISKON'=> $this->format_money2($base,$value_adm_ranap-$rs->fields['discount']),
                    'DK'        => '-',
                    'RS'        => '-',
                    'VPOT'      => '',
                    'vpaket'    => '',
                    'VBAYAR'    => $this->format_money2($base,$value_adm_ranap),
                    'VDISP_MP'  => '',
                ));

                $total_harga += $value_adm_ranap;
                $total_diskon += $rs->fields['discount'];
                $total_hargadiskon += ($value_adm_ranap-$rs->fields['discount']);
                $tpl->parseConcatDynamic('row');
                $no++;

                // cek menggunakan materai atau tidak
                $cek_m = $base->dbgetone("SELECT data FROM configs_rs WHERE confname ='menggunakan_biaya_materai'");    
                //$is_ranap = $base->dbGetone("SELECT count(regpid) FROM regpatient where is_inpatient IS TRUE and regpid=".$regpid);
                if($cek_m == 't')
                {
                    // echo $total_harga."xxx";
                    //if($_SESSION['userdata']->pid==1) var_dump($tothrg);
                    $sql = "SELECT biaya 
                            FROM materai 
                            WHERE coalesce(biaya_min,0) <= ".$total_harga." AND coalesce(biaya_max,0) > ".$total_harga." AND 
                                  periode_start <= '".$periode_date."' AND is_active ='t'
                            ORDER BY periode_start DESC
                            LIMIT 1";       
                    $materai = $base->dbgetone($sql);
                    // $total_harga += $materai;

                    // echo $regpid;
                
                    // $tpl->assign(array(
                    //     'VDISCOUNTMAT'              => $disc_mat,
                    //     'RINAPMATERAI'          => ($is_excel == 1)? trim($materai) : $this->format_money2($base,$materai),
                    //     'BIAYA_MATERAI'         => $base->getLang('BIAYA MATERAI'),
                    // ));
                    $tpl->assignDynamic('row',array(
                        'VNO'       => $no,
                        'VHDRNAME'  => '<tr class="green"><td colspan="9" height="20px" valign="bottom"><strong>'.$base->getLang('Biaya Administrasi').'</strong></td></tr>',
                        'VTOTHEADER'=> '',
                        'VDATE'     => '',
                        'VTINDAKAN' => $base->getLang('Materai'),
                        'VJUM'      => '',
                        'VHARGA'    => $this->format_money2($base,$materai),
                        'VHARGA_ALL'=> $this->format_money2($base,$materai),
                        'DK'        => '-',
                        'RS'        => '-',
                        'VPOT'      => '',
                        'vpaket'    => '',
                        'VBAYAR'    => $this->format_money2($base,$materai),
                        'VDISP_MP'  => '',
                        'VDISKON'=> $this->format_money2($base,$rs->fields['discount']),
                        'VHARGA_DISKON'=> $this->format_money2($base,$materai-$rs->fields['discount']),
                    ));

                    $total_harga += $materai;
                    $total_diskon += $rs->fields['discount'];
                    $total_hargadiskon += ($materai-$rs->fields['discount']);
                    $tpl->parseConcatDynamic('row');
                    $no++;
                }
                else
                {
                    $tpl->defineDynamicBlock('row_materai');
                    $tpl->Assign('row_materai','');
                }   

            }

            # get total inacbg
            // $total_inacbg = $base->dbGetOne("SELECT SUM(inacbg) FROM monitor_biaya WHERE regpid = $regpid");
            //$total_inacbg = $base->dbGetOne("SELECT inacbg FROM monitor_biaya WHERE regpid = $regpid ORDER BY mbid desc");
            $dp = $base->dbGetOne("SELECT sum(deposit) FROM person WHERE pid = ".$pid);
            //$selisih_inacbg = $base->dbGetOne("SELECT selisih FROM monitor_biaya WHERE regpid = ".$regpid);
            $is_discharged = $base->dbGetone("SELECT is_discharged FROM regpatient WHERE regpid = '$regpid'");

            if($is_discharged != "t")
            {
                /* update data monitoring biaya */
                $base->dbQuery("UPDATE monitoring_biaya SET updated_billing_total = '$total_harga' WHERE regpid = '{$regpid}' AND mbid = (SELECT mbid FROM monitoring_biaya WHERE regpid = '{$regpid}' ORDER BY create_time DESC LIMIT 1)");
            }

            $totPercent = $total_inacbg == 0 ? 0 : ($total_harga / $total_inacbg);

            $tpl->assign(array(
                'VUANG_MUKA'    => $this->format_money2($base,$dp),
                'VTOTAL_HARGA'  => $this->format_money2($base,$total_harga),
                'VTOTAL_DISKON' => $this->format_money2($base,$total_diskon),
                'VTOTAL_HARGADISKON'  => $this->format_money2($base,$total_hargadiskon),
                #'VTOTAL_INACBG' => $this->format_money2($base,$total_inacbg),
                #'VTOT_INACBG' => $this->format_money2($base,$selisih_inacbg),
                'VTOTAL_RAW'    => $total_harga,
                'REGPID'        => $regpid,
                'VTOTAL_INACBG' => number_format($total_inacbg,0,",","."),
                'VTOTAL_PERCENT'=> number_format($totPercent * 100, 2),
                'VCURRENT_TOTAL'=> number_format($total_harga,0,",","."),
                'VTOTAL_DATA'   => $i,
                'TOTAL_MON_ROW' => $i
            ));

            echo "<script>
                    var _PATH = '".$base->kcfg['relpath'] . 'templates/' . $_SESSION['template']."';
                    var _JWT = '".$jwt."';
                    var _PID = '".$pid."';
                    var _REGPID = '".$regpid."';
                    var _REGNUM = '".$regnum."';
                </script>";

            $tpl->echoParsedPage();
        }

        function sub_apiGetGrouping ($base) /*{{{*/
        {
            // if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

            // validate_token();
            $param = strtolower($this->get_var('param'));
            $hcid = @intval($this->get_var('hcid'));

            $sql = "SELECT a.mgbid AS id, (a.kode_grouping || ' - ' || a.deskripsi) AS value
                        , a.kode_grouping, a.deskripsi
                        , COALESCE((SELECT tarif FROM mst_grouping_bpjs_d WHERE mgbid = a.mgbid AND hcid = $hcid), 0) AS tarif
                    FROM mst_grouping_bpjs a
                    WHERE a.is_aktif IS TRUE AND LOWER(a.kode_grouping || a.deskripsi) LIKE LOWER('%$param%')
                    ORDER BY a.mgbid";
            $rs = $base->db->Execute($sql);

            $data = array();
            while (!$rs->EOF)
            {
                $data[] = $rs->fields;

                $rs->MoveNext();
            }

            die(json_encode($data));
        } /*}}}*/

        function index_10feb2020 (&$base)
        {
            $tpl = $base->_get_tpl('modules/patient/patient_billing/patient_billing.html');

            $pid = $this->get_var('pid');
            $regnum = $this->get_var('regnum');
            $regpid = $this->get_var('regpid');
            $mdl = $this->get_var('mdl','ICD10');
            $back = $this->get_var('back', '');
            $jwt = create_token();
            $realpath = $base->kcfg['relpath'] . 'templates/' . $_SESSION['template'];

            $is_bill = _getIsBill($base,$regpid);

            $tpl->assign(array(
                'RELPATH'           => $realpath,
                'NAV'               => _getNav($base, $pid, $regnum, $jwt, $regpid),
                'PROFILE_HEADER'    => _getProfilePasientHeader ($base, $pid, $regnum, $jwt, $regpid),                
                'BACK'              => $back,
                'randomId'          => uniqid('',true),
            ));

            $tpl->defineDynamicBlock('row');

            $sql = "SELECT * 
                    FROM (
                            SELECT a.bprid,a.regpid,a.bpid,a.bphid,a.bill_id,a.coaid
                                ,a.amount
                                ,a.numcount,a.discount,a.title
                                ,a.description,a.doctor_id,a.is_billed,a.modify_id,a.modify_time,a.create_id,a.create_time
                                ,a.input_date,a.gmtid,a.real_amount,a.ifirm_id,a.jkid,a.is_paid,a.bill_type,a.potongan,a.bphid_type,a.is_acc_done
                                ,b.hdrname,b.no_urut, c.share_visite 
                                ,(select f.is_malam from regpatient f where f.regpid=a.regpid) as is_malam
                                , e.doctor_share, e.doctor_share_m, e.ptiid, a.paket_id, d.is_tub,
                                a.is_confirmed, a.confirm_date 
                                ,a.confirm_pid, a.skb_amount, a.is_paket,a.ppid
                            FROM bill_patient_row a
                                  LEFT JOIN emp c ON (a.doctor_id=c.pid)
                                  LEFT JOIN patient_tindakan d ON (a.bill_id=d.ptid AND a.bphid=3)
                                  LEFT JOIN poly_tdk_list e ON (d.ptiid=e.ptiid)
                                              --LEFT JOIN web_users f ON (a.confirm_pid=f.pid)
                                  ,bill_patient_header b
                            WHERE (CASE WHEN a.bphid_assign IS NOT NULL THEN a.bphid_assign ELSE a.bphid END)=b.bphid AND (a.bpid IS NULL OR a.is_billed='f') AND (a.title <> 'asisten' OR a.title IS NULL) 
                                      --AND a.bphid<>11 
                                  AND a.regpid='$regpid'
                                  AND a.parent_bprid IS NULL
                                  
                          UNION ALL
                            SELECT NULL as bprid,a.regpid,NULL as bpid,a.bphid,NULL as bill_id,
                                    NULL as coaid,SUM(a.amount) AS amount,a.numcount,NULL as discount,
                                    a.title,'Jasa Tim Operasi' as description,
                                    NULL as doctor_id,'f' as is_billed,NULL as modify_id,NULL as modify_time,
                                    NULL as create_id,NULL as create_time,
                                    NULL as input_date,NULL as gmtid,NULL as real_amount,NULL as ifirm_id,NULL as jkid,
                                    NULL as is_paid,NULL as bill_type,NULL as potongan,NULL AS bphid_type,NULL AS is_acc_done,b.hdrname,b.no_urut, c.share_visite, 
                                    NULL as is_malam, NULL as doctor_share, NULL as doctor_share_m, NULL as ptiid, 
                                    NULL as paket_id ,
                                    NULL as is_tub, NULL as is_confirmed, NULL as confirm_date
                                    ,NULL as confirm_pid 
                                    , a.skb_amount, a.is_paket,a.ppid
                            FROM bill_patient_row a
                                  LEFT JOIN emp c ON (a.doctor_id=c.pid)
                                  ,bill_patient_header b 
                            WHERE a.bphid=b.bphid AND (a.bpid IS NULL OR a.is_billed='f') 
                                  AND a.regpid='$regpid' AND title='asisten' 
                                  AND a.parent_bprid IS NULL
                                  
                            GROUP BY title,a.bphid,a.numcount,a.regpid,b.hdrname,b.no_urut, c.share_visite , a.skb_amount, a.is_paket,a.ppid
                                   
                            ) a 
                  WHERE a.bphid<>39 {$sql_add} 
                  ORDER BY a.no_urut, a.input_date, a.skb_amount, a.is_paket,a.ppid";
          
            $rs = $base->dbQuery($sql);
            #echo '<pre>'.$sql.'</pre>';

            if($rs->EOF)
            {
              $tpl->assign('row' , '<tr><td colspan="3">Data Tidak Ditemukan</td></tr>');
            }
            $no = 1;
            
            while(!$rs->EOF)
            {
                if($curr_bphid != $rs->fields['bphid'])
                {
                  $curr_bphid = $rs->fields['bphid'];
                  $hdrname = '<tr class="green"><td colspan="3" height="20px" valign="bottom"><strong>'.$rs->fields['hdrname'].'</strong></td></tr>';
                }
                else
                  $hdrname = "";


                //kalo ditail paket harga yang dimunculkan 0
                $txt_paket = '';
                if($rs->fields['ppid']!= '')
                {
                    $txt_paket = "<font color='red'>[Masuk Paket]</font>";
                }

                if($rs->fields['is_tub']=='f') 
                      $foc = '&nbsp;<font color="red"><b>[FOC]</b></font>';
                else $foc = '';   

                $jum            = 0;
                $jum            = $rs->fields['numcount'];
                $total_harga    = $rs->fields['numcount'] * $rs->fields['amount'];
                $tpl->assignDynamic('row',array(
                    'VNO'   => $no,
                    'VHDRNAME'  => $hdrname,
                    'VTINDAKAN' => $rs->fields['description'].$foc." ".$txt_paket,
                    'VDATE'     => date('d F Y H:i:s',strtotime($rs->fields['input_date'])),
                    'VJUM'      => round($jum,0),
                    'VHARGA'      => $this->format_money($base,$rs->fields['amount']),
                    'VTOT_HARGA'      => $this->format_money($base,$total_harga),
                ));
                $tpl->parseConcatDynamic('row');
                $rs->movenext();
                $no++;
            }
            $tpl->echoParsedPage();
        }

        function sub_save_monitoring ($base)
        {
            $record = array();
            $record['create_id']                = $_SESSION['userdata']->pid;
            $record['tagihan_sementara']        = $this->get_var('tagihan_sementara');
            $record['inacbg']                   = $this->get_var('inacbg');
            $record['notes']                    = $this->get_var('notes');
            $record['regpid']                   = $this->get_var('regpid');
            $record['updated_billing_total']    = $this->get_var('tagihan_sementara');
            $record['mgbid']                    = $this->get_var('mgbid');
            $record['kode_grouping']            = $this->get_var('kode_grouping');
            $record['hcid']                     = $this->get_var('hcid_grouping');

            $sql = "SELECT * FROM monitoring_biaya WHERE 1 = 2";
            $rs = $base->dbQuery($sql);
            $sqli = $base->db->GetInsertSQL($rs, $record);
            $ok = $base->dbQuery($sqli);

            if ($ok)
            {
                $j['status'] = "ok";

                /* kirim data ke socket */
                $ipnodejs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ip_nodejs'");
                $url = $ipnodejs.'/pasien/refresh-plafon';
                $data = array(
                    'regpid' => $this->get_var('regpid')
                );
                $payload = json_encode($data);
                $session = curl_init($url);
                curl_setopt($session, CURLOPT_HTTPHEADER, array(
                  'Content-Type: application/json',
                  'Content-Length: ' . strlen($payload))
                );
                curl_setopt($session, CURLOPT_RETURNTRANSFER, TRUE);    
                curl_setopt($session, CURLOPT_POST, 1);
								curl_setopt($session,CURLOPT_CONNECTTIMEOUT,5); //Limit
			          curl_setopt($session,CURLOPT_TIMEOUT,5); //Limit
                curl_setopt($session, CURLOPT_POSTFIELDS, $payload);
                $response = curl_exec($session);
            }
            else
            {
                $j['status'] = "fail";
            }

            die(json_encode($j));
        }

        function sub_get_plafon_status($base)
        {
            //if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;     
    
            $get = $base->dbQuery("SELECT updated_billing_total, notes, tagihan_sementara, inacbg FROM monitoring_biaya WHERE regpid = '{$this->get_var('regpid')}' ORDER BY create_time DESC LIMIT 1");
						$txt_hubung = "UPJ/KASIR";
						/* if ($this->get_var('is_bpjs') == 't' ){
							$txt_hubung = "CASEMIX";
						} */

            if($get->EOF) {
                $j['status'] = '<font color="black">SILAHKAN HUBUNGI '.$txt_hubung.'!</font>';
            }
            else
            {
                $selisih = $get->fields['inacbg'] - $get->fields['updated_billing_total'];
                $percentage = (($get->fields['updated_billing_total']) / ($get->fields['inacbg'])) * 100;

                if($percentage >= 0 && $percentage <= 25) {
                    $status_color = 'green';
                    $status_text = 'Normal';
                } else if($percentage > 25 && $percentage <= 50) {
                    $status_color = '#ffe01a;color: black;';
                    $status_text = 'Hati-Hati';
                } else if($percentage > 50 && $percentage <= 75) {
                    $status_color = '#ffe01a;color: black;';
                    $status_text = 'Risiko Sedang Over Plafon';
                } else if($percentage > 75 && $percentage <= 100) {
                    $status_color = '#a90329;color:white;';
                    $status_text = 'Pro Rujuk';
                } else if($percentage > 100) {
                    $status_color = '#a90329;color:white;';
                    $status_text = 'Over Plafon';
                }

                $j['status'] = '<div class="blink" style="background: '.$status_color.'">'.strtoupper($status_text).'</div>';
                $j['persentase'] = '<div class="blink" style="background: '.$status_color.';">'.number_format($percentage, 2).' %</div>';
            
            }

            $j['notes'] = $get->fields['notes'];
            die(json_encode($j));
        }

        function sub_get_updated_billing($base,$regpid,$pid)/*{{{*/
        {
            //if($this->S['userdata']->pid == 1) $base->db->debug = true;

            loadclass('modules.kasir.view_bill');
            $view_bill = new view_bill($base,'_dummy');

            $d = new DateParse;

            $fgid = $this->get_patient_fgid($base,$regpid);

            $is_rekap = $this->get_var('is_rekap','no');
            $vresep = $this->get_var('vresep','no');
            $vharga = $this->get_var('vharga','no');
            $merge_vo = $this->get_var('merge_vo','yes');

            $is_excel = $this->get_var('is_excel');
            $mod = $this->get_var('mod');

            $company = $base->dbgetOne("SELECT DATA FROM configs WHERE confname='company_name'");
            $comaddr = $base->dbgetOne("SELECT DATA FROM configs WHERE confname='company_address'");
            $comphone = $base->dbgetOne("SELECT DATA FROM configs WHERE confname='company_phone'");

            $sql = "SELECT e.nama as dokter,
                            a.regpid,a.reg_date,a.current_dept_nr,a.pid,a.ifirm_id, f.fgid,
                            c.name_real,c.name_marga,c.name_family,c.addr_str,c.addr_city,
                            c.addr_province, AGE(c.date_birth) AS age, a.is_inpatient,
                            c.contact_person
                            ,a.bill_status, d.room_prefix, d.bed_nr, d.hcid, a.plid
                    FROM regpatient a
                        LEFT JOIN insurance_firm f ON a.ifirm_id = f.ifirm_id
                        INNER JOIN person c ON c.pid = a.pid
                        LEFT JOIN vhotel_allbed d ON a.current_bed_nr = d.hbid
                        LEFT JOIN list_dokter e ON e.pid=a.doctor_id
                    WHERE a.regpid = ".$regpid;
            $rs = $base->dbquery($sql);

            $nama           = ($rs->fields['pid']!='0')?$rs->fields['name_real'] .' '. $rs->fields['name_marga']:$this->_get_patient_bebas_name($base,$regpid);
            $addr           = $rs->fields['addr_str'] .' '. $rs->fields['addr_city'] .' '. $rs->fields['addr_province'];
            $reg            = $this->get_admit_id($rs->fields['regpid']);
            $nmr            = $this->get_medical_record_id($rs->fields['pid']);
            $umur           = str_replace("years","Thn",str_replace("mons","Bln",str_replace("days","Hr",$rs->fields['age'])));
            $ruangan        = $rs->fields['room_prefix'].' - '.$rs->fields['bed_nr'];
            $is_inpatient   = $rs->fields['is_inpatient'];
            $fgid           = ($rs->fields['fgid']=='') ? 1 : $rs->fields['fgid'];
            $hcid           = ($rs->fields['hcid']=='') ? 0 : $rs->fields['hcid'];
            $plid           = $rs->fields['plid'];

            $ketua_keuangan = $base->dbGetOne("SELECT name_real from person where pid={$_SESSION['userdata']->pid}");

            if($is_rekap=='yes') $disp_detail = 'none';
            if($vharga=='yes') $disp_harga = 'none';

            $hdrok = $base->dbgetone("SELECT hdrname FROM bill_patient_header WHERE bphid=9");

            $sql = "SELECT a.bprid,
                        a.bphid as real_bphid,
                        (CASE WHEN  (CASE WHEN a.bphid_assign > 0 THEN a.bphid_assign ELSE a.bphid END)=10 THEN 9
                                WHEN  (CASE WHEN a.bphid_assign > 0 THEN a.bphid_assign ELSE a.bphid END)=11 THEN 9
                                WHEN  (CASE WHEN a.bphid_assign > 0 THEN a.bphid_assign ELSE a.bphid END)=12 THEN 9
                                ELSE (CASE WHEN a.bphid_assign > 0 THEN a.bphid_assign ELSE a.bphid END) END) AS bphid
                        ,(CASE WHEN a.bphid=10 THEN '".$hdrok."'
                                WHEN a.bphid=11 THEN '".$hdrok."'
                                WHEN a.bphid=12 THEN '".$hdrok."'
                                ELSE b.hdrname END) AS hdrname
                        ,a.numcount as qty,
                        a.bill_type,a.discount
                        ,a.amount,a.potongan
                        ,a.cost_dr_orig, a.sales_rs_orig
                        , to_char(y.tanggal,'YYYY-MM-DD HH24:MI:SS') as tanggal_resep
                        ,y.no_resep
                        ,a.description
                        , to_char(a.input_date,'YYYY-MM-DD HH24:MI:SS') as input_date
                        , d.did, a.is_fix, a.plid, f.plid as reg_plid, a.base_id
                    FROM bill_patient_row a
                        JOIN regpatient f ON f.regpid=a.regpid
                        LEFT JOIN emp c ON (a.doctor_id=c.pid)
                        LEFT JOIN patient_tindakan d ON (a.bill_id=d.ptid AND a.bphid=3)
                        LEFT JOIN poly_tdk_list e ON (d.ptiid=e.ptiid)
                        LEFT JOIN transaksi_d x ON (a.bill_id=x.kode_trans_d AND a.bphid IN (16,40))
                        LEFT JOIN transaksi y ON (x.kode_trans=y.kode_trans)
                        ,bill_patient_header b
                    WHERE (CASE WHEN a.bphid_assign > 0 THEN a.bphid_assign ELSE a.bphid END)=b.bphid AND (a.bpid IS NULL OR a.is_billed='f')
                            AND (a.title <> 'asisten' OR a.title IS NULL)
                            AND a.regpid='$regpid'
                            AND a.parent_bprid IS NULL
                    ORDER BY b.no_urut, a.input_date";

            $rs = $base->dbquery($sql);

            $mydata = array();
            $totaldetail = 0;

            while(!$rs->EOF)
            {
                $rowplid = 0;

                if($rs->fields['is_fix']==1)
                {
                    $discount = $rs->fields['discount'];
                    $amount = $rs->fields['amount'] + $rs->fields['potongan'];
                    $rowplid = $rs->fields['plid'];
                }
                else
                {
                    $amount = $rs->fields['amount'] + $rs->fields['potongan'] + $rs->fields['discount'];
                    $discount = 0;

                    if($rs->fields['reg_plid']!='')
                    {
                        if( $rs->fields['real_bphid'] !=17)
                           $mypromodiscount = $view_bill->sub_get_diskon_promo($base, $rs->fields['reg_plid'], $rs->fields['bphid'], $rs->fields['did'], $rs->fields['base_id'], $amount);
                        else
                           $mypromodiscount = 0;

                        $bill_type  = $mypromodiscount['disc_type'];

                        if($bill_type!='')
                        {
                            $discount_p = $mypromodiscount['discount_percent'];
                            $discount   = $mypromodiscount['discount_amount'];
                        }

                        if($bill_type=='f')  // dr / FOC
                        {
                            if($discount_p > 0) //kalau diskon persen
                            {
                                $discount = $discount_p*$rs->fields['cost_dr_orig']/100;
                            }
                            elseif($discount > 0) // kalau diskon amount
                            {
                                // BG-249377-bugs_diskon_promo_bukan_persentase[AI] START
                                // jika amount lebih besar dari jasa dokter (pakai nilai absolut, item retur bernilai minus)
                                if($discount > abs($rs->fields['cost_dr_orig']))
                                    $discount = abs($rs->fields['cost_dr_orig']);
                                if($rs->fields['cost_dr_orig'] < 0)
                                    $discount = -$discount;
                                // BG-249377-bugs_diskon_promo_bukan_persentase[AI] END
                            }
                        }
                        else if($bill_type=='s')  // RS
                        {
                            if($discount_p > 0) //kalau diskon persen
                            {
                                $discount = $discount_p*$rs->fields['sales_rs_orig']/100;
                            }
                            else if($discount > 0) // kalau diskon amount
                            {
                                // BG-249377-bugs_diskon_promo_bukan_persentase[AI] START
                                // jika amount lebih besar dari jasa RS (pakai nilai absolut, item retur bernilai minus)
                                if($discount > abs($rs->fields['sales_rs_orig']))
                                    $discount = abs($rs->fields['sales_rs_orig']);
                                if($rs->fields['sales_rs_orig'] < 0)
                                    $discount = -$discount;
                                // BG-249377-bugs_diskon_promo_bukan_persentase[AI] END
                            }
                        }
                        else if($bill_type=='d')  // ALL
                        {
                            if($discount_p > 0) //kalau diskon persen
                            {
                                $discount = $discount_p* ($rs->fields['sales_rs_orig']+$rs->fields['cost_dr_orig'])/100;
                            }
                            else if($discount > 0) // kalau diskon amount
                            {
                                // BG-249377-bugs_diskon_promo_bukan_persentase[AI] START
                                // jika amount lebih besar dari TARIF (pakai nilai absolut, item retur bernilai minus)
                                if($discount > abs($rs->fields['sales_rs_orig']+$rs->fields['cost_dr_orig']))
                                    $discount = abs($rs->fields['sales_rs_orig']+$rs->fields['cost_dr_orig']);
                                if(($rs->fields['sales_rs_orig']+$rs->fields['cost_dr_orig']) < 0)
                                    $discount = -$discount;
                                // BG-249377-bugs_diskon_promo_bukan_persentase[AI] END

                                $discount_p = ($discount / ($rs->fields['sales_rs_orig']+$rs->fields['cost_dr_orig'])) * 100;
                            }
                        }
                    }

                    if($discount != 0)
                        $rowplid = $rs->fields['reg_plid'];

                    $amount = $amount - $discount;
                }

                //echo $rowplid.'::'.$discount.'::'.$amount.'<br>';

                if($rowplid > 0)
                    $promotxt   = "<font color='red'><b> [PROMO] </b></font>";
                else
                    $promotxt   = "";

                $bphid = $rs->fields['bphid'];
                $hdrname = $rs->fields['hdrname'];
                $bprid = $rs->fields['bprid'];
                $no_resep = $rs->fields['no_resep'];

                $mydata[$bphid]['hdrname']  = $hdrname;

                if($vresep=='no' || $no_resep=='')
                {
                    $tmpdata = array();
                    $tmpdata['tgl']     = $rs->fields['input_date'];
                    $tmpdata['ket']     = $rs->fields['description'].$promotxt;
                    $tmpdata['jml']     = $rs->fields['qty'];
                    $tmpdata['disc']    = $discount;
                    $tmpdata['amount']  = $amount;

                    $mydata[$bphid]['data'][$bprid]     = $tmpdata;
                }
                else
                {
                    $mydata[$bphid]['data'][$no_resep]['tgl']       = $rs->fields['tanggal_resep'];
                    $mydata[$bphid]['data'][$no_resep]['ket']       = $no_resep.$promotxt;
                    $mydata[$bphid]['data'][$no_resep]['jml']       += 1;
                    $mydata[$bphid]['data'][$no_resep]['disc']      += $discount;
                    $mydata[$bphid]['data'][$no_resep]['amount']    += $amount;
                }

                $totaldetail += $amount;

                $rs->moveNext();
            }

            $hdradmranap = $base->dbgetone("SELECT hdrname FROM bill_patient_header WHERE bphid=24");

            $periode_date   = $this->_get_tanggal_periode_tarif($base,$regpid,'now()');

            // BIAYA ADMINISTRASI
            if ($is_inpatient == 't') //23092020
            {
                $general_s = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'perhitungan_biaya_adm'");

                switch($general_s)
                {
                    case 'Persentasi' :
                        $amount = $base->dbGetOne("SELECT
                                    CASE WHEN is_min='t' AND persentasi*{$totaldetail}/100 < harga_min THEN harga_min
                                        WHEN is_max='t' AND persentasi*{$totaldetail}/100 > harga_max THEN harga_max
                                        ELSE persentasi*{$totaldetail}/100 END
                                    FROM adm_firm_group_inap
                                    WHERE fgid={$fgid} AND
                                            periode_start <= '".$periode_date."' AND is_active ='t' AND
                                            persentasi > 0
                                    ORDER BY periode_start DESC
                                    LIMIT 1");
                        break;
                    case 'Perkelas' :
                        $amount = $base->dbGetOne("SELECT tarif_adm
                                                  FROM adm_inap_tarif
                                                  WHERE fgid={$fgid} AND hcid={$hcid} AND
                                                        periode_start <= '".$periode_date."' AND is_active ='t' AND tarif_adm > 0
                                                  ORDER BY periode_start DESC
                                                  LIMIT 1");
                        break;
                    default:
                        $amount = 0;
                        break;
                }

                // cek promo
                $mypromodiscount = $view_bill->sub_get_diskon_promo($base, $plid, 24, 0, 0, $amount);

                $bill_type  = $mypromodiscount['disc_type'];
                $discount = 0;

                if($bill_type!='')
                {
                    $promotxt   = "<font color='red'><b> [PROMO][Disc.ALL]</b></font>";
                    $discount_p = $mypromodiscount['discount_percent'];
                    $discount   = $mypromodiscount['discount_amount'];

                    $bill_type = 'd'; // adm selalu diskon all, karena ngga ada share dr nya

                    if($discount!='')
                    {
                        if($discount > $amount)
                            $discount = $amount;

                        $discount_p = $discount / $amount * 100;
                    }
                    elseif($discount_p!='')
                        $discount = $discount_p / 100 * $amount;

                    if($discount != 0)
                        $promotxt   = "<font color='red'><b> [PROMO] </b></font>";
                    else
                        $promotxt   = "";
                }

                $amount = $amount - $discount;

                $tmpdata = array();
                $tmpdata['tgl']     = date('Y-m-d H:m:s');
                $tmpdata['ket']     = $base->getLang('Biaya Administrasi Rawat Inap').$promotxt;
                $tmpdata['jml']     = 1;
                $tmpdata['disc']    = $discount;
                $tmpdata['amount']  = $amount;

                $mydata[24]['hdrname']  = $hdradmranap;
                $mydata[24]['data'][]   = $tmpdata;
            }

            // BIAYA MATERAI
            // cek menggunakan materai atau tidak
            $cek_m = $base->dbgetone("SELECT data FROM configs_rs WHERE confname ='menggunakan_biaya_materai'");
            $is_ranap = $base->dbGetone("SELECT count(regpid) FROM regpatient where is_inpatient IS TRUE and regpid=".$regpid);

            if($cek_m == 't' && $is_ranap > 0)//23092020
            {
                $sql = "SELECT biaya
                        FROM materai
                        WHERE coalesce(biaya_min,0) <= ".$totaldetail." AND coalesce(biaya_max,0) > ".$totaldetail." AND
                              periode_start <= '".$periode_date."' AND is_active ='t'
                        ORDER BY periode_start DESC
                        LIMIT 1";
                $amount = $base->dbgetone($sql);

                // cek promo
                $mypromodiscount = $view_bill->sub_get_diskon_promo($base, $plid, 24, 0, 0, $amount);

                $bill_type  = $mypromodiscount['disc_type'];
                $discount = 0;

                if($bill_type!='')
                {
                    $promotxt   = "<font color='red'><b> [PROMO][Disc.ALL]</b></font>";
                    $discount_p = $mypromodiscount['discount_percent'];
                    $discount   = $mypromodiscount['discount_amount'];

                    $bill_type = 'd'; // adm selalu diskon all, karena ngga ada share dr nya

                    if($discount!='')
                    {
                        if($discount > $amount)
                            $discount = $amount;

                        $discount_p = $discount / $amount * 100;
                    }
                    elseif($discount_p!='')
                        $discount = $discount_p / 100 * $amount;

                    if($discount != 0)
                        $promotxt   = "<font color='red'><b> [PROMO] </b></font>";
                    else
                        $promotxt   = "";
                }

                $amount = $amount - $discount;

                $tmpdata = array();
                $tmpdata['tgl']     = date('Y-m-d H:m:s');
                $tmpdata['ket']     = $base->getLang('Biaya Materai').$promotxt;
                $tmpdata['jml']     = 1;
                $tmpdata['disc']    = $discount;
                $tmpdata['amount']  = $amount;

                $mydata[24]['hdrname']  = $hdradmranap;
                $mydata[24]['data'][]   = $tmpdata;
            }

            $no         = 1;
            $totaldisc  = 0;
            $total      = 0;

            // parsing data
            if(!empty($mydata))
            {
                foreach($mydata as $row => $mydetail)
                {
                    $subtotaldisc   = 0;
                    $subtotal       = 0;
                    if(!empty($mydetail['data']))
                    {
                        foreach($mydetail['data'] as $rowdetail => $rowdata)
                        {
                           /**/

                            $subtotaldisc   += $rowdata['disc'];
                            $subtotal       += $rowdata['amount'];

                            $totaldisc      += $rowdata['disc'];
                            $total          += $rowdata['amount'];
                        }
                    }

                    if($is_rekap=='yes')
                    {
                        $disphdrhrg     = '';
                        $dispsubtothrg  = 'none';
                    }
                    else
                        $disphdrhrg     = 'none';

                    if($vharga=='yes')
                    {
                        $disphdrhrg     = 'none';
                        $dispsubtothrg  = 'none';
                    }

                    /**/
                }
            }

            $discharge_date = $base->dbGetOne("SELECT discharge_date FROM regpatient WHERE regpid = $regpid");
            if(!$discharge_date) $discharge_date = 'NOW()'; else  $discharge_date = "'". $discharge_date."'";

            $sql = "SELECT
                        menghitung_hari(a.start_booked::timestamp,".$discharge_date."::timestamp) AS hari,
                        a.*,
                          --c.tarif as tarif_real,
                          --c.tarif_service as tarif_service_real,
                         -- c.tarif_drjaga as tarif_drjaga_real,
                          a.start_booked
                    FROM vhotel_bed a --LEFT JOIN hotel_tarif c ON a.hcid = c.hcid AND c.fgid = ".$fgid."
                    WHERE a.hbid=(SELECT b.current_bed_nr FROM regpatient b WHERE b.regpid='$regpid' AND b.is_in_dept='t')";
            $rs = $base->dbquery($sql);

            if($rs->fields['start_booked']=='')
            {
                $sql_alternatif = "SELECT reg_date, menghitung_hari(reg_date::timestamp,".$discharge_date."::timestamp) AS hari
                                    from regpatient where regpid='$regpid'";
                $rs_alternatif = $base->dbquery($sql_alternatif);
                $rs->fields['hari'] = $rs_alternatif->fields['hari'];
                $rs->fields['start_booked'] = $rs_alternatif->fields['reg_date'];
            }

            $hari = @floatval($rs->fields['hari']);
            $hcid = @floatval($rs->fields['hcid']);

            $hari = @floatval($rs->fields['hari']);
            $tgll = date('d M Y');

            $periode_date = $this->_get_tanggal_periode_tarif($base,$regpid,'now()');

            $tgl_booked = $d->dbtstamp2stringlong($rs->fields['start_booked']);
            if ($hari < 1) $hari = 1;

            if (!$rs->EOF)
            {
                $i++;

                //cek configs_rs apakah rumah sakit ini pakai bayi ikut kelas ibu ata tidak
                $use_mom_class = $base->dbgetone("SELECT data FROM configs_rs WHERE confname = 'baby_use_mom_class'");

                //cek ibu atau bayi
                $cek_child_regpid = $base->dbgetone("SELECT child_regpid FROM mom_child WHERE child_regpid = {$regpid}");

                // jika bayi ikut tarif kamar ibu

                //if($use_mom_class == 't')
                if(($use_mom_class == 't') && ($cek_child_regpid == $regpid))
                {
                    // cek tipe tarif kamar bayi, (jika tidak ada ke tipe 1)
                    $baby_price_type = $base->dbgetone("SELECT data FROM configs_rs WHERE confname = 'baby_room_price_type'");

                    if($baby_price_type == '1' || $baby_price_type == '')  // tarif kamar pada kelas bayi
                    {
                        $effective_hcid = $base->dbgetone("SELECT get_effective_hcid(".$hcid.", ".$regpid.")");

                        $rs_effective_hcid = $base->dbquery("SELECT tarif as tarif_real,
                                    tarif_service as tarif_service_real,
                                    tarif_drjaga as tarif_drjaga_real,
                                    skb as skb_real
                                FROM hotel_tarif
                                WHERE hcid = ".$effective_hcid." AND fgid = ".$fgid." AND
                                        periode_start <= '".$periode_date."' AND is_active = 't' AND tarif > 0
                                ORDER BY periode_start DESC
                                LIMIT 1");

                        $harga_kamar = $rs_effective_hcid->fields['tarif_real'];
                        $harga_drjaga = $rs_effective_hcid->fields['tarif_drjaga_real'];
                        $harga_paramedik = $rs_effective_hcid->fields['tarif_service_real'];
                    }
                    elseif($baby_price_type == '2')  // tarif kamar persentase tarif kamar ibu
                    {
                        // ambil tarif kamar ibu
                        $effective_hcid = $base->dbgetone("SELECT get_effective_hcid(".$hcid.", ".$regpid.")");

                        $rs_effective_hcid = $base->dbquery("SELECT tarif as tarif_real,
                                    tarif_service as tarif_service_real,
                                    tarif_drjaga as tarif_drjaga_real,
                                    skb as skb_real
                                FROM hotel_tarif
                                WHERE hcid = ".$effective_hcid." AND fgid = ".$fgid." AND
                                        periode_start <= '".$periode_date."' AND is_active = 't' AND tarif > 0
                                ORDER BY periode_start DESC
                                LIMIT 1");
                        // persentasenya
                        $use_room_price_mom_class = $base->dbgetone("SELECT data FROM configs_rs WHERE confname = 'baby_room_price_use_mom_class'");

                        if($use_room_price_mom_class == '' || $use_room_price_mom_class > 100) $use_room_price_mom_class = 100;

                        $harga_kamar  = $rs_effective_hcid->fields['tarif_real'] * ($use_room_price_mom_class/100);
                        $pot      = $rs_effective_hcid->fields['skb_real'] * ($use_room_price_mom_class/100);
                        $harga_drjaga   = $rs_effective_hcid->fields['tarif_drjaga_real'] * ($use_room_price_mom_class/100);
                        $harga_paramedik = $rs_effective_hcid->fields['tarif_service_real'] * ($use_room_price_mom_class/100);
                    }
                    elseif($baby_price_type == '3')  // tarif kamar bari pada mastering kelas ibu
                    {
                        // ambil tarif kamar bayi pada kelas ibu
                        $effective_hcid = $base->dbgetone("SELECT get_effective_hcid(".$rs->fields['hcid'].", ".$regpid.")");

                        $rs_effective_hcid = $base->dbquery("SELECT tarif, tarif_bayi,
                                    tarif_service as tarif_service_real,
                                    tarif_drjaga as tarif_drjaga_real
                                FROM hotel_tarif
                                WHERE hcid = ".$effective_hcid." AND fgid = ".$fgid." AND
                                        periode_start <= '".$periode_date."' AND is_active = 't' AND tarif_bayi > 0
                                ORDER BY periode_start DESC
                                LIMIT 1");

                        // kalau kelas yang di tempati adalah special class ambil dari taif utamanya aja
                        if($base->dbgetone("SELECT special_class FROM hotel_class WHERE hcid = ".$rs->fields['hcid'])=='t') {
                            $harga_kamar  = $rs_effective_hcid->fields['tarif'];
                        } else {
                            $harga_kamar  = $rs_effective_hcid->fields['tarif_bayi'];
                        }

                        $pot      = 0;
                        $harga_drjaga   = $rs_effective_hcid->fields['tarif_drjaga_real'];
                        $harga_paramedik = $rs_effective_hcid->fields['tarif_service_real'];
                    }

                    $namakamar = $base->dbgetone("SELECT class_name FROM hotel_class WHERE hcid = ".$hcid);
                }
                else  // kodisi normal
                {
                    // untuk kondisi pasien titipan adalah kamar yang diminta
                    $effective_hcid = $base->dbgetone("SELECT get_effective_hcid(".$hcid.", ".$regpid.")");

                    $rs_effective_hcid = $base->dbquery("SELECT tarif as tarif_real,
                                  tarif_service as tarif_service_real,
                                  tarif_drjaga as tarif_drjaga_real,
                                  skb as skb_real
                              FROM hotel_tarif
                              WHERE hcid = ".$effective_hcid." AND fgid = ".$fgid." AND
                                  periode_start <= '".$periode_date."' AND is_active = 't' AND tarif > 0
                              ORDER BY periode_start DESC
                              LIMIT 1");

                    $harga_kamar      = $rs_effective_hcid->fields['tarif_real'];
                    $pot              = $rs_effective_hcid->fields['skb_real'];
                    $harga_drjaga     = $rs_effective_hcid->fields['tarif_drjaga_real'];
                    $harga_paramedik  = $rs_effective_hcid->fields['tarif_service_real'];

                    $namakamar = $base->dbgetone("SELECT class_name FROM hotel_class WHERE hcid = ".$effective_hcid);
                }
            }

            $harga = @floatval($harga_kamar) * $hari;
            $tot_harga_kamar = @floatval($harga_kamar) * $hari;

            $sisa = $total + $tot_harga_kamar;

            return $sisa;
        }/*}}}*/

    }

    auto_exec(__FILE__);
?>
