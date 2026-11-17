<?php
/**
 * File yang berisi kelas module untuk menangani kasir.
 *
 * PHP versions 4 and 5
 *
 * Copyright (c) 2004-2005 PT. Terakorp Indonesia.
 * All rights reserved.
 *
 * @package Modules
 * @copyright Copyright (c) 2004-2005 PT. Terakorp Indonesia
 */ 

class view_bill extends kasir
{
    // {{{ Properties

    /**
     * An instance of TeraTemplate object.
     *
     * @var object
     * @access protected
     */
    var $tpl = null;

    /**
     * Module name.
     *
     * @var string
     * @access protected
     */
    var $modname = 'view_bill';

    /**
     * Error message.
     *
     * @var string
     * @access protected
     */
    var $errmsg = '';

    // {{{ Constructor

    /**
     * PHP4 compatible constructor.
     *
     * @param object $base An instance of Base object.
     * @param string $submenu Submenu.
     *
     * @access public
     */
    function view_bill(&$base, $submenu = '')
    {
        $this->__construct($base, $submenu);
    }

    /**
     * PHP5 compatible constructor.
     *
     * @param object $base An instance of Base object.
     * @param string $submenu Submenu.
     *
     * @access public
     */
    function __construct(&$base, $submenu = '')
    {
        if (!defined("BASE_LOADED")) die("kasir: base class not loaded");

        //run parent's constructor
        $this->modules();

        if (method_exists($this,"sub_$submenu"))
        {
            $func = "sub_$submenu";
            $this->$func($base);
        }
        else
        {
            htmldie("kasir: no submenu '$submenu' function");
        }

        return $this;
    }

    // }}}

    /**
     * Controller for command using $_GET['cmd'].
     *
     * @param object $base An instance of Base object.
     *
     * @access public
     */
    function sub_controller($base)/*{{{*/
    {
        $submenu = $this->get_var('cmd');
        if (method_exists($this,"sub_$submenu") &&
            (!eregi('controller',$submenu)))
        {
            $func = "sub_$submenu";
            $this->$func($base);
        } else {
            return $this->sub_view_bill($base);
        }
    }// }}}

  function sub_auth_edit_kelas (&$base)/*{{{*/
    {
      //gunakan module yg sudah ada utk check
      loadclass('modules.person.patient');
      $cl = new patient($base,'_dummy');
      $ret = $cl->sub_auth_edit_penjamin($base);
      if ($ret === false)
      {
        return;
      }

      $regpid = $this->get_var('regpid');
      $sql = "SELECT ifirm_id FROM regpatient WHERE regpid=".$regpid;
      $ifirm_id = $base->dbGetOne($sql);  
      $tpl = $base->_get_tpl('auth_edit_kelas.html');
      
      $tpl->assign('DISABLE', 'onLoad="frm.pass.focus();"');

      $tpl->assign(array(
        'REGPID'  => $regpid,
        'ALERTMSG'  => $alertmsg,
        'TITLE'   => 'PASSWORD',
        'PASSWD'  => 'Password',
        'ANDA_TIDAK_BISA_EDIT_PENJAMIN'   =>$base->getLang('Anda tidak bisa edit kelas'),
        'TAGIHAN_SUDAH_DIKONFIRMASI_OLEH_BAGIAN_KEUANGAN' =>$base->getLang('Tagihan sudah dikonfirmasi oleh bagian keuangan'),
        'SILAHKAN_HUBUNGI_BAGIAN_KEUANGAN'          =>$base->getLang('Silahkan hubungi bagian keuangan'),
      ));
      $this->tpl = $tpl;

    }/*}}}*/

  function sub_act_auth_edit_kelas($base)/*{{{*/
  {
    $regpid = $this->get_var('regpid');
    $pass = md5($this->get_var('pass')); // yang dientry
    
    $user_pass = $base->dbGetOne("SELECT login_pass FROM web_users WHERE login_id=".$_SESSION['userdata']->login_id);
    
    if($pass != $user_pass)
    {
      $admin_pass = $base->dbGetOne("SELECT login_pass FROM web_users WHERE login_id=1");
      if($pass != $admin_pass)
      {
//        return $this->sub_auth_edit_penjamin($base, '<center>'.$base->getLang('Please Enter current login password').'!</center><br>');
      }
    }
    $_SESSION['auth_ek'] = true;
    return $this->sub_edit_kelas($base);
  }/*}}}*/

    function sub_edit_kelas($base)/*{{{*/
    {
        #if($_SESSION['userdata']->pid==1) $base->db->debug = true;

        /* NANYAIN password setiap membuka halaman edit penjamin */
        if($_SESSION['auth_ek'] != true)
        {
          return $this->sub_auth_edit_kelas($base);
        }

				//gunakan module yg sudah ada utk check
				loadclass('modules.person.patient');
				$cl = new patient($base,'_dummy');
				$ret = $cl->sub_auth_edit_penjamin($base);
				if ($ret === false)
				{
					return;
				}
        
        $d = new DateParse;
        $is_rekap = $this->get_var('is_rekap','');
  $is_lunas = $this->get_var('is_lunas','');
        $isRekap = $is_rekap;//$this->get_var('isRekap', false);
        $merge_vo = $this->get_var('merge_vo','yes');
        $myhcid = $this->get_var('myhcid',''); 
        $is_excel = $this->get_var('is_excel');
        $prn       = $this->get_var('prn');
        $act       = $this->get_var('act');
        if($prn=='t')
        { $tpl = $base->_get_tpl('preview_bill_ratio_print.html');}
        else
        {$tpl = $base->_get_tpl('edit_kelas_bill.html');}
        $tpl->defineDynamicBlock(array('print','row','pay','search','search2','print_priv','print_priv2','print_priv3'));

           $tpl->Assign('print','');
           $tpl->Assign('print_priv','');
           //$tpl->Assign('print_priv2','');
           $tpl->Assign('print_priv3','');
        
        $regpid = @intval($this->get_var('regpid'));
        $fgid = $this->get_patient_fgid($base,$regpid);
        $bpid = $this->get_var('bpid', -1);
        
        //cek udah keluar belom
        // $rsch = $base->dbquery("SELECT is_discharged,pid,b.class_name,a.is_inpatient,b.hcid FROM regpatient a LEFT JOIN vhotel_bed b ON (a.current_bed_nr=b.hbid) WHERE a.regpid=".$regpid);
        $rsch = $base->dbquery("SELECT is_discharged,pid,b.class_name,a.is_inpatient, get_effective_hcid(0, a.regpid) AS hcid, is_prioritas FROM regpatient a LEFT JOIN vhotel_bed b ON (a.current_bed_nr=b.hbid) WHERE a.regpid=".$regpid);
        $is_discharged = $rsch->fields['is_discharged'];
        $is_prioritas = $rsch->fields['is_prioritas'];
        $pid = $rsch->fields['pid'];
        $currclass = $rsch->fields['class_name'];

        if ($rsch->fields['is_inpatient'] != 't' && $act != 'edit_prioritas')
        {
          die('Inpatient Only!');
        }
        if ($myhcid == '')
        {
          $myhcid = $rsch->fields['hcid'];
        }

            
        $sql = "SELECT
                  (SELECT d.nama FROM list_dokter d WHERE d.pid=a.doctor_id) as dokter,
                  a.regpid,a.reg_date,a.current_dept_nr,a.pid,a.ifirm_id,
                  c.name_real,c.name_marga,c.name_family,c.addr_str,c.addr_city,
                  c.addr_province, AGE(c.date_birth) AS age, a.is_inpatient,
                  c.contact_person
                  ,(SELECT SUM(e.amount) FROM bill_patient_payment e, bill_patient b WHERE e.bpid=b.bpid AND b.regpid=a.regpid) as jml_bayar
                  , a.bill_status
									, a.is_prioritas
                FROM regpatient a, person c
                WHERE
                  a.regpid='$regpid' AND a.pid=c.pid";
        #echo '<pre>'.$sql.'</pre>';
        $rs = $base->dbquery($sql);
        $var_ifirm_id = $rs->fields['ifirm_id'];
        $is_prioritas = $rs->fields['is_prioritas'];
    
        if ($rs->EOF)
        {
          $this->tpl = $base->getMessagePage($base->getLang('Data tidak ditemukan.'));
          return;
        }
    
        // Pasien rawat inap bukan?
        $is_inpatient = false;
        if ($rs->fields['is_inpatient'] == 't') {
            $is_inpatient = true;
        }
        
        $bill_status = $rs->fields['bill_status'];
        //echo $bill_status;
    
        //perusahaan atau umum ?
        if ($rs->fields['ifirm_id'] == '') $is_perusahaan = false;
        else $is_perusahaan = true;
    
        $company = $base->dbgetOne("SELECT DATA FROM configs WHERE confname='company_name'");
        $comaddr = $base->dbgetOne("SELECT DATA FROM configs WHERE confname='company_address'");
        $comphone = $base->dbgetOne("SELECT DATA FROM configs WHERE confname='company_phone'");
    
        $addr = $rs->fields['addr_str'] .' '. $rs->fields['addr_city'] .' '. $rs->fields['addr_province'];
        //$nama = $rs->fields['name_real'] .' '. $rs->fields['name_marga'];
        $nama = ($rs->fields['pid']!='0')?$rs->fields['name_real'] .' '. $rs->fields['name_marga']:$this->_get_patient_bebas_name($base,$regpid);
        $reg  = $this->get_admit_id($rs->fields['regpid']);
        $nmr  = $this->get_medical_record_id($rs->fields['pid']);
        $nkw  = $this->get_kwitansi_id($bpid);
        $belum = $base->getLang('B E L U M') . "&nbsp;&nbsp;&nbsp;&nbsp;";
        $subtot   = $this->format_money2($base,$rs->fields['total_amount']);
        $bayar    = $this->format_money2($base,$rs->fields['jml_bayar']);
        $totbayar = $subtot;
        
        $jml_bayar = $rs->fields['jml_bayar'];
        $jml_total = $rs->fields['total_amount'];
        $sisa = $jml_total - $jml_bayar;
    
        $regdate = $d->dbtstamp2string($rs->fields['reg_date']);
        $tgl = $d->dbtstamp2stringlong(date("Y-m-d H:i:s"), $br=" ");
    
        $umur = str_replace("years","Thn",str_replace("mons","Bln",str_replace("days","Hr",$rs->fields['age'])));
        $this->info_rs($base,$tpl);
        $this->_infors($base, $tpl);
        $tpl->Assign(array(
            'VMYTGL'      => $mytgl,
            'COMNAME'     => $company,
            'COMADDR'     => $comaddr,
            'COMPHONE'    => $comphone,
            'NKW'         => $nkw,
            'NAMA'        => $nama,
            'KELAS'        => $currclass,
            'NAMA_P'      => $rs->fields['paid_by'],
            'NOREG'       => $reg,
            'UMUR'        => $umur,
            'NOPID'       => $this->get_medical_record_id($rs->fields['pid']),
            'ADDR'        => $addr,
            'SISA'        => $this->format_money2($base,$sisa),
            'REGDATE'     => $regdate,
            'DOKTER'      => $rs->fields['dokter'],
            'OLEH'        => $_SESSION['userdata']->real_name,
            'TANGGAL'     => $tgl,
            'SUBTOT'      => $subtot,
            'TOTBAYAR'    => $totbayar,
            'BAYAR'       => $bayar,
            'BELUM'       => $belum,
            'VPENJAMIN'   => $this->get_firm_name($base,$rs->fields['ifirm_id']),
            'P_JAWAB'     => $rs->fields['contact_person'],
            'PERKIRAAN_TAGIHAN_SEMENTARA'=>$base->getLang('perkiraan tagihan sementara'),
            'Nama_Pasien'               =>$base->getLang('Nama Pasien'),
            'No.Rekam_Medis'            =>$base->getLang('No. Rekam Medis'),
            'No.Registrasi'             =>$base->getLang('No Registrasi'),
            'Umur'                      =>$base->getLang('Umur'),
            'Alamat'                    =>$base->getLang('Alamat'),
            'Tgl.Reg/Masuk'             =>$base->getLang('Tanggal Registrasi'),
            'Penanggungjawab'           =>$base->getLang('Penanggungjawab'),
            'Petugas'                   =>$base->getLang('Petugas'),
            'Penjamin'                  =>$base->getLang('Penjamin'),
            'JENIS_PELAYANAN'           =>$base->getLang('Jenis Pelayanan'),
            'HARGA'                     =>$base->getLang('Harga'),
            'BIAYA_ADMINISTRASI'        =>$base->getLang('BIAYA ADMINISTRASI'),
            'Rincian_ini_bukanlah_bukti_pembayaran_yang_sah,Status_Pasien_masih_status_rawat/belum_pulang'  =>$base->getLang('rincian ini bukanlah bukti pembayaran yang sah, status pasien masih status rawat/belum pulang'),
            'Apabila_ada_tagihan_yang_belum_tercantum,akan_ditagihkan_kemudian,antara_lain:Biaya_Rawat_jalan(poli/lab/radiologi/apotik)'    =>$base->getLang('apabila ada tagihan yang belum tercantum, akan ditagihkan kemudian, antara lain: Biaya rawat jalan (poli/lab/radiologi/apotik)'),
            'Rekap'                     =>$base->getLang('Rekap'),
            'Tutup'                     =>$base->getLang('Tutup'),
            'TOTAL_TAGIHAN'             =>$base->getLang('Total tagihan'),
            'UANG_MUKA'                 =>$base->getLang('Uang muka'),
            'SISA_TAGIHAN'              =>$base->getLang('Sisa tagihan'),
            'note'                      => $base->getLang('Harap meminta bill asli/kuitansi bila telah melakukan pembayaran'),
            'RS'                        => $base->dbGetOne("SELECT data FROM configs WHERE confname='company_name'"),
            'TOTAL_DISCOUNT'            => $base->getLang('Total Discount'),
            'listing'                   => ($prn == 't')? 'print' : 'listing',
            'list_style'                => ($prn == 't')? '':'style="font-size: 1.3em;"',
            'list_style2'               => ($prn == 't')? '':'style="font-size: .8em;"',
            'MYHCID'                    => $myhcid,
            'REGPID'                    => $regpid,
            'PID'                       => $pid,
            'hdchk'                     => ($this->get_var('hide')=='t')?'checked="checked"':'',
            'DSP'                       => ($this->get_var('hide')=='t')?'none':'',
            'DSPY'                      => ($this->get_var('hide')=='t')?'style="display:none"' :'',

            // Harga Asli di Hide
            'hdchka'                    => ($this->get_var('hide_ori') == 't') ? 'checked="checked"' : '',
            'DSPA'                      => ($this->get_var('hide_ori') == 't') ? 'none' : '',
            'DSPYA'                     => ($this->get_var('hide_ori') == 't') ? 'style="display:none"' : '',

            'ACTION'                    => '?mod=act_auth_edit_kelas&regpid='.$regpid.'&pid='.$pid.'&'.MYSID,
            'mod_excel'                 => '?mod=act_auth_edit_kelas&regpid='.$regpid.'&pid='.$pid.'&'.MYSID,
            'is_rekap'                 => $is_rekap,
      'is_lunas'                 => $is_lunas,
        ));
          
        
        $sqlp = "SELECT ifirm_id,is_inpatient,ins_pay_type,is_check_paket FROM regpatient WHERE regpid=$regpid";
        $rsr = $base->dbquery($sqlp);
        $myifirm_id = $rsr->fields['ifirm_id'];
        
        if($myifirm_id == '') $myifirm_id = 0;
          
        if($myhcid=='') // bukan selisih kelas
        {
            $sqltarifkelas1 = " 0 ";
            $sqltarifkelas2 = " 0 ";
            $sqltarifkelas3 = " 0 ";
            $sqltarifkelas4 = " 0 ";
            $addgroupby = ",a.hcid";
            $br_kelas   = "";
        }
        else // selisih kelas
        {
            $sqltarifkelas1 = "(CASE WHEN a.numcount > 0 OR (a.numcount < 0 AND a.bphid NOT IN (16,40))  THEN 
                                   get_bill_price_braw(a.bphid, a.bill_id, $myhcid, a.title, $myifirm_id, a.bphid_type, (SELECT i.ttid FROM person i WHERE i.pid=a.doctor_id), COALESCE(ee.fgid,1), a.input_date, a.regpid) 
                             ELSE
                                    get_bill_price_braw(a.bphid, (SELECT bill_id FROM bill_patient_row WHERE bprid = a.retur_bprid), $myhcid, a.title, $myifirm_id, a.bphid_type, (SELECT i.ttid FROM person i WHERE i.pid=a.doctor_id), COALESCE(ee.fgid,1), a.input_date, a.regpid) 
                             END) * a.numcount";
               
            $sqltarifkelas2 = " SUM(get_bill_price_braw(a.bphid, (SELECT bill_id FROM bill_patient_row WHERE bprid = a.retur_bprid), $myhcid, a.title, $myifirm_id, a.bphid_type, (SELECT i.ttid FROM person i WHERE i.pid=a.doctor_id), COALESCE(ee.fgid,1), a.input_date, a.regpid)  * a.numcount) ";
            $sqltarifkelas3 = " (get_bill_price_braw(a.bphid, (SELECT bill_id FROM bill_patient_row WHERE bprid = a.retur_bprid), $myhcid, a.title, $myifirm_id, a.bphid_type, (SELECT i.ttid FROM person i WHERE i.pid=a.doctor_id), COALESCE(ee.fgid,1), a.input_date, a.regpid)  * a.numcount) ";
            $sqltarifkelas4 = " (get_bill_price_braw(a.bphid, (SELECT bill_id FROM bill_patient_row WHERE bprid = a.retur_bprid), $myhcid, a.title, $myifirm_id, a.bphid_type, (SELECT i.ttid FROM person i WHERE i.pid=a.doctor_id), COALESCE(ee.fgid,1), a.input_date, a.regpid)  * 1) ";
            $sqltarifkelas5 = " (get_bill_price_braw(a.bphid, a.bill_id, $myhcid, a.title, $myifirm_id, a.bphid_type, (SELECT i.ttid FROM person i WHERE i.pid=a.doctor_id), COALESCE(ee.fgid,1), a.input_date, a.regpid)  * 1) ";            
            $addgroupby = " ,get_bill_price_braw(a.bphid, (SELECT bill_id FROM bill_patient_row WHERE bprid = a.retur_bprid), $myhcid, a.title, $myifirm_id, a.bphid_type, (SELECT i.ttid FROM person i WHERE i.pid=a.doctor_id), COALESCE(ee.fgid,1), a.input_date, a.regpid) ,a.hcid";
            $addgroupby5 = " ,a.bprid,get_bill_price_braw(a.bphid, a.bill_id, $myhcid, a.title, $myifirm_id, a.bphid_type, (SELECT i.ttid FROM person i WHERE i.pid=a.doctor_id), COALESCE(ee.fgid,1), a.input_date, a.regpid) ,a.hcid";            
            $br_kelas   = $base->dbGetOne("SELECT class_name FROM hotel_class WHERE hcid=".$myhcid);
        }

  if ($is_lunas == '1')
            $addSQLunas = " AND a.potongan <> 0";

        $sql_x = "SELECT * FROM (
                SELECT a.bprid,a.regpid,a.bpid,
                (CASE WHEN a.bphid=25 THEN 7 
                        WHEN  a.bphid=10 THEN 9 
                        WHEN  a.bphid=11 THEN 9
                        WHEN  a.bphid=12 THEN 9
                        ELSE a.bphid END) AS bphid
                
                ,a.bill_id,a.coaid
                ,a.amount
                ,a.numcount,a.discount,a.title
                ,a.description,a.doctor_id,a.is_billed,a.modify_id,a.modify_time,a.create_id,a.create_time
                ,a.input_date,a.gmtid,a.real_amount,a.ifirm_id,a.jkid,a.is_paid,a.bill_type,a.potongan,a.bphid_type,a.is_acc_done
                ,(CASE WHEN a.bphid=25 THEN (SELECT hdrname FROM bill_patient_header WHERE bphid=7) 
                        WHEN a.bphid=10 THEN (SELECT hdrname FROM bill_patient_header WHERE bphid=9)
                        WHEN a.bphid=11 THEN (SELECT hdrname FROM bill_patient_header WHERE bphid=9)
                        WHEN a.bphid=12 THEN (SELECT hdrname FROM bill_patient_header WHERE bphid=9)
                        ELSE b.hdrname END) AS hdrname
                
                ,b.no_urut, c.share_visite 
                ,(select f.is_malam from regpatient f where f.regpid=a.regpid) as is_malam
                , e.doctor_share, e.doctor_share_m, e.ptiid, a.paket_id, d.is_tub,
                a.is_confirmed, a.confirm_date 
                ,a.confirm_pid, a.skb_amount, a.is_paket,a.ppid,a.is_fix
                ,".$sqltarifkelas1."  AS tarifkelas ,a.from_regpid
                ,a.hcid
            FROM bill_patient_row a
        JOIN regpatient r ON (a.regpid=r.regpid)
        LEFT JOIN insurance_firm ee ON r.ifirm_id = ee.ifirm_id
        LEFT JOIN emp c ON (a.doctor_id=c.pid)
        LEFT JOIN patient_tindakan d ON (a.bill_id=d.ptid AND a.bphid=3)
        LEFT JOIN poly_tdk_list e ON (d.ptiid=e.ptiid)
        ,bill_patient_header b
            WHERE a.bphid=b.bphid AND (a.bpid IS NULL OR a.is_billed='f') AND (a.title <> 'asisten' OR a.title IS NULL) 
        AND a.regpid='$regpid'
        AND a.parent_bprid IS NULL
        $addSQLunas";
            
            //ini nambah buat merge tindakan operasi yg 2 row, dokter lim marah2 nih ke pa andi
            //yg di gabung hanya dokter op dan anasnya aja
            //Algonya : di query utamanya yg operasi di hilangkan terus di union dengan gabungannya
            $merge_vo = $this->get_var('merge_vo','yes');
            if($merge_vo=='yes'){
                $sql_x .= " AND a.bphid NOT IN (9,10,11,14) -- 9,10,11 adalah operasi dan 14 adalah VK
                UNION ALL 
                  ( SELECT MAX(a.bprid) AS bprid, a.regpid, a.bpid, 9 AS bphid, NULL as bill_id, a.coaid, 
                          SUM(a.amount) as amount, SUM(a.numcount) as numcount, SUM(a.discount) as discount, a.title,
                          /**
                          (CASE WHEN a.bphid = 10 THEN
                              (SELECT v.nama||' - '||x.tdkname FROM or_tindakan x 
                               INNER JOIN or_jenis v ON v.orjid = x.orjid
                               INNER JOIN or_order_tdk y ON y.otdkid = x.otdkid
                              WHERE y.ootid=a.base_id GROUP BY v.nama,x.tdkname)
                          WHEN a.bphid = 11 THEN    
                              (SELECT v.nama||' - '||x.tdkname||', Anastesy' FROM or_tindakan x 
                               INNER JOIN or_jenis v ON v.orjid = x.orjid
                               INNER JOIN or_order_tdk y ON y.otdkid = x.otdkid
                              WHERE y.ootid=a.base_id GROUP BY v.nama,x.tdkname)
                          WHEN a.bphid = 9 THEN     
                              'Room OT'
                           END) as description, 
                           ***/
                          MAX(a.description) AS description,
                          NULL as doctor_id, a.is_billed, a.modify_id, a.modify_time, a.create_id, a.create_time,
                          
                          a.input_date, a.gmtid, SUM(a.real_amount) as real_amount, a.ifirm_id,
                          a.jkid, a.is_paid, a.bill_type, SUM(a.potongan) as potongan, a.bphid_type ,NULL as is_acc_done
                          ,(CASE WHEN a.bphid=25 THEN (SELECT hdrname FROM bill_patient_header WHERE bphid=7) 
                            WHEN a.bphid=10 THEN (SELECT hdrname FROM bill_patient_header WHERE bphid=9) 
                            ELSE b.hdrname END) AS hdrname
                        ,b.no_urut, SUM(c.share_visite) as  share_visite
                        ,(select f.is_malam from regpatient f where f.regpid=a.regpid) as is_malam
                        , SUM(e.doctor_share) as doctor_share, SUM(e.doctor_share_m) as doctor_share_m, 
                        NULL as ptiid, NULL as paket_id, NULL as is_tub,
                        NULL as is_confirmed, NULL as confirm_date 
                        ,NULL as confirm_pid, SUM(a.skb_amount) as skb_amount, NULL as is_paket,NULL as ppid,NULL as is_fix
                        ,SUM(get_bill_price_braw(a.bphid, a.bill_id, $myhcid, a.title, $myifirm_id, a.bphid_type, (SELECT i.ttid FROM person i WHERE i.pid=a.doctor_id), COALESCE(ee.fgid,1), a.input_date, a.regpid)  * a.numcount)  AS tarifkelas
                        ,null as from_regpid
                ,a.hcid
                    FROM bill_patient_row a
                    JOIN regpatient r ON (a.regpid=r.regpid)
          LEFT JOIN insurance_firm ee ON r.ifirm_id = ee.ifirm_id
                    LEFT JOIN emp c ON (a.doctor_id=c.pid)
                    LEFT JOIN patient_tindakan d ON (a.bill_id=d.ptid AND a.bphid=3)
                    LEFT JOIN poly_tdk_list e ON (d.ptiid=e.ptiid)
                    ,bill_patient_header b
                    WHERE a.bphid=b.bphid AND (a.bpid IS NULL OR a.is_billed='f') AND (a.title <> 'asisten' OR a.title IS NULL) 
                    AND a.regpid='$regpid'
                    AND a.parent_bprid IS NULL
                    AND a.bphid IN (9,10,11) 
      $addSQLunas
                    GROUP BY a.regpid, a.bpid, a.coaid, a.title, a.bphid, a.base_id,
                     a.is_billed, a.modify_id, a.modify_time, a.create_id, a.create_time,
                     a.input_date, a.gmtid, a.ifirm_id,a.jkid, a.is_paid, a.bill_type, a.bphid_type,
                     b.no_urut,b.hdrname 
                     ".$addgroupby."
                    )";
            }
    
    
        $sql_x .= " UNION ALL
            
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
                , a.skb_amount, a.is_paket,a.ppid,a.is_fix
                ,".$sqltarifkelas3."  AS tarifkelas,null as from_regpid
                ,a.hcid
            FROM bill_patient_row a
                JOIN regpatient r ON (a.regpid=r.regpid)
        LEFT JOIN insurance_firm ee ON r.ifirm_id = ee.ifirm_id
                LEFT JOIN emp c ON (a.doctor_id=c.pid)
                ,bill_patient_header b 
                WHERE a.bphid=b.bphid AND (a.bpid IS NULL OR a.is_billed='f') 
                AND a.regpid='$regpid' AND title='asisten' 
    $addSQLunas
                AND a.parent_bprid IS NULL
                --AND date(a.create_time) BETWEEN '".$create['start']."' AND '".$create['end']."'
            GROUP BY title,a.bphid,a.numcount,a.regpid,b.hdrname,b.no_urut, c.share_visite , a.skb_amount, a.is_paket,a.ppid, a.create_time, a.is_fix
            ".$addgroupby."
            ";

        $sql_x .= " UNION ALL
                SELECT  a.bprid as bprid, $regpid as regpid,NULL as bpid,b.bphid,NULL as bill_id,NULL as coaid,sum(amount) as amount,
                    1 AS numcount,sum(discount) as discount,NULL as title,a.description AS description,
                    NULL as doctor_id,'f' as is_billed,NULL as modify_id,NULL as modify_time,NULL as create_id,NULL as create_time,input_date as input_date,
                    NULL as gmtid,sum(real_amount) as real_amount,NULL as ifirm_id,NULL as jkid,NULL as is_paid,bill_type,
                    sum(potongan) as potongan,NULL as bphid_type,a.is_acc_done,'In Neonatal Room Charge' as hdrname,b.no_urut,NULL as share_visite
                    ,'f' as is_malam, NULL as doctor_share,NULL as doctor_share_m, NULL as ptiid, a.paket_id, NULL as is_tub, a.is_confirmed, a.confirm_date,
                    a.confirm_pid, sum(skb_amount) as skb_amount,a.is_paket,a.ppid,a.is_fix
                    --SUM(cost_dr) as cost_dr, SUM(sales_rs) as sales_rs 
                    ,".$sqltarifkelas5."  AS tarifkelas,null as from_regpid
                ,a.hcid
                FROM  bill_patient_row a
                    JOIN regpatient r ON (a.regpid=r.regpid)
          LEFT JOIN insurance_firm ee ON r.ifirm_id = ee.ifirm_id
                    ,bill_patient_header b
                WHERE   a.regpid=$regpid and b.bphid='14' AND a.bphid = b.bphid $addSQLunas
                GROUP BY b.bphid, b.no_urut,a.description,a.input_date,bill_type,a.is_acc_done, a.is_paket, a.is_confirmed, a.confirm_date, 
                    a.confirm_pid,a.ppid,a.is_fix,a.paket_id
                    {$addgroupby5}
                    ";
                            
        $sql_x .= ") a WHERE a.bphid NOT IN (39) AND lower(a.description) not like '%biaya administrasi rawat inap%' {$sql_add}  ORDER BY a.no_urut,a.bphid,a.hdrname,a.input_date";
        
        //qry untuk pasien yang sudah discharge
        $sql_dis = "
            SELECT
                a.bprid,a.regpid,a.bpid,(CASE WHEN a.bphid=25 THEN 7 
                                        WHEN  a.bphid=10 THEN 9 
                                        WHEN  a.bphid=11 THEN 9
                                        WHEN  a.bphid=12 THEN 9 
                                        ELSE a.bphid END) AS bphid
                , a.bill_id,a.coaid,(a.amount + a.potongan) as amount, a.numcount, a.discount,a.title
                , a.description,a.doctor_id,a.is_billed,a.modify_id,a.modify_time,a.create_id,a.create_time
                , a.input_date,a.gmtid,a.real_amount,a.ifirm_id,a.jkid,a.is_paid,a.bill_type,a.potongan,a.bphid_type,a.is_acc_done
                , b.hdrname, b.no_urut, c.share_visite
                , (select f.is_malam from regpatient f where f.regpid=a.regpid) as is_malam
                , e.doctor_share, e.doctor_share_m, e.ptiid, a.paket_id, d.is_tub,a.is_confirmed, a.confirm_date
                , a.confirm_pid, a.skb_amount, a.is_paket,a.ppid,a.is_fix ,a.from_regpid
                ,".$sqltarifkelas1."  AS tarifkelas       
                ,a.hcid
            FROM    bill_patient_row a
                    JOIN regpatient r ON (a.regpid=r.regpid)
          LEFT JOIN insurance_firm ee ON r.ifirm_id = ee.ifirm_id
                    LEFT JOIN emp c ON (a.doctor_id=c.pid)
                    LEFT JOIN patient_tindakan d ON (a.bill_id=d.ptid AND a.bphid=3)
                    LEFT JOIN poly_tdk_list e ON (d.ptiid=e.ptiid)
                , bill_patient_header b
            WHERE   a.regpid=".$regpid."
                    AND a.bphid=b.bphid
                    AND coalesce(a.is_paket,'f')<>'t'
                    AND (a.amount+a.potongan) <> 0 
      $addSQLunas
                    AND a.bphid <> 24 -- tarif administrasi gak bisa di bandingkan                   
            ORDER BY b.no_urut, bphid,a.input_date
        ";
        
        if($is_discharged=='t'){
            $sql = "SELECT * FROM ({$sql_dis})x ";
        }else{
            $sql = "SELECT * FROM ({$sql_x})x ";    
        }

        $sql = "SELECT aa.*,bb.class_name FROM ($sql) aa LEFT JOIN hotel_class bb ON (aa.hcid=bb.hcid)";

        $sql = "SELECT a.* FROM ($sql) a, bill_patient_row b WHERE a.bprid=b.bprid AND COALESCE(b.from_regpid,-1)=-1";
            
        
        //echo "<pre>$sql</pre>";
        $rs = $base->dbquery($sql);
        //echo "<pre>";print_r($rs->fields);echo "</pre>";
        $sql_parmed = "SELECT DISTINCT 't'::text AS bersalin FROM (".$sql.")x WHERE x.bphid=14";#echo $sql_parmed;
        $is_bersalin = $base->dbGetOne($sql_parmed);
    
        $headerRekapException = $this->_billHeaderRekapException;
        $headerRekapException[] = 16;
        $headerListed = array();
        $visiteListed = array();
        $paramedisListed = false;
        $tothrg = 0;
        $tothrg_br = 0;
        $osub = "";
        $i = 0;
        if ($isRekap){ $rekap_hide = 'none'; }else{ $rekap_hide = ''; }
        
        $periode_date = $this->_get_tanggal_periode_tarif($base,$regpid,'now()');


      //  if($_SESSION['userdata']->pid==1) echo "<pre>".$sql."</pre>";

        while (!$rs->EOF)
        {
          //hemodialisa
          if (($rs->fields['bphid']==42 || $rs->fields['bphid']==48 ||$rs->fields['bphid']==9 ||$rs->fields['bphid']==10 ||$rs->fields['bphid']==11 || $rs->fields['bphid']==12) && (intval($rs->fields['amount'])==0))
          {
            $rs->fields['amount'] = $rs->fields['real_amount'];
            if ($rs->fields['amount'] == 0) $rs->fields['amount'] = $rs->fields['potongan'] + $rs->fields['discount'];
          }
            // agar OT satu group
            if($rs->fields['bphid']=='9' || $rs->fields['bphid']=='10' || $rs->fields['bphid']=='11' || $rs->fields['bphid']=='12') $rs->fields['hdrname'] = 'Biaya OT';
            
            $tgl_input =  $d->dbtstamp2stringlong($rs->fields['input_date']);
            
            //if($rs->fields['ifirm_id'] > 0) { # asuransi
                    //$rs->fields['amount'] = $rs->fields['amount'] + $rs->fields['potongan']; //di qry si amount itu (a.amount + a.potongan) as amount, so jangan di tambahkan lg sama potongan
                    //$rs->fields['amount'] = 0;
            //}
            
            //kalo tarif kelas yang di bandingkan tidak ada, maka default ke tarifkelas nya ke amount
            if($myhcid !='' && floatval($rs->fields['amount']) > 0 && floatval($rs->fields['tarifkelas']) == 0)
                $rs->fields['tarifkelas'] = $rs->fields['amount'];
            
        /*if($rs->fields['bphid']==7){
        echo "<br>".$rs->fields['description']." ". $rs->fields['amount']." :: ".$rs->fields['tarifkelas'] ;
        }*/

          $ket_new = ($rs->fields['from_regpid'] != 0 || $rs->fields['from_regpid'] != null || $rs->fields['from_regpid'] != '') ? " <i style='color:#f00;'>( ".$base->dbgetone("SELECT name_formal FROM department where did = (SELECT current_dept_nr from regpatient where regpid = '".$rs->fields['from_regpid']."')")." ) </i> " : '';



            if ($osub != $rs->fields['bphid'])
            {
                $bsub = '';
                if ($i > 0)
                {
                    $bsubtotal = ($is_excel == 1)? trim($bsubtotal) :  $this->format_money2($base,$bsubtotal);
                    $bsubtotal_br = ($is_excel == 1)? trim($bsubtotal_br) :  $this->format_money2($base,$bsubtotal_br);
                    if ($isRekap){
                        $bsub = "<tr>
                            <td colspan=\"5\"><b>".$headname."</b></td>
                            <td align=\"right\">Rp.</td>
                            <td align=right style=\"display:{DSPA}\"><i><b>".$bsubtotal."</b></i></td>
                            <td align=right style=\"display:{DSP}\"><i><b>".$bsubtotal_br."</b></i></td>
														<td></td>
                         </tr>";
                    }else{
                      $bsub = "<tr>
                                <td colspan=\"5\" align=right><b><i>SUBTOTAL </i></b></td>
                                <td align=\"right\">Rp.</td>
                                <td align=right nowrap style=\"display:{DSPA}\"><i><b>". $bsubtotal."</b></i></td>
                                <td align=right nowrap style=\"display:{DSP}\"><i><b>". $bsubtotal_br."</b></i></td>
																<td></td>
                            </tr>"; 
                    }
                    $bsubtotal = 0;
                    $bsubtotal_br = 0;
                }
            
                if (!$isRekap){
                    $bsub .= "<tr>
                                <td   colspan=\"5\"><b><u>{$rs->fields['hdrname']}</u></b></td><td align=\"right\" colspan=\"4\">&nbsp;&nbsp;</td>
                            </tr>";
                }
                $osub = $rs->fields['bphid'];
            }
            else
            {
                $bsub = '';
            }
      
            $i++;
            $numcount = @intval($rs->fields['numcount']);
            if ($numcount > 1 || $numcount < -1)
            {
                //kalo operasi ga perlu lah di numconan aneh
                if($rs->fields['bphid']=='9')
                    $addtitle = "";
                else
                $addtitle = " ($numcount)";
            }
            else
            {
                $addtitle = "";
            }
      
            if ($isRekap && in_array($rs->fields['bphid'], $headerRekapException)) {
                // Do nothing
                if (!in_array($rs->fields['bphid'], $headerListed)) {
                    $tpl->assignDynamic('row',array(
                        'BSUBTITLE' => $bsub,
                        'BTGL'      => $tgl_input,
                        'rekap_hide' => $rekap_hide,
                        'BNUM'      => $i,
                        'BTITLE'    => $this->_billHeaderRekapTitle[$rs->fields['bphid']],
                        'BAMOUNT'   => '',
                        'BAMOUNT_BR'=> '',
                    ));
                    $tpl->parseConcatDynamic('row');
                    $headerListed[] = $rs->fields['bphid'];
                } else {
                    $i--;
                }
            } 
            else 
            {
                if ($isRekap) 
                {
                    #echo 'is_rekap<br>';
                    if ($rs->fields['bphid'] == 8) {
                        if (in_array($rs->fields['doctor_id'], $visiteListed)) {
                            $i--;
                            $rs->moveNext();
                            continue;
                        }
                        $visiteListed[] = $rs->fields['doctor_id'];
                        $visiteQuery = 'SELECT COUNT(1) AS quantity, SUM(discount + amount) as total FROM bill_patient_row WHERE regpid = ' . $regpid . ' AND doctor_id = ' . $rs->fields['doctor_id'] . ' AND bphid = 8';
                        list($unit, $amount) = $base->db->getRow($visiteQuery);
                                $rs->fields['amount'] = $amount;
                    } else if ($rs->fields['bphid'] == 7 && preg_match("/Paramedis/i",$rs->fields['description'])>0 ) {
                        if ($paramedisListed) {
                            $rs->moveNext();
                            continue;
                        }
                        $rs->fields['amount'] = $base->dbGetOne("SELECT SUM(discount + amount) as total FROM bill_patient_row WHERE regpid = $regpid AND bphid = 7 AND description LIKE '%Paramedis%'");
                        $rs->fields['description'] = 'Jasa Paramedis';
                        $paramedisListed = true;
                    }

                    /**
                    //bphid yg ga bs edit ..
                    //if (($rs->fields['bphid'] == 7) || ($rs->fields['is_paket'] == 't'))
                    if (($rs->fields['bphid'] == 8) || ($rs->fields['bphid'] == 2) || ($rs->fields['bphid'] == 4) || ($rs->fields['phid'] == 3) || ($rs->fields['bphid'] == 5) || (($rs->fields['bphid'] == 10)))
                    {

                      $input = "<input type=\"checkbox\" class=\"mycb\" value=\"{$myhcid}\" bprid=\"{$rs->fields['bprid']}\" id=\"my_id[{$rs->fields['bprid']}]\" name=\"my_bprid[{$rs->fields['bprid']}]\" onChange=\"return updateColor(this);\"><input type=\"hidden\" name=\"tarif[{$rs->fields['bprid']}]\" value=\"".trim($rs->fields['tarifkelas'])."\">";
                    }
                    else  $input = '';
                    **/
                    $input = '';

                    $tpl->assignDynamic('row',array(
                        'rekap_hide' => $rekap_hide,
                        'BTGL'      => $tgl_input,
                        'BSUBTITLE' => $bsub,
                        'BNUM'      => $i,
                        'BTITLE'    => $rs->fields['description'] .' ' . $addtitle,
                        'BAMOUNT'   => ($is_excel == 1)? trim($rs->fields['amount']) : $this->format_money2($base,$rs->fields['amount']),
                        'BAMOUNT_BR'=> ($is_excel == 1)? trim($rs->fields['tarifkelas']) : $this->format_money2($base,$rs->fields['tarifkelas']),
                        'KELAS_OLD' => $rs->fields['class_name'],
                        'KELAS_NEW' => $br_kelas,// "<div id=\"bpr_class[{$rs->fields['bprid']}]\">{$rs->fields['class_name']}</div>",
                        'INPUT' => $input,
                        'BPRID'      => $rs->fields['bprid'],
                    ));
                    $tpl->parseConcatDynamic('row');
                } 
                else 
                {                       
                   if($rs->fields['discount'] > 0)
                    {
                        $addtitle .= ' [Disc. '.$this->format_money2($base,$rs->fields['discount']).']';
                    }

                    //bphid yg ga bs edit ..
                    //if (($rs->fields['bphid'] == 7) || ($rs->fields['is_paket'] == 't'))
                    if (($rs->fields['bphid'] == 14) || ($rs->fields['bphid'] == 16) || ($rs->fields['bphid'] == 40) || ($rs->fields['bphid'] == 42) || ($rs->fields['bphid'] == 48) || ($rs->fields['bphid'] == 8) || ($rs->fields['bphid'] == 2) || ($rs->fields['bphid'] == 4) || ($rs->fields['bphid'] == 3) || ($rs->fields['bphid'] == 5) || (($rs->fields['bphid'] == 9) && ($rs->fields['title'] == 'kepala') && ($arr_cek_or[$rs->fields['bphid']][$rs->fields['input_date']] == '') ) && ($rs->fields['is_paket'] != 't'))
                    {
											$checked = ($act == 'edit_prioritas') ? 'checked' : '';
                      $arr_cek_or[$rs->fields['bphid']][$rs->fields['input_date']] = 'udah';
                      $input = "<input type=\"checkbox\" class=\"mycb\" value=\"{$myhcid}\" bprid=\"{$rs->fields['bprid']}\" id=\"my_id[{$rs->fields['bprid']}]\" name=\"my_bprid[{$rs->fields['bprid']}]\" onChange=\"return updateColor(this);\" {$checked}><input type=\"hidden\" name=\"tarif[{$rs->fields['bprid']}]\" value=\"".trim($rs->fields['tarifkelas'])."\">";
                    }
                    else  $input = '';


                    
                    $tpl->assignDynamic('row',array(
                        'rekap_hide' => $rekap_hide,
                        'BTGL'      => $tgl_input,
                        'BSUBTITLE' => $bsub,
                        'BNUM'      => $i,
                        'BTITLE'    => $rs->fields['description'].' '.$ket_new.' ' . $addtitle,
                        'BAMOUNT'   => ($is_excel == 1)? trim($rs->fields['amount']) : $this->format_money2($base,$rs->fields['amount']),
                        'BAMOUNT_BR'=> ($is_excel == 1)? trim($rs->fields['tarifkelas']) : $this->format_money2($base,$rs->fields['tarifkelas']),
                        'KELAS_OLD' => $rs->fields['class_name'],
                        'KELAS_NEW' => $br_kelas,
                        //'INPUT' => "<input type=\"checkbox\" value=\"\" id=\"val_hcid[{$rs->fields['bprid']}]\">",
                        'INPUT' => $input,
                        'BPRID'      => $rs->fields['bprid'],
                    ));
                    $tpl->parseConcatDynamic('row');
                }
            }
            #if($_SESSION['userdata']->pid==1) echo 'amount : ' . ($rs->fields['description'] .' ' . $addtitle) . ' :: ' . trim($rs->fields['amount']);
      
            $tothrg += @floatval($rs->fields['amount']);
            $tothrg_br += @floatval($rs->fields['tarifkelas']);
      
            // echo $tothrg.'<br>';
      
            $bsubtotal += @floatval($rs->fields['amount']);
            $bsubtotal_br += @floatval($rs->fields['tarifkelas']);
            $headname = $rs->fields['hdrname'];
            $rs->moveNext();
        }//end while

        if ($i > 0)
        {
             $bsubtotal = ($is_excel == 1)? trim($bsubtotal) :  $this->format_money2($base,$bsubtotal);
             $bsubtotal_br = ($is_excel == 1)? trim($bsubtotal_br) :  $this->format_money2($base,$bsubtotal_br);
             if ($isRekap){
                $bsubd = "<tr>
                    <td colspan=\"5\"><b>".$headname."</b></td>
                    <td align=\"right\">Rp.</td>
                    <td align=right style=\"display:{DSPA}\"><i><b>".$bsubtotal."</b></i></td>
                    <td align=right style=\"display:{DSP}\"><i><b>".$bsubtotal_br."</b></i></td>
										<td></td>
                 </tr>";
             }else{
                $bsubd = "<tr>
                    <td colspan=\"5\" align=right><b><i>SUBTOTAL </i></b></td>
                    <td align=\"right\">Rp.</td>
                    <td align=right style=\"display:{DSPA}\"><i><b>". $bsubtotal."</b></i></td>
                    <td align=right style=\"display:{DSP}\"><i><b>". $bsubtotal_br."</b></i></td>
										<td></td>
                </tr>";
             }
        }



        $osub = 'AAA';
        $bsub = 'BBB';
        
        if($fgid == '' || $fgid < 1)
            $fgid = 1;
   {
            if ($isRekap) {
                $tpl->assignDynamic('row',array(
                    'BSUBTITLE'     => $bsubd,
                ));
                                
                $tpl->parseConcatDynamic('row');
            } else {
                $tpl->assignDynamic('row',array(
                    'BSUBTITLE'     => $bsubd,
                    'rekap_hide'    => 'none',
                ));
                    $tpl->parseConcatDynamic('row');
            }
        }
        
        $subtotal = $tothrg;
        $subtotal_br =  $tothrg_br;
        
			//untuk biaya administrasi dan materai data tidak bisa di ambil ke DB, tetep hitung manual
			// Biaya administrasi untuk pasien rawat inap.
			$tpl->defineDynamicBlock('row_rinapAdministrasi');
			if ($is_inpatient) 
			{
        $type = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='perhitungan_biaya_adm'");
				/* BIAYA ADMIN RANAP MENGACU KE PENJAMIN KE DUA 2024-12-18 */
        // $fgid_pas = $this->get_patient_fgid($base,$regpid);
				$sql_admin = "SELECT COALESCE(b.fgid,1)
					FROM regpatient a
					LEFT JOIN regpatient_insurance c ON a.regpid = c.regpid
					LEFT JOIN insurance_firm b ON COALESCE(c.ifirm_id, a.ifirm_id) = b.ifirm_id
					WHERE a.regpid='".$regpid."'";
				/* BIAYA ADMIN RANAP MENGACU KE PENJAMIN KE DUA 2024-12-18 */
				$fgid_admin = $base->dbGetOne($sql_admin);
        switch($type)
        {
          case 'Persentasi' :           
            $total_amount_non_service = $tot_amount - $tot_svc;

                        // cek penjamin
                        $ifirm_id = $var_ifirm_id;
                        if($ifirm_id!='')
                            $cek_ifirm_id = $base->dbgetone("SELECT ifirm_id 
                                                            FROM adm_firm_group_inap 
                                                            WHERE fgid={$fgid_admin} AND 
                                                                    ifirm_id = ".$ifirm_id." AND
                                                                    periode_start <= '".$periode_date."' AND is_active ='t' AND 
                                                                    persentasi > 0 
                                                            ORDER BY periode_start DESC 
                                                            LIMIT 1");
                        else
                            $cek_ifirm_id = '';

                        // jika tidak ada ikut ke "ALL" (ifirm_id = NULL)
                        if($cek_ifirm_id=='')
                            $sql_ifirm = " ifirm_id IS NULL AND ";
                        else
                            $sql_ifirm = " ifirm_id = ".$ifirm_id." AND ";

            $b_administrasi = $base->dbGetOne("SELECT 
                              CASE WHEN is_min='t' AND persentasi*{$tothrg}/100 < harga_min THEN harga_min
                                WHEN is_max='t' AND persentasi*{$tothrg}/100 > harga_max THEN harga_max
                                ELSE persentasi*{$subtotal}/100 END
                              FROM adm_firm_group_inap 
                              WHERE fgid={$fgid_admin} AND 
                                                                                    ".$sql_ifirm."
                                  periode_start <= '".$periode_date."' AND is_active ='t' AND 
                                  persentasi > 0 
                              ORDER BY periode_start DESC 
                              LIMIT 1");    
            if($myhcid!=''){
              $b_administrasi_br = $base->dbGetOne("SELECT 
                                CASE WHEN is_min='t' AND persentasi*{$tothrg_br}/100 < harga_min THEN harga_min
                                  WHEN is_max='t' AND persentasi*{$tothrg_br}/100 > harga_max THEN harga_max
                                  ELSE persentasi*{$subtotal_br}/100 END
                                FROM adm_firm_group_inap 
                                WHERE fgid={$fgid_admin} AND 
                                                                                      ".$sql_ifirm."
                                    periode_start <= '".$periode_date."' AND is_active ='t' AND 
                                    persentasi > 0 
                                ORDER BY periode_start DESC 
                                LIMIT 1");  
              $b_administrasi_br = $b_administrasi; 
            }else{
              $b_administrasi_br = 0;
            } 
            break;
          case 'Perkelas' :
          
            $hcid_pas = $this->get_patient_hcid($base,$regpid);
              $effective_hcid = $base->dbgetone("SELECT get_effective_hcid(".$hcid_pas.", ".$regpid.")");
            
            $b_administrasi = $base->dbGetOne("SELECT tarif_adm 
                                FROM adm_inap_tarif 
                                WHERE fgid={$fgid_admin} AND hcid={$effective_hcid} AND 
                                  periode_start <= '".$periode_date."' AND is_active ='t' AND tarif_adm > 0 
                                ORDER BY periode_start DESC 
                                LIMIT 1");
            if($myhcid!=''){    
              $b_administrasi_br = $base->dbGetOne("SELECT tarif_adm 
                                  FROM adm_inap_tarif 
                                  WHERE fgid={$fgid_admin} AND hcid={$myhcid} AND 
                                    periode_start <= '".$periode_date."' AND is_active ='t' AND tarif_adm > 0 
                                  ORDER BY periode_start DESC 
                                LIMIT 1");
            }else{
              $b_administrasi_br = 0;
            } 
            break;
          default: 
            $b_administrasi = 0;
            break;
        }
        
        if($this->get_var('hide')=='t')
        {
           $b_administrasi_br="";
        }
        else
        {
          $b_administrasi_br =($is_excel == 1)? trim($b_administrasi_br) : $this->format_money2($base,$b_administrasi_br);
        }
        
				$tpl->assignDynamic('row_rinapAdministrasi', array(
					'RINAPADMIN'            => ($is_excel == 1)? trim($b_administrasi) : $this->format_money2($base,$b_administrasi),
					'RINAPADMIN_BR'         => $b_administrasi_br,
					'BIAYA_ADMINISTRASI'    => $base->getLang('BIAYA ADMINISTRASI'),
					'DSP'                   => ($this->get_var('hide')=='t')?'none':'',
					'DSPA'                  => ($this->get_var('hide_ori') == 't') ? 'none' : '',
				));
				$tpl->parseConcatDynamic('row_rinapAdministrasi');
				$tothrg += $b_administrasi;
				$tothrg_br += $b_administrasi_br;

			} else {
				$tpl->assign('row_rinapAdministrasi', '');
			}
    
            if ($i == 0)
            {
              $tpl->Assign('row','');
            }
    
            // cek menggunakan materai atau tidak
            $cek_m = $base->dbgetone("SELECT data FROM configs_rs WHERE confname ='menggunakan_biaya_materai'");    
            if($cek_m == 't')
            {
        $sql = "SELECT biaya 
            FROM materai 
            WHERE coalesce(biaya_min,0) <= ".$tothrg." AND coalesce(biaya_max,0) > ".$tothrg." AND 
                periode_start <= '".$periode_date."' AND is_active ='t'
            ORDER BY periode_start DESC
            LIMIT 1";
        $materai = $base->dbgetone($sql);
                            
        if($myhcid!='')
        {
          $sql = "SELECT biaya 
              FROM materai 
              WHERE coalesce(biaya_min,0) <= ".$tothrg_br." AND coalesce(biaya_max,0) > ".$tothrg_br." AND 
                  periode_start <= '".$periode_date."' AND is_active ='t'
              ORDER BY periode_start DESC
              LIMIT 1";
          $materai_br = $base->dbgetone($sql);
        }
        else
          $materai_br = 0;
        
                $tothrg += $materai;
                $tothrg_br += $materai_br;
                
                $tpl->assign(array(
                    'RINAPMATERAI'          => ($is_excel == 1)? trim($materai) : $this->format_money2($base,$materai),
                    'RINAPMATERAI_BR'       => ($is_excel == 1)? trim($materai_br) : $this->format_money2($base,$materai_br),
                    'BIAYA_MATERAI'         => $base->getLang('BIAYA MATERAI'),
                ));
            }
            else
            {
                $tpl->defineDynamicBlock('row_materai');
                $tpl->Assign('row_materai','');
            }
        
        /*
        }else{//jika sudah discharge
            $tpl->defineDynamicBlock('row_materai');
            $tpl->defineDynamicBlock(array('row_rinapAdministrasi','row_materai'));
            $tpl->Assign('row_rinapAdministrasi','');
            $tpl->Assign('row_materai','');
        }   
        */
        //uangmuka
        $um   = $base->dbgetOne("SELECT deposit FROM person WHERE pid='$pid'");
        $sisa = $tothrg - $um;
        $sisa_br=$tothrg_br-$um;
        if ($sisa < 0) $sisa = 0;
        if (!$isRekap){
            $rekap_button = '<input type="button" name="Button" value="Print Rekap"  onClick="cetakRekap();">';
        }else{
            $rekap_button = '<input type="button" name="Desk" value="Print Detail"  onClick="cetakRekapDetail();">';
        }
        $save_to_excel = '<input type="button" name="Excel" value="Excel" onClick="cetakExcel();">';
        
        $ketua_keuangan = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'staff_ketua_keuangan' LIMIT 1");
        $totDisc = $base->dbGetOne("select sum(discount) from bill_patient_row where regpid = $regpid and bpid is null");
        
        $sqlhcid = "SELECT class_name, hcid FROM hotel_class WHERE is_delete='f' OR is_delete IS NULL ORDER BY class_name";
        $rshcid  = $base->dbquery($sqlhcid);
        $cb_hcid = $rshcid->getMenu2('myhcid',$myhcid,true,0,false,'class="textbox" id="myhcid" style="width:250px" onChange="chkform_addform(newclass);" ');
        $tpl->Assign(array(
						'TITLE'						=> $base->getLang(($act == 'edit_prioritas' ? 'Edit Status Prioritas Registrasi' : 'Edit Kelas Perawatan')),
						'TITLE_BTN'						=> $base->getLang(($act == 'edit_prioritas' ? 'UBAH STATUS KE '.($is_prioritas == 't' ? 'REGULER' : 'PRIORITAS') : 'UPDATE KELAS')),
            'SISA'            => ($is_excel == 1)? trim($sisa) : $this->format_money2($base,$sisa),
            'SISA_BR'            => ($is_excel == 1)? trim($sisa_br) : $this->format_money2($base,$sisa_br),
            'SUBTOT'          => "#",
            'pay'             => "",
            'UM'              => ($is_excel == 1)? trim($um) : $this->format_money2($base,$um),
            'UM_BR'              => ($is_excel == 1)? trim($um) : $this->format_money2($base,$um),
            'TOTBAYAR'        => ($is_excel == 1)? trim($tothrg) : $this->format_money2($base,$tothrg + $totDisc),
            'TOTBAYAR_BR'     => ($is_excel == 1)? trim($tothrg_br) : $this->format_money2($base,$tothrg_br),
            'TOTDISC'         => ($is_excel == 1)? trim($totDisc) : $this->format_money2($base,$totDisc),
            'TOTDISC_BR'         => ($is_excel == 1)? trim($totDisc) : $this->format_money2($base,$totDisc),
            'BAYAR'           => "?",
            'KA_SIE_KEUANGAN' => $ketua_keuangan,
            'REGPID'          => $regpid,
            'PID'             => $pid,
            'SID'             => MYSID,
            'rekap_button'    => $rekap_button,
            'excel_button'    => $save_to_excel,
            'REKAP'           => $isRekap,
            'CHKVRYES' => ($is_rekap=='1') ? 'checked="checked"' : '',
            'CHKVRNO'  => ($is_rekap=='') ? 'checked="checked"' : '',
            'CHKVOYES' => ($merge_vo=='yes') ? 'checked="checked"' : '',
            'CHKVONO'  => ($merge_vo=='no') ? 'checked="checked"' : '',
            'CB_HCID'  => $cb_hcid,
            'VBRKELAS' => $br_kelas,
            'VMYHCID'  => $myhcid,
      'CHKLUNASYES' => ($is_lunas=='1') ? 'checked="checked"' : '',
            'CHKLUNASNO'  => ($is_lunas=='') ? 'checked="checked"' : '',
            'HIDE_EDIT_PRIORITAS' => $act == 'edit_prioritas' ? 'none' : '',
            'DISP_EDIT_PRIORITAS' => $act == 'edit_prioritas' ? '' : 'none',
            'VIS_PRIORITAS' => $is_prioritas == 't' ? 'Prioritas' : 'Reguler',
						'ACT' => $act,
        ));
        $tpl->assign('NKP',$this->get_kwitansi_id($no_pay));
            
        $this->tpl = $tpl;
      
  }/*}}}*/

  function sub_act_update_kelas (&$base)/*{{{*/
  {
   //$base->db->debug = true;
    #if($_SESSION['userdata']->pid==1) $base->db->debug =true;	
    $regpid = intval($this->get_var('regpid'));
    $my_bprid = $this->get_var('my_bprid', array());
    $act = $this->get_var('act');

    $bprids = '';
    foreach ($my_bprid as $k=>$v)
    {
      if ($bprids != '') $bprids .= ",";

      $bprids .= intval($k);
      $my_bprid[$k] = intval($v);
    }
    /**
    echo "<pre>";
    //print_r($this->P);
    print_r($my_bprid);
    print_r($bprids);
    echo "</pre>";
    **/

    // jika tidak ada yang dipilih
    if(empty($my_bprid))
    {
        echo "<script language=\"javascript\">
          alert('Tidak ada data yang diubah');
          window.location.replace('?mod=act_auth_edit_kelas&regpid=".$regpid."');
          </script>
          ";
        exit;
    }

    $sql = "SELECT b.pid, b.ifirm_id, b.fgid,bprid, a.regpid, bphid, bill_id, hcid, amount, numcount, discount, real_amount, potongan, cost_dr,cost_jp,cost_other
      ,sales_rs,cost_dr_orig,cost_jp_orig,cost_other_orig,sales_rs_orig,amount_other,amount_tax,skb_amount, jml_masuk_paket, harga_masuk_paket,discount_wajib_bayar,sales_bahp,sales_bahp_orig,kso, kso_orig 
      ,a.from_regpid
      -- BG-246478-TC106523-bugs_rubah_kelas_perawatan[AI] START
      ,a.title
      -- BG-246478-TC106523-bugs_rubah_kelas_perawatan[AI] END
      -- BG-248634-Ubah_Kelas_Perawatan_tidak_memperhitungkan_item_retur_dan_qty_racikan[AI] START
      ,a.retur_bprid
      -- BG-248634-Ubah_Kelas_Perawatan_tidak_memperhitungkan_item_retur_dan_qty_racikan[AI] END
      FROM bill_patient_row a
      JOIN regpatient b ON a.regpid = b.regpid
      LEFT JOIN insurance_firm c ON b.ifirm_id = c.ifirm_id
	 WHERE a.regpid=$regpid AND bprid IN ($bprids)"; 
    $rsu = $base->dbquery($sql);
    $pid = $rsu->fields['pid'];
    $vfirmID = $rsu->fields['ifirm_id']; 
    //print_r($rs->fields);
    //TODO://backup ??
    $myid = rand(1000000,9999999);
    $mytime = date('Y-m-d H:i:s');
    $sqlu = array();
    $updateby = $this->S['userdata']->pid;
    
    
    //harus disini krn hemodialisa auto commit
    $base->db->beginTrans();

		if ($act == 'edit_prioritas') {
			$ok = $base->dbGetOne("UPDATE regpatient SET is_prioritas = (NOT is_prioritas) WHERE regpid = {$regpid}");
		}

    while (!$rsu->EOF)
    {
      if ($rsu->fields['fgid'] == '') $rsu->fields['fgid'] = '1';

      switch ($rsu->fields['bphid'])
      {
        case 10: //OT, cukup update or_order
          $sql = "SELECT ooid FROM or_order_dokter WHERE oodid={$rsu->fields['bill_id']}";
	  $myooid = intval($base->dbGetOne($sql));
	  $q_cek_cito  = "SELECT 't' AS is_cito, o.use_type
                            FROM or_order o
                              JOIN use_type u ON (u.utid = o.use_type)
                            WHERE o.ooid = $myooid  AND u.utname ILIKE '%%CITO%%'";
          $r_cek_cito = $base->dbquery($q_cek_cito);

          $sqladd = '';
          if ($r_cek_cito->fields['is_cito'] == 't') {
              $old_use_type = $r_cek_cito->fields['use_type'];
              $new_use_type = $base->dbGetOne("SELECT COALESCE(
                  (SELECT utid FROM use_type WHERE utname LIKE '%CITO%' AND fgid = ".$rsu->fields['fgid']." AND ifirm_id = $vfirmID LIMIT 1),
                  (SELECT utid FROM use_type WHERE utname LIKE '%CITO%' AND fgid = ".$rsu->fields['fgid']." AND ifirm_id != $vfirmID LIMIT 1),
                2) AS utid");

              if($old_use_type != $new_use_type) {
                $new_use_type = $thi->safe_sql($new_use_type,'int');
                $sqladd .= " ,use_type=$new_use_type";
              }
          }

          $sqlu[] = "INSERT INTO bill_patient_row_backup2 SELECT $updateby,$myid,'$mytime'::timestamp,* FROM bill_patient_row WHERE bprid={$rsu->fields['bprid']}";
          $sqlu[] = "UPDATE or_order SET hcid={$my_bprid[$rsu->fields['bprid']]} $sqladd WHERE ooid=$myooid AND regpid={$rsu->fields['regpid']}";
          break;
        case 16: //obat apotek
        case 40: //obat ruangan
          // BG-246478-TC106523-bugs_rubah_kelas_perawatan[AI] START
          // baris retur: bill_id berisi gltid retur (bukan kode_trans_d), jangan diproses agar tidak salah update transaksi_d
          // BG-248634-Ubah_Kelas_Perawatan_tidak_memperhitungkan_item_retur_dan_qty_racikan[AI] START
          if (strtolower(trim($rsu->fields['title'])) == 'retur')
          {
            // baris retur tidak terhubung ke transaksi_d, jadi nominalnya diupdate langsung di bill_patient_row
            // dengan tarif kelas baru dari baris penjualan asalnya (retur_bprid), pola kolom mengikuti trigger faiud_transaksi_d
            $retur_bprid_asal = intval($rsu->fields['retur_bprid']);
            if ($retur_bprid_asal > 0)
            {
              $myhcid_retur = $my_bprid[$rsu->fields['bprid']];
              $sqlu[] = "INSERT INTO bill_patient_row_backup2 SELECT $updateby, $myid,'$mytime'::timestamp,* FROM bill_patient_row WHERE bprid={$rsu->fields['bprid']}";
              $sqlu[] = "UPDATE bill_patient_row r
                         SET amount = tarif_retur.tarif_kelas * r.numcount,
                             real_amount = tarif_retur.tarif_kelas * r.numcount,
                             sales_rs = tarif_retur.tarif_kelas * r.numcount,
                             sales_rs_orig = tarif_retur.tarif_kelas * r.numcount,
                             discount = 0,
                             potongan = 0,
                             bill_type = 'n'
                         FROM (SELECT get_bill_price_braw(o.bphid, o.bill_id, $myhcid_retur, o.title, b.ifirm_id, o.bphid_type, (SELECT i.ttid FROM person i WHERE i.pid=d.kode_dr), COALESCE(ee.fgid,1), o.input_date, o.regpid) AS tarif_kelas
                               FROM bill_patient_row o
                               JOIN regpatient b ON (o.regpid=b.regpid)
                               LEFT JOIN insurance_firm ee ON (b.ifirm_id=ee.ifirm_id)
                               JOIN transaksi_d c ON (o.bill_id=c.kode_trans_d)
                               JOIN transaksi d ON (c.kode_trans=d.kode_trans)
                               WHERE o.bprid=$retur_bprid_asal) tarif_retur
                         WHERE r.bprid={$rsu->fields['bprid']} AND r.bpid IS NULL AND tarif_retur.tarif_kelas > 0";
            }
            break;
          }
          // BG-248634-Ubah_Kelas_Perawatan_tidak_memperhitungkan_item_retur_dan_qty_racikan[AI] END
          // BG-246478-TC106523-bugs_rubah_kelas_perawatan[AI] END
          $sql_now = "INSERT INTO bill_patient_row_backup2 SELECT $updateby, $myid,'$mytime'::timestamp,* FROM bill_patient_row WHERE bprid={$rsu->fields['bprid']}";
          $base->dbquery($sql_now);
          $myhcid_obat = $my_bprid[$rsu->fields['bprid']];
          $sql = "SELECT get_bill_price_braw(a.bphid, a.bill_id, $myhcid_obat , a.title, b.ifirm_id, a.bphid_type, (SELECT i.ttid FROM person i WHERE i.pid=d.kode_dr), COALESCE(ee.fgid,1), a.input_date, a.regpid) FROM bill_patient_row a, regpatient b LEFT JOIN insurance_firm ee ON (b.ifirm_id=ee.ifirm_id), transaksi_d c, transaksi d WHERE a.regpid=b.regpid AND a.bprid={$rsu->fields['bprid']} AND a.bill_id=c.kode_trans_d AND c.kode_trans=d.kode_trans";
          $tarif_obat = floatval($base->dbGetOne($sql));
          // BG-246478-TC106523-bugs_rubah_kelas_perawatan[AI] START
          // get_bill_price_braw untuk obat return harga PER SATUAN (selling * isikecil + embalase / banyak),
          // jadi jumlah = tarif * banyak dan harga_satuan = tarif dikurangi porsi embalase per satuan
          $sqlu[] = "UPDATE transaksi_d
                     SET jumlah = ($tarif_obat * banyak),
                         harga_satuan = ($tarif_obat - (COALESCE(embalase, 0) / banyak))
                     WHERE kode_trans_d={$rsu->fields['bill_id']} AND banyak <> 0";
          // BG-246478-TC106523-bugs_rubah_kelas_perawatan[AI] END

          break;
        case 48: //rehab medik
          //classes/modules/person/patient/tindakan_rehab_medik/tindakan_rehab_medik.inc.php
          //sub_medical_treatment_confirm
          $sql_now = "INSERT INTO bill_patient_row_backup2 SELECT $updateby, $myid,'$mytime'::timestamp,* FROM bill_patient_row WHERE bprid={$rsu->fields['bprid']}";
          $base->dbquery($sql_now);
          $sql = "SELECT a.*,b.tgl_tindakan FROM poly_tdk_tarif a, rehab_medik_tindakan_list b  WHERE a.ptiid=b.ptiid AND  b.ptid='{$rsu->fields['bill_id']}' AND a.pttid=b.pttid AND b.regpid={$rsu->fields['regpid']}";
          $rs = $base->dbquery($sql);
          $sql = "SELECT a.pttid FROM poly_tdk_tarif a, rehab_medik_tindakan_list b  WHERE a.ptiid=b.ptiid AND  b.ptid='{$rsu->fields['bill_id']}' AND a.hcid={$my_bprid[$rsu->fields['bprid']]}  AND a.periode_start <= DATE('{$rs->fields['tgl_tindakan']}') AND a.fgid={$rs->fields['fgid']} AND a.ttid={$rs->fields['ttid']} ORDER BY periode_start DESC LIMIT 1";
          $mypttid = intval($base->dbGetOne($sql));
          $sql_now = "UPDATE rehab_medik_tindakan_list SET pttid=$mypttid WHERE regpid={$rsu->fields['regpid']} AND ptid={$rsu->fields['bill_id']}";
          $base->dbquery($sql_now);

          $sql_now = "DELETE FROM bill_patient_row WHERE bprid={$rsu->fields['bprid']}";
          $base->dbquery($sql_now);
          loadclass('modules.person.patient.tindakan_rehab_medik');
          $apph = new tindakan_rehab_medik($base, '_dummy');
          $apph->Q['billid'] = $rsu->fields['bill_id'];
          $apph->Q['regpid'] = $regpid;
      		$apph->Q['from'] = "registrasi";
      		$apph->Q['pid'] = $pid;
      		$apph->Q['jmid'] = -1;
          $rm_ptiid=$base->dbGetOne("SELECT b.ptiid FROM rehab_medik_tindakan_list b  WHERE b.ptid='{$rsu->fields['bill_id']}' LIMIT 1");
				  $apph->Q['desc'] = $base->dbGetOne("SELECT tdkname FROM poly_tdk_list WHERE ptiid=".intval($rm_ptiid));
          //print_r($apph->Q);
		      $apph->sub_medical_treatment_confirm($base);

          break;

        case 42: //hemodialisa 
          //classes/modules/person/patient/tindakan_hemodialisa/tindakan_hemodialisa.inc.php 
          //sub_medical_treatment_confirm()
          $sql_now = "INSERT INTO bill_patient_row_backup2 SELECT $updateby, $myid,'$mytime'::timestamp,* FROM bill_patient_row WHERE bprid={$rsu->fields['bprid']}";
          $base->dbquery($sql_now);
          $sql = "SELECT a.*,b.tgl_tindakan FROM poly_tdk_tarif a, hemodialisa_tindakan_list b  WHERE a.ptiid=b.ptiid AND  b.ptid='{$rsu->fields['bill_id']}' AND a.pttid=b.pttid AND b.regpid={$rsu->fields['regpid']}";
          $rs = $base->dbquery($sql);
          $sql = "SELECT a.pttid FROM poly_tdk_tarif a, hemodialisa_tindakan_list b  WHERE a.ptiid=b.ptiid AND  b.ptid='{$rsu->fields['bill_id']}' AND a.hcid={$my_bprid[$rsu->fields['bprid']]}  AND a.periode_start <= DATE('{$rs->fields['tgl_tindakan']}') AND a.fgid={$rs->fields['fgid']} AND a.ttid={$rs->fields['ttid']} ORDER BY periode_start DESC LIMIT 1";
          $mypttid = intval($base->dbGetOne($sql));
          $sql_now = "UPDATE hemodialisa_tindakan_list SET pttid=$mypttid WHERE regpid={$rsu->fields['regpid']} AND ptid={$rsu->fields['bill_id']}";
          $base->dbquery($sql_now);

          $sql_now = "DELETE FROM bill_patient_row WHERE bprid={$rsu->fields['bprid']}";
          $base->dbquery($sql_now);
          loadclass('modules.person.patient.tindakan_hemodialisa');
          $apph = new tindakan_hemodialisa($base, '_dummy');
          $apph->Q['billid'] = $rsu->fields['bill_id'];
          $apph->Q['regpid'] = $regpid;
      		$apph->Q['from'] = "registrasi";
      		$apph->Q['pid'] = $pid;
      		$apph->Q['jmid'] = -1;
          //print_r($apph->Q);
		      $apph->sub_medical_treatment_confirm($base);

          break;
        case 8: //visite, cukup update kunjungan_dok
          $sqlu[] = "INSERT INTO bill_patient_row_backup2 SELECT $updateby,$myid,'$mytime'::timestamp,* FROM bill_patient_row WHERE bprid={$rsu->fields['bprid']}";
          $sqlu[] = "UPDATE kunjungan_dokter SET hcid={$my_bprid[$rsu->fields['bprid']]},is_addcomponent ='t' WHERE kdid={$rsu->fields['bill_id']} AND regpid={$rsu->fields['regpid']}";
          break;
        case 4: //lab
          #$sqlu[] = "ALTER TABLE laboratory_order_chem DISABLE TRIGGER ALL";
	  $sqlu[] = "ALTER TABLE laboratory_order_chem DISABLE TRIGGER laboratory_order_chem_tr";
	  $sqlu[] = "ALTER TABLE laboratory_order_chem DISABLE TRIGGER laboratory_order_chem_tr2";

	  $sqlu[] = "UPDATE laboratory_order_chem SET hcid={$my_bprid[$rsu->fields['bprid']]} WHERE locid=(SELECT locid FROM laboratory_order_chem_detail WHERE lodid={$rsu->fields['bill_id']})";
          #$sqlu[] = "ALTER TABLE laboratory_order_chem ENABLE TRIGGER ALL";
	  $sqlu[] = "ALTER TABLE laboratory_order_chem ENABLE TRIGGER laboratory_order_chem_tr";
          $sqlu[] = "ALTER TABLE laboratory_order_chem ENABLE TRIGGER laboratory_order_chem_tr2";
	  $sqlu[] = "INSERT INTO bill_patient_row_backup2 SELECT $updateby, $myid,'$mytime'::timestamp,* FROM bill_patient_row WHERE bprid={$rsu->fields['bprid']}";
          //aneh kl diginikan trigger nya salah
          //$sqlu[] = "UPDATE laboratory_order_chem_detail SET modify_time=modify_time+'1 seconds'::interval WHERE lodid={$rsu->fields['bill_id']}";
          $sqlu[] = "UPDATE laboratory_order_chem_detail SET is_billed='f' WHERE lodid={$rsu->fields['bill_id']}";
          $sqlu[] = "UPDATE laboratory_order_chem_detail SET is_billed='t' WHERE lodid={$rsu->fields['bill_id']}";

          break;
        case 2:
          $sql = "SELECT * FROM patient_alat a, equipment_tarif b WHERE a.etid=b.etid AND a.paid={$rsu->fields['bill_id']} AND a.regpid={$rsu->fields['regpid']}";
          $rs = $base->dbquery($sql);
          $sql = "SELECT etid FROM equipment_tarif a WHERE a.eqid='{$rs->fields['eqid']}' AND a.hcid={$my_bprid[$rsu->fields['bprid']]}  AND a.periode_start <= DATE('{$rs->fields['tgl_pakai']}') AND fgid={$rsu->fields['fgid']} ORDER BY periode_start DESC LIMIT 1";
          $myetid = intval($base->dbGetOne($sql));
          $sqlu[] = "INSERT INTO bill_patient_row_backup2 SELECT $updateby, $myid,'$mytime'::timestamp,* FROM bill_patient_row WHERE bprid={$rsu->fields['bprid']}";
          $sqlu[] = "UPDATE patient_alat SET etid=$myetid WHERE regpid={$rsu->fields['regpid']} AND paid={$rsu->fields['bill_id']}";

          break;
        case 3:// tindakan
          $sql = "SELECT a.*,b.tgl_tindakan FROM poly_tdk_tarif a, patient_tindakan b  WHERE a.ptiid=b.ptiid AND  b.ptid='{$rsu->fields['bill_id']}' AND a.pttid=b.pttid AND b.regpid={$rsu->fields['regpid']}";
          $rs = $base->dbquery($sql);
          $sql = "SELECT a.pttid FROM poly_tdk_tarif a, patient_tindakan b  WHERE a.ptiid=b.ptiid AND  b.ptid='{$rsu->fields['bill_id']}' AND a.hcid={$my_bprid[$rsu->fields['bprid']]}  AND a.periode_start <= DATE('{$rs->fields['tgl_tindakan']}') AND a.fgid={$rs->fields['fgid']} AND a.ttid={$rs->fields['ttid']} AND a.is_active='t'  ORDER BY periode_start DESC LIMIT 1";
          $mypttid = intval($base->dbGetOne($sql));
          $sqlu[] = "INSERT INTO bill_patient_row_backup2 SELECT $updateby, $myid,'$mytime'::timestamp,* FROM bill_patient_row WHERE bprid={$rsu->fields['bprid']}";
          $sqlu[] = "UPDATE patient_tindakan SET pttid=$mypttid WHERE regpid={$rsu->fields['regpid']} AND ptid={$rsu->fields['bill_id']}";
          break;
        case 9: //or
        case 10: //or
        case 11: //or
          $sql = "SELECT a.ooid FROM or_order_dokter a, or_order b WHERE a.ooid=b.ooid AND a.oodid={$rsu->fields['bill_id']} AND b.regpid={$rsu->fields['regpid']}";
          $rs = $base->dbquery($sql);
          $sqlu[] = "INSERT INTO bill_patient_row_backup2 SELECT $updateby, $myid,'$mytime'::timestamp,* FROM bill_patient_row WHERE bprid={$rsu->fields['bprid']}";
          $sqlu[] = "UPDATE or_order SET hcid={$my_bprid[$rsu->fields['bprid']]} WHERE ooid={$rs->fields['ooid']}";

          break;
        case 5: //rad
          $sqlu[] = "INSERT INTO bill_patient_row_backup2 SELECT $updateby,$myid,'$mytime'::timestamp,* FROM bill_patient_row WHERE bprid={$rsu->fields['bprid']}";
          $sqlu[] = "UPDATE radiologi_order SET hcid={$my_bprid[$rsu->fields['bprid']]} WHERE roid={$rsu->fields['bill_id']} AND regpid={$rsu->fields['regpid']}";

          break;
        case 14: //VK
          $sqlu[] = "INSERT INTO bill_patient_row_backup2 SELECT $updateby,$myid,'$mytime'::timestamp,* FROM bill_patient_row WHERE bprid={$rsu->fields['bprid']}";
          $sqlu[] = "UPDATE ob_order SET hcid={$my_bprid[$rsu->fields['bprid']]} WHERE oboid=(SELECT obo.oboid FROM ob_order_detail obo WHERE obo.obodid={$rsu->fields['bill_id']} AND obo.regpid={$rsu->fields['regpid']})";        
          break;
      }
      //echo "<br><pre>";print_r($rsu->fields);echo "</pre>";
      $rsu->moveNext();

    }

    //$base->db->debug = true;
    //echo "<pre>"; print_r($sqlu); echo "</pre>"; die('DEBUG');
    $ok = '';
    if (count($sqlu) > 0)
      $ok = $base->array_trans_execute($sqlu);

    if ($ok == '') $base->db->commitTrans();
    else 
    {
      $msg = $ok;
      $base->db->rollbackTrans();
      die('error DB ' . $msg);
    }

		$alert = ($act == 'edit_prioritas') ? 'Status prioritas telah diubah' : 'Tarif Kelas telah diubah';
    //exit;
    echo "<script language=\"javascript\">
      alert('{$alert}');
      window.opener.location.reload();
      window.close();
      </script>
      ";

    exit;
  }/*}}}*/
	
	function sub_view_bill($base)/*{{{*/
	{
		//if($_SESSION['userdata']->pid==1) $base->db->debug =true;
		$tpl = $base->_get_tpl('view_bill.html');
		$tpl->defineDynamicBlock(array('list_paket','pdetail','block_jaminan_kelas','hide_penjamin'));
	
		$pid = $this->get_var('pid');
		$regpid = $this->get_var('regpid');
	
		$jkid_bpr = $base->dbgetone("SELECT max(jkid) FROM bill_patient_row WHERE regpid = ".$regpid);		
		$jkid = $this->get_var('jkid',$jkid_bpr);       
		
		$this->_fill_static_bill($base,$tpl,$regpid); //kasir.inc.php
		$this->_fill_dynamic_bill($base,$regpid,$pid,$id_doc,$tpl); //kasir.inc.php
		
		// PROMO 
		$rs_promo = $base->dbquery("SELECT b.plname, c.pmcode
									FROM regpatient a
											LEFT JOIN promo_list b ON a.plid = b.plid
											LEFT JOIN promo_member c ON a.pmid = c.pmid
									WHERE a.regpid = ".$regpid);
		$mypromo = '';
		if($rs_promo->fields['plname'] != '')
		{
			$mypromo = $rs_promo->fields['plname'];
			
			if($rs_promo->fields['pmcode'] != '')
			{
				$mypromo .= ' [<strong>'.$rs_promo->fields['pmcode'].'</strong>]';
			}
		}

		$cek_notes = $base->dbGetone("select count(npid) from note_patient where regpid=$regpid and pid=$pid and is_closed is not true");
		
		$tpl->assign(array(
			'VPROMO' => $mypromo,
			'disp_add_komp' => $_SESSION['userdata']->is_admin == 't' ? '' : 'none',
			'BG_NOTE' => $cek_notes > 0 ? 'red' : '',
		));
		
		// MERGE BAYI
		$sql = "SELECT 	* FROM mom_child
						WHERE 	child_regpid=".$regpid."
							OR regpid=".$regpid.";
					 ";
		$rsmc = $base->dbQuery($sql);
		if(!$rsmc->EOF)
		{	
			$tplb = $base->_get_tpl('bill_merge_baby_to_mom.html');
			
			//nomer registrasi bukan regpid
			$no_reg_child = $base->dbgetone("SELECT no_reg FROM regpatient WHERE regpid=".$rsmc->fields['child_regpid']);
			$no_reg_mom = $base->dbgetone("SELECT no_reg FROM regpatient WHERE regpid=".$rsmc->fields['regpid']);
			
			// c = child;	m = mom;				
			$mpid 		= $rsmc->fields['mompid'];
			$mregpid 	= $rsmc->fields['regpid'];
			
			// AND mom's bill shouldn't been closed
			$sql = "SELECT DISTINCT 'open' FROM bill_patient_row WHERE regpid=".$mregpid." AND bpid IS NULL";
			$open = $base->dbGetOne($sql);
			if($open!='') // BILL ibu masih available
				$merge_butt = '<input type="button" name="Button" value="'.$base->getLang('Pindahkan Tagihan Bayi ke Tagihan Ibu').'" class="btn btn-small btn-default" onClick="if((document.getElementById(\'discharge_bayi\').checked == false) && (document.getElementById(\'discharge_bayi2\').checked == false)){ alert(\'Pilih Tutup Kunjungan Bayi!\');
			return false; }else{if(window.confirm(\''.$base->getLang('Gabung tagihan').' ?\')) action_merge_bayi();}">';
			else // AND child's bill shouldn't been closed
				$merge_butt = '<input type="button" name="Button" value="'.$base->getLang('Pindahkan Tagihan Bayi ke Tagihan Ibu').'" class="btn btn-small btn-default" onClick="window.alert(\''.$base->getLang('Tagihan bayi tidak bisa disatukan dengan ibu, karena tagihan ibu sudah ditutup').'.\');">';
			
			
			// cancel merge bayi  ------- START
			$cek_billed = $base->dbgetone("SELECT count(bpid) FROM bill_patient_row WHERE old_regpid IS NOT NULL AND regpid=".$regpid);				
			$cek_merge = $base->dbgetone("SELECT COUNT(old_regpid) FROM bill_patient_row WHERE regpid = ".$regpid);
			
			if($cek_merge > 0 && $cek_billed == 0)
			{
				$cancel_merge_butt = '<input type="button" value="Cancel '.$base->getLang('Merge Bayi').'" class="btn btn-small btn-default" 
								onclick="alert(\'Cancel Merge Bill?\');NewWindow(\'?mod=auth_cancel_merge_bill&bayi=yes&regpid='.$regpid.'&'.MYSID.'\',\'edit_penjamin\',800,300,\'yes\');">';
			}
			else
			{
				$cancel_merge_butt = '';
			}
			// cancel merge bayi  ------- END

			$tplb->assign(array(
				'MRM'			            => $this->get_medical_record_id($mpid),
				'MPID'			          => $mpid,
				'MREGPID'		          => $mregpid,
				'MNOREG'		          => $no_reg_mom,
				'MERGE_BUTT'	        => $merge_butt,
				'CANCELMERGEBAYI'	    => $cancel_merge_butt,
				'Ibu'			            => $base->getLang('Ibu'),
				'No.Registrasi'	      => $base->getLang('No.Registrasi'),
				'Tutup Kunjungan Bayi'=> '<b><font color="red">'.$base->getLang('Tutup Kunjungan Bayi').' * </font></b>',
				'Yes'			            => '<b>'.$base->getLang('Ya').'</b>',
				'No'			            => '<b>'.$base->getLang('Tidak').'</b>',
			));
			
			// dibuat dinamic soalnya memungkinkan bayi gemely (kembar)
			$tplb->defineDynamicBlock('row_mom_child');
			
			$sql = "SELECT 	a.* , b.no_reg, c.name_real
							FROM mom_child a, regpatient b, person c
							WHERE a.child_regpid = b.regpid AND 
									b.pid = c.pid AND
									-- cari pakai regpid ibu nya aja biar semua anaknya muncul
									a.regpid = ".$mregpid."
									--(a.child_regpid=".$regpid."	OR a.regpid=".$regpid.")
							ORDER BY b.regpid";
			$rs_child = $base->dbQuery($sql);			
			
			while(!$rs_child->EOF)
			{				
				$tplb->assignDynamic('row_mom_child',array(
					'Bayi'			=> $base->getLang('Bayi'),
					'CPID' 			=> $this->get_medical_record_id($rs_child->fields['childpid']), 
					'CNOREG' 		=> $rs_child->fields['no_reg'],
					'CHKREGPID'	=> $rs_child->fields['child_regpid'],
				));
				$tplb->parseConcatDynamic('row_mom_child');
				$rs_child->movenext();
			}
			
			$tpl->assign(array(
				'BABY_TO_MOM'	=> array($tplb , 'template'),
			));
		}
		else
		{
			$tpl->assign(array(
				'BABY_TO_MOM'	=> '',
			));
		}
			
		//DAFTAR PAKET
		$sqllistpaket = "SELECT a.text_for_bill, a.is_processed, COUNT(b.bprid) as ada
										 FROM paket_pasien a 
												LEFT JOIN bill_patient_row b ON a.regpid = b.regpid AND a.ppid = b.ppid
										 WHERE a.regpid = ".$regpid." AND b.bpid IS NULL
										 GROUP BY a.text_for_bill, a.is_processed";
		$rslist_paket = $base->dbquery($sqllistpaket);
		if($rslist_paket->EOF)
			$tpl->assign(array(
					'list_paket' => '',
					'DISPLISTPAKET' => 'display:none',
			));
		$i = 1;
		$is_processed = true;
		while(!$rslist_paket->EOF)
		{
			$tpl->assignDynamic('list_paket',array(
				'VLISTPAKET' => ' ('.($i++).') '.$rslist_paket->fields['text_for_bill'].',',
			));
			
			if($rslist_paket->fields['is_processed']!='t' || $rslist_paket->fields['ada'] < 1) 
				$is_processed = false;
			
			$tpl->parseConcatDynamic('list_paket');
			$rslist_paket->movenext();
		}
			
		$sqlp = "SELECT ifirm_id,is_inpatient,ins_pay_type,is_check_paket FROM regpatient WHERE regpid=$regpid";
		$rsr = $base->dbquery($sqlp);
		$myifirm_id = $rsr->fields['ifirm_id'];
		$is_inpatient = $rsr->fields['is_inpatient'];
		$ins_pay_type = $rsr->fields['ins_pay_type'];
		
		$hcid = $base->dbGetOne("SELECT a.hcid FROM   vhotel_bed a, regpatient b WHERE  a.hbid = b.current_bed_nr AND b.regpid=".$regpid);
		//$jkid = $base->dbGetOne("SELECT jkid FROM bill_patient_row WHERE  regpid=".$regpid." LIMIT 1");
		//if($jkid!='') $hcid = $jkid;
		//$jkid = intval($this->get_var('jkid',$hcid));
		if($myifirm_id == '') $myifirm_id = 0;

    // edit kelas
    // pak luki
    $ubah_kelas = "";
//    if($this->S['userdata']->pid == 1)
    if (($is_inpatient=='t') || ($myifirm_id <> 0))
    {
      $ubah_kelas = '<input type="button" value="'.$base->getLang('Ubah Kelas Perawatan').'" class="btn btn-small btn-default"
              onclick="if (confirm(\'Edit Kelas Perawatan?\')) NewWindow(\'?mod=auth_edit_kelas&regpid='.$regpid.'&'.MYSID.'\',\'edit_kelas\',800,300,\'yes\');">';
    }
    $tpl->Assign('UBAH_KELAS', $ubah_kelas);
		 
		// cek plafon
		if($myifirm_id > 0) 
			$is_penjamin_karyawan_rs = $base->dbgetone("SELECT is_penjamin_karyawan_rs FROM insurance_firm WHERE ifirm_id = ".$myifirm_id);
	
		if($is_penjamin_karyawan_rs == 't')
		{
			$empid = $base->dbgetone("SELECT a.empid FROM emp_relation a, emp b WHERE a.empid = b.empid AND b.is_discharged IS NOT TRUE AND a.pid=".$pid);
			//echo $empid;
			if($empid=='') $empid = 0;		
			$sisa_plafon = $base->dbgetone("SELECT get_sisa_plafon(".$empid.")");
			$descplafon = '<em><font color="red">[ Sisa Plafon Karyawan : <strong>Rp.'.$this->format_money($base,$sisa_plafon)."</strong> ]</font></em>";
		}
		else
		{
			$empid = 0;
			$sisa_plafon = $base->dbgetone("SELECT plafon FROM insurance_firm WHERE ifirm_id = ".$myifirm_id);
			$descplafon = '<em><font color="red">[ Sisa Plafon Penjamin : <strong>Rp.'.$this->format_money($base,$sisa_plafon)."</strong> ]</font></em>";
		}



		## AMBIL DATA OUTSANDING AGING
		$descplafonlebih = "";
		if($myifirm_id > 0)
		{
			loadclass('modules.keuangan.report_ar');
			$ra = New report_ar($base,'_dummy');

			$aging_piutang = $ra->_rep_aging_piutang_grid_only_value($base,'grid',$myifirm_id);
			## END 
			loadclass('modules.report.report_unbill');
			$ru = New report_unbill($base,'_dummy');

			$blm_smp_trans = $ru->sub_report_unbill_value_only($base,$myifirm_id);

			loadclass('modules.report.report_keuangan.report_company_bill');
			$rcb = New report_company_bill($base,'_dummy');

			$before_ar = $rcb->sub_get_before_ar($base,$myifirm_id);

			$total_all_penj =  $before_ar+$blm_smp_trans+$aging_piutang;

			if($total_all_penj > $sisa_plafon and $sisa_plafon!='')
			{
				// $descplafonlebih = '<font color="red">[ Tagihan ('.$base->dbGetone("SELECT ifirm_name FROM insurance_firm WHERE ifirm_id = ".$myifirm_id).') Sudah Melebihi Plafon ]</font>';
				$descplafonlebih = '<div class="messages danger">
										<span>Perhatian</span>
										Tagihan ('.$base->dbGetone("SELECT ifirm_name FROM insurance_firm WHERE ifirm_id = ".$myifirm_id).') Sudah Melebihi Plafon
									</div>';
			}

			$ifirm_bpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs'");

			if($myifirm_id == $ifirm_bpjs){
				$plafon_bpjs = $base->dbGetOne("SELECT inacbg FROM monitoring_biaya WHERE regpid = $regpid ORDER BY mbid DESC LIMIT 1");
				if($plafon_bpjs > 0 ){
					$sum_bill = $base->dbGetOne("SELECT SUM(amount+potongan) FROM bill_patient_row WHERE regpid = $regpid ");
					if($sum_bill > $plafon_bpjs){
						$ket_plafon = '<span style="color:red;font-weight:bold;margin-left:300px">Plafon BPJS : '.$this->format_money($base,$plafon_bpjs).'</span>';
					}else{
						$ket_plafon = '<span style="color:green;font-weight:bold;margin-left:300px">Plafon BPJS : '.$this->format_money($base,$plafon_bpjs).'</span>';
					}
				}
			}
		}
	
		
	
		$tpl->assign(array(
			'KET_PLAFON'	=> $ket_plafon,
			'PLAFON' 		=> $descplafon,
			'CHECKPLAFON'	=> $is_penjamin_karyawan_rs,
			'EMPID'			=> $empid,
			'PLAFONLEBIH'	=> $descplafonlebih,
		));	

		$sqlk = "SELECT '' as class_name,-1 as hcid
						 UNION ALL
						 SELECT class_name,hcid FROM hotel_class";
		$rsk = $base->dbquery($sqlk);

		$get_header_ok = $base->dbGetone("SELECT count(*) FROM bill_patient_row where regpid = '".$regpid."' and bphid in (9,10,12,29)");

		if($get_header_ok > 0)
		{
			$sql = "(select '[".$base->getLang('Semua')."]' as hdrname,0 as bphid)
							UNION ALL
							(SELECT hdrname,bphid FROM bill_patient_header 
								WHERE bphid in(SELECT DISTINCT bphid FROM bill_patient_row WHERE regpid = ".$regpid." AND COALESCE(is_paket,FALSE) <> 't' )
								ORDER BY hdrname)
							UNION ALL
							(SELECT 'Semua Biaya OK' as hdrname,131 as bphid)";
		}
		else
		{
			$sql = "(select '[".$base->getLang('Semua')."]' as hdrname,0 as bphid)
							UNION ALL
							(SELECT hdrname,bphid FROM bill_patient_header 
								WHERE bphid in(SELECT DISTINCT bphid FROM bill_patient_row WHERE regpid = ".$regpid." AND COALESCE(is_paket,FALSE) <> 't' )
								ORDER BY hdrname)
							";
		}
	
		$rs_bphid = $base->dbQuery($sql);
		$cb_bphid = $rs_bphid->getMenu2('cb_bphid',0,false,false,0,'onChange="changeBiayaPelayanan(this.value,0);" id="cb_bphid" multiple="multiple" class="textbox"');
		
					$sql_resep = "select aa.no_resep, (aa.kode_trans||'|'||aa.id) as kode_trans
												from (
													SELECT DISTINCT c.no_resep,c.kode_trans,0 id, a.bpid,a.regpid
													FROM bill_patient_row a
															JOIN transaksi_d b ON (a.bill_id=b.kode_trans_d)
															JOIN transaksi c ON (b.kode_trans = c.kode_trans)
													WHERE a.bphid IN (40,16) AND a.regpid=$regpid
													UNION
													SELECT DISTINCT b.reff_code as no_resep, b.gltid as kode_trans,1 id, a.bpid,a.regpid
													FROM bill_patient_row a
															JOIN gl_trans b ON (a.bill_id=b.gltid AND  b.gttid=55)
													WHERE a.bphid IN (40,16) AND a.regpid=$regpid
												) aa
												where aa.bpid is null
												order by aa.id,aa.no_resep";
					$rs_resep = $base->dbQuery($sql_resep);
					$cb_resep = $rs_resep->getMenu2('kode_trans','',true,false,0,'onChange="changeBiayaPelayanan(bill.cb_bphid.value,this);" id="kode_trans" style="display:none;"');
			
		$inap = $base->dbGetOne("select is_inpatient FROM regpatient WHERE regpid='".$regpid."'");

		// FT-227008-TC93156-CR_2420_-_Fitur_Billing_Inhealth[AI] START
		// FT-243382-TC103806-CR_2481_-_Billing_Inhealth[AI] START
		// cek penjamin pertama & penjamin COB
		$is_penjamin_inhealt = $this->is_penjamin_inhealt($base, $regpid);
		// FT-243382-TC103806-CR_2481_-_Billing_Inhealth[AI] END
		$param_is_inhealt = $is_penjamin_inhealt ? '&is_inhealt=t' : '';
		// FT-227008-TC93156-CR_2420_-_Fitur_Billing_Inhealth[AI] END

		// if($inap=='t')
			$bill_patient = '<input type="button" name="Button" value="'.$base->getLang('Tagihan Sementara').'" class="btn btn-small btn-default"
			onClick="NewWindow(\'print.php?mod=kasir_lihat_tagihan&regpid='.$regpid.'&pid='.$pid.$param_is_inhealt.'&'.MYSID.'\',\'edit_tanggal\',800,600,\'yes\');">';
			
		$cek_merge = $base->dbgetone("SELECT COALESCE(from_regpid,0) FROM bill_patient_row WHERE regpid = ".$regpid." AND COALESCE(from_regpid,0)<>0 LIMIT 1");
		if($cek_merge > 0)
		{
			$tpl->assign(array(
			'CANCEL_MERGE_BILL' => '<input type="button" value="Cancel '.$base->getLang('Merge Bill').'" class="btn btn-small btn-default" 
									onclick="alert(\'Cancel Merge Bill?\');NewWindow(\'?mod=auth_cancel_merge_bill&regpid='.$regpid.'&'.MYSID.'\',\'edit_penjamin\',800,300,\'yes\');">',
			));
		}
		else
		{
			$tpl->assign(array(
			'CANCEL_MERGE_BILL' => '',
			));
		}         
		$edit_tgl_butt = '<input type="button" name="Button" value="Edit '.$base->getLang('Tanggal').'" class="btn btn-small btn-default" 
				onClick="NewWindow(\'?mod=bill_list_tanggal&pid='.$pid.'&regpid='.$regpid.'&'.MYSID.'\',\'edit_tanggal\',800,600,\'yes\');">&nbsp;';
		
		$edit_penjamin = '<input type="button" value="Edit '.$base->getLang('Penjamin').'" class="btn btn-small btn-default" 
							onclick="alert(\'Edit Penjamin?\');NewWindow(\'?mod=auth_edit_penjamin&regpid='.$regpid.'&'.MYSID.'\',\'edit_penjamin\',900,600,\'yes\');">';
		 
		if ($myifirm_id == 0)
		{
				$tpl->assign('block_jaminan_kelas', '<input type="hidden" name="jkid" value="">');
		}
		else
		{
				$tpl->assign('hide_penjamin', '');
		}
			
		//checking untuk administrasi_rawat inap
		$cek1 = $base->dbGetOne("SELECT 1 FROM regpatient WHERE regpid={$regpid} AND is_discharged='t' AND is_inpatient='t' ");
		$cek2 = $base->dbGetOne("SELECT 0 FROM bill_patient_row WHERE regpid={$regpid} AND bphid=24 AND bill_id=0");
		//	$cek5 = $base->dbgetone("SELECT 1 FROM regpatient WHERE regpid = $regpid AND is_discharged != 't' AND current_dept_nr = 26");
	
		// yg ODC di samain aja dengan RAWAT JALAN
		$cek_odc = $base->dbGetOne("SELECT 1 FROM regpatient WHERE regpid={$regpid} AND is_inpatient='f' AND current_dept_nr=26 ");	
	
		// checking untuk materai
		$cek3 = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'menggunakan_biaya_materai' ");
		$cek4 = $base->dbGetOne("SELECT 1 FROM bill_patient_row WHERE regpid={$regpid} AND bphid=24 AND bill_id<>0 AND description = 'Materai' ");
		//$cek4 = $base->dbGetOne("SELECT 1 FROM bill_patient_row WHERE regpid={$regpid} AND bphid=24 AND bill_id=1 AND title = 'materai' ");	
	
		// ucok : jenis dijamin
		$obj_persen_dijamin = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'obj_persen_dijamin'");
		if($obj_persen_dijamin=='') $obj_persen_dijamin = 'total_harga';	

		//B : membership by cv 10 june 2015 
		$sql_membership = "SELECT a.mpid,b.code, b.member_name, a.membership_no, a.mid , a.description
													, TO_CHAR(a.dtstart,'YYYY-MM-DD') as tgl_start, TO_CHAR(a.dtend,'YYYY-MM-DD') as tgl_end	
													, a.create_id, get_name(a.create_id) as user, TO_CHAR(a.create_time,'YYYY-MM-DD') as create_time
												FROM membership_person a, membership b WHERE a.mid=b.mid AND a.pid={$pid}  AND date(a.dtend) >= date(now())";
		$rs_membership = $base->dbquery($sql_membership);
	
		$vmember = $tdk_usg = $chkfree1 = $chkfree2 = $chkfree3 = $disfree1 = $disfree2 = $disfree3 = "";
		if(!$rs_membership->EOF) {
			$memcode = $rs_membership->fields['code'].$this->get_admit_key($rs_membership->fields['membership_no']);
			$vmember = $rs_membership->fields['member_name'] . ' (' . $memcode . ')';

			$tdk_usg = $base->dbGetOne("SELECT bprid AS tdk
																	FROM bill_patient_row a, patient_tindakan b, poly_tdk_list c
																	WHERE b.ptid=a.bill_id AND c.ptiid=b.ptiid AND a.bphid=3 AND a.regpid={$this->get_var('regpid')} 
																		AND c.tdkcode=(SELECT data FROM configs_rs WHERE confname = 'code_tdk_member_gfcc')");
			$cek_disc = $base->dbGetOne("SELECT COUNT(hdmid) AS jml FROM history_disc_member WHERE mytype=1 AND pid=".$pid);
			$cek_disc2 = $base->dbGetOne("SELECT 'ada' AS jml FROM history_disc_member WHERE mytype=1 AND regpid=".$this->get_var('regpid'));

			if ($cek_disc==1) {
				$chkfree1 = "checked=checked";
				$chkfree2 = "";
				$chkfree3 = "";

				if ($cek_disc2=='ada') {
						$disfree1 = "";
						$disfree2 = "disabled=disabled";
						$disfree3 = "disabled=disabled";
				}else{
						$disfree1 = "disabled=disabled";
						$disfree2 = "";
						$disfree3 = "disabled=disabled";
				}
			}else if ($cek_disc==2) {
				$chkfree1 = "checked=checked";
				$chkfree2 = "checked=checked";
				$chkfree3 = "";

				if ($cek_disc2=='ada') {
						$disfree1 = "disabled=disabled";
						$disfree2 = "";
						$disfree3 = "disabled=disabled";
				}else{
						$disfree1 = "disabled=disabled";
						$disfree2 = "disabled=disabled";
						$disfree3 = "";
				}
			}else if ($cek_disc==3) {
				$chkfree1 = "checked=checked";
				$chkfree2 = "checked=checked";
				$chkfree3 = "checked=checked";

				if ($cek_disc2=='ada') {
						$disfree1 = "disabled=disabled";
						$disfree2 = "disabled=disabled";
						$disfree3 = "";
				}else{
						$disfree1 = "disabled=disabled";
						$disfree2 = "disabled=disabled";
						$disfree3 = "disabled=disabled";
				}
			}else{
				$chkfree1 = "";
				$chkfree2 = "";
				$chkfree3 = "";

				$disfree1 = "";
				$disfree2 = "disabled=disabled";
				$disfree3 = "disabled=disabled";
			}
		}
		//E : membership by cv 10 june 2015 

		//S: ABVS Second Lock By Rahmat 14 September 2015
		$chk_abvs = "";
		$chk_SL = $base->dbGetOne("SELECT 'ada' FROM second_lock_abvs WHERE is_second_lock IS TRUE AND is_use IS FALSE AND pid=".$pid);
		if ($chk_SL=='ada') {
				$chk_id = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='tindakan_avbs_free_usg'");
				$cek_bill = $base->dbGetOne("SELECT COUNT(bprid) bprid FROM bill_patient_row WHERE bphid=5 AND base_id=$chk_id AND regpid=".$this->get_var('regpid'));

				if ($cek_bill <> 0) {
						$disp_avbs = "";

						$cek_disc = $base->dbGetOne("SELECT 'ada' FROM history_disc_abvs WHERE mytype=1 AND regpid=".$this->get_var('regpid'));
						if ($cek_disc=='ada')
								$chk_abvs = "checked";
				}else{
						$disp_avbs = "none;";
						$chk_id = 0;
				}
		}else{
				$disp_avbs = "none;";
				$chk_id = 0;
		}
		//E: ABVS Second Lock By Rahmat 14 September 2015
		
		if($inap=='t')
			$bill_patient_tmp = '<input type="button" name="Button" value="'.$base->getLang('Perbandingan Harga Kelas').'" class="btn btn-small btn-default" 
											onClick="NewWindow(\'?mod=kasir_nh&cmd=preview_bill_ratio&regpid='.$regpid.'&pid='.$pid.'&'.MYSID.'\',\'edit_tanggal\',800,600,\'yes\');">';

		 loadclass('modules.kasir');
        $ks = new kasir($base,'_dummy'); 

        $get_tag = $ks->sub_preview_tagihan_data($base,$regpid,$pid);

        # setup723, setup combobox obat23
        $ifirm_bpjs_obat = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs_obat'");
        if ( $ifirm_bpjs_obat )
        {
            $cek = $base->dbGetOne("SELECT riid FROM regpatient_insurance WHERE regpid = $regpid AND ifirm_id = $ifirm_bpjs_obat");
            if ( $cek )
            {
                $s = "SELECT 'Hilangkan Billing Obat 23', '0'
                       UNION ALL
                      SELECT 'Munculkan Billing Obat 23', '1'";
                $r = $base->dbQuery($s);
                $cb_obat23 = $r->getMenu2('cb_obat23','0',false,0,false,'id="cb_obat23" onChange="show_hide_obat23(this.value);"');
            }
            else
            {
                $cb_obat23 = '';
            }
        }

		$edit_prioritas = '';
		$cek_billed = $base->dbgetone("SELECT count(bpid) FROM bill_patient_row WHERE old_regpid IS NOT NULL AND regpid=".$regpid);
		if (empty($cek_billed)) {
			$myhcid = $base->dbGetOne("SELECT get_effective_hcid(0, $regpid)");
			$edit_prioritas = '<input type="button" value="'.$base->getLang('Edit Status Prioritas').'" class="btn btn-small btn-default" 
				onclick="if (confirm(\'Edit Status Prioritas?\')) popFullScreen2(\'index.php?mod=act_auth_edit_kelas&act=edit_prioritas&myhcid='.$myhcid.'&regpid='.$regpid.'&'.MYSID.'\', \'edit_prioritas\');" />';
		}

		$disc_type = $base->dbGetOne("SELECT DISTINCT(d.discount_type)
				FROM regpatient a
				LEFT JOIN promo_rules d ON a.plid = d.plid
				WHERE a.regpid = $regpid
				ORDER BY d.discount_type ASC");

	
		$cek_foc = $base->dbGetOne("SELECT count(bprid) FROM bill_patient_row WHERE regpid = $regpid AND bill_type = 'f'");

		$dnotes = '';
		$disc_rd = '';
		if($disc_type == 'd'){
			$disc_rd = 'readonly';
			$dnotes = "DISCOUNT PKS";	
		}else if($cek_foc > 0){
			$disc_rd = 'readonly';
			$dnotes = 'FOC DOKTER';
		}

		$tpl->assign(array(
            'CB_OBAT23'     => $cb_obat23, # setup723
			'mod'   			         => $this->get_var('mod'),
			'cmd'   			         => 'view_bill_data',
			'regpid' 			         => $this->get_var('regpid'),
			'pid'   			         => $pid,
			'ALLOWSAVEBILL'		     => ($is_inpatient=='t') ? (($cek1 > 0) ? 't' : 'f') : 't',
			'BPHIDPARTIAL'		     => $base->dbgetone("SELECT data FROM configs_rs WHERE confname='bphid_partial_bill'"),
			'ifirm_id'			       => $myifirm_id,
			'jkid'  			         => $jkid,
			'JKELAS'    		       => $rsk->getMenu2('jkid',$jkid,false,false,0,'onChange="bill.action=\'\'; bill.submit();" id="jkid" class="textbox"'),
			'SID'   			         => MYSID,
			'PASIEN_DIJAMIN' 	     => ($myifirm_id <> 0 && $ins_pay_type == 0) ? 'true' : 'false',
			'OBJ_JENIS_DIJAMIN'	   => $obj_persen_dijamin,
			'SELECT_BPHID' 		     => $cb_bphid,
      'SELECT_RESEP' 		=> $cb_resep,
			'BILL_PATIENT' 		     => $bill_patient,
			'EDIT_PENJAMIN' 	     => $edit_penjamin,
			'EDIT_PRIORITAS'	     => ($is_inpatient != 't') ? $edit_prioritas : '',
			'EDIT_TANGGAL'		     => $edit_tgl_butt,
			// 'INSERT_ADM_RANAP'  => (($cek1 == 1 or $cek5 == 1) && $cek2 != 1) ? 'true' : 'false', // cek pasien udah pulang atau belum, cek udah ada di bill sebelumnya
			'INSERT_ADM_RANAP'     => (($cek1 == 1 || $cek_odc == 1) && $cek2 != 1) ? 'true' : 'false', // cek pasien udah pulang atau belum, cek udah ada di bill sebelumnya	
            'IS_AKTIF_JASA'     => ($base->dbGetone("SELECT data FROM configs_rs WHERE confname = 'is_aktif_jasa_keperawatan'")  == 't' ) ? 't' : 'f', //cek config
			'INSERT_ADM_JASA'     => (($cek1 == 1 || $cek_odc == 1) && $cek2 != 1) ? 'true' : 'false', // cek pasien udah pulang atau belum, cek udah ada di bill sebelumnya
			'INSERT_MATERAI'	     => ($cek1 == 1 && $cek3 == 't' && $cek4 != 1) ? 'true' : 'false', // cek pasien udah pulang atau belum, cek konfig, cek udah ada di bill sebelumnya

			//B : membership by cv 10 june 2015 
			'DISP_MBR'             => $rs_membership->fields['mpid'] ? '' : 'none',

			'DISP_MBR2'            => ($rs_membership->fields['mpid'] && $tdk_usg!='') ? '' : 'none',
			'TDK_MEMBER'           => ($tdk_usg=='') ? 0 : $tdk_usg,
			'CHKFREE1'    	       => $chkfree1,
			'CHKFREE2'    	       => $chkfree2,
			'CHKFREE3'    	       => $chkfree3,

			'DISFREE1'    	       => $disfree1,
			'DISFREE2'    	       => $disfree2,
			'DISFREE3'    	       => $disfree3,

			'VMEMBER'		           => $vmember,
			'VMEMCODE'		         => $memcode,
			'VMEMBERDESC'          => ($rs_membership->fields['description'])? "<br/>".$rs_membership->fields['description'] : '',
			//E : membership by cv 10 june 2015

			'KASIR_ID'             => $_SESSION['userdata']->pid,

			//S: ABVS Second Lock By Rahmat 14 September 2015
			'VDISPSL'              => $disp_avbs,
			'CHK_ABVS'             => $chk_abvs,
			'ID_ABVS'              => $chk_id,
			//E: ABVS Second Lock By Rahmat 14 September 2015
			'JPASIEN'              => ($is_inpatient=='t')? 't' : 'f',//add cv 300115
			'BILL_PATIENT_TMP'     => $bill_patient_tmp,//add cv 020915
			'VNOM_PLAFON'		   => ($base->dbGetone("SELECT COALESCE(tarif_cbg,0) FROM history_cbg WHERE regpid = ".$regpid) >0) ? $this->format_money($base,$base->dbGetone("SELECT COALESCE(tarif_cbg,0) FROM history_cbg WHERE regpid = ".$regpid)):0,	
			'VNOM_TAG'		       => $this->format_money($base,$get_tag),
			//'BTN_REG_MERGE' => $base->dbGetone("SELECT 'btn-danger' FROM regpatient a INNER JOIN bill_patient_row b ON a.regpid = b.regpid WHERE a.regpid NOT IN ({$regpid}) AND pid = $pid HAVING COUNT (DISTINCT a.regpid) > 0") ?: 'btn-default',
			'DISP_REG_MERGE' => ($this->S['userdata']->pid == 1) ? '' : 'hidden',
			'DISC_NOTES'           => ($dnotes != '') ? $dnotes : $this->get_var('disc_notes'),
			'DISC_RD'	=> $disc_rd,
		));

		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_get_sel_resep($base) /*{{{*/
	{
		$bphid = $this->get_var('bphid');
		$regpid = $this->get_var('regpid');
		$kode_trans = $this->get_var('kode_trans');
		
		$sel_resep = "<select id='kode_trans' onchange='changeBiayaPelayanan(bill.cb_bphid.value,this);' name='kode_trans'>";
		$sel_resep .= "<option></option>";
		
		if($bphid!='' && $regpid!='') {
			$sql_resep = "select aa.no_resep, (aa.kode_trans||'|'||aa.id) as kode_trans
										from (
											SELECT DISTINCT c.no_resep,c.kode_trans,0 id, a.bpid,a.regpid
											FROM bill_patient_row a
													JOIN transaksi_d b ON (a.bill_id=b.kode_trans_d)
													JOIN transaksi c ON (b.kode_trans = c.kode_trans)
											WHERE a.bphid = $bphid AND a.regpid=$regpid
											UNION
											SELECT DISTINCT b.reff_code as no_resep, b.gltid as kode_trans,1 id, a.bpid,a.regpid
											FROM bill_patient_row a
													JOIN gl_trans b ON (a.bill_id=b.gltid AND  b.gttid=55)
											WHERE a.bphid = $bphid AND a.regpid=$regpid
										) aa
										where aa.bpid is null
										order by aa.id,aa.no_resep";
			$rs_resep = $base->dbQuery($sql_resep);
			
			while(!$rs_resep->EOF) {
				$selected = ($kode_trans ==$rs_resep->fields['kode_trans']) ? " selected='selected' " : "";
				$sel_resep .= "<option $selected value='{$rs_resep->fields['kode_trans']}'>{$rs_resep->fields['no_resep']}</option>";
				$rs_resep->moveNext();
			}
		}
		
		$sel_resep .= "</select>";
		
		die($sel_resep);
	} /*}}}*/
    
    function sub_view_bill_data($base)/*{{{*/
    {
//       	 if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;
        $tpl = $base->_get_tpl('view_bill_xml.html');
        $tpl->defineDynamicBlock(array('row','head'));
		
		// ucok : jenis dijamin
        $obj_persen_dijamin = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'obj_persen_dijamin'");
		if($obj_persen_dijamin=='') $obj_persen_dijamin = 'total_harga';		
		
        $pid = $this->get_var('pid');
        $regpid = $this->get_var('regpid');

		if($pid=='') $pid = $base->dbgetone("SELECT pid FROM regpatient WHERE regpid = ".$regpid);

		$jkid_bpr = $base->dbgetone("SELECT max(jkid) FROM bill_patient_row WHERE regpid = ".$regpid);
		
        $jkid = $this->get_var('jkid',$jkid_bpr);       
		
        $bphid = $this->get_var('bphid');
       	$list_bprid = $this->get_var('list_bprid',0); 
        //variabel dari set discount
        $from_set_disc = $this->get_var('from_set_disc',0);
        $set_disc_type = $this->get_var('set_disc_type', 'disc_total');
        $bphid_sel = $this->get_var('bphid_sel',0);
        $bphid_all = $this->get_var('bphid_all');
        if($bphid_all){
          $bphid_sel = $bphid_all;
        }
        $kode_trans_sel = $this->get_var('kode_trans_sel');
        
        $bphid_arr = explode(",",$bphid);
        $bphid_arr = array_filter($bphid_arr);
        $bphid_str = implode(",",$bphid_arr);
        
        $bill_type_get = explode(",",$this->get_var('bill_type'));
        $discount_p_get = explode(",",$this->get_var('diskon_persen'));
        $dijamin_p_get = explode(",",$this->get_var('jamin_persen'));
        $wajib_p_get = explode(",",$this->get_var('wajib_persen'));
        //--

		// Simpan history bphid mana yang menggunakan diskon
		//$this->saveAuthHistoryByRegpid($base, $regpid, $bphid);
        
		$disc_ket = array();
		$disc_ket['f'] = " [Disc. Dr]";
		$disc_ket['s'] = " [Disc. RS]";
		$disc_ket['d'] = " [Discount]";
		$disc_ket['n'] = "";
		// FT-227527-TC92142-Discount_Bertingkat[AI] START
		$disc_ket['c'] = " [Discount Campuran]";
		// FT-227527-TC92142-Discount_Bertingkat[AI] END
        
        
        $posStart = $this->get_var('posStart', 0);
        $count = $this->get_var('count', 20);
        
        # setup723, parameter munculkan / hilangkan billing obat 23
        $filter_obat23 = $this->get_var('filter_obat23', '0');
        
        $this->_fill_static_bill($base,$tpl,$regpid);
        
        $sqlp = "SELECT ifirm_id,is_inpatient,ins_pay_type,is_check_paket FROM regpatient WHERE regpid=$regpid";
        $rsr = $base->dbquery($sqlp);
        $myifirm_id = $rsr->fields['ifirm_id'];
        $is_inpatient = $rsr->fields['is_inpatient'];
        $ins_pay_type = $rsr->fields['ins_pay_type'];
				 
		// kalo tipenya jaminan sejumlah uang, kolom2 jaminan tidak bisa di edit
		if($ins_pay_type==0) $editable_dijamin = "edn";
		else $editable_dijamin = "ro";
		
        $tpl->assign(array(
            'VEDITABLE_DIJAMIN' => $editable_dijamin,
		));
		
		$is_use_skb = $base->dbgetone("SELECT is_use_skb($regpid)");
				
        $hcid = $base->dbGetOne("SELECT a.hcid FROM   vhotel_bed a, regpatient b WHERE  a.hbid = b.current_bed_nr AND b.regpid=".$regpid);
						
        if($myifirm_id == '') $myifirm_id = 0;
        
		// kalau untuk paket, detailnya dari header lain juga harus muncul (karena sepaket, ngga boleh di pisah) cek header kepalanya
		if($bphid_sel== '32' || $bphid_sel == '31')
		{
			$addsql = " AND (CASE WHEN a.COALESCE(is_paket,FALSE) IS NOT TRUE AND a.ppid IS NULL THEN
							  		a.bphid={$bphid_sel} 
							  ELSE
							 		(SELECT z.bphid FROM bill_patient_row z WHERE a.ppid = z.bill_id AND z.bphid IN (31,32) AND z.regpid = ".$regpid.") = {$bphid_sel}
							 END) ";
		}
		else
		{
			if($bphid_sel =='131')
			{
				$addsql = " AND a.bphid in (9,10,12,29,11) ";
			}
			else
			{

        	$addsql = ($bphid_sel <> 0) ? " AND a.bphid IN({$bphid_sel})  AND COALESCE(is_paket,FALSE) <> 't' " : "";
					
					if(($bphid_sel=='16' || $bphid_sel=='40') && ($kode_trans_sel !='' || $kode_trans_sel !='0')) {
						$kode_trans_sel2 = explode('|',$kode_trans_sel);
						if($kode_trans_sel2[1] == '0')
							$addsql .= " AND x.kode_trans = {$kode_trans_sel2[0]}";
						else if($kode_trans_sel2[1] == '1')
							$addsql .= " AND a.bill_id = {$kode_trans_sel2[0]}";
						else
							$addsql .= "";
					}
			}
		}		// END - kalau untuk paket, detailnya dari header lain juga harus muncul (karena sepaket, ngga boleh di pisah) cek header kepalanya
				
        if($from_set_disc == 1) $addsql .= "AND COALESCE(a.is_paid,'f')='f' AND a.bphid IN ({$bphid_str})";
        
		if($jkid=='' || $jkid=='0') // bukan selisih kelas
		{
			$sqltarifkelas = " 0 ";
		}
		else // selisih kelas
		{		
			
			$sqltarifkelas = "(CASE WHEN a.numcount > 0 OR (a.numcount < 0 AND a.bphid NOT IN (16,40))  THEN  -- untuk selisih kelas jaminan
									get_bill_price_braw(a.bphid, a.bill_id, $jkid, a.title, $myifirm_id, a.bphid_type, (SELECT i.ttid FROM person i WHERE i.pid=a.doctor_id), COALESCE(e.fgid,1), a.input_date, a.regpid) 
							 ELSE
									get_bill_price_braw(a.bphid, (SELECT bill_id FROM bill_patient_row WHERE bprid = a.retur_bprid), $jkid, a.title, $myifirm_id, a.bphid_type, (SELECT i.ttid FROM person i WHERE i.pid=a.doctor_id), COALESCE(e.fgid,1), a.input_date, a.regpid) 
							 END) * a.numcount";
		}

        # setup723, add condition untuk filter obat23
        if ( $filter_obat23 == '1' )
        {
            $addsql .= " AND a.status_obat = 1 ";
        }
        else
        {
            $addsql .= " AND a.status_obat IS NULL ";
        }
				if($list_bprid != '0'){
          $addbprid = " AND a.bprid IN ($list_bprid)";
        }
				
        $sql = "SELECT a.*, c.ifirm_id, b.hdrname, b.tblname, b.fldname, b.is_show
                    , $sqltarifkelas  AS tarifkelas 
                    , (CASE WHEN a.bphid = 16 THEN 't' ELSE NULL END) AS must_show
                    , (CASE WHEN a.bphid IN (16, 29) THEN x.is_dijamin ELSE a.is_dijamin END) AS is_dijamin
                    , (SELECT j.tarif_tdk FROM poly_tdk_tarif j WHERE j.pttid = d.pttid) AS tarif_awal
                    , d.is_subspecialist, TO_CHAR(a.input_date, 'DD Mon YYYY HH24:MI:SS') AS input_date
                    , y.kode_golongan
                    -- , (CASE WHEN c.ifirm_id IS NOT NULL THEN TRUE ELSE FALSE END) as is_dijamin
                    -- , (CASE WHEN a.bphid=16 OR a.bphid=29 THEN x.is_dijamin ELSE (CASE WHEN c.ifirm_id IS NOT NULL THEN TRUE ELSE FALSE END) END) as is_dijamin
                    , a.plid AS bpr_plid, c.plid AS regpid_plid, d.did, a.base_id
    			FROM bill_patient_row a
                JOIN bill_patient_header b ON (CASE WHEN a.bphid_assign > 0 THEN a.bphid_assign ELSE a.bphid END) = b.bphid
                JOIN regpatient c ON c.regpid = a.regpid
				LEFT JOIN insurance_firm e ON c.ifirm_id = e.ifirm_id
				LEFT JOIN transaksi_d x ON a.bill_id = x.kode_trans_d
				LEFT JOIN (
                    SELECT b.kode_brg, a.kode_golongan
					FROM mst_barang b, mst_golongan a
					WHERE a.kode_golongan = b.kode_golbrg
                        AND (
                            LOWER(a.golongan) LIKE '%vitamin%'
                            OR LOWER(a.golongan) LIKE '%suplemen%'
                            OR LOWER(a.golongan) LIKE '%supplemen%'
                            OR LOWER(a.golongan) LIKE '%vaksin%'
                            OR LOWER(a.golongan) LIKE '%vaccine%'
                        )
                ) y ON x.kode_brg = y.kode_brg
				-- LEFT JOIN patient_tindakan d ON c.regpid = d.regpid AND a.bill_id = d.ptid AND a.bphid = 3
                LEFT JOIN patient_tindakan d ON (CASE WHEN a.from_regpid::INTEGER > 0 THEN a.from_regpid  WHEN a.old_regpid::INTEGER > 0 THEN a.old_regpid ELSE c.regpid END) = d.regpid AND a.bill_id = d.ptid AND a.bphid = 3
    			WHERE a.bpid ISNULL AND a.is_billed = 'f' AND a.parent_bprid ISNULL AND a.regpid = $regpid
                    AND COALESCE(a.is_paid, 'f') = 'f' $addsql $addbprid
                ORDER BY b.no_urut, a.input_date, a.bprid";

        //if($_SESSION['userdata']->pid==1)echo '<pre>'.$sql.'</pre>';		
        $rs = $base->dbQuery($sql);
		
        if($rs->EOF)
            $tpl->assign('row', '');
        
        if($from_set_disc == 1)
            $tpl->assign('head','');
        
        while(!$rs->EOF)
        {			
            $plid = $rs->fields['bpr_plid'];
			if($plid > 0)
				$promotxt	= " [PROMO]";
					
            $numcount = $rs->fields['numcount'];
			
            $bill_type = $rs->fields['bill_type'];
            $cost_dr = $rs->fields['cost_dr'];
            $sales_rs = $rs->fields['sales_rs'];
            $total_harga = $rs->fields['amount'] + $rs->fields['potongan'] + $rs->fields['discount'];
									
    		$discount = $rs->fields['discount'];

        if ( $rs->fields['discount'] != 0 )
        {
          if ( $bill_type == 'f' ) $discount_p = $rs->fields['cost_dr_orig']==0 ? 0 : round($rs->fields['discount'] / $rs->fields['cost_dr_orig'] * 100, 2);
          else if ( $bill_type == 's' ) $discount_p = $rs->fields['sales_rs_orig']==0 ? 0 : round($rs->fields['discount'] / $rs->fields['sales_rs_orig'] * 100, 2);
          else $discount_p = $total_harga==0 ? 0 : round($rs->fields['discount'] / $total_harga * 100, 2);
        }
			
            $dijamin = 0;
            $is_retur = ($total_harga > 0) ? false : true;
			
			if($jkid != '')
			{
				$condition = (!$is_retur) ? $rs->fields['tarifkelas'] > $total_harga : $rs->fields['tarifkelas'] < $total_harga;			
				if($rs->fields['tarifkelas']==0 || $condition) 
					$rs->fields['tarifkelas'] = $total_harga;
			}
			else
				$rs->fields['tarifkelas'] = $total_harga;
			            
            if($rs->fields['sales_rs_orig'] == 0 && $rs->fields['cost_dr_orig'] == 0)
            {
                $rs->fields['sales_rs_orig'] = $total_harga;
                if($rs->fields['is_fix'] != 1 && $discount == 0) $sales_rs = $total_harga;
            }
            
            if($myifirm_id > 0 && $ins_pay_type == 0)
            {
                if($rs->fields['is_fix'] == 1)
                {
                    $dijamin = $rs->fields['potongan'];
                    $condition = (!$is_retur) ? ($rs->fields['tarifkelas'] > $total_harga) : ($rs->fields['tarifkelas'] < $total_harga);
					$dijamin_orig = ($condition) ? $total_harga : $rs->fields['tarifkelas'];
                }
                else if ( $rs->fields['status_obat'] == 1 ) /* setup723, jika obat 23 masukan ke wajib bayar, bukan yang dijamin */
                {
                    $dijamin_orig = 0;
                    $dijamin = 0;
                }
                else
                {
                    $dijamin_orig = $total_harga;
                    $dijamin = $total_harga-$discount;
                }
            }
			
            if($myifirm_id > 0 && $jkid != '' && $ins_pay_type == 0) //ini berlaku, jika dipilih jaminan kelas
			{
				if((($jkid != $hcid && $rs->fields['jkid'] == '') || $jkid != $rs->fields['jkid']))
				{	
					if($rs->fields['tarifkelas'] != 0 && $total_harga != 0)
					{
						$dijamin = $rs->fields['tarifkelas'];
						
						// untuk service atau dr jaga kamar inap yang ada toleransinya (kalo untuk kamar udah ada di fungsi get_bill_price_braw)
						if(($rs->fields['bphid'] == 15 || $rs->fields['bphid'] == 25) && floatval($rs->fields['title']) != 0)
						{
							$jml_hari = $rs->fields['numcount'] - 1 + floatval($rs->fields['title']);
							$dijamin = ($rs->fields['tarifkelas'] / $rs->fields['numcount']) * $jml_hari;
						}
					}				
					
					$condition1 = (!$is_retur) ? $dijamin > ($total_harga - $discount) && $total_harga > 0 : $dijamin < ($total_harga - $discount)&& $total_harga < 0;
					$condition2 =  (!$is_retur) ? $dijamin < ($total_harga - $discount)&& $total_harga < 0 : $dijamin > ($total_harga - $discount)&& $total_harga > 0;
					
					if( $condition1 )
					{
						$dijamin = $total_harga - $discount;
					}
					elseif( $condition2 )
					{
						$dijamin = $total_harga - $discount;
					}				
				}
			}
			
			// jika group perusahaan nya menggunakan sistem SKB			
			if($myifirm_id > 0 && $rs->fields['is_dijamin'] == 't' && $rs->fields['is_fix'] != 1 && $jkid == '') //ini berlaku, untuk jaminan dengan model skb
			{
				if($is_use_skb=='t')
				{
					// tidak berlaku untuk obat, operasi, persalinan
					if(!in_array($rs->fields['bphid'],array(9,10,11,12,14,16,40)))
					{
						$dijamin_orig = $rs->fields['skb_amount'];
						$dijamin = $rs->fields['skb_amount'];
						$dijamin_p = '';
					}
				}
			}
			
			//echo $myifirm_id.'::'.$rs->fields['is_dijamin'].'::'.$rs->fields['is_fix'].'<br>';

			if($myifirm_id > 0 && $rs->fields['is_dijamin'] == 'f' && $rs->fields['is_fix'] != 1) //ini berlaku, jika diluar tanggal jaminan
			{
				//echo 'masuk';
				$dijamin_orig	= '';
				$dijamin		= '';
				$dijamin_p		= '';
			}
			
            $discount_orig = $discount;
            
            $wajib_bayar = $total_harga - $discount - $dijamin;
            $wajib_bayar_orig = $total_harga - $discount - $dijamin;
			
			// diskon promo (untuk yang belum save draft)
			// FT-227527-TC92142-Discount_Bertingkat[AI] START
			// bill_type 'c' = diskon promo + diskon dr sudah digabung & disimpan lewat apiUpdateDisc, jangan dihitung ulang jadi promo murni
			if($rs->fields['regpid_plid'] != '' && $rs->fields['is_fix'] != 1 && $bill_type != 'c')
			// FT-227527-TC92142-Discount_Bertingkat[AI] END
			{
				$plid = $rs->fields['regpid_plid'];
				
				$myprice = ($wajib_bayar + $dijamin + $discount) / $numcount;
								
				//echo $rs->fields['bprid'].'::'.$rs->fields['bphid'].'::'.$rs->fields['description'].'<br>';
				//echo '$this->sub_get_diskon_promo($base,'.$rs->fields['plid'].','.$rs->fields['bphid'].','.$rs->fields['did'].','.$rs->fields['base_id'].','.$myprice.');<br>';
			  if( $rs->fields['bphid'] != 17)	{
   				 $mypromodiscount = $this->sub_get_diskon_promo($base, $plid, $rs->fields['bphid'], $rs->fields['did'], $rs->fields['base_id'], $myprice);
        } else {
           $mypromodiscount = 0;
				}
				
				if($myprice==0) $mypromodiscount  = 0;
				
				//$this->myprint_r($mydiscount);		
								
				$bill_type 	= $mypromodiscount['disc_type'];
								
				if($bill_type!='') 
				{					
					$promotxt	= " [PROMO]";
					$discount_p = $mypromodiscount['discount_percent'];
					$discount 	= $mypromodiscount['discount_amount'];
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
							
					$cost_dr = $rs->fields['cost_dr_orig'] - $discount;
					$sales_rs = $rs->fields['sales_rs_orig'];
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
							
					$cost_dr = $rs->fields['cost_dr_orig'];
					$sales_rs = $rs->fields['sales_rs_orig'] - $discount;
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
							
					$sales_rs = $rs->fields['sales_rs_orig'] - ($discount_p*($rs->fields['sales_rs_orig'])/100);
					$cost_dr = $rs->fields['cost_dr_orig'] - ($discount_p*($rs->fields['cost_dr_orig'])/100);
				}

				$discount = round($discount,0);
				
				//$dijamin 	= (1 - ($discount_p/100)) * $dijamin;
				//$wajib_bayar 	= (1 - ($discount_p/100)) * $wajib_bayar;

				if($dijamin!=0)
					$dijamin = $total_harga - $discount;
				else
					$wajib_bayar = $total_harga - $discount;
		
				// cek rounding .5
				if(round($total_harga,0) != round($dijamin,0) + round($wajib_bayar,0) + round($discount,0))
				{
					if(round($dijamin,0) != 0)
						$dijamin = round($dijamin,0) -1;
					
					// kalau masih sisa juga
					if(round($total_harga,0) != round($dijamin,0) + round($wajib_bayar,0) + round($discount,0) && round($wajib_bayar,0) !=0)
						$wajib_bayar = round($wajib_bayar,0) -1;
				}
		
				// kalau tidak ada diskon
				if($discount==0)
				{
					$bill_type = "n";	
					$promotxt = "";
					$discount_p = "";
					$discount = "";
					$sales_rs = $rs->fields['sales_rs_orig'];
					$cost_dr = $rs->fields['cost_dr_orig'];
					$plid = "";
				}
								
				//echo 'dijamin:'.$dijamin.'::wajib:'.$wajib_bayar.'::'.$discount_p.'::'.$discount.'::'.$sales_rs.'::'.$cost_dr.'<br>';
			}
			// END - diskon promo (untuk yang belum save draft)
						
			// untuk yang dari tombol set diskon
            // BG-245872-TC105634-jurnal_diskon_campuran[AI] START
            // baris diskon campuran ('c') diatur dari modul pasien, tidak boleh ditimpa set diskon kasir
            if($from_set_disc == 1 && $total_harga != 0 && $bill_type != 'c')
            // BG-245872-TC105634-jurnal_diskon_campuran[AI] END
            {
                if($set_disc_type == 'disc_total')
                {
                    if($bill_type_get[$rs->fields['bphid']] != '')
                        $bill_type = $bill_type_get[$rs->fields['bphid']];
                    
                    $dijamin_p = $dijamin_p_get[$rs->fields['bphid']];
                    $dijamin = $dijamin_orig;
                    $wajib_bayar = $total_harga - $discount - $dijamin;
                
                    $wajib_bayar_p = 0;
					    				
                    if($bill_type_get[$rs->fields['bphid']] != '')
                    {
                    	$discount_p = $discount_p_get[$rs->fields['bphid']];
						
                        if($bill_type == 'f')  // dr
                        {
                            $discount = ($discount_p == '') ? $rs->fields['cost_dr_orig'] : $discount_p*$rs->fields['cost_dr_orig']/100;
                            $cost_dr = ($discount_p == '') ? 0 : $rs->fields['cost_dr_orig'] - $discount;
							//yang gak didiscount dibalikin lagi ke awal hanya untuk yang set discount all
                            $sales_rs = $rs->fields['sales_rs_orig'];
                        }
                        else if($bill_type == 's')  // rs
                        {
                            $discount = ($discount_p == '') ? $rs->fields['sales_rs_orig'] : $discount_p*$rs->fields['sales_rs_orig']/100;
                            $sales_rs = ($discount_p == '') ? 0 : $rs->fields['sales_rs_orig'] - $discount;   
							//yang gak didiscount dibalikin lagi ke awal hanya untuk yang set discount all
                            $cost_dr = $rs->fields['cost_dr_orig'];
                        }
                        else if($bill_type == 'd') // all
                        {
                            $discount = ($discount_p == '') ? $rs->fields['sales_rs_orig']+$rs->fields['cost_dr_orig'] : $discount_p*($rs->fields['sales_rs_orig']+$rs->fields['cost_dr_orig'])/100;
                            $sales_rs = ($discount_p == '') ? 0 : $rs->fields['sales_rs_orig'] - ($discount_p*($rs->fields['sales_rs_orig'])/100);
                            $cost_dr = ($discount_p == '') ? 0 : $rs->fields['cost_dr_orig'] - ($discount_p*($rs->fields['cost_dr_orig'])/100);
                        }
                        else if($bill_type == 'n')
                        {
                            $discount = 0;
                            $cost_dr = $rs->fields['cost_dr_orig'];
                            $sales_rs = $rs->fields['sales_rs_orig'];
                        }
						
						// kalau ada set diskon, promonya dihilangkan
						$plid = '';
						$promotxt = '';
                    }			
                                        
                    $discount = round($discount);     	
					
					//  jenis dijamin
					if($obj_persen_dijamin=='total_harga')					
						$dijamin = ($dijamin_p == '') ? $dijamin : $dijamin_p*($total_harga)/100;
					else
						$dijamin = ($dijamin_p == '') ? $dijamin : $dijamin_p*($total_harga-$discount)/100;
					
    				$sisa_disc = $dijamin;  
    				if($discount == 0) $bill_type = 'n';
    									
                    if($bill_type != 'n' && $discount != 0)
                    {
                        $wajib_bayar = $total_harga - $discount - $dijamin;
    					
                        if($myifirm_id != 0 && $ins_pay_type == 0)
                        {
                        	$condition = (!$is_retur) ? ( $wajib_bayar < 0) : ($wajib_bayar > 0);
    						if($condition)
                            	$sisa_disc = $total_harga - $discount;
    							
                            $dijamin = $sisa_disc;
                        }
                    }  
                }
                else
                {
                    //untuk discount wajib bayar
                    $wajib_bayar = $total_harga-$dijamin-$discount;
                    $wajib_bayar_p = $wajib_p_get[$rs->fields['bphid']];
                    $discount_wajib = $wajib_bayar_p/100*$wajib_bayar;
                    $condition = (!$is_retur) ? ($discount_wajib > $sales_rs) : ($discount_wajib < $sales_rs);
                    if($condition)
                    {
                        $sales_rs = 0;
                        $cost_dr = $cost_dr - ($discount_wajib - $sales_rs);
                    }
                    else
                    {
                        $sales_rs -= $discount_wajib;
                    }
                    $discount += $discount_wajib;
                    //--    
                }
            }
			//echo 'total_harga : '.$total_harga.', dijamin : '.$potongan.', wajib_bayar : '.$wajib_bayar.', Harga_kelas : '.$rs->fields['tarifkelas'].'</br>';

            ++$i;

            if ($rs->fields['is_paket'] == 't')
            {
				if($rs->fields['ppid']!='')
            		$nama_paket = $base->dbGetone("SELECT b.paket_nama FROM paket_pasien a, paket_rawat b WHERE b.prid = a.prid AND a.ppid = ".$rs->fields['ppid']);

            	$cek_did = $base->dbGetone("SELECT current_dept_nr FROM regpatient WHERE regpid = ".$regpid);

            	if($cek_did==27)
            	{
            		$nama_paket = $base->dbGetone("SELECT paket_name FROM mcu_paket WHERE mpid = ".($base->dbGetone("SELECT mpid FROM mcu_pasien where regpid = ".$regpid)));
            	}
            	$ket_paket = " <b style='color:red;'>[Paket : ".$nama_paket."]</b>";
            }
            else
            	$ket_paket = "";

            $confirmed = ($rs->fields['is_confirmed'] == 't') ? "<img src='images/icons/approved.gif' style='width:12px; float:left; margin:2px;' /> " : "";

			$ket_diskon = ($bill_type!='n') ? '<font color="red"><b>'.$promotxt.' '.$disc_ket[$bill_type].'</b></font>' : '';

			$billing_description = $rs->fields['bphid_assign'] ? $rs->fields['description'] . '<i style="color:#f00;">[' . $base->getLang('Biaya Lain-lain').']</i>' : $rs->fields['description'];

            $tpl->assignDynamic('row', array(
				'NO'				=> $i,
				'ID'				=> $rs->fields['bprid'],
				'TGL'				=> $rs->fields['input_date'],
				'KET'				=> "<![CDATA[".iconv("UTF-8","UTF-8//IGNORE",$confirmed.$billing_description).$ket_paket.$ket_diskon."]]>",
				'UNIT'				=> floatval($rs->fields['numcount']),
				'THARGA'			=> $total_harga,
				'DISCOUNT_TYPE'		=> $bill_type,
				// BG-245872-TC105634-jurnal_diskon_campuran[AI] START
				'OPT_DISC_CAMPURAN'	=> ($bill_type == 'c') ? '<option value="c">Discount Campuran</option>' : '',
				// BG-245872-TC105634-jurnal_diskon_campuran[AI] END
				'DISCOUNT_P'		=> $discount_p, 
				'DISCOUNT_RP'		=> $discount,
				'DISCOUNT_RP_ORIG'	=> $discount_orig,
				'DIJAMIN_P'			=> $dijamin_p,
				'DIJAMIN'			=> $dijamin,
				'DIJAMIN_ORIG'		=> $dijamin_orig,
				'WAJIB'				=> $wajib_bayar,
				'WAJIB_ORIG'		=> $wajib_bayar_orig,
				'BPHEADER'			=> "<![CDATA[".iconv("UTF-8","UTF-8//IGNORE",$rs->fields['hdrname'])."]]>",
				'COST_DR'			=> $cost_dr,
				'SALES_RS'			=> $sales_rs,
				'COST_DR_ORIG'		=> $rs->fields['cost_dr_orig'],
				'SALES_RS_ORIG'		=> $rs->fields['sales_rs_orig'],
				'IS_PAKET'			=> $rs->fields['is_paket'],
				'TARIF_JKID'		=> $rs->fields['tarifkelas'],
				'DISC_WAJIB_BAYAR'	=> $wajib_bayar_p,
				'BPHID'				=> $rs->fields['bphid'],
				'FLAGCOLOR'			=> ($rs->fields['kode_golongan']!='') ? 'style="background-color : #FF9966;"' : ($rs->fields['status_obat']==1 ? 'style="background-color : #ffa9d5"' : ''), # setup723, row warna
				'PLID'				=> ($promotxt!='') ? $plid : '',
            ));
            
	    $tpl->parseConcatDynamic('row');
  	    $discount_p="";
            $rs->moveNext();
        }
        
        $tpl->assign(array(
            'TOTAL_COUNT' => $totalCount,
            'POS_START'   => $posStart,
            'COL_HIDE'  => ($myifirm_id == 0) ? 'hidden="true"' : '', 
        ));
        
        $this->tpl = $tpl;
        
    }/*}}}*/

    function sub_bill_act ($base) /*{{{*/
    {
	#if ($_SESSION['userdata']->pid == 1)  $base->db->debug = true;

        $bill_data = $this->get_var('billdata', array());

        $regpid = $this->get_var('regpid');
        $pid = $this->get_var('pid');
        $jkid = $this->get_var('jkid', 'NULL');

		if ($jkid < 0) $jkid = 'NULL'; // untuk yang ngga di pilih jaminan kelasnya

        $kasir = $_SESSION['userdata']->pid;
		$ifirm_id = $this->get_var('ifirm_id', 'NULL');

    // set coaid per penjamin untuk disimpan di table bill_patient
    if($ifirm_id > 0) 
    {
      $coaid_ar = $base->dbGetOne("SELECT coaid_ar FROM insurance_firm WHERE ifirm_id = ".$ifirm_id);
      if(!$coaid_ar) $coaid_ar = $base->dbGetOne("SELECT coaid FROM gl_coa WHERE default_account = 'C_RECEIVABLE_ACCT_COMPANY'");
    }
		$ifirm_id = $ifirm_id == 0 ? 'NULL' : $ifirm_id;

		$time = $base->db->dbtimestamp(time());
		$pasien_rawat_inap = $base->dbGetOne("SELECT is_inpatient FROM regpatient WHERE regpid = ".$regpid);
		$cek_dept = $base->dbGetOne("SELECT current_dept_nr FROM regpatient WHERE regpid = $regpid");
        $savedraft = $this->get_var('savedraft', 'f');
        $rounding = $this->get_var('rounding', 't');
		$cb_bphid = $this->get_var('cb_bphid');
        $sqli = array();
		$ok = true;

		//$hcid_exclusive = array();
		//if($pasien_rawat_inap == 't'){
		//	$hcid_exclusive = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'hcid_exclusive'");
		//	$ppn_exclusive = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ppn_exclusive'");
		//	$hcid_exclusive = explode(';', $hcid_exclusive);
		//}

        /* setup723, handling COA penjamin belum di set */
        
        if ( $ifirm_id && !$coaid_ar && $ifirm_id!='NULL' )
        {
            die('<script>alert("COA Penjamin belum diset!");window.location.replace("?mod=view_bill_controller&pid='.$pid.'&regpid='.$regpid.'");</script>');
        }

		$base->db->BeginTrans();
		//$lock_sql = "SELECT * FROM regpatient WHERE regpid = ".$regpid." FOR UPDATE";
        $lock_sql = "SELECT pg_advisory_xact_lock(".$regpid.",3)";
		$base->dbQuery($lock_sql);

        if ($savedraft != 't') // if save final
        {
	    $get_ifirm_bpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs'");
	    $arr_ifirm_bpjs = array_map('trim', explode(",", $get_ifirm_bpjs));
	    foreach ($bill_data as $bprid => $data){}
	    if(in_array($ifirm_id,$arr_ifirm_bpjs)){
		$jum_wajib_bayar = 0;
		$jum_potongan = 0;
		foreach ($bill_data as $bprid => $data){
			$jum_wajib_bayar += floatval($data['wajib_bayar']);
			$jum_potongan += floatval($data['dijamin_rp']);
		}

		$block_gak = "no";
		// kalo wajib bayarnya 0 dan 0 nya bukan karna diskon
		if($jum_wajib_bayar == 0 && $jum_potongan > 0){
			$block_gak = "yes";
		}

	    	$check_bpr = $base->dbQuery("SELECT bprid FROM bill_patient_row WHERE bpid IS NOT NULL AND ifirm_id IN ($get_ifirm_bpjs) AND regpid = $regpid");
	    	# kalo udah ada bill bpjs yang di simpan
	    	if(!$check_bpr->EOF && $block_gak == "yes"){
			$arr_bprid = array();
			foreach($bill_data as $key => $data){
				$arr_bprid[] = $key;
			}
			$currbill = $base->dbQuery("SELECT ifirm_id FROM bill_patient_row WHERE regpid = $regpid AND bprid IN (".implode(",",$arr_bprid).")");
			while(!$currbill->EOF){
				if(in_array($currbill->fields['ifirm_id'],$arr_ifirm_bpjs)){
					$block = true;
					break;
				}
				$currbill->moveNext();
			}
			if($block){
				die('<script>alert("GAGAL simpan bill! Sudah ada bill BPJS yang sudah di simpan. Harap CANCEL terlebih dahulu bill tersebut.");window.location.replace("?mod=view_bill_controller&pid='.$pid.'&regpid='.$regpid.'");</script>');
			}
	    	}
	    }
            //create bill_patient
            $bpid = $base->dbGetOne("SELECT NEXTVAL('bill_patient_bpid_seq')");
            $bill_type = $base->dbGetOne("SELECT CASE WHEN is_inpatient = 't' THEN 'IP' ELSE 'OP' END FROM regpatient WHERE regpid=".$regpid."");

            $rec = array(
                'regpid' 	=> $regpid,
                'bpid'  	=> $bpid,
                'create_id'	=> $kasir,
                'modify_id' => $kasir,
                'bill_type' => $bill_type,
                'coaid_ar'  => $coaid_ar,
				'disc_notes'    => $this->get_var('disc_notes')
            );

            $rs = $base->dbQuery("SELECT * FROM bill_patient WHERE 1 = 2");
            $sqli = $base->db->getInsertSQL($rs, $rec);
			$ok = $base->dbQuery($sqli);
        }

        $row_tagihan = false;	
        foreach ($bill_data as $bprid => $data)
	{

	   $cek = $base->dbGetOne("SELECT bpid FROM bill_patient_row WHERE bprid = ".$bprid);
	   if($cek){
		die("<script language='javascript'>alert('Bill ini sudah disimpan sebelumnya !'); window.location.replace('?mod=kasir_lihat_bill&pid=".$pid."&regpid=".$regpid."');</script>");
	   }

            if ($data['selected'] == 1)//checked
            {
              $ada_bpid = "f";
                $data['discount_type'] = ($data['discount_type'] != 'n' && $data['discount_rp'] == 0) ? 'n' : $data['discount_type'];
                if ($savedraft != 't')//save final
                {
                    $row_tagihan = true;

                    //ADD PPN By cx
                    $cek_bphid = $base->dbQuery("SELECT bphid, bill_id, regpid, description, base_id, title FROM bill_patient_row WHERE bprid=".$bprid." LIMIT 1");

                    #if((($cek_bphid->fields['bphid']=='16') OR ($cek_bphid->fields['bphid']=='40')))
                    if ($cek_bphid->fields['bphid'] == 16 || $cek_bphid->fields['bphid'] == 29 || $cek_bphid->fields['bphid'] == 30 || $cek_bphid->fields['bphid'] == 40)
                    {
                        #$cek_ppn = $base->dbQuery("SELECT persenop, persenip FROM mst_barang a, transaksi_d b WHERE b.kode_trans_d=".$cek_bphid->fields['bill_id']." AND a.kode_brg=b.kode_brg LIMIT 1");
                        $cek_ppn = $base->dbQuery("SELECT persenop, persenip FROM mst_barang WHERE mbid = ".$cek_bphid->fields['base_id']." LIMIT 1");
		    								//$ppn = ($pasien_rawat_inap == 't' || $cek_dept == 18) ? $cek_ppn->fields['persenip'] : $cek_ppn->fields['persenop'];
	                			if($pasien_rawat_inap == 't'){
                    		        $ppn = $cek_ppn->fields['persenip'];
                				}else{
        	            			$ppn = $cek_ppn->fields['persenop'];
	                			}
		    		}

									 
		   if($bprid){
			// BG-245873-TC105635-merge_bill_jika_lebih_dari_2x[AI] START
			// asal item = registrasi paling awal di riwayat merge (merge > 1x), fallback ke from_regpid / regpid
			$sql = "SELECT
        				x.regpids,
        				x.amount_tax_bpr,
        				rp.is_inpatient AS pasien_rawat_inap,
        				rp.current_dept_nr AS cek_dept
    				FROM (
    					SELECT COALESCE((SELECT m.regpid_asal
    									FROM bill_patient_row_merge m
    									WHERE m.bprid = bpr.bprid
    									ORDER BY m.bprmid
    									LIMIT 1), bpr.from_regpid, bpr.regpid) AS regpids,
    						bpr.amount_tax AS amount_tax_bpr
    					FROM bill_patient_row bpr
    					WHERE bpr.bprid = $bprid
    				) x
    				LEFT JOIN regpatient rp ON rp.regpid = x.regpids";
			// BG-245873-TC105635-merge_bill_jika_lebih_dari_2x[AI] END

			$rs = $base->dbQuery($sql);

			$regpids            = $rs->fields['regpids'];
			$amount_tax_bpr     = $rs->fields['amount_tax_bpr'];
			$pasien_rawat_inap  = $rs->fields['pasien_rawat_inap'];
			$cek_dept           = $rs->fields['cek_dept'];	
		   }
										
			$ppn = ($pasien_rawat_inap == 't' || $cek_dept == 18) ? $cek_ppn->fields['persenip'] : $cek_ppn->fields['persenop'];
		    $ppn = ($ppn == '') ? 0 : $ppn;
		    if($amount_tax_bpr <> 0){
				$ppn = $amount_tax_bpr;
			}

			if (stripos($cek_bphid->fields['title'], 'REUSE') !== false) {
			    $ppn = 0;
		    }

			$addsqli = ", bpid = ".$bpid."
				, is_billed = 't'
				, amount_tax = ".$ppn;

                    $ada_bpid = "t";

					$addsqli.= ($data['bphid']=='32')?" , description=TRIM(description) || ' '":"";
					
                    //insert administrasi rawat inap
                    if ($bprid == 0)
                    {
                        $hcid = $base->dbGetOne("SELECT COALESCE(b.hcid, 0) FROM regpatient a, vhotel_allbed b WHERE a.current_bed_nr = b.hbid AND a.regpid = ".$regpid);
						$tgL_pulang = $base->dbGetOne("SELECT TO_CHAR(discharge_date, 'YYYY-MM-DD HH24:MI:SS')
														FROM regpatient
														WHERE regpid = $regpid AND is_discharged = 't' AND discharge_date IS NOT NULL AND is_inpatient = 't'");
                        $coaid_biaya_adm_ranap = $base->dbGetOne("SELECT coaid FROM gl_coa WHERE default_account = 'MY_ADM_INCOME_IP'");
							
			$rsk = $base->dbQuery("SELECT * FROM bill_patient_row WHERE 1 = 2");

			$rs_px = $base->dbQuery("SELECT fgid, reg_date FROM regpatient WHERE regpid = $regpid");
			$fgid = $rs_px->fields['fgid'];
						
						if($pasien_rawat_inap=='t')
							$data['description'] = 'Biaya Administrasi Rawat Inap';
						else
							$data['description'] = 'Biaya Administrasi';

						$type = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='perhitungan_biaya_adm'");

						$periode_date   = $this->_get_tanggal_periode_tarif($base,$regpid,$rs_px->fields['reg_date']);

						switch($type)
						{
							case 'Persentasi' :

								if($ifirm_id!='')
                            		$cek_ifirm_id = $base->dbgetone("SELECT ifirm_id
															FROM adm_firm_group_inap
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


								$unit_cost = $base->dbGetOne("SELECT unit_cost
												FROM adm_firm_group_inap
												WHERE fgid={$fgid} AND
																".$sql_ifirm."
																periode_start <= '".$periode_date."' AND is_active ='t' AND
																persentasi > 0
												ORDER BY periode_start DESC
												LIMIT 1");
								break;
							case 'Perkelas'	:
								$unit_cost = $base->dbGetOne("SELECT unit_cost
												FROM adm_inap_tarif
												WHERE fgid={$fgid} AND hcid={$hcid} AND
															periode_start <= '".$periode_date."' AND is_active ='t' AND tarif_adm > 0
												ORDER BY periode_start DESC
												LIMIT 1");
								break;

							default :
								$unit_cost = 0;
								break;
						}
							
                        $rec = array(
                            'regpid' 				=> $regpid,
							'amount'   				=> floatval($data['wajib_bayar']),
                            'bill_type' 			=> $data['discount_type'],
                            'discount' 				=> floatval($data['discount_rp']),
                            'potongan' 				=> floatval($data['dijamin_rp']),
                            'sales_rs' 				=> floatval($data['sales_rs']),
                            'sales_rs_orig' 		=> floatval($data['sales_rs']),
                            'jkid'     				=> $jkid,
                            'is_fix'   				=> 1,
                            'bpid'     				=> $bpid,
                            'is_billed' 			=> 't',
                            'amount_tax'    		=> $ppn,
                            'description'   		=> $data['description'],
                            'bphid' 				=> 24,
                            'bill_id'   			=> 0,
                            'coaid' 				=> $coaid_biaya_adm_ranap,
                            'numcount'  			=> $data['numcount'],
                            'title' 				=> '(Tambahan dari Kasir)',
                            'modify_id' 			=> $_SESSION['userdata']->pid,
                            'create_id' 			=> $_SESSION['userdata']->pid,
                            'ifirm_id' 				=> ($ifirm_id == 'NULL') ? NULL : $ifirm_id,
                            'bphid_type'    		=> -1,
                            'no_reg' 				=> $base->dbGetOne("SELECT no_reg FROM regpatient WHERE regpid = ".$regpid),
                            'real_amount'   		=> floatval($data['total_harga']),
                            'hcid'  				=> $hcid,
                            'input_date'  			=> ($tgL_pulang == '') ? 'NOW()' : $tgL_pulang,
                            'discount_wajib_bayar'	=> intval($data['disc_wajib_bayar']),
                            'plid'					=> $data['plid'],
							'unit_cost'				=> $unit_cost
                        );

                        $sqli = $base->db->getInsertSQL($rsk, $rec);
						$ok = $base->dbQuery($sqli);
                    }

                    //materai
                    if ($bprid == -1)
                    {
                        $hcid = $base->dbGetOne("SELECT COALESCE(b.hcid, 0) FROM regpatient a, vhotel_allbed b WHERE a.current_bed_nr = b.hbid AND a.regpid = ".$regpid);
                        $coaid_biaya_adm_ranap = $base->dbGetOne("SELECT coaid FROM gl_coa WHERE default_account = 'MY_MATERAI_INCOME_IP'");

						$periode_date = $this->_get_tanggal_periode_tarif($base,$regpid,$tgl_pulang);

						$sql = "SELECT unit_cost
                                        FROM materai
                                        WHERE coalesce(biaya_min,0) <= ".$total_amount." AND coalesce(biaya_max,0) > ".$total_amount." AND
                                                  periode_start <= '".$periode_date."' AND is_active ='t'
                                        ORDER BY periode_start DESC
                                        LIMIT 1";
                        $unit_cost = 0;

                        $rsk = $base->dbQuery("SELECT * FROM bill_patient_row WHERE 1 = 2");
                        $rec = array(
                            'regpid' 				=> $regpid,
							'amount'   				=> floatval($data['wajib_bayar']),
                            'bill_type' 			=> $data['discount_type'],
                            'discount' 				=> floatval($data['discount_rp']),
                            'potongan' 				=> floatval($data['dijamin_rp']),
                            'sales_rs' 				=> floatval($data['sales_rs']),
                            'sales_rs_orig' 		=> floatval($data['sales_rs']),
                            'jkid'     				=> $jkid,
                            'is_fix'   				=> 1,
                            'bpid'     				=> $bpid,
                            'is_billed' 			=> 't',
                            'amount_tax'    		=> $ppn,
                            'description'   		=> $data['description'],
                            'bphid' 				=> 24,
                            'bill_id'   			=> -1,
                            'coaid' 				=> $coaid_biaya_adm_ranap,
                            'numcount'  			=> $data['numcount'],
                            'title' 				=> '(Tambahan dari Kasir)',
                            'modify_id' 			=> $_SESSION['userdata']->pid,
                            'create_id' 			=> $_SESSION['userdata']->pid,
                            'ifirm_id' 				=> ($ifirm_id == 'NULL') ? NULL : $ifirm_id,
                            'bphid_type'    		=> -1,
                            'no_reg' 				=> $base->dbGetOne("SELECT no_reg FROM regpatient WHERE regpid = ".$regpid),
                            'real_amount'   		=> floatval($data['total_harga']),
                            'hcid'  				=> $hcid,
                            'discount_wajib_bayar'	=> intval($data['disc_wajib_bayar']),
                            'plid'					=> $data['plid'],
							'unit_cost'				=> $unit_cost
                        );

                        $sqli = $base->db->getInsertSQL($rsk, $rec);
						$ok = $base->dbQuery($sqli);
                    }
		//}

		# start insert adm jasa perawat
                    if ($bprid == -2)
                    {
                        $hcid = $base->dbGetOne("SELECT COALESCE(b.hcid, 0) FROM regpatient a, vhotel_allbed b WHERE a.current_bed_nr = b.hbid AND a.regpid = ".$regpid);
            $tgL_pulang = $base->dbGetOne("SELECT TO_CHAR(discharge_date, 'YYYY-MM-DD HH24:MI:SS')
                            FROM regpatient
                            WHERE regpid = $regpid AND is_discharged = 't' AND discharge_date IS NOT NULL AND is_inpatient = 't'");
                        $coaid_biaya_adm_jasa = $base->dbGetOne("SELECT coaid FROM gl_coa WHERE default_account = 'MY_ADM_JASA_PERAWAT'");

                        $rsk = $base->dbQuery("SELECT * FROM bill_patient_row WHERE 1 = 2");

                        $rec = array(
                            'regpid'        => $regpid,
              'amount'          => floatval($data['wajib_bayar']),
                            'bill_type'       => $data['discount_type'],
                            'discount'        => floatval($data['discount_rp']),
                            'potongan'        => floatval($data['dijamin_rp']),
                            'sales_rs'        => floatval($data['sales_rs']),
                            'sales_rs_orig'     => floatval($data['sales_rs']),
                            'jkid'            => $jkid,
                            'is_fix'          => 1,
                            'bpid'            => $bpid,
                            'is_billed'       => 't',
                            'amount_tax'        => $ppn,
                            'description'       => 'Biaya Jasa Keperawatan',
                            'bphid'         => 52,
                            'bill_id'         => 0,
                            'coaid'         => $coaid_biaya_adm_jasa,
                            'numcount'        => $data['numcount'],
                            'title'         => '(Tambahan dari Kasir)',
                            'modify_id'       => $_SESSION['userdata']->pid,
                            'create_id'       => $_SESSION['userdata']->pid,
                            'ifirm_id'        => ($ifirm_id == 'NULL') ? NULL : $ifirm_id,
                            'bphid_type'        => -1,
                            'no_reg'        => $base->dbGetOne("SELECT no_reg FROM regpatient WHERE regpid = ".$regpid),
                            'real_amount'       => floatval($data['total_harga']),
                            'hcid'          => $hcid,
                            'input_date'        => ($tgL_pulang == '') ? 'NOW()' : $tgL_pulang,
                            'discount_wajib_bayar'  => intval($data['disc_wajib_bayar']),
                            'plid'          => $data['plid'],
                        );

                        $sqli = $base->db->getInsertSQL($rsk, $rec);
                        $ok = $base->dbQuery($sqli);
                    }
		    # end insert adm jasa perawat
		}

		    //                if ($bprid != 0 && $bprid != -1)
		    if ($bprid != 0 && $bprid != -1 && $bprid != -2) # adm jasa perawat
                {
                    $sqli = "UPDATE bill_patient_row
                    		SET amount = ".floatval($data['wajib_bayar']).",
	                            bill_type = '".($data['discount_type'])."',
	                            discount = ".floatval($data['discount_rp']).",
	                            potongan = ".floatval($data['dijamin_rp']).",
	                            cost_dr  = ".floatval($data['cost_dr']).",
	                            sales_rs = ".floatval($data['sales_rs']).",
	                            jkid = ".$jkid.",
	                            is_fix = 1,
	                           	plid = ".intval($data['plid']).",
	                            modify_id = ".$_SESSION['userdata']->pid.",
	                            modify_time = now(),
	                            ifirm_id = $ifirm_id,
	                            discount_wajib_bayar = ".intval($data['disc_wajib_bayar'])."
	                            {$addsqli}
                        WHERE bprid = $bprid";
					           $ok = $base->dbQuery($sqli);
                }

                $total_amount += floatval($data['wajib_bayar']);
                $total_dijamin += floatval($data['dijamin_rp']);
                $total_discount += floatval($data['discount_rp']);
            }//end of check row
            else if ($data['selected'] != 1) //&& $savedraft != 't')//unchecked. delete bill
            {
		    //                if ($bprid != 0 && $bprid != -1) 
		    if ($bprid != 0 && $bprid != -1 && $bprid != -2) # adm jasa perawat
                {
					$allow_delete = true;
					// ngga boleh delete kalo sebelum tanggal migrasi (cek config dulu)
					$cek_config = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'migration_date'");
					if ($cek_config !='')
					{
						// cek apakah tanggal input lebih kecil dari tanggal migrasi
						$cek_bprid = $base->dbGetOne("SELECT bprid FROM bill_patient_row WHERE bprid = $bprid AND DATE(input_date) < '".$cek_config."'");

						// kalo lebih kecil berarti ngga boleh delete
						if ($cek_bprid > 0)
						{
							$cannot_del = $base->dbGetOne("SELECT description FROM bill_patient_row WHERE bprid = ".$bprid);
							$allow_delete = false;
							$base->db->RollBackTrans();

							die('<script>alert("['.$cannot_del.'] tidak bisa dihapus karena di-input sebelum tanggal migrasi.");window.location.replace("?mod=view_bill_controller&pid='.$pid.'&regpid='.$regpid.'&'.MYSID.'");</script>');
						}
					}

					if ($allow_delete)
					{
            $userid = $_SESSION['userdata']->pid;

						$sqli = "SELECT insert_unchek_bill( ".$bprid.", ".$_SESSION['userdata']->pid.", '". $data['uncheck_notes']."')";
						$ok = $base->dbQuery($sqli);

						$sqb = "SELECT bphid, bill_id FROM bill_patient_row WHERE bprid = ".$bprid;
						$rb = $base->dbQuery($sqb);

						if ($rb->fields['bphid'] == 2)
            {
              $delete_id = $_SESSION['userdata']->pid;

              $sql = "INSERT INTO patient_alat_backup SELECT $delete_id, NOW(), 'UNCHECK BILL', * FROM patient_alat WHERE paid = ".$rb->fields['bill_id'];
              if ($ok) $ok = $base->dbQuery($sql);

              $sqli = "DELETE FROM patient_alat WHERE paid = ".$rb->fields['bill_id'];
            }
            elseif ($rb->fields['bphid'] == 3)
							$sqli = "DELETE FROM patient_tindakan WHERE ptid = ".$rb->fields['bill_id'];
            elseif ($rb->fields['bphid'] == 4) {
              $myno_reg = $base->dbGetOne("SELECT no_reg FROM regpatient WHERE regpid = ".$regpid);
              $mylocid = $base->dbGetOne("SELECT locid FROM laboratory_order_chem_detail WHERE lodid = ".$rb->fields['bill_id']);

              $sql_del = "INSERT INTO bridging_lis (no_order, no_reg, waktu_insert) VALUES ($mylocid, '$myno_reg', NOW())";
              if ($ok) $ok = $base->dbQuery($sql_del);

              $no_urut_param = $base->dbGetone("SELECT no_urut FROM laboratory_order_chem_detail WHERE lodid = ".$rb->fields['bill_id']);
              if ($no_urut_param == '') $no_urut_param = 0;

              // di backup dulu
              $cek_kepala = $base->dbGetOne("SELECT locid FROM laboratory_order_chem_for_backup WHERE locid = ".$mylocid);

              // ngga usah backup kalau sudah ada kepalanya
              if ($cek_kepala == '')
              {
                $sql_backup = "INSERT INTO laboratory_order_chem_for_backup
                                SELECT *, $userid, NOW(), 'Uncheck Bill' FROM laboratory_order_chem WHERE locid = ".$mylocid;
                if ($ok) $ok = $base->dbQuery($sql_backup);
              }

              // backup detailnya
              $sql_backup_d = "INSERT INTO laboratory_order_chem_detail_for_backup
                                SELECT *, $userid, NOW(), 'Uncheck Bill' FROM laboratory_order_chem_detail WHERE no_urut = $no_urut_param AND locid = ".$mylocid;
              if ($ok) $ok = $base->dbQuery($sql_backup_d);

              // Hapus Anak Parameternya
              $sqli = "DELETE FROM laboratory_order_chem_detail WHERE no_urut = $no_urut_param AND locid = ".$mylocid;

              // cek ada detail lain atau ngga dalam orderan yang sama
              $cek_lain = $base->dbGetOne("SELECT COUNT(lodid) FROM laboratory_order_chem_detail WHERE locid = ".$mylocid);

              // kalau kosong hapus juga orderannya
              if ($cek_lain == 0)
              {
                if ($ok) $ok = $base->dbQuery($sqli);

                $sqli = "DELETE FROM laboratory_order_chem WHERE locid = ".$order_id[$key];
              }

              $mympaid = $base->dbGetOne("SELECT b.mpaid
                                          FROM laboratory_order_chem_detail a, laboratory_order_chem b
                                          WHERE b.locid = a.locid AND a.is_mcu = 't' AND a.lodid = ".$rb->fields['bill_id']);

              if ($mympaid != '')
              {
                if ($ok) $ok = $base->dbQuery($sqli);

                $mylpid = $base->dbGetOne("SELECT lpid FROM laboratory_order_chem_detail WHERE lodid = ".$rb->fields['bill_id']);

                $sql_mcu = "SELECT *
                            FROM mcu_pasien a
                            INNER JOIN mcu_paket_d b ON b.mpid = a.mpid
                            INNER JOIN mcu_paket_list c ON c.mpdid = b.mpdid
                            WHERE b.mmid = -1 AND c.lpid IS NOT NULL AND a.mpaid = $mympaid AND c.lpid = ".$mylpid;
                $rs_mcu = $base->dbQuery($sql_mcu);

                $potongan = $persentase_pengurang[$rs_mcu->fields['mmid']][$rs_mcu->fields['lpid']];
                if ($potongan == '') $potongan = 0;
                $pengurang_tarif += ($potongan / 100) * $rs_mcu->fields['tarif'];

                // update mcu_pasien_list
                $sqli = "UPDATE mcu_pasien_list SET persentase_pengurang_tarif = $potongan, is_cancel = 't' WHERE mpaid = $mympaid AND mplid = ".$rs_mcu->fields['mplid'];
              }

              // $sqli = "DELETE FROM laboratory_order_chem_detail WHERE lodid = ".$rb->fields['bill_id'];
            }
						elseif ($rb->fields['bphid'] == 5)
						{
              $roid = $rb->fields['bill_id'];
              $myromid = $base->dbGetOne("SELECT romid FROM radiologi_order WHERE roid = ".$rb->fields['bill_id']);
              $pacs_status = $base->dbGetOne("SELECT pacs_status FROM radiologi_order WHERE roid = ".$rb->fields['bill_id']);

              if ($pacs_status != '')
              {
                $base->db->rollbackTrans();
                die('<script>
                      alert("PERHATIAN\\nHapus Tindakan Tidak bisa di lakukan\\nHarap Hapus worklist dahulu !");
                      window.location.replace("?mod=view_bill_controller&pid='.$pid.'&regpid='.$regpid.'&'.MYSID.'");
                    </script>');
              }

              // s: hapus data item, cek dulu jika ada item yg sudah dikurangi
              $sqlcekitem = "SELECT a.rshid, b.kode_trans
                            FROM radiologi_stok_history a, transaksi_d b
                            WHERE b.kode_trans_d = a.kode_trans_d AND a.roid = ".$roid;
              $rscekitem = $base->dbQuery($sqlcekitem);

              // hapus item
              if (!$rscekitem->EOF)
              {
                // backup dan hapus
                require_once($base->kcfg['basedir'].'templates/v5/modules/inventory/inventory_transaction/inventory_transaction.php');
                $app = new inventory_transaction($base);
                $ok = $app->delete_resep($base, $regpid, $rscekitem->fields['kode_trans'], $_SESSION['userdata']->pid, 'boolean', 'u');

                if (!$ok)
                {
                  $base->db->rollbackTrans();
                  die('<script>
                        alert("ERROR DELETE ITEM $regpid::$romid::$roid, '.$rscekitem->fields['kode_trans'].' : '.$app->errmsg.'");
                        window.location.replace("?mod=view_bill_controller&pid='.$pid.'&regpid='.$regpid.'&'.MYSID.'");
                      </script>');
                }

                // delete log item
                $sqluitem = "DELETE FROM radiologi_stok_history WHERE roid = ".$roid;
                $ok = $base->dbQuery($sqluitem);

                if (!$ok)
                {
                  $base->db->rollbackTrans();
                  die('<script>
                        alert("ERROR DELETE ITEM HISTORY $regpid::$romid::$roid, '.$rscekitem->fields['kode_trans'].' : '.$app->errmsg.'");
                        window.location.replace("?mod=view_bill_controller&pid='.$pid.'&regpid='.$regpid.'&'.MYSID.'");
                      </script>');
                }
              }
              // e: hapus data item, cek dulu jika ada item yg sudah dikurangi

              // di backup dulu
              $cek_kepala = $base->dbGetOne("SELECT romid FROM radiologi_order_mst_for_backup WHERE romid = ".$myromid);

              // ngga usah backup kalau sudah ada kepalanya
              if ($cek_kepala == '')
              {
                $sql_backup = "INSERT INTO radiologi_order_mst_for_backup
                                SELECT *, $userid, NOW() FROM radiologi_order_mst WHERE romid = ".$myromid;
                $ok = $base->dbQuery($sql_backup);
              }

              // backup detailnya
              $sql_backup_d = "INSERT INTO radiologi_order_for_backup
                                SELECT *, $userid, NOW(), 'Uncheck Bill'
                                FROM radiologi_order
                                WHERE roid = ".$rb->fields['bill_id'];
              $ok = $base->dbQuery($sql_backup_d);

              $sqli = "DELETE FROM radiologi_order WHERE roid = ".$rb->fields['bill_id'];

              // cek ada detail lain atau ngga dalam orderan yang sama
              $cek_lain = $base->dbGetOne("SELECT COUNT(roid) FROM radiologi_order WHERE romid = ".$myromid);

              // kalau kosong hapus juga orderannya
              if ($cek_lain == 0)
              {
                $ok = $base->dbQuery($sqli);

                $sqli = "DELETE FROM radiologi_order_mst WHERE romid = ".$myromid;
              }

              $mympaid = $base->dbGetOne("SELECT b.mpaid
                                          FROM radiologi_order a, radiologi_order_mst b
                                          WHERE b.romid = a.romid AND a.is_mcu = 't' AND a.roid = ".$rb->fields['bill_id']);

              if ($mympaid != '')
              {
                if ($ok) $ok = $base->dbQuery($sqli);

                $myrsid = $base->dbGetOne("SELECT rsid FROM radiologi_order WHERE roid = ".$rb->fields['bill_id']);

                $sql_mcu = "SELECT *
                            FROM mcu_pasien a
                            INNER JOIN mcu_paket_d b ON b.mpid = a.mpid
                            INNER JOIN mcu_paket_list c ON c.mpdid = b.mpdid
                            WHERE b.mmid = -2 AND c.rsid IS NOT NULL AND a.mpaid = $mympaid AND c.rsid = ".$myrsid;
                $rs_mcu = $base->dbQuery($sql_mcu);

                $potongan = $persentase_pengurang[$rs_mcu->fields['mmid']][$rs_mcu->fields['rsid']];
                if ($potongan == '') $potongan = 0;
                $pengurang_tarif += ($potongan / 100) * $rs_mcu->fields['tarif'];

                // update mcu_pasien_list
                $sqli = "UPDATE mcu_pasien_list SET persentase_pengurang_tarif = $potongan, is_cancel = 't' WHERE mpaid = $mympaid AND mplid = ".$rs_mcu->fields['mplid'];
              }
            }
						elseif ($rb->fields['bphid'] == 42)
							$sqli = "DELETE FROM hemodialisa_tindakan_list WHERE ptid = ".$rb->fields['bill_id'];
						elseif ($rb->fields['bphid'] == 48)
							$sqli = "DELETE FROM rehab_medik_tindakan_list WHERE ptid = ".$rb->fields['bill_id'];
						else
							$sqli = "DELETE FROM bill_patient_row WHERE bprid = ".$bprid;

						$ok = $base->dbQuery($sqli);
					}
                }
            }
        }//end foreach bill data

        //B : rounding
	if ($rounding == 't')
                {
                        $nom_round = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'nom_round'");
                        $refund_round = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'round_refund_retur_type'"); // untuk billing negatif

                if ($nom_round != '' && $nom_round > 0)
                {

                        $amt = (float)$total_amount;

                        $frac = $amt - floor($amt);
                        $frac = round($frac, 6); // stabilin floating point

                        $totround_frac = 0.0;
                        if ($frac > 0) {
                                $totround_frac = 1.0 - $frac; // contoh 0.5
                        }

                                $nom_round_int = (int)$nom_round;
        $totround_mod  = ((int)$amt) % $nom_round_int;

        // Range rule kamu (aku rapihin sedikit + fix <250 jadi no rounding)
        if ($totround_mod > 0 && $totround_mod < 250) {
            $totround_mod = 0; // FIX: no rounding, jangan set nom_round=0
        } else if ($totround_mod >= 250 && $totround_mod <= 500) {
            // tetap
        } else if ($totround_mod > 500 && $totround_mod < 750) {
            // tetap
        } else if ($totround_mod >= 750 && $totround_mod < 1000) {
            $nom_round_int = 1000; // sesuai logic kamu
        }
       // Hitung selisih kelipatan (existing)
        $totround = $totround_mod;

        if ($totround > 0) {
            $totround = $nom_round_int - $totround;
        } elseif ($totround < 0) {
            if ($refund_round == 1) // keatas
                $totround = -1 * $totround;
            else
                $totround = (-1 * $nom_round_int) - ($totround);
        }

        // =========================================================
        // 3) Gabungkan dengan selisih pecahan
        // =========================================================
        $totround = (float)$totround + (float)$totround_frac;

        // =========================================================
        // 4) ROUNDING UNTUK DIJAMIN (existing, tapi tetap integer)
        // =========================================================
        $nom_round2 = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'nom_round'");
        $nom_round2_int = (int)$nom_round2;

        $totround_dijamin_mod = ((int)$total_dijamin) % $nom_round2_int;

        if ($totround_dijamin_mod > 0 && $totround_dijamin_mod < 250) {
            $totround_dijamin_mod = 0; // FIX sama: no rounding
        } else if ($totround_dijamin_mod >= 250 && $totround_dijamin_mod <= 500) {
            // tetap
        } else if ($totround_dijamin_mod > 500 && $totround_dijamin_mod < 750) {
            // tetap
        } else if ($totround_dijamin_mod >= 750 && $totround_dijamin_mod < 1000) {
            $nom_round2_int = 1000;
        }

        $totround_dijamin = $totround_dijamin_mod;

        if ($totround_dijamin > 0) {
            $totround_dijamin = $nom_round2_int - $totround_dijamin;
        } elseif ($totround_dijamin < 0) {
            if ($refund_round == 1) // keatas
                $totround_dijamin = -1 * $totround_dijamin;
            else
                $totround_dijamin = (-1 * $nom_round2_int) - ($totround_dijamin);
        }
        $all_totround = (float)$totround + (float)$totround_dijamin;

        // kalau dijamin ngga rounding (bagian kamu tetap)
        $ifirm_id   = $base->dbGetOne("SELECT COALESCE(ifirm_id, 0) FROM regpatient WHERE regpid = ".$regpid);
        $ifirm_bpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs'");

        if ($all_totround != 0 && $savedraft != 't') // if save final
        {
            if($pasien_rawat_inap == 't'){
	 	$coa_round = $base->dbGetOne("SELECT coaid FROM gl_coa WHERE coacode = '402070199'");	
	    }else{
		if($cek_dept == 18){
			$coa_round = $base->dbGetOne("SELECT coaid FROM gl_coa WHERE coacode = '403030199'");	
		}else{
			$coa_round = $base->dbGetOne("SELECT coaid FROM gl_coa WHERE coacode = '401070199'");
		}
	    } 

            if ($coa_round == '')
            {
                $base->db->rollBackTrans();
                die('<script>
                        alert("SIMPAN BILL GAGAL. COA pembulatan belum di-setting di Control Panel.");
                        window.location.replace("?mod=view_bill_controller&pid='.$pid.'&regpid='.$regpid.'&'.MYSID.'");
                    </script>');
            }

            $rec_round = array(
                'regpid'        => $regpid,
                'bphid'         => 17,
                'coaid'         => $coa_round,
                'amount'        => $totround,
                'real_amount'   => $all_totround,
                'potongan'      => $totround_dijamin,
                'discount'      => 0,
                'title'         => 'Rounding',
                'description'   => 'Pembulatan',
                'is_billed'     => 't',
                'modify_id'     => $_SESSION['userdata']->pid,
                'create_id'     => $_SESSION['userdata']->pid,
                'sales_rs'      => $all_totround,
                'dccid'         => 21,
                'gmtid'         => 2,
                'bphid_type'    => -1,
                'bpid'          => $bpid,
                'bill_id'       => -50,
                'note'          => 'round'
            );

            $rs_round = $base->dbQuery("SELECT * FROM bill_patient_row WHERE 1 = 2");
            $sqli = $base->db->getInsertSQL($rs_round, $rec_round);
            $ok = $base->dbQuery($sqli);

            // ini yang bikin 589570.5 -> 589571 (karena $totround punya 0.5)
            $total_amount  = (float)$total_amount  + (float)$totround;
            $total_dijamin = (float)$total_dijamin + (float)$totround_dijamin;
        }
                }
        }

    	//E : rounding

        if ($savedraft != 't')// if save final
        {
        	if ($total_amount == '' && $total_dijamin == '' && $total_discount == '' && !$row_tagihan)
			{
				$base->db->RollBackTrans();
				die('<script type="text/javascript">
						alert("SIMPAN BILL GAGAL. TIDAK ADA DATA YG DI SIMPAN");
						window.location.replace("?mod=view_bill_controller&pid='.$pid.'&regpid='.$regpid.'&'.MYSID.'");
					</script>');
			}

            //create bill_patient
            $sqli = "UPDATE bill_patient
            		SET total_amount = ".$total_amount.",
                        total_discount = ".$total_dijamin.",
                        is_final = 't'
                    WHERE bpid = $bpid";
			$ok = $base->dbQuery($sqli);

            // untuk discharge rawat jalan udah ada di bawah
           /* if ($bill_type == 'OP' && $cb_bphid == 0) // kalau pilih biaya pelayanan, jangan discharge
	    {
		    $is_discharged = $base->dbGetOne("SELECT is_discharged FROM regpatient WHERE regpid = ".$regpid);
		if($is_discharged !='t'){		    
	                $sqli = "UPDATE regpatient
                		SET is_discharged = 't',
                            discharge_date = NOW(),
                            modify_id = '{$_SESSION['userdata']->pid}',
                            discharge_by = '{$_SESSION['userdata']->pid}',
                            is_in_dept = 'f',
                            reg_status = 'normal'
                        WHERE regpid = $regpid";
			$ok = $base->dbQuery($sqli);
		}
            }*/

            //B : cv 300115, keluarkan jangan pasiennya
            if ($this->get_var('jenispasien') == 'f') {
                $keluar = $this->get_var('keluar');

                // simpan bill dan keluarkan
                if ($keluar == 't') 
                {
					if($ifirm_id != '0')
					{
						$rs_reg = $base->dbQuery("SELECT DATE(reg_date) as regdate, (CASE WHEN DATE(reg_date) = DATE(now()) THEN TRUE ELSE FALSE END) as hari_ini FROM regpatient WHERE regpid = ".$regpid);
						$reg_date = $rs_reg->fields['regdate'];
						$hariini = $rs_reg->fields['hari_ini'];
						
						if($hariini=='t') // kalau hari yang sama pakai jam now aja
							$discharge_date = date('Y-m-d H:i:s');
						else // kalau beda hari pakai tanggal regis
							$discharge_date = $reg_date.' 23:59:59';
					}
					else
					{
						$discharge_date = date('Y-m-d H:i:s');
					}

                    $tgl_keluar = ", discharge_date = '$discharge_date', discharge_by = '{$_SESSION['userdata']->pid}', modify_id = '{$_SESSION['userdata']->pid}', modify_time=now()";

                    $sql_rajalkeluar = "UPDATE regpatient SET is_discharged = '".$keluar."', is_in_dept = 'f', reg_status = 'normal' $tgl_keluar WHERE regpid = ".$regpid;
                    $ok = $base->dbQuery($sql_rajalkeluar);
                }

                // untuk yang simpan bill biasa, ngga perlu update status keluar pasien 
                
                /*if ($keluar == 't') {
                    $reg_date = $base->dbGetOne("SELECT DATE(reg_date) FROM regpatient WHERE regpid = ".$regpid);
                    // $reg_date = $base->dbGetOne("SELECT (reg_date + interval '4 hours') FROM regpatient WHERE regpid = ".$regpid);

                    $discharge_date = ($ifirm_id != '0') ? $reg_date.' 23:59:59' : date('Y-m-d H:i:s');
                    // $discharge_date = ($ifirm_id != '0') ? $reg_date : date('Y-m-d H:i:s');
                    $tgl_keluar = ", discharge_date = '$discharge_date', discharge_by = '{$_SESSION['userdata']->pid}', modify_id = '{$_SESSION['userdata']->pid}', modify_time=now()";
                } else
            			$tgl_keluar = ", discharge_date = NULL, discharge_by = NULL, modify_id = NULL";

              		//$is_discharged = $base->dbGetOne("SELECT is_discharged FROM regpatient WHERE regpid = ".$regpid);
              		if($is_discharged !='t'){
              	                $sql_rajalkeluar = "UPDATE regpatient SET is_discharged = '".$keluar."' $tgl_keluar WHERE regpid = ".$regpid;
              			$ok = $base->dbQuery($sql_rajalkeluar);
            		}*/
            }
            //E : cv 300115

			$cek_bpr = $base->dbQuery("SELECT SUM(amount) AS total_amount, SUM(potongan) AS total_potongan FROM bill_patient_row WHERE bpid = ".$bpid);

			if ($total_amount != $cek_bpr->fields['total_amount'] || $total_dijamin != $cek_bpr->fields['total_potongan'])
			{
				$base->db->RollBackTrans();
				die('<script>alert("SIMPAN BILL GAGAL. BPR amount : '.$cek_bpr->fields['total_amount'].'. BILL : '.$total_amount.'. BPR Potongan : '.$cek_bpr->fields['total_potongan'].'. BILL : '.$total_dijamin.'.");window.location.replace("?mod=view_bill_controller&pid='.$pid.'&regpid='.$regpid.'&'.MYSID.'");</script>');
			}

			// kalau tidak memilih biaya pelayanan, artinya simpan keseluruhan, bukan simpan sebagian
			// cek ada yang belum kesimpan ngga? bpid-nya masih null (kalau masih ada null berarti baru input)
			$cb_bphid = $this->get_var('cb_bphid');
			if ($cb_bphid == 0)
			{
				if($this->get_var('list_bprid') == '0'){
                # setup723, tambahkan kondisi, jika yg tersisa obat 23 bypass aja
				$cek_bpid_null = $base->dbGetOne("SELECT COUNT(bprid) FROM bill_patient_row WHERE bpid IS NULL AND status_obat IS NULL AND regpid = ".$regpid);
        if($this->S['userdata']->pid==1){
          //$cek_bpid_yae = $base->dbGetOne("SELECT bprid FROM bill_patient_row WHERE bpid IS NULL AND status_obat IS NULL AND bprid NOT IN(2066,1801,1928,1804,1987,1794,2017,2021,1796,2024,1803,1802,2072,2068,2075,1990) AND regpid = ".$regpid);
          $cek_bpid_null = $base->dbGetOne("SELECT bprid FROM bill_patient_row WHERE bpid IS NULL AND status_obat IS NULL AND regpid = ".$regpid);
          // echo $cek_bpid_yae.'<br>';    
          echo $cek_bpid_null.'<br>';    
        }
				if ($cek_bpid_null > 0)
				{
					$base->db->rollBackTrans();
					if ($base->db->debug == true)
						 die('SIMPAN BILL GAGAL. MASIH ADA DETAIL YANG BELUM TERSIMPAN.'.$cek_bpid_null);
					die('<script>alert("SIMPAN BILL GAGAL. MASIH ADA DETAIL YANG BELUM TERSIMPAN.");window.location.replace("?mod=view_bill_controller&pid='.$pid.'&regpid='.$regpid.'&'.MYSID.'");</script>');
				}
				}
			}
        }

        //array_filter($sqli);
        //$base->kcfg['soft_error'] = true;

		//$base->db->beginTrans();
		//$ret = $base->array_trans_execute($sqli);

		//B: Auto simpan bill obat 23 ::permintaan mang amad
        $cek_bpid23_null = $base->dbGetOne("SELECT COUNT(bprid) FROM bill_patient_row WHERE bpid IS NULL AND status_obat = 1 AND regpid = ".$regpid);
        if($cek_bpid23_null > 0){
          LoadClass('modules.kasir');
          $bill_23 = new kasir($base,'_dummy');
          $bill_23->sub_close_billing_obat23($base,$regpid,$kasir);
        }
        //E: Auto simpan bill obat 23 ::permintaan mang amad


		if ($base->db->debug == true)
		{
			$base->db->RollBackTrans();
			die('DEBUG');
		}

		$sql_patient = $base->dbGetOne("SELECT is_inpatient FROM regpatient WHERE regpid = ".$regpid);
		if ($ret == '')
		{
			$base->db->CommitTrans();

			if ($savedraft == 't')
				$url = "?mod=view_bill_controller&pid=$pid&regpid=$regpid&".MYSID;
			else
				if($sql_patient =='t')
					$url = "?mod=kasir_payment$nomenu&pid=$pid&regpid=$regpid&bpid=$bpid&bpidprint=".$bpid."&from=".$from."&".MYSID;
				else
					$url = "?mod=kasir_dopay&pid=$pid&regpid=$regpid&bpid=$bpid&".MYSID;
		} else {
			$base->db->RollBackTrans();
			$url = "?mod=view_bill_controller&pid=$pid&regpid=$regpid&".MYSID;
		}

		$this->redirect($url, $msg);
    } /*}}}*/

    function sub_set_all_disc($base)/*{{{*/
    {
        $tpl = $base->_get_tpl('set_all_disc_new.html');
        $tpl->defineDynamicBlock('row');
		$regpid = $this->get_var('regpid');
		
        $rs_info = $base->dbquery('SELECT bill_status,ins_pay_type,ifirm_id FROM regpatient WHERE regpid = '. $regpid);
		$bill_status = $rs_info->fields['bill_status'];			
		$ins_pay_type = $rs_info->fields['ins_pay_type'];	
		$is_dijamin = ($rs_info->fields['ifirm_id'] > 0) ? 'yes' : 'no';
		
		$tpl->assign(array(
			'TITLE'				=> $base->getLang('Set Diskon'),
			'Description'		=> $base->getLang('Deskripsi'),
			'Disctype'			=> $base->getLang('Tipe Diskon'),
			'Disc%'				=> $base->getLang('Diskon %'),
			'DiscPasien%'		=> $base->getLang('Diskon').'<br>'.$base->getLang('Pasien').'%',
			'Jamin%'			=> $base->getLang('Jamin %'),
			'ins_pay_type'		=> $ins_pay_type,
			'is_dijamin'		=> "'".$is_dijamin."'",
            'DISPLAY_DISC_TOTAL'    => $this->get_var('type') == 'disc_total' ? '' : 'style="display:none"',
            'DISPLAY_DISC_WB'    => $this->get_var('type') == 'disc_wajib_bayar' ? '' : 'style="display:none"',
            'set_disc_type'     => $this->get_var('type'),
		));
		
		$sql = "SELECT DISTINCT CASE WHEN a.bphid <> 24 THEN 
							  1=1
						 END,b.bphid,
					   b.hdrname
				FROM bill_patient_row a,
					 bill_patient_header b
				WHERE a.bphid = b.bphid AND
					  a.regpid = ".$regpid." AND
					  a.bphid <> 24
				ORDER BY bphid";
		$rs = $base->dbquery($sql);
		
		$no = 1;
		
		if($rs->EOF)
			$tpl->assign('row','');

		while(!$rs->EOF)
		{
			$tpl->assignDynamic('row',array(
				'VNO' => $no++,
				'BPHID' => $rs->fields['bphid'],
				'VDESK' => $rs->fields['hdrname'],
			));
			$tpl->parseConcatDynamic('row');
			$rs->movenext();
		}		
		
		$tpl->assign(array(
			'MAX' => $no,
            'regpid' => $regpid,
            'jkid'  => $this->get_var('jkid'),
		));
        
        $this->tpl = $tpl;
        
    }/*}}}*/
    
    
    function sub_tambahan_komponen($base)/*{{{*/
    {		
//	if($_SESSION['userdata']->pid==1) $base->db->debug = true;
        $regpid = $this->get_var('regpid');
        $pid = $this->get_var('pid');
        $jkid  = $this->get_var('jkid', 'NULL');
		
        $tpl = $base->_get_tpl('tambahan_komponen.html');
		
        $this->_fill_tambahan_komponen_kasir($base,$tpl,true); //kasir.inc.php
		
        $this->tpl = $tpl;
    }/*}}}*/

		    function sub_pilih_komponen($base)/*{{{*/
    {
//  if($_SESSION['userdata']->pid==1) $base->db->debug = true;
      $regpid = $this->get_var('regpid');
      $pid = $this->get_var('pid');

      $tpl = $base->_get_tpl('kasir_pilih_komponen.html');
      $tpl->defineDynamicBlock('row');

      $tpl->assign(array(
        'TITLE' => $base->getLang('Pilih Komponen'),
        'VREGPID' => $regpid,
        'VPID' => $pid,
        'SID'   => MYSID,
      ));

      $sql = "SELECT a.bprid,a.description,SUM(a.amount + a.potongan) as harga,a.bphid,c.hdrname,DATE(a.input_date) as input_date
              FROM bill_patient_row a
              JOIN regpatient b ON (a.regpid = b.regpid)
              JOIN bill_patient_header c ON (a.bphid = c.bphid)
              WHERE b.regpid = $regpid
              $adds
              GROUP BY a.bprid,a.description,c.hdrname
              ORDER BY a.bphid,DATE(a.input_date)
            ";

      $rs = $base->dbquery($sql);

      if($rs->EOF){

      }else{
        $no = 1;
        while(!$rs->EOF){
          $tpl->assignDynamic('row', array(
          'VNO'     => $no++,
          'VBPRID'  => $rs->fields['bprid'],
          'VDESC'   => $rs->fields['description'],
          'VHEAD'   => $rs->fields['hdrname'],
					'VINPUT_DATE' => $rs->fields['input_date'],
          'VHARGA'  => $this->format_money($base,$rs->fields['harga']),
        ));

        $tpl->parseConcatDynamic('row');
        $rs->moveNext();
        }
      }

			$this->tpl = $tpl;
    }/*}}}*/	

    function sub_setting_tarif($base)/*{{{*/
    {   
//  if($_SESSION['userdata']->pid==1) $base->db->debug = true;
      $regpid = $this->get_var('regpid');
      $pid = $this->get_var('pid');
      
      $tpl = $base->_get_tpl('kasir_setting_tarif.html');
      $tpl->defineDynamicBlock('row');

      $sql_penjamin = "SELECT 'UMUM' as ifirm_name , 0 as ifirm_id UNION ALL
                       SELECT ifirm_name, ifirm_id FROM insurance_firm
                        WHERE ifirm_id IN (
                              SELECT ifirm_id FROM regpatient WHERE regpid = $regpid UNION ALL
                              SELECT ifirm_id FROM regpatient_insurance WHERE regpid = $regpid  
                        )
                        ORDER BY ifirm_name ASC

      ";

      $rs_penjamin = $base->dbQuery($sql_penjamin);
      $cb_penjamin_tarif = $rs_penjamin->getMenu2('ifirm_id','',true,false,0,'class="combobox" id="penjamin_tarif"');

      $rs_penjamin->moveFirst();
      $cb_penjamin_tujuan = $rs_penjamin->getMenu2('ifirm_id_tujuan','',true,false,0,'class="combobox" id="penjamin_tujuan"');

      $tpl->assign(array(
        'TITLE' => $base->getLang('Setting Tarif'),
        'CB_PENJAMIN_TARIF'  => $cb_penjamin_tarif,
        'CB_PENJAMIN_TUJUAN' => $cb_penjamin_tujuan,
        'VREGPID' => $regpid,
        'VPID' => $pid,
        'SID'   => MYSID,
      ));

//			if($this->S['userdata']->pid==1){
//				$adds = " AND a.bphid NOT IN (7)";
//			}else{
//				$adds = "";
//			}

      $sql = "SELECT a.bprid,a.description,SUM(a.amount + a.potongan) as harga,a.bphid,c.hdrname
              FROM bill_patient_row a
              JOIN regpatient b ON (a.regpid = b.regpid)
              JOIN bill_patient_header c ON (a.bphid = c.bphid)
              WHERE b.regpid = $regpid
							$adds 
              GROUP BY a.bprid,a.description,c.hdrname
              ORDER BY a.bphid
            ";

      $rs = $base->dbquery($sql);

      if($rs->EOF){

      }else{
        $no = 1;
        while(!$rs->EOF){
          $tpl->assignDynamic('row', array(
          'VNO'     => $no++,
          'VBPRID'  => $rs->fields['bprid'],
          'VDESC'   => $rs->fields['description'],
          'VHEAD'   => $rs->fields['hdrname'],
          'VHARGA'  => $this->format_money($base,$rs->fields['harga']),
        ));
        
        $tpl->parseConcatDynamic('row');
        $rs->moveNext();
        }
      }
  
      $this->tpl = $tpl;
    }/*}}}*/

    function sub_act_setting_tarif($base){
      // if($this->S['userdata']->pid==1)$base->db->debug=true;
      $base->db->beginTrans();
      $regpid = $this->get_var('regpid');
			$old_ifirm = $base->dbGetOne("SELECT ifirm_id FROM regpatient WHERE regpid = ".$regpid);
			$new_ifirm = $this->P['ifirm_id'];

//			$update = $base->dbQuery("UPDATE regpatient SET ifirm_id = ".$new_ifirm." WHERE regpid = ".$regpid." ");	

      $pid = $this->get_var('pid');
      $check = $this->get_var('check');
      $sql = "SELECT b.pid, b.is_inpatient, b.ifirm_id, b.ins_pay_type, b.current_dept_nr,
              get_effective_hcid((select a.hcid from vhotel_allbed a where a.hbid = b.current_bed_nr), b.regpid) as req_hcid,
               b.current_bed_nr, b.fgid , b.plid
          FROM regpatient b
          WHERE b.regpid=".$regpid;
      $rs_info = $base->dbQuery($sql);

			$old_fgid = $rs_info->fields['fgid'];
      if($new_ifirm){
        $new_fgid = $base->dbGetOne("SELECT fgid FROM insurance_firm WHERE ifirm_id = $new_ifirm");
      }else{
        $new_fgid = 1;
      }

      // FT-244466-TC104107-Ticket_Keuangan_-_Penyesuaian_persentase_operasi_untuk_inhealth_dan_BPJSTK[AI] START
      // penjamin asli pasien dititipkan ke trigger faiud_or_order (berlaku hanya di transaksi ini),
      // supaya ketentuan persentase tarif operasi tetap mengacu ke penjamin asli, bukan tarif acuan
      $base->dbQuery("SELECT set_config('teramedik.ketentuan_ifirm_id', '".(int)$old_ifirm."', true),
                             set_config('teramedik.ketentuan_fgid', '".(int)$old_fgid."', true)");
      // FT-244466-TC104107-Ticket_Keuangan_-_Penyesuaian_persentase_operasi_untuk_inhealth_dan_BPJSTK[AI] END

			if($new_ifirm == 0){
				$update = $base->dbQuery("UPDATE regpatient SET ifirm_id = null WHERE regpid = ".$regpid." ");
			}else{
				$update = $base->dbQuery("UPDATE regpatient SET ifirm_id = ".$new_ifirm." WHERE regpid = ".$regpid." ");
			}
      
      if(!$check){
        die("<script language='javascript'>alert('Harap Pilih Komponen Yang Akan Dirubah Tarifnya');window.location.replace('?mod=view_bill_controller_popup&cmd=setting_tarif&pid=".$pid."&regpid=".$regpid."')</script>");
      }

      if($this->P['ifirm_id']==''){
        die("<script language='javascript'>alert('Harap Pilih Tarif Acuan');window.location.replace('?mod=view_bill_controller_popup&cmd=setting_tarif&pid=".$pid."&regpid=".$regpid."')</script>");
      }

      if($this->P['ifirm_id_tujuan']==''){
        die("<script language='javascript'>alert('Harap Pilih Pembayaran');window.location.replace('?mod=view_bill_controller_popup&cmd=setting_tarif&pid=".$pid."&regpid=".$regpid."')</script>");
      }

      $first = 1;
      $bprid_in = "";
      foreach ($check as $key => $value) {
        if($first==1){
          $bprid_in .= $key;
          $first =2;
        }else{
          $bprid_in .= ",".$key;
        }
      }

        $sql = "SELECT * 
            FROM bill_patient_row 
            WHERE bphid NOT IN (16,40) AND regpid=".$regpid." AND 
                bpid IS NULL AND bprid IN (".$bprid_in.")
            ORDER BY bphid";          

        $rs  = $base->dbQuery($sql);
        LoadClass('modules.person.patient');
          $patient = new patient($base);      
        
        while(!$rs->EOF)
        { 

          /*$cek_ada = $base->dbGetone("SELECT bprid FROM bill_patient_row_history WHERE is_current IS TRUE AND bprid = ".$rs->fields['bprid']);
          
          if($cek_ada){
              $update = $base->dbQuery("UPDATE bill_patient_row_history SET is_current = 'f' WHERE is_current IS TRUE AND bprid = ".$rs->fields['bprid']);
          }*/

          $ok = $base->dbQuery("INSERT INTO bill_patient_row_history SELECT (select nextval('bill_patient_row_history_bprhid_seq')) as bprhid,*,'".$this->P['ifirm_id']."' as ifirm_id_acuan, 't' as is_current , 'now()' as delete_time,'".$this->S['userdata']->pid."' as delete_id FROM bill_patient_row WHERE bprid=".$rs->fields['bprid']."");

          
          // FT-227527-TC92142-Discount_Bertingkat[AI] START
          // utk bphid=3, jangan pakai _updatePerubahanTarif langsung (reset bill_type ke 'n' & discount ke 0,
          // menghilangkan diskon campuran) -- _repriceRowKeepDiscount yg urus lewat patient_tindakan/trigger
          $sqlu = $patient->_repriceRowKeepDiscount($base, $rs, $rs_info);
          // FT-227527-TC92142-Discount_Bertingkat[AI] END

          if($sqlu) { 
            $ok = $base->dbQuery($sqlu);
          }

          if($this->P['ifirm_id_tujuan'] > 0 ){
            $sqli = "UPDATE bill_patient_row SET is_dijamin ='t',ifirm_id = ".$this->P['ifirm_id_tujuan']." WHERE bprid = ".$rs->fields['bprid'] ;
          }else{
            $sqli = "UPDATE bill_patient_row SET is_dijamin ='f',ifirm_id = NULL WHERE bprid = ".$rs->fields['bprid'] ;
          }

          if($sqli) {                         
            if($ok){
              $ok = $base->dbQuery($sqli);
            }
          }
          
          $rs->movenext();
        }

			$cek_ada_obat = $base->dbGetOne("SELECT bprid FROM bill_patient_row WHERE bprid IN (".$bprid_in.") AND bphid IN (16,40)");

			if($cek_ada_obat){		
			$ok = $base->dbQuery("SELECT 1=1");
        # UNTUK APOTEK HASIL MERGE
      $rs_obat = $base->dbquery("SELECT DISTINCT from_regpid FROM bill_patient_row WHERE regpid = ".$regpid." AND from_regpid IS NOT NULL");
      
      while(!$rs_obat->EOF) 
      {
        $patient->_updatePerubahanTarifApotek($base, $rs_info, $rs_obat->fields['from_regpid'], $ok);
        $rs_obat->movenext();
      }
      
      # UNTUK APOTEK
      $patient->_updatePerubahanTarifApotek($base, $rs_info, $regpid, $ok);  
              
      # UNTUK RETUR----------------------------------------------------------
      if($old_fgid != $new_fgid)  // harga berubah hanya kalau group penjaminnya berbeda
      {
      $rs_retur = $base->dbquery("SELECT a.bprid,
                         a.numcount as numcount_retur,
                         a.amount as amount_retur,
                         b.numcount,
                         b.is_dijamin,
                         coalesce(b.amount,0) as amount,
                         coalesce(b.discount,0) as discount,
                         coalesce(b.potongan,0) as potongan
                    FROM bill_patient_row a,
                       bill_patient_row b
                    WHERE a.regpid = ".$regpid." AND
                        a.retur_bprid = b.bprid AND
                        a.retur_bprid IS NOT NULL AND
                        a.bpid IS NULL");
                          
        while(!$rs_retur->EOF)
        {
          $rs_retur->fields['numcount'] = ($rs_retur->fields['numcount']==0) ? 1: $rs_retur->fields['numcount'];
        
          $harga_satuan = ($rs_retur->fields['amount'] + $rs_retur->fields['potongan'] + $rs_retur->fields['discount']) / $rs_retur->fields['numcount'];  
          
          $retur = $harga_satuan * $rs_retur->fields['numcount_retur'];
              
          $sqlu = "UPDATE bill_patient_row 
               SET amount = ".$retur.",real_amount = ".$retur.",
                 sales_rs = ".$retur.",sales_rs_orig = ".$retur.", 
                 potongan = 0, discount = 0, bill_type = 'n',
                 is_dijamin = '".$rs_retur->fields['is_dijamin']."' 
                 , is_fix = NULL
                   , sales_paket = 0, is_paket = 'f', ppid = null
               WHERE bprid = ".$rs_retur->fields['bprid'];
          if($ok) $ok = $base->dbQuery($sqlu);
          else break;
          
          $rs_retur->moveNext();
        }
      }
      # UNTUK RETUR----------------------------------------------------------------
     }

      // Perubahan_setting_tarif_gas_medis[AI] START
      # UNTUK GAS MEDIS (bphid 54), dipisah dari _updatePerubahanTarifApotek
      if($ok){
        $ok = $patient->_updatePerubahanTarifGasMedis($base, $bprid_in, $this->P['ifirm_id_tujuan']);
      }
      // Perubahan_setting_tarif_gas_medis[AI] END

        if($base->db->debug)
        {
          $base->db->rollBackTrans();
          die('DEBUG');
        }

        if(!$ok) {
          $emsg = $base->db->errormsg();
          $base->db->rollBackTrans();
          die("<script language='javascript'>alert('gagal update tarif');window.opener.location.reload();window.close();</script>");
        } else {
          $base->db->commitTrans();
					$update = $base->dbQuery("UPDATE regpatient SET ifirm_id = ".$old_ifirm." WHERE regpid = ".$regpid." ");
          die("<script language='javascript'>alert('berhasil update tarif');window.opener.location.reload();window.close();</script>");
        }

    }
	
    function sub_act_add_komponen($base)/*{{{*/
    {		
		//echo "<pre>";print_r($this->P);echo "</pre>";
		//if($_SESSION['userdata']->pid==1) $base->db->debug = true; 
		
		$from_cn = $this->get_var('from_cn');
		$tgl1 = $this->get_var('tgl1');
		$jam  = $this->get_var('hhh');
		$menit  = $this->get_var('iii');
		$detik  = date('s');
		$tanggal_input = $tgl1.' '.$jam.':'.$menit.':'.$detik;
		// var_dump($tanggal_input);
		$dp=new dateparse;
		if($from_cn==''){
			$base->db->beginTrans();
		}
		
		$pid    = $this->get_var('pid');
		$regpid = $this->get_var('regpid');		
		$newk = $this->get_var('newk');	
		$newk_id = $this->get_var('newk_id');			
		$newk_jml   		= $this->get_var('newk_value');
		$newk_bphid 		= $this->get_var('newk');
		$newk_doctor_id 	= $this->get_var('newk_doctor_id');
		$newk_hcid  		= $this->get_var('newk_hcid',0);
		$newk_desc  		= $this->get_var('newk_desc');
		$newk_hdrname 	= $this->get_var('hdrname');
		$note 			= $this->get_var('note');				
		$did 			= $this->get_var('did');	
		//echo 'tindakan : '.$did.' : '.$newk_id.' : '.$newk_doctor_id.' : '.$newk_hcid.' : '.$note.'<br>';
        //echo "newk=".$newk." ,newk_id=".$newk_id." ,regpid=".$regpid;
        //die();        
		
		$is_use_skb = $base->dbgetone(" SELECT is_use_skb($regpid)");
		
		// penjamin
		$sqr = "SELECT ifirm_id FROM regpatient WHERE regpid=".$regpid;
		$ifirm_id = $base->dbGetOne($sqr);	
		
		// group tarif
		$sqr = "SELECT b.fgid FROM regpatient a LEFT JOIN insurance_firm b ON a.ifirm_id = b.ifirm_id WHERE a.regpid=".$regpid;
		$fgid = $base->dbGetOne($sqr);				
		if($fgid=='') $fgid = 1;
				
		// tanggal periode tarif
		$periode_date = $this->_get_tanggal_periode_tarif($base,$regpid,$tanggal_input);
	
		$rec = array();
		
		if($newk == '1')  // UNTUK ADMINISTRASI
		{		
			$rs = $base->dbquery("SELECT * 
								  FROM tarif_statis a
								  WHERE a.tsid = ".$newk_id);
			
			$rs_amount = $base->dbquery("SELECT tarif , periode_id
										  FROM tarif_statis_group b 
										  WHERE b.tsid = ".$newk_id." AND b.fgid = ".$fgid."
										  		AND periode_start <= '".$periode_date."' AND is_active ='t' AND tarif > 0 
										 ORDER BY periode_start DESC
										 LIMIT 1");
			$amount = $rs_amount->fields['tarif'];
			$periode_id = $rs_amount->fields['periode_id'];
			
			if($amount=='' || $amount ==0)
			{
				$rs_amount = $base->dbquery("SELECT tarif , periode_id
											  FROM tarif_statis_group b 
											  WHERE b.tsid = ".$newk_id." AND b.fgid = 1
													AND periode_start <= '".$periode_date."' AND is_active ='t' AND tarif > 0 
											 ORDER BY periode_start DESC
											 LIMIT 1");
				$amount = $rs_amount->fields['tarif'];
				$periode_id = $rs_amount->fields['periode_id'];
			}
						
			// kalau masih belum ada batal masuk
			if($amount=='' || $amount ==0)
			{
				die('<script language="javascript">	alert(\'BELUM ADA TARIF\');	
						window.location.replace(\'?mod=view_bill_controller&pid='.$pid.'&add_treatment=t&regpid='.$regpid.'&'.MYSID.'\');
						window.close();
					</script>');
			}
			
			$rec['regpid'] 			= $regpid;
			$rec['bphid'] 			= $newk;
			$rec['bill_id'] 		= $newk_id;
			$rec['base_id'] 		= $newk_id;
			$rec['coaid'] 			= $rs->fields['coaid'];
			$rec['title'] 			= '(Tambahan dari Kasir)';
			$rec['description'] 	= $rs->fields['tsname'];		
			$rec['numcount'] 		= $newk_jml;			
			$rec['amount'] 			= $newk_jml * $amount;
			$rec['real_amount'] 	= $newk_jml * $amount;
			$rec['sales_rs'] 		= $newk_jml * $amount;
			$rec['sales_rs_orig'] 	= $newk_jml * $amount;
			
			if($is_use_skb == 't')
				$rec['skb_amount'] = 0;
			else
				$rec['skb_amount'] = 0;
				
			// handling untuk nilai jumlah NEGATIF
			if($newk_jml < 0)
			{
				if($rec['amount'] > 0) // kalau harga nilainya positif harus di-negatif-kan
				{
					$rec['amount'] 			= -1 * $rec['amount'];
					$rec['real_amount'] 	= -1 * $rec['real_amount'];
					$rec['sales_rs'] 		= -1 * $rec['sales_rs'];
					$rec['sales_rs_orig']   = -1 * $rec['sales_rs_orig'];
					$rec['skb_amount'] 		= -1 * $rec['skb_amount'];
				}
			}			
			
			$rec['is_dijamin'] = ($ifirm_id > 0) ? 't' : 'f';
						
			$rec['bill_type'] = 'n';
			$rec['modify_id'] = $_SESSION['userdata']->pid;
			$rec['create_id'] = $_SESSION['userdata']->pid;
			$rec['note'] = $note;
			$rec['input_date'] = $tanggal_input;
			$rec['periode_id'] = $periode_id;
			
			$spt = "SELECT * FROM bill_patient_row WHERE 1=2";
			$rpt = $base->dbquery($spt);
			$sqli = $base->db->getInsertSQL($rpt,$rec);			
		}
		elseif($newk == '2')  // UNTUK ALAT
		{
			
			$etid = $base->dbgetone("SELECT etid 
									 FROM equipment_tarif 
									 WHERE eqid = ".$newk_id." AND hcid = ".$newk_hcid." AND fgid = ".$fgid." AND 
									 		periode_start <= '".$periode_date."' AND is_active ='t' AND tarif_khusus > 0 
									 ORDER BY periode_start DESC
									 LIMIT 1");
			// kalau ngga ada coba cari ke umum
			if($etid=='')
			{
				$etid = $base->dbgetone("SELECT etid 
										 FROM equipment_tarif 
										 WHERE eqid = ".$newk_id." AND hcid = ".$newk_hcid." AND fgid = 1 AND 
												periode_start <= '".$periode_date."' AND is_active ='t' AND tarif_khusus > 0 
										 ORDER BY periode_start DESC
										 LIMIT 1");
			}
			// kalau masih belum ada batal masuk
			if($etid=='')
			{
				die('<script language="javascript">	alert(\'BELUM ADA TARIF\');	
						window.location.replace(\'?mod=view_bill_controller&pid='.$pid.'&add_treatment=t&regpid='.$regpid.'&'.MYSID.'\');
						window.close();
					</script>');
			}
			
			$cost_dr = $base->dbgetone("SELECT cost_dr FROM equipment_tarif WHERE etid = ".$etid);
			if($newk_doctor_id >= 0) // nggga ada dokter
			{
				$cek = $base->dbgetone("SELECT data FROM configs_rs WHERE confname = 'auto_cost_dr_added_to_sales_rs' ");
				if($cek == 't')
				{
					$msg = "alert('Tidak ada dokter yang dipilih. Sharing dokter akan otomatis ditambahkan pada Sharing RS.(Pada master tarif ada Share untuk dokter)');";
				}
				else
				{
					die('<script language="javascript">	alert(\'HARAP MEMILIH DOKTER\');	
							window.opener.location.replace(\'?mod=view_bill_controller&pid='.$pid.'&add_treatment=t&regpid='.$regpid.'&'.MYSID.'\');
							window.close();
						</script>');
				}
			}			
		
			$rec['regpid'] = $regpid;
			$rec['doctor_id'] = $newk_doctor_id;
			$rec['eqid'] = $newk_id;
			$rec['etid'] = $etid;
			$rec['numcount'] = $newk_jml;
			$rec['tgl_pakai'] = $tanggal_input;
			$rec['modify_id'] = $_SESSION['userdata']->pid;
			$rec['create_id'] = $_SESSION['userdata']->pid;
			$rec['is_tambahan_kasir'] = 't';
						
			$spt = "SELECT * FROM patient_alat WHERE 1=2";
			$rpt = $base->dbquery($spt);
			$sqli = $base->db->getInsertSQL($rpt,$rec);
		}
		elseif($newk == '3')  // UNTUK TINDAKAN
		{	
			if($newk_id=='')
				die("<script>alert('Pilih tindakan'); history.go(-1);</script>");
				
			if($newk_doctor_id != '')
			{
				$sqd = "select ttid from person where pid=".$newk_doctor_id;
				$ttid = $base->dbGetOne($sqd);
				if($ttid < 1) $ttid = 1;
			}
			else
				$ttid = 1;
				
			$sqh = "SELECT pttid 
					FROM poly_tdk_tarif 
					WHERE hcid=".$newk_hcid." AND ptiid=".$newk_id." AND fgid=".$fgid." and ttid=".$ttid." AND 
							periode_start <= '".$periode_date."' AND is_active ='t'AND tarif_tdk > 0 
					ORDER BY periode_start DESC 
					LIMIT 1";
			$vpttid = $base->dbGetOne($sqh);			
			
			// jika tarif tidak ada ambil tarif standard
			if($vpttid == '')
			{
				$sqh = "SELECT pttid 
						FROM poly_tdk_tarif 
						WHERE hcid=".$newk_hcid." AND ptiid=".$newk_id." AND fgid=1 and ttid=".$ttid." AND 
								periode_start <= '".$periode_date."' AND is_active ='t'AND tarif_tdk > 0 
						ORDER BY periode_start DESC 
						LIMIT 1";
				$vpttid = $base->dbGetOne($sqh);
			}
			
			// kalau masih belum ada, batal input
			if($vpttid == '')
			{
				die('<script language="javascript">	alert(\'BELUM ADA TARIF\');	
						window.opener.location.replace(\'?mod=view_bill_controller&pid='.$pid.'&add_treatment=t&regpid='.$regpid.'&'.MYSID.'\');
						history.go(-1);
					</script>');
			}
			
			$rec['jumlah'] = $newk_jml;
			$rec['tgl_tindakan'] = $tanggal_input;
			if($did == '29')  // kalau ambulance			
			{
				$sqli = array();
			
				$hcid = $base->dbgetone("SELECT hcid FROM vregpatient WHERE regpid=".$regpid);
											
				$rec['regpid'] = $regpid;
				$rec['doctor_id'] = $newk_doctor_id;
				$rec['ptiid'] = $newk_id;
				$rec['status'] = '2';
				$rec['modify_id'] = $_SESSION['userdata']->pid;
				$rec['create_id'] = $_SESSION['userdata']->pid;
				$rec['pttid'] = $vpttid;
				$rec['is_tambahan_kasir'] = 't';	
//				$jml_tdk = ($this->get_var('is_double')=='t') ? 2 : 1;
				//				$rec['jumlah'] = $jml_tdk;

				$rec['did'] = $did;
						
				$spt = "SELECT * FROM patient_tindakan WHERE 1=2";
				$rpt = $base->dbquery($spt);
				$sqli[] = $base->db->getInsertSQL($rpt,$rec);	
				
				$pasien_rawat_inap = $base->dbgetone('SELECT is_inpatient FROM regpatient WHERE regpid = '.$regpid);
				if($pasien_rawat_inap=='t')
					$coacode = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='ambulance_ip_coaid'");
				else
					$coacode = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='ambulance_op_coaid'");
					
				$coaid = $base->dbGetOne("SELECT coaid FROM gl_coa WHERE coacode='".$coacode."'");
					
				//Ambulance
				/*
				$jml_tdk = ($this->get_var('is_double')=='t') ? 2 : 1;
				$sqli[] = "INSERT INTO patient_tindakan(regpid,doctor_id,pttid,ptiid,jumlah,modify_id,create_id)VALUES(".$regpid.",1,$vpttid,".$newk_id.",".$jml_tdk.",".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.")";
				*/
				
				$coacode = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='ambulance_op_coaid'");					
				$coaid = $base->dbGetOne("SELECT coaid FROM gl_coa WHERE coacode='".$coacode."'");
				
				// KALO kelebihan jarak
				$jarak_lebih = $this->get_var('jrk_lbh');
				if ($jarak_lebih > 0) {
					$km_price = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='ambulance_per_kilometer'");
					$amount = $jarak_lebih * $km_price;
					$sqli[] = "INSERT INTO bill_patient_row(regpid,coaid,bphid,bill_id,amount,numcount,description,modify_id,create_id)
							VALUES(".$regpid.",".$coaid.",41,-1,".$amount.",".$jarak_lebih.",'Kelebihan Jarak Tempuh',".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.")";
				}
			
				$jam_lebih = $this->get_var('jam_lbh');
				
				//kalo kelebihan jam rino
				if ($jam_lebih > 0 ){
				//die ('test');
					$jam_price = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ambulance_per_waktu'");
					$amountt_jam = $jam_lebih * $jam_price;
					$sqli[] = "INSERT INTO bill_patient_row(regpid,coaid,bphid,bill_id,amount,numcount,description,modify_id,create_id)
						VALUES(".$regpid.",".$coaid.",41,-1,".$amountt_jam.",".$jam_lebih.",'Kelebihan Jam Tempuh',".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.")";
					
				}
				$prmedis = $this->get_var('prmedis');
				$descripsi = $this->get_var('note');
				//kalo kelebihan jasa paramedis
				if ($prmedis > 0 ){
				//die ('stopp');
					$prmediss = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ambulance_per_paramedis'");
					$amount_prmedis = $prmedis * $prmediss;
					$sqli[] = "INSERT INTO bill_patient_row(regpid, coaid,bphid,bill_id,amount,numcount,description,modify_id,create_id)
						VALUES(".$regpid.",".$coaid.",41,-1,".$amount_prmedis.",".$prmedis.",'Kelebihan Biaya Paramedis,".$descripsi."',".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.")";
					
				}
                //-
				
				$base->db->beginTrans();
				if((is_array($sqli)) && ($sqli!='')) {
					$ok = TRUE;
					foreach($sqli as $k => $v) {
						if(!$ok) break;
						$ok = $base->dbQuery($v);
					}
				}
				
				if(!$ok || $base->db->debug) 
				{
					$base->db->rollBackTrans();	
					if( $base->db->debug )
						die('DEBUG');
						
					die('<script language="javascript">	alert(\'DATA GAGAL DISIMPAN\');	
							window.opener.location.replace(\'?mod=view_bill_controller&pid='.$pid.'&add_treatment=t&regpid='.$regpid.'&'.MYSID.'\');
							window.close();
						</script>');									
				} 
				else
				{		
					$base->db->commitTrans();	
					die('<script language="javascript">	alert(\'DATA SUDAH DISIMPAN\');	
							window.opener.location.replace(\'?mod=view_bill_controller&pid='.$pid.'&add_treatment=t&regpid='.$regpid.'&'.MYSID.'\');
							window.close();
						</script>');	
				}
				$base->kcfg['soft_error'] = false;		
				// untuk ambulance
				
			}
			else
			{								
				
				$cost_dr = $base->dbgetone("SELECT cost_dr FROM poly_tdk_tarif WHERE pttid = ".$vpttid);
				if($newk_doctor_id >= 0) // nggga ada dokter
				{
					$cek = $base->dbgetone("SELECT data FROM configs_rs WHERE confname = 'auto_cost_dr_added_to_sales_rs' ");
					if($cek == 't')
					{
						$msg = "alert('Tidak ada dokter yang dipilih. Sharing dokter akan otomatis ditambahkan pada Sharing RS. (Pada master tarif ada Share untuk dokter)');";
					}
					else
					{
						die('<script language="javascript">	alert(\'HARAP MEMILIH DOKTER\');	
								window.opener.location.replace(\'?mod=view_bill_controller&pid='.$pid.'&add_treatment=t&regpid='.$regpid.'&'.MYSID.'\');
								window.close();
							</script>');
					}
				}			
				
				$rec['regpid'] = $regpid;
				$rec['doctor_id'] = $newk_doctor_id;
				$rec['ptiid'] = $newk_id;
				$rec['status'] = 'null';
				$rec['modify_id'] = $_SESSION['userdata']->pid;
				$rec['create_id'] = $_SESSION['userdata']->pid;
				$rec['pttid'] = $vpttid;
				$rec['is_tambahan_kasir'] = 't';
				$rec['did'] = $did;
				
				//tambahan jika oncall
				$regsql = "SELECT is_phone_call 
						   FROM regpatient WHERE regpid=$regpid";
				$regres = $base->dbQuery($regsql);
				$oncall   = $regres->fields['is_phone_call'];
				if($oncall=='t'){
					$oncall_persen = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'oncall_konsul_percen'");
					if($oncall_persen=='') $oncall_persen = 0;
					$rec['is_oncall']      = 't';
					$rec['persentase_penambah_tarif'] = $oncall_persen;
				}
				
				$spt = "SELECT * FROM patient_tindakan WHERE 1=2";
				$rpt = $base->dbquery($spt);
				$sqli = $base->db->getInsertSQL($rpt,$rec);	
			}
		}
		elseif($newk == '48')  // REHAB MEDIK FISIOTERAPI, NEW UPDATE 
		{
            // modif cv 09 Dec 2014, proses input ke bill_patient_row diganti ke satu fungsi aja biar seragam , jadi kalau ada perubahan cukup edit satu fungsi saja
            // fungsi ada di modules.person.patient.tindakan_rehab_medik
			//$base->db->debug = true;
            $base->db->beginTrans();//add cv 09-12-14
            if($newk_doctor_id != '')
			{
				$sqd = "select ttid from person where pid=".$newk_doctor_id;
				$ttid = $base->dbGetOne($sqd);
				if($ttid < 1) $ttid = 1;
			}
			else
				$ttid = 1;
				
			$sqh = "select pttid 
					from poly_tdk_tarif 
					where hcid=".$newk_hcid." AND ptiid=".$newk_id." AND fgid=".$fgid." and ttid=".$ttid." AND 
							periode_start <= '".$periode_date."' AND is_active ='t' AND tarif_tdk > 0 
					ORDER BY periode_start DESC 
					LIMIT 1";
			$vpttid = $base->dbGetOne($sqh);	
            
			if($vpttid == '')
			{			
				$sqh = "select pttid 
						from poly_tdk_tarif 
						where hcid=".$newk_hcid." AND ptiid=".$newk_id." AND fgid=1 and ttid=".$ttid." AND 
								periode_start <= '".$periode_date."' AND is_active ='t' AND tarif_tdk > 0 
						ORDER BY periode_start DESC 
						LIMIT 1";
				$vpttid = $base->dbGetOne($sqh);	
			}
			
            //B : cv, cek doc_dpjp 09-12-14
            $doc_dpjp = $this->P['doc_dpjp'];
    		if($doc_dpjp == ''){
                /*die('<script language="javascript">	alert(\'Harap pilih dokter penanggung jawab !\');	
						window.opener.location.replace(\'?mod=view_bill_controller&pid='.$pid.'&add_treatment=t&regpid='.$regpid.'&'.MYSID.'\');
						window.close();
					</script>');*/
    		}
            //E : cv		
			
			if($vpttid == '')
			{
				die('<script language="javascript">	alert(\'BELUM ADA TARIF\');	
						window.opener.location.replace(\'?mod=view_bill_controller&pid='.$pid.'&add_treatment=t&regpid='.$regpid.'&'.MYSID.'\');
						window.close();
					</script>');
			}
			
			// buat dulu order nya (nebeng aja ama yang sudah ada, kalo samasekali belum ada baru dibuatkan yang baru)
			$jmid = $base->dbgetone("SELECT jmid FROM rehab_jangmed_order WHERE regpid = ".$regpid);
			//jangmed order
			if($jmid ==0 || $jmid == '' ) 
			{
				$sql = "select nextval('rehab_jangmed_order_jmid_seq')";
				$newjmid = $base->dbGetOne($sql);				
				$jmid		= $newjmid;				
				$rec['jmid']		= $newjmid;				
				$rec['tgl_order']	= 'now()';
				$rec['regpid'] 		= $regpid;
				$rec['pid']			= $pid;
				$rec['create_id'] 	= $_SESSION['userdata']->pid;
				$rec['modify_id'] 	= $_SESSION['userdata']->pid;
				$rec['tester_id']	= $newk_doctor_id;
				$rec['status']		= 'f';
				$rec['did']			= 23;
				$rec['diagnosa']	= '';
				$rec['tgl_order'] = $tanggal_input;
			  
				$sql	= "select * from rehab_jangmed_order where jmid = -1";
				$rs		= $base->dbquery($sql);
				$sqli	= $base->db->getInsertSql($rs,$rec);
				$rs_hemo = $base->dbquery($sqli);
			}
			//jangmed order
			
			// buatkan tindakannya			
			$rec['jumlah'] = $newk_jml;
		
			$cost_dr = $base->dbgetone("SELECT cost_dr FROM poly_tdk_tarif WHERE pttid = ".$vpttid);
			if($newk_doctor_id >= 0) // nggga ada dokter
			{
				$cek = $base->dbgetone("SELECT data FROM configs_rs WHERE confname = 'auto_cost_dr_added_to_sales_rs' ");
				if($cek == 't')
				{
					$msg = "alert('Tidak ada dokter yang dipilih. Sharing dokter akan otomatis ditambahkan pada Sharing RS. (Pada master tarif ada Share untuk dokter)');";
				}
				else
				{
					die('<script language="javascript">	alert(\'HARAP MEMILIH DOKTER\');	
							window.opener.location.replace(\'?mod=view_bill_controller&pid='.$pid.'&add_treatment=t&regpid='.$regpid.'&'.MYSID.'\');
							window.close();
						</script>');
				}
			}			
			
			$ptid = $base->dbgetone("SELECT nextval('rehab_medik_tindakan_list_ptid_seq')");
			$rec['ptid'] = $ptid;
			$rec['tgl_tindakan'] = 'now()';
			$rec['ptiid'] = $newk_id;
			$rec['regpid'] = $regpid;
			$rec['doctor_id'] = $newk_doctor_id;
			$rec['status'] = 'null';
			$rec['modify_id'] = $_SESSION['userdata']->pid;
			$rec['create_id'] = $_SESSION['userdata']->pid;
			$rec['pttid'] = $vpttid;
			$rec['is_tambahan_kasir'] = 't';			
			$rec['create_id'] = $_SESSION['userdata']->pid;
			$rec['modify_id'] = $_SESSION['userdata']->pid;
			$rec['is_tub'] = $this->get_var('is_tub','n');			
			$rec['status'] = 'rehab'; // untuk membedakan bahwa ini dari rehabmedik		
			$rec['jmid'] = $jmid;	
			$rec['doctor_id_dpjp'] = ($doc_dpjp == '')?0:$doc_dpjp; //add cv 09-12-14	
			$rec['tgl_tindakan'] = $tanggal_input;
			
			//cek jumlah tindakannya, kalo > 1 itu berarti paket, di GF itu pasien rehab harus bayar di muka, jadi kalau paket dikalikan jml
			if($newk_jml > 1)
            {
                $rec['paket_parent_ptid'] = $ptid;
				$rec['jml_tdk_paket'] = $newk_jml;
                $rec['is_paket'] = 't';
            }

			$spt = "SELECT * FROM rehab_medik_tindakan_list WHERE 1=2";
			$rpt = $base->dbquery($spt);
			$sqli = $base->db->getInsertSQL($rpt,$rec);	
            $ok = $base->dbquery($sqli);
            if($ok)
			     $sqli = "Select true"; // supaya eksekusi di bawah tetap berjalan tapi qry di atas tidak di eksekusi lagi
            /**
             * cv 09 Dec 2014 
             * supaya seragam panggil aja fungsi sub_medical_treatment_confirm di class tindakan_rehab_medik -> LoadClass('modules.person.patient.tindakan_rehab_medik')
             * jadi kalo ada perubahan, cukup di rubah di satu fungsi
            **/
            LoadClass('modules.person.patient.tindakan_rehab_medik');                
	        $konfirm = new tindakan_rehab_medik($base,'_dummy');
			// tidak ada pengecekan auto confirm atau tidak karena ini kasir, jadi di paksa auto confirm aja, kalau di RS lain monggo rubah sendiri yah	
			$konfirm->Q['jmid'] = $jmid;
			$konfirm->Q['pid'] = $pid;
			$konfirm->Q['billid'] = $ptid;
			$konfirm->Q['regpid'] = $regpid;
			$konfirm->Q['desc'] = $base->dbGetOne("SELECT tdkname FROM poly_tdk_list WHERE ptiid=".$rec['ptiid']);
			$konfirm->Q['from'] = 'kasir';
		    
			if($ok)
                $ok = $konfirm->sub_medical_treatment_confirm($base);
            
            // END, untuk proses tambah komponen rehab medik
		}
		elseif($newk == '42')  // HEMODIALISA
		{	
			if($newk_doctor_id != '')
			{
				$sqd = "select ttid from person where pid=".$newk_doctor_id;
				$ttid = $base->dbGetOne($sqd);
				if($ttid < 1) $ttid = 1;
			}
			else
				$ttid = 1;
				
			$sqh = "select pttid 
						from poly_tdk_tarif 
						where hcid=".$newk_hcid." AND ptiid=".$newk_id." AND fgid=".$fgid." and ttid=".$ttid." AND 
								periode_start <= '".$periode_date."' AND is_active ='t' AND tarif_tdk > 0 
						ORDER BY periode_start DESC 
						LIMIT 1";
			$vpttid = $base->dbGetOne($sqh);			
			
			if($vpttid == '')
			{
				$sqh = "select pttid 
							from poly_tdk_tarif 
							where hcid=".$newk_hcid." AND ptiid=".$newk_id." AND fgid=1 and ttid=".$ttid." AND 
									periode_start <= '".$periode_date."' AND is_active ='t' AND tarif_tdk > 0 
							ORDER BY periode_start DESC 
							LIMIT 1";
				$vpttid = $base->dbGetOne($sqh);	
			}
			
			if($vpttid == '')
			{
				die('<script language="javascript">	alert(\'BELUM ADA TARIF\');	
						window.opener.location.replace(\'?mod=view_bill_controller&pid='.$pid.'&add_treatment=t&regpid='.$regpid.'&'.MYSID.'\');
						window.close();
					</script>');
			}
			
			// buat dulu order nya (nebeng aja ama yang sudah ada, kalo samasekali belum ada baru dibuatkan yang baru)
			$jmid = $base->dbgetone("SELECT jmid FROM jangmed_order WHERE regpid = ".$regpid);
			//jangmed order
			if($jmid ==0 || $jmid == '' ) 
			{
				$sql = "select nextval('jangmed_order_jmid_seq')";
				$newjmid = $base->dbGetOne($sql);				
				$jmid		= $newjmid;				
				$rec['jmid']		= $newjmid;				
				$rec['tgl_order']	= 'now()';
				$rec['regpid'] 		= $regpid;
				$rec['pid']			= $pid;
				$rec['create_id'] 	= $_SESSION['userdata']->pid;
				$rec['modify_id'] 	= $_SESSION['userdata']->pid;
				$rec['tester_id']		= $newk_doctor_id;
				$rec['status']		= 'f';
				$rec['did']			= 81;
				$rec['diagnosa']	= '';
				$rec['tgl_order'] = $tanggal_input;
			  
				$sql	= "select * from jangmed_order where jmid = -1";
				$rs		= $base->dbquery($sql);
				$sqli	= $base->db->getInsertSql($rs,$rec);
				$rs_hemo = $base->dbquery($sqli);
			}
			//jangmed order
			
			// buatkan tindakannya			
			$rec['jumlah'] = $newk_jml;
		
			$cost_dr = $base->dbgetone("SELECT cost_dr FROM poly_tdk_tarif WHERE pttid = ".$vpttid);
			if($newk_doctor_id >= 0) // nggga ada dokter
			{
				$cek = $base->dbgetone("SELECT data FROM configs_rs WHERE confname = 'auto_cost_dr_added_to_sales_rs' ");
				if($cek == 't')
				{
					$msg = "alert('Tidak ada dokter yang dipilih. Sharing dokter akan otomatis ditambahkan pada Sharing RS. (Pada master tarif ada Share untuk dokter)');";
				}
				else
				{
					die('<script language="javascript">	alert(\'HARAP MEMILIH DOKTER\');	
							window.opener.location.replace(\'?mod=view_bill_controller&pid='.$pid.'&add_treatment=t&regpid='.$regpid.'&'.MYSID.'\');
							window.close();
						</script>');
				}
			}			
			
			$ptid = $base->dbgetone("SELECT nextval('hemodialisa_tindakan_list_ptid_seq')");
			$rec['ptid'] = $ptid;
			$rec['tgl_tindakan'] = 'now()';
			$rec['ptiid'] = $newk_id;
			$rec['regpid'] = $regpid;
			$rec['doctor_id'] = $newk_doctor_id;
			$rec['status'] = 'null';
			$rec['modify_id'] = $_SESSION['userdata']->pid;
			$rec['create_id'] = $_SESSION['userdata']->pid;
			$rec['pttid'] = $vpttid;
			$rec['is_tambahan_kasir'] = 't';			
			$rec['create_id'] = $_SESSION['userdata']->pid;
			$rec['modify_id'] = $_SESSION['userdata']->pid;
			$rec['is_tub'] = $this->get_var('is_tub','n');			
			$rec['status'] = 'hemodialisa'; // untuk membedakan bahwa ini dari hemodialisa		
			$rec['jmid'] = $jmid;		
			$rec['tgl_tindakan'] = $tanggal_input;
			
			if($newk_jml > 1)
            {
                $rec['paket_parent_ptid'] = $ptid;
				$rec['jml_tdk_paket'] = $newk_jml;
                $rec['is_paket'] = 't';
            }
			
			$spt = "SELECT * FROM hemodialisa_tindakan_list WHERE 1=2";
			$rpt = $base->dbquery($spt);
			$sqli = $base->db->getInsertSQL($rpt,$rec);	
      //$ok = $base->dbquery($sqli);

				
			 //autoconfirm jika config true
			LoadClass('modules.person.patient.tindakan_hemodialisa');                
			$konfirm = new tindakan_hemodialisa($base,'_dummy');
			$cekaut = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='autoconfirm_hemo' ");
			if($cekaut=='t'){
				
				$konfirm->Q['jmid'] = $jmid;
				$konfirm->Q['pid'] = $pid;
				$konfirm->Q['billid'] = $base->dbGetOne("select currval('hemodialisa_tindakan_list_ptid_seq')");
				$konfirm->Q['regpid'] = $regpid;
				$konfirm->Q['desc'] = $base->dbGetOne("SELECT tdkname FROM poly_tdk_list WHERE ptiid=".$newk_id);
				$konfirm->Q['from'] = 'kasir';
				 
				$konfirm->sub_medical_treatment_confirm($base);
			}			
		}
		elseif($newk == '4') // UNTUK LAB 
		{
			$sql = "select * from laboratory_order_chem where 1=2";
			$rs  = $base->dbquery($sql);
			
			$sql = "select nextval('laboratory_order_chem_locid_seq')";
			$newlocid = $base->dbGetOne($sql);
			
			//insert into laboratory_order_chem
			$record2['locid'] 			= $newlocid;
			$record2['regpid'] 			= $regpid;
			$record2['lpid'] 				= $newk_id;
			$record2['modify_id'] 	= $_SESSION['userdata']->pid;
			$record2['create_id'] 	= $_SESSION['userdata']->pid;
			$record2['order_date'] 	= date('Y-m-d H:i:s');			
				
			$sql = "select * from laboratory_order_chem where locid = -1";
			$rs = $base->dbquery($sql);
			$sqli = $base->db->getInsertSql($rs,$record2);
			$ok = $base->dbquery($sqli);
			
			$sqd = "SELECT b.tarif 
							FROM laboratory_tarif b
							WHERE b.hcid = $newk_hcid AND b.lpid = $newk_id AND fgid = $fgid";
			$rd = $base->dbquery($sqd);
			$harga = $rd->fields['tarif'];
			
			$sqli = "INSERT INTO laboratory_order_chem_detail(locid,lpid,modify_id,create_id,harga_rujukan,is_bill) 
															VALUES($newlocid,$newk_id,".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.", $harga, true)";	
			$ok = $base->dbquery($sqli);
			
			$recConfirm['is_valid'] = 't';
			$sql = "select * from laboratory_order_chem where locid = $newlocid";
			$rs = $base->dbquery($sql);
			$sqli = $base->db->getUpdateSql($rs,$recConfirm);				
		}
		elseif($newk == '17') // UNTUK MISCELLANEOUS
		{
			//echo "<pre>";print_r($this->P);echo "</pre>";
			//$base->db->debug = true;
			$pasien_rawat_inap = $base->dbgetone('SELECT is_inpatient FROM regpatient WHERE regpid = '.$regpid);
			if($pasien_rawat_inap=='t')
				$coaid = $base->dbGetOne("SELECT coaid FROM gl_coa WHERE default_account='MY_INCOME_MISC_IP'");
			else
				$coaid = $base->dbGetOne("SELECT coaid FROM gl_coa WHERE default_account='MY_INCOME_MISC_OP'");
				
			if($this->get_var('tambahan')=='' || $this->get_var('tambahan_harga') == '' || $newk_jml == '')
			{
				$base->db->rollBackTrans();
				die('<script language="javascript">	alert(\'DATA GAGAL DISIMPAN. Harga total, Jumlah dan Deskripsi tidak boleh Kosong.\');	
						window.close();
					</script>');
			}

            //cek registrasi
            $sql_chek2 = $base->dbgetone("SELECT to_char(reg_date,'YYYY-MM-DD') FROM regpatient WHERE regpid=".$regpid);    
            // $sql_chek2= $dp->iddate2isodate($sql_chek2);
            $tgl_sekarang = date('d-m-Y');
            
            
//                    die($tgl1.' = '.$tgl_sekarang);

//hanya untuk hari sekarang dan hari kemaren sebelum tanggal reg,hari besok sudah tidak boleh

            $tgl_a = explode ("-", $tgl1);
            $tgl_aa = $tgl_a[2]."-".$tgl_a[1]."-".$tgl_a[0];

            $tgl_b = explode ("-", $tgl_sekarang);
            $tgl_bb = $tgl_b[2]."-".$tgl_b[1]."-".$tgl_b[0];

            if ($tgl_aa > $tgl_bb){
                //echo"masuk2";
                    die('<script language="javascript"> alert("Add Biaya gagal,Tanggal '.$tgl1.' Tidak Boleh Melebihi tanggal hari ini '.$tgl_sekarang.'");    
                    window.location.replace(\'?mod=view_bill_controller_popup&cmd=tambahan_komponen&pid='.$pid.'&regpid='.$regpid.'&'.MYSID.'\');
                    </script>');
            }
            if ($sql_chek2!=''){
                if ($tgl_aa < $sql_chek2){
                    die('<script language="javascript"> alert("Add Biaya gagal,Tanggal '.$tgl1.' Tidak Boleh Lebih Kecil Tanggal Registrasi '.$sql_chek2.'");  
                    window.location.replace(\'?mod=view_bill_controller_popup&cmd=tambahan_komponen&pid='.$pid.'&regpid='.$regpid.'&'.MYSID.'\');
                    </script>');
                        
                }
            }


			$rec['input_date'] = $this->get_var('tgl1').' '.date('H:i:s');
            $rec['regpid'] = $regpid;
			$rec['bphid'] = $newk;
			$rec['bill_id'] = 0;
			$rec['coaid'] = $coaid;
			$rec['title'] = '(Tambahan dari Kasir)';
			$rec['doctor_id'] = $newk_doctor_id;
			$rec['description'] = $this->get_var('tambahan');
            $rec['bphid_assign'] = $this->get_var('bphid_assign');
			
			$rec['numcount'] = $newk_jml;
			$rec['amount'] 			= $this->get_var('tambahan_harga');
			$rec['real_amount'] 	= $this->get_var('tambahan_harga');
			$rec['sales_rs'] 		= $this->get_var('tambahan_harga');
			$rec['sales_rs_orig']   = $this->get_var('tambahan_harga');
					
			// handling untuk nilai jumlah NEGATIF
			if($newk_jml < 0)
			{
				if($this->get_var('tambahan_harga') > 0) // kalau harga nilainya positif harus di-negatif-kan
				{
					$rec['amount'] 			= -1 * $rec['amount'];
					$rec['real_amount'] 	= -1 * $rec['real_amount'];
					$rec['sales_rs'] 		= -1 * $rec['sales_rs'];
					$rec['sales_rs_orig']   = -1 * $rec['sales_rs_orig'];
				}
			}
			
			$rec['bill_type'] = 'n';			
			$rec['modify_id'] = $_SESSION['userdata']->pid;
			$rec['create_id'] = $_SESSION['userdata']->pid;
			$rec['note'] = $note;
			
			$spt = "SELECT * FROM bill_patient_row WHERE 1=2";
			$rpt = $base->dbquery($spt);
			$sqli = $base->db->getInsertSQL($rpt,$rec);			
			
		}
		elseif($newk == '5') // UNTUK RADIOLOGI
		{
		
		//yahya
		///kumaha ieu teu acan aya.. hihi
		}
		elseif($newk == '7') //UNTUK KELEBIHAN KAMAR
		{
			$sql_hotel = ("SELECT * FROM hotel_class WHERE hcid=".$newk_id);
			$rs_hotel = $base->dbquery($sql_hotel);
				
			$ifirm_cob = $base->dbGetOne("SELECT ifirm_id FROM regpatient_insurance WHERE regpid = $regpid ORDER BY riid DESC LIMIT 1");
      if($ifirm_cob){
        $fgid = $base->dbGetOne("SELECT fgid FROM insurance_firm WHERE ifirm_id = ".$ifirm_cob);
      }
			$rs_tarif = $base->dbquery ("SELECT tarif, tarif_bayi, tarif_service, tarif_drjaga, periode_id
											FROM hotel_tarif 
											WHERE hcid=".$newk_id." AND fgid=".$fgid." AND 
													periode_start <= '".$periode_date."' AND is_active ='t' AND tarif > 0 
											ORDER BY periode_start DESC 
											LIMIT 1");

            // cek apakah bayi mengikuti tarif ibu atau tidak
            $usemomclass = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'baby_use_mom_class'");

            if($usemomclass=='t')
            {
                $regBayi = $base->dbGetOne("SELECT child_regpid FROM mom_child WHERE child_regpid = ".$regpid);
                $isBayi = ($regBayi != '') ? true : false;
            }

            if($isBayi == true)
                $sql_tarif      = $rs_tarif->fields['tarif_bayi'];
            else
                $sql_tarif      = $rs_tarif->fields['tarif'];

			$sql_service 	= $rs_tarif->fields['tarif_service'];
			$sql_drjaga 	= $rs_tarif->fields['tarif_drjaga'];
			$periode_id		= $rs_tarif->fields['periode_id'];
			
			// jika tarif kosong, cek tarif umum
			if($sql_tarif =='' || $sql_tarif ==0)
			{
				$fgid = 1;
				$rs_tarif = $base->dbquery ("SELECT tarif, tarif_service, tarif_drjaga
												FROM hotel_tarif 
												WHERE hcid=".$newk_id." AND fgid= ".$fgid." AND 
														periode_start <= '".$periode_date."' AND is_active ='t' AND tarif > 0 
												ORDER BY periode_start DESC 
												LIMIT 1");
				$sql_tarif 		= $rs_tarif->fields['tarif'];
				$sql_service 	= $rs_tarif->fields['tarif_service'];
				$sql_drjaga 	= $rs_tarif->fields['tarif_drjaga'];
				$periode_id		= $rs_tarif->fields['periode_id'];
			}
			
			// jika masih kosong juga batal input
			if($sql_tarif =='' || $sql_tarif ==0)
			{
				die('<script language="javascript">	alert(\'BELUM ADA TARIF\');	
						window.opener.location.replace(\'?mod=view_bill_controller&pid='.$pid.'&add_treatment=t&regpid='.$regpid.'&'.MYSID.'\');
						window.close();
					</script>');
			}
			
			//$sql cek 
			
			$tamb = "Room Charge Kelas";
			$desc = "Room Charge ".$rs_hotel->fields['class_name'];
			
			//sql cek kesatu tambahan kamar by rino
			$sql_chek1=$base->dbgetone("SELECT COUNT(regpid) FROM bill_patient_row 
										WHERE bphid = 7 and regpid = $regpid 
										AND (description) like '%%".$desc."%%' 
										--AND (title) like ('%%(Tambahan dari Kasir)%%')
										AND date (input_date)= DATE('$tgl1')");
			
			if ($sql_chek1>0){
		
				//$alert ="Kamar Gagal Disimpan,Sudah ada kamar untuk tanggal $tgl1 dan Kamar ".$rs_hotel->fields['class_name'];
				die('<script language="javascript">	alert("Room Charge gagal Disimpan,Sudah ada kamar untuk tanggal '.$tgl1.' dan Kamar '.$rs_hotel->fields['class_name'].'");	
				window.location.replace(\'?mod=view_bill_controller_popup&cmd=tambahan_komponen&pid='.$pid.'&regpid='.$regpid.'&'.MYSID.'\');
				</script>');
			}
			
			//sql cek kedua tambahan kamar by rino 			
			$sql_chek2=$base->dbgetone("SELECT date(discharge_date) FROM regpatient WHERE regpid=".$regpid);	
			$reg_date=$base->dbgetone("SELECT date(reg_date) FROM regpatient WHERE regpid=".$regpid);	
			
			$sql_chek2= $dp->iddate2isodate($sql_chek2);
			//echo "$tgl1<br>$sql_chek3<br>";
		
			if ($sql_chek2!='--'){
			//echo "masuk";
				if (strtotime($tgl1)>strtotime($sql_chek2)){
				//echo"masuk2";
					die('<script language="javascript">	alert("Room Charge Gagal Disimpan,Tanggal '.$tgl1.' Tidak Boleh Melebihi '.$sql_chek2.'");	
					window.location.replace(\'?mod=view_bill_controller_popup&cmd=tambahan_komponen&pid='.$pid.'&regpid='.$regpid.'&'.MYSID.'\');
					</script>');
				}
			}				
			if ($reg_date!='--'){
			//echo "masuk";
				if (strtotime($tgl1)<strtotime($reg_date)){
				//echo"masuk2";
					die('<script language="javascript">	alert("Room Charge Gagal Disimpan,Tanggal '.$tgl1.' Tidak Boleh Sebelum Tanggal Registrasi '.$reg_date.'");	
					window.location.replace(\'?mod=view_bill_controller_popup&cmd=tambahan_komponen&pid='.$pid.'&regpid='.$regpid.'&'.MYSID.'\');
					</script>');
				}
			}
				
			//sql cek ketiga tambahan kamar by rino 
			$sql_chek3 = $base->dbgetone("SELECT COUNT(regpid) 
										FROM bill_patient_row WHERE bphid = 7 and regpid = ".$regpid."
										AND (title) like ('%%(Tambahan dari Kasir)%%') 
										AND date (input_date)= DATE('$tgl1')");
			if($sql_chek3>2){
			//echo "masuk";
				die('<script language="javascript">	alert("Room Charge Gagal Disimpan,Tidak boleh Melebihi dari 2 kali dengan tanggal '.$tgl1.' yang sama..");	
					window.location.replace(\'?mod=view_bill_controller_popup&cmd=tambahan_komponen&pid='.$pid.'&regpid='.$regpid.'&'.MYSID.'\');
					</script>');
			}
			//echo "$desc";
			//die('test');
			
			$rec['regpid'] 			= $regpid;
			$rec['bphid'] 			= $newk;
			$rec['bill_id'] 		= -7;
			$rec['coaid'] 			= $rs_hotel->fields['coaid'];
			$rec['title'] 			= '(Tambahan dari Kasir)';
			$rec['doctor_id'] 		= $newk_doctor_id;
			$rec['description'] 	= $desc;
			$rec['bphid_type'] 		= '';
			$rec['modify_id'] 		= $_SESSION['userdata']->pid;
			$rec['create_id'] 		= $_SESSION['userdata']->pid;
			//$rec['input_date'] ='now();
			$rec['bphid_type']		= 0;
			#$rec['input_date']		= $this->get_var('tgl1').' '.date('H:i:s');
      $rec['input_date']    = $tanggal_input;
			$rec['numcount'] 		= 1;
			$rec['fgid']			= $fgid;
			$rec['amount'] 			= $sql_tarif;
			$rec['real_amount'] 	= $sql_tarif;
			$rec['sales_rs'] 		= $sql_tarif;
			$rec['sales_rs_orig']   = $sql_tarif;
			$rec['base_id']			= $newk_id;
			$rec['periode_id'] 		= $periode_id;
			
			$jumlah = $newk_jml;
			if ($jumlah>1){
			//echo "$jumlah okey";
				for($i=0;$i<$jumlah;$i++){
					
					$spt = "SELECT * FROM bill_patient_row WHERE 1=2";
					$rpt = $base->dbquery($spt);
					$sqli = $base->db->getInsertSQL($rpt,$rec);	
				}
			}else {
				$spt = "SELECT * FROM bill_patient_row WHERE 1=2";
				$rpt = $base->dbquery($spt);
				$sqli = $base->db->getInsertSQL($rpt,$rec);	
			}
			
			$use_service = $base->dbgetone("SELECT data FROM configs_rs WHERE confname = 'hotel_use_service_cost'");
			if($use_service=='t')
			{
				$coaid_service = $base->dbgetone("SELECT b.coaid FROM configs_rs a,gl_coa b WHERE a.confname = 'hotel_use_service_cost_coacode' AND a.data = b.coacode");
	  			$bill_name = $base->dbgetone("SELECT data FROM configs_rs WHERE confname = 'hotel_use_service_cost_bill_name'");
				
				$rec['regpid'] 			= $regpid;
				$rec['bphid'] 			= 15;
				$rec['bill_id'] 		= 15;
				$rec['coaid'] 			= $coaid_service;
				$rec['title'] 			= '(Tambahan dari Kasir)';
				$rec['doctor_id'] 		= $newk_doctor_id;
				$rec['description'] 	= $bill_name;
				$rec['bphid_type'] 		= '';
				$rec['modify_id'] 		= $_SESSION['userdata']->pid;
				$rec['create_id'] 		= $_SESSION['userdata']->pid;
				$rec['bphid_type']		= 0;
				$rec['input_date']		= $this->get_var('tgl1').' '.date('H:i:s');
				$rec['numcount'] 		= $jumlah;
				$rec['fgid']			= $fgid;
				$rec['amount'] 			= $sql_service * $jumlah;
				$rec['real_amount'] 	= $sql_service * $jumlah;
				$rec['sales_rs'] 		= $sql_service * $jumlah;
				$rec['sales_rs_orig']   = $sql_service * $jumlah;
				$rec['base_id']			= $newk_id;		
					
				$spt = "SELECT * FROM bill_patient_row WHERE 1=2";
				$rpt = $base->dbquery($spt);
				$sqlsvc = $base->db->getInsertSQL($rpt,$rec);	
				
				$ok = $base->dbquery($sqlsvc);	
			}
			
			$use_drjaga = $base->dbgetone("SELECT data FROM configs_rs WHERE confname = 'hotel_use_doctor_cost'");
			if($use_drjaga=='t')
			{
				$coaid_drjaga = $base->dbgetone("SELECT b.coaid FROM configs_rs a,gl_coa b WHERE a.confname = 'hotel_use_doctor_cost_coacode' AND a.data = b.coacode");
	  			$bill_name = $base->dbgetone("SELECT data FROM configs_rs WHERE confname = 'hotel_use_doctor_cost_bill_name'");
				
				$rec['regpid'] 			= $regpid;
				$rec['bphid'] 			= 25;
				$rec['bill_id'] 		= 25;
				$rec['coaid'] 			= $coaid_drjaga;
				$rec['title'] 			= '(Tambahan dari Kasir)';
				$rec['doctor_id'] 		= $newk_doctor_id;
				$rec['description'] 	= $bill_name;
				$rec['bphid_type'] 		= '';
				$rec['modify_id'] 		= $_SESSION['userdata']->pid;
				$rec['create_id'] 		= $_SESSION['userdata']->pid;
				$rec['bphid_type']		= 0;
				$rec['input_date']		= $this->get_var('tgl1').' '.date('H:i:s');
				$rec['numcount'] 		= $jumlah;
				$rec['fgid']			= $fgid;
				$rec['amount'] 			= $sql_drjaga * $jumlah;
				$rec['real_amount'] 	= $sql_drjaga * $jumlah;
				$rec['sales_rs'] 		= $sql_drjaga * $jumlah;
				$rec['sales_rs_orig']   = $sql_drjaga * $jumlah;
				$rec['base_id']			= $newk_id;		
					
				$spt = "SELECT * FROM bill_patient_row WHERE 1=2";
				$rpt = $base->dbquery($spt);
				$sqldrjaga = $base->db->getInsertSQL($rpt,$rec);	
				
				$ok = $base->dbquery($sqldrjaga);	
			}
		}else if ($newk == '8'){ //UNTUK KELEBIHAN VISITE DOKTER
        			//if($_SESSION['userdata']->pid=='1')$base->db->debug = true;
				$hcid		= $this->get_var('newk_hcid');
				$newk_id 	= $this->get_var('newk_id');
				
					//cek registrasi
					$sql_chek2 = $base->dbgetone("SELECT to_char(reg_date,'YYYY-MM-DD') FROM regpatient WHERE regpid=".$regpid);	
					// $sql_chek2= $dp->iddate2isodate($sql_chek2);
					$tgl_sekarang = date('d-m-Y');
					
                    
//                    die($tgl1.' = '.$tgl_sekarang);

//hanya untuk hari sekarang dan hari kemaren sebelum tanggal reg,hari besok sudah tidak boleh

                    $tgl_a = explode ("-", $tgl1);
                    $tgl_aa = $tgl_a[2]."-".$tgl_a[1]."-".$tgl_a[0];

                    $tgl_b = explode ("-", $tgl_sekarang);
                    $tgl_bb = $tgl_b[2]."-".$tgl_b[1]."-".$tgl_b[0];

					if ($tgl_aa > $tgl_bb){
						//echo"masuk2";
							die('<script language="javascript">	alert("add Visite Gagal,Tanggal '.$tgl1.' Tidak Boleh Melebihi tanggal hari ini '.$tgl_sekarang.'");	
							window.location.replace(\'?mod=view_bill_controller_popup&cmd=tambahan_komponen&pid='.$pid.'&regpid='.$regpid.'&'.MYSID.'\');
							</script>');
					}
					if ($sql_chek2!=''){
						if ($tgl_aa < $sql_chek2){
							die('<script language="javascript">	alert("add Visite Gagal,Tanggal '.$tgl1.' Tidak Boleh Lebih Kecil Tanggal Registrasi '.$sql_chek2.'");	
							window.location.replace(\'?mod=view_bill_controller_popup&cmd=tambahan_komponen&pid='.$pid.'&regpid='.$regpid.'&'.MYSID.'\');
							</script>');
								
						}
					}
				//tarif
				$sql_visite = "SELECT * FROM doctor_tarif_visite WHERE pid='$newk_id' and fgid='$fgid' AND hcid=".$hcid." and date(periode_start) <= date('$periode_date') and is_active IS TRUE";
				$rs_visite = $base->dbquery($sql_visite);
				$tarif = $rs_visite->fields['tarif_khusus'] + $rs_visite->fields['tarif_khusus_p'];
				
				if ($tarif <=0){
					die('<script language="javascript">	alert("Gagal Simpan, Setup Harga Belum Dibuat");	
					window.location.replace(\'?mod=view_bill_controller_popup&cmd=tambahan_komponen&pid='.$pid.'&regpid='.$regpid.'&'.MYSID.'\');
					</script>');
				}
				
				$did_doc = $base->dbgetone ("SELECT b.did FROM doctor_dept b, emp c WHERE b.empid=c.empid AND
    										c.pid=$newk_id LIMIT 1");
											
				$sql_coa ="SELECT coaid,coaid_cost,coaid_provision FROM department_coa a WHERE a.did='$did_doc' AND a.mytype='consult_in'";
				$rs_coa = $base->dbquery($sql_coa);
				
				$name_doctor = $this->_get_doctor_name($base,$newk_id);
				$desc = "Entry to system for billing concern";
                // $jam  = $this->get_var('hhh');
                // $menit  = $this->get_var('iii');
				$tanggal_kunjungan = $tgl1.' '.$jam.':'.$menit; //date('H:i:s');

				$is_doc_rep = $this->get_var('is_doc_rep');
				$doc_rep = $this->get_var('doc_rep');				
				
				$rec['regpid'] = $regpid;
				$rec['pid'] = $newk_id;
				if ($did!=0){
					$rec['did'] = $did;
				}
				$rec['tgl_kunjungan'] = $tanggal_kunjungan;
				$rec['diagnosa'] = $desc;
				$rec['status'] = 1;
				$rec['modify_id'] 	= $_SESSION['userdata']->pid;
				$rec['create_id'] 	= $_SESSION['userdata']->pid;
				$rec['hcid']	= $hcid;
				$rec['is_addcomponent']	= 't';
				
				if ($is_doc_rep == 'yes')
					$rec['replacement_doc_id'] = $doc_rep;				
				
				$spt = "SELECT * FROM kunjungan_dokter WHERE 1=2";
				$rpt = $base->dbquery($spt);
				$sqli = $base->db->getInsertSQL($rpt,$rec);
				//die($sqli);
		
		}
		
		//echo '<pre>';
		//print_r($rec);
		//echo '</pre>';
		$ok = $base->dbquery($sqli);
				
		// untuk kebutuhan ada inputan tindakan harga secara manual
		if($newk == '3')  // UNTUK TINDAKAN
		{			
			$harga_manual = $this->get_var('harga_manual');
			$sqconf = "select data from configs_rs where confname='add_komponen_harga_tindakan'";
			$rsconf = $base->dbQuery($sqconf);
			if(!$rsconf->EOF && $rsconf->fields['data']=='t' && $harga_manual>0) 
			{
				$ptid = $base->dbGetOne("select currval('patient_tindakan_ptid_seq')");
				$sql_manual = "SELECT * FROM bill_patient_row WHERE bphid=3 and bill_id=$ptid";
				$rs_manual = $base->dbquery($sql_manual);
				
				$rec_manual['amount'] = $harga_manual;
				$rec_manual['real_amount'] = $harga_manual;
				$rec_manual['cost_dr'] = $harga_manual - ($rs_manual->fields['cost_jp']+$rs_manual->fields['cost_other']+$rs_manual->fields['sales_rs']);
				$rec_manual['cost_dr_orig'] = $harga_manual - ($rs_manual->fields['cost_jp']+$rs_manual->fields['cost_other']+$rs_manual->fields['sales_rs']);
												
				$sqli = $base->db->getUpdateSQL($rs_manual,$rec_manual);
				if($ok) $base->dbquery($sqli);
			}
		}
		
		
		if($base->db->debug == true)
		{
			$base->db->rollBackTrans();
			die('DEBUG');
		}
		
		//erik nambah terkait cn
		if($from_cn!=''){
			if(!$ok || $base->db->debug) 
			{
				return false;
			} 
			else
			{		
				return true;
			}
		}
		
		if($ok)
		{
			$base->db->commitTrans();
			die('<script language="javascript">	'.$msg.'alert(\'DATA SUDAH DISIMPAN\');	
					//window.opener.location.replace(\'?mod=view_bill_controller&pid='.$pid.'&add_treatment=t&regpid='.$regpid.'&'.MYSID.'\');
					window.opener.location.reload();
					window.close();
				</script>');
		}
		else
		{
			$base->db->rollBackTrans();
			die('<script language="javascript">	alert(\'DATA GAGAL DISIMPAN\');	
					//window.opener.location.replace(\'?mod=view_bill_controller&pid='.$pid.'&add_treatment=t&regpid='.$regpid.'&'.MYSID.'\');
					window.opener.location.reload();
					window.close();
				</script>');
		}
	}/*}}}*/
    
    function sub_get_adm_ranap($base)/*{{{*/
    {   
		#if($this->S['userdata']->pid==1)$base->db->debug = true;
        $tpl = $base->_get_tpl('view_bill_xml.html');
        $tpl->defineDynamicBlock(array('row','head'));
        
        $regpid = $this->get_var('regpid');
        $dijamin = $this->get_var('dijamin',0);
        $subtotal = $this->get_var('subtotal',0);
        $max_no = $this->get_var('maxno');
		  
		$sql = "SELECT COALESCE(b.hcid,0) as hcid, COALESCE(c.fgid,1) as fgid, a.ifirm_id, to_char(a.discharge_date,'DD Mon YYYY HH24:MI:SS') as tgl_pulang
						, a.discharge_date,a.reg_date, a.plid
				FROM regpatient a
						LEFT JOIN vhotel_allbed b ON a.current_bed_nr=b.hbid
						LEFT JOIN regpatient_insurance d ON a.regpid = d.regpid
						LEFT JOIN insurance_firm c ON COALESCE(d.ifirm_id, a.ifirm_id) = c.ifirm_id
				WHERE a.regpid={$regpid}";		
		$rs_reg  = $base->dbquery($sql);
		
		$plid 			= $rs_reg->fields['plid'];
		$fgid 			= $rs_reg->fields['fgid'];
		$ifirm_id 		= $rs_reg->fields['ifirm_id'];
		$ins_pay_type 	= $rs_reg->fields['ins_pay_type'];
        $tgL_pulang 	= $rs_reg->fields['tgl_pulang'];
		
		$discharge_date = $rs_reg->fields['discharge_date'];
		$periode_date 	= $this->_get_tanggal_periode_tarif($base,$regpid,$rs_reg->fields['reg_date']);
		
		$cek3 = $base->dbgetone("SELECT 1 FROM regpatient WHERE regpid = $regpid AND current_dept_nr = 26");
		if($cek3 == 1){
      $hcid=0;
    }else{
      $hcid 		= $rs_reg->fields['hcid'];
    }

		$hcid 		= $base->dbgetone("SELECT get_effective_hcid(".$hcid.", ".$regpid.")");	
					
        $cek1 = $base->dbGetOne("SELECT 1 FROM regpatient WHERE regpid={$regpid} AND is_discharged='t' AND is_inpatient='t' ");
        $cek2 = $base->dbGetOne("SELECT 0 FROM bill_patient_row WHERE regpid={$regpid} AND bphid=24 AND bill_id=0");
	$cek3 = $base->dbgetone("SELECT 1 FROM regpatient WHERE regpid = $regpid AND current_dept_nr = 26");
	$cek4 = $base->dbGetOne("SELECT 1 FROM bill_patient_row WHERE regpid={$regpid} AND bphid=24 AND bill_id=0 AND bpid IS NOT NULL");
		        
        $tpl->assign(array(
            'COL_HIDE'  => ($ifirm_id == 0) ? 'hidden="true"' : '', 
            'head'  => '',
    ));

	# start perhitungan adm jasa keperawatan - 7 oktober 2020

           $dijamin_persen = $dijamin/$subtotal;
           $total_jasa = $base->dbGetOne("SELECT
                                    CASE WHEN is_min='t' AND persentasi*{$subtotal}/100 < harga_min THEN harga_min
                                        WHEN is_max='t' AND persentasi*{$subtotal}/100 > harga_max THEN harga_max
                                        ELSE persentasi*{$subtotal}/100 END
                                    FROM adm_jasa_perawat
                  WHERE fgid={$fgid} AND
                      ".$sql_ifirm."
                      periode_start <= '".$periode_date."' AND is_active ='t' AND
                      persentasi > 0
                  ORDER BY periode_start DESC
                  LIMIT 1");
                      $total_dijamin_jasa = $base->dbGetOne("SELECT
                                    CASE WHEN is_min='t' AND persentasi*{$subtotal}/100 < harga_min THEN {$dijamin_persen}*harga_min
                                        WHEN is_max='t' AND persentasi*{$subtotal}/100 > harga_max THEN {$dijamin_persen}*harga_max
                                        ELSE persentasi*{$dijamin}/100 END
                                    FROM adm_jasa_perawat
                  WHERE fgid={$fgid} AND
                      ".$sql_ifirm."
                      periode_start <= '".$periode_date."' AND is_active ='t' AND
                      persentasi > 0
                  ORDER BY periode_start DESC
                  LIMIT 1");
//           echo $subtotal. " + " .$total_jasa;
           $subtotal  = $subtotal + $total_jasa;
           $dijamin  = $dijamin + $total_dijamin_jasa;
        # end perhitungan adm jasa keperawatan - 7 oktober 2020
       
		// if($_SESSION['userdata']->pid==1) echo $tgL_pulang;
 
        if(($cek1 == 1 or $cek3 == 1) && $cek2 != 1 && $subtotal != 0)
        {
            $type = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='perhitungan_biaya_adm'");
						/* BIAYA ADMIN RANAP MENGACU KE PENJAMIN KE DUA 2024-12-18 */
						$sql_admin = "SELECT COALESCE(b.fgid,1)
							FROM regpatient a
							LEFT JOIN regpatient_insurance c ON a.regpid = c.regpid
							LEFT JOIN insurance_firm b ON COALESCE(c.ifirm_id, a.ifirm_id) = b.ifirm_id
							WHERE a.regpid='".$regpid."'";
						$fgid_admin  = $base->dbGetOne($sql_admin);
						/* BIAYA ADMIN RANAP MENGACU KE PENJAMIN KE DUA 2024-12-18 */
            //if(!$fgid_admin) $fgid_admin = $fgid;
            switch($type)
            {
                case 'Persentasi' :
                    //$subtot_billed = $base->dbGetOne("SELECT SUM(amount+potongan) FROM bill_patient_row WHERE regpid={$regpid} AND COALESCE(bpid,0) <> 0");
                    //$dijamin_billed = $base->dbGetOne("SELECT SUM(potongan) FROM bill_patient_row WHERE regpid={$regpid} AND COALESCE(bpid,0) <> 0");
                    
                    //$subtotal += $subtot_billed;
                    //$dijamin += $dijamin_billed;
                    $dijamin_persen = $dijamin/$subtotal;

                    // cek penjamin
                    if($ifirm_id!='')
	                    $cek_ifirm_id = $base->dbgetone("SELECT ifirm_id 
					                    				FROM adm_firm_group_inap 
														WHERE fgid={$fgid_admin} AND 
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

                    //untuk ODC disamain aja dengan rawat inap
                    //if($cek3!=1){ 
                    //echo $subtotal;
			# kalo bill kedua
			if($cek4 == 1){
				$value = $base->dbGetOne("SELECT
                                    CASE WHEN is_max='t' AND persentasi*{$subtotal}/100 > harga_max THEN harga_max
                                        ELSE persentasi*{$subtotal}/100 END
                                    FROM adm_firm_group_inap
                                                                        WHERE fgid={$fgid_admin} AND
                                                                                        ".$sql_ifirm."
                                                                                        periode_start <= '".$periode_date."' AND is_active ='t' AND
                                                                                        persentasi > 0
                                                                        ORDER BY periode_start DESC
                                                                        LIMIT 1");
			}
			else {
                    	$value = $base->dbGetOne("SELECT 
                                    CASE WHEN is_min='t' AND persentasi*{$subtotal}/100 < harga_min THEN harga_min
                                        WHEN is_max='t' AND persentasi*{$subtotal}/100 > harga_max THEN harga_max
                                        ELSE persentasi*{$subtotal}/100 END
                                    FROM adm_firm_group_inap 
									WHERE fgid={$fgid_admin} AND 
											".$sql_ifirm."
											periode_start <= '".$periode_date."' AND is_active ='t' AND 
											persentasi > 0 
									ORDER BY periode_start DESC , persentasi
									LIMIT 1");
			}
                    	$value_dijamin = $base->dbGetOne("SELECT 
                                    CASE WHEN is_min='t' AND persentasi*{$subtotal}/100 < harga_min THEN {$dijamin_persen}*harga_min
                                        WHEN is_max='t' AND persentasi*{$subtotal}/100 > harga_max THEN {$dijamin_persen}*harga_max
                                        ELSE persentasi*{$dijamin}/100 END
                                    FROM adm_firm_group_inap 
									WHERE fgid={$fgid_admin} AND 
											".$sql_ifirm."
											periode_start <= '".$periode_date."' AND is_active ='t' AND 
											persentasi > 0 
									ORDER BY periode_start DESC 
									LIMIT 1");
                    /*}else {
						$value = $subtotal*(5/100);
					}*/
                    break;
                case 'Perkelas' :
                    $value = $base->dbGetOne("SELECT tarif_adm 
											  FROM adm_inap_tarif 
											  WHERE fgid={$fgid_admin} AND hcid={$hcid} AND 
													periode_start <= '".$periode_date."' AND is_active ='t' AND tarif_adm > 0 
											  ORDER BY periode_start DESC 
											  LIMIT 1");
                    $value_dijamin = ($ifirm_id <> 0) ? $value : 0;
                    $value_dijamin = ($ins_pay_type == 1) ? 0 : $value_dijamin; //klo dijamin sejumlah uang, adm nya wajib bayar
                    break;
                default: 
                    $value = 0;
                    break;
            }

	    # kalo masih ada adm dan merupakan bill kedua
	    $ambil_max = $base->dbGetOne("SELECT harga_max FROM adm_firm_group_inap WHERE fgid = {$fgid_admin} AND ".$sql_ifirm." periode_start <= '".$periode_date."' AND is_active ='t' ORDER BY periode_start DESC LIMIT 1");
            if($value > 0 && $cek4 == 1){
                    $ifirm_bpjs_new = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs_new'");
		    $ifirm_bpjs_new = explode(',',$ifirm_bpjs_new);

		    $check_cob = $base->dbGetOne("SELECT count(riid) FROM regpatient_insurance WHERE regpid = $regpid");

		    $saved_adm = $base->dbGetOne("SELECT sum(b.amount+b.potongan) 
			    FROM bill_patient a
			    INNER JOIN bill_patient_row b ON b.bpid = a.bpid
			    WHERE a.regpid = $regpid AND b.bphid = 24 AND b.bill_id = 0");
		    $akumulasi_adm = $value + $saved_adm;

                    if(($ifirm_id && in_array($ifirm_id, $ifirm_bpjs_new)) || $check_cob != 0){
			# kalo penjamin bpjs / COB maka muncul cuman sekali
			# ralat: katanya untuk penjamin bpjs / COB maka biaya admin nya muncul terus [21 JUL 2026]
                        # $value = 0;
		    } else if($saved_adm >= $ambil_max){
			# kalo adm yang sudah di simpan sudah mencapai max maka gak perlu munculin lagi adm nya
		    	$value = 0;
		    } else if($akumulasi_adm > $ambil_max){
			# jika akumulasi adm (adm sekarang + sum adm yang sudah di simpan) melebihi max
			# maka adm sekarang adalah sisa nya
                        $value = $ambil_max - $saved_adm;
                    }
            } else {
                    # jika sudah mencapai max, jumlah adm ranap mengambil nilai max
                    # dan masuk kedalam dijamin tidak di split ke wajib bayar
                    if($value >= $ambil_max){
                            $value = $ambil_max;
                    }
            }
            
            if($value == 0)
            {
                $tpl->assign('row', '');
            }
            else
            {
				// cek promo
				$mypromodiscount = $this->sub_get_diskon_promo($base, $plid, 24, 0, 0, $value);
					
				$bill_type 	= $mypromodiscount['disc_type'];
					
				if($bill_type!='') 
				{					
					$promotxt	= "<font color='red'><b> [PROMO][Discount]</b></font>";
					$discount_p = $mypromodiscount['discount_percent'];
					$discount 	= $mypromodiscount['discount_amount'];
					
					$bill_type = 'd'; // adm selalu diskon all, karena ngga ada share dr nya
					
					if($discount!='')
					{
						if($discount > $value)
							$discount = $value;
						
						$discount_p = $discount / $value * 100;
					}
					else
					{
						$discount = $discount_p / 100 * $value;
					}
					
					$value_dijamin	= $discount_p / 100 * $value_dijamin;
				}
				
				if($discount==0)		
				{
					$bill_type	= 'n';
					$promotxt	= "";
					$discount_p = "";
					$discount 	= "";
					$plid 		= "";
				}
								
				//$ket = ($cek3 == 1)? "Biaya Administrasi" : "Biaya Administrasi Rawat Inap";
				$ket = ($cek3 == 1)? "Biaya Administrasi" : $base->dbGetOne("SELECT hdrname FROM bill_patient_header WHERE bphid=24");
				
				 if($_SESSION['userdata']->pid==1){ 
//				 	echo round($value_dijamin).'tesss';
				 }
				 if($value_dijamin == '0.00000000000000000000'){
				 	$value_dijamin = round($value_dijamin);
				 }
                $tpl->assignDynamic('row', array(
                    'NO'        => ++$max_no,
                    'ID'        => 0,
                    'TGL'       => ($tgL_pulang !='') ? $tgL_pulang : date('d M Y H:i:s'),
					'KET'		=> "<![CDATA[".iconv("UTF-8","UTF-8//IGNORE",$ket).$promotxt."]]>",
                    'UNIT'      => 1,
                    'THARGA'       => $value,
                    'DISCOUNT_TYPE' => $bill_type,
                    'OPT_DISC_CAMPURAN' => '', // BG-245872-TC105634-jurnal_diskon_campuran[AI] baris tambahan sistem, tidak pernah diskon campuran
                    'DISCOUNT_P'    => $discount_p, 
                    'DISCOUNT_RP'   => $discount,
                    'DISCOUNT_RP_ORIG'   => $discount,
                    'DIJAMIN_P' => '',
		    'DIJAMIN'   => $value_dijamin,
                    'DIJAMIN_ORIG'   => $value_dijamin,
                    'WAJIB'     => $value - $discount - $value_dijamin,
                    'WAJIB_ORIG'     => $value - $discount - $value_dijamin,
                    //'BPHEADER' => ($cek3 == 1)?'Biaya Administrasi Rawat Jalan':$base->dbGetOne("SELECT hdrname FROM bill_patient_header WHERE bphid=24"),
                    'BPHEADER' => $ket,
                    'COST_DR'   => 0,
                    'SALES_RS'   => $value - $discount,
                    'COST_DR_ORIG'   => 0,
                    'SALES_RS_ORIG'   => $value,
                    'IS_PAKET'  => 'f',
					'TARIF_JKID'	=> $value_dijamin,
					'BPHID'	=> 24,
					'DISC_WAJIB_BAYAR'	=> '',
					'FLAGCOLOR'			=> '',
					'PLID'			=> $plid,
                ));
                $tpl->parseConcatDynamic('row');
            }
        }
        else
        {
            $tpl->assign('row', '');
        }
        
        $this->tpl = $tpl;
    }/*}}}*/
    
    function sub_get_materai($base)/*{{{*/
    {   
	    //$base->db->debug = true;
        $tpl = $base->_get_tpl('view_bill_xml.html');
        $tpl->defineDynamicBlock(array('row','head'));
        
        $regpid = $this->get_var('regpid');
        $subtotal = $this->get_var('subtotal',0);
        $dijamin = $this->get_var('dijamin',0);
        $max_no = $this->get_var('maxno');
		
		$set_disc_type = $this->get_var('set_disc_type','n');
		$set_disc = $this->get_var('set_disc');
		$set_dijamin = $this->get_var('set_dijamin');
		
		$sql = "SELECT COALESCE(b.hcid,0) as hcid, COALESCE(c.fgid,1) as fgid, a.ifirm_id, to_char(a.discharge_date,'DD Mon YYYY HH24:MI:SS') as tgl_pulang
						, a.discharge_date, a.plid, a.is_inpatient, a.ins_pay_type
				FROM regpatient a
						JOIN vhotel_allbed b ON a.current_bed_nr=b.hbid
						LEFT JOIN insurance_firm c ON a.ifirm_id = c.ifirm_id
				WHERE a.regpid={$regpid}";		
		$rs_reg  = $base->dbquery($sql);
		
		$plid 			= $rs_reg->fields['plid'];
		$fgid 			= $rs_reg->fields['fgid'];
		$ifirm_id 		= $rs_reg->fields['ifirm_id'];
		$ins_pay_type 	= $rs_reg->fields['ins_pay_type'];
        $tgL_pulang 	= $rs_reg->fields['tgl_pulang'];
        $is_inpatient 	= $rs_reg->fields['is_inpatient'];
				
        $cek1 = $base->dbGetOne("SELECT 1 FROM regpatient WHERE regpid={$regpid} AND is_discharged='t' AND is_inpatient='t' ");
        $cek3 = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'menggunakan_biaya_materai' ");
        $cek4 = $base->dbGetOne("SELECT 1 FROM bill_patient_row WHERE regpid={$regpid} AND bphid=24 AND bill_id<0 AND description LIKE('%Materai%')");
        
        $tpl->assign(array(
            'COL_HIDE'  => ($ifirm_id == 0) ? 'hidden="true"' : '', 
            'head'  => '',
        ));
        
        $tgL_pulang = $base->dbGetOne("SELECT to_char(discharge_date,'DD Mon YYYY HH24:MI:SS') FROM regpatient WHERE regpid={$regpid} AND is_discharged='t'  AND discharge_date is not null AND is_inpatient='t' ");
		
		$periode_date = $this->_get_tanggal_periode_tarif($base,$regpid,$tgL_pulang);
		
        if($cek1 == 1 && $cek3 == 't' && $cek4 != 1 && $subtotal != 0)
        {
			// ngga perlu biaya > 0 karena bisa jadi ngga ditagih
			$sql = "SELECT biaya 
					FROM materai 
					WHERE coalesce(biaya_min,0) <= ".$subtotal." AND coalesce(biaya_max,0) > ".$subtotal." AND 
						  periode_start <= '".$periode_date."' AND is_active ='t'
					ORDER BY periode_start DESC
					LIMIT 1";
			$value = $base->dbgetone($sql);
			
            if($value == 0 || $value == '')
            {
                $tpl->assign('row', '');
            }
            else
            {
				if($ifirm_id > 0)
					$value_dijamin = ($ins_pay_type == '1') ? 0 : $value;
						
				// cek promo
				$mypromodiscount = $this->sub_get_diskon_promo($base, $plid, 24, 0, 0, $value);
					
				$bill_type 	= $mypromodiscount['disc_type'];
					
				if($bill_type!='') 
				{					
					$promotxt	= "<font color='red'><b> [PROMO][Discount]</b></font>";
					$discount_p = $mypromodiscount['discount_percent'];
					$discount 	= $mypromodiscount['discount_amount'];
					
					$bill_type = 'd'; // adm selalu diskon all, karena ngga ada share dr nya
					
					if($discount!='')
					{
						if($discount > $value)
							$discount = $value;
						
						$discount_p = $discount / $value * 100;
					}
					else
					{
						$discount = $discount_p / 100 * $value;
					}
					
					$value_dijamin	= $discount_p / 100 * $value_dijamin;
				}
				
				if($discount==0)		
				{
					$bill_type	= 'n';
					$promotxt	= "";
					$discount_p = "";
					$discount 	= "";
				}
							
				$ket = ($is_inpatient == 't')? "Biaya Administrasi" : $base->dbGetOne("SELECT hdrname FROM bill_patient_header WHERE bphid=24");

                $tpl->assignDynamic('row', array(
                    'NO'        => ++$max_no,
                    'ID'        => -1,
                    'TGL'       => date('d M Y H:i:s'),
					'KET'		=> "<![CDATA[".iconv("UTF-8","UTF-8//IGNORE","Materai").$promotxt."]]>",
                    //'KET'       => "Materai",
                    'UNIT'      => 1,
                    'THARGA'       => $value,
                    'DISCOUNT_TYPE' => $bill_type,
                    'OPT_DISC_CAMPURAN' => '', // BG-245872-TC105634-jurnal_diskon_campuran[AI] baris tambahan sistem, tidak pernah diskon campuran
                    'DISCOUNT_P'    => $discount_p, 
                    'DISCOUNT_RP'   => $discount,
                    'DISCOUNT_RP_ORIG'   => $discount,
                    'DIJAMIN_P' => '',
                    'DIJAMIN'   => $value_dijamin,
                    'DIJAMIN_ORIG'   => $value_dijamin,
                    'WAJIB'     => $value - $discount - $value_dijamin,
                    'WAJIB_ORIG'     => $value - $discount - $value_dijamin,
                    //'BPHEADER' => $base->dbGetOne("SELECT hdrname FROM bill_patient_header WHERE bphid=24"),
                    'BPHEADER' => $ket,
                    'COST_DR'   => 0,
                    'SALES_RS'   => $value - $discount,
                    'COST_DR_ORIG'   => 0,
                    'SALES_RS_ORIG'   => $value,
                    'IS_PAKET'  => 'f',
					'FLAGCOLOR'			=> ''
                ));
                $tpl->parseConcatDynamic('row');
            }
        }
        else
        {
            $tpl->assign('row', '');
        }
        
        $this->tpl = $tpl;
    }/*}}}*/
	
    function sub_check_patient_notes($base)/*{{{*/
    {
        $regpid = $this->get_var('regpid');
        $sql = "SELECT * FROM note_patient WHERE regpid={$regpid} AND is_closed='f'";
        $rs = $base->dbQuery($sql);
        
        if($rs->EOF)
            echo 0;
        else
            echo 1;
        
        exit;
    }/*}}}*/
	
	function sub_getPriceTindakan($base)
	{
		$pid = $this->get_var('pid');
		$regpid = $this->get_var('regpid');
		$ptiid = $this->get_var('newk_id');
		$hcid = $this->get_var('newk_hcid');
		$doctor_id = $this->get_var('newk_doctor_id');
		$sql_ttid = "select ttid from person where pid={$doctor_id}";
		$ttid = $base->dbGetOne($sql_ttid);
		if($ttid=='') $ttid = 1;
		$sql_fgid = "SELECT b.fgid FROM regpatient a, insurance_firm b WHERE a.ifirm_id = b.ifirm_id AND a.regpid={$regpid}";
		$fgid = $base->dbGetOne($sql_fgid);
		if($fgid=='') $fgid = 1;
		$qty = $this->get_var('newk_value');
		
		$sql = "select tarif_tdk from poly_tdk_tarif where ptiid={$ptiid} and hcid={$hcid} and ttid={$ttid} and fgid={$fgid}";
		$tarif_tdk = $base->dbGetOne($sql);
		
		// jika tidak ada tarifnya, cari tarif dengan kategori group standard
		if($tarif_tdk=='' || $tarif_tdk==0) {
			$sql = "select tarif_tdk from poly_tdk_tarif where ptiid={$ptiid} and hcid={$hcid} and ttid={$ttid} and fgid=1";
			$tarif_tdk = $base->dbGetOne($sql);			
		}
		
		if($tarif_tdk > 0) {
			$data['tarif'] = $tarif_tdk;
			$data['msg'] = '';
		} else {
			$data['tarif'] = 0;
			$data['msg'] = $base->getLang('Belum ada tarif');
		}
		
		header("Content-Type: application/json");
		echo json_encode($data);
		die;
	}

	function sub_get_sisa_plafon($base)
	{
		$empid = $this->get_var('empid');
		
		$sisa_plafon = $base->dbgetone("SELECT get_sisa_plafon(".$empid.")");
		
		header("Content-Type: application/json");
		echo json_encode($sisa_plafon);
		die;
	}/*}}}*/
				
	function sub_set_disc_member ($base)/*{{{*/
  	{
  		#if ($_SESSION['userdata']->pid==1) $base->db->debug = true;

		$base->db->beginTrans();
		
		$bprid = $this->get_var('bprid');
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		$disc_no = $this->get_var('disc_no');
		$stat = $this->get_var('stat');
		$user_id = $_SESSION['userdata']->pid;

		$cek_amount = $base->dbGetOne("SELECT amount FROM bill_patient_row WHERE bprid=".$bprid);
		$cek_desc = $base->dbGetOne("SELECT description FROM bill_patient_row WHERE bprid=".$bprid);

		if ($stat==1) {
			$amount = ($cek_amount-($cek_amount*100/100));
			$hdmid = $base->dbGetOne("SELECT hdmid FROM history_disc_member WHERE bprid=$bprid AND mytype IN (1,2) AND regpid=".$regpid);

			$sql = "UPDATE bill_patient_row 
					SET 
						description = '$cek_desc [Free USG GFFC]',
						amount = $amount,
						bill_type = 'd',
						discount = $cek_amount,
						sales_rs = 0,
                        			cost_dr = 0,
						is_fix = 1,
						modify_id = $user_id,
						modify_time = now()
					WHERE bprid=".$bprid;
			$ok = $base->dbQuery($sql);

			if ($ok) {
				if ($hdmid=='') {
					$sql = "INSERT INTO history_disc_member (bprid, regpid, pid, disc_no, user_disc, mytype)
							VALUES ($bprid, $regpid, $pid, $disc_no, $user_id, 1)";
					$ok = $base->dbQuery($sql);
				}else{
					$sql = "UPDATE history_disc_member SET create_time='now()', user_disc=$user_id, mytype=1 WHERE hdmid=".$hdmid;
					$ok = $base->dbQuery($sql);
				}
			}
		}else{
			$cek_desc = str_replace(" [Free USG GFFC]", "", $cek_desc);
			$amount = $base->dbGetOne("SELECT real_amount FROM bill_patient_row WHERE bprid=".$bprid);
			$hdmid = $base->dbGetOne("SELECT hdmid FROM history_disc_member WHERE bprid=$bprid AND mytype=1 AND regpid=".$regpid);

			$sql = "UPDATE bill_patient_row 
					SET 
						description = '$cek_desc',
						amount = $amount,
						bill_type = 'n',
						discount = 0,
						sales_rs = sales_rsorig,
			                        cost_dr = cost_dr_orig,
						is_fix = 1,
						modify_id = $user_id,
						modify_time = now()
					WHERE bprid=".$bprid;
			$ok = $base->dbQuery($sql);

			if ($ok) {
				$sql = "UPDATE history_disc_member SET create_time='now()', user_disc=$user_id, mytype = 2 WHERE hdmid=".$hdmid;
				$ok = $base->dbQuery($sql);
			}
		}

		if ($base->db->debug) {
			$base->db->rollBackTrans();
			die('END DEBUG');
		}

		if ($ok) {
            $base->db->commitTrans();
            $msg = '1';
        }else {
            $base->db->rollbackTrans();
            $msg = '2';
        }

        $dtJSON[] = array(
            'alert_msg' => $msg,
        );

        die(json_encode($dtJSON));
  	}/*}}}*/

	function sub_set_disc_abvs ($base)/*{{{*/
    {
        #if ($_SESSION['userdata']->pid==1) $base->db->debug = true;

        $base->db->beginTrans();
        
        $id_abvs = $this->get_var('id_abvs');
        $regpid = $this->get_var('regpid');
        $pid = $this->get_var('pid');
        $type = $this->get_var('type');
        $user_id = $_SESSION['userdata']->pid;

        $sql = "SELECT * FROM bill_patient_row WHERE bphid=5 AND base_id=$id_abvs AND regpid=$regpid";
        $rs = $base->dbQuery($sql);

        while (!$rs->EOF) {
            $cek_amount = $rs->fields['real_amount'];
            $bprid = $rs->fields['bprid'];
            $bill_id = $rs->fields['bill_id'];
            $title = $rs->fields['title'];

            if ($type=='add') {
                $amount = ($cek_amount-($cek_amount*100/100));

                $sql = "UPDATE bill_patient_row 
                        SET amount = $amount,
                            bill_type = 'd',
                            discount = $cek_amount,
			    sales_rs = 0,
                            cost_dr = 0,
                            is_fix = 1,
                            modify_id = $user_id,
                            modify_time = now()
                        WHERE bprid=".$bprid;
                $ok = $base->dbQuery($sql);

                if ($ok) {
                    $sql = "INSERT INTO history_disc_abvs (bprid, regpid, pid, user_disc, mytype, title) VALUES ($bprid, $regpid, $pid, $user_id, 1, '$title')";
                    $ok = $base->dbQuery($sql);
                }

                if ($ok) {
                    $sql = "UPDATE second_lock_abvs SET is_use='t' WHERE roid=".$bill_id;
                    $ok = $base->dbQuery($sql);
                }
            }elseif ($type=='cancel') {
                #$amount = $rs->fields['real_amount'];
                $sql = "UPDATE bill_patient_row 
                        SET 
                            amount = $cek_amount,
                            bill_type = 'n',
                            discount = 0,
			    sales_rs = sales_rs_orig,
                            cost_dr = cost_dr_orig,
                            is_fix = 1,
                            modify_id = $user_id,
                            modify_time = now()
                        WHERE bprid=".$bprid;
                $ok = $base->dbQuery($sql);

                if ($ok) {
                    $hdaid = $base->dbgetone('SELECT hdaid FROM history_disc_abvs WHERE mytype=1 AND bprid='.$bprid);
                    $cancel_no = @intval($base->dbgetone('SELECT MAX(cancel_no) FROM history_disc_abvs WHERE bprid='.$bprid)) + 1;
                    $sql = "UPDATE history_disc_abvs SET mytype=2, cancel_no=$cancel_no, cancel_time='now()', cancel_id=$user_id WHERE hdaid=".$hdaid;
                    $ok = $base->dbQuery($sql);
                }

                if ($ok) {
                    $sql = "UPDATE second_lock_abvs SET is_use='f' WHERE roid=".$bill_id;
                    $ok = $base->dbQuery($sql);
                }
            }

            $rs->moveNext();
        }

        if ($base->db->debug) {
            $base->db->rollBackTrans();
            die('END DEBUG');
        }

        if ($ok) {
            $base->db->commitTrans();
            $msg = '1';
        }else {
            $base->db->rollbackTrans();
            $msg = '2';
        }

        $dtJSON[] = array(
            'alert_msg' => $msg,
        );

        die(json_encode($dtJSON));
    }/*}}}*/
    
    function sub_keluarkan_pasien($base)/*{{{*/
    {    
        $tpl = $base->_get_tpl('keluarkan_pasien.html');
		
	$tpl->assign('rounding',$this->get_var('rounding'));

        $this->tpl = $tpl;
    }/*}}}*/

    function sub_check_buka_transaksi ($base) /*{{{*/
    {
    	#if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

        $pid = @intval($this->get_var('pid_kasir'));
        if ($pid == 1)
            echo 0;
        else {
      		$sor = "SELECT input_date, close_date FROM kasir_modal WHERE kasir = $pid AND DATE(input_date) = DATE(NOW()) AND close_date IS NULL";
			$ro = $base->dbQuery($sor);

        	if ($ro->EOF)
        		echo 1;
       		else
                echo 0;
        }

        exit;
    }/*}}}*/

    function sub_edit_reg_promo ($base) /*{{{*/
    {
	//if($_SESSION['userdata']->pid==1) $base->db->debug = true;
		
        $tpl = $base->_get_tpl('edit_reg_promo.html');
        $regpid = @intval($this->get_var('regpid'));

		$tpl->defineDynamicBlock('row');
		
		// cek sudah ada promo yang sudah simpan bill atau belum
		$cek = $base->dbgetone("SELECT plid 
								FROM bill_patient_row 
								WHERE COALESCE(plid,0) > 0 AND bpid IS NOT NULL AND regpid = ".$regpid." 
								LIMIT 1");		
		if($cek> 0)
			die("<script>alert('Sudah ada promo yang sudah simpan bill.');window.close();</script>");
		
		// cek sudah ada promo yang sudah dipakai bayar
		$cek = $base->dbgetone("SELECT b.plid 
								FROM bill_patient_row a, bill_patient_payment b
								WHERE a.bpid = b.bpid AND COALESCE(b.plid,0) > 0 AND regpid = ".$regpid." 
								LIMIT 1");			
		if($cek> 0)
			die("<script>alert('Sudah ada promo yang sudah dipakai dipembayaran.');window.close();</script>");
		
		$sql_reg = "SELECT a.no_reg, a.reg_date, a.pid, b.name_real, COALESCE(a.plid,0) as plid, COALESCE(a.pmid,0) as pmid,
							a.ifirm_id,
							extract(dow from a.reg_date) as dow_reg,
							to_char(a.reg_date,'HH:mi:ss') as reg_time,
							a.current_dept_nr
					FROM regpatient a
							JOIN person b ON a.pid = b.pid
							LEFT JOIN promo_list c ON a.plid = c.plid
					WHERE a.regpid = ".$regpid;
		$rs_reg = $base->dbquery($sql_reg);
		
		$pid = $rs_reg->fields['pid'];
		$plid = $rs_reg->fields['plid'];
		$pmid = $rs_reg->fields['pmid'];
		$reg_date = $rs_reg->fields['reg_date'];
		$ifirm_id = $rs_reg->fields['ifirm_id'];
		$dow_reg = $rs_reg->fields['dow_reg'];
		$reg_time = $rs_reg->fields['reg_time'];
		$current_dept_nr = $rs_reg->fields['current_dept_nr'];
				
		$sql_filter = "";		
		
		// cek apakah pasien pegawai atau bukan
		$cek_pegawai = $base->dbgetone("SELECT count(a.erid) 
										FROM emp_relation a, emp b, person c 
										WHERE a.empid = b.empid AND a.pid = c.pid AND 
												b.is_discharged IS NOT TRUE AND
												a.pid = ".$pid);
		if($cek_pegawai == 0 || $cek_pegawai == '')
			$sql_filter .= " AND pgid <> 3 ";
		else
		{
			$plid_peg = $base->dbgetone("SELECT b.plid 
										FROM emp_relation a, emp b, person c 
										WHERE a.empid = b.empid AND a.pid = c.pid AND 
												b.is_discharged IS NOT TRUE AND
												a.pid = ".$pid);
			if($plid_peg=='') $plid_peg = 0;
			$sql_filter .= " AND (CASE WHEN pgid = 3 THEN plid = ".$plid_peg." ELSE TRUE END)";
		}
		
		// untuk promo penjamin
		if($ifirm_id == '')
			$sql_filter .= " AND (CASE WHEN pgid = 2 THEN FALSE ELSE TRUE END)";
		else
		{					
			// kecuali yang "hanya umum"
			$sql_filter .= " AND COALESCE(pl_jaminan,2) <> 1  ";
			
			if($cek_pegawai > 0) // kalau pegawai dan milih penjamin juga
				$sql_filter .= " AND ((CASE WHEN pgid = 2 THEN 
											".$ifirm_id." IN (SELECT ifirm_id FROM promo_list_firm WHERE plid = a.plid) 
										ELSE 
											TRUE 
										END) OR pgid = 3)";
			elseif($plid_tapcash > 0)
				$sql_filter .= " AND ((CASE WHEN pgid = 2 THEN 
											".$ifirm_id." IN (SELECT ifirm_id FROM promo_list_firm WHERE plid = a.plid) 
										ELSE 
											TRUE 
										END) OR plid = ".$plid_tapcash.")";
			else
				$sql_filter .= " AND (CASE WHEN pgid = 2 THEN 
											".$ifirm_id." IN (SELECT ifirm_id FROM promo_list_firm WHERE plid = a.plid) 
										ELSE 
											TRUE 
										END)";
		}

		$did_ranap 	= 5;
		$map_dept = array(
			'ugd'          => 'did_igd',
			'odc'          => 'did_odc',
			'lab'          => 'did_lab',
			'rad'          => 'did_rad',
			'rehab'        => 'did_rehab',
			'mcu'          => 'did_mcu',
			'hemodialisa'  => 'did_hemo',
			'apotik'       => 'did_apotik'
		);

		$rs = $base->dbQuery("
			SELECT dept_code, did
			FROM department
			WHERE dept_code IN ('ugd','odc','lab','rad','rehab','mcu','hemodialisa','apotik')
		");

		while (!$rs->EOF) {
			${$map_dept[$rs->fields['dept_code']]} = $rs->fields['did'];
			$rs->MoveNext();
		}

		// cek tipe layanan
		if($current_dept_nr==$did_ranap) // rawat inap
			$sql_filter .= " AND pl_layanan LIKE '%RI%' ";	
		elseif($current_dept_nr==$did_igd) // IGD
			$sql_filter .= " AND pl_layanan LIKE '%IGD%' ";
		elseif($current_dept_nr==$did_odc) // ODC
			$sql_filter .= " AND pl_layanan LIKE '%ODC%' ";
		elseif($current_dept_nr==$did_lab) // LAB
			$sql_filter .= " AND pl_layanan LIKE '%LAB%' ";
		elseif($current_dept_nr==$did_rad) // RAD
			$sql_filter .= " AND pl_layanan LIKE '%RAD%' ";
		elseif($current_dept_nr==$did_rehab) // REHAB
			$sql_filter .= " AND pl_layanan LIKE '%REHAB%' ";
		elseif($current_dept_nr==$did_mcu) // MCU
			$sql_filter .= " AND pl_layanan LIKE '%MCU%' ";
		elseif($current_dept_nr==$did_hemo) // HEMO
			$sql_filter .= " AND pl_layanan LIKE '%HEMO%' ";
		elseif($current_dept_nr==$did_apotik) // OTC_APOTIK
			$sql_filter .= " AND pl_layanan LIKE '%OTC_APOTIK%' ";
		else
			$sql_filter .= " AND pl_layanan LIKE '%RJ%' ";

		$sql_cb = "SELECT plname, plid
					FROM promo_list a
					WHERE is_valid IS TRUE AND DATE('".$reg_date."') BETWEEN period_from AND period_to
							AND pl_day LIKE '%".$dow_reg."%'
							-- penggunaan jam (pagi atau sore ngga usah di filter karena bisa jadi daftar pagi untuk poli sore)
							-- AND '".$reg_time."'::time BETWEEN pl_time_from AND pl_time_to
							".$sql_filter."
					ORDER BY pgid, plname ";
		
		$rs_cb = $base->dbquery($sql_cb);			
		$cmbplid = $rs_cb->getmenu2('plid',$plid,true,false,0,'id="plid" class="textbox" onchange="search_card();"');
		
		$tpl->assign(array(
			'TITLE'			=> $base->getLang('EDIT PROMO PASIEN'),
			'REGPID'		=> $regpid,
			'PID'			=> $pid,
			'VNOREG'		=> $rs_reg->fields['no_reg'],
			'VPID'			=> $this->get_medical_record_id($rs_reg->fields['pid']),
			'VNAMAPASIEN'	=> $rs_reg->fields['name_real'],
			'CMBPLID'		=> $cmbplid,
			'SID'			=> MYSID,
			'scriptload'	=> 'search_card();',
		));
		
		$sql = "SELECT to_char(a.modify_time,'dd-mm-YYYY HH24:mi:ss') as tanggal,
						b.plname as promo_dari,
						c.plname as promo_ke,
						d.pmcode as card_dari,
						e.pmcode as card_ke,
						f.name_real as user
				FROM history_edit_promo a
						LEFT JOIN promo_list b ON a.plid_from = b.plid 
						LEFT JOIN promo_list c ON a.plid_to = c.plid
						LEFT JOIN promo_member d ON a.pmid_from = d.pmid
						LEFT JOIN promo_member e ON a.pmid_to = e.pmid
						LEFT JOIN person f ON a.modify_id = f.pid
				WHERE a.regpid = ".$regpid."
				ORDER BY a.modify_time DESC ";
		$rs = $base->dbquery($sql);
		
		if($rs->EOF)
			$tpl->assign('row','<tr><td colspan="9">'.$base->getLang('Data Kosong').'</td></tr>');

		while(!$rs->EOF)
		{
			$tpl->assignDynamic('row',array(
				'VTANGGAL' 		=> $rs->fields['tanggal'],
				'VPROMODARI' 	=> $rs->fields['promo_dari'],
				'VCARDDARI' 	=> $rs->fields['card_dari'],
				'VPROMOKE' 		=> $rs->fields['promo_ke'],
				'VCARDKE' 		=> $rs->fields['card_ke'],
				'VUSER' 		=> $rs->fields['user'],	
			));
			$tpl->parseConcatDynamic('row');
			$rs->movenext();
		}

        $this->tpl = $tpl;
    }/*}}}*/

    function sub_get_default_card($base) /*{{{*/
    {
    	//$base->db->debug = true;

		$plid = $this->get_var('plid');
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		
		$rspl = $base->dbquery("SELECT * FROM promo_list WHERE plid = ".$plid);
		
		$pgid = $rspl->fields['pgid'];
		$ptid = $rspl->fields['ptid'];
		$pl_pakai = $rspl->fields['pl_pakai'];

    $notes = $rspl->fields['notes'];
		
		$result['disabled'] = '';
		$result['cari'] = '';
		
		if($regpid > 0)
			$sql_case = "(SELECT reg_date::date FROM regpatient WHERE regpid = ".$regpid.")";
		else
			$sql_case = "DATE(now())";

		// card
		if($ptid=='1')
		{
			if($pl_pakai==1) // sekali pakai
			{
				if($regpid > 0)
				{
					$rs_reg = $base->dbquery("SELECT b.pmcode, a.pmid FROM regpatient a, promo_member b 
											WHERE a.plid = ".$plid." AND a.pmid = b.pmid AND  a.regpid = ".$regpid);

					$result['pmname'] = $rs_reg->fields['pmcode'];
					$result['pmid'] = $rs_reg->fields['pmid'];
				}
				else
				{
					$result['pmname'] = '';
					$result['pmid'] = '';
				}
			}
			else
			{
				// ambil kartu terakhir dipakai pasien tsb
				if($regpid > 0)
				{
					$pmid = $base->dbgetone("SELECT pmid FROM regpatient WHERE plid = ".$plid." AND regpid = ".$regpid);
				}
				else
				{
					if($pmid==0 || $pmid=='')
					{
						if($pgid==1) // untuk tap cash cari nomor terakhir dari group tap cash
							$pmid = $base->dbgetone("SELECT pmid FROM regpatient 
													WHERE pid = ".$pid." AND plid IN (SELECT plid FROM promo_list WHERE pgid = 1) ORDER BY reg_date DESC LIMIT 1");
						else
							$pmid = $base->dbgetone("SELECT pmid FROM regpatient WHERE pid = ".$pid." AND plid = ".$plid." ORDER BY reg_date DESC LIMIT 1");
					}
				}

				if($pmid=='') $pmid = 0;
								
				$rs_pm = $base->dbquery("SELECT b.pmid, b.pmcode,
											(CASE WHEN ".$sql_case." NOT BETWEEN period_from AND period_to THEN 
													'Expired' 
												WHEN is_valid IS NOT TRUE THEN
													'Not Active'
												ELSE 
													'Active' 
												END) as status
										FROM promo_member b 
										WHERE b.pmid = ".$pmid." ");
							
				$result['pmname'] 	= $rs_pm->fields['pmcode'];
				$result['pmid'] 	= $rs_pm->fields['pmid'];
				$result['status']	= $rs_pm->fields['status'];

				if($rs_pm->fields['status']!='Active' && $rs_pm->fields['status']!='')
				{
					$result['pmid'] 	= "";
					$result['pmname']	.= " (".$rs_pm->fields['status'].")";
				}
				
				// untuk tap cash kalau sudah pernah dipakai, ngga boleh ganti lagi
				if($pgid==1)
				{
					if($rs_pm->fields['pmid']!='')
						$result['disabled'] = 'disabled';
					else
						$result['cari'] 	= 'yes';
				}
			}
		}
		else
		{
			$result['pmname'] = 'Tidak Dibutuhkan';
			$result['pmid'] = -1;
			$result['disabled'] = 'disabled';
		}
	
    $result['notes'] = $notes;

       	die(json_encode($result));
    }/*}}}*/

    function sub_autocomplete_get_card($base) /*{{{*/
    {
		//$base->db->debug = true;
		
		$q = $this->get_var('q');
		
		$plid = $this->get_var('plid');
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		
		$rspl = $base->dbquery("SELECT * FROM promo_list WHERE plid = ".$plid);
		
		$pgid = $rspl->fields['pgid'];
		$ptid = $rspl->fields['ptid'];
		$pl_pakai = $rspl->fields['pl_pakai'];
		
		if($plid=='')
			die();
		
		if($regpid > 0)
			$sql_case = "(SELECT reg_date::date FROM regpatient WHERE regpid = ".$regpid.")";
		else
			$sql_case = "DATE(now())";


		// card
		if($ptid=='1')
		{
			// untuk yang card, itu cek masa berlaku card nya
			//if($regpid > 0)
			//	$sqlfilter = " AND ((SELECT reg_date::date FROM regpatient WHERE regpid = ".$regpid.") BETWEEN period_from AND period_to) ";
			//else
			//	$sqlfilter = " AND (DATE(now()) BETWEEN period_from AND period_to) ";
			
			// jika berulang maka 
			// - munculkan semua yang aktif
			// - defaultnya adalah yang terakhir dipakai pasien tersebut
						
			if($pl_pakai==1) // sekali pakai
			{
				$sqlfilter .= " AND pmid NOT IN (SELECT pmid FROM regpatient WHERE plid = ".$plid." AND pmid IS NOT NULL AND regpid <> ".$regpid.") ";
			}
			else // berulang
			{
				$sqlfilter .= "";
				
				// ambil kartu terakhir dipakai pasien tsb
				if($pmid==0 || $pmid=='')
					$pmid = $base->dbgetone("SELECT pmid FROM regpatient WHERE pid = ".$pid." AND plid = ".$plid." ORDER BY reg_date DESC LIMIT 1");
			}
			
			// untuk tap cash ngga boleh makai kartu yang sudah dipakai orang lain
			if($pgid==1)
				$sqlfilter .= " AND pmid NOT IN (SELECT pmid FROM regpatient WHERE pmid IS NOT NULL AND pid <> ".$pid.") ";
			
			if($q!='')
				$sqlfilter .= " AND LOWER(pmcode||(CASE WHEN COALESCE(pmowner,'')<> '' THEN ' - '||pmowner ELSE '' END)) LIKE '%".strtolower($q)."%'";
						
			$sql_cb = "SELECT pmcode||(CASE WHEN COALESCE(pmowner,'')<> '' THEN ' - '||pmowner ELSE '' END) as pmname, 
								pmid,
								(CASE WHEN ".$sql_case." NOT BETWEEN period_from AND period_to THEN 
										'Expired' 
									WHEN is_valid IS NOT TRUE THEN
										'Not Active'
									ELSE 
										'Active' 
									END) as status
						FROM promo_member
						WHERE plid = ".$plid."
								".$sqlfilter."
						ORDER BY pmid, pmcode ";			
			//$this->myprint_r($sql_cb);			
			$rs_cb = $base->dbquery($sql_cb);			
			//$cmbcard = $rs_cb->getmenu2('pmid',$pmid,true,false,0,'id="pmid" class="textbox"');			
			while(!$rs_cb->EOF)
			{
				$name = $rs_cb->fields['pmname'];

				if($rs_cb->fields['status']!='Active')
					$name .= " (".$rs_cb->fields['status'].")";

				echo $name."|".$rs_cb->fields['pmid']."|".$rs_cb->fields['status']."\n";			
				$rs_cb->moveNext();
			}
		}
		// non card
		else
		{
			echo "Tidak dibutuhkan|-1 \n";
		}
		
		die();
    }/*}}}*/
	
    function sub_get_card($base) /*{{{*/
    {
		//$base->db->debug = true;
		
		$plid = $this->get_var('plid');
		$pmid = $this->get_var('pmid');
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		
		$rspl = $base->dbquery("SELECT * FROM promo_list WHERE plid = ".$plid);
		
		$pgid = $rspl->fields['pgid'];
		$ptid = $rspl->fields['ptid'];
		$pl_pakai = $rspl->fields['pl_pakai'];
		
		// card
		if($ptid=='1')
		{
			// untuk yang card, itu cek masa berlaku card nya
			if($regpid > 0)
				$sqlfilter = " AND ((SELECT reg_date::date FROM regpatient WHERE regpid = ".$regpid.") BETWEEN period_from AND period_to) ";
			else
				$sqlfilter = " AND (DATE(now()) BETWEEN period_from AND period_to) ";
			
			// jika berulang maka 
			// - munculkan semua yang aktif
			// - defaultnya adalah yang terakhir dipakai pasien tersebut
						
			if($pl_pakai==1) // sekali pakai
			{
				$sqlfilter .= " AND pmid NOT IN (SELECT pmid FROM regpatient WHERE plid = ".$plid." AND pmid IS NOT NULL AND regpid <> ".$regpid.") ";
			}
			else // berulang
			{
				$sqlfilter .= "";
				
				// ambil kartu terakhir dipakai pasien tsb
				if($pmid==0 || $pmid=='')
					$pmid = $base->dbgetone("SELECT pmid FROM regpatient WHERE pid = ".$pid." AND plid = ".$plid." ORDER BY reg_date DESC LIMIT 1");
					
			}
			
			// khusus untk tap cash, ga boleh ganti kartu
			if($pgid==1)
			{
				if($pmid!='')  $sqlfilter = " AND pmid = ".$pmid." ";
			}
			
			$sql_cb = "SELECT pmcode||(CASE WHEN COALESCE(pmowner,'')<> '' THEN ' - '||pmowner ELSE '' END), 
								pmid
						FROM promo_member
						WHERE is_valid IS TRUE AND plid = ".$plid."
								".$sqlfilter."
						ORDER BY pmid, pmcode ";
			$rs_cb = $base->dbquery($sql_cb);			
			$cmbcard = $rs_cb->getmenu2('pmid',$pmid,true,false,0,'id="pmid" class="textbox"');			
		}
		// non card
		else
		{
			$cmbcard = '<select name="pmid" id="pmid">
							<option value="-1" selected="selected">Tidak dibutuhkan</option>
						</select>';
		}
		
		die(json_encode($cmbcard));
    }/*}}}*/

    function sub_edit_reg_promo_act($base) /*{{{*/
    {
		//$base->db->debug = true;
		
		$regpid = $this->get_var('regpid');
		$plid = $this->get_var('plid');
		$pmid = $this->get_var('pmid');
		
		$plid = ($plid=='') ? NULL : $plid;
		$pmid = ($plid=='' || $pmid=='' || $pmid < 0) ? NULL : $pmid;		
		
		$base->db->beginTrans();
		
		$rs_old = $base->dbquery("SELECT plid, pmid FROM regpatient WHERE regpid = ".$regpid);
		$old_plid = $rs_old->fields['plid'];
		$old_pmid = $rs_old->fields['pmid'];
				
		echo $old_plid.'::'.$old_pmid;

		$ok = true;
				
		// update regpatient
		$rec = array();
		
		$rec['plid'] = $plid;
		$rec['pmid'] = $pmid;
		
		$sql = "SELECT * FROM regpatient WHERE regpid = ".$regpid;
		$rs  = $base->dbQuery($sql);
		$sqli = $base->db->getUpdateSql($rs, $rec);
		
		if($sqli!='')
			$ok = $base->dbquery($sqli);
		
		// update bill_patient_row
		if($old_plid!=$plid)
		{
			$sqli = "UPDATE bill_patient_row 
                    SET is_fix = NULL,
                        plid = NULL,
                        amount = amount + potongan + discount,
                        potongan = 0,
                        discount = 0, 
                        bill_type = 'n', 
                        cost_dr = cost_dr_orig, 
                        sales_rs = sales_rs_orig, 
                        sales_bahp = sales_bahp, 
                        cost_jp = cost_jp_orig, 
                        cost_other = cost_other_orig 
                    WHERE bpid IS NULL AND is_fix IS NOT NULL
                    AND regpid = ". $regpid ;							
			$ok = $base->dbquery($sqli);
		}
		
		echo $old_plid.'::'.$old_pmid;

		if($old_plid!=$plid || $old_pmid!=$pmid)
		{
			// inset ke history edit promo			
			$rec = array();
			
			$rec['regpid'] 		= $regpid;
			$rec['plid_from'] 	= $old_plid;
			$rec['pmid_from'] 	= $old_pmid;
			$rec['plid_to'] 	= $plid;
			$rec['pmid_to'] 	= $pmid;
			$rec['modify_id'] 	= $this->S['userdata']->pid;
			$rec['modify_time'] = 'now()';
			
			$sql = "SELECT * FROM history_edit_promo WHERE 1=2 ";
			$rs  = $base->dbQuery($sql);
			$sqli = $base->db->getInsertSql($rs, $rec);	

			$ok = $base->dbquery($sqli);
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
    }/*}}}*/

    // FT-227527-TC92142-Discount_Bertingkat[AI] START
    // list plid promo yang eligible utk regpid+ifirm_id tertentu, urutan sama seperti
    // dropdown "Edit Promo Pasien" (sub_edit_reg_promo) -- dipakai utk cek ulang eligibility
    // promo saat penjamin (ifirm_id) berubah
    function sub_get_eligible_promo_plids($base, $regpid, $ifirm_id) /*{{{*/
    {
        $sql_reg = "SELECT a.pid, a.reg_date, extract(dow from a.reg_date) as dow_reg, a.current_dept_nr
                    FROM regpatient a
                    WHERE a.regpid = ".intval($regpid);
        $rs_reg = $base->dbquery($sql_reg);

        $pid = $rs_reg->fields['pid'];
        $reg_date = $rs_reg->fields['reg_date'];
        $dow_reg = $rs_reg->fields['dow_reg'];
        $current_dept_nr = $rs_reg->fields['current_dept_nr'];

        $sql_filter = "";

        $cek_pegawai = $base->dbgetone("SELECT count(a.erid)
                                        FROM emp_relation a, emp b, person c
                                        WHERE a.empid = b.empid AND a.pid = c.pid AND
                                                b.is_discharged IS NOT TRUE AND
                                                a.pid = ".$pid);
        if($cek_pegawai == 0 || $cek_pegawai == '')
            $sql_filter .= " AND pgid <> 3 ";
        else
        {
            $plid_peg = $base->dbgetone("SELECT b.plid
                                        FROM emp_relation a, emp b, person c
                                        WHERE a.empid = b.empid AND a.pid = c.pid AND
                                                b.is_discharged IS NOT TRUE AND
                                                a.pid = ".$pid);
            if($plid_peg=='') $plid_peg = 0;
            $sql_filter .= " AND (CASE WHEN pgid = 3 THEN plid = ".$plid_peg." ELSE TRUE END)";
        }

        if($ifirm_id == '' || $ifirm_id == 0)
            $sql_filter .= " AND (CASE WHEN pgid = 2 THEN FALSE ELSE TRUE END)";
        else
        {
            $sql_filter .= " AND COALESCE(pl_jaminan,2) <> 1  ";

            if($cek_pegawai > 0)
                $sql_filter .= " AND ((CASE WHEN pgid = 2 THEN
                                            ".$ifirm_id." IN (SELECT ifirm_id FROM promo_list_firm WHERE plid = a.plid)
                                        ELSE
                                            TRUE
                                        END) OR pgid = 3)";
            else
                $sql_filter .= " AND (CASE WHEN pgid = 2 THEN
                                            ".$ifirm_id." IN (SELECT ifirm_id FROM promo_list_firm WHERE plid = a.plid)
                                        ELSE
                                            TRUE
                                        END)";
        }

        $did_ranap 	= 5;
        $did_igd 	= $base->dbGetOne("SELECT did FROM department WHERE dept_code='ugd'");
        $did_odc 	= $base->dbgetOne("SELECT did FROM department WHERE dept_code = 'odc'");
        $did_lab 	= $base->dbgetOne("SELECT did FROM department WHERE dept_code = 'lab'");
        $did_rad 	= $base->dbgetOne("SELECT did FROM department WHERE dept_code = 'rad'");
        $did_rehab	= $base->dbgetOne("SELECT did FROM department WHERE dept_code = 'rehab'");
        $did_mcu 	= $base->dbgetOne("SELECT did FROM department WHERE dept_code = 'mcu'");
        $did_hemo 	= $base->dbgetOne("SELECT did FROM department WHERE dept_code = 'hemodialisa'");
        $did_apotik	= $base->dbgetOne("SELECT did FROM department WHERE dept_code = 'apotik'");

        if($current_dept_nr==$did_ranap)
            $sql_filter .= " AND pl_layanan LIKE '%RI%' ";
        elseif($current_dept_nr==$did_igd)
            $sql_filter .= " AND pl_layanan LIKE '%IGD%' ";
        elseif($current_dept_nr==$did_odc)
            $sql_filter .= " AND pl_layanan LIKE '%ODC%' ";
        elseif($current_dept_nr==$did_lab)
            $sql_filter .= " AND pl_layanan LIKE '%LAB%' ";
        elseif($current_dept_nr==$did_rad)
            $sql_filter .= " AND pl_layanan LIKE '%RAD%' ";
        elseif($current_dept_nr==$did_rehab)
            $sql_filter .= " AND pl_layanan LIKE '%REHAB%' ";
        elseif($current_dept_nr==$did_mcu)
            $sql_filter .= " AND pl_layanan LIKE '%MCU%' ";
        elseif($current_dept_nr==$did_hemo)
            $sql_filter .= " AND pl_layanan LIKE '%HEMO%' ";
        elseif($current_dept_nr==$did_apotik)
            $sql_filter .= " AND pl_layanan LIKE '%OTC_APOTIK%' ";
        else
            $sql_filter .= " AND pl_layanan LIKE '%RJ%' ";

        $sql_cb = "SELECT plid
                    FROM promo_list a
                    WHERE is_valid IS TRUE AND DATE('".$reg_date."') BETWEEN period_from AND period_to
                            AND pl_day LIKE '%".$dow_reg."%'
                            ".$sql_filter."
                    ORDER BY pgid, plname";

        $rs_cb = $base->dbquery($sql_cb);

        $plids = array();
        while (!$rs_cb->EOF)
        {
            $plids[] = $rs_cb->fields['plid'];
            $rs_cb->movenext();
        }

        return $plids;
    } /*}}}*/
    // FT-227527-TC92142-Discount_Bertingkat[AI] END

    function sub_popup_cari_promo($base) /*{{{*/
    {
		//$base->db->debug= true; 
		
        $tpl = $base->_get_tpl('popup_cari_promo.html');
		$tpl->defineDynamicBlock('row');
		
		$cari	= $this->get_var('cari');
		
        $plid 	= @intval($this->get_var('plid'));
        $regpid	 = @intval($this->get_var('regpid'));
        $pid	 = @intval($this->get_var('pid'));
		
		$sql	= "SELECT *, to_char(date_birth,'dd-mm-YYYY') as lahir FROM person WHERE pid = ".$pid;
		$rs		= $base->dbQuery($sql);
				
		$rm		= $rs->fields['pid'];
		$nama	= $rs->fields['name_real'];
		$lahir	= $rs->fields['lahir'];
		$sex	= $rs->fields['sex'];
		
		if($cari=='yes')
		{
			$rm		= $this->get_var('pmpid');
			$rm		= str_replace("-","",$rm);
			$rm		= str_replace(" ","",$rm);
        	$rm		= @intval($rm);
			
			$nama	= $this->get_var('pmowner');
			$lahir	= $this->get_var('pmlahir');
			$sex	= $this->get_var('pmsex');
		}
				
		$tpl->assign(array(
			'PLID'		=> $plid,
			'PID'		=> $pid,
			
			'pmpid'			=> $rm=='' ? '' : $this->get_medical_record_id($rm),
			'pmowner'		=> $nama,
			'pmlahir'		=> $lahir,
			
			'CHKSEMUA'		=> ($sex=='') ? 'checked' : '',
			'CHKLAKI'		=> ($sex=='m') ? 'checked' : '',
			'CHKPEREMPUAN'	=> ($sex=='f') ? 'checked' : '',
			
			'SID'			=> MYSID,
		));
		
		$sql_filter = "";
		
		if($rm!='') 	$sql_filter .= " AND pmpid = ".$rm." ";
		if($nama!='')	$sql_filter .= " AND LOWER(pmowner) = '".strtolower($nama)."' ";
		if($lahir!='')	$sql_filter .= " AND pmlahir = '".$lahir."' ";
		if($sex!='')	$sql_filter .= " AND pmsex = '".$sex."' ";
		
		if($regpid > 0)
			$sql_case = "(SELECT reg_date::date FROM regpatient WHERE regpid = ".$regpid.")";
		else
			$sql_case = "DATE(now())";

		// yang sudah dipakai orang tidak boleh muncul
		$sql_filter .= " AND pmid NOT IN (SELECT pmid FROM regpatient WHERE pmid IS NOT NULL AND pid <> ".$pid.") ";		
		
		$sql = "SELECT *, to_char(pmlahir,'dd-mm-YYYY') as pmlahir,
								(CASE WHEN ".$sql_case." NOT BETWEEN period_from AND period_to THEN 
										'Expired' 
									WHEN is_valid IS NOT TRUE THEN
										'Not Active'
									ELSE 
										'Active' 
									END) as status
				FROM promo_member 
				WHERE plid = ".$plid."
						".$sql_filter."
				ORDER BY pmowner, fmtcode, pmnum";
		//$this->myprint_r($sql);
		$rs  = $base->dbQuery($sql);
		
		if($rs->EOF)
			$tpl->assign('row','<tr><td colspan="6">'.$base->getLang('Data Kosong').'</td></tr>');

		while(!$rs->EOF)
		{
			if($rs->fields['pmsex']=='m')
				$sex = "Laki-laki";
			elseif($rs->fields['pmsex']=='f')
				$sex = "Perempuan";
			else
				$sex = "";
			
			$vclass = '';

			if($rs->fields['status']=='Active')
				$btn_input = '<input type="button" name="pilih" value="'.$base->getLang('Pilih').'" onClick="pilih_ini(\''.$rs->fields['pmid'].'\',\''.$rs->fields['pmcode'].'\');" class="btn btn-default">';
			else
			{
				$btn_input = $rs->fields['status'];

				if($rs->fields['status']=='Expired')
					$vclass = 'bg-color-yellow';
				if($rs->fields['status']=='Not Active')
					$vclass = 'bg-color-redLight';
			}

			$tpl->assignDynamic('row',array(
				'VPMID' 		=> $rs->fields['pmid'],
				'VCard' 		=> $rs->fields['pmcode'],	
				'VRM' 			=> $rs->fields['pmpid'] == '' ? '' : $this->get_medical_record_id($rs->fields['pmpid']),
				'VNama' 		=> $rs->fields['pmowner'],
				'VJenisKelamin' => $rs->fields['pmlahir'],
				'VTanggalLahir' => $sex,
				'VINPUT'		=> $btn_input,
				'VCLASS'		=> $vclass,
			));
			$tpl->parseConcatDynamic('row');
			$rs->movenext();
		}
		
        $this->tpl = $tpl;
    }/*}}}*/

    function sub_get_diskon_promo($base, $myplid, $mybphid, $mydid, $mybase_id, $myprice) /*{{{*/
    {
    //if( $mydid == '')  $mydid = 'NULL';

		if($myplid=='') $myplid = 'NULL';

		// FT-233654-TC93303-CR_2422_-_Perbaikan_Settingan_Setup_Diskon_dan_Promo_All_teraMedik_SMHG[AI] START
		// bphid 40 (Biaya Pemakaian Obat Ruangan) tidak lagi di-remap ke bphid 16 (Biaya Obat-Obatan) — dipisah total sesuai rule masing-masing bphid
		// FT-233654-TC93303-CR_2422_-_Perbaikan_Settingan_Setup_Diskon_dan_Promo_All_teraMedik_SMHG[AI] END
		if($mybphid!=3) $mydid = 'NULL';
		
		if($mybase_id=='') $mybase_id = 'NULL';
		
		if($myprice=='') $myprice = 0;
			
		$mydiscount = array();		
		
		$sql = "SELECT a.* 
				FROM promo_rules a
						JOIN promo_rules_type b ON a.rule_type = b.rule_type
				WHERE plid = ".$myplid." AND
						bphid = ".$mybphid." AND
						(CASE WHEN a.rule_type = 1 THEN -- group
								a.base_id IS NULL
							WHEN a.rule_type = 2 THEN -- range
								a.base_id IS NULL AND (".$myprice." BETWEEN COALESCE(a.price_from,0) AND COALESCE(a.price_to,999999999999))
							WHEN a.rule_type = 3 THEN -- detail
								(CASE WHEN  ".$mybphid." = 3 THEN   -- tindakan poli (matrix)
									--a.did = ".$mydid." AND 
									a.base_id = ".$mybase_id."
								ELSE	-- item lainnya
									a.base_id = ".$mybase_id."
								END)
							WHEN a.rule_type = 4 THEN -- kategori barang
								".$mybphid." = 16 AND a.kel_brg = (SELECT c.kel_brg FROM mst_barang c WHERE c.mbid = ".$mybase_id.")
						END)
				ORDER BY b.rule_urutan";
		//$this->myprint_r($sql);
		
		$rs = $base->dbquery($sql);
				
		while(!$rs->EOF)
		{
			$rule_type 			= $rs->fields['rule_type'];
			
			$discount_type 		= $rs->fields['discount_type'];
			$discount_percent 	= $rs->fields['discount_percent'];
			$discount_amount 	= $rs->fields['discount_amount'];
		
			$mydiscount['disc_type'] 		= $discount_type;
			$mydiscount['discount_percent'] = $discount_percent;
			$mydiscount['discount_amount'] 	= $discount_amount;
					
			$rs->movenext();
		}
		
		return $mydiscount;
    } /*}}}*/

    function sub_totalbillnya($base) {
	$base->db->debug = true;
	    loadclass('modules.kasir');
        $ks = new kasir($base,'_dummy');
	  
	    $get_tag = $ks->sub_preview_tagihan_data($base,$this->get_var('regpid'),$this->get_var('pid'));
	echo print_r($get_tag);
    }

    function sub_get_adm_jasa_perawat($base)/*{{{*/
    {
    // $base->db->debug = true;
        $tpl = $base->_get_tpl('view_bill_xml.html');
        $tpl->defineDynamicBlock(array('row','head'));

        $regpid = $this->get_var('regpid');
        $dijamin = $this->get_var('dijamin',0);
        $subtotal = $this->get_var('subtotal',0);
        $max_no = $this->get_var('maxno');

    $sql = "SELECT COALESCE(b.hcid,0) as hcid, COALESCE(c.fgid,1) as fgid, a.ifirm_id, to_char(a.discharge_date,'DD Mon YYYY HH24:MI:SS') as tgl_pulang
            , a.discharge_date, a.plid
        FROM regpatient a
            JOIN vhotel_allbed b ON a.current_bed_nr=b.hbid
            LEFT JOIN insurance_firm c ON a.ifirm_id = c.ifirm_id
        WHERE a.regpid={$regpid}";
    $rs_reg  = $base->dbquery($sql);

    $plid       = $rs_reg->fields['plid'];
    $fgid       = $rs_reg->fields['fgid'];
    $ifirm_id     = $rs_reg->fields['ifirm_id'];
    $ins_pay_type   = $rs_reg->fields['ins_pay_type'];
        $tgL_pulang   = $rs_reg->fields['tgl_pulang'];

    $discharge_date = $rs_reg->fields['discharge_date'];
    $periode_date   = $this->_get_tanggal_periode_tarif($base,$regpid,$discharge_date);

    $hcid     = $rs_reg->fields['hcid'];
    $hcid     = $base->dbgetone("SELECT get_effective_hcid(".$hcid.", ".$regpid.")");

        $cek1 = $base->dbGetOne("SELECT 1 FROM regpatient WHERE regpid={$regpid} AND is_discharged='t' AND is_inpatient='t' ");
        $cek2 = $base->dbGetOne("SELECT 1 FROM bill_patient_row WHERE regpid={$regpid} AND bphid=52 AND bill_id=0");
    $cek3 = $base->dbgetone("SELECT 1 FROM regpatient WHERE regpid = $regpid AND current_dept_nr = 26");

        $tpl->assign(array(
            'COL_HIDE'  => ($ifirm_id == 0) ? 'hidden="true"' : '',
            'head'  => '',
        ));

    // if($_SESSION['userdata']->pid==1) echo $tgL_pulang;

        if(($cek1 == 1 or $cek3 == 1) && $cek2 != 1 && $subtotal != 0)
        {
            $type = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='perhitungan_biaya_adm'");
						/* BIAYA ADMIN RANAP MENGACU KE PENJAMIN KE DUA 2024-12-18 */
						$sql_admin = "SELECT COALESCE(b.fgid,1)
							FROM regpatient a
							LEFT JOIN regpatient_insurance c ON a.regpid = c.regpid
							LEFT JOIN insurance_firm b ON COALESCE(c.ifirm_id, a.ifirm_id) = b.ifirm_id
							WHERE a.regpid='".$regpid."'";
						$fgid_admin  = $base->dbGetOne($sql_admin);
						/* BIAYA ADMIN RANAP MENGACU KE PENJAMIN KE DUA 2024-12-18 */

            switch($type)
            {
                case 'Persentasi' :
                    //$subtot_billed = $base->dbGetOne("SELECT SUM(amount+potongan) FROM bill_patient_row WHERE regpid={$regpid} AND COALESCE(bpid,0) <> 0");
                    //$dijamin_billed = $base->dbGetOne("SELECT SUM(potongan) FROM bill_patient_row WHERE regpid={$regpid} AND COALESCE(bpid,0) <> 0");

                    //$subtotal += $subtot_billed;
                    //$dijamin += $dijamin_billed;
                    $dijamin_persen = $dijamin/$subtotal;

                    // cek penjamin
                    if($ifirm_id!='')
                      $cek_ifirm_id = $base->dbgetone("SELECT ifirm_id
                                      FROM adm_jasa_perawat
                            WHERE fgid={$fgid_admin} AND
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

                    //untuk ODC disamain aja dengan rawat inap
                    //if($cek3!=1){
                      $value = $base->dbGetOne("SELECT
                                    CASE WHEN is_min='t' AND persentasi*{$subtotal}/100 < harga_min THEN harga_min
                                        WHEN is_max='t' AND persentasi*{$subtotal}/100 > harga_max THEN harga_max
                                        ELSE persentasi*{$subtotal}/100 END
                                    FROM adm_jasa_perawat
                  WHERE fgid={$fgid_admin} AND
                      ".$sql_ifirm."
                      periode_start <= '".$periode_date."' AND is_active ='t' AND
                      persentasi > 0
                  ORDER BY periode_start DESC
                  LIMIT 1");
                      $value_dijamin = $base->dbGetOne("SELECT
                                    CASE WHEN is_min='t' AND persentasi*{$subtotal}/100 < harga_min THEN {$dijamin_persen}*harga_min
                                        WHEN is_max='t' AND persentasi*{$subtotal}/100 > harga_max THEN {$dijamin_persen}*harga_max
                                        ELSE persentasi*{$dijamin}/100 END
                                    FROM adm_jasa_perawat
                  WHERE fgid={$fgid_admin} AND
                      ".$sql_ifirm."
                      periode_start <= '".$periode_date."' AND is_active ='t' AND
                      persentasi > 0
                  ORDER BY periode_start DESC
                  LIMIT 1");
                    /*}else {
            $value = $subtotal*(5/100);
          }*/
                    break;
                case 'Perkelas' :
                    $value = $base->dbGetOne("SELECT tarif_adm
                        FROM adm_inap_tarif
                        WHERE fgid={$fgid_admin} AND hcid={$hcid} AND
                          periode_start <= '".$periode_date."' AND is_active ='t' AND tarif_adm > 0
                        ORDER BY periode_start DESC
                        LIMIT 1");
                    $value_dijamin = ($ifirm_id <> 0) ? $value : 0;
                    $value_dijamin = ($ins_pay_type == 1) ? 0 : $value_dijamin; //klo dijamin sejumlah uang, adm nya wajib bayar
                    break;
                default:
                    $value = 0;
                    break;
            }

            if($value == 0)
            {
                $tpl->assign('row', '');
            }
            else
            {
        // cek promo
        $mypromodiscount = $this->sub_get_diskon_promo($base, $plid, 52, 0, 0, $value);

        $bill_type  = $mypromodiscount['disc_type'];

        if($bill_type!='')
        {
          $promotxt = "<font color='red'><b> [PROMO][Discount]</b></font>";
          $discount_p = $mypromodiscount['discount_percent'];
          $discount   = $mypromodiscount['discount_amount'];

          $bill_type = 'd'; // adm selalu diskon all, karena ngga ada share dr nya

          if($discount!='')
          {
            if($discount > $value)
              $discount = $value;

            $discount_p = $discount / $value * 100;
          }
          else
          {
            $discount = $discount_p / 100 * $value;
          }

          $value_dijamin  = $discount_p / 100 * $value_dijamin;
        }

        if($discount==0)
        {
          $bill_type  = 'n';
          $promotxt = "";
          $discount_p = "";
          $discount   = "";
          $plid     = "";
        }

        //$ket = ($cek3 == 1)? "Biaya Administrasi" : "Biaya Administrasi Rawat Inap";
        $ket = ($cek3 == 1)? "Biaya Jasa Keperawatan" : $base->dbGetOne("SELECT hdrname FROM bill_patient_header WHERE bphid=52");

        // if($_SESSION['userdata']->pid==1) echo ('test'.$tgL_pulang);
                $tpl->assignDynamic('row', array(
                    'NO'        => ++$max_no,
                    'ID'        => -2,
                    'TGL'       => ($tgL_pulang !='') ? $tgL_pulang : date('d M Y H:i:s'),
          'KET'   => "<![CDATA[".iconv("UTF-8","UTF-8//IGNORE",$ket).$promotxt."]]>",
                    'UNIT'      => 1,
                    'THARGA'       => $value,
                    'DISCOUNT_TYPE' => $bill_type,
                    'OPT_DISC_CAMPURAN' => '', // BG-245872-TC105634-jurnal_diskon_campuran[AI] baris tambahan sistem, tidak pernah diskon campuran
                    'DISCOUNT_P'    => $discount_p,
                    'DISCOUNT_RP'   => $discount,
                    'DISCOUNT_RP_ORIG'   => $discount,
                    'DIJAMIN_P' => '',
                    'DIJAMIN'   => $value_dijamin,
                    'DIJAMIN_ORIG'   => $value_dijamin,
                    'WAJIB'     => $value - $discount - $value_dijamin,
                    'WAJIB_ORIG'     => $value - $discount - $value_dijamin,
                    //'BPHEADER' => ($cek3 == 1)?'Biaya Administrasi Rawat Jalan':$base->dbGetOne("SELECT hdrname FROM bill_patient_header WHERE bphid=24"),
                    'BPHEADER' => $ket,
                    'COST_DR'   => 0,
                    'SALES_RS'   => $value - $discount,
                    'COST_DR_ORIG'   => 0,
                    'SALES_RS_ORIG'   => $value,
                    'IS_PAKET'  => 'f',
          'TARIF_JKID'  => $value_dijamin,
          'BPHID' => 52,
          'DISC_WAJIB_BAYAR'  => '',
          'FLAGCOLOR'     => '',
          'PLID'      => $plid,
                ));
                $tpl->parseConcatDynamic('row');
            }
        }
        else
        {
            $tpl->assign('row', '');
        }

        $this->tpl = $tpl;
    }/*}}}*/

		function sub_list_regpatient_to_merge ($base) /*{{{*/
		{
			// if ($this->S['userdata']->pid == 1) $base->db->debug = true;
			$tpl = $base->_get_tpl('list_regpatient_to_merge.html');
			$regpid = intval($this->get_var('regpid', 0, 'int'));
			$pid = intval($this->get_var('pid', 0, 'int'));

			$tpl->assign(array(
				'TITLE' => 'List Registrasi Hari ini',
				'SID' => MYSID,
			));

			$base->db->SetFetchMode(ADODB_FETCH_ASSOC);
			$sql = "SELECT a.regpid, format_rm(a.pid) AS norm, TO_CHAR(a.reg_date, 'YYYY-MM-DD HH24:MI:SS') AS reg_date, a.no_sep,
					a.no_reg, b.name_formal AS dept, c.name_real AS nama_dokter, d.ifirm_id, d.ifirm_name
				FROM regpatient a
				INNER JOIN department b ON a.current_dept_nr = b.did
				INNER JOIN person c ON a.doctor_id = c.pid
				LEFT JOIN insurance_firm d ON a.ifirm_id = d.ifirm_id
				WHERE 1=1
					AND a.pid = {$pid}
					AND a.regpid = {$regpid}";
			$rs = $base->dbQuery($sql);

			$tpl->assign($rs->fields);

			$sql = "SELECT a.regpid, format_rm(a.pid) AS norm, TO_CHAR(a.reg_date, 'YYYY-MM-DD HH24:MI:SS') AS reg_date, a.no_sep,
					a.no_reg, b.name_formal AS dept, c.name_real AS nama_dokter, d.ifirm_id, d.ifirm_name, count(e.bprid) AS count_bprid,
					count(f.bprid) AS count_merged_bprid,
					ROW_NUMBER() OVER (ORDER BY (CASE WHEN count(e.bprid) > 1 THEN 0 ELSE 1 END), a.reg_date) AS no
				FROM regpatient a
				INNER JOIN department b ON a.current_dept_nr = b.did
				INNER JOIN person c ON a.doctor_id = c.pid
				LEFT JOIN insurance_firm d ON a.ifirm_id = d.ifirm_id
				LEFT JOIN bill_patient_row e ON a.regpid = e.regpid AND e.is_billed IS FALSE
				LEFT JOIN bill_patient_row f ON a.regpid = f.from_regpid AND f.regpid = {$regpid}
				WHERE 1=1
					AND a.pid = {$pid}
					AND a.regpid <> {$regpid}
					AND (f.bprid IS NOT NULL OR e.bprid IS NOT NULL)
				GROUP BY a.regpid, b.did, c.pid, d.ifirm_id
				ORDER BY (CASE WHEN count(e.bprid) > 1 THEN 0 ELSE 1 END), a.reg_date";
			$p = New TeraNavbar($base, 'row');
			$maxnum = $base->kcfg['maxnum'];
			// $p->show_page_num = false; // ngga ada paging

			$rs = $p->Execute($sql, $maxnum, $maxnum);

			$l = "";
			$links = $p->getlinks("all","on");
			for ($y = 0; $y < count($links); $y++) $l .= $links[$y] ."&nbsp;&nbsp;";
			$tpl->assign('PREVNEXT', $l);
			$base->db->SetFetchMode(ADODB_FETCH_DEFAULT);

			$tpl->defineDynamicBlock(array('row'));
			if ($rs->EOF) {
				$tpl->assign('row', '<tr><td colspan="6" align="center">Tidak ada data ditemukan...</td></tr>');
			}

			while(!$rs->EOF) {
				$tpl->assignDynamic('row', $rs->fields);
				switch (true) {
					case intval($rs->fields['count_merged_bprid']) > 0:
						$bg_row = 'bg-color-green';
						break;
					case intval($rs->fields['count_bprid']) < 1:
						$bg_row = 'bg-color-redLight';
						break;
					default:
						$bg_row = '';
						break;
				}
				$tpl->assignDynamic('row', array(
					'DISP_MERGE' => intval($rs->fields['count_bprid']) < 1 ? 'hidden' : '',
					'BG_ROW' => $bg_row,
				));
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}

			$this->tpl = $tpl;
		} /*}}}*/

		function sub_save_auth_history($base)
		{
		$regpid = $this->get_var('regpid');     		
        $bphid = $this->get_var('bphid');
        $from_set_disc = $this->get_var('from_set_disc',0);

			if (empty($regpid) || empty($bphid)) return false;

			$regpid = (int)$regpid;
			$bphid  = addslashes($bphid);

			$cek_ada = $base->dbGetOne("SELECT COUNT(*) FROM auth_history WHERE base_id = $regpid");

			if ($cek_ada > 0) {
				$sql_update = "
					UPDATE auth_history 
					SET bphid = '$bphid'
					WHERE base_id = $regpid
				";
				$base->dbquery($sql_update);
			}

			return true;
		}



}

?>
