<?php
/**
 * @author Jaya <jaya_studiocs@yahoo.com>
 * TODO:
 * - Kelahiran utk PASIEN RAWAT INAP [Jenis Kelamin:'wanita'] 
 * - RRBBL
*/

class kelahiran extends patient
{
    var $tpl = "";
    var $modname = "Kelahiran";
    
    //B: cv, 27-10-14
    //parameter 'base' is a caller class that extends base class
    function backup_rm(&$base,$submenu="")/*{{{*/
    {
    if (!defined("BASE_LOADED")) die("base class not loaded");

    //run parent's constructor
    $this->Modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("no submenu '$submenu' function");
    return $this;
    }/*}}}*/

    function sub_controller($base) /*{{{*/
    {
        $submenu = $this->Q['cmd'];
        if (method_exists($this,"sub_$submenu"))
        {
          $func = "sub_$submenu";
          $this->$func($base);
        }
        else htmldie("no submenu '$submenu' function");
        return $this;
    } /*}}}*/
    //E: cv, 27-10-14

    function sub_kelahiran_list($base)/*{{{*/
    {
        //$base->db->debug = true;
        $regpid = @intval($this->get_var('regpid'));
        $pid = @intval($this->get_var('pid'));
        $tpl = $base->_get_tpl('kelahiran_list.html');
        $d = new DateParse;
        $tpl->defineDynamicBlock('row');
        $oboid = $base->dbgetOne("SELECT oboid FROM ob_order WHERE regpid='$regpid'");
        #if($_SESSION['userdata']->pid=='1') $base->db->debug =true;
        
//      if ($oboid)
//      {
            $buttonadd = '<input type="button" class="buttons" name="addnew" value="{ADDNEW}" onClick="window.location.replace(\'?mod=aksi_kelahiran&aksi=add&pid='.$pid.'&regpid='.$regpid.'&'.MYSID.'\');">';
            $ket = "".$base->getLang('List masih kosong')." !";
//      }   
//      else
//      {
//      $buttonadd = '';
//      $ket = "Tidak ada data persalinan !";
//      }

        #$tpl->assign('ADDBUTTON',$buttonadd);
        $tpl->assign('ADDBUTTON','');
        $this->_fill_static_list_kelahiran($base,$tpl);

        $sql = "SELECT a.*,b.date_birth,b.name_real,b.name_marga,c.reg_date, b.pid
            FROM mom_child a, person b,regpatient c
            WHERE 
              a.mompid=$pid AND a.childpid=b.pid and c.pid=a.childpid and a.child_regpid=c.regpid
            ORDER BY a.mcid";

        $rss= $base->db->Execute($sql);
        $count_row= $rss->RecordCount();

        $p = new TeraNavbar($base);
        $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
        $l= "";
        $links = $p->getlinks("all","on");

        if($count_row > $base->kcfg['maxnum'])
        {
            for ($y = 0; $y < count($links); $y++)
                {
                    $l .= $links[$y] ."&nbsp;&nbsp;";
                }
                $tpl->assign('PREVNEXT',$l);
            }else{
            $tpl->assign('PREVNEXT','');
        }

        if ($rs->EOF)
        {
            $tpl->assign('row','');
            $tpl->assign('KET',$ket);
        }
        else $tpl->assign('KET','');
        
            
        $no=1;
        while (!$rs->EOF)
        {
            $img = "<img src=\"images/icon/data_medis.gif\" alt=\"".$base->getLang('Lihat Hasil Radiologi')."\" border=\"0\" align=\"absmiddle\">";
            $cek_lab = $base->dbgetOne("select locid from laboratory_order_chem where regpid ='".$rs->fields['child_regpid']."' AND finish_date IS NOT NULL");
            $fungsi = ($cek_lab)? '<a href="" onClick="window.open(\'?mod=laboratory_list_order_search_detail&locid={LOCID}&{SID}\',\'lab\',\'scrollbars=yes\',\'auto\');return false;"><img src="images/icon/data_medis.gif" border=0 align="absmiddle" alt="Lihat data Laboratorium "></a>': "" ;
            //$fungsi = '<img src="images/icon/data_medis.gif" border=0 align="absmiddle" alt="Lihat data Laboratorium ">' ;
            
            $VURL_ID = '?mod=patient_select&cmd=view_detail&pid='.$rs->fields['pid'].'&cmd=view_detail&'.MYSID.'';
            
            $tpl->assignDynamic('row',array(
                'VNO'   =>  $no,
                'VNORM' =>  $this->get_medical_record_id($rs->fields['pid']),
                'VHREF' => $VURL_ID,
                'PIDBAYI'   =>  $rs->fields['childpid'],
                'VNM_BAYI'  =>  $rs->fields['name_real'].' '.$rs->fields['name_marga'],           
                'VTGL_LAHIR'    =>  $d->dbtstamp2string($rs->fields['date_birth']),
                'VREG_DATE' =>  $d->dbtstamp2stringlong($rs->fields['reg_date']),
                'VNO_PENENG'    =>  $rs->fields['peneng'],
                'VSEX'  =>  $this->get_sex_image($base->dbGetOne('SELECT sex FROM person WHERE pid='.$rs->fields['childpid'])),
                'SEX'   =>  $base->getLang($this->get_sex($base->dbGetOne('SELECT sex FROM person WHERE pid='.$rs->fields['childpid']))),
                'VFUNGSI'   =>  $fungsi,
                'IMG_DETAIL'        =>  $img,
                'LOCID' =>$cek_lab,
                'VPID'=>    $rs->fields['childpid'],
                'VREGPID'=>$rs->fields['child_regpid'],
                
                ));
            $tpl->parseConcatDynamic('row');
            $rs->MoveNext();
            $no++;
        }
        
        $to_ok = '<input type="button" name="Button" value="'.$base->getLang('ke Data Tindakan').' OK" class="buttons" onClick="document.location=\'?mod=ruang_operasi_order&regpid='.$regpid.'&pid='.$pid.'&'.MYSID.'\';"> ';
        $to_vk = '<input type="button" name="Button" value="'.$base->getLang('ke Data Tindakan').' VK" class="buttons" onClick="document.location=\'?mod=patient_persalinan&regpid='.$regpid.'&pid='.$pid.'&'.MYSID.'\';"> ';
        $tpl->assign(array(
            'TO_OK' => $to_ok,
            'TO_VK' => $to_vk,
        ));
        
        // fasilitas link shorcut di patient visit list for mother
        // Jum'at, 27 Desember 2007 09:49 WIB
        $vmod = $this->get_var('mod');
        $vmod_detail = $this->get_var('person_vkpop_none');
        if($vmod == 'person_vkpop' || $vmod_detail == 'yes') {
            $tpl->assign(array(
                'VFUNGSI'               =>  '',
                'ADDBUTTON'             =>  '',
                'TO_OK'                 =>  '',
                'TO_VK'                 =>  '',
                'person_vkpop_none'     =>  'none',
                'vperson_vkpop_none'    =>  'yes',              
            ));
        }
        
        
        $this->tpl=$tpl;
    }/*}}}*/

    function sub_surat_keterangan_lahir($base)/*{{{*/
    {
			//$base->db->debug="true";
			$d = $dp = new DateParse;
			$regpid = $this->get_var('regpid');
			$pid = $this->get_var('pid');
			$pidbayi = $this->get_var('pidbayi');
			// $tpl = $base->_get_tpl('surat_keterangan_lahir_new3.html');
			// $tpl = $base->_get_tpl('surat_keterangan_lahir_baru.html');
			//$tpl = $base->_get_tpl('surat_keterangan_lahir.html');
			$tpl = $base->_get_tpl('surat_keterangan_lahir_newest.html');

			$this->info_rs($base, $tpl);
			
			$this->_fill_static_detailbayi($base,$tpl);
			$this->_fill_dynamic_detailbayi($base,$tpl);        

			$this->tpl = $tpl;
		}
    
    /*
    * new format SKL
    * author icep 03072013
    */
    function sub_surat_keterangan_lahir_15122023($base)/*{{{*/
    {
        //$base->db->debug="true";
        $d = $dp = new DateParse;
        $regpid = $this->get_var('regpid');
        $pid = $this->get_var('pid');
        $pidbayi = $this->get_var('pidbayi');
        // $tpl = $base->_get_tpl('surat_keterangan_lahir_new3.html');
        // $tpl = $base->_get_tpl('surat_keterangan_lahir_baru.html');
        $tpl = $base->_get_tpl('surat_keterangan_lahir.html');
        
        //$this->_fill_static_suratkelahiran($base,$tpl);
        //$this->_fill_dynamic_suratkelahiran($base,$tpl);
        
        $sql = "SELECT a.pid,a.name_real as nama_bayi, a.name_marga, a.birth_place, a.sex, 
                    date(a.date_birth) as tgl_lhr,  to_char(a.date_birth,'Day') AS hari, a.date_birth,
                    to_char(a.date_birth,'dS') AS hr, a.time_birth,d.labor_que, EXTRACT(DOW FROM a.date_birth) AS day,
                    --e.sutri as nama_ayah,e.kerja_sutri as kerja_ayah,e.contact_addr as almt_ayah,e.sutri_nat_id_nr,
                    e.name_real as nama_ibu, e.nat_id_nr as no_id_ibu,EXTRACT(YEAR FROM a.date_birth) AS tahun,EXTRACT(MONTH from a.date_birth) as bulan,EXTRACT(DAY from a.date_birth) as tanggal,
                     (CASE WHEN e.kd_kerjaan='K10' AND d.job_ibu_txt <> '' THEN d.job_ibu_txt ELSE e.job END) as job_ibu, 
                     e.addr_str1 addr_ibu, 
                    get_doctor_name(z.doctor_id) as doctor, a.blood_group, c.bed_prefix, 
                    b.room_prefix AS room,z.reg_status,c.hbid,d.*, z.discharge_notes, z.discharge_date    
                    ,d.single_multiple_labor, d.spontan_labor, d.pathological_labor, d.jml_kembar
                    , (CASE WHEN d.doctor_id IS NULL THEN  z.doctor_id ELSE d.doctor_id END) as doctor_id_skl
                    , get_doctor_name(CASE WHEN d.doctor_id IS NULL THEN z.doctor_id ELSE d.doctor_id END) as namedoctor_skl
                    , CASE WHEN d.nama_ibu_skl <> '' THEN d.nama_ibu_skl ELSE e.name_real END as nama_ibu_skl
                    , (CASE WHEN d.nama_bayi <> '' THEN  d.nama_bayi ELSE a.name_real END) as namabayi
                    , z.doctor_id as id_doc_reg, d.doctor_id as id_doc_skl,e.title as title_ibu
                    --, e.name_real as nama_ibu, e.nat_id_nr as idnr_ibu, e.job as job_ibu, e.addr_str1 as addr_ibu
                    , CASE WHEN d.nama_ayah <> '' THEN d.nama_ayah ELSE e.sutri END as ayah
                    , CASE WHEN d.nat_id_nr_ayah <> '' THEN d.nat_id_nr_ayah ELSE e.sutri_nat_id_nr END as idnr_ayah
                    , (CASE WHEN d.job_ayah <> '' THEN 
                        (CASE WHEN d.job_ayah = 'Lain-Lain' AND d.job_ayah_txt <> '' THEN d.job_ayah_txt ELSE d.job_ayah END)
                        ELSE 
                        e.kerja_sutri END) as kerja_ayah
                    , CASE WHEN d.addr_str_ayah <> '' THEN d.addr_str_ayah ELSE e.contact_addr END as alamat_ayah, d.anak_ke
                    ,get_doctor_name(d.doctor_id_p) as dokter_pl, d.nomor_skl, date(e.date_birth) as tgl_lhr_ibu, e.birth_place AS tempat_lahir_ibu
                FROM person a,regpatient z,hotel_bed c,hotel_room b,mom_child d, person e 
                WHERE (a.pid=$pidbayi AND a.pid=z.pid and a.pid=d.childpid and e.pid=d.mompid
                        AND z.current_bed_nr=c.hbid AND c.hrid=b.hrid)";
        $rs = $base->dbquery($sql);
        //echo $rs->fields['tgl_lhr'] ." ".$rs->fields['hr'];
        // echo "<pre>".$sql."</pre>";
        if ($rs->fields['sex']=="f"){
                $kel_indo = "Perempuan";
                $kel_ing = "Female";
        }else{
                $kel_indo = "Laki - Laki";
                $kel_ing = "Male";
        }
        
        /*$blnbayi = $base->dbGetOne("SELECT EXTRACT(month FROM date_birth) FROM person WHERE pid='".$pidbayi."'");
        switch ($blnbayi) {
            case 1: $blnbayi = I; break;
            case 2: $blnbayi = II; break;
            case 3: $blnbayi = III; break;
            case 4: $blnbayi = IV; break;
            case 5: $blnbayi = V; break;
            case 6: $blnbayi = VI; break;
            case 7: $blnbayi = VII; break;
            case 8: $blnbayi = VIII; break;
            case 9: $blnbayi = IX; break;
            case 10: $blnbayi = X; break;
            case 11: $blnbayi = XI; break;
            case 12: $blnbayi = XII; break;
        }*/

        $blnbayi = $base->dbGetOne("SELECT EXTRACT(month FROM date_birth) FROM person WHERE pid='".$pidbayi."'");
        switch ($blnbayi) {
            case 1: $blnbayi = 1; break;
            case 2: $blnbayi = 2; break;
            case 3: $blnbayi = 3; break;
            case 4: $blnbayi = 4; break;
            case 5: $blnbayi = 5; break;
            case 6: $blnbayi = 6; break;
            case 7: $blnbayi = 7; break;
            case 8: $blnbayi = 8; break;
            case 9: $blnbayi = 9; break;
            case 10: $blnbayi = 10; break;
            case 11: $blnbayi = 11; break;
            case 12: $blnbayi = 12; break;
        }

         $blnlahiran = $base->dbGetOne("SELECT EXTRACT(month FROM date_birth) FROM person WHERE pid='".$pidbayi."'");
        switch ($blnlahiran) {
            case 1: $blnlahiran = 'Januari'; break;
            case 2: $blnlahiran = 'Februari'; break;
            case 3: $blnlahiran = 'Maret'; break;
            case 4: $blnlahiran = 'April'; break;
            case 5: $blnlahiran = 'Mei'; break;
            case 6: $blnlahiran = 'Juni'; break;
            case 7: $blnlahiran = 'Juli'; break;
            case 8: $blnlahiran = 'Agustus'; break;
            case 9: $blnlahiran = 'September'; break;
            case 10: $blnlahiran = 'Oktober'; break;
            case 11: $blnlahiran = 'November'; break;
            case 12: $blnlahiran = 'Desember'; break;
        }
        
        $nolahiran = $base->dbGetOne("SELECT mcid FROM mom_child WHERE childpid='".$pidbayi."'");
        
        $nama_dokter_skl = $rs->fields['namedoctor_skl'];
        $nama_dokter_skl = explode(",",$nama_dokter_skl);
        $nama_dokter_skl = strtoupper($nama_dokter_skl[0]).", ".$nama_dokter_skl[1].", ".$nama_dokter_skl[2];
        //var_dump($nama_dokter_skl);
        
        $namahari   = array(
                                        "Minggu","Senin","Selasa", "Rabu",
                                        "Kamis",  "Jum'at","Sabtu");
        $namaharieng   = array(
                    "Sunday","Monday","Tuesday", "Wednesday",
                    "Thursday",  "Friday","Saturday");
        $namabulan  = array("Januari","Februari","Maret","April","Mei","Juni","Juli","Agustus","September","Oktober","November","Desember");
        $days  = date('w');
        //echo $namahari[$days]." ".strtotime(date('d-m-Y'));

        $single_multiple_labor = $rs->fields['single_multiple_labor'];
        if ($single_multiple_labor == 'kembar')
        {
            $jml_kembar_lang = strtoupper($base->money2string($rs->fields['jml_kembar'], $_SESSION['language']));
            $tunggal_kembar = strtoupper($single_multiple_labor)." / MULTIPLE ".$rs->fields['jml_kembar']." ( ".$jml_kembar_lang." )";
        }
        else
            $tunggal_kembar = strtoupper($rs->fields['single_multiple_labor'])." / SINGLE ";
        $tpl->assign(array(
                'VDOKTER'       => strtoupper($rs->fields['namedoctor_skl']),
                //'VDOKTER'       => $nama_dokter_skl,//$rs->fields['namedoctor_skl'],
                'VBAYI'         => strtoupper($rs->fields['namabayi']),
                'VSEX'          => ($rs->fields['sex']=="f")? strtoupper($base->getLang('Perempuan')):strtoupper($base->getLang('Laki-laki')),
                'VSEX2'         => ($rs->fields['sex']=="f")? strtoupper($base->getLang('Female')):strtoupper($base->getLang('Male')),
                'VGENDER'       => $kel_indo,
                'VGENDER2'      => $kel_ing,
                'VIBU'          => strtoupper($rs->fields['nama_ibu_skl'].", ".$rs->fields['title_ibu']),
                'VID_IBU'       => strtoupper($rs->fields['no_id_ibu']),
                'VADDR_IBU'     => strtoupper($rs->fields['addr_ibu']),
                'VJOB_IBU'      => strtoupper($rs->fields['job_ibu']),
                'VNO_RM'        => $rs->fields['pid'],
                'VAYAH'         => strtoupper($rs->fields['ayah']),
                'VJOB_AYAH'     => strtoupper($rs->fields['kerja_ayah']),
                'VADDR_AYAH'    => strtoupper($rs->fields['alamat_ayah']),
                'VHARI'         => strtoupper($rs->fields['hari'])."/ ".strtoupper($dp->dayname[$rs->fields['hr']-1]),
                'VHARI_NEW'     => strtoupper($namahari[$rs->fields['day']]),
                'VDAY'          => $namahari[$rs->fields['day']],
                #'VDAY2'         => date('l', strtotime($rs->fields['day'])),
                'VDAY2'       => $namaharieng[$rs->fields['day']],
                'VTAHUN'        => strtoupper($rs->fields['tahun']),
                'VTGL'          => strtoupper($dp->isodate2stringina($rs->fields['tgl_lhr'])),
                'VTGL_NEW'      => strtoupper($dp->dbtstamp2stringina($rs->fields['tgl_lhr'])),
                'VTGL_BARU'     => strtoupper($rs->fields['tanggal'])." ".$blnlahiran,
                'VTGL_LHR'      => date('d-M-Y', strtotime($rs->fields['tgl_lhr'])),
                'VTGL_LHR_IBU'  => date('d-M-Y', strtotime($rs->fields['tgl_lhr_ibu'])),
                'VTMP_LHR_IBU'  => strtoupper($rs->fields['tempat_lahir_ibu']),
                'VJAM'          => $rs->fields['time_birth']. " WIT",
                'VTIME'         => date('H:i', strtotime($rs->fields['time_birth'])),
                'VKLHRN_KE'     => ($rs->fields['labor_que']==1)? $rs->fields['labor_que']." ( ".$base->getLang('SATU')." )" : $rs->fields['labor_que']." ( ".strtoupper($base->money2string($rs->fields['labor_que'], $_SESSION['language']))." )",
                'VLENGTH'       => $rs->fields['panjang']." Cm",
                'VWEIGHT'       => $this->format_money($base,$rs->fields['berat'])." Gram",
                'VID_AYAH'      => strtoupper($rs->fields['idnr_ayah']),
                'VKELAINAN'     => strtoupper($rs->fields['kel_fisik']),
                //'VKEMBAR'       => '',
                'VKOTA'         => strtoupper($base->dbGetOne('SELECT data FROM configs WHERE confname = \'city\'')),
                'VTGLNOW'       => strtoupper($dp->isodate2stringina(date("Y-m-d"))),
                'VNOW'          => date("d F Y"),
                #'VNOMOR'        => $pidbayi.'/SKL-N/RM/OMNI/'.$blnbayi.'/'.DATE('Y'),
                #'VNOMOR2'        => $pidbayi.'/SKL-SC/RM/OMNI/'.$blnbayi.'/'.DATE('Y'),
                'VNOMOR'        => $rs->fields['nomor_skl'],
                'VRM_BAYI'        => $pidbayi,
                'VRS_ADDR'      => ucfirst(strtolower($base->dbGetOne("Select data from configs where confname='company_address' "))),
                'VRS_CITY'      => ucfirst(strtolower($base->dbGetOne("Select data from configs where confname='city' "))),
                'VRS_ZIP'       => $base->dbGetOne("Select data from configs where confname='company_zip' "),
                'VRS_PHONE'     => $base->dbGetOne("Select data from configs where confname='company_phone' "),
                'VRS_FAX'       => $base->dbGetOne("Select data from configs where confname='company_fax' "),
                'VLOGO'         => $base->dbGetOne("Select data from configs where confname='logo_print' "),
                // 'VKEL_TUNGGAL'   => ($rs->fields['single_multiple_labor']=='kembar')? strtoupper($rs->fields['single_multiple_labor'])." &nbsp;&nbsp;".$rs->fields['jml_kembar'] ." ( ".strtoupper($base->money2string($rs->fields['jml_kembar'], $_SESSION['language']))." )" : strtoupper($rs->fields['single_multiple_labor']),
                'VKEL_TUNGGAL'  => $tunggal_kembar,
                'VKEL_NORMAL'   => strtoupper($rs->fields['spontan_labor']),
                'VKEL_TDK'      => strtoupper($rs->fields['pathological_labor']),
                'CHK_PRINT1'    => ($this->get_var('pilih_print')=='depan')? 'checked':'',
                'CHK_PRINT2'    => ($this->get_var('pilih_print')=='belakang')? 'checked':'',
                'VDOKTER_PL'    => $rs->fields['dokter_pl'],
                // 'VCARA_LHR'     => $rs->fields['spontan_labor'] == 'spontan' ? 'NORMAL' : 'SC (SECTIO CAESARIA)',
                'VCARA_LHR'     => $rs->fields['partus'],
                'VUSER'         => ucfirst(strtolower($_SESSION['userdata']->real_name)),
                'VCHILD_NO'     => $rs->fields['anak_ke']." (".strtoupper($base->money2string($rs->fields['anak_ke'], $_SESSION['language'])).")",
                    ));
        
        $this->info_rs($base, $tpl);

        $tpl->assign(array(
            'SURAT_KETERANGAN_LAHIR'        => strtoupper($base->getLang('Surat Keterangan Lahir')),
            'NOMOR'                         => $base->getLang('No. SKL'),
            'TANDATANGAN'                   => $base->getLang('Yang bertanda tangan dibawah ini'),
            'ID'                            => $base->getLang('No. Identitas (KTP/Paspor)'),
            'MENERANGKAN'                   => $base->getLang('Menerangkan bahwa telah lahir seorang bayi'),
            'NAMA_BAYI'                     => $base->getLang('Nama Bayi'),
            //'SEX'                           => $base->getLang('Jenis Kelamin'),
            'NAMA_IBU'                      => $base->getLang('Nama Ibu'),
            //'ID_IBU'                        => $base->getLang('No. KTP / Paspor'),
            'ADDR'                          => $base->getLang('Alamat Rumah'),
            'JOB'                           => $base->getLang('Pekerjaan'),
            'NO_RM'                         => $base->getLang('No. Medrec'),
            'NAMA_AYAH'                     => $base->getLang('Nama Ayah'),
            'Pada'                          => $base->getLang('Pada'),
            'Hari'                          => $base->getLang('Hari'),
            'JAM'                           => $base->getLang('Jam'),
            'TGL'                           => $base->getLang('Tanggal'),
            'BIODATA'                       => $base->getLang('Biodata'),
            'LENGTH'                        => $base->getLang('Panjang'),
            'WEIGHT'                        => $base->getLang('Berat'),
            'KEL_TUNGGAL'                   => $base->getLang('Kembar'),
            'KEL_NORMAL'                    => $base->getLang('Kelahiran'),
            'KEL_TDK'                       => $base->getLang('Kelahiran dengan Tindakan'),
            'KELAINAN'                      => $base->getLang('Kelainan Bawaan'),
        ));     

        $this->tpl=$tpl;
    }/*}}}*/

