<?php
/**
 * Luki R <luki@terakorp.com>
 * Last edited by luki on 2004-01-01
 * Edited: Firman Wandayandi <firman@php.net>, 2004/12/03 14:34:25
*/
loadClass('navbar.teranavbar');
loadClass('dateparse');
class Equipment extends MasterData
{
  var $tpl = "";
  var $modname = "Equipment";

  //parameter 'base' is a caller class that extends base class
  function equipment(&$base,$submenu="")/*{{{*/
  {
    if (!defined("BASE_LOADED")) die("equipment: base class not loaded");

    //run parent's constructor
    $this->MasterData($base,$submenu);

    return $this;
  }/*}}}*/

  function sub_view_flow($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('module_flow.html');
    $tpl->assign('IMG','images/equipment_flow.png');
    $this->tpl = $tpl;
	}/*}}}*/

  function sub_equipment_menu($base)/*{{{*/
  {
    $tpl = $base->_get_tpl("sub_menu.html");
    $tpl->defineDynamicBlock('lst');

		$tpl->Assign('SUBMODULE',$base->getLang($this->modname));
    $menus = array(
      $base->getLang('Jurnal')=> '?mod=keuangan_gl&cmd=jurnal&' . SID,
      $base->getLang('Laporan') => '?mod=keuangan_gl&cmd=laporan&' . SID,
      $base->getLang('Setup C.O.A') => '?mod=keuangan_gl&cmd=coa&' . SID);

    foreach ($menus as $k=>$v)
    {
      $tpl->assignDynamic('lst',array(
        'AHREF' => $v,
        'TITLE' => $k));
      $tpl->parseConcatDynamic('lst');
    }
    $this->tpl = $tpl;
  }/*}}}*/

	function sub_list($base)/*{{{*/
	{
	
		#$base->db->debug=true;
		$tpl = $base->_get_tpl('masterdata_equipment_list.html');
		$tpl->defineDynamicBlock(array('row'));

		$periode_id = $base->dbgetone("SELECT MAX(periode_id) FROM periode_tarif WHERE periode_start <= NOW()");
		
		$medis = '';
		$nonmedis = '';    	
		
		$mod  = $this->get_var('mod','');
		$from = $this->get_var('from','');
		if($from == 'crm'){
			$from_crm = 'none';
		}else{
			$from_crm = '';
		}
		$tpl->Assign(array(
		'from_crm' 	=> $from_crm,
		'from' 		=> $from,
		'mod' 		=> $mod,
		));  
		
		
		$is_medical = $this->get_var('is_medical');    
		if ($is_medical == '') $is_medical = 't';
		if ($is_medical == 't')
		{
		  $medis = 'selected';
		  $tit   = 'Medis';
		}
		else
		{
		  $nonmedis = 'selected';
		  $tit   = 'Non Medis';
		}
        
		$sql_fg = "SELECT fgname,fgid FROM firm_group ORDER BY fgname";
		$rs_fg  = $base->dbQuery($sql_fg);
		
		$fgid = $this->get_var("fgid", $rs_fg->fields["fgid"]);
		
		$cbfg =  $rs_fg->getMenu2('fgid',$fgid,false,false,0, 'id="fgid" class="textbox"');

		$status = $this->get_var("status", 't');
		$rst = $base->dbQuery("SELECT 'All','x' UNION ALL SELECT 'Aktif','t' UNION ALL SELECT 'Nonaktif','f'");
		$CBSTATUS =  $rst->getMenu2('status',$status,false,false,0, 'id="status" class="textbox"');
		
		$tpl->Assign(array(
		'SID' => MYSID,
		'EDIT' => $base->getLang('Edit'),
		'TAMBAH' => $base->getLang('Tambah'),
		'ISMEDIS' => $is_medical,
		'MEDIS' => $medis,
		'NONMEDIS' => $nonmedis,
		'CBSTATUS' => $CBSTATUS,
		'FGID'=>$fgid,
		'ISMED'=>$is_medical,
		'SNAME' => $base->getLang('Nama'),
		'LNAME' => $base->getLang('Nama Lengkap'),
		'OPUNIT' => $base->getLang('Satuan Pakai'),
		'TARIF_ALAT' => $base->getLang('Tarif Umum'),
		'TARIF_ALAT_P' => $base->getLang('Tarif Perusahaan'),
		//'TARIF_DOKTER' => $base->getLang('Dokter'),
		//'TARIF_BAHAN' => $base->getLang('Bahan'),
		'TARIF_LAIN' => $base->getLang('Khusus'),
		'TARIF' => $base->getLang('Tarif'),
		'NO' => $base->getLang('No.'),
		'LIST' => $base->getLang('List Peralatan '.$tit),
		'TIPE_ITEM' => $base->getLang('Kategori Peralatan'),
		'Medis'=>$base->getLang('Medis'),
		'FUNGSI'=>$base->getLang('Fungsi'),
		'DOKTER'=>$base->getLang('Dokter'),
		'RS'=>$base->getLang('RS'),
		'JP'=>$base->getLang('JP'),
		'OTHER'=>$base->getLang('OTHER'),
		'FIRMGRUP'=>$base->getLang('Tipe Perusahaan'),
		'CBFIRMGRUP'=>$cbfg,
		'PARAMM'=> 1,
		));
		
		if ($fgid){
			$sql1 = " AND b.fgid={$fgid}";
		}
		
		//tambahan erik pencarian
		$keysearch = $this->get_var("key", "");
		$tpl->Assign(array(
		'vkey'  => $keysearch,
		));
		if($keysearch==""){
			$addsql = "";
		}else{
			$addsql = "
			AND (upper(shortname) like upper('%$keysearch%') OR
				 upper(longname) like upper('%$keysearch%'))";
		}

		if ($status!='x') {
			$addsql .= "AND a.is_aktif = '".$status."'";
		}
		
		$sql = "SELECT a.*,b.cost_dr, b.cost_other,
						b.sales_rs, b.cost_jp, b.fgid 
				FROM equipment a
					LEFT JOIN equipment_tarif b 
						ON (b.eqid=a.eqid AND b.hcid=0 AND b.periode_id = $periode_id {$sql1} ) 
				WHERE a.is_medical='$is_medical' $addsql
				ORDER BY a.longname";
		//echo "<pre>$sql</pre>";
		$rss= $base->db->Execute($sql);
		if ($rss) $count_row= $rss->RecordCount();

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
				$tpl->assign('PREVNEXT',$l);
			}else{
			$tpl->assign('PREVNEXT','');
		}

