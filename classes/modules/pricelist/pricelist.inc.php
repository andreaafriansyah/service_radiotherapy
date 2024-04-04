<?php
/**
 * @author luki@terakorp.com
 * @last modified: 2006-11-10 12:47:26
 * Showing main App pricelist
 *
*/

class pricelist extends modules
{
  var $tpl = "";
  var $modname = "pricelist";
  var $pesan = "";

	var $msg = '';

  //parameter 'base' is a caller class that extends base class
    function pricelist(&$base,$submenu="")/*{{{*/
    {
    if (!defined("BASE_LOADED")) die("pricelist: base class not loaded");

    //run parent's constructor
    $this->modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("pricelist: no submenu '$submenu' function");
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
    else return;
  }/*}}}*/

  function sub_pricelist_main_menu($base)/*{{{*/
  {
    $tpl = $base->_get_tpl("sub_menu.html");
    $tpl->defineDynamicBlock('lst');

    $tpl->Assign('SUBMODULE',$base->getLang($this->modname));
    $menus = array(
      //$base->getLang('Kode Transaksi') => '?mod=pricelist&cmd=master_transaction&' . MYSID,
    );

    foreach ($menus as $k=>$v)
    {
      $tpl->assignDynamic('lst',array(
        'AHREF' => $v,
        'TITLE' => $k));
      $tpl->parseConcatDynamic('lst');
    }
    $this->tpl = $tpl;
  }/*}}}*/

  function sub_pricelist_menu ($base)/*{{{*/
  {
    $tpl = $base->_get_tpl("top_menu_sub2.html");
    $tpl->defineDynamicBlock('lst');
    $tpl->Assign(array(
        'SUBMODULENAME' => $base->getLang($this->modname)));

    $menus = array(
      $base->getLang('Lab Tariff')  => '?mod=upload_tarif_lab&' . MYSID,
      $base->getLang('Treatment Tariff')  => '?mod=poly_ctrl&cmd=setup_tarif&' . MYSID,
      $base->getLang('List All')  => '?mod=pricelist&cmd=list&' . MYSID,
      $base->getLang('Create From Template')  => '?mod=pricelist&cmd=create_copy&' . MYSID,
    );

    foreach ($menus as $k=>$v)
    {
      $tpl->assignDynamic('lst',array(
        'AHREF' => $v,
        'TITLE' => $k));
      $tpl->parseConcatDynamic('lst');
    }
    $this->tpl =& $tpl;

  }/*}}}*/


  function sub_create_copy ($base)/*{{{*/
  {
    $msg = '';
    if ($this->get_var('save') == 'y')
    {
      //check all params first ...
      if (($this->get_var('newfg') == '') ||
          ($this->get_var('source_fgid') == '') ||
          ($this->get_var('tariff') == '') ||
          (!is_array($this->get_var('tariff')))
         )
      {
        $msg = $this->get_error_msg($base);
      }
      else
      {
        foreach ($this->get_var('tariff') as $k=>$v)
        {
          if (floatval($v) <= 0)
          {
            $msg = $this->get_error_msg($base,"Please Set Price Diff.");
            break;
          }
        }
      }
      //
      if ($msg == '') //OK until now
      {
        //cek nama group sudah ada belum ...
        $sql = "SELECT * FROM firm_group a WHERE lower(a.fgname)=lower('".$this->get_var('newfg')."')";
        $rs = $base->dbquery($sql);
        if (!$rs->EOF)
        {
          $msg = $this->get_error_msg($base,"Pricelist already exists. Please select another.");
        }
      }
      //
      if ($msg == '') //OK
      {
        $periode_id = $this->get_var('periode_id');
		$periode_start = $base->dbgetone("SELECT periode_start FROM periode_tarif WHERE periode_id = ".$periode_id);
		$is_active = $base->dbgetone("SELECT is_active FROM periode_tarif WHERE periode_id = ".$periode_id);
		
        $pengali = $this->get_var('tariff');
        $sqli = array();
        $notes = '';
		
        //insert to firm_group, nanti ditimpah lagi, liat di bawah.
        $sqli[] = "INSERT INTO firm_group (fgname,price_notes,create_id,modify_id) 
					VALUES ('".$this->get_var('newfg')."','',".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.");";
				
        //tarif lab
        $factorial_lab = floatval($pengali['lab']);
        $notes = "LAB={$factorial_lab}X";
        $sqli[] = "INSERT INTO laboratory_tarif (lpid,hcid,fgid,create_id,modify_id,tarif,cost_dr,cost_jp,sales_bahp,cost_other,sales_rs,skb,kso,
												periode_id,periode_start,is_active) 
				  SELECT lpid,hcid,CURRVAL('firm_group_fgid_seq'),".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",
					  round(tarif*$factorial_lab,0),round(cost_dr*$factorial_lab,0),round(cost_jp*$factorial_lab,0),round(sales_bahp*$factorial_lab,0),
					  round(cost_other*$factorial_lab,0),round(sales_rs*$factorial_lab,0),round(skb*$factorial_lab,0),round(kso*$factorial_lab,0),
					  ".$periode_id.",'".$periode_start."','".$is_active."'
				  FROM laboratory_tarif 
				  WHERE fgid=".$this->get_var('source_fgid')." AND periode_id = ".$periode_id;
		  
        //tarif rad
        $factorial_rad = floatval($pengali['rad']);
        $notes .= " , RADIOLOGY={$factorial_rad}X";
        $sqli[] = "INSERT INTO radiologi_tarif (rsid,hcid,fgid,create_id,modify_id,tarif_khusus,cost_dr,cost_jp,sales_bahp,cost_other,sales_rs,skb,kso,
												periode_id,periode_start,is_active) 
				  SELECT rsid,hcid,CURRVAL('firm_group_fgid_seq'),".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",
					  round(tarif_khusus*$factorial_rad,0),round(cost_dr*$factorial_rad,0),round(cost_jp*$factorial_rad,0),round(sales_bahp*$factorial_rad,0),
					  round(cost_other*$factorial_rad,0),round(sales_rs*$factorial_rad,0),round(skb*$factorial_rad,0) ,round(kso*$factorial_rad,0) ,
					  ".$periode_id.",'".$periode_start."','".$is_active."'
				  FROM radiologi_tarif 
				  WHERE fgid=".$this->get_var('source_fgid')." AND periode_id = ".$periode_id;
				 
        //tarif treatment
        $factorial_poly = floatval($pengali['poly']);
        $notes .= " , TREATMENT={$factorial_poly}X";
        $sqli[] = "INSERT INTO poly_tdk_tarif (ptiid,hcid,ttid,fgid,create_id,modify_id,tarif_tdk,cost_dr,cost_jp,sales_bahp,cost_other,sales_rs,skb,kso,
												periode_id,periode_start,is_active) 
				   SELECT ptiid,hcid,ttid,CURRVAL('firm_group_fgid_seq'),".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",
					   round(tarif_tdk*$factorial_poly,0),round(cost_dr*$factorial_poly,0),round(cost_jp*$factorial_poly,0),round(sales_bahp*$factorial_poly,0),
					   round(cost_other*$factorial_poly,0),round(sales_rs*$factorial_poly,0),round(skb*$factorial_poly,0) ,round(kso*$factorial_poly,0),
					  ".$periode_id.",'".$periode_start."','".$is_active."'
				   FROM poly_tdk_tarif 
				   WHERE fgid=".$this->get_var('source_fgid')." AND periode_id = ".$periode_id;

