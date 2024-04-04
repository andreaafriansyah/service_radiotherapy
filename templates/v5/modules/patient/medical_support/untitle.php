<?php

  # load class patient
  require_once('../patient.php');

  class medical_support extends patient
  {
    
    function __construct(&$base)
    {
      parent::__construct($base);
    }

    function run(&$base)
    {
      $submenu = $this->get_var('cmd');
      if (method_exists($this,"sub_$submenu") && (!eregi('run',$submenu)))
      {
        $func = "sub_$submenu";
        $this->$func($base);
      }
      else 
        $this->index($base);
    }

    function sub_print_result(&$base) {
      $mdl = $this->get_var('mdl');
      if($mdl=='lab') $tpl = $base->_get_tpl('modules/patient/medical_support/print_lab_result.html');
      else $tpl = $base->_get_tpl('modules/patient/medical_support/print_rad_result.html');
      $tpl->defineDynamicBlock('row');
      //echo $tpl->echoParsedPage(); exit;
      //$base->db->debug = 1;
      $pid = $this->get_var('pid'); //demo
      $regnum = $this->get_var('regnum');
      
      $idorder = $this->get_var('idorder');
      $jwt = create_token();

      $company =  $base->dbGetOne("select data from configs where confname='company_name'");
      $address =  $base->dbGetOne("select data from configs where confname='company_address'");
      $phone   =  $base->dbGetOne("select data from configs where confname='company_phone'");
      $city    =  $base->dbGetOne("select data from configs where confname='city'");
      $provinsi=  $base->dbGetOne("select data from configs where confname='provinsi'");
      $vimg = $base->dbgetone("SELECT data FROM configs WHERE confname = 'logo_print' ");
      $vfax=  $base->dbGetOne("select data from configs where confname='company_fax'");

      // header
      if($mdl=='lab')
        $sql = "SELECT c.name_real, (CASE WHEN b.pid=0 THEN (CASE WHEN b.sex_bebas='m' THEN 'Laki-laki' ELSE 'Perempuan' END) ELSE (CASE WHEN c.sex='m' THEN 'Laki-laki' ELSE 'Perempuan' END) END) as gender, 
                      b.pid, b.no_reg, d.name_formal, (COALESCE(e.class_name,'') || ' - ' || COALESCE(e.room_prefix,'') || ' - ' || COALESCE(e.bed_prefix::VARCHAR,'')) as class_name,
                      f.ifirm_name, b.is_inpatient, d.dept_code, b.referrer_dr, b.referrer_internal_dr, a.doctor_id,
                      (CASE WHEN b.pid=0 THEN 
                        AGE(cast(cast(b.sex_bebas as text) as timestamp))                        
                      ELSE 
                        AGE(cast(cast(c.date_birth as text) as timestamp))
                      END) as umur,
                      a.sampling_date, b.alamat_bebas, c.addr_str, 
                      (CASE WHEN b.pid=0 THEN b.kabupaten_bebas ELSE c.kabupaten END) as kota, c.addr_province,
                      a.finish_note, a.tester_id, a.perawat_id
                FROM laboratory_order_chem a, regpatient b 
                      LEFT JOIN vhotel_allbed e ON e.hbid=b.current_bed_nr
                      LEFT JOIN insurance_firm f ON f.ifirm_id=b.ifirm_id, person c, department d 
                WHERE a.regpid=b.regpid AND b.pid=c.pid AND b.current_dept_nr=d.did AND a.locid={$idorder}";
      else
        $sql = "SELECT c.name_real, a.romid as no_order,
                      (CASE WHEN b.pid=0 THEN 
                        AGE(cast(cast(b.sex_bebas as text) as timestamp))                        
                      ELSE 
                        AGE(cast(cast(c.date_birth as text) as timestamp))
                      END) as umur, a.tgl_order as tgl_periksa, a.no_scan,
                      d.name_formal, a.perujuk_id as doctor_id, d.dept_code, 
                      b.referrer_internal_dr, b.referrer_dr, 
                      (CASE WHEN b.pid=0 THEN (CASE WHEN b.sex_bebas='m' THEN 'Laki-laki' ELSE 'Perempuan' END) ELSE (CASE WHEN c.sex='m' THEN 'Laki-laki' ELSE 'Perempuan' END) END) as gender, 
                      b.pid, b.no_reg, d.name_formal, (COALESCE(e.class_name,'') || ' - ' || COALESCE(e.room_prefix,'') || ' - ' || COALESCE(e.bed_prefix::VARCHAR,'')) as class_name,
                      f.ifirm_name, b.is_inpatient, d.dept_code, b.referrer_dr, b.referrer_internal_dr,                      
                      b.alamat_bebas, c.addr_str, 
                      (CASE WHEN b.pid=0 THEN b.kabupaten_bebas ELSE c.kabupaten END) as kota, c.addr_province,
                      a.tester_id
                FROM radiologi_order_mst a, regpatient b 
                      LEFT JOIN vhotel_allbed e ON e.hbid=b.current_bed_nr
                      LEFT JOIN insurance_firm f ON f.ifirm_id=b.ifirm_id, person c, department d 
                WHERE a.regpid=b.regpid AND b.pid=c.pid AND b.current_dept_nr=d.did AND a.romid={$idorder}";
      $rs = $base->dbquery($sql);

      if($rs->fields['is_inpatient']=='t')
      {
        $dr_peminta = $this->_get_doctor_name($base,$rs->fields['doctor_id']);
      }
      else
      {
        if($rs->fields['dept_code'] == "lab" || $rs->fields['dept_code']=="rad" || $rs->fields['dept_code']=="odc")
        {
          if($rs->fields['referrer_dr']=='Dokter BMC')
          {
            $dr_peminta = $this->_get_doctor_name($base,$rs->fields['referrer_internal_dr']);
          }
          elseif($rs->fields['referrer_dr']=='Dari Luar')
          {
            $dr_peminta = $rs->fields['referrer_name'];
          }
          elseif ($rs->fields['doctor_id'] !== null) 
          {
            $dr_peminta = $this->_get_doctor_name($base,$rs->fields['doctor_id']);
          }
          else
          {
            $dr_peminta = $rs->fields['referrer_dr'];
          }
        }
        else
        {
          if ($rs->fields['doctor_id'] !== null) {
            $dr_peminta = $this->_get_doctor_name($base,$rs->fields['doctor_id']);
          } else {
            $dr_peminta = '-';
          }
        }
      }
      
      $umur = str_replace('days','hr', str_replace('mon','bln', str_replace('mons','bln', str_replace('years','thn', $rs->fields['umur']))));
      $address = ($rs->fields['pid']!=0) ? $rs->fields['addr_str']." ".$rs->fields['kota']." ".$rs->fields['addr_province'] : $rs->fields['alamat_bebas'];

      $tpl->assign(array(
        'vimg'            => $vimg,
        'company_name'    => $company,
        'company_address' => $company_address,
        'city'            => $city,
        'provinsi'        => $provinsi,
        'company_phone'   => $phone,
        'module'          => $mdl=='lab' ? 'Laboratory' : 'Radiology',
        'mdl'             => $mdl=='lab' ? 'Lab' : 'Rad',

        'no_order'        => $this->get_admit_key($rs->fields['no_order']),
        'tgl_periksa'     => date('F d, Y',strtotime($rs->fields['tgl_periksa'])),
        'no_photo'        => $rs->fields['no_scan'],
        'name_real'       => $rs->fields['name_real'],
        'gender'          => $rs->fields['gender'],
        'norm'            => ($rs->fields['pid']!=0)?$this->get_medical_record_id($rs->fields['pid']):'<em>Px Bebas</em>',
        'no_reg'          => $rs->fields['no_reg'],
        'name_formal'     => $rs->fields['name_formal'],
        'class_name'      => $rs->fields['class_name'],
        'umur'            => $umur,
        'ifirm_name'      => $rs->fields['ifirm_name'],
        'rujukan_dari'    => $dr_peminta,
        'tgl_sampling'    => date('F d, Y',strtotime($rs->fields['sampling_date'])),
        'address'         => $address,
        'tgl_selesai'     => $rs->fields['finish_date']==''?'-':date('F d, Y',strtotime($rs->fields['finish_date'])),
        'VNOTE2'          => $rs->fields['finish_note'],
        'VDOK_TESTER'     => $this->_get_doctor_name($base,$rs->fields['tester_id']),
        'VANALIS'         => $this->_get_doctor_name($base,$rs->fields['perawat_id']),
      ));

      //$base->db->debug = 1;
      // detail
      if($mdl=='lab') { // s: lab
        $sql_param = "SELECT * 
                      FROM
                        (SELECT   a.lodid,a.locid,b.finish_date,b.finish_note,c.lpid,b.regpid as reg_pas,
                                CASE when a.lpid_parent is null then
                                    a.lpid
                                ELSE
                                    a.lpid_parent
                                END as lpid_header,a.lpid_parent,
                                
                              CASE when a.lpid_parent is null then
                                e.lpgrname
                              ELSE
                                (select y.lpgrname from laboratory_param x,lab_paramgroup y where x.lpgid= y.lpgid AND x.lpid = a.lpid_parent)
                              END as lpgrname,
                              c.lpname,a.result,a.result_note,c.lpsatuan,c.data,c.nreff,a.subdata,a.is_printable,a.id_parent,a.no_urut
                              ,a.nnormal_sub,a.nnormal, c.urutan,e.lpgid, c.tipe_hasil, a.is_deplo
                        FROM  laboratory_order_chem_detail a,laboratory_order_chem b,laboratory_param c
                                      LEFT JOIN lab_paramgroup e ON(c.lpgid=e.lpgid) 
                        WHERE   a.locid=b.locid AND a.lpid=c.lpid AND a.locid={$idorder} AND a.id_parent=1) as aa 
                        WHERE 1=1 
                      ORDER BY aa.lpgid,aa.urutan,aa.lodid,aa.no_urut,aa.id_parent,aa.lpid_header,aa.lpid_parent DESC,LOWER(aa.lpname)";
        $rs = $base->dbquery($sql_param);
        $last_lpgrname = '';

        $no =1;
        $tpl->assign('VNOTE',$rs->fields['finish_note']);

        while(!$rs->EOF)
        {
          if(($last_lpgrname != $rs->fields['lpgrname']) && ($rs->fields['id_parent']==1))  
          {
            $nmgrup = explode("[",$rs->fields['lpgrname']);
            $nemgrup = TRIM($nmgrup[0]);
            $group = '<tr class="hideme">
                      <td colspan="4" class="label"> <i>'.$rs->fields['lpgrname'].'</i>
                      </td>
                    <tr>';
          }
          else
          {
            $group = '';
          }
          
          $nilai_normal = $rs->fields['nnormal'];          
          $is_header     = $base->dbGetOne("SELECT is_header FROM laboratory_param WHERE lpid=".$rs->fields['lpid']);              
          $nilai_normal  = ($is_header=='t')?'':$nilai_normal;
                      
          $result = $this->_get_nilai_hasil($rs->fields['tipe_hasil'],$rs->fields['result']);
          if($result=='Negatif') $result = "Negative";
          if($result=='Positif') $result = $rs->fields['result_note'];
          if($result=='Reactive') $result .= " (".$rs->fields['result_note'].")";
                  
          $flag_rev = $this->_get_flagging($base,$rs->fields['lpid'],$rs->fields['tipe_hasil'],$rs->fields['nnormal'],$result); 
          if ($flag_rev=='*'){
            $flag_rev = '<font color="#FF0000">'.$flag_rev.'</font>';
            $result = '<font color="#FF0000">'.$result.'</font>';
          }
          
          $sql_child="SELECT * FROM laboratory_order_chem_detail a,laboratory_param_detail b 
                      WHERE a.locid={$idorder} AND a.lpid_parent=b.lpid_parent AND a.lpid=b.lpid 
                            AND b.lpid_parent=".$rs->fields['lpid']." AND a.lpid_parent = ".$rs->fields['lpid']." AND a.id_parent=2 
                      ORDER BY b.lpid_urut";
          $rs_child=$base->dbquery($sql_child);
          $sub_no = 1;
          $sub_row ="";
                  
          while((!$rs_child->EOF)&&($is_header=='t'))
          {
            $tipe_hasil2 = $base->dbGetOne("SELECT tipe_hasil FROM laboratory_param WHERE lpid={$rs_child->fields['lpid']}");
            $lpname2 = $base->dbGetOne("SELECT lpname FROM laboratory_param WHERE lpid={$rs_child->fields['lpid']}");
            
            $lp_name2 = explode("[",$lpname2);
            $lpname2  = TRIM($lp_name2[0]);            
            $nilai_normal2 = $rs_child->fields['nnormal'];
            $is_header2     = $base->dbGetOne("SELECT is_header FROM laboratory_param WHERE lpid=".$rs_child->fields['lpid']);
            $nilai_normal2  = ($is_header2=='t')?'':$nilai_normal2;
            $result2 = $this->_get_nilai_hasil($tipe_hasil2,$rs_child->fields['result']);
            if($result2=='Negatif') $result2 = "Negative";                      
            if($result2=='Positif') $result2 = "Positif".$rs_child->fields['result_note'];
            if($result2=='Reactive') $result2 .= " (".$rs_child->fields['result_note'].")";
                  
            $flag_rev2 = $this->_get_flagging($base,$rs_child->fields['lpid'],$tipe_hasil2,$rs_child->fields['nnormal'],$result2);
            $sat2 = ($is_header2=='t')?'':$base->dbGetOne("SELECT lpsatuan FROM laboratory_param WHERE lpid=".$rs_child->fields['lpid']);
            if ($flag_rev2=='*'){
              $flag_rev2 = '<font color="#FF0000">'.$flag_rev2.'</font>';
              $result2 = '<font color="#FF0000">'.$result2.'</font>';
            }
            
            $sub_row .="<tr class='hideme'>
                          <td>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;".$lpname2."</td>
                          <td style='text-align: center;'>".$result2.' '.$flag_rev2."</td>
                          <td style='text-align: center;'>".$nilai_normal2."</td>
                          <td style='text-align: center;'>".$sat2."</td>
                          <td style='display:none;'>".(($rs_child->fields['is_deplo'] == 't') ? 'Duplo' : '')."</td>  
                        </tr>";
            $sql_child3="SELECT * FROM laboratory_order_chem_detail a,laboratory_param_detail b 
                        WHERE a.locid={$idorder} AND a.lpid_parent=b.lpid_parent AND a.lpid=b.lpid 
                              AND b.lpid_parent=".$rs_child->fields['lpid']." AND a.lpid_parent = ".$rs_child->fields['lpid']." AND a.id_parent=3 
                        ORDER BY b.lpid_urut";
            $rs_child3=$base->dbquery($sql_child3);
            $sub_no3 = 1;
                      
            while((!$rs_child3->EOF)&&($is_header2=='t'))
            {
              $tipe_hasil3 = $base->dbGetOne("SELECT tipe_hasil FROM laboratory_param WHERE lpid={$rs_child3->fields['lpid']}");
              $lpname3 = $base->dbGetOne("SELECT lpname FROM laboratory_param WHERE lpid={$rs_child3->fields['lpid']}");
              $lp_name3 = explode("[",$lpname3);
              $lpname3  = TRIM($lp_name3[0]);          
              $nilai_normal3 = $rs_child3->fields['nnormal'];
              $is_header3     = $base->dbGetOne("SELECT is_header FROM laboratory_param WHERE lpid=".$rs_child3->fields['lpid']);
              $nilai_normal3  = ($is_header3=='t')?'':$nilai_normal3;
              $result3 = $this->_get_nilai_hasil($tipe_hasil3,$rs_child3->fields['result']);
              if($result3=='Negatif') $result3 = "Negative";                          
              if($result3=='Positif') $result3 = "Positif".$rs_child3->fields['result_note'];
              if($result3=='Reactive') $result3 .= " (".$rs_child3->fields['result_note'].")";
              
              $flag_rev3 = $this->_get_flagging($base,$rs_child3->fields['lpid'],$tipe_hasil3,$rs_child3->fields['nnormal'],$result3);              
              $sat3 = ($is_header3=='t')?'':$base->dbGetOne("SELECT lpsatuan FROM laboratory_param WHERE lpid=".$rs_child3->fields['lpid']);
              if ($flag_rev3=='*'){
                $flag_rev3 = '<font color="#FF0000">'.$flag_rev3.'</font>';
                $result3 = '<font color="#FF0000">'.$result3.'</font>';
              }
              
              $sub_row .="<tr class='hideme'>
                          <td>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;".$lpname3."</td>
                          <td style='text-align: center;'>".$result3.' '.$flag_rev3."</td>
                          <td style='text-align: center;'>".$nilai_normal3."</td>
                          <td style='text-align: center;'>".$sat3."</td>
                          <td style='display:none;'>".(($rs_child3->fields['is_deplo'] == 't') ? 'Duplo' : '')."</td> 
                        </tr>";
              $sql_child4="SELECT * FROM laboratory_order_chem_detail a,laboratory_param_detail b 
                          WHERE a.locid={$idorder} AND a.lpid_parent=b.lpid_parent AND a.lpid=b.lpid 
                                AND b.lpid_parent=".$rs_child3->fields['lpid']." AND a.lpid_parent = ".$rs_child3->fields['lpid']." AND a.id_parent=4 
                          ORDER BY b.lpid_urut";
              $rs_child4=$base->dbquery($sql_child4);
              $sub_no4 = 1;
              while((!$rs_child4->EOF)&&($is_header3=='t'))
              {
                $tipe_hasil4 = $base->dbGetOne("SELECT tipe_hasil FROM laboratory_param WHERE lpid={$rs_child4->fields['lpid']}");
                $lpname4 = $base->dbGetOne("SELECT lpname FROM laboratory_param WHERE lpid={$rs_child4->fields['lpid']}");                
                $lp_name4 = explode("[",$lpname4);
                $lpname4  = TRIM($lp_name4[0]);                          
                $nilai_normal4 = $rs_child4->fields['nnormal'];
                $is_header4     = $base->dbGetOne("SELECT is_header FROM laboratory_param WHERE lpid=".$rs_child4->fields['lpid']);
                $nilai_normal4  = ($is_header4=='t')?'':$nilai_normal4;
                $result4 = $this->_get_nilai_hasil($tipe_hasil4,$rs_child4->fields['result']);
                if($result4=='Negatif') $result4 = "Negative";                              
                if($result4=='Positif') $result4 = "+".$rs_child4->fields['result_note'];
                if($result4=='Reactive') $result4 .= " (".$rs_child4->fields['result_note'].")";
                
                $flag_rev4 = $this->_get_flagging($base,$rs_child4->fields['lpid'],$tipe_hasil4,$rs_child4->fields['nnormal'],$result4);
                $sat4 = ($is_header4=='t')?'':$base->dbGetOne("SELECT lpsatuan FROM laboratory_param WHERE lpid=".$rs_child4->fields['lpid']);
                if ($flag_rev4=='*'){
                  $flag_rev4 = '<font color="#FF0000">'.$flag_rev4.'</font>';
                  $result4 = '<font color="#FF0000">'.$result4.'</font>';
                }
                
                $sub_row .="<tr class='hideme'>
                              <td>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;".$lpname4."</td>
                              <td style='text-align: center;'>".$result4.' '.$flag_rev4."</td>
                              <td style='text-align: center;'>".$nilai_normal4."</td>
                              <td style='text-align: center;'>".$sat4."</td>
                              <td style='display:none;'>".(($rs_child4->fields['is_deplo'] == 't') ? 'Duplo' : '')."</td>
                            </tr>";
                $sub_no4++;
                $rs_child4->moveNext();
              }
              $sub_no3++;
              $rs_child3->moveNext();
            }
            $sub_no++;
            $rs_child->moveNext();
          }

          $lpnem = explode("[",$rs->fields['lpname']);
          $xlpnem = TRIM($lpnem[0]);
          
          $tpl->assignDynamic('row',array(
            'VGROUP'    => $group,
            'VNAMA_PARAM' => '<b>'.$xlpnem.'</b> ',
            'VFLAG'     => $flag,
            'VRESULT'   => $result.' '.$flag_rev,
            'VSATUAN'   => ($is_header=='t')?'':$rs->fields['lpsatuan'] ,
            'VNORMAL'   => nl2br($nilai_normal),
            'VKET'      => ($rs->fields['is_deplo'] == 't') ? 'Duplo' : '',
            'VMETODE_PEMERIKSAAN' => "",
            'VSUB_PARAM'        => $sub_row
          ));

          $tpl->parseConcatDynamic('row');
          $no++;
          $last_lpgrname = $rs->fields['lpgrname'];
          $rs->moveNext();
        }
      } else { // s: rad

        $pid_folder = $this->resize_string_width($pid,$dstDigit=10,$replace="0");
        $dir    = $base->kcfg['basedir'].'upload_img_rad/'.$pid_folder;
        if(is_dir($dir)) $files = scandir($dir,1);         

        // Cari Jenis pemeriksaan radiologi   
        $sql_rad  = " select (d.rad_group_name || ' - ' || b.jenis_periksa) as jenis_periksa, a.no_scan, 
                            a.diagnosa,a.roid,a.regpid --add icep
                      FROM radiologi_order a, radiologi_setup b, radiologi_order_mst c, radiologi_group d 
                      WHERE a.rsid=b.rsid AND a.romid=c.romid AND c.romid={$idorder} AND d.rgrid=b.rgrid";
        $sql_rad .= ($roid!='') ? ' AND a.roid='.$roid : '';
        $sql_rad .= " ORDER BY a.rsid desc";
        $rs_rad = $base->dbquery($sql_rad);
      
        // jika tidak ada maka kosong
        if($rs_rad->EOF) {
          $tpl->assign('row','');
        }   
        $jns =""; $jns_lkp =""; $arrfile = "";
        $no = 1; $count = 0;
        while (!$rs_rad->EOF)
        {
          $jns .= $rs_rad->fields['jenis_periksa']."<br>";
          $diagnose = str_replace('\"','"',$rs_rad->fields['diagnosa']);

          $jml_br = substr_count($diagnose,"<br />");
          $count += ($jml_br + 1);

          if($files && is_array($files) && count($files) > 0 && is_dir($dir)) foreach($files as $k => $namafile) {
            $arrnamafile = explode('_', $namafile);            
            if($arrnamafile[2]==$rs_rad->fields['roid']) $arrfile .= $namafile."|";
          }
          $arrfile = trim($arrfile,'|');
          //$arrfile = '1708190211_8007_8644_0001.jpg'; // demo
        
          $tpl->assignDynamic('row',array(
            'VNO'       => ($jum<=1)?'':$no.'.',
            'ID'        => $no, 
            'VTEST'     => $rs_rad->fields['jenis_periksa'],
            'VDIAGNOSE' => $diagnose,
            'VPBREAK'   => '',
            'VNO_FOTO'  => $rs_rad->fields['no_scan'],
            'vroid'     => $rs_rad->fields['roid'],
            'vromid'    => $romid,
            'vregpid'   => $rs_rad->fields['regpid'],
            'DISIMAGES' => ($print=='yes')?'none':'',
            'norm_resize_string_width' => $pid_folder,
            'file'      => $arrfile
          ));
            
          $tpl->parseConcatDynamic('row');
          $rs_rad->moveNext();
          $no++;
        
        if($count >= $maxrow)
          $count = 0;
        else
          $count++;       
        }

      }

      $tpl->assign(array(
        'OLDPATH' => $base->kcfg['relpath'],
        'RELPATH' => $base->kcfg['relpath'] . 'templates/' . $_SESSION['template'],
        'PID'     => $pid,
        'REGNUM'  => $regnum,        
      ));

      # set javascript variable
      echo "<script>
              var _PATH = '".$base->kcfg['relpath'] . 'templates/' . $_SESSION['template']."';
              var _JWT = '".$jwt."';
              var _PID = '".$pid."';
              var _REGNUM = '".$regnum."';
              var _MDL = '';
              var _ISBACK = '';
            </script>";

      $tpl->echoParsedPage();
    }

    function index(&$base)
    {      
      $tpl = $base->_get_tpl('modules/patient/medical_support/medical_support.html');
      $pid = $this->get_var('pid'); 
      $regnum = $this->get_var('regnum'); 
      $regpid = $this->get_var('regpid'); 
      $mdl = $this->get_var('mdl','Lab'); 
      $jwt = create_token();
      $back = $this->get_var('back','');

      $tpl->assign(array(
        'RELPATH' => $base->kcfg['relpath'] . 'templates/' . $_SESSION['template'],
        'NAV'     => _getNav($base, $pid, $regnum, $jwt, $regpid),
        'PROFILE_HEADER'  => _getProfilePasientHeader ($base, $pid, $regnum, $jwt, $regpid),
        'PID'     => $pid,
        'REGNUM'  => $regnum,
      ));

      # set javascript variable
      echo "<script>
              var _PATH = '".$base->kcfg['relpath'] . 'templates/' . $_SESSION['template']."';
              var _JWT = '".$jwt."';
              var _PID = '".$pid."';
              var _MDL = '".$mdl."';
              var _REGNUM = '".$regnum."';
              var _ISBACK = '".$back."';
            </script>";

      $tpl->echoParsedPage();      
    }

    function sub_apiGetResultPatient($base)
    {
      # untuk function api harus validasi token dulu
      validate_token();

      $type = $this->get_var('type', 'Lab');

      switch ($type) {
        case 'Lab':
          $this->_LabData($base);
          break;

        case 'Rad':
          $this->_RadData($base);
          break;
        
        default:
          $this->_LabData($base);
          break;
      }
    }

    function _LabData($base)
    {
      $regnum = $this->get_var('regnum');
      $regnum = '1706090234';
      //$base->db->debug = 1;
      $sql = "SELECT a.locid as id_order, a.order_date, u.name_real as usercreate, (CASE WHEN b.is_inpatient='t' THEN 'IP' ELSE 'OP' END) as type_rawat
              FROM laboratory_order_chem a
                  INNER JOIN regpatient b ON b.regpid=a.regpid
                  INNER JOIN person u ON u.pid=a.create_id
              WHERE b.no_reg='{$regnum}' AND a.locid=21796
              ORDER BY a.order_date DESC";
      //echo "<pre>$sql</pre>";
      $base->dbsetMode(ADODB_FETCH_ASSOC);
      $rs = $base->db->Execute($sql);

      
      while(!$rs->EOF) {

        $sqd = "SELECT * 
                      FROM
                        (SELECT   
                                c.lpname, a.result, a.result_note, a.nnormal, c.lpsatuan,
                                e.lpgid, c.urutan, a.lodid, a.no_urut, a.id_parent, 
                                CASE when a.lpid_parent is null then
                                    a.lpid
                                ELSE
                                    a.lpid_parent
                                END as lpid_header, 
                                a.lpid_parent, 
                                c.lpid, c.is_header, c.tipe_hasil
                        FROM  laboratory_order_chem_detail a,laboratory_order_chem b,laboratory_param c
                                      LEFT JOIN lab_paramgroup e ON(c.lpgid=e.lpgid) 
                        WHERE   a.locid=b.locid AND a.lpid=c.lpid AND a.locid={$rs->fields['id_order']} AND a.id_parent=1) as aa 
                      ORDER BY aa.lpgid,aa.urutan,aa.lodid,aa.no_urut,aa.id_parent,aa.lpid_header,aa.lpid_parent DESC,LOWER(aa.lpname)";
        $base->dbsetMode(ADODB_FETCH_ASSOC);
        $rd = $base->db->Execute($sqd);
        $lpname = $rd->fields['lpname'];
        $is_header = $rd->fields['is_header'];

        

        $arrDetail = array(); $i = 0;
        while(!$rd->EOF) {          

          $sql_child = "SELECT c.lpname as sublpname2, a.result as subresult2, a.result_note as subresult_note2, 
                              a.nnormal as subnnormal2, c.lpsatuan as sublpsatuan2, c.is_header as is_header2, a.lpid,
                              c.tipe_hasil as subtipe_hasil2
                        FROM laboratory_order_chem_detail a
                            LEFT JOIN laboratory_param c ON c.lpid=a.lpid, laboratory_param_detail b 
                        WHERE a.locid={$rs->fields['id_order']} AND a.lpid_parent=b.lpid_parent AND a.lpid=b.lpid 
                              AND b.lpid_parent=".$rd->fields['lpid']." AND a.lpid_parent = ".$rd->fields['lpid']." AND a.id_parent=2 
                        ORDER BY b.lpid_urut";
          $base->dbsetMode(ADODB_FETCH_ASSOC);
          $rs_child = $base->dbquery($sql_child);
          $is_header2 = $rs_child->fields['is_header2'];
          //echo "MASUK";
          $ii = 0;
          while((!$rs_child->EOF)&&($rd->fields['is_header']=='t'))
          {
            //if($rd->fields['lpid']==89) echo "ADA";
            $sql_child3="SELECT c.lpname as subsublpname3, a.result as subsubresult3, COALESCE(a.result_note,'') as subsubresult_note3, 
                                a.nnormal as subsubnnormal3, c.lpsatuan as subsublpsatuan3, c.tipe_hasil as subsubtipe_hasil3
                        FROM laboratory_order_chem_detail a
                              LEFT JOIN laboratory_param c ON c.lpid=a.lpid, laboratory_param_detail b 
                        WHERE a.locid={$rs->fields['id_order']} AND a.lpid_parent=b.lpid_parent AND a.lpid=b.lpid 
                              AND b.lpid_parent=".$rs_child->fields['lpid']." AND a.lpid_parent = ".$rs_child->fields['lpid']." AND a.id_parent=3 
                        ORDER BY b.lpid_urut";
            $base->dbsetMode(ADODB_FETCH_ASSOC);
            $rs_child3=$base->dbquery($sql_child3);

            $iii = 0;
            while((!$rs_child3->EOF)&&($rs_child->fields['is_header2']=='t'))
            {
              $subsubresult = $this->_get_nilai_hasil($rs_child3->fields['subsubtipe_hasil3'], $rs_child3->fields['subsubresult3']);
              if($subsubresult=='Negatif') $subsubresult = "Negative";
              if($subsubresult=='Positif') $subsubresult = $rs_child3->fields['subsubresult_note3'];
              if($subsubresult=='Reactive') $subsubresult .= " (".$rs_child3->fields['subsubresult_note3'].")";

              $subsubflag_rev = $this->_get_flagging($base, $rs_child3->fields['lpid'], $rs_child3->fields['subsubtipe_hasil3'], $rs_child3->fields['subsubnnormal3'], $subsubresult); 
              if ($subsubflag_rev=='*') $rs_child3->fields['subsubflag3'] = 'text-danger';
              else $rs_child3->fields['subsubflag3'] = '';

              $arrDetail[$i]['subArr3'][$ii]['subsubArr3'][$iii] = $rs_child3->fields;

              $iii++;
              $rs_child3->moveNext();
            }

            $subresult = $this->_get_nilai_hasil($rs_child->fields['subtipe_hasil2'], $rs_child->fields['subresult2']);
            if($subresult=='Negatif') $subresult = "Negative";
            if($subresult=='Positif') $subresult = $rs_child->fields['subresult_note2'];
            if($subresult=='Reactive') $subresult .= " (".$rs_child->fields['subresult_note2'].")";

            $subflag_rev = $this->_get_flagging($base, $rs_child->fields['lpid'], $rs_child->fields['subtipe_hasil2'], $rs_child->fields['subnnormal2'], $subresult); 
            if ($subflag_rev=='*') $subflag = 'text-danger';
            else $subflag = '';

            if($rs_child->fields['is_header2']=='t') {
              $arrDetail[$i]['subArr3'][$ii]['sublpname3'] = $rs_child->fields['sublpname2'];
              $arrDetail[$i]['subArr3'][$ii]['subresult3'] = '';
              $arrDetail[$i]['subArr3'][$ii]['subresult_note3'] = '';
              $arrDetail[$i]['subArr3'][$ii]['subnnormal3'] = '';
              $arrDetail[$i]['subArr3'][$ii]['sublpsatuan3'] = '';
              $arrDetail[$i]['subArr3'][$ii]['subflag3'] = '';
            } elseif($rd->fields['is_header']=='t') {
              $arrDetail[$i]['subArr2'][$ii]['sublpname2'] = $rs_child->fields['sublpname2'];
              $arrDetail[$i]['subArr2'][$ii]['subresult2'] = $rs_child->fields['subresult2'];
              $arrDetail[$i]['subArr2'][$ii]['subresult_note2'] = $rs_child->fields['subresult_note2'];
              $arrDetail[$i]['subArr2'][$ii]['subnnormal2'] = $rs_child->fields['subnnormal2'];
              $arrDetail[$i]['subArr2'][$ii]['sublpsatuan2'] = $rs_child->fields['sublpsatuan2'];
              $arrDetail[$i]['subArr2'][$ii]['subflag2'] = $subflag;
            } else {

            }

            $ii++;
            $rs_child->moveNext();
          }

          $result = $this->_get_nilai_hasil($rd->fields['tipe_hasil'], $rd->fields['result']);
          if($result=='Negatif') $result = "Negative";
          if($result=='Positif') $result = $rd->fields['result_note'];
          if($result=='Reactive') $result .= " (".$rd->fields['result_note'].")";

          $flag_rev = $this->_get_flagging($base, $rd->fields['lpid'], $rd->fields['tipe_hasil'], $rd->fields['nnormal'], $result); 
          if ($flag_rev=='*') $rd->fields['flag'] = 'text-danger';
          else $rd->fields['flag'] = '';

          if($is_header2=='t') {
            $arrDetail[$i]['lpname3'] = $rd->fields['lpname'];
            $arrDetail[$i]['result3'] = '';
            $arrDetail[$i]['result_note3'] = '';
            $arrDetail[$i]['nnormal3'] = '';
            $arrDetail[$i]['lpsatuan3'] = '';
            $arrDetail[$i]['flag'] = '';
          } elseif($is_header=='t') {
            $arrDetail[$i]['lpname2'] = $rd->fields['lpname'];
            $arrDetail[$i]['result2'] = $rd->fields['result'];
            $arrDetail[$i]['result_note2'] = $rd->fields['result_note'];
            $arrDetail[$i]['nnormal2'] = $rd->fields['nnormal'];
            $arrDetail[$i]['lpsatuan2'] = $rd->fields['lpsatuan'];
            $arrDetail[$i]['flag'] = $flag;
          } else {
            $arrDetail[$i] = $rd->fields;
          }

          $i++;
          $rd->moveNext();
        }

        

        //echo "<pre>";
        //print_r($arrDetail);
        //echo "</pre>";

        //echo '$is_header & $lpname : '. $is_header . " & {$lpname},  is_header2: " . $is_header2;

        if($is_header2=='t') {
          $rs->fields['Arr3'] = $arrDetail;
        } elseif($is_header=='t') {          
          $rs->fields['Arr2'] = $arrDetail;
        } else {          
          $rs->fields['Arr1'] = $arrDetail;
        }

        $rs->fields['id'] = $rs->fields['id_order'];
        $rs->fields['no_order'] = $rs->fields['type_rawat'].'-LAB#' . $this->get_admit_key($rs->fields['id_order']);
        $rs->fields['order_date'] = date('F d, Y',strtotime($rs->fields['order_date']));
        $res['LabResult'][] = $rs->fields;

        $rs->moveNext();
      }

      header('Content-Type: application/json');
      die(json_encode((object)$res));
    }

    function _RadData($base)
    {
      //$base->db->debug = 1;
      $pid = intval($this->get_var('pid'));
      $regnum = $this->get_var('regnum', '1801210055');
      $regnum = '1711020022';

      $pid_folder = $this->resize_string_width($pid,$dstDigit=10,$replace="0");
      $dir    = $base->kcfg['basedir'].'upload_img_rad/'.$pid_folder;      
      if(is_dir($dir)) $files = scandir($dir,1);

      $sql = "SELECT a.romid as id_order, a.tgl_order, 
                    (SELECT y.name_real FROM radiologi_order x, person y WHERE x.create_id=y.pid AND x.romid=a.romid LIMIT 1) as usercreate, 
                    (CASE WHEN b.is_inpatient='t' THEN 'IP' ELSE 'OP' END) as type_rawat
              FROM radiologi_order_mst a
                  INNER JOIN regpatient b ON b.regpid=a.regpid
              WHERE b.no_reg='{$regnum}'
              ORDER BY a.tgl_order DESC";
      //echo "<pre>$sql</pre>";
      $base->dbsetMode(ADODB_FETCH_ASSOC);
      $rs = $base->db->Execute($sql);

      //$res['ResultPatient'] = array();
      while(!$rs->EOF) {
        $sqd = "SELECT b.jenis_periksa, a.diagnosa, a.no_scan, a.roid
                FROM radiologi_order a
                    INNER JOIN radiologi_setup b ON b.rsid=a.rsid
                WHERE a.romid='{$rs->fields['id_order']}'";
        $base->dbsetMode(ADODB_FETCH_ASSOC);
        $rd = $base->db->Execute($sqd);

        $arrDetail = array();
        while(!$rd->EOF) {

          $rd->fields['norm_resize_string_width'] = $pid_folder;          

          if($files && is_array($files) && count($files) > 0) foreach($files as $k => $namafile) {
            $arrnamafile = explode('_', $namafile);            
            if($arrnamafile[2]==$rd->fields['roid']) $arrfile .= $namafile."|";
          }
          $rd->fields['file'] = trim($arrfile,'|');
          $rd->fields['file'] = '1708190211_8007_8644_0001.jpg';

          $arrDetail[] = $rd->fields;

          $rd->moveNext();
        }

        $rs->fields['RadResultDetail'] = $arrDetail;

        $rs->fields['no_order'] = $rs->fields['type_rawat'].'-RAD#' . $this->get_admit_key($rs->fields['id_order']);
        $rs->fields['order_date'] = date('F d, Y',strtotime($rs->fields['tgl_order']));
        $res['RadResult'][] = $rs->fields;

        $rs->moveNext();
      }

      header('Content-Type: application/json');
      die(json_encode((object)$res));
    }

  }

  auto_exec(__FILE__);