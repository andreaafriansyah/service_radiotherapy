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

    //  if($this->S['userdata']->pid == 1) $base->db->debug = true;
	    $mdl = $this->get_var('mdl');
	    $idorder = $this->get_var('idorder');
      if($mdl=='lab') {
	  $tpl = $base->_get_tpl('modules/patient/medical_support/print_lab_result.html');
      } else if( $mdl == 'rdt') {
      	 $cek_echo = $base->dbGetone("SELECT rtsid FROM radio_therapy_order WHERE rtomid = ".$idorder);
           $tpl = $base->_get_tpl('modules/patient/medical_support/print_rdt_result.html');

      }else{
	      $cek_echo = $base->dbGetone("SELECT rsid FROM radiologi_order WHERE romid = ".$idorder);
      	$rsid_echo = $base->dbGetone("SELECT data FROM configs_rs WHERE confname = 'rsid_echo'");

	      $arr_rsid_echo = explode(',', $rsid_echo);
	      if (in_array($cek_echo, $arr_rsid_echo)){
        	$tpl = $this->_get_tpl('modules/patient/medical_support/print_rad_result_echo.html');
              }
	      else{
	      	$tpl = $base->_get_tpl('modules/patient/medical_support/print_rad_result.html');
	      }
      }
      $tpl->defineDynamicBlock(array('row','rprint'));
      //echo $tpl->echoParsedPage(); exit;

      $sqp = "SELECT is_doctor, is_nurse FROM person WHERE pid = " . $this->S['userdata']->pid;
      $rp = $base->dbquery($sqp);

      if($rp->fields['is_doctor']=='t' || $rp->fields['is_nurse']=='t') $tpl->assign('rprint','');

      //$base->db->debug = 1;
      $pid = $this->get_var('pid'); //demo
      $regnum = $this->get_var('regnum');
      
