<?php
Base::loadClass('dateparse');
/**
 *
 * @author Megaloman
 * @since 09 September 2018
 */
class other_support extends patient
{
    var $tpl = null;
  var $modname = "facility";
    var $page_msg = "";
  
    function other_support(&$base, $submenu = '')
    {
        if (!defined('BASE_LOADED')) {
            die('person/patient/other_support: base class not loaded');
        }
        parent::Modules();

        $function = "sub_$submenu";
        if (method_exists($this, $function)) {
            $this->$function($base);
        } else {
            htmldie("person/patient/other_support: undefined method $func");
        }
    }
  
    function sub_controller(&$base)
    {
        $submenu = $this->get_var('cmd');
        $function = "sub_$submenu";
        if (method_exists($this, $function) &&
            (!eregi('controller', $submenu)))
        {
            $this->$function($base);
        } else {
            $this->sub_admit_other_support($base);
        }
    }
  
  function sub_view_flow(&$base)
    {
        $tpl =& $base->_get_tpl('patient_flow.html');
        $this->tpl =& $tpl;
    }

    function sub_admit_other_support($base)/*{{{*/
  {
    $pid = $this->get_var('pid');
    $is_perj = $this->get_var('is_perj');

    if ($pid == '')
    {
      $this->tpl = $base->getMessagePage('Harap memilih pasien.');
      return;
    }

    $pid = @intval($pid);
    $did = $this->get_var('did');

    // cek blackist
    if($this->_is_blackist($base, $pid) == 't') die('<script language="javascript">alert(\'Status pasien dalam daftar hitam! (blacklist) \'); window.top.location.replace(\''.$base->kcfg['url'].'index5.php#m/patient/patient_profile/?pid='.$pid.'\');</script>');

    $set_mode = $base->dbgetone("select data from configs_rs where confname = 'pendaftaran_dan_tpa'");

    if($set_mode == 't'){
      $tpl = $base->_get_tpl('patient_form_admit_other_support.html');
    }else{
      $tpl = $base->_get_tpl('patient_form_admit_other_support_ori.html');
    }
    $tpl->assign('TIPE',$this->get_var('tipe'));
    $tpl->assign('ERR_MSG','');
    if ($this->page_msg != '')
    {
      $tpl->assign('ERR_MSG', $this->page_msg);
    }

    //admit menu
    $tpl->Assign('ADMIT', $this->_get_admit_menu($base,$pid,'f',$is_perj), 'template');
    //medis menu
    if($pid==0)
    {
      $tpl->assign(array(
        'MED_MENU' =>" ",
        'VDISP'    =>"none",
        'Ya'=>$base->getLang('ya'),
      ));
    }
    else
    {
      $tpl->Assign('MED_MENU', $this->_get_med_menu($base,null), 'template');
    }

    //edit icep 15-3-12
    if($this->get_var('rujukan') == 1) {
      $tpl->assign(array(
        'VRUJUK_DALAM' =>"CHECKED",
        'VRUJUK_LUAR' =>"",
        'VRUJUK_SENDIRI' =>""
      ));
    }elseif($this->get_var('rujukan') == 2) {
      $tpl->assign(array(
        'VRUJUK_LUAR' =>"CHECKED",
        'VRUJUK_DALAM' =>"",
        'VRUJUK_SENDIRI' =>""
      ));
    }elseif($this->get_var('rujukan') == 3) {
      $tpl->assign(array(
        'VRUJUK_LUAR' =>"",
        'VRUJUK_DALAM' =>"",
        'VRUJUK_SENDIRI' =>"CHECKED"
      ));
    } else {
      $tpl->assign(array(
        'VRUJUK_LUAR' =>"",
        'VRUJUK_DALAM' =>"",
        'VRUJUK_SENDIRI' =>""
      ));
    }

    $sql = "SELECT * FROM person WHERE pid='$pid'";
    $rs = $base->dbquery($sql);

    $d = new DateParse();

    $this->_fill_static_patient_admit($base,$tpl);
    $this->_fill_dynamic_patient_admit($base,$pid,$rs,$d,$tpl);
    $this->_fill_static_registrasi_other_support($base,$tpl);

    $d = $this->get_var('d',date('j'));
    $m = $this->get_var('m',date('m'));
    $y = $this->get_var('y',date('Y'));

    if ($d && $m && $y) $tstamp = mktime(date('G'),0,0,$m,$d,$y);
    else $tstamp = time();

    $reload_str = "onChange=\"window.location.replace('?mod=patient_admit_radiologi&cmd=admit_radiologi&tipe=4&pid={$pid}&did='+{$did}+'&d='+d.options[d.selectedIndex].value+'&m='+m.options[m.selectedIndex].value+'&y='+y.options[y.selectedIndex].value+'&".MYSID ."');\"";


    $tgls = "<select name=\"d\" disabled=\"\" $reload_str>\r\n" .
              dateparse::get_combo_option_date($d) .
            "</select>\r\n";
    $tgls .= "<select name=\"m\" disabled=\"\" $reload_str>\r\n" .
              dateparse::get_combo_option_month($m) .
            "</select>\r\n";
    $tgls .= "<select name=\"y\" disabled=\"\" $reload_str>\r\n" .
              dateparse::get_combo_option_year($y,date('Y'),date('Y')+1) .
            "</select>\r\n";
    $tpl->Assign('VTGLREG',$tgls);

    loadclass('modules.doctorservice');
    $ds = new doctorservice($base);

    $sesi = $ds->get_available_session($base,$did,$tstamp);
    $dsid = $this->get_var('dsid');
    $jstr = "<script language=\"javascript\">\r\nvar antri=new Array();\r\nvar astatus=new Array();\r\n";
    $strs = "<select name=\"dsid\" class=\"textbox\" onChange=\"var a=this.options[this.selectedIndex].value;if (antri[a]) {antrian.innerHTML=antri[a] + ' pasien ' + astatus[a];nomer_urut.value=(intval(antri[a])+1);nourut.innerHTML=(intval(antri[a])+1)}else{ antrian.innerHTML='[".$base->getLang('jadwal tidak terdaftar')."]';nomer_urut.value=1;nourut.innerHTML='1';}\">\r\n";
    $jml_antri = "?";
    $i = 0;
    $default_antrian = "?";
    //die($dsid.'');
    $select = ($dsid != '')?"":"selected";
    $strs .= "<option $select></option>\r\n";

    foreach ($sesi as $k=>$v)
    {
      if ($dsid != '')
      {
        $v['selected'] = '';
        if ($dsid == $v['dsid'])
        {
          $v['selected'] = 'selected';
        }
      }
      $jstr .= "antri[{$v['dsid']}] = '<strong>{$v['jml']}</strong>';\r\n";
      $jstr .= "astatus[{$v['dsid']}] = '<font color=red>{$v['status']}</font>';\r\n";
      $strs .= "<option value='{$v['dsid']}' {$v['selected']}>{$v['jadwal']}</option>\r\n";
      if ($v['selected'] != '')
      {
        $dsid = $v['dsid'];
        $jml_antri = $v['jml'] . ' <font color=red>'. $v['status'].'</font>';
        $doctor_id = $v['doctor_id'];
      }
      if ($i == 0)
      {
        $default_antrian = $v['jml'];
        $default_doctor_id = $v['doctor_id'];
      }
      $i++;
    }
    $strs  .= "</select>\r\n";

    $jstr .= "</script>\r\n";


    $nourut = 1;
    if (($jml_antri == "?") && ($default_antrian != "?"))
    {
      $jml_antri = "<strong>$default_antrian</strong> pasien"; //row pertama pasti ke select
      $nourut = intval($default_antrian) + 1;
    }
    elseif ($jml_antri != "?")
    {
      $nourut = $jml_antri + 1;
      $jml_antri = "<strong>$jml_antri</strong> pasien";
    }

    if ($jml_antri == "?")
    {
      $jml_antri = '['.$base->getLang('jadwal tidak terdaftar').']';
    }

    // cek dokter
    $d = $this->get_var('d',date('j'));
    $m = $this->get_var('m',date('m'));
    $y = $this->get_var('y',date('Y'));

    if($doc_id=='')$doc_id =@intval($this->get_var('doctor_id'));
    if($dsid=='')$dsid = @intval($this->get_var('dsid'));
    if ($did =='')$did = @intval($this->get_var('did'));
    //die($dsid.'');

    //cek jadwal sebelumnya berdasarkan tanggal dan jam
    $sql = "select a.* from doctor_unschedule a,all_doctor_schedule b
               where a.pid='$doc_id' and b.dsid='$dsid' and (select EXTRACT(month from mulai))='$m'
                         and '$d' BETWEEN (select EXTRACT(day from mulai)) and (select EXTRACT(day from akhir))
                         and (select EXTRACT(year from mulai))='$y'
                         and (b.start_hour BETWEEN (select EXTRACT(hour from mulai)) and (select EXTRACT(hour from akhir)) or b.end_hour BETWEEN (select EXTRACT(hour from mulai)) and (select EXTRACT(hour from akhir)))";

    $rs_cek = $base->dbquery($sql);
    $id_dok = $rs_cek->fields['pid'];
    $str_doc =($rs_cek->fields['pid'] == $doc_id && $doc_id !='')? "".$base->getLang('Dokter sedang berhalangan')."": '';

    //dokter cadangan
    $sql_doc_cad = "select a.nama,a.pid from list_dokter a,doctor_dept b where a.empid=b.empid
                                and a.is_discharged='f' AND a.is_dead='f' and b.did='$did' and a.pid !='$doc_id'";
    $rs= $base->dbquery($sql_doc_cad);
    $str_doc_backup = $rs->getmenu2('doc_cad',$doc_cad,true,false,0,'');

    $dok_backup = ($str_doc !='' )?   "<tr valign=\"top\"><td align=\"left\" bgcolor=\"EAF6EC\">".$base->getLang('Dokter Pengganti')."</td><td colspan=\"3\" align=\"left\" bgcolor=\"#F5F5F5\">".$str_doc_backup."</td></tr>": "";

    //icep 02012014
    $tester_id = $this->get_var('doctor_id');
    $doctor_op = $this->get_var('doctor_op');
		$add_drad = '';
		if($did = 115)$add_drad.= " AND is_doctor='t'";
    $sql_drad = "SELECT nama,pid FROM list_dokter_perawat WHERE is_discharged IS NOT TRUE AND is_dead IS NOT TRUE ".$add_drad." ORDER BY UPPER(nama)";
    $rs_drad = $base->dbquery($sql_drad);    
    $DOC_LIST = $rs_drad->getMenu2('doctor_id',$tester_id,true,false,0,'id="doctor_id"');

    $rs_dradop = $base->dbquery($sql_drad);
    $DOC_OP = $rs_dradop->getMenu2('doctor_op',$doctor_op,true,false,0,'id="doctor_op"');

    $tpl->assign(array(
        'DISABLE_DOCTOR'=>($str_doc !='')? 'true':'false',
        'DID'=>$_GET['did'],
        'VDOKTER' => $str,
        'SESI'    => $jstr . $strs,
        'NOURUT'    => $nourut,
        'SID' =>MYSID,
        'CEK_DOK'=>$str_doc,
        'DOC_CADANGAN'=>$dok_backup,
        'MM'=>$m,
        'DD'=>$d,
        'YY'=>$y,
        'DDOCTOR_ID'=>($this->get_var('doctor_id') =='' && $default_doctor_id !='')? $default_doctor_id : $this->get_var('doctor_id'),
        'DDSID'=>($this->get_var('dsid')=='')?$dsid:$this->get_var('dsid'),
        'DDID'=>$did,
        'Ya'  =>$base->getLang('ya'),
        'Ringkasan_Klinis'=>$base->getLang('Resume Klinis'),
        'Luar Brawijaya'=>$base->getLang('Luar R.S.'),
        'Inisiatif_Sendiri'=>$base->getLang('Inisiatif Sendiri'),
        'Set_Pemeriksaan_Radiologi'=>$base->getLang('Set Pemeriksaan Radiologi'),
        'Tidak'=>$base->getLang('Tidak'),
        'Permintaan_Test_Cito'=>$base->getLang('Permintaan Test Cito'),
        'VANTRI'  => $jml_antri,
        'CBDOKTER'  => $DOC_LIST,
        'CBDOKTEROP'  => $DOC_OP,
    ));

    //list dokter penunjang lainnya
    $sql = "SELECT a.nama,a.pid FROM list_dokter a,doctor_dept b, department c WHERE a.empid=b.empid AND b.did=c.did AND c.dept_type='1' AND c.is_dept_list='3'";
    $rs = $base->dbquery($sql);
    $tpl->assign('LSTDOKTER',$rs->getMenu2('doctor_id',$doctor_id,true,false,0,'class="textbox"'));
    //list dokter perujuk
    $sql = "SELECT a.nama,a.pid FROM list_dokter a";
    $rs = $base->dbquery($sql);
    $tpl->assign('DLIST',$rs->getMenu2('rujuk_id','',true,false,0,'class="textbox"'));

    $tpl->Assign('RADIOLOGI',''.$base->getLang('Set Pemeriksaan Radiologi').'!');
    $sqlparam = "SELECT * FROM radiologi_setup ORDER BY rsid";
    $rsradio = $base->dbquery($sqlparam);
    $terisi = FALSE;
    $p = $_SESSION['radiologi'];
    $total = 0;
    while (!$rsradio->EOF) {
      $paramid = $p[$rsradio->fields['rsid']];
      if ($paramid)
      {
        $terisi = TRUE;
        $total+=$rsradio->fields['stdprice'];
        $tpl->AssignDynamic('radio',array(
                        'VALUE_RADIO_ID' => $rsradio->fields['rsid'],
                        'VALUE_RADIO' => $rsradio->fields['jenis_periksa']
                  ));
        $tpl->parseConcatDynamic('radio');
      }
      $rsradio->moveNext();
    }
    $tpl->assign('VTOTAL',$total);
    if (is_array($p))
    {
      $_SESSION['radiologi'] = '';
      unset($_SESSION['radiologi']);
    }
    if (!$terisi)
    {
      $tpl->assign('radio','');
    }

    $this->tpl = $tpl;
  }/*}}}*/
  
