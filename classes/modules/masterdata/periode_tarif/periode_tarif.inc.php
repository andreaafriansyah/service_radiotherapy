<?php

loadClass('navbar.teranavbar');
loadClass('dateparse');

class periode_tarif extends masterdata
{
  var $tpl     = "";
  var $modname = "Periode Tarif";
  var $errmsg  = "";

  //parameter 'base' is a caller class that extends base class
  function periode_tarif(&$base,$submenu="")/*{{{*/
  {
    if (!defined("BASE_LOADED")) die("masterdata: base class not loaded");

    //run parent's constructor
    $this->Modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("masterdata paket rawat: no submenu '$submenu' function");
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
    else return $this->sub_periode_tarif_list($base);
  }/*}}}*/
  
  
  function sub_periode_tarif_list($base)/*{{{*/
  {
      $tpl = $base->_get_tpl("periode_tarif.html");
    $tpl->defineDynamicBlock('row');
        
    $dp = new dateparse;
        
    $tpl->assign(array(           
      'TITLE'     => $base->getlang('Daftar Periode Tarif'),
      'No'      => $base->getlang('No'),
      'Periode_start' => $base->getlang('Periode Mulai'),
      'Periode_Name'  => $base->getlang('Nama Periode'),
      'Edit'      => $base->getlang('Edit'),
      'Tambah'    => $base->getlang('Tambah'),
      'SID'     => MYSID,
    ));
    
    $sql = "SELECT * 
        FROM periode_tarif 
        WHERE 1=1
        ORDER BY periode_start DESC ";
    $rs = $base->dbquery($sql);
    
    if($rs->EOF)
      $tpl->assign('row','<tr><td colspan="4">'.$base->getLang('Data Kosong').'</td></tr>');

    $no = 1;

    while(!$rs->EOF)
    {
      $tpl->assignDynamic('row',array(
        'VNO'         => $no++,
        'VPeriode_id'     => $rs->fields['periode_id'],
        'VPeriode_start'  => $dp->dbtstamp2stringlong($rs->fields['periode_start']),
        'VPeriode_Name'   => $rs->fields['periode_name'], 
        'CLASS'       => ($rs->fields['is_active']=='t') ? '' : 'red',
        'BGCOLOR'       => ($rs->fields['is_active']=='t') ? '' : '#FFA8A8',
        'VSTAT'       => ($rs->fields['is_active']=='t') ? 'Aktif' : 'Nonaktif',
      ));
      $tpl->parseConcatDynamic('row');
      $rs->movenext();
    }
    
      $this->tpl =& $tpl;
  }/*}}}*/
  