        //tarif room
        $factorial_room = floatval($pengali['room']);
        $notes .= " , ROOM ={$factorial_room}X";
        $sqli[] = "INSERT INTO hotel_tarif (hcid,fgid,
											tarif,cost_jp,sales_bahp,cost_other,sales_rs,
											tarif_bayi,cost_jp_bayi,sales_bahp_bayi,cost_other_bayi,sales_rs_bayi,
											tarif_service,tarif_drjaga,skb,periode_id,periode_start,is_active) 
				  SELECT hcid,CURRVAL('firm_group_fgid_seq'),
				  
				  	  round(tarif*$factorial_room,0), round(cost_jp*$factorial_room,0), round(sales_bahp*$factorial_room,0), 
					  round(cost_other*$factorial_room,0), round(sales_rs*$factorial_room,0),
					  
				  	  round(tarif_bayi*$factorial_room,0), round(cost_jp_bayi*$factorial_room,0), round(sales_bahp_bayi*$factorial_room,0), 
					  round(cost_other_bayi*$factorial_room,0), round(sales_rs_bayi*$factorial_room,0),
					  
					  round(tarif_service*$factorial_room,0), round(tarif_drjaga*$factorial_room,0),round(skb*$factorial_room,0) ,
					  ".$periode_id.",'".$periode_start."','".$is_active."'
				  FROM hotel_tarif 
				  WHERE fgid=".$this->get_var('source_fgid')." AND periode_id = ".$periode_id;
		          
		//tarif administrasi rawat inap
        $factorial_adm = floatval($pengali['admroom']);
        $notes .= " , ADM ROOM ={$factorial_adm}X";
        $sqli[] = "INSERT INTO adm_inap_tarif (hcid,fgid,tarif_adm,periode_id,periode_start,is_active) 
				   SELECT hcid,CURRVAL('firm_group_fgid_seq'),round(tarif_adm*$factorial_adm,0),periode_id,periode_start,is_active 
				   FROM adm_inap_tarif 
				   WHERE fgid=".$this->get_var('source_fgid')." AND periode_id = ".$periode_id;
				   
		$afgid = $base->dbGetOne("SELECT MAX(afgid) FROM adm_firm_group_inap");
		$sqli[] = "INSERT INTO adm_firm_group_inap (afgid,fgid,periode_id,periode_start,is_active) 
					VALUES (".($afgid+1).",CURRVAL('firm_group_fgid_seq'),
              				".$periode_id.",'".$periode_start."','".$is_active."')";
		
        //tarif visite
        $factorial_visit = floatval($pengali['visit']);
        $notes .= " , VISIT ={$factorial_visit}X";
        $sqli[] = "INSERT INTO doctor_tarif_visite (pid,hcid,fgid,create_id,modify_id,tarif_khusus,tarif_khusus_p,skb,periode_id,periode_start,is_active) 
				  SELECT pid,hcid,CURRVAL('firm_group_fgid_seq'),".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",
						  round(tarif_khusus*$factorial_visit,0),round(tarif_khusus_p*$factorial_visit,0),round(skb*$factorial_visit,0) ,
						  ".$periode_id.",'".$periode_start."','".$is_active."'
				  FROM doctor_tarif_visite 
				  WHERE fgid=".$this->get_var('source_fgid')." AND periode_id = ".$periode_id;
        
        //tarif equipment
        $factorial_eq = floatval($pengali['eq']);
        $notes .= " , EQUIPMENT={$factorial_eq}X";
		$sqli[] = "INSERT INTO equipment_tarif (fgid,hcid,eqid,data,tarif_khusus,status,tarif_dokter,tarif_bahan_khusus,cost_dr,cost_jp,sales_bahp, cost_other,sales_rs,
							kso,create_id,modify_id, periode_id,periode_start,is_active) 
					SELECT CURRVAL('firm_group_fgid_seq'),hcid,eqid,data,round(tarif_khusus*$factorial_eq,0),status,
						  round(tarif_dokter*$factorial_eq,0),round(tarif_bahan_khusus*$factorial_eq,0),round(cost_dr*$factorial_eq,0),
						  round(cost_jp*$factorial_eq,0),round(sales_bahp*$factorial_eq,0),round(cost_other*$factorial_eq,0),round(sales_rs*$factorial_eq,0),
						  round(kso*$factorial_eq,0),
						  ".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid." ,
						  ".$periode_id.",'".$periode_start."','".$is_active."'
					FROM equipment_tarif 
					WHERE fgid=".$this->get_var('source_fgid')." AND periode_id = ".$periode_id;

        //tarif Operasi
        $factorial_or = floatval($pengali['operasi']);
        $notes .= " , OPERASI ={$factorial_or}X";		
        $sqli[] = "INSERT INTO or_tarif_standard 
						(hcid,tarif_kamar,kso,tarif_dokter,tarif_dokter2,
						 tarif_anastesi,
						 otdkid,ttid,fgid,
						 cost_dr,cost_jp, sales_bahp,cost_other,
						 sales_rs,
						 skb,cost_dr_ass,sales_rs_ass,
						 cost_dr_anas,sales_rs_anas,
						 cost_dr_ass_anas,sales_rs_ass_anas,
						 cost_dr_alat,sales_rs_alat,
						 cost_dr_res,sales_rs_res,
						 cost_dr1,sales_rs1,cost_dr2,sales_rs2,
						 cost_dr3,sales_rs3,cost_dr4,sales_rs4,
						 cost_dr5,sales_rs5,
						 modify_id,create_id, periode_id,periode_start,is_active) 
				   SELECT hcid,round(tarif_kamar*$factorial_or,0),round(kso*$factorial_or,0),round(tarif_dokter*$factorial_or,0),round(tarif_dokter2*$factorial_or,0),
				          round(tarif_anastesi*$factorial_or,0),
				   		  otdkid,ttid,CURRVAL('firm_group_fgid_seq'),
						  round(cost_dr*$factorial_or,0),round(cost_jp*$factorial_or,0),round(sales_bahp*$factorial_or,0),round(cost_other*$factorial_or,0),
						  round(sales_rs*$factorial_or,0),
						  round(skb*$factorial_or,0),round(cost_dr_ass*$factorial_or,0),round(sales_rs_ass*$factorial_or,0),
						  round(cost_dr_anas*$factorial_or,0),round(sales_rs_anas*$factorial_or,0),
						  round(cost_dr_ass_anas*$factorial_or,0),round(sales_rs_ass_anas*$factorial_or,0),
						  round(cost_dr_alat*$factorial_or,0),round(sales_rs_alat*$factorial_or,0),
						  round(cost_dr_res*$factorial_or,0),round(sales_rs_res*$factorial_or,0),
						  round(cost_dr1*$factorial_or,0),round(sales_rs1*$factorial_or,0),round(cost_dr2*$factorial_or,0),round(sales_rs2*$factorial_or,0),
						  round(cost_dr3*$factorial_or,0),round(sales_rs3*$factorial_or,0),round(cost_dr4*$factorial_or,0),round(sales_rs4*$factorial_or,0),
						  round(cost_dr5*$factorial_or,0),round(sales_rs5*$factorial_or,0),
						  ".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.", periode_id,periode_start,is_active
				   FROM or_tarif_standard 
				   WHERE fgid=".$this->get_var('source_fgid')." AND periode_id = ".$periode_id;

        //tarif persalinan
        $factorial_ob = floatval($pengali['persalinan']);
        $notes .= " , PERSALINAN ={$factorial_ob}X";
		// tinggal update (kalikan dengan factorialnya) aja, karena di tindakan sudah di insert
		$sqli[] = " UPDATE poly_tdk_tarif
					SET tarif_tdk = round((tarif_tdk / $factorial_poly) * $factorial_ob,0),
						cost_dr = round((cost_dr / $factorial_poly) * $factorial_ob,0),
						cost_jp = round((cost_jp / $factorial_poly) * $factorial_ob,0),
						sales_bahp = round((sales_bahp / $factorial_poly) * $factorial_ob,0),
						cost_other = round((cost_other / $factorial_poly) * $factorial_ob,0),
						sales_rs = round((sales_rs / $factorial_poly) * $factorial_ob,0),
						skb = round((skb / $factorial_poly) * $factorial_ob,0),
						kso = round((kso / $factorial_poly) * $factorial_ob,0)
					WHERE fgid =  CURRVAL('firm_group_fgid_seq')  AND periode_id = ".$periode_id." AND
						  ptiid IN (SELECT ptiid FROM poly_tdk_list_sub WHERE ptsid IN (28)) ";
						  
		// kamar persalinan
		$sqli[] = "INSERT INTO ob_room_tarif (hcid,obrid,tarif, fgid,
						  periode_id, periode_start, is_active)
				  SELECT hcid,obrid,round(tarif*$factorial_ob,0), CURRVAL('firm_group_fgid_seq'),
					 	periode_id,periode_start,is_active
				  FROM ob_room_tarif
				  WHERE fgid=".$this->get_var('source_fgid')." AND periode_id = ".$periode_id;
		
				
        //tarif Obat
        $factorial_obat = floatval($pengali['obat']);
        $notes .= " , OBAT ={$factorial_obat}X";		
        $sqli[] = "INSERT INTO mst_harga_perusahaan 
						 (hcid,fgid,kode_brg,
						  hna,
						  margin_persen,
						  margin_rp,
						  selling,
						  create_id,modify_id, periode_id,periode_start,is_active) 
				   SELECT hcid,CURRVAL('firm_group_fgid_seq'),kode_brg,
				   		  hna,
						  (case when hna = 0 then
						  		0
						  else
				   		  		((round(selling::numeric*$factorial_obat,0)-hna) / hna) * 100
						  end),
				   		  round(selling::numeric*$factorial_obat,0)-hna,
				   		  round(selling::numeric*$factorial_obat,0),
						  ".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.", periode_id,periode_start,is_active
				   FROM mst_harga_perusahaan 
				   WHERE fgid=".$this->get_var('source_fgid')." AND periode_id = ".$periode_id;
		   
        //tarif statis
        $factorial_tarif_statis = floatval($pengali['tarif_statis']);
        $notes .= " , ADM PENDAFTARAN ={$factorial_tarif_statis}X";		
        $sqli[] = "INSERT INTO tarif_statis_group 
						 (tsid,fgid,tarif,skb,periode_id, periode_start, is_active) 
				   SELECT tsid,CURRVAL('firm_group_fgid_seq'),round(tarif*$factorial_or,0),round(skb*$factorial_or,0),periode_id, periode_start, is_active
				   FROM tarif_statis_group 
				   WHERE fgid=".$this->get_var('source_fgid')." AND periode_id = ".$periode_id;
				   
        //lengkapi price_notes
        $sql = "SELECT fgname FROM firm_group WHERE fgid=".$this->get_var('source_fgid');
        $src_group = $base->dbGetOne($sql);
        $sqli[0] = "INSERT INTO firm_group (fgname,price_notes,create_id,modify_id) VALUES ('".$this->get_var('newfg')."','Template={$src_group} , $notes',".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.");";

		//echo '<pre>';
		//print_r($sqli);
		//echo '</pre>';
		
		//die();
		
        $ret = $base->array_trans_execute($sqli);

        if ($ret == '') //OK
          $msg = "<b>CREATE OK.</b><br>\r\n";
        else //ERROR
          $msg = $this->get_error_msg($base,$ret);
      }
    }
    
    $tpl = $base->_get_tpl('pricelist_create_copy.html');
    $tpl->defineDynamicBlock(array('row'));

    $sql = "SELECT fgname,fgid FROM firm_group a ORDER BY fgid";
    $rs = $base->dbquery($sql);
    $sfg = $rs->GetMenu2('source_fgid','',false);

	$curr_periode_id = $base->dbgetone("select MAX(periode_id) FROM periode_tarif WHERE periode_start <= now()"); 
	$periode_id = $this->get_var('periode_id',$curr_periode_id);  
	$sql4 = "SELECT periode_name||' [Start : '||to_char(periode_start,'dd-Mon-yyyy hh24:mi:ss')||']',periode_id 
	 		FROM periode_tarif 
			ORDER BY periode_start DESC";
	$rs4  = $base->dbQuery($sql4);
	$cmb_periode =  $rs4->getMenu2('periode_id',$periode_id,false,false,0, 'id="periode_id" class="textbox"');
  
    $tpl->Assign(array(
		'SID' => MYSID,
		'CMBPERIODETARIF' => $cmb_periode,
		'CGCOMBO' => $tfg,
		'TPLCOMBO' => $sfg,
		'SHOWCG' => 'none',
		'SHOWNEW' => '',
		'CMD' => 'create_copy',
		'MODE' => 'Create',
		'MSG' => $msg,
		'TITLE' => 'Buat Group Tarif Dari Template',
    ));

    //list of available tariffs
    $arr_tariff = array(
      'Tarif Laboratorium' => 'lab',
      'Tarif Radiology' => 'rad',
      'Tarif Tindakan' => 'poly',
      'Tarif Kamar' => 'room',
      'Tarif ADM Rawat Inap' => 'admroom',
      'Tarif Visite' => 'visit',
      'Tarif Alat' => 'eq',
      'Tarif Operasi' => 'operasi',
      'Tarif Persalinan & Kamar Persalinan' => 'persalinan',
      'Tarif Obat' => 'obat',
      'Tarif ADM Pendaftaran' => 'tarif_statis',
    );

    foreach ($arr_tariff as $k=>$v)
    {
      $tpl->assignDynamic('row',array(
        'TYPE' => $k,
        'NAME' => 'tariff['.$v.']',
      ));
      $tpl->parseConcatDynamic('row');
    }
    
    $this->tpl = $tpl;

  }/*}}}*/

  function sub_list ($base)/*{{{*/
  {
	 	$tpl = $base->_get_tpl('group_tarif.html');
		$tpl->defineDynamicBlock('row');
		$fgname = $this->get_var('fgname');
		
		$addsql="";
		if($fgname) $addsql .= " and lower(fgname) like lower('%{$fgname}%')";
		
		$sql = "SELECT fgname,list_company_in_group(fgid) AS member 
            	FROM firm_group
				WHERE 1=1 {$addsql} 
				ORDER BY fgid";
		
		$p = new TeraNavbar($base,'row');
		$p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...
		if ($this->get_var('xls') == 'yes')
		{
			$rs = $base->dbquery($sql); //ngga ada paging
		}
        else
        {
			$base->kcfg['maxnum']=10;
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

		if($rs->EOF)
		{
			$tpl->assign('row', $base->getLang('Tidak ada data'));
			$tpl->assign('PREVNEXT','');
		} else {
			$no = ($this->get_var('row')*$base->kcfg['maxnum'])+1;
			while(!$rs->EOF)
			{
				$tpl->assignDynamic('row', array(
					'no'=>$no++,
					'vname'=>$rs->fields['fgname'],
					'vmember'=>$rs->fields['member'],
				));
		
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}
		}
		
		$tpl->assign(array(
			'TITILE'=>$base->getLang('Group Tarif'),
			'Group Tarif'=>$base->getLang('Daftar Group Tarif'),
			'Name'=>$base->getLang('Name'),
			'Member'=>$base->getLang('Member'),
			'fgname'=>$fgname,
			'Tutup'=>$base->getLang('Tutup'),
			'sid'=>MYSID
		));
		
		$this->tpl = $tpl;
	  
	  /*
	  $base->db->debug = true;
    loadclass('modules.autogen');
    $tpl = $base->_get_tpl('one_var.html');
    $urladd = "?mod=finance_ap&cmd=input_ap&__submenu=5";
    $key = strtolower($this->get_var('key'));
    //$tpl->Assign('ONE',"<form id=x name=x><input type=button class=buttons onClick=\"location.replace('?mod=finance_ap&cmd=input_ap&".MYSID."')\" value=\"Add A/P Purchasing\"></form><br>");
    //$tpl->parseConcat();
    $sql = "SELECT fgname,list_company_in_group(fgid) AS member 
            FROM firm_group ORDER BY fgid";
    //hack: set global values for autogen
    $ag = new autogen($base,'dummy');
    $ag->sub_preprocess($base,'event','list');
    //hack: replace sql from us
    $ag->modval['list']['sql'] = $sql;
    $ag->modval['list']['orderby'] = "f[fgname]=y";
    $ag->modval['list']['gridHeader'] = "f[]=Name&f[]=Member";
    $ag->modval['list']['add_url'] = "";
    $ag->modval['list']['del_url'] = "";
    $ag->modval['list']['edit_url'] = "";
    $ag->modval['list']['row_pkey'] = "f[]=fgid";
    //$ag->modval['list']['filter_fields'] = "f[mystatus@eq@2]=Not Processed&f[mystatus@eq@1]=Rejected&f[mystatus@eq@3]=Tobe Approved by Manajer&f[mystatus@eq@4]=Approved&f[mystatus@neq@-1]=ALL";

    //export to excell
    $ag->modval['list']['export_xls'] = 'y';

    //$ag->modval['list']['search_date_range'] = "f[gaa.mydate]=y";
    $ag->modval['list']['search_fields'] = "f[fgname]=Name";



    $ag->do_list($base);
    $tpl->assign('ONE',$ag->tpl,'template');

    $this->tpl = $tpl;
	*/
  }/*}}}*/
  
  function get_error_msg ($base,$msg="Please Fill All Fields")/*{{{*/
  {
		return "<script language=\"javascript\">alert ('$msg');</script><font color=red><b>$msg</b></font><br>\r\n";
  }/*}}}*/
  
  function sub_markup_tarif($base)/*{{{*/
  {
	  $action 	= $this->get_var("action");
	  $fgid 	= $this->get_var("fgid");
	  
	  if($action=='')
	  {
		  	$tpl = $base->_get_tpl('pricelist_markup_tarif.html');
    		$tpl->defineDynamicBlock(array('row'));
			
			$sql_cb = "select fgname,fgid from firm_group order by fgid";
			$rs_cb = $base->dbquery($sql_cb);			
			$cmb_group = $rs_cb->getmenu2('fgid',$fgid,true,false,0,'class="textbox" id="fgid" onChange="ubah(this.selectedIndex);"');	

			$curr_periode_id = $base->dbgetone("select MAX(periode_id) FROM periode_tarif WHERE periode_start <= now()"); 
			$periode_id = $this->get_var('periode_id',$curr_periode_id);  
			$sql4 = "SELECT periode_name||' [Start : '||to_char(periode_start,'dd-Mon-yyyy hh24:mi:ss')||']',periode_id 
			 		 FROM periode_tarif ORDER BY periode_start DESC";
			$rs4  = $base->dbQuery($sql4);
			$cmb_periode =  $rs4->getMenu2('periode_id',$periode_id,false,false,0, 'id="periode_id" class="textbox"');
			
    		$tpl->assign(array(
				'TITLE' 			=> $base->getLang('Perubahan Group Tarif'),
				'Group'				=> $base->getLang('Group Tarif'),
				'NamaGroup'			=> $base->getLang('Ubah Nama Group Tarif'),
				'Perubahan Tarif'	=> $base->getLang('Perubahan Tarif'),
				'CGCOMBO'			=> $cmb_group,
				'CMBPERIODETARIF' => $cmb_periode,
			));
			
			//list of available tariffs
			$arr_tariff = array(
			  'Tarif Laboratorium' => 'lab',
			  'Tarif Radiology' => 'rad',
			  'Tarif Tindakan' => 'poly',
			  'Tarif Kamar' => 'room',
			  'Tarif ADM Rawat Inap' => 'admroom',
			  'Tarif Visite' => 'visit',
			  'Tarif Alat' => 'eq',
			  'Tarif Operasi' => 'operasi',
			  'Tarif Persalinan & Kamar Persalinan' => 'persalinan',
			  'Tarif Obat' => 'obat',
			  'Tarif ADM Pendaftaran' => 'tarif_statis',
			);
		
			foreach ($arr_tariff as $k=>$v)
			{
			  $tpl->assignDynamic('row',array(
				'TYPE' => $k,
				'NAME' => 'tariff['.$v.']',
			  ));
			  $tpl->parseConcatDynamic('row');
			}
			
		  	$this->tpl = $tpl;
	  }
	  else
	  {
		  	if($fgid!='')
			{
				//$base->db->debug = true;
				
        		$periode_id = $this->get_var('periode_id');
				$namagroup 	= $this->get_var("namagroup");
				$tariff 	= $this->get_var("tariff");
				
				$base->db->beginTrans();
				
				if($namagroup!='')
				{
					$sqlgroup = "UPDATE firm_group SET fgname = '".$namagroup."' WHERE fgid = ".$fgid;
					$ok = $base->dbquery($sqlgroup);
				}
				
				$ada = false;			
				foreach($tariff as $mytipe => $value)				
				{
					if($value != 1 && $value != '')
					{
						$ada = true;
						if($mytipe=='lab')
						{
							$mysql = "UPDATE laboratory_tarif 
									  SET tarif = ".$value." * tarif,
									  	  tarif_p = ".$value." * tarif_p,
									  	  cost_dr = ".$value." * cost_dr,
									  	  cost_jp = ".$value." * cost_jp,
									  	  sales_bahp = ".$value." * sales_bahp,
									  	  cost_other = ".$value." * cost_other,
									  	  sales_rs = ".$value." * sales_rs,
									  	  skb = ".$value." * skb,
									  	  kso = ".$value." * kso
									  WHERE fgid = ".$fgid." AND periode_id = ".$periode_id;
						}
						if($mytipe=='rad')
						{
							$mysql = "UPDATE radiologi_tarif 
									  SET tarif_khusus = ".$value." * tarif_khusus,
									  	  tarif_khusus_p = ".$value." * tarif_khusus_p,
									  	  cost_dr = ".$value." * cost_dr,
									  	  cost_jp = ".$value." * cost_jp,
									  	  sales_bahp = ".$value." * sales_bahp,
									  	  cost_other = ".$value." * cost_other,
									  	  sales_rs = ".$value." * sales_rs,
									  	  skb = ".$value." * skb,
									  	  kso = ".$value." * kso
									  WHERE fgid = ".$fgid." AND periode_id = ".$periode_id;
						}
						if($mytipe=='poly')
						{
							$mysql = "UPDATE poly_tdk_tarif 
									  SET tarif_tdk = ".$value." * tarif_tdk,
									  	  tarif_tdk_p = ".$value." * tarif_tdk_p,
									  	  cost_dr = ".$value." * cost_dr,
									  	  cost_jp = ".$value." * cost_jp,
									  	  sales_bahp = ".$value." * sales_bahp,
									  	  cost_other = ".$value." * cost_other,
									  	  sales_rs = ".$value." * sales_rs,
									  	  skb = ".$value." * skb,
									  	  kso = ".$value." * kso
									  WHERE fgid = ".$fgid." AND periode_id = ".$periode_id;
						}
						if($mytipe=='room')
						{
							$mysql = "UPDATE hotel_tarif 
									  SET tarif = ".$value." * tarif,
									  	  cost_jp = ".$value." * cost_jp,
									  	  sales_bahp = ".$value." * sales_bahp,
									  	  cost_other = ".$value." * cost_other,
									  	  sales_rs = ".$value." * sales_rs,
										  
										  tarif_bayi = ".$value." * tarif_bayi,
									  	  cost_jp_bayi = ".$value." * cost_jp_bayi,
									  	  sales_bahp_bayi = ".$value." * sales_bahp_bayi,
									  	  cost_other_bayi = ".$value." * cost_other_bayi,
									  	  sales_rs_bayi = ".$value." * sales_rs_bayi,
										  
									  	  tarif_service = ".$value." * tarif_service,
									  	  tarif_drjaga = ".$value." * tarif_drjaga,
									  	  skb = ".$value." * skb,
										  kso = ".$value." * kso
									  WHERE fgid = ".$fgid." AND periode_id = ".$periode_id;
						}
						if($mytipe=='admroom')
						{
							$mysql = "UPDATE adm_inap_tarif 
									  SET tarif_adm = ".$value." * tarif_adm
									  WHERE fgid = ".$fgid." AND periode_id = ".$periode_id;
						}
						if($mytipe=='visit')
						{
							$mysql = "UPDATE doctor_tarif_visite 
									  SET tarif_khusus = ".$value." * tarif_khusus,
									  	  tarif_khusus_p = ".$value." * tarif_khusus_p,
									  	  skb = ".$value." * skb
									  WHERE fgid = ".$fgid." AND periode_id = ".$periode_id;
						}
						if($mytipe=='eq')
						{
							$mysql = "UPDATE equipment_tarif 
									  SET tarif_khusus = ".$value." * tarif_khusus,
									  	  tarif_khusus_p = ".$value." * tarif_khusus_p,
									  	  tarif_dokter = ".$value." * tarif_dokter,
									  	  tarif_bahan_khusus = ".$value." * tarif_bahan_khusus,
									  	  cost_dr = ".$value." * cost_dr,
									  	  cost_jp = ".$value." * cost_jp,
									  	  sales_bahp = ".$value." * sales_bahp,
									  	  cost_other = ".$value." * cost_other,
									  	  sales_rs = ".$value." * sales_rs,
									  	  skb = ".$value." * skb,
									  	  kso = ".$value." * kso
									  WHERE fgid = ".$fgid." AND periode_id = ".$periode_id;
						}
						if($mytipe=='operasi')
						{
							$mysql = "UPDATE or_tarif_standard 
									  SET tarif_kamar = ".$value." * tarif_kamar,
									  	  kso = ".$value." * kso,
									  	  tarif_dokter = ".$value." * tarif_dokter,
									  	  tarif_dokter2 = ".$value." * tarif_dokter2,
									  	  tarif_anastesi = ".$value." * tarif_anastesi,
										  tarif_anastesi2 = ".$value." * tarif_anastesi2,
										  tarif_dokter_p = ".$value." * tarif_dokter_p,
										  tarif_kamar_p = ".$value." * tarif_kamar_p,
									  	  cost_dr = ".$value." * cost_dr,
									  	  cost_jp = ".$value." * cost_jp,
									  	  sales_bahp = ".$value." * sales_bahp,
									  	  cost_other = ".$value." * cost_other,
									  	  sales_rs = ".$value." * sales_rs,
										  cost_dr_ass = ".$value." * cost_dr_ass,
										  sales_rs_ass = ".$value." * sales_rs_ass,
										  cost_dr_anas = ".$value." * cost_dr_anas,
										  sales_rs_anas = ".$value." * sales_rs_anas,
										  cost_dr_ass_anas = ".$value." * cost_dr_ass_anas,
										  sales_rs_ass_anas = ".$value." * sales_rs_ass_anas,
										  cost_dr_alat = ".$value." * cost_dr_alat,
										  sales_rs_alat = ".$value." * sales_rs_alat,
										  cost_dr_res = ".$value." * cost_dr_res,
										  sales_rs_res = ".$value." * sales_rs_res,
										  cost_dr1 = ".$value." * cost_dr1,
										  sales_rs1 = ".$value." * sales_rs1,
										  cost_dr2 = ".$value." * cost_dr2,
										  sales_rs2 = ".$value." * sales_rs2,
										  cost_dr3 = ".$value." * cost_dr3,
										  sales_rs3 = ".$value." * sales_rs3,
										  cost_dr4 = ".$value." * cost_dr4,
										  sales_rs4 = ".$value." * sales_rs4,
										  cost_dr5 = ".$value." * cost_dr5,
										  sales_rs5 = ".$value." * sales_rs5
									  WHERE fgid = ".$fgid." AND periode_id = ".$periode_id;
						}
						if($mytipe=='persalinan')
						{
							// kenapa hitungannya aneh? karena pada poly_tdk_tarif ada triger yang update ke persalinan
							$mysql = " UPDATE poly_tdk_tarif
										SET tarif_tdk = round((tarif_tdk / ".$tariff['poly'].") * ".$value.",0),
											cost_dr = round((cost_dr / ".$tariff['poly'].") * ".$value.",0),
											cost_jp = round((cost_jp / ".$tariff['poly'].") * ".$value.",0),
											sales_bahp = round((sales_bahp / ".$tariff['poly'].") * ".$value.",0),
											cost_other = round((cost_other / ".$tariff['poly'].") * ".$value.",0),
											sales_rs = round((sales_rs / ".$tariff['poly'].") * ".$value.",0),
											skb = round((skb / ".$tariff['poly'].") * ".$value.",0),
											kso = round((kso / ".$tariff['poly'].") * ".$value.",0)
										WHERE fgid =  ".$fgid." AND
											  ptiid IN (SELECT ptiid FROM poly_tdk_list_sub WHERE ptsid IN (23)) AND 
											  periode_id = ".$periode_id;											  
							$ok = $base->dbquery($mysql);
							// kamar persalinan
							$mysql = "UPDATE ob_room_tarif
										SET tarif = ".$value." * tarif 
										WHERE fgid= ".$fgid." AND periode_id = ".$periode_id;
						}
						if($mytipe=='obat')		
						{
							$mysql = "UPDATE mst_harga_perusahaan 
									  SET hna = ".$value." * hna,
										  margin_persen = ".$value." * margin_persen,
										  margin_rp = ".$value." * margin_rp,
										  selling = ".$value." * selling
									 WHERE fgid= ".$fgid." AND periode_id = ".$periode_id;
						}
						if($mytipe=='tarif_statis')		
						{
							$mysql = "UPDATE tarif_statis_group 
									  SET tarif = ".$value." * tarif,
										  skb = ".$value." * skb
									 WHERE fgid= ".$fgid." AND periode_id = ".$periode_id;
						}
						$ok = $base->dbquery($mysql);
						if(!$ok) break;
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
					$msg = "Data BERHASIL disimpan.";
				}
				else
				{
					$base->db->rollBackTrans();
					if($ada)
						$msg = "Data GAGAL disimpan.";
					else
						$msg = "Tidak ada perubahan data.";
				}
			}
			else
			{
					$msg = "Pilih Group Perusahaan terlebih dahulu.";
			}
			die("<script>alert('".$msg."');window.location.replace('?mod=pricelist&cmd=markup_tarif&".MYSID."');</script>");
	  }
  }/*}}}*/


  function sub_markup_tarif_wizard($base)/*{{{*/
  {

    # if ( $_SESSION['userdata']->pid == 1 ) $base->db->debug = true;

    $action = $this->get_var("action");
    $fgid   = $this->get_var("fgid");
    
    if( $action == '' )
    {
      $tpl = $base->_get_tpl('pricelist_markup_tarif_wizard.html');
      $tpl->defineDynamicBlock(array('row'));
      
      $sql_cb = "SELECT fgname,fgid FROM firm_group ORDER by fgid";
      $rs_cb = $base->dbquery($sql_cb);     
      $cmb_group = $rs_cb->getmenu2('fgid',$fgid,true,false,0,'class="textbox" id="fgid" onChange="ubah(this.selectedIndex);"');

      $curr_periode_id = $base->dbgetone("SELECT MAX(periode_id) FROM periode_tarif WHERE periode_start <= now()"); 
      $periode_id = $this->get_var('periode_id',$curr_periode_id);  
      $sql4 = "SELECT periode_name||' [Start : '||to_char(periode_start,'dd-Mon-yyyy hh24:mi:ss')||']',periode_id 
                FROM periode_tarif ORDER BY periode_start DESC";
      $rs4  = $base->dbQuery($sql4);
      $cmb_periode =  $rs4->getMenu2('periode_id','',true,false,0, 'id="periode_id" class="textbox"');
      
      $tpl->assign(array(
        'TITLE'           => $base->getLang('Perubahan Group Tarif (Wizard)'),
        'Group'           => $base->getLang('Group Tarif'),
        'NamaGroup'       => $base->getLang('Ubah Nama Group Tarif'),
        'Perubahan Tarif' => $base->getLang('Perubahan Tarif'),
        'CGCOMBO'         => $cmb_group,
        'CMBPERIODETARIF' => $cmb_periode,
      ));
      
      # list of available tariffs
      $arr_tariff = array(
        'Tarif Laboratorium'                  => 'lab',
        'Tarif Radiology'                     => 'rad',
        'Tarif Tindakan'                      => 'poly',
        'Tarif Kamar'                         => 'room',
        'Tarif ADM Rawat Inap'                => 'admroom',
        'Tarif Visite'                        => 'visit',
        'Tarif Alat'                          => 'eq',
        'Tarif Operasi'                       => 'operasi',
        'Tarif Persalinan & Kamar Persalinan' => 'persalinan',
        'Tarif Obat'                          => 'obat',
        'Tarif ADM Pendaftaran'               => 'tarif_statis',
      );
    
      foreach ( $arr_tariff as $k => $v )
      {
        $tpl->assignDynamic('row',array(
          'TYPE' => $k,
          'NAME' => 'tariff['.$v.']',
        ));
        $tpl->parseConcatDynamic('row');
      }
      
        $this->tpl = $tpl;
    }
    else
    {
      if($fgid!='')
      {
        $periode_id = $this->get_var('periode_id');
        $tariff     = $this->get_var("tariff");

        $update_all_group = $this->get_var("update_all_group"); /* 1 = Update semua group tarif, 0 = Hanya group tarifg yg dipilih */
        $opsi_tarif       = $this->get_var("opsi_tarif");       /* 1 = Dari harga dasar, 0 = Dari harga masing2 group tarif */

        if ( $update_all_group == '1' )
        {
          $fgids = $base->dbGetOne("SELECT array_to_string(array_agg(fgid),',') FROM firm_group");
        }

        $base->db->beginTrans();

        $ada = false;

        $sql_u = array();

        foreach($tariff as $mytipe => $value)
        {
          if($value != '')
          {
            $value = ($value/100)+1; # inputnya dalam persentase

            $ada = true;

            if($mytipe=='lab')
            {
              if ( $update_all_group == '1' )
              {
                if ( $opsi_tarif == '1' ) /* dari harga standar */
                {
                  /* get tarif standard */
                  $temp = "CREATE TEMP TABLE temp_lab_tarif AS 
                          SELECT ($value * COALESCE(tarif,0)) as tarif,
                                 ($value * COALESCE(tarif_p,0)) as tarif_p,
                                 ($value * COALESCE(cost_dr,0)) as cost_dr,
                                 ($value * COALESCE(cost_jp,0)) as cost_jp,
                                 ($value * COALESCE(sales_bahp,0)) as sales_bahp,
                                 ($value * COALESCE(cost_other,0)) as cost_other,
                                 ($value * COALESCE(sales_rs,0)) as sales_rs,
                                 ($value * COALESCE(skb,0)) as skb,
                                 ($value * COALESCE(kso,0)) as kso
                                 , hcid, lpid
                          FROM laboratory_tarif
                          WHERE periode_id = $periode_id AND fgid = 1";
                  $base->dbQuery($temp);

                  $mysql = "UPDATE laboratory_tarif 
                            SET tarif = a.tarif,
                                tarif_p = a.tarif_p,
                                cost_dr = a.cost_dr,
                                cost_jp = a.cost_jp,
                                sales_bahp = a.sales_bahp,
                                cost_other = a.cost_other,
                                sales_rs = a.sales_rs,
                                skb = a.skb,
                                kso = a.kso
                            FROM temp_lab_tarif a
                            WHERE laboratory_tarif.hcid = a.hcid AND laboratory_tarif.lpid = a.lpid
                              AND laboratory_tarif.fgid IN (".trim($fgids).") AND laboratory_tarif.periode_id = ".$periode_id;

                  $sql_u[] = "DROP TABLE IF EXISTS temp_lab_tarif";
                }
                else /* dari masing2 harga group tarifnya */
                {
                  $mysql = "UPDATE laboratory_tarif 
                            SET tarif = ".$value." * tarif,
                                tarif_p = ".$value." * tarif_p,
                                cost_dr = ".$value." * cost_dr,
                                cost_jp = ".$value." * cost_jp,
                                sales_bahp = ".$value." * sales_bahp,
                                cost_other = ".$value." * cost_other,
                                sales_rs = ".$value." * sales_rs,
                                skb = ".$value." * skb,
                                kso = ".$value." * kso
                            WHERE fgid IN (".trim($fgids).") AND periode_id = ".$periode_id;
                }
              }
              else
              {
                $mysql = "UPDATE laboratory_tarif 
                          SET tarif = ".$value." * tarif,
                              tarif_p = ".$value." * tarif_p,
                              cost_dr = ".$value." * cost_dr,
                              cost_jp = ".$value." * cost_jp,
                              sales_bahp = ".$value." * sales_bahp,
                              cost_other = ".$value." * cost_other,
                              sales_rs = ".$value." * sales_rs,
                              skb = ".$value." * skb,
                              kso = ".$value." * kso
                          WHERE fgid = ".$fgid." AND periode_id = ".$periode_id;
              }
            }
            if($mytipe=='rad')
            {
              if ( $update_all_group == '1' )
              {
                if ( $opsi_tarif == '1' ) /* dari harga standar */
                {
                  /* get tarif standard */
                  $tarif_std = $base->dbQuery("CREATE TEMP TABLE temp_rad_tarif AS 
                                               SELECT
                                                ($value * COALESCE(tarif_khusus,0)) as tarif_khusus,
                                                ($value * COALESCE(tarif_khusus_p,0)) as tarif_khusus_p,
                                                ($value * COALESCE(cost_dr,0)) as cost_dr,
                                                ($value * COALESCE(cost_jp,0)) as cost_jp,
                                                ($value * COALESCE(sales_bahp,0)) as sales_bahp,
                                                ($value * COALESCE(cost_other,0)) as cost_other,
                                                ($value * COALESCE(sales_rs,0)) as sales_rs,
                                                ($value * COALESCE(skb,0)) as skb,
                                                ($value * COALESCE(kso,0)) as kso, hcid, rsid
                                               FROM radiologi_tarif 
                                               WHERE fgid = 1 AND periode_id = $periode_id");

                  $mysql = "UPDATE radiologi_tarif 
                            SET tarif_khusus = a.tarif_khusus,
                                tarif_khusus_p = a.tarif_khusus_p,
                                cost_dr = a.cost_dr,
                                cost_jp = a.cost_jp,
                                sales_bahp = a.sales_bahp,
                                cost_other = a.cost_other,
                                sales_rs = a.sales_rs,
                                skb = a.skb,
                                kso = a.kso
                            FROM temp_rad_tarif a
                            WHERE radiologi_tarif.hcid = a.hcid AND radiologi_tarif.rsid = a.rsid
                              AND radiologi_tarif.fgid IN (".trim($fgids).") AND radiologi_tarif.periode_id = ".$periode_id;

                  $sql_u[] = "DROP TABLE IF EXISTS temp_rad_tarif";
                }
                else /* dari masing2 harga group tarifnya */
                {
                  $mysql = "UPDATE radiologi_tarif 
                            SET tarif_khusus = ".$value." * tarif_khusus,
                                tarif_khusus_p = ".$value." * tarif_khusus_p,
                                cost_dr = ".$value." * cost_dr,
                                cost_jp = ".$value." * cost_jp,
                                sales_bahp = ".$value." * sales_bahp,
                                cost_other = ".$value." * cost_other,
                                sales_rs = ".$value." * sales_rs,
                                skb = ".$value." * skb,
                                kso = ".$value." * kso
                            WHERE fgid IN (".trim($fgids).") AND periode_id = ".$periode_id;
                }
              }
              else
              {
                $mysql = "UPDATE radiologi_tarif 
                          SET tarif_khusus = ".$value." * tarif_khusus,
                              tarif_khusus_p = ".$value." * tarif_khusus_p,
                              cost_dr = ".$value." * cost_dr,
                              cost_jp = ".$value." * cost_jp,
                              sales_bahp = ".$value." * sales_bahp,
                              cost_other = ".$value." * cost_other,
                              sales_rs = ".$value." * sales_rs,
                              skb = ".$value." * skb,
                              kso = ".$value." * kso
                          WHERE fgid = ".$fgid." AND periode_id = ".$periode_id;
              }
            }
            if($mytipe=='poly')
            {
              if ( $update_all_group == '1' )
              {
                if ( $opsi_tarif == '1' ) /* dari harga standar */
                {
                  /* get tarif standard */
                  $tarif_std = $base->dbQuery("CREATE TEMP TABLE temp_tdk_tarif AS
                                               SELECT
                                                ($value * COALESCE(tarif_tdk,0)) as tarif_tdk,
                                                ($value * COALESCE(tarif_tdk_p,0)) as tarif_tdk_p,
                                                ($value * COALESCE(cost_dr,0)) as cost_dr,
                                                ($value * COALESCE(cost_jp,0)) as cost_jp,
                                                ($value * COALESCE(sales_bahp,0)) as sales_bahp,
                                                ($value * COALESCE(cost_other,0)) as cost_other,
                                                ($value * COALESCE(sales_rs,0)) as sales_rs,
                                                ($value * COALESCE(skb,0)) as skb,
                                                ($value * COALESCE(kso,0)) as kso, hcid, ptiid, ttid
                                               FROM poly_tdk_tarif 
                                               WHERE fgid = 1 AND periode_id = $periode_id");

                  # SESUAIKAN ID PTSID!!
                  $mysql = "UPDATE poly_tdk_tarif 
                            SET tarif_tdk = b.tarif_tdk,
                                tarif_tdk_p = b.tarif_tdk_p,
                                cost_dr = b.cost_dr,
                                cost_jp = b.cost_jp,
                                sales_bahp = b.sales_bahp,
                                cost_other = b.cost_other,
                                sales_rs = b.sales_rs,
                                skb = b.skb,
                                kso = b.kso
                            FROM temp_tdk_tarif b, poly_tdk_list_sub x
                            WHERE poly_tdk_tarif.hcid = b.hcid AND poly_tdk_tarif.ptiid = b.ptiid AND poly_tdk_tarif.ttid = b.ttid
                              AND poly_tdk_tarif.fgid IN (".trim($fgids).") AND poly_tdk_tarif.periode_id = ".$periode_id." AND x.ptiid = b.ptiid AND x.ptsid NOT IN (382)";

                  $sql_u[] = "DROP TABLE IF EXISTS temp_tdk_tarif";
                }
                else /* dari masing2 harga group tarifnya */
                {
                  $mysql = "UPDATE poly_tdk_tarif 
                            SET tarif_tdk = ".$value." * tarif_tdk,
                                tarif_tdk_p = ".$value." * tarif_tdk_p,
                                cost_dr = ".$value." * cost_dr,
                                cost_jp = ".$value." * cost_jp,
                                sales_bahp = ".$value." * sales_bahp,
                                cost_other = ".$value." * cost_other,
                                sales_rs = ".$value." * sales_rs,
                                skb = ".$value." * skb,
                                kso = ".$value." * kso
                            WHERE fgid IN (".trim($fgids).") AND periode_id = ".$periode_id;
                }
              }
              else
              {
                $mysql = "UPDATE poly_tdk_tarif 
                          SET tarif_tdk = ".$value." * tarif_tdk,
                              tarif_tdk_p = ".$value." * tarif_tdk_p,
                              cost_dr = ".$value." * cost_dr,
                              cost_jp = ".$value." * cost_jp,
                              sales_bahp = ".$value." * sales_bahp,
                              cost_other = ".$value." * cost_other,
                              sales_rs = ".$value." * sales_rs,
                              skb = ".$value." * skb,
                              kso = ".$value." * kso
                          WHERE fgid = ".$fgid." AND periode_id = ".$periode_id;
              }
            }
            if($mytipe=='room')
            {
              if ( $update_all_group == '1' )
              {
                if ( $opsi_tarif == '1' ) /* dari harga standar */
                {
                  /* get tarif standard */
                  $tarif_std = $base->dbQuery("CREATE TEMP TABLE temp_hotel_tarif AS
                                              SELECT
                                                ($value * COALESCE(tarif,0)) as tarif,
                                                ($value * COALESCE(cost_jp,0)) as cost_jp,
                                                ($value * COALESCE(sales_bahp,0)) as sales_bahp,
                                                ($value * COALESCE(cost_other,0)) as cost_other,
                                                ($value * COALESCE(sales_rs,0)) as sales_rs,
                                                ($value * COALESCE(tarif_bayi,0)) as tarif_bayi,
                                                ($value * COALESCE(cost_jp_bayi,0)) as cost_jp_bayi,
                                                ($value * COALESCE(sales_bahp_bayi,0)) as sales_bahp_bayi,
                                                ($value * COALESCE(cost_other_bayi,0)) as cost_other_bayi,
                                                ($value * COALESCE(sales_rs_bayi,0)) as sales_rs_bayi,
                                                ($value * COALESCE(tarif_service,0)) as tarif_service,
                                                ($value * COALESCE(tarif_drjaga,0)) as tarif_drjaga,
                                                ($value * COALESCE(skb,0)) as skb,
                                                ($value * COALESCE(kso,0)) as kso, hcid
                                               FROM hotel_tarif 
                                               WHERE fgid = 1 AND periode_id = $periode_id");

                  $mysql = "UPDATE hotel_tarif 
                            SET tarif = a.tarif,
                                cost_jp = a.cost_jp,
                                sales_bahp = a.sales_bahp,
                                cost_other = a.cost_other,
                                sales_rs = a.sales_rs,
                              
                                tarif_bayi = a.tarif_bayi,
                                cost_jp_bayi = a.cost_jp_bayi,
                                sales_bahp_bayi = a.sales_bahp_bayi,
                                cost_other_bayi = a.cost_other_bayi,
                                sales_rs_bayi = a.sales_rs_bayi,
                              
                                tarif_service = a.tarif_service,
                                tarif_drjaga = a.tarif_drjaga,
                                skb = a.skb,
                                kso = a.kso
                            FROM temp_hotel_tarif a
                            WHERE hotel_tarif.hcid = a.hcid
                              AND hotel_tarif.fgid IN (".trim($fgids).") AND hotel_tarif.periode_id = ".$periode_id;

                  $sql_u[] = "DROP TABLE IF EXISTS temp_hotel_tarif";
                }
                else /* dari masing2 harga group tarifnya */
                {
                  $mysql = "UPDATE hotel_tarif 
                            SET tarif = ".$value." * tarif,
                                cost_jp = ".$value." * cost_jp,
                                sales_bahp = ".$value." * sales_bahp,
                                cost_other = ".$value." * cost_other,
                                sales_rs = ".$value." * sales_rs,
                              
                                tarif_bayi = ".$value." * tarif_bayi,
                                cost_jp_bayi = ".$value." * cost_jp_bayi,
                                sales_bahp_bayi = ".$value." * sales_bahp_bayi,
                                cost_other_bayi = ".$value." * cost_other_bayi,
                                sales_rs_bayi = ".$value." * sales_rs_bayi,
                              
                                tarif_service = ".$value." * tarif_service,
                                tarif_drjaga = ".$value." * tarif_drjaga,
                                skb = ".$value." * skb,
                              kso = ".$value." * kso
                            WHERE fgid IN (".trim($fgids).") AND periode_id = ".$periode_id;
                }
              }
              else
              {
                $mysql = "UPDATE hotel_tarif 
                          SET tarif = ".$value." * tarif,
                              cost_jp = ".$value." * cost_jp,
                              sales_bahp = ".$value." * sales_bahp,
                              cost_other = ".$value." * cost_other,
                              sales_rs = ".$value." * sales_rs,
                            
                              tarif_bayi = ".$value." * tarif_bayi,
                              cost_jp_bayi = ".$value." * cost_jp_bayi,
                              sales_bahp_bayi = ".$value." * sales_bahp_bayi,
                              cost_other_bayi = ".$value." * cost_other_bayi,
                              sales_rs_bayi = ".$value." * sales_rs_bayi,
                            
                              tarif_service = ".$value." * tarif_service,
                              tarif_drjaga = ".$value." * tarif_drjaga,
                              skb = ".$value." * skb,
                            kso = ".$value." * kso
                          WHERE fgid = ".$fgid." AND periode_id = ".$periode_id;
              }
            }
            if($mytipe=='admroom')
            {
              if ( $update_all_group == '1' )
              {
                if ( $opsi_tarif == '1' ) /* dari harga standar */
                {
                  /* get tarif standard */
                  $tarif_std = $base->dbQuery("CREATE TEMP TABLE temp_adm_tarif AS
                                               SELECT
                                                ($value * COALESCE(tarif_adm,0)) as tarif_adm, hcid
                                               FROM adm_inap_tarif 
                                               WHERE fgid = 1 AND periode_id = $periode_id");

                  $mysql = "UPDATE adm_inap_tarif 
                            SET tarif_adm = a.tarif_adm
                            FROM temp_adm_tarif a
                            WHERE adm_inap_tarif.hcid = a.hcid
                              AND adm_inap_tarif.fgid IN (".trim($fgids).") AND adm_inap_tarif.periode_id = ".$periode_id;

                  $sql_u[] = "DROP TABLE IF EXISTS temp_adm_tarif";
                }
                else /* dari masing2 harga group tarifnya */
                {
                  $mysql = "UPDATE adm_inap_tarif 
                            SET tarif_adm = ".$value." * tarif_adm
                            WHERE fgid IN (".trim($fgids).") AND periode_id = ".$periode_id;
                }
              }
              else
              {
                $mysql = "UPDATE adm_inap_tarif 
                          SET tarif_adm = ".$value." * tarif_adm
                          WHERE fgid = ".$fgid." AND periode_id = ".$periode_id;
              }
            }
            if($mytipe=='visit')
            {
              if ( $update_all_group == '1' )
              {
                if ( $opsi_tarif == '1' ) /* dari harga standar */
                {
                  /* get tarif standard */
                  $tarif_std = $base->dbQuery("CREATE TEMP TABLE temp_doctor_tarif
                                               SELECT
                                                ($value * COALESCE(tarif_khusus,0)) as tarif_khusus,
                                                ($value * COALESCE(tarif_khusus_p,0)) as tarif_khusus_p,
                                                ($value * COALESCE(skb,0)) as skb, hcid, pid
                                               FROM doctor_tarif_visite 
                                               WHERE fgid = 1 AND periode_id = $periode_id");

                  $mysql = "UPDATE doctor_tarif_visite 
                            SET tarif_khusus = a.tarif_khusus,
                                tarif_khusus_p = a.tarif_khusus_p,
                                skb = a.skb
                            FROM temp_doctor_tarif a
                            WHERE doctor_tarif_visite.hcid = a.hcid AND doctor_tarif_visite.pid = a.pid
                              AND doctor_tarif_visite.fgid IN (".trim($fgids).") AND doctor_tarif_visite.periode_id = ".$periode_id;

                  $sql_u[] = "DROP TABLE IF EXISTS temp_doctor_tarif";
                }
                else /* dari masing2 harga group tarifnya */
                {
                  $mysql = "UPDATE doctor_tarif_visite 
                            SET tarif_khusus = ".$value." * tarif_khusus,
                                tarif_khusus_p = ".$value." * tarif_khusus_p,
                                skb = ".$value." * skb
                            WHERE fgid IN (".trim($fgids).") AND periode_id = ".$periode_id;
                }
              }
              else
              {
                $mysql = "UPDATE doctor_tarif_visite 
                          SET tarif_khusus = ".$value." * tarif_khusus,
                              tarif_khusus_p = ".$value." * tarif_khusus_p,
                              skb = ".$value." * skb
                          WHERE fgid = ".$fgid." AND periode_id = ".$periode_id;
              }
            }
            if($mytipe=='eq')
            {
              if ( $update_all_group == '1' )
              {
                if ( $opsi_tarif == '1' ) /* dari harga standar */
                {
                  /* get tarif standard */
                  $tarif_std = $base->dbQuery("CREATE TEMP TABLE temp_equipment_tarif AS
                                              SELECT
                                                ($value * COALESCE(tarif_khusus,0)) as tarif_khusus,
                                                ($value * COALESCE(tarif_khusus_p,0)) as tarif_khusus_p,
                                                ($value * COALESCE(tarif_dokter,0)) as tarif_dokter,
                                                ($value * COALESCE(tarif_bahan_khusus,0)) as tarif_bahan_khusus,
                                                ($value * COALESCE(cost_dr,0)) as cost_dr,
                                                ($value * COALESCE(cost_jp,0)) as cost_jp,
                                                ($value * COALESCE(sales_bahp,0)) as sales_bahp,
                                                ($value * COALESCE(cost_other,0)) as cost_other,
                                                ($value * COALESCE(sales_rs,0)) as sales_rs,
                                                ($value * COALESCE(skb,0)) as skb,
                                                ($value * COALESCE(kso,0)) as kso, hcid, eqid
                                               FROM equipment_tarif 
                                               WHERE fgid = 1 AND periode_id = $periode_id");

                  $mysql = "UPDATE equipment_tarif 
                            SET tarif_khusus = a.tarif_khusus,
                                tarif_khusus_p = a.tarif_khusus_p,
                                tarif_dokter = a.tarif_dokter,
                                tarif_bahan_khusus = a.tarif_bahan_khusus,
                                cost_dr = a.cost_dr,
                                cost_jp = a.cost_jp,
                                sales_bahp = a.sales_bahp,
                                cost_other = a.cost_other,
                                sales_rs = a.sales_rs,
                                skb = a.skb,
                                kso = a.kso
                            FROM temp_equipment_tarif a
                            WHERE equipment_tarif.hcid = a.hcid AND equipment_tarif.eqid = a.eqid
                              AND equipment_tarif.fgid IN (".trim($fgids).") AND equipment_tarif.periode_id = ".$periode_id;

                  $sql_u[] = "DROP TABLE IF EXISTS temp_equipment_tarif";
                }
                else /* dari masing2 harga group tarifnya */
                {
                  $mysql = "UPDATE equipment_tarif 
                            SET tarif_khusus = ".$value." * tarif_khusus,
                                tarif_khusus_p = ".$value." * tarif_khusus_p,
                                tarif_dokter = ".$value." * tarif_dokter,
                                tarif_bahan_khusus = ".$value." * tarif_bahan_khusus,
                                cost_dr = ".$value." * cost_dr,
                                cost_jp = ".$value." * cost_jp,
                                sales_bahp = ".$value." * sales_bahp,
                                cost_other = ".$value." * cost_other,
                                sales_rs = ".$value." * sales_rs,
                                skb = ".$value." * skb,
                                kso = ".$value." * kso
                            WHERE fgid IN (".trim($fgids).") AND periode_id = ".$periode_id;
                }
              }
              else
              {
                $mysql = "UPDATE equipment_tarif 
                          SET tarif_khusus = ".$value." * tarif_khusus,
                              tarif_khusus_p = ".$value." * tarif_khusus_p,
                              tarif_dokter = ".$value." * tarif_dokter,
                              tarif_bahan_khusus = ".$value." * tarif_bahan_khusus,
                              cost_dr = ".$value." * cost_dr,
                              cost_jp = ".$value." * cost_jp,
                              sales_bahp = ".$value." * sales_bahp,
                              cost_other = ".$value." * cost_other,
                              sales_rs = ".$value." * sales_rs,
                              skb = ".$value." * skb,
                              kso = ".$value." * kso
                          WHERE fgid = ".$fgid." AND periode_id = ".$periode_id;
              }
            }
            if($mytipe=='operasi')
            {
              if ( $update_all_group == '1' )
              {
                if ( $opsi_tarif == '1' ) /* dari harga standar */
                {
                  /* get tarif standard */
                  $tarif_std = $base->dbQuery("CREATE TEMP TABLE temp_or_tarif AS
                                              SELECT
                                                ($value * COALESCE(tarif_kamar,0)) as tarif_kamar,
                                                ($value * COALESCE(kso,0)) as kso,
                                                ($value * COALESCE(tarif_dokter,0)) as tarif_dokter,
                                                ($value * COALESCE(tarif_dokter2,0)) as tarif_dokter2,
                                                ($value * COALESCE(tarif_anastesi,0)) as tarif_anastesi,
                                                ($value * COALESCE(tarif_anastesi2,0)) as tarif_anastesi2,
                                                ($value * COALESCE(tarif_dokter_p,0)) as tarif_dokter_p,
                                                ($value * COALESCE(tarif_kamar_p,0)) as tarif_kamar_p,
                                                ($value * COALESCE(cost_dr,0)) as cost_dr,
                                                ($value * COALESCE(cost_jp,0)) as cost_jp,
                                                ($value * COALESCE(sales_bahp,0)) as sales_bahp,
                                                ($value * COALESCE(cost_other,0)) as cost_other,
                                                ($value * COALESCE(sales_rs,0)) as sales_rs,
                                                ($value * COALESCE(cost_dr_ass,0)) as cost_dr_ass,
                                                ($value * COALESCE(sales_rs_ass,0)) as sales_rs_ass,
                                                ($value * COALESCE(cost_dr_anas,0)) as cost_dr_anas,
                                                ($value * COALESCE(sales_rs_anas,0)) as sales_rs_anas,
                                                ($value * COALESCE(cost_dr_ass_anas,0)) as cost_dr_ass_anas,
                                                ($value * COALESCE(sales_rs_ass_anas,0)) as sales_rs_ass_anas,
                                                ($value * COALESCE(cost_dr_alat,0)) as cost_dr_alat,
                                                ($value * COALESCE(sales_rs_alat,0)) as sales_rs_alat,
                                                ($value * COALESCE(cost_dr_res,0)) as cost_dr_res,
                                                ($value * COALESCE(sales_rs_res,0)) as sales_rs_res,
                                                ($value * COALESCE(cost_dr1,0)) as cost_dr1,
                                                ($value * COALESCE(sales_rs1,0)) as sales_rs1,
                                                ($value * COALESCE(cost_dr2,0)) as cost_dr2,
                                                ($value * COALESCE(sales_rs2,0)) as sales_rs2,
                                                ($value * COALESCE(cost_dr3,0)) as cost_dr3,
                                                ($value * COALESCE(sales_rs3,0)) as sales_rs3,
                                                ($value * COALESCE(cost_dr4,0)) as cost_dr4,
                                                ($value * COALESCE(sales_rs4,0)) as sales_rs4,
                                                ($value * COALESCE(cost_dr5,0)) as cost_dr5,
                                                ($value * COALESCE(sales_rs5,0)) as sales_rs5
                                                , hcid, otdkid
                                               FROM or_tarif_standard 
                                               WHERE fgid = 1 AND periode_id = $periode_id");

                  $mysql = "UPDATE or_tarif_standard 
                            SET tarif_kamar = a.tarif_kamar,
                                kso = a.kso,
                                tarif_dokter = a.tarif_dokter,
                                tarif_dokter2 = a.tarif_dokter2,
                                tarif_anastesi = a.tarif_anastesi,
                                tarif_anastesi2 = a.tarif_anastesi2,
                                tarif_dokter_p = a.tarif_dokter_p,
                                tarif_kamar_p = a.tarif_kamar_p,
                                cost_dr = a.cost_dr,
                                cost_jp = a.cost_jp,
                                sales_bahp = a.sales_bahp,
                                cost_other = a.cost_other,
                                sales_rs = a.sales_rs,
                                cost_dr_ass = a.cost_dr_ass,
                                sales_rs_ass = a.sales_rs_ass,
                                cost_dr_anas = a.cost_dr_anas,
                                sales_rs_anas = a.sales_rs_anas,
                                cost_dr_ass_anas = a.cost_dr_ass_anas,
                                sales_rs_ass_anas = a.sales_rs_ass_anas,
                                cost_dr_alat = a.cost_dr_alat,
                                sales_rs_alat = a.sales_rs_alat,
                                cost_dr_res = a.cost_dr_res,
                                sales_rs_res = a.sales_rs_res,
                                cost_dr1 = a.cost_dr1,
                                sales_rs1 = a.sales_rs1,
                                cost_dr2 = a.cost_dr2,
                                sales_rs2 = a.sales_rs2,
                                cost_dr3 = a.cost_dr3,
                                sales_rs3 = a.sales_rs3,
                                cost_dr4 = a.cost_dr4,
                                sales_rs4 = a.sales_rs4,
                                cost_dr5 = a.cost_dr5,
                                sales_rs5 = a.sales_rs5
                            FROM temp_or_tarif a
                            WHERE or_tarif_standard.hcid = a.hcid AND or_tarif_standard.otdkid = a.otdkid
                              AND or_tarif_standard.fgid IN (".trime($fgids).") AND or_tarif_standard.periode_id = ".$periode_id;

                  $sql_u[] = "DROP TABLE IF EXISTS temp_or_tarif";
                }
                else /* dari masing2 harga group tarifnya */
                {
                  $mysql = "UPDATE or_tarif_standard 
                            SET tarif_kamar = ".$value." * tarif_kamar,
                                kso = ".$value." * kso,
                                tarif_dokter = ".$value." * tarif_dokter,
                                tarif_dokter2 = ".$value." * tarif_dokter2,
                                tarif_anastesi = ".$value." * tarif_anastesi,
                                tarif_anastesi2 = ".$value." * tarif_anastesi2,
                                tarif_dokter_p = ".$value." * tarif_dokter_p,
                                tarif_kamar_p = ".$value." * tarif_kamar_p,
                                cost_dr = ".$value." * cost_dr,
                                cost_jp = ".$value." * cost_jp,
                                sales_bahp = ".$value." * sales_bahp,
                                cost_other = ".$value." * cost_other,
                                sales_rs = ".$value." * sales_rs,
                                cost_dr_ass = ".$value." * cost_dr_ass,
                                sales_rs_ass = ".$value." * sales_rs_ass,
                                cost_dr_anas = ".$value." * cost_dr_anas,
                                sales_rs_anas = ".$value." * sales_rs_anas,
                                cost_dr_ass_anas = ".$value." * cost_dr_ass_anas,
                                sales_rs_ass_anas = ".$value." * sales_rs_ass_anas,
                                cost_dr_alat = ".$value." * cost_dr_alat,
                                sales_rs_alat = ".$value." * sales_rs_alat,
                                cost_dr_res = ".$value." * cost_dr_res,
                                sales_rs_res = ".$value." * sales_rs_res,
                                cost_dr1 = ".$value." * cost_dr1,
                                sales_rs1 = ".$value." * sales_rs1,
                                cost_dr2 = ".$value." * cost_dr2,
                                sales_rs2 = ".$value." * sales_rs2,
                                cost_dr3 = ".$value." * cost_dr3,
                                sales_rs3 = ".$value." * sales_rs3,
                                cost_dr4 = ".$value." * cost_dr4,
                                sales_rs4 = ".$value." * sales_rs4,
                                cost_dr5 = ".$value." * cost_dr5,
                                sales_rs5 = ".$value." * sales_rs5
                            WHERE fgid IN (".trime($fgids).") AND periode_id = ".$periode_id;
                }
              }
              else
              {
                $mysql = "UPDATE or_tarif_standard 
                          SET tarif_kamar = ".$value." * tarif_kamar,
                              kso = ".$value." * kso,
                              tarif_dokter = ".$value." * tarif_dokter,
                              tarif_dokter2 = ".$value." * tarif_dokter2,
                              tarif_anastesi = ".$value." * tarif_anastesi,
                              tarif_anastesi2 = ".$value." * tarif_anastesi2,
                              tarif_dokter_p = ".$value." * tarif_dokter_p,
                              tarif_kamar_p = ".$value." * tarif_kamar_p,
                              cost_dr = ".$value." * cost_dr,
                              cost_jp = ".$value." * cost_jp,
                              sales_bahp = ".$value." * sales_bahp,
                              cost_other = ".$value." * cost_other,
                              sales_rs = ".$value." * sales_rs,
                              cost_dr_ass = ".$value." * cost_dr_ass,
                              sales_rs_ass = ".$value." * sales_rs_ass,
                              cost_dr_anas = ".$value." * cost_dr_anas,
                              sales_rs_anas = ".$value." * sales_rs_anas,
                              cost_dr_ass_anas = ".$value." * cost_dr_ass_anas,
                              sales_rs_ass_anas = ".$value." * sales_rs_ass_anas,
                              cost_dr_alat = ".$value." * cost_dr_alat,
                              sales_rs_alat = ".$value." * sales_rs_alat,
                              cost_dr_res = ".$value." * cost_dr_res,
                              sales_rs_res = ".$value." * sales_rs_res,
                              cost_dr1 = ".$value." * cost_dr1,
                              sales_rs1 = ".$value." * sales_rs1,
                              cost_dr2 = ".$value." * cost_dr2,
                              sales_rs2 = ".$value." * sales_rs2,
                              cost_dr3 = ".$value." * cost_dr3,
                              sales_rs3 = ".$value." * sales_rs3,
                              cost_dr4 = ".$value." * cost_dr4,
                              sales_rs4 = ".$value." * sales_rs4,
                              cost_dr5 = ".$value." * cost_dr5,
                              sales_rs5 = ".$value." * sales_rs5
                          WHERE fgid = ".$fgid." AND periode_id = ".$periode_id;
              }
            }
            if($mytipe=='persalinan')
            {
              if ( $update_all_group == '1' )
              {
                if ( $opsi_tarif == '1' ) /* dari harga standar */
                {
                  /* get tarif standard tindakan */
                  $tarif_std = $base->dbQuery("CREATE TEMP TABLE temp_per_poly_tarif AS
                                              SELECT
                                                round(($value * COALESCE(tarif_tdk,0)),0) as tarif_tdk,
                                                round(($value * COALESCE(cost_dr,0)),0) as cost_dr,
                                                round(($value * COALESCE(cost_jp,0)),0) as cost_jp,
                                                round(($value * COALESCE(sales_bahp,0)),0) as sales_bahp,
                                                round(($value * COALESCE(cost_other,0)),0) as cost_other,
                                                round(($value * COALESCE(sales_rs,0)),0) as sales_rs,
                                                round(($value * COALESCE(skb,0)),0) as skb,
                                                round(($value * COALESCE(kso,0)),0) as kso
                                                , hcid, ptiid, ttid
                                               FROM poly_tdk_tarif 
                                               WHERE fgid = 1 AND periode_id = $periode_id");

                  # kenapa hitungannya aneh? karena pada poly_tdk_tarif ada triger yang update ke persalinan
                  # SESUAIKAN ID PTSID!!
                  $mysql = "UPDATE poly_tdk_tarif
                            SET tarif_tdk = a.tarif_tdk,
                              cost_dr = a.cost_dr,
                              cost_jp = a.cost_jp,
                              sales_bahp = a.sales_bahp,
                              cost_other = a.cost_other,
                              sales_rs = a.sales_rs,
                              skb = a.skb,
                              kso = a.kso
                            FROM temp_per_poly_tarif a
                            WHERE poly_tdk_tarif.hcid = a.hcid AND poly_tdk_tarif.ptiid = a.ptiid AND poly_tdk_tarif.ttid = a.ttid
                              AND poly_tdk_tarif.fgid IN (".trim($fgids).") 
                              AND poly_tdk_tarif.ptiid IN (SELECT ptiid FROM poly_tdk_list_sub WHERE ptsid IN (382))
                              AND poly_tdk_tarif.periode_id = ".$periode_id;                      
                  $ok = $base->dbquery($mysql);

                  $sql_u[] = "DROP TABLE IF EXISTS temp_per_poly_tarif";

                  /* get tarif standard ob_room_tarif */
                  $tarif_std = $base->dbQuery("CREATE TEMP TABLE temp_ob_room_tarif AS
                                              SELECT
                                                round(($value * COALESCE(tarif,0)),0) as tarif
                                                , hcid, obrid
                                               FROM ob_room_tarif 
                                               WHERE fgid = 1 AND periode_id = $periode_id");
                  
                  # kamar persalinan
                  $mysql = "UPDATE ob_room_tarif
                            SET tarif = a.tarif
                            FROM temp_ob_room_tarif a
                            WHERE ob_room_tarif.hcid = a.hcid AND ob_room_tarif.obrid = a.obrid
                              AND ob_room_tarif.fgid IN (".trim($fgids).") AND ob_room_tarif.periode_id = ".$periode_id;

                  $sql_u[] = "DROP TABLE IF EXISTS temp_ob_room_tarif";
                }
                else /* dari masing2 harga group tarifnya */
                {
                  # kenapa hitungannya aneh? karena pada poly_tdk_tarif ada triger yang update ke persalinan
                  # SESUAIKAN ID PTSID!!
                  $mysql = "UPDATE poly_tdk_tarif
                            SET tarif_tdk = round((tarif_tdk * $value),0),
                              cost_dr = round((cost_dr * $value),0),
                              cost_jp = round((cost_jp * $value),0),
                              sales_bahp = round((sales_bahp * $value),0),
                              cost_other = round((cost_other * $value),0),
                              sales_rs = round((sales_rs * $value),0),
                              skb = round((skb * $value),0),
                              kso = round((kso * $value),0)
                            WHERE fgid IN (".trim($fgids).") 
                              AND ptiid IN (SELECT ptiid FROM poly_tdk_list_sub WHERE ptsid IN (382))
                              AND periode_id = ".$periode_id;                      
                  $ok = $base->dbquery($mysql);
                  
                  # kamar persalinan
                  $mysql = "UPDATE ob_room_tarif
                            SET tarif = ".$value." * tarif 
                            WHERE fgid IN (".trim($fgids).") AND periode_id = ".$periode_id;
                }
              }
              else
              {
                # kenapa hitungannya aneh? karena pada poly_tdk_tarif ada triger yang update ke persalinan
                # SESUAIKAN ID PTSID!!
                $mysql = "UPDATE poly_tdk_tarif
                          SET tarif_tdk = round((tarif_tdk * $value),0),
                            cost_dr = round((cost_dr * $value),0),
                            cost_jp = round((cost_jp * $value),0),
                            sales_bahp = round((sales_bahp * $value),0),
                            cost_other = round((cost_other * $value),0),
                            sales_rs = round((sales_rs * $value),0),
                            skb = round((skb * $value),0),
                            kso = round((kso * $value),0)
                          WHERE fgid = ".$fgid." 
                            AND ptiid IN (SELECT ptiid FROM poly_tdk_list_sub WHERE ptsid IN (382))
                            AND periode_id = ".$periode_id;
                $ok = $base->dbquery($mysql);
                
                # kamar persalinan
                $mysql = "UPDATE ob_room_tarif
                          SET tarif = ".$value." * tarif 
                          WHERE fgid = ".$fgid." AND periode_id = ".$periode_id;
              }
            }
            if($mytipe=='obat')   
            {
              if ( $update_all_group == '1' )
              {
                if ( $opsi_tarif == '1' ) /* dari harga standar */
                {
                  /* get tarif standard */
                  $tarif_std = $base->dbQuery("CREATE TEMP TABLE temp_mst_harga_perusahaan AS
                                              SELECT
                                                ($value * COALESCE(hna,0)) as hna,
                                                ($value * COALESCE(margin_persen,0)) as margin_persen,
                                                ($value * COALESCE(margin_rp,0)) as margin_rp,
                                                ($value * COALESCE(selling,0)) as selling
                                                , hcid
                                               FROM mst_harga_perusahaan 
                                               WHERE fgid = 1 AND periode_id = $periode_id");

                  $mysql = "UPDATE mst_harga_perusahaan 
                            SET hna = a.hna,
                              margin_persen = a.margin_persen,
                              margin_rp = a.margin_rp,
                              selling = a.selling
                            FROM temp_mst_harga_perusahaan a
                           WHERE mst_harga_perusahaan.hcid = a.hcid
                            AND mst_harga_perusahaan.fgid IN (".trim($fgids).") AND mst_harga_perusahaan.periode_id = ".$periode_id;

                  $sql_u[] = "DROP TABLE IF EXISTS temp_mst_harga_perusahaan";
                }
                else /* dari masing2 harga group tarifnya */
                {
                  $mysql = "UPDATE mst_harga_perusahaan 
                            SET hna = ".$value." * hna,
                              margin_persen = ".$value." * margin_persen,
                              margin_rp = ".$value." * margin_rp,
                              selling = ".$value." * selling
                           WHERE fgid IN (".trim($fgids).") AND periode_id = ".$periode_id;
                }
              }
              else
              {
                $mysql = "UPDATE mst_harga_perusahaan 
                          SET hna = ".$value." * hna,
                            margin_persen = ".$value." * margin_persen,
                            margin_rp = ".$value." * margin_rp,
                            selling = ".$value." * selling
                         WHERE fgid = ".$fgid." AND periode_id = ".$periode_id;
              }
            }
            if($mytipe=='tarif_statis')   
            {
              if ( $update_all_group == '1' )
              {
                if ( $opsi_tarif == '1' ) /* dari harga standar */
                {
                  /* get tarif standard */
                  $tarif_std = $base->dbQuery("CREATE TEMP TABLE temp_tarif_statis_group AS
                                              SELECT
                                                ($value * COALESCE(tarif,0)) as tarif,
                                                ($value * COALESCE(skb,0)) as skb
                                                , tsid
                                               FROM tarif_statis_group 
                                               WHERE fgid = 1 AND periode_id = $periode_id");

                  $mysql = "UPDATE tarif_statis_group 
                            SET tarif = a.tarif,
                                skb = a.skb
                            FROM temp_tarif_statis_group a
                            WHERE tarif_statis_group.tsid = a.tsid
                              AND tarif_statis_group.fgid IN (".trim($fgids).") AND tarif_statis_group.periode_id = ".$periode_id;

                  $sql_u[] = "DROP TABLE IF EXISTS temp_tarif_statis_group";
                }
                else /* dari masing2 harga group tarifnya */
                {
                  $mysql = "UPDATE tarif_statis_group 
                            SET tarif = ".$value." * tarif,
                                skb = ".$value." * skb
                            WHERE fgid IN (".trim($fgids).") AND periode_id = ".$periode_id;
                }
              }
              else
              {
                $mysql = "UPDATE tarif_statis_group 
                          SET tarif = ".$value." * tarif,
                              skb = ".$value." * skb
                          WHERE fgid = ".$fgid." AND periode_id = ".$periode_id;
              }
            }
            $ok = $base->dbquery($mysql);
            if(!$ok) break;
          }
        }

        if ( $ok && count($sql_u) > 0 )
        {
          foreach($sql_u as $xx => $sql)
          {
            $ok = $base->dbquery($sql);
            if( !$ok ) break;   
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
          $msg = "Data BERHASIL disimpan.";
        }
        else
        {
          $base->db->rollBackTrans();
          if($ada)
            $msg = "Data GAGAL disimpan.";
          else
            $msg = "Tidak ada perubahan data.";
        }
      }
      else
      {
          $msg = "Pilih Group Perusahaan terlebih dahulu.";
      }
      die("<script>alert('".$msg."');window.location.replace('?mod=pricelist&cmd=markup_tarif_wizard&".MYSID."');</script>");
    }
  }/*}}}*/
  
}

// vim: sw=2 ts=2 foldmethod=marker cindent 
?>
