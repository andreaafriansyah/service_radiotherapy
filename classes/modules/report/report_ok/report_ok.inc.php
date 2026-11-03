<?php
/** 
  * @author Antio <antio_7@yahoo.com>
  * January 2008
*/
loadClass('dateparse');
class report_ok extends report
{
	var $tpl = "";
	var $modname = "Report Patient OK";
	var $errormsg="";
	
	function report_ok(&$base,$submenu="")/*{{{*/
	{
    		if (!defined("BASE_LOADED")) die("report_ok: base class not loaded");

    		//run parent's constructor
    		$this->modules();

    		if (method_exists($this,"sub_$submenu")){
      			$func = "sub_$submenu";
      			$this->$func($base);
    		}
    		else htmldie("report: no submenu '$submenu' function");
    		return $this;
	}/*}}}*/
  
  	function sub_controller($base)/*{{{*/
  	{
    		$submenu = $this->get_var('cmd');
    		if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu))){
	      		$func = "sub_$submenu";
	      		$this->$func($base);
    		}
    		else return $this->sub_report_ok($base);
	}/*}}}*/
	
	function sub_report_ok($base)/*{{{*/
  	{
    //if($_SESSION['userdata']->pid==1) $base->db->debug = true;
    $is_inp = $this->get_var('is_inp', 't');
		$is_excel = $this->get_var('is_excel');

    if ($is_excel == 1) 
    {
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename=report_ok.xls');
      $tpl=$base->_get_tpl('report_ok_excel.html');
      
    /*  $filename   = $base->kcfg['basedir']."/images/style.css";
      $fd     = fopen ($filename, "r");
      $css    = fread ($fd, filesize ($filename));
      fclose ($fd);
      
      $tpl->assign('STYLE.CSS'  , $css);*/
    }
    else
    {
      $tpl=$base->_get_tpl('report_ok.html');
    }
    
    $this->info_rs($base, $tpl);
    $tpl->defineDynamicBlock('row');
    $dp = new dateparse;
    $jenis_ok = $this->get_var('jenis_ok');
    $ifirm_id = $this->get_var('ifirm_id');
    $doc_op = $this->get_var('doc_op');
    $doc_anas = $this->get_var('doc_anas');
    //$dt = $this->fill_date_options($base,$tpl);   
    $start    = $this->get_var('tgl1',date('d-m-Y'));   
    $end      = $this->get_var('tgl2',date('d-m-Y')); 
    
    $utid = $this->get_var('utid');
    $oaid = $this->get_var('oaid');
    $otid = $this->get_var('otid');
    
    $sql    = "SELECT utname,utid FROM use_type";
    $rs     = $base->dbquery($sql);
    $cbtipe = $rs->getMenu2('utid',$utid,true,0,true,'class="textbox" id="utid" ');

    $sql    = "SELECT oa_name,oaid FROM or_anastesi";
    $rs     = $base->dbquery($sql);
    $cboaid = $rs->getMenu2('oaid',$oaid,true,0,true,'class="textbox" id="oaid" ');
     
    $sql    = "SELECT ortype_name,otid FROM or_type";
    $rs     = $base->dbquery($sql);
    $cbotid = $rs->getMenu2('otid',$otid,true,0,true,'class="textbox" id="otid" ');

    $sql        = "SELECT 'UMUM' AS ifirm_name , 1 AS ifirm_id UNION ALL 
                   SELECT ifirm_name, ifirm_id FROM insurance_firm 
                   WHERE is_del = 'f' AND status_aktif = 't' ORDER BY ifirm_name";

    $rs         = $base->dbquery($sql);
    $cbpenjamin = $rs->getMenu2('ifirm_id',$ifirm_id,true,0,true,'class="textbox" id="ifirm_id" ');
    
    $tpl->assign(array(
            'tgl1' => $start,
            'tgl2' => $end,
            )); 
    
    $addsql ="";

    #if($utid!=0){$addsql .="AND a.use_type = $utid ";}
    if($utid!=0){$addsql .="AND COALESCE(c.use_type, a.use_type) = $utid ";}
    if($oaid!=''){$addsql .= "AND c.oaid = $oaid ";}
    if($otid!=''){$addsql .= "AND c.or_type = $otid ";}
    if($ifirm_id == 1){$addsql .= "AND h.ifirm_id IS NULL ";}
    if($ifirm_id!='' AND $ifirm_id > 1){$addsql .= "AND h.ifirm_id = $ifirm_id ";}


    
    if($jenis_ok==1){
      $tpl->assign(array(
            'selected0' => $base->getLang(''),
            'selected1' => $base->getLang('selected = "selected"'),
            'selected2' => $base->getLang(''),
        ));
      $addsql .= "and a.type_ok = 1";
    }else if($jenis_ok==2){
      $tpl->assign(array(
            'selected0' => $base->getLang(''), 
            'selected1' => $base->getLang(''), 
            'selected2' => $base->getLang('selected = "selected"'), 
        ));
      $addsql .= "and a.type_ok = 2";
    }else {
      $tpl->assign(array(
            'selected0' => $base->getLang('selected = "selected"'), 
            'selected1' => $base->getLang(''),
            'selected2' => $base->getLang(''), 
        ));
      $addsql .= "";
    }
              
	/*	$sqlxx = "select distinct b.pid as mrn,
					   get_name(b.pid) as name,
					   b.reg_date as regdate,
					   b.discharge_date as dischargedate,
					   a.tgl_operasi as tgloperasi,
					   a.tgl_selesai as tglselesai,
					   get_doctor_name(a.doctor_id) as doktor,
					   a.log_operasi as logoperasi,
					   a.is_odc as odc,
					   e.nama as type_operasi,
					   (CASE WHEN a.or_type='1' THEN 'Khusus'
					   		WHEN  a.or_type='2' THEN 'Besar'
							WHEN  a.or_type='3' THEN 'Sedang'
							WHEN  a.or_type='4' THEN 'Kecil'
							ELSE NULL END
				  		) AS jenis_ok, a.ooid
				from or_order a
				  	left join or_order_tdk c on a.ooid = c.ooid
					  left join or_tindakan d on c.otdkid = d.otdkid
            left join or_jenis e on e.orjid = d.orjid 
            ,regpatient b
				where a.regpid = b.regpid
				and date(a.tgl_operasi) between date('$start') and date('$end')
				order by a.tgl_operasi asc
					 ";*/

  if ($jenis_ok) {
     $addsql .= "and d.orjid = ".$jenis_ok;
  }

	if ($doc_op)
      $addsql .= " AND ootid IN (SELECT ootid FROM or_order_dokter WHERE status_dokter = 1 AND doctor_id = $doc_op)";

    if ($doc_anas)
      $addsql .= " AND ootid IN (SELECT ootid FROM or_order_dokter WHERE status_dokter = 2 AND doctor_id = $doc_anas)";

        $sql = "SELECT DISTINCT b.pid as mrn,a.regpid,
                     get_name(b.pid) as name,
                     b.reg_date as regdate,
                     b.discharge_date as dischargedate,
                     a.tgl_operasi as tgloperasi,
                     a.tgl_selesai as tglselesai,
                     get_doctor_name(a.doctor_id) as doktor,
                     a.log_operasi as logoperasi,
                     a.is_odc as odc,a.ooid
                     ,e.nama as type_operasi
                      -- ,(SELECT x.ortype_name FROM or_type x WHERE x.otid= c.or_type) as jensi_ok
                      , d.tdkname,c.ootid, f.oa_name, g.asa_name, c.detail_tindakan
						,COALESCE(h.ifirm_name,'UMUM') as penjamin, c.tgl_tindakan, j.utname,
                (SELECT sex FROM person WHERE pid = b.pid) AS jk,
                AGE(a.tgl_operasi, (SELECT date_birth FROM person WHERE pid = b.pid)) AS umur,
                c.jam_masuk_kamar_ok,c.jam_keluar_kamar_ok,c.jam_selesai_operasi,COALESCE(i.type_name,'PRIBADI') as tipe_penjamin
								, b.referrer_dr||'<br>'||(CASE
										WHEN b.referrer_dr = 'Dalam R.S.' THEN get_name(b.referrer_internal_dr)
										WHEN b.referrer_dr = 'Dari Luar' THEN COALESCE(b.referrer_name, '')||
											'<br>'||COALESCE(NULLIF(b.referrer_individu_perujuk, 'default'), '')
										WHEN b.referrer_dr = 'Faskes BPJS' THEN b.nama_provider
									END) AS perujuk,b.no_reg, doc_bedah.data_json->>'jenis_pembedahan' AS jenis_bedah
                  , doc_ant.data_json->>'profilaksis_antibiotik' AS antibiotik
                  , ant.antibiotik_jam
                FROM or_order a
						 LEFT JOIN or_order_tdk c on a.ooid = c.ooid
						 LEFT JOIN or_tindakan d on c.otdkid = d.otdkid
						 LEFT JOIN or_jenis e on e.orjid = d.orjid
						 LEFT JOIN or_anastesi f ON (c.oaid=f.oaid)
             LEFT JOIN or_asa g ON (c.oasaid=g.oasaid)
						 LEFT JOIN use_type j ON COALESCE(c.use_type, a.use_type) = j.utid
             LEFT JOIN regpatient b ON a.regpid = b.regpid AND a.status_approve = 1
						 LEFT JOIN insurance_firm h ON (b.ifirm_id = h.ifirm_id)
						 LEFT JOIN firm_type i ON (h.ftid = i.ftid)
            -- ASKep jenis pembedahan
             LEFT JOIN LATERAL (
                SELECT d.data_json
                FROM askep_data_list d
                JOIN askep_list l ON l.alid = d.alid
                WHERE d.regpid = a.regpid
                  AND l.listcode = 'SMHG.02.064.01'
                ORDER BY d.create_time DESC
                LIMIT 1
            ) doc_bedah ON true

            -- ASKep antibiotik
            LEFT JOIN LATERAL (
                SELECT d.data_json
                FROM askep_data_list d
                JOIN askep_list l ON l.alid = d.alid
                WHERE d.regpid = a.regpid
                  AND l.listcode = 'SMHG.02.062'
                ORDER BY d.create_time DESC
                LIMIT 1
            ) doc_ant ON true

            LEFT JOIN LATERAL (
                SELECT array_to_string(
                    array_agg(
                        x.value || ' - ' ||
                        COALESCE(doc_ant.data_json ->> ('jam_antibiotik' || x.idx), '')
                        ORDER BY x.idx::int
                    ),
                    '<br>'
                ) AS antibiotik_jam
                FROM (
                    SELECT
                        regexp_replace(kv.key, '[^0-9]', '', 'g') AS idx,
                        kv.value
                    FROM jsonb_each_text(doc_ant.data_json) kv
                    WHERE kv.key LIKE 'antibiotik%'
                      AND kv.value <> ''
                ) x
            ) ant ON true

                WHERE date(a.tgl_operasi) between date('$start') and date('$end') --and a.ooid=37
                $addsql
                GROUP BY a.ooid,b.pid,b.reg_date,b.discharge_date,a.tgl_operasi,a.tgl_selesai,a.doctor_id
                		,a.log_operasi,a.is_odc,e.nama,d.tdkname,c.ootid,a.regpid
						, f.oa_name, g.asa_name,h.ifirm_name, c.detail_tindakan, j.utname, c.jam_masuk_kamar_ok,c.jam_keluar_kamar_ok,c.jam_selesai_operasi,COALESCE(i.type_name,'PRIBADI')
						, b.referrer_dr, b.referrer_internal_dr, b.referrer_name, b.nama_provider, b.referrer_individu_perujuk,b.no_reg, doc_bedah.data_json,ant.antibiotik_jam,doc_ant.data_json
                ORDER BY a.tgl_operasi, a.ooid asc";

		$rs = $base->dbQuery($sql);
		
		#echo "<pre>".$sql."</pre>";
		
		if($rs->EOF) $tpl->assign('row','<tr><td colspan="27">'.$base->getLang('Data Tidak Ada').'</td></tr>');
		else {
			$vtotal = 0;
			$i = 1;
			while(!$rs->EOF) 
			{
		  
				$date = explode(' ', $rs->fields['tgl_kunjungan']);				
				$time_x = explode(':', $date[1]);
				$time = $time_x[0].':'.$time_x[1];
				$adm_date = $dp->dbtstamp2string($date[0]);
				
				if($rs->fields['odc'] == 'f')
					$odc = ' - ';
				else if ($rs->fields['odc'] == 't')
					$odc = 'One Day Care';
					
				if ($rs->fields['ootid']) {					
					$tim_asisten = $base->dbGetOne("select array (SELECT get_name(doctor_id) FROM or_order_dokter WHERE status_dokter IN (10) AND ootid=".$rs->fields['ootid'].")" );
					$tim_asisten = trim($tim_asisten,'{}"');
					$tim_asisten = str_replace('","',',<br style="mso-data-placement:same-cell;">',$tim_asisten);

          $perawat_instrument = $base->dbGetOne("select array (SELECT get_name(doctor_id) FROM or_order_dokter WHERE status_dokter IN (11) AND ootid=".$rs->fields['ootid'].")" );
          $perawat_instrument = trim($perawat_instrument,'{}"');
          $perawat_instrument = str_replace('","',',<br style="mso-data-placement:same-cell;">',$perawat_instrument);

          $perawat_sirkuler = $base->dbGetOne("select array (SELECT get_name(doctor_id) FROM or_order_dokter WHERE status_dokter IN (12) AND ootid=".$rs->fields['ootid'].")" );
          $perawat_sirkuler = trim($perawat_sirkuler,'{}"');
          $perawat_sirkuler = str_replace('","',',<br style="mso-data-placement:same-cell;">',$perawat_sirkuler);
				} else {
          $tim_asisten = $perawat_instrument = $perawat_sirkuler = '';
				}

        $wkt_s = date('d-m-Y', strtotime($rs->fields['tgloperasi']));
        $wkt_s .= $rs->fields['tgl_tindakan'] == '' ? '' : ' '.date('H:i:s', strtotime($rs->fields['tgl_tindakan']));

        $umur = str_replace(array("years", "mons", "days", "year", "mon", "day"), array("Thn", "Bln", "Hr", "Thn", "Bln", "Hr"), $rs->fields['umur']);

        if($rs->fields['jenis_bedah'] == 1) {
          $jenis_bedah = 'Bersih';
        } elseif ($rs->fields['jenis_bedah'] == 2) {
          $jenis_bedah = 'Bersih Tercemar';
        } elseif ($rs->fields['jenis_bedah'] == 3) {
          $jenis_bedah = 'Tercemar';
        } elseif ($rs->fields['jenis_bedah'] == 4) {
          $jenis_bedah = 'Kotor';
        } else {
          $jenis_bedah = '-';
        }
				
				/*
				$sql = "SELECT distinct b.tdkname
						FROM   or_order_tdk a, or_tindakan b
						WHERE  a.otdkid=b.otdkid
							   AND a.ooid=".$rs->fields['ooid']."
						/*	   AND (UPPER(b.tdkname) LIKE '%NORMAL%'
								   OR
								   UPPER(b.tdkname) LIKE '%VAKUM%'
								   OR
								   UPPER(b.tdkname) LIKE '%SECTIO%')
						//		   ";
      
				$rt = $base->dbQuery($sql);
				
				$treatment = '';
				while(!$rt->EOF)
				{
					if($treatment=='') $tanda=''; else $tanda='<br>';
					$treatment .= $tanda."#".$rt->fields['tdkname'];
					$rt->moveNext();
				}*/
				//echo "<br/>regpid=".$rs->fields['regpid']." cek=".$regpidCek;



        $sql_diag9           = "SELECT b.code , b.str
                              FROM patient_icd9 a
                              LEFT JOIN icd9_rel b ON (a.aui=b.aui) WHERE a.regpid=".$rs->fields['regpid']."";
      $rsx9                = $base->dbQuery($sql_diag9);
      $icd9view     = '';
      $icd9send     = '';
      while (!$rsx9->EOF)
      {
        $icd9view  .= ''.$rsx9->fields['str'].' <b>'.$rsx9->fields['code'].'</b>';
        $icd9send  .= $rsx9->fields['code']."-";
        $rsx9->moveNext();
      }






                if($rs->fields['regpid']==$regpidCek){					
                    $tpl->assignDynamic('row', array(
    					'VNO'			=>	'',
    					'VMRN'			=>	'',
    					'VNAMA'			=>	'',
    					'VDOCTOR'		=>	'',
    					'VTANGGAL_OPERASI'	=>	$wkt_s,
    					'VTANGGAL_DAFTAR'	=>	'',
    					'VTANGGALKELUAR'	=>  '',
    					'VTANGGALSELESAIOP'=>   ($rs->fields['jam_selesai_operasi'] !='') ? date('H:i:s',strtotime($rs->fields['jam_selesai_operasi'])) : '',//date('d-m-Y H:i:s',strtotime($rs->fields['tglselesai'])),
              'VJAM_MASUK_OK' => $rs->fields['jam_masuk_kamar_ok'],
              'VJAM_KELUAR_OK' =>($rs->fields['tglselesai']!='') ?  date('H:i:s',strtotime($rs->fields['tglselesai'])): '',
    					'VLOGOPERASI'		=>  '',
    					'VODC'				=>  '',
						  'VPENJAMIN'	=> '',
							'VTIPE_PENJAMIN' => $rs->fields['tipe_penjamin'],
    					'VTOP'				=>  $rs->fields['type_operasi'],
    					'VJOP'				=> $rs->fields['jensi_ok'],
    					'VTREATMENT'		=> $rs->fields['tdkname'],//$treatment,
              'VDR_OP'            => ($rs->fields['ootid'])? $base->dbGetOne("SELECT get_name(doctor_id) FROM or_order_dokter WHERE status_dokter = 1 AND ootid=".$rs->fields['ootid']):'',
              'VASS_DR_OP'        => ($rs->fields['ootid'])? $base->dbGetOne("SELECT get_name(doctor_id) FROM or_order_dokter WHERE status_dokter = 3 AND ootid=".$rs->fields['ootid']):'',
              'VDR_ANAS'          => ($rs->fields['ootid'])? $base->dbGetOne("SELECT get_name(doctor_id) FROM or_order_dokter WHERE status_dokter = 2 AND ootid=".$rs->fields['ootid']):'',
              'VASS_DR_ANAS'      => ($rs->fields['ootid'])? $base->dbGetOne("SELECT get_name(doctor_id) FROM or_order_dokter WHERE status_dokter = 4 AND ootid=".$rs->fields['ootid']):'',
              'VDR_RES'           => ($rs->fields['ootid'])? $base->dbGetOne("SELECT get_name(doctor_id) FROM or_order_dokter WHERE status_dokter = 5 AND ootid=".$rs->fields['ootid']):'',
              'VDR_OTHER'         => ($rs->fields['ootid'])? $base->dbGetOne("SELECT get_name(doctor_id) FROM or_order_dokter WHERE status_dokter IN (6,7,8,9) AND ootid=".$rs->fields['ootid']):'',
              'VTIM_ASISTEN'          => $tim_asisten,
              'VPER_INS'         => $perawat_instrument,
              'VPER_SIR'         => $perawat_sirkuler,
              'VTPANAS'               => $rs->fields['oa_name'],
              'VTPASA'                => $rs->fields['asa_name'],
              'VDET_TDK'              => $rs->fields['detail_tindakan'],
							'VTIPE_OK'              => $rs->fields['utname'],
              'VSEX'              => $rs->fields['jk'] == 'm' ? 'L' : 'P',
              'VAGE'              => $umur,
              'ICD9BOX'     =>$icd9view,
							'VPERUJUK'              => str_replace('<br>','<br style="mso-data-placement:same-cell;">',$rs->fields['perujuk']),
							'VNO_REG'		=> $rs->fields['no_reg'],
              'VJENIS_BEDAH' => $jenis_bedah,
              'VANTIBIOTIK'		=> ($rs->fields['antibiotik'] == 't1') ? $rs->fields['antibiotik_jam'] : '-',
    				));
                }else{
                    $tpl->assignDynamic('row', array(
    					'VNO'			=>	$i++,
    					'VMRN'			=>	$rs->fields['mrn'],
    					'VNAMA'			=>	$rs->fields['name'],
    					'VDOCTOR'		=>	$rs->fields['doktor'],
    					'VTANGGAL_OPERASI'	=>	$wkt_s,
              'VJAM_MASUK_OK' => $rs->fields['jam_masuk_kamar_ok'],
              'VJAM_KELUAR_OK' => ($rs->fields['tglselesai']!='') ? date('H:i:s',strtotime($rs->fields['tglselesai'])) : '',
    					'VTANGGAL_DAFTAR'	=>	$rs->fields['regdate'],
    					'VTANGGALKELUAR'	=>  $rs->fields['dischargedate'],
    					'VTANGGALSELESAIOP'	=>  ($rs->fields['jam_selesai_operasi'] !='') ? date('H:i:s',strtotime($rs->fields['jam_selesai_operasi'])) : '',//$rs->fields['tglselesai'],
    					'VLOGOPERASI'		=>  $rs->fields['logoperasi'],
    					'VODC'				=>  $odc,
							'VTIPE_PENJAMIN' => $rs->fields['tipe_penjamin'],
						  'VPENJAMIN'	=> $rs->fields['penjamin'],
    					'VTOP'				=>  $rs->fields['type_operasi'],
    					'VJOP'				=> $rs->fields['jensi_ok'],
    					'VTREATMENT'		=> $rs->fields['tdkname'],//$treatment,
              'VDR_OP'            => ($rs->fields['ootid'])? $base->dbGetOne("SELECT get_name(doctor_id) FROM or_order_dokter WHERE status_dokter = 1 AND ootid=".$rs->fields['ootid']):'',
              'VASS_DR_OP'        => ($rs->fields['ootid'])? $base->dbGetOne("SELECT get_name(doctor_id) FROM or_order_dokter WHERE status_dokter = 3 AND ootid=".$rs->fields['ootid']):'',
              'VDR_ANAS'          => ($rs->fields['ootid'])? $base->dbGetOne("SELECT get_name(doctor_id) FROM or_order_dokter WHERE status_dokter = 2 AND ootid=".$rs->fields['ootid']):'',
              'VASS_DR_ANAS'      => ($rs->fields['ootid'])? $base->dbGetOne("SELECT get_name(doctor_id) FROM or_order_dokter WHERE status_dokter = 4 AND ootid=".$rs->fields['ootid']):'',
              'VDR_RES'           => ($rs->fields['ootid'])? $base->dbGetOne("SELECT get_name(doctor_id) FROM or_order_dokter WHERE status_dokter = 5 AND ootid=".$rs->fields['ootid']):'',
              'VDR_OTHER'         => ($rs->fields['ootid'])? $base->dbGetOne("SELECT get_name(doctor_id) FROM or_order_dokter WHERE status_dokter IN (6,7,8,9) AND ootid=".$rs->fields['ootid']):'',
              'VTIM_ASISTEN'         => $tim_asisten,
              'VPER_INS'         => $perawat_instrument,
              'VPER_SIR'         => $perawat_sirkuler,
              'VTPANAS'         => $rs->fields['oa_name'],
              'VTPASA'         => $rs->fields['asa_name'],
              'VDET_TDK'         => $rs->fields['detail_tindakan'],
              'VTIPE_OK'              => $rs->fields['utname'],
              'VSEX'              => $rs->fields['jk'] == 'm' ? 'L' : 'P',
              'VAGE'              => $umur,
              'ICD9BOX'     =>$icd9view,
							'VPERUJUK'              => str_replace('<br>','<br style="mso-data-placement:same-cell;">',$rs->fields['perujuk']),
							'VNO_REG'	=> $rs->fields['no_reg'],
              'VJENIS_BEDAH' => $jenis_bedah,
              'VANTIBIOTIK'		=> $rs->fields['antibiotik_jam'],
    				));
                }
    			//echo "<br/>regpid=".$rs->fields['regpid']." cek=".$regpidCek;	
                $regpidCek = $rs->fields['regpid'];
				
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}
		}
		
				
		$save_to_excel = '<input type="button" value = "Excel" onClick="window.location.replace(\'print_no_style.php?mod=report_ok&tgl1='.$start.'&tgl2='.$end.'&is_excel=1&is_inp='.$is_inp.'&jenis_ok='.$jenis_ok.'&utid='.$utid.'&oaid='.$oaid.'&otid='.$otid.'&doc_op='.$doc_op.'&doc_anas='.$doc_anas.'&'.MYSID.'\');"  class="buttons">';
			
			$sqldo = "SELECT a.nama, a.pid FROM list_dokter a, doctor_dept b WHERE a.empid = b.empid AND b.did NOT IN (0) GROUP BY a.pid, a.nama ORDER BY UPPER(a.nama)";
    $rsdo = $base->dbquery($sqldo);
    $cbdocop = $rsdo->getMenu2('doc_op', $doc_op, true, false, 0, 'class="textbox" id="doc_op"');

    $sqlda = "SELECT a.nama, a.pid FROM list_dokter a, doctor_dept b WHERE a.empid = b.empid AND b.did IN (66) GROUP BY a.pid, a.nama ORDER BY UPPER(a.nama)";
    $rsda = $base->dbquery($sqlda);
    $cbdocanas = $rsda->getMenu2('doc_anas', $doc_anas, true, false, 0, 'class="textbox" id="doc_anas"');

    $data_jenis_ok = $base->dbQuery("SELECT nama,orjid FROM or_jenis WHERE is_active is true ORDER BY nama");
    $cbjenis_ok = $data_jenis_ok->getMenu2('jenis_ok', $jenis_ok, true, false, 0, 'class="textbox" id="jenis_ok"');
	
		$tpl->assign(array(
      'JUDUL'          => $base->getLang('LAPORAN KUNJUNGAN OK/IBS/Kamar Bedah'),
			'PERIODA'		     =>	$base->getLang('Perioda'),
			'Tampil'		     =>	$base->getLang('Tampil'),
			'MRN'			       =>	$base->getLang('No.RM'),
			'NAME'			     =>	$base->getLang('Nama'),
			'Tutup'			     =>	$base->getLang('Tutup'), 
			'SAVE_TO_EXCEL'	 =>	$save_to_excel,
			'ADM DATE'       =>	$base->getLang('Tanggal Order'),
      'DOCTOR'         => $base->getLang('Dokter Rawat'),
      'JENIS_OK'       => $base->getLang('JENIS OK'),
      'TIPE_OK'        => $base->getLang('TIPE PENGGUNAAN'),
      'TIPE_ANAS'      => $base->getLang('TIPE ANASTHESI'),
      'PENJAMIN'       => $base->getLang('PENJAMIN'),
			'DOCOP'          => $base->getLang('Dokter Operator'),
      'DOANAS'         => $base->getLang('Dokter Anastesi'),
      'CBTIPE'         => $cbtipe,
      'CBANAS'         => $cboaid,
      'CBJENISOR'      => $cbotid,
      'CBPENJAMIN'     => $cbpenjamin,
	'CBDOCOP'        => $cbdocop,
      'CBDOANAS'       => $cbdocanas,
      'CBJENIS_OK'       => $cbjenis_ok,
		));
		
		$this->tpl=$tpl;
	}/*}}}*/

   	function sub_report_ok_old16agt($base)/*{{{*/
  	{
		// if($_SESSION['userdata']->pid==1) $base->db->debug = true;
    $is_inp = $this->get_var('is_inp', 't');
		$is_excel = $this->get_var('is_excel');

    if ($is_excel == 1) 
    {
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename=report_ok.xls');
      $tpl=$base->_get_tpl('report_ok_excel.html');
      
    /*  $filename   = $base->kcfg['basedir']."/images/style.css";
      $fd     = fopen ($filename, "r");
      $css    = fread ($fd, filesize ($filename));
      fclose ($fd);
      
      $tpl->assign('STYLE.CSS'  , $css);*/
    }
    else
    {
      $tpl=$base->_get_tpl('report_ok.html');
    }
    
    $this->info_rs($base, $tpl);
    $tpl->defineDynamicBlock('row');
    $dp = new dateparse;
    $jenis_ok = $this->get_var('jenis_ok');
    $ifirm_id = $this->get_var('ifirm_id');
    $doc_op = $this->get_var('doc_op');
    $doc_anas = $this->get_var('doc_anas');
    //$dt = $this->fill_date_options($base,$tpl);   
    $start    = $this->get_var('tgl1',date('d-m-Y'));   
    $end      = $this->get_var('tgl2',date('d-m-Y')); 
    
    $utid = $this->get_var('utid');
    $oaid = $this->get_var('oaid');
    $otid = $this->get_var('otid');
    $tipe_rawat = $this->get_var('tipe_rawat');
    
    $sql    = "SELECT utname,utid FROM use_type";
    $rs     = $base->dbquery($sql);
    $cbtipe = $rs->getMenu2('utid',$utid,true,0,true,'class="textbox" id="utid" ');

    $sql    = "SELECT oa_name,oaid FROM or_anastesi";
    $rs     = $base->dbquery($sql);
    $cboaid = $rs->getMenu2('oaid',$oaid,true,0,true,'class="textbox" id="oaid" ');
     
    $sql    = "SELECT ortype_name,otid FROM or_type";
    $rs     = $base->dbquery($sql);
    $cbotid = $rs->getMenu2('otid',$otid,true,0,true,'class="textbox" id="otid" ');

    $sql        = "SELECT 'UMUM' AS ifirm_name , 1 AS ifirm_id UNION ALL 
                   SELECT ifirm_name, ifirm_id FROM insurance_firm 
                   WHERE is_del = 'f' AND status_aktif = 't' ORDER BY ifirm_name";

    $rs         = $base->dbquery($sql);
    $cbpenjamin = $rs->getMenu2('ifirm_id',$ifirm_id,true,0,true,'class="textbox" id="ifirm_id" ');



    # COMBO TIPE RAWAT

    $sq = "SELECT 'ALL','' UNION ALL
           SELECT 'Rawat Inap','t' UNION ALL
           SELECT 'Rawat Jalan','f'";
    $rq = $base->dbQuery($sq);
    $combo_tipe = $rq->getMenu2('tipe_rawat',$this->get_var('tipe_rawat'),false,false,0,"class=textboxt");

    # END TIPE RAWAT

    # COMBO TIPE PA
    $sp = "SELECT 'ALL','' UNION ALL
           SELECT 'YA','t' UNION ALL
           SELECT 'TIDAK','f'";
    $rp = $base->dbquery($sp);
    $combo_tipe_pa = $rp->getMenu2('tipe_pa',$this->get_var('tipe_pa'),false,false,0,"class=textboxt");

    # END TIPE PA
    
    $tpl->assign(array(
            'tgl1' => $start,
            'tgl2' => $end,
            'COMBO_TIPE'=> $combo_tipe,
            'COMBO_TIPE_PA'=> $combo_tipe_pa,
            )); 
    
    $addsql ="";

    #if($utid!=0){$addsql .="AND a.use_type = $utid ";}
    if($utid!=0){$addsql .="AND c.use_type = $utid ";}
    if($oaid!=''){$addsql .= "AND c.oaid = $oaid ";}
    if($otid!=''){$addsql .= "AND a.or_type = $otid ";}
    if($ifirm_id == 1){$addsql .= "AND h.ifirm_id IS NULL ";}
    if($ifirm_id!='' AND $ifirm_id > 1){$addsql .= "AND h.ifirm_id = $ifirm_id ";}
    
    if($jenis_ok==1){
      $tpl->assign(array(
            'selected0' => $base->getLang(''),
            'selected1' => $base->getLang('selected = "selected"'),
            'selected2' => $base->getLang(''),
        ));
      $addsql .= "and a.type_ok = 1";
    }else if($jenis_ok==2){
      $tpl->assign(array(
            'selected0' => $base->getLang(''), 
            'selected1' => $base->getLang(''), 
            'selected2' => $base->getLang('selected = "selected"'), 
        ));
      $addsql .= "and a.type_ok = 2";
    }else {
      $tpl->assign(array(
            'selected0' => $base->getLang('selected = "selected"'), 
            'selected1' => $base->getLang(''),
            'selected2' => $base->getLang(''), 
        ));
      $addsql .= "";
    }
              
	/*	$sqlxx = "select distinct b.pid as mrn,
					   get_name(b.pid) as name,
					   b.reg_date as regdate,
					   b.discharge_date as dischargedate,
					   a.tgl_operasi as tgloperasi,
					   a.tgl_selesai as tglselesai,
					   get_doctor_name(a.doctor_id) as doktor,
					   a.log_operasi as logoperasi,
					   a.is_odc as odc,
					   e.nama as type_operasi,
					   (CASE WHEN a.or_type='1' THEN 'Khusus'
					   		WHEN  a.or_type='2' THEN 'Besar'
							WHEN  a.or_type='3' THEN 'Sedang'
							WHEN  a.or_type='4' THEN 'Kecil'
							ELSE NULL END
				  		) AS jenis_ok, a.ooid
				from or_order a
				  	left join or_order_tdk c on a.ooid = c.ooid
					  left join or_tindakan d on c.otdkid = d.otdkid
            left join or_jenis e on e.orjid = d.orjid 
            ,regpatient b
				where a.regpid = b.regpid
				and date(a.tgl_operasi) between date('$start') and date('$end')
				order by a.tgl_operasi asc
					 ";*/

	if ($doc_op)
      $addsql .= " AND ootid IN (SELECT ootid FROM or_order_dokter WHERE status_dokter = 1 AND doctor_id = $doc_op)";

    if ($doc_anas)
      $addsql .= " AND ootid IN (SELECT ootid FROM or_order_dokter WHERE status_dokter = 2 AND doctor_id = $doc_anas)";

    if($tipe_rawat != '')
      $addsql .= " AND b.is_inpatient = '".$tipe_rawat."'";

    if($this->get_var('tipe_pa')!='')
    {
      $addsql .= " AND a.pemeriksaan_pa = '".$this->get_var('tipe_pa')."'";
    }

      $sqla = "SELECT DISTINCT b.pid as mrn,a.regpid,
                     get_name(b.pid) as name,
                     b.reg_date as regdate,
                     b.discharge_date as dischargedate,
                     a.tgl_operasi as tgloperasi,
                     a.tgl_selesai as tglselesai,
                     get_doctor_name(a.doctor_id) as doktor,
                     a.log_operasi as logoperasi,
                     a.is_odc as odc,a.ooid
                     ,e.nama as type_operasi
                      ,(SELECT x.ortype_name FROM or_type x WHERE x.otid= a.or_type) as jensi_ok
                      , d.tdkname,c.ootid, f.oa_name, g.asa_name, c.detail_tindakan
            ,COALESCE(h.ifirm_name,'UMUM') as penjamin, c.tgl_tindakan, j.utname,
                (SELECT sex FROM person WHERE pid = b.pid) AS jk,
                AGE(a.tgl_operasi, (SELECT date_birth FROM person WHERE pid = b.pid)) AS umur,b.is_inpatient
                FROM or_order a
             LEFT JOIN or_order_tdk c on a.ooid = c.ooid
             LEFT JOIN or_tindakan d on c.otdkid = d.otdkid
             LEFT JOIN or_jenis e on e.orjid = d.orjid
             LEFT JOIN or_anastesi f ON (c.oaid=f.oaid)
             LEFT JOIN or_asa g ON (c.oasaid=g.oasaid)
             LEFT JOIN use_type j ON c.use_type = j.utid,
           regpatient b
            LEFT JOIN insurance_firm h ON (b.ifirm_id = h.ifirm_id)
                WHERE a.regpid = b.regpid AND a.status_approve = 1
                and date(a.tgl_operasi) between date('$start') and date('$end') --and a.ooid=37
                $addsql
                GROUP BY a.ooid,b.pid,b.reg_date,b.discharge_date,a.tgl_operasi,a.tgl_selesai,a.doctor_id
                    ,a.log_operasi,a.is_odc,a.or_type,e.nama,d.tdkname,c.ootid,a.regpid
            , f.oa_name, g.asa_name,h.ifirm_name, c.detail_tindakan, j.utname,b.is_inpatient
                ORDER BY a.tgl_operasi, a.ooid asc";
        $rsa = $base->dbQuery($sqla);
        $count_row = $rsa->recordCount();

        $tpl->assign('VJML_PASIEN',$count_row);




        $sql = "SELECT DISTINCT b.pid as mrn,a.regpid,
                     get_name(b.pid) as name,
                     b.reg_date as regdate,
                     b.discharge_date as dischargedate,
                     a.tgl_operasi as tgloperasi,
                     a.tgl_selesai as tglselesai,
                     get_doctor_name(a.doctor_id) as doktor,
                     a.log_operasi as logoperasi,
                     a.is_odc as odc,a.ooid
                     ,e.nama as type_operasi
                      ,(SELECT x.ortype_name FROM or_type x WHERE x.otid= a.or_type) as jensi_ok
                      , d.tdkname,c.ootid, f.oa_name, g.asa_name, c.detail_tindakan
						,COALESCE(h.ifirm_name,'UMUM') as penjamin, c.tgl_tindakan, j.utname,
                (SELECT sex FROM person WHERE pid = b.pid) AS jk,
                AGE(a.tgl_operasi, (SELECT date_birth FROM person WHERE pid = b.pid)) AS umur,b.is_inpatient
                FROM or_order a
						 LEFT JOIN or_order_tdk c on a.ooid = c.ooid
						 LEFT JOIN or_tindakan d on c.otdkid = d.otdkid
						 LEFT JOIN or_jenis e on e.orjid = d.orjid
						 LEFT JOIN or_anastesi f ON (c.oaid=f.oaid)
             LEFT JOIN or_asa g ON (c.oasaid=g.oasaid)
						 LEFT JOIN use_type j ON c.use_type = j.utid,
					 regpatient b
						LEFT JOIN insurance_firm h ON (b.ifirm_id = h.ifirm_id)
                WHERE a.regpid = b.regpid AND a.status_approve = 1
                and date(a.tgl_operasi) between date('$start') and date('$end') --and a.ooid=37
                $addsql
                GROUP BY a.ooid,b.pid,b.reg_date,b.discharge_date,a.tgl_operasi,a.tgl_selesai,a.doctor_id
                		,a.log_operasi,a.is_odc,a.or_type,e.nama,d.tdkname,c.ootid,a.regpid
						, f.oa_name, g.asa_name,h.ifirm_name, c.detail_tindakan, j.utname,b.is_inpatient
                ORDER BY a.tgl_operasi, a.ooid asc";

		$rs = $base->dbQuery($sql);
		
		// echo "<pre>".$sql."</pre>";
		
		if($rs->EOF) $tpl->assign('row','<tr><td colspan="27">'.$base->getLang('Data Tidak Ada').'</td></tr>');
		else {
			$vtotal = 0;
			$i = 1;
			while(!$rs->EOF) 
			{
		  
				$date = explode(' ', $rs->fields['tgl_kunjungan']);				
				$time_x = explode(':', $date[1]);
				$time = $time_x[0].':'.$time_x[1];
				$adm_date = $dp->dbtstamp2string($date[0]);
				
				if($rs->fields['odc'] == 'f')
					$odc = ' - ';
				else if ($rs->fields['odc'] == 't')
					$odc = 'One Day Care';
					
				if ($rs->fields['ootid']) {					
					$tim_asisten = $base->dbGetOne("select array (SELECT get_name(doctor_id) FROM or_order_dokter WHERE status_dokter IN (10) AND ootid=".$rs->fields['ootid'].")" );
					$tim_asisten = trim($tim_asisten,'{}"');
					$tim_asisten = str_replace('","',',<br>',$tim_asisten);

					$perawat_instrument = $base->dbGetOne("select array (SELECT get_name(doctor_id) FROM or_order_dokter WHERE status_dokter IN (11) AND ootid=".$rs->fields['ootid'].")" );
          $perawat_instrument = trim($perawat_instrument,'{}"');
          $perawat_instrument = str_replace('","',',<br>',$perawat_instrument);

          $perawat_sirkuler = $base->dbGetOne("select array (SELECT get_name(doctor_id) FROM or_order_dokter WHERE status_dokter IN (12) AND ootid=".$rs->fields['ootid'].")" );
          $perawat_sirkuler = trim($perawat_sirkuler,'{}"');
          $perawat_sirkuler = str_replace('","',',<br>',$perawat_sirkuler);
				} else {
					$tim_asisten = $perawat_instrument = $perawat_sirkuler = '';
				}

        $wkt_s = date('d-m-Y', strtotime($rs->fields['tgloperasi']));
        $wkt_s .= $rs->fields['tgl_tindakan'] == '' ? '' : ' '.date('H:i:s', strtotime($rs->fields['tgl_tindakan']));

        $umur = str_replace(array("years", "mons", "days", "year", "mon", "day"), array("Thn", "Bln", "Hr", "Thn", "Bln", "Hr"), $rs->fields['umur']);
				
				/*
				$sql = "SELECT distinct b.tdkname
						FROM   or_order_tdk a, or_tindakan b
						WHERE  a.otdkid=b.otdkid
							   AND a.ooid=".$rs->fields['ooid']."
						/*	   AND (UPPER(b.tdkname) LIKE '%NORMAL%'
								   OR
								   UPPER(b.tdkname) LIKE '%VAKUM%'
								   OR
								   UPPER(b.tdkname) LIKE '%SECTIO%')
						//		   ";
      
				$rt = $base->dbQuery($sql);
				
				$treatment = '';
				while(!$rt->EOF)
				{
					if($treatment=='') $tanda=''; else $tanda='<br>';
					$treatment .= $tanda."#".$rt->fields['tdkname'];
					$rt->moveNext();
				}*/
				//echo "<br/>regpid=".$rs->fields['regpid']." cek=".$regpidCek;
                if($rs->fields['regpid']==$regpidCek){					
                    $tpl->assignDynamic('row', array(
    					'VNO'			=>	'',
    					'VMRN'			=>	'',
    					'VNAMA'			=>	'',
    					'VDOCTOR'		=>	'',
    					'VTANGGAL_OPERASI'	=>	'',
    					'VTANGGAL_DAFTAR'	=>	'',
    					'VTANGGALKELUAR'	=>  '',
    					'VTANGGALSELESAIOP'	=>  '',
    					'VLOGOPERASI'		=>  '',
    					'VODC'				=>  '',
						  'VPENJAMIN'	=> '',
    					'VTOP'				=>  $rs->fields['type_operasi'],
    					'VJOP'				=> $rs->fields['jensi_ok'],
    					'VTREATMENT'		=> $rs->fields['tdkname'],//$treatment,
              'VDR_OP'            => ($rs->fields['ootid'])? $base->dbGetOne("SELECT get_name(doctor_id) FROM or_order_dokter WHERE status_dokter = 1 AND ootid=".$rs->fields['ootid']):'',
              'VASS_DR_OP'        => ($rs->fields['ootid'])? $base->dbGetOne("SELECT get_name(doctor_id) FROM or_order_dokter WHERE status_dokter = 3 AND ootid=".$rs->fields['ootid']):'',
              'VDR_ANAS'          => ($rs->fields['ootid'])? $base->dbGetOne("SELECT get_name(doctor_id) FROM or_order_dokter WHERE status_dokter = 2 AND ootid=".$rs->fields['ootid']):'',
              'VASS_DR_ANAS'      => ($rs->fields['ootid'])? $base->dbGetOne("SELECT get_name(doctor_id) FROM or_order_dokter WHERE status_dokter = 4 AND ootid=".$rs->fields['ootid']):'',
              'VDR_RES'           => ($rs->fields['ootid'])? $base->dbGetOne("SELECT get_name(doctor_id) FROM or_order_dokter WHERE status_dokter = 5 AND ootid=".$rs->fields['ootid']):'',
              'VDR_OTHER'         => ($rs->fields['ootid'])? $base->dbGetOne("SELECT get_name(doctor_id) FROM or_order_dokter WHERE status_dokter IN (6,7,8,9) AND ootid=".$rs->fields['ootid']):'',
              'VTIM_ASISTEN'          => $tim_asisten,
 	      'VPER_INS'         => $perawat_instrument,
              'VPER_SIR'         => $perawat_sirkuler,
              'VTPANAS'               => $rs->fields['oa_name'],
              'VTPASA'                => $rs->fields['asa_name'],
              'VDET_TDK'              => $rs->fields['detail_tindakan'],
              'VTIPE_OK'              => $rs->fields['utname'],
              'VSEX'              => $rs->fields['jk'] == 'm' ? 'L' : 'P',
              'VAGE'              => $umur,
              'VTIPE_RAWAT'       => '',
    				));
                }else{
                    $tpl->assignDynamic('row', array(
    					'VNO'			=>	$i++,
    					'VMRN'			=>	$rs->fields['mrn'],
              'VTIPE_RAWAT'=> ($rs->fields['is_inpatient'] == 't' ) ? 'RAWAT INAP' : 'RAWAT JALAN',
    					'VNAMA'			=>	$rs->fields['name'],
    					'VDOCTOR'		=>	$rs->fields['doktor'],
    					'VTANGGAL_OPERASI'	=>	$wkt_s,
    					'VTANGGAL_DAFTAR'	=>	date('d-m-Y H:i:s',strtotime($rs->fields['regdate'])),
    					'VTANGGALKELUAR'	=>  date('d-m-Y H:i:s',strtotime($rs->fields['dischargedate'])),
    					'VTANGGALSELESAIOP'	=>  $rs->fields['tglselesai'],
    					'VLOGOPERASI'		=>  $rs->fields['logoperasi'],
    					'VODC'				=>  $odc,
						  'VPENJAMIN'	=> $rs->fields['penjamin'],
    					'VTOP'				=>  $rs->fields['type_operasi'],
    					'VJOP'				=> $rs->fields['jensi_ok'],
    					'VTREATMENT'		=> $rs->fields['tdkname'],//$treatment,
              'VDR_OP'            => ($rs->fields['ootid'])? $base->dbGetOne("SELECT get_name(doctor_id) FROM or_order_dokter WHERE status_dokter = 1 AND ootid=".$rs->fields['ootid']):'',
              'VASS_DR_OP'        => ($rs->fields['ootid'])? $base->dbGetOne("SELECT get_name(doctor_id) FROM or_order_dokter WHERE status_dokter = 3 AND ootid=".$rs->fields['ootid']):'',
              'VDR_ANAS'          => ($rs->fields['ootid'])? $base->dbGetOne("SELECT get_name(doctor_id) FROM or_order_dokter WHERE status_dokter = 2 AND ootid=".$rs->fields['ootid']):'',
              'VASS_DR_ANAS'      => ($rs->fields['ootid'])? $base->dbGetOne("SELECT get_name(doctor_id) FROM or_order_dokter WHERE status_dokter = 4 AND ootid=".$rs->fields['ootid']):'',
              'VDR_RES'           => ($rs->fields['ootid'])? $base->dbGetOne("SELECT get_name(doctor_id) FROM or_order_dokter WHERE status_dokter = 5 AND ootid=".$rs->fields['ootid']):'',
              'VDR_OTHER'         => ($rs->fields['ootid'])? $base->dbGetOne("SELECT get_name(doctor_id) FROM or_order_dokter WHERE status_dokter IN (6,7,8,9) AND ootid=".$rs->fields['ootid']):'',
              'VTIM_ASISTEN'         => $tim_asisten,
	      'VPER_INS'         => $perawat_instrument,
              'VPER_SIR'         => $perawat_sirkuler,
              'VTPANAS'         => $rs->fields['oa_name'],
              'VTPASA'         => $rs->fields['asa_name'],
              'VDET_TDK'         => $rs->fields['detail_tindakan'],
              'VTIPE_OK'              => $rs->fields['utname'],
              'VSEX'              => $rs->fields['jk'] == 'm' ? 'L' : 'P',
              'VAGE'              => $umur,
    				));
                }
    			//echo "<br/>regpid=".$rs->fields['regpid']." cek=".$regpidCek;	
                $regpidCek = $rs->fields['regpid'];
				
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}
		}
		
				
		$save_to_excel = '<input type="button" value = "Excel" onClick="window.location.replace(\'print_no_style.php?mod=report_ok&tgl1='.$start.'&tgl2='.$end.'&is_excel=1&is_inp='.$is_inp.'&jenis_ok='.$jenis_ok.'&utid='.$utid.'&oaid='.$oaid.'&otid='.$otid.'&doc_op='.$doc_op.'&doc_anas='.$doc_anas.'&'.MYSID.'\');"  class="buttons">';
			
			$sqldo = "SELECT a.nama, a.pid FROM list_dokter a, doctor_dept b WHERE a.empid = b.empid AND b.did NOT IN (0) GROUP BY a.pid, a.nama ORDER BY UPPER(a.nama)";
    $rsdo = $base->dbquery($sqldo);
    $cbdocop = $rsdo->getMenu2('doc_op', $doc_op, true, false, 0, 'class="textbox" id="doc_op"');

    $sqlda = "SELECT a.nama, a.pid FROM list_dokter a, doctor_dept b WHERE a.empid = b.empid AND b.did IN (66) GROUP BY a.pid, a.nama ORDER BY UPPER(a.nama)";
    $rsda = $base->dbquery($sqlda);
    $cbdocanas = $rsda->getMenu2('doc_anas', $doc_anas, true, false, 0, 'class="textbox" id="doc_anas"');
	
		$tpl->assign(array(
      'JUDUL'          => $base->getLang('LAPORAN KUNJUNGAN KAMAR OPERASI'),
			'PERIODA'		     =>	$base->getLang('Periode'),
			'Tampil'		     =>	$base->getLang('Tampil'),
			'MRN'			       =>	$base->getLang('No.RM'),
			'NAME'			     =>	$base->getLang('Nama'),
			'Tutup'			     =>	$base->getLang('Tutup'), 
			'SAVE_TO_EXCEL'	 =>	$save_to_excel,
			'ADM DATE'       =>	$base->getLang('Tanggal Order'),
      'DOCTOR'         => $base->getLang('Dokter Rawat'),
      'JENIS_OK'       => $base->getLang('JENIS OK'),
      'TIPE_OK'        => $base->getLang('TIPE PENGGUNAAN'),
      'TIPE_ANAS'      => $base->getLang('TIPE ANASTHESI'),
      'PENJAMIN'       => $base->getLang('PENJAMIN'),
			'DOCOP'          => $base->getLang('Dokter Operator'),
      'DOANAS'         => $base->getLang('Dokter Anastesi'),
      'CBTIPE'         => $cbtipe,
      'CBANAS'         => $cboaid,
      'CBJENISOR'      => $cbotid,
      'CBPENJAMIN'     => $cbpenjamin,
	'CBDOCOP'        => $cbdocop,
      'CBDOANAS'       => $cbdocanas,
		));
		
		$this->tpl=$tpl;
	}/*}}}*/ 
    /*
    Laporan Bulanan OK
    Menampilkan jumlah pasien OK per-bulan
    author @icep 01102013
    */
    function sub_report_ok_bulanan_lama($base)/*{{{*/
  	{
  	    $is_excel = $this->get_var('is_excel');
        $dt = new dateparse;
        $m=$this->get_var('m',date('m'));
        $y=$this->get_var('y',date('Y'));
		if ($is_excel == 1) 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=report_ok_bulanan_'.$m.'_'.$y.'.xls');
			$tpl=$base->_get_tpl('report_ok_bulanan_excel.html');
			
		/*	$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
			
			$tpl->assign('STYLE.CSS'	, $css);*/
		}
		else
		{
			$tpl=$base->_get_tpl('report_ok_bulanan.html');
		}
        $tpl->defineDynamicBlock('row');
                
        if (!$m) $m=date("m");
        if (!$y) $y=date("Y");
        
        $tgls = "<select name=\"m\" id=\"m\" class=\"textbox\">\r\n".dateparse::get_combo_option_month_long($m)."</select>&nbsp;-&nbsp;\r\n";
        $tgls .= "<select name=\"y\" id=\"y\" class=\"textbox\">\r\n".dateparse::get_combo_option_year($y,$y-3,$y)."</select>\r\n";
        
        $lastday = $jmlHari = date('t',mktime (0,0,0,$m,1,$y));
        $start_date = date('Y-m-d',mktime (0,0,0,$m,1,$y));
        $end_date = date('Y-m-d',mktime (0,0,0,$m,$lastday,$y));
        //$lastday = $jmlHari = cal_days_in_month(CAL_GREGORIAN, $m, $y);
        //echo "jmlHari=".$jmlHari." start_date=".$start_date." end_date=".$end_date." now=".$now." day=".$day." nextday".$nextday;
        //$lastday = date('d',mktime(0,0,0,$m+1,0,$y));echo "lastday".$lastday;
        $i=1;
        /*
        for($i==1;$i<=$lastday;$i++){			
			$tpl->assignDynamic('row', array(
				'VTGL'	=> $i,						
			));	
			$tpl->parseConcatDynamic('row');
			//$tg = $y."-".$m."-".$i;
		}
        //*/
        
        $sql = "SELECT
                	x.tgl_operasi as tgl_operasi,
                    sum(x.jml_odc_besar) as jml_odc_besar,
                    sum(x.jml_odc_sedang) as jml_odc_sedang,
                    sum(x.jml_odc_kecil) as jml_odc_kecil,
                    sum(x.jml_odc_other) as jml_odc_other,
                    sum(x.jml_odc) as jml_odc,
                    sum(x.jml_ri_khusus) as jml_ri_khusus,
                    sum(x.jml_ri_besar) as jml_ri_besar,
                    sum(x.jml_ri_sedang) as jml_ri_sedang,
                    sum(x.jml_ri_kecil) as jml_ri_kecil,
                    sum(x.jml_ri_other) as jml_ri_other,
                    sum(x.jml_ri) as jml_ri,
                    sum(x.jml_all) as jml_all
                FROM (
                  SELECT --date(a.tgl_operasi) as tgl_operasi
                       date_part('day',date(a.tgl_operasi)) as tgl_operasi
                      ,count(a.ooid) as jml_all
                      ,(CASE WHEN b.current_dept_nr = 26 THEN count(a.ooid) ELSE 0 END) as jml_odc
                      ,(CASE WHEN b.current_dept_nr = 26 AND a.or_type = 2 THEN count(a.ooid) ELSE 0 END) as jml_odc_besar
                      ,(CASE WHEN b.current_dept_nr = 26 AND a.or_type = 3 THEN count(a.ooid) ELSE 0 END) as jml_odc_sedang
                      ,(CASE WHEN b.current_dept_nr = 26 AND a.or_type = 4 THEN count(a.ooid) ELSE 0 END) as jml_odc_kecil
                      ,(CASE WHEN b.current_dept_nr = 26 AND a.or_type NOT IN (2,3,4) THEN count(a.ooid) ELSE 0 END) as jml_odc_other
                      ,(CASE WHEN b.current_dept_nr = 5 THEN count(a.ooid) ELSE 0 END) as jml_ri
                      ,(CASE WHEN b.current_dept_nr = 5 AND a.or_type = 1 THEN count(a.ooid) ELSE 0 END) as jml_ri_khusus
                      ,(CASE WHEN b.current_dept_nr = 5 AND a.or_type = 2 THEN count(a.ooid) ELSE 0 END) as jml_ri_besar
                      ,(CASE WHEN b.current_dept_nr = 5 AND a.or_type = 3 THEN count(a.ooid) ELSE 0 END) as jml_ri_sedang
                      ,(CASE WHEN b.current_dept_nr = 5 AND a.or_type = 4 THEN count(a.ooid) ELSE 0 END) as jml_ri_kecil
                      ,(CASE WHEN b.current_dept_nr = 5 AND a.or_type NOT IN (1,2,3,4) THEN count(a.ooid) ELSE 0 END) as jml_ri_other
                      ,get_department_name(b.current_dept_nr)as dept_name
                  FROM or_order a
                      , regpatient b 
                  WHERE a.regpid=b.regpid AND date(a.tgl_operasi) between date('".$start_date."') and date('".$end_date."')
                  GROUP BY date(a.tgl_operasi),a.or_type,b.current_dept_nr
                  ORDER BY date(a.tgl_operasi)
                ) x 
                GROUP BY x.tgl_operasi
                ORDER BY x.tgl_operasi";
                
        $sqlxx = " SELECT --date(a.tgl_operasi) as tgl_operasi,
                 date_part('day',date(a.tgl_operasi)) as hari,
                 count(a.ooid) as jml,
                 (
                 	CASE WHEN b.current_dept_nr = 26 THEN 'jml_odc' 
                     WHEN b.current_dept_nr = 26 AND a.or_type = 2 THEN 'jml_odc_besar' 
                     WHEN b.current_dept_nr = 26 AND a.or_type = 3 THEN 'jml_odc_sedang' 
                     WHEN b.current_dept_nr = 26 AND a.or_type = 4 THEN 'jml_odc_kecil' 
                     WHEN b.current_dept_nr = 5 THEN 'jml_ri' 
                     WHEN b.current_dept_nr = 5 AND a.or_type = 1 THEN 'jml_ri_khusus' 
                     WHEN b.current_dept_nr = 5 AND a.or_type = 2 THEN 'jml_ri_besar' 
                     WHEN b.current_dept_nr = 5 AND a.or_type = 3 THEN 'jml_ri_sedang' 
                     WHEN b.current_dept_nr = 5 AND a.or_type = 4 THEN 'jml_ri_kecil' 
                     END
                 ) as ket
                
                FROM or_order a
                    , regpatient b 
                WHERE a.regpid=b.regpid AND date(a.tgl_operasi)  between date('".$start_date."') and date('".$end_date."')
                GROUP BY date(a.tgl_operasi),a.or_type,b.current_dept_nr
                ORDER BY date(a.tgl_operasi)";
        $rs = $base->dbquery($sql);
        //echo "<pre>".$sql."</pre>";  
        
        if($rs->EOF)
    	{
    		$tpl->assign('row' , '<tr><td colspan="11" align="center"><em>'.$base->getLang('Tidak ada data').'</em></td></tr>');
    	} 
        $x = 0;
        while(!$rs->EOF) {
            $i;
            $tpl->assignDynamic('row',array(
                'VBG'=>(($i%2)==0)?'#FFFFFF':'#F5F5F5',
                'VTGL' =>  date('d F Y H:i:s',strtotime($rs->fields['tgl_operasi'])),
                
                'VODCBESAR' => $rs->fields['jml_odc_besar'],
                'VODCSEDANG'=> $rs->fields['jml_odc_sedang'],
                'VODCKECIL' => $rs->fields['jml_odc_kecil'],
                'VODCOTHER' => $rs->fields['jml_odc_other'],
                'VRIKHUSUS' => $rs->fields['jml_ri_khusus'],
                'VRIBESAR'  => $rs->fields['jml_ri_besar'],
                'VRISEDANG' => $rs->fields['jml_ri_sedang'],
                'VRIKECIL'  => $rs->fields['jml_ri_kecil'],
                'VRIOTHER'  => $rs->fields['jml_ri_other'],
                'VJPODC'    => $rs->fields['jml_odc'],
                'VJPRI'     => $rs->fields['jml_ri'],
                'VTOT'      => $rs->fields['jml_all'],
            ));
            $count_tgl += $i;
            $x++;
            $VT_ODCBESAR    += $rs->fields['jml_odc_besar'];
            $VT_ODCSEDANG   += $rs->fields['jml_odc_sedang'];	
            $VT_ODCKECIL    += $rs->fields['jml_odc_kecil'];
            $VT_ODCOTHER    += $rs->fields['jml_odc_other'];
            $VT_RIKHUSUS    += $rs->fields['jml_ri_khusus'];
            $VT_RIBESAR     += $rs->fields['jml_ri_besar'];
            $VT_RISEDANG    += $rs->fields['jml_ri_sedang'];
            $VT_RIKECIL     += $rs->fields['jml_ri_kecil'];
            $VT_RIOTHER     += $rs->fields['jml_ri_other'];
            $VT_JPODC       += $rs->fields['jml_odc'];
            $VT_JPRI        += $rs->fields['jml_ri'];
            $VT_TOT         +=  $rs->fields['jml_all'];
            
            $tpl->parseConcatDynamic('row');
            $rs->moveNext();	
  
		}
        //echo $count_tgl;
        
        /*
        $arr = array();
    	while(!$rs->EOF) {
            $arr[$rs->fields['ket']][$rs->fields['hari']] = $rs->fields['jml'];
            $jml_ri[][] = $arr[$rs->fields['tgl_operasi']][$rs->fields['jml_all']];
            echo "<pre>"; var_dump($arr);echo "</pre>";
            $rs->MoveNext();					
		}
        
        foreach ($arr as $k=>$v)
        { 
            for ($i=1; $i <= $jmlHari; $i++)
            {
                $now=date('Y-m-d');
                $day= date('Y-m-d',mktime (0,0,0,$m,$i,$y));
                $nextday=date('Y-m-d',mktime (0,0,0,$m,$i+1,$y));
                if($day > $now)
                {
                    $tpl->assignDynamic('row',array(
                        'VBG'       =>(($i%2)==0)?'#FFFFFF':'#F5F5F5',
                        'VTGL'      =>  $i,
                        'VODCBESAR' => '-',
                        'VODCSEDANG'=> '-',
                        'VODCKECIL' => '-',
                        'VRIKHUSUS' => '-',
                        'VRIBESAR'  => '-',
                        'VRISEDANG' => '-',
                        'VRIKECIL'  => '-',
                        'VJPODC'    => '-',
                        'VJPRI'     => '-',
                        'VTOT'      => '-',
                    ));
                   
                }else{
                    $tpl->assignDynamic('row',array(
                        'VBG'       =>(($i%2)==0)?'#FFFFFF':'#F5F5F5',
                        'VTGL'      =>  $i,
                        'VODCBESAR' => 'x',
                        'VODCSEDANG'=> 'x',
                        'VODCKECIL' => 'x',
                        'VRIKHUSUS' => 'x',
                        'VRIBESAR'  => 'x',
                        'VRISEDANG' => 'x',
                        'VRIKECIL'  => 'x',
                        'VJPODC'    => 'x',
                        'VJPRI'     => $v[$i],
                        'VTOT'      => 'x',
                    )); 
                }
                $tpl->parseConcatDynamic('row');
            }
             
        }//end foreach
        */
        /*
        
        
        //while (!$rs->EOF){  
            for($i==1;$i<=$jmlHari;$i++)
            {
                while(!$rs->EOF) {
                    $VTGL =  $rs->fields['tgl_operasi'];
                                
                    $VODCBESAR = $rs->fields['jml_odc_besar'];
                    $VODCSEDANG= $rs->fields['jml_odc_sedang'];
                    $VODCKECIL = $rs->fields['jml_odc_kecil'];
                    $VRIKHUSUS = $rs->fields['jml_ri_khusus'];
                    $VRIBESAR  = $rs->fields['jml_ri_besar'];
                    $VRISEDANG = $rs->fields['jml_ri_sedang'];
                    $VRIKECIL  = $rs->fields['jml_ri_kecil'];
                    $VJPODC    = $rs->fields['jml_odc'];
                    $VJPRI     = $rs->fields['jml_ri'];
                    $VTOT      = $rs->fields['jml_all'];
                    $rs->MoveNext();
                }
                if($VTGL==$i){
                    echo $i." ".$VTOT;
                }
                
                $now=date('Y-m-d');
                $day= date('Y-m-d',mktime (0,0,0,$m,$i,$y));
                $nextday=date('Y-m-d',mktime (0,0,0,$m,$i+1,$y));
                echo "jmlHari=".$jmlHari." day=".$day." now=".$now." nextday".$nextday." tgl_operasi=".$rs->fields['tgl_operasi']."<br/>";

                if($day > $now)
                {
                    $tpl->assignDynamic('row',array(
                        'VBG'       =>(($i%2)==0)?'#FFFFFF':'#F5F5F5',
                        'VTGL'      =>  $i,
                        'VODCBESAR' => '-',
                        'VODCSEDANG'=> '-',
                        'VODCKECIL' => '-',
                        'VRIKHUSUS' => '-',
                        'VRIBESAR'  => '-',
                        'VRISEDANG' => '-',
                        'VRIKECIL'  => '-',
                        'VJPODC'    => '-',
                        'VJPRI'     => '-',
                        'VTOT'      => '-',
                    ));
                }else{
                    if($VTGL==$i){
                       $tpl->assignDynamic('row',array(
                            'VBG'       =>(($i%2)==0)?'#FFFFFF':'#F5F5F5',
                            'VTGL'      =>  $i,
                            'VODCBESAR' => '-',
                            'VODCSEDANG'=> '-',
                            'VODCKECIL' => '-',
                            'VRIKHUSUS' => '-',
                            'VRIBESAR'  => '-',
                            'VRISEDANG' => '-',
                            'VRIKECIL'  => '-',
                            'VJPODC'    => '-',
                            'VJPRI'     => '-',
                            'VTOT'      => $VTOT,
                        )); 
                    }
                }
                /*
                if($rs->fields['tgl_operasi']==$day){
                     $tpl->assignDynamic('row',array(
                        'VBG'=>(($i%2)==0)?'#FFFFFF':'#F5F5F5',
                        'VTGL' =>  $i,
                        
                        'VODCBESAR' => $rs->fields['jml_odc_besar'],
                        'VODCSEDANG'=> $rs->fields['jml_odc_sedang'],
                        'VODCKECIL' => $rs->fields['jml_odc_kecil'],
                        'VRIKHUSUS' => $rs->fields['jml_ri_khusus'],
                        'VRIBESAR'  => $rs->fields['jml_ri_besar'],
                        'VRISEDANG' => $rs->fields['jml_ri_sedang'],
                        'VRIKECIL'  => $rs->fields['jml_ri_kecil'],
                        'VJPODC'    => $rs->fields['jml_odc'],
                        'VJPRI'     => $rs->fields['jml_ri'],
                        'VTOT'      => $rs->fields['jml_all'],
                    ));
                }else{
                    $tpl->assignDynamic('row',array(
                        'VBG'=>(($i%2)==0)?'#FFFFFF':'#F5F5F5',
                        'VTGL' =>  $i,
                        
                        'VODCBESAR' => '-',
                        'VODCSEDANG'=> '-',
                        'VODCKECIL' => '-',
                        'VRIKHUSUS' => '-',
                        'VRIBESAR'  => '-',
                        'VRISEDANG' => '-',
                        'VRIKECIL'  => '-',
                        'VJPODC'    => '-',
                        'VJPRI'     => '-',
                        'VTOT'      => '-',
                    ));
                //}
                }//
                $tpl->parseConcatDynamic('row');
                //$rs->movenext();
            }//end for
            //$tpl->parseConcatDynamic('row');
            //$rs->movenext();
        //}//*/
        
        //echo $x;
        $VR_ODCBESAR    = ($VT_ODCBESAR!=0)? $VT_ODCBESAR/$x : 0;
        $VR_ODCSEDANG   = ($VT_ODCSEDANG!=0)? $VT_ODCSEDANG/$x : 0;
        $VR_ODCKECIL    = ($VT_ODCKECIL!=0)? $VT_ODCKECIL/$x : 0;
        $VR_ODCOTHER    = ($VT_ODCOTHER!=0)? $VT_ODCOTHER/$x : 0;
        $VR_RIKHUSUS    = ($VT_RIKHUSUS!=0)? $VT_RIKHUSUS/$x : 0;
        $VR_RIBESAR     = ($VT_RIBESAR!=0)? $VT_RIBESAR/$x : 0;
        $VR_RISEDANG    = ($VT_RISEDANG!=0)? $VT_RISEDANG/$x : 0;
        $VR_RIKECIL     = ($VT_RIKECIL!=0)? $VT_RIKECIL/$x : 0;
        $VR_RIOTHER     = ($VT_RIOTHER!=0)? $VT_RIOTHER/$x : 0;
        $VR_JPODC       = ($VT_JPODC!=0)? $VT_JPODC/$x : 0;
        $VR_JPRI        = ($VT_JPRI!=0)? $VT_JPRI/$x : 0;
        $VR_TOT         = ($VT_TOT!=0)? $VT_TOT/$x : 0;
          
        $tpl->assign(array(
            'TITLE'         =>  $base->getLang('Laporan Jumlah Kasus dan Jenis Pelayanan Kamar Operasi Bulanan'),
			'PERIODA'		=>	$base->getLang('Perioda'),
			'Tampil'		=>	$base->getLang('Tampil'),
			'Tutup'			=>	$base->getLang('Tutup'), 
			'SAVE_TO_EXCEL'	=>	$save_to_excel,
			'ADM DATE'      =>	$base->getLang('ADDMIT DATE'),
            'tanggal'       =>  $base->getLang('Tanggal'),
            'jml_kasus'     =>  $base->getLang('Jumlah Kasus'),
            'jml_pelayanan' =>  $base->getLang('Jumlah Pelayanan'),
            'total'         =>  $base->getLang('Total'),
            'ranap'         =>  $base->getLang('Rawat Inap'),
            'besar'         =>  $base->getLang('Besar'),
            'sedang'        =>  $base->getLang('Sedang'),
            'kecil'         =>  $base->getLang('Kecil'),
            'khusus'        =>  $base->getLang('Khusus'), 
            'rata-rata'     =>  $base->getLang('Rata-rata'),
            'other'         =>  $base->getLang('Lainnya'),
            'CB_BLN'        =>  $tgls,
            'TAMPIL'        =>  $base->getLang('Tampil'), 
            'SID'           =>  MYSID,
            'PERIODE'       => 'Periode : '.$m." - ".$y,
            
            //total dan rata-rata
            'VT_ODCBESAR'   => $VT_ODCBESAR,
            'VT_ODCSEDANG'  => $VT_ODCSEDANG,
            'VT_ODCKECIL'   => $VT_ODCKECIL,
            'VT_ODCOTHER'   => $VT_ODCOTHER,
            'VT_RIKHUSUS'   => $VT_RIKHUSUS,
            'VT_RIBESAR'    => $VT_RIBESAR,
            'VT_RISEDANG'   => $VT_RISEDANG,
            'VT_RIKECIL'    => $VT_RIKECIL,
            'VT_RIOTHER'    => $VT_RIOTHER,
            'VT_JPODC'      => $VT_JPODC,
            'VT_JPRI'       => $VT_JPRI,
            'VT_TOT'        => $VT_TOT,
            
            'VR_ODCBESAR'   => round($VR_ODCBESAR,2),
            'VR_ODCSEDANG'  => round($VR_ODCSEDANG,2),
            'VR_ODCKECIL'   => round($VR_ODCKECIL,2),
            'VR_ODCOTHER'   => round($VR_ODCOTHER,2),
            'VR_RIKHUSUS'   => round($VR_RIKHUSUS,2),
            'VR_RIBESAR'    => round($VR_RIBESAR,2),
            'VR_RISEDANG'   => round($VR_RISEDANG,2),
            'VR_RIKECIL'    => round($VR_RIKECIL,2),
            'VR_RIOTHER'    => round($VR_RIOTHER,2),
            'VR_JPODC'      => round($VR_JPODC,2),
            'VR_JPRI'       => round($VR_JPRI,2),
            'VR_TOT'        => round($VR_TOT,2),
		));
        $this->tpl = $tpl;
 	}/*}}}*/ 

	function sub_report_ok_bulanan($base)/*{{{*/
  	{
  	    $is_excel = $this->get_var('is_excel');
        $dt = new dateparse;
        $m=$this->get_var('m',date('m'));
        $y=$this->get_var('y',date('Y'));
	$yy  = $this->get_var('yy',date('Y'));//cv 010415
		$rep = $this->get_var('rep');
		if ($is_excel == 1) 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=report_ok_bulanan_'.$m.'_'.$y.'.xls');
			$tpl=$base->_get_tpl('report_ok_bulanan_excel.html');
			
		/*	$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
			
			$tpl->assign('STYLE.CSS'	, $css);*/
		}
		else
		{
			$tpl=$base->_get_tpl('report_ok_bulanan.html');
		}
        $tpl->defineDynamicBlock('row');
                
        if (!$m) $m=date("m");
        if (!$y) $y=date("Y");
        
        $tgls = "<select name=\"m\" id=\"m\" class=\"textbox\" id=\"m\">\r\n".dateparse::get_combo_option_month_long($m)."</select>&nbsp;-&nbsp;\r\n";
        $tgls .= "<select name=\"y\" id=\"y\" class=\"textbox\" id=\"y\">\r\n".dateparse::get_combo_option_year($y,$y-3,$y)."</select>\r\n";

	$tanggil = "<select name=\"yy\" id=\"yy\" class=\"textbox\" id=\"yy\">\r\n".dateparse::get_combo_option_year($yy,date('Y')-3,date('Y')+3)."</select>\r\n";//cv 010415
        
        $lastday = $jmlHari = date('t',mktime (0,0,0,$m,1,$y));
        $start_date = date('Y-m-d',mktime (0,0,0,$m,1,$y));
        $end_date = date('Y-m-d',mktime (0,0,0,$m,$lastday,$y));
        //$lastday = $jmlHari = cal_days_in_month(CAL_GREGORIAN, $m, $y);
        //echo "jmlHari=".$jmlHari." start_date=".$start_date." end_date=".$end_date." now=".$now." day=".$day." nextday".$nextday;
        //$lastday = date('d',mktime(0,0,0,$m+1,0,$y));echo "lastday".$lastday;
        $i=1;
        /*
        for($i==1;$i<=$lastday;$i++){			
			$tpl->assignDynamic('row', array(
				'VTGL'	=> $i,						
			));	
			$tpl->parseConcatDynamic('row');
			//$tg = $y."-".$m."-".$i;
		}
        //*/


    $addsql = "";

    if($this->get_var('tipe_rawat')!='')
    {
      $addsql .= " AND b.is_inpatient = '".$this->get_var('tipe_rawat')."'";
    }


    if($this->get_var('jenis_operasi') != '-99')
    {
      $addsql .= " AND (SELECT count(x.*) FROM or_tindakan x where x.otdkid in (select y.otdkid from or_order_tdk y where y.ooid = a.ooid) and x.orjid = '".$this->get_var('jenis_operasi')."') > 0";
    }

    if($this->get_var('tindakan_ok')!= '0')
    {
      $addsql .= " AND (SELECT count(p.*) FROM or_order_tdk p where p.ooid = a.ooid and p.otdkid = '".$this->get_var('tindakan_ok')."') > 0";
    }
        
		if($rep=='yearly'){
            //data
            
            //if($_SESSION['userdata']->pid=='1'){ echo '<pre>'.$sql.'</pre>';}
            
            
            //-------- bulannya ----------//
            $tpl->defineDynamicBlock(array('bln','trow'));
            $bulan=array("","Jan","Feb","Mar","Apr","May","Jun","Jul","Aug","Sep","Oct","Nov","Dec");//var_dump($bulan);
            $jml = count($bulan);
			//echo $jml;
            $i=1;
            for($i==1;$i<$jml;$i++){
				
				$lastday = $jmlHari = date('t',mktime (0,0,0,$i,1,$yy));
        		$start_date = date('Y-m-d',mktime (0,0,0,$i,1,$yy));
        		$end_date = date('Y-m-d',mktime (0,0,0,$i,$lastday,$yy));
				$sql = "SELECT
						--x.tgl_operasi as tgl_operasi,
						sum(x.jml_odc_besar) as jml_odc_besar,
						sum(x.jml_odc_sedang) as jml_odc_sedang,
						sum(x.jml_odc_kecil) as jml_odc_kecil,
						sum(x.jml_odc_other) as jml_odc_other,
						sum(x.jml_odc) as jml_odc,
						sum(x.jml_ri_khusus) as jml_ri_khusus,
						sum(x.jml_ri_besar) as jml_ri_besar,
						sum(x.jml_ri_sedang) as jml_ri_sedang,
						sum(x.jml_ri_kecil) as jml_ri_kecil,
						sum(x.jml_ri_other) as jml_ri_other,
						sum(x.jml_ri) as jml_ri,
						sum(x.jml_all) as jml_all
					FROM (
					  SELECT --date(a.tgl_operasi) as tgl_operasi
						  -- date_part('day',date(a.tgl_operasi)) as tgl_operasi
						  count(a.ooid) as jml_all
						  ,(CASE WHEN b.current_dept_nr = 26 THEN count(a.ooid) ELSE 0 END) as jml_odc
						  ,(CASE WHEN b.current_dept_nr = 26 AND a.or_type = 2 THEN count(a.ooid) ELSE 0 END) as jml_odc_besar
						  ,(CASE WHEN b.current_dept_nr = 26 AND a.or_type = 3 THEN count(a.ooid) ELSE 0 END) as jml_odc_sedang
						  ,(CASE WHEN b.current_dept_nr = 26 AND a.or_type = 4 THEN count(a.ooid) ELSE 0 END) as jml_odc_kecil
						  ,(CASE WHEN b.current_dept_nr = 26 AND a.or_type NOT IN (2,3,4) THEN count(a.ooid) ELSE 0 END) as jml_odc_other
						  ,(CASE WHEN b.current_dept_nr = 5 THEN count(a.ooid) ELSE 0 END) as jml_ri
						  ,(CASE WHEN b.current_dept_nr = 5 AND a.or_type = 1 THEN count(a.ooid) ELSE 0 END) as jml_ri_khusus
						  ,(CASE WHEN b.current_dept_nr = 5 AND a.or_type = 2 THEN count(a.ooid) ELSE 0 END) as jml_ri_besar
						  ,(CASE WHEN b.current_dept_nr = 5 AND a.or_type = 3 THEN count(a.ooid) ELSE 0 END) as jml_ri_sedang
						  ,(CASE WHEN b.current_dept_nr = 5 AND a.or_type = 4 THEN count(a.ooid) ELSE 0 END) as jml_ri_kecil
						  ,(CASE WHEN b.current_dept_nr = 5 AND a.or_type NOT IN (1,2,3,4) THEN count(a.ooid) ELSE 0 END) as jml_ri_other
						  ,get_department_name(b.current_dept_nr)as dept_name
					  FROM or_order a
						  , regpatient b 
					  WHERE a.regpid=b.regpid AND date(a.tgl_operasi) between date('".$start_date."') and date('".$end_date."')
            $addsql
					  GROUP BY a.or_type,b.current_dept_nr
					  
					) x 
					"	;
                $rs = $base->dbquery($sql);
				//echo "<pre>$sql<pre>";
    			$tpl->assignDynamic('row', array(
    				'VTGL'	=> $bulan[$i],	
					'VODCBESAR' => $rs->fields['jml_odc_besar'],
					'VODCSEDANG'=> $rs->fields['jml_odc_sedang'],
					'VODCKECIL' => $rs->fields['jml_odc_kecil'],
					'VODCOTHER' => $rs->fields['jml_odc_other'],
					'VRIKHUSUS' => $rs->fields['jml_ri_khusus'],
					'VRIBESAR'  => $rs->fields['jml_ri_besar'],
					'VRISEDANG' => $rs->fields['jml_ri_sedang'],
					'VRIKECIL'  => $rs->fields['jml_ri_kecil'],
					'VRIOTHER'  => $rs->fields['jml_ri_other'],
					'VJPODC'    => $rs->fields['jml_odc'],
					'VJPRI'     => $rs->fields['jml_ri'],
					'VTOT'      => $rs->fields['jml_all'],					
    			));	
				
				$count_tgl += $i;
				$x++;
				$VT_ODCBESAR    += $rs->fields['jml_odc_besar'];
				$VT_ODCSEDANG   += $rs->fields['jml_odc_sedang'];	
				$VT_ODCKECIL    += $rs->fields['jml_odc_kecil'];
				$VT_ODCOTHER    += $rs->fields['jml_odc_other'];
				$VT_RIKHUSUS    += $rs->fields['jml_ri_khusus'];
				$VT_RIBESAR     += $rs->fields['jml_ri_besar'];
				$VT_RISEDANG    += $rs->fields['jml_ri_sedang'];
				$VT_RIKECIL     += $rs->fields['jml_ri_kecil'];
				$VT_RIOTHER     += $rs->fields['jml_ri_other'];
				$VT_JPODC       += $rs->fields['jml_odc'];
				$VT_JPRI        += $rs->fields['jml_ri'];
				$VT_TOT         +=  $rs->fields['jml_all'];
				
    			$tpl->parseConcatDynamic('row');
    		}
            
            
            
		}else{
		
			$sql = "SELECT
						x.tgl_operasi as tgl_operasi,
						sum(x.jml_odc_besar) as jml_odc_besar,
						sum(x.jml_odc_sedang) as jml_odc_sedang,
						sum(x.jml_odc_kecil) as jml_odc_kecil,
						sum(x.jml_odc_other) as jml_odc_other,
						sum(x.jml_odc) as jml_odc,
						sum(x.jml_ri_khusus) as jml_ri_khusus,
						sum(x.jml_ri_besar) as jml_ri_besar,
						sum(x.jml_ri_sedang) as jml_ri_sedang,
						sum(x.jml_ri_kecil) as jml_ri_kecil,
						sum(x.jml_ri_other) as jml_ri_other,
						sum(x.jml_ri) as jml_ri,
						sum(x.jml_all) as jml_all
					FROM (
					  SELECT --date(a.tgl_operasi) as tgl_operasi
						   date_part('day',date(a.tgl_operasi)) as tgl_operasi
						  ,count(a.ooid) as jml_all
						  ,(CASE WHEN b.current_dept_nr = 26 THEN count(a.ooid) ELSE 0 END) as jml_odc
						  ,(CASE WHEN b.current_dept_nr = 26 AND a.or_type = 2 THEN count(a.ooid) ELSE 0 END) as jml_odc_besar
						  ,(CASE WHEN b.current_dept_nr = 26 AND a.or_type = 3 THEN count(a.ooid) ELSE 0 END) as jml_odc_sedang
						  ,(CASE WHEN b.current_dept_nr = 26 AND a.or_type = 4 THEN count(a.ooid) ELSE 0 END) as jml_odc_kecil
						  ,(CASE WHEN b.current_dept_nr = 26 AND a.or_type NOT IN (2,3,4) THEN count(a.ooid) ELSE 0 END) as jml_odc_other
						  ,(CASE WHEN b.current_dept_nr = 5 THEN count(a.ooid) ELSE 0 END) as jml_ri
						  ,(CASE WHEN b.current_dept_nr = 5 AND a.or_type = 1 THEN count(a.ooid) ELSE 0 END) as jml_ri_khusus
						  ,(CASE WHEN b.current_dept_nr = 5 AND a.or_type = 2 THEN count(a.ooid) ELSE 0 END) as jml_ri_besar
						  ,(CASE WHEN b.current_dept_nr = 5 AND a.or_type = 3 THEN count(a.ooid) ELSE 0 END) as jml_ri_sedang
						  ,(CASE WHEN b.current_dept_nr = 5 AND a.or_type = 4 THEN count(a.ooid) ELSE 0 END) as jml_ri_kecil
						  ,(CASE WHEN b.current_dept_nr = 5 AND a.or_type NOT IN (1,2,3,4) THEN count(a.ooid) ELSE 0 END) as jml_ri_other
						  ,get_department_name(b.current_dept_nr)as dept_name
					  FROM or_order a
						  , regpatient b 
					  WHERE a.regpid=b.regpid AND date(a.tgl_operasi) between date('".$start_date."') and date('".$end_date."')
            $addsql
					  GROUP BY date(a.tgl_operasi),a.or_type,b.current_dept_nr
					  ORDER BY date(a.tgl_operasi)
					) x 
					GROUP BY x.tgl_operasi
					ORDER BY x.tgl_operasi";
					
			$sqlxx = " SELECT --date(a.tgl_operasi) as tgl_operasi,
					 date_part('day',date(a.tgl_operasi)) as hari,
					 count(a.ooid) as jml,
					 (
						CASE WHEN b.current_dept_nr = 26 THEN 'jml_odc' 
						 WHEN b.current_dept_nr = 26 AND a.or_type = 2 THEN 'jml_odc_besar' 
						 WHEN b.current_dept_nr = 26 AND a.or_type = 3 THEN 'jml_odc_sedang' 
						 WHEN b.current_dept_nr = 26 AND a.or_type = 4 THEN 'jml_odc_kecil' 
						 WHEN b.current_dept_nr = 5 THEN 'jml_ri' 
						 WHEN b.current_dept_nr = 5 AND a.or_type = 1 THEN 'jml_ri_khusus' 
						 WHEN b.current_dept_nr = 5 AND a.or_type = 2 THEN 'jml_ri_besar' 
						 WHEN b.current_dept_nr = 5 AND a.or_type = 3 THEN 'jml_ri_sedang' 
						 WHEN b.current_dept_nr = 5 AND a.or_type = 4 THEN 'jml_ri_kecil' 
						 END
					 ) as ket
					
					FROM or_order a
						, regpatient b 
					WHERE a.regpid=b.regpid AND date(a.tgl_operasi)  between date('".$start_date."') and date('".$end_date."')
					GROUP BY date(a.tgl_operasi),a.or_type,b.current_dept_nr
					ORDER BY date(a.tgl_operasi)";
			$rs = $base->dbquery($sql);
			//echo "<pre>".$sql."</pre>";  
			
			if($rs->EOF)
			{
				$tpl->assign('row' , '<tr><td colspan="11" align="center"><em>'.$base->getLang('Tidak ada data').'</em></td></tr>');
			} 
			$x = 0;
			while(!$rs->EOF) {
				$i;
				$tpl->assignDynamic('row',array(
					'VBG'=>(($i%2)==0)?'#FFFFFF':'#F5F5F5',
					'VTGL' =>  $rs->fields['tgl_operasi'],
					
					'VODCBESAR' => $rs->fields['jml_odc_besar'],
					'VODCSEDANG'=> $rs->fields['jml_odc_sedang'],
					'VODCKECIL' => $rs->fields['jml_odc_kecil'],
					'VODCOTHER' => $rs->fields['jml_odc_other'],
					'VRIKHUSUS' => $rs->fields['jml_ri_khusus'],
					'VRIBESAR'  => $rs->fields['jml_ri_besar'],
					'VRISEDANG' => $rs->fields['jml_ri_sedang'],
					'VRIKECIL'  => $rs->fields['jml_ri_kecil'],
					'VRIOTHER'  => $rs->fields['jml_ri_other'],
					'VJPODC'    => $rs->fields['jml_odc'],
					'VJPRI'     => $rs->fields['jml_ri'],
					'VTOT'      => $rs->fields['jml_all'],
				));
				$count_tgl += $i;
				$x++;
				$VT_ODCBESAR    += $rs->fields['jml_odc_besar'];
				$VT_ODCSEDANG   += $rs->fields['jml_odc_sedang'];	
				$VT_ODCKECIL    += $rs->fields['jml_odc_kecil'];
				$VT_ODCOTHER    += $rs->fields['jml_odc_other'];
				$VT_RIKHUSUS    += $rs->fields['jml_ri_khusus'];
				$VT_RIBESAR     += $rs->fields['jml_ri_besar'];
				$VT_RISEDANG    += $rs->fields['jml_ri_sedang'];
				$VT_RIKECIL     += $rs->fields['jml_ri_kecil'];
				$VT_RIOTHER     += $rs->fields['jml_ri_other'];
				$VT_JPODC       += $rs->fields['jml_odc'];
				$VT_JPRI        += $rs->fields['jml_ri'];
				$VT_TOT         +=  $rs->fields['jml_all'];
				
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();	
	  
			}
		}
        //echo $count_tgl;
        
        /*
        $arr = array();
    	while(!$rs->EOF) {
            $arr[$rs->fields['ket']][$rs->fields['hari']] = $rs->fields['jml'];
            $jml_ri[][] = $arr[$rs->fields['tgl_operasi']][$rs->fields['jml_all']];
            echo "<pre>"; var_dump($arr);echo "</pre>";
            $rs->MoveNext();					
		}
        
        foreach ($arr as $k=>$v)
        { 
            for ($i=1; $i <= $jmlHari; $i++)
            {
                $now=date('Y-m-d');
                $day= date('Y-m-d',mktime (0,0,0,$m,$i,$y));
                $nextday=date('Y-m-d',mktime (0,0,0,$m,$i+1,$y));
                if($day > $now)
                {
                    $tpl->assignDynamic('row',array(
                        'VBG'       =>(($i%2)==0)?'#FFFFFF':'#F5F5F5',
                        'VTGL'      =>  $i,
                        'VODCBESAR' => '-',
                        'VODCSEDANG'=> '-',
                        'VODCKECIL' => '-',
                        'VRIKHUSUS' => '-',
                        'VRIBESAR'  => '-',
                        'VRISEDANG' => '-',
                        'VRIKECIL'  => '-',
                        'VJPODC'    => '-',
                        'VJPRI'     => '-',
                        'VTOT'      => '-',
                    ));
                   
                }else{
                    $tpl->assignDynamic('row',array(
                        'VBG'       =>(($i%2)==0)?'#FFFFFF':'#F5F5F5',
                        'VTGL'      =>  $i,
                        'VODCBESAR' => 'x',
                        'VODCSEDANG'=> 'x',
                        'VODCKECIL' => 'x',
                        'VRIKHUSUS' => 'x',
                        'VRIBESAR'  => 'x',
                        'VRISEDANG' => 'x',
                        'VRIKECIL'  => 'x',
                        'VJPODC'    => 'x',
                        'VJPRI'     => $v[$i],
                        'VTOT'      => 'x',
                    )); 
                }
                $tpl->parseConcatDynamic('row');
            }
             
        }//end foreach
        */
        /*
        
        
        //while (!$rs->EOF){  
            for($i==1;$i<=$jmlHari;$i++)
            {
                while(!$rs->EOF) {
                    $VTGL =  $rs->fields['tgl_operasi'];
                                
                    $VODCBESAR = $rs->fields['jml_odc_besar'];
                    $VODCSEDANG= $rs->fields['jml_odc_sedang'];
                    $VODCKECIL = $rs->fields['jml_odc_kecil'];
                    $VRIKHUSUS = $rs->fields['jml_ri_khusus'];
                    $VRIBESAR  = $rs->fields['jml_ri_besar'];
                    $VRISEDANG = $rs->fields['jml_ri_sedang'];
                    $VRIKECIL  = $rs->fields['jml_ri_kecil'];
                    $VJPODC    = $rs->fields['jml_odc'];
                    $VJPRI     = $rs->fields['jml_ri'];
                    $VTOT      = $rs->fields['jml_all'];
                    $rs->MoveNext();
                }
                if($VTGL==$i){
                    echo $i." ".$VTOT;
                }
                
                $now=date('Y-m-d');
                $day= date('Y-m-d',mktime (0,0,0,$m,$i,$y));
                $nextday=date('Y-m-d',mktime (0,0,0,$m,$i+1,$y));
                echo "jmlHari=".$jmlHari." day=".$day." now=".$now." nextday".$nextday." tgl_operasi=".$rs->fields['tgl_operasi']."<br/>";

                if($day > $now)
                {
                    $tpl->assignDynamic('row',array(
                        'VBG'       =>(($i%2)==0)?'#FFFFFF':'#F5F5F5',
                        'VTGL'      =>  $i,
                        'VODCBESAR' => '-',
                        'VODCSEDANG'=> '-',
                        'VODCKECIL' => '-',
                        'VRIKHUSUS' => '-',
                        'VRIBESAR'  => '-',
                        'VRISEDANG' => '-',
                        'VRIKECIL'  => '-',
                        'VJPODC'    => '-',
                        'VJPRI'     => '-',
                        'VTOT'      => '-',
                    ));
                }else{
                    if($VTGL==$i){
                       $tpl->assignDynamic('row',array(
                            'VBG'       =>(($i%2)==0)?'#FFFFFF':'#F5F5F5',
                            'VTGL'      =>  $i,
                            'VODCBESAR' => '-',
                            'VODCSEDANG'=> '-',
                            'VODCKECIL' => '-',
                            'VRIKHUSUS' => '-',
                            'VRIBESAR'  => '-',
                            'VRISEDANG' => '-',
                            'VRIKECIL'  => '-',
                            'VJPODC'    => '-',
                            'VJPRI'     => '-',
                            'VTOT'      => $VTOT,
                        )); 
                    }
                }
                /*
                if($rs->fields['tgl_operasi']==$day){
                     $tpl->assignDynamic('row',array(
                        'VBG'=>(($i%2)==0)?'#FFFFFF':'#F5F5F5',
                        'VTGL' =>  $i,
                        
                        'VODCBESAR' => $rs->fields['jml_odc_besar'],
                        'VODCSEDANG'=> $rs->fields['jml_odc_sedang'],
                        'VODCKECIL' => $rs->fields['jml_odc_kecil'],
                        'VRIKHUSUS' => $rs->fields['jml_ri_khusus'],
                        'VRIBESAR'  => $rs->fields['jml_ri_besar'],
                        'VRISEDANG' => $rs->fields['jml_ri_sedang'],
                        'VRIKECIL'  => $rs->fields['jml_ri_kecil'],
                        'VJPODC'    => $rs->fields['jml_odc'],
                        'VJPRI'     => $rs->fields['jml_ri'],
                        'VTOT'      => $rs->fields['jml_all'],
                    ));
                }else{
                    $tpl->assignDynamic('row',array(
                        'VBG'=>(($i%2)==0)?'#FFFFFF':'#F5F5F5',
                        'VTGL' =>  $i,
                        
                        'VODCBESAR' => '-',
                        'VODCSEDANG'=> '-',
                        'VODCKECIL' => '-',
                        'VRIKHUSUS' => '-',
                        'VRIBESAR'  => '-',
                        'VRISEDANG' => '-',
                        'VRIKECIL'  => '-',
                        'VJPODC'    => '-',
                        'VJPRI'     => '-',
                        'VTOT'      => '-',
                    ));
                //}
                }//
                $tpl->parseConcatDynamic('row');
                //$rs->movenext();
            }//end for
            //$tpl->parseConcatDynamic('row');
            //$rs->movenext();
        //}//*/
        
        //echo $x;
        $VR_ODCBESAR    = ($VT_ODCBESAR!=0)? $VT_ODCBESAR/$x : 0;
        $VR_ODCSEDANG   = ($VT_ODCSEDANG!=0)? $VT_ODCSEDANG/$x : 0;
        $VR_ODCKECIL    = ($VT_ODCKECIL!=0)? $VT_ODCKECIL/$x : 0;
        $VR_ODCOTHER    = ($VT_ODCOTHER!=0)? $VT_ODCOTHER/$x : 0;
        $VR_RIKHUSUS    = ($VT_RIKHUSUS!=0)? $VT_RIKHUSUS/$x : 0;
        $VR_RIBESAR     = ($VT_RIBESAR!=0)? $VT_RIBESAR/$x : 0;
        $VR_RISEDANG    = ($VT_RISEDANG!=0)? $VT_RISEDANG/$x : 0;
        $VR_RIKECIL     = ($VT_RIKECIL!=0)? $VT_RIKECIL/$x : 0;
        $VR_RIOTHER     = ($VT_RIOTHER!=0)? $VT_RIOTHER/$x : 0;
        $VR_JPODC       = ($VT_JPODC!=0)? $VT_JPODC/$x : 0;
        $VR_JPRI        = ($VT_JPRI!=0)? $VT_JPRI/$x : 0;
        $VR_TOT         = ($VT_TOT!=0)? $VT_TOT/$x : 0;
		
		$dp  = new dateparse;
    	$yy  = $this->get_var('yy',date('Y'));
    	$tanggil = "<select name=\"yy\" id=\"yy\" class=\"textbox\" id=\"yy\">\r\n".dateparse::get_combo_option_year($yy,date('Y')-3,date('Y')+3)."</select>\r\n";
		
		if($rep=='yearly'){
			$chk1 = '';
			$chk2 = 'checked';
			$title = 'Tahunan';
			$tanggal = 'Bulan';
			$vbulan = 'none';
			$vtahun = '';
			$rep_id = 'yearly';
		}else{
			$chk1 = 'checked';
			$chk2 = '';
			$title = 'Bulanan';
			$tanggal = 'Tanggal';
			$vbulan = '';
			$vtahun = 'none';
			$rep_id = 'daily';
		}
          

     # S: COMBO RAWAT

    $sq_r = "SELECT 'ALL' as name,'' as id UNION ALL
             SELECT 'RAWAT INAP' as name,'t' as id UNION ALL
             SELECT 'RAWAT JALAN' as name,'f' as id";
    $rq   = $base->dbQuery($sq_r);
    $combo_rawat = $rq->getMenu2('tipe_rawat',$this->get_var('tipe_rawat'),false,false,0,"class='textbox'");

    # E: COMBO RAWAT

    # S: COMBO JENIS
    $sq_j = "SELECT 'ALL' as nama,'-99' as id UNION ALL
             SELECT nama as nama,orjid as id FROM or_jenis ORDER by id";
    $rj   = $base->dbQuery($sq_j);
    $combo_jenis = $rj->getMenu2('jenis_operasi',$this->get_var('jenis_operasi'),false,false,0,"class='textbox' onchange='get_tdk(this);' id='jenis_operasi'");

    # E: COMBO JENIS

    # S: COMBO TINDAKAN
    if($this->get_var('jenis_operasi')=='-99' || $this->get_vaR('jenis_operasi')=='')
    {

    }
    else
    {
       $sq_t = "SELECT 'ALL' as name,'0' as id UNION ALL
              SELECT tdkname as name,otdkid as id FROM or_tindakan WHERE orjid = '".$this->get_var('jenis_operasi')."' order by id";
      $rt  = $base->dbQuery($sq_t);      
      $combo_tindakan = $rt->getMenu2('tindakan_ok',$this->get_var('tindakan_ok'),false,false,0,"class='textbox'");

    }

    # E: COMBO TINDAKAN



        $tpl->assign(array(
            'TITLE'         =>  $base->getLang("Laporan $title Kamar Operasi"),
             'COMBO_RAWAT' => $combo_rawat,
            'COMBO_JENIS'=> $combo_jenis,
            'COMBO_TINDAKAN'=> $combo_tindakan,
			'PERIODA'		=>	$base->getLang('Perioda'),
			'Tampil'		=>	$base->getLang('Tampil'),
			'Tutup'			=>	$base->getLang('Tutup'), 
			'SAVE_TO_EXCEL'	=>	$save_to_excel,
			'ADM DATE'      =>	$base->getLang('ADDMIT DATE'),
            'tanggal'       =>  $tanggal,
            'jml_kasus'     =>  $base->getLang('Jumlah Kasus'),
            'jml_pelayanan' =>  $base->getLang('Jumlah Pelayanan'),
            'total'         =>  $base->getLang('Total'),
            'ranap'         =>  $base->getLang('Rawat Inap'),
            'besar'         =>  $base->getLang('Besar'),
            'sedang'        =>  $base->getLang('Sedang'),
            'kecil'         =>  $base->getLang('Kecil'),
            'khusus'        =>  $base->getLang('Khusus'), 
            'rata-rata'     =>  $base->getLang('Rata-rata'),
            'other'         =>  $base->getLang('Lainnya'),
            'CB_BLN'        =>  $tgls,
            'TAMPIL'        =>  $base->getLang('Tampil'), 
            'SID'           =>  MYSID,
            'PERIODE'       => ($rep=='yearly')? 'Periode '.$title.' : '.$yy : 'Periode '.$title.' : '.$m.' - '.$y,
			'Harian'		=>	$base->getLang('Bulanan'),
			'Tahunan'		=>	$base->getLang('Tahunan'),
			'Tipe_Report'	=>	$base->getLang('Tipe Report'),
            
            //total dan rata-rata
            'VT_ODCBESAR'   => $VT_ODCBESAR,
            'VT_ODCSEDANG'  => $VT_ODCSEDANG,
            'VT_ODCKECIL'   => $VT_ODCKECIL,
            'VT_ODCOTHER'   => $VT_ODCOTHER,
            'VT_RIKHUSUS'   => $VT_RIKHUSUS,
            'VT_RIBESAR'    => $VT_RIBESAR,
            'VT_RISEDANG'   => $VT_RISEDANG,
            'VT_RIKECIL'    => $VT_RIKECIL,
            'VT_RIOTHER'    => $VT_RIOTHER,
            'VT_JPODC'      => $VT_JPODC,
            'VT_JPRI'       => $VT_JPRI,
            'VT_TOT'        => $VT_TOT,
            
            'VR_ODCBESAR'   => round($VR_ODCBESAR,2),
            'VR_ODCSEDANG'  => round($VR_ODCSEDANG,2),
            'VR_ODCKECIL'   => round($VR_ODCKECIL,2),
            'VR_ODCOTHER'   => round($VR_ODCOTHER,2),
            'VR_RIKHUSUS'   => round($VR_RIKHUSUS,2),
            'VR_RIBESAR'    => round($VR_RIBESAR,2),
            'VR_RISEDANG'   => round($VR_RISEDANG,2),
            'VR_RIKECIL'    => round($VR_RIKECIL,2),
            'VR_RIOTHER'    => round($VR_RIOTHER,2),
            'VR_JPODC'      => round($VR_JPODC,2),
            'VR_JPRI'       => round($VR_JPRI,2),
            'VR_TOT'        => round($VR_TOT,2),
			
			'YY'			=>	$tanggil,
			'CHK1'			=>	$chk1,
			'CHK2'			=>	$chk2,
			'VBULAN'		=>	$vbulan,
			'VTAHUN'		=>	$vtahun,
			'vrep_id'		=>	$rep_id,
		));
        $this->tpl = $tpl;
 	}/*}}}*/ 

    function sub_get_tdk($base)/*{{{*/
    {
      $orjid = $this->get_var('orjid');
      


      $sql = "SELECT 'ALL' as name,'0' as id UNION ALL
              SELECT tdkname as name,otdkid as id FROM or_tindakan WHERE orjid = '".$orjid."' order by id";
      $rs  = $base->dbQuery($sql);
      $combo = $rs->getMenu2('tindakan_ok',$this->get_var('otdkid'),false,false,0,"class='textbox'");
      if($orjid == '-99')
      {
        $combo= '';
      }

      die($combo);
    }/*}}}*/

    function sub_daily_report($base)/*{{{*/
  {
    $type = $this->get_var('type','Daily');
    $prn = $this->get_var('prn');
    $tpl = $base->_get_tpl('ok_daily_report.html');
    if($prn=='xls') {
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename=vk_daily_report.xls');
      if($type=='Daily') $tpl = $base->_get_tpl('ok_daily_report_xls.html');
      else $tpl = $base->_get_tpl('ok_monthly_report_xls.html');
    }
    else $tpl = $base->_get_tpl('ok_daily_report.html');
    $tpl->defineDynamicBlock(array('head_d','head_w','foot_d','foot_w'));
    $tpl0 =& $tpl->defineDynamicBlock('row_head');
    $tpl1 =& $tpl0->defineDynamicBlock('row');
    $tpl2 =& $tpl1->defineDynamicBlock('row_d');
    $tplw =& $tpl1->defineDynamicBlock('row_w');
    $dp = new dateparse;

    // s: filter
    $m = $this->get_var('m');    
    if ($m) $y = $this->get_var('y');
    if (!$m) $m = date("m");    
    if (!$y) $y = date("Y");
    $ifirm_id = $this->get_var('ifirm_id');

    $sqlf = "SELECT 'UMUM' AS ifirm_name, -1 AS ifirm_id UNION ALL
            SELECT ifirm_name, ifirm_id FROM insurance_firm ORDER BY ifirm_name";
    $rsf = $base->dbQuery($sqlf);

    $tpl->Assign(array(
      'sid' => MYSID,
      'cbm' => $dp->get_combo_option_month_long($m),
      'cby' => $dp->get_combo_option_year($y,date('Y')-3,date('Y')),
      'cbfirm' => $rsf->getMenu2('ifirm_id', $ifirm_id, true, false, 0, 'class="textbox" id="ifirm_id"'),
      'Tanggal' => $type=='Daily' ? $base->getLang('Tanggal') : $base->getLang('Bulan'),
      'selected_daily' => $type=='Daily' ? 'selected' : '',
      'selected_monthly' => $type=='Daily' ? '' : 'selected',
      'type_report' => $type,
    ));
    // e: filter
    
    $m = str_pad($m, 2, "0", STR_PAD_LEFT);   
    $ifirm_id = $this->get_var('ifirm_id');

    $addsql = "";
    $addsql .= $ifirm_id > 0 ? " AND ad.ifirm_id = {$ifirm_id}" : "";

    if($type=='Daily')
    {      
      $sql = "SELECT d.did as id_group, d.name_formal as name_group, 
                  c.otid as id, c.ortype_name as name,
                  TO_CHAR(b.tgl_tindakan, 'DD') as day, COUNT(c.otid) as count     
              FROM or_order a
                  JOIN or_order_tdk b ON b.ooid = a.ooid
                  JOIN or_type c on c.otid = b.or_type
                  JOIN regpatient ad ON ad.regpid = a.regpid
                  JOIN department d on d.did = ad.current_dept_nr
              where ad.current_dept_nr IN (5, 26) AND TO_CHAR(b.tgl_tindakan,'MM') = '{$m}' AND TO_CHAR(b.tgl_tindakan,'YYYY') = '{$y}'
                     {$addsql}
              GROUP BY d.did, d.name_formal, c.otid, c.ortype_name, TO_CHAR(b.tgl_tindakan, 'DD')
              ORDER BY TO_CHAR(b.tgl_tindakan, 'DD'), d.did, d.name_formal, c.otid, c.ortype_name";
      $rs = $base->dbquery($sql);     

      $number_of_days = date('d', mktime(0,0,0,$m+1,0,$y));
      $display_daily = '';
    } // e: Daily
    else
    {
      $sql = "SELECT d.did as id_group, d.name_formal as name_group, 
                  c.otid as id, c.ortype_name as name,
                  TO_CHAR(b.tgl_tindakan, 'MM') as day, COUNT(c.otid) as count     
              FROM or_order a
                  JOIN or_order_tdk b ON b.ooid = a.ooid
                  JOIN or_type c on c.otid = b.or_type
                  JOIN regpatient ad ON ad.regpid = a.regpid
                  JOIN department d on d.did = ad.current_dept_nr
              where ad.current_dept_nr IN (5, 26) AND TO_CHAR(b.tgl_tindakan,'YYYY') = '{$y}'
                     {$addsql}
              GROUP BY d.did, d.name_formal, c.otid, c.ortype_name, TO_CHAR(b.tgl_tindakan, 'MM')
              ORDER BY TO_CHAR(b.tgl_tindakan, 'MM'), d.did, d.name_formal, c.otid, c.ortype_name";
      $rs = $base->dbquery($sql);

      $number_of_days = 12;
      $display_daily = 'none';
    } // e: monthly

    $r = array(); $ritem = array(); $ytd = array(); $s = 0;
    while(!$rs->EOF) 
    {      
      $ritem[$rs->fields['id_group']]['name_group'] = $rs->fields['name_group'];
      $ritem[$rs->fields['id_group']]['doctor'][$rs->fields['id']] = $rs->fields['name'];  

      $r[$rs->fields['id_group']][$rs->fields['id']][$rs->fields['day']] = $rs->fields['count'];
      /*
      $ytd[$rs->fields['id']] += $rs->fields['ytd'];
      */
      
      $s++;
      $rs->moveNext();
    }

    if(is_array($ritem) && count($ritem) > 0) 
    {
      $no = 1; $total = 0; $dtotal = array();
      foreach($ritem as $id_group => $arr_group)
      {

        foreach($arr_group['doctor'] as $id => $name)
        {

          $subtotal = 0; $wnumber = 1; $wcount = 0; $rw = array();
          for($day=1;$day<=$number_of_days;$day++)
          {
            $vday = str_pad($day, 2, "0", STR_PAD_LEFT);
            $tpl1->assignDynamic('row_d', array(
              'vd' => $r[$id_group][$id][$vday] ? $r[$id_group][$id][$vday] : 0
            ));

            $dtotal[$vday] += $r[$id_group][$id][$vday] ? $r[$id_group][$id][$vday] : 0;
            $subtotal += $r[$id_group][$id][$vday] ? $r[$id_group][$id][$vday] : 0;
            $total += $r[$id_group][$id][$vday] ? $r[$id_group][$id][$vday] : 0;
            $tpl1->parseConcatDynamic('row_d');

            // s: generate array weekly
            $rw['wcount'][$wcount] += $r[$id_group][$id][$vday] ? $r[$id_group][$id][$vday] : 0;
            if($wnumber == 1) $rw['weekly'][$wcount] .= $day . '~';

            if($wnumber <= 7) {
              $wnumber++;
            }

            if($wnumber > 7) {
              $rw['weekly'][$wcount] .= $day;
              $wcount++;
              $wnumber=1;
            }
            // e: generate array weekly

          }

          $rw['weekly'][$wcount] .= $day - 1;

          // s: result weekly
          foreach($rw['weekly'] as $wk => $wv) 
          {
            $tpl1->assignDynamic('row_w', array(
              'vw' => $rw['wcount'][$wk]
            ));
            $wtotal[$wv] += $rw['wcount'][$wk];
            $tpl1->parseConcatDynamic('row_w');
          }
          // e: result weekly

          $tpl0->assignDynamic('row', array(
            'vno' => $no++,
            'vpelayanan' => $name,
            'vd_subtotal' => $subtotal,
          ));

          $tpl0->parseConcatDynamic('row');
          $tpl2->emptyParsedPage(); // ngosongin yg row_d
          $tplw->emptyParsedPage(); // ngosongin yg row_w
        }
      
        $tpl->assignDynamic('row_head', array(
          'groupname' => $arr_group['name_group'],
        )); 

        $tpl->parseConcatDynamic('row_head');
        $tpl1->emptyParsedPage(); // ngosongin yg row
                
      }
    } else { // jika tidak ada data
      $tpl1->assignDynamic('row_d', array(
        'vd' => ''
      ));

      $tpl1->assignDynamic('row_w', array(
        'vw' => ''
      ));

      $tpl0->assignDynamic('row', array(
        'vno' => '',
        'vpelayanan' => '',
        'vd_subtotal' => ''
      ));

      $tpl0->parseConcatDynamic('row');

      $tpl->assignDynamic('row_head', array(
        'groupname' => '',
      ));

      $tpl->parseConcatDynamic('row_head');
    }

    for($day=1;$day<=$number_of_days;$day++)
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

    // s: header weekly
    if(is_array($rw) && count($rw) > 0)
    {
      foreach($rw['weekly'] as $wk => $wv) 
      {
        $tpl->assignDynamic('head_w', array(
          'w' => $wv
        ));

        $tpl->parseConcatDynamic('head_w');

        $tpl->assignDynamic('foot_w', array(
          'fw' => $wtotal[$wv]
        ));

        $tpl->parseConcatDynamic('foot_w');
      }
    } else {
      $tpl->assignDynamic('head_w', array(
        'w' => '-'
      ));

      $tpl->assignDynamic('foot_w', array(
        'fw' => '-'
      ));
    }
    // e: header weekly
    
    $tpl->assign(array(
      'colspan' => $number_of_days,
      'colspan_weekly' => count($rw['weekly']),
      'display_daily' => $display_daily,
      'fd_total'  => $total,
      'Total' => $type=='Daily' ? $base->getLang('Total') : $base->getLang('YTD') . ' ' . $y,
      'Daily Report' => $type=='Daily' ? $base->getLang('Daily Report') : $base->getLang('Monthly Report'),
      'vperiode' => $type=='Daily' ? ($dp->monthnamelong[ltrim($m,'0')] . ' ' . $y) : $y,
      'vifirm_name' => $ifirm_id > 0 ? $base->dbGetOne("SELECT ifirm_name FROM insurance_firm WHERE ifirm_id={$ifirm_id}") : '',
    ));

    $this->tpl=$tpl;
  }/*}}}*/

  function sub_drspesialis_daily_report($base)/*{{{*/
  {
    $type = $this->get_var('type','Daily');
    $prn = $this->get_var('prn');
    $tpl = $base->_get_tpl('ok_daily_report.html');
    if($prn=='xls') {
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename=vk_daily_report.xls');
      if($type=='Daily') $tpl = $base->_get_tpl('ok_daily_report_xls.html');
      else $tpl = $base->_get_tpl('ok_monthly_report_xls.html');
    }
    else $tpl = $base->_get_tpl('ok_drspesialis_daily_report.html');
    $tpl->defineDynamicBlock(array('head_d','head_w','foot_d','foot_w'));
    $tpl0 =& $tpl->defineDynamicBlock('row_head');
    $tpl1 =& $tpl0->defineDynamicBlock('row');
    $tpl2 =& $tpl1->defineDynamicBlock('row_d');
    $tplw =& $tpl1->defineDynamicBlock('row_w');
    $dp = new dateparse;

    // s: filter
    $m = $this->get_var('m');    
    if ($m) $y = $this->get_var('y');
    if (!$m) $m = date("m");    
    if (!$y) $y = date("Y");
    $ifirm_id = $this->get_var('ifirm_id');

    $sqlf = "SELECT 'UMUM' AS ifirm_name, -1 AS ifirm_id UNION ALL
            SELECT ifirm_name, ifirm_id FROM insurance_firm ORDER BY ifirm_name";
    $rsf = $base->dbQuery($sqlf);

    $tpl->Assign(array(
      'sid' => MYSID,
      'cbm' => $dp->get_combo_option_month_long($m),
      'cby' => $dp->get_combo_option_year($y,date('Y')-3,date('Y')),
      'cbfirm' => $rsf->getMenu2('ifirm_id', $ifirm_id, true, false, 0, 'class="textbox" id="ifirm_id"'),
      'Tanggal' => $type=='Daily' ? $base->getLang('Tanggal') : $base->getLang('Bulan'),
      'selected_daily' => $type=='Daily' ? 'selected' : '',
      'selected_monthly' => $type=='Daily' ? '' : 'selected',
      'type_report' => $type,
    ));
    // e: filter
    
    $m = str_pad($m, 2, "0", STR_PAD_LEFT);   
    $ifirm_id = $this->get_var('ifirm_id');

    $addsql = "";
    $addsql .= $ifirm_id > 0 ? " AND ad.ifirm_id = {$ifirm_id}" : "";

    if($type=='Daily')
    {      
      $sql = "SELECT d.orjid as id_group, d.nama as name_group, e.doctor_id as id, 
                COALESCE(g.name_real,'') || ' - ' || COALESCE(f.description,'') as name,
                TO_CHAR(b.tgl_tindakan, 'DD') as day, 
                COUNT(e.doctor_id) as count 
              FROM or_order a
                JOIN or_order_tdk b ON b.ooid = a.ooid
                JOIN or_tindakan c ON c.otdkid = b.otdkid
                JOIN or_jenis d ON d.orjid = c.orjid
                JOIN or_order_dokter e ON e.ootid = b.ootid 
                JOIN or_dokter_configs f ON f.odcid = e.status_dokter
                JOIN person g ON g.pid = e.doctor_id
                JOIN regpatient ad ON ad.regpid = a.regpid
              WHERE TO_CHAR(b.tgl_tindakan,'MM') = '{$m}' AND TO_CHAR(b.tgl_tindakan,'YYYY') = '{$y}' {$addsql}
              GROUP BY d.orjid, d.nama, e.doctor_id, COALESCE(g.name_real,'') || ' - ' || COALESCE(f.description,''), TO_CHAR(b.tgl_tindakan, 'DD')
              ORDER BY TO_CHAR(b.tgl_tindakan, 'DD'), d.orjid, d.nama, e.doctor_id, COALESCE(g.name_real,'') || ' - ' || COALESCE(f.description,'')";
      $rs = $base->dbquery($sql);     

      $number_of_days = date('d', mktime(0,0,0,$m+1,0,$y));
      $display_daily = '';
    } // e: Daily
    else
    {
      $sql = "SELECT ac.ptiid as id, ac.tdkname as name, 
                TO_CHAR(aa.tgl_bersalin, 'MM') as day, COUNT(aa.oboid) as count,
                SUM(CASE WHEN DATE(aa.tgl_bersalin) <= DATE(now()) THEN 1 ELSE 0 END) as ytd
              FROM ob_order aa
                INNER JOIN poly_tdk_tarif ab ON ab.pttid = aa.prstid
                INNER JOIN poly_tdk_list ac on ab.ptiid = ac.ptiid
                INNER JOIN regpatient ad ON ad.regpid = aa.regpid
              WHERE TO_CHAR(aa.tgl_bersalin,'YYYY') = '{$y}' {$addsql}
              GROUP BY ac.ptiid, ac.tdkname, TO_CHAR(aa.tgl_bersalin, 'MM')
              ORDER BY TO_CHAR(aa.tgl_bersalin, 'MM')";

      $sql = "SELECT d.orjid as id_group, d.nama as name_group, e.doctor_id as id, 
                COALESCE(g.name_real,'') || ' - ' || COALESCE(f.description,'') as name,
                TO_CHAR(b.tgl_tindakan, 'MM') as day, 
                COUNT(e.doctor_id) as count 
              FROM or_order a
                JOIN or_order_tdk b ON b.ooid = a.ooid
                JOIN or_tindakan c ON c.otdkid = b.otdkid
                JOIN or_jenis d ON d.orjid = c.orjid
                JOIN or_order_dokter e ON e.ootid = b.ootid 
                JOIN or_dokter_configs f ON f.odcid = e.status_dokter
                JOIN person g ON g.pid = e.doctor_id
                JOIN regpatient ad ON ad.regpid = a.regpid
              WHERE TO_CHAR(b.tgl_tindakan,'YYYY') = '{$y}' {$addsql}
              GROUP BY d.orjid, d.nama, e.doctor_id, COALESCE(g.name_real,'') || ' - ' || COALESCE(f.description,''), TO_CHAR(b.tgl_tindakan, 'MM')
              ORDER BY TO_CHAR(b.tgl_tindakan, 'MM'), d.orjid, d.nama, e.doctor_id, COALESCE(g.name_real,'') || ' - ' || COALESCE(f.description,'')";
      $rs = $base->dbquery($sql);

      $number_of_days = 12;
      $display_daily = 'none';
    } // e: monthly

    $r = array(); $ritem = array(); $ytd = array(); $s = 0;
    while(!$rs->EOF) 
    {      
      $ritem[$rs->fields['id_group']]['name_group'] = $rs->fields['name_group'];
      $ritem[$rs->fields['id_group']]['doctor'][$rs->fields['id']] = $rs->fields['name'];  

      $r[$rs->fields['id_group']][$rs->fields['id']][$rs->fields['day']] = $rs->fields['count'];
      /*
      $ytd[$rs->fields['id']] += $rs->fields['ytd'];
      */
      
      $s++;
      $rs->moveNext();
    }

    if(is_array($ritem) && count($ritem) > 0) 
    {
      $no = 1; $total = 0; $dtotal = array();
      foreach($ritem as $id_group => $arr_group)
      {

        foreach($arr_group['doctor'] as $id => $name)
        {

          $subtotal = 0; $wnumber = 1; $wcount = 0; $rw = array();
          for($day=1;$day<=$number_of_days;$day++)
          {
            $vday = str_pad($day, 2, "0", STR_PAD_LEFT);
            $tpl1->assignDynamic('row_d', array(
              'vd' => $r[$id_group][$id][$vday] ? $r[$id_group][$id][$vday] : 0
            ));

            $dtotal[$vday] += $r[$id_group][$id][$vday] ? $r[$id_group][$id][$vday] : 0;
            $subtotal += $r[$id_group][$id][$vday] ? $r[$id_group][$id][$vday] : 0;
            $total += $r[$id_group][$id][$vday] ? $r[$id_group][$id][$vday] : 0;
            $tpl1->parseConcatDynamic('row_d');

            // s: generate array weekly
            $rw['wcount'][$wcount] += $r[$id_group][$id][$vday] ? $r[$id_group][$id][$vday] : 0;
            if($wnumber == 1) $rw['weekly'][$wcount] .= $day . '~';

            if($wnumber <= 7) {
              $wnumber++;
            }

            if($wnumber > 7) {
              $rw['weekly'][$wcount] .= $day;
              $wcount++;
              $wnumber=1;
            }
            // e: generate array weekly

          }

          $rw['weekly'][$wcount] .= $day - 1;

          // s: result weekly
          foreach($rw['weekly'] as $wk => $wv) 
          {
            $tpl1->assignDynamic('row_w', array(
              'vw' => $rw['wcount'][$wk]
            ));
            $wtotal[$wv] += $rw['wcount'][$wk];
            $tpl1->parseConcatDynamic('row_w');
          }
          // e: result weekly

          $tpl0->assignDynamic('row', array(
            'vno' => $no++,
            'vpelayanan' => $name,
            'vd_subtotal' => $subtotal,
          ));

          $tpl0->parseConcatDynamic('row');
          $tpl2->emptyParsedPage(); // ngosongin yg row_d
          $tplw->emptyParsedPage(); // ngosongin yg row_w
        }
      
        $tpl->assignDynamic('row_head', array(
          'groupname' => $arr_group['name_group'],
        )); 

        $tpl->parseConcatDynamic('row_head');
        $tpl1->emptyParsedPage(); // ngosongin yg row
                
      }
    } else { // jika tidak ada data
      $tpl1->assignDynamic('row_d', array(
        'vd' => ''
      ));

      $tpl1->assignDynamic('row_w', array(
        'vw' => ''
      ));

      $tpl0->assignDynamic('row', array(
        'vno' => '',
        'vpelayanan' => '',
        'vd_subtotal' => ''
      ));

      $tpl0->parseConcatDynamic('row');

      $tpl->assignDynamic('row_head', array(
        'groupname' => '',
      ));

      $tpl->parseConcatDynamic('row_head');
    }

    for($day=1;$day<=$number_of_days;$day++)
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

    // s: header weekly
    if(is_array($rw) && count($rw) > 0)
    {
      foreach($rw['weekly'] as $wk => $wv) 
      {
        $tpl->assignDynamic('head_w', array(
          'w' => $wv
        ));

        $tpl->parseConcatDynamic('head_w');

        $tpl->assignDynamic('foot_w', array(
          'fw' => $wtotal[$wv]
        ));

        $tpl->parseConcatDynamic('foot_w');
      }
    } else {
      $tpl->assignDynamic('head_w', array(
        'w' => '-'
      ));

      $tpl->assignDynamic('foot_w', array(
        'fw' => '-'
      ));
    }
    // e: header weekly
    
    $tpl->assign(array(
      'colspan' => $number_of_days,
      'colspan_weekly' => count($rw['weekly']),
      'display_daily' => $display_daily,
      'fd_total'  => $total,
      'Total' => $type=='Daily' ? $base->getLang('Total') : $base->getLang('YTD') . ' ' . $y,
      'Daily Report' => $type=='Daily' ? $base->getLang('Daily Report') : $base->getLang('Monthly Report'),
      'vperiode' => $type=='Daily' ? ($dp->monthnamelong[ltrim($m,'0')] . ' ' . $y) : $y,
      'vifirm_name' => $ifirm_id > 0 ? $base->dbGetOne("SELECT ifirm_name FROM insurance_firm WHERE ifirm_id={$ifirm_id}") : '',
    ));

    $this->tpl=$tpl;
  }/*}}}*/

}
?>
