<?php
/**
 * @author  Rio  <rio@terakorp.com>
 * @updated Jaya [Tue Jan 20 11:02:37 WIB 2004]
 * @updated luki <luki@terakorp.com> [Mon Jun 20 11:28:50 WIT 2005]
  * @updated antio <antio_7@yahoo.com> [Thurs Feb 21 16:16:50 2008]  --- > line 8699 ; line 8997 ; line 8999
*/
loadClass('dateparse');
class crm_operasi extends crm
{
	var $tpl 	  = "";
	var $modname  = "crm_operasi";
	var $errormsg = "";
 
	//parameter 'base' is a caller class that extends base class
	function crm_operasi(&$base,$submenu="")/*{{{*/
	{
    	if (!defined("BASE_LOADED")) die("crm_operasi: base class not loaded");
		//run parent's constructor
		$this->modules();
		if (method_exists($this,"sub_$submenu")){
			$func = "sub_$submenu";
			$this->$func($base);
		}else htmldie("crm_operasi: no submenu '$submenu' function");
		return $this;
	}/*}}}*/

 	function sub_controller($base)/*{{{*/
	{
		$submenu = $this->get_var('cmd');
		if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu))){
			$func = "sub_$submenu";
			$this->$func($base);
		}else return $this->sub_crm_operasi($base);
	}/*}}}*/
	
	function sub_crm_operasi($base)
	{
		//$base->db->debug = true;
		$tpl = $base->_get_tpl('crm_operasi_new.html');
		$this->_var_static($base, $tpl);
		$this->_var_dynamic($base, $tpl);
		$this->_list_crm_operasi($base, $tpl);
		$this->tpl=$tpl;
	}/*}}}*/
	
	function _var_static(&$base, $tpl)
	{
		$tpl->assign(array(
		'JUDUL'		=> $base->getLang('Daftar Tarif Operasi'),
  		'JOPERASI'  => $base->getLang('Jenis Operasi'),
		'KELAS'  	=> $base->getLang('Kelas'),
		'TDOKTER'  	=> $base->getLang('Tarif Dokter'),
		'TINDAKAN'  => $base->getLang('Nama Tindakan'),
		'TGROUP'  	=> $base->getLang('Tarif Group'),
		'Tampil'  	=> $base->getLang('Tampil'),
		
		'tarif operasi' => $base->getLang('Tarif Operasi Kelas')."<br>",
		'total harga'  	=> $base->getLang('Total Harga'),
		'dr anastesi'  	=> $base->getLang('Tarif Anastesi'),
		));
	}/*}}}*/
	
	function _var_dynamic(&$base, $tpl)
	{
		$sql_jopr  = "SELECT nama,orjid FROM or_jenis ORDER BY orjid";
		$rs_jopr   = $base->dbQuery($sql_jopr);
		$vjoperasi = $rs_jopr->getmenu2('orjid',$this->get_var('orjid'),false,false,0," class='textbox' id='orjid' ");
		
		$sql_tdok = "select ttname,ttid from tariff_type";
		$rs_tdok  = $base->dbquery($sql_tdok);
		$vtdokter = $rs_tdok->getmenu2('ttid',$this->get_var('ttid'),false,false,0,' class="textbox" id="ttid" ');	
				
		$sql_tgrp = "select fgname,fgid from firm_group ORDER BY fgid";
		$rs_tgrp  = $base->dbquery($sql_tgrp);
		$vtgroup  = $rs_tgrp->getMenu2('fgid',$this->get_var('fgid'), false, false, 0, 'class="textbox" id="fgid" ');
	
		$sql_tkls = "select class_name,hcid from hotel_class WHERE is_delete IS NOT TRUE ORDER BY hcid";
		$rs_tkls  = $base->dbquery($sql_tkls);
		$vtkelas  = $rs_tkls->getMenu2('hcid',$this->get_var('hcid'), false, false, 0, 'class="textbox" id="hcid" ');
		
		$sqlp = "SELECT periode_name || ' [Start : ' || TO_CHAR(periode_start, 'dd-Mon-yyyy hh24:mi:ss') || ']', periode_id
	    		FROM periode_tarif
	    		ORDER BY periode_start DESC";
		$rsp  = $base->dbQuery($sqlp);
		$cb_period = $rsp->getMenu2('periode_id', $periode_id, false, false, 0, 'class="textbox" id="periode_id"');

		$vtdk	  = "<input type='text' name='nama_tindakan' id='nama_tindakan' value='".$this->get_var('nama_tindakan')."'>";


		/* JAPAR NEW */
	    $is_active = $this->get_var('is_active');
	    $sqlnew = "SELECT 'Aktif', 't' 
	              UNION SELECT 'Nonaktif', 'f'
	            ";
	    $cbstat_tindakan=$base->dbquery($sqlnew);
	    $stat_tindakan = $cbstat_tindakan->getmenu2('is_active',$is_active,true,false,0,' class="textbox"');
	    $tpl->assign('CBSTATUS_TINDAKAN', $stat_tindakan);

		$tpl->assign(array(
  		'CBPERIODE'  => $cb_period,
  		'VJOPERASI'  => $vjoperasi,
		'VTDOKTER'	 => $vtdokter,
		'VTGROUP'	 => $vtgroup,
		'VKELAS'	 => $vtkelas,
		'VTINDAKAN'	 => $vtdk,
		'tkelas'	 => $base->dbGetOne("SELECT class_name FROM hotel_class WHERE hcid=".$this->get_var('hcid',0)),
		'submit_hide'=> ($this->get_var('cari'))? '' : 'none',
		));
	}/*}}}*/

	function _list_crm_operasi(&$base, $tpl)
	{
		// if($_SESSION['userdata']->pid == 1) $base->db->debug = true;

		$tpl->defineDynamicBlock('row');
		$orjid = $this->get_var('orjid',33);
		$ttid  = $this->get_var('ttid',1);
		$fgid  = $this->get_var('fgid',1);
		$hcid  = $this->get_var('hcid',0);
		// $periode_id  = $this->get_var('periode_id',1);
		$periode_id = $base->dbGetOne("SELECT periode_id FROM periode_tarif
			WHERE date(periode_start) <= date(now()) AND is_active = 't'
			ORDER BY periode_start DESC LIMIT 1");

		$ntdk  = $this->get_var('nama_tindakan','');
		if($ntdk=="") $add_ntdk = ""; else $add_ntdk = " AND lower(c.tdkname) like '%".strtolower($ntdk)."%'";
		$is_active  = $this->get_var('is_active');
		if ($is_active != "") $addSQLSTatus = "AND c.is_active = '{$is_active}'"; //Japar Baru Nih

		$sqlOLD = "SELECT t.otdkid, j.nama as jenis, t.tdkname as tindakan, c.class_name,
                                           COALESCE((SELECT x.cost_dr
                                                     FROM or_tarif_standard x
                                                     WHERE x.hcid=c.hcid
                                                       AND x.periode_id = $periode_id
                                                                   AND x.otdkid=t.otdkid
                                                                   AND x.ttid=$ttid
                                                                   AND x.fgid=$fgid),0) as cost_dr_op,
                                           COALESCE((SELECT x.sales_rs
                                                     FROM or_tarif_standard x
                                                                 WHERE x.hcid=c.hcid
                                                                   AND x.periode_id = $periode_id
                                                                   AND x.otdkid=t.otdkid
                                                                   AND x.ttid=$ttid
                                                                   AND x.fgid=$fgid),0) as cost_rs_op,

                                           COALESCE((SELECT x.cost_dr_anas
                                                     FROM or_tarif_standard x
                                                                 WHERE x.hcid=c.hcid
                                                                   AND x.periode_id = $periode_id
                                                                   AND x.otdkid=t.otdkid
                                                                   AND x.ttid=$ttid
                                                                   AND x.fgid=$fgid),0) as cost_dr_anas,
                                           COALESCE((SELECT x.sales_rs_anas
                                                     FROM or_tarif_standard x
                                                                 WHERE x.hcid=c.hcid
                                                                   AND x.periode_id = $periode_id
                                                                   AND x.otdkid=t.otdkid
                                                                   AND x.ttid=$ttid
                                                                   AND x.fgid=$fgid),0) as cost_rs_anas,
                                           COALESCE((SELECT x.tarif_kamar
                                                     FROM or_tarif_standard x
                                                                 WHERE x.hcid=c.hcid
                                                                   AND x.periode_id = $periode_id
                                                                   AND x.otdkid=t.otdkid
                                                                   AND x.ttid=$ttid
                                                                   AND x.fgid=$fgid),0) as tarif_kamar,
                                           COALESCE((SELECT x.cost_dr_alat
                                                     FROM or_tarif_standard x
                                                                 WHERE x.hcid=c.hcid
                                                                   AND x.periode_id = $periode_id
                                                                   AND x.otdkid=t.otdkid
                                                                   AND x.ttid=$ttid
                                                                   AND x.fgid=$fgid),0) as cost_dr_alat,
                                           COALESCE((SELECT x.sales_rs_alat
                                                     FROM or_tarif_standard x
                                                                 WHERE x.hcid=c.hcid
                                                                   AND x.periode_id = $periode_id
                                                                   AND x.otdkid=t.otdkid
                                                                   AND x.ttid=$ttid
                                                                   AND x.fgid=$fgid),0) as cost_rs_alat
                                FROM or_jenis j, or_tindakan t, hotel_class c
                                WHERE j.orjid = t.orjid
                                  AND t.orkid = 1
                                  AND j.orjid = $orjid
                                  AND c.hcid  = $hcid
                                  $add_ntdk
                                ORDER BY j.orjid, t.tdkname, c.hcid";

              $sql = "SELECT *,c.is_active as aktifkah, tdkname as tindakan,d.nama as jenis, b.hcid as valhcid
           FROM or_tarif_standard b 
           INNER JOIN or_tindakan c ON (b.otdkid = c.otdkid)
           INNER JOIN or_jenis d ON (d.orjid = c.orjid)
           WHERE 1=1
				AND b.periode_id = {$periode_id}
        AND ttid = ".$ttid." AND fgid = ".$fgid." AND hcid = '{$hcid}' $add_ntdk $addSQLSTatus
        ORDER BY tdkname
           ";
		//echo "<pre>$sql</pre>";
		$p = new TeraNavbar($base);
		//$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
		$rs = $p->Execute($sql,'50','50');
		if($rs->EOF){
			$tpl->assign(array(
			'row' 		=> '<tr align="center" bgcolor="#F5F5F5"><td colspan="19">'.$base->getLang('Data Tidak Ditemukan').'</td></tr>',
			'PREVNEXT'	=> '',
			));
		}else{
			foreach($this->P as $k => $v){
				$add_link .= "&".$k."=".$v;
			}
			$link = "&mod=crm_harga_operasi&".$add_link;
			global $QUERY_STRING;
			$QUERY_STRING = $link;
			$l = "";
			$links = $p->getlinks("all", "on");
			for ($y = 0; $y < count($links); $y++){
				$l .= $links[$y] . "&nbsp;&nbsp;";
			}
			$tpl->assign('PREVNEXT',$l);
			$no = 1 + (50 * ((int)$this->get_var('row', 0)));
			while(!$rs->EOF)
			{
				$vcost_dr_op   = $rs->fields['cost_dr_op'];
				$vcost_rs_op   = $rs->fields['cost_rs_op'];
				$vcost_dr_anas = $rs->fields['cost_dr_anas'];
				$vcost_rs_anas = $rs->fields['cost_rs_anas'];
				$vtarif_kamar  = $rs->fields['tarif_kamar'];
				$vcost_dr_alat = $rs->fields['cost_dr_alat'];
				$vcost_rs_alat = $rs->fields['cost_rs_alat'];

				// $vtotal = $vcost_dr_op + $vcost_rs_op + $vtarif_kamar + $vcost_dr_alat + $vcost_rs_alat;
				$vtotal = round($rs->fields['cost_dr'] + $rs->fields['sales_rs']) + round($rs->fields['cost_dr_ass'] + $rs->fields['sales_rs_ass']) + round($rs->fields['cost_dr_anas'] + $rs->fields['sales_rs_anas']) + round($rs->fields['cost_dr_ass_anas'] + $rs->fields['sales_rs_ass_anas']) + round($rs->fields['cost_dr_res'] + $rs->fields['sales_rs_res']) + round($rs->fields['cost_dr_alat'] + $rs->fields['sales_rs_alat']) + round($rs->fields['tarif_kamar']);

				// $vanas  = $vcost_dr_anas + $vcost_rs_anas;
				$vanas = round($rs->fields['cost_dr_anas'] + $rs->fields['sales_rs_anas']);
				$tpl->assignDynamic('row',array(
				'vno' 		=> $no,
				'vtdk' 		=> $rs->fields['tindakan'],
				'vjenis' 	=> $rs->fields['jenis'],
				'vtotal'	=> $this->format_money($base,$vtotal),    			
				'vanas'		=> $this->format_money($base,$vanas),
				'VOTDKID'	=> $rs->fields['otdkid'],
				'RED_IF_DELETED' => ($rs->fields['aktifkah'] == "f") ? 'background: #ffadad;' : ''
				));
				$tpl->parseConcatDynamic('row');	  				    				    	
				$rs->moveNext();
				$no++;
			}
		}
		
		
	}/*}}}*/


	function _list_crm_operasi_OLD11092020(&$base, $tpl)
	{
		//if($this->S['userdata']->pid == 1)$base->db->debug = true;

		$tpl->defineDynamicBlock('row');
		$orjid = $this->get_var('orjid',33);
		$ttid  = $this->get_var('ttid',1);
		$fgid  = $this->get_var('fgid',1);
		$hcid  = $this->get_var('hcid',0);
		$periode_id  = $this->get_var('periode_id',1);
		$ntdk  = $this->get_var('nama_tindakan','');
		if($ntdk=="") $add_ntdk = ""; else $add_ntdk = " AND lower(t.tdkname) like '%".strtolower($ntdk)."%'";
		
		$sql = "SELECT j.nama as jenis, t.tdkname as tindakan, c.class_name,
					   COALESCE((SELECT x.cost_dr 
					             FROM or_tarif_standard x 
					             WHERE x.hcid=c.hcid 
					               AND x.periode_id = $periode_id
								   AND x.otdkid=t.otdkid 
								   AND x.ttid=$ttid 
								   AND x.fgid=$fgid),0) as cost_dr_op,
					   COALESCE((SELECT x.sales_rs 
					             FROM or_tarif_standard x 
								 WHERE x.hcid=c.hcid 
								   AND x.periode_id = $periode_id
								   AND x.otdkid=t.otdkid 
								   AND x.ttid=$ttid 
								   AND x.fgid=$fgid),0) as cost_rs_op,
					   COALESCE((SELECT x.cost_dr_anas 
					             FROM or_tarif_standard x 
								 WHERE x.hcid=c.hcid 
								   AND x.periode_id = $periode_id
								   AND x.otdkid=t.otdkid 
								   AND x.ttid=$ttid 
								   AND x.fgid=$fgid),0) as cost_dr_anas,
					   COALESCE((SELECT x.sales_rs_anas 
					             FROM or_tarif_standard x 
								 WHERE x.hcid=c.hcid 
								   AND x.periode_id = $periode_id
								   AND x.otdkid=t.otdkid 
								   AND x.ttid=$ttid 
								   AND x.fgid=$fgid),0) as cost_rs_anas,
					   COALESCE((SELECT x.tarif_kamar 
					             FROM or_tarif_standard x 
								 WHERE x.hcid=c.hcid 
								   AND x.periode_id = $periode_id
								   AND x.otdkid=t.otdkid 
								   AND x.ttid=$ttid 
								   AND x.fgid=$fgid),0) as tarif_kamar,
					   COALESCE((SELECT x.cost_dr_alat 
					             FROM or_tarif_standard x 
								 WHERE x.hcid=c.hcid 
								   AND x.periode_id = $periode_id
								   AND x.otdkid=t.otdkid 
								   AND x.ttid=$ttid 
								   AND x.fgid=$fgid),0) as cost_dr_alat,
					   COALESCE((SELECT x.sales_rs_alat 
					             FROM or_tarif_standard x 
								 WHERE x.hcid=c.hcid 
								   AND x.periode_id = $periode_id
								   AND x.otdkid=t.otdkid 
								   AND x.ttid=$ttid 
								   AND x.fgid=$fgid),0) as cost_rs_alat
				FROM or_jenis j, or_tindakan t, hotel_class c
				WHERE j.orjid = t.orjid 
				  AND t.orkid = 1 
				  AND j.orjid = $orjid 
				  AND c.hcid  = $hcid 
				  $add_ntdk
				ORDER BY j.orjid, t.tdkname, c.hcid";
		//echo "<pre>$sql</pre>";
		$p = new TeraNavbar($base);
		//$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
		$rs = $p->Execute($sql,'50','50');
		if($rs->EOF){
			$tpl->assign(array(
			'row' 		=> '<tr align="center" bgcolor="#F5F5F5"><td colspan="19">'.$base->getLang('Data Tidak Ditemukan').'</td></tr>',
			'PREVNEXT'	=> '',
			));
		}else{
			foreach($this->P as $k => $v){
				$add_link .= "&".$k."=".$v;
			}
			$link = "&mod=crm_harga_operasi&".$add_link;
			global $QUERY_STRING;
			$QUERY_STRING = $link;
			$l = "";
			$links = $p->getlinks("all", "on");
			for ($y = 0; $y < count($links); $y++){
				$l .= $links[$y] . "&nbsp;&nbsp;";
			}
			$tpl->assign('PREVNEXT',$l);
			$no = 1 + (50 * ((int)$this->get_var('row', 0)));
			while(!$rs->EOF)
			{
				$vcost_dr_op   = $rs->fields['cost_dr_op'];
				$vcost_rs_op   = $rs->fields['cost_rs_op'];
				$vcost_dr_anas = $rs->fields['cost_dr_anas'];
				$vcost_rs_anas = $rs->fields['cost_rs_anas'];
				$vtarif_kamar  = $rs->fields['tarif_kamar'];
				$vcost_dr_alat = $rs->fields['cost_dr_alat'];
				$vcost_rs_alat = $rs->fields['cost_rs_alat'];
				$vtotal = $vcost_dr_op + $vcost_rs_op + $vtarif_kamar + $vcost_dr_alat + $vcost_rs_alat;
				$vanas  = $vcost_dr_anas + $vcost_rs_anas;
				$tpl->assignDynamic('row',array(
				'vno' 		=> $no,
				'vtdk' 		=> $rs->fields['tindakan'],
				'vjenis' 	=> $rs->fields['jenis'],
				'vtotal'	=> $this->format_money($base,$vtotal),    			
				'vanas'		=> $this->format_money($base,$vanas),
				'VOTDKID'	=> $rs->fields['otdkid']
			));
				$tpl->parseConcatDynamic('row');	  				    				    	
				$rs->moveNext();
				$no++;
			}
		}
		
		
	}/*}}}*/

	function sub_detail_tarif_operasi($base) {

		$otdkid = $this->get_var('otdkid');
		$ttid = $this->get_var('ttid');
		$fgid = $this->get_var('fgid');
		$hcid = $this->get_var('hcid');
		$periode_id = $base->dbGetOne("SELECT periode_id FROM periode_tarif
			WHERE date(periode_start) <= date(now()) AND is_active = 't'
			ORDER BY periode_start DESC LIMIT 1");

		$sql = "SELECT * , b.hcid as valhcid
           FROM or_tarif_standard b 
           INNER JOIN or_tindakan c ON (b.otdkid = c.otdkid)
        WHERE 1=1
        	AND b.otdkid = ".$otdkid."
					AND ttid = ".$ttid."
					AND fgid = ".$fgid."
					AND hcid = '{$hcid}'
					AND b.periode_id = {$periode_id}
        ORDER BY b.hcid LIMIT 1";

    	$rs = $base->dbquery($sql);
    	while(!$rs->EOF) {
    		//MASUKIN LOOP KARNA CUMA 1X AJA (LIMIT 1)
    		echo '<style>table, tr, td { border: 1px solid #aaa; }</style>
    		<h3>'.$rs->fields['tdkname'].'</h3><br>
        <table width="100%" class="tbl">
        		<tr>
        			<td><b>Nama Komponen</b></td>
        			<td><b>Tarif</b></td>
        		</tr>
    		<tr>
    				<td>Dokter Operator</td>
    				<td>Rp. '.number_format(round($rs->fields['cost_dr'] + $rs->fields['sales_rs']), 0, ",",".").'</td>
    			 </tr>
    			 <tr>
    				<td>Dokter Assisten Operator</td>
    				<td>Rp. '.number_format(round($rs->fields['cost_dr_ass'] + $rs->fields['sales_rs_ass']), 0, ",",".").'</td>
    			 </tr>
    			 <tr>
    				<td>Dokter Anastesi</td>
    				<td>Rp. '.number_format(round($rs->fields['cost_dr_anas'] + $rs->fields['sales_rs_anas']), 0, ",",".").'</td>
    			 </tr>
    			 <tr>
    				<td>Dokter Assisten Anastesi</td>
    				<td>Rp. '.number_format(round($rs->fields['cost_dr_ass_anas'] + $rs->fields['sales_rs_ass_anas']), 0, ",",".").'</td>
    			 </tr>
    			 <tr>
    				<td>Dokter Resusitasi</td>
    				<td>Rp. '.number_format(round($rs->fields['cost_dr_res'] + $rs->fields['sales_rs_res']), 0, ",",".").'</td>
    			 </tr>
    			 <tr>
    				<td>Alat</td>
    				<td>Rp. '.number_format(round($rs->fields['cost_dr_alat'] + $rs->fields['sales_rs_alat']), 0, ",",".").'</td>
    			 </tr>
    			 <tr>
    				<td>Ruang Operasi</td>
    				<td>Rp. '.number_format(round($rs->fields['tarif_kamar']), 0, ",",".").'</td>
    			 </tr>
   			 ';

    			 $rs->moveNext();
    	}
    	echo '</table><br>';
    	die();
	}


}
?>
