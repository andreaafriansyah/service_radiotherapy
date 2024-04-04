<?php

// +----------------------------------------------------------------------+
// | PHP version 4                                                        |
// +----------------------------------------------------------------------+
// | Copyright (c) 2004 Terakorp Indonesia                              |
// | All rights reserved.                                                 |
// +----------------------------------------------------------------------+

class kelas_tarif_clone extends modules
{

    /**
     * Constructor.
     *
     * @param object $base An instance of Base object.
     * @param string $submenu Submenu name.
     *
     * @access public
     */
    function kelas_tarif_clone(&$base, $submenu = '')
    {
        if (!defined('BASE_LOADED')) {
            die('Error in kelas_tarif Module: base class not loaded');
        }

        // Run parent constructor.
        parent::Modules();

        if ($this->get_var('isDebug', 0) == 1) {
            $this->_isDebug = $this->get_var('isDebug', 0);
            $this->_setDebug($base);
        }

        $function = "sub_$submenu";
        if (method_exists($this, $function)) {
            $this->$function($base);
        } else {
            htmldie("Error in kelas_tarif Module: undefined method $func");
        }
    }

    // }}}
  

    /**
     * Controller, sub command via HTTP GET/POST variables, for decrease xml
     * tags, on the layout file.
     *
     * @param object $base An instance of Base object.
     *
     * @access public
     */
    function sub_controller(&$base)
    {
        $submenu = $this->get_var('cmd');
        $function = "sub_$submenu";
        if (method_exists($this, $function) &&
            (!eregi('controller', $submenu)))
        {
            $this->$function($base);
        } else {
            $this->sub_clone_tarif_kelas($base);
        }
    }

    // }}}
  