    function sub_update_nomor_skl ($base) /*{{{*/
    {
        #if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

        $mcid = $this->get_var('mcid', 0);
        $no_skl = $this->get_var('no_skl');

        $base->db->BeginTrans();

        $sql = "UPDATE mom_child SET nomor_skl = '$no_skl' WHERE mcid = ".$mcid;
        $ok = $base->dbQuery($sql);

        if ($base->db->debug) {
            $base->db->RollbackTrans();
            $result = 0;
        }

        if ($ok) {
            $base->db->CommitTrans();
            $result = 1;
        } else {
            $base->db->RollbackTrans();
            $result = 2;
        }

        $dtJSON[] = array(
            'result'    => $result,
        );

        die(json_encode($dtJSON));
    } /*}}}*/

    function sub_surat_keterangan_lahir_old($base)/*{{{*/
    {
        //$base->db->debug="true";
        $regpid = $this->get_var('regpid');
        $pid = $this->get_var('pid');
        //$tpl = $base->_get_tpl('surat_keterangan_lahir.html');
        $tpl = $base->_get_tpl('surat_keterangan_lahir_new.html');
        $d = new DateParse;
        $this->_fill_static_suratkelahiran($base,$tpl);
        $this->_fill_dynamic_suratkelahiran($base,$tpl);        
        $this->tpl=$tpl;
    }/*}}}*/
    
    //----------------detail bayi-------------
    function sub_detail_bayi($base)/*{{{*/
    {
        // 110681
        // if($_SESSION['userdata']->pid==1) $base->db->debug=true;
        //$base->db->debug="true";
        $regpid = $this->get_var('regpid');
        $pid = $this->get_var('pid');
        // $tpl = $base->_get_tpl('detail_bayi.html');
        $tpl = $base->_get_tpl('detail_bayi_new.html');
        $tpl->Assign('MSG',$this->get_var('pesan'));
        $d = new DateParse;
        $this->_fill_static_detailbayi($base,$tpl);
        $this->_fill_dynamic_detailbayi($base,$tpl);        
        
        $vmod = $this->get_var('person_vkpop_none');        
        if($vmod == 'yes') {
            $tpl->assign(array(         
                'none'  =>  'none',
            ));
        }

        $this->tpl=$tpl;
    }/*}}}*/

        //----------------detail bayi edit-------------
    function sub_detail_bayi_edit($base)/*{{{*/
    {
        // 110681
        $regpid = $this->get_var('regpid');
        $pid = $this->get_var('pid');
        // $tpl = $base->_get_tpl('detail_bayi_edit.html');
        $tpl = $base->_get_tpl('detail_bayi_edit_new.html');
        $tpl->Assign('MSG',$this->get_var('pesan'));
        $d = new DateParse;
        $this->_fill_static_detailbayi($base,$tpl);
        $this->_fill_dynamic_detailbayi($base,$tpl);        
        
        $vmod = $this->get_var('person_vkpop_none');        
        if($vmod == 'yes') {
            $tpl->assign(array(         
                'none'  =>  'none',
            ));
        }
        
        $this->tpl=$tpl;
    }/*}}}*/
    
    function sub_kelahiran_act_edit($base)/*{{{*/
    {
        //if ($this->S['userdata']->pid == 1) $base->db->debug=true;
        $pid = $this->get_var('pid');
        $regpid = $this->get_var('regpid');
        $mcid = $this->get_var('mcid');
        $pid_bayi = $this->get_var('pid_bayi');
        $regpid_bayi = $this->get_var('child_regpid');
				$from = $this->get_var('from');
				$d = new dateparse;
        
        $ok = TRUE;
        $base->kcfg['soft_error'] = true;
        $base->db->beginTrans();
         
        //edit data bayi jika ada kesalahan, hanya tempat dan tgl lahir dan jenis kelamin
        $record['birth_place']  = $this->get_var('birth_place');
        $record['sex']          = $this->get_var('sex_bayi');
        // $date_birth_bayi = "{$this->P['byear']}-{$this->P['bmonth']}-{$this->P['bdate']}";
        $date_birth_bayi = $d->iddate2isodate($this->get_var('date_birth', date('d-m-Y')));
        $record['date_birth']   = $date_birth_bayi;
        // $record['time_birth']   = $this->get_var('jam').":".$this->get_var('menit').":00";
        $record['time_birth']   = $this->get_var('time_birth', date('H:i'));
        $record['modify_id']    = $_SESSION['userdata']->pid;
        $record['blood_group']  = $this->get_var('gol_darah');
        $sql    = "SELECT * FROM person WHERE pid=$pid_bayi";
        $rs     = $base->dbquery($sql);
        $sqli = $base->db->getUpdateSQL($rs,$record);
        if($sqli!="") $ok = $base->dbQuery($sqli);
        
        //edit data ibu jika ada kesalahan
        $record2['kd_kerjaan'] = $this->P['kd_kerjaan'];
        if($record2['kd_kerjaan'] == 'K01') $record2['job'] = 'Pelajar/Mahasiswa';
        elseif($record2['kd_kerjaan'] == 'K02') $record2['job'] = 'Akademik/Pengajar';
        elseif($record2['kd_kerjaan'] == 'K13') $record2['job'] = 'Ibu Rumah Tangga';
        elseif($record2['kd_kerjaan'] == 'K03') $record2['job'] = 'Karyawan Swasta';
        elseif($record2['kd_kerjaan'] == 'K09') $record2['job'] = 'Tidak Bekerja';
        elseif($record2['kd_kerjaan'] == 'K10') $record2['job'] = 'Lain-Lain';
        elseif($record2['kd_kerjaan'] == 'K05') $record2['job'] = 'Pemerintahan/Militer';
        elseif($record2['kd_kerjaan'] == 'K08') $record2['job'] = 'Karyawan BUMN';
        elseif($record2['kd_kerjaan'] == 'K07') $record2['job'] = 'Profesional (dokter, pengacara, dll)';
        elseif($record2['kd_kerjaan'] == 'K06') $record2['job'] = 'Pensiunan';
        elseif($record2['kd_kerjaan'] == 'K04') $record2['job'] = 'Wiraswasta';
        elseif($record2['kd_kerjaan'] == 'K12') $record2['job'] = 'Atlit';
    elseif($record2['kd_kerjaan'] == 'K11') $record2['job'] = 'PNS';

        $record2['nat_id_nr']   = $this->get_var('idcard_ibu');
        $record2['addr_str1']   = $this->get_var('addr_ibu');
        $record2['modify_id']   = $_SESSION['userdata']->pid;
    
        $sql    = "SELECT * FROM person WHERE pid=$pid";
        $rs     = $base->dbquery($sql);
        $sqli = $base->db->getUpdateSQL($rs,$record2);
        if($sqli!="") $ok = $base->dbQuery($sqli);
        
        
        // insert mom_child
        $record3['oboid']   = $this->get_var('oboid',null);
        $record3['panjang'] = $this->get_var('panjang');
        $record3['berat']   = $this->get_var('berat');
        $record3['apgar_skor']=$this->get_var('apgar_skor');
        $record3['lk_kepala'] = $this->get_var('lkpl');
        $record3['kel_fisik'] = $this->get_var('kel_fisik');
        $record3['modify_id']= $_SESSION['userdata']->pid;
        
        // BEGIN HAEKAL 27 November 2007 : Riwayat Kehamilan dan Persalinan
        $record3['apgar_skor_5'] = $this->get_var('apgar_skor_5');
        $record3['lk_dada'] = $this->get_var('ldada');
        $record3['labor_que'] = $this->get_var('kelahiran_ke');
        $record3['gestasi'] = $this->get_var('gestasi');
        $record3['preg_g'] = $this->get_var('pregnant_g');
        $record3['preg_p'] = $this->get_var('pregnant_p');
        $record3['preg_a'] = $this->get_var('pregnant_a');
        $record3['pregnant_complication'] = $this->get_var('pregnant_complication');
        $record3['presentation'] = $this->get_var('precentace');
        $record3['partus'] = $this->get_var('partus');
        $record3['partus_complication'] = $this->get_var('partus_complication');
        $record3['placenta_weight'] = $this->get_var('placenta_weight');
        $record3['placenta_measure'] = $this->get_var('placenta_measure');
        $record3['placenta_anomaly'] = $this->get_var('placenta_anomaly');
        // END HAEKAL 27 November 2007 : Riwayat Kehamilan dan Persalinan
        
        //icep 240913
        $record3['single_multiple_labor'] = $this->get_var('tunggal_kembar');
        $record3['spontan_labor'] = $this->get_var('kelahiran_normal');
        $record3['spontan_labor_txt'] = $this->get_var('spontan_labor_txt');
        $record3['anak_ke'] = $this->get_var('anak_ke');
        $record3['pathological_labor'] = $this->get_var('kelahiran_tdk');
        $record3['jml_kembar'] = ($this->get_var('tunggal_kembar')=='kembar')? $this->get_var('jml_kembar') : '';
        $record3['doctor_id'] = $this->get_var('doctor_id');
        $record3['nama_bayi'] = $this->get_var('nm_bayi');
        $record3['nama_ayah'] = $this->get_var('nama_ayah');
        $record3['nat_id_nr_ayah'] = $this->get_var('idcard_ayah');
        $record3['job_ayah'] = $this->get_var('job_ayah');
        $record3['addr_str_ayah'] = $this->get_var('addr_ayah');
        $record3['nama_ibu_skl'] = $this->get_var('nama_ibu_skl');
        $record3['doctor_id_p'] = $this->get_var('doctor_id_p'); //cv 11-11-14
        $record3['bblr'] = $this->get_var('bblr');
        $record3['is_tgl_akte'] = $this->get_var('is_tgl_akte');
        $record3['tgl_akte'] = $this->get_var('tgl_akte');
        $record3['nomor_skl'] = $this->get_var('nomor_skl');
        $record3['doctor_jabatan'] = $this->get_var('doctor_jabatan');
        $record3['doctor_sip'] = $this->get_var('doctor_sip');
        $record3['pihak_rs'] = $this->get_var('pihak_rs');

        $record3['komplikasi_bayi'] = $this->get_var('komplikasi_bayi');
        $record3['metode_kanguru'] = $this->get_var('metode_kanguru','f','txt');
        $record3['imd'] = $this->get_var('imd', 'f', 'txt');

        $is_dead = $this->get_var('keadaan');
        $dead_time = $this->get_var('dead_time').' '.$this->get_var('h2').':'.$this->get_var('mnt2').':00';
        if ($is_dead == 'f') {
            $is_dead = $is_dead == 'f' ? 't' : 'f';
            $record3['is_dead'] = $is_dead;
            $record3['dead_time'] = $dead_time;
            $record3['dead_notes'] = $this->get_var('reason_die');
            $record3['lahir_mati'] = $this->get_var('lahir_mati');
        }
        
        //cv 311014
        if($record3['job_ayah'] =='Lain-Lain')
            $record3['job_ayah_txt'] = $this->get_var('job_ayah_text');
        else
            $record3['job_ayah_txt'] = '';
        
        if($this->P['kd_kerjaan']=='K10')
            $record3['job_ibu_txt'] = $this->get_var('job_ibu_text');
        else
            $record3['job_ibu_txt'] = '';
        //end cv
        
        $record3['is_banktalipusat'] = $this->get_var('is_banktalipusat','f');//menggunakan bank tali pusat apa tidak
        
        $sql    = "SELECT * FROM mom_child WHERE mcid=$mcid";
        $rs     = $base->dbquery($sql);
        $sqli = $base->db->getUpdateSQL($rs,$record3);
        if($sqli!="") $ok = $base->dbQuery($sqli);
        
        //B : cv 031214, data untuk bank tali pusat
        if($this->get_var('is_banktalipusat')=='t'){
            $tgl_pengambilan_tp = explode('-',$this->get_var('tgl_pengambilan_tp'));
            $jam_tp = $this->get_var('jam_tp');
            $tgl_pengambilan_tp = $tgl_pengambilan_tp[2].'-'.$tgl_pengambilan_tp[1].'-'.$tgl_pengambilan_tp[0].' '.$jam_tp[0].':'.$jam_tp[1].':00';
            
            //cek pbtpid
            $cek_pbtpid = @intval($base->dbgetone("SELECT pbtpid FROM patient_bank_tali_pusat WHERE mcid = ".$mcid));
            
            $rec_btp = array();
            $rec_btp['btpid']           = $this->get_var('btpid');
            $rec_btp['doctor_id']       = $this->get_var('doctor_id_btp');
            $rec_btp['tgl_pengambilan'] = $tgl_pengambilan_tp;
            $rec_btp['keterangan']      = $this->get_var('ket_bank_tali_pusat','');
            
            if(!$cek_pbtpid){
                $rec_btp['pbtpid']          = @intval($base->dbgetone("SELECT MAX(pbtpid) FROM patient_bank_tali_pusat")) + 1;
                $rec_btp['mcid']            = $mcid;
                $rec_btp['mompid']          = $pid;
                $rec_btp['childpid']        = $pid_bayi;
                $rec_btp['mom_regpid']      = $regpid;
                $rec_btp['child_regpid']    = $regpid_bayi;
                $rec_btp['create_id']       = $_SESSION['userdata']->pid;
                
                $sql    = "SELECT * FROM patient_bank_tali_pusat WHERE 1=2";
                $rs     = $base->dbquery($sql);
                $sqli = $base->db->getInsertSQL($rs,$rec_btp);
            }else{
                $rec_btp['modify_id']       = $_SESSION['userdata']->pid;
                
                $sql    = "SELECT * FROM patient_bank_tali_pusat WHERE pbtpid=".$cek_pbtpid;
                $rs     = $base->dbquery($sql);
                $sqli = $base->db->getUpdateSQL($rs,$rec_btp);
            }
            if($sqli!="") $ok = $base->dbQuery($sqli);
        }
        //E : cv 031214, data untuk bank tali pusat
                
                 /* $record4['addr_str1']= $this->get_var('addr_ibu');
        $record4['name_real'] =  $this->get_var('nm_bayi');
        
        $sql    = "SELECT * FROM person WHERE pid=$pid_bayi";
        $rs     = $base->dbquery($sql);
        $sqli = $base->db->getUpdateSQL($rs,$record4);
        if($sqli!="") $ok = $base->dbQuery($sqli);
        */
        
        if (!$ok || $base->db->debug == true)
        {
                $base->kcfg['soft_error'] = false;
                $this->page_msg = "sql: $sql ". $msg.$base->db->errormsg();
                $base->db->rollbackTrans();
                die();//        return $this->sub_aksi_kelahiran($base);
        }
        else
        {
            $base->db->commitTrans();
        }
        $base->kcfg['soft_error'] = false;
        die("<script language='JavaScript'>window.location.replace('?mod=patient_kelahiran&regpid=$regpid&pid=$pid&".MYSID."');</script>");
    }/*}}}*/

    //--------------rrbbl-----------
    function sub_rrbbl($base)/*{{{*/
    {
        $base->kcfg['debug_level']  = 2;
        $d = new DateParse;
        $pid = $this->get_var('pid');
        $regpid = $this->get_var('regpid');
        $pidbayi = $this->get_var('pidbayi');
        if($this->get_var('printable')=='yes')$tpl = $base->_get_tpl('r2mbbl_print.html');
        else $tpl = $base->_get_tpl('r2mbbl.html');
        $sql = "SELECT a.*,b.*,AGE(cast(cast(a.date_birth as text) as timestamp)) as umur FROM person a,regpatient b WHERE a.pid=b.pid AND a.pid=$pidbayi";
        $rs = $base->dbquery($sql);

        $umur = str_replace('mon','bln',str_replace('days','hr',str_replace('years','thn',str_replace('17:00','',$rs->fields['umur']))));


        /**
         * Gets some company informations.
         * @author Firman Wandayandi <firman@php.net>, 2004/12/06 16:24:54
         */
        $c_img = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'report_image'");
        $c_name = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'company_name'");
        $c_addr = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'company_address'");
        $c_phone = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'company_phone'");
        $c_city = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'city'");
        $c_prov = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'provinsi'");
        $c_shortname = $base->dbQuery("SELECT data FROM configs WHERE confname = 'company_name_sort'");

        //sql perujuk
        $sql_doc = "SELECT a.regpid,a.doctor_id,a.referrer_diagnosis,(SELECT y.short_id||'. '||z.name_real||' '||y.ir_code FROM person z,emp y WHERE z.pid=a.doctor_id AND z.pid=y.pid) AS doctor,a.referrer_dr,a.rdid,a.reg_date,a.referrer_name,a.referrer_address FROM regpatient a WHERE a.pid=$pid ORDER BY regpid ASC";
        $rs_doc = $base->dbquery($sql_doc);
        if (!$rs_doc->EOF)
        {
            $regpid = $rs_doc->fields['regpid'];
            $diagnosa = $rs_doc->fields['referrer_diagnosis'];
            $dokter = ucwords($rs_doc->fields['doctor']);
            if ($rs_doc->fields['referrer_dr']=='Dokter ' . $c_shortname)
            {
                $nmpengirim=$dokter;
                $alamat_pengirim= "$c_addr $c_city - $c_prov";
                $telp_pengirim="<b>Phone/Fax : </b>$c_phone";
            }
            elseif ($rs_doc->fields['referrer_dr']=='Dari Luar')
            {
                
                $nmpengirim=ucwords($rs_doc->fields['referrer_name']);
                $alamat_pengirim= ucwords($rs_doc->fields['referrer_address']);
                $telp_pengirim='';
            }   
                else
            {
                $nmpengirim=ucwords($rs_doc->fields['referrer_dr']);
                $alamat_pengirim='';
                $telp_pengirim='';
            }
        }

        //tpl assign
        $tpl->assign(array(
                    'VCOMPANY'      => $c_name,
                    'VADDRESS'      => $c_addr,
                    'PHONEFAX'      => 'Phone/Fax',
                    'VPHONE'        => $c_phone,
                    'VCITY'         => $c_city,
                    'VPROV'         => $c_prov,
                    'VREPORT_IMG'   => $c_img,
                    'NM_LENGKAP'    =>  ucwords($rs->fields['name_real']).' '.ucwords($rs->fields['name_marga']),
                    'TTL'                   =>  ucwords($rs->fields['birth_place']).', '.$d->dbtstamp2string($rs->fields['date_birth']),
                    'SEX'                   =>  ucwords($base->getLang($this->get_sex($rs->fields['sex']))),
                    'AGAMA'             =>  ucwords($rs->fields['religion']),
                    'BANGSA'            =>  ucwords($rs->fields['citizenship']),
                    'SUKU'              =>  ucwords($rs->fields['ethnic_orig']),
                    'NOTELP'            =>  $rs->fields['ph_code'].'-'.$rs->fields['ph_nr'],
                    'ALMT'              =>  ucwords($rs->fields['addr_str'].' '.$rs->fields['addr_city'].' '.$rs->fields['addr_zip']),
                    'NORKM'             =>  $this->get_medical_record_id($pidbayi),
                    'NOREG'             =>  $this->get_admit_id($rs->fields['regpid']),
                    'NOKTP'             =>  $rs->fields['nat_id_nr'],
                    'NM_KEL'            =>  ucwords($rs->fields['name_marga']),
                    'TGL_REG'               =>  $d->dbtstamp2string($rs->fields['reg_date']),
                    'TGLOUT'            =>  ($rs->fields['discharge_date']!='')?$d->dbtstamp2string($rs->fields['discharge_date']):'........................',
                    'PENGIRIM'      =>  $rs->fields['referrer_dr'],
                    'DOCBMC'            => ucwords($this->_get_doctor_name($base,$rs->fields['doctor_id'])),
                    'GOL_D'             =>$rs->fields['blood_group'],
                    'ALER'              =>$rs->fields['alergy'],
                    'DIET'              =>'',
                    'WARNA_KUL'     =>'',
                    'UMUR'              =>$umur,
                    'REGPID'            =>$regpid,
                    'PID'                   =>$pid,
                    'PIDBAYI'           =>$pidbayi,
                    'NM_PENGIRIM'   =>$nmpengirim,
                    'ALMT_P'            =>($alamat_pengirim!='')?'Alamat :':'',
                    'TELP_P'            =>($telp_pengirim!='')?'Telp : ':'',
                    'ALMT_PENGIRIM' =>  $alamat_pengirim,
                    'TELP_PENGIRIM' =>  $telp_pengirim,
                    'SID'                   =>MYSID
                    ));
    
        //tentang bayi
        $sql = "SELECT a.*,b.doctor_id FROM mom_child a,regpatient b WHERE a.childpid=$pidbayi AND a.regpid=b.regpid";
        $rs = $base->dbquery($sql);
        $tpl->assign(array(
                    'BERAT'             =>  $rs->fields['berat'].' kg',
                    'PANJANG'           =>  $rs->fields['panjang'].' cm',
                    'DOKTER_BIDAN'=>    ucwords($this->_get_doctor_name($base,$rs->fields['doctor_id'])),
//                  'DOKTER_BIDAN'=>    ucwords($this->_get_doctor_name($base,$rs->fields['handle_by'])),
                    'NO_PENENG'     =>  $rs->fields['peneng']
                    ));
        
        $this->tpl = $tpl;
    }/*}}}*/
    