  function _fill_static_registrasi_other_support($base,&$tpl)/*{{{*/
  {
    $cury = date('Y',time());
    $sy = $cury-1;
    $ey = $cury+1;

    $jml = $this->Get_Jumlah_Antri_Other_Support($base);
    $num = $jml+1;

    $sql = "SELECT * FROM department WHERE dept_code='rad'";
    $rs = $base->dbquery($sql);

    $d = $this->get_var('d',date('j'));
    $m = $this->get_var('m',date('m'));
    $y = $this->get_var('y',date('Y'));

    if ($d && $m && $y) $tstamp = mktime(date('G'),0,0,$m,$d,$y);

    $dates = getdate($tstamp);
    $numday = $dates['wday'];

    $tpl->assign(array(

      'LIHAT_JADWAL_DOKTER' => $base->getLang('Lihat Jadwal Dokter'),
      'REGISTRASI'  => $base->getLang('REGISTRASI PENUNJANG'),
      'h_penunjang' => $base->dbGetOne("select UPPER(name_formal) from department where did = " . $this->get_var('did')),
      'PID'  => $this->get_var('pid'),
      'SESI' => $rs->fields['start_hour'] .' - '.$rs->fields['end_hour'],
      'JUMLAH_ANTRI' => $base->getLang('Jumlah Antrian'),
      'VANTRI' => ' '.$jml,
      'DID'=>$rs->fields['did'],
      'NOURUT' => $num,
      'VNUMDAY'=>$numday,
      'DAY'     =>  $d,
      'MONTH'   =>  $m,
      'YEAR'    =>  $y,
      'DATENOW'  => dateparse::get_combo_option_date(date('d',time())),
      'MONTHNOW'  => dateparse::get_combo_option_month(date('m',time())),
      'YEARNOW'  => dateparse::get_combo_option_year($cury,$sy,$ey),
      'TIMENOW'  => date('H:i',time()),
      'SAVE'  => $base->getLang('Simpan'),
      'TUTUP'   => $base->getLang('Tutup'),
  'Dokter Pemeriksa'  => $base->getLang('Dokter Pemeriksa'),//icep
      'SID' => MYSID
    ));
  }/*}}}*/

