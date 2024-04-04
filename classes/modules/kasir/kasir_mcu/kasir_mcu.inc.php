<?php

/**
 * Load DateParse for date parse.
 */
loadClass('dateparse');

class kasir_mcu extends kasir
{

    var $tpl = null;

    var $modname = 'Kasir MCU';

    var $errmsg = '';

    function kasir_mcu(&$base, $submenu = '')
    {
        $this->__construct($base, $submenu);
    }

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

    function sub_controller($base)/*{{{*/
    {
        $submenu = $this->get_var('cmd');
        if (method_exists($this,"sub_$submenu") &&
            (!eregi('controller',$submenu)))
        {
            $func = "sub_$submenu";
            $this->$func($base);
        } else {
            return $this->sub_list_perusahaan($base);
        }
    }

    function sub_list_perusahaan($base) /*{{{*/
    {
        //$base->db->debug = true;

        $cari   = $this->get_var('cari');
        $status = $this->get_var('status','buka');
        
        $tpl = $base->_get_tpl('kasir_list_mcu_perusahaan.html');
        $tpl->defineDynamicBlock('row');        
        
        $tpl->assign(array(
            'CARI'      =>  $base->getlang('Cari'),
            'FIRM'      =>  $base->getlang('Nama Perusahaan'),
            'STATUS'    =>  $base->getlang('Status'),
            'BUKA'      =>  $base->getlang('Buka'),
            'TUTUP'     =>  $base->getlang('Tutup'),
            'VCARI'     =>  $cari,
            'VCHKBUKA'     =>  ($status=='buka') ? 'checked="checked"' : '',
            'VCHKTUTUP'    =>  ($status=='buka') ? '' : 'checked="checked"',
        ));
        
        $sql = "SELECT  a.mcfid, a.mcf_regdate, a.ifirm_id ,b.ifirm_name, COUNT(c.mpapid) as tot_unreg
                FROM    mcu_firm a
                        JOIN insurance_firm b ON a.ifirm_id=b.ifirm_id
                        LEFT JOIN mcu_pasien_perusahaan c ON a.mcfid= c.mcfid
                WHERE   LOWER(b.ifirm_name) LIKE LOWER('%{$cari}%') AND is_closed = '".(($status=='buka') ? 'f' : 't')."'
                GROUP BY  a.mcfid, a.mcf_regdate, a.ifirm_id ,b.ifirm_name";

        $sql = "SELECT  aa.mcfid, aa.mcf_regdate, aa.ifirm_id ,aa.ifirm_name, aa.tot_unreg, COUNT(bb.regpid) as tot_reg, COUNT(dd.bpid) as tot_bill
                FROM (".$sql.") aa
                     LEFT JOIN mcu_firm_d bb ON bb.mcfid=aa.mcfid
                     LEFT JOIN bill_patient_row cc ON bb.regpid = cc.regpid AND cc.bphid = 32 -- menghindari bill yg lebih dari 1 (supaya ngga double saat di count)
                     LEFT JOIN bill_patient dd ON cc.bpid = dd.bpid AND bb.regpid = dd.regpid AND dd.is_closed
                GROUP BY  aa.mcfid, aa.mcf_regdate, aa.ifirm_id ,aa.ifirm_name, aa.tot_unreg ";
        
        // NAVIGATION BAR
        foreach($this->P as $k => $v)
        {
            $add_link .= "&".$k."=".$v;
        }   
                
        foreach($this->Q as $k => $v)
        {
            if($k!='row' && $k!='mod' && $k!='cmd')
            $add_link .= "&".$k."=".$v;
        }   
        $row = $this->get_var('row',0);
        $link = '&mod='.$this->get_var('mod').'&cmd='.$this->get_var('cmd').''.$add_link;
        global $QUERY_STRING;
        $QUERY_STRING = $link; 
        $p = new TeraNavbar($base);
        $p->show_page_num=false;
        $rs = $p->Execute($sql,'50','50');
        $l = "";
        $links = $p->getlinks("all", "on");
        for ($y = 0; $y < count($links); $y++)
        {
             $l .= $links[$y] . "&nbsp;&nbsp;";
        }

        $tpl->assign('PREVNEXT',$l);
        //-------------------------------------------------

        if($rs->EOF)
        {
            $tpl->assign('row' , '<tr align="center" bgcolor="#CCCCCC"><td colspan="8">'.$base->getLang('Data Tidak ditemukan').'</td></tr>');
        }
        $dp = new dateparse;
        $no = 1;

        while(!$rs->EOF)
        {
            $tgl_reg = explode(" ",$rs->fields['mcf_regdate']);
            $xpdate = explode("-",$tgl_reg[0]);
            $vdate = "yy=".$xpdate[0]."&mm=".$xpdate[1]."&dd=".$xpdate[2];

            $tot_peserta = $rs->fields['tot_reg'] + $rs->fields['tot_unreg'];
            $tot_unbill = $rs->fields['tot_reg'] - $rs->fields['tot_bill'];

            $tpl->assignDynamic('row',array(
                'VCLASS'        => ($rs->fields['is_closed']=='t') ? 'class="bg-color-red"' : "",
                'VNO'           => $no,
                'VIFIRM_ID'     => $rs->fields['ifirm_id'],
                'VDATE'         => $vdate,
                'VMCFID'        => $rs->fields['mcfid'],
                'VPRSHN'        => $rs->fields['ifirm_name'],
                'VREG_DATE'     => $dp->isodate2string($tgl_reg[0]),
                'VJUML_PASIEN'  => $tot_peserta,
                'VJUML_REG'     => $rs->fields['tot_reg'],
                'VJUML_BILLED'  => $rs->fields['tot_bill'],
                'VJUML_UNBILLED'=> $tot_unbill,
            ));
            $tpl->parseConcatDynamic('row');
            $rs->movenext();
            $no++;
        }
        
        $tpl->assign(array(
            'Lis_ MCU_Perusahaan'=>$base->getlang('List MCU Perusahaan'),
            'Nama_Perusahaan'=>$base->getlang('Nama perusahaan'),
            'Tanggal_Registrasi'=>$base->getlang('Tanggal Registrasi'),
            'Jumlah_Pasien'=>$base->getlang('Jumlah Pasien'),
            'Fungsi'=>$base->getlang('Fungsi'),
            'Daftar_baru'=>$base->getlang('Daftar Baru'),
            'Perusahaan'=>$base->getlang('Perusahaan'),
            ));
        
        $this->tpl = $tpl;
    } /*}}}*/