  function sub_periode_tarif_add($base)/*{{{*/
  {
      $tpl = $base->_get_tpl("periode_tarif_add.html");   
    
    $periode_id   = $this->get_var('periode_id');
    
    if($periode_id!='')
    {
      $sql = "SELECT *, to_char(periode_start,'dd-mm-yyyy hh24:mi:ss') as periode_start FROM periode_tarif WHERE periode_id = ".$periode_id;
      $rs  = $base->dbQuery($sql);
      $tgl = explode(" ",$rs->fields['periode_start']);
      $periode_name = $rs->fields['periode_name'];
      $is_active = $rs->fields['is_active'];
    }   
    
    $tpl->assign(array(           
      'TITLE'     => $base->getlang('Tambah Periode Tarif'),
      'Periode_start' => $base->getlang('Periode Mulai'),
      'Periode_Name'  => $base->getlang('Nama Periode'),
      'Active'    => $base->getlang('Active'),
      'Simpan'    => $base->getlang('Simpan'),
      'Batal'     => $base->getlang('Batal'),
      
      'vperiode_id' => $periode_id,
      'MYDATE'    => ($tgl[0]!='') ? $tgl[0] : date('d-m-Y'),
      'MYTIME'    => ($tgl[1]!='') ? $tgl[1] : '00:00:00',
      'VPERIODENAME'  => $periode_name,
      'CHKTRUE'   => ($is_active=='t') ? 'checked' : '',
      'CHKFALSE'    => ($is_active=='f') ? 'checked' : '',
      
      'SID'     => MYSID,
    ));
    
      $this->tpl =& $tpl;
  }/*}}}*/
  
  
  function sub_periode_tarif_act($base)/*{{{*/
  {
    //$base->db->debug = true;
    
    $base->db->beginTrans();
    
    $periode_id   = $this->get_var('periode_id');
    
    $rec['periode_start']     = $this->get_var('periode_start').' '.$this->get_var('periode_start_time');
    $rec['periode_name']    = $this->get_var('periode_name');
    $rec['is_active']       = $this->get_var('is_active');
    $rec['modify_id']       = $_SESSION['userdata']->pid;
    $rec['modify_time']     = 'now()';
    	
    if($periode_id=='')// add
    {				
      // cari periode terakhir yang aktif
      $last_periode_id = $base->dbgetone("SELECT periode_id 
                        FROM periode_tarif 
                        WHERE is_active = 't' AND periode_start <= now() 
                        ORDER BY periode_start DESC 
                        LIMIT 1");
      
      $periode_id = $base->dbgetone("SELECT NEXTVAL('periode_tarif_periode_id_seq');");
      
      $rec['periode_id']    = $periode_id;
      $rec['create_id']     = $_SESSION['userdata']->pid;
      $rec['create_time']   = 'now()';
      
      $sql = "SELECT * FROM periode_tarif WHERE 1=2";
      $rs  = $base->dbQuery($sql);
      $sqli = $base->db->getInsertSql($rs, $rec);
      $ok  = $base->dbQuery($sqli);
      
      // poly_tdk_tarif (pakai max biar ngga double row nya, soalnya data mastering lama udah double)
      $sql = "INSERT INTO poly_tdk_tarif (hcid,ttid,fgid,ptiid,tarif_tdk,tarif_tdk_p,cost_dr,cost_jp, sales_bahp,cost_other,sales_rs,skb, kso,
                        create_id,modify_id, periode_id, periode_start, is_active)
			  SELECT hcid,ttid,fgid,ptiid,
					  MAX(tarif_tdk),MAX(tarif_tdk_p),MAX(cost_dr),MAX(cost_jp),MAX(sales_bahp),MAX(cost_other),MAX(sales_rs),MAX(skb),MAX(kso),
					  create_id,modify_id, 
					  ".$periode_id.", '".$rec['periode_start']."', '".$rec['is_active']."'
			  FROM poly_tdk_tarif
			  WHERE periode_id = ".$last_periode_id."
			  GROUP BY hcid,ttid,fgid,ptiid,create_id,modify_id";
      $ok  = $base->dbQuery($sql);
      
      // equipment_tarif
      $sql = "INSERT INTO equipment_tarif (hcid,eqid,fgid,tarif_khusus,tarif_khusus_p,tarif_bahan_khusus,cost_dr,cost_jp,sales_bahp,cost_other,sales_rs,skb,kso,
							create_id,modify_id, periode_id, periode_start, is_active) 
			  SELECT hcid,eqid,fgid,tarif_khusus,tarif_khusus_p,tarif_bahan_khusus,cost_dr,cost_jp,sales_bahp,cost_other,sales_rs,skb,kso,
							create_id,modify_id, ".$periode_id.", '".$rec['periode_start']."', '".$rec['is_active']."'
			  FROM equipment_tarif
			  WHERE periode_id = ".$last_periode_id;
      $ok  = $base->dbQuery($sql);
      
      // doctor_tarif_visite
      $sql = "INSERT INTO doctor_tarif_visite (hcid,pid,fgid,tarif_khusus,tarif_khusus_p,skb,
							   create_id,modify_id, periode_id, periode_start, is_active)
			  SELECT hcid,pid,fgid,tarif_khusus,tarif_khusus_p,skb,
							   create_id,modify_id, ".$periode_id.", '".$rec['periode_start']."', '".$rec['is_active']."'
			  FROM doctor_tarif_visite
			  WHERE periode_id = ".$last_periode_id;
      $ok  = $base->dbQuery($sql);
      
