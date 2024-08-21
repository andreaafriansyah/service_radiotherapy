<?php
/**
 * @author  Rio  <rio@terakorp.com>
*/
loadClass('dateparse');
class dead_patient extends report
{
	var $tpl = "";
	var $modname = "";
	var $errormsg="";

	//parameter 'base' is a caller class that extends base class
	function dead_patient(&$base,$submenu="")/*{{{*/
	{
    	if (!defined("BASE_LOADED")) die("dead_patient: base class not loaded");

    //run parent's constructor
    $this->modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("dead_patient: no submenu '$submenu' function");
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
			else return $this->sub_dead_patient_list($base);
	}/*}}}*/
	
	function sub_dead_patient_list($base)
	{
		#$base->db->debug = true;

		$dead_place = $this->get_var('dead_place');
		$hcid = $this->get_var('hcid');
		#print_r($this->P);
		#die();
		
		$is_excel = $this->get_var('is_excel');
		if ($is_excel == 1) 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=report_dead_patient.'.xls);
			$tpl=$base->_get_tpl('report_dead_patient_excel.html');
			
			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
			
			$tpl->assign('STYLE.CSS'	, $css);
		}
		else
		{
			$tpl = $base->_get_tpl('report_dead_patient.html');
		}
		$this->info_rs($base, $tpl);
		$tpl->defineDynamicBlock('row');


		$dp = new dateparse;
		//$dt = $this->fill_date_options($base,$tpl);	

		$sqldp = "SELECT a.ruang, a.room_id
				FROM (
					( SELECT TRIM(room_prefix) AS ruang, TRIM(room_prefix) AS room_id 
						FROM hotel_room WHERE is_aktif IS TRUE 
						GROUP BY TRIM(room_prefix) 
						ORDER BY TRIM(room_prefix)
					)
					UNION ALL
					(SELECT 'UGD' AS ruang, 'UGD' AS room_id)
					UNION ALL
					(SELECT 'OK' AS ruang, 'OK' AS room_id)
					UNION ALL
					(SELECT 'VK' AS ruang, 'VK' AS room_id)
				) AS a
				ORDER BY a.room_id";
     	$rsdp = $base->dbQuery($sqldp);

     	$sqlc = "SELECT class_name, hcid FROM hotel_class WHERE is_aktif = 't' ORDER BY hcid";
     	$rsc = $base->dbQuery($sqlc);

		$start	= $this->get_var('tgl1',date('d-m-Y'));		
    	$end	= $this->get_var('tgl2',date('d-m-Y'));	

	$sql_jenis = "SELECT 'BAYI' as text,1 as id UNION ALL
		      SELECT 'BALITA' as text,2 as id UNION ALL
		      SELECT 'REMAJA' as text,3 as id UNION ALL
		      SELECT 'DEWASA' as text,4 as id ORDER BY id";
	$sj = $base->dbquery($sql_jenis);  	

        $tpl->assign(array(
            'tgl1' => $start,
            'tgl2' => $end,
            'CB_DEAD_PLACE'  => $rsdp->getMenu2('dead_place', $dead_place, true, false, 0, 'classs="textbox" id="dead_place"'),
	    	'CB_PATIENT'=> $sj->getMenu2('jenis_pasien',$this->get_var('jenis_pasien'),true,false,0," class='textboxt'"),
	    	'CB_CLASS'=> $rsc->getMenu2('hcid',$hcid,true,false,0," class='textboxt'"),
        ));

		$jamin = $this->get_var('jamin');

        		
		$save_to_excel = '<input type="button" value = "Excel" onClick="window.location.replace(\'print_no_style.php?mod=report_dead_patient&is_excel=1&tgl1='.$start.'&tgl2='.$end.'&is_inp='.$is_inp.'&treat='.$treat.'&baris='.$this->get_var('baris').'&'.MYSID.'\');"  class="buttons">';

	     $sql_jamin = "SELECT 'UMUM' as desc , 0 as id UNION ALL
							 SELECT 'PENJAMIN' as desc , 1 as id UNION ALL
							 SELECT 'BPJS' as desc , 2 as id UNION ALL
							 SELECT 'LAINNYA' as desc , 3 as id";
		$rs_jamin = $base->dbquery($sql_jamin);
		$cbpenjamin = $rs_jamin->getMenu2('jamin',$jamin,true,0,true,'class="textbox" id="jamin" ');
		