  function Get_Jumlah_Antri_Other_Support($base)/*{{{*/
  {
    $sql ="SELECT COUNT(a.ptid)
           FROM patient_tindakan a, regpatient b
           WHERE
                a.regpid=b.regpid AND b.is_discharged='f' AND
                a.tgl_tindakan > (date (NOW())-interval '1 days') AND
                a.tgl_tindakan < (date(NOW())+interval '24 hours') 
           GROUP BY a.regpid";
    return $base->dbGetOne($sql);
  }/*}}}*/

  function sub_searchTindakan($base) /*{{{*/
  {
    $did = $this->get_var('did');
    $doc_id = $this->get_var('doc_id');
    if($doc_id > 0) $ttid = $base->dbGetone("SELECT ttid FROM person WHERE pid = $doc_id");
    if( $ttid == '' || $doc_id == 0 ) $ttid = 1;
    $ifirm_id = $this->get_var('ifirm_id');
    if($ifirm_id > 0) $fgid = $base->dbGetone("SELECT fgid FROM insurance_firm WHERE ifirm_id = $ifirm_id");
    if( $fgid == '' ) $fgid = 1;
    $periode  = 'now()';
    $q   = $this->get_var('q');
    
    $sql = "SELECT a.ptiid as id, x.name_formal || ' : ' || a.tdkname as value
                  ,(SELECT d.tarif_tdk
                    FROM poly_tdk_tarif d
                    WHERE d.ptiid = a.ptiid AND d.periode_start <= '$periode' AND d.is_active IS TRUE AND d.hcid = 0 AND d.fgid = $fgid AND d.ttid = $ttid
                    ORDER BY d.periode_start DESC LIMIT 1) as tarif
            FROM poly_tdk_list a
              INNER JOIN poly_tdk_list_sub c ON (c.ptiid = a.ptiid)
              INNER JOIN (SELECT * FROM poly_tdk_sub b INNER JOIN department c ON c.did = b.did WHERE b.did = $did) x ON x.ptsid = c.ptsid
            WHERE a.is_del IS FALSE AND LOWER(a.tdkcode||a.tdkname) LIKE LOWER('%$q%') 
            ORDER BY x.name_formal || ' : ' || a.tdkname";
    $sql = "SELECT x.id, x.value FROM ($sql) x WHERE COALESCE(x.tarif,0) > 0 ORDER BY x.value";
    $r = $base->db->Execute($sql);
          
    $rs  = $base->dbQuery($sql);
    while(!$rs->EOF)
    {    
      echo $rs->fields['value'].'|'.$rs->fields['id']."\n";       
      $rs->moveNext();
    }
    die();
  }/*}}}*/
  
    
  function sub_popup_tambah_facility($base)/*{{{*/
    {
        $tpl = $base->_get_tpl('select_facility.html');
        $tpl->defineDynamicBlock(array('row'));
        $keyw = strtolower($this->get_var('keyw',''));
        $tpl->assign(array(
        'SID'  => MYSID,
        'KEYW' => $keyw,
        ));
    
    if($keyw!='') $addsql = " AND ( lower(a.tdkname) LIKE lower('%$keyw%') OR lower(a.tdkcode) LIKE lower('%$keyw%')) ";
    
    $sql = "SELECT a.ptiid,a.tdkname,a.tdkcode 
          FROM poly_tdk_list a , poly_tdk_list_sub b , poly_tdk_sub c, department d
          WHERE a.ptiid = b.ptiid AND
              b.ptsid = c.ptsid AND
              c.did = d.did AND
              lower(d.dept_code) = 'facility'
              ".$addsql."
          ORDER BY LOWER(a.tdkname)";
                  
    if(!empty($this->P))  
            $arr=$this->P;
        else if(!empty($this->Q)) 
            $arr=$this->Q;
        $p = new TeraNavbar($base,'row');
        $p->show_page_num = false;
        $rs = $p->Execute($sql,($base->kcfg['maxnum']),($base->kcfg['maxnum']));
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
          $tpl->assign('row',"<tr><td colspan='6'>".$base->getLang('Data tidak ditemukan')."</td></tr>");
        }
    $no = ($this->get_var('row')*$base->kcfg['maxnum'])+1;
        while (!$rs->EOF)
        {
            $tpl->AssignDynamic('row', array(
      'VNO'    => $no++,
      'VTDKNAME' => $rs->fields['tdkname'],
      'VTDKCODE' => $rs->fields['tdkcode'],
      'VPTIID'   => $rs->fields['ptiid'],
            ));
            $tpl->parseConcatDynamic('row');
            $rs->moveNext();
    }
        $this->tpl = $tpl;
    }/*}}}*/
  
    function sub_act_admit_other_support(&$base) /*{{{*/
    {
      // if($_SESSION['userdata']->pid=='1') $base->db->debug = true;
      $pid = $this->get_var('pid');
      $rsid_arr = $this->get_var('rsid');
      $tstamp = mktime(date('H'),date('i'),date('s'),$this->get_var('mm'),$this->get_var('dd'),$this->get_var('yy'));
      $reg_date = date('Y-m-d H:i:s',$tstamp);
      $date_now = date('Y-m-d');
      $cito = $this->get_var('cito');
      $is_perj = $this->get_var('is_perj');
      $doctor_id = $this->get_var('doctor_id'); 
      $ptiid = $this->get_var('ptiid'); // array tindakan

      $tpa_id = $this->get_var('tpa_id', '', 'txt');
      $firm_tpa = $this->get_var('firm_tpa', '', 'txt');
      $coorporate = $this->get_var('coorporate', '', 'txt');

      $is_config_tpa = $base->dbGetone("select data from configs_rs a where a.confname = 'pendaftaran_dan_tpa'");

      if(count($ptiid) == 0) {
          die('<script language="javascript">
                alert(\'Pilih dulu nama pemeriksaannya!\');
                window.history.go(-1);
              </script>');
      }

      $cek = (@intval($pid)==0) ? '' : $this->check_is_admitted($base,$pid);
      if ($cek  != '')
      {
        $this->tpl = $cek;
        return;
      }


      //ambil regpid yg baru diinput
      $sql = "SELECT nextval('regpatient_regpid_seq')";
      $regpid = $base->dbGetOne($sql);

      // cek tanggal dan jam
      $dreg = date('Y-m-d',$tstamp);
      if (date('Y-m-d',$tstamp) <= $date_now)
      {
        if ($dreg < $date_now) {
          $this->page_msg = "<script language=javascript>alert(\"".$base->getLang('Tidak boleh memilih waktu sebelum Hari sekarang')." ! $dreg : $date_now\");</script>";
          return $this->sub_admit_radiologi($base);
        }
      }

      $rujukan = $this->get_var('rujukan');
      if($rujukan == '1')//dr dari dalam
      {
        $ref_dr = "Dalam R.S.";
        $ref_name = "";
        $ref_ind_per = "";
        $ref_addr = "";
        $rdid = NULL;
        $ref_int_dr = $this->get_var('rujuk_id');
        $ref_spesialis = "";
      }elseif($rujukan == '2'){  //dr dari luar
        $ref_dr = "Dari Luar";
        // FT-228456-TC93583-CR_2425_-_Perubahan_Fitur_Rujukan_(Adjustment_Salesforce)[AI] START
        // nama_luar_alm adalah field Nama Institusi yang sebenarnya dipakai di template (bukan nama_luar,
        // yang merupakan field lain milik section Faskes BPJS - beda konteks)
        $ref_name = $this->get_var('nama_luar_alm');
        $ref_addr = $this->get_var('alm_luar');
        // rdid yang disimpan harus leaf (Sub Asal Rujukan kalau ada), bukan Asal Rujukan mentah -
        // sesuai aturan parent (FASKES/KOMUNITAS) tidak boleh punya data perujuk langsung
        $sub_tipe_luar = $this->get_var('sub_tipe_luar', '', 'int');
        $rdid = $sub_tipe_luar ? $sub_tipe_luar : $this->get_var('id_luar', '', 'int');
        // FT-228456-TC93583-CR_2425_-_Perubahan_Fitur_Rujukan_(Adjustment_Salesforce)[AI] END
        // FT-236929-TC98696-Environment_Testing_Salesforce[AI] START
        // individu_perujuk diisi otomatis dari teks Nama Perujuk yang dipilih di dropdown mapping (plnprid), bukan freetext manual lagi
        $ref_ind_per = $this->get_var('individu_perujuk');
        // FT-236929-TC98696-Environment_Testing_Salesforce[AI] END
        $ref_int_dr = "";
        $ref_spesialis = $this->get_var('specialist_id');
      }elseif($rujukan == '3'){ //keinginan sendiri
        $ref_dr = "Keinginan Sendiri";
        $ref_name = "";
        $ref_ind_per = "";
        $ref_addr = "";
        $rdid = NULL;
        $ref_int_dr = "";
        $ref_spesialis = "";
      }

      $reg_pro = $this->get_var('pros_msk');
      $ref_notes = $this->get_var('catatan');
      $pay = $this->get_var('pay');
      $no_urut = $this->get_var('nomer_urut');//die("nourut:".$no_urut);// di form gak ada nomer_urut
      $create_id = $_SESSION['userdata']->pid;
      $curr_dept = $this->get_var('did');

      $record = array();
      $record['regpid']=$regpid;
      $record['pid']=$pid;
      // FT-228456-TC93583-CR_2425_-_Perubahan_Fitur_Rujukan_(Adjustment_Salesforce)[AI] START
      // autosave perujuk (luar rs) - DINONAKTIFKAN, sama seperti di act_admit_jalan/registrasi_radiologi/registrasi_laboratory/registrasi_rehab/mcu/registrasi_hemo.
      // Institusi (perujuk_luar) sekarang hanya boleh dibuat lewat masterdata, tidak lagi auto-create di sini.
      /*
      if($rujukan==2 && $this->get_var('plid')=="")
      {
        $sql_cek_perujuk = "select * from perujuk_luar where telp='{$this->get_var('telp_luar')}'";
        $rs_cek_perujuk = $base->dbQuery($sql_cek_perujuk);

        if($rs_cek_perujuk->EOF)
        {
          $plid = $base->dbGetOne("select nextval('perujuk_luar_plid_seq')");
          $_POST['plid'] = $plid;

          if ($is_config_tpa == 't') {
            $sql_rujuk = "insert into perujuk_luar(plid,nama,individu_perujuk,telp,alamat,tipe_perujuk,specialist_id,create_id,modify_id)
                              values({$plid},'{$this->get_var('nama_luar')}','{$this->get_var('individu_perujuk')}','{$this->get_var('telp_luar')}','{$this->get_var('alm_luar')}',{$this->get_var('id_luar')},{$this->get_var('specialist_id')},{$_SESSION['userdata']->pid},{$_SESSION['userdata']->pid})";
          } else {
            $sql_rujuk = "insert into perujuk_luar(plid,nama,individu_perujuk,telp,alamat,tipe_perujuk,create_id,modify_id)
                values({$plid},'{$this->get_var('nama_luar')}','{$this->get_var('individu_perujuk')}','{$this->get_var('telp_luar')}','{$this->get_var('alm_luar')}',{$this->get_var('id_luar')},{$_SESSION['userdata']->pid},{$_SESSION['userdata']->pid})";
          }

          $ok = $base->dbQuery($sql_rujuk);
        } else {
          $plid = $rs_cek_perujuk->fields['plid'];
          $ref_name = $rs_cek_perujuk->fields['nama'];
          $ref_ind_per = $rs_cek_perujuk->fields['individu_perujuk'];
          $ref_addr = $rs_cek_perujuk->fields['alamat'];
          if ($is_config_tpa == 't') {
            $ref_spesialis = $rs_cek_perujuk->fields['specialist_id'];
          }
        }
      }
      */
      // FT-228456-TC93583-CR_2425_-_Perubahan_Fitur_Rujukan_(Adjustment_Salesforce)[AI] END

      $record['id_perujuk_luar'] = $this->get_var('plid', $plid);
      $record['current_dept_nr']=$curr_dept;
      //*RIO* $record['doctor_id']=$doc_id;
      $record['doctor_id']=$doctor_id; //icep
      $record['reg_date']=$reg_date;
      $record['referrer_dr']=$ref_dr;
      $record['reg_procedure']=$reg_pro;
      $record['referrer_internal_dr']=$ref_int_dr;
      $record['referrer_name']=$ref_name;
      $record['referrer_individu_perujuk'] = $ref_ind_per;
      $record['referrer_address']=$ref_addr;
      $record['rdid']=$rdid;
      $record['referrer_notes']=$ref_notes;
      //$record['financial_class']=$pay;
      $record['create_id']=$create_id;
      $record['modify_id']=$_SESSION['userdata']->pid;
      $record['status']=$no_urut; // jadi ke sininya kosong karena nomer_urut gak ada
      $record['ifirm_id'] = (!empty($this->P['ifirm_id'])) ? (int) $this->P['ifirm_id'] : 'null';

      $record['firm_member'] = $this->get_var('firm_member');
      $record['bagian'] = $this->get_var('bagian');
      $record['subgroup'] = $this->get_var('subgroup');
      $record['nopeg'] = $this->get_var('nopeg');
      $record['nama_pegawai'] = $this->get_var('nama_pegawai');
      $record['hub_pegawai'] = $this->get_var('hub_pegawai');
      $record['nama_bebas'] = $this->get_var('nama_bebas');
      $record['alamat_bebas'] = $this->get_var('alamat_bebas');
      $record['sex_bebas'] = $this->get_var('sex_bebas');
      #$record['lahir_bebas'] =(@intval($pid)==0)? $this->get_var('lahir_bebas_yy')."-".$this->get_var('lahir_bebas_mm')."-".$this->get_var('lahir_bebas_dd'):"";
      $record['lahir_bebas']  = (@intval($pid)==0) ? "'".$this->get_var('lahir_bebas')."'" : "";
      // by icep 15-3-12
      $record['mobile_nr_bebas']  = (@intval($pid)==0)? $this->get_var('mobile_nr_bebas') : '';
      $record['ph_code_bebas']  = (@intval($pid)==0)? $this->get_var('ph_code_bebas') : '';
      $record['ph_nr_bebas']    = (@intval($pid)==0)? $this->get_var('ph_nr_bebas') : '';
      $record['kartu_pasien'] = ($this->get_var('kartu_pasien')=='t')? $this->get_var('kartu_pasien'): 'f'; // add icep 100413
      $record['surat_rujukan'] = $this->get_var('surat_rujuk','f');
      $record['firm_txt'] = $this->get_var('firm_txt');

      // promo
      $record['plid'] = ($this->get_var('promo_plid') > 0) ? $this->get_var('promo_plid') : NULL;
      $record['pmid'] = ($this->get_var('pmid') > 0) ? $this->get_var('pmid') : NULL;
      // END - PROMO

      $record['tpa_id']			= $tpa_id;

      // S: Asuransi TPA
      $firm_tpa_raw = $this->get_var('firm_tpa', '', 'txt');

      if (strpos($firm_tpa_raw, 'IF_') === 0) {
        $record['firm_tpa']        = intval(substr($firm_tpa_raw, 3));
        $record['firm_tpa_source'] = 'insurance_firm';
      } elseif (strpos($firm_tpa_raw, 'MA_') === 0) {
        $record['firm_tpa']        = intval(substr($firm_tpa_raw, 3));
        $record['firm_tpa_source'] = 'master_asuransi';
      } else {
        $record['firm_tpa']        = '';
        $record['firm_tpa_source'] = '';
      }
      // E: Asuransi TPA

      $record['coorperate_id'] =$coorporate;

      // set by kel
      $is_admission = 0;
      foreach($_SESSION['userdata']->group as $k => $v) {
        // lab, rad,mcu,hemo
        if(($v!=38) || ($v!=43) || ($v!=80) || ($v!=96)) $is_admission = 1;
      }

      if($is_admission==1) $record['is_admission'] = 'f';
      else $record['is_admission'] = 't';

      if ($dreg == $date_now)
      {
        $record['is_perjanjian'] = ($is_perj!='')?$is_perj:'f';
      }

      if (!is_int($doc_id))
      {
        $sql = "select * from regpatient where regpid = -1 ";
        $rs = $base->dbquery($sql);
        $sqli = $base->db->getInsertSQL($rs,$record);
      }

      //$base->db->debug = false; # DEBUG
      $base->kcfg['soft_error'] = true;
      $base->db->beginTrans();

      $ok = $base->dbquery($sqli);

      // insert penunjang lain
      $hcid   = $this->get_patient_default_hcid($base, $regpid);
      if( $record['ifirm_id'] == 'null' ) {
        $fgid = "1";
      } else {
        $fgid = $base->dbGetone("SELECT b.fgid FROM regpatient a, insurance_firm b WHERE a.ifirm_id = b.ifirm_id AND a.regpid = $regpid");
      }
      $ttid = $base->dbGetone("SELECT ttid FROM person WHERE pid = $doctor_id");
      if( $ttid == '' || $doc_id == 0 ) $ttid=1;
      $periode_date = $this->_get_tanggal_periode_tarif($base,$regpid,$reg_date);

      $record = array();
      $record['tgl_tindakan']     = $reg_date;
      $record['regpid']           = $regpid;
      $record['doctor_id']        = ($doctor_id == '')? 0 :$doctor_id;
      $record['diagnosa']         = $this->get_var('catatan','');
      $record['create_id']        = $this->S['userdata']->pid;
      $record['modify_id']        = $this->S['userdata']->pid;
      $record['paket_id']         = $this->get_var('paket_id', null);
      $record['is_tub']           = $foc;
      $record['did']              = $curr_dept;

      // khusus penunjang
      $record['order_status'] = 'f';

      # cek tarif
      if( !empty($ptiid) )
      {
        $sql_tindakan = "select * from patient_tindakan where 1 = 2";
        $rs_tindakan = $base->dbquery($sql_tindakan);

        $sqli = array();
        foreach( $ptiid as $k => $v )
        {
          $record['ptiid']  = $v;
          $record['jumlah'] = 1;
          $tdkname = $base->dbGetOne('SELECT tdkname FROM poly_tdk_list WHERE ptiid = '.$v);

          $check_sql = "SELECT pttid,tarif_tdk
                        FROM poly_tdk_tarif
                        WHERE hcid = $hcid AND fgid = $fgid AND ttid = $ttid AND ptiid = $v
                          AND DATE(periode_start) <= DATE('".$periode_date."') AND COALESCE(tarif_tdk,0) > 0
                          AND is_active = 't'
                        ORDER BY periode_start DESC
                        LIMIT 1";

          $check_rs  = $base->db->Execute($check_sql);
          $tarifnya  = $check_rs->fields['tarif_tdk'];
          $pttid_new = $check_rs->fields['pttid'];

          # kalau masih kosong coba cek tarif group standard
          if( ($tarifnya == null) || ($tarifnya < 1) )
          {
            $check_sql = "SELECT pttid,tarif_tdk
                          FROM poly_tdk_tarif
                          WHERE hcid = $hcid AND fgid = 1 AND ttid = $ttid
                            AND ptiid = $v AND DATE(periode_start) <= DATE('".$periode_date."')
                            AND COALESCE(tarif_tdk,0) > 0
                            AND is_active = 't'
                          ORDER BY periode_start DESC
                          LIMIT 1";
            $check_rs  = $base->db->Execute($check_sql);
            $tarifnya  = $check_rs->fields['tarif_tdk'];
            $pttid_new = $check_rs->fields['pttid'];
          }

          # kalau masih kosong, batal input
          if( ($tarifnya == null) || ($tarifnya < 1) )
            die(json_encode(array('success'=>false, 'msg'=>'BELUM ADA TARIF untuk tindakan : '.$tdkname)));

          $record['pttid'] = $pttid_new;

          $sqli= $base->db->getInsertSQL($rs_tindakan, $record);
          if($ok) $ok = $base->dbquery($sqli);
          else break;

        } // end foreach

      } // end if ptiid

      if(!$ok)
      {
        $emsg = $base->db->errormsg();
        $base->db->rollBackTrans();
        die($emsg);
        $this->page_msg = ("<script language=javascript>window.alert('".$base->getLang('Ada Kesalahan pengisian form')." !');window.location.replace('?mod=patient_select_soap&soap=y&page=identity&pid=".$pid."');</script>");
      }

      if($base->db->debug)
      {
        $base->db->rollBackTrans();
        die('END OF DEBUG');
      }

      if ($ok)
      {
        $base->db->commitTrans();

        // FT-228456-TC93583-CR_2425_-_Perubahan_Fitur_Rujukan_(Adjustment_Salesforce)[AI] START
        // catat Asal Rujukan (rdid) - dan Nama Perujuk (plnprid) kalau ada institusinya - ke perujuk_luar_registrasi_ref
        if ($rujukan == 2 && $rdid)
        {
          $plnprid = $this->get_var('plnprid', '', 'int');
          $sudah_ada = $base->dbGetOne("SELECT COUNT(plrrid) FROM perujuk_luar_registrasi_ref WHERE regpid = {$regpid}");
          if ($sudah_ada < 1)
          {
            $rs_plrr = $base->dbQuery("SELECT * FROM perujuk_luar_registrasi_ref WHERE 1=2");
            $rec_plrr = array();
            // FT-236929-TC98696-Environment_Testing_Salesforce[AI] START
            // field kedua disimpan sbg plid_child (DOKTER/PRIVATE_INSURANCE/FASKES) atau mnpid (tipe lain) -
            // keduanya entitas asli (perujuk_luar.plid / mst_nama_perujuk.mnpid), bukan lagi ID tabel mapping
            $plid_parent = $this->get_var('plid', '', 'int');
            $rdid_code = $this->get_effective_referrer_dept_code($base, $rdid);
            $rec_plrr['plid_parent'] = $plid_parent ? $plid_parent : null;
            if ($rdid_code == 'DOKTER' || $rdid_code == 'PRIVATE_INSURANCE' || $rdid_code == 'FASKES') $rec_plrr['plid_child'] = $plnprid ? $plnprid : null;
            else $rec_plrr['mnpid'] = $plnprid ? $plnprid : null;
            // FT-236929-TC98696-Environment_Testing_Salesforce[AI] END
            $rec_plrr['rdid']    = $rdid;
            $rec_plrr['regpid']  = $regpid;
            $base->dbQuery($base->db->getInsertSQL($rs_plrr, $rec_plrr));
          }
        }
        // FT-228456-TC93583-CR_2425_-_Perubahan_Fitur_Rujukan_(Adjustment_Salesforce)[AI] END
      }
      else
      {
        $e = $base->db->errormsg();
        $this->page_msg = "<script language=javascript>alert('Error: $e');</script>";
        $base->db->rollbackTrans();
        $base->kcfg['soft_error'] = false;
        return $this->sub_admit_radiologi($base);
      }

      if ($ok){
        if($_SESSION['userdata']->pid==1) echo "Tracer OK";
        LoadClass('modules.person.patient.printpopup');
        $tpr = new PrintPopUp($base,'do_nothing');
        $tpr->tmp_regpid = $this->Q['regpid'];
        $tpr->sub_print_tracer($base);
      }

      $regnum = $base->dbGetOne("SELECT no_reg FROM regpatient WHERE regpid = ".$regpid);
      die('<script language="javascript">
        window.top.location.replace(\'index5.php#m/patient/registration_detail/?pid='.$pid.'&regpid='.$regpid.'&regnum='.$regnum.'&'.MYSID.'\');
      </script>');
      
     
    } /*}}}*/

}
?>