  //new update by icep 1 June 2014
  // {{{ 
  function sub_clone_tarif_kelas(&$base)
    {
      $tpl = $base->_get_tpl("kelas_tarif_clone.html");
      $tpl->defineDynamicBlock(array('row'));

    $curr_periode_id = $base->dbgetone("select MAX(periode_id) FROM periode_tarif WHERE periode_start <= now()"); 
    $periode_id = $this->get_var('periode_id',$curr_periode_id);  
    
    // ASAL
    $sql = "SELECT periode_name||' [Start : '||to_char(periode_start,'dd-Mon-yyyy hh24:mi:ss')||']',periode_id 
       FROM periode_tarif ORDER BY periode_start DESC";
    $rs  = $base->dbQuery($sql);
    $periode1 =  $rs->getMenu2('srcperiode_id',$periode_id,false,false,0, 'id="srcperiode_id" class="textbox" style="width:100%"');
    
	$res = $base->dbQuery(" SELECT fgname, fgid 
							FROM firm_group 
							ORDER BY fgid");
	$group1 = $res->getMenu2('srcfgid', 1, false, false, 0, ' id="srcfgid" class="textbox"');

	$res = $base->dbQuery(" SELECT 'ALL' as class_name , -1 as hcid
			UNION ALL
			(SELECT class_name, hcid 
							FROM hotel_class 
							WHERE is_temp_closed='f' AND is_delete IS NOT TRUE
							ORDER BY urutan)");
	$kelas1 = $res->getMenu2('srcClass', -1, false, false, 0, ' id="srcClass" class="textbox"');
	$res = $base->dbQuery(" SELECT 'ALL' as ttname , -1 as ttid
			UNION ALL
			(SELECT ttname, ttid 
							FROM tariff_type 
							ORDER BY ttname)");
	$tipe_tarif1 = $res->getMenu2('srcTipe', -1, false, false, 0, ' id="srcTipe" class="textbox"');//icep
    
    // TUJUAN
    $rs  = $base->dbQuery($sql);
    $periode2 =  $rs->getMenu2('dstperiode_id',$periode_id,false,false,0, 'id="dstperiode_id" class="textbox" style="width:100%"');
    
	$res = $base->dbQuery(" SELECT fgname, fgid 
							FROM firm_group 
							ORDER BY fgid");
	$group2 = $res->getMenu2('dstfgid', 1, false, false, 0, ' id="dstfgid" class="textbox"');
    
    $res = $base->dbQuery(" SELECT 'ALL' as class_name , -1 as hcid
                UNION ALL
                (SELECT class_name, hcid 
                                FROM hotel_class 
                                WHERE is_temp_closed='f' AND is_delete IS NOT TRUE
                                ORDER BY urutan)");
        $kelas2 = $res->getMenu2('dstClass', -1, false, false, 0, ' id="dstClass" class="textbox"');
        $res = $base->dbQuery(" SELECT 'ALL' as ttname , -1 as ttid
                UNION ALL
                (SELECT ttname, ttid 
                                FROM tariff_type 
                                ORDER BY ttname)");
        $tipe_tarif2 = $res->getMenu2('dstTipe', -1, false, false, 0, ' id="dstTipe" class="textbox"');//icep
                    
        $tpl->assign(array(
            'SID'             => MYSID,
            'FORM_TITLE'      => $base->getLang('Penyamaan Komponen Tarif Kelas'),
      
      'VPERIODE_ACUAN'  => $periode1,
      'VPERIODE_TUJUAN' => $periode2,
      
      'FGID_ACUAN'    => $base->getLang('Group Acuan'),
      'VFGID_ACUAN'   => $group1,
            'KELAS_ACUAN'     => $base->getLang('Kelas Acuan'),
      'VSRC_CLASSES'    => $kelas1,
      
      'FGID_TUJUAN'   => $base->getLang('Group Tujuan'),
      'VFGID_TUJUAN'    => $group2,
            'KELAS_TUJUAN'    => $base->getLang('Kelas Tujuan'),
      'VDST_CLASSES'    => $kelas2,
      
            'KOMPONEN_TARIF'  => $base->getLang('Komponen Tarif'),
      'Proses'      =>$base->getLang('proses'),
      'Batal'       =>$base->getLang('batal'),
      
      'Tarif_Tes_Laboratorium'=>$base->getLang('Tarif Laboratorium'),
      'Tarif_Pemeriksaan_Radiologi'=>$base->getLang('Tarif Radiologi'),
      'Tarif_Tindakan_Poliklinik'=>$base->getLang('Tarif Poliklinik'),
      'Tarif_Room'=>$base->getLang('Tarif Kamar'),
      'Tarif_Adm_Room'=>$base->getLang('Tarif ADM Rawat Inap'),
      'Tarif_Adm_Pendaftaran'=>$base->getLang('Tarif ADM Pendaftaran'),
      
      'Tarif_Visite_Dokter'=>$base->getLang('Tarif Visit Dokter'),
      'Tarif_Sewa_Peralatan'=>$base->getLang('Tarif Sewa Peralatan'),
      'Tarif_Tindakan_Operasi'=>$base->getLang('Tarif Operasi'),
      'Tarif_OR_Room'   =>$base->getLang('Tarif Kamar Operasi'),
      'Tarif_Persalinan'=>$base->getLang('Tarif Persalinan & kamar Persalinan'),
      'Tarif_Obat'=>$base->getLang('Tarif Obat'),
      //icep
      'TTID_ACUAN' => $base->getLang('Tipe Tarif Acuan'),
      'VTTID_ACUAN' => $tipe_tarif1,
      'TTID_TUJUAN' => $base->getLang('Tipe Tarif Tujuan'),
      'VTTID_TUJUAN' => $tipe_tarif2,
      //end icep
        ));

    //begin icep
    $arr_tariff = array(
        '{Tarif_Tes_Laboratorium}' => 'lab',
        '{Tarif_Pemeriksaan_Radiologi}' => 'radiologi',
        '{Tarif_Tindakan_Poliklinik}' => 'poliklinik',
        '{Tarif_Room}' => 'kamar',
        '{Tarif_Adm_Room}' => 'admkamar',
        '{Tarif_Visite_Dokter}' => 'visite_dokter',
        '{Tarif_Sewa_Peralatan}' => 'sewa_peralatan',
        '{Tarif_Tindakan_Operasi}' => 'operasi',
        '{Tarif_Persalinan}' => 'persalinan',
        '{Tarif_Obat}' => 'obat',
		'{Tarif_Adm_Pendaftaran}' => 'tarif_statis',
      );

      foreach ($arr_tariff as $k=>$v)
      {
        $tpl->assignDynamic('row',array(
          'TYPE_NAME' => $k,
          'VEQU'    => 'tariff['.$v.']',
          'VNAME'   => $v,
        ));
        $tpl->parseConcatDynamic('row');
      }
    //end icep
    
      $this->tpl =& $tpl;
    }
    // }}}

    //new update by icep 1 June 2014
    // {{{ 
  function sub_act_kelas_tarif_clone(&$base)
  {
    // tarif tindakan dan alat tidak boleh asal hapus, soalnya yg disimpan itu adalah primary_key tarif
    // $base->db->debug = true;
  
    $priceComponents 	= $this->get_var('priceComponents');
      
    $periode_id_asal 	= $this->get_var('srcperiode_id');     
    $fgid_asal 			= $this->get_var('srcfgid');
    $kelas_asal 		= $this->get_var('srcClass');
    $tipe_asal 			= $this->get_var('srcTipe');//icep
    
    $periode_id_tujuan 	= $this->get_var('dstperiode_id'); 
    $periode_start 		= $base->dbgetone("SELECT periode_start FROM periode_tarif WHERE periode_id = ".$periode_id_tujuan);
    $is_active 			= $base->dbgetone("SELECT is_active FROM periode_tarif WHERE periode_id = ".$periode_id_tujuan); 
        
    $fgid_tujuan 		= $this->get_var('dstfgid');
    $kelas_tujuan 		= $this->get_var('dstClass');
    $tipe_tujuan 		= $this->get_var('dstTipe');//icep
    
    /*if($fgid_asal == $fgid_tujuan && $periode_id_asal == $periode_id_tujuan && $kelas_asal == -1  && $kelas_tujuan == -1)
    {
      die('<script language="javascript">
          alert(\'Kelas ASAL ALL dan Kelas TUJUAN ALL hanya bisa jika group tarifnya berbeda atau Periode Tarif Berbeda.\');
          window.location.replace(\'?mod=kelas_tarif_clone&'.MYSID.'\');
        </script>');
    }*/
    
    if($kelas_asal == -1  && $kelas_tujuan != -1)
    {
		die('<script language="javascript">
				alert(\'Kelas ASAL hanya bisa ALL jika TUJUAN ALL.\');
				window.location.replace(\'?mod=kelas_tarif_clone&'.MYSID.'\');
			</script>');
    }
        
    if($kelas_asal != -1  && $kelas_tujuan == -1)
    {
		die('<script language="javascript">
				alert(\'Kelas TUJUAN hanya bisa ALL jika ASAL ALL.\');
				window.location.replace(\'?mod=kelas_tarif_clone&'.MYSID.'\');
			</script>');
    }

    /*if($fgid_asal == $fgid_tujuan && $periode_id_asal == $periode_id_tujuan && $tipe_asal == -1  && $tipe_tujuan == -1)
    {
      die('<script language="javascript">
          alert(\'Tipe Tarif ASAL ALL dan Tipe Tarif TUJUAN ALL hanya bisa jika group tarifnya berbeda atau periode berbeda.\');
          window.location.replace(\'?mod=kelas_tarif_clone&'.MYSID.'\');
        </script>');
    }*/
    
    if($tipe_asal == -1  && $tipe_tujuan != -1)
    {
		die('<script language="javascript">
				alert(\'Tipe Tarif ASAL hanya bisa ALL jika TUJUAN ALL.\');
				window.location.replace(\'?mod=kelas_tarif_clone&'.MYSID.'\');
			</script>');
    }
        
    if($tipe_asal != -1  && $tipe_tujuan == -1)
    {
		die('<script language="javascript">
				alert(\'Tipe Tarif TUJUAN hanya bisa ALL jika ASAL ALL.\');
				window.location.replace(\'?mod=kelas_tarif_clone&'.MYSID.'\');
			</script>');
    }
    
    //jika kolom Rate Equation nya tidak di isi atau <= 0
	foreach ($this->get_var('tariff') as $k=>$v)
	{
		if (floatval($v) <= 0)
		{
			//$msg = $this->get_error_msg($base,"Please Set Rate Equation.");
			die('<script language="javascript">
			alert(\'Please Set Rate Equation.\');
			window.location.replace(\'?mod=kelas_tarif_clone&'.MYSID.'\');
			</script>');
			break;
		}
	}

	if($kelas_asal == -1) {
		$hcid_asal = "";
		$hcid_org = "";
	} else { 
		$hcid_asal = " AND t1.hcid = ".$kelas_asal;
		$hcid_org = $kelas_asal.",";
	}
      
	if($kelas_tujuan == -1) {
		$hcid_tujuan = "";
		$hcid_dst = "";
	} else {
		$hcid_tujuan = " AND t2.hcid = ".$kelas_tujuan;
		$hcid_dst = $kelas_tujuan.",";
	}
	
	if($tipe_asal == -1) {
		$ttid_asal = "";
		$ttid_org = "";
	} else { 
		$ttid_asal = " AND t1.ttid = ".$tipe_asal;
		$ttid_org = $tipe_asal.",";
	}

	if($tipe_tujuan == -1) {
		$ttid_tujuan = "";
		$ttid_dst = "";
	} else {
		$ttid_tujuan = " AND t2.ttid = ".$tipe_tujuan;
		$ttid_dst = $tipe_tujuan.",";
	}
	
	if($kelas_asal == -1) 
		$sqlasal = " 1=1 ";
	else 
		$sqlasal = " hcid = ".$kelas_asal;
	
	if($kelas_tujuan == -1) 
		$sqltujuan = "";
	else 
		$sqltujuan = " AND hcid = ".$kelas_tujuan;
	
	if($kelas_tujuan == -1)
		$sqlkelas_tujuan = "hcid";
	else
		$sqlkelas_tujuan = $kelas_tujuan;
        

    if(is_array($priceComponents))
    {
      $sql_u == array();
      
      $udahpoly = false;

      // $this->myprint_r($priceComponents);
      
      foreach($priceComponents as $kk => $vv)
      {
        $pengali = $this->get_var('tariff');//icep
        if($vv == 'lab')
        {
          // simpan dulu di temporary table, supaya kalau acuan sama dengan tujuan tidak hilang karena di delete
          $sql_u[] = "CREATE TEMP TABLE temp_laboratory_tarif 
						  AS 
						SELECT hcid,lpid,fgid,tarif,tarif_p,cost_dr,cost_jp,sales_bahp,cost_other,sales_rs,skb,kso,create_id,modify_id,
							periode_id, periode_start, is_active
						FROM laboratory_tarif
						WHERE periode_id = ".$periode_id_asal." AND fgid = ".$fgid_asal." and ".$sqlasal." ";
          
          $sql_u[] = "DELETE FROM laboratory_tarif WHERE periode_id = ".$periode_id_tujuan." AND fgid = ".$fgid_tujuan." ".$sqltujuan;
          
          $factorial_lab = floatval($pengali['lab'])/100;//icep
          
          $sql_u[] = "INSERT INTO laboratory_tarif (hcid,lpid,fgid,tarif,tarif_p,cost_dr,cost_jp,sales_bahp,cost_other,sales_rs,skb,kso,create_id,modify_id, 
									periode_id, periode_start, is_active)
						SELECT ".$sqlkelas_tujuan.",lpid,".$fgid_tujuan.",round(tarif*$factorial_lab,0),round(tarif_p*$factorial_lab,0),
								round(cost_dr*$factorial_lab,0),round(cost_jp*$factorial_lab,0),round(sales_bahp*$factorial_lab,0),round(cost_other*$factorial_lab,0),
								round(sales_rs*$factorial_lab,0),round(skb*$factorial_lab,0),round(kso*$factorial_lab,0),
								".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",
								".$periode_id_tujuan.", '".$periode_start."', '".$is_active."'
						FROM temp_laboratory_tarif
						WHERE periode_id = ".$periode_id_asal." AND fgid = ".$fgid_asal." and ".$sqlasal; 
        }
        if($vv == 'radiologi')
        {
          // simpan dulu di temporary table, supaya kalau acuan sama dengan tujuan tidak hilang karena di delete
          $sql_u[] = "CREATE TEMP TABLE temp_radiologi_tarif
							AS 
						SELECT hcid,rsid,fgid,tarif_khusus,tarif_khusus_p,cost_dr,cost_jp,sales_bahp,cost_other,sales_rs,skb,kso,create_id,modify_id,
									   periode_id, periode_start, is_active
						FROM radiologi_tarif
						WHERE periode_id = ".$periode_id_asal." AND fgid = ".$fgid_asal." and ".$sqlasal." ";
                
          $sql_u[] = "DELETE FROM radiologi_tarif WHERE periode_id = ".$periode_id_tujuan." AND fgid = ".$fgid_tujuan." ".$sqltujuan;
          
          $factorial_rad = floatval($pengali['radiologi'])/100;
          
          $sql_u[] = "INSERT INTO radiologi_tarif (hcid,rsid,fgid,tarif_khusus,tarif_khusus_p,cost_dr,cost_jp,sales_bahp,cost_other,sales_rs,skb,kso,create_id,modify_id,
                               periode_id, periode_start, is_active)
						SELECT ".$sqlkelas_tujuan.",rsid,".$fgid_tujuan.",round(tarif_khusus*$factorial_rad,0),round(tarif_khusus_p*$factorial_rad,0),
								round(cost_dr*$factorial_rad,0),round(cost_jp*$factorial_rad,0),round(sales_bahp*$factorial_rad,0),round(cost_other*$factorial_rad,0),
								round(sales_rs*$factorial_rad,0),round(skb*$factorial_rad,0),round(kso*$factorial_rad,0),
								".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",
								".$periode_id_tujuan.", '".$periode_start."', '".$is_active."'
						FROM temp_radiologi_tarif
						WHERE periode_id = ".$periode_id_asal." AND fgid = ".$fgid_asal." and ".$sqlasal;
        }
        if($vv == 'poliklinik')
        {         
          $factorial_poli = floatval($pengali['poliklinik'])/100;//icep
          
          $sql_add_tdk = "";                
          if($kelas_tujuan == -1) // kalau all ambil kelas tujuan dari query $rs_asal
            $sql_add_tdk .= " AND t1.hcid = t2.hcid "; 
          else
            $sql_add_tdk .= " AND t2.hcid = ".$kelas_tujuan." "; 
          
          if($tipe_tujuan == -1) // kalau all ambil tipe tarif tujuan dari query $rs_asal
            $sql_add_tdk .= " AND t1.ttid = t2.ttid "; 
          else
            $sql_add_tdk .= " AND t1.ttid = ".$tipe_tujuan." "; 
          
          $sql = "SELECT  t1.pttid,t1.ptiid,t1.hcid,t1.ttid,t1.fgid,COALESCE(t1.tarif_tdk,0) AS tarif_tdk, COALESCE(t1.tarif_tdk_p,0) AS tarif_tdk_p,
						  COALESCE(t1.cost_dr,0) AS cost_dr, COALESCE(t1.sales_rs,0) AS sales_rs, COALESCE(t1.cost_jp,0) AS cost_jp, COALESCE(t1.sales_bahp,0) AS sales_bahp,
						  COALESCE(t1.cost_other,0) AS cost_other, COALESCE(t1.skb,0) AS skb,COALESCE(t1.kso,0) AS kso,
						  t2.pttid as ada_pttid
				  FROM poly_tdk_tarif t1 
					 	LEFT JOIN poly_tdk_tarif t2 ON t2.ptiid= t1.ptiid AND t2.periode_id = ".$periode_id_tujuan." AND t2.fgid=".$fgid_tujuan." 
									".$sql_add_tdk."
				  WHERE t1.periode_id = ".$periode_id_asal." AND t1.fgid=".$fgid_asal." ".$hcid_asal." ".$ttid_asal." 
				  ORDER BY t1.ptiid"; 
          /*echo '<pre>';
          print_r($sql);
          echo '</pre>';
          
          die();*/          
          
          $rs_asal = $base->dbquery($sql);
          while(!$rs_asal->EOF)
          { 
            if($kelas_asal == -1) // kalau all ambil kelas tujuan dari query $rs_asal
              $hcid_dst = $rs_asal->fields['hcid'].',';
            
            if($tipe_asal == -1) // kalau all ambil tipe tarif tujuan dari query $rs_asal
		          $ttid_dst = $rs_asal->fields['ttid'].',';

	           //$sql_u[] = "DELETE FROM poly_tdk_tarif WHERE periode_id = ".$periode_id_tujuan." AND fgid = ".$fgid_tujuan." ".$sqltujuan;
			  
            
            if($rs_asal->fields['ada_pttid'] == ''){//jika gak ada maka INSERT
              $sql_u[] = "INSERT INTO poly_tdk_tarif (hcid,ttid,fgid,ptiid,tarif_tdk,tarif_tdk_p,cost_dr,cost_jp,sales_bahp,cost_other,sales_rs,skb,kso,create_id,modify_id,
                                  periode_id, periode_start, is_active) 
							VALUES
								(".$hcid_dst." ".$ttid_dst." ".$fgid_tujuan.",".$rs_asal->fields['ptiid'].",round(".$rs_asal->fields['tarif_tdk']."*$factorial_poli,0),
								round(".$rs_asal->fields['tarif_tdk_p']."*$factorial_poli,0),round(".$rs_asal->fields['cost_dr']."*$factorial_poli,0),
								round(".$rs_asal->fields['cost_jp']."*$factorial_poli,0), round(".$rs_asal->fields['sales_bahp']."*$factorial_poli,0),
								round(".$rs_asal->fields['cost_other']."*$factorial_poli,0), round(".$rs_asal->fields['sales_rs']."*$factorial_poli,0),
								round(".$rs_asal->fields['skb']."*$factorial_poli,0),round(".$rs_asal->fields['kso']."*$factorial_poli,0),
								".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",
								".$periode_id_tujuan.", '".$periode_start."', '".$is_active."')";
            }else{//kalo ada maka UPDATE
              $sql_u[] = "UPDATE poly_tdk_tarif AS t2  
							SET tarif_tdk = round(".$rs_asal->fields['tarif_tdk']."*$factorial_poli,0), 
								  tarif_tdk_p = round(".$rs_asal->fields['tarif_tdk_p']."*$factorial_poli,0),
								  cost_dr = round(".$rs_asal->fields['cost_dr']."*$factorial_poli,0), 
								  cost_jp = round(".$rs_asal->fields['cost_jp']."*$factorial_poli,0), 
								  sales_bahp = round(".$rs_asal->fields['sales_bahp']."*$factorial_poli,0), 
								  cost_other = round(".$rs_asal->fields['cost_other']."*$factorial_poli,0),
								  sales_rs = round(".$rs_asal->fields['sales_rs']."*$factorial_poli,0), 
								  skb = round(".$rs_asal->fields['skb']."*$factorial_poli,0),
								  kso = round(".$rs_asal->fields['kso']."*$factorial_poli,0),
								  modify_id = ".$_SESSION['userdata']->pid.",
								  modify_time = now()
							WHERE --t2.periode_id = ".$periode_id_tujuan." AND 
								-- t2.ptiid=".$rs_asal->fields['ptiid']." AND 
								--t2.fgid = ".$fgid_tujuan." ".$hcid_tujuan." ".$ttid_tujuan." 
								t2.pttid=".$rs_asal->fields['ada_pttid']." ";
            }
                        
            $rs_asal->MoveNext();
          }
          
          $udahpoly = true;
        }
        if($vv == 'kamar')
        {
          // simpan dulu di temporary table, supaya kalau acuan sama dengan tujuan tidak hilang karena di delete
          $sql_u[] = "CREATE TEMP TABLE temp_hotel_tarif
						  AS 
						SELECT hcid,fgid,
								tarif, cost_jp,sales_bahp,cost_other,sales_rs,
								tarif_bayi, cost_jp_bayi,sales_bahp_bayi,cost_other_bayi,sales_rs_bayi,
								tarif_service,tarif_drjaga,skb, periode_id, periode_start, is_active
						FROM hotel_tarif
						WHERE periode_id = ".$periode_id_asal." AND fgid = ".$fgid_asal." and ".$sqlasal;
            
          $sql_u[] = "DELETE FROM hotel_tarif WHERE periode_id = ".$periode_id_tujuan." AND fgid = ".$fgid_tujuan." ".$sqltujuan;
              
          $factorial_kamar = floatval($pengali['kamar'])/100;//icep
          $sql_u[] = "INSERT INTO hotel_tarif (hcid,fgid,
		  										tarif,cost_jp,sales_bahp,cost_other,sales_rs,
												tarif_bayi,cost_jp_bayi,sales_bahp_bayi,cost_other_bayi,sales_rs_bayi,
												tarif_service, tarif_drjaga,skb, periode_id, periode_start, is_active)
						SELECT ".$sqlkelas_tujuan.",".$fgid_tujuan.",
						
								round(tarif*$factorial_kamar,0),
								round(cost_jp*$factorial_kamar,0),
								round(sales_bahp*$factorial_kamar,0),
								round(cost_other*$factorial_kamar,0),
								round(sales_rs*$factorial_kamar,0),
								
								round(tarif_bayi*$factorial_kamar,0),
								round(cost_jp_bayi*$factorial_kamar,0),
								round(sales_bahp_bayi*$factorial_kamar,0),
								round(cost_other_bayi*$factorial_kamar,0),
								round(sales_rs_bayi*$factorial_kamar,0),
								
								round(tarif_service*$factorial_kamar,0),
								round(tarif_drjaga*$factorial_kamar,0),
								round(skb*$factorial_kamar,0),
								".$periode_id_tujuan.", '".$periode_start."', '".$is_active."'
						FROM temp_hotel_tarif
						WHERE periode_id = ".$periode_id_asal." AND fgid = ".$fgid_asal." and ".$sqlasal;
        }
        if($vv == 'admkamar')
        {
          // simpan dulu di temporary table, supaya kalau acuan sama dengan tujuan tidak hilang karena di delete di atas
		  
		  // administrasi per kelas
          $sql_u[] = "CREATE TEMP TABLE temp_adm_inap_tarif
						  AS 
						SELECT hcid,fgid,tarif_adm, periode_id, periode_start, is_active
						FROM adm_inap_tarif
						WHERE periode_id = ".$periode_id_asal." AND fgid = ".$fgid_asal." and ".$sqlasal;
                
          $sql_u[] = "DELETE FROM adm_inap_tarif WHERE periode_id = ".$periode_id_tujuan." AND fgid = ".$fgid_tujuan." ".$sqltujuan;
          
          $factorial_admkamar = floatval($pengali['admkamar'])/100;//icep
          $sql_u[] = "INSERT INTO adm_inap_tarif (hcid,fgid,tarif_adm, periode_id, periode_start, is_active)
						SELECT ".$sqlkelas_tujuan.",".$fgid_tujuan.",round(tarif_adm*$factorial_admkamar,0),
								".$periode_id_tujuan.", '".$periode_start."', '".$is_active."'
						FROM temp_adm_inap_tarif
						WHERE periode_id = ".$periode_id_asal." AND fgid = ".$fgid_asal." and ".$sqlasal;
						
			// administrasi persentase
          $sql_u[] = "CREATE TEMP TABLE temp_adm_firm_group_inap
						  AS 
						SELECT fgid,is_min,is_max,harga_min,harga_max,persentasi,periode_id,periode_start,is_active,ifirm_id
						FROM adm_firm_group_inap
						WHERE periode_id = ".$periode_id_asal." AND fgid = ".$fgid_asal;
                
          $sql_u[] = "DELETE FROM adm_firm_group_inap WHERE periode_id = ".$periode_id_tujuan." AND fgid = ".$fgid_tujuan;
          
          $factorial_admkamar = floatval($pengali['admkamar'])/100;//icep
          $sql_u[] = "INSERT INTO adm_firm_group_inap (fgid,is_min,is_max,harga_min,harga_max,persentasi,periode_id,periode_start,is_active,ifirm_id)
						SELECT ".$fgid_tujuan.",is_min,is_max,round(harga_min*$factorial_admkamar,0),round(harga_max*$factorial_admkamar,0),
								round(persentasi*$factorial_admkamar,0),
								".$periode_id_tujuan.", '".$periode_start."', '".$is_active."',ifirm_id
						FROM temp_adm_firm_group_inap
						WHERE periode_id = ".$periode_id_asal." AND fgid = ".$fgid_asal;
        }
        if($vv == 'visite_dokter')
        {
          // simpan dulu di temporary table, supaya kalau acuan sama dengan tujuan tidak hilang karena di delete
          $sql_u[] = "CREATE TEMP TABLE temp_doctor_tarif_visite
						  AS 
						SELECT hcid,pid,fgid,tarif_khusus,tarif_khusus_p,skb,create_id,modify_id,periode_id, periode_start, is_active
						FROM doctor_tarif_visite
						WHERE periode_id = ".$periode_id_asal." AND fgid = ".$fgid_asal." and ".$sqlasal;
                
          $sql_u[] = "DELETE FROM doctor_tarif_visite WHERE periode_id = ".$periode_id_tujuan." AND fgid = ".$fgid_tujuan." ".$sqltujuan;         
                
          $factorial_visit = floatval($pengali['visite_dokter'])/100; //icep
          $sql_u[] = "INSERT INTO doctor_tarif_visite (hcid,pid,fgid,tarif_khusus,tarif_khusus_p,skb,create_id,modify_id,periode_id, periode_start, is_active)
						SELECT ".$sqlkelas_tujuan.",pid,".$fgid_tujuan.",
							round(tarif_khusus*$factorial_visit,0),round(tarif_khusus_p*$factorial_visit,0),round(skb*$factorial_visit,0),
							".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",
							".$periode_id_tujuan.", '".$periode_start."', '".$is_active."'
						FROM temp_doctor_tarif_visite
						WHERE periode_id = ".$periode_id_asal." AND fgid = ".$fgid_asal." and ".$sqlasal;
        }
        if($vv == 'sewa_peralatan')
        {         
          $factorial_eq = floatval($pengali['sewa_peralatan'])/100; //icep

          $sql = "SELECT  etid,hcid,eqid,fgid,COALESCE(tarif_khusus,0) AS tarif_khusus, COALESCE(tarif_khusus_p,0) AS tarif_khusus_p,
					  COALESCE(tarif_bahan_khusus,0) AS tarif_bahan_khusus,COALESCE(cost_dr,0) AS cost_dr, COALESCE(cost_jp,0) AS cost_jp,COALESCE(sales_bahp,0) AS sales_bahp,
					  COALESCE(cost_other,0) AS cost_other,COALESCE(sales_rs,0) AS sales_rs, COALESCE(skb,0) AS skb, COALESCE(kso,0) AS kso
				  FROM equipment_tarif t1 
				  WHERE t1.periode_id = ".$periode_id_asal." AND t1.fgid=".$fgid_asal." ".$hcid_asal." 
				  ORDER BY eqid";
          $rs_asal = $base->dbquery($sql);
          while(!$rs_asal->EOF)
          { 
			 $sql_add_tdk = "";   
			              
			 if($kelas_tujuan == -1) // kalau all ambil kelas tujuan dari query $rs_asal
				$sql_add_tdk = " AND t2.hcid = ".$rs_asal->fields['hcid']." "; 
				
            if($kelas_asal == -1) // kalau all ambil kelas tujuan dari query $rs_asal
              $hcid_dst = $rs_asal->fields['hcid'].',';
			  				
            $rs_tujuan = $base->dbGetOne("SELECT t2.* 
                            FROM equipment_tarif t2 
                            WHERE t2.periode_id = ".$periode_id_tujuan." AND t2.fgid=".$fgid_tujuan." ".$sql_add_tdk."
                                ".$hcid_tujuan." AND t2.eqid=".$rs_asal->fields['eqid']);
            if(!$rs_tujuan){//jika gak ada maka INSERT
              $sql_u[] = "INSERT INTO equipment_tarif (hcid,eqid,fgid,tarif_khusus,tarif_khusus_p,tarif_bahan_khusus,
							  cost_dr,cost_jp,sales_bahp,cost_other,sales_rs,skb,kso,create_id,modify_id,
							  periode_id, periode_start, is_active) 
						VALUES
							  (".$hcid_dst." ".$rs_asal->fields['eqid'].",".$fgid_tujuan.",round(".$rs_asal->fields['tarif_khusus']."*$factorial_eq,0),
							  round(".$rs_asal->fields['tarif_khusus_p']."*$factorial_eq,0), round(".$rs_asal->fields['tarif_bahan_khusus']."*$factorial_eq,0),
							  round(".$rs_asal->fields['cost_dr']."*$factorial_eq,0),round(".$rs_asal->fields['cost_jp']."*$factorial_eq,0),
							  round(".$rs_asal->fields['sales_bahp']."*$factorial_eq,0), round(".$rs_asal->fields['cost_other']."*$factorial_eq,0),
							  round(".$rs_asal->fields['sales_rs']."*$factorial_eq,0),round(".$rs_asal->fields['skb']."*$factorial_eq,0),
							  round(".$rs_asal->fields['kso']."*$factorial_eq,0),
							  ".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",
							  ".$periode_id_tujuan.", '".$periode_start."', '".$is_active."')";
                      
            }else{//kalo ada maka UPDATE
              $sql_u[] = "UPDATE equipment_tarif AS t2  
							SET tarif_khusus = round(".$rs_asal->fields['tarif_khusus']."*$factorial_eq,0), 
								  tarif_khusus_p = round(".$rs_asal->fields['tarif_khusus_p']."*$factorial_eq,0),
								  tarif_bahan_khusus = round(".$rs_asal->fields['tarif_bahan_khusus']."*$factorial_eq,0), 
								  cost_dr = round(".$rs_asal->fields['cost_dr']."*$factorial_eq,0), 
								  cost_jp = round(".$rs_asal->fields['cost_jp']."*$factorial_eq,0),
								  sales_bahp = round(".$rs_asal->fields['sales_bahp']."*$factorial_eq,0),
								  cost_other = round(".$rs_asal->fields['cost_other']."*$factorial_eq,0), 
								  sales_rs = round(".$rs_asal->fields['sales_rs']."*$factorial_eq,0), 
								  skb = round(".$rs_asal->fields['skb']."*$factorial_eq,0),
								  kso = round(".$rs_asal->fields['kso']."*$factorial_eq,0),
								  modify_id = ".$_SESSION['userdata']->pid.",modify_time = now()
							WHERE  t2.periode_id = ".$periode_id_tujuan." AND t2.eqid=".$rs_asal->fields['eqid']." AND 
									t2.fgid = ".$fgid_tujuan." ".$hcid_tujuan." ".$sql_add_tdk;
            }

            $rs_asal->MoveNext();
          }
        }
        if($vv == 'operasi')
        {         
          // simpan dulu di temporary table, supaya kalau acuan sama dengan tujuan tidak hilang karena di delete
          $sql_u[] = "CREATE TEMP TABLE temp_or_tarif_standard
					  AS 
					SELECT hcid,tarif_kamar,kso,tarif_dokter,tarif_dokter2,tarif_anastesi,otdkid,ttid,fgid,
						cost_dr,cost_jp,sales_bahp,cost_other,sales_rs,skb,cost_dr_ass,sales_rs_ass,
						cost_dr_anas,sales_rs_anas,cost_jp_anas,cost_dr_ass_anas,sales_rs_ass_anas,cost_dr_alat,sales_rs_alat,
						cost_dr_res,sales_rs_res,
						cost_dr1,sales_rs1,cost_dr2,sales_rs2,cost_dr3,sales_rs3,cost_dr4,sales_rs4,cost_dr5,sales_rs5,
						modify_id,create_id,
						periode_id, periode_start, is_active
					FROM or_tarif_standard
					WHERE otdkid IN (SELECT otdkid FROM or_tindakan WHERE is_active = 't') AND 
						periode_id = ".$periode_id_asal." AND fgid = ".$fgid_asal." and ".$sqlasal;
                
          $sql_u[] = "DELETE FROM or_tarif_standard WHERE periode_id = ".$periode_id_tujuan." AND fgid = ".$fgid_tujuan." ".$sqltujuan;
          
          $factorial_or = floatval($pengali['operasi'])/100; //icep
          $sql_u[] = "INSERT INTO or_tarif_standard (hcid,tarif_kamar,kso,tarif_dokter,tarif_dokter2,tarif_anastesi,otdkid,ttid,fgid,
                              cost_dr,cost_jp,sales_bahp,cost_other,sales_rs,skb,cost_dr_ass,sales_rs_ass,
                              cost_dr_anas,sales_rs_anas,cost_jp_anas,cost_dr_ass_anas,sales_rs_ass_anas,cost_dr_alat,sales_rs_alat,
                              cost_dr_res,sales_rs_res,
                              cost_dr1,sales_rs1,cost_dr2,sales_rs2,cost_dr3,sales_rs3,cost_dr4,sales_rs4,cost_dr5,sales_rs5,
                              modify_id,create_id,
                              periode_id, periode_start, is_active)
					  SELECT ".$sqlkelas_tujuan.",round(tarif_kamar*$factorial_or,0),round(kso*$factorial_or,0),round(tarif_dokter*$factorial_or,0),
							round(tarif_dokter2*$factorial_or,0),round(tarif_anastesi*$factorial_or,0),otdkid,ttid,".$fgid_tujuan.",
							round(cost_dr*$factorial_or,0),round(cost_jp*$factorial_or,0),round(sales_bahp*$factorial_or,0),
							round(cost_other*$factorial_or,0),round(sales_rs*$factorial_or,0),
							round(skb*$factorial_or,0),round(cost_dr_ass*$factorial_or,0),round(sales_rs_ass*$factorial_or,0),
							round(cost_dr_anas*$factorial_or,0),round(sales_rs_anas*$factorial_or,0),round(cost_jp_anas*$factorial_or,0),round(cost_dr_ass_anas*$factorial_or,0),
							round(sales_rs_ass_anas*$factorial_or,0),round(cost_dr_alat*$factorial_or,0),round(sales_rs_alat*$factorial_or,0),
							round(cost_dr_res*$factorial_or,0),round(sales_rs_res*$factorial_or,0),
							round(cost_dr1*$factorial_or,0),round(sales_rs1*$factorial_or,0),round(cost_dr2*$factorial_or,0),round(sales_rs2*$factorial_or,0),
							round(cost_dr3*$factorial_or,0),round(sales_rs3*$factorial_or,0),round(cost_dr4*$factorial_or,0),round(sales_rs4*$factorial_or,0),
							round(cost_dr5*$factorial_or,0),round(sales_rs5*$factorial_or,0),
							".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",
							".$periode_id_tujuan.", '".$periode_start."', '".$is_active."'
					  FROM temp_or_tarif_standard
					  WHERE periode_id = ".$periode_id_asal." AND fgid = ".$fgid_asal." and ".$sqlasal;
        }
       /* if($vv == 'kamar_or')
        {
          // simpan dulu di temporary table, supaya kalau acuan sama dengan tujuan tidak hilang karena di delete
          $sql_u[] = "CREATE TEMP TABLE temp_or_room_tarif
                  AS 
                SELECT orrid, hcid, modify_id,create_id, fgid, tarif,
                    periode_id, periode_start, is_active
                FROM or_room_tarif
                WHERE periode_id = ".$periode_id_asal." AND fgid = ".$fgid_asal." and ".$sqlasal;
                          
          $sql_u[] = "DELETE FROM or_room_tarif WHERE periode_id = ".$periode_id_tujuan." AND fgid = ".$fgid_tujuan." ".$sqltujuan;
          
          $factorial_or = floatval($pengali['kamar_or'])/100; 
          
          $sql_u[] = "INSERT INTO or_room_tarif (orrid, hcid, modify_id,create_id, fgid, tarif,
                                periode_id, periode_start, is_active)
                  SELECT orrid, ".$sqlkelas_tujuan.", ".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",".$fgid_tujuan.", tarif,
                      ".$periode_id_tujuan.", '".$periode_start."', '".$is_active."'
                  FROM temp_or_room_tarif
                  WHERE periode_id = ".$periode_id_asal." AND fgid = ".$fgid_asal." and ".$sqlasal;
          
        }*/
        if($vv == 'persalinan')
        {
            // echo "VK BIDAN";
            // echo $udahpoly;
          $factorial_ob = floatval($pengali['persalinan'])/100; //icep
          // tindakannya udah di update di poly
          if($udahpoly == false)
          {
            $sql_add_tdk = "";                
            if($kelas_tujuan == -1) // kalau all ambil kelas tujuan dari query $rs_asal
              $sql_add_tdk .= " AND t1.hcid = t2.hcid "; 
            else
              $sql_add_tdk .= " AND t2.hcid = ".$kelas_tujuan." "; 
            
            if($tipe_tujuan == -1) // kalau all ambil tipe tarif tujuan dari query $rs_asal
              $sql_add_tdk .= " AND t1.ttid = t2.ttid "; 
            else
              $sql_add_tdk .= " AND t1.ttid = ".$tipe_tujuan." "; 
            
            $sql = "SELECT  t1.pttid,t1.ptiid,t1.hcid,t1.ttid,t1.fgid,COALESCE(t1.tarif_tdk,0) AS tarif_tdk, COALESCE(t1.tarif_tdk_p,0) AS tarif_tdk_p,
						COALESCE(t1.cost_dr,0) AS cost_dr, COALESCE(t1.sales_rs,0) AS sales_rs, COALESCE(t1.cost_jp,0) AS cost_jp, COALESCE(t1.sales_bahp,0) AS sales_bahp,
						COALESCE(t1.cost_other,0) AS cost_other, COALESCE(t1.skb,0) AS skb, COALESCE(t1.kso,0) AS kso,
						t2.pttid as ada_pttid
					FROM poly_tdk_tarif t1 
					   LEFT JOIN poly_tdk_tarif t2 ON t2.ptiid= t1.ptiid AND t2.periode_id = ".$periode_id_tujuan." AND t2.fgid=".$fgid_tujuan." 
									  ".$sql_add_tdk."
					WHERE t1.periode_id = ".$periode_id_asal." AND t1.fgid=".$fgid_asal." ".$hcid_asal." ".$ttid_asal." 
						AND t1.ptiid IN (SELECT ptiid FROM poly_tdk_list_sub WHERE ptsid IN (16, 28, 178))
					ORDER BY t1.ptiid"; 
                
            $rs_asal = $base->dbquery($sql);
            while(!$rs_asal->EOF)
            { 
              if($kelas_asal == -1) // kalau all ambil kelas tujuan dari query $rs_asal
                $hcid_dst = $rs_asal->fields['hcid'].',';
              
              if($tipe_asal == -1) // kalau all ambil tipe tarif tujuan dari query $rs_asal
                $ttid_dst = $rs_asal->fields['ttid'].',';
              
              if($rs_asal->fields['ada_pttid'] == ''){//jika gak ada maka INSERT
                $sql_u[] = "INSERT INTO poly_tdk_tarif (hcid,ttid,fgid,ptiid,tarif_tdk,tarif_tdk_p,cost_dr,cost_jp,sales_bahp,cost_other,sales_rs,skb,kso,create_id,modify_id,
                                    periode_id, periode_start, is_active) 
						  VALUES
								(".$hcid_dst." ".$ttid_dst." ".$fgid_tujuan.",".$rs_asal->fields['ptiid'].",
								round(".$rs_asal->fields['tarif_tdk']."*$factorial_ob,0),round(".$rs_asal->fields['tarif_tdk_p']."*$factorial_ob,0),
								round(".$rs_asal->fields['cost_dr']."*$factorial_ob,0), round(".$rs_asal->fields['cost_jp']."*$factorial_ob,0), 
								round(".$rs_asal->fields['sales_bahp']."*$factorial_ob,0), round(".$rs_asal->fields['cost_other']."*$factorial_ob,0),
								round(".$rs_asal->fields['sales_rs']."*$factorial_ob,0),round(".$rs_asal->fields['skb']."*$factorial_ob,0),
								round(".$rs_asal->fields['kso']."*$factorial_ob,0),
								".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",
								".$periode_id_tujuan.", '".$periode_start."', '".$is_active."')";
              }else{//kalo ada maka UPDATE
                $sql_u[] = "UPDATE poly_tdk_tarif AS t2  
							SET tarif_tdk = round(".$rs_asal->fields['tarif_tdk']."*$factorial_ob,0), 
								tarif_tdk_p = round(".$rs_asal->fields['tarif_tdk_p']."*$factorial_ob,0),
								cost_dr = round(".$rs_asal->fields['cost_dr']."*$factorial_ob,0), 
								cost_jp = round(".$rs_asal->fields['cost_jp']."*$factorial_ob,0), 
								sales_bahp = round(".$rs_asal->fields['sales_bahp']."*$factorial_ob,0), 
								cost_other = round(".$rs_asal->fields['cost_other']."*$factorial_ob,0),
								sales_rs = round(".$rs_asal->fields['sales_rs']."*$factorial_ob,0), 
								skb = round(".$rs_asal->fields['skb']."*$factorial_ob,0),
								kso = round(".$rs_asal->fields['kso']."*$factorial_ob,0),
								modify_id = ".$_SESSION['userdata']->pid.",modify_time = now()
						    WHERE --periode_id = ".$periode_id_tujuan." AND t2.ptiid=".$rs_asal->fields['ptiid']." AND 
								--t2.fgid = ".$fgid_tujuan." ".$hcid_tujuan." ".$ttid_tujuan."
								t2.pttid=".$rs_asal->fields['ada_pttid']." ";
              }

              $rs_asal->MoveNext();
            }
          }
          
          // simpan dulu di temporary table, supaya kalau acuan sama dengan tujuan tidak hilang karena di delete
          $sql_u[] = "CREATE TEMP TABLE temp_ob_room_tarif
							AS 
						SELECT hcid,obrid,tarif, fgid, periode_id, periode_start, is_active
						FROM ob_room_tarif
						WHERE periode_id = ".$periode_id_asal." AND fgid = ".$fgid_asal."and ".$sqlasal;
                
          $sql_u[] = "DELETE FROM ob_room_tarif WHERE periode_id = ".$periode_id_asal." AND fgid = ".$fgid_tujuan." ".$sqltujuan;
          
          $sql_u[] = "INSERT INTO ob_room_tarif (hcid,obrid,tarif, fgid,
                              periode_id, periode_start, is_active)
					  SELECT ".$sqlkelas_tujuan.",obrid,round(tarif*$factorial_ob,0), ".$fgid_tujuan.",
						 ".$periode_id_tujuan.", '".$periode_start."', '".$is_active."'
					  FROM temp_ob_room_tarif
					  WHERE periode_id = ".$periode_id_asal." AND fgid = ".$fgid_asal."and ".$sqlasal;
        }
        if($vv == 'obat')
        {
          // simpan dulu di temporary table, supaya kalau acuan sama dengan tujuan tidak hilang karena di delete
          $sql_u[] = "CREATE TEMP TABLE temp_mst_harga_perusahaan
						AS 
					SELECT hcid,fgid,kode_brg,hna, margin_persen,margin_rp,selling,create_id,modify_id, periode_id, periode_start, is_active
					FROM mst_harga_perusahaan
					WHERE periode_id = ".$periode_id_asal." AND fgid = ".$fgid_asal." and ".$sqlasal;               
                
          $sql_u[] = "DELETE FROM mst_harga_perusahaan WHERE periode_id = ".$periode_id_tujuan." AND fgid = ".$fgid_tujuan." ".$sqltujuan;
          
          $factorial_obat = floatval($pengali['obat'])/100; //icep
          $sql_u[] = "INSERT INTO mst_harga_perusahaan (hcid,fgid,kode_brg,hna,
							  margin_persen,margin_rp,selling,create_id,modify_id,
							  periode_id, periode_start, is_active)
						SELECT ".$sqlkelas_tujuan.",".$fgid_tujuan.",kode_brg,hna,
							  (case when hna = 0 then
								  0
							  else
									round(margin_persen::numeric*$factorial_obat,0)
							  end),
								round(margin_rp::numeric*$factorial_obat,0),
								round(selling::numeric*$factorial_obat,0),
							  ".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",
							 ".$periode_id_tujuan.", '".$periode_start."', '".$is_active."'
						FROM temp_mst_harga_perusahaan
						WHERE periode_id = ".$periode_id_asal." AND fgid = ".$fgid_asal." and ".$sqlasal;
        }
        if($vv == 'tarif_statis')
        {
          // simpan dulu di temporary table, supaya kalau acuan sama dengan tujuan tidak hilang karena di delete
          $sql_u[] = "CREATE TEMP TABLE temp_tarif_statis_group
						  AS 
						SELECT tsid,fgid,tarif,skb,periode_id, periode_start, is_active
						FROM tarif_statis_group
						WHERE periode_id = ".$periode_id_asal." AND fgid = ".$fgid_asal;               
                
          $sql_u[] = "DELETE FROM tarif_statis_group WHERE periode_id = ".$periode_id_tujuan." AND fgid = ".$fgid_tujuan;
          
          $factorial_tarif_statis = floatval($pengali['tarif_statis'])/100; //icep
          $sql_u[] = "INSERT INTO tarif_statis_group (tsid,fgid,tarif,skb,periode_id, periode_start, is_active)
						SELECT tsid,".$fgid_tujuan.", 
								round(tarif*$factorial_tarif_statis,0),
								round(skb*$factorial_tarif_statis,0),
								".$periode_id_tujuan.", '".$periode_start."', '".$is_active."'
						FROM temp_tarif_statis_group
						WHERE periode_id = ".$periode_id_asal." AND fgid = ".$fgid_asal;
        }
      }
    }
    
    /*echo '<pre>';
    print_r($sql_u);
    echo '</pre>';    
    die();*/
        
    $sql_u[] = "DROP TABLE IF EXISTS temp_laboratory_tarif";
    $sql_u[] = "DROP TABLE IF EXISTS temp_radiologi_tarif";
    $sql_u[] = "DROP TABLE IF EXISTS temp_hotel_tarif";
    $sql_u[] = "DROP TABLE IF EXISTS temp_adm_inap_tarif";
    $sql_u[] = "DROP TABLE IF EXISTS temp_adm_firm_group_inap";
    $sql_u[] = "DROP TABLE IF EXISTS temp_doctor_tarif_visite";    
    $sql_u[] = "DROP TABLE IF EXISTS temp_or_tarif_standard";
    $sql_u[] = "DROP TABLE IF EXISTS temp_or_room_tarif";    
    $sql_u[] = "DROP TABLE IF EXISTS temp_ob_room_tarif";
    $sql_u[] = "DROP TABLE IF EXISTS temp_mst_harga_perusahaan";
    $sql_u[] = "DROP TABLE IF EXISTS temp_tarif_statis_group";
    
    $base->db->beginTrans();
    
    if(is_array($sql_u))
    {
      foreach($sql_u as $xx => $sql)
      {
        $ok  = $base->dbquery($sql);
        if(!$ok) break;   
      }
    }

    if($base->db->debug == true)
    {
		$base->db->rollbackTrans();
		die('DEBUG');
    }   

    if ($ok)
	{
		$base->db->commitTrans();
		$msg = "Proses berhasil dilakukan.";
	}
    else
    {
		$base->db->rollbackTrans();
		$msg = "Proses gagal. Hubungi administrator sistem anda.";
    }
    
      die('<script language="javascript">alert(\''.$msg.'\');window.location.replace(\'?mod=kelas_tarif_clone&'.MYSID.'\');</script>');
    }
    // }}}

    function sub_laporan_penyamaan($base){
        $is_excel = $this->get_var('is_excel');
        $is_print = $this->get_var('is_print');
        if ($is_excel=='t'){
            $tpl      = $base->_get_tpl('laporan_penyamaan_xls.html');
            header('content-type: application/vnd.ms-excel');
            header('Content-Disposition: attachment; filename=laporan_penyamaan.'.xls);
        }else{
            if ($is_print == 't') {
              $tpl = $base->_get_tpl('laporan_penyamaan_prn.html');
            } else {
              $tpl = $base->_get_tpl('laporan_penyamaan.html');
            }
        }

        $tgl1 = $this->get_var('tgl1',date('d-m-Y'));
        $tgl2 = $this->get_var('tgl2',date('d-m-Y'));

        $tpl->defineDynamicBlock('row');

        $rs = $base->dbQuery("SELECT * FROM auth_history WHERE autgid = 25 AND date(create_time) BETWEEN date('{$tgl1}') AND date('{$tgl2}')");
        if ($rs->EOF) {
            $tpl->assign('row',"<tr align='center'><td colspan='11' bgcolor=\"#EEEEEE\"> Tidak Ada Data </td></tr>");
        }

        $no=1;
        while (!$rs->EOF) {
            $desc = explode("::", $rs->fields['description']);
            $l_change = explode("_", $desc[1]);
            $t_change = explode("_", $desc[2]);
            $trf = '';
            foreach ($t_change as $key => $value) {
                $trf .= "- ".$value."<br>";
            }
            $trf = substr($trf, 0,-6);

            $tpl->assignDynamic('row',array(
                'vno'           => $no,
                'vperiode1'     => $l_change[0],
                'vperiode2'     => $l_change[4],
                'vfgid1'     => $l_change[1],
                'vfgid2'     => $l_change[5],
                'vhcid1'     => $l_change[2],
                'vhcid2'     => $l_change[6],
                'vtid1'     => $l_change[3],
                'vtid2'     => $l_change[7],
                'vdesc'     => $desc[3],
                'trf'     => $trf,
                'vedit'     => date('d-m-Y H:i',strtotime($rs->fields['create_time'])),
                'vuser'     => $base->dbGetOne("SELECT name_real FROM  person WHERE pid = ".$rs->fields['create_id'])
            ));
                              
            $tpl->parseConcatDynamic('row');
            
            $rs->MoveNext();
            $no++;
        }

        $tpl->assign(array(
            'tgl1'         => $tgl1,
            'tgl2'         => $tgl2,
            
        ));

        $this->tpl = $tpl;  
    }
  
}

?>