		$tpl->assign(array(
            'JUDUL'		    	=>	$base->getLang('Laporan Pasien Meninggal'),
            'CB_TIPE' 			=> $cbpenjamin,
			'PERIODA'			=>	$base->getLang('Periode'),
			'TIPE PASIEN'		=>	$base->getLang('Jenis Penjamin'),
			'NO REG'			=>	$base->getLang('No Reg'),
			'DOCTOR'			=>	$base->getLang('Dokter'),
			'Tampil'			=>	$base->getLang('Tampil'),
			'MRN'				=>	$base->getLang('No.RM'),
			'NAME'				=>	$base->getLang('Nama'),
			'TREATMENT' 		=> 	$base->getLang('TINDAKAN'),
			'TREATMENT DATE' 	=> 	$base->getLang('Tanggal Tindakan'),
			'REGISTRATION NO.'	=> 	$base->getLang('no.registrasi'),
			'UNIT / DEPARTMENT' => $base->getLang('Unit / Departemen'),
			'TIME'				=>	$base->getLang('Jam Masuk'),
			'Tutup'				=>	$base->getLang('Tutup'),
			'REG DATE'			=>	$base->getLang('Tgl Reg'),
			'PASIEN MENINGGAL'	=>	$base->getLang('Pasien Meninggal'),
			'SAVE_TO_EXCEL'		=>	$save_to_excel,
			'JAM'				=>	$base->getLang('jam '),
    		'DEAD_TIME' 		=> $base->getLang('Tgl. Meninggal'),
    		'DISCHARGE_DATE'  	=> $base->getLang('Tgl. Keluar'),
			'SID'				=>	MYSID,
			'DIAGNOSA_DEAD' 	=> $base->getLang('Diagnosa Meninggal'),//icep 190613
			'UMUR'				=> $base->getLang('Umur'),//icep 190613
			'SEX'				=> $base->getLang('Jenis Kelamin'),//icep 190613
			'JS_DEAD'			=> $base->getLang('Jenis Kematian'),//icep 040314
    		'DOA'				=> $base->getLang('DOA'),//icep 040314
        	'DNR'				=> $base->getLang('DNR'),//icep 040314
			'ICD'				=> $base->getLang('ICD'),

		));
		
		/*$sql = "SELECT a.reg_date, a.no_reg, format_rm(a.pid) as mrn, a.dead_time
					   , get_doctor_name(a.doctor_id) as doctor
					   , (CASE WHEN a.pid=0 THEN a.nama_bebas ELSE b.name_real END) as name_real
				FROM regpatient a, person b
				WHERE a.pid=b.pid AND a.dead_time IS NOT NULL 
					AND reg_date between date('$start') and date('$end')
				ORDER BY reg_date";*/

			if($jamin == '0'){
      			$addsql = "AND a.ifirm_id is null";
      		}
      		else if($jamin == '1'){
      			$addsql = "AND a.ifirm_id is not null";
      		}
      		else{
      			$addsql = "";
      		}

      		if($dead_place != '')
      		{
      			$addsql .= " AND a.dead_place = '".$dead_place."'";
      		}

      		if ($hcid)
      			$addsql .= " AND  (CASE WHEN a.is_inpatient = 't' THEN
			      					(SELECT hcid FROM hotel_class WHERE hcid = (SELECT hcid FROM vhotel_allbed WHERE hbid = a.current_bed_nr))
			      				ELSE
			      					0
			      				END) = ".$hcid;

		if($this->get_var('jenis_pasien') != '')
		{
		   if($this->get_var('jenis_pasien') == 1)
		   {

			$addsql .=" and date_part('year', age(a.discharge_date, b.date_birth))::integer<=3";
		   } 
		   elseif($this->get_var('jenis_pasien')==2)
		   {
			 $addsql .=" and date_part('year', age(a.discharge_date, b.date_birth))::integer>3 AND date_part('year', age(a.discharge_date, b.date_birth))::integer<=5";

		   }
		   elseif($this->get_var('jenis_pasien')==3)
		   {
			$addsql .=" and date_part('year', age(a.discharge_date, b.date_birth))::integer>5 AND date_part('year', age(a.discharge_date, b.date_birth))::integer<=17 ";

		   }
		  else
		  {
			  $addsql .=" and date_part('year', age(a.discharge_date, b.date_birth))::integer>17 ";

		   }
		}

    /*$sql = "SELECT a.reg_date, a.no_reg, format_rm(a.pid) as mrn, a.dead_time, a.discharge_date,a.ifirm_id
            	, get_doctor_name(a.doctor_id) as doctor
            	, (CASE WHEN a.pid=0 THEN a.nama_bebas ELSE b.name_real END) as name_real
                , CASE WHEN dead_time - reg_date < interval '48 hours' THEN 1 ELSE 0 END AS kurang48
                , CASE WHEN dead_time - reg_date > interval '48 hours' THEN 1 ELSE 0 END AS lebih48
                --- add icep
                ,a.keterangan
                , (CASE WHEN a.pid = 0 THEN a.sex_bebas ELSE b.sex END) as sex
                , AGE(cast(cast(a.dead_time as text) as timestamp),cast(cast(b.date_birth as text) as timestamp)) as usia
		,b.title
		,a.js_kematian,a.dead_place,d.kode,d.nama
            FROM regpatient a, person b, patient_icd c, icd10 d
            WHERE a.pid=b.pid $addsql AND a.regpid = c.regpid AND c.icdid = d.icdid AND dead_time is not null
            	---AND c.is_utama = 't' 
            	AND dead_time between date('".$start."') and date('".$end."')+1 
            ORDER BY reg_date ";*/