    function sub_list_pasien($base)
    {
        //$base->db->debug = true;
        $dp = new dateparse;

        $tpl = $base->_get_tpl('kasir_list_mcu_pasien.html');

        $excel=$this->get_var('excel');
        
        if ($excel == 'yes') 
        {
            $tpl = $base->_get_tpl('kasir_list_mcu_pasien_excel.html');

            header('content-type: application/vnd.ms-excel');
            header('Content-Disposition: attachment; filename=kasir_list_mcu_pasien.'.xls);
        
            $filename = $base->kcfg['basedir']."/images/style.css";
            $fd             = fopen ($filename, "r");
            $css            = fread ($fd, filesize ($filename));
            fclose ($fd);
        
            $tpl->assign('STYLE.CSS'    , $css);
            
            $this->no_format_money = true;
        }
        else
            $tpl = $base->_get_tpl('kasir_list_mcu_pasien.html');

        $tpl->defineDynamicBlock('row');
        $ifirm_id = $this->get_var('ifirm_id');
        $mcfid = $this->get_var('mcfid');

        $carinama = $this->get_var('carinama');
        $carirm = $this->get_var('carirm');
        $carireg = $this->get_var('carireg');
        $caristatus = $this->get_var('caristatus', 'all');

        $sql_p ="SELECT ifirm_name FROM insurance_firm WHERE  ifirm_id=".$ifirm_id;

        $tpl->assign(array(
            'VPRSHN'        => $base->dbGetOne($sql_p),
            'VIFIRMID'      => $ifirm_id,
            'VMCFID'        => $mcfid,

            'VCARI'         => $carinama,
            'VCARIRM'       => $carirm,
            'VCARIREG'      => $carireg,
            
            'VCHKALL'       => $caristatus == 'all' ? 'checked' : '',
            'VCHKBUKA'      => $caristatus == 'buka' ? 'checked' : '',
            'VCHKTUTUP'     => $caristatus == 'tutup' ? 'checked' : '',

            'CMDACTION'     => $caristatus == 'tutup' ? 'cancel_bill' : 'save_bill',
            'BTNPROSES'     => $caristatus == 'tutup' ? 'Batalkan Tagihan' : 'Selesaikan Tagihan',

            'SID'           => MYSID,
        ));

        $sql_filter = '';
        $sql_filter2 ='';

        if( $carinama !='') 
            $sql_filter .= " AND LOWER(CASE WHEN c.pid=0 THEN c.nama_bebas ELSE d.name_real END) LIKE '%".strtolower($carinama)."%'";

        if( $carirm !='') 
        {
            $carirm = preg_replace("/\D/","",$carirm);
            if($carirm=='') $carirm = -9999;
            $sql_filter .= " AND c.pid = '".$carirm."' ";
        }

        if( $carireg !='') 
            $sql_filter .= " AND c.no_reg = '".$carireg."' ";

        if($caristatus=='buka')
            $sql_filter2 .= " AND COALESCE(cc.is_closed,FALSE) IS FALSE ";

        if($caristatus=='tutup')
            $sql_filter2 .= " AND COALESCE(cc.is_closed,FALSE) IS TRUE ";
        
        $sql = "SELECT  c.pid, c.regpid, c.reg_date
                        ,(CASE WHEN c.pid=0 THEN c.nama_bebas ELSE d.name_real END) AS name
                        ,(CASE WHEN c.pid=0 THEN c.sex_bebas ELSE d.sex END) AS gender
                        , c.no_reg, f.paket_name
                FROM    mcu_firm a
                        JOIN mcu_firm_d b ON a.mcfid=b.mcfid
                        JOIN regpatient c ON b.regpid=c.regpid
                        JOIN person d ON c.pid=d.pid
                        JOIN mcu_pasien e ON e.regpid=b.regpid
                        JOIN mcu_paket f ON e.mpid = f.mpid
                WHERE   a.mcfid=$mcfid 
                        ".$sql_filter."
                ORDER BY c.reg_date";

        $sql = "SELECT aa.pid, aa.regpid,aa.reg_date, aa.name, aa.gender, aa.no_reg, aa.paket_name, 
                        (CASE WHEN cc.bpid IS NOT NULL THEN cc.total_discount ELSE SUM(bb.amount+bb.potongan) END)  as tot_tagihan, 
                        cc.is_closed, cc.bill_date, cc.bpid, dd.name_real as user_name
                FROM (".$sql.") aa
                     LEFT JOIN bill_patient_row bb ON bb.bphid = 32 AND aa.regpid = bb.regpid 
                     LEFT JOIN bill_patient cc ON bb.bpid = cc.bpid AND aa.regpid = cc.regpid 
                     LEFT JOIN person dd ON cc.create_id = dd.pid
                WHERE 1=1 
                        ".$sql_filter2."
                GROUP BY aa.pid, aa.regpid,aa.reg_date,aa.name, aa.gender, aa.no_reg, aa.paket_name, cc.is_closed, cc.bill_date, cc.bpid, cc.total_discount,dd.name_real
                ORDER BY aa.no_reg";

        $rs  = $base->dbQuery($sql);

        if($rs->EOF)
        {
            $tpl->assign('row' , '<tr><td colspan="9">Data tidak ditemukan</td></tr>');
        }
        $no = 1;
        while(!$rs->EOF)    
        {
            if(strtolower($rs->fields['gender'])=='m')
                $vimg = "person-male.png";
            else
                $vimg = "person-female.png";
            
            $chkdisable = '';

            if($caristatus!='tutup')
            {
                if($rs->fields['is_closed'] == 't') 
                    $chkdisable = 'disabled';    
            }

            $tpl->assignDynamic('row',array(
                'VNO'           => $no,
                'VICONGENDER'   => $vimg,
                'VBPID'         => $rs->fields['bpid'],
                'VPID'          => $rs->fields['pid'],
                'VRM'           => $this->get_medical_record_id($rs->fields['pid']),
                'VNAMA'         => $rs->fields['name'],
                'VNOREG'        => $rs->fields['no_reg'],
                'VTGLREG'       => $dp->dbtstamp2stringlong($rs->fields['reg_date']),
                'VREGPID'       => $rs->fields['regpid'],
                'VPAKETMCU'     => $rs->fields['paket_name'],
                'VTAGIHAN'      => $this->format_money($base,$rs->fields['tot_tagihan']),
                'VUSER'         => $rs->fields['user_name'] == '' ? '' : 'Oleh : '.$rs->fields['user_name'],
                'VSTATUSBILL'   => $rs->fields['is_closed'] == 't' ? 'Tutup' : 'Buka',
                'CHKDISABLE'    => $chkdisable,
                'ROWBG'         => $rs->fields['is_closed'] == 't' ? 'bg-color-greenLight' : '',
                'VTGLBILL'      => $rs->fields['bill_date']!='' ? $dp->dbtstamp2stringlong($rs->fields['bill_date']) : '',
                'DISPBTNPRINTBILL'  => $rs->fields['bpid'] != '' ? '' :  'display:none;',
            ));
            $tpl->parseConcatDynamic('row');
            $rs->movenext();
            $no++;
        }
    
        $this->tpl=$tpl;
    }