//      $idorder = $this->get_var('idorder');
      $jwt = create_token();

      $company =  $base->dbGetOne("select data from configs where confname='company_name'");
      $address =  $base->dbGetOne("select data from configs where confname='company_address'");
      $phone   =  $base->dbGetOne("select data from configs where confname='company_phone'");
      $city    =  $base->dbGetOne("select data from configs where confname='city'");
      $provinsi=  $base->dbGetOne("select data from configs where confname='provinsi'");
      $vimg = $base->dbgetone("SELECT data FROM configs WHERE confname = 'logo_print' ");
      $vfax=  $base->dbGetOne("select data from configs where confname='company_fax'");

      // header
      if($mdl=='lab') {
        $sql = "SELECT c.name_real, (CASE WHEN b.pid=0 THEN (CASE WHEN b.sex_bebas='m' THEN 'Laki-laki' ELSE 'Perempuan' END) ELSE (CASE WHEN c.sex='m' THEN 'Laki-laki' ELSE 'Perempuan' END) END) as gender, 
                      b.pid, b.no_reg, d.name_formal, (COALESCE(e.class_name,'') || ' - ' || COALESCE(e.room_prefix,'') || ' - ' || COALESCE(e.bed_prefix::VARCHAR,'')) as class_name,
                      f.ifirm_name, b.is_inpatient, d.dept_code, b.referrer_dr, b.referrer_internal_dr, a.doctor_id,
                      (CASE WHEN b.pid=0 THEN 
                        AGE(cast(cast(b.lahir_bebas as text) as timestamp))                        
                      ELSE 
                        AGE(cast(cast(c.date_birth as text) as timestamp))
                      END) as umur,
                      a.sampling_date, b.alamat_bebas, c.addr_str, 
                      (CASE WHEN b.pid=0 THEN b.kabupaten_bebas ELSE c.kabupaten END) as kota, c.addr_province,
                      a.finish_note, a.tester_id, a.perawat_id, b.regpid, b.no_reg as regnum 
                FROM laboratory_order_chem a, regpatient b 
                      LEFT JOIN vhotel_allbed e ON e.hbid=b.current_bed_nr
                      LEFT JOIN insurance_firm f ON f.ifirm_id=b.ifirm_id, person c, department d 
                WHERE a.regpid=b.regpid AND b.pid=c.pid AND b.current_dept_nr=d.did AND a.locid={$idorder}";
      } else if($mdl == 'rdt') {
      	 $sql = "SELECT c.name_real, a.rtomid as no_order,
                      (CASE WHEN b.pid=0 THEN 
                        AGE(cast(cast(b.lahir_bebas as text) as timestamp))                        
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
                      a.tester_id, b.regpid, b.no_reg as regnum,a.hasil,a.tipe_echo
                FROM radio_therapy_order_mst a, regpatient b 
                      LEFT JOIN vhotel_allbed e ON e.hbid=b.current_bed_nr
                      LEFT JOIN insurance_firm f ON f.ifirm_id=b.ifirm_id, person c, department d 
		WHERE a.regpid=b.regpid AND b.pid=c.pid AND b.current_dept_nr=d.did AND a.rtomid={$idorder}";

      }else {
        $sql = "SELECT c.name_real, a.romid as no_order,
                      (CASE WHEN b.pid=0 THEN 
                        AGE(cast(cast(b.lahir_bebas as text) as timestamp))                        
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
                      a.tester_id, b.regpid, b.no_reg as regnum,a.hasil,a.tipe_echo
                FROM radiologi_order_mst a, regpatient b 
                      LEFT JOIN vhotel_allbed e ON e.hbid=b.current_bed_nr
                      LEFT JOIN insurance_firm f ON f.ifirm_id=b.ifirm_id, person c, department d 
		WHERE a.regpid=b.regpid AND b.pid=c.pid AND b.current_dept_nr=d.did AND a.romid={$idorder}";
	}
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

      $rs->fields['finish_note'] = $base->dbGetOne("SELECT teks FROM lab_hasil_teks WHERE kode_test = '{{$idorder}'");

      $hasil_echo = unserialize($rs->fields['hasil']);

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

	'hasil1'  => $hasil_echo['hasil1'],
			'hasil2'  => $hasil_echo['hasil2'],
			'hasil3'  => $hasil_echo['hasil3'],
			'hasil4'  => $hasil_echo['hasil4'],
			'hasil5'  => $hasil_echo['hasil5'],
			'hasil6'  => $hasil_echo['hasil6'],
			'hasil7'  => $hasil_echo['hasil7'],
			'hasil8'  => $hasil_echo['hasil8'],
			'hasil9'  => $hasil_echo['hasil9'],
			'hasil10'  => $hasil_echo['hasil10'],
			'hasil11'  => $hasil_echo['hasil11'],
			'hasil12'  => $hasil_echo['hasil12'],
			'hasil13'  => $hasil_echo['hasil13'],
			'hasil14'  => $hasil_echo['hasil14'],
			'hasil15'  => $hasil_echo['hasil15'],
			'hasil16'  => $hasil_echo['hasil16'],
			'hasil17'  => $hasil_echo['hasil17'],
			'hasil18'  => $hasil_echo['hasil18'],
			'hasil19'  => $hasil_echo['hasil19'],
			'hasil20'  => $hasil_echo['hasil20'],
			'hasil21'  => $hasil_echo['hasil21'],
			'hasil22'  => $hasil_echo['hasil22'],
			'hasil23'  => $hasil_echo['hasil23'],
			'hasil24'  => $hasil_echo['hasil24'],
			'hasil25'  => $hasil_echo['hasil25'],
			'hasil26'  => $hasil_echo['hasil26'],
			'hasil27'  => $hasil_echo['hasil27'],
			'hasil28'  => $hasil_echo['hasil28'],
			'hasil29'  => $hasil_echo['hasil29'],
			'hasil30'  => $hasil_echo['hasil30'],
			'hasil31'  => $hasil_echo['hasil31'],
			'hasil32'  => $hasil_echo['hasil32'],
			'hasil33'  => $hasil_echo['hasil33'],
			'hasil34'  => $hasil_echo['hasil34'],
			'hasil35'  => $hasil_echo['hasil35'],
			'hasil36'  => $hasil_echo['hasil36'],

			'DISP_CHILD'     =>$rs->fields['tipe_echo']==1?'':none,
            'DISP_OLD'     =>$rs->fields['tipe_echo']==2?'':none,
      ));

      //$base->db->debug = 1;
      // detail
      if($mdl=='lab') { // s: lab
        /*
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
        */
        $sql = "SELECT a.no_urut, a.nama_pemeriksaan, a.hasil, a.normal, a.unit, a.type
                  FROM lab_hasil a
                  WHERE a.no_kunjungan = ?
                  ORDER BY a.no_urut";
          $base->dbsetMode(ADODB_FETCH_ASSOC);
          $rs = $base->db->Execute($sql,array($idorder));

          while(!$rs->EOF)
          {
            $output = mb_convert_encoding($rs->fields['unit'], 'UTF-8', 'WINDOWS-1252');
            $rs->fields['unit'] = htmlentities($output);

            if($rs->fields['type'] == 'H') $pemeriksaan = '<b>'.str_replace(' ','&nbsp;',$rs->fields['nama_pemeriksaan']).'</b>';
            elseif($rs->fields['type'] == 'P') $pemeriksaan = '<b>'.str_replace(' ','&nbsp;',$rs->fields['nama_pemeriksaan']).'</b>';
            else $pemeriksaan = str_replace(' ','&nbsp;',$rs->fields['nama_pemeriksaan']);

            /*
            $data[$rs->fields['no_urut']] = array(
              //'lpid' => $rs->fields['lpid'],
              'lpname' => $pemeriksaan,
              //'flag'  => $flag_rev,
              'result'  => $rs->fields['hasil'],
              'satuan'  => $rs->fields['unit'],
              'nilai_normal'  => $rs->fields['normal'],
              //'is_header' => $is_header,
              //'sub' => $sub
            );
            */

            $tpl->assignDynamic('row',array(
              //'VGROUP'    => $group,
              'VNAMA_PARAM' => $pemeriksaan,
              //'VFLAG'     => $flag,
              'VRESULT'   => $rs->fields['hasil'],
              'VSATUAN'   => $rs->fields['unit'],
              'VNORMAL'   => nl2br($rs->fields['normal']),
              //'VKET'      => ($rs->fields['is_deplo'] == 't') ? 'Duplo' : '',
              //'VMETODE_PEMERIKSAAN' => "",
              //'VSUB_PARAM'        => $sub_row
            ));

            $tpl->parseConcatDynamic('row');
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
      $tpl->defineDynamicBlock(array('dyn_tab_medical_support','dyn_div_medical_support'));
      $pid = $this->get_var('pid'); 
      $regnum = $this->get_var('regnum'); 
      $regpid = $this->get_var('regpid'); 
      $mdl = $this->get_var('mdl','Lab'); 
      $jwt = create_token();
      $back = $this->get_var('back','');

      $is_bill = _getIsBill($base,$regpid);

      $tpl->assign(array(
        'RELPATH' => $base->kcfg['relpath'] . 'templates/' . $_SESSION['template'],
        'NAV'     => _getNav($base, $pid, $regnum, $jwt, $regpid),
        'PROFILE_HEADER'  => _getProfilePasientHeader ($base, $pid, $regnum, $jwt, $regpid),
        'PID'     => $pid,
        'REGNUM'  => $regnum,
        'RANDOM_ID'=> uniqid('',true),
      ));

      $sql = " SELECT did,dept_code,name_formal FROM department WHERE dept_type='1' AND is_dept_list='3' ORDER BY name_short";
      $base->dbsetMode(ADODB_FETCH_ASSOC);
      $rs = $base->db->Execute($sql);

      if($rs->EOF) $tpl->assign('dyn_tab_medical_support','');
      while(!$rs->EOF) {
        $tpl->assignDynamic('dyn_tab_medical_support', $rs->fields);
        $tpl->parseConcatDynamic('dyn_tab_medical_support');

        $tpl->assignDynamic('dyn_div_medical_support', array(
          'div_dept_code' => $rs->fields['dept_code'],
        ));
        $tpl->parseConcatDynamic('dyn_div_medical_support');
        $rs->moveNext();
      }

      # set javascript variable
      echo "<script>
              var _PATH = '".$base->kcfg['relpath'] . 'templates/' . $_SESSION['template']."';
              var _JWT = '".$jwt."';
              var _PID = '".$pid."';
              var PID = '".$pid."';
              var USER_ID = '".$this->S['userdata']->pid."';
              var _MDL = '".$mdl."';
              var _REGPID = '".$regpid."';
              var REGPID = '".$regpid."';
              var _REGNUM = '".$regnum."';
              var _ISBACK = '".$back."';
              var _ISBILL = '".$is_bill."';
            </script>";

      $tpl->echoParsedPage();      
    }

    function sub_apiGetResultPatient($base)
    {
      # untuk function api harus validasi token dulu
      # validate_token();

      $type = $this->get_var('type', 'Lab');

      switch ($type) {
        case 'Pro':
          $this->_ProData($base);
          break;

        case 'Equ':
          $this->_EquData($base);
          break;

         case 'Lab':
          $this->_LabData($base);
          break;

        case 'LabPa':
          $this->_LabDataPa($base);
          break;

        case 'Rad':
          $this->_RadData($base);
          break;

        case 'Med':
          $this->_MedData($base);
          break;

        case 'Hemo':
          $this->_HemoData($base);
          break;

        case 'Rehab':
          $this->_RehabData($base);
          break;

        case 'Gizi':
          $this->_GiziData($base);
          break;

        /* s : coding_darah */
        case 'Darah':
          $this->_DarahData($base);
          break;
        /* e : coding_darah */

        case 'All':
          $this->_AllData($base);
          break;
        
        default:
          $this->_MedicalSupportData($base, $type);
          break;
      }
    }

    function _LabDataOld($base)
    {
      $regnum = $this->get_var('regnum');
      $regnum = '1703140204';
      //$base->db->debug = 1;
      $sql = "SELECT a.locid as id_order, a.order_date, u.name_real as usercreate, (CASE WHEN b.is_inpatient='t' THEN 'IP' ELSE 'OP' END) as type_rawat, b.pid, b.regpid, b.no_reg as regnum 
              FROM laboratory_order_chem a
                  INNER JOIN regpatient b ON b.regpid=a.regpid
                  INNER JOIN person u ON u.pid=a.create_id
              WHERE b.no_reg='{$regnum}' --AND a.locid=10801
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
        $is_header = $rd->fields['is_header'];
        
        $arrDetail = array(); $i = 0;
        while(!$rd->EOF) {

          $sqd_child1 = "SELECT c.lpname, a.result, a.result_note, a.nnormal, c.lpsatuan, c.is_header, a.lpid, c.tipe_hasil
                        FROM laboratory_order_chem_detail a
                            LEFT JOIN laboratory_param c ON c.lpid=a.lpid, laboratory_param_detail b 
                        WHERE a.locid={$rs->fields['id_order']} AND a.lpid_parent=b.lpid_parent AND a.lpid=b.lpid 
                              AND b.lpid_parent=".$rd->fields['lpid']." AND a.lpid_parent = ".$rd->fields['lpid']." AND a.id_parent=2 
                        ORDER BY b.lpid_urut";
          $base->dbsetMode(ADODB_FETCH_ASSOC);
          $rd_child1 = $base->dbquery($sqd_child1);
          $child1_header = $rd_child1->fields['is_header'];

          $ii = 0; $subArr2 = false;
          while((!$rd_child1->EOF)&&($rd->fields['is_header']=='t'))
          {

            $sqd_child2 = "SELECT c.lpname, a.result, a.result_note, a.nnormal, c.lpsatuan, c.is_header, a.lpid, c.tipe_hasil
                            FROM laboratory_order_chem_detail a
                                  LEFT JOIN laboratory_param c ON c.lpid=a.lpid, laboratory_param_detail b 
                            WHERE a.locid={$rs->fields['id_order']} AND a.lpid_parent=b.lpid_parent AND a.lpid=b.lpid 
                                  AND b.lpid_parent=".$rd_child1->fields['lpid']." AND a.lpid_parent = ".$rd_child1->fields['lpid']." AND a.id_parent=3 
                            ORDER BY b.lpid_urut";
            $base->dbsetMode(ADODB_FETCH_ASSOC);
            $rd_child2=$base->dbquery($sqd_child2);
            $child2_header = $rd_child2->fields['is_header'];

            $iii = 0; $subArr3 = false;
            while((!$rd_child2->EOF)&&($rd_child1->fields['is_header']=='t'))
            {

              $arrDetail['Arr'][$i]['subArr'][$ii]['subsubArr'][$iii]['subsublpname'] = $rd_child2->fields['lpname'];

              $iii++; $subArr3 = true;
              $rd_child2->moveNext();
            }

            if($subArr3) {
              $subArr3 = true;
              //$arrDetail['Arr'][$i]['subArr'][$ii]['sublpname'] = $rd_child1->fields['lpname'];
            } else {
              $subArr2 = true;
              //$arrDetail['Arr'][$i]['subArr'][$ii]['sublpname'] = $rd_child1->fields['lpname'];
            }

            $subresult = $this->_get_nilai_hasil($rd_child1->fields['tipe_hasil'], $rd_child1->fields['result']);
            if($subresult=='Negatif') $subresult = "Negative";
            if($subresult=='Positif') $subresult = $rd_child1->fields['result_note'];
            if($subresult=='Reactive') $subresult .= " (".$rs_child->fields['result_note'].")";

            $subflag_rev = $this->_get_flagging($base, $rd_child1->fields['lpid'], $rd_child1->fields['tipe_hasil'], $rd_child1->fields['nnormal'], $subresult); 
            if ($subflag_rev=='*') $rd_child1->fields['flag'] = 'text-danger';
            else $rd_child1->fields['flag'] = '';

            $arrDetail['Arr'][$i]['subArr'][$ii]['sublpname'] = $rd_child1->fields['lpname'];
            $arrDetail['Arr'][$i]['subArr'][$ii]['subresult'] = $rd_child1->fields['result'];
            $arrDetail['Arr'][$i]['subArr'][$ii]['subresult_note'] = $rd_child1->fields['result_note'];
            $arrDetail['Arr'][$i]['subArr'][$ii]['subnnormal'] = $rd_child1->fields['nnormal'];
            $arrDetail['Arr'][$i]['subArr'][$ii]['sublpsatuan'] = $rd_child1->fields['lpsatuan'];
            $arrDetail['Arr'][$i]['subArr'][$ii]['subflag'] = $rd_child1->fields['flag'];

            $ii++; 
            $rd_child1->moveNext();
          }

          /*if($subArr3) $arrDetail['Arr'][$i]['lpname'] = $rd->fields['lpname'];
          elseif($subArr2) $arrDetail['Arr'][$i]['lpname'] = $rd->fields['lpname'];
          else $arrDetail['Arr'][$i]['lpname'] = $rd->fields['lpname'];*/

          $result = $this->_get_nilai_hasil($rd->fields['tipe_hasil'], $rd->fields['result']);
          if($result=='Negatif') $result = "Negative";
          if($result=='Positif') $result = $rd->fields['result_note'];
          if($result=='Reactive') $result .= " (".$rd->fields['result_note'].")";

          $flag_rev = $this->_get_flagging($base, $rd->fields['lpid'], $rd->fields['tipe_hasil'], $rd->fields['nnormal'], $result); 
          if ($flag_rev=='*') $rd->fields['flag'] = 'text-danger';
          else $rd->fields['flag'] = '';

          $arrDetail['Arr'][$i]['lpname'] = $rd->fields['lpname'];
          $arrDetail['Arr'][$i]['result'] = $rd->fields['result'];
          $arrDetail['Arr'][$i]['result_note'] = $rd->fields['result_note'];
          $arrDetail['Arr'][$i]['nnormal'] = $rd->fields['nnormal'];
          $arrDetail['Arr'][$i]['lpsatuan'] = $rd->fields['lpsatuan'];
          $arrDetail['Arr'][$i]['flag'] = $rd->fields['flag'];

          $i++;
          $rd->moveNext();
        }

        $id_order = $rs->fields['id_order'];
        $no_order= $rs->fields['type_rawat'].'-LAB#' . $this->get_admit_key($rs->fields['id_order']);
        $order_date = date('F d, Y',strtotime($rs->fields['order_date']));

        $pid = $rs->fields['pid'];
        $regpid = $rs->fields['regpid'];
        $regnum = $rs->fields['regnum'];

        $rs->fields = $arrDetail;

        $rs->fields['id'] = $id_order;
        $rs->fields['id_order'] = $id_order;
        $rs->fields['no_order'] = $no_order;
        $rs->fields['order_date'] = $order_date;
        $rs->fields['pid'] = $pid;
        $rs->fields['regpid'] = $regpid;
        $rs->fields['regnum'] = $regnum;

        $res['LabResult'][] = $rs->fields;

        $rs->moveNext();
      }

      header('Content-Type: application/json');
      die(json_encode((object)$res));
    }

    function _LabData($base)
    {
      //validate_token();
      # $base->db->debug = true;
      $pid = $this->get_var('pid');
      $regpid = $this->get_var('regpid');
      $regnum = $this->get_var('regnum');
      $param = $this->get_var('param','regpid');

      $site = $this->get_var('site','','txt');
      $rs_name = $base->dbGetOne("select data from configs where confname='company_name_sort'");
      if($site == 'allSite'){
	    $pid_primary = $base->dbGetOne("SELECT coalesce(primary_pid,0) as primary_pid FROM person WHERE pid = ".$pid);
	    $site_initial = $base->dbGetOne("SELECT data from configs_rs WHERE confname = 'inisial_site'");

	    LoadClass('modules.konsolidasi');
	    $console = new konsolidasi($base);
	    $console->Q['pid'] = $pid_primary;
	    $console->Q['site_initial'] = $site_initial;

	    $dataLabPatient = $console->sub_searchDataLab($base);
	    $returnConsole = json_decode($dataLabPatient, true);
      }

      if($param=='regpid' || $param=='reload') $addsql = " AND b.regpid=?";
      elseif($param=='all') $addsql = " AND b.pid=?";

      $sql = "SELECT a.locid, a.order_date, a.sampling_date, (CASE WHEN b.is_inpatient='t' THEN 'IP' ELSE 'OP' END) as type_rawat,
                    get_doctor_name(a.tester_id) as nama_dokter, c.name_real as usercreate, d.name_real as nama_confirm,
                    b.pid, b.regpid, b.no_reg as regnum, a.is_valid  ,a.is_finished,f.name_real as confirm_by,e.confirm_date
                    , json_agg(json_build_object('signer_id', y.pid, 'signer_name_real', z.name_real, 'sign_url', y.sign_url)) AS data_signer
                    , (CASE
                      WHEN bool_and(y.signer_status = 1) THEN 2
                      WHEN bool_or(y.signer_status = 1) THEN 1
                      WHEN x.edid IS NOT NULL THEN 0
                      ELSE -1
                    END) AS esign_status, a.tester_id
              FROM laboratory_order_chem a
                  INNER JOIN regpatient b ON b.regpid=a.regpid
                  LEFT JOIN person c ON c.pid=a.create_id
                  LEFT JOIN person d ON d.pid=a.valid_by
								  LEFT JOIN 
              		(
                  	SELECT a.locid,c.confirm_pid,c.confirm_date 
                  	FROM laboratory_order_chem a 
                  	JOIN laboratory_order_chem_detail b ON (a.locid = b.locid)
                  	LEFT JOIN bill_patient_row c ON (c.bill_id = b.lodid AND c.bphid = 4)
                  	WHERE a.regpid = $regpid
                  	GROUP BY a.locid,c.confirm_pid,c.confirm_date 
              		) e ON (a.locid = e.locid)
             	 		LEFT JOIN person f ON (e.confirm_pid = f.pid)
                  LEFT JOIN esign_document x ON a.locid = x.reff_id AND source = 'laboratorium'
                  LEFT JOIN esign_document_signer y ON x.edid = y.edid
									LEFT JOIN person z ON y.pid = z.pid
              WHERE 1=1 AND a.is_pa IS NOT TRUE {$addsql}
              GROUP BY a.locid, b.regpid, c.pid, d.pid, e.confirm_pid, e.confirm_date, f.pid, x.edid
              ORDER BY a.order_date DESC";

      //supaya ga terlalu besar return nya krn default adalah numeric (fields[0]='nama') dan assoc (fields['name_real'] = 'nama')
      $base->dbsetMode(ADODB_FETCH_ASSOC);
      if($param=='regpid' || $param == 'reload') $rs = $base->db->Execute($sql,array($regpid));
      else $rs = $base->db->Execute($sql,array($pid));

      $data = array();
      $no = 1;
      loadClass('modules.e_sign');
      $e_s = new e_sign($base, '_dummy');
      while( !$rs->EOF )
      {
        $sysmex_mode =$base->dbGetOne("SELECT data FROM configs_rs WHERE confname='sysmex_mode'");
        if($sysmex_mode == 't')
        {
          $pdf_href = $this->_get_sysmex_file($pid, $rs->fields['locid']);
        }

//        echo $pdf_href;

        // echo "<pre>";
        //   print_r($pdf_href);
        //   echo "</pre>";

        // $status_valid = "f";
        // if($rs->fields['is_valid']!='f') $status_valid = "t";
        $print_lis =$base->dbGetOne("SELECT data FROM configs_rs WHERE confname='print_hasil_lis'");
        if ($rs->fields['is_finished']=='t' && $print_lis =='t') {
          $finish = 't';
        }else{
          $finish = 'f';
        }

         if ($rs->fields['is_valid']=='t') {
          $status_valid = 't';
        }else{
          $status_valid = 'f';
        }

	$no_order = $rs->fields['type_rawat'].'-LAB#' . $this->get_admit_key($rs->fields['locid']);

	$sql = "SELECT b.lpname, b.lpid, e.order_date, e.hcid, SUM(x.amount + x.potongan) as tarif
          FROM laboratory_order_chem_detail a
              LEFT JOIN bill_patient_row x ON a.lodid = x.bill_id AND x.bphid = 4
              ,laboratory_param b, laboratory_order_chem e
          WHERE (a.lpid=b.lpid and a.locid = e.locid AND a.locid={$rs->fields['locid']} AND a.lpid_parent IS NULL)
          group by a.lpid,b.lpname, b.lpid, e.order_date, e.hcid
          ORDER BY a.lpid ";


      $rs2 = $base->dbquery($sql);
      $group_id = $rs2->fields['lpgid'];
      $list_test = '';

      $list_test .= "<ul style='list-style-type: square;'>"; #edit cv pake ul li biar rapih

      $tr =""; #add cv 040118

      while (!$rs2->EOF)
      {
        // untuk yang sudah di konfirmasi
        //$list_test .= '&nbsp; - '.$rs2->fields['lpname'].'<br>';
        $list_test .= "<li>".$rs2->fields['lpname'].'</li>'; #edit cv pake ul li biar rapih

        /*** B : cv 040118 format print  pemeriksaan lab***/
        $tr  .= "<tr>";
              if($nocek==$a){
                  $tr .= "<td style='text-align: center;'></td>";
              }else{
                  $tr .="<td style='text-align: center;'>".$a."</td>";
              }
              $tr .="<td style='text-align: center;'>-</td>";
              $tr .= "<td style='text-align: left;'>".$rs2->fields['lpname']."</td>";
              $tr .= "</tr>";
              $nocek =$a;
        /*** B : cv 040118 format print  pemeriksaan lab***/

        $rs2->moveNext();
      }

      $list_test .= "</ul>"; #edit cv pake ul li biar rapih

      // local -> jika tidak bridging lab [Example : $rs->fields['locid'].'|'.$rs->fields['pid'].'|'.$rs->fields['regnum'].'|'.$rs->fields['regpid'].'|Lab|'.$status_valid.'|'.$finish.'|local|no_data']
      // db -> jika bridging dan sharing db [Example : $rs->fields['locid'].'|'.$rs->fields['pid'].'|'.$rs->fields['regnum'].'|'.$rs->fields['regpid'].'|Lab|'.$status_valid.'|'.$finish.'|db|no_data']
      // file -> jika bridging dan sharing folder [Example : $rs->fields['locid'].'|'.$rs->fields['pid'].'|'.$rs->fields['regnum'].'|'.$rs->fields['regpid'].'|Lab|'.$status_valid.'|'.$finish.'|file|sysmex/pdf']

        $data[] = array(
          // $rs->fields['locid'].'|'.$rs->fields['pid'].'|'.$rs->fields['regnum'].'|'.$rs->fields['regpid'].'|Lab|'.$status_valid,
          // '',
          $rs->fields['locid'].'|'.$rs->fields['pid'].'|'.$rs->fields['regnum'].'|'.$rs->fields['regpid'].'|Lab|'.$status_valid.'|'.$finish.'|file|sysmex/pdf',
          strtotime($rs->fields['order_date']),
          date('d F Y H:i',strtotime($rs->fields['order_date'])),
          ($rs->fields['sampling_date'])?date('d F Y H:i',strtotime($rs->fields['sampling_date'])):'',
          $rs->fields['regnum'],
          $no_order,
          $rs->fields['nama_dokter'],
          $rs->fields['usercreate'],
	  			//$rs->fields['nama_confirm'],
	  			$list_test,
	  			$rs->fields['nama_confirm'],
					($rs->fields['confirm_by']) ?  date('d F Y H:i',strtotime($rs->fields['confirm_date']))."<br><b> By : ".$rs->fields['confirm_by']."</b>" : '',
          $e_s->status_req_disp[$rs->fields['esign_status']] ?: '-',
          $rs_name.'|0',
          $rs->fields['esign_status'].'|'.$rs->fields['tester_id'].'|'.$rs->fields['data_signer'],
        );

        $rs->moveNext();
      }

      if((!isset($returnConsole['error']) || $returnConsole['error'] == '') && $site == 'allSite'){
        //$this->myprint_r($returnConsole);
      	$dataLab = $returnConsole['response']['data'];
	foreach($dataLab as $k => $v){
	        if ($v['is_finished']) {
	          $finish = 't';
	        }else{
	          $finish = 'f';
	        }

	        if ($v['is_valid']) {
	          $status_valid = 't';
	        }else{
	          $status_valid = 'f';
		}
		$list_test = '';
		if($v['lpname'] != ''){
			$list_lpname = json_decode($v['lpname'],true);
			if(@intval(count($list_lpname)) > 0){
				$list_test .= "<ul style='list-style-type: square;'>";
				foreach($list_lpname as $kk => $vv){
					$list_test .= "<li>".$vv['lpname']."</li>";
				}
				$list_test .= "</ul>";
			}
		}
		$no_order = $v['type_rawat'].'-LAB#' . $this->get_admit_key($v['locid']);
		$data[] = array(
			$v['locid'].'|'.$v['pid'].'|'.$v['regnum'].'|'.$v['regpid'].'|Lab|'.$status_valid.'|'.$finish.'|'.$v['tipe_lab'].'|'.$v['dir_lab'],
			strtotime($v['order_date']),
          		date('d F Y H:i',strtotime($v['order_date'])),
			($v['sampling_date'])?date('d F Y H:i',strtotime($v['sampling_date'])):'',
			$v['regnum'],
			$no_order,
			$v['nama_dokter'],
			$v['usercreate'],
			$list_test,
			$v['nama_confirm'],
			($v['confirm_by']) ? date('d F Y H:i',strtotime($v['confirm_date']))."<br><b> By : ".$v['confirm_by']."</b>" : '',
			$e_s->status_req_disp[$v['esign_status']] ?: '-',
			$v['source'].'|1',
			$v['esign_status'].'|'.$v['tester_id'].'|'.$v['data_signer'],
		);
	}
      }

      header('Content-Type: application/json');
      die(json_encode($data));
    }

    
    function _LabDataPa($base)
    {
      //validate_token();
      // if($this->S['userdata']->pid == 1) $base->db->debug = true;
      $pid = $this->get_var('pid');
      $regpid = $this->get_var('regpid');
      $regnum = $this->get_var('regnum');
      $param = $this->get_var('param','regpid');

      if($param=='regpid' || $param=='reload') $addsql = " AND b.regpid=?";
      elseif($param=='all') $addsql = " AND b.pid=?";

      $sql = "SELECT a.locid, a.order_date, a.sampling_date, (CASE WHEN b.is_inpatient='t' THEN 'IP' ELSE 'OP' END) as type_rawat,
                    get_doctor_name(a.tester_id) as nama_dokter, c.name_real as usercreate, d.name_real as nama_confirm,
                    b.pid, b.regpid, b.no_reg as regnum, a.is_valid  ,a.is_finished, f.name_real as confirm_by,e.confirm_date
              FROM laboratory_order_chem a
                  INNER JOIN regpatient b ON b.regpid=a.regpid
                  LEFT JOIN person c ON c.pid=a.create_id
                  LEFT JOIN person d ON d.pid=a.valid_by
                  LEFT JOIN (
                        SELECT a.locid,c.confirm_pid,c.confirm_date
                        FROM laboratory_order_chem a
                        JOIN laboratory_order_chem_detail b ON (a.locid = b.locid)
                        JOIN bill_patient_row c ON (c.bill_id = b.lodid AND c.bphid = 4)
                        WHERE a.regpid = '$regpid'
                        GROUP BY a.locid,c.confirm_pid,c.confirm_date
                  ) e ON (a.locid = e.locid)
                  LEFT JOIN person f ON (e.confirm_pid = f.pid)
	      WHERE 1=1 AND a.is_pa is true {$addsql}
              ORDER BY a.order_date DESC";

      //supaya ga terlalu besar return nya krn default adalah numeric (fields[0]='nama') dan assoc (fields['name_real'] = 'nama')
      $base->dbsetMode(ADODB_FETCH_ASSOC);
      if($param=='regpid' || $param == 'reload') $rs = $base->db->Execute($sql,array($regpid));
      else $rs = $base->db->Execute($sql,array($pid));

      $data = array();
      $no = 1;
      while( !$rs->EOF )
      {
        $sysmex_mode =$base->dbGetOne("SELECT data FROM configs_rs WHERE confname='sysmex_mode'");
        if($sysmex_mode == 't')
        {
          $pdf_href = $this->_get_sysmex_file($pid, $rs->fields['locid']);
        }
        
                $print_lis =$base->dbGetOne("SELECT data FROM configs_rs WHERE confname='print_hasil_lis'");
        if ($rs->fields['is_finished']=='t' && $print_lis =='t') {
          $finish = 't';
        }else{
          $finish = 'f';
        }

         if ($rs->fields['is_valid']=='t') {
          $status_valid = 't';
        }else{
          $status_valid = 'f';
        }

        $no_order = $rs->fields['type_rawat'].'-LAB#' . $this->get_admit_key($rs->fields['locid']);

        $sql = "SELECT b.lpname, b.lpid, e.order_date, e.hcid, SUM(x.amount + x.potongan) as tarif
          FROM laboratory_order_chem_detail a
              LEFT JOIN bill_patient_row x ON a.lodid = x.bill_id AND x.bphid = 4
              ,laboratory_param b, laboratory_order_chem e
          WHERE (a.lpid=b.lpid and a.locid = e.locid AND a.locid={$rs->fields['locid']} AND a.lpid_parent IS NULL)
          group by a.lpid,b.lpname, b.lpid, e.order_date, e.hcid
          ORDER BY a.lpid ";


        $rs2 = $base->dbquery($sql);
        $group_id = $rs2->fields['lpgid'];
        $list_test = '';

        $list_test .= "<ul style='list-style-type: square;'>"; #edit cv pake ul li biar rapih

        $tr =""; #add cv 040118

        while (!$rs2->EOF)
        {
          // untuk yang sudah di konfirmasi
          //$list_test .= '&nbsp; - '.$rs2->fields['lpname'].'<br>';
          $list_test .= "<li>".$rs2->fields['lpname'].'</li>'; #edit cv pake ul li biar rapih

          /*** B : cv 040118 format print  pemeriksaan lab***/
          $tr  .= "<tr>";
                if($nocek==$a){
                    $tr .= "<td style='text-align: center;'></td>";
                }else{
                    $tr .="<td style='text-align: center;'>".$a."</td>";
                }
                $tr .="<td style='text-align: center;'>-</td>";
                $tr .= "<td style='text-align: left;'>".$rs2->fields['lpname']."</td>";
                $tr .= "</tr>";
                $nocek =$a;
          /*** B : cv 040118 format print  pemeriksaan lab***/

          $rs2->moveNext();
        }

        $list_test .= "</ul>"; #edit cv pake ul li biar rapih

        $data[] = array(
          $rs->fields['locid'].'|'.$rs->fields['pid'].'|'.$rs->fields['regnum'].'|'.$rs->fields['regpid'].'|Lab|'.$status_valid.'|'.$finish.'|local|html',
          '',
          date('F d, Y',strtotime($rs->fields['order_date'])),
          date('F d, Y',strtotime($rs->fields['sampling_date'])),
          $rs->fields['regnum'],
          $no_order,
          $rs->fields['nama_dokter'],
          $rs->fields['usercreate'],
          $list_test,
	  $rs->fields['nama_confirm'],
	  ($rs->fields['confirm_by']) ?  date('d F Y H:i',strtotime($rs->fields['confirm_date']))."<br><b> By : ".$rs->fields['confirm_by']."</b>" : '',
          ''
        );

        $rs->moveNext();
      }

      header('Content-Type: application/json');
      die(json_encode($data));
    }


    function _LabData_11juni2020($base)
    {
      //validate_token();
      # $base->db->debug = true;
      $pid = $this->get_var('pid');
      $regpid = $this->get_var('regpid');
      $regnum = $this->get_var('regnum');
      $param = $this->get_var('param','regpid');

      if($param=='regpid' || $param=='reload') $addsql = " AND b.regpid=?";
      elseif($param=='all') $addsql = " AND b.pid=?";

      $sql = "SELECT a.locid, a.order_date, a.sampling_date, (CASE WHEN b.is_inpatient='t' THEN 'IP' ELSE 'OP' END) as type_rawat, 
                    get_doctor_name(a.tester_id) as nama_dokter, c.name_real as usercreate, d.name_real as nama_confirm, 
                    b.pid, b.regpid, b.no_reg as regnum, a.is_valid ,a.is_finished
              FROM laboratory_order_chem a
                  INNER JOIN regpatient b ON b.regpid=a.regpid
                  LEFT JOIN person c ON c.pid=a.create_id
                  LEFT JOIN person d ON d.pid=a.valid_by
              WHERE 1=1 {$addsql}
              ORDER BY a.order_date DESC";

      //supaya ga terlalu besar return nya krn default adalah numeric (fields[0]='nama') dan assoc (fields['name_real'] = 'nama')
      $base->dbsetMode(ADODB_FETCH_ASSOC);
      if($param=='regpid' || $param == 'reload') $rs = $base->db->Execute($sql,array($regpid));
      else $rs = $base->db->Execute($sql,array($pid));

      $data = array();
      $no = 1;
      while( !$rs->EOF )
      {
        $sysmex_mode =$base->dbGetOne("SELECT data FROM configs_rs WHERE confname='sysmex_mode'");
        if($sysmex_mode == 't')
        {
          $pdf_href = $this->_get_sysmex_file($pid, $rs->fields['locid']);
        }

	$status_valid = "f";
	
	$print_lis =$base->dbGetOne("SELECT data FROM configs_rs WHERE confname='print_hasil_lis'");
//	if($rs->fields['is_finish']!='f' && $pdf_href != "" && $print_lis =='t') $finish_lis = "t";
	if($print_lis =='t') $finish_lis = "t";
        if($rs->fields['is_valid']!='f') $status_valid = "t";

        $no_order = $rs->fields['type_rawat'].'-LAB#' . $this->get_admit_key($rs->fields['locid']);

        $data[] = array(
          $rs->fields['locid'].'|'.$rs->fields['pid'].'|'.$rs->fields['regnum'].'|'.$rs->fields['regpid'].'|Lab|'.$status_valid.'|'.$finish_lis,
          '',
          date('F d, Y',strtotime($rs->fields['order_date'])),          
          date('F d, Y',strtotime($rs->fields['sampling_date'])),    
          $rs->fields['regnum'],      
          $no_order,          
          $rs->fields['nama_dokter'],
          $rs->fields['usercreate'],
          $rs->fields['nama_confirm'],          
          ''
        );

        $rs->moveNext();
      }
        
      header('Content-Type: application/json');
      die(json_encode($data));
    }

    function _RadData($base)
    {
      /*
      //$base->db->debug = 1;
      $pid = intval($this->get_var('pid'));
      $regnum = $this->get_var('regnum', '1801210055');
      $regnum = '1711020022';

      $pid_folder = $this->resize_string_width($pid,$dstDigit=10,$replace="0");
      $dir    = $base->kcfg['basedir'].'upload_img_rad/'.$pid_folder;      
      if(is_dir($dir)) $files = scandir($dir,1);

      $sql = "SELECT a.romid as id_order, a.tgl_order, 
                    (SELECT y.name_real FROM radiologi_order x, person y WHERE x.create_id=y.pid AND x.romid=a.romid LIMIT 1) as usercreate, 
                    (CASE WHEN b.is_inpatient='t' THEN 'IP' ELSE 'OP' END) as type_rawat, b.pid, b.regpid, b.no_reg as regnum 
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
      */

      //validate_token();
      //$base->db->debug = 1; 
      $pid = $this->get_var('pid');
      $regpid = $this->get_var('regpid');
      $regnum = $this->get_var('regnum');
      $param = $this->get_var('param','regpid');

      $site = $this->get_var('site','','txt');
      $rs_name = $base->dbGetOne("select data from configs where confname='company_name_sort'");
      if($site == 'allSite'){
        $pid_primary = $base->dbGetOne("SELECT coalesce(primary_pid,0) as primary_pid FROM person WHERE pid = ".$pid);
        $site_initial = $base->dbGetOne("SELECT data from configs_rs WHERE confname = 'inisial_site'");

        LoadClass('modules.konsolidasi');
        $console = new konsolidasi($base);
        $console->Q['pid'] = $pid_primary;
        $console->Q['site_initial'] = $site_initial;

        $dataRadPatient = $console->sub_searchDataRad($base);
        $returnConsole = json_decode($dataRadPatient, true);
      }

      if($param=='regpid' || $param=='reload') $addsql = " AND b.regpid=?";
      elseif($param=='all') $addsql = " AND b.pid=?";

      $sql = "SELECT a.romid, a.tgl_order, 
                    get_doctor_name(a.tester_id) as nama_dokter, 
                    (SELECT y.name_real FROM radiologi_order x, person y WHERE x.create_id=y.pid AND x.romid=a.romid LIMIT 1) as usercreate, 
                    get_name(a.confirmed_id::integer) as nama_confirm, 
                    (CASE WHEN b.is_inpatient='t' THEN 'IP' ELSE 'OP' END) as type_rawat, b.pid, b.regpid, b.no_reg as regnum, a.is_valid,a.tgl_sampling
                    , a.tgl_konfirm
                    , a.konfirm_id,f.name_real as confirm_by,e.confirm_date
                    , json_agg(json_build_object('signer_id', y.pid, 'signer_name_real', z.name_real, 'sign_url', y.sign_url)) AS data_signer
                    , (CASE
                      WHEN bool_and(y.signer_status = 1) THEN 2
                      WHEN bool_or(y.signer_status = 1) THEN 1
                      WHEN x.edid IS NOT NULL THEN 0
                      ELSE -1
                    END) AS esign_status, a.tester_id
              FROM radiologi_order_mst a
              INNER JOIN regpatient b ON b.regpid=a.regpid
							LEFT JOIN 
              (
                  SELECT a.romid,c.confirm_pid,c.confirm_date 
                  FROM radiologi_order_mst a 
                  JOIN radiologi_order b ON (a.romid = b.romid)
                  LEFT JOIN bill_patient_row c ON (b.roid = c.bill_id AND c.bphid = 5)
                  WHERE b.regpid = $regpid
                  GROUP BY a.romid,c.confirm_pid,c.confirm_date 
              ) e ON (a.romid = e.romid)
              LEFT JOIN person f ON (e.confirm_pid = f.pid)
              LEFT JOIN esign_document x ON a.romid = x.reff_id AND source = 'radiologi'
              LEFT JOIN esign_document_signer y ON x.edid = y.edid
              LEFT JOIN person z ON y.pid = z.pid
              WHERE 1=1 $addsql
              GROUP BY a.romid, b.regpid, e.confirm_pid, e.confirm_date, f.pid, x.edid
              ORDER BY a.tgl_order DESC";

      //supaya ga terlalu besar return nya krn default adalah numeric (fields[0]='nama') dan assoc (fields['name_real'] = 'nama')
      $base->dbsetMode(ADODB_FETCH_ASSOC);
      if($param=='regpid' || $param=='reload') $rs = $base->db->Execute($sql,array($regpid));
      else $rs = $base->db->Execute($sql,array($pid));

      $data = array();
      $no = 1;
      loadClass('modules.e_sign');
      $e_s = new e_sign($base, '_dummy');
      while( !$rs->EOF )
      {
        $no_order = $rs->fields['type_rawat'].'-RAD#' . $this->get_admit_key($rs->fields['romid']);

        $status_valid = "f";
	if($rs->fields['is_valid']!='f') $status_valid = "t";

	$sql_tes="select c.jenis_periksa, a.rsid, a.tgl_order, a.hcid, SUM(x.amount + x.potongan) as tarif
          FROM radiologi_order a
            LEFT JOIN bill_patient_row x ON a.roid = x.bill_id AND x.bphid = 5,
            regpatient b,person d ,radiologi_setup c,radiologi_order_mst e
          WHERE   a.regpid=b.regpid AND b.pid=d.pid AND a.romid=e.romid
              and e.tester_id = a.tester_id
              AND a.romid='".$rs->fields['romid']."' AND c.rsid=a.rsid
          group by c.jenis_periksa, a.rsid, a.tgl_order, a.hcid ";
      $rs4 = $base->dbquery($sql_tes);
      $list_test = '';
      $a = 0;
      LoadClass('dateparse');
      $d = new dateparse;
      while (!$rs4->EOF)
      {

        $list_test .= '&nbsp; - '.$rs4->fields['jenis_periksa'].'<br>';
        $a++;
        $rs4->moveNext();
      }

      // local -> jika tidak bridging rad [Example : $rs->fields['romid'].'|'.$rs->fields['pid'].'|'.$rs->fields['regnum'].'|'.$rs->fields['regpid'].'|Rad|'.$status_valid.'|local|no_data']
      // db -> jika bridging dan sharing db [Example : $rs->fields['romid'].'|'.$rs->fields['pid'].'|'.$rs->fields['regnum'].'|'.$rs->fields['regpid'].'|Rad|'.$status_valid.'|db|no_data']
      // file -> jika bridging dan sharing folder [Example : $rs->fields['romid'].'|'.$rs->fields['pid'].'|'.$rs->fields['regnum'].'|'.$rs->fields['regpid'].'|Rad|'.$status_valid.'|file|no_data']

        $data[] = array(
          $rs->fields['romid'].'|'.$rs->fields['pid'].'|'.$rs->fields['regnum'].'|'.$rs->fields['regpid'].'|Rad|'.$status_valid.'|no_data|no_data',
          $rs->fields['tgl_order'],
          $no_order,
          // date('F d, Y',strtotime($rs->fields['tgl_order'])),
          (!empty($rs->fields['tgl_order'])) ? $d->dbtstamp2stringlong($rs->fields['tgl_order']) : '-',
          // $rs->fields['tgl_sampling'] == '' ? '-' : date('F d, Y',strtotime($rs->fields['tgl_sampling'])),
          (!empty($rs->fields['tgl_sampling'])) ? $d->dbtstamp2stringina($rs->fields['tgl_sampling']) : '-',
          $rs->fields['nama_dokter'],
          // $rs->fields['usercreate'],
          // $rs->fields['nama_confirm'],          
          $list_test,
          $rs->fields['usercreate'],
          $rs->fields['nama_confirm'],
          (!empty($rs->fields['konfirm_id'])) ? $d->dbtstamp2stringlong($rs->fields['tgl_konfirm']) : '',
					($rs->fields['confirm_by']) ?  date('d F Y H:i',strtotime($rs->fields['confirm_date']))."<br><b> By : ".$rs->fields['confirm_by']."</b>" : '',
          $e_s->status_req_disp[$rs->fields['esign_status']] ?: '-',
          $rs_name.'|0',
          $rs->fields['esign_status'].'|'.$rs->fields['tester_id'].'|'.$rs->fields['data_signer'],
	  $this->get_admit_key($rs->fields['romid']) 
	);

        $rs->moveNext();
      }

      if((!isset($returnConsole['error']) || $returnConsole['error'] == '') && $site == 'allSite'){
        // $this->myprint_r($returnConsole);
      	$dataRad = $returnConsole['response']['data'];
        foreach($dataRad as $k => $v){
            if ($v['is_valid']) {
                $status_valid = 't';
            } else {
                $status_valid = 'f';
            }

            $list_test = '';
            if($v['jenis_periksa'] != ''){
                $list_jenis_periksa = json_decode($v['jenis_periksa'],true);
                if(@intval(count($list_jenis_periksa)) > 0){
                    $list_test .= "<ul style='list-style-type: square;'>";
                    foreach($list_jenis_periksa as $kk => $vv){
                        $list_test .= "<li>".$vv['jenis_periksa']."</li>";
                    }
                    $list_test .= "</ul>";
                }
            }

            $no_order = $v['type_rawat'].'-RAD#' . $this->get_admit_key($v['romid']);
            $data[] = array(
                $v['romid'].'|'.$v['pid'].'|'.$v['regnum'].'|'.$v['regpid'].'|Rad|'.$status_valid.'|'.$v['tipe_rad'].'|'.$v['dir_rad'],
                $v['tgl_order'],
                $no_order,
                ($v['tgl_order'])?date('d F Y H:i',strtotime($v['tgl_order'])):'',
                ($v['tgl_sampling'])?date('d F Y H:i',strtotime($v['tgl_sampling'])):'',
                $v['nama_dokter'],
                $list_test,
                $v['usercreate'],
                $v['nama_confirm'],
                ($v['tgl_konfirm'])?date('d F Y H:i',strtotime($v['tgl_konfirm'])):'',
                ($v['confirm_by']) ? date('d F Y H:i',strtotime($v['confirm_date']))."<br><b> By : ".$v['confirm_by']."</b>" : '',
                $e_s->status_req_disp[$v['esign_status']] ?: '-',
                $v['source'].'|1',
                $v['esign_status'].'|'.$v['tester_id'].'|'.$v['data_signer'],
	 	$this->get_admit_key($v['romid'])
	    );
        }
    }
        
      header('Content-Type: application/json');
      die(json_encode($data));
    }

    function _ProData(&$base)/*{{{*/
    {
      //validate_token();
      //$base->db->debug = 1; 
      $pid = $this->get_var('pid');
      $regpid = $this->get_var('regpid');
      $regnum = $this->get_var('regnum');

      $sql = "SELECT A.ptid, A.tgl_tindakan, A.diagnosa, B.ptiid, B.tdkname, A.jumlah, A.is_tub, C.cost_dr, C.sales_rs, B.is_konsul, 
                   BBB.ptsid, z.is_confirmed, z.bpid, pc.name_real as create_person, E.class_name, A.is_subspecialist,
                  (CASE WHEN a.doctor_id_k = 0 THEN ''
                      ELSE pk.name_real END) AS nursing,
                  (CASE WHEN A.is_tub='f' AND C.cost_dr IS NOT NULL THEN (C.tarif_tdk - C.cost_dr)
                      ELSE C.tarif_tdk END) AS tarif,
                  (CASE WHEN a.doctor_id = 0 THEN ''
                      ELSE D.name_real END) AS nama_dokter
                  ,BB.subname, r.pid, r.no_reg as regnum, r.regpid 
              FROM patient_tindakan A
                INNER JOIN poly_tdk_list B ON A.ptiid=B.ptiid
                INNER JOIN poly_tdk_list_sub BBB ON B.ptiid=BBB.ptiid
                JOIN poly_tdk_sub BB ON BB.ptsid = BBB.ptsid AND A.did = BB.did
                LEFT JOIN poly_tdk_tarif C ON A.pttid=C.pttid
                INNER JOIN person D ON A.doctor_id=D.pid
                LEFT JOIN hotel_class E ON C.hcid=E.hcid
                LEFT JOIN bill_patient_row z ON (a.ptid=z.bill_id AND a.regpid=z.regpid) 
                LEFT JOIN person pk ON A.doctor_id_k = pk.pid
                LEFT JOIN person pc ON A.create_id = pc.pid
                INNER JOIN regpatient r ON r.regpid=A.regpid
              WHERE COALESCE(A.status,'0')<>'1' AND (A.regpid=?)
              ORDER BY A.tgl_tindakan";

      //supaya ga terlalu besar return nya krn default adalah numeric (fields[0]='nama') dan assoc (fields['name_real'] = 'nama')
      $base->dbsetMode(ADODB_FETCH_ASSOC);

      $rs = $base->db->Execute($sql,array($regpid));

      $data = array();

      $no = 1;

      while( !$rs->EOF )
      {

        $data[] = array(
          $rs->fields['ptid'].'|'.$rs->fields['pid'].'|'.$rs->fields['regnum'].'|'.$rs->fields['regpid'].'|Pro',
          $no++,
          date('F d, Y',strtotime($rs->fields['tgl_tindakan'])),
          $rs->fields['tdkname'],
          $rs->fields['jumlah'],
          $rs->fields['nama_dokter'],
          $rs->fields['nursing'],
          $rs->fields['class_name'],
          $rs->fields['create_person'],
          $rs->fields['diagnosa'],
          ''
        );

        $rs->moveNext();
      }
        
      header('Content-Type: application/json');
      die(json_encode($data));
    }/*}}}*/    

    function _EquData(&$base)/*{{{*/
    {
      //validate_token();
      //$base->db->debug = 1; 
      $pid = $this->get_var('pid');
      $regpid = $this->get_var('regpid');
      $regnum = $this->get_var('regnum');
      
      $sql = "SELECT a.paid, a.tgl_pakai,a.numcount,a.diagnosa,/*myconcats(b.shortname, myconcats('-',b.longname))*/ 
                    myconcats('',b.longname) as shortname,d.class_name,a.paid,
                    a.doctor_id, get_doctor_name(a.doctor_id) as nama_dokter,a.is_tub,
                    (CASE WHEN e.ifirm_id IS NULL THEN
                         c.tarif_khusus
                      ELSE
                         c.tarif_khusus_p
                      END) as amount, 
                    f.share_visite,get_name(a.create_id) as name,
                    e.bpid, e.is_confirmed, r.pid, r.no_reg as regnum, r.regpid 
              FROM patient_alat a 
                    JOIN equipment b ON a.eqid=b.eqid 
                    LEFT JOIN equipment_tarif c ON c.etid=a.etid
                    LEFT JOIN hotel_class d ON d.hcid=c.hcid
                    LEFT JOIN bill_patient_row e ON (e.bphid=2 AND a.paid=e.bill_id)
                    LEFT JOIN emp f ON (e.doctor_id=f.pid)
                    INNER JOIN regpatient r ON r.regpid=a.regpid
              WHERE a.regpid=? AND b.is_medical = 't' ORDER BY tgl_pakai DESC";

      //supaya ga terlalu besar return nya krn default adalah numeric (fields[0]='nama') dan assoc (fields['name_real'] = 'nama')
      $base->dbsetMode(ADODB_FETCH_ASSOC);

      $rs = $base->db->Execute($sql,array($regpid));

      $data = array();

      $no = 1;

      while( !$rs->EOF )
      {

        $data[] = array(
          $rs->fields['paid'].'|'.$rs->fields['pid'].'|'.$rs->fields['regnum'].'|'.$rs->fields['regpid'].'|Equ',
          $no++,
          date('F d, Y',strtotime($rs->fields['tgl_pakai'])),
          $rs->fields['shortname'],
          $rs->fields['numcount'],
          $rs->fields['nama_dokter'],
          $rs->fields['class_name'],
          $rs->fields['name'],
          $rs->fields['diagnosa'],
          ''
        );

        $rs->moveNext();
      }
        
      header('Content-Type: application/json');
      die(json_encode($data));
    }/*}}}*/

    function _MedData(&$base)/*{{{*/
    {
      //validate_token();
      //$base->db->debug = 1; 
      $pid = $this->get_var('pid');
      $regpid = $this->get_var('regpid');
      $regnum = $this->get_var('regnum');
      
      $sql = "SELECT a.*,c.otoritas_d AS nm_ru,get_name(a.create_id) as user,
                    (SELECT nama 
                     FROM list_dokter d 
                     WHERE d.pid=a.kode_dr) AS nm_dok,
                    (SELECT name_formal 
                     FROM department e 
                     WHERE b.current_dept_nr=e.did) AS nm_dept,
                    (SELECT SUM(e.jumlah) 
                    FROM transaksi_d e 
                    WHERE e.kode_trans=a.kode_trans) AS total_jumlah,
                    h.is_confirmed, b.pid, b.no_reg as regnum, b.regpid
              FROM transaksi a
                    LEFT JOIN (SELECT f.is_confirmed, g.kode_trans
                               FROM bill_patient_row f, transaksi_d g
                               WHERE f.bill_id=g.kode_trans_d  
                                    AND f.is_confirmed='t'                      
                                    AND (f.bphid=40 OR f.bphid=16)
                               LIMIT 1) h
                        ON (h.kode_trans=a.kode_trans)
                    ,regpatient b, mst_otoritas_d c
              WHERE c.kode_otoritas_d=a.kode_gk AND c.kode_otoritas='2' --AND c.is_apotek='0' 
                  AND c.is_apotek IN ('0', '1') --AND c.kode_otoritas_d <> 78
                  AND a.noreg=b.regpid AND b.regpid=?
              ORDER BY a.tgl_resep DESC";

      //supaya ga terlalu besar return nya krn default adalah numeric (fields[0]='nama') dan assoc (fields['name_real'] = 'nama')
      $base->dbsetMode(ADODB_FETCH_ASSOC);

      $rs = $base->db->Execute($sql,array($regpid));

      $data = array();

      $no = 1;

      while( !$rs->EOF )
      {

        $data[] = array(
          $rs->fields['kode_trans'].'|'.$rs->fields['pid'].'|'.$rs->fields['regnum'].'|'.$rs->fields['regpid'].'|Med',
          '',
          date('F d, Y',strtotime($rs->fields['tgl_resep'])),
          $rs->fields['no_resep'],
          $rs->fields['nm_dok'],
          $rs->fields['nm_dept'],
          $rs->fields['not_billed'],
          $rs->fields['user'],
          ''
        );

        $rs->moveNext();
      }
        
      header('Content-Type: application/json');
      die(json_encode($data));
    }/*}}}*/

    function _HemoData(&$base)/*{{{*/
    {
      //validate_token();
      //$base->db->debug = 1; 
      $pid = $this->get_var('pid');
      $regpid = $this->get_var('regpid');
      $regnum = $this->get_var('regnum');

      $sql = "
        SELECT a.ptid, a.ptiid, a.hemodialisa_ke, a.tgl_tindakan, b.tdkname
              , d.class_name, a.is_confirmed, a.paket_parent_ptid, a.regpid
              , y.name_real as nama_dokter, a.jml_tdk_paket,a.pttid, get_name(a.doctor_id_k) as dokter_konsulen
              , r.pid, r.no_reg as regnum, r.regpid, a.shift
        FROM hemodialisa_tindakan_list a
            JOIN poly_tdk_list b ON b.ptiid=a.ptiid
            JOIN poly_tdk_tarif c ON c.pttid=a.pttid
            JOIN hotel_class d ON d.hcid=c.hcid
            LEFT JOIN person y ON a.doctor_id = y.pid
            INNER JOIN regpatient r ON r.regpid=a.regpid
        WHERE a.regpid=?
        ORDER BY a.ptid ASC";

      //supaya ga terlalu besar return nya krn default adalah numeric (fields[0]='nama') dan assoc (fields['name_real'] = 'nama')
      $base->dbsetMode(ADODB_FETCH_ASSOC);
      $rs = $base->db->Execute($sql,array($regpid));

      $data = array();
      $no = 1;
      while( !$rs->EOF )
      {
        $data[] = array(
          $rs->fields['ptid'].'|'.$rs->fields['pid'].'|'.$rs->fields['regnum'].'|'.$rs->fields['regpid'].'|Hemo',
          date('F d, Y',strtotime($rs->fields['tgl_tindakan'])),
          date('H:i',strtotime($rs->fields['tgl_tindakan'])),
          $rs->fields['tdkname'],
          $rs->fields['nama_dokter'],
          $rs->fields['dokter_konsulen'],
          $rs->fields['class_name'],
          $rs->fields['hemodialisa_ke'],
          ucfirst($rs->fields['shift'] ?: '-'),
          $rs->fields['diagnosa'],
          $rs->fields['is_confirmed'],
        );

        $rs->moveNext();
      }
        
      header('Content-Type: application/json');
      die(json_encode($data));
    }/*}}}*/    

    function _RehabData(&$base)/*{{{*/
    {
      //validate_token();
      //$base->db->debug = 1; 
      $pid = $this->get_var('pid');
      $regpid = $this->get_var('regpid');
      $regnum = $this->get_var('regnum');

      $sql = "SELECT a.ptid, a.ptiid, a.tgl_tindakan, b.tdkname
                    , d.class_name, a.is_confirmed, a.paket_parent_ptid, a.regpid
                    , (CASE WHEN a.doctor_id = 0 THEN '-' ELSE y.name_real END) as nama_dokter
                    , a.jml_tdk_paket, a.pttid, y.pid as name_rm, get_name(a.doctor_id_k) as dokter_konsulen
                    , r.pid, r.no_reg as regnum, r.regpid
              FROM rehab_medik_tindakan_list a
                 JOIN poly_tdk_list b ON b.ptiid=a.ptiid
                 JOIN poly_tdk_tarif c ON c.pttid=a.pttid
                 JOIN hotel_class d ON d.hcid=c.hcid                           
                 LEFT JOIN person y ON a.doctor_id = y.pid
                 INNER JOIN regpatient r ON r.regpid=a.regpid
              WHERE a.regpid=?
              ORDER BY a.tgl_tindakan";
      $sql = "SELECT a.jmid, a.tgl_order, a.diagnosa, 
                    ARRAY_TO_STRING(ARRAY(SELECT y.tdkname 
                                          FROM rehab_medik_tindakan_list x 
                                              INNER JOIN poly_tdk_list y ON x.ptiid=y.ptiid 
                                              JOIN poly_tdk_tarif z ON z.pttid=x.pttid
                                          WHERE x.regpid=? AND x.jmid=a.jmid),', ') as tdkname,
                    d.class_name, 
                    (CASE WHEN a.tester_id = 0 THEN '-' ELSE y.name_real END) as nama_dokter, 
                    a.regpid, r.pid, r.no_reg as regnum,a.konfirm_id
              FROM rehab_jangmed_order a
                  JOIN hotel_class d ON d.hcid=a.hcid
                  LEFT JOIN person y ON a.tester_id = y.pid
                  INNER JOIN regpatient r ON r.regpid=a.regpid
              WHERE a.regpid=?
              ORDER BY a.tgl_order";

      //supaya ga terlalu besar return nya krn default adalah numeric (fields[0]='nama') dan assoc (fields['name_real'] = 'nama')
      $base->dbsetMode(ADODB_FETCH_ASSOC);
      $rs = $base->db->Execute($sql,array($regpid,$regpid));

      $data = array();
      $no = 1;
      while( !$rs->EOF )
      {
	      //        $is_confirmed = $rs->fields['tdkname'] == '' ? 'f' :'t';
	$is_confirmed = $rs->fields['konfirm_id'] == 0 ? 'f' :'t';

        $data[] = array(
          $rs->fields['jmid'].'|'.$rs->fields['pid'].'|'.$rs->fields['regnum'].'|'.$rs->fields['regpid'].'|Rehab',
          date('F d, Y',strtotime($rs->fields['tgl_order'])),
          date('H:i',strtotime($rs->fields['tgl_order'])),
          $rs->fields['tdkname'],
          $rs->fields['nama_dokter'],
          $rs->fields['dokter_konsulen'],
          $rs->fields['class_name'],
          $rs->fields['diagnosa'],
          $is_confirmed,
        );

        $rs->moveNext();
      }
        
      header('Content-Type: application/json');
      die(json_encode($data));
    }/*}}}*/    

    function _GiziData(&$base)/*{{{*/
    {
      //validate_token();
      //$base->db->debug = 1; 
      $pid = $this->get_var('pid');
      $regpid = $this->get_var('regpid');
      $regnum = $this->get_var('regnum');

      $sql = "SELECT a.jmid, a.tgl_order, a.diagnosa, a.hsl_pemeriksaan, a.tgl_selesai, a.is_finished,
                    (SELECT nama FROM list_dokter_perawat WHERE pid = a.tester_id) AS name_doctor 
                    , r.pid, r.no_reg as regnum, r.regpid
               FROM jangmed_order a
                    INNER JOIN regpatient r ON r.regpid=a.regpid
               WHERE a.did=(SELECT x.did FROM department x WHERE x.dept_code='gizi') AND a.regpid=? 
               ORDER BY a.tgl_order";

      //supaya ga terlalu besar return nya krn default adalah numeric (fields[0]='nama') dan assoc (fields['name_real'] = 'nama')
      $base->dbsetMode(ADODB_FETCH_ASSOC);
      $rs = $base->db->Execute($sql,array($regpid));

      $data = array();
      $no = 1;
      while( !$rs->EOF )
      {
        $diagnosa = nl2br(str_replace(" ","&nbsp;",$rs->fields['diagnosa']));

	if($rs->fields['is_finished']=='t') {
          $hsl_pemeriksaan = '<img border="0" align="absmiddle" alt="Print hasil konsul" src="images/print.gif" onclick="NewWindow(\'print.php?mod=nutrient_order_print&cmd=print_hasil&jmid='.$rs->fields['jmid'].'&RSEDELWEIS=r6r3a79ngt0ommgp2q8nbaj453\',\'print_konsul_gizi_pop\',800,600,\'yes\');return false();">';
        }
        else {
          $hsl_pemeriksaan="<font color=red><i>".$base->getLang('(Belum ada jawaban / jawaban belum selesai)')."</i></font>";
        }


        $data[] = array(
          $rs->fields['jmid'].'|'.$rs->fields['pid'].'|'.$rs->fields['regnum'].'|'.$rs->fields['regpid'].'|Gizi',
          date('F d, Y',strtotime($rs->fields['tgl_order'])),
          date('H:i',strtotime($rs->fields['tgl_order'])),
          $rs->fields['name_doctor'],
          $diagnosa,
          $base->getLang('JAWABAN KONSUL')." ( ".$rs->fields['name_doctor']." )</u> :</b><br><br>".$hsl_pemeriksaan,
          ''
        );

        $rs->moveNext();
      }
        
      header('Content-Type: application/json');
      die(json_encode($data));
    }/*}}}*/

    function _MedicalSupportData(&$base, $type)/*{{{*/
    {
      //validate_token();
      //$base->db->debug = 1; 
      $pid = $this->get_var('pid');
      $regpid = $this->get_var('regpid');
      $regnum = $this->get_var('regnum');


      $sql = "SELECT b.regpid, a.ptid, b.ifirm_id, b.pid, b.no_reg as regnum, a.tgl_tindakan,
                      a.diagnosa, bb.tdkname, a.usg_notes, a.order_status
              FROM patient_tindakan a 
                  LEFT JOIN person dr ON (a.modify_id=dr.pid), poly_tdk_list bb, poly_tdk_sub d, department c, poly_tdk_list_sub e, regpatient b, person cc
              WHERE a.ptiid=bb.ptiid AND bb.ptiid=e.ptiid AND e.ptsid=d.ptsid AND d.did=c.did AND a.regpid=b.regpid AND b.pid=cc.pid 
                    AND c.did=(SELECT x.did FROM department x WHERE x.dept_code='{$type}') 
                    AND a.regpid=?
              ORDER BY tgl_tindakan DESC";
      //supaya ga terlalu besar return nya krn default adalah numeric (fields[0]='nama') dan assoc (fields['name_real'] = 'nama')
      $base->dbsetMode(ADODB_FETCH_ASSOC);
      $rs = $base->db->Execute($sql,array($regpid));

      $data = array();
      $no = 1;
      while(!$rs->EOF)
      {
        $sql_cek_payment = "SELECT count(a.bpid)
                        FROM bill_patient_row a
                          INNER JOIN regpatient b ON a.regpid = b.regpid
                          LEFT JOIN bill_patient c ON a.bpid = c.bpid
                        WHERE (a.regpid=".$rs->fields['regpid']." or a.from_regpid=".$rs->fields['regpid'].") AND a.bphid=3
                          AND a.bill_id = {$rs->fields['ptid']}
                          AND a.is_billed IS TRUE AND c.is_closed IS TRUE
                        GROUP BY b.ins_pay_type, b.is_inpatient, a.is_billed, b.regpid, c.is_closed, b.ifirm_id";
        $base->dbsetMode(ADODB_FETCH_ASSOC);
        $cek_payment = $base->dbGetOne($sql_cek_payment);
        
        if ($cek_payment > 0) {
          $status_bayar = 'Lunas';
        } else if ($rs->fields['ifirm_id'] != '') {
          $status_bayar = 'Dijamin';
        } else {
          $status_bayar = 'Belum Lunas';
        }

        $data[] = array(
          $rs->fields['ptid'].'|'.$rs->fields['pid'].'|'.$rs->fields['regnum'].'|'.$rs->fields['regpid'].'|'.$type,
          $no++,
          date('F d, Y',strtotime($rs->fields['tgl_tindakan'])),
          $this->get_admit_key($rs->fields['ptid']),
          $rs->fields['diagnosa'],
          $rs->fields['tdkname'],
          $rs->fields['usg_notes'],
          $status_bayar,
          ($rs->fields['order_status']=='done') ? '<font color="red">'.$base->getLang('Tutup').'</font>' : $base->getLang('Buka'),
          ''
        );

        $rs->moveNext();
      }
        
      header('Content-Type: application/json');
      die(json_encode($data));
    }/*}}}*/    

    function _AllData(&$base)/*{{{*/
    {
      //validate_token();
      //$base->db->debug = 1; 
      $pid = $this->get_var('pid');
      $regpid = $this->get_var('regpid');
      $regnum = $this->get_var('regnum');

      $sql = "SELECT b.hdrname, b.no_urut,  
                    a.bprid, a.is_confirmed, a.confirm_date, 
                    a.description, a.input_date, a.numcount, 
                    c.name_real as dokter,
                    (CASE WHEN a.bphid=2 THEN e.class_name 
                      WHEN a.bphid=3 THEN d.class_name 
                        WHEN a.bphid IN (4,5) THEN i.name_formal
                        WHEN a.bphid IN (16,40) THEN (CASE WHEN f.is_inpatient='f' THEN 'RAWAT JALAN' ELSE 'RAWAT INAP' END)
                        WHEN a.bphid=42 THEN g.class_name
                        WHEN a.bphid=48 THEN h.class_name
                      ELSE '' END) as kelas,
                        j.name_real as usercreate
              FROM bill_patient_row a
                    INNER JOIN bill_patient_header b ON (CASE WHEN a.bphid_assign IS NOT NULL THEN a.bphid_assign ELSE a.bphid END)=b.bphid
                    LEFT JOIN person c ON c.pid=a.doctor_id
                    LEFT JOIN (SELECT x.ptid, z.hcid, z.class_name FROM patient_tindakan x, poly_tdk_tarif y, hotel_class z 
                          WHERE x.pttid=y.pttid AND y.hcid=z.hcid) d ON (d.ptid=a.bill_id AND a.bphid=3)
                    LEFT JOIN (SELECT x.paid, z.hcid, z.class_name FROM patient_alat x, equipment_tarif y, hotel_class z 
                          WHERE x.etid=y.etid AND y.hcid=z.hcid) e ON (e.paid=a.bill_id AND a.bphid=2)
                  INNER JOIN regpatient f ON f.regpid=a.regpid
                    LEFT JOIN (SELECT x.ptid, z.hcid, z.class_name FROM hemodialisa_tindakan_list x, poly_tdk_tarif y, hotel_class z 
                          WHERE x.pttid=y.pttid AND y.hcid=z.hcid) g ON (g.ptid=a.bill_id AND a.bphid=42)
                    LEFT JOIN (SELECT x.ptid, z.hcid, z.class_name FROM rehab_medik_tindakan_list x, poly_tdk_tarif y, hotel_class z 
                          WHERE x.pttid=y.pttid AND y.hcid=z.hcid) h ON (h.ptid=a.bill_id AND a.bphid=48)
                    INNER JOIN department i ON i.did=f.current_dept_nr
                    LEFT JOIN person j ON j.pid=a.create_id
                    LEFT JOIN (SELECT DISTINCT v.ptid FROM patient_tindakan v, poly_tdk_list w, poly_tdk_list_sub x, poly_tdk_sub y, department z
                                  WHERE v.ptiid=w.ptiid AND w.ptiid=x.ptiid AND x.ptsid=y.ptsid AND y.did=z.did 
                                        AND z.dept_type='1' AND z.is_dept_list='3') k ON (k.ptid=a.bill_id AND a.bphid=3)
              WHERE (a.bpid IS NULL OR a.is_billed='f') AND a.parent_bprid IS NULL 
                    AND (CASE WHEN b.bphid=3 THEN k.ptid ELSE a.bill_id END)=a.bill_id
                    AND b.bphid IN (3,4,5,16,40,42,48) AND a.regpid=? 
              ORDER BY b.no_urut, a.skb_amount, a.is_paket, a.ppid, a.input_date";

      //supaya ga terlalu besar return nya krn default adalah numeric (fields[0]='nama') dan assoc (fields['name_real'] = 'nama')
      $base->dbsetMode(ADODB_FETCH_ASSOC);
      $rs = $base->db->Execute($sql,array($regpid));

      $data = array();
      $no = 1;
      while( !$rs->EOF )
      {
        $diagnosa = nl2br(str_replace(" ","&nbsp;",$rs->fields['diagnosa']));

        if($res->fields['is_finished']=='t') 
          $hsl_pemeriksaan = nl2br($res->fields['hsl_pemeriksaan']);
        else 
          $hsl_pemeriksaan="<font color=red><i>".$base->getLang('(Belum ada jawaban / jawaban belum selesai)')."</i></font>";

        $data[] = array(
          $rs->fields['bprid'].'|'.$rs->fields['pid'].'|'.$rs->fields['regnum'].'|'.$rs->fields['regpid'].'|All',
          $rs->fields['is_confirmed'].'|'.date('F d, Y H:i',strtotime($rs->fields['confirm_date'])),
          $rs->fields['hdrname'] . ' - ' . $rs->fields['description'],
          date('H:i',strtotime($rs->fields['input_date'])),          
          $rs->fields['numcount'],
          $rs->fields['dokter'],
          $rs->fields['kelas'],
          $rs->fields['usercreate']
        );

        $rs->moveNext();
      }
        
      header('Content-Type: application/json');
      die(json_encode($data));
    }/*}}}*/

    function sub_apiDelTreatment(&$base)/*{{{*/
    {
      # untuk function api harus validasi token dulu
      #validate_token();

      $type = $this->get_var('type');

      switch ($type) {
        case 'Pro':
          $this->_ProDel($base);
          break;

        case 'Equ':
          $this->_EquDel($base);
          break;        

        case 'Med':
          $this->_MedDel($base);
          break;

        case 'Gizi':
          $this->_GiziDel($base);
          break;
        
        default:
          $this->_ProDel($base);
          break;
      }
    }/*}}}*/

    function _ProDel(&$base)/*{{{*/
    {
      $type = $this->get_var('type');
      $pid = $this->get_var('pid');
      $regpid = $this->get_var('regpid');
      $regnum = $this->get_var('regnum');
      $idorder = $this->get_var('idorder');
      $notes = $this->get_var('val');

      $is_orderable = $this->is_orderable($base, $regpid);
      if($is_orderable!=1)
      {
        $data['status'] = 'billConfirm';
      } else {
        $sqc = "SELECT bpid FROM bill_patient_row WHERE regpid=? AND bphid='3' AND bill_id=?";
        $bpid = $base->db->GetOne($sqc,array($regpid,$idorder));
        if($bpid == '') {
          $ok = true;
          $base->kcfg['soft_error'] = true;
          $base->db->beginTrans();
          $base->db->debug = 1; // debug

          $sql = "INSERT INTO patient_tindakan_backup SELECT ?, now(), ?, * FROM patient_tindakan WHERE ptid=?";            
          if($ok) $ok = $base->db->Execute($sql,array($this->S['userdata']->pid, $notes, $idorder));

          $sql = "delete from patient_tindakan where ptid=?";            
          if($ok) $ok = $base->db->Execute($sql,array($idorder));
          
          $sql="delete from bill_patient_row where bill_id=? and bphid=3";
          if($ok) $ok = $base->db->Execute($sql,array($idorder));

          if (($ok == false) || $base->db->debug){
            $errmsg = $base->getLang('Kesalahan Insert.' . $base->db->errormsg());
            $data['msg'] = $errmsg;
            $base->db->rollBackTrans();
            $data['status'] = 'debug';
          }else{
            $base->db->commitTrans();       
          }
          $base->kcfg['soft_error'] = false;

          if($ok) $data['status'] = 'success';
          else $data['status'] = 'failed';
        } else {
          $sqd = "SELECT b.tdkname FROM patient_tindakan a, poly_tdk_list b WHERE a.ptiid=b.ptiid AND a.ptid=?";
          $tdkname = $base->db->GetOne($sqd,array($idorder));
          
          $data['status'] = 'billPayment';
          $data['ordername'] = $tdkname;
        }
      }

      header('Content-Type: application/json');
      die(json_encode($data));

    }/*}}}*/

    function _EquDel(&$base)/*{{{*/
    {
      $type = $this->get_var('type');
      $pid = $this->get_var('pid');
      $regpid = $this->get_var('regpid');
      $regnum = $this->get_var('regnum');
      $idorder = $this->get_var('idorder');
      $notes = $this->get_var('val');

      $is_orderable = $this->is_orderable($base, $regpid);
      if($is_orderable!=1)
      {
        $data['status'] = 'billConfirm';
      } else {
        $sqc = "SELECT bpid FROM bill_patient_row WHERE regpid=? AND bphid='2' AND bill_id=?";
        $bpid = $base->db->GetOne($sqc,array($regpid,$idorder));
        if($bpid == '') {
          $ok = true;
          $base->kcfg['soft_error'] = true;
          $base->db->beginTrans();
          //$base->db->debug = 1; // debug

          $sql = "INSERT INTO patient_alat_backup SELECT ?, now(), ?, * FROM patient_alat WHERE paid=?";            
          if($ok) $ok = $base->db->Execute($sql,array($this->S['userdata']->pid, $notes, $idorder));

          $sql = "delete from patient_alat where paid=?";            
          if($ok) $ok = $base->db->Execute($sql,array($idorder));
          
          $sql="delete from bill_patient_row where bill_id=? and bphid=2";
          if($ok) $ok = $base->db->Execute($sql,array($idorder));

          if (($ok == false) || $base->db->debug){
            $errmsg = $base->getLang('Kesalahan Insert.' . $base->db->errormsg());
            $data['msg'] = $errmsg;
            $base->db->rollBackTrans();
            $data['status'] = 'debug';
          }else{
            $base->db->commitTrans();       
          }
          $base->kcfg['soft_error'] = false;

          if($ok) $data['status'] = 'success';
          else $data['status'] = 'failed';
        } else {
          $sqd = "SELECT b.longname FROM patient_alat a, equipment b WHERE a.eqid=b.eqid AND a.paid=?";
          $longname = $base->db->GetOne($sqd,array($idorder));
          
          $data['status'] = 'billPayment';
          $data['ordername'] = $longname;
        }
      }

      header('Content-Type: application/json');
      die(json_encode($data));

    }/*}}}*/

    function _MedDel(&$base)/*{{{*/
    {
      $type = $this->get_var('type');
      $pid = $this->get_var('pid');
      $regpid = $this->get_var('regpid');
      $regnum = $this->get_var('regnum');
      $idorder = $this->get_var('idorder');
      $notes = $this->get_var('val');

      $is_orderable = $this->is_orderable($base, $regpid);
      if($is_orderable!=1)
      {
        $data['status'] = 'billConfirm';
      } else {

        $sqc = "SELECT bpid FROM bill_patient_row 
                WHERE regpid=? AND bphid IN (16,40) AND bpid NOTNULL AND 
                      bill_id IN (SELECT x.kode_trans_d FROM transaksi_d x WHERE x.kode_trans=?)";
        $bpid = $base->db->GetOne($sqc,array($regpid,$idorder));
        if($bpid == '') {

          require_once($base->kcfg['basedir'] . 'templates/v5/modules/inventory/inventory_transaction/inventory_transaction.php');        
          $app = new inventory_transaction($base);
          $ok = $app->delete_resep($base, $regpid, $idorder, $_SESSION['userdata']->pid, 'boolean');

          if (!$ok) {
            $data['msg'] = $app->errmsg;
            $data['status'] = 'failed';
          } else {
            $data['status'] = 'success';
          }

        } else {

          $sqd = "SELECT b.longname FROM patient_alat a, equipment b WHERE a.eqid=b.eqid AND a.paid=?";
          $longname = $base->db->GetOne($sqd,array($idorder));
          
          $data['status'] = 'billPayment';
          $data['ordername'] = $longname;

        }

      }

      header('Content-Type: application/json');
      die(json_encode($data));

    }/*}}}*/

    function _GiziDel(&$base)/*{{{*/
    {
      $type = $this->get_var('type');
      $pid = $this->get_var('pid');
      $regpid = $this->get_var('regpid');
      $regnum = $this->get_var('regnum');
      $idorder = $this->get_var('idorder');
      $notes = $this->get_var('val');

      $is_orderable = $this->is_orderable($base, $regpid);
      if($is_orderable!=1)
      {
        $data['status'] = 'billConfirm';
      } else {
        $sqc = "SELECT bpid FROM bill_patient_row WHERE regpid=? AND bphid='6' AND bill_id=?";
        $bpid = $base->db->GetOne($sqc,array($regpid,$idorder));
        if($bpid == '') {
          $ok = true;
          $base->kcfg['soft_error'] = true;
          $base->db->beginTrans();
          //$base->db->debug = 1; // debug

          $sql = "INSERT INTO jangmed_order_backup SELECT ?, now(), ?, * FROM jangmed_order WHERE jmid=?";            
          if($ok) $ok = $base->db->Execute($sql,array($this->S['userdata']->pid, $notes, $idorder));

          $sql = "delete from jangmed_order where jmid=?";            
          if($ok) $ok = $base->db->Execute($sql,array($idorder));
          
          $sql="delete from bill_patient_row where bill_id=? and bphid=6";
          if($ok) $ok = $base->db->Execute($sql,array($idorder));

          if (($ok == false) || $base->db->debug){
            $errmsg = $base->getLang('Kesalahan Insert.' . $base->db->errormsg());
            $data['msg'] = $errmsg;
            $base->db->rollBackTrans();
            $data['status'] = 'debug';
          }else{
            $base->db->commitTrans();       
          }
          $base->kcfg['soft_error'] = false;

          if($ok) $data['status'] = 'success';
          else $data['status'] = 'failed';
        } else {
          $sqd = "SELECT a.diagnosa FROM jangmed_order a WHERE a.jmid=?";
          $diagnosa = $base->db->GetOne($sqd,array($idorder));
          
          $data['status'] = 'billPayment';
          $data['ordername'] = $diagnosa;
        }
      }

      header('Content-Type: application/json');
      die(json_encode($data));

    }/*}}}*/

    function sub_apiGetDetail($base) 
    {
      $idorder = $this->get_var('idorder');
      $idtab = $this->get_var('idtab');
      //$base->db->debug = 1;

      switch($idtab) {
        case 'Lab': 
          //$base->db->debug = 1;
/*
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
                          WHERE   a.locid=b.locid AND a.lpid=c.lpid AND a.locid=? AND a.id_parent=1) as aa 
                          WHERE 1=1 
                        ORDER BY aa.lpgid,aa.urutan,aa.lodid,aa.no_urut,aa.id_parent,aa.lpid_header,aa.lpid_parent DESC,LOWER(aa.lpname)";
          $base->dbsetMode(ADODB_FETCH_ASSOC);
          $rs = $base->db->Execute($sql_param,array($idorder));
          $last_lpgrname = '';

          $no =1;
          $notes = $rs->fields['finish_note'];

          while(!$rs->EOF)
          {            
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
            
            $sql_child="SELECT * 
                        FROM laboratory_order_chem_detail a, laboratory_param_detail b 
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
              $lpsatuan2 = $base->dbGetOne("SELECT lpsatuan FROM laboratory_param WHERE lpid={$rs_child->fields['lpid']}");
              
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
                  
                  $subsubsub[$rs_child4->fields['lpid_urut']] = array(
                    'lpid' => $rs_child4->fields['lpid'],
                    'lpname' => $lpname4,
                    'flag'  => $flag_rev4,
                    'result'  => $result4 ? $result4 : '',
                    'satuan'  => ($is_header4=='t')?'':$sat4,
                    'nilai_normal'  => nl2br($nilai_normal4),
                    'is_header' => $is_header4,
                  );

                  $sub_no4++;
                  $rs_child4->moveNext();
                }

                $subsub[$rs_child3->fields['lpid_urut']] = array(
                  'lpid' => $rs_child3->fields['lpid'],
                  'lpname' => $lpname3,
                  'flag'  => $flag_rev3,
                  'result'  => $result3 ? $result3 : '',
                  'satuan'  => ($is_header3=='t')?'':$sat3,
                  'nilai_normal'  => nl2br($nilai_normal3),
                  'is_header' => $is_header3,
                  'subsubsub' => $subsubsub
                );
                $subsubsub = array();

                $sub_no3++;
                $rs_child3->moveNext();
              }

              $sub[$rs_child->fields['lpid_urut']] = array(
                'lpid' => $rs_child->fields['lpid'],
                'lpname' => $lpname2,
                'flag'  => $flag_rev2,
                'result'  => $result2 ? $result2 : '',
                'satuan'  => ($is_header2=='t')?'':$sat2,
                'nilai_normal'  => nl2br($nilai_normal2),
                'is_header' => $is_header2,
                'subsub' => $subsub
              );
              $subsub = array();

              $sub_no++;
              $rs_child->moveNext();
            }

            $lpnem = explode("[",$rs->fields['lpname']);
            $xlpnem = TRIM($lpnem[0]);

            $data[$rs->fields['lodid']] = array(
              'lpid' => $rs->fields['lpid'],
              'lpname' => $xlpnem,
              'flag'  => $flag_rev,
              'result'  => $result ? $result : '',
              'satuan'  => ($is_header=='t')?'':$rs->fields['lpsatuan'],
              'nilai_normal'  => nl2br($nilai_normal),
              'is_header' => $is_header,
              'sub' => $sub
            );
            $sub = array();
            
            $no++;
            $last_lpgrname = $rs->fields['lpgrname'];
            $rs->moveNext();
          }
*/          

          //if($this->S['userdata']->pid == 1) $base->db->debug = 1;

          $sql_lis = "SELECT a.no_urut, a.nama_pemeriksaan, a.hasil, a.normal, a.unit, a.type, a.flag
                  FROM lab_hasil a
                  WHERE a.no_kunjungan = ? 
                  ORDER BY a.no_urut";
          $base->dbsetMode(ADODB_FETCH_ASSOC);
          $rs_lis = $base->db->Execute($sql_lis,array($idorder));

          if($rs_lis->EOF)
          {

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
                WHERE   a.locid=b.locid AND a.lpid=c.lpid AND a.locid=? AND a.id_parent=1) as aa
                WHERE 1=1
              ORDER BY aa.lpgid,aa.urutan,aa.lodid,aa.no_urut,aa.id_parent,aa.lpid_header,aa.lpid_parent DESC,LOWER(aa.lpname)";
$base->dbsetMode(ADODB_FETCH_ASSOC);
$rs = $base->db->Execute($sql_param,array($idorder));
$last_lpgrname = '';

$no =1;
$notes = $rs->fields['finish_note'];

while(!$rs->EOF)
{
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

  $sql_child="SELECT *
              FROM laboratory_order_chem_detail a, laboratory_param_detail b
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
    $lpsatuan2 = $base->dbGetOne("SELECT lpsatuan FROM laboratory_param WHERE lpid={$rs_child->fields['lpid']}");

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

        $subsubsub[$rs_child4->fields['lpid_urut']] = array(
          'lpid' => $rs_child4->fields['lpid'],
          'lpname' => $lpname4,
          'flag'  => $flag_rev4,
          'result'  => $result4 ? $result4 : '',
          'satuan'  => ($is_header4=='t')?'':$sat4,
          'nilai_normal'  => nl2br($nilai_normal4),
          'is_header' => $is_header4,
        );

        $sub_no4++;
        $rs_child4->moveNext();
      }

      $subsub[$rs_child3->fields['lpid_urut']] = array(
        'lpid' => $rs_child3->fields['lpid'],
        'lpname' => $lpname3,
        'flag'  => $flag_rev3,
        'result'  => $result3 ? $result3 : '',
        'satuan'  => ($is_header3=='t')?'':$sat3,
        'nilai_normal'  => nl2br($nilai_normal3),
        'is_header' => $is_header3,
        'subsubsub' => $subsubsub
      );
      $subsubsub = array();

      $sub_no3++;
      $rs_child3->moveNext();
    }

    $sub[$rs_child->fields['lpid_urut']] = array(
      'lpid' => $rs_child->fields['lpid'],
      'lpname' => $lpname2,
      'flag'  => $flag_rev2,
      'result'  => $result2 ? $result2 : '',
      'satuan'  => ($is_header2=='t')?'':$sat2,
      'nilai_normal'  => nl2br($nilai_normal2),
      'is_header' => $is_header2,
      'subsub' => $subsub
    );
    $subsub = array();

    $sub_no++;
    $rs_child->moveNext();
  }

  $lpnem = explode("[",$rs->fields['lpname']);
  $xlpnem = TRIM($lpnem[0]);

  $print_lis =$base->dbGetOne("SELECT data FROM configs_rs WHERE confname='print_hasil_lis'");

  $data[$rs->fields['lodid']] = array(
    'lpid' => $rs->fields['lpid'],
    'lpname' => $xlpnem,
    'flag'  => $flag_rev,
    'result'  => $result ? $result : '',
    'satuan'  => ($is_header=='t')?'':$rs->fields['lpsatuan'],
    'nilai_normal'  => nl2br($nilai_normal),
    'is_header' => $is_header,
    'sub' => $sub,
    'is_lis' => 'f',
    'print_lis' => $print_lis,
  );
  $sub = array();

  $no++;
  $last_lpgrname = $rs->fields['lpgrname'];
  $rs->moveNext();
}

          }
          else // jika hasil dari lis sudah ada
          {

            while(!$rs_lis->EOF)
            {
              $output = mb_convert_encoding($rs_lis->fields['unit'], 'UTF-8', 'WINDOWS-1252');
              $rs_lis->fields['unit'] = htmlentities($output);

              if($rs_lis->fields['type'] == 'H') $pemeriksaan = '<b>'.str_replace(' ','&nbsp;',$rs_lis->fields['nama_pemeriksaan']).'</b>';
              elseif($rs_lis->fields['type'] == 'P') $pemeriksaan = '<b>'.str_replace(' ','&nbsp;',$rs_lis->fields['nama_pemeriksaan']).'</b>';
              else $pemeriksaan = str_replace(' ','&nbsp;',$rs_lis->fields['nama_pemeriksaan']);

              $hasil = $rs_lis->fields['hasil'];
	      if($rs_lis->fields['flag'] == 'H' || $rs_lis->fields['flag'] == 'L') $hasil = '<span style="color: #f00;">' . $rs_lis->fields['hasil'] . ' *</span>';

	      $print_lis =$base->dbGetOne("SELECT data FROM configs_rs WHERE confname='print_hasil_lis'");

              $data[$rs_lis->fields['no_urut']] = array(
                //'lpid' => $rs->fields['lpid'],
                'lpname' => $pemeriksaan,
                //'flag'  => $flag_rev,
                'result'  => $hasil,
                'satuan'  => $rs_lis->fields['unit'],
                'nilai_normal'  => nl2br($rs_lis->fields['normal']),
                //'is_header' => $is_header,
                //'sub' => $sub
		'is_lis' => 't',
		'print_lis' => $print_lis
              );

              $rs_lis->moveNext();
            }
          }