// benerin kode nya aja 
    $sql = "SELECT a.reg_date, a.no_reg, format_rm(a.pid) as mrn, a.dead_time, a.discharge_date,a.ifirm_id
            	, get_doctor_name(a.doctor_id) as doctor
            	, (CASE WHEN a.pid=0 THEN a.nama_bebas ELSE b.name_real END) as name_real
                , CASE WHEN dead_time - reg_date < interval '48 hours' THEN 1 ELSE 0 END AS kurang48
                , CASE WHEN dead_time - reg_date > interval '48 hours' THEN 1 ELSE 0 END AS lebih48
                --- add icep
                ,a.keterangan
                , (CASE WHEN a.pid = 0 THEN a.sex_bebas ELSE b.sex END) as sex
                , AGE(cast(cast(a.dead_time as text) as timestamp),cast(cast(b.date_birth as text) as timestamp)) as usia
		,b.title
		,a.js_kematian,a.dead_place,a.regpid--,d.kode,d.nama
            FROM regpatient a
	            left join person b on a.pid=b.pid
	            --left join patient_icd c on a.regpid = c.regpid 
	            --left join icd10 d on c.icdid = d.icdid  
             WHERE a.dead_time is not null AND a.reg_status = 'dead'
		AND a.is_discharged = 't' $addsql
            	---AND c.is_utama = 't' 
            	AND a.dead_time between date('".$start."') and date('".$end."')+1 
            ORDER BY reg_date ";

            //$penjamin = $base->dbGetOne("SELECT ifirm_name from insurance_firm where ifirm_id='".$rs->fields['ifirm_id']."'");

    if($is_excel == 1) {
      $rs = $base->dbQuery($sql);
    } else {
      // echo "<pre>".$sql."</pre>";
      /* TERA NAVBAR */
      foreach($this->P as $k => $v){
              $add_link .= "&".$k."=".$v;
      }
      $link .= $add_link;
      //$link_excel .= $add_link;
      global $QUERY_STRING;
      $QUERY_STRING = $link;

      $p = new TeraNavbar($base,'baris');
        //$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
      $maxnum = 40;
      $rs = $p->Execute($sql,$maxnum,$maxnum);
      $l = "";
      $links = $p->getlinks("all", "on");
      for ($y = 0; $y < count($links); $y++)
      {
        $l .= $links[$y] . "&nbsp;&nbsp;";
      }
    }
    $tpl->assign('PREVNEXT',$l);

    $i=@intval($this->get_var('baris') * $maxnum);

		if($rs->EOF) 
		{
			$tpl->assign('PREVNEXT',"");
			$tpl->assign('row','<tr><td colspan=12>'.$base->getLang('Data Tidak Ada').'</td></tr>');
		}
		/* END TERA NAVBAR */
		
		while(!$rs->EOF) 
		{			
			//($rs->fields['dead_time']==24)?$cek24='<img src=images/ceklist.gif />':$cek72='<img src=images/ceklist.gif />';
			if ($is_excel == 1)
      {
        $cek_kr48 = ($rs->fields['kurang48'] == 1) ?  'v' : '';
        $cek_lb48 = ($rs->fields['lebih48'] == 1) ?  'v' : '';
      }
      else
      {
        $cek_kr48 = ($rs->fields['kurang48'] == 1) ?  '<img src=images/ceklist.gif />' : '';
        $cek_lb48 = ($rs->fields['lebih48'] == 1) ?  '<img src=images/ceklist.gif />' : '';
      }
      
      //icep, usia pasien meninggal itu dihitung dari tgl lahir sampai tgl meninggal bukan tgl sekarang
	  $umur = str_replace('mon','bln',str_replace('mons','bln',str_replace('day','hr',str_replace('days','hr',str_replace('year','thn',str_replace('years','thn',str_replace('17:00','',$rs->fields['usia'])))))));
	  //add icep
	  if($rs->fields['sex']!='')
	  	$sex = (strtolower($rs->fields['sex']) == 'm')? $base->getLang('Laki-laki') : $base->getLang('Perempuan');
	  else
	  	$sex = '';

		//add icep 040314
      		if(strtoupper(trim($rs->fields['js_kematian']))=='DOA') {   
        		$vdoa = ($is_excel == 1)? 'v' : '<img src=images/ceklist.gif />';
      		}else{$vdoa='';}
      		//add icep 040314
      		if(strtoupper(trim($rs->fields['js_kematian']))=='DNR') {   
        		$vdnr = ($is_excel == 1)? 'v' : '<img src=images/ceklist.gif />';
      		}else{$vdnr='';}


//      		echo "<pre>$addsql</pre>";

      		 
      		 //$penjamin = $base->dbGetOne("SELECT ifirm_name from insurance_firm where ifirm_id='".$rs->fields['ifirm_id']."'");


      		if($rs->fields['dead_place'] != '')
      		{
      			if($rs->fields['dead_place'] == '-1')
      			{
      				$tempat_meninggal = 'UGD';
      			}
      			elseif($rs->fields['dead_place'] == '-2')
      			{
      				$tempat_meninggal = 'OK';
      			}
      			elseif($rs->fields['dead_place'] == '-3')
      			{
      				$tempat_meninggal = 'VK';
      			}
      			else
      			{
      				#$tempat_meninggal = $base->dbGetOne("SELECT class_name from hotel_class where hcid = '".$rs->fields['dead_place']."'");
      				$tempat_meninggal = $rs->fields['dead_place'];
      			}
      		} else
      			$tempat_meninggal = '-';

      		$sqlicd = "SELECT b.kode, b.nama
            			FROM patient_icd a
	            		JOIN icd10 b ON b.icdid = a.icdid
	            		WHERE a.is_dead = 't' AND a.regpid = ".$rs->fields['regpid']."
	            		ORDER BY a.create_time";
	        $rsic = $base->dbQuery($sqlicd);

	        $kode_icd = $name_icd = $mulai = $br = '';
	        while (!$rsic->EOF) {
	        	if ($mulai) $br = '<br />';

	        	$kode_icd .= $br.'- '.$rsic->fields['kode'];
	        	$name_icd .= $br.'- '.$rsic->fields['nama'];
	        	$mulai = true;

	        	$rsic->MoveNext();
	        }

     		 $tpl->assignDynamic('row', array(
				'NO'			=>	++$i,
				'REG DATE'		=>	$dp->dbtstamp2stringlong($rs->fields['reg_date']),
				'MRN'			=>	$rs->fields['mrn'],
				'NAME'			=>	$rs->fields['name_real'],
				'VTIPE'			=>  ($rs->fields['ifirm_id']!='') ? $base->dbGetOne("SELECT ifirm_name from insurance_firm where ifirm_id='".$rs->fields['ifirm_id']."'") : 'UMUM',
				'NO REG'  		=>	$rs->fields['no_reg'],
				'ORDER'			=>	$rs->fields['orders'],
				'DOCTOR'		=>  $rs->fields['doctor'],
				'STATUS' 		=> 	($rs->fields['is_valid']=='t')? $base->getLang('Telah Dikonfirmasi'): $base->getLang('Belum Dikonfirmasi'),	
				'TREATMENT'		=>	$treat,
				'VK_48'			=>	$cek_kr48,
				'VL_48'			=>	$cek_lb48,
        		'VDEAD_TIME'  	=> $dp->dbtstamp2stringlong($rs->fields['dead_time']),
        		'VDISCHARGE_DATE' => $dp->dbtstamp2stringlong($rs->fields['discharge_date']),
        		// 'VDIAGNOSA_DEAD'=> $rs->fields['keterangan'],//icep 190613
        		#'VDIAGNOSA_DEAD'=> $rs->fields['nama'],//mad
        		'VSEX'			=> $sex,//icep
        		'VUMUR'			=> $umur ,//icep
				'VTITLE'		=> $rs->fields['title'],
				'VDOA'          => $vdoa,//icep 040314
	    		'VDNR'          => $vdnr,//icep 040314
	    		'VPLACE'		=> ($rs->fields['dead_place'] != '') ? $tempat_meninggal : ' - ',
	    		#'VICD'			=> $rs->fields['kode'],
	    		'VICD'			=> $kode_icd,
        		'VDIAGNOSA_DEAD'=> $name_icd,//mad
				));
			
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}
		
		$this->tpl=$tpl;
	}/*}}}*/

  function sub_mortality($base)/*{{{*/
  {

    $dp  = new dateparse;
    $tpl = $base->_get_tpl('top_filter_mortality.html');
    $m   = $this->get_var('m');

    if ($m) $y  = $this->get_var('y');
    if (!$m) $m = date("m");
    if (!$y) $y = date("Y");
    $type     = $this->get_var('type');

    $result = $this->sub_mortality_detail($base);
    $result2 = $this->sub_mortality_detail_2($base);

    $tpl->Assign(array(
      'sid' => MYSID,
      'cbm' => $dp->get_combo_option_month_long($m),
      'cby' => $dp->get_combo_option_year($y,date('Y')-3,date('Y')),
      'RESULT' => $result,
      'RESULT2' => $result2,
      'type' => $type,
      'chk_daily' => ($type=='Daily')?'selected="selected"':'',
      'chk_monthly' => ($type=='Monthly')?'selected="selected"':'',
    ));

    $this->tpl = $tpl;
  }

  function sub_mortality_detail($base)
  {
    $tpl = $base->_get_tpl('top_konten_mortality.html');

    $type = $this->get_var('type','Daily');
    $tpl->defineDynamicBlock(array('head_d','head_w','foot_d','foot_w'));

    $tpl1 =& $tpl->defineDynamicBlock('row');
    $tpl2 =& $tpl1->defineDynamicBlock('row_d');
    $tplw =& $tpl1->defineDynamicBlock('row_w');
    $dp = new dateparse;

    $m = str_pad($this->get_var('m',date("m")), 2, "0", STR_PAD_LEFT);
    $y = $this->get_var('y',date("Y"));

    $last_day_in_month  = date('t', strtotime($y.'-'.$m.'-1'));

    if( $type == 'Daily' )
    {
      $number_of_days = date('d', mktime(0,0,0,$m+1,0,$y));
      $display_daily  = '';

      $q_data = "SELECT *
                 FROM (
                  SELECT keadaan_keluar as id,
                    SUM(CASE WHEN keadaan_keluar = '4' THEN 1 ELSE 0 END) as lebih_48,
                    SUM(CASE WHEN keadaan_keluar = '5' THEN 1 ELSE 0 END) as kurang_48, 
                    to_char(dead_time, 'DD') as waktu
                  FROM regpatient
                  WHERE keadaan_keluar IN ('4', '5') AND is_discharged IS TRUE AND DATE(dead_time) BETWEEN DATE('$y-$m-1') AND DATE('$y-$m-$last_day_in_month')
                  GROUP BY regpatient.keadaan_keluar, regpatient.dead_time
                 ) as data
                 GROUP BY data.id, data.lebih_48,data.kurang_48, data.waktu";
      $rs = $base->dbquery($q_data);

      $r = array(); $ritem = array();

      while( !$rs->EOF ) 
      {
        $r[$rs->fields['id']][$rs->fields['waktu']] = $rs->fields['id'] == '4' ? $rs->fields['lebih_48'] : $rs->fields['kurang_48'];
        $rs->moveNext();
      }

      $rs2 = $base->dbquery("SELECT '5' AS id, '< 48 Hours' AS name
                             UNION ALL
                             SELECT '4' AS id, '>= 48 Hours' AS name");
      while( !$rs2->EOF )
      {
        $ritem[] = $rs2->fields;
        $rs2->moveNext();
      }
    }
    else
    {
      $number_of_days = 12;
      $display_daily = 'none';

      $q_data = "SELECT *
                 FROM (
                  SELECT keadaan_keluar as id,
                    SUM(CASE WHEN keadaan_keluar = '4' THEN 1 ELSE 0 END) as lebih_48,
                    SUM(CASE WHEN keadaan_keluar = '5' THEN 1 ELSE 0 END) as kurang_48, 
                    to_char(dead_time, 'MM') as waktu
                  FROM regpatient
                  WHERE keadaan_keluar IN ('4', '5') AND is_discharged IS TRUE AND TO_CHAR(dead_time, 'YYYY') = '$y'
                  GROUP BY regpatient.keadaan_keluar, regpatient.dead_time
                 ) as data
                 GROUP BY data.id, data.lebih_48,data.kurang_48, data.waktu";
      $rs = $base->dbquery($q_data);

      $r = array(); $ritem = array();

      while(!$rs->EOF) 
      {
        $r[$rs->fields['id']][$rs->fields['waktu']] = $rs->fields['id'] == '4' ? $rs->fields['lebih_48'] : $rs->fields['kurang_48'];
        $rs->moveNext();
      }

      $rs2 = $base->dbquery("SELECT '5' AS id, '< 48 Hours' AS name
                             UNION ALL
                             SELECT '4' AS id, '>= 48 Hours' AS name");

      while(!$rs2->EOF) 
      {
        $ritem[] = $rs2->fields;
        $rs2->moveNext();
      }
    }

    if(is_array($ritem) && count($ritem) > 0) 
    {
      $no = 1; $total = 0; $dtotal = array();

      foreach($ritem as $k => $v)
      {       
        $subtotal = 0; $wnumber = 1; $wcount = 0; $rw = array();
        for($day=1; $day <= $number_of_days; $day++)
        {
          $vday = str_pad($day, 2, "0", STR_PAD_LEFT);

          $tpl1->assignDynamic('row_d', array(
            'vd' => $r[$v['id']][$vday] ? $r[$v['id']][$vday] : 0
          ));

          $dtotal[$vday] += $r[$v['id']][$vday] ? $r[$v['id']][$vday] : 0;
          $subtotal += $r[$v['id']][$vday] ? $r[$v['id']][$vday] : 0;
          $total += $r[$v['id']][$vday] ? $r[$v['id']][$vday] : 0;
          $tpl1->parseConcatDynamic('row_d');

          # s: generate array weekly
          $rw['wcount'][$wcount] += $r[$v['id']][$vday] ? $r[$v['id']][$vday] : 0;
          if($wnumber == 1) $rw['weekly'][$wcount] .= $day . '~';

          if($wnumber <= 7) {
            $wnumber++;
          }

          if($wnumber > 7) {
            $rw['weekly'][$wcount] .= $day;
            $wcount++;
            $wnumber=1;
          }
          # e: generate array weekly
        }

        $rw['weekly'][$wcount] .= $day - 1;

        # s: result weekly
        $wtotal = array();
        foreach($rw['weekly'] as $wk => $wv) 
        {
          $tpl1->assignDynamic('row_w', array(
            'vw' => $rw['wcount'][$wk]
          ));
          $wtotal[$wk] += $rw['wcount'][$wk];
          $tpl1->parseConcatDynamic('row_w');
        }
        # e: result weekly

        $tpl->assignDynamic('row', array(
          'vno' => $no++,
          'vpelayanan' => $v['name'],         
          'vd_subtotal' => $type=='Daily' ? $subtotal : $ytd[$v['id']]
        ));

        $tpl->parseConcatDynamic('row');
        $tpl2->emptyParsedPage();
        $tplw->emptyParsedPage();
      }
    }
    else # jika tidak ada data
    {
      $tpl1->assignDynamic('row_d', array(
        'vd' => ''
      ));

      $tpl1->assignDynamic('row_w', array(
        'vw' => ''
      ));

      $tpl->assignDynamic('row', array(
        'vno' => '',
        'vpelayanan' => '',
        'vd_subtotal' => ''
      ));

      $tpl->parseConcatDynamic('row');
    }

    for($day=1; $day <= $number_of_days; $day++)
    {
      $vday = str_pad($day, 2, "0", STR_PAD_LEFT);
      $tpl->assignDynamic('head_d', array(
        'd' => $vday
      ));

      $tpl->parseConcatDynamic('head_d');
      
      $tpl->assignDynamic('foot_d', array(
        'fd' => $dtotal[$vday]
      ));

      $tpl->parseConcatDynamic('foot_d');
    }

    # s: header weekly
    if(is_array($rw) && count($rw) > 0)
    {
      foreach($rw['weekly'] as $wk => $wv) 
      {
        $tpl->assignDynamic('head_w', array(
          'w' => $wv
        ));

        $tpl->parseConcatDynamic('head_w');

        $tpl->assignDynamic('foot_w', array(
          'fw' => $wtotal[$wk]
        ));

        $tpl->parseConcatDynamic('foot_w');
      }
    }
    else
    {
      $tpl->assignDynamic('head_w', array(
        'w' => '-'
      ));

      $tpl->assignDynamic('foot_w', array(
        'fw' => '-'
      ));
    }
    # e: header weekly
    
    $tpl->assign(array(
      'colspan'         => $number_of_days,
      'colspan_weekly'  => count($rw['weekly']),
      'display_daily'   => $display_daily,
      'fd_total'        => $total,
      'Total'           => $type=='Daily' ? $base->getLang('Total') : $base->getLang('YTD') . ' ' . $y,
      'Daily Report'    => $type=='Daily' ? $base->getLang('Daily Report') : $base->getLang('Monthly Report'),
      'vperiode'        => $type=='Daily' ? ($dp->monthnamelong[ltrim($m,'0')] . ' ' . $y) : $y,
    ));   

    return $tpl->parsedPage();
  }

  function sub_mortality_detail_2($base)
  {
    $tpl = $base->_get_tpl('top_konten_mortality_2.html');

    $type = $this->get_var('type','Daily');
    $tpl->defineDynamicBlock(array('head_d','head_w','foot_d','foot_w'));

    $tpl1 =& $tpl->defineDynamicBlock('row');
    $tpl2 =& $tpl1->defineDynamicBlock('row_d');
    $tplw =& $tpl1->defineDynamicBlock('row_w');
    $dp = new dateparse;

    $m = str_pad($this->get_var('m',date("m")), 2, "0", STR_PAD_LEFT);
    $y = $this->get_var('y',date("Y"));

    $last_day_in_month  = date('t', strtotime($y.'-'.$m.'-1'));

    if( $type == 'Daily' )
    {
      $number_of_days = date('d', mktime(0,0,0,$m+1,0,$y));
      $display_daily  = '';

      $q_data = "SELECT *
                 FROM (
                  SELECT no_of_patient_died as id,
                    SUM(CASE WHEN no_of_patient_died = '1' THEN 1 ELSE 0 END) as operative,
                    SUM(CASE WHEN no_of_patient_died = '2' THEN 1 ELSE 0 END) as maternal, 
                    to_char(dead_time, 'DD') as waktu
                  FROM regpatient
                  WHERE no_of_patient_died IN ('1', '2') AND is_discharged IS TRUE AND DATE(dead_time) BETWEEN DATE('$y-$m-1') AND DATE('$y-$m-$last_day_in_month')
                  GROUP BY regpatient.no_of_patient_died, regpatient.dead_time
                 ) as data
                 GROUP BY data.id, data.operative,data.maternal, data.waktu";
      $rs = $base->dbquery($q_data);

      $r = array(); $ritem = array();

      while( !$rs->EOF ) 
      {
        $r[$rs->fields['id']][$rs->fields['waktu']] = $rs->fields['id'] == '1' ? $rs->fields['operative'] : $rs->fields['maternal'];
        $rs->moveNext();
      }

      $rs2 = $base->dbquery("SELECT '1' AS id, 'The No. of Post Operative Patients Died' AS name
                             UNION ALL
                             SELECT '2' AS id, 'The No. of Maternal Patients Died' AS name");
      while( !$rs2->EOF )
      {
        $ritem[] = $rs2->fields;
        $rs2->moveNext();
      }

    }
    else
    {
      $number_of_days = 12;
      $display_daily = 'none';

      $q_data = "SELECT *
                 FROM (
                  SELECT no_of_patient_died as id,
                    SUM(CASE WHEN no_of_patient_died = '1' THEN 1 ELSE 0 END) as operative,
                    SUM(CASE WHEN no_of_patient_died = '2' THEN 1 ELSE 0 END) as maternal, 
                    to_char(dead_time, 'MM') as waktu
                  FROM regpatient
                  WHERE no_of_patient_died IN ('1', '2') AND is_discharged IS TRUE AND TO_CHAR(dead_time, 'YYYY') = '$y'
                  GROUP BY regpatient.no_of_patient_died, regpatient.dead_time
                 ) as data
                 GROUP BY data.id, data.operative,data.maternal, data.waktu";
      $rs = $base->dbquery($q_data);

      $r = array(); $ritem = array();

      while( !$rs->EOF ) 
      {
        $r[$rs->fields['id']][$rs->fields['waktu']] = $rs->fields['id'] == '1' ? $rs->fields['operative'] : $rs->fields['maternal'];
        $rs->moveNext();
      }

      $rs2 = $base->dbquery("SELECT '1' AS id, 'The No. of Post Operative Patients Died' AS name
                             UNION ALL
                             SELECT '1' AS id, 'The No. of Maternal Patients Died' AS name");
      while( !$rs2->EOF )
      {
        $ritem[] = $rs2->fields;
        $rs2->moveNext();
      }
    }

    if(is_array($ritem) && count($ritem) > 0) 
    {
      $no = 1; $total = 0; $dtotal = array();

      foreach($ritem as $k => $v)
      {       
        $subtotal = 0; $wnumber = 1; $wcount = 0; $rw = array();
        for($day=1; $day <= $number_of_days; $day++)
        {
          $vday = str_pad($day, 2, "0", STR_PAD_LEFT);

          $tpl1->assignDynamic('row_d', array(
            'vd' => $r[$v['id']][$vday] ? $r[$v['id']][$vday] : 0
          ));

          $dtotal[$vday] += $r[$v['id']][$vday] ? $r[$v['id']][$vday] : 0;
          $subtotal += $r[$v['id']][$vday] ? $r[$v['id']][$vday] : 0;
          $total += $r[$v['id']][$vday] ? $r[$v['id']][$vday] : 0;
          $tpl1->parseConcatDynamic('row_d');

          # s: generate array weekly
          $rw['wcount'][$wcount] += $r[$v['id']][$vday] ? $r[$v['id']][$vday] : 0;
          if($wnumber == 1) $rw['weekly'][$wcount] .= $day . '~';

          if($wnumber <= 7) {
            $wnumber++;
          }

          if($wnumber > 7) {
            $rw['weekly'][$wcount] .= $day;
            $wcount++;
            $wnumber=1;
          }
          # e: generate array weekly
        }

        $rw['weekly'][$wcount] .= $day - 1;

        # s: result weekly
        $wtotal = array();
        foreach($rw['weekly'] as $wk => $wv) 
        {
          $tpl1->assignDynamic('row_w', array(
            'vw' => $rw['wcount'][$wk]
          ));
          $wtotal[$wk] += $rw['wcount'][$wk];
          $tpl1->parseConcatDynamic('row_w');
        }
        # e: result weekly

        $tpl->assignDynamic('row', array(
          'vno' => $no++,
          'vpelayanan' => $v['name'],         
          'vd_subtotal' => $type=='Daily' ? $subtotal : $ytd[$v['id']]
        ));

        $tpl->parseConcatDynamic('row');
        $tpl2->emptyParsedPage();
        $tplw->emptyParsedPage();
      }
    }
    else # jika tidak ada data
    {
      $tpl1->assignDynamic('row_d', array(
        'vd' => ''
      ));

      $tpl1->assignDynamic('row_w', array(
        'vw' => ''
      ));

      $tpl->assignDynamic('row', array(
        'vno' => '',
        'vpelayanan' => '',
        'vd_subtotal' => ''
      ));

      $tpl->parseConcatDynamic('row');
    }

    for($day=1; $day <= $number_of_days; $day++)
    {
      $vday = str_pad($day, 2, "0", STR_PAD_LEFT);
      $tpl->assignDynamic('head_d', array(
        'd' => $vday
      ));

      $tpl->parseConcatDynamic('head_d');
      
      $tpl->assignDynamic('foot_d', array(
        'fd' => $dtotal[$vday]
      ));

      $tpl->parseConcatDynamic('foot_d');
    }

    # s: header weekly
    if(is_array($rw) && count($rw) > 0)
    {
      foreach($rw['weekly'] as $wk => $wv) 
      {
        $tpl->assignDynamic('head_w', array(
          'w' => $wv
        ));

        $tpl->parseConcatDynamic('head_w');

        $tpl->assignDynamic('foot_w', array(
          'fw' => $wtotal[$wk]
        ));

        $tpl->parseConcatDynamic('foot_w');
      }
    }
    else
    {
      $tpl->assignDynamic('head_w', array(
        'w' => '-'
      ));

      $tpl->assignDynamic('foot_w', array(
        'fw' => '-'
      ));
    }
    # e: header weekly
    
    $tpl->assign(array(
      'colspan'         => $number_of_days,
      'colspan_weekly'  => count($rw['weekly']),
      'display_daily'   => $display_daily,
      'fd_total'        => $total,
      'Total'           => $type=='Daily' ? $base->getLang('Total') : $base->getLang('YTD') . ' ' . $y,
      'Daily Report'    => $type=='Daily' ? $base->getLang('Daily Report') : $base->getLang('Monthly Report'),
      'vperiode'        => $type=='Daily' ? ($dp->monthnamelong[ltrim($m,'0')] . ' ' . $y) : $y,
    ));   

    return $tpl->parsedPage();
  }
  	
}
?>