    //-----------Form Add kelahiran---------
    function sub_aksi_kelahiran($base)/*{{{*/
    {
        //  110681
        $regpid = $this->get_var('regpid');
        $pid = $this->get_var('pid');
        
        $tpl = $base->_get_tpl('kelahiran_assign2.html');
        $mompid = $base->dbgetOne("SELECT mompid FROM mom_child WHERE regpid='$regpid'");
        
        if (!$mompid)
            $tpl->Assign('MSG',$this->get_var('pesan').$this->page_msg);    
        else
        {
            $nama_ibu = $base->dbgetOne("SELECT name_real FROM person WHERE pid='$pid'");
	    $tpl->Assign('MSG','<p style="font-size:28px;font-weight:boled;color:red;">Data bayi untuk Ibu '.$nama_ibu.', sudah ada!</p>');//$this->get_var('pesan').$this->page_msg);
	}
        
        $this->_fill_static_assign_kelahiran($base,$tpl);
        $this->_fill_dynamic_assign_kelahiran($base,$tpl);
        
        $this->tpl = $tpl;
    }/*}}}*/

    function sub_kelahiran_act_oldd($base)/*{{{*/
    {       
        //echo $this->get_var('description');
        //die('stop');
        if ($this->S['userdata']->pid == 1) $base->db->debug = true;
        
        $pid = $this->get_var('pid');
        $regpid = $this->get_var('regpid');
        $keadaan = $this->get_var('keadaan');
        //check bed
        $peneng = $this->get_var('no_p').'#'.$this->get_var('bayi_ke');
        
        //$base -> db -> debug = true;
        $cek_peneng = $base->dbgetOne("select peneng from mom_child where peneng='$peneng'");
        //$base -> db -> debug = false;
        if($cek_peneng != '')
        {
                $this->page_msg = "No. Label sudah ada ! ";
                return $this->sub_aksi_kelahiran($base);
        }

        if ($this->get_var('hbid')=='' && $keadaan == 't')
        {
            //bed belum di assign
            $page_msg = "Error : Data Ruangan belum di Assign !";
            die("<script language='JavaScript'>window.location.replace('?mod=aksi_kelahiran&aksi=add&pesan=$page_msg&regpid=$regpid&pid=$pid&".MYSID."');</script>");
        }   
        if ($this->get_var('aksi')!='addnew')
        {
            return;
        }   
        //$base->db->debug = false;
        $ok = TRUE;
        $base->kcfg['soft_error'] = true;
        $base->db->beginTrans();
        // INSERT TO person
        $tgl = $this->get_var('y').'-'.$this->get_var('m').'-'.$this->get_var('d');
        $tgl_masuk = explode('-',$this->get_var('tgl_masuk'));
        $jam = $this->get_var('jam');
        $jam_lahir = $this->get_var('jam_lahir');
        $reg_jam_lahir = $jam_lahir[0].':'.$jam_lahir[1].':00';
        $reg_date = $tgl_masuk[2].'-'.$tgl_masuk[1].'-'.$tgl_masuk[0].' '.$jam[0].':'.$jam[1].':00';
        //echo 'tgl_masuk='.$reg_date.'\n';
        //die(date("Y-m-d H:i:s", $reg_date));
        
        // ambil data mamahnya buat data adek bayi
        $sql = "SELECT * FROM person WHERE pid=$pid";
        $rs = $base->dbquery($sql);
        
        //$pid_bayi= $base->dbGetOne("SELECT MAX(pid) FROM person");
        
        //$pid_bayi = $pid_bayi + 1;
        $seqpid = @intval($base->dbgetone('SELECT MAX(pid) FROM person')) + 1;
/*      $seqpid1 = @intval($base->dbgetone('SELECT MAX(pid) FROM person'));
        $seqpid = @intval($base->dbgetone('SELECT MAX(pid) FROM person where pid < 4444'));
            
        if ($seqpid == 4443)
        {
            $seqpid = $seqpid + 335;
        }
        else
        {
            $seqpid = $seqpid + 1;
        }
            
        if($seqpid == $seqpid1)
            $seqpid = @intval($base->dbgetone('SELECT MAX(pid) FROM person')) + 1;*/
            
        
        //cek lagi pid bayi untuk memastikan data di tabel person memangbelum ada, by cep
            $cek_seqpid = $base->dbgetOne("select pid from person where pid='$seqpid'");
        if($cek_seqpid != '')
        {
                $this->page_msg = "No. RM sudah ada ! ";
                return $this->sub_aksi_kelahiran($base);
        }   
    
        $pid_bayi = $seqpid;    
        $record['pid']          = $pid_bayi;        
        $record['name_real']    = $this->get_var('nm_bayi');        
        $record['date_birth']   = $tgl;
        $record['time_birth']   = $reg_jam_lahir;
        $record['blood_group']  = $this->get_var('gol_darah');
        //$record['addr_str']   = $rs->fields['addr_str'];
        $record['addr_str1']    = $rs->fields['addr_str1'];
        $record['name_family']  = $this->get_var('nm_kel');
        $record['addr_zip']     = $rs->fields['addr_zip'];
        $record['addr_city']    = $rs->fields['addr_city'];
        $record['kecamatan']    = $rs->fields['kecamatan'];
        $record['kelurahan']    = $rs->fields['kelurahan'];
        $record['kabupaten']    = $rs->fields['kabupaten'];
        $record['addr_province'] = $rs->fields['addr_province'];
        $record['citizenship']  = $rs->fields['citizenship'];
        $record['sex']          = $this->get_var('sex');
        $record['birth_place']  = $this->get_var('ttl');
        $record['ethnic_orig']  = $rs->fields['ethnic_orig'];
        $record['religion']     = $rs->fields['religion'];
        $record['guarantor']    = $rs->fields['name_real'];
        $record['mother_pid']   = $rs->fields['pid'];
        $record['contact_person'] = $rs->fields['name_real'];
        $record['contact_pid']  = $rs->fields['pid'];
        $record['contact_relation'] = 'Ibu';
        $record['contact_addr'] = $rs->fields['addr_str'];
        $record['contact_zip']  = $rs->fields['addr_zip'];
        $record['contact_city'] = $rs->fields['addr_city'];
        $record['contact_kecamatan'] = $rs->fields['kecamatan'];
        $record['contact_kelurahan'] = $rs->fields['kelurahan'];
        $record['contact_kabupaten'] = $rs->fields['kabupaten'];
        $record['contact_province'] = $rs->fields['addr_province'];
        $record['contact_ph_code'] = $rs->fields['ph_code'];
        $record['contact_ph_nr'] = $rs->fields['ph_nr'];
        $record['contact_mobile_nr'] = $rs->fields['mobile_nr'];
        $record['modify_id']    = $this->S['userdata']->pid;
        $record['create_id']    = $this->S['userdata']->pid;
        $record['name_marga']   = $rs->fields['name_marga'];
        $record['is_born_here'] = 't';
        $sql    = "SELECT * FROM person WHERE pid=-1";
        $rs     = $base->dbquery($sql);
        #$sqli[] = $base->db->getInsertSQL($rs,$record);
        $sqli = $base->db->getInsertSQL($rs,$record);
        $ok = $base->dbQuery($sqli);
       
        // mom's data in regpatient
        if($keadaan == 't'){
            $req_hcid = $base->dbGetOne("SELECT hcid FROM vhotel_bed WHERE hbid=".$this->get_var('hbid'));
        }
        $sql = "SELECT * FROM regpatient WHERE regpid=$regpid";
        $rs = $base->dbquery($sql);
        
        //insert regpatient bayi 
        $regpid_bayi = $base->dbGetOne("SELECT nextval('regpatient_regpid_seq')");

        if($keadaan == 'f'){
            $record2['regpid']          = $regpid_bayi;
            $record2['pid']             = $pid_bayi;
            $record2['current_dept_nr'] = $base->dbGetOne("SELECT did FROM department WHERE did='311'");
            // $record2['current_bed_nr']  = $this->get_var('hbid');
            $record2['doctor_id']       = $this->get_var('doctor_id');
            $record2['referrer_internal_dr'] = $this->get_var('doctor_id');
            $record2['reg_date']        = $reg_date;
            $record2['is_inpatient']    = 'f';
            $record2['is_perjanjian']   = 'f';
            $record2['referrer_dr']     = $rs->fields['referrer_dr'];
            $record2['financial_class_nr'] = $rs->fields['financial_class_nr'];
            $record2['modify_id']       = $this->S['userdata']->pid;
            $record2['create_id']       = $this->S['userdata']->pid;
            $record2['req_hcid']        = $req_hcid;
            $record2['reg_status'] = 'dead';
        $dead_time = $this->get_var('d2').'-'.$this->get_var('m2').'-'.$this->get_var('y2').' '.$this->get_var('h2').':'.$this->get_var('mnt2').':00';
//        if ($is_dead == 'f') {
//            $is_dead = $is_dead == 'f' ? 't' : 'f';
            $record2['is_dead'] = 't';
            $record2['dead_time'] = $dead_time;
            $record2['dead_notes'] = $this->get_var('reason_die');
  //      }
            $record2['is_discharged'] = 't';
            $record2['discharge_date'] = $tgl;
            $record2['discharge_by'] = $this->S['userdata']->pid;
            $record2['discharge_notes'] = $this->get_var('reason_die');
            $record2['bill_status'] = 2;
            $record2['validator_id'] = $this->S['userdata']->pid;
            $record2['is_in_dept'] = 'f';
        }
        else{
            $record2['regpid']          = $regpid_bayi;
            $record2['pid']             = $pid_bayi;
            $record2['current_dept_nr'] = $base->dbGetOne("SELECT did FROM department WHERE dept_code='RI'");
            $record2['current_bed_nr']  = $this->get_var('hbid');
            $record2['doctor_id']       = $this->get_var('doctor_id');
            $record2['referrer_internal_dr'] = $this->get_var('doctor_id');
            //$record2['doctor_id']     = $rs->fields['doctor_id'];
            //$record2['reg_date']      = date("Y-m-d H:i:s");
            $record2['reg_date']        = $reg_date;
            $record2['is_inpatient']    = 't';
            $record2['is_in_dept']      = 't';
            $record2['is_perjanjian']   = 'f';
            $record2['referrer_dr']     = $rs->fields['referrer_dr'];
            $record2['financial_class_nr'] = $rs->fields['financial_class_nr'];
            $record2['modify_id']       = $this->S['userdata']->pid;
            $record2['create_id']       = $this->S['userdata']->pid;
            $record2['req_hcid']        = $req_hcid;
        }

        /*if ($this->get_var('keadaan')=='f')
        {
            $record2['reg_status'] = 'dead';
            $record2['is_discharged'] = 't';
            $record2['discharge_date'] = $tgl;
            $record2['discharge_by'] = $this->S['userdata']->pid;
            $record2['discharge_notes'] = $this->get_var('reason_die');
            $record2['bill_status'] = 2;
            $record2['validator_id'] = $this->S['userdata']->pid;
            $record2['is_in_dept'] = 'f';
        }*/

        $sql = "SELECT * FROM regpatient WHERE regpid=-1";
        $rs = $base->dbquery($sql);
        $sqli = $base->db->getInsertSQL($rs,$record2);
        if($ok) $ok = $base->dbQuery($sqli);
        
        // booking kamar buat si bayi - jika bayinya hidup baru insert (isal - 17 juli 2019)
        if($keadaan == 't'){
            $sqli = "UPDATE hotel_bed SET is_booked='t',start_booked='$reg_date',modify_id=".$this->S['userdata']->pid." WHERE hbid=".$this->get_var('hbid');
            if($ok) $ok = $base->dbQuery($sqli);
        }
        
        //echo $this->get_var('oboid');
        
        /*if ($this->get_var('keadaan')=='f')
        {
            $exit_date = date("Y-m-d H:i:s");
            $create_id=$this->S['userdata']->pid;
            $sqp = "SELECT a.stdprice FROM hotel_class a,hotel_room b,hotel_bed c WHERE (c.hbid=".$this->get_var('hbid')." AND c.hrid=b.hrid AND b.hcid=a.hcid)";
            $price = $base->dbGetOne($sqp);         
                                        
            $sqli = "INSERT INTO patient_bed_usage(regpid,hbid,price_per_day,start_date,exit_date,modify_id,create_id) 
                                VALUES ($regpid_bayi,".$this->get_var('hbid').",$price,NOW(),NOW(),$create_id,$create_id)";
            if($ok) $ok = $base->dbquery($sqli);
        
            $sqli = "UPDATE hotel_bed
                                 SET
                                        is_booked='f',
                                        last_booked=NOW(),
                                        start_booked=NULL,
                                        modify_id='{$this->S['userdata']->pid}',
                                        modify_time=NOW()
                                 WHERE hbid = " . $this->get_var('hbid');
            if($ok) $ok = $base->dbQuery($sqli);
        }*/
        
        // insert mom_child
        $tsid               = $base->dbGetOne("SELECT nextval('mom_child_mcid_seq')");
        $record3['tsid']    = $tsid;
        $record3['mompid']  = $pid;
        $record3['childpid'] = $pid_bayi;
        $record3['oboid']   = $this->get_var('oboid',null);
        $record3['panjang'] = $this->get_var('panjang');
        $record3['berat']   = $this->get_var('berat');
        $record3['peneng']  = $peneng;
        $record3['apgar_skor']=$this->get_var('apgar_skor');
        $record3['lk_kepala'] = $this->get_var('lkpl');
        $record3['kel_fisik'] = $this->get_var('kel_fisik');
        $record3['regpid']  = $regpid;
        $record3['child_regpid']= $regpid_bayi;
        $record3['create_id']= $this->S['userdata']->pid;
        $record3['modify_id']= $this->S['userdata']->pid;
        $record3['child_reg_date']= 'now()';
        
        // BEGIN HAEKAL 27 November 2007 : Riwayat Kehamilan dan Persalinan
        $record3['apgar_skor_5'] = $this->get_var('apgar_skor_5');
        $record3['lk_dada'] = $this->get_var('ldada');
        $record3['labor_que'] = $this->get_var('kelahiran_ke');
        $record3['gestasi'] = $this->get_var('gestasi');
        $record3['preg_g'] = $this->get_var('pregnant_g');
        $record3['preg_p'] = $this->get_var('pregnant_p');
        $record3['preg_a'] = $this->get_var('pregnant_a');
        $record3['pregnant_complication'] = $this->get_var('pregnant_complication');
        $record3['presentation'] = $this->get_var('precentace');
        $record3['partus'] = $this->get_var('partus');
        $record3['partus_complication'] = $this->get_var('partus_complication');
        $record3['placenta_weight'] = $this->get_var('placenta_weight');
        $record3['placenta_measure'] = $this->get_var('placenta_measure');
        $record3['placenta_anomaly'] = $this->get_var('placenta_anomaly');
        // END HAEKAL 27 November 2007 : Riwayat Kehamilan dan Persalinan

        //addd icep
        $record3['single_multiple_labor'] = $this->get_var('tunggal_kembar');
        $record3['spontan_labor'] = $this->get_var('kelahiran_normal');
        $record3['pathological_labor'] = $this->get_var('kelahiran_tdk');
        $record3['jml_kembar'] = ($this->get_var('tunggal_kembar')=='kembar')? $this->get_var('jml_kembar') : '';
        //die($record3['spontan_labor']);
        
        //khusus family, untuk nama bayi dan dokter penanggung jawab harus bisa di edit, dan itu tidak ada hubungannya dengan registrasi bayi atau data bayi
        //untuk nama dan dokter penanggung jawab di simpan juga di mom_child untuk keperluan SKL 
        $record3['nama_bayi'] = $this->get_var('nm_bayi');
        $record3['doctor_id'] = $this->get_var('doctor_id');
        $record3['doctor_id_p'] = $this->get_var('doctor_id_p');//id dokter penolong
        $record3['is_banktalipusat'] = $this->get_var('is_banktalipusat','f');//menggunakan bank tali pusat apa tidak
        $record3['bblr'] = $this->get_var('bblr', 'f');
        $record3['is_tgl_akte'] = $this->get_var('is_tgl_akte','f');//menggunakan tanggal akte lahir atau tidak
        $record3['tgl_akte'] = $this->get_var('tgl_akte');
        //die("kelahirake".$record3['labor_que']);

         // Jika ketika lahir statusnya meninggal jangan langsung discharge, tapi buat status aja di mom_childnya
        // status pasien meninggalnya tetep ketika pasien discharge
        $is_dead = $this->get_var('keadaan');
        $dead_time = $this->get_var('d2').'-'.$this->get_var('m2').'-'.$this->get_var('y2').' '.$this->get_var('h2').':'.$this->get_var('mnt2').':00';
        if ($is_dead == 'f') {
            $is_dead = $is_dead == 'f' ? 't' : 'f';
            $record3['is_dead'] = $is_dead;
            $record3['dead_time'] = $dead_time;
            $record3['dead_notes'] = $this->get_var('reason_die');
        }

        // Generate Nomor SKL
        $blnbayi = date('m', strtotime($record['date_birth']));
        $blnbayi = $blnbayi < 10 ? str_replace('0', '', $blnbayi) : $blnbayi;
        $yearnow = date('Y', strtotime($record['date_birth']));
        $newsklseq = @intval($base->dbGetone("SELECT COUNT(*) FROM mom_child WHERE DATE_PART('YEAR', child_reg_date) = ".$yearnow)) + 1;
        $newsklseq = str_pad($newsklseq, 4, "0", STR_PAD_LEFT);
        $record3['nomor_skl'] = $newsklseq.'/SKL/RM/RSIAHUMANA/'.$blnbayi.'/'.$newsklseq;
        
        $sql    = "SELECT * FROM mom_child WHERE mcid=-1";
        $rs     = $base->dbquery($sql);
        $sqli = $base->db->getInsertSQL($rs,$record3);
        if($ok) $ok = $base->dbQuery($sqli);
        
        //B : cv 031214, data untuk bank tali pusat
        if($this->get_var('is_banktalipusat')=='t'){
            $tgl_pengambilan_tp = explode('-',$this->get_var('tgl_pengambilan_tp'));
            $jam_tp = $this->get_var('jam_tp');
            $tgl_pengambilan_tp = $tgl_pengambilan_tp[2].'-'.$tgl_pengambilan_tp[1].'-'.$tgl_pengambilan_tp[0].' '.$jam_tp[0].':'.$jam_tp[1].':00';
            //echo 'tgl_pengambilan_tp='.$tgl_pengambilan_tp.'<br>';
            
            $seqpbtpid = @intval($base->dbgetone('SELECT MAX(pbtpid) FROM patient_bank_tali_pusat')) + 1;
            $rec_btp = array();
            $rec_btp['pbtpid']          = $seqpbtpid;
            $rec_btp['mcid']            = $base->dbgetone("SELECT currval('mom_child_mcid_seq')");
            $rec_btp['mompid']          = $pid;
            $rec_btp['childpid']        = $pid_bayi;
            $rec_btp['mom_regpid']      = $regpid;
            $rec_btp['child_regpid']    = $regpid_bayi;
            $rec_btp['btpid']           = $this->get_var('btpid');
            $rec_btp['doctor_id']       = $this->get_var('doctor_id_btp');
            $rec_btp['tgl_pengambilan'] = $tgl_pengambilan_tp;
            $rec_btp['keterangan']      = $this->get_var('ket_bank_tali_pusat','');
            $rec_btp['create_id']       = $this->S['userdata']->pid;
            
            $sql    = "SELECT * FROM patient_bank_tali_pusat WHERE 1=2";
            $rs     = $base->dbquery($sql);
            $sqli = $base->db->getInsertSQL($rs,$rec_btp);
            if($ok) $ok = $base->dbQuery($sqli);
        }
        //E : cv 031214, data untuk bank tali pusat

        // START: AUTO CHARGE GELANG PASIEN, 27-06-2016
        $docid = $this->get_var('doctor_id');
        $userid = $this->S['userdata']->pid;
        $mydate = $reg_date;
        #jika bayinya hidup baru select (isal - 17 juli 2019)
        if($keadaan == 't'){
            $myhcid = $base->dbGetone("SELECT hcid FROM vhotel_allbed WHERE hbid = ".$this->get_var('hbid'));
            $myhcid = $base->dbGetone("SELECT get_effective_hcid($myhcid, $regpid_bayi)");
        }
        $myinput_date = $this->_get_tanggal_periode_tarif($base, $regpid_bayi, $mydate);
        $gelang_pasien = $this->get_var('gelang_pasien');
        $ifirm_id = $base->dbGetone("SELECT COALESCE(ifirm_id, 0) FROM regpatient WHERE regpid = ".$regpid);
        $auto_charge_gelang = $base->dbGetone("SELECT data FROM configs_rs WHERE confname = 'use_autocharge_treatment_reg_ri'");

        if ($gelang_pasien == 't' && $auto_charge_gelang == 't') {
            $sqlg = "SELECT a.ptiid
                    FROM poly_tdk_list a, poly_tdk_list_sub aa, poly_tdk_sub c
                    WHERE a.ptiid = aa.ptiid AND aa.ptsid = c.ptsid AND c.did = 54 AND a.is_autocharge IS TRUE";
            $rsg = $base->dbQuery($sqlg);

            while (!$rsg->EOF) {
                $ptiid = $rsg->fields['ptiid'];

                $mypttid = $base->dbGetone("SELECT pttid
                                            FROM poly_tdk_tarif
                                            WHERE ptiid = $ptiid AND hcid = $myhcid AND ttid = (SELECT ttid FROM person WHERE pid = $docid)
                                                AND fgid = COALESCE((SELECT fgid FROM insurance_firm WHERE ifirm_id = COALESCE($ifirm_id, 0)), 1)
                                                AND periode_start <= '$myinput_date' AND is_active IS TRUE AND tarif_tdk > 0
                                            ORDER BY periode_start DESC LIMIT 1");

                if ($mypttid == '')
                    $mypttid = $base->dbGetone("SELECT pttid
                                                FROM poly_tdk_tarif
                                                WHERE ptiid = $ptiid AND hcid = $myhcid AND ttid = (SELECT ttid FROM person WHERE pid = $docid)
                                                    AND fgid = 1 AND periode_start <= '$myinput_date' AND is_active IS TRUE AND tarif_tdk > 0
                                                ORDER BY periode_start DESC LIMIT 1");

                if ($mypttid != '') {
                    $sqli = "INSERT INTO patient_tindakan (regpid, tgl_tindakan, doctor_id, ptiid, modify_id, create_id, jumlah, pttid, did)
                                VALUES ($regpid_bayi, '$mydate', $docid, $ptiid, $userid, $userid, 1, $mypttid, 54)";
                    $ok = $base->dbQuery($sqli);
                }

                $rsg->MoveNext();
            }
        }
        // END: AUTO CHARGE GELANG PASIEN, 27-06-2016
        
        // asalnya pakai trigger tapi karena tidak jalan jadi di coding saja biar enak ngetresna
        // start : punten ngiring ngedit by haekal 
        $sts = "SELECT * FROM tarif_statis a WHERE a.tstype <> 3 AND a.charge_to=3";
        $ts = $base->dbQuery($sts);
        $gmtid = NULL; // gmtid = sementara NULL
            
        if(!$ts->EOF)
        {
            //edit nirwan feb 2009 ... haekal lupa kasih coaid ... udah ditambahin kal
            $sqli = "INSERT INTO bill_patient_row (gmtid,regpid,bphid,bill_id,amount,numcount,discount,description,modify_id,create_id,input_date,coaid) VALUES (NULL,".$regpid_bayi.",1,".$tsid.",".$ts->fields['amount'].",1,0,'".$ts->fields['tsname']."',".$this->S['userdata']->pid.",".$this->S['userdata']->pid.",'now()',".$ts->fields['coaid_inpatient'].")";
            //echo $sqli;
            if($ok) $ok = $base->dbQuery($sqli);
        }
        
        // end : punten ngiring ngedit by haekal 
        
        //MULAI TRANSAKSI DISINI SAJAH
        //$base->kcfg['soft_error'] = true;
        //$base->db->beginTrans();
        /*
        foreach($sqli as $k => $v)
        {
            $ok = $base->dbQuery($v);
            if(!$ok) break;
        }
        */
        if (!$ok || $base->db->debug == true)
        {
                $base->kcfg['soft_error'] = false;
                $this->page_msg = "sql: $sql ". $msg.$base->db->errormsg();
                $base->db->rollbackTrans();
                die();//        return $this->sub_aksi_kelahiran($base);
        }
        else
        {
            $base->db->commitTrans();
        }
        $base->kcfg['soft_error'] = false;
        die("<script language='JavaScript'>top.window.location.replace('index5.php#m/patient/patient_profile/?pid=$pid_bayi&regpid_bayi=$regpid".MYSID."');</script>");
    }/*}}}*/

    function sub_kelahiran_act($base)/*{{{*/
    {
        // if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;
        
        $pid = $this->get_var('pid');
        $regpid = $this->get_var('regpid');
        //check bed
        $peneng = $this->get_var('no_p').'#'.$this->get_var('bayi_ke');
        
        //$base -> db -> debug = true;
        $cek_peneng = $base->dbgetOne("select peneng from mom_child where peneng='$peneng'");
        //$base -> db -> debug = false;
        if($cek_peneng != '')
        {
                $this->page_msg = "No. Label sudah ada ! ";
                return $this->sub_aksi_kelahiran($base);
        }

        if ($this->get_var('hbid')=='')
        {
            //bed belum di assign
            $page_msg = "Error : Data Ruangan belum di Assign !";
            die("<script language='JavaScript'>window.location.replace('?mod=aksi_kelahiran&aksi=add&pesan=$page_msg&regpid=$regpid&pid=$pid&".MYSID."');</script>");
        }   
        if ($this->get_var('aksi')!='addnew')
        {
            return;
        }   
        //$base->db->debug = false;
        $ok = TRUE;
        $base->kcfg['soft_error'] = true;
        $base->db->beginTrans();
        // INSERT TO person
        $tgl = $this->get_var('y').'-'.$this->get_var('m').'-'.$this->get_var('d');
        $tgl_masuk = explode('-',$this->get_var('tgl_masuk'));
        $jam = $this->get_var('jam');
        $jam_lahir = $this->get_var('jam_lahir');
        $reg_jam_lahir = $jam_lahir[0].':'.$jam_lahir[1].':00';
        $reg_date = $tgl_masuk[2].'-'.$tgl_masuk[1].'-'.$tgl_masuk[0].' '.$jam[0].':'.$jam[1].':00';
        //echo 'tgl_masuk='.$reg_date.'\n';
        //die(date("Y-m-d H:i:s", $reg_date));
        
        // ambil data mamahnya buat data adek bayi
        $sql = "SELECT * FROM person WHERE pid=$pid";
        $rs = $base->dbquery($sql);
        
        //$pid_bayi= $base->dbGetOne("SELECT MAX(pid) FROM person");
        
        //$pid_bayi = $pid_bayi + 1;
        $seqpid = @intval($base->dbgetone('SELECT MAX(pid) FROM person')) + 1;
/*      $seqpid1 = @intval($base->dbgetone('SELECT MAX(pid) FROM person'));
        $seqpid = @intval($base->dbgetone('SELECT MAX(pid) FROM person where pid < 4444'));
            
        if ($seqpid == 4443)
        {
            $seqpid = $seqpid + 335;
        }
        else
        {
            $seqpid = $seqpid + 1;
        }
            
        if($seqpid == $seqpid1)
            $seqpid = @intval($base->dbgetone('SELECT MAX(pid) FROM person')) + 1;*/
            
        
        //cek lagi pid bayi untuk memastikan data di tabel person memangbelum ada, by cep
            $cek_seqpid = $base->dbgetOne("select pid from person where pid='$seqpid'");
        if($cek_seqpid != '')
        {
                $this->page_msg = "No. RM sudah ada ! ";
                return $this->sub_aksi_kelahiran($base);
        }   
    
        $pid_bayi = $seqpid;    
        $record['pid']          = $pid_bayi;        
        $record['name_real']    = $this->get_var('nm_bayi');        
        $record['date_birth']   = $tgl;
        $record['time_birth']   = $reg_jam_lahir;
        $record['blood_group']  = $this->get_var('gol_darah');
        //$record['addr_str']   = $rs->fields['addr_str'];
        $record['addr_str1']    = $rs->fields['addr_str1'];
        $record['name_family']  = $this->get_var('nm_kel');
        $record['addr_zip']     = $rs->fields['addr_zip'];
        $record['addr_city']    = $rs->fields['addr_city'];
        $record['kecamatan']    = $rs->fields['kecamatan'];
        $record['kelurahan']    = $rs->fields['kelurahan'];
        $record['kabupaten']    = $rs->fields['kabupaten'];
        $record['addr_province'] = $rs->fields['addr_province'];
        $record['citizenship']  = $rs->fields['citizenship'];
        $record['sex']          = $this->get_var('sex');
        $record['birth_place']  = $this->get_var('ttl');
        $record['ethnic_orig']  = $rs->fields['ethnic_orig'];
        $record['title']  = 'By.';
        $record['religion']     = $rs->fields['religion'];
        $record['guarantor']    = $rs->fields['name_real'];
        $record['mother_pid']   = $rs->fields['pid'];
        $record['contact_person'] = $rs->fields['name_real'];
        $record['contact_pid']  = $rs->fields['pid'];
        $record['contact_relation'] = 'Ibu';
        $record['contact_addr'] = $rs->fields['addr_str'];
        $record['contact_zip']  = $rs->fields['addr_zip'];
        $record['contact_city'] = $rs->fields['addr_city'];
        $record['contact_kecamatan'] = $rs->fields['kecamatan'];
        $record['contact_kelurahan'] = $rs->fields['kelurahan'];
        $record['contact_kabupaten'] = $rs->fields['kabupaten'];
        $record['contact_province'] = $rs->fields['addr_province'];
        $record['contact_ph_code'] = $rs->fields['ph_code'];
        $record['contact_ph_nr'] = $rs->fields['ph_nr'];
        $record['contact_mobile_nr'] = $rs->fields['mobile_nr'];
        $record['modify_id']    = $_SESSION['userdata']->pid;
        $record['create_id']    = $_SESSION['userdata']->pid;
        $record['name_marga']   = $rs->fields['name_marga'];
        $record['is_born_here'] = 't';
        $sql    = "SELECT * FROM person WHERE pid=-1";
        $rs     = $base->dbquery($sql);
        #$sqli[] = $base->db->getInsertSQL($rs,$record);
        $sqli = $base->db->getInsertSQL($rs,$record);
        $ok = $base->dbQuery($sqli);
       
        // mom's data in regpatient
        $req_hcid = $base->dbGetOne("SELECT hcid FROM vhotel_bed WHERE hbid=".$this->get_var('hbid'));
        $sql = "SELECT * FROM regpatient WHERE regpid=$regpid";
        $rs = $base->dbquery($sql);
        
        //insert regpatient bayi 
        $regpid_bayi = $base->dbGetOne("SELECT nextval('regpatient_regpid_seq')");
        
        $record2['regpid']          = $regpid_bayi;
        $record2['pid']             = $pid_bayi;
        $record2['current_dept_nr'] = $base->dbGetOne("SELECT did FROM department WHERE dept_code='RI'");
        $record2['current_bed_nr']  = $this->get_var('hbid');
        $record2['doctor_id']       = $this->get_var('doctor_id');
        $record2['referrer_internal_dr'] = $this->get_var('doctor_id');
        //$record2['doctor_id']     = $rs->fields['doctor_id'];
        //$record2['reg_date']      = date("Y-m-d H:i:s");
        $record2['reg_date']        = $reg_date;
        $record2['is_inpatient']    = 't';
        $record2['is_in_dept']      = 't';
        $record2['is_perjanjian']   = 'f';
        $record2['referrer_dr']     = $rs->fields['referrer_dr'];
        $record2['financial_class_nr'] = $rs->fields['financial_class_nr'];
        $record2['modify_id']       = $_SESSION['userdata']->pid;
        $record2['create_id']       = $_SESSION['userdata']->pid;
        #$record2['req_hcid']       = $req_hcid;

        /*if ($this->get_var('keadaan')=='f')
        {
            $record2['reg_status'] = 'dead';
            $record2['is_discharged'] = 't';
            $record2['discharge_date'] = $tgl;
            $record2['discharge_by'] = $_SESSION['userdata']->pid;
            $record2['discharge_notes'] = $this->get_var('reason_die');
            $record2['bill_status'] = 2;
            $record2['validator_id'] = $_SESSION['userdata']->pid;
            $record2['is_in_dept'] = 'f';
        }*/

        $sql = "SELECT * FROM regpatient WHERE regpid=-1";
        $rs = $base->dbquery($sql);
        $sqli = $base->db->getInsertSQL($rs,$record2);
        if($ok) $ok = $base->dbQuery($sqli);
        
        // booking kamar buat si bayi
        $sqli = "UPDATE hotel_bed SET is_booked='t',start_booked='$reg_date',modify_id=".$_SESSION['userdata']->pid." WHERE hbid=".$this->get_var('hbid');
        if($ok) $ok = $base->dbQuery($sqli);
        
        //echo $this->get_var('oboid');
        
        /*if ($this->get_var('keadaan')=='f')
        {
            $exit_date = date("Y-m-d H:i:s");
            $create_id=$_SESSION['userdata']->pid;
            $sqp = "SELECT a.stdprice FROM hotel_class a,hotel_room b,hotel_bed c WHERE (c.hbid=".$this->get_var('hbid')." AND c.hrid=b.hrid AND b.hcid=a.hcid)";
            $price = $base->dbGetOne($sqp);         
                                        
            $sqli = "INSERT INTO patient_bed_usage(regpid,hbid,price_per_day,start_date,exit_date,modify_id,create_id) 
                                VALUES ($regpid_bayi,".$this->get_var('hbid').",$price,NOW(),NOW(),$create_id,$create_id)";
            if($ok) $ok = $base->dbquery($sqli);
        
            $sqli = "UPDATE hotel_bed
                                 SET
                                        is_booked='f',
                                        last_booked=NOW(),
                                        start_booked=NULL,
                                        modify_id='{$_SESSION['userdata']->pid}',
                                        modify_time=NOW()
                                 WHERE hbid = " . $this->get_var('hbid');
            if($ok) $ok = $base->dbQuery($sqli);
        }*/
        
        // insert mom_child
        $tsid               = $base->dbGetOne("SELECT nextval('mom_child_mcid_seq')");
        $record3['tsid']    = $tsid;
        $record3['mompid']  = $pid;
        $record3['childpid'] = $pid_bayi;
        $record3['oboid']   = $this->get_var('oboid',null);
        $record3['panjang'] = $this->get_var('panjang');
        $record3['berat']   = $this->get_var('berat');
        $record3['peneng']  = $peneng;
        $record3['apgar_skor']=$this->get_var('apgar_skor');
        $record3['lk_kepala'] = $this->get_var('lkpl');
        $record3['kel_fisik'] = $this->get_var('kel_fisik');
        $record3['regpid']  = $regpid;
        $record3['child_regpid']= $regpid_bayi;
        $record3['create_id']= $_SESSION['userdata']->pid;
        $record3['modify_id']= $_SESSION['userdata']->pid;
        $record3['child_reg_date']= 'now()';
        
        // BEGIN HAEKAL 27 November 2007 : Riwayat Kehamilan dan Persalinan
        $record3['apgar_skor_5'] = $this->get_var('apgar_skor_5');
        $record3['lk_dada'] = $this->get_var('ldada');
        $record3['labor_que'] = $this->get_var('kelahiran_ke');
        $record3['gestasi'] = $this->get_var('gestasi');
        $record3['preg_g'] = $this->get_var('pregnant_g');
        $record3['preg_p'] = $this->get_var('pregnant_p');
        $record3['preg_a'] = $this->get_var('pregnant_a');
        $record3['pregnant_complication'] = $this->get_var('pregnant_complication');
        $record3['presentation'] = $this->get_var('precentace');
        $record3['partus'] = $this->get_var('partus');
        $record3['partus_complication'] = $this->get_var('partus_complication');
        $record3['placenta_weight'] = $this->get_var('placenta_weight');
        $record3['placenta_measure'] = $this->get_var('placenta_measure');
        $record3['placenta_anomaly'] = $this->get_var('placenta_anomaly');
        // END HAEKAL 27 November 2007 : Riwayat Kehamilan dan Persalinan

        //addd icep
        $record3['single_multiple_labor'] = $this->get_var('tunggal_kembar');
        $record3['spontan_labor'] = $this->get_var('kelahiran_normal');
        $record3['pathological_labor'] = $this->get_var('kelahiran_tdk');
        $record3['jml_kembar'] = ($this->get_var('tunggal_kembar')=='kembar')? $this->get_var('jml_kembar') : '';
        //die($record3['spontan_labor']);
        
        //khusus family, untuk nama bayi dan dokter penanggung jawab harus bisa di edit, dan itu tidak ada hubungannya dengan registrasi bayi atau data bayi
        //untuk nama dan dokter penanggung jawab di simpan juga di mom_child untuk keperluan SKL 
        $record3['nama_bayi'] = $this->get_var('nm_bayi');
        $record3['doctor_id'] = $this->get_var('doctor_id');
        $record3['doctor_id_p'] = $this->get_var('doctor_id_p');//id dokter penolong
        $record3['is_banktalipusat'] = $this->get_var('is_banktalipusat','f');//menggunakan bank tali pusat apa tidak
        $record3['bblr'] = $this->get_var('bblr', 'f');
        $record3['is_tgl_akte'] = $this->get_var('is_tgl_akte','f');//menggunakan tanggal akte lahir atau tidak
        $record3['tgl_akte'] = $this->get_var('tgl_akte');
        //die("kelahirake".$record3['labor_que']);

         // Jika ketika lahir statusnya meninggal jangan langsung discharge, tapi buat status aja di mom_childnya
        // status pasien meninggalnya tetep ketika pasien discharge
        $is_dead = $this->get_var('keadaan');
        $dead_time = $this->get_var('d2').'-'.$this->get_var('m2').'-'.$this->get_var('y2').' '.$this->get_var('h2').':'.$this->get_var('mnt2').':00';
        if ($is_dead == 'f') {
            $is_dead = $is_dead == 'f' ? 't' : 'f';
            $record3['is_dead'] = $is_dead;
            $record3['dead_time'] = $dead_time;
            $record3['dead_notes'] = $this->get_var('reason_die');
        }
    
        // B: Generate Nomor SKL
	// Hide Kode lama
	
        /*$blnbayi = @intval(date('m', strtotime($record['date_birth'])));
        $thnbayi = date('Y', strtotime($record['date_birth']));
        $newsklseq = @intval($base->dbGetone("SELECT COUNT(*) FROM mom_child WHERE DATE_PART('MONTH', child_reg_date) = $blnbayi AND DATE_PART('YEAR', child_reg_date) = ".$thnbayi)) + 1;
        $bln_romawi = $this->format_romawi($blnbayi);
	$record3['nomor_skl'] = str_pad($newsklseq, 3, "0", STR_PAD_LEFT).'/SKL-RSIAHP/KB/'.$bln_romawi.'/'.$thnbayi;*/

	$blnbayi = (int) date('m', strtotime($record['date_birth']));
        $thnbayi = date('Y', strtotime($record['date_birth']));

	if ($thnbayi == 2026) {
		// Jika tahun 2026, ambil spesifik bulan Juli (Bulan ke-7)
		$sql = "
	SELECT COUNT(*)
	FROM mom_child
	WHERE EXTRACT(YEAR FROM child_reg_date) = $thnbayi
	AND EXTRACT(MONTH FROM child_reg_date) >= 7
    ";
	} else {
		// Jika selain 2026, ambil satu tahun full
		$sql = "
	SELECT COUNT(*)
	FROM mom_child
	WHERE EXTRACT(YEAR FROM child_reg_date) = $thnbayi
    ";
	}

        $newsklseq = (int) $base->dbGetone($sql) + 1;

        // Format bulan Romawi
        $bln_romawi = $this->format_romawi($blnbayi);

        // Generate nomor SKL
        $record3['nomor_skl'] =
            str_pad($newsklseq, 3, '0', STR_PAD_LEFT)
            . '/SKL-RSIAHP/KB/'
            . $bln_romawi
            . '/'
            . $thnbayi;

        // E: Generate Nomor SKL
    
        $sql    = "SELECT * FROM mom_child WHERE mcid=-1";
        $rs     = $base->dbquery($sql);
        $sqli = $base->db->getInsertSQL($rs,$record3);
        if($ok) $ok = $base->dbQuery($sqli);
        
        //B : cv 031214, data untuk bank tali pusat
        if($this->get_var('is_banktalipusat')=='t'){
            $tgl_pengambilan_tp = explode('-',$this->get_var('tgl_pengambilan_tp'));
            $jam_tp = $this->get_var('jam_tp');
            $tgl_pengambilan_tp = $tgl_pengambilan_tp[2].'-'.$tgl_pengambilan_tp[1].'-'.$tgl_pengambilan_tp[0].' '.$jam_tp[0].':'.$jam_tp[1].':00';
            //echo 'tgl_pengambilan_tp='.$tgl_pengambilan_tp.'<br>';
            
            $seqpbtpid = @intval($base->dbgetone('SELECT MAX(pbtpid) FROM patient_bank_tali_pusat')) + 1;
            $rec_btp = array();
            $rec_btp['pbtpid']          = $seqpbtpid;
            $rec_btp['mcid']            = $base->dbgetone("SELECT currval('mom_child_mcid_seq')");
            $rec_btp['mompid']          = $pid;
            $rec_btp['childpid']        = $pid_bayi;
            $rec_btp['mom_regpid']      = $regpid;
            $rec_btp['child_regpid']    = $regpid_bayi;
            $rec_btp['btpid']           = $this->get_var('btpid');
            $rec_btp['doctor_id']       = $this->get_var('doctor_id_btp');
            $rec_btp['tgl_pengambilan'] = $tgl_pengambilan_tp;
            $rec_btp['keterangan']      = $this->get_var('ket_bank_tali_pusat','');
            $rec_btp['create_id']       = $_SESSION['userdata']->pid;
            
            $sql    = "SELECT * FROM patient_bank_tali_pusat WHERE 1=2";
            $rs     = $base->dbquery($sql);
            $sqli = $base->db->getInsertSQL($rs,$rec_btp);
            if($ok) $ok = $base->dbQuery($sqli);
        }
        //E : cv 031214, data untuk bank tali pusat

        // START: AUTO CHARGE GELANG PASIEN, 27-06-2016
        $docid = $this->get_var('doctor_id');
        $userid = $_SESSION['userdata']->pid;
        $mydate = $reg_date;
        $myhcid = $base->dbGetone("SELECT hcid FROM vhotel_allbed WHERE hbid = ".$this->get_var('hbid'));
        $myhcid = $base->dbGetone("SELECT get_effective_hcid($myhcid, $regpid_bayi)");
        $myinput_date = $this->_get_tanggal_periode_tarif($base, $regpid_bayi, $mydate);
        $gelang_pasien = $this->get_var('gelang_pasien');
        $ifirm_id = $base->dbGetone("SELECT COALESCE(ifirm_id, 0) FROM regpatient WHERE regpid = ".$regpid);
        $auto_charge_gelang = $base->dbGetone("SELECT data FROM configs_rs WHERE confname = 'use_autocharge_treatment_reg_ri'");

        if ($gelang_pasien == 't' && $auto_charge_gelang == 't') {
            $sqlg = "SELECT a.ptiid
                    FROM poly_tdk_list a, poly_tdk_list_sub aa, poly_tdk_sub c
                    WHERE a.ptiid = aa.ptiid AND aa.ptsid = c.ptsid AND c.did = 54 AND a.is_autocharge IS TRUE";
            $rsg = $base->dbQuery($sqlg);

            while (!$rsg->EOF) {
                $ptiid = $rsg->fields['ptiid'];

                $mypttid = $base->dbGetone("SELECT pttid
                                            FROM poly_tdk_tarif
                                            WHERE ptiid = $ptiid AND hcid = $myhcid AND ttid = (SELECT ttid FROM person WHERE pid = $docid)
                                                AND fgid = COALESCE((SELECT fgid FROM insurance_firm WHERE ifirm_id = COALESCE($ifirm_id, 0)), 1)
                                                AND periode_start <= '$myinput_date' AND is_active IS TRUE AND tarif_tdk > 0
                                            ORDER BY periode_start DESC LIMIT 1");

                if ($mypttid == '')
                    $mypttid = $base->dbGetone("SELECT pttid
                                                FROM poly_tdk_tarif
                                                WHERE ptiid = $ptiid AND hcid = $myhcid AND ttid = (SELECT ttid FROM person WHERE pid = $docid)
                                                    AND fgid = 1 AND periode_start <= '$myinput_date' AND is_active IS TRUE AND tarif_tdk > 0
                                                ORDER BY periode_start DESC LIMIT 1");

                if ($mypttid != '') {
                    $sqli = "INSERT INTO patient_tindakan (regpid, tgl_tindakan, doctor_id, ptiid, modify_id, create_id, jumlah, pttid, did)
                                VALUES ($regpid_bayi, '$mydate', $docid, $ptiid, $userid, $userid, 1, $mypttid, 54)";
                    $ok = $base->dbQuery($sqli);
                }

                $rsg->MoveNext();
            }
        }
        // END: AUTO CHARGE GELANG PASIEN, 27-06-2016
        
        // asalnya pakai trigger tapi karena tidak jalan jadi di coding saja biar enak ngetresna
        // start : punten ngiring ngedit by haekal 
        # punten aksi simpan dibawah dikomen yaa, karna di humana tidak ada adm bayi - isal (6 februari 2020)
        /*
        $sts = "SELECT * FROM tarif_statis a WHERE a.tstype <> 3 AND a.charge_to=3";
        $ts = $base->dbQuery($sts);
        $gmtid = NULL; // gmtid = sementara NULL
            
        if(!$ts->EOF)
        {
            //edit nirwan feb 2009 ... haekal lupa kasih coaid ... udah ditambahin kal
            $sqli = "INSERT INTO bill_patient_row (gmtid,regpid,bphid,bill_id,amount,numcount,discount,description,modify_id,create_id,input_date,coaid) VALUES (NULL,".$regpid_bayi.",1,".$tsid.",".$ts->fields['amount'].",1,0,'".$ts->fields['tsname']."',".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",'now()',".$ts->fields['coaid_inpatient'].")";
            //echo $sqli;
            if($ok) $ok = $base->dbQuery($sqli);
        }
        */
        
        // end : punten ngiring ngedit by haekal 
        
        //MULAI TRANSAKSI DISINI SAJAH
        //$base->kcfg['soft_error'] = true;
        //$base->db->beginTrans();
        /*
        foreach($sqli as $k => $v)
        {
            $ok = $base->dbQuery($v);
            if(!$ok) break;
        }
        */
        if (!$ok || $base->db->debug == true)
        {
                $base->kcfg['soft_error'] = false;
                $this->page_msg = "sql: $sql ". $msg.$base->db->errormsg();
                $base->db->rollbackTrans();
								die();
								return $this->sub_aksi_kelahiran($base);
        }
        else
        {
            $base->db->commitTrans();
        }
        $base->kcfg['soft_error'] = false;
        # die("<script language='JavaScript'>window.location.replace('?mod=patient_kelahiran&regpid=$regpid&pid=$pid&".MYSID."');</script>");

        die("<script language='JavaScript'>top.window.location.replace('index5.php#m/patient/patient_profile/?pid=$pid_bayi&regpid_bayi=$regpid".MYSID."');</script>");
    }/*}}}*/
    
    function sub_view_roombayi($base)/*{{{*/
  {
    $tpl  = $base->_get_tpl('view_roombayi.html');
        $tpl->defineDynamicBlock('row');

        $colisi[0] = 'class="yellow"';
        $colisi[1] = '';
        $colisi[2] = 'class="green"';
        $colisi[3] = 'class="pink"';
        $colisi[4] = 'class="blue"';    
        /*
        $colisi[0] = "#FFE9A6";
        $colisi[1] = "#EAF6EC";
        $colisi[2] = "#9BCBE8";
        $colisi[3] = "#FFDFDF"; 
        */
    $hcid = $this->get_var('hcid',-1);
        $room_pref   = $this->get_var('room_pref');
    //$hcid = $base->dbGetOne("SELECT hcid FROM hotel_class WHERE class_name='Bayi'");

        //static assign
    //$sql = "SELECT class_name,hcid FROM hotel_class WHERE is_temp_closed='f' AND status <> 1";
        $sql = "SELECT class_name,hcid FROM hotel_class WHERE is_temp_closed='f' AND is_aktif = 't' ORDER BY hcid";
        $rs = $base->dbquery($sql);
    $sclass = $rs->getMenu2('hcid',$hcid,true,false,0,"onChange=submit();");
        
        $sql_room = " SELECT TRIM(a.room_prefix) AS name, TRIM(a.room_prefix) AS id 
                                    FROM hotel_room a
                                        JOIN hotel_class b ON (a.hcid=b.hcid AND b.is_temp_closed='f' AND COALESCE(b.is_aktif,'f') = 't')
                                    WHERE a.is_aktif='t' AND a.is_del='f'
                                    GROUP BY TRIM(a.room_prefix) 
                                    ORDER BY TRIM(a.room_prefix)";
        $rs_room = $base->dbquery($sql_room);
        $sroom = $rs_room->getMenu2('room_pref',$room_pref,true,0,true,'id="room_pref" onChange="submit();"');
        
    $kamar = '';
    if ($hcid != -1)
    {
      $kamar = $base->dbGetOne("SELECT class_name FROM hotel_class WHERE hcid='$hcid'");
    }
    $tpl->Assign(array(
            'KETERSEDIAAN_KAMAR_UNTUK_KELAS'   => $base->getLang('Ketersediaan Kamar '.$kamar),
            'RUANG_/_KAMAR'                    => $base->getLang('Ruang'),
            'NO._TEMPAT_TIDUR'                 => $base->getLang('No Tempat Tidur'),
            'NAMA_PASIEN'                      => $base->getLang('Nama Pasien'),
            'KET'                              => $base->getLang('Keterangan'),
            'Pasien_sudah_masuk_kamar'         => $base->getLang('Pasien sudah masuk kamar'),
            'Kamar_tidak_bisa_ditempati'       => $base->getLang('Kamar tidak bisa ditempati'),
            'Pasien_belum_masuk_kamar'         => $base->getLang('Pasien belum masuk kamar'),
            'Pasien_titipan'                     => $base->getLang('Pasien titipan'),
            'Tutup'                            => $base->getLang('tutup'),
            'JENIS_KELAMIN'                    => $base->getLang('Jenis Kelamin'),
            'NO_PASIEN'                        => $base->getLang('No. Pasien'),
            'SCLASS'                           => $sclass,
            'SROOM'                            => $sroom,
            'SID'                                                            => MYSID,
        ));
        
        $addSql = ($room_pref == '' && $hcid == '-1' ) ? " AND 1=2 " : "";
        $addSql .= ($room_pref!='') ? " AND TRIM(b.room_prefix) = TRIM('$room_pref') " : "";
        $addSql .= ($hcid!='-1') ? " AND a.hcid=$hcid " : "";

        $sql = "SELECT 
                            d.regpid,d.name_real,d.name_marga,d.sex,
                            a.is_temp_closed AS class_closed,d.is_in_dept,a.class_name,
                            b.is_temporary_closed AS room_closed,b.room_prefix,b.hrid,b.room_nr,
                            c.is_temporary_closed AS bed_closed,c.hbid,c.status,c.bed_nr,c.description
                        FROM hotel_class a,hotel_room b, hotel_bed c
                        LEFT JOIN (
                          SELECT f.pid,f.sex,f.name_real,f.name_marga,g.regpid,g.current_bed_nr,g.is_inpatient,g.is_in_dept 
                          FROM person f,regpatient g 
                          WHERE f.pid=g.pid AND g.is_discharged='f' AND g.parent_regpid IS NULL  AND g.is_inpatient='t' AND g.current_bed_nr IS NOT NULL
                        ) d ON d.current_bed_nr=c.hbid AND c.is_booked='t'
                        WHERE a.hcid=b.hcid AND b.hrid=c.hrid AND a.is_temp_closed='f' AND b.is_temporary_closed='f' AND c.is_del = 'f' AND b.is_aktif = 't'
			AND c.is_aktif is true AND c.is_del IS FALSE
                            $addSql
                        ORDER BY c.hrid,c.bed_nr";
                            
        $rs = $base->dbquery($sql);
        //if($_SESSION['userdata']->pid==1)echo "<pre>".$sql."</pre>";

        if ($rs->EOF)
        {
            $tpl->assign('row','');
        }
        $roompre=''; $roomnr='';
        while (!$rs->EOF)
        {
            if ($rs->fields['regpid'] != '') //booked
            {
                if ($rs->fields['is_in_dept']=='t') 
                {
                    $col = 0;
                    $status = $base->getLang('Terisi');
                }
                else
                {
                    $col = 2;
                    $status = $base->getLang('Booked');
                }
                $img = '<img class="bigger" src="img/icons/'. $this->get_sex_image($rs->fields['sex']) .'" align="absmiddle" border="0" alt="'.$base->getLang($this->get_sex($rs->fields['sex'])).'">';
                $noreg = $this->get_admit_id($rs->fields['regpid']);
            }
            else
            {
                $col = 1;
                $img = '';
                $noreg='';

                $class_name = trim($rs->fields['class_name']);
                $room_prefix = trim($rs->fields['room_prefix']);
                $room_nr = trim($rs->fields['room_nr']);
                $bed_nr = $rs->fields['bed_nr'];
                $hrid = $rs->fields['hrid'];
                $hbid = $rs->fields['hbid'];
                $description = trim($rs->fields['description']);
                
                $status = '<button class="btn btn-small btn-default" onClick="dopilih_kamar(\''.$class_name.'\',\''.$room_prefix.' '.$room_nr.'\',\''.$bed_nr.'\','.$hrid.','.$hbid.',\''.$description.'\');window.close();">Pilih</button>';
            }
            if (($roompre==$rs->fields['room_prefix'])&&($roomnr==$rs->fields['room_nr'])) 
            {
                $room_no='';
            }
            else
            {
                $room_no="{$rs->fields['room_prefix']} {$rs->fields['room_nr']}";
                $roompre=$rs->fields['room_prefix']; $roomnr=$rs->fields['room_nr'];
            }
            // utk status lockin
            if ($rs->fields['bed_closed']=='t') // lockin
            {
                $col = 3;
                $status = $base->getLang('Lockin');
            }
            $tpl->assignDynamic('row', array(
                    'ROOMNO'     => $room_no,
                    'CLASS_NAME' => $class_name,
                    'BEDNO'      => "{$rs->fields['bed_nr']} ",
                    'SEXIMG'     => $img,
                    'SEX'        => $base->getLang($this->get_sex($rs->fields['sex'])),
                    'NOREG'      => $noreg,
                    'NAMA'       => $rs->fields['name_real'].' '.$rs->fields['name_marga'],
                    'VKET'       => $rs->fields['description'] . "&nbsp;",
                    'BGCOL'      => $colisi[$col],
                    'STATUS'     => $status
                    ));
            $tpl->parseConcatDynamic('row');
            $rs->moveNext();
        }

    $this->tpl = $tpl;

  }/*}}}*/
    
    //=====================Private Function================
    function _fill_static_list_kelahiran($base,&$tpl)/*{{{*/
    {
        $tpl->assign(array(
                    'LIST'  =>  $base->getLang('List Kelahiran'),
                    'NO'    =>  $base->getLang('No.'),
                    'NORM' =>   $base->getLang('No. RM'),
                    'NMBAYI'    =>  $base->getLang('Nama Bayi'),
                    'TGL_LHR'   =>  $base->getLang('Tanggal Lahir'),
                    'Reg.Date' =>   $base->getLang('Tgl Reg'),
                    'NO_PEN'    =>  $base->getLang('No. Label'),
                    'FUNGSI'    =>  $base->getLang('Fungsi'),
                    'PID'   =>  $this->get_var('pid'),
                    'REGPID'    =>  $this->get_var('regpid'),
                    'ADDNEW'    =>  $base->getLang('Kelahiran Baru'),
                    'CLOSE' =>  $base->getLang('Tutup'),
                    'SID'   =>  MYSID
                    ));
    }/*}}}*/

    function _fill_static_assign_kelahiran($base,&$tpl)/*{{{*/
    {
        $tpl->assign(array(
                    'TITLE' =>  $base->getLang('Assign Data Kelahiran'),
                    'TITLE_P'   =>  $base->getLang('Data Kelahiran bayi'),
                    'NAME_BAYI' =>  $base->getLang('Nama Bayi'),
                    'NM_DOKTER' =>  $base->getLang('Dokter Penanggung Jawab'),
                    'NM_KELUARGA'   =>  $base->getLang('Nama Keluarga'),
                    'TTL'   =>  $base->getLang('Tempat, Tanggal Lahir'),
                    'TGL'   =>  $base->getLang('Tanggal'),
                    'JAM_LAHIR' =>  $base->getLang('Jam Lahir'),
                    'JAM'   =>  $base->getLang('jam'),
                    'REGISTRASI' => $base->getLang('registrasi'),
                    'JNS_KELAMIN'   =>  $base->getLang('Jenis Kelamin'),
                    'KEADAAN'   =>  $base->getLang('Bayi Terlahir Dalam Keadaan'),
                    'KEL1'  =>  $base->getLang('Laki-Laki'),
                    'KEL2'  =>  $base->getLang('Perempuan'),
                    'KEADAAN1'  =>  $base->getLang('Hidup'),
                    'KEADAAN2'  =>  $base->getLang('Meninggal'),
                    'KELAS' =>  $base->getLang('Ruangan'),
                    'BAYI_DETAIL'   =>  $base->getLang('Detail Bayi'),
                    'GOL_DARAH' =>  $base->getLang('Golongan Darah'),
                    'PANJANG'   =>  $base->getLang('Panjang Bayi'),
                    'BERAT' =>  $base->getLang('Berat Bayi'),
                    'NO_P'  =>  $base->getLang('No. Label'),
                    'LKPL'  =>  $base->getLang('Lingkar Kepala'),
                    'KEL_FISIK' =>  $base->getLang('Kelainan Fisik'),
                    'KEL_TUNGGAL_KEMBAR' => $base->getLang('Kelahiran tunggal/ kembar ke'),
                    'APGAR_SKOR'=>$base->getLang('Apgar Skor'),
                    'SUBMIT'    =>  $base->getLang('Simpan'),
                    'CANCEL'    =>  $base->getLang('Batal'),
                    'REGPID'    =>  $this->get_var('regpid'),
                    'PID'   =>  $this->get_var('pid'),
                    'jenis kelamin belum dipilih'=>$base->getLang('jenis kelamin belum dipilih'),
                    'Harap memilih kamar rawat'=>$base->getLang('Harap memilih kamar rawat'),
                    'OBOID' =>  '',
//                  'OBOID' =>  $base->dbGetOne("SELECT oboid FROM ob_order WHERE regpid=".$this->get_var('regpid')." AND is_born='t'"),
                    'KAMAR_RUANG'   =>  $base->getLang('Kamar / Ruang'),
                    'NO_TEMPAT_TIDUR'   =>  $base->getLang('No Tempat Tidur'),
                    'LIHAT_KETERSEDIAAN_KAMAR_RAWAT'    =>  $base->getLang('Pilih Kamar Rawat'),
                    'Deskripsi'             => $base->getLang('Keterangan'),
                    'KET_JAMLAHIR'          => "<font color=\"red\">( ".$base->getLang('Wajib diisi!!')." )</font>",
                    'AKSI'  =>  'addnew',
                    'Tanggal'                       => $base->getLang('Tanggal'),
                    'Bulan'                         => $base->getLang('Bulan'),
                    'Tahun'                         => $base->getLang('Tahun'),
                    'Isi_tgl/bln/thn_dengan_angka'=>$base->getLang('Isi tgl/bln/thn dengan angka'),
                    'NM_DOKTER_PL'  => $base->getLang('Dokter Penolong'),//cv 11-11-14
                    'SID'   =>  MYSID
                    ));
    }/*}}}*/

    function _fill_dynamic_assign_kelahiran($base,&$tpl)/*{{{*/     
    {
       
        $pid = $this->get_var('pid');
        $d = $this->get_var('d');       
        $m = $this->get_var('m');       
        $y = $this->get_var('y');
        
        $jam = $this->get_var('jam');
	//var_dump($jam);

	$h = $jam[0] == '' ? date('H') : $jam[0];
        $i = $jam[1] == '' ? date('i') : $jam[1];	
        
        $hl = date('H');//$jam[0];
        $il = date('i');//$jam[1];
                
        $d2 = $this->get_var('d2');     
        $m2 = $this->get_var('m2');     
        $y2 = $this->get_var('y2');
        
        $dp = new DateParse();
        $h2 = $dp->get_combo_option_hour($this->get_var('h2', date('H')));
        $mnt2 = $dp->get_combo_option_minute($this->get_var('mnt2', date('i')));
        
        $aksi = $this->get_var('aksi');
                
        if (!$d)
        {
//          $maxoboid = $base->dbGetOne("SELECT oboid FROM ob_order WHERE regpid=".@intval($this->get_var('regpid'))."");
//          $tgllahir = $base->dbGetOne("SELECT tgl_bersalin FROM ob_order WHERE regpid=".$this->get_var('regpid')." AND oboid=$maxoboid");
            $tgllahir = date('Y-m-d H:i:s',time());

            $d = substr($tgllahir,8,2);
            $m = substr($tgllahir,5,2);
            $y = substr($tgllahir,0,4);
        }       
        
        if(!$d2) {
            $tglkeluar = date('Y-m-d H:i:s',time());

            $d2 = substr($tglkeluar,8,2);
            $m2 = substr($tglkeluar,5,2);
            $y2 = substr($tglkeluar,0,4);
        }
        
        $hrid = $this->get_var('hrid');
        $nm_bayi = $this->get_var('nm_bayi');
        if (!$nm_bayi)
        {
            $nm_bayi = $base->dbGetOne("SELECT (name_real ||' '|| 'By. Ny.') AS nmbayi FROM person WHERE pid=$pid");
        }
        $nm_kel = $this->get_var('nm_kel');
        /*if (!$nm_kel)
        {
            $nm_kel = $base->dbGetOne("SELECT (myconcats(name_real,name_marga)) AS nmkel FROM person WHERE pid=$pid");
        }*/
        
        $doctor_id = $base->dbgetOne("SELECT doctor_id FROM regpatient WHERE regpid=".$this->get_var('regpid').";");

        #$sql_dokter = "SELECT nama,pid FROM list_dokter order by lower(nama)";
        $sql_dokter = "SELECT b.name_real,a.pid FROM emp a,person b,doctor_dept c
                        WHERE a.pid = b.pid AND a.empid = c.empid AND
                        b.is_doctor IS TRUE AND
                        a.is_discharged IS NOT TRUE AND c.did IN(10,3)
                        order by lower(b.name_real)";
        $rs_dokter = $base->dbquery($sql_dokter);
        $vdokter = $rs_dokter->getMenu2('doctor_id',$doctor_id,false,false,0,'class="textbox"');
        $tpl->assign('VDOKTER',$vdokter);
        
        //$company = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'company_name'");
        $city = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'city'");
        $ttl = $this->get_var('ttl', $city);
        #if (!$ttl) $ttl="Bogor Medical Center";
        
        $tgls = "<select name=\"d\">\r\n".dateparse::get_combo_option_date($d)."</select>\r\n";
        $tgls .= "<select name=\"m\">\r\n".dateparse::get_combo_option_month_long($m)."</select>\r\n";
        $tgls .= "<input type=\"text\" name=\"y\" value=\"$y\">\r\n";
        $tpl->Assign('TGLLAHIR',$tgls);
        
        $tglk = "<select name=\"d2\">\r\n".dateparse::get_combo_option_date($d2)."</select>\r\n";
        $tglk .= "<select name=\"m2\">\r\n".dateparse::get_combo_option_month_long($m2)."</select>\r\n";
        $tglk .= "<input type=\"text\" name=\"y2\" value=\"$y2\">\r\n";
        $tpl->Assign('TGLKELUAR',$tglk);
        $tpl->Assign('HOURS2',$h2);
        $tpl->Assign('MINUTE2',$mnt2);

        $tpl->assign(array(         
            'VHH'       =>  '<select name="jam[0]" id="jam[0]" onChange=cek();>'.dateparse::get_combo_option_hour($h).'</select>',
            'VII'       =>  '<select name="jam[1]" id="jam[1]" onChange=cek();>'.dateparse::get_combo_option_minute($i).'</select>',        
        ));
        
        $tpl->assign(array(         
            'VJL'       =>  '<select name="jam_lahir[0]" id="jam_lahir[0]"'.dateparse::get_combo_option_hour($hl).'</select>',
            'VML'       =>  '<select name="jam_lahir[1]" id="jjam_lahir[0]"'.dateparse::get_combo_option_minute($il).'</select>',       
        ));

        $sql = "SELECT (b.room_prefix||' '||b.room_nr) AS room_name,b.hrid,a.hcid FROM hotel_room b,hotel_class a WHERE a.class_name='Bayi' AND a.hcid=b.hcid ORDER BY b.hrid";
        $rs = $base->dbquery($sql);
        $tpl->assign('VKELAS',$rs->getMenu2('hrid',$hrid,false,false,0,'class="textbox"'));

        $ob_dat = $base->dbquery("SELECT is_born from ob_order where regpid='".$this->get_var('regpid')."'");

        ($ob_dat->fields['is_born'] !='' && $ob_dat->fields['is_born'] =='t')? $check_y = 'checked' : $check_y ='';
        ($ob_dat->fields['is_born'] !='' && $ob_dat->fields['is_born'] =='f')? $check_t = 'checked' : $check_t ='';
        
        $default_no_rm_mother = $this->get_medical_record_id($pid);
        
        if ($this->get_var("sex")=="m")
        {
            $chkm = "checked";
        }
        else
        {
            $chkf = "checked";
        }
        
        if ($this->get_var("keadaan")=="t" || $aksi == 'add')
        {
            $chkkt = "checked";
                        $rdienone = 'none';
                        $reason_die = '';
        }
        else
        {
            $chkkf = "checked";
                        $reason_die = $this->get_var("reason_die");
        }
        
        //icep
        $sql_kembar = "SELECT 1,1 as id UNION
											 SELECT 2,2 as id UNION
                       SELECT 3,3 as id UNION
                       SELECT 4,4 as id UNION
                       SELECT 5,5 as id ORDER BY id";
        $rs_kembar = $base->dbquery($sql_kembar);
        $cb_kembar = $rs_kembar->getMenu2('jml_kembar', $this->get_var('jml_kembar'), true, false, 0, 'class="textbox" id="jml_kembar" style="display: none; width: 20px;"');
        
        //add icep
        $sql_rmom = "SELECT to_char(reg_date,'YYYY-MM-DD') as tgl,to_char(reg_date,'HH24:MI:SS') as jam FROM regpatient WHERE regpid=".$this->get_var('regpid');    
        $rs_rmom = $base->dbquery($sql_rmom);   
        
        //B:cv 11-11-14
        $doctor_id_p  = $this->get_var('doctor_id_p',$doctor_id);;
        $rs_dokter_pl = $base->dbquery("SELECT nama,pid FROM list_dokter order by lower(nama)");
        $cbdokter_pl  = $rs_dokter_pl->getMenu2('doctor_id_p',$doctor_id_p,false,false,0,'class="textbox" id="doctor_id_p"');
        //E:cv 11-11-14
        
        //B:cv 03-12-14
        $doctor_id_btp  = $this->get_var('doctor_id_btp',$doctor_id);;
        $rs_drbtp       = $base->dbquery("SELECT nama,pid FROM list_dokter order by lower(nama)");
        $cb_dr_btp      = $rs_drbtp->getMenu2('doctor_id_btp',$doctor_id_btp,false,false,0,'class="textbox" id="doctor_id_btp"');
        
        $btpid  = $this->get_var('btpid','');;
        $rs_btp = $base->dbquery("SELECT bank_talipusat_name,btpid FROM mst_bank_tali_pusat order by lower(bank_talipusat_name)");
        $cb_btp = $rs_btp->getMenu2('btpid',$btpid,true,false,0,'class="textbox" id="btpid"');
        //E:cv 03-12-14

        $sqli = "SELECT a.class_name, a.room_location, a.bed_nr
                FROM vhotel_allbed a, regpatient b
                WHERE b.current_bed_nr = a.hbid AND b.regpid = ".$this->get_var('regpid');
        $rsi = $base->dbQuery($sqli);

        $room_ibu = $rsi->fields['class_name'].' - '.$rsi->fields['room_location'].' - '.$rsi->fields['bed_nr'];

        //$sql = "SELECT * from mom_child where childpid='".$pid."'";
        //$rs = $base->dbquery($sql);
            
        //assign others
        $tpl->assign(array(
                    'VNAME_BAYI'    =>  $nm_bayi,
                    'VNM_KELUARGA'  =>  $nm_kel,
                    'VTLAHIR'   =>  $ttl,
                    'KEAD_T'=>$check_y,
                    'KEAD_F'=>$check_t,
                    'VGOL_DARAH'    =>  $this->get_var('gol_darah'),
                    'VPANJANG'  =>  $this->get_var('panjang'),
                    'VBERAT'    =>  $this->get_var('berat'),
                    'VNO_P' =>  $this->get_var('no_p', $default_no_rm_mother),
                    'VLKPL' =>  $this->get_var('lkpl'),
                    'VKEL_FISIK'    =>  $this->get_var('kel_fisik'),
                    'VAPGAR_SKOR'   =>  $this->get_var('apgar_skor'),
                    'CHKM'=>$chkm,
                    'CHKF'=>$chkf,
                    
                    'KEAD_T'=>$chkkt,
                    'KEAD_F'=>$chkkf,
                    'VROOMNR'=>$this->get_var('room_nr'),
                    'VDESC'=>$this->get_var('description'),
                    'VBEDNR'=>$this->get_var('bed_nr'),
                    
                    'TGLREG'=> $this->get_var('tgl_masuk',date('d-m-Y')),
                    // BEGIN HAEKAL 27 November 2007 : Riwayat Kehamilan dan Persalinan
                    'VDADA' =>  $this->get_var('ldada'),
                    'VAPGAR_SKOR_5' =>  $this->get_var('apgar_skor_5'),
                    'VKELAHIRAN_KE'=>   $this->get_var('kelahiran_ke'),
                    'VGESTASI'  =>  $this->get_var('gestasi'),
                    'VPREG_G'   =>  $this->get_var('pregnant_g'),
                    'VPREG_P'   =>  $this->get_var('pregnant_p'),
                    'VPREG_A'   =>  $this->get_var('pregnant_a'),
                    'preg_complication' =>  $this->get_var('pregnant_complication'),
                    'vprecentace'   =>  $this->get_var('precentace'),
                    'VPARTUS'   =>  $this->get_var('partus'),
                    'VPRATUS_COMPLICATION'  =>  $this->get_var('partus_complication'),
                    'VPLACENTAWEIGHT'   =>  $this->get_var('placenta_weight'),
                    'VPLACENTAMEASURE'  =>  $this->get_var('placenta_measure'),
                    'VPLACENTAANOMALY'  =>  $this->get_var('placenta_anomaly'),
                    // END HAEKAL 27 November 2007 : Riwayat Kehamilan dan Persalinan
                    
                    'rDieNone'                  =>  $rdienone,
                    'REASON_DIE'                =>  $reason_die,
                    //add icep
                    'CHK1'      => ($this->get_var('tunggal_kembar')=='' || $this->get_var('tunggal_kembar')=='tunggal')?'checked':'',
                    'CHK2'      => ($this->get_var('tunggal_kembar')=='kembar')? 'checked':'',
                    'VKELAHIRAN_NORMAL' => $this->get_var('kelahiran_normal'),
                    'VKELAHIRAN_TDK'    => $this->get_var('kelahiran_tdk'),
                    //icep
                    'TGL_NOW'     => date("d-m-Y"),
                    'JAM_NOW'     => date("H"),
                    'MENIT_NOW'   => date("i"),
                    'CB_KEMBAR'   => $cb_kembar,
                    'TGL_REG_MOM' => $rs_rmom->fields['tgl'],
                    'JAM_REG_MOM' => $rs_rmom->fields['jam'],
                    'vbayi_ke'    => $base->dbGetOne("SELECT COUNT(peneng)+1 FROM mom_child WHERE mompid=".$pid),
                    'CBD_DRPL'  => $cbdokter_pl, // cv 11-11-14
                    //B : cv 031214
                    'CB_DRBTP'    => $cb_dr_btp,
                    'CB_BTP'      => $cb_btp,
                    'Vtgl_pengambilan_tp' => $this->get_var('kelahiran_tdk',date("d-m-Y")),
                    /*'DISP_TGL'  => ($rs->fields['is_tgl_akte']=='t')? '':'none',
                    'VTGL_AKTE'  => $d->isodate2stringina($rs->fields['tgl_akte']),
                    'CHK_TGL_AKTE_T' => ($rs->fields['is_tgl_akte']=='t')? "checked" : "",
                    'CHK_TGL_AKTE_F' => ($rs->fields['is_tgl_akte']!='t')? "checked" : "",*/
                    'Vtgl_akte' => $this->get_var('tgl_akte',date("d-m-Y")),
                    //'Vtgl_akte' => date('d-m-Y', strtotime($rs->fields['tgl_akte'])),
                    'VHH_TP'      =>  '<select name="jam_tp[0]" id="jam_tp[0]" class="textbox" >'.dateparse::get_combo_option_hour(date('H')).'</select>',
                    'VII_TP'      =>  '<select name="jam_tp[1]" id="jam_tp[1]" class="textbox" >'.dateparse::get_combo_option_minute(date('i')).'</select>',
             'VCLASS_IBU'   => $room_ibu,
                    //E : cv 

                    'CHKBBLRY'  =>  $this->get_var('bblr') == 't' ? 'checked="checked"' : '',
                    'CHKBBLRN'  =>  $this->get_var('bblr') == 'f' ? 'checked="checked"' : '',
                    ));
    }/*}}}*/

    function _fill_static_suratkelahiran($base,&$tpl)/*{{{*/
    {
        $pidbayi = $this->get_var('pidbayi');
        if($this->get_var('btnsubmit')){
            $nolahiran = $this->get_var('ps_cp');
        }else{
            $nolahiran = $base->dbGetOne("SELECT mcid FROM mom_child WHERE childpid='".$pidbayi."'");
        }
        $bahasa = $this->get_var('ps_bhs','id');
        $sex = $base->dbGetOne("SELECT sex FROM person WHERE pid = ".$pidbayi);
        if($bahasa=='id'){
            if(strtolower($sex)=='f'){
                $nmsex = 'Perempuan';
            }else if(strtolower($sex)=='m'){
                $nmsex = 'Laki-laki';
            }else{
                $nmsex = '-';
            }
            $x_titlesurat = 'SURAT KETERANGAN LAHIR';
            $x_nomor = 'NOMOR : ';
            $x_diberi = 'Diberikan Kepada Bayi '.$nmsex.' : ';
            $x_ttd   = 'Yang bertandatangan di bawah ini Dr.';
            $x_ket   = 'menerangkan dengan sesunggunya bahwa telah lahir seorang bayi ';
            $x_nama  = 'Nama';
            $x_mom   = 'Nama Ibu';
            $x_dad   = 'Nama Ayah';
            $x_addr  = 'Alamat';
            $x_dilahir  = 'Dilahirkan';
            $x_day   = 'Hari';
            $x_time  = 'Pukul';
            $x_date  = 'Tanggal';
            $x_year  = 'Tahun';
            $x_brt   = 'Berat';
            $x_pjg   = 'Panjang';
            $x_tolong = 'Dengan Pertolongan';
            $x_hospital = 'Di Rumah Sakit';
            $x_rsp = 'RUMAH SAKIT PRIKASIH';
            $x_penolong = 'Dokter / Bidan';
            $direk      = 'Direktur';
        }else{
            if(strtolower($sex)=='f'){
                $nmsex = 'Girls';
            }else if(strtolower($sex)=='m'){
                $nmsex = 'Boys';
            }else{
                $nmsex = '-';
            }
            $x_titlesurat = 'BIRTH CERTIFICATE';
            $x_nomor = 'NUMBER : ';
            $x_diberi = 'Given To Baby '.$nmsex.' : ';
            $x_ttd   = 'The undersigned Obsterician';
            $x_ket   = 'herewith certify the birth of a ';
            $x_nama  = 'Name';
            $x_mom   = 'Mother\'s Name';
            $x_dad   = 'Father\'s Name';
            $x_addr  = 'Addres';
            $x_dilahir  = 'Born';
            $x_day   = 'Day';
            $x_time  = 'Time';
            $x_date  = 'Date';
            $x_year  = 'Year';
            $x_brt   = 'Weight';
            $x_pjg   = 'Lenght';
            $x_tolong = 'With Aid';
            $x_hospital = 'In Hospital';
            $x_rsp = 'PRIKASIH HOSPITAL';
            $x_penolong = 'Doctor / Midwife';
            $direk      = 'Director';
        }
        $blnbayi = $base->dbGetOne("SELECT EXTRACT(month FROM date_birth) FROM person WHERE pid='".$pidbayi."'");
        switch ($blnbayi) {
            case 1: $blnbayi = I; break;
            case 2: $blnbayi = II; break;
            case 3: $blnbayi = III; break;
            case 4: $blnbayi = IV; break;
            case 5: $blnbayi = V; break;
            case 6: $blnbayi = VI; break;
            case 7: $blnbayi = VII; break;
            case 8: $blnbayi = VIII; break;
            case 9: $blnbayi = IX; break;
            case 10: $blnbayi = X; break;
            case 11: $blnbayi = XI; break;
            case 12: $blnbayi = XII; break;
        }
        
        
        $arck[$bahasa] = ' checked="" ';
        $tpl->assign(array(
        'CK1' => $arck['id'],
        'CK2' => $arck['en'],
        
        'SURAT_KETERANGAN_LAHIR'    =>  $x_titlesurat,
        'BIRTH_CERTIFICATE'         =>  'Birth Certifficate',
        
        'A'                     =>  $x_nomor,
        'B'                     =>  '/SKL/RM/RSPr/'.$blnbayi.'/'.DATE('Y'),
        'NOSK'                   => $nolahiran,
        'NO'                        =>  $x_nomor.$nolahiran.'/SKL/RM/RSPr/'.$blnbayi.'/'.DATE('Y'),
        'TANDATANGAN'               =>  $x_ttd,
        'SIGN'                      =>  'The undersigned Obsterician',
        'KETERANGAN'                =>  $x_ket,
        'INFO'                      =>  'herewith certify the birth of a ',
        'DIBERI'                    => $x_diberi,
        'NAMA'                      =>  $x_nama,
        'NAME'                      =>  'Name',
        'IBU'                       =>  'Anak dari ibu',
        'VDIREKTUR'                 =>  $base->dbGetOne("SELECT data FROM configs where confname='dir_name1'"),
        'MOM'                       =>  $x_mom,
        'DAD'                       =>  $x_dad,
        'ADDR'                      =>  $x_addr,
        'DILAHIR'                   => $x_dilahir,
        'XDAY'                      => $x_day,
        'XTIME'                     => $x_time,
        'XDATE'                     => $x_date,
        'XYEAR'                     => $x_year,
        'XBRT'                      => $x_brt,
        'XPJG'                      => $x_pjg,
        'VTOLONG'                   => $x_tolong,
        'VHOSPITAL'                 => $x_hospital,
        'RUMAHSAKITPRIKASIH'        => $x_rsp,
        'PENOLONGDOKTERBIDAN'        => $x_penolong,
        
        'NO_PENNGENAL'              =>  'No.KTP/ Paspor',
        'NO_IDENTIFY'               =>  'ID no/ Paspsport no',
        'PEKERJAAN'                 =>  'Pekerjaan',
        'OCCUPATION'                =>  'Occupation',
        'ALAMAT'                    =>  'Alamat rumah',
        'ADDRES'                    =>  'Home addres',
        'DAN'                       =>  'Dan',
        'AND'                       =>  'And',
        'AYAH'                      =>  'Nama ayah',
        'HARI'                      =>  'Pada hari',
        'DAY'                       =>  'On day',
        'TGL'                       =>  'tanggal',
        'DATE'                      =>  'date :',
        'JAM'                       =>  'jam',
        'TIME'                      =>  'time :',
        'BIOADATA'                  =>  'biodata',
        'BERAT'                     =>  'Berat',
        'WEIGHT'                    =>  'Weight :',
        'PANJANG'                   =>  'Panjang',
        'LENGHT'                    =>  'Lenght : ',
        'LAHIR'                     =>  'Kelahiran tunggal/ kembar ke',
        'LABOR'                     =>  'Single/ multiple labor :',
        'NORMAL'                    =>  'Kelahiran Normal',
        'SPONTAN'                   =>  'Spontan labor :',
        'TINDAKAN'                  =>  'Kelahiran dengan tindakan',
        'PATHO'                     =>  'Pathological labor',
        'KELAINAN'                  =>  'Kelainan Bawaan',
        'HERE'                      =>  'Hereditary defect',
        'Direktur'                => $direk
        ));
    }/*}}}*/
    
    function _fill_dynamic_suratkelahiran($base,&$tpl)/*{{{*/       
    {       
				// $base->db->debug =true;
        $d = new DateParse;
        $pidbayi = $this->get_var('pidbayi');
        $sql = "SELECT a.name_real, a.name_marga, a.birth_place, a.date_birth, a.sex, to_char(date_birth,'Day') AS HARI,TO_CHAR(date_birth,'YYYY') AS tahun,
                    a.time_birth,
                    d.labor_que, a.sutri, a.kerja_sutri,
                    (SELECT name_real FROM person e WHERE e.pid=d.mompid) as name_family, 
                    (SELECT nat_id_nr FROM person e WHERE e.pid=d.mompid) as no_pengenal_ibu, 
                    (SELECT job FROM person e WHERE e.pid=d.mompid) as pekerjaan_ibu, 
                    (SELECT addr_str1 FROM person e WHERE e.pid=d.mompid) as alamat_ibu, 
                    (SELECT title FROM person e WHERE e.pid=d.mompid) as title,
                    (SELECT contact_person FROM person e WHERE e.pid=d.mompid and contact_relation='Suami') as suami,
                    get_doctor_name(z.doctor_id) as doctor, a.blood_group, c.bed_prefix, 
                    b.room_prefix AS room,z.reg_status,c.hbid,d.*, z.discharge_notes, z.discharge_date ,
                    d.regpid as regpidmom    
                FROM person a,regpatient z,hotel_bed c,hotel_room b,mom_child d 
                WHERE (a.pid=$pidbayi AND a.pid=z.pid and a.pid=d.childpid 
                        AND z.current_bed_nr=c.hbid AND c.hrid=b.hrid)";
        $rs = $base->dbquery($sql);
        
        if ($rs->fields['sex']=="f")
        {
            $kel_indo = "perempuan:";
            $kel_ing = "female infant:";
        }else{
            $kel_indo = "laki-laki:";
            $kel_ing = "male infant:";
        }
        
        //assign others
        $tgllhr = $d->dbtstamp2stringina($rs->fields['date_birth']);
        
        $bahasa = $this->get_var('ps_bhs','id');
        $harien = strtolower(TRIM($rs->fields['hari']));
        if($bahasa=='id'){
            if ($harien=="sunday")
            {
                $hari="Minggu";
            }else 
            if ($harien=="monday")
            {
                $hari="Senin";
            }else 
            if ($harien=="tuesday")
            {
                $hari="Selasa";
            }else 
            if ($harien=="wednesday")
            {
                $hari="Rabu";
            }else 
            if ($harien=="thursday")
            {
                $hari="Kamis";
            }else 
            if ($harien=="friday")
            {
                $hari="Jum'at";
            }else 
            if ($harien=="saturday")
            {
                $hari="Sabtu";
            }
        }else{
            $hari = ucfirst($harien);
        }
        //nyari dokter 
        $regpidx = $rs->fields['regpidmom'];
        if(!$regpidx) $regpidx=0;
        $nmdokter = $base->dbGetOne("SELECT name_real FROM regpatient x INNER JOIN person y ON x.doctor_id=y.pid 
                                     WHERE regpid = $regpidx");
        
        $jmlhr = $rs->fields['time_birth'];
        $tpl->assign(array(
        'PID'       => $this->get_var('pid'),
        'REGPID'    => $this->get_var('regpid'),
        'PIDBAYI'   => $this->get_var('pidbayi'),

        'VDOKTER'       =>  $rs->fields['doctor'],//$nmdokter,//$rs->fields['doctor'],
        'KEL_INDO'  =>  $kel_indo,
        'KEL_ING'   =>  $kel_ing,
        'VNAME_BAYI'    =>  $rs->fields['name_real'].' '.$rs->fields['name_marga'],
        'VNM_IBU'   =>  $rs->fields['title'].' '.$rs->fields['name_family'],
        'VPENGENAL' =>  $rs->fields['no_pengenal_ibu'],
        'VPEKERJAAN_IBU'    =>  $rs->fields['pekerjaan_ibu'],
        'VALAMAT_IBU'   =>  $rs->fields['alamat_ibu'],
        'VNM_AYAH'  => strtoupper($rs->fields['suami']),
        'VPEKERJAAN_AYAH'   => $rs->fields[kerja_sutri],
        'VTLAHIR'   =>  $rs->fields['birth_place'],
        'TGLLAHIR'  =>  substr($tgllhr,0,-5),
        'VBERAT'    =>  $rs->fields['berat'],
        'VPANJANG'  =>  $rs->fields['panjang'],
        'VHARI'     =>  strtoupper($hari),//$rs->fields['hari'],//$base->getLang($rs->fields['hari']),
        'VTAHUN'        =>  $rs->fields['tahun'],//$base->getLang($rs->fields['hari']),
        'VKEL_FISIK'=> $rs->fields['kel_fisik'],
        'VJAM_LAHIR'=> substr($jmlhr,0,-3),
        'VKELAHIRAN_KE'=>   $rs->fields['labor_que'],
        'VPARTUS'       =>  $rs->fields['partus'],
        'VPRATUS_COMPLICATION'  =>  $rs->fields['partus_complication'],
        'VNOW'                 => date('d M Y'),
        'VBERAT'    =>  $rs->fields['berat'],
        'VLABEL'    =>  $rs->fields['peneng'],
        'VLK_KEPALA'    =>  $rs->fields['lk_kepala'],
        'VKEL_FISIK'    => $rs->fields['kel_fisik'],
        'VAPGAR_SKOR'   =>  $rs->fields['apgar_skor'],
        
    
        'VDESC'         =>  $rs->fields['bed_prefix'],
        'VGOL_DARAH'    =>  $rs->fields['blood_group'],
        'VNO_P'         =>  $rs->fields['peneng'],
        'VDADA'         =>  $rs->fields['lk_dada'],
        'VAPGAR_SKOR_5' =>  $rs->fields['apgar_skor_5'],
        'VGESTASI'      =>  $rs->fields['gestasi'],
        'VPREG_G'       =>  $rs->fields['preg_g'],
        'VPREG_P'       =>  $rs->fields['preg_p'],
        'VPREG_A'       =>  $rs->fields['preg_a'],
        'preg_complication' =>  $rs->fields['pregnant_complication'],
        'vprecentace'   =>  $rs->fields['presentation'],
        
        'VPRATUS_COMPLICATION'  =>  $rs->fields['partus_complication'],
        'VPLACENTAWEIGHT'       =>  $rs->fields['placenta_weight'],
        'VPLACENTAMEASURE'      =>  $rs->fields['placenta_measure'],
        'VPLACENTAANOMALY'      =>  $rs->fields['placenta_anomaly'],
        /* ----- terdakwa : haekal ----- */
                            
        'REASON_DIE'            => $rs->fields['discharge_notes'],
        'TGLKELUAR'             => $d->dbtstamp2string($rs->fields['discharge_date']),
        ));
    }/*}}}*/    
    
    function _fill_static_detailbayi($base,&$tpl)/*{{{*/
    {
        $tpl->assign(array(
                    'TITLE' =>  $base->getLang('Detail Bayi'),
                    'TITLE_P'   =>  $base->getLang('Data Kelahiran'),
                    'NAME_BAYI' =>  $base->getLang('Nama Bayi (di registrasi)'),
                    'NM_KELUARGA'   =>  $base->getLang('Nama Keluarga'),
                    'TTL'   =>  $base->getLang('Tempat, Tanggal Lahir'),
                    'TGL'   =>  $base->getLang('Tanggal'),
                    'JNS_KELAMIN'   =>  $base->getLang('Jenis Kelamin'),
                    'KEADAAN2'  =>  $base->getLang('Bayi Terlahir Dalam Keadaan'),
                    'KELAS' =>  $base->getLang('Data Kondisi Tubuh'),
                    'BUTTON1'   =>  $base->getLang('Tes Laboratorium'),
                    'BUTTON2'   =>  $base->getLang('RRBBL'),
                    'REGPID'    =>  $this->get_var('regpid'),
                    'PID'   =>  $this->get_var('pid'),
                    'PIDBAYI'   =>  $this->get_var('pidbayi'),
                    'OBOID' =>  $base->dbGetOne("SELECT oboid FROM ob_order WHERE regpid=".$this->get_var('regpid')." AND is_born='t'"),
                    'KAMAR_RUANG'   =>  $base->getLang('Kamar / Ruang'),
                    'NO_TEMPAT_TIDUR'   =>  $base->getLang('No Tempat Tidur'),
                    'SID'   =>  MYSID,
                    'PANJANG'   =>  $base->getLang('Panjang Badan'),
                    'BERAT' =>  $base->getLang('Berat Bayi'),
                    'LABEL' =>  $base->getLang('No. Label'),
                    'LK_KEPALA' =>  $base->getLang('Lingkar Kepala'),
                    'KEL_FISIK' =>  $base->getLang('Kelainan Fisik'),
                    'APGAR_SKOR'=>  $base->getLang('Apgar Skor'),
                    
                    'NM_DOKTER'     =>  $base->getLang('Dokter (di registrasi)'),
                    'GOL_DARAH'     =>  $base->getLang('Golongan Darah'),
                    'NO_P'          =>  $base->getLang('No. Label'),
                    'BAYI_DETAIL'   =>  $base->getLang('Detail Bayi'),
                    'Deskripsi'             => $base->getLang('Keterangan'),
                    'Meniggal'              => $base->getLang('Meniggal'),
                    'Tgl Meninggal' => $base->getLang('Tgl Meninggal'),
                    
                    //add icep
                    'LK_DADA' => $base->getLang('Lingkar Dada'),
                    'KEL_NORMAL' => $base->getLang('Kelahiran Normal'),
                    'KEL_TDK' => $base->getLang('Kelahiran Dengan Tindakan'),
                    'NAME_BAYI_SKL' =>  $base->getLang('Nama Bayi (di SKL)'),
                    'NM_DOKTER_SKL'     =>  $base->getLang('Dokter Penanggung Jawab (di SKL)'),
                    'DATA_ORTU' => $base->getLang('Data Orang Tua'),
                    'NAMA_IBU' => $base->getLang('Nama Ibu'),
                    'IDCARD_IBU' => $base->getLang('No. Identitas (KTP/Paspor/SIM) Ibu'),
                    'JOB_IBU' => $base->getLang('Pekerjaan Ibu'),
                    'ADDR_IBU' => $base->getLang('Alamat Rumah Ibu'),
                    'NAMA_AYAH' => $base->getLang('Nama Ayah'),
                    'IDCARD_AYAH' => $base->getLang('No. Identitas (KTP/Paspor/SIM) Ayah'),
                    'JOB_AYAH' => $base->getLang('Pekerjaan Ayah'),
                    'ADDR_AYAH' => $base->getLang('Alamat Rumah Ayah'),
                    'Tanggal'                       => $base->getLang('Tanggal'),
                    'Bulan'                         => $base->getLang('Bulan'),
                    'Tahun'                         => $base->getLang('Tahun'),
                    'Isi_tgl/bln/thn_dengan_angka'=>$base->getLang('Isi tgl/bln/thn dengan angka'),
                    'JAM'   => $base->getLang('Jam'),
                    'MENIT' => $base->getLang('Menit'),
                    'NM_DOKTER_PL'  => $base->getLang('Dokter Penolong'),//cv 11-11-14
                    'NO_SKL'    => $base->getLang('Nomor SKL'),
										'FROM'			=> $this->get_var('from'),
                    ));
    }/*}}}*/

    function _fill_dynamic_detailbayi($base,&$tpl)/*{{{*/       
    {       
        $d = new DateParse;
        $pidbayi = $this->get_var('pidbayi');
				// if ($this->S['userdata']->pid == 1) $base->db->debug = true;
        $sql = "SELECT a.name_real, a.name_marga, a.birth_place, a.date_birth, a.sex
                        , (SELECT name_real FROM person e WHERE e.pid=d.mompid) as name_family
                        , get_doctor_name(z.doctor_id) as doctor, a.blood_group, c.bed_prefix 
                        , b.room_prefix AS room,z.reg_status,c.hbid,d.*, z.discharge_notes, z.discharge_date 
                        , (CASE WHEN d.doctor_id IS NULL THEN  z.doctor_id ELSE d.doctor_id END) as doctor_id_skl
                        , (CASE WHEN d.doctor_id_p IS NULL THEN  get_doctor_name(z.doctor_id) ELSE get_doctor_name(d.doctor_id_p) END) as namedoctor_skl
                        , z.doctor_id as id_doc_reg, d.doctor_id as id_doc_skl
                        , ort.name_real as nama_ibu, ort.nat_id_nr as idnr_ibu, ort.job as job_ibu, ort.addr_str1 as addr_ibu,ort.kd_kerjaan as kd_kerjaibu
                        , CASE WHEN d.nama_ibu_skl <> '' THEN d.nama_ibu_skl ELSE ort.name_real END as nama_ibu_skl
                        , CASE WHEN d.nama_ayah <> '' THEN d.nama_ayah ELSE ort.sutri END as ayah
                        , CASE WHEN d.nat_id_nr_ayah <> '' THEN d.nat_id_nr_ayah ELSE ort.sutri_nat_id_nr END as idnr_ayah
                        , CASE WHEN d.job_ayah <> '' THEN d.job_ayah ELSE ort.kerja_sutri END as kerja_ayah
                        , CASE WHEN d.addr_str_ayah <> '' THEN d.addr_str_ayah ELSE ort.contact_addr END as alamat_ayah
                        , a.sex as sex_by, date_part('day',a.date_birth) as day_lahir_by, date_part('month',a.date_birth) as month_lahir_by,
                        date_part('year',a.date_birth) as year_lahir_by,d.job_ayah_txt,d.job_ibu_txt,
                        date_part('hour',a.time_birth) as jam,
                        date_part('minutes',a.time_birth) as menit,get_doctor_name(d.doctor_id_p) as dokter_pl
                        , d.is_banktalipusat, date(pb.tgl_pengambilan) as tgl_btp, to_char(pb.tgl_pengambilan, 'HH24:MI') as jam_btp
                        , to_char(pb.tgl_pengambilan, 'HH24') as hh_btp, to_char(pb.tgl_pengambilan, 'MI') as ii_btp, to_char(pb.tgl_pengambilan, 'DD-MM-YYYY') as tgl_pengambilan,pb.btpid
                        , pb.doctor_id as doc_id_btp,get_doctor_name(pb.doctor_id) as doctor_btp,mb.bank_talipusat_name as bank_btp , pb.keterangan as ket_btp, d.dead_time AS dead_time_mc
                        , d.nomor_skl, EXTRACT(month FROM a.date_birth) AS bln_lahir, d.anak_ke
												, d.mompid, d.doctor_jabatan, d.doctor_sip, d.pihak_rs, d.spontan_labor_txt
												, a.time_birth
												, (CASE WHEN e.sip IS NULL THEN ez.sip ELSE e.sip END) as sip
												, (CASE WHEN p.tmid IS NULL THEN (SELECT description FROM tenaga_medis WHERE tmid=pz.tmid) ELSE (SELECT description FROM tenaga_medis WHERE tmid=p.tmid) END) as profesi
												, (CASE WHEN p.tmid IS NULL THEN pz.tmid ELSE p.tmid END) as tmid
                        , d.metode_kanguru, d.imd, d.komplikasi_bayi, d.lahir_mati
                FROM person a 
                    JOIN regpatient z ON a.pid = z.pid
                    JOIN hotel_bed c ON z.current_bed_nr=c.hbid
                    JOIN hotel_room b ON c.hrid=b.hrid
                    JOIN mom_child d ON a.pid=d.childpid
                    LEFT JOIN person ort ON ort.pid = d.mompid
                    LEFT JOIN patient_bank_tali_pusat pb ON pb.mcid = d.mcid AND pb.childpid = d.childpid
                    LEFT JOIN mst_bank_tali_pusat mb ON mb.btpid = pb.btpid
										LEFT JOIN emp e ON d.doctor_id_p = e.pid
										LEFT JOIN emp ez ON z.doctor_id = ez.pid
										LEFT JOIN person p ON d.doctor_id_p = p.pid
										LEFT JOIN person pz ON z.doctor_id = pz.pid
                WHERE a.pid=$pidbayi";
        $rs = $base->dbquery($sql);
        
        //echo "<pre>".$sql."</pre>";
        //icep
        $sql_kembar = "SELECT 1,1 as id UNION
											 SELECT 2,2 as id UNION
                       SELECT 3,3 as id UNION
                       SELECT 4,4 as id UNION
                       SELECT 5,5 as id ORDER BY id";
        $rs_kembar = $base->dbquery($sql_kembar);
        $cb_kembar = $rs_kembar->getMenu2('jml_kembar',$rs->fields['jml_kembar'], false, false, 0, 'class="textbox" id="jml_kembar" style="display: {SHOW_JML_KEM}; width: 50px;"',0);
        
        $vdokter_skl = $rs->fields['doctor_id_skl'];
        $rs_dokter_skl = $base->dbquery("SELECT nama,pid FROM list_dokter order by lower(nama)");
        $cbdokter_skl = $rs_dokter_skl->getMenu2('doctor_id',$vdokter_skl,0,false,'class="textbox"',0);
        
        //B:cv 11-11-14
        $doctor_id_p  = $rs->fields['doctor_id_p'];
        $rs_dokter_pl = $base->dbquery("SELECT nama,pid FROM list_dokter order by lower(nama)");
        $cbdokter_pl  = $rs_dokter_pl->getMenu2('doctor_id_p',$doctor_id_p,0,false,'class="textbox" id="doctor_id_p"',0);
        //E:cv 11-11-14
        
        $rji = "select '".$base->getLang('Pelajar/Mahasiswa')."' as job, 'K01' as kd_kerjaan UNION 
                select '".$base->getLang('Akademik/Pengajar')."' as job, 'K02' as kd_kerjaan UNION                  
                select '".$base->getLang('Ibu Rumah Tangga')."' as job, 'K13' as kd_kerjaan UNION 
                select '".$base->getLang('Karyawan Swasta')."' as job, 'K03' as kd_kerjaan UNION
                select '".$base->getLang('Tidak Bekerja')."' as job, 'K09' as kd_kerjaan UNION
                select '".$base->getLang('Lain-Lain')."' as job, 'K10' as kd_kerjaan UNION
                select '".$base->getLang('Pemerintahan/Militer')."' as job, 'K05' as kd_kerjaan UNION
                select '".$base->getLang('Karyawan BUMN')."' as job, 'K08' as kd_kerjaan UNION
                select '".$base->getLang('Profesional (dokter, pengacara, dll)')."' as job, 'K07' as kd_kerjaan UNION
                select '".$base->getLang('Pensiunan')."' as job, 'K06' as kd_kerjaan UNION
                select '".$base->getLang('Atlit')."' as job, 'K12' as kd_kerjaan UNION
                select '".$base->getLang('Wiraswasta')."' as job, 'K04' as kd_kerjaan UNION
                select '".$base->getLang('PNS')."' as job, 'K11' as id_kerja
                ORDER BY job";
        $rji = $base->dbQuery($rji);
        $cbjobibu = $rji->getMenu2('kd_kerjaan',$rs->fields['kd_kerjaibu'],true,false,0,'class="textbox" id="kd_kerjaan"');
        
        $rja = "select '".$base->getLang('Pelajar/Mahasiswa')."' as job, '".$base->getLang('Pelajar/Mahasiswa')."' as job_ayah, 'K01' as id_kerja UNION 
                select '".$base->getLang('Akademik/Pengajar')."' as job, '".$base->getLang('Akademik/Pengajar')."' as job_ayah, 'K02' as id_kerja UNION
                select '".$base->getLang('Karyawan Swasta')."' as job, '".$base->getLang('Karyawan Swasta')."' as job_ayah, 'K03' as id_kerja UNION
                select '".$base->getLang('Pemerintahan/Militer')."' as job, '".$base->getLang('Pemerintahan/Militer')."' as job_ayah, 'K04' as id_kerja UNION
                select '".$base->getLang('Karyawan BUMN')."' as job, '".$base->getLang('Karyawan BUMN')."' as job_ayah, 'K05' as id_kerja UNION
                select '".$base->getLang('Profesional (dokter, pengacara, dll)')."' as job, '".$base->getLang('Profesional (dokter, pengacara, dll)')."' as job_ayah, 'K06' as id_kerja UNION
                select '".$base->getLang('Pensiunan')."' as job, '".$base->getLang('Pensiunan')."' as job_ayah, 'K07' as id_kerja UNION
                select '".$base->getLang('Atlit')."' as job, '".$base->getLang('Atlit')."' as job_ayah, 'K12' as id_kerja   UNION
                select '".$base->getLang('Wiraswasta')."' as job, '".$base->getLang('Wiraswasta')."' as job_ayah, 'K08' as id_kerja UNION
                select '".$base->getLang('Tidak Bekerja')."' as job, '".$base->getLang('Tidak Bekerja')."' as job_ayah, 'K09' as id_kerja UNION
                select '".$base->getLang('Lain-Lain')."' as job, '".$base->getLang('Lain-Lain')."' as job_ayah, 'K10' as id_kerja UNION
                select '".$base->getLang('PNS')."' as job, '".$base->getLang('PNS')."' as job_ayah, 'K11' as id_kerja
                ORDER BY id_kerja ASC";
        $rja = $base->dbQuery($rja);
        $cbjobayah = $rja->getMenu2('job_ayah',$rs->fields['kerja_ayah'],true,false,0,'class="textbox" id="job_ayah" ');
        //end icep
        if($rs->fields['menit']=='0'){
            $rs->fields['menit']='00';
        }
        if(strlen($rs->fields['menit'])=='1' && $rs->fields['menit']!='0'){
            $rs->fields['menit']= "0".$rs->fields['menit'];
        }           
        
        //B:cv 05-12-14
        $rs_drbtp       = $base->dbquery("SELECT nama,pid FROM list_dokter order by lower(nama)");
        $cb_dr_btp      = $rs_drbtp->getMenu2('doctor_id_btp',$rs->fields['doc_id_btp'],false,false,0,'class="textbox" id="doctor_id_btp"');
        
        $rs_btp = $base->dbquery("SELECT bank_talipusat_name,btpid FROM mst_bank_tali_pusat order by lower(bank_talipusat_name)");
        $cb_btp = $rs_btp->getMenu2('btpid',$rs->fields['btpid'],true,false,0,'class="textbox" id="btpid"');
        //E:cv 05-12-14

        $blnbayi = $rs->fields['bln_lahir'];
        switch ($blnbayi) {
            case 1: $blnbayi = 1; break;
            case 2: $blnbayi = 2; break;
            case 3: $blnbayi = 3; break;
            case 4: $blnbayi = 4; break;
            case 5: $blnbayi = 5; break;
            case 6: $blnbayi = 6; break;
            case 7: $blnbayi = 7; break;
            case 8: $blnbayi = 8; break;
            case 9: $blnbayi = 9; break;
            case 10: $blnbayi = 10; break;
            case 11: $blnbayi = 11; break;
            case 12: $blnbayi = 12; break;
        }

        $rs_lh = "SELECT display, id FROM (
                            VALUES
                            (1,'Antepartum'),
                            (2,'Intrapartum')
                        ) AS tmp (id, display)";
        $rs_lh = $base->dbQuery($rs_lh);
        $cb_lh = $rs_lh->getMenu2('lahir_mati',$rs->fields['lahir_mati'],true,false,0,'class="textbox" id="lahir_mati"');

        $rs_kombayi = "SELECT display, id FROM (
                            VALUES
                            (1,'Asfiksia'),
                            (2,'Trauma Kelahiran'),
                            (3,'BBLR'),
                            (4,'Tetanus Neonatorum'),
                            (5,'Kelainan Bawaan'),
                            (6,'Covid-19'),
                            (7,'Infeksi / Sepsis'),
                            (8,'Komplikasi lainnya')
                        ) AS tmp (id, display)";
        $rs_kombayi = $base->dbQuery($rs_kombayi);
        $cb_kombayi = $rs_kombayi->getMenu2('komplikasi_bayi',$rs->fields['komplikasi_bayi'],true,false,0,'class="textbox" id="komplikasi_bayi"');
        
        
				$sqlabor = "SELECT '' AS name, '' AS id, 0 as no UNION
        SELECT 'Spontan' AS name, 'Spontan' AS id, 1 as no UNION
        SELECT 'Spontan Sungsang' AS name, 'Spontan Sungsang' AS id, 2 as no UNION
        SELECT 'Spontan Immaturus' AS name, 'Spontan Immaturus' AS id, 3 as no UNION
        SELECT 'Vacum Extraction' AS name, 'Vacum Extraction' AS id, 4 as no UNION
        SELECT 'Forcep Extraction' AS name, 'Forcep Extraction' AS id, 5 as no UNION
        SELECT 'IUFD' AS name, 'IUFD' AS id, 6 as no UNION
        SELECT 'SC (Sectio Caesaria)' AS name, 'SC (Sectio Caesaria)' AS id, 7 as no
        ORDER BY no";

		    $rslabor = $base->dbQuery($sqlabor);
 
        //assign others
        $tpl->assign(array(
										'CBLABOR' => $rslabor->getMenu2('spontan_labor_txt', $rs->fields['spontan_labor_txt'], false, false, 0, 'class="textbox" id="spontan_labor_txt"'),
                    'PID_BAYI'  => $pidbayi,
                    'NORM_BAYI'  => $this->get_medical_record_id($pidbayi),
                    'MCID'  =>  $rs->fields['mcid'],
                    'VNAME_BAYI'    =>  $rs->fields['name_real'].' '.$rs->fields['name_marga'],
                    'VNM_KELUARGA'  =>  $rs->fields['name_family'],
                    'VTLAHIR'   =>  $rs->fields['birth_place'],
                    'VDAYB_BAYI'  => $d->dayname[date('w', strtotime($rs->fields['date_birth']))],
                    'TGLLAHIR'  =>  $d->dbtstamp2stringina($rs->fields['date_birth']),
                    'VDATE_BIRTH'  => date('d-m-Y', strtotime($rs->fields['date_birth'])),
                    'KEL'   =>  $base->getLang($this->get_sex($rs->fields['sex'])),
                    #'KEADAAN'  =>  ($rs->fields['reg_status']=='dead')?'Meninggal':'Hidup',
                    'ROOM'  =>  $rs->fields['room'],
                    'BED'   =>  $rs->fields['hbid'],
                    'VREGPID'   =>  $rs->fields['child_regpid'],
                    'VPANJANG'  =>  $rs->fields['panjang'],
                    'VBERAT'    =>  $rs->fields['berat'],
                    'VLABEL'    =>  $rs->fields['peneng'],
                    'VLK_KEPALA'    =>  $rs->fields['lk_kepala'],
                    'VKEL_FISIK'    => $rs->fields['kel_fisik'],
                    'VAPGAR_SKOR'   =>  $rs->fields['apgar_skor'],
                    
                    /* ----- terdakwa : haekal ----- */
                    'VDOKTER'       =>  $rs->fields['doctor'],
                    'VDESC'         =>  $rs->fields['bed_prefix'],
                    'VGOL_DARAH'    =>  $rs->fields['blood_group'],
                    'VNO_P'         =>  $rs->fields['peneng'],
                    'VDADA'         =>  $rs->fields['lk_dada'],
                    'VAPGAR_SKOR_5' =>  $rs->fields['apgar_skor_5'],
                    'VGESTASI'      =>  $rs->fields['gestasi'],
                    'VPREG_G'       =>  $rs->fields['preg_g'],
                    'VPREG_P'       =>  $rs->fields['preg_p'],
                    'VPREG_A'       =>  $rs->fields['preg_a'],
                    'preg_complication' =>  $rs->fields['pregnant_complication'],
                    'vprecentace'   =>  $rs->fields['presentation'],
                    'VPARTUS'       =>  $rs->fields['partus'],
                    'VPRATUS_COMPLICATION'  =>  $rs->fields['partus_complication'],
                    'VPLACENTAWEIGHT'       =>  $rs->fields['placenta_weight'],
                    'VPLACENTAMEASURE'      =>  $rs->fields['placenta_measure'],
                    'VPLACENTAANOMALY'      =>  $rs->fields['placenta_anomaly'],
                    /* ----- terdakwa : haekal ----- */
                                        
                    #'REASON_DIE'           => $rs->fields['discharge_notes'],
                    #'TGLKELUAR'                => ($rs->fields['dead_time']=='')? '' : $d->dbtstamp2string($rs->fields['dead_time']),

                    'KEADAAN'               => $rs->fields['is_dead'] == 't' ? $base->getLang('Meninggal') : $base->getLang('Hidup'),
                    'TGLKELUAR'             => $rs->fields['dead_time_mc'] == '' ? '' : $d->dbtstamp2stringina($rs->fields['dead_time_mc']).' '.date('H:i', strtotime($rs->fields['dead_time_mc'])),
                    'REASON_DIE'            => $rs->fields['dead_notes'],
                    
                    //icep
                    'KEL_TUNGGAL_KEMB' => ($rs->fields['single_multiple_labor']=='kembar')? $base->getLang('Kelahiran Kembar') : $base->getLang('Kelahiran Tunggal'),
                    'VKEL_TUNGGAL_KEMB' => ($rs->fields['single_multiple_labor']=='kembar')? $rs->fields['single_multiple_labor']." ".$rs->fields['jml_kembar'] ." ( ".strtolower($base->money2string($rs->fields['jml_kembar'], $_SESSION['language']))." )" : $rs->fields['single_multiple_labor'],
                    // 'VKELAHIRAN_KE' => ($rs->fields['labor_que']==1)? $rs->fields['labor_que']." ( ".$base->getLang('satu')." )" : $rs->fields['labor_que']." ( ".strtolower($base->money2string($rs->fields['labor_que'], $_SESSION['language']))." )",
                    'VKELAHIRAN_KE' => $rs->fields['labor_que'],
                    'VKEMBAR_KE' => $rs->fields['jml_kembar'] ?: 1,
                    'DISP_TUNGGAL' => ($rs->fields['single_multiple_labor']=='kembar') ? 'hidden' : '',
                    'DISP_KEMBAR' => ($rs->fields['single_multiple_labor']=='kembar') ? '' : 'hidden',
                    'KELAHIRAN_KE' => ($rs->fields['single_multiple_labor']=='kembar')? $base->getLang('Kelahiran Kembar Ke') : $base->getLang('Kelahiran Ke'),
                    'VKEL_NORMAL' => $rs->fields['spontan_labor'],
                    'VKEL_TDK' => $rs->fields['pathological_labor'],
                    //untuk detail bayi edit
                    'VKEL_KE' => $rs->fields['labor_que'],
                    'VKELAHIRAN_NORMAL' => $rs->fields['spontan_labor'],
                    'VANAK_KE' => $rs->fields['anak_ke'],
                    'VKELAHIRAN_TDK' => $rs->fields['pathological_labor'],
										'VCARA_SALIN' => ($rs->fields['spontan_labor'] == 'Kelahiran Normal') ? 'Kelahiran Normal' : $rs->fields['spontan_labor_txt'], 
                    'CHK1' => ($rs->fields['single_multiple_labor']=='kembar')? '' : 'checked',
                    'CHK2' => ($rs->fields['single_multiple_labor']=='kembar')? 'checked' : '',
                    'CB_KEMBAR' => $cb_kembar,
                    'SHOW_JML_KEM' => ($rs->fields['single_multiple_labor']=='kembar')? '' : 'none',
                    'VNAME_BAYI_SKL' => $rs->fields['nama_bayi'],
                    'CBDOKTER_SKL' => $cbdokter_skl,
                    'VDOKTER_SKL' => $rs->fields['namedoctor_skl'],
                    'CHKSEXBY1' => ($rs->fields['sex_by']=='f')? 'checked' : '',
                    'CHKSEXBY2' => ($rs->fields['sex_by']=='m')? 'checked' : '',
                    'BDATE' => $rs->fields['day_lahir_by'],
                    'BMONTH' => $rs->fields['month_lahir_by'],
                    'BYEAR' => $rs->fields['year_lahir_by'],
                    //data ortu
                    'VNORM_IBU' => $this->get_medical_record_id($rs->fields['mompid']),
                    'VNAMA_IBU' => $rs->fields['nama_ibu'],
                    'VNAMA_IBU_SKL' => $rs->fields['nama_ibu_skl'],
                    'VIDCARD_IBU' => $rs->fields['idnr_ibu'],
                    //'VJOB_IBU' => $rs->fields['job_ibu'],
                    'VJOB_IBU' => ($rs->fields['kd_kerjaibu']=='K10' && $rs->fields['job_ibu_txt']!='')? $rs->fields['job_ibu_txt'] : $rs->fields['job_ibu'] ,
                    'CBJOB_IBU' => $cbjobibu,
                    'VADDR_IBU' => $rs->fields['addr_ibu'],
                    'VNAMA_AYAH' => $rs->fields['ayah'],
                    'VIDCARD_AYAH' => $rs->fields['idnr_ayah'],
                    //'VJOB_AYAH' => $rs->fields['kerja_ayah'],
                    'VJOB_AYAH' => ($rs->fields['kerja_ayah']=='Lain-Lain' && $rs->fields['job_ayah_txt']!='')? $rs->fields['job_ayah_txt'] : $rs->fields['kerja_ayah'],
                    'VADDR_AYAH' => $rs->fields['alamat_ayah'],
                    'CBJOBAYAH' => $cbjobayah,
                    // 'VPUKUL'    => ($rs->fields['jam'] <> '' && $rs->fields['menit'] <> '') ? date('H:i', strtotime($rs->fields['jam'].' '.$rs->fields['menit'])) : '',
                    'VPUKUL'    => ($rs->fields['time_birth'] != '') ? date('H:i', strtotime($rs->fields['time_birth'])) : '',
                    'BJAM'      => $rs->fields['jam'],
                    'BMENIT'    => $rs->fields['menit'],
                    'SPONTN1'   => ($rs->fields['spontan_labor']=='Kelahiran Normal') ? 'checked' : '',
                    'SPONTN2'   => ($rs->fields['spontan_labor']=='Kelahiran dengan tindakan: ') ? 'checked' : '',
                    //add cv 31-10-2014
                    'VJOIBU'    => ($rs->fields['kd_kerjaibu']=='K10')? $rs->fields['job_ibu_txt'] : '',
                    'VJOBAYAH'  => ($rs->fields['kerja_ayah']=='Lain-Lain')? $rs->fields['job_ayah_txt'] : '',
                    'DJIBU'     => ($rs->fields['kd_kerjaibu']=='K10')? '' : 'none',
                    'DJAYAH'    => ($rs->fields['kerja_ayah']=='Lain-Lain')? '' : 'none',
                    //end cv
                    'CBD_DRPL'  => $cbdokter_pl,// cv 11-11-14
                    'VDOKTER_PL'=> $rs->fields['dokter_pl'],// cv 11-11-14
                    //B : cv 05-12-14
                    'DISP_BTP'  => ($rs->fields['is_banktalipusat']=='t')? '':'none',
                    'DISP_TGL'  => ($rs->fields['is_tgl_akte']=='t')? '':'none',
                    'VTGL_BTP'  => $d->isodate2stringina($rs->fields['tgl_btp'])." / ".$rs->fields['jam_btp'],
                    'VTGL_AKTE'  => $d->isodate2stringina($rs->fields['tgl_akte']),
                    'VDR_BTP'   => $rs->fields['doctor_btp'],
                    'VBANK_BTP' => $rs->fields['bank_btp'],
                    'VKET_BTP'  => $rs->fields['ket_btp'],
                    'CHK_BTP_T' => ($rs->fields['is_banktalipusat']=='t')? "checked" : "",
                    'CHK_BTP_F' => ($rs->fields['is_banktalipusat']!='t')? "checked" : "",
                    'CHK_TGL_AKTE_T' => ($rs->fields['is_tgl_akte']=='t')? "checked" : "",
                    'CHK_TGL_AKTE_F' => ($rs->fields['is_tgl_akte']!='t')? "checked" : "",
                    'CB_DRBTP'  => $cb_dr_btp,
                    'CB_BTP'    => $cb_btp,
                    'REGPID_BAYI'=> $rs->fields['child_regpid'],
                    'Vtgl_pengambilan_tp' => $this->get_var('kelahiran_tdk',$rs->fields['tgl_pengambilan']),
                    'Vtgl_akte' => date('d-m-Y', strtotime($rs->fields['tgl_akte'])),
                    'VHH_TP'    =>  '<select name="jam_tp[0]" id="jam_tp[0]" class="textbox" >'.dateparse::get_combo_option_hour($rs->fields['hh_btp']).'</select>',
                    'VII_TP'    =>  '<select name="jam_tp[1]" id="jam_tp[1]" class="textbox" >'.dateparse::get_combo_option_minute($rs->fields['ii_btp']).'</select>',
                    //E : cv 05-12-14
        'VSEX'      => ($rs->fields['sex_by']=='m') ? 'Laki - Laki' : 'Perempuan',
        'VTTL'      => $rs->fields['birth_place'].", ".$d->dbtstamp2stringina($rs->fields['date_birth'])." ".$rs->fields['jam'].":".$rs->fields['menit'],
                    'CHKBBLRY'  =>  $rs->fields['bblr'] == 't' ? 'checked="checked"' : '',
                    'CHKBBLRN'  =>  $rs->fields['bblr'] == 'f' ? 'checked="checked"' : '',
                    'VNOMOR_SKL'    => $rs->fields['nomor_skl'] ? $rs->fields['nomor_skl'] : $pidbayi.'/SKL-N/OMNI/RM/'.$blnbayi.'/'.$rs->fields['thn_lahir'],
                    'CHKLIVE'       => $rs->fields['is_dead'] == 't' ? '' : 'checked="checked"',
                    'CHKDEAD'       => $rs->fields['is_dead'] == 't' ? 'checked="checked"' : '',
                    'rDieNone'      => $rs->fields['is_dead'] == 't' ? '' : 'none',
                    'VDEAD_TIME'    => date('d-m-Y', strtotime($rs->fields['dead_time'])),
                    'HOURS2'        => $d->get_combo_option_hour(date('H', strtotime($rs->fields['dead_time']))),
                    'MINUTE2'       => $d->get_combo_option_hour(date('i', strtotime($rs->fields['dead_time']))),

                    'VJABATAN'   	=> ($rs->fields['doctor_jabatan'] == '')? $rs->fields['profesi'] : $rs->fields['doctor_jabatan'],
                    'VSIP'   			=> ($rs->fields['doctor_sip'] == '')? $rs->fields['sip'] : $rs->fields['doctor_sip'],
                    'VPIHAK_RS'   => $rs->fields['pihak_rs'] ?: 'dr.P.Lanjar Sugiyanto,MARS',
                    'VSPONTAN_LABOR_TXT' => $rs->fields['spontan_labor'] == 'Kelahiran Normal' ? '' : $rs->fields['spontan_labor_txt'],
                    'VTGL_NOW'   => date('d F Y'),
                    'CBKOMBAYI' => $cb_kombayi,
                    'CBLAHIRMATI' => $cb_lh,
                    'CHK_METODE_KANGURU_T' => $rs->fields['metode_kanguru'] == 't' ? 'checked' : '',
                    'CHK_METODE_KANGURU_F' => $rs->fields['metode_kanguru'] == 't' ? '' : 'checked',
                    'CHK_IMD_T' => $rs->fields['imd'] == 't' ? 'checked' : '',
                    'CHK_IMD_F' => $rs->fields['imd'] == 't' ? '' : 'checked',
                    ));
    }/*}}}*/
    
    /**
     * sub_json_cek_kelahiran
     * digunakan untuk pengecekan data kelahiran di tabel mom_child dengan pid dan regpid ibu
     * @author cv icep@terakorp.com, 27-10-2014
    */
    function sub_json_cek_kelahiran($base)/*{{{*/
    {
        $pid    = $this->get_var('pid','');
        $regpid = $this->get_var('regpid','');  
        $d = new dateparse;
                
        $sql = "SELECT a.mcid,a.single_multiple_labor,a.jml_kembar,a.nama_bayi,a.peneng FROM mom_child a
                WHERE a.mompid=".$pid." AND a.regpid=".$regpid." ORDER BY mcid ASC LIMIT 1";
        $rs = $base->dbQuery($sql);
        /*     
        if(!$rs->EOF)
        {
            $jml_input = $base->dbgetone("SELECT COUNT(peneng) FROM mom_child WHERE mompid=".$pid." AND regpid=".$regpid."");
            $hasil = array(         
                'err'       =>  0,  
                'mcid'      => $rs->fields['mcid'],
                'sm_labor'  => $rs->fields['single_multiple_labor'],
                'jml_kembar'=> $rs->fields['jml_kembar'],
                'jml_input' => $jml_input,
                'nama_bayi' => $rs->fields['nama_bayi']
                );          
        } else 
            $hasil = array('err' => 1, 'message' => $base->getLang('Tidak ada data'));
        
        echo json_encode($hasil);exit;  
        */
        if(!$rs->EOF)
        {
            $jml_input = $base->dbgetone("SELECT COUNT(peneng) FROM mom_child WHERE mompid=".$pid." AND regpid=".$regpid."");
            $input_ke = $jml_input + 1;
            $dtJSON[] = array(
                        'err'       =>  0,
                        'mcid'      => $rs->fields['mcid'],
                        'sm_labor'  => $rs->fields['single_multiple_labor'],
                        'jml_kembar'=> $rs->fields['jml_kembar'],
                        'jml_input' => $jml_input,
                        'input_ke'  => $input_ke,
                        'nama_bayi' => $rs->fields['nama_bayi']
                    );
        }else
            $dtJSON[] = array('err' => 1, 'message' => $base->getLang('Belum ada data kelahiran'));
            
        die(json_encode($dtJSON));  
    }/*}}}*/
    
    

}
?>