		if($rs->EOF)
		{	
			$tpl->assign('row','');
		}

		
		$no = ($this->get_var('row')*$base->kcfg['maxnum'])+1;
		while (!$rs->EOF)
		{
			($rs->fields['tarif_alat'] != '0')? $tarif_alat = $this->format_money($base,$rs->fields['tarif_alat']): $tarif_alat = "-";
			($rs->fields['tarif_alat_p'] != '0')? $tarif_alat_p  = $this->format_money($base,$rs->fields['tarif_alat_p']) : $tarif_alat_p = "-";
			$dp = new dateparse;
	        if($rs->fields['eqid'] !=''){
	            $user_edit = $base->dbQuery("SELECT a.name_real,b.modify_time from person a, equipment_tarif b where a.pid=b.modify_id AND b.eqid=".$rs->fields['eqid']." ORDER BY b.modify_time DESC LIMIT 1");
	            $tgl_edit  = $dp->dbtstamp2stringlong($user_edit->fields['modify_time']);
	            $history_edit = $user_edit->fields['name_real'].'<br> <p1 style="color:red"> [ '.$tgl_edit.' ] </p1>';
	        }
      		$tpl->assignDynamic('row', array(
			'VNO' =>$no,
			'SID' => MYSID,
			'ISMEDICAL' => $is_medical,
			'FGID'=>$fgid,
			'VSNAME' => $rs->fields['shortname'],
			'VID_KONSOL' => $rs->fields['id_konsol'],
			'VOPUNIT' => $rs->fields['opunit'],
			'LIHAT' => ($rs->fields['is_ctg']!='t')?$base->getLang('tarif'):'',
			'VEQID' => $rs->fields['eqid'],
			'VBANA'   => ($rs->fields['is_aktif']!='t')? 'AKTIFKAN' : 'NON-AKTIFKAN',
      		'ISAKTIF' => ($rs->fields['is_aktif']=='t')? 'f' : 't',
			'VDOKTER' => $this->format_money($base,$rs->fields['cost_dr']),
			'VRS' =>$this->format_money($base,$rs->fields['sales_rs']),
			'VJP' => $this->format_money($base,$rs->fields['cost_jp']),
			'VOTHER' => $this->format_money($base,$rs->fields['cost_other']),
			'VLNAME' => $rs->fields['longname'],
			'url_lihat'=> '?mod=masterdata_equipment_khusus&cmd=edit_tarif&eqid='.$rs->fields['eqid'].'&from='.$from.'&'.MYSID,
			'VHISTORY_EDIT' 	=>$user_edit->fields['modify_time'] !='' ? $history_edit : '',
			));
			$tpl->parseConcatDynamic('row');
			$no++;
			$rs->moveNext();
    	}
		$this->tpl = $tpl;
	}/*}}}*/

	function sub_edit_status_aktif($base)/*{{{*/
  {
		//$base->db->debug=true;
		$eqid = $this->get_var("eqid");
		$is_medical = $this->get_var("is_medical");
		$is_aktif = $this->get_var("is_aktif");

		$base->db->beginTrans;
		$date = date("d-m-Y  H:i:s");
		$loginid = $this->S['userdata']->pid;

		//var_dump($is_aktif);
		$rec["is_aktif"] = $is_aktif;
		$rec["modify_time"] = $date;
		$rec["modify_id"]   = $loginid;

		$sql = "SELECT * FROM equipment WHERE eqid=".$eqid;
			$rs = $base->dbquery($sql);
		$sql_add = $base->db->getUpdateSQL($rs, $rec);
			$ok = $base ->dbQuery($sql_add);

		if($base->db->debug==true){
			$base->db->rollBackTrans();
			die('DEBUG');
		}

		$url = "?mod=masterdata_equipment&cmd=list&".MYSID;
		if($ok)
			{
			$base->db->commitTrans();
			echo "<script>alert('Proses pengaktifan / nonaktifan berhasil');";
			echo "window.location.replace('$url');";
			echo "</script>";
		}
		else
		{
			$base->db->rollBackTrans();
			echo "<script>alert('Proses pengaktifan / nonaktifan gagal');";
			echo "window.location.replace('$url')";
			echo "</script>";
		}
  }/*}}}*/

	function sub_default_coa_equipment($base)/*{{{*/
	{
		$base->db->debug = true;
		$tpl = $base->_get_tpl('masterdata_default_coa_equipment.html');

		$sql = "SELECT * FROM default_coa_alat ";
		$rs  = $base->dbquery($sql);
		while (!$rs->EOF) {
			$ket_coa = str_replace(" ", "_", $rs->fields['ket_coa']);
			$defaultcoa[$rs->fields['setcoa']]=$rs->fields['coaid'];
			$rs->moveNext();
		}


		$gmtid = ($this->get_var('gmtid')== '')? $rs->fields['gmtid']: $this->get_var('gmtid');

		$coa = $base->dbquery("SELECT coalesce(coacode || ' :: ' || coaname),coaid
								FROM gl_coa
								WHERE coacode LIKE '4%' AND allow_post=TRUE
								ORDER BY coacode");
        $coaout = $coa->getMenu2("coaid",$defaultcoa['coaid'],false,false,0,'class="textbox"');
		
		
		$coa = $base->dbquery("SELECT coalesce(coacode || ' :: ' || coaname),coaid
								FROM gl_coa
								WHERE coacode LIKE '4%' AND allow_post=TRUE
								ORDER BY coacode");
        $coain = $coa->getMenu2("coaid_inpatient",$defaultcoa['coaid_inpatient'],false,false,0,'class="textbox"');		


		$coa_cinp = $base->dbquery("SELECT coalesce(coacode || ' :: ' || coaname),coaid
								FROM gl_coa
								WHERE ( coacode LIKE '4%' or coacode LIKE '5%')
								AND allow_post=TRUE
								ORDER BY coacode");
        $coacostinp = $coa_cinp->getMenu2("coaid_cost_inpatient",$defaultcoa['coaid_cost_inpatient'],false,false,0,'class="textbox"');


		$coa_cost = $base->dbquery("SELECT coalesce(coacode || ' :: ' || coaname),coaid
								FROM gl_coa
								WHERE ( coacode LIKE '4%' or coacode LIKE '5%')
								AND allow_post=TRUE
								ORDER BY coacode");
        $coacost = $coa_cost->getMenu2("coaid_cost",$defaultcoa['coaid_cost'],false,false,0,'class="textbox"');

		$coa = $base->dbquery("SELECT coalesce(coacode || ' :: ' || coaname),coaid
								FROM gl_coa
								WHERE coacode LIKE '4%' AND allow_post=TRUE
								ORDER BY coacode");
        $coajpin = $coa->getMenu2("coaid_cost_jp_in",$defaultcoa['coaid_cost_jp_in'],false,false,0,'class="textbox"');
		
		$coa->movefirst();	
        $coajpout = $coa->getMenu2("coaid_cost_jp_out",$defaultcoa['coaid_cost_jp_out'],false,false,0,'class="textbox"');	
		
		// bahp
		$coa->movefirst();	
        $coabahpin = $coa->getMenu2("coaid_sales_bahp_in",$defaultcoa['coaid_sales_bahp_in'],false,false,0,'class="textbox"');
		$coa->movefirst();	
        $coabahpout = $coa->getMenu2("coaid_sales_bahp_out",$defaultcoa['coaid_sales_bahp_out'],false,false,0,'class="textbox"');
		
		// other
		$coa->movefirst();	
        $coaotherin = $coa->getMenu2("coaid_cost_other_in",$defaultcoa['coaid_cost_other_in'],false,false,0,'class="textbox"');
		$coa->movefirst();	
        $coaotherout = $coa->getMenu2("coaid_cost_other_out",$defaultcoa['coaid_cost_other_out'],false,false,0,'class="textbox"');

        // doctor
		$coa->movefirst();	
        $coadoctorin = $coa->getMenu2("coaid_doctor_in",$defaultcoa['coaid_doctor_in'],false,false,0,'class="textbox"');
		$coa->movefirst();	
        $coadoctorout = $coa->getMenu2("coaid_doctor_out",$defaultcoa['coaid_doctor_out'],false,false,0,'class="textbox"');

		$coa->movefirst();  
		$coamcu_sales = $coa->getMenu2("coaid_mcu_sales",$defaultcoa['coaid_mcu_sales'],true,false,0,'class="textbox"');

		$coa_cost->movefirst(); 
		$coamcu_cost = $coa_cost->getMenu2("coaid_mcu_cost",$defaultcoa['coaid_mcu_cost'],true,false,0,'class="textbox"');
	
		$coa->movefirst(); 
	    $coa_doctor_mcu = $coa->getMenu2("coaid_doctor_mcu",$defaultcoa['coaid_doctor_mcu'],true,false,0,'class="textbox"');

		$coa_prov = $base->dbquery("SELECT coalesce(coacode || ' :: ' || coaname),coaid
								FROM gl_coa
								WHERE coacode LIKE '2%' AND allow_post=TRUE
								ORDER BY coacode");
        $coaprov = $coa_prov->getMenu2("coaid_provision",$defaultcoa['coaid_provision'],false,false,0,'class="textbox"');

		$tpl->assign(array(
			'COAIDIN'	=>	$base->getLang('COA INCOME INPATIENT'),
			'COAIDOUT'	=>	$base->getLang('COA INCOME OUTPATIENT'),

			'COACOSTOUT'	=>	$base->getLang('COA COST OUTPATIENT'),
			'COACOSTINP'	=>	$base->getLang('COA COST INPATIENT'),

			'COAJPIN'		=>	$base->getLang('COA JP INPATIENT'),
			'COAJPOUT'		=>	$base->getLang('COA JP OUTPATIENT'),

			'COABAHPIN'		=>	$base->getLang('COA BAHP INPATIENT'),					
			'COABAHPOUT'	=>	$base->getLang('COA BAHP OUTPATIENT'),

			'COAOTHERIN'	=>	$base->getLang('COA OTHER INPATIENT'),					
			'COAOTHEROUT'	=>	$base->getLang('COA OTHER OUTPATIENT'),

			'COADOCTORIN'	=>	$base->getLang('COA DOCTOR INPATIENT'),					
			'COADOCTOROUT'	=>	$base->getLang('COA DOCTOR OUTPATIENT'),

			'COAMCU_SALES'  =>  $base->getLang('COA MCU SALES'),
			'COAMCU_COST' =>  $base->getLang('COA MCU COST'),
			'COADOCTORMCU' =>  $base->getLang('COA MCU DOCTOR'),

			'COAPROV'	=>	$base->getLang('COA PROVISION'),

			'VCOAIDIN'		=>  $coain,
			'VCOAIDOUT'		=>  $coaout,

			'VCOACOST'		=>  $coacost,
			'VCOACOSTINP'	=>  $coacostinp,

			'VCOAJPIN'		=>  $coajpin,
			'VCOAJPOUT'		=>  $coajpout,	

			'VCOABAHPIN'	=>  $coabahpin,					
			'VCOABAHPOUT'	=>  $coabahpout,

			'VCOAOTHERIN'	=>  $coaotherin,					
			'VCOAOTHEROUT'	=>  $coaotherout,

			'VCOADOCTORIN'	=>  $coadoctorin,					
			'VCOADOCTOROUT'	=>  $coadoctorout,

			'VCOAMCU_SALES' => $coamcu_sales,
			'VCOAMCU_COST'  => $coamcu_cost,
			'VCOAMCU_DOCTOR'  => $coa_doctor_mcu,

			'VCOAPROV'		=>  $coaprov,
		));

		$this->tpl = $tpl;
	}/*}}}*/

	function sub_default_coa_equipment_act($base)/*{{{*/
	{
		//$base->db->debug = true;
		$record = $this->P;

		unset($record['submit']);

		//$this->myprint_r($record);

		$base->db->beginTrans();
		$ok = true;

		if(!empty($record))
		{
			foreach ($record as $var => $data) 
			{
				if($data=='') $data = 'NULL';

				$sqlu = "UPDATE default_coa_alat SET coaid = ".$data." WHERE setcoa = '".$var."' ";
				if($ok) $ok = $base->dbquery($sqlu);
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
			$error_msg = 'Data telah disimpan.';
		}
		else
		{
			$base->db->rollBackTrans();	
			$error_msg = 'Data GAGAL disimpan.';
		}
	
		die("<script>alert('".$error_msg."');window.location.replace('?mod=masterdata_equipment&cmd=default_coa_equipment&".MYSID."');</script>");

		die('SINI');
	}/*}}}*/

	function sub_add_equipment($base)/*{{{*/
	{
	
		$tpl = $base->_get_tpl('masterdata_edit_equipment.html');
		$eqid = $this->get_var('eqid');
        $act = $this->get_var('act');
		
        if($act == 'edit'){
            $sql = "SELECT shortname,longname FROM equipment WHERE eqid=$eqid";
    		$rs  = $base->dbquery($sql);
            $lname = $rs->fields['longname'];
            $tpl->assign(array(
			'shortname_asli' => $rs->fields['shortname'],
    		'TITLE'		=> $base->getLang('Edit Peralatan'),
            'TDK_NAME'	=> $base->getLang('Nama Tindakan'),
            'VTDK_NAME'	=> $lname,
            ));
        }else{
            $tpl->assign(array(
			'shortname_asli' => '',	
    		'TITLE'		=> $base->getLang('Tambah Peralatan'),
            'TDK_NAME'	=> $base->getLang(''),
            'VTDK_NAME'	=> $base->getLang(''),
            ));
        }
		
        $is_medical = $this->get_var('is_medical');
		if($this->get_var('msg') != '') $msg ="".$base->getLang('Data tidak bisa di hapus, berhubungan dengan data lain')." !";

		($is_medical == 't' || $is_medical == '')? $tipes = $base->getLang('Medis'): $tipes = $base->getLang('Non Medis');
		$del = "<input name=\"button\" type=\"button\" class=\"buttons\"onClick=\"window.location.replace"; 
		$del .= "('?mod=masterdata_equipment&cmd=act_add_equipment&is_medical=".$is_medical."&eqid=".$eqid."&act=del&".SID."');\" value=\"Delete\">";
		
		if($act == 'edit')
		{
			$sql = "select * from equipment where eqid='$eqid'";
			$rs  = $base->dbquery($sql);
		} else {

			$sql = "SELECT * FROM default_coa_alat ";
			$rs  = $base->dbquery($sql);
			$defaultcoa = array();
			while (!$rs->EOF) 
			{
				$rs->fields['coaid'] = $rs->fields['coaid'] == '' ? 0 : $rs->fields['coaid'];
				$defaultcoa[]= $rs->fields['coaid'].' as '.$rs->fields['setcoa'];
				$rs->moveNext();
			}

			$sql = 'SELECT '.implode(",", $defaultcoa);
			$rs  = $base->dbquery($sql);
		}

		$gmtid = ($this->get_var('gmtid')== '')? $rs->fields['gmtid']: $this->get_var('gmtid');

		$coa = $base->dbquery("SELECT coalesce(coacode || ' :: ' || coaname),coaid
								FROM gl_coa
								WHERE coacode LIKE '4%' AND allow_post=TRUE
								ORDER BY coacode");
        $coaout = $coa->getMenu2("coaid",$rs->fields['coaid'],false,false,0,'class="textbox"');
		
		
		$coa = $base->dbquery("SELECT coalesce(coacode || ' :: ' || coaname),coaid
								FROM gl_coa
								WHERE coacode LIKE '4%' AND allow_post=TRUE
								ORDER BY coacode");
        $coain = $coa->getMenu2("coaid_inpatient",$rs->fields['coaid_inpatient'],false,false,0,'class="textbox"');		

//add dikdik
		$coa_prov = $base->dbquery("SELECT coalesce(coacode || ' :: ' || coaname),coaid
								FROM gl_coa
								WHERE coacode LIKE '2%' AND allow_post=TRUE
								ORDER BY coacode");
        $coaprov = $coa_prov->getMenu2("coaid_provision",$rs->fields['coaid_provision'],false,false,0,'class="textbox"');



		$coa_cinp = $base->dbquery("SELECT coalesce(coacode || ' :: ' || coaname),coaid
								FROM gl_coa
								WHERE ( coacode LIKE '4%' or coacode LIKE '5%')
								AND allow_post=TRUE
								ORDER BY coacode");
        $coacostinp = $coa_cinp->getMenu2("coaid_cost_inpatient",$rs->fields['coaid_cost_inpatient'],false,false,0,'class="textbox"');


		$coa_cost = $base->dbquery("SELECT coalesce(coacode || ' :: ' || coaname),coaid
								FROM gl_coa
								WHERE ( coacode LIKE '4%' or coacode LIKE '5%')
								AND allow_post=TRUE
								ORDER BY coacode");
        $coacost = $coa_cost->getMenu2("coaid_cost",$rs->fields['coaid_cost'],false,false,0,'class="textbox"');



		//end add dikdik
		
		// JP		
		$coa = $base->dbquery("SELECT coalesce(coacode || ' :: ' || coaname),coaid
								FROM gl_coa
								WHERE coacode LIKE '4%' AND allow_post=TRUE
								ORDER BY coacode");
        $coajpin = $coa->getMenu2("coaid_cost_jp_in",$rs->fields['coaid_cost_jp_in'],false,false,0,'class="textbox"');
		
		$coa->movefirst();	
        $coajpout = $coa->getMenu2("coaid_cost_jp_out",$rs->fields['coaid_cost_jp_out'],false,false,0,'class="textbox"');	
		
		// bahp
		$coa->movefirst();	
        $coabahpin = $coa->getMenu2("coaid_sales_bahp_in",$rs->fields['coaid_sales_bahp_in'],true,false,0,'class="textbox"');
		$coa->movefirst();	
        $coabahpout = $coa->getMenu2("coaid_sales_bahp_out",$rs->fields['coaid_sales_bahp_out'],true,false,0,'class="textbox"');
		
		// other
		$coa->movefirst();	
        $coaotherin = $coa->getMenu2("coaid_cost_other_in",$rs->fields['coaid_cost_other_in'],false,false,0,'class="textbox"');
		$coa->movefirst();	
        $coaotherout = $coa->getMenu2("coaid_cost_other_out",$rs->fields['coaid_cost_other_out'],false,false,0,'class="textbox"');

        // doctor
		$coa->movefirst();	
        $coadoctorin = $coa->getMenu2("coaid_doctor_in",$rs->fields['coaid_doctor_in'],false,false,0,'class="textbox"');
		$coa->movefirst();	
        $coadoctorout = $coa->getMenu2("coaid_doctor_out",$rs->fields['coaid_doctor_out'],false,false,0,'class="textbox"');

	  	$coa->movefirst();  
    	$coamcu_sales = $coa->getMenu2("coaid_mcu_sales",$rs->fields['coaid_mcu_sales'],true,false,0,'class="textbox"');

	    $coa_cost->movefirst(); 
	    $coamcu_cost = $coa_cost->getMenu2("coaid_mcu_cost",$rs->fields['coaid_mcu_cost'],true,false,0,'class="textbox"');
	
	    $coa->movefirst(); 
	    $coa_doctor_mcu = $coa->getMenu2("coaid_doctor_mcu",$rs->fields['coaid_doctor_mcu'],true,false,0,'class="textbox"');

		$tarif_khusus_ask = '<a href="?mod=harga_khusus_askes&cmd=masterdata_equipment_askes&eqid='.$eqid.'&'.MYSID.'" OnClick="NewWindow(this.href,\'equipment\',\'550\',\'500\',\'yes\');return false;"><img src="images/icon/rp.gif" alt="'.$base->getLang('Lihat Harga Khusus').'" width="16" height="16" border="0" align="absmiddle"></a>';
		$tpl->assign(array(
					'COAIDIN'	=>	$base->getLang('COA INCOME INPATIENT'),
					'COAIDOUT'	=>	$base->getLang('COA INCOME OUTPATIENT'),
					'COAPROV'	=>	$base->getLang('COA PROVISION'),
					'COACOSTOUT'	=>	$base->getLang('COA COST OUTPATIENT'),
					'COACOSTINP'	=>	$base->getLang('COA COST INPATIENT'),
					
					'COAJPIN'		=>	$base->getLang('COA JP INPATIENT'),
					'COAJPOUT'		=>	$base->getLang('COA JP OUTPATIENT'),					
					'COABAHPIN'		=>	$base->getLang('COA BAHP INPATIENT'),					
					'COABAHPOUT'	=>	$base->getLang('COA BAHP OUTPATIENT'),					
					'COAOTHERIN'	=>	$base->getLang('COA OTHER INPATIENT'),					
					'COAOTHEROUT'	=>	$base->getLang('COA OTHER OUTPATIENT'),
					'COADOCTORIN'	=>	$base->getLang('COA DOCTOR INPATIENT'),					
					'COADOCTOROUT'	=>	$base->getLang('COA DOCTOR OUTPATIENT'),
				    'COAMCU_SALES'  =>  $base->getLang('COA MCU SALES'),
		          	'COAMCU_COST' =>  $base->getLang('COA MCU COST'),
		          	'COADOCTORMCU' =>  $base->getLang('COA MCU DOCTOR'),
			
					'VCOAIDIN'	=>  $coain,
					'VCOAIDOUT'	=>  $coaout,
					'VCOAPROV'	=>  $coaprov,
					'VCOACOST'	=>  $coacost,
					'VCOACOSTINP'	=>  $coacostinp,
					
					'VCOAJPIN'		=>  $coajpin,
					'VCOAJPOUT'		=>  $coajpout,					
					'VCOABAHPIN'	=>  $coabahpin,					
					'VCOABAHPOUT'	=>  $coabahpout,					
					'VCOAOTHERIN'	=>  $coaotherin,					
					'VCOAOTHEROUT'	=>  $coaotherout,
					'VCOADOCTORIN'	=>  $coadoctorin,					
					'VCOADOCTOROUT'	=>  $coadoctorout,

			        'VCOAMCU_SALES' => $coamcu_sales,
			        'VCOAMCU_COST'  => $coamcu_cost,
			        'VCOAMCU_DOCTOR'  => $coa_doctor_mcu,

					'SID' 		=>  SID,
					'ACCTYPE' 	=>  $tipes,
					'ISMEDICAL' =>  $is_medical,
					'SNAME' 	=>  $base->getLang('Nama / Kode Alat'),
					'OPUNIT' 	=>  $base->getLang('Satuan Pakai'),
					'LNAME' 	=>  $base->getLang('Nama Formal Alat'),
					'REQDOC'	=>  $base->getLang('Membutuhkan Dokter'),
					'ISOKSI'	=>  $base->getLang('Oksigen'),
					'BATAL' 	=>  $base->getLang('Batal'),
					'SUBMIT' 	=>  $base->getLang('simpan'),
					'Ya'		=>  $base->getLang('Ya'),
					'Tidak'		=>  $base->getLang('Tidak'),
					));
		if($act == 'edit')
		{
			$tpl->Assign(array(
					'MSG' => ($this->errmsg!='') ? "<br>".$this->errmsg." " .$msg."<br>" : '',
					'OPS'   => $base->getLang('Edit Peralatan').' ',
					'VLNAME' => $rs->fields['longname'],
					'VID_KONSOL'    => $rs->fields['id_konsol'],
					'VREQDOC_T'	=> ($rs->fields['is_req_doctor']=='t')?'checked':'',
					'VREQDOC_F'	=> ($rs->fields['is_req_doctor']=='f')?'checked':'',
					'VIS_OKS_T'	=> ($rs->fields['is_oksigen']=='t')?'checked':'',
					'VIS_OKS_F'	=> ($rs->fields['is_oksigen']=='f')?'checked':'',
					'VOPUNIT' => $rs->fields['opunit'],
					'VSNAME' => $rs->fields['shortname'],
					'SUBMIT' => $base->getLang(' Edit '),
					'VEQID'  =>$eqid,
					'VACT' =>'edit',
					'VDELETE' => $del,
					'VCTG'=>($rs->fields['is_ctg']=='t')?'checked':'',
					'VNONE'=>($rs->fields['is_ctg']=='t')?'':'none',
					'VNONE1'=>($rs->fields['is_ctg']!='t')?'':'none',
					'VCHKGROSSNET'=>($rs->fields['is_gross_net']=='t')?'checked':'',
			));
		}
		else
		{
			
			$tpl->Assign(array(
				'MSG' => $this->errmsg,
				'VSNAME' => $this->get_var('shortname'),
				'OPS'   => $base->getLang('Tambah Peralatan').' ',
				'VLNAME' => $this->get_var('longname'),
				'VREQDOC_T'	=> '',
				'VREQDOC_F'	=> 'checked',					
				'VOPUNIT' => $this->get_var('opunit'),
				'VEQID'  =>'',
				'VACT' =>'add',
				'VDELETE' => '',
				'VCTG'=>'',
				'VNONE'=>'none',
				'VNONE1'=>'',
				'VCHKGROSSNET'=>($rs->fields['is_gross_net']=='t' || $rs->fields['is_gross_net']=='')?'checked':'' //26.08.2020
			));
		}

		$this->tpl = $tpl;
	}/*}}}*/

	function _cek_shortname(&$base, $shortname, $mode, $eqid=''){
		$cekshortname = $base->dbGetOne("select count(*) from equipment where lower(shortname) = '".strtolower($shortname)."'");
		if($cekshortname>0){
			if($mode=='add')
				die("<script language=\"javascript\">
				alert('Nama / Kode Alat sudah ada, silahkan ganti kode yang lain');
				window.location.replace('?mod=masterdata_equipment_edit&is_medical=t&".MYSID."');
				</script>");
			else
				die("<script language=\"javascript\">
				alert('Nama / Kode Alat sudah ada, silahkan ganti kode yang lain');
				window.location.replace('?mod=masterdata_equipment_edit&cmd=edit_equipment&eqid=".$eqid."&is_medical=t&act=edit&".MYSID."');
				</script>");
		}
	}
	
	function sub_act_add_equipment($base)/*{{{*/
	{
	//	$base->db->debug = true;
		$eqid 		= $this->get_var('eqid');
		$coain 		= $this->get_var('coaid');
		$coaout 	= $this->get_var('coaid_inpatient');
		$coaprov 	= $this->get_var('coaid_provision');
		$coacost 	= $this->get_var('coaid_cost');
		$coacostinp = $this->get_var('coaid_cost_inpatient');
		
		$coaid_cost_jp_in		= $this->get_var('coaid_cost_jp_in');
		$coaid_cost_jp_out		= $this->get_var('coaid_cost_jp_out');
		$coaid_sales_bahp_in	= $this->get_var('coaid_sales_bahp_in');
		$coaid_sales_bahp_out	= $this->get_var('coaid_sales_bahp_out');
		$coaid_cost_other_in	= $this->get_var('coaid_cost_other_in');
		$coaid_cost_other_out	= $this->get_var('coaid_cost_other_out');
		
		$coaid_doctor_in	= $this->get_var('coaid_doctor_in');
		$coaid_doctor_out	= $this->get_var('coaid_doctor_out');
		$coaid_doctor_mcu	= $this->get_var('coaid_doctor_mcu');
		
		$is_medical = $this->get_var('is_medical');
		$is_gross_net = $this->get_var('is_gross_net');
    	$record = $this->P;
		
/*		
		foreach($this->P as $k=>$v){
			$record[$k] = $v;
		}
		echo '<pre>';
		print_r($record);
		echo '<pre>';
*/
    	$record['is_ctg'] = $this->get_var('is_ctg','f');	
		if(strtolower($this->get_var('act')) == 'edit')
		{
			if($this->P['shortname_asli']!=$this->P['shortname']){
				$this->_cek_shortname($base,$this->P['shortname'],'edit',$eqid);
			}
			
			$rs = $base->dbquery("SELECT * FROM equipment WHERE eqid='$eqid' ");
			$sql = $base->db->getUpdateSQL($rs,$record);
			if($sql != '')
				$rs = $base->dbquery($sql);
		}	
		elseif(strtolower($this->get_var('act')) == 'add')
		{
			if($this->P['shortname_asli']!=$this->P['shortname']){
				$this->_cek_shortname($base,$this->P['shortname'],'add','');
			}
			$record['eqid'] = '';
			unset($record['eqid']);
			$rs = $base->dbquery('SELECT * FROM equipment');
			$sql = $base->db->getInsertSQL($rs,$record);
			if($sql != '')
				$rs = $base->dbquery($sql);		
		}
		elseif(strtolower($this->get_var('act')) == 'del')
		{
			$rs = $base->dbquery("select eqid from equipment_tarif where eqid='$eqid'");
			if(!$rs->EOF)
			{
				die("<script language=\"javascript\">window.location.replace('?mod=masterdata_equipment_edit&eqid=".$eqid."&act=edit&is_medical=".$is_medical."&msg=error&".MYSID."');</script>");
			}
			$base->dbquery("DELETE FROM equipment WHERE eqid='$eqid'");
		}
		// break;	
		if (!$rs)
		{
			$this->errmsg = $base->db->errorMsg() . "<br>";
			die();
		}
		
		die('<script language="javascript">
			window.opener.location.reload();
			window.close();
			</script>');    
   
	}/*}}}*/
            
    function sub_edit_tarif($base)/*{{{*/
    {
		#$base->db->debug=true;
        $tpl = $base->_get_tpl('masterdata_list_tarif_equipment.html');
        $mode = $this->get_var("mode");
		$fgid = $this->get_var("fgid",1);
        $eqid = intval($this->get_var('eqid'));
		$is_medical = $this->get_var('is_medical');
        
		$curr_periode_id = $base->dbgetone("select MAX(periode_id) FROM periode_tarif WHERE periode_start <= now()");	
		$periode_id = $this->get_var('periode_id',$curr_periode_id);	
		$sql4 = "SELECT periode_name||' [Start : '||to_char(periode_start,'dd-Mon-yyyy hh24:mi:ss')||']',periode_id 
			 FROM periode_tarif ORDER BY periode_start DESC";
		$rs4  = $base->dbQuery($sql4);
		$cmb_periode =  $rs4->getMenu2('periode_id',$periode_id,false,false,0, 'id="periode_id" class="textbox"');		
		
		$tpl->Assign(array(
			'Periode' => $base->getLang('Periode'),
			'CMBPERIODE' => $cmb_periode,
			'PERIODE_ID' => $periode_id,
		));

        $sql_fg = "SELECT fgname,fgid FROM firm_group";
        $rs_fg  = $base->dbQuery($sql_fg);
        $cbfg   =  $rs_fg->getMenu2('fgid',$fgid,false,false,0, 'id="fgid" class="textbox"');
        
        $sql = "SELECT longname FROM equipment WHERE eqid=$eqid";
		$rs  = $base->dbquery($sql);
        $tdkname = $rs->fields['longname'];
        
		$from = $this->get_var('from','');
		if($from == 'crm'){
			$from_crm = 'none';
		}else{
			$from_crm = '';
		}

        //tampilan atas atas
        $tpl->Assign(array(
		'from'		=> $from,
		'from_crm'	=> $from_crm,
        'TITLE'		=> $base->getLang('Tarif Peralatan'),
        'TDK_NAME'	=> $base->getLang('Nama Tindakan'),
        'VTDK_NAME'	=> $tdkname,
        'FIRMGRUP'  => $base->getLang('Tarif Group Perusahaan'),//Tipe Perusahaan'),
        'CBFG'      => $cbfg,
        'PARAMACT'  => "mod=masterdata_equipment_khusus&cmd=edit_tarif&".MYSID,
        'PARAM'     => str_replace("&mode=edit", "", $_SERVER["QUERY_STRING"])."&mode=edit",
        'PARAMF'    => str_replace("&fgid={$fgid}", "", $_SERVER["QUERY_STRING"]),
        ));
        
        //header tabel
        $tpl->Assign(array(
        'KELAS'		=> $base->getLang('Nama Kelas'),
        'DOKTER'	=> $base->getLang('Tarif Dokter'),
        'RS'		=> $base->getLang('Tarif RS'),
        'JP'		=> $base->getLang('JP'),
        'BAHP'		=> $base->getLang('BAHP'),
        'OTHER'		=> $base->getLang('OTHER'),
        'THARGA'	=> $base->getLang('TOTAL'),
        'KSO'		=> $base->getLang('KSO'),
        'SKB'		=> $base->getLang('SKB'),
	    'IURBAYAR'	=> $base->getLang('Iurbayar'),
        ));
        $tpl->assign(array(
        "AddEdit" => $base->getLang('Add/Edit'),
        "Tutup"   => $base->getLang('Tutup'),
        "SID"     => MYSID,
        "EQID"    => $eqid,
        "FGID"    => $fgid
        ));

        if ($mode=="edit")
        { 
            $batal = $base->getLang('Batal');
            $tpl->assign("SUBMIT", "<input type=\"submit\" name=\"submit\" value=\"submit\" class=\"btn btn-primary\">");
            //$tpl->assign("BATAL", "<input type=\"button\" name=\"batal\" value=\"{$batal}\" id=\"batal\"  class=\"btn btn-default\">");
        }
        else
        {
        	if($from == 'crm')
            	$tpl->assign("SUBMIT", "");
            else
            	$tpl->assign("SUBMIT", '<input class="btn btn-primary" type="button" name="submitBtn3" value="'.$base->getLang('Add/Edit').' " id="addedit" />');
            //$tpl->assign("BATAL", "");
        }
        
        $tpl->defineDynamicBlock(array('row'));
		
		$use_skb=$base->db->getOne("select coalesce(use_skb,'f') as skb from firm_group where fgid=".$fgid);
        if($use_skb=='f'){
    		$tpl->assign(array( 'VIEWASKES'	=> "none" ));
    	}
    
        $sql = "SELECT a.hcid,a.class_name,
                        b.cost_dr, b.cost_other,
                        b.sales_rs, b.cost_jp, b.fgid,
						b.sales_bahp, b.kso,
                        b.etid, b.tarif_khusus, b.unit_cost,
                        b.skb, (b.tarif_khusus - b.skb) as iurbayar  
                FROM hotel_class a 
						LEFT JOIN equipment_tarif b  ON (a.hcid=b.hcid AND b.eqid='{$eqid}' AND b.fgid={$fgid}) AND periode_id = ".$periode_id."
    			WHERE a.is_delete IS false
    			ORDER BY a.urutan";
    	$rs = $base->dbquery($sql);
        if ($rs->EOF)
        {
          $tpl->Assign('row','');
        }
        $width = "width: 90px";
        $i     = 0; 
        while (!$rs->EOF)
        {
			// sales rs itu gabungan, jadi kalau di pisah harus di kurangi
			$mysalesrs  = $rs->fields['sales_rs'] - $rs->fields['cost_jp'] - $rs->fields['sales_bahp']- $rs->fields['cost_other'];
			
            $klasname = $rs->fields['class_name'] ? $rs->fields['class_name'] : "0";
            $costdr   = $rs->fields['cost_dr'] ? $this->format_money2($base, $rs->fields['cost_dr']) : "0";
            $costjp   = $rs->fields['cost_jp'] ? $this->format_money2($base, $rs->fields['cost_jp']) : "0";
            $sales_bahp   = $rs->fields['sales_bahp'] ? $this->format_money2($base, $rs->fields['sales_bahp']) : "0";
            $costoth  = $rs->fields['cost_other'] ? $this->format_money2($base, $rs->fields['cost_other']) : "0";
            $salesrs  = $mysalesrs ? $this->format_money2($base, $mysalesrs) : "0";
            $kso  		= $rs->fields['kso'] ? $this->format_money2($base, $rs->fields['kso']) : "0";
			$unit_cost  		= $rs->fields['unit_cost'] ? $this->format_money2($base, $rs->fields['unit_cost']) : "0";
            $etid     = $rs->fields['etid'];
            $hcid     = $rs->fields['hcid'];
            $total    = $this->format_money($base,$rs->fields['tarif_khusus']);
            $skb      = $rs->fields['skb'] ? $this->format_money2($base, $rs->fields['skb']) : "0";                    
            $iurbayar = $rs->fields['iurbayar'] ? $this->format_money2($base, $rs->fields['iurbayar']) : "0";  
            
            $i++;
            if ($mode=="edit")
            {     
                $hcid_text = "<input type=\"hidden\" name=\"hcid[]\" value=\"{$hcid}\" /> ";
                $etid_text = "<input type=\"hidden\" name=\"etid[]\" value=\"{$etid}\" /> ";  
                $etid_text .= "<input type=\"hidden\" name=\"periode_id[]\" value=\"{$periode_id}\" /> ";  
                
                $costdr   = $rs->fields['cost_dr'];
                $costjp   = $rs->fields['cost_jp'];
                $sales_bahp   = $rs->fields['sales_bahp'];
                $costoth  = $rs->fields['cost_other'];
                $salesrs  = $mysalesrs ? $mysalesrs : '';
                $total    = $rs->fields['tarif_khusus'];     
                $skb      = $rs->fields['skb'];                  
                $iurbayar = $rs->fields['iurbayar'];
                          
                $costdr   = "<input style=\"{$width}\" type=\"text\" name=\"cost_dr[]\"    value=\"".$costdr."\"   id=\"cost_dr".$i."\"    onchange=\"re_cal(".$i.")\" onkeypress=\"return cek_angka(event);\" /> ";
                $costjp   = "<input style=\"{$width}\" type=\"text\" name=\"cost_jp[]\"    value=\"".$costjp."\"   id=\"cost_jp".$i."\"    onchange=\"re_cal(".$i.")\" onkeypress=\"return cek_angka(event);\" /> ";
                $sales_bahp = "<input style=\"{$width}\" type=\"text\" name=\"sales_bahp[]\"    value=\"".$sales_bahp."\"   id=\"sales_bahp".$i."\"    onchange=\"re_cal(".$i.")\" onkeypress=\"return cek_angka(event);\" /> ";
                $costoth  = "<input style=\"{$width}\" type=\"text\" name=\"cost_other[]\" value=\"".$costoth."\"  id=\"cost_other".$i."\" onchange=\"re_cal(".$i.")\" onkeypress=\"return cek_angka(event);\" /> ";
                $salesrs  = "<input style=\"{$width}\" type=\"text\" name=\"sales_rs[]\"   value=\"".$salesrs."\"  id=\"sales_rs".$i."\"   onchange=\"re_cal(".$i.")\" onkeypress=\"return cek_angka(event);\" /> ";
                $total    = "<input style=\"{$width}\" type=\"text\" name=\"total[]\"      value=\"".$total."\"    id=\"total".$i."\"      readonly=\"readonly\" onkeypress=\"return cek_angka(event);\" /> ";
                $kso    = "<input style=\"{$width}\" type=\"text\" name=\"kso[]\"      value=\"".$kso."\"    id=\"kso".$i."\"   onkeypress=\"return cek_angka(event);\"   /> ";
				$unit_cost    = "<input style=\"{$width}\" type=\"text\" name=\"unit_cost[]\"      value=\"".$unit_cost."\"    id=\"unit_cost".$i."\"   onkeypress=\"return cek_angka(event);\"   /> ";
                $skb      = "<input style=\"{$width}\" type=\"text\" name=\"skb[]\"        value=\"".$skb."\"      id=\"skb".$i."\"        onchange=\"re_cal(".$i.")\" onkeypress=\"return cek_angka(event);\" /> ";
                $iurbayar = "<input style=\"{$width}\" type=\"text\" name=\"iurbayar[]\"   value=\"".$iurbayar."\" id=\"iurbayar".$i."\"   readonly=\"readonly\" /> ";
            }
            
            $tpl->assignDynamic('row', array(
				'CNAME'   => $klasname,
				'VDOKTER' => $hcid_text.$etid_text.$costdr,
				'VRS'     => $salesrs,
				'VJP'     => $costjp,
				'VBAHP'	  => $sales_bahp,
				'VOTHER'  => $costoth,
				'VTHARGA' => $total,
				'VKSO' 		=> $kso,
				'VUNIT_COST' => $unit_cost,
				'VSKB'	  => $skb,
				'VIURBAYAR'=> $iurbayar,
				'from_crm'	=> $from_crm,
            ));
            $tpl->parseConcatDynamic('row');
            $rs->moveNext();
        }
		$this->tpl = $tpl;
    }/*}}}*/
  
    function sub_act_edit_tarif($base)/*{{{*/
    {
        $etid       = $this->get_var("etid");
        $cost_dr    = $this->get_var("cost_dr");
        $cost_jp    = $this->get_var("cost_jp");
        $sales_bahp    = $this->get_var("sales_bahp");
        $cost_other = $this->get_var("cost_other");
        $sales_rs   = $this->get_var("sales_rs");  
        $kso    = $this->get_var("kso");
		$unit_cost    = $this->get_var("unit_cost");
        $skb        = $this->get_var("skb");
       
        $hcid = $this->get_var("hcid");  
        $fgid = $this->get_var("fgid");  
        $eqid = $this->get_var("eqid"); 
        $date = date("d-m-Y  H:i:s");
        $loginid = $_SESSION['userdata']->pid;
				
		$periode_id = $this->get_var('periode_id');
		$periode_start = $base->dbgetone("SELECT periode_start FROM periode_tarif WHERE periode_id = ".$periode_id);
		$is_active = $base->dbgetone("SELECT is_active FROM periode_tarif WHERE periode_id = ".$periode_id);
        
        $ok = true;      
        for ($i=0; $i<(count($etid)); $i++)
        { 
            if (!$ok) break;
            $rec["cost_dr"]      = ($cost_dr[$i]);
            $rec["cost_jp"]      = ($cost_jp[$i]);
            $rec["sales_bahp"]   = ($sales_bahp[$i]);
            $rec["cost_other"]   = ($cost_other[$i]);
            $rec["sales_rs"]     = ($sales_rs[$i]) + ($cost_jp[$i]) + ($sales_bahp[$i]) + ($cost_other[$i]);
            $rec["tarif_khusus"] = $rec["cost_dr"] + $rec["sales_rs"];
            $rec["kso"]          = ($kso[$i]);
			$rec["unit_cost"]          = ($unit_cost[$i]);
            $rec["skb"]          = ($skb[$i]);
            
            if ($etid[$i])
            {
                $rec["modify_time"] = $date;
                $rec["modify_id"] = $loginid;
                
                $sql = "SELECT * FROM equipment_tarif WHERE etid=".$etid[$i];
                $rs = $base->dbquery($sql);
            	$sql_add = $base->db->getUpdateSQL($rs, $rec);	   
                $ok = $base ->dbQuery($sql_add);         
            }else{
                $rec["hcid"] = $hcid[$i];
                $rec["fgid"] = $fgid;
                $rec["eqid"] = $eqid;
				
                $rec["periode_id"] 		= $periode_id;
                $rec["periode_start"] 	= $periode_start;
                $rec["is_active"]		= $is_active;
                
                $rec["modify_time"] = $rec["create_time"] = $date;
                $rec["modify_id"] = $rec["create_id"]  = $loginid;
                
                $sql = "SELECT * FROM equipment_tarif WHERE 1=2";
                $rs = $base->dbquery($sql);
            	$sql_add = $base->db->getInsertSQL($rs, $rec);	   
                $ok = $base ->dbQuery($sql_add);
            }
            $rec = "";unset($rec);
        }
        #$base->db->debug = true;
        if($ok)
        {
            $base->db->commitTrans();
            echo "<script>alert('data berhasil disimpan');";
            echo "window.location.replace('?mod=masterdata_equipment_khusus&cmd=edit_tarif&eqid={$eqid}&fgid={$fgid}&".MYSID."');";
            echo "</script>";
        }
        else
        {
            $base->db->rollBackTrans();
            echo "<script>alert('data gagal disimpan')";
            echo "window.location.replace('?mod=masterdata_equipment_khusus&cmd=edit_tarif&eqid={$eqid}&fgid={$fgid}&".MYSID."')";
            echo "</script>";
        }     
    }/*}}}*/
  
  //function sub_edit_tarif($base)/*{{{*/
  /*{
		if($this->get_var('act') == 'edit'){
			$tpl = $base->_get_tpl('masterdata_edit_tarif_equipment.html');

			$tpl->assign(array(
						'SUBMIT'=> $base->getLang('Submit'),
						'VACT'	=> "list",
						'BATAL' => $base->getLang('Batal'),
						'HREF'	=> "?mod=masterdata_equipment&cmd=act_edit_tarif",
						
						));

		}else{
		  $tpl = $base->_get_tpl('masterdata_list_tarif_equipment.html');
			$tpl->Assign(array(
						'SUBMIT'=> $base->getLang('Edit'),
						'VACT'=> "edit",
						'BATAL' => $base->getLang('Tutup'),
						'HREF'	=> "?mod=masterdata_equipment_khusus&cmd=edit_tarif"
						));
		}
        
        $fgid = $this->get_var("fgid",1);
        
        $sql_fg = "SELECT fgname,fgid FROM firm_group";
        $rs_fg  = $base->dbQuery($sql_fg);
        $cbfg =  $rs_fg->getMenu2('fgid',$fgid,false,false,0, 'id="fgid" class="textbox"');
    
        $tpl->assign(array('DOKTER'=>$base->getLang('Tarif Dokter'),
          'RS'=>$base->getLang('Tarif RS'),
          'JP'=>$base->getLang('Tarif Pelayanan'),
          'OTHER'=>$base->getLang('Tarif Lain'),
          'THARGA'=>$base->getLang('Total Harga'),
          'FGID'=>$fgid,
          'FIRMGRUP'=>$base->getLang('Tipe Perusahaan'),
          'CBFG'=>$cbfg,
          'PARAMF'=>str_replace("&fgid={$fgid}", "", $_SERVER["QUERY_STRING"]),
        ));
    
    $tpl->defineDynamicBlock(array('row'));

    $eqid = intval($this->get_var('eqid'));
		$is_medical = $this->get_var('is_medical');
    $nama = $base->dbgetOne("SELECT longname FROM equipment WHERE eqid=$eqid");
    if ($nama == '')
    {
      $this->tpl = $base->getMessagePage($base->getLang('Alat tidak ditemukan'));
      $return;
    }
    
    if ($fgid)
    {
        $sql1 = " AND b.fgid={$fgid}";
    }
    
    if($fgid!=3){
		$tpl->assign(array( 'VIEWASKES'	=> "none", ));
	}
    
    $sql = "SELECT a.hcid,a.class_name,
                    b.cost_dr, b.cost_other,
                    b.sales_rs, b.cost_jp, b.fgid,
                    b.etid 
            FROM hotel_class a
                LEFT JOIN equipment_tarif b 
                    ON (a.hcid=b.hcid AND b.eqid='{$eqid}' {$sql1})
						WHERE a.is_delete IS false
						ORDER BY a.urutan";
	print_r($sql);					
    $rs = $base->dbquery($sql);
    if ($rs->EOF)
    {
      $tpl->Assign('row','');
    }
    
    
    

    while (!$rs->EOF)
    {
        $total    = $this->format_money($base,$rs->fields['tarif_khusus']);
      
            ($rs->fields['tarif_khusus'] !='0')? $tarif_khusus = number_format($rs->fields['tarif_khusus'],0,',','') : $tarif_khusus = "";
			($rs->fields['tarif_khusus'] !='0')? $tarif_khusus_l = $this->format_money($base,$rs->fields['tarif_khusus']) : $tarif_khusus_l = "";
			//($rs->fields['tarif_dokter'] !='0')? $tarif_dokter = $rs->fields['tarif_dokter'] : $tarif_dokter = "";
			//($rs->fields['tarif_dokter'] !='0')? $tarif_dokter_l = $this->format_money($base,$rs->fields['tarif_dokter']) : $tarif_dokter_l = "";
			//($rs->fields['tarif_bahan_khusus'] !='0')? $tarif_bahan_khusus = $rs->fields['tarif_bahan_khusus'] : $tarif_bahan_khusus = "";
			//($rs->fields['tarif_bahan_khusus'] !='0')? $tarif_bahan_khusus_l = $this->format_money($base,$rs->fields['tarif_bahan_khusus']) : $tarif_bahan_khusus_l = "";
			($rs->fields['tarif_khusus_p'] !='0')? $tarif_khusus_p = number_format($rs->fields['tarif_khusus_p'],0,',','') : $tarif_khusus_p = "";
			($rs->fields['tarif_khusus_p'] !='0')? $tarif_khusus_l_p = $this->format_money($base,$rs->fields['tarif_khusus_p']) : $tarif_khusus_l_p = "";
        if($this->get_var('act') == 'edit')
        {
            $cost_dr = $rs->fields['cost_dr'];
            $sales_rs = $rs->fields['sales_rs'];
            $cost_jp = $rs->fields['cost_jp'];
            $cost_other = $rs->fields['cost_other'];
        }
        else
        {
            $cost_dr = $this->format_money($base, $rs->fields['cost_dr']);
            $sales_rs = $this->format_money($base, $rs->fields['sales_rs']);
            $cost_jp = $this->format_money($base, $rs->fields['cost_jp']);
            $cost_other = $this->format_money($base, $rs->fields['cost_other']);
        }
        
        $tpl->assignDynamic('row', array(
          'CNAME' => $rs->fields['class_name'],
          'HCID'  => $rs->fields['hcid'],
          'ETID' => $rs->fields['etid'],
          'VFGID' => $fgid,  
          'VTARIF' => $tarif_khusus,
          'VTARIF_P' => $tarif_khusus_p,
          'WIDTH' => "width:80px;",
          //'VTARIFD' => $tarif_dokter,
          //'VTARIFB' => $tarif_bahan_khusus,
					'VTARIF_L' => $tarif_khusus_l,
					'VTARIF_L_P' => $tarif_khusus_l_p,
          //'VTARIFD_L' => $tarif_dokter_l,
          //'VTARIFB_L' => $tarif_bahan_khusus_l,
          'VDOKTER' => $cost_dr,
        'VRS' =>$sales_rs,
        'VJP' => $cost_jp,
        'VOTHER' =>$cost_other,
          'OLDTARIF' => $rs->fields['etid'],
          'VTHARGA' => $total,
          'SID'    => SID));
      $tpl->parseConcatDynamic('row');
      $rs->moveNext();
    }
		
    $tpl->Assign(array(
        'OPS' => $base->getLang('Edit Tarif Alat per Kelas').":",
        'ACCTYPE' => $nama,
        'MSG' => $this->errmsg,
        'SID' => SID,
        'VEQID' => $this->get_var('eqid'),
        'ALAT' => $base->getLang('Tarif Alat Umum'),
        'ALAT_P' => $base->getLang('Tarif Alat Perusahaan'),
        'KELAS' => $base->getLang('Nama Kelas'),
        //'BAHAN' => $base->getLang('Bahan'),
        //'DOKTER' => $base->getLang('Tarif D okter'),
        'ISMEDICAL' => $is_medical));

    $this->tpl = $tpl;
  }/*}}}*/

  //function sub_act_edit_tarif($base)/*{{{*/
  /*{
    $tarif_alat = $this->get_var('tarif_khusus');
    $tarif_dokter = $this->get_var('tarif_dokter');
		$tarif_bahan = $this->get_var('tarif_bahan');
    $old_id = $this->get_var('old_id');
    $eqid = $this->get_var('eqid');
    $tarif_p = $this->get_var('tarif_khusus_p');
    $cost_dr = $this->get_var('cost_dr');
    $cost_other = $this->get_var('cost_other');
    $cost_jp = $this->get_var('cost_jp');
    $sales_rs = $this->get_var('sales_rs');
    
    $fgid = $this->get_var('fgid');
    $etid = $this->get_var('etid');
		
    foreach ($cost_dr as $k=>$v)
    {
      ==========
      $record = array();
      /*$record['tarif_khusus'] = $v;
      $record['tarif_khusus_p'] = $tarif_p[$k];
      $record['tarif_dokter'] = $tarif_dokter[$k];
      $record['tarif_bahan_khusus'] = $tarif_bahan[$k];*/
    /*===========
      $record['cost_dr'] = $cost_dr[$k];
      $record['cost_other'] = $cost_other[$k];
      $record['cost_jp'] = $cost_jp[$k];
      $record['sales_rs'] = $sales_rs[$k];
      
      $record["fgid"] = $fgid[$k];
      
      $record['modify_id'] = $_SESSION['userdata']->pid;
	  $record['modify_time'] = time();
      $record['eqid'] = $eqid;
      $record['hcid'] = $k;
      
      if ($etid[$k] != '') //update
      {
        $sql = "SELECT * FROM equipment_tarif WHERE etid='{$etid[$k]}'";
        $rs = $base->dbquery($sql);
        $sql = $base->db->getUpdateSQL($rs,$record);
      }
      else //add
      {
				$record['create_id'] = $_SESSION['userdata']->pid;
        $sql = "SELECT * FROM equipment_tarif WHERE 1=2";
        $rs = $base->dbquery($sql);
        $sql = $base->db->getInsertSQL($rs,$record);
      }
      if ($sql != '')
      {
        $base->dbquery($sql);
      }
    }

    $is_medical = $this->get_var('is_medical');
    
    die("<script language=\"javascript\">window.location.replace('?mod=masterdata_equipment_khusus&cmd=edit_tarif&act=list&fgid={$fgid[1]}&eqid=".$eqid."&is_medical={$is_medical}&".SID."');</script>");
    //flush();
  }/*}}}*/

//start dikdik
	function sub_form_upload_peralatan($base)
	{

		$tpl = $base->_get_tpl('setup_tarif_peralatan.html');
		$tpl->assign(array(
			'SID'	=> MYSID,
			'Update_Pasien'	=>$base->getLang('update pasien'),
			'untuk'			=>$base->getLang('untuk'),
			'Simpan'		=>$base->getLang('simpan'),		
		));
		
		$sql = "SELECT fgname,fgid FROM firm_group ORDER BY fgid";
		$rs = $base->dbQuery($sql);
		$ctipe = $rs->getMenu2('fgid',$fgid,false,0);
		
		//periode tarif 
		$curr_periode_id = $base->dbgetone("select MAX(periode_id) FROM periode_tarif WHERE periode_start <= now()"); 
		$periode_id = $this->get_var('periode_id',$curr_periode_id);  
		$sql4 = "SELECT periode_name||' [Start : '||to_char(periode_start,'dd-Mon-yyyy hh24:mi:ss')||']',periode_id FROM periode_tarif ORDER BY periode_start DESC";
		$rs4  = $base->dbQuery($sql4);
		$cmb_periode =  $rs4->getMenu2('periode_id',$periode_id,false,false,0, 'id="periode_id" class="textbox"');
		$rs4  = $base->dbQuery($sql4);
		$cmb_periode2 =  $rs4->getMenu2('periode_id_upload',$periode_id,false,false,0, 'id="periode_id" class="textbox"');
		
		$tpl->assign(array(
			'CTIPE'   		=> $ctipe,
			'Company Type' 	=> $base->getLang('Tarif Group Perusahaan'),
			'Periode'   => $base->getLang('Periode tarif'),
			'CMBPERIODE'  => $cmb_periode,
			'CMBPERIODEUPLOAD'  => $cmb_periode2,
		));
		
		$this->tpl = $tpl;	
	}


	function sub_act_upload($base,$romid="")/*{{{*/
	{
		loadclass('Bs_CsvUtil');
		$mode = $this->get_var('mode');
		$fgid = $this->get_var('fgid',0);
		/*-- download : to file csv --*/
		if ($mode=='download')
		{
  			$periode_id = $this->get_var('periode_id');
			
			$csv = new Bs_CsvUtil;
			$fgname = $base->dbGetOne("SELECT fgname FROM firm_group WHERE fgid=".intval($fgid));
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename="Tarif_Peralatan_'.$fgname.'.csv"');
			$separator = "\t";
			//line1=header
			$hdr = array("FGID","FIRM GROUP");
			echo $csv->arrayToCsvString($hdr,$separator)."\r\n";
			$hdr = array($fgid,$fgname);
			echo $csv->arrayToCsvString($hdr,$separator)."\r\n\r\n";
			//kelas
			$hdr = $hdr2 = array();
			$hdr[] = "ID#";
			$hdr[] = "ID KONSOL";
			$hdr[] = "Shortname";
			$hdr[] = "Longname";
			$hdr2 = array("","","","");
			$sql = "SELECT hcid,class_name FROM hotel_class ORDER BY hcid";
			$rs = $base->dbquery($sql);
			$kelas = array();
			while (!$rs->EOF)
			{
				$hdr[] = $rs->fields['class_name'].':'.$rs->fields['hcid'];
				$hdr[] = '';
				$hdr[] = '';
				$hdr[] = '';
				$hdr[] = '';
				$hdr[] = '';
				$hdr[] = '';
				$hdr[] = '';
				
				$hdr2[] = 'DR';
				$hdr2[] = 'RS';
				$hdr2[] = 'JP';
				$hdr2[] = 'BAHP';
				$hdr2[] = 'OTHER';
				$hdr2[] = 'TOTAL';
				$hdr2[] = 'KSO';
				$hdr2[] = 'Unit Cost';
				$rs->moveNext();
			}
			echo $csv->arrayToCsvString($hdr,$separator)."\r\n";
			echo $csv->arrayToCsvString($hdr2,$separator)."\r\n";
			
			$sql = "SELECT a.eqid,a.shortname,a.longname,id_konsol FROM equipment a ORDER BY a.eqid ";
			$rs = $base->dbQuery($sql);
			$arr = array();
			while (!$rs->EOF)
			{
				$arr = array(' '.$rs->fields['eqid'],$rs->fields['id_konsol'],str_replace(",","",$rs->fields['shortname']),str_replace(",","",$rs->fields['longname']));
				//cari detail harga yg sdh ada per kalas
				$sql = "SELECT a.hcid,a.class_name,
							b.cost_dr, b.cost_other,b.sales_bahp, b.sales_rs, b.cost_jp, b.fgid,
							b.etid, b.tarif_khusus,b.skb,(b.tarif_khusus - b.skb) as iurbayar, b.kso, b.unit_cost
					FROM hotel_class a LEFT 
							JOIN equipment_tarif b 
								ON (a.hcid=b.hcid AND b.eqid='".$rs->fields['eqid']."' AND b.fgid=".intval($fgid)." AND b.periode_id = ".$periode_id.")
					WHERE a.is_delete IS false
					ORDER BY a.hcid";
				$rs2 = $base->dbquery($sql);
				while (!$rs2->EOF)
				{
					$sales_rs = $rs2->fields['sales_rs'] - $rs2->fields['cost_jp'] - $rs2->fields['sales_bahp'] - $rs2->fields['cost_other'];
					
					$arr[] = $rs2->fields['cost_dr'];
					$arr[] = $sales_rs;
					$arr[] = $rs2->fields['cost_jp'];
					$arr[] = $rs2->fields['sales_bahp'];
					$arr[] = $rs2->fields['cost_other'];
					$arr[] = $rs2->fields['tarif_khusus'];
					$arr[] = $rs2->fields['kso'];
					$arr[] = $rs2->fields['unit_cost'];
					$rs2->moveNext();
				}
				echo $csv->arrayToCsvString($arr,$separator)."\r\n";
				$rs->moveNext();
			}
			exit;
		}
		
		/*-- upload : to database --*/
		elseif ($mode == 'upload')
		{
			//$base->db->debug = true;
			
			$periode_id = $this->get_var('periode_id_upload');
			$periode_start = $base->dbgetone("SELECT periode_start FROM periode_tarif WHERE periode_id = ".$periode_id);
			$is_active = $base->dbgetone("SELECT is_active FROM periode_tarif WHERE periode_id = ".$periode_id);
			
			$bs = new Bs_CsvUtil;
			$files = $base->get_uploaded_files('file',array('csv','xls'),false,true);
			$fp = @fopen($files[0]['tmp_name'],'r');
			if(!$fp){
				return $this->sub_error_page($base,'Can not open '.htmlentities($files[0]['tmp_name']));
			}
			$base->kcfg['soft_error'] = true;
			$base->db->BeginTrans();
			$sep = "\t";//default, tp bisa disesuaikan, lihat code dibawah
			$i = 0;
			$kelas = array();
			$ok = true;
			$loggingerror = "";
			
			while (!feof($fp))
			{
				$str = rtrim(fgets($fp,16384));				
				$csv = $bs->csvArrayToArray(array($str),$sep);
				if ($i == 0) //check for separator first and other rewuirement
				{
					if (count($csv[0]) < 6)//separatornya salah
					{
						$old_csv = $csv;
						$sep = ';';
						$csv = $bs->csvArrayToArray(array($str),$sep);
						//check again
						if (count($csv[0]) < 6)
						{
							$old_csv = $csv;
							$sep = ',';
							$csv = $bs->csvArrayToArray(array($str),$sep);
							//check again
							if (count($csv[0]) < 6)
							{
								return $this->sub_error_page($base,$base->getLang('CSV File ERROR.'));
							}
						}
					}
					//valid?
					//if (strtoupper(rtrim($csv[0][0]))!='TTID') return $this->sub_error_page($base,$base->getLang("1st colimn must 'TTID'"));
					if (strtoupper(rtrim($csv[0][0]))!='FGID') return $this->sub_error_page($base,$base->getLang("1st colimn must 'FGID'"));
					$i++;continue;//skip header
				}
				elseif ($i==1) //header content
				{
					$fgid = $csv[0][0];
					$i++;continue;//skip header
				}
				elseif ($i==2)//blank
				{
					$i++;continue;//skip header
				}
				elseif ($i==3)//detail header 
				{				
					//cari ID hcid
					for ($n=4;;$n+=8)
					{			  		
						if ($csv[0][$n]=='') break;
						$_kelas = explode(':',$csv[0][$n]);
						$kelas[$n] = $_kelas[1];
						// echo $_kelas[1].'<br>';
					}
					$i++;continue;//skip header
				}
				elseif ($i==4)//detail header2
				{
					$i++;continue;//skip header
				}
				
				//cek ID di csv
				if(($csv[0][0]=='')&&($csv[0][2]!=''))
				{
					$csv[0][0]=$base->dbgetone("select nextval('equipment_eqid_seq'::regclass) as kode");
					#$sqltdk = "INSERT INTO equipment(eqid,shortname,longname) values(".$csv[0][0].",'".$csv[0][1]."','".$csv[0][2]."')";
					#$sqltdk = "INSERT INTO equipment(eqid,id_konsol,shortname,longname,coaid,coaid_inpatient,coaid_cost,coaid_cost_inpatient,coaid_cost_jp_in,coaid_cost_jp_out,coaid_cost_other_in,coaid_cost_other_out,coaid_sales_bahp_in,coaid_sales_bahp_out,coaid_provision) values(".$csv[0][0].",'".$csv[0][1]."','".$csv[0][2]."','".$csv[0][3]."','5572','5263','5023','4894','5257','5295','5564','5261','5563','5260','4441')";
					$sqltdk = "INSERT INTO equipment (eqid,id_konsol,shortname,longname,coaid,coaid_inpatient,coaid_cost,coaid_cost_inpatient,coaid_cost_jp_in,coaid_cost_jp_out,coaid_cost_other_in,coaid_cost_other_out,coaid_sales_bahp_in,coaid_sales_bahp_out,coaid_doctor_in,coaid_doctor_out,coaid_provision) VALUES (".$csv[0][0].",'".$csv[0][1]."','".$csv[0][2]."','".$csv[0][3]."','5435','5889','6143','6143','5889','5435','5889','5435','5889','5435','5889','5435','4804')";
					$ok = $base->dbquery($sqltdk);
					if(!$ok) return $this->rollback_and_error_page($base,"INSERT ERROR $sqltdk");
					
				}
				elseif($csv[0][0]!='')
				{
					//cek tdknamena hapus bukan
					if(trim(strtolower($csv[0][2]))=='hapus'){ 					
						// cek bisa di hapus atau ngga
						$cekeqid = $base->dbgetone("SELECT COUNT(paid) FROM patient_alat WHERE eqid = ".$csv[0][0]);						
						if($cekeqid ==0 || $cekeqid == '')
						{
							$sqltdk = "DELETE FROM equitment WHERE eqid = ".$csv[0][0];
							$ok = $base->dbquery($sqltdk);
							if(!$ok) return $this->rollback_and_error_page($base,"HAPUS ERROR $sqltdk");
						}else{
                                                $sql_update_desc = "UPDATE equipment
                                                                        SET     id_konsol = ". $csv[0][1].",
                                                                                shortname = ". $csv[0][2].",
                                                                                longname = ". $csv[0][3]."
                                                                                WHERE eqid = ".$csv[0][0];

                                                if($sql_update_desc) $ok = $base->dbquery($sql_update_desc);

                                        }

					}
				}
				else
				{
					$i++;continue;
				}
				
				//cek id eqid na aya teu
				$cek_eqid = $base->dbGetOne("SELECT count(eqid) FROM equipment WHERE eqid = ".@intval($csv[0][0]));
				//tataripanna didieu
				if((!empty($kelas)) && $cek_eqid>0 )
				{
					#print_r($kelas);
					#print_r($csv);
					foreach($kelas as $n=>$hcid)
					{
						$cost_dr 	= floatval($csv[0][$n]);
						$sales_rs 	= floatval($csv[0][$n+1]);
						$cost_jp 	= floatval($csv[0][$n+2]);
						$sales_bahp = floatval($csv[0][$n+3]);
						$cost_other = floatval($csv[0][$n+4]);
						
						$kso 		= floatval($csv[0][$n+6]);
						$unit_cost  = floatval($csv[0][$n+7]);
						
						$sales_rs	= $sales_rs + $cost_jp + $sales_bahp + $cost_other;
						$total		= $cost_dr + $sales_rs;
						
						//cek ada harga per kelasnya
						$cek_etid = $base->dbGetOne("SELECT count(etid) FROM equipment_tarif a 
													 WHERE a.fgid=$fgid AND a.eqid = ".$csv[0][0]." AND hcid=$hcid  AND periode_id = ".$periode_id);
						if ($cek_etid <= 0) // insert
						{
							$sql = "insert into equipment_tarif
										(modify_id,create_id,tarif_khusus,
										cost_dr,cost_jp,sales_bahp,cost_other,sales_rs,kso,unit_cost,
										fgid,eqid,hcid,periode_id, periode_start, is_active)
									values(".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.", ".$total.",
										".$cost_dr.",".$cost_jp.",".$sales_bahp.",".$cost_other.",".$sales_rs.",".$kso.",".$unit_cost.",
										$fgid,".$csv[0][0].",$hcid, ".$periode_id.", '".$periode_start."', '".$is_active."' )";
							$ok = $base->dbquery($sql);
							if(!$ok) return $this->rollback_and_error_page($base,"INSERT ERROR $sql");
						}
						else//update
						{
							$sql = "UPDATE equipment_tarif 
									SET modify_id		=".$_SESSION['userdata']->pid.", 
										modify_time		=NOW(), 
										tarif_khusus	=".$total.", 
										cost_dr			=".$cost_dr.", 
										cost_jp			=".$cost_jp.", 
										sales_bahp		=".$sales_bahp.",
										cost_other		=".$cost_other.",
										sales_rs		=".$sales_rs.",
										kso				=".$kso." ,
										unit_cost		=".$unit_cost."
									WHERE fgid=$fgid AND eqid = ".$csv[0][0]." AND hcid=".$hcid." AND periode_id = ".$periode_id;
							$ok = $base->dbquery($sql);
							if(!$ok) return $this->rollback_and_error_page($base,"INSERT ERROR $sql");
						}
					}//end looping kelas
				}
			}//end while
			
			if(!empty($loggingerror)){ 
				$alertnya = 'alert("Tapi terdapat beberapa invalid data';
				foreach($loggingerror as $kl=>$kv){
					$alertnya .= '\n'.$kv;
				}
				$alertnya .= '");';
			}
			
			if($base->db->debug==true){
				$base->db->rollBackTrans();
				die('<script>alert("DEBUG");'.$alertnya.'</script>');
			}
			
			if($ok){
				$urlbalik = "?mod=upload_peralatan&cmd=form_upload_peralatan&".MYSID;
				$base->db->commitTrans();
				die("<script>alert('Upload berhasil');$loggingerror
					 window.location.replace('$urlbalik');</script>");
			}
			else
			{
				return $this->rollback_and_error_page($base,"UPDATE ERROR");
			}
		}
		/*-- upload : to database --*/
		
		//company
		$tpl = $base->_get_tpl('setup_tarif_peralatan.html');
		$sql = "SELECT fgname,fgid FROM firm_group ORDER BY fgid";
		$rs = $base->dbQuery($sql);
		$ctipe = $rs->getMenu2('fgid',$fgid,false,0);
		$tpl->assign(array(
		'CTIPE'   => $ctipe,
		'Company Type' => $base->getLang('Tarif Group x'),
		));
		$this->tpl = $tpl;
	}/*}}}*/
	
	
	function sub_act_uploadold($base){

			loadClass('Spreadsheet_Excel_Reader');
			$xls = new Spreadsheet_Excel_Reader;
			//$xls->setOutputEncoding('CP1251'); //menentukan encoding
			$xls->read($_FILES['file']['tmp_name']);
			$data = $xls->sheets[0]['cells'];
			$remove_header = true;
			$auto_exit = false;
//			$base->db->debug=true;
			$proses=false;
			$msgerror='';
			$recbrg='';
			$ok	= true;

			$base->db->BeginTrans();

	foreach($data as $key=>$row){
		
		echo "<pre>";
		print_r($row);
		echo "<pre>";
	}
die();
		foreach($data as $key=>$row){
		
			if (!$ok) break;
			
				if ($row[1] == "person id"){
						
						//echo "ieu header<br>";
				}else{
				
					$tgllhr	=	str_replace('|', '-', $row[6]);
					$pidnya	= $base->dbGetOne("select (min(pid) -1) from person");
					$recbrg['pid']					= $pidnya;
					$recbrg['sex']					= $row[2];
					$recbrg['title']				= $row[3];
					$recbrg['name_real']			= $row[4];
					$recbrg['birth_place']			= $row[5];
					$recbrg['date_birth']			= $tgllhr;
					$recbrg['religion']				= $row[7];
					$recbrg['is_nurse']				= $row[8];
					$recbrg['is_doctor']			= $row[9];
					$recbrg['is_emp']				= "t";
					$recbrg['addr_str1']			= $row[10];
					$recbrg['addr_zip']				= $row[14];
					$recbrg['addr_province']		= $row[15];
					$recbrg['citizenship']			= $row[16];
					$recbrg['nat_id_nr']			= $row[17];
					$sql='select * from person where 1=2';
					$rs=$base->dbQuery($sql);					
					$sqli = $base->db->getInsertSql($rs, $recbrg);
					$ok = $base->dbQuery($sqli);
				if ($ok){					
					$recbrg2['pid']			= $pidnya ;
					$sql2='select * from emp where 1=2';
					$rs2=$base->dbQuery($sql2);					
					$sqli2 = $base->db->getInsertSql($rs2, $recbrg2);
					$ok2 = $base->dbQuery($sqli2);
					
					}
					
					if ($recbrg['is_doctor'] == "t"){
					
					$empid = $base->dbGetOne("SELECT currval('emp_empid_seq')");
					
					$recbrg3['empid']			= $empid ;
					$recbrg3['did']				= $row[18];
					$sql3='select * from doctor_dept where 1=2';
					$rs3=$base->dbQuery($sql3);					
					$sqli3 = $base->db->getInsertSql($rs3, $recbrg3);
					$ok3 = $base->dbQuery($sqli3);


					}

			}
		}
					
						if ($base->db->debug==true)
							{
								$msgerror .='DEBUG';
								$base->db->RollBackTrans();
							}
								
							if(!$ok) 
								{

									$base->db->RollBackTrans();
								}
								else
								{
									$base->db->CommitTrans();
//		die('<script language="javascript">alert(\''.$base->getLang('Sukses').'\');window.location.replace(\'?mod=upload_patient&cmd=form_upload_pegawai&'.MYSID.'\');</script>');
								}						












	}

//end dikdik

}

?>