    function sub_save_bill($base)
    {
        //$base->db->debug = true;

        $mcfid = $this->get_var('mcfid');
        $ifirm_id = $this->get_var('ifirm_id');
        $pilih_reg = $this->get_var('pilih_reg');

        if(empty($pilih_reg))
        {
            die("<script>alert('Tidak Ada Registrasi yang dipilih.');window.location.replace('?mod=kasir_mcu_controller&cmd=list_pasien&mcfid=".$mcfid."&ifirm_id=".$ifirm_id."&".MYSID."');</script>");
        }

        $kasir = $this->S['userdata']->pid;

        $coaid_ar = $base->dbGetOne("SELECT coaid_ar FROM insurance_firm WHERE ifirm_id = ".$ifirm_id);
        if(!$coaid_ar) $coaid_ar = $base->dbGetOne("SELECT coaid FROM gl_coa WHERE default_account = 'C_RECEIVABLE_ACCT_COMPANY'");

        $base->db->beginTrans();

        foreach($pilih_reg as $key => $regpid)
        {
            // cek apakah sudah dibill tapi belum dibayar
            $rs_bill = $base->dbQuery("SELECT a.bill_id, b.bpid, b.is_closed 
                                        FROM bill_patient_row a 
                                             LEFT JOIN bill_patient b ON a.bpid = b.bpid
                                        WHERE bphid = 32 AND a.regpid =".$regpid);

            $mcu_bill_id = $rs_bill->fields['bill_id'];
            $mcu_bpid = $rs_bill->fields['bpid'];
            $mcu_ic_closed = $rs_bill->fields['ic_closed'];

            if($mcu_bpid == '') // kalau belum di bill
            {
                // create bill nya 
                $bpid = $base->dbGetOne("SELECT NEXTVAL('bill_patient_bpid_seq')");
                $bill_type = $base->dbGetOne("SELECT CASE WHEN is_inpatient = 't' THEN 'IP' ELSE 'OP' END FROM regpatient WHERE regpid=".$regpid."");

                $rec = array(
                    'regpid'    => $regpid,
                    'bpid'      => $bpid,
                    'create_id' => $kasir,
                    'modify_id' => $kasir,
                    'bill_type' => $bill_type,
                    'coaid_ar'  => $coaid_ar,
                );

                $rs = $base->dbQuery("SELECT * FROM bill_patient WHERE 1 = 2");
                $sqli = $base->db->getInsertSQL($rs, $rec);
                $ok = $base->dbQuery($sqli);

                // simpan bill hanya untuk mcu dan detail paket mcu nya
                $sqli = "UPDATE bill_patient_row
                        SET amount = 0,
                            potongan = amount+potongan,
                            bill_type = 'n',
                            discount = 0,
                            is_fix = 1,
                            modify_id = ".$kasir.",
                            modify_time = now(),
                            ifirm_id = ".$ifirm_id.",
                            bpid = ".$bpid.", 
                            is_billed = 't'
                    WHERE regpid = ".$regpid." AND ((bphid=32 AND bill_id = ".$mcu_bill_id.") OR (bphid<>32 AND ppid = ".$mcu_bill_id."))";
                $ok = $base->dbQuery($sqli);

                //update bill_patient
                $total_dijamin = $base->dbgetone("SELECT SUM(potongan) AS total_potongan FROM bill_patient_row WHERE bpid = ".$bpid);

                $sqli = "UPDATE bill_patient
                        SET total_amount = 0,
                            total_discount = ".$total_dijamin.",
                            is_final = 't'
                        WHERE bpid = $bpid";
                $ok = $base->dbQuery($sqli);
            }
            else // kalau sudah di bill
                $bpid = $mcu_bpid;

            if($mcu_ic_closed != 't') // close bill
            {
                //update bill_patient
                $sqli = "UPDATE bill_patient
                        SET is_closed = 't'
                        WHERE bpid = $bpid";
                $ok = $base->dbQuery($sqli);
            }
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
            $error_msg = 'Tagihan telah diselesaikan.';
        }
        else
        {
            $base->db->rollBackTrans(); 
            $error_msg = 'Tagihan GAGAL diselesaikan.';
        }
    
        die("<script>alert('".$error_msg."');window.location.replace('?mod=kasir_mcu_controller&cmd=list_pasien&mcfid=".$mcfid."&ifirm_id=".$ifirm_id."&".MYSID."');</script>");
    }

    function sub_cancel_bill($base)
    {
        //$base->db->debug = true;
        //$this->myprint_r($this->P);

        $mcfid = $this->get_var('mcfid');
        $ifirm_id = $this->get_var('ifirm_id');
        $pilih_reg = $this->get_var('pilih_reg');
        $keterangan_cancel = $this->get_var('keterangan_cancel');

        if(empty($pilih_reg))
        {
            die("<script>alert('Tidak Ada Registrasi yang dipilih.');window.location.replace('?mod=kasir_mcu_controller&cmd=list_pasien&mcfid=".$mcfid."&ifirm_id=".$ifirm_id."&".MYSID."');</script>");
        }

        $base->db->beginTrans();

        $ok = true;

        foreach($pilih_reg as $key => $regpid)
        {
            $bpid = $base->dbgetone("SELECT bpid FROM bill_patient_row WHERE bphid = 32 AND regpid = ".$regpid);

            $rs_pat = $base->dbquery("SELECT a.no_reg, a.pid, (CASE WHEN a.pid=0 THEN a.nama_bebas ELSE b.name_real END) AS nama_pasien 
                                    FROM regpatient a
                                            JOIN person b ON a.pid = b.pid
                                    WHERE a.regpid = ".$regpid);
            $rs_bill = $base->dbquery("Select bill_no, bill_type FROM bill_patient WHERE bpid=".$bpid);

            // simpan historynya

            $next_cbphid  = $base->dbgetone("select  nextval('cancel_bill_patient_header_cbphid_seq') " );
            
            $rec = array();
            $rec["cbphid"]      = $next_cbphid;
            $rec["regpid"]      = $regpid;
            $rec["bpid"]        = $bpid;
            $rec["bill_type"]   = $rs_bill->fields('bill_type');
            $rec["bill_no"]     = $rs_bill->fields('bill_no');
            $rec["create_time"] = date("d-m-Y  H:i:s",time());
            $rec["note"]        = $keterangan_cancel;
            $rec["create_id"]   = $this->S['userdata']->pid;
            $rec["no_rm"]       = $rs_pat->fields('pid');
            $rec["no_reg"]      = $rs_pat->fields('no_reg');
            $rec["nama_pasien"] = $rs_pat->fields('nama_pasien');
            
            //$this->myprint_r($rec);

            $sql = "SELECT * FROM cancel_bill_patient_header WHERE 1=2";
            $rsi  = $base->dbQuery($sql);

            $sqli = $base->db->getInsertSql($rsi, $rec);

            if($ok)
            {
                if($sqli!='')
                    $ok = $base->dbquery($sqli);
            }

            if($ok)
            {
                $ok = $base->dbquery("select insert_cancel_bill(".$next_cbphid.",".$regpid.")");
            }

            // update bill_patient_row , dipisah karena nominal hanya bisa diubah setelah bpid nya di null kan dulu

            $sqlu = "UPDATE bill_patient_row 
                    SET is_billed='f', 
                        bpid=NULL,
                        is_fix = NULL,
                        modify_id = ".$this->S['userdata']->pid.",
                        modify_time = now()
                    WHERE bpid='$bpid' AND regpid='$regpid' ";

            if($ok)
                $ok = $base->dbquery($sqlu);

            $sqlu = "UPDATE bill_patient_row 
                    SET amount = amount+potongan, 
                        potongan = 0
                    WHERE bpid='$bpid' AND regpid='$regpid' ";

            if($ok)
                $ok = $base->dbquery($sqlu);

            // hapus bill_patient

            $sqlu = "DELETE FROM bill_patient WHERE bpid='$bpid' AND regpid='$regpid'";

            if($ok)
                $ok = $base->dbquery($sqlu);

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
            $error_msg = 'Tagihan telah dibatalkan.';
        }
        else
        {
            $base->db->rollBackTrans(); 
            $error_msg = 'Tagihan GAGAL dibatalkan.';
        }
    
        die("<script>alert('".$error_msg."');window.location.replace('?mod=kasir_mcu_controller&cmd=list_pasien&mcfid=".$mcfid."&ifirm_id=".$ifirm_id."&".MYSID."');</script>");
    }

}
?>
