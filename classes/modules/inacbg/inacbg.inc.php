<?php
/**
 * @author M.Shandy
 * @edited by adit(a_d_i_t@yahoo.com)
 * @Last update by Jaya On Jan 29th 2004 11:34:05 WIB
 * @TODO : function sub_nurse_icd ...
*/
loadClass('navbar.teranavbar');
loadClass('dateparse');
loadClass("calendar_jl");
class Inacbg extends Modules
{
    var $tpl = "";
    var $modname = "INACBG";
    var $page_msg = "";
    
    //parameter 'base' is a caller class that extends base class
    function inacbg(&$base,$submenu="")/*{{{*/
    {
    if (!defined("BASE_LOADED")) die("Rekam Medis: base class not loaded");

    //run parent's constructor
    $this->Modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("nurse: no submenu '$submenu' function");
    return $this;
    }/*}}}*/
  
  function sub_controller($base)/*{{{*/
  {
      $submenu = $this->get_var('cmd');
      if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu)))
      {
        $func = "sub_$submenu";
        $this->$func($base);
      }
      else return $this->sub_view_flow($base);
  }/*}}}*/


    function sub_export_inacbg($base)/*{{{*/
    {
        #if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

        $csv        = $this->get_var('xls',0);
        if($csv==1){
                $tpl = $base->_get_tpl('export_inacbg_xls.html');        
        }else{
                $tpl = $base->_get_tpl('export_inacbg_new.html');        
                $tpl->defineDynamicBlock('row');
        }
    
   
        $kd_rs                  = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='kode_rs'");
        $kelas_rs               = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='kelas_rs'");
        $link_inacbg            = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_inacbg'");
        $userinacbg             = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='user_inacbg'");
        $passinacbg             = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='pass_inacbg'");
        $start                  = $this->get_var('tgl1',date('d-m-Y'));     
        $end                    = $this->get_var('tgl2',date('d-m-Y')); 
        $ifirm_bpjs             = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='ifirm_bpjs'");   
        $firm                   = $this->get_var('ifirm',$ifirm_bpjs);  
        $norm                   = str_replace('-','',trim($this->get_var('norm'))); 
        $pid                    = $norm;
        $status                 = $this->get_var('status');
        $tipe                   = $this->get_var('tipe');
        //$no_sjp   = $this->get_var('no_sjp');
        $no_sjp                 = $this->get_var('no_sep');// edit cv 111214, biar seragam jadi no_sep aja semua        
        $sql                    = "SELECT ifirm_name,ifirm_id FROM insurance_firm where upper(ifirm_name) like upper('%BPJS%') ORDER BY ifirm_name";
        $rs                     = $base->dbquery($sql);
        $ifirm                  = $rs->getMenu2('ifirm',$firm,true,0,true,'class="textbox" id="ifirm"');
        $mod                    = $this->get_var('mod');    
        $mod                    = $this->get_var('mod');  
        $norm_lama              = $this->get_var('norm_lama');  
        $no_reg                 = $this->get_var('no_reg');
        $is_old                 = $this->get_var('is_old','f');  //echo $is_old;
        
        if($status=='1'){
            $vsel1  = 'selected="selected"';
            $vsel2  = '';
        }else if ($status==2){
            $vsel1  = '';
            $vsel2  = 'selected="selected"';
        }

        if($tipe=='1'){
            $vsela  = 'selected="selected"';
            $vselb  = '';
        }else if ($tipe==2){
            $vsela  = '';
            $vselb  = 'selected="selected"';
        }

        $tpl->assign(array(
            'USERINACBG'    => $userinacbg,
            'PWINACBG'      => $passinacbg,
            'MOD'           => $mod,
            'tgl1'          => $start,
            'tgl2'          => $end,
            'VSEL1'         => $vsel1,
            'VSEL2'         => $vsel2,
            'VSELA'         => $vsela,
            'VSELB'         => $vselb,
            'IFIRM'         => $ifirm,
            'IFIRM2'        => $firm,
            'NORM'          => $norm,
            'NORM_LAMA'     => $norm_lama,
            'NOREG'         => $no_reg,
            //'NOSJP'=> $no_sjp,
            'NOSEP'         => $no_sjp,// edit cv 111214, biar seragam jadi no_sep aja semua
            'LINKCBG'       => $link_inacbg,
            'CHKOLDRM'      => ($is_old=='t')? 'checked=""' : '',
            'MYSID'         => MYSID
        )); 
        
        
        if($firm !=''){
            $addsql = " AND (a.ifirm_id='$firm' OR l.ifirm_id='$firm')";
        }else{
            $addsql = " AND a.ifirm_id NOTNULL";        
        }
        
        //edit cv 191015, pake pilihan checkbox kata user biar tinggal ceklis aja
        if($pid !=''){
            if($is_old=='t')
                $addsql     .= " AND b.old_rm='".$pid."'";
            else
                $addsql     .= " AND b.pid='".$pid."'";    
        }
        /*
        if($norm_lama !=''){
            $addsql     .= " AND b.old_rm = '".$norm_lama."'";    
        }
        */
        
        if($no_reg !=''){
            $addsql     .= " AND a.no_reg = '".$no_reg."'";    
        }

        if($no_sjp !=''){
            $addsql     .= " AND upper(a.no_sep) like upper('%".$no_sjp."%')"; 
        }
        
        if($status!=''){
                if($status ==1){
                    $addsql     .= " AND upper(cbg_code) IS NOT NULL"; 
                }else if ($status==2){
                    $addsql     .= " AND upper(cbg_code) IS NULL"; 
                }
        }

$addsql2        = '';
        if($tipe ==1){
            $addsql2     = " AND a.is_inpatient ='t'"; 
        }else if ($tipe==2){
            $addsql2     = " AND a.is_inpatient ='f'"; 
        }

        $sql        = "SELECT * FROM (
                        SELECT 
                                a.regpid,b.sex,
                                (case when a.no_sep IS NULL then e.sep else a.no_sep end) as no_sep
                                ,a.tgl_sep,a.ins_pay_type,(case when a.nopeg is null then e.no_kartu else a.nopeg end ) as skp,e.no_kartu as nopeg,a.is_inpatient,a.ifirm_id,
                                (date(now()) - date(b.date_birth) ) as harilahir, b.name_real,b.pid,b.old_rm,e.nama_kelas_jaminan,d.tarif_cbg_kirim,d.naik_kelas,d.turun_kelas,d.kelas_selisih,
                                (CASE WHEN e.nama_kelas_jaminan='KELAS I' 
                                            THEN 1
                                      WHEN e.nama_kelas_jaminan='KELAS II' 
                                            THEN 2
                                      WHEN e.nama_kelas_jaminan='KELAS III' 
                                            THEN 3    
                                           ELSE 
                                                 3
                                           END) AS kelas_hak,                                                                
                                
                                (CASE WHEN d.tgl_keluar IS NULL 
                                        THEN to_char(a.discharge_date,'mm/dd/YYYY') ELSE to_char(d.tgl_keluar,'mm/dd/YYYY') 
                                      END )::text as discharge_date, 
                                to_char(a.reg_date,'mm/dd/YYYY')::text as reg_date, 
                                to_char(b.date_birth,'mm/dd/YYYY')::text as date_birth,i.class_name,
                                (CASE WHEN d.tgl_keluar IS NULL 
                                            THEN to_char(a.discharge_date,'YYYY-mm-dd')ELSE to_char(d.tgl_keluar,'YYYY-mm-dd') 
                                      END )::text as discharge_datev2, 
                                to_char(a.reg_date,'YYYY-mm-dd')::text as reg_datev2, 
                                to_char(b.date_birth,'YYYY-dd-mm')::text as date_birthv2,h.hrid,keadaan_keluar,
                                (CASE WHEN (date(a.discharge_date) - date(a.reg_date) ) = 0 THEN 1 
                                           ELSE  (date(a.discharge_date) - date(a.reg_date) ) END) as los,
                                 EXTRACT(YEAR FROM b.date_birth) as tahun_lahir,date(b.date_birth) as tgl_lahir,b.pid as mrn,
                                 --(CASE WHEN coalesce(n.berat,0)::numeric <> 0 THEN n.berat::numeric ELSE j.weight::numeric END) as weight,
                                 (CASE WHEN coalesce(n.berat,0)::numeric <> 0 THEN n.berat::numeric ELSE replace(j.weight, ',', '.')::numeric END) as weight,
                                (CASE WHEN i.hcid IS NULL THEN 0 ELSE i.hcid END) as hcid,
                                f.name_real as dokter, c.name_formal,c.name_short,c.did,
                                (SELECT ARRAY(select (CASE WHEN x.is_utama ='t' or urut='1'
                                                           THEN 'utama' || y.kode ELSE y.kode END) as kode
                                                       FROM patient_icd x LEFT JOIN icd10 y ON (x.icdid=y.icdid) where x.regpid=a.regpid   order by x.is_utama desc, x.urut ASC)) as icd10,
                                  (SELECT ARRAY(select x.code FROM patient_icd9 x where x.regpid=a.regpid AND x.pid=b.pid )) as icd9,
                            
                                 -- CBG INFO
                                  d.cbg_code,coalesce(d.tarif_cbg,0) as tarif_cbg, d.sa,coalesce(d.tarif_sa,0) as tarif_sa,
                                  d.s_procedure,coalesce(d.tarif_sp,0) as tarif_sp,d.s_prothesis,coalesce(d.tarif_prothesis,0) as tarif_prothesis,
                                  d.s_sinv,coalesce(d.tarif_sinv,0) as tarif_sinv,d.s_drug,coalesce(d.tarif_sdrug,0) as tarif_sdrug,
                                  d.description,d.kelas_kirim,d.cara_keluar,d.tgl_keluar,
                                  -- BILLING NYA
                                  k.allbill as totalall,
                                  (CASE WHEN l.dijamin_sejumlah_uang > 0 
                                             THEN l.dijamin_sejumlah_uang ELSE k.dijamin END) as dijamin,
                                  m.wajib_bayar as wajib_bayar                                  
                            FROM regpatient a
                            LEFT JOIN person b ON (a.pid=b.pid)
                            LEFT JOIN department c ON (a.current_dept_nr=c.did)
                            LEFT JOIN history_cbg d ON (a.regpid=d.regpid)
                            LEFT JOIN verifikasi_bpjs e ON (a.regpid=e.regpid)
                            LEFT JOIN person f ON (a.doctor_id=f.pid)
                            LEFT JOIN hotel_bed g ON (a.current_bed_nr = g.hbid)
                            LEFT JOIN hotel_room h ON (g.hrid=h.hrid)
                            LEFT JOIN hotel_class i ON (h.hcid=i.hcid)
                            LEFT JOIN general j ON (a.regpid=j.regpid)
                            LEFT JOIN (
                                        SELECT SUM(amount+potongan) AS allbill,SUM(potongan) as dijamin,regpid
                                                FROM bill_patient_row   
                                                GROUP BY regpid
                                        ) k ON (a.regpid=k.regpid)
                            LEFT JOIN (
                                        SELECT SUM(bb.amount) AS dijamin_sejumlah_uang,aa.regpid, bb.ifirm_id
                                                FROM bill_patient aa
                                                LEFT JOIN bill_patient_payment bb ON (aa.bpid=bb.bpid)  
                                                WHERE bb.pay_type=3
                                                GROUP BY regpid, bb.ifirm_id
                                        ) l ON (a.regpid=l.regpid)
                            LEFT JOIN (
                                        SELECT SUM(bb.amount) AS wajib_bayar,aa.regpid
                                                FROM bill_patient aa
                                                LEFT JOIN bill_patient_payment bb ON (aa.bpid=bb.bpid)  
                                                WHERE bb.pay_type IN (1,2,5)
                                                GROUP BY regpid
                                        ) m ON (a.regpid=m.regpid)
                           LEFT JOIN mom_child n ON (a.regpid=n.child_regpid)
                             WHERE a.is_discharged='t' AND a.pid > 0
                            AND date(a.discharge_date) BETWEEN DATE('$start') AND ('$end')
                            $addsql
                            $addsql2 ) AS inacbgs 
                        WHERE totalall > 0

                        ";
        $rs = $base->dbquery($sql);
        // if($_SESSION['userdata']->pid == 1) echo "<pre>".$sql."</pre>";
        $alos               = round($base->dbGetOne("SELECT
                                            ((SUM((CASE
                                              WHEN (date (discharge_date) - date (reg_date)) = 0 THEN 1
                                              ELSE (date (discharge_date) - date (reg_date))
                                            END)))::DOUBLE PRECISION / count(regpid)) as ALOS
                                            FROM regpatient
                                            WHERE is_discharged = 't' AND date(reg_date) between '$start' AND '$end'
                                            -- AND regpid IN (SELECT regpid FROM patient_icd) "),2);
                                                

if($csv==1){

// MAKING TXT NYAH DISINI
        loadclass('Bs_CsvUtil');
        $csv = new Bs_CsvUtil;
        header('content-type: application/vnd.ms-excel');
        header('Content-Disposition: attachment; filename="Export_file_ina-CBG_'.date('dmY').'.txt"');
        $separator = ";";

//		$hdr = array("Kdrs","Klsrs","Norm","Klsrawat","Biaya","Jnsrawat","Tglmsk","Tglklr","Los","Tgllhr","UmurThn","UmurHari","JK","CaraPlg","Berat","Dutama","D1","D2","D3","D4","D5","D6","D7","D8","D9","D10","D11","D12","D13","D14","D15","D16","D17","D18","D19","D20","D21","D22","D23","D24","D25","D26","D27","D28","D29","P1","P2","P3","P4","P5","P6","P7","P8","P9","P10","P11","P12","P13","P14","P15","P16","P17","P18","P19","P20","P21","P22","P23","P24","P25","P26","P27","P28","P29","P30","Recid","Inadrg","Tarif","Deskripsi","ALOS","NamaPasien","DPJP","SKP","Rujukan","BHP","HargaBHP","PengesahanSL3","C1","C2","C3");
        $hdr = array("Kdrs","Klsrs","Norm","Klsrawat","TariffRS","Jnsrawat","Tglmsk","Tglklr","Los","Tgllhr","UmurThn","UmurHari","JK","CaraPlg","Berat","Dutama","D1","D2","D3","D4","D5","D6","D7","D8","D9","D10","D11","D12","D13","D14","D15","D16","D17","D18","D19","D20","D21","D22","D23","D24","D25","D26","D27","D28","D29","P1","P2","P3","P4","P5","P6","P7","P8","P9","P10","P11","P12","P13","P14","P15","P16","P17","P18","P19","P20","P21","P22","P23","P24","P25","P26","P27","P28","P29","P30","adl","Recid","Inacbg","Deskripsi","Tarif","SA","TarifSA","SP","DescSP","TarifSP","SR","DescSR","TarifSR","SI","DescSI","TarifSI","SD","DescSD","TarifSD","TotalTarif","NamaPasien","DPJP","SEP","Rujukan","PengesahanSL3","VersiINACBG","C1","C2","C3");        
		echo $csv->arrayToCsvString($hdr,$separator)."\r\n";

        $arr = array();     
        $no=1;
        $noo=1;
        $jmlrow        = $base->dbGetOne("SELECT COUNT(*) FROM({$sql}) AS j");

        while (!$rs->EOF)
        {
            $umur_tahun         = date('Y') - $rs->fields['tahun_lahir'];
            if($selisih==0){
                $selisih = 1;
            }
            if($rs->fields['is_inpatient']=='t'){
                $jenisrawat     = 1;
                $rujukan        = 'tidak ada';
            }else{
                $jenisrawat     = 2;
                $rujukan        = 'ada';
            }
            if($rs->fields['sex']=='f'){
                $sex     = 2;
            }else{
                $sex     = 1;
            }

            $carapulang =  $rs->fields['cara_keluar'];
            $ifirm_id_inacbgs           = $rs->fields['ifirm_id'];
            $ifirm_id_inacbgs           = $rs->fields['ifirm_id'];      
            $model_pembayaran           = 5;    
            $arr = array();
            $arr[] = $kd_rs;
            $arr[] = $kelas_rs;
            $arr[] = ($rs->fields['old_rm']!='')?$rs->fields['old_rm']:$rs->fields['pid'];
            $arr[] = ($rs->fields['kelas_kirim'])?$rs->fields['kelas_kirim']:3;
            $arr[] = $rs->fields['dijamin'];
            $arr[] = $jenisrawat;
            $arr[] = date('d/m/Y',strtotime($rs->fields['reg_date']));
            $arr[] = ($rs->fields['is_inpatient']=='f')?date('d/m/Y',strtotime($rs->fields['reg_date'])):date('d/m/Y',strtotime($rs->fields['discharge_date']));
            $arr[] = $rs->fields['los'];
            $arr[] = date('d/m/Y',strtotime($rs->fields['date_birth']));
            $arr[] = $umur_tahun;
            $arr[] =  $rs->fields['harilahir'];
            $arr[] = $sex;
            $arr[] = $carapulang;
	    $berat = ($rs->fields['weight'])?$rs->fields['weight']:0;
            $berat = $berat * 1000;
            $arr[] = str_replace('.','',$berat);


            // START ICD
            $icd10 = $rs->fields['icd10'];
            $icd10 = trim($icd10,'{}');
            $array_result_icd10   = explode(",",$icd10);
            $cek_utama            = substr($array_result_icd10[0], 0, 5);

            if($cek_utama=='utama'){
                $arr[]  = str_replace('.','',str_replace('utama','',$array_result_icd10[0]));
            }else{
                $icd10_new  = "''";
            }

            for ($y = 1; $y <= 29; $y++)
                {
                    $arr[]    .= str_replace('utama','',str_replace('.','',($array_result_icd10[$y])?$array_result_icd10[$y]:''));
                    
                }
        
            $icd9 = $rs->fields['icd9'];
            $icd9 = trim($icd9,'{}');
            $array_result_icd9   = explode(",",$icd9);
            $icd9_new  = $icd9_show = '';
            for ($y = 0; $y <= 29; $y++)
                {
                    $arr[]       .= str_replace('.','',($array_result_icd9[$y])?$array_result_icd9[$y]:'');

                }
             
             // END ICD

            $arr[] = 0;
            $arr[] = ($lastrow)?$lastrow:1;
            $arr[] = $rs->fields['cbg_code'];
            $arr[] = $rs->fields['description'];
            $arr[] = $rs->fields['tarif_cbg'];
//special
// SA
            $arr[] = $rs->fields['sa'];
            $arr[] = $rs->fields['tarif_sa'];

// SP
            $arr[] = $rs->fields['s_procedure'];
            $arr[] = $rs->fields['s_procedure']; // descripsinya gak ke get dari bridging jadi pake kode nya aja
            $arr[] = $rs->fields['tarif_sp'];
// SR *
            $arr[] = $rs->fields['s_prothesis'];
            $arr[] = $rs->fields['s_prothesis']; // descripsinya gak ke get dari bridging jadi pake kode nya aja
            $arr[] = $rs->fields['tarif_prothesis'];

// SI
            $arr[] = $rs->fields['s_sinv'];
            $arr[] = $rs->fields['s_sinv']; // descripsinya gak ke get dari bridging jadi pake kode nya aja
            $arr[] = $rs->fields['tarif_sinv'];


// SD
            $arr[] = $rs->fields['s_drug'];
            $arr[] = $rs->fields['s_drug']; // descripsinya gak ke get dari bridging jadi pake kode nya aja
            $arr[] = $rs->fields['tarif_sdrug'];

// TOTAL TARIF CBG + SPECIAL
            $tarif_inacbg     = $rs->fields['tarif_cbg']+$rs->fields['tarif_sa']+$rs->fields['tarif_sp']+$rs->fields['tarif_prothesis']+$rs->fields['tarif_sinv']+$rs->fields['tarif_sdrug'];
            $arr[] = $tarif_inacbg;


// end special 
                        
            
            $arr[] = $rs->fields['name_real'];
            $arr[] = str_replace(',',' ',$rs->fields['dokter']);
            //$arr[] = $rs->fields['no_sjp'].'^'.$rs->fields['skp'];
            $arr[] = $rs->fields['no_sep'].'^'.$rs->fields['skp'];// edit cv 111214, biar seragam jadi no_sep aja semua
            $arr[] = $rujukan;
            $arr[] = 'tidak ada';
            $arr[] = 'INACBG 4.1';
            $arr[] = 'C / I / RSU';
            $arr[] = $noo++;
            $arr[] = MYSID;
  

/*
echo '<pre>';
        print_r($arr);
echo '</pre>';
*/
            //echo $csv->arrayToCsvString($arr,$separator)."\r";
            $lastrow = $no++;       


            if($lastrow == $jmlrow){
                       echo $csv->arrayToCsvString($arr,$separator).'';
            }else{
                        echo $csv->arrayToCsvString($arr,$separator)."\r\n";
            }


            $rs->moveNext();
        }//end while
          
        exit;


    
    }else{

        if($rs->EOF)
        $tpl->assign('row', '<tr><td colspan=6 align=center>Tidak ada data</td></tr>');
        while (!$rs->EOF)
        {
          
            if($rs->fields['is_inpatient']=='t'){
                $jenisrawat     = 'Rawat Inap';
            }else{
                $jenisrawat     = 'Rawat Jalan';
            }


                $fungsi = "<a onclick=\"NewWindow('?mod=patient_list_kunjungan_2&regpid={$rs->fields['regpid']}&pid={$rs->fields['pid']}&".MYSID."','past_visit',925,600,'yes');return false;\" href=\"\"><img width=\"16\" align=\"absmiddle\" title=\"Past Visit\" alt=\"Past Visit\" src=\"images/icon/statbel2.gif\"></a>";
                $fungsi .= "&nbsp;<a onclick=\"popFullScreen(this.href='?mod=patient_icd&pid=".$rs->fields['pid']."&regpid=".$rs->fields['regpid']."&did=".$rs->fields['current_dept_nr']."&".MYSID."');return false;\" href=\"\"><img width=\"16\" align=\"absmiddle\" title=\"Lihat Data ICD Pasien\" alt=\"Lihat Data ICD Pasien\" src=\"images/icon/data_medis.gif\"></a>";
                
                $sex = $rs->fields['sex'] == 'm' ? 1 : 2;
                /*
                YANG MASUKNYA KE KJS DI INACBGS : 
                 ifirm_id  = 6283 untuk ASKES INHEALTH
                 ifirm_id  = 6281 untuk ASKES SOSIAL
                 ifirm_id  = 6372 untuk KPKK + ASKES
                */
                
                $ifirm_id_inacbgs           = $rs->fields['ifirm_id'];      
                $model_pembayaran       = 5;    
                if($rs->fields['is_inpatient']=='t'){
                    $jenisrawat     = 1;
                    $rujukan        = 0;
                }else{
                    $jenisrawat     = 2;
                    $rujukan        = 1;
                }
                
                if($rs->fields['is_inpatient']=='t'){
                    
                            $kelasbpjs      = $base->dbGetOne("SELECT UPPER(nama_kelas_jaminan) AS nama_kelas_jaminan FROM verifikasi_bpjs WHERE no_kartu='".$rs->fields['skp']."' AND regpid='".$rs->fields['regpid']."'");
                            if($kelasbpjs=='KELAS I'){
                                $kelas  = '1';
                            }else if ($kelasbpjs=='KELAS II'){
                                $kelas  = '2';
                            }else{
                                $kelas  = '3';
                            }

                                $sqlkelas = "SELECT  'KELAS I' as kelas,1 as idkelas
                                                UNION ALL
                                            SELECT 'KELAS II' as kelas,2 as idkelas
                                                UNION ALL
                                            SELECT 'KELAS III' as kelas,3 as idkelas";
                                $rs_kelas = $base->dbquery($sqlkelas);


// TURUN KELAS
                                if ($rs->fields['turun_kelas']=='t'){
                                        $kelas_sel      = $rs->fields['kelas_selisih'];
                                        $disabled       = 'disabled="disabled"';
                                }else{
                                        $kelas_sel      = $kelas;
                                        $disabled       = '';
                                }

// NAIK KELAS

                                if ($rs->fields['naik_kelas']=='t'){
                                        $disabled_turun       = 'disabled="disabled"';
                                }else{
                                        $disabled_turun       = '';
                                }

                                if ($rs->fields['naik_kelas']=='t' || $rs->fields['turun_kelas']=='t'){
                                        $tampil                 = '';
                                }else{
                                        $tampil                 = 'none';
                                }
                                

                            $kelas_sel  = ($kelas_sel=='')?$kelas:$kelas_sel;


                                /* KELAS PENCARIAN SELISIH*/
                                $cbkelas = $rs_kelas->getMenu2('kelas_kartu',$kelas_sel,false,false,0,' class="textbox" id="kelas_kartu_'.$rs->fields['regpid'].'" style="margin-top:3px; width:90%; display:'.$tampil.'" onchange="ganti_selisih(this.value,'.$rs->fields['regpid'].')"');

                                /* KELAS YANG DISIMPAN DI INACBG*/
                            $kelas_cbg      = $base->dbGetOne("SELECT kelas_kirim AS kelas_kirim FROM history_cbg WHERE  regpid='".$rs->fields['regpid']."'");
                            $kelas_cbg      = ($kelas_cbg=='')?$kelas:$kelas_cbg;
                            $rs_kelas2 = $base->dbquery($sqlkelas);
                            $cbkelas_simpan = $rs_kelas2->getMenu2('kelas_simpan',$kelas_cbg,false,false,0,' class="textbox" id="kelas_simpan_'.$rs->fields['regpid'].'" style="margin-top:3px; width:90%" onchange="ganti_kelas(this.value,'.$rs->fields['regpid'].')"');

                    $vdiskel    = '';
                }else{
                    $kelas     = $rs->fields['name_formal']; //$base->dbGetOne("SELECT name_formal FROM department WHERE did={$rs->fields['current_dept_nr']}");
                    $kelas     = 3; // kalau outpatient otomatis langsung kelas 3
                    $cbkelas    = 'OUTPATIENT';
                    $vdiskel    = 'none';
                    $cbkelas_simpan = "<input type='hidden' value='3' id='kelas_simpan_".$rs->fields['regpid']."'>";
                }

              $carapulang =  $rs->fields['cara_keluar'];
              $bhp = '';
              $severity3 = 0;
              $adl = $spec_proc = $spec_dr = $spec_inv = $spec_prosth = '';
              $no++;
              $tarif_inacbg     = $rs->fields['tarif_cbg']+$rs->fields['tarif_sa']+$rs->fields['tarif_sp']+$rs->fields['tarif_prothesis']+$rs->fields['tarif_sinv']+$rs->fields['tarif_sdrug'];
              
              $tarif_rs         = $rs->fields['dijamin'];
              $selisih_tarif    = $this->format_money($base, $tarif_inacbg - $tarif_rs);
            $disp_ranap                         = '';
            if($rs->fields['is_inpatient']=='f'){
                $rs->fields['discharge_datev2'] = $rs->fields['reg_datev2'];
                $disp_ranap                     = 'none';
            }


            // START ICD
            $icd10 = $rs->fields['icd10'];
            $icd10 = trim($icd10,'{}');
            $array_result_icd10   = explode(",",$icd10);

            $cek_utama      = substr($array_result_icd10[0], 0, 5);

            if($cek_utama=='utama'){
            $icd10_new  = "'".str_replace('utama','',$array_result_icd10[0])."',";
            $icd10_show = str_replace('utama','',$array_result_icd10[0]).',';
            }else{
            $icd10_new  = "'',";
            }

            for ($y = 1; $y <= 29; $y++)
                {
                    $icd10_new    .= str_replace('utama','',($array_result_icd10[$y])?"'".$array_result_icd10[$y]."',":"'',");
                    $icd10_show   .= str_replace('utama','',($array_result_icd10[$y])?$array_result_icd10[$y].",":"");
                    
                }

            $icd9 = $rs->fields['icd9'];
            $icd9 = trim($icd9,'{}');
            $array_result_icd9   = explode(",",$icd9);
            $icd9_new  = $icd9_show = '';
            for ($y = 0; $y <= 29; $y++)
                {
                    $icd9_new  .= ($array_result_icd9[$y])?"'".$array_result_icd9[$y]."',":"'',";
                    $icd9_show  .= ($array_result_icd9[$y])?$array_result_icd9[$y].",":"";
                }
                    $icd9_new  .= $icd9_new.')';
                    $icd9_new   = str_replace(',)','',$icd9_new);
             
             // END ICD
            
            // $pid_pasien     = ($rs->fields['old_rm']!='')?$rs->fields['old_rm']:$this->get_medical_record_id($rs->fields['pid']);
            $pid_pasien     = ($rs->fields['old_rm']!='')?$rs->fields['old_rm']:$rs->fields['pid'];
            $cek_ar         = $base->dbGetOne("select sum(amount_invoiced) from bill_patient where regpid = ".$rs->fields['regpid']);
            if($cek_ar  <=  0){
                // KALO UDAH DI AR G USAH BISA KIRIM LAGI jadi di hide
            $berat = ($rs->fields['weight'])?$rs->fields['weight']:0;
            $berat = $berat * 1000;

                $fungsi .= "<img style=\"cursor:pointer\"; onclick=
                                        \"first_step_send_cbg('".$rs->fields['regpid']
                                                        ."','".$pid_pasien
                                                        ."','".$rs->fields['name_real']
                                                        ."','".$sex
                                                        ."','".$rs->fields['date_birthv2']
                                                        ."','".$model_pembayaran
                                                        ."','".$rs->fields['skp']
                                                        ."','".$rs->fields['no_sep']
                                                        ."','".$jenisrawat
                                                        ."','".$kelas
                                                        ."','".$rs->fields['reg_datev2'] 
                                                        ."','".$rs->fields['discharge_datev2']
                                                        ."','".$carapulang
                                                        ."','".str_replace(","," ",$rs->fields['dokter'])
                                                        ."','".$berat
//                                                        ."','".$rs->fields['dijamin']
                                                        ."','".$rs->fields['dijamin']
                                                        ."','".$rujukan
                                                        ."','".$bhp
                                                        ."','".$severity3
                                                        ."','".$adl
                                                        ."','".$spec_proc
                                                        ."','".$spec_dr
                                                        ."','".$spec_inv
                                                        ."','".$spec_prosth."',".
                                                        $icd10_new.$icd9_new.");\" 
                                                        alt=\"Kirim ke ina-CBG\" 
                                                        align=\"absmiddle\" 
                                                        title=\"Kirim ke ina-CBG\"  
                                                        src=\"images/icon/tindakan.gif\">";
                        }
            
                          $fungsi .= '&nbsp;<img style="cursor:pointer;" 
                                            onclick="popFullScreen2(\'?mod=inacbg_nh&cmd=lap_individu&regpid='
                                            .$rs->fields['regpid']
                                            .'&pid='.$rs->fields['pid']
                                            .'&did='.$rs->fields['current_dept_nr']
                                            .'\');return false;" 
                                            align="absmiddle" title="Laporan Individual Pasien" 
                                            alt="Laporan Individual Pasien" 
                                            src="images/icons/topmenu/laporan.png">';
                          $fungsi .= '&nbsp;<img style="cursor:pointer;" 
                                            onclick="sinkron(\''.$rs->fields['no_sep'].'\',\''.$rs->fields['regpid'].'\');return false;" 
                                            align="absmiddle" title="Sinkronisasi SEP" 
                                            alt="Sinkronisasi SEP" 
                                            src="images/icons/topmenu/akses_aplikasi.png">';
                          $fungsi .= '';

              if($tarif_inacbg==''){
                $selisih_tarif      = "<b style='text-align:center'>-</b>";
              }
                        
            if($rs->fields['jaminan_lain'] > 0) 
                $detailjaminanlain = '<a href="?mod=kasir_controller_popup&cmd=detail_penjamin_lain&regpid='.$rs->fields['regpid'].'" onClick="NewWindow(this.href,\'morbiditas\',\'900\',\'400\',\'yes\');return false;">'.$this->format_money($base, $rs->fields['jaminan_lain']).'</a>';
            else
                $detailjaminanlain = $this->format_money($base, $rs->fields['jaminan_lain']);
            
    if($rs->fields['cara_keluar']==''){
        $cara_keluar = '1';
    }else{
        $cara_keluar = $rs->fields['cara_keluar'];
    }

    $kel        = "SELECT 'Sembuh' as status_keluar,1 as id 
                    UNION ALL
                    SELECT 'Rujuk' as status_keluar, 2 as id
                    UNION ALL
                    SELECT 'Pulang Paksa' as status_keluar,3 as id 
                    UNION ALL
                    SELECT 'Meninggal Dunia' as status_keluar, 4 as id 
                    UNION ALL
                    SELECT 'Tidak Tahu' as status_keluar, 5 as id ";
    $rskel      = $base->dbquery($kel);
    $cb_kel     = $rskel->getMenu2('keluar',$cara_keluar,true,false,0,' class="textbox" id="keluar_'.$rs->fields['regpid'].'"');


                $tpl->assignDynamic('row',array(
                            'NO'                       => $no, // . '::'.$model_pembayaran,
                            'CBKELUAR'                 => $cb_kel,
                            'VDISKEL'                  => $vdiskel,
                            'PENJAMIN'                 => $base->dbGetOne("SELECT ifirm_name FROM insurance_firm WHERE ifirm_id ='".$rs->fields['ifirm_id']."'"),
                            'NAMAPASIEN'               => $rs->fields['name_real'],
                            'VMASUK'                   => date('d M Y',strtotime($rs->fields['reg_date'])),
                            'VKELUAR'                  => date('d M Y',strtotime($rs->fields['discharge_date'])),
                            'VKELUAR2'                 => date('Y-m-d',strtotime($rs->fields['discharge_date'])),
                            'VMASUK2'                  => date('Y-m-d',strtotime($rs->fields['reg_date'])),
                            'VUTAMA'                   => $icd10_show,//$rs->fields['diagnosautama'],
                            'V9'                       => $icd9_show,
                            'VNOKARTU'                 => $rs->fields['nopeg'],
                            'NORM'                     => $this->get_medical_record_id($rs->fields['pid']),
                            'NOREG'                    => $this->get_admit_id($rs->fields['regpid']),
                            'regpid'                   => $rs->fields['regpid'],
                            'pid'                   => $rs->fields['pid'],
                            'JENIS'                    => $jenisrawat,
                            'NOSEP'                    => $rs->fields['no_sep'],// edit cv 111214, biar seragam jadi no_sep aja semua
                            'POLY'                     => $rs->fields['name_short'], //$base->dbGetOne("select name_short FROM department where did='".$rs->fields['current_dept_nr']."'"),
                            'VWAJIB'                   => $this->format_money($base, $rs->fields['wajib_bayar'] - $rs->fields['jaminan_lain']),
                            'VDJAMIN'                  => $this->format_money($base, $rs->fields['dijamin']),
                            'VDIJAMINLAIN'             => $detailjaminanlain,
                            'VTOTAL'                   => $this->format_money($base, $rs->fields['totalall']),
                            'RS'                       => str_replace('.00','',$tarif_rs),
                            'INA'                      => $this->format_money($base, $tarif_inacbg),
                            'SEL'                      => $selisih_tarif,
                            'VCBGCODE'                 => $rs->fields['cbg_code'],
                            'VNORM_LAMA'               => $rs->fields['old_rm'],
                            'VFUNGSI'                  => $fungsi,
                            'VKELASCBG'                => $cbkelas,
                            'VKELASCBGSIMPAN'          => $cbkelas_simpan,
                            'TARIFINA'                 => $this->format_money($base,$rs->fields['tarif_cbg']),
//START SPECIAL CMG 
                            'KODEPROC'                 => $rs->fields['s_procedure'],
                            'TARIFPR'                  => $this->format_money($base,$rs->fields['tarif_sp']),
                            'KODEDRUGS'                => $rs->fields['s_drug'],
                            'TARIFDRUGS'               => $this->format_money($base,$rs->fields['tarif_sdrug']),
                            'KODEINVEST'                => $rs->fields['s_sinv'],
                            'TARIFINVEST'               => $this->format_money($base,$rs->fields['tarif_sinv']),
                            'KODEPROSTH'                => $rs->fields['s_prothesis'],
                            'TARIFPROSTH'               => $this->format_money($base,$rs->fields['tarif_prothesis']),
//END SPECIAL CMG                            

                            'KELASKIRIM'                => ($rs->fields['is_inpatient']=='t')?$base->dbGetOne("select (CASE WHEN kelas_kirim =1 THEN 'KELAS I'  WHEN kelas_kirim=2 THEN  'KELAS II' WHEN kelas_kirim=3 THEN 'KELAS III' ELSE '' END) FROM history_cbg where regpid='".$rs->fields['regpid']."'").'</span>':'RAJAL',
                            'DISPRANAP'                 => $disp_ranap,
                            'KELASTANGGUNGAN'           => $rs->fields['nama_kelas_jaminan'],
                            'KELASRAWAT'                => ($rs->fields['class_name'])?$rs->fields['class_name']:'RAJAL',
                            'KELASHAK'                  => $rs->fields['kelas_hak'],
                            'KELASKIRIMSELSIH'          => 'Kelas '.$rs->fields['kelas_selisih'],
                            'CBG_RAWAT'                 => $this->format_money($base,$tarif_inacbg),
                            'CBG_SELISIH_KIRIM_TARIF'   => $this->format_money($base, $rs->fields['tarif_cbg_kirim']), 
                            'SELISIH_DILUAR_BPJS'       =>  $this->format_money($base, ($rs->fields['totalall'] - $tarif_inacbg)),
                            'SELISIH_SESAMA_BPJS'       =>  $this->format_money($base, ($rs->fields['tarif_cbg_kirim'] - $tarif_inacbg)),
                            'DISRANAP'                  => ($rs->fields['is_inpatient']=='t')?'':'none',
                            'ALLRS'                     => $rs->fields['totalall'],
                            'CHKKELAS'                  => ($rs->fields['naik_kelas']=='t')?'checked="checked"':'',
                            'CHKKELASTURUN'             => ($rs->fields['turun_kelas']=='t')?'checked="checked"':'',
                            'DISABLED'                  => $disabled,
                            'DISABLEDTURUN'             => $disabled_turun,
                            'SID'   => MYSID,
                            ));


    $icd10_new  = '';
    $icd10_show = '';

                    $tpl->parseConcatDynamic('row');
                    $rs->moveNext();
        }
        
    }

    $this->tpl = $tpl; 
 }/*}}}*/




    function sub_check_drugs($base){

//$base->db->debug =true;
        $link_inacbg  = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_inacbg'");
        $userinacbg  = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='user_inacbg'");
        $passinacbg  = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='pass_inacbg'");
        $url_cmg        = $link_inacbg."ws_cmg.php";
        $curlHandle = curl_init();
        curl_setopt($curlHandle, CURLOPT_URL, $url_cmg);
//        curl_setopt($curlHandle, CURLOPT_POSTFIELDS, "reqdata=cmg&proc=13.41");
        curl_setopt($curlHandle, CURLOPT_POSTFIELDS, "reqdata=sdrug");
        curl_setopt($curlHandle, CURLOPT_HEADER, 0);
        curl_setopt($curlHandle, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($curlHandle, CURLOPT_TIMEOUT,30);
        curl_setopt($curlHandle, CURLOPT_POST, 1);
        $response= curl_exec($curlHandle);
        curl_close($curlHandle);
        $data= json_decode($response,true);
    
    $select      = "<select name='sdrug_cbg' id='sdrug_cbg'>";
    $select     .= "<option value=></option>";
        if (is_array($data)) {
            foreach ($data as $row) {
                $select     .= "<option value=".$row['code'].">".$row['sdrug']."</option>";
               }
        }

    $select     .= "</select>";
    
    // DIHARCODE HEULA SEMENTAUN DARI PAK HAIDAR
/*
    $select      = "<select name='sdrug_cbg' id='sdrug_cbg'>";
    $select     .= "<option value=></option>";
    $select     .= '<option value=DD01>Streptokinase</option>';
    $select     .= '<option value=DD02>Deferiprone</option>';
    $select     .= '<option value=DD03>Deferoksamin</option>';
    $select     .= '<option value=DD04>Deferasirox</option>';
    $select     .= '<option value=DD05>Human Albumin</option>';
    $select     .= '<select>';
*/    
    $hasil      = $select;
        die($hasil);    
      }


    function sub_insert_cbg($base)/*{{{*/
    {
        /*if($_SESSION['userdata']->pid == 1){
        $base->db->debug =true;
        var_dump($this->get_var("pid"));
    }*/
        $cbg_code       = $this->get_var("cbg_code");
        $tarif          = $this->get_var("tarif");
        $regpid         = $this->get_var("regpid");
        $pid            = str_replace('-','',$this->get_var("pid"));
        $cara_keluar    = $this->get_var('cara_keluar');
        $tgl_keluar     = $this->get_var('tgl_keluar');
        $naik_kelas     = $this->get_var('naik_kelas','f');
        $turun_kelas     = $this->get_var('turun_kelas','f');
        $kelas_selisih     = $this->get_var('kelas_selisih');
//         echo $naik_kelas;
        $sa                  = $this->get_var("sa"); //JIWA
        $tarif_sa            = $this->get_var("tarif_sa");
        $s_procedure         = $this->get_var("s_procedure");
        $sproc_tarif         = $this->get_var("sproc_tarif");
        $s_prothesis         = $this->get_var("s_prothesis");
        $tariff_spros        = $this->get_var("tariff_spros");
        $s_sinv              = $this->get_var("s_sinv");
        $tariff_sinv         = $this->get_var("tariff_sinv");
        $s_drug              = $this->get_var("s_drug");
        $tariff_sdrug        = $this->get_var("tariff_sdrug");
        $description         = ltrim($this->get_var("description"));
        $kelas               = $this->get_var("kelas");
        $tarif_hak_kelas     = $this->get_var("tarif_hak_kelas");

    $base->db->beginTrans();

    $record = array();

    $cek            = $base->dbGetOne("select count(regpid) from history_cbg where regpid='".$regpid."'");
    $sql = "SELECT * FROM history_cbg WHERE regpid='".$regpid."'";
    $rs = $base->dbquery($sql);
    if($cek <1){
        $record['regpid']       = $regpid;
        $record['pid']      = $pid;
    }
//    echo 'iki : '.$tarif_hak_kelas;
    $record['cbg_code']     = $cbg_code;
    $record['naik_kelas']   = $naik_kelas;
    $record['turun_kelas']  = $turun_kelas;
    $record['kelas_selisih']    = $kelas_selisih;
    $record['tarif_cbg']    = $tarif;
    $record['tgl_kirim']    = 'now()';
    $record['sa']           = $sa;
    $record['tariff_sa']    = $tariff_sa;
    $record['s_procedure']  = $s_procedure;
    $record['tarif_sp']     = $sproc_tarif;
    $record['s_prothesis']  = $s_prothesis;
    $record['tarif_prothesis']  = $tariff_spros;
    $record['s_sinv']           = $s_sinv;
    $record['tarif_sinv']       = $tariff_sinv;
    $record['s_drug']           = $s_drug;
    $record['tarif_sdrug']      = $tariff_sdrug;
    $record['description']      = $description;
    $record['kelas_kirim']      = $kelas;
    $record['cara_keluar']      = $cara_keluar;
    $record['tgl_keluar']       = $tgl_keluar;
    if($tarif_hak_kelas!=''){
    $record['tarif_cbg_kirim']       = $tarif_hak_kelas;
    }


        
        if($cek >=1){
              $sql      = $base->db->getUpdateSQL($rs,$record);
        }else{
            $sql        = $base->db->getInsertSQL($rs,$record);

        }
        
        $ok         = $base->dbQuery($sql);

        if($base->db->debug==true)
        {
            $base->db->rollBackTrans();
            die('error : Debug');
        }

        if ($ok){
            $base->db->commitTrans();   
            $statusny       = "ok";
        }else{
            $statusny       = "error";
        }
        die($statusny);
    }/*}}}*/
    
    
    
   
  
   function sub_history_cbg($base){
    $tpl = $base->_get_tpl('history_cbg.html');
    $tpl->defineDynamicBlock('lst');

    $icdutama   = $this->get_var('icdutama');
    $icd9cari   = $this->get_var('icd9');

    if($icdutama!=''){
        $addutama       = " AND UPPER(b.nama) LIKE UPPER('%".$icdutama."%')";
    }

    $sql        = "SELECT * 
    FROM (
              SELECT a.icdid,
                     b.nama as icd_utama,
                 (SELECT array_to_string(array(SELECT y.str FROM patient_icd9 x 
                          LEFT JOIN icd9_rel y ON (x.cui = y.cui) 
                          WHERE x.regpid = a.regpid order by y.str asc), '<br>')) as icd9,
                 (SELECT array_to_string(array(SELECT y.nama FROM patient_icd x 
                          LEFT JOIN icd10 y ON (x.icdid = y.icdid) 
                          WHERE x.regpid = a.regpid AND x.is_utama <> 't'), '<br>')) as icd_tambahan,
                     c.tarif_cbg,c.cbg_code
              FROM patient_icd a
                   LEFT JOIN icd10 b ON (a.icdid = b.icdid)
                   INNER JOIN history_cbg c ON (a.regpid=c.regpid)
              WHERE a.is_utama = 't'  {$addutama}
        ) AS his_icd
    
    GROUP BY icdid,icd_utama,icd9,tarif_cbg,cbg_code,icd_tambahan";
    $rs     = $base->dbQuery($sql);

    if ($rs->EOF)
    {
        $tpl->assign('lst',"<tr align='center'><td colspan='6' bgcolor=\"#EEEEEE\">Tidak ada Data </td></tr>");
    }

    $no     = 1;
    while (!$rs->EOF)
    {
        $icd9       = $rs->fields['icd9'];

      $tpl->AssignDynamic('lst', array(
            'VNO'            => $no++,
            'VICDUTAMA'      => $rs->fields['icd_utama'],
            'VICD9'          => $rs->fields['icd9'],
            'KODECBG'        => $rs->fields['cbg_code'],
            'ICDTAMBAHAN'    => $rs->fields['icd_tambahan'],
            'TARIFCBG'       => $this->format_money($base,$rs->fields['tarif_cbg']),
      ));
            

      $tpl->parseConcatDynamic('lst');
      $rs->moveNext();
    }
    
    
        $tpl->assign(array(
                'ICDUTAMA' => $this->get_var('icdutama'),
                'ICD9'     => $this->get_var('icd9'),
            )); 
    $this->tpl = $tpl; 
   }

       function sub_get_tarif_cbg_json($base){
        $this->_get_tarif_cbg_json_before($base);
        $kd_rs  = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='kode_rs'");
        $kelas_rs  = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='kelas_rs'");
        $link_inacbg  = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_inacbg'");
        $userinacbg  = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='user_inacbg'");
        $passinacbg  = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='pass_inacbg'");
        $naik_kelas = $this->get_var('naik_kelas');
        $regpid      = $this->get_var('regpid');
	$tlmasuk 	= $base->dbGetOne("select date(reg_date) from regpatient where regpid=".$regpid);
        $tlkeluar        = $base->dbGetOne("select date(discharge_date) from regpatient where regpid=".$regpid);

        $url        = $link_inacbg."get_cbg_t_simrs.php?";
//        $url        = $link_inacbg."get_cbg_sementara.php?";
        $url        .= 'user_nm='.$userinacbg;
        $url        .= '&user_pw='.$passinacbg;
        $url        .= '&norm='.$this->get_var('norm');
        $url        .= '&nm_pasien='.str_replace(' ','%20',$this->get_var('nm_pasien'));
        $url        .= '&jns_kelamin='.$this->get_var('jns_kelamin');
        $url        .= '&tgl_lahir='. str_replace(' ','%20',$this->get_var('tgl_lahir'));
        $url        .= '&jns_pbyrn='.$this->get_var('jns_pbyrn');
        $url        .= '&no_peserta='.trim($this->get_var('no_peserta'));
        $url        .= '&no_sep='.trim($this->get_var('no_sep'));
        $url        .= '&jns_perawatan='.$this->get_var('jns_perawatan');
        $url        .= '&kls_perawatan='.$this->get_var('kls_perawatan');
        $url        .= '&tgl_masuk='.date('Y-d-m',strtotime($tlmasuk)); //date('Y-m-d',strtotime($this->get_var('tgl_masuk')));// str_replace(' ','%20',$this->get_var('tgl_masuk'));
        $url        .= '&tgl_keluar='.date('Y-d-m',strtotime($tlkeluar)); //str_replace(' ','%20',$this->get_var('tgl_keluar'));
        $url        .= '&cara_keluar='.$this->get_var('cara_keluar');
        $url        .= '&dpjp='.str_replace(' ','%20',$this->get_var('dpjp')); // dokter
        $url        .= '&berat_lahir='.$this->get_var('berat_lahir');
        $url        .= '&tarif_rs='.$this->get_var('tarif_rs');
        $url        .= '&srt_rujukan='.$this->get_var('srt_rujukan');
        $url        .= '&bhp='.$this->get_var('bhp');
        $url        .= '&severity3='.$this->get_var('severity3');
        $url        .= '&adl='.$this->get_var('adl');
        // SPECIAL PROCEDURE
        $url_cmg        = $link_inacbg."ws_cmg.php";
        $rs         = $base->dbQuery("select code from patient_icd9 where regpid=".$regpid);
        $result     = $rs->GetArray();
        $length     = count($result);

        foreach ($result as $i => $data ){
    
                    $icd9    =  $result[$i]['code'];
                    $curlHandle = curl_init();
                    curl_setopt($curlHandle, CURLOPT_URL, $url_cmg);
                    curl_setopt($curlHandle, CURLOPT_POSTFIELDS, "reqdata=cmg&proc=".$icd9);
//                    curl_setopt($curlHandle, CURLOPT_POSTFIELDS, "reqdata=sdrug");
                    curl_setopt($curlHandle, CURLOPT_HEADER, 0);
                    curl_setopt($curlHandle, CURLOPT_RETURNTRANSFER, 1);
                    curl_setopt($curlHandle, CURLOPT_TIMEOUT,30);
                    curl_setopt($curlHandle, CURLOPT_POST, 1);
                    $response= curl_exec($curlHandle);
                    curl_close($curlHandle);
                    $data= json_decode($response,true);
    
                    if (is_array($data)) {
                        foreach ($data as $row) {
                            if($row['group_code']=='sprosthesis'){
                                    $sprosth        = $row['code'];
                            }else if($row['group_code']=='sprocedure'){
                                    $sproc          = $row['code'];
                            }else if($row['group_code']=='sinvestigation'){
                                    $sinv           = $row['code'];
                            }else if($row['group_code']=='sdrug'){
                                    $sdrug          = $row['code'];
                            }else{
                                    $sprosth        = '';
                                    $sproc          = '';
                                    $sinv           = '';
                                    $sdrug          = '';
                            }
                        }
                    }
    
            }
/*
echo '<pre>';
print_r($data);
echo '</pre>';
*/
//                    echo 'Prosthesis : = '.$sprosth.'<br>';
//                    echo 'procedur : = '.$sproc.'<br>';
//                    echo 'invest : = '.$sinv.'<br>';

        $url        .= '&spec_proc='.$sproc;
//        $url        .= '&spec_dr='.$sdrug;
        $url        .= '&spec_dr='.$this->get_var('spec_dr');
        $url        .= '&spec_inv='.$sinv;
        $url        .= '&spec_prosth='.$sprosth;
    

        // ICD 10
        $url        .= '&diag1='.trim($this->get_var('diag1'),' ');
        $url        .= '&diag2='.trim($this->get_var('diag2'),' ');
        $url        .= '&diag3='.trim($this->get_var('diag3'),' ');
        $url        .= '&diag4='.trim($this->get_var('diag4'),' ');

        $url        .= '&diag5='.trim($this->get_var('diag5'),' ');
        $url        .= '&diag6='.trim($this->get_var('diag6'),' ');
        $url        .= '&diag7='.trim($this->get_var('diag7'),' ');
        $url        .= '&diag8='.trim($this->get_var('diag8'),' ');
        $url        .= '&diag9='.trim($this->get_var('diag9'),' ');
        $url        .= '&diag10='.trim($this->get_var('diag10'),' ');
        $url        .= '&diag11='.trim($this->get_var('diag11'),' ');
        $url        .= '&diag12='.trim($this->get_var('diag12'),' ');
        $url        .= '&diag13='.trim($this->get_var('diag13'),' ');
        $url        .= '&diag14='.trim($this->get_var('diag14'),' ');
        $url        .= '&diag15='.trim($this->get_var('diag15'),' ');
        $url        .= '&diag16='.trim($this->get_var('diag16'),' ');
        $url        .= '&diag17='.trim($this->get_var('diag17'),' ');
        $url        .= '&diag18='.trim($this->get_var('diag18'),' ');
        $url        .= '&diag19='.trim($this->get_var('diag19'),' ');
        $url        .= '&diag20='.trim($this->get_var('diag20'),' ');
        $url        .= '&diag21='.trim($this->get_var('diag21'),' ');
        $url        .= '&diag22='.trim($this->get_var('diag22'),' ');
        $url        .= '&diag23='.trim($this->get_var('diag23'),' ');
        $url        .= '&diag24='.trim($this->get_var('diag24'),' ');
        $url        .= '&diag25='.trim($this->get_var('diag25'),' ');
        $url        .= '&diag26='.trim($this->get_var('diag26'),' ');
        $url        .= '&diag27='.trim($this->get_var('diag27'),' ');
        $url        .= '&diag28='.trim($this->get_var('diag28'),' ');
        $url        .= '&diag29='.trim($this->get_var('diag29'),' ');
        $url        .= '&diag30='.trim($this->get_var('diag30'),' ');
        
        
        //TINDAKAN ICD 9
        $url        .= '&proc1='.trim($this->get_var('proc1'),' ');
        $url        .= '&proc2='.trim($this->get_var('proc2'),' ');
        $url        .= '&proc3='.trim($this->get_var('proc3'),' ');
        $url        .= '&proc4='.trim($this->get_var('proc4'),' ');
        $url        .= '&proc5='.trim($this->get_var('proc5'),' ');
        $url        .= '&proc6='.trim($this->get_var('proc6'),' ');
        $url        .= '&proc7='.trim($this->get_var('proc7'),' ');
        $url        .= '&proc8='.trim($this->get_var('proc8'),' ');
        $url        .= '&proc9='.trim($this->get_var('proc9'),' ');
        $url        .= '&proc10='.trim($this->get_var('proc10'),' ');
        $url        .= '&proc11='.trim($this->get_var('proc11'),' ');
        $url        .= '&proc12='.trim($this->get_var('proc12'),' ');
        $url        .= '&proc13='.trim($this->get_var('proc13'),' ');
        $url        .= '&proc14='.trim($this->get_var('proc14'),' ');
        $url        .= '&proc15='.trim($this->get_var('proc15'),' ');
        $url        .= '&proc16='.trim($this->get_var('proc16'),' ');
        $url        .= '&proc17='.trim($this->get_var('proc17'),' ');
        $url        .= '&proc18='.trim($this->get_var('proc18'),' ');
        $url        .= '&proc19='.trim($this->get_var('proc19'),' ');
        $url        .= '&proc20='.trim($this->get_var('proc20'),' ');
        $url        .= '&proc21='.trim($this->get_var('proc21'),' ');
        $url        .= '&proc22='.trim($this->get_var('proc22'),' ');
        $url        .= '&proc23='.trim($this->get_var('proc23'),' ');
        $url        .= '&proc24='.trim($this->get_var('proc24'),' ');
        $url        .= '&proc25='.trim($this->get_var('proc25'),' ');
        $url        .= '&proc26='.trim($this->get_var('proc26'),' ');
        $url        .= '&proc27='.trim($this->get_var('proc27'),' ');
        $url        .= '&proc28='.trim($this->get_var('proc28'),' ');
        $url        .= '&proc29='.trim($this->get_var('proc29'),' ');
        $url        .= '&proc30='.trim($this->get_var('proc30'),' ');

//$url   = str_replace('%20','',$url);       

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        $response = curl_exec($ch);
        curl_close($ch);
        //echo $curl_scraped_page;
        $decoded = json_decode( trim($response,'()'));

/*
        echo '<pre>';
        echo $url.'<hr>';
        print_r($decoded);
        echo '</pre>';
*/
        $status     = $decoded->status;
        $status_msg = $decoded->status_msg;
        $tarif      = $decoded->tariff;
        $cbg_code   = $decoded->cbg_code;

        $sa                 = $decoded->sa; //JIWA
        $tarif_sa           = $decoded->tariff_sa; 
        $s_procedure        = $decoded->s_procedure;
        $sproc_tarif        = $decoded->tariff_sp; 
        $s_prothesis         = $decoded->s_prosthesis; 
        $tariff_spros        = $decoded->tariff_spros; 
        $s_sinv             = $decoded->s_inv; 
        $tariff_sinv        = $decoded->tariff_sinv;
        $s_drug             = $decoded->s_drug; 
        $tariff_sdrug       = $decoded->tariff_sdrug; 
        $description        = $decoded->description; 

        $tarif_hak              = ($decoded->tariff!='None')?$decoded->tariff:0;
        $tarif_sa_hak           = ($decoded->tariff_sa!='None')?$decoded->tariff_sa:0; 
        $sproc_tarif_hak        = ($decoded->tariff_sp!='None')?$decoded->tariff_sp:0; 
        $tariff_spros_hak       = ($decoded->tariff_spros!='None')?$decoded->tariff_spros:0; 
        $tariff_sinv_hak        = ($decoded->tariff_sinv!='None')?$decoded->tariff_sinv:0;
        $tariff_sdrug_hak       = ($decoded->tariff_sdrug!='None')?$decoded->tariff_sdrug:0; 
        $all_tarif_tanggungan   = $tarif_hak+$tarif_sa_hak+$tariff_sdrug_hak+$tariff_sinv_hak+$tariff_spros_hak+$sproc_tarif_hak;


        $arr = array(
                "status"            => $status,
                "status_msg"        => $status_msg,
                "tariff"            => $tarif,
                "cbg_code"          => $cbg_code,
                // SPESIAL CMG
                "sa"                => $sa,
                "tariff_sa"         => $tarif_sa,
                "s_procedure"       => $s_procedure,
                "sproc_tarif"       => $sproc_tarif,
                "s_prothesis"       => ($s_prothesis)?$s_prothesis:'none',
                "tariff_spros"      => $tariff_spros,
                "s_sinv"            => ($s_sinv)?$s_sinv:'none',
                "tariff_sinv"       => $tariff_sinv,
                "s_drug"            => ($s_drug)?$s_drug:'none',
                "tariff_sdrug"      => $tariff_sdrug,
                "description"       => $description,
                "total_cbg_tarif"   => $all_tarif_tanggungan,
            );
            echo ($tarif_hak_kelas);
        die (json_encode($arr));
        
       } 


       function _get_tarif_cbg_json_before($base){
        
        $link_inacbg  = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_inacbg'");
        $userinacbg  = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='user_inacbg'");
        $passinacbg  = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='pass_inacbg'");
        $regpid      = $this->get_var('regpid');
        $tlmasuk        = $base->dbGetOne("select date(reg_date) from regpatient where regpid=".$regpid);
        $tlkeluar        = $base->dbGetOne("select date(discharge_date) from regpatient where regpid=".$regpid);

        
//        $url        = $link_inacbg."get_cbg_t_simrs.php?";
//        $url        = $link_inacbg."get_cbg_sementara.php?";
        $url        = $link_inacbg."get_cbg_t_simrs_before.php?";
        $url        .= 'user_nm='.$userinacbg;
        $url        .= '&user_pw='.$passinacbg;
        $url        .= '&norm='.$this->get_var('norm');
        $url        .= '&nm_pasien='.str_replace(' ','%20',$this->get_var('nm_pasien'));
        $url        .= '&jns_kelamin='.$this->get_var('jns_kelamin');
        $url        .= '&tgl_lahir='. str_replace(' ','%20',$this->get_var('tgl_lahir'));
        $url        .= '&jns_pbyrn='.$this->get_var('jns_pbyrn');
        $url        .= '&no_peserta='.trim($this->get_var('no_peserta'));
        $url        .= '&no_sep='.trim($this->get_var('no_sep'));
        $url        .= '&jns_perawatan='.$this->get_var('jns_perawatan');
        $url        .= '&kls_perawatan='.$this->get_var('kls_perawatan');
//        $url        .= '&tgl_masuk='.$this->get_var('tgl_masuk');
//        $url        .= '&tgl_keluar='.date('Y-m-d', strtotime($this->get_var('tgl_keluar')));
        $url        .= '&tgl_masuk='.date('Y-d-m',strtotime($tlmasuk)); //date('Y-m-d',strtotime($this->get_var('tgl_masuk')));// str_replace(' ','%20',$this->get_var('tgl_masuk'));
        $url        .= '&tgl_keluar='.date('Y-d-m',strtotime($tlkeluar)); //str_replace(' ','%20',$this->get_var('tgl_keluar'));

        $url        .= '&cara_keluar='.$this->get_var('cara_keluar');
        $url        .= '&dpjp='.str_replace(' ','%20',$this->get_var('dpjp')); // dokter
        $url        .= '&berat_lahir='.$this->get_var('berat_lahir');
        $url        .= '&tarif_rs='.$this->get_var('tarif_rs');
        $url        .= '&srt_rujukan='.$this->get_var('srt_rujukan');
        $url        .= '&bhp='.$this->get_var('bhp');
        $url        .= '&severity3='.$this->get_var('severity3');
        $url        .= '&adl='.$this->get_var('adl');
        // SPECIAL PROCEDURE
        $url_cmg        = $link_inacbg."ws_cmg.php";
        $rs         = $base->dbQuery("select code from patient_icd9 where regpid=".$regpid);
        $result     = $rs->GetArray();
        $length     = count($result);

        foreach ($result as $i => $data ){
    
                    $icd9    =  $result[$i]['code'];
                    $curlHandle = curl_init();
                    curl_setopt($curlHandle, CURLOPT_URL, $url_cmg);
                    curl_setopt($curlHandle, CURLOPT_POSTFIELDS, "reqdata=cmg&proc=".$icd9);
//                    curl_setopt($curlHandle, CURLOPT_POSTFIELDS, "reqdata=sdrug");
                    curl_setopt($curlHandle, CURLOPT_HEADER, 0);
                    curl_setopt($curlHandle, CURLOPT_RETURNTRANSFER, 1);
                    curl_setopt($curlHandle, CURLOPT_TIMEOUT,30);
                    curl_setopt($curlHandle, CURLOPT_POST, 1);
                    $response= curl_exec($curlHandle);
                    curl_close($curlHandle);
                    $data= json_decode($response,true);
    
                    if (is_array($data)) {
                        foreach ($data as $row) {
                            if($row['group_code']=='sprosthesis'){
                                    $sprosth        = $row['code'];
                            }else if($row['group_code']=='sprocedure'){
                                    $sproc          = $row['code'];
                            }else if($row['group_code']=='sinvestigation'){
                                    $sinv           = $row['code'];
                            }else if($row['group_code']=='sdrug'){
                                    $sdrug          = $row['code'];
                            }else{
                                    $sprosth        = '';
                                    $sproc          = '';
                                    $sinv           = '';
                                    $sdrug          = '';
                            }
                        }
                    }
    
            }

        $url        .= '&spec_proc='.$sproc;
        $url        .= '&spec_dr='.$this->get_var('spec_dr');
        $url        .= '&spec_inv='.$sinv;
        $url        .= '&spec_prosth='.$sprosth;
    

        // ICD 10
        $url        .= '&diag1='.trim($this->get_var('diag1'),' ');
        $url        .= '&diag2='.trim($this->get_var('diag2'),' ');
        $url        .= '&diag3='.trim($this->get_var('diag3'),' ');
        $url        .= '&diag4='.trim($this->get_var('diag4'),' ');

        $url        .= '&diag5='.trim($this->get_var('diag5'),' ');
        $url        .= '&diag6='.trim($this->get_var('diag6'),' ');
        $url        .= '&diag7='.trim($this->get_var('diag7'),' ');
        $url        .= '&diag8='.trim($this->get_var('diag8'),' ');
        $url        .= '&diag9='.trim($this->get_var('diag9'),' ');
        $url        .= '&diag10='.trim($this->get_var('diag10'),' ');
        $url        .= '&diag11='.trim($this->get_var('diag11'),' ');
        $url        .= '&diag12='.trim($this->get_var('diag12'),' ');
        $url        .= '&diag13='.trim($this->get_var('diag13'),' ');
        $url        .= '&diag14='.trim($this->get_var('diag14'),' ');
        $url        .= '&diag15='.trim($this->get_var('diag15'),' ');
        $url        .= '&diag16='.trim($this->get_var('diag16'),' ');
        $url        .= '&diag17='.trim($this->get_var('diag17'),' ');
        $url        .= '&diag18='.trim($this->get_var('diag18'),' ');
        $url        .= '&diag19='.trim($this->get_var('diag19'),' ');
        $url        .= '&diag20='.trim($this->get_var('diag20'),' ');
        $url        .= '&diag21='.trim($this->get_var('diag21'),' ');
        $url        .= '&diag22='.trim($this->get_var('diag22'),' ');
        $url        .= '&diag23='.trim($this->get_var('diag23'),' ');
        $url        .= '&diag24='.trim($this->get_var('diag24'),' ');
        $url        .= '&diag25='.trim($this->get_var('diag25'),' ');
        $url        .= '&diag26='.trim($this->get_var('diag26'),' ');
        $url        .= '&diag27='.trim($this->get_var('diag27'),' ');
        $url        .= '&diag28='.trim($this->get_var('diag28'),' ');
        $url        .= '&diag29='.trim($this->get_var('diag29'),' ');
        $url        .= '&diag30='.trim($this->get_var('diag30'),' ');
        
        
        //TINDAKAN ICD 9
        $url        .= '&proc1='.trim($this->get_var('proc1'),' ');
        $url        .= '&proc2='.trim($this->get_var('proc2'),' ');
        $url        .= '&proc3='.trim($this->get_var('proc3'),' ');
        $url        .= '&proc4='.trim($this->get_var('proc4'),' ');
        $url        .= '&proc5='.trim($this->get_var('proc5'),' ');
        $url        .= '&proc6='.trim($this->get_var('proc6'),' ');
        $url        .= '&proc7='.trim($this->get_var('proc7'),' ');
        $url        .= '&proc8='.trim($this->get_var('proc8'),' ');
        $url        .= '&proc9='.trim($this->get_var('proc9'),' ');
        $url        .= '&proc10='.trim($this->get_var('proc10'),' ');
        $url        .= '&proc11='.trim($this->get_var('proc11'),' ');
        $url        .= '&proc12='.trim($this->get_var('proc12'),' ');
        $url        .= '&proc13='.trim($this->get_var('proc13'),' ');
        $url        .= '&proc14='.trim($this->get_var('proc14'),' ');
        $url        .= '&proc15='.trim($this->get_var('proc15'),' ');
        $url        .= '&proc16='.trim($this->get_var('proc16'),' ');
        $url        .= '&proc17='.trim($this->get_var('proc17'),' ');
        $url        .= '&proc18='.trim($this->get_var('proc18'),' ');
        $url        .= '&proc19='.trim($this->get_var('proc19'),' ');
        $url        .= '&proc20='.trim($this->get_var('proc20'),' ');
        $url        .= '&proc21='.trim($this->get_var('proc21'),' ');
        $url        .= '&proc22='.trim($this->get_var('proc22'),' ');
        $url        .= '&proc23='.trim($this->get_var('proc23'),' ');
        $url        .= '&proc24='.trim($this->get_var('proc24'),' ');
        $url        .= '&proc25='.trim($this->get_var('proc25'),' ');
        $url        .= '&proc26='.trim($this->get_var('proc26'),' ');
        $url        .= '&proc27='.trim($this->get_var('proc27'),' ');
        $url        .= '&proc28='.trim($this->get_var('proc28'),' ');
        $url        .= '&proc29='.trim($this->get_var('proc29'),' ');
        $url        .= '&proc30='.trim($this->get_var('proc30'),' ');
        

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        $response = curl_exec($ch);
        curl_close($ch);
        $decoded = json_decode( trim($response,'()'));
       } 


        function sub_lap_individu($base)/*}}}*/
        {
            //if($_SESSION['userdata']->pid==1) $base->db->debug = true;
            $regpid=$this->get_var('regpid');
            $pid=$this->get_var('pid');
            $did=$this->get_var('did');

            $tpl = $base->_get_tpl('rm_individu_pasien.html');

            $sql="SELECT to_char(a.date_birth,'DD/MM/YYYY') date_birth,to_char(a.date_birth,'MM/DD/YYYY') date_birth2, a.sex
                      ,b.no_sep,to_char(b.reg_date,'DD/MM/YYYY') as reg_date,
                          
                          (CASE WHEN  c.tgl_keluar IS NULL THEN  to_char(b.discharge_date,'DD/MM/YYYY') 
                                            ELSE to_char(c.tgl_keluar,'DD/MM/YYYY') END) as dis_date,
                                            
                          (CASE WHEN  c.tgl_keluar IS NULL THEN  (date(discharge_date) - date(reg_date))+1
                                            ELSE (date(c.tgl_keluar) - date(reg_date))+1 END) as los,
                                            
                            (CASE WHEN b.keadaan_keluar='1' THEN 'Sembuh'
                                 WHEN b.keadaan_keluar='2' THEN 'Belum Sembuh (Membaik)'
                                         WHEN b.keadaan_keluar='3' THEN 'Belum Sembuh (Memburuk)'
                                         WHEN b.keadaan_keluar='4' THEN 'Mati > 48 Jam'
                                         WHEN b.keadaan_keluar='5' THEN 'Mati < 48 Jam'
                                         ELSE '-' END) as keadaan_keluar
                            ,b.reg_status
                            ,date_part('year',age(a.date_birth::timestamp)) as age_thn
                            --,(date(b.reg_date) - date(a.date_birth)) as age_hari
                            ,(date(now()) - date(a.date_birth)) as age_hari
                          ,b.is_inpatient,c.*,
                    (CASE WHEN 
                        b.ins_pay_type=1
                    THEN 
                        (SELECT SUM(amount) from bill_patient_payment x LEFT JOIN bill_patient y ON (x.bpid=y.bpid) WHERE y.regpid=b.regpid  AND y.bpid NOTNULL AND pay_type=3)
                    ELSE 
                        (SELECT SUM(potongan) from bill_patient_row x WHERE regpid=b.regpid  AND bpid NOTNULL)
                    END) as tdijamin,
                    (SELECT SUM(amount+potongan) from bill_patient_row x WHERE x.regpid=b.regpid) as totalall,
                    c.naik_kelas,
                    -- d.nama_kelas_jaminan as kelas,
                    c.kelas_kirim as kelas,
                    (CASE
                             WHEN  c.cara_keluar = 1 THEN  '1 Sembuh'
                             WHEN  c.cara_keluar = 2 THEN  '2 Rujuk' 
                             WHEN  c.cara_keluar = 3 THEN  '3 Pulang Paksa' 
                             WHEN  c.cara_keluar = 4 THEN  '4 Meninggal Dunia' 
                             WHEN  c.cara_keluar = 5 THEN  '5 Tidak Tahu' 
                             
                             ELSE 
                                ''
                             END) as keluar_cbg
                            ,a.pid, a.old_rm
                            , (select weight from general where regpid=b.regpid) as berat
                      FROM person a, regpatient b,history_cbg c,verifikasi_bpjs d
                      WHERE a.pid=$pid
                            AND a.pid=b.pid
                            AND b.regpid=$regpid
                            AND b.regpid=c.regpid
                            AND b.regpid=d.regpid";

            $rs=$base->dbQuery($sql);


        if($rs->fields['is_inpatient']=='t'){
            $jenisrawat     = 1 . ' Rawat Inap ';
        }else{
            $jenisrawat     = 2 . ' Rawat Jalan';
        }


        $sql_diag           = "SELECT b.kode ||' '|| b.nama as namaicd FROM patient_icd a LEFT JOIN icd10 b on (a.icdid=b.icdid) WHERE regpid=".$regpid." AND is_utama='f'";
        $rsx                = $base->dbQuery($sql_diag);
        $icd10              = '';
        while (!$rsx->EOF)
        {
          $icd10              .= '- '.$rsx->fields['namaicd'].'<br>';
          $rsx->moveNext();
        }
        $sql_diag9           = "SELECT b.code ||' '|| b.str as icd9
                                FROM patient_icd9 a
                                LEFT JOIN icd9_rel b ON (a.aui=b.aui) WHERE a.regpid=".$regpid."";
        $rsx9                = $base->dbQuery($sql_diag9);
        $icd9              = '';
        while (!$rsx9->EOF)
        {
          $icd9              .= '- '.$rsx9->fields['icd9'].'<br>';
          $rsx9->moveNext();
        }

    
        $special_cmg        = ($rs->fields['sa']!='None')?$rs->fields['sa'].'&nbsp;':'';
        $special_cmg        .= ($rs->fields['s_procedure']!='None')?$rs->fields['s_procedure'].'&nbsp;':'';
        $special_cmg        .= ($rs->fields['s_prothesis']!='None')?$rs->fields['s_prothesis'].'&nbsp;':'';
        $special_cmg        .= ($rs->fields['s_sinv']!='None')?$rs->fields['s_sinv'].'&nbsp;':'';
        $special_cmg        .= ($rs->fields['s_drug']!='None')?$rs->fields['s_drug']:'';


        //$tarif_rs        = ($rs->fields['naik_kelas']=='t')?$rs->fields['totalall']:$rs->fields['tdijamin'];
        $tarif_rs        = $rs->fields['totalall'];

    if ($rs->fields['kelas']==1){
        $kelasx       = 'Kelas 1';
      }else if ($rs->fields['kelas']==2){
        $kelasx       = 'Kelas 2';
     }else{
    $kelasx       = 'Kelas 3';
     }
     
        $beratLahir = ($rs->fields['berat'] != '' ) ? $rs->fields['berat'] . ' gram': '-';
     
        $tpl->assign(array(
                'TITLE'         =>$base->getLang('Laporan Individual Pasien'),
                // 'VRM'           =>$this->get_medical_record_id($pid),
                'VRM'           => ($rs->fields['old_rm']=='' || $rs->fields['old_rm']=='-')? $this->get_medical_record_id($rs->fields['pid']) : $rs->fields['old_rm'],
                'VAGE'          =>$rs->fields['date_birth'],
                'VKELAS'        => $kelasx,//$rs->fields['kelas'],
                'VSEX'          =>($rs->fields['sex']=='f')? 2 .' '. $base->getLang('Perempuan'):1 .' '. $base->getLang('Laki-Laki'),
                'VSEP'          =>$rs->fields['no_sep'],
                'VREG'          =>$rs->fields['reg_date'],
                'VKELUAR'       => $rs->fields['keluar_cbg'],
                'VUMURHARI'      =>$rs->fields['age_hari'],
                'VAGE_THN'      =>$rs->fields['age_thn'],
                'DATE_BIRTH'    =>$rs->fields['date_birth2'],
                'DATE_KELUAR'   =>$rs->fields['dis_date'],
                'LOS'           =>$rs->fields['los'].' Hari',
                'PERAWAT'       => $jenisrawat,
                'VBERAT_LAHIR'       => $beratLahir,
                'DUTAMA'        => $base->dbGetOne("SELECT b.kode ||' '|| b.nama FROM patient_icd a LEFT JOIN icd10 b on (a.icdid=b.icdid) WHERE regpid=".$regpid." AND is_utama='t'"),
                'DTAM'          => $icd10,
                'DICD9'         => $icd9,
                'VKODECBG'      => $rs->fields['cbg_code'],
                'VDESC'         => $rs->fields['description'], //$base->dbGetOne("Select description from mst_tarif_cbg where kode_cbg='".$rs->fields['cbg_code']."'"),// $rs->fields['description'], 
                'TARIFTOP'      => 'Rp. '.$this->format_money($base,$rs->fields['tarif_sa']+$rs->fields['tarif_sp']+$rs->fields['tarif_prothesis']+$rs->fields['tarif_sinv']+$rs->fields['tarif_sdrug']), 
                'VSPECIALCMG'   => $special_cmg, 
                'VKODERS'       => $base->dbGetOne("select data from configs_rs where confname='kode_rs'"),
                'VNAMARS'       => $base->dbGetOne("select data from configs_rs where confname='company_name_sort'"),
                'VKELASRS'      => $base->dbGetOne("select data from configs_rs where confname='kelas_rs'"),
                'TARIFRS'       => 'Rp '.$this->format_money($base,$tarif_rs),
                'VTOTALTARIF'   => 'Rp. '.$this->format_money($base,$rs->fields['tarif_sa']+$rs->fields['tarif_sp']+$rs->fields['tarif_prothesis']+$rs->fields['tarif_sinv']+$rs->fields['tarif_sdrug']+$rs->fields['tarif_cbg']),
                
        ));
        
            $this->tpl = $tpl;
    }/*}}}*/

    function sub_list_perkiraan_tarif ($base) /*{{{*/
    {
    //     if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

        $tpl = $base->_get_tpl('list_perkiraan_tarif.html');

        $is_excel = $this->get_var('is_excel');
        $is_print = $this->get_var('is_print');

        if ($is_excel == 'yes')
        {
            header('content-type: application/vnd.ms-excel');
            header('Content-Disposition: attachment; filename=list_perkiraan_tarif.xls');
            $tpl = $base->_get_tpl('list_perkiraan_tarif_prn.html');

            // CSS. dadan 2006-08-31
            $filename   = $base->kcfg['basedir']."/images/style.css";
            $fd         = fopen ($filename, "r");
            $css        = fread ($fd, filesize ($filename));
            fclose ($fd);

            $tpl->defineDynamicBlock('XLSHIDE');
            $tpl->assign('XLSHIDE', '');
            $tpl->assign('STYLE.CSS', $css);

            $this->no_format_money = true;
        }
        elseif ($is_print == 'yes')
            $tpl = $base->_get_tpl('list_perkiraan_tarif_prn.html');

        $dp = New Dateparse;
        $tpl->defineDynamicBlock('row');
        $mod = $this->get_var('mod');
        $tgl1 = $this->get_var('tgl1', date('d-m-Y'));
        $tgl2 = $this->get_var('tgl2', date('d-m-Y'));
        $norm = $this->get_var('norm');
        $pid = @intval(str_replace('-', '', $norm));
        $nama_pasien = $this->get_var('nama');
        $noreg = $this->get_var('noreg');
        $is_inp = $this->get_var('is_inp');
				$is_dis = $this->get_var('is_dis');
        $room_id = $this->get_var('room_id');

        $addSQL = '';
        if ($norm)
            $addSQL .= " AND b.pid = ".$pid;

        if ($nama_pasien)
            $addSQL .= " AND LOWER(CASE WHEN b.pid = 0 THEN b.nama_bebas ELSE d.name_real END) LIKE LOWER('%$nama_pasien%')";

        if ($noreg)
            $addSQL .= " AND b.no_reg = '$noreg'";

        if ($is_inp)
            $addSQL .= " AND b.is_inpatient = '$is_inp'";

        if ($room_id)
            $addSQL .= " AND TRIM(f.room_prefix) = TRIM('$room_id')";


				if ($is_dis){
						if($is_dis == 't'){
							$addSQL .= " AND b.is_discharged IS TRUE";
						}else{
							$addSQL .= " AND b.is_discharged IS NOT TRUE";
						}
				}

        $sql = "SELECT b.no_sep,a.mbid, a.regpid, b.pid, (CASE WHEN b.pid = 0 THEN b.nama_bebas ELSE d.name_real END) AS nama_pasien,
                    b.reg_date, b.no_reg, b.doctor_id, get_department_name(b.current_dept_nr) AS dept, b.is_inpatient,
                    c.kode_grouping, c.deskripsi, a.inacbg, e.class_name, (SELECT SUM(amount + potongan) FROM bill_patient_row WHERE regpid = b.regpid) AS tarif_bill, f.room_location
                FROM monitoring_biaya a
                INNER JOIN regpatient b ON b.regpid = a.regpid
                LEFT JOIN (
                    SELECT b.mgbid, a.hcid, a.tarif, b.kode_grouping, b.deskripsi
                    FROM mst_grouping_bpjs_d a, mst_grouping_bpjs b
                    WHERE b.mgbid = a.mgbid AND b.is_aktif IS TRUE
                ) c ON a.mgbid = c.mgbid AND a.hcid = c.hcid
                INNER JOIN person d ON d.pid = b.pid
                INNER JOIN hotel_class e ON e.hcid = a.hcid
                INNER JOIN vhotel_allbed f ON f.hbid = b.current_bed_nr
                WHERE DATE(b.reg_date) BETWEEN '$tgl1' AND '$tgl2' $addSQL
                ORDER BY b.pid, DATE(b.reg_date)";
        $rs = $base->dbQuery($sql);

        if ($rs->EOF)
            $tpl->assign('row', '<tr><td colspan="12" align="center">Data Tidak Ditemukan</td></tr>');

        $no = 1;
        while (!$rs->EOF)
        {
            $sqld = "SELECT b.kode, b.nama, a.is_utama
                    FROM patient_icd_eklaim a, icd10 b
                    WHERE b.icdid = a.icdid AND a.regpid = ".$rs->fields['regpid'];
            $rsd = $base->dbQuery($sqld);

            while (!$rsd->EOF)
            {
                if ($mulai) $br = "<br />";

                $diagnosa .= $br.'- '.$rsd->fields['kode'].' '.$rsd->fields['nama'];
                $mulai = true;

                $rsd->MoveNext();
            }

            $tpl->assignDynamic('row', array(
                'VNO'       => $no++,
                'VMBID'     => $rs->fields['mbid'],
                'VRML'      => $this->get_medical_record_id($rs->fields['pid']),
                'VNAMAL'    => $rs->fields['nama_pasien'],
                'VPERIODE'  => $dp->dbtstamp2stringina($rs->fields['reg_date']).' '.date('H:i', strtotime($rs->fields['reg_date'])),
                'VREGL'     => $rs->fields['no_reg'],
                'VDOC'      => $this->_get_doctor_name($base, $rs->fields['doctor_id']),
                'VDEPT'     => $rs->fields['dept'],
                'VDIAG'     => $diagnosa,
                'VKODE_G'   => $rs->fields['kode_grouping'],
                'VDESC_G'   => $rs->fields['deskripsi'],
								'VNO_SEP'		=> $rs->fields['no_sep'],
                'VCLASS'    => $rs->fields['class_name'] . ' - ' . $rs->fields['room_location'],
                'VTYPE'     => ($rs->fields['is_inpatient'] == 't') ? $base->getLang('Rawat Inap') : $base->getLang('Rawat Jalan'),
                'VTAGBILL'  => $this->format_money($base, $rs->fields['tarif_bill'], false, 2),
                'VINACBG'   => $this->format_money($base, $rs->fields['inacbg'], false, 2),
            ));

            $mulai = $br = $diagnosa = $mulai = '';

            $tpl->parseConcatDynamic('row');
            $rs->MoveNext();
        }

        $sqlt = "SELECT 'Rawat Jalan' AS name, 'f' AS id UNION
                SELECT 'Rawat Inap' AS name, 't' AS id
                ORDER BY id";
        $rst = $base->dbQuery($sqlt);

				$sqlp = "SELECT 'Masih Aktif' AS name, 'f' AS id UNION
                SELECT 'Sudah Pulang' AS name, 't' AS id
                ORDER BY id";
        $rsp = $base->dbQuery($sqlp);

        $sqlr = "SELECT TRIM(room_prefix) AS ruang, TRIM(room_prefix) AS room_id FROM hotel_room WHERE is_aktif IS TRUE GROUP BY TRIM(room_prefix) ORDER BY TRIM(room_prefix)";
        $rsr = $base->dbQuery($sqlr);

        $this->_infors($base, $tpl);
        $tpl->assign(array(
            'VMOD'      => $mod,
            'VDISP'     => ($mod == 'inacbg_tarif' || $mod == 'inacbg_tarif_nh') ? 'style="display:none"' : '',
            'TITLE'     => $base->getLang('List Perkiraan Tagihan Pasien BPJS'),
            'PERIODE'   => $base->getLang('Tgl. Registrasi'),
            'VTGL1'     => $tgl1,
            'VTG1'      => $dp->dbtstamp2stringina(date('Y-m-d', strtotime($tgl1))),
            'VTGL2'     => $tgl2,
            'VTG2'      => $dp->dbtstamp2stringina(date('Y-m-d', strtotime($tgl2))),
            'RM'        => $base->getLang('No. RM'),
            'VRM'       => $norm,
            'NAMA'      => $base->getLang('Nama Pasien'),
            'VNAMA'     => $nama_pasien,
            'REG'       => $base->getLang('No. Registrasi'),
            'VREG'      => $noreg,
            'TYPE'      => $base->getLang('Tipe Registrasi'),
            'CBTYPE'    => $rst->getMenu2('is_inp', $is_inp, true, false, 0, 'class="textbox" id="is_inp"'),
						'CBDISC'    => $rsp->getMenu2('is_dis', $is_dis, true, false, 0, 'class="textbox" id="is_dis"'),
            'ROOM'      => $base->getLang('Ruangan'),
            'CBROOM'    => $rsr->getMenu2('room_id', $room_id, true, false, 0, 'class="textbox" id="room_id"'),
            'VIEW'      => $base->getLang('Cari'),
            'ADD'       => $base->getLang('Tambah'),
            'DOC'       => $base->getLang('Dokter'),
            'DEPT'      => $base->getLang('Bagian'),
            'DIAG'      => $base->getLang('Diagnosa'),
            'KODE_G'    => $base->getLang('Kode Grouping'),
            'DESC_G'    => $base->getLang('Deskripsi'),
            'CLASS'     => $base->getLang('Kelas - Ruang'),
            'TAGIHAN'   => $base->getLang('Tagihan'),
            'BILL'      => $base->getLang('Tarif RS'),
            'INACBG'    => $base->getLang('Tarif INA-CBG'),
            'EDIT'      => $base->getLang('Edit'),
            'SID'       => MYSID,
        ));

        $this->tpl = $tpl;
    } /*}}}*/

    function sub_list_perkiraan_tarif_add ($base) /*{{{*/
    {
        // if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

        $tpl = $base->_get_tpl('list_perkiraan_tarif_add.html');

        $userid = $_SESSION['userdata']->pid;
        $mbid = @intval($this->get_var('mbid'));
        $regpid = @intval($this->get_var('regpid'));
        $hcid = @intval($this->get_var('hcid'));
        $mgbid = @intval($this->get_var('mgbid'));
        $tarif = $this->get_var('tarif');
        $kode = $this->get_var('kode');
        $act = $this->get_var('act');

        if ($act)
        {
            $base->db->BeginTrans();

            $tagihan_sementara = floatval($base->dbGetOne("SELECT SUM(amount + potongan) FROM bill_patient_row WHERE regpid = ".$regpid));

            $record = array();
            $record['tagihan_sementara']        = $tagihan_sementara;
            $record['inacbg']                   = $tarif;
            $record['notes']                    = '';
            $record['regpid']                   = $regpid;
            $record['updated_billing_total']    = $tagihan_sementara;
            $record['mgbid']                    = $mgbid;
            $record['kode_grouping']            = $kode;
            $record['hcid']                     = $hcid;

            if ($mbid == 0)
            {
                $record['create_id'] = $record['modify_id'] = $userid;

                $sql = "SELECT * FROM monitoring_biaya WHERE 1 = 2";
                $rs = $base->dbQuery($sql);
                $newsql = $base->db->GetInsertSQL($rs, $record);
                $ok = $base->dbQuery($newsql);
            }
            else
            {
                $record['modify_id'] = $userid;
                $record['modify_time'] = 'NOW()';

                $sql = "SELECT * FROM monitoring_biaya WHERE mbid = ".$mbid;
                $rs = $base->dbQuery($sql);
                $newsql = $base->db->GetUpdateSQL($rs, $record);
                $ok = $base->dbQuery($newsql);
            }

            if ($base->db->debug)
            {
                $base->db->RollBackTrans();
                die('DEBUG SYSTEM');
            }

            if ($ok)
            {
                $base->db->CommitTrans();
                die('<script language="javascript">window.alert(\'Data Berhasil Diproses !!!\');window.close();window.opener.location.reload();</script>');
            }
            else
            {
                $base->db->RollBackTrans();
                die('<script language="javascript">window.alert(\'Data Gagal Diproses !!!\');window.history.back();</script>');
            }
        }

        $sql = "SELECT a.mbid, a.regpid, b.pid, (CASE WHEN b.pid = 0 THEN b.nama_bebas ELSE d.name_real END) AS nama_pasien, b.no_reg,
                    get_department_name(b.current_dept_nr) AS dept, a.hcid, a.mgbid, a.kode_grouping, c.deskripsi, a.inacbg
                FROM monitoring_biaya a
                INNER JOIN regpatient b ON b.regpid = a.regpid
                LEFT JOIN (
                    SELECT b.mgbid, a.hcid, a.tarif, b.kode_grouping, b.deskripsi
                    FROM mst_grouping_bpjs_d a, mst_grouping_bpjs b
                    WHERE b.mgbid = a.mgbid AND b.is_aktif IS TRUE
                ) c ON a.mgbid = c.mgbid AND a.hcid = c.hcid
                INNER JOIN person d ON d.pid = b.pid
                INNER JOIN hotel_class e ON e.hcid = a.hcid
                WHERE a.mbid = ".$mbid;
        $rs = $base->dbQuery($sql);

        if (!$rs->EOF)
        {
            $norm = $this->get_medical_record_id($rs->fields['pid']);
            $regpid = $rs->fields['regpid'];
            $nama_pasien = $rs->fields['nama_pasien'];
            $no_reg = $rs->fields['no_reg'];
            $dept = $rs->fields['dept'];
            $hcid = $rs->fields['hcid'];
            $mgbid = $rs->fields['mgbid'];
            $tarif = floatval($rs->fields['inacbg']);
            $kode = $rs->fields['kode_grouping'];
            $kodeall = $rs->fields['kode_grouping'].' '.$rs->fields['deskripsi'].' - Rp. '.$this->format_money($base, $rs->fields['inacbg']);
        }

        // $sqlc = "SELECT class_name, hcid FROM hotel_class WHERE hcid IN (4, 5, 6) ORDER BY hcid";
        $sqlc = "SELECT b.class_name, b.hcid
                FROM mst_grouping_bpjs_kelas a, hotel_class b
                WHERE b.hcid = a.hcid
                ORDER BY b.urutan";
        $rsc = $base->dbQuery($sqlc);
        $cbc = $rsc->GetMenu2('hcid', $hcid, true, false, 0, 'class="textbox" id="hcid" onchange="updateKode();"');

        $tpl->assign(array(
            'TITLE'     => $mbid == 0 ? $base->getLang('Tambah Data Perkiraan Tarif ina-CBG') : $base->getLang('Edit Data Perkiraan Tarif ina-CBG'),
            'VDISP'     => $mbid == 0 ? '' : 'style="display: none;"',
            'VMBID'     => $mbid,
            'RM'        => $base->getLang('No. RM'),
            'VRM'       => $norm,
            'VREGPID'   => $regpid,
            'CARI'      => $base->getLang('Cari Pasien'),
            'NAMA'      => $base->getLang('Nama Pasien'),
            'VNAMA'     => $nama_pasien,
            'REG'       => $base->getLang('No. Registrasi'),
            'VREG'      => $no_reg,
            'DEPT'      => $base->getLang('Department'),
            'VDEPT'     => $dept,
            'CLASS'     => $base->getLang('Kelas'),
            'CBCLASS'   => $cbc,
            'KODE'      => $base->getLang('Kode Grouping'),
            'VKODEALL'  => $kodeall,
            'VMGBID'    => $mgbid,
            'VTARIF'    => $tarif,
            'VKODE'     => $kode,
            'SAVE'      => $base->getLang('Simpan'),
            'CLOSE'     => $base->getLang('Tutup'),
            'RESET'     => $base->getLang('Reset'),
            'SID'       => MYSID,
        ));

        $this->tpl = $tpl;
    } /*}}}*/

    function sub_cari_pasien_aktif ($base) /*{{{*/
    {
        #if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

        $tpl = $base->_get_tpl('cari_pasien_aktif.html');

        $dp = New Dateparse;
        $tpl->defineDynamicBlock('row');
        $tgl1 = $this->get_var('tgl1', date('d-m-Y'));
        $tgl2 = $this->get_var('tgl2', date('d-m-Y'));
        $norm = $this->get_var('norm');
        $pid = @intval(str_replace('-', '', $norm));
        $nama_pasien = $this->get_var('nama');
        $noreg = $this->get_var('noreg');
        $is_inp = $this->get_var('is_inp');

        $sqlt = "SELECT 'Rawat Jalan' AS name, 'f' AS id UNION
                SELECT 'Rawat Inap' AS name, 't' AS id
                ORDER BY id";
        $rst = $base->dbQuery($sqlt);

        $addSQL = '';
        if ($norm)
            $addSQL .= " AND a.pid = ".$pid;

        if ($nama_pasien)
            $addSQL .= " AND LOWER(CASE WHEN a.pid = 0 THEN a.nama_bebas ELSE b.name_real END) LIKE LOWER('%$nama_pasien%')";

        if ($noreg)
            $addSQL .= " AND a.no_reg = '$noreg'";

        if ($is_inp)
            $addSQL .= " AND a.is_inpatient = '$is_inp'";

        $sql = "SELECT a.regpid, b.pid, (CASE WHEN a.pid = 0 THEN a.nama_bebas ELSE b.name_real END) AS nama_pasien, a.reg_date,
                    a.no_reg, a.doctor_id, a.is_inpatient, get_department_name(a.current_dept_nr) AS dept,
                    (CASE WHEN c.nama_kelas_jaminan = 'KELAS I'
                        THEN 4
                    WHEN c.nama_kelas_jaminan = 'KELAS II'
                        THEN 5
                    WHEN c.nama_kelas_jaminan = 'KELAS III'
                        THEN 6
                    ELSE
                        6 END) AS kelas_hak
                FROM regpatient a
                INNER JOIN person b ON (b.pid = a.pid)
                LEFT JOIN verifikasi_bpjs c ON (a.regpid = c.regpid)
                WHERE DATE(a.reg_date) BETWEEN '$tgl1' AND '$tgl2' AND a.is_discharged IS FALSE
                    AND a.is_inpatient = 't' AND a.regpid NOT IN (SELECT DISTINCT regpid FROM monitoring_biaya) $addSQL
                ORDER BY b.pid, DATE(a.reg_date) DESC";
        $rs = $base->dbQuery($sql);

        if ($rs->EOF)
            $tpl->assign('row', '<tr><td colspan="9" align="center">Data Tidak Ditemukan</td></tr>');

        $no = 1;
        while (!$rs->EOF)
        {
            $tpl->assignDynamic('row', array(
                'VNO'       => $no++,
                'VREGPID'   => $rs->fields['regpid'],
                'VHCID'     => $rs->fields['kelas_hak'],
                'VRML'      => $this->get_medical_record_id($rs->fields['pid']),
                'VNAMAL'    => $rs->fields['nama_pasien'],
                'VPERIODE'  => $dp->dbtstamp2stringina($rs->fields['reg_date']),
                'VREGL'     => $rs->fields['no_reg'],
                'VDOC'      => $this->_get_doctor_name($base, $rs->fields['doctor_id']),
                'VTYPE'     => ($rs->fields['is_inpatient'] == 't') ? $base->getLang('Rawat Inap') : $base->getLang('Rawat Jalan'),
                'VDEPT'     => $rs->fields['dept'],
            ));

            $tpl->parseConcatDynamic('row');
            $rs->MoveNext();
        }

        $tpl->assign(array(
            'TITLE'     => $base->getLang('Cari Pasien Aktif'),
            'PERIODE'   => $base->getLang('Tanggal Registrasi'),
            'VTGL1'     => $tgl1,
            'VTGL2'     => $tgl2,
            'RM'        => $base->getLang('No. RM'),
            'VRM'       => $norm,
            'NAMA'      => $base->getLang('Nama Pasien'),
            'VNAMA'     => $nama_pasien,
            'REG'       => $base->getLang('No. Registrasi'),
            'VREG'      => $noreg,
            'TYPE'      => $base->getLang('Type Registrasi'),
            'CBTYPE'    => $rst->getMenu2('is_inp', $is_inp, true, false, 0, 'class="textbox" id="is_inp"'),
            'VIEW'      => $base->getLang('Lihat'),
            'CLOSE'     => $base->getLang('Tutup'),
            'DOC'       => $base->getLang('Dokter'),
            'DEPT'      => $base->getLang('Department'),
            'PILIH'     => $base->getLang('Pilih'),
            'SID'       => MYSID,
        ));

        $this->tpl = $tpl;
    } /*}}}*/

    function sub_searchKode ($base) /*{{{*/
    {
        // if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

        $q = $this->get_var('q');

        $sql = "SELECT a.mgbid, a.kode_grouping || ' - ' || a.deskripsi AS description
                FROM mst_grouping_bpjs a
                WHERE a.is_aktif IS TRUE AND LOWER(a.kode_grouping || a.deskripsi) LIKE LOWER('%$q%')
                ORDER BY a.mgbid";
        $rs = $base->dbQuery($sql);

        while (!$rs->EOF)
        {
            echo $rs->fields['description'].'|'.$rs->fields['mgbid']."\n";

            $rs->moveNext();
        }

        die();
    } /*}}}*/

    function sub_getKode ($base) /*{{{*/
    {
        // if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

        $mgbid = @intval($this->get_var('mgbid'));
        $hcid = @intval($this->get_var('hcid'));

        $sql = "SELECT a.mgbid, a.kode_grouping, a.deskripsi, b.hcid, b.tarif
                FROM mst_grouping_bpjs a, mst_grouping_bpjs_d b
                WHERE a.mgbid = b.mgbid AND a.is_aktif IS TRUE AND a.mgbid = $mgbid AND b.hcid = $hcid";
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
}

?>