      // radiologi_tarif
      $sql = "INSERT INTO radiologi_tarif (hcid,rsid,fgid,tarif_khusus,tarif_khusus_p,cost_dr,cost_jp,sales_bahp,cost_other,sales_rs,skb,kso,
							 create_id,modify_id, periode_id, periode_start, is_active)
			  SELECT hcid,rsid,fgid,tarif_khusus,tarif_khusus_p,cost_dr,cost_jp,sales_bahp,cost_other,sales_rs,skb,kso,
							 create_id,modify_id, ".$periode_id.", '".$rec['periode_start']."', '".$rec['is_active']."'
			  FROM radiologi_tarif
			  WHERE periode_id = ".$last_periode_id;
      $ok  = $base->dbQuery($sql);
      
      // laboratory_tarif
      $sql = "INSERT INTO laboratory_tarif (hcid,lpid,fgid,tarif,tarif_p,cost_dr,cost_jp,sales_bahp,cost_other,sales_rs,skb,kso,
							  create_id,modify_id, periode_id, periode_start, is_active)
			  SELECT hcid,lpid,fgid,tarif,tarif_p,cost_dr,cost_jp,sales_bahp,cost_other,sales_rs,skb,kso,
							  create_id,modify_id, ".$periode_id.", '".$rec['periode_start']."', '".$rec['is_active']."'
			  FROM laboratory_tarif
			  WHERE periode_id = ".$last_periode_id;
      $ok  = $base->dbQuery($sql);
      
      // mst_harga_perusahaan
      $sql = "INSERT INTO mst_harga_perusahaan (hcid,fgid,kode_brg,hna, margin_persen,margin_rp,selling,
						  create_id,modify_id, periode_id, periode_start, is_active)
			  SELECT hcid,fgid,kode_brg,hna, margin_persen,margin_rp,selling,
						  create_id,modify_id, ".$periode_id.", '".$rec['periode_start']."', '".$rec['is_active']."'
			  FROM mst_harga_perusahaan
			  WHERE periode_id = ".$last_periode_id;
      $ok  = $base->dbQuery($sql);
      
      // or_tarif_standard
      $sql = "INSERT INTO or_tarif_standard (hcid,tarif_kamar,kso,tarif_dokter,tarif_dokter2,tarif_anastesi,otdkid,ttid,fgid,
							 cost_dr,cost_jp,sales_bahp,cost_other,sales_rs,skb,cost_dr_ass,sales_rs_ass,
							 cost_dr_anas,sales_rs_anas,cost_dr_ass_anas,sales_rs_ass_anas,cost_dr_alat,sales_rs_alat,
							 cost_dr_res,sales_rs_res,
							 cost_dr1,sales_rs1,cost_dr2,sales_rs2,cost_dr3,sales_rs3,cost_dr4,sales_rs4,cost_dr5,sales_rs5,
							 modify_id,create_id, periode_id, periode_start, is_active)
			  SELECT hcid,tarif_kamar,kso,tarif_dokter,tarif_dokter2,tarif_anastesi,otdkid,ttid,fgid,
							 cost_dr,cost_jp,sales_bahp,cost_other,sales_rs,skb,cost_dr_ass,sales_rs_ass,
							 cost_dr_anas,sales_rs_anas,cost_dr_ass_anas,sales_rs_ass_anas,cost_dr_alat,sales_rs_alat,
							 cost_dr_res,sales_rs_res,
							 cost_dr1,sales_rs1,cost_dr2,sales_rs2,cost_dr3,sales_rs3,cost_dr4,sales_rs4,cost_dr5,sales_rs5,
							 modify_id,create_id, ".$periode_id.", '".$rec['periode_start']."', '".$rec['is_active']."'
			  FROM or_tarif_standard
			  WHERE periode_id = ".$last_periode_id;
      $ok  = $base->dbQuery($sql);
      
      // ob_room_tarif
      $sql = "INSERT INTO ob_room_tarif (hcid,obrid,tarif, fgid, periode_id, periode_start, is_active)
			  SELECT hcid,obrid,tarif, fgid, ".$periode_id.", '".$rec['periode_start']."', '".$rec['is_active']."'
			  FROM ob_room_tarif
			  WHERE periode_id = ".$last_periode_id;
      $ok  = $base->dbQuery($sql);
      
      // hotel_tarif
      $sql = "INSERT INTO hotel_tarif (hcid,fgid,sales_rs,sales_rs_bayi,
	  									tarif,cost_jp,sales_bahp,cost_other, kso,
	  									tarif_bayi,cost_jp_bayi,sales_bahp_bayi,cost_other_bayi, kso_bayi,
										tarif_service, tarif_drjaga,skb, periode_id, periode_start, is_active)
			  SELECT hcid,fgid,sales_rs,sales_rs_bayi,
					tarif,cost_jp,sales_bahp,cost_other, kso,
					tarif_bayi,cost_jp_bayi,sales_bahp_bayi,cost_other_bayi, kso_bayi,
					tarif_service, tarif_drjaga,skb, ".$periode_id.", '".$rec['periode_start']."', '".$rec['is_active']."'
			  FROM hotel_tarif
			  WHERE periode_id = ".$last_periode_id;
      $ok  = $base->dbQuery($sql);
      
      // tarif_statis_group
      $sql = "INSERT INTO tarif_statis_group (tsid,fgid,tarif, skb, periode_id, periode_start, is_active)
			  SELECT tsid,fgid,tarif, skb, ".$periode_id.", '".$rec['periode_start']."', '".$rec['is_active']."'
			  FROM tarif_statis_group
			  WHERE periode_id = ".$last_periode_id;    
      $ok  = $base->dbQuery($sql);  
	  
	  // adm_firm_group_inap
      $sql = "SELECT setval('adm_firm_group_inap_afgid_seq',(SELECT MAX(afgid) + 1 FROM adm_firm_group_inap));"; 
      $ok  = $base->dbQuery($sql);  

      $sql = "INSERT INTO adm_firm_group_inap (fgid,is_min,is_max,harga_min,harga_max,persentasi,periode_id,periode_start,is_active, ifirm_id)
        SELECT fgid,is_min,is_max,harga_min,harga_max,persentasi,".$periode_id.", '".$rec['periode_start']."', '".$rec['is_active']."', ifirm_id
        FROM adm_firm_group_inap
        WHERE periode_id = ".$last_periode_id;    
      $ok  = $base->dbQuery($sql);  
	  
	  // adm_inap_tarif
      $sql = "INSERT INTO adm_inap_tarif (hcid,fgid,tarif_adm,periode_id,periode_start,is_active)
			  SELECT hcid,fgid,tarif_adm,".$periode_id.", '".$rec['periode_start']."', '".$rec['is_active']."'
			  FROM adm_inap_tarif
			  WHERE periode_id = ".$last_periode_id;    
      $ok  = $base->dbQuery($sql);  
    }
    else // edit
    {
      $sql = "SELECT * FROM periode_tarif WHERE periode_id = ".$periode_id;
      $rs  = $base->dbQuery($sql);
      $sqli = $base->db->getUpdateSql($rs, $rec);
      $ok  = $base->dbQuery($sqli);
          
      // poly_tdk_tarif
      $sql = "UPDATE poly_tdk_tarif
			  SET periode_start = '".$rec['periode_start']."', 
				is_active = '".$rec['is_active']."'
			  WHERE periode_id = ".$periode_id;
      $ok  = $base->dbQuery($sql);
      
      // equipment_tarif
      $sql = "UPDATE equipment_tarif
			  SET periode_start = '".$rec['periode_start']."', 
				is_active = '".$rec['is_active']."'
			  WHERE periode_id = ".$periode_id;
      $ok  = $base->dbQuery($sql);
      
      // doctor_tarif_visite
      $sql = "UPDATE doctor_tarif_visite
			  SET periode_start = '".$rec['periode_start']."', 
				is_active = '".$rec['is_active']."'
			  WHERE periode_id = ".$periode_id;
      $ok  = $base->dbQuery($sql);
      
      // radiologi_tarif
      $sql = "UPDATE radiologi_tarif
			  SET periode_start = '".$rec['periode_start']."', 
				is_active = '".$rec['is_active']."'
			  WHERE periode_id = ".$periode_id;
      $ok  = $base->dbQuery($sql);
      
      // laboratory_tarif
      $sql = "UPDATE laboratory_tarif
			  SET periode_start = '".$rec['periode_start']."', 
				is_active = '".$rec['is_active']."'
			  WHERE periode_id = ".$periode_id;
      $ok  = $base->dbQuery($sql);
      
      // mst_harga_perusahaan
      $sql = "UPDATE mst_harga_perusahaan
			  SET periode_start = '".$rec['periode_start']."', 
				is_active = '".$rec['is_active']."'
			  WHERE periode_id = ".$periode_id;
      $ok  = $base->dbQuery($sql);
      
      // or_tarif_standard
      $sql = "UPDATE or_tarif_standard
			  SET periode_start = '".$rec['periode_start']."', 
				is_active = '".$rec['is_active']."'
			  WHERE periode_id = ".$periode_id;
      $ok  = $base->dbQuery($sql);
      
      // ob_room_tarif
      $sql = "UPDATE ob_room_tarif
			  SET periode_start = '".$rec['periode_start']."', 
				is_active = '".$rec['is_active']."'
			  WHERE periode_id = ".$periode_id;
      $ok  = $base->dbQuery($sql);
      
      // hotel_tarif
      $sql = "UPDATE hotel_tarif
			  SET periode_start = '".$rec['periode_start']."', 
				is_active = '".$rec['is_active']."'
			  WHERE periode_id = ".$periode_id;
      $ok  = $base->dbQuery($sql);
      
      // tarif_statis_group
      $sql = "UPDATE tarif_statis_group
			  SET periode_start = '".$rec['periode_start']."', 
				is_active = '".$rec['is_active']."'
			  WHERE periode_id = ".$periode_id;
      $ok  = $base->dbQuery($sql);
	  
	  // adm_firm_group_inap
      $sql = "UPDATE adm_firm_group_inap
			  SET periode_start = '".$rec['periode_start']."', 
				is_active = '".$rec['is_active']."'
			  WHERE periode_id = ".$periode_id;  
      $ok  = $base->dbQuery($sql);  
	  
	  // adm_inap_tarif
      $sql = "UPDATE adm_inap_tarif
			  SET periode_start = '".$rec['periode_start']."', 
				is_active = '".$rec['is_active']."'
			  WHERE periode_id = ".$periode_id;   
      $ok  = $base->dbQuery($sql);  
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
      $error_msg = 'Data telah disimpan.';
    }
    else
    {
      $base->db->rollBackTrans();   
      $error_msg = 'Data GAGAL disimpan.';
    }
    
    die("<script> alert('".$error_msg."'); window.opener.location.reload(); window.close(); </script>");
  }/*}}}*/
  
}

?>

