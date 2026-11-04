<?php
loadClass('navbar.teranavbar');
loadClass('dateparse');
class resep_elektronik extends penggunaan_obat
{
  var $tpl      = "";
  var $modname  = "Resep Elektronik";
  var $page_msg = "";
  var $_sqlku   = "";
    var $lock_sql = "SELECT * FROM global_setup WHERE  setup_group='lock' AND setup_name='inventory_related' FOR UPDATE";
  
  // Daftar gudang kecil yang yg stoknya boleh minus
  var $arr_mgk = array(
  #15,// OT2
  #43,// AE
  #44,// OPDNURSE
  81 // CASIER
  );
  function resep_elektronik(&$base,$submenu="")/*{{{*/
  {
    if (!defined("BASE_LOADED")) die("resep_elektronik Obat: base class not loaded");

    //run parent's constructor
    $this->Modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("resep_elektronik Obat: no submenu '$submenu' function");
    return $this;
  }/*}}}*/
  
    /** controller, sub command dari module ini dari param 'cmd',
    *  dibuat spy file xml tdk terlalu banyak
    */
    function sub_controller($base)/*{{{*/
    {
        $submenu = $this->get_var('cmd');
        if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu)))
      { 
            $func = "sub_$submenu";
          $this->$func($base);
      }
        else return $this->sub_resep_elektronik_list($base);
    }/*}}}*/


 function sub_resep_elektronik_list($base)/*{{{*/
   {
      #$base->db->debug = true;
      
      $d = new dateparse;
      $tpl = $base->_get_tpl('patient_penggunaan_obat_elektronik.html');
      $asal = 'billed';
      $regpid=@intval($this->get_var('regpid'));
      $kode_obat=$this->get_var('kode_obat');
      $nama_obat=$this->get_var('nama_obat');
      $satuan=$this->get_var('satuan');
      $popup=$this->get_var('popup');
      $ruang=$this->get_var('ruang');
      //$doc_id = $base->dbGetOne("SELECT doctor_id FROM regpatient WHERE regpid=".$regpid); 
      $penrek = $this->get_var('penrek');
      $pid = @intval($this->get_var('pid'));
            $type_data = $this->get_var('type_data'); //2 => untuk resep RJ, 3 => untuk resep RI

      if($penrek=='') $tpl->assign('none', '');
      else $tpl->assign('none', 'none');
      if($popup=='t'){
        $pop_up='';
      }else{
        $pop_up='none';
      }
      
      $tpl->defineDynamicBlock('rowd');
      $tpl->assign(array(
      'Judul_Baru'  => $base->getlang('Pemakaian Obat dan Alkes'),
      'Judul_Daily' => $base->getlang('Resep Elektronik'),
      'VALDADOS'      => $valdados,
      'KODEITEM'    => $base->getlang('Kode Obat'),
      'NAMAITEM'    => $base->getlang('Nama Obat'),
      'TOTBERI'   => $base->getlang('Total Jml Obat'),
      'DIBERI'    => $base->getlang('Jml Obat Diberi'),
      'STATUS'    => $base->getlang('Status'),
      'SATUAN'    => $base->getlang('Satuan'),
      'VSIGNA'    => $base->getlang('Signa'),
            'ACTION'    => $base->getlang('ACTION'),
      'NO'        => $base->getlang('No'),
      'POPUP'       => $pop_up,
      'TANGGAL'     => $base->getlang('Tanggal'),
      'VREGPID'     => $regpid,
      'VPID'        => $pid ,
      'NORES'       => $base->getlang('Nomor Resep'),
      'DOKTER'      => $base->getlang('Dokter'),
      'FUNCTION'      => $base->getlang('Fungsi'),
      'USER'        => $base->getlang('User Input'),
            'VTYPE_DATA'    => $type_data,
      ));
      
      $sqlr = "select count(*) as jml from transaksi_daily td where td.noreg=$regpid";
      $rsrr = $base->dbquery($sqlr);
      $jml = $rsrr->fields['jml'];
      if ($jml>0)
      {  
        $sqld = "SELECT td.kode_trans, td.tgl_resep, td.no_resep, td.kode_dr, td.nama_user, td.is_draft, td.kode_dr 
             FROM transaksi_daily td 
                         INNER JOIN regpatient rp ON(rp.regpid=td.noreg)
             WHERE td.noreg=$regpid 
             --AND rp.is_discharged='t'
             ORDER BY td.tgl_resep DESC,  td.no_resep, td.kode_trans ASC";
             
        $rsrd = $base->dbquery($sqld);
        $no = 0; 
        $noresep = "";
                
                if(($_SESSION['userdata']->pid==$rsrd->fields['kode_dr']) OR ($_SESSION['userdata']->is_admin='t'))
                    $editable ='yes';
                else
                    $editable ='no';
                    
        while(!$rsrd->EOF)
        {
           $no++;
           $edit_d    = '<img src="images/edit.gif" border="0" title="Edit Resep Elekronik" onclick="edit_row_d(\''.$rsrd->fields['kode_trans'].'\', this, \'edit\');" style="cursor: pointer;">';
           $hapus_d   = '<img src="images/mark1.gif" border=0 title="Hapus Resep Elekronik" onclick="delete_row_d(\''.$rsrd->fields['kode_trans'].'\', this, \'del\');" style="cursor: pointer;">';
           $fungsi_d  = $edit_d." &nbsp; ".$hapus_d;
                     
          if($rsrd->fields['is_draft']=='f'){
            $fungsi_d = "";
          } 
                    //filter ini jangan ditukar posisinya sama filter di atas yah :D
                    if($editable=='no')
                    {
                        $fungsi_d = "";
                    }   
                    
          if ($rsrd->fields["is_confirmed"] == "t")
          {
            $is_confirm = "yes";
          }                    
          else
          {
            $is_confirm = "no";
          }
    
          $tpl->assignDynamic('rowd',array(
              'VNORES_D'         => '['.$rsrd->fields['no_resep'].']',
              'VNO_D'          => $no,
              'DATE_D'         => $d->dbtstamp2string(substr($rsrd->fields['tgl_resep'],0,10)),
              'VUSER_D'          => $rsrd->fields['nama_user'], 
              'VDOKTER_D'        => $base->dbGetOne("select nama from list_dokter where pid='".$rsrd->fields['kode_dr']."'"),
              'VFUNC_D'        => $fungsi_d,
              'ROWID_D'      => $rsrd->fields['kode_trans'],
              'LOCATIONEDIT_D'   => '?mod=patient_outpatient_resep_noheader&cmd=resep_daily&id_resep='.$rsrd->fields['kode_trans'].'&pid='.$this->get_var('pid').'&regpid='.$regpid.'&'.MYSID,
              'LOCATIONDEL_D'    => '?mod=patient_outpatient_resep_noheader&cmd=delete_exist_trans&transid='.$rsrd->fields['kode_trans'].'&pid='.$this->get_var('pid').'&regpid='.$regpid.'&'.MYSID,
              'LOCATIONDETAIL_D' => '?mod=patient_outpatient_resep_noheader&cmd=detail_resep&transid='.$rsrd->fields['kode_trans'].'&pid='.$this->get_var('pid').'&regpid='.$regpid.'&'.MYSID,
              'ISCONFM_D'        => "yes",//$is_confirm,
                        'VSTATUS'          => ($rsrd->fields['is_draft']=='t')?"Save Draft":"Save Final",
          ));
        $tpl->parseConcatDynamic('rowd');
        $rsrd->moveNext();
      
      }
    }
    else
    {
       $tpl->assign(array(
       'rowd'=>"<tr bgcolor=\"#DEE0E0\"><td align=\"center\" colspan=\"7\">".$base->getLang('Data Tidak ditemukan')."&nbsp;</td></tr>"
       ));
    }   
    $this->tpl = $tpl;
  }/*}}}*/
  
  function sub_detail_resep($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('detail_resep_elektronik.html');
    $tpl->defineDynamicBlock('row');
    $trid=$this->get_var('transid');
    $pid=$this->get_var('pid');
    $regpid=$this->get_var('regpid');

    $from_or = $this->get_var('from_or');
    $_SESSION['from_or'] = $from_or;

    $tpl->Assign(array(
      'PID'    => $pid,
      'TRID'   => $trid,
      'REGPID' => $regpid,
      'SID'    => MYSID,
    ));

    $no='1';
    if ($trid < 0) //data migrasi
    {
      //data migrasi
      $sql = "SELECT c.oe_tran_serial_no,c.edate,f.pid AS doctor_id,f.nama,b.item_code,
              a.t_amount,b.item_desc,a.qty,
              FROM raw_bill2 a JOIN raw_cm_lkp b ON (a.charge_master_serial_no=b.charge_master_serial_no  AND b.item_type_serial_no=15)
              JOIN raw_oetrans c ON (a.oe_trans_serial_no=c.oe_tran_serial_no)
              JOIN raw_regp d ON (c.p_register=d.p_register AND c.p_visitno=d.p_visitno AND c.mrno=d.mrno)
              LEFT JOIN  raw_doc e ON (a.doc_serial_no=e.doc_serial_no)
              LEFT JOIN list_dokter f ON (e.pid=f.pid)
              WHERE 
              d.regpid=$regpid";
      $rs = $base->dbquery($sql);
      
      while(!$rs->EOF)
      {
        $tpl->assignDynamic('row',array(
              'VNO'=>$no,
              'VKODE'=>$rs->fields['kode_brg'],
              'VKODENEW'=>$rs->fields['item_code'],
              'VITEM'=>$rs->fields['item_desc'],
              'JML'=>$rs->fields['qty'],
              'VSAT'=>$rs->fields['satuan'],
              'VATUR'=>$rs->fields['signa'],
        
            ));
        $tpl->parseConcatDynamic('row');
        $rs->moveNext();
        $no++;
      }
      $tpl->assign('KOSONG','');

    }

    
    $sql = "select td.kode_trans, td.tgl_resep, td.no_resep, td.kode_dr, td.nama_user
          , f.*, sg.sdesc, sg.scode, td.resep_manual
         FROM transaksi_daily td
                 INNER JOIN transaksi_daily_d f ON(td.kode_trans = f.kode_trans)
                 LEFT JOIN signa sg ON(sg.scode=f.signa AND sg.type='1') 
         WHERE td.noreg=$regpid AND td.kode_trans=".$trid."
         ORDER BY td.tgl_resep DESC,  td.no_resep, td.kode_trans ASC";
             #echo $sql;
    $rs = $base->dbquery($sql);
        
        $tpl->assign(array('VRESEP_MANUAL'=>$rs->fields['resep_manual']));
        
    if($rs->EOF && $trid > 0)
    {
      $tpl->assign(array(
      'row'=>'',
      'KOSONG'=>"<tr bgcolor=\"#DEE0E0\"><td align=\"center\" colspan=\"7\">Tidak ada obat yang diresepkan&nbsp;</td></tr>"
      ));
    }else{
      $tpl->assign('KOSONG','');
    }
    
    $no='1';
    while(!$rs->EOF)
    {
      $tpl->assignDynamic('row',array(
            'VNO'=>$no,
            'VKODE'=>$rs->fields['kode_brg'],
            'VKODENEW'=>$rs->fields['kode_brg'],
            'VITEM'=>$rs->fields['nama_barang'],
            'JML'=>$rs->fields['banyak'],
            'VSAT'=>$rs->fields['kode_satuan'],
            'VSIGNA'=>($rs->fields['sdesc']=='')?$rs->fields['signa']:'['.$rs->fields['scode'].'] '.$rs->fields['sdesc'],
            
          ));
      $tpl->parseConcatDynamic('row');
      $rs->moveNext();
      $no++;
    }
    
    $this->tpl = $tpl;

}//end detail resep/*}}}*/

  function sub_choose_obat_racikan($base)/*{{{*/
  {
    $tpl = $base->_get_tpl("choose_obat_racikan.html");
    $tpl->defineDynamicBlock('row');
    
    // if ($this->S['userdata']->pid == 1) $base->db->debug = true;
    $thisRow = $this->get_var('thisRow');
    $kode_gk = $this->get_var('kode_gk');
    $regpid = $this->get_var('regpid');
    $key_item = $this->get_var('key_item');
    $is_ranap = $this->get_var('is_ranap');

    $curr_periode_id = $base->dbgetone("select MAX(periode_id) FROM periode_tarif WHERE is_active='t' AND periode_start <= now()");
    $periode_date = $this->_get_tanggal_periode_tarif($base,$regpid,'now()');
    $fgid = $this->get_patient_fgid($base,$regpid);
    $hcid = $this->get_patient_default_hcid($base,$regpid);
    
    $addSql1 = $addSql2 = $addSql3 = "";

		$ifirm = $this->get_firm_id_by_reg($base, $regpid);

		$firm_bpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs'");
		$ifirm_obat_bpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_obat_bpjs'");
		$firm_inhealth = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_inhealth'");

		$addCond = " AND (jenis_penjamin is null OR jenis_penjamin = 'umum' OR jenis_penjamin = '') ";

		if ( $ifirm )
		{
			// if ( $ifirm == $firm_bpjs ){
			if ( in_array($ifirm, explode(',', $ifirm_obat_bpjs)) ){
				//$cek_cob = $base->dbGetOne("SELECT ifirm_id FROM regpatient_insurance WHERE regpid = ".$regpid);
				//if($cek_cob){
				//	$addSql3 = "";
				//}else{
				$addSql3 = " AND p_bpjs IS TRUE ";
				//}
			}else{
				$addSql3 = " AND p_umum IS TRUE ";
			}
			//if ( $ifirm == $firm_inhealth )
			//$addSql3 = " AND jenis_penjamin = 'inhealth' ";
		}else{
			$addSql3 = " AND p_umum IS TRUE ";
		}

    if ($kode_brg != '') {
      $addSql1 .= " AND kode_brg='$kode_brg'";
      $addSql2 .= " AND b.kode_brg='$kode_brg'";
      $addSql3 .= " AND a.kode_brg='$kode_brg'";
    }
    
    if($key_item !='') {
      $addSql3 .= "AND (UPPER(a.kode_brg) LIKE UPPER('%".trim($key_item)."%') OR UPPER(a.nama_brg) LIKE UPPER('%".trim($key_item)."%'))";
    }

    $sql ="SELECT a.nama_brg, a.kode_brg, a.kode_satuan, a.komposisi AS zat_aktif, c.sdesc AS zat_aktif2, 
              b.selling AS harga, COALESCE(a.dosis,'') AS dosis, 
              CASE WHEN a.satuan_dosis ISNULL OR a.satuan_dosis='' THEN a.kode_satuan ELSE a.kode_satuan || ':::' ||  a.satuan_dosis END AS list_satuan
              ,(CASE WHEN a.is_askes = 't' OR a.kode_lokasi = '12001' THEN 't' ELSE 'f' END) AS is_fornas , b.periode_id, a.keterangan_dosis
           FROM mst_barang a
              LEFT JOIN (
                SELECT * 
                FROM mst_harga_perusahaan 
                WHERE kode_brg<>'OBT00000' AND hcid=$hcid AND fgid=$fgid
                  AND periode_start < '".$periode_date."'
                  AND periode_id = $curr_periode_id
                  $addSql1
                ORDER BY periode_start DESC
                --LIMIT 1
              ) b ON(a.kode_brg=b.kode_brg AND b.kode_brg<>'OBT00000' AND b.hcid=".$hcid." AND fgid=$fgid $addSql2)
              LEFT JOIN signa c ON(c.scode=a.komposisi AND c.type=5)
           WHERE a.kode_brg<>'OBT00000' AND a.is_aktif='t'
              AND a.kel_brg IN('OBAT', 'OBAT KONSINYASI') 
              $addSql3
           ORDER BY a.kel_brg, a.nama_brg ";
           
    // $this->myprint_r($sql);
    
    if($rs->EOF) {
      $tpl->assign('row',"<tr><td colspan='5' align='center'>".$base->getLang('Data tidak ditemukan')."</td></tr>");
    } else {
      $p = new TeraNavbar($base);   
      $p->show_page_num = false;
      
      $maxRow = 15;
      $maxLink = 20;
      $rs = $rss = $p->Execute($sql,$maxRow,$maxLink);
  
      $l = "";
      $links = $p->getlinks("all", "on");
      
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
      
      if ($rs->EOF) 
          $tpl->assign('row',"<tr><td colspan='5'>".$base->getLang('Data tidak ditemukan')."</td></tr>"); 
      
      $no = ($this->get_var('row')*$maxRow)+1;
      $id = 0;
      while(!$rs->EOF) {
        
        $list_satuan = explode(":::",$rs->fields['list_satuan']);
        $cb_list_satuan = "<select name='kode_satuan[]' id='kode_satuan[{$rs->fields['kode_brg']}]'>";
        foreach($list_satuan as $k => $v ) {
          $cb_list_satuan .= "<option value='$v' >$v</option>";
        }
        $cb_list_satuan .= "</select>";

        $newdos = $is_ranap == 't' ? 0 : $rs->fields['dosis'];
        
        $tpl->assignDynamic('row',array(
          'VNO'         => $no++,
          'VID'         => $id++,
          'VKODE_ITEM'  => $rs->fields['kode_brg'],
          'VNAMA_ITEM'  => $rs->fields['nama_brg'],
          'VSATUAN'     => $cb_list_satuan,
          'VHARGA'      => $rs->fields['harga'],
          'VZAT_AKTIF'  => $rs->fields['zat_aktif'],
          'VZAT_AKTIF2' => $rs->fields['zat_aktif2'],
          //'VDOSIS'      => $rs->fields['dosis'],
          'VDOSIS'      => $newdos,
          'VIS_FORNAS'  => $rs->fields['is_fornas'],
          'VPERIODE_ID' => $rs->fields['periode_id'],
          'VLIST_SATUAN'=> $rs->fields['list_satuan'],
          'VKET_DOSIS'  => $rs->fields['keterangan_dosis'],
        ));
        $tpl->parseConcatDynamic('row');
        $rs->moveNext();
        
      }
    }
    
    $ARR_MYSID = explode("=",MYSID);
    
    $validasi_stok = $base->dbGetone("SELECT data from configs_rs where confname='validasi_stok_re'");

    $tpl->assign(array(
      'TITLE'     => $base->getLang("Cari Data Obat"),
      'THISROW'       => $thisRow,
      'KODE_GK'   => $kode_gk,
      'REGPID'    => $regpid,
      'vkey_item' => $key_item,
      'IS_RANAP'  => $is_ranap,
      'MYSID1'    => $ARR_MYSID[0],
      'MYSID2'    => $ARR_MYSID[1],
      'validasi_stok_re' => $validasi_stok
    ));
    
    $this->tpl = $tpl;
  } /*}}}*/

 function sub_resep_daily($base)/*{{{*/
 {
	// if($this->S['userdata']->pid == 1) $base->db->debug= true;
    # $tpl = $base->_get_tpl('ddose_list.html.editedadam');
    $format_signa = $base->dbGetone("SELECT data from configs_rs where confname='format_signa_manual'");

    $validasi_stok = $base->dbGetone("SELECT data from configs_rs where confname='validasi_stok_re'");

    if($format_signa =='t'){
      $tpl = $base->_get_tpl('ddose_list_nanual.html');
    }
    else{
      $tpl = $base->_get_tpl('ddose_list.html');
    }

    // $base->db->debug = true;
    $is_udd         = $this->get_var('is_udd');
    $pid        = $this->get_var('pid');
    $regpid     = $this->get_var('regpid');
    $ifirm_id     = $base->dbGetone("SELECT ifirm_id FROM regpatient WHERE regpid = ".$regpid);
    $id_resep   = $this->get_var('id_resep');
    $kode_gk    = $this->get_var('kode_gk');
    $nores      = $this->get_var('nores');
    $vtgl_beri  = $this->get_var('tgl_beri');
    $type_data  = $this->get_var('type_data',2); //ini hardcode ke 2 karena koding daily & resep elektronik dah dipisahin
    $from       = $this->get_var('from');
    $is_nurse   = $this->get_var('is_nurse','f');
    $is_doctor  = $base->dbGetone("SELECT is_doctor FROM person WHERE pid = ".$this->S['userdata']->pid);
    $id_doc = $is_doctor == 't' ? $this->S['userdata']->pid : $this->get_var('dr_id');
    $dr_id       = trim($this->get_var('dr_id', $id_doc));
    $tpl->defineDynamicBlock('row2');
    $tpl->assign('IS_UDD', $is_udd);

    if ($is_udd == 't') $appmode = ' :: Unit Dose Dispensing [UDD]';
    elseif ($type_data == '3') $appmode = ' :: Non UDD [Single Dose]';
    elseif ($type_data == '2') $appmode = ' :: Rawat Jalan';
    else $appmode = '';

		if ($is_nurse == 't') $appmode = 'Perawat' . $appmode;

    $tpl->Assign('APPMODE', $appmode);

    # cegah_salah
    if ( $from == 'newsoap' ) {
      $cek_salah = $base->dbGetOne("SELECT 'ada' FROM regpatient WHERE regpid = $regpid AND pid = $pid");
      if ( $cek_salah !== 'ada' ) {
        die("<script>alert('Terdapat kesalahan pada cache browser, halaman akan dimuat ulang.'); window.close(); window.opener.location.reload()</script>");
      }
    }

    # combo jam mulai
    $combo_jam_mulai = '<select name="jam_mulai" id="jam_mulai" style="float: left; text-align:center;">';
    $combo_jam_mulai .= '<option></option>';
    foreach (range(0,22,2) as $v) {
      $jam = str_pad($v,2,'0',STR_PAD_LEFT);
      $combo_jam_mulai .= '<option value="'.$v.'"> '.$jam.' </option>';
    }
    foreach (range(0,22,2) as $v) {
      $jam = str_pad($v,2,'0',STR_PAD_LEFT);
      $combo_jam_mulai .= '<option value="'.$v.'+"> '.$jam.'+ </option>';
    }
    $combo_jam_mulai .= '</select>';
    $tpl->Assign('COMBO_JAM_MULAI', $combo_jam_mulai);
    
    $tambahan_kasir = $this->get_var('tambahan_kasir');

    if($this->is_orderable($base,$regpid)==false && $tambahan_kasir != 'yes')
    {
      $tpl->assign('VMSG','<h1><center><br><br><font color=red>Input Resep Elektronik Ditolak Sistem. Note : Pasien Telah Tutup Kunjungan.</font><br><br></center></h1>');  
      $tpl->assign(array(
        'VDISPLAY' => 'style="display:none"',
        'HIDE'     => 'display: none;',
        'DISABLE1' => 'onload="return disable_form(document.all);"',
      // ini buat apa?
        //'DISP_ADMIN1' => $this->S['userdata']->pid==1 ? '' : 'none',
        //'DISP_ADMIN2' => $this->S['userdata']->pid==1 ? 'none' : '',
        'DISABLE'  => 'disabled'
      ));
    }
    else
    {
      $tpl->assign(array(
      'VMSG'     => '',
      'VDISPLAY' => '',
      'DISABLE1' => '',
      // ini buat apa?
      //'DISP_ADMIN1' => $this->S['userdata']->pid==1 ? '' : 'none',
      //'DISP_ADMIN2' => $this->S['userdata']->pid==1 ? 'none' : '',
      'DISABLE'  => ''
      ));
    }

    if ($id_resep != '')
    {
      $sql = "SELECT * FROM transaksi_daily WHERE kode_trans='".$id_resep."'";
      $rsresep = $base->dbquery($sql);
      if ($rsresep->EOF)
      {
        die('Resep Elektrinik tidak ditemukan.  <input type="button" onclick="window.close()" value="Close">');
      }

      $cek_eksekusi_farmasi = $base->dbGetOne("SELECT COUNT(kode_trans) FROM transaksi WHERE kode_trans_daily = $id_resep");
      if ( $cek_eksekusi_farmasi > 0 ) {
        $tpl->assign(array(
          'disable_input' => 'yes'
        ));
      } else {
        $tpl->assign(array(
          'disable_input' => 'no'
        ));
      }

    }
    
    if(empty($id_resep)){
      if(empty($nores)){
        $nores = $this->_create_daily_nores($base, date('d-m-Y'));    
      }
      if(empty($vtgl_beri)){
        $vtgl_beri= $this->get_var('tgl_beri',date('d-m-Y'));
      }
    }else{
      $nores    = $base->dbGetOne("SELECT no_resep FROM transaksi_daily WHERE kode_trans='".$id_resep."'");     
      $dr_id    = $base->dbGetOne("SELECT kode_dr FROM transaksi_daily WHERE kode_trans='".$id_resep."'");    
      $vtgl_beri = $base->dbGetOne("SELECT to_char(tgl_resep,'DD-MM-YYYY') FROM transaksi_daily WHERE kode_trans='".$id_resep."'");
    }
    
    //cbdokter--------------
    $sqldok = "SELECT nama,pid FROM list_dokter";
    $resdok = $base->dbquery($sqldok);
    $dok_id = trim($dr_id) != '' ? $dr_id : $base->dbGetOne("SELECT doctor_id  FROM regpatient WHERE regpid = '$regpid'");
    if($is_nurse == 't'){
      $readnya = 'style="pointer-events:none"';
    }else{
      $readnya = '';
    }
    $cbdok  =  $resdok->getMenu2('dr_id',$dok_id,false,false,0,' class="textbox" id="dr_id" '.$readnya.' ');
    
    $cb_signa = $base->dbQuery("(SELECT 'Lain-lain' AS sdesc, '' AS scode) UNION ALL (SELECT sdesc, scode FROM signa WHERE type=1)");
  
    $signa  = "<select id='signa[]' name='signa[]'>";
    while(!$cb_signa->EOF)
    {
      $signa .= "<option value='".$cb_signa->fields['scode']."'>".$cb_signa->fields['sdesc']."</option>";
      $cb_signa->movenext();
    }   
    $signa .= "</select>";
    
    $departemen = $base->dbGetOne("SELECT current_dept_nr from regpatient where regpid = '$regpid'");
    if ($departemen == 18) {
      $alergi = $base->dbGetOne("SELECT ket_alergi FROM patient_igd_nurse_pengkajian WHERE regpid='$regpid'");
    }elseif ($departemen == 4) {
      $alergi = '';
    }elseif ($departemen == 23) {
      $alergi = $base->dbGetOne("SELECT obt_alergi FROM general WHERE regpid ='$regpid'");
    }elseif ($departemen == 347) {
      $alergi = $base->dbGetOne("SELECT obt_alergi FROM general WHERE regpid ='$regpid'");
    }elseif ($departemen == 346) {
      $alergi = $base->dbGetOne("SELECT obt_alergi FROM general WHERE regpid ='$regpid'");
    }elseif ($departemen == 15) {
      $alergi = $base->dbGetOne("SELECT obt_alergi FROM general WHERE regpid ='$regpid'");
    }elseif ($departemen == 16) {
      $alergi = $base->dbGetOne("SELECT obt_alergi FROM general WHERE regpid ='$regpid'");
    }else{
      $alergi = $base->dbGetOne("SELECT obt_alergi FROM general WHERE regpid ='$regpid'");
    }
    
    $sql_cb = "SELECT * FROM(
                  SELECT '- tipe racikan -','null'
                  UNION ALL
                  (SELECT tipe_racikan, tipe_racikan||':'||satuan FROM mst_tipe_racikan WHERE is_active='t' ORDER BY mtrid)
                ) xx";
    $rs_cb = $base->dbquery($sql_cb);     
    $cmbtiperacikan = $rs_cb->getmenu2('tipe_racikan','',false,false,0,'class="textbox" id="tipe_racikan" style="width:120px;"');

    $vpasien = $base->dbGetOne("SELECT (name_real||' '||coalesce(name_marga,'')) || '  [ ' ||EXTRACT(year from AGE(NOW(), date_birth)) || 'Tahun ]' AS nama  FROM person WHERE pid='$pid'");
		if(strlen($vpasien) > 32) {
        $vpasien = substr($vpasien, 0,32)."...";
      }
		$vpenjamin = $base->dbGetOne("SELECT COALESCE(b.ifirm_name,'UMUM') FROM regpatient a LEFT JOIN insurance_firm b ON (a.ifirm_id = b.ifirm_id) WHERE a.regpid = ".$regpid);	
		
		$rst = $base->dbQuery("SELECT b.ifirm_name FROM regpatient_insurance a JOIN insurance_firm b ON (a.ifirm_id = b.ifirm_id) WHERE a.regpid = ".$regpid);
		$first = 1;
		$vpenjamin_tambahan = '';
		while(!$rst->EOF){
			if($first==1){
				$vpenjamin_tambahan .= '- '.$rst->fields['ifirm_name'];
				$first = 2;
			}else{
				$vpenjamin_tambahan .= '<br>- '.$rst->fields['ifirm_name'];
			}
			$rst->moveNext();
		}

    # satuan obat dari configs_rs
    $satuans = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'satuan_obat_resep_elektronik'");
    /*[TID: 55490 - 13/08/2020]> JPR:  BISA DISABLE / ENABLE UNTUK DITAMPILKAN */
     $is_show_satuan_obat = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'show_satuan_obat_m_pasien'");
    /*[TID: 55490 - 13/08/2020]< JPR:  BISA DISABLE / ENABLE UNTUK DITAMPILKAN */

    $o_satuan = '';

    if ( $satuans && $is_show_satuan_obat == "t" )
    {
      foreach (explode(',', $satuans) as $satuan) {
        $o_satuan .= '<option value="'.$satuan.'" class="satuan_config"> '.strtoupper($satuan).' **</option>';
      }
    }

    //satuan racikan
    $sql_r = "SELECT DISTINCT kode_satuan FROM barang_satuan where kode_brg = 'OBT00000' AND isikecil=1";
    $rs_r = $base->dbquery($sql_r);
    $rac_sat = '';
    while (!$rs_r->EOF)
    {
      $rac_sat .= "<option value='{$rs_r->fields['kode_satuan']}'>{$rs_r->fields['kode_satuan']}</option>";
      $rs_r->moveNext();
    }
    $tpl->Assign('RACIKAN_SATUAN', $rac_sat);


    $ifirm = $base->dbGetOne("SELECT ifirm_id FROM regpatient WHERE regpid = $regpid");

    $jns_resep = $this->get_var('jns_resep');
    $rs_jns_resep = $base->dbQuery("SELECT judul, mjrid FROM mst_jenis_resep WHERE is_deleted IS NOT TRUE ORDER BY mjrid");
    $cb_jns_resep = $rs_jns_resep->GetMenu2('jns_resep', $jns_resep, true, false, 0, 'class="textbox" id="jns_resep"');

		$vpasienttv = $base->dbQuery("SELECT b.weight,b.height
          FROM person a
          LEFT JOIN patient_vital_signs b ON b.pid = a.pid
          WHERE a.pid = '$pid'
          ORDER BY b.entry_time DESC
          LIMIT 1");

    $tpl->assign(array(
			'VPENJAMIN'			=> $vpenjamin,
			'VPENJAMIN_TAMBAHAN'=> $vpenjamin_tambahan,
      'O_SATUAN'      => $o_satuan,
			'VPASIENWEIGHT' => $vpasienttv->fields['weight'],
			'VPASIENHEIGHT' => $vpasienttv->fields['height'],
      'VPASIEN'       => $vpasien,
      'VREGPIDNEW'    => $base->dbGetOne("SELECT no_reg FROM regpatient WHERE regpid='$regpid'"),
      'VALERGI'       => '', # kosongkeun heula, nanti ambil dari patient_alergi
      'VNORES'        => $nores,
      'VDOK'          => $cbdok,
      'VTGL_BERI'     => $vtgl_beri,
      'ID_RESEP'      => $id_resep,
      'REGPID'        => $regpid,
      'PID'           => $pid,
      'KODE_GK'       => $kode_gk,
      'FROM'          => 'resep',
      'SID'           => MYSID,
      'VTYPE_DATA'    => $type_data,
      'VRESEP_MANUAL' => "",
      'CMBTIPERACIKAN'=> $cmbtiperacikan,
      'VCB_SIGNA'     => $signa,
      'VFROM'         => $from,
      'VIS_NURSE'     => $is_nurse,
      'IFIRM'         => $ifirm,
      'CB_JNS_RESEP'  => $cb_jns_resep,
      'DIS_HOME_MED'  => ($type_data == 3 && $is_nurse != 't') ? '' : 'none',
      'HID_HOME_MED'  => ($type_data == 3 && $is_nurse != 't') ? 'none' : '',


      'PASIEN'             => $base->getlang('Nama Pasien'),
      'NOREG'              => $base->getlang('No Registrasi'),
      'DOK'                => $base->getLang('Dokter'),
      'NORES'              => $base->getLang('No Kode Resep'),
      'RUANG'              => $base->getLang('Ruangan Pemakaian Obat dan Alkes'),
      'TGL_BERI'           => $base->getLang('Tgl Pemberian'),
      'List_Resep_Daily'   => $base->getLang('List resep daily'),
      'No'                 => $base->getLang('No'),
      'Kode_Item'          => $base->getLang('Kode Obat'),
      'Nama_Item'          => $base->getLang('Nama Obat'),
      'Stok_Apotek'        => $base->getLang('Stok Apotek'),
      'tgl_pemberian_obat' => $base->getLang('Tanggal Beri'),      
      'Pemakaian_Obat'     => $base->getLang('Jumlah Obat'), 
      'Qty'                => $base->getLang('QTY'),
      'Satuan'             => $base->getLang('SAT'),
      'Jumlah_Hari'        => $base->getLang('Jumlah Hari'),     
      'Total_Jumlah'       => $base->getLang('Total Jml Obat'),
      'Dosis'              => $base->getLang('Dosis'),
      'Signa'              => $base->getLang('Signa'),
      'Jumlah_Diberi'      => $base->getLang('Jml Obat Diberi'),
      'Status'             => $base->getLang('Status'),
      'Fungsi'             => $base->getLang('&nbsp;&nbsp;Fungsi&nbsp;&nbsp;'),
      'validasi_stok_re'   => $validasi_stok
    ));
    
    // PAKET
    $tpl->defineDynamicBlock(array('dyn_paket_resep'));     
    $sql_paket = "SELECT b.paket_nama, a.ppid
                  FROM paket_pasien a
                        JOIN paket_rawat b ON a.prid = b.prid
                  WHERE a.regpid = ".$regpid."
                  ORDER BY a.ppid";
    $rs_paket = $base->dbquery($sql_paket);

    if($rs_paket->EOF)
    {
      $tpl->assign(array(
        'DISPPAKET'           => 'display:none;',
        'dyn_paket_resep' => '',
      ));
    }

    while(!$rs_paket->EOF) 
    {
      $tpl->assignDynamic('dyn_paket_resep', array(
        'REGPID'        => $regpid,
        'VNAMAPAKET' => $rs_paket->fields['paket_nama'],
        'PPID'       => $rs_paket->fields['ppid'],
        'BPHID'      => 16,
        'SID'        => MYSID,
      ));
      $tpl->parseConcatDynamic('dyn_paket_resep');   

      $rs_paket->moveNext();
    }
    // END - PAKET

    # list tabel
    $tpl1 =& $tpl->defineDynamicBlock('row');
    $tpl2 =& $tpl1->defineDynamicBlock('row_racikan');

    if( empty($id_resep) )
    {
      $tpl->assign('row','');
    }
    else
    {
      $sqld = "SELECT td.kode_trans, td.tgl_resep, td.no_resep, td.kode_dr, td.nama_user,td.kode_gk
                  , f.kode_brg, f.banyak, f.nama_barang, f.kode_satuan, f.duration, f.status, f.signa, f.dosis
                  , f.kode_trans_d, f.harga_satuan 
                  --, f.iter, f.signa_plus_txt
                  , brg.komposisi AS zat_aktif, sg.sdesc AS zat_aktif2, sg.scode, td.resep_manual, brg.route
                  ,(CASE WHEN brg.is_askes = 't' OR brg.kode_lokasi = '12001' THEN 't' ELSE 'f' END) AS is_fornas
                  , f.duration, f.waktu_minum, f.peringatan, f.satuan_dosis, f.waktu_minum_tambahan
                  ,f.jumlah_udd,f.banyak_udd, f.dosis_udd, f.jam_mulai, (COALESCE(f.tanggal_mulai,DATE(td.tgl_resep))=DATE(td.tgl_resep)) AS is_sama_tanggal
                  ,f.is_tipe_udd, f.ppid, td.jml_iter, td.is_cito
               FROM transaksi_daily td 
                  LEFT JOIN transaksi_daily_d f ON (td.kode_trans = f.kode_trans)
                  LEFT JOIN mst_barang brg ON (f.kode_brg = brg.kode_brg)
                  LEFT JOIN (SELECT t.kode_trans_daily, tr.kode_trans_d_daily, tr.kode_brg, tr.periode_id, sum(tr.banyak) as diberi 
                             FROM transaksi t INNER JOIN transaksi_d tr ON (t.kode_trans=tr.kode_trans AND t.noreg=$regpid)
                             GROUP BY t.kode_trans_daily, tr.kode_trans_d_daily, tr.kode_brg, tr.periode_id
                  ) z ON (z.kode_trans_daily=td.kode_trans AND z.kode_trans_d_daily=f.kode_trans_d_awal AND z.kode_brg=f.kode_brg)                  
                  LEFT JOIN signa sg ON ( f.signa=sg.scode AND sg.type=1)
               WHERE td.noreg=$regpid
                  AND td.kode_trans = '$id_resep'
               ORDER BY f.kode_trans_d ASC  
               ";
      
      $rs = $base->dbquery($sqld);
      $kode_gk      = $rs->fields['kode_gk'];
      $resep_manual = $rs->fields['resep_manual'];
      $is_cito      = $rs->fields['is_cito'];
      
      $parent_row = 0;
      while (!$rs->EOF)
      {
        $myrnd = mt_rand();
        $ceksubstr = substr($rs->fields['banyak'],-3);
        $signafree =$rs->fields['signa'];
        if($ceksubstr=='.00') $jumlah = @intval($rs->fields['banyak']); else $jumlah = $rs->fields['banyak'];

        if (($is_udd == 't') && ($rs->fields['is_tipe_udd'] != 'f'))
        {
          $ceksubstr = substr($rs->fields['banyak_udd'],-3);
          if($ceksubstr=='.00') $jumlah = @intval($rs->fields['banyak_udd']); else $jumlah = $rs->fields['banyak_udd'];
        }

        $mystatus = $rs->fields['status'];
        if ($mystatus == '2')
        {
          $mystatus = 'STOP';
        }
        else
        {
          $mystatus = '';
        }

        $jm = $rs->fields['jam_mulai'] == '' ? -1:$rs->fields['jam_mulai'];
        $jm = intval($jm);
        $jam_mulai = $rs->fields['jam_mulai'];
        //if ($this->S['userdata']->pid==1) echo "INI:".$rs->fields['is_sama_tanggal']);
        if ($rs->fields['is_sama_tanggal'] == 'f') 
        {
          $jam_mulai .= '+';
        }
      
        ///**
        $mysatuan_dosis = $rs->fields['satuan_dosis'];
        if($rs->fields['kode_brg'] == 'OBT00000')
        {  
          $tmp_nama = explode(' ', $rs->fields['nama_barang']);
          $satuand = $base->dbGetOne("SELECT satuan FROM mst_tipe_racikan WHERE tipe_racikan='{$tmp_nama[0]}'");
          $mysatuan_dosis = $satuand;
        }
        //**/


        $tpl->assignDynamic('row',array(
          'ROWID' => $parent_row . '_' . $myrnd,
          'kode_brg'      => $rs->fields['kode_brg'],
          'nama_brg'      => $rs->fields['nama_barang'],
          'kode_satuan'   => $rs->fields['kode_satuan'],
          'jumlah'        => $jumlah,
          'hari'          => @intval($rs->fields['duration']),
          'diberi'        => @intval($rs->fields['diberi']), //$vdiberi,
          'status'        => $mystatus, //($rs->fields['status']=='-')? '' : $rs->fields['status'],
          'signa'         => $rs->fields['signa'],
          'dosis'         => $rs->fields['dosis'],
          'SIGNAFREE'     => $rs->fields['signa'],
          'SIGNA_ADD'     => $rs->fields['signa_plus_txt'],
          'VKODE_BENBRG'  => $rs->fields['kode_benbrg'],
          'VZAT_AKTIF'    => $rs->fields['zat_aktif'],
          'VZAT_AKTIF2'   => $rs->fields['zat_aktif2'],
          'VHARGA'        => $rs->fields['harga_satuan'],
          'VIS_FORNAS'    => $rs->fields['is_fornas'],
          'VITER'         => $rs->fields['jml_iter'],
          'VROUTE'        => $rs->fields['route'],
          'VDURATION'             => $rs->fields['duration'],
          'VWAKTU_MINUM'          => $rs->fields['waktu_minum'],
          'VPERINGATAN'           => $rs->fields['peringatan'],
          'VSATUAN_DOSIS'         => $mysatuan_dosis ,//$rs->fields['satuan_dosis'],
          'SEL_SATUAN_DOSIS'      => $rs->fields['satuan_dosis'],
          'VWAKTU_MINUM_TAMBAHAN' => $rs->fields['waktu_minum_tambahan'],
          'JAM_MULAI'              => $jam_mulai,
          'is_tipe_udd' => ($rs->fields['is_tipe_udd'] != 'f') ? 'checked' : '',
          'VPPID'       => $rs->fields['ppid'],
        ));
        
        //B:detail racikan
        if($rs->fields['kode_brg'] == 'OBT00000')
        {
          $sql_puyer = "SELECT a.*, c.kode_satuan AS kode_satuan_default, c.satuan_dosis, c.dosis
                          , c.komposisi AS zat_aktif, d.sdesc AS zat_aktif2
                          , CASE WHEN c.satuan_dosis ISNULL OR c.satuan_dosis='' THEN c.kode_satuan ELSE c.kode_satuan || ':::' ||  c.satuan_dosis END AS list_satuan
                        FROM transaksi_daily_puyer_d a
                          JOIN transaksi_daily_d b ON (b.kode_trans_d=a.kode_trans_d)
                          JOIN mst_barang c ON(a.kode_brg=c.kode_brg)
                          LEFT JOIN signa d ON(d.scode=c.komposisi AND d.type=5)
                        WHERE b.kode_trans_d=".$rs->fields['kode_trans_d'];
          
          $rs_puyer = $base->dbQuery($sql_puyer);
          
          if( $rs_puyer->numRows() > 0 )
          {
            $child_row = 1;
            while(!$rs_puyer->EOF) {
              $ceksubstr_r = substr($rs_puyer->fields['banyak'],-3);
              $jumlah = ($ceksubstr_r=='.00') ? @intval($rs_puyer->fields['banyak']) : $rs_puyer->fields['banyak'];
              
              $add_detail_racikan = "add_detail_racikan('{$parent_row}_{$myrnd}','{$rs_puyer->fields['kode_brg']}','{$rs_puyer->fields['nama_barang']}','{$rs_puyer->fields['kode_satuan']}','{$rs_puyer->fields['harga_satuan']}','{$rs_puyer->fields['zat_aktif']}','{$rs_puyer->fields['zat_aktif2']}', '{$rs_puyer->fields['dosis']}','{VIS_FORNAS}','{$rs_puyer->fields['list_satuan']}','{$jumlah}');";
              
              $tpl1->assignDynamic('row_racikan', array(
                'vadd_detail_racikan' => $add_detail_racikan,
              ));

              $tpl1->parseConcatDynamic('row_racikan');
              $rs_puyer->moveNext();
              $child_row++;
            }
          }

          $parent_row += $child_row;

        } else {
          $parent_row++;
          $tpl1->assignDynamic('row_racikan', array(
            'vadd_detail_racikan' => '',
          ));
          $tpl1->parseConcatDynamic('row_racikan');
        }
        
        $tpl->parseConcatDynamic('row');        
        $tpl2->emptyParsedPage();
        //E:detail racikan
        
        $rs->moveNext();
      }
    }
        
    //footer list
    //cbapotek--------------
    if(!empty($id_resep))
    {
      $kode_gk = intval($kode_gk);
      $sqlapt = "SELECT otoritas_d,kode_otoritas_d FROM mst_otoritas_d 
                 WHERE is_apotek = '1' and kode_otoritas_d = $kode_gk AND is_show is true ORDER BY otoritas_d asc";
      $resapt = $base->dbquery($sqlapt);
    }
    else
    {
      /*if($type_data=='2')
        $addGudang = " AND kode_otoritas_d IN (128,225,227)";
      else
        $addGudang = " AND kode_otoritas_d IN (128,225,227)";*/
			 $dept_id = $base->dbGetOne("SELECT current_dept_nr FROM regpatient WHERE regpid=".$regpid);
      if($type_data=='2'){
				$list_gudang = $base->dbgetone("SELECT setup_value FROM global_setup WHERE setup_name = 'gudang_op'");
				$list_gudang = str_replace('111','0',$list_gudang);
				if($dept_id!=18){
					$list_gudang = str_replace('111','0',$list_gudang);
				}
				//$list_gudang = str_replace('77','0',$list_gudang);

				if (($from == 'newsoap' || $from == 'medication') && $dept_id != 18) { // TODO KHUSUS RAJAL DARI SOAP DAN MEDICATION CUMAN FARMASI RAJAL
					$list_gudang = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'kode_gk_default_op'");
				}
      }else{
				$list_gudang = $base->dbgetone("SELECT setup_value FROM global_setup WHERE setup_name = 'gudang_ip'");
      } 

			$ifirm_bpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='ifirm_bpjs'");

			if($list_gudang=='') $list_gudang = 0;
			$list_gudang = str_replace(";",",",$list_gudang);

			$dept_swicc = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='dept_swicc'");

                        $allowed_did_swicc = array_map('intval', array_map('trim', explode(',', $dept_swicc)));

                        // Langkah 3: cek keberadaan
                        if (in_array((int)$dept_id, $allowed_did_swicc, true)) {
				if($ifirm == $ifirm_bpjs){
					$list_gudang = 215;
				}else{
					$list_gudang = 214;	
				}
			}



			$addGudang = " AND kode_otoritas_d IN (".$list_gudang.")";

      
    /*  $sqlapt = "SELECT otoritas_d,kode_otoritas_d FROM mst_otoritas_d 
                 WHERE is_apotek = '1' {$addGudang} AND is_show is true ORDER BY kode_otoritas_d asc";

			if (empty($kode_gk)) {
				$dept_id = $base->dbGetOne("SELECT current_dept_nr FROM regpatient WHERE regpid=".$regpid); 
				if($dept_id == 8)
					$kode_gk = 79;

				$firm = $base->dbGetOne("SELECT ifirm_id FROM regpatient WHERE regpid = $regpid");

				if (in_array($from, array('operasi', 'ESWL', 'Endoscopy', 'ED'))) {
					$kode_gk = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'kode_gk_default_ok'");
				} elseif ($from == 'CL') {
					$kode_gk = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'kode_gk_default_cl'");
				} elseif ($type_data=='2'){
					if($dept_id == 18){
						$kode_gk = $base->dbgetone("SELECT setup_value FROM global_setup WHERE setup_name = 'gudang_igd'");
					}else{	
						$firm_bpjs = explode(',', $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs_new'"));
						if ( in_array($firm, $firm_bpjs) )
							$kode_gk = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'kode_gk_bpjs'");
						else
							$kode_gk = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'kode_gk_default_op'");
					}
				} else {
					$kode_gk = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'kode_gk_default_ip'");
				}
			}
    }
    
    $resapt = $base->dbquery($sqlapt);
    $dis=' refreshItem();';*/
	 $sqlapt = "SELECT otoritas_d,kode_otoritas_d FROM mst_otoritas_d 
                 WHERE is_apotek = '1' {$addGudang} AND is_show is true ORDER BY kode_otoritas_d asc";
                        if (empty($kode_gk)) {
                                $dept_id = $base->dbGetOne("SELECT current_dept_nr FROM regpatient WHERE regpid=".$regpid);
                                if($dept_id == 8)
                                        $kode_gk = 79;

                                $firm_bpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs'");
                                $firm_inhealth = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_inhealth'");
                                $gk_bpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'kode_gk_bpjs'");
                                $gk_inhealth = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'kode_gk_inhealth'");
                                $firm = $base->dbGetOne("SELECT ifirm_id FROM regpatient WHERE regpid = $regpid");

                                if ( $firm == $firm_bpjs )
                                        $kode_gk = $gk_bpjs;
                                else if ( $firm == $firm_inhealth )
                                        $kode_gk = $gk_inhealth;

                                if (in_array($from, array('operasi', 'ESWL', 'Endoscopy', 'ED')))
                                        $kode_gk = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'kode_gk_default_ok'");
                                elseif ($from == 'CL')
                                        $kode_gk = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'kode_gk_default_cl'");
                                elseif ($type_data=='2'){
                                        if($dept_id == 18){
                                                $kode_gk = $base->dbgetone("SELECT setup_value FROM global_setup WHERE setup_name = 'gudang_igd'");
                                        }else{	
						if ( in_array($ifirm_id, explode(',', $firm_bpjs)) )
                					$kode_gk = $gk_bpjs;
                                                else
                                                $kode_gk = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'kode_gk_default_op'");
                                        }
                                }else
                                        $kode_gk = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'kode_gk_default_ip'");
                        }
    }

    $resapt = $base->dbquery($sqlapt);
    $dis=' refreshItem();';


    $cbruang = $resapt->getMenu2('kode_gk',$kode_gk,false,false,0,'class="textbox" id="kode_gk" onchange="'.$dis.'"');
    
    $tpl->assign(array(
      'simpan_data'   => $base->getLang('Simpan'),
      'Tutup'         => $base->getLang('Tutup'),
      'VRUANG'        => $cbruang,
      'VRESEP_MANUAL' => $resep_manual,
      'chk_cito'      => $is_cito == 't' ? 'checked=""' : '',
    ));
    //  <(^_^<) end header (>^_^)>
        
    $this->tpl   = $tpl;
  } /*}}}*/
  
 function sub_resep_daily_20210211($base)/*{{{*/
  {
    # $tpl = $base->_get_tpl('ddose_list.html.editedadam');
    $format_signa = $base->dbGetone("SELECT data from configs_rs where confname='format_signa_manual'");
    if($format_signa =='t'){
      $tpl = $base->_get_tpl('ddose_list_nanual_20210211.html');
    }
    else{
      $tpl = $base->_get_tpl('ddose_list_20210211.html');
    }
    // $base->db->debug = true;
    $is_udd         = $this->get_var('is_udd');
    $pid        = $this->get_var('pid');
    $regpid     = $this->get_var('regpid');
    $ifirm_id     = $base->dbGetone("SELECT ifirm_id FROM regpatient WHERE regpid = ".$regpid);
    $id_resep   = $this->get_var('id_resep');
    $kode_gk    = $this->get_var('kode_gk');
    $nores      = $this->get_var('nores');
    $vtgl_beri  = $this->get_var('tgl_beri');
    $type_data  = $this->get_var('type_data',2); //ini hardcode ke 2 karena koding daily & resep elektronik dah dipisahin
    $from       = $this->get_var('from');
    $is_doctor  = $base->dbGetone("SELECT is_doctor FROM person WHERE pid = ".$this->S['userdata']->pid);
    $id_doc = $is_doctor == 't' ? $this->S['userdata']->pid : $this->get_var('dr_id');
    $dr_id       = trim($this->get_var('dr_id', $id_doc));
    $tpl->defineDynamicBlock('row2');
    $tpl->assign('IS_UDD', $is_udd);

    if ($is_udd == 't') $appmode = ' :: Unit Dose Dispensing [UDD]';
    elseif ($type_data == '3') $appmode = ' :: Non UDD [Single Dose]';
    elseif ($type_data == '2') $appmode = ' :: Rawat Jalan';
    else $appmode = '';

    $tpl->Assign('APPMODE', $appmode);

    # cegah_salah
    if ( $from == 'newsoap' ) {
      $cek_salah = $base->dbGetOne("SELECT 'ada' FROM regpatient WHERE regpid = $regpid AND pid = $pid");
      if ( $cek_salah !== 'ada' ) {
        die("<script>alert('Terdapat kesalahan pada cache browser, halaman akan dimuat ulang.'); window.close(); window.opener.location.reload()</script>");
      }
    }

    # combo jam mulai
    $combo_jam_mulai = '<select name="jam_mulai" id="jam_mulai" style="float: left; text-align:center;">';
    $combo_jam_mulai .= '<option></option>';
    foreach (range(0,22,2) as $v) {
      $jam = str_pad($v,2,'0',STR_PAD_LEFT);
      $combo_jam_mulai .= '<option value="'.$v.'"> '.$jam.' </option>';
    }
    foreach (range(0,22,2) as $v) {
      $jam = str_pad($v,2,'0',STR_PAD_LEFT);
      $combo_jam_mulai .= '<option value="'.$v.'+"> '.$jam.'+ </option>';
    }
    $combo_jam_mulai .= '</select>';
    $tpl->Assign('COMBO_JAM_MULAI', $combo_jam_mulai);

     //FOR HISTORY RESEP
                $tpl->defineDynamicBlock('row_resep');
                $tpl->defineDynamicBlock('row_kunjungan');
                $sql_resep  = "SELECT a.no_reg,a.reg_date,b.name_formal,c.name_real as nama_dokter,a.referrer_notes as diagnosa_awal,
                                       e.kode_brg,round(e.banyak) as banyak,e.kode_satuan,e.signa,e.nama_barang,e.bphid,
                                       (CASE WHEN f.is_aktif ='t' THEN '' ELSE ' ( Non Aktif )' END) as status,f.is_aktif,
                                       --aa.kode ||' '|| aa.nama as diagnosaakhir,
                                       d.kode_trans, d.no_resep,
                                       to_char(a.reg_date,'YYYY-MM-dd') as regdate, a.is_discharged,a.regpid,d.resep_manual
                                FROM
                                  regpatient a
                                LEFT JOIN department b ON(a.current_dept_nr=b.did)
                                --LEFT JOIN person c ON (a.doctor_id=c.pid)
                                INNER JOIN transaksi_daily d ON (a.regpid=d.noreg)
        LEFT JOIN person c ON (d.kode_dr=c.pid)
                                INNER JOIN transaksi_daily_d e ON (d.kode_trans=e.kode_trans)
                                INNER JOIN mst_barang f ON (e.kode_brg = f.kode_brg)
                                --LEFT JOIN patient_icd bb ON (a.regpid=bb.regpid)
                                --LEFT JOIN icd10 aa ON (aa.icdid=bb.icdid)
                                                                -- start hendri 09-05-2018
                                WHERE a.pid=".$pid." AND a.no_reg IN (
                                                                        SELECT aa.no_reg
                                                                        FROM regpatient aa
                  INNER JOIN transaksi_daily dd ON (aa.regpid=dd.noreg)
                                                                        LEFT JOIN department bb ON aa.current_dept_nr=bb.did
                                                                        WHERE bb.is_dept_list='2' AND aa.pid=".$pid." ORDER BY no_reg DESC LIMIT 5
                                                                )
                                                                -- end hendri 09-05-2018
                                ORDER BY a.regpid DESC,e.kode_trans_d DESC -- LIMIT 25";
                        
                                 // var_dump($sql_resep);

                $rsresep    = $base->dbQuery($sql_resep);
//    $color = array('dfe8f6', 'feeef4', '2860cb', 'e0adcc', '3399ff', '04ae68', 'e46b1b', 'e05dd5');
    $color = array('dfe8f6', 'feeef4');
                                if($rsresep->EOF){
                  $tpl->assign('row_resep','<tr><td colspan="8">'.$base->getLang('Data tidak ditemukan ').'</td></tr>');
                }
        // print_r("<pre>$sql_resep</pre>");
        $no_reg = $base->dbQuery("SELECT no_reg from regpatient where pid=$pid ORDER BY no_reg");
                //echo $no_reg.'<br>';
  $no_history = 0;
        while(!$rsresep->EOF)
        {

                    if($rsresep->fields['kode_trans']=='' || $rsresep->fields['is_aktif']!='t'){
                        $vd     = 'none';
                        $disb_check = 'disabled';
                        $edit_resep = '';
                        $no_resep = '';
                    }else{
                        $vd     = '';
                        $disb_check = '';
                        //$status_proses = $rsresep->fields['status_proses'];
                        $reg_date = strtotime($rsresep->fields['regdate']);
       $today = strtotime(date('Y-m-d'));

                        if ($kodetrx != $rsresep->fields['kode_trans']  ) {
                            $no_resep = $rsresep->fields['no_resep'];
                            $racikan = $rsresep->fields['resep_manual'];
                            /*if ($status_proses=='1') {
                                $edit_resep = '<i style="color:red;">Sedang diproses</i>';
                            } else if ($status_proses=='2') {
                                $edit_resep = '<i style="color:red;"><b>Sudah diproses</b></i>';
                            } else {
                                $edit_resep = '<input type="button" name="btn_edit_resep" id="btn_edit_resep" value="Edit Resep" onClick="pilihresepini(\''.$rsresep->fields['kode_brg'].'\','.$rsresep->fields['kode_trans'].')" />';
                            }*/

                                                        $edit_resep = '<input type="button" name="btn_edit_resep" id="btn_edit_resep" value="Edit Resep" onClick="pilihresepini(\''.$rsresep->fields['kode_brg'].'\','.$rsresep->fields['kode_trans'].')" />';

                            $edit_resep = ($reg_date < $today or $rsresep->fields['is_discharged']=='t') ? '' : $edit_resep;
                            $edit_resep = ($odid =='') ? '' : $edit_resep;
                            // MS.
                            if($rsresep->fields['kode_trans_farmasi'] != NULL || $rsresep->fields['kode_trans_farmasi'] != ''){
                                $ver_resep = '<input type="button" name="btn_edit_resep" id="btn_edit_resep" value="Resep" onClick="NewWindow(\'index.php?mod=patient_outpatient_resep_noheader&cmd=verifikasi_resep&kode_trans='.$rsresep->fields['kode_trans'].'&kode_trans_daily='.$rsresep->fields['kode_trans_daily'].'&pid='.$pid.'\');" />';
                            }
                        } else {
                            $edit_resep = '';
                            $no_resep = '';
                            // MS.
                            $ver_resep = '';
                            $racikan = '';

                        }
                    }
     if($noregg==$no_reg){
                //echo $noregg.'<br>';
                //echo "alsi";
                      $tpl->assignDynamic('row_resep',array(
                                    'VNOREG'          => '',
                                    'VMASUK'          => '',
                                    'VLAY'            => '',
                                    'VNDOK'           => '',
                                    'VDAKHIR'         => '',
                                    'VOBAT'           => $rsresep->fields['nama_barang'].$rsresep->fields['status'],
                                    'VJML'            => $rsresep->fields['banyak'],
                                    'VSAT'            => $rsresep->fields['kode_satuan'],
                                    'VISGN'           => $rsresep->fields['signa'],
                                    'KODETRANS'       => $rsresep->fields['kode_trans'],
                                    'KODEBRG'         => $rsresep->fields['kode_brg'],
                                    'DISPP'           => $vd,
                                    'EDIT_RESEP'           => $edit_resep,
                                    'VNORESEP'           => $no_resep,
                                    // edited MS
                                    // 'VOBAT'           => empty($rsresep->fields['nama_barang_farmasi']) ? $rsresep->fields['nama_barang'] : $rsresep->fields['nama_barang_farmasi'],
                                    // 'VJML'            => empty($rsresep->fields['banyak_farmasi']) ? $rsresep->fields['banyak'] : $rsresep->fields['banyak_farmasi'],
                                    // 'VSAT'            => empty($rsresep->fields['kode_satuan_farmasi']) ? $rsresep->fields['kode_satuan'] : $rsresep->fields['kode_satuan_farmasi'],
                                    // 'VISGN'           => empty($rsresep->fields['signafarmasi']) ? $rsresep->fields['signa'] : $rsresep->fields['signa'],
                                    //verivikasi resep
                                    'VVERRESEP'         => $ver_resep,
                                    'VRACIKAN'         => nl2br($racikan),
                                    'VRACIKAN2'         => $racikan,
            'SBC'       => $color[rand(0, 7)],

                      ));
                // }

            }else{
      //echo "isal";

                      /* ditambah disini cari diagnosa akhirnya, Karena bisa lebih dari satu*/
                          // $rsicd=$base->db->query("select aa.kode ||' '|| aa.nama as diagnosaakhir
                          //                           from patient_icd bb
                          //                           INNER JOIN icd10 aa ON (aa.icdid=bb.icdid)
                          //                           where bb.regpid=".$rsresep->fields['regpid']);
                          //             $diagnosaakhir='';
                          //             while (!$rsicd->EOF)
                          //                {
                          //                  $diagnosaakhir .= $rsicd->fields['diagnosaakhir'].'<br>';
                          //                  $rsicd->movenext();
                          //                }
//      if($this->S['userdata']->pid==1){
      $color = array('dfe8f6', 'feeef4');
      $noreg_cek = $rsresep->fields['no_reg'];
      if($rsresep->fields['no_resep']!=$no_resep_new){
        $no_history = ++$no_history;
        if($no_history % 2){
           $bg_coy = '#dfe8f6';
        }
        else{
          $bg_coy = '#feeef4';
        }
      }

//      }

                         $tpl->assignDynamic('row_resep',array(
                                    'VNOREG'          => $rsresep->fields['no_reg'],
                                    'VMASUK'          => $rsresep->fields['reg_date'],
                                    'VLAY'            => $rsresep->fields['name_formal'],
                                    'VNDOK'           => $rsresep->fields['nama_dokter'],
                                    'VDAKHIR'         => $diagnosaakhir,//$rsresep->fields['diagnosaakhir'],
                                    'VOBAT'           => $rsresep->fields['nama_barang'].$rsresep->fields['status'],
                                    'VJML'            => $rsresep->fields['banyak'],
                                    'VSAT'            => $rsresep->fields['kode_satuan'],
                                    'VISGN'           => $rsresep->fields['signa'],
                                    'KODETRANS'       => $rsresep->fields['kode_trans'],
                                    'KODEBRG'         => $rsresep->fields['kode_brg'],
        //                            'DISPP'           => $vd,
          'DISPP'           => $no_resep !='' ? '' : 'none',
                                    'DISB_CHECK'    => $disb_check,
                                    'EDIT_RESEP'           => $edit_resep,
                                    'VNORESEP'           => $no_resep,
                                    // 'VOBAT'           => empty($rsresep->fields['nama_barang_farmasi']) ? $rsresep->fields['nama_barang'] : $rsresep->fields['nama_barang_farmasi'],
                                    // 'VJML'            => empty($rsresep->fields['banyak_farmasi']) ? $rsresep->fields['banyak'] : $rsresep->fields['banyak_farmasi'],
                                    // 'VSAT'            => empty($rsresep->fields['kode_satuan_farmasi']) ? $rsresep->fields['kode_satuan'] : $rsresep->fields['kode_satuan_farmasi'],
                                    // 'VISGN'           => empty($rsresep->fields['signafarmasi']) ? $rsresep->fields['signa'] : $rsresep->fields['signa'],
                                    'VVERRESEP'         => $ver_resep,
                                    'VRACIKAN'         => nl2br($racikan),
                                    'VRACIKAN2'         => $racikan,
            'SBC'       => $bg_coy,
                      ));


            }
  
    
                    $noregg     = $rsresep->fields['no_reg'];
                    $kodetrx     = $rsresep->fields['kode_trans'];
        $no_resep_new     = $rsresep->fields['no_resep'];
                    //edited MS
                    // $kodebrg = $rsresep->fields['kode_brg_farmasi'];
                                $tpl->parseConcatDynamic('row_resep');

                                $rsresep->moveNext();

        }
                //END HISTORY
    
    $tambahan_kasir = $this->get_var('tambahan_kasir');

    if($this->is_orderable($base,$regpid)==false && $tambahan_kasir != 'yes')
    {
      $tpl->assign('VMSG','<h1><center><br><br><font color=red>Input Resep Elektronik Ditolak Sistem. Note : Pasien Telah Tutup Kunjungan.</font><br><br></center></h1>');  
      $tpl->assign(array(
        'VDISPLAY' => 'style="display:none"',
        'HIDE'     => 'display: none;',
        'DISABLE1' => 'onload="return disable_form(document.all);"',
      // ini buat apa?
        //'DISP_ADMIN1' => $this->S['userdata']->pid==1 ? '' : 'none',
        //'DISP_ADMIN2' => $this->S['userdata']->pid==1 ? 'none' : '',
        'DISABLE'  => 'disabled'
      ));
    }
    else
    {
      $tpl->assign(array(
      'VMSG'     => '',
      'VDISPLAY' => '',
      'DISABLE1' => '',
      // ini buat apa?
      //'DISP_ADMIN1' => $this->S['userdata']->pid==1 ? '' : 'none',
      //'DISP_ADMIN2' => $this->S['userdata']->pid==1 ? 'none' : '',
      'DISABLE'  => ''
      ));
    }

    if ($id_resep != '')
    {
      $sql = "SELECT * FROM transaksi_daily WHERE kode_trans='".$id_resep."'";
      $rsresep = $base->dbquery($sql);
      if ($rsresep->EOF)
      {
        die('Resep Elektrinik tidak ditemukan.  <input type="button" onclick="window.close()" value="Close">');
      }

      $cek_eksekusi_farmasi = $base->dbGetOne("SELECT COUNT(kode_trans) FROM transaksi WHERE kode_trans_daily = $id_resep");
      if ( $cek_eksekusi_farmasi > 0 ) {
        $tpl->assign(array(
          'disable_input' => 'yes'
        ));
      } else {
        $tpl->assign(array(
          'disable_input' => 'no'
        ));
      }

    }
    
    if(empty($id_resep)){
      if(empty($nores)){
        $nores = $this->_create_daily_nores($base, date('d-m-Y'));    
      }
      if(empty($vtgl_beri)){
        $vtgl_beri= $this->get_var('tgl_beri',date('d-m-Y'));
      }
    }else{
      $nores    = $base->dbGetOne("SELECT no_resep FROM transaksi_daily WHERE kode_trans='".$id_resep."'");     
      $dr_id    = $base->dbGetOne("SELECT kode_dr FROM transaksi_daily WHERE kode_trans='".$id_resep."'");    
      $vtgl_beri = $base->dbGetOne("SELECT to_char(tgl_resep,'DD-MM-YYYY') FROM transaksi_daily WHERE kode_trans='".$id_resep."'");
    }
    
    //cbdokter--------------
    $sqldok = "SELECT nama,pid FROM list_dokter";
    $resdok = $base->dbquery($sqldok);
    $dok_id = trim($dr_id) != '' ? $dr_id : $base->dbGetOne("SELECT doctor_id  FROM regpatient WHERE regpid = '$regpid'");
    $cbdok  =  $resdok->getMenu2('dr_id',$dok_id,false,false,0,' class="textbox" id="dr_id" ');
    
    $cb_signa = $base->dbQuery("(SELECT 'Lain-lain' AS sdesc, '' AS scode) UNION ALL (SELECT sdesc, scode FROM signa WHERE type=1)");
  
    $signa  = "<select id='signa[]' name='signa[]'>";
    while(!$cb_signa->EOF)
    {
      $signa .= "<option value='".$cb_signa->fields['scode']."'>".$cb_signa->fields['sdesc']."</option>";
      $cb_signa->movenext();
    }   
    $signa .= "</select>";
    
    $departemen = $base->dbGetOne("SELECT current_dept_nr from regpatient where regpid = '$regpid'");
    if ($departemen == 18) {
      $alergi = $base->dbGetOne("SELECT ket_alergi FROM patient_igd_nurse_pengkajian WHERE regpid='$regpid'");
    }elseif ($departemen == 4) {
      $alergi = $base->dbGetOne("SELECT ket_riwayat_alergi FROM asesmen_awal_gigi WHERE regpid ='$regpid'");
    }elseif ($departemen == 23) {
      $alergi = $base->dbGetOne("SELECT obt_alergi FROM general WHERE regpid ='$regpid'");
    }elseif ($departemen == 347) {
      $alergi = $base->dbGetOne("SELECT obt_alergi FROM general WHERE regpid ='$regpid'");
    }elseif ($departemen == 346) {
      $alergi = $base->dbGetOne("SELECT obt_alergi FROM general WHERE regpid ='$regpid'");
    }elseif ($departemen == 15) {
      $alergi = $base->dbGetOne("SELECT obt_alergi FROM general WHERE regpid ='$regpid'");
    }elseif ($departemen == 16) {
      $alergi = $base->dbGetOne("SELECT obt_alergi FROM general WHERE regpid ='$regpid'");
    }else{
      $alergi = $base->dbGetOne("SELECT obt_alergi FROM general WHERE regpid ='$regpid'");
    }
    
    $sql_cb = "SELECT * FROM(
                  SELECT '- tipe racikan -','null'
                  UNION ALL
                  (SELECT tipe_racikan, tipe_racikan||':'||satuan FROM mst_tipe_racikan WHERE is_active='t' ORDER BY mtrid)
                ) xx";
    $rs_cb = $base->dbquery($sql_cb);     
    $cmbtiperacikan = $rs_cb->getmenu2('tipe_racikan','',false,false,0,'class="textbox" id="tipe_racikan" style="width:120px;"');

    $vpasien = $base->dbGetOne("SELECT (name_real||' '||coalesce(name_marga,'')) || '  [ ' ||EXTRACT(year from AGE(NOW(), date_birth)) || 'Tahun ]' AS nama  FROM person WHERE pid='$pid'");

    # satuan obat dari configs_rs
    $satuans = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'satuan_obat_resep_elektronik'");
    /*[TID: 55490 - 13/08/2020]> JPR:  BISA DISABLE / ENABLE UNTUK DITAMPILKAN */
     $is_show_satuan_obat = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'show_satuan_obat_m_pasien'");
    /*[TID: 55490 - 13/08/2020]< JPR:  BISA DISABLE / ENABLE UNTUK DITAMPILKAN */

    $o_satuan = '';

    if ( $satuans && $is_show_satuan_obat == "t" )
    {
      foreach (explode(',', $satuans) as $satuan) {
        $o_satuan .= '<option value="'.$satuan.'" class="satuan_config"> '.strtoupper($satuan).' **</option>';
      }
    }

    //satuan racikan
    $sql_r = "SELECT DISTINCT kode_satuan FROM barang_satuan where kode_brg = 'OBT00000' AND isikecil=1";
    $rs_r = $base->dbquery($sql_r);
    $rac_sat = '';
    while (!$rs_r->EOF)
    {
      $rac_sat .= "<option value='{$rs_r->fields['kode_satuan']}'>{$rs_r->fields['kode_satuan']}</option>";
      $rs_r->moveNext();
    }
    $tpl->Assign('RACIKAN_SATUAN', $rac_sat);


    $ifirm = $base->dbGetOne("SELECT ifirm_id FROM regpatient WHERE regpid = $regpid");

    $tpl->assign(array(
      'O_SATUAN'      => $o_satuan,
      'VPASIEN'       => $vpasien,
      'VREGPIDNEW'    => $base->dbGetOne("SELECT no_reg FROM regpatient WHERE regpid='$regpid'"),
      'VALERGI'       => '', # kosongkeun heula, nanti ambil dari patient_alergi
      'VNORES'        => $nores,
      'VDOK'          => $cbdok,
      'VTGL_BERI'     => $vtgl_beri,
      'ID_RESEP'      => $id_resep,
      'REGPID'        => $regpid,
      'PID'           => $pid,
      'KODE_GK'       => $kode_gk,
      'FROM'          => 'resep',
      'SID'           => MYSID,
      'VTYPE_DATA'    => $type_data,
      'VRESEP_MANUAL' => "",
      'CMBTIPERACIKAN'=> $cmbtiperacikan,
      'VCB_SIGNA'     => $signa,
      'VFROM'         => $from,
      'IFIRM'         => $ifirm,


      'PASIEN'             => $base->getlang('Nama Pasien'),
      'NOREG'              => $base->getlang('No Registrasi'),
      'DOK'                => $base->getLang('Dokter'),
      'NORES'              => $base->getLang('No Kode Resep'),
      'RUANG'              => $base->getLang('Ruangan Pemakaian Obat dan Alkes'),
      'TGL_BERI'           => $base->getLang('Tgl Pemberian'),
      'List_Resep_Daily'   => $base->getLang('List resep daily'),
      'No'                 => $base->getLang('No'),
      'Kode_Item'          => $base->getLang('Kode Obat'),
      'Nama_Item'          => $base->getLang('Nama Obat'),
      'Stok_Apotek'        => $base->getLang('Stok Apotek'),
      'tgl_pemberian_obat' => $base->getLang('Tanggal Beri'),      
      'Pemakaian_Obat'     => $base->getLang('Jumlah Obat'), 
      'Qty'                => $base->getLang('QTY'),
      'Satuan'             => $base->getLang('SAT'),
      'Jumlah_Hari'        => $base->getLang('Jumlah Hari'),     
      'Total_Jumlah'       => $base->getLang('Total Jml Obat'),
      'Dosis'              => $base->getLang('Dosis'),
      'Signa'              => $base->getLang('Signa'),
      'Jumlah_Diberi'      => $base->getLang('Jml Obat Diberi'),
      'Status'             => $base->getLang('Status'),
      'Fungsi'             => $base->getLang('&nbsp;&nbsp;Fungsi&nbsp;&nbsp;'),
    ));
    
    // PAKET
    $tpl->defineDynamicBlock(array('dyn_paket_resep'));     
    $sql_paket = "SELECT b.paket_nama, a.ppid
                  FROM paket_pasien a
                        JOIN paket_rawat b ON a.prid = b.prid
                  WHERE a.regpid = ".$regpid."
                  ORDER BY a.ppid";
    $rs_paket = $base->dbquery($sql_paket);

    if($rs_paket->EOF)
    {
      $tpl->assign(array(
        'DISPPAKET'           => 'display:none;',
        'dyn_paket_resep' => '',
      ));
    }

    while(!$rs_paket->EOF) 
    {
      $tpl->assignDynamic('dyn_paket_resep', array(
        'REGPID'        => $regpid,
        'VNAMAPAKET' => $rs_paket->fields['paket_nama'],
        'PPID'       => $rs_paket->fields['ppid'],
        'BPHID'      => 16,
        'SID'        => MYSID,
      ));
      $tpl->parseConcatDynamic('dyn_paket_resep');   

      $rs_paket->moveNext();
    }
    // END - PAKET

    # list tabel
    $tpl1 =& $tpl->defineDynamicBlock('row');
    $tpl2 =& $tpl1->defineDynamicBlock('row_racikan');

    if( empty($id_resep) )
    {
      $tpl->assign('row','');
    }
    else
    {
      $sqld = "SELECT td.kode_trans, td.tgl_resep, td.no_resep, td.kode_dr, td.nama_user,td.kode_gk
                  , f.kode_brg, f.banyak, f.nama_barang, f.kode_satuan, f.duration, f.status, f.signa, f.dosis
                  , f.kode_trans_d, f.harga_satuan 
                  --, f.iter, f.signa_plus_txt
                  , brg.komposisi AS zat_aktif, sg.sdesc AS zat_aktif2, sg.scode, td.resep_manual, brg.route
                  ,(CASE WHEN brg.is_askes = 't' OR brg.kode_lokasi = '12001' THEN 't' ELSE 'f' END) AS is_fornas
                  , f.duration, f.waktu_minum, f.peringatan, f.satuan_dosis, f.waktu_minum_tambahan
                  ,f.jumlah_udd,f.banyak_udd, f.dosis_udd, f.jam_mulai, (COALESCE(f.tanggal_mulai,DATE(td.tgl_resep))=DATE(td.tgl_resep)) AS is_sama_tanggal
                  ,f.is_tipe_udd, f.ppid
               FROM transaksi_daily td 
                  JOIN transaksi_daily_d f ON (td.kode_trans = f.kode_trans)
                  LEFT JOIN mst_barang brg ON (f.kode_brg = brg.kode_brg)
                  LEFT JOIN (SELECT t.kode_trans_daily, tr.kode_trans_d_daily, tr.kode_brg, tr.periode_id, sum(tr.banyak) as diberi 
                             FROM transaksi t INNER JOIN transaksi_d tr ON (t.kode_trans=tr.kode_trans AND t.noreg=$regpid)
                             GROUP BY t.kode_trans_daily, tr.kode_trans_d_daily, tr.kode_brg, tr.periode_id
                  ) z ON (z.kode_trans_daily=td.kode_trans AND z.kode_trans_d_daily=f.kode_trans_d_awal AND z.kode_brg=f.kode_brg)                  
                  LEFT JOIN signa sg ON ( f.signa=sg.scode AND sg.type=1)
               WHERE td.noreg=$regpid
                  AND td.kode_trans = '$id_resep'
               ORDER BY f.kode_trans_d ASC  
               ";
      
      $rs = $base->dbquery($sqld);
      $kode_gk      = $rs->fields['kode_gk'];
      $resep_manual = $rs->fields['resep_manual'];
      
      $parent_row = 0;
      while (!$rs->EOF)
      {
        $myrnd = mt_rand();
        $ceksubstr = substr($rs->fields['banyak'],-3);
        $signafree =$rs->fields['signa'];
        if($ceksubstr=='.00') $jumlah = @intval($rs->fields['banyak']); else $jumlah = $rs->fields['banyak'];

        if (($is_udd == 't') && ($rs->fields['is_tipe_udd'] != 'f'))
        {
          $ceksubstr = substr($rs->fields['banyak_udd'],-3);
          if($ceksubstr=='.00') $jumlah = @intval($rs->fields['banyak_udd']); else $jumlah = $rs->fields['banyak_udd'];
        }

        $mystatus = $rs->fields['status'];
        if ($mystatus == '2')
        {
          $mystatus = 'STOP';
        }
        else
        {
          $mystatus = '';
        }

        $jm = $rs->fields['jam_mulai'] == '' ? -1:$rs->fields['jam_mulai'];
        $jm = intval($jm);
        $jam_mulai = $rs->fields['jam_mulai'];
        //if ($this->S['userdata']->pid==1) echo "INI:".$rs->fields['is_sama_tanggal']);
        if ($rs->fields['is_sama_tanggal'] == 'f') 
        {
          $jam_mulai .= '+';
        }
      
        ///**
        $mysatuan_dosis = $rs->fields['satuan_dosis'];
        if($rs->fields['kode_brg'] == 'OBT00000')
        {  
          $tmp_nama = explode(' ', $rs->fields['nama_barang']);
          $satuand = $base->dbGetOne("SELECT satuan FROM mst_tipe_racikan WHERE tipe_racikan='{$tmp_nama[0]}'");
          $mysatuan_dosis = $satuand;
        }
        //**/


        $tpl->assignDynamic('row',array(
          'ROWID' => $parent_row . '_' . $myrnd,
          'kode_brg'      => $rs->fields['kode_brg'],
          'nama_brg'      => $rs->fields['nama_barang'],
          'kode_satuan'   => $rs->fields['kode_satuan'],
          'jumlah'        => $jumlah,
          'hari'          => @intval($rs->fields['duration']),
          'diberi'        => @intval($rs->fields['diberi']), //$vdiberi,
          'status'        => $mystatus, //($rs->fields['status']=='-')? '' : $rs->fields['status'],
          'signa'         => $rs->fields['signa'],
          'dosis'         => $rs->fields['dosis'],
          'SIGNAFREE'     => $rs->fields['signa'],
          'SIGNA_ADD'     => $rs->fields['signa_plus_txt'],
          'VKODE_BENBRG'  => $rs->fields['kode_benbrg'],
          'VZAT_AKTIF'    => $rs->fields['zat_aktif'],
          'VZAT_AKTIF2'   => $rs->fields['zat_aktif2'],
          'VHARGA'        => $rs->fields['harga_satuan'],
          'VIS_FORNAS'    => $rs->fields['is_fornas'],
          'VITER'         => $rs->fields['iter'],
          'VROUTE'        => $rs->fields['route'],
          'VDURATION'             => $rs->fields['duration'],
          'VWAKTU_MINUM'          => $rs->fields['waktu_minum'],
          'VPERINGATAN'           => $rs->fields['peringatan'],
          'VSATUAN_DOSIS'         => $mysatuan_dosis ,//$rs->fields['satuan_dosis'],
          'SEL_SATUAN_DOSIS'      => $rs->fields['satuan_dosis'],
          'VWAKTU_MINUM_TAMBAHAN' => $rs->fields['waktu_minum_tambahan'],
          'JAM_MULAI'              => $jam_mulai,
          'is_tipe_udd' => ($rs->fields['is_tipe_udd'] != 'f') ? 'checked' : '',
          'VPPID'       => $rs->fields['ppid'],
        ));
        
        //B:detail racikan
        if($rs->fields['kode_brg'] == 'OBT00000')
        {
          $sql_puyer = "SELECT a.*, c.kode_satuan AS kode_satuan_default, c.satuan_dosis, c.dosis
                          , c.komposisi AS zat_aktif, d.sdesc AS zat_aktif2
                          , CASE WHEN c.satuan_dosis ISNULL OR c.satuan_dosis='' THEN c.kode_satuan ELSE c.kode_satuan || ':::' ||  c.satuan_dosis END AS list_satuan
                        FROM transaksi_daily_puyer_d a
                          JOIN transaksi_daily_d b ON (b.kode_trans_d=a.kode_trans_d)
                          JOIN mst_barang c ON(a.kode_brg=c.kode_brg)
                          LEFT JOIN signa d ON(d.scode=c.komposisi AND d.type=5)
                        WHERE b.kode_trans_d=".$rs->fields['kode_trans_d'];
          
          $rs_puyer = $base->dbQuery($sql_puyer);
          
          if( $rs_puyer->numRows() > 0 )
          {
            $child_row = 1;
            while(!$rs_puyer->EOF) {
              $ceksubstr_r = substr($rs_puyer->fields['banyak'],-3);
              $jumlah = ($ceksubstr_r=='.00') ? @intval($rs_puyer->fields['banyak']) : $rs_puyer->fields['banyak'];
              
              $add_detail_racikan = "add_detail_racikan('{$parent_row}_{$myrnd}','{$rs_puyer->fields['kode_brg']}','{$rs_puyer->fields['nama_barang']}','{$rs_puyer->fields['kode_satuan']}','{$rs_puyer->fields['harga_satuan']}','{$rs_puyer->fields['zat_aktif']}','{$rs_puyer->fields['zat_aktif2']}', '{$rs_puyer->fields['dosis']}','{VIS_FORNAS}','{$rs_puyer->fields['list_satuan']}','{$jumlah}');";
              
              $tpl1->assignDynamic('row_racikan', array(
                'vadd_detail_racikan' => $add_detail_racikan,
              ));

              $tpl1->parseConcatDynamic('row_racikan');
              $rs_puyer->moveNext();
              $child_row++;
            }
          }

          $parent_row += $child_row;

        } else {
          $parent_row++;
          $tpl1->assignDynamic('row_racikan', array(
            'vadd_detail_racikan' => '',
          ));
          $tpl1->parseConcatDynamic('row_racikan');
        }
        
        $tpl->parseConcatDynamic('row');        
        $tpl2->emptyParsedPage();
        //E:detail racikan
        
        $rs->moveNext();
      }
    }
        
    //footer list
    //cbapotek--------------
    if(!empty($id_resep))
    {
      $kode_gk = intval($kode_gk);
      $sqlapt = "SELECT otoritas_d,kode_otoritas_d FROM mst_otoritas_d 
                 WHERE is_apotek = '1' and kode_otoritas_d = $kode_gk AND is_show is true ORDER BY otoritas_d asc";
      $resapt = $base->dbquery($sqlapt);
    }
    else
    {
      /*if($type_data=='2')
        $addGudang = " AND kode_otoritas_d IN (128,225,227)";
      else
        $addGudang = " AND kode_otoritas_d IN (128,225,227)";*/

      // if($type_data=='2')
   //              $list_gudang = $base->dbgetone("SELECT setup_value FROM global_setup WHERE setup_name = 'gudang_ip'");
   //          else
   //              $list_gudang = $base->dbgetone("SELECT setup_value FROM global_setup WHERE setup_name = 'gudang_op'");


      //B: diganti gudang nya jadi per penjamin :D
      // if($ifirm_id)
      //   $list_gudang = $base->dbGetOne("SELECT kode_gk FROM insurance_firm WHERE ifirm_id = ".$ifirm_id);
      // else
        $list_gudang = $base->dbGetOne("SELECT setup_value FROM global_setup WHERE setup_name='gudang_op'");
      //E: diganti gudang nya jadi per penjamin :D

            if($list_gudang=='') $list_gudang = 0;
            $list_gudang = str_replace(";",",",$list_gudang);

            $addGudang = " AND kode_otoritas_d IN (".$list_gudang.")";

      
      $sqlapt = "SELECT otoritas_d,kode_otoritas_d FROM mst_otoritas_d 
                 WHERE is_apotek = '1' {$addGudang} AND is_show is true ORDER BY kode_otoritas_d asc";
    }
    
    $resapt = $base->dbquery($sqlapt);
    $dis=' refreshItem();';
    
    $dept_id = $base->dbGetOne("SELECT current_dept_nr FROM regpatient WHERE regpid=".$regpid); 
    if($dept_id == 8)
      $kode_gk = 79;

    $firm_bpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs'");
    $firm_inhealth = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_inhealth'");
    $gk_bpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'kode_gk_bpjs'");
    $gk_inhealth = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'kode_gk_inhealth'");
    $firm = $base->dbGetOne("SELECT ifirm_id FROM regpatient WHERE regpid = $regpid");

    if ( $firm == $firm_bpjs )
      $kode_gk = $gk_bpjs;
    else if ( $firm == $firm_inhealth )
      $kode_gk = $gk_inhealth;
    
    $cbruang = $resapt->getMenu2('kode_gk',$kode_gk,false,false,0,'class="textbox" id="kode_gk" onchange="'.$dis.'"');
    
    $tpl->assign(array(
      'simpan_data'   => $base->getLang('Simpan'),
      'Tutup'         => $base->getLang('Tutup'),
      'VRUANG'        => $cbruang,
      'VRESEP_MANUAL' => $resep_manual
    ));
    //  <(^_^<) end header (>^_^)>
        
    $this->tpl   = $tpl;
  } /*}}}*/

  function sub_resep_daily_6oktober2020($base)/*{{{*/
  {
    # $tpl = $base->_get_tpl('ddose_list.html.editedadam');
  /*  if($this->S['userdata']->pid==1){
    	$tpl = $base->_get_tpl('ddose_list_admin.html');
  }*/
     $format_signa = $base->dbGetone("SELECT data from configs_rs where confname='format_signa_manual'");
    if($format_signa =='t'){
      $tpl = $base->_get_tpl('ddose_list_nanual.html');
    }
    else{
    	$tpl = $base->_get_tpl('ddose_list.html');
    }
    // $base->db->debug = true;
    $is_udd         = $this->get_var('is_udd');
    $pid        = $this->get_var('pid');
    $regpid     = $this->get_var('regpid');
    $ifirm_id     = $base->dbGetone("SELECT ifirm_id FROM regpatient WHERE regpid = ".$regpid);
    $id_resep   = $this->get_var('id_resep');
    $kode_gk    = $this->get_var('kode_gk');
    $nores      = $this->get_var('nores');
    $vtgl_beri  = $this->get_var('tgl_beri');
    $type_data  = $this->get_var('type_data',2); //ini hardcode ke 2 karena koding daily & resep elektronik dah dipisahin
    $from       = $this->get_var('from');
    $is_doctor  = $base->dbGetone("SELECT is_doctor FROM person WHERE pid = ".$this->S['userdata']->pid);
    $id_doc = $is_doctor == 't' ? $this->S['userdata']->pid : $this->get_var('dr_id');
    $dr_id       = trim($this->get_var('dr_id', $id_doc));
    $tpl->defineDynamicBlock('row2');
    $tpl->assign('IS_UDD', $is_udd);

    if ($is_udd == 't') $appmode = ' :: Unit Dose Dispensing [UDD]';
    elseif ($type_data == '3') $appmode = ' :: Non UDD [Single Dose]';
    elseif ($type_data == '2') $appmode = ' :: Rawat Jalan';
    else $appmode = '';

    $tpl->Assign('APPMODE', $appmode);

    # cegah_salah
    if ( $from == 'newsoap' ) {
      $cek_salah = $base->dbGetOne("SELECT 'ada' FROM regpatient WHERE regpid = $regpid AND pid = $pid");
      if ( $cek_salah !== 'ada' ) {
        die("<script>alert('Terdapat kesalahan pada cache browser, halaman akan dimuat ulang.'); window.close(); window.opener.location.reload()</script>");
      }
    }

    # combo jam mulai
    $combo_jam_mulai = '<select name="jam_mulai" id="jam_mulai" style="float: left; text-align:center;">';
    $combo_jam_mulai .= '<option></option>';
    foreach (range(0,22,2) as $v) {
      $jam = str_pad($v,2,'0',STR_PAD_LEFT);
      $combo_jam_mulai .= '<option value="'.$v.'"> '.$jam.' </option>';
    }
    foreach (range(0,22,2) as $v) {
      $jam = str_pad($v,2,'0',STR_PAD_LEFT);
      $combo_jam_mulai .= '<option value="'.$v.'+"> '.$jam.'+ </option>';
    }
    $combo_jam_mulai .= '</select>';
    $tpl->Assign('COMBO_JAM_MULAI', $combo_jam_mulai);


    
    $tambahan_kasir = $this->get_var('tambahan_kasir');
    if($this->is_orderable($base,$regpid)==false && $tambahan_kasir != 'yes')
    {
      $tpl->assign('VMSG','<h1><center><br><br><font color=red>Input Resep Elektronik Ditolak Sistem. Note : Pasien Telah Tutup Kunjungan.</font><br><br></center></h1>');  
      $tpl->assign(array(
        'VDISPLAY' => 'style="display:none"',
        'HIDE'     => 'display: none;',
        'DISABLE1' => 'onload="return disable_form(document.all);"',
        'DISP_ADMIN1' => $this->S['userdata']->pid==1 ? '' : 'none',
        'DISP_ADMIN2' => $this->S['userdata']->pid==1 ? 'none' : '',
        'DISABLE'  => 'disabled'
      ));
    }
    else
    {
      $tpl->assign(array(
      'VMSG'     => '',
      'VDISPLAY' => '',
      'DISABLE1' => '',
      'DISP_ADMIN1' => $this->S['userdata']->pid==1 ? '' : 'none',
      'DISP_ADMIN2' => $this->S['userdata']->pid==1 ? 'none' : '',
      'DISABLE'  => ''
      ));
    }

    if ($id_resep != '')
    {
      $sql = "SELECT * FROM transaksi_daily WHERE kode_trans='".$id_resep."'";
      $rsresep = $base->dbquery($sql);
      if ($rsresep->EOF)
      {
        die('Resep Elektrinik tidak ditemukan.  <input type="button" onclick="window.close()" value="Close">');
      }

      $cek_eksekusi_farmasi = $base->dbGetOne("SELECT COUNT(kode_trans) FROM transaksi WHERE kode_trans_daily = $id_resep");
      if ( $cek_eksekusi_farmasi > 0 ) {
        $tpl->assign(array(
          'disable_input' => 'yes'
        ));
      } else {
        $tpl->assign(array(
          'disable_input' => 'no'
        ));
      }

    }
    
    if(empty($id_resep)){
      if(empty($nores)){
        $nores = $this->_create_daily_nores($base, date('d-m-Y'));    
      }
      if(empty($vtgl_beri)){
        $vtgl_beri= $this->get_var('tgl_beri',date('d-m-Y'));
      }
    }else{
      $nores    = $base->dbGetOne("SELECT no_resep FROM transaksi_daily WHERE kode_trans='".$id_resep."'");     
      $dr_id    = $base->dbGetOne("SELECT kode_dr FROM transaksi_daily WHERE kode_trans='".$id_resep."'");    
      $vtgl_beri = $base->dbGetOne("SELECT to_char(tgl_resep,'DD-MM-YYYY') FROM transaksi_daily WHERE kode_trans='".$id_resep."'");
    }
    
    //cbdokter--------------
    $sqldok = "SELECT nama,pid FROM list_dokter";
    $resdok = $base->dbquery($sqldok);
    $dok_id = trim($dr_id) != '' ? $dr_id : $base->dbGetOne("SELECT doctor_id  FROM regpatient WHERE regpid = '$regpid'");
    $cbdok  =  $resdok->getMenu2('dr_id',$dok_id,false,false,0,' class="textbox" id="dr_id" ');
    
    $cb_signa = $base->dbQuery("(SELECT 'Lain-lain' AS sdesc, '' AS scode) UNION ALL (SELECT sdesc, scode FROM signa WHERE type=1)");
  
    $signa  = "<select id='signa[]' name='signa[]'>";
    while(!$cb_signa->EOF)
    {
      $signa .= "<option value='".$cb_signa->fields['scode']."'>".$cb_signa->fields['sdesc']."</option>";
      $cb_signa->movenext();
    }   
    $signa .= "</select>";
    
    $departemen = $base->dbGetOne("SELECT current_dept_nr from regpatient where regpid = '$regpid'");
    if ($departemen == 18) {
      $alergi = $base->dbGetOne("SELECT ket_alergi FROM patient_igd_nurse_pengkajian WHERE regpid='$regpid'");
    }elseif ($departemen == 4) {
      $alergi = $base->dbGetOne("SELECT ket_riwayat_alergi FROM asesmen_awal_gigi WHERE regpid ='$regpid'");
    }elseif ($departemen == 23) {
      $alergi = $base->dbGetOne("SELECT obt_alergi FROM general WHERE regpid ='$regpid'");
    }elseif ($departemen == 347) {
      $alergi = $base->dbGetOne("SELECT obt_alergi FROM general WHERE regpid ='$regpid'");
    }elseif ($departemen == 346) {
      $alergi = $base->dbGetOne("SELECT obt_alergi FROM general WHERE regpid ='$regpid'");
    }elseif ($departemen == 15) {
      $alergi = $base->dbGetOne("SELECT obt_alergi FROM general WHERE regpid ='$regpid'");
    }elseif ($departemen == 16) {
      $alergi = $base->dbGetOne("SELECT obt_alergi FROM general WHERE regpid ='$regpid'");
    }else{
      $alergi = $base->dbGetOne("SELECT obt_alergi FROM general WHERE regpid ='$regpid'");
    }
    
    $sql_cb = "SELECT * FROM(
                  SELECT '- tipe racikan -','null'
                  UNION ALL
                  (SELECT tipe_racikan, tipe_racikan||':'||satuan FROM mst_tipe_racikan WHERE is_active='t' ORDER BY mtrid)
                ) xx";
    $rs_cb = $base->dbquery($sql_cb);     
    $cmbtiperacikan = $rs_cb->getmenu2('tipe_racikan','',false,false,0,'class="textbox" id="tipe_racikan" style="width:120px;"');

    $vpasien = $base->dbGetOne("SELECT (name_real||' '||coalesce(name_marga,'')) || '  [ ' ||EXTRACT(year from AGE(NOW(), date_birth)) || 'Tahun ]' AS nama  FROM person WHERE pid='$pid'");

    # satuan obat dari configs_rs
    $satuans = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'satuan_obat_resep_elektronik'");
    /*[TID: 55490 - 13/08/2020]> JPR:  BISA DISABLE / ENABLE UNTUK DITAMPILKAN */
     $is_show_satuan_obat = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'show_satuan_obat_m_pasien'");
    /*[TID: 55490 - 13/08/2020]< JPR:  BISA DISABLE / ENABLE UNTUK DITAMPILKAN */

    $o_satuan = '';

    if ( $satuans && $is_show_satuan_obat == "t" )
    {
      foreach (explode(',', $satuans) as $satuan) {
        $o_satuan .= '<option value="'.$satuan.'" class="satuan_config"> '.strtoupper($satuan).' **</option>';
      }
    }

    //satuan racikan
    $sql_r = "SELECT DISTINCT kode_satuan FROM barang_satuan where kode_brg = 'OBT00000' AND isikecil=1";
    $rs_r = $base->dbquery($sql_r);
    $rac_sat = '';
    while (!$rs_r->EOF)
    {
      $rac_sat .= "<option value='{$rs_r->fields['kode_satuan']}'>{$rs_r->fields['kode_satuan']}</option>";
      $rs_r->moveNext();
    }
    $tpl->Assign('RACIKAN_SATUAN', $rac_sat);


    $ifirm = $base->dbGetOne("SELECT ifirm_id FROM regpatient WHERE regpid = $regpid");

    $tpl->assign(array(
      'O_SATUAN'      => $o_satuan,
      'VPASIEN'       => $vpasien,
      'VREGPIDNEW'    => $base->dbGetOne("SELECT no_reg FROM regpatient WHERE regpid='$regpid'"),
      'VALERGI'       => '', # kosongkeun heula, nanti ambil dari patient_alergi
      'VNORES'        => $nores,
      'VDOK'          => $cbdok,
      'VTGL_BERI'     => $vtgl_beri,
      'ID_RESEP'      => $id_resep,
      'REGPID'        => $regpid,
      'PID'           => $pid,
      'KODE_GK'       => $kode_gk,
      'FROM'          => 'resep',
      'SID'           => MYSID,
      'VTYPE_DATA'    => $type_data,
      'VRESEP_MANUAL' => "",
      'CMBTIPERACIKAN'=> $cmbtiperacikan,
      'VCB_SIGNA'     => $signa,
      'VFROM'         => $from,
      'IFIRM'         => $ifirm,


      'PASIEN'             => $base->getlang('Nama Pasien'),
      'NOREG'              => $base->getlang('No Registrasi'),
      'DOK'                => $base->getLang('Dokter'),
      'NORES'              => $base->getLang('No Kode Resep'),
      'RUANG'              => $base->getLang('Ruangan Pemakaian Obat dan Alkes'),
      'TGL_BERI'           => $base->getLang('Tgl Pemberian'),
      'List_Resep_Daily'   => $base->getLang('List resep daily'),
      'No'                 => $base->getLang('No'),
      'Kode_Item'          => $base->getLang('Kode Obat'),
      'Nama_Item'          => $base->getLang('Nama Obat'),
      'Stok_Apotek'        => $base->getLang('Stok Apotek'),
      'tgl_pemberian_obat' => $base->getLang('Tanggal Beri'),      
      'Pemakaian_Obat'     => $base->getLang('Jumlah Obat'), 
      'Qty'                => $base->getLang('QTY'),
      'Satuan'             => $base->getLang('SAT'),
      'Jumlah_Hari'        => $base->getLang('Jumlah Hari'),     
      'Total_Jumlah'       => $base->getLang('Total Jml Obat'),
      'Dosis'              => $base->getLang('Dosis'),
      'Signa'              => $base->getLang('Signa'),
      'Jumlah_Diberi'      => $base->getLang('Jml Obat Diberi'),
      'Status'             => $base->getLang('Status'),
      'Fungsi'             => $base->getLang('&nbsp;&nbsp;Fungsi&nbsp;&nbsp;'),
    ));
    
    // PAKET
    $tpl->defineDynamicBlock(array('dyn_paket_resep'));     
    $sql_paket = "SELECT b.paket_nama, a.ppid
                  FROM paket_pasien a
                        JOIN paket_rawat b ON a.prid = b.prid
                  WHERE a.regpid = ".$regpid."
                  ORDER BY a.ppid";
    $rs_paket = $base->dbquery($sql_paket);

    if($rs_paket->EOF)
    {
      $tpl->assign(array(
        'DISPPAKET'           => 'display:none;',
        'dyn_paket_resep' => '',
      ));
    }

    while(!$rs_paket->EOF) 
    {
      $tpl->assignDynamic('dyn_paket_resep', array(
        'REGPID'        => $regpid,
        'VNAMAPAKET' => $rs_paket->fields['paket_nama'],
        'PPID'       => $rs_paket->fields['ppid'],
        'BPHID'      => 16,
        'SID'        => MYSID,
      ));
      $tpl->parseConcatDynamic('dyn_paket_resep');   

      $rs_paket->moveNext();
    }
    // END - PAKET

    # list tabel
    $tpl1 =& $tpl->defineDynamicBlock('row');
    $tpl2 =& $tpl1->defineDynamicBlock('row_racikan');

    if( empty($id_resep) )
    {
      $tpl->assign('row','');
    }
    else
    {
      $sqld = "SELECT td.kode_trans, td.tgl_resep, td.no_resep, td.kode_dr, td.nama_user,td.kode_gk
                  , f.kode_brg, f.banyak, f.nama_barang, f.kode_satuan, f.duration, f.status, f.signa, f.dosis
                  , f.kode_trans_d, f.harga_satuan 
                  --, f.iter, f.signa_plus_txt
                  , brg.komposisi AS zat_aktif, sg.sdesc AS zat_aktif2, sg.scode, td.resep_manual, brg.route
                  ,(CASE WHEN brg.is_askes = 't' OR brg.kode_lokasi = '12001' THEN 't' ELSE 'f' END) AS is_fornas
                  , f.duration, f.waktu_minum, f.peringatan, f.satuan_dosis, f.waktu_minum_tambahan
                  ,f.jumlah_udd,f.banyak_udd, f.dosis_udd, f.jam_mulai, (COALESCE(f.tanggal_mulai,DATE(td.tgl_resep))=DATE(td.tgl_resep)) AS is_sama_tanggal
                  ,f.is_tipe_udd, f.ppid
               FROM transaksi_daily td 
                  JOIN transaksi_daily_d f ON (td.kode_trans = f.kode_trans)
                  LEFT JOIN mst_barang brg ON (f.kode_brg = brg.kode_brg)
                  LEFT JOIN (SELECT t.kode_trans_daily, tr.kode_trans_d_daily, tr.kode_brg, tr.periode_id, sum(tr.banyak) as diberi 
                             FROM transaksi t INNER JOIN transaksi_d tr ON (t.kode_trans=tr.kode_trans AND t.noreg=$regpid)
                             GROUP BY t.kode_trans_daily, tr.kode_trans_d_daily, tr.kode_brg, tr.periode_id
                  ) z ON (z.kode_trans_daily=td.kode_trans AND z.kode_trans_d_daily=f.kode_trans_d_awal AND z.kode_brg=f.kode_brg)                  
                  LEFT JOIN signa sg ON ( f.signa=sg.scode AND sg.type=1)
               WHERE td.noreg=$regpid
                  AND td.kode_trans = '$id_resep'
               ORDER BY f.kode_trans_d ASC  
               ";
      
      $rs = $base->dbquery($sqld);
      $kode_gk      = $rs->fields['kode_gk'];
      $resep_manual = $rs->fields['resep_manual'];
      
      $parent_row = 0;
      while (!$rs->EOF)
      {
        $myrnd = mt_rand();
        $ceksubstr = substr($rs->fields['banyak'],-3);
        $signafree =$rs->fields['signa'];
        if($ceksubstr=='.00') $jumlah = @intval($rs->fields['banyak']); else $jumlah = $rs->fields['banyak'];

        if (($is_udd == 't') && ($rs->fields['is_tipe_udd'] != 'f'))
        {
          $ceksubstr = substr($rs->fields['banyak_udd'],-3);
          if($ceksubstr=='.00') $jumlah = @intval($rs->fields['banyak_udd']); else $jumlah = $rs->fields['banyak_udd'];
        }

        $mystatus = $rs->fields['status'];
        if ($mystatus == '2')
        {
          $mystatus = 'STOP';
        }
        else
        {
          $mystatus = '';
        }

        $jm = $rs->fields['jam_mulai'] == '' ? -1:$rs->fields['jam_mulai'];
        $jm = intval($jm);
        $jam_mulai = $rs->fields['jam_mulai'];
        //if ($this->S['userdata']->pid==1) echo "INI:".$rs->fields['is_sama_tanggal']);
        if ($rs->fields['is_sama_tanggal'] == 'f') 
        {
          $jam_mulai .= '+';
        }
      
        ///**
        $mysatuan_dosis = $rs->fields['satuan_dosis'];
        if($rs->fields['kode_brg'] == 'OBT00000')
        {  
          $tmp_nama = explode(' ', $rs->fields['nama_barang']);
          $satuand = $base->dbGetOne("SELECT satuan FROM mst_tipe_racikan WHERE tipe_racikan='{$tmp_nama[0]}'");
          $mysatuan_dosis = $satuand;
        }
        //**/


        $tpl->assignDynamic('row',array(
          'ROWID' => $parent_row . '_' . $myrnd,
          'kode_brg'      => $rs->fields['kode_brg'],
          'nama_brg'      => $rs->fields['nama_barang'],
          'kode_satuan'   => $rs->fields['kode_satuan'],
          'jumlah'        => $jumlah,
          'hari'          => @intval($rs->fields['duration']),
          'diberi'        => @intval($rs->fields['diberi']), //$vdiberi,
          'status'        => $mystatus, //($rs->fields['status']=='-')? '' : $rs->fields['status'],
          'signa'         => $rs->fields['signa'],
          'dosis'         => $rs->fields['dosis'],
          'SIGNAFREE'     => $rs->fields['signa'],
          'SIGNA_ADD'     => $rs->fields['signa_plus_txt'],
          'VKODE_BENBRG'  => $rs->fields['kode_benbrg'],
          'VZAT_AKTIF'    => $rs->fields['zat_aktif'],
          'VZAT_AKTIF2'   => $rs->fields['zat_aktif2'],
          'VHARGA'        => $rs->fields['harga_satuan'],
          'VIS_FORNAS'    => $rs->fields['is_fornas'],
          'VITER'         => $rs->fields['iter'],
          'VROUTE'        => $rs->fields['route'],
          'VDURATION'             => $rs->fields['duration'],
          'VWAKTU_MINUM'          => $rs->fields['waktu_minum'],
          'VPERINGATAN'           => $rs->fields['peringatan'],
          'VSATUAN_DOSIS'         => $mysatuan_dosis ,//$rs->fields['satuan_dosis'],
          'SEL_SATUAN_DOSIS'      => $rs->fields['satuan_dosis'],
          'VWAKTU_MINUM_TAMBAHAN' => $rs->fields['waktu_minum_tambahan'],
          'JAM_MULAI'              => $jam_mulai,
          'is_tipe_udd' => ($rs->fields['is_tipe_udd'] != 'f') ? 'checked' : '',
          'VPPID'       => $rs->fields['ppid'],
        ));
        
        //B:detail racikan
        if($rs->fields['kode_brg'] == 'OBT00000')
        {
          $sql_puyer = "SELECT a.*, c.kode_satuan AS kode_satuan_default, c.satuan_dosis, c.dosis
                          , c.komposisi AS zat_aktif, d.sdesc AS zat_aktif2
                          , CASE WHEN c.satuan_dosis ISNULL OR c.satuan_dosis='' THEN c.kode_satuan ELSE c.kode_satuan || ':::' ||  c.satuan_dosis END AS list_satuan
                        FROM transaksi_daily_puyer_d a
                          JOIN transaksi_daily_d b ON (b.kode_trans_d=a.kode_trans_d)
                          JOIN mst_barang c ON(a.kode_brg=c.kode_brg)
                          LEFT JOIN signa d ON(d.scode=c.komposisi AND d.type=5)
                        WHERE b.kode_trans_d=".$rs->fields['kode_trans_d'];
          
          $rs_puyer = $base->dbQuery($sql_puyer);
          
          if( $rs_puyer->numRows() > 0 )
          {
            $child_row = 1;
            while(!$rs_puyer->EOF) {
              $ceksubstr_r = substr($rs_puyer->fields['banyak'],-3);
              $jumlah = ($ceksubstr_r=='.00') ? @intval($rs_puyer->fields['banyak']) : $rs_puyer->fields['banyak'];
              
              $add_detail_racikan = "add_detail_racikan('{$parent_row}_{$myrnd}','{$rs_puyer->fields['kode_brg']}','{$rs_puyer->fields['nama_barang']}','{$rs_puyer->fields['kode_satuan']}','{$rs_puyer->fields['harga_satuan']}','{$rs_puyer->fields['zat_aktif']}','{$rs_puyer->fields['zat_aktif2']}', '{$rs_puyer->fields['dosis']}','{VIS_FORNAS}','{$rs_puyer->fields['list_satuan']}','{$jumlah}');";
              
              $tpl1->assignDynamic('row_racikan', array(
                'vadd_detail_racikan' => $add_detail_racikan,
              ));

              $tpl1->parseConcatDynamic('row_racikan');
              $rs_puyer->moveNext();
              $child_row++;
            }
          }

          $parent_row += $child_row;

        } else {
          $parent_row++;
          $tpl1->assignDynamic('row_racikan', array(
            'vadd_detail_racikan' => '',
          ));
          $tpl1->parseConcatDynamic('row_racikan');
        }
        
        $tpl->parseConcatDynamic('row');        
        $tpl2->emptyParsedPage();
        //E:detail racikan
        
        $rs->moveNext();
      }
    }
        
    //footer list
    //cbapotek--------------
    if(!empty($id_resep))
    {
      $kode_gk = intval($kode_gk);
      $sqlapt = "SELECT otoritas_d,kode_otoritas_d FROM mst_otoritas_d 
                 WHERE is_apotek = '1' and kode_otoritas_d = $kode_gk AND is_show is true ORDER BY otoritas_d asc";
      $resapt = $base->dbquery($sqlapt);
    }
    else
    {
      /*if($type_data=='2')
        $addGudang = " AND kode_otoritas_d IN (128,225,227)";
      else
        $addGudang = " AND kode_otoritas_d IN (128,225,227)";*/

      // if($type_data=='2')
   //              $list_gudang = $base->dbgetone("SELECT setup_value FROM global_setup WHERE setup_name = 'gudang_ip'");
   //          else
   //              $list_gudang = $base->dbgetone("SELECT setup_value FROM global_setup WHERE setup_name = 'gudang_op'");


      //B: diganti gudang nya jadi per penjamin :D
      // if($ifirm_id)
      //   $list_gudang = $base->dbGetOne("SELECT kode_gk FROM insurance_firm WHERE ifirm_id = ".$ifirm_id);
      // else
        $list_gudang = $base->dbGetOne("SELECT setup_value FROM global_setup WHERE setup_name='gudang_op'");
      //E: diganti gudang nya jadi per penjamin :D

            if($list_gudang=='') $list_gudang = 0;
            $list_gudang = str_replace(";",",",$list_gudang);

            $addGudang = " AND kode_otoritas_d IN (".$list_gudang.")";

      
      $sqlapt = "SELECT otoritas_d,kode_otoritas_d FROM mst_otoritas_d 
                 WHERE is_apotek = '1' {$addGudang} AND is_show is true ORDER BY kode_otoritas_d asc";
    }
    
    $resapt = $base->dbquery($sqlapt);
    $dis=' refreshItem();';
    
    $dept_id = $base->dbGetOne("SELECT current_dept_nr FROM regpatient WHERE regpid=".$regpid); 
    if($dept_id == 8)
      $kode_gk = 79;

    $firm_bpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs'");
    $firm_inhealth = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_inhealth'");
    $gk_bpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'kode_gk_bpjs'");
    $gk_inhealth = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'kode_gk_inhealth'");
    $firm = $base->dbGetOne("SELECT ifirm_id FROM regpatient WHERE regpid = $regpid");

    if ( $firm == $firm_bpjs )
      $kode_gk = $gk_bpjs;
    else if ( $firm == $firm_inhealth )
      $kode_gk = $gk_inhealth;
    
    $cbruang = $resapt->getMenu2('kode_gk',$kode_gk,false,false,0,'class="textbox" id="kode_gk" onchange="'.$dis.'"');
    
    $tpl->assign(array(
      'simpan_data'   => $base->getLang('Simpan'),
      'Tutup'         => $base->getLang('Tutup'),
      'VRUANG'        => $cbruang,
      'VRESEP_MANUAL' => $resep_manual
    ));
    //  <(^_^<) end header (>^_^)>
        
    $this->tpl   = $tpl;
  } /*}}}*/
  
   function sub_resep_daily_editedadam($base)/*{{{*/
  {
     
        $tpl = $base->_get_tpl('ddose_list.html');
    #$base->db->debug = true;
        $pid    = $this->get_var('pid');
        $regpid   = $this->get_var('regpid');
        $id_resep   = $this->get_var('id_resep');
        $kode_gk  = $this->get_var('kode_gk');
      $nores    = $this->get_var('nores');
    $vtgl_beri  = $this->get_var('tgl_beri');
        $type_data  = $this->get_var('type_data',2); //ini hardcode ke 2 karena koding daily & resep elektronik dah dipisahin
        $from       = $this->get_var('from');
        
    $tambahan_kasir = $this->get_var('tambahan_kasir');
    if($this->is_orderable($base,$regpid)==false && $tambahan_kasir != 'yes')
    {
      $tpl->assign('VMSG','<h1><center><br><br><font color=red>Input Resep Elektronik Ditolak Sistem. Note : Pasien Telah Tutup Kunjungan.</font><br><br></center></h1>');  
      $tpl->assign(array(
      'VDISPLAY' => 'style="display:none"',
      'HIDE'     => 'display: none;',
      'DISABLE1' => 'onload="return disable_form(document.all);"',
      'DISABLE'  => 'disabled'
            ));
    }
    else
    {
      $tpl->assign(array(
      'VMSG'     => '',
      'VDISPLAY' => '',
      'DISABLE1' => '',
      'DISABLE'  => ''
            ));
    }
    
    if(empty($id_resep)){
      if(empty($nores)){
        $nores = $this->_create_daily_nores($base, date('d-m-Y'));    
      }
      if(empty($vtgl_beri)){
        $vtgl_beri= $this->get_var('tgl_beri',date('d-m-Y'));
      }
    }else{
      $nores    = $base->dbGetOne("SELECT no_resep FROM transaksi_daily WHERE kode_trans='".$id_resep."'");     
      $vtgl_beri = $base->dbGetOne("SELECT to_char(tgl_resep,'DD-MM-YYYY') FROM transaksi_daily WHERE kode_trans='".$id_resep."'");
    }
                
        //cbdokter--------------
    $sqldok = "SELECT nama,pid FROM list_dokter";
        $resdok = $base->dbquery($sqldok);
    $dok_id = trim($this->get_var('dr_id'))!=''?$this->get_var('dr_id'):$base->dbGetOne("SELECT doctor_id  FROM regpatient WHERE regpid='$regpid'");
    $cbdok  =  $resdok->getMenu2('dr_id',$dok_id,false,false,0,' class="textbox" id="dr_id" ');
    
        
        
        $cb_signa = $base->dbQuery("(SELECT 'Lain-lain' AS sdesc, '' AS scode) UNION ALL (SELECT sdesc, scode FROM signa WHERE type=1)");
  
      $signa  = "<select id='signa[]' name='signa[]'>";
        while(!$cb_signa->EOF)
    {
        $signa .= "<option value='".$cb_signa->fields['scode']."'>".$cb_signa->fields['sdesc']."</option>";
      $cb_signa->movenext();
        }
    
        $signa .= "</select>";
        
        $tpl->assign(array(
            'VPASIEN'     => $base->dbGetOne("SELECT (name_real||' '||coalesce(name_marga,'')) || '  [ ' ||EXTRACT(year from AGE(NOW(), date_birth)) || 'Tahun ]' AS nama  FROM person WHERE pid='$pid'"),
        'VREGPIDNEW'  => $base->dbGetOne("SELECT no_reg FROM regpatient WHERE regpid='$regpid'"),
            'VNORES'      => $nores,
            'VDOK'        => $cbdok,
            'VTGL_BERI'   => $vtgl_beri,
        'ID_RESEP'    => $id_resep,
            'REGPID'      => $regpid,
        'PID'       => $pid,
        'KODE_GK'   => $kode_gk,
        'FROM'      => 'resep',
        'SID'     => MYSID,
            'VTYPE_DATA'    => $type_data,
            'VRESEP_MANUAL' => "",
            'VCB_SIGNA'     => $signa,
            'VFROM'         => $from
        ));
        
    $tpl->assign(array(
    'PASIEN'    => $base->getlang('Nama Pasien'),
        'NOREG'     => $base->getlang('No Registrasi'),
        'DOK'       => $base->getLang('Dokter'),
        'NORES'     => $base->getLang('No Kode Resep'),
        'RUANG'     => $base->getLang('Ruangan Pemakaian Obat dan Alkes'),
        'TGL_BERI'  => $base->getLang('Tgl Pemberian'),
    
    'List_Resep_Daily'  => $base->getLang('List resep daily'),
        'No'        => $base->getLang('No'),
    'Kode_Item'     => $base->getLang('Kode Obat'),
        'Nama_Item'     => $base->getLang('Nama Obat'),
    'Stok_Apotek'   => $base->getLang('Stok Apotek'),
        'tgl_pemberian_obat'=> $base->getLang('Tanggal Beri'),     
    'Pemakaian_Obat'  => $base->getLang('Jumlah Obat'), 
        'Qty'         => $base->getLang('QTY'),
    'Satuan'      => $base->getLang('SAT'),
    'Jumlah_Hari'     => $base->getLang('Jumlah Hari'),    
    'Total_Jumlah'    => $base->getLang('Total Jml Obat'),
    'Dosis'       => $base->getLang('Dosis'),
    'Signa'       => $base->getLang('Signa'),
    'Jumlah_Diberi'   => $base->getLang('Jml Obat Diberi'),
    'Status'      => $base->getLang('Status'),
    'Fungsi'      => $base->getLang('&nbsp;&nbsp;Fungsi&nbsp;&nbsp;'), 

    ));

        
        //list tabel
        $tpl->defineDynamicBlock('row');
        if(empty($id_resep)){
            $tpl->assign('row','');
        }else{
      $sqld = "SELECT td.kode_trans, td.tgl_resep, td.no_resep, td.kode_dr, td.nama_user,td.kode_gk
                          , f.kode_brg, f.banyak, f.nama_barang, f.kode_satuan, f.duration, f.status, f.signa, f.dosis
                          , SUM(COALESCE(b.banyak,0)) as diberi
                  ,sg.sdesc, sg.scode, td.resep_manual
                       FROM transaksi_daily td 
                          JOIN transaksi_daily_d f ON (td.kode_trans = f.kode_trans)
                          LEFT JOIN transaksi a ON (a.kode_trans_daily=td.kode_trans)
                          LEFT JOIN transaksi_d b ON (b.kode_brg=f.kode_brg AND a.kode_trans = b.kode_trans)
                  LEFT JOIN signa sg ON ( f.signa=sg.scode AND sg.type=1)
                        WHERE td.noreg=$regpid
                          AND td.kode_trans = '$id_resep'
                        GROUP BY td.kode_trans, td.tgl_resep, td.no_resep, td.kode_dr, td.nama_user,td.kode_gk,sg.sdesc
                          , f.kode_brg, f.banyak, f.nama_barang, f.kode_satuan, f.duration, f.status, f.signa, f.dosis, td.resep_manual, sg.scode";
      #echo "<pre>$sqld </pre>";  
      $rs = $base->dbquery($sqld);
      $kode_gk      = $rs->fields['kode_gk'];
            $resep_manual = $rs->fields['resep_manual'];
      while (!$rs->EOF)
      {
        $ceksubstr = substr($rs->fields['banyak'],-3);
        $signafree =$rs->fields['signa'];
        if($ceksubstr=='.00') $jumlah = @intval($rs->fields['banyak']); else $jumlah = $rs->fields['banyak'];
            $tpl->assignDynamic('row',array(
        'kode_brg'    => $rs->fields['kode_brg'],
        'nama_brg'    => $rs->fields['nama_barang'],
        'kode_satuan' => $rs->fields['kode_satuan'],
        'jumlah'    => $jumlah,
        'hari'      => @intval($rs->fields['duration']),
        'diberi'    => @intval($rs->fields['diberi']), //$vdiberi,
        'status'    => ($rs->fields['status']=='-')? '' : $rs->fields['status'],
        'signa'     => $rs->fields['signa'],
        'dosis'     => $rs->fields['dosis'],
        'SIGNAFREE'   => (is_null($rs->fields['scode']))?$rs->fields['signa']:'',
                'VKODE_BENBRG'  => $rs->fields['kode_benbrg'],
        ));
        $tpl->parseConcatDynamic('row');
        $rs->moveNext();
            }
    }
    
        //footer list
      //cbapotek--------------
    if(!empty($id_resep))
    {
      $sqlapt = "SELECT otoritas_d,kode_otoritas_d FROM mst_otoritas_d 
                   WHERE is_apotek = '1' and kode_otoritas_d = $kode_gk AND is_show is true ORDER BY otoritas_d asc";
          $resapt = $base->dbquery($sqlapt);
    }
    else
    {
            if($type_data=='2')
                $addGudang = " AND kode_otoritas_d IN (78,79)";
            else
                $addGudang = " AND kode_otoritas_d IN (77,87)";
                
      $sqlapt = "SELECT otoritas_d,kode_otoritas_d FROM mst_otoritas_d 
                       WHERE is_apotek = '1' {$addGudang} AND is_show is true ORDER BY kode_otoritas_d asc";
      }
    $resapt = $base->dbquery($sqlapt);
    $dis=' refreshItem();';
    
    $dept_id = $base->dbGetOne("SELECT current_dept_nr FROM regpatient WHERE regpid=".$regpid); 
    if($dept_id == 8)
      $kode_gk = 79;
    
    $cbruang = $resapt->getMenu2('kode_gk',$kode_gk,false,false,0,'class="textbox" id="kode_gk" onchange="'.$dis.'"');
    
        $tpl->assign(array(
        'simpan_data'   => $base->getLang('Simpan'),
        'Tutup'         => $base->getLang('Tutup'),
    'VRUANG'      => $cbruang,
        'VRESEP_MANUAL' => $resep_manual
        ));
        //  <(^_^<) end header (>^_^)>
        
        $this->tpl   = $tpl;
    } /*}}}*/
  
  function _create_daily_nores($base, $tgl)/*{{{*/
  {
        if(!$tgl) $tgl = date('d-m-Y');
    $xtgl = explode("-",$tgl);
    $xtgl = $xtgl[2].$xtgl[1].$xtgl[0];
    $pranores = "DD".$xtgl;
        $ceknores = $base->dbGetOne("SELECT count(no_resep) as JML FROM transaksi_daily where upper(no_resep) like upper('$pranores%%')");
        if($ceknores==''){
            $nores = $pranores."0001"; 
        }else{
            $lastdata   = $base->dbGetOne("SELECT no_resep FROM transaksi_daily where upper(no_resep) like upper('$pranores%%') order by no_resep desc");
            $subnores   = substr($lastdata,-4);
            $ppnores    = $subnores+1;
            $nores      = $pranores.str_pad($ppnores,4,'0',STR_PAD_LEFT);
        }
        return $nores;
    } /*}}}*/
  
 function sub_popup_barang_all($base)/*{{{*/
    {
    //$base->db->debug = true;
    $tpl = $base->_get_tpl('ddose_select_obat.html');
    $tpl->defineDynamicBlock('row');
    
    $keyw     = $this->get_var('keyw');
    $is_log   = $this->get_var('is_log');
    $btncari  = $this->get_var('button');
    $kode_gk  = $this->get_var('kode_gk');
    if(empty($kode_gk)){ echo "Ruangan harus dipilih"; die(); }
    $regpid   = $this->get_var('regpid');
    
    $tpl->assign(array(
    'TITLE'        => $base->getLang('Select Item'),
    'Nama Item'    => $base->getLang('Nama Item'),
    'IS_LOG'       => $is_log,
    'VKEYW'        => $keyw,
    'Search'       => $base->getLang('Search'),      
    'Satuan'       => $base->getLang('Satuan'),
    'Action'       => $base->getLang('Action'),
    'Pilih'        => $base->getLang('Pilih'),
    'Tutup'        => $base->getLang('Tutup'),
    'kode_gk'      => $kode_gk,
        'regpid'       => $regpid,
    'SID'      => MYSID,
    ));
    
    if(empty($btncari))
    {
            $tpl->assign('VDISPLAY_LIST','none'); 
            $tpl->assign('row','<tr><td align="left" colspan="3"></td></tr>');
            $tpl->assign('PREVNEXT','&nbsp;');            
        }
    else
    {   
      $tpl->assign('VDISPLAY_LIST',''); 
      if($is_log=='t')
        $addJOIN = "ff.is_log='t'";
      else
        $addJOIN = "(ff.is_log='f' OR ff.is_log IS NULL)";
          
      $sql = "SELECT aa.kode_brg, cc.nama_brg, cc.kode_satuan, cc.kode_benbrg, sum(aa.vol*gg.isikecil) as sisa, hp.selling AS harga
          FROM gl_transdetail aa
          INNER JOIN mst_barang cc ON (aa.kode_brg=cc.kode_brg
          AND (UPPER(cc.kode_brg) LIKE UPPER('%".trim($keyw)."%') OR UPPER(cc.nama_brg) LIKE UPPER('%".trim($keyw)."%')) )
          INNER JOIN mst_kel_brg ee ON (ee.kel_brg=cc.kel_brg AND ee.coa_inv=aa.coaid)
          INNER JOIN mst_golongan ff ON(cc.kode_golbrg=ff.kode_golongan AND {$addJOIN})
          INNER JOIN barang_satuan gg ON aa.kode_brg=gg.kode_brg and aa.kode_satuan=gg.kode_satuan
                    LEFT JOIN mst_harga_perusahaan hp ON(hp.kode_brg=aa.kode_brg AND hp.hcid=0 AND hp.fgid=1)
          WHERE 1=1
            AND aa.kode_gk={$kode_gk}
            AND aa.kode_brg IS NOT NULL AND aa.kode_gk IS NOT NULL AND aa.vol IS NOT NULL 
            AND aa.reff_date IS NOT NULL AND aa.kode_satuan IS NOT NULL
            AND aa.gttid IS NOT NULL
          GROUP BY aa.kode_brg, cc.nama_brg, cc.kode_satuan, hp.selling
          ORDER BY cc.nama_brg 
            ";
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
  
      if ($rs->EOF) 
      {
        $tpl->assign('row',"<tr><td colspan='16'>".$base->getLang('Data tidak ditemukan')."</td></tr>");
      }
      else
      {
      
        $no=1*$arr['row']*$base->kcfg['maxnum'];
        $id=0;
        while (!$rs->EOF)
        {
          $tpl->assignDynamic('row',array(
          'VID'          => $id++,
          'VNO'          => ++$no,
          'VITEM'        => $rs->fields['nama_brg'],
          'VSAT'         => $rs->fields['kode_satuan'],
          'VKODE_SAT'    => $rs->fields['kode_satuan'],
          'VKODE_BRG'    => $rs->fields['kode_brg'],
          'VVOL'         => $rs->fields['sisa'],
                    'VHARGA'       => $rs->fields['harga'],
                    'VKODE_BENBRG' => $rs->fields['kode_benbrg'],
          ));
          $tpl->parseConcatDynamic('row');
          $rs->movenext();
        }
       }
     }
       $this->tpl = $tpl;
  } /*}}}*/ 
  function sub_load_stok_apotek($base)/*{{{*/
    {
      //if($this->S['userdata']->pid==1) $base->db->debug = true;
        $kode_brg    = $this->get_var('kode_brg');
    $kode_gk   = $this->get_var('kode_gk');
    $kode_satuan = $this->get_var('kode_satuan');

    $kode_satuan = $base->dbGetOne("SELECT kode_satuan FROM mst_barang WHERE kode_brg='$kode_brg' ");

    $tgl     = date('Y-m-d');
    // $sql         = "select COALESCE( get_item_qty('".$kode_brg."',".$kode_gk.",'".$kode_satuan."','".$tgl."',false),0) as qty";
    # myTask : alergi obat pasien
    # $sql         = "SELECT COALESCE(get_item_qty_new('$kode_brg', $kode_gk, '$kode_satuan', '$tgl', FALSE), 0) AS qty";
    $sql         = "SELECT SUM(aa.vol) AS qty 
                    FROM inventory_daily aa 
                    WHERE aa.kode_gk = $kode_gk AND aa.kode_brg = '$kode_brg' AND aa.kode_satuan = '$kode_satuan'
                    AND date(aa.reff_date) >= date(NOW())";
    $rs_apotek   = $base->dbquery($sql);
      $sql         = "select COALESCE( get_item_qty_new('".$kode_brg."',".$kode_gk.",'".$kode_satuan."','".$tgl."',true),0) as qty";
    $rs_all      = $base->dbquery($sql);
        
        $data        = array();
    $data[]      = round($rs_apotek->fields['qty'],2);
        $data[]      = round($rs_all->fields['qty'],2);
    $data[]      = $kode_satuan;
        
        $data = json_encode($data);
        
        die($data);
    } /*}}}*/ 
    
    function sub_cek_stok_min_ruangan($base)/*{{{*/
    {
        //$base->db->debug = true;
        $kode_brg    = $this->get_var('kode_brg');
    $kode_gk   = $this->get_var('kode_gk');
    $kode_satuan = $this->get_var('kode_satuan');
        $sql ="select a.nama_brg,coalesce(b.stok_min,'0') as min, coalesce(b.stok_max,'0') as max, a.kode_brg, a.kode_satuan
                ,(SELECT COALESCE(x.otoritas_d,'xxx') FROM mst_otoritas_d x WHERE x.kode_otoritas_d=".$kode_gk." )as gudang
                from mst_barang a
                left join mst_setup_minimal b on a.kode_brg=b.kode_brg and b.kode_gk=".$kode_gk."
                where is_aktif='t' AND a.kode_brg='".$kode_brg."' and a.kode_satuan='".$kode_satuan."'";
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
    
  function sub_load_dosis($base)/*{{{*/
    {
    $dosisnya = $this->get_var('dosis','');
        $sql = "SELECT sdesc,scode FROM signa WHERE type=0 order by sdesc asc";
        $res = $base->dbquery($sql);
    
        $kls  = "<select id='dosis[]' name='dosis[]' class='dosis'>";
    $kls .= "<option value='' selected='selected'>&nbsp;</option>";
        while(!$res->EOF)
    {
        $kls .= "<option value='".$res->fields['scode']."' ";
      if($res->fields['scode']==$dosisnya) $kls .= 'selected'; 
      $kls .= ">".$res->fields['sdesc']."</option>";
      $res->movenext();
        }
        $kls .= "</select>";
        die($kls);
    } /*}}}*/ 

    function sub_load_stok_apotek_ranap($base)/*{{{*/
    {
        $kode_brg    = $this->get_var('kode_brg');
    $kode_gk   = $this->get_var('kode_gk');
    $kode_satuan = $this->get_var('kode_satuan');
    $tgl     = date('Y-m-d');
    $sql = "SELECT COALESCE( get_item_qty_new('".$kode_brg."',".$kode_gk.",'".$kode_satuan."','".$tgl."',false),0) AS qty";
    $res = $base->dbquery($sql);
    $qty = $res->fields['qty']."<input type='hidden' name='qty_apotek[]' id='qty_apotek[]' class='qty_apoteknya' value='".round($res->fields['qty'],2)."' />";
        die($qty);
    } /*}}}*/ 

    function sub_load_signa($base)/*{{{*/
    {
    $signanya = $this->get_var('signa','');
    
        $sql = "SELECT sdesc,scode FROM signa WHERE type=1 order by sdesc asc";
      $res = $base->dbquery($sql);
        $select_def = ($signanya=='')?'selected="selected"':'';
      $kls  = "<select id='signa[]' name='signa[]' class='signa'>";
    $kls .= "<option value='' $select_def>Lain-Lain</option>";
        while(!$res->EOF)
    {
        $kls .= "<option value='".$res->fields['scode']."' ";
      if($res->fields['scode']==$signanya) 
      {
        $kls .= 'selected';
        $j++;
      } 
      $kls .= ">".$res->fields['sdesc']."</option>";
      $res->movenext();
        }
    
        $kls .= "</select>";
        die($kls);
    } /*}}}*/ 
  
  function sub_cek_tarif($base)/*{{{*/
    {
    //NB : pengecekan obat tidak dijamin pada saat insert di jquery
    $regpid      = $this->get_var('regpid'); if(!$regpid) die("Regpid kosong");
    $kode_brg    = $this->get_var('kode_brg');   
    $kode_satuan = $this->get_var('kode_satuan');
    
    $sqlpat      = "select * from regpatient where regpid = $regpid";
    $respat      = $base->dbquery($sqlpat);
    $ifirmid     = $respat->fields['ifirm_id'];
    $rawat_inap  = $respat->fields['is_inpatient'];
    
    //cari kelasnya dan fgidnya
    if(($ifirmid)&&($ifirmid!="")&&($ifirmid!=null)&&(!empty($ifirmid))){
      //cek ifirm id jika ada atau tidakditemukan atau kosong atau habis kontrak
      $sql = "select count(*) from insurance_firm where ifirm_id = $ifirmid and end_date > now()";
      $jml = $base->dbGetOne($sql);
      if(($ifirmid!= 0)&&($jml>0))
      {
        //pasien dijamin
        $sqlk = "select d.hcid
            from regpatient a, hotel_bed b, hotel_room c, hotel_class d
            where a.current_bed_nr = b.hbid and
                b.hrid = c.hrid and
                c.hcid = d.hcid and
                a.regpid = $regpid";
        $hcid = $base->dbGetOne($sqlk);
        //cari grup perusahaan FGID nya, init 1 sbg standar group
        $sqlg = "select a.fgid from insurance_firm a, firm_group b where a.fgid=b.fgid and a.ifirm_id = $ifirmid";
        $fgid = $base->dbGetOne($sqlg);
        if(!$fgid) $fgid = 1;
      }
      else
      {
        //pasien kaga dijamin
        $fgid = 1;
        $hcid = 0;
      }
    }
    else
    {
      //pasien kaga dijamin
      $fgid = 1;
      $hcid = 0;
    }
    if(!$hcid) $hcid = 0;
    
    $kode_brg = str_replace(" ","",$kode_brg);
    $sqlhst  = "select COALESCE(selling,0) as harga_standar from mst_harga_perusahaan where fgid=1 and hcid=0 and trim(kode_brg) = trim('$kode_brg')";
    $harga_standar = $base->dbGetOne($sqlhst);
    if(!$harga_standar) $harga_standar = 0;
    $dtJSON[] = $harga_standar;
    
    $sqlhgk  = "select COALESCE(selling,0) as harga_asli from mst_harga_perusahaan where fgid=$fgid and hcid=$hcid and trim(kode_brg) = trim('$kode_brg')";
    $harga_asli = $base->dbGetOne($sqlhgk);
    if(!$harga_asli) $harga_asli = 0;
    $dtJSON[] = $harga_asli;
    
    die(json_encode($dtJSON));
    } /*}}}*/ 
  
  function sub_act_resep_elektronik($base)/*{{{*/
  {
    // if($_SESSION['userdata']->pid==1)$base->db->debug = true;

    # cek apakah pasien sudah discharge
    if ( intval($this->get_var('regpid')) )
    {
      $d = $base->dbQuery("SELECT bill_status, is_discharged, is_inpatient FROM regpatient WHERE regpid = " . $this->get_var('regpid'));
      if ( $d->fields['is_discharged'] == 't' )
      {
          die("<script language='javascript'>alert('Proses GAGAL ! Pasien sudah keluar, silakan muat ulang halaman untuk mengupdate data');window.close();</script>");
      }
      else if ( $d->fields['is_inpatient'] == 't' && $d->fields['bill_status'] == 2 )
      {
          die("<script language='javascript'>alert('Proses GAGAL ! Pasien sudah dikonfirmasi perawat, silakan muat ulang halaman untuk mengupdate data');window.close();</script>");
      }
    }
    else
    {
      die("<script language='javascript'>alert('Data pasien tidak valid, silakan muat ulang halaman');window.location.reload();</script>");
    }

    $kode_signa   = $this->get_var('kode_signa');
    //echo "DEBUG:::<pre>";print_r(explode('DD',strtoupper($kode_signa[0])));print_r($this->P);print_r($this->Q);echo "</pre>";die();
    
    //variabel input ::
    $is_tipe_udd  = $this->get_var('is_tipe_udd');
    $is_udd = $this->get_var('is_udd');
    $id_resep = $this->get_var('id_resep');
    $regpid   = $this->get_var('regpid');
    $pid    = $this->get_var('pid');
    $noreg_new  = $this->get_var('noreg_new');
    $nores_in = $this->get_var('nores_in');
    $dr_id    = $this->get_var('dr_id');
    $kode_gk  = $this->get_var('kode_gk');
    
    $xtgl_beri  = $this->get_var('tgl_beri');
    $xtgl_beri2 = explode("-",$xtgl_beri);
    $tgl_beri = $xtgl_beri2[2]."-".$xtgl_beri2[1]."-".$xtgl_beri2[0].' '.date('H:i:s');
  
    $ppid = $this->get_var('ppid');
    $kode_brg = $this->get_var('kode_brg');
    $tipe_harga = $this->get_var('tipe_harga');
    $harga_real = $this->get_var('harga_real');
    $harga_umum = $this->get_var('harga_umum');
    $nama_brg = $this->get_var('nama_brg');
    $qty_apotek = $this->get_var('qty_apotek');
    $jumlah   = $this->get_var('jumlah');
    $kode_satuan= $this->get_var('kode_satuan');
    $hari   = $this->get_var('hari');
    $total    = $this->get_var('total');
    $signa    = $this->get_var('signa');
    $signa_free = $this->get_var('signa_free');
    $diberi   = $this->get_var('diberi');
    $status   = $this->get_var('status');
    $from   = $this->get_var('from');
    $type_data  = $this->get_var('type_data');
    $resep_manual = $this->get_var('resep_manual');
    $is_draft   = $this->get_var('is_draft','f');
    $from       =  $this->get_var('from');
    $is_nurse       =  $this->get_var('is_nurse');
    # $dosis = $this->get_var('dosis_'); ini kayanya ga dipake ya
    $jml_iter       =  $this->get_var('jml_iter');

    # s : tambahan omni
    $randomId = $this->get_var('randomId','');
    $waktu_minum1 = $this->get_var('waktu_minum1','');
    $waktu_minum2 = $this->get_var('waktu_minum2','');
    $waktu_minum3 = $this->get_var('waktu_minum3','');
    $waktu_minum4 = $this->get_var('waktu_minum4','');
    $waktu_minum5 = $this->get_var('waktu_minum5','');
    $instruksi_tambahan = $this->get_var('instruksi_tambahan');
    $dosis_pakai = $this->get_var('dosis_pakai');
    $satuan_dosis = $this->get_var('satuan_obat');
    $waktu_minum_tambahan = $this->get_var('waktu_minum_tambahan');
    $durasi = $this->get_var('durasi');
    # e : tambahan omni

    $row_parent   = $this->get_var('row_parent');
    $is_racikan   = $this->get_var('is_racikan');
    $head_racikan = $this->get_var('head_racikan');
    $list_satuan = $this->get_var('list_satuan');
    $harga = $this->get_var('harga');
    $iter = $this->get_var('iter');
    $jm = $this->get_var('jm');

    $mode_stop = $this->get_var('mode_stop','');
    $is_cito   = $this->get_var('is_cito','f');
    $jns_resep   = $this->get_var('jns_resep', 'null');

    if ($type_data == '3' && $jns_resep == '2') $is_cito = 't';

    //untuk racikan khusus, krn bs ganti kode satuan pakai dan satuan std
    $racik_satuan = $this->get_var('racik_satuan',array());
    $satuan_pakai = $this->get_var('satuan_pakai',array());

    // PF-242218-penambahan_blocking_ketika_simpan_resep_jika_racikan_hanya_headernya_[AI] START
    # blocking racikan yang hanya headernya saja (tanpa anak racikan)
    if ( is_array($head_racikan) )
    {
      foreach ( $head_racikan as $idx => $val )
      {
        if ( $is_racikan[$idx] == 't' && $val == 't' )
        {
          if ( !isset($head_racikan[$idx+1]) || $is_racikan[$idx+1] != 't' || $head_racikan[$idx+1] != 'f' )
          {
            die("<script language='javascript'>alert('Proses GAGAL ! Racikan ".addslashes(htmlspecialchars($nama_brg[$idx]))." belum memiliki obat (anak racikan)');window.history.back();</script>");
          }
        }
      }
    }
    // PF-242218-penambahan_blocking_ketika_simpan_resep_jika_racikan_hanya_headernya_[AI] END

    $base->db->beginTrans();

    $data_detail_old = array();
    $psn_prshn = $base->dbGetOne("SELECT ifirm_id from regpatient where regpid='".$regpid."'");
    if ($id_resep == '')
    {
      //ceknores jika ada generate lag
      $ceknores = $base->dbGetOne("SELECT count(no_resep) as jml FROM transaksi_daily where upper(no_resep) = upper('".$nores_in."')");
      if($ceknores > 0)
      {       
        $nores_in = $this->_create_daily_nores($base, $xtgl_beri);
      }
      //init array insert
      $isi_tdaily['nama_pasien']    = $base->dbGetOne("SELECT (name_real||' '||coalesce(name_marga,'')) as nama FROM person WHERE pid='$pid'");
      $isi_tdaily['tanggal']        = $tgl_beri;
      $isi_tdaily['kode_dr']        = $dr_id;
      $isi_tdaily['total']          = 0;
      $isi_tdaily['noreg']          = $regpid;
      $isi_tdaily['kode_trans']     = $base->dbGetOne("SELECT nextval('public.transapotik_daily_seq') as tid");
      $isi_tdaily['kode_gk']        = $kode_gk;
      $isi_tdaily['no_resep']       = $nores_in;
      $isi_tdaily['nama_user']      = $base->dbGetOne("SELECT name_real from person where pid='".$_SESSION['userdata']->pid."'");
      $isi_tdaily['is_paid']        = 't';
      $isi_tdaily['is_paketrawat']  = 't';

      //$psn_prshn = $base->dbGetOne("SELECT ifirm_id from regpatient where regpid='".$regpid."'"); #Dipindah keatas

      $isi_tdaily['is_perusahaan']  = ($psn_prshn!="") ? 't' : 'f';
      $isi_tdaily['modify_id']      = $_SESSION['userdata']->pid;
      $isi_tdaily['create_id']      = $_SESSION['userdata']->pid;
      $isi_tdaily['modify_time']    = 'now()';
      $isi_tdaily['create_time']    = 'now()';
      $isi_tdaily['tgl_resep']      = $tgl_beri;
      $isi_tdaily['total_nett']     = 0;

      $tipe_admit = $this->get_admit_type($base,$regpid);

      $isi_tdaily['asal_pasien']    = ($tipe_admit == '0') ? 'RAWAT INAP' : 'RAWAT JALAN';
      $isi_tdaily['norm']           = $pid;
      $isi_tdaily['noreg_new']      = $noreg_new;
      $isi_tdaily['keterangan']     = '';
      $isi_tdaily['type_data']      = $type_data;
      $isi_tdaily['resep_manual']   = str_replace("'","`",$resep_manual);
      $isi_tdaily['jml_iter']       = $jml_iter;
      $isi_tdaily['is_cito']        = $is_cito;
      $isi_tdaily['jns_resep']      = $jns_resep;
      $isi_tdaily['is_nurse']       = $is_nurse;

      //udd rawin
      if ($is_udd == 't')
      {
        $isi_tdaily['jam_mulai'] = $this->get_var('jam_mulai');
      }
             
      if ( $from == 'newsoap' )
        $isi_tdaily['is_draft'] = 't';
      else
        $isi_tdaily['is_draft'] = $is_draft;
              
      # insert ke transaksi
      # $base->db->beginTrans();
      $sql_ft       = "SELECT * FROM transaksi_daily WHERE 1=2";
      $field_tdaily = $base->dbquery($sql_ft);
      $sql_insert   = $base->db->getInsertSQL($field_tdaily,$isi_tdaily);
      $ok           = $base->dbquery($sql_insert);
      $kodetransnya = $isi_tdaily['kode_trans'];
    }
    else
    {
      # edit resep
      $isi_tdaily['kode_dr']      = $dr_id;
      $isi_tdaily['kode_gk']      = $kode_gk;
      $isi_tdaily['modify_id']    = $_SESSION['userdata']->pid;
      $isi_tdaily['modify_time']  = 'now()';
      $isi_tdaily['tgl_resep']    = $tgl_beri;
      $isi_tdaily['resep_manual'] =  str_replace("'","`",$resep_manual);
      $isi_tdaily['is_cito']      = $is_cito;
      $isi_tdaily['jns_resep']      = $jns_resep;

      if ( $from == 'newsoap' )
        $isi_tdaily['is_draft'] = 't';
      else
        $isi_tdaily['is_draft'] = $is_draft;

			$sql_ft       = "SELECT * FROM transaksi_daily WHERE kode_trans='".$id_resep."'";
			$field_tdaily = $base->dbquery($sql_ft);    

			//Pengecekan saat proses edit, jika tujuan nya jadi temporary (is_draft=t), tapi ternyata resep sblm edit udh tidak temporary (sudah disimpan soap)
			if($isi_tdaily['is_draft'] == 't'){
				if($field_tdaily->fields['is_draft'] != 't'){
					die('<script language="javascript">
						alert(\'Gagal proses edit resep, Status Resep sudah dilakukan simpan SOAP !\');
						window.close();
					</script>');
				}
			}

      $sql_update   = $base->db->getUpdateSQL($field_tdaily,$isi_tdaily);
      $ok           = $base->dbquery($sql_update);

      $kodetransnya = $id_resep;

      $detail_old = $base->dbQuery("SELECT * FROM transaksi_daily_d WHERE kode_trans = $id_resep");

      while ( !$detail_old->EOF )
      {
        $data_detail_old[$detail_old->fields['kode_brg']] = array(
          'telah_diberi' => $detail_old->fields['telah_diberi'],
        );
        $detail_old->moveNext();
      }

      $user = $_SESSION['userdata']->pid;

      # INSERT BACKUP ANAK RACIKAN
      $base->dbQuery("INSERT INTO transaksi_daily_puyer_d_backup SELECT *, $user, 'now()', 'edit' FROM transaksi_daily_puyer_d WHERE kode_trans = $id_resep");

      # INSERT BACKUP DETAIL RESEP
      $base->dbQuery("INSERT INTO transaksi_daily_d_backup SELECT *, $user, 'now()', 'edit' FROM transaksi_daily_d WHERE kode_trans = $id_resep");

      # delete detail sebelumnya dan insert yg baru
      $base->dbQuery("DELETE FROM transaksi_daily_d WHERE kode_trans='".$id_resep."'");
    }

    $resep_manual       = htmlspecialchars($resep_manual);
    $resep_manual       = str_replace(array("\r", "\n"), "\\n", $resep_manual);
		$resep_manual 			= str_replace("'","`",$resep_manual);
    $resep_elektronik   = "";
    $resep_elektronik   = $resep_manual."\\n";
    $resep_elektronik  .= "Input Elektronik : \\n";
    $resep_elektronik  .= "----------------------------- \\n";
   
    $sql = "SELECT * FROM transaksi_daily_d WHERE 1=2";
    $rss = $base->dbquery($sql);

    $sql_puyer = "SELECT * FROM transaksi_daily_puyer_d WHERE 1=2";
    $rs_puyer = $base->dbquery($sql_puyer);
          
    if(!empty($this->P['kode_brg']))
    {
      $idx_jm = 0;
      $tot_resep_nonracik = $tot_resep_racik = 0;
      foreach($kode_brg as $k=>$v)
      {
        if(!$ok) break;

        $isi_tdaily_d = array();

        $tgl = date('Y-m-d');

        # if ( $status[$k] != 'STOP' )
        /* di edelweiss tidak melihat stok
        // if($this->S['userdata']->pid!=1){
        	if ( $mode_stop != 'yes' && $v != 'OBT00000' && $is_racikan[$k] != 't' )
		    {
		      $cek_stok   = $base->dbGetone("select COALESCE( get_item_qty('".$v."',".$kode_gk.",'".$kode_satuan[$k]."','".$tgl."',false),0) as qty");
		      $cek_stok   = round($cek_stok);

		      if($jumlah[$k] > $cek_stok ){
		          die('<script language="javascript">
		          alert(\''.$base->getLang('Persediaan obat '.$v.' tidak mencukupi !').'\');
		          history.back();
		          </script>');      
		      }
		    }
        // }
        */

        # init array insert
        $isi_tdaily_d['kode_brg']     = $v;
        $isi_tdaily_d['banyak']       = $jumlah[$k];
        $isi_tdaily_d['kode_trans']   = $kodetransnya;
        $isi_tdaily_d['kode_satuan']  = $kode_satuan[$k];
        $isi_tdaily_d['signa']        = (($signa[$k]=='') ? $signa_free[$k] : $signa[$k]);# .' '. $satuan_dosis[$k];
        $isi_tdaily_d['nama_barang']  = $nama_brg[$k];
        //$isi_tdaily_d['is_dijamin']   = ($tipe_harga[$k] == 'hargaumum' || $psn_prshn == "") ? 'f' : 't';
        $isi_tdaily_d['is_dijamin']   = ($psn_prshn == "") ? 'f' : 't';
        $isi_tdaily_d['harga_satuan'] = $harga[$k];
        $isi_tdaily_d['jumlah']       = 1;
        $isi_tdaily_d['status']       = '-';
        $isi_tdaily_d['ppid']         = $ppid[$k];  
        $isi_tdaily_d['medis_type']   = $is_racikan[$k] == 't' ? 'SD' : 'NC'; //HARDCODE SEMENTARA JIKA RACIKAN MAKA TYPE SD (RESEP D.T.D)

        if ($is_udd== 't')
        {
          if (strpos($jm[$idx_jm],'+') === false)
          {
            $isi_tdaily_d['tanggal_mulai']        = $isi_tdaily['tanggal'];
            $isi_tdaily_d['jam_mulai']    = $jm[$idx_jm];
          }
          else //jam_mulai di hari berikut, next day
          {
            $mytgl = new DateTime($isi_tdaily['tanggal']);
            $mytgl->modify('+1 day');
            $isi_tdaily_d['tanggal_mulai']        = $mytgl->format('Y-m-d');
            $isi_tdaily_d['jam_mulai']    = str_replace('+','',$jm[$idx_jm]);
          }
          if ($status[$k] == 'STOP')
          {
            $isi_tdaily_d['status']       = 2;
            $isi_tdaily_d['tanggal_stop'] = 'NOW()';
          }
          else
          {
            $isi_tdaily_d['status']       = 1;
            $isi_tdaily_d['tanggal_stop'] = null;
          }

          $isi_tdaily_d['is_tipe_udd'] = ($is_tipe_udd[$randomId[$k]] == '') ? 'f' : 't';
        }

        # s : baru omni 
        $waktu_minum = array();

        if ( $waktu_minum1[$randomId[$k]] ) array_push($waktu_minum, $waktu_minum1[$randomId[$k]]);
        if ( $waktu_minum2[$randomId[$k]] ) array_push($waktu_minum, $waktu_minum2[$randomId[$k]]);
        if ( $waktu_minum3[$randomId[$k]] ) array_push($waktu_minum, $waktu_minum3[$randomId[$k]]);
        if ( $waktu_minum4[$randomId[$k]] ) array_push($waktu_minum, $waktu_minum4[$randomId[$k]]);
        if ( $waktu_minum5[$randomId[$k]] ) array_push($waktu_minum, $waktu_minum5[$randomId[$k]]);

        $isi_tdaily_d['waktu_minum'] = implode(',',$waktu_minum);
        $isi_tdaily_d['peringatan'] = $instruksi_tambahan[$k];
        $isi_tdaily_d['dosis'] = $dosis_pakai[$k];
        $isi_tdaily_d['satuan_dosis'] = $satuan_dosis[$k];
        $isi_tdaily_d['waktu_minum_tambahan'] = $waktu_minum_tambahan[$k];
        $isi_tdaily_d['duration'] = $durasi[$k];
        # e : baru omni

        $simbol_r = "R/ ";

        if ($is_udd == 't')
        {
          if ($kode_signa[$k] == '') $kode_signa[$k] = $signa_free[$k];
          $sig = explode('DD', strtoupper($kode_signa[$k]));
          if ($isi_tdaily_d['duration'] > 0)
          {
            //hanya berlaku untuk yg bukan detail racikan
            if (($is_racikan[$k] != 't') || ($head_racikan[$k] == 't'))
            {
              if ($base->db->debug == true)
              {
                print_r($sig);echo $isi_tdaily_d['banyak']. " = ".floatval($sig[0])." * ".floatval($sig[1])." * ".$isi_tdaily_d['duration']."<br>";
              }
              if ($isi_tdaily_d['banyak'] == (floatval($sig[0]) * floatval($sig[1]) * $isi_tdaily_d['duration']))
              {
                if ($is_tipe_udd[$randomId[$k]] == 'checked')
                {
                  //jumlah per hari
                  $isi_tdaily_d['banyak'] = floatval($sig[0]) * floatval($sig[1]);
                  $isi_tdaily_d['jumlah_udd'] = floatval($sig[0]);
                  $isi_tdaily_d['dosis_udd'] = floatval($sig[1]);
                  $isi_tdaily_d['banyak_udd'] = $jumlah[$k];
                }
                else
                {
                  //nothing
                  $isi_tdaily_d['banyak'] = (floatval($sig[0]) * floatval($sig[1]) * $isi_tdaily_d['duration']);
                }

              }
              else
              {
                //jumlah per hari
                $isi_tdaily_d['banyak'] = $jumlah[$k];
                $isi_tdaily_d['jumlah_udd'] = floatval($sig[0]);
                $isi_tdaily_d['dosis_udd'] = floatval($sig[1]);
                $isi_tdaily_d['banyak_udd'] = $jumlah[$k];

              }
            }
          }
        }

        if($is_racikan[$k] == 't')
        {
          if($head_racikan[$k] == 't')
          {
            //khusus satuan pakai dan obat racikan
            if ($satuan_pakai[$randomId[$k]] != '')
            {
              $isi_tdaily_d['satuan_dosis'] = $satuan_pakai[$randomId[$k]];
            }

            if ($racik_satuan[$randomId[$k]] != '')
            {
              $isi_tdaily_d['kode_satuan'] = $racik_satuan[$randomId[$k]];
            }
            $isi_tdaily_d['kode_trans_d']= $base->dbgetOne("SELECT NEXTVAL('public.transapotik_daily_d_seq') as tdid");
            $kode_trans_d[$row_parent[$k]] = $isi_tdaily_d['kode_trans_d'];

            if ( count($data_detail_old) > 0 )
            {
              $isi_tdaily_d['telah_diberi'] = $data_detail_old[$isi_tdaily_d['kode_brg']]['telah_diberi'];
            }

            $sql_insert = $base->db->getInsertSQL($rss,$isi_tdaily_d);
            $ok  = $base->dbquery($sql_insert);
            $idx_jm++;
            $tot_resep_racik++;
          }
          else
          {
            $simbol_r = "    ";
            $tdaily_p_d['kode_trans']         = $kodetransnya;
            $tdaily_p_d['kode_trans_d']       = $kode_trans_d[$row_parent[$k]];
            $tdaily_p_d['kode_brg']           = $isi_tdaily_d['kode_brg'];
            $tdaily_p_d['banyak']             = $isi_tdaily_d['banyak'];
            $tdaily_p_d['jumlah']             = $isi_tdaily_d['jumlah'];
            $tdaily_p_d['kode_satuan']        = $isi_tdaily_d['kode_satuan'];
            $tdaily_p_d['nama_barang']        = $isi_tdaily_d['nama_barang'];
            $tdaily_p_d['harga_satuan']       = $isi_tdaily_d['harga_satuan'];
            $tdaily_p_d['kode_gk_obat_puyer'] = $kode_gk;
            $tdaily_p_d['kode_trans_d_pd']    = $base->dbgetOne("SELECT NEXTVAL('public.transapotik_daily_d_d_seq') as tdidd");
            $tdaily_p_d['list_satuan']        = $list_satuan[$k];
            
            $sql_insert = $base->db->getInsertSQL($rs_puyer,$tdaily_p_d);
            $ok  = $base->dbquery($sql_insert); 
          }
        }
        else
        {
          $isi_tdaily_d['kode_trans_d']= $base->dbgetOne("SELECT NEXTVAL('public.transapotik_daily_d_seq') as tdid");

          if ( count($data_detail_old) > 0 )
          {
            $isi_tdaily_d['telah_diberi'] = $data_detail_old[$isi_tdaily_d['kode_brg']]['telah_diberi'];
          }

          $sql_insert = $base->db->getInsertSQL($rss,$isi_tdaily_d);
          $ok  = $base->dbquery($sql_insert);       
          $idx_jm++;
          $tot_resep_nonracik++;
        }

        $resep_elektronik .= $simbol_r.htmlspecialchars($nama_brg[$k])." ".$kode_satuan[$k]." (".$this->romanNumerals(number_format($jumlah[$k])).") ".$isi_tdaily_d['signa']."\\n";
      }
    }
          
    if($ok && $from !== 'newsoap' && $id_resep == '')
    {
      $reco['regpid']       = $regpid;
      $reco['pid']          = $_SESSION['userdata']->pid;
      $reco['src']          = 'Dokter';
      $reco['description']  = 'Resep Dokter';
      $reco['create_id']    = $_SESSION['userdata']->pid;
      $reco['modify_id']    = $_SESSION['userdata']->pid;
      $reco['kode_trans']   = $kodetransnya;
      $sql = "SELECT * FROM note_patient WHERE 1=2";
      $rs  = $base->dbQuery($sql);
      $sqli = $base->db->getInsertSql($rs,$reco);
      $ok = $base->dbQuery($sqli);
    }

    if ( $id_resep != '' ) {
      $cek_pemberian = $base->dbGetOne("SELECT kode_trans 
                                        FROM transaksi_daily_d 
                                        WHERE kode_trans = $kodetransnya 
                                          AND status <> '2'
                                          AND (banyak*duration::integer) > coalesce(telah_diberi,0)");
    
      if($cek_pemberian == '') {
        $ok = $base->dbQuery("UPDATE transaksi_daily SET is_done='t' WHERE kode_trans = " . $kodetransnya);
        if ( $ok ) {
          $ok = $base->dbQuery("UPDATE note_patient SET is_closed='t' WHERE kode_trans = " . $kodetransnya);
        }

        if ( !$ok ) {
          $base->db->rollbackTrans();
          echo "<pre>";print_r($this->P);echo "</pre>";
          die;
        }
      }
    }

    if($base->db->debug==true)
    {
      echo "<pre>";print_r($this->P);echo "</pre>";
      $base->db->rollbackTrans();
      die('DEBUG sub_act_resep_elektronik');
    }
          
    if($ok)
    {
      $base->db->commitTrans();
    if($base->db->debug==true)
    {
      //die('DEBUG sub_act_resep_elektronik');
    }
      
      $info_resep = '';

      if($tot_resep_nonracik > 0)
        $info_resep = ' dengan '.$tot_resep_nonracik.' item';

      if($tot_resep_racik > 0)
        $info_resep = ' dan '.$tot_resep_nonracik.' racikan';

      # $this->sub_autoPrint($base,$kodetransnya);
      if($from=='soap')
      { 
        die('<script>
                alert("Resep'.$info_resep.' sudah disimpan !");
                window.opener.document.getElementById("textarea_2").value=\''.$resep_elektronik.'\';
                window.opener.document.getElementById("textarea_2").focus();
                window.opener.document.getElementById("tot_resep_racikan").value='.$tot_resep_racik.';
                window.opener.document.getElementById("tot_resep_nonracikan").value='.$tot_resep_nonracik.';
                window.opener.document.getElementById("textarea_2").focus();
                window.close();
             </script>');
      }
      else if ( $from == 'newsoap' )
      {
        die('<script>
                alert("Resep'.$info_resep.' sudah disimpan !");
                window.opener.PatientNotes.setvaluePrescription(\''.$resep_elektronik.'\', '.$kodetransnya.');
                window.close();
             </script>');
      }
      else if ( $from == 'radiologi' || in_array($from, array('operasi', 'CL', 'ESWL', 'Endoscopy', 'ED')) )
      {
        die('<script>
                alert("Resep berhasil disimpan !");
                window.close();
             </script>');
      }
      else
      {
        die('<script>window.opener.location.reload();window.close();</script>');
      }
    }
    else
    {
      $base->db->rollBackTrans();
      die("<script>alert('Data GAGAL Disimpan...');</script>");
    }

  }/*}}}*/
  
   function sub_cek_exist_trans($base)/*{{{*/
  {
      $kode_trans = $this->get_var('kode_trans');
        $kode_brg   = $this->get_var('kode_brg');  
      $jmldata = $base->dbGetOne(
        "SELECT count(*)
         FROM transaksi a,transaksi_d b
         WHERE a.kode_trans=b.kode_trans AND a.kode_trans_daily=$kode_trans");   
        die($jmldata);
    }/*}}}*/
  
   function sub_delete_exist_trans($base)/*{{{*/
    {
    
    #$base->db->debug = true;
    $regpid = $this->get_var('regpid');
    $pid  = $this->get_var('pid');
    $transid = $this->get_var('transid');
      
    $sqlu[] = "DELETE FROM transaksi_daily_d WHERE kode_trans=".$transid;
    $sqlu[] = "DELETE FROM transaksi_daily WHERE kode_trans=".$transid;
    $base->kcfg['soft_error'] = true;
    $base->db->beginTrans();
    foreach($sqlu as $k => $v)
    {
      $ok = $base->dbQuery($v);
      if(!$ok)
      {
        $base->db->rollBackTrans();
        $alert = "alert('Hapus Gagal kode resep: '".$kode_resep.");";
        break;
      }
    }       
    if($base->db->debug)
    {
      $base->db->rollBackTrans();
      die('END OF DEBUG');
    }
    
    if($ok)
      $base->db->commitTrans();     
      
    $base->kcfg['soft_error'] = false;
    die('<script language="javascript">'.$alert.'window.location.replace(\'?mod=patient_outpatient_resepe&page=consumable&regpid='.$regpid.'&pid='.$pid.'&'.MYSID.'\');</script>');
      
    }/*}}}*/

      function sub_searchLim($base) /*{{{*/
      {
	     // if($this->S['userdata']->pid == 1) $base->db->debug = 1;
        $q   = $this->get_var('q');
        $regpid = $this->get_var('regpid');
        $kode_gk = $this->get_var('kode_gk');
        $zat_aktif = $this->get_var('zat_aktif');
        $is_nurse = $this->get_var('is_nurse','f');

        $ifirm = $this->get_firm_id_by_reg($base, $regpid);

        $firm_bpjs           = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs'");
      	$ifirm_bpjstk        = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjstk'");
      	$ifirm_obat_bpjs     = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_obat_bpjs'");
      	$ifirm_obat_penjamin = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_obat_penjamin'");

      	$arr_bpjs     = explode(',', $ifirm_obat_bpjs);
      	$arr_bpjstk   = explode(',', $ifirm_bpjstk);
      	$arr_penjamin = explode(',', $ifirm_obat_penjamin);
 
        $addCond = '';
    	$jenisPasien = " AND p_umum IS TRUE";

    	if ($ifirm) {
      		$addCond .= " AND (jenis_penjamin IS NULL OR jenis_penjamin = 'umum' OR jenis_penjamin = '')";

      		if (in_array($ifirm, $arr_bpjs)) {
        		$jenisPasien = " AND p_bpjs IS TRUE";
      	   }elseif (in_array($ifirm, $arr_bpjstk)) {
            $jenisPasien = " AND (p_umum IS TRUE AND UPPER(b.lokasi) = 'FORNAS')";
          } elseif (in_array($ifirm, $arr_penjamin)) {
        		$jenisPasien = "";
      		}
    	}

    	$addCond .= " AND (kel_brg <> 'OBAT' OR (kel_brg = 'OBAT' $jenisPasien))";

        if($zat_aktif=='t'){
          $addZat = "AND komposisi IS NOT NULL AND komposisi <> '' AND lower(komposisi) LIKE lower('%$q%')";
        }
        else{
          $addZat = "AND lower(nama_brg) LIKE lower('%$q%')";
        }

        if($is_nurse == 't'){
          $addWhere = "WHERE kel_brg IN('ALAT KESEHATAN','KONSINYASI') ";
        }else{
          $addWhere = "WHERE kel_brg IN('OBAT', 'ALAT KESEHATAN', 'KONSINYASI', 'KEMOTERAPI', 'BAHAN MEDIS HABIS PAKAI', 'BAHAN OBAT', 'GAS MEDIS', 'LAIN-LAIN') ";
        }

        $sql = "SELECT kode_brg,CASE WHEN komposisi <> '' THEN nama_brg || ' [ <font color=red>' || replace(komposisi, ';', ',') || '</font>] ' ELSE nama_brg END as nama_brg 
		FROM mst_barang a
		LEFT JOIN mst_lokasi b ON a.kode_lokasi = b.kode_lokasi
                      $addWhere
                      AND is_aktif='t' $addZat $addCond
                ORDER BY CASE WHEN komposisi <> '' THEN nama_brg || ' [ <font color=red>' || replace(komposisi, ';', ',') || '</font>] ' ELSE nama_brg END";

        $rs  = $base->dbQuery($sql);
        while(!$rs->EOF)
        {    
          echo $rs->fields['nama_brg'].'|'.$rs->fields['kode_brg']."\n";
          $rs->moveNext();
        }

        die();

      }/*}}}*/

    	function sub_searchLim_20210211($base) /*{{{*/
        {
            $base->db->debug = true;

            $q   = $this->get_var('q');
            $regpid = $this->get_var('regpid');
            $kode_gk = $this->get_var('kode_gk');
	    $zat_aktif = $this->get_var('zat_aktif');

            $ifirm = $this->get_firm_id_by_reg($base, $regpid);

            $firm_bpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs'");
            $firm_inhealth = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_inhealth'");

            $addCond = " AND (jenis_penjamin is null OR jenis_penjamin = 'umum' OR jenis_penjamin = '') ";

            if ( $ifirm )
            {
              if ( $ifirm == $firm_bpjs )
                $addCond = " AND jenis_penjamin = 'bpjs' ";

              if ( $ifirm == $firm_inhealth )
                $addCond = " AND jenis_penjamin = 'inhealth' ";
	    }

	    if($zat_aktif=='t'){
                $addZat = "AND komposisi IS NOT NULL AND komposisi <> '' AND lower(komposisi) LIKE lower('%$q%')";
            }
            else{
                $addZat = "AND lower(nama_brg) LIKE lower('%$q%')";
            }
			
	    if($this->S['userdata']->pid==1){
		    		$sql_ = "SELECT a.kode_brg
                      , CASE WHEN c.komposisi <> '' THEN c.nama_brg || ' [ <font color=red>' || replace(c.komposisi, ';', ',') || '</font>] ' ELSE c.nama_brg END as nama_brg
                    FROM inventory_daily a
                      JOIN barang_satuan b ON (a.kode_brg=b.kode_brg AND a.kode_satuan=b.kode_satuan)
                      JOIN mst_barang c ON (c.kode_brg=a.kode_brg)
                    WHERE 1 = 1
                      AND c.kel_brg IN('OBAT', 'ALKES', 'ALKES KONSINYASI', 'OBAT KONSINYASI') 
                      --AND (lower(c.komposisi) LIKE lower('%$q%') OR lower(c.nama_brg) LIKE lower('%$q%'))
                      --AND a.kode_gk = $kode_gk AND DATE(a.reff_date) > DATE('NOW()')
                      --AND DATE(a.trans_date) <= DATE('NOW()') AND c.is_logistik = 'f'
                      AND c.is_aktif = 't' $addZat
                    --GROUP BY a.kode_brg, c.nama_brg, c.kode_satuan, c.satuan_dosis, c.komposisi
                    --HAVING SUM(a.vol * b.isikecil) <> 0
                    ORDER BY c.nama_brg";
				$sql = "SELECT kode_brg,CASE WHEN komposisi <> '' THEN nama_brg || ' [ <font color=red>' || replace(komposisi, ';', ',') || '</font>] ' ELSE nama_brg END as nama_brg 
					FROM mst_barang 
					WHERE kel_brg IN('OBAT', 'ALAT KESEHATAN', 'ALKES KONSINYASI', 'OBAT KONSINYASI', 'BAHAN MEDIS HABIS PAKAI', 'BAHAN OBAT', 'GAS MEDIS', 'LAIN-LAIN') 
						AND is_aktif='t' $addZat
						--AND lower(nama_brg) LIKE lower('%$q%')
						";
			}
			else{
				# query pencarian obat + pengecekan stok
				$sql_ = "SELECT a.kode_brg
                      , CASE WHEN c.komposisi <> '' THEN c.nama_brg || ' [ <font color=red>' || replace(c.komposisi, ';', ',') || '</font>] ' ELSE c.nama_brg END as nama_brg
                    FROM inventory_daily a
                      JOIN barang_satuan b ON (a.kode_brg=b.kode_brg AND a.kode_satuan=b.kode_satuan)
                      JOIN mst_barang c ON (c.kode_brg=a.kode_brg)
                    WHERE 1 = 1
                      AND c.kel_brg IN('OBAT', 'ALKES', 'ALKES KONSINYASI', 'OBAT KONSINYASI')
                      --AND (lower(c.komposisi) LIKE lower('%$q%') OR lower(c.nama_brg) LIKE lower('%$q%'))
                      --AND a.kode_gk = $kode_gk AND DATE(a.reff_date) > DATE('NOW()')
                      --AND DATE(a.trans_date) <= DATE('NOW()') AND c.is_logistik = 'f'
                      AND c.is_aktif = 't' $addZat
                    --GROUP BY a.kode_brg, c.nama_brg, c.kode_satuan, c.satuan_dosis, c.komposisi
                    --HAVING SUM(a.vol * b.isikecil) <> 0
                    ORDER BY c.nama_brg";

				$sql = "SELECT kode_brg,CASE WHEN komposisi <> '' THEN nama_brg || ' [ <font color=red>' || replace(komposisi, ';', ',') || '</font>] ' ELSE nama_brg END as nama_brg 
					FROM mst_barang 
					WHERE kel_brg IN('OBAT', 'ALAT KESEHATAN', 'ALKES KONSINYASI', 'OBAT KONSINYASI', 'BAHAN MEDIS HABIS PAKAI', 'BAHAN OBAT', 'GAS MEDIS', 'LAIN-LAIN') 
						AND is_aktif='t' $addZat
						--AND lower(nama_brg) LIKE lower('%$q%')
						";
						
	            $sql_14agustus2020 = "SELECT a.kode_brg
	                      , CASE WHEN c.komposisi <> '' THEN c.nama_brg || ' [ <font color=red>' || replace(c.komposisi, ';', ',') || '</font>] ' ELSE c.nama_brg END as nama_brg
	                    FROM inventory_daily a
	                      JOIN barang_satuan b ON (a.kode_brg=b.kode_brg AND a.kode_satuan=b.kode_satuan)
	                      JOIN mst_barang c ON (c.kode_brg=a.kode_brg)
	                    WHERE 1 = 1
	                      AND c.kel_brg IN('OBAT', 'ALKES', 'ALKES KONSINYASI', 'OBAT KONSINYASI') 
	                      AND (lower(c.komposisi) LIKE lower('%$q%') OR lower(c.nama_brg) LIKE lower('%$q%'))
	                      AND a.kode_gk = $kode_gk AND DATE(a.reff_date) > DATE('NOW()')
	                      AND DATE(a.trans_date) <= DATE('NOW()') AND c.is_logistik = 'f'
	                      AND c.is_aktif = 't'
	                    GROUP BY a.kode_brg, c.nama_brg, c.kode_satuan, c.satuan_dosis, c.komposisi
	                    --HAVING SUM(a.vol * b.isikecil) <> 0
	                    ORDER BY c.nama_brg";

				}
            $rs  = $base->dbQuery($sql);
    		while(!$rs->EOF)
    		{    
   		     //$pos =strpos(strtolower($rs->fields['nama_brg']), strtolower($q));  
    			//if ($pos!== false) {
  				  echo $rs->fields['nama_brg'].'|'.$rs->fields['kode_brg']."\n";				
		   	 //}
    			$rs->moveNext();
    		}
            
            die();
    		
        }/*}}}*/
        
        function sub_searchLim_14agustus2020($base) /*{{{*/
        {
          if($this->S['userdata']->pid==1) $base->db->debug= true;
            $q   = $this->get_var('q');
            $regpid = $this->get_var('regpid');
            $kode_gk = $this->get_var('kode_gk');

            $ifirm = $this->get_firm_id_by_reg($base, $regpid);

            $firm_bpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs'");
            $firm_inhealth = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_inhealth'");

            $addCond = " AND (jenis_penjamin is null OR jenis_penjamin = 'umum' OR jenis_penjamin = '') ";

            if ( $ifirm )
            {
              if ( $ifirm == $firm_bpjs )
                $addCond = " AND jenis_penjamin = 'bpjs' ";

              if ( $ifirm == $firm_inhealth )
                $addCond = " AND jenis_penjamin = 'inhealth' ";
            }
      
        # nyobaan pake pengecekan stok
        /*$sql = "SELECT kode_brg
                , CASE WHEN komposisi <> '' THEN nama_brg || ' [ <font color=red>' || replace(komposisi, ';', ',') || '</font>] ' ELSE nama_brg END as nama_brg
          FROM mst_barang 
          WHERE kel_brg IN('OBAT', 'ALKES', 'ALKES KONSINYASI', 'OBAT KONSINYASI') 
            AND is_aktif='t' 
            
            AND (lower(komposisi) LIKE lower('%$q%') OR lower(nama_brg) LIKE lower('%$q%'))";*/

            # query pencarian obat + pengecekan stok
            $sql = "SELECT a.kode_brg
                      , CASE WHEN c.komposisi <> '' THEN c.nama_brg || ' [ <font color=red>' || replace(c.komposisi, ';', ',') || '</font>] ' ELSE c.nama_brg END as nama_brg
                    FROM inventory_daily a
                      JOIN barang_satuan b ON (a.kode_brg=b.kode_brg AND a.kode_satuan=b.kode_satuan)
                      JOIN mst_barang c ON (c.kode_brg=a.kode_brg)
                    WHERE 1 = 1
                      AND c.kel_brg IN('OBAT', 'ALKES', 'ALKES KONSINYASI', 'OBAT KONSINYASI') 
                      AND (lower(c.komposisi) LIKE lower('%$q%') OR lower(c.nama_brg) LIKE lower('%$q%'))
                      AND a.kode_gk = $kode_gk AND DATE(a.reff_date) > DATE('NOW()')
                      AND DATE(a.trans_date) <= DATE('NOW()') AND c.is_logistik = 'f'
                      AND c.is_aktif = 't'
                    GROUP BY a.kode_brg, c.nama_brg, c.kode_satuan, c.satuan_dosis, c.komposisi
                    --HAVING SUM(a.vol * b.isikecil) <> 0
                    ORDER BY c.nama_brg";
            
            $rs  = $base->dbQuery($sql);
        while(!$rs->EOF)
        {    
           //$pos =strpos(strtolower($rs->fields['nama_brg']), strtolower($q));  
          //if ($pos!== false) {
            echo $rs->fields['nama_brg'].'|'.$rs->fields['kode_brg']."\n";        
         //}
          $rs->moveNext();
        }
            
            die();
        
        }/*}}}*/
       
  function sub_searchSigna($base) /*{{{*/
        {
            $q   = $this->get_var('q');
  //    $sqS = "SELECT scode,sdesc FROM signa WHERE type=1 ORDER BY UPPER(scode)";
  // $rS = $base->dbQuery($sqS);
        $sql = "SELECT scode, sdesc FROM signa WHERE type=1 AND (lower(scode) LIKE lower('$q%') OR lower(sdesc) LIKE lower('$q%'))";
        $rs  = $base->dbQuery($sql);
        while(!$rs->EOF)
        {    
           //$pos =strpos(strtolower($rs->fields['nama_brg']), strtolower($q));  
          //if ($pos!== false) {
            echo $rs->fields['sdesc'].'|'.$rs->fields['scode']."\n";        
         //}
          $rs->moveNext();
        }
            
            die();
        
        }/*}}}*/
 
        function sub_getItemReuse($base){
          $kode_reuse = $this->get_var('kode_reuse');
        
          $pid = $this->get_var('pid'); # myTask : alergi obat pasien
          $regpid = $this->get_var('regpid'); # myTask : alergi obat pasien

          $periode_date = $this->_get_tanggal_periode_tarif($base,$regpid,'now()');
          $fgid = $this->get_patient_fgid($base,$regpid);
          $hcid = $this->get_patient_default_hcid($base,$regpid);

         $sql = "SELECT a.kode_brg, a.nama_barang, kode_reuse, c.selling AS harga, 
                  1 as jumlah, a.kode_satuan,  
                  CASE WHEN b.satuan_dosis ISNULL OR b.satuan_dosis='' THEN b.kode_satuan ELSE b.kode_satuan || ':::' ||  b.satuan_dosis END AS list_satuan 
                  FROM reuse_brg a 
                  LEFT JOIN mst_barang b ON a.kode_brg = b.kode_brg
                  LEFT JOIN (SELECT * 
                    FROM mst_harga_perusahaan 
                    where  periode_start < 'now()' and is_active ='t'
                    ORDER BY periode_start DESC) c ON(a.kode_brg=c.kode_brg AND c.hcid=".$hcid." AND c.fgid=".$fgid.")
                  WHERE a.kode_reuse = '$kode_reuse' AND a.status = '1'";

          $rs  = $base->dbQuery($sql);
          
          $dtJSON = array();
          if($rs->EOF)
          {
            $dtJSON[] = array('status'=>'0','is_fornas'=>'null');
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

          die(json_encode($dtJSON));
        }

        function sub_getItem($base)/*{{{*/
        {
        //  if($this->S['userdata']->pid==1) $base->db->debug = true;
            $kode_brg = $this->get_var('kode_brg');
            $regpid = $this->get_var('regpid');
            
            $pid = $this->get_var('pid'); # myTask : alergi obat pasien
   
            $periode_date = $this->_get_tanggal_periode_tarif($base,$regpid,'now()');
            $fgid = $this->get_patient_fgid($base,$regpid);
            $hcid = $this->get_patient_default_hcid($base,$regpid);
   
            $sql ="SELECT (CASE WHEN a.keterangan_dosis <> '' THEN a.nama_brg || '___' || a.keterangan_dosis ELSE a.nama_brg END) as nama_brg
                        , a.kode_brg, a.kode_satuan, a.komposisi AS zat_aktif, c.sdesc AS zat_aktif2, b.selling AS harga, COALESCE(a.dosis,'') AS dosis
                        , CASE WHEN a.satuan_dosis ISNULL OR a.satuan_dosis='' THEN a.kode_satuan ELSE a.kode_satuan || ':::' ||  a.satuan_dosis END AS list_satuan
                        , (CASE WHEN a.is_askes = 't' OR a.kode_lokasi = '12001' THEN 't' ELSE 'f' END) AS is_fornas , b.periode_id
                        , a.route, a.instruksi_tambahan, a.lama_hari, d.is_consignee, a.kel_brg
                   FROM mst_barang a
                   LEFT JOIN (SELECT * 
                    FROM mst_harga_perusahaan 
                    WHERE kode_brg='$kode_brg' AND hcid=$hcid AND fgid=$fgid
                      AND periode_start < '".$periode_date."'
                    ORDER BY periode_start DESC
                    LIMIT 1) b ON(a.kode_brg=b.kode_brg AND b.kode_brg='$kode_brg' AND b.hcid=".$hcid." AND fgid=".$fgid.")
               LEFT JOIN signa c ON(c.scode=a.komposisi AND c.type=5)
               INNER JOIN mst_kel_brg d ON d.kel_brg=a.kel_brg
                   WHERE a.kode_brg='{$kode_brg}' AND a.is_aktif='t'";
            //if($this->S['userdata']->pid==1) echo "<pre>$sql</pre>";
            $rs  = $base->dbQuery($sql);
            
            $dtJSON = array();
            if($rs->EOF)
            {
                $dtJSON[] = array('status'=>'0','is_fornas'=>'null');
            }
            else
            {   
                $dtJSON[] = array('status'=>'1');
                while(!$rs->EOF)
                {
                    $dtJSON[] = $rs->fields;
                    $rs->movenext();
                }

                # myTask : alergi obat pasien
                $rs->MoveFirst();
                if ( $rs->fields['zat_aktif'] != '' && $pid )
                {
                  $low_zat_aktif = strtolower($rs->fields['zat_aktif']);
                  $arr_zat_aktif = explode(';', $low_zat_aktif);
                  $arr_alergi_raw = $base->dbGetOne("SELECT array_to_string(array_agg(COALESCE(LOWER(data),'')),',') FROM patient_alergi WHERE pid = $pid");
                  
                  $arr_alergi = ($arr_alergi_raw !='')?explode(',', $arr_alergi_raw):array();

                  $alergi_session = $base->dbGetOne("SELECT data_text FROM temp_soap_data where tipe='ALERGI' AND grup='subjective' AND regpid=".$regpid);
                  $alergi_session = explode("\n",$alergi_session);
                  $alergi_session = array_filter($alergi_session);
                  
                  if(count($alergi_session) > 0 AND count($arr_alergi) > 0)
                    $arr_alergi = array_merge($arr_alergi,$alergi_session);

                  if ( count($arr_alergi) > 0 )
                  {
                    $ada_alergi = array_intersect(array_map('strtolower',$arr_zat_aktif),array_map('strtolower',$arr_alergi));array_intersect($arr_zat_aktif, $arr_alergi);

                    if($ada_alergi){
                      $dtJSON[] = array('alergi'=>trim(implode(', ', $ada_alergi)));
                    }
                  }
                }
            }
             #  print_r($dtJSON); 
            die(json_encode($dtJSON));
        }/*}}}*/
        
    function sub_getItemTemplateResep($base)/*{{{*/
        {
      //$base->db->debug = true;
            //$kode_brg = $this->get_var('kode_brg');
            $regpid = $this->get_var('regpid');
      $tpid = $this->get_var('id_paket');
   
      $periode_date = $this->_get_tanggal_periode_tarif($base,$regpid,'Now()');
        $fgid = $this->get_patient_fgid($base,$regpid);
        $hcid = $this->get_patient_default_hcid($base,$regpid);
   
            $sql ="SELECT a.nama_brg, a.kode_brg, a.kode_satuan, a.komposisi AS zat_aktif, c.sdesc AS zat_aktif2 , d.is_consignee--, b.selling AS harga, b.periode_id
                   FROM mst_barang a
                      /*LEFT JOIN (SELECT * 
                  FROM mst_harga_perusahaan 
                  WHERE kode_brg IN (select x.kode_brg from template_paket_d x where x.tpid={$tpid})
                      AND hcid=$hcid AND fgid=$fgid
                      AND periode_start < '".$periode_date."'
                  ORDER BY periode_start DESC
                  LIMIT 1) b ON(a.kode_brg=b.kode_brg 
                        AND b.kode_brg in (select x.kode_brg 
                                  from template_paket_d x 
                                  where x.tpid={$tpid}) 
                        AND b.hcid=".$hcid." AND fgid=".$fgid.")*/
                   LEFT JOIN signa c ON(c.scode=a.komposisi AND c.type=5)
                   INNER JOIN mst_kel_brg d ON a.kel_brg=d.kel_brg
                   WHERE a.kode_brg in (select x.kode_brg from template_paket_d x where x.tpid={$tpid}) AND a.is_aktif='t'";
            $rs  = $base->dbQuery($sql);
            
            $dtJSON = array();
            if($rs->EOF)
            {
                $dtJSON['status'] = '0';
            }
            else
            {   
                $dtJSON['status'] = '1';
        
        $i = 0;
        
                while(!$rs->EOF)
                {
          $sql_harga = "SELECT selling AS harga, periode_id
                  FROM mst_harga_perusahaan 
                  WHERE kode_brg = '".$rs->fields['kode_brg']."'
                      AND hcid=$hcid AND fgid=$fgid
                      AND periode_start < '".$periode_date."'
                  ORDER BY periode_start DESC
                  LIMIT 1";
          $rs_harga = $base->dbquery($sql_harga);
          
                    $dtJSON['rs'][$i] = array_merge($rs->fields,$rs_harga->fields);
          
          $i++;
          
                    $rs->movenext();
                }
            }
      
      /* echo '<pre>';
             print_r($dtJSON); 
       echo '</pre>';*/
            die(json_encode($dtJSON));
        }/*}}}*/
        
        function sub_autoPrint($base,$kode_trans)/*{{{*/
      { 
        $rs_resep = $base->dbQuery("SELECT a.noreg, b.kode_brg, c.nama_brg, b.kode_satuan,b.banyak, b.signa, a.resep_manual, a.nama_pasien,a.no_resep 
                                        FROM transaksi_daily a
                                        LEFT JOIN transaksi_daily_d b ON(a.kode_trans=b.kode_trans)
                                        LEFT JOIN mst_barang c ON(b.kode_brg=c.kode_brg)
                                        WHERE a.kode_trans=$kode_trans");
        
            $rs_pasien = $base->dbQuery("SELECT a.*, EXTRACT(year from AGE(NOW(), b.date_birth)) AS umur, name_real 
                                         FROM regpatient a, person b 
                                         WHERE a.pid=b.pid AND regpid=".$rs_resep->fields['noreg']);
              
    $type_pasien = ($rs_pasien->fields['is_inpatient'] == 't') ? ' (IP)' : ' (OP)';
        $norm=$this->get_medical_record_id($rs_pasien->fields['pid']);
              $html = '';
        if($base->kcfg['sources_code']=='devel')
    $html .= "HANYA PERCOBAAN RE. ABAIKAN"."<br>";
    else
    $html .= "NOTA RESEP ELEKTRONIK"."<br>";
        $html .= "-----------------------------------------"."<br>";
    $html .= "Tgl Resep   : ".date('d-m-Y')."<br>";
              $html .= "No Resep    : ".$rs_resep->fields['no_resep']."<br>";
              $html .= "No RM       : [".$norm."]<br>";
    $html .= "Nama Pasien : ".$rs_resep->fields['nama_pasien']. $type_pasien ."<br>";
        $html .= "Umur Pasien : ".$rs_pasien->fields['umur']." Thn<br>";
        $html .= "Nama Dokter : ".$this->_get_doctor_name($base, $rs_pasien->fields['doctor_id'])."<br>";
              $html .= "----------------------------------------- <br>";
            
            $racikan = $rs_resep->fields['resep_manual'];
      
      while(!$rs_resep->EOF)
      {             
                $html .= " R/ ".$rs_resep->fields['nama_brg'];
                $html .= " &nbsp;".$rs_resep->fields['kode_satuan'];
                $html .= " &nbsp;(".$this->romanNumerals(number_format($rs_resep->fields['banyak'])).") ";
            $html .= " <br> &nbsp;".$rs_resep->fields['signa']."<br>";  
                  
        $rs_resep->moveNext();
      }
    
        $html .= "------------------------------------------"."<br>";
        
        $html .= $racikan;
                 //if($_SESSION['userdata']->pid=='1') die("DEBUG BY @cx : ".$html);
    
    LoadClass('modules.person.patient.printpopup');
                $tpr = new PrintPopUp($base,'do_nothing');
                $tpr->post_string_resep_re($base,urlencode($html),$pid=0);
    /*
    //if($base->kcfg['sources_code']=='devel')
    //{
       // $html = escapeshellcmd($html);
                  $cmd = sprintf($base->kcfg['print_resep_elektronik_rj'],$html);
                  $a = array();
                  $ret = 0;
                  @exec($cmd,$a,$ret);
    //}
    
    else
    {
          if ($rs_pasien->fields['asal_pasien']=='Rawat Inap')
          {  
                  LoadClass('modules.person.patient.printpopup');
                  $tpr = new PrintPopUp($base,'do_nothing');
            $tpr->post_string_resep_ri($base,urlencode($html),$pid=0);
          }
          else
          {
            LoadClass('modules.person.patient.printpopup');
            $tpr = new PrintPopUp($base,'do_nothing');
            $tpr->post_string_resep($base,urlencode($html),$pid=0);
          }
    }
    */
    //if($_SESSION['userdata']->pid=='1') die($html.' '.$base->kcfg['print_resep_elektronik_rj']);  
      }/*}}}*/  
        
        function romanNumerals($num)/*{{{*/ 
      {
        $n = intval($num);
        $res = '';
         /*** roman_numerals array  ***/
        $roman_numerals = array(
              'M'  => 1000,
              'CM' => 900,
              'D'  => 500,
              'CD' => 400,
              'C'  => 100,
              'XC' => 90,
              'L'  => 50,
              'XL' => 40,
              'X'  => 10,
              'IX' => 9,
              'V'  => 5,
              'IV' => 4,
              'I'  => 1
        );
        
        foreach ($roman_numerals as $roman => $number) 
        {
          /*** divide to get  matches ***/
          $matches = intval($n / $number);
           /*** assign the roman char * $matches ***/
          $res .= str_repeat($roman, $matches);
           /*** substract from the number ***/
          $n = $n % $number;
        }
        /*** return the res ***/
        return $res;
        }/*}}}*/
        
        function sub_getItemPengganti($base) /*{{{*/
        {
            // $base->db->debug = true;
      
            $zat_aktif = $this->get_var('zat_aktif');
            $arr = explode(';', $zat_aktif);
            if (count($arr) > 1) {
              $zat_aktif = substr($zat_aktif, 1);
              $arr = explode(';', $zat_aktif);
              $vzat_aktif = "( ";
              foreach ($arr as $key => $value) {
                // $vzat_aktif .= "'".$value."',";
                $vzat_aktif .= " a.komposisi LIKE '%".$value."%' OR";
              }
              $vzat_aktif = substr($vzat_aktif, 0,-2);
              $vzat_aktif .= ") ";
            }else{
              $vzat_aktif = "a.komposisi LIKE ('%".$zat_aktif."%')";
            }
            $kode_brg  = $this->get_var('kode_brg');
            $kode_gk   = $this->get_var('kode_gk');
            $regpid   = $this->get_var('regpid');
            $tgl       = date('d-m-Y');
            $periode_date = $this->_get_tanggal_periode_tarif($base,$regpid,'now()');
           
						$ifirm = $this->get_firm_id_by_reg($base, $regpid);
						$firm_bpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs'");
						$ifirm_obat_bpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_obat_bpjs'");

						if ( $ifirm )
		        {
    		      // if ( $ifirm == $firm_bpjs ){
    		      if ( in_array($ifirm, explode(',', $ifirm_obat_bpjs)) ){
        		  	$cek_cob = $base->dbGetOne("SELECT ifirm_id FROM regpatient_insurance WHERE regpid = ".$regpid);
		            if($cek_cob){
    		          $addCond = "";
        		    }else{
            		  $addCond = " AND p_bpjs IS TRUE";
            		}
							}else{
    		        $addCond = " AND p_umum IS TRUE";
        		  }
          //if ( $ifirm == $firm_inhealth )
          //$addCond = " AND jenis_penjamin = 'inhealth' ";
			     	}else{
      				$addCond = " AND p_umum IS TRUE";
		        }

 
            $sql ="SELECT a.nama_brg, a.kode_brg, a.kode_satuan, 
            COALESCE( get_item_qty_new(a.kode_brg,".$kode_gk.",a.kode_satuan,'".$tgl."',false),0) as stok,
            COALESCE( get_item_qty_new(a.kode_brg,".$kode_gk.",a.kode_satuan,'".$tgl."',true),0) as stok_rs,
            CASE WHEN a.dosis='' OR a.dosis IS NULL THEN 'Informasi dosis tidak tersedia.' ELSE a.dosis END AS dosis
                   FROM mst_barang a
                   WHERE /*a.kel_brg='OBAT' AND*/ $vzat_aktif AND a.kode_brg<>'{$kode_brg}' AND a.is_aktif='t' $addCond ORDER BY a.nama_brg LIMIT 20";
            $rs  = $base->dbQuery($sql);
            
            $dtJSON = array();
            if($rs->EOF)
            {
                $dtJSON[] = array('status'=>'0');
            }
            else
            {       
                $dtJSON[0] = array('status'=>'1');    
        $i = 1;
        
                while(!$rs->EOF)
                {
          $sql_harga = "SELECT selling AS harga, periode_id
                  FROM mst_harga_perusahaan 
                  WHERE kode_brg = '".$rs->fields['kode_brg']."'
                      AND hcid=0 AND fgid=1
                      AND periode_start < '".$periode_date."'
                  ORDER BY periode_start DESC
                  LIMIT 1";
          $rs_harga = $base->dbquery($sql_harga);
          
                    $dtJSON[$i] = array_merge($rs->fields,$rs_harga->fields);
          
          $i++;
                    $rs->movenext();
                }
            }
                
            die(json_encode($dtJSON));
            
        }/*}}}*/
  function sub_template_resep_manual($base)/*{{{*/
    {
      $tpl = $base->_get_tpl("template_resep_manual.html");
    $cari = $this->get_var('cari');
    //$base->db->debug = true;
    
    $tpl->defineDynamicBlock('row');
            
    $tpl->assign(array(       
      'VCARI'    => $cari,
    ));
        
    $sql = "Select * from formula_obat 
  where LOWER(title) LIKE '%".strtolower($cari)."%' AND
      is_farmasi IS TRUE AND
            (create_id = ".$_SESSION['userdata']->pid." OR doc_id = ".$_SESSION['userdata']->pid." OR ".$_SESSION['userdata']->pid." = 1)";
    //echo $sql;
    $rs = $base->dbquery($sql);
    
    if($rs->EOF)
      $tpl->assign('row','<tr><td>Data Kosong</td></tr>');

    while(!$rs->EOF)
    {
      $tpl->assignDynamic('row',array(
        'TITLE' => $rs->fields['title'],
        'FOBID' => $rs->fields['fobid'],
        'RESEP' => nl2br($rs->fields['isi']),
        'VORIRESEP' => $rs->fields['isi'],
      ));
      $tpl->parseConcatDynamic('row');
      $rs->movenext();
    }
    
      $this->tpl =& $tpl; 
    
    } /*}}}*/

  function sub_history_resep_elektronik($base)/*{{{*/
  {
    // if($this->S['userdata']->pid=='1')$base->db->debug =true;

    $tpl = $base->_get_tpl('list_history_resep_elektronik_new.html');

    $tplgroup  =& $tpl->defineDynamicBlock('row');
    // $tpldetail =& $tplgroup->defineDynamicBlock('rowdetail');
    //$no_reg = $this->get_var('no_reg');

    $start_date  = $this->get_var('start_date');
    $end_date    = $this->get_var('end_date');
    $norek       = $this->get_var('norek');
    $nama_dr     = $this->get_var('nama_dokter');
    $nama_pasien = $this->get_var('nama_pasien');
    $no_resep    = $this->get_var('no_resep');
    $type_data   = $this->get_var('type_data');
    $pid                         = $this->get_var('pid');
    $regpid      = $this->get_var('regpid');
    $reload      = $this->get_var('reload');
    $mypid       = $this->S['userdata']->pid;
		if($this->S['userdata']->pid == 1) $mypid = 0;
    $doc_id      = trim($this->get_var('doc_id',$mypid));

    $tpl->assign(array(
      'VTYPE_DATA'=> $type_data
    ));

    //if($this->get_var('dolist')=='t')
    //{
    $addsql = '';

    if($reload!='t') {
      // $start_date = $base->dbGetone("SELECT to_char(now() - interval '3 month','DD-MM-YYYY')");
      $end_date = date('d-m-Y');
    }

    if($start_date == '' && $end_date != '')
    {
      $addsql .= " AND DATE(a.tanggal) <= date('$end_date')";
    }

    if($start_date!='' && $end_date!='')
    {
      $addsql .= " AND DATE(a.tanggal) BETWEEN date('$start_date') AND date('$end_date')";
    }

    if($norek!='')
    {
      $addsql .= " AND c.no_reg='$norek'";
    }

    if($nama_dr!='')
    {
      $addsql .= " AND lower(e.name_real) LIKE '%$nama_dr%'";
    }

    if($nama_pasien!='')
    {
      $addsql .= " AND lower(a.nama_pasien) ILIKE '%$nama_pasien%'";
    }

    if($no_resep!='')
    {
      $addsql .= " AND a.no_resep ILIKE '%$no_resep%'";
    }

    $tview   = $this->get_var('tview','t');
    if($tview=='f')
    {
      $addsql .= " AND a.is_done='f' AND a.is_draft='f' AND a.type_data='2' AND a.is_acknowledge='f' ";
    }

    if($doc_id!='0')
    {
      $addsql .= " AND a.kode_dr = $doc_id";
    }
    //}

    $sql = "SELECT a.kode_trans,a.nama_pasien,a.tanggal, a.create_time,a.no_resep,c.regpid as noreg,f.class_name,f.room_location,
                e.ph_nr1,c.ifirm_id,e.name_real as dokter,c.no_reg,f.hcid,c.doctor_id as dr_id,c.current_bed_nr as hbid, c.pid,
                g.name_short,c.is_inpatient,a.kode_gk, a.resep_manual, a.type_data, a.kode_dr as dr_resep
            FROM transaksi_daily a
                JOIN regpatient c ON (a.noreg_new=c.no_reg)
                JOIN person e ON (a.kode_dr=e.pid AND is_doctor='t')
                LEFT JOIN vhotel_allbed f ON (c.current_bed_nr = f.hbid)
                LEFT JOIN department g ON (g.did=c.current_bed_nr)
            WHERE 1=1 AND c.pid=$pid /*AND a.asal_pasien='RAWAT JALAN'*/ $addsql
            ORDER BY a.create_time DESC";
    #echo $sql;
    if(!empty($this->P))
      $arr=$this->P;
    else if(!empty($this->Q))
      $arr=$this->Q;

    // add---------------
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

    $row = $this->get_var('row',0);
    $no = ($row*$base->kcfg['maxnum']) + 1;

    if($rs->EOF) 
    {
      $tpl->assign('row','<tr><td colspan="7">'.$base->getLang('Tidak ada data').'</td></tr>');
    }

    while(!$rs->EOF)
    {

      // detail resep
      // $sql = "SELECT a.*, round(a.banyak) as banyak
      //         FROM transaksi_daily_d a
      //         WHERE a.kode_trans = ".$rs->fields['kode_trans']."
      //         ORDER BY a.kode_trans";
      // $rsdetail = $base->dbquery($sql);
      
      // while(!$rsdetail->EOF)
      // {
      //   $tplgroup->assignDynamic('rowdetail',array(
      //     'vdobat' => $rsdetail->fields['nama_barang'],
      //     'vdjumlah' => $rsdetail->fields['banyak'],
      //     'vdsatuan' => $rsdetail->fields['kode_satuan'],
      //     'vdsigna' => $rsdetail->fields['signa'],
      //   ));     
      //   $tplgroup->parseConcatDynamic('rowdetail');

      //   // detail racikan 
      //   $sql = "SELECT a.*, round(a.banyak) as banyak
      //           FROM transaksi_daily_puyer_d a
      //           WHERE a.kode_trans_d = ".$rsdetail->fields['kode_trans_d']."
      //           ORDER BY a.kode_trans_d_pd";
      //   $rspuyer = $base->dbquery($sql);
        
      //   while(!$rspuyer->EOF)
      //   {
      //     $tplgroup->assignDynamic('rowdetail',array(
      //       'vdobat' => '<img src="images/tree1.gif" style="border:none;" title="" border="0">'.$rspuyer->fields['nama_barang'],
      //       'vdjumlah' => $rspuyer->fields['banyak'],
      //       'vdsatuan' => $rspuyer->fields['kode_satuan'],
      //       'vdsigna' => $rspuyer->fields['signa'],
      //     ));     
      //     $tplgroup->parseConcatDynamic('rowdetail');
      //     $total += $rspuyer->fields['ur_vol'];
          
      //     $rspuyer->movenext();
      //   }
      //   // end detail racikan
        
      //   $rsdetail->movenext();
      // }
      // end detail resep

      $ada = 'iya';

      if($rs->fields['is_inpatient']=='t') {
        $sqd = "SELECT class_name || ' ' || bed_prefix FROM vhotel_bed WHERE hbid=".$rs->fields['hbid'];
        $vdept = $base->dbGetOne($sqd);
        $asal = $base->getLang('Rawat Inap');
        $gudang = $base->dbGetOne("SELECT setup_value FROM global_setup WHERE setup_name='gudang_ip'");
      } else {
        $vdept = $rs->fields['name_short'];
        $asal = $base->getLang('Rawat Jalan');
        $gudang = $base->dbGetOne("SELECT setup_value FROM global_setup WHERE setup_name='gudang_op'");
      }

      if($rs->fields['ifirm_id']==0 || $rs->fields['ifirm_id']=='')
      {
        $tipe = 'PASIEN UMUM';
        $ifirm_name = '';
      }
      else
      {
        $tipe = 'PASIEN PERUSAHAAN';
        $ifirm_name = $this->get_firm_name($base,$rs->fields['ifirm_id']);
      }
      $dr_luar = $this->_get_doctor_name($base, $rs->fields['dr_id']);

      // if($rs->fields['dr_resep']==$mypid || $this->S['userdata']->is_admin == 't') {
			$fungsi = '';
      if($this->S['userdata']->is_doctor == 't' || $this->S['userdata']->is_admin == 't') {
        $fungsi .='<input type="button" name="btn_copy_resep" id="btn_copy_resep" value="Pilih" onClick="pilih_resep('.$rs->fields['kode_trans'].');" class="btn btn-small btn-primary">';
      }
			$fungsi .='<input type="button" name="btn_detail_resep" id="btn_detail_resep" value="Detail" onClick="detail_resep('.$no.');" class="btn btn-small btn-primary">';

      $tpl->assignDynamic('row', array(
        'selected'         => $no==1?' selected="1"' : '',
        'vno'              => $no++,
        'vtgl'             => date("d-m-Y H:i:s",strtotime($rs->fields['create_time'])),
        'vnoresep'         => $rs->fields['no_resep'],
        'vnorm'            => $this->get_medical_record_id($rs->fields['pid']),
        'vno_reg'          => $rs->fields['no_reg'],
        'vnamapasien'      => $rs->fields['nama_pasien'],
        'vdokter'          => $rs->fields['dokter'],
        'vkelas'           => $rs->fields['class_name'],
        'vkamar'           => $rs->fields['room_location'],
        'vstatus'          => $rs->fields['status'],
        'vno_telp'         => $rs->fields['ph_nr1'],
        'vasal'            => $asal,
        'vtipe'            => $tipe,
        'vdept'            => $vdept,
        'vpenjamin'        => $ifirm_name,
        'vdr_id'           => $rs->fields['dr_id'],
        'vdr_luar'         => $dr_luar,
        'vregpid'          => $rs->fields['noreg'],
        'vfirmid'          => $rs->fields['ifirm_id'],
        'vhcid'            => $rs->fields['hcid'],
        'vkode_trans'      => $rs->fields['kode_trans'],
        //'vstatus'        => $rs->fields['status'],
        'vsigna'           => $rs->fields['signa'],
        'vdosis'           => $rs->fields['dosis'],
        'vgudang'          => $gudang,
        'vkode_gk'         => $rs->fields['kode_gk'],
        'VRESEP_ELEKRONIK' => htmlentities($rs->fields['resep_manual']),
        'VFUNGSI'          => $fungsi
      ));

      $tpl->parseConcatDynamic('row');
      // $tpldetail->emptyparsedpage();
      $rs->moveNext();
    }

    //$r = explode('-',$rid);
    //$new_rid = "$r[0]-$r[1]";
    //$rid = $new_rid.'-'.($r[2]+1);
    $sqldok = "select * from (
                                                            (SELECT '-- Semua Dokter --',0) UNION ALL
                                                            (SELECT nama,pid FROM list_dokter WHERE 1=1 $addDoc)
                                             ) xx
                                            ";
    $resdok = $base->dbquery($sqldok);
    $cb_dokter      =  $resdok->getMenu2('doc_id',$doc_id,false,false,0,' class="textbox" id="doc_id" ');

    $tpl->assign(array(
            'title'                           =>    ($type_data=='2')?$base->getLang('Rawat Jalan'):$base->getLang('Rawat Inap'),
            'PERIODE'                         => $base->getLang('<u>P</u>eriode Tanggal'),
            'NOREK'                     => $base->getLang('No. <u>R</u>ekam'),
            'NMDOKTER'                      => $base->getLang('Na<u>m</u>a Dokter'),
            'NMPASIEN'                      => $base->getLang('Nama Pa<u>s</u>ien'),
            'NORES'                     => $base->getLang('<u>N</u>o. Resep'),
            'Cari Item'                           =>        $base->getLang('Cari Item'),
            'RACIKAN'                               =>      $base->getLang('RACIKAN'),
            'CARI'                                  =>      $base->getLang('CARI'),
            'Nama Item'                                 =>  $base->getLang('Nama Item'),
            'Stok Available'                  =>    $base->getLang('Stok Available'),
            'Jumlah'                                =>      $base->getLang('Jumlah'),
            'Satuan'                                =>      $base->getLang('Satuan'),
            'Harga'                                 =>      $base->getLang('Harga'),
            'Disc'                                  =>      $base->getLang('Disc'),
            'Tuslah/Embalase'                 =>    $base->getLang('Tuslah/Embalase'),
            'Signa'                                 =>      $base->getLang('Signa'),
            'Signa Tambahan'                  =>    $base->getLang('Signa Tambahan'),
            'Dosis'                                 =>      $base->getLang('Dosis'),
            'Peringatan'                  =>        $base->getLang('Peringatan'),
            'Jaminan'                               =>      $base->getLang('Jaminan'),
            'Karakter minimal 3 huruf'      =>      $base->getLang('Karakter minimal 3 huruf'),
            'mod'                                     =>    $this->get_var('mod'),
            'cmd'                                     =>    $this->get_var('cmd'),
            'vnama_item'                  =>        $nama_item,
            'vnama_racikan'             =>  $nama_racikan,
            'ada'                                     =>    $ada,
            'rid'                                     =>    $rid,
            'asal'                                  =>      $asal,
            'jamin'                                 =>      $jamin,
            'racik'                                 =>      $racik,
            'parentid'                      => $parentId,
            'sid'                                     =>    MYSID,
            'SID'                                     =>    MYSID,
            'tuslah'                    => $tuslah,
            'dept'                      => $dept,
            'Departemen'                => $base->getLang('Departemen'),
            'mode'                      => $this->get_var('mode'),
            'STOP'                      => $base->getLang('Stop'),
            'TODAY'                     => $base->getLang('Sudah Untuk Hari Ini'),
            'FINISH'                    => $base->getLang('Selesai'),
            'Ke Daftar Pasien'          => $base->getLang('Ke Daftar Pasien'),
            'Ke Daftar Obat'            => $base->getLang('Ke Daftar Obat'),
            'vstart_date'               => $start_date,
            'vend_date'                 => $end_date,
            'vnorek'                    => $norek,
            'vnama_dokter'              => $nama_dr,
            'vnama_pasien'              => $nama_pasien,
            'vno_resep'                 => $no_resep,
            'CB_DOKTER'                 => $cb_dokter,
            'PID'                       => $pid,
            'REGPID'                    => $regpid,
    ));

    $this->tpl = $tpl;
  }

  function sub_template_resep_elektronik($base) /*{{{*/
  {
//    if($this->S['userdata']->pid=='1')$base->db->debug =true;
    $tpl = $base->_get_tpl('list_tpl_resep_elektronik.html');
    $tpl->defineDynamicBlock('row');
    //$no_reg = $this->get_var('no_reg');
    
    $title_resep  = trim($this->get_var('title_resep'));
    $deskripsi    = trim($this->get_var('deskripsi'));
    $pid         = $this->get_var('pid');
    $regpid      = $this->get_var('regpid');
    $reload      = $this->get_var('reload');
    $mypid       = $this->S['userdata']->pid;
    $doc_id      = trim($this->get_var('doc_id'));
    $is_doctor   = $base->dbGetOne("SELECT is_doctor FROM person WHERE pid='$mypid'");
  
    $tpl->assign(array(
      'VTYPE_DATA'=> $type_data
    ));
    
    if($is_doctor=='f' || $this->S['userdata']->is_admin=='t')
    {
      $sqldok = "select * from (
                  (SELECT '-- Semua Dokter --',0) UNION ALL
                  (SELECT nama,pid FROM list_dokter WHERE 1=1 $addDoc)
               ) xx 
              ";
      $resdok = $base->dbquery($sqldok);
      $cb_dokter  =  $resdok->getMenu2('doc_id',$doc_id,false,false,0,' class="textbox" id="doc_id" ');
    }
    else
    {
      $doc_id = $mypid;
      $cb_dokter = $this->_get_doctor_name($base,$mypid);
      $cb_dokter .= "<input type='hidden' name='doc_id' id='doc_id' value='$mypid'>";
    }
    
    $addsql = '';   
    
    $addsql .= ($title_resep != '') ? " AND a.title ILIKE '%$title_resep%' " : "";
    $addsql .= ($deskripsi != '') ? " AND a.description ILIKE '%$deskripsi%' " : "";
    if($doc_id!='' AND $doc_id!='0')
    {
      $addsql .= " AND a.doc_id = $doc_id";
    }

		if($regpid){
			$ifirm = $base->dbGetOne("SELECT ifirm_id FROM regpatient WHERE regpid = ".$regpid);
		}
	
		$ifirm_obat_bpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_obat_bpjs'");
		if ( in_array($ifirm, explode(',', $ifirm_obat_bpjs)) ){
			$adds = " AND a.is_bpjs IS TRUE";
		}else{
      $adds = " AND a.is_bpjs IS NOT TRUE";
    }


    $sql = "SELECT a.*,b.name_real AS dokter
            FROM template_paket a
                LEFT JOIN person b ON (a.doc_id=b.pid)
            WHERE 1=1 AND a.tipe='3' AND a.is_resep_dokter='t' 
              $addsql $adds
            ORDER BY a.title
            ";
    
    if(!empty($this->P))  
      $arr=$this->P;
    else if(!empty($this->Q)) 
      $arr=$this->Q;
   
    // add---------------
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
    
    $row = $this->get_var('row',0);
    $no = ($row*$base->kcfg['maxnum']) + 1;
    
    if($rs->EOF) $tpl->assign('row','<tr><td colspan="7">'.$base->getLang('Tidak ada data').'</td></tr>');     
    
    while(!$rs->EOF)
    {
      $ada = 'iya';
      $dr_luar = $this->_get_doctor_name($base, $rs->fields['dr_id']);
      
      $fungsi ='<input type="button" style="padding: 0;" name="btn_copy_resep" id="btn_copy_resep" value="Pilih" onClick="pilih_resep('.$rs->fields['tpid'].');">';
      
      $tpl->assignDynamic('row', array(
        'selected'      => $no==1?' selected="1"' : '',
        'vno'           => $no++,
        'vtpid'         => $rs->fields['tpid'],
        'vjudul_resep'  => $rs->fields['title'],
        'vdeskripsi'    => $rs->fields['description'],
        'vdokter'       => $rs->fields['dokter'],
        'VFUNGSI'       => $fungsi
      ));
      
      $tpl->parseConcatDynamic('row');
      $rs->moveNext();
    }
    
    $tpl->assign(array(
      'title'                     =>  ($type_data=='2')?$base->getLang('Rawat Jalan'):$base->getLang('Rawat Inap'),
      'NMDOKTER'                  => $base->getLang('Na<u>m</u>a Dokter'),
      'Cari Item'                 =>  $base->getLang('Cari Item'),
      'RACIKAN'                   =>  $base->getLang('RACIKAN'),
      'CARI'                      =>  $base->getLang('CARI'),     
      'Nama Item'                 =>  $base->getLang('Nama Item'),
      'Jumlah'                    =>  $base->getLang('Jumlah'),
      'Satuan'                    =>  $base->getLang('Satuan'),
      'Signa'                     =>  $base->getLang('Signa'),
      'Signa Tambahan'            =>  $base->getLang('Signa Tambahan'),
      'Dosis'                     =>  $base->getLang('Dosis'),
      'Karakter minimal 3 huruf'  =>  $base->getLang('Karakter minimal 3 huruf'),   
      'mod'                       =>  $this->get_var('mod'),
      'cmd'                       =>  $this->get_var('cmd'),
      'vnama_item'                =>  $nama_item,
      'vnama_racikan'             =>  $nama_racikan,
      'ada'                       =>  $ada,
      'rid'                       =>  $rid,
      'asal'                      =>  $asal,
      'jamin'                     =>  $jamin,   
      'racik'                     =>  $racik,
      'parentid'                  => $parentId,
      'SID'                       =>  MYSID,
      'vnama_dokter'              => $nama_dr,
      'CB_DOKTER'                 => $cb_dokter,
      'PID'                       => $pid,
      'REGPID'                    => $regpid,
      'TITLE_RESEP'               => $title_resep,
      'DESKRIPSI_RESEP'           => $deskripsi
    ));
  
    $this->tpl = $tpl;
  }/*}}}*/

  function sub_detailDoseHistory($base)/*{{{*/
  {
    $no_resep = $this->get_var('no_resep');
    $firm_id = $this->get_var('firm_id');
    $hcid = $this->get_var('hcid');

    if($no_resep!="")
    {
      $sql = "SELECT a.kode_trans,a.no_resep,a.asal_pasien,a.norm,b.kode_brg,b.banyak,
                  b.jumlah,b.kode_satuan,b.signa,b.kode_trans_d,b.nama_barang, a.resep_manual,
                  b.duration,b.status,b.signa_tambahan
              FROM transaksi_daily a
                  LEFT JOIN transaksi_daily_d b ON (a.kode_trans=b.kode_trans)                                    
              WHERE a.no_resep = '$no_resep'
              ORDER BY b.kode_trans_d";
      #echo $sql;
      $rs = $base->dbquery($sql);
      $row = $this->get_var('row',0);

      $resep_racikan = 0;
      while(!$rs->EOF)
      {
        if($rs->fields['kode_brg']=='OBT00000') $resep_racikan++;
        $rs->Movenext();
      }
      $rs->MoveFirst();

      $resep_manual = ($rs->fields['resep_manual']=='')?'Tidak ada resep racikan ':$rs->fields['resep_manual'];
      $resep_manual = ($resep_racikan==0)?'Tidak ada resep racikan ': "Ada $resep_racikan resep racikan";
      $result = '<rows>';
      $result .='<row id="1"><cell colspan="6">Resep Racikan :</cell></row>';
      $result .='<row id="2"><cell colspan="6">&lt;pre&gt;'.$resep_manual.'&lt;pre/&gt;</cell></row>';
      $result .='<row id="3"><cell colspan="6">Resep Biasa :</cell></row>';
      $input = '';
      $today = date('Y-m-d');
      $no = 1;
      $id = 4;
      while(!$rs->EOF)
      {
        $selected = $id==3?' selected="3"' : '';
        $kode_brg = $rs->fields['kode_brg'];
        $vitem = $rs->fields['nama_barang'];
        //$harga = $rs->fields['harga'];
        $qty = @floatval($rs->fields['banyak']);
        $sat = $rs->fields['kode_satuan'];
        $signa = $rs->fields['signa'];
        $signa_tambahan = $rs->fields['signa_tambahan'];

        $result .= '<row id="'.$id.'" '.$selected.'>
                      <cell>'.$no.'</cell>
                      <cell></cell>
                      <cell>'.htmlentities($vitem).'</cell>
                      <cell>'.trim($sat).'</cell>
                      <cell>'.$qty.'</cell>
                      <cell>'.$signa.'</cell>
                      <cell>'.$signa_tambahan.'</cell>
                    </row>';

        //B: detail resep racikan
        if($kode_brg=='OBT00000') {
          $sql_puyer = "SELECT a.* FROM transaksi_daily_puyer_d a
                            JOIN transaksi_daily_d b ON (b.kode_trans_d=a.kode_trans_d)
                        WHERE b.kode_trans_d=".$rs->fields['kode_trans_d']."
                        ORDER BY a.kode_trans_d_pd
                        ";
          $rs_puyer = $base->dbQuery($sql_puyer);

          $no2 = 1;
          while(!$rs_puyer->EOF)
          {
            $kode_brg = $rs_puyer->fields['kode_brg'];
            $vitem = $rs_puyer->fields['nama_barang'];
            $qty = @floatval($rs_puyer->fields['banyak']);
            $sat = $rs_puyer->fields['kode_satuan'];
            $signa = $rs_puyer->fields['signa'];
            $signa_tambahan = $rs_puyer->fields['signa_tambahan'];

            $id++;
            $result .= '<row id="'.$id.'" '.$selected.'>
                          <cell type="img">images/tree1.gif</cell>
                          <cell>'.$no.'.'.$no2++.'</cell>
                          <cell>'.htmlentities($vitem).'</cell>
                          <cell>'.trim($sat).'</cell>
                          <cell>'.$qty.'</cell>
                          <cell>'.$signa.'</cell>
                          <cell>'.$signa_tambahan.'</cell>
                        </row>';

            $rs_puyer->Movenext();
          }
        }
        //E: detail resep racikan

        $rs->Movenext();
        $no++; $id++;
      }
      $result .= '</rows>';
    }
    header("Content-Type: text/xml");
    die($result);
  }/*}}}*/

  function sub_getItemResepLama($base)/*{{{*/
  {
    // if($this->S['userdata']->pid == 1) $base->db->debug = 1;
    $kode_trans = $this->get_var('kode_trans',0);
    $regpid = $this->get_var('regpid',0);
    $is_template = $this->get_var('is_template','f');
    $pid = $this->get_var('pid',0); # myTask : alergi obat pasien
   
    $curr_periode_id = $base->dbgetone("select MAX(periode_id) FROM periode_tarif WHERE is_active='t' AND periode_start <= now()");
    $periode_date = $this->_get_tanggal_periode_tarif($base,$regpid,'Now()');
    $fgid = $this->get_patient_fgid($base,$regpid);
    $hcid = $this->get_patient_default_hcid($base,$regpid);

    // PF-236406-Penyesuaian_blocking_input_obat_dari_template_dan_riwayat_resep[AI] START
    // cek settingan jaminan master obat/alkes (p_umum/p_bpjs) vs jaminan registrasi pasien, pola sama dgn sub_searchLim
    $ifirm = $this->get_firm_id_by_reg($base,$regpid);
    $ifirm_obat_bpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_obat_bpjs'");
    $is_pasien_bpjs = ($ifirm && in_array($ifirm, explode(',', $ifirm_obat_bpjs)));
    // PF-236406-Penyesuaian_blocking_input_obat_dari_template_dan_riwayat_resep[AI] END

    if($is_template == 't') { //dari remplate resep
      $sql = "SELECT tdd.tpid AS kode_trans, tdd.tpdid AS kode_trans_d, tdd.kode_brg,tdd.nama_barang AS nama_brg, 
                  tdd.kode_satuan,tdd.vol AS jumlah, brg.dosis, tdd.signa, --tdd.signa_tambahan AS signa_plus_txt,
                  hrg.selling AS harga, brg.komposisi AS zat_aktif, sg.sdesc AS zat_aktif2, tdd.iter,
                  (CASE WHEN brg.satuan_dosis ISNULL OR brg.satuan_dosis='' THEN brg.kode_satuan 
                    ELSE brg.kode_satuan || ':::' ||brg.satuan_dosis END) AS list_satuan,
                  puy.tppdid AS kode_trans_d_pd, puy.kode_brg AS kode_brg_puy,puy.nama_barang AS nama_brg_puy,
                  puy.kode_satuan AS kode_satuan_puy,puy.vol AS jumlah_puy, brg_puy.dosis AS dosis_puy,
                  hrg_puy.selling AS harga_puy, brg_puy.komposisi AS zat_aktif_puy, sg_puy.sdesc AS zat_aktif2_puy,
                  (CASE WHEN brg_puy.satuan_dosis ISNULL OR brg_puy.satuan_dosis='' THEN brg_puy.kode_satuan 
                    ELSE brg_puy.kode_satuan || ':::' ||brg_puy.satuan_dosis END) AS list_satuan_puy
								,COALESCE(tdd.peringatan,'') as peringatan, COALESCE(tdd.duration,'') as duration, COALESCE(tdd.waktu_minum,'') as waktu_minum,
                COALESCE(tdd.satuan_dosis) as satuan_dosis, COALESCE(tdd.waktu_minum_tambahan) as waktu_minum_tambahan
                -- PF-236406-Penyesuaian_blocking_input_obat_dari_template_dan_riwayat_resep[AI] START
                ,COALESCE(brg.p_umum,false) AS p_umum, COALESCE(brg.p_bpjs,false) AS p_bpjs,
                COALESCE(brg_puy.p_umum,false) AS p_umum_puy, COALESCE(brg_puy.p_bpjs,false) AS p_bpjs_puy
                -- PF-236406-Penyesuaian_blocking_input_obat_dari_template_dan_riwayat_resep[AI] END
	              FROM template_paket_d tdd
                  LEFT JOIN mst_barang brg ON (tdd.kode_brg=brg.kode_brg)
		  LEFT JOIN mst_harga_perusahaan hrg ON tdd.kode_brg=hrg.kode_brg AND hrg.hcid=$hcid AND hrg.fgid=$fgid AND hrg.periode_start < '".$periode_date."' AND hrg.periode_id=$curr_periode_id
                  /*LEFT JOIN (
                      SELECT * 
                      FROM mst_harga_perusahaan 
                      WHERE hcid=$hcid AND fgid=$fgid AND periode_start < '".$periode_date."' AND periode_id=$curr_periode_id
                      ORDER BY periode_start DESC
		  ) hrg ON(tdd.kode_brg=hrg.kode_brg AND hrg.hcid=$hcid AND hrg.fgid=$fgid)*/
                  LEFT JOIN signa sg ON (tdd.signa=sg.scode AND sg.type=1)
                  LEFT JOIN template_paket_puyer_d puy ON (tdd.tpdid=puy.tpdid)
                  LEFT JOIN mst_barang brg_puy ON (puy.kode_brg=brg_puy.kode_brg)
		  LEFT JOIN mst_harga_perusahaan hrg_puy ON puy.kode_brg=hrg_puy.kode_brg AND hrg_puy.hcid=$hcid AND hrg_puy.fgid=$fgid AND hrg_puy.periode_start < '".$periode_date."' AND hrg_puy.periode_id=$curr_periode_id
                  /*LEFT JOIN (
                      SELECT * 
                      FROM mst_harga_perusahaan 
                      WHERE hcid=$hcid AND fgid=$fgid AND periode_start < '".$periode_date."' AND periode_id=$curr_periode_id
                      ORDER BY periode_start DESC
		  ) hrg_puy ON(puy.kode_brg=hrg_puy.kode_brg AND hrg_puy.hcid=$hcid AND hrg_puy.fgid=$fgid)*/
                  LEFT JOIN signa sg_puy ON(sg_puy.scode=brg_puy.komposisi AND sg_puy.type=5)
              WHERE 1=1 AND tdd.tpid = $kode_trans
              ORDER BY tdd.tpdid,puy.tppdid";
    } else { //dari history resep
      $sql = "SELECT tdd.kode_trans, tdd.kode_trans_d, tdd.kode_brg,tdd.nama_barang AS nama_brg,
                  tdd.kode_satuan,tdd.banyak AS jumlah, tdd.dosis, tdd.signa, --tdd.signa_plus_txt,
                  hrg.selling AS harga, brg.komposisi AS zat_aktif, sg.sdesc AS zat_aktif2, tdd.iter,
                  (CASE WHEN brg.satuan_dosis ISNULL OR brg.satuan_dosis='' THEN brg.kode_satuan
                    ELSE brg.kode_satuan || ':::' ||brg.satuan_dosis END) AS list_satuan,
                  puy.kode_trans_d_pd, puy.kode_brg AS kode_brg_puy,puy.nama_barang AS nama_brg_puy,
                  puy.kode_satuan AS kode_satuan_puy,puy.banyak AS jumlah_puy, brg_puy.dosis AS dosis_puy,
                  hrg_puy.selling AS harga_puy, brg_puy.komposisi AS zat_aktif_puy, sg_puy.sdesc AS zat_aktif2_puy,
                  (CASE WHEN brg_puy.satuan_dosis ISNULL OR brg_puy.satuan_dosis='' THEN brg_puy.kode_satuan
                    ELSE brg_puy.kode_satuan || ':::' ||brg_puy.satuan_dosis END) AS list_satuan_puy
									,tdd.peringatan, tdd.duration, tdd.waktu_minum, tdd.satuan_dosis, tdd.waktu_minum_tambahan
                  -- PF-236406-Penyesuaian_blocking_input_obat_dari_template_dan_riwayat_resep[AI] START
                  ,COALESCE(brg.p_umum,false) AS p_umum, COALESCE(brg.p_bpjs,false) AS p_bpjs,
                  COALESCE(brg_puy.p_umum,false) AS p_umum_puy, COALESCE(brg_puy.p_bpjs,false) AS p_bpjs_puy
                  -- PF-236406-Penyesuaian_blocking_input_obat_dari_template_dan_riwayat_resep[AI] END
              FROM transaksi_daily_d tdd
                  LEFT JOIN mst_barang brg ON (tdd.kode_brg=brg.kode_brg)
                  LEFT JOIN mst_harga_perusahaan hrg ON tdd.kode_brg=hrg.kode_brg AND hrg.hcid=$hcid AND hrg.fgid=$fgid AND hrg.periode_start < '".$periode_date."' AND hrg.periode_id=$curr_periode_id
                  LEFT JOIN signa sg ON (tdd.signa=sg.scode AND sg.type=1)
                  LEFT JOIN transaksi_daily_puyer_d puy ON (tdd.kode_trans_d=puy.kode_trans_d)
                  LEFT JOIN mst_barang brg_puy ON (puy.kode_brg=brg_puy.kode_brg)
                  LEFT JOIN mst_harga_perusahaan hrg_puy ON puy.kode_brg=hrg_puy.kode_brg AND hrg_puy.hcid=$hcid AND hrg_puy.fgid=$fgid AND hrg_puy.periode_start < '".$periode_date."' AND hrg_puy.periode_id=$curr_periode_id
                  LEFT JOIN signa sg_puy ON(sg_puy.scode=brg_puy.komposisi AND sg_puy.type=5)
              WHERE 1=1 
                  AND tdd.kode_trans = $kode_trans
                  AND (tdd.kode_brg <> 'OBT00000' OR puy.kode_trans_d_pd IS NOT NULL)
              ORDER BY tdd.kode_trans_d,puy.kode_trans_d_pd"; 
    }
    // $this->myprint_r($sql);
    $rs = $base->dbQuery($sql);
    
    //addItem(kode_brg,nama_brg,kode_satuan,jumlah,hari,diberi,status,signa,dosis,signa_free,signa_add,harga, zat_aktif, zat_aktif2, is_fornas,iter)
    //addItem_racikan(kode_brg,nama_brg,kode_satuan,jumlah,hari,diberi,status,signa,dosis,signa_free,signa_add,harga, zat_aktif, zat_aktif2, is_fornas,iter)
    //add_detail_racikan(parentRow,kode_brg,nama_brg,kode_satuan,harga, zat_aktif, zat_aktif2, dosis,is_fornas,list_satuan,jumlah=0)
    
    $dtJSON = array();
    if($rs->EOF)
    {
      $dtJSON['status'] = '0';
    }
    else
    {   
      $dtJSON['status'] = '1';
      
      $parent_row = 0;
      $child_row = 0;
      $add_rows = 0;
      $idx = 0 ;
      $idx2 = 0 ;
      $kode_trans_d = '';
      $kode_brg_temp = '';
      $arr_resep = array();
      $parent_row2= 0;
      $child_row2= 0;

      # myTask : alergi obat pasien
      $arr_alergi_raw = '';
      if ( $pid )
      {
        $arr_alergi_raw = $base->dbGetOne("SELECT array_to_string(array_agg(COALESCE(LOWER(data),'')),',') FROM patient_alergi WHERE pid = $pid");
      }

      while(!$rs->EOF) {

        // PF-236406-Penyesuaian_blocking_input_obat_dari_template_dan_riwayat_resep[AI] START
        $rs->fields['jaminan_valid'] = ($is_pasien_bpjs ? ($rs->fields['p_bpjs']=='t') : ($rs->fields['p_umum']=='t')) ? 't' : 'f';
        $rs->fields['jaminan_valid_puy'] = ($is_pasien_bpjs ? ($rs->fields['p_bpjs_puy']=='t') : ($rs->fields['p_umum_puy']=='t')) ? 't' : 'f';
        // PF-236406-Penyesuaian_blocking_input_obat_dari_template_dan_riwayat_resep[AI] END

        if($kode_trans_d != $rs->fields['kode_trans_d']) {
          if($rs->fields['kode_brg']=='OBT00000') {
            $dtJSON['rs'][$idx++] = $rs->fields;
          }
        }
        
        $arr_resep[$rs->fields['kode_trans_d']]['parent_row'] = $parent_row;
        $arr_resep[$rs->fields['kode_trans_d']]['kode_trans_d'] = $rs->fields['kode_trans_d'];
        $arr_resep[$rs->fields['kode_trans_d']]['kode_brg'] = $rs->fields['kode_brg'];
        $arr_resep[$rs->fields['kode_trans_d']]['nama_brg'] = $rs->fields['nama_brg'];
        $arr_resep[$rs->fields['kode_trans_d']]['kode_satuan'] = $rs->fields['kode_satuan'];
        $arr_resep[$rs->fields['kode_trans_d']]['jumlah'] = $rs->fields['jumlah'];
        $arr_resep[$rs->fields['kode_trans_d']]['signa_free'] = $rs->fields['signa'];
        $arr_resep[$rs->fields['kode_trans_d']]['dosis'] = $rs->fields['dosis'];
        # $arr_resep[$rs->fields['kode_trans_d']]['signa_add'] = $rs->fields['signa_plus_txt'];
        $arr_resep[$rs->fields['kode_trans_d']]['harga'] = $rs->fields['harga'];
        $arr_resep[$rs->fields['kode_trans_d']]['zat_aktif'] = $rs->fields['zat_aktif'];
        $arr_resep[$rs->fields['kode_trans_d']]['zat_aktif2'] = $rs->fields['zat_aktif2'];
        $arr_resep[$rs->fields['kode_trans_d']]['iter'] = $rs->fields['iter'];
        $arr_resep[$rs->fields['kode_trans_d']]['list_satuan'] = $rs->fields['list_satuan'];
        
				$arr_resep[$rs->fields['kode_trans_d']]['peringatan'] = $rs->fields['peringatan'];
        $arr_resep[$rs->fields['kode_trans_d']]['duration'] = $rs->fields['duration'];
        $arr_resep[$rs->fields['kode_trans_d']]['waktu_minum'] = $rs->fields['waktu_minum'];
        $arr_resep[$rs->fields['kode_trans_d']]['satuan_dosis'] = $rs->fields['satuan_dosis'];
        $arr_resep[$rs->fields['kode_trans_d']]['waktu_minum_tambahan'] = $rs->fields['waktu_minum_tambahan'];

        if($rs->fields['kode_brg']=='OBT00000') {
          $arr_resep[$rs->fields['kode_trans_d']]['trans_dp'][$child_row]['parent_row'] = $parent_row;
          $arr_resep[$rs->fields['kode_trans_d']]['trans_dp'][$child_row]['kode_trans_d_pd'] = $rs->fields['kode_trans_d_pd'];
          $arr_resep[$rs->fields['kode_trans_d']]['trans_dp'][$child_row]['kode_brg'] = $rs->fields['kode_brg_puy'];
          $arr_resep[$rs->fields['kode_trans_d']]['trans_dp'][$child_row]['nama_brg'] = $rs->fields['nama_brg_puy'];
          $arr_resep[$rs->fields['kode_trans_d']]['trans_dp'][$child_row]['kode_satuan'] = $rs->fields['kode_satuan_puy'];
          $arr_resep[$rs->fields['kode_trans_d']]['trans_dp'][$child_row]['harga'] = $rs->fields['harga_puy'];
          $arr_resep[$rs->fields['kode_trans_d']]['trans_dp'][$child_row]['zat_aktif'] = $rs->fields['zat_aktif_puy'];
          $arr_resep[$rs->fields['kode_trans_d']]['trans_dp'][$child_row]['zat_aktif2'] = $rs->fields['zat_aktif2_puy'];
          $arr_resep[$rs->fields['kode_trans_d']]['trans_dp'][$child_row]['dosis'] = $rs->fields['dosis_puy'];
          $arr_resep[$rs->fields['kode_trans_d']]['trans_dp'][$child_row]['list_satuan'] = $rs->fields['list_satuan_puy'];
          $arr_resep[$rs->fields['kode_trans_d']]['trans_dp'][$child_row]['jumlah'] = $rs->fields['jumlah_puy'];
          $child_row++;
        }
        
        $kode_trans_d = $rs->fields['kode_trans_d'];
        
        # myTask : alergi obat pasien
        $alergi = '';
        if ( trim(strtolower($rs->fields['zat_aktif'])) )
        {
          $arr_zat_aktif = explode(';', trim(strtolower($rs->fields['zat_aktif'])));
          if ( $arr_alergi_raw && count($arr_zat_aktif) > 0 )
          {
            $arr_alergi = explode(',', $arr_alergi_raw);
            $ada_alergi = array_intersect($arr_zat_aktif, $arr_alergi);
            if ( count($ada_alergi) > 0 ) $alergi = trim(implode(', ', $ada_alergi));
          }
        }
        $rs->fields['alergi'] = $alergi;

        $dtJSON['rs'][$idx] = $rs->fields;
        $idx++;
        
        $rs->moveNext();
      }
      
      // $this->myprint_r($dtJSON['rs']);
      
      // $this->myprint_r($arr_resep);
    }
    // die();
    die(json_encode($dtJSON));
  } /*}}}*/

  function sub_detailTplResep($base)/*{{{*/
  {
    $tpid = $this->get_var('tpid');
    
    if($tpid!="")
    {
      $sql = "SELECT a.tpid,b.kode_brg,b.vol AS banyak,
                  b.kode_satuan,b.signa,b.tpdid,b.nama_barang,
                  b.signa_tambahan
              FROM template_paket a
                  LEFT JOIN template_paket_d b ON (a.tpid=b.tpid)
              WHERE a.tpid = '$tpid'
              ORDER BY b.tpdid";
      #echo $sql;
      $rs = $base->dbquery($sql);
      $row = $this->get_var('row',0);
      
      $result = '<rows>';
      $input = '';
      $today = date('Y-m-d');
      $no = 1;
      $id = 4;
      while(!$rs->EOF) 
      {
        $selected = $id==3?' selected="3"' : '';
        $kode_brg = $rs->fields['kode_brg'];
        $vitem = $rs->fields['nama_barang'];
        //$harga = $rs->fields['harga'];
        $qty = @floatval($rs->fields['banyak']);
        $sat = $rs->fields['kode_satuan'];
        $signa = $rs->fields['signa'];
        $signa_tambahan = $rs->fields['signa_tambahan'];
        
        $result .= '<row id="'.$id.'" '.$selected.'>
                      <cell>'.$no.'</cell>
                      <cell></cell>
                      <cell>'.htmlentities($vitem).'</cell>
                      <cell>'.trim($sat).'</cell>
                      <cell>'.$qty.'</cell>
                      <cell>'.$signa.'</cell>
                      <cell>'.$signa_tambahan.'</cell>
                    </row>';
                    
        //B: detail resep racikan
        if($kode_brg=='OBT00000') {
          $sql_puyer = "SELECT a.* FROM template_paket_puyer_d a
                          JOIN template_paket_d b ON (b.tpdid=a.tpdid)
                        WHERE b.tpdid=".$rs->fields['tpdid']."
                        ORDER BY a.tppdid
                        ";
          $rs_puyer = $base->dbQuery($sql_puyer);
          
          $no2 = 1;
          while(!$rs_puyer->EOF) 
          {
            $kode_brg = $rs_puyer->fields['kode_brg'];
            $vitem = $rs_puyer->fields['nama_barang'];
            $qty = @floatval($rs_puyer->fields['vol']);
            $sat = $rs_puyer->fields['kode_satuan'];
            $signa = $rs_puyer->fields['signa'];
            $signa_tambahan = $rs_puyer->fields['signa_tambahan'];
        
            $id++;
            $result .= '<row id="'.$id.'" '.$selected.'>
                          <cell type="img">images/tree1.gif</cell>
                          <cell>'.$no.'.'.$no2++.'</cell>
                          <cell>'.htmlentities($vitem).'</cell>
                          <cell>'.trim($sat).'</cell>
                          <cell>'.$qty.'</cell>
                          <cell>'.$signa.'</cell>
                          <cell>'.$signa_tambahan.'</cell>
                        </row>';
                    
            $rs_puyer->Movenext();
          }
        } 
        //E: detail resep racikan
        
        $rs->Movenext();
        $no++; $id++;
      }
      $result .= '</rows>';
    }
    header("Content-Type: text/xml");
    die($result); 
  }/*}}}*/

  function sub_cekLamaHari($base) {
    $kode = $this->get_var('kode_brg');
    $lama_hari = $base->dbGetOne("SELECT COALESCE(lama_hari,0) FROM mst_barang WHERE 1 = 1 AND (kode_brg = '$kode' OR nama_brg = '$kode')");
    die(json_encode(array('lama_hari' => $lama_hari)));
  }

  function sub_getKodeSigna($base)
  {
		// if ($this->S['userdata']->pid == 1) $base->db->debug = true;
    $nama_signa = $this->get_var('nama_signa');
    $kode = $base->dbGetOne("SELECT scode FROM signa WHERE type = 1
			AND (lower(sdesc) = lower('$nama_signa') OR lower(scode) = lower('$nama_signa'))");
    if ( $kode ) {
      die(json_encode(array('success'=>true, 'kode'=>$kode)));
    } else {
      die(json_encode(array('success'=>false)));
    }
  }

  function sub_searchInstruksiTambahan($base)
  {
    $q = $this->get_var('q');
    $sql = "SELECT nama, nama FROM mst_instruksi_tambahan WHERE 1 = 1 AND lower(nama) LIKE lower('$q%')";
    $rs  = $base->dbQuery($sql);
    while(!$rs->EOF)
    {
      echo $rs->fields['nama'].'|'.$rs->fields['nama']."\n";
      $rs->moveNext();
    }
    die();
  }

  function sub_cek_lama_penggunaan_obat($base)
  {
    $datenow    = date('Y-m-d');
    $pid        = $this->get_var('pid');
    $kode_brg   = $this->get_var('kode_brg');
    $xtgl_beri  = $this->get_var('tgl_beri');
    $type       = $this->get_var('type', '1');
    $tgl_beri   = date('Y-m-d', strtotime($xtgl_beri));
    $ditemukan  = 0;

    $ada = $base->dbGetOne("SELECT a.kode_trans
                            FROM transaksi_daily a JOIN transaksi_daily_d b ON(a.kode_trans = b.kode_trans)
                            WHERE a.norm = $pid AND a.type_data = '$type' 
                                AND ((CASE WHEN b.kode_brg_ganti <> '' -- ini kondisi jika obat diganti
                                        THEN b.kode_brg_ganti 
                                      WHEN trim(b.kode_brg_ganti) <> '' AND trim(b.notes) <> '' THEN -- ini kondisi jika obat tidak dieksekusi farmasi
                                        'kode_brg_tidak_ada'
                                      ELSE b.kode_brg END) = '$kode_brg')
                                -- AND a.is_done IS TRUE
                                AND a.is_acknowledge IS NOT TRUE
                                -- AND ((CASE WHEN b.kode_brg_ganti IS NULL AND trim(b.notes) IS NOT NULL THEN 0 ELSE 1 END) = 1)
                                AND (date(a.tanggal) + b.duration::integer) >= date('$tgl_beri')
                            ORDER BY a.kode_trans DESC LIMIT 1");
    
    if ( $ada == '' )
      $ditemukan = 1;
    else
      $ditemukan = 0;

    die("$ditemukan");
  }

  function sub_get_history_resep($base){
        // if($this->S['userdata']->pid==1)$base->db->debug = true;
            //$kode_brg = $this->get_var('kode_brg');
      $kode_brg = $this->get_var('kode_brg');
      $kode_trans = $this->get_var('kode_trans');
      $regpid = $this->get_var('regpid');
      $tgl_input = $this->get_var('tgl_input', 'now()');
      $is_resep = $this->get_var('is_resep','');

                        $addSql = '';
            $addSql .= ($is_resep == 'yes') ? "" : " AND a.kode_brg='$kode_brg' ";

      //$periode_date = $this->_get_tanggal_periode_tarif($base,$regpid,$tgl_input);

 $sql ="SELECT a.nama_brg, a.kode_brg, a.kode_satuan, a.komposisi AS zat_aktif, c.sdesc AS zat_aktif2,
                        --a.dosis,
                                                (select b.selling from mst_harga_perusahaan b WHERE a.kode_brg=b.kode_brg  AND b.hcid=0 AND fgid=1 LIMIT 1) AS harga, a.kode_satuan AS list_satuan,d.signa,round(d.jumlah) as jumlah,d.banyak,
                        (case when d.signa_tambahan IS NULL then '' else d.signa_tambahan end ) as signa_tambahan,
            d.kode_trans, d.kode_trans_d,d.duration,d.status,(CASE WHEN a.is_askes = 't' OR a.kode_lokasi = '12001' THEN 't' ELSE 'f' END) AS is_fornas
            ,a.route,d.waktu_minum,d.waktu_minum_tambahan,d.dosis,d.peringatan
                   FROM mst_barang a
--                           LEFT JOIN mst_harga_perusahaan b ON(a.kode_brg=b.kode_brg  AND b.hcid=0 AND fgid=1)
                           LEFT JOIN signa c ON(c.scode=a.komposisi AND c.type=5)
                           LEFT JOIN transaksi_daily_d d ON (a.kode_brg=d.kode_brg)
                   WHERE   a.is_aktif='t' AND
                   --a.kode_brg='".$kode_brg."' AND
                   d.kode_trans='".$kode_trans."'
                --AND b.periode_start <= '".$periode_date."'
              --AND b.is_active = 't'
              --AND b.selling > 0
               GROUP BY a.nama_brg, a.kode_brg,c.sdesc,d.signa,d.jumlah
            ,d.banyak,d.signa_tambahan,d.kode_trans, d.kode_trans_d
            ORDER BY d.kode_trans_d DESC
--    LIMIT 1
           ";

           $rs  = $base->dbQuery($sql);
                   if($rs->EOF){
                                  $sql ="SELECT a.nama_brg, a.kode_brg, a.kode_satuan, a.komposisi AS zat_aktif, c.sdesc AS zat_aktif2,
                        a.dosis,
                        b.selling AS harga, a.kode_satuan AS list_satuan,d.signa,round(d.jumlah) as jumlah,d.banyak,
                        (case when d.signa_tambahan IS NULL then '' else d.signa_tambahan end ) as signa_tambahan,
            d.kode_trans, d.kode_trans_d
                   FROM mst_barang a
                           LEFT JOIN mst_harga_perusahaan b ON(a.kode_brg=b.kode_brg  AND b.hcid=0 AND fgid=1)
                           LEFT JOIN signa c ON(c.scode=a.komposisi AND c.type=5)
                           LEFT JOIN transaksi_d d ON (a.kode_brg=d.kode_brg)
                   WHERE   a.is_aktif='t' --AND a.kode_brg='".$kode_brg."'
                   AND d.kode_trans='".$kode_trans."'
                --AND b.periode_start <= '".$periode_date."'
     --AND b.is_active = 't'
              AND b.selling > 0
          LIMIT 1 ";

           $rs  = $base->dbQuery($sql);
                   }
           // echo "<pre>$sql</pre>";
            $dtJSON = array();
            if($rs->EOF)
            {
                $dtJSON['status'] = '0';
            }
            else
            {
                $dtJSON['status']      = '1';
                while(!$rs->EOF)
                {
                    $dtJSON['rs'][] = $rs->fields;
                    $rs->movenext();
                }
            }

            //$dtJSON['wakwaw'] = $sql;
            die(json_encode($dtJSON));
        }

  function sub_load_riwayat_sisa_obat($base)
  {
    // $base->db->debug = true;
    $kode_brg = $this->get_var('kode_brg');
    $pid = $this->get_var('pid');

    $sql = "SELECT TRUE AS status, td.tanggal
      FROM transaksi_daily_d tdd, transaksi_daily td, regpatient r
      WHERE tdd.kode_trans = td.kode_trans 
        AND td.noreg = r.regpid
        AND tdd.kode_brg = '$kode_brg'
        AND r.pid = $pid
        AND (
          td.tanggal::date = now()::date
          OR
					(CASE
						WHEN r.is_inpatient = 't' THEN (td.tanggal + ((tdd.duration::int - 1) * INTERVAL '1' DAY))::date >= now()::date
						ELSE (td.tanggal + ((tdd.duration::int - 1) * INTERVAL '1' DAY))::date >= (now() + INTERVAL '5' DAY)::date
					END)
        )
      LIMIT 1";
    $rs = $base->dbQuery($sql);

    $d = new dateparse;
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(array(
      'status' => $rs->fields['status'] == 't' ? true : false,
      'tanggal' => $rs->fields['tanggal'],
      'tanggal_txt' => $d->dbtstamp2stringina($rs->fields['tanggal']),
    ));
    die();
  }

}
?>