/*
          echo "<pre>";
          print_r($data);
          echo "</pre>";
*/
          break;

        case 'Rad': 
          
          $sql = "select (d.rad_group_name || ' - ' || b.jenis_periksa) as jenis_periksa, 
                          a.diagnosa, a.no_scan, a.roid, a.regpid, a.pacs_study_link --add icep
                  FROM radiologi_order a,radiologi_setup b,radiologi_order_mst c, radiologi_group d 
                  WHERE a.rsid=b.rsid AND a.romid=c.romid AND c.romid=? AND d.rgrid=b.rgrid  ORDER BY a.rsid desc";
          $base->dbsetMode(ADODB_FETCH_ASSOC);
          $rs = $base->db->Execute($sql,array($idorder));
			
			// pacs
		/*	loadclass('modules.pacs');
			$pacs = new pacs($base);			
			$pacs->_check_status_by_romid($base,$idorder);*/
			// end pacs

          $data = array(); $i = 0;
          while(!$rs->EOF) {
			  			
            $rs->fields['diagnosa'] = str_replace('\"','"',$rs->fields['diagnosa']);
				
            $data[$i] = $rs->fields;

            $i++;
            $rs->moveNext();
          }

          break;

        case 'Med': 
          
          $sql = "SELECT b.kode_brg, b.nama_brg, a.banyak, a.jumlah, a.kode_satuan
              FROM transaksi_d a,mst_barang b,mst_satuan c 
              WHERE a.kode_brg=b.kode_brg 
                    AND a.kode_satuan=c.kode_satuan AND a.kode_trans=?";
          $base->dbsetMode(ADODB_FETCH_ASSOC);
          $rs = $base->db->Execute($sql,array($idorder));

          $data = array(); $i = 0;
          while(!$rs->EOF) {

            $data[$i] = $rs->fields;

            $i++;
            $rs->moveNext();
          }

          break;
      }      

      //$data['MedItem'] = $data;
      header('Content-Type: application/json');
      die(json_encode($data));
    }

    function sub_apiUpdateBillConfirmation($base) 
    {
      //$base->db->debug = true;

      $pid = $this->get_var('pid');
      $regpid = $this->get_var('regpid');
      $arr = $this->get_var('arr');
      $userid = $_SESSION["userdata"]->pid;
      $date_now = date("d-m-Y H:i:s", time());

      foreach($arr as $k => $bprid) {
        $rec["modify_time"] = $date_now;
        $rec["modify_id"] = $userid;

        $rec["is_confirmed"] = "t"; 
        $rec["confirm_date"] = $date_now;
        $rec["confirm_pid"] = $userid;

        $sql = "SELECT * FROM bill_patient_row WHERE bprid = " . $bprid;
        $rs  = $base->dbQuery($sql);
        $sqlu = $base->db->getUpdateSql($rs, $rec);
        
        $ok = $base->dbQuery($sqlu);
        if(!$ok) break;                       
        $rec = ''; // membersihkan array    
      }

      $base->kcfg['soft_error'] = true;
      $base->db->beginTrans();

      if($base->db->debug == true) 
      {
        $base->db->rollBackTrans();
        die('DEBUG');
      }
      
      if(!$ok) {
        $data['msg'] = 'Error!';
        $base->db->rollBackTrans();
      } else {
        $data['msg'] = 'Success';
        $base->db->commitTrans();
      }
      
      $base->kcfg['soft_error'] = false;

      header('Content-Type: application/json');
      die(json_encode($data));

    }

    function sub_getPatientICD10($base) {      
      $regpid = $this->get_var('regpid');

      $sql = "SELECT ((CASE WHEN a.is_utama='t' THEN 'Utama : ' ELSE 'Tambahan : ' END) || b.kode || ' ' || b.nama) as icdname
              FROM patient_icd a, icd10 b WHERE b.icdid=a.icdid AND a.regpid={$regpid}";
      $rs = $base->dbQuery($sql);

      $ret = '';
      while(!$rs->EOF) {
        $ret .= trim($rs->fields['icdname']).'\n';
        $rs->moveNext();
      }      

      header('Content-Type: application/json');
      die(json_encode(array('ret'=>$ret)));
    }
    function sub_apiCekOrderLab($base) {      
      $pid = $this->get_var('pid');
      $lpid_arr = $this->get_var('lpids');

      foreach( $lpid_arr as $lpid )
        { 
          $tdkname = $base->dbgetone("SELECT lpname FROM laboratory_param WHERE lpid = $lpid");
          #cek tindakan sebelumnya
          $cek_order = $base->dbgetone("select b.regpid from laboratory_order_chem_detail a,laboratory_order_chem b, regpatient c 
      where a.locid = b.locid AND b.regpid = c.regpid AND a.lpid = $lpid AND date(a.create_time) = date(now()) AND c.pid = $pid order by a.lodid DESC limit 1");	
          if($cek_order != ''){
                        die(json_encode(array('success'=>false, 'msg'=>'Tindakan : '.$tdkname.' Sudah Diorder !!','regpid'=>$cek_order)));
          }else{
            die(json_encode(array('success'=>true)));
          }
        }

    }
    
    function sub_apiCekOrderRad($base) {      
      $pid = $this->get_var('pid');
      $rsid_arr = $this->get_var('rsids');

      foreach( $rsid_arr as $k=>$v )
        { 
          $janis_periksa = $base->dbgetone("select jenis_periksa from radiologi_setup where rsid = $v");
          #cek tindakan sebelumnya
	        $cek_order = $base->dbgetone("select a.regpid from radiologi_order a, regpatient c  where a.regpid = c.regpid AND c.pid = $pid AND a.rsid = $v AND date(a.create_time) = date(now())");
          if($cek_order != ''){
                        die(json_encode(array('success'=>false, 'msg'=>'Tindakan : '.$janis_periksa.' Sudah Diorder !!','regpid'=>$cek_order)));
          }else{
            die(json_encode(array('success'=>true)));
          }
        }

    }

    function sub_apiCekOrderRdt($base) {      
      $pid = $this->get_var('pid');
      $rsid_arr = $this->get_var('rsids');

      foreach( $rsid_arr as $k=>$v )
        { 
          $janis_periksa = $base->dbgetone("select jenis_periksa from radio_therapy_setup where rtsid = $v");
          #cek tindakan sebelumnya
	        $cek_order = $base->dbgetone("select a.regpid from radio_therapy_order a, regpatient c  where a.regpid = c.regpid AND c.pid = $pid AND a.rtsid = $v AND date(a.create_time) = date(now())");
          if($cek_order != ''){
                        die(json_encode(array('success'=>false, 'msg'=>'Tindakan : '.$janis_periksa.' Sudah Diorder !!','regpid'=>$cek_order)));
          }else{
            die(json_encode(array('success'=>true)));
          }
        }

    }

    function sub_apiCekOrderPaket($base) {      
      $pid = $this->get_var('pid');
      $add_prid = $this->get_var('add_prid');

      if( $add_prid != '' )
        { 
          $janis_paket = $base->dbgetone("select paket_nama from paket_rawat where prid = $add_prid");
          #cek tindakan sebelumnya
	        $cek_order = $base->dbgetone("select a.regpid from paket_pasien  a, regpatient c  where a.regpid = c.regpid AND c.pid = $pid AND a.prid = $add_prid");
          if($cek_order != ''){
                        die(json_encode(array('success'=>false, 'msg'=>'Tindakan : '.$janis_paket.' Sudah Diorder !!','regpid'=>$cek_order)));
          }else{
            die(json_encode(array('success'=>true)));
          }
        }

    }

    function sub_apiCekOrderRadiologi($base) {      
      $pid = $this->get_var('pid');
      $rsid_arr = $this->get_var('rsids');

      foreach( $rsid_arr as $k=>$v )
        { 
          $janis_periksa = $base->dbgetone("select jenis_periksa from radiologi_setup where rsid = $v");
          #cek tindakan sebelumnya
	        $cek_order = $base->dbgetone("select a.regpid from radiologi_order a, regpatient c  where a.regpid = c.regpid AND c.pid = $pid AND a.rsid = $v AND date(a.create_time) = date(now())");
          if($cek_order != ''){
                        die(json_encode(array('success'=>false, 'msg'=>'Tindakan : '.$janis_periksa.' Sudah Diorder !!','regpid'=>$cek_order)));
          }else{
            die(json_encode(array('success'=>true)));
          }
        }

    }


    function sub_apiCekOrderHemo($base) {      
      $pid = $this->get_var('pid');
      $ptiid_arr = $this->get_var('ptiid');

      foreach( $ptiid_arr as $k=>$v )
        { 
          $tdk_name = $base->dbgetone("select tdkname from poly_tdk_list where ptiid = $v");
          #cek tindakan sebelumnya
	        $cek_order = $base->dbgetone("select a.regpid from hemodialisa_tindakan_list a, regpatient c  where a.regpid = c.regpid AND c.pid = $pid AND ptiid = $v AND date(a.create_time) = date(now())");
          if($cek_order != ''){
                        die(json_encode(array('success'=>false, 'msg'=>'Tindakan : '.$tdk_name.' Sudah Diorder !!','regpid'=>$cek_order)));
          }else{
            die(json_encode(array('success'=>true)));
          }
        }

    }

    /* s : coding_darah */
    function _DarahData(&$base)/*{{{*/
    {
      //validate_token();
      //$base->db->debug = 1; 
      $pid = $this->get_var('pid');
      $regpid = $this->get_var('regpid');
      $regnum = $this->get_var('regnum');

      $sql = "SELECT a.*,
                    (SELECT nama FROM list_dokter_perawat WHERE pid = a.doctor_id) AS name_doctor 
        , r.pid, r.no_reg as regnum, r.regpid,b.nama_jenis,get_name(a.user_terima) as user_terima,get_name(a.user_sampling) as user_sampling
        , (SELECT get_name(z.create_id) from bank_darah_pemberian z where z.bdid=a.bdid AND z.is_retur is not true LIMIT 1) as user_transaksi
        , (SELECT z.create_time from bank_darah_pemberian z where z.bdid=a.bdid AND z.is_retur is not true LIMIT 1) as waktu_transaksi
        , (SELECT z.reaksi_alergi FROM mst_alergi_darah z where z.madid=a.madid LIMIT 1) as reaksi_alergi
				, a.is_verif, get_name(a.verif_by) AS verif_user, a.verif_time
               FROM bank_darah_order a
              INNER JOIN regpatient r ON r.regpid=a.regpid
              INNER JOIN mst_jenis_darah b ON b.kode_jenis=a.jenis_darah
               WHERE a.regpid=? 
               ORDER BY a.tgl_order";

      //supaya ga terlalu besar return nya krn default adalah numeric (fields[0]='nama') dan assoc (fields['name_real'] = 'nama')
      $base->dbsetMode(ADODB_FETCH_ASSOC);
      $rs = $base->db->Execute($sql,array($regpid));

      $data = array();
      $no = 1;
      while( !$rs->EOF )
      {
        if($rs->fields['rhesus']=='t'){
            $rhesus = 'Positif';
        }else{
            $rhesus = 'Negatif';
        }
        $diagnosa = nl2br(str_replace(" ","&nbsp;",$rs->fields['keterangan']));

        $sql_ktg = "SELECT no_kantong from bank_darah_pemberian where is_retur is not true AND bdid=".$rs->fields['bdid'];
  $rs_ktg  = $base->dbQuery($sql_ktg);

  $no_kantong = '';
        while( !$rs_ktg->EOF )
        {
            $no_kantong .= '<b>- <u>'.$rs_ktg->fields['no_kantong'].'</u></b><br>';
            $rs_ktg->moveNext();
        }

        if($no_kantong==''){
          $no_kantong = 'Belum Ada Proses Pemberian Darah';
        }

        if($rs->fields['is_terima']=='t'){
          $user_terima = '<p1 style="color:red">'.$rs->fields['user_terima'].'<br>['.date('d F Y H:i:s',strtotime($rs->fields['tgl_terima'])).']</p1>';
        }else{
          $user_terima = '';
        }

  if($rs->fields['is_sampling']=='t'){
          $user_sampling = '<p1 style="color:red">'.$rs->fields['user_sampling'].'<br>['.date('d F Y H:i:s',strtotime($rs->fields['tgl_sampling'])).']</p1>';
        }else{
          $user_sampling = '';
        }

        $data[] = array(
          $rs->fields['bdid'].'|'.$rs->fields['pid'].'|'.$rs->fields['regnum'].'|'.$rs->fields['regpid'].'|Darah',
          $rs->fields['bdid'],
          date('d F Y',strtotime($rs->fields['tgl_order'])),
          $rs->fields['name_doctor'],
          $rs->fields['nama_jenis'],
          $rhesus,
          $rs->fields['gol_darah'],
          $rs->fields['jumlah'],
          $no_kantong,
          $rs->fields['vol'],
          date('F d, Y',strtotime($rs->fields['tgl_diperlukan'])),
					$rs->fields['reaksi_alergi'],
					$rs->fields['is_verif'] == 't' ? $rs->fields['verif_user'].'<br>['.date('d F Y H:i:s',strtotime($rs->fields['verif_time'])).']' : '',
					$rs->fields['user_transaksi'] != '' ? $rs->fields['user_transaksi'].'<br>['.date('d F Y H:i:s',strtotime($rs->fields['waktu_transaksi'])).']' : '',
					$user_terima,
					$user_sampling
          // ''
        );

        $rs->moveNext();
      }
        
      header('Content-Type: application/json');
      die(json_encode($data));
    }/*}}}*/
    /* e : coding_darah */
    /* s : coding_darah */
    function sub_apiUpdateStatusDarah($base) 
    {
      // $base->db->debug = true;

      $pid = $this->get_var('pid');
      $regpid = $this->get_var('regpid');
      $regnum = $this->get_var('regnum');
      $idorder = $this->get_var('idorder');
      $userid = $_SESSION["userdata"]->pid;
      $date_now = 'now()';
      $is_reaksi = $this->get_var('is_reaksi');
    
    //if($_SESSION["userdata"]->pid==1){
    
  //}

        $rec["is_terima"] = "t"; 
        $rec["tgl_terima"] = $date_now;
  $rec["user_terima"] = $userid;
  $rec["is_reaksi"] = $is_reaksi;

        $sql = "SELECT * FROM bank_darah_order WHERE bdid = " . $idorder;
        $rs  = $base->dbQuery($sql);
        $sqlu = $base->db->getUpdateSql($rs, $rec);
        
        $ok = $base->dbQuery($sqlu);
        if(!$ok) break;                       
        $rec = ''; // membersihkan array    

      $base->kcfg['soft_error'] = true;
      $base->db->beginTrans();

      if($base->db->debug == true) 
      {
        $base->db->rollBackTrans();
        die('DEBUG');
      }
      
      if(!$ok) {
        $data['msg'] = 'Error!';
        $base->db->rollBackTrans();
      } else {
        $data['msg'] = 'Success';
        $base->db->commitTrans();
      }
      
      $base->kcfg['soft_error'] = false;

      header('Content-Type: application/json');
      die(json_encode($data));

    }

    function sub_apiUpdateSamplingDarah($base)
    {
      // $base->db->debug = true;

      $pid = $this->get_var('pid');
      $regpid = $this->get_var('regpid');
      $regnum = $this->get_var('regnum');
      $idorder = $this->get_var('idorder');
      $userid = $_SESSION["userdata"]->pid;
      $date_now = 'now()';


        $rec["is_sampling"] = "t";
        $rec["tgl_sampling"] = $date_now;
        $rec["user_sampling"] = $userid;

        $sql = "SELECT * FROM bank_darah_order WHERE bdid = " . $idorder;
        $rs  = $base->dbQuery($sql);
        $sqlu = $base->db->getUpdateSql($rs, $rec);

        $ok = $base->dbQuery($sqlu);
        if(!$ok) break;
        $rec = ''; // membersihkan array

      $base->kcfg['soft_error'] = true;
      $base->db->beginTrans();

      if($base->db->debug == true)
      {
        $base->db->rollBackTrans();
        die('DEBUG');
      }

      if(!$ok) {
        $data['msg'] = 'Error!';
        $base->db->rollBackTrans();
      } else {
        $data['msg'] = 'Success';
        $base->db->commitTrans();
      }

      $base->kcfg['soft_error'] = false;

      header('Content-Type: application/json');
      die(json_encode($data));

    }
    /* e : coding_darah */


  }

  auto_exec(__FILE__);
