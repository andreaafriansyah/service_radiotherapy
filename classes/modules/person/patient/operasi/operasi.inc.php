<?php

/**
 * @author Luki R. <luki@terakorp.com>
 * TODO:
 * - RUANG OPERASI utk PASIEN RAWAT INAP 
*/

class operasi extends patient
{
  var $tpl = "";
  var $modname = "Operasi";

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
    else return $this->sub_view_flow($base);
  }/*}}}*/
  
  function sub_add_new_ok($base)/*{{{*/
  {
    // if($this->S['userdata']->pid == 1) $base->db->debug=true;
    
    $tpl = $base->_get_tpl('add_new_ok.html');
    
    $tpl->defineDynamicBlock('rowdoc1');
    $tpl->defineDynamicBlock('rowdoc2');
    $tpl->defineDynamicBlock('row_orjenis');
      
    $regpid   = $this->get_var('regpid'); 
    $pid    = $this->get_var('pid');  
    $ooid   = $this->get_var('ooid');
    $otid   = $this->get_var('otid'); //task : input tindakan operasi minta disesuaikan dengan mastering tipe operasi
    $is_her   = '';
    $is_timeout = '';

    $osjid   = $this->get_var('osjid',''); # myTask : penunjang lainnya

    if ($this->is_orderable($base, $regpid)==false)
    {
      $tpl->assign('MSG','<center><h1><font color=red>'.$this->error_message($base,1).'</font></h1></center>');
      $tpl->assign('VDISPLAY1',' style="display:none"');
      $tpl->assign('VDISPLAY2','');
    }
    else
    {
      $tpl->assign('MSG','');
      $tpl->assign('VDISPLAY1','');
      $tpl->assign('VDISPLAY2',' style="display:none"');
    }
    
    // info reg
    $sql = "SELECT a.*, b.*, COALESCE(c.fgid,1) as fgid
        FROM regpatient a
            LEFT JOIN insurance_firm c ON a.ifirm_id = c.ifirm_id
            , person b 
        WHERE a.pid = b.pid AND a.regpid = ".$regpid ;
    $rsreg = $base->dbquery($sql);
    $fgid = $rsreg->fields['fgid'];
   	
		$def_hcid = $this->get_patient_default_hcid($base, $regpid);

    // info ok
    if($ooid != '')
    {
      $sql = "SELECT a.*,b.*,d.otid as otid_rencana, to_char(a.tgl_operasi,'dd-mm-yyyy') as tgl_ok , to_char(a.tgl_operasi,'HH24:MI') as jam_ok
          FROM or_order a
	      JOIN hotel_class b ON a.hcid = b.hcid
		JOIN or_order_rencana_tdk c ON a.ooid= c.ooid
              JOIN or_tindakan d ON d.otdkid = c.otdkid
              --LEFT JOIN or_tindakan c ON a.rencana_tindakan = c.otdkid
          WHERE a.ooid = ".$ooid;
      $rsok = $base->dbquery($sql);           
    }
    
    $room_ok    = $rsok->fields['orrid'];
    $hcid       = $rsok->fields['hcid'];
    //$or_type    = $rsok->fields['or_type'];
    $or_type    = $rsok->fields['or_type'] == '' ? $rsok->fields['otid_rencana'] : $rsok->fields['or_type']; //task : input tindakan operasi minta disesuaikan dengan mastering tipe operasi
    // echo $or_type;
    $aoid     = $rsok->fields['jenis_anestesi'];
        $use_type   = $rsok->fields['use_type'];
                
        $rencana_dokter = $rsok->fields['doc_op'];
        
    $rencana_iol  = $rsok->fields['rencana_iol'];
    
    // cmb kelas
    // if($hcid==0) $sql_filter_hcid = " AND hcid = 0 ";
    $rs_hcid  = $base->dbquery("SELECT class_name,hcid FROM hotel_class WHERE is_aktif = 't' AND COALESCE(is_delete, 'f') = 'f' ".$sql_filter_hcid." ORDER BY urutan");
    //$cmbhcid  = $rs_hcid->getmenu2('hcid',$hcid,false,false,0,'id="hcid" class="textbox" onchange="updateIndex_terpilih(0);"');
		$cmbhcid  = $rs_hcid->getmenu2('hcid',$def_hcid,false,false,0,'id="hcid" class="textbox" onchange="updateIndex_terpilih(0);"');
    
    // cmb ruang

    # myTask : penunjang lainnya
    $addCond_room = '';
    if ( intval($osjid) > 0 )
    {
      $addCond_room = " WHERE osjid = $osjid ";
    }
    $rs_ruang   = $base->dbquery("SELECT room_name,orrid FROM or_room {$addCond_room} ORDER BY room_name");
    $cmbruang = $rs_ruang->getmenu2('orrid',$room_ok,false,false,0,'id="orrid" class="textbox"');
    
    // cmb tipe ok
    if($or_type!=''){
	    $rs_or_type = $base->dbquery("SELECT ortype_name, otid FROM or_type where otid=".$or_type." ORDER BY urutan");
	    $cmbtipe = $rs_or_type->getMenu2('or_type', $or_type, false, false, 0, 'id="or_type" required="" onchange="reload_this(this.value);"');
    }
    else{       
	    $rs_or_type = $base->dbquery("SELECT ortype_name, otid FROM or_type ORDER BY urutan");
//    $cmbtipe = $rs_or_type->getMenu2('or_type', $or_type, true, false, 0, 'id="or_type"');
    //task : input tindakan operasi minta disesuaikan dengan mastering tipe operasi
	    $cmbtipe = $rs_or_type->getMenu2('or_type', $or_type, true, false, 0, 'id="or_type" required="" onchange="reload_this(this.value);"');	
    }
    //task : input tindakan operasi minta disesuaikan dengan mastering tipe operasi
    
    // cmb tipe anas
    $rs_tipean  = $base->dbquery("SELECT oa_name, oaid FROM or_anastesi ORDER BY oa_name");
    $cmbaoid  = $rs_tipean->getMenu2('aoid',$aoid,true,false,0," id='oaid' class='textbox' ");
    
    if($use_type > 3){
      $use_type = 2;
    }

    // cmb tipe penggunaan
    $rs_use_type  = $base->dbQuery("SELECT UPPER(utname), utid FROM use_type WHERE fgid IS NULL ORDER BY utname ASC");
    $cmbusetype     = $rs_use_type->getMenu2('use_type', $use_type, true, false, 0, 'id="use_type" class="textbox"');
    
    // jenis dokter
		$base->db->SetFetchMode(ADODB_FETCH_ASSOC);
    $sql = "SELECT * FROM or_dokter_configs WHERE no_urut <= 8 ORDER BY odcid";
    $rsdoc = $base->dbQuery($sql);
		$tpl->assign(array(
			'OR_DOKTER_CONFIGS' => json_encode($rsdoc->GetAssoc()),
		));
		$rsdoc->moveFirst();
		$base->db->SetFetchMode(ADODB_FETCH_DEFAULT);
    
    if($rsdoc->EOF) 
      $tpl->assign(array(
        'rowdoc1' => '',
        'rowdoc2' => '',
      ));
    
    $i = 1;
    
    $defaultcheckdoc = '1,2,3,4'; // bisa di buar control panel
    $arrdefaultcheckdoc = explode(",",$defaultcheckdoc);
    $array_doc = array();
    $autodisplay = "";
    
    while(!$rsdoc->EOF) 
    {
      // if($i <= 4)
      if($i%2 != 0)
        $rowdoc = 'rowdoc1';
      else
        $rowdoc = 'rowdoc2';
      
      if(in_array($rsdoc->fields['odcid'],$arrdefaultcheckdoc))
      {
        $checked = 'checked="checked"';
        $autodisplay .= " displaydoc(true, ".$rsdoc->fields['odcid']."); ";
        
        // rencana dokter
        if($rsdoc->fields['odcid']==1)
        {
          if($rencana_dokter != '')
          {
            $rencana_dokter_name = $base->dbgetone("SELECT UPPER(name_real) FROM person WHERE pid = ".$rencana_dokter);
            $autodisplay .= " add_doctor(1, ".$rencana_dokter.", '".$rencana_dokter_name."'); ";
          }         
        }       
      }
      else
      {
        $checked = '';
      }
      
      $array_doc[$rsdoc->fields['odcid']] = $rsdoc->fields['description'];
      
      $timdoc = '<input name="odcid['.$rsdoc->fields['odcid'].']" type="checkbox" class="odcid_'.$rsdoc->fields['odcid'].'" id="odcid['.$rsdoc->fields['odcid'].']" value="'.$rsdoc->fields['odcid'].'" onClick="displaydoc(this.checked, '.$rsdoc->fields['odcid'].');" '.$checked.' />
            '." (".$rsdoc->fields['odcid'].") ".$rsdoc->fields['description'];
      
      $tpl->assignDynamic($rowdoc,array(
        'CHECKDOC' => $timdoc,
      ));
      $tpl->parseConcatDynamic($rowdoc);
      
      $i++;
      $rsdoc->moveNext();
    }

    // rencana tindakan
    $sql_rt = "SELECT c.nama||' - '||b.tdkname as tdkname, b.otdkid, d.ootid, a.ppid
          FROM or_order_rencana_tdk a 
            JOIN or_tindakan b ON a.otdkid = b.otdkid 
	    JOIN or_jenis c ON c.orjid = b.orjid
	    JOIN or_type e ON e.otid = b.otid
            LEFT JOIN or_order_tdk d ON a.otdkid = d.otdkid AND a.ooid = d.ooid
          WHERE a.ooid = ".$ooid." ";
    $rs_rt = $base->dbquery($sql_rt);

    $txt_rencana = array();
    while(!$rs_rt->EOF)
    {
      $txt_rencana[] = $rs_rt->fields['tdkname'];

      // yang udah diorder ngga usah diinput lagi
      if($rs_rt->fields['ootid']=='')
        $autodisplay .= " add_terpilih(".$rs_rt->fields['otdkid'].", '".$rs_rt->fields['tdkname']."',".$rs_rt->fields['ppid']."); ";

      $rs_rt->moveNext();
    }
    $txt_rencana = implode("<br>", $txt_rencana);

    // rencana iol
    if($rencana_iol != '')
    {
      // cek sudah pernah input iol atau belum
      $cek_iol = $base->dbgetone("SELECT ptid FROM patient_tindakan WHERE regpid = ".$regpid." AND ptiid = ".$rencana_iol);
      
      if($cek_iol=='')
      {
        $autodisplay .= " add_iol_tambahan('tbl_iol', ".$rencana_iol."); "; 
      }
    }


    // sql list dokter
    $sqlmain = "SELECT DISTINCT UPPER(a.nama) AS dokter,a.pid 
                  FROM list_dokter_perawat a , doctor_dept b , person c
                  WHERE a.empid = b.empid AND a.pid = c.pid %s
                  ORDER BY UPPER(a.nama)";
    /*$sqlmain = "SELECT DISTINCT UPPER(a.nama) AS dokter,a.pid 
                  FROM list_dokter_perawat a 
                    LEFT JOIN doctor_dept b ON b.empid = a.empid
                    JOIN person c ON c.pid = a.pid
                  WHERE 1 = 1 %s
                  ORDER BY UPPER(a.nama)";                 */

    // filter nurse
    $sqlfilter_nurse = " AND a.is_nurse = '%s'";
    $rs_is_nurse = $base->dbQuery("SELECT odcid, is_nurse FROM or_dokter_configs ORDER BY odcid");
    $arr_is_nurse = $rs_is_nurse->GetAssoc();
 
    // COMBO DOC 1
    #$diddoc1 = $base->dbGetOne("SELECT did FROM or_dokter_configs WHERE odcid = 1");
    
    #if($diddoc1!='')
    #  $sqlfilter1 = " AND b.did IN (".$diddoc1.") ";
    #else
    $sqlfilter1 = " AND a.is_doctor = 't'";
    if (!empty($arr_is_nurse[1])) $sqlfilter1 .= sprintf($sqlfilter_nurse, $arr_is_nurse[1]); // is_nurse

#$sqlfilter1 = " AND a.pid IN (-163,-165,-32,-35,-167,-175,-177,-108,-105,-241,-178,-181,-183,-180,-179,-182) ";
      
    $sql = sprintf($sqlmain, $sqlfilter1);
    $rsdoc1 = $base->dbquery($sql);
    $cmbdoc1 = $rsdoc1->getMenu2('cmbdoc_1', $cmbdoc_1 ,true,false,0,' id="cmbdoc_1" class="textbox" style="width:90%" onchange="add_doctor(1 , this.value,this.options[this.selectedIndex].text);" ');
    
    // COMBO DOC 2
    $diddoc2 = $base->dbGetOne("SELECT did FROM or_dokter_configs WHERE odcid = 2");
    if($diddoc2!='') $sqlfilter2 = " AND b.did IN (".$diddoc2.") AND a.is_doctor = 't'";
    if (!empty($arr_is_nurse[2])) $sqlfilter2 .= sprintf($sqlfilter_nurse, $arr_is_nurse[2]); // is_nurse
    $sql = sprintf($sqlmain, $sqlfilter2);
    $rsdoc2 = $base->dbquery($sql);
    $cmbdoc2 = $rsdoc2->getMenu2('cmbdoc_2', $cmbdoc_2 ,true,false,0,' id="cmbdoc_2" style="width:90%" onchange="add_doctor(2 , this.value,this.options[this.selectedIndex].text);" ');
    
    // COMBO DOC 3
    $diddoc3 = $base->dbGetOne("SELECT did FROM or_dokter_configs WHERE odcid = 3");
    
    if($diddoc3!='') 
      $sqlfilter3 = " AND b.did IN (".$diddoc3.")";
    else
      $sqlfilter3 = " ";
     // $sqlfilter3 = "  ";

    if (!empty($arr_is_nurse[3])) $sqlfilter3 .= sprintf($sqlfilter_nurse, $arr_is_nurse[3]); // is_nurse
    $sql = sprintf($sqlmain, $sqlfilter3);

    $rsdoc3 = $base->dbquery($sql);
    $cmbdoc3 = $rsdoc3->getMenu2('cmbdoc_3', $cmbdoc_3 ,true,false,0,' id="cmbdoc_3" style="width:90%" onchange="add_doctor(3 , this.value,this.options[this.selectedIndex].text);" ');
    
    // COMBO DOC 4
    $diddoc4 = $base->dbGetOne("SELECT did FROM or_dokter_configs WHERE odcid = 4");

    if($diddoc4!='')
      $sqlfilter4 = " AND b.did IN (".$diddoc4.") ";
    else
      $sqlfilter4 = " ";     

    if (!empty($arr_is_nurse[4])) $sqlfilter4 .= sprintf($sqlfilter_nurse, $arr_is_nurse[4]); // is_nurse
    $sql = sprintf($sqlmain, $sqlfilter4);
    $rsdoc4 = $base->dbquery($sql);

    $cmbdoc4 = $rsdoc4->getMenu2('cmbdoc_4', $cmbdoc_4 ,true,false,0,' id="cmbdoc_4" style="width:90%" onchange="add_doctor(4 , this.value,this.options[this.selectedIndex].text);" ');
    
    // COMBO DOC 5
    $diddoc5 = $base->dbGetOne("SELECT did FROM or_dokter_configs WHERE odcid = 5");
    if($diddoc5!='') $sqlfilter5 = " AND b.did IN (".$diddoc5.") ";
    if (!empty($arr_is_nurse[5])) $sqlfilter5 .= sprintf($sqlfilter_nurse, $arr_is_nurse[5]); // is_nurse
    $sql = sprintf($sqlmain, $sqlfilter5);
    $rsdoc5 = $base->dbquery($sql);
    $cmbdoc5 = $rsdoc5->getMenu2('cmbdoc_5', $cmbdoc_5 ,true,false,0,' id="cmbdoc_5" style="width:90%" onchange="add_doctor(5 , this.value,this.options[this.selectedIndex].text);" ');
    
    // COMBO DOC 6
    $diddoc6 = $base->dbGetOne("SELECT did FROM or_dokter_configs WHERE odcid = 6");
    if($diddoc6!='') $sqlfilter6 = " AND b.did IN (".$diddoc6.") ";
    if (!empty($arr_is_nurse[6])) $sqlfilter6 .= sprintf($sqlfilter_nurse, $arr_is_nurse[6]); // is_nurse
    $sql = sprintf($sqlmain, $sqlfilter6);
    $rsdoc6 = $base->dbquery($sql);
    $cmbdoc6 = $rsdoc6->getMenu2('cmbdoc_6', $cmbdoc_6 ,true,false,0,' id="cmbdoc_6" style="width:90%" onchange="add_doctor(6 , this.value,this.options[this.selectedIndex].text);" ');
    
    // COMBO DOC 7          
    $diddoc7 = $base->dbGetOne("SELECT did FROM or_dokter_configs WHERE odcid = 7");

    if($diddoc7!='') $sqlfilter7 = " AND b.did IN (".$diddoc7.") ";
    // else
    //   $sqlfilter7 = " AND a.pid IN (-170,-240,-214,-233) ";

    if (!empty($arr_is_nurse[7])) $sqlfilter7 .= sprintf($sqlfilter_nurse, $arr_is_nurse[7]); // is_nurse
    $sql = sprintf($sqlmain, $sqlfilter7);
    $rsdoc7 = $base->dbquery($sql);
    $cmbdoc7 = $rsdoc7->getMenu2('cmbdoc_7', $cmbdoc_7 ,true,false,0,' id="cmbdoc_7" style="width:90%" onchange="add_doctor(7 , this.value,this.options[this.selectedIndex].text);" ');
    
    // COMBO DOC 8
    $diddoc8 = $base->dbGetOne("SELECT did FROM or_dokter_configs WHERE odcid = 8");
    if($diddoc8!='') $sqlfilter8 = " AND b.did IN (".$diddoc8.") ";
    if (!empty($arr_is_nurse[8])) $sqlfilter8 .= sprintf($sqlfilter_nurse, $arr_is_nurse[8]); // is_nurse
    $sql = sprintf($sqlmain, $sqlfilter8);
    $rsdoc8 = $base->dbquery($sql);
    $cmbdoc8 = $rsdoc8->getMenu2('cmbdoc_8', $cmbdoc_8 ,true,false,0,' id="cmbdoc_8" style="width:90%" onchange="add_doctor(8 , this.value,this.options[this.selectedIndex].text);" ');


    // COMBO DOC 9
    $diddoc9 = $base->dbGetOne("SELECT did FROM or_dokter_configs WHERE odcid = 9");
    if($diddoc9!='') $sqlfilter9 = " AND b.did IN (".$diddoc9.") ";
    if (!empty($arr_is_nurse[9])) $sqlfilter9 .= sprintf($sqlfilter_nurse, $arr_is_nurse[9]); // is_nurse
    $sql = sprintf($sqlmain, $sqlfilter9);
    $rsdoc9 = $base->dbquery($sql);
    $cmbdoc9 = $rsdoc9->getMenu2('cmbdoc_9', $cmbdoc_9 ,true,false,0,' id="cmbdoc_9" style="width:90%" onchange="add_doctor(9 , this.value,this.options[this.selectedIndex].text);" ');
    
    // COMBO DOC 10
    $diddoc10 = $base->dbGetOne("SELECT did FROM or_dokter_configs WHERE odcid = 10");
    if($diddoc10!='') $sqlfilter10 = " AND b.did IN (".$diddoc10.") ";
    if (!empty($arr_is_nurse[10])) $sqlfilter10 .= sprintf($sqlfilter_nurse, $arr_is_nurse[10]); // is_nurse
    $sql = sprintf($sqlmain, $sqlfilter10);
    $rsdoc10 = $base->dbQuery($sql);
    $cmbdoc10 = $rsdoc10->getMenu2('cmbdoc_10', $cmbdoc_10 ,true,false,0,' id="cmbdoc_10" style="width:90%" onchange="add_doctor(10 , this.value,this.options[this.selectedIndex].text);" ');
 
    // COMBO CARI TINDAKAN


    # myTask : penunjang lainnya
    $addCond_tdk = '';
    if ( intval($osjid) > 0 )
    {
      $addCond_tdk = " AND a.osjid = $osjid ";
    }

    //task : input tindakan operasi minta disesuaikan dengan mastering tipe operasi
    if ($otid) {
      $add_otid = ' AND b.otid = '.$otid;
    }

		// untuk tindakan inhealth hanya muncul pada penjamin dengan grup inhealth
//		if ($fgid == 3) $addsql = " AND LOWER(b.tdkname) LIKE '%inhealth%'";
//		else $addsql = " AND LOWER(b.tdkname) NOT LIKE '%inhealth%'";

    $sqlcaritdk = "SELECT a.nama||' - '||b.tdkname as tdkname, b.otdkid
            FROM or_jenis a 
					  JOIN or_tindakan b ON (a.orjid = b.orjid)
						LEFT JOIN or_type c ON (c.otid=b.otid)
            WHERE 1=1 AND a.is_active IS TRUE AND b.is_active IS TRUE {$addCond_tdk} {$add_otid} {$addsql}
            ORDER BY a.orjid, c.urutan, b.tdkname";
    $rscaritdk = $base->dbquery($sqlcaritdk);
    $cmbcaritdk = $rscaritdk->getMenu2('cmbcaritdk', $cmbcaritdk ,true,false,0,' id="cmbcaritdk" class="combobox" style="width:75%" onchange="add_terpilih(this.value, this.options[this.selectedIndex].text);" ');
    
    // COMBO DOC IOL    
        $sqldociol = "SELECT nama,pid FROM list_dokter_perawat";
    $rsdociol = $base->dbquery($sqldociol);
    if($rencana_oodid_1 != '') $cmbdoc_iol = $rencana_oodid_1;
        $cmbdociol = $rsdociol->getMenu2('cmbdoc_iol',$cmbdoc_iol,true,false,0,'class="textbox" id="cmbdoc_iol" style="width: 90%;" onchange="clear_tbl_iol_tambahan(\'tbl_iol\');"');
    
    // COMBO DOC TAMBAHAN   
        $sqldoctambahan = "SELECT nama,pid FROM list_dokter_perawat";
    $rsdoctambahan = $base->dbquery($sqldoctambahan);
    if($rencana_oodid_1 != '') $cmbdoc_tambahan = $rencana_oodid_1;
        $cmbdoctambahan = $rsdoctambahan->getMenu2('cmbdoc_tambahan',$cmbdoc_tambahan,true,false,0,'class="textbox" id="cmbdoc_tambahan" style="width: 90%;" onchange="clear_tbl_iol_tambahan(\'tbl_tambahan\');"');
                
    // COMBO TINDAKAN IOL
    $res_tdk = $base->dbQuery("select DISTINCT (CASE WHEN a.is_konsul = 't' THEN a.tdkname || ' [' || b.subname || ' ]' || ' - ' || format_money(c.cost_dr+c.sales_rs) 
                            ELSE a.tdkname END) as tdkname,a.ptiid 
                  from poly_tdk_list a 
                      LEFT JOIN poly_tdk_tarif c ON(a.ptiid=c.ptiid AND c.hcid=0 AND fgid=1)
                      JOIN poly_tdk_list_sub d ON a.ptiid = d.ptiid
                      JOIN poly_tdk_sub b ON d.ptsid = b.ptsid
                  where b.did=387 AND a.is_del='f'
                  ORDER BY tdkname
                ");
        $cmb_iol = $res_tdk->getMenu2('cmbtdk_iol', $cmbtdk_iol, true, false, 0, ' id="cmbtdk_iol" style="width: 90%;" onChange="add_iol_tambahan(\'tbl_iol\',this.value)" ');  
    
    // COMBO TINDAKAN TAMBAHAN
    $res_tdk = $base->dbQuery("select DISTINCT (CASE WHEN a.is_konsul = 't' THEN a.tdkname || ' [' || b.subname || ' ]' || ' - ' || format_money(c.cost_dr+c.sales_rs) 
                        ELSE a.tdkname END) as tdkname,a.ptiid 
                  from poly_tdk_list a 
                      LEFT JOIN poly_tdk_tarif c ON(a.ptiid=c.ptiid AND c.hcid=0 AND fgid=1)
                      JOIN poly_tdk_list_sub d ON a.ptiid = d.ptiid
                      JOIN poly_tdk_sub b ON d.ptsid = b.ptsid
                  where b.did=353 AND a.is_del='f'
                  ORDER BY tdkname
                ");
        $cmb_tambahan = $res_tdk->getMenu2('cmbtdk_tambahan', $cmbtdk_tambahan, true, false, 0, ' id="cmbtdk_tambahan" style="width: 90%;" onChange="add_iol_tambahan(\'tbl_tambahan\',this.value)" ');
    
        // COMBO RECOVERY ROOM
    $sql_roomrr = "SELECT room_name,obrid FROM ob_room WHERE type = 3"  ;
    $rs_roomrr = $base->dbquery($sql_roomrr);
    $crs_roomrr   = $rs_roomrr->getMenu2('roomrr', $roomrr, true, false, 0, 'id="roomrr" class="textbox" style="width:60%"');

    $sql = "(SELECT '1 Kali' as name, '1' as id) ORDER BY id";        
    $rs  = $base->dbquery($sql);
    $cmb_jam_rr = $rs->getMenu2('jam_rr',$jam_rr,true,false,0,"class='textbox' id='jam_rr' style='width:30%'");

		$sql_primer = "SELECT code as id, str as name FROM icd9_rel ORDER BY code";
		$rs_primer = $base->dbQuery($sql_primer);
		$cb_primer = "<select name='pro_primer'><option></option>";
		while(!$rs_primer->EOF){
			$rs_primer->fields['name'] = str_replace("'","`",$rs_primer->fields['name']);
			$rs_primer->fields['name'] = str_replace('"',"`",$rs_primer->fields['name']);
			$cb_primer .= "<option value='".$rs_primer->fields['id']."'>".$rs_primer->fields['name']."</option>";
			$rs_primer->moveNext();
		}
		$cb_primer .= "</select>";
//		$cb_primer = $rs_primer->getMenu2('pro_primer',$pro_primer,true,false,0,"class='textbox' id='pro_primer' ");

    $tpl->assign(array(
			'CBPRIMER'		=> $cb_primer,
      'OSJID'       => $osjid, # myTask : penunjang lainnya
      'TITLE'       => $base->getLang('TAMBAH TINDAKAN OPERASI'),
      
      'Belum ada dokter operator'     => $base->getLang('Belum ada dokter operator'),
      'Harap memilih tindakan'      => $base->getLang('Harap memilih tindakan'),
      'Tidak ada tarif. Cek Master Data.' => $base->getLang('Tidak ada tarif. Cek Master Data.'),
      
      'OOID'        => $ooid,
      'PID'       => $pid,
      'REGPID'      => $regpid,
      'SID'       => MYSID,
      
      'NOREG'       => $base->getLang('No REG'),
      'NORM'        => $base->getLang('No RM'),
      'NAMAPASIEN'    => $base->getLang('Nama Pasien'),
      'KELAS'       => $base->getLang('Kelas'),
      'TANGGALOK'     => $base->getLang('Tanggal Operasi'),
      'RUANGOK'     => $base->getLang('Ruangan'),
      'RENCANATDK'    => $base->getLang('Jenis - Rencana Tindakan'),
      'TIPEOK'      => $base->getLang('Tipe Operasi'),
      'TIPEANAS'      => $base->getLang('Tipe Anastesi'),
      'TIPEPENGGUNAAN'  => $base->getLang('Tipe Penggunaan'),
      'HEROK'       => $base->getLang('HER Operasi'),
      'TIMEOUT'     => $base->getLang('Dilakukan Timeout'),
      'SIMPAN'      => $base->getLang('Simpan'),
      'CLOSE'       => $base->getLang('Tutup'),
      
      'VNOREG'      => $rsreg->fields['no_reg'],
      'VNORM'       => $this->get_medical_record_id($rsreg->fields['pid']),
      'VNAMAPASIEN'   => $rsreg->fields['name_real'],
      
      'VTGL_OPERASI'    => $rsok->fields['tgl_ok'],
      'VJAM_OPERASI'    => $rsok->fields['jam_ok'],
      'VJAM_MO'     => '',
      'VJAM_SO'     => '',
      'JAM_LEBIH'     => $rsok->fields['jam_lebih'],
      'RP_LEBIH'      => $rsok->fields['rp_lebih'],
      'VKELAS'      => $rsok->fields['class_name'],
      'VCMBKELAS'     => $cmbhcid,
      'HCID'        => $rsok->fields['hcid'],
      'FGID'        => $fgid,
      'CMBRUANG'      => $cmbruang,
      'COMBO_RUANGAN'   => $crs_roomrr,
        'CMB_JAM_RR'    => $cmb_jam_rr, 
      'VRENCANATDK'   => $txt_rencana,
      'CMBTIPEOK'     => $cmbtipe,
      'CMBAOID'     => $cmbaoid,
      'CMBUSETYPE'    => $cmbusetype,
      'CHKHER'      => ($is_her=='true') ? 'checked="checked"' : '',
      'CHK_TO'      => ($is_timeout=='true') ? 'checked="checked"' : '',
      
      'TIM OPERASI'   => $base->getLang('TIM OPERASI'),     
      'PILIH DOKTER'    => $base->getLang('PILIH DOKTER/PERAWAT'),
      'tambah'      => $base->getLang('Tambah'),
      
      'DOC_1'       => $array_doc[1],
      'DOC_2'       => $array_doc[2],
      'DOC_3'       => $array_doc[3],
      'DOC_4'       => $array_doc[4],
      'DOC_5'       => $array_doc[5],
      'DOC_6'       => $array_doc[6],
      'DOC_7'       => $array_doc[7],
      'DOC_8'       => $array_doc[8],
      'DOC_9'       => $array_doc[9],
      'DOC_10'      => $array_doc[10],
      
      'CMBDOC_1'      => $cmbdoc1,
      'CMBDOC_2'      => $cmbdoc2,
      'CMBDOC_3'      => $cmbdoc3,
      'CMBDOC_4'      => $cmbdoc4,
      'CMBDOC_5'      => $cmbdoc5,
      'CMBDOC_6'      => $cmbdoc6,
      'CMBDOC_7'      => $cmbdoc7,
      'CMBDOC_8'      => $cmbdoc8,
      'CMBDOC_9'      => $cmbdoc9,
      'CMBDOC_10'     => $cmbdoc10,
      
      'AUTODISPLAY'   => $autodisplay,
      
      'LIST TINDAKAN'   => $base->getLang('DAFTAR TINDAKAN'),
      
      'CARI TINDAKAN'   => $base->getLang('CARI TINDAKAN'),
      'Cari Tindakan'   => $base->getLang('Cari Tindakan'),
      'CMBCARITDK'    => $cmbcaritdk,
      
      'PILIH TINDAKAN'  => $base->getLang('PILIH TINDAKAN'),
      
      'Hapus Tindakan'  => $base->getLang('Hapus Tindakan'),
      'Hapus Dokter'    => $base->getLang('Hapus Dokter'),
      
      'CBDOKIOL'      => $cmbdociol,
      'CB_IOL'      => $cmb_iol,
      
      'CBDOKTAMBAHAN'   => $cmbdoctambahan,
      'CB_TAMBAHAN'   => $cmb_tambahan,
      'model_tarif_tindakan_ok' => $base->dbGetone("SELECT data FROM configs_rs WHERE confname = 'tarif_tindakan_ok'"),
    ));

    if ($otid) {
      $add_otid = ' AND b.otid = '.$otid;
    }

    //$sql = "SELECT * FROM or_jenis WHERE is_active IS TRUE ORDER BY orjid";
    $sql = "SELECT DISTINCT a.nama, a.orjid
            FROM or_jenis a, or_tindakan b
            WHERE a.orjid = b.orjid AND a.is_active IS TRUE AND b.is_active IS TRUE {$add_otid}
            ORDER BY a.orjid, a.nama";
    $rs_orjenis = $base->dbquery($sql);
    
    while(!$rs_orjenis->EOF) 
    {
      $tpl->assignDynamic('row_orjenis',array(
        'VORJID'  => $rs_orjenis->fields['orjid'],
        'VORJENIS'  => $rs_orjenis->fields['nama'],
      ));
      $tpl->parseConcatDynamic('row_orjenis');
      
      $rs_orjenis->moveNext();
    }   
    
    $this->tpl = $tpl;
  }/*}}}*/
  
  function sub_get_or_tindakan($base)/*{{{*/
  {  
    //$base->db->debug = true;

     $orjid    = $this->get_var('orjid');
     $otid    = $this->get_var('otid');

    
    $rec = array();

    // ini harusnya ngga boleh, karena 1 operasi bisa saja ada 2 tindakan yang berbeda tipe
    /*//task : input tindakan operasi minta disesuaikan dengan mastering tipe operasi
    if ($otid) {
      $add_otid = ' AND b.otid = '.$otid;
    }*/
    //task : input tindakan operasi minta disesuaikan dengan mastering tipe operasi

		// untuk tindakan inhealth hanya muncul pada penjamin dengan grup inhealth
		$fgid = $this->get_var('fgid');
//		if ($fgid == 3) $addsql = " AND LOWER(b.tdkname) LIKE '%inhealth%'";
//		else $addsql = " AND LOWER(b.tdkname) NOT LIKE '%inhealth%'";

    //$sql = "SELECT * FROM or_tindakan WHERE orjid = ".$orjid." AND is_active IS TRUE ORDER BY tdkname";
    $sql = "SELECT a.nama as tdkjenis, b.tdkname as tdkname, b.otdkid
				FROM or_jenis a 
				JOIN or_tindakan b ON (a.orjid = b.orjid)
				LEFT JOIN or_type c ON (c.otid=b.otid)
        WHERE a.is_active IS TRUE AND b.is_active IS TRUE AND a.orjid = {$orjid} {$add_otid} {$addsql}
        ORDER BY a.orjid, c.urutan, b.tdkname";
    $rs = $base->dbquery($sql);
    
    $i=0;
    
    while(!$rs->EOF)
    {
      $rec[$i]['otdkid'] = $rs->fields['otdkid'];
      $rec[$i]['tdkname'] = $rs->fields['tdkname'];
      $rec[$i]['tdkjenis'] = $rs->fields['tdkjenis'];
      
      $i++;
      $rs->movenext();
    }
    
    die(json_encode($rec));
    
  }/*}}}*/
  
  function sub_get_tarif_tindakan($base)/*{{{*/
  {
    // if ($this->S['userdata']->pid == 1) $base->db->debug=true;
    $otdkid   = $this->get_var('otdkid');
    $hcid   = $this->get_var('hcid');
    $fgid   = $this->get_var('fgid', 1);
    $doctor_id  = $this->get_var('doctor_id');
    
    $periode_date = $this->_get_tanggal_periode_tarif($base,$regpid,date('d-m-Y'));

    $rsttid = $base->dbquery("SELECT b.* FROM person a, tariff_type b WHERE a.ttid = b.ttid AND a.pid = ".$doctor_id);
    $ttid = $rsttid->fields['ttid'];
    $ttname = $rsttid->fields['ttname'];
    
    $sql = "SELECT * FROM or_tarif_standard 
        WHERE otdkid = ".$otdkid." AND hcid = ".$hcid." AND fgid = ".$fgid." AND ttid = ".$ttid." AND periode_start <= '".$periode_date."' AND is_active ='t' ORDER BY periode_id DESC LIMIT 1 ";
    $rs_tarif = $base->dbquery($sql);
    
    $tarif = $rs_tarif->fields['cost_dr'] + $rs_tarif->fields['cost_jp']  + $rs_tarif->fields['cost_other']  + $rs_tarif->fields['sales_rs'];
    

    // kalau tarif belum ada, coba cek tarif umum
    if(($tarif == 0 || $tarif =='') && $fgid != 1)
    {
      $sql = "SELECT * 
          FROM or_tarif_standard 
          WHERE otdkid = ".$otdkid." AND hcid = ".$hcid." AND fgid = 1 AND ttid = ".$ttid." AND periode_start <= '".$periode_date."' AND is_active ='t'  ORDER BY periode_id DESC LIMIT 1";
      $rs_tarif = $base->dbquery($sql);
    }
    
    $rec = array();
    $rec['firm']  = ($rs_tarif->fields['fgid']=='') ? '-' : $base->dbgetone("SELECT fgname FROM firm_group WHERE fgid = ".$rs_tarif->fields['fgid']);
    $rec['class'] = ($rs_tarif->fields['hcid']=='') ? '-' : $base->dbgetone("SELECT class_name FROM hotel_class WHERE hcid = ".$rs_tarif->fields['hcid']);
    $rec['type']  = ($rs_tarif->fields['fgid']=='') ? '-' : $ttname;
    
    $rec['doc_1'] = $rs_tarif->fields['sales_rs'] + $rs_tarif->fields['cost_dr'];
    $rec['doc_2'] = $rs_tarif->fields['sales_rs_anas'] + $rs_tarif->fields['cost_dr_anas'];
    $rec['doc_3'] = $rs_tarif->fields['sales_rs_ass'] + $rs_tarif->fields['cost_dr_ass'];
    $rec['doc_4'] = $rs_tarif->fields['sales_rs_ass_anas'] + $rs_tarif->fields['cost_dr_ass_anas'];
    $rec['doc_5'] = $rs_tarif->fields['sales_rs_res'] + $rs_tarif->fields['cost_dr_res'];
    $rec['doc_6'] = $rs_tarif->fields['sales_rs1'] + $rs_tarif->fields['cost_dr1'];
    $rec['doc_7'] = $rs_tarif->fields['sales_rs2'] + $rs_tarif->fields['cost_dr2'];
    $rec['doc_8'] = $rs_tarif->fields['sales_rs3'] + $rs_tarif->fields['cost_dr3'];
    $rec['doc_9'] = $rs_tarif->fields['sales_rs4'] + $rs_tarif->fields['cost_dr4'];
    $rec['doc_10']  = $rs_tarif->fields['sales_rs5'] + $rs_tarif->fields['cost_dr5'];
    
    $rec['alat']  = $rs_tarif->fields['sales_rs_alat'] + $rs_tarif->fields['cost_dr_alat'];
    $rec['room']  = $rs_tarif->fields['tarif_kamar'];
    
    die(json_encode($rec));
  }/*}}}*/
  
  function sub_add_new_ok_act($base)/*{{{*/
  {
		// if ($this->S['userdata']->pid == 1) $base->db->debug=true;
    
    $base->db->beginTrans();
    
    $ooid       = $this->get_var('ooid');
    
    $pid        = $this->get_var('pid');  
    $regpid       = $this->get_var('regpid'); 
    $hcid       = $this->get_var('hcid');
	  $is_lubangsama = $this->get_var('is_lubangsama');   
		$pro_primer_val = $this->get_var('pro_primer_val');
    $rs_reg       = $base->dbquery("SELECT a.*, COALESCE(b.fgid,1) as fgid
                        FROM regpatient a 
                          LEFT JOIN insurance_firm b  ON a.ifirm_id = b.ifirm_id
                        WHERE a.regpid = ".$regpid);
    $oncall       = $rs_reg->fields['is_phone_call'];
    $ifirm_id     = $rs_reg->fields['ifirm_id'];
    $fgid       = $rs_reg->fields['fgid'];
    if($fgid==0 || $fgid =='')  $fgid = 1;    
    
    $tgl_operasi    = $this->get_var('tgl_operasi');
    $jam_operasi    = $this->get_var('jam_operasi');
    
    $jam_mo       = $this->get_var('jam_mo');
    $jam_so       = $this->get_var('jam_so');
		$periode_date = $this->_get_tanggal_periode_tarif($base,$regpid,$tgl_operasi);
    // or room
    $orrid        = $this->get_var('orrid');
    $jam_lebih      = $this->get_var('jam_lebih');
    $rp_lebih     = $this->get_var('rp_lebih');
    
    // recovery room
    $jam_rr       = $this->get_var('jam_rr');
    $roomrr       = $this->get_var('roomrr');
    
    $or_type      = $this->get_var('or_type');
    $oaid       = $this->get_var('oaid');
    $use_type     = $this->get_var('use_type');
    $is_her       = $this->get_var('is_her','f');
    $is_timeout     = $this->get_var('is_timeout','f');

    if($use_type == 2 && $ifirm_id != ''){
      $use_type = $base->dbGetOne("SELECT COALESCE(
                  (SELECT utid FROM use_type WHERE utname LIKE '%CITO%' AND fgid = $fgid AND ifirm_id = $ifirm_id LIMIT 1),
                  (SELECT utid FROM use_type WHERE utname LIKE '%CITO%' AND fgid = $fgid AND ifirm_id != $ifirm_id LIMIT 1),
                2) AS utid");
    }
    
    $disc_dr_op_type  = $this->get_var('disc_dr_op_type');
    $disc_dr_op_val   = $this->get_var('disc_dr_op_val');
    if($disc_dr_op_val > 100) $disc_dr_op_val = 100;
    
    //dokter
    $doc_1        = $this->get_var('doc_1');
    $doc_share_1    = $this->get_var('doc_share_1');
    
    $doc_2        = $this->get_var('doc_2');
    $doc_share_2    = $this->get_var('doc_share_2');
    
    $doc_3        = $this->get_var('doc_3');
    $doc_share_3    = $this->get_var('doc_share_3');
    
    $doc_4        = $this->get_var('doc_4');
    $doc_share_4    = $this->get_var('doc_share_4');
    
    $doc_5        = $this->get_var('doc_5');
    $doc_share_5    = $this->get_var('doc_share_5');
    
    $doc_6        = $this->get_var('doc_6');
    $doc_share_6    = $this->get_var('doc_share_6');
    
    $doc_7        = $this->get_var('doc_7');
    $doc_share_7    = $this->get_var('doc_share_7');
    
    $doc_8        = $this->get_var('doc_8');
    $doc_share_8    = $this->get_var('doc_share_8');
    
    $doc_9        = $this->get_var('doc_9');
    $doc_share_9    = $this->get_var('doc_share_9');
    
    $doc_10       = $this->get_var('doc_10');
    $doc_share_10   = $this->get_var('doc_share_10');
      
    // tindakan 
    $otdkid       = $this->get_var('otdkid');
    $ppid         = $this->get_var('ppid');
    $discount     = $this->get_var('discount');
    $is_iol       = $this->get_var('is_iol');
    
    // $this->myprint_r($ppid);
    //$this->myprint_r($discount);
    
    // iol
    $ptiid_iol        = $this->get_var('ptiid_iol');
    $tdkname_iol      = $this->get_var('tdkname_iol');
    $jml_iol        = $this->get_var('jml_iol');
    $docid_iol        = $this->get_var('docid_iol');
    
    // tindakan tambahan
    $ptiid_tambahan     = $this->get_var('ptiid_tambahan');
    $tdkname_tambahan   = $this->get_var('tdkname_tambahan');
    $jml_tambahan     = $this->get_var('jml_tambahan');
    $docid_tambahan     = $this->get_var('docid_tambahan');
    
    if(!is_array($otdkid) || empty($otdkid))
    {
      die("<script>
            alert('".$base->getLang('Tidak ada tindakan yang dipilih.')."');
            window.location.replace('?mod=patient_operasi&cmd=add_new_ok&ooid=".$ooid."&pid=".$pid."&regpid=".$regpid."');
          </script>");
    }

// sebelum masuk db urutin dulu aja khusus sentra

		  $docs_1 = array();
			$docs_1 = $doc_1;
			if(is_array($docs_1))
      {
				$ttidnya = '';
        foreach($docs_1 as $myrow => $mydocpid)
        {
					$sel_ttid = $base->dbGetOne("SELECT ttid FROM person WHERE pid = ".$mydocpid);
					if($ttidnya == ''){
						$ttidnya .= $sel_ttid;
					}else {
						$ttidnya .= ",".$sel_ttid;
					}
        }
      }
  

//			myprint_r($otdkid);
			$tindakan_id = array();
      $tindakan_id = $otdkid;
			$arr_tid = '';
			foreach($tindakan_id as $k => $v){
					if($arr_tid == ''){
            $arr_tid .= $v;
          }else {
            $arr_tid .= ",".$v;
          }
			}
		 
	//		echo $arr_tid;

			$periode_id = $base->dbGetOne("SELECT periode_id FROM periode_tarif WHERE is_active IS TRUE ORDER BY periode_start DESC LIMIT 1");
			$sql_urut = "SELECT
                        b.*, cost_dr_alat as cost_dr_alat_orig, sales_rs_alat as sales_rs_alat_orig
                    FROM or_tindakan a, or_tarif_standard b
                    WHERE a.otdkid = b.otdkid AND
                        a.otdkid IN (".$arr_tid.") AND
                        b.hcid = ".$hcid." AND
                        b.fgid = ".$rs_reg->fields['fgid']." AND
                        b.ttid IN (".$ttidnya.") AND
												b.periode_id = {$periode_id} AND
                        -- b.periode_start <= '".$periode_date."' AND
                        -- b.is_active IS TRUE AND
                        (COALESCE(b.cost_dr, 0) + COALESCE(b.sales_rs, 0)) > 0
                    ORDER BY b.periode_start DESC, (COALESCE(b.cost_dr, 0) + COALESCE(b.sales_rs, 0)) DESC";

			$rs_urut = $base->dbQuery($sql_urut);
			

			if(!$rs_urut->EOF){
				$nos = 0;
				while(!$rs_urut->EOF){
					$otdkid[$nos] = $rs_urut->fields['otdkid'];	
					$nos++;
					$rs_urut->moveNext();
				}
			}

    // insert tindakan operasi
    foreach($otdkid as $row => $myotdkid)
    {
      $ootid = $base->dbGetOne("SELECT nextval('or_order_tdk_ootid_seq')");
      
      $record = array();      
      $record['ootid']        = $ootid;
      $record['regpid']       = $regpid;
      $record['tgl_tindakan']     = $tgl_operasi.' '.$jam_operasi.':00';
      $record['jam_masuk_kamar_ok']   = $jam_mo;
      $record['jam_selesai_operasi']  = $jam_so;
      $record['hcid']           = $hcid;
      $record['create_id']      = $this->S['userdata']->pid;  
      $record['modify_id']      = $this->S['userdata']->pid;    
      $record['orrid']          = $orrid;
      $record['orkid']          = $orkid;
      $record['orjid']          = $orjid;
      $record['ooid']           = $ooid;    
      $record['is_her']         = $is_her;
      $record['is_timeout']     = $is_timeout; 
      $record['or_type']        = $or_type;
      $record['oaid']           = $oaid;
      $record['otdkid']         = $otdkid[$row];    
      $record['ppid']           = $ppid[$row];      
      $record['discount']       = $discount[$row]; 
      $record['disc_type']      = $disc_dr_op_type; 
      $record['disc_percent']   = $disc_dr_op_val;
      $record['is_iol']         = ($is_iol[$row]=='t') ? 't' : 'f';
			$record['is_lubangsama']  = ($is_lubangsama)?'t':'f';
			$record['pro_primer_val'] = str_replace('0,','',$pro_primer_val[$row]);       
   	 
      $sql = "SELECT * FROM or_order_tdk WHERE ootid= -1";
      $rs  = $base->dbquery($sql);
      $sql = $base->db->getInsertSQL($rs,$record);       
      $ok  = $base->dbquery($sql);
      
      $sql = "SELECT * FROM or_order_dokter WHERE oodid= -1";
      $rs  = $base->dbquery($sql);
      
      // insert dokter 1
      if(is_array($doc_1))
      {
        foreach($doc_1 as $myrow => $mydocpid)
        {
          $mydocshare = $doc_share_1[$myrow];
          if($mydocshare=='') $mydocshare = 100;
          
          $record = array();  
          $record['ooid']       = $ooid;
          $record['ootid']      = $ootid;
          $record['doctor_id']    = $mydocpid;
          $record['prosentase']   = $mydocshare;
          $record['is_asisten']   = 'f';
          $record['create_id']    = $this->S['userdata']->pid;  
          $record['modify_id']    = $this->S['userdata']->pid;
          $record['status_dokter']  = 1;
          
          $sql = $base->db->getInsertSQL($rs,$record);       
          $ok  = $base->dbquery($sql);
        }
      }
      
      // insert dokter 2
      if(is_array($doc_2))
      {
        foreach($doc_2 as $myrow => $mydocpid)
        {
          $mydocshare = $doc_share_2[$myrow];
          if($mydocshare=='') $mydocshare = 100;
          
          $record = array();  
          $record['ooid']       = $ooid;
          $record['ootid']      = $ootid;
          $record['doctor_id']    = $mydocpid;
          $record['prosentase']   = $mydocshare;
          $record['is_anastesi']    = 't';
          $record['is_asisten']   = 'f';
          $record['create_id']    = $this->S['userdata']->pid;  
          $record['modify_id']    = $this->S['userdata']->pid;
          $record['status_dokter']  = 2;
          
          $sql = $base->db->getInsertSQL($rs,$record);       
          $ok  = $base->dbquery($sql);
        }
      }
      
      // insert dokter 3
      if(is_array($doc_3))
      {
        foreach($doc_3 as $myrow => $mydocpid)
        {
          $mydocshare = $doc_share_3[$myrow];
          if($mydocshare=='') $mydocshare = 100;
          
          $record = array();  
          $record['ooid']       = $ooid;
          $record['ootid']      = $ootid;
          $record['doctor_id']    = $mydocpid;
          $record['prosentase']   = $mydocshare;
          $record['is_asisten']   = 't';
          $record['create_id']    = $this->S['userdata']->pid;  
          $record['modify_id']    = $this->S['userdata']->pid;
          $record['status_dokter']  = 3;
          
          $sql = $base->db->getInsertSQL($rs,$record);       
          $ok  = $base->dbquery($sql);
        }
      }
      
      // insert dokter 4
      if(is_array($doc_4))
      {
        foreach($doc_4 as $myrow => $mydocpid)
        {
          $mydocshare = $doc_share_4[$myrow];
          if($mydocshare=='') $mydocshare = 100;
          
          $record = array();  
          $record['ooid']       = $ooid;
          $record['ootid']      = $ootid;
          $record['doctor_id']    = $mydocpid;
          $record['prosentase']   = $mydocshare;
          $record['is_anastesi']    = 't';
          $record['is_asisten']   = 't';
          $record['create_id']    = $this->S['userdata']->pid;  
          $record['modify_id']    = $this->S['userdata']->pid;
          $record['status_dokter']  = 4;
          
          $sql = $base->db->getInsertSQL($rs,$record);       
          $ok  = $base->dbquery($sql);
        }
      }
      
      // insert dokter 5
      if(is_array($doc_5))
      {
        foreach($doc_5 as $myrow => $mydocpid)
        {
          $mydocshare = $doc_share_5[$myrow];
          if($mydocshare=='') $mydocshare = 100;
          
          $record = array();  
          $record['ooid']       = $ooid;
          $record['ootid']      = $ootid;
          $record['doctor_id']    = $mydocpid;
          $record['prosentase']   = $mydocshare;
          $record['is_asisten']   = 'f';
          $record['create_id']    = $this->S['userdata']->pid;  
          $record['modify_id']    = $this->S['userdata']->pid;
          $record['status_dokter']  = 5;
          
          $sql = $base->db->getInsertSQL($rs,$record);       
          $ok  = $base->dbquery($sql);
        }
      }
      
      // insert dokter 6
      if(is_array($doc_6))
      {
        foreach($doc_6 as $myrow => $mydocpid)
        {
          $mydocshare = $doc_share_6[$myrow];
          if($mydocshare=='') $mydocshare = 100;
          
          $record = array();  
          $record['ooid']       = $ooid;
          $record['ootid']      = $ootid;
          $record['doctor_id']    = $mydocpid;
          $record['prosentase']   = $mydocshare;
          $record['is_asisten']   = 'f';
          $record['create_id']    = $this->S['userdata']->pid;  
          $record['modify_id']    = $this->S['userdata']->pid;
          $record['status_dokter']  = 6;
          
          $sql = $base->db->getInsertSQL($rs,$record);       
          $ok  = $base->dbquery($sql);
        }
      }
      
      // insert dokter 7
      if(is_array($doc_7))
      {
        foreach($doc_7 as $myrow => $mydocpid)
        {
          $mydocshare = $doc_share_7[$myrow];
          if($mydocshare=='') $mydocshare = 100;
          
          $record = array();  
          $record['ooid']       = $ooid;
          $record['ootid']      = $ootid;
          $record['doctor_id']    = $mydocpid;
          $record['prosentase']   = $mydocshare;
          $record['is_asisten']   = 'f';
          $record['create_id']    = $this->S['userdata']->pid;  
          $record['modify_id']    = $this->S['userdata']->pid;
          $record['status_dokter']  = 7;
          
          $sql = $base->db->getInsertSQL($rs,$record);       
          $ok  = $base->dbquery($sql);
        }
      }
      
      // insert dokter 8
      if(is_array($doc_8))
      {
        foreach($doc_8 as $myrow => $mydocpid)
        {
          $mydocshare = $doc_share_8[$myrow];
          if($mydocshare=='') $mydocshare = 100;
          
          $record = array();  
          $record['ooid']       = $ooid;
          $record['ootid']      = $ootid;
          $record['doctor_id']    = $mydocpid;
          $record['prosentase']   = $mydocshare;
          $record['is_asisten']   = 'f';
          $record['create_id']    = $this->S['userdata']->pid;  
          $record['modify_id']    = $this->S['userdata']->pid;
          $record['status_dokter']  = 8;
          
          $sql = $base->db->getInsertSQL($rs,$record);       
          $ok  = $base->dbquery($sql);
        }
      }
      
      // insert dokter 9
      if(is_array($doc_9))
      {
        foreach($doc_9 as $myrow => $mydocpid)
        {
          $mydocshare = $doc_share_6[$myrow];
          if($mydocshare=='') $mydocshare = 100;
          
          $record = array();  
          $record['ooid']       = $ooid;
          $record['ootid']      = $ootid;
          $record['doctor_id']    = $mydocpid;
          $record['prosentase']   = $mydocshare;
          $record['is_asisten']   = 'f';
          $record['create_id']    = $this->S['userdata']->pid;  
          $record['modify_id']    = $this->S['userdata']->pid;
          $record['status_dokter']  = 9;
          
          $sql = $base->db->getInsertSQL($rs,$record);       
          $ok  = $base->dbquery($sql);
        }
      }
      
      // insert dokter 10
      if(is_array($doc_10))
      {
        foreach($doc_10 as $myrow => $mydocpid)
        {
          $mydocshare = $doc_share_10[$myrow];
          if($mydocshare=='') $mydocshare = 100;
          
          $record = array();  
          $record['ooid']       = $ooid;
          $record['ootid']      = $ootid;
          $record['doctor_id']    = $mydocpid;
          $record['prosentase']   = $mydocshare;
          $record['is_asisten']   = 'f';
          $record['create_id']    = $this->S['userdata']->pid;  
          $record['modify_id']    = $this->S['userdata']->pid;
          $record['status_dokter']  = 10;
          
          $sql = $base->db->getInsertSQL($rs,$record);       
          $ok  = $base->dbquery($sql);
        }
      }
      
      //insert pemakaian/tarif alat 
      // cek apakah men-charge tarif alat atau tidak
      $cekalatok = $base->dbgetone("SELECT data FROM configs_rs WHERE confname = 'or_use_equipment_charge'");
      
      if($cekalatok=='t')
      {
        $record = array();  
        $record['ooid']     = $ooid;
        $record['regpid']   = $regpid;
        $record['tgl_pakai']  = $tgl_operasi.' '.$jam_operasi.':00';
        $record['create_id']  = $this->S['userdata']->pid;
        $record['modify_id']  = $this->S['userdata']->pid;
        $record['numcount']   = 1;
        $record['doctor_id']  = $doc_1[0];
        $record['otdkid']   = $otdkid[$row];
        $record['ootid']    = $ootid;
        $record['use_type']   = $use_type;                  
        
        $sql ="select * from or_order_alat where ooaid =-1";
        $rs = $base->dbquery($sql);
        $sql = $base->db->getInsertSQL($rs,$record);
        if($ok) $ok  = $base->dbquery($sql);
      }
      
    }  // end foreach otdkid
    
    // hitung recovery room
    if($roomrr!='')
    {
      $tarif_rr = $base->dbgetone("SELECT b.tarif 
                    FROM hotel_class a 
                      JOIN ob_room_tarif b ON a.hcid = b.hcid and b.obrid = ".$roomrr." AND b.fgid=".$fgid." and a.hcid = ".$hcid."
                    order by a.urutan");
      if($tarif_rr=='') $tarif_rr = 0;
    }
    
    // update or_order  
    $record = array();  
    $record['or_type']    = $or_type;
    $record['use_type']   = $use_type;
    $record['is_valid']   = 't';
  
    if($rp_lebih!='')  //biar ngga ketimpa saat masukin tdk yang ke 2
    {
      $record['jam_lebih']  = $jam_lebih;
      $record['rp_lebih']   = $rp_lebih;
    }
    
    if($roomrr!='')  //biar ngga ketimpa saat masukin tdk yang ke 2
    {
      $record['jam_rr']   = $jam_rr;
      $record['roomrr']   = $roomrr;
      $record['rp_lebih_rr']  = @floatval($tarif_rr);
    }

    $record['modify_id']  = $this->S['userdata']->pid;
    $record['modify_time']  = 'now()';
    // $record['tgl_operasi'] = $tgl_operasi.' '.$jam_operasi.':00';
    $record['orrid']    = $orrid;
    $record['hcid']     = $hcid;
    
    $sql = "SELECT * FROM or_order WHERE ooid=".$ooid;    
    $rs = $base->dbquery($sql);
    $sql = $base->db->getUpdateSQL($rs,$record);    
    $ok = $base->dbquery($sql);
    
    // insert iol dan tdk tambahan
    // gabungkan iol dan tdk tambahan
    $tindakan_all = array();
    $i = 0;
    if(is_array($ptiid_iol))
    {
      foreach($ptiid_iol as $myrow => $myptiid)
      {
        $tindakan_all[$i]['ptiid']    = $ptiid_iol[$myrow];
        $tindakan_all[$i]['tdkname']  = $tdkname_iol[$myrow];
        $tindakan_all[$i]['jumlah']   = $jml_iol[$myrow];
        $tindakan_all[$i]['docid']    = $docid_iol[$myrow];
        $i++;
      }
    }
    if(is_array($ptiid_tambahan))
    {
      foreach($ptiid_tambahan as $myrow => $myptiid)
      {
        $tindakan_all[$i]['ptiid']    = $ptiid_tambahan[$myrow];
        $tindakan_all[$i]['tdkname']  = $tdkname_tambahan[$myrow];
        $tindakan_all[$i]['jumlah']   = $jml_tambahan[$myrow];
        $tindakan_all[$i]['docid']    = $docid_tambahan[$myrow];
        $i++;
      }
    }
    //$this->myprint_r($tindakan_all);
    
    if(is_array($tindakan_all))
    {
      foreach($tindakan_all as $myrow => $mytdk)
      {
        // cek tarif
        $ttid = $base->dbgetone("SELECT ttid FROM person WHERE pid = ".$mytdk['docid']);
        $sqh = "select pttid from poly_tdk_tarif where hcid=".$hcid." AND ptiid=".$mytdk['ptiid']." AND fgid=".$fgid." and ttid=".$ttid;
        $pttid = $base->dbGetOne($sqh);
        
        if($pttid == '')
        {
          die('<script language="javascript"> alert(\'Tidak ada tarif untuk tindakan '.$mytdk['tdkname'].'\');  
              window.location.replace(\'?mod=view_bill_controller_popup&cmd=tambahan_iol&pid='.$pid.'&regpid='.$regpid.'&ooid='.$ooid.'&'.MYSID.'\');
            </script>');
        } 
        
        $kebtid = 1; //jenis karcis di hardcode ke 1
        $foc = ($kebtid == '2') ? 'f' : 'n';
        $kebtid = ($ifirm_id!='') ? 4 : $kebtid;
        
        $rec = array();
        
        $rec['regpid']      = $regpid;
        $rec['doctor_id']   = $mytdk['docid'];
        $rec['ptiid']     = $mytdk['ptiid'];
        $rec['status']      = 'null';
        $rec['modify_id']   = $this->S['userdata']->pid;
        $rec['create_id']   = $this->S['userdata']->pid;
        $rec['pttid']     = $pttid;
        $rec['is_tub']      = $foc; 
        $rec['kebijakan_tarif'] = $kebtid;
        $rec['jumlah']      = $mytdk['jumlah'];
        if($oncall=='t'){
          $oncall_persen = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'oncall_konsul_percen'");
          if($oncall_persen=='') $oncall_persen = 0;
          $rec['is_oncall']      = 't';
          $rec['persentase_penambah_tarif'] = $oncall_persen;
        }
        $spt = "SELECT * FROM patient_tindakan WHERE 1=2";
        $rpt = $base->dbquery($spt);
        $sqli = $base->db->getInsertSQL($rpt,$rec);
        
        if($ok) $ok  = $base->dbquery($sqli);       
      }
    }

    /* FT-241456-TC99089-CR_2466_-_Dicom_Cathlab[AI] START */
    # bridging tambah tindakan ke wadah (or_order) existing -> radiologi_order_mst,
    # menyamakan perilaku dengan pembuatan wadah baru di ot_labor_record.php::_OperationAdd
    if ($ok)
    {
      $sql_rad_check = "SELECT a.log_operasi, a.doc_op, a.tgl_operasi,
                                CASE WHEN b.code = 'CL' THEN 'cathlab' ELSE '' END AS source_rad
                         FROM or_order a
                           LEFT JOIN or_sub_jenis b ON b.osjid = a.osjid
                         WHERE a.ooid = ".$ooid;
      $rs_rad_check = $base->dbquery($sql_rad_check);
      $source_rad   = $rs_rad_check->fields['source_rad'];

      if ($source_rad != '')
      {
        $otdkid_list = implode(',', array_map('intval', $otdkid));
        $has_flag    = $otdkid_list != '' ? $base->dbGetOne("SELECT otdkid FROM or_tindakan WHERE otdkid IN ($otdkid_list) AND is_pacs = 't' LIMIT 1") : false;

        if ($has_flag)
        {
          $exists_rad = $base->dbGetOne("SELECT romid FROM radiologi_order_mst WHERE no_photo = ".$ooid." AND source = '".$source_rad."'");

          if (!$exists_rad)
          {
            $record_rad = array();
            $record_rad['regpid']      = $regpid;
            $record_rad['tgl_order']   = $rs_rad_check->fields['tgl_operasi'];
            $record_rad['diag_klinik'] = $rs_rad_check->fields['log_operasi'];
            $record_rad['tester_id']   = $rs_rad_check->fields['doc_op'];
            $record_rad['perujuk_id']  = $rs_reg->fields['doctor_id'];
            $record_rad['no_photo']    = $ooid;
            $record_rad['source']      = $source_rad;

            $rs_rad  = $base->dbQuery("SELECT * FROM radiologi_order_mst WHERE 1 = 2");
            $sql_rad = $base->db->GetInsertSQL($rs_rad, $record_rad);
            $ok      = $base->dbquery($sql_rad);
          }
        }
      }
    }
    /* FT-241456-TC99089-CR_2466_-_Dicom_Cathlab[AI] END */
        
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

			$del = $base->dbQuery("DELETE FROM patient_icd9 WHERE regpid = $regpid AND otdkid IS NOT NULL");
 
      $error_msg = 'Data telah disimpan.';
    }
    else
    {
      $base->db->rollBackTrans(); 
      $error_msg = 'Data GAGAL disimpan.';
    }
  
    die("<script>alert('".$error_msg."');window.opener.location.reload();window.close();</script>");
    
  }/*}}}*/
  
  function sub_detail_treatment($base)/*{{{*/
  {   
  
    if($this->S['userdata']->pid == 1)$base->db->debug=true;
    $dp = new dateparse;

    $ooid=intval($this->get_var('ooid'));
    $regpid=intval($this->get_var('regpid'));
    $pid = $base->dbgetOne("SELECT pid FROM regpatient WHERE regpid=$regpid");
    $act = $this->get_var('act');
    $ooaid = $this->get_var('ooaid');
    
    $tpl=$base->_get_tpl('detail_treatment.html');              
    $tpl->defineDynamicBlock('row');    
    $this->_fill_static_aksi_or($base,$tpl);
    
    $sql = "SELECT nama AS dokter,pid FROM list_dokter";
    $rs1 = $base->dbquery($sql);
    $tpl->assign(array(     
      'CDOKTER'       => $rs1->getMenu2('dr_ans',$anst,true,false,0,'class="textbox" id="dr_ans" '),
      'ALERT_MSG1'      => $base->getLang('Data dokter anastesi belum disimpan'),
      'ALERT_MSG2'      => $base->getLang('Belum ada tindakan'),
      'SIMPAN'      => $base->getLang('Simpan'),
      'BATAL'       => $base->getLang('Batal'),
      'Dokter_Anastesi'     => $base->getLang('Dokter Anastesi'),
      'Pilih_Dokter_Anastesi'   => $base->getLang('Pilih Dokter Anastesi'),
    ));
    
    //$base->db->debug = true;
    $sql = "SELECT a.*,b.jam_lebih,c.tdkname,     
      (SELECT f.nama FROM or_jenis f WHERE f.orjid=c.orjid) AS nama, d.class_name,
      (SELECT g.kategori FROM or_kategori g WHERE g.orkid=c.orkid) AS nama_kat,
      c.orjid, c.nama_dokter_1, c.nama_dokter_2, c.nama_dokter_3, c.nama_dokter_4, c.nama_dokter_5 
      FROM or_order_tdk a,or_order b,or_tindakan c,hotel_class d
      WHERE a.ooid=b.ooid 
      AND a.otdkid=c.otdkid 
      AND d.hcid = a.hcid
      AND b.ooid=$ooid      
    ";    
    $rs = $base->dbquery($sql);   
    
    $tpl->assign(array(
        'VTDK'=> $rs->fields['tdkname'],
        'VTDK_DATE'=> $dp->dbtstamp2stringlong($rs->fields['tgl_tindakan']),
        'Date'=> $base->getLang('Tanggal'),
        'VKET'=> $dp->dbtstamp2stringlong($rs->fields['tgl_tindakan']),
        'VDOKTER'=> $rs->fields['name_real'],
        'VORJIN'=> $rs->fields['nama'],
        'VORKID'=> $rs->fields['nama_kat'],
        'OR_KATEGORI'=> $base->getLang('Surgery Category'),
        'ORJID'=> $rs->fields['orjid'],
        'OOTID'=> $rs->fields['ootid'],
        'VKELAS2'=> $rs->fields['class_name'],
        'SID'=> MYSID,
        'VNC'=>'',
        'VDROP'=>'',
        'DROP'=> '&nbsp;',
    ));   
    
    # Title Dokter Operasi
    $sql = "SELECT odcid, description 
            FROM or_dokter_configs WHERE odcid IN (1,2,3,4,5)";
    $rsDokKet = $base->dbquery($sql);
    while(!$rsDokKet->EOF) {
      $dK[$rsDokKet->fields['odcid']] = $rsDokKet->fields['description'];     
      $rsDokKet->moveNext();
    }
    
    ksort($dK);   
    
    $dK[6] = $rs->fields['nama_dokter_1'];
    $dK[7] = $rs->fields['nama_dokter_2'];
    $dK[8] = $rs->fields['nama_dokter_3'];
    $dK[9] = $rs->fields['nama_dokter_4'];
    $dK[10] = $rs->fields['nama_dokter_5'];
    
    
    // untuk operator dan referer dokter        
    $sql = "SELECT a.*,
      (SELECT e.name_real FROM person e WHERE e.pid=a.doctor_id) AS name_real,
      (SELECT f.name_real FROM person f WHERE f.pid=a.docref_id) AS name_real_ref
      FROM or_order_dokter a
      WHERE       
      a.ooid=$ooid 
      AND a.ootid=".$this->get_var('ootid')."ORDER BY status_dokter asc"
            
    ;   
          
    $rs_doc= $base->dbquery($sql);    
    while(!$rs_doc->EOF){     
      $status = $base->getLang('Dokter Kepala');      
      
      $tpl->assignDynamic('row',array(
        'VNAMA'           => $rs_doc->fields['name_real'].' ( '.$rs_doc->fields['prosentase'].' % )',
        'VREFERER_DOCTOR' => $rs_doc->fields['name_real_ref'],
        'VSTATUS'         => $status,
        'VDOKKET'         => $dK[$rs_doc->fields['status_dokter']],
      ));
      $tpl->parseConcatDynamic('row');
      $rs_doc->moveNext();
    } 
    
    // untuk dokter anastesis   
    $sql="SELECT b.name_real FROM or_order_dokter a, person b 
      WHERE a.ooid=$ooid AND a.is_anastesi='t' AND a.doctor_id=b.pid
    ";
    
    $rs_ans = $base->dbGetOne($sql);
    if($rs_ans!="")
      $anst=$rs_ans;
    else
      $anst=$base->getLang('Dokter anastesi belum dipilih');      
      
    $tpl->assign(array(
      'VDOKTER_ANASTESI'  => $anst,
      'DOKTER_ANASTESI'   => "<b>".$base->getLang('Dokter Anastesi')."</b>",
    ));   
    
      
    $tpl->assign(array(
      'PID'=>$pid,
      'OOID'=>$ooid,
      'REGPID'=>$regpid,
      'KODE'      =>$base->getLang('No. Kode Alat'),
      'NAMA_ALAT'   =>$base->getLang('Nama Alat'),
      'REFERER_DOCTOR'  =>$base->getLang('Dokter Perujuk'),
      'TEAM_DOKTER'   =>$base->getLang('Tim Dokter'),
      'TREATMENT_DETAIL'  =>$base->getLang('Detail Tindakan'),
      'CLOSE'     =>$base->getLang('Tutup'),
      'OR_JENIS'    =>$base->getLang('Bagian Operasi'),
      'TAMBAH_ALAT'   =>$base->getLang('Tambah Alat'),
      'BUTTON1'   =>$base->getLang('Tambah Alat'),
      'SUBMIT'    =>$base->getLang('Submit'),
      'BATAL'     =>$base->getLang('Batal'),
      'NUM'     =>$base->getLang('Jumlah Pemakaian'), 
      'ERR'       =>$this->get_var('error_msg'),
      'No. Rekam Medis'=>$base->getLang('No. Rekam Medis'),
      'LAPORAN PASCA OPERASI'=>$base->getLang('Laporan Pasca Operasi'),
      'Nama Pasien'     =>$base->getLang('Nama Pasien'),
      'Dokter Perawat'    =>$base->getLang('Dokter Perawat'),
      'No. Registrasi'    =>$base->getLang('No Registrasi'),
      'Ruang Tempat Tindakan Dilakukan'=>$base->getLang('Ruang Tempat Tindakan Dilakukan'),
      'Kelas'     =>$base->getLang('Kelas'),
      'Jam Lebih Pemakaian Ruangan'=>$base->getLang('Jam Lebih Pemakaian Ruangan'),
      'Dokter'=>$base->getLang('Dokter'),
      'Dokter_Operator'=>$base->getLang('Dokter Kepala'),
      'Jam'     =>$base->getLang('Jam '),
      'Tanggal Operasi'=>$base->getLang('Tanggal Operasi'),
      'Diagnosa Awal' =>$base->getLang('Diagnosa Awal'),
      'TINDAKAN_OPERASI_YANG_DILAKUKAN'=>$base->getLang('Tindakan Operasi Yang Dilakukan'),
      'Tindakan'    =>$base->getLang('Tindakan'),
      'Waktu Pelaksanaan'=>$base->getLang('Waktu Pelaksanaan'),
      'PEMAKAIAN_OBAT/ALKES_DI_RUANG_OPERASI'=>$base->getLang('Pemakaian Obat/Alkes Diruang Operasi'),
      'Tgl. Pemberian'=>$base->getLang('Tgl. Pemberian'),
      'Gudang Obat' =>$base->getLang('Gudang Obat'),
      'Nomor Resep' =>$base->getLang('No Resep'),
      'Dokter'    =>$base->getLang('Dokter'),
      'CATATAN_LAPORAN_OPERASI'=>$base->getLang('Catatan laporan Operasi'),
      'Tambah Tindakan'=>$base->getLang('Tambah Tindakan'),
      'Tambah Pemakaian Obat &amp; Alkes'=>$base->getLang('Tambah Pemakaian Obat & Alkes'),
      'DATA_PASIEN' =>$base->getLang('Data Pasien'),
      'Tindakan'    =>$base->getLang('Tindakan'),
      'tindakan'    =>$base->getLang('Tindakan'),
      'SID'     =>MYSID,
    ));
    
    $sql="SELECT a.*,a.jam_lebih,b.pid,
      (SELECT c.room_name FROM or_room c WHERE c.orrid=a.orrid) AS room,
      (SELECT d.class_name FROM hotel_class d WHERE d.hcid=a.hcid) AS class,
      (SELECT e.tdkname FROM or_tindakan e WHERE e.otdkid=a.otdkid) AS tindakan
      FROM or_order a,regpatient b WHERE a.regpid=b.regpid AND a.ooid=$ooid
    ";    
    $rs = $base->dbquery($sql);
    
    // =================== BEGIN RUANGAN =================== //           
    $sj="SELECT * FROM vregpatient WHERE regpid='$regpid'";
    $rj=$base->dbquery($sj);        
    $kelas=$rj->fields['class_name'];
    $ruang=$rj->fields['room_prefix'] . " " . $rj->fields['room_nr'];
    $bed=$rj->fields['bed_prefix'] . " " . $rj->fields['bed_nr'];   
    $vroom=$kelas . ' / ' . $ruang . ' / ' . $bed;                              
    $room_ok = $rs->fields['room'];
    $sql = "SELECT a.or_type,a.use_type,a.orrid,a.hcid,b.fgid,b.ifirm_id FROM or_order a, regpatient b WHERE a.regpid=b.regpid AND a.regpid=$regpid AND ooid=".$this->get_var('ooid');
    $type = $base->dbQuery($sql);
    
    // untuk or tpye
        $val[1]=$base->getLang('Khusus');
        $val[2]=$base->getLang('Besar');
        $val[3]=$base->getLang('Sedang');
        $val[4]=$base->getLang('Kecil');        
        $i=1;
        for($i==1;$i<=4;$i++){                  
          if($i==$type->fields['or_type'])
            $or_type=$val[$i];          
        }
        
        // untuk use type       
      $use_type = $base->dbgetOne("SELECT utname FROM use_type WHERE utid=".$type->fields['use_type']);
        /*$value[1]=$base->getLang('Elektif');
        $value[2]=$base->getLang('Luar Jam Kerja');
        $value[3]=$base->getLang('Emergensi');
        
        $i=1;
        for($i==1;$i<=3;$i++){        
          if($i==$type->fields['use_type'])
            $use_type.="<option value=".$i." selected >".$value[$i]."</option>";
        } */  
        // ================== END RUANGAN ====================== //

    

    $tpl->assign(array(
      'VNP'   => $this->_get_patient_name($base,@intval($rs->fields['pid'])),
      'VNORM'   => $this->get_medical_record_id($rs->fields['pid']),
      'VTGL_OR' => $dp->dbtstamp2stringlong($rs->fields['tgl_operasi']),
      'VND'   => $this->_get_doctor_name($base,@intval($rs->fields['doctor_id'])),
      'VNOREG'  => $this->get_admit_id($rs->fields['regpid']),
      'VDIAGNOSA' => nl2br($rs->fields['log_operasi']),
      'VDIAG'   => $rs->fields['hasil'],
      'VRUANG'  => $room_ok,
      'VRUANG'  => $room_ok,
      'VOR_TYPE'  => $or_type,
      'OR_TYPE' => $base->getLang('Tipe Operasi'),
      'USE_TYPE'  => $base->getLang('Tipe Penggunaan'),
      'VUSE_TYPE' => $use_type,
      'VTIN_OR' => $rs->fields['tindakan'],
      'VKELAS'  => $vroom,//$rs->fields['class'],
      'JAM_LEBIH' => round($rs->fields['jam_lebih'],0),
    ));
    
    
    $this->tpl = $tpl;
  
  }/*}}}*/

  function sub_searchICD($base) /*{{{*/
        {
            $q   = $this->get_var('q');
      
        $sql = "SELECT kode_brg,nama_brg 
          FROM mst_barang 
          WHERE kel_brg IN('OBAT', 'ALAT KESEHATAN', 'ALKES KONSINYASI', 'OBAT KONSINYASI') 
            AND is_aktif='t' 
            AND lower(nama_brg) LIKE lower('%$q%')";
      $sql = "SELECT (kode || ' ' || nama) as nama FROM icd10 WHERE lower(kode) LIKE lower('%$q%') OR lower(nama) LIKE lower('%$q%')";
            $rs  = $base->dbQuery($sql);
        while(!$rs->EOF)
        {    
           //$pos =strpos(strtolower($rs->fields['nama_brg']), strtolower($q));  
          //if ($pos!== false) {
            echo $rs->fields['nama']."\n";        
         //}
          $rs->moveNext();
        }
            
            die();
        
        }/*}}}*/

  function sub_real_order_add ($base) /*{{{*/
  {
    // 110681
    #$base->db->debug = false;

    $tpl = $base->_get_tpl('real_order_or.html');

    $regpid = $this->get_var('regpid', -1);
    $backmod = $this->get_var('backmod');
    $pid = $this->get_var('pid');
    $tgl = date('Y-m-d');

    $tpl->assign('backmod', $backmod);

      // Disable form
      if ($this->is_orderable($base, $regpid) == false)
      {
          $tpl->assign('VMSG','<center><h1><font color=red>'.$this->error_message($base,1).'</font></h1></center>');
          $tpl->assign('VDISPLAY1', ' style="display:none"');
          $tpl->assign('VDISPLAY2', '');
      }
      else
      {
          $tpl->assign('VDISPLAY1', '');
          $tpl->assign('VDISPLAY2', ' style="display:none"');
      }

    // Cek kalo untuk data registrasi pasien yang sudah lalu (2 regpid lalu) sudah tidak bisa lagi order [Rio R]
    if ($regpid < $base->dbgetOne("SELECT MAX(regpid) FROM regpatient WHERE pid = $pid AND is_perjanjian = 'f'"))
      $tpl->assign('DISABLE', 'onload="return disable_form1(document.all);"');
    else
      $tpl->assign('DISABLE', "");

    //$sql = "SELECT a.class_name,a.hcid FROM hotel_class a,or_tarif_standard b WHERE a.is_temp_closed='f' AND a.hcid=b.hcid AND b.otdkid=$otdkid ORDER BY a.hcid";

    // Cek kalo pasien dalam hari yang sama telah melakukan operasi, maka tidak perlu order ruangan lagi [Rio R]
    $sqlCheck = "SELECT COUNT(ooid) AS jumlah FROM or_order WHERE regpid = $regpid AND DATE(tgl_operasi) = '$tgl'";
    $rsCheck = $base->dbQuery($sqlCheck);

    if ($rsCheck->fields['jumlah'] >= 1) {
      $tpl->assign('REGPID', $regpid);
      $tpl->assign('PID', $pid);
      $tpl->assign('DISABLE', 'onload="return disable_form(document.all);"');
      $tpl->assign('SID', MYSID);
    }
    else
      $tpl->assign('DISABLE', "");

    ################################################
      $tpl->Assign(array(
        'MSG' => '',
      'Pilih Terlebih Dahulu Ruangan Tempat Tindakan Dilakukan'=>'Pilih Terlebih Dahulu Ruangan Tempat Tindakan Dilakukan',
      'Apakah di Ruang OK atau VK'=>'Apakah di Ruang OK atau VK',
      'Data Pemesanan Ruang Operasi Sudah Dimasukan'=>'Data Pemesanan Ruang Operasi Sudah Dimasukan',
      'Untuk Mengisi Catatan Hasil Operasi, Silahkan Lihat di Daftar Pasien Ruang Bedah atau Ruang Bersalin'=>'Untuk Mengisi Catatan Hasil Operasi, Silahkan Lihat di Daftar Pasien Ruang Bedah atau Ruang Bersalin',
      'Anda Tidak Bisa Melakukan Pemesanan Ruang Operasi Untuk Data Registrasi Yang Telah Lalu'=>'Anda Tidak Bisa Melakukan Pemesanan Ruang Operasi Untuk Data Registrasi Yang Telah Lalu',   
      ));

    $this->_fill_dynamic_aksi_or($base, $tpl);
    $this->_fill_static_aksi_or($base, $tpl);

      $this->tpl = $tpl;
  } /*}}}*/

  function sub_addnew($base)/*{{{*/
  {
    // 110681 II
    $pid = $this->get_var('pid');
    $regpid = $this->get_var('regpid',-1);
    $d = $this->get_var('d');
    $m = $this->get_var('m');
    $y = $this->get_var('y');
    $d_bl = $this->get_var('d_bl');
    $m_bl = $this->get_var('m_bl');
    $y_bl = $this->get_var('y_bl');
    $lama_ok = @intval($this->get_var('lama_ok'));
    
    $mcid = $_SESSION['userdata']->pid;
    $tstamp = mktime(date('G'),0,0,$m,$d,$y);
    $tstamp_bl = mktime(date('G'),0,0,$m_bl,$d_bl,$y_bl);
      $tgl = date('Y-m-d',$tstamp);
    $tgl_bl = date('Y-m-d',$tstamp_bl);
    $backmod = $this->get_var('backmod');
      
    //cek kalo-kalo odc
    $sql = "SELECT a.dept_code FROM department a,regpatient b WHERE a.did=b.current_dept_nr AND b.regpid=$regpid";
    $cek = $base->dbGetOne($sql);
    if ($cek == 'odc')
    {
      $is_odc = 't';
      $hcid_odc = 0;
    }
    else
    {
      $is_odc = 'f';
    }
        
        //TEMP-----
        //$sql_otdk = "SELECT * FROM or_tindakan LIMIT 1";
        //$rs_otdk = $base->dbquery($sql_otdk);
        //$otdkid = $rs_otdk->fields["otdkid"];
        //---------
        $jam1 = $tgl.' '.$this->get_var('jam');
    $jam2 = $base->dbgetone("SELECT reg_date FROM regpatient WHERE regpid =".$regpid);
    if ($jam1<$jam2){
      die("<script>alert ('Tanggal dan jam tidak boleh sebelum tanggal dan jam registrasi'); window.location.replace('?mod=order_or&cmd=real_order_add&regpid=".$regpid."&pid=".$pid."&".MYSID."');</script>");
    }
    $otdkid = $this->get_var('otdkid');

    $tgl_mulai = $tgl.' '.$this->get_var('jam');
    $tgl_mulai = date('d-m-Y H:i:s', strtotime($tgl_mulai));
    $wkt_end = $base->dbGetone("SELECT TO_TIMESTAMP('$tgl_mulai', 'DD-MM-YYYY hh24:mi:ss') + interval '$lama_ok minutes'");
        
    $record = array();
    $record['is_odc'] = $is_odc;
    $record['regpid'] = $this->get_var('regpid');
    $record['doctor_id'] = $base->dbGetOne("SELECT doctor_id FROM regpatient WHERE regpid=$regpid");
    $record['tgl_operasi'] = $record['tgl_operasi_tmp'] = $record['wkt_mulai'] = $tgl.' '.$this->get_var('jam');
    $record['tgl_bl'] = ($tgl_bl == '1970-01-01') ? NULL : $tgl_bl.' '.$this->get_var('jam_bl');
    $record['log_operasi'] = $this->get_var('cat_or');
    $record['hcid'] = $this->get_var('hcid',$hcid_odc);   
    $record['modify_id'] = $_SESSION['userdata']->pid;    
    $record['orrid'] = $this->get_var('orrid');
    $record['status_approve'] = 0;
    $record['wkt_selesai'] = $wkt_end;
    $record['estimasi_waktu'] = $lama_ok;
        
        if ($this->get_var('orkid'))
        {
      $record['orkid'] = $this->get_var('orkid');
        }
        
        if ($this->get_var('orkid'))
        {
      $record['orjid'] = $this->get_var('orjid');
        }
        
        if ($this->get_var('otdkid'))
        {
      $record['otdkid'] = $this->get_var('otdkid');
        }
        
    $record['or_type'] = $this->get_var('or_type');
    $record['use_type'] = $this->get_var('use_type');
    $record['create_id'] = $_SESSION['userdata']->pid;

    /* penambahan kolom */
    $record['berat_badan'] = $this->get_var('berat_badan');
    $record['tensi_suhu'] = $this->get_var('tensi_suhu');
    $record['doc_op'] = $this->get_var('doc_op');
    $record['program_ok'] = $this->get_var('program_ok');
    $record['jenis_anestesi'] = $this->get_var('jenis_anestesi');
    $record['riwayat_penyakit'] = $this->get_var('riwayat_penyakit');
    $record['spo'] = $this->get_var('spo');
    $record['type_ok'] = $this->get_var('type_ok');

    //sql insert or_order
    $sql = "SELECT * FROM or_order WHERE ooid= -1";
    $rs = $base->dbquery($sql);
    $sql = $base->db->getInsertSQL($rs,$record);
    //die("TEST ($cek) $sql");
    $ok = $base->dbquery($sql);
        $ooid = $base->dbGetOne("SELECT currval('or_order_ooid_seq')");
        $s = "?mod=detail_pasop&regpid={$regpid}&ooid={$ooid}&".MYSID;
    $s = "?mod=ruang_operasi_order&regpid=$regpid&pid=$pid&".MYSID;
    //UPDATE table perjanjian untuk regpid yang sama
    $sql1 = "UPDATE perjanjian_ok_vk SET is_valid='t' WHERE tipe_operasi=1 AND peid IN (SELECT peid FROM perjanjian WHERE regpid={$regpid})";
    $rs1 = $base->dbQuery($sql1);
  
    if($backmod!='') die("<script language='javascript'>window.opener.location.reload();window.close();</script>");
    /*die("<script language='javascript'>window.opener.location.replace('{$s}');window.close();</script>");   */
  
  /*  die("<script language='javascript'>window.opener.location.replace('?mod=ruang_operasi&regpid=".$regpid."&pid=".$pid."&".MYSID."');window.close();</script>");
  */

    die("<script language='javascript'>window.location.replace('?mod=ruang_operasi_order&page=operasi&regpid=".$regpid."&pid=".$pid."&".MYSID."');</script>");

  }/*}}}*/

  function sub_order_or($base)/*{{{*/
  {
    // 110681 III rioo
        //$base->db->debug = true;
    $base->kcfg['soft_error'] = true;
    $regpid = $this->get_var('regpid');
    $pid = $this->get_var('pid');
    $tpl = $base->_get_tpl('or_list.html');
    $d = new DateParse;
    $tpl->defineDynamicBlock('row');
    $backmod = $this->get_var('backmod');
    $tpl->assign('backmod', $backmod);

    //B: buat_mobile_jkn
    $cek_janji = $base->dbQuery("SELECT a.*,b.reg_date FROM perjanjian_operasi a
			JOIN regpatient b ON (a.pid = b.pid)
			WHERE a.regpid IS NULL
			AND b.regpid = ".$regpid);  
    $hide_op = 'none';
    if(!$cek_janji->EOF){
      $jam1 = $cek_janji->fields['tgl_operasi'].' '.$cek_janji->fields['jam_operasi'];
      $jam2 = $cek_janji->fields['reg_date'];
      if (date('d-m-Y',strtotime($jam1))==date('d-m-Y',strtotime($jam2))){
        $hide_op = '';
      }else{
        $hide_op = 'none';
      }
    }
    $tpl->assign('VDISOP',$hide_op);
    //E: buat_mobile_jkn   

    // disable page input
    $this->_fill_static_order_or($base,$tpl);
    //sql
    $sql = "(
              SELECT a.ooid,a.regpid,a.doctor_id,a.tgl_operasi,a.tgl_selesai,a.hcid,a.orrid,a.tgl_bl,
                  b.room_name,'f' AS is_perjanjian, get_name(a.create_id) as user,a.log_operasi as diagnosa_awal,
                  a.use_type AS tipe, d.sex as gender, a.status_approve
                  , get_name(a.approve_by) user_appv, a.approve_date
              FROM or_order a, or_room b, regpatient c, person d
              WHERE a.orrid=b.orrid AND a.regpid=$regpid AND a.regpid = c.regpid AND c.pid = d.pid
              ORDER BY a.ooid
            )
            UNION ALL
            (
              SELECT x.povid AS ooid,z.regpid AS regpid,x.doctor_id,x.tgl_operasi AS tgl_operasi,NULL AS tgl_selesai,
                  NULL AS hcid,x.orrid,NULL AS tgl_bl,y.room_name,'t' AS is_perjanjian,get_name(x.create_id) as user,
                  x.log_operasi as diagnosa_awal,NULL AS tipe, 'm' as gender, NULL AS status_approve
                  , NULL AS user_appv, NULL AS approve_date
              FROM  perjanjian_ok_vk x,or_room y, perjanjian z
              WHERE x.orrid=y.orrid AND x.peid=z.peid AND z.regpid={$regpid} AND x.is_valid=false
            )
            UNION ALL
            (
              SELECT x.poid AS ooid,x.regpid AS regpid,x.dr_operator,x.tgl_operasi AS tgl_operasi,NULL AS tgl_selesai,
                  NULL AS hcid,x.orrid,NULL AS tgl_bl,y.room_name,'t' AS is_perjanjian,get_name(x.create_id) as user,
                  x.diagnosa as diagnosa_awal,NULL AS tipe, x.sex as gender, NULL AS status_approve
                  , NULL AS user_appv, NULL AS approve_date
              FROM  perjanjian_operasi x,or_room y
              WHERE x.orrid=y.orrid AND x.regpid IS NOT NULL AND x.regpid ={$regpid} AND 
                  (SELECT MAX(z.regpid) from or_order z where z.regpid = x.regpid) IS NULL
            )";
            
    $p = new TeraNavbar($base);
    $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
    // if ($_SESSION['userdata']->pid == 1) echo '<pre>'.$sql.'</pre>';
    
    $sex = $base->dbGetOne("SELECT sex FROM person WHERE pid={$pid}"); 
    if ($sex == "m")
    {
        $hide = "display:none;";
    }
    
    $tpl->assign('DISP', $hide);
        

    $l = "";
    $links = $p->getlinks("all", "on");
    for ($y = 0; $y < count($links); $y++) 
    {
      $l .= $links[$y] . "&nbsp;&nbsp;";
    }

    $rs_row=$base->dbquery($sql);
    if ($rs_row->RecordCount()>15)  $tpl->assign('PREVNEXT',$l);
    else $tpl->assign('PREVNEXT','');
    
    if($rs_row->RecordCount()==1 && $rs->fields['is_perjanjian']=='t') 
    {       
      $noneBayi = 'none';   
    }
    else 
    {            
      $noneBayi = '';
    }
    
    $tpl->assign('VDISPLAY', $noneBayi);
    
    if ($rs->EOF)
    {
      $tpl->assign('row','');
      $tpl->assign('KET',''.$base->getLang('List Masih Kosong'));
    }
    else $tpl->assign('KET','');

    $no=1;
    while (!$rs->EOF)
    {
      $info = "";
      if($rs->fields['is_perjanjian']=='t')
      {
        
        $fungsi="<i>Belum di Validasi (Perjanjian)</i>";
        //$fungsi = '<input  type="button" class="buttons" value="VALIDATE" name="submit" onclick="window.location.replace(\'?mod=order_or&cmd=real_order_add&pid='.$pid.'&regpid='.$regpid.'&perjanjian_operasi=1'.$link_janji.'&'.MYSID.'\');"></input> ';
        $info = "(Perjanjian)";
      }
      else
      {
  //      $fungsi = '<a href="?mod=detail_pasop&ooid='.$rs->fields['ooid'].'&pid='.$pid.'&regpid='.$regpid.'&'.MYSID.'"> <img src="images/icon/note.gif" border=0 align="absmiddle" alt="Edit ".$base->getLang('Order Ruang Operasi')."!"></a>';
        $fungsi = "<input type=\"button\" class=\"buttons\" value=\"Lihat Data\" onClick=\"window.location.replace('?mod=detail_pasop&ooid=".$rs->fields['ooid']."&pid=$pid&regpid=$regpid&".MYSID."')\">";
        #$fungsi .= '&nbsp;<input type="button" class="buttons" value="'.$base->getLang('Operative Record').'" onClick="window.location.replace(\'?mod=dok_keperawatan&cmd=list&pid='.$pid.'&regpid='.$rs->fields['regpid'].'&ooid='.$rs->fields['ooid'].'&'.MYSID.'\');">';
        #if($rs->fields['tgl_selesai']=='') $fungsi .= '&nbsp;<input type="button" class="buttons" value="'.$base->getLang('Tanggal selesai operasi').'" onClick="NewWindow(\'?mod=update_or_order&ruang=ok&pid='.$pid.'&regpid='.$rs->fields['regpid'].'&ooid='.$rs->fields['ooid'].'&'.MYSID.'\', \'or_update\', 470, 280, \'yes\');">';        
        #$fungsi .= '&nbsp;<input type="button" class="buttons" value="'.$base->getLang('Hapus data operasi').'" onClick="if(confirm(\'apakah data operasi akan dihapus\')) window.location.replace(\'?mod=delete_or_order&pid='.$pid.'&regpid='.$rs->fields['regpid'].'&ooid='.$rs->fields['ooid'].'&from=ok&'.MYSID.'\');return false;">';
      }
  /*  
      if($rs->fields['tipe']==1) $tipe_operasi="Elective";
      elseif($rs->fields['tipe']==2) $tipe_operasi=$base->GetLang("Luar jam kerja");
      elseif($rs->fields['tipe']==3) $tipe_operasi="Emergency";
      else $tipe_operasi="";*/

      if ($rs->fields['status_approve'] == 0) {
        $btnedit = '<input type="button" onclick="editData(\''.$rs->fields['ooid'].'\');" name="edit" id="edit" value="Edit" />';
        $btndelete = '<input type="button" onclick="deleteData(\''.$rs->fields['ooid'].'\');" name="delete" id="delete" value="Delete" />';
      } else
        $btnedit = $btndelete = '';

  //cv 110615, data ambil dari tabel use_type
      $tipe_operasi = ($rs->fields['tipe']!='')? $base->dbGetOne("SELECT utname FROM use_type WHERE utid=".$rs->fields['tipe']) : "";
      $d = new DateParse;
      $noneBayiR = $noneBayi;
      if($rs->fields['gender']=='m') $noneBayiR = 'none';
      
      $tpl->assignDynamic('row',array(
            'VNO'       =>  $no,
            'VRUANGAN'  =>  $rs->fields['room_name'].$info,
            'VKATEGORI' =>  $rs->fields['tdkname'],
            'VDOKTER'   =>  trim($this->_get_doctor_name($base,$rs->fields['doctor_id'])),
            'VTGL'      =>  $d->dbtstamp2string($rs->fields['tgl_operasi']),
            'VJAM'      =>  substr($rs->fields['tgl_operasi'],11,5),
            'VTGL_ORDER'=> ($rs->fields['tgl_operasi'] != '' ) ? $d->dbtstamp2stringlong($rs->fields['tgl_operasi']) : '',
            'VTGL_BL'     =>  $d->dbtstamp2string($rs->fields['tgl_bl']),
            'VJAM_BL'     =>  substr($rs->fields['tgl_bl'],11,5),
            'VFUNGSI'   =>  $fungsi,
            'VUSER'     =>  $rs->fields['user'],
            'VDIAGNOSA_AWAL'  => $rs->fields['diagnosa_awal'],//$rs->fields['log_operasi'],
            'VTYPE'     =>  $tipe_operasi,
            'VDISPLAY'  =>  $noneBayiR,
            'EDIT'        => $btnedit,
            'DEL'       => $btndelete,
            'VUSER_APPROVE' => $rs->fields['user_appv'],
            'VTGL_APPROVE'  => ($rs->fields['approve_date'] != '' ) ? $d->dbtstamp2stringlong($rs->fields['approve_date']) : '',
      ));
      $tpl->parseConcatDynamic('row');
      $rs->MoveNext();
      $no++;
    }

    $tpl->assign('VDISPLAY', $noneBayiR);

    $this->tpl=$tpl;
  }/*}}}*/

  //--------order ruang operasi
  function sub_aksi_or__OLD($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('order_or.html');
    $tpl->Assign('MSG',$this->page_msg);
    $tpl->defineDynamicBlock(array('row1','row2','row','row3','row4'));
    $this->_fill_static_aksi_or($base,$tpl);
    $this->_fill_dynamic_aksi_or($base,$tpl);
    
    switch ($this->get_var('aksi'))
    {     
      case 'tambah_dokter' :
          $docid=$this->get_var('doctorid');
          if (!$docid) break;
          if (is_array($_SESSION['docterpembantu'])){
            if(!in_array($docid,$_SESSION['docterpembantu'])) array_push($_SESSION['docterpembantu'],$docid);
          }
          else
          {
            $doc_arr[0]=$docid;
            $_SESSION['docterpembantu']=$doc_arr;
          }
          $this->_fill_dokter_pembantu($base,$tpl);
          //list dokter pembantu 
          if (is_array($_SESSION['docterpembantu2'])) $this->_fill_dokter_pembantu2($base,$tpl);
          else
          {
            $tpl->assignDynamic('row3',array(
                'VNM_DOC2A' =>  '&nbsp;',
                'VTGL_DOC2A'  =>  '',
                'VJAM_DOC2A'  =>  ''
                ));
            $tpl->parseConcatDynamic('row3');
          }
          //list doc anasthersi
          if (is_array($_SESSION['anasthesi'])) $this->_fill_anasthesi($base,$tpl);
          else
          {
            $tpl->assignDynamic('row2',array(
                'VNM_DOCA'  =>  '&nbsp;',
                'VTGL_DOCA' =>  '',
                'VJAM_DOCA' =>  ''
                ));
            $tpl->parseConcatDynamic('row2');
          }
          //list doc pemb anasthersi
          if (is_array($_SESSION['anasthesi2'])) $this->_fill_anasthesi2($base,$tpl);
          else
          {
            $tpl->assignDynamic('row4',array(
                'VNM_DOC2B' =>  '&nbsp;',
                'VTGL_DOCA2B' =>  '',
                'VJAM_DOCA2B' =>  ''
                ));
            $tpl->parseConcatDynamic('row4');
          }
          break;

        case 'tambah_dokter2' :
            $docid=$this->get_var('doctorid');
            if (!$docid) break;
            if (is_array($_SESSION['docterpembantu2'])) 
            {
              if(!in_array($docid,$_SESSION['docterpembantu2'])) array_push($_SESSION['docterpembantu2'],$docid);
            }
            else
            {
              $doc_arr[0]=$docid;
              $_SESSION['docterpembantu2']=$doc_arr;
            }
            $this->_fill_dokter_pembantu2($base,$tpl);
            // list dokter 
            if (is_array($_SESSION['docterpembantu'])) $this->_fill_dokter_pembantu($base,$tpl);
            else
            {
              $tpl->assignDynamic('row1',array(
                  'VNM_DOC2'  =>  '&nbsp;',
                  'VTGL_DOC2' =>  '',
                  'VJAM_DOC2' =>  '',
                  ));
              $tpl->parseConcatDynamic('row1');
            }
            //list dokter anasthesi
            if (is_array($_SESSION['anasthesi'])) $this->_fill_anasthesi($base,$tpl);
              else
              {
                $tpl->assignDynamic('row2',array(
                    'VNM_DOCA'  =>  '&nbsp;',
                    'VTGL_DOCA' =>  '',
                    'VJAM_DOCA' =>  ''
                    ));
                $tpl->parseConcatDynamic('row2');
              }
              // list pembantu anasthesi
              if (is_array($_SESSION['anasthesi2'])) $this->_fill_anasthesi2($base,$tpl);
              else
              {
                $tpl->assignDynamic('row4',array(
                    'VNM_DOC2B' =>  '&nbsp;',
                    'VTGL_DOCA2B' =>  '',
                    'VJAM_DOCA2B' =>  ''
                    ));
                $tpl->parseConcatDynamic('row4');
              }
              break;

        case 'tambah_anasthesi' :
              $anasthesiid=$this->get_var('doctorid');
              if (!$anasthesiid) break;
              if (is_array($_SESSION['anasthesi'])) 
              {
                if(!in_array($anasthesiid,$_SESSION['anasthesi'])) array_push($_SESSION['anasthesi'],$anasthesiid);
              }
              else
              {
                $anasthesi_arr[0]=$anasthesiid;
                $_SESSION['anasthesi']=$anasthesi_arr;
              }
              $this->_fill_anasthesi($base,$tpl);
            //list dokter pembantu
              if (is_array($_SESSION['docterpembantu'])) $this->_fill_dokter_pembantu($base,$tpl);
              else
              {
                $tpl->assignDynamic('row1',array(
                    'VNM_DOC2'  =>  '&nbsp;',
                    'VTGL_DOC2' =>  '',
                    'VJAM_DOC2' =>  '',
                    ));
                $tpl->parseConcatDynamic('row1');
              }
            //list dokter pembantu 
              if (is_array($_SESSION['docterpembantu2'])) $this->_fill_dokter_pembantu2($base,$tpl);
              else
              {
                $tpl->assignDynamic('row3',array(
                    'VNM_DOC2A' =>  '&nbsp;',
                    'VTGL_DOC2A'  =>  '',
                    'VJAM_DOC2A'  =>  ''
                    ));
                $tpl->parseConcatDynamic('row3');
              }
          //list doc pemb anasthersi
              if (is_array($_SESSION['anasthesi2'])) $this->_fill_anasthesi2($base,$tpl);
              else
              {
                $tpl->assignDynamic('row4',array(
                    'VNM_DOC2B' =>  '&nbsp;',
                    'VTGL_DOCA2B' =>  '',
                    'VJAM_DOCA2B' =>  ''
                    ));
                $tpl->parseConcatDynamic('row4');
              }
              break;

        case 'tambah_anasthesi2' :
              $anasthesiid2=$this->get_var('doctorid');
              if (!$anasthesiid2) break;
              if (is_array($_SESSION['anasthesi2']))  
                {
                  if(!in_array($anasthesiid2,$_SESSION['anasthesi2'])) array_push($_SESSION['anasthesi2'],$anasthesiid2);
                }
                else
                {
                  $anasthesi_arr2[0]=$anasthesiid2;
                  $_SESSION['anasthesi2']=$anasthesi_arr2;
                }
              $this->_fill_anasthesi2($base,$tpl);
              //list dokter 
              if (is_array($_SESSION['docterpembantu'])) $this->_fill_dokter_pembantu($base,$tpl);
              else
              {
                $tpl->assignDynamic('row1',array(
                    'VNM_DOC2'  =>  '&nbsp;',
                    'VTGL_DOC2' =>  '',
                    'VJAM_DOC2' =>  ''
                    ));
                $tpl->parseConcatDynamic('row1');
              }
          //list dokter pembantu 
              if (is_array($_SESSION['docterpembantu2'])) $this->_fill_dokter_pembantu2($base,$tpl);
              else
              {
                $tpl->assignDynamic('row3',array(
                    'VNM_DOC2A' =>  '&nbsp;',
                    'VTGL_DOC2A'  =>  '',
                    'VJAM_DOC2A'  =>  ''
                    ));
                $tpl->parseConcatDynamic('row3');
              }
          
          //list doc anasthesi
              if (is_array($_SESSION['anasthesi'])) $this->_fill_anasthesi($base,$tpl);
              else
              {
                $tpl->assignDynamic('row2',array(
                    'VNM_DOCA'  =>  '&nbsp;',
                    'VTGL_DOCA' =>  '',
                    'VJAM_DOCA' =>  ''
                    ));
                $tpl->parseConcatDynamic('row2');
              }
        break;
      
      // default aksi
      case 'addnew' :
      case 'add' :
        if($this->get_var('orjid')==''){
          $_SESSION['docterpembantu']='';
          unset($_SESSION['docterpembantu']);
          $_SESSION['docterpembantu2']='';
          unset($_SESSION['docterpembantu2']);
          $_SESSION['anasthesi']='';
          unset($_SESSION['anasthesi']);
          $_SESSION['anasthesi2']='';
          unset($_SESSION['anasthesi2']);
          $_SESSION['pers_alat']='';
          unset($_SESSION['pers_alat']);
        }
        
        $tpl->assignDynamic('row1',array(
              'VNM_DOC2'  =>  '&nbsp;',
              'VTGL_DOC2' =>  '',
              'VJAM_DOC2' =>  '',
              ));
        $tpl->parseConcatDynamic('row1');
        $tpl->assignDynamic('row2',array(
              'VNM_DOCA'  =>  '&nbsp;',
              'VTGL_DOCA' =>  '',
              'VJAM_DOCA' =>  ''
              ));
        $tpl->parseConcatDynamic('row2');
        $tpl->assignDynamic('row3',array(
              'VNM_DOC2A' =>  '&nbsp;',
              'VTGL_DOC2A'  =>  '',
              'VJAM_DOC2A'  =>  ''
              ));
        $tpl->parseConcatDynamic('row3');
        $tpl->assignDynamic('row4',array(
              'VNM_DOC2B' =>  '&nbsp;',
              'VTGL_DOCA2B' =>  '',
              'VJAM_DOCA2B' =>  ''
              ));
        $tpl->parseConcatDynamic('row4');
        break;

      case 'drop_anasthesi' :
        $doctorid = $this->get_var('doctorid');
        $arr_doc='';
        foreach ($_SESSION['anasthesi'] AS $docid)
        {
          if ($doctorid!=$docid)
          {
            if (is_array($arr_doc)) array_push($arr_doc,$docid);
            else 
            {
              $temp[0] = $docid;
              $arr_doc = $temp;
            }
          }
        }
        $_SESSION['anasthesi'] = ''; unset($_SESSION['anasthesi']);
        if ($arr_doc!='') $_SESSION['anasthesi'] = $arr_doc;
        $this->_fill_dokterBdanA($base,$tpl);
        break;

        case 'drop_anasthesi2' :
        $doctorid = $this->get_var('doctorid');
        $arr_doc='';
        foreach ($_SESSION['anasthesi2'] AS $docid)
        {
          if ($doctorid!=$docid)
          {
            if (is_array($arr_doc)) array_push($arr_doc,$docid);
            else 
            {
              $temp[0] = $docid;
              $arr_doc = $temp;
            }
          }
        }
        $_SESSION['anasthesi2'] = ''; unset($_SESSION['anasthesi2']);
        if ($arr_doc!='') $_SESSION['anasthesi2'] = $arr_doc;
        $this->_fill_dokterBdanA($base,$tpl);
        break;

      case 'drop_dokter' :
        $doctorid = $this->get_var('doctorid');
        $arr_doc='';
        foreach ($_SESSION['docterpembantu'] AS $docid)
        {
          if ($doctorid!=$docid)
          {
            if (is_array($arr_doc)) array_push($arr_doc,$docid);
            else 
            {
              $temp[0] = $docid;
              $arr_doc = $temp;
            }
          }
        }
        $_SESSION['docterpembantu'] = ''; unset($_SESSION['docterpembantu']);
        if ($arr_doc!='') $_SESSION['docterpembantu'] = $arr_doc;
        $this->_fill_dokterBdanA($base,$tpl);
        break;

        case 'drop_dokter2' :
        $doctorid = $this->get_var('doctorid');
        $arr_doc='';
        foreach ($_SESSION['docterpembantu2'] AS $docid)
        {
          if ($doctorid!=$docid)
          {
            if (is_array($arr_doc)) array_push($arr_doc,$docid);
            else 
            {
              $temp[0] = $docid;
              $arr_doc = $temp;
            }
          }
        }
        $_SESSION['docterpembantu2'] = ''; unset($_SESSION['docterpembantu2']);
        if ($arr_doc!='') $_SESSION['docterpembantu2'] = $arr_doc;
        $this->_fill_dokterBdanA($base,$tpl);
        break;
      
        
      case 'ganti_tindakan' :
        $this->_fill_dokterBdanA($base,$tpl);
        break;
      case 'ganti_alat' :
        $this->_fill_dokterBdanA($base,$tpl);
        break;
      case 'tambah_alat' :
        $this->_fill_dokterBdanA($base,$tpl);
        $eqid[0]=$this->get_var('eqid');
        $eqid[1]=$this->get_var('etid');
        $eqid[2]=$this->get_var('jml_alat');
        $eqid[3]=$this->get_var('doct');
        if ((!$eqid[0])||(!$eqid[2])) break;
        if($this->get_var('eqid') !='' && $this->get_var('jml_alat') !='')
        {
          if (is_array($_SESSION['pers_alat'])) 
          {
            $tambah=TRUE;
            while ($i = each($_SESSION['pers_alat']))
            { 
              if (($i['value'][0]==$eqid[0])&&($i['value'][1]==$eqid[1])&&($i['value'][3]==$eqid[3]))
              {
                $_SESSION['pers_alat'][$i['key']][2]+=$eqid[2];
                $tambah=FALSE;
              }
            }//end while
            if ($tambah) array_push($_SESSION['pers_alat'],$eqid);
          } else  {
            $alat_arr[0]=$eqid;
            $_SESSION['pers_alat']=$alat_arr;
          }
        }       
        break;

      case 'drop_alat' :
        $idarr = $this->get_var('idarr_alat');
        $arr_alat='';
        $ind = 0;
        foreach ($_SESSION['pers_alat'] AS $v)
        {
          $ind++;
          if ($ind!=$idarr)
          {
            if (is_array($arr_alat)) array_push($arr_alat,$v);
            else 
            {
              $temp[0] = $v;
              $arr_alat = $temp;
            }
          }
        }
        $_SESSION['pers_alat'] = ''; unset($_SESSION['pers_alat']);
        if ($arr_alat!='') $_SESSION['pers_alat'] = $arr_alat;
        $this->_fill_dokterBdanA($base,$tpl);
        break;
    }
    $this->_fill_persalinan_alat($base,$tpl);
    
    $this->tpl = $tpl;
  }/*}}}*/


  function sub_or_order_act__OLD($base)/*{{{*/
  {
    $pid = $this->get_var('pid');
    $regpid = $this->get_var('regpid');
    $d = $this->get_var('d');
    $m = $this->get_var('m');
    $y = $this->get_var('y');
    $mcid = $_SESSION['userdata']->pid;
    $tstamp = mktime(date('G'),0,0,$m,$d,$y);
    $tgl = date('Y-m-d',$tstamp);

    $record = array();
    $record['regpid'] = $this->get_var('regpid');
    $record['doctor_id'] = $this->get_var('doc1');
    $record['tgl_operasi'] = $tgl.' '.$this->get_var('jam');
    $record['log_operasi'] = $this->get_var('cat_or');
    $record['hcid'] = $this->get_var('hcid');
    $record['modify_id'] = $_SESSION['userdata']->pid;    
    $record['orrid'] = $this->get_var('orrid');
    $record['orkid'] = $this->get_var('orkid');
    $record['orjid'] = $this->get_var('orjid');
    $record['otdkid'] = $this->get_var('otdkid');
    
    if ($this->get_var('aksi')=='addnew')
    {
          //die('stop addnew');
          $record['create_id'] = $_SESSION['userdata']->pid;
          //sql insert or_order
          $sql = "SELECT * FROM or_order WHERE ooid= -1";
          $rs = $base->dbquery($sql);
          $sql = $base->db->getInsertSQL($rs,$record);

          $base->kcfg['soft_error'] = true;
          //gunakan transaction...
          $base->db->beginTrans();
          $ok = $base->dbquery($sql);
           
          if ($ok)
          {
            //last insert id ...
            //$ooid = $base->dbGetOne("SELECT max(ooid) FROM or_order");
            $ooid = $base->dbGetOne("SELECT currval('or_order_ooid_seq')");
            
            //insert docter bedah
            if (is_array($_SESSION['docterpembantu']))
            {
              foreach ($_SESSION['docterpembantu'] AS $docid)
              {
                if (!$ok) break;
                $sql = "INSERT INTO or_order_dokter(doctor_id,ooid,is_asisten,modify_id,create_id) VALUES($docid,$ooid,'f',$mcid,$mcid)";
                $ok = $base->dbquery($sql);
              }
              $_SESSION['docterpembantu']='';
              unset($_SESSION['docterpembantu']);
            } 
            else
            {
              //error ,.... harus ada operator kepala !!!
              $ok = false;
              $base->kcfg['soft_error'] = false;
              $this->page_msg = "error: Operasi Harus ada Dokter Operator Kepala.";
              $base->db->rollbackTrans();
              $_SESSION['docterpembantu'] = null;
              $_SESSION['docterpembantu2'] = null;
              $_SESSION['anasthesi'] = null;
              $_SESSION['anasthesi2'] = null;
              $_SESSION['pers_alat'] = null;
              if ($this->get_var('aksi') == 'addnew')
              {
                $this->Q['aksi'] = 'add';
              }
              die("error: Operasi Harus ada Dokter Operator Kepala.<br>
                  <input type=button value='Kembali' onClick=\"history.go(-1);\" class=buttons>
                  ");
              //return $this->sub_aksi_or($base);
            }
            //insert pembantu docter bedah
            if (is_array($_SESSION['docterpembantu2']))
            {
              foreach ($_SESSION['docterpembantu2'] AS $docid)
              {
                if (!$ok) break;
                $sql = "INSERT INTO or_order_dokter(doctor_id,ooid,is_asisten,modify_id,create_id) VALUES($docid,$ooid,'t',$mcid,$mcid)";
                $ok = $base->dbquery($sql);
              }
              $_SESSION['docterpembantu2']='';
              unset($_SESSION['docterpembantu2']);
            }   
            //insert docter anasthesi
            if (is_array($_SESSION['anasthesi']))
            {
              foreach ($_SESSION['anasthesi'] AS $docid)
              {
                if (!$ok) break;
                $sql = "INSERT INTO or_order_dokter(doctor_id,ooid,is_anastesi,is_asisten,modify_id,create_id) VALUES($docid,$ooid,'t','f',$mcid,$mcid)";
                $ok = $base->dbquery($sql);
              }
              $_SESSION['anasthesi']='';
              unset($_SESSION['anasthesi']);
            }
            //insert pembantu docter anasthesi
            if (is_array($_SESSION['anasthesi2']))
            {
              foreach ($_SESSION['anasthesi2'] AS $docid)
              {
                if (!$ok) break;
                $sql = "INSERT INTO or_order_dokter(doctor_id,ooid,is_anastesi,is_asisten,modify_id,create_id) VALUES($docid,$ooid,'t','t',$mcid,$mcid)";
                $ok = $base->dbquery($sql);
              }
              $_SESSION['anasthesi2']='';
              unset($_SESSION['anasthesi2']);
            }
            //insert pemakaian alat
            if (is_array($_SESSION['pers_alat']))
            {
              foreach ($_SESSION['pers_alat'] AS $v)
              {
                if (!$ok) break;
                $record_alat = '';
                $record_alat['ooid'] = $ooid;
                $record_alat['regpid'] = $regpid;
                $record_alat['tgl_pakai'] = $tgl;
                $record_alat['modify_id'] = $_SESSION['userdata']->pid;
                $record_alat['create_id'] = $_SESSION['userdata']->pid;
                $record_alat['eqid'] = $v[0];
                if ($v[1] != '')  $record_alat['etid']=$v[1];
                $record_alat['numcount'] = $v[2];
                if (($v[3]!=0)&&($v[3]!='')) $record_alat['doctor_id']=$v[3];
                $sql ="select * from or_order_alat where ooaid =-1";
                $rs = $base->dbquery($sql);
                $sql = $base->db->getInsertSQL($rs,$record_alat);
                $ok  = $base->dbquery($sql);
              }
              $_SESSION['pers_alat']='';
              unset($_SESSION['pers_alat']);
            }
      
            if ($ok)
            {
              $base->kcfg['soft_error'] = false;
              $base->db->commitTrans();
            }
          }
      

    } 
    elseif ($this->get_var('aksi')=='update') 
    { 
          $record['create_id'] = $_SESSION['userdata']->pid;
    
          $ooid = $this->get_var('ooid',-1);
          $ootid = $this->get_var('ootid',-1);
          if ($ooid == '-1' || $ootid == '-1')
          {
            htmldie($base->getLang('No Data.').'<br><input type=button value="Kembali" onCLick="history.go(-1);" class="textbox">');
          }
/*

          //die($sql_edit.'');
          $base->kcfg['soft_error'] = true;
          //gunakan transaction...
          $base->db->beginTrans();
          $oki = $base->dbquery($sql_edit);
*/
          //gunakan transaction...
          $base->db->beginTrans();
          $oki = true;
          $sql = "select * from or_order where ooid='$ooid' and regpid='$regpid' ";
          $rs_edit  = $base->dbquery($sql);
          $sql_edit = $base->db->getUpdateSql($rs_edit,$record);
          if ($oki)
          {
            //update dokter
            $sql = "DELETE FROM or_order_dokter WHERE ooid=$ooid AND is_anastesi='f' and is_asisten='f'";
            $ok = $base->dbquery($sql);
            //insert docter bedah
            if (is_array($_SESSION['docterpembantu']))
            {
              foreach ($_SESSION['docterpembantu'] AS $docid)
              {
                if (!$ok) break;
                $sql = "INSERT INTO or_order_dokter(doctor_id,ooid,is_anastesi,is_asisten,modify_id,create_id) VALUES($docid,$ooid,'f','f',$mcid,$mcid)";
                $ok = $base->dbquery($sql);
              }
              $_SESSION['docterpembantu']='';
              unset($_SESSION['docterpembantu']);
            }
            if($ok) // update pembantu dokter
            {
              $sql = "DELETE FROM or_order_dokter WHERE ooid=$ooid AND is_anastesi='f' and is_asisten='t'";
              $ok = $base->dbquery($sql);
              //insert pembantu docter 
              if (is_array($_SESSION['docterpembantu2']))
              {
                foreach ($_SESSION['docterpembantu2'] AS $docid)
                {
                  if (!$ok) break;
                  $sql = "INSERT INTO or_order_dokter(doctor_id,ooid,is_anastesi,is_asisten,modify_id,create_id) VALUES($docid,$ooid,'f','t',$mcid,$mcid)";
                  $ok = $base->dbquery($sql);
                }
                $_SESSION['docterpembantu2']='';
                unset($_SESSION['docterpembantu2']);
              }
            }
            if($ok)// update dokter anastesi
            {
              $sql = "DELETE FROM or_order_dokter WHERE ooid=$ooid AND is_anastesi='t' and is_asisten='f'";
              if ($ok) $ok=$base->dbquery($sql);
              //insert docter anasthesi
              if (is_array($_SESSION['anasthesi']))
              {
                foreach ($_SESSION['anasthesi'] AS $docid)
                {
                  if (!$ok) break;
                  $sql = "INSERT INTO or_order_dokter(doctor_id,ooid,is_anastesi,is_asisten,modify_id,create_id) VALUES($docid,$ooid,'t','f',$mcid,$mcid)";
                  $ok = $base->dbquery($sql);
                }
                $_SESSION['anasthesi']='';
                unset($_SESSION['anasthesi']);
              }
            }
            if($ok) //update pembantu dokter anastesi
            {
              $sql = "DELETE FROM or_order_dokter WHERE ooid=$ooid AND is_anastesi='t' and is_asisten='t'";
              if ($ok) $ok=$base->dbquery($sql);
              //insert docter anasthesi
              if (is_array($_SESSION['anasthesi2']))
              {
                foreach ($_SESSION['anasthesi2'] AS $docid)
                {
                  if (!$ok) break;
                  $sql = "INSERT INTO or_order_dokter(doctor_id,ooid,is_anastesi,is_asisten,modify_id,create_id) VALUES($docid,$ooid,'t','t',$mcid,$mcid)";
                  $ok = $base->dbquery($sql);
                }
                $_SESSION['anasthesi2']='';
                unset($_SESSION['anasthesi2']);
              }
            }
            //update pemakaian alat
            $sql = "DELETE FROM or_order_alat WHERE ooid=$ooid";
            if ($ok) $ok=$base->dbquery($sql);
            if (is_array($_SESSION['pers_alat']))
            {
              foreach ($_SESSION['pers_alat'] AS $v)
              {
                if (!$ok) break;
                $record_alat = '';
                $record_alat['ooid'] = $ooid;
                $record_alat['regpid'] = $regpid;
                $record_alat['tgl_pakai'] = $tgl;
                $record_alat['modify_id'] = $_SESSION['userdata']->pid;
                $record_alat['create_id'] = $_SESSION['userdata']->pid;
                $record_alat['eqid'] = $v[0];
                if ($v[1] != '')  $record_alat['etid']=$v[1];
                $record_alat['numcount'] = $v[2];
                if (($v[3]!=0)&&($v[3]!='')) $record_alat['doctor_id']=$v[3];
                $sql ="select * from or_order_alat where ooaid =-1";
                $rs = $base->dbquery($sql);
                $sql = $base->db->getInsertSQL($rs,$record_alat);
                $ok  = $base->dbquery($sql);
              }
              $_SESSION['pers_alat']='';
              unset($_SESSION['pers_alat']);
            }
            if ($ok)
            {
              $base->kcfg['soft_error'] = false;
              $base->db->commitTrans();
            }
      }

    }
      if (!$ok)
      {
        $base->kcfg['soft_error'] = false;
        $this->page_msg = "sql: $sql ". $base->db->errormsg();
        $base->db->rollbackTrans();
        $_SESSION['docterpembantu'] = null;
        $_SESSION['docterpembantu2'] = null;
        $_SESSION['anasthesi'] = null;
        $_SESSION['anasthesi2'] = null;
        $_SESSION['pers_alat'] = null;
        if ($this->get_var('aksi') == 'addnew')
        {
          $this->Q['aksi'] = 'add';
        }
        return $this->sub_aksi_or($base);
      }

      die("<script language='javascript'>window.location.replace('?mod=ruang_operasi&regpid=".$regpid."&pid=".$pid."&".MYSID."');</script>");
    //$this->sub_order_or($base);
  }/*}}}*/


  //act dari ruang_oredit
  function sub_real_or_order_act($base)/*{{{*/
  { 
    #if ($_SESSION['userdata']->pid == 1) $base->db->debug = true; # DEBUG

    $pid    = $this->get_var('pid');
    $regpid = $this->get_var('regpid');
    $d      = $this->get_var('d');
    $m      = $this->get_var('m');
    $y      = $this->get_var('y');
    $mcid   = $_SESSION['userdata']->pid;
    $tstamp = mktime(date('G'),0,0,$m,$d,$y);
    $tgl    = date('Y-m-d',$tstamp);
    $mode   = $this->get_var('mode');
    $otdkid = $this->get_var('otdkid');
  $jam_mo = $this->get_var('jam_mo');
  $jam_so = $this->get_var('jam_so');
  $jam_rr = $this->get_var('jam_rr');
  $roomrr = $this->get_var('roomrr');
  //echo $jam_rr.",yahya".$roomrr;
    if(!$otdkid){
        die('<script language="javascript">alert("Tindakan belum dipilih");history.go(-1);</script>');
    }
    $record = array();    
    //get mode
  $arr_mode  = array(0=>"normal",1=>"timsama",2=>"timbeda",3=>"konsul",4=>"konsultdk",5=>"nontim");
  $ooid      = $this->get_var('ooid');
  $ootid     = $this->get_var('ootid');
  $old_ootid = $ootid;

  //untuk odc
  $sql = "SELECT dept_code FROM department,regpatient WHERE did=current_dept_nr AND regpid=$regpid";
  $dept_name = $base->dbGetOne($sql);
  if ($dept_name == 'odc'){
    ///$record['biaya_odc_dokter'] = $this->get_var('tarif_dokter');
    ///$record['biaya_odc_alkes']  = $this->get_var('biaya_alkes');
  }

  $aksi = $this->get_var('aksi');
  $old_aksi = $this->get_var('old_aksi');           
  //start: cek kalo udah bayar, maka ga boleh di edit !!!!
  if ($aksi == 'update' && $ootid != '') {
    //cari dari dokter aje
    $sql1 = "SELECT * FROM or_order_dokter WHERE ootid=$ootid";
    $rs1  = $base->dbquery($sql1);      
    if (!$rs1->EOF){
      $sql1 = "SELECT bpid FROM bill_patient_row WHERE (bphid=10 OR bphid=11) AND regpid=$regpid AND bill_id={$rs1->fields['oodid']}";        
      $cek_bpid = $base->dbgetOne($sql1);
      if ($cek_bpid != '') { //sudah di closed bill nya ...
        $this->tpl = $base->getMessagePage('<b><font face=\"verdana\" color="red">ERROR<br> Edit tidak bisa dilakukan<br>Bila nomor tagihan pasien sudah di buat oleh kasir<br>atau pasien sudah melakukan pembayaran</font></b><br><input type="button" class="buttons" value="Kembali" onClick="history.go(-1);">');
        return;
      }
    }
  }
  //end: cek kalo udah bayar, maka ga boleh di edit !!!!
  //gunakan transaction...
  $ok = true;
  //$base->kcfg['soft_error'] = true;
  $base->db->beginTrans();    
  if ($aksi == 'update') {
    $sql = "delete from or_order_tdk WHERE ootid=$ootid";           
    if($ok) $ok = $base->dbquery($sql);
  } 
  $record['mode']         = $arr_mode[$this->get_var('mode')];    
  $record['regpid']       = $this->get_var('regpid');
  $record['doctor_id']    = $this->get_var('doc1');
  $record['tgl_operasi']  = $tgl.' '.$this->get_var('jam2');
  $record['tgl_tindakan'] = $tgl.' '.$this->get_var('jam2');
  $record['log_operasi']  = $this->get_var('cat_or');
  $record['hcid']         = $this->get_var('hcid');
  $record['jam_masuk_kamar_ok'] = $jam_mo;
  $record['jam_selesai_operasi'] = $jam_so;
  $record['modify_id']    = $_SESSION['userdata']->pid;   
  $record['orrid']        = $this->get_var('orrid');
  $record['orkid']        = $this->get_var('orkid');
  $record['orjid']        = $this->get_var('orjid');
  $record['ooid']         = $this->get_var('ooid');   
  $record['create_id']    = $_SESSION['userdata']->pid;   
  $record['use_type']   = $this->get_var('use_type');   
  if($ok) {           
        //sql insert or_order_tdk
    $record['oaid'] = $this->get_var('oaid');
    $record['oasaid'] = $this->get_var('oasaid');
    $record['detail_tindakan'] = $this->get_var('det_tdk');
        $v = $this->P['otdkid']; //erik
        $record['otdkid'] = $v;       
        $record['discount'] = $this->P['discount'][$this->P['temp_otdkid'][$this->P['otdkid']]]; 
        $sql = "SELECT * FROM or_order_tdk WHERE ootid= -1";
        $rs  = $base->dbquery($sql);
        $sql = $base->db->getInsertSQL($rs,$record);          
        $ok  = $base->dbquery($sql);           
        
    if ($ok) {
      //last insert id ...
      //$ooid = $base->dbGetOne("SELECT max(ooid) FROM or_order");
      $ootid = $base->dbGetOne("SELECT currval('or_order_tdk_ootid_seq')");
      //insert docter bedah
      if (is_array($_SESSION['docterpembantu'])) {          
        $hasfirst = 0;
        $n = count($_SESSION['docterpembantu']);
        foreach ($_SESSION['docterpembantu'] AS $docid){              
            if($n<=1) {
              $pers = 100;
            } else {
            //persennya diganti jd dari inputan text--> db_op[pid doktor]
            /*if ($hasfirst == 0) {
              $pers = $base->dbGetOne("SELECT share_dok FROM or_dokter_configs WHERE odcid=1");
              $pers = @floatval($pers);
            } elseif ($hasfirst > 0) {
              $pers = $base->dbGetOne("SELECT share_dok FROM or_dokter_configs WHERE odcid=1");
              $pers = @floatval($pers);
              $pers = (100 - $pers) / ($n - 1);
            } else {
              $pers = 0;
            }*/
            $pers = $this->P['db_op'][$docid];
          }
              
          if (!$ok) break;        
          $doc_ref = $this->get_var('doc_ref', $docid);
          $sql = "INSERT INTO or_order_dokter(doctor_id,ooid,is_asisten,modify_id,create_id,ootid,prosentase,docref_id,status_dokter) VALUES($docid,$ooid,'f',$mcid,$mcid,$ootid,$pers,$doc_ref,1)";
          $ok = $base->dbquery($sql);       
          $hasfirst++;
        }         
        #$_SESSION['docterpembantu']='';
        #unset($_SESSION['docterpembantu']);
      } else {        
        //error ,.... harus ada operator kepala !!!
        $ok = false;
        $base->kcfg['soft_error'] = false;
        //$this->page_msg = "error: ".$base->getLang('Operasi Harus ada Dokter Operator Kepala').".";
        $base->db->rollbackTrans();
        $_SESSION['docterpembantu'] = null;
        $_SESSION['docterpembantu2'] = null;
        $_SESSION['anasthesi'] = null;
        $_SESSION['anasthesi2'] = null;
        $_SESSION['resusitator'] = null;
        $_SESSION['doctor6'] = null;
        $_SESSION['doctor7'] = null;
        $_SESSION['doctor8'] = null;
        $_SESSION['doctor9'] = null;
        $_SESSION['doctor10'] = null;
        $_SESSION['doctor11'] = null;
        $_SESSION['doctor12'] = null;
        $_SESSION['pers_alat'] = null;
        if ($this->get_var('aksi') == 'addnew'){
          $this->Q['aksi'] = 'add';
        } else {
          $this->Q['aksi'] = 'edit';
        }
        die('<script language="javascript">alert("Operasi Harus ada Dokter Operator Kepala");history.go(-1);</script>');
        /*die("error: ".$base->getLang('Operasi Harus ada Dokter Operator Kepala').".<br>
        <input type=button value='".$base->getLang('Kembali')."' onClick=\"history.go(-1);\" class=buttons>
        ");*/
            //return $this->sub_aksi_or($base);
            ///return $this->sub_ruang_oredit($base);
      }
      
      //insert pembantu docter bedah
      if (is_array($_SESSION['docterpembantu2'])){
        $hasfirst = 0;
        $n = count($_SESSION['docterpembantu2']);
        foreach ($_SESSION['docterpembantu2'] AS $docid){
          if (!$ok) break;
            /*if($mode == 1){
              $sql = "INSERT INTO or_order_dokter(doctor_id,ooid,is_asisten,modify_id,create_id,ootid,prosentase) VALUES($docid,$ooid,'t',$mcid,$mcid,$ootid,$pers)";
            }
            else{
              $sql = "INSERT INTO or_order_dokter(doctor_id,ooid,is_asisten,modify_id,create_id,ootid) VALUES($docid,$ooid,'t',$mcid,$mcid,$ootid)";
            }*/
            if($n<=1) {
              $pers = 100;
            } else {
              if ($hasfirst <= 1) {
                $pers = $base->dbGetOne("SELECT share_dok FROM or_dokter_configs WHERE odcid=3");
                $pers = @floatval($pers);
              } elseif ($hasfirst == 2) {
                $pers = $base->dbGetOne("SELECT share_dok FROM or_dokter_configs WHERE odcid=3");
                $pers = @floatval($pers);
                $pers = 100 - $pers;
              } else {
                $pers = 0;
              }
            }
          
            $sql = "INSERT INTO or_order_dokter(doctor_id,ooid,is_asisten,modify_id,create_id,ootid,prosentase,status_dokter) VALUES($docid,$ooid,'t',$mcid,$mcid,$ootid,$pers,3)";
            $ok = $base->dbquery($sql);
            $hasfirst++;
          }
          $_SESSION['docterpembantu2']='';
          unset($_SESSION['docterpembantu2']);
        }
            
        //insert docter anasthesi
        $asa = $this->get_var('asa', 1);
        if (is_array($_SESSION['anasthesi'])){
          $hasfirst = 0;
          $n = count($_SESSION['anasthesi']);
        
          foreach ($_SESSION['anasthesi'] AS $docid){
            if (!$ok) break;
            /*if($mode == 1){
              $sql = "INSERT INTO or_order_dokter(doctor_id,ooid,is_anastesi,is_asisten,modify_id,create_id,ootid,prosentase,asa) VALUES($docid,$ooid,'t','f',$mcid,$mcid,$ootid,$pers,$asa)";
            }else{                
              $sql = "INSERT INTO or_order_dokter(doctor_id,ooid,is_anastesi,is_asisten,modify_id,create_id,ootid) VALUES($docid,$ooid,'t','f',$mcid,$mcid,$ootid)";
            }*/
            if($n<=1) {
              $pers = 100;
            } else {
              //persennya diganti jd dari inputan text--> db_anas[pid doktor]
              /*if ($hasfirst <= 1) {
                $pers = $base->dbGetOne("SELECT share_dok FROM or_dokter_configs WHERE odcid=2");
                $pers = @floatval($pers);
              } elseif ($hasfirst == 2) {
                $pers = $base->dbGetOne("SELECT share_dok FROM or_dokter_configs WHERE odcid=2");
                $pers = @floatval($pers);
                $pers = 100 - $pers;
              } else {
                $pers = 0;
              }*/
              $pers = $this->P['db_anas'][$docid];
            }
          
            $sql = "INSERT INTO or_order_dokter(doctor_id,ooid,is_anastesi,is_asisten,modify_id,create_id,ootid,prosentase,asa,status_dokter) VALUES($docid,$ooid,'t','f',$mcid,$mcid,$ootid,$pers,$asa,2)";
            $ok = $base->dbquery($sql);
            $hasfirst++;
          }
          $_SESSION['anasthesi']='';
          unset($_SESSION['anasthesi']);
        }
            
        //insert pembantu docter anasthesi
        if (is_array($_SESSION['anasthesi2'])){
          $hasfirst = 0;
          $n = count($_SESSION['anasthesi2']);
          foreach ($_SESSION['anasthesi2'] AS $docid){
            if (!$ok) break;
            if($n<=1) {
              $pers = 100;
            } else {
              if ($hasfirst <= 1) {
                $pers = $base->dbGetOne("SELECT share_dok FROM or_dokter_configs WHERE odcid=4");
                $pers = @floatval($pers);
              } elseif ($hasfirst == 2) {
                $pers = $base->dbGetOne("SELECT share_dok FROM or_dokter_configs WHERE odcid=4");
                $pers = @floatval($pers);
                $pers = 100 - $pers;
              } else {
                $pers = 0;
              }
            }
            $sql = "INSERT INTO or_order_dokter(doctor_id,ooid,is_anastesi,is_asisten,modify_id,create_id,ootid,prosentase,status_dokter) VALUES($docid,$ooid,'t','t',$mcid,$mcid,$ootid,$pers,4)";
            $ok = $base->dbquery($sql);
            $hasfirst++;
          }
          $_SESSION['anasthesi2']='';
          unset($_SESSION['anasthesi2']);
        }
            
        //insert dokter resusitasi
        if (is_array($_SESSION['resusitator'])){
          $hasfirst = 0;
          $n = count($_SESSION['resusitator']);
          foreach ($_SESSION['resusitator'] AS $docid){
            if (!$ok) break;
            if($n<=1) {
              $pers = 100;
            } else {
              if ($hasfirst <= 1) {
                $pers = $base->dbGetOne("SELECT share_dok FROM or_dokter_configs WHERE odcid=5");
                $pers = @floatval($pers);
              } elseif ($hasfirst == 2) {
                $pers = $base->dbGetOne("SELECT share_dok FROM or_dokter_configs WHERE odcid=5");
                $pers = @floatval($pers);
                $pers = 100 - $pers;
              } else {
                $pers = 0;
              }
            }
            
            $sql = "INSERT INTO or_order_dokter(doctor_id,ooid,modify_id,create_id,ootid,prosentase,status_dokter) VALUES($docid,$ooid,$mcid,$mcid,$ootid,$pers,5)";
            $ok = $base->dbquery($sql);
            $hasfirst++;
          }
          $_SESSION['resusitator']='';
          unset($_SESSION['resusitator']);
        }
        
        for($x=6;$x<=12;$x++) {
          //insert dokter $i
          if (is_array($_SESSION['doctor'.$x])){
            $hasfirst = 0;
            $n = count($_SESSION['doctor'.$x]);
            foreach ($_SESSION['doctor'.$x] AS $docid){
              if (!$ok) break;
              if($n<=1) {
                $pers = 100;
              } else {
                if ($hasfirst <= 1) {
                  $pers = $base->dbGetOne("SELECT share_dok FROM or_dokter_configs WHERE odcid=$x");
                  $pers = @floatval($pers);
                } elseif ($hasfirst == 2) {
                  $pers = $base->dbGetOne("SELECT share_dok FROM or_dokter_configs WHERE odcid=$x");
                  $pers = @floatval($pers);
                  $pers = 100 - $pers;
                } else {
                  $pers = 0;
                }
              }
              
              $sql = "INSERT INTO or_order_dokter(doctor_id,ooid,modify_id,create_id,ootid,prosentase,status_dokter) VALUES ($docid,$ooid,$mcid,$mcid,$ootid,$pers,$x)";
              $ok = $base->dbquery($sql);
              $hasfirst++;
            }
            $_SESSION['doctor'.$x]='';
            unset($_SESSION['doctor'.$x]);
          }
        }
        
        # cek tarif alat
        #$sqc = "SELECT or_tarif_standard ";
        
        //insert pemakaian alat           
        #if (is_array($_SESSION['pers_alat'])){
          #foreach ($_SESSION['pers_alat'] AS $v){
            #if (!$ok) break;
            
            //cek ke konfigurasi apakah pemakaian alat di charge ke pasien
            $cekalatok = $base->dbgetone("SELECT data FROM configs_rs WHERE confname = 'or_use_equipment_charge'");
            
            if($cekalatok=='t')
            {
              $record_alat = '';
              $record_alat['ooid'] = $ooid;
              $record_alat['regpid'] = $regpid;
              $record_alat['tgl_pakai'] = $tgl;
              $record_alat['modify_id'] = $_SESSION['userdata']->pid;
              $record_alat['create_id'] = $_SESSION['userdata']->pid;
              #$record_alat['eqid'] = $v[0];
              #if ($v[1] != '')   $record_alat['etid']=$v[1];
              $record_alat['numcount'] = 1;
              $record_alat['doctor_id']=$_SESSION['docterpembantu'][0];
              $record_alat['otdkid'] = $record['otdkid'];
              $record_alat['ootid'] = $ootid;
              $record_alat['use_type'] = $this->get_var('use_type');                  
              
              $sql ="select * from or_order_alat where ooaid =-1";
              $rs = $base->dbquery($sql);
              $sql = $base->db->getInsertSQL($rs,$record_alat);
              if($ok) $ok  = $base->dbquery($sql);
            }
          #}
          #$_SESSION['pers_alat']='';
          #unset($_SESSION['pers_alat']);
        #}
        
        # LANGSUNG MASUK KE TAGIHAN
        //check tarif / fgid
        if ($this->get_var('ooid')!=''){
          $fgid = $base->dbgetone("SELECT b.fgid
              FROM or_order a, regpatient b 
              WHERE a.regpid=b.regpid 
              AND a.regpid=$regpid AND ooid=".$this->get_var('ooid'));  
        }else {
          $fgid = 1;  
        }
        //edit by yahya khusus family
        //if ($this->get_var('jam_rr')!='' && $this->get_var('jam_rr')!=0){
        if ($this->get_var('roomrr')){
          $sql_tarif =$base->dbgetone("SELECT b.tarif 
                FROM hotel_class a JOIN ob_room_tarif b ON a.hcid = b.hcid 
                   and b.obrid = ".$this->get_var('roomrr')." AND b.fgid=".$fgid." and a.hcid = ".$this->get_var('hcid')."
                order by a.urutan");
        //$rs_tarif = $base->dbquery($sql_tarif);
        //$hitung_tarif_rr = $this->get_var('jam_rr') * $sql_tarif;
        //edited by yahya. khusus untuk family
        $hitung_tarif_rr = $sql_tarif;
        }else {
          $hitung_tarif_rr = 0;
        }
        
        $rec = array();   
        $rec['or_type'] = $base->dbgetone("SELECT otid FROM or_tindakan WHERE otdkid = '".$this->P['otdkid']."'");//$this->get_var('or_type');
        //$rec['use_type'] = $this->get_var('use_type');
        $rec['is_valid'] = 't';
      
        if($this->get_var('rp_lebih')!='')  //biar ngga ketimpa saat masukin tdk yang ke 2
        {
          $rec['jam_lebih'] = $this->get_var('jam_lebih');
          $rec['rp_lebih'] = $this->get_var('rp_lebih');
        }
        
        if($this->get_var('roomrr')!='')  //biar ngga ketimpa saat masukin tdk yang ke 2
        {
          $rec['jam_rr'] = $this->get_var('jam_rr');
          $rec['roomrr'] = $this->get_var('roomrr');
          $rec['rp_lebih_rr'] = @floatval($hitung_tarif_rr);
        }

        //cv 16-03-15, cek dulu di orderan tsb udah ada tindakan apa blom
                $cek_or_tdk = $base->dbgetone("SELECT COUNT(a.ootid) FROM or_order_tdk a,or_order b  WHERE a.ooid=b.ooid AND b.ooid=".$ooid);
                if($cek_or_tdk <= 1 && $this->get_var('roomrr')==''){// proses input ke or_order_tdk di atas, jadi ngeceknya <= 1
                    $rec['jam_rr'] = 'null';
          $rec['roomrr'] = 'null';
          $rec['rp_lebih_rr'] = 'null';
                }
  
        $rec['modify_id'] = $_SESSION['userdata']->pid;
        $rec['modify_time'] = date('Y-m-d H:i:s');
        $rec['tgl_operasi'] = $record['tgl_operasi'];
        
        $sql = "SELECT * FROM or_order WHERE ooid='$ooid'";   
        $rs = $base->dbquery($sql);
        $sql = $base->db->getUpdateSQL($rs,$rec);//die($sql);
        $ok = $base->dbquery($sql);
        
        if($base->db->debug)
        {
          $base->db->rollbackTrans();
          die('Error.');
        }
        if ($ok){
          $base->kcfg['soft_error'] = false;
          $base->db->commitTrans();
          $_SESSION['docterpembantu']='';
          unset($_SESSION['docterpembantu']);
        }
      }
    //} otdkid erik
    }

    //B: buat_mobile_jkn
    //Pengecekan perjanjian operasi untuk di kirim ke JKN
    if($ok){
            LoadClass('modules.webservice');
      $tpr            = new webservice($base);
      $ok     = $tpr->sub_send_jkn_ok($base,'tambah_tindakan','',$regpid);
    }
    //B: buat_mobile_jkn

  if (!$ok){
        $base->kcfg['soft_error'] = false;          
          $this->page_msg = "sql: $sql ". $base->db->errormsg();
          $base->db->rollbackTrans();
          $_SESSION['docterpembantu'] = null;
          $_SESSION['docterpembantu2'] = null;
          $_SESSION['anasthesi'] = null;
          $_SESSION['anasthesi2'] = null;
          $_SESSION['resusitator'] = null;
          $_SESSION['doctor6'] = null;
          $_SESSION['doctor7'] = null;
          $_SESSION['doctor8'] = null;
          $_SESSION['doctor9'] = null;
          $_SESSION['doctor10'] = null;
          $_SESSION['doctor11'] = null;
          $_SESSION['doctor12'] = null;
          $_SESSION['pers_alat'] = null;
          if ($this->get_var('aksi') == 'addnew'){
              $this->Q['aksi'] = 'add';
          }
          htmldie("ERROR: ". $this->page_msg . "<br><input type=\"button\" value=\"".$base->getLang('Tutup')."\" onClick=\"window.close();\">");
          return $this->sub_ruang_oredit($base);
  }
  die("<script language='javascript'>window.opener.location.reload();window.close();</script>");

  }/*}}}*/

  //--------order ruang operasi add
  function sub_ruang_oredit($base)/*{{{*/
  {
    //$base->db->debug = true;
    $ootid = @intval($this->get_var('ootid',-1));
        
        if ($ootid > 0){
            return $this->sub_ruang_oredit_edit($base);
        }
    if($this->get_var('aksi') == 'addnew')
    {
      unset($_SESSION['docterpembantu']);
      unset($_SESSION['docterpembantu2']);
      unset($_SESSION['anasthesi']);
      unset($_SESSION['anasthesi2']);
      unset($_SESSION['resusitator']);
      unset($_SESSION['doctor6']);
      unset($_SESSION['doctor7']);
      unset($_SESSION['doctor8']);
      unset($_SESSION['doctor9']);
      unset($_SESSION['doctor10']);     
      unset($_SESSION['doctor11']);
      unset($_SESSION['doctor12']);
    }
    $tpl = $base->_get_tpl('order_oredit.html');
        
    $ooid = $this->get_var('ooid');
    $pid = $this->get_var('pid');
    $tarif_dokter = $this->get_var('tarif_dokter',0);
    $biaya_alkes = $this->get_var('biaya_alkes',0);
    $pid = $this->get_var('pid');
    $regpid = $this->get_var('regpid');
    $odcid = $this->get_var('odcid');
    $oaid= $this->get_var('oaid',$base->dbGetone("SELECT COALESCE(jenis_anestesi,'') FROM or_order WHERE ooid=".$ooid));
    $oasaid= $this->get_var('oasaid');
    $det_tdk= $this->get_var('det_tdk');
    $jam_mo = $this->get_var('jam_mo');
    $jam_ko = $this->get_var('jam_ko');
    $jam_so = $this->get_var('jam_so');
    /*$p__ana = $base->dbGetOne("SELECT persentase_dokter FROM share_dokter WHERE kode='or_anastesi'");
    $pb_ana = $base->dbGetOne("SELECT persentase_dokter FROM share_dokter WHERE kode='or_anastesi_pembantu'");
    $pb_ops = $base->dbGetOne("SELECT persentase_dokter FROM share_dokter WHERE kode='or_pembantu'");
    */
    $rs_tipean  = $base->dbquery("SELECT oa_name, oaid FROM or_anastesi WHERE is_aktif = 't' ORDER BY oa_name");
    $CBTIPE_ANAS  = $rs_tipean->getMenu2('oaid',$oaid,true,false,0," id='oaid' class='textbox' ");
    
    $rs_tipeasa   = $base->dbquery("SELECT asa_name, oasaid FROM or_asa ORDER BY asa_name");
    $CBTIPE_ASA = $rs_tipeasa->getMenu2('oasaid',$oasaid,true,false,0," id='oasaid' class='textbox' ");
    
    $msgbox = array();
    $msgbox[0]  = "Operasi normal";
    $msgbox[1]  = "Operasi bersama(TIM) pada daerah yang sama, dua diagnosa penyakit yang diketahui pada saat Pre Operasi ataupun Durante Operasi";
    
    //mode
    $mode = $this->get_var('mode',0);
    $check_mode_0 = ($mode == 0) ?"checked":"";
    $check_mode_1 = ($mode == 1) ?"checked":"";   
      
        $tpl->Assign(array(
      'MODE'      => $base->getLang('Jenis Kegiatan'),
      'MSGBOX'    => $msgbox[$mode],
      'VJAM_MO' => $jam_mo,
      'VJAM_KO' => $jam_ko,
      'VJAM_SO' => $jam_so,
      'CHECK_MODE_0'  => $check_mode_0,
      'CHECK_MODE_1'  => $check_mode_1,
      'CHECK_MODE_2'  => $check_mode_2,
      'CHECK_MODE_3'  => $check_mode_3,
      'CHECK_MODE_4'  => $check_mode_4,
      'CHECK_MODE_5'  => $check_mode_5,
      'DIS_TITLE_2' => $dis_title_2,
      'DIS_TITLE_1A'  => $dis_title_1a,
      'DIS_TITLE_2B'  => $dis_title_2b,
      'MSG'   => $this->page_msg,
      'OOID'  => $ooid,
      'OOTID' => $ootid,
      'VTARIF_DOKTER' => $tarif_dokter,
      'VBIAYA_ALKES' => $biaya_alkes,
      'VBIAYA_KAMAR' => 0,
      'BIAYA_ODC' => 0,
      'VTIPE_ODC' => -1,
            'P__ANA'=> floatval($p__ana)/100,
            'PB_ANA'=> floatval($pb_ana)/100,
            'PB_OPS'=> floatval($pb_ops)/100,
        'CMBTPANS' =>$CBTIPE_ANAS,
        'CMBTPASA' =>$CBTIPE_ASA,
    ));
    $tpl->defineDynamicBlock(array('row1','row2','row','row3','row4','row5','row6','row7','row8','row9','row10','row11','row12'));
    
    if ($this->get_var('aksi')=='addnew'){
      $_SESSION['old_aksi'] = 'addnew';
    }
    elseif ($this->get_var('aksi')=='edit'){
      $_SESSION['old_aksi'] = '';
    }
    
    /*echo '<pre>';
    print_r($this->P);
    echo '</pre><hr>';
    echo '<pre>';
    print_r($this->Q);
    echo '</pre><hr>';
    echo '<pre>';
    print_r($this->S);
    echo '</pre><hr>';*/

        $doc_arr = array();   
    switch ($this->get_var('aksi'))
    {
      case 'tambah_dokter' :
              $this->_oredit_tambah_dokter($base,$doc_arr,$tpl);
        break;
      case 'tambah_dokter_ref' :
              $this->_oredit_tambah_dokter_ref($base,$doc_arr,$tpl);
        break;
      case 'tambah_dokter2' :
              $this->_oredit_tambah_dokter2($base,$doc_arr,$tpl);
        break;

      case 'tambah_anasthesi' :
              $this->_oredit_tambah_anastesi($base,$doc_arr,$tpl);
        break;

      case 'tambah_anasthesi2' :
              $this->_oredit_tambah_anastesi2($base,$doc_arr,$tpl);
        break;
      case 'tambah_resusitator' :
              $this->_oredit_tambah_resusitator($base,$doc_arr,$tpl);
        break;
      case 'tambah_other_doctor' :
              $this->_oredit_tambah_other_doctor($base,$doc_arr, $odcid,$tpl);
        break;
        
        // -----drop -----
       
      case 'drop_anasthesi' :
              $this->_oredit_drop_anastesi($base,$doc_arr,$tpl);
        break;

      case 'drop_anasthesi2' :
              $this->_oredit_drop_anastesi2($base,$doc_arr,$tpl);
        break;
      case 'drop_resusitator' :
              $this->_oredit_drop_resusitator($base,$doc_arr,$tpl);
        break;
      case 'drop_other_doctor' :              
              $this->_oredit_drop_other_doctor($base,$doc_arr, $odcid,$tpl);
        break;

      case 'drop_dokter' :
              $this->_oredit_drop_dokter($base,$doc_arr,$tpl);
        break;

      case 'drop_dokter2' :
              $this->_oredit_drop_dokter2($base,$doc_arr,$tpl);
          break;

        case 'edit' :
        //$this->_oredit_edit($base,$ooid,$ootid,$regpid,$doc_arr,$tpl);
        //$this->_fill_dokterBdanA($base,$tpl);
          break;

      case 'ganti_tindakan' :
        $this->_fill_dokterBdanA($base,$tpl);
        $this->_ubah_mode($base,$tpl);
        break;
        
      case 'ganti_alat' :
        $this->_fill_dokterBdanA($base,$tpl);
        break;

      case 'tambah_alat' :
        $this->_oredit_tambah_alat($base,$doc_arr,$tpl);
        break;

      case 'drop_alat' :
        $this->_oredit_drop_alat($base,$doc_arr,$tpl);
        break;

      case 'addnew':
        $this->_oredit_addnew($base,$doc_arr,$tpl);
        break;
      case 'ubah_mode':
        $this->_ubah_mode($base,$tpl);
        break;
      case 'select_orjid':
        $this->_select_orjid($base,$tpl);
        break;
    }
    
    $jum_doc = count($_SESSION['docterpembantu']);//var_dump(!empty($_SESSION['docterpembantu']));
    if($jum_doc>=1 && !empty($_SESSION['docterpembantu'])) $jum_doc = count($_SESSION['docterpembantu']);
    else $jum_doc = 0;
    
    switch($mode)
    {
      //case 0 :  if($jum_doc >= 1) $dis_but_1 = "disabled";
      case 1 :  if($jum_doc >= 1) $dis_but_1 = "disabled";
      case 2 :  if($jum_doc >= 1) $dis_but_1 = "disabled";
      case 3 :  if($jum_doc >= 1) $dis_but_1 = "disabled";
      case 4 :  if($jum_doc >= 1) $dis_but_1 = "disabled";
      case 5 :  if($jum_doc >= 2) $dis_but_1 = "disabled";
    }
    
    $jum_anas = count($_SESSION['anasthesi']);//var_dump(!empty($_SESSION['docterpembantu']));
    if($jum_anas>=1 && !empty($_SESSION['anasthesi'])) $jum_anas = count($_SESSION['anasthesi']);
    else $jum_anas = 0;
    
    if($jum_doc > 2) $dis_but_1 = "disabled"; // dokter operaTornya jgn lebih dari 2 orang
    if($jum_anas > 1) $dis_but_2 = "disabled"; // dokter anasthesinya jgn lebih dari 2 orang
    
    $tpl->assign(array(
      'dis_but_1'   => $dis_but_1,
      'DIS_BUT_1A'  => $dis_but_1a,
      'dis_but_2'   => $dis_but_2,
      'DIS_BUT_2B'  => $dis_but_2b,     
    ));

    $this->_fill_static_aksi_or($base,$tpl);
    $this->_fill_dynamic_aksi_or($base,$tpl);   
    #$this->_fill_persalinan_alat($base,$tpl);
    
    if (($_SESSION['old_aksi']=='addnew') && (eregi("ganti",$this->get_var('aksi'))))
    {
        $tpl->assign(array(
          'row0'=>'',
          'row1'=>'',
          'row2'=>'',
          'row3'=>'',
          'row4'=>'',
          'row5'=>'',
          'row6'=>'',
          'row7'=>'',
          'row8'=>'',
          'row9'=>'',
          'row10'=>'',
          'row11'=>'',
          'row12'=>'',
          ));
    }
//    if($jum_doc == 0) $tpl->assign("row1" , '');

    $this->_hitung_tipe_odc($base,$tpl);

    
    $this->tpl = $tpl;
  }/*}}}*/


  function _hitung_tipe_odc($base,&$tpl)/*{{{*/
  {
    $tipe_odc = -1;
    if (
        is_array($_SESSION['docterpembantu']) && 
        !is_array($_SESSION['docterpembantu2']) && 
        !is_array($_SESSION['anasthesi']) && 
        !is_array($_SESSION['anasthesi2'])
       )
    {
      $tipe_odc = 1;
    }
    elseif (
        is_array($_SESSION['docterpembantu']) && 
        is_array($_SESSION['docterpembantu2']) && 
        !is_array($_SESSION['anasthesi']) && 
        !is_array($_SESSION['anasthesi2'])
           )
    {
      $tipe_odc = 3;
    }
    elseif (
        is_array($_SESSION['docterpembantu']) && 
        is_array($_SESSION['docterpembantu2']) && 
        is_array($_SESSION['anasthesi']) && 
        !is_array($_SESSION['anasthesi2'])
       )
    {
      $tipe_odc = 7;
    }
    elseif (
        is_array($_SESSION['docterpembantu']) && 
        !is_array($_SESSION['docterpembantu2']) && 
        is_array($_SESSION['anasthesi']) && 
        is_array($_SESSION['anasthesi2'])
       )
    {
      $tipe_odc = 8;
    }
    elseif (
        is_array($_SESSION['docterpembantu']) && 
        !is_array($_SESSION['docterpembantu2']) && 
        is_array($_SESSION['anasthesi']) && 
        !is_array($_SESSION['anasthesi2'])
       )
    {
      $tipe_odc = 5;
    }
    elseif (
        is_array($_SESSION['docterpembantu']) && 
        !is_array($_SESSION['docterpembantu2']) && 
        !is_array($_SESSION['anasthesi']) && 
        is_array($_SESSION['anasthesi2'])
       )
    {
      $tipe_odc = 9;
    }
    elseif (
        is_array($_SESSION['docterpembantu']) && 
        is_array($_SESSION['docterpembantu2']) && 
        !is_array($_SESSION['anasthesi']) && 
        is_array($_SESSION['anasthesi2'])
       )
    {
      $tipe_odc = 10;
    }
    elseif (
        is_array($_SESSION['docterpembantu']) && 
        is_array($_SESSION['docterpembantu2']) && 
        is_array($_SESSION['anasthesi']) && 
        is_array($_SESSION['anasthesi2'])
       )
    {
      $tipe_odc  = 0;
    }

    $tpl->Assign('VTIPE_ODC',$tipe_odc);

  }/*}}}*/

  //--------order ruang operasi edit 
  function sub_ruang_oredit_edit($base)/*{{{*/
  {
    #$base->db->debug = true;
    $ooid = $this->get_var('ooid');
    $ootid = @intval($this->get_var('ootid',-1));
    $pid = $this->get_var('pid');
    $regpid = $this->get_var('regpid');
    $odcid = $this->get_var('odcid');

        //check kalo sudah di closed billnya, maka ga bisa edit ...
    $sql = "SELECT bpid FROM bill_patient_row WHERE regpid=$regpid AND bphid=9 AND bill_id=$ootid";
    $cek_bpid = $base->dbgetOne($sql);
    if ($cek_bpid != '')
    {
      $pesan = "".$base->getLang('Edit tidak bisa dilakukan\\nBila nomor tagihan pasien sudah di buat oleh kasir\\natau pasien sudah melakukan pembayaran')."";
      die("<script language='javascript'>window.alert('".$pesan."');window.close();</script>");
    //      $this->tpl = $this->get_error_page_closed_bill($base);
    //      return;
    }
    
    $tpl = $base->_get_tpl('order_oredit.html');
        $p__ana = $base->dbGetOne("SELECT persentase_dokter FROM share_dokter WHERE kode='or_anastesi'");
        $pb_ana = $base->dbGetOne("SELECT persentase_dokter FROM share_dokter WHERE kode='or_anastesi_pembantu'");
        $pb_ops = $base->dbGetOne("SELECT persentase_dokter FROM share_dokter WHERE kode='or_pembantu'");
  
    if(!$ootid) $ootid = -1;    
    $text_mode = $base->dbGetOne("SELECT mode FROM or_order_tdk WHERE ootid=".$ootid);
    $arr_mode = array(
      "normal"  => 0,
      "timsama" => 1,
      "timbeda" => 2,
      "konsul"  => 3,
      "konsultdk" => 4,
      "nontim"  => 5,
    );
  
    $mode = $arr_mode[$text_mode];
    $check_mode_0 = ($mode == 0) ?"checked":"";
    $check_mode_1 = ($mode == 1) ?"checked":"";
    $check_mode_2 = ($mode == 2) ?"checked":"";
    $check_mode_3 = ($mode == 3) ?"checked":"";
    $check_mode_4 = ($mode == 4) ?"checked":"";
    $check_mode_5 = ($mode == 5) ?"checked":"";
    $msgbox = array();
    $msgbox[0]  = "".$base->getLang('Operasi normal')."";
    $msgbox[1]  = "".$base->getLang('Operasi bersama(TIM) pada daerah yang sama, dua diagnosa penyakit yang diketahui pada saat Pre Operasi ataupun Durante Operasi')."";
    $msgbox[2]  = "".$base->getLang('Operasi(TIM) pada daerah yang berbeda, lebih dari dua diagnosa penyakit yang diketahui saat Pre Operasi')."";
    $msgbox[3]  = "".$base->getLang('Konsul tanpa tindakan<br>Dokter hanya bisa dipilih satu orang saja')."";
    $msgbox[4]  = "".$base->getLang('Konsul dengan tindakan<br>Dokter hanya bisa dipilih satu orang saja')."";
    $msgbox[5]  = "".$base->getLang('Operasi bersama(NON TIM), dokter lain ambil alih operasi durante operasi, satu diagnosa penyakit yang diketahui saat durante operasi')."";
  
    if($mode==3 || $mode==4){
      $dis_title_2 = "none";
      $dis_title_1a = "none";
      $dis_title_2b = "none";
    }      
    
        $tpl->Assign(array(
      'MODE'    =>$base->getLang('Jenis Kegiatan'),
      'MSGBOX'  => $msgbox[$mode],
      'CHECK_MODE_0'  => $check_mode_0,
      'CHECK_MODE_1'  => $check_mode_1,
      'CHECK_MODE_2'  => $check_mode_2,
      'CHECK_MODE_3'  => $check_mode_3,
      'CHECK_MODE_4'  => $check_mode_4,
      'CHECK_MODE_5'  => $check_mode_5,
      'DIS_TITLE_2' => $dis_title_2,
      'DIS_TITLE_1A'  => $dis_title_1a,
      'DIS_TITLE_2B'  => $dis_title_2b,
    
      'MSG'   => $this->page_msg,
      'OOID'  => $ooid,
      'OOTID' => $ootid,
                  'P__ANA'=> floatval($p__ana)/100,
                  'PB_ANA'=> floatval($pb_ana)/100,
                  'PB_OPS'=> floatval($pb_ops)/100,
    ));
    $tpl->defineDynamicBlock(array('row1','row2','row','row3','row4','row5','jenis','row6','row7','row8','row9','row10'));
    $_SESSION['old_aksi'] = '';

        $doc_arr = array();
    switch ($this->get_var('aksi')){
      case 'tambah_dokter' :
              $this->_oredit_tambah_dokter($base,$doc_arr,$tpl);
        break;
      case 'tambah_dokter2' :
              $this->_oredit_tambah_dokter2($base,$doc_arr,$tpl);
        break;
      case 'tambah_anasthesi' :
              $this->_oredit_tambah_anastesi($base,$doc_arr,$tpl);
        break;
      case 'tambah_anasthesi2' :
              $this->_oredit_tambah_anastesi2($base,$doc_arr,$tpl);
        break;        
      // -----drop -----        
      case 'drop_anasthesi' :
              $this->_oredit_drop_anastesi($base,$doc_arr,$tpl);
        break;
      case 'drop_anasthesi2' :
              $this->_oredit_drop_anastesi2($base,$doc_arr,$tpl);
        break;
      case 'drop_dokter' :
              $this->_oredit_drop_dokter($base,$doc_arr,$tpl);
        break;
      case 'drop_dokter2' :
              $this->_oredit_drop_dokter2($base,$doc_arr,$tpl);
          break;
      case 'edit' :
              $_SESSION['docterpembantu'] = '';
              $this->_oredit_edit($base,$ooid,$ootid,$regpid,$doc_arr,$tpl);
        $this->_fill_dokterBdanA($base,$tpl);
        break;
      case 'ganti_tindakan' :
        $this->_fill_dokterBdanA($base,$tpl);
        break;       
      case 'ganti_alat' :
        $this->_fill_dokterBdanA($base,$tpl);
        break;
      case 'tambah_alat' :
        $this->_oredit_tambah_alat($base,$doc_arr,$tpl);
        break;
      case 'drop_alat' :
        $this->_oredit_drop_alat($base,$doc_arr,$tpl);
        break;
      case 'addnew':
        $this->_oredit_addnew($base,$doc_arr,$tpl);
        break;
      case 'select_orjid':
        $this->_select_orjid($base,$doc_arr,$tpl);
        break;
      case 'tambah_other_doctor':
        $this->_oredit_tambah_doctor_other($base,$doc_arr, $odcid, $tpl);
        break;
    }

    //print_r($this->S);
    $jum_doc = count($_SESSION['docterpembantu']);//var_dump(!empty($_SESSION['docterpembantu']));
    if($jum_doc>=1 && !empty($_SESSION['docterpembantu'])) $jum_doc = count($_SESSION['docterpembantu']);
    else $jum_doc = 0;
    switch($mode){
      //case 0 :  if($jum_doc >= 1) $dis_but_1 = "disabled";
      case 1 :  if($jum_doc >= 1) $dis_but_1 = "disabled";
      case 2 :  if($jum_doc >= 1) $dis_but_1 = "disabled";
      case 3 :  if($jum_doc >= 1) $dis_but_1 = "disabled";
      case 4 :  if($jum_doc >= 1) $dis_but_1 = "disabled";
      case 5 :  if($jum_doc >= 2) $dis_but_1 = "disabled";
    }
    $tpl->assign(array(
      'DIS_BUT_1'   => $dis_but_1,
      'DIS_BUT_1A'  => $dis_but_1a,
      'DIS_BUT_2'   => $dis_but_2,
      'DIS_BUT_2B'  => $dis_but_2b,
      'DIS_MODE'    => 'disabled',
    ));

    $this->_fill_static_aksi_or($base,$tpl);
    $this->_fill_dynamic_aksi_or($base,$tpl);
    $this->_fill_persalinan_alat($base,$tpl);
    $this->_hitung_tipe_odc($base,$tpl);
    $this->tpl = $tpl;
  }/*}}}*/


  //=====================Private Function================

    function _oredit_tambah_dokter($base,&$doc_arr,&$tpl)/*{{{*/
    { 
        //$base->db->debug = true;
        $docid=$this->get_var('doctorid');    
        if (!$docid){
          die('no doctor');
          return;
        }
        
        // echo"<pre>";
        // print_r($_SESSION['docterpembantu']);
        // echo"</pre>";
        if (is_array($_SESSION['docterpembantu']))  {
          if(!in_array($docid, $_SESSION['docterpembantu'])) array_push($_SESSION['docterpembantu'], $docid);
        } else {
            $doc_arr[0]=$docid;
            $_SESSION['docterpembantu']=$doc_arr;
        }
        $this->_fill_dokter_pembantu($base,$tpl);       
    
    //list dokter pembantu 
    if (is_array($_SESSION['docterpembantu2'])) $this->_fill_dokter_pembantu2($base,$tpl);
    else{
      $tpl->assign('row3', '');
                  /* dedi: aslinya
                  $tpl->assignDynamic('row3',array(
        'VNM_DOC2A' =>  '&nbsp;',
        'VTGL_DOC2A'  =>  '',
        'VJAM_DOC2A'  =>  ''
      ));
              $tpl->parseConcatDynamic('row3');
                  */
    }
    //list doc anasthersi
    if (is_array($_SESSION['anasthesi'])) $this->_fill_anasthesi($base,$tpl);
    else{
      $tpl->assign('row2', '');
                  /* dedi: aslinya
                  $tpl->assignDynamic('row2',array(
        'VNM_DOCA'  =>  '&nbsp;',
        'VTGL_DOCA' =>  '',
        'VJAM_DOCA' =>  '',
        'VSHARE_ANAS' => ''
      ));
              $tpl->parseConcatDynamic('row2');
                  */
    }
    
    //list doc pemb anasthersi
    if (is_array($_SESSION['anasthesi2'])) $this->_fill_anasthesi2($base,$tpl);
    else{
      $tpl->assign('row4', '');
                  /* dedi: aslinya
                  $tpl->assignDynamic('row4',array(
        'VNM_DOC2B' =>  '&nbsp;',
        'VTGL_DOCA2B' =>  '',
        'VJAM_DOCA2B' =>  ''
      ));
              $tpl->parseConcatDynamic('row4');
                */
    }
    
      // list doc resusitator
      if (is_array($_SESSION['resusitator'])) $this->_fill_resusitator($base,$tpl);
      else $tpl->assign('row5', '');
      
      // list doc 6     
      if (is_array($_SESSION['doctor6'])) $this->_fill_other_doctor($base, 6,$tpl);
      else $tpl->assign('row6', '');
      
      // list doc 7     
      if (is_array($_SESSION['doctor7'])) $this->_fill_other_doctor($base, 7,$tpl);
      else $tpl->assign('row7', '');    
      
      // list doc 8
      if (is_array($_SESSION['doctor8'])) $this->_fill_other_doctor($base, 8,$tpl);
      else $tpl->assign('row8', '');
    
      // list doc 9
      if (is_array($_SESSION['doctor9'])) $this->_fill_other_doctor($base, 9,$tpl);
      else $tpl->assign('row9', '');
      
      // list doc 10
      if (is_array($_SESSION['doctor10'])) $this->_fill_other_doctor($base, 10,$tpl);
      else $tpl->assign('row10', '');

      // list doc 11
      if (is_array($_SESSION['doctor11'])) $this->_fill_other_doctor($base, 11,$tpl);
      else $tpl->assign('row11', '');

      // list doc 12
      if (is_array($_SESSION['doctor12'])) $this->_fill_other_doctor($base, 12,$tpl);
      else $tpl->assign('row12', '');
    }/*}}}*/      

    function _oredit_tambah_dokter2($base,&$doc_arr,&$tpl)/*{{{*/
    {
      $docid=$this->get_var('doctorid');
      if (!$docid) return;
      if (is_array($_SESSION['docterpembantu2'])) {
        if(!in_array($docid,$_SESSION['docterpembantu2'])) 
          array_push($_SESSION['docterpembantu2'],$docid);
      }
      else{
        $doc_arr[0]=$docid;
        $_SESSION['docterpembantu2']=$doc_arr;
      }
      $this->_fill_dokter_pembantu2($base,$tpl);
      
      // list dokter 
      if (is_array($_SESSION['docterpembantu'])) 
        $this->_fill_dokter_pembantu($base,$tpl);
      else{
        $tpl->assign('row1', '');
        /* dedi: aslinya              
        $tpl->assignDynamic('row1',array(
          'VNM_DOC2'  =>  '&nbsp;',
          'VTGL_DOC2' =>  '',
          'VJAM_DOC2' =>  '',
          'VSHARE_DOC2' => '',
        ));
        $tpl->parseConcatDynamic('row1');
        */
      }
    
      //list dokter anasthesi
      if (is_array($_SESSION['anasthesi'])) 
        $this->_fill_anasthesi($base,$tpl);
      else{
              $tpl->assign('row2', '');
              /* dedi: aslinya                
              $tpl->assignDynamic('row2',array(
          'VNM_DOCA'  =>  '&nbsp;',
          'VTGL_DOCA' =>  '',
          'VJAM_DOCA' =>  '',
          'VSHARE_ANAS' => '',
        ));
              $tpl->parseConcatDynamic('row2');
            */
      }
      
      // list pembantu anasthesi
      if (is_array($_SESSION['anasthesi2'])) 
        $this->_fill_anasthesi2($base,$tpl);
      else{
        $tpl->assign('row4', '');
              /* dedi: aslinya
              $tpl->assignDynamic('row4',array(
          'VNM_DOC2B' =>  '&nbsp;',
          'VTGL_DOCA2B' =>  '',
          'VJAM_DOCA2B' =>  ''
        ));
              $tpl->parseConcatDynamic('row4');
              */
      }
      
      // list doc resusitator
      if (is_array($_SESSION['resusitator'])) $this->_fill_resusitator($base,$tpl);
      else $tpl->assign('row5', '');
      
      // list doc 6     
      if (is_array($_SESSION['doctor6'])) $this->_fill_other_doctor($base, 6,$tpl);
      else $tpl->assign('row6', '');
      
      // list doc 7     
      if (is_array($_SESSION['doctor7'])) $this->_fill_other_doctor($base, 7,$tpl);
      else $tpl->assign('row7', '');    
      
      // list doc 8
      if (is_array($_SESSION['doctor8'])) $this->_fill_other_doctor($base, 8,$tpl);
      else $tpl->assign('row8', '');
    
      // list doc 9
      if (is_array($_SESSION['doctor9'])) $this->_fill_other_doctor($base, 9,$tpl);
      else $tpl->assign('row9', '');
      
      // list doc 10
      if (is_array($_SESSION['doctor10'])) $this->_fill_other_doctor($base, 10,$tpl);
      else $tpl->assign('row10', '');

      // list doc 11
      if (is_array($_SESSION['doctor11'])) $this->_fill_other_doctor($base, 11,$tpl);
      else $tpl->assign('row11', '');

      // list doc 12
      if (is_array($_SESSION['doctor12'])) $this->_fill_other_doctor($base, 12,$tpl);
      else $tpl->assign('row12', '');
    }/*}}}*/

  function _oredit_tambah_anastesi($base,&$doc_arr,&$tpl)/*{{{*/
  {
    $anasthesiid=$this->get_var('doctorid');
    if (!$anasthesiid) return;
    if (is_array($_SESSION['anasthesi'])) 
    {
      if(!in_array($anasthesiid,$_SESSION['anasthesi'])) array_push($_SESSION['anasthesi'],$anasthesiid);
    }
    else
    {
      $anasthesi_arr[0]=$anasthesiid;
      $_SESSION['anasthesi']=$anasthesi_arr;
    }
    $this->_fill_anasthesi($base,$tpl);
    
    //list dokter pembantu
    if (is_array($_SESSION['docterpembantu'])) $this->_fill_dokter_pembantu($base,$tpl);
    else
    {
      $tpl->assign('row1', '');
          /* dedi: aslinya
          $tpl->assignDynamic('row1',array(
      'VNM_DOC2'  =>  '&nbsp;',
      'VTGL_DOC2' =>  '',
      'VJAM_DOC2' =>  '',
      'VSHARE_DOC2' => '',
      ));
          $tpl->parseConcatDynamic('row1');
          */
    }
      
    //list dokter pembantu 
    if (is_array($_SESSION['docterpembantu2'])) $this->_fill_dokter_pembantu2($base,$tpl);
    else
    {
      $tpl->assign('row3', '');
      /* dedi: aslinya
      $tpl->assignDynamic('row3',array(
        'VNM_DOC2A' =>  '&nbsp;',
        'VTGL_DOC2A'  =>  '',
        'VJAM_DO  C2A'  =>  ''
      ));
      $tpl->parseConcatDynamic('row3');
      */
    }
      
    //list doc pemb anasthersi
    if (is_array($_SESSION['anasthesi2'])) $this->_fill_anasthesi2($base,$tpl);
    else
    {
      $tpl->assign('row4', '');
            /* dedi: aslinya
            $tpl->assignDynamic('row4',array(
        'VNM_DOC2B' =>  '&nbsp;',
        'VTGL_DOCA2B' =>  '',
        'VJAM_DOCA2B' =>  ''
      ));
      $tpl->parseConcatDynamic('row4');
            */
    }
    
    // list doc resusitator
    if (is_array($_SESSION['resusitator'])) $this->_fill_resusitator($base,$tpl);
    else $tpl->assign('row5', '');
    
    // list doc 6     
    if (is_array($_SESSION['doctor6'])) $this->_fill_other_doctor($base, 6,$tpl);
    else $tpl->assign('row6', '');
    
    // list doc 7     
    if (is_array($_SESSION['doctor7'])) $this->_fill_other_doctor($base, 7,$tpl);
    else $tpl->assign('row7', '');    
    
    // list doc 8
    if (is_array($_SESSION['doctor8'])) $this->_fill_other_doctor($base, 8,$tpl);
    else $tpl->assign('row8', '');
  
    // list doc 9
    if (is_array($_SESSION['doctor9'])) $this->_fill_other_doctor($base, 9,$tpl);
    else $tpl->assign('row9', '');
    
    // list doc 10
    if (is_array($_SESSION['doctor10'])) $this->_fill_other_doctor($base, 10,$tpl);
    else $tpl->assign('row10', '');

    // list doc 11
    if (is_array($_SESSION['doctor11'])) $this->_fill_other_doctor($base, 11,$tpl);
    else $tpl->assign('row11', '');

    // list doc 12
    if (is_array($_SESSION['doctor12'])) $this->_fill_other_doctor($base, 12,$tpl);
    else $tpl->assign('row12', '');
  }/*}}}*/

function _oredit_tambah_anastesi2($base,&$doc_arr,&$tpl)/*{{{*/
{
  $anasthesiid2=$this->get_var('doctorid');
  if (!$anasthesiid2) return;
  if (is_array($_SESSION['anasthesi2']))  
    {
      if(!in_array($anasthesiid2,$_SESSION['anasthesi2'])) array_push($_SESSION['anasthesi2'],$anasthesiid2);
    }
    else
    {
      $anasthesi_arr2[0]=$anasthesiid2;
      $_SESSION['anasthesi2']=$anasthesi_arr2;
    }
  $this->_fill_anasthesi2($base,$tpl);
  //list dokter 
  if (is_array($_SESSION['docterpembantu'])) $this->_fill_dokter_pembantu($base,$tpl);
  else
  {
    $tpl->assign('row1', '');
      /* dedi: aslinya
      $tpl->assignDynamic('row1',array(
  'VNM_DOC2'  =>  '&nbsp;',
  'VTGL_DOC2' =>  '',
  'VJAM_DOC2' =>  '',
  'VSHARE_DOC2' => '',
  ));
        $tpl->parseConcatDynamic('row1');
       */
            }
  //list dokter pembantu 
  if (is_array($_SESSION['docterpembantu2'])) $this->_fill_dokter_pembantu2($base,$tpl);
  else
  {
    $tpl->assign('row3', '');
        /* dedi: aslinya
        $tpl->assignDynamic('row3',array(
    'VNM_DOC2A' =>  '&nbsp;',
    'VTGL_DOC2A'  =>  '',
    'VJAM_DOC2A'  =>  ''
    ));
        $tpl->parseConcatDynamic('row3');
       */
            }
        
  //list doc anasthesi
  if (is_array($_SESSION['anasthesi'])) $this->_fill_anasthesi($base,$tpl);
  else
  {
    $tpl->assign('row2', ''); 
      /* dedi: aslinya
      $tpl->assignDynamic('row2',array(
  'VNM_DOCA'  =>  '&nbsp;',
  'VTGL_DOCA' =>  '',
  'VJAM_DOCA' =>  ''
  ));
        $tpl->parseConcatDynamic('row2');
       */
            }
            
    // list doc resusitator
    if (is_array($_SESSION['resusitator'])) $this->_fill_resusitator($base,$tpl);
    else $tpl->assign('row5', '');
    
    // list doc 6     
    if (is_array($_SESSION['doctor6'])) $this->_fill_other_doctor($base, 6,$tpl);
    else $tpl->assign('row6', '');
    
    // list doc 7     
    if (is_array($_SESSION['doctor7'])) $this->_fill_other_doctor($base, 7,$tpl);
    else $tpl->assign('row7', '');    
    
    // list doc 8
    if (is_array($_SESSION['doctor8'])) $this->_fill_other_doctor($base, 8,$tpl);
    else $tpl->assign('row8', '');
  
    // list doc 9
    if (is_array($_SESSION['doctor9'])) $this->_fill_other_doctor($base, 9,$tpl);
    else $tpl->assign('row9', '');
    
    // list doc 10
    if (is_array($_SESSION['doctor10'])) $this->_fill_other_doctor($base, 10,$tpl);
    else $tpl->assign('row10', '');

    // list doc 11
    if (is_array($_SESSION['doctor11'])) $this->_fill_other_doctor($base, 11,$tpl);
    else $tpl->assign('row11', '');

    // list doc 12
    if (is_array($_SESSION['doctor12'])) $this->_fill_other_doctor($base, 12,$tpl);
    else $tpl->assign('row12', '');

  }/*}}}*/
  
  function _oredit_tambah_resusitator($base, &$doc_arr, &$tpl)
  {
    $resusitatorid=$this->get_var('doctorid');
    if (!$resusitatorid) return;
    if (is_array($_SESSION['resusitator'])) 
    {
      if(!in_array($resusitatorid,$_SESSION['resusitator'])) array_push($_SESSION['resusitator'],$resusitatorid);
    } else {
      $resusitator_arr[0]=$resusitatorid;
      $_SESSION['resusitator']=$resusitator_arr;
    }
    $this->_fill_resusitator($base,$tpl);
    
    //list dokter pembantu
    if (is_array($_SESSION['docterpembantu'])) $this->_fill_dokter_pembantu($base,$tpl);
    else $tpl->assign('row1', '');
    
    //list doc pemb anasthersi
    if (is_array($_SESSION['anasthesi'])) $this->_fill_anasthesi($base,$tpl);
    else $tpl->assign('row2', '');
      
    //list dokter pembantu 
    if (is_array($_SESSION['docterpembantu2'])) $this->_fill_dokter_pembantu2($base,$tpl);
    else $tpl->assign('row3', '');
    
    //list doc pemb anasthersi
    if (is_array($_SESSION['anasthesi2'])) $this->_fill_anasthesi2($base,$tpl);
    else $tpl->assign('row4', '');    
    
    // list doc 6     
    if (is_array($_SESSION['doctor6'])) $this->_fill_other_doctor($base, 6,$tpl);
    else $tpl->assign('row6', '');
    
    // list doc 7     
    if (is_array($_SESSION['doctor7'])) $this->_fill_other_doctor($base, 7,$tpl);
    else $tpl->assign('row7', '');    
    
    // list doc 8
    if (is_array($_SESSION['doctor8'])) $this->_fill_other_doctor($base, 8,$tpl);
    else $tpl->assign('row8', '');
  
    // list doc 9
    if (is_array($_SESSION['doctor9'])) $this->_fill_other_doctor($base, 9,$tpl);
    else $tpl->assign('row9', '');
    
    // list doc 10
    if (is_array($_SESSION['doctor10'])) $this->_fill_other_doctor($base, 10,$tpl);
    else $tpl->assign('row10', '');

    // list doc 11
    if (is_array($_SESSION['doctor11'])) $this->_fill_other_doctor($base, 11,$tpl);
    else $tpl->assign('row11', '');

    // list doc 12
    if (is_array($_SESSION['doctor12'])) $this->_fill_other_doctor($base, 12,$tpl);
    else $tpl->assign('row12', '');
  }
  
  function _oredit_tambah_other_doctor($base, &$doc_arr, $id, &$tpl)
  {
    $other_docid=$this->get_var('doctorid');
    if (!$other_docid) return;
    if (is_array($_SESSION['doctor'.$id]))  
    {
      if(!in_array($other_docid,$_SESSION['doctor'.$id])) array_push($_SESSION['doctor'.$id],$other_docid);
    } else {
      $other_doctor_arr[0]=$other_docid;
      $_SESSION['doctor'.$id]=$other_doctor_arr;
    }
    $this->_fill_other_doctor($base, $id,$tpl);
    
    //list dokter pembantu
    if (is_array($_SESSION['docterpembantu'])) $this->_fill_dokter_pembantu($base,$tpl);
    else $tpl->assign('row1', '');
    
    //list doc pemb anasthersi
    if (is_array($_SESSION['anasthesi'])) $this->_fill_anasthesi($base,$tpl);
    else $tpl->assign('row2', '');
      
    //list dokter pembantu 
    if (is_array($_SESSION['docterpembantu2'])) $this->_fill_dokter_pembantu2($base,$tpl);
    else $tpl->assign('row3', '');
    
    //list doc pemb anasthersi
    if (is_array($_SESSION['anasthesi2'])) $this->_fill_anasthesi2($base,$tpl);
    else $tpl->assign('row4', '');
    
    // list doc resusitator
    if (is_array($_SESSION['resusitator'])) $this->_fill_resusitator($base,$tpl);
    else $tpl->assign('row5', '');
    
    // list doc 6     
    if($id<>6) {
      if (is_array($_SESSION['doctor6'])) $this->_fill_other_doctor($base, 6,$tpl);
      else $tpl->assign('row6', '');
    }
    
    // list doc 7     
    if($id<>7) {
      if (is_array($_SESSION['doctor7'])) $this->_fill_other_doctor($base, 7,$tpl);
      else $tpl->assign('row7', '');    
    }
    
    // list doc 8
    if($id<>8) {
      if (is_array($_SESSION['doctor8'])) $this->_fill_other_doctor($base, 8,$tpl);
      else $tpl->assign('row8', '');
    }
  
    // list doc 9
    if($id<>9) {
      if (is_array($_SESSION['doctor9'])) $this->_fill_other_doctor($base, 9,$tpl);
      else $tpl->assign('row9', '');
    }
    
    // list doc 10
    if($id<>10) {
      if (is_array($_SESSION['doctor10'])) $this->_fill_other_doctor($base, 10,$tpl);
      else $tpl->assign('row10', '');
    }

    // list doc 11
    if($id<>11) {
      if (is_array($_SESSION['doctor11'])) $this->_fill_other_doctor($base, 11,$tpl);
      else $tpl->assign('row11', '');
    }

    // list doc 12
    if($id<>12) {
      if (is_array($_SESSION['doctor12'])) $this->_fill_other_doctor($base, 12,$tpl);
      else $tpl->assign('row12', '');
    }
  }

  function _oredit_drop_anastesi($base,&$doc_arr,&$tpl)/*{{{*/
  {
        $doctorid = $this->get_var('doctorid');
        $arr_doc='';
        if (!is_array($_SESSION['anasthesi'])) return;

        foreach ($_SESSION['anasthesi'] AS $docid)
        {
          if ($doctorid!=$docid)
          {
            if (is_array($arr_doc)) array_push($arr_doc,$docid);
            else 
            {
              $temp[0] = $docid;
              $arr_doc = $temp;
            }
          }
        }
        $_SESSION['anasthesi'] = ''; unset($_SESSION['anasthesi']);
        if ($arr_doc!='') $_SESSION['anasthesi'] = $arr_doc;
        $this->_fill_dokterBdanA($base,$tpl);

  }/*}}}*/

  function _oredit_drop_anastesi2($base,&$doc_arr,&$tpl)/*{{{*/
  {
        $doctorid = $this->get_var('doctorid');
        $arr_doc='';
        foreach ($_SESSION['anasthesi2'] AS $docid)
        {
          if ($doctorid!=$docid)
          {
            if (is_array($arr_doc)) array_push($arr_doc,$docid);
            else 
            {
              $temp[0] = $docid;
              $arr_doc = $temp;
            }
          }
        }
        $_SESSION['anasthesi2'] = ''; unset($_SESSION['anasthesi2']);
        if ($arr_doc!='') $_SESSION['anasthesi2'] = $arr_doc;
        $this->_fill_dokterBdanA($base,$tpl);

  }/*}}}*/

  function _oredit_drop_dokter($base,&$doc_arr,&$tpl)/*{{{*/
  {
        $doctorid = $this->get_var('doctorid');
        $arr_doc='';
        if($_SESSION['docterpembantu']) foreach ($_SESSION['docterpembantu'] AS $docid)
        {
          if ($doctorid!=$docid)
          {
            if (is_array($arr_doc)) array_push($arr_doc,$docid);
            else 
            {
              $temp[0] = $docid;
              $arr_doc = $temp;
            }
          }
        }
        $_SESSION['docterpembantu'] = ''; unset($_SESSION['docterpembantu']);
        if ($arr_doc!='') $_SESSION['docterpembantu'] = $arr_doc;
        $this->_fill_dokterBdanA($base,$tpl);

  }/*}}}*/

  function _oredit_drop_dokter2($base,&$doc_arr,&$tpl)/*{{{*/
  {
        $doctorid = $this->get_var('doctorid');
        $arr_doc='';
        foreach ($_SESSION['docterpembantu2'] AS $docid)
        {
          if ($doctorid!=$docid)
          {
            if (is_array($arr_doc)) array_push($arr_doc,$docid);
            else 
            {
              $temp[0] = $docid;
              $arr_doc = $temp;
            }
          }
        }
        $_SESSION['docterpembantu2'] = ''; unset($_SESSION['docterpembantu2']);
        if ($arr_doc!='') $_SESSION['docterpembantu2'] = $arr_doc;
        $this->_fill_dokterBdanA($base,$tpl);

  }/*}}}*/
  
  function _oredit_drop_resusitator($base,&$doc_arr,&$tpl)/*{{{*/
  {
        $resusitatorid = $this->get_var('doctorid');
        $arr_doc='';
        foreach ($_SESSION['resusitator'] AS $docid)
        {
          if ($resusitatorid!=$docid)
          {
            if (is_array($arr_doc)) array_push($arr_doc,$docid);
            else 
            {
              $temp[0] = $docid;
              $arr_doc = $temp;
            }
          }
        }
        $_SESSION['resusitator'] = ''; unset($_SESSION['resusitator']);
        if ($arr_doc!='') $_SESSION['resusitator'] = $arr_doc;
        $this->_fill_dokterBdanA($base,$tpl);

  }/*}}}*/
  
  function _oredit_drop_other_doctor($base,&$doc_arr, $id,&$tpl)/*{{{*/
  {
        $doctorid = $this->get_var('doctorid');
        $arr_doc='';
        if($_SESSION['doctor'.$id]) foreach ($_SESSION['doctor'.$id] AS $docid)
        {
          if ($doctorid!=$docid)
          {
            if (is_array($arr_doc)) array_push($arr_doc,$docid);
            else 
            {
              $temp[0] = $docid;
              $arr_doc = $temp;
            }
          }
        }
        $_SESSION['doctor'.$id] = ''; unset($_SESSION['doctor'.$id]);
        if ($arr_doc!='') $_SESSION['doctor'.$id] = $arr_doc;
        $this->_fill_dokterBdanA($base,$tpl);

  }/*}}}*/
  
  function _oredit_edit($base,$ooid,$ootid,$regpid,&$doc_arr,&$tpl)/*{{{*/
  {
    //---reset
          $_SESSION['docterpembantu']='';
          $_SESSION['anasthesi']='';
          $_SESSION['docterpembantu2']='';
          $_SESSION['anasthesi2']='';

//    $base->db->debug = true;

        //sql select order ruang operasi
        $sql = "SELECT a.ooid,a.tgl_operasi,a.orrid,b.* FROM or_order a,or_order_tdk b WHERE (a.ooid=$ooid AND a.regpid=$regpid AND a.ooid=b.ooid AND b.ootid=$ootid)";
        $rs = $base->dbquery($sql);
        if (!$rs->EOF)
        {
          //--- list dokter  
          $sql = "SELECT * FROM or_order_dokter WHERE ooid=$ooid AND ootid=$ootid";
          $rs_dok = $base->dbquery($sql);
/*
          if (!$rs_dok->EOF)
          {
            $_SESSION['docterpembantu']=array();
            $_SESSION['docterpembantu2']=array();
            $_SESSION['anasthesi']=array();
            $_SESSION['anasthesi2']=array();
          }
          while (!$rs_dok->EOF)
          {
            if ($rs->fields['is_anastesi'] == 'f') //dokter
            {
              if ($rs->fields['is_asisten'] == 'f') //kepala
              {
                $_SESSION['docterpembantu'][] = $rs_dok->fields['doctor_id'];
              }
              else
              {
                $_SESSION['docterpembantu2'][] = $rs_dok->fields['doctor_id'];
              }
            }
            else
            {
              if ($rs->fields['is_asisten'] == 'f') //kepala
              {
                $_SESSION['anasthesi'][] = $rs_dok->fields['doctor_id'];
              }
              else
              {
                $_SESSION['anasthesi2'][] = $rs_dok->fields['doctor_id'];
              }
            }
            $rs_dok->moveNext();
          }
          return;
*/
          while (!$rs_dok->EOF)
          {

            if ($rs_dok->fields['is_anastesi']=='f' && $rs_dok->fields['is_asisten']=='f')  // dokter operasi
            {
              if (is_array($_SESSION['docterpembantu']))  array_push($_SESSION['docterpembantu'],$rs_dok->fields['doctor_id']);
              else 
              {
                $doc_arr[0]=$rs_dok->fields['doctor_id'];
                $_SESSION['docterpembantu']=$doc_arr;
              }
            } else  if($rs_dok->fields['is_anastesi']=='t' && $rs_dok->fields['is_asisten']=='f'){ // dokter anastesi
              if (is_array($_SESSION['anasthesi'])) array_push($_SESSION['anasthesi'],$rs_dok->fields['doctor_id']);
              else
              {
                $anasthesi_arr[0]=$rs_dok->fields['doctor_id'];
                $_SESSION['anasthesi']=$anasthesi_arr;
              } 
            }elseif($rs_dok->fields['is_anastesi']=='t' && $rs_dok->fields['is_asisten']=='t'){ // pembantu dokter anastesi
              if (is_array($_SESSION['anasthesi2'])) array_push($_SESSION['anasthesi2'],$rs_dok->fields['doctor_id']);
              else
              {
                $anasthesi_arr[0]=$rs_dok->fields['doctor_id'];
                $_SESSION['anasthesi2']=$anasthesi_arr;
              } 
            }elseif($rs_dok->fields['is_anastesi']=='f' && $rs_dok->fields['is_asisten']=='t'){ // pembantu dokter operasi
              if (is_array($_SESSION['docterpembantu2'])) array_push($_SESSION['docterpembantu2'],$rs_dok->fields['doctor_id']);
              else 
              {
                $doc_arr[0]=$rs_dok->fields['doctor_id'];
                $_SESSION['docterpembantu2']=$doc_arr;
                }
            }
            $rs_dok->MoveNext();
          }

/*
          //pemakaian alat          
          $sql = "SELECT * FROM or_order_alat WHERE ooid=$ooid";
          $rs_alat = $base->dbquery($sql);
          $_SESSION['pers_alat']='';
          while (!$rs_alat->EOF)
          {
            $alat[0]=$rs_alat->fields['eqid'];
            $alat[1]=$rs_alat->fields['etid'];
            $alat[2]=$rs_alat->fields['numcount'];
            $alat[3]=$rs_alat->fields['doctor_id'];
            if (is_array($_SESSION['pers_alat'])) array_push($_SESSION['pers_alat'],$alat);
            else 
            {             
              $alat_arr[0]=$alat;
              $_SESSION['pers_alat']=$alat_arr;
            }
            $rs_alat->MoveNext();
          }
*/          
          $this->P['regpid'] = $regpid;
          $this->P['doc1'] = $rs->fields['doctor_id'];
          $this->P['d'] = substr($rs->fields['tgl_tindakan'],8,2);
          $this->P['m'] = substr($rs->fields['tgl_tindakan'],6,2);
          $this->P['y'] = substr($rs->fields['tgl_tindakan'],0,4);
          $this->P['jam'] = substr($rs->fields['tgl_tindakan'],11,5);
          $this->P['cat_or'] = $rs->fields['log_operasi'];
          $this->P['hcid'] = $rs->fields['hcid'];     
          $this->P['orrid'] = $rs->fields['orrid'];
          $this->P['orkid'] = $rs->fields['orkid'];
          $this->P['orjid'] = $rs->fields['orjid'];
          $this->P['otdkid'] = $rs->fields['otdkid'];
          $this->P['ooid'] = $ooid;
          $this->P['ootid'] = $ootid;
        }
        else
        {
          $tpl = $base->getMessagePage($base->getLang('Data tindakan operasi tidak ditemukan.')."<br>$sql<br><input type=\"button\" value=\"".$base->getLang('Kembali')."\" onClick=\"history.go(-1);\" class=\"buttons\">");
          $tpl->echoParsedPage();
          exit;
        }

  }/*}}}*/

  function _oredit_tambah_alat($base,&$doc_arr,&$tpl)/*{{{*/
  {
        $this->_fill_dokterBdanA($base,$tpl);
        $eqid[0]=$this->get_var('eqid');
        $eqid[1]=$this->get_var('etid');
        $eqid[2]=$this->get_var('jml_alat');
        $eqid[3]=$this->get_var('doct');
        if ((!$eqid[0])||(!$eqid[2])) break;
        if($this->get_var('eqid') !='' && $this->get_var('jml_alat') !='')
        {
          if (is_array($_SESSION['pers_alat']))
          {
            $tambah=TRUE;
            while ($i = each($_SESSION['pers_alat']))
            { 
              if (($i['value'][0]==$eqid[0])&&($i['value'][1]==$eqid[1])&&($i['value'][3]==$eqid[3]))
              {
                $_SESSION['pers_alat'][$i['key']][2]+=$eqid[2];
                $tambah=FALSE;
              }
            }//end while
            if ($tambah) array_push($_SESSION['pers_alat'],$eqid);
          } else  {
            $alat_arr[0]=$eqid;
            $_SESSION['pers_alat']=$alat_arr;
          }
        }       

  }/*}}}*/

  function _oredit_drop_alat($base,&$doc_arr,&$tpl)/*{{{*/
  {
        $idarr = $this->get_var('idarr_alat');
        $arr_alat='';
        $ind = 0;
        foreach ($_SESSION['pers_alat'] AS $v)
        {
          $ind++;
          if ($ind!=$idarr)
          {
            if (is_array($arr_alat)) array_push($arr_alat,$v);
            else 
            {
              $temp[0] = $v;
              $arr_alat = $temp;
            }
          }
        }
        $_SESSION['pers_alat'] = ''; unset($_SESSION['pers_alat']);
        if ($arr_alat!='') $_SESSION['pers_alat'] = $arr_alat;
        $this->_fill_dokterBdanA($base,$tpl);

  }/*}}}*/

  function _oredit_addnew($base,&$doc_arr,&$tpl)/*{{{*/
  {       
  $_SESSION['docterpembantu']='';
  $_SESSION['anasthesi']='';
  $_SESSION['docterpembantu2']='';
  $_SESSION['anasthesi2']=''; 
  $_SESSION['resusitator']='';
  $_SESSION['doctor6']='';
  $_SESSION['doctor7']='';
  $_SESSION['doctor8']='';
  $_SESSION['doctor9']='';
  $_SESSION['doctor10']='';
  $_SESSION['doctor11']='';
  $_SESSION['doctor12']='';
  /*$tpl->assign(array(
      'row0'=>'',
      'row1'=>'',
      'row2'=>'',
      'row3'=>'',
      'row4'=>'',
      'row5'=>'',
      'row6'=>'',
      'row7'=>'',
      'row8'=>'',
      'row9'=>'',
      'row10'=>'',
    ));*/ 

  // autofill dokter operator
  $ooid = $this->get_var('ooid');
  $docid = ($ooid > 0) ? $base->dbGetOne("SELECT doc_op FROM or_order WHERE ooid=".$ooid) : "";
  
  if($docid != 0)
  {
    if (is_array($_SESSION['docterpembantu']))  {
      if(!in_array($docid, $_SESSION['docterpembantu'])) array_push($_SESSION['docterpembantu'], $docid);
    } else {
      $doc_arr[0]=$docid;
      $_SESSION['docterpembantu']=$doc_arr;
    }
    $this->_fill_dokter_pembantu($base,$tpl);

    $tpl->assign(array(
      'row0'=>'',
      // 'row1'=>'',
      'row2'=>'',
      'row3'=>'',
      'row4'=>'',
      'row5'=>'',
      'row6'=>'',
      'row7'=>'',
      'row8'=>'',
      'row9'=>'',
      'row10'=>'',
      'row11'=>'',
      'row12'=>'',
    ));     
  }
  else
  {
    $tpl->assign(array(
      'row0'=>'',
      'row1'=>'',
      'row2'=>'',
      'row3'=>'',
      'row4'=>'',
      'row5'=>'',
      'row6'=>'',
      'row7'=>'',
      'row8'=>'',
      'row9'=>'',
      'row10'=>'',
      'row11'=>'',
      'row12'=>'',
    )); 
  }
  }/*}}}*/
  
  function _select_orjid($base,&$tpl)/*{{{*/
  {     
    //$this->_oredit_tambah_dokter($base,&$tpl)       
  //$this->_fill_dokter_pembantu($base,$tpl);
  /*if (is_array($_SESSION['docterpembantu'])) 
    $this->_fill_dokter_pembantu($base,$tpl);
  else{
    $tpl->assign('row1', '');   
    $tpl->assignDynamic('row2',array(
      'VNM_DOC2'  =>  '&nbsp;',
      'VTGL_DOC2' =>  '',
      'VJAM_DOC2' =>  '',
      'VSHARE_DOC2' => '',
    ));
    $tpl->parseConcatDynamic('row2');   
  }*/
  
      $this->_fill_dokterBdanA($base,$tpl);
  }/*}}}*/

  function _ubah_mode($base,&$tpl)/*{{{*/
  {
          $_SESSION['docterpembantu']='';
          $_SESSION['anasthesi']='';
          $_SESSION['docterpembantu2']='';
          $_SESSION['anasthesi2']='';

        $tpl->assign(array(
          'row0'=>'',
          'row1'=>'',
          'row2'=>'',
          'row3'=>'',
          'row4'=>'',
          ));
  }/*}}}*/

  function _fill_static_order_or($base,&$tpl)/*{{{*/
  {
    $tpl->assign(array(
          'LIST'  =>  $base->getLang('List Tindakan Ruang Operasi'),
          'NO'  =>  $base->getLang('No.'),
          'KATEGORI'  =>  $base->getLang('Jenis Tindakan'),
          'RUANGAN' =>  $base->getLang('Ruangan'),
          'DOKTER'  =>  $base->getLang('Dokter'),
          'TGL' =>  $base->getLang('Tanggal Operasi'),
          'JAM' =>  $base->getLang('Jam'),
          'FUNGSI'  =>  $base->getLang('Fungsi'),
          'PID' =>  $this->get_var('pid'),
          'REGPID'  =>  $this->get_var('regpid'),
          'ADDNEW'  =>  $base->getLang('Order'),
          'CLOSE' =>  $base->getLang('Tutup'),
          'USER'  =>  $base->getLang('User'),
          'TYPE'  =>  $base->getLang('Tipe'),
          'DIAGNOSA_AWAL' =>  $base->getLang('Diagnosa Awal'),
          'Anda Tidak Bisa Input Data Untuk Registrasi Pasien yang Lalu'=>$base->getLang('Anda Tidak Bisa Input Data Untuk Registrasi Pasien yang Lalu'),
          'Data Kelahiran Bayi'=>$base->getLang('Data Kelahiran Bayi'),
          'SID' =>  MYSID
          ));
  }/*}}}*/

  function _fill_static_aksi_or($base,&$tpl)/*{{{*/
  { 
    if (($this->get_var('ooid') !='') && ($this->get_var('aksi') != 'addnew') && ($_SESSION['old_aksi']=='')) $aksi='update';
    elseif($this->get_var('perjanjian_operasi') == '1') $aksi='addnew_or_dari_perjanjian&';
    else $aksi='addnew';
    
    
    # PROGRAM OK AMBIL DARI T_RENCANA_OPERASI

    $sql = "SELECT '' as nama,'' as nama_d UNION ALL 
        SELECT nama_rencana as nama,nama_rencana as nama_d FROM t_rencana_operasi 

        ORDER BY nama";
    $rs  = $base->dbQuery($sql);

    $combo_rencana = $rs->getMenu2('program_ok',false,false,0,"class='textboxt' id='program_ok'");

    # PROGRAM OK AMBIL DARI T_RENCANA_OPERASI

      
    $tpl->assign(array(
        'KET_KELAS' => $base->getLang('Kelas yang dipilih akan mempengaruhi tarif operasi'),
        'COMBO_RENCANA'=> $combo_rencana,
    'TITLE' =>  ($aksi=='addnew')?$base->getLang('Order Ruang Operasi'):$base->getLang('Order Ruang Operasi').': <FONT COLOR="#677E88">[Edit]</FONT>',
    'TITLE_P' =>  $base->getLang('Keterangan Tentang Operasi'),
    'TGL_OR'  =>  $base->getLang('Tanggal Operasi'),
    'JAM' =>  $base->getLang('Jam'),
    'DOKTER'  =>  $base->getLang('Dokter'),
    'KELAS' =>  $base->getLang('Kelas'),
    'RUANG' =>  $base->getLang('Ruangan Tempat dilakukan Tindakan'),
    'KATEGORI'  =>  $base->getLang('Bidang Medis'),
    'Keterangan_Jenis_Kegiatan'=>$base->getLang('Keterangan Jenis Kegiatan'),
    'Dengan Penyulit'=>$base->getLang('Dengan Penyulit'),
    'Operasi bersama (TIM) pada daerah yang sama'=>$base->getLang('Operasi bersama (TIM) pada daerah yang sama'),
    'Operasi bersama (TIM) pada daerah yang berbeda'=>$base->getLang('Operasi bersama (TIM) pada daerah yang berbeda'),
    'Konsul diatas meja operasi dengan tindakan'=>$base->getLang('Konsul diatas meja operasi dengan tindakan'),
    'Operasi bersama (NON TIM)'=>$base->getLang('Operasi bersama (NON TIM)'),
    'Kondisi Operasi' =>$base->getLang('Kondisi Operasi'),
    'JENIS' =>  $base->getLang('Jenis Operasi'),
    'CAT_OR'  =>  $base->getLang('Diagnosa Dokter'),
    'NORM'  =>  $base->getLang('No. Rekam Medis'),
    'NM'  =>  $base->getLang('Nama Pasien'),
    'NOREGPID'  =>  $base->getLang('No Registrasi'),
    'TITLE1'  =>  $base->getLang('Dokter Bedah (Operator)'),
    'TITLE1A' =>  $base->getLang('Pembantu Dokter Bedah (Paramedis)'),
    'TITLE2'  =>  $base->getLang('Dokter Anasthesi'),
    'TITLE2B' =>  $base->getLang('Resusitator'),
    'TITLE3'  =>  $base->getLang('Pemakaian Alat'),
    'NM_ALAT' =>  $base->getLang('Nama Alat'),
    'JUMLAH'  =>  $base->getLang('Jumlah Pemakaian'),
    'NM_DOK'  =>  $base->getLang('Nama Dokter'),
    'NM_DOKA' =>  $base->getLang('Nama Paramedis'),
    'NM_TDKB' =>  $base->getLang('Nama Dokter Resusitator'),
    'TGL' =>  $base->getLang('Tanggal'),
    'TAMBAH_DOK'  =>  $base->getLang('Pilih Dokter Operator'),
    'TAMBAH_DOK5' =>  $base->getLang('Pilih Dokter Referer'),
    'TAMBAH_DOKA' =>  $base->getLang('Pilih Dokter Anasthesi'),
    'TAMBAH_DOKA2B'=> $base->getLang('Dokter&nbsp;Resusitator'),
    'BUTTON1' =>  $base->getLang('Tambah'),
    'BUTTON2' =>  $base->getLang('Tambah'),
    'BUTTON1A'  =>  $base->getLang('Tambah'),
    'BUTTON2B'  =>  $base->getLang('Tambah'),
    'NM_TDK'  =>  $base->getLang('Nama Dokter Anasthesi'),
    'TAMBAH_TDK'  =>  $base->getLang('Tambah Tindakan'),
    'BUTTON3' =>  $base->getLang('Simpan'),
    'BUTTON4' =>  $base->getLang('Batal'),
    'USER'  =>  $base->getLang('User'),
    'AKSI'  =>  $aksi,
    //------data pasien
    'VNORM' =>  $this->get_medical_record_id($this->get_var('pid')),
    'VNM' =>  ucwords($this->_get_patient_name($base,$this->get_var('pid'))),
    'VREGPID' =>  $this->get_admit_id($this->get_var('regpid')),
    'OOID'  =>  $this->get_var('ooid'),
    'TAMBAH_DOK1A'  =>  $base->getLang('Pilih Paramedis'),
            'WAKTUO' => $base->getLang('Pelaksanaan'),
            'PENYULIT' => $base->getLang('Kondisi Anastesi'),
            'APENYULIT' => '&nbsp;&nbsp;&nbsp;' . $base->getLang('Penyulit'),     
            'OR_TIM'    =>  $base->getLang('Tim Operasi'),
            
    'TITLE2C'           =>  $base->getLang('Dokter Ass. Anasthesi'),
    'TAMBAH_DOKASSANAS' =>  $base->getLang('Pilih Dokter Ass. Anasthesi'),
    'BUTTONASSANAS'     =>  $base->getLang('Tambah'),
    
    'BUTTON6'     =>  $base->getLang('Tambah'),   
    'BUTTON7'     =>  $base->getLang('Tambah'),   
    'BUTTON8'     =>  $base->getLang('Tambah'),   
    'BUTTON9'     =>  $base->getLang('Tambah'),   
    'BUTTON10'      =>  $base->getLang('Tambah'),
    'BUTTON11'      =>  $base->getLang('Tambah'),
    'BUTTON12'      =>  $base->getLang('Tambah'),
    'BERAT_BADAN' => $base->getLang('Berat Badan'),
    'TENSI' => $base->getLang('Tensi').' / '.$base->getLang('Suhu'),
    'DOKTER_OPERATOR' => $base->getLang('Dokter Operator'),
    'PROGRAM_OK' => $base->getLang('Rencana Tindakan Operasi'),
    'Jenis Anastesi' => $base->getLang('Jenis Anastesi'),
    'Riwayat Penyakit' => $base->getLang('Riwayat Penyakit'),
    'Surat Persetujuan Operasi' => $base->getLang('Surat Persetujuan Operasi'),
    'PILIH_OK' => $base->getLang('Pilih Jadwal'),
    'TYPE_OK' => $base->getLang('Type OK'),
  ));
  }/*}}}*/

  //erik test
  function _fill_dynamic_aksi_or($base,&$tpl)/*{{{*/
  {
    //$base->db->debug = true;
    $ootid = @intval($this->get_var('ootid',-1));
    $otdkid = $this->get_var('otdkid');
    $orkid = $this->get_var('orkid');
    $orrid = $this->get_var('orrid',0);
    $cat_or = $this->get_var('cat_or');
    $berat_badan = $this->get_var('berat_badan');
    $tensi_suhu = $this->get_var('tensi_suhu');
    $program_ok = $this->get_var('program_ok');
    $jenis_anestesi = $this->get_var('jenis_anestesi');
    $riwayat_penyakit = $this->get_var('riwayat_penyakit');
    $spo = $this->get_var('spo');
    $doc_op = $this->get_var('doc_op');

  if($otdkid!='') 
    {
        $sql = "SELECT orjid FROM or_tindakan WHERE otdkid=".$otdkid;
        $orjid = $base->dbGetOne($sql);
  }
  $biaya_odc_dokter = 0;
  $biaya_odc_alkes = 0;
  $penyulit = $this->get_var('penyulit');
  $vpenyulit = 'none';
  if (($ootid > 0) && ($this->get_var('aksi')=='edit'))
    {//data sudah ada ...
        //data tindakan
        $sql = "SELECT b.*,c.orrid,c.log_operasi,a.biaya_odc_dokter,a.biaya_odc_alkes,a.is_cito,a.is_penyulit,a.penyulit,c.berat_badan,c.tensi_suhu,c.program_ok,c.jenis_anestesi,c.riwayat_penyakit,c.spo,c.doc_op FROM or_order_tdk a,or_tindakan b,or_order c WHERE a.otdkid=b.otdkid AND a.ooid=c.ooid AND a.ootid='$ootid'";
        $rsj = $base->dbquery($sql);
        $otdkid = $rsj->fields['otdkid'];
        $orkid = $rsj->fields['orkid'];
        $orjid = $rsj->fields['orjid'];
        $orrid = $rsj->fields['orrid'];
        $cat_or = $rsj->fields['log_operasi'];

        $berat_badan = $rsj->fields['berat_badan'];
    $tensi_suhu = $rsj->fields['tensi_suhu'];
    $program_ok = $rsj->fields['program_ok'];
    $jenis_anestesi = $rsj->fields['jenis_anestesi'];
    $riwayat_penyakit = $rsj->fields['riwayat_penyakit'];
    $spo = $rsj->fields['spo'];        
    $doc_op = $rsj->fields['doc_op'];

        $biaya_odc_dokter = $rsj->fields['biaya_odc_dokter'];
        $biaya_odc_alkes = $rsj->fields['biaya_odc_alkes'];
    if ($rsj->fields['is_cito'] == 't')       {
      $cito1 = 'checked';
      $cito2 = '';
    }
    else
        {
      $cito2 = 'checked';
      $cito1 = '';
    }
      //penyulit
      if ($rsj->fields['is_penyulit'] == 't')
        {
        $penyu2 = 'checked';
        $penyu1 = '';
        $vpenyulit = '';
      }
      else
        {
        $penyu1 = 'checked';
        $penyu2 = '';
        $vpenyulit = 'none';
      }
        $penyulit = $rsj->fields['penyulit'];
  }
  elseif (($ootid > 0))
    {//data sudah ada ...
        $sql = 
        "SELECT b.*,c.orrid,c.log_operasi,a.biaya_odc_dokter,a.biaya_odc_alkes,a.is_cito,a.is_penyulit,a.penyulit 
    FROM or_order_tdk a,or_tindakan b,or_order c 
    WHERE a.otdkid=b.otdkid AND 
        a.ooid=c.ooid AND 
        a.ootid='$ootid'";
        $rsj = $base->dbquery($sql);
    if ($rsj->fields['is_cito'] == 't')
        {
      $cito1 = 'checked';
      $cito2 = '';
    }
    else
        {
      $cito2 = 'checked';
      $cito1 = '';
    }
    if ($rsj->fields['is_penyulit'] == 't')
        {
      $penyu2 = 'checked';
      $penyu1 = '';
      $vpenyulit = '';
    }
    else
        {
      $penyu1 = 'checked';
      $penyu2 = '';
      $vpenyulit = 'none';
    }
    $penyulit = $rsj->fields['penyulit'];
  }
    
    //is_cito
  if ($this->get_var('is_cito') != ''){
    if ($this->get_var('is_cito') == 't') {
      $cito1 = 'checked';
      $cito2 = '';
    }
    else
        {
      $cito2 = 'checked';
      $cito1 = '';
    }
  }
  elseif ($cito1 == '' && $cito2 == '')
    {
    $cito2 = 'checked';
    $cito1 = '';
  }

  //is_penyu
  $asa = $this->get_var('asa');
  if($asa=='' || $asa=='undefined') 
    $asa = 1;
  $ipo = $this->get_var('is_penyulit_op');
  if($ipo=='' || $ipo=='undefined') 
    $ipo = 'f';
  $check_ipo_t = ($ipo=='t') ? 'checked' : '';
  $check_ipo_f = ($ipo=='f') ? 'checked' : '';
    
  if ($this->get_var('is_penyulit') != ''){
    if ($this->get_var('is_penyulit') == 't')
        {
      $penyu2 = 'checked';
      $penyu1 = '';
      $vpenyulit = '';
      $penyulit = $this->get_var('penyulit');
    }
      else
        {
        $penyu1 = 'checked';
        $penyu2 = '';
        $vpenyulit = 'none';
      }
      $check_asa_1 = ($asa==1)?'checked':'';
      $check_asa_2 = ($asa==2)?'checked':'';
      $check_asa_3 = ($asa==3)?'checked':'';
      $check_asa_4 = ($asa==4)?'checked':'';
      $check_asa_5 = ($asa==5)?'checked':'';
  }
  elseif ($penyu2 == '' && $penyu1 == '')
    {
    $penyu1 = 'checked';
    $penyu2 = '';
    $vpenyulit = 'none';
  }
    //hrga kamar
  if ($orrid == 1) //di O.K
    $sql_kamar = "SELECT b.or_price as tarif FROM hotel_class b WHERE b.hcid=10";
  else //di V.K
    $sql_kamar = "SELECT b.vk_price as tarif FROM hotel_class b WHERE b.hcid=10";
  
  $tarif_kamar_odc = $base->dbGetOne($sql_kamar);
  $tpl->Assign(array(
  'VTARIF_DOKTER' => round($biaya_odc_dokter,0),
  'VBIAYA_ALKES'  => round($biaya_odc_alkes,0),
  'BIAYA_ODC'     => round(($biaya_odc_alkes + $biaya_odc_dokter + $tarif_kamar_odc),0),
  'VBIAYA_KAMAR'  => $tarif_kamar_odc,
  'VWAKTUO1'      => $cito1,
  'VWAKTUO2'      => $cito2,
  'VAPENYULIT'    => htmlentities($penyulit),
  'SAPENYULIT'    => $vpenyulit,
  'CHECK_IPO_T'   => $check_ipo_t,
  'CHECK_IPO_F'   => $check_ipo_f,
  'CHECK_ASA_1'   => $check_asa_1,
  'CHECK_ASA_2'   => $check_asa_2,
  'CHECK_ASA_3'   => $check_asa_3,
  'CHECK_ASA_4'   => $check_asa_4,
  'CHECK_ASA_5'   => $check_asa_5,
    ));
    $tpl->Assign(array(
    'VPENYULIT1'    => $penyu1,
    'VPENYULIT2'    => $penyu2,
    ));
  $var_ooid = $this->get_var('ooid', -1);
  
  /*$sqd = "SELECT tgl_operasi FROM or_order WHERE ooid = $var_ooid";
  $rd = $base->dbQuery($sqd);
  */
  #yahya 13 02 2011
  $sqd = "SELECT hcid,tgl_operasi, estimasi_waktu, program_ok FROM or_order WHERE ooid = $var_ooid";
  $rd = $base->dbQuery($sqd);
  $var_hcid = $rd->fields['hcid'];
  $lama_ok = $rd->fields['estimasi_waktu'];
  $detail_tindakan = $rd->fields['program_ok'];

    $regpid = $this->get_var('regpid');
  $periode_date = $this->_get_tanggal_periode_tarif($base,$regpid,$rd->fields['tgl_operasi']);
  
  $var_date = explode(' ', $rd->fields['tgl_operasi']);
  $var_dt = explode('-', $var_date[0]);
  $var_jam = explode(':', $var_date[1]);

  $d = $this->get_var('d', $var_dt[2]);
  if (!$d)  $d=date('d');
  $m = $this->get_var('m', $var_dt[1]);
  if (!$m)  $m=date('m');
  $y = $this->get_var('y', $var_dt[0]);
  if (!$y)  $y=date('Y');
  
    $regpid = $this->get_var('regpid',-1);
    $tgls = "<select name=\"d\" id=\"d\" class=\"textbox\">\r\n".dateparse::get_combo_option_date($d)."</select>&nbsp;-&nbsp;\r\n";
    $tgls .= "<select name=\"m\" id=\"m\" class=\"textbox\">\r\n".dateparse::get_combo_option_month_long($m)."</select>&nbsp;-&nbsp;\r\n";
    $tgls .= "<select name=\"y\" id=\"y\" class=\"textbox\">\r\n".dateparse::get_combo_option_year($y,date('Y')-3,date('Y'))."</select>\r\n";    
  
  $tgls_bl = "<input type=\"d_bl\" name=\"d_bl\" size=\"2\">&nbsp;-&nbsp;";
  $tgls_bl .= "<input type=\"m_bl\" name=\"m_bl\" size=\"2\">&nbsp;-&nbsp;";
  $tgls_bl .= "<input type=\"y_bl\" name=\"y_bl\" size=\"4\">&nbsp; dd-mm-yyyy&nbsp;-&nbsp; ";
  
    //utk dokter
    $sql = "SELECT a.nama AS dokter,a.pid FROM list_dokter a";
    $sqlb= "SELECT a.nama AS dokter,a.pid FROM list_dokter_perawat a";
    
    $sqlbaru= "SELECT a.nama AS dokter,a.pid FROM list_dokter_perawat_ok a";

    $doc1=$this->get_var('doc1');
  if (!$doc1) 
    $doc1=$base->dbGetOne("SELECT doctor_id FROM regpatient WHERE regpid=$regpid");           
  $rs1 = $base->dbquery($sql);
      
  $inDokKep = 'IN';
  $didDokKep = $base->dbGetOne("SELECT did FROM or_dokter_configs WHERE odcid = 1");
  if(!$didDokKep) 
    {
    $didDokKep = 0;
    $inDokKep = 'NOT IN';
  }
  $sqlDokKep = $sql . " , doctor_dept b WHERE a.empid = b.empid AND b.did $inDokKep (".$didDokKep.") GROUP BY a.pid, a.nama ORDER BY UPPER(a.nama)";
  $rs2 = $base->dbquery($sqlDokKep);
  
  $inAnas = 'IN';
  $didAnas = $base->dbGetOne("SELECT did FROM or_dokter_configs WHERE odcid = 2");
  if(!$didAnas) 
    {
    $didAnas = 0;
    $inAnas = 'NOT IN';
  }
  $sqlAnas = $sql . " , doctor_dept b WHERE a.empid = b.empid AND b.did $inAnas (".$didAnas.") GROUP BY a.pid, a.nama ORDER BY UPPER(a.nama)";
  $rsa = $base->dbquery($sqlAnas);
  $rst = $base->dbquery($sql);
  $rs_ref = $base->dbquery($sql);
    $in2a = 'IN';
  $did2a = $base->dbGetOne("SELECT did FROM or_dokter_configs WHERE odcid = 3");
  if(!$did2a) 
    {
    $did2a = 0;
    $in2a = 'NOT IN';
  }
  // $sqlb2a = $sqlb . " , doctor_dept b WHERE a.empid = b.empid AND b.did $in2a (".$did2a.") GROUP BY a.pid, a.nama ORDER BY UPPER(a.nama)";
  $sqlb2a = $sqlbaru . " WHERE a.is_nurse='t' ORDER BY UPPER(a.nama)";
  $rs2a = $base->dbquery($sqlb2a);    
  
  $in2b = 'IN';
  $did2b = $base->dbGetOne("SELECT did FROM or_dokter_configs WHERE odcid = 4");
  if(!$did2b) 
    {
    $did2b = 0;
    $in2b = 'NOT IN';
  }
  $sqlb2b = $sqlbaru . " , doctor_dept b WHERE a.empid = b.empid AND a.is_nurse ='t' AND b.did $in2b (".$did2b.") GROUP BY a.pid, a.nama ORDER BY UPPER(a.nama)";
  $rs2b = $base->dbquery($sqlb2b);    
  
  $inRes = 'IN';
  $didRes = $base->dbGetOne("SELECT did FROM or_dokter_configs WHERE odcid = 5");
  if(!$didRes) 
    {
    $didRes = 0;
    $inRes = 'NOT IN';
  }
  $sqlbRes = $sqlb . " , doctor_dept b WHERE a.empid = b.empid AND b.did $inRes (".$didRes.") GROUP BY a.pid, a.nama ORDER BY UPPER(a.nama)";
  $rsRes = $base->dbquery($sqlbRes);
  
  $in6 = 'IN';
  $did6 = $base->dbGetOne("SELECT did FROM or_dokter_configs WHERE odcid = 6");
  if(!$did6) 
    {
    $did6 = 0;
    $in6 = 'NOT IN';
  }
  $sqlb6 = $sqlb . " , doctor_dept b WHERE a.empid = b.empid AND b.did $in6 (".$did6.") GROUP BY a.pid, a.nama ORDER BY UPPER(a.nama)";
  $rs_6 = $base->dbquery($sqlb6);
  
  $in7 = 'IN';
  $did7 = $base->dbGetOne("SELECT did FROM or_dokter_configs WHERE odcid = 7");
  if(!$did7) 
    {
    $did7 = 0;
    $in7 = 'NOT IN';
  }
  $sqlb7 = $sqlb . " , doctor_dept b WHERE a.empid = b.empid AND b.did $in7 (".$did7.") GROUP BY a.pid, a.nama ORDER BY UPPER(a.nama)";
  $rs_7 = $base->dbquery($sqlb7);
  
  $in8 = 'IN';
  $did8 = $base->dbGetOne("SELECT did FROM or_dokter_configs WHERE odcid = 8");
  if(!$did8) 
    {
    $did8 = 0;
    $in8 = 'NOT IN';
  }
  $sqlb8 = $sqlb . " , doctor_dept b WHERE a.empid = b.empid AND b.did $in8 (".$did8.") GROUP BY a.pid, a.nama ORDER BY UPPER(a.nama)";
  $rs_8 = $base->dbquery($sqlb8);
  
  $in9 = 'IN';
  $did9 = $base->dbGetOne("SELECT did FROM or_dokter_configs WHERE odcid = 9");
  if(!$did9) 
    {
    $did9 = 0;
    $in9 = 'NOT IN';
  }
  $sqlb9 = $sqlb . " , doctor_dept b WHERE a.empid = b.empid AND b.did $in9 (".$did9.") GROUP BY a.pid, a.nama ORDER BY UPPER(a.nama)";
  $rs_9 = $base->dbquery($sqlb9);
  
  $in10 = 'IN';
  $did10 = $base->dbGetOne("SELECT did FROM or_dokter_configs WHERE odcid = 10");
  if(!$did10) 
    {
    $did10 = 0;
    $in10 = 'NOT IN';
  }
  // $sqlb10 = $sqlb . " , doctor_dept b WHERE a.empid = b.empid AND b.did $in10 (".$did10.") GROUP BY a.pid, a.nama ORDER BY UPPER(a.nama)";
  #$sqlb10 = $sqlb . " WHERE a.is_nurse='t' ORDER BY UPPER(a.nama)";
  $sqlb10 = $sqlb . " , doctor_dept b
        WHERE a.empid = b.empid AND b.did IN (SELECT did FROM department WHERE dept_code IN ('mata', 'mata_sore', 'OK')) AND a.is_nurse = 't'
        GROUP BY a.pid, a.nama ORDER BY UPPER(a.nama)";
  $rs_10 = $base->dbquery($sqlb10);

  $in11 = 'IN';
  $did11 = $base->dbGetOne("SELECT did FROM or_dokter_configs WHERE odcid = 11");
  if(!$did11) 
    {
    $did11 = 0;
    $in11 = 'NOT IN';
  }
  $sqlb11 = $sqlb . " , doctor_dept b
        WHERE a.empid = b.empid AND b.did IN (SELECT did FROM department WHERE dept_code IN ('mata', 'mata_sore', 'OK')) AND a.is_nurse = 't'
        GROUP BY a.pid, a.nama ORDER BY UPPER(a.nama)";
  $rs_11 = $base->dbquery($sqlb11);

  $in12 = 'IN';
  $did12 = $base->dbGetOne("SELECT did FROM or_dokter_configs WHERE odcid = 12");
  if(!$did12) 
    {
    $did12 = 0;
    $in12 = 'NOT IN';
  }
  $sqlb12 = $sqlb . " , doctor_dept b
        WHERE a.empid = b.empid AND b.did IN (SELECT did FROM department WHERE dept_code IN ('mata', 'mata_sore', 'OK')) AND a.is_nurse = 't'
        GROUP BY a.pid, a.nama ORDER BY UPPER(a.nama)";
  $rs_12 = $base->dbquery($sqlb12);

  //utk ruang
  $sql = "SELECT room_name,orrid FROM or_room ORDER BY orrid";
  $rs4 = $base->dbquery($sql);
  //utk kategori    
  $sql = "SELECT kategori,orkid FROM or_kategori ORDER BY orkid";
  $rs5 = $base->dbquery($sql);
  
  $podc = '';   
    $def_hcid = $this->get_patient_default_hcid($base,$regpid); 
    $add_hcid = "UNION SELECT class_name,hcid FROM hotel_class WHERE hcid=$def_hcid"; 
  
  $sql_x = "  SELECT a.class_name,a.hcid
        FROM   hotel_class a, hotel_room c, hotel_bed d, regpatient b
        WHERE  a.hcid=c.hcid AND c.hrid=d.hrid AND d.hbid=b.current_bed_nr
             AND b.regpid = $regpid 
        $add_hcid";

  //icep 23-05-2014
    //jika dia kelas bayi (hcid=46) maka, kelas bayi nya tidak di tampilkan karena di GF kelas bayi ikut ke kelas ibunyg
    $cek_hcid = $base->db->GetOne("SELECT a.hcid FROM   hotel_class a, hotel_room c, hotel_bed d, regpatient b
                    WHERE  a.hcid=c.hcid AND c.hrid=d.hrid AND d.hbid=b.current_bed_nr  AND b.regpid = ".$regpid);
    if($cek_hcid=='46'){
         $sql_x = "SELECT class_name,hcid FROM hotel_class WHERE hcid=".$def_hcid;      
    }
    //end icep
    
  $rs_x  = $base->dbQuery($sql_x);        
  $hcid__ = $rs_x->fields['hcid'];
    
  #yahya 13 02 2011
  if($this->get_var('aksi')!='')
  {
    $hcid__ = $var_hcid;
    $sql_y = "SELECT class_name,hcid FROM hotel_class WHERE hcid = $var_hcid";  
    $rs_y  = $base->dbQuery($sql_y);        
  
    $hcid_=$rs_y->fields['class_name'];
  }
  else
  {
    $hcid__ = $rs_x->fields['hcid'];
    $hcid_ = $rs_x->getMenu2('hcid',$def_hcid , true,false, 0, 'class=textbox');
    
  }
      
  //utk jenis
  if($this->get_var('aksi')!='')
    {
      $sql = "SELECT nama, orjid FROM or_jenis WHERE is_active='t' ORDER BY orjid";
    $rs6 = $base->dbquery($sql);
    $tpl->defineDynamicBlock('jenis');
      while(!$rs6->EOF)
        {         
      if($this->get_var('orjid')==$rs6->fields['orjid'])
        $slct ="<input type=\"radio\" name=\"orjid\" value=\"".$rs6->fields['orjid']."\" onClick=\"return cek_tdk(this.value);\" checked > ".$rs6->fields['nama'];
      else
        $slct ="<input type=\"radio\" name=\"orjid\" id=\"orjid\"value=\"".$rs6->fields['orjid']."\" onClick=\"return cek_tdk(this.value);\" > ".$rs6->fields['nama'];
      $tpl->assignDynamic('jenis',array(
      'VJENIS' => $slct,
      ));
      $tpl->parseConcatDynamic('jenis');
      $rs6->moveNext();
    }
  }
    
    // untuk kamar OK
    if($this->get_var('aksi')!='')
    {
        $sql="SELECT a.*,a.jam_lebih,b.pid,
        (SELECT c.room_name FROM or_room c WHERE c.orrid=a.orrid) AS room,
        (SELECT d.class_name FROM hotel_class d WHERE d.hcid=a.hcid) AS class,
        (SELECT e.tdkname FROM or_tindakan e WHERE e.otdkid=a.otdkid) AS tindakan
        FROM or_order a,regpatient b WHERE a.regpid=b.regpid AND a.ooid=".$this->get_var('ooid');   
        $rs = $base->dbquery($sql);
        $room_ok = $rs->fields['room'];
        $tpl->assign(array(
        'OR_ROOM' => $base->getLang('Kamar Operasi'),
        'VOR_ROOM' => $room_ok,
        ));
    }
    // cek tarif ruangan apakah sudah ada atau belum
    if($this->get_var('ooid')!="")
    {         
        $sql = 
        "SELECT a.or_type,a.use_type,a.orrid,a.hcid,b.fgid,b.ifirm_id, a.jam_lebih , a.rp_lebih
        FROM or_order a, regpatient b 
        WHERE a.regpid=b.regpid 
        AND a.regpid=$regpid AND ooid=".$this->get_var('ooid');       
        $type = $base->dbQuery($sql);
        $hcid      = $type->fields['hcid'];
        $or_type   = $type->fields['or_type'];
        $use_type  = $type->fields['use_type'];
        $orrid     = $type->fields['orrid'];
        $jam_lebih = $type->fields['jam_lebih'];
        $ifirm_id  = $type->fields['ifirm_id'];
        
        if(!$ifirm_id){
            $fgid = "1";
            $sdh_ada_tarif = $base->GetLang("Sudah ada tarif group standar");
            $sdh_ada_tarif_std = $base->GetLang("Sudah ada tarif group standar");
            $blm_ada_tarif = $base->GetLang("Belum ada tarif group standar");
        }else{
            $fgid = $base->dbGetone("select b.fgid FROM insurance_firm b WHERE b.ifirm_id='$ifirm_id'");
            $namaperusahaan = $base->dbGetone("select b.ifirm_name FROM insurance_firm b WHERE b.ifirm_id='$ifirm_id'");
            $sdh_ada_tarif = $base->GetLang("Sudah ada tarif group perusahaan")." ".$namaperusahaan;
            $sdh_ada_tarif_std = $base->GetLang("Sudah ada tarif group standar");
            $blm_ada_tarif = $base->GetLang("Belum ada tarif group perusahaan")." ".$namaperusahaan." ".$base->GetLang("dan tarif group standar");
        }
                  
        if($hcid=="") $hcid=0; //pake class outpatient

        if($or_type!="" && $use_type!="" && $hcid!="" && $fgid!="")
        {
            $sql = "SELECT (
            CASE WHEN (b.use_type=1 AND b.jam_lebih=0) THEN a.elektif_price
            WHEN (b.use_type=1 AND b.jam_lebih>0) THEN ((a.elektif_price)+(a.elektif_price_extra*b.jam_lebih))
            WHEN (b.use_type=2 AND b.jam_lebih=0) THEN a.off_price
            WHEN (b.use_type=2 AND b.jam_lebih>0) THEN (a.off_price)+(a.off_price_extra*b.jam_lebih)
            WHEN (b.use_type=3 AND b.jam_lebih=0) THEN a.emergency_price                                  
            ELSE
            (a.emergency_price)+(a.emergency_price_extra*b.jam_lebih)
            END
            ) AS tarif_kamar FROM or_room_tarif a, or_order b 
            WHERE 
            a.hcid=b.hcid AND 
            a.orrid=b.orrid AND 
            a.or_type=b.or_type AND 
            a.hcid=".$hcid." AND 
            a.orrid=".$orrid." AND 
            a.or_type=".$or_type."";
            $tarif_kamar = $base->dbgetOne($sql);
            if($tarif_kamar=="")
            {
                $tpl->assign(array(
                'NOTES_ROOM' => $base->getLang('Catatan'),
                'VNOTES_ROOM' => "<font color=\"red\" face=\"verdana\" >".$base->getLang('Belum ada tarif untuk kamar')."</font>",
                ));
            }
            else
            {
                $tpl->assign(array(
                'NOTES_ROOM' => $base->getLang('Catatan'),
                'VNOTES_ROOM' => "<font face=\"verdana\" color=\"blue\" >".$base->getLang('Sudah ada tarif untuk kamar')."</font>",
                ));
            }
        }
        else
        {
            $tpl->assign(array(
            'NOTES_ROOM' => $base->getLang('Catatan'),
            'VNOTES_ROOM' => "<font color=\"red\" face=\"verdana\" >".$base->getLang('Data untuk ruangan belum di isi lengkap, mohon periksa kembali')."</font>",
            ));
        }
    }
    
     
  //utk tindakan
  if (!$orkid) $orkid=$rs5->fields['orkid'];
  if (!$this->get_var('orjid')) 
    {
        $tpl->assign('ORJID', '');
  }
  else
      $tpl->assign('ORJID', $this->get_var('orjid'));
    
    if ($this->get_var('orjid')!="")
    {     
        $tpl->assign('DISP', '');
        $tpl->defineDynamicBlock('tdk');
    
        // $sql = "SELECT a.tdkname AS nama ,a.otdkid
        // FROM   or_tindakan a, or_jenis b, poly_tdk_list c 
        // WHERE  a.orjid=b.orjid AND a.ptiid = c.ptiid AND c.ptsid IN (174,175,176,177,178,179,303,307)
          // AND a.orjid=".$this->get_var('orjid')."
        // ORDER BY LOWER(a.tdkname),nama";
         
    $sql = "SELECT a.tdkname AS nama ,a.otdkid
        FROM   or_tindakan a, or_jenis b
        WHERE  a.orjid=b.orjid 
          AND a.orjid=".$this->get_var('orjid')." AND a.is_active='t'
          AND b.is_active ='t'
        ORDER BY LOWER(a.tdkname),nama";
        $rs7 = $base->dbquery($sql);   
    
      $jml = $base->dbGetOne("SELECT count(a.otdkid) AS jml FROM or_tindakan a, or_jenis b WHERE a.orjid=b.orjid AND a.orkid=".$orkid." AND a.orjid=".$this->get_var('orjid'));
      $tpl->assign('VROW',$jml);
      if($rs7->EOF){
        $tpl->assign('tdk','');
        $tpl->assign('VROW','0');
      }
      $no=0;  
        
        //cek config operasi erik
        $config = $base->dbGetone("SELECT data FROM configs_rs a where a.confname = 'operasi_tanpa_standarisasi'");
                        
      while(!$rs7->EOF)
        {
            /*//pengecekan jadulnya :p
          // ngecek apakah sudah ada tarif dokter
            $sql = "SELECT tarif_dokter 
            FROM or_tarif_standard 
            WHERE otdkid=".$rs7->fields['otdkid']." 
            AND hcid=$hcid  AND ttid IS NOT NULL";
        if($this->get_var('doc_ref')!="")
            {             
          $sql2 = "SELECT ttid FROM person WHERE pid=".$this->get_var('doc_ref');
          $doc_ref_ttid = $base->dbGetOne($sql2);               
          $sql3 = $sql."  AND fgid=$fgid AND ttid=". $doc_ref_ttid;
          $rs_rf = $base->dbGetOne($sql3);
                //cek rs_rf standar jika fgid bukan 1 erik
                $rs_rf1 = "";
                if(($fgid!=1)&&($config=='f')){
                    $sql31 = $sql."  AND fgid=1 AND ttid=". $doc_ref_ttid;
              $rs_rf1 = $base->dbGetOne($sql31);
                }
        }
                                        
        if($_SESSION['docterpembantu']!="")
            {             
          $jml  = count($_SESSION['docterpembantu']);               
          $msg3 = $base->getLang('untuk dokter kepala dengan nama:');             
          $msg4 = "";
                $msg41 = "";
          $i = 1;
          foreach($_SESSION['docterpembantu'] AS $x => $y)
                {
            $last_index = $i;
            $i++;
          }           
          $i=1;
          foreach($_SESSION['docterpembantu'] AS $row => $data)
                {
            $sql1  = "SELECT ttid,name_real FROM person WHERE pid=".$data;
            $doc2_ttid = $base->dbQuery($sql1);               
            $sql4  = $sql." AND fgid=$fgid AND ttid=". $doc2_ttid->fields['ttid'] ." ";
            $rs_dr = $base->dbGetOne($sql4);
            if($rs_dr=="")
              if($i==$last_index)
                $msg4.=  $doc2_ttid->fields['name_real'];
              else
                $msg4.=  $doc2_ttid->fields['name_real'].", ";
                            
                    //cek rs_rf standar jika fgid bukan 1 erik
                    if(($fgid!=1)&&($config=='f')){
                        $sql41  = $sql." AND fgid=1 AND ttid=". $doc2_ttid->fields['ttid'] ." ";
                $rs_dr1 = $base->dbGetOne($sql41);
                if($rs_dr1=="")
                  if($i==$last_index)
                    $msg41.=  $doc2_ttid->fields['name_real'];
                  else
                    $msg41.=  $doc2_ttid->fields['name_real'].", ";
                    }
            $i++;
          }
        }             
        if($this->get_var('doc_ref')!="")
            {
          if($rs_rf=="")
                {       
                    //cek rs_rf standar jika fgid bukan 1 erik
                    if(($fgid!=1)&&($config=='f')){                                              
                        if($rs_rf1=="")
                        {
                            $ket = $blm_ada_tarif." ".$base->getLang('untuk dokter perujuk');
                    $chk = "disabled";  
                        }
                        else
                        {
                            if($this->get_var('doc_ref')!="" || $_SESSION['docterpembantu']!="")
                      $ket = "<font face=\"verdana\" color=\"red\">".$sdh_ada_tarif_std."</font>";
                    else
                      $ket = "<font face=\"verdana\" color=\"red\">".$sdh_ada_tarif_std."</font>";
                    $chk = "";
                        }                            
                    }else{
                        $ket = $blm_ada_tarif." ".$base->getLang('untuk dokter perujuk');
                $chk = "disabled";  
                                            
                    }
                    
          }
          else
          {
            if($this->get_var('doc_ref')!="" || $_SESSION['docterpembantu']!="")
              $ket = "<font face=\"verdana\" color=\"red\">".$sdh_ada_tarif."</font>";
            else
              $ket = "<font face=\"verdana\" color=\"red\">".$sdh_ada_tarif."</font>";
            $chk = "";
          }
        }
        elseif($_SESSION['docterpembantu']!="")
        {
          if($msg4!=""){
                    //cek rs_rf standar jika fgid bukan 1 erik
                    if(($fgid!=1)&&($config=='f')){  
                        if($msg41!=""){
                            $ket = $blm_ada_tarif." ". $msg3 ." ". $msg41;
                    $chk = "disabled";
                        }else{
                            if($this->get_var('doc_ref')!="" || $_SESSION['docterpembantu']!="")
                      $ket = "<font face=\"verdana\" color=\"red\">".$sdh_ada_tarif_std."</font>";
                    else
                      $ket = "<font face=\"verdana\" color=\"red\">".$sdh_ada_tarif_std."</font>";
                    $chk = "";
                        }
            }else{
                $ket = $blm_ada_tarif." ". $msg3 ." ". $msg4;
                $chk = "disabled";
            }
          }
          else
          {
            if($this->get_var('doc_ref')!="" || $_SESSION['docterpembantu']!="")
              $ket = "<font face=\"verdana\" color=\"red\">".$sdh_ada_tarif."</font>";
            else
              $ket = "<font face=\"verdana\" color=\"red\">".$sdh_ada_tarif."</font>";
            $chk = "";
          }
        }
        elseif( $this->get_var('doc_ref')!="" && $_SESSION['docterpembantu']!="" )
            {
          if($rs_rf=="" && $msg4!="")
                {
            //cek rs_rf standar jika fgid bukan 1 erik
                    if(($fgid!=1)&&($config=='f')){
                        if($rs_rf1=="" && $msg41!="")
                        {
                            $ket = $blm_ada_tarif." ". $base->getLang('untuk dokter perujuk') . " ".$base->getLang('dan')." ". $msg3 ." ".$msg41;
                    $chk = "disabled";
                        }else{
                            if($this->get_var('doc_ref')!="" || $_SESSION['docterpembantu']!="")
                      $ket = "<font face=\"verdana\" color=\"red\">".$sdh_ada_tarif_std."</font>";
                    else
                      $ket = "<font face=\"verdana\" color=\"red\">".$sdh_ada_tarif_std."</font>";
                    $chk = "";
                        }
                    }else{
                        $ket = $blm_ada_tarif." ". $base->getLang('untuk dokter perujuk') . " ".$base->getLang('dan')." ". $msg3 ." ".$msg4;
                $chk = "disabled";
            }
          }
          else
          {
            if($this->get_var('doc_ref')!="" || $_SESSION['docterpembantu']!="")
              $ket = "<font face=\"verdana\" color=\"red\">".$sdh_ada_tarif."</font>";
            else
              $ket = "<font face=\"verdana\" color=\"red\">".$sdh_ada_tarif."</font>";
            $chk = "";
          }
        }
        else
        {
          if($this->get_var('doc_ref')!="" || $_SESSION['docterpembantu']!="")
            $ket = "<font face=\"verdana\" color=\"red\">".$sdh_ada_tarif."</font>";
          else
            $ket = "<font face=\"verdana\" color=\"red\">".$sdh_ada_tarif."</font>";
          $chk = "";
        }
            //end jadul */
            
            //sql tarifnya dan cek tarifnya
            $sql = 
            "SELECT (COALESCE(d.cost_dr, 0) + COALESCE(d.sales_rs, 0)) as tarif_dokter,
                    (COALESCE(d.cost_dr_alat, 0) + COALESCE(d.sales_rs_alat, 0)) as tarif_alat,
                    COALESCE(d.tarif_kamar, 0) as tarif_kamar
            FROM or_tarif_standard d
            WHERE d.otdkid=".$rs7->fields['otdkid']." AND d.hcid=$hcid AND ttid IS NOT NULL";
            
            if($_SESSION['docterpembantu']!="")
            {             
          $jml  = count($_SESSION['docterpembantu']);               
          $msg3 = $base->getLang('untuk dokter kepala dengan nama:');             
          $msg4 = "";
                $msg41 = "";
          $i = 1;
          foreach($_SESSION['docterpembantu'] AS $x => $y)
                {
            $last_index = $i;
            $i++;
          }           
          $i=1;
          foreach($_SESSION['docterpembantu'] AS $row => $data)
                {
                  
            $sql1  = "SELECT ttid,name_real FROM person WHERE pid=".$data;
            $doc2_ttid = $base->dbQuery($sql1);  
                                
            $sql4  = $sql." AND fgid=$fgid AND ttid=". $doc2_ttid->fields['ttid'] ." ";
          $sql4 = $sql4." AND periode_start <= '".$periode_date."' AND is_active ='t' AND 
                    (COALESCE(d.cost_dr, 0) + COALESCE(d.sales_rs, 0)) > 0 
                ORDER BY periode_start DESC 
                LIMIT 1";
            #echo '<pre>'.$sql4 . '</pre><hr>';
            $rs_dr = $base->dbQuery($sql4);           
            if(($rs_dr->fields['tarif_dokter']==0)||($rs_dr->fields['tarif_dokter']==NULL)) {
              if($i==$last_index)
                $msg4.=  $doc2_ttid->fields['name_real'];
              else
                $msg4.=  $doc2_ttid->fields['name_real'].", ";
            }
                            
                    //cek rs_rf standar jika fgid bukan 1 erik
                    if(($fgid!=1)&&($config=='f')){
                        $sql41  = $sql." AND fgid=1 AND ttid=". $doc2_ttid->fields['ttid'] ." ";
      $sql41 = $sql41." AND periode_start <= '".$periode_date."' AND is_active ='t' AND (COALESCE(d.cost_dr, 0) + COALESCE(d.sales_rs, 0)) > 0 
                  ORDER BY periode_start DESC 
                  LIMIT 1";
                $rs_dr1 = $base->dbQuery($sql41);
                if(($rs_dr1->fields['tarif_dokter']==0)||($rs_dr1->fields['tarif_dokter']==NULL))
                  if($i==$last_index)
                    $msg41.=  $doc2_ttid->fields['name_real'];
                  else
                    $msg41.=  $doc2_ttid->fields['name_real'].", ";
                    }
            $i++;
          }
        }   
           
           
            //visualisasi disable tarifnya
            if($this->get_var('doc_ref')!="")
            {
          if($rs_rf=="")
                {       
                    
                    //cek rs_rf standar jika fgid bukan 1 erik
                    if(($fgid!=1)&&($config=='f')){                                              
                        if($rs_rf1=="")
                        {
                            $ket = $blm_ada_tarif." ".$base->getLang('untuk dokter perujuk');
                    $chk = "disabled";  
                        }
                        else
                        {
                            if($this->get_var('doc_ref')!="" || $_SESSION['docterpembantu']!="")
                      $ket = "<font face=\"verdana\" color=\"red\">".$sdh_ada_tarif_std."</font>";
                    else
                      $ket = "<font face=\"verdana\" color=\"red\">".$sdh_ada_tarif_std."</font>";
                    $chk = "";
                        }                            
                    }else{
                        $ket = $blm_ada_tarif." ".$base->getLang('untuk dokter perujuk');
                $chk = "disabled";  
                                            
                    }
                    
          }
          else
          {
            if($this->get_var('doc_ref')!="" || $_SESSION['docterpembantu']!="")
              $ket = "<font face=\"verdana\" color=\"red\">".$sdh_ada_tarif."</font>";
            else
              $ket = "<font face=\"verdana\" color=\"red\">".$sdh_ada_tarif."</font>";
            $chk = "";
          }
        }
        elseif($_SESSION['docterpembantu']!="")
        {           
          if($msg4!=""){
              //cek rs_rf standar jika fgid bukan 1 erik
              if(($fgid!=1)&&($config=='f')){  
                  if($msg41!=""){                     
                      $ket = $blm_ada_tarif." ". $msg3 ." ". $msg41;
                      $chk = "disabled";
                  } else {
                      if($this->get_var('doc_ref')!="" || $_SESSION['docterpembantu']!="")
                        $ket = "<font face=\"verdana\" color=\"red\">".$sdh_ada_tarif_std."</font>";
                      else
                        $ket = "<font face=\"verdana\" color=\"red\">".$sdh_ada_tarif_std."</font>";
                      $chk = "";
                  }
              }else{
                  #############################################
                  $ket = $blm_ada_tarif." ". $msg3 ." ". $msg4;
                  $chk = "disabled";
              }
          }
          else
          {                       
            if($this->get_var('doc_ref')!="" || $_SESSION['docterpembantu']!="")
              $ket = "<font face=\"verdana\" color=\"red\">".$sdh_ada_tarif.". </font>";
            else
              $ket = "<font face=\"verdana\" color=\"red\">".$sdh_ada_tarif.". </font>";
            $chk = "";
            
            # ot room dan alat
            if($rs_dr->fields['tarif_alat'] == 0) {
              $ket .= $base->getLang('Belum ada tarif alat ok.');
            }
            
            if($rs_dr->fields['tarif_kamar'] == 0) {
              $ket .= $base->getLang('Belum ada tarif kamar ok.');
            }           
          }
        }
        elseif( $this->get_var('doc_ref')!="" && $_SESSION['docterpembantu']!="" )
            {
          if($rs_rf=="" && $msg4!="")
                {
            //cek rs_rf standar jika fgid bukan 1 erik
                    if(($fgid!=1)&&($config=='f')){
                        if($rs_rf1=="" && $msg41!="")
                        {
                            $ket = $blm_ada_tarif." ". $base->getLang('untuk dokter perujuk') . " ".$base->getLang('dan')." ". $msg3 ." ".$msg41;
                    $chk = "disabled";
                        }else{
                            if($this->get_var('doc_ref')!="" || $_SESSION['docterpembantu']!="")
                      $ket = "<font face=\"verdana\" color=\"red\">".$sdh_ada_tarif_std."</font>";
                    else
                      $ket = "<font face=\"verdana\" color=\"red\">".$sdh_ada_tarif_std."</font>";
                    $chk = "";
                        }
                    }else{
                        $ket = $blm_ada_tarif." ". $base->getLang('untuk dokter perujuk') . " ".$base->getLang('dan')." ". $msg3 ." ".$msg4;
                $chk = "disabled";
            }
          }
          else
          {
            if($this->get_var('doc_ref')!="" || $_SESSION['docterpembantu']!="")
              $ket = "<font face=\"verdana\" color=\"red\">".$sdh_ada_tarif."</font>";
            else
              $ket = "<font face=\"verdana\" color=\"red\">".$sdh_ada_tarif."</font>";
            $chk = "";
          }
        }
        else
        {
          if($this->get_var('doc_ref')!="" || $_SESSION['docterpembantu']!="")
            $ket = "<font face=\"verdana\" color=\"red\">".$sdh_ada_tarif."</font>";
          else
            $ket = "<font face=\"verdana\" color=\"red\">".$sdh_ada_tarif."</font>";
          $chk = "";
        }
            //end ceking */
            
        $tpl->assignDynamic('tdk',array(
        'VTDK' => "<input type=\"radio\" name=\"otdkid\" id=\"otdkid[$no]\" value=\"".$rs7->fields['otdkid']."\" $chk > ".$rs7->fields['nama'], 
            'KET'  => $ket,
            'POT'   => "<input type=\"hidden\" name=\"temp_otdkid[".$rs7->fields['otdkid']."]\" value=\"".$no."\"><input type=\"input\" style=\"text-align:right;width:50px;display:none\" name=\"discount[$no]\" id=\"discount[$no]\" value=\"100\" $chk> ", 
        ));
        $tpl->parseConcatDynamic('tdk');
        $rs7->moveNext();
        $no++;
      }//endd while
  }
  else
    {
    $tpl->assign('VROW','0');
    $tpl->assign('DISP', 'none');
    }
  //utk kelas
  if (!$otdkid){
     $sql = "SELECT a.class_name,a.hcid FROM hotel_class a WHERE a.hcid=-1";
  }
  else
  {
    // ngecek insurance_exception
    $ifirm_id = $base->dbGetOne("select ifirm_id from regpatient where regpid='$regpid'");
    if($ifirm_id!="" && !isset($this->P['submit']) && $this->Q['aksi']=="ganti_tindakan")
        {
      $bphid = 9;
      $excepted = $base->dbGetOne("SELECT ieid FROM insurance_exception WHERE bphid=$bphid AND ifirm_id=$ifirm_id AND service_id=$otdkid");
      if($excepted!="")
            {
        $tdkname = $base->dbGetOne("SELECT tdkname FROM or_tindakan where otdkid='$otdkid'");
        echo "<script language='javascript'>window.alert('".$base->getLang('Biaya operasi')." \"".$tdkname."\" ".$base->getLang('tidak dijamin oleh Perusahaan/Asuransi')."');</script>";
      }           
    }
    $sql = "SELECT a.class_name,a.hcid FROM hotel_class a,or_tarif_standard b WHERE a.is_temp_closed='f' AND a.hcid=b.hcid AND b.otdkid=$otdkid ORDER BY a.hcid";
  }
    $rs3 = $base->dbquery($sql);
    //utk alat
    $sql = "SELECT longname,eqid FROM equipment ORDER BY eqid";
    $rst1 = $base->dbquery($sql);
    //utk kelas alat
    $eqid=@intval($this->get_var('eqid'));
    $sql = "SELECT a.class_name,c.etid FROM hotel_class a,equipment b, equipment_tarif c WHERE a.hcid=c.hcid AND c.eqid='$eqid' AND c.eqid=b.eqid  AND c.tarif_khusus !='0' ORDER BY a.hcid";
    $rst2 = $base->dbquery($sql);
  
  //Check ODC atau Bukan
  $dept_odc= $base->dbGetOne("SELECT current_dept_nr FROM regpatient WHERE regpid=$regpid");
  $is_odc=$base->dbGetOne("SELECT dept_code FROM department WHERE did=$dept_odc");
  if($is_odc=="odc")
    {
    $podc="<table width=\"95%\" border=1><tr><td bgcolor=#FFA4A4 height=\"50\" align=\"center\">".$base->getLang('Pasien ini Teregistrasi Sebagai Pasien <b>One Day Care (ODC)</b><br><br>Harap Diisi Harga Jasa Dokter Operator dan Biaya Alkes (Disamping Kanan)')."</td></tr></table>";
  }
  else 
    {
    $podc="<table width=\"90%\" border=1><tr><td bgcolor=#FFCC00 height=\"50\" align=\"center\"><b>".$base->getLang('Pasien Rawat Inap Biasa')."</b></td></tr></table>";
  }
    
  $sql_or_type = "SELECT ortype_name, otid FROM or_type ORDER BY urutan";
  $rs_or_type  = $base->dbQuery($sql_or_type);
  $or_type     = $rs_or_type->getMenu2('or_type', $this->get_var('or_type', $type->fields['or_type']), true, false, 0, 'id="or_type" ');

  $sql_doc_op = "SELECT a.nama AS dokter,a.pid FROM list_dokter a , doctor_dept b WHERE a.empid = b.empid AND b.did NOT IN (0) GROUP BY a.pid, a.nama ORDER BY UPPER(a.nama)";
  $rs_doc_op  = $base->dbQuery($sql_doc_op);
  $doc_op     = $rs_doc_op->getMenu2('doc_op', $doc_op, true, false, 0, 'id="doc_op"');
      
    $value[1]=$base->getLang('Efektif');
    $value[2]=$base->getLang('Luar Jam Kerja');
    $value[3]=$base->getLang('CITO');
    if($this->get_var('aksi')=='')
    {
        $use_type = "<select name='use_type' class='textbox' >";
        $use_type.="<option value='' selected ></option>";        
        $i=1;
        for($i==1;$i<=3;$i++)
        {       
            if($i==$type->fields['use_type'])
                $use_type.="<option value=".$i." selected >".$value[$i]."</option>";
            else
                $use_type.="<option value=".$i." >".$value[$i]."</option>";           
        }
        $use_type .="</select>";          
    }
    else
    {
        $i=1;
        for($i==1;$i<=3;$i++)
        {       
            if($type->fields['use_type']=='')
            {
                $use_type="<font face=\"verdana\" color='red' >".$base->getLang('Belum dipilih')."</font>";
            }
            else
            {
                if($i==$type->fields['use_type'])                                           
                    $use_type.=$value[$i];
            }           
        }
    }
  
  $use_type     = "";
  $sql_use_type = "SELECT UPPER(utname), utid FROM use_type ORDER BY utname ASC";
  $rs_use_type  = $base->dbQuery($sql_use_type);
  $use_type     = $rs_use_type->getMenu2('use_type', $this->get_var('use_type', $type->fields['use_type']), true, false, 0, 'id="use_type" class="textbox"');
  //recovery room permintaan pak dede untuk pengembangan 
  $sql_roomrr = "SELECT room_name,obrid FROM ob_room WHERE type = 3"  ;
  $rs_roomrr = $base->dbquery($sql_roomrr);
  $crs_roomrr   = $rs_roomrr->getMenu2('roomrr', $this->get_var('roomrr'), true, false, 0, 'id="roomrr" class="textbox"');
  
  if($_SESSION['docterpembantu']) $check[1] = 't';  
  if($_SESSION['anasthesi']) $check[3] = 't';
  if($_SESSION['docterpembantu2']) $check[2] = 't';
  if($_SESSION['anasthesi2']) $check[4] = 't';
  if($_SESSION['resusitator']) $check[5] = 't';   
  if($_SESSION['doctor6']) $check[6] = 't';
  if($_SESSION['doctor7']) $check[7] = 't';
  if($_SESSION['doctor8']) $check[8] = 't';
  if($_SESSION['doctor9']) $check[9] = 't';
  if($_SESSION['doctor10']) $check[10] = 't';
  if($_SESSION['doctor11']) $check[11] = 't';
  if($_SESSION['doctor12']) $check[12] = 't';
  /*
  for($x=1;$x<=10;$x++) {
     $tpl->assign('none'.$x, 'none');
    
        if($check[$x]=='t')
            $tpl->assign('none'.$x, '');

  } 
  */    
  $orTim   = ''; $i = 1;
  $dataTim = '';
  $sql = "SELECT * FROM or_dokter_configs WHERE no_urut <= 7 ORDER BY no_urut";
  $rt  = $base->dbQuery($sql);
  if(!$rt->EOF) while(!$rt->EOF) {
    $checked = '';
        $tpl->assign('none'.$rt->fields['odcid'], 'none');
    if($rt->fields['odcid'] == 1) $checked = 'checked disabled';
    elseif($check[$i]=='t') 
    {
      $checked = 'checked';
            $tpl->assign('none'.($rt->fields['odcid']), '');
    }
    $orTim .= '<input name="odcid['.$rt->fields['odcid'].']" type="checkbox" class="odcid_'.$rt->fields['odcid'].'" id="odcid['.$rt->fields['odcid'].']" value="'.$rt->fields['odcid'].'" onClick="if(this.checked) {document.getElementById(\'idTable'.$rt->fields['odcid'].'\').style.display = \'\';} else {document.getElementById(\'idTable'.$rt->fields['odcid'].'\').style.display = \'none\';};" '.$checked.' />&nbsp;'.$rt->fields['description'].'&nbsp;&nbsp;';
    $dataTim[$i] = $rt->fields['description'];
    $i++;
    $rt->moveNext();
  }
      
      
    if(count($_SESSION['docterpembantu']) > 2 && !empty($_SESSION['docterpembantu'])) $disDokKep = 'disabled';
  if(count($_SESSION['anasthesi']) > 1 && !empty($_SESSION['anasthesi'])) $disAnas = 'disabled';
    /*
    if($this->get_var('jam_lebih', floatval($type->fields['jam_lebih']))=='1'){
        
    }else if($this->get_var('jam_lebih', floatval($type->fields['jam_lebih']))=='2'){
        
    }else if($this->get_var('jam_lebih', floatval($type->fields['jam_lebih']))=='3'){
        
    }else if($this->get_var('jam_lebih', floatval($type->fields['jam_lebih']))=='4'){
        
    }else if($this->get_var('jam_lebih', floatval($type->fields['jam_lebih']))=='5'){
        
    }else if($this->get_var('jam_lebih', floatval($type->fields['jam_lebih']))=='6'){
        
    }*/
    $jam_rr = $this->get_var('jam_lebih', floatval($type->fields['jam_lebih']));
    
    /*$sql = "(SELECT '1 Jam' as name, '1' as id UNION 
            SELECT '2 Jam' as name, '2' as id UNION
            SELECT '3 Jam' as name, '3' as id UNION
            SELECT '4 Jam' as name, '4' as id UNION
            SELECT '5 Jam' as name, '5' as id UNION
            SELECT '6 Jam' as name, '6' as id ) ORDER BY id";*/
  $sql = "(SELECT '1 Kali' as name, '1' as id) ORDER BY id";
      
  $rs  = $base->dbquery($sql);
    $cmb_jam_rr = $rs->getMenu2('jam_rr',$jam_rr,true,false,0,"class='textbox' id='jam_rr'");
    

    $rs_tipean  = $base->dbquery("SELECT oa_name, oaid FROM or_anastesi ORDER BY oa_name");
  $CBTIPE_ANAS  = $rs_tipean->getMenu2('jenis_anestesi',$jenis_anestesi,true,false,0," id='jenis_anestesi' class='textbox' ");

  $sqlto = "SELECT 'OK UMUM' AS name, 1 AS id UNION
      SELECT 'OK MATA' AS name, 2 AS id
      ORDER BY id";
  $rsto = $base->dbQuery($sqlto);

  $tpl->assign(array(
  'CBTYPE_OK' => $rsto->getMenu2('type_ok', $type_ok, true, false, 0, 'class="textbox" id="type_ok"'),
  'Jam Lebih Pemakaian Ruangan'=>$base->getLang('Jam Lebih Pemakaian Ruangan'),
  'Jam'   =>  $base->getLang('Jam'),

  // 'JAM_LEBIH'  =>  $this->get_var('jam_lebih', floatval($type->fields['jam_lebih'])),
  // 'RP_LEBIH' =>  $this->get_var('rp_lebih', floatval($type->fields['rp_lebih'])),
  // 'VJAM_RR'  =>  $this->get_var('jam_rr', floatval($type->fields['jam_rr'])),
  'JAM_LEBIH' =>  $this->get_var('jam_lebih'),
  'RP_LEBIH'  =>  $this->get_var('rp_lebih'),
  'VJAM_RR' =>  $this->get_var('jam_rr'),
  'VDET_TDK'  =>  $this->get_var('det_tdk', $detail_tindakan),
  'VTGL'      =>  $tgls,
  'VTGL_BL'     =>  $tgls_bl,
  'VJAM'      =>  ($this->get_var('jam2', ($var_jam[0] . ':' . $var_jam[1]))=='')?date("H:i"):$this->get_var('jam2', ($var_jam[0] . ':' . $var_jam[1])),
  'VJAM_BL'     =>  ($this->get_var('jam_bl', ($var_jam[0] . ':' . $var_jam[1]))=='')?date("H:i"):$this->get_var('jam_bl', ($var_jam[0] . ':' . $var_jam[1])),
  'VJAM_DOC2' =>  ($this->get_var('jam')=='')?date("H:i"):$this->get_var('jam'),
  'VJAM_DOC2A'=>  ($this->get_var('jam')=='')?date("H:i"):$this->get_var('jam'),
  'VJAM_DOCA' =>  ($this->get_var('jam')=='')?date("H:i"):$this->get_var('jam'),
  'VJAM_DOCA2B'=> ($this->get_var('jam')=='')?date("H:i"):$this->get_var('jam'),
  'VLAMA_OK'  =>  ($this->get_var('lama_ok') == '') ? $lama_ok : $this->get_var('lama_ok'),
  'VDOKTER1'  =>  $rs1->getMenu2('doc1',$doc1,false,false,0,' id="doc1" class="textbox" disabled'), 
  'VDOKTER2'  =>  $rs2->getMenu2('doc2',$this->get_var('doc2'),true,false,0,' id="doc2" class="textbox" '.$disDokKep), //dokter kepala
  'VDOKTER_REF'=> $rs_ref->getMenu2('doc_ref',$this->get_var('doc_ref'),true,false,0,' class="textbox" id="doc_ref" onchange="cek_dr_ref();" '), //referer dokter 
  'DOC_REF' =>  $this->get_var('doc_ref'),
  'VDOKTER2A' =>  $rs2a->getMenu2('doc2a',$this->get_var('doc2a'),true,false,0,' id="doc2a" class="textbox"'), // pemb dokter kepala
  'VDOKTERA'  =>  $rsa->getMenu2('doca',$this->get_var('doca'),true,false,0,' id="doca" class="textbox" '.$disAnas), // dokter anasthesi      
  'VDOKTERA2B'=>  $rs2b->getMenu2('doc2b',$this->get_var('doc2b'),true,false,0,' id="doc2b" class="textbox"'),//pembantu dokter anasth
  'VDOKTERES' =>  $rsRes->getMenu2('docres',$this->get_var('docres'),true,false,0,' id="docres" class="textbox"'),//dokter resusitator
  
  'VDOCTOR' =>  $rst->getMenu2('doct',$this->get_var('doct'),true,false,0,'id="doct" class="textbox"'),
  'VHCID'   =>  $hcid,
  'VKELAS'  =>  $hcid_, 
  'OR_USE'  =>  $base->getLang('Tipe Penggunaan'),    
  'STATUS'  =>  $base->getLang('Status'),   
  'VOR_USE' =>  $use_type,
  'COMBO_RUANGAN' =>  $crs_roomrr,
  'OR_TYPE' =>  $base->getLang('Tipe Operasi'),   
  'VOR_TYPE'  =>  $or_type,
  'VRUANG'  =>  $rs4->getMenu2('orrid',$orrid,true,false,0,'class="textbox" id="orrid"'),
  
  'VKATEGORI' =>  $rs5->getMenu2('orkid',$orkid,false,false,0,' id="orkid" class="textbox" onchange="ganti_kategori();"'),
  'PID'   =>  $this->get_var('pid'),
  'REGPID'  =>  $this->get_var('regpid'),
  'VCAT_OR' =>  $cat_or,
  'ODC'   =>  $podc,
  'VALAT'   =>  $rst1->getMenu2('eqid',$this->get_var('eqid'),true,false,0,'class="textbox" style="width:150" onchange="ganti_detail();" '),
  'VKELAS_ALAT'=> $rst2->getMenu2('etid',$this->get_var('etid'),true,false,0,'class="textbox" style="width:170" '),
  'VOR_TIM' =>  $orTim,
  
  'TITLE6'  =>  $dataTim[6],
  'TAMBAH_DOK6'=> $base->getLang('Pilih') . ' ' . $dataTim[6],
  'VDOKTER6'  =>  $rs_6->getMenu2('doc6',$this->get_var('doc6'),true,false,0,' id="doc6" class="textbox"'), // dokter 6
  
  'TITLE7'  =>  $dataTim[7],
  'TAMBAH_DOK7'=> $base->getLang('Pilih') . ' ' . $dataTim[7],
  'VDOKTER7'  =>  $rs_7->getMenu2('doc7',$this->get_var('doc7'),true,false,0,' id="doc7" class="textbox"'), // dokter 7
  
  'TITLE8'  =>  $dataTim[8],
  'TAMBAH_DOK8'=> $base->getLang('Pilih') . ' ' . $dataTim[8],
  'VDOKTER8'  =>  $rs_8->getMenu2('doc8',$this->get_var('doc8'),true,false,0,' id="doc8" class="textbox"'), // dokter 8
  
  'TITLE9'  =>  $dataTim[9],
  'TAMBAH_DOK9'=> $base->getLang('Pilih') . ' ' . $dataTim[9],
  'VDOKTER9'  =>  $rs_9->getMenu2('doc9',$this->get_var('doc9'),true,false,0,' id="doc9" class="textbox"'), // dokter 9
  
  'TITLE10' =>  $dataTim[10],
  'TAMBAH_DOK10'=>  $base->getLang('Pilih') . ' ' . $dataTim[10],
  'VDOKTER10' =>  $rs_10->getMenu2('doc10',$this->get_var('doc10'),true,false,0,' id="doc10" class="textbox"'), // dokter 10

  'TITLE11'   => $dataTim[11],
  'TAMBAH_DOK11'  => $base->getLang('Pilih') . ' ' . $dataTim[11],
  'VDOKTER11'   => $rs_11->getMenu2('doc11',$this->get_var('doc11'),true,false,0,' id="doc11" class="textbox"'), // dokter 11

  'TITLE12'   => $dataTim[12],
  'TAMBAH_DOK12'  => $base->getLang('Pilih') . ' ' . $dataTim[12],
  'VDOKTER12'   => $rs_12->getMenu2('doc12',$this->get_var('doc12'),true,false,0,' id="doc12" class="textbox"'), // dokter 12

  'SID'   =>  MYSID,
    'CMB_JAM_RR'=> $cmb_jam_rr,   
    'vberat_badan' => $berat_badan,
    'vtensi_suhu' => $tensi_suhu,
    'vprogram_ok' => $program_ok,
    // 'vjenis_anestesi' => $jenis_anestesi,
    'CBTIPE_ANAS' => $CBTIPE_ANAS,
    'vriwayat_penyakit' => $riwayat_penyakit,
    'blm_ada_spo' => ($spo == '0') ? 'checked' : '',
    'ada_spo' => ($spo == '1') ? 'checked' : '',
    'CBDOC_ID' => $doc_op,
  ));   
  }/*}}}*/

    function _fill_dynamic_aksi_or_old($base,&$tpl)/*{{{*/
  {   
      $base->db->debug = false;
        $ootid = @intval($this->get_var('ootid',-1));
        $otdkid = $this->get_var('otdkid');
    $orkid = $this->get_var('orkid');
    
        $orrid = $this->get_var('orrid',1);
        $cat_or = $this->get_var('cat_or');

    #$orjid = $this->get_var('orjid');
    if($otdkid!='') {
      $sql = "SELECT orjid FROM or_tindakan WHERE otdkid=".$otdkid;
      $orjid = $base->dbGetOne($sql);
    }
    $biaya_odc_dokter = 0;
    $biaya_odc_alkes = 0;
    

        $penyulit = $this->get_var('penyulit');
        $vpenyulit = 'none';
        if (($ootid > 0) && ($this->get_var('aksi')=='edit')){//data sudah ada ...
            //data tindakan
            $sql = "SELECT b.*,c.orrid,c.log_operasi,a.biaya_odc_dokter,a.biaya_odc_alkes,a.is_cito,a.is_penyulit,a.penyulit FROM or_order_tdk a,or_tindakan b,or_order c WHERE a.otdkid=b.otdkid AND a.ooid=c.ooid AND a.ootid='$ootid'";
            $rsj = $base->dbquery($sql);
            $otdkid = $rsj->fields['otdkid'];
            $orkid = $rsj->fields['orkid'];
            $orjid = $rsj->fields['orjid'];
            $orrid = $rsj->fields['orrid'];
            $cat_or = $rsj->fields['log_operasi'];
      $biaya_odc_dokter = $rsj->fields['biaya_odc_dokter'];
      $biaya_odc_alkes = $rsj->fields['biaya_odc_alkes'];
            if ($rsj->fields['is_cito'] == 't')       {
              $cito1 = 'checked';
              $cito2 = '';
            }
            else{
              $cito2 = 'checked';
              $cito1 = '';
            }
            //penyulit
            if ($rsj->fields['is_penyulit'] == 't'){
              $penyu2 = 'checked';
              $penyu1 = '';
              $vpenyulit = '';
            }
            else{
              $penyu1 = 'checked';
              $penyu2 = '';
              $vpenyulit = 'none';
            }
            //echo "TEST: {$rs->fields['is_cito']} ($sql)<br>";
            $penyulit = $rsj->fields['penyulit'];
        }
        elseif (($ootid > 0)){//data sudah ada ...
            $sql = "SELECT b.*,c.orrid,c.log_operasi,a.biaya_odc_dokter,a.biaya_odc_alkes,a.is_cito,a.is_penyulit,a.penyulit 
            FROM or_order_tdk a,or_tindakan b,or_order c 
            WHERE a.otdkid=b.otdkid AND 
                a.ooid=c.ooid AND 
                a.ootid='$ootid'";
            $rsj = $base->dbquery($sql);
            if ($rsj->fields['is_cito'] == 't'){
              $cito1 = 'checked';
              $cito2 = '';
            }
            else{
              $cito2 = 'checked';
              $cito1 = '';
            }
            if ($rsj->fields['is_penyulit'] == 't'){
              $penyu2 = 'checked';
              $penyu1 = '';
              $vpenyulit = '';
            }
            else{
              $penyu1 = 'checked';
              $penyu2 = '';

              $vpenyulit = 'none';
            }
            $penyulit = $rsj->fields['penyulit'];
        }

    
        //is_cito
        if ($this->get_var('is_cito') != ''){
            if ($this->get_var('is_cito') == 't') {
              $cito1 = 'checked';
              $cito2 = '';
            }
            else{
              $cito2 = 'checked';
              $cito1 = '';
            }
        }
        elseif ($cito1 == '' && $cito2 == ''){
            $cito2 = 'checked';
            $cito1 = '';
        }

  
        //is_penyu
    $asa = $this->get_var('asa');
    if($asa=='' || $asa=='undefined') 
      $asa = 1;
    $ipo = $this->get_var('is_penyulit_op');
    if($ipo=='' || $ipo=='undefined') 
      $ipo = 'f';
    #echo "test :". $ipo;
    $check_ipo_t = ($ipo=='t') ? 'checked' : '';
    $check_ipo_f = ($ipo=='f') ? 'checked' : '';
    
        if ($this->get_var('is_penyulit') != ''){
            if ($this->get_var('is_penyulit') == 't'){
              $penyu2 = 'checked';
              $penyu1 = '';
              $vpenyulit = '';
              $penyulit = $this->get_var('penyulit');
            }
            else{
              $penyu1 = 'checked';
              $penyu2 = '';
              $vpenyulit = 'none';
            }
        $check_asa_1 = ($asa==1)?'checked':'';
        $check_asa_2 = ($asa==2)?'checked':'';
        $check_asa_3 = ($asa==3)?'checked':'';
        $check_asa_4 = ($asa==4)?'checked':'';
        $check_asa_5 = ($asa==5)?'checked':'';
        }
        elseif ($penyu2 == '' && $penyu1 == ''){
            $penyu1 = 'checked';
            $penyu2 = '';
            $vpenyulit = 'none';
        }

    //hrga kamar
    if ($orrid == 1) //di O.K
      $sql_kamar = "SELECT b.or_price as tarif FROM hotel_class b WHERE b.hcid=10";
    else //di V.K
      $sql_kamar = "SELECT b.vk_price as tarif FROM hotel_class b WHERE b.hcid=10";
    
    $tarif_kamar_odc = $base->dbGetOne($sql_kamar);
    $tpl->Assign(array(
      'VTARIF_DOKTER' => round($biaya_odc_dokter,0),
      'VBIAYA_ALKES'  => round($biaya_odc_alkes,0),
      'BIAYA_ODC'     => round(($biaya_odc_alkes + $biaya_odc_dokter + $tarif_kamar_odc),0),
      'VBIAYA_KAMAR'  => $tarif_kamar_odc,
      'VWAKTUO1'      => $cito1,
      'VWAKTUO2'      => $cito2,
      'VAPENYULIT'    => htmlentities($penyulit),
      'SAPENYULIT'    => $vpenyulit,
        'CHECK_IPO_T'   => $check_ipo_t,
        'CHECK_IPO_F'   => $check_ipo_f,
        'CHECK_ASA_1'   => $check_asa_1,
        'CHECK_ASA_2'   => $check_asa_2,
        'CHECK_ASA_3'   => $check_asa_3,
        'CHECK_ASA_4'   => $check_asa_4,
        'CHECK_ASA_5'   => $check_asa_5,
    ));
    $tpl->Assign(array(
            'VPENYULIT1'    => $penyu1,
            'VPENYULIT2'    => $penyu2,
        ));
        
    $var_ooid = $this->get_var('ooid', -1);
    $sqd = "SELECT tgl_operasi FROM or_order WHERE ooid = $var_ooid";
    $rd = $base->dbQuery($sqd);
    $var_date = explode(' ', $rd->fields['tgl_operasi']);
    $var_dt = explode('-', $var_date[0]);
    $var_jam = explode(':', $var_date[1]);

    $d = $this->get_var('d', $var_dt[2]);
    if (!$d)  $d=date('d');
    $m = $this->get_var('m', $var_dt[1]);
    if (!$m)  $m=date('m');
    $y = $this->get_var('y', $var_dt[0]);
    if (!$y)  $y=date('Y');
    
    $regpid = $this->get_var('regpid',-1);
    $tgls = "<select name=\"d\" id=\"d\" class=\"textbox\">\r\n".dateparse::get_combo_option_date($d)."</select>&nbsp;-&nbsp;\r\n";
    $tgls .= "<select name=\"m\" id=\"m\" class=\"textbox\">\r\n".dateparse::get_combo_option_month_long($m)."</select>&nbsp;-&nbsp;\r\n";
    $tgls .= "<select name=\"y\" id=\"y\" class=\"textbox\">\r\n".dateparse::get_combo_option_year($y,date('Y')-3,date('Y'))."</select>\r\n";    
    
        //utk dokter
    //$sql_nama = "myconcats(a.short_id,myconcats(b.name_real,myconcats(b.name_family,myconcats(b.name_marga,a.ir_code))))";
    //$sql = "SELECT (".$sql_nama.") AS dokter,b.pid FROM emp a,person b WHERE a.pid=b.pid AND b.is_doctor='t' ORDER BY b.pid";
    //$sqlb= "SELECT (".$sql_nama.") AS dokter,b.pid FROM emp a,person b WHERE a.pid=b.pid AND (b.is_doctor='t' OR b.is_nurse='t') ORDER BY b.pid";
    
        $sql = "SELECT a.nama AS dokter,a.pid FROM list_dokter a";
    $sqlb= "SELECT a.nama AS dokter,a.pid FROM list_dokter_perawat a";
    $doc1=$this->get_var('doc1');
    if (!$doc1) 
      $doc1=$base->dbGetOne("SELECT doctor_id FROM regpatient WHERE regpid=$regpid");           
      $rs1 = $base->dbquery($sql);
      
      $inDokKep = 'IN';
      $didDokKep = $base->dbGetOne("SELECT did FROM or_dokter_configs WHERE odcid = 1");
      if(!$didDokKep) {
        $didDokKep = 0;
        $inDokKep = 'NOT IN';
      }
      $sqlDokKep = $sql . " , doctor_dept b WHERE a.empid = b.empid AND b.did $inDokKep (".$didDokKep.") GROUP BY a.pid, a.nama ORDER BY UPPER(a.nama)";
      $rs2 = $base->dbquery($sqlDokKep);
      
      $inAnas = 'IN';
      $didAnas = $base->dbGetOne("SELECT did FROM or_dokter_configs WHERE odcid = 2");
      if(!$didAnas) {
        $didAnas = 0;
        $inAnas = 'NOT IN';
      }
      $sqlAnas = $sql . " , doctor_dept b WHERE a.empid = b.empid AND b.did $inAnas (".$didAnas.") GROUP BY a.pid, a.nama ORDER BY UPPER(a.nama)";
      $rsa = $base->dbquery($sqlAnas);
      
      $rst = $base->dbquery($sql);
      $rs_ref = $base->dbquery($sql);
      //$rs2 = $rsa = $base->dbquery($sql);
   
   
    $in2a = 'IN';
    $did2a = $base->dbGetOne("SELECT did FROM or_dokter_configs WHERE odcid = 3");
    if(!$did2a) {
      $did2a = 0;
      $in2a = 'NOT IN';
    }
    $sqlb2a = $sqlb . " , doctor_dept b WHERE a.empid = b.empid AND b.did $in2a (".$did2a.") GROUP BY a.pid, a.nama ORDER BY UPPER(a.nama)";
    $rs2a = $base->dbquery($sqlb2a);    
    
    $in2b = 'IN';
    $did2b = $base->dbGetOne("SELECT did FROM or_dokter_configs WHERE odcid = 4");
    if(!$did2b) {
      $did2b = 0;
      $in2b = 'NOT IN';
    }
    $sqlb2b = $sqlb . " , doctor_dept b WHERE a.empid = b.empid AND b.did $in2b (".$did2b.") GROUP BY a.pid, a.nama ORDER BY UPPER(a.nama)";
    $rs2b = $base->dbquery($sqlb2b);    
    
    $inRes = 'IN';
    $didRes = $base->dbGetOne("SELECT did FROM or_dokter_configs WHERE odcid = 4");
    if(!$didRes) {
      $didRes = 0;
      $inRes = 'NOT IN';
    }
    $sqlbRes = $sqlb . " , doctor_dept b WHERE a.empid = b.empid AND b.did $inRes (".$didRes.") GROUP BY a.pid, a.nama ORDER BY UPPER(a.nama)";
    $rsRes = $base->dbquery($sqlbRes);
    
    $in6 = 'IN';
    $did6 = $base->dbGetOne("SELECT did FROM or_dokter_configs WHERE odcid = 6");
    if(!$did6) {
      $did6 = 0;
      $in6 = 'NOT IN';
    }
    $sqlb6 = $sqlb . " , doctor_dept b WHERE a.empid = b.empid AND b.did $in6 (".$did6.") GROUP BY a.pid, a.nama ORDER BY UPPER(a.nama)";
    $rs_6 = $base->dbquery($sqlb6);
    
    $in7 = 'IN';
    $did7 = $base->dbGetOne("SELECT did FROM or_dokter_configs WHERE odcid = 7");
    if(!$did7) {
      $did7 = 0;
      $in7 = 'NOT IN';
    }
    $sqlb7 = $sqlb . " , doctor_dept b WHERE a.empid = b.empid AND b.did $in7 (".$did7.") GROUP BY a.pid, a.nama ORDER BY UPPER(a.nama)";
    $rs_7 = $base->dbquery($sqlb7);
    
    $in8 = 'IN';
    $did8 = $base->dbGetOne("SELECT did FROM or_dokter_configs WHERE odcid = 8");
    if(!$did8) {
      $did8 = 0;
      $in8 = 'NOT IN';
    }
    $sqlb8 = $sqlb . " , doctor_dept b WHERE a.empid = b.empid AND b.did $in8 (".$did8.") GROUP BY a.pid, a.nama ORDER BY UPPER(a.nama)";
    $rs_8 = $base->dbquery($sqlb8);
    
    $in9 = 'IN';
    $did9 = $base->dbGetOne("SELECT did FROM or_dokter_configs WHERE odcid = 9");
    if(!$did9) {
      $did9 = 0;
      $in9 = 'NOT IN';
    }
    $sqlb9 = $sqlb . " , doctor_dept b WHERE a.empid = b.empid AND b.did $in9 (".$did9.") GROUP BY a.pid, a.nama ORDER BY UPPER(a.nama)";
    $rs_9 = $base->dbquery($sqlb9);
    
    $in10 = 'IN';
    $did10 = $base->dbGetOne("SELECT did FROM or_dokter_configs WHERE odcid = 10");
    if(!$did10) {
      $did10 = 0;
      $in10 = 'NOT IN';
    }
    $sqlb10 = $sqlb . " , doctor_dept b WHERE a.empid = b.empid AND b.did $in10 (".$did10.") GROUP BY a.pid, a.nama ORDER BY UPPER(a.nama)";
    $rs_10 = $base->dbquery($sqlb10);
    
    
    // iwenk:   
        //utk ruang
    $sql = "SELECT room_name,orrid FROM or_room ORDER BY orrid";
        $rs4 = $base->dbquery($sql);
    //utk kategori    
    $sql = "SELECT kategori,orkid FROM or_kategori ORDER BY orkid";
        $rs5 = $base->dbquery($sql);
    
    $podc = '';       
    $sql_x = "  SELECT a.class_name,a.hcid
          FROM   hotel_class a, hotel_room c, hotel_bed d, regpatient b
          WHERE  a.hcid=c.hcid AND c.hrid=d.hrid AND d.hbid=b.current_bed_nr
               AND b.regpid=".$regpid;
    $rs_x  = $base->dbQuery($sql_x);        
    $hcid__ = $rs_x->fields['hcid'];
    if($this->get_var('aksi')!='')
      $hcid_=$rs_x->fields['class_name'];
    else
      $hcid_ = $rs_x->getMenu2('hcid', $this->get_var('hcid'), false,false, 0, 'class=textbox');
                
    //utk jenis
    //echo "AKSI = ".$this->get_var('aksi');
    if($this->get_var('aksi')!=''){
      $sql = "SELECT nama, orjid FROM or_jenis WHERE is_active='t' ORDER BY orjid";
          $rs6 = $base->dbquery($sql);
          $tpl->defineDynamicBlock('jenis');
          //echo $this->get_var('orjid');
          while(!$rs6->EOF){          
            if($this->get_var('orjid')==$rs6->fields['orjid'])
              $slct ="<input type=\"radio\" name=\"orjid\" value=\"".$rs6->fields['orjid']."\" onClick=\"return cek_tdk(this.value);\" checked > ".$rs6->fields['nama'];
            else
              $slct ="<input type=\"radio\" name=\"orjid\" id=\"orjid\"value=\"".$rs6->fields['orjid']."\" onClick=\"return cek_tdk(this.value);\" > ".$rs6->fields['nama'];
              $tpl->assignDynamic('jenis',array(
              'VJENIS' => $slct,
            ));
            $tpl->parseConcatDynamic('jenis');
            $rs6->moveNext();
          }
        }
        
        // untuk kamar OK
        if($this->get_var('aksi')!=''){
          $sql="SELECT a.*,a.jam_lebih,b.pid,
        (SELECT c.room_name FROM or_room c WHERE c.orrid=a.orrid) AS room,
        (SELECT d.class_name FROM hotel_class d WHERE d.hcid=a.hcid) AS class,
        (SELECT e.tdkname FROM or_tindakan e WHERE e.otdkid=a.otdkid) AS tindakan
        FROM or_order a,regpatient b WHERE a.regpid=b.regpid AND a.ooid=".$this->get_var('ooid')
      ;   
      $rs = $base->dbquery($sql);
      $room_ok = $rs->fields['room'];
      $tpl->assign(array(
        'OR_ROOM' => $base->getLang('Ruang Operasi'),
        'VOR_ROOM' => $room_ok,
            
      ));
    }
        // cek tarif ruangan apakah sudah ada atau belum
        if($this->get_var('ooid')!=""){         
          $sql = "SELECT a.or_type,a.use_type,a.orrid,a.hcid,b.fgid,b.ifirm_id, a.jam_lebih FROM or_order a, regpatient b WHERE a.regpid=b.regpid AND a.regpid=$regpid AND ooid=".$this->get_var('ooid');
          $type = $base->dbQuery($sql);
          //$base->db->debug = true;
          if($type->fields['or_type']!="" && $type->fields['use_type']!="" && $type->fields['hcid']!="" && $type->fields['fgid']!=""){
            $sql = "SELECT (
                CASE WHEN (b.use_type=1 AND b.jam_lebih=0) THEN a.elektif_price
              WHEN (b.use_type=1 AND b.jam_lebih>0) THEN ((a.elektif_price)+(a.elektif_price_extra*b.jam_lebih))
              WHEN (b.use_type=2 AND b.jam_lebih=0) THEN a.off_price
              WHEN (b.use_type=2 AND b.jam_lebih>0) THEN (a.off_price)+(a.off_price_extra*b.jam_lebih)
              WHEN (b.use_type=3 AND b.jam_lebih=0) THEN a.emergency_price                                  
              ELSE
              (a.emergency_price)+(a.emergency_price_extra*b.jam_lebih)
              END
              ) AS tarif_kamar FROM or_room_tarif a, or_order b 
              WHERE 
              a.hcid=b.hcid AND 
              a.orrid=b.orrid AND 
              a.or_type=b.or_type AND 
              a.hcid=".$type->fields['hcid']." AND 
              a.orrid=".$type->fields['orrid']." AND 
              a.or_type=".$type->fields['or_type']."
        ";
        $tarif_kamar = $base->dbgetOne($sql);   
      
            if($tarif_kamar==""){
              //echo "BELUM ADA TARIF UNTUK RUANGAN";
              $tpl->assign(array(
                //'D' => '',
                'NOTES_ROOM' => $base->getLang('Catatan'),
                'VNOTES_ROOM' => "<font color=\"red\" face=\"verdana\" >".$base->getLang('Belum ada tarif untuk kamar')."</font>",
              ));
            }
            else{
              //echo "SUDAH ADA TARIF UNTUK RUANGAN";
              $tpl->assign(array(
                //'D' => "none",
                'NOTES_ROOM' => $base->getLang('Catatan'),
                'VNOTES_ROOM' => "<font face=\"verdana\" color=\"blue\" >".$base->getLang('Sudah ada tarif untuk kamar')."</font>",
              ));
        }
      }
      else{
        $tpl->assign(array(
              //'D' => "none",
              'NOTES_ROOM' => $base->getLang('Catatan'),
              'VNOTES_ROOM' => "<font color=\"red\" face=\"verdana\" >".$base->getLang('Data untuk ruangan belum di isi lengkap, mohon periksa kembali')."</font>",
            ));
      }
    }
    //utk tindakan
    if (!$orkid) 
      $orkid=$rs5->fields['orkid'];
    
    //echo $this->get_var('orjid');
    if (!$this->get_var('orjid')) {
      //$orjid=$rs6->fields['orjid'];
      $tpl->assign('ORJID', '');
    }
    else
      $tpl->assign('ORJID', $this->get_var('orjid'));
    /*
    $sql = "SELECT tdkname,otdkid FROM or_tindakan 
        WHERE   orkid=$orkid 
            AND orjid=$orjid 
            ORDER BY otdkid";
    */
    
    if ($this->get_var('orjid')!=""){
      
      $tpl->assign('DISP', '');
      $tpl->defineDynamicBlock('tdk');
      $sql = "SELECT a.tdkname AS nama ,a.otdkid
          FROM   or_tindakan a, or_jenis b
          WHERE  a.orjid=b.orjid
               --AND a.orkid=".$orkid."
               AND a.orjid=".$this->get_var('orjid')."
          ORDER BY LOWER(a.tdkname),nama";
          $rs7 = $base->dbquery($sql);   
          
          $jml = $base->dbGetOne("SELECT count(a.otdkid) AS jml FROM or_tindakan a, or_jenis b WHERE a.orjid=b.orjid AND a.orkid=".$orkid." AND a.orjid=".$this->get_var('orjid'));
          //echo $jml;
          $tpl->assign('VROW',$jml);
          if($rs7->EOF){
            $tpl->assign('tdk','');
            $tpl->assign('VROW','0');
          }
          $no=0;                  
          while(!$rs7->EOF){
            // ngecek apakah sudah ada tarif berdasarkan masing2 hcid, otdkid, fgid dan ttid
            //$base->db->debug = true;
        if($type->fields['hcid']=="")
        {
          $hcid=0; //pake class outpatient
        }
        else
        {
          $hcid=$type->fields['hcid'];
        }

        if($type->fields['fgid']=="")
        {
          $fgid=1; //pake company group standard
        }
        else
        {
          $fgid=$type->fields['fgid'];
        }
        
            $sql = "SELECT tarif_dokter 
                    FROM or_tarif_standard 
                    WHERE otdkid=".$rs7->fields['otdkid']." 
                          AND hcid={$hcid} 
                          AND ttid IS NOT NULL 
                          AND fgid={$fgid}";
                                      
            if($this->get_var('doc_ref')!=""){              
              $sql2 = "SELECT ttid FROM person WHERE pid=".$this->get_var('doc_ref');
              $doc_ref_ttid = $base->dbGetOne($sql2);               
              $sql3 = $sql." AND ttid=". $doc_ref_ttid;
              $rs_rf = $base->dbGetOne($sql3);
            }             
                                          
            if($_SESSION['docterpembantu']!=""){              
              $jml=count($_SESSION['docterpembantu']);                
              $msg3 = $base->getLang('untuk dokter kepala dengan nama:');             
              $msg4="";
              $i=1;
              foreach($_SESSION['docterpembantu'] AS $x => $y){
                $last_index = $i;
                $i++;
              }           
              $i=1;
              foreach($_SESSION['docterpembantu'] AS $row => $data){
                $sql1 = "SELECT ttid,name_real FROM person WHERE pid=".$data;
                $doc2_ttid = $base->dbQuery($sql1);               
                $sql4 = $sql." AND ttid=". $doc2_ttid->fields['ttid'] ." ";
                            
                $rs_dr = $base->dbGetOne($sql4);
                if($rs_dr=="")
                  if($i==$last_index)
                    $msg4.=  $doc2_ttid->fields['name_real'];
                  else
                    $msg4.=  $doc2_ttid->fields['name_real'].", ";
                  
                $i++;
              }
            }             
                        
            if($this->get_var('doc_ref')!="")
            {
              if($rs_rf=="")
              {     
                    
                $ket = $base->getLang('Belum Ada Tarif')." ". $base->getLang('untuk dokter perujuk');
                $chk = "disabled";
              }
              else
              {
                if($this->get_var('doc_ref')!="" || $_SESSION['docterpembantu']!="")
                  $ket = "<font face=\"verdana\" color=\"red\">".$base->getLang('Sudah Ada Tarif')."</font>";
                else
                  $ket = "<font face=\"verdana\" color=\"red\">".$base->getLang('Sudah Ada Tarif')."</font>";
                $chk = "";
              }
            }
            elseif($_SESSION['docterpembantu']!="")
            {             
              if($msg4!=""){
                $ket = $base->getLang('Belum Ada Tarif') ." ". $msg3 ." ". $msg4;
                $chk = "disabled";
              }
              else
              {
                if($this->get_var('doc_ref')!="" || $_SESSION['docterpembantu']!="")
                  $ket = "<font face=\"verdana\" color=\"red\">".$base->getLang('Sudah Ada Tarif')."</font>";
                else
                  $ket = "<font face=\"verdana\" color=\"red\">".$base->getLang('Sudah Ada Tarif')."</font>";
                $chk = "";
              }
            }
            elseif( $this->get_var('doc_ref')!="" && $_SESSION['docterpembantu']!="" )
            {
              if($rs_rf=="" && $msg4!=""){
                $ket = $base->getLang('Belum Ada Tarif')." ". $base->getLang('untuk dokter perujuk') . " ".$base->getLang('dan')." ". $msg3 ." ".$msg4;
                $chk = "disabled";
              
              }
              else
              {
                if($this->get_var('doc_ref')!="" || $_SESSION['docterpembantu']!="")
                  $ket = "<font face=\"verdana\" color=\"red\">".$base->getLang('Sudah Ada Tarif')."</font>";
                else
                  $ket = "<font face=\"verdana\" color=\"red\">".$base->getLang('Sudah Ada Tarif')."</font>";
                $chk = "";
              }
            }
            else
            {
              if($this->get_var('doc_ref')!="" || $_SESSION['docterpembantu']!="")
                $ket = "<font face=\"verdana\" color=\"red\">".$base->getLang('Sudah Ada Tarif')."</font>";
              else
                $ket = "<font face=\"verdana\" color=\"red\">".$base->getLang('Sudah Ada Tarif')."</font>";
              $chk = "";
            }
            
            $tpl->assignDynamic('tdk',array(
              'VTDK' => "<input type=\"radio\" name=\"otdkid[$no]\" id=\"otdkid[$no]\" value=\"".$rs7->fields['otdkid']."\" $chk > ".$rs7->fields['nama'], 'KET' => $ket,
            ));
            $tpl->parseConcatDynamic('tdk');
            $rs7->moveNext();
            $no++;
          }
        }
        else{
          $tpl->assign('VROW','0');
          $tpl->assign('DISP', 'none');
        }
    //utk kelas
    //if ((!$otdkid) || ($otdkid<=0)) $otdkid=$rs7->fields['otdkid'];
        
        if (!$otdkid){
      $sql = "SELECT a.class_name,a.hcid FROM hotel_class a WHERE a.hcid=-1";
    }
    else
    {
      
      // ngecek insurance_exception
      //print_r($this->Q);
      $ifirm_id = $base->dbGetOne("select ifirm_id from regpatient where regpid='$regpid'");
      if($ifirm_id!="" && !isset($this->P['submit']) && $this->Q['aksi']=="ganti_tindakan"){
        $bphid = 9;
        $excepted = $base->dbGetOne("SELECT ieid FROM insurance_exception WHERE bphid=$bphid AND ifirm_id=$ifirm_id AND service_id=$otdkid");
        if($excepted!=""){
          $tdkname = $base->dbGetOne("SELECT tdkname FROM or_tindakan where otdkid='$otdkid'");
          echo "<script language='javascript'>window.alert('".$base->getLang('Biaya operasi')." \"".$tdkname."\" ".$base->getLang('tidak dijamin oleh Perusahaan/Asuransi')."');</script>";
        }           
      }
      $sql = "SELECT a.class_name,a.hcid FROM hotel_class a,or_tarif_standard b WHERE a.is_temp_closed='f' AND a.hcid=b.hcid AND b.otdkid=$otdkid ORDER BY a.hcid";
    }
        $rs3 = $base->dbquery($sql);
    //utk alat
    $sql = "SELECT longname,eqid FROM equipment ORDER BY eqid";
        $rst1 = $base->dbquery($sql);
    //utk kelas alat
    $eqid=@intval($this->get_var('eqid'));
    $sql = "SELECT a.class_name,c.etid FROM hotel_class a,equipment b, equipment_tarif c WHERE a.hcid=c.hcid AND c.eqid='$eqid' AND c.eqid=b.eqid  AND c.tarif_khusus !='0' ORDER BY a.hcid";
    $rst2 = $base->dbquery($sql);
    
    //Check ODC atau Bukan
    $dept_odc= $base->dbGetOne("SELECT current_dept_nr FROM regpatient WHERE regpid=$regpid");
    $is_odc=$base->dbGetOne("SELECT dept_code FROM department WHERE did=$dept_odc");
    if($is_odc=="odc"){
      $podc="<table width=\"95%\" border=1><tr><td bgcolor=#FFA4A4 height=\"50\" align=\"center\">".$base->getLang('Pasien ini Teregistrasi Sebagai Pasien <b>One Day Care (ODC)</b><br><br>Harap Diisi Harga Jasa Dokter Operator dan Biaya Alkes (Disamping Kanan)')."</td></tr></table>";
    }
    else {
      $podc="<table width=\"90%\" border=1><tr><td bgcolor=#FFCC00 height=\"50\" align=\"center\"><b>".$base->getLang('Pasien Rawat Inap Biasa')."</b></td></tr></table>";
    }
        
        
        // untuk or tpye
        /*$val[1]='Khusus';
        $val[2]=$base->getLang('Besar');
        $val[3]=$base->getLang('Sedang');
        $val[4]=$base->getLang('Kecil');
        if($this->get_var('aksi')==''){         
          $or_type = "<select name='or_type' class='textbox' >";
          $or_type.="<option value='' selected ></option>";         
          $i=1;
          for($i==1;$i<=4;$i++){                  
            if($i==$type->fields['or_type'])
              $or_type.="<option value=".$i." selected >".$val[$i]."</option>";
            else
              $or_type.="<option value=".$i." >".$val[$i]."</option>";            
          }
          $or_type .="</select>";
        } else {
          $i=1;
          for($i==1;$i<=4;$i++){        
            if($type->fields['or_type']==''){
              $or_type="<font face=\"verdana\" color='red' >".$base->getLang('Belum dipilih')."</font>";
            }
            else{
                  if($i==$type->fields['or_type'])
                    $or_type=$val[$i];                        
                }       
          }
        }*/
        
        $sql_or_type = "SELECT ortype_name, otid FROM or_type ORDER BY urutan";
        $rs_or_type = $base->dbQuery($sql_or_type);
        $or_type = $rs_or_type->getMenu2('or_type', $this->get_var('or_type', $type->fields['or_type']), true, false, 0, 'id="or_type"');
        
        
        // untuk use type       
        $value[1]=$base->getLang('Elektif');
        $value[2]=$base->getLang('Luar Jam Kerja');
        $value[3]=$base->getLang('Emergensi');
        if($this->get_var('aksi')==''){
          $use_type = "<select name='use_type' class='textbox' >";
          $use_type.="<option value='' selected ></option>";        
          $i=1;
          for($i==1;$i<=3;$i++){        
            if($i==$type->fields['use_type'])
              $use_type.="<option value=".$i." selected >".$value[$i]."</option>";
            else
              $use_type.="<option value=".$i." >".$value[$i]."</option>";           
          }
      $use_type .="</select>";          
        }else{
          $i=1;
          for($i==1;$i<=3;$i++){        
            if($type->fields['use_type']==''){
              $use_type="<font face=\"verdana\" color='red' >".$base->getLang('Belum dipilih')."</font>";
            }
            else{
              if($i==$type->fields['use_type'])                                           
                $use_type.=$value[$i];
            }           
          }
          
        }
        
    $use_type = "";
    $sql_use_type = "SELECT utname, utid FROM use_type ORDER BY utid";
    $rs_use_type = $base->dbQuery($sql_use_type);
    $use_type = $rs_use_type->getMenu2('use_type', $this->get_var('use_type', $type->fields['use_type']), true, false, 0, 'id="use_type" class="textbox"');
        
    # CHECKBOX Tim Operasi
    if($_SESSION['docterpembantu']) $check[1] = 't';    
    if($_SESSION['anasthesi']) $check[2] = 't';
    if($_SESSION['docterpembantu2']) $check[3] = 't';
    if($_SESSION['anasthesi2']) $check[4] = 't';
    if($_SESSION['resusitator']) $check[5] = 't';   
    if($_SESSION['doctor6']) $check[6] = 't';
    if($_SESSION['doctor7']) $check[7] = 't';
    if($_SESSION['doctor8']) $check[8] = 't';
    if($_SESSION['doctor9']) $check[9] = 't';
    if($_SESSION['doctor10']) $check[10] = 't';
    
    
    for($x=1;$x<=10;$x++) {
      $tpl->assign('none'.$x, 'none');
      if($check[$x]=='t') $tpl->assign('none'.$x, '');
    } 
        
    $orTim = ''; $i = 1;
    $dataTim = '';
    $sql = "SELECT * FROM or_dokter_configs ORDER BY no_urut";
    $rt = $base->dbQuery($sql);
    if(!$rt->EOF) while(!$rt->EOF) {
      $checked = '';
      if($rt->fields['odcid'] == 1) $checked = 'checked disabled';
      elseif($check[$i]=='t') $checked = 'checked';
      $orTim .= '<input name="odcid['.$rt->fields['odcid'].']" type="checkbox" id="odcid['.$rt->fields['odcid'].']" value="'.$rt->fields['odcid'].'" onClick="if(this.checked) {document.getElementById(\'idTable'.$rt->fields['odcid'].'\').style.display = \'\';} else {document.getElementById(\'idTable'.$rt->fields['odcid'].'\').style.display = \'none\';};" '.$checked.' />&nbsp;'.$rt->fields['description'].'&nbsp;&nbsp;';
      $dataTim[$i] = $rt->fields['description'];
      $i++;
      $rt->moveNext();
    }
      
    #echo count($_SESSION['docterpembantu']);   
    if(count($_SESSION['docterpembantu']) > 1 && !empty($_SESSION['docterpembantu'])) $disDokKep = 'disabled';
    if(count($_SESSION['anasthesi']) > 1 && !empty($_SESSION['anasthesi'])) $disAnas = 'disabled';
    $tpl->assign(array(
      'Jam Lebih Pemakaian Ruangan'=>$base->getLang('Jam Lebih Pemakaian Ruangan'),
      'Jam'   =>  $base->getLang('Jam'),
    
      'JAM_LEBIH' =>  $this->get_var('jam_lebih', floatval($type->fields['jam_lebih'])),
      'VTGL'  =>  $tgls,
      'VJAM'  =>  ($this->get_var('jam', ($var_jam[0] . ':' . $var_jam[1]))=='')?date("H:i"):$this->get_var('jam', ($var_jam[0] . ':' . $var_jam[1])),
      'VJAM_DOC2' =>  ($this->get_var('jam')=='')?date("H:i"):$this->get_var('jam'),
      'VJAM_DOC2A'  =>  ($this->get_var('jam')=='')?date("H:i"):$this->get_var('jam'),
      'VJAM_DOCA' =>  ($this->get_var('jam')=='')?date("H:i"):$this->get_var('jam'),
      'VJAM_DOCA2B' =>  ($this->get_var('jam')=='')?date("H:i"):$this->get_var('jam'),
      'VDOKTER1'  =>  $rs1->getMenu2('doc1',$doc1,false,false,0,' id="doc1" class="textbox" disabled'), 
      'VDOKTER2'  =>  $rs2->getMenu2('doc2',$this->get_var('doc2'),true,false,0,' id="doc2" class="textbox" '.$disDokKep), //dokter kepala
      'VDOKTER_REF' =>  $rs_ref->getMenu2('doc_ref',$this->get_var('doc_ref'),true,false,0,' class="textbox" id="doc_ref" onchange="cek_dr_ref();" '), //referer dokter 
      'DOC_REF' =>  $this->get_var('doc_ref'),
      'VDOKTER2A' =>  $rs2a->getMenu2('doc2a',$this->get_var('doc2a'),true,false,0,' id="doc2a" class="textbox"'), // pemb dokter kepala
      'VDOKTERA'  =>  $rsa->getMenu2('doca',$this->get_var('doca'),true,false,0,' id="doca" class="textbox" '.$disAnas), // dokter anasthesi      
      'VDOKTERA2B'  =>  $rs2b->getMenu2('doc2b',$this->get_var('doc2b'),true,false,0,' id="doc2b" class="textbox"'),//pembantu dokter anasth
      'VDOKTERES'   =>  $rsRes->getMenu2('docres',$this->get_var('docres'),true,false,0,' id="docres" class="textbox"'),//dokter resusitator
      
      
      
      'VDOCTOR' =>  $rst->getMenu2('doct',$this->get_var('doct'),true,false,0,'id="doct" class="textbox"'),
      'VHCID'   =>  $hcid,
      'VKELAS'  =>  $hcid_, 
      'OR_USE'  =>  $base->getLang('Tipe Penggunaan'),    
      'STATUS'  =>  $base->getLang('Status'),   
      'VOR_USE' =>  $use_type,
      'OR_TYPE' =>  $base->getLang('Tipe Operasi'),   
      'VOR_TYPE'  =>  $or_type,
      //'VKELAS'  =>  $rs3->getMenu2('hcid',$this->get_var('hcid',$base->dbGetOne("SELECT class_name, hcid FROM vregpatient WHERE regpid=$regpid")),true,false,0,'class="textbox"'),      
      //'VRUANG'  =>  $rs4->getMenu2('orrid',$orrid,true,false,0,'class="textbox"'),
      'VRUANG'  =>  $rs4->getMenu2('orrid','',true,false,0,'class="textbox"'),
      
      'VKATEGORI' =>  $rs5->getMenu2('orkid',$orkid,false,false,0,' id="orkid" class="textbox" onchange="ganti_kategori();"'),
      //'VJENIS'  =>  $rs6->getMenu2('orjid',$orjid,false,false,0,'class="textbox" onchange="ganti_kategori();"'),      
      //'VTDK'  =>  $rs7->getMenu2('otdkid',$otdkid,true,false,0,'class="textbox" onchange="ganti_otdkid();"'),
      //'PID' =>  $this->get_var('pid'),
      'PID'         =>  $this->get_var('pid'),
      'REGPID'      =>  $this->get_var('regpid'),
      'VCAT_OR'     =>  $cat_or,
      'ODC'         =>  $podc,
      'VALAT'       =>  $rst1->getMenu2('eqid',$this->get_var('eqid'),true,false,0,'class="textbox" style="width:150" onchange="ganti_detail();" '),
      'VKELAS_ALAT' =>  $rst2->getMenu2('etid',$this->get_var('etid'),true,false,0,'class="textbox" style="width:170" '),
      'VOR_TIM'     =>  $orTim,
      
      'TITLE6'      =>  $dataTim[6],
      'TAMBAH_DOK6' =>  $base->getLang('Pilih') . ' ' . $dataTim[6],
      'VDOKTER6'  =>  $rs_6->getMenu2('doc6',$this->get_var('doc6'),true,false,0,' id="doc6" class="textbox"'), // dokter 6
      
      'TITLE7'      =>  $dataTim[7],
      'TAMBAH_DOK7' =>  $base->getLang('Pilih') . ' ' . $dataTim[7],
      'VDOKTER7'  =>  $rs_7->getMenu2('doc7',$this->get_var('doc7'),true,false,0,' id="doc7" class="textbox"'), // dokter 7
      
      'TITLE8'      =>  $dataTim[8],
      'TAMBAH_DOK8' =>  $base->getLang('Pilih') . ' ' . $dataTim[8],
      'VDOKTER8'  =>  $rs_8->getMenu2('doc8',$this->get_var('doc8'),true,false,0,' id="doc8" class="textbox"'), // dokter 8
      
      'TITLE9'      =>  $dataTim[9],
      'TAMBAH_DOK9' =>  $base->getLang('Pilih') . ' ' . $dataTim[9],
      'VDOKTER9'  =>  $rs_9->getMenu2('doc9',$this->get_var('doc9'),true,false,0,' id="doc9" class="textbox"'), // dokter 9
      
      'TITLE10'       =>  $dataTim[10],
      'TAMBAH_DOK10'  =>  $base->getLang('Pilih') . ' ' . $dataTim[10],
      'VDOKTER10' =>  $rs_10->getMenu2('doc10',$this->get_var('doc10'),true,false,0,' id="doc10" class="textbox"'), // dokter 10
    
      'SID'         =>  MYSID     
    ));   
  }/*}}}*/



  function _fill_dokter_pembantu($base,&$tpl)/*{{{*/
  {
      $dt=new DateParse;
      $d = $this->get_var('d');
      if (!$d)  $d=date('d');
      $m = $this->get_var('m');
      if (!$m)  $m=date('m');
      $y = $this->get_var('y');
      if (!$y)  $y=date('Y');
      $tstamp = mktime(date('G'),0,0,$m,$d,$y);
      $tgl = date('Y-m-d',$tstamp);   
    
      //cari share
      $sql = "SELECT data FROM configs_rs WHERE confname='or_operator_lain_prosentase'";
      $npers = @floatval($base->dbGetOne($sql));
      if (($pers == '') || ($pers < 0)) $pers = 0;
      $hasfirst = 0;
      $db_op_i = 1;
      $n = count($_SESSION['docterpembantu']);      
      foreach ($_SESSION['docterpembantu'] AS $docid)
      { 
        $ootid = $this->get_var('ootid');
        if($ootid!='-1')
        {
          $text_mode = $base->dbGetOne("SELECT mode FROM or_order_tdk WHERE ootid=".intval($ootid));
          $arr_mode = array(  "normal"  => 0,
            "timsama" => 1,
            "timbeda" => 2,
            "konsul"  => 3,
            "konsultdk" => 4,
            "nontim"  => 5,
          );
          
          $mode = $arr_mode[$text_mode];
        }
        else
        {
          $mode = $this->get_var('mode',0);
        }
          
                      
        if($n<=1) {
          $pers = 100;
        } else {
          if ($hasfirst == 0) {
            $pers = $base->dbGetOne("SELECT share_dok FROM or_dokter_configs WHERE odcid=1");
            $pers = @floatval($pers);
          } elseif ($hasfirst > 0) {
            $pers = $base->dbGetOne("SELECT share_dok FROM or_dokter_configs WHERE odcid=1");
            $pers = @floatval($pers);
            $pers = (100 - $pers)/ ($n - 1);
          } else {
            $pers = 0;
          }
        }
        
        if ($this->get_var('cek_tdk')=='t') {
            $pers = $this->get_var('db_op'.$db_op_i); $db_op_i++;
        }

        $drop = '<img src="images/icon/cancel_admission.gif" height="15" width="15" border="0" align="absmiddle" alt="Cancel '.$base->getLang('Dokter Bedah').'" class="curimg" onclick="drop_dokter('.$docid.');">';
        $tpl->assignDynamic('row1',array(
        'VNM_DOC2'    =>  $drop . " " .$this->_get_doctor_name($base,$docid),
        'VPID_DOC2'   =>    $docid,
        'VTGL_DOC2'   =>  $dt->dbtstamp2string($tgl),
        'VSHARE_DOC2' =>  $pers,
        ));
      $tpl->parseConcatDynamic('row1');
      $hasfirst++;
    }
    
  }/*}}}*/  

  function _fill_dokter_pembantu2($base,&$tpl)/*{{{*/
  {
    $dt=new DateParse;
    $d = $this->get_var('d');
    if (!$d)  $d=date('d');
    $m = $this->get_var('m');
    if (!$m)  $m=date('m');
    $y = $this->get_var('y');
    if (!$y)  $y=date('Y');
    $tstamp = mktime(date('G'),0,0,$m,$d,$y);
    $tgl = date('Y-m-d',$tstamp);
    
    foreach ($_SESSION['docterpembantu2'] AS $docid)
    {
      $drop = '<img src="images/icon/cancel_admission.gif" border=0 align="absmiddle" alt="Cancel '.$base->getLang('Dokter Bedah').'!" class="curimg" onclick="drop_dokter2('.$docid.');">';
      $tpl->assignDynamic('row3',array(
            'VNM_DOC2A' =>  $drop.' '.$this->_get_doctor_name($base,$docid),
            'VTGL_DOC2A'  =>  $dt->dbtstamp2string($tgl),
            'VSHARE_PARAM'  => '-',
            ));
      $tpl->parseConcatDynamic('row3');
    }
  }/*}}}*/

  function _fill_anasthesi($base,&$tpl)/*{{{*/
  {
    $dt=new DateParse;
    $d = $this->get_var('d');
    if (!$d)  $d=date('d');
    $m = $this->get_var('m');
    if (!$m)  $m=date('m');
    $y = $this->get_var('y');
    if (!$y)  $y=date('Y');
    $tstamp = mktime(date('G'),0,0,$m,$d,$y);
    $tgl = date('Y-m-d',$tstamp);
    
    $hasfirst = 0;
    $n = count($_SESSION['anasthesi']);
    foreach ($_SESSION['anasthesi'] AS $anasthesi)
    {
      if($n<=1) {
        $pers = 100;
      } else {
        if ($hasfirst <= 1) { 
          $pers = $base->dbGetOne("SELECT share_dok FROM or_dokter_configs WHERE odcid=1");
          $pers = @floatval($pers);
        } elseif ($hasfirst == 2) {
          $pers = $base->dbGetOne("SELECT share_dok FROM or_dokter_configs WHERE odcid=2");
          $pers = @floatval($pers);
          $pers = 100 - $pers;
        } else {
          $pers = 0;
        }
      }
      
      $drop = '<img src="images/icon/cancel_admission.gif" border=0 align="absmiddle" alt="Cancel '.$base->getLang('Dokter Anasthesi').'!" class="curimg" onclick="drop_anasthesi('.$anasthesi.');">';
      $tpl->assignDynamic('row2',array(
            'VNM_DOCA'  =>  $drop.' '.$this->_get_doctor_name($base,$anasthesi),
            'VTGL_DOCA' =>  $dt->dbtstamp2string($tgl),
            'VPID_ANAS' => $anasthesi,
            'VSHARE_ANAS' => $pers,
            ));
      $tpl->parseConcatDynamic('row2');
      $hasfirst++;
    }
  }/*}}}*/

  function _fill_anasthesi2($base,&$tpl)/*{{{*/
  {
    $dt=new DateParse;
    $d = $this->get_var('d');
    if (!$d)  $d=date('d');
    $m = $this->get_var('m');
    if (!$m)  $m=date('m');
    $y = $this->get_var('y');
    if (!$y)  $y=date('Y');
    $tstamp = mktime(date('G'),0,0,$m,$d,$y);
    $tgl = date('Y-m-d',$tstamp);
    
    foreach ($_SESSION['anasthesi2'] AS $anasthesi2)
    {
      $drop = '<img src="images/icon/cancel_admission.gif" border=0 align="absmiddle" alt="Cancel '.$base->getLang('Dokter Pembantu Anasthesi').'!" class="curimg" onclick="drop_anasthesi2('.$anasthesi2.');">';
      $tpl->assignDynamic('row4',array(
            'VNM_DOC2B' =>  $drop.' '.$this->_get_doctor_name($base,$anasthesi2),
            'VTGL_DOCA2B' =>  $dt->dbtstamp2string($tgl),
            'VSHARE_RESUS'  => '-R',
            ));
      $tpl->parseConcatDynamic('row4');
    }
  }/*}}}*/
  
  function _fill_resusitator($base, &$tpl)/*{{{*/
  {
    $dt=new DateParse;
    $d = $this->get_var('d');
    if (!$d)  $d=date('d');
    $m = $this->get_var('m');
    if (!$m)  $m=date('m');
    $y = $this->get_var('y');
    if (!$y)  $y=date('Y');
    $tstamp = mktime(date('G'),0,0,$m,$d,$y);
    $tgl = date('Y-m-d',$tstamp);
    
    foreach ($_SESSION['resusitator'] AS $doc)
    {
      $drop = '<img src="images/icon/cancel_admission.gif" border=0 align="absmiddle" alt="Cancel '.$base->getLang('Dokter').'!" class="curimg" onclick="drop_resusitator('.$doc.');">';
      $tpl->assignDynamic('row5',array(
            'VNM_RESUTITATOR' =>  $drop.' '.$this->_get_doctor_name($base, $doc),
            'VTGL_RESUTITATOR'  =>  $dt->dbtstamp2string($tgl),
            'VSHARE_RESUTITATOR'  => '-a',
            ));
      $tpl->parseConcatDynamic('row5');
    }
  }
  
  function _fill_other_doctor($base, $id,&$tpl)/*{{{*/
  {
    $dt=new DateParse;
    $d = $this->get_var('d');
    if (!$d)  $d=date('d');
    $m = $this->get_var('m');
    if (!$m)  $m=date('m');
    $y = $this->get_var('y');
    if (!$y)  $y=date('Y');
    $tstamp = mktime(date('G'),0,0,$m,$d,$y);
    $tgl = date('Y-m-d',$tstamp);
    
    if($_SESSION['doctor'.$id]) foreach ($_SESSION['doctor'.$id] as $doc)
    {
      $drop = '<img src="images/icon/cancel_admission.gif" border=0 align="absmiddle" alt="Cancel '.$base->getLang('Dokter').'!" class="curimg" onclick="drop_other_doctor('.$doc.', '.$id.');">';
      $tpl->assignDynamic('row'.$id,array(
            'VNM_DOC'.$id =>  $drop.' '.$this->_get_doctor_name($base, $doc),
            'VTGL_DOC'.$id  =>  $dt->dbtstamp2string($tgl),
            'VSHARE'.$id  => '-a',
            ));
      $tpl->parseConcatDynamic('row'.$id);
    }
  }/*}}}*/

  function _fill_persalinan_alat($base,&$tpl)/*{{{*/
  {
    $dt=new DateParse;
    $d = $this->get_var('d');
    if (!$d)  $d=date('d');
    $m = $this->get_var('m');
    if (!$m)  $m=date('m');
    $y = $this->get_var('y');
    if (!$y)  $y=date('Y');
    $tstamp = mktime(date('G'),0,0,$m,$d,$y);
    $tgl = date('Y-m-d',$tstamp);
    
    if(is_array($_SESSION['pers_alat']))
    {
      $ind = 0;
      foreach ($_SESSION['pers_alat'] AS $v)
      {
        $ind++;
        $eqid=intval($v[0]);
        $etid=intval($v[1]);
        $jml_alat=intval($v[2]);
        $doc_id=intval($v[3]);

        $drop = '<img src="images/icon/cancel_admission.gif" border=0 align="absmiddle" alt="Cancel '.$base->getLang('Persalinan').' !" class="curimg" onclick="drop_dokter('.$eqid.');">';
        $nm_alat = $base->dbgetOne("select longname from equipment where eqid='$eqid'");
        $nm_kls = $base->dbgetOne("SELECT a.class_name,c.etid FROM hotel_class a,equipment b, equipment_tarif c WHERE a.hcid=c.hcid AND c.eqid='$eqid' AND c.eqid=b.eqid  AND c.tarif_khusus !='0' and etid='$etid'");
        $obaid= $base->dbgetOne("select obaid from ob_order_alat where eqid='$eqid' and etid='$etid' and regpid='".$this->get_var('regpid')."'");
        $nm_doc = ($doc_id !='')? $this->_get_doctor_name($base,$doc_id): '-';
        $drop = '<img src="images/icon/cancel_admission.gif" border=0 align="absmiddle" alt="Cancel '.$base->getLang('Pemakaian Alat').'!" class="curimg" onclick="drop_alat('.$ind.');">';

        $tpl->assignDynamic('row',array(
              'VNM_ALAT'  => $drop.' '.$nm_alat,
              'VCLASS'  =>  ($nm_kls!='')?$nm_kls:'-',
              'VJML_ALAT' =>  $jml_alat,
              'VNM_DOCT'  =>  $nm_doc
              ));
        $tpl->parseConcatDynamic('row');
      }
    }
    else
    {
      $tpl->assignDynamic('row',array(
              'DROP'  =>  '&nbsp;',
              'VNM_ALAT'  =>  '&nbsp;',
              'VCLASS'  =>  '&nbsp;',
              'VJML_ALAT' =>  '&nbsp;',
              'VNM_DOCT'  =>'&nbsp;'
                ));
      $tpl->parseConcatDynamic('row');
    }

  }/*}}}*/

  function _fill_dokterBdanA($base,&$tpl)/*{{{*/
  {
    if (is_array($_SESSION['docterpembantu'])) $this->_fill_dokter_pembantu($base,$tpl);
    else
    {
      $tpl->assign('row1', '');
              /* dedi: aslinya
              $tpl->assignDynamic('row1',array(
            'VNM_DOC2'  =>  '&nbsp;',
            'VTGL_DOC2' =>  '',
            'VJAM_DOC2' =>  ''
            ));
      $tpl->parseConcatDynamic('row1');
               */
    }

    if (is_array($_SESSION['docterpembantu2'])) $this->_fill_dokter_pembantu2($base,$tpl);
    else
    {
      $tpl->assign('row3', '');
              /* dedi: aslinya
              $tpl->assignDynamic('row3',array(
            'VNM_DOC2A' =>  '&nbsp;',
            'VTGL_DOC2A'  =>  '',
            'VJAM_DOC2A'  =>  ''
            ));
      $tpl->parseConcatDynamic('row3');
               */
    }
    
    if (is_array($_SESSION['anasthesi'])) $this->_fill_anasthesi($base,$tpl);
    else
    {
      $tpl->assign('row2', '');
              /* dedi: aslinya
              $tpl->assignDynamic('row2',array(
          'VNM_DOCA'  =>  '&nbsp;',
          'VTGL_DOCA' =>  '',
          'VJAM_DOCA' =>  ''
          ));
      $tpl->parseConcatDynamic('row2');
               */
    }
    if (is_array($_SESSION['anasthesi2'])) $this->_fill_anasthesi2($base,$tpl);
    else
    {
      $tpl->assign('row4', '');
              /* dedi: aslinya
              $tpl->assignDynamic('row4',array(
          'VNM_DOC2B' =>  '&nbsp;',
          'VTGL_DOCA2B' =>  '',
          'VJAM_DOCA2B' =>  ''
          ));
      $tpl->parseConcatDynamic('row4');
               */
    }
    
    // list doc resusitator
    if (is_array($_SESSION['resusitator'])) $this->_fill_resusitator($base,$tpl);
    else $tpl->assign('row5', '');
    
    // list doc 6     
    if (is_array($_SESSION['doctor6'])) $this->_fill_other_doctor($base, 6,$tpl);
    else $tpl->assign('row6', '');
    
    // list doc 7     
    if (is_array($_SESSION['doctor7'])) $this->_fill_other_doctor($base, 7,$tpl);
    else $tpl->assign('row7', '');    
    
    // list doc 8
    if (is_array($_SESSION['doctor8'])) $this->_fill_other_doctor($base, 8,$tpl);
    else $tpl->assign('row8', '');
  
    // list doc 9
    if (is_array($_SESSION['doctor9'])) $this->_fill_other_doctor($base, 9,$tpl);
    else $tpl->assign('row9', '');
    
    // list doc 10
    if (is_array($_SESSION['doctor10'])) $this->_fill_other_doctor($base, 10,$tpl);
    else $tpl->assign('row10', '');

    // list doc 11
    if (is_array($_SESSION['doctor11'])) $this->_fill_other_doctor($base, 11,$tpl);
    else $tpl->assign('row11', '');

    // list doc 12
    if (is_array($_SESSION['doctor12'])) $this->_fill_other_doctor($base, 12,$tpl);
    else $tpl->assign('row12', '');

  }/*}}}*/
  
  function sub_list_surgery_history($base) /*{{{*/
  {
    $tpl = $base->_get_tpl('patient_surgery_list.html');
    $tpl->defineDynamicBlock('row');
    
    $pid = $this->get_var('pid');
    $sql = "
      SELECT * FROM
      (
        SELECT 'real' AS src,b.pid,a.regpid,a.tgl_operasi,a.log_operasi
             ,b.no_reg
             ,get_doctor_name(a.doctor_id) AS doctor_name
        FROM   or_order a,regpatient b
        WHERE  a.regpid=b.regpid AND a.orrid='1'
             AND a.tgl_selesai IS NOT NULL
             --AND b.is_discharged='t'
             AND b.pid=".$pid."
      
        UNION ALL
        
        SELECT 'migration' AS src,a.mrno,a.regpid,DATE(b.edate),'','('||b.oprno||')','' FROM raw_regp a, raw_operationtheatremst b
        WHERE a.p_register=SUBSTRING(b.visitno,1,1) AND a.p_visitno=SUBSTRING(b.visitno,2,10)::INT
        AND a.mrno=b.mrnno AND a.mrno=$pid
      ) a ORDER BY a.tgl_operasi
            
        ";
    
    $rss= $base->db->Execute($sql);
    $count_row= $rss->RecordCount();
    $p = new TeraNavbar($base);
    $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
    $l= "";
    $links = $p->getlinks("all","on");
    if($count_row > $base->kcfg['maxnum'])
    {
      for ($y = 0; $y < count($links); $y++)
        {
          $l .= $links[$y] ."&nbsp;&nbsp;";
        }
        $tpl->assign('PREVNEXT', $l);
      }else{
      $tpl->assign('PREVNEXT','');
    }
    if ($rs->EOF)
        {
            $tpl->assign('row','');
        }
    while(!$rs->EOF)
    {
      $fungsi = ' <a href="?mod=dok_keperawatan&cmd=list&pid='.$pid.'&regpid='.$rs->fields['regpid'].'&viewonly=yes&'.MYSID.'" onclick="NewWindow(this.href,\'Notes\',1000,800,\'yes\');return false;">
              <img src="images/icon/statbel2.gif" alt="Edit" border="0">
            </a>';
      
      if ($rs->fields['src'] == 'migration')
      {
          $fungsi = ' <a href="?mod=order_or&cmd=view_migration&pid='.$pid.'&regpid='.$rs->fields['regpid'].
            '&viewonly=yes&'.MYSID.'" onclick="NewWindow(this.href,\'Notes\',1000,800,\'yes\');return false;">
              <img src="images/icon/statbel2.gif" alt="Edit" border="0">
            </a>';
      }
      
      $tpl->assignDynamic('row',array(
        'VNO_REG'   => $rs->fields['no_reg'],
        'VORDER_DATE' => $rs->fields['tgl_operasi'],
        'VDR_OPERATOR'  => $rs->fields['doctor_name'],
        'VDIAGNOSA'   => $rs->fields['log_operasi'],
        'VFUNGSI'   => $fungsi,
      ));
      $tpl->parseConcatDynamic('row');
      $rs->moveNext();
    }
    
    // STATIC X
    $tpl->assign(array(
      'TITLE'     => $base->getLang('Daftar Operasi Pasien')." OK",
      'NO_RM'     => $base->getLang('No. RM'),
      'NAME_PATIENT'  => $base->getLang('Nama Pasien'),
      'VNO_RM'    => $this->get_medical_record_id($pid),
      'VNAME_PATIENT' => $this->_get_patient_name($base,$pid),
      
      'NO_REG'    => $base->getLang('No. Registrasi'),
      'ORDER_DATE'  => $base->getLang('Tanggal Operasi'),
      'DR_OPERATOR' => $base->getLang('Dokter Operasi'),
      'DIAGNOSA'    => $base->getLang('Diagnosa'),
      'HASIL'     => $base->getLang('Hasil'),
      'KET'     => '',
      'TUTUP'     => $base->getLang('Tutup'),
    ));
    $this->tpl = $tpl;
  } /*}}}*/

  function sub_view_migration ($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('one_var.html');
    $pid = $this->get_var('pid',0);
    $regpid = $this->get_var('regpid',0);
    loadclass('dateparse');

    $sql = "SELECT format_id_date(b.edate) AS tgl,b.postoperative AS postoperative_b,b.stime ,
      c.preoperative, c.postoperative AS postoperative_c,c.operation,c.emergencystatus,c.complications,c.bloodloss,
      format_id_date(d.odate) AS odate,d.timestarted,d.timeended,d.generalstatus,
      d.localstatus,d.otherstatus,d.spinalstatus,e.assistants,e.scrubnurses
      FROM raw_regp a JOIN raw_operationtheatremst b 
      ON (a.p_register=SUBSTRING(b.visitno,1,1) AND a.p_visitno=SUBSTRING(b.visitno,2,10)::INT AND a.mrno=b.mrnno)
      LEFT JOIN raw_operationtheatrefindings c ON (b.oprno=c.oprno)
      LEFT JOIN raw_operationtheatredetails d ON (b.oprno=d.oprno)
      LEFT JOIN raw_operationtheatrechd e ON (b.oprno=e.oprno)
      WHERE a.mrno=$pid AND a.regpid=$regpid";
    $rs = $base->dbquery($sql);

    $tpl->Assign('ONE',"<table cellspacing=4 colspacing=4 width=100%><tr><td>
        <b>OPERATION</b><br><br>
        <b>Date {$rs->fields['odate']} Time Started {$rs->fields['timestarted']} Time Ended {$rs->fields['timeended']}</b><br><br><br>
        <b>Surgeon :</b> {$rs->fields['assistants']} <br>
        <b>ScrubNurses :</b> {$rs->fields['scrubnurses']} <br><br>
        <br><hl><p align=left><b>DIAGNOSIS</b><br><br>
        <b><ul>Pre-Operative</ul></b><br>
        ".nl2br($rs->fields['preoperative']). "<br><br>
        <b><ul>Post-Operative</ul></b><br>
        ".nl2br($rs->fields['postoperative_c']). "<br><br><br>
        <b>OPERATION</b> {$rs->fields['operation']}<br><br>
        <b>Emergency : </b> {$rs->fields['emergencystatus']}<br><br>
        <b>Complications : </b> {$rs->fields['complications']}<br><br>
        <b>Blood Loss(Estimated) : </b> {$rs->fields['bloodloss']}<br><br><br>
        <b>FINDINGS</b><br>
        ".nl2br($rs->fields['findings']). "<br><br>

        </td></tr></table>
        ")
      ;
    $tpl->parseConcat();
    
    $tpl->Assign('ONE',"<br><hl bgcolor=black><p align=left><b>POST OPERATIVE ORDERS</b>:<br>
        <b>Date:</b> {$rs->fields['tgl']} {$rs->fields['stime']}<br><br>
        ".nl2br($rs->fields['postoperative_b']));
    $tpl->parseConcat();

    $this->tpl = $tpl;
  }/*}}}*/
 
  function sub_edit_detail_operasi($base){

  $tpl = $base->_get_tpl('edit_detail_operasi.html');
//  $base->db->debug =true;
  $ooid = $this->get_var('ooid');
  $ootid = $this->get_var('ootid');
  $pid = $this->get_var('pid');


  $sqd = "SELECT a.*,b.jam_lebih,c.tdkname,b.or_type,
      (SELECT f.nama FROM or_jenis f WHERE f.orjid=c.orjid) AS nama,
      (SELECT g.kategori FROM or_kategori g WHERE g.orkid=c.orkid) AS nama_kat,
      c.orjid, c.nama_dokter_1, c.nama_dokter_2, c.nama_dokter_3, c.nama_dokter_4, c.nama_dokter_5 
      FROM or_order_tdk a,or_order b,or_tindakan c
      WHERE a.ooid=b.ooid 
      AND a.otdkid=c.otdkid 
      AND b.ooid= $ooid";
  $rs = $base->dbQuery($sqd);
  $var_date = explode(' ', $rs->fields['tgl_tindakan']);
  $var_dt = explode('-', $var_date[0]);
  $var_jam = explode(':', $var_date[1]);

  $d = $var_dt[2];
  $m = $var_dt[1];
  $y = $var_dt[0];


  $rs_tipean  = $base->dbquery("SELECT oa_name, oaid FROM or_anastesi ORDER BY oa_name");
  $CBTIPE_ANAS  = $rs_tipean->getMenu2('oaid',$rs->fields['oaid'],true,false,0," id='oaid' class='textbox' ");
  
  $rs_tipeasa   = $base->dbquery("SELECT asa_name, oasaid FROM or_asa ORDER BY asa_name");
  $CBTIPE_ASA = $rs_tipeasa->getMenu2('oasaid',$rs->fields['oasaid'],true,false,0," id='oasaid' class='textbox' ");


    $tgls = "<select name=\"d\" id=\"d\" class=\"textbox\">\r\n".dateparse::get_combo_option_date($d)."</select>&nbsp;-&nbsp;\r\n";
    $tgls .= "<select name=\"m\" id=\"m\" class=\"textbox\">\r\n".dateparse::get_combo_option_month_long($m)."</select>&nbsp;-&nbsp;\r\n";
    $tgls .= "<select name=\"y\" id=\"y\" class=\"textbox\">\r\n".dateparse::get_combo_option_year($y,date('Y')-3,date('Y'))."</select>\r\n";    
  

  $sql_or_type = "SELECT ortype_name, otid FROM or_type ORDER BY urutan";
  $rs_or_type  = $base->dbQuery($sql_or_type);
  $or_type     = $rs_or_type->getMenu2('or_type', $this->get_var('or_type', $rs->fields['or_type']), true, false, 0, 'id="or_type"');

  $sql_use_type = "SELECT utname, utid FROM use_type ORDER BY utid";
  $rs_use_type = $base->dbQuery($sql_use_type);
  $use_type = $rs_use_type->getMenu2('use_type', $this->get_var('use_type', $rs->fields['use_type']), true, false, 0, 'id="use_type" class="textbox"');


  $tpl->assign(array(
    'CMBTPANS'      => $CBTIPE_ANAS,
    'CMBTPASA'      => $CBTIPE_ASA,
    'VOR_TYPE'      => $or_type,
    'VOR_USE'     => $use_type,
    'VTGL'          => $tgls,
    'DETAILTINDAKAN'  => $rs->fields['detail_tindakan'],
    'OOID'        => $ooid,
    'OOTID'       => $ootid,
    'VJAM'          => ($this->get_var('jam', ($var_jam[0] . ':' . $var_jam[1]))=='')?date("H:i"):$this->get_var('jam', ($var_jam[0] . ':' . $var_jam[1])),
  ));

  $this->tpl = $tpl;
  }


  function sub_edit_detail_operasi_act($base){
  $ooid = $this->get_var('ooid');
  $ootid = $this->get_var('ootid');

    $d      = $this->get_var('d');
    $m      = $this->get_var('m');
    $y      = $this->get_var('y');
    $mcid   = $_SESSION['userdata']->pid;
    $tstamp = mktime(date('G'),0,0,$m,$d,$y);
    $tgl    = date('Y-m-d',$tstamp);
    $detail_tindakan = $this->get_var('detail_tindakan');
    $use_type = $this->get_var('use_type');
    $oaid = $this->get_var('oaid');
    $oasaid = $this->get_var('oasaid');
    $or_type = $this->get_var('or_type');

  $sql  = "UPDATE or_order_tdk
            SET 
              tgl_tindakan='".$tgl.' '.$this->get_var('jam2')."',
              detail_tindakan='".$detail_tindakan."',
              use_type='".$use_type."',
              oaid='".$oaid."',
              oasaid='".$oasaid."'
          WHERE ootid=".$ootid;
  $ok   = $base->dbQuery($sql);

  $sql2   = "UPDATE or_order set or_type='".$or_type."' where ooid=".$ooid;
  $ok2  = $base->dbQuery($sql2);

  die("<Script language='javascript'>alert('update sukses!');window.close();</script>");
  }
  
  function sub_order_or_perjanjian_add($base)/*{{{*/
  {
    $base->db->debug = false;   
    $dp = new dateparse;
    $tpl = $base->_get_tpl('perjanjian_order_or.html');
    $regpid = $this->get_var('regpid',-1);
    $pid = $this->get_var('pid');
    $poid = $this->get_var('poid', 0);
    $title = $this->get_var('title');
      $oaid  = $this->get_var('oaid');
      $berat_badan = $this->get_var('berat_badan');
      $tensi_suhu = $this->get_var('tensi_suhu');
      $program_ok = $this->get_var('program_ok');
      $jenis_anestesi = $this->get_var('jenis_anestesi');
      $riwayat_penyakit = $this->get_var('riwayat_penyakit');
      $spo = $this->get_var('spo');

      $def_hcid = $this->get_patient_default_hcid($base,$regpid); 
      $add_hcid = "UNION SELECT class_name,hcid FROM hotel_class WHERE hcid=$def_hcid"; 
    
    $sql_x = "  SELECT a.class_name,a.hcid
          FROM   hotel_class a, hotel_room c, hotel_bed d, regpatient b
          WHERE  a.hcid=c.hcid AND c.hrid=d.hrid AND d.hbid=b.current_bed_nr
               AND b.regpid = $regpid 
          $add_hcid";

    //icep 23-05-2014
      //jika dia kelas bayi (hcid=46) maka, kelas bayi nya tidak di tampilkan karena di GF kelas bayi ikut ke kelas ibunyg
      $cek_hcid = $base->db->GetOne("SELECT a.hcid FROM   hotel_class a, hotel_room c, hotel_bed d, regpatient b
                      WHERE  a.hcid=c.hcid AND c.hrid=d.hrid AND d.hbid=b.current_bed_nr  AND b.regpid = ".$regpid);
      if($cek_hcid=='46'){
           $sql_x = "SELECT class_name,hcid FROM hotel_class WHERE hcid=".$def_hcid;      
      }
      //end icep
      
    $rs_x  = $base->dbQuery($sql_x);        
    $hcid__ = $rs_x->fields['hcid'];
      
    #yahya 13 02 2011
    if($this->get_var('aksi')!='')
    {
      $hcid__ = $var_hcid;
      $sql_y = "SELECT class_name,hcid FROM hotel_class WHERE hcid = $var_hcid";  
      $rs_y  = $base->dbQuery($sql_y);        
    
      $hcid_=$rs_y->fields['class_name'];
    }
    else
    {
      $hcid__ = $rs_x->fields['hcid'];
      $hcid_ = $rs_x->getMenu2('hcid',$def_hcid , true,false, 0, 'class=textbox');
      
    }
    
    $rs_tipean  = $base->dbquery("SELECT oa_name, oaid FROM or_anastesi ORDER BY oa_name");
     $CBTIPE_ANAS = $rs_tipean->getMenu2('oaid',$oaid,true,false,0," id='oaid' class='textbox' ");
    
      $tpl->Assign(array(
    'TITLE'       => $base->getLang($title),
    'Tanggal'     => $base->getLang('Tanggal'),
    'Tindakan'      => $base->getLang('Tindakan'),
    'Dokter OP'     => $base->getLang('Dokter Operator 1'),
    'Dokter OP1'    => $base->getLang('Dokter Operator 2'),
    'Dokter Anastesi' => $base->getLang('Dokter Anastesi'),
    'Dokter Resusitasi' => $base->getLang('Dokter Resusitasi'),
    'Ruangan'     => $base->getLang('Ruangan'),
    'Tipe Operasi'    => $base->getLang('Tipe Operasi'),
    'Tipe Penggunaan' => $base->getLang('Tipe Penggunaan'),
    'Diagnosa'      => $base->getLang('Diagnosa'),
    'Simpan'      => $base->getLang('Tambahkan Operasi'),
    'Tutup'       => $base->getLang('Tutup'),
    'REGPID'      => $regpid,
    'REG_DATE'    => ($regpid != '') ? $base->dbGetOne("SELECT date(reg_date) FROM regpatient WHERE regpid=$regpid") : date('Y-m-d'),
    'PID'       => $pid,
    'POID'              => $poid,
        'PERAWAT'           => $base->getLang('Perawat Pembantu'),
    'Type_Anasthesi'  =>$base->getLang('Type Anastesi'),
    'CMBTPANS'      =>$CBTIPE_ANAS,
    'SID'       => MYSID,
        
    ));
    
    /*$sql = "SELECT a.*  --, b.name_real as dok_op, c.name_real as dok_anas,
              --d.tdkname, e.ortype_name, f.utname, g.room_name
             ,(CASE WHEN DATE(now()) > a.tgl_tindakan THEN true ELSE false END) as berlalu
        FROM perjanjian_ok a 
           --LEFT JOIN person b ON a.doc_id = b.pid
           --LEFT JOIN person c ON a.doc_id_anas = c.pid
           --LEFT JOIN or_tindakan d ON a.otdkid = d.otdkid
           --LEFT JOIN or_type e ON a.otid = e.otid
           --LEFT JOIN use_type f ON a.utid = f.utid
           --LEFT JOIN or_room g ON a.orrid = g.orrid
        WHERE a.pid = ".$pid."
        ORDER BY poid DESC
        LIMIT 1 ";*/
    /*
    $sql = "SELECT a.* ,(CASE WHEN DATE(now()) > a.tgl_operasi THEN true ELSE false END) as berlalu
        FROM perjanjian_operasi a 
        WHERE a.pid = ".$pid."
        ORDER BY poid DESC
        LIMIT 1 ";
    */
    $sql = "SELECT a.*, (CASE WHEN DATE(NOW()) > a.tgl_operasi THEN TRUE ELSE FALSE END) AS berlalu
            FROM perjanjian_operasi a
            WHERE a.poid = ".$poid."
						AND a.regpid IS NULL -- buat_mobile_jkn
      ";
    $rs = $base->dbQuery($sql);

    $rs_ruangan   = $base->dbquery("SELECT room_name,orrid FROM or_room ORDER BY room_name");
    $rs_tipeop    = $base->dbquery("SELECT ortype_name,otid FROM or_type ORDER BY otid");
    $rs_tipeguna  = $base->dbquery("SELECT utname,utid FROM use_type ORDER BY utid");
    $rs_or_tdk    = $base->dbquery("SELECT b.nama||' - '||a.tdkname as tdkname,a.otdkid FROM or_tindakan a, or_jenis b WHERE a.orjid = b.orjid ORDER BY tdkname");
    $rs_dr_or     = $base->dbquery("SELECT nama,pid FROM list_dokter WHERE is_discharged='f' ORDER BY nama");
    $rs_dr_or1    = $base->dbquery("SELECT nama,pid FROM list_dokter WHERE is_discharged='f' ORDER BY nama");
    $rs_dr_anas   = $base->dbquery("SELECT nama,pid FROM list_dokter WHERE is_discharged='f' AND empid IN (SELECT empid FROM doctor_dept WHERE did = 66) ORDER BY nama");
        $rs_nurses         = $base->dbquery("SELECT a.name_real,a.pid FROM person a where a.is_nurse='t' and a.is_del='f' ORDER BY a.name_real");
        $rs_omloop         = $base->dbquery("SELECT a.name_real,a.pid FROM person a where a.is_nurse='t' and a.is_del='f' ORDER BY a.name_real");
        $rs_anastesi         = $base->dbquery("SELECT a.name_real,a.pid FROM person a where a.is_nurse='t' and a.is_del='f' ORDER BY a.name_real");
        $rs_dr_res    = $base->dbquery("SELECT nama, pid FROM list_dokter WHERE is_discharged IS FALSE AND empid IN (SELECT empid FROM doctor_dept WHERE did IN (10, 284)) ORDER BY nama");
    
    
    
    //$mytgl = explode(" ",$rs->fields['tgl_tindakan']);
    
    $tgl_operasi = ($rs->fields['tgl_operasi'] == NULL) ?  date('Y-m-d') : $rs->fields['tgl_operasi'];
    $jam_operasi = ($rs->fields['jam_operasi'] == NULL) ? date('H:i') : $rs->fields['jam_operasi'];
    
    $mydate = explode("-",$tgl_operasi); //explode("-",$mytgl[0]);
    $mytime = explode(":",$jam_operasi); //explode(":",$mytgl[1]);
    
    $h = $mytime[0];
    $i = $mytime[1];
        
    $d  = $mydate[2];
    $m  = $mydate[1];
    $y  = $mydate[0];
    
    // tgl untuk registrasi
    // tgl untuk registrasi
    $tgls = "<select class=\"float\" style=\"width: 13%;\" name=\"d\" class=\"textbox\" id=\"d\">\r\n" .
          dateparse::get_combo_option_date($d) .
        "</select>";

    $tgls .= "<select class=\"float\" style=\"width: 13%;\" name=\"m\" class=\"textbox\" id=\"m\">\r\n" .
          dateparse::get_combo_option_month($m) .
        "</select>";

    $tgls .= "<select class=\"float\" style=\"width: 15%;\" name=\"y\" class=\"textbox\" id=\"y\">\r\n" .
          dateparse::get_combo_option_year($y,date('Y'),date('Y')+1) .
        "</select>";

    $tgls .= '<span class="float fas fa-clock prepend"></span><select class="float" style="width: 13%;" name="h" class="textbox" id="h">'.$dp->get_combo_option_hour($h).'</select>';
    $tgls .= '<select class="float" style="width: 13%;" name="i" class="textbox" id="i">'.$dp->get_combo_option_minute($i).'</select>';

    $tgl_selesai = "<select class=\"float\" style=\"width: 13%;\" name=\"d2\" class=\"textbox\">\r\n" .
                dateparse::get_combo_option_date($d) .
            "</select>";

    $tgl_selesai .= "<select class=\"float\" style=\"width: 13%;\" name=\"m2\" class=\"textbox\">\r\n" .
                dateparse::get_combo_option_month($m) .
            "</select>";

    $tgl_selesai .= "<select class=\"float\" style=\"width: 15%;\" name=\"y2\" class=\"textbox\">\r\n" .
              dateparse::get_combo_option_year($y,date('Y'),date('Y')+1) .
            "</select>\r\n";

    $tgl_selesai .= '<span class="float fas fa-clock prepend"></span><select class="float" style="width: 13%;" name="h2" class="textbox">'.$dp->get_combo_option_hour($h).'</select>';
    $tgl_selesai .= '<select class="float" style="width: 13%;" name="i2" class="textbox">'.$dp->get_combo_option_minute($i).'</select>';
        
    if($rs->fields['berlalu'] == 't')
      $berlalu = "<div class='listing'>
              <blink>
                <font color='red'>
                  <strong>".$base->getLang('Perjanjian Operasi sudah lewat. Apakah anda ingin melanjutkan?')."</strong>
                </font>
              </blink>
            </div>";
    else
      $berlalu = "";

    $tpl->defineDynamicBlock('data');
    if ( $rs->fields['poid'] )
    {
      $q = "SELECT a.otdkid, b.tdkname FROM perjanjian_or_order_rencana_tdk a JOIN or_tindakan b ON b.otdkid = a.otdkid WHERE a.poid = " . $rs->fields['poid'];
      $r = $base->dbQuery($q);

      if ($r->EOF) $tpl->assign('data', '');

      while ( !$r->EOF )
      {
        $tpl->assignDynamic('data', array(
          'vid'       => $r->fields['otdkid'],
          'vtindakan' => $r->fields['tdkname'],
        ));

        $tpl->parseConcatDynamic('data');
        $r->moveNext();
      }
    }
       
      $tpl->Assign(array(
      'MSG'       => $berlalu,
      'VTanggal'      => $tgls,   
      'VTanggal_selesai'      => $tgl_selesai,    
      'VRuangan'      => $rs_ruangan->getmenu2('orrid',$rs->fields['orrid'],true,false,0,'id="orrid" class="textbox"'),
      'VTipe'       => $rs_tipeop->getmenu2('otid',$rs->fields['otid'],true,false,0,'id="otid" class="textbox"'),
      //B: buat_mobile_jkn
      // 'VPenggunaan'   => $rs_tipeguna->getmenu2('utid',$rs->fields['utid'],true,false,0,'id="utid" class="textbox"'),
      'VPenggunaan'   => $rs_tipeguna->getmenu2('utid',$rs->fields['use_type'],true,false,0,'id="utid" class="textbox"'),
      //E: buat_mobile_jkn
      'VTindakan'     => $rs_or_tdk->getmenu2('or_tdk',$rs->fields['otdkid'],true,false,0,'id="or_tdk" class="textbox" style="width:90%;"'),
      'VDokter OP'    => $rs_dr_or->getmenu2('dok_or_op',$rs->fields['dr_operator'],true,false,0,'id="dok_or_op" class="textbox"'),
      'VDokter OP1'   => $rs_dr_or1->getmenu2('dok_or_op1','',true,false,0,'id="dok_or_op1" class="textbox"'),
      'VDokter Anastesi'  => $rs_dr_anas->getmenu2('dok_or_anas',$rs->fields['dr_anas'],true,false,0,'id="dok_or_anas" class="textbox"'),
            'VNURSES'           => $rs_nurses->getmenu2('nurses',$rs->fields['nurses'],true,false,0,'id="nurses" class="textbox"'),
            'VOMLOOP'           => $rs_omloop->getmenu2('omloop',$rs->fields['omloop'],true,false,0,'id="omloop" class="textbox"'),
            'VANASTESI'           => $rs_anastesi->getmenu2('anastesi',$rs->fields['anastesi'],true,false,0,'id="anastesi" class="textbox"'),
            'VDokter Resusitasi'=> $rs_dr_res->getmenu2('dok_or_res', $rs->fields['dr_resusitasi'], true, false, 0, 'id="dok_or_res" class="textbox"'),
        'VDiagnosa'     => $rs->fields['diagnosa'],
        'vberat_badan' => $berat_badan,
        'vtensi_suhu' => $tensi_suhu,
        'vprogram_ok' => $program_ok,
        // 'vjenis_anestesi' => $jenis_anestesi,
        'CBTIPE_ANAS' => $CBTIPE_ANAS,
        'vriwayat_penyakit' => $riwayat_penyakit,
        'blm_ada_spo' => ($spo == '0') ? 'checked' : '',
        'ada_spo' => ($spo == '1') ? 'checked' : '',
        'VKELAS'  =>  $hcid_, 
        'KET_KELAS' => $base->getLang('Kelas yang dipilih akan mempengaruhi tarif operasi'),
        'KELAS'   => $base->getLang('Kelas'),
        'VLAMA_OK'    => $rs->fields['estimasi_waktu'],
        'KTHER'   => $rs->fields['keterangan_her'],
    ));
      $this->tpl = $tpl;
  }/*}}}*/
  
    function sub_addnew_or_dari_perjanjian($base)/*{{{*/
  {
    # if($_SESSION['userdata']->pid==1) $base->db->debug = true;

    $pid = $this->get_var('pid');
    $regpid = $this->get_var('regpid');   
    $poid = $this->get_var('poid', 0);
    $doc_id = $this->get_var('dok_or_op');
        $doc_id1 = $this->get_var('dok_or_op1');      
    $doc_id_anas = $this->get_var('dok_or_anas'); 
    $dok_id_res = $this->get_var('dok_or_res'); 
        $nurses = $this->get_var('nurses'); 
        $omloop = $this->get_var('omloop');
        $anastesi =$this->get_var('anastesi');
        $is_her =$this->get_var('is_her','f');
        $lama_ok   = $this->get_var('lama_ok','0');

    $tdk_list = $this->get_var('tdk_list');
    
    //die($doc_id.':'.$doc_id_anas);  
    $msg = "";
    
    if($this->get_var('orrid') == '') $msg = $base->getLang('Ruangan belum dipilih.');
    if($this->get_var('otid') == '') $msg = $base->getLang('Tipe Operasi belum dipilih.');
    if($this->get_var('utid') == '') $msg = $base->getLang('Tipe Penggunaan belum dipilih.');
    # if($this->get_var('or_tdk') == '') $msg = $base->getLang('Tindakan belum dipilih.');
    if($this->get_var('dok_or_op') == '') $msg = $base->getLang('Dokter Operator belum dipilih.');

    if ($msg != "")
    {
      die("<script type='text/javascript'>
            alert('".$msg."');
            window.location.replace('?mod=order_or&cmd=order_or_perjanjian_add&pid=".$pid."&regpid=".$regpid."&poid=".$poid."&".MYSID."');
          </script>");
    }

    $tgl = $this->get_var('y').'-'.$this->get_var('m').'-'.$this->get_var('d').' '.$this->get_var('h').':'.$this->get_var('i').':00';
    $tgl_selesai = $this->get_var('y2').'-'.$this->get_var('m2').'-'.$this->get_var('d2').' '.$this->get_var('h2').':'.$this->get_var('i2').':00';
    
    $base->db->beginTrans();
    
    // ORDER    
    $record = array();
        $tmpooid=$base->dbGetOne("SELECT max(ooid) as ooid from or_order where regpid='".$regpid."'");
        $tgl_mulai = date('d-m-Y H:i:s', strtotime($tgl));
        $wkt_akhir = $base->dbGetOne("SELECT TO_TIMESTAMP('$tgl_mulai', 'DD-MM-YYYY hh24:mi:ss') + interval '$lama_ok minutes'"); 
     
    //$record['ooid'] = $ooid;
    $record['is_odc'] = 'f';
    $record['regpid'] = $regpid;
    $record['doctor_id'] = $base->dbGetOne("SELECT doctor_id FROM regpatient WHERE regpid=$regpid");
    $record['tgl_operasi'] = $record['tgl_operasi_tmp'] = $record['wkt_mulai'] = $tgl;
    $record['log_operasi'] = $this->get_var('otdiagnosa');
    $record['create_id'] = $_SESSION['userdata']->pid;  
    $record['modify_id'] = $_SESSION['userdata']->pid;    
    $record['orrid'] = $this->get_var('orrid');
    $record['otdkid'] = $this->get_var('or_tdk',null);        
    $record['or_type'] = $this->get_var('otid');
    $record['use_type'] = $this->get_var('utid');
    # $record['tgl_selesai']      = $tgl_selesai; # penyesuaian OMNI, saat update registrasi tidak langsung diselesaikan order OK nya
    $record['berat_badan'] = $this->get_var('berat_badan');
    $record['tensi_suhu'] = $this->get_var('tensi_suhu');
    $record['program_ok'] = $this->get_var('program_ok');
    $record['riwayat_penyakit'] = $this->get_var('riwayat_penyakit');
    $record['spo'] = $this->get_var('spo');
    $record['doc_op'] = $doc_id;
    $record['jenis_anestesi'] = $this->get_var('oaid');
    $record['hcid']         = $this->get_var('hcid');
    $record['status_approve'] = 1;
    $record['wkt_selesai'] = $wkt_akhir;
    $record['estimasi_waktu'] = $lama_ok;
    $record['approve_by'] = $_SESSION['userdata']->pid;
    
    //$record['aoid'] =$this->get_var('oaid');
    
    if($tmpooid!='')
        {
      $ooid = $tmpooid; 
      $record['ooid'] = $ooid;
      $sql = "SELECT * FROM or_order WHERE ooid=$ooid ";
      $rs = $base->dbquery($sql);
      $sql = $base->db->getUpdateSQL($rs,$record);
      $ok = $base->dbquery($sql);   
    }  
        else{ 
      //sql insert or_order   
      $ooid = $base->dbgetone("SELECT NEXTVAL('or_order_ooid_seq')"); 
      $record['ooid'] = $ooid;
      $sql = "SELECT * FROM or_order WHERE ooid= -1";
      $rs = $base->dbquery($sql);
      $sql = $base->db->getInsertSQL($rs,$record);
      $ok = $base->dbquery($sql);          
    }
    
    
    // TINDAKAN

    # yg ini dikomen, di omni pakai konsep baru, yaitu masukan dulu ke rencana tindakan

    /*$ootid = $base->dbgetone("SELECT NEXTVAL('or_order_tdk_ootid_seq')");
    $recordtdk['ooid']         = $ooid;
    $recordtdk['ootid']      = $ootid;
    $recordtdk['otdkid']     = $this->get_var('or_tdk');  
    $recordtdk['tgl_tindakan'] = $tgl;
    $recordtdk['hcid']         = $this->get_var('hcid');  
    $recordtdk['create_id']    = $_SESSION['userdata']->pid;    
    $recordtdk['modify_id']    = $_SESSION['userdata']->pid;    
    $recordtdk['mode']         = 0;     
    $recordtdk['is_her']         = $is_her;   
    $recordtdk['discount']         = 100; 
        $recordtdk['or_type'] = $this->get_var('otid'); //dadang  
    $recordtdk['oaid']  =$this->get_var('oaid');//dadang
    $recordtdk['keterangan_her']  =$this->get_var('keteranganher');//dadang
    if($ok) 
    {           
      $sql = "SELECT * FROM or_order_tdk WHERE ootid= -1";
      $rs  = $base->dbquery($sql);
      $sql = $base->db->getInsertSQL($rs,$recordtdk);          
      $ok  = $base->dbquery($sql);  
    }*/

    if ( $tdk_list )
    {
      foreach ($tdk_list as $k => $v)
      {
        $q = "INSERT INTO or_order_rencana_tdk(ooid,otdkid) VALUES($ooid,$v)";
        $ok = $base->dbQuery($q);

        if ( !$ok )
          break;
      }
    }
    
    // DOKTER OPERATOR
    /*
      if($doc_id1!='')
    {
        $persen=50;
    }
    else
    {
      $persen=100;
    }
    
    $sql = "INSERT INTO or_order_dokter(doctor_id,ooid,is_asisten,modify_id,create_id,ootid,prosentase,status_dokter,docref_id) VALUES($doc_id,$ooid,'f',".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",$ootid,$persen,1,$doc_id)";
    $ok = $base->dbquery($sql);   
    
    if($doc_id1!='')
    {
        $sql = "INSERT INTO or_order_dokter(doctor_id,ooid,is_asisten,modify_id,create_id,ootid,prosentase,status_dokter,docref_id) VALUES($doc_id1,$ooid,'f',".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",$ootid,$persen,1,$doc_id1)";
        $ok = $base->dbquery($sql);   
    }
    
    // DOKTER ANASTESI
    if ($doc_id_anas!='') {
      $sql = "INSERT INTO or_order_dokter(doctor_id,ooid,is_anastesi,is_asisten,modify_id,create_id,ootid,prosentase,status_dokter) VALUES($doc_id_anas,$ooid,'t','f',".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",$ootid,100,2)";
      $ok = $base->dbquery($sql); 
    }

    // DOKTER RESUSITASI
    if ($dok_id_res != '') {
      $sql = "INSERT INTO or_order_dokter (doctor_id, ooid, is_resusitasi, is_asisten, modify_id, create_id, ootid, prosentase, status_dokter)
          VALUES($dok_id_res, $ooid, 't', 'f', ".$_SESSION['userdata']->pid.", ".$_SESSION['userdata']->pid.", $ootid, 100, 2)";
      $ok = $base->dbquery($sql); 
    }

         if($nurses!='')
         {
            $sql = "INSERT INTO or_order_dokter(doctor_id,ooid,is_asisten,modify_id,create_id,ootid,status_dokter) VALUES($nurses,$ooid,'t',".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",$ootid,3)";
        $ok = $base->dbquery($sql);       
      
         }
         
     if($omloop!='')
         {
            $sql = "INSERT INTO or_order_dokter(doctor_id,ooid,is_asisten,modify_id,create_id,ootid,status_dokter) VALUES($omloop,$ooid,'t',".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",$ootid,10)";
        $ok = $base->dbquery($sql);       
      
         }
         
          if($anastesi!='')
         {
            $sql = "INSERT INTO or_order_dokter(doctor_id,ooid,is_asisten,modify_id,create_id,ootid,status_dokter) VALUES($anastesi,$ooid,'t',".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",$ootid,4)";
        $ok = $base->dbquery($sql);
         }
         */
     
    $sql = "UPDATE or_order SET is_valid = 't' WHERE ooid = ".$ooid;
    $ok = $base->dbquery($sql); 

    $sql = "UPDATE perjanjian_operasi SET regpid = $regpid WHERE poid = ".$poid;
    if ($ok) $ok = $base->dbQuery($sql);

    //B: buat_mobile_jkn
    if($ok){
      LoadClass('modules.webservice');
      $tpr    = new webservice($base);
      $ok     = $tpr->sub_send_jkn_ok($base,'tambah_tindakan_janji','',$regpid);
    } 
    //E: buat_mobile_jkn

    if($base->db->debug)
    {
      $base->db->rollBackTrans();
      die('END OF DEBUGING');
    } 
    
    if($ok) 
    {
      $base->db->commitTrans();
      die("<script>window.opener.location.reload();window.close();</script>");
    }
    else
    {
      $base->db->rollBackTrans();
      die("<script>alert('Gagal menyimpan data.');window.close();</script>");
    } 
  }/*}}}*/
  
  function sub_cek_room_ok ($base) /*{{{*/
  {
    #if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

    $from = $this->get_var('from');
    $type_ok = $this->get_var('type_ok');
    $orrid = $this->get_var('orrid');

    if ($from == 'room_ok') {
      $cek_orrid = $base->dbGetone("SELECT is_mata FROM or_room WHERE orrid = ".$orrid);
      $type_ok = $cek_orrid == 't' ? 2 : 1;
    } elseif ($from == 'type_ok') {
      if ($type_ok == 2)
        $orrid = $base->dbGetone("SELECT orrid FROM or_room WHERE is_mata = 't'");
      elseif ($type_ok == 1)
        $orrid = $base->dbGetone("SELECT orrid FROM or_room WHERE is_mata != 't'");
    }

    $dtJSON[] = array('status'  => '1');
    $dtJSON[] = array(
      'msg'     => $msg,
      'orrid'   => $orrid,
      'type_ok' => $type_ok,
    );

    die(json_encode($dtJSON));
  } /*}}}*/

  function sub_autocomplete_get_op_tdk($base)
  {
    $q = $this->get_var('q');

    $r = $base->dbQuery("SELECT a.otdkid AS id, a.tdkname AS value
                        FROM or_tindakan a
                        WHERE a.is_active = 't' AND LOWER(a.tdkname) LIKE LOWER('%$q%')
                        ORDER BY a.tdkname");
    while ( !$r->EOF )
    {
      echo $r->fields['value']."|".$r->fields['id']."\n";
      $r->moveNext();
    }

    die();
  }

 function sub_check_is_doctor_for_ok($base) {
    $pid = $this->get_var('pid');
    $q = $base->dbQuery("SELECT is_doctor, pid FROM person WHERE pid IN ({$pid})");
    while(!$q->EOF) {
      $list_is_doctor[$q->fields['pid']] = $q->fields['is_doctor'];
      $q->moveNext();
    }
    $j['pid'] = $pid;

    if(array_search("t",$list_is_doctor)) {
      //Berarti Ada Yg Is_doctornya true
      $j['is_doctor_included'] = true;
      $j['pid_is_doctor'] = array_keys($list_is_doctor, "t");
    } else {
      $j['is_doctor_included'] = false;
    }
    // echo print_r($list_is_doctor);
    die(json_encode($j));

  }

}

?>

