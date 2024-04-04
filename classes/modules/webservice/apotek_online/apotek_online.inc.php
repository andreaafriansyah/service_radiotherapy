<?php
/**
 * @author Reynaldi.hadisaputra@teramedik.com
 * @copyright 2022
 */
 
loadClass('navbar.teranavbar');
loadClass('dateparse');
class apotek_online extends webservice
{
    function apotek_online(&$base,$submenu="")
    {
        if (!defined("BASE_LOADED")) die("patient: base class not loaded");

        //run parent's constructor
        $this->modules();
        if (method_exists($this,"sub_$submenu"))
        {
          $func = "sub_$submenu";
          $this->$func($base);
        }
        return $this;
    }
    
    function sub_controller($base)/*{{{*/
    {
        $submenu = $this->get_var('cmd');
        if(method_exists($this,"sub_$submenu") && $submenu!='controller')
        {
          $func = "sub_$submenu";
          $this->$func($base);
        }
    }

    function sub_list($base)
    {
        $tpl = $base->_get_tpl("bpjs/apotek_online_list.html");
        $tpl->defineDynamicBlock('row');
        $start            = $this->get_var('tgl1', date('d-m-Y'));
        $end              = $this->get_var('tgl2', date('d-m-Y'));
        $tipe             = $this->get_var('tipe');
        $sep              = $this->get_var('sep');
        $status_pasien    = $this->get_var('status_pasien');
        $rm               = @intval(trim(str_replace('-', '', $this->get_var('rm'))));
        $oldrm            = $this->get_var('oldrm');
        $tagihan          = $this->get_var('tagihan',2);
        $nosep            = $this->get_var('nosep');
        $nama_pasien      = $this->get_var('nama_pasien');
        $tipe_periode     = $this->get_var('tipe_periode');
        $did              = $this->get_var('did','');

        $sql_stat = "SELECT 'Sudah Pulang' as name,'t' as id
                      UNION ALL
                     SELECT 'Belum Pulang' as name,'f' as id";
        $rs_stat = $base->dbquery($sql_stat);
        $cb_status_pasien = $rs_stat->getMenu2('status_pasien', $status_pasien, true, false, 0, ' class="textbox" id="status_pasien"');

        $sqd = "SELECT name_formal, did FROM department WHERE did NOT IN (1, 5, 17) AND dept_type = '0' ORDER BY name_formal"; //kecuali adm(17),rawat inap(5)
        $rd = $base->dbquery($sqd);
        $vdept = $rd->getMenu2('did', $did, true, false, 0, '');

        $rs_tagihan = $base->dbQuery("SELECT 'ALL' as txt, 1 as id UNION ALL SELECT 'Ada Tagihan' as txt, 2 as id UNION ALL SELECT 'Tidak Ada Tagihan' as txt, 3 as id");
        $cb_status_tagihan = $rs_tagihan->getMenu2('tagihan',$tagihan, false, false, 0, ' class="textbox" id="tagihan"');

        $firm_bpjs        = $base->dbGetOne("select data from configs_rs where confname='ifirm_bpjs'");

        $tpl->assign(array(
            'tgl1'          => $start,
            'tgl2'          => $end,
            'VRM'           => $this->get_var('rm'),
            'VOLDRM'        => $oldrm,
            'SEP'           => $this->get_var('sep'),
            'CHTRI'         => ($tipe == 't') ? 'selected="selected"' : '',
            'CHTRJ'         => ($tipe == 'f') ? 'selected="selected"' : '',
            'STATUSF'       => $statusx,
            'STATUSPASIEN'  => $cb_status_pasien,
            'CBSTATTAG'     => $cb_status_tagihan,
            'CB_DEPT'       => $vdept,
            'VNOSEP'        => $nosep,
            'VNAMA_PASIEN'  => $nama_pasien,
        ));

        $sqladd = "";

        if($tipe_periode == 'tgl_masuk'){
            $sql_periode = " date (reg_date) BETWEEN DATE ('" . $start . "') AND DATE ('" . $end . "') ";
        }else{
            $sql_periode = " date (a.discharge_date) BETWEEN DATE ('" . $start . "') AND DATE ('" . $end . "') ";
        }

        if($tipe == 't'){
            $sqladd .= " AND a.is_inpatient is true";
        }
        if($tipe == 'f'){
            $sqladd .= " AND a.is_inpatient is false";
        }

        if($status_pasien == 't'){
            $sqladd .= " AND a.is_discharged is true";
        }
        if($status_pasien == 'f'){
            $sqladd .= " AND a.is_discharged is false";
        }

        if($nama_pasien){
            $sqladd .= " AND lower(c.name_real) like lower('%".$nama_pasien."%')";
        }

        if($rm){
            $sqladd .= " AND a.pid = ".$rm;
        }

        if($oldrm){
            $sqladd .= " AND c.old_rm = ".$oldrm;
        }

        if($did){
            $sqladd .= " AND a.current_dept_nr = ".$did;
        }

        if($nosep){
            $sqladd .= " AND a.no_sep = '".$nosep."'";
        }



        $rs = $base->dbQuery("SELECT a.*,
                                      c.name_real as nama_pasien,
                                      d.name_real as dokter,
                                      (CASE WHEN a.current_dept_nr = 5 THEN 'Rawat Inap' ELSE 'Rawat Jalan' END) as tipe_reg,
                                      (CASE WHEN a.current_dept_nr = 5 THEN h.class_name ELSE j.name_short END) as dept,
                                      i.tanggal as tgl_resep,
                                      i.no_resep,
                                      c.sex
                                FROM regpatient a
                                LEFT JOIN regpatient_insurance b ON b.regpid = a.regpid AND b.ifirm_id IN ($firm_bpjs)
                                INNER JOIN person c ON c.pid = a.pid
                                INNER JOIN person d ON d.pid = a.doctor_id
                                LEFT JOIN verifikasi_bpjs e ON e.regpid = a.regpid
                                LEFT JOIN hotel_bed f ON f.hbid = a.current_bed_nr
                                LEFT JOIN hotel_room g ON g.hrid = f.hrid
                                LEFT JOIN hotel_class h ON h.hcid = g.hcid
                                INNER JOIN transaksi i ON i.noreg = a.regpid
                                LEFT JOIN department j ON j.did = a.current_dept_nr
                                WHERE ".$sql_periode."
                                ".$sqladd);
        if ($rs->EOF) {
            $tpl->Assign('row', '<tr><td align=center colspan=9>' . $base->getLang('Tidak Ada Data') . '</td></tr>');
        }
        $no = 1;
        while (!$rs->EOF) {
            $tpl->assignDynamic('row', array(
                'VNO'       => $no++,
                'VNAMA'     => $rs->fields['nama_pasien'],
                'VNORM'     => $this->get_medical_record_id($rs->fields['pid']),
                'VSEX'      => $rs->fields['sex'] == 'm' ? 'person-male.png' : 'person-female.png',
                'VSEP'      => $rs->fields['no_sep'],
                'VKARTU'    => $rs->fields['nopeg'],
                'VTGL_REG'  => date('d-m-Y H:i',strtotime($rs->fields['reg_date'])),
                'VTIPE_REG' => $rs->fields['tipe_reg'],
                'VDEPT'     => $rs->fields['dept'],
                'VTGL_RESEP'=> date('d-m-Y H:i',strtotime($rs->fields['tgl_resep'])),
                'VNO_RESEP' => $rs->fields['no_resep'],
            ));
            $tpl->parseConcatDynamic('row');
            $rs->moveNext();
        }


        $this->tpl =& $tpl;
    }

    function sub_mapping($base)
    {
        $tpl = $base->_get_tpl("bpjs/apotek_online_mapping_list.html");
        $this->tpl =& $tpl;
    }

    function sub_add_mapping_obat($base)
    {
        $tpl = $base->_get_tpl("bpjs/apotek_online_mapping_add.html");
        
        $list_obat = $base->dbQuery("SELECT nama_brg,kode_brg FROM mst_barang WHERE is_logistik is false and is_aktif is true ORDER BY nama_brg");
        $CBOBAT = $list_obat->getMenu2('kode_brg', $kode_brg, true, false, 0, ' class="textbox" id="kode_brg"');
        $tpl->assign(array(
            'CBOBAT'  => $CBOBAT,
        ));

        $this->tpl =& $tpl;   
    }

    function sub_save_mapping_obat($base)
    {
        return true;
    }

    function sub_konfig($base)
    {
        $tpl = $base->_get_tpl("bpjs/apotek_online_konfigurasi.html");
        $this->tpl =& $tpl;   
    }

}